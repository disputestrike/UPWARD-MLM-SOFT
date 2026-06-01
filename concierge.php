<?php
/**
 * Upward AI Wellness Concierge — backend endpoint
 * -------------------------------------------------
 * POST { "message": "what the customer is dealing with" }  ->  JSON:
 *   { understanding, recommendations:[{name,reason,price,points}], note }
 *
 * Provider-agnostic. Reads from environment (Railway-friendly):
 *   AI_PROVIDER = openai | anthropic | cerebras      (unset = rule-based fallback)
 *   AI_API_KEY  = <your key>
 *   AI_MODEL    = optional model override
 * If no key is configured (or the API errors), it transparently falls back to
 * the honest rule-based matcher so the site never breaks.
 */

header('Content-Type: application/json; charset=utf-8');
@ini_set('display_errors', 0);
include __DIR__ . '/lib/config.php';   // provides $mxDb + DB_* constants

/* ---------- 1. Load the real catalog from the database ---------- */
$catalog = [];
$rows = $mxDb->get_information(
  'eshop_products',
  'product_id, product_name, price, points, bv, description',
  " where product_name <> '' and product_name <> 'aa' ",
  false, 'assoc'
);
foreach ((array)$rows as $r) {
  $name = trim($r['product_name']);
  if ($name === '') continue;
  $catalog[] = [
    'name'   => $name,
    'price'  => (float)$r['price'],
    'points' => (float)(($r['points'] ?: $r['bv']) ?: 0),
  ];
}

/* ---------- 2. Read the user's message ---------- */
$raw  = file_get_contents('php://input');
$json = json_decode($raw, true);
$message = trim($json['message'] ?? ($_POST['message'] ?? ''));

/* ---------- 3. Honest rule-based engine (always available) ---------- */
function up_rule_based($message, $catalog) {
  $m = strtolower($message);
  $kw = [
    'energy'   => ['tired','energy','fatigue','exhaust','afternoon','sluggish','crash','wake'],
    'weight'   => ['weight','fat','slim','lose','pounds','belly','lighter'],
    'gut'      => ['bloat','gut','digest','stomach','gas','bowel','ibs'],
    'sleep'    => ['sleep','stress','anxious','calm','insomnia','relax','cortisol','rest'],
    'joints'   => ['joint','knee','pain','ache','stiff','mobility','inflam','back'],
    'immunity' => ['immune','sick','cold','flu','defense'],
    'focus'    => ['focus','brain','concentrate','foggy','clarity','memory','sharp'],
    'reset'    => ['detox','cleanse','reset','restart','kickstart'],
  ];
  $names = [
    'energy'   => ['Onfire','Innergy','CellifeIQ','Thrive'],
    'weight'   => ['Therma-Slim','Onfire','Max Detox'],
    'gut'      => ['Probiotic','PB-30','Detox','Gutpluss'],
    'sleep'    => ['Se','Rene','Adaptogen'],
    'joints'   => ['Joint','Restore','Sygnal','Pain'],
    'immunity' => ['Thrive','Probiotic','PB-30'],
    'focus'    => ['CellifeIQ','Se','Rene','Adaptogen'],
    'reset'    => ['RESET','Detox','Reset'],
  ];
  $reflect = [
    'energy'=>"low on energy and want clean fuel without the afternoon crash",
    'weight'=>"working on managing your weight and feeling lighter",
    'gut'=>"dealing with bloating or digestion that's off",
    'sleep'=>"stressed or not sleeping the way you'd like",
    'joints'=>"dealing with joint discomfort or stiffness",
    'immunity'=>"wanting to keep your immune system strong",
    'focus'=>"looking for sharper focus and mental clarity",
    'reset'=>"ready for a full reset and a fresh start",
  ];
  $goals = [];
  foreach ($kw as $g => $words) {
    foreach ($words as $w) { if (strpos($m, $w) !== false) { $goals[] = $g; break; } }
  }
  if (!$goals) $goals = ['reset'];

  $wanted = [];
  foreach ($goals as $g) foreach ($names[$g] as $n) $wanted[] = strtolower($n);
  $recs = [];
  foreach ($catalog as $p) {
    foreach ($wanted as $w) {
      if (strpos(strtolower($p['name']), $w) !== false) { $recs[$p['name']] = $p; break; }
    }
  }
  $recs = array_slice(array_values($recs), 0, 3);
  if (!$recs) $recs = array_slice($catalog, 0, 1);

  $parts = array_map(function($g) use ($reflect){ return $reflect[$g]; }, array_slice($goals,0,2));
  return [
    'understanding'  => "It sounds like you're " . implode(", and ", $parts) . ". Here's an honest routine for exactly that — nothing you don't need.",
    'recommendations'=> array_map(function($p){ return ['name'=>$p['name'],'reason'=>'Matched to what you told us.','price'=>$p['price'],'points'=>$p['points']]; }, $recs),
    'note'           => "Third-party tested and backed by a 30-day money-back guarantee. If you don't need something yet, we'll tell you.",
    'engine'         => 'rule-based',
  ];
}

