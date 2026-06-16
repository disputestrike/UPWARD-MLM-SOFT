<?php
@ob_start();
session_start();
error_reporting(E_ALL & ~E_NOTICE);
error_reporting(E_ERROR | E_WARNING | E_PARSE);
@ini_set('display_errors', in_array(($_SERVER['HTTP_HOST'] ?? ''), array('localhost','localhost:8080','127.0.0.1','127.0.0.1:8080')) ? 'On' : 'Off'); // verbose on localhost, silent for visitors in production
@ini_set('error_reporting',1);
// Resolve DB settings from any common env scheme: our DB_*, Railway's MYSQL*/MYSQL_*,
// or a connection URL (DATABASE_URL / MYSQL_URL). Falls back to the local Docker defaults.
$__first = function() { foreach (func_get_args() as $k) { $v = getenv($k); if ($v !== false && $v !== '') return $v; } return null; };
$__url = $__first('DB_URL', 'MYSQL_URL', 'DATABASE_URL');
$__u = $__url ? @parse_url($__url) : false; if (!is_array($__u)) $__u = [];
define('HOSTNAME',    $__first('DB_HOST','MYSQLHOST','MYSQL_HOST') ?: ($__u['host'] ?? null) ?: 'db');
define('DB_USERNAME', $__first('DB_USER','MYSQLUSER','MYSQL_USER') ?: ($__u['user'] ?? null) ?: 'root');
define('DB_PASSWORD', $__first('DB_PASS','DB_PASSWORD','MYSQLPASSWORD','MYSQL_PASSWORD') ?: ($__u['pass'] ?? null) ?: 'root@max05');
define('DB_DATABASE', $__first('DB_NAME','MYSQLDATABASE','MYSQL_DATABASE') ?: (isset($__u['path']) ? ltrim($__u['path'],'/') : null) ?: 'upwardint24_upward');


define('WEBSITE','Upward Biotechnology International');
define('ADDRESS','13030 Strike Gold Boulevard Frisco TX 75035 United States.');
define('MOBILE','1- (855) 2UP-WARD (855 - 287- 9273) or 1- (833) 748-4242');
define('EMAIL','support@upwardint.com');
define('SITE_URL', rtrim(getenv('APP_URL') ?: 'http://localhost:8080', '/').'/'); // env-aware for Railway; falls back to local
define('EMAIL','info@maxtratechnologies.net');
define('TABLE_PREFIX','');
define('FRONTEND_PATH','admin/action_control/');
define('ADMIN_PATH','action_control/');
define('CURRENCY','$');
define('PER_PAGE_ADMIN','100');

// Eastern Standard Time (EST) // Eastern Standard Time (EST)
date_default_timezone_set("America/New_York");

/* 
 * Stripe API configuration 
 * Remember to switch to your live publishable and secret key in production! 
 * See your keys here: https://dashboard.stripe.com/account/apikeys 
 */ 
define('SSTRIPE_API_KEY', '***STRIPE_TEST_SECRET_REMOVED_SET_YOUR_OWN***'); 
define('SSTRIPE_PUBLISHABLE_KEY', '***STRIPE_TEST_PUBLISHABLE_REMOVED***'); 



define('STRIPE_API_KEY', '***STRIPE_LIVE_SECRET_REMOVED_SET_YOUR_OWN***'); 
define('STRIPE_PUBLISHABLE_KEY', '***STRIPE_LIVE_PUBLISHABLE_REMOVED***'); 

define('STRIPE_SUCCESS_URL', 'https://upwardint.com/stripe-success.php');
define('STRIPE_SUCCESS_URL1', 'https://upwardint.com/stripe-success1.php');
define('STRIPE_SUCCESS_URL2', 'https://upwardint.com/stripe-success2.php');
define('STRIPE_SUCCESS_URL3', 'https://upwardint.com/dashboard/lifejacket_buy_online.php');
define('STRIPE_SUCCESS_URL4', 'https://upwardint.com/dashboard/lifejacket_buy_online1.php');
define('STRIPE_SUCCESS_URL_SMART', 'https://upwardint.com/dashboard/create-smartship-payment.php');
define('STRIPE_SUCCESS_URL_CSMART', 'https://upwardint.com/customer/create-smartship-payment.php');
define('STRIPE_CANCEL_URL', 'https://upwardint.com/stripe-cancel.php'); 


// define('CURRENCY', 'USD');
// define('AMOUNT', '10');
// define('DESCRIPTION', 'Laptop Bag');

include('autoload.inc.php');
//echo "Ok"; die;
date_default_timezone_set("Asia/Calcutta"); 

function globaldate($date){
    $stdata = date('Y-m-d', strtotime($date));
    
    return $stdata;
}

?>

