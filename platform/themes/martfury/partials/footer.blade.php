@php
     $replaceAffiliateLink = static function (?string $content): ?string {
        if (! $content) {
            return $content;
        }

        $content = str_ireplace(
            ['>Affiliate<', 'href="' . url('affiliate') . '"', 'href="' . url('/affiliate') . '"'],
            ['>COOPS<', 'href="' . route('coops.public.index') . '"', 'href="' . route('coops.public.index') . '"'],
            $content
        );

        $registerLink = route('coops.register');
        $registerText = __('Register as COOP');
        $shopText = __('Shop');

        if (str_contains($content, '>' . $shopText . '</a></li>')) {
            $content = str_replace(
                '>' . $shopText . '</a></li>',
                '>' . $shopText . '</a></li><li><a href="' . $registerLink . '">' . $registerText . '</a></li>',
                $content
            );
        } else {
            $content = str_replace(
                '>' . $shopText . '</a>',
                '>' . $shopText . '</a></li><li><a href="' . $registerLink . '">' . $registerText . '</a>',
                $content
            );
        }

        return $content;
    };

    $footerSidebar = $replaceAffiliateLink(dynamic_sidebar('footer_sidebar'));
    $bottomFooterSidebar = $replaceAffiliateLink(Widget::group('bottom_footer_sidebar')->getWidgets() ? dynamic_sidebar('bottom_footer_sidebar') : null);
 @endphp

 @php
    $kbzRoute = fn ($name, $fallback) => \Illuminate\Support\Facades\Route::has($name) ? route($name) : url($fallback);
    $kbzBecomeVendor = $kbzRoute('marketplace.vendor.become-vendor', 'customer/become-vendor');
    $kbzNewsletterUrl = \Illuminate\Support\Facades\Route::has('public.newsletter.subscribe') ? route('public.newsletter.subscribe') : null;
    $kbzLogo = theme_option('logo_footer') ?: theme_option('logo');
    $kbzCats = $bottomFooterSidebar;
    // Hide Martfury demo contact values until real ones are set in Theme options
    $kbzDemo = fn ($v) => $v && preg_match('/martfury|Brighton VIC|1800 97 97 69/i', $v);
    $kbzHotline = $kbzDemo(theme_option('hotline')) ? null : theme_option('hotline');
    $kbzEmail = $kbzDemo(theme_option('email')) ? null : theme_option('email');
    $kbzAddress = $kbzDemo(theme_option('address')) ? null : theme_option('address');
    $kbzCopy = str_ireplace('MartFury', theme_option('site_title') ?: 'AlphaStarEcom', (string) Theme::getSiteCopyright());
@endphp

