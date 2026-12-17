@php
    $asRoute = fn (string $name, string $fallback) => \Illuminate\Support\Facades\Route::has($name) ? route($name) : url($fallback);
    $asShop = $asRoute('public.products', 'products');
    $asVendor = $asRoute('marketplace.vendor.become-vendor', 'customer/become-vendor');
    $asContact = url('contact');
    $asIcon = [
        'store' => '<path d="M4 10v10h16V10"/><path d="M3 10l2-6h14l2 6"/><path d="M3 10a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"/><path d="M10 20v-5h4v5"/>',
        'shield' => '<path d="M12 3l8 3v6c0 4.5-3.4 8.3-8 9-4.6-.7-8-4.5-8-9V6z"/><path d="M8.5 12l2.5 2.5 4.5-5"/>',
        'truck' => '<path d="M3 7h11v9H3z"/><path d="M14 10h4l3 3v3h-7z"/><circle cx="7" cy="18" r="1.8"/><circle cx="17" cy="18" r="1.8"/>',
        'chart' => '<path d="M4 20V10"/><path d="M10 20V4"/><path d="M16 20v-7"/><path d="M22 20H2"/>',
        'users' => '<circle cx="9" cy="8" r="3.2"/><path d="M3 20a6 6 0 0 1 12 0"/><path d="M16 4.5a3 3 0 0 1 0 6"/><path d="M18 14a5 5 0 0 1 3 6"/>',
        'phone' => '<rect x="7" y="2.5" width="10" height="19" rx="2.2"/><path d="M11 18.5h2"/>',
        'headset' => '<path d="M4 13a8 8 0 0 1 16 0"/><rect x="3" y="13" width="4" height="6" rx="1.5"/><rect x="17" y="13" width="4" height="6" rx="1.5"/><path d="M19 19a4 4 0 0 1-4 3h-2"/>',
        'check' => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
    ];
    $svg = fn (string $name) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">'.$asIcon[$name].'</svg>';

    $services = [
        ['store', __('Multi-vendor marketplace'), __('Shop products from many verified stores in one place, with one cart and one checkout.')],
        ['shield', __('Secure payments'), __('Pay with KHQR, ACLEDA or cash on delivery. Online payments are handled by our banking partners.')],
        ['truck', __('Reliable delivery'), __('Clear delivery options and live order tracking from checkout to your door.')],
        ['chart', __('Seller tools'), __('A vendor dashboard for products, orders, payouts and reports, ready from day one.')],
        ['users', __('Cooperatives programme'), __('Associations and cooperatives can register and manage their members\' storefronts together.')],
        ['phone', __('Shop on any device'), __('A fast, mobile-first store you can install on your phone like an app.')],
    ];
@endphp

