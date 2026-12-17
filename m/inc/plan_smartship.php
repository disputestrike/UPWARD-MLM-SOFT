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

/* The day the renewal that now runs was first due: the plan gives a late payment 7 days from it. A retry, or a renewal that
   waited for a new reminder, keeps the day of the first try ($dueDate is the day this one is set for, $runId its own row). */
function plan_smartship_due_date(mysqli $db, int $subscriptionId, int $runId, string $dueDate): string
{
    $stmt = $db->prepare("SELECT due_date,outcome FROM m_smartship_runs WHERE subscription_id=? AND id<? ORDER BY id DESC LIMIT 1");
    if (!$stmt) return $dueDate;
    $stmt->bind_param('ii', $subscriptionId, $runId);
    if (!$stmt->execute()) return $dueDate;
    $last = $stmt->get_result()->fetch_assoc();
    if (!$last || (string)$last['due_date'] === '' || in_array((string)$last['outcome'], ['success', 'duplicate', 'paused'], true)) return $dueDate;
    $first = (string)$last['due_date'];
    return $first < $dueDate && $first >= date('Y-m-d', strtotime($dueDate.' -14 days')) ? $first : $dueDate;
}

/* ---------- the reminder and its price ---------- */

/* What the reminder for this renewal told the customer it would cost; null when no reminder named a price. */
function plan_smartship_quoted(mysqli $db, int $subscriptionId, string $scheduledDate): ?float
{
    $stmt = $db->prepare('SELECT n.quoted_total,s.price FROM m_smartship_notices n JOIN m_subscriptions s ON s.id=n.subscription_id WHERE n.subscription_id=? AND n.scheduled_date=? ORDER BY n.id DESC LIMIT 1');
    if (!$stmt) return null;
    $stmt->bind_param('is', $subscriptionId, $scheduledDate);
    if (!$stmt->execute()) return null;
    $row = $stmt->get_result()->fetch_assoc();
    if (!$row) return null;
    if ($row['quoted_total'] !== null) return (float)$row['quoted_total'];
    return (float)$row['price'] > 0 ? (float)$row['price'] : null;   /* a reminder from before the price was kept with it: the last delivery's */
}

function plan_smartship_quote_save(mysqli $db, int $subscriptionId, string $scheduledDate, float $total): void
{
    $stmt = $db->prepare('UPDATE m_smartship_notices SET quoted_total=? WHERE subscription_id=? AND scheduled_date=?');
    if (!$stmt) return;
    $stmt->bind_param('dis', $total, $subscriptionId, $scheduledDate);
    @$stmt->execute();
}

/* The customer changed the bottles themselves after a reminder: the new cost is the one they have agreed to. */
function plan_smartship_requote(mysqli $db, int $subscriptionId): void
{
    try {
        $subscription = smartship_subscription($db, $subscriptionId);
        if (!$subscription || !plan_shop(smartship_country_for($subscription))) return;
        $date = smartship_date_sql((string)($subscription['next_run_at'] ?: $subscription['next_ship']));
        plan_smartship_quote_save($db, $subscriptionId, $date, (float)smartship_build_totals($db, $subscription)['total']);
    } catch (Throwable $error) { /* no bottle that can renew: nothing to agree to */ }
}

/* Before a first charge in a program country: when it would cost more than the reminder said, the new date it waits for
   (the renewal is moved there and a new reminder goes out at once), else ''. With the usual 7 days of notice that is the
   same weekday a week on, still inside the plan's 7 days for a late payment. */
function plan_smartship_hold(mysqli $db, array $subscription, float $total, string $nowSql): string
{
    if ((int)$subscription['failure_count'] > 0 || !plan_shop(smartship_country_for($subscription))) return '';
    $id = (int)$subscription['id'];
    $quoted = plan_smartship_quoted($db, $id, smartship_date_sql((string)($subscription['next_run_at'] ?: $subscription['next_ship'])));
    if ($quoted === null || $total <= $quoted + 0.005) return '';
    $date = plan_smartship_day_after(smartship_date_sql($nowSql), smartship_notice_days());
    $next = $date.' 00:00:00';
    $stmt = $db->prepare('UPDATE m_subscriptions SET next_run_at=?,next_ship=?,price=?,updated_at=NOW() WHERE id=?');
    if (!$stmt) throw new RuntimeException('smartship_hold_prepare');
    $stmt->bind_param('ssdi', $next, $date, $quoted, $id);   /* price keeps what they were told, so the reminder reads "from ... to ..." */
    if (!$stmt->execute()) throw new RuntimeException('smartship_hold_failed');
    smartship_audit($db, $id, 'price_hold', 'system', 'cron:smartship', 'The price is higher than the reminder said: new reminder, new date', ['next_run_at' => $subscription['next_run_at'], 'quoted' => $quoted], ['next_run_at' => $next, 'total' => $total]);
    if (($fresh = smartship_subscription($db, $id))) smartship_notify($db, $fresh, $date);
    return $date;
}

