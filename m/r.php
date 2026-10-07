<?php
/* Brand Partner referral link: /m/r.php?u=<member id>[&to=/m/product.php?id=28]
   An active Brand Partner's member ID is remembered for this visit (the first referral of the
   visit is kept). A signed-in customer is recorded as that partner's customer straight away;
   anyone else is recorded when they order. Then the visitor goes to the shop page asked for. */
require_once __DIR__.'/inc/auth.php';

$memberId = (string)($_GET['u'] ?? '');
if ($memberId !== '' && customer_sponsor_capture($memberId)) {
  $customer = current_user();
  if ($customer && !empty($customer['email'])) customer_sponsor_attach((string)$customer['email'], (string)($customer['user_id'] ?? ''));
}

/* Only a path on this site under /m/ is followed; anything else goes to the homepage. */
$to = (string)($_GET['to'] ?? '');
if (!preg_match('~^/m/[A-Za-z0-9_\-./]*(\?[A-Za-z0-9_\-=&%.]*)?$~', $to) || strpos($to, '..') !== false || strpos($to, '//') !== false) $to = '/m/index.php';
header('Location: '.$to, true, 302);
exit;
