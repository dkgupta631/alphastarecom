<?php defined('VIPP') || exit; ?>
<section class="grid-2 even">
  <div class="card">
    <div class="card-head"><h2>Account</h2><span class="pill success"><?= icon('shield', 14) ?> VIP</span></div>
    <div class="card-body">
      <dl class="kv">
        <dt>Name</dt><dd><?= e($me['name'] ?: '—') ?></dd>
        <dt>Email</dt><dd><?= e($me['email']) ?></dd>
        <dt>Phone</dt><dd><?= e($me['phone'] ?? '—') ?: '—' ?></dd>
        <dt>Customer since</dt><dd><?= ($d = from_db($me['created_at'] ?? null)) ? e($d->format('d M Y')) : '—' ?></dd>
        <dt>Signed in</dt><dd><?= e((new DateTimeImmutable('@' . (int) ($_SESSION['vipp_login_at'] ?? time())))->setTimezone(tz_display())->format('d M Y h:i A')) ?></dd>
      </dl>
      <p class="muted sm">To update your name or phone, sign in at <a href="<?= e(cfg('site_url')) ?>" target="_blank" rel="noopener"><?= e(preg_replace('#^https?://#', '', cfg('site_url'))) ?></a>.</p>
    </div>
  </div>
  <div class="card">
    <div class="card-head"><h2>Change password</h2></div>
    <div class="card-body">
      <?php if ($msg): ?><div class="alert ok"><?= e($msg) ?></div><?php endif; ?>
      <?php if ($err): ?><div class="alert err"><?= e($err) ?></div><?php endif; ?>
      <form method="post" class="form">
        <?= csrf_field() ?>
        <label>Current password<span class="pw-wrap"><input type="password" name="current_password" required autocomplete="current-password"><button type="button" class="pw-eye" aria-label="Show password" title="Show password" onclick="var i=this.previousElementSibling,s=i.type==='password';i.type=s?'text':'password';this.classList.toggle('on',s);this.setAttribute('aria-label',s?'Hide password':'Show password');this.title=s?'Hide password':'Show password'"><?= icon('eye', 18) ?><svg class="ic off" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 19c-6.5 0-10-7-10-7a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c6.5 0 10 7 10 7a18.5 18.5 0 0 1-2.16 3.19M14.12 14.12a3 3 0 1 1-4.24-4.24M1 1l22 22"/></svg></button></span></label>
        <label>New password<span class="pw-wrap"><input type="password" name="password" required minlength="8" autocomplete="new-password"><button type="button" class="pw-eye" aria-label="Show password" title="Show password" onclick="var i=this.previousElementSibling,s=i.type==='password';i.type=s?'text':'password';this.classList.toggle('on',s);this.setAttribute('aria-label',s?'Hide password':'Show password');this.title=s?'Hide password':'Show password'"><?= icon('eye', 18) ?><svg class="ic off" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 19c-6.5 0-10-7-10-7a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c6.5 0 10 7 10 7a18.5 18.5 0 0 1-2.16 3.19M14.12 14.12a3 3 0 1 1-4.24-4.24M1 1l22 22"/></svg></button></span></label>
        <label>Confirm new password<span class="pw-wrap"><input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"><button type="button" class="pw-eye" aria-label="Show password" title="Show password" onclick="var i=this.previousElementSibling,s=i.type==='password';i.type=s?'text':'password';this.classList.toggle('on',s);this.setAttribute('aria-label',s?'Hide password':'Show password');this.title=s?'Hide password':'Show password'"><?= icon('eye', 18) ?><svg class="ic off" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 19c-6.5 0-10-7-10-7a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c6.5 0 10 7 10 7a18.5 18.5 0 0 1-2.16 3.19M14.12 14.12a3 3 0 1 1-4.24-4.24M1 1l22 22"/></svg></button></span></label>
        <p class="muted sm">This is the same password you use on <?= e(cfg('brand_name')) ?>.</p>
        <button class="btn primary" type="submit"><?= icon('lock', 16) ?> Update password</button>
      </form>
    </div>
  </div>
</section>