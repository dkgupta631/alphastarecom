<?php
defined('VIPP') || exit;

/**
 * One "transaction" = one checkout of the VIP customer: all ec_orders rows that share a
 * payment (or checkout token) are grouped together, joined to the Botble `payments` row.
 */

const STATUS_SQL = "CASE
    WHEN p.status = 'completed' THEN 'success'
    WHEN p.status IN ('refunded','refunding') THEN 'refunded'
    WHEN p.status IN ('failed','fraud','canceled','cancelled') THEN 'failed'
    WHEN o.status IN ('canceled','cancelled','returned') THEN 'failed'
    WHEN p.status IS NULL AND o.status = 'completed' THEN 'success'
    ELSE 'pending' END";

/**
 * One "transaction" = one ACLEDA payment = one bank reference (the reference the customer
 * sees on the ACLEDA page). Rows come from acleda_payment_sessions and are matched to the
 * customer through the customer_id the checkout stored in the session context, so a reused
 * checkout token or a replaced/re-assigned order can never merge, hide or duplicate rows.
 * Orders that never reached the ACLEDA page (no bank reference) are not transactions.
 *
 * @param array $where extra conditions on s.* (session level), e.g. 's.created_at >= ?'
 */
function tx_base_sql(int $cid, array $where = [], array &$args = []): string
{
    $s = tb('acleda_payment_sessions');
    $o = tb('ec_orders');
    $p = tb('payments');
    $a = tb('ec_order_addresses');
    $c = tb('ec_customers');
    $code = has_column('ec_orders', 'code') ? 'o.code' : 'NULL';
    $addrOrder = has_column('ec_order_addresses', 'type') ? "ORDER BY (ad.type = 'shipping_address') DESC, ad.id" : 'ORDER BY ad.id';
    $now = db()->quote(to_db(now_local()));
    $oids = "JSON_TABLE(s.context, '$.order_ids[*]' COLUMNS (oid BIGINT PATH '$')) j";

    $args = array_merge([$cid], $args);
    $cond = "s.payment_reference_id IS NOT NULL AND s.payment_reference_id <> ''"
        . " AND CAST(JSON_VALUE(s.context, '$.customer_id') AS UNSIGNED) = ?"
        . ($where ? ' AND ' . implode(' AND ', $where) : '');

    return "SELECT b.*,
            COALESCE((SELECT ad.name FROM {$a} ad WHERE ad.order_id = b.order_id {$addrOrder} LIMIT 1),
                     (SELECT cu.name FROM {$c} cu WHERE cu.id = b.customer_id LIMIT 1)) AS customer_name
        FROM (
            SELECT s.id,
                " . (int) $cid . " AS customer_id,
                s.checkout_token AS token,
                s.payment_reference_id AS bank_ref,
                s.amount AS amount,
                s.amount AS order_amount,
                COALESCE(NULLIF(s.currency, ''), p.currency) AS currency,
                s.created_at,
                COALESCE(s.settled_at, s.updated_at) AS updated_at,
                CONCAT('acleda-', s.reference) AS charge_id,
                p.id AS payment_id,
                COALESCE(NULLIF(p.payment_channel, ''), 'acleda') AS channel,
                p.status AS payment_status,
                s.status AS order_status,
                (SELECT MIN(o.id) FROM {$oids} JOIN {$o} o ON o.id = j.oid) AS order_id,
                (SELECT GROUP_CONCAT(COALESCE({$code}, CONCAT('#SF-', 10000000 + j.oid)) ORDER BY j.oid SEPARATOR ', ')
                    FROM {$oids} LEFT JOIN {$o} o ON o.id = j.oid) AS order_codes,
                COALESCE(JSON_LENGTH(s.context, '$.order_ids'), 0) AS order_count,
                CASE WHEN p.status IN ('refunded','refunding') THEN 'refunded'
                     WHEN s.status = 'PAID' OR p.status = 'completed' THEN 'success'
                     WHEN s.status IN ('FAILED','CANCELLED','EXPIRED','SUPERSEDED')
                          OR p.status IN ('failed','fraud','canceled','cancelled') THEN 'failed'
                     WHEN s.expires_at IS NOT NULL AND s.expires_at < {$now} THEN 'failed'
                     ELSE 'pending' END AS vstatus
            FROM {$s} s
            LEFT JOIN {$p} p ON p.id = (SELECT MAX(p2.id) FROM {$p} p2 WHERE p2.charge_id = CONCAT('acleda-', s.reference))
            WHERE {$cond}
        ) b";
}

