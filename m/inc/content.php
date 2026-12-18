<?php
/*
 * Website content (package CONTENT).
 *
 *   content_page($slug)              a published page: title, body_html (sanitised, company
 *                                    placeholders filled), updated_at — or null
 *   content_site_banner_html()       the homepage banners that are live right now, as HTML ('' if none)
 *   company_setting($key,$default)   legal_name, address, support_email, phone
 *
 * Pages keep every save in m_content_page_versions; an old version is restored by saving it
 * again as a new version, so history is never rewritten. Stored rich text always passes
 * content_sanitize_html(): a fixed tag and attribute allowlist, no scripts, no event
 * handlers, no style attributes and no javascript:/data: URLs.
 *
 * Page bodies may use {{legal_name}}, {{support_email}} and {{phone}}; they are replaced with the
 * company details from Site settings whenever the page is shown. The street address is on no web page
 * (owner, 2026-12-04): a page that still carries {{address}} prints nothing in its place.
 */
require_once __DIR__.'/lib.php';

/* ---------------------------------------------------------------- company details */

function company_defaults(): array
{
    return [
        'legal_name' => 'Upward Biotechnology International',
        'address' => '391 E. Las Colinas Blvd, Irving, TX 75039',
        'support_email' => 'support@livingupward.com',
        'phone' => '',
        'whatsapp' => '',
        /* the sender address on Nigerian shipping labels (owner, 2026-12-03); editable in Site settings */
        'ship_from_ng' => '104 Obafemi Awolowo Street, Ikeja, Lagos, Nigeria', 'ship_phone_ng' => '',
        'statement' => 'UPWARD INTERNATIONAL',
        'instagram' => '', 'facebook' => '', 'tiktok' => '', 'youtube' => '', 'x' => '', 'pinterest' => '', 'linkedin' => '',
    ];
}

/* A company detail from Site settings; when it is blank, $default, then the built-in value. */
function company_setting(string $key, string $default = ''): string
{
    $value = function_exists('setting') ? setting('content.company.'.$key, null) : null;
    $value = is_scalar($value) ? trim((string)$value) : '';
    if ($value !== '') return $value;
    if ($default !== '') return $default;
    return company_defaults()[$key] ?? '';
}

function content_placeholders(): array
{
    return [
        '{{legal_name}}' => esc(company_setting('legal_name')),
        '{{support_email}}' => esc(company_setting('support_email')),
        '{{phone}}' => esc(company_setting('phone')),
        '{{money_back_days}}' => function_exists('money_back_days') ? (string)money_back_days() : '30',
        '{{free_shipping_line}}' => content_free_shipping_line(),
        /* the offers, each from its own setting, so the policies say what the site says (go-live audit 2026-11-12, #27) */
        '{{welcome_offer_line}}' => esc(content_offer_text('welcome')),
        '{{mix_save_line}}' => esc(content_offer_text('mix')),
        '{{smartship_interval_days}}' => (string)(function_exists('smartship_interval_days') ? smartship_interval_days() : 30),
        '{{smartship_saving_line}}' => esc(content_smartship_saving_line()),
    ];
}

/* "Smartship orders in the United States save 10% on every delivery, for as long as the Smartship stays active. " from the
   customer Smartship percent and the countries it applies in (Admin > Pricing), with a space after it; '' while no percent
   is saved or no country gets it, so the policy never names a saving the bag does not give. */
function content_smartship_saving_line(): string
{
    $pct = function_exists('subscription_discount_percent') ? subscription_discount_percent() : null;
    if ($pct === null || !function_exists('pricing_customer_smartship_countries') || !function_exists('country_get')) return '';
    $names = [];
    foreach (pricing_customer_smartship_countries() as $code) {
        $country = country_get($code);
        if ($country && (int)($country['enabled'] ?? 0) === 1) $names[] = $code === 'US' ? 'the United States' : (string)$country['name'];
    }
    if (!$names) return '';
    $where = count($names) < 2 ? $names[0] : implode(', ', array_slice($names, 0, -1)).' and '.end($names);
    return 'Smartship orders in '.$where.' save '.rtrim(rtrim(number_format((float)$pct, 1), '0'), '.').'% on every delivery, for as long as the Smartship stays active. ';
}

/* The line that opens the Promotional details for a visitor in a country where those offers do not run (plan_shop.php):
   the page describes the offers as they are set, so it must not read as if they applied there. '' everywhere else. */
function content_offer_note(string $slug): string
{
    if ($slug !== 'promotions' || !function_exists('retail_offers_on') || retail_offers_on()) return '';
    $name = trim((string)(country_current()['name'] ?? '')) ?: 'your country';
    return '<p><b>In '.esc($name).', the price shown on each bottle is the price you pay.</b> The welcome code and Mix &amp; save below run in our retail countries only, so they do not apply to your order.</p>';
}

/* The welcome offer and the Mix & save tiers in the words every page uses (m/inc/offers.php), with a plain fallback
   when the offer is switched off. */
function content_offer_text(string $which): string
{
    @include_once __DIR__.'/offers.php';
    /* the terms describe the offers as they are set; where they do not run, the page says so first (content_offer_note()) */
    if ($which === 'welcome') {
        $line = function_exists('welcome_offer_line') ? (string)catalog_everything(static fn() => welcome_offer_line()) : '';
        return $line !== '' ? $line : 'a saving on your first order';
    }
    $line = function_exists('routine_statement') ? (string)catalog_everything(static fn() => routine_statement()) : '';
    return $line !== '' ? $line : 'Mixing two or more bottles in one order lowers the price of each';
}

/* "US orders of $100.00 or more and Nigeria orders of ₦150,000 or more ship free.", with what the amount is measured
   on, from the delivery zones; '' when no zone offers it. */
function content_free_shipping_line(): string
{
    if (!function_exists('shipping_free_from') || !function_exists('countries_all')) return '';
    $parts = [];
    $always = [];
    foreach (countries_all(true) as $c) {
        if (function_exists('shipping_always_free') && shipping_always_free((string)$c['country_code'])) { $always[] = $c['country_code'] === 'US' ? 'US' : (string)$c['name']; continue; }
        $free = shipping_free_from((string)$c['country_code']);
        if ($free === null && function_exists('pricing_free_shipping_threshold')) $free = pricing_free_shipping_threshold($c);
        if ($free !== null && $free > 0) $parts[] = ($c['country_code'] === 'US' ? 'US' : $c['name']).' orders of '.money_in((float)$free, (string)$c['currency']).' or more';
    }
    $lead = $always ? esc('Every '.implode(' and ', $always).' order ships free.') : '';
    if (!$parts) return $lead;
    return ($lead !== '' ? $lead.' ' : '').esc(implode(' and ', $parts).' ship free, counted after savings and codes.');
}
/* Fill the company placeholders in stored (already sanitised) HTML. A part of a page between {{program_only}} and
   {{/program_only}} is printed only where the Brand Partner program runs (go-live audit 2026-11-12, #28 and #79). */
function content_render(string $html): string
{
    if (strpos($html, '{{program_only}}') !== false) {
        $shown = content_program_shown();
        $html = (string)preg_replace('~<p>\s*(\{\{/?program_only\}\})\s*</p>~', '$1', $html);   /* a marker saved in a paragraph of its own */
        $html = (string)preg_replace_callback('~\{\{program_only\}\}\n?(.*?)\{\{/program_only\}\}\n?~s',
            static fn(array $m): string => $shown ? $m[1] : '', $html);
        /* removing a marker can cut an attribute in two (a marker hidden in a title, say): what is left is cleaned
           again with the same rules as on save, so it can never become markup that runs (security review 2026-12-03) */
        $html = content_sanitize_html($html);
    }
    /* the street address stays off the website, like Seed, IM8 and UMZU (owner, 2026-12-04): an {{address}} left in a
       page goes, with the comma, dot or dash that led into it; a dash after it becomes a colon ("Name: email"). Emails
       read the address from Site settings themselves, as CAN-SPAM asks (m/inc/mailer.php). */
    if (strpos($html, '{{address}}') !== false) $html = (string)preg_replace(['~\s*(?:,|\x{00B7}|&middot;)?\s*\{\{address\}\}\s*(?:\x{2014}|&mdash;)\s*~u', '~\s*(?:,|\x{00B7}|&middot;|\x{2014}|&mdash;)?\s*\{\{address\}\}~u'], [': ', ''], $html);
    return strtr($html, content_placeholders());
}

/* Who sees the program-only parts of a page: a visitor the site shows the Brand Partner program to (mlm_shown()), and
   the admin editor's preview, which shows the whole page. */
function content_program_shown(): bool
{
    if (strncmp((string)($_SERVER['SCRIPT_NAME'] ?? ''), '/m/admin/', 9) === 0) return true;
    return function_exists('mlm_shown') && mlm_shown();
}

/* The name of the person saving, for audit columns. */
function content_operator(): string
{
    $id = function_exists('admin_operator_id') ? (string)admin_operator_id() : '';
    return $id !== '' ? $id : 'legacy-admin';
}

/* ---------------------------------------------------------------- HTML sanitiser */

/* Allowed tags => allowed attributes. Everything else is unwrapped (text kept) or, for the
   tags in content_dropped_tags(), removed together with its content. */
function content_allowed_tags(): array
{
    return [
        'p' => [], 'br' => [], 'hr' => [], 'h2' => [], 'h3' => [], 'h4' => [],
        'ul' => [], 'ol' => ['start'], 'li' => [], 'dl' => [], 'dt' => [], 'dd' => [],
        'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [], 'small' => [], 'sub' => [], 'sup' => [],
        'blockquote' => [], 'code' => [], 'pre' => [], 'span' => [], 'div' => [], 'figure' => [], 'figcaption' => [],
        'a' => ['href', 'title', 'target'],
        'img' => ['src', 'alt', 'title', 'width', 'height'],
        'table' => [], 'caption' => [], 'thead' => [], 'tbody' => [], 'tfoot' => [], 'tr' => [],
        'th' => ['colspan', 'rowspan', 'scope'], 'td' => ['colspan', 'rowspan'],
    ];
}

function content_dropped_tags(): array
{
    return ['script', 'style', 'iframe', 'frame', 'frameset', 'object', 'embed', 'applet', 'form', 'input',
        'button', 'select', 'option', 'optgroup', 'textarea', 'svg', 'math', 'template', 'noscript', 'link', 'meta',
        'base', 'head', 'title', 'audio', 'video', 'source', 'track', 'canvas', 'portal', 'dialog', 'xml'];
}

/* A URL that is safe in href (http, https, mailto, tel, relative, #fragment) or src
   (http, https, relative). Returns the cleaned URL, or null when it is not allowed.
   Control characters and spaces are removed first, because browsers ignore them inside a
   scheme ("java\tscript:"). */
function content_url_allowed(string $url, bool $image = false): ?string
{
    $clean = (string)preg_replace('/[\x00-\x20\x7f]+/', '', $url);
    if ($clean === '' || strlen($clean) > 2000) return null;
    if (preg_match('/^([a-z][a-z0-9+.\-]*):/i', $clean, $m)) {
        $allowed = $image ? ['http', 'https'] : ['http', 'https', 'mailto', 'tel'];
        return in_array(strtolower($m[1]), $allowed, true) ? $clean : null;
    }
    /* No scheme: a colon before the first / ? or # would still be read as one. */
    $head = substr($clean, 0, strcspn($clean, '/?#'));
    if (strpos($head, ':') !== false) return null;
    if ($image && strpos($clean, '//') !== 0 && $clean[0] !== '/') return null;
    return $clean;
}

