<?php
declare(strict_types=1);
/*
 * Admin > Growth numbers: what a customer is worth, what one costs, and the ratio between them.
 * The figures come from m/inc/growth.php (orders in this database, nothing estimated). The owner
 * types the cost to win a customer (ad spend / new customers, from the ad account) and the page
 * turns it into LTV:CAC and a verdict. The 3:1 target is from docs/GROWTH-PLAYBOOK.md.
 */
require_once __DIR__.'/inc.php';
require_once __DIR__.'/../inc/growth.php';
require_once __DIR__.'/../inc/quiz_engine.php';
admin_guard();
/* Every figure here covers every country: the carried-over orders, visits, sign-ups and quiz answers record no country,
   and the cost to win a customer is one company figure. So an operator limited to some countries (admin_country_scope()
   in inc.php) is told so and shown none of them, as docs/ADMIN-ROLES.md says. */
if (admin_country_limited()) {
    admin_head('Growth numbers', 'growth');
    admin_pagehead('Growth numbers', 'What a customer is worth, what one costs, and whether the ratio allows more ad spend.');
    echo '<div class="adm-panel" data-q="growth-limited"><p>These numbers cover every country, so only an operator without a country limit sees them. '.esc(admin_country_scope_label()).' Your countries\' paid orders by source are on the Dashboard.</p></div>';
    admin_foot();
    return;
}
$db = db();
$canEdit = admin_role_allows(['admin']);
$operator = function_exists('admin_operator_id') ? (string)admin_operator_id() : '';
$message = ''; $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canEdit) { http_response_code(403); exit('Sign in as a named admin operator to change this value.'); }
    $cac = trim((string)($_POST['cac'] ?? ''));
    if (!csrf_ok($_POST['csrf'] ?? '')) $error = 'Your session expired. Please retry.';
    elseif (!$db) $error = 'The database is not available.';
    elseif ($cac !== '' && !preg_match('/^\d{1,6}(\.\d{1,2})?$/', $cac)) $error = 'Enter a dollar amount such as 24.50, or leave it blank.';
    else {
        try { ops_save($db, 'GROWTH_CAC_USD', $cac, $operator, 'Growth numbers page'); $message = $cac === '' ? 'Cleared.' : 'Saved.'; }
        catch (Throwable $e) { $error = 'That value could not be saved.'; }
    }
}

$period = (string)($_GET['period'] ?? 'all');
if (!in_array($period, ['all', '12m', '90d'], true)) $period = 'all';
$periods = ['all' => 'All time', '12m' => 'Last 12 months', '90d' => 'Last 90 days'];
$n = growth_numbers($period);
$cacValue = ops_value('GROWTH_CAC_USD');
$g = growth_verdict($n, growth_cac());
$quiz = quiz_summary($period === '90d' ? 90 : ($period === '12m' ? 365 : 0));
/* the funnel by ad source, for the dates chosen (the last 30 days when none are) */
$funnel = $db ? growth_funnel($db, ['from' => is_string($_GET['from'] ?? null) ? $_GET['from'] : '', 'to' => is_string($_GET['to'] ?? null) ? $_GET['to'] : '']) : null;
$pct = static fn(?float $v): string => $v === null ? '-' : number_format($v, 1).'%';

$usd = static fn(float $v): string => '$'.number_format($v, 2);
function gcard(string $label, string $value, string $sub = ''): void {
    echo '<div class="dstat"><div class="dlab">'.esc($label).'</div><div class="dval">'.esc($value).'</div>'.($sub !== '' ? '<div class="dsub">'.esc($sub).'</div>' : '').'</div>';
}

admin_head('Growth numbers', 'growth');
admin_pagehead('Growth numbers', 'What a customer is worth, what one costs, and whether the ratio allows more ad spend. Computed from the orders in this database.');
if ($message) echo '<div class="auth-alert adm-ok">'.esc($message).'</div>';
if ($error) echo '<div class="auth-alert">'.esc($error).'</div>';
?>
<div class="adm-panel" style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center">
  <?php foreach ($periods as $k => $label): ?>
    <a class="btn <?= $k === $period ? 'btn-teal' : 'btn-out' ?> bo-sm" href="/m/admin/growth.php?period=<?= esc($k) ?>"><?= esc($label) ?></a>
  <?php endforeach; ?>
  <span class="adm-muted" style="margin-left:auto"><?= $n['first_dt'] ? esc(substr((string)$n['first_dt'], 0, 10)).' to '.esc(substr((string)$n['last_dt'], 0, 10)) : 'No orders in this period' ?></span>
