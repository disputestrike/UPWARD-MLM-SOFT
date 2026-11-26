<?php
declare(strict_types=1);

/*
 * The one-time Business Center setup link for a carried-over Brand Partner, printed instead of emailed, so the owner can
 * walk through an old member's real first sign-in on a local or staging copy where email is not connected. The link is
 * the same one business-claim.php emails (one use, one hour). Refuses to run in production.
 *
 *   php tools/dev_setup_link.php GH311365
 */
require_once __DIR__.'/../m/inc/lib.php';
require_once __DIR__.'/../m/inc/person_auth.php';

if (app_is_production()) { fwrite(STDERR, "Refused: dev_setup_link never runs in production; partners get their link by email.\n"); exit(1); }
$memberId = strtoupper(trim((string)($argv[1] ?? '')));
$db = db();
if (!$db || $memberId === '') { fwrite(STDERR, "Usage: php tools/dev_setup_link.php <member ID>\n"); exit(1); }
$stmt = $db->prepare("SELECT person_ref FROM m_people WHERE account_kind='distributor' AND status='active' AND legacy_distributor_id=? LIMIT 1");
$stmt->bind_param('s', $memberId);
$stmt->execute();
$personRef = (string)($stmt->get_result()->fetch_row()[0] ?? '');
if ($personRef === '') { fwrite(STDERR, "No active Brand Partner {$memberId}.\n"); exit(1); }
$issued = business_claim_token_issue($db, $personRef, 3600);
if (!$issued) { fwrite(STDERR, "Could not issue a setup link (APP_SECRET missing?).\n"); exit(1); }
echo app_url().'/m/business-claim.php?t='.$issued[0], "\n";
