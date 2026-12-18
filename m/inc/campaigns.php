<?php
/*
 * Campaigns: the seasonal and one-off emails the owner writes, previews and schedules in Admin > Campaigns (table
 * m_email_campaigns, migration 093). A campaign is a draft until the owner schedules it; the campaigns job
 * (m/cron.d/65-email-campaigns.php) checks it again at its send time and queues it, 500 people a run, in address order.
 *
 * Who it goes to (segment_json):
 *   all        everyone whose latest email consent is yes, who is not suppressed and whose list check has not run out
 *   leads      the same people with no paid order
 *   customers  the same people with one paid order or more
 *   lapsed     customers whose last paid order was 90 days ago or more
 *   bought     the same people with a paid order holding one of the chosen products (product_ids)
 *   partners   active Brand Partners in the countries that run the program (flow partner_notice, PARTNER_EMAIL_ENABLED);
 *              the only segment whose words may talk about the Brand Partner program
 *   countries  optional: only contacts whose CRM country is one of these
 * Every other campaign goes out as the broadcast flow, so it needs the owner switch broadcast_v1 and BROADCASTS_ENABLED.
 *
 * The words carry merge tags, filled per reader at send time. A tag that cannot be filled stops the render, so a
 * campaign never goes out with an empty price, code or date. Block tags ({goal_grid}, {product:SLUG}, {trio_cards})
 * stand on their own line of the message.
 */
require_once __DIR__.'/mailer.php';
@include_once __DIR__.'/offers.php';
@include_once __DIR__.'/pricing.php';
@include_once __DIR__.'/packs.php';

const CAMPAIGN_BATCH = 500;
const CAMPAIGN_FIRST_TOKEN = 'UPWCAMPAIGNFIRSTNAME';
const CAMPAIGN_ZONE = 'America/Chicago';

/* The segments, in the words the editor shows. */
function campaign_segments(): array
{
    return [
        'all' => 'Everyone who said yes to email',
        'leads' => 'People who have not bought yet',
        'customers' => 'Customers (one paid order or more)',
        'lapsed' => 'Customers whose last order was 90 days ago or more',
        'bought' => 'People who bought one of the products I pick',
        'partners' => 'Brand Partners in program countries',
    ];
}

/* The merge tags the editor lists: tag => what it becomes. */
function campaign_merge_tags(): array
{
    return [
        '{first}' => 'The reader\'s first name ("there" when we do not have one).',
        '{code}' => 'The promo code you pick below.',
        '{promo_line}' => 'What the code gives: "20% off" or "free shipping", with ", through Nov 29" when it has an end date.',
        '{pct}' => 'The bundle\'s percent off (or the code\'s, when there is no bundle).',
        '{ends}' => 'When the bundle or code ends: "Dec 25 at 11:59 PM CT".',
        '{days_left}' => 'Whole days from the send day to the end day (2 or more).',
        '{routine_line}' => 'The Mix & save line from Admin > Offers.',
        '{bundle_url}' => 'The bundle\'s page (for the button link).',
        '{goal_grid}' => 'On its own line: the formulas by goal, with photos.',
        '{product:cardioflow}' => 'On its own line: one product card with its price in the reader\'s currency. Use any product name in lower case.',
        '{trio_cards}' => 'On its own line: a card for each bottle in the bundle.',
    ];
}

/* The hero pictures an editor may pick: the files in m/assets/email that are photos. */
function campaign_hero_images(): array
{
    $out = [];
    foreach (glob(dirname(__DIR__).'/assets/email/*.jpg') ?: [] as $file) $out[] = basename($file);
    sort($out);
    return $out;
}

function campaigns_ready(?mysqli $db): bool
{
    if (!$db) return false;
    $q = @$db->query("SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='m_email_campaigns' LIMIT 1");
    return (bool)($q && $q->fetch_row());
}

function campaign_get(mysqli $db, int $id): ?array
{
    $stmt = $db->prepare('SELECT * FROM m_email_campaigns WHERE id=? LIMIT 1');
    if (!$stmt) return null;
    $stmt->bind_param('i', $id);
    if (!$stmt->execute()) return null;
    return $stmt->get_result()->fetch_assoc() ?: null;
}

/* The audience of a campaign, checked: ['segment' => key, 'countries' => [CC...], 'product_ids' => [int...]]. */
function campaign_segment(array $campaign): array
{
    $raw = json_decode((string)($campaign['segment_json'] ?? ''), true);
    $raw = is_array($raw) ? $raw : [];
    $segment = (string)($raw['segment'] ?? 'all');
    if (!isset(campaign_segments()[$segment])) $segment = 'all';
    $countries = [];
    foreach ((array)($raw['countries'] ?? []) as $cc) {
        $cc = strtoupper(preg_replace('/[^A-Za-z]/', '', (string)$cc));
        if (strlen($cc) === 2) $countries[$cc] = $cc;
    }
    $ids = [];
    foreach ((array)($raw['product_ids'] ?? []) as $pid) if ((int)$pid > 0) $ids[(int)$pid] = (int)$pid;
    return ['segment' => $segment, 'countries' => array_values($countries), 'product_ids' => array_values($ids)];
}

function campaign_segment_json(string $segment, array $countries, array $productIds): string
{
    return (string)json_encode(campaign_segment(['segment_json' => json_encode(['segment' => $segment, 'countries' => $countries, 'product_ids' => $productIds])]), JSON_UNESCAPED_SLASHES);
}

/* The segment and countries in a few words, for the list. */
function campaign_segment_words(array $campaign): string
{
    $seg = campaign_segment($campaign);
    $words = campaign_segments()[$seg['segment']];
    if ($seg['segment'] === 'bought' && $seg['product_ids']) {
        $names = [];
        foreach ($seg['product_ids'] as $pid) {
            $row = function_exists('product_row') ? product_row($pid) : null;
            $names[] = $row ? (string)$row['product_name'] : '#'.$pid;
        }
        $words = 'People who bought '.implode(' or ', $names);
    }
    if ($seg['countries']) $words .= ' in '.implode(', ', $seg['countries']);
    return $words;
}

