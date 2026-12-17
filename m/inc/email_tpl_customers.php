<?php
/*
 * The emails for customers after they buy, and for events: first purchase to habit (week one, the end of a MaxDetox
 * program, the first month, the next MaxDetox window), the reorder reminders, the thank-you notes for a second and a
 * third order and for one year with Upward, and the challenge emails (joined, the weekly check-in, finished).
 *
 * Each returns [subject, html, check_ref] (or null when a fact it needs is missing). Every fact comes from its one
 * source: directions from the label (email_label_use()), what to expect from the product page copy
 * (product_outcome()['expect'], database/seed/product_pages.php), supply from the label's servings (email_supply_days()),
 * prices from email_product_view() in the reader's currency, the saving from routine_statement(), Smartship only where
 * smartship_offered() says so (email_smartship_line()). No reward, discount or review is ever offered here. House rules:
 * tests/email_copy_test.php.
 */

/* ---------- shared pieces ---------- */

/* What an email shows of a product (email_product_view()), with the order line's name when the product row has none. */
function email_cust_view(int $pid, string $country, string $fallbackName = ''): array
{
    $view = email_product_view($pid, $country);
    if (trim((string)$view['name']) === '') $view['name'] = trim($fallbackName);
    if (trim((string)$view['url']) === '' && $pid > 0) $view['url'] = '/m/product.php?id='.$pid;
    return $view;
}

/* The first product cross_sell_for() pairs with this one that is taken daily (never a short-program bottle), as a card
   view in the reader's currency; null when there is none. */
function email_cust_cross_view(int $pid, string $country): ?array
{
    @include_once __DIR__.'/offers.php';
    if ($pid <= 0 || !function_exists('cross_sell_for')) return null;
    $reader = country_get($country) ?: country_default();
    $sold = array_map('intval', array_column(products_for_shopper_in($reader), 'product_id'));   /* a job sees every country's packs (plan_shop.php); the reader must be able to buy what is shown */
    $rows = array_merge(cross_sell_for($pid), _offer_pool([$pid], 100));
    foreach ($rows as $row) {
        if (is_array($row) && !in_array((int)($row['product_id'] ?? 0), $sold, true)) continue;
        if (!is_array($row) || (int)($row['product_id'] ?? 0) === $pid) continue;
        if (function_exists('product_program') && product_program($row)) continue;
        $view = email_cust_view((int)$row['product_id'], $country, (string)($row['product_name'] ?? ''));
        if (trim((string)$view['name']) !== '') return $view;
    }
    return null;
}

/* The product page's first week or first month for a bottle (product_outcome()['expect']): [heading, text], or ['', '']
   when the page has none. */
function email_cust_expect(string $sku, string $when): array
{
    $expect = ($sku !== '' && function_exists('product_outcome')) ? (array)(product_outcome($sku)['expect'][$when] ?? []) : [];
    return [trim((string)($expect[0] ?? '')), trim((string)($expect[1] ?? ''))];
}

/* "M j, Y" of a moment in the reader's zone. */
function email_cust_date(?DateTimeImmutable $moment, string $zone): string
{
    if (!$moment) return '';
    try { return $moment->setTimezone(new DateTimeZone($zone))->format('M j, Y'); } catch (Throwable $e) { return $moment->format('M j, Y'); }
}

/* The Mix & save statement as a paragraph ('' when no tier is set, or where the offer does not run for this reader). */
function email_cust_routine(string $country): string
{
    @include_once __DIR__.'/offers.php';
    $routine = function_exists('routine_statement_in') ? routine_statement_in($country) : '';
    return $routine !== '' ? eui_p(esc($routine).'.') : '';
}

/* "Know someone who would like Upward? Forward this email to them." */
function email_cust_forward(): string
{
    return eui_p('Know someone who would like Upward? Forward this email to them.');
}

