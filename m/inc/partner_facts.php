<?php
declare(strict_types=1);

/*
 * PARTNER FACTS (Reward Plan, owner 2026-12-17; build step 3). The few facts about each Brand Partner, and each customer,
 * that the new pay rules turn on, kept in two tables (migration 20261217_100) so the weekly close reads them instead of
 * working them out again from the old system's records and this site's orders.
 *
 *   m_partner_facts, one row per Brand Partner (m_people, account_kind 'distributor'), keyed by member ID:
 *     origin               'old' came over from the old system (a preserved user_registration record exists for them);
 *                          'new' joined on this site.
 *     signed_up_on         the Lagos calendar date they joined: the old system's registration date, or the day this site
 *                          created the account. signed_up_at is the exact time (UTC), known only for 'new'.
 *     first_pack_where     where their first pack was bought; NULL while they have never bought one:
 *                            'old'       the old system marked them as having bought (user_plan) and its pack record is
 *                                        here (first_pack_ref lifejacket_subscription:<id>, first_pack_on its date);
 *                            'old_mark'  the old system marked them as having bought and holds no pack record for them
 *                                        (set by the old office). They count as having bought: the old system paid them
 *                                        as buyers, and the shop already refuses them a first pack;
 *                            'new'       bought on this site (first_pack_ref the order, first_pack_at its paid time).
 *     site_first_pack_*    their first pack bought on this site, old members included (Superstar counts from it).
 *
 *   m_customer_first_orders, one row per id a customer has bought under (anyone who has bought and is not a Brand Partner),
 *   keyed by the id the pay engine knows them by (compensation_participant_id(): the member ID on the order, else
 *   EMAIL-<hash>): the person's first order, which the customer bonus leaves out, as it pays on reorders only. A customer
 *   who bought once as a guest and once signed in has two rows naming the same first order.
 *
 * The rules (CODE-MAP section 2, the defaults the owner's plan leaves to the build):
 *   - An old member has bought a pack when the old system said so (user_plan set on any preserved copy of their record), as
 *     the old system itself decided who earned Fast Start, and as the shop's "first pack only" check reads it
 *     (pack_bought_in_old_system()). The old pack record gives the date. A pack record on an account the old office reset to
 *     Free User does not count, as it did not count there.
 *   - A pack on this site counts once its order is paid and not fully refunded, exactly as the shop's "first pack only" check
 *     counts it (pack_bought_before()): an order carrying the partner's member ID, or a shopper's order on the partner's
 *     email (no member ID on it, or an ID that is nobody's member ID: pack_bought_as_shopper()).
 *   - A customer's first order is their first paid order on this site that was not refunded in full. One person is one
 *     customer: ids that share an order email are the same person, as everywhere in the shop. The old system's orders do
 *     not count: old points do not come over.
 *
 * partner_facts_refresh() works both tables out again from the records and writes only rows that changed. The scheduler runs
 * it every 15 minutes (m/cron.d/47-partner-facts.php); the new close will run it before each week. It opens no transaction
 * of its own, so call it inside one when the result must appear all at once.
 */

function partner_facts_ready(mysqli $db): bool
{
    $q = $db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name IN ('m_partner_facts','m_customer_first_orders')");
    return $q && (int)$q->fetch_row()[0] === 2;
}

/* The Lagos calendar date of a UTC time ('' when it is not a time). Lagos keeps one offset all year. */
function partner_facts_lagos_date(?string $utc): string
{
    $utc = trim((string)$utc);
    if ($utc === '' || str_starts_with($utc, '0000')) return '';
    try {
        $at = new DateTimeImmutable($utc, new DateTimeZone('UTC'));
    } catch (Throwable $e) {
        return '';
    }
    return $at->setTimezone(new DateTimeZone('Africa/Lagos'))->format('Y-m-d');
}

/* A date written by the old system ('2024-03-07' or '2024-03-07 10:11:12'); '' when it is empty or not a real date. */
function partner_facts_old_date(?string $value): string
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})/', trim((string)$value), $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) return '';
    return $m[1].'-'.$m[2].'-'.$m[3];
}

function partner_facts_rows(mysqli $db, string $sql): array
{
    $result = $db->query($sql);
    if (!$result) throw new RuntimeException('partner_facts_query_failed: '.$db->error);
    return $result->fetch_all(MYSQLI_ASSOC);
}

