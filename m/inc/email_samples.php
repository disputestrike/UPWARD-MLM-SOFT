<?php
/*
 * Sample emails for Admin > Emails (Preview and Gallery) and bin/email_gallery.php: every email in the registry, built
 * by its own builder from fixture data, for a reader in the United States or in Nigeria. Nothing is written and nothing
 * is sent: an email a builder queues is caught by the capture hook at the top of mail_enqueue(), an order a builder
 * loads comes from $GLOBALS['upward_email_sample_order'] (notify_order_load()), and the welcome code is the live one or,
 * when none runs, the sample code WELCOME15 at 15% (email_lead_code()).
 *
 * The fixture reader is Ada Johnson, ada@example.test. Her order UP-00001234 holds GlucoseMax x2 and CardioFlow x1 at
 * the catalog's retail prices in the chosen country; it ships with UPS, tracking 1Z999AA10123456784. The quiz answer is
 * goal 'sugar', detail 'afternoon'. The challenge is the Upward 30-Day Weight & Habit Reset. Brand Partner emails are
 * shown for Nigeria only, where the program runs.
 */
require_once __DIR__.'/mailer.php';
@include_once __DIR__.'/offers.php';
@include_once __DIR__.'/pricing.php';
@include_once __DIR__.'/packs.php';
@include_once __DIR__.'/notify.php';
@include_once __DIR__.'/order_mail.php';

const EMAIL_SAMPLE_EMAIL = 'ada@example.test';
const EMAIL_SAMPLE_NAME = 'Ada Johnson';
const EMAIL_SAMPLE_REF = 'UP-00001234';
const EMAIL_SAMPLE_TRACKING = '1Z999AA10123456784';
const EMAIL_SAMPLE_TOKEN = 'a1b2c3d4e5f6';

/* Flow => the function that builds its sample: the registry's 'sample' field, for every flow that is not retired. */
function email_flow_samples(): array
{
    $out = [];
    foreach (email_flows() as $key => $flow) {
        if (!empty($flow['retired']) || (string)$flow['sample'] === '') continue;
        $out[(string)$key] = (string)$flow['sample'];
    }
    return $out;
}

/* A product row on sale with this SKU, or null. */
function email_sample_product(string $sku): ?array
{
    if (!function_exists('products')) return null;
    foreach (products(" where sku='".preg_replace('/[^A-Z0-9-]/', '', strtoupper($sku))."' order by product_id ") as $row) return $row;
    return null;
}

/* A product line as the customer templates take it. */
function email_sample_line(string $sku, int $qty = 1): array
{
    $row = email_sample_product($sku) ?? [];
    return ['pid' => (int)($row['product_id'] ?? 0), 'name' => (string)($row['product_name'] ?? ''), 'qty' => $qty, 'row' => $row,
        'sku' => function_exists('facts_sku') && $row ? facts_sku($row) : $sku, 'program' => function_exists('product_program') && $row ? product_program($row) : null];
}

/* Everything the samples share, for one country. Prices come from the catalog in that country's currency. */
function email_sample_fixture(string $cc): array
{
    $cc = $cc === 'NG' ? 'NG' : 'US';
    $country = function_exists('country_get') ? country_get($cc) : null;
    $currency = strtoupper((string)($country['currency'] ?? ($cc === 'NG' ? 'NGN' : 'USD')));
    $items = [];
    foreach ([['UPW-GLUCOSEMAX-60', 'GlucoseMax', 2], ['UPW-CARDIOFLOW-60', 'CardioFlow', 1]] as [$sku, $name, $qty]) {
        $row = email_sample_product($sku);
        $unit = 0.0;
        if ($row && $country && function_exists('price_unit')) $unit = (float)price_unit($row, 'retail', $country)['local'];
        if ($unit <= 0) $unit = $currency === 'USD' ? 30.0 : 0.0;
        $items[] = ['product_id' => (int)($row['product_id'] ?? 0), 'name' => $row ? (string)$row['product_name'] : $name, 'qty' => $qty, 'price' => $unit, 'line' => round($unit * $qty, 2), 'sub' => false];
    }
    $subtotal = array_sum(array_column($items, 'line'));
    $pct = function_exists('routine_pct') ? (int)routine_pct(3) : 0;
    $mix = $pct > 0 ? round($subtotal * $pct / 100, $currency === 'USD' ? 2 : 0) : 0.0;
    $total = round($subtotal - $mix, 2);
    $now = email_now();
    $order = ['id' => 0, 'ref' => EMAIL_SAMPLE_REF, 'email' => EMAIL_SAMPLE_EMAIL, 'name' => EMAIL_SAMPLE_NAME, 'status' => 'reserved', 'payment_status' => 'unpaid',
        'payment_provider' => $cc === 'NG' ? 'paystack' : 'paypal', 'source' => 'web', 'total' => $total, 'subtotal' => $subtotal, 'currency' => $currency,
        'country_code' => $cc, 'created_at' => $now->modify('-1 day')->format('Y-m-d H:i:s'), 'paid_at' => $now->modify('-1 day')->format('Y-m-d H:i:s'),
        'carrier' => 'UPS', 'tracking_number' => EMAIL_SAMPLE_TRACKING, 'code' => '', 'user_id' => '', '_items' => $items];
    $t = ['subtotal' => $subtotal, 'qty_savings' => $mix, 'savings' => 0, 'discount' => 0, 'code' => '', 'shipping' => 0, 'tax' => 0, 'total' => $total, 'currency' => $currency];
    return ['cc' => $cc, 'country' => $country, 'currency' => $currency, 'zone' => email_country_zone($cc), 'email' => EMAIL_SAMPLE_EMAIL, 'name' => EMAIL_SAMPLE_NAME,
        'first' => 'Ada', 'ref' => EMAIL_SAMPLE_REF, 'items' => $items, 't' => $t, 'order' => $order, 'now' => $now,
        'member' => $cc === 'NG' ? 'NG100234' : 'US100234', 'money' => static fn(float $amount): string => money_in($amount, $currency)];
}

