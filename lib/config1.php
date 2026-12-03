<?php
@ob_start();
session_start();
error_reporting(E_ALL & ~E_NOTICE);
error_reporting(E_ERROR | E_WARNING | E_PARSE);
@ini_set('display_errors','ON');
@ini_set('error_reporting',1);
define('HOSTNAME','localhost');

define('DB_USERNAME','REMOVED-rotate-this-credential');
define('DB_PASSWORD','REMOVED-rotate-this-credential');
define('DB_DATABASE','max233starlight_db');

define('WEBSITE','Upward Biotechnology International');
define('SITE_URL','http://172.16.0.233/~max233starlight/');
define('EMAIL','satish@maxtratechnologies.net');
define('TABLE_PREFIX','');
define('FRONTEND_PATH','admin/action_control/');
define('ADMIN_PATH','action_control/');
define('CURRENCY','$');
define('PER_PAGE_ADMIN','100');

include('autoload.inc.php');
//echo "Ok"; die;
date_default_timezone_set("Asia/Calcutta"); 

?>
