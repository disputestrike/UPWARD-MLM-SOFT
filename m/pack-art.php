<?php
/*
 * The picture of a pack: every bottle that is in it, side by side.
 *
 * A pack used to show one supplied group photo of three bottles, whatever was in it, so the Premium Pack (six bottles)
 * showed three. This draws the picture from the pack's own contents: each bottle's own photo, once per bottle in the
 * pack, on a white ground. It follows the contents, so a pack edited in Admin > Products changes its picture with it.
 *
 *   /m/pack-art.php?id=<pack product id>&v=<stamp>[&w=160|320|480|720]
 *
 * w: a smaller copy of the 1000 px picture, for where it is drawn small (a shop card, a thumbnail, the bag): img_html()
 * offers the copies as a srcset (m/inc/images.php, PACK_ART_WIDTHS). Any other w is the full 1000 px picture.
 *
 * pphoto() builds the address (pack_art_url() in inc/packs.php); the stamp changes when the contents or a bottle photo
 * change, so the picture can be kept by browsers for a year. Drawn once and kept on disk. A pack that is not on sale,
 * has no contents, or whose bottles have no photo answers 404 and the page falls back to the group photo.
 */
require_once __DIR__.'/inc/lib.php';
require_once __DIR__.'/inc/packs.php';

$id = (int)($_GET['id'] ?? 0);
$pack = $id > 0 ? catalog_everything(static fn() => product($id)) : null;   /* an email opens its pictures from anywhere, so a pack of any country is drawn */
$files = ($pack && product_is_pack($pack)) ? pack_art_files($pack) : [];
if (!$files || !function_exists('imagecreatetruecolor') || !function_exists('imagecreatefromstring')) { http_response_code(404); exit; }

$stamp = pack_art_stamp($files);
$dir = rtrim(sys_get_temp_dir(), '/\\').'/upward-pack-art';
$cachedFull = $dir.'/pack-'.$id.'-'.$stamp.'.jpg';
$w = (int)($_GET['w'] ?? 0);
if (!in_array($w, PACK_ART_WIDTHS, true)) $w = 1000;
$cached = $w === 1000 ? $cachedFull : $dir.'/pack-'.$id.'-'.$stamp.'-'.$w.'.jpg';
$send = static function (string $bytes): void {
    header('Content-Type: image/jpeg');
    header('Content-Length: '.strlen($bytes));
    header('Cache-Control: public, max-age=31536000, immutable');
    header('X-Content-Type-Options: nosniff');
    echo $bytes;
    exit;
};
if (is_file($cached) && ($bytes = @file_get_contents($cached)) !== false && $bytes !== '') $send($bytes);
/* JPEG bytes of a picture, kept on disk under $path */
$keep = static function ($img, string $path) use ($dir): string {
    ob_start();
    imagejpeg($img, null, 88);
    $bytes = (string)ob_get_clean();
    if ($bytes !== '') { if (!is_dir($dir)) @mkdir($dir, 0775, true); @file_put_contents($path, $bytes, LOCK_EX); }
    return $bytes;
};
/* the smaller copy: the full picture resampled down to w (never up) */
$smaller = static function ($full) use ($w) {
    $out = imagecreatetruecolor($w, $w);
    imagecopyresampled($out, $full, 0, 0, 0, 0, $w, $w, imagesx($full), imagesy($full));
    return $out;
};
if ($w < 1000 && is_file($cachedFull) && ($full = @imagecreatefromstring((string)@file_get_contents($cachedFull)))) {
    $bytes = $keep($smaller($full), $cached);
    if ($bytes !== '') $send($bytes);
}

/* Where the bottle sits in its photo: the box around everything that is not the white ground. Read from a small copy
   so six photos are scanned in a few milliseconds. */
$bounds = static function ($img): array {
    $w = imagesx($img); $h = imagesy($img);
    $sw = 96; $sh = max(1, (int)round($h * $sw / max(1, $w)));
    $small = imagecreatetruecolor($sw, $sh);
    imagecopyresampled($small, $img, 0, 0, 0, 0, $sw, $sh, $w, $h);
    $x0 = $sw; $y0 = $sh; $x1 = -1; $y1 = -1;
    for ($y = 0; $y < $sh; $y++) {
        for ($x = 0; $x < $sw; $x++) {
            $c = imagecolorat($small, $x, $y);
            if ((($c >> 16) & 255) < 242 || (($c >> 8) & 255) < 242 || ($c & 255) < 242) {
                if ($x < $x0) $x0 = $x; if ($x > $x1) $x1 = $x; if ($y < $y0) $y0 = $y; if ($y > $y1) $y1 = $y;
            }
        }
    }
    if ($x1 < 0) return [0, 0, $w, $h];
    $fx = $w / $sw; $fy = $h / $sh;
    $left = max(0, (int)floor(($x0 - 1) * $fx)); $top = max(0, (int)floor(($y0 - 1) * $fy));
    $right = min($w, (int)ceil(($x1 + 2) * $fx)); $bottom = min($h, (int)ceil(($y1 + 2) * $fy));
    return [$left, $top, max(1, $right - $left), max(1, $bottom - $top)];
};

$n = count($files);
$cols = $n <= 3 ? $n : ($n === 4 ? 2 : ($n <= 6 ? 3 : ($n <= 8 ? 4 : 3)));
$rows = (int)ceil($n / $cols);
$size = 1000; $pad = 44; $gap = 18;
$cellW = (int)floor(($size - 2 * $pad - ($cols - 1) * $gap) / $cols);
$cellH = (int)floor(($size - 2 * $pad - ($rows - 1) * $gap) / $rows);
/* one row of bottles sits in the middle of the square rather than stretched to its full height */
if ($rows === 1) $cellH = min($cellH, (int)round($cellW * 1.9));
$canvas = imagecreatetruecolor($size, $size);
imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
$blockH = $rows * $cellH + ($rows - 1) * $gap;
$originY = (int)floor(($size - $blockH) / 2);
$drawn = 0;
foreach ($files as $i => $file) {
    $raw = @file_get_contents($file); $src = ($raw !== false && $raw !== '') ? @imagecreatefromstring($raw) : false;
    if (!$src) continue;
    [$bx, $by, $bw, $bh] = $bounds($src);
    $row = intdiv($i, $cols); $col = $i % $cols;
    $inRow = min($cols, $n - $row * $cols);                                        /* a short last row is centred */
    $rowW = $inRow * $cellW + ($inRow - 1) * $gap;
    $cellX = (int)floor(($size - $rowW) / 2) + $col * ($cellW + $gap);
    $cellY = $originY + $row * ($cellH + $gap);
    $scale = min($cellW / $bw, $cellH / $bh);
    $dw = max(1, (int)round($bw * $scale)); $dh = max(1, (int)round($bh * $scale));
    imagecopyresampled($canvas, $src, $cellX + intdiv($cellW - $dw, 2), $cellY + ($cellH - $dh), $bx, $by, $dw, $dh, $bw, $bh);   /* bottles stand on one line */
    $drawn++;
}
if ($drawn === 0) { http_response_code(404); exit; }
$bytes = $keep($canvas, $cachedFull);
if ($bytes !== '' && $w < 1000) $bytes = $keep($smaller($canvas), $cached);
if ($bytes === '') { http_response_code(404); exit; }
$send($bytes);
