<?php

namespace App\Services\Acleda;

use App\Models\AcledaPaymentSession;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/** Expiring technical state only. Never saves the adapter model or creates a AlphaStarEcom order. */
class DirectPaymentRelay
{
    public function __construct(private XpayClient $bank, private Settings $settings, private PartnerPaymentCallback $callbacks) {}

    private function cache()
    {
        $store = config('acleda_direct.store');
        abort_unless(in_array(config("cache.stores.$store.driver"), ['file', 'redis', 'array'], true), 503);

        return Cache::store($store);
    }

    private function key(string $reference): string
    {
        return 'direct-payment:'.$reference;
    }

    public function load(string $reference): array
    {
        $value = $this->cache()->get($this->key($reference));
        abort_unless(is_string($value), 410, 'This payment session is no longer available.');
        $state = json_decode(Crypt::decryptString($value), true, 512, JSON_THROW_ON_ERROR);
        abort_unless($state['retain_until'] > now()->timestamp, 410, 'This payment session has expired.');

        return $state;
    }

    private function save(array $state): void
    {
        $this->cache()->put($this->key($state['reference']), Crypt::encryptString(json_encode($state, JSON_THROW_ON_ERROR)),
            max(1, $state['retain_until'] - now()->timestamp));
    }

    private function index(callable $change): void
    {
        $this->cache()->lock('direct-payment:index-lock', 10)->block(5, function () use ($change): void {
            $encrypted = $this->cache()->get('direct-payment:index');
            $index = $encrypted ? json_decode(Crypt::decryptString($encrypted), true, 512, JSON_THROW_ON_ERROR) : [];
            $index = $change($index);
            $this->cache()->put('direct-payment:index', Crypt::encryptString(json_encode($index, JSON_THROW_ON_ERROR)), 172800);
        });
    }

    public function open(array $data): array
    {
        $callback = PartnerPaymentCallback::registeredCallback($data['callbackurl']);
        abort_unless($callback && $this->callbacks->connectionOptions($callback['url']) !== null, 422,
            'Register a public HTTPS payment return URL in the vendor API-key settings first.');
        $profile = Settings::payLinkProfile();
        abort_unless($profile, 503, 'Direct payments are unavailable.');
        Settings::useProfile($profile);
        $this->settings->assertAvailable();
        $currency = strtoupper((string) config('acleda_direct.currency', 'USD'));
        abort_unless(in_array($currency, ['USD', 'KHR'], true), 503);
        abort_if($currency === 'KHR' && (float) $data['amount'] != floor((float) $data['amount']), 422, 'KHR requires a whole amount.');
        $amount = number_format((float) $data['amount'], 2, '.', '');
        // One payment attempt per caller reference. Without a reference every link open is a new attempt:
        // ACLEDA cancels a payment token that is loaded twice (error -85), so it must never be reused.
        $reference = (string) Str::uuid();
        $attempt = (isset($data['reference']) && is_string($data['reference']) && $data['reference'] !== '') ? $data['reference'] : $reference;
        $identity = hash('sha256', $callback['url'].'|'.$attempt);

        return $this->cache()->lock('direct-payment:open:'.$identity, 90)->block(3, function () use ($data, $callback, $profile, $currency, $amount, $reference, $identity): array {
            $existing = $this->cache()->get('direct-payment:identity:'.$identity);
            if ($existing) {
                $state = $this->load(Crypt::decryptString($existing));
                abort_unless($state['amount'] === $amount && $state['currency'] === $currency
                    && $state['channel'] === ($data['channel'] ?? 'card'), 409, 'This payment link already has different payment details.');

                return $state;
            }
            $state = [
                'reference' => $reference, 'identity' => $identity, 'amount' => $amount, 'currency' => $currency,
                'channel' => $data['channel'] ?? 'card', 'profile' => $profile, 'callback' => $callback['url'],
                'status' => 'PENDING', 'date' => now()->format('Y-m-d H:i:s'),
                'retain_until' => now()->addHours((int) config('acleda_direct.retention_hours', 24))->timestamp,
                'bank' => [], 'delivered' => null, 'due' => now()->timestamp + 60,
            ];
            // Reserve before contacting the bank: an ambiguous timeout must never auto-open a second charge.
            $this->save($state);
            $ttl = $state['retain_until'] - now()->timestamp;
            $this->cache()->put('direct-payment:identity:'.$identity, Crypt::encryptString($reference), $ttl);
            $this->index(function (array $index) use ($state): array {
                abort_if(count($index) >= 10000, 503, 'Direct payment capacity reached.');
                $index[$state['reference']] = ['until' => $state['retain_until'], 'identity' => $state['identity'], 'token' => null];

                return $index;
            });
            $state['bank'] = $this->bank->openSession($this->model($state), $state['channel']);
            $this->save($state);
            $this->cache()->put('direct-payment:token:'.hash('sha256', $state['bank']['paymenttokenid']), Crypt::encryptString($reference), $ttl);
            $this->index(function (array $index) use ($state): array {
                $index[$state['reference']]['token'] = hash('sha256', $state['bank']['paymenttokenid']);

                return $index;
            });

            return $state;
        });
    }