/* "Seven" for 7 (one to ten), else the digits. */
function email_cust_number_word(int $n): string
{
    $words = [1 => 'One', 2 => 'Two', 3 => 'Three', 4 => 'Four', 5 => 'Five', 6 => 'Six', 7 => 'Seven', 8 => 'Eight', 9 => 'Nine', 10 => 'Ten'];
    return $words[$n] ?? (string)$n;
}

/* Is this order line OnFire (the one daily bottle whose page speaks of weight loss)? */
function email_cust_is_onfire(array $line): bool
{
    return strtolower(preg_replace('/[^a-z]/i', '', (string)($line['name'] ?? ''))) === 'onfire'
        || (string)($line['sku'] ?? '') === 'UPW-ONFIRE-60';
}

/* The goal guide of a product (learn_for_goal()), as [label, url]; the product page when it has no guide. */
function email_cust_guide(array $line, array $view): array
{
    $goal = function_exists('product_goal') ? (string)product_goal((array)($line['row'] ?? [])) : '';
    $guide = ($goal !== '' && function_exists('learn_for_goal')) ? learn_for_goal($goal) : null;
    if ($guide && function_exists('learn_url')) return ['Read the '.$view['name'].' guide', learn_url((string)$guide['slug'])];
    return ['See '.$view['name'], (string)$view['url']];
}

/* ---------- first purchase to habit (post_purchase_v1) ---------- */

/* Week one (pp_week1), about a week after the order arrived. $lines are the bottles of the order this person is buying
   for the first time that are taken daily, dearest first (journey_order_lines() entries: pid, name, qty, row, sku). The
   email names the first, and the second when there is one; directions come from each label. (The product page's "first
   week" text repeats those directions with a caution to read before starting, so a week in it is left out.) */
function email_tpl_pp_week1(string $name, string $country, array $lines): ?array
{
    $lines = array_slice(array_values(array_filter($lines, static fn($l) => is_array($l) && trim((string)($l['name'] ?? '')) !== '')), 0, 2);
    if (!$lines) return null;
    $first = email_first_name($name);
    $two = count($lines) > 1;
    $views = array_map(static fn($l) => email_cust_view((int)$l['pid'], $country, (string)$l['name']), $lines);
    $product = $views[0]['name'].($two ? ' and '.$views[1]['name'] : '');
    $use = [];
    foreach ($lines as $i => $line) {
        $label = email_label_use((array)$line['row']);
        if ($label !== '') $use[] = ($two ? $views[$i]['name'].': ' : '').$label;
    }
    $steps = [];
    if ($use) $steps[] = ['title' => $two ? 'Take each as its label says' : 'Take it as the label says', 'text' => implode(' ', $use)];
    $steps[] = ['title' => $two ? 'Keep them in sight' : 'Keep it in sight',
        'text' => 'Most people keep the bottle next to something they use every day, like the coffee maker.'];
    $blocks = [eui_p('You have had '.esc($product).' for about a week. A few things help in the first weeks:'), eui_steps($steps)];
    foreach ($lines as $i => $line) {
        if (!email_cust_is_onfire($line)) continue;
        $outcome = trim((string)(function_exists('product_outcome') ? product_outcome('UPW-ONFIRE-60')['outcome'] : ''));
        if ($outcome !== '') $blocks[] = eui_p(esc($views[$i]['name']).': '.esc(rtrim($outcome, '.')).'.&dagger;');
    }
    $blocks[] = eui_p('Questions? Reply to this email and a person on our team will answer.');
    [$label, $url] = email_cust_guide($lines[0], $views[0]);
    $html = email_render([
        'heading' => 'How is week one going?',
        'eyebrow' => 'Week one',
        'preheader' => 'How to get the most from your first weeks, straight from the label.',
        'greeting' => $first,
        'blocks' => $blocks,
        'cta' => ['label' => $label, 'url' => $url],
        'signoff' => true,
    ]);
    return ['Week one with '.$product, $html, ''];
}

/* The end of a short program (pp_detox_done), the day after its last day: the label's rule, when the next window opens
   (49 days after the order arrived: the program, then the wait) and one daily formula for the weeks in between. $line
   is the short-program bottle (journey_order_lines() entry). */
