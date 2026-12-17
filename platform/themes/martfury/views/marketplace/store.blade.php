<style>
    .ps-block--store-banner {
    position: relative !important;
    overflow: hidden !important;
    padding: 35px !important;
    border: 1px solid rgba(255, 255, 255, 0.15) !important;
    border-radius: 22px !important;
    background: linear-gradient(
        135deg,
        var(--as-chrome) 0%,
        var(--as-chrome-2) 55%,
        var(--as-chrome-2) 100%
    ) !important;
    color: #ffffff !important;
    box-shadow: 0 15px 40px rgba(14, 14, 14, 0.25) !important;
    transition: all 0.35s ease !important;
}

/* Decorative background glow */
.ps-block--store-banner::before {
    content: "" !important;
    position: absolute !important;
    top: -90px !important;
    right: -70px !important;
    width: 260px !important;
    height: 260px !important;
    border-radius: 50% !important;
    background: rgba(255, 255, 255, 0.08) !important;
    pointer-events: none !important;
}

.ps-block--store-banner::after {
    content: "" !important;
    position: absolute !important;
    right: 60px !important;
    bottom: -100px !important;
    width: 220px !important;
    height: 220px !important;
    border: 1px solid rgba(255, 255, 255, 0.12) !important;
    border-radius: 50% !important;
    pointer-events: none !important;
}

.ps-block--store-banner:hover {
    transform: translateY(-5px) !important;
    box-shadow: 0 22px 50px rgba(14, 14, 14, 0.35) !important;
}

/* User profile layout */
.ps-block--store-banner .ps-block__user {
    position: relative !important;
    z-index: 2 !important;
    display: flex !important;
    align-items: center !important;
    gap: 25px !important;
    padding:0 !important;
}

/* Profile avatar */
.ps-block--store-banner .ps-block__user-avatar {
    flex-shrink: 0 !important;
    position: relative !important;
}

.ps-block--store-banner .ps-block__user-avatar img {
    display: block !important;
    width: 115px !important;
    height: 115px !important;
    object-fit: cover !important;
    border: 4px solid rgba(255, 255, 255, 0.9) !important;
    border-radius: 50% !important;
    background: #ffffff !important;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.25) !important;
    transition: transform 0.35s ease !important;
}

.ps-block--store-banner:hover
.ps-block__user-avatar img {
    transform: scale(1.06) !important;
}

/* Store details */
.ps-block--store-banner .ps-block__user-content {
    position: relative !important;
    z-index: 2 !important;
    min-width: 0 !important;
}

.ps-block--store-banner .ps-block__user-content h3 {
    margin: 0 0 15px !important;
    color: #ffffff !important;
    font-size: 28px !important;
    font-weight: 800 !important;
    line-height: 1.3 !important;
    letter-spacing: 0.4px !important;
    text-transform: capitalize !important;
}

/* Contact details */
.ps-block--store-banner .ps-block__user-content p {
    display: flex !important;
    align-items: center !important;
    gap: 10px !important;
    margin: 10px 0 !important;
    color: rgba(255, 255, 255, 0.88) !important;
    font-size: 14px !important;
    line-height: 1.7 !important;
    overflow-wrap: anywhere !important;
}

.ps-block--store-banner .ps-block__user-content p i {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    width: 32px !important;
    height: 32px !important;
    flex-shrink: 0 !important;
    border: 1px solid rgba(255, 255, 255, 0.2) !important;
    border-radius: 10px !important;
    background: rgba(255, 255, 255, 0.12) !important;
    color: #ffffff !important;
    font-size: 14px !important;
}

/* Contact links */
.ps-block--store-banner .ps-block__user-content a {
    color: #ffffff !important;
    text-decoration: none !important;
    transition: color 0.25s ease, opacity 0.25s ease !important;
}

.ps-block--store-banner .ps-block__user-content a:hover {
    color: var(--as-gold) !important;
    opacity: 0.9 !important;
}

