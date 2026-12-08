<?php
declare(strict_types=1);

/*
 * The live-copy fixes of 2026-12-08 (migration 20261208_095) against a real MySQL. Production holds the text migration
 * 064 wrote; a database that never ran 064 holds 063's text. The three bottles the fixes touch (GlucoseMax, UroBalance,
 * MaxDetox) start with one or the other, each with a publication record that matches it, some in the earlier digest
 * form, as on the real member data. The migration must give each its corrected text, move each publication record so
 * nothing leaves sale, change nothing on a second run, leave an owner's own text alone, recognise text saved back from
 * the admin form with Windows line endings, and leave the six other bottles exactly as 064 left them.
 * Everything runs inside one transaction that is rolled back.
 */
putenv('APP_ENV=test');
if ((string)getenv('APP_URL') === '') putenv('APP_URL=http://upward.test');
require_once __DIR__.'/../m/inc/lib.php';
require_once __DIR__.'/../m/inc/facts.php';

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function lc_check(string $name, bool $condition, string $detail = ''): void { global $failures; echo ($condition ? 'PASS' : 'FAIL')." - {$name}".(!$condition && $detail !== '' ? " [{$detail}]" : '')."\n"; if (!$condition) $failures++; }
function lc_sql(mysqli $db, string $sql): void { if (!$db->query($sql)) throw new RuntimeException('fixture failed: '.$db->error.' :: '.$sql); }
function lc_row(mysqli $db, int $id): array { $r = $db->query('SELECT * FROM eshop_products WHERE product_id='.$id); return ($r ? $r->fetch_assoc() : null) ?: []; }
function lc_pub(mysqli $db, int $id): array { $r = $db->query('SELECT * FROM m_catalog_publications WHERE product_id='.$id); return ($r ? $r->fetch_assoc() : null) ?: []; }
if (!function_exists('migration_table_exists')) {
    function migration_table_exists(mysqli $db, string $table): bool { $q = $db->query("SHOW TABLES LIKE '".$db->real_escape_string($table)."'"); return $q && $q->num_rows > 0; }
}
if (!function_exists('migration_column_exists')) {
    function migration_column_exists(mysqli $db, string $table, string $column): bool { $q = $db->query("SHOW COLUMNS FROM `".$db->real_escape_string($table)."` LIKE '".$db->real_escape_string($column)."'"); return $q && $q->num_rows > 0; }
}

/* the file runs the way bin/migrate.php runs every migration */
$file = __DIR__.'/../database/migrations/20261208_095_live_copy_fixes.php';
$migration = require $file;
lc_check('migration 095 has the shape bin/migrate.php reads (version from its file name, a description that fits, an up function)',
    is_array($migration) && ($migration['version'] ?? '') === '20261208_095' && str_starts_with(basename($file), '20261208_095_')
    && is_string($migration['description'] ?? null) && strlen($migration['description']) <= 190 && ($migration['up'] ?? null) instanceof Closure);
$m064 = require __DIR__.'/../database/migrations/20261204_064_seed_story_copy.php';

$copy = require __DIR__.'/../database/seed/product_copy_095.php';
$c064 = require __DIR__.'/../database/seed/product_copy_064.php';
$c063 = (require __DIR__.'/../database/seed/product_copy_063.php')['text'];
$norm = static fn(string $t): string => trim(str_replace("\r\n", "\n", $t));
$fixed = ['UPW-GLUCOSEMAX-60', 'UPW-UROBALANCE-60', 'UPW-MAXDETOX-60'];
$all = array_keys($c064['text']);
$fixtureOk = array_keys($copy['text']) === $fixed && array_keys($copy['was']) === $fixed;
foreach ($fixed as $s) {
    $was = (array)$copy['was'][$s];
    if (!in_array(hash('sha256', $norm($c064['text'][$s])), $was, true) || !in_array(hash('sha256', $norm($c063[$s])), $was, true) || array_diff((array)$c064['was'][$s], $was)) $fixtureOk = false;
    if (in_array(hash('sha256', $norm($copy['text'][$s])), $was, true)) $fixtureOk = false;   /* never its own text: a second run must find nothing */
}
lc_check('the fixes cover GlucoseMax, UroBalance and MaxDetox only, and their digests take 064\'s text and every text 064 accepted', $fixtureOk);

