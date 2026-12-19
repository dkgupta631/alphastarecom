@if ($flashSale && $flashSale->end_date->isFuture())
    <div class="ps-deal-of-day">
        <div class="ps-container">
            <div class="ps-section__header">
                <div class="ps-block--countdown-deal">
                    <div class="ps-block__left">
                        <h3>{!! isset($title) ? BaseHelper::clean($title) : $flashSale->name !!}</h3>
                    </div>
                    <div class="ps-block__right">
                        <figure>
                            <figcaption>{{ __('End in') }}:</figcaption>
                            <ul class="ps-countdown" data-time="{{ $flashSale->end_date }}">
                                <li><span class="days"></span></li>
                                <li><span class="hours"></span></li>
                                <li><span class="minutes"></span></li>
                                <li><span class="seconds"></span></li>
                            </ul>
                        </figure>
                    </div>
                </div>
            </div>
            <div class="ps-section__content">
                <div class="ps-carousel--nav owl-slider"
                     data-owl-auto="false"
                     data-owl-loop="false"
                     data-owl-speed="10000"
                     data-owl-gap="30"
                     data-owl-nav="true"
                     data-owl-dots="true"
                     data-owl-item="7"
                     data-owl-item-xs="2"
                     data-owl-item-sm="3"
                     data-owl-item-md="4"
                     data-owl-item-lg="5"
                     data-owl-item-xl="6"
                     data-owl-duration="1000"
                     data-owl-mousedrag="on"
                >
                    @foreach($flashSale->products as $product)
                        @continue(! EcommerceHelper::showOutOfStockProducts() && $product->isOutOfStock())
                        <div class="ps-product ps-product--inner">
                            {!! Theme::partial('flash-sale-product', compact('product', 'flashSale')) !!}
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
    <style>
    /* Deal cards: equal-height titles that never clip, a tidy rating row and a rounded sold bar. */
    .ps-deal-of-day .ps-product--inner .ps-product__vendor{margin:0 0 8px;padding-bottom:8px;font-size:13px;line-height:1.4}
    .ps-deal-of-day .ps-product--inner .ps-product__title{display:-webkit-box!important;-webkit-box-orient:vertical;-webkit-line-clamp:2;overflow:hidden;line-height:1.4!important;height:2.8em;max-height:none!important;padding:0!important;margin:0 0 6px!important}
    .ps-deal-of-day .ps-product--inner .rating_wrap{display:flex;align-items:center;gap:6px;height:20px;margin:0 0 12px}
    .ps-deal-of-day .ps-product--inner .rating_wrap .rating{flex:0 0 auto}
    .ps-deal-of-day .ps-product__progress-bar .ps-progress__value{height:8px!important;border-radius:999px;overflow:hidden;margin-bottom:8px!important}
    .ps-deal-of-day .ps-product__progress-bar .ps-progress__value>span{border-radius:999px;max-width:100%}
    .ps-deal-of-day .ps-product__progress-bar p{margin:0!important;font-size:13px;line-height:1.4;color:var(--as-muted,#6b7280)}
    .ps-deal-of-day .ps-product__progress-bar p.text-danger{color:#dc3545!important;font-weight:600}
    </style>
@endif
