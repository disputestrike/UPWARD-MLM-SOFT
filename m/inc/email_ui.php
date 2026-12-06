<?php
/*
 * The look of every Upward email: one layout (email_render) and the small pieces an email is built from (eui_*).
 *
 * The palette is the site's (m/inc/upward.css): a warm cream canvas, a white card, a bright gold strip on top, deep
 * bronze bands for the header and footer, bronze headings and gold links. Fonts are DM Sans and DM Mono, as on the site;
 * an email app that does not load web fonts falls back to Helvetica or Arial. Every color is inline, so Gmail shows the
 * light design exactly; the <style> block adds the phone layout and a dark-mode palette for the apps that honor it.
 *
 * Text a caller passes as "plain text" is escaped here. Blocks are HTML built with the eui_* helpers, which escape their
 * own inputs. Every image is an absolute address with width, height and alt text.
 */

if (!defined('EU_SANS')) define('EU_SANS', "'DM Sans',Helvetica,Arial,sans-serif");
if (!defined('EU_MONO')) define('EU_MONO', "'DM Mono',ui-monospace,Menlo,Consolas,monospace");
if (!defined('EU_SERIF')) define('EU_SERIF', "Georgia,'Times New Roman',serif");
if (!defined('EU_FONTS_URL')) define('EU_FONTS_URL', 'https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500;9..40,600&family=DM+Mono:wght@400;500&display=swap');

/* An address on this site, made absolute ('' stays ''). */
function eu_url(string $path): string
{
    if ($path === '' || preg_match('~^(https?:|mailto:|tel:)~i', $path)) return $path;
    $base = function_exists('app_url') ? (string)app_url() : '';
    return $base.'/'.ltrim($path, '/');
}

