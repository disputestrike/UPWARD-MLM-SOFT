<?php
declare(strict_types=1);
require_once __DIR__.'/inc.php';
require_once __DIR__.'/../inc/compensation_close.php';
admin_guard();

/*
 * Plan editor: every number in the compensation plan, on one form.
 * Rates are shown and entered as percentages. Saving creates a DRAFT plan version with a
 * future effective date; a different admin approves it, and weeks already calculated never
 * change. Rank rows and unilevel / match generations can be added (fill the blank row) or
 * removed (tick Remove).
 */

$db = db();
$operator = admin_operator_id();
$canEdit = $operator !== '' && admin_role_allows(['finance', 'admin']);
/* Plan versions and the plan settings (cutover, hold days, stockist delivery fee) apply to every country, so an operator
   limited to some countries (admin_country_scope() in inc.php) reads this page but changes nothing on it, as in
   Admin > Compensation. */
$limited = admin_country_limited();
$limitedMessage = 'Plan versions and plan settings cover every country. An operator without a country limit does them.';
$message = ''; $error = '';
$current = comp_rules_current($db);

const PLAN_PERCENT_SCALARS = ['customer_rate', 'fast_start_rate', 'pool_rate', 'aggregate_cap'];

function plan_editor_pct($value): string { return rtrim(rtrim(number_format((float)$value * 100, 4, '.', ''), '0'), '.'); }
function plan_editor_num($value): string { return rtrim(rtrim(number_format((float)$value, 4, '.', ''), '0'), '.'); }

/* Rebuild a rules array from the posted form. Throws on unreadable input; validation is comp_rules_validate(). */
function plan_editor_from_post(array $post, array $base): array
{
    $pct = static fn($v) => is_numeric(trim((string)$v)) ? round((float)$v / 100, 6) : $v;
    $rules = $base;
    $rules['name'] = trim((string)($post['name'] ?? $base['name']));
    foreach (comp_rules_scalar_fields() as $key => $meta) {
        if (!array_key_exists($key, $post['scalar'] ?? [])) continue;
        $v = $post['scalar'][$key];
        $rules[$key] = in_array($key, PLAN_PERCENT_SCALARS, true) ? $pct($v) : $v;
    }
    $rows = static function (array $list, callable $map): array {
        $out = [];
        foreach ($list as $row) {
            if (!is_array($row) || !empty($row['remove'])) continue;
            $values = array_filter($row, static fn($v, $k) => $k !== 'remove' && trim((string)$v) !== '', ARRAY_FILTER_USE_BOTH);
            if (!$values) continue;   /* the blank "add" row left empty */
            $out[] = $map($row);
        }
        return $out;
    };
    $rules['binary_tiers'] = $rows($post['tiers'] ?? [], static fn($r) => ['min_pv' => $r['min_pv'] ?? '', 'rate' => $pct($r['rate'] ?? '')]);
    $rules['mentorship_rates'] = array_map(static fn($r) => $pct($r['rate'] ?? ''), $rows($post['ment'] ?? [], static fn($r) => $r));
    $rules['unilevel'] = $rows($post['uni'] ?? [], static fn($r) => ['min_rank' => $r['min_rank'] ?? '', 'rate' => $pct($r['rate'] ?? '')]);
    $rules['leadership_match'] = $rows($post['match'] ?? [], static fn($r) => ['min_rank' => $r['min_rank'] ?? '', 'rate' => $pct($r['rate'] ?? '')]);
    $ranks = $rows($post['ranks'] ?? [], static fn($r) => [
        'name' => $r['name'] ?? '', 'ltv' => $r['ltv'] ?? '', 'stv' => $r['stv'] ?? '',
        'max_leg_threshold' => $r['max_leg_threshold'] ?? '', 'max_leg_cap' => $r['max_leg_cap'] ?? '', 'customers' => $r['customers'] ?? '',
        'binary_cap_weekly' => $r['binary_cap_weekly'] ?? '', 'lifestyle_rate' => $pct($r['lifestyle_rate'] ?? ''),
        'lifestyle_cap_weekly' => $r['lifestyle_cap_weekly'] ?? '', 'award' => $r['award'] ?? '']);
    foreach ($ranks as $i => $r) $ranks[$i] = ['rank' => $i] + $r;   /* ranks renumber 0, 1, 2 … in order */
    $rules['ranks'] = $ranks;
    $rules['unilevel_compression'] = !empty($post['unilevel_compression']);
    $rules['award_requires_rank_held'] = !empty($post['award_requires_rank_held']);
    $rules['aggregate_cap_basis'] = (string)($post['aggregate_cap_basis'] ?? 'sales');
    $order = [];
    foreach (['pool', 'binary_top'] as $s) if (!empty($post['compress'][$s])) $order[] = $s;
    $rules['compress_order'] = $order;
    return $rules;
}

