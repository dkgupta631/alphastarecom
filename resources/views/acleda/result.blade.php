@extends('acleda::layout')
@section('title', 'Payment status')
@if ($session->status === 'PENDING' && $session->expires_at->addMinutes(10)->isFuture())
    @section('head')<meta http-equiv="refresh" content="8;url={{ $checkUrl }}">@endsection
@endif
@section('content')
@php
    $kbzStatus = $session->status;
    $kbzTitle = match ($kbzStatus) {
        'FAILED' => 'Payment failed',
        'CANCELLED' => 'Payment cancelled',
        'EXPIRED' => 'Payment expired',
        'SUPERSEDED' => 'Payment replaced',
        default => 'Waiting for payment confirmation…',
    };
    $kbzTone = match ($kbzStatus) {
        'PENDING' => 'pending',
        'SUPERSEDED' => 'neutral',
        default => 'error',
    };
    $kbzMethod = ($session->context['channel'] ?? '') === 'card' ? 'ACLEDA Pay (Card)' : 'KHQR';
    $kbzRef = $session->bank_session['txid'] ?? $session->reference;
    $kbzLogo = null;
    try {
        if (function_exists('theme_option') && theme_option('logo')) {
            $kbzLogo = \Botble\Media\Facades\RvMedia::getImageUrl(theme_option('logo'));
        }
    } catch (\Throwable $e) {
        $kbzLogo = null;
    }
@endphp

<div class="kp-top">
    <a class="kp-logo" href="{{ url('/') }}">
        @if ($kbzLogo)
            <img src="{{ $kbzLogo }}" alt="AlphaStarEcom">
        @else
            <span class="brand">AlphaStarEcom</span>
        @endif
    </a>
    <span class="kp-secure">
        <svg viewBox="0 0 24 24"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
        Secure payment
    </span>
</div>

<div class="kp-hero kp-hero--{{ $kbzTone }}">
    <div class="kp-icon">
        @if ($kbzTone === 'pending')
            <span class="kp-spin" role="status" aria-label="Checking"></span>
        @elseif ($kbzTone === 'neutral')
            <svg viewBox="0 0 24 24"><path d="M21 12a9 9 0 1 1-3-6.7L21 8"/><path d="M21 3v5h-5"/></svg>
        @elseif ($kbzStatus === 'EXPIRED')
            <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
        @else
            <svg viewBox="0 0 24 24"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
        @endif
    </div>
    <h1>{{ $kbzTitle }}</h1>
    @if ($kbzStatus === 'PENDING')
        <p class="kp-sub">We are checking with ACLEDA. This page refreshes automatically — please do not pay again.</p>
    @else
        <p class="kp-sub">Your order has not been paid. You can try again or choose another payment method.</p>
    @endif
</div>

<div class="kp-body">
    <div class="kp-amount">
        <span>Amount</span>
        <strong>{{ $session->currency }} {{ number_format((float) $session->amount, 2) }}</strong>
    </div>

    <div class="kp-rows">
        <div class="kp-row"><span>Payment method</span><b>{{ $kbzMethod }}</b></div>
        <div class="kp-row"><span>Status</span><b><em class="kp-pill kp-pill--{{ $kbzTone }}">{{ ucfirst(strtolower($kbzStatus)) }}</em></b></div>
        <div class="kp-row">
            <span>Reference</span>
            <b class="kp-ref">
                <code id="kp-ref">{{ $kbzRef }}</code>
                <button type="button" class="kp-copy" onclick="(function(b){var t=document.getElementById('kp-ref').textContent.trim();if(navigator.clipboard){navigator.clipboard.writeText(t).then(function(){b.classList.add('ok');b.setAttribute('aria-label','Copied');setTimeout(function(){b.classList.remove('ok')},1500)})}})(this)" aria-label="Copy reference">
                    <svg class="i-copy" viewBox="0 0 24 24"><rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15V5a2 2 0 0 1 2-2h10"/></svg>
                    <svg class="i-ok" viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></svg>
                </button>
            </b>
        </div>
    </div>

    @if (! empty(($session->bank_session ?? [])['reconciliation_required']))
        <div class="notice">We received a payment for this attempt after the order changed. Our team will verify it and contact you — please do not pay again.</div>
    @endif

