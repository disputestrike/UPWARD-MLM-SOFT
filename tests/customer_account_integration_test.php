<?php
declare(strict_types=1);

putenv('APP_ENV=test');
putenv('APP_URL=http://upward.test');
putenv('APP_SECRET=customer-account-ci-secret-at-least-32-characters');

/* hold the output until the end, so a login's session_regenerate_id() is not refused because PASS lines went out first */
ob_start();
require_once __DIR__.'/../m/inc/auth.php';

$failures = 0;
function customer_check(string $name, bool $condition): void {
    global $failures;
    echo ($condition ? 'PASS' : 'FAIL')." — {$name}\n";
    if (!$condition) $failures++;
}

$db = db();
if (!$db) { fwrite(STDERR, "FAIL — integration database unavailable\n"); exit(1); }
$db->query('DROP TABLE IF EXISTS guest_registration');
$db->query(<<<'SQL'
CREATE TABLE guest_registration (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id VARCHAR(110) NOT NULL,
  ref_id VARCHAR(110) NOT NULL DEFAULT '',
  nom_id VARCHAR(110) NOT NULL DEFAULT '',
  username VARCHAR(190) NOT NULL DEFAULT '',
  password VARCHAR(255) NOT NULL,
  first_name VARCHAR(80) NOT NULL DEFAULT '',
  last_name VARCHAR(80) NOT NULL DEFAULT '',
  email VARCHAR(190) NOT NULL,
  telephone VARCHAR(60) NOT NULL DEFAULT '',
  admin_status VARCHAR(8) NOT NULL DEFAULT '0',
  user_status VARCHAR(8) NOT NULL DEFAULT '0',
  registration_date DATETIME NULL,
  reg_from VARCHAR(40) NOT NULL DEFAULT 'storefront',
  dob DATE NULL,
  UNIQUE KEY uq_guest_user_id (user_id),
  UNIQUE KEY uq_guest_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

$email = 'customer-account@example.test';
$password = 'Correct-Horse-Launch-2026';
[$registered, $userId] = auth_register([
    'email'=>$email,
    'password'=>$password,
    'first_name'=>'Account',
    'last_name'=>'Customer',
    'phone'=>'5550109',
    'source'=>'storefront',
]);
customer_check('customer signup creates an account', $registered && preg_match('/^[A-Z]{2}[0-9]{6}$/', (string)$userId) === 1);
$row = $db->query("SELECT * FROM guest_registration WHERE email='{$email}' LIMIT 1")->fetch_assoc();
customer_check('signup stores a one-way password hash', is_array($row) && password_verify($password, (string)$row['password']) && (string)$row['password'] !== $password);
customer_check('signup signs the customer into the new account', ($_SESSION['m_uid'] ?? '') === $userId);

$_SESSION = [];
[$loggedIn, $loginId] = auth_login(strtoupper($email), $password);
customer_check('customer can sign in with normalized identity', $loggedIn && $loginId === $userId && ($_SESSION['m_uid'] ?? '') === $userId);
[$wrongLogin] = auth_login($email, 'wrong-password-value');
customer_check('incorrect customer password is rejected', !$wrongLogin);
[$duplicate] = auth_register(['email'=>$email,'password'=>$password]);
customer_check('duplicate customer email is rejected', !$duplicate);

$db->query('DROP TABLE guest_registration');
echo $failures === 0 ? "\nCUSTOMER ACCOUNT INTEGRATION PASS\n" : "\n{$failures} CUSTOMER ACCOUNT FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
