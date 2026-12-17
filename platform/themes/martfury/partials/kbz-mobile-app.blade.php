{{-- AlphaStarEcom: Android-app style mobile UI (bottom tab bar, compact sticky header, app-style product grid). --}}
@php
    $kbzR = fn ($name, $fallback) => \Illuminate\Support\Facades\Route::has($name) ? route($name) : url($fallback);
    $kbzHome = url('/');
    $kbzLoggedIn = auth('customer')->check();
    $kbzAccountUrl = $kbzLoggedIn ? $kbzR('customer.overview', 'customer/overview') : $kbzR('customer.login', 'login');
    $kbzWishlistUrl = $kbzR('public.wishlist', 'wishlist');
@endphp
<style>
:root{--kbz-navy:var(--as-chrome);--kbz-blue:var(--as-gold);--kbz-accent:var(--as-gold);--kbz-bg:#f4f6fa;--kbz-card:#fff;--kbz-muted:#6b7280;--kbz-nav-h:64px}
.kbz-tabbar{display:none}
@media (max-width:1199.98px){
    html{-webkit-tap-highlight-color:transparent}
    body{background:var(--kbz-bg);padding-bottom:calc(var(--kbz-nav-h) + env(safe-area-inset-bottom))}
    /* hide theme's old bottom bar, our tab bar replaces it */
    .navigation--list{display:none!important}
    /* ---------- compact app header ---------- */
    .header--mobile{position:sticky!important;top:0;z-index:1030;background:var(--kbz-navy)!important;box-shadow:0 2px 10px rgba(0,0,0,.18)}
    .header--mobile .navigation--mobile{min-height:56px;padding:6px 14px!important;background:var(--kbz-navy)!important;border:0!important;display:flex;align-items:center}
    .header--mobile .navigation--mobile .ps-logo img{max-height:40px!important;width:auto;background:#fff;border-radius:10px;padding:2px 6px}
    .header--mobile .navigation__right{display:flex;align-items:center;gap:4px}
    .header--mobile .navigation__right .header__extra{width:40px;height:40px;border-radius:50%;display:inline-flex!important;align-items:center;justify-content:center;color:#fff!important}
    .header--mobile .navigation__right .header__extra i{color:#fff}
    .kbz-hbtn{width:40px;height:40px;border:0;border-radius:50%;background:rgba(255,255,255,.08);color:#fff;display:inline-flex;align-items:center;justify-content:center;margin-inline-end:8px;flex:none}
    .kbz-hbtn svg{width:22px;height:22px}
    .header--mobile .ps-search--mobile{padding:0 14px 10px!important;background:var(--kbz-navy)!important}
    .header--mobile .ps-form--search-mobile .form-group--nest{border-radius:24px;overflow:hidden;background:#fff;display:flex}
    .header--mobile .ps-form--search-mobile input{border:0!important;height:40px;border-radius:24px 0 0 24px;padding-inline-start:16px;font-size:14px;background:#fff}
    .header--mobile .ps-form--search-mobile button{height:40px;width:48px;border-radius:0 24px 24px 0;background:var(--kbz-accent)!important;border:0}
    /* breadcrumb as small chip row */
    .ps-breadcrumb{padding:8px 14px!important;background:transparent!important}
    .ps-breadcrumb .breadcrumb{font-size:12px;margin:0}
    /* ---------- bottom tab bar ---------- */
    .kbz-tabbar{display:flex;position:fixed;left:0;right:0;bottom:0;z-index:100001;height:calc(var(--kbz-nav-h) + env(safe-area-inset-bottom));padding-bottom:env(safe-area-inset-bottom);background:#fff;box-shadow:0 -2px 14px rgba(14, 14, 14, 0.12);border-top-left-radius:18px;border-top-right-radius:18px}
    .kbz-tab{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:3px;color:var(--kbz-muted)!important;text-decoration:none!important;font-size:11px;font-weight:600;line-height:1.1;position:relative;background:none;border:0;padding:0;cursor:pointer;min-width:0}
    .kbz-tab span.kbz-lbl{max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;padding:0 2px}
    .kbz-tab .kbz-ico{width:56px;height:30px;border-radius:16px;display:flex;align-items:center;justify-content:center;transition:background .2s}
    .kbz-tab svg{width:23px;height:23px}
    .kbz-tab.is-active{color:var(--kbz-navy)!important}
    .kbz-tab.is-active .kbz-ico{background:var(--as-cream)}
    .kbz-tab:active .kbz-ico{background:#e5e7eb}
    .kbz-badge{position:absolute;top:4px;left:calc(50% + 6px);min-width:18px;height:18px;padding:0 5px;border-radius:9px;background:var(--kbz-accent);color:#fff;font-size:10.5px;font-weight:700;display:flex;align-items:center;justify-content:center;border:2px solid #fff;line-height:1}
    .kbz-badge[data-n="0"]{display:none}
    /* keep floating widgets above tab bar */
    #back2top,.ps-back-to-top,.back-to-top,[class*="whatsapp"],.cookie-consent,.js-cookie-consent{bottom:calc(var(--kbz-nav-h) + 16px + env(safe-area-inset-bottom))!important}
    /* cookie-consent plugin bar: sit right above the tab bar instead of underneath it */
    .js-site-notice.site-notice{bottom:calc(var(--kbz-nav-h) + env(safe-area-inset-bottom))!important}
    body.kbz-has-buybar .js-site-notice.site-notice{bottom:calc(72px + env(safe-area-inset-bottom))!important}
    .js-site-notice .site-notice__actions button{max-width:none!important;min-height:44px;padding-left:18px!important;padding-right:18px!important;border-radius:10px}
    .ps-panel--sidebar{padding-bottom:calc(var(--kbz-nav-h) + env(safe-area-inset-bottom))}
    /* product page: the Add to cart / Buy now bar takes the tab bar's place (like a shopping app) */
    body.kbz-has-buybar .kbz-tabbar{display:none}
    body.kbz-has-buybar{padding-bottom:calc(72px + env(safe-area-inset-bottom))}
    .navigation--mobile-product{position:fixed!important;left:0;right:0;bottom:0;z-index:1040;display:flex!important;gap:10px;padding:10px 12px calc(10px + env(safe-area-inset-bottom))!important;background:#fff!important;box-shadow:0 -2px 14px rgba(14, 14, 14, 0.12);border-top-left-radius:18px;border-top-right-radius:18px}
    .navigation--mobile-product .ps-btn{flex:1;border-radius:12px!important;height:48px;padding:0 10px!important;font-size:15px;font-weight:700;display:flex;align-items:center;justify-content:center;width:auto!important}
    .navigation--mobile-product .ps-btn{color:#fff!important;border:0!important}
    .navigation--mobile-product .ps-btn--black{background:var(--kbz-navy)!important}
    .navigation--mobile-product .ps-btn:not(.ps-btn--black){background:var(--kbz-accent)!important}
}
@media (max-width:767.98px){
    /* ---------- app-style product grid ---------- */
    .ps-shopping .ps-shopping-product .row,.ps-products-grid .row,.ps-product-items .row,.ps-shopping-product>.row{--bs-gutter-x:10px;--bs-gutter-y:10px;margin-left:-5px;margin-right:-5px}
    .ps-shopping-product .row>[class*="col-"],.ps-products-grid .row>[class*="col-"]{padding-left:5px!important;padding-right:5px!important;margin-bottom:10px}
    .ps-product{background:var(--kbz-card);border-radius:14px!important;border:0!important;box-shadow:0 1px 6px rgba(14, 14, 14, 0.08);overflow:hidden;padding:8px!important;height:100%;margin-bottom:0}
    .ps-product:hover{border:0!important}
    .ps-product .ps-product__thumbnail{border-radius:10px;overflow:hidden;background:#fff}
    .ps-product .ps-product__thumbnail img{border-radius:10px}
    .ps-product .ps-product__badge{font-size:10px!important;padding:2px 7px!important;border-radius:6px!important;line-height:1.5}
    .ps-product .ps-product__container{padding-top:8px!important}
    .ps-product .ps-product__vendor{font-size:10.5px;padding-bottom:4px;margin-bottom:4px;letter-spacing:.2px}
    .ps-product .ps-product__title{font-size:13px!important;line-height:1.35;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;min-height:35px;color:var(--as-heading)!important}
    .ps-product .ps-product__price{font-size:15px!important;font-weight:700}
    .ps-product .ps-product__price del{font-size:11px;font-weight:400}
    .ps-product .ps-product__actions{display:none}
    .ps-shopping .ps-shopping__header,.ps-shopping__header{border-radius:12px;padding:8px!important;background:#fff!important}
    .ps-block--shop-features,.ps-section__header{border-radius:12px}
    /* generic: rounded inputs/buttons, larger tap targets */
    .ps-btn,.btn{border-radius:10px}
    .form-control,.form-select{border-radius:10px;min-height:44px}
    .container,.ps-container{padding-left:12px!important;padding-right:12px!important}
    img{max-width:100%;height:auto}
    table{display:block;max-width:100%;overflow-x:auto}
    /* modals behave like bottom sheets */
    .modal-dialog{margin:auto 0 0!important;max-width:100%!important;min-height:100%;display:flex;align-items:flex-end}
    .modal-content{border-radius:18px 18px 0 0!important;max-height:92vh;overflow-y:auto}
}
</style>

<nav class="kbz-tabbar" aria-label="{{ __('Menu') }}">
    <a class="kbz-tab" data-kbz-tab="home" href="{{ $kbzHome }}">
        <span class="kbz-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20a1 1 0 0 0 1 1h4v-6h4v6h4a1 1 0 0 0 1-1V9.5"/></svg></span>
        <span class="kbz-lbl">{{ __('Homepage') }}</span>
    </a>
    <button type="button" class="kbz-tab" data-kbz-tab="categories" data-kbz-proxy="#navigation-mobile">
        <span class="kbz-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/></svg></span>
        <span class="kbz-lbl">{{ __('Categories') }}</span>
    </button>
    <a class="kbz-tab" data-kbz-tab="wishlist" href="{{ $kbzWishlistUrl }}">
        <span class="kbz-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/></svg></span>
        <span class="kbz-badge" data-kbz-count="wishlist" data-n="0">0</span>
        <span class="kbz-lbl">{{ __('Wishlist') }}</span>
    </a>
    <button type="button" class="kbz-tab" data-kbz-tab="cart" data-kbz-proxy="#cart-mobile">
        <span class="kbz-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 7h12l-1 13H7L6 7z"/><path d="M9 7V6a3 3 0 0 1 6 0v1"/></svg></span>
        <span class="kbz-badge" data-kbz-count="cart" data-n="0">0</span>
        <span class="kbz-lbl">{{ __('Cart') }}</span>
    </button>
    <a class="kbz-tab" data-kbz-tab="account" href="{{ $kbzAccountUrl }}">
        <span class="kbz-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg></span>
        <span class="kbz-lbl">{{ $kbzLoggedIn ? __('Account') : __('Login') }}</span>
    </a>
</nav>

<script>
(function () {
    'use strict';
    var bar = document.querySelector('.kbz-tabbar');
    if (!bar) return;
    if (document.querySelector('.navigation--mobile-product')) document.body.classList.add('kbz-has-buybar');

    // Proxy taps to the theme's own (jQuery-bound) sidebar toggles so panels keep working.
    function proxy(target) {
        var a = document.querySelector('.navigation--list a[href="' + target + '"]') ||
                document.querySelector('a.ps-toggle--sidebar[href="' + target + '"]');
        if (a) { a.click(); return true; }
        return false;
    }
    bar.addEventListener('click', function (e) {
        var b = e.target.closest('[data-kbz-proxy]');
        if (!b) return;
        e.preventDefault();
        if (!proxy(b.getAttribute('data-kbz-proxy')) && b.dataset.kbzTab === 'cart') {
            var c = document.querySelector('a.btn-shopping-cart');
            if (c) window.location.href = c.href;
        }
    });

    // Hamburger in the compact header opens the theme's menu panel (pages, language, currency).
    var left = document.querySelector('.header--mobile .navigation__left');
    if (left && !left.querySelector('.kbz-hbtn') && document.querySelector('a[href="#menu-mobile"]')) {
        var m = document.createElement('button');
        m.type = 'button';
        m.className = 'kbz-hbtn';
        m.setAttribute('aria-label', @json(__('Menu')));
        m.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>';
        m.addEventListener('click', function () { proxy('#menu-mobile'); });
        left.insertBefore(m, left.firstChild);
        left.style.display = 'flex';
        left.style.alignItems = 'center';
    }

    // Active tab
    // Home tab follows the (language-prefixed) logo link
    var logo = document.querySelector('.header--mobile .ps-logo, .ps-logo');
    if (logo && logo.href) bar.querySelector('[data-kbz-tab="home"]').href = logo.href;
    var path = location.pathname.replace(/\/+$/, '');
    var home = (new URL(bar.querySelector('[data-kbz-tab="home"]').href)).pathname.replace(/\/+$/, '');
    var active = path === home ? 'home' : /\/wishlist/.test(path) ? 'wishlist' : /\/(cart|checkout)/.test(path) ? 'cart' :
        /\/(customer|login|register)/.test(path) ? 'account' : /\/(product-categories|products)/.test(path) ? 'categories' : '';
    if (active) {
        var t = bar.querySelector('[data-kbz-tab="' + active + '"]');
        if (t) { t.classList.add('is-active'); t.setAttribute('aria-current', 'page'); }
    }

    // Mirror cart / wishlist counters from the theme header (they update via AJAX).
    function readCount(sel) {
        var el = document.querySelector(sel);
        if (!el) return null;
        var n = parseInt((el.textContent || '').replace(/[^0-9]/g, ''), 10);
        return isNaN(n) ? 0 : n;
    }
    function sync() {
        [['cart', '.btn-shopping-cart span i'], ['wishlist', '.btn-wishlist span i']].forEach(function (p) {
            var n = readCount(p[1]);
            var b = bar.querySelector('[data-kbz-count="' + p[0] + '"]');
            if (!b || n === null) return;
            var txt = n > 99 ? '99+' : String(n);
            if (b.textContent !== txt) b.textContent = txt;
            if (b.getAttribute('data-n') !== String(n)) b.setAttribute('data-n', n);
        });
    }
    sync();
    var tmr;
    var hdr = document.querySelectorAll('.btn-shopping-cart, .btn-wishlist');
    var mo = new MutationObserver(function () { clearTimeout(tmr); tmr = setTimeout(sync, 80); });
    hdr.forEach(function (h) { mo.observe(h, { childList: true, subtree: true, characterData: true }); });
    // header fragments may be re-rendered by AJAX; resync periodically as a cheap fallback
    document.addEventListener('click', function () { setTimeout(sync, 1200); }, true);
})();
</script>

<style id="kbz-mobile-pro">
/* AlphaStarEcom PRO mobile polish v1 */
@media (max-width:1199.98px){
:root{--kp-navy:var(--as-chrome);--kp-navy2:var(--as-chrome);--kp-accent:var(--as-gold);--kp-bg:#f3f5f9;--kp-line:#e6e9f0;--kp-text:var(--as-heading);--kp-muted:#6b7280;--kp-r:14px;--kp-shadow:0 1px 2px rgba(14, 14, 14, 0.06),0 2px 8px rgba(14, 14, 14, 0.06)}
html body{background:var(--kp-bg)!important}
/* header */
html body .header--mobile{background:linear-gradient(135deg,var(--as-chrome) 0%,var(--as-chrome-2) 100%)!important;box-shadow:0 4px 18px rgba(14, 14, 14, 0.25)!important;border-radius:0 0 18px 18px}
html body .header--mobile .navigation--mobile{background:transparent!important;min-height:58px;padding:8px 14px!important}
html body .header--mobile .ps-logo img{max-height:34px!important;border-radius:9px;background:#fff;padding:3px 6px}
html body .header--mobile .kbz-hbtn{width:38px;height:38px;border-radius:11px;background:rgba(255,255,255,.12)!important;border:1px solid rgba(255,255,255,.16)!important;display:inline-flex;align-items:center;justify-content:center;color:#fff}
html body .header--mobile .header__actions{display:flex;align-items:center;gap:8px}
html body .header--mobile .header__actions .header__extra,
html body .header--mobile .ps-block--user-header .ps-block__left a{width:38px;height:38px;border-radius:11px;background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.16);display:inline-flex!important;align-items:center;justify-content:center;position:relative;color:#fff!important;margin:0!important}
html body .header--mobile .header__actions .header__extra i,
html body .header--mobile .ps-block--user-header i{font-size:19px!important;color:#fff!important;line-height:1}
html body .header--mobile .header__extra span{position:absolute!important;top:-5px!important;right:-5px!important;min-width:18px;height:18px;border-radius:9px;background:var(--kp-accent)!important;border:2px solid var(--kp-navy);display:flex!important;align-items:center;justify-content:center;padding:0 4px}
html body .header--mobile .header__extra span i{font-size:10px!important;font-style:normal;font-weight:700;color:#fff}
/* search */
html body .ps-search--mobile{background:transparent!important;padding:0 14px 14px!important;margin:0!important;border:0!important}
html body .ps-form--search-mobile .form-group--nest{display:flex!important;align-items:center;background:#fff;border-radius:12px;height:46px;padding:4px;box-shadow:0 2px 10px rgba(0,0,0,.12);border:0;overflow:visible}
html body .ps-form--search-mobile .form-group--nest::before{content:"";flex:0 0 34px;height:20px;background:no-repeat center/18px url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%239ca3af' stroke-width='2.2' stroke-linecap='round'%3E%3Ccircle cx='11' cy='11' r='7'/%3E%3Cpath d='m20 20-3.5-3.5'/%3E%3C/svg%3E")}
html body .ps-form--search-mobile input.form-control{flex:1;min-width:0;height:38px!important;border:0!important;border-radius:0!important;background:transparent!important;box-shadow:none!important;padding:0 6px 0 0!important;font-size:14px!important;color:var(--kp-text)}
html body .ps-form--search-mobile input.form-control::placeholder{color:#9ca3af}
html body .ps-form--search-mobile button{position:static!important;transform:none!important;flex:0 0 auto;width:auto!important;height:38px!important;padding:0 16px!important;border-radius:9px!important;background:var(--kp-accent)!important;border:0!important;box-shadow:none!important;display:inline-flex!important;align-items:center;justify-content:center;font-size:13px;font-weight:600;color:#fff}
html body .ps-form--search-mobile button i{font-size:16px!important;color:#fff!important}
html body .ps-form--search-mobile .spinner-icon{right:70px!important}
html body .ps-form--search-mobile .ps-panel--search-result{top:52px!important;border-radius:12px;overflow:hidden;box-shadow:0 12px 30px rgba(14, 14, 14, 0.18)}
/* breadcrumb */
html body .ps-breadcrumb{background:transparent!important;padding:12px 0 2px!important;border:0!important}
html body .ps-breadcrumb .breadcrumb{flex-wrap:nowrap;overflow:hidden;white-space:nowrap;font-size:12px;margin:0;padding:0}
html body .ps-breadcrumb .breadcrumb li{color:var(--kp-muted);overflow:hidden;text-overflow:ellipsis}
html body .ps-breadcrumb .breadcrumb li:last-child{min-width:0;flex:1}
html body .ps-breadcrumb .breadcrumb a{color:var(--kp-navy2)!important;font-weight:500}
html body .ps-container,html body .container-fluid{padding-left:12px!important;padding-right:12px!important}
/* shop toolbar */
html body .ps-page--shop .mt-40,html body .ps-page--shop.mt-40{margin-top:12px!important}
html body main .mt-40.mb-40{margin-top:14px!important;margin-bottom:14px!important}
html body .ps-shopping > .bg-light{background:#fff!important;border-radius:var(--kp-r);box-shadow:var(--kp-shadow);padding:10px!important;margin-bottom:14px!important}
html body .ps-shopping > .bg-light .container-fluid{padding:0!important}
html body .ps-shopping > .bg-light .row{display:flex;flex-wrap:nowrap;align-items:center;margin:0;gap:8px}
html body .ps-shopping > .bg-light .row > div{width:auto;flex:0 0 auto;padding:0!important}
html body .ps-shopping > .bg-light .row > div:last-child{flex:1 1 auto;min-width:0}
html body .ps-shopping > .bg-light .row > div:last-child > .d-flex{justify-content:flex-end!important;gap:6px;align-items:center}
html body .header__filter{margin:0!important}
html body #products-filter-sidebar{height:40px;padding:0 14px;border-radius:10px;background:var(--kp-navy)!important;color:#fff!important;border:0!important;font-weight:600;font-size:13px;display:inline-flex;align-items:center;gap:6px;white-space:nowrap}
html body #products-filter-sidebar *{color:#fff!important;stroke:#fff}
html body .ps-shopping .select2-container{flex:1 1 auto;min-width:0;max-width:170px;width:auto!important}
html body .ps-shopping .select2-container .select2-selection--single{height:40px!important;border:1px solid var(--kp-line)!important;border-radius:10px!important;background:#f8fafc!important;display:flex;align-items:center}
html body .ps-shopping .select2-container .select2-selection__rendered{line-height:38px!important;padding-left:12px!important;font-size:13px;color:var(--kp-text)!important}
html body .ps-shopping .select2-container .select2-selection__arrow{height:38px!important}
html body .ps-shopping__view{display:flex!important;gap:4px;margin:0!important;background:#f1f4f9;border-radius:10px;padding:3px}
html body .ps-shopping__view ul{display:flex;gap:4px;margin:0;padding:0}
html body .ps-shopping__view li{margin:0!important}
html body .ps-shopping__view li a{width:34px;height:34px;border-radius:8px;display:flex;align-items:center;justify-content:center;color:var(--kp-muted)}
html body .ps-shopping__view li.active a{background:#fff;color:var(--kp-navy);box-shadow:0 1px 3px rgba(0,0,0,.12)}
/* product grid & cards */
html body .ps-shopping-product > .row{margin-left:-5px!important;margin-right:-5px!important}
html body .ps-shopping-product > .row > [class*=col-]{padding-left:5px!important;padding-right:5px!important;margin-bottom:10px!important;display:flex}
html body .ps-product{background:#fff!important;border:1px solid var(--kp-line)!important;border-radius:var(--kp-r)!important;box-shadow:var(--kp-shadow)!important;overflow:hidden;padding:0!important;margin:0!important;width:100%;display:flex;flex-direction:column;transition:transform .15s,box-shadow .15s}
html body .ps-product:active{transform:scale(.985)}
html body .ps-product .ps-product__thumbnail{position:relative;aspect-ratio:1/1;background:#fff;padding:10px;margin:0!important;border-bottom:1px solid #f1f3f7;display:flex;align-items:center;justify-content:center}
html body .ps-product .ps-product__thumbnail > a{display:flex;width:100%;height:100%;align-items:center;justify-content:center}
html body .ps-product .ps-product__thumbnail img{width:100%!important;height:100%!important;object-fit:contain!important;border-radius:8px;max-height:none!important}
html body .ps-product .ps-product__badges{top:8px!important;left:8px!important;right:auto!important;display:flex;flex-wrap:wrap;gap:4px;max-width:calc(100% - 16px)}
html body .ps-product .ps-product__badge{position:static!important;margin:0!important;font-size:10px!important;font-weight:700;line-height:1;padding:4px 7px!important;border-radius:6px!important;letter-spacing:.2px}
html body .ps-product .ps-product__container{padding:10px 11px 12px!important;flex:1;display:flex;flex-direction:column;margin:0!important}
html body .ps-product .ps-product__vendor{font-size:10.5px!important;text-transform:uppercase;letter-spacing:.5px;color:var(--kp-muted)!important;border:0!important;padding:0!important;margin:0 0 4px!important;line-height:1.3;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
html body .ps-product .ps-product__content{display:flex;flex-direction:column;flex:1;padding:0!important}
html body .ps-product .ps-product__title{font-size:13.5px!important;line-height:1.35!important;font-weight:500;color:var(--kp-text)!important;display:-webkit-box!important;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;min-height:2.7em;margin:0 0 6px!important;padding:0!important}
html body .ps-product .rating_wrap{margin:0 0 6px!important;display:flex;align-items:center;gap:4px;font-size:11px}
html body .ps-product .rating_num{font-size:11px!important;color:var(--kp-muted)}
html body .ps-product .ps-product__price{margin:auto 0 0!important;font-size:16px!important;font-weight:700!important;color:var(--kp-text);display:flex;flex-wrap:wrap;align-items:baseline;gap:2px 6px;line-height:1.2}
html body .ps-product .ps-product__price.sale{color:var(--as-gold-text)!important}
html body .ps-product .ps-product__price del{font-size:11.5px!important;font-weight:400;color:#9ca3af!important;margin:0!important}
/* section headers & home blocks */
html body .ps-section__header{border:0!important;padding:0 0 10px!important;margin-bottom:6px!important;display:flex;align-items:center;justify-content:space-between;background:transparent!important}
html body .ps-section__header h3,html body .ps-top-categories h3{font-size:17px!important;font-weight:700!important;color:var(--kp-text)!important;margin:0!important;position:relative;padding-left:12px!important}
html body .ps-section__header h3::before,html body .ps-top-categories h3::before{content:"";position:absolute;left:0;top:15%;bottom:15%;width:4px;border-radius:4px;background:var(--kp-accent)}
html body .ps-section__header a{font-size:12.5px;font-weight:600;color:var(--kp-navy2)!important}
html body .ps-home-banner img,html body .ps-collection img,html body .ps-home-ads img{border-radius:var(--kp-r)}
html body .ps-home-ads .row > div{margin-bottom:10px}
html body .ps-block--site-features{display:grid!important;grid-template-columns:1fr 1fr;gap:8px;background:transparent!important;border:0!important;padding:0!important}
html body .ps-block--site-features .ps-block__item{background:#fff!important;border:1px solid var(--kp-line)!important;border-radius:12px;padding:12px!important;margin:0!important;display:flex;align-items:center;gap:10px;box-shadow:var(--kp-shadow);max-width:none!important;width:auto!important}
html body .ps-block--site-features .ps-block__item::after,html body .ps-block--site-features .ps-block__item::before{display:none!important}
html body .ps-block--site-features .ps-block__left{flex:0 0 auto;margin:0!important;padding:0!important}
html body .ps-block--site-features .ps-block__left i,html body .ps-block--site-features .ps-block__left > *{font-size:20px!important}
html body .ps-block--site-features .ps-block__right{padding:0!important}
html body .ps-block--site-features h4{font-size:12.5px!important;font-weight:700;margin:0 0 2px!important;line-height:1.25;color:var(--kp-text)}
html body .ps-block--site-features p{font-size:11px!important;margin:0!important;line-height:1.3;color:var(--kp-muted)}
html body .ps-deal-of-day .ps-container,html body .ps-product-list .ps-container{background:#fff;border-radius:16px;padding:14px 12px!important;box-shadow:var(--kp-shadow);border:1px solid var(--kp-line)}
html body .ps-deal-of-day .ps-product,html body .ps-product-list .ps-product{box-shadow:none!important}
html body .owl-carousel .owl-dots .owl-dot span{width:7px!important;height:7px!important;background:var(--as-cream)!important;transition:width .2s}
html body .owl-carousel .owl-dots .owl-dot.active span{width:20px!important;border-radius:4px;background:var(--kp-navy)!important}
html body .ps-product--detail .ps-product__header{background:#fff;border-radius:16px;padding:12px;box-shadow:var(--kp-shadow)}
html body .ps-product--detail h1{font-size:19px!important;line-height:1.35!important;font-weight:700!important}
html body .ps-product--detail .ps-product__price{font-size:22px!important;font-weight:800!important}
/* sticky: keep only the search pinned */
html body .header--mobile .ps-block--user-header{display:none!important}
html body .ps-block--site-features .ps-block__item:last-child:nth-child(odd){grid-column:1/-1}
html body .header--mobile .navigation--mobile{position:relative!important;top:auto!important;width:auto!important;height:58px;box-shadow:none!important}
html body .header--mobile:has(.ps-search--mobile){position:sticky!important;top:-58px!important}
html body .header--mobile-product{position:sticky!important;top:0!important}
html body .header--mobile-product .navigation--mobile .navigation__left a,html body .header--mobile-product .navigation--mobile h3,html body .header--mobile-product .navigation--mobile span{color:#fff}
/* top categories */
html body .ps-top-categories .row{margin-left:-5px;margin-right:-5px}
html body .ps-top-categories .row > [class*=col-]{padding:0 5px!important;margin-bottom:10px}
html body .ps-block--category{background:#fff!important;border:1px solid var(--kp-line)!important;border-radius:var(--kp-r)!important;box-shadow:var(--kp-shadow);padding:10px 10px 8px!important;margin:0!important;height:100%;text-align:center}
html body .ps-block--category img{border-radius:10px;aspect-ratio:1/1;object-fit:cover;width:100%;margin-bottom:6px!important}
html body .ps-block--category p{font-size:12.5px!important;font-weight:600;color:var(--kp-text)!important;margin:0!important;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
html body #back2top{bottom:calc(var(--kbz-nav-h,64px) + 16px)!important;width:40px!important;height:40px!important;border-radius:12px!important;background:var(--kp-navy)!important;box-shadow:0 6px 16px rgba(14, 14, 14, 0.3)!important;right:14px!important;border:2px solid #fff!important}
html body #back2top i{font-size:16px!important;line-height:36px!important}
/* product detail */
html body .ps-product--detail .ps-product__info .ps-product__price{color:var(--as-gold-text)!important;margin:6px 0 10px!important}
html body .ps-product--detail .ps-product__content,html body .ps-product--detail .ps-product__content *,html body .ps-product--detail .ps-product__desc *{font-family:var(--primary-font),system-ui,sans-serif!important}
html body .ps-product--detail .ps-product__content{background:#fff;border-radius:16px;padding:12px!important;margin-top:12px!important;box-shadow:var(--kp-shadow)}
html body .ps-product--detail .ps-tab-list{display:flex;gap:6px;overflow-x:auto;border:0!important;padding:0 0 10px!important;margin:0 0 6px!important;scrollbar-width:none}
html body .ps-product--detail .ps-tab-list li{margin:0!important;flex:0 0 auto}
html body .ps-product--detail .ps-tab-list li a{display:block;padding:8px 14px!important;border-radius:999px;background:#f1f4f9;font-size:13px!important;font-weight:600;color:var(--kp-muted)!important;border:0!important}
html body .ps-product--detail .ps-tab-list li a::before,html body .ps-product--detail .ps-tab-list li a::after{display:none!important}
html body .ps-product--detail .ps-tab-list li.active a{background:var(--kp-navy);color:#fff!important}
/* v2: compact search button + tidy cart badge */
html body .ps-form--search-mobile button{width:40px!important;min-width:40px;padding:0!important;border-radius:10px!important}
html body .ps-form--search-mobile .form-group--nest{height:48px;border-radius:14px;padding:4px 4px 4px 2px}
html body .header--mobile .header__actions{padding-top:2px}
html body .header--mobile .header__extra span{top:-6px!important;right:-6px!important;min-width:18px;height:18px;font-size:10px;line-height:1}
html body .header--mobile .header__extra.kbz-cart-empty span{display:none!important}
html body .ps-breadcrumb{padding:10px 0 0!important}
}
</style>
<script id="kbz-cart-badge">(function(){function f(){document.querySelectorAll(".header--mobile .btn-shopping-cart").forEach(function(a){var s=a.querySelector("span");var n=s?parseInt((s.textContent||"").trim(),10):0;a.classList.toggle("kbz-cart-empty",!n);});}document.addEventListener("DOMContentLoaded",f);if(window.MutationObserver){document.addEventListener("DOMContentLoaded",function(){document.querySelectorAll(".header--mobile .btn-shopping-cart span").forEach(function(s){new MutationObserver(f).observe(s,{childList:true,subtree:true,characterData:true});});});}})();</script>

<style id="kbz-quickview-fix">
#product-quickview .ps-product--quickview,#quick-shop-modal .ps-product--quickview{max-height:none!important;overflow:visible!important}
#product-quickview .modal-dialog{max-width:980px}
#product-quickview .modal-content{border-radius:16px;border:0;box-shadow:0 24px 60px rgba(14, 14, 14, 0.25)}
#product-quickview .modal-backdrop,.modal-backdrop.show{opacity:.55}
#product-quickview .modal-close,#product-quickview .btn-close,#product-quickview [data-bs-dismiss="modal"]{z-index:5;cursor:pointer}
@media (max-width:767.98px){#product-quickview .modal-dialog{margin:12px}}
</style>
<script id="kbz-quickview-lock">
(function () {
    var ids = ['product-quickview', 'quick-shop-modal'];
    function lock(m) {
        m.setAttribute('data-bs-backdrop', 'static');
        m.setAttribute('data-bs-keyboard', 'false');
        if (window.bootstrap && bootstrap.Modal) {
            var inst = bootstrap.Modal.getInstance(m);
            if (inst && inst._config) { inst._config.backdrop = 'static'; inst._config.keyboard = false; }
        }
    }
    document.addEventListener('DOMContentLoaded', function () {
        ids.forEach(function (id) {
            var m = document.getElementById(id);
            if (!m) return;
            lock(m);
            m.addEventListener('show.bs.modal', function () { lock(m); });
            m.addEventListener('shown.bs.modal', function () { lock(m); });
        });
    });
})();
</script>

<style id="kbz-cart-empty-ui">
.ps-cart-empty{max-width:520px;margin:10px auto 40px;padding:44px 28px 36px;background:#fff;border:1px solid #e6eaf1;border-radius:20px;box-shadow:0 1px 2px rgba(14, 14, 14, 0.05),0 10px 30px rgba(14, 14, 14, 0.07)}
.ps-cart-empty__icon{width:96px;height:96px;margin:0 auto 18px;border-radius:50%;background:radial-gradient(circle at 30% 30%,#eef4ff,var(--as-cream));display:flex;align-items:center;justify-content:center;color:var(--as-heading)}
.ps-cart-empty__icon svg{width:46px!important;height:46px!important;opacity:1!important;color:var(--as-heading);stroke:var(--as-heading)}
.ps-cart-empty h3{font-size:22px;font-weight:800;color:var(--as-heading);margin:0 0 8px}
.ps-cart-empty p{font-size:14.5px;color:#6b7280;margin:0 auto 24px;max-width:340px;line-height:1.55}
.ps-cart-empty .ps-btn{display:inline-flex!important;align-items:center;justify-content:center;gap:10px;min-height:50px;padding:0 28px!important;border-radius:999px!important;background:linear-gradient(135deg,var(--as-chrome),var(--as-chrome-2))!important;color:#fff!important;font-size:15px!important;font-weight:700!important;border:0!important;box-shadow:0 8px 20px rgba(14, 14, 14, 0.25);text-decoration:none!important;transition:transform .15s,box-shadow .15s,filter .15s}
.ps-cart-empty .ps-btn::before{content:"";width:18px;height:18px;flex:0 0 auto;background:no-repeat center/18px url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='white' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z'/%3E%3Cpath d='M3 6h18'/%3E%3Cpath d='M16 10a4 4 0 0 1-8 0'/%3E%3C/svg%3E")}
.ps-cart-empty .ps-btn::after{content:"\2192";font-size:17px;line-height:1;transition:transform .15s}
.ps-cart-empty .ps-btn:hover{transform:translateY(-1px);box-shadow:0 12px 26px rgba(14, 14, 14, 0.32);filter:brightness(1.08)}
.ps-cart-empty .ps-btn:hover::after{transform:translateX(3px)}
@media (max-width:767.98px){.ps-cart-empty{margin:4px 0 24px;padding:32px 18px 28px;border-radius:16px}.ps-cart-empty .ps-btn{width:100%}}
</style>
<style id="kbz-qty-live-css">
.form-group--number,.ec-checkout-quantity{display:inline-flex!important;align-items:stretch!important;flex-wrap:nowrap!important;height:40px!important;width:auto!important;max-width:none!important;min-width:0!important;padding:0!important;margin:0;border:1px solid #ecdfb3!important;border-radius:10px!important;background:#fff!important;overflow:hidden;position:relative;vertical-align:middle;box-shadow:0 1px 2px rgba(14, 14, 14, 0.04)}
.form-group--number button,.ec-checkout-quantity .ec-checkout-quantity-control{position:relative!important;inset:auto!important;top:auto!important;left:auto!important;right:auto!important;bottom:auto!important;transform:none!important;flex:0 0 38px!important;width:38px!important;max-width:38px!important;height:auto!important;min-height:0!important;margin:0!important;padding:0!important;border:0!important;border-radius:0!important;background:#f6f8fb!important;color:var(--as-heading)!important;display:inline-flex!important;align-items:center!important;justify-content:center!important;cursor:pointer;line-height:1!important;box-shadow:none!important;transition:background .15s,color .15s}
.form-group--number button{font-size:0!important;color:transparent!important}
.form-group--number button.down{order:1}
.form-group--number input,.form-group--number .form-control{order:2}
.form-group--number button.up{order:3}
.form-group--number button::before,.form-group--number button::after{content:""!important;position:absolute!important;left:50%!important;top:50%!important;width:12px!important;height:2px!important;border:0!important;border-radius:2px;background:var(--as-chrome)!important;transform:translate(-50%,-50%)!important;display:block!important;margin:0!important}
.form-group--number button.down::after{display:none!important}
.form-group--number button.up::after{width:2px!important;height:12px!important}
.form-group--number button:hover,.ec-checkout-quantity .ec-checkout-quantity-control:hover{background:#e9eef7!important}
.form-group--number input,.form-group--number .form-control,.ec-checkout-quantity input{flex:0 0 46px!important;width:46px!important;max-width:46px!important;height:auto!important;min-height:0!important;margin:0!important;padding:0 2px!important;border:0!important;border-left:1px solid #eef1f6!important;border-right:1px solid #eef1f6!important;border-radius:0!important;background:#fff!important;text-align:center!important;font-size:15px!important;font-weight:700!important;color:var(--as-heading)!important;box-shadow:none!important;-moz-appearance:textfield;appearance:textfield}
.form-group--number input::-webkit-outer-spin-button,.form-group--number input::-webkit-inner-spin-button,.ec-checkout-quantity input::-webkit-outer-spin-button,.ec-checkout-quantity input::-webkit-inner-spin-button{-webkit-appearance:none;margin:0}
.ec-checkout-quantity .ec-checkout-quantity-control svg{width:16px!important;height:16px!important;stroke-width:2.2}
.ec-checkout-quantity .ec-checkout-quantity-minus svg[class*=trash],.ec-checkout-quantity .ec-checkout-quantity-minus .icon-tabler-trash{color:var(--as-gold-text)!important}
.kbz-qty-max button.up,.kbz-qty-max .ec-checkout-quantity-plus,.kbz-qty-min button.down{opacity:.35;cursor:not-allowed;pointer-events:none}
.kbz-qty-shake{animation:kbzshake .35s ease}
@keyframes kbzshake{0%,100%{transform:translateX(0)}25%{transform:translateX(-4px)}75%{transform:translateX(4px)}}
.kbz-qty-note{display:block;margin-top:6px;font-size:12px;font-weight:600;color:#b45309}
.kbz-updating{position:relative}
.kbz-updating::after{content:"";position:absolute;top:10px;right:10px;width:16px;height:16px;border-radius:50%;border:2px solid #ecdfb3;border-top-color:var(--as-gold);animation:kbzspin .7s linear infinite;z-index:5}
.kbz-flash{animation:kbzflash .6s ease}
@keyframes kbzspin{to{transform:rotate(360deg)}}
@keyframes kbzflash{0%{background:var(--as-cream)}100%{background:transparent}}
</style>
<script id="kbz-qty-live">
(function () {
    if (window.__kbzQtyLive) return;
    window.__kbzQtyLive = true;

    function num(s) {
        s = String(s || '');
        var m = s.match(/-?[\d.,]*\d/);
        if (!m) return NaN;
        var t = m[0], lc = t.lastIndexOf(','), ld = t.lastIndexOf('.');
        var decSep = null;
        if (lc > -1 && ld > -1) decSep = lc > ld ? ',' : '.';
        else if (ld > -1 && t.length - ld - 1 !== 3) decSep = '.';
        else if (lc > -1 && t.length - lc - 1 !== 3) decSep = ',';
        var clean = decSep ? t.split(decSep === '.' ? ',' : '.').join('').replace(decSep, '.') : t.replace(/[.,]/g, '');
        return parseFloat(clean);
    }
    function fmt(n, sample) {
        sample = String(sample || '').trim();
        var m = sample.match(/-?[\d.,]*\d/);
        if (!m) return n.toFixed(2);
        var t = m[0], pre = sample.slice(0, m.index), post = sample.slice(m.index + t.length);
        var lc = t.lastIndexOf(','), ld = t.lastIndexOf('.');
        var dec = '.', thou = ',';
        if (lc > ld && t.length - lc - 1 !== 3) { dec = ','; thou = '.'; }
        var di = t.lastIndexOf(dec);
        var decimals = (di > -1 && t.length - di - 1 !== 3) ? t.length - di - 1 : 0;
        var parts = Math.abs(n).toFixed(decimals).split('.');
        parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, thou);
        return (n < 0 ? '-' : '') + pre + parts.join(dec) + post;
    }
    function setMoney(el, value) {
        if (!el) return;
        var walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT, null), node;
        while ((node = walker.nextNode())) {
            if (/\d/.test(node.nodeValue)) {
                var txt = node.nodeValue, m = txt.match(/[^\s:]*-?[\d.,]*\d[^\s]*/);
                if (m) {
                    node.nodeValue = txt.slice(0, m.index) + fmt(value, m[0]) + txt.slice(m.index + m[0].length);
                    flash(el);
                    return;
                }
            }
        }
    }
    function flash(el) { el.classList.remove('kbz-flash'); void el.offsetWidth; el.classList.add('kbz-flash'); }

    var pending = [];
    function snapshot(input, old, els) {
        var snap = { input: input, old: old, parts: [] };
        els.forEach(function (el) { if (el) snap.parts.push({ el: el, html: el.innerHTML }); });
        pending.push(snap);
    }
    function restore(snap) {
        snap.parts.forEach(function (p) { if (p.el && p.el.isConnected) { p.el.innerHTML = p.html; flash(p.el); } });
        if (snap.input && snap.input.isConnected) {
            snap.input.value = snap.old;
            snap.input.setAttribute('data-kbz-last', snap.old);
            snap.input.setAttribute('max', snap.old);
            var wrap = snap.input.closest('.form-group--number, .ec-checkout-quantity');
            if (wrap) {
                wrap.classList.add('kbz-qty-shake');
                setTimeout(function () { wrap.classList.remove('kbz-qty-shake'); }, 400);
                refreshLimits(wrap);
            }
        }
    }
    var busy = [];
    function markBusy(el) { if (el) { el.classList.add('kbz-updating'); busy.push(el); clearTimeout(markBusy.t); markBusy.t = setTimeout(clearBusy, 15000); } }
    function clearBusy() { busy.forEach(function (e) { e.classList.remove('kbz-updating'); }); busy = []; }

    function isError(xhr) {
        if (!xhr) return false;
        if (xhr.status >= 400) return true;
        var j = xhr.responseJSON;
        if (!j && xhr.responseText) { try { j = JSON.parse(xhr.responseText); } catch (e) {} }
        return !!(j && j.error);
    }
    function onDone(url, xhr) {
        if (!/cart\/update/.test(url || '')) {
            if (/ajax\/checkout|ajax\/cart|checkout\/.*update/.test(url || '')) setTimeout(clearBusy, 150);
            return;
        }
        var snap = pending.shift();
        if (snap && isError(xhr)) {
            restore(snap);
            while (pending.length) restore(pending.pop());
            clearBusy();
        } else if (!pending.length) {
            setTimeout(clearBusy, 150);
        }
    }
    if (window.jQuery) {
        jQuery(document).ajaxComplete(function (e, xhr, opts) { onDone(opts && opts.url, xhr); });
    }
    if (window.axios && window.axios.interceptors) {
        axios.interceptors.response.use(function (r) { onDone(r.config && r.config.url, { status: r.status, responseJSON: r.data }); return r; },
            function (err) { var r = err.response || {}; onDone((err.config || {}).url, { status: r.status || 500, responseJSON: r.data }); return Promise.reject(err); });
    }

    function refreshLimits(wrap) {
        var input = wrap.querySelector('input');
        if (!input) return;
        var v = parseInt(input.value, 10) || 1, max = parseInt(input.getAttribute('max'), 10);
        wrap.classList.toggle('kbz-qty-max', !isNaN(max) && max > 0 && v >= max);
        wrap.classList.toggle('kbz-qty-min', wrap.classList.contains('product__qty') && v <= 1);
    }
    function refreshAll() { document.querySelectorAll('.form-group--number, .ec-checkout-quantity').forEach(refreshLimits); }
    document.addEventListener('DOMContentLoaded', function () { refreshAll(); setTimeout(refreshAll, 1500); });
    window.addEventListener('load', refreshAll);
    if (window.jQuery) { jQuery(document).ajaxComplete(function () { setTimeout(refreshAll, 60); }); }
    if (window.MutationObserver) {
        var kbzMoT; new MutationObserver(function () { clearTimeout(kbzMoT); kbzMoT = setTimeout(refreshAll, 80); })
            .observe(document.documentElement, { childList: true, subtree: true });
    }

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.product__qty .up, .product__qty .down, .ec-checkout-quantity-control');
        if (!btn) return;
        var wrap = btn.closest('.product__qty, .ec-checkout-quantity');
        var input = wrap && wrap.querySelector('input');
        if (!input) return;
        var old = parseInt(input.value, 10) || 1;
        var up = btn.classList.contains('up') || btn.classList.contains('ec-checkout-quantity-plus');
        var max = parseInt(input.getAttribute('max'), 10);
        if (up && !isNaN(max) && max > 0 && old >= max) {
            e.preventDefault(); e.stopImmediatePropagation();
            wrap.classList.add('kbz-qty-shake'); setTimeout(function () { wrap.classList.remove('kbz-qty-shake'); }, 400);
            return;
        }
        if (!up && old <= 1 && wrap.classList.contains('product__qty')) return;
        var expected = Math.max(1, old + (up ? 1 : -1));
        setTimeout(function () { apply(input, old, expected); refreshLimits(wrap); }, 0);
    }, true);
    document.addEventListener('change', function (e) {
        var input = e.target;
        if (!input.matches || !input.matches('.product__qty input, .ec-checkout-quantity input')) return;
        var old = parseInt(input.getAttribute('data-kbz-last') || input.defaultValue, 10) || 1;
        apply(input, old, parseInt(input.value, 10) || 1);
    }, true);

    function apply(input, old, expected) {
        var cur = parseInt(input.value, 10);
        var qty = (cur && cur !== old) ? cur : expected;
        if (qty === old) return;
        input.setAttribute('data-kbz-last', qty);

        var tr = input.closest('.form--shopping-cart tr');
        if (tr) {
            var box = document.querySelector('.ps-block--shopping-total');
            var rowTotal = tr.querySelector('td:nth-child(4) strong');
            snapshot(input, old, [rowTotal, box]);
            var priceEl = tr.querySelector('td.price .product__price > span') || tr.querySelector('td.price span');
            var unit = num(priceEl && priceEl.textContent);
            if (!isNaN(unit) && rowTotal) setMoney(rowTotal, unit * qty);
            var sub = 0, ok = true;
            document.querySelectorAll('.form--shopping-cart tbody tr').forEach(function (r) {
                var s = r.querySelector('td:nth-child(4) strong');
                var v = num(s && s.textContent);
                if (isNaN(v)) ok = false; else sub += v;
            });
            if (box && ok) {
                var heads = box.querySelectorAll('.ps-block__header span');
                var tax = heads[1] ? num(heads[1].textContent) || 0 : 0;
                if (heads[0]) setMoney(heads[0], sub);
                setMoney(box.querySelector('.ps-block__content h3 span'), sub + tax);
                markBusy(box);
            }
            return;
        }

        var item = input.closest('.cart-item');
        if (item) {
            var totEl = item.querySelector('.ec-checkout-item-total');
            var badge = item.querySelector('.checkout-quantity');
            var grands = Array.prototype.slice.call(document.querySelectorAll('.checkout-order-info .raw-total-text'));
            snapshot(input, old, [totEl, badge].concat(grands));
            var unitC = num((item.querySelector('.ec-checkout-item-price') || {}).textContent);
            var oldTot = num(totEl && totEl.textContent);
            if (badge) badge.textContent = qty;
            if (!isNaN(unitC)) {
                var newTot = unitC * qty;
                if (totEl) setMoney(totEl, newTot);
                var delta = isNaN(oldTot) ? unitC * (qty - old) : newTot - oldTot;
                var store = item.closest('.checkout-products-marketplace > div') || item.parentElement;
                if (!(store && /%/.test(store.textContent))) {
                    grands.forEach(function (g) { var v = num(g.textContent); if (!isNaN(v)) setMoney(g, v + delta); });
                }
            }
            markBusy(document.querySelector('.checkout-order-info > .bg-light') || document.querySelector('.checkout-order-info'));
        }
    }
})();
</script>