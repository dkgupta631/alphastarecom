<?php
defined('VIPP') || exit;
require_once __DIR__ . '/icons.php';
$nav = [
    'dashboard'    => ['/dashboard', 'Dashboard', 'dashboard'],
    'transactions' => ['/dashboard/transactions', 'Transactions', 'list'],
    'report'       => ['/dashboard/report', 'Summary Report', 'chart'],
    'profile'      => ['/dashboard/profile', 'My Account', 'user'],
];
$name = trim((string) ($me['name'] ?? '')) ?: (string) $me['email'];
$initials = strtoupper(mb_substr(preg_replace('/[^\p{L}\p{N} ]/u', '', $name), 0, 1) ?: 'V');
?><!doctype html>
<html lang="en">
<head><meta charset="utf-8">

<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#062364">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="<?= e(cfg('portal_title')) ?>">
<link rel="manifest" href="<?= e(base_url('/assets/manifest.json')) ?>">
<link rel="apple-touch-icon" href="/storage/general/favicon.png">
<meta name="robots" content="noindex,nofollow">
<title><?= e($title) ?> · <?= e(cfg('portal_title')) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('vipp.css')) ?>">
<link rel="icon" href="<?= e(cfg('site_url')) ?>/favicon.ico">
</head>
<body data-page="<?= e($page) ?>">
<div class="shell">
  <aside class="sidebar" id="sidebar">
    <a class="brand" href="<?= e(base_url('/dashboard')) ?>"><?= logo_html() ?></a>
    <div class="brand-sub"><?= icon('shield', 14) ?> <?= e(cfg('portal_title')) ?></div>
    <nav class="nav">
      <?php foreach ($nav as $key => [$href, $label, $ic]): ?>
        <a href="<?= e(base_url($href)) ?>" class="nav-link<?= $page === $key ? ' active' : '' ?>"><?= icon($ic, 18) ?><span><?= e($label) ?></span><?php if ($key === 'transactions'): ?><b class="nav-badge" id="navToday" title="Today's transactions" hidden>0</b><?php endif; ?></a>
      <?php endforeach; ?>
      <form method="post" action="<?= e(base_url('/logout')) ?>" class="nav-form">
        <?= csrf_field() ?>
        <button type="submit" class="nav-link logout"><?= icon('logout', 18) ?><span>Logout</span></button>
      </form>
    </nav>
    <div class="side-foot">
      <div class="live-card">
        <span class="live-dot"></span>
        <div><b>Live tracking</b><small>Updates every <?= (int) cfg('live_interval', 5) ?>s</small></div>
      </div>
    </div>
  </aside>
  <div class="backdrop" id="backdrop"></div>

  <div class="main">
    <header class="topbar">
      <button class="icon-btn ghost" id="menuBtn" aria-label="Menu"><?= icon('menu', 22) ?></button>
      <div class="app-title"><?= e($title) ?></div>
      <div class="live-pill" id="livePill" title="Real-time connection"><span class="live-dot"></span><span id="liveText">Live</span><span class="sync" id="syncTime"></span></div>
      <div class="top-actions">
        <button class="icon-btn" id="soundBtn" aria-label="Sound alerts" title="Sound alerts"><span class="on"><?= icon('sound', 19) ?></span><span class="off"><?= icon('mute', 19) ?></span></button>
        <div class="dd">
          <button class="icon-btn" id="bellBtn" aria-label="Notifications"><?= icon('bell', 19) ?><span class="badge" id="bellCount" hidden>0</span></button>
          <div class="dd-menu notif" id="bellMenu">
            <div class="dd-head">Recent activity <button class="link-btn" id="markRead">Mark all read</button></div>
            <div id="notifList" class="notif-list"><div class="empty sm">No activity yet</div></div>
            <a class="dd-foot" href="<?= e(base_url('/dashboard/transactions')) ?>">View all transactions</a>
          </div>
        </div>
        <div class="dd">
          <button class="user-btn" id="userBtn">
            <span class="avatar"><?= e($initials) ?></span>
            <span class="who"><b><?= e(mb_strimwidth($name, 0, 22, '…')) ?></b></span>
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m6 9 6 6 6-6"/></svg>
          </button>
          <div class="dd-menu user" id="userMenu">
            <div class="dd-user"><b><?= e($name) ?></b><small><?= e($me['email']) ?></small></div>
            <a href="<?= e(base_url('/dashboard/profile')) ?>"><?= icon('user', 16) ?> My Account</a>
            <a href="<?= e(cfg('site_url')) ?>" target="_blank" rel="noopener"><?= icon('eye', 16) ?> Visit <?= e(cfg('brand_name')) ?></a>
            <form method="post" action="<?= e(base_url('/logout')) ?>"><?= csrf_field() ?><button type="submit"><?= icon('logout', 16) ?> Logout</button></form>
          </div>
        </div>
      </div>
    </header>

    <main class="content">
      <div class="page-head">
        <h1><?= e($title) ?></h1>
        <div class="crumb"><span><?= e(cfg('brand_name')) ?></span><i>/</i><b><?= e($title) ?></b></div>
      </div>
      <?php require $content; ?>
    </main>
    <footer class="foot">© <?= date('Y') ?> <?= e(cfg('portal_title')) ?> · Times shown in <?= e(cfg('display_timezone')) ?></footer>
    <nav class="bottom-nav" aria-label="Main">
  <?php foreach ($nav as $key => [$href, $label, $ic]): ?>
    <a href="<?= e(base_url($href)) ?>" class="bn-item<?= $page === $key ? ' active' : '' ?>"><span class="bn-ic"><?= icon($ic, 21) ?></span><span class="bn-label"><?= e($key === 'report' ? 'Report' : ($key === 'profile' ? 'Account' : $label)) ?></span><?php if ($key === 'transactions'): ?><b class="bn-badge" id="navTodayM" hidden>0</b><?php endif; ?></a>
  <?php endforeach; ?>
</nav>
  </div>
</div>

<div class="modal" id="txModal" aria-hidden="true">
  <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="txModalTitle">
    <div class="modal-head"><h3 id="txModalTitle">Transaction details</h3><button class="icon-btn ghost" data-close aria-label="Close"><?= icon('close', 20) ?></button></div>
    <div class="modal-body" id="txModalBody"></div>
  </div>
</div>
<div class="toasts" id="toasts"></div>

<script>window.VIPP = <?= json_encode([
    'base'     => base_url(''),
    'interval' => max(3, (int) cfg('live_interval', 5)) * 1000,
    'csrf'     => csrf_token(),
    'cid'      => (int) $me['id'],
    'currency' => cfg('default_currency', 'USD'),
], JSON_UNESCAPED_SLASHES) ?>;</script>
<script src="<?= e(asset('chart.umd.min.js')) ?>" defer></script>
<script src="<?= e(asset('vipp.js')) ?>" defer></script>
</body>
</html>