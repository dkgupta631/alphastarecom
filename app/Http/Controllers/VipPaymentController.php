<?php

namespace App\Http\Controllers;

use App\Http\Middleware\CheckoutLocale;
use App\Services\Acleda\ApiCheckoutService;
use App\Services\TechnicalSupportCharge;
use Botble\Ecommerce\Facades\Cart;
use Botble\Ecommerce\Facades\OrderHelper;
use Botble\Ecommerce\Http\Controllers\Fronts\PublicCheckoutController;
use Botble\Ecommerce\Models\Customer;
use Botble\Ecommerce\Models\Product;
use Botble\Language\Facades\Language;
use Botble\Media\Facades\RvMedia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class VipPaymentController extends Controller
{
    /** Max quantity of one product line */
    protected int $maxQty = 50;

    /** How many recent baskets to remember so the same one is not reused */
    protected int $recentLimit = 200;

    protected string $recentKey = 'payment_page_recent_combos';

    public function page(Request $request)
    {
        // Pre-fill from URL query string, e.g. /payment/page?amount=110&name=jack
        $prefill = array_map(
            fn ($v) => is_string($v) ? trim($v) : '',
            $request->only(['reference', 'amount', 'callbackurl', 'name', 'email', 'mobile', 'language', 'channel'])
        );

        // Reference passed in the link is kept exactly as given (must be 16 letters/numbers, checked on submit)
        $reference = $prefill['reference'] ?? '';
        if ($reference === '') {
            $reference = $this->makeReference();
        }

        return view('payment.page', [
            'reference' => old('reference', $reference),
            'prefill' => $prefill,
            'customer' => null,
            'languages' => $this->languageOptions(),
            'logo' => $this->logoUrl(),
            'selectedLanguage' => $this->resolveLanguage($prefill['language'] ?? '') ?? $this->currentLanguage($request),
            'input' => null,
            'minAmount' => $this->minProductPrice(),
        ]);
    }

    /**
     * 1. check customer by email  2. pick products matching the amount exactly
     * 3. put them in the cart      4. open the normal AlphaStarEcom checkout page
     */
    public function submit(Request $request, ApiCheckoutService $api)
    {
        $data = $request->validate([
            'reference' => ['required', 'string', 'regex:/^[A-Za-z0-9]{16}$/'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'callbackurl' => ['required', 'url', 'max:500'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:120'],
            'mobile' => ['required', 'string', 'max:30'],
            'language' => ['nullable', 'string', 'max:20'],
            'channel' => ['nullable', 'in:khqr,card'],
        ], [
            'reference.regex' => 'Reference must be exactly 16 letters/numbers (A-Z, 0-9).',
        ]);

        // Minimum amount = lowest product price in ec_products.price (published, price > 0).
        // Smaller amounts are charged as a "Technical Support Charge" (see App\Services\TechnicalSupportCharge).
        $minAmount = $this->minProductPrice();
        $supportCharge = $minAmount > 0 && (float) $data['amount'] < $minAmount;

        // 1. Customer check
        $email = Str::lower(trim($data['email']));
        $customer = Customer::query()->whereRaw('LOWER(email) = ?', [$email])->first();
        // Existing customer: save the callback URL (base64) in ec_customers.vendor_secret_key
        // Read it back later with base64_decode($row->vendor_secret_key)
        if ($customer) {
            try {
                DB::table('ec_customers')->where('id', $customer->getKey())
                    ->update(['vendor_secret_key' => base64_encode($data['callbackurl'])]);
            } catch (\Throwable $e) {
                Log::warning('payment.page could not save vendor_secret_key', ['customer' => $customer->getKey(), 'error' => $e->getMessage()]);
            }

            // Registered customer: log them in, so the checkout opens with their account
            // and their default shipping address is selected automatically.
            try {
                if (! auth('customer')->check() || auth('customer')->id() !== $customer->getKey()) {
                    auth('customer')->login($customer, false);
                }
            } catch (\Throwable $e) {
                Log::warning('payment.page auto-login failed', ['customer' => $customer->getKey(), 'error' => $e->getMessage()]);
            }
        }

        // 2. Amount -> minor units
        $currency = $api->currency();
        $scale = $currency === 'KHR' ? 1 : 100;
        $target = (int) round(((float) $data['amount']) * $scale);
        if (abs($target / $scale - (float) $data['amount']) > 0.000001) {
            return back()->withInput()->withErrors(['amount' => $scale === 1
                ? 'KHR amount must be a whole number.'
                : 'Amount can have at most 2 decimals.']);
        }

        if ($supportCharge) {
            // Technical Support Charge: hidden 0.00 product + the whole amount as change
            $productTotal = 0;
            $storeId = TechnicalSupportCharge::addToCart();
            if ($storeId === null) {
                Cart::instance('cart')->destroy();

                return back()->withInput()->withErrors(['amount' => 'This amount cannot be processed right now. Please try another amount.']);
            }
        } else {
            try {
                $catalogue = $api->catalogue($currency);
            } catch (\Throwable $e) {
                report($e);

                return back()->withInput()->withErrors(['amount' => 'Products could not be loaded. Please try again.']);
            }

            // 3. Pick a basket and add it to the cart (retry if the live cart price differs).
            //    Exact match first; otherwise the closest product total below the amount,
            //    and the difference is charged as "change" on the checkout page.
            $excluded = [];
            $added = false;
            $productTotal = 0;
            $combo = null;
            for ($attempt = 0; $attempt < 5 && ! $added; $attempt++) {
                $available = array_diff_key($catalogue, $excluded);
                $productTotal = $target;
                $combo = $this->pickCombination($available, $target);
                if (! $combo) {
                    $productTotal = $this->bestTotalBelow($available, $target);
                    $combo = $productTotal > 0 ? $this->pickCombination($available, $productTotal) : null;
                }
                if (! $combo) {
                    break;
                }

                $mismatch = $this->fillCart($combo, $scale);
                if ($mismatch !== null) {
                    $excluded += $mismatch; // skip products whose cart price differs

                    continue;
                }

                // Real cart subtotal (prices with more than 2 decimals can round differently)
                $productTotal = (int) round(Cart::instance('cart')->rawSubTotal() * $scale);
                if ($productTotal <= 0 || $productTotal > $target) {
                    Cart::instance('cart')->destroy();
                    $excluded += array_fill_keys(array_keys($combo), true);

                    continue;
                }

                $added = true;
                $this->rememberCombo($combo);
            }

            if (! $added) {
                Cart::instance('cart')->destroy();

                return back()->withInput()->withErrors([
                    'amount' => 'No products are available for '.$data['amount'].' '.$currency.'. Please try another amount.',
                ]);
            }

            // Store whose order carries the change = store of the biggest line
            $storeId = 0;
            $biggest = -1;
            foreach ($combo as $productId => $line) {
                if ($biggest < $line['minor'] * $line['qty']) {
                    $biggest = $line['minor'] * $line['qty'];
                    $storeId = (int) ($catalogue[$productId]['store_id'] ?? 0);
                }
            }

            // 4. Pre-fill checkout and open it
        } // end products / Technical Support Charge

        // Botble RestoreCustomerCartMiddleware runs on the next page after login and destroys the
        // session cart when the customer has no saved DB cart (first pay link in a fresh browser ->
        // empty cart page). Save this cart as the customer's DB cart and mark it as just restored.
        try {
            if ($customer) {
                Cart::instance('cart')->storeForCustomerQuietly($customer->getKey());
            }
            session(['cart_last_restored_at' => now()->toIso8601String()]);
        } catch (\Throwable $e) {
            Log::warning('payment.page could not persist VIP cart', ['error' => $e->getMessage()]);
        }

        $token = OrderHelper::getOrderSessionToken();
        // Default shipping address of an existing customer (ec_customer_addresses) pre-fills the checkout form
        $address = null;
        if ($customer) {
            try {
                $address = DB::table('ec_customer_addresses')
                    ->where('customer_id', $customer->getKey())
                    ->orderByDesc('is_default')
                    ->orderByDesc('id')
                    ->first();
            } catch (\Throwable $e) {
                Log::warning('payment.page could not load customer address', ['customer' => $customer->getKey(), 'error' => $e->getMessage()]);
            }
        }

        OrderHelper::setOrderSessionData($token, array_filter([
            'name' => $customer?->name ?: $data['name'],
            'email' => $customer?->email ?: $data['email'],
            'phone' => $data['mobile'] ?: $customer?->phone,
            'country' => $address->country ?? null,
            'state' => $address->state ?? null,
            'city' => $address->city ?? null,
            'address' => $address->address ?? null,
            'zip_code' => $address->zip_code ?? null,
            'address_id' => $address->id ?? null,
        ]));

        session(['payment_page' => [
            'reference' => $data['reference'],
            'amount' => $data['amount'],
            'currency' => $currency,
            'product_total' => (float) Cart::instance('cart')->rawSubTotal(),
            'change' => ($target - $productTotal) / $scale,
            'store_id' => $storeId,
            'callbackurl' => $data['callbackurl'],
            'email' => $email,
            'customer_id' => $customer?->id,
            'token' => $token,
            'support_charge' => $supportCharge,
            'channel' => in_array($data['channel'] ?? '', ['khqr', 'card'], true) ? $data['channel'] : 'card',
        ]]);

        // Checkout language = language chosen on the form (read by CheckoutLocale middleware)
        if ($supportCharge) {
            TechnicalSupportCharge::record(array_merge($data, ['email' => $email, 'customer_id' => $customer?->id, 'currency' => $currency, 'token' => $token]));
        }

        if ($locale = $this->resolveLanguage($data['language'] ?? '')) {
            session(['language' => $locale]);
            session()->put('payment_page.language', $locale);
            Cookie::queue(CheckoutLocale::COOKIE, $locale, 60 * 24 * 365);
        }

        // VIP customers (pay link) get their own checkout URL: /checkoutt/{token}
        return redirect()->to(url('checkoutt/'.$token)); // no locale prefix: /en/checkoutt/... ended on the cart
    }

    /* ------------------------------------------------------------ cart */

    /**
     * Empties the cart and adds the basket. Returns null on success, or
     * [product_id => true] for products whose cart price differs from the catalogue.
     */
    /**
     * Direct pay link (no form): /payment/go?amount=110&name=..&email=..&mobile=..&callbackurl=..&language=th&channel=khqr|card[&reference=..]
     * Runs the same steps as submitting the form and redirects straight to the checkout.
     * If something is missing or wrong, the form opens pre-filled with the error shown.
     */
    public function go(Request $request, ApiCheckoutService $api)
    {
        // Signed partner / charity links (2026-11-18 release) keep their own flow.
        if ($request->query->has('intent') || $request->query->has('signature')
            || (is_string($request->query('order_id')) && str_starts_with($request->query('order_id'), 'paylink-'))) {
            return app()->call([app(PaymentController::class), 'go']);
        }
        $query = array_map(fn ($v) => is_string($v) ? trim($v) : $v, $request->query());

        // Only registered customers can use the direct link
        $email = Str::lower((string) ($query['email'] ?? ''));
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)
            || ! Customer::query()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Email not registered with AlphaStarEcom',
                'email' => $query['email'] ?? null,
            ], 404);
        }

        // Amount must be a number and at least the lowest product price (ec_products.price)
        $amount = $query['amount'] ?? null;
        $minAmount = $this->minProductPrice();
        $invalidAmount = ! is_numeric($amount) || (float) $amount <= 0;
        if ($invalidAmount) { // below the minimum is charged as a Technical Support Charge
            return response()->json([
                'status' => 'error',
                'message' => $invalidAmount
                    ? 'Invalid amount'
                    : 'Minimum amount is '.$this->formatAmount($minAmount),
                'amount' => $amount,
                'min_amount' => $minAmount > 0 ? $this->formatAmount($minAmount) : null,
            ], 422);
        }

        // Reference is sent to ACLEDA as-is (txid): exactly 16 letters/numbers
        $reference = (string) ($query['reference'] ?? '');
        if ($reference === '') {
            $reference = $this->makeReference();
        } elseif (! preg_match('/^[A-Za-z0-9]{16}$/', $reference)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Reference must be exactly 16 letters/numbers (A-Z, 0-9)',
                'reference' => $reference,
            ], 422);
        }
        $request->merge(array_merge($query, ['reference' => $reference]));

        // Errors go back to the pre-filled form instead of the previous page
        $formUrl = route('payment.page.form', $request->query());
        $request->headers->set('referer', $formUrl);

        try {
            $resp = $this->submit($request, $api);

            return $resp;
        } catch (ValidationException $e) {
            return redirect()->to($formUrl)->withErrors($e->errors())->withInput();
        }
    }

    /**
     * VIP checkout (/checkoutt/{token}): same checkout page and design as /checkout/{token},
     * only for carts created by the pay-link form. Other visitors are sent to the normal checkout.
     */
    public function vipCheckout(string $token, Request $request)
    {
        $ctx = session('payment_page');
        if (! is_array($ctx) || ($ctx['token'] ?? null) !== $token) {
            return redirect()->to(route('public.checkout.information', $token));
        }

        $resp = app()->call(
            [app(PublicCheckoutController::class), 'getCheckout'],
            ['token' => $token, 'request' => $request]
        );

        return $resp;
    }

    protected function fillCart(array $combo, int $scale): ?array
    {
        $cart = Cart::instance('cart');
        $cart->destroy();

        $expected = 0;
        $actual = 0;
        $bad = [];

        foreach ($combo as $productId => $line) {
            $product = Product::query()->find($productId);
            if (! $product) {
                $bad[$productId] = true;

                continue;
            }

            try {
                OrderHelper::handleAddCart($product, new Request(['qty' => $line['qty']]));
            } catch (\Throwable $e) {
                Log::warning('payment.page add-to-cart failed', ['product' => $productId, 'error' => $e->getMessage()]);
                $bad[$productId] = true;

                continue;
            }

            $item = $cart->content()->firstWhere('id', $product->getKey());
            $price = $item ? (int) round(((float) $item->price) * $scale) : -1;
            if ($price !== $line['minor']) {
                $bad[$productId] = true;
            }

            $expected += $line['minor'] * $line['qty'];
            $actual += max(0, $price) * $line['qty'];
        }

        if ($bad) {
            $cart->destroy();

            return $bad ?: array_fill_keys(array_keys($combo), true);
        }

        return null;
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

    /**
     * Largest product total (minor units) that is <= $target and can be built from the catalogue.
     */
    protected function bestTotalBelow(array $catalogue, int $target): int
    {
        $cands = array_values(array_filter($catalogue, fn ($p) => $p['minor'] > 0 && $p['minor'] <= $target));
        if (! $cands) {
            return 0;
        }

        $g = 0;
        foreach ($cands as $p) {
            $g = $this->gcd($g, $p['minor']);
        }
        $t = intdiv($target, $g);
        $coins = array_values(array_unique(array_map(fn ($p) => intdiv($p['minor'], $g), $cands)));

        // Exact DP when small enough
        if ($t <= 2000000 && $t * count($coins) <= 60000000) {
            $reach = str_repeat("\0", $t + 1);
            $reach[0] = "\1";
            for ($s = 1; $s <= $t; $s++) {
                foreach ($coins as $c) {
                    if ($c <= $s && $reach[$s - $c] === "\1") {
                        $reach[$s] = "\1";
                        break;
                    }
                }
            }
            for ($s = $t; $s > 0; $s--) {
                if ($reach[$s] === "\1") {
                    return $s * $g;
                }
            }

            return 0;
        }

        // Very large amounts: random greedy fill, keep the best
        $best = 0;
        for ($i = 0; $i < 300; $i++) {
            shuffle($cands);
            $left = $target;
            foreach ($cands as $p) {
                $q = min($this->maxQty, intdiv($left, $p['minor']));
                $left -= $q * $p['minor'];
            }
            $best = max($best, $target - $left);
            if ($best === $target) {
                break;
            }
        }

        return $best;
    }

    protected function randomCombo(array $cands, array $byMinor, int $target): ?array
    {
        $lines = random_int(1, min(4, count($cands)));
        $remaining = $target;
        $combo = [];

        shuffle($cands);
        foreach (array_slice($cands, 0, $lines - 1) as $p) {
            $maxQ = min($this->maxQty, intdiv($remaining - 1, $p['minor']));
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
                    if (! isset($combo[$p['id']])) {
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
        // 16 chars (ACLEDA txid limit): KHB + yymmddHHmm + 3 random, e.g. KHB2611211019UA9
        return 'KHB'.now()->format('ymdHi').strtoupper(Str::random(3));
    }
}
