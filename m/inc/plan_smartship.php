<?php
/*
 * Smartship under the Reward Plan (owner, 17 December 2026). These rules hold only where the Brand Partner program runs
 * (plan_shop() in plan_shop.php: Nigeria today). A retail country keeps its own Smartship: 30 days, any weekday, retries
 * on day 2 and 4.
 *
 *   1. A Smartship comes every 28 days, so a partner's points never lapse between two of them. A customer may choose
 *      every 56 or 84 days instead.
 *   2. It is charged on a Tuesday to a Saturday. A renewal that falls on a Sunday or a Monday runs the Saturday before,
 *      and a failed payment is tried again on each of the next two days, so even the last try is in before the week
 *      closes on Monday at 11 pm in Lagos. tests/plan_smartship_integration_test.php walks a year of weeks for every start day.
 *   3. Nobody is charged more than their reminder said: if the price has gone up since, the renewal waits for a new
 *      reminder and its notice period.
 */

/* Days between two Smartships in a program country. The plan counts a partner's points over the same 28 days. */
const PLAN_SMARTSHIP_DAYS = 28;

/* The day a renewal due on $date runs in $country (Y-m-d): Sunday and Monday move to the Saturday before. */
function plan_smartship_day(string $date, ?array $country): string
{
    $ts = strtotime($date);
    $day = date('Y-m-d', $ts ?: time());
    if (!plan_shop($country)) return $day;
    $back = ['7' => 1, '1' => 2][date('N', strtotime($day))] ?? 0;
    return $back > 0 ? date('Y-m-d', strtotime($day.' -'.$back.' days')) : $day;
}

/* The same for a day that must not be earlier than $earliest (Y-m-d): the day itself stands when moving it back would
   pass $earliest. */
function plan_smartship_day_from(string $date, ?array $country, string $earliest): string
{
    $moved = plan_smartship_day($date, $country);
    return $moved >= $earliest ? $moved : max(date('Y-m-d', strtotime($date)), $earliest);
}

/* The first run day at least $days after $from, never earlier: Sunday and Monday wait for Tuesday here, because a notice
   period may be longer than promised but not shorter. */
function plan_smartship_day_after(string $from, int $days): string
{
    $day = date('Y-m-d', strtotime($from.' +'.max(0, $days).' days'));
    $on = ['7' => 2, '1' => 1][date('N', strtotime($day))] ?? 0;
    return $on > 0 ? date('Y-m-d', strtotime($day.' +'.$on.' days')) : $day;
}

/* A delivery rhythm from before the plan, as the nearest one it offers: 30 becomes 28, 60 becomes 56, 90 becomes 84. */
function plan_smartship_rhythm(int $days): int
{
    if ($days > 0 && $days % PLAN_SMARTSHIP_DAYS === 0) return $days;
    return max(1, (int)round($days / 30)) * PLAN_SMARTSHIP_DAYS;
}

/* The sentence about the day a Smartship is charged, for the terms and the Smartship pages; '' in a retail country. */
function plan_smartship_day_text(?array $country): string
{
    return plan_shop($country) ? 'A renewal that falls on a Sunday or a Monday is charged on the Saturday before.' : '';
}

/* What a Brand Partner is told after moving a delivery later: their points count for 28 days. '' for anyone else. */
function plan_smartship_gap_text(array $subscription, string $was, string $now): string
{
    if ($now <= $was || !plan_shop(smartship_country_for($subscription)) || smartship_channel_for($subscription) !== 'member_smartship') return '';
    return ' Your points count for '.PLAN_SMARTSHIP_DAYS.' days from each order, so a later delivery can leave you inactive. Order a bottle in between to stay active.';
}

/* The day the renewal that now runs was first due: the plan gives a late payment 7 days from it. A retry, a renewal that
   waited for a new reminder or for a payment's result (however many times, however long), or one whose date the customer
   moved after a failed try keeps the day of the first try ($dueDate is the day this one is set for, $runId its own row).
   The chain ends at a paid, paused or duplicate run, and at a move to the next renewal by the customer or an admin since
   the last try: a skip, or a new date (Change date, or a resume after a pause) a whole delivery rhythm ($intervalDays) or
   more after the first due day. The system's own moves (retries, holds, waits) never end it. */
