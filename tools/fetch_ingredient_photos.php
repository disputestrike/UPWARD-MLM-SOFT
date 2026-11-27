<?php
declare(strict_types=1);

/*
 * Real photographs for the ingredient guide, from Wikimedia Commons.
 *
 * For each ingredient this searches Commons for a photograph of the plant, food or raw material (the search words are
 * in $queries below), keeps only freely licensed JPEGs (public domain, CC0, CC BY, CC BY-SA), crops the pick to 4:3 and
 * saves it as m/assets/ingredients/<key>.jpg, where the site already looks. The author, licence and source page of
 * every photo are written to m/assets/ingredients/credits.json and printed on the Ingredients page: the licences
 * require that credit.
 *
 *   php tools/fetch_ingredient_photos.php                    every ingredient without a photo
 *   php tools/fetch_ingredient_photos.php --only=maca,nmn    just these (replaces what is there)
 *   php tools/fetch_ingredient_photos.php --pick=maca:3      take the 3rd candidate for an ingredient
 *   php tools/fetch_ingredient_photos.php --query="maca:Lepidium meyenii roots"   search with other words
 *   php tools/fetch_ingredient_photos.php --sheets=/tmp/sheets   contact sheets of what is saved, to look them over
 *
 * A vitamin, mineral or other compound has no plant to photograph, so it is pictured by a food that supplies it.
 */

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = is_dir(dirname(__DIR__).'/m') ? dirname(__DIR__) : '/var/www/html';
require_once $root.'/m/inc/facts.php';
$dir = $root.'/m/assets/ingredients';
if (!is_dir($dir) && !mkdir($dir, 0775, true)) { fwrite(STDERR, "Could not create {$dir}\n"); exit(3); }
$creditsFile = $dir.'/credits.json';
$credits = is_file($creditsFile) ? (array)json_decode((string)file_get_contents($creditsFile), true) : [];

$queries = [
    'nattokinase' => 'natto fermented soybeans', 'aged-garlic' => 'garlic bulbs', 'garlic-powder' => 'garlic cloves peeled', 'citrus-bergamot' => 'Citrus bergamia fruit',
    'coq10' => 'softgel capsules', 'hibiscus' => 'Hibiscus sabdariffa calyces', 'olive-leaf' => 'olive branch leaves', 'beetroot' => 'beetroot', 'l-theanine' => 'Camellia sinensis tea leaves',
    'dihydroberberine' => 'Berberis vulgaris berries', 'gymnema' => 'Gymnema sylvestre', 'alpha-lipoic-acid' => 'spinach leaves', 'benfotiamine' => 'whole grain cereals', 'white-mulberry' => 'Morus alba leaves',
    'chromium' => 'broccoli', 'vitamin-d3' => 'salmon fillet', 'mct' => 'coconut halves', 'l-carnitine' => 'dietary supplement capsules', 'garcinia' => 'Garcinia gummi-gutta fruit', 'cla' => 'safflower oil',
    'gla' => 'Oenothera biennis flower', 'bladderwrack' => 'Fucus vesiculosus', 'inositol' => 'citrus fruits assorted', 'turmeric' => 'turmeric rhizome powder', 'choline' => 'chicken eggs', 'vitamin-b6' => 'chickpeas',
    'vitamin-c' => 'oranges fruit', 'glutathione' => 'asparagus spears', 'nac' => 'white powder spoon', 'nmn' => 'edamame', 'superoxide-dismutase' => 'cantaloupe melon', 'sulforaphane' => 'broccoli sprouts',
    'resveratrol' => 'red grapes', 'quercetin' => 'red onions', 'cordyceps' => 'Cordyceps militaris', 'milk-thistle' => 'Silybum marianum flower', 'moringa' => 'Moringa oleifera leaves', 'grape-seed' => 'grape seeds',
    'pomegranate' => 'pomegranate fruit', 'blueberry' => 'blueberries', 'schisandra' => 'Schisandra chinensis berries', 'aloe-vera' => 'Aloe vera plant', 'beta-glucan' => 'shiitake mushrooms', 'astragalus' => 'Astragalus membranaceus root',
    'blue-green-algae' => 'Aphanizomenon flos-aquae', 'l-glutamine' => 'protein powder scoop', 'black-pepper' => 'black peppercorns', 'nori' => 'nori sheets', 'vitamin-e' => 'almonds', 'selenium' => 'Brazil nuts',
    'zinc' => 'oysters on the half shell', 'tongkat-ali' => 'Eurycoma longifolia', 'ashwagandha' => 'Withania somnifera roots', 'maca' => 'Lepidium meyenii maca roots', 'korean-red-ginseng' => 'red ginseng root', 'pine-bark' => 'Pinus pinaster bark',
    'saffron' => 'saffron threads', 'boron' => 'raisins', 'cranberry' => 'cranberries', 'cats-whiskers' => 'Orthosiphon aristatus', 'dandelion' => 'Taraxacum officinale flower', 'corn-silk' => 'corn silk maize',
    'pumpkin-seed' => 'pumpkin seeds', 'nettle' => 'Urtica dioica', 'horsetail' => 'Equisetum arvense', 'japanese-grape' => 'Hovenia dulcis', 'pine-seed' => 'pine nuts', 'yam' => 'Dioscorea yam tubers', 'knotweed' => 'Reynoutria japonica',
    'cascara-sagrada' => 'Frangula purshiana', 'psyllium' => 'psyllium husk', 'fennel' => 'fennel seeds', 'ginger' => 'ginger rhizome', 'black-walnut' => 'Juglans nigra nuts', 'buckthorn' => 'Frangula alnus berries',
    'licorice' => 'liquorice root', 'rhubarb' => 'rhubarb stalks', 'acidophilus' => 'yogurt bowl', 'methylcobalamin' => 'glass of milk', 'folate' => 'lentils', 'thiamin' => 'sunflower seeds', 'riboflavin' => 'champignon mushrooms',
    'niacin' => 'peanuts', 'biotin' => 'walnuts', 'pantothenic-acid' => 'avocado halves', 'vitamin-a' => 'carrots', 'calcium' => 'sesame seeds', 'magnesium' => 'cashew nuts', 'potassium' => 'bananas', 'copper' => 'dark chocolate pieces',
    'manganese' => 'hazelnuts', 'phosphorus' => 'quinoa seeds', 'enzymes-probiotic' => 'pineapple fruit', 'spirulina' => 'spirulina powder', 'fruit-veg-blend' => 'fruits and vegetables market', 'green-tea' => 'green tea leaves dried',
    'echinacea' => 'Echinacea purpurea flower', 'gotu-kola' => 'Centella asiatica', 'kelp' => 'kelp Laminaria', 'lecithin' => 'soybeans', 'citrus-bioflavonoids' => 'lemons', 'chlorophyll' => 'parsley leaves', 'wheat-grass' => 'wheatgrass',
    'safflower' => 'Carthamus tinctorius flower', 'paba' => 'brewers yeast', 'oat' => 'oat grains', 'apple-pectin' => 'apples', 'octacosanol' => 'wheat germ', 'peat' => 'peat cut',
];

