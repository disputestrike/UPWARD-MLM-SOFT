<?php
declare(strict_types=1);

/*
 * Growth numbers: what a customer is worth and what one may cost (Admin > Growth numbers).
 * Orders are the carried-over orders (m_legacy_orders, paid in the old system) plus every order
 * captured here (m_orders). A customer is one buyer key: the member id on partner orders,
 * otherwise the email. Nothing is estimated; every figure is a count or a sum over those rows.
 */

/* The order rows the numbers are built from, for one period: 'all', '12m' or '90d'. */
function growth_base_sql(string $period): string
{
    $hasLegacy = (int)a_scalar("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='m_legacy_orders'") > 0;
    $live = "SELECT COALESCE(NULLIF(user_id,''), LOWER(email)) k, COALESCE(amount_captured/NULLIF(sales_rate,0), amount_captured) total, COALESCE(paid_at,created_at) dt,
               CASE WHEN price_channel LIKE 'member%' THEN 'partner' ELSE 'customer' END who, COALESCE(is_subscription,0) sub
             FROM m_orders WHERE payment_status='captured' AND amount_captured>0";
    $legacy = "SELECT purchaser_id k, total_amount total, purchased_at dt, CASE WHEN channel='distributor' THEN 'partner' ELSE 'customer' END who, 0 sub FROM m_legacy_orders";
    $union = $hasLegacy ? "($legacy) UNION ALL ($live)" : $live;
    $since = $period === '12m' ? "WHERE dt >= NOW()-INTERVAL 12 MONTH" : ($period === '90d' ? "WHERE dt >= NOW()-INTERVAL 90 DAY" : '');
    return "SELECT * FROM ($union) o $since";
}

/* Every number on the page. Keys: orders, customers, revenue, sub_orders, repeat, aov, per_customer,
   repeat_rate (percent), ltv (revenue per customer), ceiling (ltv/3), sub_share (percent), active_subs,
   first_dt, last_dt, who (rows: who, n, c, rev), months (rows: m, n, c, rev), has_legacy. */
function growth_numbers(string $period = 'all'): array
{
    if (!in_array($period, ['all', '12m', '90d'], true)) $period = 'all';
    $base = growth_base_sql($period);
    $t = a_rows("SELECT COUNT(*) n, COUNT(DISTINCT k) c, COALESCE(SUM(total),0) rev, COALESCE(SUM(sub=1),0) subs, MIN(dt) first_dt, MAX(dt) last_dt FROM ($base) t");
    $t = $t[0] ?? ['n' => 0, 'c' => 0, 'rev' => 0, 'subs' => 0, 'first_dt' => null, 'last_dt' => null];
    $n = ['period' => $period, 'orders' => (int)$t['n'], 'customers' => (int)$t['c'], 'revenue' => (float)$t['rev'], 'sub_orders' => (int)$t['subs'],
          'first_dt' => $t['first_dt'], 'last_dt' => $t['last_dt']];
    $n['repeat'] = (int)a_scalar("SELECT COUNT(*) FROM (SELECT k FROM ($base) t GROUP BY k HAVING COUNT(*)>1) r");
    $n['who'] = a_rows("SELECT who, COUNT(*) n, COUNT(DISTINCT k) c, COALESCE(SUM(total),0) rev FROM ($base) t GROUP BY who ORDER BY who");
    $n['months'] = a_rows("SELECT DATE_FORMAT(dt,'%Y-%m') m, COUNT(*) n, COUNT(DISTINCT k) c, COALESCE(SUM(total),0) rev FROM ($base) t GROUP BY DATE_FORMAT(dt,'%Y-%m') ORDER BY m DESC LIMIT 12");
    $n['active_subs'] = (int)a_scalar("SELECT COUNT(*) FROM m_subscriptions WHERE status='active'");
    $n['has_legacy'] = strpos($base, 'm_legacy_orders') !== false;
    $n['aov'] = $n['orders'] > 0 ? $n['revenue'] / $n['orders'] : 0.0;
    $n['per_customer'] = $n['customers'] > 0 ? $n['orders'] / $n['customers'] : 0.0;
    $n['repeat_rate'] = $n['customers'] > 0 ? 100 * $n['repeat'] / $n['customers'] : 0.0;
    $n['ltv'] = $n['customers'] > 0 ? $n['revenue'] / $n['customers'] : 0.0;   /* money received per buyer: the floor, not a forecast */
    $n['ceiling'] = $n['ltv'] / 3;                                             /* the most a customer may cost at 3:1 */
    $n['sub_share'] = $n['orders'] > 0 ? 100 * $n['sub_orders'] / $n['orders'] : 0.0;
    return $n;
}