/* The welcome code a sample shows: the live one, else the sample code WELCOME15 at 15% (labeled as a sample in Admin). */
function email_sample_code(): array
{
    $live = (function_exists('welcome_offer') && function_exists('promotions_enabled') && promotions_enabled()) ? welcome_offer() : null;
    $promo = $live ?: ['code' => 'WELCOME15', 'kind' => 'percent', 'value' => 15, 'first_order_only' => 1, 'active' => 1,
        'ends_at' => email_now()->modify('+5 days')->format('Y-m-d H:i:s'), 'sample' => true];
    $line = function_exists('welcome_offer_line') ? welcome_offer_line($promo) : '15% off your first order';
    return ['code' => strtoupper((string)$promo['code']), 'line' => $line !== '' ? $line : '15% off your first order', 'promo' => $promo, 'sample' => empty($live)];
}

/* Runs a builder with the capture hook on and returns the last email it queued as [subject, html], or null. */
function email_sample_capture(callable $build): ?array
{
    $before = $GLOBALS['upward_email_capture'] ?? null;
    $GLOBALS['upward_email_capture'] = [];
    try {
        $build();
        $caught = $GLOBALS['upward_email_capture'];
    } finally {
        if ($before === null) unset($GLOBALS['upward_email_capture']); else $GLOBALS['upward_email_capture'] = $before;
    }
    $last = $caught ? end($caught) : null;
    return $last ? [(string)$last['subject'], (string)$last['html']] : null;
}

/* An account email as notify_send() builds it, from a message array (subject, heading, paragraphs, cta, opts). */
function email_sample_notify(string $flow, array $f, array $m, string $name = ''): ?array
{
    return email_sample_capture(static function () use ($flow, $f, $m, $name): void {
        notify_send($f['email'], $name !== '' ? $name : $f['name'], $flow, (string)$m['subject'], (string)$m['heading'], (array)($m['paragraphs'] ?? []), $m['cta'] ?? null, 'sample', (array)($m['opts'] ?? []));
    });
}

/* A partner account email as support_notify_member() builds it, from a message array (subject, body, cta, opts). */
function email_sample_member(array $f, array $m): ?array
{
    @include_once __DIR__.'/support.php';
    if (!function_exists('support_member_email_html')) return null;
    return [(string)$m['subject'], support_member_email_html($f['name'], (string)$m['subject'], (string)($m['body'] ?? ''), $m['cta'] ?? null, (array)($m['opts'] ?? []))];
}

/*
 * One flow's sample for one country: ['subject', 'html' (footer filled, links tagged as a real send tags them), 'text',
 * 'preheader', 'kind', 'error', 'code_sample' (true when the welcome code shown is the sample code), 'raw' (the HTML as
 * the builder returned it, for a test send, which fills the footer and tags the links itself)]. 'error' says why
 * there is no sample (a Brand Partner email outside a program country, or a builder that failed).
 */
