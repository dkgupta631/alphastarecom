@extends($isAdmin ? BaseHelper::getAdminMasterLayoutTemplate() : MarketplaceHelper::viewPath('vendor-dashboard.layouts.master'))
@section('content')
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">External orders</h3>
        <a class="btn btn-outline-primary" href="{{ route($prefix . 'keys') }}">Manage API keys</a>
    </div>
    <div class="card-body"><p>Orders imported from vendor websites and applications. Review and pay here; no customer login is required.</p></div>
    <div class="table-responsive"><table class="table table-vcenter">
        <thead><tr><th>Order</th><th>Vendor</th><th>Source reference</th><th>Amount</th><th>Payment</th><th>Created</th></tr></thead>
        <tbody>@forelse($orders as $external)
        <tr>
            <td><a href="{{ route($prefix . 'show', $external->reference) }}">{{ $external->order?->code ?? $external->reference }}</a></td>
            <td>{{ $external->store?->name }}</td><td>@include('plugins/marketplace::external-orders.source-link')</td>
            <td>{{ $external->currency }} {{ number_format((float) $external->order?->amount, 2) }}</td>
            <td>{{ str_replace('_', ' ', $external->paymentStatus()) }}</td><td>{{ $external->created_at }}</td>
        </tr>@empty<tr><td colspan="6">No external orders received yet.</td></tr>@endforelse</tbody>
    </table></div><div class="card-footer">{{ $orders->links() }}</div>
</div>
@endsection
