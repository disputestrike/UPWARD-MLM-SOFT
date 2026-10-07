<?php
require_once __DIR__.'/inc/auth.php';
auth_logout();
header('Location: /m/index.php');
exit;