/* ---------- 4. LLM path (if configured) ---------- */
$provider = strtolower(getenv('AI_PROVIDER') ?: '');
$apikey   = getenv('AI_API_KEY') ?: '';

if ($message === '' || $provider === '' || $apikey === '') {
  echo json_encode(up_rule_based($message, $catalog));
  exit;
}

$catalogText = '';
foreach ($catalog as $p) $catalogText .= "- {$p['name']} (\${$p['price']}, {$p['points']} pts)\n";

$system = "You are Upward's HONEST AI wellness concierge for a supplement brand. The user tells you what they're dealing with.\n"
 . "1) Briefly reflect, in warm plain language, that you understand their concern.\n"
 . "2) Recommend 1-3 products ONLY from this catalog (use the EXACT names). If nothing truly fits, or it sounds like a medical issue, say so honestly and suggest seeing a doctor.\n"
 . "3) Never state or imply that a product diagnoses, treats, cures, or prevents any disease (FDA rules). Be honest over salesy — it is fine to recommend the cheaper option or say 'you may not need this yet'.\n"
 . "Reply with ONLY a JSON object: {\"understanding\":\"...\",\"recommendations\":[{\"name\":\"exact catalog name\",\"reason\":\"one line\"}],\"note\":\"one trust line\"}.\n\n"
 . "CATALOG:\n" . $catalogText;

$model = getenv('AI_MODEL') ?: '';
$url = ''; $headers = []; $payload = [];

if ($provider === 'anthropic') {
  $url = 'https://api.anthropic.com/v1/messages';
  $headers = ['x-api-key: '.$apikey, 'anthropic-version: 2023-06-01', 'content-type: application/json'];
  $payload = ['model'=>$model ?: 'claude-3-5-haiku-latest','max_tokens'=>700,'system'=>$system,
              'messages'=>[['role'=>'user','content'=>$message]]];
} else { // openai + cerebras share the OpenAI-compatible chat API
  $url = ($provider === 'cerebras') ? 'https://api.cerebras.ai/v1/chat/completions'
                                    : 'https://api.openai.com/v1/chat/completions';
  $headers = ['Authorization: Bearer '.$apikey, 'Content-Type: application/json'];
  $defaultModel = ($provider === 'cerebras') ? 'llama-3.3-70b' : 'gpt-4o-mini';
  $payload = ['model'=>$model ?: $defaultModel,'temperature'=>0.4,
              'messages'=>[['role'=>'system','content'=>$system],['role'=>'user','content'=>$message]]];
  if ($provider === 'openai') $payload['response_format'] = ['type'=>'json_object'];
}

$ch = curl_init($url);
curl_setopt_array($ch, [
  CURLOPT_RETURNTRANSFER=>true, CURLOPT_POST=>true,
  CURLOPT_HTTPHEADER=>$headers, CURLOPT_POSTFIELDS=>json_encode($payload),
  CURLOPT_TIMEOUT=>25,
]);
$resp = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$content = '';
if ($resp && $code >= 200 && $code < 300) {
  $d = json_decode($resp, true);
  if ($provider === 'anthropic') $content = $d['content'][0]['text'] ?? '';
  else                           $content = $d['choices'][0]['message']['content'] ?? '';
}

$parsed = $content ? json_decode($content, true) : null;
if (!is_array($parsed) || empty($parsed['recommendations'])) {
  // any failure -> graceful, honest fallback
  echo json_encode(up_rule_based($message, $catalog));
  exit;
}

// enrich recommendations with real price/points from the catalog
$byName = [];
foreach ($catalog as $p) $byName[strtolower($p['name'])] = $p;
foreach ($parsed['recommendations'] as &$rec) {
  $hit = $byName[strtolower(trim($rec['name'] ?? ''))] ?? null;
  if ($hit) { $rec['price'] = $hit['price']; $rec['points'] = $hit['points']; }
}
unset($rec);
$parsed['engine'] = $provider;
echo json_encode($parsed);
