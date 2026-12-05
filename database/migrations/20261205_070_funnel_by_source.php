<?php
declare(strict_types=1);

/*
 * Visits, steps, orders and sign-ups by ad source (ads funnel, group 5: Admin > Growth numbers, "By ad source").
 *
 *  1. m_events gains visit_id and the first touch's utm_source, utm_campaign and utm_content. Each event the browser
 *     sends (only for a visitor who accepted cookies; m/track.php stops before this without consent) records the visit
 *     it belongs to (a random id kept in the session, renewed after 30 minutes without an event) and where that visitor
 *     first came from, so page views count as sessions and the product views, adds to bag and checkouts can be grouped
 *     by source, campaign and ad. Events recorded before this have no visit and are not counted in that table. The
 *     (name, created_at) index the report reads by is added where an older table lacks it.
 *  2. m_leads gains utm_content (it already has utm_source and utm_campaign), written for a new address as the other
 *     UTM columns are, and an index on created_at for the report's date range.
 *
 * Every column and index is added only when missing; a missing table is skipped. Safe to run again.
 */

return [
    'version' => '20261205_070',
    'description' => 'visit id and first-touch UTM tags on events, utm_content on leads: the funnel by ad source',
    'up' => static function (mysqli $db): void {
        if (migration_table_exists($db, 'm_events')) {
            migration_add_column($db, 'm_events', 'visit_id', 'VARCHAR(32) NULL DEFAULT NULL');
            migration_add_column($db, 'm_events', 'utm_source', 'VARCHAR(120) NULL DEFAULT NULL');
            migration_add_column($db, 'm_events', 'utm_campaign', 'VARCHAR(120) NULL DEFAULT NULL');
            migration_add_column($db, 'm_events', 'utm_content', 'VARCHAR(120) NULL DEFAULT NULL');
            /* the report reads one date range of four event names: the (name, created_at) index migration 005 creates, made
               sure of for a table that was there before it */
            migration_add_index($db, 'm_events', 'k_event_name', 'KEY k_event_name (name, created_at)');
        }
        if (migration_table_exists($db, 'm_leads')) {
            migration_add_column($db, 'm_leads', 'utm_content', "VARCHAR(120) NOT NULL DEFAULT ''");
            if (migration_column_exists($db, 'm_leads', 'created_at')) migration_add_index($db, 'm_leads', 'k_lead_created', 'KEY k_lead_created (created_at)');
        }
    },
];
