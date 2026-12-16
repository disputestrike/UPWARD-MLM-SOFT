<?php
declare(strict_types=1);
/* Weekly statements: every approved week by pay stream, the award lines behind a week, CSV
   downloads, and the preserved financial record from the original software. */
$PTITLE = 'Statements';
require_once __DIR__.'/inc/person_auth.php';
business_require_login();
$person = business_current_person();
$db = db();
$memberId = (string)$person['legacy_distributor_id'];
$money = backoffice_money_context($db, $memberId);
$local = static fn(float $points): string => backoffice_local($points, $money);
$error = '';
$weeks = [];
try { $weeks = backoffice_statement($db, $memberId, 52); } catch (Throwable $e) { $error = 'Your statement cannot be loaded right now. Please try again shortly.'; }
$weekRef = trim((string)($_GET['week'] ?? ''));
$detail = null;
if ($weekRef !== '') {
    $detail = backoffice_statement_lines($db, $memberId, $weekRef);
    if (!$detail) $error = 'That week is not on your statement.';
}
if (isset($_GET['csv'])) {
    if ($detail) {
        $rows = [];
        foreach ($detail['lines'] as $line) {
            $rows[] = [backoffice_stream_label((string)$line['bonus_type']), (int)$line['bonus_level'], (string)$line['source_participant_id'], (float)$line['base_amount'],
                (float)$line['rate'], (float)$line['gross_amount'], (float)$line['reversed_amount'], (string)$line['status'], round((float)$line['gross_amount'] * (float)$money['rate'], 2)];
        }
        backoffice_csv_send('upward-week-'.comp_week_day((string)$detail['period']['ends_at'], true, 'Y-m-d').'-'.$memberId.'.csv',
            ['stream', 'level', 'from', 'base_points', 'rate', 'points', 'clawed_back_points', 'status', 'local_'.$money['currency']], $rows);
    }
    if (!$error) {
        $rows = backoffice_statement_csv_rows($weeks, $money);
        backoffice_csv_send('upward-statement-'.$memberId.'.csv', $rows ? array_keys($rows[0]) : ['week_start', 'week_end', 'status', 'net_points'], $rows);
    }
}
$legacyPage = max(1, (int)($_GET['lpage'] ?? 1));
$legacy = backoffice_legacy_record($db, $memberId, $legacyPage, 25);
$streamsUsed = [];
foreach ($weeks as $week) foreach ($week['streams'] as $stream => $amount) if ((float)$amount != 0.0) $streamsUsed[$stream] = true;
$ACTIVE = 'business';
require_once __DIR__.'/inc/header.php';
echo backoffice_styles();
?>
<main class="bo"><div class="wrap">
  <?= backoffice_top('Statements', 'Your pay by week and stream, in points and '.$money['currency'].'. Weeks show here once a second admin has approved the weekly close.',
      $weeks ? '<a class="btn btn-out" href="/m/business-statements.php?csv=1">Download CSV</a>' : '') ?>
  <?= backoffice_nav('statements', $person) ?>
  <?php if ($error): ?><div class="bo-err" role="alert"><?= esc($error) ?></div><?php endif; ?>

  <?php if ($detail): $period = $detail['period']; $sum = 0.0; $back = 0.0; foreach ($detail['lines'] as $line) { $sum += (float)$line['gross_amount']; $back += (float)$line['reversed_amount']; } ?>
    <section class="bo-card" aria-labelledby="week-h">
      <h2 id="week-h">Week <?= esc(comp_week_day((string)$period['starts_at'], false)) ?> &ndash; <?= esc(comp_week_day((string)$period['ends_at'], true)) ?></h2>
      <div class="bo-btns bo-noprint" style="margin-bottom:10px"><a class="btn btn-out bo-sm" href="/m/business-statements.php">All weeks</a><a class="btn btn-out bo-sm" href="/m/business-statements.php?week=<?= esc(rawurlencode((string)$period['period_ref'])) ?>&amp;csv=1">Download this week</a></div>
      <?php if (!$detail['lines']): ?><p class="bo-empty">You had no pay lines in this week.</p>
      <?php else: ?>
        <table class="bo-table"><thead><tr><th>Stream</th><th>From</th><th class="bo-r">Base</th><th class="bo-r">Rate</th><th class="bo-r">Points</th><th class="bo-r"><?= esc($money['currency']) ?></th><th>Status</th></tr></thead><tbody>
        <?php foreach ($detail['lines'] as $line): ?>
          <tr><td data-label="Stream"><?= esc(backoffice_stream_label((string)$line['bonus_type'])) ?><?= (int)$line['bonus_level'] > 0 ? ' &middot; level '.(int)$line['bonus_level'] : '' ?></td>
            <td data-label="From"><?= esc((string)$line['source_participant_id'] !== '' ? (string)$line['source_participant_id'] : '—') ?></td>
            <td data-label="Base" class="bo-r"><?= esc(number_format((float)$line['base_amount'], 2)) ?></td>
            <td data-label="Rate" class="bo-r"><?= esc(backoffice_percent((float)$line['rate'])) ?></td>
            <td data-label="Points" class="bo-r"><?= esc(backoffice_points((float)$line['gross_amount'])) ?><?= (float)$line['reversed_amount'] > 0 ? '<br><small>&minus;'.esc(backoffice_points((float)$line['reversed_amount'])).' clawed back</small>' : '' ?></td>
            <td data-label="<?= esc($money['currency']) ?>" class="bo-r"><?= esc($local(max(0.0, (float)$line['gross_amount'] - (float)$line['reversed_amount']))) ?></td>
            <td data-label="Status"><span class="bo-pill <?= esc(backoffice_pill_class((string)$line['status'])) ?>"><?= esc(backoffice_status_label((string)$line['status'])) ?></span></td></tr>
        <?php endforeach; ?>
        </tbody></table>
        <div class="bo-kv"><span><?= $back > 0 ? 'Week total before clawback' : 'Week total' ?></span><b><?= esc(backoffice_points($sum)) ?> points &middot; <?= esc($local($sum)) ?></b></div>
        <?php if ($back > 0): ?><div class="bo-kv"><span>Clawed back after refunds</span><b>&minus;<?= esc(backoffice_points($back)) ?> points</b></div>
        <div class="bo-kv"><span>Net for the week</span><b><?= esc(backoffice_points(max(0.0, $sum - $back))) ?> points &middot; <?= esc($local(max(0.0, $sum - $back))) ?></b></div><?php endif; ?>
      <?php endif; ?>
    </section>
  <?php endif; ?>

  <section class="bo-card" aria-labelledby="weeks-h"><h2 id="weeks-h">Weekly statements</h2>
    <?php if (!$weeks): ?><p class="bo-empty">No weekly statements yet. A week appears here after its close is approved.</p>
    <?php else: ?>
      <table class="bo-table"><thead><tr><th>Week ending</th><th>Streams</th><th class="bo-r">Net points</th><th class="bo-r"><?= esc($money['currency']) ?></th><th>Status</th></tr></thead><tbody>
      <?php foreach ($weeks as $week): ?>
        <tr><td data-label="Week ending"><a href="/m/business-statements.php?week=<?= esc(rawurlencode((string)$week['period_ref'])) ?>"><?= esc(comp_week_day((string)$week['ends_at'], true)) ?></a></td>
          <td data-label="Streams" class="bo-full"><div class="bo-chips"><?php foreach ($week['streams'] as $stream => $amount): if ((float)$amount == 0.0) continue; ?><span><?= esc(backoffice_stream_label((string)$stream)) ?> <?= esc(backoffice_points((float)$amount)) ?></span><?php endforeach; ?><?php if ((float)$week['clawback'] > 0): ?><span>Clawback &minus;<?= esc(backoffice_points((float)$week['clawback'])) ?></span><?php endif; ?></div></td>
          <td data-label="Net points" class="bo-r"><?= esc(backoffice_points((float)$week['net'])) ?></td>
          <td data-label="<?= esc($money['currency']) ?>" class="bo-r"><?= esc($local((float)$week['net'])) ?></td>
          <td data-label="Status"><span class="bo-pill <?= esc(backoffice_pill_class((string)$week['status'])) ?>"><?= esc(backoffice_status_label((string)$week['status'])) ?></span></td></tr>
      <?php endforeach; ?>
      </tbody></table>
      <p class="bo-muted bo-small">Points are converted to <?= esc($money['currency']) ?> only when you request a payout, at the commission rate on that day (today 1 point = <?= esc($local(1.0)) ?>). Pay is held for the return period before it becomes available.</p>
    <?php endif; ?>
  </section>

  <section class="bo-card" id="legacy" aria-labelledby="legacy-h"><h2 id="legacy-h">Your history from the original software</h2>
    <?php if (!$legacy['balance'] && !$legacy['entries'] && empty($legacy['held'])): ?><p class="bo-empty">There is no preserved record for your member ID.</p>
    <?php else: ?>
      <?php $held = (array)($legacy['held'] ?? []); if ($held): $heldSupport = function_exists('company_setting') ? company_setting('support_email') : ''; ?>
      <p class="bo-alert" style="display:block"><b>A balance from the original software is held for review.</b> The original software shows <?php $heldBits = []; foreach ($held as $heldLabel => $heldAmount) $heldBits[] = esc($heldLabel).' <b>'.esc(number_format((float)$heldAmount, 2)).'</b>'; echo implode(', ', $heldBits); ?> on your account, in its own units. Nothing has been removed from your record.<?= $heldSupport !== '' ? ' Questions go to <a href="mailto:'.esc($heldSupport).'">'.esc($heldSupport).'</a>.' : '' ?></p>
      <?php endif; ?>
      <p class="bo-muted bo-small"><?= $held ? '' : 'Everything you earned under the original plan has been paid. ' ?>Your history is kept here as the original software recorded it, so you can see what you earned. Your team, your member ID and your title carried over; new earnings start once you are active on the new plan (the plan page shows how).<?php $homeCountry = function_exists('backoffice_partner_country') ? backoffice_partner_country($db, $memberId) : []; if (isset($homeCountry['enabled']) && (int)$homeCountry['enabled'] !== 1): ?> Ordering has not opened in <?= esc((string)($homeCountry['name'] ?? 'your country')) ?> yet; we will tell you as soon as it does, and your team and history stay as they are.<?php endif; ?></p>
      <?php if ($legacy['entries']): ?>
        <?php $weeklyShown = false; ?>
        <table class="bo-table"><thead><tr><th>Entry</th><th class="bo-r">Credit</th><th class="bo-r">Debit</th><th class="bo-r">Weekly payout</th><th class="bo-r">Date</th></tr></thead><tbody>
        <?php foreach ($legacy['entries'] as $entry): $weekly = backoffice_legacy_is_weekly_total($entry); $weeklyShown = $weeklyShown || $weekly; ?><tr><td data-label="Entry"><?= $weekly ? 'Weekly payout total' : esc((string)$entry['entry_type']) ?><?= (string)$entry['transaction_no'] !== '' ? '<br><small>'.esc((string)$entry['transaction_no']).'</small>' : '' ?></td>
          <td data-label="Credit" class="bo-r"><?= $weekly ? '' : esc(money((float)$entry['credit_amount'])) ?></td>
          <td data-label="Debit" class="bo-r"><?= $weekly ? '' : esc(money((float)$entry['debit_amount'])) ?></td>
          <td data-label="Weekly payout" class="bo-r"><?= $weekly ? esc(money((float)$entry['credit_amount'])) : '' ?></td><td data-label="Date" class="bo-r"><?= esc(backoffice_date((string)$entry['occurred_at'])) ?></td></tr><?php endforeach; ?>
        </tbody></table>
        <?php if ($weeklyShown): ?><p class="bo-muted bo-small">A weekly payout total adds up that week's bonuses listed above, as the original software totalled them for its weekly payout. It is not extra money.</p><?php endif; ?>
        <?= backoffice_pager($weekRef !== '' ? ['week' => $weekRef] : [], (int)$legacy['page'], (int)$legacy['pages'], '/m/business-statements.php', 'lpage') ?>
      <?php endif; ?>
    <?php endif; ?>
  </section>
</div></main>
<?php require_once __DIR__.'/inc/footer.php'; ?>
