{{-- AlphaStarEcom: shared button / mini-cart / quick-view polish (all screen sizes). --}}
<style>
:root{--kbz-navy:var(--as-chrome);--kbz-navy-2:var(--as-chrome);--kbz-red:var(--as-gold);--kbz-red-2:var(--as-gold);--kbz-line:#e2e8f0;--kbz-ink:var(--as-heading);--kbz-sub:#64748b}

/* ---------- Product buy buttons (quick view + product page) ---------- */
.ps-product__shopping{display:flex!important;flex-wrap:wrap;align-items:stretch;gap:10px;border-bottom:0!important}
.ps-product__shopping>figure{margin:0!important}
.ps-product__shopping .ps-btn,
.navigation--mobile-product .ps-btn{
    display:inline-flex!important;align-items:center;justify-content:center;gap:8px;
    min-height:48px;padding:0 26px!important;margin:0!important;
    border-radius:10px!important;border:1.5px solid transparent!important;
    font-size:15px!important;font-weight:700!important;line-height:1.4!important;letter-spacing:.2px;
    color:#fff!important;box-shadow:0 2px 6px rgba(14, 14, 14, 0.12);
    transition:background .15s,box-shadow .15s,transform .15s,border-color .15s;
    flex:1 1 160px;max-width:240px;white-space:nowrap
}
.ps-product__shopping .ps-btn:hover,.navigation--mobile-product .ps-btn:hover{transform:translateY(-1px);box-shadow:0 6px 16px rgba(14, 14, 14, 0.18)}
.ps-product__shopping .ps-btn:active{transform:none}
/* Add to cart = brand navy with bag icon */
.ps-product__shopping .ps-btn--black,.navigation--mobile-product .ps-btn--black{background:var(--kbz-navy)!important}
.ps-product__shopping .ps-btn--black:hover,.navigation--mobile-product .ps-btn--black:hover{background:var(--kbz-navy-2)!important}
.ps-product__shopping .ps-btn--black:before,.navigation--mobile-product .ps-btn--black:before{
    content:"";width:18px;height:18px;flex:none;background:currentColor;
    -webkit-mask:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M6 7h12l-1 13H7z'/%3E%3Cpath d='M9 7V6a3 3 0 0 1 6 0v1'/%3E%3C/svg%3E") center/contain no-repeat;
            mask:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M6 7h12l-1 13H7z'/%3E%3Cpath d='M9 7V6a3 3 0 0 1 6 0v1'/%3E%3C/svg%3E") center/contain no-repeat}
/* Buy now = red accent with bolt icon */
.ps-product__shopping .ps-btn:not(.ps-btn--black),.navigation--mobile-product .ps-btn:not(.ps-btn--black){background:var(--kbz-red)!important}
.ps-product__shopping .ps-btn:not(.ps-btn--black):hover,.navigation--mobile-product .ps-btn:not(.ps-btn--black):hover{background:var(--kbz-red-2)!important}
.ps-product__shopping .ps-btn:not(.ps-btn--black):before,.navigation--mobile-product .ps-btn:not(.ps-btn--black):before{
    content:"";width:18px;height:18px;flex:none;background:currentColor;
    -webkit-mask:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M13 2 4 14h7l-1 8 9-12h-7z'/%3E%3C/svg%3E") center/contain no-repeat;
            mask:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M13 2 4 14h7l-1 8 9-12h-7z'/%3E%3C/svg%3E") center/contain no-repeat}
.ps-product__shopping .ps-btn.btn-disabled,.ps-product__shopping .ps-btn[disabled]{background:var(--as-cream)!important;box-shadow:none;transform:none;cursor:not-allowed}
/* Wishlist / compare = square outline icon buttons */
.ps-product__shopping .ps-product__actions{display:flex!important;gap:10px;margin:0!important;padding:0!important;align-items:stretch}
.ps-product__shopping .ps-product__actions a{
    width:48px;height:48px;margin:0!important;border-radius:10px;border:1.5px solid var(--kbz-line);background:#fff;
    display:inline-flex!important;align-items:center;justify-content:center;color:var(--kbz-sub)!important;font-size:19px;
    transition:color .15s,border-color .15s,background .15s}
.ps-product__shopping .ps-product__actions a:hover{color:var(--kbz-navy)!important;border-color:var(--kbz-navy);background:#f1f5fb}
.ps-product__shopping .ps-product__actions a.added-to-wishlist,.ps-product__shopping .ps-product__actions a.active{color:var(--as-gold-text)!important;border-color:var(--kbz-red)}
.ps-product__shopping .ps-product__actions a i{margin:0!important}
/* quantity box next to buttons on product page */
.ps-product__shopping .form-group--number{height:48px;border-radius:10px;overflow:hidden;border:1.5px solid var(--kbz-line)}
.ps-product__shopping .form-group--number input{height:100%;border:0!important}

/* ---------- Quick view modal ---------- */
#product-quickview .modal-content{border:0;border-radius:18px;box-shadow:0 30px 80px rgba(14, 14, 14, 0.35);overflow:hidden}
#product-quickview .modal-close{width:38px;height:38px;border-radius:50%;background:#f1f5f9;display:flex;align-items:center;justify-content:center;top:14px!important;right:14px!important;z-index:5;transition:background .15s}
#product-quickview .modal-close:hover{background:#e2e8f0}
#product-quickview .modal-close i{font-size:16px;color:var(--kbz-ink)}
#product-quickview .ps-product__price{font-size:26px!important;font-weight:700}
#product-quickview .ps-product__desc ul li{color:var(--as-gold-text)}

/* ---------- Mini cart dropdown ---------- */
.ps-cart--mini .ps-cart__content{border:0!important;border-radius:16px!important;overflow:hidden;box-shadow:0 18px 50px rgba(14, 14, 14, 0.22)!important;min-width:340px;min-height:0!important;height:auto!important}
.ps-cart--mini .ps-cart__content:before,.ps-cart--mini .ps-cart__content:after{display:none!important}
.ps-cart--mini .ps-cart__items{padding:16px 18px!important;max-height:340px;overflow-y:auto}
.ps-cart--mini .ps-product--cart-mobile{border-bottom:1px solid #f1f5f9;padding-bottom:12px;margin-bottom:12px}
.ps-cart--mini .ps-product--cart-mobile:last-child{border-bottom:0;margin-bottom:0;padding-bottom:0}
.ps-cart--mini .ps-product--cart-mobile .ps-product__thumbnail img{border-radius:10px;border:1px solid #eef0f3}
.ps-cart--mini .ps-product--cart-mobile .ps-product__remove{width:28px;height:28px;border-radius:50%;display:flex;align-items:center;justify-content:center;color:var(--as-gold-text)}
.ps-cart--mini .ps-product--cart-mobile .ps-product__remove:hover{background:var(--as-cream);color:var(--as-gold-text)}
.ps-cart__footer{padding:16px 18px 18px!important;background:#f8fafc!important;border-top:1px solid #eef0f3}
.ps-cart__footer h5,.ps-cart__footer h3{display:flex!important;justify-content:space-between;align-items:baseline;margin:0 0 8px!important;font-size:14px!important;font-weight:500!important;color:var(--kbz-sub)!important;line-height:1.6!important}
.ps-cart__footer h5 strong,.ps-cart__footer h3 strong{float:none!important;color:var(--kbz-ink)!important;font-weight:600!important}
.ps-cart__footer h3{margin:10px 0 14px!important;padding-top:10px;border-top:1px dashed #d8dee7;font-size:16px!important;color:var(--kbz-ink)!important;font-weight:700!important}
.ps-cart__footer h3 strong{color:var(--as-gold-text)!important;font-size:18px;font-weight:800!important}
.ps-cart__footer figure{display:grid!important;grid-template-columns:1fr 1fr;gap:10px;margin:0!important}
.ps-cart__footer figure .ps-btn{
    display:flex!important;align-items:center;justify-content:center;min-height:46px;padding:0 12px!important;margin:0!important;width:auto!important;
    border-radius:10px!important;font-size:14.5px!important;font-weight:700!important;line-height:1.4!important;text-align:center;
    transition:background .15s,color .15s,border-color .15s}
.ps-cart__footer figure .ps-btn:first-child{background:#fff!important;color:var(--kbz-navy)!important;border:1.5px solid var(--kbz-navy)!important}
.ps-cart__footer figure .ps-btn:first-child:hover{background:var(--kbz-navy)!important;color:#fff!important}
.ps-cart__footer figure .ps-btn:last-child{background:var(--kbz-red)!important;color:#fff!important;border:1.5px solid var(--kbz-red)!important;box-shadow:0 4px 12px rgba(14, 14, 14, 0.3)}
.ps-cart__footer figure .ps-btn:last-child:hover{background:var(--kbz-red-2)!important;border-color:var(--kbz-red-2)!important}

/* Khmer script needs a little more line height so text is never clipped */
html[lang="kh"] .ps-btn,html[lang="km"] .ps-btn,html[lang="kh"] .btn,html[lang="km"] .btn{line-height:1.6!important}

@media (max-width:767.98px){
    .ps-product__shopping .ps-btn{max-width:none;flex:1 1 calc(50% - 5px);padding:0 12px!important;font-size:14.5px!important}
    .ps-product__shopping .ps-product__actions{flex:1 1 100%;justify-content:center}
    #product-quickview .modal-close{top:10px!important;right:10px!important}
    .ps-cart--mini .ps-cart__content{min-width:0}
}
</style>
