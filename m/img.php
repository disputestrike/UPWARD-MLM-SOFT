<?php
/* Image proxy for legacy product photos saved with mangled 1-char extensions (.P/.n/.r ...).
   Apache mis-serves those as text/x-pascal; this serves them with the real, sniffed image type.
   Path-safe: basename() strips any directory traversal. */
$f = isset($_GET['f']) ? basename((string)$_GET['f']) : '';
$dir = rtrim((string)(getenv('UPLOAD_DIR') ?: ''), '/\\');
if ($dir === '' && !app_is_production()) $dir = sys_get_temp_dir().'/upward-product-images';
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
