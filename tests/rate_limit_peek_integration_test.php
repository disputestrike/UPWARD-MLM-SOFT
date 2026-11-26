<?php
declare(strict_types=1);

/* The owner-alert throttle reads before it writes (audit 2026-10-18, gap 12): during an error storm, a write on one
   m_rate row per failing request made every request queue. */
putenv('APP_ENV=test');
require_once __DIR__.'/../m/inc/lib.php';
mysqli_report(MYSQLI_REPORT_OFF);
$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function rl(string $name, bool $ok): void { global $failures; echo ($ok ? 'PASS' : 'FAIL').' - '.$name."\n"; if (!$ok) $failures++; }
$key = 'test-peek:'.bin2hex(random_bytes(4));
rl('a key never used is not blocked', rate_limit_blocked($key, 1) === false);
rl('its first hit is allowed', rate_limit($key, 1, 3600) === true);
rl('then it reads as blocked without writing', rate_limit_blocked($key, 1) === true);
$hits = (int)$db->query("SELECT hits FROM m_rate WHERE rkey='".$db->real_escape_string($key)."'")->fetch_row()[0];
rl('reading it did not add a hit', $hits === 1);
$db->query("UPDATE m_rate SET reset_at=NOW()-INTERVAL 1 SECOND WHERE rkey='".$db->real_escape_string($key)."'");
rl('an expired window is not blocked', rate_limit_blocked($key, 1) === false);
rl('the owner alert checks the read first', strpos((string)file_get_contents(__DIR__.'/../m/inc/lib.php'), 'if (rate_limit_blocked($alertKey, 1)) return false;') !== false);
$db->query("DELETE FROM m_rate WHERE rkey='".$db->real_escape_string($key)."'");
echo $failures === 0 ? "\nRATE LIMIT PEEK PASS\n" : "\n{$failures} RATE LIMIT PEEK FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
