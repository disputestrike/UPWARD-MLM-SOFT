<?php
/*
 * The emails for people who have not bought yet, and for the yearly and lapse moments: the welcome series (welcome,
 * the free guide, find your formula, what goes into a formula, how to take it, why people choose Upward, the last call
 * for the welcome code), the quiz follow-up and its straight answer, win-back, the birthday note, the monthly journal
 * and the yearly list check.
 *
 * Each returns [subject, html, check_ref]. check_ref names the truths the queue confirms just before sending: promo:CODE
 * takes an ended code out of the email (every block that prints the code is wrapped once in the code markers, so it
 * goes as a whole). Every fact comes from its one source: codes from the promos table (email_welcome_code_for()), the
 * saving from routine_statement(), Smartship only where smartship_offered() says so, prices from email_product_view() in
 * the reader's currency, label directions from the label, figures from brand_numbers() and lab_report_count(). A line
 * whose fact is missing is left out. House rules: tests/email_copy_test.php.
 */

/* ---------- shared pieces ---------- */

/* The welcome code this reader may be offered, as ['code' => 'WELCOME15', 'line' => '15% off your first order',
   'promo' => the promo row], or null. With no address (an Admin preview), the live welcome offer. */
function email_lead_code(string $email): ?array
{
    /* the Admin preview passes a sample code when no welcome code is live (m/inc/email_samples.php) */
    if (is_array($GLOBALS['upward_email_sample_code'] ?? null)) return $GLOBALS['upward_email_sample_code'];
    @include_once __DIR__.'/offers.php';
    if ($email !== '') $promo = email_welcome_code_for($email);
    else $promo = (function_exists('welcome_offer') && function_exists('promotions_enabled') && promotions_enabled()) ? welcome_offer() : null;
    if (!$promo) return null;
    $code = strtoupper(trim((string)($promo['code'] ?? '')));
    $line = function_exists('welcome_offer_line') ? welcome_offer_line($promo) : '';
    if ($code === '' || $line === '') return null;
    return ['code' => $code, 'line' => $line, 'promo' => $promo];
}

/* Blocks that print a code, wrapped once in the markers the send check uses to take an ended code out. The code panel's
   own markers are dropped, so the whole block goes together. */
function email_lead_code_block(string ...$blocks): string
{
    return '<!--eu:code-->'.str_replace(['<!--eu:code-->', '<!--/eu:code-->'], '', implode('', $blocks)).'<!--/eu:code-->';
}

/* Is this code a free-shipping code (not a percent off)? */
function email_lead_code_freeship(?array $code): bool
{
    return $code !== null && (string)($code['promo']['kind'] ?? '') === 'freeship';
}

/* The verb before the code's line: a percent code "takes 15% off your first order", a free-shipping code "gets you free
   shipping on your first order". */
function email_lead_code_verb(?array $code): string
{
    return email_lead_code_freeship($code) ? 'gets you' : 'takes';
}

/* "Your welcome code WELCOME15 takes 15% off your first order." ('' without a code) */
function email_lead_code_reminder(?array $code): string
{
    if (!$code) return '';
    return email_lead_code_block(eui_p('Your welcome code <b>'.esc($code['code']).'</b> '.email_lead_code_verb($code).' '.esc($code['line']).'.'));
}

function email_lead_check(?array $code): string
{
    return $code ? 'promo:'.$code['code'] : '';
}

/* A journal post's address when it is published, else the learning page. */
function email_lead_post_url(string $slug): string
{
    @include_once __DIR__.'/content.php';
    $post = function_exists('content_news_published_one') ? content_news_published_one($slug) : null;
    return $post ? '/m/blog.php?post='.rawurlencode($slug) : '/m/learn.php';
}

/* A hero picture from m/assets/email. */
function email_lead_hero(string $file, string $alt, string $href): array
{
    return ['src' => '/m/assets/email/'.$file, 'alt' => $alt, 'href' => $href];
}

/* "A, B and C" */
function email_lead_join(array $parts): string
{
    $parts = array_values(array_filter($parts, static fn($p) => (string)$p !== ''));
    if (count($parts) < 2) return (string)($parts[0] ?? '');
    $last = array_pop($parts);
    return implode(', ', $parts).' and '.$last;
}

/* ---------- the welcome series ---------- */

