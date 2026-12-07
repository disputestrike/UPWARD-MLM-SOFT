<?php
declare(strict_types=1);

/*
 * Ingredient pictures. A photo in m/assets/ingredients/<key>.webp wins when it exists; until then every
 * ingredient gets a drawn mark from a small family of motifs (bulb, flower, leaf, root, berry, seed, bark,
 * mineral, sun, capsule, molecule, drop, algae, mushroom, sprout, citrus, walnut, apple, probiotic), in the
 * brand's gold line on a sand disc, so the guide reads as one set rather than a pile of stock photos.
 */

function ingredient_motif(string $key): string
{
    static $map = [
        'bulb' => ['aged-garlic', 'garlic-powder'],
        'flower' => ['hibiscus', 'saffron', 'safflower', 'echinacea'],
        'leaf' => ['olive-leaf', 'white-mulberry', 'gymnema', 'moringa', 'nettle', 'dandelion', 'corn-silk', 'cats-whiskers', 'green-tea', 'gotu-kola', 'l-theanine', 'wheat-grass'],
        'root' => ['beetroot', 'dihydroberberine', 'ginger', 'korean-red-ginseng', 'maca', 'tongkat-ali', 'ashwagandha', 'rhubarb', 'licorice', 'yam', 'astragalus', 'knotweed', 'turmeric', 'japanese-grape'],
        'berry' => ['cranberry', 'blueberry', 'pomegranate', 'grape-seed', 'schisandra', 'garcinia', 'resveratrol', 'quercetin', 'fruit-veg-blend'],
        'seed' => ['pumpkin-seed', 'pine-seed', 'black-pepper', 'fennel', 'psyllium', 'lecithin'],
        'bark' => ['cascara-sagrada', 'buckthorn', 'pine-bark'],
        'mineral' => ['zinc', 'selenium', 'chromium', 'boron', 'copper', 'manganese', 'magnesium', 'calcium', 'potassium', 'phosphorus', 'peat'],
        'sun' => ['vitamin-d3'],
        'capsule' => ['vitamin-a', 'vitamin-c', 'vitamin-e', 'vitamin-b6', 'methylcobalamin', 'folate', 'thiamin', 'riboflavin', 'niacin', 'biotin', 'pantothenic-acid', 'benfotiamine', 'paba'],
        'molecule' => ['coq10', 'nmn', 'glutathione', 'nac', 'alpha-lipoic-acid', 'inositol', 'choline', 'l-carnitine', 'l-glutamine', 'superoxide-dismutase', 'octacosanol', 'citrus-bioflavonoids'],
        'drop' => ['mct', 'cla', 'gla'],
        'algae' => ['spirulina', 'blue-green-algae', 'kelp', 'bladderwrack', 'nori', 'chlorophyll'],
        'mushroom' => ['cordyceps', 'beta-glucan'],
        'sprout' => ['sulforaphane', 'oat', 'horsetail'],
        'citrus' => ['citrus-bergamot'],
        'walnut' => ['black-walnut'],
        'apple' => ['apple-pectin', 'aloe-vera'],
        'probiotic' => ['acidophilus', 'enzymes-probiotic'],
    ];
    static $byKey = null;
    if ($byKey === null) { $byKey = []; foreach ($map as $motif => $keys) foreach ($keys as $k) $byKey[$k] = $motif; }
    return $byKey[$key] ?? 'leaf';
}

