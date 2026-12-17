@extends('plugins/ecommerce::orders.master')

@section('title', trans('plugins/ecommerce::order.order_successfully_at_site', ['site_title' => Theme::getSiteTitle()]))

@push('header')
    @include('plugins/ecommerce::orders.partials.google-ads-conversion', ['orders' => $orders])
@endpush

@php
    $firstOrder = $orders->first();
    $customerName = $firstOrder->address?->name ?: $firstOrder->user?->name ?: trans('plugins/marketplace::order.thank_you.customer');
@endphp

@section('content')
    <div class="checkout-success-page">
        <div class="checkout-success-header">
            @include('plugins/ecommerce::orders.partials.logo')

            <div class="success-confirmation">
                <div class="success-checkmark">
                    <svg viewBox="0 0 52 52" class="checkmark-svg">
                        <circle class="checkmark-circle" cx="26" cy="26" r="25" fill="none"/>
                        <path class="checkmark-check" fill="none" d="M14.1 27.2l7.1 7.2 16.7-16.8"/>
                    </svg>
                </div>

                <div class="success-message">
                    <p class="success-order-number">
                        @if ($orders->count() > 1)
                            {{ trans('plugins/marketplace::order.thank_you.count_orders', ['count' => $orders->count()]) }}
                        @else
                            {{ trans('plugins/marketplace::order.thank_you.order') }} {{ $firstOrder->code }}
                        @endif
                    </p>
                    <h1 class="success-title">{{ trans('plugins/marketplace::order.thank_you.thank_you_name', ['name' => $customerName]) }}</h1>
                </div>
            </div>
        </div>

        <div class="checkout-success-body">
            <div class="checkout-success-main">
                <div class="confirmation-card">
                    <div class="confirmation-card-header">
                        <x-core::icon name="ti ti-circle-check" class="confirmation-icon" />
                        <div class="confirmation-text">
                            <h2>{{ trans('plugins/marketplace::order.thank_you.order_confirmed') }}</h2>
                            <p>{{ trans('plugins/marketplace::order.thank_you.order_accepted') }}</p>
                        </div>
                    </div>
                </div>

                @include('plugins/ecommerce::orders.thank-you.customer-info', [
                    'order' => $orders,
                    'isShowShipping' => false,
                ])

                @if(EcommerceHelper::isEnabledSupportDigitalProducts())
                    @foreach($orders as $order)
                        @include('plugins/ecommerce::orders.partials.digital-product-downloads-frontend', ['order' => $order])
                    @endforeach
                @endif

                <div class="success-actions">
                    <a class="btn-continue-shopping" href="{{ BaseHelper::getHomepageUrl() }}">
                        {{ trans('plugins/ecommerce::order.continue_shopping') }}
                    </a>
                    @if (auth('customer')->check())
                        <a class="btn-view-orders" href="{{ route('customer.orders') }}">
                            {{ trans('plugins/marketplace::order.thank_you.view_order_history') }}
                        </a>
                    @endif
                </div>

                @if (Route::has('public.contact'))
                    <div class="help-section">
                        <p>{{ trans('plugins/marketplace::order.thank_you.need_help') }} <a href="{{ route('public.contact') }}">{{ trans('plugins/marketplace::order.thank_you.contact_us') }}</a></p>
                    </div>
                @endif
            </div>

            <div class="checkout-success-sidebar">
                @php
                    $khItemsCount = $orders->sum(fn ($o) => $o->products->sum('qty'));
                    $khMulti = $orders->count() > 1;
                    $khShipping = $orders->sum('shipping_amount');
                    $khTax = EcommerceHelper::isTaxEnabled() ? $orders->sum('tax_amount') : 0;
                    $khShipTax = $orders->sum('shipping_tax_amount');
                    $khDiscount = $orders->sum('discount_amount');
                    $khFee = $orders->sum('payment_fee');
                @endphp

                <div class="kh-os-card">
                    <div class="kh-os-head">
                        <h3 class="kh-os-title">{{ trans('plugins/ecommerce::order.order_summary') }}</h3>
                        <span class="kh-os-count">{{ $khItemsCount }} {{ $khItemsCount == 1 ? __('item') : __('items') }}</span>
                    </div>

                    @foreach ($orders as $order)
                        @php
                            $orderProducts = apply_filters('ecommerce_thank_you_order_products', $order->products, $order);
                            $khStore = $order->store ?? null;
                        @endphp
                        <div class="kh-os-group">
                            <div class="kh-os-group-head">
                                <div class="kh-os-store">
                                    @if ($khStore && $khStore->logo)
                                        <img src="{{ RvMedia::getImageUrl($khStore->logo, 'thumb', false, RvMedia::getDefaultImage()) }}" alt="{{ $khStore->name }}">
                                    @else
                                        <span class="kh-os-store-icon"><x-core::icon name="ti ti-building-store" /></span>
                                    @endif
                                    <span class="kh-os-store-name">{{ $khStore?->name ?: Theme::getSiteTitle() }}</span>
                                </div>
                                <span class="kh-os-code">{{ $order->code }}</span>
                            </div>

                            <div class="kh-os-items">
                                @foreach ($orderProducts as $orderProduct)
                                    <div class="kh-os-item">
                                        <div class="kh-os-thumb">
                                            <img src="{{ RvMedia::getImageUrl($orderProduct->product_image, 'thumb', false, RvMedia::getDefaultImage()) }}" alt="{{ $orderProduct->product_name }}">
                                            <span class="kh-os-qty">{{ $orderProduct->qty }}</span>
                                        </div>
                                        <div class="kh-os-info">
                                            <p class="kh-os-name">{!! BaseHelper::clean($orderProduct->product_name) !!}</p>
                                            <div class="kh-os-meta">
                                                @if ($sku = Arr::get($orderProduct->options, 'sku', $orderProduct->product?->sku))
                                                    <span>{{ trans('plugins/ecommerce::products.sku') }}: {{ $sku }}</span>
                                                @endif
                                                @if ($attributes = Arr::get($orderProduct->options, 'attributes', ''))
                                                    <span>{{ $attributes }}</span>
                                                @endif
                                            </div>
                                            @if (!empty($orderProduct->product_options) && is_array($orderProduct->product_options))
                                                <div class="kh-os-options">
                                                    {!! render_product_options_html($orderProduct->product_options, $orderProduct->product?->front_sale_price ?? $orderProduct->price) !!}
                                                </div>
                                            @endif
                                            {!! apply_filters('ecommerce_thank_you_order_product_item', null, $orderProduct, $order) !!}
                                        </div>
                                        <div class="kh-os-price">
                                            <strong>{{ $orderProduct->price == 0 ? trans('plugins/ecommerce::ecommerce.free') : format_price($orderProduct->price * $orderProduct->qty) }}</strong>
                                            @if ($orderProduct->qty > 1 && $orderProduct->price > 0)
                                                <small>{{ format_price($orderProduct->price) }} &times; {{ $orderProduct->qty }}</small>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            @if ($khMulti)
                                <div class="kh-os-subtotals">
                                    @if ((float) $order->shipping_amount)
                                        <div class="kh-os-row"><span>{{ trans('plugins/ecommerce::order.shipping_fee') }}</span><span>{{ format_price($order->shipping_amount) }}</span></div>
                                    @endif
                                    <div class="kh-os-row kh-os-row-strong"><span>{{ __('Store total') }}</span><span>{{ format_price($order->amount) }}</span></div>
                                </div>
                            @endif

                            @if ($order->description)
                                <div class="kh-os-note"><x-core::icon name="ti ti-note" /> {{ $order->description }}</div>
                            @endif
                        </div>
                    @endforeach

                    <div class="kh-os-totals">
                        <div class="kh-os-row"><span>{{ trans('plugins/ecommerce::order.sub_amount') }}</span><span>{{ format_price($orders->sum('sub_total')) }}</span></div>
                        <div class="kh-os-row"><span>{{ trans('plugins/ecommerce::order.shipping_fee') }}</span><span>{{ $khShipping > 0 ? format_price($khShipping) : trans('plugins/ecommerce::ecommerce.free') }}</span></div>
                        @if ($khTax)
                            <div class="kh-os-row"><span>{{ trans('plugins/ecommerce::order.tax') }}</span><span>{{ format_price($khTax) }}</span></div>
                        @endif
                        @if ($khShipTax)
                            <div class="kh-os-row"><span>{{ trans('plugins/ecommerce::order.shipping_tax') }}</span><span>{{ format_price($khShipTax) }}</span></div>
                        @endif
                        @if ($khDiscount)
                            <div class="kh-os-row kh-os-discount"><span>{{ trans('plugins/ecommerce::order.discount') }}@if (!$khMulti && $firstOrder->coupon_code) <small>({{ $firstOrder->coupon_code }})</small>@endif</span><span>-{{ format_price($khDiscount) }}</span></div>
                        @endif
                        @if ($khFee)
                            <div class="kh-os-row"><span>{{ trans('plugins/payment::payment.payment_fee') }}</span><span>{{ format_price($khFee) }}</span></div>
                        @endif
                        <div class="kh-os-grand">
                            <span>{{ trans('plugins/ecommerce::order.total_amount') }}</span>
                            <span class="kh-os-grand-value">{{ format_price($orders->sum('amount')) }}</span>
                        </div>
                        @if ($khMulti)
                            <p class="kh-os-hint">{{ __('Your purchase was split into :count orders because the items come from different sellers.', ['count' => $orders->count()]) }}</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        .kh-os-card{background:#fff;border:1px solid #e4e8ef;border-radius:16px;box-shadow:0 1px 2px rgba(14, 14, 14, 0.05),0 4px 16px rgba(14, 14, 14, 0.06);overflow:hidden;color:var(--as-heading)}
        .kh-os-head{display:flex;align-items:center;justify-content:space-between;padding:20px 24px;border-bottom:1px solid #eef1f5}
        .kh-os-title{margin:0;font-size:18px;font-weight:700;color:var(--as-heading)}
        .kh-os-count{font-size:13px;font-weight:600;color:var(--as-gold-text);background:#f2f4f7;padding:4px 10px;border-radius:999px}
        .kh-os-group{padding:16px 24px;border-bottom:1px solid #eef1f5}
        .kh-os-group-head{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:8px}
        .kh-os-store{display:flex;align-items:center;gap:8px;min-width:0}
        .kh-os-store img{width:24px;height:24px;border-radius:6px;object-fit:cover;border:1px solid #eef1f5}
        .kh-os-store-icon{display:inline-flex;align-items:center;justify-content:center;width:24px;height:24px;border-radius:6px;background:#eef4ff;color:var(--as-gold-text)}
        .kh-os-store-icon svg{width:16px;height:16px}
        .kh-os-store-name{font-size:14px;font-weight:600;color:var(--as-heading);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .kh-os-code{flex-shrink:0;font-size:12px;font-weight:600;color:var(--as-gold-text);background:#f9fafb;border:1px solid #e4e7ec;padding:3px 8px;border-radius:6px;letter-spacing:.2px}
        .kh-os-item{display:flex;align-items:flex-start;gap:14px;padding:12px 0}
        .kh-os-item + .kh-os-item{border-top:1px dashed #eaecf0}
        .kh-os-thumb{position:relative;flex-shrink:0;width:64px;height:64px;border:1px solid #e4e7ec;border-radius:10px;background:#f9fafb}
        .kh-os-thumb img{width:100%;height:100%;object-fit:contain;border-radius:10px;padding:4px}
        .kh-os-qty{position:absolute;top:-8px;right:-8px;min-width:22px;height:22px;padding:0 6px;border-radius:999px;background:var(--as-chrome);color:#fff;font-size:12px;font-weight:600;display:flex;align-items:center;justify-content:center;border:2px solid #fff}
        .kh-os-info{flex:1;min-width:0}
        .kh-os-name{margin:0 0 4px;font-size:14px;font-weight:600;line-height:1.4;color:var(--as-heading);display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
        .kh-os-meta{display:flex;flex-wrap:wrap;gap:4px 10px;font-size:12px;color:#667085}
        .kh-os-options{font-size:12px;color:#667085;margin-top:4px}
        .kh-os-price{text-align:right;flex-shrink:0;white-space:nowrap}
        .kh-os-price strong{display:block;font-size:14px;font-weight:700;color:var(--as-heading)}
        .kh-os-price small{display:block;font-size:12px;color:#98a2b3;margin-top:2px}
        .kh-os-subtotals{margin-top:6px;padding:10px 12px;background:#f9fafb;border-radius:10px}
        .kh-os-row{display:flex;justify-content:space-between;gap:12px;font-size:14px;color:var(--as-gold-text);padding:4px 0}
        .kh-os-row span:last-child{color:var(--as-heading);font-weight:500;text-align:right}
        .kh-os-row-strong span{font-weight:600;color:var(--as-heading)}
        .kh-os-discount span:last-child{color:#039855}
        .kh-os-note{margin-top:10px;font-size:13px;color:var(--as-gold-text);background:var(--as-cream);border:1px solid var(--as-gold);border-radius:8px;padding:8px 10px}
        .kh-os-totals{padding:18px 24px 22px;background:#fcfcfd}
        .kh-os-grand{display:flex;justify-content:space-between;align-items:baseline;margin-top:10px;padding-top:14px;border-top:1px solid #e4e7ec;font-size:16px;font-weight:600;color:var(--as-heading)}
        .kh-os-grand-value{font-size:24px;font-weight:700;color:var(--as-heading)}
        .kh-os-hint{margin:12px 0 0;font-size:12px;color:#667085;line-height:1.5}
        @media (max-width:575px){.kh-os-head,.kh-os-group,.kh-os-totals{padding-left:16px;padding-right:16px}.kh-os-thumb{width:56px;height:56px}}
    </style>
@stop