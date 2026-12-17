<?php
defined('VIPP') || exit;

error_reporting(E_ALL);
ini_set('display_errors', '0');

$GLOBALS['VIPP_CFG'] = require __DIR__ . '/config.php';

function cfg(string $key, $default = null)
{
    $v = $GLOBALS['VIPP_CFG'][$key] ?? null;
    return $v === null ? $default : $v;
}

function vipp_log(string $msg): void
{
    @file_put_contents(dirname(__DIR__) . '/storage/error.log', '[' . date('c') . '] ' . $msg . PHP_EOL, FILE_APPEND | LOCK_EX);
}

/* ---------------------------------------------------------------- env / db */

function env_file(): array
{
    static $env = null;
    if ($env !== null) return $env;
    $env = [];
    $path = cfg('env_path');
    if (!$path || !is_readable($path)) return $env;
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) continue;
        [$k, $v] = explode('=', $line, 2);
        $k = trim(preg_replace('/^export\s+/', '', $k));
        $v = trim($v);
        $q = $v[0] ?? '';
        if (($q === '"' || $q === "'") && substr($v, -1) === $q && strlen($v) >= 2) {
            $v = substr($v, 1, -1);
        } else {
            $p = strpos($v, ' #');
            if ($p !== false) $v = rtrim(substr($v, 0, $p));
        }
        $env[$k] = $v;
    }
    return $env;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;
    $e    = env_file();
    $host = cfg('db_host', $e['DB_HOST'] ?? '127.0.0.1');
    $port = cfg('db_port', $e['DB_PORT'] ?? '3306');
    $name = cfg('db_name', $e['DB_DATABASE'] ?? '');
    $user = cfg('db_user', $e['DB_USERNAME'] ?? '');
    $pass = cfg('db_pass', $e['DB_PASSWORD'] ?? '');
    $sock = $e['DB_SOCKET'] ?? '';
    $dsn  = $sock !== ''
        ? "mysql:unix_socket={$sock};dbname={$name};charset=utf8mb4"
        : "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    // same session timezone as the AlphaStarEcom Laravel app (config/database.php: DB_TIMEZONE, default +07:00)
    // AlphaStarEcom (Laravel) writes local wall-clock times using the MySQL server's own session timezone,

    // so read them back the same way. Only override when db_session_timezone is set in config.php.

    if (cfg('db_session_timezone')) {

        $pdo->prepare('SET time_zone = ?')->execute([db_session_tz()]);

    }
    return $pdo;
}

function db_session_tz(): string
{
    $tz = trim((string) (cfg('db_session_timezone') ?: (env_file()['DB_TIMEZONE'] ?? '') ?: '+07:00'));
    return preg_match('/^[+-]\d{1,2}:\d{2}$/', $tz) || preg_match('#^[A-Za-z_]+/[A-Za-z_]+$#', $tz) ? $tz : '+07:00';
}

/** table name with the Laravel DB_PREFIX */
function tb(string $name): string
{
    return (env_file()['DB_PREFIX'] ?? '') . $name;
}

function has_column(string $table, string $column): bool
{
    static $cache = [];
    $key = $table . '.' . $column;
    if (!array_key_exists($key, $cache)) {
        try {
            $st = db()->prepare('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1');
            $st->execute([tb($table), $column]);
            $cache[$key] = (bool) $st->fetchColumn();
        } catch (Throwable $e) {
            $cache[$key] = false;
        }
    }
    return $cache[$key];
}

/* ---------------------------------------------------------------- time */

function tz_display(): DateTimeZone
{
    static $tz = null;
    return $tz ?: ($tz = new DateTimeZone(cfg('display_timezone', 'Asia/Phnom_Penh')));
}

function tz_db(): DateTimeZone
{
    static $tz = null;
    if ($tz) return $tz;
    // timestamps come back in the connection timezone set in db()
    try {
        // stored timestamps are AlphaStarEcom local time (same zone as the display), unless db_timezone is set

        $tz = cfg('db_timezone') ? new DateTimeZone(cfg('db_timezone')) : tz_display();
    } catch (Throwable $e) {
        $tz = new DateTimeZone('+07:00');
    }
    return $tz;
}

function now_local(): DateTimeImmutable
{
    return new DateTimeImmutable('now', tz_display());
}

/** local DateTime → string in DB timezone */
function to_db(DateTimeImmutable $d): string
{
    return $d->setTimezone(tz_db())->format('Y-m-d H:i:s');
}

/** DB timestamp string → local DateTime */
function from_db(?string $s): ?DateTimeImmutable
{
    if (!$s) return null;
    try {
        return (new DateTimeImmutable($s, tz_db()))->setTimezone(tz_display());
    } catch (Throwable $e) {
        return null;
    }
}

/* ---------------------------------------------------------------- http */

function base_url(string $path = ''): string
{
    return rtrim(cfg('base_path', '/vipp'), '/') . $path;
}

function asset(string $file): string
{
    $full = dirname(__DIR__) . '/assets/' . $file;
    $v = is_file($full) ? filemtime($full) : '1';
    return base_url('/assets/' . $file) . '?v=' . $v;
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || (($_SERVER['SERVER_PORT'] ?? '') == 443);
}

function redirect(string $path): void
{
    header('Location: ' . base_url($path), true, 302);
    exit;
}

function e($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function json_out($data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function client_ip(): string
{
    return $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function route_path(): string
{
    $uri  = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $uri  = rawurldecode($uri);
    $base = rtrim(cfg('base_path', '/vipp'), '/');
    if ($base !== '' && strncmp($uri, $base, strlen($base)) === 0) $uri = substr($uri, strlen($base));
    $uri = '/' . trim($uri, '/');
    return $uri;
}

/* ---------------------------------------------------------------- session / csrf */

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_name('alphastarecom_vipp');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => base_url('/'),
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();
}

function csrf_token(): string
{
    if (empty($_SESSION['vipp_csrf'])) $_SESSION['vipp_csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['vipp_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

function csrf_check(): bool
{
    $t = $_POST['_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return is_string($t) && !empty($_SESSION['vipp_csrf']) && hash_equals($_SESSION['vipp_csrf'], $t);
}

function flash(string $key, $value = null)
{
    if ($value !== null) {
        $_SESSION['vipp_flash'][$key] = $value;
        return null;
    }
    $v = $_SESSION['vipp_flash'][$key] ?? null;
    unset($_SESSION['vipp_flash'][$key]);
    return $v;
}

/* ---------------------------------------------------------------- formatting */

function money($n, int $dec = 2): string
{
    return number_format((float) $n, $dec);
}

function status_label(string $s): string
{
    return ['success' => 'Success', 'pending' => 'Pending', 'failed' => 'Failed', 'refunded' => 'Refunded'][$s] ?? ucfirst($s);
}