/* The inner drawing of each motif on a 64 x 64 grid; stroke and fill come from CSS. */
function ingredient_motif_svg(string $motif): string
{
    static $m = [
        'bulb' => '<path d="M32 15c-4 7-13 10-13 20a13 13 0 0 0 26 0c0-10-9-13-13-20z"/><path d="M32 15V8M27 31c2 5 2 10 0 15M37 31c-2 5-2 10 0 15M32 33v14"/>',
        'flower' => '<g><path d="M32 32c-1-9 3-15 0-20-3 5 1 11 0 20z"/><path d="M32 32c-1-9 3-15 0-20-3 5 1 11 0 20z" transform="rotate(72 32 32)"/><path d="M32 32c-1-9 3-15 0-20-3 5 1 11 0 20z" transform="rotate(144 32 32)"/><path d="M32 32c-1-9 3-15 0-20-3 5 1 11 0 20z" transform="rotate(216 32 32)"/><path d="M32 32c-1-9 3-15 0-20-3 5 1 11 0 20z" transform="rotate(288 32 32)"/><circle cx="32" cy="32" r="4"/><path d="M32 36v16"/></g>',
        'leaf' => '<path d="M15 49C15 30 30 15 49 15c0 19-15 34-34 34z"/><path d="M15 49 49 15M23 41c4-2 8-2 12-4"/>',
        'root' => '<path d="M32 16c7 0 12 5 12 12 0 11-7 18-12 26-5-8-12-15-12-26 0-7 5-12 12-12z"/><path d="M32 16c0-4 3-7 7-8M32 16c0-4-3-7-7-8M21 36l-6 3M43 36l6 3M32 24v20"/>',
        'berry' => '<circle cx="26" cy="38" r="8"/><circle cx="40" cy="38" r="8"/><circle cx="33" cy="48" r="7"/><path d="M33 30v-8M33 22c5-5 11-4 14 1-5 3-10 2-14-1z"/>',
        'seed' => '<path d="M32 13c10 8 14 18 14 26a14 14 0 0 1-28 0c0-8 4-18 14-26z"/><path d="M32 20v26M26 32c2 2 4 2 6 2s4 0 6-2"/>',
        'bark' => '<path d="M18 20c5-3 10-3 14 0s9 3 14 0v24c-5 3-10 3-14 0s-9-3-14 0z"/><path d="M24 28v10M32 29v10M40 28v10"/>',
        'mineral' => '<path d="M32 12l14 12-6 28H24l-6-28z"/><path d="M32 12v40M18 24h28M24 52l8-28 8 28"/>',
        'sun' => '<circle cx="32" cy="32" r="9"/><path d="M32 11v6M32 47v6M11 32h6M47 32h6M17 17l4 4M43 43l4 4M47 17l-4 4M21 43l-4 4"/>',
        'capsule' => '<path d="M21 43 43 21a7.5 7.5 0 0 1 10.6 10.6L31.6 53.6A7.5 7.5 0 0 1 21 43z"/><path d="M32 32l10.6 10.6M26 48l4-4"/>',
        'molecule' => '<path d="M32 18l12 7v14l-12 7-12-7V25z"/><path d="M32 18v14l12 7M32 32l-12 7"/><circle cx="32" cy="18" r="2.6"/><circle cx="44" cy="25" r="2.6"/><circle cx="44" cy="39" r="2.6"/><circle cx="32" cy="46" r="2.6"/><circle cx="20" cy="39" r="2.6"/><circle cx="20" cy="25" r="2.6"/>',
        'drop' => '<path d="M32 12c8 11 14 19 14 27a14 14 0 0 1-28 0c0-8 6-16 14-27z"/><path d="M25 40a7 7 0 0 0 5 6"/>',
        'algae' => '<path d="M22 53c-1-14 4-22 2-37M32 53c0-14 3-22 0-39M42 53c1-14-4-22-2-37"/><circle cx="24" cy="26" r="2.5"/><circle cx="41" cy="30" r="2.5"/><circle cx="31" cy="40" r="2.5"/>',
        'mushroom' => '<path d="M14 31c0-10 8-17 18-17s18 7 18 17H14z"/><path d="M26 31h12l-2 21h-8zM22 24h4M38 22h4"/>',
        'sprout' => '<path d="M32 53V31"/><path d="M32 31c-10 0-15-6-15-13 8 0 15 5 15 13zM32 31c10 0 15-6 15-13-8 0-15 5-15 13z"/>',
        'citrus' => '<circle cx="32" cy="32" r="18"/><circle cx="32" cy="32" r="4"/><path d="M32 14v14M32 36v14M14 32h14M36 32h14M19 19l10 10M35 35l10 10M45 19 35 29M29 35 19 45"/>',
        'walnut' => '<circle cx="32" cy="32" r="17"/><path d="M32 15v34M23 23c5 4 5 14 0 18M41 23c-5 4-5 14 0 18"/>',
        'apple' => '<path d="M32 23c-8-7-17 0-17 10 0 9 8 19 17 19s17-10 17-19c0-10-9-17-17-10z"/><path d="M32 23c0-4 2-8 7-9M32 23c-3-3-7-3-10-1"/>',
        'probiotic' => '<rect x="14" y="24" width="24" height="12" rx="6"/><rect x="30" y="38" width="20" height="10" rx="5"/><circle cx="46" cy="22" r="4"/><path d="M20 30h12M36 43h8"/>',
    ];
    return $m[$motif] ?? $m['leaf'];
}