/* Day 0: the welcome, with the welcome code when one runs and this reader may have it. */
function email_tpl_welcome(string $name, string $email = '', string $country = ''): array
{
    $code = email_lead_code($email);
    $blocks = [eui_p('Thanks for joining us.')];
    if ($code) {
        /* a percent code comes off single bottles only; free shipping covers the whole order */
        $blocks[] = email_lead_code_block(
            eui_p('Here is your welcome code:'),
            eui_code($code['code'], ucfirst($code['line'])),
            eui_p('Enter it in your bag at checkout.'.(email_lead_code_freeship($code) ? '' : ' It comes off single bottles; packs already carry their own price.'))
        );
    }
    $blocks[] = eui_p('Every Upward formula is built around one goal, and every ingredient is named on the label. Start with the goal that matters most to you:');
    $blocks[] = eui_goal_grid($country);
    $freeship = email_lead_code_freeship($code);
    $subject = !$code ? 'Welcome to Upward' : ($freeship ? 'Your free shipping code is inside' : 'Your '.(int)($code['promo']['value'] ?? 0).'% welcome code is inside');
    $html = email_render([
        'heading' => 'Welcome to Upward',
        'eyebrow' => 'Welcome',
        'preheader' => $code ? 'Use '.$code['code'].' on your first order. Here is how to pick your formula.' : 'One goal per formula, every ingredient named. Start here.',
        'hero' => email_lead_hero('people-home-hero.jpg', 'A smiling woman holding a glass of water in her kitchen', '/m/shop.php'),
        'greeting' => email_first_name($name),
        'blocks' => $blocks,
        'cta' => ['label' => 'Shop by goal', 'url' => '/m/shop.php'],
        'cta2' => ['label' => 'Not sure? Take the 60-second quiz', 'url' => '/m/quiz.php'],
        'signoff' => true,
    ]);
    return [$subject, $html, email_lead_check($code)];
}

/* The free guide from m/free.php: three short parts, sent at once. The welcome code is added only for a subscriber the
   welcome series may write to. */
function email_tpl_free_guide(string $name, string $email = '', string $country = ''): array
{
    $part1 = email_lead_post_url('read-a-supplement-facts-label');
    $part2 = email_lead_post_url('inside-our-formulas');
    $blocks = [
        eui_p('Here is the guide you asked for, in three short parts.'),
        eui_steps([
            ['title' => 'How to read a Supplement Facts label', 'text' => 'What the serving size and the amounts tell you, in about a minute.', 'link' => ['Read part 1', $part1]],
            ['title' => 'What goes into our formulas', 'text' => 'Every ingredient we use, named, and why it is there.', 'link' => ['Read part 2', $part2]],
            ['title' => 'Match a formula to your goal', 'text' => 'Seven quick questions point you to the one formula built for what you want to work on.', 'link' => ['Take the quiz', '/m/quiz.php']],
        ]),
        eui_p('Want to go deeper on one ingredient? Our ingredient guide covers each one and the research behind it. '.eui_link('Browse ingredients', '/m/ingredients.php')),
    ];
    $mayOffer = $email === '' || (function_exists('consent_ok') && consent_ok($email) && marketing_program_approved('brand_welcome', 'v1'));
    $code = $mayOffer ? email_lead_code($email) : null;
    if ($code) $blocks[] = email_lead_code_block(eui_p('When you are ready, here is a welcome code:'), eui_code($code['code'], ucfirst($code['line'])));
    $html = email_render([
        'heading' => 'The Honest Supplement Guide',
        'eyebrow' => 'Your free guide',
        'preheader' => 'How to read a label, what goes into our formulas, and how to match a formula to your goal.',
        'hero' => email_lead_hero('people-quality.jpg', 'A woman reading the label on a supplement bottle', $part1),
        'greeting' => email_first_name($name),
        'blocks' => $blocks,
        'cta' => ['label' => 'Read part 1', 'url' => $part1],
        'signoff' => true,
    ]);
    return ['Your Honest Supplement Guide', $html, email_lead_check($code)];
}

/* Day 2 (day 3 after the free guide): find your formula. Skipped for anyone who already took the quiz. */
function email_tpl_welcome_find(string $name, string $email = '', string $country = ''): array
{
    $code = email_lead_code($email);
    $html = email_render([
        'heading' => 'Not sure where to start?',
        'eyebrow' => 'Find your formula',
        'preheader' => 'Seven questions. One formula built for your goal.',
        'greeting' => email_first_name($name),
        'blocks' => [
            eui_p('Most people come to us with one goal in mind. The quiz asks seven quick questions and shows you the formula built for it, how to take it, and the guide to read first.'),
            eui_goal_grid($country),
            email_lead_code_reminder($code),
        ],
        'cta' => ['label' => 'Take the quiz', 'url' => '/m/quiz.php'],
        'cta2' => ['label' => 'Or browse every formula', 'url' => '/m/shop.php'],
        'signoff' => true,
    ]);
    return ['Which formula is yours? 60 seconds', $html, email_lead_check($code)];
}

