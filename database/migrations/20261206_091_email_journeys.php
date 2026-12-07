<?php
declare(strict_types=1);

/*
 * Email series for people who have not bought yet, and the yearly and lapse emails (owner, 2026-12-05: nurture the
 * visitors who did not buy, birthdays, and everything a top supplement brand sends).
 *
 * The contact record learns:
 *   - birth_month, birth_day: the birthday a customer gives (month and day only; the year is never needed);
 *   - contact_token: a random tag for the signed one-click links in an email ("keep me on the list", "add my
 *     birthday"), so those links carry no email address;
 *   - sunset_status, sunset_at: the yearly "do you still want our emails?" check ('' never asked or engaged again,
 *     'asked' waiting for a click, 'kept' clicked or bought, 'sunset' no answer in 14 days: marketing email stops).
 * Each enrollment in a series learns its branch (how the person joined: the free guide, the quiz or the footer), the
 * context it was enrolled with (as JSON) and why it ended early.
 * A promo code can belong to one address and work once (the birthday gift codes), and records where it came from.
 *
 * Data steps, each safe to run twice:
 *   (a) the old welcome emails 2 and 3 still waiting in the queue are replaced by the new series: each address with one
 *       waiting is enrolled in the new series as if its first welcome went out when it joined (next step two days in);
 *   (b) those waiting rows are marked superseded, so they never send;
 *   (c) the old welcome enrollments (keyed by the sign-up source) are closed;
 *   (d) contacts take the birthday a customer saved in their account, where the contact has none yet. Addresses are
 *       matched with bound values in PHP, so the two tables' collations never meet.
 * The same (a) to (c) live in journeys_supersede_legacy_welcome() in m/inc/journeys.php for a second pass after deploy.
 */

return [
    'version' => '20261206_091',
    'description' => 'emails: journeys, birthdays, sunset, personal promo codes',
    'up' => static function (mysqli $db): void {
        if (migration_table_exists($db, 'm_crm_contacts')) {
            migration_add_column($db, 'm_crm_contacts', 'birth_month', 'TINYINT UNSIGNED NULL');
            migration_add_column($db, 'm_crm_contacts', 'birth_day', 'TINYINT UNSIGNED NULL');
            migration_add_column($db, 'm_crm_contacts', 'contact_token', 'CHAR(24) NULL');
            migration_add_index($db, 'm_crm_contacts', 'uq_crm_contact_token', 'UNIQUE KEY `uq_crm_contact_token` (`contact_token`)');
            migration_add_column($db, 'm_crm_contacts', 'sunset_status', "VARCHAR(16) NOT NULL DEFAULT ''");
            migration_add_column($db, 'm_crm_contacts', 'sunset_at', 'DATETIME NULL');
        }
        if (migration_table_exists($db, 'm_lifecycle_enrollments')) {
            migration_add_column($db, 'm_lifecycle_enrollments', 'branch', "VARCHAR(24) NOT NULL DEFAULT ''");
            migration_add_column($db, 'm_lifecycle_enrollments', 'context_json', 'TEXT NULL');
            migration_add_column($db, 'm_lifecycle_enrollments', 'exit_reason', "VARCHAR(40) NOT NULL DEFAULT ''");
        }
        if (migration_table_exists($db, 'm_promos')) {
            migration_add_column($db, 'm_promos', 'assigned_email', 'VARCHAR(190) NULL');
            migration_add_column($db, 'm_promos', 'single_use', 'TINYINT(1) NOT NULL DEFAULT 0');
            migration_add_column($db, 'm_promos', 'source', "VARCHAR(24) NOT NULL DEFAULT ''");
            migration_add_index($db, 'm_promos', 'k_promo_assigned', 'KEY `k_promo_assigned` (`assigned_email`)');
        }

        /* (a) to (c): the old welcome emails 2 and 3 give way to the new series */
        if (migration_table_exists($db, 'm_email_queue') && migration_table_exists($db, 'm_lifecycle_enrollments')) {
            migration_exec($db, "INSERT IGNORE INTO m_lifecycle_enrollments
                    (email,program_key,program_version,anchor_ref,branch,current_step,status,enrolled_at,next_action_at)
                SELECT to_email,'brand_welcome','v1','','generic','welcome','active',MIN(created_at),GREATEST(NOW(),MIN(created_at)+INTERVAL 2 DAY)
                FROM m_email_queue
                WHERE flow IN ('welcome2','welcome3') AND status='queued'
                GROUP BY to_email");
            migration_exec($db, "UPDATE m_email_queue SET status='superseded', error='replaced by the new welcome series'
                WHERE flow IN ('welcome2','welcome3') AND status='queued'");
            migration_exec($db, "UPDATE m_lifecycle_enrollments SET status='completed', exit_reason='replaced'
                WHERE program_key='brand_welcome' AND anchor_ref<>'' AND status='active'");
        }

        /* (d) birthdays saved in the account (guest_registration.dob, a date or date text) fill the contact record */
        if (!migration_table_exists($db, 'm_crm_contacts') || !migration_table_exists($db, 'guest_registration')) return;
        if (!migration_column_exists($db, 'guest_registration', 'dob') || !migration_column_exists($db, 'guest_registration', 'email')) return;
        $saved = $db->query("SELECT LOWER(TRIM(email)) email, CAST(dob AS CHAR) dob FROM guest_registration
            WHERE dob IS NOT NULL AND email LIKE '%@%'");
        if (!$saved) throw new RuntimeException('saved birthdays could not be read (MySQL errno '.$db->errno.')');
        $update = $db->prepare('UPDATE m_crm_contacts SET birth_month=?, birth_day=? WHERE email=? AND birth_month IS NULL');
        if (!$update) throw new RuntimeException('the birthday backfill could not be prepared (MySQL errno '.$db->errno.')');
        while ($row = $saved->fetch_assoc()) {
            if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})/', trim((string)$row['dob']), $m)) continue;
            $year = (int)$m[1];
            $month = (int)$m[2];
            $day = (int)$m[3];
            if ($year < 1900 || !checkdate($month, $day, $year)) continue;
            $email = (string)$row['email'];
            if ($email === '') continue;
            $update->bind_param('iis', $month, $day, $email);
            if (!$update->execute()) throw new RuntimeException('a birthday could not be backfilled (MySQL errno '.$db->errno.')');
        }
    },
];
