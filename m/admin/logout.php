<?php
/* Admin logout — clears ONLY the admin flag (leaves any customer session intact). */
require_once __DIR__.'/inc.php';
unset($_SESSION['m_admin']);
header('Location: /m/admin/index.php');
exit;
