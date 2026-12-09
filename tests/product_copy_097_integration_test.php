<?php
declare(strict_types=1);

/*
 * The outcome-page descriptions (migration 20261208_097) against a real MySQL. The seed (database/seed/product_copy_097.php)
 * fills one bottle at a time, so every check runs over whatever SKUs it holds, and an empty seed must change nothing.
 * Production holds 064's text, or 095's for the three bottles the live fixes corrected; a database that never ran them
 * holds 063's. The nine bottles start with that text, each with a publication record that matches it, some in the earlier
 * digest form, as on the real member data. For every bottle in the seed the migration must give it its new text, move
 * its publication record so nothing leaves sale, change nothing on a second run, leave an owner's own text alone,
 * recognise text saved back from the admin form with Windows line endings, and leave every other bottle as it was.
 * Everything runs inside one transaction that is rolled back.
 */
putenv('APP_ENV=test');
if ((string)getenv('APP_URL') === '') putenv('APP_URL=http://upward.test');
require_once __DIR__.'/../m/inc/lib.php';
require_once __DIR__.'/../m/inc/facts.php';

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function op_check(string $name, bool $condition, string $detail = ''): void { global $failures; echo ($condition ? 'PASS' : 'FAIL')." - {$name}".(!$condition && $detail !== '' ? " [{$detail}]" : '')."\n"; if (!$condition) $failures++; }
function op_sql(mysqli $db, string $sql): void { if (!$db->query($sql)) throw new RuntimeException('fixture failed: '.$db->error.' :: '.$sql); }
function op_row(mysqli $db, int $id): array { $r = $db->query('SELECT * FROM eshop_products WHERE product_id='.$id); return ($r ? $r->fetch_assoc() : null) ?: []; }
function op_pub(mysqli $db, int $id): array { $r = $db->query('SELECT * FROM m_catalog_publications WHERE product_id='.$id); return ($r ? $r->fetch_assoc() : null) ?: []; }
if (!function_exists('migration_table_exists')) {
    function migration_table_exists(mysqli $db, string $table): bool { $q = $db->query("SHOW TABLES LIKE '".$db->real_escape_string($table)."'"); return $q && $q->num_rows > 0; }
}
if (!function_exists('migration_column_exists')) {
    function migration_column_exists(mysqli $db, string $table, string $column): bool { $q = $db->query("SHOW COLUMNS FROM `".$db->real_escape_string($table)."` LIKE '".$db->real_escape_string($column)."'"); return $q && $q->num_rows > 0; }
}

/* the file runs the way bin/migrate.php runs every migration */
$file = __DIR__.'/../database/migrations/20261208_097_outcome_pages.php';
$migration = require $file;
op_check('migration 097 has the shape bin/migrate.php reads (version from its file name, a description that fits, an up function)',
    is_array($migration) && ($migration['version'] ?? '') === '20261208_097' && str_starts_with(basename($file), '20261208_097_')
    && is_string($migration['description'] ?? null) && strlen($migration['description']) <= 190 && ($migration['up'] ?? null) instanceof Closure);
/* the same code as 095, which tests/product_copy_095_integration_test.php proves case by case (digest gate, both
   publication digest forms, Windows line endings, a second run): only the seed it reads differs */
$body = static fn(string $path): string => (string)substr($src = str_replace("\r\n", "\n", (string)file_get_contents($path)), (int)strpos($src, "'up' => static function"));
op_check('its up function is 095\'s word for word, reading its own seed', $body($file) === str_replace('product_copy_095.php', 'product_copy_097.php', $body(__DIR__.'/../database/migrations/20261208_095_live_copy_fixes.php'))
    && str_contains($body($file), "require __DIR__.'/../seed/product_copy_097.php'"));
$m064 = require __DIR__.'/../database/migrations/20261204_064_seed_story_copy.php';
$m095 = require __DIR__.'/../database/migrations/20261208_095_live_copy_fixes.php';