/* The flow a campaign goes out as. */
function campaign_flow(array $campaign): string
{
    return campaign_segment($campaign)['segment'] === 'partners' ? 'partner_notice' : 'broadcast';
}

/* The countries that run the Brand Partner program. */
function campaign_program_countries(): array
{
    $out = [];
    if (!function_exists('countries_all') || !function_exists('country_mlm')) return $out;
    foreach (countries_all(true) as $c) if (country_mlm((string)$c['country_code'])) $out[] = (string)$c['country_code'];
    return $out;
}

/* One page of the audience, before the per-person checks: rows ['email', 'name', 'country', 'member_id'] with an address
   after $after, in address order. The job pages through it with last_email; a short page is the last one. */
function campaign_audience_page(mysqli $db, array $campaign, string $after, int $limit): array
{
    $seg = campaign_segment($campaign);
    $limit = max(1, min(2000, $limit));
    $types = 's'; $params = [strtolower($after)];
    if ($seg['segment'] === 'partners') {
        $codes = campaign_program_countries();
        if ($seg['countries']) $codes = array_values(array_intersect($codes, $seg['countries']));
        if (!$codes) return [];
        $sql = "SELECT LOWER(p.canonical_email) email, MIN(p.display_name) name, MIN(COALESCE(prof.country_code,'')) country, MIN(p.legacy_distributor_id) member_id
            FROM m_people p LEFT JOIN m_member_profiles prof ON prof.member_id=p.legacy_distributor_id
            WHERE p.account_kind='distributor' AND p.status='active' AND p.canonical_email<>'' AND LOWER(p.canonical_email)>?
              AND prof.country_code IN (".implode(',', array_fill(0, count($codes), '?')).")
            GROUP BY LOWER(p.canonical_email) ORDER BY email LIMIT ".$limit;
        $types .= str_repeat('s', count($codes)); array_push($params, ...$codes);
    } else {
        $sql = "SELECT email, TRIM(CONCAT(first_name,' ',last_name)) name, country_code country, '' member_id FROM m_crm_contacts
            WHERE consent_status='granted' AND suppressed=0 AND sunset_status<>'sunset' AND email>?";
        if ($seg['segment'] === 'leads') $sql .= ' AND paid_order_count=0';
        if ($seg['segment'] === 'customers' || $seg['segment'] === 'bought') $sql .= ' AND paid_order_count>=1';
        if ($seg['segment'] === 'lapsed') $sql .= ' AND paid_order_count>=1 AND last_paid_at IS NOT NULL AND last_paid_at<=NOW()-INTERVAL 90 DAY';
        if ($seg['countries']) {
            $sql .= ' AND country_code IN ('.implode(',', array_fill(0, count($seg['countries']), '?')).')';
            $types .= str_repeat('s', count($seg['countries'])); array_push($params, ...$seg['countries']);
        }
        $sql .= ' ORDER BY email LIMIT '.$limit;
    }
    $stmt = $db->prepare($sql);
    if (!$stmt) return [];
    $stmt->bind_param($types, ...$params);
    if (!$stmt->execute()) return [];
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    foreach ($rows as &$row) {
        $row['email'] = strtolower(trim((string)$row['email']));
        $row['country'] = strtoupper(trim((string)$row['country']));
    }
    unset($row);
    return $rows;
}

/* The per-person checks, read once for a whole count or batch: who is suppressed, whose latest consent is yes, and for
   "bought" who paid for one of the products. Read table by table (the addresses are matched here, not in SQL), so the
   tables' collations never have to agree. */
