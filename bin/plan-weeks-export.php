<?php
declare(strict_types=1);

/*
 * Writes the Reward Plan's shadow weeks without names, for the independent recount (build step 6): every standing
 * week as the engine was given it and what it paid, with codes in place of every member ID, customer and order number
 * (m/inc/plan_export.php). Read only. Run the recount on the file with tools/plan_recount/recount.py.
 *   php bin/plan-weeks-export.php [--out=FILE] [--map=FILE]
 * --out  the file to write (gzip JSON); default plan-weeks-<last close>.json.gz in the temp folder (/tmp; never write the
 *        export or the map into the web root, which serves files); --out=- writes the
 *        file to standard output and the report to standard error (for a pipe; to copy the file off a server, write it
 *        first and then print it: --out=/tmp/weeks.json.gz, read the report and the exit code, then base64 -w0 the file)
 * --map  also write the table that turns the codes back into IDs, with the sha256 of the export it belongs to (codes are
 *        numbered afresh on every run, so write it in the same run as the export it decodes; keep it private and never
 *        send it with the export)
 * Exit 0 when every check passes, 3 when the export was written but a check found a problem (listed), 1 on failure,
 * 2 on an option it does not know. Errors always go to standard error.
 */

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = is_file(__DIR__.'/../m/inc/lib.php') ? (string)realpath(__DIR__.'/..') : '/var/www/html';
require_once $root.'/m/inc/lib.php';
require_once $root.'/m/inc/plan_export.php';
ini_set('memory_limit', '1536M');

$say = static function (string $line) use (&$opt): void { fwrite(($opt['out'] ?? '') === '-' ? STDERR : STDOUT, $line); };
$err = static function (string $line): void { fwrite(STDERR, $line); };
$opt = [];
foreach (array_slice($argv ?? [], 1) as $a) {
    if (preg_match('/^--(out|map)=(.+)$/', $a, $m)) { $opt[$m[1]] = $m[2]; continue; }
    fwrite(STDERR, "plan-weeks-export: unknown option {$a} (use --out=FILE and --map=FILE)\n"); exit(2);
}
$db = db();
if (!$db) { $err("plan-weeks-export: no database\n"); exit(1); }
if (!plan_weeks_ready($db)) { $err("plan-weeks-export: migration 20261218_101 has not run; there are no weeks\n"); exit(1); }
try {
    $built = plan_export_build($db);
    $e = $built['export'];
    if ($e['closes'] === 0) { $err("plan-weeks-export: no shadow weeks are stored yet\n"); exit(1); }
    $json = plan_export_json($e);
    $out = $opt['out'] ?? (rtrim(sys_get_temp_dir(), '/').'/plan-weeks-'.str_replace([' ', ':'], ['-', ''], (string)$e['last_close']).'.json.gz');
    if ($out === '-') fwrite(STDOUT, (string)gzencode($json, 9));
    elseif (file_put_contents($out, gzencode($json, 9)) === false) throw new RuntimeException("could not write {$out}");
    if (isset($opt['map'])) {
        $map = json_encode(['export_sha256' => hash('sha256', $json), 'last_close' => $e['last_close']] + $built['map'], PLAN_LOADER_JSON | JSON_PRETTY_PRINT);
        if (file_put_contents($opt['map'], $map) === false) throw new RuntimeException("could not write {$opt['map']}");
    }
    $c = $e['checks']['orders'];
    $lines = 0; foreach ($e['weeks'] as $w) $lines += count($w['lines']);
    $say(sprintf("plan-weeks-export: %d weeks (%s to %s), %d partners, %d pay lines; %d paid orders from the first week on: %d in the weeks, %d after the last close, %d in no week\n",
        $e['closes'], $e['first_close'], $e['last_close'], count($built['map']['partners']), $lines, $c['paid'], $c['in_weeks'], $c['later'], $c['missing']));
    $revisions = 0; foreach ($e['weeks'] as $w) $revisions += 1 + count($w['earlier']);
    $say(sprintf("  %d revisions of the weeks in all, %d order records; %d order(s) in the weeks that are no longer paid orders with points\n", $revisions, count($e['order_records']), $c['in_weeks_only']));
    $say('  file '.($out === '-' ? 'written to standard output' : $out).', content sha256 '.hash('sha256', $json)."\n");
    if (isset($opt['map'])) $say("  codes back to IDs: {$opt['map']} (private: never send it with the export)\n");
    if ($built['problems']) {
        foreach ($built['problems'] as $p) $say("  PROBLEM: {$p}\n");
        exit(3);
    }
    $say("  every check passed\n");
} catch (Throwable $e2) {
    $err('plan-weeks-export: not done ('.$e2->getMessage().")\n");
    exit(1);
}
