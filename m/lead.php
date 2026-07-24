<?php
/* Email capture endpoint — saves a lead to m_leads and returns a welcome code. */
header('Content-Type: application/json; charset=utf-8');
@ini_set('display_errors', 0);
require_once __DIR__.'/inc/mailer.php';
public_storefront_guard();
$l = db();
if ($l) {
  @mysqli_query($l, "CREATE TABLE IF NOT EXISTS m_leads (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(190) NOT NULL,
    source VARCHAR(60) DEFAULT 'popup',
    code VARCHAR(40) DEFAULT 'WELCOME10',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_email (email)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}
$body = json_decode(file_get_contents('php://input'), true);
$email  = trim($body['email']  ?? ($_POST['email']  ?? ''));
$source = substr(trim($body['source'] ?? ($_POST['source'] ?? 'popup')), 0, 60);
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
  echo json_encode(['ok' => false, 'error' => 'Please enter a valid email address.']);
  exit;
}
if (function_exists('disposable_email') && disposable_email($email)) {
  echo json_encode(['ok' => false, 'error' => 'Please use a permanent email address.']);
  exit;
}
$code = 'WELCOME10';
if ($l) {
  $em = mysqli_real_escape_string($l, $email);
  $sc = mysqli_real_escape_string($l, $source);
  @mysqli_query($l, "INSERT INTO m_leads (email, source, code) VALUES ('$em', '$sc', '$code')
                     ON DUPLICATE KEY UPDATE source = VALUES(source)");
}
$_SESSION['m_lead_email'] = strtolower($email);
@queue_welcome($email, '', $source);
echo json_encode(['ok' => true, 'code' => $code, 'message' => "You're in! Use code $code for 10% off your first order."]);