/* Human-readable differences between two rule sets. */
function plan_editor_diff(array $old, array $new): array
{
    $out = [];
    $flat = static function (array $r, string $prefix = '') use (&$flat): array {
        $f = [];
        foreach ($r as $k => $v) {
            if (in_array($k, ['version', 'plan_family'], true)) continue;
            $key = $prefix === '' ? (string)$k : $prefix.'.'.$k;
            if (is_array($v)) $f += $flat($v, $key); else $f[$key] = is_bool($v) ? ($v ? 'yes' : 'no') : (string)$v;
        }
        return $f;
    };
    $a = $flat($old); $b = $flat($new);
    foreach (array_unique(array_merge(array_keys($a), array_keys($b))) as $k) {
        $x = $a[$k] ?? '—'; $y = $b[$k] ?? '—';
        if (is_numeric($x) && is_numeric($y) && abs((float)$x - (float)$y) < 0.0000001) continue;
        if ($x !== $y) $out[] = [$k, $x, $y];
    }
    return $out;
}

$posted = null; $diff = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canEdit) $error = 'A named finance or admin operator is required.';
    elseif (!csrf_ok($_POST['csrf'] ?? '')) $error = 'Your session expired. Please retry.';
    elseif ($limited) $error = $limitedMessage;   /* every action below: plan versions, their approval and the plan settings */
    else {
        $action = (string)($_POST['action'] ?? '');
        try {
            if ($action === 'preview' || $action === 'save_draft') {
                $posted = plan_editor_from_post($_POST, $current);
                $validated = comp_rules_validate($posted);
                $diff = plan_editor_diff($current, $validated);
                if ($action === 'save_draft') {
                    if (!$diff) throw new RuntimeException('Nothing changed: the draft would equal the plan in force.');
                    $effectiveInput = trim((string)($_POST['effective_from'] ?? ''));
                    try { $effective = (new DateTimeImmutable($effectiveInput, new DateTimeZone('America/Chicago')))->setTimezone(new DateTimeZone(date_default_timezone_get()))->format('Y-m-d H:i:s'); }
                    catch (Throwable $badDate) { throw new RuntimeException('Enter the effective date and time.'); }
                    [$ok, $result] = comp_plan_create_draft($db, (string)($_POST['plan_version'] ?? ''), $effective, $validated, $operator);
                    if (!$ok) throw new RuntimeException($result);
                    $message = 'Draft '.$result.' saved. A different admin must approve it before it takes effect.';
                    $posted = null;
                } else {
                    $message = count($diff).' change(s) checked and valid. Nothing is saved until you save a draft.';
                }
            } elseif ($action === 'decide') {
                [$ok, $result] = comp_plan_decide($db, (int)($_POST['plan_id'] ?? 0), $operator, (string)($_POST['decision'] ?? ''));
                if (!$ok) throw new RuntimeException($result);
                $message = $result;
            } elseif ($action === 'settings') {
                $cut = trim((string)($_POST['cutover_date'] ?? ''));
                if ($cut !== '' && strtotime($cut) === false) throw new RuntimeException('The cutover must be a date and time.');
                $reason = trim((string)($_POST['reason'] ?? ''));
                if (mb_strlen($reason) < 5) throw new RuntimeException('Give a reason for the change.');
                if ($cut !== '') setting_save($db, 'comp.cutover_date', date('Y-m-d H:i:s', strtotime($cut)), $operator, $reason);
                setting_save($db, 'comp.hold_days', max(0, min(120, (int)($_POST['hold_days'] ?? 0))), $operator, $reason);
                setting_save($db, 'stockist.delivery_fee_points_per_bottle', max(0.0, min(100.0, (float)($_POST['delivery_fee'] ?? 0))), $operator, $reason);
                $message = 'Settings saved.';
            } else throw new RuntimeException('Choose a valid action.');
        } catch (Throwable $failure) { $error = $failure->getMessage(); }
    }
}

