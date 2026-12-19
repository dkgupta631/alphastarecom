<?php

namespace App\Providers;

use App\Http\Middleware\CheckoutLocale;
use Illuminate\Foundation\Events\LocaleUpdated;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class CheckoutLocaleServiceProvider extends ServiceProvider
{
    /**
     * URL language key => translation locale. Arabic is served at /ae (UAE), but its
     * translations (lang/ar*, every plugin's resources/lang/ar) stay under "ar".
     */
    public const URL_LOCALE_ALIASES = ['ae' => 'ar'];

    public function boot(): void
    {
        // Show checkout / order-success pages in the language the visitor selected.
        $this->app->booted(function () {
            $this->app->make(Router::class)->pushMiddlewareToGroup('web', CheckoutLocale::class);
        });

        Event::listen(LocaleUpdated::class, function (LocaleUpdated $event): void {
            if (isset(self::URL_LOCALE_ALIASES[$event->locale])) {
                $this->app->setLocale(self::URL_LOCALE_ALIASES[$event->locale]);
            }
        });
    }
}