/*
 * Stops the refresh before PHP runs out of memory. Running out is a fatal error no try/catch can stop: it would end the
 * whole scheduler run inside this job, so the jobs after it and the email queue would not run. Past 80% of memory_limit
 * this throws instead, the job rolls back, logs "Partner facts: not updated" and the owner is alerted.
 */
function partner_facts_memory_check(?int $limitBytes = null): void
{
    if ($limitBytes === null) {
        $raw = trim((string)ini_get('memory_limit'));
        if ($raw === '' || $raw === '-1') return;
        $limitBytes = (int)$raw * (['k' => 1024, 'm' => 1048576, 'g' => 1073741824][strtolower(substr($raw, -1))] ?? 1);
    }
    if ($limitBytes > 0 && memory_get_usage() > intdiv($limitBytes * 4, 5)) {
        throw new RuntimeException('partner_facts_memory: '.round(memory_get_usage() / 1048576).' MB of '.round($limitBytes / 1048576).' MB in use');
    }
}

function partner_facts_has_columns(mysqli $db, string $table, array $columns): bool
{
    $stmt = $db->prepare('SELECT COUNT(DISTINCT LOWER(column_name)) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND LOWER(column_name) IN ('.implode(',', array_fill(0, count($columns), '?')).')');
    if (!$stmt) return false;
    $args = array_merge([$table], array_map('strtolower', $columns));
    $stmt->bind_param(str_repeat('s', count($args)), ...$args);
    if (!$stmt->execute()) return false;
    return (int)$stmt->get_result()->fetch_row()[0] === count($columns);
}

/* Member IDs are compared as the database compares them: case and outer spaces do not matter. */
function partner_facts_key(string $id): string
{
    return strtoupper(trim($id));
}

/*
 * Works out both tables again. Returns counts: partners, old, new, bought (old_pack + old_mark + new_pack), never,
 * old_reset (an old pack record on an account the old office reset, not counted), old_date_unknown, old_pack_records
 * ('present' or 'missing': without the old pack table every old buyer is 'old_mark'), customers (people), customer_ids
 * (rows: one per id a customer has bought under), written, removed.
 */
