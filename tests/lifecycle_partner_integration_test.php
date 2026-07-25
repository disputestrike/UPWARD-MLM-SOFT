<?php
declare(strict_types=1);

putenv('APP_ENV=test');
putenv('APP_URL=http://localhost');
putenv('APP_SECRET=integration-secret-that-is-at-least-32-bytes');
putenv('MARKETING_LEGAL_VERSION=privacy-test-v1');
putenv('APPROVED_MARKETING_PROGRAMS=brand_welcome_v1,abandoned_cart_v1,replenishment_v1,winback_v1,review_request_v1,broadcast_v1');
putenv('EMAIL_SENDING_ENABLED');
putenv('BROADCASTS_ENABLED');
putenv('LIFECYCLE_SCANS');

require_once __DIR__.'/../m/inc/mailer.php';
require_once __DIR__.'/../m/inc/partners.php';

$db = db();
if (!$db) {
    fwrite(STDERR, "Database unavailable\n");
    exit(1);
}

$failures = 0;
function integration_check(string $name, bool $condition): void {
    global $failures;
    echo ($condition ? 'PASS' : 'FAIL')." — {$name}\n";
    if (!$condition) $failures++;
}
function scalar(mysqli $db, string $sql) {
    $result = mysqli_query($db, $sql);
    if (!$result) return null;
    $row = mysqli_fetch_row($result);
    return $row[0] ?? null;
}

foreach ([
    'm_email_provider_events',
    'm_lifecycle_events',
    'm_lifecycle_enrollments',
    'm_email_queue',
    'm_suppress',
    'm_crm_contacts',
    'm_marketing_consent_events',
    'm_partner_terms_events',
    'm_referral_attributions',
    'm_partner_profiles',
] as $table) {
    mysqli_query($db, "DELETE FROM {$table}");
}

$email = 'consented@example.test';
integration_check('affirmative consent is durably recorded', consent_record($email, true, 'integration_test'));
integration_check('latest affirmative consent is marketable', consent_ok($email));
integration_check('welcome enrollment queues all three approved steps', queue_welcome($email, 'Test Person', 'integration_test'));
integration_check('welcome sequence contains exactly three messages', (int)scalar($db, "SELECT COUNT(*) FROM m_email_queue WHERE to_email='consented@example.test'") === 3);
integration_check('welcome sequence is idempotent', !queue_welcome($email, 'Test Person', 'integration_test')
    && (int)scalar($db, "SELECT COUNT(*) FROM m_email_queue WHERE to_email='consented@example.test'") === 3);
integration_check('welcome schedule uses day 0, 3, and 10', (int)scalar($db, "SELECT COUNT(DISTINCT DATE(scheduled_at)) FROM m_email_queue WHERE to_email='consented@example.test'") === 3);

$log = [];
[$sent,$failed,$held] = mail_process_queue(10, $log);
integration_check('external email master switch holds the queue', $sent === 0 && $failed === 0 && $held === 0
    && (int)scalar($db, "SELECT COUNT(*) FROM m_email_queue WHERE status='queued'") === 3);

integration_check('withdrawal records consent and suppresses queued marketing', consent_record($email, false, 'integration_unsubscribe'));
integration_check('withdrawn contact is no longer marketable', !consent_ok($email));
integration_check('all queued marketing is suppressed after withdrawal', (int)scalar($db, "SELECT COUNT(*) FROM m_email_queue WHERE status='suppressed'") === 3);
integration_check('CRM projection reflects withdrawal', scalar($db, "SELECT consent_status FROM m_crm_contacts WHERE email='consented@example.test'") === 'withdrawn');

$transactionalEmail = 'account@example.test';
integration_check(
    'transactional reset can queue without marketing consent',
    queue_password_reset($transactionalEmail, 'Account Holder', 'http://localhost/m/reset.php?t=test')
);
$messageId = (int)scalar($db, "SELECT id FROM m_email_queue WHERE to_email='account@example.test' ORDER BY id DESC LIMIT 1");
mysqli_query($db, "UPDATE m_email_queue SET provider_id='resend_test_1',status='sent' WHERE id={$messageId}");
$eventBody = json_encode([
    'type' => 'email.delivered',
    'created_at' => gmdate('c'),
    'data' => ['email_id' => 'resend_test_1'],
], JSON_UNESCAPED_SLASHES);
[$processed,$outcome] = resend_webhook_process((string)$eventBody, 'svix_integration_1');
integration_check('provider event updates the matching outbox row', $processed && $outcome === 'processed'
    && scalar($db, "SELECT delivery_status FROM m_email_queue WHERE id={$messageId}") === 'delivered');
[$duplicate,$duplicateOutcome] = resend_webhook_process((string)$eventBody, 'svix_integration_1');
integration_check('provider webhook replay is idempotent', $duplicate && $duplicateOutcome === 'duplicate'
    && (int)scalar($db, "SELECT COUNT(*) FROM m_email_provider_events WHERE svix_id='svix_integration_1'") === 1);

putenv('COMMISSIONS_ENABLED=1');
putenv('PARTNER_PROGRAM_ENABLED=1');
putenv('PARTNER_TERMS_VERSION=partner-test-v1');
putenv('PARTNER_DISCLOSURE_VERSION=disclosure-test-v1');
putenv('COMMISSION_RATE=0.15');
$stmt = mysqli_prepare($db, "INSERT INTO m_partner_profiles
  (partner_ref,user_id,partner_type,status,terms_version,disclosure_version,
   terms_accepted_at,disclosure_accepted_at,approved_by,approved_at)
  VALUES ('PARTNER1','user-partner-1','affiliate','approved','partner-test-v1','disclosure-test-v1',
          NOW(),NOW(),'operator-2',NOW())");
mysqli_stmt_execute($stmt);
$profile = partner_profile_for_candidate('partner1');
integration_check('exact current partner approvals are eligible', is_array($profile) && $profile['user_id'] === 'user-partner-1');
putenv('PARTNER_TERMS_VERSION=partner-test-v2');
integration_check('a terms-version change immediately invalidates old eligibility', partner_profile_for_candidate('PARTNER1') === null);

echo $failures === 0 ? "\nLIFECYCLE/PARTNER INTEGRATION PASS\n" : "\n{$failures} LIFECYCLE/PARTNER FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
