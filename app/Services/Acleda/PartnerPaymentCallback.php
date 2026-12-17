<?php

namespace App\Services\Acleda;

use App\Models\AcledaPaymentSession;
use Botble\Marketplace\Services\VendorUrl;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PartnerPaymentCallback
{
    private const RESULT_KEYS = ['payment_reference_id', 'amount', 'currency', 'status', 'payment_date'];

    /** Owner-approved callback URLs accepted in addition to registered vendor return URLs. */
    private const EXTRA_CALLBACKS = [
        'https://drive.google.com/drive/home',
        'https://drive.google.com/drive/my-drive',
    ];

    public static function registeredCallback(string $url): ?array
    {
        $endpoint = explode('?', $url, 2)[0];

        foreach (self::EXTRA_CALLBACKS as $allowedCallback) {
            if (self::matches($allowedCallback, $url)) {
                return ['url' => $url, 'registered_url' => $allowedCallback];
            }
        }
        $keys = PartnerPayLink::activeKeys()->where(function ($query) use ($endpoint): void {
            $query->where('return_url', $endpoint)->orWhere('return_url', 'like', $endpoint.'?%');
        })->get();

        foreach ($keys as $key) {
            if (self::matches($key->return_url, $url) && PartnerPayLink::available($key)) {
                return ['url' => $url, 'registered_url' => $key->return_url];
            }
        }

        return str_starts_with(strtolower($url), 'https://') ? ['url' => $url, 'registered_url' => $url] : null;
    }

    public static function forOrder(string $registeredUrl, string $orderId): ?string
    {
        $parts = VendorUrl::parts($registeredUrl);
        parse_str($parts['query'] ?? '', $query);
        if (array_key_exists('order_id', $query)) {
            return null;
        }
        $url = explode('?', $registeredUrl, 2)[0].'?'.
            http_build_query([...$query, 'order_id' => $orderId], '', '&', PHP_QUERY_RFC3986);

        return self::matches($registeredUrl, $url) ? $url : null;
    }

    private static function matches(?string $registeredUrl, string $url): bool
    {
        $parts = VendorUrl::parts($url);
        $registered = VendorUrl::parts($registeredUrl);
        if (($parts['scheme'] ?? null) !== 'https' || ! $registered
            || explode('?', $registeredUrl, 2)[0] !== explode('?', $url, 2)[0]) {
            return false;
        }
        parse_str($parts['query'] ?? '', $query);
        parse_str($registered['query'] ?? '', $required);
        foreach ($query as $key => $value) {
            if (! is_string($value) || in_array($key, self::RESULT_KEYS, true)) {
                return false;
            }
        }
        foreach ($required as $key => $value) {
            if (($query[$key] ?? null) !== $value) {
                return false;
            }
        }

        return true;
    }

    private function destination(AcledaPaymentSession $payment): ?string
    {
        $callback = $payment->context['partner_callback'] ?? [];
        if (empty($callback['url'])) {
            return null;
        }

        if (isset($callback['registered_url'])) {
            return self::matches($callback['registered_url'], $callback['url']) ? $callback['url'] : null;
        }

        // Payments already in flight keep the callback they were issued with.
        if (isset($callback['charity_order_id'])) {
            $url = config('charity_paylink.return_url').'?'.http_build_query(['order_id' => $callback['charity_order_id']]);

            return $url === $callback['url'] && (VendorUrl::parts($url)['scheme'] ?? null) === 'https' ? $url : null;
        }

        return self::registeredCallback($callback['url'])['url'] ?? null;
    }

    public function connectionOptions(string $url): ?array
    {
        $parts = VendorUrl::parts($url);
        $host = trim($parts['host'], '[]');
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE) ? [] : null;
        }

        // Pin DNS to a checked public IP while keeping the registered hostname for TLS.
        $addresses = dns_get_record($host, DNS_A | DNS_AAAA) ?: [];
        foreach ($addresses as $record) {
            $address = $record['ip'] ?? $record['ipv6'] ?? '';
            if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE)) {
                $target = str_contains($address, ':') ? '['.$address.']' : $address;

                return ['curl' => [CURLOPT_RESOLVE => [$host.':'.$parts['port'].':'.$target]], 'proxy' => ''];
            }
        }

        return null;
    }

    private function fields(AcledaPaymentSession $payment): array
    {
        return [
            'payment_reference_id' => (string) ($payment->payment_reference_id ?: $payment->reference),
            'amount' => (string) $payment->amount,
            'currency' => (string) $payment->currency,
            'status' => $payment->status === 'FAILED' ? 'CANCELLED' : $payment->status,
            'payment_date' => ($payment->settled_at ?? $payment->created_at)->format('Y-m-d H:i:s'),
        ];
    }

    public function browserReturn(AcledaPaymentSession $payment): ?string
    {
        $url = $this->destination($payment);

        return $url ? $url.(str_contains($url, '?') ? '&' : '?').http_build_query($this->fields($payment), '', '&', PHP_QUERY_RFC3986) : null;
    }

    public function retryDue(): void
    {
        $payments = AcledaPaymentSession::query()->where('partner_callback_due_at', '<=', now())
            ->orderBy('partner_callback_due_at')->limit(25)->get();
        foreach ($payments as $payment) {
            $this->deliver($payment);
        }
    }

    public function deliver(AcledaPaymentSession $payment): void
    {
        $due = $payment->partner_callback_due_at;
        if (! $due || $due->isFuture()) {
            return;
        }

        // Claim this attempt and persist its retry time before making the network request.
        // A terminated process leaves the next retry scheduled.
        $attempt = (int) $payment->partner_callback_attempts + 1;
        $next = now()->addMinutes(min(60, 2 ** min($attempt - 1, 6)));
        $claim = AcledaPaymentSession::query()->whereKey($payment->id)->where('status', $payment->status)
            ->where('partner_callback_attempts', $attempt - 1)
            ->where('partner_callback_due_at', '<=', now());
        if (! $claim->update(['partner_callback_due_at' => $next, 'partner_callback_attempts' => $attempt])) {
            return;
        }

        $destination = $this->destination($payment);
        if (! $destination) {
            Log::warning('Partner payment callback destination is unavailable', ['reference' => $payment->reference]);

            return;
        }

        $fields = $this->fields($payment);
        try {
            $options = $this->connectionOptions($destination);
            if ($options === null) {
                Log::warning('Partner callback must resolve to a public address', ['reference' => $payment->reference]);

                return;
            }

            $request = Http::asForm()->withoutRedirecting()->connectTimeout(2)->timeout(5)->withOptions($options);
            $callback = $payment->context['partner_callback'];
            if (isset($callback['result_key'], $callback['order_id'])) {
                $request->withHeaders(['X-KHBiz-Signature' => PartnerPayLink::resultSignature(
                    $callback['order_id'], $fields, Crypt::decryptString($callback['result_key']),
                )]);
            } elseif ($orderId = $callback['charity_order_id'] ?? null) {
                if (strlen(config('charity_paylink.secret')) < 32) {
                    return;
                }
                $request->withHeaders([
                    'X-KHBiz-Signature' => CharityPayLink::signature('result', [$orderId, ...array_values($fields)]),
                ]);
            }

            $response = $request->post($destination, $fields);
            if ($response->successful()) {
                AcledaPaymentSession::query()->whereKey($payment->id)->where('status', $payment->status)
                    ->where('partner_callback_attempts', $attempt)->update(['partner_callback_due_at' => null]);

                return;
            }
            Log::warning('Partner payment callback rejected', ['reference' => $payment->reference, 'http_status' => $response->status()]);
        } catch (\Throwable) {
            Log::warning('Partner payment callback unavailable', ['reference' => $payment->reference]);
        }
    }
}