$copy = require __DIR__.'/../database/seed/product_copy_097.php';
$c064 = require __DIR__.'/../database/seed/product_copy_064.php';
$c095 = require __DIR__.'/../database/seed/product_copy_095.php';
$c063 = (require __DIR__.'/../database/seed/product_copy_063.php')['text'];
$norm = static fn(string $t): string => trim(str_replace("\r\n", "\n", $t));
$all = array_keys($c064['text']);
$seeded = array_keys((array)($copy['text'] ?? []));
/* the text a bottle holds today: 095's where the live fixes changed it, else 064's */
$now = []; foreach ($all as $s) $now[$s] = $norm((string)($c095['text'][$s] ?? $c064['text'][$s]));
$shape = is_array($copy['text'] ?? null) && is_array($copy['was'] ?? null) && !array_diff($seeded, array_keys($copy['was'])) && !array_diff(array_keys($copy['was']), $seeded) && !array_diff($seeded, $all);
op_check('the seed holds a text and the digests it may replace for each bottle in it, and only lineup bottles ('.count($seeded).' so far)', $shape, implode(',', $seeded));
$bad = [];
foreach ($seeded as $s) {
    $was = (array)($copy['was'][$s] ?? []);
    foreach ($was as $h) if (!is_string($h) || !preg_match('/^[0-9a-f]{64}$/', $h)) $bad[] = $s.': '.json_encode($h);
    $need = array_merge([hash('sha256', $norm((string)$c064['text'][$s])), hash('sha256', $norm((string)$c063[$s]))], (array)$c064['was'][$s]);
    if (isset($c095['text'][$s])) $need = array_merge($need, [hash('sha256', $norm((string)$c095['text'][$s]))], (array)$c095['was'][$s]);
    if ($missing = array_diff($need, $was)) $bad[] = $s.' does not take '.count($missing).' digest(s) its text may hold';
    if (in_array(hash('sha256', $norm((string)$copy['text'][$s])), $was, true)) $bad[] = $s.' lists its own new text';   /* a second run must find nothing */
    if ($norm((string)$copy['text'][$s]) === $now[$s]) $bad[] = $s.' is the text it already has';
}
op_check('each bottle in the seed takes 064\'s and 095\'s text and every text they accepted, never its own new text', !$bad, implode(' | ', $bad));
$bad = [];
foreach ($seeded as $s) {
    $p = product_copy_parts($norm((string)$copy['text'][$s]));
    $pitch = (string)($p['pitch'] ?? '');
    if ($pitch === '' || strlen($pitch) > 200 || count((array)($p['supports'] ?? [])) < 4 || count((array)($p['supports'] ?? [])) > 5 || count((array)($p['cards'] ?? [])) !== 4) $bad[] = $s.':'.strlen($pitch).'/'.count((array)($p['supports'] ?? [])).'/'.count((array)($p['cards'] ?? []));
}
op_check('the page reads a pitch of at most 200 characters, four or five benefits and four How it works cards from every new text', !$bad, implode(' ', $bad));

/* the catalogue as the other tests build it (a hand-numbered product table), with every column the digest reads */
op_sql($db, "CREATE TABLE IF NOT EXISTS eshop_products (product_id BIGINT NOT NULL PRIMARY KEY, product_name VARCHAR(190) NOT NULL DEFAULT '', price DECIMAL(10,2) NOT NULL DEFAULT 0, dp DECIMAL(10,2) NOT NULL DEFAULT 0, points DECIMAL(12,4) NOT NULL DEFAULT 0, bv DECIMAL(12,4) NOT NULL DEFAULT 0, qty INT NOT NULL DEFAULT 0, image VARCHAR(255) NOT NULL DEFAULT '', description TEXT NULL, category VARCHAR(80) NOT NULL DEFAULT '', status VARCHAR(4) NOT NULL DEFAULT '1', sku VARCHAR(80) NOT NULL DEFAULT '', is_pack TINYINT NOT NULL DEFAULT 0, pack_pv DECIMAL(12,4) NOT NULL DEFAULT 0, product_type TINYINT NOT NULL DEFAULT 0)");
$cols = []; $r = $db->query('SHOW COLUMNS FROM eshop_products'); while ($r && ($c = $r->fetch_assoc())) $cols[$c['Field']] = true;
foreach (['price' => 'DECIMAL(10,2) NOT NULL DEFAULT 0', 'dp' => 'DECIMAL(10,2) NOT NULL DEFAULT 0', 'points' => 'DECIMAL(12,4) NOT NULL DEFAULT 0', 'bv' => 'DECIMAL(12,4) NOT NULL DEFAULT 0', 'image' => "VARCHAR(255) NOT NULL DEFAULT ''", 'description' => 'TEXT NULL', 'category' => "VARCHAR(80) NOT NULL DEFAULT ''", 'status' => "VARCHAR(4) NOT NULL DEFAULT '1'", 'sku' => "VARCHAR(80) NOT NULL DEFAULT ''", 'is_pack' => 'TINYINT NOT NULL DEFAULT 0', 'pack_pv' => 'DECIMAL(12,4) NOT NULL DEFAULT 0'] as $col => $def) if (!isset($cols[$col])) op_sql($db, "ALTER TABLE eshop_products ADD COLUMN {$col} {$def}");
op_check('m_catalog_publications exists (migration 010)', migration_table_exists($db, 'm_catalog_publications'));