function content_sanitize_html(string $html): string
{
    $html = str_replace(["\r\n", "\r"], "\n", $html);
    if (trim($html) === '') return '';
    if (!class_exists('DOMDocument')) {
        /* Without the DOM extension nothing is trusted: show the text as text. */
        return '<p>'.nl2br(esc(strip_tags($html)), false).'</p>';
    }
    /* Document-level tags in pasted HTML would end the body early and drop what follows. */
    $html = (string)preg_replace('~</?(?:html|body|head)\b[^>]*>~i', '', $html);
    $html = (string)mb_convert_encoding($html, 'UTF-8', 'UTF-8');
    $html = mb_encode_numericentity($html, [0x80, 0x10FFFF, 0, 0x1FFFFF], 'UTF-8');
    $doc = new DOMDocument();
    $previous = libxml_use_internal_errors(true);
    $loaded = $doc->loadHTML('<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>'.$html.'</body></html>', LIBXML_NONET | LIBXML_COMPACT);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    if (!$loaded) return '';
    $body = $doc->getElementsByTagName('body')->item(0);
    if (!$body) return '';
    return trim(content_sanitize_children($body, 0));
}

function content_sanitize_children(DOMNode $parent, int $depth): string
{
    if ($depth > 40) return '';
    $allowed = content_allowed_tags();
    $dropped = content_dropped_tags();
    $out = '';
    foreach ($parent->childNodes as $child) {
        if ($child instanceof DOMText) {
            $out .= esc($child->nodeValue);
            continue;
        }
        if (!$child instanceof DOMElement) continue;               /* comments, processing instructions */
        $tag = strtolower($child->tagName);
        if (in_array($tag, $dropped, true)) continue;
        if ($tag === 'h1') $tag = 'h2';                            /* the page title is the only h1 */
        if (!isset($allowed[$tag])) {
            $out .= content_sanitize_children($child, $depth + 1);
            continue;
        }
        $attributes = content_sanitize_attributes($tag, $child);
        if ($attributes === null) {
            if ($tag === 'a') $out .= content_sanitize_children($child, $depth + 1);
            continue;                                              /* an image without a safe source */
        }
        $out .= '<'.$tag.$attributes.'>';
        if (!in_array($tag, ['br', 'hr', 'img'], true)) {
            $out .= content_sanitize_children($child, $depth + 1).'</'.$tag.'>';
        }
    }
    return $out;
}

/* Allowed attributes as a string (' href="..."'), or null for a link or image whose URL is not allowed. */
function content_sanitize_attributes(string $tag, DOMElement $element): ?string
{
    $kept = [];
    foreach (content_allowed_tags()[$tag] as $name) {
        if (!$element->hasAttribute($name)) continue;
        /* a program marker belongs in text only: inside an attribute it could cut the attribute when the page renders */
        $value = trim(str_replace(['{{program_only}}', '{{/program_only}}'], '', $element->getAttribute($name)));
        switch ($name) {
            case 'href': $value = content_url_allowed($value, false); break;
            case 'src': $value = content_url_allowed($value, true); break;
            case 'width': case 'height': case 'colspan': case 'rowspan': case 'start':
                $value = preg_match('/^\d{1,4}$/', $value) ? $value : null; break;
            case 'scope':
                $value = in_array(strtolower($value), ['row', 'col', 'rowgroup', 'colgroup'], true) ? strtolower($value) : null; break;
            case 'target': $value = $value === '_blank' ? '_blank' : null; break;
            default: $value = mb_substr($value, 0, 300);
        }
        if ($value !== null && $value !== '') $kept[$name] = $value;
    }
    if ($tag === 'a' && !isset($kept['href'])) return null;
    if ($tag === 'img' && !isset($kept['src'])) return null;
    if (isset($kept['target'])) $kept['rel'] = 'noopener noreferrer';
    $out = '';
    foreach ($kept as $name => $value) $out .= ' '.$name.'="'.esc($value).'"';
    return $out;
}

/* Text typed in an admin box. Plain text becomes paragraphs (blank line = new paragraph,
   line break = <br>); text with only inline tags (<b>, <a>...) gets the same paragraphs;
   anything with block tags is taken as written. The result is always sanitised. */
function content_body_from_input(string $raw): string
{
    $raw = trim(str_replace(["\r\n", "\r"], "\n", $raw));
    if ($raw === '') return '';
    $hasTags = (bool)preg_match('/<[a-z!\/]/i', $raw);
    $hasBlocks = (bool)preg_match('~<(?:p|h[1-6]|ul|ol|li|dl|table|div|blockquote|pre|br|hr|figure)\b~i', $raw);
    if (!$hasBlocks) {
        $html = '';
        foreach (preg_split('/\n{2,}/', $raw) ?: [] as $paragraph) {
            $paragraph = trim($paragraph);
            if ($paragraph !== '') $html .= '<p>'.nl2br($hasTags ? $paragraph : esc($paragraph), false).'</p>';
        }
        $clean = content_sanitize_html($html);
    } else {
        $clean = content_sanitize_html($raw);
    }
    /* Markup with no text and no image left (for example only a script) counts as empty. */
    $visible = trim(html_entity_decode(strip_tags($clean, '<img>'), ENT_QUOTES | ENT_HTML5, 'UTF-8'), " \t\n\r\0\x0B\u{00A0}");
    return $visible === '' ? '' : $clean;
}

/* Reading styles for page, policy, news and FAQ bodies (class "legal-body"). */
function content_body_css(): string
{
    return '<style>.legal-body{color:#454f47;line-height:1.7;font-size:1rem}'
        .'.legal-body h2{font-family:var(--font);font-weight:600;font-size:1.35rem;color:var(--ink);margin:1.9rem 0 .5rem}'
        .'.legal-body h3{font-family:var(--font);font-weight:600;font-size:1.12rem;color:var(--ink);margin:1.4rem 0 .4rem}'
        .'.legal-body h4{font-weight:700;font-size:1rem;color:var(--ink);margin:1.2rem 0 .3rem}'
        .'.legal-body p{margin-bottom:1rem}.legal-body ul,.legal-body ol{margin:0 0 1.1rem 1.2rem}.legal-body li{margin-bottom:.45rem}'
        .'.legal-body a{color:var(--forest);font-weight:600}'
        .'.legal-body code{background:var(--bone);padding:.1rem .35rem;border-radius:4px;font-size:.85em}'
        .'.legal-body blockquote{border-left:3px solid var(--line);padding-left:1rem;margin:0 0 1rem;color:var(--muted)}'
        .'.legal-body table{width:100%;border-collapse:collapse;margin:0 0 1.2rem;font-size:.92rem}'
        .'.legal-body th,.legal-body td{border:1px solid var(--line);padding:.5rem .6rem;text-align:left;vertical-align:top}'
        .'.legal-body img{max-width:100%;height:auto;border-radius:10px}'
        .'.content-meta{color:var(--muted);font-size:.85rem}</style>';
}

/* ---------------------------------------------------------------- small helpers */

function content_slug(string $value, int $max = 80): string
{
    $slug = trim((string)preg_replace('~[^a-z0-9]+~', '-', strtolower(trim($value))), '-');
    return trim(substr($slug, 0, $max), '-');
}

function content_statuses(): array
{
    return ['draft', 'published'];
}

/* 'YYYY-MM-DDTHH:MM' (datetime-local) or 'YYYY-MM-DD HH:MM[:SS]' to 'Y-m-d H:i:s'; '' to null. */
function content_datetime_input(string $value): ?string
{
    $value = trim(str_replace('T', ' ', $value));
    if ($value === '') return null;
    foreach (['Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d'] as $format) {
        $date = DateTime::createFromFormat('!'.$format, $value);
        if ($date && $date->format($format) === $value) return $date->format('Y-m-d H:i:s');
    }
    throw new InvalidArgumentException('Dates must look like 2026-10-05 09:30.');
}

function content_date_input(string $value): ?string
{
    $value = trim($value);
    if ($value === '') return null;
    $date = DateTime::createFromFormat('!Y-m-d', $value);
    if (!$date || $date->format('Y-m-d') !== $value) throw new InvalidArgumentException('Dates must look like 2026-10-05.');
    return $value;
}

/* For datetime-local inputs. */
function content_datetime_local(?string $value): string
{
    $value = trim((string)$value);
    return $value === '' ? '' : str_replace(' ', 'T', substr($value, 0, 16));
}

function content_display_date(?string $value, string $format = 'F j, Y'): string
{
    $time = $value ? strtotime($value) : false;
    return $time ? date($format, $time) : '';
}

function content_db_now(mysqli $db): string
{
    $result = $db->query('SELECT NOW()');
    $row = $result ? $result->fetch_row() : null;
    return $row ? (string)$row[0] : date('Y-m-d H:i:s');
}

function content_rows(mysqli $db, string $sql, string $types = '', array $params = []): array
{
    $stmt = $db->prepare($sql);
    if (!$stmt) return [];
    if ($types !== '') $stmt->bind_param($types, ...$params);
    if (!$stmt->execute()) return [];
    $result = $stmt->get_result();
    $rows = [];
    if ($result) while ($row = $result->fetch_assoc()) $rows[] = $row;
    $stmt->close();
    return $rows;
}

function content_row(mysqli $db, string $sql, string $types = '', array $params = []): ?array
{
    $rows = content_rows($db, $sql, $types, $params);
    return $rows[0] ?? null;
}

function content_execute(mysqli $db, string $sql, string $types, array $params): int
{
    $stmt = $db->prepare($sql);
    if (!$stmt) throw new RuntimeException('The content tables are not ready. Run the database migrations.');
    if ($types !== '') $stmt->bind_param($types, ...$params);
    if (!$stmt->execute()) throw new RuntimeException('The change could not be saved.');
    $affected = $stmt->affected_rows;
    $stmt->close();
    return (int)$affected;
}

/* ---------------------------------------------------------------- pages and versions */

/* The published page for a slug, ready to print, or null. */
function content_page(string $slug): ?array
{
    $db = function_exists('db') ? db() : null;
    $slug = content_slug($slug);
    if (!$db || $slug === '') return null;
    $row = content_row($db, "SELECT slug,title,body_html,updated_at FROM m_content_pages WHERE slug=? AND status='published' LIMIT 1", 's', [$slug]);
    if (!$row) return null;
    return ['slug' => $row['slug'], 'title' => (string)$row['title'], 'body_html' => content_offer_note((string)$row['slug']).content_render((string)$row['body_html']), 'updated_at' => (string)$row['updated_at']];
}

/* The published page, or the built-in policy text for the legal slugs when the page is
   missing or unpublished. */
function content_page_or_builtin(string $slug): ?array
{
    $page = content_page($slug);
    if ($page) return $page + ['builtin' => false];
    $builtin = content_builtin_pages()[content_slug($slug)] ?? null;
    if (!$builtin) return null;
    return ['slug' => content_slug($slug), 'title' => $builtin['title'], 'body_html' => content_offer_note(content_slug($slug)).content_render($builtin['body_html']), 'updated_at' => '2026-07-24 00:00:00', 'builtin' => true];
}

function content_pages_list(mysqli $db): array
{
    return content_rows($db, 'SELECT id,slug,title,status,current_version,updated_by,updated_at FROM m_content_pages ORDER BY title ASC');
}

function content_page_find(mysqli $db, int $id): ?array
{
    return content_row($db, 'SELECT * FROM m_content_pages WHERE id=? LIMIT 1', 'i', [$id]);
}

function content_page_versions(mysqli $db, int $pageId): array
{
    return content_rows($db, 'SELECT version_no,slug,title,status,saved_by,note,restored_from,created_at,CHAR_LENGTH(body_html) body_chars FROM m_content_page_versions WHERE page_id=? ORDER BY version_no DESC', 'i', [$pageId]);
}

function content_page_version(mysqli $db, int $pageId, int $versionNo): ?array
{
    return content_row($db, 'SELECT * FROM m_content_page_versions WHERE page_id=? AND version_no=? LIMIT 1', 'ii', [$pageId, $versionNo]);
}