function email_tpl_pp_detox_done(string $name, string $country, array $line, ?DateTimeImmutable $delivered, string $zone = ''): ?array
{
    $program = is_array($line['program'] ?? null) ? $line['program'] : (function_exists('product_program') ? product_program((array)($line['row'] ?? [])) : null);
    if (!$program) return null;
    $zone = $zone !== '' ? $zone : email_country_zone($country);
    $first = email_first_name($name);
    $view = email_cust_view((int)($line['pid'] ?? 0), $country, (string)($line['name'] ?? ''));
    if ($view['name'] === '') return null;
    $days = (int)$program['max_days'];
    $blocks = [
        eui_p('If you started '.esc($view['name']).' when it arrived, you have now finished the '.$days.' days the label sets.'),
        eui_p(esc(program_rule($program))),
    ];
    $next = $delivered ? email_cust_date($delivered->modify('+49 days'), $zone) : '';
    if ($next !== '') $blocks[] = eui_p('Your next window opens around '.esc($next).'. We will remind you then.');
    $cross = email_cust_cross_view((int)($line['pid'] ?? 0), $country);
    if ($cross) {
        $blocks[] = eui_p('Many people keep a daily formula going in between.');
        $blocks[] = eui_product($cross);
    }
    $html = email_render([
        'heading' => email_cust_number_word($days).' days done',
        'preheader' => 'What comes next, and when your next window opens.',
        'greeting' => $first,
        'blocks' => $blocks,
        'cta' => ['label' => 'See daily formulas', 'url' => '/m/shop.php'],
        'signoff' => true,
    ]);
    return ['You finished your '.$days.' days of '.$view['name'], $html, ''];
}

/* The first month (pp_month1), three weeks after the order arrived: the product page's first month, when the bottle
   runs out by the label serving, and one formula that pairs with it (cross_sell_for(), taken daily) in the reader's
   currency. $line is the dearest bottle of the order bought for the first time that is taken daily. */
function email_tpl_pp_month1(string $name, string $country, array $line, ?DateTimeImmutable $delivered, string $zone = '', ?DateTimeImmutable $now = null): ?array
{
    $zone = $zone !== '' ? $zone : email_country_zone($country);
    $now = $now ?? email_now();
    $first = email_first_name($name);
    $pid = (int)($line['pid'] ?? 0);
    $view = email_cust_view($pid, $country, (string)($line['name'] ?? ''));
    if ($view['name'] === '') return null;
    $qty = max(1, (int)($line['qty'] ?? 1));
    $blocks = [];
    [, $month] = email_cust_expect((string)($line['sku'] ?? ''), 'month');
    if ($month !== '') $blocks[] = eui_p(esc(rtrim($month, '.')).'.&dagger;');
    $days = email_supply_days((array)($line['row'] ?? []), $qty);
    if ($delivered && $days > 0) {
        $end = $delivered->modify('+'.$days.' days');
        $holds = $qty > 1 ? 'Your '.$qty.' bottles hold' : 'Your bottle holds';
        $blocks[] = eui_p($holds.' about '.$days.' days at the label serving, '
            .($end < $now ? 'so by our count it ran out around ' : 'so it runs out around ').esc(email_cust_date($end, $zone)).'.');
    }
    $cross = email_cust_cross_view($pid, $country);
    $routine = email_cust_routine($country);
    if ($cross) {
        $blocks[] = eui_p('Pairs well with '.esc($cross['name']).':');
        $blocks[] = eui_product($cross);
    }
    if ($routine !== '') $blocks[] = $routine;
    $html = email_render([
        'heading' => 'Your first month with '.$view['name'],
        'eyebrow' => 'Your first month',
        'preheader' => $cross ? 'Plus one formula that pairs well with it.' : 'What the first month looks like, and when your bottle runs out.',
        'greeting' => $first,
        'blocks' => $blocks,
        'cta' => $cross ? ['label' => 'Shop '.$cross['name'], 'url' => (string)$cross['url']] : ['label' => 'Shop the formulas', 'url' => '/m/shop.php'],
        'cta2' => ['label' => 'Reorder '.$view['name'], 'url' => (string)$view['url']],
        'signoff' => true,
    ]);
    return ['What to expect from '.$view['name'].' this month', $html, ''];
}

