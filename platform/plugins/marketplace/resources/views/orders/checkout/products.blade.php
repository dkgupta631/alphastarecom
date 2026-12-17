<div class="bg-light py-2">
    <p class="font-weight-bold mb-0">{{ trans('plugins/ecommerce::order.products_label') }}</p>
</div>

<div class="checkout-products-marketplace shipping-method-wrapper">
    @foreach ($groupedProducts as $grouped)
        @php
            $cartItems = $grouped['products']->pluck('cartItem');
            $store = $grouped['store'];
            if (! $store->exists) {
                $store->id = 0;
                $store->name = get_ecommerce_setting('company_name_for_invoicing', get_ecommerce_setting('store_name')) ?: Theme::getSiteTitle();
                $store->logo = theme_option('favicon') ?: Theme::getLogo();
            }
            $storeId = $store->id;
            $sessionData = Arr::get($sessionCheckoutData, 'marketplace.' . $storeId, []);
            $shipping = Arr::get($sessionData, 'shipping', []);
            $defaultShippingOption = Arr::get($sessionData, 'shipping_option');
            $defaultShippingMethod = Arr::get($sessionData, 'shipping_method');
            $promotionDiscountAmount = Arr::get($sessionData, 'promotion_discount_amount', 0);
            $couponDiscountAmount = Arr::get($sessionData, 'coupon_discount_amount', 0);
            $shippingAmount = Arr::get($sessionData, 'shipping_amount', 0);
            $isFreeShipping = Arr::get($sessionData, 'is_free_shipping', 0);
            $rawTotal = Cart::rawTotalByItems($cartItems);
            $shippingCurrent = Arr::get($shipping, $defaultShippingMethod . '.' . $defaultShippingOption, []);
            $isAvailableShipping = Arr::get($sessionData, 'is_available_shipping', true);

            $orderAmount = max($rawTotal - $promotionDiscountAmount - $couponDiscountAmount, 0);
            $orderAmount += (float) $shippingAmount;

            // Security deposit vars (computed early for data attributes on the container div)
            $storeDeliveryType = Arr::get($sessionData, 'delivery_type', 'store_pickup');
            $depositPercent = $store->exists ? (float)($store->deposit_percentage ?? 0) : 0;
            $storeProductTotal = Cart::rawSubTotalByItems($cartItems);
            $depositAmount = $depositPercent > 0 ? $storeProductTotal * ($depositPercent / 100) : 0;
            $depositRequiredInitially = $depositPercent > 0 && in_array($storeDeliveryType, ['store_pickup', 'exhibition_booth']);
        @endphp
        <div class="mt-3 bg-light mb-3"
             data-store-id="{{ $storeId }}"
             data-deposit-percent="{{ $depositPercent }}"
             data-store-name="{{ e($store->name) }}"
             data-store-subtotal="{{ $storeProductTotal }}">
            @if (MarketplaceHelper::getSetting('show_vendor_info_at_checkout', true))
                <div class="p-2 vendor-information-section" style="background: antiquewhite;">
                    <img
                        class="img-fluid rounded"
                        src="{{ RvMedia::getImageUrl($store->logo_square ?: $store->logo, null, false, RvMedia::getDefaultImage()) }}"
                        alt="{{ $store->name }}"
                        style="max-width: 30px; margin-inline-end: 3px;"
                    >
                    <span class="font-weight-bold">{!! BaseHelper::clean($store->name) !!}</span>
                    @if ($store->id && EcommerceHelper::isReviewEnabled())
                        <div class="d-flex align-items-center gap-2">
                            @include(EcommerceHelper::viewPath('includes.rating-star'), ['avg' => $store->reviews()->avg('star')])
                            <span class="small text-muted">
                                @if (($reviewsCount = $store->reviews()->count()) === 1)
                                    ({{ trans('plugins/ecommerce::review.1_review') }})
                                @else
                                    ({{ trans('plugins/ecommerce::review.count_reviews', ['count' => number_format($reviewsCount)]) }})
                                @endif
                            </span>
                        </div>
                    @endif
                </div>
            @endif

            @php
                $filteredProducts = apply_filters('marketplace_checkout_store_products', $grouped['products'], $store);
            @endphp
            <div class="py-3">
                @foreach ($filteredProducts as $product)
                    @include('plugins/ecommerce::orders.checkout.product', [
                        'product' => $product,
                        'cartItem' => $product->cartItem,
                        'key' => $product->cartItem->rowId,
                    ])
                @endforeach
            </div>

            {!! apply_filters('marketplace_checkout_after_store_products', null, $grouped['products'], $store) !!}

            {{-- Delivery Type per store (Store Pickup is default) --}}
            @php
                $storeDeliveryType = Arr::get($sessionData, 'delivery_type', 'store_pickup');
                $deliveryFeeAddress      = (float) ($store->delivery_fee_address ?? 0);
                $deliveryFeeStorePickup  = (float) ($store->delivery_fee_store_pickup ?? 0);
                $deliveryFeeExhibition   = (float) ($store->delivery_fee_exhibition_booth ?? 0);
                $deliveryFees = [
                    'address'          => $deliveryFeeAddress,
                    'store_pickup'     => $deliveryFeeStorePickup,
                    'exhibition_booth' => $deliveryFeeExhibition,
                ];
                $currentDeliveryFee = $deliveryFees[$storeDeliveryType] ?? 0;
            @endphp
            {{-- Hidden field stores the selected delivery fee so the backend can pick it up --}}
            <input type="hidden"
                   name="delivery_fee[{{ $storeId }}]"
                   id="delivery-fee-input-{{ $storeId }}"
                   value="{{ $currentDeliveryFee }}">
            <input type="hidden"
                   name="security_deposit_amount[{{ $storeId }}]"
                   id="security-deposit-amount-{{ $storeId }}"
                   value="{{ $depositRequiredInitially ? number_format($depositAmount, 2, '.', '') : 0 }}">

            <div class="store-delivery-type-section px-3 pb-3">
                <h6 class="mb-2">{{ __('Delivery Type') }}:</h6>
                <select name="delivery_type[{{ $storeId }}]"
                        class="form-select store-delivery-type-select"
                        id="delivery-type-select-{{ $storeId }}"
                        data-store-id="{{ $storeId }}"
                        data-fee-address="{{ $deliveryFeeAddress }}"
                        data-fee-store-pickup="{{ $deliveryFeeStorePickup }}"
                        data-fee-exhibition-booth="{{ $deliveryFeeExhibition }}">
                    <option value="store_pickup" @selected($storeDeliveryType === 'store_pickup')>
                        {{ __('Store Pickup') }}
                        @if ($deliveryFeeStorePickup > 0) — {{ format_price($deliveryFeeStorePickup) }} @else — {{ __('Free') }} @endif
                    </option>
                    <option value="address" @selected($storeDeliveryType === 'address')>
                        {{ __('Address') }}
                        @if ($deliveryFeeAddress > 0) — {{ format_price($deliveryFeeAddress) }} @else — {{ __('Free') }} @endif
                    </option>
                    <option value="exhibition_booth" @selected($storeDeliveryType === 'exhibition_booth')>
                        {{ __('Exhibition Booth') }}
                        @if ($deliveryFeeExhibition > 0) — {{ format_price($deliveryFeeExhibition) }} @else — {{ __('Free') }} @endif
                    </option>
                </select>
                {{-- Delivery fee summary row --}}
                <div id="delivery-fee-breakdown-{{ $storeId }}" class="mt-2">
                    @if ($currentDeliveryFee > 0)
                        <div class="price-breakdown-box border rounded p-2 bg-light">
                            <div class="row mb-1">
                                <div class="col-7 small text-muted">{{ __('Products') }}:</div>
                                <div class="col-5 text-end small" id="store-product-subtotal-display-{{ $storeId }}">{{ format_price($storeProductTotal) }}</div>
                            </div>
                            <div class="row mb-1">
                                <div class="col-7 small text-muted">{{ __('Delivery fee') }}:</div>
                                <div class="col-5 text-end small fw-medium text-danger" id="store-delivery-fee-display-{{ $storeId }}">{{ format_price($currentDeliveryFee) }}</div>
                            </div>
                            <div class="row pt-1 border-top mt-1">
                                <div class="col-7 small fw-bold">{{ __('Store Total') }}:</div>
                                <div class="col-5 text-end small fw-bold text-primary" id="store-total-display-{{ $storeId }}">{{ format_price($storeProductTotal + $currentDeliveryFee) }}</div>
                            </div>
                        </div>
                    @else
                        <p class="mb-0 small text-muted" id="store-delivery-fee-free-{{ $storeId }}">
                            {{ __('Delivery fee') }}: <strong class="text-success">{{ __('Free') }}</strong>
                        </p>
                    @endif
                </div>
            </div>


            {{-- Deposit Percentage Calculation (only visible when store_pickup or exhibition_booth is selected) --}}
            @if ($depositPercent > 0)
                @php
                    $totalWithDeposit = $storeProductTotal + $depositAmount;
                @endphp
                <div class="store-deposit-section mx-3 mb-3 p-3 border border-warning rounded bg-warning-subtle"
                     id="store-deposit-section-{{ $storeId }}"
                     style="{{ $depositRequiredInitially ? '' : 'display:none;' }}">
                    <h6 class="mb-2 text-warning-emphasis">
                        <x-core::icon name="ti ti-percentage" class="me-1" />
                        {{ __('Deposit Information') }}
                    </h6>
                    <div class="row mb-1">
                        <div class="col-7">
                            <span class="text-muted">{{ __('Store Product Total') }}:</span>
                        </div>
                        <div class="col-5 text-end">
                            <span>{{ format_price($storeProductTotal) }}</span>
                        </div>
                    </div>
                    <div class="row mb-1">
                        <div class="col-7">
                            <span class="text-muted">{{ __('Deposit Amount (:percent%)', ['percent' => $depositPercent]) }}:</span>
                        </div>
                        <div class="col-5 text-end">
                            <span class="fw-bold text-warning-emphasis">{{ format_price($depositAmount) }}</span>
                        </div>
                    </div>
                    <div class="row pt-1 border-top mt-1">
                        <div class="col-7">
                            <span class="fw-bold">{{ __('Total Amount') }}:</span>
                        </div>
                        <div class="col-5 text-end">
                            <span class="fw-bold text-primary">{{ format_price($totalWithDeposit) }}</span>
                        </div>
                    </div>
                </div>
            @endif

            <hr class="border-dark-subtle" />
            @if (count($groupedProducts) > 1 && MarketplaceHelper::getSetting('display_order_total_info_for_each_store', false))
                <div class="p-3">
                    <div class="row">
                        <div class="col-6">
                            <p>{{ trans('plugins/ecommerce::order.sub_amount') }}:</p>
                        </div>
                        <div class="col-6 text-end">
                            <p class="price-text sub-total-text text-end">
                                {{ format_price(Cart::rawSubTotalByItems($cartItems)) }} </p>
                        </div>
                    </div>
                    @if (EcommerceHelper::isTaxEnabled())
                        <div class="row">
                            <div class="col-6">
                                <p>{{ trans('plugins/ecommerce::order.tax') }}:</p>
                            </div>
                            <div class="col-6 text-end">
                                <p class="price-text tax-price-text">
                                    {{ format_price(Cart::rawTaxByItems($cartItems)) }}</p>
                            </div>
                        </div>
                    @endif

                    @if ($couponDiscountAmount)
                        <div class="row">
                            <div class="col-6">
                                <p>{{ trans('plugins/ecommerce::order.discount') }}:</p>
                            </div>
                            <div class="col-6 text-end">
                                <p class="price-text coupon-price-text">{{ format_price($couponDiscountAmount) }}</p>
                            </div>
                        </div>
                    @endif

                    @if ($isAvailableShipping && MarketplaceHelper::isChargeShippingPerVendor())
                        <div class="row">
                            <div class="col-6">
                                <p>{{ trans('plugins/ecommerce::order.shipping_fee') }}:</p>
                            </div>
                            <div class="col-6 text-end">
                                <p class="price-text">
                                    @if (Arr::get($shippingCurrent, 'price') && $isFreeShipping)
                                        <span class="font-italic" style="text-decoration-line: line-through;">
                                            {{ format_price(Arr::get($shippingCurrent, 'price')) }}
                                        </span>
                                        <span class="font-weight-bold">{{ trans('plugins/ecommerce::order.free_shipping') }}</span>
                                    @else
                                        <span class="font-weight-bold">
                                            {{ format_price(Arr::get($shippingCurrent, 'price')) }}
                                        </span>
                                    @endif
                                </p>
                            </div>
                        </div>
                    @endif
                    <div class="row">
                        <div class="col-6">
                            <p>{{ trans('plugins/ecommerce::order.total') }}:</p>
                        </div>
                        <div class="col-6 float-end">
                            <p class="total-text raw-total-text mb-0" data-price="{{ $rawTotal }}">
                                {{ format_price($orderAmount) }}
                            </p>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    @endforeach