function email_sample(string $flow, string $cc): array
{
    $cc = strtoupper($cc) === 'NG' ? 'NG' : 'US';
    $entry = email_flow($flow);
    $kind = email_flow_kind($flow);
    $out = ['flow' => $flow, 'cc' => $cc, 'subject' => '', 'html' => '', 'text' => '', 'preheader' => '', 'kind' => $kind, 'error' => '', 'code_sample' => false, 'raw' => ''];
    $fn = email_flow_samples()[$flow] ?? '';
    if (!$entry || $fn === '' || !function_exists($fn)) { $out['error'] = 'No sample for this email.'; return $out; }
    if ((($entry['countries'] ?? 'all') === 'program' || $kind === 'partner') && $cc !== 'NG') { $out['error'] = 'Brand Partner program countries only: choose Nigeria.'; return $out; }
    $f = email_sample_fixture($cc);
    $code = email_sample_code();
    $kept = [$GLOBALS['upward_email_sample_order'] ?? null, $GLOBALS['upward_email_sample_code'] ?? null];
    $GLOBALS['upward_email_sample_order'] = $f['order'];
    $GLOBALS['upward_email_sample_code'] = $code;
    try {
        $built = $fn($f);
    } catch (Throwable $e) {
        $built = null;
        $out['error'] = 'The sample could not be built: '.$e->getMessage();
    } finally {
        foreach (['upward_email_sample_order', 'upward_email_sample_code'] as $i => $key) {
            if ($kept[$i] === null) unset($GLOBALS[$key]); else $GLOBALS[$key] = $kept[$i];
        }
    }
    if (is_string($built)) { $out['error'] = $built; return $out; }
    if (!is_array($built) || trim((string)($built[0] ?? '')) === '' || trim((string)($built[1] ?? '')) === '') {
        if ($out['error'] === '') $out['error'] = 'The builder returned no email for this sample.';
        return $out;
    }
    $html = (string)$built[1];
    $out['raw'] = $html;
    $unsubscribe = $kind === 'transactional' ? '' : app_url().'/unsubscribe.php';
    $html = str_replace('{{FOOTER_NOTICE}}', email_footer_notice($flow, $kind, EMAIL_SAMPLE_EMAIL, $unsubscribe), str_replace('{{UNSUB}}', $unsubscribe, $html));
    $html = email_tag_links($html, $flow, $kind, EMAIL_SAMPLE_TOKEN);
    $out['subject'] = (string)$built[0];
    $out['html'] = $html;
    $out['text'] = mail_html_to_text($html);
    $out['preheader'] = preg_match('~<div style="display:none;[^"]*">(.*?)(?:&#847;|</div>)~s', $html, $m) ? trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8')) : '';
    $out['code_sample'] = !empty($code['sample']) && strpos($html, '>'.$code['code'].'<') !== false;
    return $out;
}

/* ---------- orders ---------- */

function email_sample_order_confirmation(array $f): ?array
{
    return email_sample_capture(static fn() => queue_order_confirmation($f['email'], $f['name'], $f['ref'], $f['items'], $f['t'], true));
}

function email_sample_order_reserved(array $f): ?array
{
    return email_sample_capture(static fn() => queue_order_confirmation($f['email'], $f['name'], $f['ref'], $f['items'], $f['t'], false));
}

function email_sample_account_payment_link(array $f): ?array
{
    return function_exists('order_payment_link_build') ? order_payment_link_build($f['order']) : null;
}

function email_sample_shipping(array $f): ?array
{
    return email_sample_capture(static fn() => order_shipped_email($f['order']));
}

function email_sample_account_order_delivered(array $f): ?array
{
    $db = db();
    return $db ? email_sample_capture(static fn() => notify_order_delivered($db, $f['ref'])) : null;
}

function email_sample_account_payment_proof_rejected(array $f): ?array
{
    @include_once __DIR__.'/bank_transfer.php';
    $db = db();
    return $db ? email_sample_capture(static fn() => notify_proof_rejected($db, $f['ref'], 'the amount on the receipt did not match the order total', 'sample')) : null;
}

function email_sample_account_payment_review(array $f): ?array
{
    return email_sample_capture(static fn() => notify_payment_under_review($f['email'], $f['name'], $f['ref'], ($f['money'])((float)$f['order']['total'])));
}

function email_sample_account_handover_code(array $f): ?array
{
    @include_once __DIR__.'/stockists.php';
    if (!function_exists('stockist_handover_email')) return null;
    return stockist_handover_email($f['order'], ['id' => 1, 'name' => 'Upward pickup point, Lekki', 'display_name' => 'Upward pickup point, Lekki', 'address' => '12 Admiralty Way, Lekki, Lagos', 'city' => 'Lagos', 'phone' => ''], '482913', 30);
}

/* The fixture Smartship: GlucoseMax x2 from the fixture order, at the interval of the fixture's country (id 0, so nothing on file is read for it). */
function email_sample_smartship(array $f): array
{
    $first = $f['items'][0] ?? ['product_id' => 0, 'qty' => 1];
    $days = function_exists('smartship_interval_days') ? smartship_interval_days(country_get((string)$f['cc'])) : 30;
    return ['id' => 0, 'email' => $f['email'], 'name' => $f['name'], 'payment_method' => $f['cc'] === 'NG' ? 'paystack' : 'paypal', 'currency' => $f['currency'],
        'country_code' => $f['cc'], 'owner_kind' => 'customer', 'user_id' => '', 'person_ref' => '', 'product_id' => (int)$first['product_id'], 'qty' => (int)$first['qty'],
        'interval_days' => $days, 'price' => 0, 'source_order_ref' => '',
        'next_run_at' => $f['now']->modify('+'.$days.' days')->format('Y-m-d 00:00:00'), 'next_ship' => $f['now']->modify('+'.$days.' days')->format('Y-m-d')];
}