/* The next window of a short program (detox_next_window), 49 days after the order arrived: the program, then the wait
   the label sets. Directions from the label; the card in the reader's currency. Held when the bottle is not on sale. */
function email_tpl_detox_next_window(string $name, string $country, array $line): ?array
{
    $first = email_first_name($name);
    $pid = (int)($line['pid'] ?? 0);
    $view = email_cust_view($pid, $country, (string)($line['name'] ?? ''));
    if ($view['name'] === '' || $pid <= 0) return null;
    $blocks = [eui_p('It has been about six weeks since you finished your last '.esc($view['name']).' program, so your next window is open.')];
    $use = email_label_use((array)($line['row'] ?? []));
    if ($use !== '') $blocks[] = eui_p('Directions: '.esc($use));
    $blocks[] = eui_product($view);
    $html = email_render([
        'heading' => 'Ready for another '.(int)(($line['program']['max_days'] ?? 0) ?: 7).' days?',
        'preheader' => 'About six weeks have passed since your last '.(int)(($line['program']['max_days'] ?? 0) ?: 7).' days.',
        'greeting' => $first,
        'blocks' => $blocks,
        'cta' => ['label' => 'Reorder '.$view['name'], 'url' => (string)$view['url']],
        'signoff' => true,
    ]);
    return ['Your next '.$view['name'].' window is open', $html, 'stock:'.$pid];
}

/* ---------- reorder (replenishment_v1, replenishment2_v1) ---------- */

/* "about a week left" from 6 to 8 days, else the count. */
function email_cust_days_left(int $days): string
{
    if ($days >= 6 && $days <= 8) return 'By our count you have about a week left.';
    if ($days <= 1) return 'By our count you have a day or so left.';
    return 'By our count you have about '.$days.' days left.';
}

/* The first reorder reminder (replenishment), about a week before a bottle runs out by the label serving: what the
   order held and when, how long it lasts, the card in the reader's currency, Smartship where it is offered and the
   Mix & save line. $line is a journey_order_lines() entry (pid, name, qty, row); $paidAt the order's paid time;
   $supplyEnd when it runs out (null when the order is not known: the email then leaves the dates out). */
function email_tpl_replenishment(string $name, string $country, array $line, ?DateTimeImmutable $paidAt, ?DateTimeImmutable $supplyEnd, string $zone = '', ?DateTimeImmutable $now = null): ?array
{
    $zone = $zone !== '' ? $zone : email_country_zone($country);
    $now = $now ?? email_now();
    $first = email_first_name($name);
    $pid = (int)($line['pid'] ?? 0);
    $view = email_cust_view($pid, $country, (string)($line['name'] ?? ''));
    if ($view['name'] === '' || $pid <= 0) return null;
    $qty = max(1, (int)($line['qty'] ?? 1));
    $days = email_supply_days((array)($line['row'] ?? []), $qty);
    $blocks = [];
    if ($paidAt && $supplyEnd) {
        $blocks[] = eui_p('Your '.esc($view['name']).($qty > 1 ? ' ('.$qty.' bottles)' : '').' from '.esc(email_cust_date($paidAt, $zone)).' holds '.$days
            .' days at the label serving. '.email_cust_days_left((int)ceil(($supplyEnd->getTimestamp() - $now->getTimestamp()) / 86400)));
    }
    $blocks[] = eui_product($view);
    $smartship = email_smartship_line($country);
    if ($smartship !== '') $blocks[] = eui_p(esc($smartship));
    $routine = email_cust_routine($country);
    if ($routine !== '') $blocks[] = $routine;
    $local = null;
    if ($supplyEnd) {
        try { $local = $supplyEnd->setTimezone(new DateTimeZone($zone)); } catch (Throwable $e) { $local = $supplyEnd; }
    }
    $html = email_render([
        'heading' => 'Running low on '.$view['name'].'?',
        'eyebrow' => 'Time to reorder',
        'preheader' => 'Reorder now and it arrives before you run out.',
        'greeting' => $first,
        'blocks' => $blocks,
        'cta' => ['label' => 'Reorder '.$view['name'], 'url' => (string)$view['url']],
        'signoff' => true,
    ]);
    return [$local ? 'Your '.$view['name'].' runs out around '.$local->format('M j') : 'Running low on '.$view['name'].'?', $html, ''];
}

