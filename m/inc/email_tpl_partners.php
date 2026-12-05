<?php
/*
 * The emails for people who asked about the Brand Partner program and for Brand Partners: the two notes after a
 * contact-form question (how the program works, any questions), the first month of a new partner (days 1, 2, 7, 14 and
 * 30; day 0 is the Business Center welcome, business_claim) and the partner birthday note.
 *
 * They go only where the Brand Partner program runs (country_mlm(), country_member_in_program()): Nigeria today. Each
 * returns [subject, html, check_ref] (or null). No email here names an income, a rank reward or an earning: the plan
 * and the income disclosure are linked, never summarized. House rules: tests/email_copy_test.php.
 */

/* ---------- shared pieces ---------- */

/* The name of a country from Admin > Countries ('' when unknown). */
function email_partner_country_name(string $cc): string
{
    $country = ($cc !== '' && function_exists('country_get')) ? country_get($cc) : null;
    return trim((string)($country['name'] ?? ''));
}

/* ---------- people who asked about the program (partner_applicant_v1) ---------- */

/* Three days after the question: how joining works where they live, with the compensation plan and the income
   disclosure linked, never summarized. */
function email_tpl_partner_applicant1(string $name, string $country): ?array
{
    $place = email_partner_country_name($country);
    if ($place === '') return null;
    $html = email_render([
        'heading' => 'How it works',
        'preheader' => 'The steps, the plan and the income disclosure.',
        'greeting' => email_first_name($name),
        'blocks' => [
            eui_p('You asked about becoming an Upward Brand Partner. Here is how it works in '.esc($place).':'),
            eui_steps([
                ['title' => 'Find a sponsor', 'text' => 'You join through a Brand Partner who sponsors you. If you do not know one, reply and we will connect you.'],
                ['title' => 'Read before you decide', 'text' => 'Read the compensation plan and the income disclosure, so you know how the plan works and what partners earn.'],
                ['title' => 'Your Business Center', 'text' => 'Once you join, you get a Business Center to see your team, orders, statements and payouts.'],
            ]),
        ],
        'cta' => ['label' => 'Read the income disclosure', 'url' => '/m/income-disclosure.php'],
        'cta2' => ['label' => 'Brand Partners page', 'url' => '/m/brand-partners.php'],
        'signoff' => true,
    ]);
    return ['How the Upward Brand Partner program works', $html, ''];
}

/* Ten days after the question: any questions, answered by a person. */
function email_tpl_partner_applicant2(string $name): array
{
    $html = email_render([
        'heading' => 'Any questions?',
        'preheader' => 'Reply to this email and a person on our team will answer.',
        'greeting' => email_first_name($name),
        'blocks' => [
            eui_p('Last week you asked about the Brand Partner program. If you have questions, reply to this email and a person on our team will answer.'),
            eui_p('When you are ready, the Brand Partners page explains how to join.'),
        ],
        'cta' => ['label' => 'Brand Partners page', 'url' => '/m/brand-partners.php'],
        'signoff' => true,
    ]);
    return ['Any questions about becoming a Brand Partner?', $html, ''];
}

/* ---------- a new Brand Partner's first month (partner_onboarding_v1) ---------- */

/* Day 1: three things to do in the first week. */
function email_tpl_po_day1(string $name): array
{
    $html = email_render([
        'heading' => 'Start here',
        'preheader' => 'Three things to do this week.',
        'greeting' => email_first_name($name),
        'blocks' => [
            eui_p('Welcome to the team. Three things to do this week:'),
            eui_steps([
                ['title' => 'Activate your Business Center', 'text' => 'If you have not yet, set your password. Your Business Center is where you see your team, orders, statements and payouts.'],
                ['title' => 'Read the plan', 'text' => 'Read the compensation plan and the income disclosure, so you know how the plan works.',
                    'link' => ['Read the income disclosure', '/m/income-disclosure.php']],
                ['title' => 'Learn the formulas', 'text' => 'Start with the one you use yourself. Read its label and its guide.'],
            ]),
        ],
        'cta' => ['label' => 'Open the Business Center', 'url' => '/m/business-login.php'],
        'signoff' => true,
    ]);
    return ['Your first week as a Brand Partner', $html, ''];
}

/* The daily formulas of the lineup (product_lineup(), no short program), each with its page (the guide when it is not
   on sale) and its one promise. */