/* One fixture delivery: the fixture order's lines at the Smartship saving of the fixture's country (none where it does not
   apply), free delivery. */
function email_sample_smartship_order(array $f): array
{
    $country = function_exists('country_get') ? country_get((string)($f['cc'] ?? '')) : null;
    $pct = ($country && function_exists('smartship_display_percent')) ? (float)(smartship_display_percent($country) ?? 0) : 0.0;
    $lines = [];
    foreach ($f['items'] as $item) $lines[] = ['name' => $item['name'], 'qty' => $item['qty'], 'amount' => round((float)$item['line'] * (100 - $pct) / 100, $f['currency'] === 'USD' ? 2 : 0)];
    $total = array_sum(array_column($lines, 'amount'));
    return ['lines' => $lines, 'shipping' => 0.0, 'tax' => 0.0, 'tax_label' => 'Tax', 'total' => $total, 'currency' => $f['currency']];
}

/* A Smartship message array (subject, heading, preheader, blocks, cta) as notify_send() sends it. */
function email_sample_smartship_message(string $flow, array $f, array $m): ?array
{
    return email_sample_notify($flow, $f, ['subject' => $m['subject'], 'heading' => $m['heading'], 'paragraphs' => [], 'cta' => $m['cta'],
        'opts' => ['preheader' => $m['preheader'], 'blocks' => $m['blocks']]]);
}

function email_sample_account_smartship_notice(array $f): ?array
{
    @include_once __DIR__.'/smartship.php';
    if (!function_exists('smartship_notice_message')) return null;
    $sub = email_sample_smartship($f);
    $date = $f['now']->modify('+7 days')->format('Y-m-d');
    return email_sample_smartship_message('account_smartship_notice', $f,
        smartship_notice_message($sub, $date, email_sample_smartship_order($f), $f['cc'] === 'NG' ? 'Card ending 4081' : 'PayPal', 0.0, smartship_notice_links(1001)));
}

function email_sample_account_smartship_paused(array $f): ?array
{
    @include_once __DIR__.'/smartship.php';
    if (!function_exists('smartship_paused_message')) return null;
    return email_sample_smartship_message('account_smartship_paused', $f, smartship_paused_message(email_sample_smartship($f), 'card_declined'));
}

function email_sample_account_smartship_retry(array $f): ?array
{
    @include_once __DIR__.'/smartship.php';
    if (!function_exists('smartship_retry_message')) return null;
    $order = email_sample_smartship_order($f);
    $sub = email_sample_smartship($f);
    $next = smartship_failure_next_date($f['now']->format('Y-m-d H:i:s'), 1, smartship_country_for($sub)) ?? $f['now']->modify('+2 days')->format('Y-m-d H:i:s');
    return email_sample_smartship_message('account_smartship_retry', $f, smartship_retry_message($sub, $next, 'card_declined', (float)$order['total'], $f['now']->format('Y-m-d')));
}

function email_sample_account_smartship_started(array $f): ?array
{
    @include_once __DIR__.'/smartship.php';
    if (!function_exists('smartship_started_message')) return null;
    $sub = email_sample_smartship($f);
    $order = email_sample_smartship_order($f);
    $terms = smartship_terms_text((float)$order['total'], $f['currency'], smartship_interval_of($sub), (string)$sub['payment_method'], (string)$sub['next_ship'], plan_smartship_day_text(smartship_country_for($sub)));
    return email_sample_smartship_message('account_smartship_started', $f, smartship_started_message($sub, $order, $terms, $f['cc'] === 'NG' ? 'Card ending 4081' : 'PayPal'));
}

function email_sample_account_smartship_cancelled(array $f): ?array
{
    @include_once __DIR__.'/smartship.php';
    if (!function_exists('smartship_queue_cancelled_email')) return null;
    return email_sample_capture(static fn() => smartship_queue_cancelled_email(email_sample_smartship($f)));
}

/* The yearly reminder reads the fixture Smartship's bottle from the catalog (it has no lines on file). */
function email_sample_account_smartship_annual(array $f): ?array
{
    @include_once __DIR__.'/smartship.php';
    $db = db();
    if (!$db || !function_exists('smartship_annual_paragraphs')) return null;
    return email_sample_notify('account_smartship_annual', $f, ['subject' => 'Your Upward Smartship: a yearly reminder', 'heading' => 'Your Smartship, one year on',
        'paragraphs' => smartship_annual_paragraphs($db, email_sample_smartship($f)), 'cta' => ['label' => 'Manage Smartship', 'url' => app_url().'/m/subscription.php']]);
}

