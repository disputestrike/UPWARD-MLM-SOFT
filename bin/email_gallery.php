<?php
declare(strict_types=1);

/*
 * Writes every email Upward sends (each one in the registry that is not retired), built from sample data by
 * m/inc/email_samples.php, as files to open in a browser: index.html, and one file per email and country
 * (<flow>-us.html and <flow>-ng.html) holding the email exactly as it would arrive, plus its plain-text version
 * (<flow>-us.txt). Nothing is saved in the database and nothing is sent.
 *
 * Run from the repository root, with the database settings the site uses:
 *   php bin/email_gallery.php                  writes to a new folder in the system temp folder
 *   php bin/email_gallery.php /path/to/folder  writes there (created when missing)
 * A folder inside m/ (the public web root) is refused, so a gallery is never served with the site.
 */

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

$root = dirname(__DIR__);

/* An absolute path with "." and ".." worked out, without touching the disk (the folder may not exist yet). */
function email_gallery_absolute(string $path): string
{
    $path = str_replace('\\', '/', $path);
    $prefix = '';
    if (preg_match('~^([A-Za-z]:)?/~', $path, $m)) {
        $prefix = $m[0];
        $path = substr($path, strlen($m[0]));
    } else {
        $cwd = str_replace('\\', '/', (string)getcwd());
        preg_match('~^([A-Za-z]:)?/~', $cwd, $m);
        $prefix = $m[0] ?? '/';
        $path = substr($cwd, strlen($prefix)).'/'.$path;
    }
    $parts = [];
    foreach (explode('/', $path) as $part) {
        if ($part === '' || $part === '.') continue;
        if ($part === '..') { array_pop($parts); continue; }
        $parts[] = $part;
    }
    return $prefix.implode('/', $parts);
}

/* True when $path is the web root m/ or inside it. */
function email_gallery_in_web_root(string $path, string $root): bool
{
    $web = email_gallery_absolute($root.'/m');
    $real = realpath($root.'/m');
    foreach (array_filter([$web, $real === false ? '' : str_replace('\\', '/', $real)]) as $w) {
        $a = strtolower(rtrim($path, '/')).'/';
        $b = strtolower(rtrim($w, '/')).'/';
        if (strpos($a, $b) === 0) return true;
    }
    return false;
}

$out = trim((string)($argv[1] ?? ''));
if ($out === '') $out = rtrim(str_replace('\\', '/', sys_get_temp_dir()), '/').'/upward-email-gallery-'.date('Ymd-His');
$out = email_gallery_absolute($out);
if (email_gallery_in_web_root($out, $root)) {
    fwrite(STDERR, "Refused: {$out} is inside m/, the public web root. Choose a folder outside the site.\n");
    exit(2);
}
if (!is_dir($out) && !@mkdir($out, 0775, true)) { fwrite(STDERR, "Could not create {$out}.\n"); exit(2); }
$real = realpath($out);
if ($real === false || email_gallery_in_web_root(str_replace('\\', '/', $real), $root)) {
    fwrite(STDERR, "Refused: {$out} resolves inside m/, the public web root.\n");
    exit(2);
}

$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['REQUEST_URI'] = $_SERVER['REQUEST_URI'] ?? '/bin/email_gallery.php';
require $root.'/m/inc/lib.php';
require_once $root.'/m/inc/email_samples.php';

$h = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$rows = '';
$written = 0;
$missing = [];
foreach (email_flows() as $key => $flow) {
    if (!empty($flow['retired'])) continue;
    $cells = '';
    foreach (['US' => 'United States', 'NG' => 'Nigeria'] as $cc => $country) {
        $sample = email_sample((string)$key, $cc);
        if ($sample['error'] !== '') {
            $cells .= '<td class="muted">'.$h($sample['error']).'</td>';
            if (strpos($sample['error'], 'Brand Partner program countries only') !== 0) $missing[] = $key.' ('.$cc.'): '.$sample['error'];
            continue;
        }
        $file = $key.'-'.strtolower($cc);
        file_put_contents($out.'/'.$file.'.html', $sample['html']);
        file_put_contents($out.'/'.$file.'.txt', "Subject: ".$sample['subject']."\n\n".$sample['text']);
        $written++;
        $cells .= '<td><a href="'.$h($file.'.html').'">'.$h($sample['subject']).'</a><br><span class="muted">'.$h($sample['preheader']).'</span>'
            .'<br><a class="muted" href="'.$h($file.'.txt').'">Plain text</a>'.($sample['code_sample'] ? ' <span class="muted">(sample code)</span>' : '').'</td>';
    }
    $rows .= '<tr><td><b>'.$h((string)$flow['label']).'</b><br><span class="muted">'.$h((string)$key).' &middot; '.$h(email_kind_words((string)$flow['kind'])).'</span></td>'.$cells.'</tr>'."\n";
}

$index = '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
    .'<title>Upward emails</title><style>body{font-family:Georgia,serif;color:#2b2722;background:#faf8f3;margin:24px}table{border-collapse:collapse;width:100%;background:#fff}'
    .'td,th{border:1px solid #e6e0d4;padding:10px;vertical-align:top;text-align:left;font-size:14px}th{background:#f3ebdc}.muted{color:#6b6459;font-size:13px}a{color:#7a5c12}</style></head><body>'
    .'<h1>Upward emails</h1><p class="muted">Every email in the registry that is not retired, built from sample data for Ada Johnson on '.$h(date('M j, Y, g:i A')).'. '
    .'Nothing was saved and nothing was sent. Open a subject to see the email; Brand Partner emails are shown for Nigeria only.</p>'
    .'<table><thead><tr><th>Email</th><th>United States</th><th>Nigeria</th></tr></thead><tbody>'."\n".$rows.'</tbody></table></body></html>';
file_put_contents($out.'/index.html', $index);

echo 'Wrote '.$written.' emails and index.html to '.$out."\n";
if ($missing) echo "No sample for:\n  ".implode("\n  ", $missing)."\n";
exit(0);
