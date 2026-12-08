<?php
declare(strict_types=1);

/*
 * "Third-party lab tested" stands only on a published lab report (owner, 2026-12-08: every page said it while the
 * Quality page had no report). Real MySQL and real pages over HTTP (php -S). A bottle with no published report never
 * prints the line; a bottle with one does; a hidden report counts for nothing; a product row with no SKU never borrows
 * another bottle's report; the lines about the whole range ("Every Upward bottle is third-party lab tested") wait for a
 * report for every bottle in the lineup, or one marked for every product, and one bottle's report never brings them
 * back. Fixture: products 931701-931703, reports from "LABCLAIM Test Lab"; both are removed at the end.
 */
putenv('APP_ENV=test');
if ((string)getenv('APP_URL') === '') putenv('APP_URL=http://upward.test');
require_once __DIR__.'/../m/inc/lib.php';

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function lab_check(string $name, bool $condition, string $detail = ''): void { global $failures; echo ($condition ? 'PASS' : 'FAIL')." - {$name}".(!$condition && $detail !== '' ? " [{$detail}]" : '')."\n"; if (!$condition) $failures++; }
function lab_sql(mysqli $db, string $sql): void { if (!$db->query($sql)) throw new RuntimeException('fixture failed: '.$db->error.' :: '.$sql); }
function lab_get(string $url): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 90, CURLOPT_HTTPHEADER => ['Expect:']]);
    $body = (string)curl_exec($ch);
    return ['status' => (int)curl_getinfo($ch, CURLINFO_HTTP_CODE), 'body' => $body];
}
/* the claim in any of its forms: "Third-party lab tested", "third-party lab tested", "Third-party lab testing", and the
   trust tile split over two tags ("<b>Third-party</b><span>lab tested</span>") */
function lab_claims(string $html): bool { return (bool)preg_match('/third-party(\s|<[^>]+>)*lab test/i', $html); }

const LAB_WITH = 931701; const LAB_WITHOUT = 931702; const LAB_NOSKU = 931703;
$ids = LAB_WITH.','.LAB_WITHOUT.','.LAB_NOSKU;
$cleanup = static function () use ($db, $ids): void {
    lab_sql($db, "DELETE FROM m_lab_reports WHERE lab_name='LABCLAIM Test Lab'");
    lab_sql($db, "DELETE FROM m_catalog_publications WHERE product_id IN ({$ids})");
    lab_sql($db, "DELETE FROM eshop_products WHERE product_id IN ({$ids})");
};

lab_check('(fixture) the lab reports table exists after migration', lab_reports_table_ready());
/* the legacy catalogue table is not made by a migration: create it when this test runs on its own (as the other
   catalogue tests do), then add any column the pages read */
lab_sql($db, "CREATE TABLE IF NOT EXISTS eshop_products (product_id BIGINT NOT NULL PRIMARY KEY, product_name VARCHAR(190) NOT NULL DEFAULT '', qty INT NOT NULL DEFAULT 0)");
$cleanup();
$others = (int)$db->query("SELECT COUNT(*) FROM m_lab_reports WHERE status='published'")->fetch_row()[0];
lab_check('(fixture) the database starts with no published lab report', $others === 0, (string)$others);

