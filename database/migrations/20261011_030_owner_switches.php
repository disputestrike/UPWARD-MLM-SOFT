<?php
declare(strict_types=1);

/*
 * Owner switches and approvals move into the back end.
 *
 * Until now every on/off switch and approval reference was a server variable. They are now settings
 * ("ops.<name>") that the owner changes in Admin > Switches, each change audited; a server variable that is
 * set still wins. This saves the starting values from database/seed/ops.php, only where nothing is saved:
 * shop, checkout, promo codes, email, challenges on; money out (commissions, payouts), Smartship, the chat
 * assistant and the referral program off until the owner turns them on. The approvals are saved as
 * OWNER-APPROVED-2026-10-11 (the owner approved them in chat that day); the page lets the owner replace them.
 * Keys and secrets (payment, email, database) are not part of this and stay on the server.
 */

return [
    'version' => '20261011_030',
    'description' => 'owner switches and approval references saved in the back end',
    'up' => static function (mysqli $db): void {
        if (!migration_table_exists($db, 'm_settings') || !migration_table_exists($db, 'm_settings_audit')) return;
        $seedFile = __DIR__.'/../seed/ops.php';
        if (!is_file($seedFile)) throw new RuntimeException('database/seed/ops.php is missing');
        $seed = require $seedFile;
        $rows = [];
        foreach ($seed['switches'] as $name => $value) $rows[$name] = (string)$value;
        foreach ($seed['approvals'] as $name) $rows[$name] = (string)$seed['approval'];
        foreach ($seed['values'] as $name => $value) $rows[$name] = (string)$value;

        $has = $db->prepare('SELECT 1 FROM m_settings WHERE setting_key=? LIMIT 1');
        $put = $db->prepare("INSERT INTO m_settings (setting_key,value_json,updated_by) VALUES (?,?,'owner-chat-2026-10-11')");
        $audit = $db->prepare("INSERT INTO m_settings_audit (setting_key,old_value_json,new_value_json,changed_by,reason) VALUES (?,NULL,?,'owner-chat-2026-10-11','Starting value for launch. The owner approved the launch in chat on 2026-10-11 and can change it in Admin > Switches.')");
        if (!$has || !$put || !$audit) throw new RuntimeException('owner switches could not be prepared');
        foreach ($rows as $name => $value) {
            $key = 'ops.'.strtolower($name);
            $has->bind_param('s', $key);
            $has->execute();
            if ($has->get_result()->fetch_row()) continue;
            $json = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            $put->bind_param('ss', $key, $json);
            if (!$put->execute()) throw new RuntimeException('owner switch failed: '.$name);
            $audit->bind_param('ss', $key, $json);
            $audit->execute();
        }
    },
];