/* The second reorder reminder (replenishment2), a few days after a bottle ran out by the label serving. */
function email_tpl_replenishment2(string $name, string $country, array $line): ?array
{
    $first = email_first_name($name);
    $pid = (int)($line['pid'] ?? 0);
    $view = email_cust_view($pid, $country, (string)($line['name'] ?? ''));
    if ($view['name'] === '' || $pid <= 0) return null;
    $html = email_render([
        'heading' => 'Still taking '.$view['name'].'?',
        'preheader' => 'If you are still taking it, here is the quickest way to restock.',
        'greeting' => $first,
        'blocks' => [
            eui_p('By our count your '.esc($view['name']).' ran out a few days ago. If you are still taking it, you can reorder below. If you stopped, we would like to know why: just reply.'),
            eui_product($view),
        ],
        'cta' => ['label' => 'Reorder '.$view['name'], 'url' => (string)$view['url']],
        'signoff' => true,
    ]);
    return ['Did you run out of '.$view['name'].'?', $html, ''];
}

/* ---------- thank-you notes (milestones_v1) ---------- */

/* Two days after a second paid order. No reward is offered. */
function email_tpl_milestone_second(string $name, string $country): array
{
    $first = email_first_name($name);
    $blocks = [eui_p('Your second order is on its way, and we noticed. Thank you.')];
    $routine = email_cust_routine($country);
    if ($routine !== '') $blocks[] = $routine;
    $smartship = email_smartship_line($country);
    if ($smartship !== '') $blocks[] = eui_p(esc($smartship));
    $blocks[] = email_cust_forward();
    $html = email_render([
        'heading' => 'Thank you for your second order',
        'preheader' => 'Your second order is on its way.',
        'greeting' => $first,
        'blocks' => $blocks,
        'cta' => ['label' => 'Visit your account', 'url' => '/m/account.php'],
        'signoff' => true,
    ]);
    return [$first !== '' ? 'Thanks for coming back, '.$first : 'Thanks for coming back', $html, ''];
}

/* Two days after a third paid order. No reward is offered. */
function email_tpl_milestone_third(string $name): array
{
    $first = email_first_name($name);
    $html = email_render([
        'heading' => 'You are one of our regulars',
        'preheader' => 'Thanks for making Upward part of your routine.',
        'greeting' => $first,
        'blocks' => [
            eui_p('This is your third order with us. Thank you for making Upward part of your routine.'),
            eui_p('If you ever have a question about your formulas, reply to this email. A person on our team will answer.'),
            email_cust_forward(),
        ],
        'cta' => ['label' => 'Shop Upward', 'url' => '/m/shop.php'],
        'signoff' => true,
    ]);
    return ['Three orders in. Thank you.', $html, ''];
}

/* One year after the first paid order: its date in the reader's zone and how many paid orders since. */
function email_tpl_milestone_year(string $name, ?DateTimeImmutable $firstPaid, int $orders, string $zone): ?array
{
    if (!$firstPaid) return null;
    $first = email_first_name($name);
    $blocks = [eui_p('It has been one year since your first Upward order on '.esc(email_cust_date($firstPaid, $zone)).'. Thank you for being with us.')];
    if ($orders > 0) $blocks[] = eui_p($orders.($orders === 1 ? ' order' : ' orders').' so far.');
    $blocks[] = email_cust_forward();
    $html = email_render([
        'heading' => $first !== '' ? 'Happy one year, '.$first : 'Happy one year',
        'preheader' => 'Thank you for a year with us.',
        'greeting' => $first,
        'blocks' => $blocks,
        'cta' => ['label' => 'Shop Upward', 'url' => '/m/shop.php'],
        'signoff' => true,
    ]);
    return ['One year with Upward', $html, ''];
}