/* Plain text from a caller: entities a caller wrote ("&amp;", "&rsquo;") become characters, then the text is escaped. */
function eu_text(string $text): string
{
    return esc(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
}

/* The heading font chosen in Admin > Emails > Settings (sans by default). */
function eu_heading_font(): string
{
    $choice = function_exists('email_setting') ? (string)email_setting('heading_font', 'sans') : 'sans';
    return $choice === 'serif' ? EU_SERIF : EU_SANS;
}

/* Upward copy uses no em or en dashes (owner rule). A dash an older caller or a stored text still carries becomes
   "to" between two numbers (5-21 days) and a comma anywhere else. HTML comments and tags are left alone. */
function eu_no_dashes(string $s): string
{
    $dash = '(?:\x{2014}|\x{2013}|&mdash;|&ndash;|&#8212;|&#8211;|&#x2014;|&#x2013;)';
    $s = (string)preg_replace('/(\d)\s*'.$dash.'\s*(\d)/u', '$1 to $2', $s);
    $s = (string)preg_replace('/\s*'.$dash.'\s*/u', ', ', $s);
    return (string)preg_replace('/,\s*([,.;:!?])/u', '$1', $s);
}

function email_render(array $o): string
{
    $heading = eu_no_dashes(html_entity_decode((string)($o['heading'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    $preheader = eu_no_dashes(trim(html_entity_decode(strip_tags((string)($o['preheader'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    $eyebrow = eu_no_dashes(trim((string)($o['eyebrow'] ?? '')));
    $greeting = $o['greeting'] ?? false;
    $blocks = '';
    foreach ((array)($o['blocks'] ?? []) as $block) $blocks .= (string)$block;
    $blocks = eu_no_dashes($blocks);
    $cta = is_array($o['cta'] ?? null) ? $o['cta'] : null;
    $cta2 = is_array($o['cta2'] ?? null) ? $o['cta2'] : null;
    $hero = is_array($o['hero'] ?? null) ? $o['hero'] : null;
    $signoff = !empty($o['signoff']);
    $sans = EU_SANS;
    $home = eu_url('/m/index.php');
    /* an email built without a preheader shows its first sentence in the inbox (what the inbox would show anyway),
       never the logo's alt text or the greeting */
    if ($preheader === '') $preheader = eu_first_sentence($blocks);

    $body = '';
    if ($eyebrow !== '') {
        $body .= '<!--eu:eyebrow--><p style="margin:0 0 10px;font-family:'.EU_MONO.';font-size:11px;line-height:1.4;text-transform:uppercase;letter-spacing:.14em;color:#8a6420">'.eu_text($eyebrow).'</p><!--/eu:eyebrow-->';
    }
    if ($heading !== '') {
        $body .= '<h1 class="eu-h1" style="margin:0 0 18px;font-family:'.eu_heading_font().';font-size:28px;line-height:1.2;font-weight:700;color:#3b2a0a">'.esc($heading).'</h1>';
    }
    if ($greeting !== false && $greeting !== null) {
        $first = trim((string)$greeting);
        $body .= eui_p($first === '' ? 'Hi there,' : 'Hi '.eu_text($first).',');
    }
    $body .= $blocks;
    if ($cta && trim((string)($cta['label'] ?? '')) !== '' && trim((string)($cta['url'] ?? '')) !== '') {
        $body .= eui_button((string)$cta['label'], (string)$cta['url']);
    }
    if ($cta2 && trim((string)($cta2['label'] ?? '')) !== '' && trim((string)($cta2['url'] ?? '')) !== '') {
        $body .= eui_p(eui_link((string)$cta2['label'], (string)$cta2['url']));
    }
    if ($signoff) $body .= eui_p('The Upward team');

    $heroRow = '';
    if ($hero && trim((string)($hero['src'] ?? '')) !== '') {
        $src = eu_url((string)$hero['src']);
        [, $h] = eu_image_size((string)$hero['src'], 600);
        $img = '<img class="eu-img" src="'.esc($src).'" width="600" height="'.$h.'" alt="'.eu_text((string)($hero['alt'] ?? '')).'" style="width:100%;height:auto;display:block;border:0">';
        if (trim((string)($hero['href'] ?? '')) !== '') $img = '<a href="'.esc(eu_url((string)$hero['href'])).'" style="text-decoration:none">'.$img.'</a>';
        $heroRow = '<tr><td style="padding:0;font-size:0;line-height:0">'.$img.'</td></tr>';
    }

    /* the footer: how to reach a person, social links, footnotes, who sends this and where, why it was sent */
    $footer = email_support_line();
    $social = email_social_links();
    if ($social !== '') $footer .= '<p style="margin:0 0 10px;color:#f3ebdc">'.$social.'</p>';
    $notes = email_footnotes($heading.' '.$blocks);
    if ($notes !== '') $footer .= $notes;
    $legal = function_exists('company_setting') ? trim((string)company_setting('legal_name', 'Upward Biotechnology International')) : 'Upward Biotechnology International';
    $address = function_exists('company_setting') ? trim((string)company_setting('address')) : '';
    $footer .= '<p style="margin:0 0 10px;color:#f3ebdc">'.esc($legal).($address !== '' ? ' &middot; '.esc($address) : '').'</p>';
    $footer .= '<p style="margin:0;color:#f3ebdc">{{FOOTER_NOTICE}}</p>';

    $dark = '.eu-bg{background:#1a1205!important}.eu-wrap{background:#241a08!important;border-color:#3b2a0a!important}'
        .'.eu-text,.eu-text p,.eu-text td{color:#f3ebdc!important}.eu-h1{color:#ecd27a!important}.eu-text a{color:#ecd27a!important}'
        .'.eu-panel{background:#3b2a0a!important}.eu-hd{color:#ecd27a!important}';
    $ogsc = preg_replace('~(^|\})\s*([^{}]+)\{~', '$1[data-ogsc] $2{', $dark);
    $ogsc = str_replace(',', ',[data-ogsc] ', (string)$ogsc);
    $style = '@media (max-width:620px){.eu-wrap{width:100%!important;border-radius:0!important}.eu-pad{padding-left:20px!important;padding-right:20px!important}'
        .'.eu-h1{font-size:24px!important}.eu-col{display:block!important;width:100%!important;box-sizing:border-box!important}.eu-img{width:100%!important;height:auto!important}}'
        .'@media (prefers-color-scheme:dark){'.$dark.'}'.$ogsc;

    $pre = '';
    if ($preheader !== '') {
        $pre = '<div style="display:none;max-height:0;overflow:hidden;mso-hide:all;font-size:1px;line-height:1px;color:#faf6ee;opacity:0">'
            .esc($preheader).str_repeat('&#847;&zwnj;&nbsp;', 40).'</div>';
    }

    return '<!doctype html><html lang="en"><head><meta charset="utf-8">'
        .'<meta name="viewport" content="width=device-width,initial-scale=1">'
        .'<meta name="color-scheme" content="light dark"><meta name="supported-color-schemes" content="light dark">'
        .'<title>'.esc($heading !== '' ? $heading : 'Upward').'</title>'
        .'<link href="'.esc(EU_FONTS_URL).'" rel="stylesheet">'
        .'<style>'.$style.'</style></head>'
        .'<body class="eu-bg" style="margin:0;padding:0;background:#faf6ee">'
        .$pre
        .'<table role="presentation" class="eu-bg" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#faf6ee" style="background:#faf6ee">'
        .'<tr><td align="center" style="padding:24px 12px">'
        .'<table role="presentation" class="eu-wrap" width="600" cellpadding="0" cellspacing="0" border="0" bgcolor="#ffffff" style="max-width:600px;width:100%;background:#ffffff;border:1px solid #e8dfca;border-radius:12px;overflow:hidden">'
        .'<tr><td bgcolor="#ecd27a" style="background:#ecd27a;height:4px;font-size:0;line-height:0">&nbsp;</td></tr>'
        .'<tr><td class="eu-pad" bgcolor="#3b2a0a" style="background:#3b2a0a;padding:18px 32px"><!--eu:head-->'
        .'<a href="'.esc($home).'" style="text-decoration:none;color:#ffffff">'
        .'<img src="'.esc(eu_url('/m/assets/email/sunburst-gold.png')).'" width="24" height="24" alt="" style="display:inline-block;vertical-align:middle;border:0;width:24px;height:24px">'
        .'<span style="display:inline-block;vertical-align:middle;margin-left:10px;font-family:'.$sans.';font-size:17px;font-weight:700;letter-spacing:.2em;color:#ffffff">UPWARD</span>'
        .'</a><!--/eu:head--></td></tr>'
        .$heroRow
        .'<tr><td class="eu-pad eu-text" style="padding:32px 32px 8px;font-family:'.$sans.';font-size:16px;line-height:1.6;color:#2f2208">'.$body.'</td></tr>'
        .'<tr><td class="eu-pad" bgcolor="#3b2a0a" style="background:#3b2a0a;padding:24px 32px;font-family:'.$sans.';font-size:12px;line-height:1.6;color:#f3ebdc">'.$footer.'</td></tr>'
        .'</table></td></tr></table></body></html>';
}

/* The first sentence of an email body as plain text, at most 140 characters ('' when there is none). Code panels and
   tables are skipped: the first paragraph speaks. */
function eu_first_sentence(string $blocksHtml): string
{
    $html = (string)preg_replace('~<!--eu:code-->.*?<!--/eu:code-->~s', '', $blocksHtml);
    if (!preg_match_all('~<p\b[^>]*>(.*?)</p>~s', $html, $all)) return '';
    $text = '';
    foreach ($all[1] as $inner) {
        $plain = trim((string)preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '<br />'], ' ', $inner)), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        /* a paragraph that is only a greeting ("Hi Ada.") says nothing in an inbox preview */
        $plain = trim((string)preg_replace('/^(hi|hello|dear)\b[^.!?,]{0,40}[.!?,]\s*/iu', '', $plain));
        if ($plain !== '') { $text = $plain; break; }
    }
    if ($text === '') return '';
    /* the first sentence, and the next one too when the first is a single word or two ("Congratulations.") */
    preg_match_all('/.+?(?:[.!?](?=\s|$)|$)/u', $text, $parts);
    $out = '';
    foreach ($parts[0] as $sentence) {
        $out = trim($out.' '.trim($sentence));
        if (mb_strlen($out) >= 30) break;
    }
    if (mb_strlen($out) > 140) $out = rtrim(mb_substr($out, 0, 137)).'...';
    return $out;
}

/* The footnotes an email needs, from what its body says: the FDA statement when a structure/function claim carries a
   dagger, and the diet and exercise line when OnFire or MaxDetox is named next to weight (same words as the site footer). */
function email_footnotes(string $html): string
{
    $out = '';
    if (strpos($html, '&dagger;') !== false || strpos($html, "\u{2020}") !== false || strpos($html, '&#8224;') !== false) {
        $out .= '<p style="margin:0 0 10px;color:#f3ebdc">&dagger;These statements have not been evaluated by the Food and Drug Administration. These products are not intended to diagnose, treat, cure, or prevent any disease.</p>';
    }
    $plain = strip_tags($html);
    if (preg_match('/\b(OnFire|MaxDetox)\b/i', $plain) && stripos($plain, 'weight') !== false) {
        $out .= '<p style="margin:0 0 10px;color:#f3ebdc">Weight-loss statements apply to use as part of a diet and exercise program.</p>';
    }
    return $out;
}

/* The social links set in Admin > Site settings (https only), as plain text links separated by a middle dot, or ''. */
function email_social_links(): string
{
    if (!function_exists('company_setting')) return '';
    $names = ['instagram' => 'Instagram', 'facebook' => 'Facebook', 'tiktok' => 'TikTok', 'youtube' => 'YouTube', 'x' => 'X', 'pinterest' => 'Pinterest', 'linkedin' => 'LinkedIn'];
    $links = [];
    foreach ($names as $key => $label) {
        $url = trim((string)company_setting($key));
        if ($url === '' || !preg_match('~^https://~i', $url)) continue;
        $links[] = '<a href="'.esc($url).'" style="color:#ecd27a;text-decoration:underline">'.esc($label).'</a>';
    }
    return implode(' &middot; ', $links);
}

/* [width, height] for an image shown $width wide: from the file on disk when it is one of ours, else 3:2. */
function eu_image_size(string $src, int $width): array
{
    $path = parse_url($src, PHP_URL_PATH);
    $base = function_exists('app_url') ? (string)app_url() : '';
    $local = $path && ($base === '' || !preg_match('~^https?://~i', $src) || stripos($src, $base) === 0);
    if ($local) {
        $disk = dirname(__DIR__, 2).'/'.ltrim((string)$path, '/');
        $size = is_file($disk) ? @getimagesize($disk) : false;
        if ($size && $size[0] > 0) return [$width, (int)round($width * $size[1] / $size[0])];
    }
    return [$width, (int)round($width * 2 / 3)];
}

/* ---------- pieces of an email body ---------- */

/* A paragraph of trusted HTML. */
function eui_p(string $html): string
{
    return '<p style="margin:0 0 16px;font-family:'.EU_SANS.';font-size:16px;line-height:1.6;color:#2f2208">'.$html.'</p>';
}

/* The main button: a table cell with the bronze fill, so it shows in every email app (Outlook included). Outlook for
   Windows ignores padding on a link, so the cell carries it there (mso-padding-alt, which only Outlook reads); every
   other app pads the link itself, so the whole button is the tap target. */
function eui_button(string $label, string $url): string
{
    return '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:8px 0 24px"><tr>'
        .'<td align="center" bgcolor="#3b2a0a" style="background:#3b2a0a;border-radius:999px;mso-padding-alt:14px 28px">'
        .'<a href="'.esc(eu_url($url)).'" style="display:inline-block;padding:14px 28px;font-family:'.EU_SANS.';font-weight:600;font-size:15px;line-height:1.2;color:#ffffff;text-decoration:none;border-radius:999px">'.eu_text($label).'</a>'
        .'</td></tr></table>';
}

function eui_link(string $label, string $url): string
{
    return '<a href="'.esc(eu_url($url)).'" style="color:#8a6420;text-decoration:underline">'.eu_text($label).'</a>';
}

/* A code in a dashed sand panel. The markers let a send check take the whole panel out when the code has ended. */
function eui_code(string $code, string $line = ''): string
{
    return '<!--eu:code--><table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:4px 0 20px"><tr>'
        .'<td class="eu-panel" align="center" bgcolor="#f3ebdc" style="background:#f3ebdc;border:1px dashed #b8862b;border-radius:12px;padding:18px;text-align:center">'
        .'<div class="eu-hd" style="font-family:'.EU_MONO.';font-size:24px;font-weight:600;letter-spacing:.12em;color:#3b2a0a">'.eu_text($code).'</div>'
        .($line !== '' ? '<div style="margin-top:6px;font-family:'.EU_SANS.';font-size:14px;line-height:1.5;color:#6b5a3a">'.eu_text($line).'</div>' : '')
        .'</td></tr></table><!--/eu:code-->';
}

/* A product card: photo on the left, name, the one promise (with its dagger), the price when known, and a link.
   $view is email_product_view(). */
function eui_product(array $view, string $buttonLabel = ''): string
{
    $name = (string)($view['name'] ?? '');
    $url = (string)($view['url'] ?? '');
    $img = (string)($view['img'] ?? '');
    $promise = trim((string)($view['promise'] ?? ''));
    $price = trim((string)($view['price_text'] ?? ''));
    $photo = $img !== ''
        ? '<img class="eu-img" src="'.esc(eu_url($img)).'" width="120" height="120" alt="'.eu_text($name).'" style="display:block;width:120px;height:120px;border:0;border-radius:8px">'
        : '';
    if ($photo !== '' && $url !== '') $photo = '<a href="'.esc(eu_url($url)).'" style="text-decoration:none">'.$photo.'</a>';
    $text = '<div class="eu-hd" style="font-family:'.EU_SANS.';font-size:18px;line-height:1.3;font-weight:700;color:#3b2a0a;margin:0 0 6px">'.eu_text($name).'</div>';
    if ($promise !== '') $text .= '<div style="font-family:'.EU_SANS.';font-size:15px;line-height:1.5;color:#2f2208;margin:0 0 6px">'.eu_text($promise).'&dagger;</div>';
    if ($price !== '') $text .= '<div style="font-family:'.EU_SANS.';font-size:15px;line-height:1.5;font-weight:600;color:#2f2208;margin:0 0 6px">'.eu_text($price).'</div>';
    if ($buttonLabel !== '' && $url !== '') $text .= '<div style="font-family:'.EU_SANS.';font-size:15px;line-height:1.5;margin:4px 0 0">'.eui_link($buttonLabel, $url).'</div>';
    return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 20px;border:1px solid #e8dfca;border-radius:12px"><tr>'
        .($photo !== '' ? '<td class="eu-col" width="136" valign="top" style="width:136px;padding:16px 0 16px 16px">'.$photo.'</td>' : '')
        .'<td class="eu-col" valign="top" style="padding:16px">'.$text.'</td>'
        .'</tr></table>';
}

/* A label and value table. Each row: ['label' => ..., 'value' => ...] (plain text), 'value_html' for a value that is
   already HTML, 'total' => true for the bold closing row. A two-item list [label, value] works too. */
function eui_rows(array $rows): string
{
    $out = '';
    foreach ($rows as $row) {
        if (!is_array($row)) continue;
        $label = (string)($row['label'] ?? ($row[0] ?? ''));
        $value = array_key_exists('value_html', $row) ? (string)$row['value_html'] : eu_text((string)($row['value'] ?? ($row[1] ?? '')));
        $total = !empty($row['total']);
        $cell = 'padding:8px 0;font-family:'.EU_SANS.';font-size:15px;line-height:1.4;'.($total ? 'border-top:1px solid #e8dfca;font-weight:700;' : '');
        $out .= '<tr><td style="'.$cell.'color:'.($total ? '#2f2208' : '#6b5a3a').'">'.eu_text($label).'</td>'
            .'<td align="right" style="'.$cell.'color:#2f2208;text-align:right">'.$value.'</td></tr>';
    }
    return $out === '' ? '' : '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 20px">'.$out.'</table>';
}

/* Order lines: name, quantity, a Smartship tag when the line repeats, the amount on the right. Each item: name (or
   product_name), qty (or quantity), amount (a number, the line total; or amount_text, already formatted), smartship. */
function eui_lines(array $items, string $currency): string
{
    $out = '';
    foreach ($items as $item) {
        if (!is_array($item)) continue;
        $name = (string)($item['name'] ?? ($item['product_name'] ?? ''));
        $qty = (int)($item['qty'] ?? ($item['quantity'] ?? 1));
        if (isset($item['amount_text'])) $amount = (string)$item['amount_text'];
        elseif (isset($item['amount']) && is_numeric($item['amount'])) $amount = function_exists('money_in') ? money_in((float)$item['amount'], $currency) : number_format((float)$item['amount'], 2);
        else $amount = '';
        $tag = !empty($item['smartship']) ? ' <span style="font-family:'.EU_MONO.';font-size:11px;letter-spacing:.08em;text-transform:uppercase;color:#8a6420">Smartship</span>' : '';
        $out .= '<tr><td style="padding:10px 0;border-bottom:1px solid #e8dfca;font-family:'.EU_SANS.';font-size:15px;line-height:1.4;color:#2f2208">'
            .eu_text($name).' &times; '.max(1, $qty).$tag.'</td>'
            .'<td align="right" style="padding:10px 0;border-bottom:1px solid #e8dfca;font-family:'.EU_SANS.';font-size:15px;line-height:1.4;color:#2f2208;text-align:right;white-space:nowrap">'.eu_text($amount).'</td></tr>';
    }
    return $out === '' ? '' : '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 16px">'.$out.'</table>';
}

/* Numbered steps. Each: ['title' => ..., 'text' => ...] (plain text) or a plain string. A step may carry
   'link' => [label, url]: a link on its own line under the text. */
function eui_steps(array $steps): string
{
    $out = '';
    $n = 0;
    foreach ($steps as $step) {
        $n++;
        $title = is_array($step) ? (string)($step['title'] ?? '') : (string)$step;
        $text = is_array($step) ? (string)($step['text'] ?? '') : '';
        $link = (is_array($step) && is_array($step['link'] ?? null)) ? array_values($step['link']) : [];
        $linkHtml = (trim((string)($link[0] ?? '')) !== '' && trim((string)($link[1] ?? '')) !== '')
            ? '<br><span style="font-size:15px">'.eui_link((string)$link[0], (string)$link[1]).'</span>' : '';
        $out .= '<tr><td valign="top" width="36" style="width:36px;padding:0 0 14px">'
            .'<div style="width:24px;height:24px;border-radius:12px;background:#3b2a0a;color:#ffffff;font-family:'.EU_SANS.';font-size:13px;font-weight:700;line-height:24px;text-align:center">'.$n.'</div></td>'
            .'<td valign="top" style="padding:0 0 14px;font-family:'.EU_SANS.';font-size:16px;line-height:1.5;color:#2f2208">'
            .($title !== '' ? '<strong>'.eu_text($title).'</strong>' : '')
            .($text !== '' ? ($title !== '' ? '<br>' : '').'<span style="font-size:15px;color:#2f2208">'.eu_text($text).'</span>' : '')
            .$linkHtml
            .'</td></tr>';
    }
    return $out === '' ? '' : '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 16px">'.$out.'</table>';
}

/* Small print in the body (trusted HTML). */
function eui_note(string $html): string
{
    return '<p style="margin:0 0 16px;font-family:'.EU_SANS.';font-size:13px;line-height:1.6;color:#6b5a3a">'.$html.'</p>';
}

/* Someone's words, set off with a gold rule (a support reply, a quote). Plain text; line breaks kept. */
function eui_quote(string $text, string $who = ''): string
{
    return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 20px"><tr>'
        .'<td style="border-left:3px solid #ecd27a;padding:4px 0 4px 16px">'
        .'<p style="margin:0;font-family:'.EU_SANS.';font-size:16px;line-height:1.6;color:#2f2208">'.nl2br(eu_text($text), false).'</p>'
        .($who !== '' ? '<p style="margin:8px 0 0;font-family:'.EU_SANS.';font-size:13px;line-height:1.5;color:#6b5a3a">'.eu_text($who).'</p>' : '')
        .'</td></tr></table>';
}

/* A picture in the body, $width wide on a desktop and full width on a phone. */
function eui_image(string $src, string $alt, string $href = '', int $width = 536): string
{
    $width = max(40, min(600, $width));
    [, $height] = eu_image_size($src, $width);
    $img = '<img class="eu-img" src="'.esc(eu_url($src)).'" width="'.$width.'" height="'.$height.'" alt="'.eu_text($alt).'" style="display:block;width:100%;max-width:'.$width.'px;height:auto;border:0;border-radius:12px">';
    if ($href !== '') $img = '<a href="'.esc(eu_url($href)).'" style="text-decoration:none">'.$img.'</a>';
    return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 20px"><tr><td>'.$img.'</td></tr></table>';
}

function eui_divider(): string
{
    return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr><td style="padding:24px 0">'
        .'<div style="border-top:1px solid #e8dfca;height:0;font-size:0;line-height:0">&nbsp;</div></td></tr></table>';
}

/* Up to three figures side by side. Each: ['number' => ..., 'label' => ...] (plain text). */
function eui_stats(array $stats): string
{
    $stats = array_slice(array_values(array_filter($stats, 'is_array')), 0, 3);
    if (!$stats) return '';
    $width = (int)floor(100 / count($stats));
    $cells = '';
    foreach ($stats as $stat) {
        $cells .= '<td class="eu-col" valign="top" width="'.$width.'%" style="width:'.$width.'%;padding:0 8px 16px 0">'
            .'<div class="eu-hd" style="font-family:'.EU_SANS.';font-size:26px;line-height:1.2;font-weight:700;color:#3b2a0a">'.eu_text((string)($stat['number'] ?? ($stat['value'] ?? ''))).'</div>'
            .'<div style="font-family:'.EU_SANS.';font-size:13px;line-height:1.4;color:#6b5a3a">'.eu_text((string)($stat['label'] ?? '')).'</div></td>';
    }
    return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 16px"><tr>'.$cells.'</tr></table>';
}

/* The line by goal: two tiles a row (one on a phone), each the bottle photo, its one promise and its name, linking to
   its page. Only products on sale, at most eight. $countryCode is the reader's country; the tiles carry no price, so
   it is not used yet. */
function eui_goal_grid(string $countryCode = ''): string
{
    if (!function_exists('product_lineup') || !function_exists('products')) return '';
    $ids = [];
    foreach (products() as $row) {
        $entry = function_exists('product_lineup_entry') ? product_lineup_entry($row) : null;
        if ($entry && !isset($ids[$entry['sku']])) $ids[$entry['sku']] = (int)$row['product_id'];
    }
    $tiles = [];
    foreach (product_lineup() as $entry) {
        if (count($tiles) >= 8) break;
        if (empty($ids[$entry['sku']])) continue;
        $disk = dirname(__DIR__).'/assets/products/'.$entry['slug'].'.jpg';
        if (!is_file($disk)) continue;
        $promise = function_exists('product_outcome') ? trim((string)product_outcome((string)$entry['sku'])['promise']) : '';
        $url = eu_url('/m/product.php?id='.$ids[$entry['sku']]);
        $tiles[] = '<a href="'.esc($url).'" style="text-decoration:none;color:#2f2208">'
            .'<img class="eu-img" src="'.esc(eu_url('/m/assets/products/'.$entry['slug'].'.jpg')).'" width="248" height="248" alt="'.eu_text((string)$entry['name']).'" style="display:block;width:100%;max-width:248px;height:auto;border:0;border-radius:12px">'
            .'</a>'
            .($promise !== '' ? '<div style="margin:10px 0 4px;font-family:'.EU_SANS.';font-size:15px;line-height:1.4;color:#2f2208">'.eu_text($promise).'&dagger;</div>' : '')
            .'<div style="margin:0 0 4px;font-family:'.EU_SANS.';font-size:14px;line-height:1.4;font-weight:600">'.eui_link((string)$entry['name'], $url).'</div>';
    }
    if (!$tiles) return '';
    $rows = '';
    foreach (array_chunk($tiles, 2) as $pair) {
        $rows .= '<tr>';
        foreach ($pair as $i => $tile) {
            $rows .= '<td class="eu-col" valign="top" width="50%" style="width:50%;padding:0 '.($i === 0 ? '10px' : '0').' 20px '.($i === 1 ? '10px' : '0').'">'.$tile.'</td>';
        }
        if (count($pair) === 1) $rows .= '<td class="eu-col" width="50%" style="width:50%">&nbsp;</td>';
        $rows .= '</tr>';
    }
    return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 8px">'.$rows.'</table>';
}
