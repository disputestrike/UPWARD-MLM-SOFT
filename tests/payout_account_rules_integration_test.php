<?php
declare(strict_types=1);

/*
 * Payout account rules from the independent security review: commission is paid only to the
 * partner's own account (the account name must match the registered name or the reviewer writes
 * why it differs), and one bank account cannot be verified for two partners.
 */
putenv('APP_ENV=test');
require_once __DIR__.'/../m/inc/lib.php';

$failures = 0; $passes = 0;
function par_check(string $name, bool $ok): void { global $failures, $passes; echo ($ok ? 'PASS' : 'FAIL')." - {$name}\n"; if ($ok) $passes++; else $failures++; }
function par_sql(mysqli $db, string $sql): void { if (!$db->query($sql)) throw new RuntimeException('fixture failed: '.$db->error); }

$db = db();
if (!$db || !function_exists('payout_profile_review')) { echo "FAIL - integration database or support module unavailable\n"; exit(1); }

par_sql($db, "DELETE FROM m_payout_profiles WHERE person_ref IN ('PARP-A','PARP-B')");
par_sql($db, "DELETE FROM m_people WHERE person_ref IN ('PARP-A','PARP-B')");
$hash = str_repeat('c', 64);
foreach ([['PARP-A', 'PAR-A', 'Ada Obi', 'par-a@example.test'], ['PARP-B', 'PAR-B', 'Bola Ade', 'par-b@example.test']] as [$ref, $member, $name, $email]) {
    $st = $db->prepare("INSERT INTO m_people (person_ref,account_kind,legacy_distributor_id,canonical_email,email_sha256,display_name,commission_eligible,status,link_status,source_record_sha256) VALUES (?,'distributor',?,?,SHA2(?,256),?,1,'active','source_verified',?)");
    $st->bind_param('ssssss', $ref, $member, $email, $email, $name, $hash); $st->execute();
}
$kycRule = setting('support.payout_profile_requires_kyc', true);
$twoRule = setting('support.payout_profile_two_person', true);
setting_save($db, 'support.payout_profile_requires_kyc', '0', 'test:payout-rules', 'payout account rules test fixture');
setting_save($db, 'support.payout_profile_two_person', '1', 'test:payout-rules', 'payout account rules test fixture');

$bank = static function (string $ref, string $accountName, string $number) use ($db): int {
    $r = payout_profile_submit($db, $ref, ['country_code' => 'NG', 'bank_id' => (int)(payout_banks_for($db, 'NG')[0]['id'] ?? 0), 'bank_name' => 'Test Bank', 'bank_code' => 'TB001',
        'account_name' => $accountName, 'account_number' => $number, 'own_name' => 1]);
    return (int)($r['id'] ?? 0);
};

/* name must match */
$b1 = $bank('PARP-B', 'Ada Obi', '0123456781');
par_check('the account is submitted', $b1 > 0 && payout_profile_review($db, $b1, 'check', 'op:first')['ok']);
par_check('an account in another person\'s name is not verified without a reason', !payout_profile_review($db, $b1, 'verify', 'op:second')['ok']);
par_check('with a written reason the reviewer can still verify it (audited)', payout_profile_review($db, $b1, 'verify', 'op:second', 'Partner uses married name on KYC document')['ok']);

/* one account per partner */
$a1 = $bank('PARP-A', 'Ada Obi', '0123456781');
par_check('the same bank account cannot be verified for a second partner', $a1 > 0 && payout_profile_review($db, $a1, 'check', 'op:first')['ok'] && !payout_profile_review($db, $a1, 'verify', 'op:second')['ok']);
$a2 = $bank('PARP-A', 'Ada Obi', '0123456782');
par_check('the partner\'s own account in their own name is verified', $a2 > 0 && payout_profile_review($db, $a2, 'check', 'op:first')['ok'] && payout_profile_review($db, $a2, 'verify', 'op:second')['ok'] && payout_profile_verified($db, 'PARP-A') !== null);

setting_save($db, 'support.payout_profile_requires_kyc', $kycRule, 'test:payout-rules', 'restore after payout account rules test');
setting_save($db, 'support.payout_profile_two_person', $twoRule, 'test:payout-rules', 'restore after payout account rules test');
par_sql($db, "DELETE FROM m_payout_profiles WHERE person_ref IN ('PARP-A','PARP-B')");
par_sql($db, "DELETE FROM m_people WHERE person_ref IN ('PARP-A','PARP-B')");

echo $failures === 0 ? "\nPAYOUT ACCOUNT RULES INTEGRATION PASS ({$passes} checks)\n" : "\n{$failures} PAYOUT ACCOUNT RULES FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
