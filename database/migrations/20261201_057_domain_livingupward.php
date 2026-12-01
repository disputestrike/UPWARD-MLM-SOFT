<?php
declare(strict_types=1);

/*
 * The site's address is www.livingupward.com (owner, December 2026); upwardint.com no longer exists. The support
 * address shown on every page, used as the reply address on every email and as the fallback for owner alerts, moves to
 * support@livingupward.com. It is changed only where the setting still holds the earlier seeded address, so an address
 * an operator has typed in Admin > Content > Site settings is left alone. Pages and emails read the setting, so they
 * follow it.
 */

return [
    'version' => '20261201_057',
    'description' => 'support address on the new domain: support@livingupward.com',
    'up' => static function (mysqli $db): void {
        if (!migration_table_exists($db, 'm_settings')) return;
        $col = migration_column_exists($db, 'm_settings', 'value_json') ? 'value_json' : (migration_column_exists($db, 'm_settings', 'setting_value') ? 'setting_value' : '');
        $key = migration_column_exists($db, 'm_settings', 'setting_key') ? 'setting_key' : (migration_column_exists($db, 'm_settings', 'skey') ? 'skey' : '');
        if ($col === '' || $key === '') throw new RuntimeException('m_settings has an unexpected shape');
        $old = 'support@upwardint.com'; $new = 'support@livingupward.com';
        migration_exec($db, "UPDATE m_settings SET {$col}='".$db->real_escape_string((string)json_encode($new))."' WHERE {$key}='content.company.support_email' AND ({$col}='".$db->real_escape_string((string)json_encode($old))."' OR {$col}='".$db->real_escape_string($old)."')");
    },
];
