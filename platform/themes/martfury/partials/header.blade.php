{!! Theme::partial('header-meta') !!}
    <body {!! Theme::bodyAttributes() !!} @if (Theme::get('pageId')) id="{{ Theme::get('pageId') }}" @endif>
        {!! apply_filters(THEME_FRONT_BODY, null) !!}
        <div id="alert-container"></div>

        @if (theme_option('preloader_enabled', 'no') == 'yes')
            <div id="loader-wrapper">
                <div class="preloader-loading"></div>
                <div class="loader-section section-left"></div>
                <div class="loader-section section-right"></div>
            </div>
        @endif

        {!! Theme::get('topHeader') !!}

        <header class="header header--1" data-sticky="{{ Theme::get('stickyHeader', theme_option('sticky_header_enabled', 'yes') == 'yes' ? 'true' : 'false') }}"><meta charset="utf-8">
            <div class="header__top">
                <div class="ps-container align-items-center">
                    @if (is_plugin_active('ecommerce'))
                        <div class="header__left">
                            <div class="menu--product-categories">
                                <div class="menu__toggle"><i class="icon-menu"></i><span> {{ __('Categories') }}</span></div>
                                <div class="menu__content" style="display: none">
                                    <ul class="menu--dropdown">
                                        @php
                                            $categoriesDropdown = Theme::partial('product-categories-dropdown', ['categories' => ProductCategoryHelper::getProductCategoriesWithUrl()]);
                                        @endphp
                                        {!! $categoriesDropdown ?? null !!}
                                    </ul>
                                </div>
                            </div>
                            <a class="ps-logo" href="{{ BaseHelper::getHomepageUrl() }}">
                                {!! Theme::getLogoImage(['style' => 'max-height: 40px']) !!}
                            </a>
                        </div>
                        <div class="header__center">
                            <form class="ps-form--quick-search" action="{{ route('public.products') }}" data-ajax-url="{{ route('public.ajax.search-products') }}" method="get">
                                <div class="form-group--icon">
                                    <div class="product-cat-label">{{ __('All') }}</div>
                                    <select class="form-control product-category-select" name="categories[]" aria-label="{{ __('Product categories') }}">
                                        <option value="0">{{ __('All') }}</option>
                                        {!! ProductCategoryHelper::renderProductCategoriesSelect() !!}
                                    </select>
                                </div>
                                <input class="form-control input-search-product" name="q" type="text" placeholder="{{ __("I'm shopping for...") }}" autocomplete="off">
                                <div class="spinner-icon">
                                    <i class="fa fa-spin fa-spinner"></i>
                                </div>
                                <button type="submit">{{ __('Search') }}</button>
                                <div class="ps-panel--search-result"></div>
                            </form>
                        </div>
                        <div class="header__right">
                            <div class="header__actions">
                                {!! apply_filters('before_theme_header_actions', null) !!}
                                @if (EcommerceHelper::isCompareEnabled())
                                    <a class="header__extra btn-compare" href="{{ route('public.compare') }}" title="{{ __('Compare products') }}"><i class="icon-chart-bars"></i><span><i>{{ Cart::instance('compare')->count() }}</i></span></a>
                                @endif
                                @if (EcommerceHelper::isWishlistEnabled())
                                    <a class="header__extra btn-wishlist" href="{{ route('public.wishlist') }}" title="{{ __('Wishlist') }}"><i class="icon-heart"></i><span><i>{{ !auth('customer')->check() ? Cart::instance('wishlist')->count() : auth('customer')->user()->wishlist()->count() }}</i></span></a>
                                @endif
                                @if (EcommerceHelper::isCartEnabled())
                                    <div class="ps-cart--mini">
                                        <a class="header__extra btn-shopping-cart" href="{{ route('public.cart') }}" title="{{ __('Shopping cart') }}"><i class="icon-bag2"></i><span><i>{{ Cart::instance('cart')->count() }}</i></span></a>
                                        <div class="ps-cart--mobile">
                                            {!! Theme::partial('cart') !!}
                                        </div>
                                    </div>
                                @endif
                                {!! apply_filters('after_theme_header_actions', null) !!}
                                {!! Theme::partial('kbz-account') !!}
                            </div>
                        </div>
                    @endif
                </div>
            </div>
            <nav class="navigation">
                <div class="ps-container">
                    <div class="navigation__left">
                        <div class="menu--product-categories">
                            <div class="menu__toggle"><i class="icon-menu"></i><span> {{ __('Categories') }}</span></div>
                            <div class="menu__content" style="display: none">
                                <ul class="menu--dropdown">
                                    {!! $categoriesDropdown ?? null !!}
                                </ul>
                            </div>
                        </div>
                    </div>
                    <div class="navigation__right">
                        {!! Menu::renderMenuLocation('main-menu', [
                            'view'    => 'menu',
                            'options' => ['class' => 'menu'],
                        ]) !!}
                        @if (is_plugin_active('ecommerce'))
                            <ul class="navigation__extra">
                                @if (is_plugin_active('marketplace') && theme_option('show_sell_on_marketplace_link', 'yes') == 'yes')
                                    <li class="sell-on-marketplace-link"><a href="{{ !auth('customer')->check() ? route('customer.register') : (auth('customer')->user()->is_vendor ? route('marketplace.vendor.dashboard') : route('marketplace.vendor.become-vendor')) }}">{{ theme_option('sell_on_site_text') ?: __('Sell On Martfury') }}</a></li>
                                @endif
                                <!--@if (EcommerceHelper::isOrderTrackingEnabled())-->
                                <!--    <li><a href="{{ route('public.orders.tracking') }}">{{ __('Track your order') }}</a></li>-->
                                <!--@endif-->
                                @php
                                    $currencies = get_all_currencies();
                                    $currentCurrency = get_application_currency();
                                @endphp
                                @if (count($currencies) > 1)
                                    <li>
                                        <div class="ps-dropdown as-switcher">
                                            <a href="{{ route('public.change-currency', $currentCurrency->title) }}" aria-haspopup="true" aria-label="{{ __('Currency') }}: {{ $currentCurrency->title }}">
                                                <span class="as-switcher__sym" aria-hidden="true">{{ $currentCurrency->symbol }}</span>
                                                <span>{{ $currentCurrency->title }}</span>
                                            </a>
                                            <ul class="ps-dropdown-menu as-switch">
                                                @foreach ($currencies as $currency)
                                                    @php $isCurrent = $currency->id === $currentCurrency->id; @endphp
                                                    <li @class(['is-active' => $isCurrent])>
                                                        <a href="{{ route('public.change-currency', $currency->title) }}" @if ($isCurrent) aria-current="true" @endif>
                                                            <span class="as-switch__sym" aria-hidden="true">{{ $currency->symbol }}</span>
                                                            <span class="as-switch__label">{{ $currency->title }}</span>
                                                            <svg class="as-switch__check" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
                                                        </a>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    </li>
                                @endif
                                @if (is_plugin_active('language'))
                                    {!! Theme::partial('language-switcher') !!}
                                @endif
                            </ul>
                        @endif
                    </div>
                </div>
            </nav>
        </header>
        @if (Theme::get('headerMobile'))
            {!! Theme::get('headerMobile') !!}
        @else
            {!! Theme::partial('header-mobile') !!}
        @endif
        @if (is_plugin_active('ecommerce'))
            <div class="ps-panel--sidebar" id="cart-mobile" style="display: none">
                <div class="ps-panel__header">
                    <h3>{{ __('Shopping Cart') }}</h3>
                    <button type="button" class="as-panel-close" data-as-panel-close aria-label="{{ __('Close') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
                </div>
                <div class="navigation__content">
                    <div class="ps-cart--mobile">
                        {!! Theme::partial('cart') !!}
                    </div>
                </div>
            </div>
            <div class="ps-panel--sidebar" id="navigation-mobile" style="display: none">
                <div class="ps-panel__header">
                    <h3>{{ __('Categories') }}</h3>
                    <button type="button" class="as-panel-close" data-as-panel-close aria-label="{{ __('Close') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
                </div>
                <div class="ps-panel__content">
                    <ul class="menu--mobile">
                        {!! $categoriesDropdown ?? null !!}
                    </ul>
                </div>
            </div>
        @endif

        @if (Theme::get('showBottomBarMenu', true))
            <div class="navigation--list" @if(theme_option('bottom_bar_menu_show_text', 'yes') != 'yes')data-hide-text="true"@endif style="--bottom-bar-menu-text-font-size: {{ theme_option('bottom_bar_menu_text_font_size', 14) }}px;">
                <div class="navigation__content">
                    <a class="navigation__item ps-toggle--sidebar" href="#menu-mobile"><i class="icon-menu"></i><span> {{ __('Menu') }}</span></a>
                    <a class="navigation__item ps-toggle--sidebar" href="#navigation-mobile"><i class="icon-list4"></i><span> {{ __('Categories') }}</span></a>
                    <a class="navigation__item ps-toggle--sidebar" href="#search-sidebar"><i class="icon-magnifier"></i><span> {{ __('Search') }}</span></a>
                    <a class="navigation__item ps-toggle--sidebar" href="#cart-mobile"><i class="icon-bag2"></i><span> {{ __('Cart') }}</span></a></div>
            </div>
        @endif

        @if (is_plugin_active('ecommerce'))
            <div class="ps-panel--sidebar" id="search-sidebar" style="display: none">
                <div class="ps-panel__header">
                    <form class="ps-form--search-mobile" action="{{ route('public.products') }}" data-ajax-url="{{ route('public.ajax.search-products') }}" method="get">
                        <div class="form-group--nest position-relative">
                            <input class="form-control input-search-product" name="q" value="{{ BaseHelper::stringify(request()->query('q')) }}" type="text" autocomplete="off" placeholder="{{ __('Search something...') }}">
                            <div class="spinner-icon">
                                <i class="fa fa-spin fa-spinner"></i>
                            </div>
                            <button type="submit" title="{{ __('Search') }}"><i class="icon-magnifier"></i></button>
                            <div class="ps-panel--search-result"></div>
                        </div>
                    </form>
                </div>
                <div class="navigation__content"></div>
            </div>
        @endif
        <div class="ps-panel--sidebar" id="menu-mobile" style="display: none">
            <div class="ps-panel__header">
                <h3>{{ __('Menu') }}</h3>
                <button type="button" class="as-panel-close" data-as-panel-close aria-label="{{ __('Close') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
            </div>
            <div class="ps-panel__content as-mmenu">
                <p class="as-mmenu__title">{{ __('Shop') }}</p>
                {!! Menu::renderMenuLocation('main-menu', [
                    'view'    => 'menu',
                    'options' => ['class' => 'menu--mobile as-mmenu__main'],
                ]) !!}

                @if (is_plugin_active('ecommerce'))
                    <p class="as-mmenu__title">{{ __('My shopping') }}</p>
                    <ul class="menu--mobile menu--mobile-extra as-mmenu__tools">
                        @if (EcommerceHelper::isOrderTrackingEnabled())
                            <li><a href="{{ route('public.orders.tracking') }}"><span class="as-mmenu__ico"><i class="icon-check-square"></i></span><span>{{ __('Track your order') }}</span></a></li>
                        @endif
                        @if (EcommerceHelper::isCompareEnabled())
                            <li><a href="{{ route('public.compare') }}"><span class="as-mmenu__ico"><i class="icon-chart-bars"></i></span><span>{{ __('Compare') }}</span></a></li>
                        @endif
                        @if (EcommerceHelper::isWishlistEnabled())
                            <li><a href="{{ route('public.wishlist') }}"><span class="as-mmenu__ico"><i class="icon-heart"></i></span><span>{{ __('Wishlist') }}</span></a></li>
                        @endif
                    </ul>
                @endif

                @php
                    $mmCurrencies = is_plugin_active('ecommerce') ? get_all_currencies() : collect();
                    $mmLocales = is_plugin_active('language') ? Language::getSupportedLocales() : [];
                @endphp
                @if (count($mmCurrencies) > 1 || ($mmLocales && count($mmLocales) > 1))
                    <p class="as-mmenu__title">{{ __('Preferences') }}</p>
                    <div class="as-mmenu__prefs">
                        @if (count($mmCurrencies) > 1)
                            <div class="as-pref">
                                <span class="as-pref__label">{{ __('Currency') }}</span>
                                <div class="as-seg" role="group" aria-label="{{ __('Currency') }}">
                                    @foreach ($mmCurrencies as $currency)
                                        @php $isCurrent = $currency->id === get_application_currency_id(); @endphp
                                        <a href="{{ route('public.change-currency', $currency->title) }}" @class(['as-seg__opt', 'is-active' => $isCurrent]) @if ($isCurrent) aria-current="true" @endif>
                                            <span class="as-seg__sym" aria-hidden="true">{{ $currency->symbol }}</span>{{ $currency->title }}
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @if ($mmLocales && count($mmLocales) > 1)
                            <details class="as-pref as-pref--lang">
                                <summary>
                                    <span class="as-pref__label">{{ __('Language') }}</span>
                                    <span class="as-pref__value">
                                        {!! theme_language_flag(Language::getCurrentLocaleFlag(), Language::getCurrentLocaleName()) !!}
                                        <span>{{ Language::getCurrentLocaleName() }}</span>
                                    </span>
                                    <svg class="as-pref__chev" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                                </summary>
                                <ul class="as-langs">
                                    @foreach ($mmLocales as $localeCode => $properties)
                                        @php $isCurrent = $localeCode == Language::getCurrentLocale(); @endphp
                                        <li>
                                            <a href="{{ Language::getSwitcherUrl($localeCode, $properties['lang_code']) }}" @class(['is-active' => $isCurrent]) @if ($isCurrent) aria-current="true" @endif>
                                                {!! theme_language_flag($properties['lang_flag'], $properties['lang_name']) !!}
                                                <span>{{ $properties['lang_name'] }}</span>
                                                <svg class="as-langs__check" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </details>
                        @endif
                    </div>
                @endif
            </div>
        </div>
        <script>
            (function () {
                // Close any open side panel (menu, categories, cart): × button, overlay tap or Escape.
                if (window.asPanelCloseBound) return;
                window.asPanelCloseBound = true;
                function closePanels() {
                    document.querySelectorAll('.ps-panel--sidebar.active').forEach(function (p) { p.classList.remove('active'); });
                    document.querySelectorAll('.ps-toggle--sidebar.active').forEach(function (a) { a.classList.remove('active'); });
                    var overlay = document.querySelector('.ps-site-overlay');
                    if (overlay) overlay.classList.remove('active');
                }
                document.addEventListener('click', function (e) {
                    if (e.target.closest('[data-as-panel-close]') || (e.target.closest('.ps-site-overlay') && document.querySelector('.ps-panel--sidebar.active'))) {
                        e.preventDefault();
                        closePanels();
                    }
                });
                document.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape' && document.querySelector('.ps-panel--sidebar.active')) closePanels();
                });
            })();
        </script>