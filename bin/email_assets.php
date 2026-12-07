<?php
declare(strict_types=1);

/*
 * Builds the images Upward email uses into m/assets/email/ (the outputs are committed, so this runs only when a source
 * image changes):
 *   - sunburst-gold.png: the Upward sunburst from the site header (m/inc/header.php), 48x48, gold on transparent;
 *   - people-<name>.jpg: a 1200-wide JPG copy of each m/assets/people/*.webp (email apps do not all show WebP);
 *   - hero-group.jpg and xmas-trio.jpg: the same for the bottle group and the Christmas Trio.
 *
 * Needs PHP's GD with WebP. Run from the repository root: php bin/email_assets.php
 */

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
if (!function_exists('imagecreatetruecolor')) { fwrite(STDERR, "GD is not installed.\n"); exit(2); }

$root = dirname(__DIR__);
$out = $root.'/m/assets/email';
if (!is_dir($out) && !mkdir($out, 0775, true)) { fwrite(STDERR, "Could not create m/assets/email.\n"); exit(2); }

/* ---------- the sunburst: drawn 8 times larger, then scaled down so the edges are smooth ---------- */
function email_asset_sunburst(string $path): void
{
    $size = 48;
    $big = $size * 8;
    $unit = $big / 40;                       /* the header SVG's viewBox is 40 wide */
    $im = imagecreatetruecolor($big, $big);
    imagealphablending($im, false);
    imagefilledrectangle($im, 0, 0, $big - 1, $big - 1, imagecolorallocatealpha($im, 0, 0, 0, 127));
    imagealphablending($im, true);
    $gold = imagecolorallocate($im, 0xEC, 0xD2, 0x7A);
    $half = 1.8 / 2 * $unit;                 /* stroke-width 1.8, round caps */
    $c = 20 * $unit;
    for ($k = 0; $k < 12; $k++) {
        $a = deg2rad(30 * $k);
        $ends = [];
        foreach ([3.5, 9.0] as $y) {
            $dx = 0.0;
            $dy = ($y - 20) * $unit;
            $ends[] = [$c + $dx * cos($a) - $dy * sin($a), $c + $dx * sin($a) + $dy * cos($a)];
        }
        [$x1, $y1] = $ends[0];
        [$x2, $y2] = $ends[1];
        $len = hypot($x2 - $x1, $y2 - $y1);
        $nx = -($y2 - $y1) / $len * $half;
        $ny = ($x2 - $x1) / $len * $half;
        imagefilledpolygon($im, [
            (int)round($x1 + $nx), (int)round($y1 + $ny), (int)round($x2 + $nx), (int)round($y2 + $ny),
            (int)round($x2 - $nx), (int)round($y2 - $ny), (int)round($x1 - $nx), (int)round($y1 - $ny),
        ], $gold);
        imagefilledellipse($im, (int)round($x1), (int)round($y1), (int)round($half * 2), (int)round($half * 2), $gold);
        imagefilledellipse($im, (int)round($x2), (int)round($y2), (int)round($half * 2), (int)round($half * 2), $gold);
    }
    $r = 5.6 * $unit;
    imagefilledellipse($im, (int)round($c), (int)round($c), (int)round($r * 2), (int)round($r * 2), $gold);

    $small = imagecreatetruecolor($size, $size);
    imagealphablending($small, false);
    imagesavealpha($small, true);
    imagefilledrectangle($small, 0, 0, $size - 1, $size - 1, imagecolorallocatealpha($small, 0, 0, 0, 127));
    imagecopyresampled($small, $im, 0, 0, 0, 0, $size, $size, $big, $big);
    if (!imagepng($small, $path, 9)) throw new RuntimeException('could not write '.$path);
}

/* ---------- a JPG copy at most 1200 wide ---------- */
function email_asset_jpg(string $source, string $path): void
{
    if (!function_exists('imagecreatefromwebp')) throw new RuntimeException('this GD has no WebP support');
    $im = @imagecreatefromwebp($source);
    if (!$im) throw new RuntimeException('could not read '.$source);
    $w = imagesx($im);
    $h = imagesy($im);
    $tw = min(1200, $w);
    $th = (int)round($h * $tw / $w);
    $copy = imagecreatetruecolor($tw, $th);
    imagefilledrectangle($copy, 0, 0, $tw - 1, $th - 1, imagecolorallocate($copy, 0xFF, 0xFF, 0xFF));
    imagecopyresampled($copy, $im, 0, 0, 0, 0, $tw, $th, $w, $h);
    imageinterlace($copy, true);
    if (!imagejpeg($copy, $path, 80)) throw new RuntimeException('could not write '.$path);
}

$jobs = [];
foreach (glob($root.'/m/assets/people/*.webp') ?: [] as $file) {
    $jobs[$file] = $out.'/people-'.basename($file, '.webp').'.jpg';
}
foreach (['hero-group', 'xmas-trio'] as $name) {
    $found = glob($root.'/m/assets/*/'.$name.'.webp') ?: [];
    if ($found) $jobs[$found[0]] = $out.'/'.$name.'.jpg';
    else fwrite(STDERR, "missing: {$name}.webp\n");
}

$failed = 0;
try {
    email_asset_sunburst($out.'/sunburst-gold.png');
    echo "sunburst-gold.png\n";
} catch (Throwable $e) {
    $failed++;
    fwrite(STDERR, $e->getMessage()."\n");
}
foreach ($jobs as $source => $target) {
    try {
        email_asset_jpg($source, $target);
        echo basename($target), ' ', implode('x', getimagesize($target) ? array_slice(getimagesize($target), 0, 2) : [0, 0]), "\n";
    } catch (Throwable $e) {
        $failed++;
        fwrite(STDERR, $e->getMessage()."\n");
    }
}
exit($failed ? 1 : 0);
