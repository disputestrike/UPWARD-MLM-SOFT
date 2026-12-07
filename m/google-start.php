<?php
/* "Continue with Google" (shoppers only): start a Google sign-in and send the browser to Google. The state, nonce and
   PKCE verifier stay in this session (google_signin_begin in inc/google_signin.php). Without GOOGLE_CLIENT_ID and
   GOOGLE_CLIENT_SECRET on the server there is no Google sign-in, and this page goes back to the sign-in page. */
require_once __DIR__.'/inc/auth.php';
public_storefront_guard();
require_once __DIR__.'/inc/google_signin.php';
if (logged_in()) { header('Location: /m/account.php'); exit; }
$from = (string)($_GET['from'] ?? '') === 'register' ? 'register' : 'login';
if (!google_signin_available()) { header('Location: /m/'.$from.'.php'); exit; }
header('Location: '.google_signin_begin((string)($_GET['next'] ?? ''), $from), true, 302);
exit;