$only = []; $pick = []; $sheets = '';
foreach (array_slice($argv, 1) as $arg) {
    if (strncmp($arg, '--only=', 7) === 0) $only = array_filter(array_map('trim', explode(',', substr($arg, 7))));
    elseif (strncmp($arg, '--pick=', 7) === 0) { foreach (explode(',', substr($arg, 7)) as $p) { [$k, $n] = array_pad(explode(':', $p, 2), 2, '1'); $pick[trim($k)] = max(1, (int)$n); $only[] = trim($k); } }
    elseif (strncmp($arg, '--query=', 8) === 0) { [$k, $q] = array_pad(explode(':', substr($arg, 8), 2), 2, ''); if ($q !== '') { $queries[trim($k)] = trim($q); $only[] = trim($k); } }
    elseif (strncmp($arg, '--sheets=', 9) === 0) $sheets = substr($arg, 9);
    else { fwrite(STDERR, "Unknown option: {$arg}\n"); exit(2); }
}

$http = static function (string $url): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 60,
        CURLOPT_USERAGENT => 'IngredientGuidePhotos/1.0 (storefront build tool; Wikimedia Commons API)']);
    $body = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    return [$code, is_string($body) ? $body : ''];
};
$plain = static fn($html) => trim((string)preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string)$html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));

/* ---- contact sheets only ---- */
if ($sheets !== '') {
    @mkdir($sheets, 0777, true);
    $keys = array_values(array_filter(array_keys(ingredients_all()), static fn($k) => is_file($dir.'/'.$k.'.jpg') && (!$only || in_array($k, $only, true))));
    $cols = 6; $tw = 240; $th = 180; $lh = 18; $per = 30;
    foreach (array_chunk($keys, $per) as $n => $chunk) {
        $rows = (int)ceil(count($chunk) / $cols);
        $im = imagecreatetruecolor($cols * $tw, $rows * ($th + $lh)); imagefill($im, 0, 0, imagecolorallocate($im, 255, 255, 255)); $black = imagecolorallocate($im, 0, 0, 0);
        foreach ($chunk as $i => $k) {
            $src = @imagecreatefromjpeg($dir.'/'.$k.'.jpg'); if (!$src) continue;
            $x = ($i % $cols) * $tw; $y = intdiv($i, $cols) * ($th + $lh);
            imagecopyresampled($im, $src, $x, $y, 0, 0, $tw, $th, imagesx($src), imagesy($src));
            imagestring($im, 3, $x + 4, $y + $th + 2, substr($k, 0, 30), $black);
        }
        imagejpeg($im, $sheets.'/sheet-'.($n + 1).'.jpg', 80);
    }
    echo count($keys)." photos on ".(int)ceil(count($keys) / $per)." sheet(s) in {$sheets}\n";
    exit(0);
}