function email_partner_formula_list(): string
{
    if (!function_exists('product_lineup')) return '';
    $rows = [];
    if (function_exists('products') && function_exists('facts_sku')) {
        foreach ((array)products(" where product_name<>'' and status<>'0' and price>0 ") as $p) {
            $sku = facts_sku($p);
            if ($sku !== '' && !isset($rows[$sku])) $rows[$sku] = $p;
        }
    }
    $out = '';
    foreach (product_lineup() as $entry) {
        $sku = (string)$entry['sku'];
        if (function_exists('product_program') && product_program($sku)) continue;
        $promise = trim((string)(function_exists('product_outcome') ? product_outcome($sku)['promise'] : ''));
        $url = isset($rows[$sku]) ? '/m/product.php?id='.(int)$rows[$sku]['product_id'] : '';
        if ($url === '' && function_exists('learn_for_goal') && ($guide = learn_for_goal((string)$entry['goal']))) $url = learn_url((string)$guide['slug']);
        $label = $url !== '' ? eui_link((string)$entry['name'], $url) : '<strong>'.esc((string)$entry['name']).'</strong>';
        $out .= eui_p($label.($promise !== '' ? ': '.esc(rtrim($promise, '.')).'.&dagger;' : ''));
    }
    return $out;
}

/* Day 2: the formulas, the label as the answer, and the two rules. */
function email_tpl_po_day2(string $name): array
{
    $html = email_render([
        'heading' => 'Know the formulas',
        'preheader' => 'The honest answer is always on the label.',
        'greeting' => email_first_name($name),
        'blocks' => [
            eui_p('People will ask what is in each formula and how to take it. The honest answer is always on the label.'),
            email_partner_formula_list(),
            eui_p('Two rules keep you and the business safe: talk about what the label says, and never say a product treats, cures or prevents a disease. Never promise anyone income.'),
        ],
        'cta' => ['label' => 'Read the product guides', 'url' => '/m/learn.php'],
        'signoff' => true,
    ]);
    return ['Know the formulas you share', $html, ''];
}

/* Day 7: the activity cycle and the first statement. */
function email_tpl_po_day7(string $name): array
{
    $html = email_render([
        'heading' => 'How your activity works',
        'preheader' => 'Where to see your cycle dates and statements.',
        'greeting' => email_first_name($name),
        'blocks' => [
            eui_p('Your Business Center shows your activity cycle and when it ends. Your weekly statement appears there once you have activity.'),
            eui_p('The business calendar shows your cycle dates and your next Smartship.'),
        ],
        'cta' => ['label' => 'Open the business calendar', 'url' => '/m/business-calendar.php'],
        'signoff' => true,
    ]);
    return ['Your activity cycle and your first statement', $html, ''];
}

/* Day 14: questions go to a support ticket. */
function email_tpl_po_day14(string $name): array
{
    $html = email_render([
        'heading' => 'How is it going?',
        'preheader' => 'Open a support ticket and our team will answer.',
        'greeting' => email_first_name($name),
        'blocks' => [
            eui_p('Two weeks in. If you have questions about the plan, your Business Center or an order, open a support ticket and our team will answer.'),
        ],
        'cta' => ['label' => 'Open support', 'url' => '/m/business-support.php'],
        'signoff' => true,
    ]);
    return ['Questions after two weeks?', $html, ''];
}

/* Day 30: one month in. */
function email_tpl_po_day30(string $name): array
{
    $html = email_render([
        'heading' => 'One month in',
        'preheader' => 'Your statements, ranks and payouts are in your Business Center.',
        'greeting' => email_first_name($name),
        'blocks' => [
            eui_p('You have been a Brand Partner for a month. Your statements, ranks and payouts are all in your Business Center.'),
            eui_p('Keep it simple: use the formulas, share what the label says, and help the people who join you do the same.'),
        ],
        'cta' => ['label' => 'Open the Business Center', 'url' => '/m/business-login.php'],
        'signoff' => true,
    ]);
    return ['Your first month as a Brand Partner', $html, ''];
}

/* ---------- the partner birthday note (partner_birthday_v1) ---------- */

function email_tpl_partner_birthday(string $name): array
{
    $first = email_first_name($name);
    $html = email_render([
        'heading' => 'Happy birthday from the Upward team',
        'preheader' => 'From all of us at Upward.',
        'greeting' => $first,
        'blocks' => [eui_p('Everyone at Upward wishes you a happy birthday and a great year ahead. Thank you for being part of the team.')],
        'signoff' => true,
    ]);
    return [$first !== '' ? 'Happy birthday, '.$first : 'Happy birthday', $html, ''];
}