/* Day 5: what goes into a formula, and how to read the label. */
function email_tpl_welcome_science(string $name, string $email = '', string $country = ''): array
{
    @include_once __DIR__.'/trust.php';
    $code = email_lead_code($email);
    $reports = function_exists('lab_report_count') ? lab_report_count() : 0;
    $steps = [
        ['title' => 'The names', 'text' => 'Every ingredient is listed on the label.'],
        ['title' => 'The amounts', 'text' => 'Where a formula lists an amount, it is the amount in each serving. Where a formula uses a blend, the label says so and gives the blend total.'],
    ];
    if ($reports > 0) {
        $steps[] = ['title' => 'The lab reports', 'text' => $reports === 1 ? '1 lab report is published on our site, so you can check it yourself.' : $reports.' lab reports are published on our site, so you can check them yourself.'];
    }
    $html = email_render([
        'heading' => 'Read the label before you buy',
        'eyebrow' => 'Inside the bottle',
        'preheader' => $reports > 0 ? 'Named ingredients, label amounts, and lab reports you can read.' : 'Named ingredients and label amounts, on every product page.',
        'hero' => email_lead_hero('people-quality.jpg', 'A woman reading the label on a supplement bottle', '/m/quality.php'),
        'greeting' => email_first_name($name),
        'blocks' => [
            eui_p('Every Upward product page shows the full Supplement Facts panel before you buy. Here is what to look for:'),
            eui_steps($steps),
            eui_p('Our ingredient guide explains each one and the research behind it. '.eui_link('Browse ingredients', '/m/ingredients.php')),
            email_lead_code_reminder($code),
        ],
        'cta' => ['label' => 'See how we make them', 'url' => '/m/quality.php'],
        'cta2' => ['label' => 'Read: Inside our formulas', 'url' => email_lead_post_url('inside-our-formulas')],
        'signoff' => true,
    ]);
    return ['What goes into an Upward formula', $html, email_lead_check($code)];
}

/* Day 9: how to take it, Mix & save and Smartship (each only when it runs), and the birthday ask. $birthdayUrl is the
   signed "add my birthday" link ('' when the birthday is known or the birthday note is off). */
function email_tpl_welcome_howto(string $name, string $email = '', string $country = '', string $birthdayUrl = '', bool $birthdayGift = false): array
{
    @include_once __DIR__.'/offers.php';
    @include_once __DIR__.'/smartship.php';
    $code = email_lead_code($email);
    $steps = [['title' => 'Follow the label', 'text' => 'Most of our formulas are two capsules a day, preferably with a meal. The exact directions are on every bottle and every product page.']];
    $parts = ['Label directions'];
    $routine = function_exists('routine_statement_in') ? routine_statement_in($country) : '';   /* only where the offer runs for this reader */
    if ($routine !== '') { $steps[] = ['title' => 'Save when you mix', 'text' => $routine.'.']; $parts[] = 'Mix & save'; }
    $countryRow = ($country !== '' && function_exists('country_get')) ? country_get($country) : null;
    /* the saving checkout charges (Admin > Pricing), as email_smartship_line() shows it */
    $pct = ($countryRow && function_exists('smartship_offered') && smartship_offered($countryRow) && function_exists('smartship_display_percent')) ? (float)(smartship_display_percent($countryRow) ?? 0) : 0.0;
    if ($pct > 0) {
        $steps[] = ['title' => 'Smartship', 'text' => rtrim(rtrim(number_format($pct, 1), '0'), '.').'% off every delivery, a reminder before each one, and you can pause or cancel online any time.'];
        $parts[] = 'Smartship';
    }
    $count = count($steps);
    $intro = 'A routine is easier to keep when it is simple. '.[1 => 'One thing that helps:', 2 => 'Two things that help:', 3 => 'Three things that help:'][$count];
    $blocks = [eui_p($intro), eui_steps($steps)];
    if ($birthdayUrl !== '') $blocks[] = eui_p('Add your birthday and we will send you a note on the day'.($birthdayGift ? ', with a gift' : '').'. '.eui_link('Add my birthday', $birthdayUrl));
    $blocks[] = email_lead_code_reminder($code);
    $html = email_render([
        'heading' => 'Make it part of your day',
        'eyebrow' => 'Make it a routine',
        'preheader' => $count > 1 ? email_lead_join($parts).'.' : 'The label directions for every formula.',
        'greeting' => email_first_name($name),
        'blocks' => $blocks,
        'cta' => ['label' => 'Build my routine', 'url' => '/m/shop.php'],
        'signoff' => true,
    ]);
    return [$count > 1 ? 'How to take it, and how to pay less' : 'How to make it part of your day', $html, email_lead_check($code)];
}

/* Day 14: why people choose Upward. Figures only when they are real (100 orders or more; a money-back window that is
   switched on; published lab reports), and one approved review that passes the claims filter, or none. $review is
   ['text' => ..., 'who' => ...]. */