    public function model(array $state): AcledaPaymentSession
    {
        // In-memory adapter for the existing bank client; deliberately never persisted.
        return new AcledaPaymentSession([
            'reference' => $state['reference'], 'amount' => $state['amount'], 'currency' => $state['currency'],
            'context' => ['channel' => $state['channel'], 'acleda_env' => $state['profile']], 'bank_session' => $state['bank'],
        ]);
    }

    public function returnUrl(array $state): string
    {
        return URL::temporarySignedRoute('acleda.direct.return', Carbon::createFromTimestamp($state['retain_until']), ['reference' => $state['reference']]);
    }

    public function hosted(array $state): array
    {
        abort_unless(! empty($state['bank']['sessionid']), 503, 'The bank session could not be confirmed. Start a new payment attempt from the vendor.');
        Settings::useProfile($state['profile']);
        $b = $state['bank'];
        $return = $this->returnUrl($state);

        return ['action' => $this->bank->paymentPageUrl(), 'session' => $this->model($state), 'fields' => [
            'merchantID' => $this->settings->get('merchant_id'), 'sessionid' => $b['sessionid'],
            'paymenttokenid' => $b['paymenttokenid'], 'description' => substr($this->settings->get('description'), 0, 16),
            'expirytime' => $this->settings->get('expiry_minutes'), 'amount' => $state['amount'],
            'quantity' => '1', 'item' => '1', 'invoiceid' => $b['txid'], 'transactionID' => $b['txid'],
            'currencytype' => $state['currency'], 'successUrlToReturn' => $return, 'errorUrl' => $return,
        ]];
    }

    public function referenceForToken(string $token): ?string
    {
        if ($token === '') {
            return null;
        }
        $encrypted = $this->cache()->get('direct-payment:token:'.hash('sha256', $token));

        return $encrypted ? Crypt::decryptString($encrypted) : null;
    }

    public function reconcile(string $reference): array
    {
        return $this->cache()->lock($this->key($reference).':lock', 90)->block(3, function () use ($reference): array {
            $state = $this->load($reference);
            // A late authoritative success may replace expiry/cancellation. PAID never regresses.
            if ($state['status'] !== 'PAID' && ! empty($state['bank']['paymenttokenid'])) {
                $state['due'] = now()->timestamp + 60;
                $this->save($state);
                $result = $this->bank->status($this->model($state));
                $tx = $result['xTran'] ?? [];
                $code = (string) ($result['code'] ?? '');
                if (($tx['paymentTokenid'] ?? '') !== $state['bank']['paymenttokenid']
                    || (! empty($tx['txid']) && $tx['txid'] !== $state['bank']['txid'])) {
                    throw new \RuntimeException('The bank returned a different payment.');
                }
                $outcome = ['-21' => 'CANCELLED', '-22' => 'EXPIRED', '-30' => 'CANCELLED'][$code] ?? $state['status'];
                if ($code === '0' && (! empty($result['coreRefNum']) || (int) ($tx['confirmDate'] ?? 0) > 0)) {
                    abort_unless(is_numeric($tx['purchaseAmount'] ?? null)
                        && abs((float) $tx['purchaseAmount'] - (float) $state['amount']) < 0.000001
                        && ($tx['purchaseCurrency'] ?? null) === $state['currency'], 409, 'The bank amount or currency does not match.');
                    $outcome = 'PAID';
                }
                if ($state['status'] !== $outcome) {
                    $state['status'] = $outcome;
                    $state['date'] = now()->format('Y-m-d H:i:s');
                    $state['due'] = now()->timestamp;
                }
                $this->save($state);
            }

            return $state;
        });
    }

