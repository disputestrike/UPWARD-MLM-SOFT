<?php
declare(strict_types=1);
/*
 * Admin > Emails, in eight tabs. Marketing and admin roles only.
 *   Overview   health at a glance (sending, the queue, failures, bounces, suppressions) and how many of each email went
 *              out in the last 7 and 30 days.
 *   Flows      every email in the registry (m/inc/email_flows.php): who gets it, what sends it, when, in which
 *              countries, and whether it is on right now with the exact reason when it is not.
 *   Switches   the owner switch for each marketing program (APPROVED_MARKETING_PROGRAMS, saved through ops_save() with
 *              the settings audit; read-only when the server variable is set) and the last 20 changes.
 *   Preview    any email built from fixture data (m/inc/email_samples.php) for a reader in the US or Nigeria, at 600 and
 *              375 px, with the plain-text version. Nothing is written and nothing is sent.
 *   Test send  any email to an address you type, with [TEST] in the subject (mail_send_test(): 20 an hour).
 *   Outbox     the latest 100 queued or sent emails with addresses masked; looking up one exact address is recorded in
 *              the settings audit.
 *   Gallery    every email that is not retired, phone and desktop side by side, US or Nigeria.
 *   Settings   the send settings in email_settings_schema() (m/inc/email_data.php), each change saved to m_settings
 *              under "email.<key>" with the settings audit trail.
 */
require_once __DIR__.'/inc.php';
require_once __DIR__.'/../inc/mailer.php';
require_once __DIR__.'/../inc/email_samples.php';
admin_guard();
if (!admin_role_allows(['marketing', 'admin'])) { http_response_code(403); exit('Marketing or admin role required.'); }
$db = db();
$operator = admin_operator_id();
$schema = email_settings_schema();
$tabs = ['overview' => 'Overview', 'flows' => 'Flows', 'switches' => 'Switches', 'preview' => 'Preview', 'test' => 'Test send',
    'outbox' => 'Outbox', 'gallery' => 'Gallery', 'settings' => 'Settings'];
$tab = (string)($_GET['tab'] ?? 'overview');
if (!isset($tabs[$tab])) $tab = 'overview';
$msg = ''; $error = '';

/* every email that is not retired, and the one the Preview, Test send and Gallery tabs show */
$active = [];
foreach (email_flows() as $key => $flow) if (empty($flow['retired'])) $active[(string)$key] = $flow;
$cc = strtoupper((string)($_REQUEST['cc'] ?? 'US')) === 'NG' ? 'NG' : 'US';
$pick = (string)($_REQUEST['flow'] ?? '');
if (!isset($active[$pick])) $pick = (string)array_key_first($active);