function email_tpl_welcome_proof(string $name, string $email = '', string $country = '', ?array $review = null): array
{
    @include_once __DIR__.'/trust.php';
    $code = email_lead_code($email);
    $numbers = function_exists('brand_numbers') ? brand_numbers() : ['orders' => 0, 'since' => 0];
    $days = function_exists('money_back_days') ? money_back_days() : 0;
    $reports = function_exists('lab_report_count') ? lab_report_count() : 0;
    $stats = [];
    $facts = [];
    if ((int)($numbers['orders'] ?? 0) >= 100) {
        $since = (int)($numbers['since'] ?? 0) > 0 ? ' since '.(int)$numbers['since'] : '';
        $stats[] = ['number' => number_format((int)$numbers['orders']).'+', 'label' => 'orders shipped'.$since];
        $facts[] = number_format((int)$numbers['orders']).'+ orders shipped'.$since;
    }
    if ($days > 0) { $stats[] = ['number' => $days.'-day', 'label' => 'money-back guarantee']; $facts[] = 'a '.$days.'-day money-back guarantee'; }
    if ($reports > 0) { $stats[] = ['number' => (string)$reports, 'label' => $reports === 1 ? 'published lab report' : 'published lab reports']; $facts[] = $reports === 1 ? 'a published lab report' : 'published lab reports'; }
    $blocks = [];
    if ($stats) $blocks[] = eui_stats($stats);
    if ($review && trim((string)($review['text'] ?? '')) !== '') $blocks[] = eui_quote((string)$review['text'], (string)($review['who'] ?? ''));
    $blocks[] = eui_p('Every formula names its ingredients on the label, and the full panel is on each product page before you buy.');
    $blocks[] = email_lead_code_reminder($code);
    $html = email_render([
        'heading' => 'What you can count on',
        'eyebrow' => 'Why Upward',
        'preheader' => $facts ? ucfirst(implode(', ', $facts)).'.' : 'Every ingredient named, and the full label before you buy.',
        'hero' => email_lead_hero('hero-group.jpg', 'Six Upward bottles on a wooden table', '/m/shop.php'),
        'greeting' => email_first_name($name),
        'blocks' => $blocks,
        'cta' => ['label' => 'Shop the formulas', 'url' => '/m/shop.php'],
        'signoff' => true,
    ]);
    return ['Why people choose Upward', $html, email_lead_check($code)];
}

/* Day 18: the last call for the welcome code, only while it has an end date inside the next seven days (null
   otherwise). The date and time are in the reader's zone. */
function email_tpl_welcome_lastcall(string $name, string $email = '', string $country = ''): ?array
{
    $code = email_lead_code($email);
    $ends = ($code && !empty($code['promo']['ends_at'])) ? email_moment((string)$code['promo']['ends_at']) : null;
    if (!$code || !$ends) return null;
    $zone = email_country_zone($country);
    try { $local = $ends->setTimezone(new DateTimeZone($zone)); } catch (Throwable $e) { $local = $ends; }
    $short = $local->format('M j');
    $date = $local->format('M j, Y');
    $time = email_time($ends, $zone);
    $html = email_render([
        'heading' => 'Your code ends '.$short,
        'preheader' => $code['code'].' '.email_lead_code_verb($code).' '.$code['line'].' until '.$date.' at '.$time.'.',
        'greeting' => email_first_name($name),
        'blocks' => [
            eui_p('A quick reminder: your welcome code <b>'.esc($code['code']).'</b> '.email_lead_code_verb($code).' '.esc($code['line']).' and ends on '.esc($date).' at '.esc($time).'.'),
            eui_code($code['code'], ucfirst($code['line'])),
            eui_p('Enter it in your bag at checkout.'),
        ],
        'cta' => ['label' => 'Use my code', 'url' => '/m/shop.php'],
        'signoff' => true,
    ]);
    return ['Your welcome code ends '.$short, $html, 'promo:'.$code['code']];
}

/* ---------- the quiz follow-up ---------- */

/* What a quiz follow-up shows of the formula: the product card view (null when it is not on sale), the button and the
   label's directions. $rec is quiz_recommend(). */
function email_lead_quiz_product(array $rec, string $country): array
{
    $name = (string)($rec['entry']['name'] ?? '');
    $sku = (string)($rec['entry']['sku'] ?? '');
    $pid = !empty($rec['primary']) ? (int)$rec['primary']['product_id'] : 0;
    $view = $pid ? email_product_view($pid, $country) : null;
    if ($view && trim((string)$view['name']) === '') $view['name'] = $name;
    $use = !empty($rec['primary']) ? email_label_use((array)$rec['primary']) : ($sku !== '' ? email_label_use(['sku' => $sku]) : '');
    return ['name' => $name, 'sku' => $sku, 'pid' => $pid, 'view' => $view, 'use' => $use];
}

