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
    foreach (cross_sell_for($pid) as $row) {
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

/* The Mix & save statement as a paragraph ('' when no tier is set). */
function email_cust_routine(): string
{
    @include_once __DIR__.'/offers.php';
    $routine = function_exists('routine_statement') ? routine_statement() : '';
    return $routine !== '' ? eui_p(esc($routine).'.') : '';
}

/* "Know someone who would like Upward? Forward this email to them." */
function email_cust_forward(): string
{
    return eui_p('Know someone who would like Upward? Forward this email to them.');
}
