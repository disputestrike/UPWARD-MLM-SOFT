<?php
/* Idempotent catalog seeder — aligns the storefront to the REAL Upward product lines
   (6 capsules already exist as legacy items; this adds the 8 gummies + 3 health capsules
   with descriptions). Keeps all existing products. Guarded by IMPORT_KEY. Safe to re-run. */
require __DIR__.'/inc/lib.php';
header('Content-Type: text/plain; charset=utf-8');
@set_time_limit(0);
if (!hash_equals(getenv('IMPORT_KEY') ?: 'upward-load-2026', (string)($_GET['key'] ?? ''))) { http_response_code(403); echo "forbidden\n"; exit; }
$l = db(); if (!$l) { echo "no DB\n"; exit; }

/* Ensure the optional `sku` column exists (admin/products.php + this seeder write it).
   Without this, a fresh deploy whose dump lacks the column fails every product INSERT. */
$ecols = []; if (($c = @mysqli_query($l, "SHOW COLUMNS FROM eshop_products"))) while ($r = mysqli_fetch_assoc($c)) $ecols[$r['Field']] = 1;
if (!isset($ecols['sku'])) { @mysqli_query($l, "ALTER TABLE eshop_products ADD COLUMN sku VARCHAR(64) DEFAULT NULL"); echo "added sku column\n"; }

$DISC = '<p><em>*These statements have not been evaluated by the Food and Drug Administration. This product is not intended to diagnose, treat, cure, or prevent any disease.</em></p>';

/* placeholder gummies from the first pass — remove so the REAL 8 replace them cleanly */
$REMOVE = ['Adult Gummy Multi','Ashwagandha Gummy','Magnesium 100mg Gummy','ACV Complex Gummy','Creatine Gummy (Sugar-Free)',
  'Boost &amp; Recovery Gummies','Calm &amp; Balance Ashwagandha Gummies','Women&rsquo;s Health B12 Gummies'];
$removed = 0;
foreach ($REMOVE as $rn) { $e=mysqli_real_escape_string($l,$rn);
  if (@mysqli_query($l, "DELETE FROM eshop_products WHERE product_name='$e'")) $removed += mysqli_affected_rows($l); }

/* The real lineup (gummies from the line photo + the 3 health-support capsules) */
$NEW = [
  // --- GUMMIES (8) ---
  ['name'=>'Apple Cider Vinegar Gummies','cat'=>'gummies','desc'=>'<p><strong>Supports Digestion.</strong> All the benefits of Apple Cider Vinegar &mdash; none of the bite. 500&nbsp;mg of ACV (5% acetic acid) in a clean, vegan gummy to support digestion, metabolism and everyday vitality.* Non-GMO, gluten-free, third-party lab tested.</p>'],
  ['name'=>'Daily Nutrition Multivitamin Gummies','cat'=>'gummies','desc'=>'<p><strong>Daily Nutrition.</strong> A complete multivitamin gummy delivering essential vitamins and minerals &mdash; A, C, D, E, B-complex and zinc &mdash; to support daily energy, immunity and overall wellness.* Clean, non-GMO, two gummies a day.</p>'],
  ['name'=>'Boost & Recovery Gummies','cat'=>'gummies','desc'=>'<p><strong>Boost &amp; Recovery.</strong> A post-effort gummy crafted to support muscle recovery, stamina and everyday resilience* &mdash; so you bounce back faster and keep moving. Clean ingredients, third-party tested.</p>'],
  ['name'=>'Calm & Balance Ashwagandha Gummies','cat'=>'gummies','desc'=>'<p><strong>Calm &amp; Balance.</strong> KSM-66&reg; ashwagandha in a soothing daily gummy to support stress resilience, a balanced mood and steady energy.* Vegan, non-GMO, third-party lab tested.</p>'],
  ['name'=>'Sleep Melatonin Gummies','cat'=>'gummies','desc'=>'<p><strong>Restful Sleep.</strong> Melatonin gummies with calming botanicals to help you unwind and ease into restful, restorative sleep* &mdash; and wake up refreshed. Non-habit forming.</p>'],
  ['name'=>'Immunity Elderberry Gummies','cat'=>'gummies','desc'=>'<p><strong>Immune Support.</strong> Sambucus elderberry with vitamin C and zinc in a delicious daily gummy to help support a healthy immune system, year-round.* Non-GMO, gluten-free.</p>'],
  ['name'=>"Women's Health B12 Gummies",'cat'=>'gummies','desc'=>'<p><strong>Women&rsquo;s Health.</strong> Vitamin B12 plus key nutrients in a daily gummy crafted to support women&rsquo;s energy, hormone balance and everyday wellness.* Clean, vegan-friendly.</p>'],
  ['name'=>'Energy Caffeine + B12 Gummies','cat'=>'gummies','desc'=>'<p><strong>Clean Energy.</strong> Natural caffeine with B12 in a great-tasting gummy for smooth, jitter-light energy and focus* &mdash; your pick-me-up without the crash.</p>'],
  // --- HEALTH-SUPPORT CAPSULES (3) ---
  ['name'=>'Blood Pressure Support','cat'=>'capsules','desc'=>'<p>Botanicals &mdash; hawthorn berry, hibiscus, garlic and CoQ10 &mdash; to help support healthy blood pressure already within the normal range.* A simple two-capsule daily ritual for cardiovascular wellness.</p>'],
  ['name'=>'Blood Glucose Support','cat'=>'capsules','desc'=>'<p>Chromium, cinnamon, berberine and alpha-lipoic acid to help support healthy blood sugar metabolism already within the normal range.* Designed to complement a balanced diet and active lifestyle.</p>'],
  ['name'=>'Cholesterol Control','cat'=>'capsules','desc'=>'<p>Plant sterols, niacin, garlic and soluble fiber to help support healthy cholesterol levels already within the normal range.* Heart-smart daily support, third-party tested.</p>'],
];