$show = $posted ?? $current;
$versions = a_rows("SELECT id,plan_version,effective_from,status,created_by,approved_by,created_at,approved_at FROM m_compensation_plan_versions WHERE JSON_UNQUOTE(JSON_EXTRACT(rules_json,'$.plan_family'))='upward40' ORDER BY effective_from DESC,id DESC LIMIT 30");
$nextMonday = (new DateTimeImmutable('next monday 00:00:00', new DateTimeZone('America/Chicago')))->format('Y-m-d\TH:i');
$fieldStyle = 'style="width:100%;padding:.45rem .5rem;border:1px solid var(--line);border-radius:6px;font-family:inherit"';

admin_head('Plan editor', 'plan-editor');
admin_pagehead('Compensation plan editor', 'Every number in the plan. Changes are saved as a dated draft and take effect only after a different admin approves them.'.($limited ? ' '.admin_country_scope_label().' '.$limitedMessage : ''));
if ($message) echo '<div class="auth-alert adm-ok" style="margin-bottom:1rem">'.esc($message).'</div>';
if ($error) echo '<div class="auth-alert" style="margin-bottom:1rem">'.esc($error).'</div>';
?>
<div class="dgrid">
 <div class="dstat"><div class="dlab">Plan in force</div><div class="dval" style="font-size:1.2rem"><?= esc($current['name']) ?></div><div class="dsub"><?= esc((string)$current['version']) ?></div></div>
 <div class="dstat"><div class="dlab">Fast Start</div><div class="dval"><?= esc(plan_editor_pct($current['fast_start_rate'])) ?>%</div><div class="dsub">of pack PV</div></div>
 <div class="dstat"><div class="dlab">40% rule</div><div class="dval"><?= esc(plan_editor_pct($current['aggregate_cap'])) ?>%</div><div class="dsub">of each week's <?= esc($current['aggregate_cap_basis']) ?></div></div>
 <div class="dstat"><div class="dlab">Ranks</div><div class="dval"><?= count($current['ranks']) - 1 ?></div><div class="dsub">above Brand Partner</div></div>
</div>

<?php if ($diff): ?>
<div class="dpanel" style="margin-top:18px"><h3>What this changes</h3><table class="dtable"><tr><th>Rule</th><th>In force</th><th>Proposed</th></tr>
<?php foreach ($diff as [$k, $x, $y]): ?><tr><td><code><?= esc($k) ?></code></td><td><?= esc($x) ?></td><td><b><?= esc($y) ?></b></td></tr><?php endforeach; ?>
</table><p class="adm-muted">Rates are stored as decimals here (0.2 = 20%).</p></div>
<?php endif; ?>