/* the catalogue as the other tests build it (a hand-numbered product table), with every column the digest reads */
lc_sql($db, "CREATE TABLE IF NOT EXISTS eshop_products (product_id BIGINT NOT NULL PRIMARY KEY, product_name VARCHAR(190) NOT NULL DEFAULT '', price DECIMAL(10,2) NOT NULL DEFAULT 0, dp DECIMAL(10,2) NOT NULL DEFAULT 0, points DECIMAL(12,4) NOT NULL DEFAULT 0, bv DECIMAL(12,4) NOT NULL DEFAULT 0, qty INT NOT NULL DEFAULT 0, image VARCHAR(255) NOT NULL DEFAULT '', description TEXT NULL, category VARCHAR(80) NOT NULL DEFAULT '', status VARCHAR(4) NOT NULL DEFAULT '1', sku VARCHAR(80) NOT NULL DEFAULT '', is_pack TINYINT NOT NULL DEFAULT 0, pack_pv DECIMAL(12,4) NOT NULL DEFAULT 0, product_type TINYINT NOT NULL DEFAULT 0)");
$cols = []; $r = $db->query('SHOW COLUMNS FROM eshop_products'); while ($r && ($c = $r->fetch_assoc())) $cols[$c['Field']] = true;
foreach (['price' => 'DECIMAL(10,2) NOT NULL DEFAULT 0', 'dp' => 'DECIMAL(10,2) NOT NULL DEFAULT 0', 'points' => 'DECIMAL(12,4) NOT NULL DEFAULT 0', 'bv' => 'DECIMAL(12,4) NOT NULL DEFAULT 0', 'image' => "VARCHAR(255) NOT NULL DEFAULT ''", 'description' => 'TEXT NULL', 'category' => "VARCHAR(80) NOT NULL DEFAULT ''", 'status' => "VARCHAR(4) NOT NULL DEFAULT '1'", 'sku' => "VARCHAR(80) NOT NULL DEFAULT ''", 'is_pack' => 'TINYINT NOT NULL DEFAULT 0', 'pack_pv' => 'DECIMAL(12,4) NOT NULL DEFAULT 0'] as $col => $def) if (!isset($cols[$col])) lc_sql($db, "ALTER TABLE eshop_products ADD COLUMN {$col} {$def}");
lc_check('m_catalog_publications exists (migration 010)', migration_table_exists($db, 'm_catalog_publications'));

/* sets a product's text and gives it a published record that matches, in the current or the earlier digest form */
$stage = static function (int $id, string $description, bool $legacy = false) use ($db): void {
    $set = $db->prepare('UPDATE eshop_products SET description=? WHERE product_id=?');
    $set->bind_param('si', $description, $id); $set->execute();
    $row = lc_row($db, $id);
    $digest = $legacy ? catalog_product_digest_legacy($row) : catalog_product_digest($row);
    lc_sql($db, 'DELETE FROM m_catalog_publications WHERE product_id='.$id);
    $pub = $db->prepare("INSERT INTO m_catalog_publications (product_id,publication_status,approved_price,approved_points,approved_bv,approved_stock,product_sha256,published_by,published_at) VALUES (?,'published',30.00,25,25,500,?,'live-copy:test',NOW())");
    $pub->bind_param('is', $id, $digest); $pub->execute();
};
$onSale = static function (int $id) use ($db): bool {
    catalog_publications(true);
    $row = lc_row($db, $id); $pub = lc_pub($db, $id);
    return $row && $pub && $pub['publication_status'] === 'published' && catalog_publication_digest_matches($pub, $row) && catalog_product_row_available($row);
};

$ids = []; $n = 9700501;
foreach ($all as $sku) $ids[$sku] = $n++;
$idList = implode(',', $ids);
/* what each bottle holds before: 064's text (production), except UroBalance, which holds 063's (a database that never ran 064) */
$live = []; foreach ($all as $s) $live[$s] = $s === 'UPW-UROBALANCE-60' ? (string)$c063[$s] : $norm((string)$c064['text'][$s]);