function plan_smartship_due_date(mysqli $db, int $subscriptionId, int $runId, string $dueDate, int $intervalDays = PLAN_SMARTSHIP_DAYS): string
{
    $stmt = $db->prepare("SELECT due_date,outcome,created_at FROM m_smartship_runs WHERE subscription_id=? AND id<? ORDER BY id DESC LIMIT 1");
    if (!$stmt) return $dueDate;
    $stmt->bind_param('ii', $subscriptionId, $runId);
    if (!$stmt->execute()) return $dueDate;
    $last = $stmt->get_result()->fetch_assoc();
    if (!$last || (string)$last['due_date'] === '' || in_array((string)$last['outcome'], ['success', 'duplicate', 'paused'], true)) return $dueDate;
    $first = (string)$last['due_date'];
    if ($first >= $dueDate) return $dueDate;
    $moves = $db->prepare("SELECT action FROM m_smartship_audit WHERE subscription_id=? AND created_at>=? AND action IN ('skip_next','change_date','active','admin_resume')");
    if (!$moves) return $first;
    $since = (string)$last['created_at'];
    $moves->bind_param('is', $subscriptionId, $since);
    if (!$moves->execute()) return $first;
    $actions = array_column($moves->get_result()->fetch_all(MYSQLI_ASSOC), 'action');
    if (in_array('skip_next', $actions, true)) return $dueDate;
    if (array_intersect(['change_date', 'active', 'admin_resume'], $actions) && $first <= date('Y-m-d', strtotime($dueDate.' -'.max(1, $intervalDays).' days'))) return $dueDate;
    return $first;
}

/* ---------- the reminder and its price ---------- */

/*
 * The most this Smartship's next renewal may be charged without a new reminder: what its last reminder said, or the total
 * the customer agreed to on their Smartship page since (they changed the bottles there, where each delivery's total is
 * shown). It belongs to the Smartship and not to a date, so a renewal whose date was moved, retried or resumed keeps it,
 * and a paid renewal clears it (smartship_advance()). With neither, the last delivery's price (m_subscriptions.price):
 * that covers a renewal no reminder reached (the job was down on its day, or the date moved inside the notice period),
 * and a reminder sent before this rule kept its price, which named the price of its day. null (no price known) holds nothing.
 */
function plan_smartship_quoted(mysqli $db, array $subscription): ?float
{
    if (($subscription['quoted_total'] ?? null) !== null && $subscription['quoted_total'] !== '') return (float)$subscription['quoted_total'];
    return (float)($subscription['price'] ?? 0) > 0 ? (float)$subscription['price'] : null;
}

/* A reminder naming $total went out (or the customer agreed to $total): the next renewal may cost up to that. The
   reminder's own row keeps what it said, for the record. */
function plan_smartship_quote_save(mysqli $db, int $subscriptionId, string $scheduledDate, float $total): void
{
    $stmt = $db->prepare('UPDATE m_subscriptions SET quoted_total=? WHERE id=?');
    if ($stmt) { $stmt->bind_param('di', $total, $subscriptionId); @$stmt->execute(); }
    if ($scheduledDate === '') return;
    $note = $db->prepare('UPDATE m_smartship_notices SET quoted_total=? WHERE subscription_id=? AND scheduled_date=?');
    if ($note) { $note->bind_param('dis', $total, $subscriptionId, $scheduledDate); @$note->execute(); }
}

/* The customer changed the bottles themselves: the new cost, shown on their Smartship page, is the one they have agreed to. */
function plan_smartship_requote(mysqli $db, int $subscriptionId): void
{
    try {
        $subscription = smartship_subscription($db, $subscriptionId);
        if (!$subscription || !plan_shop(smartship_country_for($subscription))) return;
        plan_smartship_quote_save($db, $subscriptionId, '', (float)smartship_build_totals($db, $subscription)['total']);
    } catch (Throwable $error) { /* no bottle that can renew: nothing to agree to */ }
}

/* Before any try to charge a renewal in a program country, the first or a retry: when it would cost more than the customer
   was last told (plan_smartship_quoted()), the new date it waits for, else ''. The renewal is moved there, starts its
   tries again from it, and a new reminder goes out at once; until that reminder has gone, the amount it may be charged
   stays the old one, so a reminder that could not be sent holds the renewal again rather than letting it through. With
   the usual 7 days of notice the new date is the same weekday a week on. */