<footer class="kbz-footer">
    {{-- Trust bar --}}
    <div class="kbz-trust">
        <div class="ps-container">
            <div class="kbz-trust__grid">
                <div class="kbz-trust__item">
                    <span class="kbz-trust__ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7h11v9H3z"/><path d="M14 10h4l3 3v3h-7z"/><circle cx="7" cy="18" r="1.8"/><circle cx="17" cy="18" r="1.8"/></svg></span>
                    <div><strong>{{ __('Fast & reliable delivery') }}</strong><span>{{ __('Delivered safely to your door') }}</span></div>
                </div>
                <div class="kbz-trust__item">
                    <span class="kbz-trust__ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l8 3v6c0 4.5-3.4 8.3-8 9-4.6-.7-8-4.5-8-9V6z"/><path d="M8.5 12l2.5 2.5 4.5-5"/></svg></span>
                    <div><strong>{{ __('Secure payment') }}</strong><span>{{ __('KHQR, ACLEDA & cash on delivery') }}</span></div>
                </div>
                <div class="kbz-trust__item">
                    <span class="kbz-trust__ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 13a8 8 0 0 1 16 0"/><rect x="3" y="13" width="4" height="6" rx="1.5"/><rect x="17" y="13" width="4" height="6" rx="1.5"/><path d="M19 19a4 4 0 0 1-4 3h-2"/></svg></span>
                    <div><strong>{{ __('24/7 customer support') }}</strong><span>{{ __('We are here to help anytime') }}</span></div>
                </div>
                <div class="kbz-trust__item">
                    <span class="kbz-trust__ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 3-6.7"/><path d="M3 4v5h5"/></svg></span>
                    <div><strong>{{ __('Easy returns') }}</strong><span>{{ __('Hassle-free return requests') }}</span></div>
                </div>
            </div>
        </div>
    </div>

    {{-- Newsletter / vendor CTA band --}}
    <div class="kbz-cta">
        <div class="ps-container">
            <div class="kbz-cta__inner">
                @if ($kbzNewsletterUrl)
                    <div class="kbz-cta__text">
                        <h3>{{ __('Join our newsletter') }}</h3>
                        <p>{{ __('Get the latest deals, new arrivals and coupons straight to your inbox.') }}</p>
                    </div>
                    <form class="kbz-cta__form" method="post" action="{{ $kbzNewsletterUrl }}" data-kbz-newsletter>
                        @csrf
                        <input type="email" name="email" required placeholder="{{ __('Enter your email') }}" aria-label="{{ __('Enter your email') }}">
                        <button type="submit">{{ __('Subscribe') }}</button>
                        <small class="kbz-cta__msg" role="status"></small>
                    </form>
                @else
                    <div class="kbz-cta__text">
                        <h3>{{ __('Start selling on AlphaStarEcom') }}</h3>
                        <p>{{ __('Open your store and reach new customers online.') }}</p>
                    </div>
                    <a class="kbz-cta__btn" href="{{ $kbzBecomeVendor }}">{{ __('Become a vendor') }}</a>
                @endif
            </div>
        </div>
    </div>

    {{-- Main footer --}}
    <div class="kbz-main">
        <div class="ps-container">
            <div class="kbz-main__grid">
                <div class="kbz-brand">
                    @if ($kbzLogo)
                        <a class="kbz-brand__logo" href="{{ \Illuminate\Support\Facades\Route::has('public.index') ? route('public.index') : url('/') }}">{!! RvMedia::image($kbzLogo, theme_option('site_title', 'AlphaStarEcom')) !!}</a>
                    @endif
                    <p class="kbz-brand__desc">{{ __('AlphaStarEcom is an online marketplace connecting buyers with trusted stores.') }}</p>
                    <ul class="kbz-contact">
                        @if ($kbzHotline)
                            <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.5c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/></svg>
                                <span><small>{{ __('Call us 24/7') }}</small><a href="tel:{{ preg_replace('/[^0-9+]/', '', $kbzHotline) }}">{{ $kbzHotline }}</a></span></li>
                        @endif
                        @if ($kbzEmail)
                            <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                                <span><a href="mailto:{{ $kbzEmail }}">{{ $kbzEmail }}</a></span></li>
                        @endif
                        @if ($kbzAddress)
                            <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7-5.6-7-11a7 7 0 0 1 14 0c0 5.4-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
                                <span>{{ $kbzAddress }}</span></li>
                        @endif
                    </ul>
                    <div class="kbz-social">{!! Theme::partial('social-links') !!}</div>
                </div>
                <div class="kbz-links">
                    {!! $footerSidebar !!}
                </div>
            </div>

            @if ($kbzCats)
                <details class="kbz-cats" open>
                    <summary>{{ __('Popular categories') }}</summary>
                    <div class="kbz-cats__body">{!! $kbzCats !!}</div>
                </details>
            @endif
        </div>
    </div>

    {{-- Bottom bar --}}
    <div class="kbz-bottom">
        <div class="ps-container">
            <div class="kbz-bottom__inner">
                <p class="kbz-copy">{!! $kbzCopy !!}</p>
                <nav class="kbz-bottom__links">
                    <a href="{{ url('faq') }}">{{ __('FAQ') }}</a>
                    <a href="{{ url('contact') }}">{{ __('Contact') }}</a>
                    @if (\Illuminate\Support\Facades\Route::has('coops.register'))
                        <a href="{{ route('coops.register') }}">{{ __('Register as COOP') }}</a>
                    @endif
                </nav>
                <div class="kbz-pay">
                    <span>{{ __('We accept') }}</span>
                    <span class="kbz-pay__chip kbz-pay__chip--khqr">KHQR</span>
                    <span class="kbz-pay__chip kbz-pay__chip--acleda">ACLEDA</span>
                    <span class="kbz-pay__chip">{{ __('Cash on delivery') }}</span>

                </div>
            </div>
        </div>
    </div>
</footer>

