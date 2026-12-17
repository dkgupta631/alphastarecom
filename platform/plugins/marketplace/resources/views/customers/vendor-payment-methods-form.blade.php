@php
    $store = auth('customer')->user()->store ?? null;
    $vpm = $store ? ($store->vendor_payment_methods ?? []) : [];

    $cod = $vpm['cod'] ?? [];
    $bankTransferQr = $vpm['bank_transfer_qr'] ?? [];
    $bakong = $vpm['bakong'] ?? [];

    $codEnabled = (bool) ($cod['enabled'] ?? false);
    $bankTransferQrEnabled = (bool) ($bankTransferQr['enabled'] ?? false);
    $bakongEnabled = (bool) ($bakong['enabled'] ?? false);

    $bankAccountNumber = $bankTransferQr['account_number'] ?? '';
    $bankQrCode = $bankTransferQr['qr_code'] ?? '';
@endphp

<x-core::tab.pane id="tab_vendor_payment_methods">
    <form
        method="POST"
        action="{{ route('marketplace.vendor.settings.post.payment-methods') }}"
        enctype="multipart/form-data"
        id="vendor-payment-methods-form"
    >
        @csrf

        <h5 class="mb-4">{{ __('Payment Methods') }}</h5>
        <p class="text-muted mb-4">{{ __('Control which payment methods customers can use to pay you. Your settings override the global payment methods.') }}</p>

        {{-- COD --}}
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-1">
                            <x-core::icon name="ti ti-cash" class="me-1" />
                            {{ __('Cash on Delivery (COD)') }}
                        </h6>
                        <small class="text-muted">{{ __('Customers pay in cash upon delivery or pickup.') }}</small>
                    </div>
                    <div class="form-check form-switch">
                        <input
                            class="form-check-input"
                            type="checkbox"
                            id="vendor_pm_cod_enabled"
                            name="vendor_payment_methods[cod][enabled]"
                            value="1"
                            @checked($codEnabled)
                        >
                        <label class="form-check-label" for="vendor_pm_cod_enabled">
                            {{ $codEnabled ? __('Active') : __('Inactive') }}
                        </label>
                    </div>
                </div>
            </div>
        </div>

        {{-- Bank Transfer with QR --}}
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h6 class="mb-1">
                            <x-core::icon name="ti ti-qrcode" class="me-1" />
                            {{ __('Bank Transfer with QR Code') }}
                        </h6>
                        <small class="text-muted">{{ __('Customers scan your QR code or use your account number to transfer payment.') }}</small>
                    </div>
                    <div class="form-check form-switch">
                        <input
                            class="form-check-input"
                            type="checkbox"
                            id="vendor_pm_bank_transfer_qr_enabled"
                            name="vendor_payment_methods[bank_transfer_qr][enabled]"
                            value="1"
                            @checked($bankTransferQrEnabled)
                            data-toggle-target="#bank-transfer-qr-fields"
                        >
                        <label class="form-check-label" for="vendor_pm_bank_transfer_qr_enabled">
                            {{ $bankTransferQrEnabled ? __('Active') : __('Inactive') }}
                        </label>
                    </div>
                </div>

                <div id="bank-transfer-qr-fields" @style(['display: none' => !$bankTransferQrEnabled])>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label required" for="bank_transfer_qr_account_number">
                                {{ __('Account Number') }}
                            </label>
                            <input
                                type="text"
                                class="form-control"
                                id="bank_transfer_qr_account_number"
                                name="vendor_payment_methods[bank_transfer_qr][account_number]"
                                value="{{ old('vendor_payment_methods.bank_transfer_qr.account_number', $bankAccountNumber) }}"
                                placeholder="{{ __('Enter your bank account number') }}"
                            >
                            <small class="text-muted">{{ __('Required. Customers will use this to make payments.') }}</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label required" for="qr_code_upload">
                                {{ __('QR Code Image') }}
                            </label>
                            <input
                                type="file"
                                class="form-control"
                                id="qr_code_upload"
                                name="qr_code_upload"
                                accept=".jpg,.jpeg,.png"
                            >
                            <small class="text-muted">{{ __('Required. Upload your bank QR code image (jpg, jpeg, png).') }}</small>
                            @if ($bankQrCode)
                                <div class="mt-2">
                                    <img
                                        src="{{ RvMedia::getImageUrl($bankQrCode, null, false) }}"
                                        alt="{{ __('Current QR Code') }}"
                                        class="img-thumbnail"
                                        style="max-width: 120px; max-height: 120px;"
                                    >
                                    <input type="hidden" name="vendor_payment_methods[bank_transfer_qr][qr_code]" value="{{ $bankQrCode }}">
                                    <p class="small text-success mt-1">
                                        <x-core::icon name="ti ti-check" class="me-1" />
                                        {{ __('QR code uploaded') }}
                                    </p>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Bakong --}}
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-1">
                            <x-core::icon name="ti ti-building-bank" class="me-1" />
                            {{ __('Bakong Transfer') }}
                        </h6>
                        <small class="text-muted">{{ __('Customers pay via Bakong and upload payment proof.') }}</small>
                    </div>
                    <div class="form-check form-switch">
                        <input
                            class="form-check-input"
                            type="checkbox"
                            id="vendor_pm_bakong_enabled"
                            name="vendor_payment_methods[bakong][enabled]"
                            value="1"
                            @checked($bakongEnabled)
                        >
                        <label class="form-check-label" for="vendor_pm_bakong_enabled">
                            {{ $bakongEnabled ? __('Active') : __('Inactive') }}
                        </label>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end mt-3">
            <x-core::button type="submit" color="info">
                {{ __('Save Payment Methods') }}
            </x-core::button>
        </div>
    </form>
</x-core::tab.pane>

@push('footer')
<script>
(function () {
    'use strict';

    function toggleBankTransferQrFields() {
        var checkbox = document.getElementById('vendor_pm_bank_transfer_qr_enabled');
        var fields = document.getElementById('bank-transfer-qr-fields');
        if (!checkbox || !fields) return;
        fields.style.display = checkbox.checked ? '' : 'none';
    }

    document.addEventListener('DOMContentLoaded', function () {
        var bankCheckbox = document.getElementById('vendor_pm_bank_transfer_qr_enabled');
        if (bankCheckbox) {
            bankCheckbox.addEventListener('change', function () {
                toggleBankTransferQrFields();
                var label = bankCheckbox.nextElementSibling;
                if (label) label.textContent = bankCheckbox.checked ? '{{ __("Active") }}' : '{{ __("Inactive") }}';
            });
        }

        // Update COD label on change
        var codCheckbox = document.getElementById('vendor_pm_cod_enabled');
        if (codCheckbox) {
            codCheckbox.addEventListener('change', function () {
                var label = codCheckbox.nextElementSibling;
                if (label) label.textContent = codCheckbox.checked ? '{{ __("Active") }}' : '{{ __("Inactive") }}';
            });
        }

        // Update Bakong label on change
        var bakongCheckbox = document.getElementById('vendor_pm_bakong_enabled');
        if (bakongCheckbox) {
            bakongCheckbox.addEventListener('change', function () {
                var label = bakongCheckbox.nextElementSibling;
                if (label) label.textContent = bakongCheckbox.checked ? '{{ __("Active") }}' : '{{ __("Inactive") }}';
            });
        }
    });
})();
</script>
@endpush
