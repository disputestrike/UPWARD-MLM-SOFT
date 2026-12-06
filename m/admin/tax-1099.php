<?php
declare(strict_types=1);
/*
 * Admin > 1099 report: US Brand Partners paid $600 or more in a calendar year, with the taxpayer number on
 * their payout account, for the yearly information return. Finance or admin only; the number is shown here
 * and in the CSV, nowhere else.
 */
require_once __DIR__.'/inc.php';
admin_guard();
if (!admin_role_allows(['admin', 'finance'])) { http_response_code(403); exit('Finance or admin role required.'); }
$db = db();
$year = (int)($_GET['year'] ?? date('Y'));
if ($year < 2024 || $year > (int)date('Y') + 1) $year = (int)date('Y');
$threshold = 600.0;
$rows = [];
if ($db) {
    $st = $db->prepare("SELECT r.participant_id, SUM(r.amount) AS points, SUM(r.local_amount) AS local_amount, MAX(r.local_currency) AS local_currency, COUNT(*) AS payouts
        FROM m_compensation_payout_requests r WHERE r.status='paid' AND r.country_code='US' AND ".admin_country_scope_sql('r.country_code')." AND YEAR(COALESCE(r.paid_at, r.requested_at))=? GROUP BY r.participant_id HAVING SUM(r.local_amount) >= ? ORDER BY local_amount DESC");
    $st->bind_param('id', $year, $threshold);
    $st->execute();
    $res = $st->get_result();
    while ($r = $res->fetch_assoc()) {
        $p = $db->prepare("SELECT person.person_ref, person.display_name, person.canonical_email, prof.tax_id_enc, prof.tax_id_last4, prof.tax_id_kind, prof.account_name
            FROM m_people person LEFT JOIN m_payout_profiles prof ON prof.person_ref=person.person_ref AND prof.status IN ('verified','checked','pending') AND prof.tax_id_last4<>''
            WHERE person.legacy_distributor_id=? ORDER BY prof.id DESC LIMIT 1");
        $pid = (string)$r['participant_id'];
        $p->bind_param('s', $pid); $p->execute();
        $who = $p->get_result()->fetch_assoc() ?: [];
        $tin = '';
        if (!empty($who['tax_id_enc'])) { try { $tin = tax_id_decrypt((string)$who['tax_id_enc']); } catch (Throwable $e) { $tin = ''; } }
        $rows[] = ['member_id' => $pid, 'name' => (string)($who['display_name'] ?? ''), 'email' => (string)($who['canonical_email'] ?? ''), 'account_name' => (string)($who['account_name'] ?? ''),
            'paid_usd' => (float)$r['local_amount'], 'payouts' => (int)$r['payouts'], 'tin_kind' => (string)($who['tax_id_kind'] ?? ''), 'tin' => $tin, 'tin_last4' => (string)($who['tax_id_last4'] ?? '')];
    }
}
if (($_GET['csv'] ?? '') === '1') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="upward-1099-'.$year.'.csv"');
    header('Cache-Control: no-store, private');
    $out = fopen('php://output', 'w');
    fputcsv($out, csv_safe_row(['Member ID', 'Name', 'Email', 'Account name', 'Paid (USD)', 'Payouts', 'TIN kind', 'TIN']));
    foreach ($rows as $r) fputcsv($out, csv_safe_row([$r['member_id'], $r['name'], $r['email'], $r['account_name'], number_format($r['paid_usd'], 2, '.', ''), $r['payouts'], $r['tin_kind'], $r['tin']]));
    fclose($out); exit;
}
admin_head('1099 report', 'tax-1099');
admin_pagehead('1099 report', 'US Brand Partners paid $600 or more in the year, with the taxpayer number from their payout account.');
?>
<div class="adm-panel">
  <form method="get" action="/m/admin/tax-1099.php" style="display:flex;gap:10px;align-items:center;margin-bottom:12px">
    <label class="field" style="margin:0"><span>Year</span><input type="number" name="year" value="<?= $year ?>" min="2024" max="<?= (int)date('Y') + 1 ?>"></label>
    <button class="btn btn-out bo-sm" type="submit">Show</button>
    <a class="btn bo-sm" href="/m/admin/tax-1099.php?year=<?= $year ?>&amp;csv=1">Download CSV</a>
  </form>
  <table class="adm-table"><thead><tr><th>Member</th><th>Name</th><th>Email</th><th class="r">Paid (USD)</th><th class="r">Payouts</th><th>Taxpayer number</th></tr></thead><tbody>
  <?php if (!$rows): ?><tr><td colspan="6" class="adm-muted">No US partner reached $<?= number_format($threshold, 0) ?> in <?= $year ?>.</td></tr>
  <?php else: foreach ($rows as $r): ?>
    <tr><td><?= esc($r['member_id']) ?></td><td><?= esc($r['name']) ?></td><td><?= esc($r['email']) ?></td><td class="r"><?= esc(number_format($r['paid_usd'], 2)) ?></td><td class="r"><?= (int)$r['payouts'] ?></td>
      <td><?= $r['tin'] !== '' ? esc($r['tin_kind'].' '.$r['tin']) : '<span class="apill warn">Missing: ask the partner to add it (Business Center > Payout account)</span>' ?></td></tr>
  <?php endforeach; endif; ?>
  </tbody></table>
</div>
<?php admin_foot(); ?>
