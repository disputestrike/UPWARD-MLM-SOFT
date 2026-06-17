<?php
/* ONE-TIME database loader for a fresh deploy (e.g. Railway).
 *
 * Runs ON the server, using the app's OWN env-injected DB connection — so it needs NO
 * external credentials. It fetches the SQL dump from the GitHub repo and loads it into
 * whatever database the app is connected to, so the store/admin have data.
 *
 * Usage:  /m/setup-db.php?key=YOUR_KEY      (key = env IMPORT_KEY, default below)
 * SECURITY: guarded by a secret key. DELETE this file (or unset IMPORT_KEY) once done.
 */
require __DIR__.'/inc/lib.php';
header('Content-Type: text/plain; charset=utf-8');
@set_time_limit(0); @ini_set('memory_limit', '1024M'); @ini_set('display_errors', 0);

$expected = getenv('IMPORT_KEY') ?: 'upward-load-2026';
if (!hash_equals($expected, (string)($_GET['key'] ?? ''))) { http_response_code(403); echo "forbidden\n"; exit; }

$l = db();
if (!$l) { echo "ERROR: could not connect to the database.\n"; exit; }
$cfg = db_config();
echo "Connected to DB '".$cfg['name']."' @ ".$cfg['host'].":".$cfg['port']."\n"; @flush();

/* already populated? (allow ?force=1 to re-import) */
$have = 0; if ($q = @mysqli_query($l, "SELECT COUNT(*) FROM eshop_products")) { $have = (int)(mysqli_fetch_row($q)[0] ?? 0); }
if ($have > 0 && empty($_GET['force'])) { echo "Already populated: eshop_products has $have rows. Add &force=1 to re-import.\n"; exit; }

$local = __DIR__.'/../databse/upwardint24_upward__mysqldump.sql';   // bundled in the image
$src   = getenv('IMPORT_SQL_URL') ?: '';
if (is_file($local)) { echo "Reading bundled dump: $local\n"; @flush(); $sql = @file_get_contents($local); }
elseif ($src !== '')  { echo "Fetching dump: $src\n"; @flush(); $sql = @file_get_contents($src); }
else { echo "ERROR: no dump found (no bundled file at $local, no IMPORT_SQL_URL set).\n"; exit; }
if ($sql === false || strlen($sql) < 5000) { echo "ERROR: dump unreadable (got ".strlen((string)$sql)." bytes).\n"; exit; }
echo "Loaded ".number_format(strlen($sql))." bytes. Importing (this can take ~1-2 min)...\n"; @flush();

/* Load into the CONNECTED db: drop the dump's own CREATE DATABASE / USE lines. */
$sql = preg_replace('~^\s*CREATE DATABASE[^\n]*\n~mi', '', $sql);
$sql = preg_replace('~^\s*USE\s+`?[A-Za-z0-9_]+`?\s*;[^\n]*\n~mi', '', $sql);

@mysqli_query($l, "SET FOREIGN_KEY_CHECKS=0");
@mysqli_query($l, "SET UNIQUE_CHECKS=0");
@mysqli_query($l, "SET SESSION sql_mode=''");   // legacy dump uses '0000-00-00' dates -> disable MySQL 8 strict mode

$stmts = explode(";\n", $sql);
$ok = 0; $err = 0; $errs = [];
foreach ($stmts as $s) {
  $s = trim($s);
  if ($s === '' || $s[0] === '-' || substr($s, 0, 2) === '/*') continue;
  if (@mysqli_query($l, $s)) { $ok++; }
  else { $err++; if (count($errs) < 6) $errs[] = substr(mysqli_error($l), 0, 140); }
}
@mysqli_query($l, "SET FOREIGN_KEY_CHECKS=1");
@mysqli_query($l, "SET UNIQUE_CHECKS=1");

$pn = ($q=@mysqli_query($l,"SELECT COUNT(*) FROM eshop_products")) ? (mysqli_fetch_row($q)[0] ?? '?') : '?';
$cn = ($q=@mysqli_query($l,"SELECT COUNT(*) FROM guest_registration")) ? (mysqli_fetch_row($q)[0] ?? '?') : '?';
$dn = ($q=@mysqli_query($l,"SELECT COUNT(*) FROM user_registration")) ? (mysqli_fetch_row($q)[0] ?? '?') : '?';

echo "\n==== DONE ====\n";
echo "Statements run OK: $ok   errors: $err\n";
foreach ($errs as $e) echo "  (non-fatal) $e\n";
echo "eshop_products = $pn   guest_registration = $cn   user_registration = $dn\n";
echo "\nVisit /m/shop.php — products should now show.\n";
echo "SECURITY: delete m/setup-db.php now (or change IMPORT_KEY).\n";
