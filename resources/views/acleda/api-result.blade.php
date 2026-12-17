@extends('acleda::layout')
@section('title', 'Payment status')
@if ($tx->status === 'PENDING')
@section('head')<meta http-equiv="refresh" content="8;url={{ $checkUrl }}">@endsection
@endif
@section('content')
@php
    $st = $tx->status;
    $title = match ($st) {
        'PAID' => 'Payment successful',
        'FAILED' => 'Payment failed',
        'CANCELLED' => 'Payment cancelled',
        'EXPIRED' => 'Payment expired',
        default => 'Waiting for payment confirmation…',
    };
    $tone = $st === 'PAID' ? 'ok' : ($st === 'PENDING' ? 'pending' : 'error');
@endphp
<div class="ap">
    <div class="ap-icon ap-{{ $tone }}">
        @if ($tone === 'ok') &#10003; @elseif ($tone === 'pending') <span class="ap-spin"></span> @else &#10005; @endif
    </div>
    <h1>{{ $title }}</h1>
    <p class="ap-sub">
        @if ($st === 'PAID') Thank you. Your payment was confirmed by ACLEDA Bank.
        @elseif ($st === 'PENDING') We are checking with ACLEDA. This page refreshes automatically — please do not pay again.
        @else Your payment was not completed. Please return to the merchant and try again.
        @endif
    </p>
    <div class="ap-rows">
        <div><span>Amount</span><b>{{ $tx->currency }} {{ number_format((float) $tx->amount, 2) }}</b></div>
        <div><span>Reference</span><b>{{ $tx->reference }}</b></div>
        @if ($orders->isNotEmpty())<div><span>Order</span><b>{{ $orders->implode(', ') }}</b></div>@endif
        @if ($tx->bank_txid)<div><span>ACLEDA Txn</span><b>{{ $tx->bank_txid }}</b></div>@endif
        <div><span>Status</span><b>{{ ucfirst(strtolower($st)) }}</b></div>
    </div>
    @if ($st === 'PENDING')
        <a class="ap-btn" href="{{ $checkUrl }}">Check payment status</a>
    @else
        <a class="ap-btn" href="{{ url('/') }}">Continue to AlphaStarEcom</a>
    @endif
</div>
<style>
.ap{text-align:center;padding:28px 22px}
.ap-icon{width:72px;height:72px;margin:0 auto 14px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:34px;font-weight:800}
.ap-ok{background:#ecfdf5;color:#16a34a}.ap-error{background:#fef2f2;color:var(--as-gold-text)}.ap-pending{background:#eff6ff;color:var(--as-gold-text)}
.ap-spin{width:32px;height:32px;border-radius:50%;border:3px solid #ecdfb3;border-top-color:var(--as-gold);animation:apspin .9s linear infinite}
@keyframes apspin{to{transform:rotate(360deg)}}
.ap h1{font-size:23px;margin:0 0 6px}.ap-sub{color:#64748b;font-size:14.5px;margin:0 auto 16px;max-width:380px}
.ap-rows{text-align:left;border-top:1px dashed #e6ebf2;margin:10px 0 18px}
.ap-rows div{display:flex;justify-content:space-between;gap:12px;padding:10px 0;border-bottom:1px dashed #e6ebf2;font-size:14px}
.ap-rows span{color:#64748b}.ap-rows b{overflow-wrap:anywhere;text-align:right}
.ap-btn{display:flex;align-items:center;justify-content:center;min-height:50px;border-radius:14px;background:var(--as-chrome);color:#fff!important;font-weight:700;text-decoration:none}
</style>
@endsection