/* LTV against the cost to win a customer. Keys: cac, ratio (null until a cost is entered), payback
   (orders needed to earn the cost back), verdict [headline, reason]. The 3:1 line is the playbook's. */
function growth_verdict(array $n, float $cac): array
{
    $ratio = $cac > 0 ? $n['ltv'] / $cac : null;
    $payback = $cac > 0 && $n['aov'] > 0 ? (int)ceil($cac / $n['aov']) : null;
    if ($ratio === null) $v = ['Enter the cost to win a customer.', 'Until ads run there is nothing to divide by. The ceiling is what you may pay per new customer.'];
    elseif ($ratio >= 3) $v = ['Healthy. Spend more.', 'Three dollars back for every dollar spent is the line to scale past.'];
    elseif ($ratio >= 2) $v = ['Watch it.', 'Between 2 and 3: raise the order value (packs, routine tiers, Smartship) before raising the budget.'];
    else $v = ['Stop and fix the offer or the creative.', 'Under 2 the ads lose money once product and shipping are paid.'];
    return ['cac' => $cac, 'ratio' => $ratio, 'payback' => $payback, 'verdict' => $v];
}

/* The saved cost to win a customer (Admin > Growth numbers or Admin > Switches), 0 when blank. */
function growth_cac(): float
{
    $v = ops_value('GROWTH_CAC_USD');
    return $v !== '' && is_numeric($v) ? (float)$v : 0.0;
}

/* True when the table has the column (the funnel reads columns later migrations add). */
function growth_has_column(mysqli $db, string $table, string $column): bool
{
    static $seen = [];
    $key = $table.'.'.$column;
    if (!array_key_exists($key, $seen)) {
        $stmt = $db->prepare('SELECT 1 FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=? LIMIT 1');
        $ok = false;
        if ($stmt) { $stmt->bind_param('ss', $table, $column); if ($stmt->execute()) $ok = (bool)$stmt->get_result()->fetch_row(); }
        $seen[$key] = $ok;
    }
    return $seen[$key];
}

/*
 * The funnel by ad source (Admin > Growth numbers, "By ad source"): one row for each first touch, by utm_source,
 * utm_campaign and utm_content, over a date range ($range: from and to, YYYY-MM-DD; the last 30 days when not given).
 * Everyone is credited to the link that first brought them, as their orders and leads are.
 *   sessions, views, carts, checkouts: from m_events, the visits (distinct visit ids with a PageView) and the
 *     ViewContent, AddToCart and InitiateCheckout events the browser sent. Only visitors who accepted cookies send
 *     events, and only events since migration 070 carry a visit, so these count fewer people than the orders do.
 *   orders, revenue: paid orders created in the range (captured, partly or fully refunded), revenue in US dollars at
 *     each order's own rate, after refunds. clicked: those whose first touch carried an ad click id (migration 068).
 *   leads: email sign-ups first recorded in the range (m_leads).
 * Rates per row: conversion (orders per session, percent), per_session (revenue per session), click_share (percent of
 * orders from an ad click); null where the divisor is 0. Returns from, to, rows (at most $limit, most sessions first),
 * total (the same fields over every row; sessions counted once across rows), more (rows left out), has_visits,
 * has_clicks.
 */