function email_sample_account_smartship_not_started(array $f): ?array
{
    @include_once __DIR__.'/smartship.php';
    if (!function_exists('smartship_queue_not_started_email')) return null;
    return email_sample_capture(static fn() => smartship_queue_not_started_email($f['email'], $f['name'], $f['cc'] === 'NG' ? 'paystack' : 'paypal', $f['ref']));
}

/* ---------- money ---------- */

function email_sample_account_refund_issued(array $f): ?array
{
    if (!function_exists('notify_refund_message')) return null;
    return email_sample_notify('account_refund_issued', $f, notify_refund_message($f['order'], (float)$f['order']['total'], $f['currency']));
}

function email_sample_payout(array $f): ?array
{
    @include_once __DIR__.'/commission.php';
    if (!function_exists('partner_payout_request_notice')) return null;
    return email_sample_capture(static fn() => partner_payout_request_notice($f['email'], 'CO-00012', 150.0, $f['currency'] === 'NGN' ? 'NGN' : 'USD', $f['email']));
}

function email_sample_account_payout_status(array $f): ?array
{
    if (!function_exists('notify_payout_message')) return null;
    return email_sample_notify('account_payout_status', $f, notify_payout_message(['request_ref' => 'PR-00012', 'participant_id' => $f['member'], 'status' => 'paid',
        'amount' => 150, 'currency' => 'USD', 'local_amount' => $f['currency'] === 'NGN' ? 225000 : 0, 'local_currency' => $f['currency'] === 'NGN' ? 'NGN' : '', 'decision_note' => '']));
}

function email_sample_account_statement_posted(array $f): ?array
{
    if (!function_exists('notify_statement_message')) return null;
    $country = $f['country'] ?: (function_exists('country_default') ? country_default() : ['currency' => $f['currency']]);
    return email_sample_notify('account_statement_posted', $f, notify_statement_message($f['now']->modify('-2 days')->format('Y-m-d 23:59:59'), 120.0, $country));
}

function email_sample_account_payout_profile(array $f): ?array
{
    @include_once __DIR__.'/kyc.php';
    if (!function_exists('payout_profile_message')) return null;
    return email_sample_member($f, payout_profile_message('verify', 'Sample Bank', '0012344821', ''));
}

/* ---------- accounts ---------- */

function email_sample_password_reset(array $f): array
{
    return tpl_password_reset($f['name'], app_url().'/m/reset.php?t=sample-link-only');
}

function email_sample_verify(array $f): array
{
    return tpl_verify($f['name'], app_url().'/m/verify.php?e='.rawurlencode($f['email']).'&t=sample-link-only');
}

function email_sample_business_claim(array $f): ?array
{
    @include_once __DIR__.'/person_auth.php';
    if (!function_exists('business_claim_email')) return null;
    return business_claim_email($f['name'], $f['member'], app_url().'/m/business-claim.php?t=sample-link-only', 86400);
}

function email_sample_account_password_changed(array $f): ?array
{
    @include_once __DIR__.'/person_auth.php';
    if (!function_exists('business_password_changed_email')) return null;
    return business_password_changed_email($f['name'], $f['member'], $f['now']->getTimestamp(), $f['cc']);
}

function email_sample_account_member_ids(array $f): ?array
{
    @include_once __DIR__.'/person_auth.php';
    if (!function_exists('business_member_ids_message')) return null;
    return email_sample_notify('account_member_ids', $f, business_member_ids_message([['member_id' => $f['member'], 'display_name' => $f['name']]]));
}

function email_sample_account_kyc_status(array $f): ?array
{
    @include_once __DIR__.'/kyc.php';
    if (!function_exists('kyc_status_message')) return null;
    return email_sample_member($f, kyc_status_message('Photo ID', 'photo ID', 'approved', '', true));
}

/* ---------- Brand Partner account notices ---------- */

function email_sample_account_rank_achieved(array $f): ?array
{
    if (!function_exists('notify_rank_message')) return null;
    @include_once __DIR__.'/backoffice.php';
    $rank = function_exists('backoffice_rank_name') ? backoffice_rank_name(2) : 'Silver';
    return email_sample_notify('account_rank_achieved', $f, notify_rank_message($rank !== '' ? $rank : 'Silver'));
}

function email_sample_account_team_enrolled(array $f): ?array
{
    if (!function_exists('notify_team_join_message')) return null;
    return email_sample_notify('account_team_enrolled', $f, notify_team_join_message('Chidi Okafor', 'NG100567', $f['now']->modify('-1 day')->format('Y-m-d H:i:s')));
}

