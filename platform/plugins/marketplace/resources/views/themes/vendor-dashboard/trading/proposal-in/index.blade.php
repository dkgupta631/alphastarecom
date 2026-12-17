@extends(MarketplaceHelper::viewPath('vendor-dashboard.layouts.master'))

@section('content')
<div>
            {{-- Filter Panel --}}
            <div class="card mb-3">
                <div class="card-body">
                    <form method="GET" action="{{ route('marketplace.vendor.trading.proposal-in.index') }}">
                        <div class="row g-2">
                            <div class="col-md-2">
                                <label class="form-label fw-semibold small">Proposal No</label>
                                <input type="text" name="proposal_no" class="form-control form-control-sm" value="{{ request('proposal_no') }}">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold small">Supplier Name</label>
                                <input type="text" name="supplier" class="form-control form-control-sm" value="{{ request('supplier') }}">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold small">Supplier Country</label>
                                <input type="text" name="supplier_country" class="form-control form-control-sm" value="{{ request('supplier_country') }}">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold small">Status</label>
                                <select name="status" class="form-select form-select-sm">
                                    <option value="">---Select---</option>
                                    @foreach($statuses as $val => $label)
                                        <option value="{{ $val }}" @selected(request('status') == $val)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold small">Financing Status</label>
                                <select name="trade_financing_status" class="form-select form-select-sm">
                                    <option value="">---Select---</option>
                                    @foreach($financingStatuses as $val => $label)
                                        <option value="{{ $val }}" @selected(request('trade_financing_status') == $val)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold small">Proposal Date From</label>
                                <input type="date" name="date_from" class="form-control form-control-sm" value="{{ request('date_from') }}">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold small">Proposal Date To</label>
                                <input type="date" name="date_to" class="form-control form-control-sm" value="{{ request('date_to') }}">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold small">Closing Date</label>
                                <input type="date" name="closing_date" class="form-control form-control-sm" value="{{ request('closing_date') }}">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold small">Currency</label>
                                <input type="text" name="currency" class="form-control form-control-sm" placeholder="e.g. USD" value="{{ request('currency') }}">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold small">Application No</label>
                                <input type="text" name="application_number" class="form-control form-control-sm" value="{{ request('application_number') }}">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold small">Amount Range (≤)</label>
                                <input type="number" name="amount_range" class="form-control form-control-sm" value="{{ request('amount_range') }}">
                            </div>
                            <div class="col-md-12 mt-2 d-flex gap-2">
                                <button type="submit" class="btn btn-primary btn-sm px-4">Search</button>
                                <a href="{{ route('marketplace.vendor.trading.proposal-in.index') }}" class="btn btn-secondary btn-sm px-4">Reset</a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Listing --}}
            <div class="card">
                <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <h5 class="mb-0">Proposal In Listing</h5>
                    <div class="d-flex gap-2 align-items-center flex-wrap">
                        <a href="{{ route('marketplace.vendor.trading.proposal-in.index') }}?export=excel&{{ http_build_query(request()->except('page')) }}" class="btn btn-warning btn-sm">Export Excel</a>
                        <a href="{{ route('marketplace.vendor.trading.proposal-in.index') }}?export=pdf&{{ http_build_query(request()->except('page')) }}" class="btn btn-warning btn-sm">Export PDF</a>
                        <form class="d-flex gap-1 mb-0" method="GET" action="{{ route('marketplace.vendor.trading.proposal-in.index') }}">
                            @foreach(request()->except(['search','page']) as $k => $v)
                                <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                            @endforeach
                            <input type="text" name="search" class="form-control form-control-sm" placeholder="Search..." value="{{ request('search') }}" style="width:180px">
                            <button class="btn btn-primary btn-sm">Search</button>
                        </form>
                        <a href="{{ route('marketplace.vendor.trading.proposal-in.create') }}" class="btn btn-success btn-sm">
                            <i class="ti ti-plus me-1"></i> New Proposal
                        </a>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Proposal No</th>
                                    <th>Proposal Date</th>
                                    <th>Int. Supplier</th>
                                    <th>Supplier Country</th>
                                    <th>Customer</th>
                                    <th>Currency</th>
                                    <th class="text-end">ISC Cost</th>
                                    <th class="text-end">Our Cost</th>
                                    <th class="text-end">Total Value</th>
                                    <th>Expiry Date</th>
                                    <th>Status</th>
                                    <th>Financing Status</th>
                                    <th>Application No</th>
                                    <th>Created Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($proposals as $proposal)
                                    <tr>
                                        <td class="fw-semibold">{{ $proposal->proposal_no }}</td>
                                        <td>{{ $proposal->proposal_date?->format('d-M-Y') }}</td>
                                        <td>{{ $proposal->supplier_name }}</td>
                                        <td>{{ $proposal->supplier_country }}</td>
                                        <td>{{ $proposal->customer_name }}</td>
                                        <td>{{ $proposal->currency }}</td>
                                        <td class="text-end">{{ $proposal->currency }} {{ number_format($proposal->isc_cost, 2) }}</td>
                                        <td class="text-end">{{ $proposal->currency }} {{ number_format($proposal->our_cost, 2) }}</td>
                                        <td class="text-end">{{ $proposal->currency }} {{ number_format($proposal->total_amount, 2) }}</td>
                                        <td>{{ $proposal->closing_date?->format('d-M-Y') }}</td>
                                        <td>
                                            @php
                                                $badge = match($proposal->status) {
                                                    'approved' => 'success',
                                                    'rejected' => 'danger',
                                                    'pending' => 'warning',
                                                    'closed','expired' => 'secondary',
                                                    default => 'info',
                                                };
                                            @endphp
                                            <span class="badge bg-{{ $badge }}">{{ ucfirst($proposal->status) }}</span>
                                        </td>
                                        <td>
                                            @php
                                                $fBadge = match($proposal->trade_financing_status) {
                                                    'approved','disbursed','completed' => 'success',
                                                    'rejected' => 'danger',
                                                    'submitted','under_review' => 'warning',
                                                    'docs_required' => 'info',
                                                    default => 'secondary',
                                                };
                                            @endphp
                                            <span class="badge bg-{{ $fBadge }}">{{ $financingStatuses[$proposal->trade_financing_status] ?? $proposal->trade_financing_status }}</span>
                                        </td>
                                        <td>{{ $proposal->application_number ?? '—' }}</td>
                                        <td>{{ $proposal->created_at?->format('d-M-Y') }}</td>
                                        <td>
                                            <div class="d-flex gap-1">
                                                <a href="{{ route('marketplace.vendor.trading.proposal-in.edit', $proposal->id) }}" class="btn btn-xs btn-outline-primary" title="Edit">
                                                    <i class="ti ti-edit"></i>
                                                </a>
                                                @if($proposal->status === 'draft')
                                                    <button type="button" class="btn btn-xs btn-outline-danger btn-delete-proposal"
                                                        data-url="{{ route('marketplace.vendor.trading.proposal-in.destroy', $proposal->id) }}"
                                                        title="Delete">
                                                        <i class="ti ti-trash"></i>
                                                    </button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="15" class="text-center text-muted py-4">No proposals found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if($proposals->hasPages())
                        <div class="p-3">{{ $proposals->links() }}</div>
                    @endif
                </div>
            </div>
</div>
<script>
document.querySelectorAll('.btn-delete-proposal').forEach(function(btn) {
    btn.addEventListener('click', function() {
        if (!confirm('Delete this proposal?')) return;
        fetch(btn.dataset.url, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json',
            }
        }).then(r => r.json()).then(d => {
            if (d.error) { alert(d.message); return; }
            btn.closest('tr').remove();
        });
    });
});
</script>
@endsection
