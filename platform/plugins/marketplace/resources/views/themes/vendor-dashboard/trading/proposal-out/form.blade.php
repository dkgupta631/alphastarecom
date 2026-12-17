@extends(MarketplaceHelper::viewPath('vendor-dashboard.layouts.master'))

@section('content')
@php
    $isEdit = isset($proposal);
    $action = $isEdit
        ? route('marketplace.vendor.trading.proposal-out.update', $proposal->id)
        : route('marketplace.vendor.trading.proposal-out.store');
@endphp

<form method="POST" action="{{ $action }}" enctype="multipart/form-data">
    @csrf
    @if($isEdit) @method('PUT') @endif

    <div class="row row-cards">
        <div class="col-md-8">

            <x-core::card class="mb-3">
                <x-core::card.header>
                    <x-core::card.title>{{ __('Proposal Information') }}</x-core::card.title>
                </x-core::card.header>
                <x-core::card.body>
                    <div class="row g-3">
                        @if($isEdit)
                            <div class="col-md-4">
                                <label class="form-label">{{ __('Proposal No') }}</label>
                                <input type="text" class="form-control bg-light" value="{{ $proposal->proposal_no }}" readonly>
                            </div>
                        @endif
                        <div class="col-md-4">
                            <label class="form-label required">{{ __('Proposal Date') }}</label>
                            <input type="date" name="proposal_date"
                                class="form-control @error('proposal_date') is-invalid @enderror"
                                value="{{ old('proposal_date', isset($proposal) ? $proposal->proposal_date?->format('Y-m-d') : date('Y-m-d')) }}"
                                max="{{ date('Y-m-d') }}" required>
                            @error('proposal_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label required">{{ __('Closing Date') }}</label>
                            <input type="date" name="closing_date"
                                class="form-control @error('closing_date') is-invalid @enderror"
                                value="{{ old('closing_date', isset($proposal) ? $proposal->closing_date?->format('Y-m-d') : '') }}" required>
                            @error('closing_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label class="form-label required">{{ __('Subject') }}</label>
                            <input type="text" name="subject"
                                class="form-control @error('subject') is-invalid @enderror"
                                value="{{ old('subject', $proposal->subject ?? '') }}" required>
                            @error('subject')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label class="form-label required">{{ __('Description') }}</label>
                            <textarea name="description" rows="4"
                                class="form-control @error('description') is-invalid @enderror" required>{{ old('description', $proposal->description ?? '') }}</textarea>
                            @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </x-core::card.body>
            </x-core::card>

            <x-core::card class="mb-3">
                <x-core::card.header>
                    <x-core::card.title>{{ __('International Supplier') }}</x-core::card.title>
                </x-core::card.header>
                <x-core::card.body>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label required">{{ __('Supplier Name') }}</label>
                            <input type="text" name="supplier_name"
                                class="form-control @error('supplier_name') is-invalid @enderror"
                                value="{{ old('supplier_name', $proposal->supplier_name ?? '') }}" required>
                            @error('supplier_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label required">{{ __('Supplier Email') }}</label>
                            <input type="email" name="supplier_email"
                                class="form-control @error('supplier_email') is-invalid @enderror"
                                value="{{ old('supplier_email', $proposal->supplier_email ?? '') }}" required>
                            @error('supplier_email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ __('Supplier Contact Person') }}</label>
                            <input type="text" name="supplier_contact_person" class="form-control"
                                value="{{ old('supplier_contact_person', $proposal->supplier_contact_person ?? '') }}">
                        </div>
                    </div>
                </x-core::card.body>
            </x-core::card>

            <x-core::card class="mb-3">
                <x-core::card.header>
                    <x-core::card.title>{{ __('Proposal To (Customer)') }}</x-core::card.title>
                </x-core::card.header>
                <x-core::card.body>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label required">{{ __('Customer Name') }}</label>
                            <input type="text" name="customer_name"
                                class="form-control @error('customer_name') is-invalid @enderror"
                                value="{{ old('customer_name', $proposal->customer_name ?? '') }}" required>
                            @error('customer_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label required">{{ __('Customer Email') }}</label>
                            <input type="email" name="customer_email"
                                class="form-control @error('customer_email') is-invalid @enderror"
                                value="{{ old('customer_email', $proposal->customer_email ?? '') }}" required>
                            @error('customer_email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ __('Customer Contact Person') }}</label>
                            <input type="text" name="customer_contact_person" class="form-control"
                                value="{{ old('customer_contact_person', $proposal->customer_contact_person ?? '') }}">
                        </div>
                    </div>
                </x-core::card.body>
            </x-core::card>

            <x-core::card class="mb-3">
                <x-core::card.header>
                    <x-core::card.title>{{ __('Attach Documents') }}</x-core::card.title>
                </x-core::card.header>
                <x-core::card.body>
                    @if($isEdit && isset($documents) && $documents->isNotEmpty())
                        <p class="fw-semibold small mb-2">{{ __('Existing Documents') }}</p>
                        <div class="table-responsive mb-3">
                            <table class="table table-sm">
                                <thead><tr><th>{{ __('File') }}</th><th>{{ __('Description') }}</th><th>{{ __('Uploaded') }}</th><th></th></tr></thead>
                                <tbody>
                                    @foreach($documents as $doc)
                                        <tr>
                                            <td><a href="{{ Storage::url($doc->file_path) }}" target="_blank">{{ $doc->file_name }}</a></td>
                                            <td>{{ $doc->description }}</td>
                                            <td>{{ $doc->created_at?->format('d-M-Y') }}</td>
                                            <td>
                                                <button type="button" class="btn btn-sm btn-outline-danger btn-del-doc"
                                                    data-url="{{ route('marketplace.vendor.trading.proposal-out.delete-document', $doc->id) }}">
                                                    <x-core::icon name="ti ti-trash" />
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                    <div id="doc-rows">
                        <div class="row g-2 mb-2 doc-row">
                            <div class="col-md-5">
                                <input type="file" name="documents[]" class="form-control form-control-sm" accept=".pdf,.doc,.docx,.xls,.xlsx">
                            </div>
                            <div class="col-md-5">
                                <input type="text" name="document_descriptions[]" class="form-control form-control-sm" placeholder="{{ __('Description') }}">
                            </div>
                            <div class="col-md-2">
                                <button type="button" class="btn btn-success btn-sm w-100" onclick="addDocRow()">+</button>
                            </div>
                        </div>
                    </div>
                    <p class="text-muted small mt-2">{{ __('Allowed: PDF, DOC, DOCX, XLS, XLSX — max 20MB each') }}</p>
                </x-core::card.body>
            </x-core::card>

        </div>

        <div class="col-md-4">
            <x-core::card class="mb-3">
                <x-core::card.header>
                    <x-core::card.title>{{ __('Status & Costs') }}</x-core::card.title>
                </x-core::card.header>
                <x-core::card.body>
                    <div class="mb-3">
                        <label class="form-label required">{{ __('Status') }}</label>
                        <select name="status" class="form-select @error('status') is-invalid @enderror" required>
                            @foreach($statuses as $val => $label)
                                <option value="{{ $val }}" @selected(old('status', $proposal->status ?? 'draft') == $val)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label required">{{ __('Currency') }}</label>
                        <select name="currency" class="form-select @error('currency') is-invalid @enderror" required>
                            @foreach($currencies as $c)
                                <option value="{{ $c }}" @selected(old('currency', $proposal->currency ?? 'MYR') == $c)>{{ $c }}</option>
                            @endforeach
                        </select>
                        @error('currency')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label required">{{ __('ISC Cost') }}</label>
                        <input type="number" step="0.01" min="0.01" name="isc_cost" id="isc_cost"
                            class="form-control @error('isc_cost') is-invalid @enderror"
                            value="{{ old('isc_cost', $proposal->isc_cost ?? '') }}" required oninput="calcTotal()">
                        @error('isc_cost')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label required">{{ __('Our Cost / Margin') }}</label>
                        <input type="number" step="0.01" min="0" name="our_cost" id="our_cost"
                            class="form-control @error('our_cost') is-invalid @enderror"
                            value="{{ old('our_cost', $proposal->our_cost ?? '') }}" required oninput="calcTotal()">
                        @error('our_cost')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">{{ __('Total Amount (Auto)') }}</label>
                        <input type="text" id="total_amount_display" class="form-control bg-light fw-bold" readonly
                            value="{{ isset($proposal) ? number_format($proposal->total_amount, 2) : '0.00' }}">
                        <div class="form-text">{{ __('ISC Cost + Our Cost') }}</div>
                    </div>
                </x-core::card.body>
            </x-core::card>

            <x-core::card class="mb-3">
                <x-core::card.header>
                    <x-core::card.title>{{ __('Remarks') }}</x-core::card.title>
                </x-core::card.header>
                <x-core::card.body>
                    <div class="mb-3">
                        <label class="form-label">{{ __('Internal Remarks') }}</label>
                        <textarea name="internal_remarks" rows="3" class="form-control">{{ old('internal_remarks', $proposal->internal_remarks ?? '') }}</textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">{{ __('Approval Remarks') }}</label>
                        <textarea name="approval_remarks" rows="3" class="form-control">{{ old('approval_remarks', $proposal->approval_remarks ?? '') }}</textarea>
                    </div>
                </x-core::card.body>
            </x-core::card>

            <x-core::card>
                <x-core::card.body>
                    <div class="d-flex gap-2">
                        <x-core::button type="submit" color="primary" icon="ti ti-device-floppy">
                            {{ $isEdit ? __('Update Proposal') : __('Create Proposal') }}
                        </x-core::button>
                        <x-core::button tag="a" :href="route('marketplace.vendor.trading.proposal-out.index')" color="secondary">
                            {{ __('Cancel') }}
                        </x-core::button>
                    </div>
                </x-core::card.body>
            </x-core::card>
        </div>
    </div>
</form>

<script>
function calcTotal() {
    const isc = parseFloat(document.getElementById('isc_cost').value) || 0;
    const our = parseFloat(document.getElementById('our_cost').value) || 0;
    document.getElementById('total_amount_display').value = (isc + our).toFixed(2);
}
function addDocRow() {
    const row = document.querySelector('.doc-row').cloneNode(true);
    row.querySelectorAll('input').forEach(i => i.value = '');
    const btn = row.querySelector('button');
    btn.textContent = '−';
    btn.className = 'btn btn-danger btn-sm w-100';
    btn.setAttribute('onclick', 'this.closest(".doc-row").remove()');
    document.getElementById('doc-rows').appendChild(row);
}
document.querySelectorAll('.btn-del-doc').forEach(function(btn) {
    btn.addEventListener('click', function() {
        if (!confirm('Remove this document?')) return;
        fetch(btn.dataset.url, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json',
            }
        }).then(r => r.json()).then(() => btn.closest('tr').remove());
    });
});
</script>
@endsection