/*
 * Create or update a page. $input: id (0 = new), slug, title, body (HTML or plain text),
 * status. Every change writes a new version; a save that changes nothing writes none.
 * Returns ['id'=>int,'version'=>int,'changed'=>bool]. Throws InvalidArgumentException with a
 * message for the editor when the input is not acceptable.
 */
function content_page_save(mysqli $db, array $input, string $operator, string $note = '', ?int $restoredFrom = null): array
{
    $operator = substr(trim($operator), 0, 110);
    if ($operator === '') throw new InvalidArgumentException('An operator is required.');
    $id = (int)($input['id'] ?? 0);
    $title = trim((string)($input['title'] ?? ''));
    $slug = content_slug((string)($input['slug'] ?? ''));
    if ($slug === '') $slug = content_slug($title);
    $status = (string)($input['status'] ?? 'draft');
    $body = content_body_from_input((string)($input['body'] ?? ''));
    if ($title === '' || mb_strlen($title) > 190) throw new InvalidArgumentException('A title of up to 190 characters is required.');
    if ($slug === '') throw new InvalidArgumentException('The page address (slug) needs letters or numbers.');
    if (!in_array($status, content_statuses(), true)) throw new InvalidArgumentException('Choose draft or published.');
    if ($body === '') throw new InvalidArgumentException('The page body is empty after removing unsafe markup.');
    if (strlen($body) > 1000000) throw new InvalidArgumentException('The page body is too long.');
    $note = substr(trim($note), 0, 255);

    if (!$db->begin_transaction()) throw new RuntimeException('Could not start saving the page.');
    try {
        $clash = content_row($db, 'SELECT id FROM m_content_pages WHERE slug=? AND id<>? LIMIT 1', 'si', [$slug, $id]);
        if ($clash) throw new InvalidArgumentException('Another page already uses the address "'.$slug.'".');
        if ($id > 0) {
            $current = content_row($db, 'SELECT * FROM m_content_pages WHERE id=? LIMIT 1 FOR UPDATE', 'i', [$id]);
            if (!$current) throw new InvalidArgumentException('That page no longer exists.');
            if ($current['slug'] === $slug && $current['title'] === $title && $current['body_html'] === $body && $current['status'] === $status && $restoredFrom === null) {
                $db->commit();
                return ['id' => $id, 'version' => (int)$current['current_version'], 'changed' => false];
            }
            $version = (int)$current['current_version'] + 1;
            content_execute($db, 'UPDATE m_content_pages SET slug=?,title=?,body_html=?,status=?,current_version=?,updated_by=? WHERE id=?', 'ssssisi', [$slug, $title, $body, $status, $version, $operator, $id]);
        } else {
            $version = 1;
            content_execute($db, 'INSERT INTO m_content_pages (slug,title,body_html,status,current_version,updated_by) VALUES (?,?,?,?,?,?)', 'ssssis', [$slug, $title, $body, $status, $version, $operator]);
            $id = (int)$db->insert_id;
        }
        content_execute($db, 'INSERT INTO m_content_page_versions (page_id,version_no,slug,title,body_html,status,saved_by,note,restored_from) VALUES (?,?,?,?,?,?,?,?,?)', 'iissssssi', [$id, $version, $slug, $title, $body, $status, $operator, $note, $restoredFrom]);
        if (!$db->commit()) throw new RuntimeException('The page could not be saved.');
    } catch (Throwable $error) {
        $db->rollback();
        throw $error;
    }
    return ['id' => $id, 'version' => $version, 'changed' => true];
}

/* Restore an earlier version: its title and body become a new version. The page keeps its
   current address and status. */
function content_page_restore(mysqli $db, int $pageId, int $versionNo, string $operator): array
{
    $page = content_page_find($db, $pageId);
    $old = content_page_version($db, $pageId, $versionNo);
    if (!$page || !$old) throw new InvalidArgumentException('That version does not exist.');
    return content_page_save($db, [
        'id' => $pageId, 'slug' => $page['slug'], 'title' => $old['title'], 'body' => $old['body_html'], 'status' => $page['status'],
    ], $operator, 'Restored version '.$versionNo, $versionNo);
}

/* ---------------------------------------------------------------- FAQ */

/* Published FAQ entries grouped: [group name => [entries]], groups in their lowest sort order. */
function content_faq_published(): array
{
    $db = function_exists('db') ? db() : null;
    if (!$db) return [];
    $groups = [];
    foreach (content_rows($db, "SELECT id,group_name,question,answer_html,sort_order FROM m_content_faq WHERE status='published' ORDER BY sort_order ASC,id ASC") as $row) {
        $row['answer_html'] = content_render((string)$row['answer_html']);
        $groups[(string)$row['group_name']][] = $row;
    }
    return $groups;
}

function content_faq_all(mysqli $db): array
{
    return content_rows($db, 'SELECT * FROM m_content_faq ORDER BY group_name ASC,sort_order ASC,id ASC');
}

function content_faq_find(mysqli $db, int $id): ?array
{
    return content_row($db, 'SELECT * FROM m_content_faq WHERE id=? LIMIT 1', 'i', [$id]);
}

function content_faq_save(mysqli $db, array $input, string $operator): int
{
    $id = (int)($input['id'] ?? 0);
    $group = trim((string)($input['group_name'] ?? ''));
    $question = trim((string)($input['question'] ?? ''));
    $answer = content_body_from_input((string)($input['answer'] ?? ''));
    $sort = max(-9999, min(9999, (int)($input['sort_order'] ?? 100)));
    $status = (string)($input['status'] ?? 'draft');
    if ($group === '' || mb_strlen($group) > 80) throw new InvalidArgumentException('A group of up to 80 characters is required.');
    if ($question === '' || mb_strlen($question) > 255) throw new InvalidArgumentException('A question of up to 255 characters is required.');
    if ($answer === '') throw new InvalidArgumentException('The answer is empty after removing unsafe markup.');
    if (strlen($answer) > 60000) throw new InvalidArgumentException('The answer is too long.');
    if (!in_array($status, content_statuses(), true)) throw new InvalidArgumentException('Choose draft or published.');
    $operator = substr($operator, 0, 110);
    if ($id > 0) {
        if (!content_faq_find($db, $id)) throw new InvalidArgumentException('That entry no longer exists.');
        content_execute($db, 'UPDATE m_content_faq SET group_name=?,question=?,answer_html=?,sort_order=?,status=?,updated_by=? WHERE id=?', 'sssissi', [$group, $question, $answer, $sort, $status, $operator, $id]);
        return $id;
    }
    content_execute($db, 'INSERT INTO m_content_faq (group_name,question,answer_html,sort_order,status,updated_by) VALUES (?,?,?,?,?,?)', 'sssiss', [$group, $question, $answer, $sort, $status, $operator]);
    return (int)$db->insert_id;
}

function content_faq_delete(mysqli $db, int $id): bool
{
    return content_execute($db, 'DELETE FROM m_content_faq WHERE id=?', 'i', [$id]) === 1;
}

/* ---------------------------------------------------------------- news */

function content_news_published(int $limit = 20, int $offset = 0, string $category = ''): array
{
    $db = function_exists('db') ? db() : null;
    if (!$db) return [];
    $limit = max(1, min(100, $limit));
    $offset = max(0, $offset);
    $cols = 'id,slug,title,summary,published_at,updated_at'.(content_news_blog_columns($db) ? ',category,author,image,product_sku,read_minutes' : '');
    if ($category !== '' && content_news_blog_columns($db)) return content_rows($db, "SELECT {$cols} FROM m_content_news WHERE status='published' AND published_at IS NOT NULL AND published_at<=NOW() AND category=? ORDER BY published_at DESC,id DESC LIMIT ? OFFSET ?", 'sii', [$category, $limit, $offset]);
    return content_rows($db, "SELECT {$cols} FROM m_content_news WHERE status='published' AND published_at IS NOT NULL AND published_at<=NOW() ORDER BY published_at DESC,id DESC LIMIT ? OFFSET ?", 'ii', [$limit, $offset]);
}

function content_news_published_count(string $category = ''): int
{
    $db = function_exists('db') ? db() : null;
    if (!$db) return 0;
    $row = ($category !== '' && content_news_blog_columns($db))
        ? content_row($db, "SELECT COUNT(*) n FROM m_content_news WHERE status='published' AND published_at IS NOT NULL AND published_at<=NOW() AND category=?", 's', [$category])
        : content_row($db, "SELECT COUNT(*) n FROM m_content_news WHERE status='published' AND published_at IS NOT NULL AND published_at<=NOW()");
    return (int)($row['n'] ?? 0);
}

function content_news_published_one(string $slug): ?array
{
    $db = function_exists('db') ? db() : null;
    $slug = content_slug($slug, 100);
    if (!$db || $slug === '') return null;
    $cols = 'id,slug,title,summary,body_html,published_at,updated_at'.(content_news_blog_columns($db) ? ',category,author,image,product_sku,read_minutes' : '');
    $row = content_row($db, "SELECT {$cols} FROM m_content_news WHERE slug=? AND status='published' AND published_at IS NOT NULL AND published_at<=NOW() LIMIT 1", 's', [$slug]);
    if (!$row) return null;
    $row['body_html'] = content_render((string)$row['body_html']);
    return $row;
}

function content_news_all(mysqli $db): array
{
    return content_rows($db, 'SELECT id,slug,title,status,published_at,updated_by,updated_at'.(content_news_blog_columns($db) ? ',category,author,product_sku' : '').' FROM m_content_news ORDER BY COALESCE(published_at,created_at) DESC,id DESC LIMIT 500');
}

function content_news_find(mysqli $db, int $id): ?array
{
    return content_row($db, 'SELECT * FROM m_content_news WHERE id=? LIMIT 1', 'i', [$id]);
}