/** filters: from,to (DateTimeImmutable|null), status, q */
function tx_filtered_sql(int $cid, array $f, array &$args): string
{
    $where = [];
    $pre = [];
    if (!empty($f['from'])) { $where[] = 's.created_at >= ?'; $pre[] = to_db($f['from']); }
    if (!empty($f['to']))   { $where[] = 's.created_at < ?';  $pre[] = to_db($f['to']); }
    $args = $pre;
    $sql = tx_base_sql($cid, $where, $args);

    $outer = [];
    if (!empty($f['status']) && in_array($f['status'], ['success', 'pending', 'failed', 'refunded'], true)) {
        $outer[] = 'b.vstatus = ?';
        $args[] = $f['status'];
    }
    $q = trim((string) ($f['q'] ?? ''));
    if ($q !== '') {
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
        $outer[] = '(b.order_codes LIKE ? OR b.charge_id LIKE ? OR b.bank_ref LIKE ? OR b.customer_name LIKE ? OR CAST(b.amount AS CHAR) LIKE ?)';
        array_push($args, $like, $like, $like, $like, $like);
    }
    return "SELECT * FROM ({$sql}) b" . ($outer ? ' WHERE ' . implode(' AND ', $outer) : '');
}

function tx_reference(?string $chargeId): string
{
    $c = (string) $chargeId;
    return preg_replace('/^acleda-/i', '', $c);
}

function tx_channel(?string $ch): string
{
    $ch = strtolower((string) $ch);
    $map = ['acleda' => 'ACLEDA', 'khqr' => 'KHQR', 'card' => 'Card', 'cod' => 'Cash on delivery', 'bank_transfer' => 'Bank transfer'];
    if ($ch === '') return '—';
    return $map[$ch] ?? ucwords(str_replace(['_', '-'], ' ', $ch));
}

function tx_row(array $r): array
{
    $created = from_db($r['created_at']);
    $updated = from_db($r['updated_at']);
    return [
        'id'        => (int) $r['id'],
        'reference' => ($r['bank_ref'] ?? '') ?: (tx_reference($r['charge_id']) ?: '—'),
        'orders'    => (string) $r['order_codes'],
        'customer'  => trim((string) $r['customer_name']) ?: '—',
        'amount'    => round((float) $r['amount'], 2),
        'currency'  => $r['currency'] ?: cfg('default_currency', 'USD'),
        'channel'   => tx_channel($r['channel']),
        'status'    => $r['vstatus'],
        'date'      => $created ? $created->format('d M Y') : '',
        'time'      => $created ? $created->format('h:i:s A') : '',
        'ts'        => $created ? $created->getTimestamp() : 0,
        'updated'   => $updated ? $updated->getTimestamp() : 0,
    ];
}

