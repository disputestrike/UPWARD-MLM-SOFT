<?php
declare(strict_types=1);

/*
 * THE REWARD PLAN'S LOADER (build step 5, 18 December 2026). Reads one week of the shop's records and turns it into the
 * input of the pay engine (plan_engine_close() in m/inc/plan_engine.php): the partners who join at this close, the
 * switches of those already in, the week's orders and the bank-transfer proofs still waiting at the close. It writes
 * nothing; m/inc/plan_weeks.php stores what the engine works out.
 *
 * Who is a partner: every Brand Partner in m_partner_facts (step 3), under the member ID written there. IDs in the other
 * tables are matched to it as the database matches them (case and outer spaces do not count).
 *   - Enroller: their row in m_sponsor_relationships (one per member), when the sponsor is a partner too.
 *   - Binary parent and side: their row in m_binary_positions (one per member, leg L or R), when the parent is a partner
 *     too. Only active rows count, as the shop's own pay (comp2_network) and placement (network.php) read the trees: an
 *     inactive row (the old system's import marks an inactive member's rows so) is no link, its slot is free to the
 *     next placement, and the team under that member does not pass its points up through them, as v4 pays today; the
 *     week they join says so. A partner placed on a slot that another partner already holds, in the shop's tree or in
 *     the plan's (the plan's tree is fixed when a partner joins, so a slot freed later by an office move stays taken
 *     there), joins with no parent, and the week they join says so; so does a placement with no left or right side. A sponsor and a placement that loop through each other drop one link,
 *     the one that closes the loop as the partners are joined in member ID order, and the week says so: nothing in the
 *     shop's data can stop the job.
 *   - On: their own country (m_member_profiles.country_code) runs the Brand Partner program (country_mlm()), and their
 *     account is active and may earn (m_people.status 'active' and commission_eligible, as the shop and v4 require).
 *     No country on the profile means off, as everywhere else in the shop. A partner who is off is paid nothing that
 *     week and the points under them still pass up (the engine's rule); a change is sent as a switch.
 *   - Joins at the first close after they signed up, or earlier when an order of theirs, or someone under them, needs
 *     them in the tree. Old members (origin 'old') join at the plan's first close.
 *   - Has bought a pack before the plan: the old system said so ('old' or 'old_mark'), or their first pack on this site
 *     was paid before the plan's first week opened (paid as the shop's one-pack rule reads it: a pack under a payment
 *     dispute does not count, and the shop lets that partner buy a first pack again). Superstar then counts from their
 *     first pack on this site (m_partner_facts.site_first_pack_at; CODE-MAP 2.1): sent as first_site_pack_at when it
 *     was paid before the plan's first week opened, else their first pack in the plan sets it (a pack the plan counts:
 *     not a Starter counted as a reorder, not one refunded inside the 30 days). A pack bought before the plan that is
 *     refunded in full within its 30 days (below) gives neither, also when the refund comes after the partner joined,
 *     and also when the shop keeps the shipping (the order stays partially_refunded and the partner facts keep naming
 *     it): the partner then rests on their next pack that stands, found as the partner facts find a first pack. The
 *     join keeps the order each rests on (bought_before_ref, first_site_pack_ref), and a week worked out again reads
 *     that partner afresh once the order is refunded so. Everyone else who has not bought gets
 *     28 days from the later of their sign-up and the plan's start ("the 797 who never did get a fresh 28 days from
 *     the switch date").
 *   - Title: the old system's title (m_rank_status.legacy_title_rank). Titles earned under the v4 engine paid nothing
 *     (commissions are off) and do not stop an award.
 *
 * Which orders count, line by line (m_orders + m_order_items):
 *   - Paid (payment_status captured, partially_refunded, refunded or disputed) with points on the line (line_bv above
 *     0: an order in a country without the program stores 0, orders.php). Lines with no points are not orders of the
 *     plan. A dispute alone takes nothing back: only a refund does (a lost dispute is refunded through the office).
 *   - The week is the one paid_at falls in (Monday 22:00:00 UTC to the next). A Smartship renewal paid after its due
 *     day, within 7 days of it, counts from the start of its due day (Lagos) instead, so a late payment is worked out
 *     into the week it was due in (doc: "Paid within 7 days of its due date, it counts from that date"). Never earlier
 *     than the plan's first week.
 *   - Refunds: a refund made within 30 days of delivery (else of shipping, else of payment), the 30 days the site
 *     promises, takes the order out of its week, or a part refund the same share of every line's points and price
 *     (as the current engine reverses a part refund). A refund made later leaves the order in. A pack cut down by a
 *     part refund stays the pack it was sold as (sold_points): a repeat Standard left with 50 points is not a Personal.
 *   - The buyer: the member ID on the order when it is a partner's; else, for an order with no member ID or an ID that
 *     is nobody's, the one partner whose email it is and who had signed up when it was paid (the shop's
 *     pack_bought_as_shopper(); one active partner is chosen over inactive duplicates on the same email). Otherwise
 *     the buyer is a customer, and the order is a customer order of the partner behind it: the owner frozen on the
 *     order (compensation_sponsor_id), else the customer's sponsor. A customer order with no partner behind it, or an
 *     order on an email that several partners share, earns nobody anything, is not part of the week's sales
 *     (CODE-MAP 2.11 #8), and is listed.
 *   - Kind: a pack line from a partner is a pack; a Starter or Personal (as sold) from a partner who has already bought
 *     one is a reorder (first pack only); everything else from a partner is a reorder. Whether a partner already in
 *     the plan has bought is the plan's own record (their join and their packs since), never today's partner facts, so
 *     an email fixed later does not change a closed week. A customer order is one order of the engine, all its lines
 *     together: a first order of two products is a first order, not a first order and a reorder.
 *   - Points to 2 decimals (rounded down); price in dollars: the line's net sales divided by the order's sales rate,
 *     to the cent. A line sold under $30 for 25 points is left out and listed, so a person sees it (no bottle is sold
 *     under $30 where the program runs); a part refund of a line sold at the floor keeps its share at the floor.
 *   - One customer is one email address, as everywhere in the shop.
 *   - A pack paid on a proof (bank transfer, mobile money, cash deposit: m_manual_payment_submissions) carries
 *     activated_at: when the proof that was applied was uploaded, if before payment (doc: "a bank-transfer proof
 *     uploaded before the deadline counts").
 *   - Waiting at the close: a pack order not paid by the close, still reserved (or paid after it), and not a bank
 *     transfer closed before it, with a proof uploaded before the close and not rejected before it.
 *
 * A week is read in two steps: the order facts (plan_loader_order_facts: what the shop's records say about the week's
 * orders, before anyone is matched to them) and the matching (plan_loader_classify). A stored week worked out again
 * keeps the matching it had (m/inc/plan_weeks.php): only the facts may change it.
 *
 * Times in the database are UTC (the server and MySQL run in UTC).
 */

require_once __DIR__.'/plan_engine.php';

