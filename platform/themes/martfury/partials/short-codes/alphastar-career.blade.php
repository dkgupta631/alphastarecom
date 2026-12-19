@php
    $asContact = url('contact');
    $asEmail = alphastar_contact_details()['email'];
    // Applications go to the store email from Theme Options; without one, to the Contact page.
    $asApply = fn (?string $team = null) => $asEmail
        ? 'mailto:'.$asEmail.'?subject='.rawurlencode($team ? __('Application: :team', ['team' => $team]) : __('General application'))
        : $asContact;
    $asIcon = [
        'rocket' => '<path d="M5 15c-1.5 1.5-2 4-2 6 2 0 4.5-.5 6-2"/><path d="M9 15l-3-3c1.5-4 5-8.5 12-9-.5 7-5 10.5-9 12z"/><circle cx="14.5" cy="9.5" r="1.6"/>',
        'growth' => '<path d="M3 17l6-6 4 4 8-8"/><path d="M15 7h6v6"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'users' => '<circle cx="9" cy="8" r="3.2"/><path d="M3 20a6 6 0 0 1 12 0"/><path d="M16 4.5a3 3 0 0 1 0 6"/><path d="M18 14a5 5 0 0 1 3 6"/>',
        'globe' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18"/><path d="M12 3a14 14 0 0 1 0 18 14 14 0 0 1 0-18z"/>',
        'heart' => '<path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"/>',
        'code' => '<path d="M8 8l-4 4 4 4"/><path d="M16 8l4 4-4 4"/><path d="M13.5 5l-3 14"/>',
        'headset' => '<path d="M4 13a8 8 0 0 1 16 0"/><rect x="3" y="13" width="4" height="6" rx="1.5"/><rect x="17" y="13" width="4" height="6" rx="1.5"/><path d="M19 19a4 4 0 0 1-4 3h-2"/>',
        'store' => '<path d="M4 10v10h16V10"/><path d="M3 10l2-6h14l2 6"/><path d="M3 10a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"/><path d="M10 20v-5h4v5"/>',
        'megaphone' => '<path d="M3 10v4h4l7 4V6L7 10z"/><path d="M17.5 9a4 4 0 0 1 0 6"/>',
        'truck' => '<path d="M3 7h11v9H3z"/><path d="M14 10h4l3 3v3h-7z"/><circle cx="7" cy="18" r="1.8"/><circle cx="17" cy="18" r="1.8"/>',
        'chart' => '<path d="M4 20V10"/><path d="M10 20V4"/><path d="M16 20v-7"/><path d="M22 20H2"/>',
        'check' => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
    ];
    $svg = fn (string $name) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">'.$asIcon[$name].'</svg>';

    $benefits = [
        ['rocket', __('Real ownership'), __('Small teams, clear goals and the freedom to decide how to reach them. Your work ships and you see its impact.')],
        ['growth', __('Room to grow'), __('Learn every side of e-commerce, take on new responsibilities and grow your role as the marketplace grows.')],
        ['clock', __('Flexible working'), __('We care about results and good communication, and we plan work so it fits around a healthy life.')],
        ['users', __('A supportive team'), __('Friendly, direct colleagues who share knowledge, review each other\'s work and celebrate wins together.')],
        ['globe', __('Diverse marketplace'), __('Work with shoppers, sellers and partners from many countries, languages and backgrounds.')],
        ['heart', __('Purposeful work'), __('Help independent sellers and cooperatives reach new customers and build sustainable businesses.')],
    ];

    $teams = [
        ['code', __('Engineering & product'), __('Build and improve the storefront, seller tools, payments and mobile experience.')],
        ['headset', __('Customer support'), __('Help shoppers and sellers with orders, accounts and questions, quickly and kindly.')],
        ['store', __('Seller success & partnerships'), __('Onboard new stores and cooperatives and help them grow their sales.')],
        ['megaphone', __('Marketing & content'), __('Tell the AlphaStarEcom story through campaigns, social media and great content.')],
        ['truck', __('Operations & logistics'), __('Keep orders moving with reliable delivery, returns and quality processes.')],
        ['chart', __('Finance & administration'), __('Look after payments, payouts, reporting and the day-to-day running of the business.')],
    ];
@endphp