/* Day 1 after the quiz: what they told us, the formula built for it with its lead, outcome and directions, the saving,
   the welcome code when they may use it, the goal guide and the money-back line. $row is the m_quiz_answers record
   (goal, detail, email, created_at), $rec is quiz_recommend(). */
function email_tpl_quiz_followup(array $row, array $rec, string $country = '', string $name = ''): array
{
    @include_once __DIR__.'/offers.php';
    @include_once __DIR__.'/trust.php';
    $goal = (string)($row['goal'] ?? '');
    $echo = (string)(function_exists('quiz_problems') ? (quiz_problems()[$goal]['echo'] ?? 'your goal') : 'your goal');
    $clause = function_exists('quiz_detail_clause') ? (string)quiz_detail_clause($goal, (string)($row['detail'] ?? '')) : '';
    $when = 'When you took our quiz, you told us about';
    $taken = email_moment((string)($row['created_at'] ?? ''));
    if ($taken) {
        $zone = new DateTimeZone(email_country_zone($country));
        if ($taken->setTimezone($zone)->format('Y-m-d') === email_now()->setTimezone($zone)->modify('-1 day')->format('Y-m-d')) $when = 'Yesterday you told us about';
    }
    $p = email_lead_quiz_product($rec, $country);
    $outcome = function_exists('product_outcome') && $p['sku'] !== '' ? product_outcome($p['sku']) : ['promise' => '', 'outcome' => '', 'lead' => ''];
    $promise = trim((string)$outcome['promise']);
    $code = email_lead_code((string)($row['email'] ?? ''));
    $blocks = [eui_p(esc($when.' '.$echo.$clause).'. Based on your answers, here is where we would start.')];
    if ($p['view']) $blocks[] = eui_product($p['view']);
    $lead = trim((string)$outcome['lead']);
    $result = trim((string)$outcome['outcome']);
    if ($lead !== '' || $result !== '') $blocks[] = eui_p(trim(($lead !== '' ? esc($lead) : '').($result !== '' ? ' '.esc(rtrim($result, '.')).'.&dagger;' : '')));
    if ($p['use'] !== '') $blocks[] = eui_p('<b>How to take it:</b> '.esc($p['use']));
    $routine = function_exists('routine_statement_in') ? routine_statement_in($country) : '';   /* only where the offer runs for this reader */
    if ($routine !== '') $blocks[] = eui_p(esc($routine).'.');
    $blocks[] = email_lead_code_reminder($code);
    if (!empty($rec['learn']) && function_exists('learn_url')) $blocks[] = eui_p('Read how it works first: '.eui_link((string)$rec['learn']['title'], learn_url((string)$rec['learn']['slug'])).'.');
    $money = function_exists('money_back_line') ? money_back_line() : '';
    if ($money !== '') $blocks[] = eui_p('Every order is backed by our '.esc($money).'.');
    $price = $p['view'] ? trim((string)$p['view']['price_text']) : '';
    $cta = $p['view'] ? ['label' => 'Get '.$p['name'].($price !== '' ? ' · '.$price : ''), 'url' => (string)$p['view']['url']] : ['label' => 'Shop Upward', 'url' => '/m/shop.php'];
    $html = email_render([
        /* the promise is a structure/function claim: its dagger points to the FDA statement in the footer */
        'heading' => $promise !== '' ? rtrim($promise)."\u{2020}" : 'Your quiz result',
        'eyebrow' => 'Your quiz result',
        'preheader' => 'Based on your answers, here is where we would start, and how to take it.',
        'greeting' => email_first_name($name),
        'blocks' => $blocks,
        'cta' => $cta,
        'signoff' => true,
    ]);
    $subject = $promise !== '' ? rtrim($promise, '.').': meet '.$p['name'] : 'Your quiz result: '.$p['name'];
    return [$subject, $html, email_lead_check($code)];
}

/* Day 4 after the quiz: a straight answer to what held them back before (their quiz answer), priced in their currency.
   null when they gave no answer to that question. */
