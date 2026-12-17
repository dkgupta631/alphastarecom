<?php

namespace App\Services\Acleda;

use App\Models\AcledaApiTransaction;
use App\Models\AcledaPaymentSession;
use Botble\Ecommerce\Enums\OrderAddressTypeEnum;
use Botble\Ecommerce\Enums\OrderStatusEnum;
use Botble\Ecommerce\Enums\ShippingMethodEnum;
use Botble\Ecommerce\Models\Customer;
use Botble\Ecommerce\Models\Order;
use Botble\Ecommerce\Models\OrderAddress;
use Botble\Ecommerce\Models\OrderHistory;
use Botble\Ecommerce\Models\OrderProduct;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * AlphaStarEcom Payment API: one call -> customer lookup/create -> automatic product basket that
 * matches the amount exactly -> order(s) -> ACLEDA Pay hosted page -> verified result ->
 * DB update -> signed callback to the calling platform.
 */
class ApiCheckoutService
{
    public const FINAL = ['PAID', 'FAILED', 'CANCELLED', 'EXPIRED'];

    public function __construct(private PaymentService $payments, private Settings $settings) {}

    /* ------------------------------------------------------------------ setup */

    public function ensureSchema(): void
    {
        if (Cache::get('acleda_api_schema_v1')) {
            return;
        }

        if (! Schema::hasTable('acleda_api_transactions')) {
            Schema::create('acleda_api_transactions', function (Blueprint $t): void {
                $t->id();
                $t->string('platform_code', 50);
                $t->string('reference', 100);
                $t->string('checkout_token', 120)->nullable()->index();
                $t->uuid('session_reference')->nullable()->index();
                $t->unsignedBigInteger('customer_id')->nullable()->index();
                $t->boolean('customer_created')->default(false);
                $t->decimal('amount', 15, 2);
                $t->string('currency', 3);
                $t->text('callback_url');
                $t->text('return_url')->nullable();
                $t->string('status', 20)->default('PENDING')->index();
                $t->json('order_ids')->nullable();
                $t->json('items')->nullable();
                $t->string('combo_hash', 64)->nullable()->index();
                $t->json('customer_payload')->nullable();
                $t->string('bank_txid', 64)->nullable();
                $t->string('bank_reference', 100)->nullable();
                $t->timestamp('paid_at')->nullable();
                $t->string('callback_status', 20)->nullable();
                $t->string('callback_sent_status', 20)->nullable();
                $t->unsignedInteger('callback_attempts')->default(0);
                $t->unsignedSmallInteger('callback_http_code')->nullable();
                $t->text('callback_response')->nullable();
                $t->timestamp('callback_sent_at')->nullable();
                $t->timestamps();
                $t->unique(['platform_code', 'reference']);
            });
        }

        Cache::forever('acleda_api_schema_v1', true);
    }

    public function platform(?string $code): ?array
    {
        $code = strtoupper(trim((string) $code));
        $platform = config('acleda_api.platforms.'.$code);

        if (! is_array($platform) || empty($platform['active'])) {
            return null;
        }

        return $platform + ['code' => $code];
    }

    public static function signatureBase(string $platform, string $reference, string $amount, string $callbackUrl): string
    {
        return $platform.'|'.$reference.'|'.$amount.'|'.$callbackUrl;
    }

    public function verifySignature(array $platform, string $base, ?string $signature): bool
    {
        $secret = (string) ($platform['secret'] ?? '');
        if ($secret === '') {
            return true; // platform without secret: signature not required
        }

        return is_string($signature) && $signature !== ''
            && hash_equals(hash_hmac('sha256', $base, $secret), strtolower($signature));
    }