function tx_list(int $cid, array $f, int $page = 1, int $per = 25): array
{
    $args = [];
    $sql = tx_filtered_sql($cid, $f, $args);

    $sum = db()->prepare("SELECT COUNT(*) AS cnt,
            COALESCE(SUM(amount),0) AS total_amount,
            COALESCE(SUM(CASE WHEN vstatus='success' THEN amount END),0) AS success_amount,
            COALESCE(SUM(CASE WHEN vstatus='pending' THEN amount END),0) AS pending_amount,
            SUM(vstatus='success') AS success_count,
            SUM(vstatus='pending') AS pending_count,
            SUM(vstatus='failed') AS failed_count,
            SUM(vstatus='refunded') AS refunded_count
        FROM ({$sql}) s");
    $sum->execute($args);
    $s = $sum->fetch() ?: [];
    $count = (int) ($s['cnt'] ?? 0);

    $pages = max(1, (int) ceil($count / $per));
    $page = min(max(1, $page), $pages);
    $offset = ($page - 1) * $per;

    $st = db()->prepare($sql . " ORDER BY b.created_at DESC, b.id DESC LIMIT {$per} OFFSET {$offset}");
    $st->execute($args);
    $rows = array_map('tx_row', $st->fetchAll());

    return [
        'rows'    => $rows,
        'total'   => $count,
        'page'    => $page,
        'pages'   => $pages,
        'per'     => $per,
        'summary' => summary_shape($s),
    ];
}

function summary_shape(array $s): array
{
    $cnt = (int) ($s['cnt'] ?? 0);
    $ok = (int) ($s['success_count'] ?? 0);
    return [
        'count'          => $cnt,
        'total_amount'   => round((float) ($s['total_amount'] ?? 0), 2),
        'success_amount' => round((float) ($s['success_amount'] ?? 0), 2),
        'pending_amount' => round((float) ($s['pending_amount'] ?? 0), 2),
        'success_count'  => $ok,
        'pending_count'  => (int) ($s['pending_count'] ?? 0),
        'failed_count'   => (int) ($s['failed_count'] ?? 0),
        'refunded_count' => (int) ($s['refunded_count'] ?? 0),
        'success_rate'   => $cnt ? round($ok / $cnt * 100, 1) : 0,
    ];
}

/** dashboard KPIs (all-time + today + this month) */
function kpis(int $cid): array
{
    $now = now_local();
    $today = $now->setTime(0, 0);
    $month = $now->modify('first day of this month')->setTime(0, 0);
    $args = [];
    $sql = tx_base_sql($cid, [], $args);
    $st = db()->prepare("SELECT COUNT(*) AS cnt,
            COALESCE(SUM(CASE WHEN vstatus='success' THEN amount END),0) AS success_amount,
            COALESCE(SUM(CASE WHEN vstatus='pending' THEN amount END),0) AS pending_amount,
            SUM(vstatus='success') AS success_count,
            SUM(vstatus='pending') AS pending_count,
            SUM(vstatus='failed') AS failed_count,
            COALESCE(SUM(CASE WHEN vstatus='success' AND created_at >= ? THEN amount END),0) AS today_amount,
            SUM(created_at >= ?) AS today_count,
            COALESCE(SUM(CASE WHEN vstatus='success' AND created_at >= ? THEN amount END),0) AS month_amount,
            SUM(created_at >= ?) AS month_count,
            MAX(updated_at) AS last_update
        FROM ({$sql}) k");
    $t = to_db($today);
    $m = to_db($month);
    $st->execute(array_merge([$t, $t, $m, $m], $args));
    $k = $st->fetch() ?: [];
    $cnt = (int) ($k['cnt'] ?? 0);
    $ok = (int) ($k['success_count'] ?? 0);
    return [
        'count'          => $cnt,
        'success_amount' => round((float) $k['success_amount'], 2),
        'pending_amount' => round((float) $k['pending_amount'], 2),
        'success_count'  => $ok,
        'pending_count'  => (int) $k['pending_count'],
        'failed_count'   => (int) $k['failed_count'],
        'today_amount'   => round((float) $k['today_amount'], 2),
        'today_count'    => (int) $k['today_count'],
        'month_amount'   => round((float) $k['month_amount'], 2),
        'month_count'    => (int) $k['month_count'],
        'success_rate'   => $cnt ? round($ok / $cnt * 100, 1) : 0,
        'currency'       => cfg('default_currency', 'USD'),
    ];
}

function tx_latest(int $cid, int $limit = 8): array
{
    $args = [];
    $sql = tx_base_sql($cid, [], $args);
    $st = db()->prepare("SELECT * FROM ({$sql}) l ORDER BY l.created_at DESC, l.id DESC LIMIT " . (int) $limit);
    $st->execute($args);
    return array_map('tx_row', $st->fetchAll());
}

/** per-day buckets in the display timezone */
function daily(int $cid, DateTimeImmutable $from, DateTimeImmutable $to): array
{
    $args = [to_db($from), to_db($to)];
    $sql = tx_base_sql($cid, ['s.created_at >= ?', 's.created_at < ?'], $args);
    $st = db()->prepare("SELECT created_at, amount, vstatus FROM ({$sql}) d");
    $st->execute($args);

    $days = [];
    for ($d = $from; $d < $to; $d = $d->modify('+1 day')) {
        $days[$d->format('Y-m-d')] = ['date' => $d->format('Y-m-d'), 'label' => $d->format('d M'), 'count' => 0, 'success_count' => 0, 'pending_count' => 0, 'failed_count' => 0, 'refunded_count' => 0, 'amount' => 0.0, 'success_amount' => 0.0];
    }
    foreach ($st->fetchAll() as $r) {
        $dt = from_db($r['created_at']);
        if (!$dt) continue;
        $key = $dt->format('Y-m-d');
        if (!isset($days[$key])) continue;
        $days[$key]['count']++;
        $days[$key]['amount'] += (float) $r['amount'];
        $days[$key][$r['vstatus'] . '_count']++;
        if ($r['vstatus'] === 'success') $days[$key]['success_amount'] += (float) $r['amount'];
    }
    foreach ($days as &$d) {
        $d['amount'] = round($d['amount'], 2);
        $d['success_amount'] = round($d['success_amount'], 2);
        $d['success_rate'] = $d['count'] ? round($d['success_count'] / $d['count'] * 100, 1) : 0;
    }
    return array_values($days);
}

function tx_detail(int $cid, int $id): ?array
{
    // the transaction row exactly as the list shows it (also proves it belongs to this customer)
    $args = [$id];
    $one = db()->prepare('SELECT * FROM (' . tx_base_sql($cid, ['s.id = ?'], $args) . ') x');
    $one->execute($args);
    $r = $one->fetch();
    if (!$r) return null;
    $row = tx_row($r);

    $st = db()->prepare('SELECT context FROM ' . tb('acleda_payment_sessions') . ' WHERE id = ? LIMIT 1');
    $st->execute([$id]);
    $ctx = json_decode((string) $st->fetchColumn(), true) ?: [];
    $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($ctx['order_ids'] ?? [])))));
    $ctxAmounts = (array) ($ctx['order_amounts'] ?? []);

    $o = tb('ec_orders');
    $found = [];
    if ($ids) {
        $in = implode(',', array_fill(0, count($ids), '?'));
        $st = db()->prepare("SELECT o.* FROM {$o} o WHERE o.id IN ({$in}) ORDER BY o.id");
        $st->execute($ids);
        foreach ($st->fetchAll() as $x) $found[(int) $x['id']] = $x;
    }
    $existing = array_keys($found);

    $orders = [];
    $subtotal = 0.0;
    foreach ($ids as $oid) {
        if (isset($found[$oid])) {
            $x = $found[$oid];
            $amt = (float) ($ctxAmounts[$oid] ?? $x['amount']);
            $orders[] = ['code' => $x['code'] ?? ('#' . $oid), 'amount' => round($amt, 2), 'status' => ucfirst((string) $x['status'])];
        } else {
            // order was replaced by a later checkout; keep the amount this payment was for
            $amt = (float) ($ctxAmounts[$oid] ?? 0);
            $orders[] = ['code' => '#SF-' . (10000000 + $oid), 'amount' => round($amt, 2), 'status' => 'Replaced'];
        }
        $subtotal += $amt;
    }
    $subtotal = round($subtotal, 2);

    $addr = [];
    if ($existing) {
        $in = implode(',', array_fill(0, count($existing), '?'));
        $st = db()->prepare('SELECT * FROM ' . tb('ec_order_addresses') . " WHERE order_id IN ({$in}) ORDER BY id");
        $st->execute($existing);
        $addr = $st->fetch() ?: [];
    }
    if (!$addr) {
        $st = db()->prepare('SELECT name, email, phone FROM ' . tb('ec_customers') . ' WHERE id = ? LIMIT 1');
        $st->execute([$cid]);
        $addr = $st->fetch() ?: [];
    }

    $items = [];
    if ($existing) {
        try {
            $in = implode(',', array_fill(0, count($existing), '?'));
            $codeCol = has_column('ec_orders', 'code') ? 'o.code' : "CONCAT('#', o.id)";
            $st = db()->prepare('SELECT op.order_id, op.product_name, op.qty, op.price, ' . $codeCol . ' AS order_code FROM '
                . tb('ec_order_product') . ' op JOIN ' . $o . " o ON o.id = op.order_id WHERE op.order_id IN ({$in}) ORDER BY op.order_id, op.id");
            $st->execute($existing);
            $items = $st->fetchAll();
        } catch (Throwable $e) {
            $items = [];
        }
    }

    $total = (float) $r['amount'] > 0 ? round((float) $r['amount'], 2) : $subtotal;
    $charge = round($total - $subtotal, 2);

    return [
        'tx'      => $row,
        'orders'  => $orders,
        'payment' => [
            'reference' => $row['reference'],
            'channel'   => $row['channel'],
            'status'    => ucfirst(strtolower((string) $r['order_status'])),
            'currency'  => $row['currency'],
            'updated'   => ($d = from_db($r['updated_at'])) ? $d->format('d M Y h:i:s A') : '',
        ],
        'customer' => [
            'name'  => $addr['name'] ?? ($row['customer'] ?? ''),
            'email' => $addr['email'] ?? '',
            'phone' => $addr['phone'] ?? '',
        ],
        'items' => array_map(fn ($i) => [
            'name'  => $i['product_name'],
            'order' => $i['order_code'],
            'qty'   => (int) $i['qty'],
            'price' => round((float) $i['price'], 2),
            'total' => round((float) $i['price'] * (int) $i['qty'], 2),
        ], $items),
        'subtotal' => $subtotal,
        'charge'   => abs($charge) >= 0.01 ? $charge : 0,
        'total'    => $total,
    ];
}

