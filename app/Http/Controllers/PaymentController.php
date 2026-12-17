<?php

namespace App\Http\Controllers;

use App\Http\Middleware\CheckoutLocale;
use App\Models\AcledaPaymentSession;
use App\Services\Acleda\ApiCheckoutService;
use App\Services\Acleda\CharityPayLink;
use App\Services\Acleda\DirectPaymentRelay;
use App\Services\Acleda\PartnerPayLink;
use App\Services\Acleda\PartnerPaymentCallback;
use App\Services\Acleda\PaymentService;
use App\Services\Acleda\Settings;
use Botble\Ecommerce\Models\Customer;
use Botble\Language\Facades\Language;
use Botble\Media\Facades\RvMedia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    /** Max quantity of one product line */
    protected int $maxQty = 50;

    /** How many recent baskets to remember so the same one is not reused */
    protected int $recentLimit = 200;

    protected string $recentKey = 'payment_page_recent_combos';

    public function page(Request $request)
    {
        if (! $customer = auth('customer')->user()) {
            return $this->payLinkLogin('payment.page.form', $request->only(['reference', 'amount', 'callbackurl', 'language', 'channel']));
        }

        // Payment details come from the link. Contact details come from the AlphaStarEcom account.
        $prefill = array_map(
            fn ($v) => is_string($v) ? trim($v) : '',
            $request->only(['reference', 'amount', 'callbackurl', 'language', 'channel'])
        );

        $prefill += $this->customerDetails($customer);

        $reference = $prefill['reference'] ?? '';
        if (! is_string($reference) || ! preg_match('/^[A-Za-z0-9_\-]{1,64}$/', $reference)) {
            $reference = $this->makeReference();
        }

        return view('payment.page', [
            'reference' => old('reference', $reference),
            'prefill' => $prefill,
            'customer' => $customer,
            'languages' => $this->languageOptions(),
            'logo' => $this->logoUrl(),
            'selectedLanguage' => $this->resolveLanguage($prefill['language'] ?? '') ?? $this->currentLanguage($request),
            'input' => null,
            'minAmount' => $this->minProductPrice(),
        ]);
    }

    public function submit(Request $request, ApiCheckoutService $api, PaymentService $payments)
    {
        $customer = auth('customer')->user();
        abort_unless($customer, 403, 'Sign in to AlphaStarEcom to continue with payment.');

        $data = $request->validate([
            'reference' => ['nullable', 'string', 'regex:/^[A-Za-z0-9_-]{1,64}$/D'],
            'amount' => ['required', 'numeric', 'min:0.01', 'regex:/^\d{1,12}(?:\.\d{1,2})?$/D'],
            'callbackurl' => ['required', 'string', 'url:https', 'max:500'],
            'language' => ['nullable', 'string', 'max:20'],
            'channel' => ['nullable', 'in:card,khqr'],
        ]);
        // Existing customer email only: store base64_encode(callback URL) in vendor_secret_key.
        DB::table('ec_customers')->where('email', $customer->email)
            ->update(['vendor_secret_key' => base64_encode($data['callbackurl']), 'updated_at' => now()]);
        $callback = PartnerPaymentCallback::registeredCallback($data['callbackurl']);
        abort_unless($callback, 422, 'This payment callback is not registered with AlphaStarEcom.');

        return $this->startPayment($customer, $api, $payments, $data, $callback);
    }

    public function partner(Request $request, PartnerPayLink $payLink)
    {
        $payLink->verifiedIntent($request);
        $parameters = $request->only('intent');

        return redirect()->route('payment.page.go', $parameters)->header('Referrer-Policy', 'no-referrer');
    }

    public function charity(Request $request, CharityPayLink $payLink)
    {
        $intent = $payLink->verifiedIntent($request);

        return redirect()->route('payment.page.go', $intent)->header('Referrer-Policy', 'no-referrer');
    }

    public function go(Request $request, ApiCheckoutService $api, PaymentService $payments, CharityPayLink $payLink)
    {
        if ($request->query->has('intent')) {
            $intent = app(PartnerPayLink::class)->verifiedIntent($request);

            // The verified vendor intent authorizes this guest payment. Do not
            // require or attach the browser's AlphaStarEcom customer session.
            return $this->startPayment(null, $api, $payments, [
                ...$intent,
                'reference' => $intent['order_id'],
            ], [
                'url' => PartnerPaymentCallback::forOrder($intent['return_url'], $intent['order_id']),
                'registered_url' => $intent['return_url'],
                'order_id' => $intent['order_id'],
                'key' => $intent['payment_key'],
                'result_key' => Crypt::encryptString($intent['result_key']),
            ]);
        }

        if ($request->query->has('signature') || (is_string($request->query('order_id')) && str_starts_with($request->query('order_id'), 'paylink-'))) {
            $intent = $payLink->verifiedIntent($request);

            return $this->startPayment(null, $api, $payments, [
                ...$intent,
                'reference' => $intent['order_id'],
            ], [
                'url' => config('charity_paylink.return_url').'?'.http_build_query(['order_id' => $intent['order_id']]),
                'charity_order_id' => $intent['order_id'],
            ]);
        }

        // Documented direct gateway: no customer login, product basket or business records.
        return app(DirectPaymentController::class)->start($request, app(DirectPaymentRelay::class));
    }

    private function startPayment(?Customer $customer, ApiCheckoutService $api, PaymentService $payments, array $data, array $callback)
    {
        $currency = $api->currency();
        abort_unless(in_array($currency, ['USD', 'KHR'], true) && ($data['currency'] ?? $currency) === $currency,
            422, 'AlphaStarEcom cannot charge this currency.');
        $scale = $currency === 'KHR' ? 1 : 100;
        $amount = (float) $data['amount'];
        $target = (int) round($amount * $scale);
        abort_if($target <= 0 || abs($target / $scale - $amount) > 0.000001, 422, 'Invalid amount for the AlphaStarEcom checkout currency.');
        $details = $customer ? $this->customerDetails($customer) : ['mobile' => ''];
        abort_if($customer && $details['mobile'] === '', 422, 'Add a phone number to your AlphaStarEcom account or address, then reopen the payment link.');

        $reference = $data['reference'] ?? $this->makeReference();
        $channel = $data['channel'] ?? 'card';
        $callback['key'] ??= hash('sha256', $callback['url']."\n".$reference);
        $lock = Cache::lock('alphastarecom-paylink:'.$callback['key'], 120);
        abort_unless($lock->get(), 409, 'This payment is already being opened.');
        try {
            $session = AcledaPaymentSession::query()->where('context->partner_callback->key', $callback['key'])->first();
            if ($session) {
                // A valid intent may resume a link opened before guest checkout
                // was introduced, without rewriting its original customer.
                abort_unless(($customer === null || (int) $session->context['customer_id'] === (int) $customer->id)
                    && $session->currency === $currency
                    && (int) round((float) $session->amount * $scale) === $target
                    && $session->context['channel'] === $channel, 409, 'This payment reference already exists.');
            } else {
                $profile = Settings::payLinkProfile();
                abort_if($profile === null, 503, 'AlphaStarEcom payment links are unavailable.');
                Settings::useProfile($profile);
                abort_unless(app(Settings::class)->configured(), 503, 'AlphaStarEcom payment links are unavailable.');

                $catalogue = $api->catalogue($currency);
                $combo = $this->pickCombination($catalogue, $target);
                $combo ??= $this->pickPartialCombination($catalogue, $target);
                abort_unless($combo, 422, 'AlphaStarEcom could not create an order for this amount.');
                $basketTotal = array_sum(array_map(fn ($line) => $line['qty'] * $line['minor'], $combo));

                [$orderIds, $token] = DB::transaction(fn () => $api->createOrders(
                    $customer, array_map(fn ($line) => $line['qty'], $combo),
                    $catalogue, $currency, 'pay-link', $reference, $target - $basketTotal, $details['mobile'],
                ));
                $this->rememberCombo($combo);
                $session = $payments->create([
                    'checkout_token' => $token,
                    'customer_id' => $customer?->id,
                    'order_id' => $orderIds,
                    'amount' => $amount,
                    'currency' => $currency,
                ], $channel, $callback);
            }
        } finally {
            $lock->release();
        }

        if ($locale = $this->resolveLanguage($data['language'] ?? '')) {
            session(['language' => $locale]);
            Cookie::queue(CheckoutLocale::COOKIE, $locale, 60 * 24 * 365);
        }

        $url = $session->status === 'PENDING' && $session->expires_at->isFuture()
            ? $payments->redirectUrl($session)
            : $payments->returnUrl($session);

        return redirect()->to($url)->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer');
    }

    private function payLinkLogin(string $route, array $parameters)
    {
        return redirect()->route('customer.login', [
            'redirect' => route($route, $parameters, false),
        ])->header('Referrer-Policy', 'no-referrer');
    }

    private function customerDetails(Customer $customer): array
    {
        $phone = $customer->phone ?: DB::table('ec_customer_addresses')->where('customer_id', $customer->id)
            ->orderByDesc('is_default')->orderByDesc('id')->value('phone');

        return [
            'name' => $customer->name,
            'email' => $customer->email,
            'mobile' => preg_replace('/\D/', '', (string) $phone),
        ];
    }

    /* ------------------------------------------------------------ product picker */

    /**
     * Returns [product_id => ['qty' => int, 'minor' => int]] whose total equals $target exactly,
     * or null. Random search gives a different basket each time; DP is the fallback.
     */
    protected function pickCombination(array $catalogue, int $target): ?array
    {
        $cands = array_values(array_filter($catalogue, fn ($p) => $p['minor'] > 0 && $p['minor'] <= $target));
        if (! $cands) {
            return null;
        }

        $recent = array_flip(Cache::get($this->recentKey, []));
        $found = [];
        $fresh = [];

        $byMinor = [];
        foreach ($cands as $p) {
            $byMinor[$p['minor']][] = $p;
        }

        for ($i = 0; $i < 600 && count($fresh) < 8; $i++) {
            $combo = $this->randomCombo($cands, $byMinor, $target);
            if (! $combo) {
                continue;
            }
            $hash = $this->hashCombo($combo);
            $found[$hash] = $combo;
            if (! isset($recent[$hash])) {
                $fresh[$hash] = $combo;
            }
        }

        if (! $found) {
            $combo = $this->dpCombo($cands, $target);
            if (! $combo) {
                return null;
            }
            $found[$this->hashCombo($combo)] = $combo;
        }

        $pool = $fresh ?: $found;

        return $pool[array_rand($pool)];
    }

    /** Fill as much of the requested amount as possible without exceeding the stock available. */
    protected function pickPartialCombination(array $catalogue, int $target): array
    {
        $products = array_values(array_filter($catalogue, fn ($product) => $product['minor'] > 0 && $product['minor'] <= $target));
        usort($products, fn ($left, $right) => $right['minor'] <=> $left['minor']);

        $remaining = $target;
        $combo = [];
        foreach ($products as $product) {
            $quantity = min($this->maxQty, $product['available_quantity'] ?? $this->maxQty, intdiv($remaining, $product['minor']));
            if ($quantity > 0) {
                $combo[$product['id']] = ['qty' => $quantity, 'minor' => $product['minor']];
                $remaining -= $quantity * $product['minor'];
            }
        }

        return $combo;
    }

    protected function randomCombo(array $cands, array $byMinor, int $target): ?array
    {
        $lines = random_int(1, min(4, count($cands)));
        $remaining = $target;
        $combo = [];

        shuffle($cands);
        foreach (array_slice($cands, 0, $lines - 1) as $p) {
            $maxQ = min($this->maxQty, $p['available_quantity'] ?? $this->maxQty, intdiv($remaining - 1, $p['minor']));
            if ($maxQ < 1) {
                continue;
            }
            $qty = random_int(1, min($maxQ, 5));
            $combo[$p['id']] = ['qty' => $qty, 'minor' => $p['minor']];
            $remaining -= $qty * $p['minor'];
        }

        if ($remaining === 0) {
            return $combo;
        }

        // Last line must close the gap exactly
        $closers = [];
        foreach ($byMinor as $minor => $products) {
            if ($remaining % $minor === 0 && intdiv($remaining, $minor) <= $this->maxQty) {
                foreach ($products as $p) {
                    if (! isset($combo[$p['id']]) && intdiv($remaining, $minor) <= ($p['available_quantity'] ?? $this->maxQty)) {
                        $closers[] = $p;
                    }
                }
            }
        }
        if (! $closers) {
            return null;
        }

        $p = $closers[array_rand($closers)];
        $combo[$p['id']] = ['qty' => intdiv($remaining, $p['minor']), 'minor' => $p['minor']];

        return $combo;
    }

    /** Unbounded subset-sum with shuffled product order (different result each run). */
    protected function dpCombo(array $cands, int $target): ?array
    {
        $g = $target;
        foreach ($cands as $p) {
            $g = $this->gcd($g, $p['minor']);
        }
        $t = intdiv($target, $g);
        if ($t > 2000000 || $t * count($cands) > 60000000) {
            return null;
        }

        shuffle($cands);
        $from = new \SplFixedArray($t + 1);
        $from[0] = -1;
        foreach ($cands as $i => $p) {
            $c = intdiv($p['minor'], $g);
            for ($s = $c; $s <= $t; $s++) {
                if ($from[$s] === null && $from[$s - $c] !== null) {
                    $from[$s] = $i;
                }
            }
            if ($from[$t] !== null) {
                break;
            }
        }
        if ($from[$t] === null) {
            return null;
        }

        $combo = [];
        for ($s = $t; $s > 0;) {
            $p = $cands[$from[$s]];
            $combo[$p['id']] ??= ['qty' => 0, 'minor' => $p['minor']];
            $combo[$p['id']]['qty']++;
            if ($combo[$p['id']]['qty'] > min($this->maxQty, $p['available_quantity'] ?? $this->maxQty)) {
                return null;
            }
            $s -= intdiv($p['minor'], $g);
        }

        return $combo;
    }

    protected function gcd(int $a, int $b): int
    {
        while ($b) {
            [$a, $b] = [$b, $a % $b];
        }

        return max(1, $a);
    }

    protected function hashCombo(array $combo): string
    {
        $flat = array_map(fn ($l) => $l['qty'], $combo);
        ksort($flat);

        return md5(json_encode($flat));
    }

    protected function rememberCombo(array $combo): void
    {
        $list = Cache::get($this->recentKey, []);
        $list[] = $this->hashCombo($combo);
        Cache::put($this->recentKey, array_slice($list, -$this->recentLimit), now()->addDays(30));
    }

    /* ------------------------------------------------------------ language */

    protected function logoUrl(): ?string
    {
        try {
            $logo = function_exists('theme_option') ? theme_option('logo') : null;

            return $logo ? RvMedia::getImageUrl($logo) : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** Active storefront languages: [locale => ['name' => ..., 'flag' => svg]] */
    protected function languageOptions(): array
    {
        $options = [];
        try {
            foreach (Language::getSupportedLocales() as $key => $info) {
                $name = (string) ($info['lang_name'] ?? $key);
                $options[(string) $key] = [
                    'name' => $name,
                    'flag' => function_exists('language_flag') ? language_flag($info['lang_flag'] ?? null, $name, 16) : '',
                ];
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return $options;
    }

    /** Accepts a locale (th), lang_code (en_GB / en-gb) or language name; returns the supported locale or null. */
    protected function resolveLanguage(?string $value): ?string
    {
        $value = str_replace('-', '_', trim((string) $value));
        if ($value === '') {
            return null;
        }

        try {
            foreach (Language::getSupportedLocales() as $key => $info) {
                foreach ([(string) $key, (string) ($info['lang_code'] ?? ''), (string) ($info['lang_locale'] ?? ''), (string) ($info['lang_name'] ?? '')] as $candidate) {
                    if ($candidate !== '' && strcasecmp(str_replace('-', '_', $candidate), $value) === 0) {
                        return (string) $key;
                    }
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return null;
    }

    /** Visitor's remembered language, otherwise the default language. */
    protected function currentLanguage(Request $request): ?string
    {
        $remembered = $request->cookie(CheckoutLocale::COOKIE) ?: session('language');

        try {
            return $this->resolveLanguage(is_string($remembered) ? $remembered : '') ?? Language::getDefaultLocale();
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** Lowest product price (ec_products.price) of published products, 0 if none. */
    protected function minProductPrice(): float
    {
        try {
            return (float) DB::table('ec_products')
                ->where('status', 'published')
                ->whereNotNull('price')
                ->where('price', '>', 0)
                ->min('price');
        } catch (\Throwable $e) {
            Log::warning('payment.page could not load minimum product price', ['error' => $e->getMessage()]);

            return 0.0;
        }
    }

    protected function formatAmount(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }

    protected function makeReference(): string
    {
        return 'KHB'.now()->format('ymdHis').strtoupper(Str::random(12));
    }
}