/* sets a product's text and gives it a published record that matches, in the current or the earlier digest form */
$stage = static function (int $id, string $description, bool $legacy = false) use ($db): void {
    $set = $db->prepare('UPDATE eshop_products SET description=? WHERE product_id=?');
    $set->bind_param('si', $description, $id); $set->execute();
    $row = op_row($db, $id);
    $digest = $legacy ? catalog_product_digest_legacy($row) : catalog_product_digest($row);
    op_sql($db, 'DELETE FROM m_catalog_publications WHERE product_id='.$id);
    $pub = $db->prepare("INSERT INTO m_catalog_publications (product_id,publication_status,approved_price,approved_points,approved_bv,approved_stock,product_sha256,published_by,published_at) VALUES (?,'published',30.00,25,25,500,?,'outcome-pages:test',NOW())");
    $pub->bind_param('is', $id, $digest); $pub->execute();
};
$onSale = static function (int $id) use ($db): bool {
    catalog_publications(true);
    $row = op_row($db, $id); $pub = op_pub($db, $id);
    return $row && $pub && $pub['publication_status'] === 'published' && catalog_publication_digest_matches($pub, $row) && catalog_product_row_available($row);
};

$ids = []; $n = 9700601;
foreach ($all as $sku) $ids[$sku] = $n++;
$idList = implode(',', $ids);
/* what each bottle holds before: today's text, except every third bottle, which holds 063's (a database that never ran 064) */
$live = []; $k = 0; foreach ($all as $s) $live[$s] = ($k++ % 3 === 2) ? (string)$c063[$s] : $now[$s];