/* A Smartship on a rhythm from before the plan moves to the plan's, and its reminder says so: the sentence for the
   reminder, '' when nothing moves. The renewal the reminder is about keeps its date; the ones after it follow. */
function plan_smartship_move_rhythm(mysqli $db, array &$subscription): string
{
    $was = (int)($subscription['interval_days'] ?? 0);
    if (!plan_shop(smartship_country_for($subscription)) || ($was > 0 && $was % PLAN_SMARTSHIP_DAYS === 0)) return '';
    $now = plan_smartship_rhythm($was > 0 ? $was : 30);
    $id = (int)$subscription['id'];
    $stmt = $db->prepare('UPDATE m_subscriptions SET interval_days=?,updated_at=NOW() WHERE id=?');
    if (!$stmt) return '';
    $stmt->bind_param('ii', $now, $id);
    if (!$stmt->execute()) return '';
    $subscription['interval_days'] = $now;
    smartship_audit($db, $id, 'change_interval', 'system', 'cron:smartship', 'Reward Plan: deliveries every '.$now.' days, told in the reminder', ['interval_days' => $was], ['interval_days' => $now]);
    return 'After this delivery your Smartship comes every '.$now.' days instead of every '.($was > 0 ? $was : 30).'. '.plan_smartship_day_text(smartship_country_for($subscription));
}

/* ---------- the Smartship counter on the Business Center home page ---------- */

/*
 * What the counter shows a partner, from their Smartships and the last renewal of each:
 *   ['state' => none|active|retry|unpaid|missed|paused, 'days' => days to the next renewal, 'date' => Y-m-d, 'id', 'lines' => ['CardioFlow x 1'],
 *    'bottles', 'points', 'total' => '₦45,000', 'payment' => 'Card ending 4081', 'order_ref' => unpaid order, 'others' => other active Smartships]
 * "unpaid" is a bank-transfer Smartship whose order is reserved and not paid: reserved is not paid, so it never reads as
 * done. "missed" is one whose order ran out unpaid, with no paid order since.
 */