const PLAN_LOADER_PAID = ['captured', 'partially_refunded', 'refunded', 'disputed'];
const PLAN_LOADER_REFUND_DAYS = 30;
const PLAN_LOADER_LATE_SMARTSHIP_DAYS = 7;
const PLAN_LOADER_JSON = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR;

function plan_loader_rows(mysqli $db, string $sql, string $types = '', array $args = []): array
{
    if ($types === '') {
        $result = $db->query($sql);
        if (!$result) throw new RuntimeException('plan_loader_query_failed: '.$db->error);
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    $stmt = $db->prepare($sql);
    if (!$stmt) throw new RuntimeException('plan_loader_prepare_failed: '.$db->error);
    $stmt->bind_param($types, ...$args);
    if (!$stmt->execute()) throw new RuntimeException('plan_loader_query_failed: '.$stmt->error);
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/* IN (...) over string values, in chunks, through one callback per chunk. */
function plan_loader_in(mysqli $db, string $sqlWithIn, array $values, int $chunk = 500): array
{
    $out = [];
    foreach (array_chunk(array_values(array_unique($values)), $chunk) as $part) {
        $marks = implode(',', array_fill(0, count($part), '?'));
        foreach (plan_loader_rows($db, str_replace('(?)', "({$marks})", $sqlWithIn), str_repeat('s', count($part)), $part) as $row) $out[] = $row;
    }
    return $out;
}

function plan_loader_key(string $id): string
{
    return strtoupper(trim($id));
}

function plan_loader_paid_sql(): string
{
    return "'".implode("','", PLAN_LOADER_PAID)."'";
}

/* A Lagos calendar date at 00:00 in Lagos, as a UTC time. */
function plan_loader_lagos_midnight(string $date, array $rules): string
{
    return plan_engine_utc(plan_engine_ts($date.' 00:00:00') - 3600 * (int)$rules['lagos_utc_offset_hours']);
}

/* The setting plan.first_close as saved ('' when it is not set; a value that is not text, such as a number, as its JSON,
   so it is reported as mistyped rather than read as not set). */
function plan_loader_first_close_raw(): string
{
    $value = function_exists('setting') ? setting('plan.first_close', null) : null;
    if ($value === null) return '';
    return is_string($value) ? $value : (string)json_encode($value, PLAN_LOADER_JSON);
}

/* The first close the plan works out: the setting plan.first_close, when it is a weekly close time; else null. */
function plan_loader_first_close(array $rules): ?string
{
    $value = plan_loader_first_close_raw();
    if (!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $value)) return null;
    try {
        $ts = plan_engine_ts($value);
    } catch (Throwable $e) {
        return null;
    }
    return plan_engine_close_of(plan_engine_utc($ts - 1), $rules) === $value ? $value : null;
}

/* Brand Partners who signed up before $beforeUtc and are not in the partner facts yet (job 47 has not caught up with
   them): counted as step 3 counts partners, one per member ID. */
function plan_loader_facts_missing(mysqli $db, string $beforeUtc): int
{
    return (int)plan_loader_rows($db, "SELECT COUNT(DISTINCT UPPER(TRIM(p.legacy_distributor_id))) n FROM m_people p
        WHERE p.account_kind='distributor' AND TRIM(p.legacy_distributor_id)<>'' AND p.created_at<?
          AND NOT EXISTS (SELECT 1 FROM m_partner_facts f WHERE f.member_id=TRIM(p.legacy_distributor_id))", 's', [$beforeUtc])[0]['n'];
}

/*
 * Everything about the partners the loader needs, read once per run:
 *   partners  [member id => [join_at, signup_at, bought_before, title, country_on, active, site_first_pack_at, email,
 *             bought_ref, site_ref]] (country_on: their country runs the program and they are active and may earn;
 *             bought_ref, site_ref: the orders bought_before and site_first_pack_at rest on, '' when none)
 *   canon     [KEY => member id] for every partner
 *   enroller  [member id => member id], parent [member id => [member id, left|right]]
 *   joinNotes [member id => [note, ...]] why a partner joins as they do (a link or slot that does not count, a pack
 *             bought before the plan refunded): said in the week they join
 *   members   [KEY => true] every member ID of any kind (a partner or a customer account)
 *   sponsorOf [KEY => sponsor member id] every active sponsor row (customers too)
 *   byEmail   [email => [member id, ...]] partners by their email
 */
function plan_loader_world(mysqli $db, string $firstClose, array $rules, ?string $asOf = null): array
{
    $firstOpen = plan_engine_utc(plan_engine_ts($firstClose) - 7 * 86400);
    $w = ['partners' => [], 'canon' => [], 'enroller' => [], 'parent' => [], 'members' => [], 'sponsorOf' => [], 'byEmail' => [], 'joinNotes' => []];
    $titles = [];
    if (plan_loader_rows($db, "SELECT COUNT(*) n FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='m_rank_status'")[0]['n'] > 0) {
        foreach (plan_loader_rows($db, 'SELECT participant_id, legacy_title_rank FROM m_rank_status WHERE legacy_title_rank>0') as $r) {
            $titles[plan_loader_key((string)$r['participant_id'])] = max(0, min(8, (int)$r['legacy_title_rank']));
        }
    }
    $rows = plan_loader_rows($db, "SELECT f.member_id, f.origin, f.signed_up_on, f.signed_up_at, f.first_pack_where, f.first_pack_at, f.first_pack_ref,
            f.site_first_pack_at, f.site_first_pack_ref,
            LOWER(TRIM(p.canonical_email)) email, p.status, p.commission_eligible, COALESCE(mp.country_code,'') country
        FROM m_partner_facts f
        LEFT JOIN m_people p ON p.id=f.person_id
        LEFT JOIN m_member_profiles mp ON mp.member_id=f.member_id
        ORDER BY f.member_id");
    $countryOn = [];
    foreach ($rows as $r) {
        $id = trim((string)$r['member_id']);
        $key = plan_loader_key($id);
        if ($id === '' || isset($w['canon'][$key]) || str_contains($id, '|')) continue;
        $w['canon'][$key] = $id;
        $signup = trim((string)$r['signed_up_at']) !== '' ? (string)$r['signed_up_at'] : plan_loader_lagos_midnight((string)$r['signed_up_on'], $rules);
        $where = (string)($r['first_pack_where'] ?? '');
        $bought = $where === 'old' || $where === 'old_mark'
            || ($where === 'new' && trim((string)$r['first_pack_at']) !== '' && plan_engine_ts((string)$r['first_pack_at']) < plan_engine_ts($firstOpen));
        $code = strtoupper(trim((string)$r['country']));
        if (!array_key_exists($code, $countryOn)) $countryOn[$code] = $code !== '' && function_exists('country_mlm') && country_mlm($code);
        $status = $r['status'] === null ? 'active' : strtolower(trim((string)$r['status']));
        $active = $status === 'active' && ($r['commission_eligible'] === null || (int)$r['commission_eligible'] === 1);
        $site = trim((string)($r['site_first_pack_at'] ?? ''));
        $boughtRef = $bought && $where === 'new' ? trim((string)($r['first_pack_ref'] ?? '')) : '';
        $w['partners'][$id] = [
            'join_at' => (string)$r['origin'] === 'old' ? $firstOpen : $signup,
            'signup_at' => $signup,
            'bought_before' => $bought,
            'title' => $titles[$key] ?? 0,
            'country_on' => $countryOn[$code] && $active,
            'active' => $active,
            'site_first_pack_at' => $site !== '' ? $site : null,
            'email' => (string)$r['email'],
            'bought_ref' => $boughtRef,
            'site_ref' => $site !== '' ? trim((string)($r['site_first_pack_ref'] ?? '')) : '',
        ];
        if ((string)$r['email'] !== '') $w['byEmail'][(string)$r['email']][] = $id;
    }
    foreach (plan_loader_rows($db, "SELECT DISTINCT legacy_distributor_id id FROM m_people WHERE legacy_distributor_id<>''") as $r) {
        $w['members'][plan_loader_key((string)$r['id'])] = true;
    }
    /* the partner facts (job 47) keep naming a pack refunded in full until they are next worked out, and for good when
       the shop keeps the shipping (the order stays partially_refunded). A pack bought before the plan and refunded in
       full within its 30 days by now gives nothing: the partner rests on their next pack that stands. A site pack paid
       in the plan is one of the plan's own orders, and its refund is the week's (plan_loader_order_facts) */
    $asOf ??= gmdate('Y-m-d H:i:s');
    $openTs = plan_engine_ts($firstOpen);
    $preSite = static fn (array $p): bool => $p['site_ref'] !== '' && plan_engine_ts((string)$p['site_first_pack_at']) < $openTs;
    $basis = [];
    foreach ($w['partners'] as $p) {
        if ($p['bought_ref'] !== '') $basis[] = $p['bought_ref'];
        if ($preSite($p)) $basis[] = $p['site_ref'];
    }
    $gone = plan_loader_refunded_in_full($db, $basis, $asOf);
    $hit = [];
    foreach ($w['partners'] as $id => $p) {
        if (($p['bought_ref'] !== '' && isset($gone[$p['bought_ref']])) || ($preSite($p) && isset($gone[$p['site_ref']]))) $hit[] = (string)$id;
    }
    $standing = $hit ? plan_loader_standing_packs($db, $w, $hit, $asOf) : [];
    foreach ($hit as $id) {
        $p = $w['partners'][$id];
        $next = $standing[$id] ?? null;
        $nextBefore = $next !== null && plan_engine_ts($next['at']) < $openTs;
        $site = $next !== null ? ['site_first_pack_at' => $next['at'], 'site_ref' => $next['ref']] : ['site_first_pack_at' => null, 'site_ref' => ''];
        $stands = $nextBefore ? "; their pack {$next['ref']} stands" : '';
        if ($p['bought_ref'] !== '' && isset($gone[$p['bought_ref']])) {
            $w['joinNotes'][$id][] = "{$id}'s pack {$p['bought_ref']}, bought before the plan, was refunded within ".PLAN_LOADER_REFUND_DAYS.' days'.$stands.': '
                .($nextBefore ? 'joined as bought on another pack' : 'joined as not bought');
            $w['partners'][$id] = ['bought_before' => $nextBefore, 'bought_ref' => $nextBefore ? $next['ref'] : ''] + $site + $p;
        } else {
            $w['joinNotes'][$id][] = "{$id}'s first site pack {$p['site_ref']}, bought before the plan, was refunded within ".PLAN_LOADER_REFUND_DAYS.' days'.$stands.': '
                .($nextBefore ? 'joined with Superstar from another site pack' : 'joined with Superstar from their first pack in the plan');
            $w['partners'][$id] = $site + $p;
        }
    }
    /* one row per member in each tree (unique keys), and only an active one is a link: the shop's pay (comp2_network) and
       placement (network.php) read no other, so an inactive member's slot is free to the next placement there */
    foreach (plan_loader_rows($db, 'SELECT member_id, sponsor_id, relationship_status FROM m_sponsor_relationships ORDER BY id') as $r) {
        $m = plan_loader_key((string)$r['member_id']);
        $s = plan_loader_key((string)$r['sponsor_id']);
        if ($m === '' || $s === '' || $m === $s) continue;
        if (strtolower(trim((string)$r['relationship_status'])) !== 'active') {
            if (isset($w['canon'][$m], $w['canon'][$s])) $w['joinNotes'][$w['canon'][$m]][] = "{$w['canon'][$m]}'s link to their sponsor {$w['canon'][$s]} is inactive in the shop: joined with no enroller";
            continue;
        }
        $w['sponsorOf'][$m] = $s;
        if (isset($w['canon'][$m], $w['canon'][$s])) $w['enroller'][$w['canon'][$m]] = $w['canon'][$s];
    }
    $taken = [];
    foreach (plan_loader_rows($db, 'SELECT member_id, parent_id, leg, position_status FROM m_binary_positions ORDER BY id') as $r) {
        $m = plan_loader_key((string)$r['member_id']);
        $par = plan_loader_key((string)$r['parent_id']);
        if (!isset($w['canon'][$m], $w['canon'][$par]) || $m === $par) continue;
        $id = $w['canon'][$m];
        if (isset($w['parent'][$id])) continue;
        if (strtolower(trim((string)$r['position_status'])) !== 'active') {
            $w['joinNotes'][$id][] = "{$id}'s placement under {$w['canon'][$par]} is inactive in the shop: joined with no parent";
            continue;
        }
        $side = ['L' => 'left', 'R' => 'right'][strtoupper(trim((string)$r['leg']))] ?? null;
        if ($side === null) {
            $w['joinNotes'][$id][] = "{$id} is placed under {$w['canon'][$par]} on no left or right side: joined with no parent";
            continue;
        }
        $slot = $w['canon'][$par].'|'.$side;
        if (isset($taken[$slot])) { $w['joinNotes'][$id][] = "{$id} is placed on {$w['canon'][$par]}'s {$side} side, which {$taken[$slot]} already holds: joined with no parent"; continue; }
        $taken[$slot] = $id;
        $w['parent'][$id] = [$w['canon'][$par], $side];
    }
    return $w;
}

/* Of these orders, the ones refunded in full within the 30 days (from delivery, else shipping, else payment, as the
   stamps stand) by $asOf: [ref => true]. The rule an order of a week is taken out by (plan_loader_order_facts). */
function plan_loader_refunded_in_full(mysqli $db, array $refs, string $asOf): array
{
    $refs = array_values(array_unique(array_filter(array_map('strval', $refs), static fn ($r) => $r !== '')));
    if (!$refs) return [];
    $asOfTs = plan_engine_ts($asOf);
    $sum = [];
    $full = [];
    $base = [];
    foreach (plan_loader_in($db, "SELECT o.ref, o.paid_at, o.shipped_at, o.delivered_at, o.commissionable_subtotal, a.kind, a.amount, a.created_at
        FROM m_orders o JOIN m_payment_adjustments a ON a.order_ref=o.ref
        WHERE a.kind IN ('refund_full','refund_partial') AND o.paid_at IS NOT NULL AND o.ref IN (?) ORDER BY a.created_at, a.id", $refs) as $r) {
        $ref = (string)$r['ref'];
        $at = plan_engine_ts((string)$r['created_at']);
        $baseAt = trim((string)($r['delivered_at'] ?: ($r['shipped_at'] ?: $r['paid_at'])));
        if ($at > $asOfTs || $at > plan_engine_ts($baseAt) + PLAN_LOADER_REFUND_DAYS * 86400) continue;
        $sum[$ref] = ($sum[$ref] ?? 0) + plan_loader_hundredths((string)$r['amount']);
        if ((string)$r['kind'] === 'refund_full') $full[$ref] = true;
        $base[$ref] = plan_loader_hundredths((string)$r['commissionable_subtotal']);
    }
    $out = [];
    foreach ($sum as $ref => $cents) if (isset($full[$ref]) || ($cents > 0 && $cents >= $base[$ref])) $out[(string)$ref] = true;
    return $out;
}

/* These partners' first pack that stands by $asOf: [member id => ['ref' => order ref, 'at' => paid]], a partner with
   none left out. Found as the partner facts find a first pack (partner_facts_refresh: paid and not fully refunded, the
   earliest on their member ID, or a shopper's on their email when the order carries no ID or an ID that is nobody's,
   whichever was paid first), paid by $asOf, less the packs refunded in full within their 30 days by then
   (plan_loader_refunded_in_full). */
function plan_loader_standing_packs(mysqli $db, array $w, array $ids, string $asOf): array
{
    $byKey = [];
    $byEmail = [];
    foreach ($ids as $id) {
        $id = (string)$id;
        $byKey[plan_loader_key($id)] = $id;
        $email = (string)($w['partners'][$id]['email'] ?? '');
        if ($email !== '') $byEmail[$email][] = $id;
    }
    $own = [];
    $shopper = [];
    $refs = [];
    foreach (plan_loader_rows($db, "SELECT o.user_id, LOWER(o.email) email, o.ref, COALESCE(o.paid_at, o.created_at) paid FROM m_orders o
        WHERE o.payment_status IN ('captured','partially_refunded') AND COALESCE(o.paid_at, o.created_at)<=?
          AND EXISTS (SELECT 1 FROM m_order_items i WHERE i.order_id=o.id AND i.is_pack=1)
        ORDER BY paid, o.id", 's', [$asOf]) as $r) {
        $pack = ['ref' => (string)$r['ref'], 'at' => (string)$r['paid']];
        $key = plan_loader_key((string)$r['user_id']);
        if (isset($byKey[$key])) { $own[$byKey[$key]][] = $pack; $refs[] = $pack['ref']; }
        if ((string)$r['email'] !== '' && ($key === '' || !isset($w['members'][$key]))) {
            foreach ($byEmail[(string)$r['email']] ?? [] as $id) { $shopper[$id][] = $pack; $refs[] = $pack['ref']; }
        }
    }
    $gone = plan_loader_refunded_in_full($db, $refs, $asOf);
    $first = static function (array $packs) use ($gone): ?array {
        foreach ($packs as $pack) if (!isset($gone[$pack['ref']])) return $pack;
        return null;
    };
    $out = [];
    foreach ($ids as $id) {
        $id = (string)$id;
        $mine = $first($own[$id] ?? []);
        $theirs = $first($shopper[$id] ?? []);
        if ($theirs !== null && ($mine === null || strcmp($theirs['at'], $mine['at']) < 0)) $mine = $theirs;
        if ($mine !== null) $out[$id] = $mine;
    }
    return $out;
}

/* What a partner's purchases before the plan give their join: bought_before (with the order it rests on), and when
   Superstar starts (first_site_pack_at with its order, or first_site_pack_next); or, for one who has not bought and
   signed up before the plan, 28 days from the start. $p: the partner in plan_loader_world (null: not in it). */
function plan_loader_bought_fields(?array $p, string $firstOpen, string $signupAt): array
{
    $row = [];
    if ($p !== null && $p['bought_before']) {
        $row['bought_before'] = true;
        if ($p['bought_ref'] !== '') $row['bought_before_ref'] = $p['bought_ref'];
        /* a site pack inside the plan is one of the plan's own orders: the first one it counts as a pack sets Superstar */
        if ($p['site_first_pack_at'] !== null && plan_engine_ts($p['site_first_pack_at']) < plan_engine_ts($firstOpen)) {
            $row['first_site_pack_at'] = $p['site_first_pack_at'];
            if ($p['site_ref'] !== '') $row['first_site_pack_ref'] = $p['site_ref'];
        } else {
            $row['first_site_pack_next'] = true;
        }
    } elseif (plan_engine_ts($signupAt) < plan_engine_ts($firstOpen)) {
        $row['hold_from'] = $firstOpen;
    }
    return $row;
}

/* The partners who joined in a stored week, joined again as they joined, but for what a pack bought before the plan gave
   them once that pack is refunded in full within its 30 days ($gone): read afresh as plan_loader_world reads them today
   (their next pack that stands, if any), so a first pack in the plan counts as a pack and Superstar starts from a pack
   that stands. Returns [rows, notes]. */
function plan_loader_frozen_bought(array $w, array $rows, array $gone, string $firstClose): array
{
    $firstOpen = plan_engine_utc(plan_engine_ts($firstClose) - 7 * 86400);
    $notes = [];
    foreach ($rows as $k => $row) {
        $id = (string)$row['id'];
        $b = (string)($row['bought_before_ref'] ?? '');
        $s = (string)($row['first_site_pack_ref'] ?? '');
        $lostBought = $b !== '' && isset($gone[$b]);
        if (!$lostBought && !($s !== '' && isset($gone[$s]))) continue;
        $fresh = plan_loader_bought_fields($w['partners'][$id] ?? null, $firstOpen, (string)$row['signup_at']);
        if ($lostBought) {
            $title = $row['title'] ?? null;
            unset($row['bought_before'], $row['bought_before_ref'], $row['first_site_pack_at'], $row['first_site_pack_ref'], $row['first_site_pack_next'], $row['hold_from'], $row['title']);
            $row += $fresh;
            if ($title !== null) $row['title'] = $title;
            $other = empty($row['bought_before']) ? '' : (string)($row['bought_before_ref'] ?? '');
            $notes[] = "{$id}'s pack {$b}, bought before the plan, was refunded within ".PLAN_LOADER_REFUND_DAYS.' days'.($other !== '' ? "; their pack {$other} stands" : '').': '
                .(empty($row['bought_before']) ? 'joined as not bought' : 'joined as bought on another pack');
        } else {
            unset($row['first_site_pack_at'], $row['first_site_pack_ref'], $row['first_site_pack_next']);
            $site = isset($fresh['first_site_pack_at']) ? ['first_site_pack_at' => $fresh['first_site_pack_at']] + (isset($fresh['first_site_pack_ref']) ? ['first_site_pack_ref' => $fresh['first_site_pack_ref']] : []) : ['first_site_pack_next' => true];
            $title = $row['title'] ?? null;
            unset($row['title']);
            $row += $site;
            if ($title !== null) $row['title'] = $title;
            $other = (string)($site['first_site_pack_ref'] ?? '');
            $notes[] = "{$id}'s first site pack {$s}, bought before the plan, was refunded within ".PLAN_LOADER_REFUND_DAYS.' days'.($other !== '' ? "; their pack {$other} stands" : '').': '
                .(isset($site['first_site_pack_at']) ? 'joined with Superstar from another site pack' : 'joined with Superstar from their first pack in the plan');
        }
        $rows[$k] = $row;
    }
    return ['rows' => array_values($rows), 'notes' => $notes];
}

/* The partners an email belongs to who had signed up by $atTs (any time when null). One active partner is chosen over
   inactive duplicates on the same email (the shop allows one active Brand Partner per email). */
function plan_loader_email_partners(array $w, string $email, ?int $atTs): array
{
    $on = [];
    foreach ($w['byEmail'][$email] ?? [] as $id) {
        if ($atTs === null || plan_engine_ts($w['partners'][$id]['signup_at']) <= $atTs) $on[] = $id;
    }
    if (count($on) > 1) {
        $active = array_values(array_filter($on, static fn ($id) => $w['partners'][$id]['active']));
        if (count($active) === 1) return $active;
    }
    return $on;
}

/* The partner a buyer ID and email belong to (at $atTs: an email counts only for a partner who had signed up by then),
   or null when the buyer is a customer. */
function plan_loader_partner_of(array $w, string $userId, string $email, ?int $atTs = null): ?string
{
    $key = plan_loader_key($userId);
    if ($key !== '' && isset($w['canon'][$key])) return $w['canon'][$key];
    if ($key !== '' && isset($w['members'][$key])) return null;          // a customer's own account
    $on = plan_loader_email_partners($w, $email, $atTs);
    return count($on) === 1 ? $on[0] : null;
}

/*
 * The partners who join at this close (keyed arrays for plan_engine_close(), enroller and parent first), the switches of
 * those already in, and notes. $need: partner IDs that must be in by this close (buyers of the week's orders, partners
 * with a proof waiting). $frozen: when a stored week is worked out again, the partners who joined in it, as they joined
 * (they join again exactly so; only a partner an order now needs is added from today's records, and the switches are
 * the caller's).
 */
function plan_loader_partners(array $w, array $state, string $closeAt, array $need, string $firstClose, ?array $frozen = null): array
{
    $closeTs = plan_engine_ts($closeAt);
    $firstOpen = plan_engine_utc(plan_engine_ts($firstClose) - 7 * 86400);
    $out = [];
    $notes = [];
    $done = [];
    $given = [];                       // slots given out at this close: "parent|side" => id
    foreach ($frozen ?? [] as $row) {
        $id = (string)$row['id'];
        if (isset($state['p'][$id]) || isset($done[$id])) continue;
        $e = isset($row['enroller']) ? (string)$row['enroller'] : null;
        if ($e !== null && !isset($state['p'][$e]) && !isset($done[$e])) {
            $notes[] = "{$id}'s enroller {$e} is not in the plan's tree: joined with no enroller";
            $row['enroller'] = null;
        }
        $par = isset($row['parent']) ? (string)$row['parent'] : null;
        if ($par !== null) {
            $slot = $par.'|'.(string)$row['side'];
            $holder = $state['slot'][$slot] ?? $given[$slot] ?? null;
            if ((!isset($state['p'][$par]) && !isset($done[$par])) || $holder !== null) {
                $notes[] = "{$id} was placed on {$par}'s {$row['side']} side, which is not free in the plan's tree: joined with no parent";
                $row['parent'] = null;
                $row['side'] = null;
            } else {
                $given[$slot] = $id;
            }
        }
        $out[] = $row;
        $done[$id] = true;
    }

    $want = [];
    if ($frozen === null) {
        foreach ($w['partners'] as $id => $p) {
            if (!isset($state['p'][$id]) && plan_engine_ts($p['join_at']) < $closeTs) $want[(string)$id] = true;
        }
    }
    foreach ($need as $id) {
        $id = (string)$id;
        if (!isset($state['p'][$id]) && !isset($done[$id])) $want[$id] = true;
    }
    /* anyone above a joining partner joins with them */
    $queue = array_map('strval', array_keys($want));
    while ($queue) {
        $id = array_pop($queue);
        if (!isset($w['partners'][$id])) throw new RuntimeException("{$id} is not in the partner facts");
        foreach ([$w['enroller'][$id] ?? null, $w['parent'][$id][0] ?? null] as $up) {
            if ($up !== null && !isset($state['p'][$up]) && !isset($done[$up]) && !isset($want[$up])) { $want[$up] = true; $queue[] = $up; }
        }
    }
    $visiting = [];
    $drop = [];
    $add = static function (string $id) use (&$add, &$out, &$done, &$visiting, &$drop, &$given, &$notes, $w, $state, $firstOpen, $closeTs): void {
        if (isset($done[$id]) || isset($state['p'][$id])) return;
        $visiting[$id] = true;
        foreach (['enroller' => $w['enroller'][$id] ?? null, 'parent' => $w['parent'][$id][0] ?? null] as $link => $up) {
            if ($up === null) continue;
            if (isset($visiting[$up])) {
                $drop[$id][$link] = true;
                $notes[] = "{$id}'s {$link} {$up} sits under {$id} in the other tree: joined with no {$link}";
                continue;
            }
            $add($up);
        }
        unset($visiting[$id]);
        $p = $w['partners'][$id];
        $e = empty($drop[$id]['enroller']) ? ($w['enroller'][$id] ?? null) : null;
        $par = empty($drop[$id]['parent']) ? ($w['parent'][$id][0] ?? null) : null;
        $side = $par !== null ? $w['parent'][$id][1] : null;
        if ($par !== null) {
            $slot = $par.'|'.$side;
            $holder = $state['slot'][$slot] ?? $given[$slot] ?? null;
            if ($holder !== null) {
                $notes[] = "{$id} is placed on {$par}'s {$side} side, which {$holder} holds in the plan's tree: joined with no parent";
                $par = null;
                $side = null;
            } else {
                $given[$slot] = $id;
            }
        }
        $row = ['id' => $id, 'enroller' => $e, 'parent' => $par, 'side' => $side, 'country_on' => $p['country_on'], 'signup_at' => $p['signup_at']];
        foreach ($w['joinNotes'][$id] ?? [] as $n) $notes[] = $n;
        $row += plan_loader_bought_fields($p, $firstOpen, (string)$p['signup_at']);
        if ($p['title'] > 0) $row['title'] = $p['title'];
        $out[] = $row;
        $done[$id] = true;
    };
    $ids = array_map('strval', array_keys($want));
    sort($ids, SORT_STRING);
    foreach ($ids as $id) $add($id);
    $country = [];
    if ($frozen === null) {
        foreach ($state['p'] as $id => $p) {
            $id = (string)$id;
            if (isset($w['partners'][$id]) && (bool)$p['on'] !== $w['partners'][$id]['country_on']) $country[$id] = $w['partners'][$id]['country_on'];
        }
    }
    return ['partners' => $out, 'country' => $country, 'notes' => $notes];
}

/* Points kept to 2 decimals, rounded down, as the text the engine reads ('' for none). */
function plan_loader_points_text(string $bv, int $keepNum = 1, int $keepDen = 1): string
{
    if (!preg_match('/^(\d+)(?:\.(\d+))?$/', trim($bv), $m)) return '';
    $hundredths = (int)$m[1] * 100 + (int)substr(str_pad($m[2] ?? '', 2, '0'), 0, 2);
    $hundredths = intdiv($hundredths * $keepNum, $keepDen);
    if ($hundredths <= 0) return '';
    return intdiv($hundredths, 100).'.'.str_pad((string)($hundredths % 100), 2, '0', STR_PAD_LEFT);
}

/* The least price in cents the engine accepts for these points (thousandths): the floor per point, rounded up, exactly as
   plan_engine_close() checks it (price * 1000 * den >= points * 100 * num). */
function plan_loader_floor_cents(int $pointsMilli, int $num, int $den): int
{
    return intdiv($pointsMilli * 100 * $num + 1000 * $den - 1, 1000 * $den);
}

/* A decimal amount as whole hundredths (cents), exactly ('12.345' keeps 12.34; amounts are stored with 2 decimals). */
function plan_loader_hundredths(string $amount): int
{
    if (!preg_match('/^(-?)(\d+)(?:\.(\d+))?$/', trim($amount), $m)) return 0;
    $v = (int)$m[2] * 100 + (int)substr(str_pad($m[3] ?? '', 2, '0'), 0, 2);
    return $m[1] === '-' ? -$v : $v;
}

/*
 * The facts of the orders whose time falls in the week [open, close), as the records stood at $asOf (the time of the
 * run: a payment or a refund recorded later is not seen yet), before anyone is matched to them. Returns
 * ['orders' => [[ref, at, paid, user_id, email, owner, activated, lines => [[line, pack, sold, points, usd]]], ...] in
 * the order they are worked out, 'skipped' => lines left out (refunded, under the floor), 'digest' => their fingerprint].
 */
function plan_loader_order_facts(mysqli $db, string $closeAt, string $firstClose, array $rules, string $asOf): array
{
    $closeTs = plan_engine_ts($closeAt);
    $openTs = $closeTs - 7 * 86400;
    $firstOpenTs = plan_engine_ts($firstClose) - 7 * 86400;
    $open = plan_engine_utc($openTs);
    $until = plan_engine_utc($closeTs + (PLAN_LOADER_LATE_SMARTSHIP_DAYS + 1) * 86400);
    $lines = plan_loader_rows($db, "SELECT o.id order_id, o.ref, o.user_id, LOWER(TRIM(o.email)) email, o.compensation_sponsor_id,
            o.paid_at, o.delivered_at, o.shipped_at, o.commissionable_subtotal, o.sales_rate,
            i.id line_id, i.is_pack, i.line_bv, i.net_line_sales
        FROM m_orders o JOIN m_order_items i ON i.order_id=o.id
        WHERE o.paid_at>=? AND o.paid_at<? AND o.paid_at<=? AND o.payment_status IN (".plan_loader_paid_sql().") AND i.line_bv>0
        ORDER BY o.paid_at, o.ref, i.id", 'sss', [$open, $until, $asOf]);
    $refs = array_values(array_unique(array_map(static fn ($l) => (string)$l['ref'], $lines)));
    $due = [];
    if ($refs && plan_loader_rows($db, "SELECT COUNT(*) n FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='m_smartship_runs' AND column_name='due_date'")[0]['n'] > 0) {
        foreach (plan_loader_in($db, "SELECT order_ref, MIN(due_date) due FROM m_smartship_runs WHERE due_date IS NOT NULL AND order_ref IN (?) GROUP BY order_ref", $refs) as $r) {
            $due[(string)$r['order_ref']] = (string)$r['due'];
        }
    }
    $refunds = [];
    foreach ($refs ? plan_loader_in($db, "SELECT order_ref, kind, amount, created_at FROM m_payment_adjustments WHERE kind IN ('refund_full','refund_partial') AND order_ref IN (?) ORDER BY created_at, id", $refs) : [] as $r) {
        if (plan_engine_ts((string)$r['created_at']) <= plan_engine_ts($asOf)) $refunds[(string)$r['order_ref']][] = $r;
    }
    $proofs = plan_loader_applied_proofs($db, $refs);

    /* the time each order counts at */
    $orders = [];
    foreach ($lines as $l) {
        $ref = (string)$l['ref'];
        if (!isset($orders[$ref])) {
            $paidTs = plan_engine_ts((string)$l['paid_at']);
            $at = $paidTs;
            if (isset($due[$ref])) {
                $dueTs = plan_engine_ts(plan_loader_lagos_midnight($due[$ref], $rules));
                $lastTs = $dueTs + (PLAN_LOADER_LATE_SMARTSHIP_DAYS + 1) * 86400;
                if ($paidTs > $dueTs && $paidTs < $lastTs && $dueTs >= $firstOpenTs) $at = $dueTs;
            }
            $orders[$ref] = ['at' => $at, 'paid' => $paidTs, 'row' => $l, 'lines' => []];
        }
        $orders[$ref]['lines'][] = $l;
    }
    $orders = array_filter($orders, static fn ($o) => $o['at'] >= $openTs && $o['at'] < $closeTs);
    uasort($orders, static fn ($a, $b) => [$a['at'], (string)$a['row']['ref']] <=> [$b['at'], (string)$b['row']['ref']]);

    [$sfN, $sfD] = $rules['sales_floor_per_point'];
    $out = [];
    $skipped = [];
    foreach ($orders as $ref => $o) {
        $row = $o['row'];
        $ref = (string)$ref;
        /* refunds within the promise */
        $baseAt = trim((string)($row['delivered_at'] ?: ($row['shipped_at'] ?: $row['paid_at'])));
        $deadline = plan_engine_ts($baseAt) + PLAN_LOADER_REFUND_DAYS * 86400;
        $refunded = 0;
        $full = false;
        foreach ($refunds[$ref] ?? [] as $r) {
            if (plan_engine_ts((string)$r['created_at']) > $deadline) continue;
            $refunded += plan_loader_hundredths((string)$r['amount']);
            if ((string)$r['kind'] === 'refund_full') $full = true;
        }
        $base = plan_loader_hundredths((string)$row['commissionable_subtotal']);
        if ($full || ($refunded > 0 && $refunded >= $base)) {
            $skipped[] = ['ref' => $ref, 'why' => 'refunded within '.PLAN_LOADER_REFUND_DAYS.' days'];
            continue;
        }
        $keepNum = $base > 0 ? $base - $refunded : 1;
        $keepDen = $base > 0 ? $base : 1;
        $kept = [];
        $listed = count($skipped);
        $hadPoints = false;
        foreach ($o['lines'] as $l) {
            $sold = plan_loader_points_text((string)$l['line_bv']);
            if ($sold !== '') $hadPoints = true;
            $pts = plan_loader_points_text((string)$l['line_bv'], $keepNum, $keepDen);
            if ($pts === '') continue;
            $rate = (float)$l['sales_rate'] > 0 ? (string)$l['sales_rate'] : '1';
            $netCents = plan_loader_hundredths((string)$l['net_line_sales']);
            /* the floor is judged on the line as it was sold */
            $soldUsd = (int)round($netCents / (float)$rate);
            if ($soldUsd < plan_loader_floor_cents(plan_engine_points($sold), $sfN, $sfD)) {
                $skipped[] = ['ref' => $ref, 'why' => '$'.plan_engine_money($soldUsd).' for '.$sold.' points is under $30 a bottle'];
                continue;
            }
            $usdCents = (int)round(($netCents * $keepNum / $keepDen) / (float)$rate);
            $floor = plan_loader_floor_cents(plan_engine_points($pts), $sfN, $sfD);
            if ($usdCents === $floor - 1 && $keepNum !== $keepDen) $usdCents = $floor;   // the kept share of a line sold at the floor, rounded: never a cent more
            if ($usdCents < $floor) {
                $skipped[] = ['ref' => $ref, 'why' => '$'.plan_engine_money($usdCents).' for '.$pts.' points is under $30 a bottle'];
                continue;
            }
            $kept[] = ['line' => (int)$l['line_id'], 'pack' => (int)$l['is_pack'] === 1, 'sold' => $sold, 'points' => $pts, 'usd' => $usdCents];
        }
        if (!$kept) {
            /* less than a hundredth of a point on every line, by a refund within the 30 days or as sold: listed, never lost */
            if (count($skipped) === $listed) {
                $skipped[] = ['ref' => $ref, 'why' => $hadPoints ? 'refunded within '.PLAN_LOADER_REFUND_DAYS.' days down to no points' : 'under a hundredth of a point on every line'];
            }
            continue;
        }
        $out[] = ['ref' => $ref, 'at' => $o['at'], 'paid' => $o['paid'], 'user_id' => trim((string)$row['user_id']), 'email' => (string)$row['email'],
            'owner' => trim((string)$row['compensation_sponsor_id']),
            'activated' => isset($proofs[$ref]) && $proofs[$ref] < $o['paid'] ? plan_engine_utc($proofs[$ref]) : null,
            'lines' => $kept];
    }
    /* the fingerprint covers what can change a stored week: times, refund shares, prices, proofs; not who is matched */
    $print = array_map(static fn ($o) => [$o['ref'], $o['at'], $o['activated'], $o['lines']], $out);
    return ['orders' => $out, 'skipped' => $skipped, 'digest' => hash('sha256', json_encode([$print, $skipped], PLAN_LOADER_JSON))];
}

/* Who an order is matched to: ['partner' => id], ['behind' => id, 'customer' => key] or ['skip' => why]. */
function plan_loader_resolve(array $w, array $o): array
{
    $partner = plan_loader_partner_of($w, (string)$o['user_id'], (string)$o['email'], (int)$o['paid']);
    if ($partner !== null) return ['partner' => $partner];
    $email = (string)$o['email'];
    $key = plan_loader_key((string)$o['user_id']);
    if (($key === '' || !isset($w['members'][$key])) && $email !== '') {
        $n = count(plan_loader_email_partners($w, $email, (int)$o['paid']));
        if ($n > 1) return ['skip' => "the email belongs to {$n} partners"];
    }
    $owner = plan_loader_key((string)$o['owner']);
    $participant = $key !== '' ? $key : ($email !== '' ? 'EMAIL-'.strtoupper(substr(hash('sha256', $email), 0, 32)) : '');
    if ($owner === '' || !isset($w['canon'][$owner])) $owner = $w['sponsorOf'][$participant] ?? '';
    if ($owner === '' || !isset($w['canon'][$owner])) return ['skip' => 'a customer order with no partner behind it'];
    return ['behind' => $w['canon'][$owner], 'customer' => $email !== '' ? 'C'.substr(hash('sha256', $email), 0, 32) : 'U'.$participant];
}

/*
 * The week's orders for the engine, from their facts. $state: the engine state before this close (who has bought).
 * $frozen: [ref => match] kept from a stored week worked out again; $frozenRows: [id => partner row] of the partners who
 * joined in it (for who had bought before). Returns ['orders', 'skipped', 'notes', 'buyers' => [partner ids]].
 */
function plan_loader_classify(array $facts, array $w, array $state, array $rules, array $frozen = [], array $frozenRows = []): array
{
    $firstOnly = array_map(static fn ($x): string => plan_loader_points_text((string)$x), $rules['first_pack_only_points'] ?? []);
    $bought = $state['bought'];
    $out = [];
    $skipped = [];
    $notes = [];
    $buyers = [];
    foreach ($facts['orders'] as $o) {
        $ref = (string)$o['ref'];
        $match = $frozen[$ref] ?? plan_loader_resolve($w, $o);
        if (isset($match['skip'])) {
            $skipped[] = ['ref' => $ref, 'why' => (string)$match['skip']];
            continue;
        }
        if (!isset($match['partner'])) {
            /* a customer order is one order, all its lines together (each line is at or over the floor, so is the sum) */
            $usd = 0;
            $hundredths = 0;
            foreach ($o['lines'] as $l) {
                $usd += (int)$l['usd'];
                $hundredths += plan_loader_hundredths((string)$l['points']);
            }
            $out[] = ['ref' => $ref, 'price' => plan_engine_money($usd), 'points' => intdiv($hundredths, 100).'.'.str_pad((string)($hundredths % 100), 2, '0', STR_PAD_LEFT),
                'paid_at' => plan_engine_utc((int)$o['at']), 'kind' => 'customer', 'buyer' => (string)$match['behind'], 'customer' => (string)$match['customer']];
            $buyers[(string)$match['behind']] = true;
            continue;
        }
        $p = (string)$match['partner'];
        /* bought before the plan: for a partner already in the plan, its own record ($bought) says it all; the flag is
           read only for a partner joining at this close (as stored, when the week is worked out again) */
        $before = isset($state['p'][$p]) ? false
            : (isset($frozenRows[$p]) ? !empty($frozenRows[$p]['bought_before']) : !empty($w['partners'][$p]['bought_before']));
        foreach ($o['lines'] as $l) {
            $order = ['ref' => $ref, 'price' => plan_engine_money((int)$l['usd']), 'points' => (string)$l['points'], 'paid_at' => plan_engine_utc((int)$o['at'])];
            $kind = $l['pack'] ? 'pack' : 'reorder';
            if ($kind === 'pack' && (isset($bought[$p]) || $before) && in_array((string)$l['sold'], $firstOnly, true)) {
                $kind = 'reorder';
                $notes[] = "order {$ref}: a Starter or Personal from {$p}, who has bought a pack, counted as a reorder";
            }
            if ($kind === 'pack') {
                $bought[$p] = true;
                if ($o['activated'] !== null) $order['activated_at'] = (string)$o['activated'];
                if ((string)$l['sold'] !== (string)$l['points']) $order['sold_points'] = (string)$l['sold'];
            }
            $out[] = $order + ['kind' => $kind, 'buyer' => $p];
        }
        $buyers[$p] = true;
    }
    return ['orders' => $out, 'skipped' => $skipped, 'notes' => $notes, 'buyers' => array_map('strval', array_keys($buyers))];
}

/* When the proof applied to each order was uploaded: [ref => UTC timestamp] (the earliest, should there be two). */
function plan_loader_applied_proofs(mysqli $db, array $refs): array
{
    $out = [];
    if (!$refs) return $out;
    foreach (plan_loader_in($db, "SELECT order_ref, MIN(submitted_at) at FROM m_manual_payment_submissions
        WHERE status='applied' AND order_ref IN (?) GROUP BY order_ref", $refs) as $r) {
        $out[(string)$r['order_ref']] = plan_engine_ts((string)$r['at']);
    }
    return $out;
}

/* Partners with a pack order waiting at the close: not paid by it, still reserved (or paid after it), not a bank
   transfer closed before it, with a proof uploaded before the close and not rejected before it:
   [member id => earliest such proof upload time (UTC)]. A cancelled order keeps no time, so it is read as it stands
   when the run reads it, shortly after the close. */
function plan_loader_pending(mysqli $db, array $w, string $closeAt): array
{
    $closeTs = plan_engine_ts($closeAt);
    $rows = plan_loader_rows($db, "SELECT o.ref, o.user_id, LOWER(TRIM(o.email)) email, MIN(s.submitted_at) proof
        FROM m_manual_payment_submissions s JOIN m_orders o ON o.ref=s.order_ref
        WHERE s.submitted_at<? AND (s.rejected_at IS NULL OR s.rejected_at>=?)
          AND ((o.paid_at IS NULL AND o.status='reserved') OR o.paid_at>=?)
          AND NOT EXISTS (SELECT 1 FROM m_bank_transfer_orders b WHERE b.order_ref=o.ref AND b.closed_at IS NOT NULL AND b.closed_at<?)
          AND EXISTS (SELECT 1 FROM m_order_items i WHERE i.order_id=o.id AND i.is_pack=1)
        GROUP BY o.ref, o.user_id, LOWER(TRIM(o.email))", 'ssss', [$closeAt, $closeAt, $closeAt, $closeAt]);
    $out = [];
    foreach ($rows as $r) {
        $partner = plan_loader_partner_of($w, (string)$r['user_id'], (string)$r['email'], $closeTs);
        if ($partner === null) continue;
        $p = plan_engine_ts((string)$r['proof']);
        if (!isset($out[$partner]) || $p < $out[$partner]) $out[$partner] = $p;
    }
    ksort($out, SORT_STRING);
    return array_map('plan_engine_utc', $out);
}

/*
 * The whole input of one close, as the records stood at $asOf. $state is the engine state before it; $facts the week's
 * order facts when already read. Returns ['week' => input for plan_engine_close(), 'skipped' => lines left out,
 * 'notes' => anything a person should read, 'digest' => the fingerprint of the order facts].
 */
function plan_loader_week(mysqli $db, array $w, array $state, string $closeAt, string $firstClose, array $rules, string $asOf, ?array $facts = null): array
{
    $facts ??= plan_loader_order_facts($db, $closeAt, $firstClose, $rules, $asOf);
    $c = plan_loader_classify($facts, $w, $state, $rules);
    $pending = plan_loader_pending($db, $w, $closeAt);
    $people = plan_loader_partners($w, $state, $closeAt, array_merge($c['buyers'], array_map('strval', array_keys($pending))), $firstClose);
    return [
        'week' => ['close_at' => $closeAt, 'partners' => $people['partners'], 'country' => $people['country'],
            'orders' => $c['orders'], 'pending' => $pending],
        'skipped' => array_merge($facts['skipped'], $c['skipped']),
        'notes' => array_merge($people['notes'], $c['notes']),
        'digest' => $facts['digest'],
    ];
}

/* The buyers with an order before the plan's first week that stands at $asOf: paid as the plan counts its own orders
   (PLAN_LOADER_PAID), less the orders refunded in full within their 30 days by then (plan_loader_refunded_in_full).
   One row per buyer ID and email: [user_id, email, paid (their first)]. */
function plan_loader_orders_before(mysqli $db, string $firstClose, string $asOf): array
{
    $firstOpen = plan_engine_utc(plan_engine_ts($firstClose) - 7 * 86400);
    $refunded = array_map(static fn ($r) => (string)$r['ref'], plan_loader_rows($db, "SELECT DISTINCT o.ref FROM m_orders o
        JOIN m_payment_adjustments a ON a.order_ref=o.ref WHERE a.kind IN ('refund_full','refund_partial') AND o.paid_at<?", 's', [$firstOpen]));
    $gone = array_map('strval', array_keys(plan_loader_refunded_in_full($db, $refunded, $asOf)));
    $paid = "'".implode("','", PLAN_LOADER_PAID)."'";
    $not = $gone ? ' AND o.ref NOT IN ('.implode(',', array_fill(0, count($gone), '?')).')' : '';
    return plan_loader_rows($db, "SELECT o.user_id, LOWER(TRIM(o.email)) email, MIN(o.paid_at) paid FROM m_orders o
        WHERE o.paid_at<? AND o.payment_status IN ({$paid}){$not}
        GROUP BY o.user_id, LOWER(TRIM(o.email))", str_repeat('s', 1 + count($gone)), array_merge([$firstOpen], $gone));
}

/* A customer as the engine knows one (an order's customer): their email, else their member ID. */
function plan_loader_customer_key(string $userId, string $email): string
{
    return $email !== '' ? 'C'.substr(hash('sha256', $email), 0, 32) : 'U'.(trim($userId) !== '' ? plan_loader_key($userId) : '');
}

/* The customers who bought before the plan's first week (their next order is a reorder): [customer key => true]. An
   order refunded in full within its 30 days by $asOf is no one's order, so that customer's next order is their first. */
function plan_loader_customers_before(mysqli $db, array $w, string $firstClose, string $asOf): array
{
    $seen = [];
    foreach (plan_loader_orders_before($db, $firstClose, $asOf) as $r) {
        if (plan_loader_partner_of($w, (string)$r['user_id'], (string)$r['email'], plan_engine_ts((string)$r['paid'])) !== null) continue;
        $seen[plan_loader_customer_key((string)$r['user_id'], (string)$r['email'])] = true;
    }
    ksort($seen, SORT_STRING);
    return $seen;
}

/* Every buyer key with an order before the plan that stands at $asOf (a partner's too): [customer key => true]. The
   customers a stored first week starts from are kept while they are in it. */
function plan_loader_customers_standing(mysqli $db, string $firstClose, string $asOf): array
{
    $keys = [];
    foreach (plan_loader_orders_before($db, $firstClose, $asOf) as $r) $keys[plan_loader_customer_key((string)$r['user_id'], (string)$r['email'])] = true;
    return $keys;
}
