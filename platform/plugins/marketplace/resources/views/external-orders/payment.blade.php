<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="referrer" content="no-referrer"><title>AlphaStarEcom order payment</title>
<style>body{font:16px system-ui;background:#f5f7fa;color:var(--as-heading);margin:0;padding:32px 16px}main{max-width:650px;margin:auto;background:white;padding:28px;border-radius:12px;box-shadow:0 5px 25px rgba(14, 14, 14, 0.07)}table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:12px 0;border-bottom:1px solid #eee}button,a.button{display:inline-block;background:var(--as-gold);color:white;padding:12px 18px;border:0;border-radius:6px;text-decoration:none;cursor:pointer;font:inherit}form{display:inline-block;margin:12px 8px 12px 0}.muted{color:#65748a}.status{padding:14px;background:#eef4ff;border-radius:6px}</style></head>
<body><main><p class="muted">AlphaStarEcom · {{ $external->store->name }}</p><h1>{{ $statusOnly ? 'Payment status' : 'Review and pay' }}</h1>
<p>Order {{ $external->order->code }} · {{ $external->external_order_id }}</p>
<p class="status">Payment: <strong>{{ str_replace('_', ' ', $paymentStatus) }}</strong></p>
@if($external->reconciliationRequired())
<p class="alert alert-warning">Payment received for a canceled order. Reconciliation or refund requires manual action. Do not fulfill this order.</p>
@endif
<table><thead><tr><th>Item</th><th>Qty</th><th>Total</th></tr></thead><tbody>
@foreach($external->order->products as $item)<tr><td>{{ $item->product_name }}</td><td>{{ $item->qty }}</td><td>{{ number_format($item->price * $item->qty, 2) }}</td></tr>@endforeach
</tbody></table><p>Tax: {{ number_format((float)$external->order->tax_amount, 2) }} · Shipping: {{ number_format((float)$external->order->shipping_amount, 2) }}</p>
<h2>{{ $external->currency }} {{ number_format((float)$external->order->amount, 2) }}</h2>
@if(!$statusOnly && $external->require_customer_login)
<p>Paying as {{ auth('customer')->user()->name }}. Confirming payment links this order to your AlphaStarEcom account.</p>
@endif
@if(!$statusOnly && in_array($paymentStatus, ['awaiting_payment','failed','cancelled','expired']) && !$external->order->is_finished && (string)$external->order->status !== 'canceled')
<form action="{{ $startUrl }}" method="post">@csrf<button type="submit">Continue to ACLEDA</button></form>
@elseif(!$statusOnly && $paymentStatus === 'pending')
<form action="{{ $startUrl }}" method="post">@csrf<button type="submit">Resume payment</button></form>
@endif
@if($paymentStatus === 'pending')<p>Confirmation may take a moment. Check status before trying another payment.</p>@endif
<form action="{{ $refreshUrl }}" method="post">@csrf<button type="submit">Check payment status</button></form>
<p><a href="{{ $returnUrl }}">Return to vendor</a></p>
@if($external->order->payment?->exists)<p>Payment reference: {{ $external->order->payment->charge_id }}</p>@endif
<p class="muted">This private link expires. Request a fresh link from the vendor if needed.</p>
</main></body></html>