function growth_funnel(mysqli $db, array $range = [], int $limit = 200): array
{
    [$fromTs, $toTs, $fromDate, $toDate] = reports_date_range($range);
    $blank = ['sessions' => 0, 'views' => 0, 'carts' => 0, 'checkouts' => 0, 'orders' => 0, 'revenue' => 0.0, 'clicked' => 0, 'leads' => 0];
    $rows = [];
    $add = static function (array $r, array $values) use (&$rows, $blank): void {
        $s = trim((string)$r['s']); $c = trim((string)$r['c']); $ct = trim((string)$r['ct']);
        $key = mb_strtolower($s)."\x1f".mb_strtolower($c)."\x1f".mb_strtolower($ct);   /* MySQL groups without regard to case */
        if (!isset($rows[$key])) $rows[$key] = ['source' => $s, 'campaign' => $c, 'content' => $ct] + $blank;
        foreach ($values as $k => $v) $rows[$key][$k] += $v;
    };
    $src = "COALESCE(NULLIF(TRIM(utm_source),''),'direct')";
    $hasVisits = growth_has_column($db, 'm_events', 'visit_id') && growth_has_column($db, 'm_events', 'utm_content');
    $totalSessions = 0;
    if ($hasVisits) {
        $where = "source='web' AND visit_id IS NOT NULL AND name IN ('PageView','ViewContent','AddToCart','InitiateCheckout') AND created_at>=? AND created_at<?";
        foreach (reports_rows($db, "SELECT {$src} s, COALESCE(utm_campaign,'') c, COALESCE(utm_content,'') ct,
            COUNT(DISTINCT CASE WHEN name='PageView' THEN visit_id END) sessions, SUM(name='ViewContent') views, SUM(name='AddToCart') carts,
            SUM(name='InitiateCheckout') checkouts FROM m_events WHERE {$where} GROUP BY 1,2,3", 'ss', [$fromTs, $toTs]) as $r) {
            $add($r, ['sessions' => (int)$r['sessions'], 'views' => (int)$r['views'], 'carts' => (int)$r['carts'], 'checkouts' => (int)$r['checkouts']]);
        }
        $totalSessions = reports_scalar($db, "SELECT COUNT(DISTINCT visit_id) FROM m_events WHERE source='web' AND visit_id IS NOT NULL AND name='PageView' AND created_at>=? AND created_at<?", 'ss', [$fromTs, $toTs]);
    }
    $hasClicks = growth_has_column($db, 'm_orders', 'fbclid');
    $clickSql = $hasClicks
        ? "SUM(COALESCE(fbclid,'')<>'' OR COALESCE(gclid,'')<>'' OR COALESCE(gbraid,'')<>'' OR COALESCE(wbraid,'')<>'' OR COALESCE(ttclid,'')<>'' OR COALESCE(msclkid,'')<>'')"
        : '0';
    $net = 'amount_captured-COALESCE(amount_refunded,0)';
    foreach (reports_rows($db, "SELECT {$src} s, COALESCE(utm_campaign,'') c, COALESCE(utm_content,'') ct, COUNT(*) orders,
        COALESCE(SUM(COALESCE(({$net})/NULLIF(sales_rate,0), {$net})),0) revenue, {$clickSql} clicked
        FROM m_orders WHERE payment_status IN ('captured','partially_refunded','refunded') AND amount_captured>0 AND created_at>=? AND created_at<?
        GROUP BY 1,2,3", 'ss', [$fromTs, $toTs]) as $r) {
        $add($r, ['orders' => (int)$r['orders'], 'revenue' => (float)$r['revenue'], 'clicked' => (int)$r['clicked']]);
    }
    $leadContent = growth_has_column($db, 'm_leads', 'utm_content') ? "COALESCE(utm_content,'')" : "''";
    foreach (reports_rows($db, "SELECT {$src} s, COALESCE(utm_campaign,'') c, {$leadContent} ct, COUNT(*) leads
        FROM m_leads WHERE created_at>=? AND created_at<? GROUP BY 1,2,3", 'ss', [$fromTs, $toTs]) as $r) {
        $add($r, ['leads' => (int)$r['leads']]);
    }
    $rates = static function (array $r): array {
        $r['revenue'] = round((float)$r['revenue'], 2);
        $r['conversion'] = $r['sessions'] > 0 ? 100 * $r['orders'] / $r['sessions'] : null;
        $r['per_session'] = $r['sessions'] > 0 ? $r['revenue'] / $r['sessions'] : null;
        $r['click_share'] = $r['orders'] > 0 ? 100 * $r['clicked'] / $r['orders'] : null;
        return $r;
    };
    $total = ['source' => '', 'campaign' => '', 'content' => ''] + $blank;
    foreach ($rows as $r) foreach (array_keys($blank) as $k) $total[$k] += $r[$k];
    if ($hasVisits) $total['sessions'] = $totalSessions;
    $list = array_map($rates, array_values($rows));
    usort($list, static fn(array $a, array $b): int => [$b['sessions'], $b['orders'], $b['revenue'], $b['leads']] <=> [$a['sessions'], $a['orders'], $a['revenue'], $a['leads']]);
    $limit = max(1, min(1000, $limit));
    return ['from' => $fromDate, 'to' => $toDate, 'rows' => array_slice($list, 0, $limit), 'more' => max(0, count($list) - $limit),
        'total' => $rates($total), 'has_visits' => $hasVisits, 'has_clicks' => $hasClicks];
}
