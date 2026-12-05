<?php
declare(strict_types=1);

/*
 * Admin teams (owner, December 2026: "shipping, inventory, different units and different departments, payroll or
 * commission, just different groups ... country specific").
 *
 * A team is a named group the owner creates in Admin > Admin users, for example "Shipping - Nigeria" or "Commission
 * team": a base role, the pages of that role the team may open (never more than the role allows) and the countries it
 * covers. A person put on a team takes the team's role, pages and countries; editing the team changes its members'
 * access. The admin role is never a team role, so money switches and Admin users stay with the admin role.
 *
 *   m_admin_teams              one row per team; status 'active' or 'archived' (an archived team keeps its history)
 *   m_admin_operators.team_id  the team a person is on, or NULL for access set person by person
 *
 * Creates the table and the column only when they are missing. Safe to run again.
 */

return [
    'version' => '20261205_075',
    'description' => 'admin teams: named groups with a role, pages and countries; a person can be on one team',
    'up' => static function (mysqli $db): void {
        if (!migration_table_exists($db, 'm_admin_teams')) {
            $sql = 'CREATE TABLE m_admin_teams (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(120) NOT NULL,
                role VARCHAR(20) NOT NULL,
                warehouse_scope VARCHAR(80) NOT NULL DEFAULT \'\',
                page_permissions TEXT NULL,
                country_scope VARCHAR(255) NOT NULL DEFAULT \'\',
                status VARCHAR(16) NOT NULL DEFAULT \'active\',
                created_by VARCHAR(110) NOT NULL DEFAULT \'\',
                updated_by VARCHAR(110) NOT NULL DEFAULT \'\',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                KEY idx_admin_teams_status (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
            if (!$db->query($sql)) throw new RuntimeException('m_admin_teams could not be created: '.$db->error);
        }
        if (migration_table_exists($db, 'm_admin_operators')) {
            migration_add_column($db, 'm_admin_operators', 'team_id', 'BIGINT UNSIGNED NULL');
            migration_add_index($db, 'm_admin_operators', 'idx_admin_operators_team', 'KEY idx_admin_operators_team (team_id)');
        }
    },
];
