{{-- AlphaStarEcom: professional checkout + order-success UI (top bar, back button, steps, card styling) --}}
@php
    $kbzRt = fn ($name, $fallback) => \Illuminate\Support\Facades\Route::has($name) ? route($name) : url($fallback);
    $kbzIsSuccess = \Illuminate\Support\Str::endsWith(request()->path(), 'success');
    $kbzLogo = theme_option('logo') ? RvMedia::getImageUrl(theme_option('logo')) : null;
    $kbzCart = $kbzRt('public.cart', 'cart');
    $kbzHome = url('/');
    $kbzOrders = auth('customer')->check() ? $kbzRt('customer.orders', 'customer/orders') : null;
@endphp
<div class="kbz-cobar">
    <div class="kbz-cobar__in">
        @if ($kbzIsSuccess)
            <a class="kbz-cobar__back" href="{{ $kbzHome }}">
                <svg viewBox="0 0 24 24"><path d="m3 10 9-7 9 7v10a2 2 0 0 1-2 2h-4v-7H9v7H5a2 2 0 0 1-2-2Z"/></svg>
                <span>{{ __('Home') }}</span>
            </a>
        @else
            <a class="kbz-cobar__back" href="{{ $kbzCart }}"
               onclick="try{if(document.referrer&&document.referrer.indexOf(location.host)>-1&&history.length>1){history.back();return false;}}catch(e){}">
                <svg viewBox="0 0 24 24"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
                <span>{{ __('Back') }}</span>
            </a>
        @endif

        <a class="kbz-cobar__logo" href="{{ $kbzHome }}">
            @if ($kbzLogo)
                <img src="{{ $kbzLogo }}" alt="{{ theme_option('site_title', 'AlphaStarEcom') }}">
            @else
                <strong>AlphaStarEcom</strong>
            @endif
        </a>

        <span class="kbz-cobar__secure">
            <svg viewBox="0 0 24 24"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
            <span>{{ __('Secure checkout') }}</span>
        </span>
    </div>

    <ol class="kbz-steps">
        <li class="is-done"><span class="kbz-steps__dot">1</span><span class="kbz-steps__lbl">{{ __('Cart') }}</span></li>
        <li class="{{ $kbzIsSuccess ? 'is-done' : 'is-active' }}"><span class="kbz-steps__dot">2</span><span class="kbz-steps__lbl">{{ __('Checkout') }}</span></li>
        <li class="{{ $kbzIsSuccess ? 'is-done' : '' }}"><span class="kbz-steps__dot">3</span><span class="kbz-steps__lbl">{{ __('Complete') }}</span></li>
    </ol>
</div>