</div>

<div class="dsec-label">What a customer is worth</div>
<div class="dgrid">
  <?php gcard('Orders', number_format($n['orders']), $n['has_legacy'] ? 'carried-over orders plus captured orders here' : 'captured orders'); ?>
  <?php gcard('Customers', number_format($n['customers']), 'distinct buyers'); ?>
  <?php gcard('Average order value', $usd($n['aov']), 'revenue divided by orders'); ?>
  <?php gcard('Orders per customer', number_format($n['per_customer'], 1), 'over the period'); ?>
  <?php gcard('Repeat buyers', number_format($n['repeat_rate'], 0).'%', number_format($n['repeat']).' of '.number_format($n['customers']).' bought more than once'); ?>
  <?php gcard('Revenue per customer', $usd($n['ltv']), 'the LTV figure used below'); ?>
  <?php gcard('Smartship orders', number_format($n['sub_share'], 0).'%', number_format($n['sub_orders']).' orders on Smartship, '.number_format($n['active_subs']).' active now'); ?>
</div>

<div class="dsec-label">What a customer costs</div>
<div class="dcols">
  <div class="dpanel">
    <h3>LTV : CAC</h3>
    <form method="post" action="/m/admin/growth.php?period=<?= esc($period) ?>">
      <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
      <label class="field"><span>Cost to win a customer (USD) <span class="adm-muted">&middot; a month's ad spend divided by the new customers it brought</span></span>
        <input type="text" name="cac" inputmode="decimal" value="<?= esc($cacValue) ?>" placeholder="e.g. 24.50" maxlength="12"<?= $canEdit && !ops_forced_by_server('GROWTH_CAC_USD') ? '' : ' readonly' ?>></label>
      <?php if ($canEdit): ?><div class="adm-form-actions"><button class="btn bo-sm" type="submit">Save</button></div><?php endif; ?>
    </form>
    <div class="dgrid" style="margin-top:1rem">
      <?php gcard('LTV : CAC', $g['ratio'] === null ? '-' : number_format($g['ratio'], 1).' : 1', $g['ratio'] === null ? 'needs the cost above' : $usd($n['ltv']).' per customer over '.$usd($g['cac'])); ?>
      <?php gcard('Ceiling at 3 : 1', $usd($n['ceiling']), 'the most a customer may cost'); ?>
      <?php gcard('Orders to pay back', $g['payback'] === null ? '-' : number_format($g['payback']), $g['payback'] === null ? '' : 'at '.$usd($n['aov']).' per order'); ?>
    </div>
    <p style="margin-top:1rem"><b><?= esc($g['verdict'][0]) ?></b> <span class="adm-muted"><?= esc($g['verdict'][1]) ?></span></p>
  </div>
  <div class="dpanel">
    <h3>Who buys</h3>
    <table class="dtable"><thead><tr><th>Buyer</th><th>Orders</th><th>Buyers</th><th>Revenue</th><th>Per buyer</th></tr></thead><tbody>
    <?php if (!$n['who']): ?><tr><td colspan="5" class="adm-muted">No orders in this period.</td></tr>
    <?php else: foreach ($n['who'] as $w): $wc = (int)$w['c']; ?>
      <tr><td><?= $w['who'] === 'partner' ? 'Brand Partners' : 'Customers' ?></td><td><?= number_format((int)$w['n']) ?></td><td><?= number_format($wc) ?></td><td><?= esc($usd((float)$w['rev'])) ?></td><td><?= esc($usd($wc > 0 ? (float)$w['rev'] / $wc : 0)) ?></td></tr>
    <?php endforeach; endif; ?>
    </tbody></table>
    <p class="adm-muted" style="margin-top:.8rem;font-size:.85rem">Partner orders are the carried-over distributor channel plus member-placed orders here. Ads win customers, so once ads run read the LTV against the Customers row.</p>
  </div>
</div>

