<?php
declare(strict_types=1);

/*
 * The production image keeps the repository's own layout (go-live audit 2026-11-11, deploy-ops #0, #1, #2, #6, #7).
 *
 * The code finds its neighbours by relative path: migrations load ../../m/inc, m/inc reads ../../database/seed
 * and loads ../../bin/geoip-lib.php, bin and tools load ../m/inc. The Dockerfile once copied m to the web root and
 * bin, tools and database to /opt/upward, so none of those paths resolved: the pre-deploy migration failed, the
 * Supplement Facts and Learn articles vanished without an error, and the visitor-country job failed every run.
 * The local test containers mount the whole repository, so no other test could see it.
 *
 * This check needs no Docker and no database. It reads the Dockerfile, start.sh and railway.json and fails when:
 *   1. m, bin, tools and database stop being siblings in one tree outside the web root, or the web root's m stops
 *      being a link to that tree;
 *   2. application code reaches, by a relative path, for something the image does not ship beside it;
 *   3. the application writes uploads to a folder start.sh does not create and hand to the web user.
 * tests/ci_integration.sh proves the same things inside the built image.
 */

$root = dirname(__DIR__);
$fails = 0;
function il(string $name, bool $ok, string $detail = ''): void { global $fails; echo ($ok ? 'PASS' : 'FAIL').' - '.$name.($ok || $detail === '' ? '' : ' ['.$detail.']')."\n"; if (!$ok) $fails++; }
function il_read(string $root, string $path): string { $v = @file_get_contents($root.'/'.$path); return $v === false ? '' : str_replace("\r\n", "\n", $v); }
/* Collapse . and .. in a slash path; null when it climbs above the start. */
function il_norm(string $path): ?string
{
    $out = [];
    foreach (explode('/', $path) as $part) {
        if ($part === '' || $part === '.') continue;
        if ($part === '..') { if (!$out) return null; array_pop($out); continue; }
        $out[] = $part;
    }
    return implode('/', $out);
}

$docker = il_read($root, 'Dockerfile');
$start = il_read($root, 'start.sh');
$railway = json_decode(il_read($root, 'railway.json'), true);
$preDeploy = (string)($railway['deploy']['preDeployCommand'] ?? '');
$webRoot = '/var/www/html';
$tree = ['m', 'bin', 'tools', 'database'];

/* ---------- 1. where the Dockerfile puts things ---------- */
$workdir = '/';
$dest = [];   /* repository path => absolute path in the image */
foreach (explode("\n", (string)preg_replace('/\\\\\n/', ' ', $docker)) as $line) {
    $line = trim($line);
    if (preg_match('/^WORKDIR\s+(\S+)/', $line, $m)) { $workdir = $m[1][0] === '/' ? $m[1] : rtrim($workdir, '/').'/'.$m[1]; continue; }
    if (!preg_match('/^COPY\s+(.+)$/', $line, $m)) continue;
    $args = array_values(array_filter(preg_split('/\s+/', trim($m[1])) ?: [], static fn(string $a): bool => $a !== '' && $a[0] !== '-'));
    if (count($args) < 2) continue;
    $to = array_pop($args);
    $toAbs = '/'.il_norm($to[0] === '/' ? $to : rtrim($workdir, '/').'/'.$to);
    $intoDir = substr($to, -1) === '/' || count($args) > 1;
    foreach ($args as $from) {
        $from = trim($from, '/');
        /* COPY of one folder puts its contents AT the destination; a file copied into a folder keeps its name */
        $dest[$from] = is_file($root.'/'.$from) && $intoDir ? rtrim($toAbs, '/').'/'.basename($from) : $toAbs;
    }
}
$missing = array_values(array_filter($tree, static fn(string $d): bool => !isset($dest[$d])));
il('the image ships m, bin, tools and database', !$missing, 'not copied: '.implode(', ', $missing));
$treeRoot = isset($dest['m']) ? dirname($dest['m']) : '';
$elsewhere = [];
foreach ($tree as $d) if (isset($dest[$d]) && $dest[$d] !== $treeRoot.'/'.$d) $elsewhere[] = $d.' -> '.$dest[$d];
il('m, bin, tools and database are siblings in one tree, as they are in the repository', $treeRoot !== '' && !$elsewhere, 'tree root '.$treeRoot.'; '.implode(', ', $elsewhere));
il('that tree is outside the web root, so bin, tools and database are never served', $treeRoot !== '' && $treeRoot !== $webRoot && strpos($treeRoot.'/', $webRoot.'/') !== 0, $treeRoot);
il('the web root serves m through a link to the tree (PHP resolves __DIR__ to the real folder)', $treeRoot !== '' && (bool)preg_match('~\bln\s+-s[a-zA-Z]*\s+'.preg_quote($treeRoot.'/m', '~').'\s+'.preg_quote($webRoot.'/m', '~').'(?![\w/.-])~', $docker));
$entryWrong = [];
foreach (['index.php', 'health.php', 'unsubscribe.php', '.htaccess', 'robots.txt'] as $f) if (($dest[$f] ?? '') !== $webRoot.'/'.$f) $entryWrong[] = $f.' -> '.($dest[$f] ?? 'not copied');
il('the entry files, .htaccess and robots.txt are in the web root', !$entryWrong, implode(', ', $entryWrong));
$served = [];
foreach ($dest as $from => $to) if (strpos($to.'/', $webRoot.'/') === 0 && !in_array($from, ['index.php', 'launch.css', 'favicon.svg', 'unsubscribe.php', 'health.php', '.htaccess', 'robots.txt'], true)) $served[] = $from;
il('nothing else is copied into the web root', !$served, implode(', ', $served));

