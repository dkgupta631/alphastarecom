@php
    $status = strtoupper((string) ($state['status'] ?? 'PENDING'));
    $isPaid = $status === 'PAID';
    $isPending = $status === 'PENDING';
    $currency = (string) ($state['currency'] ?? 'USD');
    $amount = number_format((float) ($state['amount'] ?? 0), $currency === 'KHR' ? 0 : 2);
    $method = ($state['channel'] ?? 'card') === 'khqr' ? 'KHQR' : 'ACLEDA Pay (Card)';
    $seconds = 5;
    try {
        $logo = function_exists('theme_option') && theme_option('logo') ? \RvMedia::getImageUrl(theme_option('logo')) : null;
    } catch (\Throwable $e) {
        $logo = null;
    }
    $title = $isPaid ? 'Thank you! Payment successful' : ($isPending ? 'Waiting for payment confirmation...' : 'Payment failed');
@endphp
<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8">

<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
@if ($isPending)
<meta http-equiv="refresh" content="6">
@else
<meta http-equiv="refresh" content="{{ $seconds }};url={{ $returnUrl }}">
@endif
<title>{{ $isPaid ? 'Payment successful' : ($isPending ? 'Payment status' : 'Payment failed') }} · AlphaStarEcom</title>
<style>
*{box-sizing:border-box}
body{margin:0;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif;background:#eef2f9;color:#0f172a;min-height:100vh;display:flex;align-items:flex-start;justify-content:center;padding:48px 16px}
.card{width:100%;max-width:560px;background:#fff;border-radius:20px;box-shadow:0 20px 50px rgba(15,23,42,.08);overflow:hidden}
.head{display:flex;justify-content:space-between;align-items:center;padding:20px 28px;border-bottom:1px solid #eef1f6}
.head img{height:44px}.head b{font-size:22px;color:#0b2a6b}
.secure{color:#16a34a;font-weight:600;font-size:14px}
.body{padding:32px 28px 28px;text-align:center}
.icon{width:96px;height:96px;margin:0 auto 20px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:46px;font-weight:700}
.ok{background:#dcfce7;color:#16a34a}.bad{background:#fee2e2;color:#dc2626}.wait{background:#eff6ff}
.spin{width:40px;height:40px;border:4px solid #bfdbfe;border-top-color:#2563eb;border-radius:50%;animation:s 1s linear infinite}
@keyframes s{to{transform:rotate(360deg)}}
h1{font-size:24px;margin:0 0 8px}
.msg{color:#64748b;margin:0 0 24px;line-height:1.5}
.amount{display:flex;justify-content:space-between;align-items:center;background:#f8fafc;border-radius:14px;padding:18px 20px;margin-bottom:8px}
.amount span{color:#64748b}.amount strong{font-size:24px}
.row{display:flex;justify-content:space-between;align-items:center;padding:14px 2px;border-bottom:1px solid #eef1f6;font-size:15px;gap:12px}
.row span{color:#64748b}.row code{background:#f1f5f9;padding:4px 8px;border-radius:6px;font-size:13px;word-break:break-all}
.badge{padding:4px 12px;border-radius:999px;font-size:14px;font-weight:600}
.b-ok{background:#dcfce7;color:#15803d}.b-bad{background:#fee2e2;color:#b91c1c}.b-wait{background:#dbeafe;color:#1d4ed8}
.count{margin:24px 0 16px;color:#334155}
.btn{display:block;width:100%;padding:16px;border-radius:12px;background:#0b2a6b;color:#fff;text-decoration:none;font-weight:600;font-size:16px}
</style>
</head>
<body>
<div class="card">
    <div class="head">
        <a href="{{ url('/') }}">@if ($logo)<img src="{{ $logo }}" alt="AlphaStarEcom">@else<b>AlphaStarEcom</b>@endif</a>
        <span class="secure">&#128274; Secure payment</span>
    </div>
    <div class="body">
        @if ($isPaid)
            <div class="icon ok">&#10003;</div>
        @elseif ($isPending)
            <div class="icon wait"><div class="spin"></div></div>
        @else
            <div class="icon bad">&#10005;</div>
        @endif
        <h1>{{ $title }}</h1>
        <p class="msg">
            @if ($isPaid)
                Your payment has been received. Thank you for your purchase.
            @elseif ($isPending)
                We are checking with ACLEDA. This page refreshes automatically &mdash; please do not pay again.
            @else
                Your payment was not completed. No money has been taken. You can try again from the merchant.
            @endif
        </p>
        <div class="amount"><span>Amount</span><strong>{{ $currency }} {{ $amount }}</strong></div>
        <div class="row"><span>Payment method</span><b>{{ $method }}</b></div>
        <div class="row"><span>Status</span>
            <span class="badge {{ $isPaid ? 'b-ok' : ($isPending ? 'b-wait' : 'b-bad') }}">{{ $isPaid ? 'Paid' : ($isPending ? 'Pending' : ucfirst(strtolower($status))) }}</span>
        </div>
        <div class="row"><span>Reference</span><code>{{ $state['reference'] ?? '' }}</code></div>
        @if (! $isPending)
            <p class="count">Redirecting you back in <b id="sec">{{ $seconds }}</b> seconds&hellip;</p>
            <a class="btn" href="{{ $returnUrl }}" rel="noreferrer">Return now</a>
        @endif
    </div>
</div>
@if (! $isPending)
<script>
(function () {
    var left = {{ $seconds }}, el = document.getElementById('sec'), to = @json($returnUrl);
    var t = setInterval(function () {
        left -= 1;
        if (el) { el.textContent = Math.max(left, 0); }
        if (left <= 0) { clearInterval(t); window.location.replace(to); }
    }, 1000);
})();
</script>
@endif
</body>
</html>
