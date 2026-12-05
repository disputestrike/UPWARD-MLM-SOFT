<?php
/* "Tell me when it is back" on a sold-out product page: the rules that keep it a single requested notice and not a
   mailing list. Reads the source; needs no database. */
$root = dirname(__DIR__);
$read = static function (string $path) use ($root): string {
    return str_replace("\r\n", "\n", (string)file_get_contents($root.'/'.$path));   /* a Windows checkout has CRLF */
};
$fail = 0;
$check = static function (string $name, bool $ok) use (&$fail): void {
    echo ($ok ? 'PASS' : 'FAIL').' — '.$name."\n";
    if (!$ok) $fail++;
};

$mailer = $read('m/inc/mailer.php');
$endpoint = $read('m/notify-me.php');
$job = $read('m/cron.d/55-back-in-stock.php');
$page = $read('m/product.php');

$transactional = substr($mailer, (int)strpos($mailer, 'function mail_is_transactional'), 900);
$check('a restock notice is not a transactional email: it always carries an unsubscribe link', strpos($transactional, 'back_in_stock') === false);
$check('a restock notice never goes to an address that unsubscribed',
    (bool)preg_match("/'back_in_stock'\)\s*return\s*!is_suppressed\(/", $mailer));
/* the footer notice of each email lives in the flow registry since the email foundations (m/inc/email_flows.php) */
$flows = $read('m/inc/email_flows.php');
$check('the notice says why it was sent', strpos($mailer.$flows, 'You asked us to tell you when this product was back in stock') !== false);
$check('each request is emailed once (the queue key carries the request id)', strpos($mailer, "'back-in-stock-v1:'.(int)\$requestId") !== false);

$check('the request form only accepts a POST with the visitor\'s own session token',
    strpos($endpoint, "\$_SERVER['REQUEST_METHOD'] !== 'POST'") !== false && strpos($endpoint, 'csrf_ok(') !== false);
$check('requests are limited per network address', strpos($endpoint, "rate_limit(rate_key('stock_alert')") !== false);
$check('a request records no marketing consent', strpos($endpoint, 'consent_record(') === false && strpos($endpoint, 'm_leads') === false);

$check('the job marks a request sent only after the email is queued',
    strpos($job, 'queue_back_in_stock(') < strpos($job, '$mark->execute()') && strpos($job, 'queue_back_in_stock(') !== false);
$check('the job waits until the product can be bought', strpos($job, "(int)(\$p['qty'] ?? 0) > 0") !== false && strpos($job, 'pack_available(') !== false);

$check('a sold-out product page offers the notice instead of a disabled button',
    strpos($page, 'id="notifyBox"') !== false && strpos($page, '>Out of stock</button>') === false);
$check('the product page promises one email and no list', strpos($page, 'You are not added to any list') !== false);

echo $fail === 0 ? "BACK IN STOCK PASS\n" : "BACK IN STOCK FAIL\n";
exit($fail === 0 ? 0 : 1);
