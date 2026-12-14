<?php
declare(strict_types=1);
/*
 * Admin > Switches: turn things on and off and record approvals without touching the server.
 * Shop, checkout, email, commissions, payouts and the programs are switches; the approval references
 * and a couple of plain values sit below. Every change is saved with who made it and why
 * (the Recent changes list). Keys and secrets are not here: they stay on the server.
 */
require_once __DIR__.'/inc.php';
admin_guard();
$db = db();
$canEdit = admin_role_allows(['admin']);
$message = ''; $error = '';
$operator = function_exists('admin_operator_id') ? (string)admin_operator_id() : '';

/* money moves in or out: say why */
$needsReason = ['COMMISSIONS_ENABLED', 'PAYOUTS_ENABLED', 'SUBSCRIPTIONS_ENABLED'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canEdit) { http_response_code(403); exit('Sign in as a named admin operator (ADMIN_OPERATORS_JSON) to change switches.'); }
    $act = (string)($_POST['act'] ?? '');
    $reason = trim((string)($_POST['reason'] ?? ''));
    if (!csrf_ok($_POST['csrf'] ?? '')) $error = 'Your session expired. Please retry.';
    elseif (!$db) $error = 'The database is not available.';
    elseif ($act === 'switch') {
        $name = (string)($_POST['name'] ?? ''); $value = (string)($_POST['value'] ?? '');
        if (ops_forced_by_server($name)) $error = 'This switch is set on the server; change it there. Nothing was saved.';   /* no dead button (go-live audit 2026-11-12, #39) */
        elseif (in_array($name, $needsReason, true) && $reason === '') $error = 'Say why in the box next to this switch (it is kept in the change log).';
        /* Free challenges opens joining, and every enrolment records the privacy notice the person accepted (#110) */
        elseif ($name === 'CHALLENGES_ENABLED' && $value === '1' && ops_value('CHALLENGE_PRIVACY_REF') === '') $error = 'Fill in "Challenge privacy notice version" under Values first, then turn Free challenges on. It is saved with each enrollment.';
        else {
            try {
                $changed = ops_save($db, $name, $value, $operator, $reason);
                $message = $changed ? 'Saved.' : 'No change.';
            } catch (Throwable $e) { $error = 'That switch could not be saved.'; }
        }
    } elseif ($act === 'refs') {
        try {
            $n = 0;
            foreach (ops_approvals() as [$name]) {
                if (!isset($_POST['ref'][$name]) || ops_forced_by_server($name)) continue;
                if (ops_save($db, $name, (string)$_POST['ref'][$name], $operator, $reason !== '' ? $reason : 'Approval reference updated')) $n++;
            }
            $message = $n ? "Saved {$n} approval reference".($n === 1 ? '' : 's').'.' : 'No change.';
        } catch (Throwable $e) { $error = 'The approvals could not be saved.'; }
    } elseif ($act === 'value') {
        if (ops_forced_by_server((string)($_POST['name'] ?? ''))) $error = 'This value is set on the server; change it there. Nothing was saved.';
        else {
            try { $message = ops_save($db, (string)($_POST['name'] ?? ''), (string)($_POST['value'] ?? ''), $operator, $reason) ? 'Saved.' : 'No change.'; }
            catch (InvalidArgumentException $e) { $error = $e->getMessage(); }
            catch (Throwable $e) { $error = 'That value could not be saved.'; }
        }
    }
}

/* is the switch really working, not only on? */
$country = country_current();
$keysFor = static function (string $name) use ($country): array {   /* [state, note]: state is ok | wait | off */
    $on = ops_flag($name);
    if (!$on) return ['off', 'Off'];
    switch ($name) {
        case 'STOREFRONT_ENABLED': return catalog_gate_ready() ? ['ok', 'Open to visitors'] : ['wait', 'On, no product published yet'];
        case 'CHECKOUT_ENABLED':
            if (!checkout_enabled()) return ['wait', 'On, needs delivery prices'];
            return payment_methods_for($country, 100.0, false) ? ['ok', 'Taking payments'] : ['wait', 'Open, waiting for payment keys'];
        case 'EMAIL_SENDING_ENABLED': return trim((string)(getenv('RESEND_API_KEY') ?: '')) !== '' ? ['ok', 'Sending'] : ['wait', 'On, waiting for email keys'];
        case 'SUBSCRIPTIONS_ENABLED':   /* on, approved, and how each enabled country renews (smartship_renewal_method) */
            if (!subscriptions_enabled()) return ['wait', 'On, needs Smartship approvals'];
            $routed = false; foreach (countries_all(true) as $__c) if (smartship_renewal_method($__c) !== '') $routed = true;
            return [$routed ? 'ok' : 'wait', smartship_routes_text()];
        case 'COMMISSIONS_ENABLED': case 'PAYOUTS_ENABLED': return ['ok', 'On'];
        case 'CHALLENGES_ENABLED':
            @include_once __DIR__.'/../inc/challenges.php';
            return (function_exists('challenge_enrollment_enabled') && challenge_enrollment_enabled()) ? ['ok', 'People can join'] : ['wait', 'On, but nobody can join yet'];
    }
    return ['ok', 'On'];
};
$pill = ['ok' => 'ok', 'wait' => 'warn', 'off' => ''];

