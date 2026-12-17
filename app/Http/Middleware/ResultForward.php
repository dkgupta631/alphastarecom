<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Only for customers who have ec_customers.vendor_secret_key:
 *   ACLEDA result page (route acleda.result), once the payment is no longer PENDING:
 *     - load acleda_payment_sessions by payment_reference_id
 *     - $url = base64_decode(vendor_secret_key) of the logged-in customer
 *     - server-to-server POST of payment_reference_id, amount, currency, status, payment_date to $url
 *       (sent in the background, right after the page is delivered)
 *   The normal thank-you / failure page is shown for 20 seconds, then the browser goes to $url (GET).
 * Customers without vendor_secret_key: normal thank-you / failure page only.
 * Does not change any ACLEDA file.
 */
class ResultForward
{
    public const DELAY = 20; // seconds the thank-you / failure page stays visible

    protected const KEY = 'acleda_forward_redirect';

    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        try {
            if (! $request->isMethod('GET')) {
                return $response;
            }

            if (optional($request->route())->getName() === 'acleda.result') {
                $this->prepare($request);
            }

            return $this->inject($response);
        } catch (\Throwable $e) {
            report($e);

            return $response;
        }
    }

    /** Payment settled + customer has vendor_secret_key: send the POST and remember the redirect. */
    protected function prepare(Request $request): void
    {
        $current = DB::table('acleda_payment_sessions')
            ->where('reference', (string) $request->route('reference'))
            ->first();

        if (! $current || $current->status === 'PENDING' || empty($current->payment_reference_id)) {
            return; // still waiting
        }

        $context = json_decode((string) $current->context, true);
        if (is_array($context) && ! empty($context['external_reference'])) {
            return; // external marketplace orders have their own return flow
        }

        // Only once per payment
        $sentKey = 'acleda_forwarded_'.md5((string) $current->payment_reference_id);
        if (session($sentKey)) {
            return;
        }

        // 1. Payment details by payment_reference_id
        $payment = DB::table('acleda_payment_sessions')
            ->where('payment_reference_id', $current->payment_reference_id)
            ->orderByDesc('id')
            ->first() ?: $current;

        // 2. Logged-in customer -> vendor_secret_key -> $url
        $customerId = auth('customer')->id() ?: data_get(session('payment_page'), 'customer_id');
        if (! $customerId) {
            return;
        }

        $secret = DB::table('ec_customers')->where('id', $customerId)->value('vendor_secret_key');
        if (! $secret) {
            return; // no key: normal page only
        }

        $url = trim((string) base64_decode($secret, true));
        if ($url === '' || ! filter_var($url, FILTER_VALIDATE_URL) || ! preg_match('#^https?://#i', $url)) {
            Log::warning('ACLEDA forward: vendor_secret_key is not a valid URL', ['customer' => $customerId]);

            return;
        }

        session([$sentKey => true]);

        $fields = [
            'payment_reference_id' => (string) $payment->payment_reference_id,
            'amount' => (string) $payment->amount,
            'currency' => (string) $payment->currency,
            'status' => (string) $payment->status,
            'payment_date' => (string) $payment->updated_at,
        ];

        // 3. POST API call - runs after the page is sent, during the 20 seconds
        app()->terminating(function () use ($url, $fields, $customerId): void {
            try {
                $api = Http::asForm()->acceptJson()->timeout(15)->post($url, $fields);
                Log::info('ACLEDA forward: POST sent to callback URL', $fields + [
                    'customer' => $customerId,
                    'http_status' => $api->status(),
                    'response' => mb_substr((string) $api->body(), 0, 500),
                ]);
            } catch (\Throwable $e) {
                Log::warning('ACLEDA forward: POST to callback URL failed', $fields + [
                    'customer' => $customerId,
                    'error' => $e->getMessage(),
                ]);
            }
        });

        // 4. Redirect after 20 s (shown on the thank-you page or on the failure page)
        session([self::KEY => [
            // GET with the payment details as query string, e.g. $url?payment_reference_id=..&amount=..
            'url' => $this->withQuery($url, $fields),
            'until' => time() + self::DELAY + 15, // window to reach the thank-you page
            'status' => $fields['status'],
        ]]);
    }

    /** Appends the fields to the URL as query string (keeps existing parameters and #fragment). */
    protected function withQuery(string $url, array $fields): string
    {
        $fragment = '';
        if (($hash = strpos($url, '#')) !== false) {
            $fragment = substr($url, $hash);
            $url = substr($url, 0, $hash);
        }

        $query = http_build_query($fields, '', '&', PHP_QUERY_RFC3986);
        $sep = str_contains($url, '?') ? ((str_ends_with($url, '?') || str_ends_with($url, '&')) ? '' : '&') : '?';

        return $url.$sep.$query.$fragment;
    }

    /** Adds the 20-second countdown + redirect to the next HTML page (thank-you / failure). */
    protected function inject($response)
    {
        $data = session(self::KEY);
        if (! is_array($data) || empty($data['url'])) {
            return $response;
        }

        if (($data['until'] ?? 0) < time()) {
            session()->forget(self::KEY);

            return $response;
        }

        if ($response->getStatusCode() !== 200 || $response instanceof StreamedResponse || $response instanceof BinaryFileResponse) {
            return $response; // e.g. the 302 to the thank-you page: inject there
        }

        $type = (string) $response->headers->get('Content-Type', '');
        $content = $response->getContent();
        if (($type !== '' && stripos($type, 'text/html') === false) || ! is_string($content)
            || ($pos = strripos($content, '</body>')) === false) {
            return $response;
        }

        session()->forget(self::KEY);

        $response->setContent(substr($content, 0, $pos).$this->script($data['url']).substr($content, $pos));
        $response->headers->remove('Content-Length');
        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }

    protected function script(string $url): string
    {
        $delay = self::DELAY;
        $jsUrl = json_encode($url, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        return <<<HTML
<script>
(function () {
    // Silent redirect after the delay (no countdown shown)
    var url = {$jsUrl};
    setTimeout(function () { window.location.href = url; }, {$delay} * 1000);
})();
</script>
HTML;
    }
}
