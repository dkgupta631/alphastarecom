@php
    $as = alphastar_contact_details();
@endphp

<section class="as-page as-contact">
    <div class="as-hero">
        <div class="ps-container">
            <span class="as-eyebrow">{{ __('Contact us') }}</span>
            <h1 class="as-hero__title">{{ __('We are here to help') }}</h1>
            <p class="as-hero__lead">{{ __('Questions about an order, selling on our marketplace or a partnership? Reach our team by phone, email or the form below.') }}</p>
        </div>
    </div>

    <div class="ps-container">
        <div class="as-cards">
            @if ($as['phone'])
                <a class="as-card" href="{{ $as['phone_link'] }}">
                    <span class="as-card__ico" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/></svg></span>
                    <h3 class="as-card__title">{{ __('Phone') }}</h3>
                    <p class="as-card__text" dir="ltr">{{ $as['phone'] }}</p>
                    <span class="as-card__more">{{ __('Call us') }} <span aria-hidden="true">→</span></span>
                </a>
            @endif

            @if ($as['email'])
                <a class="as-card" href="mailto:{{ $as['email'] }}">
                    <span class="as-card__ico" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg></span>
                    <h3 class="as-card__title">{{ __('Email') }}</h3>
                    <p class="as-card__text as-card__text--break">{{ $as['email'] }}</p>
                    <span class="as-card__more">{{ __('Write to us') }} <span aria-hidden="true">→</span></span>
                </a>
            @endif

            @if ($as['address'])
                <a class="as-card" href="{{ $as['address_link'] }}" target="_blank" rel="noopener">
                    <span class="as-card__ico" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7-6.1-7-11.5A7 7 0 0 1 19 9.5C19 14.9 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg></span>
                    <h3 class="as-card__title">{{ __('Office address') }}</h3>
                    <p class="as-card__text">{{ $as['address'] }}</p>
                    <span class="as-card__more">{{ __('Get directions') }} <span aria-hidden="true">→</span></span>
                </a>
            @endif
        </div>

        <div class="as-contact__grid">
            <div class="as-panel as-contact__form">
                <span class="as-eyebrow as-eyebrow--dark">{{ __('Send a message') }}</span>
                <h2 class="as-section__title">{{ __('Tell us how we can help') }}</h2>
                <p class="as-section__lead">{{ __('Fill in the form and our team will get back to you by email.') }}</p>
                {!! do_shortcode('[contact-form][/contact-form]') !!}
            </div>

            <div class="as-panel as-contact__map">
                <iframe
                    src="{{ $mapUrl }}"
                    title="{{ __('Office location map') }}"
                    loading="lazy"
                    allowfullscreen
                    referrerpolicy="strict-origin-when-cross-origin"
                ></iframe>
            </div>
        </div>
    </div>
</section>
