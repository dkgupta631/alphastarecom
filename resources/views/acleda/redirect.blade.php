@include('acleda::_locale')
@extends('acleda::layout')
@section('title', __('Opening ACLEDA'))
@section('content')
<h1>{{ __('Opening ACLEDA secure payment…') }}</h1>
<p class="muted">{{ ($session->context['channel'] ?? 'khqr') === 'card' ? __('Pay with your card (Visa / Mastercard / ACLEDA).') : __('Scan the KHQR with Bakong or any bank app.') }}</p>
<div class="spinner" role="status" aria-label="{{ __('Loading') }}"></div>
<dl>
    <dt>{{ __('Amount') }}</dt><dd><strong>{{ $session->currency }} {{ number_format((float) $session->amount, 2) }}</strong></dd>
    <dt>{{ __('Reference') }}</dt><dd>{{ $session->bank_session['txid'] ?? $session->reference }}</dd>
</dl>
<form id="acleda-xpay-form" action="{{ $action }}" method="post">
    @foreach ($fields as $name => $value)
        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
    @endforeach
    <button type="submit" class="primary">{{ __('Continue to ACLEDA') }}</button>
</form>
<script>document.getElementById('acleda-xpay-form').submit();</script>
@endsection
