<?php
/* Idempotent product seeder — adds the NEW Upward catalog items (gummies + new capsules)
   with descriptions, keeping every existing product. Guarded by IMPORT_KEY. Safe to re-run
   (skips items that already exist by name). Delete after use, or leave (it no-ops once seeded). */
require __DIR__.'/inc/lib.php';
header('Content-Type: text/plain; charset=utf-8');
@set_time_limit(0);
if (!hash_equals(getenv('IMPORT_KEY') ?: 'upward-load-2026', (string)($_GET['key'] ?? ''))) { http_response_code(403); echo "forbidden\n"; exit; }
$l = db(); if (!$l) { echo "no DB\n"; exit; }

$DISC = '<p><em>*These statements have not been evaluated by the Food and Drug Administration. This product is not intended to diagnose, treat, cure, or prevent any disease.</em></p>';
$NEW = [
  ['name'=>'Blood Pressure Support','cat'=>'capsules','desc'=>'<p>Upward <strong>Blood Pressure Support</strong> blends time-honored botanicals &mdash; hawthorn berry, hibiscus, garlic and CoQ10 &mdash; to help support healthy blood pressure already within the normal range.* A simple two-capsule daily ritual for cardiovascular wellness and everyday peace of mind.</p><p>Premium ingredients, third-party tested, made in the USA.</p>'],
  ['name'=>'Blood Glucose Support','cat'=>'capsules','desc'=>'<p>Upward <strong>Blood Glucose Support</strong> combines chromium, cinnamon, berberine and alpha-lipoic acid to help support healthy blood sugar metabolism already within the normal range.* Designed to complement a balanced diet and an active lifestyle.</p><p>Vegan, third-party tested, made in the USA.</p>'],
  ['name'=>'Cholesterol Control','cat'=>'capsules','desc'=>'<p>Upward <strong>Cholesterol Control</strong> pairs plant sterols, niacin, garlic and soluble fiber to help support healthy cholesterol levels already within the normal range.* Heart-smart daily support you can feel good about.</p><p>Premium ingredients, third-party tested, made in the USA.</p>'],
  ['name'=>'Adult Gummy Multi','cat'=>'gummies','desc'=>'<p>A complete daily multivitamin in a delicious gummy. <strong>Adult Gummy Multi</strong> delivers essential vitamins and minerals &mdash; including A, C, D, E, B-complex and zinc &mdash; to support daily energy, immunity and overall wellness.*</p><p>Clean, non-GMO, gluten-free. Just two gummies a day.</p>'],
  ['name'=>'Ashwagandha Gummy','cat'=>'gummies','desc'=>'<p>Calm in a gummy. Upward <strong>Ashwagandha Gummies</strong> feature KSM-66&reg; ashwagandha to support stress resilience, a balanced mood and steady daily energy.*</p><p>Vegan, non-GMO and third-party lab tested.</p>'],
  ['name'=>'Magnesium 100mg Gummy','cat'=>'gummies','desc'=>'<p>Upward <strong>Magnesium Gummies</strong> deliver 100&nbsp;mg of magnesium per serving to support healthy muscle and nerve function, relaxation and restful sleep.*</p><p>Gentle on the stomach and deliciously easy to take.</p>'],
  ['name'=>'ACV Complex Gummy','cat'=>'gummies','desc'=>'<p>All the benefits of Apple Cider Vinegar &mdash; none of the bite. Upward <strong>ACV Complex Gummies</strong> pack 500&nbsp;mg of ACV (5% acetic acid) into a clean, vegan gummy to support digestion, metabolism and everyday vitality.*</p><p>Non-GMO, gluten-free, third-party lab tested.</p>'],
  ['name'=>'Creatine Gummy (Sugar-Free)','cat'=>'gummies','desc'=>'<p>Strength made simple. Upward <strong>Sugar-Free Creatine Gummies</strong> deliver creatine monohydrate to support muscle strength, power output and recovery &mdash; with zero sugar.*</p><p>The convenient, great-tasting way to fuel your training.</p>'],
];

/* required NOT NULL / no-default columns -> safe blank-fill */
$req = [];
$q = mysqli_query($l, "SELECT COLUMN_NAME, DATA_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='eshop_products' AND IS_NULLABLE='NO' AND COLUMN_DEFAULT IS NULL AND EXTRA NOT LIKE '%auto_increment%'");
while ($r = mysqli_fetch_assoc($q)) $req[$r['COLUMN_NAME']] = strtolower($r['DATA_TYPE']);
$blank = function($t){ if (in_array($t,['int','bigint','tinyint','smallint','double','decimal','float'])) return '0'; if ($t==='date') return date('Y-m-d'); if ($t==='datetime'||$t==='timestamp') return date('Y-m-d H:i:s'); return ''; };