function partner_facts_refresh(mysqli $db): array
{
    $stats = ['partners' => 0, 'old' => 0, 'new' => 0, 'bought' => 0, 'old_pack' => 0, 'old_mark' => 0, 'new_pack' => 0, 'never' => 0,
        'old_reset' => 0, 'old_date_unknown' => 0, 'old_pack_records' => 'present', 'customers' => 0, 'customer_ids' => 0, 'written' => 0, 'removed' => 0];

    /* the old system's record of each old member: marked as bought on any preserved copy, read exactly as the shop reads it
       (pack_bought_in_old_system()), so the two never disagree; joined on the latest copy's date */
    $old = [];
    foreach (partner_facts_rows($db, "SELECT subject_id, MAX(CAST(JSON_UNQUOTE(JSON_EXTRACT(payload_json,'$.user_plan')) AS UNSIGNED)>0) bought, MAX(id) last_id
        FROM m_legacy_record_versions WHERE source_table='user_registration' GROUP BY subject_id") as $row) {
        $old[partner_facts_key((string)$row['subject_id'])] = ['bought' => (int)$row['bought'] === 1, 'last_id' => (int)$row['last_id'], 'registered' => ''];
    }
    if ($old) {
        $ids = array_column($old, 'last_id');
        foreach (array_chunk($ids, 500) as $chunk) {
            foreach (partner_facts_rows($db, "SELECT subject_id, JSON_UNQUOTE(JSON_EXTRACT(payload_json,'$.registration_date')) registered
                FROM m_legacy_record_versions WHERE id IN (".implode(',', array_map('intval', $chunk)).')') as $row) {
                $key = partner_facts_key((string)$row['subject_id']);
                if (isset($old[$key])) $old[$key]['registered'] = (string)$row['registered'];
            }
        }
    }

    /* the old system's pack records, earliest real date first per member (no date, or a zero date, goes last) */
    $oldPacks = [];
    if (partner_facts_has_columns($db, 'lifejacket_subscription', ['id', 'user_id', 'date'])) {
        foreach (partner_facts_rows($db, "SELECT id, user_id, `date` FROM lifejacket_subscription ORDER BY (`date` IS NULL OR `date` < '1000-01-01'), `date`, id") as $row) {
            $key = partner_facts_key((string)$row['user_id']);
            if ($key !== '' && !isset($oldPacks[$key])) $oldPacks[$key] = ['ref' => 'lifejacket_subscription:'.$row['id'], 'on' => partner_facts_old_date((string)$row['date'])];
        }
    } else {
        $stats['old_pack_records'] = 'missing';
    }

    /* everyone with a member ID (any kind of account), and each Brand Partner's email: the shop's pack_bought_as_shopper()
       gives a partner a pack paid on their email when the order carries no ID, or an ID that is nobody's member ID */
    $memberIds = [];
    foreach (partner_facts_rows($db, "SELECT DISTINCT legacy_distributor_id FROM m_people WHERE legacy_distributor_id<>''") as $row) $memberIds[partner_facts_key((string)$row['legacy_distributor_id'])] = true;
    $people = partner_facts_rows($db, "SELECT id, legacy_distributor_id, canonical_email, created_at FROM m_people WHERE account_kind='distributor' AND legacy_distributor_id<>'' ORDER BY id");

    /* packs bought on this site: paid and not fully refunded (the shop's own test), earliest paid first; each counts for the
       member ID on the order, and, when it is a shopper's order (pack_bought_as_shopper()), for every partner on its email */
    $sitePacks = []; $shopperPacks = [];
    foreach (partner_facts_rows($db, "SELECT o.user_id, LOWER(o.email) email, o.ref, COALESCE(o.paid_at, o.created_at) paid FROM m_orders o
        WHERE o.payment_status IN ('captured','partially_refunded')
          AND EXISTS (SELECT 1 FROM m_order_items i WHERE i.order_id=o.id AND i.is_pack=1)
        ORDER BY paid, o.id") as $row) {
        $pack = ['ref' => (string)$row['ref'], 'at' => (string)$row['paid']];
        $key = partner_facts_key((string)$row['user_id']);
        if ($key !== '' && !isset($sitePacks[$key])) $sitePacks[$key] = $pack;
        $email = (string)$row['email'];
        if ($email !== '' && ($key === '' || !isset($memberIds[$key])) && !isset($shopperPacks[$email])) $shopperPacks[$email] = $pack;
    }

    $facts = []; $partnerEmails = [];
    foreach ($people as $person) {
        $memberId = trim((string)$person['legacy_distributor_id']);
        $key = partner_facts_key($memberId);
        if ($memberId === '' || isset($facts[$key])) continue;
        $email = strtolower(trim((string)$person['canonical_email']));
        if ($email !== '') $partnerEmails[$email] = true;
        $record = $old[$key] ?? null;
        $fact = ['member_id' => $memberId, 'person_id' => (int)$person['id'], 'origin' => $record ? 'old' : 'new', 'signed_up_on' => '', 'signed_up_at' => null,
            'first_pack_where' => null, 'first_pack_on' => null, 'first_pack_at' => null, 'first_pack_ref' => '', 'site_first_pack_at' => null, 'site_first_pack_ref' => ''];
        if ($record) {
            $fact['signed_up_on'] = partner_facts_old_date($record['registered']);
            if ($fact['signed_up_on'] === '') { $stats['old_date_unknown']++; $fact['signed_up_on'] = partner_facts_lagos_date((string)$person['created_at']); }
            if ($record['bought']) {
                $pack = $oldPacks[$key] ?? null;
                if ($pack) { $fact['first_pack_where'] = 'old'; $fact['first_pack_ref'] = $pack['ref']; $fact['first_pack_on'] = $pack['on'] !== '' ? $pack['on'] : null; }
                else $fact['first_pack_where'] = 'old_mark';
            } elseif (isset($oldPacks[$key])) {
                $stats['old_reset']++;
            }
        } else {
            $fact['signed_up_at'] = (string)$person['created_at'];
            $fact['signed_up_on'] = partner_facts_lagos_date((string)$person['created_at']);
        }
        if ($fact['signed_up_on'] === '') $fact['signed_up_on'] = '1970-01-01';
        /* the earliest of their own pack and a shopper's pack on their email */
        $site = $sitePacks[$key] ?? null;
        $shopper = $email !== '' ? ($shopperPacks[$email] ?? null) : null;
        if ($shopper && (!$site || strcmp($shopper['at'], $site['at']) < 0)) $site = $shopper;
        if ($site) {
            $fact['site_first_pack_at'] = $site['at'];
            $fact['site_first_pack_ref'] = $site['ref'];
            if ($fact['first_pack_where'] === null) {
                $fact['first_pack_where'] = 'new';
                $fact['first_pack_at'] = $site['at'];
                $fact['first_pack_on'] = partner_facts_lagos_date($site['at']) ?: null;
                $fact['first_pack_ref'] = $site['ref'];
            }
        }
        $facts[$key] = $fact;
        $stats['partners']++;
        $stats[$fact['origin']]++;
        if ($fact['first_pack_where'] === null) $stats['never']++;
        else { $stats['bought']++; $stats[$fact['first_pack_where'] === 'new' ? 'new_pack' : ($fact['first_pack_where'] === 'old' ? 'old_pack' : 'old_mark')]++; }
    }

    $write = $db->prepare('INSERT INTO m_partner_facts (member_id,person_id,origin,signed_up_on,signed_up_at,first_pack_where,first_pack_on,first_pack_at,first_pack_ref,site_first_pack_at,site_first_pack_ref)
        VALUES (?,?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE person_id=VALUES(person_id),origin=VALUES(origin),signed_up_on=VALUES(signed_up_on),
        signed_up_at=VALUES(signed_up_at),first_pack_where=VALUES(first_pack_where),first_pack_on=VALUES(first_pack_on),first_pack_at=VALUES(first_pack_at),
        first_pack_ref=VALUES(first_pack_ref),site_first_pack_at=VALUES(site_first_pack_at),site_first_pack_ref=VALUES(site_first_pack_ref)');
    if (!$write) throw new RuntimeException('partner_facts_write_prepare_failed: '.$db->error);
    foreach ($facts as $f) {
        $write->bind_param('sisssssssss', $f['member_id'], $f['person_id'], $f['origin'], $f['signed_up_on'], $f['signed_up_at'], $f['first_pack_where'],
            $f['first_pack_on'], $f['first_pack_at'], $f['first_pack_ref'], $f['site_first_pack_at'], $f['site_first_pack_ref']);
        if (!$write->execute()) throw new RuntimeException('partner_facts_write_failed: '.$write->error);
        if ($write->affected_rows > 0) $stats['written']++;
    }
    $stats['removed'] += partner_facts_remove_others($db, 'm_partner_facts', 'member_id', array_map(static fn(array $f): string => $f['member_id'], $facts));

    /* each customer's first order, from the engine's own sale records so each id is one it pays on. One person is one
       customer however they checked out, as everywhere in the shop (offers.php promo_first_order_blocked(), the Business
       Center customer list, both LOWER(email)): ids that share an order email are joined, and every id of the person gets the person's first
       order. An order refunded in full (the order itself says so, or a full-refund record exists) is no one's first order.
       A person who is a Brand Partner (a partner's member ID or email among theirs) is not a customer. */
    /* The sales are read one row at a time (every paid order in the shop's history has one) and joined as they come, so
       memory grows with the number of people, not of sales. A group keeps its earliest sale (the sales come earliest
       first), the ids in it, and whether a Brand Partner is in it; two groups joined keep the earlier first sale. */
    $result = $db->query("SELECT e.purchaser_id, e.order_ref, e.occurred_at, e.sponsor_id, LOWER(COALESCE(o.email,'')) email
        FROM m_compensation_events e LEFT JOIN m_orders o ON o.ref=e.order_ref
        WHERE e.event_type='product_sale' AND e.purchaser_id<>'' AND COALESCE(o.payment_status,'')<>'refunded'
          AND NOT EXISTS (SELECT 1 FROM m_compensation_events r WHERE r.order_ref=e.order_ref AND r.event_type='refund_full')
        ORDER BY e.occurred_at, e.id", MYSQLI_USE_RESULT);
    if (!$result) throw new RuntimeException('partner_facts_query_failed: '.$db->error);
    $parent = []; $firstOf = []; $idsOf = []; $partnerGroup = [];
    $find = static function (string $node) use (&$parent): string {
        if (!isset($parent[$node])) { $parent[$node] = $node; return $node; }
        $root = $node;
        while ($parent[$root] !== $root) $root = $parent[$root];
        while ($parent[$node] !== $root) { $next = $parent[$node]; $parent[$node] = $root; $node = $next; }
        return $root;
    };
    try {
        $seq = 0;
        while ($sale = $result->fetch_assoc()) {
            if (++$seq % 5000 === 0) partner_facts_memory_check();
            $idKey = partner_facts_key((string)$sale['purchaser_id']);
            $email = (string)$sale['email'];
            $group = $find('id:'.$idKey);
            if (!isset($firstOf[$group])) $firstOf[$group] = [$seq, (string)$sale['order_ref'], (string)$sale['occurred_at'], (string)$sale['sponsor_id']];
            $idsOf[$group][$idKey] = (string)$sale['purchaser_id'];
            if (isset($facts[$idKey]) || ($email !== '' && isset($partnerEmails[$email]))) $partnerGroup[$group] = true;
            if ($email === '') continue;
            $other = $find('email:'.$email);
            if ($other === $group) continue;
            /* join the smaller group into the larger */
            if (count($idsOf[$other] ?? []) > count($idsOf[$group])) [$group, $other] = [$other, $group];
            $parent[$other] = $group;
            if (isset($firstOf[$other]) && (!isset($firstOf[$group]) || $firstOf[$other][0] < $firstOf[$group][0])) $firstOf[$group] = $firstOf[$other];
            if (isset($idsOf[$other])) $idsOf[$group] = ($idsOf[$group] ?? []) + $idsOf[$other];
            if (isset($partnerGroup[$other])) $partnerGroup[$group] = true;
            unset($firstOf[$other], $idsOf[$other], $partnerGroup[$other]);
        }
    } finally {
        $result->free();
    }
    partner_facts_memory_check();
    $customers = [];
    $writeCustomer = $db->prepare('INSERT INTO m_customer_first_orders (customer_id,order_ref,ordered_at,sponsor_id) VALUES (?,?,?,?)
        ON DUPLICATE KEY UPDATE order_ref=VALUES(order_ref),ordered_at=VALUES(ordered_at),sponsor_id=VALUES(sponsor_id)');
    if (!$writeCustomer) throw new RuntimeException('partner_facts_customer_prepare_failed: '.$db->error);
    foreach ($firstOf as $group => $first) {
        if (isset($partnerGroup[$group])) continue;   /* a Brand Partner's own orders are not a customer's */
        $stats['customers']++;
        [, $orderRef, $at, $sponsor] = $first;
        foreach ($idsOf[$group] as $customerId) {
            $writeCustomer->bind_param('ssss', $customerId, $orderRef, $at, $sponsor);
            if (!$writeCustomer->execute()) throw new RuntimeException('partner_facts_customer_write_failed: '.$writeCustomer->error);
            if ($writeCustomer->affected_rows > 0) $stats['written']++;
            $customers[] = $customerId;
        }
    }
    $stats['customer_ids'] = count($customers);
    $stats['removed'] += partner_facts_remove_others($db, 'm_customer_first_orders', 'customer_id', $customers);
    return $stats;
}

/* Deletes the rows of $table whose $column is not in $keep (compared as the database compares). Returns how many. */
function partner_facts_remove_others(mysqli $db, string $table, string $column, array $keep): int
{
    $wanted = array_fill_keys(array_map('partner_facts_key', $keep), true);
    $gone = [];
    foreach (partner_facts_rows($db, "SELECT {$column} k FROM {$table}") as $row) if (!isset($wanted[partner_facts_key((string)$row['k'])])) $gone[] = (string)$row['k'];
    if (!$gone) return 0;
    $delete = $db->prepare("DELETE FROM {$table} WHERE {$column}=?");
    if (!$delete) throw new RuntimeException('partner_facts_remove_prepare_failed: '.$db->error);
    foreach ($gone as $key) {
        $delete->bind_param('s', $key);
        if (!$delete->execute()) throw new RuntimeException('partner_facts_remove_failed: '.$delete->error);
    }
    return count($gone);
}

/* The facts row of one Brand Partner, or null. */
function partner_facts_get(mysqli $db, string $memberId): ?array
{
    $stmt = $db->prepare('SELECT * FROM m_partner_facts WHERE member_id=? LIMIT 1');
    if (!$stmt) return null;
    $memberId = trim($memberId);
    $stmt->bind_param('s', $memberId);
    if (!$stmt->execute()) return null;
    return $stmt->get_result()->fetch_assoc() ?: null;
}

/* Had this partner bought a pack before $beforeUtc? The old system's buyers had, before any week of the new plan. */
function partner_facts_bought_pack(?array $facts, string $beforeUtc): bool
{
    $where = (string)($facts['first_pack_where'] ?? '');
    if ($where === 'old' || $where === 'old_mark') return true;
    if ($where !== 'new') return false;
    $at = strtotime((string)($facts['first_pack_at'] ?? '').' UTC');
    $before = strtotime($beforeUtc.' UTC');
    return $at !== false && $before !== false && $at < $before;
}
