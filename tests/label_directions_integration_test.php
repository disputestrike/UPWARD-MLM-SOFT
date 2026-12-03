<?php
declare(strict_types=1);

/*
 * MaxDetox and OnFire directions as printed on the label (migration 20261203_061) against a real MySQL. Both bottles
 * start with the text migration 033 wrote and a publication record that matches it, as on the real member data. The
 * migration must give them the label's directions, move the publication record so both stay on sale, change nothing on
 * a second run, and leave an owner's own text alone. Everything runs inside one transaction that is rolled back.
 */
putenv('APP_ENV=test');
if ((string)getenv('APP_URL') === '') putenv('APP_URL=http://upward.test');
require_once __DIR__.'/../m/inc/lib.php';
require_once __DIR__.'/../m/inc/facts.php';

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function ld_check(string $name, bool $condition, string $detail = ''): void { global $failures; echo ($condition ? 'PASS' : 'FAIL')." - {$name}".(!$condition && $detail !== '' ? " [{$detail}]" : '')."\n"; if (!$condition) $failures++; }
function ld_sql(mysqli $db, string $sql): void { if (!$db->query($sql)) throw new RuntimeException('fixture failed: '.$db->error.' :: '.$sql); }
function ld_scalar(mysqli $db, string $sql) { $r = $db->query($sql); return $r ? ($r->fetch_row()[0] ?? null) : null; }
function ld_row(mysqli $db, int $id): array { $r = $db->query('SELECT * FROM eshop_products WHERE product_id='.$id); return ($r ? $r->fetch_assoc() : null) ?: []; }
function ld_pub(mysqli $db, int $id): array { $r = $db->query('SELECT * FROM m_catalog_publications WHERE product_id='.$id); return ($r ? $r->fetch_assoc() : null) ?: []; }
if (!function_exists('migration_table_exists')) {
    function migration_table_exists(mysqli $db, string $table): bool { $q = $db->query("SHOW TABLES LIKE '".$db->real_escape_string($table)."'"); return $q && $q->num_rows > 0; }
}
if (!function_exists('migration_column_exists')) {
    function migration_column_exists(mysqli $db, string $table, string $column): bool { $q = $db->query("SHOW COLUMNS FROM `".$db->real_escape_string($table)."` LIKE '".$db->real_escape_string($column)."'"); return $q && $q->num_rows > 0; }
}

/* the file runs the way bin/migrate.php runs every migration */
$file = __DIR__.'/../database/migrations/20261203_061_label_directions.php';
$migration = require $file;
ld_check('migration 061 has the shape bin/migrate.php reads (version from its file name, a description that fits, an up function)',
    is_array($migration) && ($migration['version'] ?? '') === '20261203_061' && str_starts_with(basename($file), '20261203_061_')
    && is_string($migration['description'] ?? null) && strlen($migration['description']) <= 190 && ($migration['up'] ?? null) instanceof Closure);

