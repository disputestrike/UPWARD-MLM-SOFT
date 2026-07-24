<?php
/* Admin logout — clears ONLY the admin flag (leaves any customer session intact). */
require_once __DIR__.'/inc.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_ok($_POST['csrf'] ?? '')) {
  http_response_code(405);
  header('Allow: POST');
  exit;
}
unset($_SESSION['m_admin'], $_SESSION['m_admin_last_seen'], $_SESSION['m_admin_authenticated_at'], $_SESSION['m_admin_operator_id'], $_SESSION['m_admin_role'], $_SESSION['m_admin_email']);
session_regenerate_id(true);
header('Location: /m/admin/index.php');
exit;