/* the commands that run in the image point into that tree */
preg_match_all('~php\s+(/\S+\.php)~', $preDeploy, $m);
$preMissing = [];
foreach ($m[1] as $path) {
    $rel = strpos($path, $treeRoot.'/') === 0 ? substr($path, strlen($treeRoot) + 1) : null;
    if ($rel === null || !is_file($root.'/'.$rel)) $preMissing[] = $path;
}
il('the pre-deploy command (railway.json) runs scripts that exist in the image', $m[1] && !$preMissing, implode(', ', $preMissing) ?: 'no php command found');
il('the in-container scheduler (start.sh) runs m/cron.php through the web root link or the tree', (bool)preg_match('~php\s+('.preg_quote($webRoot, '~').'|'.preg_quote($treeRoot, '~').')/m/cron\.php~', $start) && is_file($root.'/m/cron.php'));

/* files the image build leaves out (.dockerignore) must not be something the tree needs */
$ignore = array_values(array_filter(array_map('trim', explode("\n", il_read($root, '.dockerignore'))), static fn(string $l): bool => $l !== '' && $l[0] !== '#' && $l[0] !== '!'));
$ignoredExt = [];
$ignoredTree = [];
foreach ($ignore as $pattern) {
    if (preg_match('/^\*\.([A-Za-z0-9.]+)$/', $pattern, $x)) $ignoredExt[] = strtolower($x[1]);
    if (in_array(explode('/', trim($pattern, '/'))[0], $tree, true)) $ignoredTree[] = $pattern;
}
il('.dockerignore leaves m, bin, tools and database in the build, and PHP files with them', !$ignoredTree && !in_array('php', $ignoredExt, true), implode(', ', $ignoredTree));

/* Where the web root is the whole repository (the local preview, any plain copy to a web host) the same folders
   sit beside index.php. A browser request to bin/migrate.php ran the migrations there until 2026-11-12. Two
   independent stops: the root .htaccess refuses the folders, and every bin script that does work is CLI-only. */
il('the root .htaccess refuses bin, database, tools and tests', (bool)preg_match('~^RewriteRule\s+\^\((?=[^)]*\bbin\b)(?=[^)]*\bdatabase\b)(?=[^)]*\btools\b)(?=[^)]*\btests\b)[^)]*\)\(/\|\$\)\s+-\s+\[F[,\]]~m', il_read($root, '.htaccess')));
$libraries = ['geoip-lib.php'];   /* only defines functions; the scheduler loads it during a web-triggered run too */
$webRunnable = [];
foreach (glob($root.'/bin/*.php') ?: [] as $script) {
    if (in_array(basename($script), $libraries, true)) continue;
    if (strpos((string)file_get_contents($script), "PHP_SAPI !== 'cli'") === false) $webRunnable[] = basename($script);
}
il('every bin script that does work refuses a web request', !$webRunnable, implode(', ', $webRunnable));

