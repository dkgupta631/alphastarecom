<div class="row">
    @foreach($stores as $store)
        @php
            $linkedCoops = $store->coops()
                ->where('status', \Botble\Coops\Enums\CoopStatusEnum::ACTIVE)
                ->orderBy('name')
                ->get(['coops.id', 'coops.name']);
        @endphp
        <div class="col-xl-4 col-lg-4 col-md-6 col-sm-6 col-12 mb-4">
            <article class="ps-block--store-2 store_item_cs">
                <div class="ps-block__content bg--cover" data-background="{{ asset('vendor/core/plugins/marketplace/img/default-store-banner.png') }}">
                    <figure>
                        <h4>
			     {{ $store->name }}
                             {!! $store->badge !!}
                        </h4>
                        @if (EcommerceHelper::isReviewEnabled())
                            <div class="rating_wrap">
                                <div class="rating">
                                    <div class="product_rate" style="width: {{ $store->reviews->avg('star') * 20 }}%"></div>
                                </div>
                                <span class="rating_num">({{ $store->reviews->count() }})</span>
                            </div>
                        @endif
                        @if(! MarketplaceHelper::hideStoreAddress() && $store->full_address)
                            <p>{{ $store->full_address }}</p>
                        @endif
                        @if (!MarketplaceHelper::hideStorePhoneNumber() && $store->phone)
                            <p><i class="icon-telephone"></i><span>&nbsp;{{ $store->phone }}</span></p>
                        @endif
                        @if (!MarketplaceHelper::hideStoreEmail() && $store->email)
                            <p><i class="icon-envelope"></i>&nbsp;<a href="mailto:{{ $store->email }}">{{ $store->email }}</a></p>
                        @endif
                        @if (!MarketplaceHelper::hideStoreSocialLinks() && ($socials = $store->getMetaData('social_links', true)))
                            <ul class="ps-block__social mt-2">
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

                        @if ($linkedCoops->isNotEmpty())
                            <div class="mt-3" style="font-size: 12px;">
                                <div class="mb-1" style="font-weight: 600;">{{ trans('plugins/coops::coops.public.linked_coops') }}</div>
                                <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 6px 10px;">
                                    @foreach ($linkedCoops as $coop)
                                        <a
                                            href="{{ route('coops.public.index', ['coop' => $coop->id]) }}"
                                            title="{{ $coop->name }}"
                                            style="display: inline-block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"
                                        >
                                            {{ $coop->name }}
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </figure>
                </div>
                <div class="ps-block__author">
                    <a class="ps-block__user" href="{{ $store->url }}">
                        {!! RvMedia::image($store->logo, $store->name, 'small') !!}
                    </a>
                    <a class="ps-btn" href="{{ $store->url }}">{{ __('Visit Store') }}</a>
                </div>
            </article>
        </div>
@endforeach