function content_news_save(mysqli $db, array $input, string $operator): int
{
    $id = (int)($input['id'] ?? 0);
    $title = trim((string)($input['title'] ?? ''));
    $slug = content_slug((string)($input['slug'] ?? ''), 100);
    if ($slug === '') $slug = content_slug($title, 100);
    $summary = trim((string)($input['summary'] ?? ''));
    $body = content_body_from_input((string)($input['body'] ?? ''));
    $status = (string)($input['status'] ?? 'draft');
    $publishedAt = content_datetime_input((string)($input['published_at'] ?? ''));
    if ($title === '' || mb_strlen($title) > 190) throw new InvalidArgumentException('A title of up to 190 characters is required.');
    if ($slug === '') throw new InvalidArgumentException('The post address (slug) needs letters or numbers.');
    if (mb_strlen($summary) > 400) throw new InvalidArgumentException('Keep the summary to 400 characters.');
    if ($body === '') throw new InvalidArgumentException('The post body is empty after removing unsafe markup.');
    if (strlen($body) > 1000000) throw new InvalidArgumentException('The post body is too long.');
    if (!in_array($status, content_statuses(), true)) throw new InvalidArgumentException('Choose draft or published.');
    if ($status === 'published' && $publishedAt === null) $publishedAt = content_db_now($db);
    $category = trim((string)($input['category'] ?? ''));
    if ($category !== '' && !isset(content_blog_categories()[$category])) throw new InvalidArgumentException('Choose a category from the list.');
    $author = trim((string)($input['author'] ?? ''));
    if (mb_strlen($author) > 80) throw new InvalidArgumentException('Keep the author line to 80 characters.');
    $image = trim((string)($input['image'] ?? ''));
    if ($image !== '' && (mb_strlen($image) > 255 || !preg_match('#^(https?://|/m/)#', $image))) throw new InvalidArgumentException('The picture must be an address starting with /m/ or http(s)://.');
    $productSku = trim((string)($input['product_sku'] ?? ''));
    if ($productSku !== '') { $known = false; foreach (product_lineup() as $e) if ($e['sku'] === $productSku) $known = true; if (!$known) throw new InvalidArgumentException('Choose a bottle from the list.'); }
    $readMinutes = max(1, (int)ceil(str_word_count(strip_tags($body)) / 200));
    $blogColumns = content_news_blog_columns($db);
    if (content_row($db, 'SELECT id FROM m_content_news WHERE slug=? AND id<>? LIMIT 1', 'si', [$slug, $id])) {
        throw new InvalidArgumentException('Another post already uses the address "'.$slug.'".');
    }
    $operator = substr($operator, 0, 110);
    if ($id > 0) {
        if (!content_news_find($db, $id)) throw new InvalidArgumentException('That post no longer exists.');
        if ($blogColumns) content_execute($db, 'UPDATE m_content_news SET slug=?,title=?,summary=?,body_html=?,status=?,published_at=?,updated_by=?,category=?,author=?,image=?,product_sku=?,read_minutes=? WHERE id=?', 'sssssssssssii', [$slug, $title, $summary, $body, $status, $publishedAt, $operator, $category, $author, $image, $productSku, $readMinutes, $id]);
        else content_execute($db, 'UPDATE m_content_news SET slug=?,title=?,summary=?,body_html=?,status=?,published_at=?,updated_by=? WHERE id=?', 'sssssssi', [$slug, $title, $summary, $body, $status, $publishedAt, $operator, $id]);
        return $id;
    }
    if ($blogColumns) content_execute($db, 'INSERT INTO m_content_news (slug,title,summary,body_html,status,published_at,updated_by,category,author,image,product_sku,read_minutes) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)', 'sssssssssssi', [$slug, $title, $summary, $body, $status, $publishedAt, $operator, $category, $author, $image, $productSku, $readMinutes]);
    else content_execute($db, 'INSERT INTO m_content_news (slug,title,summary,body_html,status,published_at,updated_by) VALUES (?,?,?,?,?,?,?)', 'sssssss', [$slug, $title, $summary, $body, $status, $publishedAt, $operator]);
    return (int)$db->insert_id;
}

/* The blog's categories: the key is stored on the post, the label is shown. */
function content_blog_categories(): array
{
    return ['heart' => 'Heart & circulation', 'pressure' => 'Blood pressure', 'sugar' => 'Blood sugar & energy', 'cells' => 'Cellular & immune', 'urinary' => 'Urinary comfort',
        'men' => "Men's vitality", 'detox' => 'Cleanse & digestion', 'nutrition' => 'Daily nutrition', 'metabolism' => 'Metabolism', 'label' => 'Reading the label', 'routine' => 'The routine', 'news' => 'News'];
}
/* True once migration 039 has added the blog columns (category, author, image, product_sku, read_minutes). */
function content_news_blog_columns(mysqli $db): bool
{
    static $has = null;
    if ($has !== null) return $has;
    $r = $db->query("SHOW COLUMNS FROM m_content_news LIKE 'category'");
    return $has = ($r && $r->num_rows > 0);
}
function content_news_category_counts(): array
{
    $db = db(); $out = [];
    if (!$db || !content_news_blog_columns($db)) return $out;
    foreach (content_rows($db, "SELECT category, COUNT(*) n FROM m_content_news WHERE status='published' AND published_at IS NOT NULL AND published_at<=NOW() AND category<>'' GROUP BY category") as $r) $out[(string)$r['category']] = (int)$r['n'];
    return $out;
}
/* Posts to read next: the same category first, then the newest, never the post itself. */
function content_news_related(array $post, int $limit = 3): array
{
    $db = db(); if (!$db) return [];
    $slug = (string)($post['slug'] ?? ''); $category = (string)($post['category'] ?? '');
    $out = [];
    if ($category !== '') foreach (content_news_published($limit + 1, 0, $category) as $r) { if ($r['slug'] !== $slug) $out[$r['slug']] = $r; if (count($out) >= $limit) break; }
    if (count($out) < $limit) foreach (content_news_published($limit + 1, 0) as $r) { if ($r['slug'] !== $slug && !isset($out[$r['slug']])) $out[$r['slug']] = $r; if (count($out) >= $limit) break; }
    return array_values($out);
}
/* The post before and after this one in publish order. */
function content_news_adjacent(array $post): array
{
    $db = db(); $at = (string)($post['published_at'] ?? ''); $id = (int)($post['id'] ?? 0);
    if (!$db || $at === '') return ['prev' => null, 'next' => null];
    $prev = content_row($db, "SELECT slug,title FROM m_content_news WHERE status='published' AND published_at IS NOT NULL AND published_at<=NOW() AND (published_at<? OR (published_at=? AND id<?)) ORDER BY published_at DESC,id DESC LIMIT 1", 'ssi', [$at, $at, $id]);
    $next = content_row($db, "SELECT slug,title FROM m_content_news WHERE status='published' AND published_at IS NOT NULL AND published_at<=NOW() AND (published_at>? OR (published_at=? AND id>?)) ORDER BY published_at ASC,id ASC LIMIT 1", 'ssi', [$at, $at, $id]);
    return ['prev' => $prev, 'next' => $next];
}
function content_news_delete(mysqli $db, int $id): bool
{
    return content_execute($db, 'DELETE FROM m_content_news WHERE id=?', 'i', [$id]) === 1;
}

/* ---------------------------------------------------------------- homepage banners */

/* Store an uploaded banner image the way product photos are stored (UPLOAD_DIR, served by
   /m/img.php). Returns the file name, null when no file was sent; throws on a bad file. */
