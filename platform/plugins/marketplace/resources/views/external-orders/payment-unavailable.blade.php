<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Payment temporarily unavailable</title>
    <style>
        body{margin:0;background:#f6f7f9;color:var(--as-heading);font:16px/1.6 system-ui,sans-serif;display:grid;min-height:100vh;place-items:center}
        main{max-width:480px;margin:24px;padding:32px;background:white;border:1px solid #e1e5eb;border-radius:12px}
        h1{font-size:24px;line-height:1.3}button{background:var(--as-gold);color:white;border:0;border-radius:6px;padding:12px 22px;font:inherit;cursor:pointer}a{color:var(--as-gold-text)}form{margin:24px 0}
    </style>
</head>
<body>
<main>
    <h1>Payment temporarily unavailable</h1>
    <p>We couldn’t start your payment because the payment service is currently unavailable.</p>
    <p>Your order has not been marked paid. If you already authorized a payment, check its status before trying again.</p>
    <form method="post" action="{{ $retryUrl }}">
        @csrf
        <button type="submit">Retry payment</button>
    </form>
    <a href="{{ $returnUrl }}">Return to website and check status</a>
</main>
</body>
</html>
