<?php
declare(strict_types=1);

/*
 * The nine Seed-style product descriptions (migration 20261204_064) against a real MySQL. Production holds the text
 * migration 063 wrote; a database that never ran 063 holds the text the live site had on 2026-12-03
 * (tests/fixtures/product_copy_063_live.php). Every other bottle starts with one or the other, each with a publication
 * record that matches it, some in the earlier digest form, as on the real member data. The migration must give every
 * bottle its new text, move each publication record so nothing leaves sale, change nothing on a second run, leave an
 * owner's own text alone, and still recognise the text saved back from the admin form with Windows line endings.
 * Everything runs inside one transaction that is rolled back.
 */
putenv('APP_ENV=test');
if ((string)getenv('APP_URL') === '') putenv('APP_URL=http://upward.test');
require_once __DIR__.'/../m/inc/lib.php';
require_once __DIR__.'/../m/inc/facts.php';

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function cc_check(string $name, bool $condition, string $detail = ''): void { global $failures; echo ($condition ? 'PASS' : 'FAIL')." - {$name}".(!$condition && $detail !== '' ? " [{$detail}]" : '')."\n"; if (!$condition) $failures++; }
function cc_sql(mysqli $db, string $sql): void { if (!$db->query($sql)) throw new RuntimeException('fixture failed: '.$db->error.' :: '.$sql); }
function cc_row(mysqli $db, int $id): array { $r = $db->query('SELECT * FROM eshop_products WHERE product_id='.$id); return ($r ? $r->fetch_assoc() : null) ?: []; }
function cc_pub(mysqli $db, int $id): array { $r = $db->query('SELECT * FROM m_catalog_publications WHERE product_id='.$id); return ($r ? $r->fetch_assoc() : null) ?: []; }
if (!function_exists('migration_table_exists')) {
    function migration_table_exists(mysqli $db, string $table): bool { $q = $db->query("SHOW TABLES LIKE '".$db->real_escape_string($table)."'"); return $q && $q->num_rows > 0; }
}
if (!function_exists('migration_column_exists')) {
    function migration_column_exists(mysqli $db, string $table, string $column): bool { $q = $db->query("SHOW COLUMNS FROM `".$db->real_escape_string($table)."` LIKE '".$db->real_escape_string($column)."'"); return $q && $q->num_rows > 0; }
}

/* the file runs the way bin/migrate.php runs every migration */
$file = __DIR__.'/../database/migrations/20261204_064_seed_story_copy.php';
$migration = require $file;
cc_check('migration 064 has the shape bin/migrate.php reads (version from its file name, a description that fits, an up function)',
    is_array($migration) && ($migration['version'] ?? '') === '20261204_064' && str_starts_with(basename($file), '20261204_064_')
    && is_string($migration['description'] ?? null) && strlen($migration['description']) <= 190 && ($migration['up'] ?? null) instanceof Closure);

$copy = require __DIR__.'/../database/seed/product_copy_064.php';
$pre = require __DIR__.'/fixtures/product_copy_063_live.php';
$c063 = (require __DIR__.'/../database/seed/product_copy_063.php')['text'];
$norm = static fn(string $t): string => trim(str_replace("\r\n", "\n", $t));
$skus = array_keys($copy['text']);
/* what each bottle holds before: production's 063 text on most, the pre-063 text on every third (a database that never ran 063) */
$live = []; $k = 0; foreach ($skus as $s) $live[$s] = ($k++ % 3 === 2) ? (string)($pre[$s] ?? '') : (string)($c063[$s] ?? '');
$fixtureOk = count($skus) === 9 && count($pre) === 9 && count($c063) === 9;
foreach ($skus as $s) foreach ([$pre[$s] ?? '', $c063[$s] ?? ''] as $t) if (!in_array(hash('sha256', $norm((string)$t)), (array)($copy['was'][$s] ?? []), true)) $fixtureOk = false;
cc_check('the copy covers the nine bottles, and both the 063 text and the text before it hash to digests the migration looks for', $fixtureOk);

