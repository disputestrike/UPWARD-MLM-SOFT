<?php
declare(strict_types=1);
/* Business Center home: rank, activity countdown, balances in local money and points, the
   things that need doing (pack payment, verification, payout account, announcements), team
   snapshot, referral link and the stockist programme. */
$PTITLE = 'Business Center';
require_once __DIR__.'/inc/person_auth.php';
business_require_login();
$person = business_current_person();
$db = db();
$memberId = (string)$person['legacy_distributor_id'];
$home = backoffice_home($db, $person);
$rules = null;
try { $rules = comp_rules_current($db); } catch (Throwable $error) { $rules = null; }
$money = $home['money'];
$balance = $home['balance'];
$rank = $home['rank'];
$activity = $home['activity'];
$team = $home['team'];
$profile = backoffice_profile($db, $memberId) ?? [];
$recent = [];
try { $recent = array_slice(backoffice_statement($db, $memberId, 4), 0, 4); } catch (Throwable $error) { $recent = []; }
$local = static fn(float $points): string => backoffice_local($points, $money);
$bar = static function (float $have, float $need): string {
    $pct = $need > 0 ? max(0, min(100, (int)round($have / $need * 100))) : 100;
    return '<div class="bo-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="'.$pct.'"><i style="width:'.$pct.'%"></i></div>';
};
$tiers = [];
foreach ((array)($rules['binary_tiers'] ?? []) as $tier) $tiers[] = number_format((float)$tier['min_pv'], 0).' PV &rarr; '.esc(backoffice_percent((float)$tier['rate']));
$ACTIVE = 'business';
require_once __DIR__.'/inc/header.php';
echo backoffice_styles();
?>
<main class="bo"><div class="wrap">
  <?php if (isset($_GET['welcome'])): ?><div class="bo-ok">Your Business Center is active. Welcome to Upward.</div><?php endif; ?>
  <?= backoffice_top('Welcome, '.((string)$person['display_name'] !== '' ? (string)$person['display_name'] : $memberId),
      'Member '.$memberId.' · Sponsor '.(!in_array(strtoupper((string)($profile['sponsor_id'] ?? '')), ['', 'COMPANY', '0', 'ROOT'], true) ? (string)$profile['sponsor_id'] : 'Upward'),
      '<a class="btn btn-teal" href="/m/shop.php">Order products</a>'.((function_exists('country_for_member') && ($h = country_for_member($memberId)) !== '' && function_exists('country_mlm') && !country_mlm($h)) ? '' : '<a class="btn btn-out" href="/m/business-enroll.php">Enroll a Brand Partner</a>')) ?>
  <?= backoffice_nav('home', $person) ?>

  <?php if ($home['pack']): ?>
    <div class="bo-alert"><span><b>Your first pack order is waiting for payment.</b> Pay it to start your first cycle.</span><a class="btn btn-teal bo-sm" href="/m/business-pay.php?e=<?= esc(rawurlencode((string)$home['pack']['enrollment_ref'])) ?>">Pay for my pack</a></div>
  <?php endif; ?>
  <?php if ($home['kyc'] !== null && $home['kyc'] !== 'approved'): ?>
    <div class="bo-alert"><span><?= $home['kyc'] === 'pending' ? 'Your verification documents are being reviewed.' : ($home['kyc'] === 'rejected' ? 'A verification document needs replacing.' : 'Verify your identity to receive payouts and print your ID card.') ?></span><a class="btn btn-out bo-sm" href="/m/business-kyc.php"><?= $home['kyc'] === 'pending' ? 'View status' : 'Upload documents' ?></a></div>
  <?php endif; ?>
  <?php if (function_exists('payout_profile_verified') && !$home['payout_profile']): ?>
    <div class="bo-alert"><span><?= $home['payout_pending'] ? 'Your payout account is being verified.' : 'Add the bank account in your own name that payouts go to.' ?></span><a class="btn btn-out bo-sm" href="/m/business-profile.php"><?= $home['payout_pending'] ? 'View payout account' : 'Add payout account' ?></a></div>
  <?php endif; ?>
  <?php if ($home['unread'] > 0): ?>
    <div class="bo-alert"><span><?= (int)$home['unread'] ?> new announcement<?= $home['unread'] === 1 ? '' : 's' ?> from Upward.</span><a class="btn btn-out bo-sm" href="/m/business-announcements.php">Read</a></div>
  <?php endif; ?>

  <?= plan_smartship_card($db, $person) /* the Smartship counter, where the program runs */ ?>

  <div class="bo-grid">
    <section class="bo-card" aria-labelledby="rank-h"><h2 id="rank-h">Rank</h2>
      <?php if (!$rank): ?><p class="bo-empty">Your rank cannot be shown right now. Please try again shortly.</p>
      <?php else: ?>
        <div class="bo-muted">Paid as</div><div class="bo-big"><?= esc($rank['paid_as_name']) ?></div>
        <div class="bo-kv"><span>Title</span><b><?= esc($rank['title_name']) ?></b></div>
        <?php if ((int)$rank['legacy_title_rank'] > 0): ?><div class="bo-kv"><span>Title from the original plan</span><b><?= esc(backoffice_rank_name((int)$rank['legacy_title_rank'])) ?></b></div><?php endif; ?>
        <?php if ($rank['next']): $next = $rank['next']; ?>
          <h3>Next: <?= esc($next['name']) ?></h3>
          <div class="bo-kv"><span>Lesser team volume (LTV)</span><span><?= esc(number_format((float)$next['ltv'][0], 0)) ?> of <?= esc(number_format((float)$next['ltv'][1], 0)) ?></span></div><?= $bar((float)$next['ltv'][0], (float)$next['ltv'][1]) ?>
          <div class="bo-kv"><span>Sponsor team volume (STV)</span><span><?= esc(number_format((float)$next['stv'][0], 0)) ?> of <?= esc(number_format((float)$next['stv'][1], 0)) ?></span></div><?= $bar((float)$next['stv'][0], (float)$next['stv'][1]) ?>
          <div class="bo-kv"><span>Own customers</span><span><?= (int)$next['customers'][0] ?> of <?= (int)$next['customers'][1] ?></span></div><?= $bar((float)$next['customers'][0], (float)$next['customers'][1]) ?>
          <div class="bo-kv"><span>Weeks qualified in a row</span><span><?= (int)$next['weeks'][0] ?> of <?= (int)$next['weeks'][1] ?></span></div><?= $bar((float)$next['weeks'][0], (float)$next['weeks'][1]) ?>
        <?php else: ?><p class="bo-muted">You hold the highest rank in the plan.</p><?php endif; ?>
        <p class="bo-muted bo-small"><?= (string)$rank['last_week_ends_at'] !== '' ? 'From the week ending '.esc(comp_week_day((string)$rank['last_week_ends_at'], true)).'. ' : 'Ranks update after each weekly close. ' ?><a href="/m/business-plan.php">How ranks work</a></p>
      <?php endif; ?>
    </section>

    <section class="bo-card" aria-labelledby="act-h"><h2 id="act-h">Activity</h2>
      <?php if (!$activity): ?><p class="bo-empty">Your activity cannot be shown right now. Please try again shortly.</p>
      <?php else: ?>
        <?php if ($activity['active']): ?><div class="bo-big"><?= (int)$activity['days_left'] ?> day<?= (int)$activity['days_left'] === 1 ? '' : 's' ?> left</div><div class="bo-muted">Active until <?= esc(backoffice_date((string)$activity['active_until'])) ?></div>
        <?php else: ?><div class="bo-big">Not active</div><div class="bo-muted"><?= esc(number_format((float)$activity['pv_required'], 0)) ?> PV in a cycle makes you active.</div><?php endif; ?>
        <div class="bo-kv" style="margin-top:.6rem"><span>PV this cycle</span><b><?= esc(number_format((float)$activity['pv'], 2)) ?> of <?= esc(number_format((float)$activity['pv_required'], 0)) ?></b></div><?= $bar((float)$activity['pv'], (float)$activity['pv_required']) ?>
        <div class="bo-kv"><span>This cycle</span><span><?= esc(backoffice_date((string)$activity['cycle_start'])) ?> &ndash; <?= esc(backoffice_date(date('Y-m-d', strtotime((string)$activity['cycle_end']) - 86400))) ?></span></div>
        <div class="bo-kv"><span>Team Binary rate</span><b><?= (float)$activity['binary_rate'] > 0 ? esc(backoffice_percent((float)$activity['binary_rate'])) : 'None yet' ?></b></div>
        <div class="bo-kv"><span>Binary qualified</span><b><?= $activity['binary_qualified'] ? 'Yes' : 'Not yet' ?></b></div>
        <div class="bo-kv"><span>Active personally enrolled partner, left</span><b><?= !empty($activity['left_active_direct']) ? 'Yes' : 'No' ?></b></div>
        <div class="bo-kv"><span>Active personally enrolled partner, right</span><b><?= !empty($activity['right_active_direct']) ? 'Yes' : 'No' ?></b></div>
        <?php if ($tiers): ?><p class="bo-muted bo-small">Binary rate by PV in the cycle: <?= implode(', ', $tiers) ?>. <a href="/m/business-calendar.php">Cycle calendar</a></p><?php endif; ?>
      <?php endif; ?>
    </section>

    <section class="bo-card" aria-labelledby="bal-h"><h2 id="bal-h">Balances</h2>
      <div class="bo-muted">Available for payout</div><div class="bo-big"><?= esc($local((float)$balance['available'])) ?></div><div class="bo-muted"><?= esc(backoffice_points((float)$balance['available'])) ?> points</div>
      <div class="bo-kv" style="margin-top:.6rem"><span>Held for the return period</span><span><?= esc($local((float)$balance['held'])) ?> <span class="bo-muted">(<?= esc(backoffice_points((float)$balance['held'])) ?> pts)</span></span></div>
      <div class="bo-kv"><span>Payout requested</span><span><?= esc($local((float)$balance['reserved'])) ?> <span class="bo-muted">(<?= esc(backoffice_points((float)$balance['reserved'])) ?> pts)</span></span></div>
      <div class="bo-kv"><span>Paid to you so far</span><span><?= esc($local((float)$balance['lifetime_paid'])) ?> <span class="bo-muted">(<?= esc(backoffice_points((float)$balance['lifetime_paid'])) ?> pts)</span></span></div>
      <p class="bo-muted bo-small">1 point = <?= esc($local(1.0)) ?> at today's <?= esc((string)($money['country']['name'] ?? $money['currency'])) ?> commission rate<?= $money['source'] === 'payout_account' ? ' (your payout account\'s country)' : '' ?>. The rate is fixed when you request a payout.</p>
      <div class="bo-btns"><a class="btn btn-teal bo-sm" href="/m/business-payout.php">Payouts</a><a class="btn btn-out bo-sm" href="/m/business-statements.php">Statements</a></div>
    </section>
  </div>

  <div class="bo-grid">
    <section class="bo-card" aria-labelledby="team-h"><h2 id="team-h">Team</h2>
      <div class="bo-kv"><span>Left team</span><b><?= number_format((int)$team['left_count']) ?> Brand Partners</b></div>
      <div class="bo-kv"><span>Right team</span><b><?= number_format((int)$team['right_count']) ?> Brand Partners</b></div>
      <div class="bo-kv"><span>Personally enrolled</span><b><?= number_format((int)$team['sponsored']) ?></b></div>
      <div class="bo-kv"><span>Volume, last 28 days (left / right)</span><span><?= esc(number_format((float)$team['left_pv'], 0)) ?> / <?= esc(number_format((float)$team['right_pv'], 0)) ?> PV</span></div>
      <div class="bo-kv"><span>Carry after the last close (left / right)</span><span><?= esc(number_format((float)$team['carry_left'], 0)) ?> / <?= esc(number_format((float)$team['carry_right'], 0)) ?> PV</span></div>
      <div class="bo-btns" style="margin-top:.6rem"><a class="btn btn-out bo-sm" href="/m/business-tree.php">Team tree</a><a class="btn btn-out bo-sm" href="/m/business-team.php">Team list</a></div>
    </section>

    <section class="bo-card" aria-labelledby="ref-h"><h2 id="ref-h">Your links</h2>
      <?php if ($home['referral'] === ''): ?><p class="bo-empty">Your referral link is not available right now.</p>
      <?php else: ?>
        <label class="bo-muted" for="ref-shop">Shop link: customers who buy through it are yours</label>
        <div class="bo-copy"><input id="ref-shop" readonly value="<?= esc($home['referral']) ?>"><button class="btn btn-out bo-sm" type="button" data-copy="ref-shop">Copy</button></div>
        <label class="bo-muted" for="ref-home">Home page with your referral</label>
        <div class="bo-copy"><input id="ref-home" readonly value="<?= esc(canonical_base_url().'/m/index.php?ref='.rawurlencode($memberId)) ?>"><button class="btn btn-out bo-sm" type="button" data-copy="ref-home">Copy</button></div>
        <?php $__homeShare = share_url('/m/index.php', $memberId); echo share_buttons($__homeShare, share_message('Have a look at Upward:', $__homeShare), 'your Upward link'); ?>
        <?php /* One link per product: a person who is interested in one thing lands on that thing. */
        $__shareProducts = products(" where product_name<>'' and product_name<>'aa' and status<>'0' and price>0 order by product_name ");
        $__shareProducts = array_values(array_filter($__shareProducts, static fn($sp) => !(function_exists('product_is_pack') && product_is_pack($sp))));
        if ($__shareProducts): ?>
          <h3 style="margin-top:1rem">Share one product</h3>
          <?php foreach ($__shareProducts as $__sp): $__spUrl = share_url('/m/product.php?id='.(int)$__sp['product_id'], $memberId); ?>
            <div class="bo-share-row"><b><?= esc($__sp['product_name']) ?></b><?= share_buttons($__spUrl, share_message('Have a look at '.$__sp['product_name'].' from Upward:', $__spUrl), (string)$__sp['product_name']) ?></div>
          <?php endforeach; ?>
        <?php endif; ?>
      <?php endif; ?>
      <?php $mlmHome = function_exists('country_for_member') ? country_for_member($memberId) : ''; if ($mlmHome !== '' && function_exists('country_mlm') && !country_mlm($mlmHome)): $mlmCountry = country_get($mlmHome); ?>
      <p class="bo-muted bo-small"><b>The Brand Partner program is not open in <?= esc((string)($mlmCountry['name'] ?? $mlmHome)) ?>.</b> Your account, team and history are kept, and you can shop at retail. Orders here do not earn PV or commission, and you cannot enroll new partners, until the program opens in your country.</p>
      <?php else:   /* the enroll link only for a partner who can enroll (go-live audit 2026-11-12, #82) */ ?>
      <p class="bo-muted bo-small">New Brand Partners are enrolled by you from <a href="/m/business-enroll.php">Enroll a Brand Partner</a>.</p>
      <?php endif; ?>
    </section>

    <section class="bo-card" aria-labelledby="stk-h"><h2 id="stk-h">Stockist program</h2>
      <?php if ($home['stockist']): ?><p>You are an approved stockist in <?= esc((string)($home['stockist']['city'] ?? '')) ?>.</p><a class="btn btn-teal bo-sm" href="/m/stockist/">Open the stockist panel</a>
      <?php elseif ($home['stockist_application']): ?><p class="bo-muted">Your stockist application is <?= esc(backoffice_status_label((string)$home['stockist_application']['status'])) ?>.</p><a class="btn btn-out bo-sm" href="/m/stockist/">View application</a>
      <?php elseif ($home['stockist_open']): ?><p class="bo-muted">Stockists hold stock in their city and hand orders to buyers.</p><a class="btn btn-out bo-sm" href="/m/stockist/apply.php">Become a stockist</a>
      <?php else: ?><p class="bo-empty">The stockist program is not open right now.</p><?php endif; ?>
    </section>
  </div>

  <section class="bo-card" aria-labelledby="st-h"><h2 id="st-h">Recent weeks</h2>
    <?php if (!$recent): ?><p class="bo-empty">No weekly statements yet. Each week appears here after it is approved.</p>
    <?php else: ?><table class="bo-table"><thead><tr><th>Week ending</th><th>Status</th><th class="bo-r">Points</th><th class="bo-r"><?= esc($money['currency']) ?></th></tr></thead><tbody>
      <?php foreach ($recent as $week): ?><tr><td data-label="Week ending"><a href="/m/business-statements.php?week=<?= esc(rawurlencode((string)$week['period_ref'])) ?>"><?= esc(comp_week_day((string)$week['ends_at'], true)) ?></a></td>
        <td data-label="Status"><span class="bo-pill <?= esc(backoffice_pill_class((string)$week['status'])) ?>"><?= esc(backoffice_status_label((string)$week['status'])) ?></span></td>
        <td data-label="Points" class="bo-r"><?= esc(backoffice_points((float)$week['net'])) ?></td><td data-label="<?= esc($money['currency']) ?>" class="bo-r"><?= esc($local((float)$week['net'])) ?></td></tr><?php endforeach; ?>
    </tbody></table><?php endif; ?>
    <?php if ($home['legacy'] && (float)$home['legacy']['amount'] != 0.0): ?><p class="bo-muted bo-small">Your preserved record from the original Upward software is on the <a href="/m/business-statements.php#legacy">Statements</a> page.</p><?php endif; ?>
  </section>
</div></main>
<?php require_once __DIR__.'/inc/footer.php'; ?>
