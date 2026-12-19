<?php
declare(strict_types=1);

function reports_date_range(array $filters = []): array
{
    $to = trim((string)($filters['to'] ?? ''));
    $from = trim((string)($filters['from'] ?? ''));
    $toDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) ? $to : date('Y-m-d');
    $fromDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) ? $from : date('Y-m-d', strtotime($toDate.' -29 days'));
    if ($fromDate > $toDate) [$fromDate, $toDate] = [$toDate, $fromDate];
    return [$fromDate.' 00:00:00', date('Y-m-d 00:00:00', strtotime($toDate.' +1 day')), $fromDate, $toDate];
}

function reports_rows(mysqli $db, string $sql, string $types = '', array $params = []): array
{
    $stmt = $db->prepare($sql);
    if (!$stmt) return [];
    if ($types !== '') $stmt->bind_param($types, ...$params);
    if (!$stmt->execute()) return [];
    $rows = [];
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) $rows[] = $row;
    return $rows;
}

function reports_scalar(mysqli $db, string $sql, string $types = '', array $params = [], int $default = 0): int
{
    $rows = reports_rows($db, $sql, $types, $params);
    if (!$rows) return $default;
    $row = $rows[0];
    return (int)reset($row);
}

/* Inside the admin, the signed-in operator's country limit as SQL (admin_country_scope_sql() in m/admin/inc.php): every
   report, the Orders list and its CSV, and the dashboard money line cover the operator's countries only. '1=1' with no
   limit and outside the admin. */
function reports_scope_sql(string $column): string
{
    return function_exists('admin_country_scope_sql') ? admin_country_scope_sql($column) : '1=1';
}
function reports_member_scope_sql(string $memberIdColumn): string
{
    return function_exists('admin_member_scope_sql') ? admin_member_scope_sql($memberIdColumn) : '1=1';
}

function reports_catalog(): array
{
    return [
        'sales-day' => ['label'=>'Sales by day','columns'=>['day','orders','currency','gross_total','usd_total']],
        'sales-month' => ['label'=>'Sales by month','columns'=>['month','orders','currency','gross_total','usd_total']],
        'sales-product' => ['label'=>'Sales by product','columns'=>['product_id','product','units','currency','gross_total','usd_total']],
        'sales-country' => ['label'=>'Sales by country','columns'=>['country_code','currency','orders','gross_total','usd_total','tax_total']],
        'sales-channel' => ['label'=>'Sales by price channel','columns'=>['price_channel','currency','orders','gross_total','usd_total']],
        'orders' => ['label'=>'Orders list','columns'=>['ref','created_at','email','name','status','payment_status','country_code','price_channel','currency','total','usd_total']],
        'partner-sales' => ['label'=>'Brand Partner sales','columns'=>['member_id','display_name','orders','currency','gross_total','usd_total','bv']],
        'team-volume' => ['label'=>'Team volume','columns'=>['participant_id','volume_type','leg','events','bv']],
        'joining' => ['label'=>'Joining report','columns'=>['member_id','display_name','email','country','status','created_at']],
        'commission-stream' => ['label'=>'Commission by stream','columns'=>['period_ref','week_start','week_end','bonus_type','awards','points']],
        'payouts' => ['label'=>'Payouts','columns'=>['request_ref','participant_id','amount','currency','status','requested_at','approved_at','paid_at']],
        'refunds' => ['label'=>'Refunds','columns'=>['ref','created_at','payment_status','currency','amount_refunded','adjustment_total','adjustments']],
        'vat' => ['label'=>'VAT / tax','columns'=>['country_code','currency','orders','tax_total','gross_total']],
        'stock-movements' => ['label'=>'Stock movements','columns'=>['created_at','product_id','product_name','delta','qty_after','reason','reference','supplier','batch','expiry','operator']],
        'low-stock' => ['label'=>'Low stock','columns'=>['product_id','product_name','sku','qty','threshold']],
        /* the old master-accounts report: one email (one person, m/inc/person_auth.php) holding several member IDs, and
           the grouping the original software kept in user_registration.master_account. Not dated: they list who holds what now. */
        'ids-by-owner' => ['label'=>'IDs by owner','columns'=>['email','ids','member_ids'],'undated'=>true],
        'old-master-accounts' => ['label'=>'Old master accounts','columns'=>['master_id','ids','member_ids'],'undated'=>true],
    ];
}