function email_sample_account_team_order(array $f): ?array
{
    if (!function_exists('notify_team_order_message')) return null;
    return email_sample_notify('account_team_order', $f, notify_team_order_message(['name' => 'Ngozi Eze', 'ref' => $f['ref'], 'total' => $f['order']['total'], 'currency' => $f['currency'], 'commissionable_bv' => 75]));
}

function email_sample_account_activity_reminder(array $f): ?array
{
    @include_once __DIR__.'/compensation_v2.php';
    if (!function_exists('compensation_v2_activity_reminder_email')) return null;
    return compensation_v2_activity_reminder_email($f['name'], 7, 25.0, 50.0, 25.0, $f['now']->modify('+7 days')->format('Y-m-d H:i:s'));
}

/* ---------- support ---------- */

function email_sample_account_ticket_opened(array $f): ?array
{
    @include_once __DIR__.'/support.php';
    if (!function_exists('support_ticket_opened_message')) return null;
    return email_sample_member($f, support_ticket_opened_message('TK-000123', 'My order has not arrived'));
}

function email_sample_account_ticket_reply(array $f): ?array
{
    @include_once __DIR__.'/support.php';
    if (!function_exists('support_ticket_reply_message')) return null;
    return email_sample_member($f, support_ticket_reply_message('TK-000123', 'My order has not arrived', 'Your parcel is with UPS and should reach you on Thursday.'));
}

function email_sample_account_ticket_closed(array $f): ?array
{
    @include_once __DIR__.'/support.php';
    if (!function_exists('support_ticket_closed_message')) return null;
    return email_sample_member($f, support_ticket_closed_message('TK-000123', 'My order has not arrived', '', (int)(support_settings()['ticket_reopen_days'] ?? 14)));
}

function email_sample_account_contact_message(array $f): ?array
{
    @include_once __DIR__.'/content.php';
    if (!function_exists('content_contact_message_email')) return null;
    return content_contact_message_email($f['name'], $f['email'], 'Orders', $f['ref'], 'Hello, when will my order ship?');
}

function email_sample_account_contact_received(array $f): ?array
{
    @include_once __DIR__.'/content.php';
    if (!function_exists('content_contact_receipt')) return null;
    return email_sample_capture(static fn() => content_contact_receipt($f['email'], $f['name'], 'Orders', 'Hello, when will my order '.$f['ref'].' ship?'));
}

/* ---------- the owner ---------- */

function email_sample_account_ops_alert(array $f): ?array
{
    if (!function_exists('owner_alert_html')) return null;
    $subject = 'A payment needs a person';
    return ['[Upward] '.$subject, owner_alert_html($subject, 'Order '.$f['ref'].' was paid ('.($f['money'])((float)$f['order']['total']).') but needs a check before it is confirmed.'."\n\nIt waits in Admin > Payments to review.", '/m/admin/payments.php')];
}

function email_sample_account_email_test(array $f): array
{
    [$subject, $html] = email_sample_broadcast($f);
    return ['[TEST] '.$subject, $html];
}

/* ---------- marketing ---------- */

function email_sample_welcome(array $f): ?array { return email_tpl_welcome($f['name'], $f['email'], $f['cc']); }
function email_sample_free_guide(array $f): ?array { return email_tpl_free_guide($f['name'], $f['email'], $f['cc']); }
function email_sample_welcome_find(array $f): ?array { return email_tpl_welcome_find($f['name'], $f['email'], $f['cc']); }
function email_sample_welcome_science(array $f): ?array { return email_tpl_welcome_science($f['name'], $f['email'], $f['cc']); }
function email_sample_welcome_howto(array $f): ?array { return email_tpl_welcome_howto($f['name'], $f['email'], $f['cc'], app_url().'/m/birthday.php?k=sample&s=sample', true); }
function email_sample_welcome_proof(array $f): ?array { return email_tpl_welcome_proof($f['name'], $f['email'], $f['cc'], null); }
/* The last call names the day the code ends: a live code with no end date is shown ending two days from now. */
function email_sample_welcome_lastcall(array $f): ?array
{
    if (is_array($GLOBALS['upward_email_sample_code'] ?? null) && empty($GLOBALS['upward_email_sample_code']['promo']['ends_at'])) {
        $GLOBALS['upward_email_sample_code']['promo']['ends_at'] = $f['now']->modify('+2 days')->format('Y-m-d H:i:s');
    }
    return email_tpl_welcome_lastcall($f['name'], $f['email'], $f['cc']);
}

/* The fixture bag (the fixture order's lines, at the Mix & save subtotal) and its signed restore link. */
function email_sample_bag(array $f): array
{
    $items = array_map(static fn($i) => ['id' => (int)$i['product_id'], 'name' => $i['name'], 'qty' => $i['qty'], 'line' => (float)$i['line'], 'bundle' => 0, 'pack' => 0], $f['items']);
    $subtotal = round((float)$f['t']['subtotal'] - (float)$f['t']['qty_savings'], $f['currency'] === 'USD' ? 2 : 0);
    $url = bag_restore_url(['id' => 1001, 'saved_at' => $f['now']->modify('-2 hours')->format('Y-m-d H:i:s')]);
    return [$items, $subtotal, $url];
}

