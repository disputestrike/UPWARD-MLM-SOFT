<?php
declare(strict_types=1);

/*
 * The company is named Upward Biotechnology International everywhere, the name already printed on every bottle label
 * ("Manufactured for Upward Biotechnology International, 391 E Las Colinas Blvd, Irving, TX"). Owner, 2026-11-27.
 * The stored company name is changed only where it still holds the earlier seeded value, so a name an operator has
 * since typed in Admin > Content > Site settings is left alone. Policy pages print the name through the {{legal_name}}
 * placeholder, so they follow the setting.
 */

return [
    'version' => '20261127_053',
    'description' => 'company name: Upward Biotechnology International',
    'up' => static function (mysqli $db): void {
        if (!migration_table_exists($db, 'm_settings')) return;
        $old = json_encode('Upward International LLC'); $new = json_encode('Upward Biotechnology International');
        $col = migration_column_exists($db, 'm_settings', 'value_json') ? 'value_json' : (migration_column_exists($db, 'm_settings', 'setting_value') ? 'setting_value' : '');
        $key = migration_column_exists($db, 'm_settings', 'setting_key') ? 'setting_key' : (migration_column_exists($db, 'm_settings', 'skey') ? 'skey' : '');
        if ($col === '' || $key === '') throw new RuntimeException('m_settings has an unexpected shape');
        migration_exec($db, "UPDATE m_settings SET {$col}='".$db->real_escape_string($new)."' WHERE {$key}='content.company.legal_name' AND ({$col}='".$db->real_escape_string($old)."' OR {$col}='Upward International LLC')");
    },
];
