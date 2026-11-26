<?php
declare(strict_types=1);

/* The scheduled sweep reverses the affiliate commission of a fully refunded order when the after-refund step did not
   (audit 2026-10-18 follow-up: a failed reversal was never retried, because a replayed refund returns as a duplicate). */
putenv('APP_ENV=test');
require_once __DIR__.'/../m/inc/lib.php';
mysqli_report(MYSQLI_REPORT_OFF);
$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function sw(string $name, bool $ok, string $detail = ''): void { global $failures; echo ($ok ? 'PASS' : 'FAIL').' - '.$name.($ok || $detail === '' ? '' : ' ['.$detail.']')."\n"; if (!$ok) $failures++; }

$refunded = 'UP-SWP'.strtoupper(bin2hex(random_bytes(3)));
$paid = 'UP-SWP'.strtoupper(bin2hex(random_bytes(3)));
foreach ([$refunded, $paid] as $ref) { $db->query("DELETE FROM m_commissions WHERE order_ref='{$ref}'"); $db->query("DELETE FROM m_orders WHERE ref='{$ref}'"); }
$ok = $db->query("INSERT INTO m_orders (ref,email,status,payment_status,currency) VALUES ('{$refunded}','sweep-refunded@example.test','refunded','refunded','USD'),('{$paid}','sweep-paid@example.test','paid','captured','USD')")
   && $db->query("INSERT INTO m_commissions (order_ref,referrer_id,referrer_type,partner_ref,base,rate,amount,currency,status) VALUES ('{$refunded}','REF-SWEEP','partner','PARTNER-SWEEP',30,0.15,4.50,'USD','pending'),('{$paid}','REF-SWEEP','partner','PARTNER-SWEEP',30,0.15,4.50,'USD','pending')");
sw('fixture: a refunded order and a paid order, each with a pending commission', (bool)$ok, $db->error);

$job = require __DIR__.'/../m/cron.d/17-refund-commissions.php';
$log = [];
$job($log);
$status = static fn(string $ref): string => (string)($db->query("SELECT status FROM m_commissions WHERE order_ref='{$ref}'")->fetch_row()[0] ?? '');
sw('the sweep reverses the commission of the refunded order', $status($refunded) === 'reversed', $status($refunded).' | '.implode(' ', $log));
sw('it leaves the paid order alone', $status($paid) === 'pending');
$log2 = [];
$job($log2);
sw('running it again changes nothing', $status($refunded) === 'reversed' && strpos(implode(' ', $log2), 'reversed: 0') !== false, implode(' ', $log2));

foreach ([$refunded, $paid] as $ref) { $db->query("DELETE FROM m_commissions WHERE order_ref='{$ref}'"); $db->query("DELETE FROM m_orders WHERE ref='{$ref}'"); }
echo $failures === 0 ? "\nREFUND COMMISSION SWEEP PASS\n" : "\n{$failures} REFUND COMMISSION SWEEP FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