$added = 0; $skipped = 0;
foreach ($NEW as $p) {
  $e = mysqli_real_escape_string($l, $p['name']);
  if (($c = mysqli_query($l, "SELECT product_id FROM eshop_products WHERE product_name='$e' LIMIT 1")) && mysqli_num_rows($c)) { $skipped++; echo "skip (exists): {$p['name']}\n"; continue; }
  $vals = [];
  foreach ($req as $col => $t) $vals[$col] = $blank($t);
  $vals = array_merge($vals, [
    'product_name'=>$p['name'], 'product_brand'=>'Upward', 'price'=>'6', 'points'=>'6', 'bv'=>'6', 'rp'=>'6', 'dp'=>'6',
    'wholesale_price'=>'6', 'discount'=>'0', 'qty'=>'999', 'product_type'=>'0', 'status'=>'1',
    'category'=>$p['cat'], 'description'=>$p['desc'], 'image'=>'', 'date'=>date('Y-m-d'), 'add_date_time'=>date('Y-m-d H:i:s'),
    'sku'=>'UPW-'.strtoupper(substr(md5($p['name']),0,5)),
  ]);
  $cols = array_keys($vals); $ph = implode(',', array_fill(0, count($cols), '?')); $types = str_repeat('s', count($cols));
  $st = mysqli_prepare($l, "INSERT INTO eshop_products (`".implode('`,`',$cols)."`) VALUES ($ph)");
  if ($st) { mysqli_stmt_bind_param($st, $types, ...array_values($vals));
    if (mysqli_stmt_execute($st)) { $added++; echo "ADDED: {$p['name']} (#".mysqli_insert_id($l).", {$p['cat']})\n"; }
    else echo "ERROR {$p['name']}: ".mysqli_error($l)."\n";
  } else echo "PREP ERROR {$p['name']}: ".mysqli_error($l)."\n";
}

/* fill thin/empty descriptions on a few existing items */
$fills = [
  'Max Detox and Cleanse' => '<p>Upward <strong>Max Detox &amp; Cleanse</strong> supports your body&rsquo;s natural detoxification pathways with a gentle herbal blend &mdash; milk thistle, dandelion and senna &mdash; to help you feel light, clear and refreshed.*</p>',
  'Gutpluss' => '<p><strong>Gutpluss</strong> is a daily gut-health blend of prebiotics, probiotics and soothing botanicals to support healthy digestion, regularity and a balanced microbiome.*</p>',
  'Upward Enrollment Pack' => '<p>The <strong>Upward Enrollment Pack</strong> is your welcome kit to the Upward community &mdash; everything you need to get started and begin earning rewards.</p>',
  'Innergy Mix + CellifeIQ' => '<p>The <strong>Innergy Mix + CellifeIQ</strong> bundle pairs clean daily energy with cellular wellness support &mdash; a simple stack to help you rise higher every day.*</p>',
];
$updated = 0;
foreach ($fills as $name => $desc) {
  $e = mysqli_real_escape_string($l, $name); $d = mysqli_real_escape_string($l, $desc.$DISC);
  if (@mysqli_query($l, "UPDATE eshop_products SET description='$d' WHERE product_name='$e' AND (description='' OR CHAR_LENGTH(description)<60)")) $updated += mysqli_affected_rows($l);
}

/* append the FDA disclaimer to the new items (kept out of the array above for brevity) */
foreach ($NEW as $p) { $e=mysqli_real_escape_string($l,$p['name']); $d=mysqli_real_escape_string($l,$DISC);
  @mysqli_query($l, "UPDATE eshop_products SET description=CONCAT(description,'$d') WHERE product_name='$e' AND description NOT LIKE '%not intended to diagnose%'"); }

$total = ($q=mysqli_query($l,"SELECT COUNT(*) FROM eshop_products WHERE price>0 AND product_name<>'' AND product_name<>'aa'")) ? mysqli_fetch_row($q)[0] : '?';
$gummies = ($q=mysqli_query($l,"SELECT COUNT(*) FROM eshop_products WHERE price>0 AND LOWER(product_name) LIKE '%gumm%'")) ? mysqli_fetch_row($q)[0] : '?';
echo "\n==== DONE ====\n";
echo "New products added: $added   skipped(existing): $skipped   descriptions filled: $updated\n";
echo "Shoppable products now: $total   (gummies: $gummies)\n";
echo "Check /m/shop.php and /m/collection.php?line=gummies\n";
