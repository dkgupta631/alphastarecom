<?php

namespace App\Http\Middleware;

use Botble\Language\Facades\Language;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * On a visitor's FIRST visit, picks the website language from their country (IP address).
 * After that the choice is remembered in a cookie, so the language switcher always wins.
 */
class GeoIpLocale
{
    protected const COOKIE = 'alphastarecom_geo_lang';

    /** Country code => language codes to try (matched against lang_code / lang_locale). */
    protected const COUNTRY_LANGUAGES = [
        'KH' => ['kh', 'km'],
        'VN' => ['vi'],
        'ID' => ['id'],
        'MY' => ['ms_MY', 'ms'], 'BN' => ['ms_MY', 'ms'],
        'CN' => ['zh_CN', 'zh'], 'TW' => ['zh_CN', 'zh'], 'HK' => ['zh_CN', 'zh'], 'MO' => ['zh_CN', 'zh'],
        'PH' => ['tl'],
        'TH' => ['th'],
        'IT' => ['it_IT', 'it'], 'SM' => ['it_IT', 'it'], 'VA' => ['it_IT', 'it'],
        'PT' => ['pt_PT', 'pt'], 'BR' => ['pt_PT', 'pt'], 'AO' => ['pt_PT', 'pt'], 'MZ' => ['pt_PT', 'pt'],
        'GB' => ['en_GB', 'en-gb'], 'IE' => ['en_GB', 'en-gb'], 'IM' => ['en_GB', 'en-gb'],
        'JE' => ['en_GB', 'en-gb'], 'GG' => ['en_GB', 'en-gb'],
        'ES' => ['es_ES', 'es'], 'MX' => ['es_ES', 'es'], 'AR' => ['es_ES', 'es'], 'CO' => ['es_ES', 'es'],
        'CL' => ['es_ES', 'es'], 'PE' => ['es_ES', 'es'], 'VE' => ['es_ES', 'es'], 'EC' => ['es_ES', 'es'],
        'GT' => ['es_ES', 'es'], 'CU' => ['es_ES', 'es'], 'BO' => ['es_ES', 'es'], 'DO' => ['es_ES', 'es'],
        'HN' => ['es_ES', 'es'], 'PY' => ['es_ES', 'es'], 'SV' => ['es_ES', 'es'], 'NI' => ['es_ES', 'es'],
        'CR' => ['es_ES', 'es'], 'PA' => ['es_ES', 'es'], 'UY' => ['es_ES', 'es'], 'PR' => ['es_ES', 'es'],
        // Arabic (UAE flag in the switcher)
        'AE' => ['ar'], 'SA' => ['ar'], 'QA' => ['ar'], 'KW' => ['ar'], 'BH' => ['ar'], 'OM' => ['ar'],
        'JO' => ['ar'], 'EG' => ['ar'], 'LB' => ['ar'], 'IQ' => ['ar'], 'YE' => ['ar'], 'PS' => ['ar'],
        'SY' => ['ar'], 'LY' => ['ar'], 'SD' => ['ar'], 'MA' => ['ar'], 'DZ' => ['ar'], 'TN' => ['ar'],
    ];

    public function handle(Request $request, Closure $next): Response
    {
        try {
            if ($this->shouldSkip($request)) {
                return $next($request);
            }

            // Remember for 1 year that detection has been done (whatever the result).
            Cookie::queue(self::COOKIE, '1', 60 * 24 * 365);

            $locale = $this->localeForCountry($this->detectCountry($request));

            if ($locale && $locale !== Language::getDefaultLocale()) {
                session(['language' => $locale]);

                $url = Language::getLocalizedURL($locale, $request->fullUrl(), [], false);

                if ($url && $url !== $request->fullUrl()) {
                    return redirect()->to($url, 302)->withHeaders(['Cache-Control' => 'no-store']);
                }
            } else {
                // IP/country not found or no matching language => English (default language).
                session(['language' => Language::getDefaultLocale()]);
            }
        } catch (Throwable $e) {
            report($e); // never break the website because of geo-detection
        }

        return $next($request);
    }

    protected function shouldSkip(Request $request): bool
    {
        if (! $request->isMethod('GET') || $request->ajax() || $request->wantsJson() || ! $request->acceptsHtml()) {
            return true;
        }

        if ($request->cookie(self::COOKIE) || $request->has('language') || ! class_exists(Language::class)) {
            return true;
        }

        if (preg_match('/bot|crawl|spider|slurp|facebookexternalhit|preview|lighthouse/i', (string) $request->userAgent())) {
            return true; // keep search engines on the default language URLs
        }

        $first = strtolower((string) $request->segment(1));
        $adminPrefix = function_exists('admin_prefix') ? admin_prefix() : 'admin';

        $skipPrefixes = [$adminPrefix, 'admin', 'api', 'ajax', 'storage', 'vendor', 'themes', 'checkout', 'checkoutt', 'cart',
            'payment', 'payments', 'acleda', 'webhook', 'webhooks', 'callback', 'up', 'sitemap.xml', 'feed'];

        if (in_array($first, $skipPrefixes, true)) {
            return true;
        }

        // URL already has a language prefix (e.g. /th/products) => the visitor chose it.
        return $first !== '' && array_key_exists($request->segment(1), Language::getSupportedLocales());
    }

    protected function detectCountry(Request $request): ?string
    {
        foreach (['CF-IPCountry', 'CloudFront-Viewer-Country', 'X-Country-Code'] as $header) {
            $value = strtoupper(trim((string) $request->header($header)));
            if (preg_match('/^[A-Z]{2}$/', $value) && ! in_array($value, ['XX', 'T1'], true)) {
                return $value;
            }
        }

        $ip = $request->ip();

        if (! $ip || ! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return null;
        }

        $country = Cache::remember('geoip_country_'.md5($ip), now()->addDays(30), function () use ($ip) {
            try {
                $response = Http::timeout(2)->get('https://ipwho.is/'.$ip, ['fields' => 'success,country_code']);
                if ($response->ok() && $response->json('success')) {
                    return strtoupper((string) $response->json('country_code'));
                }
            } catch (Throwable) {
            }

            try {
                $response = Http::timeout(2)->get('http://ip-api.com/json/'.$ip, ['fields' => 'status,countryCode']);
                if ($response->ok() && $response->json('status') === 'success') {
                    return strtoupper((string) $response->json('countryCode'));
                }
            } catch (Throwable) {
            }

            return '';
        });

        return $country ?: null;
    }

    protected function localeForCountry(?string $country): ?string
    {
        if (! $country || empty(self::COUNTRY_LANGUAGES[$country])) {
            return null;
        }

        $supported = Language::getSupportedLocales();

        foreach (self::COUNTRY_LANGUAGES[$country] as $wanted) {
            foreach ($supported as $key => $info) {
                if (strcasecmp((string) $key, $wanted) === 0
                    || strcasecmp((string) ($info['lang_code'] ?? ''), $wanted) === 0
                    || strcasecmp((string) ($info['lang_locale'] ?? ''), $wanted) === 0) {
                    return (string) $key;
                }
            }
        }

        return null;
    }
}