/* the catalogue as the other tests build it (a hand-numbered product table), with every column the digest reads */
ld_sql($db, "CREATE TABLE IF NOT EXISTS eshop_products (product_id BIGINT NOT NULL PRIMARY KEY, product_name VARCHAR(190) NOT NULL DEFAULT '', price DECIMAL(10,2) NOT NULL DEFAULT 0, dp DECIMAL(10,2) NOT NULL DEFAULT 0, points DECIMAL(12,4) NOT NULL DEFAULT 0, bv DECIMAL(12,4) NOT NULL DEFAULT 0, qty INT NOT NULL DEFAULT 0, image VARCHAR(255) NOT NULL DEFAULT '', description TEXT NULL, category VARCHAR(80) NOT NULL DEFAULT '', status VARCHAR(4) NOT NULL DEFAULT '1', sku VARCHAR(80) NOT NULL DEFAULT '', is_pack TINYINT NOT NULL DEFAULT 0, pack_pv DECIMAL(12,4) NOT NULL DEFAULT 0, product_type TINYINT NOT NULL DEFAULT 0)");
$cols = []; $r = $db->query('SHOW COLUMNS FROM eshop_products'); while ($r && ($c = $r->fetch_assoc())) $cols[$c['Field']] = true;
foreach (['price' => 'DECIMAL(10,2) NOT NULL DEFAULT 0', 'dp' => 'DECIMAL(10,2) NOT NULL DEFAULT 0', 'points' => 'DECIMAL(12,4) NOT NULL DEFAULT 0', 'bv' => 'DECIMAL(12,4) NOT NULL DEFAULT 0', 'image' => "VARCHAR(255) NOT NULL DEFAULT ''", 'description' => 'TEXT NULL', 'category' => "VARCHAR(80) NOT NULL DEFAULT ''", 'status' => "VARCHAR(4) NOT NULL DEFAULT '1'", 'sku' => "VARCHAR(80) NOT NULL DEFAULT ''", 'is_pack' => 'TINYINT NOT NULL DEFAULT 0', 'pack_pv' => 'DECIMAL(12,4) NOT NULL DEFAULT 0'] as $col => $def) if (!isset($cols[$col])) ld_sql($db, "ALTER TABLE eshop_products ADD COLUMN {$col} {$def}");
ld_check('m_catalog_publications exists (migration 010)', migration_table_exists($db, 'm_catalog_publications'));

/* what migration 033 stored (MaxDetox after migration 058 turned "fibre" into "fiber"), the way the real data holds it */
$warnings033 = "## Warnings\nKeep out of the reach of children. If you are pregnant, nursing, taking medication or have a medical condition, consult your healthcare professional before use. Stop use and consult a healthcare professional if you have an adverse reaction.";
$fda = '*These statements have not been evaluated by the Food and Drug Administration. This product is not intended to diagnose, treat, cure, or prevent any disease.';
$text033 = static fn(string $body): string => implode("\n\n", [trim($body), $warnings033, '60 capsules. Dietary supplement.', $fda]);
$maxdetox033 = $text033(<<<'TXT'
MaxDetox is an herbal cleansing supplement that supports intestinal cleansing and regularity.*

## What it supports
- Supports occasional regularity and intestinal cleansing*
- Supports healthy digestion and comfort*
- Part of a gentle, short cleansing routine*

## Core ingredients
- **Cascara sagrada:** a traditional herbal ingredient used to support occasional regularity.*
- **Flaxseed:** a source of fiber that supports digestive comfort.*
- **Aloe vera:** a soothing botanical traditionally used for digestive support.*

## Suggested use
Take 2 capsules daily with water, in the evening, for up to 14 days at a time. Drink plenty of water. Not for daily long-term use.
TXT);
$onfire033 = $text033(<<<'TXT'
OnFire is a metabolic and energy support supplement with MCT, turmeric, coenzyme Q10 and L-carnitine.*

## What it supports
- Supports normal energy metabolism*
- Supports stamina during exercise*
- Supports a healthy weight as part of a balanced diet and regular activity*

## Core ingredients
- **MCT (medium-chain triglycerides):** a readily used source of fuel.*
- **Turmeric:** a botanical that supports antioxidant activity.*
- **Coenzyme Q10:** supports cellular energy production.*
- **L-carnitine:** supports the transport of fatty acids for energy.*

## Suggested use
Take 1 to 2 capsules daily with meals, or as directed by your healthcare professional. Do not take after 4 pm if you are sensitive to stimulating foods.
TXT);