function report_label(string $type): string
{
    $catalog = reports_catalog();
    return (string)($catalog[$type]['label'] ?? 'Report');
}

/* A report that lists people: it has a name or an email column. */
function report_lists_people(string $type): bool
{
    return (bool)array_intersect(report_columns($type), ['email', 'name', 'display_name', 'member_ids']);
}

/* Which reports an operator role may open. Finance and admin see everything. The read-only viewer sees every report of
   totals and none that lists people by name or email, on screen or as CSV (go-live audit 2026-11-12, #112). Operations
   roles see orders and stock only; legacy single-password admin sessions (no named operator) see all. */
function report_allowed_for_role(string $type): bool
{
    if (!function_exists('admin_operator_auth_requested') || !admin_operator_auth_requested()) return true;
    $role = function_exists('admin_operator_role') ? admin_operator_role() : '';
    if (in_array($role, ['admin', 'finance'], true)) return true;
    if ($role === 'viewer') return !report_lists_people($type);
    $limited = ['support' => ['orders', 'refunds'], 'fulfilment' => ['orders', 'stock-movements', 'low-stock'], 'stockist' => ['stock-movements', 'low-stock']];
    return in_array($type, $limited[$role] ?? [], true);
}

function report_columns(string $type): array
{
    $catalog = reports_catalog();
    return $catalog[$type]['columns'] ?? [];
}

