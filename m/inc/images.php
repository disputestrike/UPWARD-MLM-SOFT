<?php
/*
 * Pictures at the size they are shown (mobile build, 2026-12-06).
 *
 * tools/build_image_ladders.py writes sized WebP copies of the product photos, packs, Supplement Facts, flyers,
 * ingredient photos and the Christmas Trio scene into m/assets/d/, with m/assets/d/manifest.json listing every copy's
 * width and height. img_html() turns a picture's address into a <picture>: the WebP copies as a srcset the browser
 * picks from (a 3x phone gets a larger file than a desktop thumbnail, never one larger than the original), the
 * original JPEG for a browser without WebP, width and height so the page does not jump while it loads, and lazy
 * loading for everything but the first picture of the page. Production PHP cannot write WebP (its GD has none), so
 * nothing here makes a picture; an address the manifest does not know (an upload, pack-art.php, the drawn label) is
 * printed as a plain <img> exactly as before.
 *
 * Kinds of copy (the manifest's "v"): full (the whole picture), tight (a bottle cropped to the bottle, for boxes the
 * bottle should fill), thumb (a square 160/320 px thumbnail), square (the Trio scene cropped round its bottles).
 */

/* The smaller copies m/pack-art.php draws of a pack's 1000 px picture (?w=) */
if (!defined('PACK_ART_WIDTHS')) define('PACK_ART_WIDTHS', [160, 320, 480, 720]);

/* The manifest's pictures, keyed by their path under m/assets/ ('products/pressbalance.jpg'). Read once a request. */
function img_manifest(): array
{
    static $images = null;
    if ($images === null) {
        $file = dirname(__DIR__).'/assets/d/manifest.json';
        $json = is_file($file) ? json_decode((string)@file_get_contents($file), true) : null;
        $images = is_array($json) && is_array($json['images'] ?? null) ? $json['images'] : [];
    }
    return $images;
}

/* '/m/assets/products/pressbalance.jpg?v=123' -> 'products/pressbalance.jpg'; '' for any other address. */
function img_key(string $url): string
{
    if (strncmp($url, '/m/assets/', 10) !== 0) return '';
    $path = substr($url, 10);
    $q = strpos($path, '?');
    return $q === false ? $path : substr($path, 0, $q);
}

/* One kind of copy of a picture, or null when the manifest has none (a kind the picture lacks falls back to full). */
function img_variant(string $url, string $kind = 'full'): ?array
{
    $key = img_key($url);
    if ($key === '') return null;
    $entry = img_manifest()[$key] ?? null;
    if (!is_array($entry)) return null;
    $v = $entry['v'][$kind] ?? ($entry['v']['full'] ?? null);
    return is_array($v) && !empty($v['webp']) ? $v : null;
}

/* The address of one copy, with the stamp that lets browsers keep it for a year (.htaccess). */
function img_copy_url(array $copy): string
{
    return '/m/assets/'.$copy['f'].'?v='.$copy['v'];
}

/* "a.webp 160w, b.webp 320w" for a kind of copy. */
function img_srcset(array $variant): string
{
    return implode(', ', array_map(static fn(array $c): string => img_copy_url($c).' '.(int)$c['w'].'w', $variant['webp']));
}

/* The largest copy (the enlarged view opens it). */
function img_largest(array $variant): string
{
    $copies = $variant['webp'];
    return img_copy_url($copies[count($copies) - 1]);
}

/*
 * A picture. $o:
 *   alt, class, id      as on <img>
 *   kind                full | tight | thumb | square (default full)
 *   sizes               how wide the picture is drawn, as the sizes attribute (default 100vw)
 *   priority            true for the page's main picture: loaded first (fetchpriority high), never lazily
 *   width, height       for an address the manifest does not know
 *   attrs               more attributes for <img>, name => value (data-zoom and the like)
 *   phone               ['kind' => ..., 'sizes' => ..., 'media' => ...]: another kind of copy for small screens, first in
 *                       the <picture> (the Ingredients page draws its photos as 64 px squares on a phone: the square
 *                       thumbnails there, the 4:3 copies elsewhere)
 */
function img_html(string $url, array $o = []): string
{
    $e = static fn($s): string => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    /* a pack's picture is drawn by m/pack-art.php from the pack's contents, so it has no copies on disk: pack-art.php
       draws the smaller JPEG copies itself (&w=), offered here as a srcset (a 171 px shop card took the 1000 px file) */
    if (empty($o['_plain']) && preg_match('~^/m/pack-art\.php\?[^#]*$~', $url) && strpos($url, '&w=') === false) {
        $plain = img_html($url, ['_plain' => true] + $o);
        $set = implode(', ', array_merge(array_map(static fn(int $w): string => $url.'&w='.$w.' '.$w.'w', PACK_ART_WIDTHS), [$url.' 1000w']));
        return '<picture class="upw-pic"><source srcset="'.$e($set).'" sizes="'.$e((string)($o['sizes'] ?? '100vw')).'">'.$plain.'</picture>';
    }
    $variant = $url !== '' ? img_variant($url, (string)($o['kind'] ?? 'full')) : null;
    $priority = !empty($o['priority']);
    $attrs = ['src' => $url, 'alt' => (string)($o['alt'] ?? '')];
    if (!empty($o['id'])) $attrs['id'] = (string)$o['id'];
    if (!empty($o['class'])) $attrs['class'] = (string)$o['class'];
    if ($variant) {
        $attrs['src'] = !empty($variant['jpg']) ? img_copy_url($variant['jpg']) : $url;   /* a browser without WebP */
        $attrs['width'] = (int)$variant['w'];
        $attrs['height'] = (int)$variant['h'];
    } elseif (!empty($o['width']) && !empty($o['height'])) {
        $attrs['width'] = (int)$o['width'];
        $attrs['height'] = (int)$o['height'];
    }
    if ($priority) { $attrs['fetchpriority'] = 'high'; $attrs['loading'] = 'eager'; }
    else { $attrs['loading'] = 'lazy'; $attrs['decoding'] = 'async'; }
    foreach ((array)($o['attrs'] ?? []) as $name => $value) if ($value !== null && $value !== '') $attrs[(string)$name] = (string)$value;
    $img = '<img';
    foreach ($attrs as $name => $value) $img .= ' '.$name.'="'.$e($value).'"';
    $img .= '>';
    if (!$variant) return $img;
    $sizes = (string)($o['sizes'] ?? '100vw');
    $phone = '';
    if (is_array($o['phone'] ?? null)) {
        $pv = img_variant($url, (string)($o['phone']['kind'] ?? 'thumb'));
        if ($pv && $pv !== $variant) $phone = '<source media="'.$e($o['phone']['media'] ?? '(max-width: 600px)').'" type="image/webp" srcset="'.$e(img_srcset($pv)).'" sizes="'.$e($o['phone']['sizes'] ?? '100vw').'">';
    }
    return '<picture class="upw-pic">'.$phone.'<source type="image/webp" srcset="'.$e(img_srcset($variant)).'" sizes="'.$e($sizes).'">'.$img.'</picture>';
}