<style>
.kbz-footer{--f-navy:var(--as-chrome);--f-deep:var(--as-chrome);--f-accent:var(--as-gold);--f-text:rgba(255,255,255,.72);--f-line:rgba(255,255,255,.12);font-size:14px;margin-top:40px}
.kbz-footer a{transition:color .15s,opacity .15s}
/* trust bar */
body:has(.ps-site-features) .kbz-trust{display:none}
.kbz-trust__ico svg{display:block}
.kbz-trust{background:var(--as-bg);border-top:1px solid var(--as-surface-strong)}
.kbz-trust__grid{display:grid;grid-template-columns:repeat(4,1fr);gap:0}
.kbz-trust__item{display:flex;align-items:center;gap:16px;padding:26px 22px;min-width:0}
.kbz-trust__item+.kbz-trust__item{border-inline-start:1px solid var(--as-surface-strong)}
.kbz-trust__ico{flex:none;width:52px;height:52px;border-radius:50%;background:#fff;border:1px solid #ecdfb3;color:var(--as-gold-text);display:flex;align-items:center;justify-content:center;box-shadow:0 1px 2px rgba(14,14,14,.05),0 4px 12px rgba(212,175,55,.12)}
.kbz-trust__ico svg{width:24px;height:24px}
.kbz-trust__item strong{display:block;color:var(--as-heading);font-size:15px;font-weight:700;line-height:1.3;letter-spacing:.01em}
.kbz-trust__item div>span{display:block;color:var(--as-muted);font-size:13px;line-height:1.45;margin-top:3px}
/* cta band */
.kbz-cta{background:linear-gradient(90deg,var(--as-chrome) 0%,var(--as-chrome-2) 100%);color:#fff}
.kbz-cta__inner{display:flex;align-items:center;justify-content:space-between;gap:24px;padding:28px 0}
.kbz-cta__text h3{color:#fff;font-size:22px;font-weight:700;margin:0 0 4px}
.kbz-cta__text p{color:rgba(255,255,255,.8);margin:0}
.kbz-cta__form{position:relative;display:flex;flex:0 1 460px;background:#fff;border-radius:999px;padding:5px}
.kbz-cta__form input{flex:1;border:0;outline:0;background:transparent;padding:0 18px;font-size:14px;color:var(--as-heading);min-width:0}
.kbz-cta__form button,.kbz-cta__btn{border:0;border-radius:999px;background:var(--f-accent);color:var(--as-ink)!important;font-weight:700;padding:12px 26px;white-space:nowrap;text-decoration:none!important;display:inline-flex;align-items:center}
.kbz-cta__form button:hover,.kbz-cta__btn:hover{background:var(--as-gold-hover)}
.kbz-cta__msg{position:absolute;left:18px;top:calc(100% + 6px);color:#fff;font-size:12.5px}
/* main */
.kbz-main{background:var(--f-navy);color:var(--f-text);padding:48px 0 8px}
.kbz-main__grid{display:grid;grid-template-columns:minmax(260px,1.2fr) 3fr;gap:48px}
.kbz-brand__logo{display:inline-block;background:#fff;border-radius:12px;padding:8px 14px;margin-bottom:16px}
.kbz-brand__logo img{max-height:60px;width:auto;display:block}
.kbz-brand__desc{color:var(--f-text);line-height:1.6;margin:0 0 18px;max-width:340px}
.kbz-contact{list-style:none;padding:0;margin:0 0 18px}
.kbz-contact li{display:flex;gap:12px;align-items:flex-start;margin-bottom:12px;color:var(--f-text);line-height:1.5}
.kbz-contact svg{flex:none;width:20px;height:20px;color:var(--as-gold-text);margin-top:2px}
.kbz-contact small{display:block;font-size:12px;color:rgba(255,255,255,.55)}
.kbz-contact a{color:#fff!important;font-weight:600}
.kbz-contact li:first-child a{font-size:20px;font-weight:700;letter-spacing:.3px}
.kbz-social ul{display:flex;gap:10px;list-style:none;padding:0;margin:0}
.kbz-social a{width:38px;height:38px;border-radius:50%;background:rgba(255,255,255,.08);display:inline-flex!important;align-items:center;justify-content:center;color:#fff!important}
.kbz-social a:hover{background:var(--f-accent)}
.kbz-social a i,.kbz-social a svg{color:#fff;font-size:16px;width:18px;height:18px}
/* widget columns (from admin widgets) */
.kbz-links{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:32px}
.kbz-links .widget{margin:0!important;padding:0!important;width:auto!important;max-width:none!important;flex:none!important}
.kbz-links .widget-title,.kbz-links h4{color:#fff!important;font-size:16px!important;font-weight:700!important;margin:0 0 18px!important;position:relative;padding-bottom:10px}
.kbz-links .widget-title:after{content:"";position:absolute;left:0;bottom:0;width:28px;height:3px;border-radius:3px;background:var(--f-accent)}
[dir=rtl] .kbz-links .widget-title:after{left:auto;right:0}
.kbz-links ul{list-style:none;padding:0;margin:0}
.kbz-links li{margin:0 0 10px}
.kbz-links a{color:var(--f-text)!important;font-size:14px}
.kbz-links a:hover{color:#fff!important;padding-inline-start:4px}
/* categories */
.kbz-cats{margin-top:36px;border-top:1px solid var(--f-line);padding-top:20px}
.kbz-cats summary{list-style:none;cursor:pointer;color:#fff;font-weight:700;font-size:15px;display:flex;align-items:center;justify-content:space-between;margin-bottom:14px}
.kbz-cats summary::-webkit-details-marker{display:none}
.kbz-cats summary:after{content:"";width:9px;height:9px;border-right:2px solid #fff;border-bottom:2px solid #fff;transform:rotate(45deg);transition:transform .2s;margin-inline-end:4px}
.kbz-cats[open] summary:after{transform:rotate(-135deg)}
.kbz-cats__body,.kbz-cats__body *{font-size:13px}
.kbz-cats__body p{margin:0 0 10px;color:var(--f-text);line-height:2}
.kbz-cats__body strong{color:#fff;font-weight:600;margin-inline-end:8px}
.kbz-cats__body a{display:inline-block;color:var(--f-text)!important;background:rgba(255,255,255,.06);border-radius:999px;padding:2px 12px;margin:0 4px 6px 0;line-height:1.9}
.kbz-cats__body a:hover{background:rgba(255,255,255,.16);color:#fff!important}
.kbz-cats__body a:after{content:none!important;display:none!important}
.kbz-cats__body .widget{margin:0;padding:0}
.kbz-cats__body .widget-title{display:none}
/* bottom */
.kbz-bottom{background:var(--f-deep);color:rgba(255,255,255,.6);font-size:13px}
.kbz-bottom__inner{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;padding:16px 0}
.kbz-copy{margin:0;color:rgba(255,255,255,.6)}
.kbz-copy a{color:#fff!important}
.kbz-bottom__links{display:flex;gap:18px;flex-wrap:wrap}
.kbz-bottom__links a{color:rgba(255,255,255,.75)!important}
.kbz-bottom__links a:hover{color:#fff!important}
.kbz-pay{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.kbz-pay__chip{background:#fff;color:var(--as-heading);border-radius:6px;padding:3px 10px;font-weight:700;font-size:11.5px;letter-spacing:.3px}
.kbz-pay__chip--khqr{color:var(--as-gold-text)}
.kbz-pay__chip--acleda{color:var(--as-heading)}
.kbz-pay__img img{max-height:24px;width:auto;background:#fff;border-radius:4px;padding:2px 4px}
#back2top{bottom:72px!important;border-radius:50%!important;background:var(--f-accent,#e53935)!important;border:0!important;color:#fff!important}
/* responsive */
@media (max-width:1199.98px){
    .kbz-trust__grid{grid-template-columns:repeat(2,1fr)}
    .kbz-trust__item:nth-child(3){border-inline-start:0}
    .kbz-trust__item:nth-child(n+3){border-top:1px solid var(--as-surface-strong)}
    .kbz-main__grid{grid-template-columns:1fr;gap:32px}
}
@media (max-width:767.98px){
    .kbz-footer{margin-top:24px}
    .kbz-trust__item{padding:14px 10px;gap:10px}
    .kbz-trust__ico{width:42px;height:42px}
    .kbz-trust__ico svg{width:20px;height:20px}
    .kbz-trust__item strong{font-size:13px}
    .kbz-trust__item div>span{font-size:11.5px}
    .kbz-cta__inner{flex-direction:column;align-items:stretch;text-align:center;padding:22px 0 30px}
    .kbz-cta__text h3{font-size:18px}
    .kbz-cta__form{flex:none}
    .kbz-cta__btn{justify-content:center}
    .kbz-main{padding:28px 0 4px}
    .kbz-brand{text-align:center}
    .kbz-brand__desc{margin-inline:auto}
    .kbz-contact{display:inline-block;text-align:start}
    .kbz-social ul{justify-content:center}
    /* link columns become app-style accordions */
    .kbz-links{display:block;border-top:1px solid var(--f-line)}
    .kbz-links .widget{border-bottom:1px solid var(--f-line)}
    .kbz-links .widget-title{margin:0!important;padding:16px 0!important;cursor:pointer;display:flex;justify-content:space-between;align-items:center}
    .kbz-links .widget-title:after{position:static;width:8px;height:8px;border-radius:0;background:none;border-right:2px solid #fff;border-bottom:2px solid #fff;transform:rotate(45deg);transition:transform .2s}
    .kbz-links .widget.is-open .widget-title:after{transform:rotate(-135deg)}
    .kbz-links .widget>*:not(.widget-title){display:none}
    .kbz-links .widget.is-open>*:not(.widget-title){display:block;padding-bottom:12px}
    .kbz-cats{margin-top:8px;border-top:0}
    .kbz-bottom__inner{flex-direction:column;text-align:center;padding:18px 0}
    .kbz-bottom__links,.kbz-pay{justify-content:center}
}
</style>
<script>
(function () {
    'use strict';
    // Mobile accordions for footer link columns
    document.querySelectorAll('.kbz-links .widget-title').forEach(function (t) {
        t.setAttribute('role', 'button');
        t.setAttribute('tabindex', '0');
        function toggle() { if (window.innerWidth < 768) t.parentElement.classList.toggle('is-open'); }
        t.addEventListener('click', toggle);
        t.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggle(); } });
    });
    // Collapse category block by default on phones
    var cats = document.querySelector('.kbz-cats');
    if (cats && window.innerWidth < 768) cats.removeAttribute('open');
    // AJAX newsletter
    var f = document.querySelector('[data-kbz-newsletter]');
    if (f) f.addEventListener('submit', function (e) {
        e.preventDefault();
        var msg = f.querySelector('.kbz-cta__msg'), btn = f.querySelector('button');
        btn.disabled = true;
        fetch(f.action, { method: 'POST', body: new FormData(f), headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (r) { return r.json().catch(function () { return {}; }); })
            .then(function (d) { msg.textContent = d.message || ''; if (!d.error) f.reset(); })
            .catch(function () { msg.textContent = @json(__('Something went wrong. Please try again')); })
            .finally(function () { btn.disabled = false; });
    });
})();
</script>

    {!! Theme::get('bottomFooter') !!}

    <div id="back2top"><i class="icon icon-arrow-up" title="Scroll Up"></i></div>
    <div class="ps-site-overlay"></div>
    @if (is_plugin_active('ecommerce'))
        <div class="ps-search" id="site-search"><a class="ps-btn--close" href="#"></a>
            <div class="ps-search__content">
                <form class="ps-form--primary-search" action="{{ route('public.products') }}" data-ajax-url="{{ route('public.ajax.search-products') }}" method="get">
                    <input class="form-control input-search-product" name="q" value="{{ BaseHelper::stringify(request()->query('q')) }}" type="text" autocomplete="off" placeholder="{{ __('Search for...') }}">
                    <div class="spinner-icon">
                        <i class="fa fa-spin fa-spinner"></i>
                    </div>
                    <button title="{{ __('Search') }}"><i class="aroma-magnifying-glass"></i></button>
                    <div class="ps-panel--search-result"></div>
                </form>
            </div>
        </div>
    @endif
    <div class="modal fade" id="product-quickview" tabindex="-1" role="dialog" aria-labelledby="product-quickview" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content"><span class="modal-close" data-bs-dismiss="modal"><i class="icon-cross2"></i></span>
                <article class="ps-product--detail ps-product--fullwidth ps-product--quickview">
                </article>
            </div>
        </div>
    </div>

    @include(Theme::getThemeNamespace('views.ecommerce.includes.quick-shop-modal'))

    <script>
        window.trans = {
            "View All": "{{ __('View All') }}",
            "No reviews!": "{{ __('No reviews!') }}",
        };
        window.siteConfig = window.siteConfig || {};
        window.siteConfig.ajaxCartUrl = "{{ route('public.ajax.cart') }}";
    </script>

    {!! Theme::footer() !!}
    @include(Theme::getThemeNamespace('partials.kbz-mobile-app'))
    @include(Theme::getThemeNamespace('partials.kbz-ui'))
    @include(Theme::getThemeNamespace('partials.pwa'))


    </body>
</html>