<style>
:root{--kc-navy:var(--as-chrome);--kc-navy2:var(--as-chrome);--kc-accent:var(--as-gold);--kc-bg:#f3f5f9;--kc-line:#e4e8ef;--kc-text:var(--as-heading);--kc-muted:#6b7280;--kc-green:#16a34a;--kc-shadow:0 1px 2px rgba(14, 14, 14, 0.05),0 4px 16px rgba(14, 14, 14, 0.06)}
body.checkout-page{background:var(--kc-bg)!important;color:var(--kc-text)}
.kbz-cobar{background:#fff;border-bottom:1px solid var(--kc-line);box-shadow:0 1px 0 rgba(14, 14, 14, 0.02);position:sticky;top:0;z-index:1020}
.kbz-cobar__in{max-width:1180px;margin:0 auto;padding:10px 16px;display:grid;grid-template-columns:1fr auto 1fr;align-items:center;gap:12px}
.kbz-cobar__back{justify-self:start;display:inline-flex;align-items:center;gap:8px;height:40px;padding:0 14px 0 10px;border-radius:10px;border:1px solid var(--kc-line);background:#fff;color:var(--kc-navy)!important;font-weight:600;font-size:14px;text-decoration:none!important;transition:background .15s,border-color .15s}
.kbz-cobar__back:hover{background:#f3f6fb;border-color:#ecdfb3}
.kbz-cobar svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:2.2;stroke-linecap:round;stroke-linejoin:round;flex:0 0 auto}
.kbz-cobar__logo img{max-height:42px;width:auto;display:block}
.kbz-cobar__secure{justify-self:end;display:inline-flex;align-items:center;gap:6px;font-size:13px;font-weight:600;color:var(--kc-green)}
.kbz-steps{list-style:none;margin:0 auto;padding:4px 16px 12px;max-width:520px;display:flex;align-items:center;justify-content:space-between;counter-reset:s}
.kbz-steps li{flex:1;display:flex;align-items:center;gap:8px;position:relative;color:var(--kc-muted);font-size:13px;font-weight:600}
.kbz-steps li:not(:last-child)::after{content:"";flex:1;height:2px;background:var(--kc-line);margin:0 10px;border-radius:2px}
.kbz-steps li.is-done:not(:last-child)::after{background:var(--kc-green)}
.kbz-steps li:last-child{flex:0 0 auto}
.kbz-steps__dot{width:26px;height:26px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;background:#eef1f6;color:var(--kc-muted);flex:0 0 auto}
.kbz-steps li.is-active{color:var(--kc-navy)}
.kbz-steps li.is-active .kbz-steps__dot{background:var(--kc-navy);color:#fff;box-shadow:0 0 0 4px rgba(14, 14, 14, 0.12)}
.kbz-steps li.is-done{color:var(--kc-green)}
.kbz-steps li.is-done .kbz-steps__dot{background:var(--kc-green);color:transparent;position:relative}
.kbz-steps li.is-done .kbz-steps__dot::after{content:"";position:absolute;width:6px;height:11px;border:solid #fff;border-width:0 2px 2px 0;transform:rotate(45deg);top:6px;left:10px}
body.checkout-page .checkout-content-wrap{max-width:1180px;padding-top:8px}
body.checkout-page .checkout-logo,body.checkout-page .checkout-logo + hr,body.checkout-page .checkout-success-header > hr{display:none!important}
body.checkout-page .form-checkout > div:first-child:has(.checkout-logo){display:none}
body.checkout-page #main-checkout-product-info{align-items:flex-start;row-gap:16px}
body.checkout-page .form-checkout{background:#fff;border:1px solid var(--kc-line);border-radius:16px;box-shadow:var(--kc-shadow);padding:24px 26px!important;margin-top:16px}
body.checkout-page .checkout-order-info > .bg-light{background:#fff!important;border:1px solid var(--kc-line);border-radius:16px;box-shadow:var(--kc-shadow);overflow:hidden}
@media (min-width:992px){
    body.checkout-page .checkout-order-info{position:sticky;top:120px}
}
body.checkout-page .bg-light{background:transparent!important}
body.checkout-page .cart-item-wrapper{padding:18px!important}
body.checkout-page .cart-item-wrapper > .bg-light.py-2 p{font-size:16px;font-weight:700;color:var(--kc-text)}
body.checkout-page .checkout-shipping-information-title,
body.checkout-page .form-checkout h5,body.checkout-page .form-checkout h4{font-size:18px!important;font-weight:700!important;color:var(--kc-text);margin-bottom:12px!important;display:flex;align-items:center;gap:8px}
body.checkout-page .checkout-shipping-information-title::before{content:"";width:4px;height:18px;border-radius:4px;background:var(--kc-accent)}
body.checkout-page .checkout-login-prompt{background:#f5f8fd;border:1px dashed #ecdfb3;border-radius:10px;padding:10px 12px;font-size:13.5px}
body.checkout-page .checkout-login-prompt p{margin:0}
body.checkout-page .form-control,body.checkout-page .form-select{min-height:48px;border-radius:10px!important;border:1px solid #dbe1ea!important;background-color:#fff!important;font-size:14.5px;color:var(--kc-text);box-shadow:none!important;transition:border-color .15s,box-shadow .15s}
body.checkout-page textarea.form-control{min-height:96px}
body.checkout-page .form-control:focus,body.checkout-page .form-select:focus{border-color:var(--kc-navy2)!important;box-shadow:0 0 0 3px rgba(14, 14, 14, 0.12)!important}
body.checkout-page input:-webkit-autofill,body.checkout-page input:-webkit-autofill:hover,body.checkout-page input:-webkit-autofill:focus{-webkit-box-shadow:0 0 0 1000px #fff inset!important;-webkit-text-fill-color:var(--kc-text)!important}
body.checkout-page .form-input-wrapper label{color:var(--kc-muted)!important;font-weight:500}
body.checkout-page .form-check-input{width:18px;height:18px;border-radius:5px;margin-top:2px}
body.checkout-page .form-check-input:checked{background-color:var(--kc-navy);border-color:var(--kc-navy)}
body.checkout-page .address-item,body.checkout-page .list-customer-address .address-item{border-radius:12px!important;border:1.5px solid var(--kc-navy2)!important;background:#f7faff!important;padding:14px 16px!important}
body.checkout-page .checkout-products-marketplace > div{border:1px solid var(--kc-line);border-radius:12px;padding:12px!important;margin-top:12px!important}
body.checkout-page .cart-item{align-items:center;padding:10px 0;margin:0!important}
body.checkout-page .checkout-product-img-wrapper{position:relative;width:72px;height:72px;border-radius:12px;background:#fff;border:1px solid var(--kc-line);display:flex;align-items:center;justify-content:center}
body.checkout-page .checkout-product-img-wrapper .item-thumb{width:100%;height:100%;object-fit:contain;border:0!important;padding:4px!important;border-radius:12px!important;background:#fff}
body.checkout-page .checkout-quantity{position:absolute;top:-8px;right:-8px;min-width:22px;height:22px;border-radius:11px;background:var(--kc-navy)!important;color:#fff!important;font-size:11px;font-weight:700;display:flex;align-items:center;justify-content:center;padding:0 6px;border:2px solid #fff}
body.checkout-page .cart-item p.mb-0{font-weight:600;font-size:14px;line-height:1.35}
body.checkout-page .cart-item small{color:var(--kc-muted)}
body.checkout-page .store-delivery-type-select{min-height:44px}
body.checkout-page .store-payment-methods-section{padding:0!important;margin-top:16px!important}
body.checkout-page .pm-heading{font-size:15px!important;font-weight:700!important;color:var(--kc-text)}
body.checkout-page .price-text,body.checkout-page .total-text{font-weight:600}
body.checkout-page .checkout-order-info .row.pt-1.border-top{border-top:1px dashed var(--kc-line)!important;padding-top:10px!important;margin-top:8px!important}
body.checkout-page .payment-checkout-btn,body.checkout-page .btn-primary{min-height:50px;padding:0 28px!important;border-radius:12px!important;background:var(--kc-navy)!important;border:0!important;color:#fff!important;font-weight:700!important;font-size:15px!important;box-shadow:0 6px 16px rgba(14, 14, 14, 0.22)!important;transition:transform .12s,box-shadow .15s,background .15s;display:inline-flex;align-items:center;justify-content:center;gap:8px}
body.checkout-page .payment-checkout-btn:hover,body.checkout-page .btn-primary:hover{background:var(--kc-navy2)!important;box-shadow:0 8px 22px rgba(14, 14, 14, 0.28)!important}
body.checkout-page .payment-checkout-btn:active{transform:translateY(1px)}
body.checkout-page .payment-checkout-btn::before{content:"";width:16px;height:16px;background:no-repeat center/16px url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='white' stroke-width='2.4' stroke-linecap='round' stroke-linejoin='round'%3E%3Crect x='4' y='11' width='16' height='10' rx='2'/%3E%3Cpath d='M8 11V7a4 4 0 0 1 8 0v4'/%3E%3C/svg%3E")}
body.checkout-page .back-to-cart-btn{height:46px;padding:0 16px;border-radius:12px;border:1px solid var(--kc-line);background:#fff;color:var(--kc-navy)!important;font-weight:600;font-size:14px}
body.checkout-page .back-to-cart-btn:hover{background:#f3f6fb}
body.checkout-page .checkout-success-page{max-width:1080px;margin:0 auto}
body.checkout-page .checkout-success-header{background:linear-gradient(135deg,var(--as-chrome) 0%,var(--as-chrome-2) 100%);border-radius:18px;padding:28px 28px!important;margin:16px 0 18px!important;color:#fff;box-shadow:0 10px 30px rgba(14, 14, 14, 0.22);position:relative;overflow:hidden}
body.checkout-page .checkout-success-header::after{content:"";position:absolute;right:-60px;top:-60px;width:220px;height:220px;border-radius:50%;background:rgba(255,255,255,.06)}
body.checkout-page .success-confirmation{display:flex;align-items:center;gap:18px;margin:0!important;padding:0!important;position:relative;z-index:1}
body.checkout-page .success-checkmark{background:#fff;border-radius:50%;padding:4px;flex:0 0 auto;box-shadow:0 0 0 6px rgba(255,255,255,.15)}
body.checkout-page .success-order-number{color:rgba(255,255,255,.75)!important;font-size:12.5px!important;letter-spacing:1px;font-weight:600;margin:0 0 4px!important}
body.checkout-page .success-title{color:#fff!important;font-size:26px!important;font-weight:800!important;margin:0!important}
body.checkout-page .kbz-success-sub{color:rgba(255,255,255,.85);font-size:14px;margin:6px 0 0}
body.checkout-page .confirmation-card,body.checkout-page .customer-info-card,body.checkout-page .order-summary-card{background:#fff!important;border:1px solid var(--kc-line)!important;border-radius:16px!important;box-shadow:var(--kc-shadow)!important}
body.checkout-page .confirmation-card{border-left:4px solid var(--kc-green)!important;background:#f6fdf8!important}
body.checkout-page .confirmation-card h2{color:#14532d!important}
body.checkout-page .card-section-title{font-size:17px!important;font-weight:700!important}
body.checkout-page .info-block-title{color:var(--kc-muted)!important;letter-spacing:.6px}
body.checkout-page .order-summary-card{position:sticky;top:120px}
body.checkout-page .order-summary-card img{border-radius:10px;border:1px solid var(--kc-line);background:#fff;object-fit:contain}
body.checkout-page .success-actions{display:flex;flex-wrap:wrap;gap:10px;margin-top:18px!important}
body.checkout-page .success-actions a,body.checkout-page .success-actions button{min-height:48px;padding:0 22px!important;border-radius:12px!important;font-weight:700!important;font-size:14.5px!important;display:inline-flex!important;align-items:center;justify-content:center;gap:8px;text-decoration:none!important;transition:background .15s,box-shadow .15s;cursor:pointer}
body.checkout-page .success-actions .btn-continue-shopping{background:var(--kc-navy)!important;color:#fff!important;border:0!important;box-shadow:0 6px 16px rgba(14, 14, 14, 0.22)}
body.checkout-page .success-actions .btn-continue-shopping:hover{background:var(--kc-navy2)!important}
body.checkout-page .success-actions .btn-view-orders,body.checkout-page .success-actions .kbz-btn-ghost{background:#fff!important;color:var(--kc-navy)!important;border:1px solid #ecdfb3!important}
body.checkout-page .success-actions .btn-view-orders:hover,body.checkout-page .success-actions .kbz-btn-ghost:hover{background:#f3f6fb!important}
body.checkout-page .success-actions svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
@media (max-width:767.98px){
    .kbz-cobar__in{grid-template-columns:auto 1fr auto;padding:8px 12px}
    .kbz-cobar__logo{justify-self:center}
    .kbz-cobar__logo img{max-height:34px}
    .kbz-cobar__back span{display:none}
    .kbz-cobar__back{width:40px;padding:0;justify-content:center}
    .kbz-cobar__secure span{display:none}
    .kbz-steps{padding:2px 14px 10px}
    .kbz-steps__lbl{font-size:12px}
    body.checkout-page .form-checkout{padding:16px!important;border-radius:14px}
    body.checkout-page .checkout-order-info{position:static}
    body.checkout-page .checkout-content-wrap{padding-left:10px;padding-right:10px}
    body.checkout-page .payment-checkout-btn{width:100%}
    body.checkout-page .checkout-success-header{padding:20px!important;border-radius:14px}
    body.checkout-page .success-title{font-size:21px!important}
    body.checkout-page .success-actions a,body.checkout-page .success-actions button{flex:1 1 100%}
    body.checkout-page .order-summary-card{position:static}
}
@media print{.kbz-cobar,.success-actions{display:none!important}body.checkout-page{background:#fff!important}}
</style>

@if ($kbzIsSuccess)
<script>
document.addEventListener('DOMContentLoaded', function () {
    var acts = document.querySelector('.checkout-success-page .success-actions');
    var title = document.querySelector('.checkout-success-page .success-message');
    if (title && !title.querySelector('.kbz-success-sub')) {
        var p = document.createElement('p');
        p.className = 'kbz-success-sub';
        p.textContent = @json(__('We have received your order and will contact you soon.'));
        title.appendChild(p);
    }
    if (!acts) return;
    var cont = acts.querySelector('.btn-continue-shopping');
    if (cont && !cont.querySelector('svg')) {
        cont.insertAdjacentHTML('afterbegin', '<svg viewBox="0 0 24 24"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>');
    }
    @if ($kbzOrders)
    if (!acts.querySelector('.btn-view-orders')) {
        acts.insertAdjacentHTML('beforeend', '<a class="kbz-btn-ghost" href="{{ $kbzOrders }}"><svg viewBox="0 0 24 24"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>' + @json(__('My orders')) + '</a>');
    }
    @endif
    var pr = document.createElement('button');
    pr.type = 'button';
    pr.className = 'kbz-btn-ghost';
    pr.innerHTML = '<svg viewBox="0 0 24 24"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>' + @json(__('Print receipt'));
    pr.addEventListener('click', function () { window.print(); });
    acts.appendChild(pr);
});
</script>
@endif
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

{{-- Checkout quantity box: clean, aligned − [qty] + control (all checkouts) --}}
<style>
body.checkout-page .ec-checkout-quantity{display:inline-flex!important;align-items:stretch!important;height:40px!important;border:1px solid var(--kc-line,#e5e7eb)!important;border-radius:10px!important;overflow:hidden;background:#fff!important;box-shadow:none!important;padding:0!important;gap:0!important}
body.checkout-page .ec-checkout-quantity .ec-checkout-quantity-control{width:40px!important;height:auto!important;min-height:0!important;margin:0!important;padding:0!important;border:0!important;border-radius:0!important;background:#f8fafc!important;display:flex!important;align-items:center!important;justify-content:center!important;color:var(--as-heading);cursor:pointer;transition:background .15s}
body.checkout-page .ec-checkout-quantity .ec-checkout-quantity-control:hover{background:#eef2f7!important}
body.checkout-page .ec-checkout-quantity .ec-checkout-quantity-control svg{width:16px;height:16px}
body.checkout-page .ec-checkout-quantity input{width:46px!important;height:auto!important;min-height:0!important;margin:0!important;padding:0!important;border:0!important;border-left:1px solid var(--kc-line,#e5e7eb)!important;border-right:1px solid var(--kc-line,#e5e7eb)!important;border-radius:0!important;background:#fff!important;text-align:center!important;font-size:15px!important;font-weight:700!important;line-height:1!important;color:var(--as-heading);-moz-appearance:textfield;appearance:textfield;box-shadow:none!important;align-self:stretch}
body.checkout-page .ec-checkout-quantity input::-webkit-outer-spin-button,body.checkout-page .ec-checkout-quantity input::-webkit-inner-spin-button{-webkit-appearance:none;margin:0}
</style>

{{-- VIP checkout (/checkoutt/...): no COD and no quantity change. Only on this page. --}}
@if (request()->is('checkoutt/*') || request()->is('*/checkoutt/*'))
<style>
.pm-cards>.payment-method-item:has(.js-store-payment-method[value="cod"]),
.payment-method-item:has(input[value="cod"]){display:none!important}
.ec-checkout-quantity{pointer-events:none!important}
.ec-checkout-quantity .ec-checkout-quantity-control{display:none!important}
.ec-checkout-quantity input{border:0!important;background:transparent!important;text-align:center}
</style>
<script>
(function () {
    function vipLock() {
        // Quantity: read-only
        document.querySelectorAll('.ec-checkout-quantity input').forEach(function (i) { i.readOnly = true; i.tabIndex = -1; });
        // COD: disabled; if it was selected, switch to the first ACLEDA option
        var cod = document.querySelectorAll('input[value="cod"].js-store-payment-method, input[name="payment_method"][value="cod"]');
        var codChecked = false;
        cod.forEach(function (r) { if (r.checked) codChecked = true; r.disabled = true; r.checked = false; });
        if (codChecked) {
            var a = document.querySelector('.js-store-payment-method[value="acleda"]');
            if (a) { a.checked = true; a.dispatchEvent(new Event('change', { bubbles: true })); }
        }
    }
    document.addEventListener('click', function (e) {
        if (e.target.closest && e.target.closest('.ec-checkout-quantity-control, [data-bb-toggle="increase-qty"], [data-bb-toggle="decrease-qty"]')) {
            e.preventDefault(); e.stopImmediatePropagation();
        }
    }, true);
    document.addEventListener('DOMContentLoaded', vipLock);
    new MutationObserver(function () { vipLock(); }).observe(document.documentElement, { childList: true, subtree: true });
})();
</script>
@endif