$audit = settings_audit_recent(40, 'ops.');
$csrf = csrf_token();
admin_head('Switches', 'switches');
admin_pagehead('Switches', 'Turn parts of the business on and off, and record approvals. Payment, email and database keys stay on the server.');
if ($message) echo '<div class="auth-alert adm-ok">'.esc($message).'</div>';
if ($error) echo '<div class="auth-alert">'.esc($error).'</div>';
if (!$canEdit) echo '<div class="auth-alert">You can read this page. To change a switch, sign in as a named admin operator.</div>';
?>
<?php foreach (ops_registry() as $group => $items): ?>
<div class="adm-panel">
  <h2 class="adm-panel-h"><?= esc($group) ?></h2>
  <table class="adm-table"><tbody>
  <?php foreach ($items as [$name, $label, $help]): [$state, $note] = $keysFor($name); $forced = ops_forced_by_server($name); ?>
    <tr>
      <td style="width:46%"><b><?= esc($label) ?></b><br><span class="adm-muted"><?= esc($help) ?></span></td>
      <td style="width:24%"><span class="apill <?= $pill[$state] ?>"><?= esc($note) ?></span></td>
      <td>
        <?php if ($forced): ?>
        <span class="adm-muted">Set on the server; change it there.<br><span style="font-size:.78rem">Server variable <?= esc($name) ?></span></span>
        <?php elseif ($canEdit): ?>
        <form method="post" action="/m/admin/switches.php" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
          <input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="act" value="switch"><input type="hidden" name="name" value="<?= esc($name) ?>">
          <input type="hidden" name="value" value="<?= ops_flag($name) ? '0' : '1' ?>">
          <?php if (in_array($name, $needsReason, true)): ?><input type="text" name="reason" placeholder="Why?" maxlength="200" style="min-width:150px" required><?php endif; ?>
          <button class="btn bo-sm <?= ops_flag($name) ? 'btn-out' : '' ?>" type="submit"><?= ops_flag($name) ? 'Turn off' : 'Turn on' ?></button>
        </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody></table>
</div>
<?php endforeach; ?>

<div class="adm-panel adm-form">
  <h2 class="adm-panel-h">Approvals</h2>
  <p class="adm-muted" style="margin:0 0 12px">A name that points to the approval on record: the document, the date or the person. The shop and the publish button check that each needed one is filled in. A box that still reads OWNER-APPROVED-2026-10-11 holds the starting placeholder: replace it with the real reference. The Launch checklist shows it amber until you do.</p>
  <form method="post" action="/m/admin/switches.php">
    <input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="act" value="refs">
    <div class="adm-grid">
      <?php foreach (ops_approvals() as [$name, $label]): ?>
      <label class="field"><span><?= esc($label) ?><?= ops_forced_by_server($name) ? ' <span class="adm-muted">&middot; Set on the server; change it there.</span>' : '' ?></span><input type="text" name="ref[<?= esc($name) ?>]" value="<?= esc(ops_ref($name)) ?>" maxlength="120"<?= $canEdit && !ops_forced_by_server($name) ? '' : ' readonly' ?>></label>
      <?php endforeach; ?>
    </div>
    <?php if ($canEdit): ?><div class="adm-form-actions"><button class="btn" type="submit">Save approvals</button></div><?php endif; ?>
  </form>
</div>

<div class="adm-panel adm-form">
  <h2 class="adm-panel-h">Values</h2>
  <?php foreach (ops_values() as [$name, $label, $help]):
    if ($name === 'SUBSCRIPTION_DISCOUNT_PERCENT') {   /* the Smartship saving is one figure, kept in Admin > Pricing (subscription_discount_percent()) */
      $__ssPct = subscription_discount_percent();
      $__ssWhere = [];   /* the countries the customer saving applies in (Admin > Pricing) */
      foreach (countries_all(true) as $__c) if (in_array(strtoupper((string)$__c['country_code']), pricing_customer_smartship_countries(), true)) $__ssWhere[] = (string)$__c['name'];
      echo '<p class="field" style="margin:0 0 14px"><b>Smartship saving</b>: set in <a href="/m/admin/pricing.php">Admin &gt; Pricing</a> (now '.esc($__ssPct !== null ? rtrim(rtrim(number_format((float)$__ssPct, 2), '0'), '.').'%' : 'not set')
        .', for customers in '.esc($__ssWhere ? implode(', ', $__ssWhere) : 'no country').'; elsewhere Smartship is at the retail price)</p>';
      continue;
    } ?>
  <form method="post" action="/m/admin/switches.php" style="margin-bottom:14px">
    <input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="act" value="value"><input type="hidden" name="name" value="<?= esc($name) ?>">
    <label class="field"><span><?= esc($label) ?> <span class="adm-muted">&middot; <?= esc($help) ?></span></span>
      <input type="text" name="value" value="<?= esc(ops_value($name)) ?>" maxlength="400"<?= $canEdit && !ops_forced_by_server($name) ? '' : ' readonly' ?>></label>
    <?php if (ops_forced_by_server($name)): ?><p class="adm-muted" style="margin:.3rem 0 0">Set on the server; change it there. Server variable <?= esc($name) ?></p>
    <?php elseif ($canEdit): ?><div class="adm-form-actions"><button class="btn bo-sm" type="submit">Save</button></div><?php endif; ?>
  </form>
  <?php endforeach; ?>
</div>

<div class="adm-panel">
  <h2 class="adm-panel-h">Recent changes</h2>
  <table class="adm-table"><thead><tr><th>When</th><th>Setting</th><th>Now</th><th>By</th><th>Why</th></tr></thead><tbody>
  <?php if (!$audit): ?><tr><td colspan="5" class="adm-muted">Nothing changed yet.</td></tr>
  <?php else: foreach ($audit as $a): ?>
    <tr><td><?= esc((string)$a['changed_at']) ?></td><td><?= esc(strtoupper(substr((string)$a['setting_key'], 4))) ?></td><td><?= esc(trim((string)$a['new_value_json'], '"')) ?></td><td><?= esc((string)$a['changed_by']) ?></td><td class="adm-muted"><?= esc((string)$a['reason']) ?></td></tr>
  <?php endforeach; endif; ?>
  </tbody></table>
</div>
<?php admin_foot(); ?>
