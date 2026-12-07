<?php
declare(strict_types=1);

/*
 * The sized pictures (mobile build, 2026-12-06): m/assets/d/ and its manifest, written by tools/build_image_ladders.py,
 * and img_html() in m/inc/images.php, which prints them. No database and no GD: getimagesize() reads WebP and JPEG
 * sizes by itself (production GD cannot write WebP, which is why the copies are built locally and committed).
 *
 * Fails when: a file the manifest names is missing or not the size it says; a copy is wider than its source (nothing
 * may ever be enlarged); a source changed after the build (the copies would show the old picture); img_html() stops
 * printing srcset, sizes, width and height, or loads the page's main picture lazily; the product gallery shows
 * ingredient photos among its thumbnails again; the enlarged view opens the small copy instead of the largest.
 */

$root = dirname(__DIR__);
$fails = 0;
function il2(string $name, bool $ok, string $detail = ''): void { global $fails; echo ($ok ? 'PASS' : 'FAIL').' - '.$name.($ok || $detail === '' ? '' : ' ['.$detail.']')."\n"; if (!$ok) $fails++; }

require_once $root.'/m/inc/images.php';
$assets = $root.'/m/assets/';
$json = json_decode((string)@file_get_contents($assets.'d/manifest.json'), true);
$images = is_array($json['images'] ?? null) ? $json['images'] : [];
il2('the manifest lists the product photos, packs, facts, flyers, ingredient photos and the Trio scene ('.count($images).')', count($images) >= 130
    && isset($images['products/pressbalance.jpg']['v']['tight'], $images['products/pressbalance-facts.jpg']['v']['thumb'], $images['products/cellifeiq-info.jpg']['v']['full'], $images['products/xmas-trio.webp']['v']['square']));

$missing = []; $wrongSize = []; $enlarged = []; $stale = []; $files = 0;
foreach ($images as $key => $entry) {
    if (!is_file($assets.$key)) { $missing[] = $key; continue; }
    if (md5_file($assets.$key) !== ($entry['md5'] ?? '')) $stale[] = $key;
    foreach ((array)($entry['v'] ?? []) as $kind => $variant) {
        if ($kind === 'full' && (int)$variant['w'] > (int)$entry['w']) $enlarged[] = $key.' full';
        $copies = (array)($variant['webp'] ?? []);
        if (!empty($variant['jpg'])) $copies[] = $variant['jpg'];
        foreach ($copies as $c) {
            $files++;
            $size = @getimagesize($assets.$c['f']);
            if (!$size) { $missing[] = $c['f']; continue; }
            if ($size[0] !== (int)$c['w'] || $size[1] !== (int)$c['h']) $wrongSize[] = $c['f'].' is '.$size[0].'x'.$size[1];
            if ((int)$c['w'] > (int)$variant['w']) $enlarged[] = $c['f'];
            if (!preg_match('/^\d+$/', (string)$c['v'])) $stale[] = $c['f'].' has no numeric stamp';
        }
    }
}
il2('every copy the manifest names is on disk ('.$files.' files)', $files >= 550 && !$missing, implode(', ', array_slice($missing, 0, 5)));
il2('every copy is the size the manifest says', !$wrongSize, implode(', ', array_slice($wrongSize, 0, 5)));
il2('no copy is wider than what it was made from (nothing is enlarged)', !$enlarged, implode(', ', array_slice($enlarged, 0, 5)));
il2('no source changed after the build (re-run tools/build_image_ladders.py)', !$stale, implode(', ', array_slice($stale, 0, 5)));
$stray = [];
$named = [];
foreach ($images as $entry) foreach ((array)$entry['v'] as $variant) { foreach ((array)$variant['webp'] as $c) $named[$c['f']] = true; if (!empty($variant['jpg'])) $named[$variant['jpg']['f']] = true; }
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($assets.'d', FilesystemIterator::SKIP_DOTS)) as $f) {
    $rel = 'd/'.strtr(substr($f->getPathname(), strlen($assets.'d') + 1), DIRECTORY_SEPARATOR, '/');
    if ($rel !== 'd/manifest.json' && !isset($named[$rel])) $stray[] = $rel;
}
il2('m/assets/d holds nothing the manifest does not name', !$stray, implode(', ', array_slice($stray, 0, 5)));
$bottle = $images['products/pressbalance.jpg']['v']['tight'] ?? null;
il2('a bottle crop keeps the bottle whole with a margin (bottle 85-92% of the crop height)', $bottle && $bottle['fill'] >= 0.85 && $bottle['fill'] <= 0.92 && $bottle['h'] <= 800, json_encode($bottle['fill'] ?? null));

/* img_html() */
$h = img_html('/m/assets/products/pressbalance.jpg?v=1', ['kind' => 'tight', 'alt' => 'PressBalance', 'sizes' => '50vw', 'class' => 'ph']);
il2('a known picture is a <picture> with WebP sizes, sizes, the JPEG for old browsers, width and height', strpos($h, '<picture class="upw-pic"><source type="image/webp" srcset="/m/assets/d/products/pressbalance-tight-') === 0
    && preg_match('/ \d+w, /', $h) && strpos($h, 'sizes="50vw"') !== false && strpos($h, 'src="/m/assets/d/products/pressbalance-tight.jpg?v=') !== false
    && preg_match('/width="\d+" height="\d+"/', $h) && strpos($h, 'alt="PressBalance"') !== false && strpos($h, 'class="ph"') !== false, $h);
