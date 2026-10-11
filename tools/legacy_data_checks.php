<?php
declare(strict_types=1);
/*
 * Checks on the carried-over data before (and after) the production import. Read-only. Prints what to repair:
 *   php tools/legacy_data_checks.php
 * Each line names the problem, how many rows, and the first few identifiers.
 */
require_once __DIR__.'/../m/inc/lib.php';
$db = db();
if (!$db) { fwrite(STDERR, "No database.\n"); exit(1); }
$out = [];
$show = static function (string $label, mysqli_result|false $q, string $col) use (&$out): void {
    $ids = []; $n = 0;
    if ($q) while ($r = $q->fetch_assoc()) { $n++; if (count($ids) < 8) $ids[] = (string)$r[$col]; }
    $out[] = sprintf('%-70s %5d  %s', $label, $n, implode(', ', $ids).($n > 8 ? ', ...' : ''));
};
$show('Binary parent does not exist (volume stops here)', $db->query("SELECT b.member_id FROM m_binary_positions b LEFT JOIN m_people p ON p.legacy_distributor_id=b.parent_id WHERE b.position_status='active' AND b.parent_id<>'' AND p.person_ref IS NULL"), 'member_id');
$show('More than one member in the same binary slot (parent:leg)', $db->query("SELECT CONCAT(parent_id,':',leg) AS slot FROM m_binary_positions WHERE position_status='active' AND parent_id<>'' GROUP BY parent_id,leg HAVING COUNT(*)>1"), 'slot');
$show('Sponsor does not exist', $db->query("SELECT s.member_id FROM m_sponsor_relationships s LEFT JOIN m_people p ON p.legacy_distributor_id=s.sponsor_id WHERE s.relationship_status='active' AND s.sponsor_id<>'' AND p.person_ref IS NULL"), 'member_id');
$show('Email shared by more than two partner accounts (set up through support)', $db->query("SELECT canonical_email FROM m_people WHERE account_kind='distributor' AND canonical_email<>'' GROUP BY canonical_email HAVING COUNT(*)>2"), 'canonical_email');
$show('Email is not a valid address (cannot sign in or be contacted)', $db->query("SELECT legacy_distributor_id FROM m_people WHERE account_kind='distributor' AND status='active' AND canonical_email<>'' AND canonical_email NOT REGEXP '^[^@[:space:]]+@[^@[:space:]]+\\\\.[^@[:space:]]+$'"), 'legacy_distributor_id');
$show('No email at all', $db->query("SELECT legacy_distributor_id FROM m_people WHERE account_kind='distributor' AND status='active' AND canonical_email=''"), 'legacy_distributor_id');
$show('Member ID outside the country-code pattern (CC######)', $db->query("SELECT legacy_distributor_id FROM m_people WHERE account_kind='distributor' AND legacy_distributor_id NOT REGEXP '^[A-Z]{2}[0-9]{6}$'"), 'legacy_distributor_id');
$show('Phone shared by more than two partner accounts', $db->query("SELECT phone FROM m_people WHERE account_kind='distributor' AND phone<>'' GROUP BY phone HAVING COUNT(*)>2"), 'phone');
$show('No country on the profile', $db->query("SELECT legacy_distributor_id FROM m_people WHERE account_kind='distributor' AND status='active' AND (country_code IS NULL OR country_code='')"), 'legacy_distributor_id');
$lb = $db->query("SHOW TABLES LIKE 'm_legacy_balances'");
if ($lb && $lb->num_rows) $show('Legacy balance above 100,000 (check before honouring)', $db->query("SELECT CONCAT(participant_id,' ',amount) AS who FROM m_legacy_balances WHERE amount>100000"), 'who');
echo implode("\n", $out)."\n";
