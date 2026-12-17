<div class="payment-page-change mx-3 mb-3 p-3 border border-warning rounded bg-warning-subtle">
    <h6 class="mb-2 text-warning-emphasis">{{ __('Payment Information') }}</h6>
    <div class="row mb-1">
        <div class="col-7"><span class="text-muted">{{ __('Product Total') }}:</span></div>
        <div class="col-5 text-end"><span>{{ format_price($ctx['product_total']) }}</span></div>
    </div>
    <div class="row mb-1">
        <div class="col-7"><span class="text-muted">{{ ! empty($ctx['support_charge']) ? __('Technical Support Charge') : __('Charge') }}:</span></div>
        <div class="col-5 text-end"><span class="fw-bold text-warning-emphasis">{{ format_price($ctx['change']) }}</span></div>
    </div>
    <div class="row pt-1 border-top mt-1">
        <div class="col-7"><span class="fw-bold">{{ __('Total Amount') }}:</span></div>
        <div class="col-5 text-end"><span class="fw-bold text-primary">{{ format_price($ctx['product_total'] + $ctx['change']) }}</span></div>
    </div>
</div>
<script>
    // /payment/page checkout: pre-select the channel chosen on the form (khqr = KHQR Payment, card = ACLEDA Pay); after AJAX refreshes keep the customer's own choice.
    (function () {
        var w = window;
        if (!w.__ppBound) {
            w.__ppBound = true;
            document.addEventListener('change', function (e) {
                if (e.isTrusted && e.target && e.target.classList && e.target.classList.contains('js-store-payment-method')) {
                    w.__ppChoice = e.target.id;
                }
            });
        }
        function apply() {
            var r = w.__ppChoice ? document.getElementById(w.__ppChoice) : null;
            if (!r) r = document.querySelector('.js-store-payment-method[value="acleda"][data-acleda-channel="{{ in_array($ctx['channel'] ?? '', ['khqr', 'card'], true) ? $ctx['channel'] : 'card' }}"]');
            if (!r) return;
            r.checked = true;
            var g = document.getElementById('checkout-global-payment-method');
            if (g) g.value = r.value;
            var ch = document.getElementById('checkout-acleda-channel');
            if (ch && r.value === 'acleda') ch.value = r.dataset.acledaChannel || 'khqr';
            document.querySelectorAll('.payment_collapse_wrap').forEach(function (el) { el.classList.remove('show', 'active'); });
            var item = r.closest('.list-group-item') || r.closest('.payment-method-item');
            var wrap = item ? item.querySelector('.payment_collapse_wrap') : null;
            if (wrap) wrap.classList.add('show');
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function () { setTimeout(apply, 0); });
        } else {
            setTimeout(apply, 0);
        }
    })();
</script>