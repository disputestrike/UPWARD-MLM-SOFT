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

/* "Your welcome code WELCOME15 takes 15% off your first order." ('' without a code) */
function email_lead_code_reminder(?array $code): string
{
    if (!$code) return '';
    return email_lead_code_block(eui_p('Your welcome code <b>'.esc($code['code']).'</b> takes '.esc($code['line']).'.'));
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
        $blocks[] = email_lead_code_block(
            eui_p('Here is your welcome code:'),
            eui_code($code['code'], ucfirst($code['line'])),
            eui_p('Enter it in your bag at checkout. It comes off single bottles; packs already carry their own price.')
        );
    }
    $blocks[] = eui_p('Every Upward formula is built around one goal, and every ingredient is named on the label. Start with the goal that matters most to you:');
    $blocks[] = eui_goal_grid($country);
    $freeship = $code && (string)($code['promo']['kind'] ?? '') === 'freeship';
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
    $routine = function_exists('routine_statement') ? routine_statement() : '';
    if ($routine !== '') { $steps[] = ['title' => 'Save when you mix', 'text' => $routine.'.']; $parts[] = 'Mix & save'; }
    $countryRow = ($country !== '' && function_exists('country_get')) ? country_get($country) : null;
    $pct = ($countryRow && function_exists('smartship_offered') && smartship_offered($countryRow) && function_exists('subscription_discount_percent')) ? (float)subscription_discount_percent() : 0.0;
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
        'preheader' => $code['code'].' takes '.$code['line'].' until '.$date.' at '.$time.'.',
        'greeting' => email_first_name($name),
        'blocks' => [
            eui_p('A quick reminder: your welcome code <b>'.esc($code['code']).'</b> takes '.esc($code['line']).' and ends on '.esc($date).' at '.esc($time).'.'),
            eui_code($code['code'], ucfirst($code['line'])),
            eui_p('Enter it in your bag at checkout.'),
        ],
        'cta' => ['label' => 'Use my code', 'url' => '/m/shop.php'],
        'signoff' => true,
    ]);
    return ['Your welcome code ends '.$short, $html, 'promo:'.$code['code']];
}