$db->begin_transaction();
try {
    /* a clean stage inside the transaction: the nine bottles under their real SKUs, nothing else under them */
    lc_sql($db, "UPDATE eshop_products SET sku=CONCAT('LCF-OLD-',product_id) WHERE sku IN ('".implode("','", $all)."')");
    lc_sql($db, "DELETE FROM m_catalog_publications WHERE product_id IN ({$idList})");
    lc_sql($db, "DELETE FROM eshop_products WHERE product_id IN ({$idList})");
    $insert = $db->prepare("INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,image,description,category,status,sku,is_pack,pack_pv) VALUES (?,?,30.00,25.00,25,25,500,?,'','9','1',?,0,0)");
    $i = 0;
    foreach ($ids as $sku => $id) {
        $name = (string)(supplement_facts($sku)['name'] ?? $sku); $image = strtolower($name).'.jpg';
        $insert->bind_param('isss', $id, $name, $image, $sku); $insert->execute();
        $stage($id, $live[$sku], $i++ % 2 === 1);   /* every other bottle carries the earlier digest form: it must move too */
    }
    $allOnSale = static function () use ($ids, $onSale): array { $off = []; foreach ($ids as $sku => $id) if (!$onSale($id)) $off[] = $sku; return $off; };
    $off = $allOnSale();
    lc_check('before: all nine bottles are on sale with their current text', !$off, implode(',', $off));
    $pubBefore = []; foreach ($fixed as $s) $pubBefore[$s] = (string)(lc_pub($db, $ids[$s])['product_sha256'] ?? '');

    /* 1. the migration replaces 064's text (and 063's) with the corrected text */
    $migration['up']($db);
    $wrong = []; foreach ($fixed as $sku) if ((string)(lc_row($db, $ids[$sku])['description'] ?? '') !== $norm($copy['text'][$sku])) $wrong[] = $sku;
    lc_check('GlucoseMax, UroBalance and MaxDetox now carry the corrected text, stored with LF line endings and no stray whitespace', !$wrong, implode(',', $wrong));
    $others = []; foreach (array_diff($all, $fixed) as $sku) if ((string)(lc_row($db, $ids[$sku])['description'] ?? '') !== $live[$sku]) $others[] = $sku;
    lc_check('the six other bottles keep the text 064 gave them', !$others, implode(',', $others));
    $glu = (string)(lc_row($db, $ids['UPW-GLUCOSEMAX-60'])['description'] ?? '');
    $uro = (string)(lc_row($db, $ids['UPW-UROBALANCE-60'])['description'] ?? '');
    $det = (string)(lc_row($db, $ids['UPW-MAXDETOX-60'])['description'] ?? '');
    lc_check('GlucoseMax: chromium in the EU register\'s words, gymnema for the sweet tooth, no "action of insulin" and no "sensitivity"',
        str_contains($glu, 'contributes to the maintenance of normal blood glucose levels') && str_contains($glu, 'studied for the sweet tooth')
        && stripos($glu, 'action of insulin') === false && stripos($glu, 'sensitivity') === false && !str_contains($glu, 'and gymnema (25% gymnemic acids) support'));
    lc_check('UroBalance: no bladder lining, no flush, no settled nights', !preg_match('/lining|flush|settled/i', $uro) && str_contains($uro, 'increasing the amount of urine'));
    $caution = (string)supplement_facts('UPW-MAXDETOX-60')['caution'];
    $warn = (string)preg_replace('/^.*\n## Warnings\n(.*?)\n\n.*$/s', '$1', $det);
    lc_check('MaxDetox: the Warnings are the label caution word for word, then the label\'s closing lines, and nothing the label does not print',
        $warn === $caution.' Keep out of the reach of children. Do not use if the safety seal is damaged or missing. Store in a cool, dry place.'
        && !str_contains($det, 'Stop use and consult'));
    $directions = true; foreach ($fixed as $sku) if (preg_replace('/^.*\n## Suggested use\n(.*?)\n\n.*$/s', '$1', $norm($c064['text'][$sku])) !== preg_replace('/^.*\n## Suggested use\n(.*?)\n\n.*$/s', '$1', $norm($copy['text'][$sku]))) $directions = false;
    lc_check('the label directions are unchanged, word for word', $directions);
    $bad = [];
    foreach ($fixed as $sku) {
        $p = product_copy_parts((string)(lc_row($db, $ids[$sku])['description'] ?? ''));
        $pitch = (string)($p['pitch'] ?? '');
        if ($pitch === '' || strlen($pitch) > 200 || count((array)($p['supports'] ?? [])) < 4 || count((array)($p['cards'] ?? [])) !== 4) $bad[] = $sku.':'.strlen($pitch).'/'.count((array)($p['supports'] ?? [])).'/'.count((array)($p['cards'] ?? []));
    }
    lc_check('the page still reads a pitch of at most 200 characters, four or five benefits and four How it works cards', !$bad, implode(' ', $bad));
    $moved = []; foreach ($fixed as $s) if ((string)(lc_pub($db, $ids[$s])['product_sha256'] ?? '') === $pubBefore[$s]) $moved[] = $s;
    $off = $allOnSale();
    lc_check('the publication digest moved with the text (current and earlier forms): all nine stay on sale', !$moved && !$off, implode(',', array_merge($moved, $off)));

    /* 2. a second run changes nothing */
    $snap = static function () use ($db, $ids): array { $s = []; foreach ($ids as $id) $s[] = [lc_row($db, $id), lc_pub($db, $id)['product_sha256'] ?? '']; return $s; };
    $before = $snap();
    $migration['up']($db);
    lc_check('running it again changes nothing', $before === $snap());

    /* 3. an owner's own text is left alone, and so is its publication record */
    $own = "GlucoseMax, in our own words.\n\n## Suggested use\nAs the label says.";
    $stage($ids['UPW-GLUCOSEMAX-60'], $own);
    $ownDigest = lc_pub($db, $ids['UPW-GLUCOSEMAX-60'])['product_sha256'] ?? '';
    $migration['up']($db);
    lc_check('a description an admin rewrote is left alone, and the product stays on sale',
        (string)(lc_row($db, $ids['UPW-GLUCOSEMAX-60'])['description'] ?? '') === $own && (lc_pub($db, $ids['UPW-GLUCOSEMAX-60'])['product_sha256'] ?? '') === $ownDigest && $onSale($ids['UPW-GLUCOSEMAX-60']));

    /* 4. one changed word makes it the owner's text: the migration does not guess */
    $tweaked = str_replace('cat\'s whiskers', 'Cat\'s Whiskers', $norm($c064['text']['UPW-UROBALANCE-60']));
    $stage($ids['UPW-UROBALANCE-60'], $tweaked, true);
    $migration['up']($db);
    lc_check('064\'s text an admin touched, even by one word, is left as the admin saved it', $tweaked !== $norm($c064['text']['UPW-UROBALANCE-60']) && (string)(lc_row($db, $ids['UPW-UROBALANCE-60'])['description'] ?? '') === $tweaked && $onSale($ids['UPW-UROBALANCE-60']));

    /* 5. 064's text saved back from the admin form (Windows line endings, a trailing newline) is still replaced */
    $stage($ids['UPW-UROBALANCE-60'], str_replace("\n", "\r\n", $norm($c064['text']['UPW-UROBALANCE-60']))."\r\n", true);
    $stage($ids['UPW-MAXDETOX-60'], "  ".$norm($c064['text']['UPW-MAXDETOX-60'])."\n");
    $migration['up']($db);
    $uro = (string)(lc_row($db, $ids['UPW-UROBALANCE-60'])['description'] ?? '');
    $det = (string)(lc_row($db, $ids['UPW-MAXDETOX-60'])['description'] ?? '');
    lc_check('064\'s text with Windows line endings or stray whitespace is replaced too, with no carriage returns left, and stays on sale',
        $uro === $norm($copy['text']['UPW-UROBALANCE-60']) && $det === $norm($copy['text']['UPW-MAXDETOX-60']) && !str_contains($uro, "\r") && $onSale($ids['UPW-UROBALANCE-60']) && $onSale($ids['UPW-MAXDETOX-60']));

    /* 6. a database that runs 064 and 095 in order, from 063's text, ends on the corrected text, still on sale */
    $stage($ids['UPW-MAXDETOX-60'], (string)$c063['UPW-MAXDETOX-60'], true);
    $m064['up']($db); $migration['up']($db);
    lc_check('064 then 095 from 063\'s text ends on the corrected text, still on sale',
        (string)(lc_row($db, $ids['UPW-MAXDETOX-60'])['description'] ?? '') === $norm($copy['text']['UPW-MAXDETOX-60']) && $onSale($ids['UPW-MAXDETOX-60']));

    /* 7. a catalogue without these bottles: nothing changes */
    lc_sql($db, "UPDATE eshop_products SET sku=CONCAT('LCF-AWAY-',product_id) WHERE product_id IN ({$idList})");
    $stage($ids['UPW-GLUCOSEMAX-60'], $live['UPW-GLUCOSEMAX-60']);
    $migration['up']($db);
    lc_check('a database without the three SKUs changes nothing', (string)(lc_row($db, $ids['UPW-GLUCOSEMAX-60'])['description'] ?? '') === $live['UPW-GLUCOSEMAX-60']);
} finally {
    $db->rollback();
}

echo $failures === 0 ? "\nLIVE COPY FIXES INTEGRATION PASS\n" : "\nLIVE COPY FIXES INTEGRATION FAIL ({$failures})\n";
exit($failures === 0 ? 0 : 1);
