<?php
declare(strict_types=1);

/*
 * Free challenges: the switch follows enrolment (go-live audit 2026-11-12, #110).
 *
 * The "Free challenges" switch was saved ON by the launch setup (migration 20261011_030) while joining a challenge
 * needed two server variables nobody could set from the admin, so the switch read "on" and the site said "Enrollment
 * opens soon". From now on the one switch opens and closes joining (m/inc/ops.php), it starts OFF on a new site
 * (database/seed/ops.php), and it can be turned on once the challenge privacy notice version is filled in
 * (Admin > Switches > Values).
 *
 * This puts an existing site in the same place: where the switch still holds its untouched starting value "1" and
 * joining cannot work (no privacy notice version saved here or on the server), it is set to "0", with a line in the
 * change log. A switch a person has changed, or a site where joining already works, is left alone. Safe to run twice.
 */

return [
    'version' => '20261201_056',
    'description' => 'free challenges switch starts off until people can join',
    'up' => static function (mysqli $db): void {
        if (!migration_table_exists($db, 'm_settings') || !migration_table_exists($db, 'm_settings_audit')) return;
        $read = static function (string $key) use ($db): ?array {
            $stmt = $db->prepare('SELECT value_json,updated_by FROM m_settings WHERE setting_key=? LIMIT 1');
            if (!$stmt) throw new RuntimeException('settings could not be read');
            $stmt->bind_param('s', $key);
            $stmt->execute();
            return $stmt->get_result()->fetch_assoc() ?: null;
        };
        $switch = $read('ops.challenges_enabled');
        if (!$switch || json_decode((string)$switch['value_json'], true) !== '1') return;
        if ((string)$switch['updated_by'] !== 'owner-chat-2026-10-11') return;   /* a person set it: leave it */
        $notice = $read('ops.challenge_privacy_ref');
        $noticeSaved = $notice ? trim((string)json_decode((string)$notice['value_json'], true)) : '';
        $noticeServer = trim((string)(getenv('CHALLENGE_PRIVACY_REF') ?: ''));
        if ($noticeSaved !== '' || $noticeServer !== '') return;                 /* joining can work: leave it */

        $by = 'go-live-audit-2026-11-12';
        $off = json_encode('0');
        $update = $db->prepare("UPDATE m_settings SET value_json=?,updated_by=? WHERE setting_key='ops.challenges_enabled'");
        $audit = $db->prepare("INSERT INTO m_settings_audit (setting_key,old_value_json,new_value_json,changed_by,reason) VALUES ('ops.challenges_enabled',?,?,?,?)");
        if (!$update || !$audit) throw new RuntimeException('the free challenges switch could not be prepared');
        $update->bind_param('ss', $off, $by);
        if (!$update->execute()) throw new RuntimeException('the free challenges switch could not be saved');
        $old = (string)$switch['value_json'];
        $reason = 'Off until people can join: fill in the challenge privacy notice version in Admin > Switches, then turn Free challenges on.';
        $audit->bind_param('ssss', $old, $off, $by, $reason);
        if (!$audit->execute()) throw new RuntimeException('the free challenges switch change could not be recorded');
    },
];