/* the marketing programs the owner switches on: program_version => [flow keys], in registry order */
$programs = [];
foreach ($active as $key => $flow) {
    if (empty($flow['needs_approval']) || (string)$flow['program'] === '') continue;
    $programs[strtolower((string)$flow['program'].'_'.(string)$flow['version'])][] = $key;
}
$serverPrograms = ops_forced_by_server('APPROVED_MARKETING_PROGRAMS');
$serverNote = 'Set on the server. Change APPROVED_MARKETING_PROGRAMS in Railway to change this.';
$approvedList = static function (): array {
    $out = [];
    foreach (preg_split('/[\s,]+/', strtolower(ops_value('APPROVED_MARKETING_PROGRAMS')), -1, PREG_SPLIT_NO_EMPTY) as $item) {
        $item = (string)preg_replace('/[^a-z0-9_:-]/', '', $item);
        if ($item !== '') $out[$item] = true;
    }
    return array_keys($out);
};
$lookup = null; $lookupMask = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? 'settings');
    $tab = ['switches' => 'switches', 'test' => 'test', 'lookup' => 'outbox'][$action] ?? 'settings';
    if (!csrf_ok($_POST['csrf'] ?? '')) {
        $error = 'Your session expired. Please try again.';
    } elseif (!$db) {
        $error = 'The database is not reachable, so nothing was saved.';
    } elseif ($action === 'switches') {
        /* the list is rebuilt from the boxes ticked; a name in it that no email uses is kept as it is */
        if ($serverPrograms) {
            $error = $serverNote.' Nothing was saved.';
        } else {
            $ticked = array_map('strval', (array)($_POST['programs'] ?? []));
            $unknown = array_values(array_diff($ticked, array_keys($programs)));
            $current = $approvedList();
            $kept = [];
            foreach ($current as $item) {
                $base = str_replace(':', '_', $item);
                if (!isset($programs[$base])) $kept[] = $item;
            }
            $next = array_merge(array_values(array_filter(array_keys($programs), static fn($p) => in_array($p, $ticked, true))), $kept);
            $value = implode(',', $next);
            if ($unknown) {
                $error = 'Unknown program: '.implode(', ', $unknown).'. Nothing was saved.';
            } elseif (strlen($value) > 400) {
                $error = 'The list is longer than 400 characters, so it cannot be saved here. Nothing was saved.';
            } else {
                $on = static fn(array $list): array => array_values(array_filter(array_keys($programs), static fn($p) => in_array($p, $list, true) || in_array(str_replace('_v', ':v', $p), $list, true)));
                $wasOn = $on($current); $nowOn = $on($next);
                try {
                    $changed = ops_save($db, 'APPROVED_MARKETING_PROGRAMS', $value, $operator, 'Admin > Emails > Switches');
                    $added = array_diff($nowOn, $wasOn); $removed = array_diff($wasOn, $nowOn);
                    $msg = !$changed ? 'Nothing changed.' : 'Saved.'.($added ? ' Switched on: '.implode(', ', $added).'.' : '').($removed ? ' Switched off: '.implode(', ', $removed).'.' : '');
                } catch (Throwable $e) {
                    $error = 'The switches could not be saved. Try again in a minute.';
                }
            }
        }
    } elseif ($action === 'test') {
        $sample = email_sample($pick, $cc);
        if ($sample['error'] !== '') {
            $error = 'No test was sent: '.$sample['error'];
        } else {
            [$ok, $words] = mail_send_test((string)($_POST['to'] ?? ''), $pick, $sample['subject'], $sample['raw'], $operator);
            if ($ok) $msg = $words; else $error = $words;
        }
    } elseif ($action === 'lookup') {
        /* one exact address: recorded first (masked), shown only when the record was written */
        $address = email_normalize((string)($_POST['address'] ?? ''));
        if ($address === '') {
            $error = 'Enter one complete email address to look up.';
        } elseif (!settings_audit_record($db, 'email.outbox_lookup', '', email_mask($address), $operator, 'outbox lookup')) {
            $error = 'The lookup could not be recorded, so it was not run. Try again in a minute.';
        } else {
            $lookupMask = email_mask($address);
            $lookup = [];
            $stmt = @$db->prepare('SELECT id, to_email, flow, message_kind, subject, status, delivery_status, error, created_at, scheduled_at, sent_at
                FROM m_email_queue WHERE to_email=? ORDER BY id DESC LIMIT 100');
            if ($stmt) {
                $stmt->bind_param('s', $address);
                if ($stmt->execute()) { $res = $stmt->get_result(); while ($r = $res->fetch_assoc()) $lookup[] = $r; }
            }
        }
    } else {
        /* check every field first; save only when all of them are valid */
        $changes = []; $bad = [];
        foreach ($schema as $key => $field) {
            if ($field['type'] === 'readonly' || !array_key_exists($key, $_POST)) continue;
            $raw = trim((string)$_POST[$key]);
            if ($field['type'] === 'code') {
                /* blank, or a live code from Admin > Promos that anyone may use (not a first-order or personal code) */
                $value = strtoupper((string)preg_replace('/[^A-Za-z0-9]/', '', $raw));
                if ($value !== '') {
                    $promo = null;
                    $find = $db->prepare('SELECT first_order_only, assigned_email, single_use FROM m_promos WHERE code=? LIMIT 1');
                    if ($find) { $find->bind_param('s', $value); if ($find->execute()) $promo = $find->get_result()->fetch_assoc(); }
                    if (!$promo || !empty($promo['first_order_only']) || trim((string)($promo['assigned_email'] ?? '')) !== '' || !empty($promo['single_use'])) {
                        $bad[] = $field['label'].' (blank, or a code from Admin > Promos that is not a first-order or personal code)';
                        continue;
                    }
                }
            } elseif ($field['type'] === 'select') {
                if (!isset($field['options'][$raw])) { $bad[] = $field['label']; continue; }
                $value = $raw;
            } else {
                if (!preg_match('/^\d{1,2}$/', $raw) || (int)$raw < $field['min'] || (int)$raw > $field['max']) { $bad[] = $field['label'].' ('.$field['min'].' to '.$field['max'].')'; continue; }
                $value = (int)$raw;
            }
            if ($value !== email_setting_value($key)) $changes[$key] = $value;
        }
        if ($bad) {
            $error = 'Check these and save again: '.implode(', ', $bad).'. Nothing was saved.';
        } elseif (!$changes) {
            $msg = 'Nothing changed.';
        } else {
            try {
                foreach ($changes as $key => $value) setting_save($db, 'email.'.$key, $value, $operator, 'Admin > Emails');
                $msg = 'Saved: '.implode(', ', array_map(static fn($k) => $schema[$k]['label'], array_keys($changes))).'.';
            } catch (Throwable $e) {
                $error = 'The settings could not be saved. Try again in a minute.';
            }
        }
    }
}