function email_tpl_quiz_objection(array $row, array $rec, string $country = '', string $currency = 'USD', string $name = ''): ?array
{
    @include_once __DIR__.'/trust.php';
    $objection = (string)($row['objection'] ?? '');
    $phrases = ['notsure' => 'not being sure it works', 'price' => 'the price', 'pills' => 'too many pills', 'forget' => 'forgetting to take them'];
    if ($objection === '' || !function_exists('quiz_objection_answer') || ($objection !== 'new' && !isset($phrases[$objection]))) return null;
    $p = email_lead_quiz_product($rec, $country);
    [, $answer] = quiz_objection_answer($objection, $rec, $currency, $country !== '' && function_exists('country_get') ? country_get($country) : null);   /* built by the scheduler: the reader's country, not the job's */
    $opening = $objection === 'new' ? 'When you took the quiz, you told us you are new to this.' : 'When you took the quiz, you told us what held you back before: '.$phrases[$objection].'.';
    $blocks = [eui_p(esc($opening)), eui_p(esc((string)$answer))];
    $money = function_exists('money_back_line') ? money_back_line() : '';
    if ($money !== '' && stripos((string)$answer, 'money-back') === false) $blocks[] = eui_p('Every order is backed by our '.esc($money).'.');
    if ($p['view']) $blocks[] = eui_product($p['view']);
    $html = email_render([
        'heading' => 'The question you asked',
        'eyebrow' => 'Your quiz result',
        'preheader' => 'You told us what held you back. Here is our answer.',
        'greeting' => email_first_name($name),
        'blocks' => $blocks,
        'cta' => $p['view'] ? ['label' => 'See '.$p['name'], 'url' => (string)$p['view']['url']] : ['label' => 'Shop Upward', 'url' => '/m/shop.php'],
        'signoff' => true,
    ]);
    return ['A straight answer about '.$p['name'], $html, ''];
}

/* ---------- the monthly journal ---------- */

/* The Upward Journal: the newest posts since the last issue (at most three), each with its title, a short summary and a
   link. $posts are published m_content_news rows (slug, title, summary), newest first; $issue is the issue date. */
function email_tpl_journal(array $posts, string $name, DateTimeImmutable $issue): ?array
{
    $posts = array_slice(array_values(array_filter($posts, static fn($p) => is_array($p) && trim((string)($p['title'] ?? '')) !== '' && trim((string)($p['slug'] ?? '')) !== '')), 0, 3);
    if (!$posts) return null;
    $titles = array_map(static fn($p) => eu_no_dashes(trim((string)$p['title'])), $posts);
    $blocks = [];
    foreach ($posts as $i => $post) {
        $url = '/m/blog.php?post='.rawurlencode((string)$post['slug']);
        $summary = trim((string)preg_replace('/\s+/u', ' ', strip_tags((string)($post['summary'] ?? ''))));
        if (mb_strlen($summary) > 160) {
            $cut = mb_substr($summary, 0, 160);
            $space = mb_strrpos($cut, ' ');
            $summary = rtrim(mb_substr($cut, 0, $space !== false ? $space : 160), ' ,.;:').'...';
        }
        $blocks[] = eui_p('<b>'.eui_link($titles[$i], $url).'</b>'.($summary !== '' ? '<br>'.esc($summary) : '').'<br>'.eui_link('Read it', $url));
    }
    $also = array_slice($titles, 1);
    $html = email_render([
        'heading' => 'New this month',
        'eyebrow' => 'The Upward Journal · '.$issue->format('F Y'),
        'preheader' => $also ? 'Also this month: '.email_lead_join($also).'.' : 'New from the Upward journal.',
        'greeting' => email_first_name($name),
        'blocks' => $blocks,
        'cta' => ['label' => 'Read the journal', 'url' => '/m/blog.php'],
        'signoff' => true,
    ]);
    return [$titles[0], $html, ''];
}

/* The yearly list check (sunset_ask): a subscriber who has not opened, clicked or bought in 180 days is asked once whether
   they still want marketing email. One click keeps them; no answer in 14 days stops it. */
function email_tpl_sunset_ask(string $name, string $stayUrl, string $unsubscribeUrl): ?array
{
    if ($stayUrl === '' || $unsubscribeUrl === '') return null;
    $html = email_render([
        'heading' => 'Should we keep writing?',
        'eyebrow' => 'A quick question',
        'preheader' => 'One click keeps you on the list.',
        'greeting' => email_first_name($name),
        'blocks' => [
            eui_p('We have not heard from you in a while, and we only want to send email you want to read.'),
            eui_p('To keep getting our emails, click below. If we do not hear from you in 14 days, we will stop sending marketing email. Your order and account emails will still come.'),
        ],
        'cta' => ['label' => 'Yes, keep me on the list', 'url' => $stayUrl],
        'cta2' => ['label' => 'Unsubscribe now', 'url' => $unsubscribeUrl],
        'signoff' => true,
    ]);
    return ['Do you still want our emails?', $html, ''];
}

/* ---------- win-back ---------- */

/* "M j, Y" of a database time in the reader's zone ('' when unknown). */
function email_lead_local_date(string $when, string $zone): string
{
    $moment = email_moment($when);
    if (!$moment) return '';
    try { return $moment->setTimezone(new DateTimeZone($zone))->format('M j, Y'); } catch (Throwable $e) { return $moment->format('M j, Y'); }
}