<?php if (!$limited): /* the plan form, for an operator without a country limit */ ?>
<form method="post" class="dpanel" style="margin-top:18px">
 <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
 <h3>Plan numbers</h3>
 <label>Plan name</label><input name="name" value="<?= esc($show['name']) ?>" <?= $fieldStyle ?>>
 <div class="adm-cols" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:12px;margin-top:12px">
 <?php foreach (comp_rules_scalar_fields() as $key => [$label, $unit]): $isPct = in_array($key, PLAN_PERCENT_SCALARS, true); ?>
  <div><label><?= esc($label) ?></label><div style="display:flex;gap:.4rem;align-items:center"><input name="scalar[<?= esc($key) ?>]" value="<?= esc($isPct ? plan_editor_pct($show[$key]) : plan_editor_num($show[$key])) ?>" inputmode="decimal" <?= $fieldStyle ?>><span class="adm-muted" style="white-space:nowrap"><?= esc($isPct ? '%' : $unit) ?></span></div></div>
 <?php endforeach; ?>
 </div>

 <h3 style="margin-top:1.4rem">Team Binary rate by personal PV in the cycle</h3>
 <table class="dtable"><tr><th>From PV</th><th>Rate %</th><th>Remove</th></tr>
 <?php foreach (array_merge($show['binary_tiers'], [['min_pv' => '', 'rate' => '']]) as $i => $t): ?>
  <tr><td><input name="tiers[<?= $i ?>][min_pv]" value="<?= esc($t['min_pv'] === '' ? '' : plan_editor_num($t['min_pv'])) ?>" placeholder="add a tier" <?= $fieldStyle ?>></td>
   <td><input name="tiers[<?= $i ?>][rate]" value="<?= esc($t['rate'] === '' ? '' : plan_editor_pct($t['rate'])) ?>" <?= $fieldStyle ?>></td>
   <td><?php if ($t['min_pv'] !== ''): ?><input type="checkbox" name="tiers[<?= $i ?>][remove]" value="1"><?php endif; ?></td></tr>
 <?php endforeach; ?>
 </table>

 <h3 style="margin-top:1.4rem">Mentorship (share of each Fast Start, by generation above the enroller)</h3>
 <table class="dtable"><tr><th>Generation</th><th>Rate %</th><th>Remove</th></tr>
 <?php foreach (array_merge($show['mentorship_rates'], ['']) as $i => $r): ?>
  <tr><td><?= $r === '' ? 'add' : $i + 1 ?></td><td><input name="ment[<?= $i ?>][rate]" value="<?= esc($r === '' ? '' : plan_editor_pct($r)) ?>" <?= $fieldStyle ?>></td><td><?php if ($r !== ''): ?><input type="checkbox" name="ment[<?= $i ?>][remove]" value="1"><?php endif; ?></td></tr>
 <?php endforeach; ?>
 </table>

 <h3 style="margin-top:1.4rem">Unilevel generations</h3>
 <table class="dtable"><tr><th>Generation</th><th>Unlocks at rank</th><th>Rate %</th><th>Remove</th></tr>
 <?php foreach (array_merge($show['unilevel'], [['min_rank' => '', 'rate' => '']]) as $i => $g): ?>
  <tr><td><?= $g['min_rank'] === '' ? 'add' : $i + 1 ?></td><td><input name="uni[<?= $i ?>][min_rank]" value="<?= esc((string)$g['min_rank']) ?>" <?= $fieldStyle ?>></td>
   <td><input name="uni[<?= $i ?>][rate]" value="<?= esc($g['rate'] === '' ? '' : plan_editor_pct($g['rate'])) ?>" <?= $fieldStyle ?>></td>
   <td><?php if ($g['min_rank'] !== ''): ?><input type="checkbox" name="uni[<?= $i ?>][remove]" value="1"><?php endif; ?></td></tr>
 <?php endforeach; ?>
 </table>
 <label style="display:flex;gap:.5rem;align-items:center;margin-top:.5rem"><input type="checkbox" name="unilevel_compression" value="1" <?= !empty($show['unilevel_compression']) ? 'checked' : '' ?>> Compression: skip partners who do not qualify, without using up a generation</label>

 <h3 style="margin-top:1.4rem">Leadership Match (on the unilevel earned by people you sponsored)</h3>
 <table class="dtable"><tr><th>Generation</th><th>Your rank at least</th><th>Rate %</th><th>Remove</th></tr>
 <?php foreach (array_merge($show['leadership_match'], [['min_rank' => '', 'rate' => '']]) as $i => $g): ?>
  <tr><td><?= $g['min_rank'] === '' ? 'add' : $i + 1 ?></td><td><input name="match[<?= $i ?>][min_rank]" value="<?= esc((string)$g['min_rank']) ?>" <?= $fieldStyle ?>></td>
   <td><input name="match[<?= $i ?>][rate]" value="<?= esc($g['rate'] === '' ? '' : plan_editor_pct($g['rate'])) ?>" <?= $fieldStyle ?>></td>
   <td><?php if ($g['min_rank'] !== ''): ?><input type="checkbox" name="match[<?= $i ?>][remove]" value="1"><?php endif; ?></td></tr>
 <?php endforeach; ?>
 </table>

 <h3 style="margin-top:1.4rem">Ranks</h3>
 <p class="adm-muted">LTV = smaller binary team volume over the rank window; STV = sponsor-team volume, with any one leg counted at most the max-leg cap once it passes the threshold. Rows are numbered from 0 in order.</p>
 <div style="overflow-x:auto"><table class="dtable" style="min-width:1100px"><tr><th>#</th><th>Name</th><th>LTV</th><th>STV</th><th>Max-leg threshold</th><th>Max-leg cap</th><th>Own customers</th><th>Binary max / week</th><th>Lifestyle %</th><th>Lifestyle max / week</th><th>Rank award</th><th>Remove</th></tr>
 <?php $blank = ['name' => '', 'ltv' => '', 'stv' => '', 'max_leg_threshold' => '', 'max_leg_cap' => '', 'customers' => '', 'binary_cap_weekly' => '', 'lifestyle_rate' => '', 'lifestyle_cap_weekly' => '', 'award' => ''];
 foreach (array_merge($show['ranks'], [$blank]) as $i => $r): $isBlank = $r['name'] === ''; ?>
  <tr><td><?= $isBlank ? 'add' : $i ?></td>
   <td><input name="ranks[<?= $i ?>][name]" value="<?= esc((string)$r['name']) ?>" <?= $fieldStyle ?>></td>
   <?php foreach (['ltv', 'stv', 'max_leg_threshold', 'max_leg_cap', 'customers', 'binary_cap_weekly'] as $f): ?><td><input name="ranks[<?= $i ?>][<?= $f ?>]" value="<?= esc($isBlank ? '' : plan_editor_num($r[$f])) ?>" <?= $fieldStyle ?>></td><?php endforeach; ?>
   <td><input name="ranks[<?= $i ?>][lifestyle_rate]" value="<?= esc($isBlank ? '' : plan_editor_pct($r['lifestyle_rate'])) ?>" <?= $fieldStyle ?>></td>
   <td><input name="ranks[<?= $i ?>][lifestyle_cap_weekly]" value="<?= esc($isBlank ? '' : plan_editor_num($r['lifestyle_cap_weekly'])) ?>" <?= $fieldStyle ?>></td>
   <td><input name="ranks[<?= $i ?>][award]" value="<?= esc($isBlank ? '' : plan_editor_num($r['award'])) ?>" <?= $fieldStyle ?>></td>
   <td><?php if (!$isBlank && $i > 0): ?><input type="checkbox" name="ranks[<?= $i ?>][remove]" value="1"><?php endif; ?></td></tr>
 <?php endforeach; ?>
 </table></div>
 <label style="display:flex;gap:.5rem;align-items:center;margin-top:.5rem"><input type="checkbox" name="award_requires_rank_held" value="1" <?= !empty($show['award_requires_rank_held']) ? 'checked' : '' ?>> Rank-award installments are paid only while the rank is still held</label>

 <h3 style="margin-top:1.4rem">The 40% rule</h3>
 <label>Measured against</label>
 <select name="aggregate_cap_basis" <?= $fieldStyle ?>><option value="sales" <?= $show['aggregate_cap_basis'] === 'sales' ? 'selected' : '' ?>>Sales (what customers and partners pay, in commission points)</option><option value="cv" <?= $show['aggregate_cap_basis'] === 'cv' ? 'selected' : '' ?>>Commissionable volume (PV)</option></select>
 <p style="margin-top:.6rem">When a week would pay more, trim in this order before cutting anyone's commission:</p>
 <label style="display:flex;gap:.5rem;align-items:center"><input type="checkbox" name="compress[pool]" value="1" <?= in_array('pool', $show['compress_order'], true) ? 'checked' : '' ?>> 1. the Diamond pool</label>
 <label style="display:flex;gap:.5rem;align-items:center"><input type="checkbox" name="compress[binary_top]" value="1" <?= in_array('binary_top', $show['compress_order'], true) ? 'checked' : '' ?>> 2. Team Binary earned at the "binary trimmed from rank" and above</label>

 <h3 style="margin-top:1.4rem">Save</h3>
 <div class="adm-cols" style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
  <div><label>Version name</label><input name="plan_version" placeholder="upward40-2026-11" <?= $fieldStyle ?>></div>
  <div><label>Takes effect from (US Central)</label><input type="datetime-local" name="effective_from" value="<?= esc($nextMonday) ?>" <?= $fieldStyle ?>></div>
 </div>
 <div style="display:flex;gap:.6rem;margin-top:1rem">
  <button class="btn btn-out" name="action" value="preview" <?= $canEdit ? '' : 'disabled' ?>>Check changes</button>
  <button class="btn btn-teal" name="action" value="save_draft" <?= $canEdit ? '' : 'disabled' ?>>Save draft for approval</button>
 </div>