function plan_smartship_counter(mysqli $db, array $person, ?string $now = null): array
{
    $out = ['state' => 'none', 'days' => 0, 'date' => '', 'id' => 0, 'lines' => [], 'bottles' => 0, 'points' => 0.0, 'total' => '', 'payment' => '', 'order_ref' => '', 'others' => 0];
    $member = (string)($person['legacy_distributor_id'] ?? '');
    $email = strtolower((string)($person['canonical_email'] ?? ''));
    if ($member === '') return $out;
    $rows = bo_rows($db, "SELECT * FROM m_subscriptions WHERE (user_id=? OR (email<>'' AND LOWER(email)=?)) AND status IN ('active','paused')
        ORDER BY FIELD(status,'active','paused'),COALESCE(next_run_at,CONCAT(next_ship,' 00:00:00')),id", 'ss', [$member, $email]);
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
    try { $totals = smartship_build_totals($db, $show); $out['total'] = money_in((float)$totals['total'], (string)$totals['currency']); } catch (Throwable $error) { /* a bottle is off sale today */ }
    $out['date'] = smartship_date_sql((string)($show['next_run_at'] ?: $show['next_ship']));
    $out['days'] = max(0, (int)round((strtotime($out['date']) - strtotime(smartship_date_sql($now))) / 86400));
    $out['state'] = $out['order_ref'] !== '' ? 'unpaid' : ((string)$show['status'] === 'paused' ? 'paused' : ((int)$show['failure_count'] > 0 ? 'retry' : ($missed ? 'missed' : 'active')));
    return $out;
}

/* The counter as a card for the Business Center home page; '' where the program does not run in the partner's country. */
function plan_smartship_card(mysqli $db, array $person): string
{
    $home = function_exists('country_for_member') ? country_for_member((string)($person['legacy_distributor_id'] ?? '')) : '';
    $country = $home !== '' ? country_get($home) : null;
    if (!$country || !plan_shop($country)) return '';
    try { $c = plan_smartship_counter($db, $person); } catch (Throwable $error) {
        error_log('UPWARD plan_smartship_card: '.get_class($error).' '.$error->getMessage());
        return '<section class="bo-card bo-ship" aria-labelledby="ship-h"><h2 id="ship-h">Smartship</h2><p class="bo-empty">Your Smartship cannot be shown right now. Please try again shortly.</p></section>';
    }
    $date = $c['date'] !== '' ? date('l j F', strtotime($c['date'])) : '';
    $points = rtrim(rtrim(number_format($c['points'], 2, '.', ''), '0'), '.');
    $manage = '/m/subscription.php'.($c['id'] > 0 ? '#sub-'.$c['id'] : '');
    $button = '<a class="btn btn-out bo-sm" href="'.esc($manage).'">Manage Smartship</a>';
    switch ($c['state']) {
        case 'active':
            $big = $c['days'] === 0 ? 'Today' : $c['days'].' day'.($c['days'] === 1 ? '' : 's');
            $under = $c['days'] === 0 ? 'Your Smartship is charged today.' : 'to your next Smartship, on '.$date.'.';
            break;
        case 'retry':
            $big = 'Payment did not go through';
            $under = 'We try again on '.$date.'. Check that your card has '.($c['total'] !== '' ? $c['total'] : 'the full amount').' on it.';
            break;
        case 'unpaid':
            $big = 'Waiting for your transfer';
            $under = 'Order '.$c['order_ref'].' is reserved and not paid yet. Its points count once your payment is confirmed.';
            $button = '<a class="btn btn-teal bo-sm" href="/m/order.php?ref='.esc(rawurlencode($c['order_ref'])).'">See how to pay</a>'.$button;
            break;
        case 'missed':
            $big = 'Last delivery not paid';
            $under = 'Its order ran out before a payment came in, so nothing was sent and no points came from it. Order bottles now to stay active; the next Smartship is on '.$date.'.';
            $button = '<a class="btn btn-teal bo-sm" href="/m/shop.php">Order bottles</a>'.$button;
            break;
        case 'paused':
            $big = 'Paused';
            $under = 'Nothing is sent or charged until you resume it, and no points come from it.';
            $button = '<a class="btn btn-teal bo-sm" href="'.esc($manage).'">Resume Smartship</a>';
            break;
        default:
            return '<section class="bo-card bo-ship" aria-labelledby="ship-h"><h2 id="ship-h">Smartship</h2><div class="bo-ship-in"><div><div class="bo-big">Not set up yet</div>'
                .'<div class="bo-muted">Your bottles arrive every '.PLAN_SMARTSHIP_DAYS.' days without reordering. One bottle brings 25 points each time, two bring 50.</div></div>'
                .'<div class="bo-btns"><a class="btn btn-teal bo-sm" href="/m/subscription.php">Set up Smartship</a></div></div></section>';
    }
    $facts = [];
    if ($c['lines']) $facts['In the box'] = implode(', ', $c['lines']);
    if ($c['points'] > 0) $facts['Points'] = $points;
    if ($c['total'] !== '') $facts['Each delivery'] = $c['total'];
    if ($c['payment'] !== '') $facts['Paid by'] = $c['payment'];
    $html = '<section class="bo-card bo-ship" aria-labelledby="ship-h"><h2 id="ship-h">Smartship</h2><div class="bo-ship-in"><div><div class="bo-big'.($c['state'] === 'active' ? ' bo-ship-n' : '').'">'.esc($big).'</div><div class="bo-muted">'.esc($under).'</div></div><div>';
    foreach ($facts as $label => $value) $html .= '<div class="bo-kv"><span>'.esc($label).'</span><b>'.esc((string)$value).'</b></div>';
    return $html.'</div><div class="bo-btns">'.$button.'</div></div>'
        .($c['others'] > 0 ? '<p class="bo-muted bo-small">You have '.$c['others'].' more active Smartship'.($c['others'] === 1 ? '' : 's').'.</p>' : '').'</section>';
}
