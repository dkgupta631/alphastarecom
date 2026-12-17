<?php

namespace Botble\Marketplace\Providers;

use Botble\Base\Facades\DashboardMenu;
use Botble\Marketplace\Models\ExternalOrder;
use Botble\Marketplace\Models\VendorApiKey;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class ExternalOrderServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        RateLimiter::for('vendor-external-orders', fn (Request $request) => [
            Limit::perMinute(120)->by('ip:' . $request->ip()),
            Limit::perMinute(60)->by('key:' . hash('sha256', $request->bearerToken() ?? '')),
        ]);
        DashboardMenu::beforeRetrieving(function (): void {
            DashboardMenu::make()->registerItem(['id' => 'marketplace.external-orders', 'priority' => 25,
                'parent_id' => 'cms-plugins-marketplace', 'name' => 'External orders', 'icon' => 'ti ti-api',
                'url' => fn () => route('marketplace.external-orders.index'), 'permissions' => ['marketplace.external-orders.manage']]);
        });
        DashboardMenu::for('vendor')->beforeRetrieving(function (): void {
            DashboardMenu::make()->registerItem(['id' => 'marketplace.vendor.external-orders', 'priority' => 25,
                'name' => 'External orders', 'icon' => 'ti ti-api', 'url' => fn () => route('marketplace.vendor.external-orders.index')]);
        });
        DashboardMenu::default();

        $this->app->booted(function (): void {
            add_filter('ecommerce_order_preserve_checkout', function (bool $preserve, $orders): bool {
                return $preserve || ExternalOrder::query()->whereIn('order_id', $orders->pluck('id')->all())->exists();
            }, 20, 2);
        });
    }
}


