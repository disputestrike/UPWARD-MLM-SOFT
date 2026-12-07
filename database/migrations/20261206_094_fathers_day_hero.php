<?php
declare(strict_types=1);

/*
 * The Father's Day campaign draft (migration 093) was seeded with people-quality.jpg, a woman reading a bottle, under
 * the heading "For Dad". It gets people-challenge.jpg, a group walking that includes two men. Only the untouched seeded
 * draft changes: a campaign the owner has edited, scheduled or sent keeps its picture. Migration 093 itself is left as
 * it was, since an applied migration's file must never change (bin/migrate.php checks each one's checksum).
 */

return [
    'version' => '20261206_094',
    'description' => "emails: Father's Day draft hero picture",
    'up' => static function (mysqli $db): void {
        if (!migration_table_exists($db, 'm_email_campaigns')) return;
        migration_exec($db, "UPDATE m_email_campaigns SET hero_image='people-challenge.jpg'
            WHERE slug='fathers_day' AND status='draft' AND hero_image='people-quality.jpg' AND updated_by='migration 093'");
    },
];
