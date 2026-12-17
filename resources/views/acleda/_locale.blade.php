{{-- Sets the page language to the customer's website language (session), or by their country (IP) if none is chosen yet. --}}
@php
    try {
        $__aclLang = session('language');
        if (! $__aclLang && class_exists(\App\Http\Middleware\GeoIpLocale::class)) {
            $__aclLang = (new class extends \App\Http\Middleware\GeoIpLocale {
                public function pick(\Illuminate\Http\Request $r): ?string { return $this->localeForCountry($this->detectCountry($r)); }
            })->pick(request());
        }
        if ($__aclLang) {
            $__aclInfo = [];
            if (class_exists(\Botble\Language\Facades\Language::class)) {
                $__aclInfo = \Botble\Language\Facades\Language::getSupportedLocales()[$__aclLang] ?? [];
            }
            foreach (array_filter([$__aclLang, $__aclInfo['lang_code'] ?? null, $__aclInfo['lang_locale'] ?? null, substr((string) $__aclLang, 0, 2)]) as $__aclCode) {
                if (stripos((string) $__aclCode, 'en') === 0) { app()->setLocale('en'); break; }
                if (is_file(lang_path($__aclCode . '.json'))) { app()->setLocale($__aclCode); break; }
            }
        }
    } catch (\Throwable $__aclErr) {
        report($__aclErr);
    }
@endphp