/* The photograph of one ingredient, or '' until it has been added. */
function ingredient_photo(string $key): string
{
    foreach (['webp', 'jpg'] as $ext) {   /* a .webp wins; photographs fetched from Wikimedia Commons are .jpg */
        $file = __DIR__.'/../assets/ingredients/'.$key.'.'.$ext;
        if (is_file($file)) return '/m/assets/ingredients/'.$key.'.'.$ext.'?v='.(int)@filemtime($file);
    }
    return '';
}

/* The wide picture for a card: the photograph when it exists (4:3, edge to edge), else the drawn mark in a tinted field. */
function ingredient_card_picture_html(string $key, string $alt, string $cls = 'ic-photo', bool $phoneThumb = false): string
{
    $u = ingredient_photo($key);
    /* sized copies (m/inc/images.php): a 356 px card on a phone gets the 720 px WebP, a desktop card (338-382 px) at 1x
       the 400 px one;
       $phoneThumb: the Ingredients page draws each photo as a 64 px square on a phone (a row per ingredient), so a phone
       gets the 160 or 240 px square thumbnail there */
    if ($u !== '' && function_exists('img_html')) return '<div class="'.$cls.'">'.img_html($u, ['alt' => $alt, 'sizes' => '(min-width: 1100px) 384px, (min-width: 700px) 45vw, calc(100vw - 34px)', 'width' => 720, 'height' => 540,
        'phone' => $phoneThumb ? ['kind' => 'thumb', 'sizes' => '64px', 'media' => '(max-width: 600px)'] : null]).'</div>';
    if ($u !== '') return '<div class="'.$cls.'"><img src="'.htmlspecialchars($u, ENT_QUOTES, 'UTF-8').'" alt="'.htmlspecialchars($alt, ENT_QUOTES, 'UTF-8').'" width="720" height="540" loading="lazy"></div>';
    return '<div class="'.$cls.' is-mark is-'.ingredient_motif($key).'">'.ingredient_icon_html($key, $alt, 72).'</div>';
}

/* The picture for one ingredient: the photo when it exists, the drawn mark otherwise. */
function ingredient_icon_html(string $key, string $alt = '', int $size = 64): string
{
    $photo = ingredient_photo($key);
    if ($photo !== '' && function_exists('img_html')) {   /* a 160 or 240 px square thumbnail, not the 720 px photo (Learn showed 38 of them at 44 px) */
        return '<span class="ing-ic is-photo">'.img_html($photo, ['kind' => 'thumb', 'alt' => $alt, 'sizes' => $size.'px', 'width' => $size, 'height' => $size]).'</span>';
    }
    if ($photo !== '') {
        return '<span class="ing-ic is-photo"><img src="'.htmlspecialchars($photo, ENT_QUOTES, 'UTF-8').'" alt="'.htmlspecialchars($alt, ENT_QUOTES, 'UTF-8').'" width="'.$size.'" height="'.$size.'" loading="lazy"></span>';
    }
    $motif = ingredient_motif($key);
    return '<span class="ing-ic is-'.$motif.'" aria-hidden="true"><svg viewBox="0 0 64 64" width="'.$size.'" height="'.$size.'" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">'.ingredient_motif_svg($motif).'</svg></span>';
}

/* The photographs' authors and licences (m/assets/ingredients/credits.json, written by tools/fetch_ingredient_photos.php).
   Creative Commons licences require this credit wherever the photos are shown; it is printed once, on the Ingredients page. */
function ingredient_photo_credits_html(): string
{
    $file = __DIR__.'/../assets/ingredients/credits.json';
    $all = is_file($file) ? (array)json_decode((string)file_get_contents($file), true) : [];
    $e = static fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    $rows = '';
    foreach ($all as $key => $c) {
        if (ingredient_photo((string)$key) === '' || empty($c['source'])) continue;
        $entry = function_exists('ingredient_entry') ? ingredient_entry((string)$key) : null;
        $licence = !empty($c['licence_url']) ? '<a href="'.$e($c['licence_url']).'" rel="noopener nofollow license" target="_blank">'.$e($c['licence']).'</a>' : $e($c['licence']);
        $rows .= '<li><b>'.$e($entry['name'] ?? $key).':</b> <a href="'.$e($c['source']).'" rel="noopener nofollow" target="_blank">'.$e($c['title']).'</a>, by '.$e($c['author']).', '.$licence.'. Cropped and resized.</li>';
    }
    if ($rows === '') return '';
    return '<details class="ig-item ing-credits"><summary><span>Photo credits</span></summary><div class="ig-body"><p>Ingredient photographs are from Wikimedia Commons, used under the licenses shown. A vitamin, mineral or other compound is pictured by a food that supplies it.</p><ul>'.$rows.'</ul></div></details>';
}
