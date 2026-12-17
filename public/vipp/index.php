<?php
/**
 * AlphaStarEcom VIP Portal – front controller
 *   /vipp/login  /vipp/dashboard  /vipp/dashboard/transactions  /vipp/dashboard/report  /vipp/dashboard/profile
 */
define('VIPP', 1);
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/auth.php';
require __DIR__ . '/app/repo.php';

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

function view(string $name, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require __DIR__ . '/app/views/' . $name . '.php';
    exit;
}

function page(string $name, string $title, array $data = []): void
{
    $data['title'] = $title;
    $data['page'] = $name;
    $data['content'] = __DIR__ . '/app/views/' . $name . '.php';
    view('layout', $data);
}

function csv_out(string $filename, array $head, iterable $rows): void
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-store');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $head);
    foreach ($rows as $r) {
        // neutralise spreadsheet formulas
        fputcsv($out, array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v, $r));
    }
    fclose($out);
    exit;
}

start_session();
$path   = route_path();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    switch (true) {

        case $path === '/':
            redirect(current_customer() ? '/dashboard' : '/login');

        /* ------------------------------------------------------------ auth */
        case $path === '/login' && $method === 'GET':
            if (current_customer()) redirect('/dashboard');
            view('login', ['error' => flash('error'), 'notice' => flash('notice'), 'old' => flash('old_email')]);

        case $path === '/login' && $method === 'POST':
            if (!csrf_check()) {
                flash('error', 'Your session expired. Please try again.');
                redirect('/login');
            }
            $email = (string) ($_POST['email'] ?? '');
            [$ok, $err] = attempt_login($email, (string) ($_POST['password'] ?? ''));
            if (!$ok) {
                flash('error', $err);
                flash('old_email', $email);
                redirect('/login');
            }
            redirect('/dashboard');

        case $path === '/logout':
            if ($method === 'POST' && csrf_check()) {
                logout();
                start_session();
                flash('notice', 'You have been signed out.');
            }
            redirect('/login');

        /* ------------------------------------------------------------ pages */
        case $path === '/dashboard':
            $c = require_login();
            page('dashboard', 'Dashboard', ['me' => $c]);

        case $path === '/dashboard/transactions':
            $c = require_login();
            page('transactions', 'Transactions', ['me' => $c, 'f' => filters_from_request('this_month')]);

        case $path === '/dashboard/report':
            $c = require_login();
            page('report', 'Summary Report', ['me' => $c]);

        case $path === '/dashboard/profile':
            $c = require_login();
            $msg = null;
            $err = null;
            if ($method === 'POST') {
                if (!csrf_check()) {
                    $err = 'Your session expired. Please try again.';
                } else {
                    [$ok, $text] = change_password($c, (string) ($_POST['current_password'] ?? ''), (string) ($_POST['password'] ?? ''), (string) ($_POST['password_confirmation'] ?? ''));
                    if ($ok) {
                        $msg = $text;
                        $c = find_customer((int) $c['id']);
                    } else {
                        $err = $text;
                    }
                }
            }
            page('profile', 'My Account', ['me' => $c, 'msg' => $msg, 'err' => $err]);

        /* ------------------------------------------------------------ JSON api */
        case $path === '/api/live':
            $c = require_login(true);
            json_out([
                'kpis'   => kpis((int) $c['id']),
                'latest' => tx_latest((int) $c['id'], 8),
                'server' => now_local()->format('d M Y h:i:s A'),
            ]);

        case $path === '/api/transactions':
            $c = require_login(true);
            $f = filters_from_request('this_month');
            $per = (int) ($_GET['per'] ?? 25);
            $per = in_array($per, [10, 25, 50, 100], true) ? $per : 25;
            $res = tx_list((int) $c['id'], $f, (int) ($_GET['page'] ?? 1), $per);
            $res['range'] = [
                'label' => $f['label'],
                'from'  => $f['from'] ? $f['from']->format('Y-m-d') : null,
                'to'    => $f['to'] ? $f['to']->modify('-1 day')->format('Y-m-d') : null,
            ];
            $res['server'] = now_local()->format('d M Y h:i:s A');
            json_out($res);

        case $path === '/api/transaction':
            $c = require_login(true);
            $d = tx_detail((int) $c['id'], (int) ($_GET['id'] ?? 0));
            $d ? json_out($d) : json_out(['error' => 'not_found'], 404);

        case $path === '/api/callback' && $method === 'POST':
            $c = require_login(true);
            if (!csrf_check()) json_out(['ok' => false, 'error' => 'Session expired. Refresh the page and try again.'], 419);
            $id = (int) ($_POST['id'] ?? 0);
            // simple per-transaction rate limit: one send every 10 seconds
            $last = $_SESSION['vipp_cb'][$id] ?? 0;
            if (time() - $last < 10) json_out(['ok' => false, 'error' => 'Please wait a few seconds before sending again.'], 429);
            $_SESSION['vipp_cb'][$id] = time();
            [$url, $params] = tx_callback((int) $c['id'], $id);
            if (!$url) json_out(['ok' => false, 'error' => $params], 422);
            $res = post_callback($url, $params);
            $sep = strpos($url, '?') === false ? '?' : '&';
            json_out([
                'ok'       => $res['http'] >= 200 && $res['http'] < 300,
                'http'     => $res['http'],
                'error'    => $res['error'],
                'response' => $res['response'],
                'params'   => $params,
                'redirect' => $url . $sep . http_build_query($params),
            ]);

        case $path === '/api/chart':
            $c = require_login(true);
            $days = (int) ($_GET['days'] ?? 7);
            $days = in_array($days, [7, 30, 90, 365], true) ? $days : 7;
            $t0 = now_local()->setTime(0, 0);
            json_out(['days' => daily((int) $c['id'], $t0->modify('-' . ($days - 1) . ' days'), $t0->modify('+1 day'))]);

        case $path === '/api/report':
            $c = require_login(true);
            $f = filters_from_request('this_month');
            if (!$f['from']) { // "all time" → since first order, capped at 2 years of days
                [$f['from'], $f['to']] = resolve_range('last365');
            }
            if ($f['to'] > now_local()->setTime(0, 0)->modify('+1 day')) $f['to'] = now_local()->setTime(0, 0)->modify('+1 day');
            $days = daily((int) $c['id'], $f['from'], max($f['from'], $f['to']));
            $tot = ['count' => 0, 'success_count' => 0, 'pending_count' => 0, 'failed_count' => 0, 'refunded_count' => 0, 'amount' => 0, 'success_amount' => 0];
            foreach ($days as $d) foreach ($tot as $k => $_) $tot[$k] += $d[$k];
            $tot['success_rate'] = $tot['count'] ? round($tot['success_count'] / $tot['count'] * 100, 1) : 0;
            $tot['amount'] = round($tot['amount'], 2);
            $tot['success_amount'] = round($tot['success_amount'], 2);
            json_out(['days' => array_reverse($days), 'totals' => $tot, 'label' => $f['label']]);

        /* ------------------------------------------------------------ exports */
        case $path === '/export/transactions':
            $c = require_login();
            $f = filters_from_request('this_month');
            $res = tx_list((int) $c['id'], $f, 1, 100000);
            $rows = array_map(fn ($r) => [$r['date'] . ' ' . $r['time'], $r['reference'], $r['orders'], $r['customer'], number_format($r['amount'], 2, '.', ''), $r['currency'], $r['channel'], status_label($r['status'])], $res['rows']);
            csv_out('alphastarecom-transactions-' . now_local()->format('Ymd-His') . '.csv', ['Created time', 'Reference', 'Order', 'Customer', 'Amount', 'Currency', 'Channel', 'Status'], $rows);

        case $path === '/export/report':
            $c = require_login();
            $f = filters_from_request('this_month');
            if (!$f['from']) [$f['from'], $f['to']] = resolve_range('last365');
            $days = array_reverse(daily((int) $c['id'], $f['from'], $f['to']));
            $rows = array_map(fn ($d) => [$d['date'], $d['count'], $d['success_count'], $d['pending_count'], $d['failed_count'], number_format($d['success_amount'], 2, '.', ''), $d['success_rate'] . '%'], $days);
            csv_out('alphastarecom-summary-' . now_local()->format('Ymd-His') . '.csv', ['Date', 'Transactions', 'Success', 'Pending', 'Failed', 'Success amount', 'Success rate'], $rows);

        default:
            http_response_code(404);
            view('error', ['code' => 404, 'message' => 'The page you are looking for does not exist.']);
    }
} catch (Throwable $ex) {
    vipp_log($ex->getMessage() . ' @ ' . $ex->getFile() . ':' . $ex->getLine());
    if (strpos($path, '/api/') === 0) json_out(['error' => 'server_error'], 500);
    http_response_code(500);
    view('error', ['code' => 500, 'message' => 'Something went wrong. Please try again in a moment.']);
}