$db->begin_transaction();
try {
    /* a clean stage inside the transaction: the nine bottles under their real SKUs, nothing else under them */
    op_sql($db, "UPDATE eshop_products SET sku=CONCAT('OPG-OLD-',product_id) WHERE sku IN ('".implode("','", $all)."')");
    op_sql($db, "DELETE FROM m_catalog_publications WHERE product_id IN ({$idList})");
    op_sql($db, "DELETE FROM eshop_products WHERE product_id IN ({$idList})");
    $insert = $db->prepare("INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,image,description,category,status,sku,is_pack,pack_pv) VALUES (?,?,30.00,25.00,25,25,500,?,'','9','1',?,0,0)");
    $i = 0;
    foreach ($ids as $sku => $id) {
        $name = (string)(supplement_facts($sku)['name'] ?? $sku); $image = strtolower($name).'.jpg';
        $insert->bind_param('isss', $id, $name, $image, $sku); $insert->execute();
        $stage($id, $live[$sku], $i++ % 2 === 1);   /* every other bottle carries the earlier digest form: it must move too */
    }
    $allOnSale = static function () use ($ids, $onSale): array { $off = []; foreach ($ids as $sku => $id) if (!$onSale($id)) $off[] = $sku; return $off; };
    $snap = static function () use ($db, $ids): array { $s = []; foreach ($ids as $id) $s[] = [op_row($db, $id), op_pub($db, $id)['product_sha256'] ?? '']; return $s; };
    $off = $allOnSale();
    op_check('before: all nine bottles are on sale with their current text', !$off, implode(',', $off));
    /* a bottle holding 063's text gets there through 064 (and 095), as a real database does: run them first */
    $m064['up']($db); $m095['up']($db);
    $pubBefore = []; foreach ($all as $s) $pubBefore[$s] = (string)(op_pub($db, $ids[$s])['product_sha256'] ?? '');
    $wrong = []; foreach ($all as $s) if ((string)(op_row($db, $ids[$s])['description'] ?? '') !== $now[$s]) $wrong[] = $s;
    op_check('(fixture) after 064 and 095 every bottle holds today\'s text and is on sale', !$wrong && !$allOnSale(), implode(',', $wrong));
    $before = $snap();

    /* 1. the migration gives each bottle in the seed its new text and leaves every other bottle alone */
    $migration['up']($db);
    if (!$seeded) {
        op_check('with an empty seed the migration changes nothing (no text, no publication record)', $before === $snap());
    }
    $wrong = []; foreach ($seeded as $s) if ((string)(op_row($db, $ids[$s])['description'] ?? '') !== $norm((string)$copy['text'][$s])) $wrong[] = $s;
    op_check('every bottle in the seed now carries its new text, stored with LF line endings and no stray whitespace', !$wrong, implode(',', $wrong));
    $others = []; foreach (array_diff($all, $seeded) as $s) if ((string)(op_row($db, $ids[$s])['description'] ?? '') !== $now[$s]) $others[] = $s;
    op_check('the bottles not in the seed keep the text they had', !$others, implode(',', $others));
    $moved = []; foreach ($seeded as $s) if ((string)(op_pub($db, $ids[$s])['product_sha256'] ?? '') === $pubBefore[$s]) $moved[] = $s;
    $off = $allOnSale();
    op_check('the publication digest moved with each new text (current and earlier forms): all nine stay on sale', !$moved && !$off, implode(',', array_merge($moved, $off)));

    /* 2. a second run changes nothing */
    $before = $snap();
    $migration['up']($db);
    op_check('running it again changes nothing', $before === $snap());

    if (!$seeded) {
        echo "(no bottle in the seed yet: the owner's-text, Windows line ending and 063-to-097 cases run once one is added)\n";
    } else {
        $first = $seeded[0]; $last = $seeded[count($seeded) - 1];
        /* 3. an owner's own text is left alone, and so is its publication record */
        $own = "A bottle, in our own words.\n\n## Suggested use\nAs the label says.";
        $stage($ids[$first], $own);
        $ownDigest = op_pub($db, $ids[$first])['product_sha256'] ?? '';
        $migration['up']($db);
        op_check('a description an admin rewrote is left alone, and the product stays on sale',
            (string)(op_row($db, $ids[$first])['description'] ?? '') === $own && (op_pub($db, $ids[$first])['product_sha256'] ?? '') === $ownDigest && $onSale($ids[$first]));

        /* 4. one changed word makes it the owner's text: the migration does not guess */
        $tweaked = (string)preg_replace('/\bthe\b/', 'The', $now[$last], 1);
        $stage($ids[$last], $tweaked, true);
        $migration['up']($db);
        op_check('today\'s text an admin touched, even by one word, is left as the admin saved it', $tweaked !== $now[$last] && (string)(op_row($db, $ids[$last])['description'] ?? '') === $tweaked && $onSale($ids[$last]));

        /* 5. today's text saved back from the admin form (Windows line endings, a trailing newline, stray spaces) is still replaced */
        $stage($ids[$last], str_replace("\n", "\r\n", $now[$last])."\r\n", true);
        $stage($ids[$first], '  '.$now[$first]."\n");
        $migration['up']($db);
        $a = (string)(op_row($db, $ids[$first])['description'] ?? ''); $b = (string)(op_row($db, $ids[$last])['description'] ?? '');
        op_check('today\'s text with Windows line endings or stray whitespace is replaced too, with no carriage returns left, and stays on sale',
            $a === $norm((string)$copy['text'][$first]) && $b === $norm((string)$copy['text'][$last]) && !str_contains($a.$b, "\r") && $onSale($ids[$first]) && $onSale($ids[$last]));

        /* 6. a database that runs 064, 095 and 097 in order, from 063's text, ends on the new text, still on sale */
        $stale = [];
        foreach ($seeded as $s) {
            $stage($ids[$s], (string)$c063[$s], true);
            $m064['up']($db); $m095['up']($db); $migration['up']($db);
            if ((string)(op_row($db, $ids[$s])['description'] ?? '') !== $norm((string)$copy['text'][$s]) || !$onSale($ids[$s])) $stale[] = $s;
        }
        op_check('064, 095 then 097 from 063\'s text ends on the new text, still on sale, for every bottle in the seed', !$stale, implode(',', $stale));

        /* 7. a catalogue without these bottles: nothing changes */
        op_sql($db, "UPDATE eshop_products SET sku=CONCAT('OPG-AWAY-',product_id) WHERE product_id IN ({$idList})");
        $stage($ids[$first], $now[$first]);
        $migration['up']($db);
        op_check('a database without the seeded SKUs changes nothing', (string)(op_row($db, $ids[$first])['description'] ?? '') === $now[$first]);
    }
} finally {
    $db->rollback();
}

echo $failures === 0 ? "\nOUTCOME PAGES COPY INTEGRATION PASS\n" : "\nOUTCOME PAGES COPY INTEGRATION FAIL ({$failures})\n";
exit($failures === 0 ? 0 : 1);
