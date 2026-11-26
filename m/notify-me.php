<?php
/* "Tell me when it is back": the form under a sold-out product's price posts here. It records one request per product
   and address (m_stock_alerts) and returns the shopper to the product page, which says what happens next. The email
   itself is sent once by m/cron.d/55-back-in-stock.php. This is not a marketing sign-up: no consent is recorded and
   the address joins no list. */
require_once __DIR__.'/inc/auth.php';
require_once __DIR__.'/inc/mailer.php';
public_storefront_guard();

$pid = (int)($_POST['id'] ?? 0);
$back = static function (string $state) use ($pid): void {
  header('Location: /m/product.php?id='.$pid.'&notify='.$state.'#notifyBox', true, 303);
  exit;
};
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $pid <= 0) { header('Location: /m/shop.php', true, 303); exit; }
if (!csrf_ok((string)($_POST['csrf'] ?? ''))) $back('retry');

$p = product($pid);
if (!$p || ($p['status'] ?? '1') === '0' || (float)$p['price'] <= 0) { header('Location: /m/shop.php', true, 303); exit; }

$email = email_normalize($_POST['email'] ?? '');
if ($email === '' || (function_exists('disposable_email') && disposable_email($email))) $back('email');
/* eight requests an hour from one network address */
if (!rate_limit(rate_key('stock_alert'), 8, 3600)) $back('busy');

$l = db();
$st = $l ? mysqli_prepare($l, 'INSERT INTO m_stock_alerts (product_id,email,created_at) VALUES (?,?,NOW())
  ON DUPLICATE KEY UPDATE notified_at=NULL, created_at=NOW()') : false;
if (!$st) $back('retry');
mysqli_stmt_bind_param($st, 'is', $pid, $email);
if (!mysqli_stmt_execute($st)) $back('retry');
$back('ok');
