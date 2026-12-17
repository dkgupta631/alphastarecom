<?php defined('VIPP') || exit; require_once __DIR__ . '/icons.php'; ?><!doctype html>
<html lang="en">
<head><meta charset="utf-8">

<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Sign in · <?= e(cfg('portal_title')) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('vipp.css')) ?>">
<link rel="icon" href="<?= e(cfg('site_url')) ?>/favicon.ico">
</head>
<body class="login-page">
<main class="login-card">
  <section class="login-hero">
    <div class="login-logo"><?php if (cfg('logo_url')): ?><img src="<?= e(cfg('logo_url')) ?>" alt="<?= e(cfg('brand_name')) ?>"><?php else: ?><?= logo_html() ?><?php endif; ?></div>
    <h1><?= nl2br(e(cfg('login_headline', "Global payments,\none secure platform."))) ?></h1>
    <p><?= e(cfg('login_text', 'Accept deposits and track every transaction across all your gateways in real time.')) ?></p>
    <ul class="login-feats">
      <li><span><?= icon('shield', 18) ?></span>Bank-grade security &amp; encryption</li>
      <li><span><svg class="ic" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15 15 0 0 1 0 20M12 2a15 15 0 0 0 0 20"/></svg></span>Multi-currency, multi-gateway</li>
      <li><span><svg class="ic" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="m7 15 4-4 3 3 6-6"/></svg></span>Live dashboards &amp; reports</li>
    </ul>
    <div class="login-badges">
      <?php foreach (cfg('login_badges', ['VISA', 'MASTERCARD', 'KHQR']) as $b): ?><span><?= e($b) ?></span><?php endforeach; ?>
    </div>
  </section>

  <section class="login-form-side">
    <form method="post" action="<?= e(base_url('/login')) ?>" novalidate>
      <h2>Welcome back</h2>
      <p class="login-sub">Sign in to your account to continue.</p>
      <?php if (!empty($error)): ?><div class="alert err"><?= icon('x', 16) ?> <?= e($error) ?></div><?php endif; ?>
      <?php if (!empty($notice)): ?><div class="alert ok"><?= icon('check', 16) ?> <?= e($notice) ?></div><?php endif; ?>
      <?= csrf_field() ?>
      <label class="lf"><span>Email</span>
        <div class="lf-in"><?= icon('mail', 17) ?><input type="email" name="email" value="<?= e($old ?? '') ?>" placeholder="Email address" required autocomplete="email" autocapitalize="none" spellcheck="false" autofocus></div>
      </label>
      <label class="lf"><span>Password</span>
        <div class="lf-in"><?= icon('lock', 17) ?><input type="password" name="password" id="pw" placeholder="Password" required autocomplete="current-password">
          <button type="button" class="eye" onclick="var p=document.getElementById('pw');p.type=p.type==='password'?'text':'password'" aria-label="Show password"><?= icon('eye', 18) ?></button></div>
      </label>
      <button class="login-btn" type="submit">Sign In <svg width="34" height="14" viewBox="0 0 34 14" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M1 7h31M26 1l6 6-6 6"/></svg></button>
      <p class="login-foot">Secure sign-in · Authorized users only</p>
    </form>
  </section>
</main>
</body>
</html>