<?php
/* Google sends the shopper back here after "Continue with Google" (the authorized redirect URI, <APP_URL>/m/google-callback.php).
   google_signin_callback() in inc/google_signin.php checks the state, exchanges the code, checks the ID token and signs the
   shopper in. A refusal goes back to the page the sign-in started from, which says what happened. */
require_once __DIR__.'/inc/auth.php';
public_storefront_guard();
require_once __DIR__.'/inc/google_signin.php';
if (logged_in()) { header('Location: /m/account.php'); exit; }

$result = google_signin_callback($_GET);
$next = google_next_ok((string)($result['next'] ?? ''));
if (!$result['ok']) {
  $query = ['google' => (string)$result['error']];
  if ($next !== '') $query['next'] = $next;
  header('Location: '.(($result['from'] ?? '') === 'register' ? '/m/register.php' : '/m/login.php').'?'.http_build_query($query));
  exit;
}
/* where a password sign-in goes: the page asked for, else the bag when it has something in it, else the account */
$to = $next !== '' ? $next : (!empty($_SESSION['mcart']) ? '/m/cart.php' : ($result['how'] === 'created' ? '/m/account.php?welcome=1' : '/m/account.php'));
header('Location: '.$to);
exit;