function content_banner_store_upload(string $field = 'image_file'): ?string
{
    if (empty($_FILES[$field]) || (int)($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    $file = $_FILES[$field];
    if ((int)$file['error'] !== UPLOAD_ERR_OK) throw new InvalidArgumentException('The image did not upload. Try again.');
    if ((int)$file['size'] <= 0 || (int)$file['size'] > 6 * 1024 * 1024) throw new InvalidArgumentException('Images must be 6 MB or smaller.');
    $finfo = function_exists('finfo_open') ? finfo_open(FILEINFO_MIME_TYPE) : false;
    $mime = $finfo ? (string)finfo_file($finfo, (string)$file['tmp_name']) : '';
    if ($finfo) finfo_close($finfo);
    $extension = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if (!$extension) throw new InvalidArgumentException('Use a JPEG, PNG or WebP image.');
    $directory = content_upload_dir();
    if ($directory === '') throw new RuntimeException('UPLOAD_DIR is not set, so images cannot be stored.');
    if (!is_dir($directory)) @mkdir($directory, 0775, true);
    if (!is_dir($directory) || !is_writable($directory)) throw new RuntimeException('The image folder is not writable.');
    $name = 'banner_'.bin2hex(random_bytes(8)).'.'.$extension;
    if (!@move_uploaded_file((string)$file['tmp_name'], $directory.'/'.$name)) throw new RuntimeException('The image could not be stored.');
    return $name;
}

/* The folder product photos use (served by /m/img.php). */
function content_upload_dir(): string
{
    $directory = rtrim((string)(getenv('UPLOAD_DIR') ?: ''), '/\\');
    if ($directory === '' && !app_is_production()) $directory = sys_get_temp_dir().'/upward-product-images';
    return $directory;
}

/* Remove a banner image stored by this request when the save that needed it failed. */
function content_banner_discard_upload(string $name): void
{
    $name = basename($name);
    $directory = content_upload_dir();
    if ($directory !== '' && strpos($name, 'banner_') === 0 && is_file($directory.'/'.$name)) @unlink($directory.'/'.$name);
}

function content_image_url(string $file): string
{
    $file = basename(trim($file));
    return $file === '' ? '' : '/m/img.php?f='.rawurlencode($file);
}

/* Banners that are published and inside their schedule now, in display order. */
function content_banners_active(): array
{
    $db = function_exists('db') ? db() : null;
    if (!$db) return [];
    return content_rows($db, "SELECT id,headline,subline,image,image_alt,link_url,link_label FROM m_content_banners
        WHERE status='published' AND (starts_at IS NULL OR starts_at<=NOW()) AND (ends_at IS NULL OR ends_at>NOW())
        ORDER BY sort_order ASC,id ASC LIMIT 6");
}

function content_banners_all(mysqli $db): array
{
    return content_rows($db, 'SELECT * FROM m_content_banners ORDER BY sort_order ASC,id ASC');
}

function content_banner_find(mysqli $db, int $id): ?array
{
    return content_row($db, 'SELECT * FROM m_content_banners WHERE id=? LIMIT 1', 'i', [$id]);
}

function content_banner_save(mysqli $db, array $input, string $operator, ?string $image = null): int
{
    $id = (int)($input['id'] ?? 0);
    $headline = trim((string)($input['headline'] ?? ''));
    $subline = trim((string)($input['subline'] ?? ''));
    $alt = trim((string)($input['image_alt'] ?? ''));
    $linkRaw = trim((string)($input['link_url'] ?? ''));
    $link = $linkRaw === '' ? '' : content_url_allowed($linkRaw, false);
    $label = trim((string)($input['link_label'] ?? ''));
    $starts = content_datetime_input((string)($input['starts_at'] ?? ''));
    $ends = content_datetime_input((string)($input['ends_at'] ?? ''));
    $sort = max(-9999, min(9999, (int)($input['sort_order'] ?? 100)));
    $status = (string)($input['status'] ?? 'draft');
    $remove = !empty($input['remove_image']);
    if ($headline === '' || mb_strlen($headline) > 140) throw new InvalidArgumentException('A headline of up to 140 characters is required.');
    if (mb_strlen($subline) > 255) throw new InvalidArgumentException('Keep the supporting line to 255 characters.');
    if (mb_strlen($alt) > 190) throw new InvalidArgumentException('Keep the image description to 190 characters.');
    if ($link === null || strlen((string)$link) > 255) throw new InvalidArgumentException('The link must be a page on this site or an http(s) address.');
    if (mb_strlen($label) > 60) throw new InvalidArgumentException('Keep the link label to 60 characters.');
    if ($starts !== null && $ends !== null && $ends <= $starts) throw new InvalidArgumentException('The end must be after the start.');
    if (!in_array($status, content_statuses(), true)) throw new InvalidArgumentException('Choose draft or published.');
    $operator = substr($operator, 0, 110);
    if ($id > 0) {
        $current = content_banner_find($db, $id);
        if (!$current) throw new InvalidArgumentException('That banner no longer exists.');
        $file = $image ?? ($remove ? '' : (string)$current['image']);
        content_execute($db, 'UPDATE m_content_banners SET headline=?,subline=?,image=?,image_alt=?,link_url=?,link_label=?,starts_at=?,ends_at=?,sort_order=?,status=?,updated_by=? WHERE id=?',
            'ssssssssissi', [$headline, $subline, $file, $alt, $link, $label, $starts, $ends, $sort, $status, $operator, $id]);
        return $id;
    }
    $file = (string)($image ?? '');
    content_execute($db, 'INSERT INTO m_content_banners (headline,subline,image,image_alt,link_url,link_label,starts_at,ends_at,sort_order,status,updated_by) VALUES (?,?,?,?,?,?,?,?,?,?,?)',
        'ssssssssiss', [$headline, $subline, $file, $alt, $link, $label, $starts, $ends, $sort, $status, $operator]);
    return (int)$db->insert_id;
}

function content_banner_delete(mysqli $db, int $id): bool
{
    return content_execute($db, 'DELETE FROM m_content_banners WHERE id=?', 'i', [$id]) === 1;
}

/* The live homepage banners as HTML, or '' when none is scheduled now. */
function content_site_banner_html(): string
{
    $banners = content_banners_active();
    if (!$banners) return '';
    $cards = '';
    foreach ($banners as $banner) {
        $image = content_image_url((string)$banner['image']);
        $inner = ($image !== '' ? '<img class="cb-img" src="'.esc($image).'" alt="'.esc((string)$banner['image_alt']).'" loading="lazy">' : '')
            .'<span class="cb-copy"><span class="cb-head">'.esc((string)$banner['headline']).'</span>'
            .((string)$banner['subline'] !== '' ? '<span class="cb-sub">'.esc((string)$banner['subline']).'</span>' : '');
        $link = (string)$banner['link_url'] !== '' ? content_url_allowed((string)$banner['link_url']) : null;
        if ($link !== null) {
            $label = trim((string)$banner['link_label']) !== '' ? (string)$banner['link_label'] : 'Find out more';
            $cards .= '<a class="cb-banner" href="'.esc($link).'">'.$inner.'<span class="cb-cta">'.esc($label).' <span aria-hidden="true">&rarr;</span></span></span></a>';
        } else {
            $cards .= '<div class="cb-banner">'.$inner.'</span></div>';
        }
    }
    return '<section class="cb-banners" aria-label="Announcements"><div class="wrap cb-track'.(count($banners) === 1 ? ' cb-one' : '').'">'.$cards.'</div></section>'
        .'<style>.cb-banners{background:var(--bone,#f4eee2);padding:18px 0;border-bottom:1px solid var(--line,#e8e0d0)}'
        .'.cb-track{display:grid;grid-auto-flow:column;grid-auto-columns:minmax(300px,1fr);gap:16px;overflow-x:auto;scroll-snap-type:x mandatory;padding-bottom:4px}'
        .'.cb-track.cb-one{grid-auto-columns:1fr}'
        .'.cb-banner{display:flex;align-items:stretch;background:var(--paper,#fffdf8);border:1px solid var(--line,#e8e0d0);border-radius:16px;overflow:hidden;scroll-snap-align:start;color:var(--ink,#1d2a23);text-decoration:none;min-height:120px}'
        .'.cb-img{width:38%;max-width:240px;object-fit:cover;flex-shrink:0}'
        .'.cb-copy{display:flex;flex-direction:column;justify-content:center;gap:4px;padding:16px 20px}'
        .'.cb-head{font-family:var(--font);font-size:1.25rem;font-weight:600;line-height:1.2}'
        .'.cb-sub{font-size:.92rem;color:var(--muted,#6e776e)}'
        .'.cb-cta{font-weight:600;font-size:.86rem;color:var(--forest,#175c43);margin-top:4px}'
        .'a.cb-banner:hover .cb-cta{text-decoration:underline}'
        .'@media(max-width:720px){.cb-track{grid-auto-columns:86%}.cb-track.cb-one{grid-auto-columns:1fr}.cb-img{width:34%}}</style>';
}

/* ---------------------------------------------------------------- footer links */

function content_footer_links_default(): array
{
    return [
        ['label' => 'Contact us', 'url' => '/m/contact.php'],
        ['label' => 'FAQ', 'url' => '/m/faq.php'],
        ['label' => 'News', 'url' => '/m/news.php'],
        ['label' => 'Shipping', 'url' => '/m/legal.php?doc=shipping'],
        ['label' => 'Returns', 'url' => '/m/legal.php?doc=returns'],
        ['label' => 'Partner disclosure', 'url' => '/m/legal.php?doc=partner-disclosure'],
        ['label' => 'Income disclosure', 'url' => '/m/income-disclosure.php'],
    ];
}

/* The footer links from Site settings (label + URL), unsafe entries skipped. */
function content_footer_links(): array
{
    $links = function_exists('setting') ? setting('content.footer_links', null) : null;
    if (!is_array($links)) return content_footer_links_default();
    $clean = [];
    foreach ($links as $link) {
        if (!is_array($link)) continue;
        $label = trim((string)($link['label'] ?? ''));
        $url = content_url_allowed(trim((string)($link['url'] ?? '')));
        if ($label !== '' && $url !== null) $clean[] = ['label' => mb_substr($label, 0, 60), 'url' => $url];
    }
    return array_slice($clean, 0, 20);
}

/* Parse the editor's parallel label[] / url[] lists. Returns [links, errors]. */
function content_footer_links_parse(array $labels, array $urls): array
{
    $links = [];
    $errors = [];
    $count = max(count($labels), count($urls));
    for ($i = 0; $i < $count; $i++) {
        $label = trim((string)($labels[$i] ?? ''));
        $rawUrl = trim((string)($urls[$i] ?? ''));
        if ($label === '' && $rawUrl === '') continue;
        $url = content_url_allowed($rawUrl);
        if ($label === '' || mb_strlen($label) > 60) { $errors[] = 'Row '.($i + 1).': a label of up to 60 characters is required.'; continue; }
        if ($url === null || strlen($url) > 255) { $errors[] = 'Row '.($i + 1).': use a page on this site (/m/...) or an http(s), mailto: or tel: address.'; continue; }
        $links[] = ['label' => $label, 'url' => $url];
    }
    if (count($links) > 20) $errors[] = 'Keep the footer to 20 links.';
    return [$links, $errors];
}

/*
 * Save Site settings: company details (legal_name, address, support_email, phone) and the
 * footer links (footer_label[] / footer_url[]). Every change goes through setting_save()
 * (audited with the reason). Returns a list of errors; nothing is saved when there are any.
 */
function content_site_settings_save(mysqli $db, array $post, string $operator): array
{
    $errors = [];
    $reason = trim((string)($post['reason'] ?? ''));
    if ($reason === '') $errors[] = 'Give a reason for the change; it is kept in the audit log.';
    $company = [
        'legal_name' => trim((string)($post['legal_name'] ?? '')),
        'address' => trim((string)($post['address'] ?? '')),
        'support_email' => strtolower(trim((string)($post['support_email'] ?? ''))),
        'phone' => trim((string)($post['phone'] ?? '')),
        'whatsapp' => trim((string)($post['whatsapp'] ?? '')),
        'statement' => strtoupper(trim((string)($post['statement'] ?? ''))),
        /* the return address printed on shipping labels for Nigerian orders; blank uses the address above */
        'ship_from_ng' => trim((string)($post['ship_from_ng'] ?? '')),
        'ship_phone_ng' => trim((string)($post['ship_phone_ng'] ?? '')),
    ];
    foreach (['instagram', 'facebook', 'tiktok', 'youtube', 'x', 'pinterest', 'linkedin'] as $social) {
        $url = trim((string)($post[$social] ?? ''));
        if ($url !== '' && (!preg_match('~^https://[^\s]{4,255}$~', $url))) $errors[] = ucfirst($social).' must be a full https:// address, or blank.';
        $company[$social] = $url;
    }
    if ($company['whatsapp'] !== '' && !preg_match('/^\+?[0-9 ().\-]{7,24}$/', $company['whatsapp'])) $errors[] = 'The WhatsApp number may contain digits, spaces, + ( ) . and - only.';
    if (mb_strlen($company['statement']) > 40) $errors[] = 'Keep the card statement name to 40 characters.';
    if (mb_strlen($company['legal_name']) < 2 || mb_strlen($company['legal_name']) > 190) $errors[] = 'The legal name is required (up to 190 characters).';
    if (mb_strlen($company['address']) > 255) $errors[] = 'Keep the address to 255 characters.';
    if (!filter_var($company['support_email'], FILTER_VALIDATE_EMAIL) || strlen($company['support_email']) > 190) $errors[] = 'The support email must be a valid email address.';
    if ($company['phone'] !== '' && !preg_match('/^\+?[0-9 ().\-]{5,40}$/', $company['phone'])) $errors[] = 'The phone may contain digits, spaces, + ( ) . and - only.';
    if (mb_strlen($company['ship_from_ng']) > 255) $errors[] = 'Keep the Nigerian ship-from address to 255 characters.';
    if ($company['ship_phone_ng'] !== '' && !preg_match('/^\+?[0-9 ().\-]{5,40}$/', $company['ship_phone_ng'])) $errors[] = 'The Nigerian ship-from phone may contain digits, spaces, + ( ) . and - only.';
    [$links, $linkErrors] = content_footer_links_parse((array)($post['footer_label'] ?? []), (array)($post['footer_url'] ?? []));
    $errors = array_merge($errors, $linkErrors);
    if ($errors) return $errors;
    foreach ($company as $key => $value) setting_save($db, 'content.company.'.$key, $value, $operator, $reason);
    setting_save($db, 'content.footer_links', $links, $operator, $reason);
    return [];
}

/* ---------------------------------------------------------------- contact form */

function content_contact_topics(): array
{
    return [
        'order' => 'An order or delivery',
        'product' => 'A product question',
        'partner' => 'The Brand Partner program',
        'account' => 'My account',
        'other' => 'Something else',
    ];
}

/*
 * Handle a contact form post. Checks CSRF, a hidden honeypot field, the fields and two rate
 * limits (per address and per email), then queues one transactional email to the support
 * address (flow account_contact_message). Returns ['ok'=>bool,'message'=>string,'errors'=>[]].
 */
function content_contact_submit(array $post): array
{
    /* Everything this handler calls is loaded here, so no page can run it half-equipped: csrf_ok() lives in auth.php
       and the email queue in mailer.php. Contact us used to end in a fatal error on every message, because the page
       handled the form before header.php had loaded auth.php (go-live audit 2026-11-12). */
    require_once __DIR__.'/auth.php';
    require_once __DIR__.'/mailer.php';
    if (!csrf_ok($post['csrf'] ?? '')) return ['ok' => false, 'message' => 'Your session expired. Please send the form again.', 'errors' => []];
    if (trim((string)($post['website'] ?? '')) !== '') return ['ok' => true, 'message' => 'Thank you. We have received your message.', 'errors' => []];
    if (!rate_limit(rate_key('contact-form'), 8, 3600)) {
        return ['ok' => false, 'message' => 'Too many messages from this connection. Please try again in an hour, or email '.company_setting('support_email').'.', 'errors' => []];
    }
    /* Name and order reference reach the email subject: no line breaks or control characters. */
    $name = trim((string)preg_replace('/[\x00-\x1F\x7F]+/', ' ', (string)($post['name'] ?? '')));
    $email = strtolower(trim((string)($post['email'] ?? '')));
    $topicKey = (string)($post['topic'] ?? 'other');
    $order = trim((string)preg_replace('/[\x00-\x1F\x7F]+/', ' ', (string)($post['order_ref'] ?? '')));
    $message = trim(str_replace(["\r\n", "\r"], "\n", (string)($post['message'] ?? '')));
    $topics = content_contact_topics();
    $errors = [];
    if ($name === '' || mb_strlen($name) > 100) $errors['name'] = 'Please give your name (up to 100 characters).';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) $errors['email'] = 'Please give an email address we can reply to.';
    if (!isset($topics[$topicKey])) $errors['topic'] = 'Please choose a topic.';
    if (mb_strlen($order) > 60) $errors['order_ref'] = 'Order references are shorter than 60 characters.';
    if (mb_strlen($message) < 10 || mb_strlen($message) > 5000) $errors['message'] = 'Please write a message between 10 and 5,000 characters.';
    if ($errors) return ['ok' => false, 'message' => 'Please check the highlighted fields.', 'errors' => $errors];
    if (!rate_limit('contact-email:'.hash('sha256', $email), 3, 3600)) {
        return ['ok' => false, 'message' => 'We already have several messages from this email address in the last hour. We will reply to those first.', 'errors' => []];
    }

    $to = company_setting('support_email');
    [$subject, $html] = content_contact_message_email($name, $email, (string)$topics[$topicKey], $order, $message);
    $dedupe = 'contact:'.hash('sha256', $email."\0".$message);
    /* reply_to: support answers the sender by replying to this email */
    $queued = function_exists('mail_enqueue') && mail_enqueue($to, company_setting('legal_name').' support', 'account_contact_message', $subject, $html, $dedupe, 0, ['reply_to' => $email]);
    /* a question about the Brand Partner program from a country that runs it is kept, and its sender may ask for the
       program emails (content_partner_interest()) */
    $partnerCountry = '';
    if ($topicKey === 'partner' && function_exists('country_current') && function_exists('country_mlm')) {
        $here = strtoupper((string)(country_current()['country_code'] ?? ''));
        if (country_mlm($here)) $partnerCountry = $here;
    }
    if ($queued) content_contact_receipt($email, $name, (string)$topics[$topicKey], $message, $partnerCountry);
    if ($queued && $partnerCountry !== '') content_partner_interest($email, $name, $partnerCountry, !empty($post['partner_info']), $message);
    if (!$queued) {
        $db = db();
        $existing = $db ? content_row($db, 'SELECT id FROM m_email_queue WHERE dedupe_key=? LIMIT 1', 's', [$dedupe]) : null;
        if ($existing) return ['ok' => true, 'message' => 'We already have this message. Replies will go to '.$email.'.', 'errors' => []];
        return ['ok' => false, 'message' => 'Your message could not be sent just now. Please email '.$to.' directly.', 'errors' => []];
    }
    return ['ok' => true, 'message' => 'Thank you, '.$name.'. We have received your message and replies will go to '.$email.'.', 'errors' => []];
}

/* Returns the support contact email subject and HTML from submitted fields. */
function content_contact_message_email(string $name, string $email, string $topic, string $order, string $message): array
{
    $rows = [['Name', $name], ['Email', $email], ['Topic', $topic]];
    if ($order !== '') $rows[] = ['Order reference', $order];
    /* to support: the fields, the message, and replies go straight to the sender; no greeting or sign-off */
    $html = email_render([
        'heading' => 'New message from the website',
        'blocks' => [
            eui_p('A message was sent from the contact form on the website.'),
            eui_rows($rows),
            eui_quote($message),
            eui_p('Reply to this email to answer '.esc($name).' directly.'),
        ],
    ]);
    return ['Website message from '.$name.': '.$topic, $html];
}

/* A question about the Brand Partner program from a country that runs it ($country): kept in m_partner_interest with a
   fingerprint of the message (never the message, which goes to the support mailbox). When the sender ticked "Send me
   information about the Brand Partner program by email" ($consent) the two applicant emails start (partner_applicant
   in m/inc/journeys.php). That box asks for this program information only: no marketing consent is recorded. Never
   throws. */
function content_partner_interest(string $email, string $name, string $country, bool $consent, string $message): bool
{
    try {
        $db = db();
        $email = strtolower(trim($email));
        if (!$db || $email === '' || $country === '') return false;
        $flag = $consent ? 1 : 0;
        $sha = hash('sha256', $message);
        $name = mb_substr($name, 0, 190);
        $stmt = $db->prepare("INSERT INTO m_partner_interest (email,name,country_code,consent,status,message_sha256) VALUES (?,?,?,?,'new',?)");
        if (!$stmt) return false;
        $stmt->bind_param('sssis', $email, $name, $country, $flag, $sha);
        if (!$stmt->execute()) return false;
        $id = (int)$db->insert_id;
        if ($consent && function_exists('journey_enroll')) journey_enroll($email, 'partner_applicant', (string)$id, '', ['name' => $name, 'country' => $country]);
        return true;
    } catch (Throwable $error) {
        return false;
    }
}

/* The sender's copy (account_contact_received, transactional): we got the message and a person will reply. One per
   message, and none when this address already got one in the last 10 minutes, so the form cannot be used to send
   strangers a stream of email. Nothing proves the sender owns the address, so the copy carries none of their words:
   no name and no message, only fixed sentences and the topic they picked from our list. A question about the Brand
   Partner program from a country that runs it ($partnerCountry) says the next steps for that country will follow.
   Never throws. */
function content_contact_receipt(string $email, string $name, string $topic, string $message, string $partnerCountry = ''): bool
{
    try {
        $db = db();
        if (!$db || !function_exists('mail_enqueue') || !function_exists('email_render')) return false;
        $recent = content_row($db, "SELECT id FROM m_email_queue WHERE to_email=? AND flow='account_contact_received' AND created_at>=NOW()-INTERVAL 10 MINUTE LIMIT 1", 's', [$email]);
        if ($recent) return false;
        $place = '';
        if ($partnerCountry !== '' && function_exists('country_get')) $place = trim((string)(country_get($partnerCountry)['name'] ?? ''));
        $html = email_render([
            'heading' => 'We got your message',
            'preheader' => 'A person on our team will reply to this address.',
            'blocks' => [
                eui_p('Thanks for writing to us. A person on our team will reply to this address.'),
                $place !== '' ? eui_p('You asked about becoming a Brand Partner. We will reply with the next steps for '.esc($place).'.') : '',
                eui_rows([['Topic', $topic]]),
                eui_p('To add anything, reply to this email.'),
            ],
            'signoff' => true,
        ]);
        return (bool)mail_enqueue($email, '', 'account_contact_received', 'We got your message', $html, 'contact-received:'.hash('sha256', $email.'|'.$message));
    } catch (Throwable $error) {
        return false;
    }
}

/* ---------------------------------------------------------------- income disclosure */

/* The columns of a statement row, in display order. */
function content_income_columns(): array
{
    return [
        'partners' => 'Brand Partners',
        'share' => 'Share of all Brand Partners (%)',
        'average' => 'Average earnings',
        'median' => 'Median earnings',
        'low' => 'Lowest earnings',
        'high' => 'Highest earnings',
    ];
}

/* A figure typed by the owner: '' -> null; digits with optional commas and decimals. */
function content_income_number(string $raw, string $what): ?float
{
    $raw = trim(str_replace([',', ' '], '', $raw));
    if ($raw === '') return null;
    if (!preg_match('/^\d+(\.\d{1,2})?$/', $raw)) throw new InvalidArgumentException($what.' must be a number of 0 or more (up to 2 decimals).');
    return (float)$raw;
}

/* Rows from the editor's parallel lists (row_label[], row_partners[], ...). */
function content_income_rows_from_input(array $post): array
{
    $labels = (array)($post['row_label'] ?? []);
    $rows = [];
    foreach ($labels as $i => $rawLabel) {
        $label = trim((string)$rawLabel);
        $row = ['label' => $label];
        $any = false;
        foreach (array_keys(content_income_columns()) as $column) {
            $raw = (string)(((array)($post['row_'.$column] ?? []))[$i] ?? '');
            $value = content_income_number($raw, ($label !== '' ? $label : 'Row '.((int)$i + 1)).': '.content_income_columns()[$column]);
            if ($value !== null && $column === 'partners') {
                if (floor($value) !== $value) throw new InvalidArgumentException('Brand Partner counts are whole numbers.');
                $value = (int)$value;
            }
            if ($value !== null && $column === 'share' && $value > 100) throw new InvalidArgumentException('A share cannot be more than 100%.');
            $row[$column] = $value;
            if ($value !== null) $any = true;
        }
        if ($label === '' && !$any) continue;
        if ($label === '') throw new InvalidArgumentException('Every row with figures needs a rank or group name.');
        if (mb_strlen($label) > 80) throw new InvalidArgumentException('Rank or group names are up to 80 characters.');
        $rows[] = $row;
    }
    if (count($rows) > 30) throw new InvalidArgumentException('A statement can have up to 30 rows.');
    return $rows;
}

function content_income_statements(mysqli $db): array
{
    return content_rows($db, 'SELECT id,title,period_start,period_end,currency,status,updated_by,updated_at,published_at FROM m_income_disclosure_statements ORDER BY period_end DESC,id DESC');
}

function content_income_statement_find(mysqli $db, int $id): ?array
{
    $row = content_row($db, 'SELECT * FROM m_income_disclosure_statements WHERE id=? LIMIT 1', 'i', [$id]);
    if ($row) $row['rows'] = json_decode((string)$row['rows_json'], true) ?: [];
    return $row;
}

/* Create or edit a DRAFT statement. Published statements are never edited in place. */
function content_income_statement_save(mysqli $db, array $input, array $rows, string $operator): int
{
    $id = (int)($input['id'] ?? 0);
    $title = trim((string)($input['title'] ?? ''));
    $start = content_date_input((string)($input['period_start'] ?? ''));
    $end = content_date_input((string)($input['period_end'] ?? ''));
    $currency = strtoupper(trim((string)($input['currency'] ?? 'USD')));
    $totalRaw = trim((string)($input['total_partners'] ?? ''));
    $notes = content_body_from_input((string)($input['notes'] ?? ''));
    if ($title === '' || mb_strlen($title) > 190) throw new InvalidArgumentException('A title of up to 190 characters is required, for example "Income disclosure statement 2027".');
    if ($start === null || $end === null || $end < $start) throw new InvalidArgumentException('Enter the period start and end dates (end on or after start).');
    if (!preg_match('/^[A-Z]{3}$/', $currency)) throw new InvalidArgumentException('Currency is a three-letter code such as USD or NGN.');
    $total = null;
    if ($totalRaw !== '') {
        if (!ctype_digit(str_replace(',', '', $totalRaw))) throw new InvalidArgumentException('Total Brand Partners must be a whole number.');
        $total = (int)str_replace(',', '', $totalRaw);
    }
    $json = json_encode(array_values($rows), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $operator = substr($operator, 0, 110);
    if ($id > 0) {
        $current = content_income_statement_find($db, $id);
        if (!$current) throw new InvalidArgumentException('That statement no longer exists.');
        if ($current['status'] !== 'draft') throw new InvalidArgumentException('Published or withdrawn statements cannot be edited. Make a copy and edit the copy.');
        content_execute($db, 'UPDATE m_income_disclosure_statements SET title=?,period_start=?,period_end=?,currency=?,total_partners=?,notes_html=?,rows_json=?,updated_by=? WHERE id=?',
            'ssssisssi', [$title, $start, $end, $currency, $total, $notes, $json, $operator, $id]);
        return $id;
    }
    content_execute($db, "INSERT INTO m_income_disclosure_statements (title,period_start,period_end,currency,total_partners,notes_html,rows_json,status,created_by,updated_by) VALUES (?,?,?,?,?,?,?,'draft',?,?)",
        'ssssissss', [$title, $start, $end, $currency, $total, $notes, $json, $operator, $operator]);
    return (int)$db->insert_id;
}

function content_income_statement_has_figures(array $statement): bool
{
    foreach ((array)($statement['rows'] ?? []) as $row) {
        foreach (array_keys(content_income_columns()) as $column) if (isset($row[$column]) && $row[$column] !== null) return true;
    }
    return false;
}

/* publish (draft -> published) or withdraw (published -> withdrawn). */
function content_income_statement_set_status(mysqli $db, int $id, string $action, string $operator): void
{
    $statement = content_income_statement_find($db, $id);
    if (!$statement) throw new InvalidArgumentException('That statement no longer exists.');
    $operator = substr($operator, 0, 110);
    if ($action === 'publish') {
        if ($statement['status'] !== 'draft') throw new InvalidArgumentException('Only a draft can be published.');
        if (!content_income_statement_has_figures($statement)) throw new InvalidArgumentException('Enter at least one figure before publishing.');
        content_execute($db, "UPDATE m_income_disclosure_statements SET status='published',published_by=?,published_at=NOW() WHERE id=? AND status='draft'", 'si', [$operator, $id]);
        return;
    }
    if ($action === 'withdraw') {
        if ($statement['status'] !== 'published') throw new InvalidArgumentException('Only a published statement can be withdrawn.');
        content_execute($db, "UPDATE m_income_disclosure_statements SET status='withdrawn',withdrawn_by=?,withdrawn_at=NOW() WHERE id=? AND status='published'", 'si', [$operator, $id]);
        return;
    }
    throw new InvalidArgumentException('Unknown action.');
}

function content_income_statement_copy(mysqli $db, int $id, string $operator): int
{
    $statement = content_income_statement_find($db, $id);
    if (!$statement) throw new InvalidArgumentException('That statement no longer exists.');
    $title = mb_substr($statement['title'].' (copy)', 0, 190);
    $operator = substr($operator, 0, 110);
    content_execute($db, "INSERT INTO m_income_disclosure_statements (title,period_start,period_end,currency,total_partners,notes_html,rows_json,status,created_by,updated_by) VALUES (?,?,?,?,?,?,?,'draft',?,?)",
        'ssssissss', [$title, $statement['period_start'], $statement['period_end'], $statement['currency'], $statement['total_partners'], $statement['notes_html'], $statement['rows_json'], $operator, $operator]);
    return (int)$db->insert_id;
}

/* The published statement to show: a specific published one, else the latest. Null when none. */
function content_income_statement_published(int $id = 0): ?array
{
    $db = function_exists('db') ? db() : null;
    if (!$db) return null;
    $row = $id > 0
        ? content_row($db, "SELECT * FROM m_income_disclosure_statements WHERE id=? AND status='published' LIMIT 1", 'i', [$id])
        : content_row($db, "SELECT * FROM m_income_disclosure_statements WHERE status='published' ORDER BY period_end DESC,published_at DESC,id DESC LIMIT 1");
    if (!$row) return null;
    $row['rows'] = json_decode((string)$row['rows_json'], true) ?: [];
    $row['notes_html'] = content_render((string)$row['notes_html']);
    return $row;
}

function content_income_statements_published(): array
{
    $db = function_exists('db') ? db() : null;
    if (!$db) return [];
    return content_rows($db, "SELECT id,title,period_start,period_end FROM m_income_disclosure_statements WHERE status='published' ORDER BY period_end DESC,published_at DESC,id DESC");
}

/* A figure exactly as entered, for display; null shows a dash. */
function content_income_format(?float $value, string $column, string $currency): string
{
    if ($value === null) return '&mdash;';
    if ($column === 'partners') return esc(number_format($value));
    if ($column === 'share') return esc(rtrim(rtrim(number_format($value, 2), '0'), '.').'%');
    return esc($currency.' '.number_format($value, 2));
}

/* ---------------------------------------------------------------- built-in policy text */

/* The policy text that was hard-coded in m/legal.php (company corrected). m/legal.php shows
   it when the editable page is missing or unpublished. The 20260928_021 migration seeded the
   editable pages from this same text. */
function content_builtin_pages(): array
{
    return [
        'privacy' => ['title' => 'Privacy Policy', 'body_html' => <<<'HTML'
<p>This Privacy Policy explains how {{legal_name}} ("Upward", "we", "us") collects, uses, and protects your information when you visit our store and buy our products.</p>
<h2>Information we collect</h2>
<ul>
<li><b>You give us:</b> name, email, phone, shipping address, and order details when you create an account, subscribe, or check out.</li>
<li><b>Automatically:</b> device/browser data, pages viewed, and cookies/pixels for analytics and advertising (only after you consent).</li>
<li><b>Payment:</b> processed by our PCI-compliant payment providers. We never see or store your full card number.</li>
</ul>
<h2>How we use it</h2>
<ul><li>To process and ship orders, manage subscriptions, and provide support.</li><li>To send transactional email (confirmations, shipping, receipts).</li><li>To send marketing email/SMS <b>only with your consent</b>, which you can withdraw anytime.</li><li>To measure and improve the store, and (with consent) for advertising.</li></ul>
<h2>Cookies &amp; tracking</h2>
<p>We use essential cookies to run the cart and your session. Analytics and advertising cookies (Google Analytics, Meta Pixel) load <b>only after you accept</b> via our cookie banner. You can change your choice anytime by clearing the <code>upw_consent</code> cookie.</p>
<h2>Your rights</h2>
<p>Depending on where you live (GDPR/UK GDPR, CCPA/CPRA), you may access, correct, delete, or port your data, and opt out of sale/sharing. To exercise any right, email <a href="mailto:{{support_email}}">{{support_email}}</a>. We do not sell your personal information.</p>
<h2>Data retention &amp; security</h2>
<p>We keep order records as required for tax/legal purposes and otherwise only as long as needed. Passwords are hashed (bcrypt); data is transmitted over HTTPS.</p>
<h2>Challenge information</h2>
<p>If you use Upward Challenges, we process your check-ins, optional measurements, cohort posts, reactions, reports, and result-publication choices to operate the program. Measurements are private by default. Approved partners do not receive your challenge health or measurement data.</p>
<h2>Contact</h2>
<p>Questions about this policy or your information: email <a href="mailto:{{support_email}}">{{support_email}}</a> or use the <a href="/m/contact.php">contact form</a>.</p>
HTML],
        'terms' => ['title' => 'Terms of Service', 'body_html' => <<<'HTML'
<p>By using this store you agree to these Terms. Please read them with our Privacy Policy.</p>
<h2>Orders &amp; pricing</h2>
<p>All orders are subject to acceptance and availability. Prices are shown in the currency of the country you shop in and may change. We may cancel or refuse any order (e.g., suspected fraud or pricing errors).</p>
<h2>Subscriptions</h2>
<p>Subscriptions are offered only when the subscription feature is active. Before enrollment, the checkout must show the exact price, renewal interval, cancellation method, and any applicable savings. Changes apply to future orders.</p>
{{program_only}}
<h2>Approved partner program</h2>
<p>Customer or Brand Partner status does not create a commission entitlement. Only a separately approved partner who accepted the current partner terms and disclosure policy may receive attribution. Refunds, fraud, self-referrals, and disqualified transactions do not earn commission.</p>
{{/program_only}}
<h2>Challenges</h2>
<p>Challenge participation is available without a purchase. {{program_only}}Participation, posting, inviting, or reporting a result never creates a commission. {{/program_only}}Challenge content is educational and motivational, not medical care or a promise of results.</p>
<h2>Dietary-supplement notice</h2>
<p><b>*These statements have not been evaluated by the Food and Drug Administration. Our products are not intended to diagnose, treat, cure, or prevent any disease.</b> Consult your healthcare provider before use, especially if pregnant, nursing, taking medication, or managing a medical condition.</p>
<h2>Intellectual property &amp; acceptable use</h2>
<p>All content and trademarks are owned by {{legal_name}}. Don't copy, resell, or misuse the site or attempt to disrupt it.</p>
<h2>Limitation of liability</h2>
<p>To the extent permitted by law, Upward is not liable for indirect or consequential damages. Nothing here limits rights you have under applicable consumer law.</p>
<h2>Contact</h2>
<p>Email <a href="mailto:{{support_email}}">{{support_email}}</a> or use the <a href="/m/contact.php">contact form</a>.</p>
HTML],
        'challenge-privacy' => ['title' => 'Challenge Privacy', 'body_html' => <<<'HTML'
<p>This notice adds to our general Privacy Policy and explains the information used by Upward Challenges.</p>
<h2>What you choose to record</h2>
<p>You may record meals, water check-ins, movement, steps, personal development, gratitude, routine adherence, weight, body fat, clothing size, and body measurements. Measurements are optional and private by default.</p>
<h2>Community information</h2>
<p>Your challenge display name, cohort posts, comments, and reactions are visible to other enrolled members of that cohort. Your email, private measurements, order information, and commission status are not shown to the cohort. Use report, mute, and block controls to manage interactions.</p>
<h2>Public Results Leaderboard</h2>
<p>A result is public only when you affirmatively opt in and a moderator approves it. The board may show your chosen display name, challenge, participant-reported weight change, percentage change, and days completed. It does not show product use. You can withdraw a public result from your progress page.</p>
<h2>Partners and product sales</h2>
<p>An approved partner referral may be recorded as attribution if you arrived through a partner link, but partners cannot access your challenge health, measurement, post-report, or private progress data. Challenge participation alone never creates commission.</p>
<h2>Retention and requests</h2>
<p>We retain challenge records while your account or the operational and safety need remains active, subject to legal requirements. Request access, correction, deletion, or withdrawal by emailing <a href="mailto:{{support_email}}">{{support_email}}</a>.</p>
HTML],
        'challenge-terms' => ['title' => 'Challenge & Community Terms', 'body_html' => <<<'HTML'
<p>Upward Challenges are free educational and accountability experiences for adults 18 and older. No purchase or product use is required.</p>
<h2>Not medical care</h2>
<p>The challenge, food guide, trackers, leaderboard, and community are not medical advice, diagnosis, treatment, or a substitute for a qualified professional. Choose food, water, movement, and products appropriate for you. Stop and seek qualified care if you feel unwell.</p>
<h2>Community rules</h2>
<ul><li>Be respectful, supportive, and honest.</li><li>Do not harass, shame, threaten, spam, or pressure anyone to buy or join.</li><li>Do not post medical instructions, guaranteed results, fabricated testimonials, disease claims, product-causation claims, or another person’s private information.</li><li>Use report, mute, and block controls when needed. Upward may review, limit, or remove content and accounts to protect the community.</li></ul>
<h2>Results and leaderboard</h2>
<p>Measurements and results must be your own, accurately reported, and may be reviewed. Public display is opt-in. Publication is not endorsement, verification by a clinician, evidence that a product caused the result, or a promise that others will obtain the same result. You may withdraw your result.</p>
<h2>Accountability and safety</h2>
<p>Buddies and cohort members are peers, not medical professionals or crisis monitors. Do not use the community for emergency help. Contact local emergency services when immediate help is needed.</p>
<h2>No commission for participation</h2>
<p>Joining, posting, inviting someone, completing check-ins, or reporting a result does not create cash commission. A later eligible product order may be attributed only under the separately approved partner program and its terms.</p>
HTML],
        'partner-disclosure' => ['title' => 'Partner Disclosure Policy', 'body_html' => <<<'HTML'
<p>Approved Upward partners must make their relationship clear before or with every endorsement, recommendation, referral link, or other promotional communication.</p>
<h2>Clear and conspicuous disclosure</h2>
<p>Use plain language a reasonable customer will notice and understand, such as “I may earn a commission if you buy through this link.” Place it with the recommendation—not behind a profile, at the end of a long caption, or only on another page.</p>
<h2>Approved statements only</h2>
<p>Partners may use only current Upward-approved product, price, availability, quality, and company language. Do not make disease, treatment, guaranteed-outcome, unsupported manufacturing, environmental, or income claims. Do not alter or hide required product notices.</p>
<h2>Honest experience</h2>
<p>Endorsements must reflect the partner’s honest experience. Material connections, free product, discounts, gifts, commissions, and other incentives must be disclosed. Reviews and testimonials may not be fabricated, purchased, or presented as typical without approved evidence.</p>
<h2>Program controls</h2>
<p>Self-referrals, cookie stuffing, impersonation, spam, misleading urgency, trademark bidding without written permission, and recruiting claims are prohibited. Upward may suspend attribution while investigating a violation. Refunds, fraud, and disqualified transactions reverse related commission.</p>
<h2>Version and contact</h2>
<p>The version shown in the application controls acceptance. Questions or potential violations should be sent to <a href="mailto:{{support_email}}">{{support_email}}</a>.</p>
HTML],
        'prop65' => ['title' => 'California Proposition 65', 'body_html' => <<<'HTML'
<p>California's Proposition 65 is a right-to-know law. It requires a warning when a product sold in California can expose a person to a chemical on the state's list above a threshold set by the state, even when the amount is far below levels that would be considered a hazard elsewhere. Many of the listed substances, such as lead, occur naturally in soil and water and are therefore present in trace amounts in botanical ingredients.</p>
<h2>The warning</h2>
<p><b>WARNING:</b> Consuming this product can expose you to chemicals including lead, which is known to the State of California to cause cancer and birth defects or other reproductive harm. For more information go to <a href="https://www.P65Warnings.ca.gov/food" rel="noopener">www.P65Warnings.ca.gov/food</a>.</p>
<h2>What it means for an Upward bottle</h2>
<ul><li>The warning applies where a product may expose a California consumer to a listed chemical above the state's threshold. It is not a statement that the product is unsafe or that it fails any federal standard.</li><li>Every Upward formula is made in a cGMP facility. Where an independent laboratory report has been published for a product, it is on the <a href="/m/quality.php">Quality</a> page.</li><li>Questions about a specific product go to <a href="mailto:{{support_email}}">{{support_email}}</a>.</li></ul>
HTML],
        'privacy-choices' => ['title' => 'Your privacy choices', 'body_html' => <<<'HTML'
<p>If you live in California or another state with a consumer privacy law, you can control how {{legal_name}} uses your personal information.</p>
<h2>Opt out of sale or sharing</h2>
<p>We do not sell personal information for money. Analytics and advertising cookies can count as "sharing" under some state laws. You can switch them off at any time with <b>Cookie preferences</b> at the bottom of every page, and we honor the Global Privacy Control signal sent by your browser.</p>
<h2>Access, correction and deletion</h2>
<p>Email <a href="mailto:{{support_email}}">{{support_email}}</a> from the address on your account to ask what we hold, to correct it, or to delete it. We verify the request by replying to that address and answer within 45 days. Order records we must keep for tax and payment rules are kept for the period the law requires and then removed.</p>
<h2>Marketing email and text</h2>
<p>Every marketing email carries a one-click unsubscribe. Text messages, where offered, stop when you reply STOP.</p>
<h2>No discrimination</h2>
<p>Using these rights never changes the price or the service you receive. The only exception is a program you choose to join in exchange for a benefit, described in the <a href="/m/legal.php?doc=financial-incentive">Notice of financial incentive</a>.</p>
<p>The full <a href="/m/legal.php?doc=privacy">Privacy Policy</a> explains what we collect and why.</p>
HTML],
        'financial-incentive' => ['title' => 'Notice of financial incentive', 'body_html' => <<<'HTML'
<p>Some state privacy laws require us to tell you when we offer something of value in exchange for personal information. This notice covers that.</p>
<h2>What we offer</h2>
<p>When you give us your email address through the sign-up box, the routine finder or the pop-up, we may send you a discount code for a first order and the occasional note about the bottles. The current offer is shown beside the box when it is available.</p>
<h2>What we collect</h2>
<p>Your email address, the page you signed up from, and, from the routine finder, the answers you chose. We use them to send the code, the routine and later notes, and to understand which problems people bring us.</p>
<h2>Its value to us</h2>
<p>We estimate the value of an email address as roughly equal to the discount we offer for it, based on what it costs us to reach a new customer through advertising instead.</p>
<h2>How to withdraw</h2>
<p>Unsubscribe with the link in any email, or write to <a href="mailto:{{support_email}}">{{support_email}}</a>. Withdrawing never affects an order already placed, and you may sign up again later.</p>
HTML],
        'accessibility' => ['title' => 'Accessibility', 'body_html' => <<<'HTML'
<p>{{legal_name}} wants everyone to be able to read, choose and buy on this site. We work to the Web Content Accessibility Guidelines (WCAG) 2.1 at level AA: readable contrast, text that scales, keyboard access to every control, labels on every field, and alternative text on the pictures that carry meaning.</p>
<h2>If something is in the way</h2>
<p>Tell us at <a href="mailto:{{support_email}}">{{support_email}}</a> with the page and what you were trying to do. We reply within one business day and fix what we can quickly; where a fix takes longer, we will help you complete the task another way in the meantime.</p>
HTML],
        'promotions' => ['title' => 'Promotional details', 'body_html' => <<<'HTML'
<h2>Welcome code</h2>
<ul><li>The welcome code gives {{welcome_offer_line}}: one use per customer, by email address and by account.</li><li>It comes off the single bottles in that order, at their price after Mix &amp; save or at the Smartship price. It does not apply to packs, and it cannot be combined with another code, with Brand Partner pricing, or with a friend discount.</li><li>It is entered in the bag before checkout and is refused once the email address or the account has a paid order.</li></ul>
<h2>Mix &amp; save</h2>
<p>{{mix_save_line}}. The saving is automatic; no code is needed. It comes off every single bottle bought one-time in the order. The bottles inside a pack count toward the number of bottles, so a pack raises the saving on the single bottles beside it. The pack itself keeps its own price, and so does a Smartship delivery.</p>
<h2>Smartship</h2>
<p>Where Smartship is offered, it delivers every {{smartship_interval_days}} days. {{smartship_saving_line}}A Smartship can be paused, skipped or canceled from your account at any time, with no reason asked.</p>
<h2>In general</h2>
<p>A promotion may be changed or ended at any time; an order already placed keeps the price it was placed at. Where a promotion has its own dates or conditions, they are shown with it. Questions go to <a href="mailto:{{support_email}}">{{support_email}}</a>.</p>
HTML],
        'returns' => ['title' => 'Returns & Refunds', 'body_html' => <<<'HTML'
<h2>Money-back guarantee</h2>
<p>If an Upward product is not right for you, tell us within {{money_back_days}} days of delivery and we will refund what you paid for the product. You do not need to send it back unless we ask. Shipping is refunded only when we sent the wrong item or it arrived damaged.</p>
<h2>How to ask for a refund</h2>
<ul><li>Email <a href="mailto:{{support_email}}">{{support_email}}</a> with your order reference.</li><li>Tell us what did not work for you. It helps us improve the product.</li><li>We reply within one business day. Approved refunds go to the original payment method; your bank or payment provider may take a few days to show it.</li></ul>
<h2>Subscriptions</h2>
<p>When subscriptions are offered, future renewals can be managed from the account before the next charge. A cancellation does not automatically refund an order already processed.</p>
<h2>Damaged or wrong items</h2>
<p>If an order arrives damaged or incorrect, contact support promptly with the order reference and photos when available so the team can review it.</p>
{{program_only}}
<h2>Brand Partner orders</h2>
<p>The guarantee covers Brand Partner purchases too. A refund also reverses the volume and any commission earned on that order.</p>
{{/program_only}}
<p>This policy does not limit rights that cannot be waived under applicable law.</p>
HTML],
        'shipping' => ['title' => 'Shipping Policy', 'body_html' => <<<'HTML'
<h2>Where we ship</h2>
<p>We ship to the United States and Nigeria. The countries we deliver to are listed at checkout; prices are shown in your own currency before you pay.</p>
<h2>What delivery costs</h2>
<p>{{free_shipping_line}} Where delivery is charged, it is priced from your address (state, ZIP code or city) and shown in your bag and at checkout before you pay.</p>
<h2>When it arrives</h2>
<p>Orders are packed within 2 business days. Delivery usually takes 3 to 7 business days in the United States and 5 to 10 business days in Nigeria; your checkout shows the estimate for your zone. We email a tracking number as soon as the parcel ships, and you can follow every order from <a href="/m/account.php">your account</a>.</p>
<h2>Collecting instead of delivery</h2>
<p>Where an Upward stockist is near you, checkout offers collection from them at no delivery charge; you receive a code to show when you collect.</p>
<h2>Problems with a delivery</h2>
<p>If a parcel is late, damaged or missing, email <a href="mailto:{{support_email}}">{{support_email}}</a> with your order reference and we will sort it out.</p>
HTML],
    ];
}

/* ---------------------------------------------------------------- press logos ("As seen in") */

function content_press_logos_active(): array
{
    $db = function_exists('db') ? db() : null;
    if (!$db) return [];
    return content_rows($db, "SELECT id,name,url,image,sort_order FROM m_press_logos WHERE active=1 ORDER BY sort_order, id");
}
function content_press_logos_all(mysqli $db): array
{
    return content_rows($db, "SELECT * FROM m_press_logos ORDER BY sort_order, id");
}
function content_press_logo_save(mysqli $db, array $input, string $image): int
{
    $name = trim((string)($input['name'] ?? ''));
    $url = trim((string)($input['url'] ?? ''));
    if ($name === '' || mb_strlen($name) > 120) throw new InvalidArgumentException('Give the outlet a name (up to 120 characters).');
    if ($url !== '' && !preg_match('~^https?://[^\s]{4,255}$~', $url)) throw new InvalidArgumentException('The link must be a full http(s) address, or blank.');
    $sort = max(0, min(999, (int)($input['sort_order'] ?? 0)));
    content_execute($db, "INSERT INTO m_press_logos (name,url,image,sort_order,active) VALUES (?,?,?,?,1)", 'sssi', [$name, $url, basename($image), $sort]);
    return (int)$db->insert_id;
}
function content_press_logo_toggle(mysqli $db, int $id): void
{
    content_execute($db, "UPDATE m_press_logos SET active=1-active WHERE id=?", 'i', [$id]);
}
function content_press_logo_delete(mysqli $db, int $id): void
{
    $row = content_row($db, "SELECT image FROM m_press_logos WHERE id=?", 'i', [$id]);
    content_execute($db, "DELETE FROM m_press_logos WHERE id=?", 'i', [$id]);
    if ($row) content_banner_discard_upload((string)$row['image']);
}

/* The social links set in Admin > Site settings, as icons; nothing when none is set. */
function content_social_links_html(): string
{
    $icons = [
        'instagram' => ['Instagram', '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/>'],
        'facebook' => ['Facebook', '<path d="M14 8h3V4h-3c-3 0-5 2-5 5v3H6v4h3v8h4v-8h3l1-4h-4V9c0-.6.4-1 1-1z"/>'],
        'tiktok' => ['TikTok', '<path d="M16 3c.4 2.4 2 4 4 4.2v3.4c-1.5 0-2.9-.5-4-1.3V15a5.5 5.5 0 1 1-5.5-5.5v3.6a2 2 0 1 0 2 2V3H16z"/>'],
        'youtube' => ['YouTube', '<rect x="3" y="6" width="18" height="12" rx="4"/><path d="M10 9.5v5l4.5-2.5z" fill="currentColor" stroke="none"/>'],
        'x' => ['X', '<path d="M4 4l16 16M20 4L4 20"/>'],
        'pinterest' => ['Pinterest', '<circle cx="12" cy="12" r="9"/><path d="M11 17l1.2-5M9.5 12.5c-.5-2 .8-4 3-4 1.8 0 2.8 1.2 2.5 3-.3 2-1.6 3-3 2.8"/>'],
        'linkedin' => ['LinkedIn', '<path d="M6 9h3v12H6zM7.5 4a1.8 1.8 0 1 1 0 3.6 1.8 1.8 0 0 1 0-3.6zM11 9h3v1.7c.4-.8 1.5-1.9 3.3-1.9 3.5 0 4.2 2.3 4.2 5.3V21h-3v-5.8c0-1.4 0-3.2-2-3.2s-2.3 1.5-2.3 3.1V21h-3z"/>'],
    ];
    $out = '';
    foreach ($icons as $key => [$label, $path]) {
        $url = company_setting($key);
        if ($url === '' || !preg_match('~^https://~', $url)) continue;
        $out .= '<a href="'.esc($url).'" target="_blank" rel="noopener" aria-label="'.esc($label).'" title="'.esc($label).'"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$path.'</svg></a>';
    }
    return $out === '' ? '' : '<div class="footer-social" aria-label="Upward on social media">'.$out.'</div>';
}