</form>
<?php endif; ?>

<div class="dcols">
 <section class="dpanel"><h3>Plan versions</h3>
  <table class="dtable"><tr><th>Version</th><th>Effective</th><th>Status</th><th>By</th><th>Decide</th></tr>
  <?php if (!$versions): ?><tr><td colspan="5">The built-in Upward 40 plan is in force. No edited versions yet.</td></tr><?php endif; ?>
  <?php foreach ($versions as $v): ?>
   <tr><td><?= esc($v['plan_version']) ?></td><td><?= esc($v['effective_from']) ?></td><td><?= a_pill($v['status']) ?></td><td><?= esc($v['created_by']) ?><?= $v['approved_by'] ? '<br><span class="adm-muted">'.esc($v['approved_by']).'</span>' : '' ?></td>
    <td><?php if ($v['status'] === 'draft' && $canEdit && !$limited && $v['created_by'] !== $operator): ?>
     <form method="post" style="display:flex;gap:.3rem"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="action" value="decide"><input type="hidden" name="plan_id" value="<?= (int)$v['id'] ?>">
      <button class="btn btn-teal" name="decision" value="approve">Approve</button><button class="btn btn-out" name="decision" value="reject">Reject</button></form>
    <?php elseif ($v['status'] === 'draft'): ?><span class="adm-muted"><?= $limited ? 'Decided by an operator without a country limit' : 'Waiting for a different admin' ?></span><?php endif; ?></td></tr>
  <?php endforeach; ?>
  </table>
 </section>
 <section class="dpanel"><h3>Plan settings</h3>
  <?php if ($limited): ?>
  <p>Fast Start cutover: <?= esc(comp_cutover_date() !== '' ? comp_cutover_date() : 'not set') ?>. Days before weekly pay can be withdrawn: <?= (int)comp2_hold_days() ?>. Stockist delivery fee: <?= esc(plan_editor_num(setting('stockist.delivery_fee_points_per_bottle', 1))) ?> points per bottle.</p>
  <p class="adm-muted"><?= esc($limitedMessage) ?></p>
  <?php else: ?>
  <form method="post"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="action" value="settings">
   <label>Fast Start cutover: people enrolled before this never create Fast Start or Mentorship</label>
   <input type="datetime-local" name="cutover_date" value="<?= esc(comp_cutover_date() !== '' ? date('Y-m-d\TH:i', strtotime(comp_cutover_date())) : '') ?>" <?= $fieldStyle ?>>
   <label>Days before weekly pay can be withdrawn (0 = paid from week one; refunds are clawed back)</label>
   <input name="hold_days" value="<?= esc((string)comp2_hold_days()) ?>" <?= $fieldStyle ?>>
   <label>Stockist delivery fee (points per bottle handed over)</label>
   <input name="delivery_fee" value="<?= esc(plan_editor_num(setting('stockist.delivery_fee_points_per_bottle', 1))) ?>" <?= $fieldStyle ?>>
   <label>Reason for the change</label><input name="reason" required <?= $fieldStyle ?>>
   <button class="btn btn-teal" style="margin-top:.8rem" <?= $canEdit ? '' : 'disabled' ?>>Save settings</button>
  </form>
  <p class="adm-muted" style="margin-top:.6rem">Every change is recorded with who made it and why.</p>
  <?php endif; ?>
 </section>
</div>
<?php admin_foot(); ?>
