<?php
declare(strict_types=1);
/*
 * Admin > Audit log (admin role only): who did what in the admin, from the records the site already keeps.
 *
 *   m_member_audit    admin sign-ins and refused sign-ins (subject type "operator", actions signin / signin_failed),
 *                     Admin users changes (invites, roles, page and country access, teams, disabling), team changes
 *                     (subject type "team") and Brand Partner and customer changes
 *   m_settings_audit  every switch, setting, price and payment-setting change, and closed payment reviews
 *   m_support_audit   staff decisions on KYC documents, payout accounts and private files
 *
 * Filters by person, area, action and dates, and the same rows as a CSV. Values whose name says password, secret,
 * token, code, hash, key, tax ID or account number are shown as [hidden]; nothing here prints a password, an
 * authenticator secret or a sign-in link.
 */
require_once __DIR__.'/inc.php';
admin_guard();
if (!admin_role_allows('admin')) { http_response_code(403); header('Content-Type: text/plain; charset=utf-8'); exit('Admin role required.'); }

const AUDIT_AREAS = [
    'signin' => 'Sign-ins',
    'access' => 'Admin users and teams',
    'people' => 'Brand Partners and customers',
    'settings' => 'Switches and settings',
    'support' => 'KYC and payout accounts',
];

/* A value is hidden when its name looks like a secret. */
function audit_secret_name(string $name): bool
{
    return preg_match('/(^|[._-])(pass|password|passwd|secret|token|totp|mfa|otp|hash|api_?key|private_?key|signature|tax_id|account_number|card_number|cvv|pin)([._-]|$)/i', $name) === 1;
}
function audit_redact($value, string $name = '')
{
    if ($name !== '' && audit_secret_name($name)) return '[hidden]';
    if (is_array($value)) { $out = []; foreach ($value as $k => $v) $out[$k] = audit_redact($v, is_string($k) ? $k : ''); return $out; }
    return $value;
}
/* Stored JSON as one short readable line, secrets hidden. */
function audit_detail_text(?string $json, string $name = ''): string
{
    if ($json === null || $json === '') return '';
    $decoded = json_decode($json, true);
    if (json_last_error() !== JSON_ERROR_NONE) return audit_secret_name($name) ? '[hidden]' : $json;
    $clean = audit_redact($decoded, $name);
    return is_array($clean) ? (string)json_encode($clean, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : (string)(is_bool($clean) ? ($clean ? 'true' : 'false') : $clean);
}

/* The filtered rows, newest first, from every source; at most $limit. */
function audit_rows(mysqli $db, array $f, int $limit): array
{
    $from = $f['from'].' 00:00:00';
    $to = date('Y-m-d 00:00:00', strtotime($f['to'].' +1 day'));
    $person = $f['person'];
    $personIds = [];
    if ($person !== '') {
        $personIds[] = $person;
        $st = $db->prepare('SELECT operator_id FROM m_admin_operators WHERE email=? OR operator_id=?');
        if ($st) { $st->bind_param('ss', $person, $person); $st->execute(); foreach ($st->get_result()->fetch_all(MYSQLI_NUM) as $r) $personIds[] = (string)$r[0]; }
        $personIds = array_values(array_unique($personIds));
    }
    $rows = [];
    $area = $f['area'];
    $action = $f['action'];

    if (in_array($area, ['', 'signin', 'access', 'people'], true) && $action !== 'setting_changed') {
        $where = ['created_at>=?', 'created_at<?']; $types = 'ss'; $params = [$from, $to];
        if ($area === 'signin') $where[] = "subject_type='operator' AND action IN ('signin','signin_failed')";
        elseif ($area === 'access') $where[] = "subject_type IN ('operator','team') AND action NOT IN ('signin','signin_failed')";
        elseif ($area === 'people') $where[] = "subject_type NOT IN ('operator','team')";
        if ($action !== '') { $where[] = 'action=?'; $types .= 's'; $params[] = $action; }
        if ($personIds) {
            $marks = implode(',', array_fill(0, count($personIds), '?'));
            $where[] = "(operator_id IN ({$marks}) OR (subject_type='operator' AND subject_id IN ({$marks})) OR detail_json LIKE ?)";
            foreach ([$personIds, $personIds] as $list) foreach ($list as $id) { $types .= 's'; $params[] = $id; }
            $types .= 's'; $params[] = '%"email":"'.addcslashes(strtolower($person), '\\%_').'"%';
        }
        $st = $db->prepare('SELECT id,created_at,operator_id,subject_type,subject_id,action,detail_json,reason FROM m_member_audit WHERE '.implode(' AND ', $where)." ORDER BY created_at DESC,id DESC LIMIT {$limit}");
        if ($st && $st->bind_param($types, ...$params) && $st->execute()) {
            foreach ($st->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
                $kind = (string)$r['subject_type'];
                $areaKey = $kind === 'operator' && in_array($r['action'], ['signin', 'signin_failed'], true) ? 'signin' : (in_array($kind, ['operator', 'team'], true) ? 'access' : 'people');
                $rows[] = ['at' => (string)$r['created_at'], 'who' => (string)$r['operator_id'], 'area' => $areaKey, 'action' => (string)$r['action'],
                    'subject' => $kind.' '.$r['subject_id'], 'detail' => audit_detail_text((string)$r['detail_json']), 'reason' => (string)$r['reason'], 'key' => 'm'.$r['id']];
            }
        }
    }
    if (in_array($area, ['', 'settings'], true) && ($action === '' || $action === 'setting_changed')) {
        $where = ['changed_at>=?', 'changed_at<?']; $types = 'ss'; $params = [$from, $to];
        if ($personIds) { $where[] = 'changed_by IN ('.implode(',', array_fill(0, count($personIds), '?')).')'; foreach ($personIds as $id) { $types .= 's'; $params[] = $id; } }
        $st = $db->prepare('SELECT id,setting_key,old_value_json,new_value_json,changed_by,reason,changed_at FROM m_settings_audit WHERE '.implode(' AND ', $where)." ORDER BY changed_at DESC,id DESC LIMIT {$limit}");
        if ($st && $st->bind_param($types, ...$params) && $st->execute()) {
            foreach ($st->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
                $key = (string)$r['setting_key'];
                $rows[] = ['at' => (string)$r['changed_at'], 'who' => (string)$r['changed_by'], 'area' => 'settings', 'action' => 'setting_changed', 'subject' => $key,
                    'detail' => 'from '.(audit_detail_text($r['old_value_json'] === null ? null : (string)$r['old_value_json'], $key) ?: 'unset').' to '.audit_detail_text((string)$r['new_value_json'], $key),
                    'reason' => (string)$r['reason'], 'key' => 's'.$r['id']];
            }
        }
    }
    if (in_array($area, ['', 'support'], true) && $action !== 'setting_changed') {
        $hasSupport = $db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='m_support_audit'");
        if ($hasSupport && (int)$hasSupport->fetch_row()[0] === 1) {
            $where = ["actor_type='staff'", "entity_type IN ('kyc','payout_profile','file')", 'created_at>=?', 'created_at<?']; $types = 'ss'; $params = [$from, $to];
            if ($action !== '') { $where[] = 'action=?'; $types .= 's'; $params[] = $action; }
            if ($personIds) { $where[] = 'actor_id IN ('.implode(',', array_fill(0, count($personIds), '?')).')'; foreach ($personIds as $id) { $types .= 's'; $params[] = $id; } }
            $st = $db->prepare('SELECT id,entity_type,entity_id,person_ref,action,actor_id,detail,created_at FROM m_support_audit WHERE '.implode(' AND ', $where)." ORDER BY created_at DESC,id DESC LIMIT {$limit}");
            if ($st && $st->bind_param($types, ...$params) && $st->execute()) {
                foreach ($st->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
                    $rows[] = ['at' => (string)$r['created_at'], 'who' => (string)$r['actor_id'], 'area' => 'support', 'action' => (string)$r['action'],
                        'subject' => $r['entity_type'].' '.$r['entity_id'].' ('.$r['person_ref'].')', 'detail' => substr((string)$r['detail'], 0, 500), 'reason' => '', 'key' => 'k'.$r['id']];
                }
            }
        }
    }
    usort($rows, static fn(array $a, array $b): int => [$b['at'], $b['key']] <=> [$a['at'], $a['key']]);
    return array_slice($rows, 0, $limit);
}

$db = db();
if (!$db) { http_response_code(503); exit('Database unavailable.'); }
$today = date('Y-m-d');
$dateOk = static fn(string $d): bool => (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false;
$fromIn = trim((string)($_GET['from'] ?? ''));
$toIn = trim((string)($_GET['to'] ?? ''));
$filters = [
    'person' => strtolower(substr(trim((string)($_GET['person'] ?? '')), 0, 190)),
    'area' => array_key_exists((string)($_GET['area'] ?? ''), AUDIT_AREAS) ? (string)$_GET['area'] : '',
    'action' => preg_match('/^[a-z0-9_]{2,40}$/', (string)($_GET['action'] ?? '')) ? (string)$_GET['action'] : '',
    'to' => $dateOk($toIn) ? $toIn : $today,
];
$filters['from'] = $dateOk($fromIn) ? $fromIn : date('Y-m-d', strtotime($filters['to'].' -29 days'));
if ($filters['from'] > $filters['to']) [$filters['from'], $filters['to']] = [$filters['to'], $filters['from']];

/* who an operator ID is, for the "Who" column */
$names = [];
foreach (a_rows('SELECT operator_id,email FROM m_admin_operators') as $op) $names[(string)$op['operator_id']] = (string)$op['email'];
foreach (admin_operators() as $op) $names[(string)$op['id']] = (string)$op['email'];
$whoText = static fn(string $id): string => isset($names[$id]) ? $names[$id].' ('.$id.')' : $id;

if (($_GET['csv'] ?? '') === '1') {
    $rows = audit_rows($db, $filters, 5000);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="upward-audit-'.$filters['from'].'-to-'.$filters['to'].'.csv"');
    header('Cache-Control: no-store, private');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['when', 'who', 'area', 'action', 'subject', 'detail', 'reason'], ',', '"', '\\');
    foreach ($rows as $r) fputcsv($out, csv_safe_row([$r['at'], $whoText($r['who']), AUDIT_AREAS[$r['area']] ?? $r['area'], $r['action'], $r['subject'], $r['detail'], $r['reason']]), ',', '"', '\\');
    fclose($out);
    exit;
}

$rows = audit_rows($db, $filters, 500);
$actions = [];
foreach (a_rows('SELECT DISTINCT action FROM m_member_audit ORDER BY action LIMIT 200') as $a) $actions[(string)$a['action']] = true;
$actions['setting_changed'] = true;
ksort($actions);
$labels = ['signin' => 'Signed in', 'signin_failed' => 'Sign-in refused', 'setting_changed' => 'Setting changed',
    'google_signin' => 'Shopper signed in with Google', 'google_signin_failed' => 'Shopper Google sign-in refused'];

admin_head('Audit log', 'audit');
admin_pagehead('Audit log', 'Sign-ins, refused sign-ins, Admin users and team changes, switch and setting changes, and Brand Partner, customer and KYC decisions. '.count($rows).' entr'.(count($rows) === 1 ? 'y' : 'ies').' from '.$filters['from'].' to '.$filters['to'].'.');
?>
<div class="adm-panel">
  <form method="get" class="asearch" style="max-width:none;flex-wrap:wrap">
    <input name="person" value="<?= esc($filters['person']) ?>" placeholder="Person: email or operator ID" style="min-width:240px">
    <select name="area"><option value="">Every area</option><?php foreach (AUDIT_AREAS as $k => $label): ?><option value="<?= esc($k) ?>"<?= $filters['area'] === $k ? ' selected' : '' ?>><?= esc($label) ?></option><?php endforeach; ?></select>
    <select name="action"><option value="">Every action</option><?php foreach (array_keys($actions) as $a): ?><option value="<?= esc($a) ?>"<?= $filters['action'] === $a ? ' selected' : '' ?>><?= esc($labels[$a] ?? str_replace('_', ' ', $a)) ?></option><?php endforeach; ?></select>
    <label>From <input type="date" name="from" value="<?= esc($filters['from']) ?>"></label>
    <label>To <input type="date" name="to" value="<?= esc($filters['to']) ?>"></label>
    <button class="btn btn-teal" type="submit">Filter</button>
  </form>
  <p style="margin-top:.6rem"><a class="btn btn-out" href="?<?= esc(http_build_query(array_filter($filters + ['csv' => '1'], static fn($v) => $v !== ''))) ?>">Download these entries (CSV)</a></p>
</div>
<div class="adm-panel">
  <table class="adm-table">
    <thead><tr><th>When</th><th>Who</th><th>Area</th><th>Action</th><th>About</th><th>Detail</th><th>Reason</th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="7" class="adm-empty">Nothing matches these filters.</td></tr>
    <?php else: foreach ($rows as $r): ?><tr data-q="audit-row">
      <td><?= esc($r['at']) ?></td><td><?= esc($whoText($r['who'])) ?></td><td><?= esc(AUDIT_AREAS[$r['area']] ?? $r['area']) ?></td>
      <td><?= esc($labels[$r['action']] ?? str_replace('_', ' ', $r['action'])) ?></td><td><?= esc($r['subject']) ?></td>
      <td style="max-width:360px;overflow-wrap:anywhere"><span class="adm-muted"><?= esc(strlen($r['detail']) > 400 ? substr($r['detail'], 0, 400).'...' : $r['detail']) ?></span></td><td><?= esc($r['reason']) ?></td>
    </tr><?php endforeach; endif; ?>
    </tbody>
  </table>
  <p class="mnote">The newest 500 entries show here; the CSV carries up to 5,000. Values that look like passwords, codes, keys or account numbers are shown as [hidden].</p>
</div>
<?php admin_foot(); ?>