<div class="dcols">
  <div class="dpanel">
    <h3>By month</h3>
    <table class="dtable"><thead><tr><th>Month</th><th>Orders</th><th>Buyers</th><th>Revenue</th><th>AOV</th></tr></thead><tbody>
    <?php if (!$n['months']): ?><tr><td colspan="5" class="adm-muted">No orders in this period.</td></tr>
    <?php else: foreach ($n['months'] as $m): $mn = (int)$m['n']; ?>
      <tr><td><?= esc((string)$m['m']) ?></td><td><?= number_format($mn) ?></td><td><?= number_format((int)$m['c']) ?></td><td><?= esc($usd((float)$m['rev'])) ?></td><td><?= esc($usd($mn > 0 ? (float)$m['rev'] / $mn : 0)) ?></td></tr>
    <?php endforeach; endif; ?>
    </tbody></table>
  </div>
  <div class="dpanel">
    <h3>How these are counted</h3>
    <p class="adm-muted" style="font-size:.9rem;line-height:1.55">
      Orders: every carried-over order (paid in the old system, imported as legacy) plus every order captured here. Canceled and unpaid orders here are left out.<br>
      A customer is one buyer key: the member id on partner orders, otherwise the email address.<br>
      Revenue per customer is money already received divided by buyers, so it understates the lifetime value of people still buying. Treat it as the floor.<br>
      The 3 : 1 target and the order-value-before-discount rule come from the growth playbook (docs/GROWTH-PLAYBOOK.md).
    </p>
  </div>
</div>
<?php if ($funnel): $ft = $funnel['total']; $clickCol = $funnel['has_clicks']; ?>
<div class="dsec-label">By ad source</div>
<div class="adm-panel">
  <form method="get" action="/m/admin/growth.php" style="display:flex;gap:.6rem;flex-wrap:wrap;align-items:flex-end;margin-bottom:1rem">
    <input type="hidden" name="period" value="<?= esc($period) ?>">
    <label class="field" style="margin:0"><span>From</span><input type="date" name="from" value="<?= esc($funnel['from']) ?>"></label>
    <label class="field" style="margin:0"><span>To</span><input type="date" name="to" value="<?= esc($funnel['to']) ?>"></label>
    <button class="btn bo-sm" type="submit">Show</button>
    <span class="adm-muted" style="margin-left:auto"><?= esc($funnel['from']) ?> to <?= esc($funnel['to']) ?></span>
  </form>
  <div style="overflow-x:auto">
  <table class="dtable" id="funnel-by-source"><thead><tr><th>Source</th><th>Campaign</th><th>Ad (utm_content)</th><th class="r">Sessions</th><th class="r">Product views</th><th class="r">Add to bag</th><th class="r">Checkouts</th><th class="r">Orders</th><th class="r">Revenue</th><th class="r">Leads</th><th class="r">Conversion</th><th class="r">Revenue per session</th><?php if ($clickCol): ?><th class="r">Orders from an ad click</th><?php endif; ?></tr></thead><tbody>
  <?php if (!$funnel['rows']): ?><tr><td colspan="<?= $clickCol ? 13 : 12 ?>" class="adm-muted">No visits, orders or sign-ups in these dates.</td></tr>
  <?php else: foreach ($funnel['rows'] as $fr): ?>
    <tr><td><?= esc($fr['source']) ?></td><td><?= $fr['campaign'] !== '' ? esc($fr['campaign']) : '<span class="adm-muted">none</span>' ?></td><td><?= $fr['content'] !== '' ? esc($fr['content']) : '<span class="adm-muted">none</span>' ?></td>
      <td class="r"><?= number_format($fr['sessions']) ?></td><td class="r"><?= number_format($fr['views']) ?></td><td class="r"><?= number_format($fr['carts']) ?></td><td class="r"><?= number_format($fr['checkouts']) ?></td>
      <td class="r"><?= number_format($fr['orders']) ?></td><td class="r"><?= esc($usd((float)$fr['revenue'])) ?></td><td class="r"><?= number_format($fr['leads']) ?></td>
      <td class="r"><?= esc($pct($fr['conversion'])) ?></td><td class="r"><?= $fr['per_session'] === null ? '-' : esc($usd((float)$fr['per_session'])) ?></td><?php if ($clickCol): ?><td class="r"><?= esc($pct($fr['click_share'])) ?></td><?php endif; ?></tr>
  <?php endforeach; ?>
    <tr><td colspan="3"><b>All sources</b></td><td class="r"><b><?= number_format($ft['sessions']) ?></b></td><td class="r"><b><?= number_format($ft['views']) ?></b></td><td class="r"><b><?= number_format($ft['carts']) ?></b></td><td class="r"><b><?= number_format($ft['checkouts']) ?></b></td>
      <td class="r"><b><?= number_format($ft['orders']) ?></b></td><td class="r"><b><?= esc($usd((float)$ft['revenue'])) ?></b></td><td class="r"><b><?= number_format($ft['leads']) ?></b></td>
      <td class="r"><b><?= esc($pct($ft['conversion'])) ?></b></td><td class="r"><b><?= $ft['per_session'] === null ? '-' : esc($usd((float)$ft['per_session'])) ?></b></td><?php if ($clickCol): ?><td class="r"><b><?= esc($pct($ft['click_share'])) ?></b></td><?php endif; ?></tr>
  <?php endif; ?>
  </tbody></table>
  </div>
  <?php if ($funnel['more'] > 0): ?><p class="adm-muted" style="margin-top:.6rem"><?= number_format($funnel['more']) ?> smaller rows are not shown; the totals include them.</p><?php endif; ?>
  <p class="adm-muted" style="margin-top:.8rem;font-size:.85rem;line-height:1.55">
    Each visit, order and sign-up is credited to the first touch: the utm_source, utm_campaign and utm_content of the link that first brought the person (a visit from another site with no tags shows as referral, no tags at all as direct). Tag every ad link with all three.<br>
    Sessions, product views, adds to bag and checkouts come only from visitors who accepted cookies, since the others send no events, and only from <?= $funnel['has_visits'] ? 'the day this table was added' : 'once the database is updated (migration 070)' ?>. Orders and leads count everyone, so conversion and revenue per session read high. Compare rows with each other, not with the ad platform.<br>
    Orders: paid orders placed in these dates. Revenue: in US dollars at each order's own rate, after refunds. Leads: email addresses first signed up in these dates.<?= $clickCol ? ' Orders from an ad click: the share whose first visit came through an ad link carrying the platform\'s click id (Meta, Google, TikTok, Microsoft).' : '' ?>
  </p>