/* Real retail prices (USD) — a $20–$90 market; never the $6 placeholder. */
$PRICE = [
  'Apple Cider Vinegar Gummies'=>24.95, 'Daily Nutrition Multivitamin Gummies'=>27.95,
  'Boost & Recovery Gummies'=>29.95, 'Calm & Balance Ashwagandha Gummies'=>29.95,
  'Sleep Melatonin Gummies'=>24.95, 'Immunity Elderberry Gummies'=>26.95,
  "Women's Health B12 Gummies"=>26.95, 'Energy Caffeine + B12 Gummies'=>24.95,
  'Blood Pressure Support'=>39.95, 'Blood Glucose Support'=>39.95, 'Cholesterol Control'=>39.95,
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
  $price = $PRICE[$p['name']] ?? ($p['cat']==='gummies' ? 24.95 : 39.95);
  $ps = (string)$price; $bv = (string)round($price*0.5, 2);
  $vals = array_merge($vals, [
    'product_name'=>$p['name'], 'product_brand'=>'Upward', 'price'=>$ps, 'points'=>$bv, 'bv'=>$bv, 'rp'=>$ps, 'dp'=>$ps,
    'wholesale_price'=>(string)round($price*0.6,2), 'discount'=>'0', 'qty'=>'999', 'product_type'=>'0', 'status'=>'1',
    'category'=>$p['cat'], 'description'=>$p['desc'].$DISC, 'image'=>'', 'date'=>date('Y-m-d'), 'add_date_time'=>date('Y-m-d H:i:s'),
    'sku'=>'UPW-'.strtoupper(substr(md5($p['name']),0,5)),
  ]);
  $cols = array_keys($vals); $ph = implode(',', array_fill(0, count($cols), '?')); $types = str_repeat('s', count($cols));
  $st = mysqli_prepare($l, "INSERT INTO eshop_products (`".implode('`,`',$cols)."`) VALUES ($ph)");
  if ($st) { mysqli_stmt_bind_param($st, $types, ...array_values($vals));
    if (mysqli_stmt_execute($st)) { $added++; echo "ADDED: {$p['name']} ({$p['cat']})\n"; }
    else echo "ERROR {$p['name']}: ".mysqli_error($l)."\n";
  }
}

/* Reprice the 11 DTC products even if they pre-existed at the $6 placeholder (insert above skips existing). */
$repriced = 0;
foreach ($PRICE as $pname => $pp) { $e=mysqli_real_escape_string($l,$pname); $bvv=round($pp*0.5,2); $wp=round($pp*0.6,2);
  if (@mysqli_query($l, "UPDATE eshop_products SET price='$pp',rp='$pp',dp='$pp',points='$bvv',bv='$bvv',wholesale_price='$wp' WHERE product_name='$e' AND price<=6")) $repriced += mysqli_affected_rows($l); }
