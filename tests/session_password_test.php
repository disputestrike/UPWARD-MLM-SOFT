<?php
declare(strict_types=1);

/*
 * A customer password reset signs out every other session (audit 2026-10-18, gap 10). Each session remembers a fingerprint
 * of the stored password hash; a session whose fingerprint no longer matches is signed out on its next request.
 */
putenv('APP_ENV=test');
require_once __DIR__.'/../m/inc/auth.php';
$failures = 0;
function sp(string $name, bool $ok): void { global $failures; echo ($ok ? 'PASS' : 'FAIL').' - '.$name."\n"; if (!$ok) $failures++; }

$old = password_hash('the-old-password-123', PASSWORD_DEFAULT);
$new = password_hash('a-brand-new-password-456', PASSWORD_DEFAULT);
$_SESSION = [];
$_SESSION['m_pwfp'] = auth_password_fingerprint($old);
sp('a session signed in with the current password stays signed in', auth_session_password_current(['password' => $old]) === true);
sp('after the password changes, that session no longer matches', auth_session_password_current(['password' => $new]) === false);
$_SESSION = [];
sp('a session from before the check is signed out once instead of adopting the new password', auth_session_password_current(['password' => $new]) === false);
sp('the fingerprint never contains the hash itself', strpos(auth_password_fingerprint($old), substr($old, 7, 20)) === false && strlen(auth_password_fingerprint($old)) === 24);
$src = (string)file_get_contents(__DIR__.'/../m/inc/auth.php');
sp('signing in records the fingerprint and every request checks it', strpos($src, "\$_SESSION['m_pwfp']        = auth_password_fingerprint(\$hash);") !== false && strpos($src, 'if ($u && !auth_session_password_current($u)) { auth_logout(); $u = null; }') !== false);

echo $failures === 0 ? "\nSESSION PASSWORD TESTS PASS\n" : "\n{$failures} SESSION PASSWORD TEST FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
