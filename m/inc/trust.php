<?php
declare(strict_types=1);

/*
 * What a shopper can rely on before they buy: the money-back window, independent lab reports,
 * and the main ingredients of a product. Nothing here states a fact the company has not set or
 * uploaded: the guarantee is a setting (MONEY_BACK_DAYS, default 30, 0 switches it off), a lab
 * report appears only when someone uploads and publishes it, and ingredients come from the
 * product's own approved text.
 */

/* Days after delivery in which a customer can ask for their money back. 0 = no guarantee shown. */
/* The numbers the brand can show: active Brand Partners, orders shipped and the first year, from the carried-over
   records and the new orders together. Cached per request; every figure is a count, never an estimate. */
function brand_numbers(): array
{
    static $n = null;
    if ($n !== null) return $n;
    $n = ['partners' => 0, 'orders' => 0, 'customers' => 0, 'repeaters' => 0, 'repeat_rate' => 0, 'since' => 0, 'formulas' => count(product_lineup())];
    $db = db(); if (!$db) return $n;
    if ($q = @$db->query("SELECT COUNT(*) c FROM m_people WHERE account_kind='distributor' AND status='active'")) $n['partners'] = (int)($q->fetch_assoc()['c'] ?? 0);
    if ($q = @$db->query("SELECT COUNT(*) c, COUNT(DISTINCT purchaser_id) b, MIN(YEAR(purchased_at)) y FROM m_legacy_orders")) { $r = $q->fetch_assoc(); $n['orders'] += (int)($r['c'] ?? 0); $n['customers'] += (int)($r['b'] ?? 0); if (!empty($r['y'])) $n['since'] = (int)$r['y']; }
    if ($q = @$db->query("SELECT COUNT(*) c, COUNT(DISTINCT COALESCE(NULLIF(email,''), CAST(user_id AS CHAR))) b, MIN(YEAR(created_at)) y FROM m_orders WHERE status NOT IN ('cancelled','failed','draft')")) { $r = $q->fetch_assoc(); $n['orders'] += (int)($r['c'] ?? 0); $n['customers'] += (int)($r['b'] ?? 0); $y = (int)($r['y'] ?? 0); if ($y > 0 && ($n['since'] === 0 || $y < $n['since'])) $n['since'] = $y; }
    /* customers who ordered more than once: the repeat rate the home page shows as a percentage */
    if ($q = @$db->query("SELECT COUNT(*) FROM (SELECT purchaser_id FROM m_legacy_orders GROUP BY purchaser_id HAVING COUNT(*)>1) t")) $n['repeaters'] += (int)($q->fetch_row()[0] ?? 0);
    if ($q = @$db->query("SELECT COUNT(*) FROM (SELECT COALESCE(NULLIF(email,''), CAST(user_id AS CHAR)) k FROM m_orders WHERE status NOT IN ('cancelled','failed','draft') GROUP BY k HAVING COUNT(*)>1) t")) $n['repeaters'] += (int)($q->fetch_row()[0] ?? 0);
    $n['repeat_rate'] = $n['customers'] > 0 ? (int)floor(100 * $n['repeaters'] / $n['customers']) : 0;
    return $n;
}

function money_back_days(): int
{
    $raw = getenv('MONEY_BACK_DAYS');
    if ($raw === false) return 30;
    $raw = trim((string)$raw);
    if ($raw === '' || !ctype_digit($raw)) return 30;
    return max(0, min(90, (int)$raw));
}

/* "30-day money-back guarantee", or '' when it is switched off. */
function money_back_line(): string
{
    $days = money_back_days();
    return $days > 0 ? $days.'-day money-back guarantee' : '';
}

/* ---------- lab reports ---------- */

function lab_reports_table_ready(): bool
{
    static $ok = null;
    if ($ok !== null) return $ok;
    $db = function_exists('db') ? db() : null;
    if (!$db) return $ok = false;
    $q = @mysqli_query($db, "SHOW TABLES LIKE 'm_lab_reports'");
    return $ok = ($q && mysqli_num_rows($q) > 0);
}

/* Published reports, newest test date first. $sku limits it to one product (reports marked for
   every product are included). */
function lab_reports_published(?string $sku = null): array
{
    if (!lab_reports_table_ready()) return [];
    $db = db();
    $rows = [];
    if ($sku !== null && $sku !== '') {
        $st = mysqli_prepare($db, "SELECT id,product_sku,batch_code,lab_name,tested_on,result_note,mime FROM m_lab_reports WHERE status='published' AND (product_sku=? OR product_sku='') ORDER BY tested_on DESC,id DESC");
        if (!$st) return [];
        mysqli_stmt_bind_param($st, 's', $sku);
    } else {
        $st = mysqli_prepare($db, "SELECT id,product_sku,batch_code,lab_name,tested_on,result_note,mime FROM m_lab_reports WHERE status='published' ORDER BY tested_on DESC,id DESC");
        if (!$st) return [];
    }
    if (!mysqli_stmt_execute($st)) return [];
    $res = mysqli_stmt_get_result($st);
    if ($res) while ($r = mysqli_fetch_assoc($res)) $rows[] = $r;
    return $rows;
}

