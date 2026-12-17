@php
    $supportedLocales = Language::getSupportedLocales();

    if (!isset($options) || empty($options)) {
        $options = [
            'before' => '',
            'lang_flag' => true,
            'lang_name' => true,
            'class' => '',
            'after' => '',
        ];
    }
@endphp

@if ($supportedLocales && count($supportedLocales) > 1)
    @php
        $languageDisplay = setting('language_display', 'all');
    @endphp
    @if (setting('language_switcher_display', 'dropdown') == 'dropdown')
        <li>
            {!! Arr::get($options, 'before') !!}
            <div class="ps-dropdown language as-switcher">
            <span>
                @if (Arr::get($options, 'lang_flag', true) && ($languageDisplay == 'all' || $languageDisplay == 'flag'))
                    {!! theme_language_flag(Language::getCurrentLocaleFlag(), Language::getCurrentLocaleName()) !!}
                @endif
                @if (Arr::get($options, 'lang_name', true) && ($languageDisplay == 'all' || $languageDisplay == 'name'))
                    {{ Language::getCurrentLocaleName() }}
                @endif
            </span>
                <ul class="ps-dropdown-menu as-switch {{ Arr::get($options, 'class') }}">
                    @foreach ($supportedLocales as $localeCode => $properties)
                        @php $isCurrent = $localeCode == Language::getCurrentLocale(); @endphp
                        <li @class(['is-active' => $isCurrent])>
                            <a href="{{ Language::getSwitcherUrl($localeCode, $properties['lang_code']) }}" @if ($isCurrent) aria-current="true" @endif>
                                @if (Arr::get($options, 'lang_flag', true) && ($languageDisplay == 'all' || $languageDisplay == 'flag'))<span class="as-switch__flag">{!! theme_language_flag($properties['lang_flag'], $properties['lang_name']) !!}</span>@endif
                                @if (Arr::get($options, 'lang_name', true) && ($languageDisplay == 'all' || $languageDisplay == 'name'))<span class="as-switch__label">{{ $properties['lang_name'] }}</span>@endif
                                <svg class="as-switch__check" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
            {!! Arr::get($options, 'after') !!}
        </li>
    @else
        @foreach ($supportedLocales as $localeCode => $properties)
            @if ($localeCode != Language::getCurrentLocale())
                <li>
                    <a href="{{ Language::getSwitcherUrl($localeCode, $properties['lang_code']) }}">
                        @if (Arr::get($options, 'lang_flag', true) && ($languageDisplay == 'all' || $languageDisplay == 'flag')){!! theme_language_flag($properties['lang_flag'], $properties['lang_name']) !!}@endif
                        @if (Arr::get($options, 'lang_name', true) && ($languageDisplay == 'all' || $languageDisplay == 'name'))<span>&nbsp;{{ $properties['lang_name'] }}</span>@endif
                    </a>
                </li>
            @endif
        @endforeach
    @endif
@endif