function report_rows(mysqli $db, string $type, array $filters = []): array
{
    [$fromTs, $toTs] = reports_date_range($filters);
    /* a country-limited operator's reports cover their countries only (reports_scope_sql) */
    $paid = "o.amount_captured>0 AND o.payment_status IN ('captured','partially_refunded','refunded') AND ".reports_scope_sql('o.country_code');
    return match ($type) {
        'sales-day' => reports_rows($db, "SELECT DATE(COALESCE(o.paid_at,o.created_at)) day,COUNT(*) orders,o.currency,COALESCE(SUM(o.total),0) gross_total,COALESCE(SUM(o.total/NULLIF(o.sales_rate,0)),0) usd_total FROM m_orders o WHERE {$paid} AND COALESCE(o.paid_at,o.created_at)>=? AND COALESCE(o.paid_at,o.created_at)<? GROUP BY day,o.currency ORDER BY day", 'ss', [$fromTs, $toTs]),
        'sales-month' => reports_rows($db, "SELECT DATE_FORMAT(COALESCE(o.paid_at,o.created_at),'%Y-%m') month,COUNT(*) orders,o.currency,COALESCE(SUM(o.total),0) gross_total,COALESCE(SUM(o.total/NULLIF(o.sales_rate,0)),0) usd_total FROM m_orders o WHERE {$paid} AND COALESCE(o.paid_at,o.created_at)>=? AND COALESCE(o.paid_at,o.created_at)<? GROUP BY month,o.currency ORDER BY month", 'ss', [$fromTs, $toTs]),
        'sales-product' => reports_rows($db, "SELECT oi.product_id,oi.name product,SUM(oi.qty) units,o.currency,COALESCE(SUM(oi.qty*oi.price),0) gross_total,COALESCE(SUM((oi.qty*oi.price)/NULLIF(o.sales_rate,0)),0) usd_total FROM m_order_items oi JOIN m_orders o ON o.id=oi.order_id WHERE {$paid} AND COALESCE(o.paid_at,o.created_at)>=? AND COALESCE(o.paid_at,o.created_at)<? GROUP BY oi.product_id,oi.name,o.currency ORDER BY gross_total DESC", 'ss', [$fromTs, $toTs]),
        'sales-country' => reports_rows($db, "SELECT o.country_code,o.currency,COUNT(*) orders,COALESCE(SUM(o.total),0) gross_total,COALESCE(SUM(o.total/NULLIF(o.sales_rate,0)),0) usd_total,COALESCE(SUM(o.tax),0) tax_total FROM m_orders o WHERE {$paid} AND COALESCE(o.paid_at,o.created_at)>=? AND COALESCE(o.paid_at,o.created_at)<? GROUP BY o.country_code,o.currency ORDER BY gross_total DESC", 'ss', [$fromTs, $toTs]),
        'sales-channel' => reports_rows($db, "SELECT o.price_channel,o.currency,COUNT(*) orders,COALESCE(SUM(o.total),0) gross_total,COALESCE(SUM(o.total/NULLIF(o.sales_rate,0)),0) usd_total FROM m_orders o WHERE {$paid} AND COALESCE(o.paid_at,o.created_at)>=? AND COALESCE(o.paid_at,o.created_at)<? GROUP BY o.price_channel,o.currency ORDER BY gross_total DESC", 'ss', [$fromTs, $toTs]),
        'orders' => reports_orders_query($db, $filters)['rows'],
        'partner-sales' => reports_rows($db, "SELECT o.user_id member_id,COALESCE(NULLIF(p.display_name,''),o.user_id) display_name,COUNT(*) orders,o.currency,COALESCE(SUM(o.total),0) gross_total,COALESCE(SUM(o.total/NULLIF(o.sales_rate,0)),0) usd_total,COALESCE(SUM(o.commissionable_bv),0) bv FROM m_orders o JOIN m_people p ON p.legacy_distributor_id=o.user_id AND p.account_kind='distributor' WHERE {$paid} AND COALESCE(o.paid_at,o.created_at)>=? AND COALESCE(o.paid_at,o.created_at)<? GROUP BY o.user_id,display_name,o.currency ORDER BY gross_total DESC", 'ss', [$fromTs, $toTs]),
        'team-volume' => reports_rows($db, "SELECT participant_id,volume_type,leg,COUNT(*) events,COALESCE(SUM(bv),0) bv FROM m_volume_events ve WHERE occurred_at>=? AND occurred_at<? AND status='captured' AND ".reports_member_scope_sql('ve.participant_id')." GROUP BY participant_id,volume_type,leg ORDER BY bv DESC", 'ss', [$fromTs, $toTs]),
        'joining' => reports_rows($db, "SELECT legacy_distributor_id member_id,display_name,canonical_email email,'' country,status,created_at FROM m_people jp WHERE account_kind='distributor' AND created_at>=? AND created_at<? AND ".reports_member_scope_sql('jp.legacy_distributor_id')." ORDER BY created_at DESC", 'ss', [$fromTs, $toTs]),
        'commission-stream' => reports_rows($db, "SELECT a.period_ref,p.starts_at week_start,p.ends_at week_end,a.bonus_type,COUNT(*) awards,COALESCE(SUM(a.gross_amount-a.reversed_amount),0) points FROM m_compensation_awards a JOIN m_compensation_periods p ON p.period_ref=a.period_ref WHERE p.starts_at>=? AND p.starts_at<? AND ".reports_member_scope_sql('a.participant_id')." GROUP BY a.period_ref,p.starts_at,p.ends_at,a.bonus_type ORDER BY p.starts_at DESC,a.bonus_type", 'ss', [$fromTs, $toTs]),
        'payouts' => reports_rows($db, "SELECT request_ref,participant_id,amount,currency,status,requested_at,approved_at,paid_at FROM m_compensation_payout_requests pr WHERE requested_at>=? AND requested_at<? AND ".(function_exists('admin_payout_scope_sql') ? admin_payout_scope_sql('pr.country_code', 'pr.participant_id') : '1=1')." ORDER BY requested_at DESC", 'ss', [$fromTs, $toTs]),
        'refunds' => reports_rows($db, "SELECT o.ref,o.created_at,o.payment_status,o.currency,o.amount_refunded,COALESCE(SUM(a.amount),0) adjustment_total,COUNT(a.id) adjustments FROM m_orders o LEFT JOIN m_payment_adjustments a ON a.order_ref=o.ref AND a.kind LIKE '%refund%' WHERE (o.amount_refunded>0 OR o.payment_status IN ('refunded','partially_refunded')) AND o.created_at>=? AND o.created_at<? AND ".reports_scope_sql('o.country_code')." GROUP BY o.id,o.ref,o.created_at,o.payment_status,o.currency,o.amount_refunded ORDER BY o.created_at DESC", 'ss', [$fromTs, $toTs]),
        'vat' => reports_rows($db, "SELECT o.country_code,o.currency,COUNT(*) orders,COALESCE(SUM(o.tax),0) tax_total,COALESCE(SUM(o.total),0) gross_total FROM m_orders o WHERE {$paid} AND COALESCE(o.paid_at,o.created_at)>=? AND COALESCE(o.paid_at,o.created_at)<? GROUP BY o.country_code,o.currency ORDER BY tax_total DESC", 'ss', [$fromTs, $toTs]),
        'stock-movements' => reports_rows($db, "SELECT m.created_at,m.product_id,p.product_name,m.delta,m.qty_after,m.reason,m.reference,m.supplier,m.batch,m.expiry,m.operator FROM m_stock_movements m LEFT JOIN eshop_products p ON p.product_id=m.product_id WHERE m.created_at>=? AND m.created_at<? ORDER BY m.id DESC", 'ss', [$fromTs, $toTs]),
        'low-stock' => reports_low_stock($db),
        'ids-by-owner' => reports_ids_by_owner($db),
        'old-master-accounts' => reports_old_master_accounts($db),
        default => [],
    };
}

