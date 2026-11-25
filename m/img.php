<?php
/* Image proxy for legacy product photos saved with mangled 1-char extensions (.P/.n/.r ...).
   Apache mis-serves those as text/x-pascal; this serves them with the real, sniffed image type.
   Path-safe: basename() strips any directory traversal. */
$f = isset($_GET['f']) ? basename((string)$_GET['f']) : '';
$dir = rtrim((string)(getenv('UPLOAD_DIR') ?: ''), '/\\');
/* This file only serves pictures, so it does not load the site library (which would start a session and open the
   database for every photo). It used to call the library's app_is_production() without loading it, a fatal error
   whenever UPLOAD_DIR was empty (go-live audit 2026-11-12, #119). The same rule as app_env() in inc/lib.php, read here:
   anything but local, development or test is production. */
$imgEnvIsProduction = !in_array(strtolower(trim((string)(getenv('APP_ENV') ?: 'production'))), ['local', 'development', 'test'], true);
if ($dir === '' && !$imgEnvIsProduction) $dir = sys_get_temp_dir().'/upward-product-images';
$path = $dir === '' ? '' : $dir.'/'.$f;
if ($f === '' || !is_file($path)) { http_response_code(404); exit; }

$mime = 'image/jpeg';
if (function_exists('finfo_open')) {
  $fi = finfo_open(FILEINFO_MIME_TYPE); $m = finfo_file($fi, $path); finfo_close($fi);
  if ($m && strpos($m, 'image/') === 0) $mime = $m;
} else {
  $sz = @getimagesize($path); if ($sz && !empty($sz['mime'])) $mime = $sz['mime'];
}
header('Content-Type: '.$mime);
header('Cache-Control: public, max-age=2592000');
header('Content-Length: '.filesize($path));
header('X-Content-Type-Options: nosniff');
readfile($path);