/* Rating */
.ps-block--store-banner .rating_wrap {
    margin-top: 15px !important;
}

.ps-block--store-banner .rating {
    display: inline-block !important;
}

.ps-block--store-banner .rating_num {
    margin-left: 8px !important;
    color: #ffffff !important;
    font-size: 13px !important;
}
@media screen and (max-width:991px){
    .ps-block--store-banner{
        padding:15px !important;
        
    }
    .ps-block--store-banner .ps-block__user{
        flex-direction:column !important;
        justify-content:flex-start !important;
        align-items:flex-start !important;
    }
    .ps-block--store-banner .ps-block__user .ps-block__user-avatar{
        margin-bottom:0 !important;
    }
}


.btns-sec {
    padding: 25px !important;
    border-radius: 18px !important;
    background: #f5f7fb !important;
    border: 1px solid #e4eaf3 !important;
}

/* Section heading */
.btns-sec h4 {
    color: var(--as-heading) !important;
    font-size: 21px !important;
    font-weight: 800 !important;
    position: relative !important;
    padding-left: 14px !important;
}

.btns-sec h4::before {
    content: "" !important;
    position: absolute !important;
    left: 0 !important;
    top: 3px !important;
    bottom: 3px !important;
    width: 4px !important;
    border-radius: 5px !important;
    background: var(--as-chrome) !important;
}

/* Base button styling */
.btns-sec .ps-btn {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    padding: 12px 20px !important;
    margin: 0 8px 8px 0 !important;
    border: 1px solid transparent !important;
    border-radius: 12px !important;
    color: #ffffff !important;
    font-size: 13px !important;
    font-weight: 700 !important;
    line-height: 1.6 !important;
    text-align: center !important;
    text-decoration: none !important;
    white-space: normal !important;
    box-shadow: 0 5px 14px rgba(14, 14, 14, 0.14) !important;
    transition: all 0.3s ease !important;
    position: relative !important;
    overflow: hidden !important;
}

/* Button 1 - Navy Blue */
.btns-sec .ps-btn:nth-child(1) {
    background: linear-gradient(
        135deg, var(--as-chrome), var(--as-chrome-2)
    ) !important;
    border-color: var(--as-gold) !important;
}

/* Button 2 - Purple */
.btns-sec .ps-btn:nth-child(2) {
    background: linear-gradient(
        135deg, #6d28d9, #9333ea
    ) !important;
    border-color: #7c3aed !important;
}

/* Button 3 - Emerald Green */
.btns-sec .ps-btn:nth-child(3) {
    background: linear-gradient(
        135deg, #047857, #10b981
    ) !important;
    border-color: #059669 !important;
}

/* Button 4 - Coral */
.btns-sec .ps-btn:nth-child(4) {
    background: linear-gradient(
        135deg, #c2410c, #f97316
    ) !important;
    border-color: #ea580c !important;
}

/* Button 5 - Rose Pink */
.btns-sec .ps-btn:nth-child(5) {
    background: linear-gradient(
        135deg, var(--as-gold), var(--as-gold)
    ) !important;
    border-color: var(--as-gold) !important;
}

/* Hover animation */
.btns-sec .ps-btn:hover {
    color: #ffffff !important;
    transform: translateY(-4px) !important;
    filter: brightness(1.12) !important;
    box-shadow: 0 10px 22px rgba(14, 14, 14, 0.22) !important;
    text-decoration: none !important;
}

/* Click effect */
.btns-sec .ps-btn:active {
    transform: translateY(-1px) scale(0.98) !important;
}

/* Keyboard accessibility */
.btns-sec .ps-btn:focus-visible {
    outline: 3px solid var(--as-gold) !important;
    outline-offset: 3px !important;
}
.ps-product{
    border:1px solid #ccc !important;
}
</style>


