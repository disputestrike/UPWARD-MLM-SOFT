<?php
/*
 * Admin-editable settings (m_settings), every change audited in m_settings_audit.
 *
 *   setting('online_order_discount_percent', 5)   read, with a default
 *   setting_save($db, $key, $value, $operator, $reason)   write + audit
 *
 * Values are stored as JSON, so numbers, strings, booleans and arrays round-trip.
 * Reads are cached per request; setting_save() refreshes the cache.
 */

function settings_all(bool $refresh = false): array
{
    if ($refresh || !isset($GLOBALS['upward_settings_cache'])) {
        $GLOBALS['upward_settings_cache'] = [];
        $db = function_exists('db') ? db() : null;
        if ($db) {
            $q = @mysqli_query($db, 'SELECT setting_key,value_json FROM m_settings');
            if ($q) {
                while ($row = mysqli_fetch_assoc($q)) {
                    $value = json_decode((string)$row['value_json'], true);
                    if (json_last_error() === JSON_ERROR_NONE) $GLOBALS['upward_settings_cache'][(string)$row['setting_key']] = $value;
                }
            }
        }
    }
    return $GLOBALS['upward_settings_cache'];
}

function setting(string $key, $default = null)
{
    $all = settings_all();
    return array_key_exists($key, $all) ? $all[$key] : $default;
}

function setting_float(string $key, float $default = 0.0, float $min = -INF, float $max = INF): float
{
    $value = setting($key, $default);
    if (!is_numeric($value)) return $default;
    return max($min, min($max, (float)$value));
}

function setting_save(mysqli $db, string $key, $value, string $operator, string $reason = ''): void
{
    if (!preg_match('/^[a-z0-9_.]{2,80}$/', $key)) throw new InvalidArgumentException('Invalid setting key.');
    if (trim($operator) === '') throw new InvalidArgumentException('An operator is required to change a setting.');
    $json = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if ($json === false) throw new InvalidArgumentException('Setting value cannot be stored.');
    $old = null;
    $stmt = $db->prepare('SELECT value_json FROM m_settings WHERE setting_key=? LIMIT 1');
    if (!$stmt) throw new RuntimeException('settings_lookup_failed');
    $stmt->bind_param('s', $key);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($row) $old = (string)$row['value_json'];
    if ($old === $json) return;
    $reason = substr(trim($reason), 0, 255);
    $upsert = $db->prepare('INSERT INTO m_settings (setting_key,value_json,updated_by) VALUES (?,?,?)
        ON DUPLICATE KEY UPDATE value_json=VALUES(value_json),updated_by=VALUES(updated_by)');
    $audit = $db->prepare('INSERT INTO m_settings_audit (setting_key,old_value_json,new_value_json,changed_by,reason) VALUES (?,?,?,?,?)');
    if (!$upsert || !$audit) throw new RuntimeException('settings_write_prepare_failed');
    $upsert->bind_param('sss', $key, $json, $operator);
    $audit->bind_param('sssss', $key, $old, $json, $operator, $reason);
    if (!$upsert->execute() || !$audit->execute()) throw new RuntimeException('settings_write_failed');
    settings_all(true);
}

function settings_audit_recent(int $limit = 50, string $keyPrefix = ''): array
{
    $db = function_exists('db') ? db() : null;
    if (!$db) return [];
    $limit = max(1, min(500, $limit));
    $rows = [];
    if ($keyPrefix !== '') {
        $like = $keyPrefix.'%';
        $stmt = $db->prepare("SELECT * FROM m_settings_audit WHERE setting_key LIKE ? ORDER BY id DESC LIMIT {$limit}");
        if (!$stmt) return [];
        $stmt->bind_param('s', $like);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $result = @mysqli_query($db, "SELECT * FROM m_settings_audit ORDER BY id DESC LIMIT {$limit}");
    }
    if ($result) while ($row = mysqli_fetch_assoc($result)) $rows[] = $row;
    return $rows;
}
