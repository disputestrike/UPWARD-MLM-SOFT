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
require_once __DIR__.'/../m/inc/commission.php';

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
    'm_partner_ledger',
    'm_partner_balances',
    'm_payout_requests',
    'm_commissions',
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
/* group 2: the day-0 welcome is queued at once and the rest of the series is an enrollment (m/inc/journeys.php) */
integration_check('welcome enrollment queues the day-0 welcome', queue_welcome($email, 'Test Person', 'integration_test'));
integration_check('welcome queues one message and an active series enrollment', (int)scalar($db, "SELECT COUNT(*) FROM m_email_queue WHERE to_email='consented@example.test'") === 1
    && (int)scalar($db, "SELECT COUNT(*) FROM m_lifecycle_enrollments WHERE email='consented@example.test' AND program_key='brand_welcome' AND status='active' AND current_step='welcome'") === 1);
integration_check('welcome sequence is idempotent', !queue_welcome($email, 'Test Person', 'integration_test')
    && (int)scalar($db, "SELECT COUNT(*) FROM m_email_queue WHERE to_email='consented@example.test'") === 1
    && (int)scalar($db, "SELECT COUNT(*) FROM m_lifecycle_enrollments WHERE email='consented@example.test' AND program_key='brand_welcome'") === 1);
$welcomeEnrollment = mysqli_fetch_assoc(mysqli_query($db, "SELECT * FROM m_lifecycle_enrollments WHERE email='consented@example.test' AND program_key='brand_welcome' LIMIT 1")) ?: [];
integration_check('welcome schedule: day 0 now, the next step on day 2', $welcomeEnrollment !== []
    && (string)$welcomeEnrollment['next_action_at'] === journey_db_time(journey_due_at(['email' => $email, 'enrolled_at' => $welcomeEnrollment['enrolled_at'], 'context' => []], 2)));

$log = [];
putenv('EMAIL_SENDING_ENABLED=0');   /* the master switch is on by default now; this check is about it being off */
[$sent,$failed,$held] = mail_process_queue(10, $log);
putenv('EMAIL_SENDING_ENABLED');
integration_check('external email master switch holds the queue', $sent === 0 && $failed === 0 && $held === 0
    && (int)scalar($db, "SELECT COUNT(*) FROM m_email_queue WHERE status='queued'") === 1);

integration_check('withdrawal records consent and suppresses queued marketing', consent_record($email, false, 'integration_unsubscribe'));
integration_check('withdrawn contact is no longer marketable', !consent_ok($email));
integration_check('all queued marketing is suppressed after withdrawal', (int)scalar($db, "SELECT COUNT(*) FROM m_email_queue WHERE status='suppressed'") === 1);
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
putenv('PARTNER_APPLICATIONS_ENABLED=1');
putenv('PARTNER_TERMS_VERSION=partner-test-v1');
putenv('PARTNER_DISCLOSURE_VERSION=disclosure-test-v1');
putenv('COMMISSION_RATE=0.15');
putenv('PARTNER_APPROVAL_REF=partner-program-test-approval');
$application = partner_apply('user-partner-1', 'partner@example.test');
integration_check(
    'partner application records exact acceptance without granting entitlement',
    is_array($application) && $application['status'] === 'applied'
    && partner_profile_for_candidate($application['partner_ref']) === null
);
$approved = partner_admin_decide((int)$application['id'], 'operator-2', 'approve');
$profile = partner_profile_for_candidate($application['partner_ref']);
integration_check('exact current partner approvals are eligible', is_array($approved) && is_array($profile) && $profile['user_id'] === 'user-partner-1');
putenv('PARTNER_TERMS_VERSION=partner-test-v2');
integration_check('a terms-version change immediately invalidates old eligibility', partner_profile_for_candidate($application['partner_ref']) === null);
putenv('PARTNER_TERMS_VERSION=partner-test-v1');

