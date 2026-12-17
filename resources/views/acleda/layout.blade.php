<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head><meta charset="utf-8">

<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
@yield('head')
<title>@yield('title', __('ACLEDA Payment')) | AlphaStarEcom</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f3f6fa;color:#172b45;font:16px/1.6 system-ui,-apple-system,Segoe UI,sans-serif}
main{max-width:560px;margin:7vh auto;padding:32px;background:#fff;border-radius:16px;box-shadow:0 8px 30px #172b4512}
.brand{font-weight:800;letter-spacing:.06em;color:#17365e}h1{font-size:24px;line-height:1.3;margin:18px 0 10px}
.muted{color:#617186}.notice{padding:12px 16px;background:#fff8e7;border-left:4px solid #d9a225;margin:18px 0}
dl{display:grid;grid-template-columns:110px 1fr;gap:10px;padding:18px 0;border-top:1px solid #e4eaf1;border-bottom:1px solid #e4eaf1}dt{color:#617186}dd{margin:0;overflow-wrap:anywhere}
button,.button{display:block;width:100%;padding:13px 18px;margin:10px 0;border:1px solid #cbd5e1;border-radius:8px;background:#fff;color:#17365e;text-decoration:none;text-align:center;font:inherit;cursor:pointer}
.primary{background:#17365e;color:#fff;border-color:#17365e}
.spinner{width:36px;height:36px;border:4px solid #dbe3ee;border-top-color:#17365e;border-radius:50%;animation:s 1s linear infinite;margin:20px auto}@keyframes s{to{transform:rotate(360deg)}}
@media(max-width:600px){main{margin:16px;padding:22px}}
</style>
</head>
<body><main>
<div class="brand">AlphaStarEcom</div>
@yield('content')
</main></body>
</html>
