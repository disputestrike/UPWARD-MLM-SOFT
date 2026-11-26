<?php
declare(strict_types=1);

/*
 * Ingredient photographs for the ingredient guide, made with OpenAI's image model.
 *
 * The site already shows a photo for an ingredient when m/assets/ingredients/<key>.webp exists and a drawn mark when
 * it does not (m/inc/ingredient_icons.php). This script fills that folder: one picture per ingredient in
 * database/seed/ingredients.php, in one consistent style. It skips pictures that already exist, so it can be stopped
 * and run again, and one picture can be redone by deleting its file.
 *
 *   OPENAI_API_KEY=sk-... php tools/generate_ingredient_photos.php              every missing picture
 *   php tools/generate_ingredient_photos.php --dry-run                         print the prompts, call nothing
 *   OPENAI_API_KEY=sk-... php tools/generate_ingredient_photos.php --only=nattokinase,maca
 *   OPENAI_API_KEY=sk-... php tools/generate_ingredient_photos.php --limit=5   a first handful, to judge the look
 *
 * The key is read from the environment and is never written anywhere. The pictures are illustrations of the raw
 * ingredient (a root, a berry, a powder): no bottles, no people, no text, nothing that shows a result.
 */

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = is_dir(dirname(__DIR__).'/m') ? dirname(__DIR__) : '/var/www/html';
require_once $root.'/m/inc/facts.php';

$opt = ['dry' => false, 'only' => [], 'limit' => 0, 'quality' => 'medium', 'model' => 'gpt-image-1'];
foreach (array_slice($argv, 1) as $arg) {
    if ($arg === '--dry-run') $opt['dry'] = true;
    elseif (strncmp($arg, '--only=', 7) === 0) $opt['only'] = array_filter(array_map('trim', explode(',', substr($arg, 7))));
    elseif (strncmp($arg, '--limit=', 8) === 0) $opt['limit'] = max(0, (int)substr($arg, 8));
    elseif (strncmp($arg, '--quality=', 10) === 0) $opt['quality'] = in_array(substr($arg, 10), ['low', 'medium', 'high'], true) ? substr($arg, 10) : 'medium';
    elseif (strncmp($arg, '--model=', 8) === 0) $opt['model'] = preg_replace('/[^a-z0-9.\-]/i', '', substr($arg, 8)) ?: 'gpt-image-1';
    else { fwrite(STDERR, "Unknown option: {$arg}\n"); exit(2); }
}

$key = trim((string)getenv('OPENAI_API_KEY'));
if (!$opt['dry'] && $key === '') { fwrite(STDERR, "Set OPENAI_API_KEY in the environment first (or use --dry-run to see the prompts).\n"); exit(2); }
if (!$opt['dry'] && !function_exists('curl_init')) { fwrite(STDERR, "PHP's curl extension is needed.\n"); exit(2); }

$dir = $root.'/m/assets/ingredients';
if (!$opt['dry'] && !is_dir($dir) && !mkdir($dir, 0775, true)) { fwrite(STDERR, "Could not create {$dir}\n"); exit(3); }

