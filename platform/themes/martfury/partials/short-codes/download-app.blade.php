<div class="ps-download-app">
    <div class="ps-container">
        <div class="ps-block--download-app">
            <div class="container">
                <div class="row">
                    <div class="col-xl-6 col-lg-6 col-md-12 col-sm-12 col-12 ">
                        <div class="ps-block__thumbnail">
                            {!! RvMedia::image($screenshot, __('Screenshot')) !!}
                        </div>
                    </div>
                    <div class="col-xl-6 col-lg-6 col-md-12 col-sm-12 col-12 ">
                        <div class="ps-block__content">
                            <h3>{!! BaseHelper::clean($title) !!}</h3>
                            @if ($description)
                                <p>{!! BaseHelper::clean($description) !!}</p>
                            @endif
                            @if ($subtitle)
                                <p>{!! BaseHelper::clean($subtitle) !!}</p>
                            @endif
                            <form class="ps-form--download-app" action="{{ route('public.ajax.send-download-app-links') }}" method="post">
                                @csrf
                                <div class="form-group--nest">
                                    <input class="form-control" type="email" name="email" placeholder="{{ __('Email Address') }}">

                                    <button class="ps-btn" type="submit">{{ __('Subscribe') }}</button>
                                </div>

                                @if ($extraFields = apply_filters('form_extra_fields_render', null, \Botble\Newsletter\Forms\Fronts\NewsletterForm::class))
                                    <div style="margin-top: 15px;">{!! $extraFields !!}</div>
                                @endif
                            </form>
                            @if ($androidAppUrl || $iosAppUrl)
                                <p class="download-link">
                                    @if ($androidAppUrl)
                                        <a href="{{ (string) $androidAppUrl }}"><img src="{{ Theme::asset()->url('img/google-play.png') }}" alt="{{ __('Google Play') }}" width="127" height="43" loading="lazy"></a>
                                    @endif

                                    @if ($iosAppUrl)
                                        <a href="{{ (string) $iosAppUrl }}"><img src="{{ Theme::asset()->url('img/app-store.png') }}" alt="{{ __('App Store') }}" width="128" height="43" loading="lazy"></a>
                                    @endif
                                </p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<style>
/* The screenshot fills the left half edge to edge; the text is centred in the right half. */
.ps-download-app .ps-block--download-app{padding:0!important;overflow:hidden}
.ps-download-app .ps-block--download-app>.container{max-width:none;padding:0}
.ps-download-app .ps-block--download-app .row{margin:0;align-items:stretch}
.ps-download-app .ps-block--download-app .row>[class*=col-]{padding:0}
.ps-download-app .ps-block--download-app .ps-block__thumbnail{height:100%;margin:0}
.ps-download-app .ps-block--download-app .ps-block__thumbnail img{display:block;width:100%;height:100%;object-fit:cover;object-position:center}
.ps-download-app .ps-block--download-app .ps-block__content{height:100%;display:flex;flex-direction:column;justify-content:center;padding:40px 56px}
.ps-download-app .ps-block--download-app .download-link{margin-bottom:0}
@media (max-width:991px){
    .ps-download-app .ps-block--download-app .ps-block__thumbnail,
    .ps-download-app .ps-block--download-app .ps-block__thumbnail img{height:auto}
    .ps-download-app .ps-block--download-app .ps-block__content{padding:28px 20px 32px}
}
</style>
