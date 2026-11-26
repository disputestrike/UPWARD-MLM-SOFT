<?php
declare(strict_types=1);

/*
 * The payout file finance pays from (2026-10-18: the owner asked for an Excel file), and the dates partners see.
 *  - The workbook opens as a real .xlsx; account numbers are stored as text (a CSV opened in Excel turns 0123456780 into
 *    123456780, a wrong account), amounts as numbers, and nothing in a cell can run as a formula.
 *  - A week is shown Monday to Sunday in US Central, the way the plan counts it: the stored end (Monday 05:00 UTC) is
 *    "week ending Sunday", the same date the admin pages show.
 */
date_default_timezone_set('UTC');
require_once __DIR__.'/../m/inc/xlsx.php';
require_once __DIR__.'/../m/inc/lib.php';

$fails = 0;
function pf(string $name, bool $ok, string $detail = ''): void { global $fails; echo ($ok ? 'PASS' : 'FAIL').' - '.$name.($ok || $detail === '' ? '' : ' ['.$detail.']')."\n"; if (!$ok) $fails++; }

$bytes = xlsx_build(['Member ID', 'Amount to pay', 'Account number', 'Note'], [
    ['UP1001', 200000.0, '0123456780', '=HYPERLINK("http://example.test")'],
    ['Total NGN', 200000.0, '', ''],
], 'Payouts BATCH-TEST', [1]);
pf('the file is a zip workbook', substr($bytes, 0, 2) === 'PK');
$tmp = tempnam(sys_get_temp_dir(), 'pf');
file_put_contents($tmp, $bytes);
$zip = new ZipArchive();
pf('it opens as a zip', $zip->open($tmp) === true);
$sheet = (string)$zip->getFromName('xl/worksheets/sheet1.xml');
$book = (string)$zip->getFromName('xl/workbook.xml');
$types = (string)$zip->getFromName('[Content_Types].xml');
$styles = (string)$zip->getFromName('xl/styles.xml');
$zip->close();
@unlink($tmp);
pf('it has the parts Excel needs', $sheet !== '' && $book !== '' && str_contains($types, 'spreadsheetml.sheet.main+xml') && str_contains($styles, '<cellStyles'));
$xml = simplexml_load_string($sheet);
pf('the sheet is well-formed XML', $xml !== false);
pf('the account number is text and keeps its leading zero', str_contains($sheet, '<c r="C2" t="inlineStr"><is><t xml:space="preserve">0123456780</t></is></c>'));
pf('the amount is a number with a thousands format', (bool)preg_match('~<c r="B2" s="2"><v>200000</v></c>~', $sheet));
pf('a formula is stored as plain text, never as a formula', !str_contains($sheet, '<f>') && str_contains($sheet, 't="inlineStr"><is><t xml:space="preserve">=HYPERLINK'));
pf('the header and the total row are bold', str_contains($sheet, '<c r="A1" t="inlineStr" s="1">') && (bool)preg_match('~<c r="B3" s="3">~', $sheet));
pf('the sheet is named after the batch', str_contains($book, 'name="Payouts BATCH-TEST"'));
pf('the header row stays visible when scrolling', str_contains($sheet, 'state="frozen"'));
pf('column letters run past Z', xlsx_col(0) === 'A' && xlsx_col(25) === 'Z' && xlsx_col(26) === 'AA' && xlsx_col(701) === 'ZZ');

$admin = (string)file_get_contents(__DIR__.'/../m/admin/compensation.php');
pf('the payout file downloads as Excel by default, CSV on request', str_contains($admin, "if ((string)(\$_GET['format'] ?? 'xlsx') === 'csv') compensation_admin_stream_csv(") && str_contains($admin, 'compensation_admin_stream_xlsx($downloadBatch, $rows);'));
pf('creating a file returns to the page with both downloads', str_contains($admin, "header('Location: /m/admin/compensation.php?created='"));

/* weeks, Monday to Sunday US Central */
pf('the stored week end reads as the Sunday the week ended', comp_week_day('2026-10-12 05:00:00', true) === '11 Oct 2026', comp_week_day('2026-10-12 05:00:00', true));
pf('the stored week start reads as its Monday', comp_week_day('2026-10-05 05:00:00', false) === '5 Oct 2026');
pf('a winter week (CST, UTC-6) reads the same way', comp_week_day('2026-12-14 06:00:00', true) === '13 Dec 2026' && comp_week_day('2026-12-07 06:00:00', false, 'Y-m-d') === '2026-12-07');
pf('an empty date stays empty', comp_week_day('', true) === '');
foreach (['m/distributor.php', 'm/business-statements.php', 'm/inc/notify.php', 'm/inc/backoffice.php'] as $file) {
    $src = (string)file_get_contents(__DIR__.'/../'.$file);
    pf($file.' shows week ends in US Central', str_contains($src, 'comp_week_day(') && !preg_match("~substr\(\(string\)\\\$(row|week)\['(week_)?ends_at'\], 0, 10\)~", $src));
}

echo $fails === 0 ? "\nPAYOUT FILE PASS\n" : "\n{$fails} PAYOUT FILE FAILURE(S)\n";
exit($fails === 0 ? 0 : 1);