$MD = 9700301; $OF = 9700302;
$skus = ['UPW-MAXDETOX-60', 'UPW-ONFIRE-60'];
/* sets a product's text and gives it a published record that matches, in the current or the earlier digest form */
$stage = static function (int $id, string $description, bool $legacy = false) use ($db): void {
    $set = $db->prepare('UPDATE eshop_products SET description=? WHERE product_id=?');
    $set->bind_param('si', $description, $id); $set->execute();
    $row = ld_row($db, $id);
    $digest = $legacy ? catalog_product_digest_legacy($row) : catalog_product_digest($row);
    ld_sql($db, 'DELETE FROM m_catalog_publications WHERE product_id='.$id);
    $pub = $db->prepare("INSERT INTO m_catalog_publications (product_id,publication_status,approved_price,approved_points,approved_bv,approved_stock,product_sha256,published_by,published_at) VALUES (?,'published',39.99,25,25,500,?,'label-directions:test',NOW())");
    $pub->bind_param('is', $id, $digest); $pub->execute();
};
$onSale = static function (int $id) use ($db): bool {
    catalog_publications(true);
    $row = ld_row($db, $id); $pub = ld_pub($db, $id);
    return $row && $pub && $pub['publication_status'] === 'published' && catalog_publication_digest_matches($pub, $row) && catalog_product_row_available($row);
};
$label = static function (string $sku): array { $f = supplement_facts($sku); return is_array($f) ? $f : []; };
/* every amount quoted in a description is one the label prints */
$amountsOnLabel = static function (string $description, array $facts): array {
    $printed = [];
    foreach (($facts['rows'] ?? []) as $r) if (isset($r['a'])) $printed[] = strtolower((string)$r['a']);
    preg_match_all('~(\d[\d,.]*)\s?(mg|mcg)\b~i', $description, $m);
    $missing = [];
    foreach ($m[0] as $amount) if (!in_array(strtolower(preg_replace('~\s+~', ' ', $amount)), $printed, true)) $missing[] = $amount;
    return $missing;
};

