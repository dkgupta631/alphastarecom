@php
    $kbzCust = auth('customer')->user();
    $kbzCustName = $kbzCust ? trim((string) $kbzCust->name) : '';
    $kbzCustParts = preg_split('/\s+/', $kbzCustName) ?: [];
    $kbzCustInitials = mb_strtoupper(mb_substr($kbzCustParts[0] ?? 'U', 0, 1) . (count($kbzCustParts) > 1 ? mb_substr(end($kbzCustParts), 0, 1) : ''));
    $kbzNow = rtrim(request()->url(), '/');
@endphp
<section class="ps-section--account crop-avatar customer-page bb-customer-page kbz-account-page">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-3 col-md-4">
                <div class="ps-section__left">
                    <aside class="ps-widget--account-dashboard kbz-side">
                        @if ($kbzCust)
                            <div class="kbz-side__profile">
                                <span class="kbz-side__avatar">{{ $kbzCustInitials }}</span>
                                <div class="kbz-side__who">
                                    <strong>{{ $kbzCustName }}</strong>
                                    <small>{{ $kbzCust->email }}</small>
                                </div>
                            </div>
                        @endif
                        <div class="ps-widget__content">
                            <ul class="kbz-side__nav">
                                @foreach (DashboardMenu::getAll('customer') as $item)
                                    @php
                                        $kbzUrl = rtrim((string) $item['url'], '/');
                                        $kbzActive = $item['active']
                                            || ($kbzUrl && $kbzNow === $kbzUrl)
                                            || ($kbzUrl && ! \Illuminate\Support\Str::endsWith($kbzUrl, ['/logout', 'logout']) && \Illuminate\Support\Str::startsWith($kbzNow, $kbzUrl . '/'));
                                        $kbzIsLogout = \Illuminate\Support\Str::contains($kbzUrl, 'logout');
                                    @endphp
                                    <li class="nav-item {{ $kbzIsLogout ? 'kbz-side__logout' : '' }}" id="{{ $item['id'] }}">
                                        <a
                                            class="nav-link @if ($kbzActive) active @endif"
                                            href="{{ $item['url'] }}"
                                            aria-current="{{ $kbzActive ? 'page' : 'false' }}"
                                            title="{{ __($item['name']) }}"
                                        >
                                            @if ($item['icon'])
                                                <x-core::icon :name="$item['icon']" />
                                            @endif
                                            <span>{{ __($item['name']) }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </aside>
                </div>
            </div>
            <div class="col-lg-9 col-md-8">
                <div class="ps-section__right">
                    @yield('content')
                </div>
            </div>
        </div>
    </div>
</section>
<style>
.kbz-account-page{background:#f3f5f9;padding:32px 0 48px}
.kbz-account-page .container{max-width:1200px}
.kbz-side{background:#fff;border:1px solid #e4e8ef;border-radius:16px;box-shadow:0 1px 2px rgba(14, 14, 14, 0.05),0 4px 16px rgba(14, 14, 14, 0.06);overflow:hidden;position:sticky;top:20px}
.kbz-side__profile{display:flex;align-items:center;gap:12px;padding:18px;background:linear-gradient(135deg,var(--as-chrome),var(--as-chrome-2));color:#fff}
.kbz-side__avatar{width:46px;height:46px;border-radius:50%;background:#fff;color:var(--as-heading);display:inline-flex;align-items:center;justify-content:center;font-weight:800;font-size:16px;flex:0 0 auto}
.kbz-side__who{display:flex;flex-direction:column;min-width:0;line-height:1.3}
.kbz-side__who strong{font-size:15px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;color:#fff}
.kbz-side__who small{font-size:12px;color:rgba(255,255,255,.75);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.kbz-side .ps-widget__content{padding:8px}
.kbz-side__nav{list-style:none;margin:0;padding:0}
.kbz-side__nav li{border:0!important;margin:0!important;padding:0!important}
.kbz-side__nav .nav-link{display:flex!important;align-items:center;gap:12px;padding:11px 14px!important;border-radius:10px;color:var(--as-heading)!important;font-size:14.5px;font-weight:500;border:0!important;background:transparent;position:relative;transition:background .15s,color .15s}
.kbz-side__nav .nav-link svg{width:20px;height:20px;color:#64748b;flex:0 0 auto}
.kbz-side__nav .nav-link:hover{background:#f3f6fb;color:var(--as-heading)!important}
.kbz-side__nav .nav-link.active{background:#eaf1fb!important;color:var(--as-heading)!important;font-weight:700}
.kbz-side__nav .nav-link.active::before{content:"";position:absolute;left:-8px;top:8px;bottom:8px;width:4px;border-radius:0 4px 4px 0;background:var(--as-gold)}
.kbz-side__nav .nav-link.active svg{color:var(--as-heading)}
.kbz-side__logout{border-top:1px solid #eef1f6!important;margin-top:6px!important;padding-top:6px!important}
.kbz-side__logout .nav-link,.kbz-side__logout .nav-link svg{color:var(--as-gold-text)!important}
.kbz-side__logout .nav-link:hover{background:#fef2f2}
.kbz-account-page .ps-section__right{min-width:0}
@media (max-width:767.98px){
  .kbz-account-page{padding:8px 0 20px;background:transparent}
  .kbz-account-page .container{padding-left:12px;padding-right:12px}
  .kbz-account-page .row{--bs-gutter-y:12px;--bs-gutter-x:0;margin:0}
  .kbz-account-page .row > [class*=col-]{padding:0}
  .kbz-side{position:static;border-radius:14px}
  .kbz-side__profile{padding:12px 14px;gap:10px}
  .kbz-side__avatar{width:38px;height:38px;font-size:14px}
  .kbz-side__who strong{font-size:14px}
  .kbz-side .ps-widget__content{padding:8px!important;overflow-x:auto!important;-webkit-overflow-scrolling:touch;scrollbar-width:none}
  .kbz-side .ps-widget__content::-webkit-scrollbar{display:none}
  .kbz-side__nav{display:flex!important;flex-wrap:nowrap!important;gap:6px;width:max-content;min-width:100%}
  .kbz-side__nav li{flex:0 0 auto!important;width:auto!important;max-width:none!important;overflow:visible!important;display:block!important}
  .kbz-side__nav .nav-link{white-space:nowrap!important;overflow:visible!important;width:auto!important;padding:8px 13px!important;font-size:13px;gap:6px;background:#f3f6fb;border-radius:999px;line-height:1.2}
  .kbz-side__nav .nav-link span{display:inline!important}
  .kbz-side__nav .nav-link svg{width:16px;height:16px}
  .kbz-side__nav .nav-link.active{background:var(--as-chrome)!important;color:#fff!important}
  .kbz-side__nav .nav-link.active svg{color:#fff}
  .kbz-side__nav .nav-link.active::before{display:none}
  .kbz-side__logout{border:0!important;margin:0!important;padding:0!important}
  .kbz-side__logout .nav-link{background:#fef2f2}
  .ps-breadcrumb + .kbz-account-page,.kbz-account-page{margin-top:0!important}
}
</style>
<script id="kbzSideScroll">document.addEventListener("DOMContentLoaded",function(){var a=document.querySelector(".kbz-side__nav .nav-link.active");if(a&&window.innerWidth<768){var c=a.closest(".ps-widget__content");if(c){c.scrollLeft=a.offsetLeft-c.clientWidth/2+a.offsetWidth/2;}}});</script>