</div>
    {{-- Payment method: shown ONCE for the whole checkout (applies to every store's order) --}}
    @if (is_plugin_active('payment'))
        @php
            $defaultPaymentMethod = \Botble\Payment\Facades\PaymentMethods::getDefaultMethod();
            $storePaymentMethod = Arr::get($sessionData, 'payment_method', $defaultPaymentMethod ?: 'cod');

            // Global settings
            $globalCodEnabled      = (bool) get_payment_setting('status', \Botble\Payment\Enums\PaymentMethodEnum::COD);
            $globalBankEnabled     = (bool) get_payment_setting('status', \Botble\Payment\Enums\PaymentMethodEnum::BANK_TRANSFER);
            $globalBakongEnabled   = (bool) get_payment_setting('status', \Botble\Payment\Enums\PaymentMethodEnum::BAKONG);

            // Vendor payment method settings
            $vpm                   = $store->exists ? ($store->vendor_payment_methods ?? []) : [];
            $vendorCodEnabled      = (bool) ($vpm['cod']['enabled'] ?? $globalCodEnabled);
            $vendorBankEnabled     = (bool) ($vpm['bank_transfer_qr']['enabled'] ?? $globalBankEnabled);
            $vendorBakongEnabled   = (bool) ($vpm['bakong']['enabled'] ?? $globalBakongEnabled);

            // Effective availability = global AND vendor
            $showCod         = $globalCodEnabled && collect($groupedProducts)->every(fn ($g) => ! $g['store']->exists || (bool) (($g['store']->vendor_payment_methods ?? [])['cod']['enabled'] ?? $globalCodEnabled));
            $showBankQr      = $globalBankEnabled && $vendorBankEnabled;
            $showBakong      = true; // KHQR Payment always shown (first option)
            // KHQR + ACLEDA Pay both go through ACLEDA XPAY (paymentCard 0 = KHQR, 1 = card)
            $showAcleda      = app(\App\Services\Acleda\Settings::class)->available();
            // Normal checkout: ACLEDA Pay (card) is selected by default; the customer's own choice is kept on refresh.
            if ($showAcleda) {
                $postedMethod = request()->ajax() ? (string) request()->input('payment_method') : '';
                if (in_array($postedMethod, ['acleda', 'cod'], true)) {
                    $storePaymentMethod = $postedMethod;
                } elseif (! Arr::has($sessionData, 'payment_method') || ! in_array($storePaymentMethod, ['acleda', 'cod'], true)) {
                    $storePaymentMethod = 'acleda';
                }
            }
            $acledaChannel   = old('acleda_channel') ?: (request()->ajax() ? request()->input('acleda_channel') : null) ?: 'card';

            // Vendor bank transfer details
            $vendorAccountNumber = $vpm['bank_transfer_qr']['account_number'] ?? '';
            $vendorQrCode        = $vpm['bank_transfer_qr']['qr_code'] ?? '';

            // ACLEDA charges in USD/KHR only; in EUR or GBP the order total is charged in USD.
            $acledaUsdNote = ! in_array(strtoupper((string) get_application_currency()?->title), \App\Services\Acleda\PaymentService::CURRENCIES, true);
        @endphp
        <div class="store-payment-methods-section checkout-payment-once mt-3 mb-3 p-3 bg-light" id="store-payment-section-all">
            <h6 class="mb-2 pm-heading">{{ __('Payment method') }}:</h6>
            @once
            <style>
            .pm-heading{font-size:14px;font-weight:500;color:#6b7280;margin-bottom:12px!important}
            .list_payment_method.pm-cards{display:flex;flex-direction:column;gap:12px;border:0;padding:0;margin:0}
            .pm-cards>.payment-method-item{position:relative;background:#f1f2f4;border:1.5px solid transparent!important;border-radius:14px!important;padding:14px 16px!important;margin:0!important;transition:background .15s,border-color .15s,box-shadow .15s}
            .pm-cards>.payment-method-item:hover{background:#ebedf0}
            .pm-cards>.payment-method-item:has(>.js-store-payment-method:checked){background:#f1f2f4;border-color:#d7e8c4!important;box-shadow:0 2px 8px rgba(0,0,0,.06)}
            .pm-cards .magic-radio{position:absolute;opacity:0;pointer-events:none}
            .pm-cards label.pm-card-label{display:flex!important;align-items:center;gap:14px;width:100%;margin:0!important;padding:0!important;cursor:pointer;min-height:46px}
            .pm-cards label.pm-card-label:before,.pm-cards label.pm-card-label:after{display:none!important;content:none!important}
            .pm-icon{flex:0 0 46px;width:46px;height:46px;border-radius:12px;background:#fff;display:flex;align-items:center;justify-content:center;box-shadow:0 1px 3px rgba(0,0,0,.08)}
            .pm-icon svg,.pm-icon i{width:26px;height:26px;font-size:26px}
            .pm-icon-logo{padding:0;overflow:hidden;background:transparent;box-shadow:0 1px 3px rgba(0,0,0,.12)}.pm-icon-logo img{width:100%;height:100%;object-fit:cover;display:block;border-radius:12px}
            .pm-icon-green{color:#2e7d32}.pm-icon-blue{color:var(--as-gold-text)}.pm-icon-red{color:#e11d2a}
            .pm-text{flex:1;min-width:0;display:flex;flex-direction:column;line-height:1.3}
            .pm-title{font-size:15px;font-weight:600;color:var(--as-heading)}
            .pm-sub{font-size:12px;font-weight:400;color:#6b7280;margin-top:2px}
            .pm-sub--note{color:var(--as-gold-text);font-weight:600}
            .pm-radio{flex:0 0 22px;width:22px;height:22px;border-radius:50%;border:2px solid #b8bec6;background:#fff;position:relative;transition:border-color .15s}
            .pm-radio:after{content:"";position:absolute;inset:4px;border-radius:50%;background:#7cb342;transform:scale(0);transition:transform .15s}
            .pm-cards .magic-radio:checked+label .pm-radio{border-color:#7cb342}
            .pm-cards .magic-radio:checked+label .pm-radio:after{transform:scale(1)}
            .pm-cards .magic-radio:focus-visible+label .pm-radio{outline:2px solid #7cb342;outline-offset:2px}
            .pm-cards .payment_collapse_wrap{padding-left:60px}
            .pm-cards .payment_collapse_wrap p{font-size:13px;margin-bottom:0}
            @media (max-width:575px){.pm-cards .payment_collapse_wrap{padding-left:0}.pm-title{font-size:14px}}
            </style>
            @endonce
            <ul class="list-group list_payment_method pm-cards">

                {{-- Bakong Transfer --}}
                @if ($showAcleda)
                    <li class="list-group-item payment-method-item">
                        <input
                            class="magic-radio js-store-payment-method"
                            id="store-payment-acleda-khqr-{{ $storeId }}"
                            name="checkout_payment_choice"
                            type="radio"
                            value="acleda"
                                data-acleda-channel="khqr"
                            data-store-id="{{ $storeId }}"
                            @checked($storePaymentMethod === 'acleda' && $acledaChannel !== 'card')
                        >
                        <label for="store-payment-acleda-khqr-{{ $storeId }}" class="form-label fw-medium pm-card-label">
                            <span class="pm-icon pm-icon-logo"><img src="{{ asset('vendor/core/plugins/payment/images/khqr-logo.png') }}" alt="KHQR" width="46" height="46" loading="lazy"></span>
                            <span class="pm-text">
                                <span class="pm-title">{{ __('KHQR Payment') }}</span>
                                <span class="pm-sub">{{ __('Scan to pay with Bakong app or any bank apps') }}</span>
                                @if ($acledaUsdNote)
                                    <span class="pm-sub pm-sub--note">{{ __('Charged in US dollars (USD)') }}</span>
                                @endif
                            </span>
                            <span class="pm-radio" aria-hidden="true"></span>
                        </label>
                    </li>
                @endif

                {{-- Bank Transfer with QR --}}
                @if ($showAcleda)
                    <li class="list-group-item payment-method-item">
                        <input
                            class="magic-radio js-store-payment-method"
                            id="store-payment-acleda-card-{{ $storeId }}"
                            name="checkout_payment_choice"
                            type="radio"
                            value="acleda"
                                data-acleda-channel="card"
                            data-store-id="{{ $storeId }}"
                            @checked($storePaymentMethod === 'acleda' && $acledaChannel === 'card')
                        >
                        <label for="store-payment-acleda-card-{{ $storeId }}" class="form-label fw-medium pm-card-label">
                            <span class="pm-icon pm-icon-logo"><img src="{{ asset('vendor/core/plugins/payment/images/acleda.png') }}" alt="ACLEDA Pay" width="46" height="46" loading="lazy"></span>
                            <span class="pm-text">
                                <span class="pm-title">{{ __('ACLEDA Pay') }}</span>
                                <span class="pm-sub">{{ __('ACLEDA Cards / Bank Account / ACLEDA mobile') }}</span>
                                @if ($acledaUsdNote)
                                    <span class="pm-sub pm-sub--note">{{ __('Charged in US dollars (USD)') }}</span>
                                @endif
                            </span>
                            <span class="pm-radio" aria-hidden="true"></span>
                        </label>
                    </li>
                @endif

                {{-- Cash on Delivery --}}
                @if ($showCod)
                    <li class="list-group-item payment-method-item">
                        <input
                            class="magic-radio js-store-payment-method"
                            id="store-payment-cod-{{ $storeId }}"
                            name="checkout_payment_choice"
                            type="radio"
                            value="cod"
                            data-store-id="{{ $storeId }}"
                            @checked($storePaymentMethod === 'cod')
                        >
                        <label for="store-payment-cod-{{ $storeId }}" class="form-label fw-medium pm-card-label">
                            <span class="pm-icon pm-icon-green"><x-core::icon name="ti ti-truck-delivery" /></span>
                            <span class="pm-text">
                                <span class="pm-title">{{ get_payment_setting('name', 'cod') ?: trans('plugins/payment::payment.payment_via_cod') }}</span>
                                <span class="pm-sub">{{ __('Pay with cash when you receive your order') }}</span>
                            </span>
                            <span class="pm-radio" aria-hidden="true"></span>
                        </label>
                        @if ($codDesc = get_payment_setting('description', 'cod'))
                            <div @class(['payment_collapse_wrap collapse mt-1', 'show' => $storePaymentMethod === 'cod'])>
                                <p class="text-muted">{!! BaseHelper::clean($codDesc) !!}</p>
                            </div>
                        @endif
                    </li>
                @endif

            </ul>
        </div>
    @endif

{{-- Global payment_method field for backend compatibility.
     Must be type="radio" with checked so BPayment.initResources() finds it via :checked
     and does NOT fall into its fallback .trigger('change') branch, which would cause
     an infinite AJAX loop via checkout.js -> calculateShippingFee. --}}
<input type="radio"
       name="payment_method"
       id="checkout-global-payment-method"
       value="{{ \Botble\Payment\Facades\PaymentMethods::getSelectedMethod() ?: \Botble\Payment\Facades\PaymentMethods::getDefaultMethod() }}"
       checked
       style="position:absolute;opacity:0;pointer-events:none;width:0;height:0;">
    {{-- ACLEDA XPAY channel: khqr (paymentCard=0) or card (paymentCard=1) --}}
    <input type="hidden" name="acleda_channel" id="checkout-acleda-channel" value="{{ $acledaChannel ?? old('acleda_channel', 'khqr') }}">

<script>
(function () {
    'use strict';

    // Sync per-store payment method to the global payment_method field
    function syncAcledaChannel() {
        var checked = document.querySelector('.js-store-payment-method[value="acleda"]:checked');
        var input = document.getElementById('checkout-acleda-channel');
        if (input && checked) input.value = checked.dataset.acledaChannel || 'khqr';
    }

    function syncGlobalPaymentMethod(selectedValue) {
        var globalInput = document.getElementById('checkout-global-payment-method');
        if (globalInput) {
            globalInput.value = selectedValue;
            // NOTE: Do NOT dispatch 'change' here — would cause infinite AJAX loop.
        }
    }

    // Handle collapse show/hide for store payment methods
    function handleStorePaymentCollapse(radioInput) {
        var listGroup = radioInput.closest('.list-group');
        if (!listGroup) return;
        listGroup.querySelectorAll('.payment_collapse_wrap').forEach(function (el) {
            el.classList.remove('show', 'active');
        });
        var selectedItem = radioInput.closest('.list-group-item');
        if (selectedItem) {
            var collapseWrap = selectedItem.querySelector('.payment_collapse_wrap');
            if (collapseWrap) {
                collapseWrap.classList.add('show', 'active');
            }
        }
    }

    // Handle file name display for upload inputs
    function handleFileInputLabel(fileInput) {
        var wrapper = fileInput.closest('.bb-file-upload-wrapper');
        if (!wrapper) return;
        var nameSpan = wrapper.querySelector('.bb-file-name');
        var placeholderSpan = wrapper.querySelector('.bb-file-placeholder');
        if (fileInput.files && fileInput.files[0]) {
            if (nameSpan) nameSpan.textContent = fileInput.files[0].name;
            if (placeholderSpan) placeholderSpan.style.display = 'none';
        }
    }

    // Update the delivery fee display and hidden input when delivery type changes
    function handleDeliveryTypeChange(select) {
        var storeId = select.dataset.storeId;
        var feeMap = {
            'address':          parseFloat(select.dataset.feeAddress || 0),
            'store_pickup':     parseFloat(select.dataset.feeStorePickup || 0),
            'exhibition_booth': parseFloat(select.dataset.feeExhibitionBooth || 0),
        };
        var selectedType = select.value;
        var fee = feeMap[selectedType] || 0;

        // Update hidden fee input
        var feeInput = document.getElementById('delivery-fee-input-' + storeId);
        if (feeInput) feeInput.value = fee;

        // Update price breakdown display
        var breakdownBox = document.getElementById('delivery-fee-breakdown-' + storeId);
        if (breakdownBox) {
            // Get product subtotal from data attribute
            var storeContainer = select.parentElement ? select.parentElement.closest('[data-store-id]') : null;
            var productSubtotal = storeContainer ? parseFloat(storeContainer.dataset.storeSubtotal || 0) : 0;
            var storeTotal = productSubtotal + fee;

            var fmt = function(n) { return n.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}); };

            if (fee > 0) {
                breakdownBox.innerHTML = '<div class="price-breakdown-box border rounded p-2 bg-light">' +
                    '<div class="row mb-1"><div class="col-7 small text-muted">{{ __("Products") }}:</div><div class="col-5 text-end small">' + fmt(productSubtotal) + '</div></div>' +
                    '<div class="row mb-1"><div class="col-7 small text-muted">{{ __("Delivery fee") }}:</div><div class="col-5 text-end small fw-medium text-danger">' + fmt(fee) + '</div></div>' +
                    '<div class="row pt-1 border-top mt-1"><div class="col-7 small fw-bold">{{ __("Store Total") }}:</div><div class="col-5 text-end small fw-bold text-primary">' + fmt(storeTotal) + '</div></div>' +
                    '</div>';
            } else {
                breakdownBox.innerHTML = '<p class="mb-0 small text-muted">{{ __("Delivery fee") }}: <strong class="text-success">{{ __("Free") }}</strong></p>';
            }
        }

        // Update overall delivery fees total in sidebar
        updateTotalDeliveryFees();

        // Show/hide security deposit section
        var depositSection = document.getElementById('store-deposit-section-' + storeId);
        var depositAmountInput = document.getElementById('security-deposit-amount-' + storeId);
        var storeContainer2 = select.parentElement ? select.parentElement.closest('[data-store-id]') : null;
        var depositPercent = storeContainer2 ? parseFloat(storeContainer2.dataset.depositPercent || 0) : 0;
        var storeSubtotal2 = storeContainer2 ? parseFloat(storeContainer2.dataset.storeSubtotal || 0) : 0;
        var requiresDeposit = (selectedType === 'store_pickup' || selectedType === 'exhibition_booth') && depositPercent > 0;

        if (depositSection) {
            depositSection.style.display = requiresDeposit ? '' : 'none';
        }
        if (depositAmountInput) {
            depositAmountInput.value = requiresDeposit ? (storeSubtotal2 * depositPercent / 100).toFixed(2) : 0;
        }
    }

    // Compute total delivery fees across all stores and update sidebar display
    function updateTotalDeliveryFees() {
        var total = 0;
        document.querySelectorAll('[id^="delivery-fee-input-"]').forEach(function (input) {
            total += parseFloat(input.value || 0);
        });
        var totalEl = document.getElementById('checkout-total-delivery-fees');
        if (totalEl) {
            if (total > 0) {
                totalEl.closest('.checkout-delivery-fees-row') && (totalEl.closest('.checkout-delivery-fees-row').style.display = '');
                totalEl.textContent = total.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
            } else {
                var row = totalEl.closest('.checkout-delivery-fees-row');
                if (row) row.style.display = 'none';
            }
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        // Initialize: sync first checked store payment method to global field
        var firstChecked = document.querySelector('.js-store-payment-method:checked');
        if (firstChecked) {
            syncGlobalPaymentMethod(firstChecked.value);
        }
        syncAcledaChannel();

        // Initialize delivery fee totals
        updateTotalDeliveryFees();

        document.addEventListener('change', function (e) {
            // Per-store payment method radios
            if (e.target && e.target.classList.contains('js-store-payment-method')) {
                // One hosted ACLEDA payment covers the whole checkout: same option for every store.
                if (e.target.value === 'acleda' || document.querySelector('.js-store-payment-method[value="acleda"]:checked')) {
                    var ch = e.target.dataset.acledaChannel || '';
                    document.querySelectorAll('.js-store-payment-method').forEach(function (radio) {
                        radio.checked = radio.value === e.target.value && (radio.dataset.acledaChannel || '') === ch;
                    });
                }
                syncAcledaChannel();
                handleStorePaymentCollapse(e.target);
                syncGlobalPaymentMethod(e.target.value);
            }

            // Delivery type selects — update fee display
            if (e.target && e.target.classList.contains('store-delivery-type-select')) {
                handleDeliveryTypeChange(e.target);
            }

            // File name display for bank transfer uploads
            if (e.target && e.target.classList.contains('bb-file-input') && e.target.name && e.target.name.startsWith('payment_proof_store')) {
                handleFileInputLabel(e.target);
            }
        });
    });

    // ====== Security Deposit Modal Intercept ======
    var _sdCheckoutBtn = null;

    function _sdGetStores() {
        var stores = [];
        document.querySelectorAll('.store-delivery-type-select').forEach(function (sel) {
            var deliveryType = sel.value;
            if (deliveryType !== 'store_pickup' && deliveryType !== 'exhibition_booth') return;
            var storeId = sel.dataset.storeId;
            var container = sel.parentElement ? sel.parentElement.closest('[data-store-id]') : null;
            if (!container) return;
            var depositPercent = parseFloat(container.dataset.depositPercent || 0);
            if (depositPercent <= 0) return;
            var storeSubtotal = parseFloat(container.dataset.storeSubtotal || 0);
            var depositAmount = storeSubtotal * depositPercent / 100;
            var storeName = container.dataset.storeName || ('Store #' + storeId);
            stores.push({storeId: storeId, storeName: storeName, depositPercent: depositPercent, depositAmount: depositAmount});
        });
        return stores;
    }

    function _sdEscape(str) {
        return String(str).replace(/[&<>"']/g, function (c) {
            return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c];
        });
    }

    function _sdBuildModal(stores) {
        var body = document.getElementById('sd-modal-body');
        if (!body) return;
        var html = '';
        stores.forEach(function (store) {
            html += '<div class="p-3 border-bottom">' +
                '<div class="mb-2"><strong>' + _sdEscape(store.storeName) + '</strong>' +
                ' <span class="badge bg-warning-subtle text-warning-emphasis">Deposit: ' + store.depositPercent + '% (' + store.depositAmount.toLocaleString(undefined, {minimumFractionDigits: 2}) + ')</span></div>' +
                '<div class="mb-2">' +
                  '<label class="form-label small mb-1" for="sd-txn-' + store.storeId + '">{{ __('Transaction Number') }} <span class="text-danger">*</span></label>' +
                  '<input type="text" class="form-control form-control-sm sd-txn-input" id="sd-txn-' + store.storeId + '" name="security_deposit_txn[' + store.storeId + ']" placeholder="{{ __('Enter transaction reference number') }}">' +
                '</div>' +
                '<div>' +
                  '<label class="form-label small mb-1" for="sd-proof-' + store.storeId + '">{{ __('Proof of Payment (Attachment)') }} <span class="text-danger">*</span></label>' +
                  '<input type="file" class="form-control form-control-sm sd-proof-input" id="sd-proof-' + store.storeId + '" name="security_deposit_proof[' + store.storeId + ']" accept=".jpg,.jpeg,.png,.pdf">' +
                  '<small class="text-muted">{{ __('Accepted: jpg, jpeg, png, pdf') }}</small>' +
                '</div>' +
                '</div>';
        });
        body.innerHTML = html;
    }

    function _sdValidate() {
        var allFilled = true;
        document.querySelectorAll('#sd-modal-body .sd-txn-input').forEach(function (inp) {
            if (!inp.value.trim()) allFilled = false;
        });
        document.querySelectorAll('#sd-modal-body .sd-proof-input').forEach(function (inp) {
            if (!inp.files || !inp.files.length) allFilled = false;
        });
        var btn = document.getElementById('sd-proceed-btn');
        if (btn) btn.disabled = !allFilled;
    }

    // Intercept checkout button click in capture phase — runs before payment.js
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.payment-checkout-btn');
        if (!btn) return;
        // ACLEDA (hosted page) and Cash on delivery place the order directly: no deposit-proof popup.
        var _pm = document.querySelector('.js-store-payment-method:checked');
        if (_pm && ['acleda', 'cod'].indexOf(_pm.value) !== -1) return;
        if (window._sdDepositApproved) {
            window._sdDepositApproved = false;
            return;
        }
        var stores = _sdGetStores();
        if (stores.length === 0) return;
        e.stopPropagation();
        e.stopImmediatePropagation();
        e.preventDefault();
        _sdCheckoutBtn = btn;
        _sdBuildModal(stores);
        _sdValidate();
        var modalEl = document.getElementById('security-deposit-modal');
        if (modalEl) {
            if (typeof bootstrap !== 'undefined') {
                var modal = bootstrap.Modal.getOrCreate ? bootstrap.Modal.getOrCreate(modalEl) : new bootstrap.Modal(modalEl, {backdrop: 'static', keyboard: false});
                modal.show();
            } else if (typeof $ !== 'undefined' && typeof $.fn.modal !== 'undefined') {
                $(modalEl).modal({backdrop: 'static', keyboard: false});
                $(modalEl).modal('show');
            }
        }
    }, true);

    document.addEventListener('DOMContentLoaded', function () {
        var modalEl = document.getElementById('security-deposit-modal');
        if (!modalEl) return;
        modalEl.addEventListener('input', _sdValidate);
        modalEl.addEventListener('change', _sdValidate);
        var proceedBtn = document.getElementById('sd-proceed-btn');
        if (proceedBtn) {
            proceedBtn.addEventListener('click', function () {
                if (typeof bootstrap !== 'undefined') {
                    var modal = bootstrap.Modal.getInstance(modalEl);
                    if (modal) modal.hide();
                } else if (typeof $ !== 'undefined') {
                    $(modalEl).modal('hide');
                }
                if (_sdCheckoutBtn) {
                    window._sdDepositApproved = true;
                    _sdCheckoutBtn.click();
                }
            });
        }
    });
})();
</script>

{{-- Security Deposit Confirmation Modal (inside the form so file inputs are submitted) --}}
<div class="modal fade" id="security-deposit-modal" tabindex="-1" aria-labelledby="security-deposit-modal-label" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-warning-subtle">
                <h5 class="modal-title" id="security-deposit-modal-label">
                    <i class="ti ti-shield-check me-2"></i>
                    {{ __('Security Deposit Confirmation') }}
                </h5>
            </div>
            <div class="modal-body p-0" id="sd-modal-body">
                {{-- Vendor cards injected by JS --}}
            </div>
            <div class="modal-footer d-flex align-items-center">
                <small class="text-muted me-auto">{{ __('Complete all required fields above to proceed to checkout.') }}</small>
                <button type="button" class="btn btn-primary" id="sd-proceed-btn" disabled>
                    <i class="ti ti-arrow-right me-1"></i>
                    {{ __('Proceed to Checkout') }}
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Checkout: let the "−" button remove a product when its quantity is already 1 (core only stops at 1). --}}
@once
<style>.ec-checkout-quantity-minus.ec-checkout-remove-at-min{color:#dc2626}</style>
<script>
(function () {
    'use strict';
    var trash = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2 -2l1 -12"/><path d="M9 7V4a1 1 0 0 1 1 -1h4a1 1 0 0 1 1 1v3"/></svg>';

    function atMin(wrap) {
        var input = wrap.querySelector('input');
        return input && parseInt(input.value || '1', 10) <= parseInt(input.getAttribute('min') || '1', 10);
    }

    function refreshIcons() {
        document.querySelectorAll('.ec-checkout-quantity').forEach(function (wrap) {
            var btn = wrap.querySelector('[data-bb-toggle="decrease-qty"]');
            if (!btn) return;
            if (!btn.dataset.minusIcon) btn.dataset.minusIcon = btn.innerHTML;
            var remove = atMin(wrap);
            if (remove !== btn.classList.contains('ec-checkout-remove-at-min')) {
                btn.classList.toggle('ec-checkout-remove-at-min', remove);
                btn.innerHTML = remove ? trash : btn.dataset.minusIcon;
            }
            btn.title = remove ? @json(__('Remove from cart')) : @json(__('Decrease quantity'));
            btn.setAttribute('aria-label', btn.title);
        });
    }

    // ---- AlphaStarEcom "Remove from cart" confirmation modal (replaces the native confirm()) ----
    var RM_T = {
        title: @json(__('Remove item?')),
        message: @json(__('Remove this product from your cart?')),
        keep: @json(__('No, keep it')),
        confirm: @json(__('Yes, remove')),
        removing: @json(__('Removing...')),
        error: @json(__('Could not remove the product. Please try again.'))
    };
    var rmModal = null, rmState = null;

    function rmEsc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function rmBuild() {
        if (rmModal) return rmModal;
        var css = document.createElement('style');
        css.textContent =
            '.kbz-rm{position:fixed;inset:0;z-index:100000;display:flex;align-items:center;justify-content:center;padding:16px;background:rgba(15,23,42,.55);opacity:0;visibility:hidden;transition:opacity .18s ease,visibility .18s ease}' +
            '.kbz-rm.is-open{opacity:1;visibility:visible}' +
            '.kbz-rm__card{position:relative;width:100%;max-width:400px;background:#fff;border-radius:16px;box-shadow:0 24px 60px rgba(15,23,42,.28);padding:28px 24px 22px;text-align:center;transform:translateY(12px) scale(.97);transition:transform .2s ease;font-family:inherit}' +
            '.kbz-rm.is-open .kbz-rm__card{transform:none}' +
            '.kbz-rm__x{position:absolute;top:10px;inset-inline-end:10px;width:32px;height:32px;border:0;border-radius:50%;background:transparent;color:#64748b;font-size:22px;line-height:1;cursor:pointer}' +
            '.kbz-rm__x:hover{background:#f1f5f9;color:#0f172a}' +
            '.kbz-rm__icon{width:60px;height:60px;margin:0 auto 14px;border-radius:50%;background:#fee2e2;color:#dc2626;display:flex;align-items:center;justify-content:center;box-shadow:0 0 0 8px #fef2f2}' +
            '.kbz-rm__icon svg{width:28px;height:28px}' +
            '.kbz-rm__title{margin:0 0 6px;font-size:20px;font-weight:700;color:#0f172a}' +
            '.kbz-rm__msg{margin:0 0 16px;font-size:14.5px;line-height:1.5;color:#475569}' +
            '.kbz-rm__item{display:flex;align-items:center;gap:12px;text-align:start;padding:10px;border:1px solid #e2e8f0;border-radius:12px;background:#f8fafc;margin-bottom:18px}' +
            '.kbz-rm__item img{width:48px;height:48px;object-fit:cover;border-radius:8px;background:#fff;border:1px solid #e2e8f0;flex:none}' +
            '.kbz-rm__name{font-size:13.5px;font-weight:600;color:#1e293b;line-height:1.35;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}' +
            '.kbz-rm__err{display:none;margin:-6px 0 14px;padding:8px 10px;border-radius:8px;background:#fef2f2;color:#b91c1c;font-size:13px}' +
            '.kbz-rm__err.is-show{display:block}' +
            '.kbz-rm__actions{display:flex;gap:10px}' +
            '.kbz-rm__btn{flex:1;min-height:44px;padding:10px 14px;border-radius:10px;font-size:15px;font-weight:600;cursor:pointer;border:1px solid transparent;display:inline-flex;align-items:center;justify-content:center;gap:8px;transition:background .15s,border-color .15s,box-shadow .15s}' +
            '.kbz-rm__btn:focus-visible{outline:0;box-shadow:0 0 0 3px rgba(29,95,138,.35)}' +
            '.kbz-rm__btn--keep{background:#fff;border-color:#cbd5e1;color:#1e293b}' +
            '.kbz-rm__btn--keep:hover{background:#f1f5f9}' +
            '.kbz-rm__btn--del{background:#dc2626;color:#fff}' +
            '.kbz-rm__btn--del:hover{background:#b91c1c}' +
            '.kbz-rm__btn[disabled]{opacity:.7;cursor:not-allowed}' +
            '.kbz-rm__spin{width:16px;height:16px;border:2px solid rgba(255,255,255,.45);border-top-color:#fff;border-radius:50%;animation:kbzrmspin .7s linear infinite}' +
            '@keyframes kbzrmspin{to{transform:rotate(360deg)}}' +
            '@media (max-width:420px){.kbz-rm__actions{flex-direction:column-reverse}.kbz-rm__card{padding:24px 18px 18px}}';
        document.head.appendChild(css);

        rmModal = document.createElement('div');
        rmModal.className = 'kbz-rm';
        rmModal.setAttribute('aria-hidden', 'true');
        rmModal.innerHTML =
            '<div class="kbz-rm__card" role="alertdialog" aria-modal="true" aria-labelledby="kbz-rm-title" aria-describedby="kbz-rm-msg">' +
                '<button type="button" class="kbz-rm__x" data-rm-close aria-label="' + rmEsc(RM_T.keep) + '">&times;</button>' +
                '<div class="kbz-rm__icon">' + trash + '</div>' +
                '<h3 class="kbz-rm__title" id="kbz-rm-title">' + rmEsc(RM_T.title) + '</h3>' +
                '<p class="kbz-rm__msg" id="kbz-rm-msg">' + rmEsc(RM_T.message) + '</p>' +
                '<div class="kbz-rm__item" data-rm-item></div>' +
                '<div class="kbz-rm__err" data-rm-err role="alert"></div>' +
                '<div class="kbz-rm__actions">' +
                    '<button type="button" class="kbz-rm__btn kbz-rm__btn--keep" data-rm-close>' + rmEsc(RM_T.keep) + '</button>' +
                    '<button type="button" class="kbz-rm__btn kbz-rm__btn--del" data-rm-ok>' + rmEsc(RM_T.confirm) + '</button>' +
                '</div>' +
            '</div>';
        document.body.appendChild(rmModal);

        rmModal.addEventListener('click', function (e) {
            if (e.target === rmModal || e.target.closest('[data-rm-close]')) rmClose();
            else if (e.target.closest('[data-rm-ok]')) rmConfirm();
        });
        document.addEventListener('keydown', function (e) {
            if (!rmModal.classList.contains('is-open')) return;
            if (e.key === 'Escape') { e.preventDefault(); rmClose(); }
            if (e.key === 'Tab') {
                var f = rmModal.querySelectorAll('button:not([disabled])');
                if (!f.length) return;
                var first = f[0], last = f[f.length - 1];
                if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
                else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
            }
        });
        return rmModal;
    }

    function rmOpen(btn, wrap) {
        rmBuild();
        var row = wrap.closest('.cart-item') || wrap.parentElement;
        var img = row && row.querySelector('img.item-thumb, img');
        var name = img ? (img.getAttribute('alt') || '') : '';
        var item = rmModal.querySelector('[data-rm-item]');
        if (name || img) {
            item.innerHTML = (img ? '<img src="' + rmEsc(img.currentSrc || img.src) + '" alt="">' : '') +
                '<div class="kbz-rm__name">' + rmEsc(name) + '</div>';
            item.style.display = '';
        } else {
            item.style.display = 'none';
        }
        rmModal.querySelector('[data-rm-err]').classList.remove('is-show');
        rmSetBusy(false);
        rmState = { btn: btn, wrap: wrap, lastFocus: document.activeElement };
        rmModal.setAttribute('aria-hidden', 'false');
        rmModal.classList.add('is-open');
        document.documentElement.style.overflow = 'hidden';
        setTimeout(function () { rmModal.querySelector('.kbz-rm__btn--keep').focus(); }, 30);
    }

    function rmClose() {
        if (!rmModal || (rmState && rmState.busy)) return;
        rmModal.classList.remove('is-open');
        rmModal.setAttribute('aria-hidden', 'true');
        document.documentElement.style.overflow = '';
        if (rmState && rmState.lastFocus && rmState.lastFocus.focus) rmState.lastFocus.focus();
        rmState = null;
    }

    function rmSetBusy(busy) {
        var ok = rmModal.querySelector('[data-rm-ok]');
        rmModal.querySelectorAll('button').forEach(function (b) { b.disabled = busy; });
        ok.innerHTML = busy ? '<span class="kbz-rm__spin" aria-hidden="true"></span>' + rmEsc(RM_T.removing) : rmEsc(RM_T.confirm);
        if (rmState) rmState.busy = busy;
    }

    function rmConfirm() {
        if (!rmState || rmState.busy) return;
        var btn = rmState.btn, wrap = rmState.wrap;
        var url = (wrap.dataset.url || '').replace(/\/cart\/update\/?$/, '/cart/remove/') + encodeURIComponent(wrap.dataset.rowId);
        rmSetBusy(true);
        btn.disabled = true;
        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (r) {
                if (!r.ok) throw new Error('HTTP ' + r.status);
                window.location.reload();
            })
            .catch(function () {
                btn.disabled = false;
                rmSetBusy(false);
                var err = rmModal.querySelector('[data-rm-err]');
                err.textContent = RM_T.error;
                err.classList.add('is-show');
            });
    }

    // Capture phase: runs before the core jQuery handler, which ignores clicks at quantity 1.
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-bb-toggle="decrease-qty"]');
        if (!btn) return;
        var wrap = btn.closest('.ec-checkout-quantity');
        if (!wrap || !atMin(wrap)) return;
        e.preventDefault();
        e.stopImmediatePropagation();
        if (btn.disabled) return;
        rmOpen(btn, wrap);
    }, true);

    document.addEventListener('change', function (e) {
        if (e.target.closest && e.target.closest('.ec-checkout-quantity')) setTimeout(refreshIcons, 0);
    });
    document.addEventListener('click', function (e) {
        if (e.target.closest && e.target.closest('.ec-checkout-quantity')) setTimeout(refreshIcons, 0);
    });
    var timer;
    new MutationObserver(function () { clearTimeout(timer); timer = setTimeout(refreshIcons, 50); })
        .observe(document.body || document.documentElement, { childList: true, subtree: true });
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', refreshIcons); else refreshIcons();
})();
</script>
@endonce