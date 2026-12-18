<?php
declare(strict_types=1);

/*
 * The Brand Partner Business Center (package BACKOFFICE, wave 2).
 *
 * Everything a partner sees after signing in at /m/business-login.php: home, statements,
 * team tree and list, customers, orders, enrollment with a pack, paying that pack, profile
 * and password, rank achievers, ID card, rank certificate, the live plan and the calendar.
 * The numbers come from the wave-1 packages through their interfaces (rank_status,
 * activity_status, compensation_member_statement, compensation_payout_context, kyc_status,
 * payout_profile_verified, announcements_unread_count, pricing_referral_link, price_unit,
 * network_auto_place / network_enroll_distributor, the PAYMENTS pipeline); this file reads
 * and arranges them and adds nothing to the plan.
 *
 * Privacy rule: a partner only ever sees their own organisation. Every member ID that comes
 * from a request is checked against the closure tables (backoffice_in_org) before anything
 * about that member is read.
 *
 * Loaded on every request from lib.php (MODULE REQUIRES), so nothing runs at include time.
 * The order and payment code (orders.php, payments.php, compensation_v2.php) is loaded only by
 * the functions that need it.
 */

const BACKOFFICE_PAY_LINK_DAYS = 30;

/* ---------------------------------------------------------------- query helpers */