/* ---------------------------------------------------------------- date presets */

function date_presets(): array
{
    return [
        'today'      => 'Today',
        'yesterday'  => 'Yesterday',
        'last7'      => 'Last 7 days',
        'this_week'  => 'This week',
        'last_week'  => 'Last week',
        'this_month' => 'This month',
        'last_month' => 'Last month',
        'this_year'  => 'This year',
        'last_year'  => 'Last year',
        'all'        => 'All time',
    ];
}

/** returns [from, to(exclusive), label] in local time */
function resolve_range(string $preset, ?string $from = null, ?string $to = null): array
{
    $now = now_local();
    $t0 = $now->setTime(0, 0);
    switch ($preset) {
        case 'today':      return [$t0, $t0->modify('+1 day'), 'Today'];
        case 'yesterday':  return [$t0->modify('-1 day'), $t0, 'Yesterday'];
        case 'last7':      return [$t0->modify('-6 days'), $t0->modify('+1 day'), 'Last 7 days'];
        case 'last30':     return [$t0->modify('-29 days'), $t0->modify('+1 day'), 'Last 30 days'];
        case 'last90':     return [$t0->modify('-89 days'), $t0->modify('+1 day'), 'Last 90 days'];
        case 'last365':    return [$t0->modify('-364 days'), $t0->modify('+1 day'), 'Last 365 days'];
        case 'this_week':  $w = $t0->modify('monday this week'); return [$w, $w->modify('+7 days'), 'This week'];
        case 'last_week':  $w = $t0->modify('monday this week')->modify('-7 days'); return [$w, $w->modify('+7 days'), 'Last week'];
        case 'this_month': $m = $t0->modify('first day of this month'); return [$m, $m->modify('+1 month'), 'This month'];
        case 'last_month': $m = $t0->modify('first day of last month'); return [$m, $m->modify('+1 month'), 'Last month'];
        case 'this_year':  $y = $t0->setDate((int) $t0->format('Y'), 1, 1); return [$y, $y->modify('+1 year'), 'This year'];
        case 'last_year':  $y = $t0->setDate((int) $t0->format('Y') - 1, 1, 1); return [$y, $y->modify('+1 year'), 'Last year'];
        case 'custom':
            $f = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $from, tz_display());
            $t = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $to, tz_display());
            if ($f && $t) {
                if ($t < $f) [$f, $t] = [$t, $f];
                return [$f, $t->modify('+1 day'), $f->format('d M Y') . ' – ' . $t->format('d M Y')];
            }
            return [null, null, 'All time'];
        default:
            return [null, null, 'All time'];
    }
}