    public function fields(array $state): array
    {
        return ['payment_reference_id' => $state['reference'], 'amount' => $state['amount'],
            'currency' => $state['currency'], 'status' => $state['status'], 'payment_date' => $state['date']];
    }

    public function deliver(string $reference): bool
    {
        return $this->cache()->lock($this->key($reference).':lock', 90)->block(3, function () use ($reference): bool {
            $state = $this->load($reference);
            if ($state['delivered'] === $state['status']) {
                return true;
            }
            $state['due'] = now()->timestamp + 60;
            $this->save($state);
            $options = $this->callbacks->connectionOptions($state['callback']);
            if ($options === null) {
                return false;
            }
            try {
                $response = Http::asForm()->withoutRedirecting()->connectTimeout(2)->timeout(5)->withOptions($options)
                    ->post($state['callback'], $this->fields($state));
                if (! $response->successful()) {
                    return false;
                }
            } catch (\Throwable) {
                return false;
            }
            $state['delivered'] = $state['status'];
            if ($state['status'] === 'PAID') {
                $state['due'] = $state['retain_until'];
            }
            $this->save($state);

            return true;
        });
    }

    public function browserReturn(array $state): string
    {
        return $state['callback'].(str_contains($state['callback'], '?') ? '&' : '?')
            .http_build_query($this->fields($state), '', '&', PHP_QUERY_RFC3986);
    }

    /** Poll while retained, deliver changed states and delete expired technical files. */
    public function retryDue(): void
    {
        $references = [];
        $this->index(function (array $index) use (&$references): array {
            foreach ($index as $reference => $entry) {
                if ($entry['until'] <= now()->timestamp) {
                    $this->cache()->forget('direct-payment:identity:'.$entry['identity']);
                    if ($entry['token']) {
                        $this->cache()->forget('direct-payment:token:'.$entry['token']);
                    }
                    $this->cache()->forget($this->key($reference));
                    unset($index[$reference]);
                } else {
                    $references[] = $reference;
                }
            }

            return $index;
        });
        $due = [];
        foreach ($references as $reference) {
            try {
                $state = $this->load($reference);
                if ($state['due'] <= now()->timestamp) {
                    $due[$reference] = $state['due'];
                }
            } catch (\Throwable) {
                // Missing/expired state is never recreated.
            }
        }
        asort($due);
        $deadline = microtime(true) + 40;
        foreach (array_slice(array_keys($due), 0, 25) as $reference) {
            if (microtime(true) >= $deadline) {
                break;
            }
            try {
                $this->reconcile($reference);
                $this->deliver($reference);
            } catch (\Throwable) {
                // Retry next minute until the fixed retention deadline; never log private URLs/tokens.
            }
        }
        $this->pruneExpiredFiles();
    }

    private function pruneExpiredFiles(): void
    {
        $store = config('acleda_direct.store');
        if (config("cache.stores.$store.driver") !== 'file') {
            return;
        }
        $path = config("cache.stores.$store.path");
        if (! is_dir($path)) {
            return;
        }
        // This dedicated directory contains only Laravel cache files (10-digit expiry prefix).
        // Also handles stale files after a scheduler outage longer than the index retention.
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if (! $file->isFile() || $file->isLink()) {
                continue;
            }
            $handle = fopen($file->getPathname(), 'rb');
            if (! $handle) {
                continue;
            }
            if (flock($handle, LOCK_EX)) {
                $expiry = fread($handle, 10);
                if (ctype_digit($expiry) && (int) $expiry <= now()->timestamp) {
                    // Release before unlink for Windows; expired entries cannot be resurrected.
                    flock($handle, LOCK_UN);
                    fclose($handle);
                    @unlink($file->getPathname());

                    continue;
                }
                flock($handle, LOCK_UN);
            }
            fclose($handle);
        }
    }
}