<section class="as-page as-about">
    <div class="as-hero as-hero--about">
        <div class="ps-container">
            <span class="as-eyebrow">{{ __('About AlphaStarEcom') }}</span>
            <h1 class="as-hero__title">{{ __('A trusted marketplace for modern commerce') }}</h1>
            <p class="as-hero__lead">{{ __('AlphaStarEcom brings shoppers and quality sellers together on one secure platform: easy to browse, safe to pay, simple to sell.') }}</p>
            <div class="as-hero__actions">
                <a class="as-btn as-btn--gold" href="{{ $asShop }}">{{ __('Start shopping') }}</a>
                <a class="as-btn as-btn--ghost" href="{{ $asVendor }}">{{ __('Become a vendor') }}</a>
            </div>
        </div>
    </div>

    <div class="ps-container">
        <div class="as-intro">
            <div class="as-intro__text">
                <span class="as-eyebrow as-eyebrow--dark">{{ __('Who we are') }}</span>
                <h2 class="as-section__title">{{ __('Commerce made simple, for buyers and businesses') }}</h2>
                <p>{{ __('AlphaStarEcom is an online multi-vendor marketplace. We give independent stores, brands and cooperatives a professional place to sell, and give shoppers a single, reliable place to discover and buy.') }}</p>
                <p>{{ __('Every part of the experience is built around trust: verified sellers, secure local payment methods, transparent order tracking and a support team that answers.') }}</p>
            </div>
            <ul class="as-intro__list">
                @foreach ([__('Verified sellers and genuine products'), __('Secure checkout with trusted local payment methods'), __('Order tracking and easy return requests'), __('Dedicated support for shoppers and sellers')] as $point)
                    <li><span class="as-tick" aria-hidden="true">{!! $svg('check') !!}</span>{{ $point }}</li>
                @endforeach
            </ul>
        </div>

        <div class="as-section">
            <div class="as-section__head">
                <span class="as-eyebrow as-eyebrow--dark">{{ __('What we offer') }}</span>
                <h2 class="as-section__title">{{ __('Our services') }}</h2>
            </div>
            <div class="as-services">
                @foreach ($services as [$icon, $title, $text])
                    <div class="as-service">
                        <span class="as-card__ico" aria-hidden="true">{!! $svg($icon) !!}</span>
                        <h3 class="as-card__title">{{ $title }}</h3>
                        <p class="as-card__text">{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="as-section">
            <div class="as-section__head">
                <span class="as-eyebrow as-eyebrow--dark">{{ __('How it works') }}</span>
                <h2 class="as-section__title">{{ __('Simple for everyone') }}</h2>
            </div>
            <div class="as-paths">
                <div class="as-panel">
                    <h3 class="as-panel__title">{{ __('For shoppers') }}</h3>
                    <ol class="as-steps">
                        <li><strong>{{ __('Discover') }}</strong><span>{{ __('Browse categories or search across every store.') }}</span></li>
                        <li><strong>{{ __('Order securely') }}</strong><span>{{ __('Check out once, even when buying from several stores.') }}</span></li>
                        <li><strong>{{ __('Track and receive') }}</strong><span>{{ __('Follow your order until it arrives, and request a return if needed.') }}</span></li>
                    </ol>
                    <a class="as-link" href="{{ $asShop }}">{{ __('Browse products') }} <span aria-hidden="true">→</span></a>
                </div>
                <div class="as-panel">
                    <h3 class="as-panel__title">{{ __('For sellers') }}</h3>
                    <ol class="as-steps">
                        <li><strong>{{ __('Open your store') }}</strong><span>{{ __('Register as a vendor and set up your shop page.') }}</span></li>
                        <li><strong>{{ __('List your products') }}</strong><span>{{ __('Add products, prices and stock from your dashboard.') }}</span></li>
                        <li><strong>{{ __('Sell and get paid') }}</strong><span>{{ __('Manage orders and follow your earnings and payouts.') }}</span></li>
                    </ol>
                    <a class="as-link" href="{{ $asVendor }}">{{ __('Start selling') }} <span aria-hidden="true">→</span></a>
                </div>
            </div>
        </div>

        <div class="as-section">
            <div class="as-values">
                @foreach ([
                    [__('Trust'), __('Verified sellers, secure payments and honest product information.')],
                    [__('Quality'), __('A curated marketplace with clear standards for every store.')],
                    [__('Partnership'), __('We grow when our sellers grow, with tools and support that help them succeed.')],
                ] as [$title, $text])
                    <div class="as-value">
                        <h3>{{ $title }}</h3>
                        <p>{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="as-cta">
        <div class="ps-container as-cta__inner">
            <div>
                <h2 class="as-cta__title">{{ __('Have a question or a partnership idea?') }}</h2>
                <p class="as-cta__lead">{{ __('Our team is happy to help shoppers, sellers and partners.') }}</p>
            </div>
            <a class="as-btn as-btn--gold" href="{{ $asContact }}">{{ __('Contact us') }}</a>
        </div>
    </div>
</section>
