<?php

namespace App\Providers;

use App\Services\Acleda\PaymentService;
use App\Services\Acleda\Settings;
use Botble\Ecommerce\Models\Order;
use Botble\Payment\Enums\PaymentMethodEnum;
use Botble\Payment\Facades\PaymentMethods;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\ValidationException;

class AcledaServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(config_path('acleda.php'), 'acleda');

        $this->app->register(PaymentPageServiceProvider::class);
    }

    public function boot(): void
    {
        $this->loadViewsFrom(resource_path('views/acleda'), 'acleda');

        $this->app->booted(function (): void {
            if (! is_plugin_active('payment') || ! is_plugin_active('ecommerce')) {
                return;
            }

            $this->loadRoutesFrom(base_path('routes/acleda.php'));

            add_filter(BASE_FILTER_ENUM_ARRAY, function ($values, $class) {
                if ($class === PaymentMethodEnum::class) {
                    $values['ACLEDA'] = 'acleda';
                }

                return $values;
            }, 20, 2);

            add_filter(BASE_FILTER_ENUM_LABEL, fn ($label, $class) => $class === PaymentMethodEnum::class && $label === 'acleda'
                ? 'ACLEDA (KHQR / Card)' : $label, 20, 2);

            add_filter(PAYMENT_FILTER_PAYMENT_DATA, function ($data, Request $request) {
                Settings::validateStoreMethods($request->input('payment_method'), (array) $request->input('payment_method_store', []));

                return $data;
            }, 5, 2);

            add_filter(PAYMENT_FILTER_ADDITIONAL_PAYMENT_METHODS, function ($html, $data) {
                if (app(Settings::class)->available()) {
                    PaymentMethods::method('acleda', ['html' => view('acleda::method')->render()]);
                }

                return $html;
            }, 20, 2);

            add_filter(PAYMENT_FILTER_AFTER_POST_CHECKOUT, function (array $data, Request $request) {
                if (($data['type'] ?? '') !== 'acleda') {
                    return $data;
                }

                try {
                    $service = app(PaymentService::class);
                    $session = $service->create(
                        self::inAcledaCurrency(apply_filters(PAYMENT_FILTER_PAYMENT_DATA, [], $request)),
                        Settings::channel($request->input('acleda_channel'))
                    );
                    $data['checkoutUrl'] = $service->redirectUrl($session);
                    $data['error'] = false;
                } catch (ValidationException $e) {
                    $data['error'] = true;
                    $data['message'] = $e->validator->errors()->first();
                } catch (\Throwable $e) {
                    report($e);
                    $data['error'] = true;
                    $data['message'] = 'ACLEDA payment could not be started. Please try again or choose another payment method.';
                }

                return $data;
            }, 20, 2);
        });
    }

    /**
     * ACLEDA charges in USD or KHR only. When the shopper browses in another currency
     * (EUR, GBP), charge the order total in the store's base currency instead. Orders are
     * stored in the base currency, so this is the exact order amount, not a re-conversion.
     */
    private static function inAcledaCurrency(array $data): array
    {
        if (in_array(strtoupper((string) ($data['currency'] ?? '')), PaymentService::CURRENCIES, true)) {
            return $data;
        }

        $base = strtoupper((string) cms_currency()->getDefaultCurrency()?->title);
        $orders = Order::query()->whereIn('id', array_map('intval', (array) ($data['order_id'] ?? [])))->get();

        if (! in_array($base, PaymentService::CURRENCIES, true) || $orders->isEmpty()) {
            return $data; // PaymentService rejects it with a clear message.
        }

        $data['amount'] = round((float) $orders->sum('amount'), $base === 'KHR' ? 0 : 2);
        $data['currency'] = $base;

        return $data;
    }
}
