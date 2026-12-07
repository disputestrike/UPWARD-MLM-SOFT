<?php
declare(strict_types=1);

/*
 * Email foundations (owner, 2026-12-05: the full lifecycle program a top supplement brand runs).
 *
 * The email queue learns what a modern program needs at send time:
 *   - priority: lower sends first (an order email never waits behind a campaign);
 *   - country_code: the recipient's country, for quiet hours in their own time zone and prices in their currency;
 *   - expires_at: a message held back by the frequency cap or quiet hours past this moment is dropped, never sent late;
 *   - check_ref: the truths to confirm just before sending ("nobuy", "promo:CODE", "stock:12", ...), so an email never
 *     offers a code that ended or a bottle that sold out;
 *   - reply_to: a reply reaches the right person (the contact form sets the sender, so support can answer directly);
 *   - click_token: the random tag a tracked link carries, so a click can mark the contact as engaged without any
 *     personal data in the address.
 * The contact record learns the country and currency of the person (from their latest paid order) and when they last
 * opened or clicked an email.
 *
 * Every step checks first, so a second run changes nothing. The backfill fills only contacts whose country is still
 * blank, from their latest paid order. It matches addresses with bound values in PHP, so the two tables' collations
 * never meet.
 */

return [
    'version' => '20261206_090',
    'description' => 'emails: queue priority, country, expiry, send checks, reply-to, click token; contact country and engagement',
    'up' => static function (mysqli $db): void {
        if (migration_table_exists($db, 'm_email_queue')) {
            migration_add_column($db, 'm_email_queue', 'priority', 'TINYINT UNSIGNED NOT NULL DEFAULT 5');
            migration_add_column($db, 'm_email_queue', 'country_code', "CHAR(2) NOT NULL DEFAULT ''");
            migration_add_column($db, 'm_email_queue', 'expires_at', 'DATETIME NULL');
            migration_add_column($db, 'm_email_queue', 'check_ref', "VARCHAR(190) NOT NULL DEFAULT ''");
            migration_add_column($db, 'm_email_queue', 'reply_to', "VARCHAR(190) NOT NULL DEFAULT ''");
            migration_add_column($db, 'm_email_queue', 'click_token', 'CHAR(12) NULL');
            migration_add_index($db, 'm_email_queue', 'k_email_click', 'KEY `k_email_click` (`click_token`)');
            migration_add_index($db, 'm_email_queue', 'k_email_cap', 'KEY `k_email_cap` (`to_email`, `message_kind`, `sent_at`)');
            migration_add_index($db, 'm_email_queue', 'k_email_pick', 'KEY `k_email_pick` (`status`, `scheduled_at`, `priority`)');
        }
        if (!migration_table_exists($db, 'm_crm_contacts')) return;
        migration_add_column($db, 'm_crm_contacts', 'country_code', "CHAR(2) NOT NULL DEFAULT ''");
        migration_add_column($db, 'm_crm_contacts', 'currency', "CHAR(3) NOT NULL DEFAULT ''");
        migration_add_column($db, 'm_crm_contacts', 'last_engaged_at', 'DATETIME NULL');

        /* backfill: each contact with no country yet takes the country and currency of their latest paid order */
        if (!migration_table_exists($db, 'm_orders')) return;
        foreach (['email', 'country_code', 'currency', 'payment_status', 'amount_captured'] as $column) {
            if (!migration_column_exists($db, 'm_orders', $column)) return;
        }
        $when = migration_column_exists($db, 'm_orders', 'paid_at') ? 'COALESCE(o.paid_at,o.created_at)' : 'o.created_at';
        $latest = $db->query("SELECT LOWER(TRIM(o.email)) email,
                SUBSTRING_INDEX(GROUP_CONCAT(o.country_code ORDER BY {$when} DESC, o.id DESC), ',', 1) country_code,
                SUBSTRING_INDEX(GROUP_CONCAT(o.currency ORDER BY {$when} DESC, o.id DESC), ',', 1) currency
            FROM m_orders o
            WHERE o.payment_status='captured' AND o.amount_captured>0 AND o.email LIKE '%@%'
            GROUP BY LOWER(TRIM(o.email))");
        if (!$latest) throw new RuntimeException('paid orders could not be read for the contact backfill (MySQL errno '.$db->errno.')');
        $update = $db->prepare("UPDATE m_crm_contacts SET country_code=?,currency=? WHERE email=? AND country_code=''");
        if (!$update) throw new RuntimeException('the contact backfill could not be prepared (MySQL errno '.$db->errno.')');
        while ($row = $latest->fetch_assoc()) {
            $code = strtoupper(substr(trim((string)$row['country_code']), 0, 2));
            $currency = strtoupper(substr(trim((string)$row['currency']), 0, 3));
            $email = (string)$row['email'];
            if (!preg_match('/^[A-Z]{2}$/', $code) || $email === '') continue;
            if (!preg_match('/^[A-Z]{3}$/', $currency)) $currency = '';
            $update->bind_param('sss', $code, $currency, $email);
            if (!$update->execute()) throw new RuntimeException('a contact could not be backfilled (MySQL errno '.$db->errno.')');
        }
    },
];