/* Each email (one person, m/inc/person_auth.php) holding more than one member ID, with the IDs. MySQL cuts a
   GROUP_CONCAT list at 1024 bytes unless told otherwise, and one email can hold dozens of IDs. */
function reports_ids_by_owner(mysqli $db): array
{
    $db->query('SET SESSION group_concat_max_len=1048576');
    return reports_rows($db, "SELECT p.canonical_email email,COUNT(*) ids,GROUP_CONCAT(p.legacy_distributor_id ORDER BY p.legacy_distributor_id SEPARATOR ', ') member_ids FROM m_people p WHERE p.account_kind='distributor' AND COALESCE(p.canonical_email,'')<>'' AND COALESCE(p.legacy_distributor_id,'')<>'' AND ".reports_member_scope_sql('p.legacy_distributor_id')." GROUP BY p.canonical_email HAVING COUNT(*)>1 ORDER BY ids DESC,email LIMIT 2000");
}

/* The original software's master accounts, from the preserved copy of its user_registration rows (the newest version of
   each, m_legacy_record_versions): each master ID with the member IDs that named it, the master itself counted when it
   is one of them. A country-limited operator sees only the IDs in their countries, and a group only when two or more are.
   The master must itself be a preserved ID the operator may see, as the old report listed only real users: a master
   outside their countries, or one that names no ID, forms no group. */