function filters_from_request(string $defaultPreset = 'this_month'): array
{
    $preset = (string) ($_GET['range'] ?? $defaultPreset);
    [$from, $to, $label] = resolve_range($preset, $_GET['from'] ?? null, $_GET['to'] ?? null);
    return [
        'preset' => $preset,
        'from'   => $from,
        'to'     => $to,
        'label'  => $label,
        'status' => (string) ($_GET['status'] ?? ''),
        'q'      => mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100),
    ];
}

/* ---------------------------------------------------------------- partner callback */

/** looks a value up in a decoded JSON array by any of the given keys (also one level deep) */
function arr_find(array $a, array $keys)
{
    foreach ($keys as $k) if (isset($a[$k]) && is_string($a[$k]) && $a[$k] !== '') return $a[$k];
    foreach ($a as $v) if (is_array($v) && ($f = arr_find($v, $keys))) return $f;
    return null;
}

function valid_callback_url(?string $u): ?string
{
    $u = trim((string) $u);
    if ($u === '' || !filter_var($u, FILTER_VALIDATE_URL)) return null;
    return in_array(strtolower((string) parse_url($u, PHP_URL_SCHEME)), ['http', 'https'], true) ? $u : null;
}

/**
 * Builds the callback for one transaction of this customer:
 * [url, params] or [null, error message]
 */