function campaign_checks(mysqli $db, array $campaign): array
{
    $seg = campaign_segment($campaign);
    $noOffer = [];
    if (function_exists('countries_all')) foreach (countries_all(false) as $c) if (campaign_offer_off($campaign, (string)$c['country_code'])) $noOffer[strtoupper((string)$c['country_code'])] = true;
    $suppressed = [];
    $q = @$db->query('SELECT email FROM m_suppress');
    if ($q) while ($r = $q->fetch_row()) $suppressed[strtolower(trim((string)$r[0]))] = true;
    $consented = [];
    if ($seg['segment'] !== 'partners') {
        $q = @$db->query("SELECT e.email, e.action FROM m_marketing_consent_events e
            JOIN (SELECT MAX(id) id FROM m_marketing_consent_events WHERE channel='email' GROUP BY email) last ON last.id=e.id");
        if ($q) while ($r = $q->fetch_row()) if ((string)$r[1] === 'granted') $consented[strtolower(trim((string)$r[0]))] = true;
    }
    $buyers = null;
    if ($seg['segment'] === 'bought') {
        $buyers = [];
        if ($seg['product_ids']) {
            $ids = implode(',', array_map('intval', $seg['product_ids']));
            $q = @$db->query("SELECT DISTINCT LOWER(o.email) FROM m_orders o JOIN m_order_items oi ON oi.order_id=o.id
                WHERE o.payment_status IN ('captured','partially_refunded') AND o.amount_captured>0 AND oi.product_id IN ({$ids})");
            if ($q) while ($r = $q->fetch_row()) $buyers[strtolower(trim((string)$r[0]))] = true;
        }
    }
    return ['segment' => $seg['segment'], 'suppressed' => $suppressed, 'consented' => $consented, 'buyers' => $buyers, 'no_offer' => $noOffer];
}

/* Whether this campaign is built on an offer that does not run in the reader's country (a percent-off code, a dated
   bundle, or the Mix & save line where the Reward Plan's shop rules hold): those readers are left out of the count and
   of the send, so nobody is promised a price the bag will not give. */
function campaign_offer_off(array $campaign, string $cc): bool
{
    $country = $cc !== '' && function_exists('country_get') ? country_get($cc) : null;
    if (!$country || !function_exists('retail_offers_on') || retail_offers_on($country)) return false;
    if ((int)($campaign['bundle_product_id'] ?? 0) > 0) return true;
    $promo = campaign_promo($campaign);
    if ($promo && (string)($promo['kind'] ?? '') === 'percent') return true;
    return strpos(implode(' ', campaign_text_fields($campaign)), '{routine_line}') !== false;
}

function campaign_row_ok(array $row, array $checks): bool
{
    $email = (string)$row['email'];
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || isset($checks['suppressed'][$email])) return false;
    if ($checks['segment'] !== 'partners' && !isset($checks['consented'][$email])) return false;
    if (is_array($checks['buyers']) && !isset($checks['buyers'][$email])) return false;
    if (isset($checks['no_offer'][strtoupper((string)($row['country'] ?? ''))])) return false;
    return true;
}

/* How many people the campaign would go to now. */
function campaign_count(mysqli $db, array $campaign): int
{
    $checks = campaign_checks($db, $campaign);
    $n = 0; $after = '';
    for ($guard = 0; $guard < 500; $guard++) {
        $rows = campaign_audience_page($db, $campaign, $after, 2000);
        foreach ($rows as $row) if (campaign_row_ok($row, $checks)) $n++;
        if (count($rows) < 2000) break;
        $after = (string)end($rows)['email'];
    }
    return $n;
}

/* "About 5 hours to send to 1,785 people." The queue sends 100 emails each 15-minute run. */
function campaign_estimate(int $n): string
{
    $hours = max(1, (int)ceil($n / 400));
    return 'About '.$hours.' hour'.($hours === 1 ? '' : 's').' to send to '.number_format($n).' '.($n === 1 ? 'person' : 'people').'.';
}

/* ---------- the offer behind a campaign ---------- */

/* The m_promos row of the campaign's code (live or not), or null. */
function campaign_promo(array $campaign): ?array
{
    $code = strtoupper(trim((string)($campaign['promo_code'] ?? '')));
    $db = function_exists('db') ? db() : null;
    if ($code === '' || !$db) return null;
    $stmt = @$db->prepare('SELECT * FROM m_promos WHERE code=? LIMIT 1');
    if (!$stmt) return null;
    $stmt->bind_param('s', $code);
    if (!$stmt->execute()) return null;
    return $stmt->get_result()->fetch_assoc() ?: null;
}

/* Why a code would not work for everyone at $at ('' when it would). */
function campaign_promo_problem(?array $promo, string $code, DateTimeImmutable $at): string
{
    if (!$promo) return 'Code '.$code.' is not in Admin > Promos.';
    if (!function_exists('promotions_enabled') || !promotions_enabled()) return 'Promotions are switched off (Admin > Switches > PROMOTIONS_ENABLED), so code '.$code.' would not work at checkout.';
    if (!empty($promo['first_order_only']) || trim((string)($promo['assigned_email'] ?? '')) !== '' || !empty($promo['single_use'])) {
        return 'Code '.$code.' is a first-order or personal code. A campaign needs a code anyone may use.';
    }
    $atDb = $at->setTimezone(email_db_zone());
    $starts = !empty($promo['starts_at']) ? email_moment((string)$promo['starts_at']) : null;
    $ends = !empty($promo['ends_at']) ? email_moment((string)$promo['ends_at']) : null;
    if (empty($promo['active']) || ($starts && $atDb < $starts) || ($ends && $atDb > $ends)) {
        return 'Code '.$code.' is not live at the send time ('.campaign_time_text($at).'). Check its dates in Admin > Promos.';
    }
    return '';
}

/* The campaign's bundle row (on sale or not), or null. */
function campaign_bundle(array $campaign): ?array
{
    $pid = (int)($campaign['bundle_product_id'] ?? 0);
    if ($pid <= 0 || !function_exists('product_row')) return null;
    $row = product_row($pid);
    return ($row && function_exists('product_is_bundle') && product_is_bundle($row)) ? $row : null;
}

/* Is a bundle's offer live at $at? Its dates and percent from bundle_offer(), and the bundle on sale. */
function campaign_bundle_problem(?array $bundle, DateTimeImmutable $at): string
{
    if (!$bundle || !function_exists('bundle_offer')) return 'The bundle chosen is not a bundle in Admin > Products.';
    $offer = bundle_offer($bundle);
    $pct = (int)$offer['percent'];
    $starts = $offer['starts']; $ends = $offer['ends'];
    $live = $pct >= 1 && $pct <= 60 && $ends instanceof DateTimeImmutable && $at <= $ends
        && (!$starts instanceof DateTimeImmutable || ($at >= $starts && $starts < $ends));
    if (!$live) return 'The bundle '.(string)$bundle['product_name'].' is not on sale at the send time ('.campaign_time_text($at).'). Check its percent and dates in Admin > Products.';
    if ((string)($bundle['status'] ?? '1') === '0' || (float)($bundle['price'] ?? 0) <= 0) return 'The bundle '.(string)$bundle['product_name'].' is not published in Admin > Products.';
    return '';
}

/* ---------- time ---------- */

/* "Tue, Dec 8, 2026, 10:00 AM CT" */
function campaign_time_text($when): string
{
    $m = email_moment($when);
    return $m ? $m->setTimezone(new DateTimeZone(CAMPAIGN_ZONE))->format('D, M j, Y, g:i A').' CT' : '';
}

/* "Dec 25 at 11:59 PM CT" */
function campaign_ends_text(DateTimeImmutable $end): string
{
    return $end->setTimezone(new DateTimeZone(CAMPAIGN_ZONE))->format('M j \a\t g:i A').' CT';
}

/* A date and time typed in a zone ("2026-12-08 10:00" or "2026-12-08T10:00"), or null. */
function campaign_parse_local(string $local, string $zone = CAMPAIGN_ZONE): ?DateTimeImmutable
{
    $local = str_replace('T', ' ', trim($local));
    if (!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}(:\d{2})?$/', $local)) return null;
    try { $tz = new DateTimeZone($zone); } catch (Throwable $e) { return null; }
    $m = DateTimeImmutable::createFromFormat(strlen($local) === 16 ? 'Y-m-d H:i' : 'Y-m-d H:i:s', $local, $tz);
    if (!$m || $m->format(strlen($local) === 16 ? 'Y-m-d H:i' : 'Y-m-d H:i:s') !== $local) return null;
    return $m;
}

/* ---------- words ---------- */

/* The fields an editor types, by the name an error uses. */
function campaign_text_fields(array $c): array
{
    return ['subject' => (string)($c['subject'] ?? ''), 'preheader' => (string)($c['preheader'] ?? ''), 'eyebrow' => (string)($c['eyebrow'] ?? ''),
        'heading' => (string)($c['heading'] ?? ''), 'message' => (string)($c['body_html'] ?? ''), 'button label' => (string)($c['cta_label'] ?? '')];
}

const CAMPAIGN_BLOCK_TAGS = '/^(goal_grid|trio_cards|product:[a-z0-9_-]+)$/';
const CAMPAIGN_INLINE_TAGS = '/^(first|code|promo_line|pct|ends|days_left|routine_line|bundle_url)$/';

/* Everything one render needs, worked out once: the reader's country, the moment, the code and the bundle. */
function campaign_context(array $c, string $cc, DateTimeImmutable $at): array
{
    return ['c' => $c, 'cc' => $cc, 'at' => $at, 'promo' => campaign_promo($c), 'bundle' => campaign_bundle($c)];
}

/* The end of the offer: the bundle's end, else the code's. */
function campaign_offer_end(array $ctx): ?DateTimeImmutable
{
    if ($ctx['bundle'] && function_exists('bundle_offer')) {
        $offer = bundle_offer($ctx['bundle']);
        if ($offer['ends'] instanceof DateTimeImmutable) return $offer['ends'];
    }
    if ($ctx['promo'] && !empty($ctx['promo']['ends_at'])) return email_moment((string)$ctx['promo']['ends_at']);
    return null;
}

/* The text an inline tag becomes; throws with the reason when it cannot be filled. */
function campaign_inline_value(string $tag, array $ctx): string
{
    $fail = static function (string $why) use ($tag): void { throw new RuntimeException('{'.$tag.'} cannot be filled: '.$why); };
    $promo = $ctx['promo']; $bundle = $ctx['bundle'];
    switch ($tag) {
        case 'first':
            return CAMPAIGN_FIRST_TOKEN;
        case 'code':
            if (!$promo) $fail('pick a promo code.');
            return strtoupper((string)$promo['code']);
        case 'promo_line':
            if (!$promo) $fail('pick a promo code.');
            if ((string)$promo['kind'] === 'freeship') $line = 'free shipping';
            elseif ((int)$promo['value'] > 0) $line = (int)$promo['value'].'% off';
            else $fail('code '.$promo['code'].' gives nothing.');
            if (!empty($promo['ends_at'])) $line .= ', through '.email_moment((string)$promo['ends_at'])->setTimezone(new DateTimeZone(CAMPAIGN_ZONE))->format('M j');
            return $line;
        case 'pct':
            if ($bundle && function_exists('bundle_offer')) {
                $pct = (int)bundle_offer($bundle)['percent'];
                if ($pct >= 1 && $pct <= 60) return (string)$pct;
                $fail('the bundle has no percent off set in Admin > Products.');
            }
            if ($promo && (string)$promo['kind'] === 'percent' && (int)$promo['value'] > 0) return (string)(int)$promo['value'];
            $fail('pick a bundle or a percent-off code.');
            return '';
        case 'ends':
            $end = campaign_offer_end($ctx);
            if (!$end) $fail('the bundle or code has no end date.');
            return campaign_ends_text($end);
        case 'days_left':
            $end = campaign_offer_end($ctx);
            if (!$end) $fail('the bundle or code has no end date.');
            $tz = new DateTimeZone(CAMPAIGN_ZONE);
            $from = new DateTimeImmutable($ctx['at']->setTimezone($tz)->format('Y-m-d'), $tz);
            $to = new DateTimeImmutable($end->setTimezone($tz)->format('Y-m-d'), $tz);
            $days = (int)$from->diff($to)->format('%r%a');
            if ($days < 2) $fail('the offer ends '.($days < 0 ? 'before' : 'within a day of').' the send time. Use a last-day email instead.');
            return (string)$days;
        case 'routine_line':
            $line = function_exists('routine_statement') ? trim((string)routine_statement()) : '';
            if ($line === '') $fail('Mix & save has no tiers in Admin > Offers.');
            return $line;
        case 'bundle_url':
            if (!$bundle) $fail('pick a bundle.');
            return app_url().'/m/product.php?id='.(int)$bundle['product_id'];
    }
    $fail('it is not a merge tag.');
    return '';
}

/* The HTML a block tag becomes; throws with the reason when it cannot be filled. */
function campaign_block_html(string $tag, array $ctx): string
{
    $cc = (string)$ctx['cc'];
    if ($tag === 'goal_grid') {
        $html = function_exists('eui_goal_grid') ? eui_goal_grid($cc) : '';
        if ($html === '') throw new RuntimeException('{goal_grid} cannot be filled: no formula is on sale.');
        return $html;
    }
    if ($tag === 'trio_cards') {
        if (!$ctx['bundle'] || !function_exists('pack_items')) throw new RuntimeException('{trio_cards} cannot be filled: pick a bundle.');
        $html = '';
        foreach (pack_items((int)$ctx['bundle']['product_id']) as $item) {
            $view = email_product_view((int)$item['product_id'], $cc);
            if ($view['name'] === '') continue;
            $html .= eui_product($view, 'See '.$view['name']);
        }
        if ($html === '') throw new RuntimeException('{trio_cards} cannot be filled: the bundle has no bottles in Admin > Products.');
        return $html;
    }
    if (strncmp($tag, 'product:', 8) === 0) {
        $slug = substr($tag, 8);
        $entry = null;
        foreach (product_lineup() as $e) if ($e['slug'] === $slug) $entry = $e;
        if (!$entry) throw new RuntimeException('{'.$tag.'} cannot be filled: there is no product called '.$slug.'.');
        $pid = 0;
        foreach (products(" where sku='".preg_replace('/[^A-Z0-9-]/', '', (string)$entry['sku'])."' order by product_id ") as $row) { $pid = (int)$row['product_id']; break; }
        if ($pid <= 0) throw new RuntimeException('{'.$tag.'} cannot be filled: '.$entry['name'].' is not on sale.');
        return eui_product(email_product_view($pid, $cc), 'See '.$entry['name']);
    }
    throw new RuntimeException('{'.$tag.'} cannot be filled: it is not a merge tag.');
}

/* Plain text with inline tags filled; a block tag here is an error. */
function campaign_fill_text(string $text, array $ctx): string
{
    return (string)preg_replace_callback('/\{([a-z_]+(?::[a-z0-9_-]+)?)\}/', static function (array $m) use ($ctx): string {
        if (preg_match(CAMPAIGN_BLOCK_TAGS, $m[1])) throw new RuntimeException('{'.$m[1].'} belongs on its own line in the message.');
        return campaign_inline_value($m[1], $ctx);
    }, $text);
}

/* The message as email blocks: one paragraph per blank-line block, line breaks kept; a block of only block tags
   becomes those blocks. */
function campaign_body_blocks(string $body, array $ctx): array
{
    $blocks = [];
    foreach (preg_split('/\r?\n\s*\r?\n/', trim($body)) as $part) {
        $part = trim($part);
        if ($part === '') continue;
        if (preg_match('/^(\s*\{(goal_grid|trio_cards|product:[a-z0-9_-]+)\}\s*)+$/', $part)) {
            preg_match_all('/\{([a-z_]+(?::[a-z0-9_-]+)?)\}/', $part, $tags);
            foreach ($tags[1] as $tag) $blocks[] = campaign_block_html($tag, $ctx);
            continue;
        }
        $html = '';
        foreach (preg_split('/(\{[a-z_]+(?::[a-z0-9_-]+)?\})/', $part, -1, PREG_SPLIT_DELIM_CAPTURE) as $piece) {
            if (preg_match('/^\{([a-z_]+(?::[a-z0-9_-]+)?)\}$/', $piece, $m)) {
                if (preg_match(CAMPAIGN_BLOCK_TAGS, $m[1])) throw new RuntimeException('{'.$m[1].'} belongs on its own line in the message.');
                $html .= esc(campaign_inline_value($m[1], $ctx));
            } else {
                $html .= esc($piece);
            }
        }
        $blocks[] = eui_p(nl2br($html, false));
    }
    return $blocks;
}

/* The campaign for one reader: [subject, html, error, preheader]. $contact: ['email', 'first', 'country']. $at: the send
   moment ({days_left} counts from it; now when null). When a tag cannot be filled, subject and html are '' and error
   says which tag and why. The footer (consent line, unsubscribe link, postal address) is filled when it is queued. */
function campaign_render(array $c, array $contact, ?DateTimeImmutable $at = null): array
{
    [$subject, $html, $error, $preheader] = campaign_render_base($c, strtoupper((string)($contact['country'] ?? '')), $at);
    if ($error !== '') return ['', '', $error, ''];
    [$subject, $html] = campaign_personalize($subject, $html, (string)($contact['first'] ?? ''));
    [$preheader] = campaign_personalize($preheader, '', (string)($contact['first'] ?? ''));
    return [$subject, $html, '', $preheader];
}

/* The render for one country with the first-name token still in it (the job renders once per country). */
function campaign_render_base(array $c, string $cc, ?DateTimeImmutable $at = null): array
{
    $at = $at ?? (!empty($c['send_at']) ? email_moment((string)$c['send_at']) : null) ?? email_now();
    $ctx = campaign_context($c, $cc, $at);
    try {
        $subject = trim(campaign_fill_text((string)$c['subject'], $ctx));
        $preheader = trim(campaign_fill_text((string)$c['preheader'], $ctx));
        $eyebrow = trim(campaign_fill_text((string)$c['eyebrow'], $ctx));
        $heading = trim(campaign_fill_text((string)$c['heading'], $ctx));
        $blocks = campaign_body_blocks((string)$c['body_html'], $ctx);
        $label = trim(campaign_fill_text((string)$c['cta_label'], $ctx));
        $url = trim(campaign_fill_text((string)$c['cta_url'], $ctx));
        $hero = basename(trim((string)$c['hero_image']));
        $heroSrc = ($hero !== '' && in_array($hero, campaign_hero_images(), true)) ? '/m/assets/email/'.$hero : '';
        $html = email_render([
            'heading' => $heading,
            'preheader' => $preheader,
            'eyebrow' => $eyebrow,
            'greeting' => CAMPAIGN_FIRST_TOKEN,
            'blocks' => $blocks,
            'cta' => ($label !== '' && $url !== '') ? ['label' => $label, 'url' => $url] : null,
            'hero' => $heroSrc !== '' ? ['src' => $heroSrc, 'alt' => $heading, 'href' => $url] : null,
            'signoff' => true,
            'kind' => campaign_flow($c) === 'partner_notice' ? 'partner' : 'marketing',
        ]);
    } catch (RuntimeException $e) {
        return ['', '', $e->getMessage(), ''];
    }
    return [$subject, $html, '', $preheader];
}

/* The first name put in: "Ada", or "there" when there is none. */
function campaign_personalize(string $subject, string $html, string $first): array
{
    $first = email_first_name($first);
    $name = $first !== '' ? $first : 'there';
    return [str_replace(CAMPAIGN_FIRST_TOKEN, $name, $subject), str_replace(CAMPAIGN_FIRST_TOKEN, esc($name), $html)];
}

/* ---------- checks before scheduling and again before sending ---------- */

/* Everything that stops a campaign from being scheduled for $at (or sent, when the job checks it again). An empty list
   means it may go. $checkPast: refuse a send time that has passed (scheduling only). */
function campaign_validate(mysqli $db, array $c, ?DateTimeImmutable $at, bool $checkPast = true): array
{
    $errors = [];
    $at = $at ?? email_now();
    if (trim((string)($c['subject'] ?? '')) === '') $errors[] = 'Add a subject.';
    if (trim((string)($c['heading'] ?? '')) === '') $errors[] = 'Add a heading.';
    if (trim((string)($c['body_html'] ?? '')) === '') $errors[] = 'Add the message.';
    $seg = campaign_segment($c);
    $partners = $seg['segment'] === 'partners';
    if ($seg['segment'] === 'bought' && !$seg['product_ids']) $errors[] = 'Pick at least one product for "People who bought".';
    if ((trim((string)($c['cta_label'] ?? '')) === '') !== (trim((string)($c['cta_url'] ?? '')) === '')) $errors[] = 'A button needs both a label and a link.';
    $url = trim((string)($c['cta_url'] ?? ''));
    if ($url !== '' && $url !== '{bundle_url}' && !preg_match('~^/m/[A-Za-z0-9_./?=&%-]*$~', $url) && stripos($url, app_url().'/') !== 0) {
        $errors[] = 'The button link must be a page on this site (it starts with /m/) or {bundle_url}.';
    }
    $hero = trim((string)($c['hero_image'] ?? ''));
    if ($hero !== '' && !in_array($hero, campaign_hero_images(), true)) $errors[] = 'The hero picture '.$hero.' is not in m/assets/email.';

    foreach (campaign_text_fields($c) as $field => $text) {
        if (preg_match('/\x{2014}|\x{2013}|&mdash;|&ndash;|&#8212;|&#8211;/u', $text)) $errors[] = 'Take the long dash out of the '.$field.'. Upward copy uses a comma, or "to" between numbers.';
        if (preg_match('/\b(cur(?:e|es|ed|ing)|treat\w*|prevent\w*|diagnos\w*)\b/i', $text, $m)) {
            $errors[] = 'The '.$field.' says "'.$m[1].'". Upward emails never say a formula cures, treats, prevents or diagnoses anything.';
        }
        if (!$partners && preg_match('/\b(brand partners?|compensation|income|downline|sponsor\w*)\b/i', $text, $m)) {
            $errors[] = 'The '.$field.' mentions "'.$m[1].'". Brand Partner words belong only in emails to Brand Partners.';
        }
        if (preg_match_all('/\{([^{}]*)\}/', $text, $tags)) {
            foreach ($tags[1] as $tag) {
                if (!preg_match(CAMPAIGN_BLOCK_TAGS, $tag) && !preg_match(CAMPAIGN_INLINE_TAGS, $tag)) $errors[] = 'The '.$field.' has {'.$tag.'}, which is not a merge tag.';
            }
        }
    }

    $promo = campaign_promo($c);
    $code = strtoupper(trim((string)($c['promo_code'] ?? '')));
    $promoLive = false;
    if ($code !== '') {
        $problem = campaign_promo_problem($promo, $code, $at);
        if ($problem !== '') $errors[] = $problem; else $promoLive = true;
    }
    $bundleLive = false;
    if ((int)($c['bundle_product_id'] ?? 0) > 0) {
        $problem = campaign_bundle_problem(campaign_bundle($c), $at);
        if ($problem !== '') $errors[] = $problem; else $bundleLive = true;
    }
    if (!empty($c['promo_required']) && !$promoLive && !$bundleLive && $code === '' && (int)($c['bundle_product_id'] ?? 0) <= 0) {
        $errors[] = 'This campaign is built around an offer: pick a live promo code or bundle before scheduling.';
    }
    if ($checkPast && $at <= email_now()) $errors[] = 'Pick a send time in the future.';

    /* every tag fills, for each country it goes to */
    $countries = $seg['countries'] ?: ($partners ? (campaign_program_countries() ?: ['NG']) : ['US', 'NG']);
    $seen = [];
    $reached = array_values(array_filter($countries, static fn($cc) => !campaign_offer_off($c, (string)$cc)));
    if (!$reached) $errors[] = 'The offer in this email does not run in '.implode(', ', $countries).', so nobody would get it. Take the offer out, or pick other countries.';
    foreach ($reached as $cc) {
        [, , $error] = campaign_render_base($c, $cc, $at);
        if ($error !== '' && !isset($seen[$error])) { $seen[$error] = true; $errors[] = 'In an email to '.$cc.': '.$error; }
    }
    return array_values(array_unique($errors));
}

/* ---------- actions ---------- */

function campaign_log(mysqli $db, int $id, string $actor, string $action, string $detail = ''): void
{
    $actor = substr($actor, 0, 110); $action = substr($action, 0, 40);
    $stmt = $db->prepare('INSERT INTO m_email_campaign_log (campaign_id, actor, action, detail) VALUES (?,?,?,?)');
    if (!$stmt) return;
    $stmt->bind_param('isss', $id, $actor, $action, $detail);
    $stmt->execute();
}

/* The log and the settings audit, for one action. */
function campaign_record(mysqli $db, array $c, string $actor, string $action, string $detail = '', $old = null, $new = null): void
{
    campaign_log($db, (int)$c['id'], $actor, $action, $detail);
    if (function_exists('settings_audit_record')) {
        $slug = preg_replace('/[^a-z0-9_]/', '', strtolower((string)$c['slug']));
        settings_audit_record($db, substr('email.campaign.'.$slug, 0, 80), $old, $new ?? ['action' => $action, 'detail' => $detail], $actor, substr('campaign '.$action, 0, 255));
    }
}

/* Schedule a campaign for a date and time typed in $zone (US Central in the editor). ['ok' => bool, 'errors' => [...],
   'send_at' => database time]. */
function campaign_schedule(mysqli $db, int $id, string $localDateTime, string $zone, string $operator): array
{
    $c = campaign_get($db, $id);
    if (!$c) return ['ok' => false, 'errors' => ['That campaign was not found.'], 'send_at' => ''];
    if ((string)$c['status'] !== 'draft') return ['ok' => false, 'errors' => ['Only a draft can be scheduled. This one is '.$c['status'].'.'], 'send_at' => ''];
    $at = campaign_parse_local($localDateTime, $zone);
    if (!$at) return ['ok' => false, 'errors' => ['Enter the send date and time.'], 'send_at' => ''];
    $errors = campaign_validate($db, $c, $at, true);
    if ($errors) return ['ok' => false, 'errors' => $errors, 'send_at' => ''];
    $sendAt = $at->setTimezone(email_db_zone())->format('Y-m-d H:i:s');
    $stmt = $db->prepare("UPDATE m_email_campaigns SET status='scheduled', send_at=?, send_zone=?, queued_count=0, last_email='', updated_by=? WHERE id=? AND status='draft'");
    $stmt->bind_param('sssi', $sendAt, $zone, $operator, $id);
    if (!$stmt->execute() || $stmt->affected_rows !== 1) return ['ok' => false, 'errors' => ['The campaign changed while you were scheduling it. Open it again.'], 'send_at' => ''];
    campaign_record($db, $c, $operator, 'scheduled', 'for '.campaign_time_text($at).' to '.campaign_segment_words($c), ['status' => 'draft'], ['status' => 'scheduled', 'send_at' => $sendAt]);
    return ['ok' => true, 'errors' => [], 'send_at' => $sendAt];
}

/* Cancel a scheduled or sending campaign. Not started: back to a draft. Started: 'cancelled', and every email it queued
   that has not gone yet is taken off the queue. ['ok' => bool, 'message' => string]. */
function campaign_cancel(mysqli $db, int $id, string $operator): array
{
    $c = campaign_get($db, $id);
    if (!$c || !in_array((string)$c['status'], ['scheduled', 'sending'], true)) return ['ok' => false, 'message' => 'Only a scheduled or sending campaign can be canceled.'];
    $started = (string)$c['status'] === 'sending' || (int)$c['queued_count'] > 0;
    $status = $started ? 'cancelled' : 'draft';
    $stmt = $db->prepare("UPDATE m_email_campaigns SET status=?, send_at=IF(?='draft', NULL, send_at), updated_by=? WHERE id=? AND status IN ('scheduled','sending')");
    $stmt->bind_param('sssi', $status, $status, $operator, $id);
    if (!$stmt->execute() || $stmt->affected_rows !== 1) return ['ok' => false, 'message' => 'The campaign changed while you were canceling it. Open it again.'];
    $pulled = 0;
    $like = 'campaign:'.$id.':%';
    $flow = campaign_flow($c);
    $q = $db->prepare("UPDATE m_email_queue SET status='cancelled', delivery_status='cancelled', error='campaign canceled' WHERE dedupe_key LIKE ? AND flow=? AND status='queued'");
    if ($q) { $q->bind_param('ss', $like, $flow); $q->execute(); $pulled = $q->affected_rows; }
    campaign_record($db, $c, $operator, 'cancelled', $started ? $pulled.' unsent email(s) taken off the queue' : 'back to draft', ['status' => $c['status']], ['status' => $status, 'pulled' => $pulled]);
    return ['ok' => true, 'message' => $started ? 'Canceled. '.$pulled.' email(s) that had not gone yet were taken off the queue.' : 'Canceled. The campaign is a draft again.'];
}

/* Send a draft now: checked as if scheduled for this minute, then the first batch is queued at once. */
function campaign_send_now(mysqli $db, int $id, string $operator): array
{
    $c = campaign_get($db, $id);
    if (!$c || (string)$c['status'] !== 'draft') return ['ok' => false, 'errors' => ['Only a draft can be sent.']];
    $now = email_now();
    $errors = campaign_validate($db, $c, $now, false);
    if ($errors) return ['ok' => false, 'errors' => $errors];
    $sendAt = $now->format('Y-m-d H:i:s');
    $stmt = $db->prepare("UPDATE m_email_campaigns SET status='scheduled', send_at=?, send_zone=?, queued_count=0, last_email='', updated_by=? WHERE id=? AND status='draft'");
    $zone = CAMPAIGN_ZONE;
    $stmt->bind_param('sssi', $sendAt, $zone, $operator, $id);
    if (!$stmt->execute() || $stmt->affected_rows !== 1) return ['ok' => false, 'errors' => ['The campaign changed. Open it again.']];
    campaign_record($db, $c, $operator, 'send_now', 'sent now to '.campaign_segment_words($c), ['status' => 'draft'], ['status' => 'scheduled', 'send_at' => $sendAt]);
    $log = [];
    $fresh = campaign_get($db, $id);
    if ($fresh) campaign_run($db, $fresh, $log);
    return ['ok' => true, 'errors' => [], 'log' => $log];
}

/* ---------- the job ---------- */

/* Every campaign due now or part-sent: checked again, then the next batch queued. */
function campaigns_job(mysqli $db, array &$log): void
{
    if (!campaigns_ready($db)) { $log[] = 'Campaigns: not set up yet (migration pending)'; return; }
    $res = $db->query("SELECT * FROM m_email_campaigns WHERE (status='scheduled' AND send_at IS NOT NULL AND send_at<=NOW()) OR status='sending' ORDER BY send_at, id");
    if (!$res) { $log[] = 'Campaigns: unreadable'; return; }
    $n = 0;
    while ($c = $res->fetch_assoc()) { campaign_run($db, $c, $log); $n++; }
    if ($n === 0) $log[] = 'Campaigns: none due';
}

/* An owner alert about a campaign, once per campaign, kind and day. */
function campaign_alert(array $c, string $kind, string $subject, string $body): void
{
    @include_once __DIR__.'/notify.php';
    if (function_exists('owner_alert')) owner_alert('campaign:'.(int)$c['id'].':'.$kind.':'.date('Y-m-d'), $subject, $body, '/m/admin/campaigns.php?edit='.(int)$c['id']);
}

/* One campaign, one run. */
function campaign_run(mysqli $db, array $c, array &$log): void
{
    $id = (int)$c['id'];
    $name = (string)$c['name'];
    $flow = campaign_flow($c);
    $sendAt = email_moment((string)$c['send_at']) ?? email_now();
    $now = email_now();
    $toDraft = static function (string $action, string $why) use ($db, $c, $id): void {
        $stmt = $db->prepare("UPDATE m_email_campaigns SET status='draft', send_at=NULL, updated_by='email campaigns job' WHERE id=? AND status IN ('scheduled','sending')");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        campaign_record($db, $c, 'email campaigns job', $action, $why, ['status' => $c['status']], ['status' => 'draft']);
    };
    if ((string)$c['status'] === 'scheduled' && $now > $sendAt->modify('+2 days')) {
        $toDraft('missed', 'it could not go out within 2 days of its send time');
        campaign_alert($c, 'missed', 'Campaign not sent: '.$name, 'The campaign "'.$name.'" was scheduled for '.campaign_time_text($sendAt).' and could not go out within 2 days, so it is a draft again.');
        $log[] = 'Campaigns: '.$c['slug'].' missed its send window, back to draft';
        return;
    }
    $status = email_flow_status($flow);
    if (!$status['on']) {
        $last = $db->query('SELECT action, detail FROM m_email_campaign_log WHERE campaign_id='.$id.' ORDER BY id DESC LIMIT 1');
        $lastRow = $last ? $last->fetch_assoc() : null;
        if (!$lastRow || $lastRow['action'] !== 'held' || $lastRow['detail'] !== $status['reason']) campaign_log($db, $id, 'email campaigns job', 'held', (string)$status['reason']);
        campaign_alert($c, 'held', 'Campaign waiting: '.$name, 'The campaign "'.$name.'" is due but cannot go out yet. '.$status['reason']);
        $log[] = 'Campaigns: '.$c['slug'].' held ('.$status['reason'].')';
        return;
    }
    $errors = campaign_validate($db, $c, $sendAt, false);
    if ($errors) {
        $toDraft('returned', implode(' ', $errors));
        campaign_alert($c, 'returned', 'Campaign stopped: '.$name, 'The campaign "'.$name.'" was checked again before sending and stopped, so it is a draft again:'."\n\n".implode("\n", $errors));
        $log[] = 'Campaigns: '.$c['slug'].' failed its check, back to draft';
        return;
    }
    if ((string)$c['status'] === 'scheduled') {
        $start = $db->prepare("UPDATE m_email_campaigns SET status='sending', updated_by='email campaigns job' WHERE id=? AND status='scheduled'");
        $start->bind_param('i', $id);
        $start->execute();
        if ($start->affected_rows !== 1) return;
        campaign_record($db, $c, 'email campaigns job', 'sending', 'to '.campaign_segment_words($c), ['status' => 'scheduled'], ['status' => 'sending']);
        $c['status'] = 'sending';
    }

    $rows = campaign_audience_page($db, $c, (string)$c['last_email'], CAMPAIGN_BATCH);
    $checks = campaign_checks($db, $c);
    $code = strtoupper(trim((string)($c['promo_code'] ?? '')));
    $check = [];
    if ($code !== '') $check[] = 'promo:'.$code;
    if ((int)($c['bundle_product_id'] ?? 0) > 0) $check[] = 'bundle:'.(int)$c['bundle_product_id'];
    $check[] = 'campaign:'.$id;
    $expires = $sendAt->modify('+2 days');
    /* {days_left} is counted from the send day, so an email the frequency cap holds past that day would show a stale
       count: it is dropped at the end of the send day (Central) instead */
    if (strpos(implode(' ', [(string)$c['subject'], (string)$c['preheader'], (string)$c['eyebrow'], (string)$c['heading'], (string)$c['body_html'], (string)$c['cta_label']]), '{days_left}') !== false) {
        $central = new DateTimeZone(CAMPAIGN_ZONE);
        $dayEnd = (new DateTimeImmutable($sendAt->setTimezone($central)->format('Y-m-d').' 23:59:59', $central))->setTimezone(email_db_zone());
        if ($dayEnd < $expires) $expires = $dayEnd;
    }
    $bases = [];
    $queued = 0; $failed = 0;
    foreach ($rows as $row) {
        if (!campaign_row_ok($row, $checks)) continue;
        $cc = (string)$row['country'];
        if (!preg_match('/^[A-Z]{2}$/', $cc)) $cc = '';
        if (!isset($bases[$cc])) $bases[$cc] = campaign_render_base($c, $cc, $sendAt);
        [$subject, $html, $error] = $bases[$cc];
        if ($error !== '') { $failed++; continue; }
        [$subject, $html] = campaign_personalize($subject, $html, (string)$row['name']);
        $rowCheck = $check;
        if ($flow === 'partner_notice' && (string)$row['member_id'] !== '') $rowCheck[] = 'partner:'.$row['member_id'];
        $opts = ['campaign' => (string)$c['slug'], 'priority' => 6, 'expires_at' => $expires, 'check_ref' => implode('|', $rowCheck)];
        if ($cc !== '') $opts['country'] = $cc;
        if (mail_enqueue((string)$row['email'], (string)$row['name'], $flow, $subject, $html, 'campaign:'.$id.':'.$row['email'], 0, $opts)) $queued++;
    }
    $lastEmail = $rows ? (string)end($rows)['email'] : (string)$c['last_email'];
    $done = count($rows) < CAMPAIGN_BATCH;
    $newStatus = $done ? 'sent' : 'sending';
    /* only while it is still sending: a cancel during this run stays cancelled, and the send-time check (campaign:ID)
       then stops every email this run queued after it */
    $save = $db->prepare('UPDATE m_email_campaigns SET queued_count=queued_count+?, last_email=?, status=?, updated_by=\'email campaigns job\' WHERE id=? AND status=\'sending\'');
    $save->bind_param('issi', $queued, $lastEmail, $newStatus, $id);
    $save->execute();
    $saved = $save->affected_rows === 1;
    if ($failed > 0) campaign_log($db, $id, 'email campaigns job', 'render_failed', $failed.' email(s) could not be filled and were left out');
    if (!$saved) {
        $log[] = 'Campaigns: '.$c['slug'].' was canceled or changed during this run; it was left as it is';
        return;
    }
    if ($done) {
        $total = (int)$c['queued_count'] + $queued;
        campaign_record($db, $c, 'email campaigns job', 'sent', $total.' email(s) queued', ['status' => 'sending'], ['status' => 'sent', 'queued' => $total]);
    }
    $log[] = 'Campaigns: '.$c['slug'].' queued '.$queued.($done ? ', finished' : ', more next run');
}