<div class="ps-page--single ps-page--vendor">
    <section class="ps-store-list">
        <div class="container">
            @php $coverImage = $store->getMetaData('cover_image', true); @endphp
            <aside class="ps-block--store-banner" @if ($coverImage) style="background-image: url({{ RvMedia::getImageUrl($coverImage) }}); background-repeat: no-repeat;
                background-size: cover;
                background-position: center;background-color: #2f2f2f;" @else style="background-color: #2f2f2f;" @endif>
                <div class="ps-block__user" @if ($coverImage) style="background: rgba(0, 0, 0, 0.3)" @endif>
                    <div class="ps-block__user-avatar">
                        <img src="{{ $store->logo_url }}" alt="{{ $store->name }}">
                        @if (EcommerceHelper::isReviewEnabled())
                            <div class="rating_wrap">
                                <div class="rating">
                                    <div class="product_rate" style="width: {{ $store->reviews()->avg('star') * 20 }}%"></div>
                                </div>
                                <span class="rating_num">({{ $store->reviews()->count() }})</span>
                            </div>
                        @endif
                    </div>
                    <div class="ps-block__user-content">
                        <h3 class="text-white">{{ $store->name }} {!! $store->badge !!}</h3>
                        @if (! MarketplaceHelper::hideStoreAddress() && $store->full_address)
                            <p><i class="icon-map-marker" @if ($coverImage) style="color: #fff" @endif></i>&nbsp;{{ $store->full_address }}</p>
                        @endif
                        @if (!MarketplaceHelper::hideStorePhoneNumber() && $store->phone)
                            <p><i class="icon-telephone" @if ($coverImage) style="color: #fff" @endif></i>&nbsp;{{ $store->phone }}</p>
                        @endif
                        @if (!MarketplaceHelper::hideStoreEmail() && $store->email)
                            <p><i class="icon-envelope" @if ($coverImage) style="color: #fff" @endif></i>&nbsp;<a href="mailto:{{ $store->email }}">{{ $store->email }}</a></p>
                        @endif
                        @if (!MarketplaceHelper::hideStoreSocialLinks() && ($socials = $store->getMetaData('social_links', true)))
                            <ul class="ps-block__user-social mt-3">
                                @foreach (MarketplaceHelper::getAllowedSocialLinks() as $key => $social)
                                    @continue(! Arr::get($socials, $key))
                                    <li>
                                        <a href="{{ Arr::get($social, 'url') . Arr::get($socials, $key) }}" target="_blank" title="{{ Arr::get($social, 'title') }}">
                                            <x-core::icon :name="'ti ti-brand-' . Arr::get($social, 'icon')" />
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>

                @php
                    $description = BaseHelper::clean($store->description);
                    $content = BaseHelper::clean($store->content);
                @endphp

                @if ($description || $content)
                    <div class="py-4 mb-4 bg-light">
                        <div class="px-4">
                            @if ($content)
                                <div
                                    id="store-content"
                                    class="d-none"
                                >
                                    {!! $content !!}
                                </div>
                            @endif

                            <div id="store-short-description">
                                {!! $description ?: Str::limit($content, 250) !!}
                            </div>

                            <a
                                class="text-link toggle-show-more ms-1"
                                href="#"
                            >{{ __('show more') }}</a>
                            <a
                                class="text-link toggle-show-less ms-1 d-none"
                                href="#"
                            >{{ __('show less') }}</a>
                        </div>
                    </div>
                @endif
            </aside>

            @php
                $linkedCoops = $store->coops()->where('status', \Botble\Coops\Enums\CoopStatusEnum::ACTIVE)->orderBy('name')->get();
            @endphp

            @if ($linkedCoops->isNotEmpty())
                <div class="mb-4 btns-sec">
                    <h4 class="mb-3">{{ trans('plugins/coops::coops.public.linked_coops') }}</h4>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach ($linkedCoops as $coop)
                            <a href="{{ route('coops.public.index', ['coop' => $coop->getKey()]) }}" class="ps-btn ps-btn--sm">
                                {{ $coop->name }}
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="ps-section__wrapper">
                @if ($canContactStore = (MarketplaceHelper::isEnabledMessagingSystem() && (! auth('customer')->check() || $store->id != auth('customer')->user()->store->id)))
                    <div class="ps-layout--shop">
                        <div class="ps-layout__left">
                            <div class="store-contact-form mb-4 bg-light p-4">
                                <h3 class="fs-4">{{ __('Email :store', ['store' => $store->name]) }}</h3>
                                <p>{{ __('All messages are recorded and spam is not tolerated. Your email address will be shown to the recipient.') }}</p>
                                {!!
                                    $contactForm
                                    ->setFormOption('class', 'ps-form--contact-us contact-form bb-contact-store-form')
                                    ->setFormInputClass('form-control')
                                    ->setFormLabelClass('d-none visually-hidden')
                                    ->modify(
                                        'submit',
                                        'submit',
                                        Botble\Base\Forms\FieldOptions\ButtonFieldOption::make()
                                            ->addAttribute('data-bb-loading', 'button-loading')
                                            ->cssClass('ps-btn')
                                            ->label(__('Send message'))
                                            ->wrapperAttributes(['class' => 'mb-3 submit'])
                                            ->toArray(),
                                        true
                                    )
                                    ->renderForm()
                                !!}
                        </div>

                        @include(MarketplaceHelper::viewPath('includes.contact-form-script'))
                </div>
                <div class="ps-layout__right">
                    @endif
                    <div class="ps-shopping ps-tab-root">
                            <div class="ps-section__search">
                                <div class="mb-3">
                                    <form
                                        class="products-filter-form-vendor"
                                        action="{{ URL::current() }}"
                                        method="GET"
                                    >
                                        <div class="mb-5">
                                            <button><i class="icon-magnifier"></i></button>
                                            <input class="form-control" name="q" value="{{ BaseHelper::stringify(request()->query('q')) }}" type="text" placeholder="{{ __('Search in this store...') }}">
                                        </div>
                                    </form>
                                </div>
                            </div>
                            <div class="ps-shopping__header">
                                <p><strong> {{ $products->total() }}</strong> {{ __('Products found') }}</p>
                                <div class="ps-shopping__actions">
                                    <div class="ps-shopping__view">
                                        <p>{{ __('View') }}</p>
                                        <ul class="ps-tab-list">
                                            <li class="active"><a href="#tab-1"><i class="icon-grid"></i></a></li>
                                            <li><a href="#tab-2"><i class="icon-list4"></i></a></li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        <div class="ps-tabs">
                            <div class="ps-tab active" id="tab-1">
                                <div class="ps-shopping-product">
                                    <div class="row">
                                        @if ($products->isNotEmpty())
                                            @foreach($products as $product)
                                                <div class="col-xl-3 col-lg-4 col-md-4 col-sm-6 col-6 ">
                                                    <div class="ps-product">
                                                        {!! Theme::partial('product-item', ['product' => $product, 'lazy' => false]) !!}
                                                    </div>
                                                </div>
                                            @endforeach
                                        @endif
                                    </div>
                                </div>
                                <div class="ps-pagination">
                                    {!! $products->withQueryString()->links() !!}
                                </div>
                            </div>
                            <div class="ps-tab" id="tab-2">
                                <div class="ps-shopping-product">
                                    @if ($products->isNotEmpty())
                                        @foreach($products as $product)
                                            <div class="ps-product ps-product--wide">
                                                {!! Theme::partial('product-item-grid', ['product' => $product, 'lazy' => false]) !!}
                                            </div>
                                        @endforeach
                                    @endif
                                </div>
                                <div class="ps-pagination">
                                    {!! $products->withQueryString()->links() !!}
                                </div>
                            </div>
                        </div>
                    </div>
                    </div>
                        @if ($canContactStore)
                </div>
                    @endif
            </div>
        </div>
    </section>
</div>