function bo_rows(mysqli $db, string $sql, string $types = '', array $values = []): array
{
    $stmt = $db->prepare($sql);
    if (!$stmt) throw new RuntimeException('backoffice_query_prepare_failed');
    if ($types !== '') $stmt->bind_param($types, ...$values);
    if (!$stmt->execute()) throw new RuntimeException('backoffice_query_failed');
    $result = $stmt->get_result();
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

function bo_row(mysqli $db, string $sql, string $types = '', array $values = []): ?array
{
    return bo_rows($db, $sql, $types, $values)[0] ?? null;
}

function bo_value(mysqli $db, string $sql, string $types = '', array $values = []): mixed
{
    $row = bo_row($db, $sql, $types, $values);
    return $row ? array_values($row)[0] : null;
}

function bo_exec(mysqli $db, string $sql, string $types = '', array $values = []): int
{
    $stmt = $db->prepare($sql);
    if (!$stmt) throw new RuntimeException('backoffice_write_prepare_failed');
    if ($types !== '') $stmt->bind_param($types, ...$values);
    if (!$stmt->execute()) throw new RuntimeException('backoffice_write_failed');
    return (int)$stmt->affected_rows;
}

/* ---------------------------------------------------------------- display helpers */

function backoffice_date(?string $value, string $format = 'j M Y'): string
{
    $value = trim((string)$value);
    if ($value === '' || str_starts_with($value, '0000')) return '';
    $ts = strtotime($value);
    return $ts === false ? '' : date($format, $ts);
}

function backoffice_points(float $points): string
{
    return number_format($points, 2);
}

function backoffice_rank_name(int $rank, ?array $ladder = null): string
{
    static $cache = null;
    if ($ladder === null) {
        if ($cache === null) {
            $cache = [];
            try { if (function_exists('rank_ladder')) foreach (rank_ladder() as $row) $cache[(int)$row['rank']] = (string)$row['name']; } catch (Throwable $error) { $cache = []; }
        }
        $ladder = $cache;
    } else {
        $names = [];
        foreach ($ladder as $row) $names[(int)$row['rank']] = (string)$row['name'];
        $ladder = $names;
    }
    return $ladder[$rank] ?? ('Rank '.$rank);
}

/* An order or account status in plain words. */
function backoffice_status_label(string $status): string
{
    $labels = ['reserved' => 'Waiting for payment', 'paid' => 'Paid', 'processing' => 'Being packed', 'shipped' => 'Shipped', 'out_for_delivery' => 'Out for delivery', 'delivered' => 'Delivered',
        'cancelled' => 'Canceled', 'canceled' => 'Canceled', 'refunded' => 'Refunded', 'captured' => 'Paid', 'unpaid' => 'Not paid',
        'partially_refunded' => 'Part refunded', 'posted' => 'Posted', 'closed' => 'Closed', 'approved' => 'Approved', 'held' => 'Held',
        'available' => 'Available', 'reversed' => 'Reversed', 'active' => 'Active', 'inactive' => 'Inactive', 'terminated' => 'Ended',
        'awaiting_payment' => 'Waiting for payment', 'no_order' => 'No pack order reserved'];
    return $labels[strtolower($status)] ?? us_label(ucfirst(str_replace('_', ' ', $status)));
}

function backoffice_pill_class(string $status): string
{
    $status = strtolower($status);
    if (in_array($status, ['paid', 'captured', 'delivered', 'shipped', 'out_for_delivery', 'posted', 'closed', 'active', 'approved', 'available', 'verified'], true)) return 'ok';
    if (in_array($status, ['cancelled', 'canceled', 'refunded', 'reversed', 'rejected', 'terminated', 'inactive', 'no_order'], true)) return 'bad';
    return 'warn';
}

function backoffice_pager(array $query, int $page, int $pages, string $path, string $param = 'page'): string
{
    if ($pages <= 1) return '';
    $link = static function (int $target) use ($query, $path, $param): string {
        $query[$param] = $target;
        return esc($path.'?'.http_build_query($query));
    };
    $html = '<nav class="bo-pager" aria-label="Pages">';
    if ($page > 1) $html .= '<a class="btn btn-out bo-sm" href="'.$link($page - 1).'">Previous</a>';
    $html .= '<span>Page '.$page.' of '.$pages.'</span>';
    if ($page < $pages) $html .= '<a class="btn btn-out bo-sm" href="'.$link($page + 1).'">Next</a>';
    return $html.'</nav>';
}

/* ---------------------------------------------------------------- organisation access */

/*
 * Is $id the partner themself or inside their organisation? $tree: 'binary' (placement
 * tree), 'sponsor' (enrollment tree) or 'any' (either). Every member ID taken from a request
 * goes through this before anything about that member is shown.
 */
function backoffice_in_org(mysqli $db, string $me, string $id, string $tree = 'any'): bool
{
    $me = trim($me);
    $id = trim($id);
    if ($me === '' || $id === '') return false;
    if (hash_equals($me, $id)) return true;
    $tables = $tree === 'binary' ? ['m_binary_closure'] : ($tree === 'sponsor' ? ['m_sponsor_closure'] : ['m_binary_closure', 'm_sponsor_closure']);
    foreach ($tables as $table) {
        if (bo_value($db, "SELECT 1 FROM {$table} WHERE ancestor_id=? AND member_id=? LIMIT 1", 'ss', [$me, $id]) !== null) return true;
    }
    return false;
}

/* The members of $ids that are the partner or inside their organisation (either tree). */
function backoffice_org_subset(mysqli $db, string $me, array $ids): array
{
    $ids = array_values(array_unique(array_filter(array_map('strval', $ids), static fn($id) => $id !== '')));
    if (!$ids || $me === '') return [];
    $out = in_array($me, $ids, true) ? [$me => true] : [];
    foreach (array_chunk($ids, 400) as $chunk) {
        $marks = implode(',', array_fill(0, count($chunk), '?'));
        $types = 's'.str_repeat('s', count($chunk));
        foreach (['m_binary_closure', 'm_sponsor_closure'] as $table) {
            foreach (bo_rows($db, "SELECT DISTINCT member_id FROM {$table} WHERE ancestor_id=? AND member_id IN ({$marks})", $types, array_merge([$me], $chunk)) as $row) {
                $out[(string)$row['member_id']] = true;
            }
        }
    }
    return array_keys($out);
}

/* ---------------------------------------------------------------- money */

/* The partner's own country: their profile country, else the site default. */
function backoffice_partner_country(mysqli $db, string $memberId): array
{
    $code = '';
    try { $code = (string)(bo_value($db, 'SELECT country_code FROM m_member_profiles WHERE member_id=? LIMIT 1', 's', [$memberId]) ?? ''); } catch (Throwable $error) { $code = ''; }
    $country = $code !== '' && function_exists('country_get') ? country_get($code) : null;
    if ($country) return $country;
    return function_exists('country_default') ? country_default() : ['country_code' => 'US', 'name' => 'United States', 'currency' => 'USD', 'commission_rate' => 1, 'sales_rate' => 1, 'payout_minimum_local' => 0];
}

/*
 * How points show in local money for this partner. With a verified payout account the rate
 * is compensation_payout_context()'s (the account's country, the rate a payout request will
 * freeze). Before that, the partner's profile country at its commission rate. Points are
 * always shown alongside, because the money figure moves if the owner changes the rate.
 */
function backoffice_money_context(mysqli $db, string $memberId): array
{
    $context = null;
    if (!function_exists('compensation_payout_context') && is_file(__DIR__.'/compensation_operations.php')) require_once __DIR__.'/compensation_operations.php';
    if (function_exists('compensation_payout_context')) {
        try { $context = compensation_payout_context($db, $memberId); } catch (Throwable $error) { $context = null; }
    }
    if ($context && !empty($context['profile'])) {
        return ['country' => $context['country'], 'rate' => (float)$context['rate'], 'currency' => (string)$context['currency'],
            'min_points' => (float)$context['min_points'], 'source' => 'payout_account'];
    }
    $country = backoffice_partner_country($db, $memberId);
    $rate = max(0.0001, (float)($country['commission_rate'] ?? 1));
    $minLocal = (float)($country['payout_minimum_local'] ?? 0);
    $minPoints = $minLocal > 0 ? round($minLocal / $rate, 2) : (float)($context['min_points'] ?? 0);
    return ['country' => $country, 'rate' => $rate, 'currency' => strtoupper((string)($country['currency'] ?? 'USD')), 'min_points' => $minPoints, 'source' => 'profile_country'];
}

function backoffice_local(float $points, array $context): string
{
    $amount = round($points * (float)$context['rate'], 2);
    return function_exists('money_in') ? money_in($amount, (string)$context['currency']) : number_format($amount, 2).' '.(string)$context['currency'];
}

function backoffice_balance(mysqli $db, string $memberId): array
{
    $zero = ['held' => 0.0, 'available' => 0.0, 'reserved' => 0.0, 'lifetime_earned' => 0.0, 'lifetime_reversed' => 0.0, 'lifetime_paid' => 0.0];
    $row = bo_row($db, 'SELECT held,available,reserved,lifetime_earned,lifetime_reversed,lifetime_paid FROM m_compensation_balances WHERE participant_id=? LIMIT 1', 's', [$memberId]);
    if (!$row) return $zero;
    foreach ($row as $key => $value) $row[$key] = (float)$value;
    return $row;
}

/* ---------------------------------------------------------------- home */

/* Everything the home page shows. Each part degrades to null when its package or data is unavailable. */
function backoffice_home(mysqli $db, array $person): array
{
    $me = (string)$person['legacy_distributor_id'];
    $personRef = (string)$person['person_ref'];
    $out = ['rank' => null, 'activity' => null, 'kyc' => null, 'payout_profile' => null, 'payout_pending' => false, 'unread' => 0,
        'stockist' => null, 'stockist_application' => null, 'stockist_open' => false, 'referral' => '', 'pack' => null, 'errors' => []];
    if (function_exists('rank_status')) {
        try { $out['rank'] = rank_status($db, $me); } catch (Throwable $error) { $out['errors'][] = 'rank'; }
    }
    if (function_exists('activity_status')) {
        try { $out['activity'] = activity_status($db, $me); } catch (Throwable $error) { $out['errors'][] = 'activity'; }
    }
    $out['money'] = backoffice_money_context($db, $me);
    $out['balance'] = backoffice_balance($db, $me);
    if (function_exists('kyc_status')) {
        try { $out['kyc'] = kyc_status($db, $personRef); } catch (Throwable $error) { $out['kyc'] = null; }
    }
    if (function_exists('payout_profile_verified')) {
        try {
            $out['payout_profile'] = payout_profile_verified($db, $personRef);
            if (!$out['payout_profile'] && function_exists('payout_profile_history')) {
                $latest = payout_profile_history($db, $personRef, 1)[0] ?? null;
                $out['payout_pending'] = $latest && in_array((string)$latest['status'], ['pending', 'checked'], true);
            }
        } catch (Throwable $error) { $out['payout_profile'] = null; }
    }
    if (function_exists('announcements_unread_count')) {
        try { $out['unread'] = announcements_unread_count($db, $person); } catch (Throwable $error) { $out['unread'] = 0; }
    }
    if (function_exists('stockist_panel_stockist')) {
        try {
            $out['stockist'] = stockist_panel_stockist($db, $person);
            if (!$out['stockist'] && function_exists('stockist_for_member')) {
                $record = stockist_for_member($db, $me);
                if ($record && in_array((string)$record['status'], ['pending', 'suspended'], true)) $out['stockist_application'] = $record;
            }
            $out['stockist_open'] = function_exists('stockist_enabled') ? stockist_enabled() : true;
        } catch (Throwable $error) { $out['stockist'] = null; }
    }
    if (function_exists('pricing_referral_link')) $out['referral'] = pricing_referral_link($me);
    $out['team'] = backoffice_leg_summary($db, $me);
    $pack = backoffice_enrollment_for_member($db, $me);
    if ($pack) {
        try { $pack = backoffice_pack_reconcile($db, $pack); } catch (Throwable $error) { /* show what is stored */ }
        /* a partner who has since bought a pack in the shop has their first pack: nothing is waiting for them here */
        if ((string)$pack['status'] !== 'paid' && !pack_bought_before((string)($person['canonical_email'] ?? ''), $me)) $out['pack'] = $pack;
    }
    $out['legacy'] = bo_row($db, "SELECT amount,legacy_status FROM m_legacy_balances WHERE participant_id=? AND balance_type='payout' ORDER BY id DESC LIMIT 1", 's', [$me]);
    return $out;
}

/* ---------------------------------------------------------------- navigation and styles */

/* The one Business Center navigation, on every Business Center page. */
function backoffice_nav(string $active, ?array $person = null): string
{
    $unread = 0;
    $stockistLink = null;
    $db = function_exists('db') ? db() : null;
    if ($person && $db) {
        if (function_exists('announcements_unread_count')) {
            try { $unread = announcements_unread_count($db, $person); } catch (Throwable $error) { $unread = 0; }
        }
        if (function_exists('stockist_panel_stockist')) {
            try {
                if (stockist_panel_stockist($db, $person)) $stockistLink = ['/m/stockist/', 'Stockist panel'];
                elseif (!function_exists('stockist_enabled') || stockist_enabled()) $stockistLink = ['/m/stockist/apply.php', 'Become a stockist'];
            } catch (Throwable $error) { $stockistLink = null; }
        }
    }
    $groups = [
        'Business' => ['home' => ['/m/distributor.php', 'Home'], 'statements' => ['/m/business-statements.php', 'Statements'],
            'payout' => ['/m/business-payout.php', 'Payouts'], 'orders' => ['/m/business-orders.php', 'My orders'], 'shop' => ['/m/shop.php', 'Order products'],
            'smartship' => ['/m/subscription.php', 'Smartship']],
        'Team' => ['tree' => ['/m/business-tree.php', 'Team tree'], 'team' => ['/m/business-team.php', 'Team list'], 'customers' => ['/m/business-customers.php', 'My customers'],
            'enroll' => ['/m/business-enroll.php', 'Enroll a Brand Partner'], 'ranks' => ['/m/business-ranks.php', 'Rank achievers']],
        'Tools' => ['plan' => ['/m/business-plan.php', 'Compensation plan'], 'calendar' => ['/m/business-calendar.php', 'Calendar'],
            'card' => ['/m/business-card.php', 'ID card'], 'certificate' => ['/m/business-certificate.php', 'Rank certificate']],
        'Account' => ['account' => ['/m/business-account.php', 'Profile & password'], 'profile' => ['/m/business-profile.php', 'Payout account'],
            'kyc' => ['/m/business-kyc.php', 'Verification (KYC)'], 'support' => ['/m/business-support.php', 'Support'],
            'announcements' => ['/m/business-announcements.php', 'Announcements'.($unread > 0 ? ' ('.$unread.' new)' : '')], 'logout' => ['/m/logout.php?t='.(function_exists('csrf_token') ? csrf_token() : ''), 'Sign out']],
    ];
    if ($stockistLink) $groups['Tools']['stockist'] = $stockistLink;
    /* no enrolling outside a Brand Partner program country */
    $navHome = function_exists('country_for_member') ? country_for_member((string)($person['legacy_distributor_id'] ?? '')) : '';
    if ($navHome !== '' && function_exists('country_mlm') && !country_mlm($navHome)) unset($groups['Team']['enroll']);
    /* where the program runs, Smartship is what keeps a partner active (plan_smartship.php); the link shows where a new one
       can be started, or to a partner who has one to manage */
    $navShip = $navHome !== '' && country_mlm($navHome) && function_exists('smartship_offered')
        && (smartship_offered(country_get($navHome)) || ($db && $person && smartship_actor_has($db, ['owner_kind' => 'partner', 'person_ref' => (string)($person['person_ref'] ?? '')])));
    if (!$navShip) unset($groups['Business']['smartship']);
    $current = 'Menu';
    $links = '';
    foreach ($groups as $title => $items) {
        $links .= '<div class="bo-nav-group"><h3>'.esc($title).'</h3>';
        foreach ($items as $key => [$href, $label]) {
            $on = $key === $active;
            if ($on) $current = $label;
            $links .= '<a href="'.esc($href).'"'.($on ? ' class="on" aria-current="page"' : '').'>'.esc($label).'</a>';
        }
        $links .= '</div>';
    }
    return '<nav class="bo-nav bo-nav-d" aria-label="Business Center">'.$links.'</nav>'
        .'<details class="bo-nav bo-nav-m"><summary><span>'.esc($current).'</span><span class="bo-muted">Business Center menu'.($unread > 0 ? ' &middot; '.$unread.' new' : '').'</span></summary>'
        .'<nav aria-label="Business Center">'.$links.'</nav></details>';
}

/* Page heading: eyebrow, title, one line of context and optional actions (HTML, already escaped). */
function backoffice_top(string $title, string $intro = '', string $actionsHtml = ''): string
{
    return '<div class="bo-top"><div><div class="eyebrow">Upward Business Center</div><h1>'.esc($title).'</h1>'
        .($intro !== '' ? '<p>'.esc($intro).'</p>' : '').'</div>'.($actionsHtml !== '' ? '<div class="bo-btns">'.$actionsHtml.'</div>' : '').'</div>';
}

/* Mobile-first styles for every Business Center page (theme.css supplies the colours and fonts). */
function backoffice_styles(): string
{
    return '<style>'
        .'.bo{padding:18px 0 64px}.bo *{box-sizing:border-box}.bo .wrap{max-width:1320px}'
        .'.bo-top{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-end;gap:12px;margin:0 0 14px}'
        .'.bo-top h1{font-family:var(--font);font-size:clamp(1.55rem,6vw,2.5rem);line-height:1.12;margin:.15rem 0}.bo-top p{color:var(--muted);margin:0;max-width:660px}'
        .'.bo-nav{border:1px solid var(--line);border-radius:14px;background:var(--paper);margin:0 0 16px}'
        .'.bo-nav-d{display:none}.bo-nav-m summary{list-style:none;cursor:pointer;display:flex;justify-content:space-between;align-items:center;gap:10px;padding:.8rem 1rem;font-weight:600}'
        .'.bo-nav-m summary::-webkit-details-marker{display:none}.bo-nav-m nav{display:grid;grid-template-columns:1fr 1fr;gap:0 12px;padding:0 1rem .8rem}'
        .'.bo-nav-group h3{font-family:var(--font);font-size:.9rem;font-weight:800;color:var(--ink);margin:.8rem 0 .15rem}'
        .'.bo-nav a{display:block;padding:.4rem 0;color:var(--ink);text-decoration:none;font-size:.95rem;overflow-wrap:anywhere}.bo-nav a:hover{color:var(--forest-d);text-decoration:underline}.bo-nav a.on{color:var(--forest-d);font-weight:800}'
        .'@media(min-width:900px){.bo-nav-m{display:none}.bo-nav-d{display:grid;grid-template-columns:repeat(4,1fr);gap:0 18px;padding:.2rem 1.1rem .8rem}}'
        /* Wide screens: the menu becomes a left column (like a store's account pages) so each page's content starts at the top. */
        .'@media(min-width:1000px){.bo>.wrap>.bo-nav-d{float:left;display:block;width:220px;padding:.3rem 1.1rem 1rem;margin:0 30px 20px 0}.bo>.wrap>*:not(.bo-nav-d):not(.bo-top):not(style):not(script){margin-left:250px}.bo>.wrap::after{content:"";display:block;clear:both}.bo>.wrap>.bo-nav-d .bo-nav-group h3{margin-top:.9rem}}'
        .'.bo-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,260px),1fr));gap:14px;margin:0 0 14px}'
        .'.bo-card{background:var(--paper);border:1px solid var(--line);border-radius:16px;padding:16px;min-width:0;margin:0 0 14px}.bo-grid>.bo-card{margin:0}'
        .'.bo-card h2{font-family:var(--font);font-size:1.15rem;margin:0 0 10px}.bo-card h3{font-size:.95rem;margin:.8rem 0 .3rem}'
        .'.bo-big{font-family:var(--font);font-size:1.65rem;line-height:1.15;margin:.1rem 0;overflow-wrap:anywhere}'
        .'.bo-ship{border-color:var(--gold)}.bo-ship-in{display:grid;gap:12px 28px;align-items:center}.bo-big.bo-ship-n{font-size:clamp(2.6rem,11vw,4rem);line-height:1}@media(min-width:760px){.bo-ship-in{grid-template-columns:minmax(0,1.1fr) minmax(0,1.2fr) auto}}'
        .'.bo-muted{color:var(--muted);font-size:.86rem}.bo-small{font-size:.8rem}'
        .'.bo-kv{display:flex;justify-content:space-between;gap:10px;padding:.42rem 0;border-bottom:1px solid var(--line);font-size:.9rem}.bo-kv:last-child{border-bottom:0}'
        .'.bo-kv>span:first-child{color:var(--muted)}.bo-kv>b,.bo-kv>span:last-child{text-align:right;overflow-wrap:anywhere}'
        .'.bo-bar{height:8px;background:var(--bone);border-radius:99px;overflow:hidden;margin:.25rem 0 .7rem}.bo-bar i{display:block;height:100%;background:var(--forest);border-radius:99px}'
        .'.bo-pill{display:inline-block;padding:.12rem .6rem;border-radius:99px;background:var(--bone);font-size:.8rem;font-weight:700;white-space:nowrap}'
        .'.bo-pill.ok{background:#e3f1e8;color:#1d6b3f}.bo-pill.warn{background:#fdf0dc;color:#8a5a12}.bo-pill.bad{background:#fdece8;color:#9a3a22}'
        .'.bo-alert{display:flex;flex-wrap:wrap;gap:8px 14px;justify-content:space-between;align-items:center;padding:.75rem 1rem;border-radius:12px;border:1px solid var(--line);border-left:5px solid var(--gold);background:#fff;margin:0 0 10px;font-size:.95rem}'
        .'.bo-ok{padding:.75rem 1rem;border-radius:12px;border:1px solid #b7dac5;background:#e8f4ed;color:#1d5b3a;margin:0 0 12px;font-size:.92rem}'
        .'.bo-err{padding:.75rem 1rem;border-radius:12px;border:1px solid #f3c6ba;background:#fdece8;color:#9a3a22;margin:0 0 12px;font-size:.92rem}'
        .'.bo-empty{color:var(--muted);font-size:.9rem;padding:.6rem 0}'
        .'.bo-btns{display:flex;flex-wrap:wrap;gap:8px}.bo .btn{padding:.7rem 1.15rem;font-size:.88rem}.bo .btn.bo-sm{padding:.42rem .85rem;font-size:.8rem}'
        .'.bo .btn[disabled]{opacity:.6;cursor:wait;transform:none}'
        .'.bo-table{width:100%;border-collapse:collapse;font-size:.88rem}.bo-table th{text-align:left;color:var(--muted);font-size:.82rem;font-weight:700;padding:.45rem;border-bottom:1px solid var(--line)}'
        .'.bo-table td{padding:.55rem .45rem;border-bottom:1px solid var(--line);vertical-align:top;overflow-wrap:anywhere}.bo-r{text-align:right}'
        .'@media(max-width:700px){.bo-table thead{display:none}.bo-table,.bo-table tbody,.bo-table tr,.bo-table td{display:block;width:100%}'
        .'.bo-table tr{border:1px solid var(--line);border-radius:12px;padding:.35rem .75rem;margin:0 0 8px;background:#fff}'
        .'.bo-table td{border:0;padding:.28rem 0;display:flex;justify-content:space-between;gap:12px;text-align:right}'
        .'.bo-table td::before{content:attr(data-label);color:var(--muted);font-size:.74rem;text-align:left;flex:0 0 auto;max-width:45%}.bo-table td.bo-full{display:block;text-align:left}.bo-table td.bo-full::before{content:none}}'
        .'.bo-form .field select,.bo-form .field textarea,.bo-form .field input{width:100%;border:1px solid var(--line);border-radius:11px;padding:.8rem .9rem;font:inherit;background:#fff;color:var(--ink)}'
        .'.bo-form .field small{display:block;color:var(--muted);font-size:.78rem;margin-top:.25rem}.bo-form .field-row{display:grid;grid-template-columns:1fr 1fr;gap:.7rem}'
        .'@media(max-width:620px){.bo-form .field-row{grid-template-columns:1fr}}'
        .'.bo-choice{display:flex;gap:10px;align-items:flex-start;padding:.75rem;border:1px solid var(--line);border-radius:12px;margin:0 0 8px;background:#fff;cursor:pointer}'
        .'.bo-choice input{width:auto!important;margin-top:.25rem}.bo-choice b{display:block}.bo-choice>span{flex:1;min-width:0}.bo-choice select{display:block;width:100%;max-width:100%;border:1px solid var(--line);border-radius:10px;padding:.55rem .6rem;font:inherit;background:#fff}'
        .'.bo-filters{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,150px),1fr));gap:8px;align-items:end;margin:0 0 12px}'
        .'.bo-filters label{display:block;font-size:.74rem;color:var(--muted)}.bo-filters input,.bo-filters select{width:100%;border:1px solid var(--line);border-radius:10px;padding:.55rem .6rem;font:inherit;background:#fff}'
        .'.bo-copy{display:flex;gap:8px;align-items:stretch;margin:.3rem 0 .8rem}.bo-copy input{flex:1;min-width:0;border:1px solid var(--line);border-radius:10px;padding:.55rem .7rem;font:inherit;font-size:.85rem;background:#fff}'
        .'.bo-pager{display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:center;margin:12px 0}'
        .'.bo-chips{display:flex;flex-wrap:wrap;gap:6px;margin:.35rem 0}.bo-chips span{background:var(--bone);border-radius:99px;padding:.15rem .55rem;font-size:.75rem}'
        .'.bo-tree{display:grid;gap:10px}.bo-level{display:grid;gap:6px}'
        .'.bo-node{display:block;border:1px solid var(--line);border-radius:12px;background:#fff;padding:.45rem .35rem;text-align:center;min-width:0;font-size:.76rem;color:var(--ink);text-decoration:none}'
        .'.bo-node b,.bo-node span{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.bo-node span{color:var(--muted)}'
        .'.bo-node.root{border:2px solid var(--forest)}.bo-node.empty{border-style:dashed;background:transparent;color:var(--muted)}'
        .'.bo-cal{width:100%;border-collapse:collapse;table-layout:fixed;margin:0 0 12px}.bo-cal caption{text-align:left;font-weight:700;padding:.3rem 0}'
        .'.bo-cal th{font-size:.68rem;color:var(--muted);padding:.3rem 0}.bo-cal td{text-align:center;padding:.4rem 0;font-size:.82rem;border:1px solid var(--line);background:#fff}'
        .'.bo-cal td.in{background:var(--t-gold)}.bo-cal td.mark{font-weight:700;color:var(--gold-d)}.bo-cal td.today{outline:2px solid var(--ink);outline-offset:-2px}.bo-cal td.ship{background:var(--bone2)}.bo-cal td.out{background:transparent;border-color:transparent}'
        .'.bo-legend{display:flex;flex-wrap:wrap;gap:10px;font-size:.8rem;color:var(--muted)}.bo-legend i{display:inline-block;width:12px;height:12px;border-radius:3px;margin-right:4px;vertical-align:-1px;border:1px solid var(--line)}'
        .'@media print{header,footer,.promo,.subbar,.bo-nav,.bo-noprint{display:none!important}.bo{padding:0}}'
        .'</style>'
        .'<script>document.addEventListener("submit",function(e){var f=e.target;if(!f||!f.hasAttribute("data-busy"))return;var b=f.querySelector("button[type=submit],button:not([type])");if(b){b.disabled=true;b.textContent=f.getAttribute("data-busy");}});'
        .'document.addEventListener("click",function(e){var b=e.target.closest?e.target.closest("[data-copy]"):null;if(!b)return;var i=document.getElementById(b.getAttribute("data-copy"));if(!i)return;i.select();'
        .'var done=function(){var t=b.textContent;b.textContent="Copied";setTimeout(function(){b.textContent=t;},1600);};'
        .'if(navigator.clipboard&&window.isSecureContext){navigator.clipboard.writeText(i.value).then(done,function(){document.execCommand("copy");done();});}else{document.execCommand("copy");done();}});</script>';
}

/* ---------------------------------------------------------------- statements */

function backoffice_statement(mysqli $db, string $me, int $weeks = 26): array
{
    if (!function_exists('compensation_member_statement') && is_file(__DIR__.'/compensation_v2.php')) require_once __DIR__.'/compensation_v2.php';
    if (!function_exists('compensation_member_statement')) return [];
    return compensation_member_statement($db, $me, $weeks);
}

/* The award lines behind one week of the partner's statement (only weeks that were approved). */
function backoffice_statement_lines(mysqli $db, string $me, string $periodRef): ?array
{
    $period = bo_row($db, "SELECT period_ref,starts_at,ends_at,status FROM m_compensation_periods WHERE period_ref=? AND status IN ('approved','posted','closed') LIMIT 1", 's', [$periodRef]);
    if (!$period) return null;
    $lines = bo_rows($db, 'SELECT award_ref,bonus_type,bonus_level,source_participant_id,base_amount,rate,gross_amount,reversed_amount,status,available_at
        FROM m_compensation_awards WHERE participant_id=? AND period_ref=? ORDER BY bonus_type,bonus_level,id', 'ss', [$me, $periodRef]);
    return ['period' => $period, 'lines' => $lines];
}

function backoffice_stream_label(string $type): string
{
    if (defined('COMP_STREAMS') && isset(COMP_STREAMS[$type])) return COMP_STREAMS[$type];
    return ucwords(str_replace('_', ' ', $type));
}

/* Old table whose rows the partner never sees in "Your history from the original software". credit_debit_leps is where
   the original software wrote a bonus it did NOT pay: a Fast Start or mentorship whose earner had never bought a pack
   (dashboard/lifejacket_buy_code.php:75, 85, 113-116; the same in lifejacket_buy_online.php, shopping-payment.php and
   royalty_club.php), and the $0.00 unilevel and match lines of a rank that was not met (binary-commission-cron-file.php:50,
   99). Nothing in the original software ever read that table back or paid it, and its own member pages never showed it,
   so listing those rows as credits told partners they had been paid money they never received. The rows stay in
   m_legacy_financial_entries untouched. The admin "view as" page (m/admin/view-as.php) uses this same function, so it
   shows the partner exactly what the partner sees; the lapsed rows remain in the table for the office. */
const BACKOFFICE_LEGACY_HIDDEN_SOURCE = 'credit_debit_leps';

/* The preserved record from the original software: wallet value and entries, newest first. */
function backoffice_legacy_record(mysqli $db, string $me, int $page = 1, int $perPage = 25): array
{
    $hidden = BACKOFFICE_LEGACY_HIDDEN_SOURCE;
    $balance = bo_row($db, "SELECT amount,legacy_status FROM m_legacy_balances WHERE participant_id=? AND balance_type='payout' ORDER BY id DESC LIMIT 1", 's', [$me]);
    $total = (int)(bo_value($db, 'SELECT COUNT(*) FROM m_legacy_financial_entries WHERE participant_id=? AND source_table<>?', 'ss', [$me, $hidden]) ?? 0);
    $pages = max(1, (int)ceil($total / max(1, $perPage)));
    $page = max(1, min($page, $pages));
    $offset = ($page - 1) * $perPage;
    $entries = bo_rows($db, "SELECT source_table,entry_type,transaction_no,credit_amount,debit_amount,legacy_status,occurred_at FROM m_legacy_financial_entries
        WHERE participant_id=? AND source_table<>? ORDER BY occurred_at DESC,id DESC LIMIT {$perPage} OFFSET {$offset}", 'ss', [$me, $hidden]);
    return ['balance' => $balance, 'entries' => $entries, 'total' => $total, 'page' => $page, 'pages' => $pages, 'held' => backoffice_legacy_held($db, $me)];
}

/* The original software's weekly payout batches (closing_credit_debit): one row per partner per weekly close, holding
   the total of that week's bonuses, which are already listed one by one. Shown as "Weekly payout total" in a column of
   its own, never as a credit, so the same money never reads as earned twice (owner decision 2026-12-16). */
function backoffice_legacy_is_weekly_total(array $entry): bool
{
    return (string)($entry['source_table'] ?? '') === 'closing_credit_debit';
}

/* Bonus types the original software paid through its weekly close. Each was written to credit_debit with status 1 and
   paid when the close summed the status-1 rows into that week's payout and set them to 0
   (cmsadmin/open-weekly-excel-reports.php:190-192; the payout list in cmsadmin/open-weekly-closing.php sums the same
   status-1 rows; Binary Income is written at binary-commission-cron-file.php:665). None of these was ever credited to a
   wallet when earned, so a row still at status 1 was earned and never paid out. Retail Bonus belongs here too: the shop
   and checkout paths that write it (shopping-payment2.php:209 and :703, shopping-payment3.php:442, stripe-success2.php:338)
   also try to credit final_e_wallet, but that UPDATE is missing the closing quote after the member ID, so it always failed
   and only the status-1 row was written. (customer/create-smartship-payment.php:135 and stripe-success1.php:360 did credit
   the wallet; the imported data has no status-1 Retail Bonus row from either.) Unilevel and leadership match are left out
   on purpose: every path that writes them added them to the payout wallet when earned (binary-commission-cron-file.php:44,
   94; shopping-payment.php:41, 89; royalty_club.php:43, 93), so they are already inside the wallet figure and counting the
   row as well would show the same money twice. Fund Transfer rows use status 1 for something else and are not bonuses. */
const BACKOFFICE_LEGACY_CLOSE_ONLY_BONUSES = ['Fast Start Income', 'Fast Mentorship Bonus', 'Binary Income', 'Rank Achievement Bonus', 'Global Leadership Bonus', 'Retail Bonus'];

/* Money the original software still owed this partner: [label => amount]. First the latest figure of each wallet, only
   those above zero; then the close-only bonuses above that were earned but never closed into a payout. The statements
   page says earlier earnings "have been paid" only when this is empty; otherwise it shows these amounts as held for review
   (go-live audit 2026-11-12, #81). Amounts are in the original software's own units, so they are printed as it recorded
   them, without a currency sign. */
function backoffice_legacy_held(mysqli $db, string $me): array
{
    $labels = ['payout' => 'Payout wallet', 'registration' => 'Registration wallet', 'guest' => 'Guest wallet', 'shopping' => 'Shopping wallet'];
    $seen = []; $held = [];
    foreach (bo_rows($db, 'SELECT balance_type,amount FROM m_legacy_balances WHERE participant_id=? ORDER BY id DESC', 's', [$me]) as $row) {
        $type = (string)$row['balance_type'];
        if (isset($seen[$type])) continue;
        $seen[$type] = true;
        if ((float)$row['amount'] > 0.004) $held[$labels[$type] ?? ucfirst(str_replace('_', ' ', $type)).' wallet'] = (float)$row['amount'];
    }
    $types = BACKOFFICE_LEGACY_CLOSE_ONLY_BONUSES;
    $marks = implode(',', array_fill(0, count($types), '?'));
    $unclosed = (float)(bo_value($db, "SELECT COALESCE(SUM(credit_amount),0) FROM m_legacy_financial_entries
        WHERE participant_id=? AND source_table='credit_debit' AND legacy_status='1' AND entry_type IN ({$marks})",
        's'.str_repeat('s', count($types)), array_merge([$me], $types)) ?? 0);
    if ($unclosed > 0.004) $held['Bonuses not yet paid out'] = round($unclosed, 2);
    return $held;
}

/* One CSV cell, with spreadsheet formulas neutralised. */
function backoffice_csv_cell(mixed $value): string
{
    $text = is_float($value) ? number_format($value, 2, '.', '') : (string)$value;
    if ($text !== '' && in_array($text[0], ['=', '+', '-', '@', "\t", "\r"], true) && !is_numeric($text)) $text = "'".$text;
    return $text;
}

function backoffice_csv(array $header, array $rows): string
{
    $handle = fopen('php://temp', 'w+');
    fputcsv($handle, array_map('backoffice_csv_cell', $header), ',', '"', '');
    foreach ($rows as $row) fputcsv($handle, array_map('backoffice_csv_cell', array_values($row)), ',', '"', '');
    rewind($handle);
    $csv = (string)stream_get_contents($handle);
    fclose($handle);
    return $csv;
}

function backoffice_csv_send(string $filename, array $header, array $rows): never
{
    $filename = preg_replace('/[^A-Za-z0-9._-]/', '-', $filename) ?: 'export.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="'.$filename.'"');
    header('X-Content-Type-Options: nosniff');
    echo backoffice_csv($header, $rows);
    exit;
}

/* Statement weeks as CSV rows (points, with the local money at the shown rate). */
function backoffice_statement_csv_rows(array $weeks, array $money): array
{
    $streams = defined('COMP_STREAMS') ? array_keys(COMP_STREAMS) : [];
    $rows = [];
    foreach ($weeks as $week) {
        $row = ['week_start' => comp_week_day((string)$week['starts_at'], false, 'Y-m-d'), 'week_end' => comp_week_day((string)$week['ends_at'], true, 'Y-m-d'), 'status' => (string)$week['status']];
        foreach ($streams as $stream) if ($stream !== 'clawback') $row[$stream] = (float)($week['streams'][$stream] ?? 0);
        $row['gross_points'] = (float)$week['gross'];
        $row['clawback_points'] = (float)$week['clawback'];
        $row['net_points'] = (float)$week['net'];
        $row['net_local'] = round((float)$week['net'] * (float)$money['rate'], 2);
        $row['currency'] = (string)$money['currency'];
        $rows[] = $row;
    }
    return $rows;
}

/* ---------------------------------------------------------------- team */

/* Activity for many partners at once: one read of the window's sales, then the engine's pure calculation. */
function backoffice_activity_map(mysqli $db, array $ids): array
{
    $ids = array_values(array_unique(array_filter(array_map('strval', $ids), static fn($id) => $id !== '')));
    if (!$ids || !function_exists('activity_owned_sales') || !function_exists('activity_status_from_sales') || !function_exists('comp_rules_current')) return [];
    try {
        $rules = comp_rules_current($db);
        $now = time();
        $cycle = (int)$rules['cycle_days'];
        $people = activity_distributors($db);
        $sales = activity_owned_sales($db, date('Y-m-d H:i:s', $now - 2 * $cycle * 86400 - 86400), date('Y-m-d H:i:s', $now + 1), date('Y-m-d H:i:s', $now + 1));
        $byOwner = [];
        foreach ($sales as $sale) $byOwner[(string)$sale['owner']][] = $sale;
        $out = [];
        foreach ($ids as $id) {
            if (!isset($people[$id])) { $out[$id] = ['active' => false, 'pv' => 0.0, 'days_left' => 0, 'pv_required' => (float)$rules['activity_pv']]; continue; }
            $out[$id] = activity_status_from_sales($rules, $people[$id], $byOwner[$id] ?? [], $now);
            if ((string)$people[$id]['status'] !== 'active') $out[$id]['active'] = false;
        }
        return $out;
    } catch (Throwable $error) {
        return [];
    }
}

/* Team size and recent volume on each binary leg, personally enrolled count, and carry. */
function backoffice_leg_summary(mysqli $db, string $me): array
{
    $out = ['left_count' => 0, 'right_count' => 0, 'left_pv' => 0.0, 'right_pv' => 0.0, 'personal_pv' => 0.0, 'sponsored' => 0, 'team' => 0,
        'carry_left' => 0.0, 'carry_right' => 0.0, 'carry_week' => ''];
    if (function_exists('member_node_stats')) {
        try {
            $stats = member_node_stats($db, [$me], 28)[$me] ?? [];
            foreach (['left_count', 'right_count', 'sponsored', 'team'] as $key) $out[$key] = (int)($stats[$key] ?? 0);
            foreach (['left_pv', 'right_pv', 'personal_pv'] as $key) $out[$key] = (float)($stats[$key] ?? 0);
        } catch (Throwable $error) { /* counts stay zero */ }
    } else {
        $counts = bo_row($db, "SELECT COUNT(DISTINCT CASE WHEN leg='L' THEN member_id END) l,COUNT(DISTINCT CASE WHEN leg='R' THEN member_id END) r FROM m_binary_closure WHERE ancestor_id=?", 's', [$me]) ?? [];
        $out['left_count'] = (int)($counts['l'] ?? 0);
        $out['right_count'] = (int)($counts['r'] ?? 0);
        $out['sponsored'] = (int)(bo_value($db, 'SELECT COUNT(*) FROM m_sponsor_relationships WHERE sponsor_id=?', 's', [$me]) ?? 0);
    }
    $carry = bo_row($db, "SELECT carry.closing_left_bv,carry.closing_right_bv,period.ends_at FROM m_binary_carry carry
        JOIN m_compensation_periods period ON period.period_ref=carry.period_ref
        WHERE carry.participant_id=? AND period.status IN ('posted','closed') ORDER BY period.ends_at DESC LIMIT 1", 's', [$me]);
    if ($carry) {
        $out['carry_left'] = (float)$carry['closing_left_bv'];
        $out['carry_right'] = (float)$carry['closing_right_bv'];
        $out['carry_week'] = (string)$carry['ends_at'];
    }
    return $out;
}

/*
 * The partner's placement team, filtered and paged. Filters: leg (L|R), rank (paid-as rank
 * number), active (yes|no, from activity), joined_from / joined_to (Y-m-d), q (member ID or
 * name), direct (1 = personally enrolled only). Each row carries its activity.
 */
function backoffice_team(mysqli $db, string $me, array $filters, int $page = 1, int $perPage = 25, int $activityCap = 3000): array
{
    $where = [];
    $types = 's';
    $values = [$me];
    $leg = strtoupper(trim((string)($filters['leg'] ?? '')));
    if (in_array($leg, ['L', 'R'], true)) { $where[] = 't.leg=?'; $types .= 's'; $values[] = $leg; }
    $rank = trim((string)($filters['rank'] ?? ''));
    if ($rank !== '' && ctype_digit($rank)) { $where[] = 'p.current_rank=?'; $types .= 'i'; $values[] = (int)$rank; }
    foreach (['joined_from' => '>=', 'joined_to' => '<'] as $key => $operator) {
        $date = trim((string)($filters[$key] ?? ''));
        $parsed = $date === '' ? false : DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (!$parsed || $parsed->format('Y-m-d') !== $date) continue;
        if ($key === 'joined_to') $parsed = $parsed->modify('+1 day');
        $where[] = "COALESCE(rel.effective_at,p.created_at) {$operator} ?";
        $types .= 's';
        $values[] = $parsed->format('Y-m-d 00:00:00');
    }
    $q = trim((string)($filters['q'] ?? ''));
    if ($q !== '') {
        $like = '%'.addcslashes($q, '\\%_').'%';
        $where[] = '(t.member_id LIKE ? OR p.display_name LIKE ?)';
        $types .= 'ss';
        array_push($values, $like, $like);
    }
    if (!empty($filters['direct'])) { $where[] = 'rel.sponsor_id=?'; $types .= 's'; $values[] = $me; }
    $from = " FROM (SELECT member_id,MIN(depth) depth,MIN(leg) leg FROM m_binary_closure WHERE ancestor_id=? GROUP BY member_id) t
        JOIN m_people p ON p.legacy_distributor_id=t.member_id
        LEFT JOIN m_sponsor_relationships rel ON rel.member_id=t.member_id
        LEFT JOIN m_rank_status rs ON rs.participant_id=t.member_id
        LEFT JOIN m_member_profiles prof ON prof.member_id=t.member_id";
    $whereSql = $where ? ' WHERE '.implode(' AND ', $where) : '';
    $select = "SELECT t.member_id,t.depth,t.leg,COALESCE(p.display_name,'') display_name,p.current_rank,GREATEST(COALESCE(rs.title_rank,0),COALESCE(rs.legacy_title_rank,0)) title_rank,p.status,
        COALESCE(rel.effective_at,p.created_at) joined_at,COALESCE(rel.sponsor_id,'') sponsor_id,COALESCE(prof.country_code,'') country_code";
    $order = ' ORDER BY t.depth,joined_at,t.member_id';
    $perPage = max(10, min(100, $perPage));
    $page = max(1, $page);
    $active = (string)($filters['active'] ?? '');
    if ($active === 'yes' || $active === 'no') {
        $cap = max(1, $activityCap);
        $all = bo_rows($db, $select.$from.$whereSql.$order." LIMIT {$cap}", $types, $values);
        $map = backoffice_activity_map($db, array_column($all, 'member_id'));
        $matched = [];
        foreach ($all as $row) {
            $activity = $map[(string)$row['member_id']] ?? null;
            if ($activity === null) continue;
            if (($active === 'yes') === !empty($activity['active'])) { $row['activity'] = $activity; $matched[] = $row; }
        }
        $total = count($matched);
        $pages = max(1, (int)ceil($total / $perPage));
        $page = min($page, $pages);
        return ['rows' => array_slice($matched, ($page - 1) * $perPage, $perPage), 'total' => $total, 'page' => $page, 'pages' => $pages,
            'capped' => count($all) >= $cap, 'activity_available' => $map !== [] || !$all];
    }
    $total = (int)(bo_value($db, 'SELECT COUNT(*)'.$from.$whereSql, $types, $values) ?? 0);
    $pages = max(1, (int)ceil($total / $perPage));
    $page = min($page, $pages);
    $offset = ($page - 1) * $perPage;
    $rows = bo_rows($db, $select.$from.$whereSql.$order." LIMIT {$perPage} OFFSET {$offset}", $types, $values);
    $map = backoffice_activity_map($db, array_column($rows, 'member_id'));
    foreach ($rows as &$row) $row['activity'] = $map[(string)$row['member_id']] ?? null;
    unset($row);
    return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages, 'capped' => false, 'activity_available' => $map !== [] || !$rows];
}

/* Personally enrolled Brand Partners with their activity and the leg they sit in. */
function backoffice_enrolled(mysqli $db, string $me, int $limit = 200): array
{
    $limit = max(1, min(1000, $limit));
    $rows = bo_rows($db, "SELECT rel.member_id,COALESCE(p.display_name,'') display_name,COALESCE(p.current_rank,0) current_rank,COALESCE(p.status,'') status,
            COALESCE(rel.effective_at,p.created_at) joined_at,COALESCE(prof.country_code,'') country_code,
            (SELECT MIN(c.leg) FROM m_binary_closure c WHERE c.ancestor_id=rel.sponsor_id AND c.member_id=rel.member_id) leg
        FROM m_sponsor_relationships rel LEFT JOIN m_people p ON p.legacy_distributor_id=rel.member_id
        LEFT JOIN m_member_profiles prof ON prof.member_id=rel.member_id
        WHERE rel.sponsor_id=? AND rel.member_id<>rel.sponsor_id ORDER BY joined_at DESC,rel.member_id LIMIT {$limit}", 's', [$me]);
    $map = backoffice_activity_map($db, array_column($rows, 'member_id'));
    foreach ($rows as &$row) $row['activity'] = $map[(string)$row['member_id']] ?? null;
    unset($row);
    return $rows;
}

/* Members of the partner's organisation matching a member ID or name (either tree). */
function backoffice_org_search(mysqli $db, string $me, string $q, int $limit = 20): array
{
    $q = trim($q);
    if ($q === '' || $me === '') return [];
    $limit = max(1, min(100, $limit));
    $like = '%'.addcslashes($q, '\\%_').'%';
    return bo_rows($db, "SELECT org.member_id,COALESCE(p.display_name,'') display_name,COALESCE(p.current_rank,0) current_rank,COALESCE(p.status,'') status,
            (SELECT MIN(c.leg) FROM m_binary_closure c WHERE c.ancestor_id=? AND c.member_id=org.member_id) leg
        FROM (SELECT member_id FROM m_binary_closure WHERE ancestor_id=? UNION SELECT member_id FROM m_sponsor_closure WHERE ancestor_id=?) org
        JOIN m_people p ON p.legacy_distributor_id=org.member_id
        WHERE org.member_id=? OR org.member_id LIKE ? OR p.display_name LIKE ?
        ORDER BY (org.member_id=?) DESC,p.display_name,org.member_id LIMIT {$limit}", 'sssssss', [$me, $me, $me, $q, $like, $like, $q]);
}

/* A node of the binary tree for display: who, rank, status, children. */
function backoffice_tree_node(mysqli $db, string $memberId, int $levels): array
{
    $person = bo_row($db, "SELECT p.display_name,p.current_rank,p.status,GREATEST(COALESCE(rs.title_rank,0),COALESCE(rs.legacy_title_rank,0)) title_rank FROM m_people p
        LEFT JOIN m_rank_status rs ON rs.participant_id=p.legacy_distributor_id WHERE p.legacy_distributor_id=? LIMIT 1", 's', [$memberId]) ?? [];
    $node = ['member_id' => $memberId, 'display_name' => (string)($person['display_name'] ?? ''), 'current_rank' => (int)($person['current_rank'] ?? 0),
        'title_rank' => (int)($person['title_rank'] ?? 0), 'status' => (string)($person['status'] ?? ''), 'children' => ['L' => null, 'R' => null]];
    if ($levels > 1) {
        foreach (bo_rows($db, "SELECT member_id,leg FROM m_binary_positions WHERE parent_id=? AND position_status='active' ORDER BY id", 's', [$memberId]) as $child) {
            $leg = (string)$child['leg'];
            if (array_key_exists($leg, $node['children']) && $node['children'][$leg] === null) $node['children'][$leg] = backoffice_tree_node($db, (string)$child['member_id'], $levels - 1);
        }
    }
    return $node;
}

/*
 * The graphical binary tree under $root (the partner or someone in their placement team),
 * $levels deep (1-5), as rows of nodes per level with per-node team counts and 28-day volume,
 * and the path from the partner down to $root. Null when $root is outside the partner's team.
 */
function backoffice_binary_view(mysqli $db, string $me, string $root, int $levels = 3): ?array
{
    $root = trim($root) === '' ? $me : trim($root);
    if (!backoffice_in_org($db, $me, $root, 'binary')) return null;
    $levels = max(1, min(5, $levels));
    $tree = backoffice_tree_node($db, $root, $levels);
    $rows = [];
    $walk = static function (?array $node, int $depth, string $parent, string $leg) use (&$walk, &$rows, $levels): void {
        if ($depth >= $levels) return;
        $rows[$depth][] = $node ? $node + ['parent' => $parent, 'leg' => $leg] : ['member_id' => '', 'parent' => $parent, 'leg' => $leg, 'empty' => true];
        if ($node) {
            $walk($node['children']['L'], $depth + 1, (string)$node['member_id'], 'L');
            $walk($node['children']['R'], $depth + 1, (string)$node['member_id'], 'R');
        } else {
            $walk(null, $depth + 1, '', 'L');
            $walk(null, $depth + 1, '', 'R');
        }
    };
    $walk($tree, 0, '', '');
    $ids = [];
    foreach ($rows as $level) foreach ($level as $node) if (($node['member_id'] ?? '') !== '') $ids[] = (string)$node['member_id'];
    $stats = [];
    if (function_exists('member_node_stats')) {
        try { $stats = member_node_stats($db, $ids, 28); } catch (Throwable $error) { $stats = []; }
    }
    $path = [];
    if (!hash_equals($me, $root)) {
        $path = bo_rows($db, "SELECT c.ancestor_id member_id,MIN(c.depth) depth,COALESCE(MAX(p.display_name),'') display_name FROM m_binary_closure c
            LEFT JOIN m_people p ON p.legacy_distributor_id=c.ancestor_id
            WHERE c.member_id=? AND (c.ancestor_id=? OR c.ancestor_id IN (SELECT member_id FROM m_binary_closure WHERE ancestor_id=?))
            GROUP BY c.ancestor_id ORDER BY depth DESC", 'sss', [$root, $me, $me]);
    }
    return ['root' => $root, 'levels' => $levels, 'rows' => $rows, 'stats' => $stats, 'path' => $path, 'tree' => $tree];
}

/* Sponsor, sponsor's name and join date for the people shown in a tree (one query). */
function backoffice_tree_meta(mysqli $db, array $ids): array
{
    $ids = array_values(array_unique(array_filter(array_map('strval', $ids), static fn($id) => $id !== '')));
    if (!$ids) return [];
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $out = [];
    foreach (bo_rows($db, "SELECT r.member_id,r.sponsor_id,COALESCE(sp.display_name,'') sponsor_name,COALESCE(r.effective_at,p.created_at) joined_at
        FROM m_sponsor_relationships r LEFT JOIN m_people p ON p.legacy_distributor_id=r.member_id LEFT JOIN m_people sp ON sp.legacy_distributor_id=r.sponsor_id
        WHERE r.relationship_status='active' AND r.member_id IN ({$marks})", str_repeat('s', count($ids)), $ids) as $row) $out[(string)$row['member_id']] = $row;
    return $out;
}

/* The enrollment (sponsor) tree one level at a time: $root, the people $root personally enrolled, and the path from the partner. */
function backoffice_sponsor_view(mysqli $db, string $me, string $root): ?array
{
    $root = trim($root) === '' ? $me : trim($root);
    if (!backoffice_in_org($db, $me, $root, 'sponsor')) return null;
    $node = bo_row($db, "SELECT legacy_distributor_id member_id,display_name,current_rank,status FROM m_people WHERE legacy_distributor_id=? LIMIT 1", 's', [$root]);
    if (!$node) return null;
    $children = bo_rows($db, "SELECT rel.member_id,COALESCE(p.display_name,'') display_name,COALESCE(p.current_rank,0) current_rank,COALESCE(p.status,'') status,
            COALESCE(rel.effective_at,p.created_at) joined_at
        FROM m_sponsor_relationships rel LEFT JOIN m_people p ON p.legacy_distributor_id=rel.member_id
        WHERE rel.sponsor_id=? AND rel.member_id<>rel.sponsor_id ORDER BY joined_at,rel.member_id LIMIT 500", 's', [$root]);
    $stats = [];
    if (function_exists('member_node_stats')) {
        try { $stats = member_node_stats($db, array_merge([$root], array_column($children, 'member_id')), 28); } catch (Throwable $error) { $stats = []; }
    }
    $map = backoffice_activity_map($db, array_column($children, 'member_id'));
    foreach ($children as &$child) $child['activity'] = $map[(string)$child['member_id']] ?? null;
    unset($child);
    $path = [];
    if (!hash_equals($me, $root)) {
        $path = bo_rows($db, "SELECT c.ancestor_id member_id,MIN(c.depth) depth,COALESCE(MAX(p.display_name),'') display_name FROM m_sponsor_closure c
            LEFT JOIN m_people p ON p.legacy_distributor_id=c.ancestor_id
            WHERE c.member_id=? AND (c.ancestor_id=? OR c.ancestor_id IN (SELECT member_id FROM m_sponsor_closure WHERE ancestor_id=?))
            GROUP BY c.ancestor_id ORDER BY depth DESC", 'sss', [$root, $me, $me]);
    }
    return ['root' => $node, 'children' => $children, 'stats' => $stats, 'path' => $path];
}

/* ---------------------------------------------------------------- customers and orders */

/* Retail customers who belong to the partner (referral ownership) or whose orders are credited to them. */
function backoffice_customers(mysqli $db, string $me, int $page = 1, int $perPage = 25): array
{
    $from = " FROM (SELECT email FROM m_customer_sponsors WHERE sponsor_member_id=? UNION SELECT LOWER(email) email FROM m_orders WHERE compensation_sponsor_id=? AND email<>'') c
        LEFT JOIN m_customer_sponsors cs ON cs.email=c.email
        LEFT JOIN (SELECT LOWER(email) email,COUNT(*) orders,
              SUM(CASE WHEN payment_status IN ('captured','partially_refunded') OR status IN ('paid','processing','shipped','out_for_delivery','delivered') THEN commissionable_bv ELSE 0 END) pv,
              MAX(created_at) last_order_at,SUBSTRING_INDEX(GROUP_CONCAT(name ORDER BY id DESC SEPARATOR '\\n'),'\\n',1) name
            FROM m_orders WHERE compensation_sponsor_id=? GROUP BY LOWER(email)) o ON o.email=c.email";
    $total = (int)(bo_value($db, 'SELECT COUNT(*)'.$from, 'sss', [$me, $me, $me]) ?? 0);
    $perPage = max(10, min(100, $perPage));
    $pages = max(1, (int)ceil($total / $perPage));
    $page = max(1, min($page, $pages));
    $offset = ($page - 1) * $perPage;
    $rows = bo_rows($db, "SELECT c.email,COALESCE(o.name,'') name,cs.first_touch_at,cs.locked_at,(cs.sponsor_member_id=?) owned,
            COALESCE(o.orders,0) orders,COALESCE(o.pv,0) pv,o.last_order_at".$from." ORDER BY COALESCE(o.last_order_at,cs.first_touch_at) DESC,c.email LIMIT {$perPage} OFFSET {$offset}",
        'ssss', [$me, $me, $me, $me]);
    return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages];
}

/* One customer's orders that are credited to the partner. Null when the customer is not theirs. */
function backoffice_customer_orders(mysqli $db, string $me, string $email): ?array
{
    $email = strtolower(trim($email));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return null;
    $owned = bo_value($db, 'SELECT 1 FROM m_customer_sponsors WHERE email=? AND sponsor_member_id=? LIMIT 1', 'ss', [$email, $me]) !== null;
    $orders = bo_rows($db, "SELECT o.ref,o.created_at,o.status,o.payment_status,o.total,o.currency,o.commissionable_bv,
            (SELECT GROUP_CONCAT(CONCAT(i.qty,' x ',i.name) ORDER BY i.id SEPARATOR ', ') FROM m_order_items i WHERE i.order_id=o.id) items
        FROM m_orders o WHERE o.compensation_sponsor_id=? AND LOWER(o.email)=? ORDER BY o.id DESC LIMIT 200", 'ss', [$me, $email]);
    if (!$owned && !$orders) return null;
    return ['email' => $email, 'owned' => $owned, 'orders' => $orders];
}

/* The partner's own orders (newest first) with their items, and the preserved orders from the original software. */
function backoffice_orders(mysqli $db, array $person, int $page = 1, int $perPage = 20): array
{
    $me = (string)$person['legacy_distributor_id'];
    $personRef = (string)$person['person_ref'];
    $where = "(o.user_id=? AND o.user_id<>'') OR (o.purchaser_person_ref=? AND o.purchaser_person_ref<>'')";
    $total = (int)(bo_value($db, "SELECT COUNT(*) FROM m_orders o WHERE {$where}", 'ss', [$me, $personRef]) ?? 0);
    $perPage = max(5, min(100, $perPage));
    $pages = max(1, (int)ceil($total / $perPage));
    $page = max(1, min($page, $pages));
    $offset = ($page - 1) * $perPage;
    $rows = bo_rows($db, "SELECT o.ref,o.user_id,o.created_at,o.status,o.payment_status,o.payment_provider,o.total,o.currency,o.commissionable_bv,o.tracking_number,o.carrier,
            (SELECT GROUP_CONCAT(CONCAT(i.qty,' x ',i.name) ORDER BY i.id SEPARATOR ', ') FROM m_order_items i WHERE i.order_id=o.id) items
        FROM m_orders o WHERE {$where} ORDER BY o.id DESC LIMIT {$perPage} OFFSET {$offset}", 'ss', [$me, $personRef]);
    $legacy = bo_rows($db, 'SELECT order_ref,legacy_invoice_no,total_amount,total_bv,currency,payment_status,fulfillment_status,tracking_number,purchased_at
        FROM m_legacy_orders WHERE purchaser_id=? ORDER BY purchased_at DESC,id DESC LIMIT 100', 's', [$me]);
    return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages, 'legacy' => $legacy];
}

/* ---------------------------------------------------------------- enrollment with a pack */

/* Packs a sponsor can enroll with, priced at the member price in $country: the packs sold in that country (pack_rule() in
   plan_shop.php), whatever country the person asking is in. */
function backoffice_packs(array $country): array
{
    if (!function_exists('products') || !function_exists('product_is_pack') || !function_exists('price_unit')) return [];
    $out = [];
    foreach (catalog_everything(static fn() => products()) as $product) {
        if (!product_is_enrollment_pack($product) || !pack_sold_in($product, $country)) continue;   /* a retail bundle never enrolls anyone */
        $unit = price_unit($product, 'member_placed', $country);
        if ((float)$unit['local'] <= 0) continue;
        $out[] = ['product' => $product, 'unit' => $unit];
    }
    usort($out, static fn($a, $b) => [(float)$a['unit']['bv'], (int)$a['product']['product_id']] <=> [(float)$b['unit']['bv'], (int)$b['product']['product_id']]);
    return $out;
}

/* The order totals for one pack at the member price in $country: the same shape cart_compute()
   returns, so the PAYMENTS functions take it as they take a checkout cart. */
function backoffice_pack_quote(array $product, array $country, string $state = ''): array
{
    require_once __DIR__.'/orders.php';
    $unit = price_unit($product, 'member_placed', $country);
    $currency = strtoupper((string)$country['currency']);
    $line = pricing_round((float)$unit['local']);
    $shipping = pricing_shipping_for($country, $line);
    if ($shipping === null) $shipping = pricing_country_uses_env_shipping($country) ? shipping_for_subtotal($line) : 0.0;
    $vat = pricing_vat_rate($country);
    if ($vat > 0) { $taxRate = $vat; $taxState = 'VAT'; }
    else { $taxRate = $currency === 'USD' ? tax_rate_for($state) : 0.0; $taxState = $taxRate > 0 ? strtoupper(trim($state)) : ''; }
    $tax = $taxRate > 0 ? round($line * $taxRate / 100, 2) : 0.0;
    $bv = round((float)$unit['bv'], 4);
    $context = ['currency' => $currency, 'country_code' => strtoupper((string)$country['country_code']), 'sales_rate' => (float)$country['sales_rate'], 'commission_rate' => (float)$country['commission_rate']];
    $item = ['product_id' => (int)$product['product_id'], 'name' => (string)$product['product_name'], 'qty' => 1, 'price' => $line, 'sub' => 0, 'line' => $line,
        'unit_bv' => $bv, 'line_bv' => $bv, 'net_line_sales' => $line, 'is_pack' => 1, 'unit_usd' => (float)$unit['usd'], 'price_channel' => 'member_placed'] + $context;
    return ['items' => [$item], 'subtotal' => $line, 'commissionable_subtotal' => $line, 'commissionable_bv' => $bv, 'savings' => 0.0, 'qty_savings' => 0.0, 'discount' => 0.0,
        'shipping' => round((float)$shipping, 2), 'tax' => $tax, 'tax_state' => $taxState, 'total' => round($line + (float)$shipping + $tax, 2), 'is_subscription' => 0, 'code' => '',
        'price_channel' => 'member_placed'] + $context;
}

/* Open positions (fewer than two children) in the partner's placement team, nearest first. */
function backoffice_open_slots(mysqli $db, string $me, int $limit = 200): array
{
    $limit = max(1, min(500, $limit));
    $rows = bo_rows($db, "SELECT node.member_id,node.depth,COALESCE(p.display_name,'') display_name,
            SUM(CASE WHEN pos.leg='L' THEN 1 ELSE 0 END) has_l,SUM(CASE WHEN pos.leg='R' THEN 1 ELSE 0 END) has_r
        FROM (SELECT ? member_id,0 depth UNION ALL SELECT member_id,MIN(depth) depth FROM m_binary_closure WHERE ancestor_id=? GROUP BY member_id) node
        JOIN m_people p ON p.legacy_distributor_id=node.member_id AND p.status='active'
        LEFT JOIN m_binary_positions pos ON pos.parent_id=node.member_id AND pos.position_status='active'
        GROUP BY node.member_id,node.depth,p.display_name HAVING has_l=0 OR has_r=0 ORDER BY node.depth,node.member_id LIMIT {$limit}", 'ss', [$me, $me]);
    $out = [];
    foreach ($rows as $row) {
        foreach (['L' => 'has_l', 'R' => 'has_r'] as $leg => $key) {
            if ((int)$row[$key] === 0) $out[] = ['parent_id' => (string)$row['member_id'], 'leg' => $leg, 'depth' => (int)$row['depth'], 'display_name' => (string)$row['display_name']];
        }
    }
    return $out;
}

function backoffice_enrollment(mysqli $db, string $ref): ?array
{
    return preg_match('/^ENR-[A-F0-9]{16}$/', $ref) ? bo_row($db, 'SELECT * FROM m_backoffice_enrollments WHERE enrollment_ref=? LIMIT 1', 's', [$ref]) : null;
}

function backoffice_enrollment_for_member(mysqli $db, string $memberId): ?array
{
    try { return bo_row($db, 'SELECT * FROM m_backoffice_enrollments WHERE member_id=? LIMIT 1', 's', [$memberId]); } catch (Throwable $error) { return null; }
}

/* The partners a sponsor enrolled from the Business Center, newest first, with the pack order state. */
function backoffice_enrollments_for_sponsor(mysqli $db, string $sponsorId, int $limit = 50): array
{
    $limit = max(1, min(200, $limit));
    return bo_rows($db, "SELECT e.*,COALESCE(p.display_name,'') display_name,COALESCE(o.total,0) order_total,COALESCE(o.currency,e.currency) order_currency,COALESCE(o.status,'') order_status
        FROM m_backoffice_enrollments e LEFT JOIN m_people p ON p.legacy_distributor_id=e.member_id
        LEFT JOIN m_orders o ON o.ref=IF(e.paid_order_ref<>'',e.paid_order_ref,e.order_ref)
        WHERE e.sponsor_id=? ORDER BY e.id DESC LIMIT {$limit}", 's', [$sponsorId]);
}

function backoffice_enrollment_event(mysqli $db, string $ref, string $type, string $orderRef, string $detail, string $actor): void
{
    bo_exec($db, 'INSERT INTO m_backoffice_enrollment_events (enrollment_ref,event_type,order_ref,detail,actor) VALUES (?,?,?,?,?)', 'sssss',
        [$ref, substr($type, 0, 40), substr($orderRef, 0, 24), substr($detail, 0, 500), substr($actor !== '' ? $actor : 'system', 0, 110)]);
}

function backoffice_enrollment_events(mysqli $db, string $ref): array
{
    return bo_rows($db, 'SELECT event_type,order_ref,detail,actor,created_at FROM m_backoffice_enrollment_events WHERE enrollment_ref=? ORDER BY id', 's', [$ref]);
}

function backoffice_order_row(mysqli $db, string $ref): ?array
{
    return $ref === '' ? null : bo_row($db, 'SELECT * FROM m_orders WHERE ref=? LIMIT 1', 's', [$ref]);
}

function backoffice_order_items(mysqli $db, int $orderId): array
{
    return bo_rows($db, 'SELECT product_id,name,qty,price,unit_bv,line_bv,net_line_sales,is_sub,is_pack,price_channel FROM m_order_items WHERE order_id=? ORDER BY id', 'i', [$orderId]);
}

function backoffice_order_is_paid(?array $order): bool
{
    if (!$order) return false;
    return in_array((string)$order['payment_status'], ['captured', 'partially_refunded', 'refunded'], true)
        || in_array((string)$order['status'], ['paid', 'processing', 'shipped', 'out_for_delivery', 'delivered'], true);
}

function backoffice_order_is_open(?array $order): bool
{
    return $order && (string)$order['status'] === 'reserved' && (string)$order['payment_status'] === 'unpaid';
}

/* Signed link to pay a pack order without signing in (the new partner may not have activated yet). */
function backoffice_pay_signature(string $ref, int $expires): string
{
    $secret = (string)(getenv('APP_SECRET') ?: '');
    return strlen($secret) >= 32 ? hash_hmac('sha256', 'backoffice-pay|'.$ref.'|'.$expires, $secret) : '';
}

function backoffice_pay_link(string $ref, ?int $expires = null): string
{
    $expires ??= time() + BACKOFFICE_PAY_LINK_DAYS * 86400;
    $signature = backoffice_pay_signature($ref, $expires);
    $base = function_exists('canonical_base_url') ? canonical_base_url() : '';
    if ($signature === '' || $base === '') return '';
    return $base.'/m/business-pay.php?e='.rawurlencode($ref).'&x='.$expires.'&s='.$signature;
}

function backoffice_pay_link_valid(string $ref, string $expires, string $signature): bool
{
    if (!preg_match('/^ENR-[A-F0-9]{16}$/', $ref) || !preg_match('/^[0-9]{9,11}$/', $expires) || !preg_match('/^[a-f0-9]{64}$/', $signature)) return false;
    if ((int)$expires < time()) return false;
    $expected = backoffice_pay_signature($ref, (int)$expires);
    return $expected !== '' && hash_equals($expected, $signature);
}

/* States offered as a list for a country (Nigeria: the 36 states and the FCT), from the checkout list. */
function backoffice_states_for(string $countryCode): array
{
    if (!function_exists('checkout_states_for')) require_once __DIR__.'/payments.php';
    return function_exists('checkout_states_for') ? checkout_states_for($countryCode) : [];
}

/* Validate the enrollment form. Returns [true, clean values] or [false, message]. */
function backoffice_enroll_validate(mysqli $db, string $sponsorId, array $input): array
{
    $name = trim(preg_replace('/\s+/', ' ', (string)($input['name'] ?? '')) ?? '');
    $email = strtolower(trim((string)($input['email'] ?? '')));
    $phone = trim((string)($input['phone'] ?? ''));
    $digits = preg_replace('/\D/', '', $phone) ?? '';
    $countryCode = strtoupper(trim((string)($input['country_code'] ?? '')));
    $line1 = trim((string)($input['address'] ?? ''));
    $city = trim((string)($input['city'] ?? ''));
    $state = trim((string)($input['state'] ?? ''));
    $zip = trim((string)($input['zip'] ?? ''));
    $productId = (int)($input['product_id'] ?? 0);
    $placement = strtolower(trim((string)($input['placement'] ?? 'auto')));
    $fulfillment = trim((string)($input['fulfillment'] ?? 'ship'));
    if (mb_strlen($name) < 2 || mb_strlen($name) > 190) return [false, 'Enter the new Brand Partner\'s full name.'];
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) return [false, 'Enter a valid email address.'];
    if (function_exists('disposable_email') && disposable_email($email)) return [false, 'Use a permanent email address, not a disposable one.'];
    if (strlen($digits) < 7 || strlen($digits) > 15 || !preg_match('/^[0-9 +().-]{7,40}$/', $phone)) return [false, 'Enter a phone number with 7 to 15 digits.'];
    $countries = function_exists('countries_all') ? countries_all(true) : [];
    $country = $countries[$countryCode] ?? null;
    if (!$country) return [false, 'Choose the new Brand Partner\'s country.'];
    if ($line1 === '' || $city === '' || $state === '' || mb_strlen($line1) > 190 || mb_strlen($city) > 120 || mb_strlen($state) > 80 || mb_strlen($zip) > 20) return [false, 'Enter the delivery address: street, city and state.'];
    $states = backoffice_states_for($countryCode);
    if ($states && !in_array($state, $states, true)) return [false, 'Choose the state from the list.'];
    if ($countryCode === 'US' && $zip === '') return [false, 'Enter the ZIP code.'];
    $product = pack_for_country($productId, $country);
    if (!$product) return [false, 'Choose a pack.'];
    $parent = '';
    $leg = '';
    if (in_array($placement, ['auto', 'auto_l', 'auto_r'], true)) {
        /* network_enroll_distributor() places automatically under the sponsor. */
    } elseif ($placement === 'manual') {
        $slot = (string)($input['slot'] ?? '');
        if (preg_match('/^(.+):([LR])$/', $slot, $match)) { $parent = trim($match[1]); $leg = $match[2]; }
        if ($parent === '' || !backoffice_in_org($db, $sponsorId, $parent, 'binary')) return [false, 'Choose an open position in your own team.'];
    } else {
        return [false, 'Choose how to place the new Brand Partner.'];
    }
    if ($fulfillment !== 'ship') {
        $allowed = [];
        if (function_exists('stockist_pickup_options')) foreach ((array)stockist_pickup_options($countryCode) as $option) $allowed[] = 'stockist:'.(string)($option['stockist_id'] ?? '');
        if (!in_array($fulfillment, $allowed, true)) return [false, 'Choose a pickup location from the list, or delivery.'];
    }
    return [true, ['name' => $name, 'email' => $email, 'phone' => $phone, 'country' => $country, 'country_code' => $countryCode, 'address' => $line1, 'city' => $city,
        'state' => $state, 'zip' => $zip, 'product' => $product, 'placement' => $placement, 'parent_id' => $parent, 'leg' => $leg,
        'fulfillment' => $fulfillment === 'ship' ? '' : $fulfillment]];
}

/*
 * Enroll a new Brand Partner with a pack (Business Center item 6). Creates the partner with
 * network_enroll_distributor() (sponsor = the signed-in partner; placement automatic or a
 * chosen open position in their own team), records the delivery address, reserves the first
 * pack order at the member price in the new partner's currency (backoffice_pack_reserve) and
 * sends the activation email through the claim flow with the payment link. Fast Start is the
 * engine's business when that order is paid; nothing here pays anything.
 * Returns ['ok'=>bool,'message'=>string, + 'member_id','enrollment_ref','order_ref','pay_url' on success].
 */
function backoffice_enroll(mysqli $db, array $sponsor, array $input): array
{
    $sponsorId = (string)$sponsor['legacy_distributor_id'];
    [$valid, $clean] = backoffice_enroll_validate($db, $sponsorId, $input);
    if (!$valid) return ['ok' => false, 'message' => (string)$clean];
    /* the Brand Partner program runs only in program countries (Nigeria at launch, owner 2026-10-19) */
    if (function_exists('country_mlm')) {
        $home = function_exists('country_for_member') ? country_for_member($sponsorId) : '';
        if ($home !== '' && !country_mlm($home)) return ['ok' => false, 'message' => 'The Brand Partner program is not open in your country, so you cannot enroll new partners.'];
        if (!country_mlm((string)$clean['country_code'])) return ['ok' => false, 'message' => 'The Brand Partner program runs only in countries where it is open. Someone in that country can shop at retail instead.'];
    }
    if (strcasecmp((string)$sponsor['canonical_email'], $clean['email']) === 0) return ['ok' => false, 'message' => 'That is your own email. Enroll the new Brand Partner with their email.'];
    if (bo_value($db, "SELECT 1 FROM m_people WHERE account_kind='distributor' AND canonical_email=? AND status='active' LIMIT 1", 's', [$clean['email']]) !== null) {
        return ['ok' => false, 'message' => 'That email already has an active Brand Partner account.'];
    }
    $product = $clean['product'];
    $quote = backoffice_pack_quote($product, $clean['country'], $clean['state']);
    if ((float)$quote['total'] <= 0) return ['ok' => false, 'message' => 'That pack has no member price in this country yet.'];
    /* A pack is in stock while the bottles inside it are, the rule the shop uses (pack_available() in inc/packs.php).
       The pack's own stock number counts only for a pack whose contents are not set (go-live audit 2026-11-12, #76). */
    $packInStock = function_exists('pack_available')
        ? pack_available($product)
        : (int)(bo_value($db, 'SELECT CAST(qty AS SIGNED) FROM eshop_products WHERE product_id=? LIMIT 1', 'i', [(int)$product['product_id']]) ?? 0) >= 1;
    if (!$packInStock) {
        return ['ok' => false, 'message' => 'That pack is out of stock right now. Choose another pack or try again later.'];
    }
    $network = ['email' => $clean['email'], 'name' => $clean['name'], 'phone' => $clean['phone'], 'sponsor_id' => $sponsorId, 'country_code' => $clean['country_code']];
    if ($clean['placement'] === 'manual') $network += ['placement' => 'manual', 'parent_id' => $clean['parent_id'], 'leg' => $clean['leg']];
    else $network['placement'] = $clean['placement'];
    if (!function_exists('network_enroll_distributor')) require_once __DIR__.'/network.php';
    [$created, $result] = network_enroll_distributor($db, $network, 'sponsor:'.$sponsorId);
    if (!$created) return ['ok' => false, 'message' => (string)$result];
    $memberId = (string)$result;
    $personRef = function_exists('legacy_person_ref') ? legacy_person_ref('distributor', $memberId) : (string)(bo_value($db, 'SELECT person_ref FROM m_people WHERE legacy_distributor_id=?', 's', [$memberId]) ?? '');
    if (function_exists('member_profile_save')) {
        try {
            member_profile_save($db, $memberId, ['address_line1' => $clean['address'], 'city' => $clean['city'], 'state' => $clean['state'], 'postal_code' => $clean['zip'],
                'country_code' => $clean['country_code']], 'sponsor:'.$sponsorId, 'Delivery address given at enrollment');
        } catch (Throwable $error) { /* the address also travels on the order */ }
    }
    $ref = 'ENR-'.strtoupper(bin2hex(random_bytes(8)));
    bo_exec($db, "INSERT INTO m_backoffice_enrollments (enrollment_ref,member_id,person_ref,sponsor_id,product_id,country_code,currency,ship_state,fulfillment,status,created_by)
        VALUES (?,?,?,?,?,?,?,?,?,'no_order',?)", 'ssssisssss',
        [$ref, $memberId, $personRef, $sponsorId, (int)$product['product_id'], $clean['country_code'], strtoupper((string)$clean['country']['currency']), $clean['state'], $clean['fulfillment'], 'sponsor:'.$sponsorId]);
    backoffice_enrollment_event($db, $ref, 'enrolled', '', 'Sponsor '.$sponsorId.'; pack '.(int)$product['product_id'].'; '.$clean['country_code'], 'sponsor:'.$sponsorId);
    $enrollment = backoffice_enrollment($db, $ref);
    $reserve = backoffice_pack_reserve($db, $enrollment, 'sponsor:'.$sponsorId, ['address' => $clean['address'], 'city' => $clean['city'], 'zip' => $clean['zip']]);
    $payUrl = backoffice_pay_link($ref);
    $invited = function_exists('business_welcome_invite') && business_welcome_invite($memberId, $clean['email'], (string)($sponsor['display_name'] ?: $sponsorId), $payUrl);
    backoffice_enrollment_event($db, $ref, $invited ? 'invite_sent' : 'invite_failed', '', $invited ? 'Activation and payment link emailed' : 'The activation email could not be queued', 'sponsor:'.$sponsorId);
    $message = 'Brand Partner '.$memberId.' is enrolled and placed. ';
    $message .= $reserve['ok'] ? $reserve['message'].' ' : 'The pack order could not be reserved: '.$reserve['message'].' You can reserve it again from your enrollments. ';
    /* never "on its way" while no email can leave the site: the sponsor is told to pass the link on (go-live audit 2026-11-12, #15) */
    if ($invited && function_exists('mail_can_send') && !mail_can_send()) $message .= 'Emails are not being sent yet, so the activation email will wait. Share the payment link below with them.';
    else $message .= $invited ? 'An activation email with the payment link is on its way to '.$clean['email'].'.' : 'The activation email could not be queued; they can request one from the Business Center sign-in page.';
    return ['ok' => true, 'message' => trim($message), 'member_id' => $memberId, 'enrollment_ref' => $ref, 'order_ref' => (string)($reserve['order_ref'] ?? ''),
        'reserved' => (bool)$reserve['ok'], 'invited' => $invited, 'pay_url' => $payUrl];
}

/*
 * Reserve the pack order for an enrollment that has none (just enrolled, or the last
 * reservation lapsed). Bank transfer when it can take the country's currency (the PAYMENTS
 * reservation: stock held, payment reference, proof upload, expiry), otherwise a reserved
 * order at the same price that waits for payment (Paystack from the pay page, or the
 * office). Then the payment-link email. $address overrides the stored profile address.
 */
function backoffice_pack_reserve(mysqli $db, ?array $enrollment, string $actor, array $address = []): array
{
    if (!$enrollment) return ['ok' => false, 'message' => 'Enrollment not found.'];
    $ref = (string)$enrollment['enrollment_ref'];
    $lockName = substr('upward-bo-pack:'.$ref, 0, 64);
    $lock = bo_value($db, 'SELECT GET_LOCK(?,5)', 's', [$lockName]);
    if ((int)$lock !== 1) return ['ok' => false, 'message' => 'This pack order is being updated. Try again in a moment.'];
    try {
        $enrollment = backoffice_enrollment($db, $ref);
        if (!$enrollment || (string)$enrollment['status'] !== 'no_order') return ['ok' => false, 'message' => 'This pack order is already reserved or paid.'];
        require_once __DIR__.'/payments.php';
        $memberId = (string)$enrollment['member_id'];
        $person = bo_row($db, "SELECT p.person_ref,p.canonical_email,p.display_name,p.phone,p.status,COALESCE(prof.address_line1,'') address_line1,
                COALESCE(prof.city,'') city,COALESCE(prof.postal_code,'') postal_code
            FROM m_people p LEFT JOIN m_member_profiles prof ON prof.member_id=p.legacy_distributor_id WHERE p.legacy_distributor_id=? LIMIT 1", 's', [$memberId]);
        if (!$person || (string)$person['status'] !== 'active') return ['ok' => false, 'message' => 'The Brand Partner account is not active.'];
        $country = country_get((string)$enrollment['country_code']);
        if (!$country || (int)$country['enabled'] !== 1) return ['ok' => false, 'message' => 'That country is not open for orders.'];
        $product = pack_for_country((int)$enrollment['product_id'], $country);
        if (!$product && ($product = pack_replacement((int)$enrollment['product_id'], $country))) {
            /* the pack chosen at sign-up is no longer sold here: the pack with the same points takes its place */
            bo_exec($db, 'UPDATE m_backoffice_enrollments SET product_id=? WHERE id=?', 'ii', [(int)$product['product_id'], (int)$enrollment['id']]);
            backoffice_enrollment_event($db, $ref, 'pack_changed', '', 'The pack chosen at sign-up is no longer sold here; now '.(string)$product['product_name'], $actor);
        }
        if (!$product) return ['ok' => false, 'message' => 'That pack is no longer available. Ask the office to change it.'];
        $refused = pack_order_refusal([['product_id' => (int)$product['product_id'], 'is_pack' => 1, 'name' => (string)$product['product_name']]], $country, (string)$person['canonical_email'], $memberId);
        if ($refused !== '') return ['ok' => false, 'message' => $refused];
        $state = (string)$enrollment['ship_state'];
        $quote = backoffice_pack_quote($product, $country, $state);
        if ((float)$quote['total'] <= 0) return ['ok' => false, 'message' => 'That pack has no member price in this country yet.'];
        $line1 = (string)($address['address'] ?? $person['address_line1']);
        $city = (string)($address['city'] ?? $person['city']);
        $zip = (string)($address['zip'] ?? $person['postal_code']);
        $customer = ['email' => strtolower((string)$person['canonical_email']), 'name' => substr((string)$person['display_name'], 0, 190), 'phone' => substr((string)$person['phone'], 0, 60),
            'address' => substr(trim($line1.', '.$city.' '.$state.' '.$zip, ', ').', '.(string)$country['name'], 0, 1000), 'line1' => substr($line1, 0, 190), 'city' => substr($city, 0, 120),
            'state' => substr($state, 0, 80), 'zip' => substr($zip, 0, 20), 'country' => strtoupper((string)$country['country_code']), 'fulfillment' => (string)$enrollment['fulfillment'],
            'user_id' => $memberId, 'purchaser_person_ref' => (string)$person['person_ref'], 'ambassador_ref' => '', 'marketing' => false];
        $currency = strtoupper((string)$country['currency']);
        $methods = array_column(payment_methods_for($country, (float)$quote['total'], true), 'method');
        if (in_array('bank_transfer', $methods, true)) {
            $result = bank_transfer_reserve($quote, $customer, $country, $currency);
            if (empty($result['ok'])) {
                $code = (string)($result['code'] ?? '');
                return ['ok' => false, 'message' => $code === 'inventory_unavailable' ? 'That pack is out of stock right now.' : 'The bank-transfer reservation could not be made ('.$code.').'];
            }
            $orderRef = (string)$result['ref'];
            $method = 'bank_transfer';
        } else {
            $order = create_order(['email' => $customer['email'], 'name' => $customer['name'], 'phone' => $customer['phone'], 'address' => $customer['address'],
                'user_id' => $memberId, 'purchaser_person_ref' => $customer['purchaser_person_ref'], 'ambassador_ref' => '', 'items' => $quote['items'],
                'subtotal' => $quote['subtotal'], 'commissionable_subtotal' => $quote['commissionable_subtotal'], 'commissionable_bv' => $quote['commissionable_bv'],
                'discount' => 0, 'shipping' => $quote['shipping'], 'tax' => $quote['tax'], 'tax_state' => $quote['tax_state'], 'total' => $quote['total'], 'code' => '',
                'is_subscription' => 0, 'source' => 'business_enroll', 'status' => 'reserved']
                + array_intersect_key($quote, array_flip(['currency', 'country_code', 'sales_rate', 'commission_rate', 'price_channel'])));
            if (!$order) return ['ok' => false, 'message' => 'The order could not be reserved.'];
            $orderRef = (string)$order['ref'];
            try { payment_order_apply_checkout_fields_tx($db, (int)$order['id'], $customer); } catch (Throwable $error) { /* delivery details stay on the address */ }
            bo_exec($db, "INSERT INTO m_order_state_events (order_ref,from_status,to_status,reason,actor_type,actor_id) VALUES (?,'','reserved','business_center_enrollment','partner',?)", 'ss', [$orderRef, substr($actor, 0, 110)]);
            $method = 'reserved';
        }
        bo_exec($db, "UPDATE m_backoffice_enrollments SET order_ref=?,status='awaiting_payment',paystack_reference='',paystack_order_ref='' WHERE id=? AND status='no_order'", 'si', [$orderRef, (int)$enrollment['id']]);
        $amount = money_in((float)$quote['total'], $currency);
        backoffice_enrollment_event($db, $ref, 'reserved', $orderRef, ($method === 'bank_transfer' ? 'Bank-transfer reservation' : 'Reserved order').'; '.$amount, $actor);
        $mailed = function_exists('order_payment_link_email') && order_payment_link_email($db, $orderRef);
        backoffice_enrollment_event($db, $ref, $mailed ? 'payment_link_sent' : 'payment_link_failed', $orderRef, $mailed ? 'Payment link emailed' : 'The payment link email could not be queued', $actor);
        $message = 'Pack order '.$orderRef.' is reserved at the member price, '.$amount.'.';
        if ($method !== 'bank_transfer') {
            $message .= in_array('paystack', $methods, true) ? ' It can be paid by card through Paystack.' : ' Online payment is not switched on for this country yet; the order waits at this price until it is.';
        }
        return ['ok' => true, 'message' => $message, 'order_ref' => $orderRef, 'method' => $method];
    } catch (Throwable $error) {
        return ['ok' => false, 'message' => 'The pack order could not be reserved.'];
    } finally {
        bo_value($db, 'SELECT RELEASE_LOCK(?)', 's', [$lockName]);
    }
}

/* The Paystack intent of an enrollment's current card attempt, or null. */
function backoffice_pack_intent(mysqli $db, array $enrollment): ?array
{
    $reference = (string)$enrollment['paystack_reference'];
    return $reference === '' ? null : bo_row($db, "SELECT intent_ref,order_ref,status,expected_amount,currency,expires_at,(expires_at>NOW()) live FROM m_payment_intents WHERE intent_ref=? AND provider='paystack' LIMIT 1", 's', [$reference]);
}

/*
 * Bring an enrollment up to date with its orders: paid when the reserved order or the
 * Paystack replacement is paid (a reservation replaced by a Paystack payment is then
 * cancelled, so it cannot be paid twice), no_order when the reservation lapsed or was
 * cancelled with no card payment in flight. Returns the fresh row.
 */
function backoffice_pack_reconcile(mysqli $db, array $enrollment, string $actor = 'system:business-center'): array
{
    $ref = (string)$enrollment['enrollment_ref'];
    if ((string)$enrollment['status'] === 'paid') return $enrollment;
    $order = backoffice_order_row($db, (string)$enrollment['order_ref']);
    $replacement = backoffice_order_row($db, (string)$enrollment['paystack_order_ref']);
    $id = (int)$enrollment['id'];
    $markPaid = static function (string $paidRef, string $detail) use ($db, $id, $ref, $actor): void {
        if (bo_exec($db, "UPDATE m_backoffice_enrollments SET status='paid',paid_order_ref=?,paid_at=NOW() WHERE id=? AND status<>'paid'", 'si', [$paidRef, $id]) === 1) {
            backoffice_enrollment_event($db, $ref, 'paid', $paidRef, $detail, $actor);
        }
    };
    if (backoffice_order_is_paid($order)) {
        $markPaid((string)$order['ref'], 'Reserved order paid'.((string)($order['payment_provider'] ?? '') !== '' ? ' by '.(string)$order['payment_provider'] : ''));
        if (backoffice_order_is_paid($replacement)) backoffice_enrollment_event($db, $ref, 'duplicate_payment', (string)$replacement['ref'], 'The card payment and the reserved order were both paid; support refunds one through the two-person refund flow.', $actor);
    } elseif (backoffice_order_is_paid($replacement)) {
        $markPaid((string)$replacement['ref'], 'Paid by card through Paystack');
        if (backoffice_order_is_open($order)) {
            require_once __DIR__.'/orders.php';
            $cancel = order_fulfillment_update($db, (int)$order['id'], 'cancelled', '', '', substr($actor, 0, 110));
            backoffice_enrollment_event($db, $ref, $cancel['ok'] ? 'reservation_replaced' : 'reservation_cancel_failed', (string)$order['ref'],
                $cancel['ok'] ? 'Reservation canceled: the pack was paid by card as order '.(string)$replacement['ref'] : (string)$cancel['message'], $actor);
        }
    } elseif ((string)$enrollment['status'] === 'awaiting_payment' && (!$order || in_array((string)$order['status'], ['cancelled', 'canceled', 'refunded'], true))) {
        $intent = backoffice_pack_intent($db, $enrollment);
        $inFlight = $intent && in_array((string)$intent['status'], ['initiating', 'awaiting_capture', 'manual_review'], true) && ((int)$intent['live'] === 1 || (string)$intent['status'] === 'manual_review');
        if (!$inFlight && bo_exec($db, "UPDATE m_backoffice_enrollments SET status='no_order' WHERE id=? AND status='awaiting_payment'", 'i', [$id]) === 1) {
            backoffice_enrollment_event($db, $ref, 'reservation_lapsed', (string)($order['ref'] ?? ''), 'The reservation was released or canceled before payment', $actor);
        }
    }
    return backoffice_enrollment($db, $ref) ?? $enrollment;
}

/* Bring every enrollment still waiting for payment up to date (scheduled job m/cron.d/45-backoffice.php):
   a card payment cancels the reservation it replaced straight away, a released reservation shows as such. */
function backoffice_pack_reconcile_open(mysqli $db, int $limit = 200): array
{
    $limit = max(1, min(1000, $limit));
    $counts = ['checked' => 0, 'paid' => 0, 'lapsed' => 0];
    foreach (bo_rows($db, "SELECT * FROM m_backoffice_enrollments WHERE status='awaiting_payment' ORDER BY updated_at,id LIMIT {$limit}") as $row) {
        $counts['checked']++;
        try {
            $fresh = backoffice_pack_reconcile($db, $row, 'cron:business-center');
            if ((string)$fresh['status'] === 'paid') $counts['paid']++;
            elseif ((string)$fresh['status'] === 'no_order') $counts['lapsed']++;
        } catch (Throwable $error) {
            continue;
        }
    }
    return $counts;
}

/* Everything the pay page shows for an enrollment, after bringing it up to date. */
function backoffice_pack_view(mysqli $db, array $enrollment): array
{
    $enrollment = backoffice_pack_reconcile($db, $enrollment);
    $order = backoffice_order_row($db, (string)$enrollment['order_ref']);
    $paid = backoffice_order_row($db, (string)$enrollment['paid_order_ref']);
    $shown = $paid ?: $order;
    $bank = ($order && function_exists('bank_transfer_instructions')) ? bank_transfer_instructions($order) : ['available' => false];
    $intent = backoffice_pack_intent($db, $enrollment);
    $country = function_exists('country_get') ? country_get((string)$enrollment['country_code']) : null;
    $open = (string)$enrollment['status'] === 'awaiting_payment' && backoffice_order_is_open($order);
    $proofPending = !empty($bank['available']) && (string)($bank['status'] ?? '') === 'proof_submitted';
    $currency = strtoupper((string)($order['currency'] ?? $enrollment['currency']));
    $paystack = $open && !$proofPending && function_exists('paystack_ready') && paystack_ready() && in_array($currency, paystack_currencies(), true);
    $person = bo_row($db, 'SELECT display_name,canonical_email,status FROM m_people WHERE legacy_distributor_id=? LIMIT 1', 's', [(string)$enrollment['member_id']]);
    return ['enrollment' => $enrollment, 'order' => $shown, 'items' => $shown ? backoffice_order_items($db, (int)$shown['id']) : [], 'reserved_order' => $order,
        'bank' => $bank, 'proof_pending' => $proofPending, 'paystack' => $paystack, 'intent' => $intent, 'country' => $country, 'person' => $person,
        'open' => $open, 'events' => backoffice_enrollment_events($db, (string)$enrollment['enrollment_ref'])];
}

/*
 * Pay a reserved pack order by card through Paystack. The PAYMENTS pipeline settles a
 * Paystack payment by writing a new paid order, so the same lines at the same frozen price
 * go to paystack_checkout_start() as a fresh checkout (stock held, intent, Paystack
 * transaction); when it is paid, backoffice_pack_reconcile() cancels the reservation it
 * replaces. A previous card attempt is checked with Paystack first, so a payment that went
 * through is settled instead of being started twice.
 * Returns ['ok'=>true,'authorization_url','order_ref'] or ['ok'=>false,'message'].
 */
/* True when the reserved pack order behind $orderRef has a card payment started, waiting, under
   review or captured: bank-transfer proof must not then be accepted or applied, or the pack is
   paid twice. */
function backoffice_pack_card_in_flight(mysqli $db, string $orderRef): bool
{
    if ($orderRef === '') return false;
    $t = $db->query("SHOW TABLES LIKE 'm_backoffice_enrollments'");
    if (!$t || $t->num_rows === 0) return false;
    $st = $db->prepare('SELECT paystack_reference,status FROM m_backoffice_enrollments WHERE order_ref=? LIMIT 1');
    if (!$st) return false;
    $st->bind_param('s', $orderRef); $st->execute();
    $row = $st->get_result()->fetch_assoc();
    if (!$row) return false;
    if ((string)$row['status'] === 'paid') return true;
    if ((string)$row['paystack_reference'] === '') return false;
    $st = $db->prepare('SELECT status FROM m_payment_intents WHERE intent_ref=? LIMIT 1');
    $ref = (string)$row['paystack_reference'];
    $st->bind_param('s', $ref); $st->execute();
    $status = (string)($st->get_result()->fetch_assoc()['status'] ?? '');
    return in_array($status, ['created', 'awaiting_capture', 'manual_review', 'captured'], true);
}

function backoffice_pack_paystack_start(mysqli $db, array $enrollment, string $actor): array
{
    require_once __DIR__.'/payments.php';
    $ref = (string)$enrollment['enrollment_ref'];
    $lockName = substr('upward-bo-pack:'.$ref, 0, 64);
    if ((int)bo_value($db, 'SELECT GET_LOCK(?,5)', 's', [$lockName]) !== 1) return ['ok' => false, 'message' => 'This pack order is being updated. Try again in a moment.'];
    try {
        $enrollment = backoffice_pack_reconcile($db, backoffice_enrollment($db, $ref) ?? $enrollment, $actor);
        if ((string)$enrollment['status'] === 'paid') return ['ok' => false, 'message' => 'This pack is already paid.'];
        $order = backoffice_order_row($db, (string)$enrollment['order_ref']);
        if ((string)$enrollment['status'] !== 'awaiting_payment' || !backoffice_order_is_open($order)) return ['ok' => false, 'message' => 'There is no reserved pack order to pay. Reserve it again first.'];
        $bank = function_exists('bank_transfer_instructions') ? bank_transfer_instructions($order) : ['available' => false];
        if (!empty($bank['available']) && (string)($bank['status'] ?? '') === 'proof_submitted') return ['ok' => false, 'message' => 'We already have proof of a bank transfer for this order and are checking it. Do not pay again.'];
        $currency = strtoupper((string)$order['currency']);
        if (!paystack_ready() || !in_array($currency, paystack_currencies(), true)) return ['ok' => false, 'message' => 'Card payment through Paystack is not available for '.$currency.' right now.'];
        $intent = backoffice_pack_intent($db, $enrollment);
        if ($intent && in_array((string)$intent['status'], ['awaiting_capture', 'manual_review', 'captured'], true)) {
            if ((string)$intent['status'] === 'manual_review') return ['ok' => false, 'message' => 'A card payment for this pack is being checked by our team. Do not pay again; we will email you.'];
            if ((string)$intent['status'] === 'awaiting_capture') {
                $verify = paystack_verify((string)$intent['intent_ref']);
                $data = is_array($verify['data'] ?? null) ? $verify['data'] : [];
                $status = strtolower((string)($data['status'] ?? ''));
                if ($verify['ok'] && $status === 'success') {
                    $hash = hash('sha256', (string)json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
                    $settled = payment_finalize_paystack((string)$intent['intent_ref'], $data, substr('verify:'.(string)($data['id'] ?? '').':'.substr($hash, 0, 16), 0, 127), 'PAYSTACK.VERIFY.SUCCESS', $hash);
                    backoffice_pack_reconcile($db, backoffice_enrollment($db, $ref) ?? $enrollment, $actor);
                    return ['ok' => false, 'message' => !empty($settled['ok']) ? 'Your earlier card payment went through, so the pack is paid. Nothing more to pay.' : 'Your earlier card payment is being confirmed. Do not pay again.'];
                }
                if ($verify['ok'] && in_array($status, ['failed', 'abandoned', 'reversed'], true)) {
                    paystack_checkout_failed((string)$intent['intent_ref'], 'paystack_'.$status);
                    backoffice_enrollment_event($db, $ref, 'paystack_closed', (string)$intent['order_ref'], 'Earlier card attempt '.$status, $actor);
                } elseif ((int)$intent['live'] === 1) {
                    return ['ok' => false, 'message' => 'A card payment for this pack is still open. If you finished it, it is confirmed automatically; otherwise try again in a few minutes.'];
                }
            }
        }
        $items = backoffice_order_items($db, (int)$order['id']);
        if (!$items) return ['ok' => false, 'message' => 'The reserved order has no items.'];
        $refused = pack_reserved_refusal($items, country_get((string)$order['country_code']), (string)$order['email'], (string)$order['user_id']);
        if ($refused !== '') return ['ok' => false, 'message' => $refused];
        $context = ['currency' => $currency, 'country_code' => (string)$order['country_code'], 'sales_rate' => (float)$order['sales_rate'], 'commission_rate' => (float)$order['commission_rate']];
        $lines = [];
        foreach ($items as $item) {
            $lineTotal = round((float)$item['price'] * (int)$item['qty'], 2);
            $lines[] = ['product_id' => (int)$item['product_id'], 'name' => (string)$item['name'], 'qty' => (int)$item['qty'], 'price' => (float)$item['price'], 'sub' => 0,
                'line' => $lineTotal, 'unit_bv' => (float)$item['unit_bv'], 'line_bv' => (float)$item['line_bv'], 'net_line_sales' => (float)$item['net_line_sales'],
                'is_pack' => (int)$item['is_pack'], 'price_channel' => (string)$item['price_channel']] + $context;
        }
        $totals = ['items' => $lines, 'subtotal' => (float)$order['subtotal'], 'commissionable_subtotal' => (float)$order['commissionable_subtotal'], 'commissionable_bv' => (float)$order['commissionable_bv'],
            'savings' => 0.0, 'qty_savings' => 0.0, 'discount' => (float)$order['discount'], 'shipping' => (float)$order['shipping'], 'tax' => (float)$order['tax'], 'tax_state' => (string)$order['tax_state'],
            'total' => (float)$order['total'], 'is_subscription' => 0, 'code' => '', 'price_channel' => (string)$order['price_channel']] + $context;
        $customer = ['email' => strtolower((string)$order['email']), 'name' => (string)$order['name'], 'phone' => (string)$order['phone'], 'address' => (string)$order['address'],
            'country' => (string)($order['ship_country'] ?: $order['country_code']), 'state' => (string)($order['ship_state'] ?? ''), 'fulfillment' => (string)($order['fulfillment_location'] ?? ''),
            'user_id' => (string)$order['user_id'], 'purchaser_person_ref' => (string)$order['purchaser_person_ref'], 'ambassador_ref' => '', 'marketing' => false];
        $started = paystack_checkout_start($totals, $customer, $currency);
        if (empty($started['ok'])) {
            $code = (string)($started['code'] ?? '');
            backoffice_enrollment_event($db, $ref, 'paystack_failed_to_start', (string)$order['ref'], $code, $actor);
            return ['ok' => false, 'message' => $code === 'intent_create_failed'
                ? 'The pack could not be held for a card payment (it may be out of stock). Bank transfer still works if it is offered.'
                : 'Paystack could not be started just now. Nothing was taken; please try again.'];
        }
        bo_exec($db, 'UPDATE m_backoffice_enrollments SET paystack_reference=?,paystack_order_ref=? WHERE id=?', 'ssi', [(string)$started['reference'], (string)$started['order_ref'], (int)$enrollment['id']]);
        backoffice_enrollment_event($db, $ref, 'paystack_started', (string)$started['order_ref'], 'Card payment started for reserved order '.(string)$order['ref'], $actor);
        return ['ok' => true, 'authorization_url' => (string)$started['authorization_url'], 'order_ref' => (string)$started['order_ref'], 'reference' => (string)$started['reference']];
    } finally {
        bo_value($db, 'SELECT RELEASE_LOCK(?)', 's', [$lockName]);
    }
}

/* ---------------------------------------------------------------- profile */

function backoffice_profile(mysqli $db, string $me): ?array
{
    if (function_exists('member_get')) {
        try { $member = member_get($db, $me); if ($member) return $member; } catch (Throwable $error) { /* fall through */ }
    }
    return bo_row($db, "SELECT p.*,p.legacy_distributor_id member_id,COALESCE(prof.address_line1,'') address_line1,COALESCE(prof.address_line2,'') address_line2,
            COALESCE(prof.city,'') city,COALESCE(prof.state,'') state,COALESCE(prof.postal_code,'') postal_code,COALESCE(prof.country_code,'') country_code,
            COALESCE(rel.sponsor_id,'') sponsor_id,COALESCE(rel.effective_at,p.created_at) joined_at
        FROM m_people p LEFT JOIN m_member_profiles prof ON prof.member_id=p.legacy_distributor_id LEFT JOIN m_sponsor_relationships rel ON rel.member_id=p.legacy_distributor_id
        WHERE p.legacy_distributor_id=? LIMIT 1", 's', [$me]);
}

/* Name locks once identity documents are approved: the approved ID carries it. */
function backoffice_name_locked(mysqli $db, array $person): bool
{
    if (!function_exists('kyc_status')) return false;
    try { return kyc_status($db, (string)$person['person_ref']) === 'approved'; } catch (Throwable $error) { return false; }
}

/*
 * A partner edits their own name, phone, address and country (email changes go through
 * support so ownership is checked). Saved and audited through member_profile_save().
 */
function backoffice_profile_save(mysqli $db, array $person, array $input): array
{
    $me = (string)$person['legacy_distributor_id'];
    $current = backoffice_profile($db, $me);
    if (!$current) return [false, 'Your profile could not be loaded.'];
    if (!function_exists('member_profile_save')) return [false, 'Profile changes are not available right now.'];
    $name = trim(preg_replace('/\s+/', ' ', (string)($input['display_name'] ?? $current['display_name'])) ?? '');
    if (backoffice_name_locked($db, $person) && $name !== (string)$current['display_name']) return [false, 'Your name matches your approved ID, so it can only be changed through support.'];
    if (mb_strlen($name) < 2 || mb_strlen($name) > 190) return [false, 'Enter your full name.'];
    $phone = trim((string)($input['phone'] ?? ''));
    $digits = preg_replace('/\D/', '', $phone) ?? '';
    if ($phone !== '' && (strlen($digits) < 7 || strlen($digits) > 15)) return [false, 'Enter a phone number with 7 to 15 digits.'];
    /* The country on a partner's profile sets their prices, their currency and whether the program runs for them. Once
       it is there it changes only through support, as the name and the email do (owner, 2026-12-02: the United States
       and Nigeria are kept apart, and nobody switches between them by hand). */
    $currentCountry = strtoupper(trim((string)($current['country_code'] ?? '')));
    $country = strtoupper(trim((string)($input['country_code'] ?? $currentCountry)));
    $countries = function_exists('countries_all') ? countries_all(true) : [];
    if ($country !== '' && !isset($countries[$country])) return [false, 'Choose your country from the list.'];
    if ($currentCountry !== '') {
        if ($country !== '' && $country !== $currentCountry) return [false, 'Your country sets your prices and currency, so it can only be changed through support.'];
        $country = $currentCountry;
    }
    $state = trim((string)($input['state'] ?? ''));
    $states = backoffice_states_for($country);
    if ($states && $state !== '' && !in_array($state, $states, true)) return [false, 'Choose your state from the list.'];
    $fields = ['display_name' => $name, 'canonical_email' => (string)$current['canonical_email'], 'phone' => $phone, 'country_code' => $country, 'state' => $state];
    foreach (['address_line1' => 190, 'address_line2' => 190, 'city' => 120, 'postal_code' => 32] as $field => $max) {
        $value = trim((string)($input[$field] ?? ''));
        if (mb_strlen($value) > $max) return [false, 'One of the address lines is too long.'];
        $fields[$field] = $value;
    }
    return member_profile_save($db, $me, $fields, 'partner:'.$me, 'Brand Partner updated their own profile');
}

/* ---------------------------------------------------------------- ranks, card, certificate */

/* Recent promotions in the partner's own organisation (and their own), newest first. */
function backoffice_rank_achievers(mysqli $db, string $me, int $limit = 100): array
{
    if (!function_exists('rank_achievers')) return [];
    $rows = rank_achievers($db, 1, 1000);
    $allowed = array_flip(backoffice_org_subset($db, $me, array_column($rows, 'participant_id')));
    $out = [];
    foreach ($rows as $row) {
        if (!isset($allowed[(string)$row['participant_id']])) continue;
        $out[] = $row;
        if (count($out) >= $limit) break;
    }
    return $out;
}

/* How many of the partner's placement team hold each title, by leg (the original "designation achievers" count). */
function backoffice_rank_leg_counts(mysqli $db, string $me): array
{
    $out = [];
    foreach (bo_rows($db, "SELECT GREATEST(COALESCE(rs.title_rank,0),COALESCE(rs.legacy_title_rank,0)) title_rank,t.leg,COUNT(*) n FROM (SELECT member_id,MIN(leg) leg FROM m_binary_closure WHERE ancestor_id=? GROUP BY member_id) t
        LEFT JOIN m_rank_status rs ON rs.participant_id=t.member_id GROUP BY GREATEST(COALESCE(rs.title_rank,0),COALESCE(rs.legacy_title_rank,0)),t.leg", 's', [$me]) as $row) {
        $rank = (int)$row['title_rank'];
        $out[$rank] ??= ['L' => 0, 'R' => 0];
        if (isset($out[$rank][(string)$row['leg']])) $out[$rank][(string)$row['leg']] = (int)$row['n'];
    }
    ksort($out);
    return $out;
}

/* The partner's own ID card. It identifies a Brand Partner, so it is issued once identity documents are approved. */
function backoffice_id_card(mysqli $db, array $person): array
{
    $me = (string)$person['legacy_distributor_id'];
    $kyc = function_exists('kyc_status') ? kyc_status($db, (string)$person['person_ref']) : 'approved';
    if ($kyc !== 'approved') {
        return ['allowed' => false, 'reason' => $kyc === 'pending'
            ? 'Your ID card is available once your verification documents are approved. They are being reviewed now.'
            : 'Your ID card is available once your verification documents are approved. Upload them on the Verification page.'];
    }
    $profile = backoffice_profile($db, $me) ?? [];
    $rank = function_exists('rank_status') ? rank_status($db, $me) : ['title_rank' => 0, 'title_name' => backoffice_rank_name(0)];
    $countryCode = (string)($profile['country_code'] ?? '');
    $country = $countryCode !== '' && function_exists('country_get') ? country_get($countryCode) : null;
    return ['allowed' => true, 'reason' => '', 'card' => [
        'name' => (string)($profile['display_name'] ?? $person['display_name']), 'member_id' => $me, 'title' => (string)$rank['title_name'],
        'country' => (string)($country['name'] ?? $countryCode), 'joined' => backoffice_date((string)($profile['joined_at'] ?? $person['created_at'] ?? '')),
        'sponsor_id' => (string)($profile['sponsor_id'] ?? ''),
        'company' => function_exists('company_setting') ? company_setting('legal_name', 'Upward Biotechnology International') : 'Upward Biotechnology International',
        'support' => function_exists('company_setting') ? company_setting('support_email', '') : '',
    ]];
}

/* A rank certificate for a title the partner has reached (default: their current title). */
function backoffice_certificate(mysqli $db, array $person, ?int $rank = null): array
{
    $me = (string)$person['legacy_distributor_id'];
    if (!function_exists('rank_status')) return ['allowed' => false, 'reason' => 'Rank certificates are not available right now.', 'titles' => []];
    $status = rank_status($db, $me);
    $title = (int)$status['title_rank'];
    if ($title < 1) {
        $first = backoffice_rank_name(1);
        return ['allowed' => false, 'reason' => 'Certificates are issued for titles from '.$first.' upward. Your title appears here after your first promotion.', 'titles' => []];
    }
    $events = [];
    foreach (bo_rows($db, 'SELECT achieved_rank,MIN(achieved_at) achieved_at FROM m_rank_events WHERE participant_id=? AND achieved_rank BETWEEN 1 AND ? GROUP BY achieved_rank ORDER BY achieved_rank', 'si', [$me, $title]) as $row) {
        $events[(int)$row['achieved_rank']] = (string)$row['achieved_at'];
    }
    $titles = [];
    for ($r = 1; $r <= $title; $r++) $titles[$r] = backoffice_rank_name($r);
    $rank ??= $title;
    if ($rank < 1 || $rank > $title) return ['allowed' => false, 'reason' => 'You can print certificates only for titles you have reached.', 'titles' => $titles];
    $date = $events[$rank] ?? ($rank === $title ? (string)$status['last_week_ends_at'] : '');
    return ['allowed' => true, 'reason' => '', 'titles' => $titles, 'certificate' => [
        'name' => (string)$person['display_name'], 'member_id' => $me, 'rank' => $rank, 'rank_name' => backoffice_rank_name($rank), 'achieved' => backoffice_date($date),
        'company' => function_exists('company_setting') ? company_setting('legal_name', 'Upward Biotechnology International') : 'Upward Biotechnology International',
    ]];
}

/* ---------------------------------------------------------------- plan and calendar */

/* The plan in force today, straight from the plan rules (owner-editable in the Plan editor). */
function backoffice_plan(mysqli $db): array
{
    $rules = comp_rules_current($db);
    return ['rules' => $rules, 'ladder' => rank_ladder($rules)];
}

function backoffice_percent(float $rate): string
{
    $value = round($rate * 100, 2);
    return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.').'%';
}

/* The 28-day activity cycle and the next Smartship, laid out as month grids. */
function backoffice_calendar(mysqli $db, array $person, string $month = ''): array
{
    $me = (string)$person['legacy_distributor_id'];
    $activity = null;
    if (function_exists('activity_status')) {
        try { $activity = activity_status($db, $me); } catch (Throwable $error) { $activity = null; }
    }
    $smartships = bo_rows($db, "SELECT s.id,s.product_id,s.qty,s.next_ship,s.interval_days,COALESCE(p.product_name,'') product_name FROM m_subscriptions s
        LEFT JOIN eshop_products p ON p.product_id=s.product_id
        WHERE (s.user_id=? OR (s.email<>'' AND s.email=?)) AND s.status='active' AND s.next_ship IS NOT NULL ORDER BY s.next_ship,s.id", 'ss', [$me, strtolower((string)$person['canonical_email'])]);
    $today = date('Y-m-d');
    $next = null;
    foreach ($smartships as $row) if ((string)$row['next_ship'] >= $today) { $next = $row; break; }
    $marks = [];
    $range = [];
    if ($activity && (string)$activity['cycle_start'] !== '') {
        $start = (string)$activity['cycle_start'];
        $lastDay = date('Y-m-d', strtotime((string)$activity['cycle_end']) - 86400);
        for ($ts = strtotime($start); $ts <= strtotime($lastDay); $ts += 86400) $range[date('Y-m-d', $ts)] = true;
        $marks[$start][] = 'Cycle starts';
        $marks[$lastDay][] = 'Cycle ends';
        if ((string)$activity['active_until'] !== '') $marks[date('Y-m-d', strtotime((string)$activity['active_until']) - 86400)][] = 'Last active day';
    }
    $ships = [];
    foreach ($smartships as $row) { $ships[(string)$row['next_ship']] = true; $marks[(string)$row['next_ship']][] = 'Smartship'; }
    if (preg_match('/^\d{4}-\d{2}$/', $month)) $first = $month.'-01';
    elseif ($activity && (string)$activity['cycle_start'] !== '') $first = substr((string)$activity['cycle_start'], 0, 7).'-01';
    else $first = date('Y-m-01');
    $months = [];
    for ($i = 0; $i < 2; $i++) {
        $monthStart = date('Y-m-01', strtotime($first.' +'.$i.' month'));
        $days = (int)date('t', strtotime($monthStart));
        $offset = ((int)date('N', strtotime($monthStart))) - 1;
        $cells = array_fill(0, $offset, null);
        for ($d = 1; $d <= $days; $d++) {
            $date = substr($monthStart, 0, 8).str_pad((string)$d, 2, '0', STR_PAD_LEFT);
            $cells[] = ['date' => $date, 'day' => $d, 'in_cycle' => isset($range[$date]), 'ship' => isset($ships[$date]), 'today' => $date === $today, 'marks' => $marks[$date] ?? []];
        }
        while (count($cells) % 7 !== 0) $cells[] = null;
        $months[] = ['label' => date('F Y', strtotime($monthStart)), 'weeks' => array_chunk($cells, 7)];
    }
    return ['activity' => $activity, 'smartships' => $smartships, 'next_smartship' => $next, 'months' => $months,
        'prev' => date('Y-m', strtotime($first.' -1 month')), 'next' => date('Y-m', strtotime($first.' +1 month'))];
}
