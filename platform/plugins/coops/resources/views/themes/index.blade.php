@php
    \Botble\Theme\Facades\Theme::breadcrumb()->add(trans('plugins/coops::coops.public.title'), route('coops.public.index'));
@endphp

<div class="ps-page--single" style="padding: 40px 0;">
    <div class="ps-container">
        {!! \Botble\Theme\Facades\Theme::breadcrumb()->render() !!}

        <div class="mb-4 p-4 bg-white border rounded">
            <form action="{{ route('coops.public.index') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-lg-5 col-md-6">
                    <label class="form-label">{{ trans('plugins/coops::coops.public.search_placeholder') }}</label>
                    <input class="form-control" type="text" name="q" value="{{ $search }}" placeholder="{{ trans('plugins/coops::coops.public.search_placeholder') }}">
                    @if ($coopId)
                        <input type="hidden" name="coop" value="{{ $coopId }}">
                    @endif
                </div>
                <div class="col-lg-3 col-md-6">
                    <label class="form-label">{{ __('Sector') }}</label>
                    <select class="form-control form-select" name="sector">
                        <option value="">{{ __('All Sectors') }}</option>
                        @foreach ($sectors as $value => $label)
                            <option value="{{ $value }}" @selected($selectedSector == $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-4 col-md-12 d-flex gap-2">
                    <button class="ps-btn" type="submit">{{ trans('plugins/coops::coops.public.search_button') }}</button>
                    <a class="ps-btn ps-btn--gray" href="{{ route('coops.public.index') }}">{{ trans('plugins/coops::coops.public.reset_button') }}</a>
                </div>
            </form>

            @if ($coopId)
                <p class="mt-3 mb-0 text-muted">{{ trans('plugins/coops::coops.public.showing_filtered') }}</p>
            @endif
        </div>

        @if ($coops->isEmpty())
            <div class="alert alert-info">{{ trans('plugins/coops::coops.public.no_results') }}</div>
        @else
            <div class="d-flex flex-column gap-4">
                @foreach ($coops as $coop)
                    <div class="p-4 bg-white border rounded">
                        <div class="row g-4 align-items-start">
                            <div class="col-lg-2 col-md-3 text-center">
                                <img src="{{ $coop->logo_url }}" alt="{{ $coop->name }}" class="img-fluid rounded" style="max-height: 100px; width: auto;">
                                <div class="mt-3 small text-muted">{{ trans('plugins/coops::coops.fields.coop_id') }}</div>
                                <div>{{ $coop->coop_id }}</div>
                            </div>
                            <div class="col-lg-10 col-md-9">
                                @if ($coop->banner)
                                    <div class="mb-3">
                                        <img src="{{ $coop->banner_url }}" alt="{{ $coop->name }} Banner" class="img-fluid rounded w-100" style="max-height: 200px; object-fit: cover;">
                                    </div>
                                @endif
                                <div class="row g-3">
                                    <div class="col-lg-4 col-md-6">
                                        <div class="small text-muted">{{ trans('plugins/coops::coops.fields.name') }}</div>
                                        <div class="fw-bold">{{ $coop->name }}</div>
                                    </div>
                                    <div class="col-lg-4 col-md-6">
                                        <div class="small text-muted">{{ trans('plugins/coops::coops.fields.email') }}</div>
                                        <div>{{ $coop->email }}</div>
                                    </div>
                                    <div class="col-lg-4 col-md-6">
                                        <div class="small text-muted">{{ trans('plugins/coops::coops.fields.telephone_number') }}</div>
                                        <div>{{ $coop->telephone_number }}</div>
                                    </div>
                                    <div class="col-lg-4 col-md-6">
                                        <div class="small text-muted">{{ trans('plugins/coops::coops.fields.sector') }}</div>
                                        <div>{{ \Illuminate\Support\Str::studly(\Illuminate\Support\Str::lower($coop->sector)) }}</div>
                                    </div>
                                    <div class="col-lg-4 col-md-6">
                                        <div class="small text-muted">{{ trans('plugins/coops::coops.fields.country_registered') }}</div>
                                        <div>{{ $coop->country_registered }}</div>
                                    </div>
                                </div>

                                <div class="mt-4 d-flex flex-column gap-3">
                                    <details open class="border rounded p-3">
                                        <summary class="fw-semibold">{{ trans('plugins/coops::coops.wizard.member_details') }}</summary>
                                        @if ($coop->members->isNotEmpty())
                                            <div class="row g-3 mt-3">
                                                @foreach ($coop->members as $member)
                                                    <div class="col-lg-4 col-md-6 col-sm-12">
                                                        <div class="card h-100 border p-3 text-center" style="box-shadow: 0 4px 6px rgba(0,0,0,0.05); border-radius: 8px; background-color: #fff;">
                                                            <div class="mb-3 d-flex justify-content-center">
                                                                <img src="{{ $member->profile_image_url }}" alt="{{ $member->name }}" style="width: 100px; height: 100px; object-fit: cover; border-radius: 50%; border: 3px solid #f0f2f5;">
                                                            </div>
                                                            <div class="card-body p-0 text-center" style="font-size: 14px; line-height: 1.6;">
                                                                <div class="text-muted"><strong>ID:</strong> {{ $member->id }}</div>
                                                                <div class="fw-bold text-dark my-1" style="font-size: 16px;">{{ $member->name }}</div>
                                                                <div class="text-secondary"><strong>Country:</strong> {{ $coop->country_registered ?: '-' }}</div>
                                                                <div class="text-primary fw-semibold mt-1"><strong>Phone No:</strong> {{ $member->phone ?: '-' }}</div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @else
                                            <div class="mt-3 text-muted">-</div>
                                        @endif
                                    </details>
                                    <details class="border rounded p-3">
                                        <summary class="fw-semibold">{{ __('List of Stores') }}</summary>
                                        @if ($coop->stores->isNotEmpty())
                                            <div class="d-flex flex-wrap gap-3 mt-3">
                                                @foreach ($coop->stores as $store)
                                                    <a href="{{ route('public.store', $store->slug ?: '/') }}" target="_blank" class="d-flex align-items-center gap-2 p-2 border rounded text-decoration-none bg-light" title="{{ $store->name }}" style="min-width: 150px;">
                                                        <img src="{{ $store->logo_url }}" alt="{{ $store->name }}" style="width: 40px; height: 40px; object-fit: contain; border-radius: 4px; background: #fff; border: 1px solid #dee2e6;">
                                                        <span class="fw-semibold text-dark text-truncate" style="font-size: 13px; max-width: 120px;">{{ $store->name }}</span>
                                                    </a>
                                                @endforeach
                                            </div>
                                        @else
                                            <div class="mt-3 text-muted">{{ __('No stores associated with this COOP.') }}</div>
                                        @endif
                                    </details>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-4">
                {!! $coops->withQueryString()->links() !!}
            </div>
        @endif
    </div>
</div>