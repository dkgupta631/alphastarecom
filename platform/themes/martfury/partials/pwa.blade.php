{{-- AlphaStarEcom installable app: registers the service worker and offers "Install app" on Android (Chrome, Edge, Samsung Internet). --}}
<div class="kbz-install" id="kbz-install" hidden role="dialog" aria-label="{{ __('Install app') }}">
    <img src="{{ url('pwa/icon-192.png') }}" alt="" width="40" height="40">
    <div class="kbz-install__text">
        <strong>{{ __('Install the AlphaStarEcom app') }}</strong>
        <span>{{ __('Faster shopping, right from your home screen') }}</span>
    </div>
    <button type="button" class="kbz-install__btn" data-kbz-install="accept">{{ __('Install') }}</button>
    <button type="button" class="kbz-install__close" data-kbz-install="dismiss" aria-label="{{ __('Close') }}">&times;</button>
</div>

<style>
    .kbz-install{position:fixed;left:12px;right:12px;bottom:calc(76px + env(safe-area-inset-bottom));z-index:100002;display:flex;align-items:center;gap:10px;padding:10px 10px 10px 12px;background:#fff;border-radius:16px;box-shadow:0 8px 28px rgba(14, 14, 14, 0.22);font-size:13px;line-height:1.3}
    .kbz-install[hidden]{display:none}
    .kbz-install img{border-radius:10px;flex:none}
    .kbz-install__text{flex:1;min-width:0;display:flex;flex-direction:column}
    .kbz-install__text strong{color:var(--as-heading);font-size:14px}
    .kbz-install__text span{color:#6b7280;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
    .kbz-install__btn{flex:none;height:38px;padding:0 16px;border:0;border-radius:10px;background:var(--as-chrome);color:#fff;font-weight:700}
    .kbz-install__close{flex:none;width:32px;height:32px;border:0;border-radius:50%;background:#f3f5f9;color:#6b7280;font-size:20px;line-height:1}
    body.kbz-has-buybar .kbz-install{bottom:calc(84px + env(safe-area-inset-bottom))}
    @media (min-width:1200px){.kbz-install{left:auto;right:24px;bottom:24px;max-width:380px}}
</style>

<script>
(function () {
    'use strict';
    if (!('serviceWorker' in navigator)) return;

    window.addEventListener('load', function () {
        navigator.serviceWorker.register(@json(url('sw.js')), { scope: '/' }).catch(function () {});
    });

    var KEY = 'kbz-install-dismissed-at';
    var WAIT_DAYS = 14;
    var box = document.getElementById('kbz-install');
    var deferred = null;

    function recentlyDismissed() {
        try {
            var t = parseInt(localStorage.getItem(KEY) || '0', 10);
            return t && (Date.now() - t) < WAIT_DAYS * 864e5;
        } catch (e) {
            return false;
        }
    }

    function remember() {
        try { localStorage.setItem(KEY, String(Date.now())); } catch (e) {}
    }

    // Wait until the cookie notice is gone so the two bars never stack.
    function showWhenClear(tries) {
        if (!deferred || tries > 90) return;
        if (document.querySelector('.js-site-notice.site-notice--visible')) {
            setTimeout(function () { showWhenClear(tries + 1); }, 2000);
            return;
        }
        box.hidden = false;
    }

    window.addEventListener('beforeinstallprompt', function (e) {
        e.preventDefault();
        deferred = e;
        if (box && !recentlyDismissed()) {
            setTimeout(function () { showWhenClear(0); }, 4000);
        }
    });

    window.addEventListener('appinstalled', function () {
        deferred = null;
        if (box) box.hidden = true;
    });

    if (box) {
        box.addEventListener('click', function (e) {
            var action = e.target.closest('[data-kbz-install]');
            if (!action) return;
            box.hidden = true;
            if (action.getAttribute('data-kbz-install') === 'accept' && deferred) {
                deferred.prompt();
                deferred.userChoice.finally(function () { deferred = null; });
            } else {
                remember();
            }
        });
    }
})();
</script>
