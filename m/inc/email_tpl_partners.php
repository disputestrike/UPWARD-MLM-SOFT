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