/* ---------- 2. relative paths in the code stay inside what the image ships side by side ---------- */
$files = ['index.php', 'health.php', 'unsubscribe.php'];
foreach ($tree as $d) {
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/'.$d, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        if ($file->isFile() && strtolower($file->getExtension()) === 'php') $files[] = strtr(substr($file->getPathname(), strlen($root) + 1), DIRECTORY_SEPARATOR, '/');
    }
}
sort($files, SORT_STRING);
/* __DIR__ or dirname(__DIR__[, n]), with the string that follows it when there is one */
$pattern = "~(?:dirname\(\s*__DIR__\s*(?:,\s*(\d+)\s*)?\)|__DIR__)(?:\s*\.\s*'([^']*)')?~";
$escapes = [];   /* reaches for something the image does not ship beside the file */
$absent = [];    /* reaches for a file that is not in the repository (or is left out of the build) */
$crossings = 0;
foreach ($files as $rel) {
    if (!preg_match_all($pattern, il_read($root, $rel), $hits, PREG_SET_ORDER)) continue;
    $inTree = strpos($rel, '/') !== false;
    $own = $inTree ? explode('/', $rel)[0] : '';
    $dir = $inTree ? dirname($rel) : '';
    foreach ($hits as $hit) {
        $up = strncmp($hit[0], 'dirname', 7) === 0 ? max(1, (int)($hit[1] ?? 1)) : 0;
        $literal = (string)($hit[2] ?? '');
        if ($literal !== '' && $literal[0] !== '/') continue;   /* __DIR__.'text' that is not a path */
        $target = il_norm($dir.str_repeat('/..', $up).$literal);
        if ($target === null) { $escapes[] = $rel.': '.$hit[0].' climbs above the tree'; continue; }
        $top = $target === '' ? '' : explode('/', $target)[0];
        if ($inTree && $top === $own) continue;   /* stays in its own folder */
        if (!$inTree && $literal === '') continue; /* a web-root file naming its own folder */
        $crossings++;
        /* a file in the tree may reach the tree root or a sibling; a web-root entry file only has m beside it */
        $allowed = $inTree ? array_merge([''], $tree) : ['m'];
        if (!in_array($top, $allowed, true)) { $escapes[] = $rel.': '.$hit[0].' -> /'.$target.' is not in the image beside this file'; continue; }
        if ($target === '' || strpbrk($target, '*?[{') !== false) continue;   /* the tree root itself, or a glob */
        $ext = strtolower(pathinfo($target, PATHINFO_EXTENSION));
        if (!file_exists($root.'/'.$target)) $absent[] = $rel.': '.$hit[0].' -> '.$target.' does not exist';
        elseif ($ext !== '' && in_array($ext, $ignoredExt, true)) $absent[] = $rel.': '.$hit[0].' -> '.$target.' is left out of the image by .dockerignore';
    }
}
il('relative paths that leave their own folder were found and checked ('.$crossings.')', $crossings >= 20, (string)$crossings);
il('no code reaches for something the image does not ship beside it', !$escapes, implode(' | ', array_slice($escapes, 0, 6)));
il('every file reached that way exists and is part of the build', !$absent, implode(' | ', array_slice($absent, 0, 6)));
/* the three faults that broke the first deploy stay covered by name */
il('the label data, Learn articles and country-list loader sit where m/inc looks for them', is_file($root.'/database/seed/supplement_facts.php') && is_file($root.'/database/seed/learn.php') && is_file($root.'/bin/geoip-lib.php') && is_file($root.'/m/inc/content.php'));

/* ---------- 3. every folder the application writes uploads to is prepared at start ---------- */
$envDirs = [];     /* NAME_DIR read with getenv() under m/ */
$siblings = [];    /* folders the code derives beside UPLOAD_DIR */
foreach ($files as $rel) {
    if (strncmp($rel, 'm/', 2) !== 0) continue;
    $src = il_read($root, $rel);
    if (preg_match_all("~getenv\('([A-Z][A-Z0-9_]*_DIR)'\)~", $src, $x)) foreach ($x[1] as $name) $envDirs[$name] = true;
    if (preg_match_all("~dirname\(\\$\w+\)\s*\.\s*(?:DIRECTORY_SEPARATOR\s*\.\s*)?'/?([a-z0-9][a-z0-9-]*)'~", $src, $x)) foreach ($x[1] as $name) $siblings[$name] = true;
}
ksort($envDirs); ksort($siblings);
il('the application names its upload folders with *_DIR settings ('.implode(', ', array_keys($envDirs)).')', isset($envDirs['UPLOAD_DIR']) && count($envDirs) >= 4);
$unprepared = [];
foreach (array_keys($envDirs) as $name) if (!preg_match('~\$\{'.$name.'[:}]~', $start)) $unprepared[] = $name;
foreach (array_keys($siblings) as $name) if (strpos($start, '/'.$name) === false) $unprepared[] = 'beside UPLOAD_DIR: '.$name;
il('start.sh prepares every one of them, and the folders the code puts beside UPLOAD_DIR ('.implode(', ', array_keys($siblings)).')', count($siblings) >= 3 && !$unprepared, implode(', ', $unprepared));
il('start.sh creates each folder, hands it to www-data and makes it writable on every boot', strpos($start, 'mkdir -p "$1"') !== false && strpos($start, 'chown -R www-data:www-data "$1"') !== false && strpos($start, 'chmod -R u+rwX "$1"') !== false);
il('start.sh never changes the read-only application tree', !preg_match('~^\s*(chown|chmod)\b[^\n]*(/opt/upward|/var/www/html)~m', $start));

/* ---------- 4. the one-command go-live script (deploy-ops #8) ---------- */
$goLive = il_read($root, 'tools/railway_go_live.py');
$up = strpos($goLive, "cli('up'");
$appUrl = strpos($goLive, "fixed['APP_URL']");
il('the go-live script sets APP_URL before railway up (the first deploy fails its health check without it)', $up !== false && $appUrl !== false && $appUrl < $up && strpos($goLive, "'APP_URL'", $up) === false);
preg_match_all('~php\s+(/[\w./-]+\.php)~', $goLive, $m);
$goLiveMissing = [];
foreach (array_unique($m[1]) as $path) {
    $rel = strpos($path, $treeRoot.'/') === 0 ? substr($path, strlen($treeRoot) + 1) : null;
    if ($rel === null || !is_file($root.'/'.$rel)) $goLiveMissing[] = $path;
}
il('the commands it runs inside the container exist in the image ('.count(array_unique($m[1])).')', count($m[1]) >= 4 && !$goLiveMissing, implode(', ', $goLiveMissing));

echo $fails === 0 ? "\nIMAGE LAYOUT PASS\n" : "\n{$fails} IMAGE LAYOUT FAILURE(S)\n";
exit($fails === 0 ? 0 : 1);
