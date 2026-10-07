<?php
declare(strict_types=1);

/*
 * Shared libraries are loaded once. lib.php pulls in many modules (mailer, orders, payments,
 * pricing, ...), so a page that loads one of them again with a plain require/include defines its
 * functions twice and crashes ("Cannot redeclare function"). This happened to registration and
 * add-to-bag; this check keeps it from coming back. Page templates (header, footer, analytics)
 * are the only files a page may include without "once".
 */
$root = dirname(__DIR__);
$templates = ['header.php', 'footer.php', 'analytics.php', 'challenge-ui.php'];
$bad = [];
$files = array_merge(glob($root.'/m/*.php') ?: [], glob($root.'/m/*/*.php') ?: [], glob($root.'/bin/*.php') ?: [], glob($root.'/tools/*.php') ?: []);
foreach ($files as $file) {
    $src = (string)file_get_contents($file);
    if (!preg_match_all("/(?<![\\w_])@?(require|include)\\s*\\(?\\s*__DIR__\\s*\\.\\s*'([^']+\\.php)'/", $src, $m, PREG_SET_ORDER)) continue;
    foreach ($m as $hit) {
        if (in_array(basename($hit[2]), $templates, true)) continue;
        $bad[] = str_replace($root.'/', '', $file).': '.$hit[0];
    }
}
if ($bad) {
    echo "FAIL - shared libraries must be loaded with require_once/include_once:\n  ".implode("\n  ", array_slice($bad, 0, 20))."\n";
    exit(1);
}
echo 'PASS - every shared library is loaded once ('.count($files)." files)\n";
echo "INCLUDE ONCE PASS\n";