/* the catalogue as the other tests build it (a hand-numbered product table), with every column the digest reads */
cc_sql($db, "CREATE TABLE IF NOT EXISTS eshop_products (product_id BIGINT NOT NULL PRIMARY KEY, product_name VARCHAR(190) NOT NULL DEFAULT '', price DECIMAL(10,2) NOT NULL DEFAULT 0, dp DECIMAL(10,2) NOT NULL DEFAULT 0, points DECIMAL(12,4) NOT NULL DEFAULT 0, bv DECIMAL(12,4) NOT NULL DEFAULT 0, qty INT NOT NULL DEFAULT 0, image VARCHAR(255) NOT NULL DEFAULT '', description TEXT NULL, category VARCHAR(80) NOT NULL DEFAULT '', status VARCHAR(4) NOT NULL DEFAULT '1', sku VARCHAR(80) NOT NULL DEFAULT '', is_pack TINYINT NOT NULL DEFAULT 0, pack_pv DECIMAL(12,4) NOT NULL DEFAULT 0, product_type TINYINT NOT NULL DEFAULT 0)");
$cols = []; $r = $db->query('SHOW COLUMNS FROM eshop_products'); while ($r && ($c = $r->fetch_assoc())) $cols[$c['Field']] = true;
foreach (['price' => 'DECIMAL(10,2) NOT NULL DEFAULT 0', 'dp' => 'DECIMAL(10,2) NOT NULL DEFAULT 0', 'points' => 'DECIMAL(12,4) NOT NULL DEFAULT 0', 'bv' => 'DECIMAL(12,4) NOT NULL DEFAULT 0', 'image' => "VARCHAR(255) NOT NULL DEFAULT ''", 'description' => 'TEXT NULL', 'category' => "VARCHAR(80) NOT NULL DEFAULT ''", 'status' => "VARCHAR(4) NOT NULL DEFAULT '1'", 'sku' => "VARCHAR(80) NOT NULL DEFAULT ''", 'is_pack' => 'TINYINT NOT NULL DEFAULT 0', 'pack_pv' => 'DECIMAL(12,4) NOT NULL DEFAULT 0'] as $col => $def) if (!isset($cols[$col])) cc_sql($db, "ALTER TABLE eshop_products ADD COLUMN {$col} {$def}");
cc_check('m_catalog_publications exists (migration 010)', migration_table_exists($db, 'm_catalog_publications'));

/* sets a product's text and gives it a published record that matches, in the current or the earlier digest form */
$stage = static function (int $id, string $description, bool $legacy = false) use ($db): void {
    $set = $db->prepare('UPDATE eshop_products SET description=? WHERE product_id=?');
    $set->bind_param('si', $description, $id); $set->execute();
    $row = cc_row($db, $id);
    $digest = $legacy ? catalog_product_digest_legacy($row) : catalog_product_digest($row);
    cc_sql($db, 'DELETE FROM m_catalog_publications WHERE product_id='.$id);
    $pub = $db->prepare("INSERT INTO m_catalog_publications (product_id,publication_status,approved_price,approved_points,approved_bv,approved_stock,product_sha256,published_by,published_at) VALUES (?,'published',30.00,25,25,500,?,'copy-council:test',NOW())");
    $pub->bind_param('is', $id, $digest); $pub->execute();
};
$onSale = static function (int $id) use ($db): bool {
    catalog_publications(true);
    $row = cc_row($db, $id); $pub = cc_pub($db, $id);
    return $row && $pub && $pub['publication_status'] === 'published' && catalog_publication_digest_matches($pub, $row) && catalog_product_row_available($row);
};

$ids = []; $n = 9700401;
foreach ($skus as $sku) $ids[$sku] = $n++;
$idList = implode(',', $ids);

