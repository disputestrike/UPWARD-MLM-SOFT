<?php
declare(strict_types=1);

/*
 * Attribution that survives the in-app browser, and a Purchase signal for every paid order (ads funnel, group 3).
 *
 *  1. The ad click id of a visit's first touch is kept where its UTM tags are kept: on the order, the lead and the
 *     payment intent. One nullable column each: fbclid (Meta), gclid, gbraid and wbraid (Google), ttclid (TikTok),
 *     msclkid (Microsoft). They are written from the first-touch block in m/inc/lib.php, the same as the UTM columns.
 *  2. The payment intent records, at checkout, the shopper's choice on the cookie notice (ad_consent: accepted or
 *     declined) and, only when they accepted, Meta's browser cookies (_fbp, _fbc), their network address and browser.
 *     When PayPal or Paystack confirms the payment later, with no browser in front of it, the server Purchase is sent
 *     with these, and only when the choice was 'accepted' (ad_purchase_signal in m/inc/track_php.php).
 *  3. The order records that its one server Purchase went (ad_purchase_at, and ad_purchase_status: what Meta was told,
 *     or why nothing was sent), so the thank-you page and the payment confirmation never both send it.
 *
 * Every column is added only when it is missing; a table that is not there is skipped. Safe to run again.
 */

return [
    'version' => '20261205_068',
    'description' => 'ad click ids on orders, leads and payment intents; consent and match data on the intent; one server Purchase per order',
    'up' => static function (mysqli $db): void {
        $clickIds = ['fbclid', 'gclid', 'gbraid', 'wbraid', 'ttclid', 'msclkid'];
        foreach (['m_orders', 'm_leads', 'm_payment_intents'] as $table) {
            if (!migration_table_exists($db, $table)) continue;
            foreach ($clickIds as $column) migration_add_column($db, $table, $column, 'VARCHAR(255) NULL DEFAULT NULL');
        }
        if (migration_table_exists($db, 'm_payment_intents')) {
            migration_add_column($db, 'm_payment_intents', 'ad_consent', 'VARCHAR(16) NULL DEFAULT NULL');
            migration_add_column($db, 'm_payment_intents', 'ad_fbp', 'VARCHAR(255) NULL DEFAULT NULL');
            migration_add_column($db, 'm_payment_intents', 'ad_fbc', 'VARCHAR(512) NULL DEFAULT NULL');
            migration_add_column($db, 'm_payment_intents', 'ad_client_ip', 'VARCHAR(45) NULL DEFAULT NULL');
            migration_add_column($db, 'm_payment_intents', 'ad_user_agent', 'VARCHAR(512) NULL DEFAULT NULL');
        }
        if (migration_table_exists($db, 'm_orders')) {
            migration_add_column($db, 'm_orders', 'ad_purchase_at', 'DATETIME NULL DEFAULT NULL');
            migration_add_column($db, 'm_orders', 'ad_purchase_status', 'VARCHAR(40) NULL DEFAULT NULL');
        }
    },
];