/* ---------- challenges (requested; only while CHALLENGES_ENABLED is on) ---------- */

/* "the 14-day Reset" for a challenge, or just its title when the title already names its length ("Upward 14-Day Move &
   Nourish Kickstart"). $e is the enrollment joined to its template (title, duration_days). */
function email_cust_challenge_named(array $e, bool $withLength): string
{
    $title = trim((string)($e['title'] ?? ''));
    $days = (int)($e['duration_days'] ?? 0);
    if (!$withLength || $days <= 0 || stripos($title, $days.'-day') !== false || stripos($title, $days.' day') !== false) return 'the '.$title;
    return 'the '.$days.'-day '.$title;
}

/* Joined: how long it runs and from when, and the weekly check-ins. */
function email_tpl_challenge_enrolled(string $name, array $e): ?array
{
    $title = trim((string)($e['title'] ?? ''));
    $days = (int)($e['duration_days'] ?? 0);
    if ($title === '' || $days <= 0) return null;
    $start = email_moment((string)($e['start_date'] ?? ''));
    $html = email_render([
        'heading' => 'Welcome to the '.$title,
        'preheader' => 'It starts today. Here is how it works.',
        'greeting' => email_first_name($name),
        'blocks' => [
            eui_p('You joined the '.esc($title).'. It runs '.$days.' days, starting today'.($start ? ', '.esc($start->format('M j, Y')) : '').'.'),
            eui_p('Each week we will send a short check-in. Log your progress on the challenge page.'),
        ],
        'cta' => ['label' => 'Open my challenge', 'url' => '/m/challenge-progress.php'],
        'signoff' => true,
    ]);
    return ['You are in: '.$title, $html, ''];
}

/* The weekly check-in: $week weeks done, the days to go. */
function email_tpl_challenge_checkin(string $name, array $e, int $week): ?array
{
    $title = trim((string)($e['title'] ?? ''));
    $left = (int)($e['duration_days'] ?? 0) - 7 * $week;
    if ($title === '' || $week < 1 || $left < 1) return null;
    $togo = $left.($left === 1 ? ' day' : ' days').' to go';
    $html = email_render([
        'heading' => 'Week '.$week.' check-in',
        'preheader' => ucfirst($togo).'. Take a minute to log your progress.',
        'greeting' => email_first_name($name),
        'blocks' => [
            eui_p('You are '.$week.($week === 1 ? ' week' : ' weeks').' into the '.esc($title).', with '.$togo.'.'),
            eui_p('Take a minute to log your progress.'),
        ],
        'cta' => ['label' => 'Log my progress', 'url' => '/m/challenge-progress.php'],
        'signoff' => true,
    ]);
    return ['Week '.$week.' of the '.$title, $html, ''];
}

/* Finished: the participant's own progress page, where the final measurement goes in and the result is saved (the
   results page is the public leaderboard). */
function email_tpl_challenge_finished(string $name, array $e): ?array
{
    $title = trim((string)($e['title'] ?? ''));
    if ($title === '') return null;
    $ref = trim((string)($e['enrollment_ref'] ?? ''));
    $html = email_render([
        'heading' => 'You did it',
        'preheader' => 'Well done. Add your final measurement to see your result.',
        'greeting' => email_first_name($name),
        'blocks' => [
            eui_p('You finished '.esc(email_cust_challenge_named($e, true)).'. Well done.'),
            eui_p('Add your final measurement to see your result.'),
        ],
        'cta' => ['label' => 'Add my result', 'url' => '/m/challenge-progress.php'.($ref !== '' ? '?e='.rawurlencode($ref) : '')],
        'signoff' => true,
    ]);
    return ['You finished the '.$title, $html, ''];
}
