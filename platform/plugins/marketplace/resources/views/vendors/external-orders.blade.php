<div class="card mb-3" id="external-orders">
    <div class="card-header">
        <h3 class="card-title">External orders ({{ number_format($externalOrders->total()) }})</h3>
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter">
            <thead><tr><th>Order</th><th>Source reference</th><th>Amount</th><th>Payment</th><th>Created</th></tr></thead>
            <tbody>
            @forelse($externalOrders as $external)
                <tr>
                    <td><a href="{{ route('marketplace.external-orders.show', $external->reference) }}">{{ $external->order?->code ?? $external->reference }}</a></td>
                    <td>@include('plugins/marketplace::external-orders.source-link')</td>
                    <td>{{ $external->currency }} {{ number_format((float) $external->order?->amount, 2) }}</td>
                    <td>{{ str_replace('_', ' ', $external->paymentStatus()) }}</td>
                    <td>{{ $external->created_at }}</td>
                </tr>
            @empty
                <tr><td colspan="5">No external orders received for this vendor.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($externalOrders->hasPages())
        <div class="card-footer">{{ $externalOrders->fragment('external-orders')->links() }}</div>
    @endif
</div>