function plan_smartship_hold(mysqli $db, array $subscription, float $total, string $nowSql): string
{
    if (!plan_shop(smartship_country_for($subscription))) return '';
    $id = (int)$subscription['id'];
    $quoted = plan_smartship_quoted($db, $subscription);
    if ($quoted === null || $total <= $quoted + 0.005) return '';
    $date = plan_smartship_day_after(smartship_date_sql($nowSql), smartship_notice_days());
    $next = $date.' 00:00:00';
    $stmt = $db->prepare('UPDATE m_subscriptions SET next_run_at=?,next_ship=?,price=?,failure_count=0,updated_at=NOW() WHERE id=?');
    if (!$stmt) throw new RuntimeException('smartship_hold_prepare');
    $stmt->bind_param('ssdi', $next, $date, $quoted, $id);   /* price keeps what they were told, so the reminder reads "from ... to ..." */
    if (!$stmt->execute()) throw new RuntimeException('smartship_hold_failed');
    smartship_audit($db, $id, 'price_hold', 'system', 'cron:smartship', 'The price is higher than the customer was told: new reminder, new date', ['next_run_at' => $subscription['next_run_at'], 'quoted' => $quoted], ['next_run_at' => $next, 'total' => $total]);
    if (($fresh = smartship_subscription($db, $id))) smartship_notify($db, $fresh, $date);
    return $date;
}

/* The sentence a reminder carries when the Smartship's rhythm is from before the plan and moves to the plan's ('' when
   nothing moves). Nothing is changed here: plan_smartship_move_rhythm() does that once the reminder has gone. */
function plan_smartship_rhythm_text(array $subscription): string
{
    $was = (int)($subscription['interval_days'] ?? 0);
    if (!plan_shop(smartship_country_for($subscription)) || ($was > 0 && $was % PLAN_SMARTSHIP_DAYS === 0)) return '';
    $now = plan_smartship_rhythm($was > 0 ? $was : 30);
    return 'After this delivery your Smartship comes every '.$now.' days instead of every '.($was > 0 ? $was : 30).'. '.plan_smartship_day_text(smartship_country_for($subscription));
}

/* A Smartship on a rhythm from before the plan moves to the plan's, after the reminder that says so has gone. The renewal
   the reminder is about keeps its date; the ones after it follow. */
function plan_smartship_move_rhythm(mysqli $db, array &$subscription): void
{
    if (plan_smartship_rhythm_text($subscription) === '') return;
    $was = (int)($subscription['interval_days'] ?? 0);
    $now = plan_smartship_rhythm($was > 0 ? $was : 30);
    $id = (int)$subscription['id'];
    $stmt = $db->prepare('UPDATE m_subscriptions SET interval_days=?,updated_at=NOW() WHERE id=?');
    if (!$stmt) return;
    $stmt->bind_param('ii', $now, $id);
    if (!$stmt->execute()) return;
    $subscription['interval_days'] = $now;
    smartship_audit($db, $id, 'change_interval', 'system', 'cron:smartship', 'Reward Plan: deliveries every '.$now.' days, told in the reminder', ['interval_days' => $was], ['interval_days' => $now]);
}

/* ---------- the Smartship counter on the Business Center home page ---------- */

/*
 * What the counter shows a partner, from the Smartships they manage on their Smartship page (the same rule:
 * smartship_owner_clause() for the partner) and the last renewal of each:
 *   ['state' => none|active|retry|unpaid|missed|confirming|paused, 'days' => days to the next renewal, 'date' => Y-m-d, 'id',
 *    'lines' => ['CardioFlow x 1'], 'bottles', 'points', 'total' => '₦45,000', 'payment' => 'Card ending 4081',
 *    'card' => paid by a saved card or PayPal, 'why' => stock|setup|card|paypal for a retry, 'order_ref' => unpaid order,
 *    'others' => other active Smartships]
 * "unpaid" is a bank-transfer Smartship whose order is reserved and not paid: reserved is not paid, so it never reads as
 * done. "missed" is one whose order ran out unpaid, with no paid order since. "confirming" is one whose last payment's
 * result is not known yet (it waits for the provider or for a person), so no new date is promised.
 */
