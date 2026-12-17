@extends($isAdmin ? BaseHelper::getAdminMasterLayoutTemplate() : MarketplaceHelper::viewPath('vendor-dashboard.layouts.master'))
@section('content')
<div class="card"><div class="card-header"><h3 class="card-title">{{ $external->order->code }} — External order</h3></div>
<div class="card-body">
    <p><a href="{{ route($prefix . 'index') }}">Back to external orders</a></p>
@if($external->reconciliationRequired())
<p class="alert alert-warning">Payment received for a canceled order. Reconciliation or refund requires manual action. Do not fulfill this order.</p>
@endif
    <dl class="row">
        <dt class="col-sm-3">Vendor</dt><dd class="col-sm-9">{{ $external->store->name }}</dd>
        <dt class="col-sm-3">External reference</dt><dd class="col-sm-9">@include('plugins/marketplace::external-orders.source-link')</dd>
        <dt class="col-sm-3">Payment</dt><dd class="col-sm-9">{{ str_replace('_', ' ', $external->paymentStatus()) }}</dd>
        <dt class="col-sm-3">Order status</dt><dd class="col-sm-9">{{ $external->order->status->label() }}</dd>
        <dt class="col-sm-3">External contact</dt><dd class="col-sm-9">{{ $external->external_customer['name'] ?? '' }} {{ $external->external_customer['email'] ?? '' }} {{ $external->external_customer['phone'] ?? '' }}</dd>
    </dl>
    <table class="table"><thead><tr><th>Item</th><th>Reference</th><th>Quantity</th><th>Unit price</th><th>Total</th></tr></thead><tbody>
    @foreach($external->order->products as $item)<tr><td>{{ $item->product_name }}</td><td>{{ $item->options['external_item_id'] ?? '' }}</td>
        <td>{{ $item->qty }}</td><td>{{ number_format((float) $item->price, 2) }}</td><td>{{ number_format($item->price * $item->qty, 2) }}</td></tr>@endforeach
    </tbody></table>
    <p>Subtotal: {{ $external->currency }} {{ number_format((float) $external->order->sub_total, 2) }}</p>
    <p>External tax: {{ number_format((float) $external->order->tax_amount, 2) }} · Shipping: {{ number_format((float) $external->order->shipping_amount, 2) }}</p>
    <h3>Total: {{ $external->currency }} {{ number_format((float) $external->order->amount, 2) }}</h3>
    <p>{{ $external->order->description }}</p>
    @if($external->order->payment_id)
        <p>Payment reference: {{ $external->order->payment->charge_id }}</p>
        @if($external->order->is_finished)
        <a class="btn btn-outline-primary" href="{{ route($isAdmin ? 'orders.edit' : 'marketplace.vendor.orders.edit', $external->order_id) }}">Process order</a>
        @endif
    @elseif($external->order->is_finished || (string) $external->order->status === 'canceled')
        <p>This order is closed.</p>
    @elseif($gatewayAvailable)
        <form method="post" action="{{ route($prefix . 'pay', $external->reference) }}">@csrf
            <p>Continue to ACLEDA to pay this order inside AlphaStarEcom. Sandbox mode transfers no real money.</p>
            <button class="btn btn-primary" type="submit">Pay with ACLEDA</button>
        </form>
    @else
        <p class="alert alert-info">ACLEDA payment is unavailable. Configure the enabled sandbox or bank gateway in payment settings.</p>
    @endif
    @if($external->payment_actor)<p class="text-muted mt-3">Last payment started by {{ $external->payment_actor['type'] }} #{{ $external->payment_actor['id'] }}.</p>@endif
</div></div>
@endsection
