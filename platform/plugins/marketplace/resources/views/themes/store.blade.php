@php
    $categories = ProductCategoryHelper::getProductCategoriesWithUrl();
    $categoriesRequest = (array) request()->input('categories', []);
    $categoryId = Arr::get($categoriesRequest, 0);
    $coverImage = $store->getMetaData('background', true);
@endphp

<div class="bb-shop-detail">
    <div class="container">
        @include(MarketplaceHelper::viewPath('includes.store-detail-banner'))

        @php
            $linkedCoops = $store->coops()->where('status', \Botble\Coops\Enums\CoopStatusEnum::ACTIVE)->orderBy('name')->get();
        @endphp

        @if ($linkedCoops->isNotEmpty())
            <div class="mb-4">
                <div class="p-3 border rounded bg-white">
                    <h5 class="mb-3">{{ trans('plugins/coops::coops.public.linked_coops') }}</h5>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach ($linkedCoops as $coop)
                            <a href="{{ route('coops.public.index', ['coop' => $coop->getKey()]) }}" class="btn btn-outline-primary btn-sm">
                                {{ $coop->name }}
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        <div class="row">
            <div class="col-xl-3 col-lg-4">
                @include(MarketplaceHelper::viewPath('includes.store-filters'))
            </div>
            <div class="col-xl-9 col-lg-8">
                <div class="bb-product-items-wrapper">
                    @include(MarketplaceHelper::viewPath('stores.items'))
                </div>
            </div>
        </div>
    </div>
</div>
