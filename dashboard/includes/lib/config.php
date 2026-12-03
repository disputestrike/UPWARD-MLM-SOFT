<?php
@ob_start();
session_start();
error_reporting(E_ALL & ~E_NOTICE);
error_reporting(E_ERROR | E_WARNING | E_PARSE);
@ini_set('display_errors','off');
@ini_set('error_reporting',0);
define('HOSTNAME','localhost');
define('DB_USERNAME','REMOVED-rotate-this-credential');
define('DB_PASSWORD','REMOVED-rotate-this-credential');
define('DB_DATABASE','amigo_db');
define('SITE_URL','http://182.76.237.238/~amigo');
define('EMAIL','kamlesh@maxtratechnologies.net');
define('TABLE_PREFIX','');
define('FRONTEND_PATH','admin/action_control/');
define('ADMIN_PATH','action_control/');
define('CURRENCY','INR ');
define('PER_PAGE_ADMIN','100');
include('autoload.inc.php');
date_default_timezone_set("Asia/Calcutta"); 

?>