$db->begin_transaction();
try {
    /* a clean stage inside the transaction: the nine bottles under their real SKUs, nothing else under them */
    cc_sql($db, "UPDATE eshop_products SET sku=CONCAT('CCT-OLD-',product_id) WHERE sku IN ('".implode("','", $skus)."')");
    cc_sql($db, "DELETE FROM m_catalog_publications WHERE product_id IN ({$idList})");
    cc_sql($db, "DELETE FROM eshop_products WHERE product_id IN ({$idList})");
    $insert = $db->prepare("INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,image,description,category,status,sku,is_pack,pack_pv) VALUES (?,?,30.00,25.00,25,25,500,?,'','9','1',?,0,0)");
    $i = 0;
    foreach ($ids as $sku => $id) {
        $name = (string)(supplement_facts($sku)['name'] ?? $sku); $image = strtolower($name).'.jpg';
        $insert->bind_param('isss', $id, $name, $image, $sku); $insert->execute();
        $stage($id, $live[$sku], $i++ % 2 === 1);   /* every other bottle carries the earlier digest form: it must move too */
    }
    $allOnSale = static function () use ($ids, $onSale): array { $off = []; foreach ($ids as $sku => $id) if (!$onSale($id)) $off[] = $sku; return $off; };
    $off = $allOnSale();
    cc_check('before: all nine bottles are on sale with their current text', !$off, implode(',', $off));

    /* 1. the migration gives every bottle its new text */
    $migration['up']($db);
    $wrong = []; foreach ($ids as $sku => $id) if ((string)(cc_row($db, $id)['description'] ?? '') !== $norm($copy['text'][$sku])) $wrong[] = $sku;
    cc_check('every bottle now carries the Seed-style text, stored with LF line endings and no stray whitespace', !$wrong, implode(',', $wrong));
    $cell = (string)(cc_row($db, $ids['UPW-CELLIFEIQ-60'])['description'] ?? '');
    $fire = (string)(cc_row($db, $ids['UPW-ONFIRE-60'])['description'] ?? '');
    cc_check('CellifeIQ tells its story with the forms its formulator chose: Opitac®, Emothion® and TetraSOD®',
        !str_contains($cell, 'is a daily dietary supplement') && str_contains($cell, 'Opitac®') && str_contains($cell, 'Emothion®') && str_contains($cell, 'TetraSOD®'));
    cc_check('OnFire now leads with weight loss as part of a diet and exercise program, as its label prints',
        str_starts_with($fire, 'Supports weight loss as part of a diet and exercise program'));
    /* what the product page builds from the stored text */
    $bad = [];
    foreach ($ids as $sku => $id) {
        $p = product_copy_parts((string)(cc_row($db, $id)['description'] ?? ''));
        $pitch = (string)($p['pitch'] ?? '');
        if ($pitch === '' || strlen($pitch) > 200 || count((array)($p['supports'] ?? [])) < 4 || count((array)($p['cards'] ?? [])) !== 4) $bad[] = $sku.':'.strlen($pitch).'/'.count((array)($p['supports'] ?? [])).'/'.count((array)($p['cards'] ?? []));
    }
    cc_check('the page reads a pitch of at most 200 characters, four or five benefits and four How it works cards for every bottle', !$bad, implode(' ', $bad));
    $off = $allOnSale();
    cc_check('the publication records moved with the text: all nine stay on sale (current and earlier digest forms)', !$off, implode(',', $off));

    /* 2. a second run changes nothing */
    $snap = static function () use ($db, $ids): array { $s = []; foreach ($ids as $id) $s[] = [cc_row($db, $id), cc_pub($db, $id)['product_sha256'] ?? '']; return $s; };
    $before = $snap();
    $migration['up']($db);
    cc_check('running it again changes nothing', $before === $snap());

    /* 3. an owner's own text is left alone, and so is its publication record */
    $own = "CellifeIQ, in our own words.\n\n## Suggested use\nAs the label says.";
    $stage($ids['UPW-CELLIFEIQ-60'], $own);
    $ownDigest = cc_pub($db, $ids['UPW-CELLIFEIQ-60'])['product_sha256'] ?? '';
    $migration['up']($db);
    cc_check('a description an admin rewrote is left alone, and the product stays on sale',
        (string)(cc_row($db, $ids['UPW-CELLIFEIQ-60'])['description'] ?? '') === $own && (cc_pub($db, $ids['UPW-CELLIFEIQ-60'])['product_sha256'] ?? '') === $ownDigest && $onSale($ids['UPW-CELLIFEIQ-60']));

    /* 4. one changed word makes it the owner's text: the migration does not guess */
    $tweaked = str_replace('OnFire', 'OnFire™', $live['UPW-ONFIRE-60']);
    $stage($ids['UPW-ONFIRE-60'], $tweaked);
    $migration['up']($db);
    cc_check('a live text an admin touched, even by one word, is left as the admin saved it', (string)(cc_row($db, $ids['UPW-ONFIRE-60'])['description'] ?? '') === $tweaked && $onSale($ids['UPW-ONFIRE-60']));

    /* 5. the live text saved back from the admin form (Windows line endings, a trailing newline) is still replaced */
    $stage($ids['UPW-ONFIRE-60'], str_replace("\n", "\r\n", $live['UPW-ONFIRE-60'])."\r\n", true);
    $stage($ids['UPW-MAXDETOX-60'], "  ".$live['UPW-MAXDETOX-60']."\n");
    $migration['up']($db);
    $fire = (string)(cc_row($db, $ids['UPW-ONFIRE-60'])['description'] ?? '');
    $detox = (string)(cc_row($db, $ids['UPW-MAXDETOX-60'])['description'] ?? '');
    cc_check('the live text with Windows line endings or stray whitespace is replaced too, with no carriage returns left, and stays on sale',
        $fire === $norm($copy['text']['UPW-ONFIRE-60']) && $detox === $norm($copy['text']['UPW-MAXDETOX-60']) && !str_contains($fire, "\r") && $onSale($ids['UPW-ONFIRE-60']) && $onSale($ids['UPW-MAXDETOX-60']));

    /* 6. a catalogue without these bottles: nothing changes */
    cc_sql($db, "UPDATE eshop_products SET sku=CONCAT('CCT-AWAY-',product_id) WHERE product_id IN ({$idList})");
    $stage($ids['UPW-THRIVE-60'], $live['UPW-THRIVE-60']);
    $migration['up']($db);
    cc_check('a database without the nine SKUs changes nothing', (string)(cc_row($db, $ids['UPW-THRIVE-60'])['description'] ?? '') === $live['UPW-THRIVE-60']);
} finally {
    $db->rollback();
}

echo $failures === 0 ? "\nPRODUCT COPY INTEGRATION PASS\n" : "\nPRODUCT COPY INTEGRATION FAIL ({$failures})\n";
exit($failures === 0 ? 0 : 1);
