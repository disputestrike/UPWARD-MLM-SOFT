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