il2('it loads lazily and decodes off the main thread', strpos($h, 'loading="lazy"') !== false && strpos($h, 'decoding="async"') !== false);
$lead = img_html('/m/assets/products/pressbalance.jpg', ['kind' => 'tight', 'priority' => true]);
il2('the main picture of a page loads first and never lazily', strpos($lead, 'fetchpriority="high"') !== false && strpos($lead, 'loading="lazy"') === false);
$plain = img_html('/m/uploads/upw_test.jpg', ['alt' => 'Upload', 'width' => 1000, 'height' => 1000]);
il2('an address the manifest does not know (an upload) is a plain <img> as before', strpos($plain, '<img src="/m/uploads/upw_test.jpg"') === 0 && strpos($plain, 'srcset') === false && strpos($plain, 'width="1000"') !== false);
$packPic = img_html('/m/pack-art.php?id=9201&v=abc', ['alt' => 'Pack', 'width' => 1000, 'height' => 1000, 'sizes' => '39vw']);
il2('a pack picture offers the smaller JPEG copies pack-art.php draws (&w=), the 1000 px picture last, and keeps the 1000 px <img>',
    strpos($packPic, '<picture class="upw-pic"><source srcset="/m/pack-art.php?id=9201&amp;v=abc&amp;w=160 160w, ') === 0
    && strpos($packPic, '&amp;w=720 720w, /m/pack-art.php?id=9201&amp;v=abc 1000w" sizes="39vw">') !== false && strpos($packPic, 'type="image/webp"') === false
    && strpos($packPic, '<img src="/m/pack-art.php?id=9201&amp;v=abc" alt="Pack" width="1000" height="1000"') !== false && substr_count($packPic, '<picture') === 1, $packPic);
il2('a pack copy asked for by width is not offered copies of its own', strpos(img_html('/m/pack-art.php?id=9201&v=abc&w=320', ['width' => 320, 'height' => 320]), '<img ') === 0);
il2('no srcset offers a copy larger than the largest one on disk', strpos(img_srcset(img_variant('/m/assets/products/pressbalance.jpg', 'full') ?? ['webp' => []]), ' 800w') !== false
    && strpos(img_srcset(img_variant('/m/assets/products/pressbalance.jpg', 'full') ?? ['webp' => []]), ' 1200w') === false);

/* where it is used */
$product = (string)file_get_contents($root.'/m/product.php');
il2('the product gallery prints its pictures through img_html() and its thumbnails are product photos only', strpos($product, "'id' => 'galMain'") !== false && strpos($product, "'kind' => 'thumb'") !== false
    && strpos($product, 'is-ing') === false && strpos($product, "ingredient_photo((string)\$__ge['key'])") === false);
$lib = (string)file_get_contents($root.'/m/inc/lib.php');
il2('product cards, the bag and the Learn and ingredient pictures use the sized copies', strpos($lib, "img_html(\$ph,['kind'=>'tight'") !== false
    && strpos((string)file_get_contents($root.'/m/cart.php'), "img_html(\$img, ['kind' => 'tight'") !== false
    && strpos((string)file_get_contents($root.'/m/inc/drawer.php'), "img_html(\$img, ['kind' => 'tight'") !== false
    && strpos((string)file_get_contents($root.'/m/inc/ingredient_icons.php'), "'kind' => 'thumb'") !== false
    && substr_count((string)file_get_contents($root.'/m/learn.php'), 'img_html(') >= 3);
il2('the shop\'s bottle-by-bottle cards and the bag\'s "Add to your order" strip use the sized copies, not the 800 px photo',
    strpos((string)file_get_contents($root.'/m/inc/line_cards.php'), '<a class="sd-feat-pic" href="/m/product.php?id=\'.$id.\'">\'.img_html(pphoto($row)') !== false
    && strpos((string)file_get_contents($root.'/m/inc/offers.php'), '<a class="upsell-pic cover" href="/m/product.php?id=\'.$id.\'">\'.img_html(pphoto($p), [\'kind\' => \'thumb\'') !== false);
$footer = (string)file_get_contents($root.'/m/inc/footer.php');
il2('the enlarged view opens the largest copy, and the flyer and facts at full size', strpos($footer, "z.getAttribute('data-zoom')||z.currentSrc||z.src") !== false && strpos($footer, "data-detail") !== false);
il2('lib.php loads images.php', strpos($lib, "require_once __DIR__.'/images.php';") !== false);
$css = (string)file_get_contents($root.'/m/inc/upward.css');
il2('the <picture> wrapper takes no box and its <source> takes no grid cell (the bag upsell row once lost its first column to it)',
    strpos($css, '.upw-pic{display:contents}') !== false && strpos($css, '.upw-pic>source{display:none}') !== false);

echo $fails === 0 ? "\nIMAGE LADDERS PASS\n" : "\n{$fails} IMAGE LADDER FAILURE(S)\n";
exit($fails === 0 ? 0 : 1);