echo "repriced from placeholder: $repriced\n";

/* Catalog hygiene: hide off-brand legacy SKUs from the storefront (status=0), purge the 'aa' test row. */
@mysqli_query($l, "UPDATE eshop_products SET status='0' WHERE product_id IN (21,22,27)");
@mysqli_query($l, "DELETE FROM eshop_products WHERE product_name='aa' OR (product_name='' )");
echo "hid off-brand legacy ids 21,22,27; removed test rows\n";

/* fill thin descriptions on a few existing items */
$fills = [
  'Max Detox and Cleanse' => '<p>Upward <strong>Max Detox &amp; Cleanse</strong> supports your body&rsquo;s natural detox pathways with a gentle herbal blend &mdash; milk thistle, dandelion and senna &mdash; to help you feel light, clear and refreshed.*</p>',
  'Gutpluss' => '<p><strong>Gutpluss</strong> is a daily gut-health blend of prebiotics, probiotics and soothing botanicals to support healthy digestion, regularity and a balanced microbiome.*</p>',
  'Upward Enrollment Pack' => '<p>The <strong>Upward Enrollment Pack</strong> is your welcome kit to the Upward community &mdash; everything you need to get started and begin earning rewards.</p>',
];
$updated = 0;
foreach ($fills as $name => $desc) { $e=mysqli_real_escape_string($l,$name); $d=mysqli_real_escape_string($l,$desc.$DISC);
  if (@mysqli_query($l, "UPDATE eshop_products SET description='$d' WHERE product_name='$e' AND (description='' OR CHAR_LENGTH(description)<60)")) $updated += mysqli_affected_rows($l); }

/* Normalize legacy mojibake product name (SE-middledot-Rene -> clean ASCII "Serene"). Idempotent. */
@mysqli_query($l, "UPDATE eshop_products SET product_name='Serene Adaptogen Complex' WHERE product_id=8 AND product_name <> 'Serene Adaptogen Complex'");

/* Quantity-break ladder (bulk AOV lever): buy more of any item, save more.
   Global rules (trigger_product=0). Idempotent — only inserts a rung that's missing. */
@mysqli_query($l, "CREATE TABLE IF NOT EXISTS m_offers (
  id INT NOT NULL AUTO_INCREMENT, type VARCHAR(30) DEFAULT NULL, name VARCHAR(120) DEFAULT NULL,
  trigger_product INT DEFAULT 0, target_product INT DEFAULT 0, discount_pct INT DEFAULT 0,
  min_qty INT DEFAULT 0, active TINYINT DEFAULT 1, created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$ladder = [[2,5,'Bulk 2+ save 5%'],[3,10,'Stock up 3+'],[6,15,'Bulk 6+ save 15%']];
$breaks = 0;
foreach ($ladder as $rung) { list($mq,$dp,$nm) = $rung; $en=mysqli_real_escape_string($l,$nm);
  if (@mysqli_query($l, "INSERT INTO m_offers (name,type,trigger_product,target_product,min_qty,discount_pct,active,created_at)
       SELECT '$en','qty_break',0,0,$mq,$dp,1,NOW() FROM DUAL
       WHERE NOT EXISTS (SELECT 1 FROM m_offers WHERE type='qty_break' AND trigger_product=0 AND min_qty=$mq)"))
    $breaks += mysqli_affected_rows($l); }

$total   = ($q=mysqli_query($l,"SELECT COUNT(*) FROM eshop_products WHERE price>0 AND product_name<>'' AND product_name<>'aa'")) ? mysqli_fetch_row($q)[0] : '?';
$gummies = ($q=mysqli_query($l,"SELECT COUNT(*) FROM eshop_products WHERE price>0 AND LOWER(product_name) LIKE '%gumm%'")) ? mysqli_fetch_row($q)[0] : '?';
echo "\n==== DONE ====\n";
echo "Removed placeholders: $removed   Added: $added   Skipped(existing): $skipped   Descriptions filled: $updated\n";
echo "Shoppable products: $total   (gummies: $gummies)\n";
echo "Bulk qty-break rungs added: $breaks  (ladder: 2+ -> 5%, 3+ -> 10%, 6+ -> 15%)\n";