function tx_callback(int $cid, int $id): array
{
    $d = tx_detail($cid, $id);
    if (!$d || !$d['tx']) return [null, 'Transaction not found.'];

    // the ACLEDA session of this transaction (transaction id = session id)
    $st = db()->prepare('SELECT * FROM ' . tb('acleda_payment_sessions') . ' WHERE id = ? LIMIT 1');
    $st->execute([$id]);
    $sess = $st->fetch() ?: null;

    $ctx = [];
    if ($sess && !empty($sess['context'])) {
        $ctx = json_decode((string) $sess['context'], true) ?: [];
    }

    // callback URL: session context → session column → customer record (base64 set by the pay link)
    $url = valid_callback_url(arr_find($ctx, ['callbackurl', 'callback_url', 'callbackUrl', 'partner_callback_url', 'callback']));
    foreach (['callback_url', 'partner_callback_url', 'callbackurl'] as $col) {
        if (!$url && $sess && isset($sess[$col])) $url = valid_callback_url($sess[$col]);
    }
    if (!$url) {
        $c = find_customer($cid);
        $raw = (string) ($c['vendor_secret_key'] ?? '');
        $dec = base64_decode($raw, true);
        $url = valid_callback_url($dec !== false ? $dec : null) ?: valid_callback_url($raw);
    }
    if (!$url) return [null, 'No callback URL is saved for this transaction.'];

    $tx = $d['tx'];
    $map = ['success' => 'SUCCESS', 'failed' => 'FAILED', 'pending' => 'PENDING', 'refunded' => 'REFUNDED'];
    $date = $sess ? ($sess['settled_at'] ?? null) ?: ($sess['updated_at'] ?? null) : null;
    if (!$date) {
        $dt = (new DateTimeImmutable('@' . (int) ($tx['updated'] ?: $tx['ts'])))->setTimezone(tz_db());
        $date = $dt->format('Y-m-d H:i:s');
    }
    $params = [
        'payment_reference_id' => ($sess['payment_reference_id'] ?? '') ?: $tx['reference'],
        'amount'               => number_format((float) ($sess['amount'] ?? $d['total']), 2, '.', ''),
        'currency'             => ($sess['currency'] ?? '') ?: $tx['currency'],
        'status'               => strtoupper((string) (($sess['status'] ?? '') ?: ($map[$tx['status']] ?? $tx['status']))),
        'payment_date'         => (string) $date,
    ];
    return [$url, $params];
}

function post_callback(string $url, array $params): array
{
    $body = http_build_query($params);
    $code = 0;
    $resp = '';
    $err = '';
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded', 'Accept: application/json, text/plain, */*'],
            CURLOPT_USERAGENT      => 'AlphaStarEcom-Portal-Callback/1.0',
            CURLOPT_PROTOCOLS      => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        ]);
        $resp = (string) curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
    } else {
        $ctx = stream_context_create(['http' => ['method' => 'POST', 'header' => "Content-Type: application/x-www-form-urlencoded\r\n", 'content' => $body, 'timeout' => 20, 'ignore_errors' => true, 'follow_location' => 0]]);
        $resp = (string) @file_get_contents($url, false, $ctx);
        if (isset($http_response_header[0]) && preg_match('#\s(\d{3})\s#', $http_response_header[0], $m)) $code = (int) $m[1];
        if (!$code) $err = 'Could not connect';
    }
    @file_put_contents(dirname(__DIR__) . '/storage/callbacks.log', json_encode(['at' => date('c'), 'url' => $url, 'params' => $params, 'http' => $code, 'error' => $err, 'response' => mb_substr($resp, 0, 500)]) . PHP_EOL, FILE_APPEND | LOCK_EX);
    return ['http' => $code, 'error' => $err, 'response' => mb_substr(trim(strip_tags($resp)), 0, 200)];
}