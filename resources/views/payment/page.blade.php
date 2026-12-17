<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $selectedLanguage ?? 'en') }}">
<head><meta charset="utf-8">

<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Secure Payment · AlphaStarEcom</title>
<style>
:root{--navy:#0b2a5b;--navy2:#123c80;--blue:#1d4ed8;--line:#dde2ea;--muted:#6b7280;--bg:#eef2f7;--text:#111827}
*{box-sizing:border-box}
body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:16px;font-family:Inter,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;color:var(--text);background:linear-gradient(180deg,var(--navy) 0,var(--navy2) 230px,var(--bg) 230px)}
.card{width:100%;max-width:620px;background:#fff;border-radius:16px;box-shadow:0 22px 50px rgba(11,42,91,.18)}
.head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:14px 24px;border-bottom:1px solid #eef0f4}
.brand{display:flex;align-items:center;text-decoration:none}
.brand img{height:36px;width:auto;display:block}
.brand b{font-size:22px;color:var(--navy);letter-spacing:-.3px}
.secure{display:inline-flex;align-items:center;gap:6px;font-size:12px;font-weight:600;color:#047857;background:#ecfdf5;border:1px solid #a7f3d0;padding:5px 11px;border-radius:999px}
.body{padding:20px 24px 18px}
.title{display:flex;align-items:flex-end;justify-content:space-between;gap:12px;margin-bottom:16px}
h1{font-size:19px;margin:0;letter-spacing:-.2px}
.sub{color:var(--muted);font-size:13px;margin:3px 0 0}
.ref{font-size:11px;color:var(--muted);text-align:right;text-transform:uppercase;letter-spacing:.4px}
.ref code{display:block;font:600 13px ui-monospace,Menlo,Consolas,monospace;color:var(--text);margin-top:2px;text-transform:none;letter-spacing:0}
.grid{display:grid;grid-template-columns:1fr 1fr;gap:12px 14px}
label{display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:5px}
.field{position:relative;min-width:0}
.field.full{grid-column:1/-1}
input,select,.lang-btn{width:100%;height:42px;padding:0 12px;border:1px solid var(--line);border-radius:9px;font-size:14px;color:var(--text);background:#fff;font-family:inherit}
input:focus,select:focus,.lang-btn:focus{outline:none;border-color:var(--blue);box-shadow:0 0 0 3px rgba(29,78,216,.14)}
input.amount{font-weight:700;font-size:16px}
.has-err input,.has-err select,.has-err .lang-btn{border-color:#f87171}
.err{color:#dc2626;font-size:11.5px;margin-top:3px}
.alert{padding:9px 12px;border-radius:8px;margin-bottom:14px;font-size:13px;background:#fef2f2;color:#991b1b;border:1px solid #fecaca}
.lang-btn{display:flex;align-items:center;gap:10px;cursor:pointer;text-align:left}
.lang-btn .lang-name{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.lang-btn .chev{margin-left:auto;flex:none;color:var(--muted);transition:transform .15s}
.lang.open .chev{transform:rotate(180deg)}
.flag-box{display:inline-flex;align-items:center;justify-content:center;width:24px;height:16px;flex:none;border-radius:3px;overflow:hidden;box-shadow:0 0 0 1px rgba(0,0,0,.08);background:#f3f4f6}
.flag-box svg,.flag-box img{width:24px!important;height:16px!important;display:block;object-fit:cover}
.lang-list{position:absolute;left:0;right:0;top:calc(100% + 6px);margin:0;padding:6px;list-style:none;background:#fff;border:1px solid var(--line);border-radius:10px;box-shadow:0 16px 36px rgba(15,23,42,.18);max-height:260px;overflow:auto;z-index:50;display:none}
.lang.open .lang-list{display:block}
.lang-list li{display:flex;align-items:center;gap:10px;padding:8px 10px;border-radius:7px;font-size:14px;cursor:pointer}
.lang-list li:hover,.lang-list li.active{background:#eff4ff}
.lang-list li[aria-selected="true"]{font-weight:600;color:var(--blue)}
.lang-list li[aria-selected="true"]::after{content:"✓";margin-left:auto}
button.pay{margin-top:18px;width:100%;height:46px;border:0;border-radius:10px;background:var(--navy);color:#fff;font-size:15px;font-weight:600;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:8px;font-family:inherit}
button.pay:hover{background:var(--navy2)}
button.pay:disabled{opacity:.85;cursor:wait}
.btn-spin{display:none;width:17px;height:17px;border:3px solid rgba(255,255,255,.4);border-top-color:#fff;border-radius:50%;animation:spin .8s linear infinite}
button.loading .btn-spin{display:inline-block}
button.loading .lock{display:none}
.foot{display:flex;align-items:center;justify-content:center;gap:6px;font-size:11.5px;color:var(--muted);margin-top:12px}
.pp-overlay{position:fixed;inset:0;background:rgba(238,242,247,.85);backdrop-filter:blur(2px);display:none;align-items:center;justify-content:center;z-index:999}
.pp-overlay.show{display:flex}
.pp-box{background:#fff;border-radius:14px;box-shadow:0 10px 30px rgba(15,23,42,.12);padding:26px 30px;text-align:center;max-width:320px;margin:0 16px}
.pp-ring{width:44px;height:44px;border:4px solid #dbe4ff;border-top-color:var(--navy);border-radius:50%;animation:spin .9s linear infinite;margin:0 auto 14px}
.pp-box b{display:block;font-size:16px;margin-bottom:4px}
.pp-box span{color:var(--muted);font-size:13px}
@keyframes spin{to{transform:rotate(360deg)}}
@media(max-width:560px){.grid{grid-template-columns:1fr}.title{flex-direction:column;align-items:flex-start}.ref{text-align:left}.head{padding:12px 16px}.body{padding:16px}.secure span{display:none}}
</style>
</head>
<body>
@php
    $languages = $languages ?? [];
    $currentLang = (string) old('language', $selectedLanguage ?? '');
    if (! isset($languages[$currentLang])) { $currentLang = (string) array_key_first($languages); }
    $current = $languages[$currentLang] ?? ['name' => '', 'flag' => ''];
@endphp
<div class="card">
<div class="head">
<a class="brand" href="{{ url('/') }}">@if (! empty($logo))<img src="{{ $logo }}" alt="AlphaStarEcom">@else<b>AlphaStarEcom</b>@endif</a>
<span class="secure"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg><span>Secure payment</span></span>
</div>
<div class="body">
<div class="title">
<div><h1>Payment details</h1><p class="sub">Check your details and continue to checkout.</p></div>
<div class="ref">Reference<code>{{ $reference }}</code></div>
</div>
@error('reference')<div class="alert">{{ $message }}</div>@enderror

<form id="pp-form" method="POST" action="{{ route('payment.page.submit') }}" novalidate>
@csrf
<input type="hidden" name="reference" value="{{ $reference }}">
<div class="grid">
<div class="field @error('amount') has-err @enderror">
<label for="amount">Amount</label>
<input id="amount" class="amount" name="amount" type="number" step="0.01" min="0.01" value="{{ old('amount', $prefill['amount'] ?? '') }}" placeholder="0.00" required>
@error('amount')<div class="err">{{ $message }}</div>@enderror
</div>
<div class="field lang @error('language') has-err @enderror" id="lang">
<label id="lang-label">Language</label>
<input type="hidden" name="language" id="language" value="{{ $currentLang }}">
<button type="button" class="lang-btn" id="lang-btn" aria-haspopup="listbox" aria-expanded="false" aria-labelledby="lang-label lang-btn">
<span class="flag-box" id="lang-flag">{!! $current['flag'] !!}</span>
<span class="lang-name" id="lang-name">{{ $current['name'] }}</span>
<svg class="chev" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
</button>
<ul class="lang-list" id="lang-list" role="listbox" tabindex="-1" aria-labelledby="lang-label">
@foreach ($languages as $code => $lang)
<li role="option" data-value="{{ $code }}" aria-selected="{{ $code === $currentLang ? 'true' : 'false' }}"><span class="flag-box">{!! $lang['flag'] !!}</span><span class="lang-name">{{ $lang['name'] }}</span></li>
@endforeach
</ul>
@error('language')<div class="err">{{ $message }}</div>@enderror
</div>
<div class="field @error('name') has-err @enderror">
<label for="name">Full name</label>
<input id="name" name="name" value="{{ old('name', $prefill['name'] ?? '') }}" autocomplete="name" required>
@error('name')<div class="err">{{ $message }}</div>@enderror
</div>
<div class="field @error('mobile') has-err @enderror">
<label for="mobile">Mobile</label>
<input id="mobile" name="mobile" type="tel" value="{{ old('mobile', $prefill['mobile'] ?? '') }}" autocomplete="tel" required>
@error('mobile')<div class="err">{{ $message }}</div>@enderror
</div>
<div class="field @error('email') has-err @enderror">
<label for="email">Email</label>
<input id="email" name="email" type="email" value="{{ old('email', $prefill['email'] ?? '') }}" autocomplete="email" required>
@error('email')<div class="err">{{ $message }}</div>@enderror
</div>
<div class="field @error('callbackurl') has-err @enderror">
<label for="callbackurl">Callback URL</label>
<input id="callbackurl" name="callbackurl" type="url" value="{{ old('callbackurl', $prefill['callbackurl'] ?? '') }}" placeholder="https://example.com/callback" required>
@error('callbackurl')<div class="err">{{ $message }}</div>@enderror
</div>
<div class="field full @error('channel') has-err @enderror">
    <label for="channel">Payment method</label>
    @php $currentChannel = old('channel', $prefill['channel'] ?? '') ?: 'card'; @endphp
    <select id="channel" name="channel">
        <option value="khqr" @selected($currentChannel === 'khqr')>KHQR Payment (Bakong / bank apps)</option>
        <option value="card" @selected($currentChannel === 'card')>ACLEDA Pay (card / ACLEDA mobile)</option>
    </select>
    @error('channel')<div class="err">{{ $message }}</div>@enderror
</div>
</div>
<button type="submit" class="pay" id="pp-submit"><span class="btn-spin"></span><svg class="lock" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg><span class="btn-text">Continue to checkout</span></button>
</form>
<div class="foot"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>Your details are encrypted and processed securely by AlphaStarEcom.</div>
</div>
</div>

<div class="pp-overlay" id="pp-overlay" role="status" aria-live="polite">
<div class="pp-box">
<div class="pp-ring"></div>
<b>Processing your payment…</b>
<span>Preparing your order and secure checkout. Please don't close or refresh this page.</span>
</div>
</div>
<script>
(function () {
    // ---- Language dropdown with flags
    var box = document.getElementById('lang'), btn = document.getElementById('lang-btn'),
        list = document.getElementById('lang-list'), input = document.getElementById('language');
    if (box && btn && list && input) {
        var items = Array.prototype.slice.call(list.querySelectorAll('li'));
        var active = -1;
        function setActive(i) {
            items.forEach(function (li) { li.classList.remove('active'); });
            active = Math.max(0, Math.min(items.length - 1, i));
            if (items[active]) { items[active].classList.add('active'); items[active].scrollIntoView({block: 'nearest'}); }
        }
        function open() {
            box.classList.add('open'); btn.setAttribute('aria-expanded', 'true');
            var sel = items.findIndex(function (li) { return li.getAttribute('aria-selected') === 'true'; });
            setActive(sel < 0 ? 0 : sel); list.focus();
        }
        function close(focus) { box.classList.remove('open'); btn.setAttribute('aria-expanded', 'false'); if (focus) btn.focus(); }
        function choose(li) {
            items.forEach(function (x) { x.setAttribute('aria-selected', x === li ? 'true' : 'false'); });
            input.value = li.getAttribute('data-value');
            document.getElementById('lang-flag').innerHTML = li.querySelector('.flag-box').innerHTML;
            document.getElementById('lang-name').textContent = li.querySelector('.lang-name').textContent;
            close(true);
        }
        btn.addEventListener('click', function () { box.classList.contains('open') ? close(true) : open(); });
        btn.addEventListener('keydown', function (e) { if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); open(); } });
        items.forEach(function (li, i) {
            li.addEventListener('click', function () { choose(li); });
            li.addEventListener('mousemove', function () { if (active !== i) setActive(i); });
        });
        list.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown') { e.preventDefault(); setActive(active + 1); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); setActive(active - 1); }
            else if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); if (items[active]) choose(items[active]); }
            else if (e.key === 'Escape' || e.key === 'Tab') { close(e.key === 'Escape'); }
        });
        document.addEventListener('click', function (e) { if (!box.contains(e.target)) close(false); });
    }

    // ---- Submit loading state
    var form = document.getElementById('pp-form'), submit = document.getElementById('pp-submit');
    if (!form || !submit) return;
    var label = submit.querySelector('.btn-text').textContent;
    form.addEventListener('submit', function (e) {
        if (form.dataset.sending === '1') { e.preventDefault(); return; }
        form.dataset.sending = '1';
        submit.disabled = true;
        submit.classList.add('loading');
        submit.querySelector('.btn-text').textContent = 'Processing…';
        document.getElementById('pp-overlay').classList.add('show');
    });
    window.addEventListener('pageshow', function (e) {
        if (!e.persisted) return;
        form.dataset.sending = '';
        submit.disabled = false;
        submit.classList.remove('loading');
        submit.querySelector('.btn-text').textContent = label;
        document.getElementById('pp-overlay').classList.remove('show');
    });
})();
</script>
</body>
</html>