$allowed = '/^(cc0|public domain|pd\b|cc[ -]by([ -]sa)?[ -][0-9.]+)/i';
$made = 0; $none = [];
foreach (ingredients_all() as $key => $entry) {
    $key = (string)$key;
    if ($only && !in_array($key, $only, true)) continue;
    if (!$only && is_file($dir.'/'.$key.'.jpg')) continue;
    $q = $queries[$key] ?? trim((string)preg_replace('/\s*\(.*?\)/', '', (string)($entry['name'] ?? $key)));
    $api = 'https://commons.wikimedia.org/w/api.php?action=query&format=json&generator=search&gsrnamespace=6&gsrlimit=12&gsrsearch='
        .rawurlencode($q.' filetype:bitmap').'&prop=imageinfo&iiprop=url|size|mime|extmetadata&iiurlwidth=1200';
    /* the API answers 429 (or an empty reply) when asked too fast: wait and ask again */
    for ($try = 0; $try < 4; $try++) {
        [$code, $body] = $http($api);
        if ($code === 200 && strpos($body, '"pages"') !== false) break;
        if ($code === 200 && strpos($body, '"batchcomplete"') !== false) break;   /* a real "nothing found" */
        sleep(6 * ($try + 1));
    }
    $pages = $code === 200 ? (array)(json_decode($body, true)['query']['pages'] ?? []) : [];
    usort($pages, static fn($a, $b) => ((int)($a['index'] ?? 99)) <=> ((int)($b['index'] ?? 99)));
    $candidates = [];
    foreach ($pages as $p) {
        $ii = $p['imageinfo'][0] ?? null; if (!$ii) continue;
        $meta = (array)($ii['extmetadata'] ?? []);
        $licence = $plain($meta['LicenseShortName']['value'] ?? '');
        $w = (int)($ii['width'] ?? 0); $h = (int)($ii['height'] ?? 0);
        if (($ii['mime'] ?? '') !== 'image/jpeg' || $w < 900 || $h < 600 || $h > $w * 1.05) continue;   /* a landscape photograph, large enough */
        if (!preg_match($allowed, $licence)) continue;
        $candidates[] = ['thumb' => (string)($ii['thumburl'] ?? $ii['url']), 'page' => (string)($ii['descriptionurl'] ?? ''), 'title' => preg_replace('/^File:/', '', (string)$p['title']),
            'author' => substr($plain($meta['Artist']['value'] ?? ''), 0, 120), 'licence' => $licence, 'licence_url' => (string)($meta['LicenseUrl']['value'] ?? '')];
    }
    $want = ($pick[$key] ?? 1) - 1;
    $c = $candidates[$want] ?? null;
    if (!$c) { $none[] = $key.' ('.count($candidates).' usable for "'.$q.'")'; continue; }
    for ($try = 0; $try < 4; $try++) {
        [$code, $img] = $http($c['thumb']);
        if ($code === 200 && $img !== '') break;
        sleep(6 * ($try + 1));
    }
    $src = ($code === 200 && $img !== '') ? @imagecreatefromstring($img) : false;
    if (!$src) { $none[] = $key.' (download failed)'; continue; }
    $sw = imagesx($src); $sh = imagesy($src); $cw = $sw; $ch = (int)round($sw * 3 / 4);
    if ($ch > $sh) { $ch = $sh; $cw = (int)round($sh * 4 / 3); }
    $dst = imagecreatetruecolor(720, 540);
    imagecopyresampled($dst, $src, 0, 0, intdiv($sw - $cw, 2), intdiv($sh - $ch, 2), 720, 540, $cw, $ch);
    imagejpeg($dst, $dir.'/'.$key.'.jpg', 84);
    @unlink($dir.'/'.$key.'.webp');
    $credits[$key] = ['title' => $c['title'], 'author' => $c['author'] !== '' ? $c['author'] : 'Unknown author', 'licence' => $c['licence'], 'licence_url' => $c['licence_url'], 'source' => $c['page'], 'query' => $q, 'choice' => $want + 1, 'of' => count($candidates)];
    $made++;
    echo "{$key}: {$c['title']} [{$c['licence']}] (".($want + 1).'/'.count($candidates).")\n";
    sleep(2);   /* be gentle with the API */
}
ksort($credits);
file_put_contents($creditsFile, json_encode($credits, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");
echo "\n{$made} photo(s) saved.".($none ? ' No photo for: '.implode('; ', $none) : '')."\n";
