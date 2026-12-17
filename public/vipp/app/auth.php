<?php
defined('VIPP') || exit;

/* ---------------------------------------------------------------- throttling (file based) */

function throttle_file(string $key): string
{
    $dir = dirname(__DIR__) . '/storage/throttle';
    if (!is_dir($dir)) @mkdir($dir, 0700, true);
    return $dir . '/' . hash('sha256', $key) . '.json';
}

function throttle_get(string $key): array
{
    $f = throttle_file($key);
    $d = is_file($f) ? json_decode((string) @file_get_contents($f), true) : null;
    $window = cfg('lockout_min', 15) * 60;
    if (!is_array($d) || ($d['first'] ?? 0) < time() - $window) $d = ['first' => time(), 'count' => 0];
    return $d;
}

function throttle_hit(string $key): void
{
    $d = throttle_get($key);
    $d['count']++;
    @file_put_contents(throttle_file($key), json_encode($d), LOCK_EX);
}

function throttle_clear(string $key): void
{
    @unlink(throttle_file($key));
}

function throttle_locked(string $key, int $max): int
{
    $d = throttle_get($key);
    if ($d['count'] < $max) return 0;
    return max(1, (int) ceil(($d['first'] + cfg('lockout_min', 15) * 60 - time()) / 60));
}

/* ---------------------------------------------------------------- customers */

function find_customer_by_email(string $email): ?array
{
    $st = db()->prepare('SELECT * FROM ' . tb('ec_customers') . ' WHERE LOWER(email) = ? LIMIT 1');
    $st->execute([mb_strtolower(trim($email))]);
    return $st->fetch() ?: null;
}

/** login by customer name – only when exactly one customer has that name */
function find_customer_by_username(string $name): ?array
{
    $st = db()->prepare('SELECT * FROM ' . tb('ec_customers') . ' WHERE LOWER(name) = ? LIMIT 2');
    $st->execute([mb_strtolower(trim($name))]);
    $rows = $st->fetchAll();
    return count($rows) === 1 ? $rows[0] : null;
}

function find_customer(int $id): ?array
{
    $st = db()->prepare('SELECT * FROM ' . tb('ec_customers') . ' WHERE id = ? LIMIT 1');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function lower_list(array $list): array
{
    return array_map(fn ($x) => mb_strtolower(trim((string) $x)), $list);
}

/** returns null when allowed, otherwise the reason */
function customer_denied(array $c): ?string
{
    $email = mb_strtolower(trim((string) ($c['email'] ?? '')));
    $status = strtolower((string) ($c['status'] ?? 'activated'));
    if (in_array($status, ['locked', 'blocked', 'banned', 'deactivated'], true)) return 'Your account is locked. Please contact AlphaStarEcom support.';
    if (in_array($email, lower_list(cfg('blocked_emails', [])), true)) return 'This account does not have VIP portal access.';
    if (in_array($email, lower_list(cfg('allowed_emails', [])), true)) return null;

    $mode = cfg('access_mode', 'vip');
    if ($mode === 'all') return null;
    if ($mode === 'vip' && has_column('ec_customers', 'vendor_secret_key') && trim((string) ($c['vendor_secret_key'] ?? '')) !== '') return null;
    return 'This account does not have VIP portal access. Please contact AlphaStarEcom support.';
}

function attempt_login(string $email, string $password): array
{
    $email = trim($email);
    $max   = (int) cfg('max_login_tries', 5);
    $kEmail = 'e|' . mb_strtolower($email) . '|' . client_ip();
    $kIp    = 'ip|' . client_ip();

    if (($m = throttle_locked($kEmail, $max)) || ($m = throttle_locked($kIp, $max * 4))) {
        return [false, "Too many login attempts. Try again in {$m} minute" . ($m > 1 ? 's' : '') . '.'];
    }
    if ($email === '' || $password === '') {
        return [false, 'Please enter your email and password.'];
    }

    $c = filter_var($email, FILTER_VALIDATE_EMAIL) ? find_customer_by_email($email) : find_customer_by_username($email);
    $hash = (string) ($c['password'] ?? '');
    // always run a verify to keep response time constant
    $ok = password_verify($password, $hash !== '' ? $hash : '$2y$10$Csx7QEn5MoHLuncSEx921u89GAcdHETT7YbjOl2pKuaRzsD0DWzQW');
    if (!$c || !$ok) {
        throttle_hit($kEmail);
        throttle_hit($kIp);
        return [false, 'These credentials do not match our records.'];
    }
    if ($reason = customer_denied($c)) {
        return [false, $reason];
    }

    throttle_clear($kEmail);
    session_regenerate_id(true);
    $_SESSION['vipp_cid']  = (int) $c['id'];
    $_SESSION['vipp_seen'] = time();
    $_SESSION['vipp_login_at'] = time();
    unset($_SESSION['vipp_csrf']);
    return [true, null];
}

function logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'] ?? '', $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/** logged in, still allowed, not idle */
function current_customer(): ?array
{
    static $cache = false;
    if ($cache !== false) return $cache;
    $cache = null;
    $id = (int) ($_SESSION['vipp_cid'] ?? 0);
    if (!$id) return null;
    $idle = (int) cfg('session_idle_min', 60) * 60;
    if (time() - (int) ($_SESSION['vipp_seen'] ?? 0) > $idle) {
        logout();
        start_session();
        flash('error', 'Your session expired. Please sign in again.');
        return null;
    }
    $c = find_customer($id);
    if (!$c || customer_denied($c)) {
        logout();
        start_session();
        return null;
    }
    $_SESSION['vipp_seen'] = time();
    return $cache = $c;
}

function require_login(bool $api = false): array
{
    $c = current_customer();
    if ($c) return $c;
    if ($api) json_out(['error' => 'unauthenticated', 'redirect' => base_url('/login')], 401);
    redirect('/login');
}

function change_password(array $c, string $current, string $new, string $confirm): array
{
    if (!password_verify($current, (string) $c['password'])) return [false, 'Your current password is incorrect.'];
    if (strlen($new) < 8) return [false, 'New password must be at least 8 characters.'];
    if ($new !== $confirm) return [false, 'New password and confirmation do not match.'];
    if (password_verify($new, (string) $c['password'])) return [false, 'New password must be different from the current one.'];
    $sql = 'UPDATE ' . tb('ec_customers') . ' SET password = ?' . (has_column('ec_customers', 'updated_at') ? ', updated_at = ?' : '') . ' WHERE id = ?';
    $args = [password_hash($new, PASSWORD_BCRYPT)];
    if (has_column('ec_customers', 'updated_at')) $args[] = to_db(now_local());
    $args[] = (int) $c['id'];
    db()->prepare($sql)->execute($args);
    return [true, 'Password updated. Use the new password next time you sign in to AlphaStarEcom and the VIP portal.'];
}