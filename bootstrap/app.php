<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\RedirectHomepageToProducts;
use App\Http\Middleware\GeoIpLocale;
use App\Http\Middleware\CheckoutLocale;
use App\Http\Middleware\TranslateContentStrings;
use App\Http\Middleware\RedirectRemovedLocales;

return Application::configure(basePath: dirname(__DIR__))
    ->withProviders([\App\Providers\AcledaServiceProvider::class, \App\Providers\CheckoutLocaleServiceProvider::class, \App\Providers\PaymentPageServiceProvider::class])
    ->withRouting(
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(RedirectRemovedLocales::class);
        $middleware->appendToGroup('web', RedirectHomepageToProducts::class);
        $middleware->appendToGroup('web', GeoIpLocale::class);
        $middleware->appendToGroup('web', CheckoutLocale::class);
        $middleware->appendToGroup('web', TranslateContentStrings::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();