function reports_old_master_accounts(mysqli $db): array
{
    $rows = reports_rows($db, "SELECT v.subject_id member_id,JSON_UNQUOTE(JSON_EXTRACT(v.payload_json,'$.master_account')) master_id FROM m_legacy_record_versions v
        WHERE v.source_table='user_registration' AND v.subject_id<>'' AND v.id=(SELECT MAX(x.id) FROM m_legacy_record_versions x WHERE x.source_table='user_registration' AND x.source_pk=v.source_pk)
        AND ".reports_member_scope_sql('v.subject_id'));
    $seen = []; $groups = [];
    foreach ($rows as $row) {
        $member = trim((string)$row['member_id']); $master = trim((string)($row['master_id'] ?? ''));
        $seen[$member] = true;
        if ($master !== '' && strtolower($master) !== 'null') $groups[$master][$member] = $member;
    }
    $out = [];
    foreach ($groups as $master => $members) {
        if (!isset($seen[$master])) continue;
        $members[$master] = $master;
        if (count($members) < 2) continue;
        sort($members, SORT_STRING);
        $out[] = ['master_id' => (string)$master, 'ids' => count($members), 'member_ids' => implode(', ', $members)];
    }
    usort($out, static fn(array $a, array $b): int => [$b['ids'], $a['master_id']] <=> [$a['ids'], $b['master_id']]);
    return $out;
}

/* Report rows as a person reads them: US-dollar values to the cent, never '470.875000' (go-live audit 2026-11-12, #111).
   The stored amounts are not touched; this is the on-screen table and the CSV. */
function report_rows_display(array $rows): array
{
    foreach ($rows as $i => $row) {
        if (isset($row['usd_total']) && is_numeric($row['usd_total'])) $rows[$i]['usd_total'] = number_format((float)$row['usd_total'], 2, '.', '');
    }
    return $rows;
}

/* Column headings in plain words. "gross_total" is order totals (products, delivery and tax) in every report except
   Sales by product and Brand Partner sales, where it is named for what it adds up. */
function report_column_label(string $type, string $column): string
{
    $labels = [
        'gross_total' => $type === 'sales-product' ? 'Product sales (no delivery or tax)' : 'Order totals (with delivery and tax)',
        'usd_total' => 'US$ value',
        'tax_total' => 'Tax / VAT',
        'bv' => 'BV',
        'qty' => 'In stock',
        'threshold' => 'Alert at or under',
        'sku' => 'SKU',
        'ref' => 'Order',
        'ids' => 'Member IDs held',
        'member_ids' => 'Member IDs',
        'master_id' => 'Master ID',
    ];
    return $labels[$column] ?? str_replace('_', ' ', ucfirst($column));
}

/* Low stock as the shelf really is. A pack has no stock of its own: it ships as bottles, so it is counted by how many
   of it the bottles in stock can make (pack_stock) and listed only when that number is at or under the alert level.
   A pack row used to read 0 for ever, which taught the owner to ignore the alert (go-live audit 2026-11-12, #108). */
function reports_low_stock(mysqli $db): array
{
    $rows = function_exists('stock_low_items') ? stock_low_items($db) : [];
    if (!$rows || !function_exists('pack_stock') || !function_exists('pack_items')) return $rows;
    $out = [];
    foreach ($rows as $row) {
        $id = (int)$row['product_id'];
        if (pack_items($id)) {
            $made = pack_stock(['product_id' => $id, 'qty' => $row['qty']]);
            if ($made > (int)$row['threshold']) continue;
            $row['qty'] = $made;
        }
        $out[] = $row;
    }
    usort($out, static fn(array $a, array $b): int => [(int)$a['qty'], (string)$a['product_name']] <=> [(int)$b['qty'], (string)$b['product_name']]);
    return $out;
}

/* The dashboard's money line, in US-dollar value (each order at its own frozen sales rate), all time.
   An order counts once it has been paid, whatever happened next: a partly refunded order keeps its captured amount
   here and its refund comes off once, in 'refunded_usd' (it used to vanish from the captured figure while its refund
   was still shown; go-live audit 2026-11-12, #41). net_usd = captured_usd - refunded_usd. */
function reports_revenue_summary(mysqli $db): array
{
    $paid = "amount_captured>0 AND payment_status IN ('captured','partially_refunded','refunded') AND ".reports_scope_sql('country_code');
    $row = reports_rows($db, "SELECT COUNT(*) orders,COALESCE(SUM(amount_captured/NULLIF(sales_rate,0)),0) captured,
        COALESCE(SUM(amount_refunded/NULLIF(sales_rate,0)),0) refunded FROM m_orders WHERE {$paid}")[0] ?? [];
    $captured = round((float)($row['captured'] ?? 0), 2);
    $refunded = round((float)($row['refunded'] ?? 0), 2);
    return ['orders' => (int)($row['orders'] ?? 0), 'captured_usd' => $captured, 'refunded_usd' => $refunded, 'net_usd' => round($captured - $refunded, 2)];
}

/* Paid orders by where they came from: the first touch's UTM source and campaign, and whether that visit came from an ad
   click (the click id the platform adds to the link: Meta, Google, TikTok, Microsoft). $where picks the orders and
   $revenue is the money each counts (the dashboard takes refunds off, Finance does not). Each row: source ('direct'
   when none), campaign, ad_click ('' when none), orders, revenue. A database without the click-id columns (migration
   068 not run yet) gets the same rows with ad_click blank. */
function reports_sales_by_source(mysqli $db, string $where, string $revenue, int $limit): array
{
    $limit = max(1, min(100, $limit));
    $click = "CASE WHEN COALESCE(fbclid,'')<>'' THEN 'Meta click'
        WHEN COALESCE(gclid,'')<>'' OR COALESCE(gbraid,'')<>'' OR COALESCE(wbraid,'')<>'' THEN 'Google click'
        WHEN COALESCE(ttclid,'')<>'' THEN 'TikTok click' WHEN COALESCE(msclkid,'')<>'' THEN 'Microsoft click' ELSE '' END";
    $sql = static function (string $clickSql) use ($where, $revenue, $limit): string {
        return "SELECT COALESCE(NULLIF(utm_source,''),'direct') source, COALESCE(utm_campaign,'') campaign, {$clickSql} ad_click,
            COUNT(*) orders, COALESCE(SUM({$revenue}),0) revenue
            FROM m_orders WHERE {$where} GROUP BY 1,2,3 ORDER BY revenue DESC, orders DESC LIMIT {$limit}";
    };
    $stmt = @$db->prepare($sql($click));
    if (!$stmt) return reports_rows($db, $sql("''"));
    if (!$stmt->execute()) return [];
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function reports_orders_filters(array $src): array
{
    return [
        'q' => substr(trim((string)($src['q'] ?? '')), 0, 120),
        'status' => substr(trim((string)($src['status'] ?? '')), 0, 32),
        'payment_status' => substr(trim((string)($src['payment_status'] ?? '')), 0, 32),
        'country' => strtoupper(substr(trim((string)($src['country'] ?? '')), 0, 2)),
        'channel' => substr(trim((string)($src['channel'] ?? '')), 0, 32),
        'location' => substr(trim((string)($src['location'] ?? '')), 0, 80),   /* the depot an order is routed to; Admin > Orders sets it for a stockist sign-in */
        /* the dates the list really uses: with none chosen that is the last 30 days, and the page shows them in its
           date boxes instead of leaving the boxes empty (go-live audit 2026-11-12, #40) */
        'from' => reports_date_range($src)[2],
        'to' => reports_date_range($src)[3],
        'per_page' => in_array((int)($src['per_page'] ?? 25), [25,50,100], true) ? (int)($src['per_page'] ?? 25) : 25,
        'page' => max(1, (int)($src['page'] ?? 1)),
    ];
}

/* True when the visitor chose no dates, so the list is on its standing 30-day window. */
function reports_orders_default_dates(array $src): bool
{
    return !preg_match('/^\d{4}-\d{2}-\d{2}$/', trim((string)($src['from'] ?? ''))) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', trim((string)($src['to'] ?? '')));
}

function reports_orders_where(array $filters): array
{
    [$fromTs, $toTs] = reports_date_range($filters);
    $where = ['o.created_at>=?', 'o.created_at<?', reports_scope_sql('o.country_code')];
    $types = 'ss';
    $params = [$fromTs, $toTs];
    foreach (['status'=>'status','payment_status'=>'payment_status','country'=>'country_code','channel'=>'price_channel','location'=>'fulfillment_location'] as $key => $column) {
        if (($filters[$key] ?? '') !== '') { $where[] = "o.{$column}=?"; $types .= 's'; $params[] = (string)$filters[$key]; }
    }
    if (($filters['q'] ?? '') !== '') {
        $like = '%'.$filters['q'].'%';
        $where[] = '(o.ref LIKE ? OR o.email LIKE ? OR o.name LIKE ?)';
        $types .= 'sss';
        array_push($params, $like, $like, $like);
    }
    return [implode(' AND ', $where), $types, $params];
}

function reports_orders_query(mysqli $db, array $filters = []): array
{
    $filters = reports_orders_filters($filters);
    [$where, $types, $params] = reports_orders_where($filters);
    $total = reports_scalar($db, "SELECT COUNT(*) total FROM m_orders o WHERE {$where}", $types, $params);
    $per = $filters['per_page'];
    $pages = max(1, (int)ceil($total / $per));
    $page = min($filters['page'], $pages);
    $offset = ($page - 1) * $per;
    $sql = "SELECT o.id,o.ref,o.created_at,o.email,o.name,o.status,o.payment_status,o.country_code,o.price_channel,o.currency,o.total,(o.total/NULLIF(o.sales_rate,0)) usd_total,o.source,o.is_subscription,o.payment_provider,o.payment_reference FROM m_orders o WHERE {$where} ORDER BY o.id DESC LIMIT ? OFFSET ?";
    $rows = reports_rows($db, $sql, $types.'ii', array_merge($params, [$per, $offset]));
    return ['rows'=>$rows, 'total'=>$total, 'page'=>$page, 'pages'=>$pages, 'per_page'=>$per, 'filters'=>$filters];
}

function report_csv_string(array $headers, array $rows): string
{
    $out = fopen('php://temp', 'r+');
    fputcsv($out, csv_safe_row($headers), ',', '"', '');
    foreach ($rows as $row) {
        $line = [];
        foreach ($headers as $header) $line[] = $row[$header] ?? '';
        fputcsv($out, csv_safe_row($line), ',', '"', '');
    }
    rewind($out);
    return (string)stream_get_contents($out);
}

function report_csv_download(string $filename, array $headers, array $rows): void
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="'.$filename.'"');
    echo report_csv_string($headers, $rows);
}

/* A live admin session by the same rules as admin_guard() (30 minutes idle, 12 hours absolute,
   named operator still enabled with the same role), checked without redirecting. */
function invoice_admin_session_ok(): bool
{
    if (empty($_SESSION['m_admin'])) return false;
    $now = time();
    if ((int)($_SESSION['m_admin_last_seen'] ?? 0) < $now - 1800 || (int)($_SESSION['m_admin_authenticated_at'] ?? 0) < $now - 43200) return false;
    if (function_exists('admin_operator_auth_requested') && admin_operator_auth_requested()) {
        $op = function_exists('admin_operator_by_id') ? admin_operator_by_id((string)($_SESSION['m_admin_operator_id'] ?? '')) : null;
        if (!$op || !hash_equals((string)$op['role'], (string)($_SESSION['m_admin_role'] ?? '')) || !hash_equals((string)$op['email'], (string)($_SESSION['m_admin_email'] ?? ''))
            || (int)($op['session_version'] ?? 1) !== (int)($_SESSION['m_admin_session_version'] ?? 1)) return false;
    }
    return true;
}

function invoice_operator_role_allowed(string $role): bool
{
    if ($role === 'legacy') return true;   /* the single shared admin login (no named operators) is the full admin */
    return function_exists('admin_operator_route_allowed') && admin_operator_route_allowed('orders.php', $role);
}

function invoice_order_allowed(array $order): bool
{
    /* a signed-in operator sees a customer's invoice only when their role may open the orders page: a viewer or a marketing
       operator is refused there and must be refused here too (audit 2026-10-18, gap 9) */
    $operator = '';
    $role = function_exists('admin_operator_role') ? admin_operator_role() : 'legacy';
    if (invoice_admin_session_ok() && invoice_operator_role_allowed($role)
        /* a live-site sign-in with no authenticator code opens Admin > Admin users only, so no invoices (audit 2026-11-12, #9) */
        && !(function_exists('admin_session_setup_only') && admin_session_setup_only())
        /* a stockist opens the invoices of orders routed to its own depot, as in Admin > Orders (audit 2026-11-12, #43) */
        && ($role !== 'stockist' || (function_exists('admin_operator_warehouse_scope') && ($depot = admin_operator_warehouse_scope()) !== '' && hash_equals($depot, (string)($order['fulfillment_location'] ?? ''))))
        /* a country-limited operator opens the invoices of their countries' orders only, as in Admin > Orders */
        && (!function_exists('admin_country_allowed') || admin_country_allowed((string)($order['country_code'] ?? '')))) {
        $operator = (function_exists('admin_operator_id') ? admin_operator_id() : '') ?: 'admin';
    }
    $cu = function_exists('current_user') ? current_user() : null;
    $person = function_exists('business_current_person') ? business_current_person() : null;
    return invoice_order_access_allowed($order, $cu, $person, $operator);
}

function invoice_order_access_allowed(array $order, ?array $customer = null, ?array $businessPerson = null, string $operator = ''): bool
{
    if (trim($operator) !== '') return true;
    if ($customer && (string)($order['user_id'] ?? '') !== '' && hash_equals((string)$order['user_id'], (string)($customer['user_id'] ?? ''))) return true;
    if ($customer && (string)($order['email'] ?? '') !== '' && strcasecmp((string)$order['email'], (string)($customer['email'] ?? '')) === 0
        && function_exists('customer_email_verified') && customer_email_verified((string)$customer['email'])) return true;   /* by email only once verified */
    if (!$businessPerson) return false;
    if ((string)($businessPerson['legacy_distributor_id'] ?? '') !== '' && hash_equals((string)$order['user_id'], (string)$businessPerson['legacy_distributor_id'])) return true;
    return (string)($businessPerson['person_ref'] ?? '') !== '' && hash_equals((string)($order['purchaser_person_ref'] ?? ''), (string)$businessPerson['person_ref']);
}