function plan_smartship_counter(mysqli $db, array $person, ?string $now = null): array
{
    $out = ['state' => 'none', 'days' => 0, 'date' => '', 'id' => 0, 'lines' => [], 'bottles' => 0, 'points' => 0.0, 'total' => '', 'payment' => '', 'card' => false, 'why' => '', 'order_ref' => '', 'others' => 0];
    $member = (string)($person['legacy_distributor_id'] ?? '');
    $personRef = (string)($person['person_ref'] ?? '');
    if ($member === '' || $personRef === '') return $out;
    [$clause, $types, $params] = smartship_owner_clause(['owner_kind' => 'partner', 'person_ref' => $personRef]);
    $rows = bo_rows($db, 'SELECT * FROM m_subscriptions WHERE '.$clause." AND status IN ('active','paused')
        ORDER BY FIELD(status,'active','paused'),COALESCE(next_run_at,CONCAT(next_ship,' 00:00:00')),id", $types, $params);
    if (!$rows) return $out;
    $show = $rows[0];
    $out['others'] = count(array_filter($rows, static fn($r) => (string)$r['status'] === 'active')) - ((string)$show['status'] === 'active' ? 1 : 0);
    /* a renewal reserved for a bank transfer that has not been paid comes first: it is the one thing to do */
    $missed = false;
    foreach ($rows as $row) {
        $order = bo_row($db, "SELECT o.ref,o.status,o.payment_status,o.created_at FROM m_smartship_runs r JOIN m_orders o ON o.ref=r.order_ref WHERE r.subscription_id=? AND r.outcome='success' ORDER BY r.id DESC LIMIT 1", 'i', [(int)$row['id']]);
        if (!$order || (string)$order['payment_status'] !== 'unpaid') continue;
        if ((string)$order['status'] === 'reserved') { $show = $row; $out['order_ref'] = (string)$order['ref']; $missed = false; break; }
        if ($missed || (string)$row['status'] !== 'active') continue;
        if (bo_row($db, "SELECT 1 FROM m_orders WHERE user_id=? AND created_at>? AND payment_status IN ('captured','partially_refunded') LIMIT 1", 'ss', [$member, (string)$order['created_at']])) continue;
        $show = $row; $missed = true;
    }
    $out['id'] = (int)$show['id'];
    foreach (smartship_items($db, $show) as $line) {
        $product = catalog_everything(static fn() => product((int)$line['product_id']));
        if (!$product) continue;
        $out['lines'][] = (string)$product['product_name'].' x '.(int)$line['qty'];
        $out['bottles'] += (int)$line['qty'];
        $out['points'] += (float)($product['bv'] ?? 0) * (int)$line['qty'];
    }
    $out['payment'] = smartship_payment_text($db, $show);
    $out['card'] = smartship_pays_by_card($show);
    try { $totals = smartship_build_totals($db, $show); $out['total'] = money_in((float)$totals['total'], (string)$totals['currency']); } catch (Throwable $error) { /* a bottle is off sale today */ }
    $out['date'] = smartship_date_sql((string)($show['next_run_at'] ?: $show['next_ship']));
    $out['days'] = max(0, (int)round((strtotime($out['date']) - strtotime(smartship_date_sql($now))) / 86400));
    $last = bo_row($db, 'SELECT outcome,error FROM m_smartship_runs WHERE subscription_id=? ORDER BY id DESC LIMIT 1', 'i', [(int)$show['id']]) ?: [];
    $confirming = in_array((string)($last['outcome'] ?? ''), ['pending', 'waiting', 'manual_review'], true);
    if ((int)$show['failure_count'] > 0) {
        $error = (string)($last['error'] ?? '');
        $out['why'] = smartship_failure_is_stock($error) ? 'stock' : (!$out['card'] ? 'setup' : ((string)($show['payment_method'] ?? '') === 'paypal' ? 'paypal' : 'card'));
    }
    $out['state'] = $out['order_ref'] !== '' ? 'unpaid' : ((string)$show['status'] === 'paused' ? 'paused'
        : ($confirming ? 'confirming' : ((int)$show['failure_count'] > 0 ? 'retry' : ($missed ? 'missed' : 'active'))));
    return $out;
}

/* The counter as a card for the Business Center home page; '' where the program does not run in the partner's country, and
   for a partner with no Smartship where a new one cannot be started (the Smartship switch is off, or no renewal route). */
function plan_smartship_card(mysqli $db, array $person): string
{
    $home = function_exists('country_for_member') ? country_for_member((string)($person['legacy_distributor_id'] ?? '')) : '';
    $country = $home !== '' ? country_get($home) : null;
    if (!$country || !plan_shop($country)) return '';
    try { $c = plan_smartship_counter($db, $person); } catch (Throwable $error) {
        error_log('UPWARD plan_smartship_card: '.get_class($error).' '.$error->getMessage());
        return '<section class="bo-card bo-ship" aria-labelledby="ship-h"><h2 id="ship-h">Smartship</h2><p class="bo-empty">Your Smartship cannot be shown right now. Please try again shortly.</p></section>';
    }
    if ($c['state'] === 'none') {
        if (!smartship_offered($country)) return '';
        return '<section class="bo-card bo-ship" aria-labelledby="ship-h"><h2 id="ship-h">Smartship</h2><div class="bo-ship-in"><div><div class="bo-big">Not set up yet</div>'
            .'<div class="bo-muted">Your bottles arrive every '.PLAN_SMARTSHIP_DAYS.' days without reordering. One bottle brings 25 points each time, two bring 50.</div></div>'
            .'<div class="bo-btns"><a class="btn btn-teal bo-sm" href="/m/subscription.php">Set up Smartship</a></div></div></section>';
    }
    $date = $c['date'] !== '' ? date('l j F', strtotime($c['date'])) : '';
    $points = rtrim(rtrim(number_format($c['points'], 2, '.', ''), '0'), '.');
    $manage = '/m/subscription.php'.($c['id'] > 0 ? '#sub-'.$c['id'] : '');
    $button = '<a class="btn btn-out bo-sm" href="'.esc($manage).'">Manage Smartship</a>';
    $amount = $c['total'] !== '' ? $c['total'] : 'the full amount';
    switch ($c['state']) {
        case 'active':
            $big = $c['days'] === 0 ? 'Today' : $c['days'].' day'.($c['days'] === 1 ? '' : 's');
            $under = $c['days'] > 0 ? 'to your next Smartship, on '.$date.'.'
                : ($c['card'] ? 'Your Smartship is charged today.' : 'Your Smartship order is set up today, for you to pay by bank transfer.');
            break;
        case 'retry':
            if ($c['why'] === 'stock') { $big = 'Delivery on hold'; $under = 'A bottle is out of stock, so nothing was charged. We try again on '.$date.'. You can swap the bottle on your Smartship page.'; }
            elseif ($c['why'] === 'setup') { $big = 'Order not set up'; $under = 'We could not set up your Smartship order for payment. Nothing was charged. We try again on '.$date.'.'; }
            elseif ($c['why'] === 'paypal') { $big = 'Payment did not go through'; $under = 'We try again on '.$date.'. Check that your PayPal account can pay '.$amount.'.'; }
            else { $big = 'Payment did not go through'; $under = 'We try again on '.$date.'. Check that your card has '.$amount.' on it.'; }
            break;
        case 'unpaid':
            $big = 'Waiting for your transfer';
            $under = 'Order '.$c['order_ref'].' is reserved and not paid yet. Its points count once your payment is confirmed.';
            $button = '<a class="btn btn-teal bo-sm" href="/m/order.php?ref='.esc(rawurlencode($c['order_ref'])).'">See how to pay</a>'.$button;
            break;
        case 'missed':
            $big = 'Last delivery not paid';
            $under = 'Its order ran out before a payment came in, so nothing was sent and no points came from it. Order bottles now to stay active; '
                .(subscriptions_enabled() ? 'the next Smartship is on '.$date.'.' : 'Smartship renewals are on hold for now.');
            $button = '<a class="btn btn-teal bo-sm" href="/m/shop.php">Order bottles</a>'.$button;
            break;
        case 'confirming':
            $big = 'Confirming your payment';
            $under = 'We are confirming the payment for your last Smartship. Nothing more is charged until it is settled.';
            break;
        default:
            $big = 'Paused';
            $under = 'Nothing is sent or charged until you resume it, and no points come from it.';
            $button = '<a class="btn btn-teal bo-sm" href="'.esc($manage).'">Resume Smartship</a>';
    }
    /* renewals switched off: nothing is charged, so no date or charge is promised. An order already reserved stays payable,
       a missed one stays missed, and a payment being confirmed is still confirmed, so those keep their own words. */
    if (in_array($c['state'], ['active', 'retry'], true) && !subscriptions_enabled()) {
        $big = 'On hold';
        $under = 'Smartship renewals are on hold for now. Nothing is sent or charged until they start again.';
    }
    $facts = [];
    if ($c['lines']) $facts['In the box'] = implode(', ', $c['lines']);
    if ($c['points'] > 0) $facts['Points'] = $points;
    if ($c['total'] !== '') $facts['Each delivery'] = $c['total'];
    if ($c['payment'] !== '') $facts['Paid by'] = $c['payment'];
    $html = '<section class="bo-card bo-ship" aria-labelledby="ship-h"><h2 id="ship-h">Smartship</h2><div class="bo-ship-in"><div><div class="bo-big'.($c['state'] === 'active' && $big !== 'On hold' ? ' bo-ship-n' : '').'">'.esc($big).'</div><div class="bo-muted">'.esc($under).'</div></div><div>';
    foreach ($facts as $label => $value) $html .= '<div class="bo-kv"><span>'.esc($label).'</span><b>'.esc((string)$value).'</b></div>';
    return $html.'</div><div class="bo-btns">'.$button.'</div></div>'
        .($c['others'] > 0 ? '<p class="bo-muted bo-small">You have '.$c['others'].' more active Smartship'.($c['others'] === 1 ? '' : 's').'.</p>' : '').'</section>';
}