$countries = static function ($value): string {
    if (is_array($value)) return implode(', ', array_map('strval', $value));
    return ['all' => 'All countries', 'program' => 'Brand Partner program countries'][(string)$value] ?? (string)$value;
};
$groups = ['order' => 'Orders', 'account' => 'Account', 'finance' => 'Payouts and statements', 'support' => 'Support', 'partner' => 'Brand Partners',
    'owner' => 'Owner alerts', 'lead' => 'New leads', 'nurture' => 'Nurture', 'customer' => 'Customers', 'winback' => 'Win-back', 'birthday' => 'Birthday',
    'event' => 'Events', 'campaign' => 'Campaigns'];
$when = static function ($t): string { $t = (string)$t; return $t === '' ? '' : trim(email_date($t).', '.email_time($t), ', '); };
$one = static function (string $sql) use ($db) {
    if (!$db) return null;
    $q = @$db->query($sql);
    return $q ? ($q->fetch_row()[0] ?? null) : null;
};
$url = static fn(array $q): string => '/m/admin/emails.php?'.http_build_query($q);
$flowSelect = static function (string $selected, bool $all = false) use ($active, $groups): string {
    $out = $all ? '<option value="">Every email</option>' : '';
    $byGroup = [];
    foreach ($active as $key => $flow) $byGroup[(string)$flow['group']][$key] = $flow;
    foreach ($byGroup as $group => $items) {
        $out .= '<optgroup label="'.esc($groups[$group] ?? ucfirst($group)).'">';
        foreach ($items as $key => $flow) $out .= '<option value="'.esc($key).'"'.($key === $selected ? ' selected' : '').'>'.esc((string)$flow['label']).' ('.esc($key).')</option>';
        $out .= '</optgroup>';
    }
    return $out;
};
$frames = static function (string $html, string $label, bool $lazy = false): string {
    $l = $lazy ? ' loading="lazy"' : '';
    return '<div style="display:flex;gap:18px;flex-wrap:wrap;align-items:flex-start">'
        .'<div><div class="adm-muted">Desktop, 600 px</div><iframe title="'.esc($label).' on a desktop" sandbox="" srcdoc="'.esc($html).'"'.$l.' style="width:600px;height:820px;border:1px solid #ddd;background:#fff"></iframe></div>'
        .'<div><div class="adm-muted">Phone, 375 px</div><iframe title="'.esc($label).' on a phone" sandbox="" srcdoc="'.esc($html).'"'.$l.' style="width:375px;height:820px;border:1px solid #ddd;background:#fff"></iframe></div>'
        .'</div>';
};
$ccToggle = static function (string $tabKey, array $extra = []) use ($cc, $url): string {
    $out = '<div class="adm-filters" style="margin-top:0">';
    foreach (['US' => 'United States', 'NG' => 'Nigeria'] as $code => $label) $out .= '<a href="'.esc($url(['tab' => $tabKey] + $extra + ['cc' => $code])).'"'.($cc === $code ? ' class="on"' : '').'>'.$label.'</a>';
    return $out.'</div>';
};

admin_head('Emails', 'emails');
admin_pagehead('Emails', 'Every email Upward sends, who gets it, and whether it is on. New marketing programs stay off until you switch them on.');
if ($msg !== '') echo '<div class="auth-alert adm-ok">'.esc($msg).'</div>';
if ($error !== '') echo '<div class="auth-alert">'.esc($error).'</div>';
?>
<div class="adm-filters">
  <?php foreach ($tabs as $key => $label): ?><a href="<?= esc($key === 'overview' ? '/m/admin/emails.php' : $url(['tab' => $key])) ?>"<?= $tab === $key ? ' class="on"' : '' ?>><?= esc($label) ?></a><?php endforeach; ?>
