<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * VIP checkout (/checkoutt/{token}) opened from the pay link:
 * auto-clicks the checkout button once so the customer goes straight to payment.
 * Does not run again on the same checkout (e.g. after Back / cancelled payment)
 * and does not run when the page shows validation errors.
 */
class VipCheckoutAutoSubmit
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->isMethod('GET') || $response->getStatusCode() !== 200
            || $response instanceof StreamedResponse || $response instanceof BinaryFileResponse) {
            return $response;
        }

        $type = (string) $response->headers->get('Content-Type', '');
        if ($type !== '' && stripos($type, 'text/html') === false) {
            return $response;
        }

        $content = $response->getContent();
        if (! is_string($content) || ($pos = strripos($content, '</body>')) === false) {
            return $response;
        }

        // One auto-submit per VIP form submission (reference), not per checkout token:
        // the browser keeps the same checkout token for every pay link it opens.
        $ctx = session('payment_page');
        $reference = is_array($ctx) ? (string) ($ctx['reference'] ?? '') : '';
        $script = str_replace('__VIP_REF__', json_encode($reference), self::script());
        $response->setContent(substr($content, 0, $pos).$script.substr($content, $pos));
        $response->headers->remove('Content-Length');

        return $response;
    }

    protected static function script(): string
    {
        return <<<'HTML'
<style>#vip-autopay-overlay{position:fixed;inset:0;background:#ffffff;z-index:99999;display:flex;flex-direction:column;align-items:center;justify-content:center;font-family:inherit;font-size:16px;color:#1e293b}#vip-autopay-overlay span{width:42px;height:42px;border:4px solid #cbd5e1;border-top-color:#0f2a5c;border-radius:50%;animation:vipspin .8s linear infinite;margin-bottom:14px}@keyframes vipspin{to{transform:rotate(360deg)}}</style>
<script>
(function () {
    // One auto-submit per checkout token (language prefix ignored).
    // The flag is set only when the browser really leaves the page, so a click that
    // did nothing (page still loading shipping/delivery data) is retried.
    var key = 'vipAutoPay:' + location.pathname.replace(/^\/[a-z]{2}(-[a-z]{2})?\//i, '/') + ':' + __VIP_REF__;
    try { if (sessionStorage.getItem(key)) return; } catch (e) {}

    var overlay = document.createElement('div');
    overlay.id = 'vip-autopay-overlay';
    overlay.innerHTML = '<span></span><div>Redirecting to payment…</div>';
    document.body.appendChild(overlay);

    var leaving = false;
    function markDone() { leaving = true; try { sessionStorage.setItem(key, '1'); } catch (e) {} }
    window.addEventListener('beforeunload', markDone);
    window.addEventListener('pagehide', markDone);

    function visible(el) { return el && el.offsetParent !== null && el.textContent.trim() !== ''; }
    function stop() { if (overlay.parentNode) overlay.parentNode.removeChild(overlay); }
    function busy() {
        // jQuery AJAX still running (delivery type / shipping fee refresh) or button showing a spinner
        if (window.jQuery && window.jQuery.active > 0) return true;
        var form = document.getElementById('checkout-form');
        var btn = form && form.querySelector('.payment-checkout-btn');
        return !!(btn && (btn.disabled || btn.classList.contains('btn-disabled') || btn.querySelector('.spinner-border')));
    }

    var tries = 0, clicks = 0, idleSince = 0;
    function go() {
        if (leaving) return;
        tries++;
        // Validation errors on the page -> show the form, do not auto-submit
        var errors = document.querySelectorAll('.alert-danger, .invalid-feedback, .text-danger.error');
        for (var i = 0; i < errors.length; i++) { if (visible(errors[i])) { stop(); return; } }

        var form = document.getElementById('checkout-form');
        var btn = form && form.querySelector('.payment-checkout-btn');
        var pm = form && form.querySelector('input[name="payment_method"]:checked');

        if (!btn || !pm || busy()) {
            idleSince = 0;
            if (tries < 120) { setTimeout(go, 250); } else { stop(); }
            return;
        }
        // Page must stay idle for 800 ms before clicking
        if (!idleSince) { idleSince = Date.now(); }
        if (Date.now() - idleSince < 800) { setTimeout(go, 200); return; }

        clicks++;
        btn.click();
        idleSince = 0;
        // Still here after 6 s -> try again (max 3 clicks), then show the page
        setTimeout(function () {
            if (leaving) return;
            if (clicks < 3) { go(); } else { stop(); }
        }, 6000);
    }

    if (document.readyState === 'complete') { setTimeout(go, 500); }
    else { window.addEventListener('load', function () { setTimeout(go, 500); }); }
})();
</script>
HTML;
    }
}