/* The win-back code the owner chose (Admin > Emails > Settings, winback_offer_code) as ['code', 'line', 'check'], or null
   when none is set, promotions are off, the code is not live or this reader may not use it. A first-order code, a
   personal code or a single-use code is never offered here. The line says what it takes off, any minimum (in dollars
   for a reader who pays in dollars) and the end date: "Use BACK10 for 10% off, through Jan 9, 2027." */
function email_winback_offer(string $email, string $country, string $zone): ?array
{
    @include_once __DIR__.'/offers.php';
    if (!function_exists('promo_lookup') || !function_exists('promotions_enabled') || !promotions_enabled()) return null;
    $code = (string)email_setting_value('winback_offer_code');
    if ($code === '') return null;
    $promo = promo_lookup($code);
    if ($country !== '' && !promo_works_in($promo, country_get($country))) return null;   /* never a code the reader's country does not take */
    if (!$promo || !empty($promo['first_order_only']) || trim((string)($promo['assigned_email'] ?? '')) !== '' || !empty($promo['single_use'])) return null;
    if ($email !== '' && function_exists('promo_first_order_blocked') && promo_first_order_blocked($promo, $email, '')) return null;
    if ((string)($promo['kind'] ?? '') === 'freeship') $what = 'free shipping';
    elseif ((int)($promo['value'] ?? 0) > 0) $what = (int)$promo['value'].'% off';
    else return null;
    $line = 'Use '.$code.' for '.$what;
    $min = (float)($promo['min_subtotal'] ?? 0);
    if ($min > 0) {
        $countryRow = ($country !== '' && function_exists('country_get')) ? country_get($country) : null;
        $currency = strtoupper((string)($countryRow['currency'] ?? ''));
        $line .= ($currency === 'USD' && function_exists('money_in')) ? ' on orders of '.money_in($min, 'USD').' or more' : ' (a minimum order applies)';
    }
    $ends = !empty($promo['ends_at']) ? email_lead_local_date((string)$promo['ends_at'], $zone) : '';
    if ($ends !== '') $line .= ', through '.$ends;
    return ['code' => $code, 'line' => $line.'.', 'check' => 'promo:'.$code];
}

/* The product a win-back shows: the card view when the product from the last order is still on sale, else null. */
function email_lead_winback_view(array $order, string $country): ?array
{
    $pid = (int)($order['pid'] ?? 0);
    if ($pid <= 0 || !function_exists('product') || !product($pid)) return null;
    $view = email_product_view($pid, $country);
    if (trim((string)$view['name']) === '') $view['name'] = trim((string)($order['product'] ?? ''));
    return trim((string)$view['name']) !== '' && (string)$view['url'] !== '' ? $view : null;
}

/* Win-back 1: when the last order's supply has run out (journey_winback_order() gives $order: ref, paid_at, product,
   pid, program_only, supply_end). Names the product and when it ran out, shows it to reorder with the saving, the
   owner's win-back code when one is set and the money-back line. */
function email_tpl_winback(string $name, string $email, string $country, array $order, string $zone = '', ?DateTimeImmutable $now = null): array
{
    @include_once __DIR__.'/offers.php';
    @include_once __DIR__.'/trust.php';
    $zone = $zone !== '' ? $zone : email_country_zone($country);
    $now = $now ?? email_now();
    $first = email_first_name($name);
    $product = trim((string)($order['product'] ?? ''));
    $paid = (string)($order['paid_at'] ?? '');
    $view = email_lead_winback_view($order, $country);
    $blocks = [];
    $paidDate = $paid !== '' ? email_lead_local_date($paid, $zone) : '';
    $endMoment = email_moment((string)($order['supply_end'] ?? ''));
    if ($product !== '' && $paidDate !== '') {
        $line = 'Your last order was '.$product.' on '.$paidDate.'.';
        if ($endMoment && $endMoment < $now) $line .= ' By our count, that supply ran out around '.email_lead_local_date((string)$order['supply_end'], $zone).'.';
        $blocks[] = eui_p(esc($line));
    } else {
        $paidMoment = email_moment($paid);
        $months = 0;
        if ($paidMoment && $paidMoment < $now) {
            $gap = $paidMoment->diff($now);
            $months = $gap->y * 12 + $gap->m;
        }
        $blocks[] = eui_p($months >= 2 ? 'It has been '.$months.' months since your last order.' : 'It has been a while since your last order.');
    }
    if ($view) $blocks[] = eui_product($view);
    $routine = function_exists('routine_statement_in') ? routine_statement_in($country) : '';   /* only where the offer runs for this reader */
    if ($routine !== '') $blocks[] = eui_p(esc($routine).'.');
    $offer = email_winback_offer($email, $country, $zone);
    if ($offer) $blocks[] = eui_code($offer['code'], $offer['line']);
    $money = function_exists('money_back_line') ? money_back_line() : '';
    if ($money !== '') $blocks[] = eui_p('Every order is backed by our '.esc($money).'.');
    $html = email_render([
        'heading' => 'Ready to pick it back up?',
        'eyebrow' => 'Welcome back',
        'preheader' => $product !== '' ? 'Your '.$product.' likely ran out. Here is how to pick it back up.' : 'Your last order was a while ago. Here is how to pick it back up.',
        'greeting' => $first,
        'blocks' => $blocks,
        'cta' => $view ? ['label' => 'Reorder '.$view['name'], 'url' => (string)$view['url']] : ['label' => 'Shop Upward', 'url' => '/m/shop.php'],
        'cta2' => $view ? ['label' => 'Or see everything we make', 'url' => '/m/shop.php'] : null,
        'signoff' => true,
    ]);
    return [$first !== '' ? 'It has been a while, '.$first : 'It has been a while', $html, $offer ? $offer['check'] : ''];
}