</div>
<?php endif; ?>
<div class="dsec-label">What the quiz says</div>
<div class="adm-panel" style="display:flex;gap:1.5rem;flex-wrap:wrap;align-items:baseline">
  <span><b><?= number_format($quiz['takers']) ?></b> <span class="adm-muted">people finished the routine finder</span></span>
  <span><b><?= number_format($quiz['buyers']) ?></b> <span class="adm-muted">of them bought afterwards<?= $quiz['takers'] > 0 ? ' ('.number_format(100 * $quiz['buyers'] / $quiz['takers'], 0).'%)' : '' ?></span></span>
  <span class="adm-muted" style="margin-left:auto">Each answer is the customer naming the ad angle. The problem and the objection are the two that write the creative.</span>
</div>
<div class="dcols">
  <?php foreach (['goal' => 'The problem they named', 'objection' => 'What stopped them before', 'outcome' => 'What they want in 30 days', 'who' => 'Who it is for'] as $k => $h): ?>
  <div class="dpanel">
    <h3><?= esc($h) ?></h3>
    <table class="dtable"><thead><tr><th>Answer</th><th>People</th><th>Share</th></tr></thead><tbody>
    <?php if (!$quiz[$k]): ?><tr><td colspan="3" class="adm-muted">No answers yet. The quiz is at /m/quiz.php.</td></tr>
    <?php else: $tot = array_sum(array_column($quiz[$k], 'n')); foreach ($quiz[$k] as $row): ?>
      <tr><td><?= esc($row['label']) ?></td><td><?= number_format($row['n']) ?></td><td><?= $tot > 0 ? number_format(100 * $row['n'] / $tot, 0).'%' : '' ?></td></tr>
    <?php endforeach; endif; ?>
    </tbody></table>
  </div>
  <?php endforeach; ?>
</div>
<?php admin_foot(); ?>