$db->begin_transaction();
try {
    /* a clean stage inside the transaction: the two bottles under their real SKUs, nothing else under them */
    ld_sql($db, "UPDATE eshop_products SET sku=CONCAT('LDT-OLD-',product_id) WHERE sku IN ('".implode("','", $skus)."')");
    ld_sql($db, "DELETE FROM m_catalog_publications WHERE product_id IN ({$MD},{$OF})");
    ld_sql($db, "DELETE FROM eshop_products WHERE product_id IN ({$MD},{$OF})");
    ld_sql($db, "INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,image,description,category,status,sku,is_pack,pack_pv) VALUES ({$MD},'MaxDetox',39.99,25.00,25,25,500,'maxdetox.jpg','','9','1','UPW-MAXDETOX-60',0,0),({$OF},'OnFire',39.99,25.00,25,25,500,'onfire.jpg','','9','1','UPW-ONFIRE-60',0,0)");
    $stage($MD, $maxdetox033);
    $stage($OF, $onfire033, true);   /* OnFire carries the earlier digest form: it must move too */
    ld_check('before: both bottles are on sale with the 033 text', $onSale($MD) && $onSale($OF));

    /* 1. the migration gives both bottles the label's directions */
    $migration['up']($db);
    $md = (string)(ld_row($db, $MD)['description'] ?? ''); $of = (string)(ld_row($db, $OF)['description'] ?? '');
    $mdLabel = $label('UPW-MAXDETOX-60'); $ofLabel = $label('UPW-ONFIRE-60');
    $mdUse = (string)($mdLabel['use'] ?? ''); $ofUse = (string)($ofLabel['use'] ?? '');
    ld_check('the label itself: MaxDetox is 1 to 2 capsules at bedtime for no more than 7 days, then a 6 to 8 week break',
        str_contains($mdUse, '1 to 2 capsules taken at bedtime with 8 ounces of water') && str_contains($mdUse, 'Take for no more than 7 days continuously') && str_contains($mdUse, 'at least 6 to 8 weeks') && (int)($mdLabel['program']['max_days'] ?? 0) === 7, $mdUse);
    ld_check('the label itself: OnFire is 2 capsules a day, one before breakfast and one before dinner',
        str_contains($ofUse, '2 capsules daily, preferably with meals') && str_contains($ofUse, 'take 1 capsule with 8 ounces of water before breakfast and again before dinner'), $ofUse);
    ld_check('MaxDetox now gives the label directions: 1 to 2 capsules at bedtime, no more than 7 days, not repeated for 6 to 8 weeks',
        str_contains($md, 'Take 1 to 2 capsules at bedtime with 8 ounces of water') && str_contains($md, 'Take for no more than 7 days continuously.') && str_contains($md, 'Do not repeat the cleansing program for at least 6 to 8 weeks.') && str_contains($md, 'a cleansing program of up to 7 days'));
    ld_check('MaxDetox no longer says up to 14 days, 2 capsules in the evening or anything from the 033 text',
        !str_contains($md, '14 days') && !str_contains($md, 'in the evening') && !str_contains($md, 'Take 2 capsules daily') && !str_contains($md, 'Part of a gentle, short cleansing routine'));
    ld_check('OnFire now gives the label directions: 2 capsules a day, one before breakfast and one before dinner',
        str_contains($of, '2 capsules daily, preferably with meals, or as directed by a healthcare professional.') && str_contains($of, 'take 1 capsule with 8 ounces of water before breakfast and again before dinner'));
    ld_check('OnFire no longer says 1 to 2 capsules or not after 4 pm',
        !str_contains($of, '1 to 2 capsules') && !str_contains(strtolower($of), 'after 4 pm') && !str_contains($of, 'stimulating foods'));
    $mdMissing = $amountsOnLabel($md, $mdLabel); $ofMissing = $amountsOnLabel($of, $ofLabel);
    ld_check('every amount the new MaxDetox and OnFire text quotes is one their labels print', $mdMissing === [] && $ofMissing === [] && str_contains($md, '100.2 mg') && str_contains($of, '315.5 mg'), implode(',', array_merge($mdMissing, $ofMissing)));
    ld_check('the blends are named by their printed totals, with no amount given to anything inside them',
        str_contains($md, '**Proprietary blend**, 100.2 mg: citrus pectin, flaxseed, aloe vera, cayenne, senna leaf, oat fiber, prune and Lactobacillus acidophilus.*')
        && str_contains($of, '**Proprietary blend**, 315.5 mg: spirulina, L-phenylalanine, L-tyrosine, L-methionine, bromelain, psyllium husk, clove, allspice, kelp, juniper berry, buchu leaf, uva ursi, cinnamon bark, cranberry and grapefruit.*'));
    ld_check('both say gelatin (bovine) capsules and carry the label\'s pregnancy line, the warnings and the FDA statement',
        str_contains($md, 'Capsule: gelatin (bovine).') && str_contains($of, 'Capsule: gelatin (bovine).') && str_contains($md, 'Contains tree nuts (black walnut).')
        && str_contains($md, 'Not intended for pregnant or nursing mothers or children under the age of 18.') && str_contains($of, 'Not intended for pregnant or nursing mothers or children under the age of 18.')
        && str_ends_with($md, $fda) && str_ends_with($of, $fda) && !str_contains($md, 'vegan') && !str_contains($of, 'vegan'));
    /* what the product page builds from the text: the benefits list and the How it works cards */
    $mdParts = product_copy_parts($md); $ofParts = product_copy_parts($of);
    ld_check('the benefits list under the buy button is exactly the label benefits, for both bottles',
        $mdParts['supports'] === array_values((array)($mdLabel['benefits'] ?? [])) && $ofParts['supports'] === array_values((array)($ofLabel['benefits'] ?? [])),
        json_encode([$mdParts['supports'], $ofParts['supports']]));
    $cardOk = static function (array $cards): bool {
        if (count($cards) < 2 || count($cards) > 4) return false;
        foreach ($cards as $card) if (preg_match_all('~\d+(\.\d+)?\s*(mg|mcg)~', json_encode($card)) > 0) return false;
        return true;
    };
    ld_check('each bottle gets two to four How it works cards, one idea each, with no amounts in them', $cardOk($mdParts['cards']) && $cardOk($ofParts['cards']), json_encode([$mdParts['cards'], $ofParts['cards']]));
    ld_check('no claim the labels do not print: nothing relieves constipation, no fasting line, no antioxidant claim for OnFire',
        !preg_match('~reliev|constipation|No fasting|colon function~i', $md) && !str_contains($of, 'Antioxidant support'));
    ld_check('each label adds its own caution: a full glass of liquid for MaxDetox, chromium and diabetes for OnFire',
        str_contains($md, 'Take with at least a full glass of liquid') && str_contains($md, 'abdominal pain, diarrhea or loose stools')
        && str_contains($of, 'If you are diabetic, consult your physician before use.') && str_contains($of, 'high in chromium') && !str_contains($md, 'chromium.') && !str_contains($of, 'full glass'));
    ld_check('American spelling throughout (fiber, signaling)', !preg_match('~fibre|signalling|colour|flavour~i', $md.$of) && str_contains($md, 'soluble fiber') && str_contains($of, 'insulin signaling'));
    ld_check('the publication records moved with the text: both bottles are still on sale (current and earlier digest forms)', $onSale($MD) && $onSale($OF));

    /* 2. a second run changes nothing */
    $before = [ld_row($db, $MD), ld_row($db, $OF), ld_pub($db, $MD)['product_sha256'] ?? '', ld_pub($db, $OF)['product_sha256'] ?? ''];
    $migration['up']($db);
    $after = [ld_row($db, $MD), ld_row($db, $OF), ld_pub($db, $MD)['product_sha256'] ?? '', ld_pub($db, $OF)['product_sha256'] ?? ''];
    ld_check('running it again changes nothing', $before === $after);

    /* 3. an owner's own text is left alone, and so is its publication record */
    $own = "MaxDetox, in our own words.\n\n## Suggested use\nAs the label says.";
    $stage($MD, $own);
    $ownDigest = ld_pub($db, $MD)['product_sha256'] ?? '';
    $migration['up']($db);
    ld_check('a description an admin rewrote is left alone, and the product stays on sale', (string)(ld_row($db, $MD)['description'] ?? '') === $own && (ld_pub($db, $MD)['product_sha256'] ?? '') === $ownDigest && $onSale($MD));

    /* 4. an admin rewrote the opening but kept 033's directions line: only that line becomes the label's */
    $edited = str_replace('OnFire is a metabolic and energy support supplement', 'OnFire is our morning energy formula', $onfire033);
    $stage($OF, $edited);
    $migration['up']($db);
    $of = (string)(ld_row($db, $OF)['description'] ?? '');
    ld_check('where an admin kept 033\'s directions line, only that line changes to the label directions',
        str_starts_with($of, 'OnFire is our morning energy formula') && str_contains($of, '- Supports stamina during exercise*') && !str_contains($of, 'after 4 pm')
        && str_contains($of, "## Suggested use\n2 capsules daily, preferably with meals") && $onSale($OF));

    /* 5. 033's text saved back from the admin form (CRLF line endings) and before 058's spelling change: still corrected */
    $stage($MD, str_replace(["\n", 'a source of fiber'], ["\r\n", 'a source of fibre'], $maxdetox033), true);
    $migration['up']($db);
    $md = (string)(ld_row($db, $MD)['description'] ?? '');
    ld_check('033\'s text with Windows line endings and the earlier "fibre" spelling is corrected too, and stays on sale',
        str_contains($md, 'Take for no more than 7 days continuously.') && !str_contains($md, '14 days') && !str_contains($md, "\r") && $onSale($MD));

    /* 6. a catalogue without these bottles: nothing changes */
    ld_sql($db, "UPDATE eshop_products SET sku=CONCAT('LDT-AWAY-',product_id) WHERE sku IN ('".implode("','", $skus)."')");
    $stage($OF, $onfire033);
    $migration['up']($db);
    ld_check('a database without the MaxDetox and OnFire SKUs changes nothing', (string)(ld_row($db, $OF)['description'] ?? '') === $onfire033);
} finally {
    $db->rollback();
}
ld_check('nothing the test made is left behind', (int)ld_scalar($db, "SELECT COUNT(*) FROM eshop_products WHERE product_id IN ({$MD},{$OF})") === 0 && (int)ld_scalar($db, "SELECT COUNT(*) FROM m_catalog_publications WHERE product_id IN ({$MD},{$OF})") === 0);

echo $failures === 0 ? "\nLABEL DIRECTIONS PASS\n" : "\nLABEL DIRECTIONS FAIL ({$failures})\n";
exit($failures === 0 ? 0 : 1);
