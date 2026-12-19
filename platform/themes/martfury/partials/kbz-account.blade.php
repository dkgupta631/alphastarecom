{{-- AlphaStarEcom: desktop header account widget (avatar + dropdown) --}}
@php
    $kbzRt = fn ($name, $fallback) => \Illuminate\Support\Facades\Route::has($name) ? route($name) : url($fallback);
    $kbzCustomer = auth('customer')->check() ? auth('customer')->user() : null;
    if ($kbzCustomer) {
        $kbzName = trim((string) $kbzCustomer->name);
        $kbzFirst = \Illuminate\Support\Str::limit(explode(' ', $kbzName)[0] ?: $kbzName, 14);
        $kbzParts = preg_split('/\s+/', $kbzName) ?: [];
        $kbzInitials = mb_strtoupper(mb_substr($kbzParts[0] ?? 'U', 0, 1) . (count($kbzParts) > 1 ? mb_substr(end($kbzParts), 0, 1) : ''));
    }
@endphp
<div class="kbz-acct">
    @if ($kbzCustomer)
        <a class="kbz-acct__btn" href="{{ $kbzRt('customer.overview', 'customer/overview') }}" aria-haspopup="true">
            <span class="kbz-acct__avatar">{{ $kbzInitials }}</span>
            <span class="kbz-acct__txt">
                <small>{{ __('Hello') }},</small>
                <strong>{{ $kbzFirst }}</strong>
            </span>
            <svg class="kbz-acct__chev" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
        </a>
        <div class="kbz-acct__menu" role="menu">
            <div class="kbz-acct__head">
                <span class="kbz-acct__avatar kbz-acct__avatar--lg">{{ $kbzInitials }}</span>
                <div class="kbz-acct__who">
                    <strong>{{ $kbzName }}</strong>
                    <small>{{ $kbzCustomer->email }}</small>
                </div>
            </div>
            <a role="menuitem" href="{{ $kbzRt('customer.overview', 'customer/overview') }}">
                <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
                {{ __('Dashboard') }}
            </a>
            <a role="menuitem" href="{{ $kbzRt('customer.orders', 'customer/orders') }}">
                <svg viewBox="0 0 24 24"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                {{ __('Orders') }}
            </a>
            <a role="menuitem" href="{{ $kbzRt('public.wishlist', 'wishlist') }}">
                <svg viewBox="0 0 24 24"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.740-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
                {{ __('Wishlist') }}
            </a>
            <a role="menuitem" href="{{ $kbzRt('customer.address', 'customer/address') }}">
                <svg viewBox="0 0 24 24"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                {{ __('Addresses') }}
            </a>
            <a role="menuitem" href="{{ $kbzRt('customer.edit-account', 'customer/edit-account') }}">
                <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                {{ __('Account Settings') }}
            </a>
            <div class="kbz-acct__sep"></div>
            <a role="menuitem" class="kbz-acct__logout" href="{{ $kbzRt('customer.logout', 'logout') }}">
                <svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg>
                {{ __('Logout') }}
            </a>
        </div>
    @else
        <a class="kbz-acct__btn" href="{{ $kbzRt('customer.login', 'login') }}">
            <span class="kbz-acct__avatar kbz-acct__avatar--guest">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
            </span>
            <span class="kbz-acct__txt">
                <small>{{ __('Welcome') }}</small>
                <strong>sss{{ __('Login') }} / {{ __('Register') }}</strong>
            </span>
        </a>
    @endif
</div>
<style>
.kbz-acct{position:relative;margin-left:14px;display:flex;align-items:center}
.kbz-acct .kbz-acct__btn{display:flex;align-items:center;gap:10px;padding:5px 12px 5px 5px;border-radius:999px;border:1px solid #e3e8f0;background:#fff;color:var(--as-heading);text-decoration:none;transition:border-color .15s,box-shadow .15s;white-space:nowrap}
.kbz-acct .kbz-acct__btn:hover,.kbz-acct:focus-within .kbz-acct__btn{border-color:var(--as-gold);box-shadow:0 2px 10px rgba(14, 14, 14, 0.12)}
.kbz-acct__avatar{width:38px;height:38px;border-radius:50%;background:linear-gradient(135deg,var(--as-chrome),var(--as-gold));color:#fff;display:inline-flex;align-items:center;justify-content:center;font-weight:700;font-size:14px;letter-spacing:.5px;flex:0 0 auto}
.kbz-acct__avatar--guest{background:#eef2f8;color:var(--as-heading)}
.kbz-acct__avatar--lg{width:44px;height:44px;font-size:16px}
.kbz-acct__txt{display:flex;flex-direction:column;line-height:1.15;text-align:left}
.kbz-acct__txt small{font-size:11.5px;color:#6b7280}
.kbz-acct__txt strong{font-size:13.5px;font-weight:700;color:var(--as-heading)}
.kbz-acct__chev{color:#6b7280;transition:transform .2s}
.kbz-acct:hover .kbz-acct__chev,.kbz-acct:focus-within .kbz-acct__chev{transform:rotate(180deg)}
.kbz-acct__menu{position:absolute;right:0;top:calc(100% + 10px);width:260px;background:#fff;border-radius:14px;box-shadow:0 18px 40px rgba(14, 14, 14, 0.16),0 2px 6px rgba(14, 14, 14, 0.06);border:1px solid #eef1f6;padding:8px;opacity:0;visibility:hidden;transform:translateY(6px);transition:opacity .15s,transform .15s,visibility .15s;z-index:1050}
.kbz-acct__menu::before{content:"";position:absolute;left:0;right:0;top:-12px;height:12px}
.kbz-acct:hover .kbz-acct__menu,.kbz-acct:focus-within .kbz-acct__menu{opacity:1;visibility:visible;transform:none}
.kbz-acct__head{display:flex;align-items:center;gap:10px;padding:8px 8px 12px;margin-bottom:6px;border-bottom:1px solid #eef1f6}
.kbz-acct__who{display:flex;flex-direction:column;min-width:0;line-height:1.3}
.kbz-acct__who strong{font-size:14px;color:var(--as-heading);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.kbz-acct__who small{font-size:12px;color:#6b7280;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.kbz-acct__menu a{display:flex;align-items:center;gap:10px;padding:9px 10px;border-radius:9px;font-size:13.5px;font-weight:500;color:var(--as-heading);text-decoration:none}
.kbz-acct__menu a:hover{background:#f3f6fb;color:var(--as-heading)}
.kbz-acct__menu a svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round;flex:0 0 auto;color:#64748b}
.kbz-acct__menu a:hover svg{color:var(--as-heading)}
.kbz-acct__sep{height:1px;background:#eef1f6;margin:6px 4px}
.kbz-acct__menu a.kbz-acct__logout{color:var(--as-gold-text)}
.kbz-acct__menu a.kbz-acct__logout svg{color:var(--as-gold-text)}
.kbz-acct__menu a.kbz-acct__logout:hover{background:#fef2f2;color:var(--as-gold-text)}
</style>