</div>
<?php if ($tab === 'overview'):
    $orders = email_flow_status('order_confirmation');
    $marketing = email_flow_status('welcome');
    $marketingBase = $marketing['on'] || strpos((string)$marketing['reason'], 'Waiting for the owner switch') === 0;
    $programsOn = count(array_filter(array_keys($programs), static function (string $p): bool { $cut = strrpos($p, '_'); return marketing_program_approved(substr($p, 0, (int)$cut), substr($p, (int)$cut + 1)); }));
    $waiting = (int)$one("SELECT COUNT(*) FROM m_email_queue WHERE status IN ('queued','processing')");
    $overdue = (string)$one("SELECT MIN(scheduled_at) FROM m_email_queue WHERE status='queued' AND scheduled_at<=NOW()-INTERVAL 15 MINUTE");
    $sentDay = (int)$one("SELECT COUNT(*) FROM m_email_queue WHERE status='sent' AND sent_at>=NOW()-INTERVAL 1 DAY");
    $failedDay = (int)$one("SELECT COUNT(*) FROM m_email_queue WHERE status='failed' AND created_at>=NOW()-INTERVAL 1 DAY");
    $bounced = (int)$one("SELECT COUNT(*) FROM m_email_queue WHERE delivery_status IN ('bounced','complained') AND COALESCE(sent_at,created_at)>=NOW()-INTERVAL 7 DAY");
    $suppressed = (int)$one('SELECT COUNT(*) FROM m_suppress');
    $lastSent = (string)$one("SELECT MAX(sent_at) FROM m_email_queue WHERE status='sent'");
    $scheduled = $one("SELECT COUNT(*) FROM m_email_campaigns WHERE status IN ('scheduled','sending')");
    $counts = [];
    if ($db) {
        $q = @$db->query("SELECT flow,
            SUM(status='sent' AND sent_at>=NOW()-INTERVAL 7 DAY), SUM(status='sent' AND sent_at>=NOW()-INTERVAL 30 DAY),
            SUM(status IN ('skipped','expired','suppressed','capped','digested','cancelled') AND created_at>=NOW()-INTERVAL 30 DAY),
            SUM(status='failed' AND created_at>=NOW()-INTERVAL 30 DAY), SUM(status IN ('queued','processing'))
            FROM m_email_queue WHERE created_at>=NOW()-INTERVAL 45 DAY OR status IN ('queued','processing') GROUP BY flow");
        if ($q) while ($r = $q->fetch_row()) $counts[(string)$r[0]] = array_map('intval', array_slice($r, 1));
    }
    $total = [0, 0, 0, 0, 0];
    foreach ($counts as $c) foreach ($c as $i => $n) $total[$i] += $n; ?>
<section class="adm-stats">
  <div class="adm-stat"><span class="adm-stat-k">Order and account email</span><b style="font-size:1.2rem"><?= $orders['on'] ? 'On' : 'Off' ?></b><span class="adm-stat-s"><?= esc($orders['on'] ? 'Receipts, links and notices go out' : (string)$orders['reason']) ?></span></div>
  <div class="adm-stat"><span class="adm-stat-k">Marketing programs on</span><b><?= (int)$programsOn ?> of <?= count($programs) ?></b><span class="adm-stat-s"><?= esc($marketingBase ? 'Switches tab; each also needs the person\'s consent' : (string)$marketing['reason']) ?></span></div>
  <div class="adm-stat"><span class="adm-stat-k">Waiting to send</span><b><?= number_format($waiting) ?></b><span class="adm-stat-s"><?= $overdue !== '' ? 'Oldest due since '.esc($when($overdue)) : 'Nothing overdue' ?></span></div>
  <div class="adm-stat"><span class="adm-stat-k">Sent, last 24 hours</span><b><?= number_format($sentDay) ?></b><span class="adm-stat-s"><?= $lastSent !== '' ? 'Last at '.esc($when($lastSent)) : 'None sent yet' ?></span></div>
  <div class="adm-stat"><span class="adm-stat-k">Failed, last 24 hours</span><b><?= number_format($failedDay) ?></b><span class="adm-stat-s">After every retry</span></div>
  <div class="adm-stat"><span class="adm-stat-k">Bounced or complained</span><b><?= number_format($bounced) ?></b><span class="adm-stat-s">Last 7 days, from Resend</span></div>
  <div class="adm-stat"><span class="adm-stat-k">Suppressed addresses</span><b><?= number_format($suppressed) ?></b><span class="adm-stat-s">Never sent marketing</span></div>
  <?php if ($scheduled !== null): ?><div class="adm-stat"><span class="adm-stat-k">Campaigns scheduled</span><b><?= (int)$scheduled ?></b><span class="adm-stat-s"><a class="adm-link" href="/m/admin/campaigns.php">Admin &gt; Campaigns</a></span></div><?php endif; ?>
</section>
<div class="adm-panel">
  <div class="adm-panel-h"><h2>Each email, last 7 and 30 days</h2></div>
  <table class="adm-table">
    <thead><tr><th>Email</th><th>Sent, 7 days</th><th>Sent, 30 days</th><th>Held back or skipped, 30 days</th><th>Failed, 30 days</th><th>Waiting</th><th>On or off</th></tr></thead>
    <tbody>
    <?php foreach ($active as $key => $flow): $c = $counts[$key] ?? [0, 0, 0, 0, 0]; $status = email_flow_status($key); ?>
      <tr>
        <td><b><?= esc((string)$flow['label']) ?></b><br><span class="adm-muted"><?= esc($key) ?></span></td>
        <td><?= number_format($c[0]) ?></td><td><?= number_format($c[1]) ?></td><td><?= number_format($c[2]) ?></td><td><?= number_format($c[3]) ?></td><td><?= number_format($c[4]) ?></td>
        <td><b><?= $status['on'] ? 'On' : 'Off' ?></b><?php if (!$status['on']): ?><br><span class="adm-muted"><?= esc((string)$status['reason']) ?></span><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
      <tr><td><b>All emails</b></td><td><b><?= number_format($total[0]) ?></b></td><td><b><?= number_format($total[1]) ?></b></td><td><b><?= number_format($total[2]) ?></b></td><td><b><?= number_format($total[3]) ?></b></td><td><b><?= number_format($total[4]) ?></b></td><td></td></tr>
    </tbody>
  </table>
  <p class="adm-muted" style="margin-top:10px;font-size:.85rem">Held back or skipped: the frequency cap or quiet hours held it past its last day, the person unsubscribed, or its code or bundle ended before it went out. The Outbox tab shows each one with its reason.</p>
</div>
<?php elseif ($tab === 'flows'): ?>
<div class="adm-panel">
  <table class="adm-table">
    <thead><tr><th>Email</th><th>Group</th><th>Kind</th><th>Who gets it</th><th>What sends it</th><th>When</th><th>Countries</th><th>On or off</th></tr></thead>
    <tbody>
    <?php foreach ($active as $key => $flow): $status = email_flow_status((string)$key); ?>
      <tr>
        <td><b><?= esc((string)$flow['label']) ?></b><br><span class="adm-muted"><?= esc((string)$key) ?></span></td>
        <td><?= esc($groups[(string)$flow['group']] ?? ucfirst((string)$flow['group'])) ?></td>
        <td><?= esc(email_kind_words((string)$flow['kind'])) ?></td>
        <td><?= esc((string)$flow['audience']) ?></td>
        <td><?= esc((string)$flow['trigger']) ?></td>
        <td><?= esc((string)$flow['timing']) ?></td>
        <td><?= esc($countries($flow['countries'])) ?></td>
        <td><b><?= $status['on'] ? 'On' : 'Off' ?></b><?php if (!$status['on']): ?><br><span class="adm-muted"><?= esc((string)$status['reason']) ?></span><?php endif; ?>
          <?php if ((string)$status['note'] !== ''): ?><br><span class="adm-muted"><?= esc((string)$status['note']) ?></span><?php endif; ?>
          <br><a class="adm-link" href="<?= esc($url(['tab' => 'preview', 'flow' => $key, 'cc' => (string)$flow['countries'] === 'program' ? 'NG' : 'US'])) ?>">Preview</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php elseif ($tab === 'switches'):
    $current = $approvedList();
    $history = [];
    if ($db) {
        $q = @$db->query("SELECT old_value_json, new_value_json, changed_by, reason, changed_at FROM m_settings_audit WHERE setting_key='ops.approved_marketing_programs' ORDER BY id DESC LIMIT 20");
        if ($q) while ($r = $q->fetch_assoc()) $history[] = $r;
    }
    $listOf = static function ($json): array {
        $v = json_decode((string)$json, true);
        return is_string($v) ? array_values(array_filter(array_map('trim', preg_split('/[\s,]+/', strtolower($v)) ?: []))) : [];
    }; ?>
<div class="adm-panel adm-form">
  <?php if ($serverPrograms): ?><div class="auth-alert"><?= esc($serverNote) ?></div><?php endif; ?>
  <p class="adm-muted">A marketing email goes out only when its program is switched on here and the person agreed to marketing email. Order and account emails do not need a switch.</p>
  <form method="post" action="/m/admin/emails.php?tab=switches">
    <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
    <input type="hidden" name="action" value="switches">
    <table class="adm-table">
      <thead><tr><th>On</th><th>Program</th><th>Emails in it</th><th>Kind</th></tr></thead>
      <tbody>
      <?php foreach ($programs as $program => $keys):
          $cut = strrpos($program, '_');
          $isOn = marketing_program_approved(substr($program, 0, (int)$cut), substr($program, (int)$cut + 1));
          $kinds = array_unique(array_map(static fn($k) => email_kind_words((string)$active[$k]['kind']), $keys)); ?>
        <tr>
          <td><input type="checkbox" name="programs[]" value="<?= esc($program) ?>"<?= $isOn ? ' checked' : '' ?><?= $serverPrograms ? ' disabled' : '' ?> aria-label="<?= esc($program) ?>"></td>
          <td><b><?= esc($program) ?></b><br><span class="adm-muted"><?= $isOn ? 'On' : 'Off' ?></span></td>
          <td><?= implode('<br>', array_map(static fn($k) => esc((string)$active[$k]['label']).' <span class="adm-muted">('.esc($k).')</span>', $keys)) ?></td>
          <td><?= esc(implode(', ', $kinds)) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php $extra = array_values(array_filter($current, static fn($i) => !isset($programs[str_replace(':', '_', $i)]))); if ($extra): ?>
      <p class="adm-muted" style="margin-top:10px">Also in the list, kept as they are (no email here uses them): <?= esc(implode(', ', $extra)) ?></p>
    <?php endif; ?>
    <?php if (!$serverPrograms): ?><div class="adm-form-actions"><button class="btn btn-teal">Save switches</button></div><?php endif; ?>
  </form>
</div>
<div class="adm-panel">
  <div class="adm-panel-h"><h2>Last 20 changes</h2></div>
  <?php if (!$history): ?><p class="adm-empty">No changes yet.</p><?php else: ?>
  <table class="adm-table">
    <thead><tr><th>When</th><th>Who</th><th>Switched on</th><th>Switched off</th><th>Where</th></tr></thead>
    <tbody>
    <?php foreach ($history as $h): $old = $listOf($h['old_value_json']); $new = $listOf($h['new_value_json']); ?>
      <tr>
        <td><?= esc($when($h['changed_at'])) ?></td>
        <td><?= esc((string)$h['changed_by']) ?></td>
        <td><?= esc(implode(', ', array_diff($new, $old)) ?: 'None') ?></td>
        <td><?= esc(implode(', ', array_diff($old, $new)) ?: 'None') ?></td>
        <td class="adm-muted"><?= esc((string)$h['reason']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</div>
<?php elseif ($tab === 'preview'):
    $sample = email_sample($pick, $cc); ?>
<div class="adm-panel adm-form">
  <form method="get" action="/m/admin/emails.php" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
    <input type="hidden" name="tab" value="preview">
    <label class="field"><span>Email</span><select name="flow"><?= $flowSelect($pick) ?></select></label>
    <label class="field"><span>Reader in</span><select name="cc"><option value="US"<?= $cc === 'US' ? ' selected' : '' ?>>United States</option><option value="NG"<?= $cc === 'NG' ? ' selected' : '' ?>>Nigeria</option></select></label>
    <div class="adm-form-actions"><button class="btn btn-teal">Show</button></div>
  </form>
</div>
<div class="adm-panel">
  <div class="adm-panel-h"><h2><?= esc((string)$active[$pick]['label']) ?></h2><span class="adm-muted"><?= esc($pick) ?> &middot; <?= esc(email_kind_words((string)$active[$pick]['kind'])) ?></span></div>
  <?php if ($sample['error'] !== ''): ?>
    <p class="adm-empty"><?= esc($sample['error']) ?></p>
  <?php else: ?>
    <p><b>Subject:</b> <?= esc($sample['subject']) ?><br><b>Preheader:</b> <?= esc($sample['preheader']) ?></p>
    <p class="adm-muted">Built from sample data for Ada Johnson in <?= $cc === 'NG' ? 'Nigeria' : 'the United States' ?>. Nothing is saved and nothing is sent.<?= $sample['code_sample'] ? ' The code shown is a sample: no welcome offer is live in Admin > Promos.' : '' ?></p>
    <?= $frames($sample['html'], (string)$active[$pick]['label']) ?>
    <h3 style="margin-top:18px">Plain-text version</h3>
    <pre style="white-space:pre-wrap;max-width:640px;background:#faf8f3;border:1px solid #e6e0d4;padding:12px;font-size:.85rem"><?= esc($sample['text']) ?></pre>
    <p><a class="adm-link" href="<?= esc($url(['tab' => 'test', 'flow' => $pick, 'cc' => $cc])) ?>">Send this as a test</a></p>
  <?php endif; ?>
</div>
<?php elseif ($tab === 'test'):
    $left = email_test_sends_left($operator); ?>
<div class="adm-panel adm-form">
  <p class="adm-muted">The test goes to the address you type, with [TEST] in the subject, built from the same sample data as the Preview tab. Its unsubscribe link cannot unsubscribe anyone.</p>
  <form method="post" action="/m/admin/emails.php?tab=test">
    <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
    <input type="hidden" name="action" value="test">
    <label class="field"><span>Email</span><select name="flow"><?= $flowSelect($pick) ?></select></label>
    <label class="field"><span>Reader in</span><select name="cc"><option value="US"<?= $cc === 'US' ? ' selected' : '' ?>>United States</option><option value="NG"<?= $cc === 'NG' ? ' selected' : '' ?>>Nigeria</option></select></label>
    <label class="field"><span>Send to</span><input type="email" name="to" maxlength="190" required autocomplete="off"></label>
    <div class="adm-form-actions"><button class="btn btn-teal"<?= $left <= 0 ? ' disabled' : '' ?>>Send test</button></div>
  </form>
  <p class="adm-muted" style="margin-top:12px">Tests left this hour: <b><?= (int)$left ?></b> of 20.<?= !email_sending_enabled() ? ' Email sending is off, so a test is queued and goes out once sending is switched on.' : '' ?></p>
</div>
<?php elseif ($tab === 'outbox'):
    $statuses = ['queued', 'processing', 'sent', 'failed', 'skipped', 'capped', 'digested', 'expired', 'suppressed', 'cancelled'];
    $kinds = ['transactional', 'marketing', 'requested', 'partner'];
    $fFlow = (string)($_GET['flow_filter'] ?? ''); if (!isset($active[$fFlow]) && $fFlow !== 'account_email_test') $fFlow = '';
    $fStatus = (string)($_GET['status'] ?? ''); if (!in_array($fStatus, $statuses, true)) $fStatus = '';
    $fKind = (string)($_GET['kind'] ?? ''); if (!in_array($fKind, $kinds, true)) $fKind = '';
    $rows = $lookup;
    if ($rows === null && $db) {
        $where = []; $types = ''; $args = [];
        if ($fFlow !== '') { $where[] = 'flow=?'; $types .= 's'; $args[] = $fFlow; }
        if ($fStatus !== '') { $where[] = 'status=?'; $types .= 's'; $args[] = $fStatus; }
        if ($fKind !== '') { $where[] = 'message_kind=?'; $types .= 's'; $args[] = $fKind; }
        $stmt = @$db->prepare('SELECT id, to_email, flow, message_kind, subject, status, delivery_status, error, created_at, scheduled_at, sent_at FROM m_email_queue'
            .($where ? ' WHERE '.implode(' AND ', $where) : '').' ORDER BY id DESC LIMIT 100');
        $rows = [];
        if ($stmt) {
            if ($args) { $bind = array_merge([$types], $args); $refs = []; foreach ($bind as $i => $v) $refs[$i] = &$bind[$i]; call_user_func_array([$stmt, 'bind_param'], $refs); }
            if ($stmt->execute()) { $res = $stmt->get_result(); while ($r = $res->fetch_assoc()) $rows[] = $r; }
        }
    }
    $rows = $rows ?? []; ?>
<div class="adm-panel adm-form">
  <form method="get" action="/m/admin/emails.php" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
    <input type="hidden" name="tab" value="outbox">
    <label class="field"><span>Email</span><select name="flow_filter"><?= $flowSelect($fFlow, true) ?><option value="account_email_test"<?= $fFlow === 'account_email_test' ? ' selected' : '' ?>>Test sends (account_email_test)</option></select></label>
    <label class="field"><span>Status</span><select name="status"><option value="">Any</option><?php foreach ($statuses as $s): ?><option value="<?= esc($s) ?>"<?= $fStatus === $s ? ' selected' : '' ?>><?= esc($s) ?></option><?php endforeach; ?></select></label>
    <label class="field"><span>Kind</span><select name="kind"><option value="">Any</option><?php foreach ($kinds as $k): ?><option value="<?= esc($k) ?>"<?= $fKind === $k ? ' selected' : '' ?>><?= esc(email_kind_words($k)) ?></option><?php endforeach; ?></select></label>
    <div class="adm-form-actions"><button class="btn btn-teal">Filter</button></div>
  </form>
  <form method="post" action="/m/admin/emails.php?tab=outbox" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;margin-top:12px">
    <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
    <input type="hidden" name="action" value="lookup">
    <label class="field"><span>Look up one exact address</span><input type="email" name="address" maxlength="190" required autocomplete="off"></label>
    <div class="adm-form-actions"><button class="btn">Look up</button></div>
  </form>
  <p class="adm-muted" style="margin-top:8px;font-size:.85rem">Addresses are masked. Each lookup is kept in the settings audit with your name.</p>
</div>
<div class="adm-panel">
  <div class="adm-panel-h"><h2><?= $lookup !== null ? 'Emails to '.esc($lookupMask) : 'Latest 100' ?></h2></div>
  <?php if (!$rows): ?><p class="adm-empty">No emails match.</p><?php else: ?>
  <table class="adm-table">
    <thead><tr><th>Queued</th><th>Email</th><th>To</th><th>Subject</th><th>Status</th><th>Sent</th><th>Note</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): $fl = (string)$r['flow']; ?>
      <tr>
        <td><?= esc($when($r['created_at'])) ?></td>
        <td><?= esc((string)(email_flow($fl)['label'] ?? $fl)) ?><br><span class="adm-muted"><?= esc($fl) ?> &middot; <?= esc((string)$r['message_kind']) ?></span></td>
        <td><?= esc(email_mask((string)$r['to_email'])) ?></td>
        <td><?= esc(mb_strimwidth((string)$r['subject'], 0, 80, '...')) ?></td>
        <td><?= a_pill((string)$r['status']) ?><?php if (!in_array((string)$r['delivery_status'], ['pending', '', (string)$r['status']], true)): ?><br><span class="adm-muted"><?= esc((string)$r['delivery_status']) ?></span><?php endif; ?></td>
        <td><?= esc($when($r['sent_at'] ?? '')) ?><?php if ((string)$r['status'] === 'queued'): ?><span class="adm-muted">Due <?= esc($when($r['scheduled_at'])) ?></span><?php endif; ?></td>
        <td class="adm-muted"><?= esc(mb_strimwidth((string)($r['error'] ?? ''), 0, 120, '...')) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</div>
<?php elseif ($tab === 'gallery'): ?>
<div class="adm-panel">
  <?= $ccToggle('gallery') ?>
  <p class="adm-muted">Every email that is not retired, built from sample data for a reader in <?= $cc === 'NG' ? 'Nigeria' : 'the United States' ?>. Nothing is saved and nothing is sent. To keep a copy, run <code>php bin/email_gallery.php</code> on a computer with the code.</p>
</div>
<?php foreach ($active as $key => $flow): $sample = email_sample($key, $cc); ?>
<div class="adm-panel" id="email-<?= esc($key) ?>">
  <div class="adm-panel-h"><h2><?= esc((string)$flow['label']) ?></h2><span class="adm-muted"><?= esc($key) ?> &middot; <?= esc(email_kind_words((string)$flow['kind'])) ?></span></div>
  <?php if ($sample['error'] !== ''): ?>
    <p class="adm-empty"><?= esc($sample['error']) ?></p>
  <?php else: ?>
    <p><b>Subject:</b> <?= esc($sample['subject']) ?><br><b>Preheader:</b> <?= esc($sample['preheader']) ?></p>
    <?= $frames($sample['html'], (string)$flow['label'], true) ?>
  <?php endif; ?>
</div>
<?php endforeach; ?>
<?php else: ?>
<div class="adm-panel adm-form">
  <form method="post" action="/m/admin/emails.php?tab=settings">
    <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
    <input type="hidden" name="action" value="settings">
    <?php foreach ($schema as $key => $field): $current = email_setting_value($key); ?>
      <label class="field"><span><?= esc($field['label']) ?></span>
        <?php if ($field['type'] === 'readonly'): ?>
          <b><?= (string)$current !== '' ? esc(email_date((string)$current) ?: (string)$current) : 'None yet' ?></b>
        <?php elseif ($field['type'] === 'code'): ?>
          <input type="text" name="<?= esc($key) ?>" value="<?= esc((string)$current) ?>" maxlength="40" style="text-transform:uppercase" autocomplete="off">
        <?php elseif ($field['type'] === 'select'): ?>
          <select name="<?= esc($key) ?>">
            <?php foreach ($field['options'] as $value => $label): ?><option value="<?= esc((string)$value) ?>"<?= (string)$current === (string)$value ? ' selected' : '' ?>><?= esc($label) ?></option><?php endforeach; ?>
          </select>
        <?php else: ?>
          <input type="number" name="<?= esc($key) ?>" value="<?= (int)$current ?>" min="<?= (int)$field['min'] ?>" max="<?= (int)$field['max'] ?>" step="1" required>
        <?php endif; ?>
        <small class="adm-muted"><?= esc($field['help']) ?></small>
      </label>
    <?php endforeach; ?>
    <div class="adm-form-actions"><button class="btn btn-teal">Save settings</button></div>
  </form>
  <p class="adm-muted" style="margin-top:14px;font-size:.85rem">Every change is kept in the settings audit with your name.</p>
</div>
<?php endif; ?>
<?php admin_foot(); ?>