    /** Callback / return URLs: https, public IP only, optional host allowlist per platform. */
    public function urlAllowed(string $url, array $platform): bool
    {
        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = strtolower($parts['host'] ?? '');

        if ($host === '' || ! in_array($scheme, config('acleda_api.allow_http_callback') ? ['https', 'http'] : ['https'], true)) {
            return false;
        }
        if (isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }

        $hosts = array_filter(array_map('strtolower', (array) ($platform['callback_hosts'] ?? [])));
        if ($hosts) {
            $ok = false;
            foreach ($hosts as $allowed) {
                if ($host === $allowed || str_ends_with($host, '.'.$allowed)) {
                    $ok = true;
                    break;
                }
            }
            if (! $ok) {
                return false;
            }
        }

        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);
        if (! $ips) {
            return false;
        }
        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return false;
            }
        }

        return true;
    }

    public function currency(): string
    {
        return strtoupper((string) get_application_currency()?->title);
    }

    /* --------------------------------------------------------------- customer */

    /** Finds the customer by email, then mobile; creates one when not found. */
    public function resolveCustomer(string $name, string $email, string $mobile): array
    {
        $email = strtolower(trim($email));
        $mobile = trim($mobile);
        $digits = preg_replace('/\D+/', '', $mobile);

        $customer = null;
        if ($email !== '') {
            $customer = Customer::query()->whereRaw('LOWER(email) = ?', [$email])->orderBy('id')->first();
        }
        if (! $customer && $digits !== '') {
            $variants = array_values(array_unique(array_filter([$mobile, $digits, '+'.$digits])));
            $customer = Customer::query()->whereIn('phone', $variants)->orderBy('id')->first();
        }
        if (! $customer && $name !== '' && $digits !== '') {
            $customer = Customer::query()->where('name', $name)
                ->whereRaw("REPLACE(REPLACE(REPLACE(phone,'+',''),' ',''),'-','') = ?", [$digits])->first();
        }

        if ($customer) {
            if (in_array((string) $customer->status, ['locked', 'blocked'], true)) {
                abort(response()->json(['success' => false, 'error_code' => 'CUSTOMER_BLOCKED', 'message' => 'This customer account is blocked.'], 403));
            }
            $dirty = false;
            if (! $customer->phone && $mobile !== '') {
                $customer->phone = $mobile;
                $dirty = true;
            }
            if (! $customer->email && $email !== '') {
                $customer->email = $email;
                $dirty = true;
            }
            if ($dirty) {
                $customer->save();
            }

            return [$customer, false];
        }

        $customer = new Customer;
        $customer->forceFill([
            'name' => $name,
            'email' => $email ?: null,
            'phone' => $mobile ?: null,
            'password' => Hash::make(Str::random(32)),
            'status' => 'activated',
            'confirmed_at' => now(),
        ])->save();

        return [$customer, true];
    }

    /* ---------------------------------------------------------- product basket */

    private function scale(string $currency): int
    {
        return $currency === 'KHR' ? 1 : 100;
    }

    private function effectivePrice(object $p): float
    {
        $price = (float) $p->price;
        $sale = (float) ($p->sale_price ?? 0);
        if ($sale > 0 && $sale < $price) {
            $now = now();
            $startOk = empty($p->start_date) || $now->gte($p->start_date);
            $endOk = empty($p->end_date) || $now->lte($p->end_date);
            if ((int) ($p->sale_type ?? 0) === 0 || ($startOk && $endOk)) {
                return $sale;
            }
        }

        return $price;
    }

    private function sellable(object $p): bool
    {
        $allowOos = (bool) ($p->allow_checkout_when_out_of_stock ?? false);
        if ($allowOos) {
            return true;
        }
        if (($p->stock_status ?? '') === 'out_of_stock') {
            return false;
        }

        return ! ((int) ($p->with_storehouse_management ?? 0) && (int) ($p->quantity ?? 0) <= 0);
    }

    /** All published, purchasable products (simple products + variations), priced in minor units. */
    public function catalogue(string $currency): array
    {
        $scale = $this->scale($currency);
        $hasStore = Schema::hasColumn('ec_products', 'store_id');
        $out = [];

        $simple = DB::table('ec_products as p')
            ->where('p.status', 'published')->where('p.is_variation', 0)
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('ec_product_variations as v')->whereColumn('v.configurable_product_id', 'p.id'))
            ->select('p.*')->get();

        $variations = DB::table('ec_products as p')
            ->join('ec_product_variations as v', 'v.product_id', '=', 'p.id')
            ->join('ec_products as parent', 'parent.id', '=', 'v.configurable_product_id')
            ->where('parent.status', 'published')->where('p.is_variation', 1)
            ->select('p.*', 'parent.name as parent_name', 'parent.images as parent_images',
                $hasStore ? 'parent.store_id as parent_store_id' : DB::raw('NULL as parent_store_id'))
            ->get();

        foreach ($simple->concat($variations) as $p) {
            if (! $this->sellable($p)) {
                continue;
            }
            $minor = (int) round($this->effectivePrice($p) * $scale);
            if ($minor <= 0) {
                continue;
            }
            $images = json_decode((string) ($p->images ?: ($p->parent_images ?? '')), true);
            $out[(int) $p->id] = [
                'id' => (int) $p->id,
                'name' => (string) (! empty($p->parent_name) ? $p->parent_name : $p->name),
                'sku' => $p->sku ?? null,
                'minor' => $minor,
                'available_quantity' => (int) ($p->with_storehouse_management ?? 0) && empty($p->allow_checkout_when_out_of_stock)
                    ? (int) $p->quantity
                    : null,
                'image' => is_array($images) ? (array_values($images)[0] ?? null) : null,
                'store_id' => $hasStore ? (int) (($p->store_id ?? null) ?: ($p->parent_store_id ?? 0)) : 0,
                'weight' => (float) ($p->weight ?? 0),
                'product_type' => $p->product_type ?? 'physical',
            ];
        }

        return $out;
    }

    private static function hashCombo(array $combo): string
    {
        ksort($combo);

        return hash('sha256', json_encode($combo));
    }

    /**
     * Picks products (with quantities) whose total equals $target minor units exactly.
     * Random search first (different basket every time), DP fallback for hard amounts.
     * Returns [product_id => qty] or null when no exact combination exists.
     */
    public function pickCombination(array $catalogue, int $target): ?array
    {
        $maxQty = max(1, (int) config('acleda_api.max_line_quantity', 999));
        $cands = array_values(array_filter($catalogue, fn ($p) => $p['minor'] <= $target));
        $n = count($cands);
        if ($n === 0) {
            return null;
        }

        $recent = AcledaApiTransaction::query()->whereNotNull('combo_hash')->latest('id')
            ->limit((int) config('acleda_api.recent_combinations', 300))->pluck('combo_hash')->flip()->all();

        $byPrice = [];
        foreach ($cands as $p) {
            $byPrice[$p['minor']][] = $p['id'];
        }
        $prices = array_keys($byPrice);
        $fallback = null;
        $found = [];

        for ($attempt = 0; $attempt < 4000; $attempt++) {
            $combo = [];
            $rem = $target;
            $k = random_int(0, min(3, $n - 1));
            if ($k > 0) {
                $keys = (array) array_rand($cands, $k);
                shuffle($keys);
                foreach ($keys as $key) {
                    $p = $cands[$key];
                    $maxq = intdiv($rem - 1, $p['minor']);
                    if ($maxq < 1) {
                        continue;
                    }
                    $q = random_int(1, max(1, min($maxq, $maxQty, 1 + intdiv($maxq, 3))));
                    $combo[$p['id']] = $q;
                    $rem -= $q * $p['minor'];
                }
            }

            $closers = [];
            foreach ($prices as $price) {
                if ($rem % $price === 0 && intdiv($rem, $price) <= $maxQty) {
                    foreach ($byPrice[$price] as $id) {
                        if (! isset($combo[$id])) {
                            $closers[] = [$id, intdiv($rem, $price)];
                        }
                    }
                }
            }
            if (! $closers) {
                continue;
            }
            [$id, $q] = $closers[array_rand($closers)];
            $combo[$id] = $q;

            $hash = self::hashCombo($combo);
            if (! isset($recent[$hash])) {
                $found[$hash] = $combo;
                if (count($found) >= 30) {
                    break;
                }
            }
            $fallback ??= $combo;
        }

        if ($found) {
            // prefer natural baskets (small quantities), still random among the best ones
            usort($found, fn ($a, $b) => max($a) <=> max($b) ?: array_sum($a) <=> array_sum($b));

            return $found[array_rand(array_slice($found, 0, 5))];
        }

        return $this->dpCombination($cands, $target, $maxQty, $recent) ?? $fallback;
    }

    private function dpCombination(array $cands, int $target, int $maxQty, array $recent): ?array
    {
        shuffle($cands);
        $cands = array_slice($cands, 0, 40);
        // every reachable sum is a multiple of gcd(prices); reduce the table size by it
        $gp = 0;
        foreach ($cands as $p) {
            $gp = $this->gcd($gp, $p['minor']);
        }
        if ($gp === 0 || $target % $gp !== 0) {
            return null;
        }
        $T = intdiv($target, $gp);
        if ($T > 1_000_000) {
            return null;
        }
        $w = array_map(fn ($p) => intdiv($p['minor'], $gp), $cands);
        $from = new \SplFixedArray($T + 1);
        $from[0] = -2;
        for ($v = 1; $v <= $T; $v++) {
            foreach ($w as $j => $wj) {
                if ($wj <= $v && $from[$v - $wj] !== null) {
                    $from[$v] = $j;
                    break;
                }
            }
        }
        if ($from[$T] === null) {
            return null;
        }
        $combo = [];
        for ($v = $T; $v > 0; $v -= $w[$from[$v]]) {
            $id = $cands[$from[$v]]['id'];
            $combo[$id] = ($combo[$id] ?? 0) + 1;
        }
        foreach ($combo as $q) {
            if ($q > $maxQty) {
                return null;
            }
        }

        return $combo;
    }

    private function gcd(int $a, int $b): int
    {
        while ($b !== 0) {
            [$a, $b] = [$b, $a % $b];
        }

        return abs($a);
    }

    /* ----------------------------------------------------------------- orders */

    /** Creates one order per store (marketplace rules) for the picked basket. */
    public function createOrders(?Customer $customer, array $combo, array $catalogue, string $currency, string $platform, string $reference, int $extraMinor = 0, ?string $phone = null): array
    {
        $scale = $this->scale($currency);
        $hasOrderStore = Schema::hasColumn('ec_orders', 'store_id');
        $token = md5(Str::uuid().microtime());
        $groups = [];
        $items = [];

        foreach ($combo as $id => $qty) {
            $p = $catalogue[$id];
            $groups[$hasOrderStore ? $p['store_id'] : 0][] = [$p, $qty];
        }

        $address = $customer ? DB::table('ec_customer_addresses')->where('customer_id', $customer->id)
            ->orderByDesc('is_default')->first() : null;

        $orderIds = [];
        foreach ($groups as $storeId => $lines) {
            $minorTotal = array_sum(array_map(fn ($l) => $l[0]['minor'] * $l[1], $lines));
            $subtotal = round($minorTotal / $scale, 2);
            $amount = round(($minorTotal + $extraMinor) / $scale, 2);
            $extraMinor = 0; // Allocate the difference to one order only.

            $order = new Order;
            $order->forceFill(array_filter([
                'user_id' => $customer?->id,
                'status' => OrderStatusEnum::PENDING,
                'amount' => $amount,
                'sub_total' => $subtotal,
                'tax_amount' => 0,
                'shipping_amount' => 0,
                'discount_amount' => 0,
                'shipping_method' => ShippingMethodEnum::DEFAULT,
                'description' => 'API order — '.$platform.' ref '.$reference,
                'is_confirmed' => 0,
                'is_finished' => 0,
                'token' => $token,
                'store_id' => $hasOrderStore && $storeId ? $storeId : null,
            ], fn ($v) => $v !== null));
            $order->save();

            OrderAddress::query()->create([
                'order_id' => $order->id,
                'type' => OrderAddressTypeEnum::SHIPPING,
                'name' => $customer?->name ?? 'External payment',
                'email' => $customer?->email,
                'phone' => $phone ?? $customer?->phone,
                'country' => $address->country ?? 'KH',
                'state' => $address->state ?? null,
                'city' => $address->city ?? null,
                'address' => $address->address ?? '-',
                'zip_code' => $address->zip_code ?? null,
            ]);

            foreach ($lines as [$p, $qty]) {
                $price = round($p['minor'] / $scale, 2);
                OrderProduct::query()->create([
                    'order_id' => $order->id,
                    'product_id' => $p['id'],
                    'product_name' => $p['name'],
                    'product_image' => $p['image'],
                    'qty' => $qty,
                    'weight' => $p['weight'] * $qty,
                    'price' => $price,
                    'tax_amount' => 0,
                    'options' => [],
                    'product_type' => $p['product_type'],
                ]);
                $items[] = [
                    'order_code' => $order->code,
                    'product_id' => $p['id'],
                    'name' => $p['name'],
                    'sku' => $p['sku'],
                    'qty' => $qty,
                    'price' => number_format($price, 2, '.', ''),
                    'line_total' => number_format(($p['minor'] * $qty) / $scale, 2, '.', ''),
                ];
            }

            try {
                OrderHistory::query()->create([
                    'action' => 'create_order',
                    'description' => 'Order created via Payment API ('.$platform.', ref '.$reference.')',
                    'order_id' => $order->id,
                ]);
            } catch (\Throwable $e) {
                report($e);
            }

            $orderIds[] = $order->id;
        }

        return [$orderIds, $token, $items];
    }

    /** Opens a new ACLEDA session for the transaction's orders and returns the hosted-page URL. */
    public function openPayment(AcledaApiTransaction $tx): array
    {
        $session = $this->payments->create([
            'amount' => (float) $tx->amount,
            'currency' => $tx->currency,
            'order_id' => $tx->order_ids,
            'customer_id' => $tx->customer_id,
            'checkout_token' => $tx->checkout_token,
        ], Settings::channel((string) config('acleda_api.channel', 'card')));

        $tx->update(['session_reference' => $session->reference, 'status' => 'PENDING']);

        return [$session, $this->payments->redirectUrl($session)];
    }

    /* ------------------------------------------------------- status & callback */

    public function forSession(AcledaPaymentSession $session): ?AcledaApiTransaction
    {
        if (! $session->checkout_token || ! Schema::hasTable('acleda_api_transactions')) {
            return null;
        }

        return AcledaApiTransaction::query()->where('checkout_token', $session->checkout_token)->first();
    }

    /** Copies the verified ACLEDA result to the API transaction and notifies the platform. */
    public function syncFromSession(AcledaPaymentSession $session): ?AcledaApiTransaction
    {
        $tx = $this->forSession($session);
        if (! $tx) {
            return null;
        }

        $session = $session->fresh();
        $status = $session->status;
        $isCurrent = $tx->session_reference === $session->reference;

        if ($tx->status !== 'PAID' && ($status === 'PAID' || ($isCurrent && in_array($status, self::FINAL, true)))) {
            $bank = (array) ($session->bank_session ?? []);
            $payment = DB::table('payments')->where('charge_id', 'acleda-'.$session->reference)->first();
            $meta = $payment ? (json_decode((string) ($payment->metadata ?? ''), true) ?: []) : [];

            $tx->update([
                'status' => $status,
                'session_reference' => $session->reference,
                'bank_txid' => $bank['txid'] ?? null,
                'bank_reference' => $meta['bank_reference'] ?? null,
                'paid_at' => $status === 'PAID' ? ($session->settled_at ?? now()) : null,
            ]);
        }

        $tx = $tx->fresh();
        $this->deliverCallback($tx);

        return $tx;
    }

    /** Asks ACLEDA for the latest result of the current session (used by the status endpoint). */
    public function refresh(AcledaApiTransaction $tx): AcledaApiTransaction
    {
        if ($tx->session_reference && ! in_array($tx->status, self::FINAL, true)) {
            $session = AcledaPaymentSession::query()->where('reference', $tx->session_reference)->first();
            if ($session) {
                try {
                    $session = $this->payments->reconcile($session);
                } catch (\Throwable $e) {
                    report($e);
                }
                $this->syncFromSession($session);
            }
        } else {
            $this->deliverCallback($tx); // retry a failed delivery
        }

        return $tx->fresh();
    }

    public function payload(AcledaApiTransaction $tx): array
    {
        $codes = Order::query()->whereIn('id', (array) $tx->order_ids)->pluck('code')->all();

        return [
            'event' => 'payment.status',
            'platform_code' => $tx->platform_code,
            'reference' => $tx->reference,
            'status' => $tx->status,
            'amount' => number_format((float) $tx->amount, 2, '.', ''),
            'currency' => $tx->currency,
            'transaction_id' => $tx->session_reference,
            'bank_txid' => $tx->bank_txid,
            'bank_reference' => $tx->bank_reference,
            'payment_method' => 'ACLEDA_PAY',
            'paid_at' => $tx->paid_at?->toIso8601String(),
            'customer' => [
                'id' => $tx->customer_id,
                'name' => $tx->customer_payload['name'] ?? null,
                'email' => $tx->customer_payload['email'] ?? null,
                'mobile' => $tx->customer_payload['mobile'] ?? null,
            ],
            'order_codes' => $codes,
            'items' => $tx->items,
            'timestamp' => now()->toIso8601String(),
        ];
    }

    /** Sends the final status once (retried on the next sync/status call if it failed). */
    public function deliverCallback(AcledaApiTransaction $tx): void
    {
        if (! in_array($tx->status, self::FINAL, true) || $tx->callback_sent_status === $tx->status || $tx->callback_attempts >= 20) {
            return;
        }

        $lock = Cache::lock('acleda-api-cb-'.$tx->id, 20);
        if (! $lock->get()) {
            return;
        }

        try {
            $tx = $tx->fresh();
            if ($tx->callback_sent_status === $tx->status) {
                return;
            }
            $platform = $this->platform($tx->platform_code) ?? ['secret' => ''];
            $body = json_encode($this->payload($tx), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            $headers = ['X-KHBiz-Event' => 'payment.status', 'X-KHBiz-Reference' => $tx->reference];
            if (! empty($platform['secret'])) {
                $headers['X-KHBiz-Signature'] = hash_hmac('sha256', $body, $platform['secret']);
            }

            $code = null;
            $resp = '';
            try {
                $r = Http::withHeaders($headers)->withBody($body, 'application/json')
                    ->connectTimeout(5)->timeout(10)->withoutRedirecting()->post($tx->callback_url);
                $code = $r->status();
                $resp = substr((string) $r->body(), 0, 1000);
                $ok = $r->successful();
            } catch (\Throwable $e) {
                $ok = false;
                $resp = substr($e->getMessage(), 0, 500);
            }

            $tx->update([
                'callback_status' => $ok ? 'SENT' : 'FAILED',
                'callback_sent_status' => $ok ? $tx->status : $tx->callback_sent_status,
                'callback_attempts' => $tx->callback_attempts + 1,
                'callback_http_code' => $code,
                'callback_response' => $resp,
                'callback_sent_at' => now(),
            ]);

            if (! $ok) {
                Log::warning('Payment API callback failed', ['reference' => $tx->reference, 'http' => $code]);
            }
        } finally {
            $lock->release();
        }
    }
}