<section class="as-page as-career">
    <div class="as-hero as-hero--about">
        <div class="ps-container">
            <span class="as-eyebrow">{{ __('Careers at AlphaStarEcom') }}</span>
            <h1 class="as-hero__title">{{ __('Help build the marketplace people trust') }}</h1>
            <p class="as-hero__lead">{{ __('We are a growing team connecting shoppers with quality sellers. If you enjoy solving real problems and want your work to matter, we would love to hear from you.') }}</p>
            <div class="as-hero__actions">
                <a class="as-btn as-btn--gold" href="#teams">{{ __('See our teams') }}</a>
                <a class="as-btn as-btn--ghost" href="{{ $asApply() }}">{{ __('Send your CV') }}</a>
            </div>
        </div>
    </div>

    <div class="ps-container">
        <div class="as-intro">
            <div class="as-intro__text">
                <span class="as-eyebrow as-eyebrow--dark">dd{{ __('Why join us') }}</span>
                <h2 class="as-section__title">{{ __('Do the best work of your career') }}</h2>
                <p>{{ __('AlphaStarEcom is a multi-vendor marketplace that gives independent stores, brands and cooperatives a professional place to sell online. Behind it is a team that cares about trust, quality and the people we serve.') }}</p>
                <p>{{ __('We value curiosity, clear communication and taking responsibility. Whatever your role, you will work closely with others and help shape how the platform grows.') }}</p>
            </div> 
            <ul class="as-intro__list">
                @foreach ([__('Work that directly helps shoppers and sellers'), __('A team that values ideas from everyone'), __('Clear goals and honest feedback'), __('Opportunities to learn and take on more')] as $point)
                    <li><span class="as-tick" aria-hidden="true">{!! $svg('check') !!}</span>{{ $point }}</li>
                @endforeach
            </ul>
        </div>

        <div class="as-section">
            <div class="as-section__head">
                <span class="as-eyebrow as-eyebrow--dark">{{ __('Life at AlphaStarEcom') }}</span>
                <h2 class="as-section__title">{{ __('What you can expect') }}</h2>
            </div>
            <div class="as-services">
                @foreach ($benefits as [$icon, $title, $text])
                    <div class="as-service">
                        <span class="as-card__ico" aria-hidden="true">{!! $svg($icon) !!}</span>
                        <h3 class="as-card__title">{{ $title }}</h3>
                        <p class="as-card__text">{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="as-section" id="teams">
            <div class="as-section__head">
                <span class="as-eyebrow as-eyebrow--dark">{{ __('Teams') }}</span>
                <h2 class="as-section__title">{{ __('Where you could work') }}</h2>
                <p class="as-section__lead">{{ __('Open roles change as we grow. Tell us which team interests you and we will contact you when there is a match.') }}</p>
            </div>
            <div class="as-services">
                @foreach ($teams as [$icon, $title, $text])
                    <div class="as-service as-service--team">
                        <span class="as-card__ico" aria-hidden="true">{!! $svg($icon) !!}</span>
                        <h3 class="as-card__title">{{ $title }}</h3>
                        <p class="as-card__text">{{ $text }}</p>
                        <a class="as-link" href="{{ $asApply($title) }}">{{ __('Apply for this team') }} <span aria-hidden="true">→</span></a>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="as-section">
            <div class="as-paths">
                <div class="as-panel">
                    <h3 class="as-panel__title">{{ __('Our hiring process') }}</h3>
                    <ol class="as-steps">
                        <li><strong>{{ __('Apply') }}</strong><span>{{ __('Send your CV and a few lines about the team you would like to join.') }}</span></li>
                        <li><strong>{{ __('Introductory call') }}</strong><span>{{ __('A short conversation to get to know each other and answer your questions.') }}</span></li>
                        <li><strong>{{ __('Interview') }}</strong><span>{{ __('Meet the team and talk through your experience, sometimes with a small practical task.') }}</span></li>
                        <li><strong>{{ __('Offer') }}</strong><span>{{ __('We share our decision quickly and agree the details together.') }}</span></li>
                    </ol>
                </div>
                <div class="as-panel">
                    <h3 class="as-panel__title">{{ __('What we look for') }}</h3>
                    <ul class="as-intro__list as-career__list">
                        @foreach ([
                            __('You care about customers and the quality of your work'),
                            __('You communicate clearly and ask when something is unclear'),
                            __('You take ownership and follow through'),
                            __('You are curious and keen to keep learning'),
                            __('You enjoy working as part of a team'),
                        ] as $point)
                            <li><span class="as-tick" aria-hidden="true">{!! $svg('check') !!}</span>{{ $point }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <div class="as-cta">
        <div class="ps-container as-cta__inner">
            <div>
                <h2 class="as-cta__title">{{ __('Don\'t see the right role?') }}</h2>
                <p class="as-cta__lead">{{ __('Send us your CV and tell us how you would like to contribute. We read every application.') }}</p>
            </div>
            <a class="as-btn as-btn--gold" href="{{ $asApply() }}">{{ __('Send your CV') }}</a>
        </div>
    </div>
</section>