@php
    // VIP customer: ec_customers.vendor_secret_key holds base64(callback URL)
    $kbzVipCallbackUrl = null;
    try {
        $kbzCustId = $session->context['customer_id'] ?? null;
        if ($kbzCustId) {
            $kbzSecret = \Illuminate\Support\Facades\DB::table('ec_customers')->where('id', $kbzCustId)->value('vendor_secret_key');
            if (! empty($kbzSecret)) {
                $kbzDecoded = trim((string) base64_decode($kbzSecret, true));
                if ($kbzDecoded && filter_var($kbzDecoded, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $kbzDecoded)) {
                    $kbzVipCallbackUrl = $kbzDecoded;
                    // Pass the payment details in the query string (same fields as the Callback API)
                    $kbzStatusOut = in_array($session->status, ['FAILED', 'SUPERSEDED'], true) ? 'CANCELLED' : (string) $session->status;
                    if ($kbzStatusOut === 'PENDING' && $session->expires_at && $session->expires_at->isPast()) { $kbzStatusOut = 'EXPIRED'; }
                    $kbzFields = [
                        'payment_reference_id' => (string) ($session->payment_reference_id ?: $session->reference),
                        'amount' => number_format((float) $session->amount, 2, '.', ''),
                        'currency' => (string) ($session->currency ?: 'USD'),
                        'status' => $kbzStatusOut,
                        'payment_date' => optional($session->updated_at ?? $session->created_at)->format('Y-m-d H:i:s'),
                    ];
                    $kbzParts = explode('?', $kbzDecoded, 2);
                    parse_str($kbzParts[1] ?? '', $kbzQuery);
                    $kbzVipCallbackUrl = $kbzParts[0] . '?' . http_build_query(array_merge($kbzQuery, $kbzFields), '', '&', PHP_QUERY_RFC3986);
                }
            }
        }
    } catch (\Throwable $e) {
        $kbzVipCallbackUrl = null;
    }
@endphp
    <div class="kp-actions">
        @if ($kbzStatus === 'PENDING')
            <a class="kp-btn kp-btn--primary" href="{{ $checkUrl }}">
                <svg viewBox="0 0 24 24"><path d="M21 12a9 9 0 1 1-3-6.7L21 8"/><path d="M21 3v5h-5"/></svg>
                Check payment status
            </a>
            @if ($kbzVipCallbackUrl)
            <a id="kp-go-website" class="kp-btn kp-btn--ghost" role="button" tabindex="0" style="cursor:pointer" data-go="{{ base64_encode($kbzVipCallbackUrl) }}" onclick="window.location.href=atob(this.dataset.go)" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();window.location.href=atob(this.dataset.go);}">
                <svg viewBox="0 0 24 24"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                Go to website
            </a>
            @else
            <a class="kp-btn kp-btn--ghost" href="{{ $retryUrl }}">
                <svg viewBox="0 0 24 24"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
                Return to checkout
            </a>
            @endif
        @else
            @if ($kbzVipCallbackUrl)
                <a id="kp-go-website" class="kp-btn kp-btn--ghost" role="button" tabindex="0" style="cursor:pointer" data-go="{{ base64_encode($kbzVipCallbackUrl) }}" onclick="window.location.href=atob(this.dataset.go)" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();window.location.href=atob(this.dataset.go);}">
                    <svg viewBox="0 0 24 24"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                    Go to website
                </a>
            @else
                <a class="kp-btn kp-btn--primary" href="{{ $retryUrl }}">
                    <svg viewBox="0 0 24 24"><path d="M21 12a9 9 0 1 1-3-6.7L21 8"/><path d="M21 3v5h-5"/></svg>
                    Return to checkout &amp; try again
                </a>
                <a class="kp-btn kp-btn--ghost" href="{{ url('/') }}">
                    <svg viewBox="0 0 24 24"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                    Continue shopping
                </a>
            @endif
        @endif
    </div>
    @if ($kbzVipCallbackUrl)
    <script>
        setTimeout(function () {
            var b = document.getElementById('kp-go-website');
            if (b) { b.click(); }
        }, 5000);
    </script>
    @endif
</div>

<div class="kp-foot">
    <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/></svg>
    Payments are processed securely by ACLEDA Bank. Need help? Keep your reference number and contact AlphaStarEcom support.
</div>