function email_sample_abandoned_cart(array $f): array
{
    [$items, $subtotal, $url] = email_sample_bag($f);
    return tpl_abandoned($f['first'], $items, $subtotal, $f['currency'], 1, ['url' => $url]);
}
function email_sample_abandoned_cart2(array $f): array
{
    [$items, $subtotal, $url] = email_sample_bag($f);
    return tpl_abandoned($f['first'], $items, $subtotal, $f['currency'], 2, ['url' => $url]);
}
/* Reminder 3 shows the welcome code (the live one, or the sample code). */
function email_sample_abandoned_cart3(array $f): array
{
    [$items, $subtotal, $url] = email_sample_bag($f);
    $code = $GLOBALS['upward_email_sample_code'] ?? email_sample_code();
    return tpl_abandoned($f['first'], $items, $subtotal, $f['currency'], 3, ['url' => $url, 'code' => (string)$code['code'], 'code_line' => (string)$code['line']]);
}

function email_sample_replenishment(array $f): ?array
{
    return email_tpl_replenishment($f['first'], $f['cc'], email_sample_line('UPW-CARDIOFLOW-60', 2), $f['now']->modify('-55 days'), $f['now']->modify('+7 days'), $f['zone']);
}
function email_sample_replenishment2(array $f): ?array { return email_tpl_replenishment2($f['first'], $f['cc'], email_sample_line('UPW-CARDIOFLOW-60')); }
function email_sample_pp_week1(array $f): ?array { return email_tpl_pp_week1($f['first'], $f['cc'], [email_sample_line('UPW-GLUCOSEMAX-60', 2), email_sample_line('UPW-CARDIOFLOW-60')]); }
function email_sample_pp_detox_done(array $f): ?array { return email_tpl_pp_detox_done($f['first'], $f['cc'], email_sample_line('UPW-MAXDETOX-60'), $f['now']->modify('-8 days'), $f['zone']); }
function email_sample_pp_month1(array $f): ?array { return email_tpl_pp_month1($f['first'], $f['cc'], email_sample_line('UPW-GLUCOSEMAX-60', 2), $f['now']->modify('-21 days'), $f['zone']); }
function email_sample_detox_next_window(array $f): ?array { return email_tpl_detox_next_window($f['first'], $f['cc'], email_sample_line('UPW-MAXDETOX-60')); }
function email_sample_milestone_second(array $f): ?array { return email_tpl_milestone_second($f['first'], $f['cc']); }
function email_sample_milestone_third(array $f): ?array { return email_tpl_milestone_third($f['first']); }
function email_sample_milestone_year(array $f): ?array { return email_tpl_milestone_year($f['first'], $f['now']->modify('-365 days'), 4, $f['zone']); }

function email_sample_winback_order(array $f): array
{
    $line = email_sample_line('UPW-CARDIOFLOW-60');
    return ['ref' => $f['ref'], 'paid_at' => $f['now']->modify('-95 days')->format('Y-m-d H:i:s'), 'product' => $line['name'] !== '' ? $line['name'] : 'CardioFlow', 'pid' => $line['pid'],
        'program_only' => false, 'lines' => 1, 'supply_end' => $f['now']->modify('-60 days')->format('Y-m-d H:i:s'), 'email' => $f['email']];
}
function email_sample_winback(array $f): ?array { return email_tpl_winback($f['first'], $f['email'], $f['cc'], email_sample_winback_order($f), $f['zone']); }
function email_sample_winback2(array $f): ?array { return email_tpl_winback2($f['first'], $f['email'], $f['cc'], email_sample_winback_order($f)); }

function email_sample_quiz(array $f): array
{
    @include_once __DIR__.'/quiz_engine.php';
    $quiz = ['goal' => 'sugar', 'detail' => 'afternoon', 'objection' => 'price', 'email' => $f['email'], 'id' => 0, 'created_at' => $f['now']->modify('-1 day')->format('Y-m-d H:i:s')];
    $rec = function_exists('quiz_recommend') ? (array)quiz_recommend(['goal' => 'sugar', 'detail' => 'afternoon']) : [];
    return [$quiz, $rec];
}
function email_sample_quiz_followup(array $f): ?array { [$quiz, $rec] = email_sample_quiz($f); return email_tpl_quiz_followup($quiz, $rec, $f['cc'], $f['first']); }
function email_sample_quiz_objection(array $f): ?array { [$quiz, $rec] = email_sample_quiz($f); return email_tpl_quiz_objection($quiz, $rec, $f['cc'], $f['currency'], $f['first']); }