$cols = []; $r = $db->query('SHOW COLUMNS FROM eshop_products'); while ($r && ($c = $r->fetch_assoc())) $cols[$c['Field']] = true;
foreach (['price' => 'DECIMAL(14,2) NOT NULL DEFAULT 0', 'points' => 'DECIMAL(14,4) NOT NULL DEFAULT 0', 'bv' => 'DECIMAL(14,4) NOT NULL DEFAULT 0', 'image' => "VARCHAR(190) NOT NULL DEFAULT ''", 'description' => 'TEXT NULL', 'category' => "VARCHAR(80) NOT NULL DEFAULT ''", 'status' => "VARCHAR(24) NOT NULL DEFAULT '0'", 'dp' => 'DECIMAL(10,2) NOT NULL DEFAULT 0', 'is_pack' => 'TINYINT NOT NULL DEFAULT 0', 'pack_pv' => 'DECIMAL(12,4) NOT NULL DEFAULT 0', 'product_type' => 'TINYINT NOT NULL DEFAULT 0', 'sku' => "VARCHAR(80) NOT NULL DEFAULT ''"] as $col => $def) if (!isset($cols[$col])) lab_sql($db, "ALTER TABLE eshop_products ADD COLUMN `{$col}` {$def}");
lab_sql($db, "INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,image,description,category,status,sku,is_pack,pack_pv,product_type) VALUES
 (".LAB_WITH.",'LABCLAIM PressBalance',30.00,25.00,25,25,60,'','A daily bottle.','Blood Pressure Support','1','UPW-PRESSBALANCE-60',0,0,0),
 (".LAB_WITHOUT.",'LABCLAIM GlucoseMax',30.00,25.00,25,25,60,'','A daily bottle.','Blood Sugar Support','1','UPW-GLUCOSEMAX-60',0,0,0),
 (".LAB_NOSKU.",'LABCLAIM Unlabelled',30.00,25.00,25,25,60,'','A daily bottle.','Daily Nutrition','1','',0,0,0)");
$report = static function (string $sku, string $status) use ($db): void {
    $st = $db->prepare("INSERT INTO m_lab_reports (product_sku,batch_code,lab_name,tested_on,result_note,file_name,stored_name,mime,size_bytes,status) VALUES (?,?,'LABCLAIM Test Lab','2026-12-01','Heavy metals and microbes','report.pdf',?,'application/pdf',100,?)");
    $batch = 'LC-'.strtoupper(bin2hex(random_bytes(3))); $stored = bin2hex(random_bytes(16)).'.pdf';
    $st->bind_param('ssss', $sku, $batch, $stored, $status); $st->execute();
};

$logDir = sys_get_temp_dir().'/lab_claim_'.getmypid(); @mkdir($logDir, 0700, true);
$port = random_int(21901, 22800);
$server = proc_open([PHP_BINARY, '-d', 'display_errors=0', '-d', 'log_errors=1', '-d', 'error_reporting=E_ALL', '-S', '127.0.0.1:'.$port, '-t', dirname(__DIR__)], [0 => ['pipe', 'r'], 1 => ['file', '/dev/null', 'a'], 2 => ['file', $logDir.'/server.log', 'a']], $pipes, null, array_merge(getenv(), ['PHP_CLI_SERVER_WORKERS' => '4']));
$up = false;
for ($i = 0; $i < 60 && !$up; $i++) { $socket = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.2); if ($socket) { fclose($socket); $up = true; } else usleep(100000); }
lab_check('(fixture) the test web server is running', $up);
$base = 'http://127.0.0.1:'.$port;
$sitePages = ['/m/index.php', '/m/standard.php', '/m/story.php', '/m/quality.php', '/m/ingredients.php'];