<style>
body{background:radial-gradient(1200px 500px at 50% -10%,var(--as-cream) 0%,#f3f6fa 60%)!important}
main{max-width:500px!important;padding:0!important;overflow:hidden;border:1px solid #e6ebf2;box-shadow:0 20px 50px rgba(14, 14, 14, 0.1)!important;border-radius:20px!important;margin:6vh auto!important}
main svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:2.2;stroke-linecap:round;stroke-linejoin:round;flex:0 0 auto}
.kp-top{display:flex;align-items:center;justify-content:space-between;padding:16px 22px;border-bottom:1px solid #eef2f7}
main > .brand{display:none!important}
.kp-logo img{height:38px!important;max-height:38px;width:auto!important;max-width:170px!important;object-fit:contain;display:block}
.kp-logo{display:block;min-width:0}
.kp-logo{text-decoration:none}
.kp-secure{display:inline-flex;align-items:center;gap:6px;font-size:12.5px;font-weight:600;color:#16a34a}
.kp-secure svg{width:15px;height:15px}
.kp-hero{text-align:center;padding:28px 26px 22px}
.kp-icon{width:72px;height:72px;margin:0 auto 14px;border-radius:50%;display:flex;align-items:center;justify-content:center}
.kp-icon svg{width:34px;height:34px;stroke-width:2.4}
.kp-hero--error .kp-icon{background:#fef2f2;color:var(--as-gold-text);box-shadow:0 0 0 8px #fef2f280}
.kp-hero--pending .kp-icon{background:#eff6ff;color:var(--as-gold-text);box-shadow:0 0 0 8px #eff6ff80}
.kp-hero--neutral .kp-icon{background:#f1f5f9;color:var(--as-gold-text);box-shadow:0 0 0 8px #f1f5f980}
.kp-hero h1{font-size:23px!important;font-weight:800;margin:0 0 6px!important;color:var(--as-heading)}
.kp-sub{margin:0 auto;color:#64748b;font-size:14.5px;max-width:380px;line-height:1.55}
.kp-spin{width:32px;height:32px;border-radius:50%;border:3px solid #ecdfb3;border-top-color:var(--as-gold);animation:kpspin .9s linear infinite}
@keyframes kpspin{to{transform:rotate(360deg)}}
.kp-body{padding:0 22px 22px}
.kp-amount{display:flex;align-items:center;justify-content:space-between;background:#f8fafc;border:1px solid #eef2f7;border-radius:14px;padding:14px 16px;margin-bottom:6px}
.kp-amount span{color:#64748b;font-size:13.5px}
.kp-amount strong{font-size:22px;font-weight:800;color:var(--as-heading);letter-spacing:-.2px}
.kp-rows{padding:4px 2px}
.kp-row{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:11px 0;border-bottom:1px dashed #e6ebf2;font-size:14px}
.kp-row:last-child{border-bottom:0}
.kp-row > span{color:#64748b}
.kp-row b{font-weight:600;color:var(--as-heading);text-align:right;min-width:0}
.kp-pill{font-style:normal;font-size:12px;font-weight:700;padding:4px 10px;border-radius:999px;display:inline-flex;align-items:center;gap:6px}
.kp-pill::before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor}
.kp-pill--error{background:#fef2f2;color:var(--as-gold-text)}
.kp-pill--pending{background:#eff6ff;color:var(--as-gold-text)}
.kp-pill--neutral{background:#f1f5f9;color:var(--as-gold-text)}
.kp-ref{display:inline-flex;align-items:center;gap:6px}
.kp-ref code{font:600 13px ui-monospace,SFMono-Regular,Menlo,monospace;background:#f1f5f9;padding:4px 8px;border-radius:6px;overflow-wrap:anywhere}
.kp-copy{width:30px;height:30px;padding:0!important;border-radius:8px!important;border:1px solid #e2e8f0!important;background:#fff!important;color:#64748b!important;display:inline-flex!important;align-items:center;justify-content:center;cursor:pointer;min-height:0!important;box-shadow:none!important}
.kp-copy svg{width:15px;height:15px}
.kp-copy .i-ok{display:none}
.kp-copy.ok{color:#16a34a!important;border-color:#bbf7d0!important}
.kp-copy.ok .i-ok{display:block}.kp-copy.ok .i-copy{display:none}
.kp-actions{display:flex;flex-direction:column;gap:10px;margin-top:18px}
.kp-btn{display:flex!important;align-items:center;justify-content:center;gap:10px;min-height:52px;border-radius:14px!important;font-size:15.5px;font-weight:700;text-decoration:none!important;transition:transform .12s,box-shadow .15s,background .15s;width:100%;margin:0!important;padding:0 18px!important}
.kp-btn--primary{background:linear-gradient(135deg,var(--as-chrome),var(--as-chrome-2))!important;color:#fff!important;border:0!important;box-shadow:0 10px 22px rgba(14, 14, 14, 0.25)}
.kp-btn--primary:hover{transform:translateY(-1px);box-shadow:0 14px 28px rgba(14, 14, 14, 0.32)}
.kp-btn--ghost{background:#fff!important;color:var(--as-heading)!important;border:1.5px solid #ecdfb3!important}
.kp-btn--ghost:hover{background:#f4f7fc!important;border-color:var(--as-gold)!important}
.kp-foot{display:flex;gap:8px;align-items:flex-start;background:#f8fafc;border-top:1px solid #eef2f7;padding:14px 22px;font-size:12.5px;color:#64748b;line-height:1.5}
.kp-foot svg{width:16px;height:16px;color:#16a34a;margin-top:1px}
.notice{border-radius:10px;margin:14px 0 0!important;font-size:13.5px}
@media (max-width:560px){main{margin:0!important;border-radius:0!important;min-height:100vh;border:0;max-width:none!important}.kp-hero h1{font-size:21px!important}.kp-amount strong{font-size:20px}}
</style>
@endsection