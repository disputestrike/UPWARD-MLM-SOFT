<?php
declare(strict_types=1);

/*
 * Reviews ready for the first real review (gap plan, December 2026).
 *
 *   m_reviews.order_ref       the order a review was written through (the review-request link, or a signed-in buyer's own
 *                             order); NULL for anyone else
 *   m_reviews.source          'site' (the form) or 'email' (a link in the review request)
 *   m_reviews.is_partner      0 a customer, 1 an Upward Brand Partner, 2 Upward staff or their family: 1 and 2 are shown
 *                             and marked, never counted in the average
 *   m_reviews.incentivized    the reviewer got the product free: shown and marked
 *   m_reviews.text_hidden     approved as a rating only (the words named a medical condition or medicine)
 *   m_reviews.reject_reason   one of REVIEW_REJECT_REASONS (m/inc/reviews.php); never the rating
 *   m_reviews.moderated_by/at who last approved, rejected or reset it, and when
 *   m_reviews.reply_body/by/at a public reply from Upward
 *   uq_m_reviews_order_product one review per order and product (rows without an order are not limited by it)
 *   k_m_reviews_rating        the customer star summary per product
 *   m_orders.delivered_at     when the order was first marked delivered, so a review request follows the delivery and
 *                             not the shipping date. Filled for earlier deliveries from the warehouse log and the order
 *                             status history, only where it is empty.
 *
 * Adds only what is missing. Safe to run again.
 */

return [
    'version' => '20261205_077',
    'description' => 'reviews ready: order link, source, Brand Partner and free-product marks, rating-only, moderation trail, replies; orders delivered_at',
    'up' => static function (mysqli $db): void {
        if (migration_table_exists($db, 'm_reviews')) {
            migration_add_column($db, 'm_reviews', 'order_ref', 'VARCHAR(24) NULL DEFAULT NULL');
            migration_add_column($db, 'm_reviews', 'source', "VARCHAR(16) NOT NULL DEFAULT 'site'");
            migration_add_column($db, 'm_reviews', 'is_partner', 'TINYINT(1) NOT NULL DEFAULT 0');
            migration_add_column($db, 'm_reviews', 'incentivized', 'TINYINT(1) NOT NULL DEFAULT 0');
            migration_add_column($db, 'm_reviews', 'text_hidden', 'TINYINT(1) NOT NULL DEFAULT 0');
            migration_add_column($db, 'm_reviews', 'reject_reason', "VARCHAR(20) NOT NULL DEFAULT ''");
            migration_add_column($db, 'm_reviews', 'moderated_by', "VARCHAR(110) NOT NULL DEFAULT ''");
            migration_add_column($db, 'm_reviews', 'moderated_at', 'DATETIME NULL');
            migration_add_column($db, 'm_reviews', 'reply_body', 'TEXT NULL');
            migration_add_column($db, 'm_reviews', 'reply_by', "VARCHAR(110) NOT NULL DEFAULT ''");
            migration_add_column($db, 'm_reviews', 'reply_at', 'DATETIME NULL');
            migration_add_index($db, 'm_reviews', 'uq_m_reviews_order_product', 'UNIQUE KEY uq_m_reviews_order_product (order_ref,product_id)');
            migration_add_index($db, 'm_reviews', 'k_m_reviews_rating', 'KEY k_m_reviews_rating (product_id,status,is_partner,rating)');
        }
        if (!migration_table_exists($db, 'm_orders')) return;
        migration_add_column($db, 'm_orders', 'delivered_at', 'DATETIME NULL');
        migration_add_index($db, 'm_orders', 'k_orders_delivered', 'KEY k_orders_delivered (delivered_at)');

        /* earlier deliveries: the first time the warehouse log or the status history says delivered */
        $sources = [];
        if (migration_table_exists($db, 'm_fulfillment_actions')) $sources[] = "SELECT order_ref, created_at AT_TIME FROM m_fulfillment_actions WHERE to_stage='delivered'";
        if (migration_table_exists($db, 'm_order_state_events')) $sources[] = "SELECT order_ref, created_at AT_TIME FROM m_order_state_events WHERE to_status='delivered'";
        if (!$sources) return;
        migration_exec($db, 'UPDATE m_orders o JOIN (SELECT order_ref, MIN(AT_TIME) first_at FROM ('.implode(' UNION ALL ', $sources).') d GROUP BY order_ref) x
            ON x.order_ref=o.ref SET o.delivered_at=x.first_at WHERE o.delivered_at IS NULL');
    },
];
