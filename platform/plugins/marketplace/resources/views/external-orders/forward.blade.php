<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Opening secure payment</title></head>
<body>
<p role="status">Opening secure payment…</p>
<form id="customer-payment-forward" action="{{ $startUrl }}" method="post">
    @csrf
    <noscript><button type="submit">Open secure payment</button></noscript>
</form>
<script>document.getElementById('customer-payment-forward').submit();</script>
</body></html>
