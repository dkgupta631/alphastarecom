<?php

namespace App\Providers;

use App\Http\Middleware\CheckoutLocale;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;

class CheckoutLocaleServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Show checkout / order-success pages in the language the visitor selected.
        $this->app->booted(function () {
            $this->app->make(Router::class)->pushMiddlewareToGroup('web', CheckoutLocale::class);
        });
    }
}
