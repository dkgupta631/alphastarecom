<x-plugins-payment::payment-method name="acleda"
    label="ACLEDA (KHQR / Card)"
    description="Pay securely with KHQR or card on the ACLEDA payment page."
    paymentName="ACLEDA" :supportedCurrencies="\App\Services\Acleda\PaymentService::CURRENCIES">
    @if (! in_array(strtoupper((string) get_application_currency()?->title), \App\Services\Acleda\PaymentService::CURRENCIES, true))
        <p class="acleda-currency-note">{{ __('ACLEDA payments are made in US dollars (USD). You will be charged the order total in USD.') }}</p>
    @endif
</x-plugins-payment::payment-method>