function email_sample_review_request(array $f): array
{
    $items = [];
    foreach (['UPW-GLUCOSEMAX-60', 'UPW-CARDIOFLOW-60'] as $sku) {
        $line = email_sample_line($sku);
        if ($line['pid'] > 0) $items[] = ['pid' => $line['pid'], 'name' => $line['name'], 'row' => $line['row']];
    }
    if (!$items) $items[] = ['pid' => 1, 'name' => 'GlucoseMax', 'row' => []];
    return tpl_review_request($f['first'], $items, $f['ref']);
}

function email_sample_birthday(array $f): ?array
{
    $promo = ['code' => 'BDAY7Q2M', 'kind' => 'percent', 'value' => 10, 'active' => 1, 'assigned_email' => $f['email'], 'single_use' => 1,
        'ends_at' => $f['now']->modify('+14 days')->format('Y-m-d H:i:s')];
    return email_tpl_birthday($f['first'], $promo, $f['zone']);
}

function email_sample_sunset_ask(array $f): ?array { return email_tpl_sunset_ask($f['first'], app_url().'/m/stay.php?k=sample&s=sample', app_url().'/unsubscribe.php'); }

/* The three newest published journal posts; without any, three sample posts. */
function email_sample_journal(array $f): ?array
{
    $posts = [];
    $db = db();
    $q = $db ? @$db->query("SELECT id,slug,title,summary,published_at FROM m_content_news WHERE status='published' AND published_at<=NOW() ORDER BY published_at DESC LIMIT 3") : false;
    if ($q) $posts = $q->fetch_all(MYSQLI_ASSOC);
    if (!$posts) {
        foreach (['What goes into a formula' => 'How we choose each ingredient and the amount on the label.', 'Taking two formulas together' => 'How to fit two bottles into one daily routine.',
            'Reading a supplement label' => 'Serving size, daily value and what the numbers mean.'] as $title => $summary) {
            $posts[] = ['id' => 0, 'slug' => 'sample', 'title' => $title, 'summary' => $summary, 'published_at' => $f['now']->modify('-'.(count($posts) * 7 + 3).' days')->format('Y-m-d H:i:s')];
        }
    }
    return email_tpl_journal($posts, $f['first'], $f['now']);
}

function email_sample_broadcast(array $f): array
{
    $subject = 'New this month at Upward';
    $body = broadcast_body_html("We put together a short guide to building a daily routine with two formulas.\n\nIt covers when to take each one and how Mix & save lowers the price when you buy them together.");
    return [$subject, broadcast_html($subject, $body)];
}

/* ---------- requested ---------- */

function email_sample_back_in_stock(array $f): ?array
{
    $line = email_sample_line('UPW-GLUCOSEMAX-60');
    return tpl_back_in_stock($line['name'] !== '' ? $line['name'] : 'GlucoseMax', $line['pid'], $f['email']);
}

function email_sample_challenge(array $f): array
{
    return ['title' => 'Upward 30-Day Weight & Habit Reset', 'duration_days' => 30, 'start_date' => $f['now']->modify('-8 days')->format('Y-m-d')];
}
function email_sample_challenge_enrolled(array $f): ?array { return email_tpl_challenge_enrolled($f['first'], email_sample_challenge($f)); }
function email_sample_challenge_checkin(array $f): ?array { return email_tpl_challenge_checkin($f['first'], email_sample_challenge($f), 1); }
function email_sample_challenge_finished(array $f): ?array { return email_tpl_challenge_finished($f['first'], email_sample_challenge($f)); }

function email_sample_partner_applicant1(array $f): ?array { return email_tpl_partner_applicant1($f['first'], $f['cc']); }
function email_sample_partner_applicant2(array $f): ?array { return email_tpl_partner_applicant2($f['first']); }

/* ---------- Brand Partners ---------- */

/* An email from Admin > Email partners: the sender writes the words; this is a short example in that layout. */
function email_sample_partner_notice(array $f): array
{
    $subject = 'Your Business Center is ready';
    $body = eui_p('Hello '.esc($f['first']).', your member ID is '.esc($f['member']).'.').eui_p('Sign in to the Business Center to see your team, your orders and your weekly statement.');
    return [$subject, email_render(['heading' => $subject, 'blocks' => [$body], 'kind' => 'partner'])];
}
function email_sample_partner_birthday(array $f): ?array { return email_tpl_partner_birthday($f['first']); }
function email_sample_po_day1(array $f): ?array { return email_tpl_po_day1($f['first']); }
function email_sample_po_day2(array $f): ?array { return email_tpl_po_day2($f['first']); }
function email_sample_po_day7(array $f): ?array { return email_tpl_po_day7($f['first']); }
function email_sample_po_day14(array $f): ?array { return email_tpl_po_day14($f['first']); }
function email_sample_po_day30(array $f): ?array { return email_tpl_po_day30($f['first']); }
