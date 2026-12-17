<?php

namespace App\Providers;

use App\Http\Middleware\ReopenUnpaidCheckout;
use App\Http\Middleware\ResultForward;
use App\Services\TechnicalSupportCharge;
use Botble\Ecommerce\Facades\Cart;
use Botble\Ecommerce\Facades\OrderHelper;
use Botble\Ecommerce\Models\Customer;
use Botble\Ecommerce\Models\Order;
use Botble\Payment\Models\Payment;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

/**
 * /payment/page support.
 * Only active while the browser's checkout is the one opened from /payment/page
 * (same checkout token and the cart still holds the products we put there).
 * For that checkout: the store deposit is hidden and the "change" (requested amount
 * minus product total) is shown and added to the order amount, so the total equals
 * the requested amount. Every other checkout is untouched.
 */
class PaymentPageServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Technical Support Charge product: hidden from shop listings and search (cart/checkout still find it by id)
        add_filter('ecommerce_products_filter', [TechnicalSupportCharge::class, 'hideFromShop'], 99, 3);

        // After an ACLEDA payment settles, POST the result to the customer's callback URL (vendor_secret_key)
        $this->app['router']->pushMiddlewareToGroup('web', ResultForward::class);

        // Let customers retry payment on an unpaid order (see ReopenUnpaidCheckout)
        $this->app['router']->pushMiddlewareToGroup('web', ReopenUnpaidCheckout::class);

        // Real-time orders: once a payment row exists the customer has placed the order, so show it
        // as Pending in My Orders and admin Orders (Botble otherwise hides it until the bank confirms).
        // Stock and emails still run once, when the payment is confirmed (OrderHelper::processOrder).
        if (class_exists(Payment::class)) {
            Payment::saved(function ($payment): void {
                try {
                    DB::table('ec_orders')->where('is_finished', 0)
                        ->where(function ($q) use ($payment): void {
                            $q->where('payment_id', $payment->id);
                            if ((int) $payment->order_id > 0) {
                                $q->orWhere('id', (int) $payment->order_id);
                            }
                        })
                        ->update(['is_finished' => 1, 'updated_at' => now()]);
                } catch (\Throwable $e) {
                    report($e);
                }
            });
        }

        $this->app->booted(function (): void {
            // payments.customer_id: guest checkouts (VIP pay link or normal guest) have no logged-in
            // customer, so the gateway stores NULL. Fill it from the order (user_id) or, for guests,
            // from the customer whose email matches the order's address email. Works for every gateway.
            // payment_reference_id is NOT stored in payments (column removed); the ACLEDA txid lives in
            // acleda_payment_sessions.payment_reference_id (set in App\Services\Acleda\PaymentService::create).

            if (class_exists(Payment::class)) {
                Payment::saving(function ($payment): void {
                    if (! empty($payment->customer_id) || empty($payment->order_id)) {
                        return;
                    }
                    try {
                        if ($customerId = self::customerIdForOrder((int) $payment->order_id)) {
                            $payment->customer_id = $customerId;
                            $payment->customer_type = $payment->customer_type ?: Customer::class;
                        }
                    } catch (\Throwable $e) {
                        report($e);
                    }
                });
            }

            if (! $this->app->routesAreCached()) {
                $this->loadRoutesFrom(base_path('routes/payment.php'));
            }

            if (! function_exists('is_plugin_active') || ! is_plugin_active('ecommerce')) {
                return;
            }

            // 1. Hide the store deposit for this checkout
            View::composer('plugins/marketplace::orders.checkout.products', function ($view): void {
                if (! $ctx = self::context()) {
                    return;
                }
                $data = $view->getData();
                foreach ($data['groupedProducts'] ?? [] as $grouped) {
                    $store = $grouped['store'] ?? null;
                    if ($store) {
                        $store->deposit_percentage = 0; // in memory only, never saved
                    }
                }

                // 1b. Pre-select "ACLEDA Pay" (card) on a full page load of this checkout.
                //     AJAX refreshes keep whatever the customer picked.
                if (request()->ajax()) {
                    return;
                }
                $checkout = $data['sessionCheckoutData'] ?? [];
                foreach ($data['groupedProducts'] ?? [] as $storeId => $grouped) {
                    Arr::set($checkout, 'marketplace.'.$storeId.'.payment_method', 'acleda');
                }
                $view->with('sessionCheckoutData', $checkout);
                session()->put('selected_payment_method', 'acleda');
                if (session()->getOldInput('acleda_channel') === null) {
                    session()->now('_old_input', array_merge((array) session()->getOldInput(), ['acleda_channel' => (in_array($ctx['channel'] ?? '', ['khqr', 'card'], true) ? $ctx['channel'] : 'card')]));
                }
            });

            // 2. Show product total + change + total under the products
            if (defined('RENDER_PRODUCTS_IN_CHECKOUT_PAGE')) {
                add_filter(RENDER_PRODUCTS_IN_CHECKOUT_PAGE, function ($html) {
                    if (! is_string($html) || ! ($ctx = self::context())) {
                        return $html;
                    }

                    return $html.view('payment.checkout-change', ['ctx' => $ctx])->render();
                }, 200);
            }

            // 3. Order summary "Total" includes the change
            View::composer('plugins/ecommerce::orders.partials.amount', function ($view): void {
                $ctx = self::context();
                if (! $ctx || $ctx['change'] <= 0) {
                    return;
                }
                $data = $view->getData();
                if (isset($data['orderAmount'])) {
                    $view->with('orderAmount', (float) $data['orderAmount'] + $ctx['change']);
                }
            });

            // 5. Payment amount sent to the gateway (ACLEDA etc.) includes the change,
            //    so the customer pays exactly the requested amount (e.g. 210, not 205.61).
            if (defined('PAYMENT_FILTER_PAYMENT_DATA')) {
                add_filter(PAYMENT_FILTER_PAYMENT_DATA, function ($data, $request = null) {
                    if (! is_array($data) || ! isset($data['amount'])) {
                        return $data;
                    }
                    $ctx = self::context();
                    if (! $ctx || $ctx['change'] <= 0) {
                        return $data;
                    }
                    $amount = (float) $data['amount'];
                    $requested = (float) ($ctx['amount'] ?? 0);
                    // Add the change only when it is not already included
                    if ($requested > 0 && $amount < $requested - 0.005) {
                        $data['amount'] = round($amount + $ctx['change'], 2);
                    }

                    return $data;
                }, 999, 2);
            }

            // 4. Charge the change: add it to the order amount when the checkout creates/updates the order
            Order::saving(function (Order $order): void {
                $ctx = self::context();
                if (! $ctx || $ctx['change'] <= 0 || $order->is_finished || ! $order->isDirty('amount')) {
                    return;
                }
                if ((int) ($order->store_id ?? 0) !== (int) $ctx['store_id']) {
                    return;
                }
                $order->amount = round((float) $order->amount + $ctx['change'], 2);
            });
        });
    }

    /** Returns the /payment/page context when the current checkout came from it, else null. */
    /** Customer id for an order: ec_orders.user_id, else the customer with the order address email. */
    public static function customerIdForOrder(int $orderId): ?int
    {
        $userId = (int) DB::table('ec_orders')->where('id', $orderId)->value('user_id');
        if ($userId > 0) {
            return $userId;
        }

        $ctx = session()->isStarted() ? session('payment_page') : null;
        if (is_array($ctx) && ! empty($ctx['customer_id'])) {
            return (int) $ctx['customer_id'];
        }

        $email = DB::table('ec_order_addresses')->where('order_id', $orderId)->orderBy('id')->value('email');
        if (! $email) {
            return null;
        }

        $id = DB::table('ec_customers')
            ->whereRaw('LOWER(email) = ?', [strtolower(trim($email))])
            ->value('id');

        return $id ? (int) $id : null;
    }

    public static function context(): ?array
    {
        try {
            if (! app()->bound('session') || ! session()->isStarted()) {
                return null;
            }
            $ctx = session('payment_page');
            if (! is_array($ctx) || empty($ctx['token'])) {
                return null;
            }
            if ($ctx['token'] !== OrderHelper::getOrderSessionToken()) {
                return null;
            }
            if (abs((float) Cart::instance('cart')->rawSubTotal() - (float) $ctx['product_total']) > 0.005) {
                return null; // cart was changed by the customer
            }

            $ctx['change'] = (float) ($ctx['change'] ?? 0);
            $ctx['store_id'] = (int) ($ctx['store_id'] ?? 0);

            return $ctx;
        } catch (\Throwable) {
            return null;
        }
    }
}