/* How each family of ingredient is pictured. The family is the drawn mark's motif, so photo and mark agree. */
$subject = static function (string $ingredientKey, string $name): string {
    $plain = trim((string)preg_replace('/\s*\(.*?\)/', '', $name));
    /* an ingredient that is not a plant part you can lay on a table is pictured by where it comes from */
    $special = ['nattokinase' => 'a small ceramic bowl of natto (fermented soybeans) with a few whole soybeans beside it'];
    if (isset($special[$ingredientKey])) return $special[$ingredientKey];
    $plain = trim((string)preg_replace('/(\s+(root|seeds?|bark|husk|extract|powder))+$/i', '', $plain));
    switch (ingredient_motif($ingredientKey)) {
        case 'capsule': case 'molecule': case 'mineral':
            return 'a small heap of fine supplement powder representing '.$plain.' in a shallow handmade ceramic dish, with a wooden scoop beside it';
        case 'drop':
            return 'a small glass bowl of clear golden oil representing '.$plain.', with its natural plant source beside it';
        case 'probiotic':
            return 'a small ceramic dish of pale cultured powder representing '.$plain.', beside a glass jar of fermented food';
        case 'algae':
            return $plain.' in its natural dried form and as a deep green powder in a small ceramic dish';
        case 'mushroom':
            return 'whole dried '.$plain.' mushrooms beside a small dish of their powder';
        case 'bark':
            return 'pieces of dried '.$plain.' bark with a small dish of the ground bark';
        case 'root':
            return 'whole and sliced '.$plain.' root with a small dish of its powdered extract';
        case 'seed':
            return 'a small pile of '.$plain.' seeds with a wooden scoop';
        default:
            return 'fresh '.$plain.' in its natural whole form, with a small dish of its dried extract';
    }
};
$style = 'Editorial still-life photograph, soft natural daylight from the left, warm sand-coloured linen and pale stone surface, '
    .'shallow depth of field, calm and uncluttered, muted earthy palette with a hint of gold, landscape framing with the subject centred. '
    .'No text, no labels, no logos, no packaging, no pill bottles, no people, no hands.';

$todo = [];
foreach (ingredients_all() as $ingredientKey => $entry) {
    $ingredientKey = (string)$ingredientKey;
    if ($opt['only'] && !in_array($ingredientKey, $opt['only'], true)) continue;
    if (!preg_match('/^[a-z0-9\-]+$/', $ingredientKey)) continue;
    if (!$opt['dry'] && is_file($dir.'/'.$ingredientKey.'.webp')) continue;
    $todo[$ingredientKey] = 'A photograph of '.$subject($ingredientKey, (string)($entry['name'] ?? $ingredientKey)).'. '.$style;
    if ($opt['limit'] > 0 && count($todo) >= $opt['limit']) break;
}
if (!$todo) { echo "Nothing to do: every ingredient asked for already has a picture.\n"; exit(0); }
echo count($todo).' picture(s) to '.($opt['dry'] ? 'describe' : 'make').".\n";

$made = 0; $failed = [];
foreach ($todo as $ingredientKey => $prompt) {
    if ($opt['dry']) { echo "\n[{$ingredientKey}]\n{$prompt}\n"; continue; }
    $ch = curl_init('https://api.openai.com/v1/images/generations');
    curl_setopt_array($ch, [
        CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 240,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer '.$key, 'Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode(['model' => $opt['model'], 'prompt' => $prompt, 'n' => 1, 'size' => '1536x1024',
            'quality' => $opt['quality'], 'output_format' => 'webp', 'output_compression' => 82]),
    ]);
    $body = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    $json = is_string($body) ? json_decode($body, true) : null;
    $b64 = is_array($json) ? (string)($json['data'][0]['b64_json'] ?? '') : '';
    $bytes = $b64 !== '' ? base64_decode($b64, true) : false;
    /* a WebP file starts "RIFF....WEBP": anything else is not saved under a .webp name */
    if ($status !== 200 || $bytes === false || strlen($bytes) < 1000 || substr($bytes, 0, 4) !== 'RIFF' || substr($bytes, 8, 4) !== 'WEBP') {
        $why = $error !== '' ? $error : (is_array($json) && isset($json['error']['message']) ? (string)$json['error']['message'] : 'HTTP '.$status);
        $failed[] = $ingredientKey;
        echo "FAILED {$ingredientKey}: ".substr($why, 0, 200)."\n";
        if ($status === 401 || $status === 403) { echo "The key was refused; stopping.\n"; break; }
        continue;
    }
    file_put_contents($dir.'/'.$ingredientKey.'.webp', $bytes);
    $made++;
    echo "made {$ingredientKey}.webp (".number_format(strlen($bytes) / 1024, 0)." KB)\n";
}
if (!$opt['dry']) echo "\nDone: {$made} made".($failed ? ', '.count($failed).' failed ('.implode(', ', $failed).'). Run again to retry them.' : '.')."\n";
exit($failed ? 1 : 0);
