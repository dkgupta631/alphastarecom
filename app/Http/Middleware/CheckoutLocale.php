<?php

namespace App\Http\Middleware;

use Botble\Language\Facades\Language;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Checkout / order-success pages have no language prefix in the URL (/th/..., /vi/...),
 * so they always fell back to English.
 *
 * 1) On normal storefront pages we remember the visitor's current language in a cookie.
 * 2) On checkout pages we apply that remembered language.
 * 3) When the visitor leaves a checkout page (Home button, logo, Continue shopping...) the links
 *    have no /xx/ prefix, so we redirect them back to the language they selected
 *    (e.g. /products -> /th/products).
 */
class CheckoutLocale
{
    public const COOKIE = 'alphastarecom_lang';

    protected static bool $composerRegistered = false;

    protected const CHECKOUT_PREFIXES = ['checkout', 'checkoutt', 'cart', 'payment', 'payments', 'acleda', 'orders'];

    public function handle(Request $request, Closure $next): Response
    {
        $isCheckout = in_array(strtolower((string) $request->segment(1)), self::CHECKOUT_PREFIXES, true);

        if ($isCheckout) {
            $this->apply($request);
        } elseif ($redirect = $this->redirectToRememberedLocale($request)) {
            return $redirect;
        }

        $response = $next($request);

        try {
            if ($isCheckout) {
                $this->apply($request); // in case something reset it during the request
            } elseif ($this->shouldRemember($request, $response)) {
                // The app language can differ from the URL key (Arabic: "ar" is served at /ae).
                $locale = $this->normalizeLocale(App::getLocale());
                if ($this->isSupported($locale) && $request->cookie(self::COOKIE) !== $locale) {
                    $response->headers->setCookie(cookie(self::COOKIE, $locale, 60 * 24 * 365));
                }
            }
        } catch (Throwable $e) {
            report($e);
        }

        return $response;
    }

    /**
     * Unprefixed storefront URL (e.g. /products) + visitor previously selected a non-default language
     * => send them to the same page in that language (/th/products).
     */
    protected function redirectToRememberedLocale(Request $request): ?Response
    {
        try {
            if (! $request->isMethod('GET') || $request->ajax() || $request->wantsJson() || ! $request->acceptsHtml()) {
                return null;
            }

            if (! class_exists(Language::class)) {
                return null;
            }

            $supported = Language::getSupportedLocales();
            $first = (string) $request->segment(1);

            // URL already has a language prefix => the visitor chose it.
            if ($first !== '' && array_key_exists($first, $supported)) {
                return null;
            }

            $locale = $request->cookie(self::COOKIE);
            if (! $this->isSupported($locale) || $locale === Language::getDefaultLocale()) {
                return null;
            }

            // Only pages that exist in every language (Botble localized storefront routes).
            if (! $this->isLocalizedRoute($request)) {
                return null;
            }

            // Language switcher: /th/products -> /products means "switch to the default language".
            $referer = (string) $request->headers->get('referer');
            if ($referer !== '' && strcasecmp((string) parse_url($referer, PHP_URL_HOST), $request->getHost()) === 0) {
                $segments = explode('/', trim((string) parse_url($referer, PHP_URL_PATH), '/'));
                if ($segments[0] !== '' && array_key_exists($segments[0], $supported)) {
                    array_shift($segments);
                    $refererPath = implode('/', $segments);
                    $currentPath = trim($request->path(), '/');
                    if ($refererPath === '' || $refererPath === $currentPath) {
                        return null;
                    }
                }
            }

            $url = Language::getLocalizedURL($locale, $request->fullUrl(), [], false);
            if (! $url || $url === $request->fullUrl()) {
                return null;
            }

            if ($request->hasSession()) {
                $request->session()->put('language', $locale);
            }

            return redirect()->to($url, 302)->withHeaders(['Cache-Control' => 'no-store']);
        } catch (Throwable $e) {
            report($e);
        }

        return null;
    }

    protected function isLocalizedRoute(Request $request): bool
    {
        $route = $request->route();
        if (! $route) {
            return false;
        }

        foreach ((array) $route->gatherMiddleware() as $middleware) {
            if (is_string($middleware) && stripos($middleware, 'locale') !== false) {
                return true;
            }
        }

        return false;
    }

    protected function apply(Request $request): void
    {
        try {
            // Pay link / checkout URL with ?language=th => use it and remember it for the next pages (checkout, ACLEDA).
            $requested = $this->normalizeLocale($request->query('language'));
            if ($requested !== null) {
                if ($request->hasSession()) {
                    $request->session()->put('language', $requested);
                }
                Cookie::queue(self::COOKIE, $requested, 60 * 24 * 365);
            }

            $locale = $requested ?? $request->cookie(self::COOKIE);

            if (! $this->isSupported($locale) && $request->hasSession()) {
                $locale = $request->session()->get('language');
            }

            if (! $this->isSupported($locale)) {
                return;
            }

            App::setLocale($locale);

            // Other middleware reset the language for URLs without a /xx/ prefix,
            // so re-apply it right before each view is rendered.
            if (! self::$composerRegistered) {
                self::$composerRegistered = true;
                View::composer('*', function () use ($locale) {
                    if (App::getLocale() !== $locale) {
                        App::setLocale($locale);
                    }
                });
            }
        } catch (Throwable $e) {
            report($e);
        }
    }

    protected function shouldRemember(Request $request, Response $response): bool
    {
        if (! $request->isMethod('GET') || $request->ajax() || $request->wantsJson() || ! $response->isSuccessful()) {
            return false;
        }

        $first = strtolower((string) $request->segment(1));
        $adminPrefix = function_exists('admin_prefix') ? strtolower((string) admin_prefix()) : 'admin';

        if (in_array($first, [$adminPrefix, 'admin', 'api', 'ajax', 'storage', 'vendor', 'themes', 'webhook', 'callback'], true)) {
            return false;
        }

        // Pages with a /xx/ prefix always tell us the language.
        if ($first !== '' && class_exists(Language::class) && array_key_exists($request->segment(1), Language::getSupportedLocales())) {
            return true;
        }

        // Unprefixed pages that are not translated routes (custom pages) must not reset the choice to English.
        return $this->isLocalizedRoute($request);
    }

    /** Accepts a language key (th), lang_code or lang_locale (th_TH) and returns the supported language key. */
    protected function normalizeLocale($value): ?string
    {
        if (! is_string($value) || ($value = trim($value)) === '' || ! class_exists(Language::class)) {
            return null;
        }

        foreach (Language::getSupportedLocales() as $key => $info) {
            if (strcasecmp((string) $key, $value) === 0
                || strcasecmp((string) ($info['lang_code'] ?? ''), $value) === 0
                || strcasecmp((string) ($info['lang_locale'] ?? ''), $value) === 0) {
                return (string) $key;
            }
        }

        return null;
    }

    protected function isSupported($locale): bool
    {
        return is_string($locale) && $locale !== ''
            && class_exists(Language::class)
            && array_key_exists($locale, Language::getSupportedLocales());
    }
}
