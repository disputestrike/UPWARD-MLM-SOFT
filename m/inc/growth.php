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