function lab_report_count(): int
{
    static $n = null;
    if ($n === null) $n = count(lab_reports_published());
    return $n;
}

/* May the site say "Third-party lab tested" (or any line like it)? Only on a published report (owner, 2026-12-08: every
   page said it while the Quality page had none). For one bottle: a published report for that bottle, or one marked
   for every product. For a line about the whole range ($sku null, the "every Upward bottle" lines):
   a published report for every bottle in the lineup, or one marked for every product; one bottle's report never
   speaks for the other eight. The claim comes back by itself once the reports are published in Admin > Lab reports. */
function lab_tested_claim_ok(?string $sku = null): bool
{
    if ($sku !== null) return trim($sku) !== '' && lab_reports_published($sku) !== [];
    if (!function_exists('product_lineup')) return false;
    $covered = [];
    foreach (lab_reports_published() as $r) $covered[trim((string)($r['product_sku'] ?? ''))] = true;
    if (!$covered) return false;
    if (isset($covered[''])) return true;   /* a report marked for every product */
    foreach (product_lineup() as $e) if (empty($covered[(string)$e['sku']])) return false;
    return true;
}

/* Where uploaded reports are kept: outside the web root, beside the product photos on the volume. */
function lab_report_dir(): string
{
    $configured = trim((string)(getenv('LAB_REPORT_DIR') ?: ''));
    if ($configured !== '') return rtrim($configured, '/\\');
    $upload = rtrim((string)(getenv('UPLOAD_DIR') ?: ''), '/\\');
    if ($upload !== '') return dirname($upload).'/lab-reports';
    return sys_get_temp_dir().'/upward-lab-reports';
}

/* ---------- ingredients ---------- */

/*
 * The first few "Core ingredients" of a product, read from its approved text:
 *   - **Aged garlic extract**, 400 mg: ...      ->  ['Aged garlic extract', '400 mg']
 * Returns [] when the text has no such section.
 */
function product_key_ingredients(string $description, int $max = 4): array
{
    if (!preg_match('/^##\s+Core ingredients\s*$(.*?)(?=^##\s|\z)/ims', $description, $m)) return [];
    $out = [];
    foreach (preg_split('/\R/', trim($m[1])) as $line) {
        if (!preg_match('/^\s*[-*]\s+\*\*([^*]+)\*\*\s*,?\s*([^:]{0,60}?)\s*:/', $line, $b)) continue;
        $name = trim(preg_replace('/\s*\([^)]*\)/', '', $b[1]), " \t,.:");
        if ($name === '') continue;
        $dose = preg_match('/^(\d[\d.,]*\s*(?:mg|mcg|µg|g|IU|FU))\b/iu', trim($b[2]), $d) ? $d[1] : '';
        $out[] = [$name, $dose];
        if (count($out) >= $max) break;
    }
    return $out;
}

/* Send one stored report to the browser. Returns false when the row or its file is missing. */
function lab_report_send(array $row): bool
{
    $stored = (string)($row['stored_name'] ?? '');
    if (!preg_match('/^[a-f0-9]{32}\.(pdf|jpg|png)$/', $stored)) return false;
    $path = lab_report_dir().'/'.$stored;
    if (!is_file($path)) return false;
    $mime = (string)($row['mime'] ?? '');
    if (!in_array($mime, ['application/pdf', 'image/jpeg', 'image/png'], true)) return false;
    $name = preg_replace('/[^A-Za-z0-9._-]+/', '-', (string)($row['file_name'] ?? 'lab-report')) ?: 'lab-report';
    header('Content-Type: '.$mime);
    header('Content-Length: '.filesize($path));
    header('Content-Disposition: inline; filename="'.$name.'"');
    header('X-Content-Type-Options: nosniff');
    readfile($path);
    return true;
}

/* Validate and store an uploaded report file. Returns [stored_name, mime, size, original_name] or throws. */
function lab_report_store_upload(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) throw new RuntimeException('Choose the report file to upload.');
    $size = (int)($file['size'] ?? 0);
    if ($size <= 0 || $size > 10 * 1024 * 1024) throw new RuntimeException('The file must be under 10 MB.');
    $tmp = (string)$file['tmp_name'];
    $head = (string)@file_get_contents($tmp, false, null, 0, 8);
    if (strncmp($head, '%PDF-', 5) === 0) { $mime = 'application/pdf'; $ext = 'pdf'; }
    elseif (strncmp($head, "\xFF\xD8\xFF", 3) === 0) { $mime = 'image/jpeg'; $ext = 'jpg'; }
    elseif (strncmp($head, "\x89PNG\r\n\x1a\n", 8) === 0) { $mime = 'image/png'; $ext = 'png'; }
    else throw new RuntimeException('Upload a PDF, JPG or PNG file.');
    $dir = lab_report_dir();
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) throw new RuntimeException('The report folder could not be created on the server.');
    $stored = bin2hex(random_bytes(16)).'.'.$ext;
    if (!@move_uploaded_file($tmp, $dir.'/'.$stored)) throw new RuntimeException('The report could not be stored.');
    return [$stored, $mime, $size, mb_substr(basename((string)($file['name'] ?? 'report.'.$ext)), 0, 190)];
}