/* Win-back 2, 30 days after the first: the last note about their routine for now, an open door to reply, and the way
   back to their product. */
function email_tpl_winback2(string $name, string $email, string $country, array $order): array
{
    @include_once __DIR__.'/trust.php';
    $view = email_lead_winback_view($order, $country);
    $blocks = [
        eui_p('This is our last note about your routine for now.'),
        eui_p('If something did not work for you, reply and tell us. A person on our team reads every reply.'),
        eui_p($view
            ? 'When you are ready to start again, your '.eui_link((string)$view['name'], (string)$view['url']).' is one click away.'
            : 'When you are ready to start again, everything we make is one click away.'),
    ];
    $money = function_exists('money_back_line') ? money_back_line() : '';
    if ($money !== '') $blocks[] = eui_p('Every order is backed by our '.esc($money).'.');
    $html = email_render([
        'heading' => 'We are still here',
        'preheader' => 'Our last note about your routine for now.',
        'hero' => email_lead_hero('people-contact.jpg', 'A smiling man wearing a headset', '/m/shop.php'),
        'greeting' => email_first_name($name),
        'blocks' => $blocks,
        'cta' => ['label' => 'Shop Upward', 'url' => '/m/shop.php'],
        'signoff' => true,
    ]);
    return ['Still here when you need us', $html, ''];
}

/* ---------- the birthday note ---------- */

/* On the birthday. $promo is the reader's own gift code (m_promos row: kind, value, ends_at) or null for the note alone.
   What the gift takes off and the last day come from the code. */
function email_tpl_birthday(string $name, ?array $promo, string $zone): array
{
    $first = email_first_name($name);
    $code = $promo ? strtoupper(trim((string)($promo['code'] ?? ''))) : '';
    $gift = '';
    if ($code !== '') {
        if ((string)($promo['kind'] ?? '') === 'freeship') $gift = 'Free shipping on your next order';
        elseif ((int)($promo['value'] ?? 0) > 0) $gift = (int)$promo['value'].'% off your next order';
    }
    $until = ($gift !== '' && !empty($promo['ends_at'])) ? email_lead_local_date((string)$promo['ends_at'], $zone) : '';
    if ($gift === '' || $until === '') {
        $html = email_render([
            'heading' => $first !== '' ? 'Happy birthday, '.$first : 'Happy birthday',
            'eyebrow' => 'Happy birthday',
            'preheader' => 'Wishing you a great year ahead.',
            'greeting' => $first,
            'blocks' => [
                eui_p('Everyone at Upward wishes you a happy birthday and a great year ahead.'),
                eui_p('Thank you for being part of Upward.'),
            ],
            'cta' => ['label' => 'Visit Upward', 'url' => '/m/index.php'],
            'signoff' => true,
        ]);
        return [$first !== '' ? 'Happy birthday, '.$first : 'Happy birthday from Upward', $html, ''];
    }
    $html = email_render([
        'heading' => $first !== '' ? 'Happy birthday, '.$first : 'Happy birthday',
        'eyebrow' => 'Happy birthday',
        'preheader' => $gift.' with code '.$code.', good until '.$until.'.',
        'greeting' => $first,
        'blocks' => [
            eui_p('Everyone at Upward wishes you a happy birthday and a great year ahead.'),
            email_lead_code_block(eui_code($code, $gift), eui_p('Good until '.esc($until).'. One use, just for you.')),
            eui_p('Thank you for being part of Upward.'),
        ],
        'cta' => ['label' => 'Use my gift', 'url' => '/m/shop.php'],
        'signoff' => true,
    ]);
    return [$first !== '' ? 'Happy birthday, '.$first.'. A gift inside' : 'Happy birthday from Upward. A gift inside', $html, 'promo:'.$code];
}