$commission = commission_record([
    'ref' => 'ORDER-PARTNER-1',
    'buyer_id' => 'buyer-1',
    'buyer_email' => 'buyer@example.test',
    'referrer_id' => $application['partner_ref'],
    'subtotal' => 100.00,
], true);
integration_check(
    'captured approved referral creates an earned commission',
    is_array($commission) && $commission['status'] === 'earned' && abs((float)$commission['amount'] - 15.00) < 0.001
);
integration_check(
    'earning is one immutable ledger event with an atomic balance projection',
    (int)scalar($db, "SELECT COUNT(*) FROM m_partner_ledger WHERE order_ref='ORDER-PARTNER-1' AND event_type='commission_earned'") === 1
    && abs((float)scalar($db, "SELECT available FROM m_partner_balances WHERE partner_ref='".mysqli_real_escape_string($db, $application['partner_ref'])."'") - 15.00) < 0.001
);
commission_capture('ORDER-PARTNER-1');
integration_check(
    'replayed capture cannot duplicate earnings',
    (int)scalar($db, "SELECT COUNT(*) FROM m_partner_ledger WHERE order_ref='ORDER-PARTNER-1'") === 1
);
$reversed = commission_reverse('ORDER-PARTNER-1');
integration_check(
    'refund creates one immutable reversal and returns the projected liability to zero',
    is_array($reversed) && $reversed['status'] === 'reversed'
    && (int)scalar($db, "SELECT COUNT(*) FROM m_partner_ledger WHERE order_ref='ORDER-PARTNER-1'") === 2
    && abs((float)scalar($db, "SELECT available FROM m_partner_balances WHERE partner_ref='".mysqli_real_escape_string($db, $application['partner_ref'])."'")) < 0.001
);
commission_reverse('ORDER-PARTNER-1');
integration_check(
    'replayed reversal cannot duplicate the ledger event',
    (int)scalar($db, "SELECT COUNT(*) FROM m_partner_ledger WHERE order_ref='ORDER-PARTNER-1'") === 2
);

$payoutSource = commission_record([
    'ref' => 'ORDER-PARTNER-2',
    'buyer_id' => 'buyer-2',
    'buyer_email' => 'buyer2@example.test',
    'referrer_id' => $application['partner_ref'],
    'subtotal' => 100.00,
], true);
/* a PayPal address other than the account email must be a verified one (security review 2026-12-03) */
mysqli_query($db, "DELETE FROM m_email_verify WHERE email='partner-paypal@example.test'");
mysqli_query($db, "INSERT INTO m_email_verify (email,token,verified,created_at,verified_at) VALUES ('partner-paypal@example.test','',1,NOW(),NOW())");
$payout = partner_payout_request('user-partner-1', 'partner@example.test', 'partner-paypal@example.test', 10.00);
integration_check(
    'payout request atomically moves available funds into reserve',
    is_array($payout)
    && abs((float)scalar($db, "SELECT available FROM m_partner_balances WHERE partner_ref='".mysqli_real_escape_string($db, $application['partner_ref'])."'") - 5.00) < 0.001
    && abs((float)scalar($db, "SELECT reserved FROM m_partner_balances WHERE partner_ref='".mysqli_real_escape_string($db, $application['partner_ref'])."'") - 10.00) < 0.001
);
$approvedPayout = partner_payout_decide((int)$payout['id'], 'finance-operator-1', 'approve', 'Verified payout request.');
integration_check(
    'named finance operator can approve a reserved payout',
    is_array($approvedPayout) && $approvedPayout['status'] === 'approved'
);
integration_check(
    'same operator cannot both approve and record provider payment',
    partner_payout_decide((int)$payout['id'], 'finance-operator-1', 'paid', 'Attempted same-operator payment.', 'PAYPAL-TEST-001') === null
    && scalar($db, "SELECT status FROM m_payout_requests WHERE id=".(int)$payout['id']) === 'approved'
);
$paidPayout = partner_payout_decide((int)$payout['id'], 'finance-operator-2', 'paid', 'Provider payment verified.', 'PAYPAL-TEST-001');
integration_check(
    'different operator records payment with provider evidence',
    is_array($paidPayout) && $paidPayout['status'] === 'paid'
    && scalar($db, "SELECT paid_by FROM m_payout_requests WHERE id=".(int)$payout['id']) === 'finance-operator-2'
    && abs((float)scalar($db, "SELECT reserved FROM m_partner_balances WHERE partner_ref='".mysqli_real_escape_string($db, $application['partner_ref'])."'")) < 0.001
    && abs((float)scalar($db, "SELECT lifetime_paid FROM m_partner_balances WHERE partner_ref='".mysqli_real_escape_string($db, $application['partner_ref'])."'") - 10.00) < 0.001
);
integration_check(
    'immutable liability ledger reconciles to the partner balance projection',
    abs(
        (float)scalar($db, "SELECT COALESCE(SUM(liability_delta),0) FROM m_partner_ledger")
        - (float)scalar($db, "SELECT COALESCE(SUM(available+reserved),0) FROM m_partner_balances")
    ) < 0.001
);

mysqli_query($db, "DELETE FROM m_email_verify WHERE email='partner-paypal@example.test'");

echo $failures === 0 ? "\nLIFECYCLE/PARTNER INTEGRATION PASS\n" : "\n{$failures} LIFECYCLE/PARTNER FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
