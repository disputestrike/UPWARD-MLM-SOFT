<?php
declare(strict_types=1);

/*
 * Sessions in the database (m_sessions), so a deploy or a second container does not sign everyone
 * out and empty every bag. Installed by lib.php before session_start(). When the table is not there
 * yet (before the migration) or the database is unreachable, PHP's own file sessions are used as before.
 */

final class UpwardDbSessionHandler implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface
{
    private mysqli $db;

    public function __construct(mysqli $db) { $this->db = $db; }

    private static function okId(string $id): bool { return (bool)preg_match('/^[A-Za-z0-9,-]{22,128}$/', $id); }

    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { return true; }

    public function read(string $id): string|false
    {
        if (!self::okId($id)) return '';
        $st = $this->db->prepare('SELECT data FROM m_sessions WHERE id=? LIMIT 1');
        if (!$st) return '';
        $st->bind_param('s', $id);
        if (!$st->execute()) return '';
        $row = $st->get_result()->fetch_assoc();
        return $row ? (string)$row['data'] : '';
    }

    public function write(string $id, string $data): bool
    {
        if (!self::okId($id)) return false;
        $st = $this->db->prepare('INSERT INTO m_sessions (id,data,updated_at) VALUES (?,?,NOW()) ON DUPLICATE KEY UPDATE data=VALUES(data),updated_at=NOW()');
        if (!$st) return false;
        $st->bind_param('ss', $id, $data);
        return $st->execute();
    }

    public function destroy(string $id): bool
    {
        if (!self::okId($id)) return true;
        $st = $this->db->prepare('DELETE FROM m_sessions WHERE id=?');
        if ($st) { $st->bind_param('s', $id); $st->execute(); }
        return true;
    }

    public function gc(int $max_lifetime): int|false
    {
        $max = max(3600, $max_lifetime);
        $st = $this->db->prepare('DELETE FROM m_sessions WHERE updated_at < NOW() - INTERVAL ? SECOND');
        if (!$st) return false;
        $st->bind_param('i', $max);
        return $st->execute() ? $st->affected_rows : false;
    }

    public function validateId(string $id): bool
    {
        if (!self::okId($id)) return false;
        $st = $this->db->prepare('SELECT 1 FROM m_sessions WHERE id=? LIMIT 1');
        if (!$st) return false;
        $st->bind_param('s', $id);
        return $st->execute() && (bool)$st->get_result()->fetch_row();
    }

    public function updateTimestamp(string $id, string $data): bool
    {
        if (!self::okId($id)) return false;
        $st = $this->db->prepare('UPDATE m_sessions SET updated_at=NOW() WHERE id=?');
        if (!$st) return false;
        $st->bind_param('s', $id);
        return $st->execute();
    }
}

/* Use the database for sessions when the table exists. Never throws. */
function sessions_db_install(): void
{
    if (PHP_SAPI === 'cli' || session_status() === PHP_SESSION_ACTIVE) return;
    if ((getenv('SESSIONS_IN_DB') ?: '1') === '0') return;
    try {
        $db = function_exists('db') ? db() : null;
        if (!$db) return;
        $q = @$db->query("SHOW TABLES LIKE 'm_sessions'");
        if (!$q || $q->num_rows === 0) return;
        @ini_set('session.gc_maxlifetime', '1209600');   /* 14 days of inactivity */
        session_set_save_handler(new UpwardDbSessionHandler($db), true);
    } catch (Throwable $e) {
        /* file sessions remain in use */
    }
}
