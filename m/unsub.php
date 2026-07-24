<?php
$query = http_build_query([
  'e' => (string)($_GET['e'] ?? ''),
  't' => (string)($_GET['t'] ?? ''),
]);
header('Location: /unsubscribe.php'.($query === '' ? '' : '?'.$query), true, 302);
exit;