try {
    /* 1. no report published anywhere: no page says it */
    $with = lab_get($base.'/m/product.php?id='.LAB_WITH); $without = lab_get($base.'/m/product.php?id='.LAB_WITHOUT);
    lab_check('with no report published, neither product page says "Third-party lab tested"',
        $with['status'] === 200 && $without['status'] === 200 && str_contains($with['body'], 'LABCLAIM PressBalance') && !lab_claims($with['body']) && !lab_claims($without['body']),
        $with['status'].'/'.$without['status']);
    $said = []; foreach ($sitePages as $page) { $g = lab_get($base.$page); if ($g['status'] !== 200 || lab_claims($g['body'])) $said[] = $page.':'.$g['status']; }
    lab_check('with no report published, the home, science, story, quality and ingredient pages never say it', !$said, implode(' ', $said));
    lab_check('the helper agrees: no bottle and not the range', !lab_tested_claim_ok('UPW-PRESSBALANCE-60') && !lab_tested_claim_ok('UPW-GLUCOSEMAX-60') && !lab_tested_claim_ok('') && !lab_tested_claim_ok());

    /* 2. a hidden report counts for nothing */
    $report('UPW-GLUCOSEMAX-60', 'hidden');
    $without = lab_get($base.'/m/product.php?id='.LAB_WITHOUT);
    lab_check('a hidden (unpublished) report never brings the line back', $without['status'] === 200 && !lab_claims($without['body']) && !lab_tested_claim_ok('UPW-GLUCOSEMAX-60'));

    /* 3. one published report for PressBalance: its page says it, GlucoseMax's still does not */
    $report('UPW-PRESSBALANCE-60', 'published');
    $with = lab_get($base.'/m/product.php?id='.LAB_WITH); $without = lab_get($base.'/m/product.php?id='.LAB_WITHOUT);
    lab_check('a bottle with a published report says "Third-party lab tested" next to the price, links its report and keeps the comparison row',
        $with['status'] === 200 && preg_match('/class="pd-reassure"[^>]*>[^<]*Third-party lab tested/', $with['body']) === 1
        && str_contains($with['body'], '<td>Third-party lab tested</td>') && str_contains($with['body'], '<a href="/m/quality.php">Lab report</a>'));
    lab_check('a bottle with no report of its own still never prints it', $without['status'] === 200 && !lab_claims($without['body']));
    lab_check('the helper agrees, bottle by bottle', lab_tested_claim_ok('UPW-PRESSBALANCE-60') && !lab_tested_claim_ok('UPW-GLUCOSEMAX-60') && !lab_tested_claim_ok(''));
    $nosku = lab_get($base.'/m/product.php?id='.LAB_NOSKU);
    lab_check('a product row with no SKU never borrows another bottle\'s report', $nosku['status'] === 200 && str_contains($nosku['body'], 'LABCLAIM Unlabelled') && !lab_claims($nosku['body']), (string)$nosku['status']);
    $said = []; foreach ($sitePages as $page) { $g = lab_get($base.$page); if ($g['status'] !== 200 || lab_claims($g['body']) || stripos($g['body'], 'Every Upward bottle is') !== false) $said[] = $page.':'.$g['status']; }
    lab_check('one bottle\'s report never brings back the lines about the whole range (home, science, story, quality, ingredients)', !$said, implode(' ', $said));
    lab_check('the helper agrees: one bottle\'s report is not the range', !lab_tested_claim_ok());

    /* 4. a published report for every bottle in the lineup: the range lines return */
    foreach (product_lineup() as $e) if ($e['sku'] !== 'UPW-PRESSBALANCE-60') $report($e['sku'], 'published');
    $home = lab_get($base.'/m/index.php'); $std = lab_get($base.'/m/standard.php'); $without = lab_get($base.'/m/product.php?id='.LAB_WITHOUT);
    lab_check('with a report for every bottle, the lines about the whole range come back (home page and Science page)',
        $home['status'] === 200 && str_contains($home['body'], '<li>Third-party lab tested</li>') && $std['status'] === 200 && str_contains($std['body'], '<th scope="row">Third-party lab testing</th>') && lab_tested_claim_ok());
    lab_check('and GlucoseMax, now with its own report, says it too', $without['status'] === 200 && lab_claims($without['body']));

    /* 5. one report marked for every product (product_sku '') speaks for the whole range on its own */
    lab_sql($db, "DELETE FROM m_lab_reports WHERE lab_name='LABCLAIM Test Lab'");
    lab_check('(fixture) with the reports removed, the range claim is gone again', !lab_tested_claim_ok());
    $report('', 'published');
    $home = lab_get($base.'/m/index.php'); $without = lab_get($base.'/m/product.php?id='.LAB_WITHOUT);
    lab_check('a report marked for every product brings back the range lines and each bottle\'s line',
        lab_tested_claim_ok() && lab_tested_claim_ok('UPW-GLUCOSEMAX-60') && $home['status'] === 200 && str_contains($home['body'], '<li>Third-party lab tested</li>') && lab_claims($without['body']));
} finally {
    $cleanup();
    if (is_resource($server)) { proc_terminate($server); proc_close($server); }
}

echo $failures === 0 ? "\nLAB CLAIM INTEGRATION PASS\n" : "\nLAB CLAIM INTEGRATION FAIL ({$failures})\n";
exit($failures === 0 ? 0 : 1);
