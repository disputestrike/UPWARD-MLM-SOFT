<?php
declare(strict_types=1);

/*
 * Owner switches and approval references, settable from Admin > Switches.
 *
 * Every on/off switch (shop open, checkout open, email, commissions...), every approval reference and a
 * few plain values used to be server variables only. They are now read through ops_value():
 *   1. a server variable that is set and not empty wins (so the server can still force a switch either way);
 *   2. otherwise the value saved in Admin > Switches (stored as the setting "ops.<name>", every change audited).
 * Secrets and keys (payment, email, database, application secret) are never stored here: they stay on the server.
 */

if (!function_exists('setting')) @include_once __DIR__.'/settings.php';

/* The value for a switch, reference or plain setting: the server variable if set, else the saved one, else ''. */
function ops_value(string $name): string
{
    $env = getenv($name);
    if ($env !== false && trim((string)$env) !== '') return trim((string)$env);
    if (!function_exists('setting')) return '';
    $saved = setting('ops.'.strtolower($name), '');
    $value = is_scalar($saved) ? trim((string)$saved) : '';
    /* One switch for the free challenges (go-live audit 2026-11-12, #110): joining opens and closes with the
       "Free challenges" switch, so the switch can never be on while nobody can join. A CHALLENGE_ENROLLMENT_ENABLED
       variable set on the server still decides by itself (handled above). */
    if ($value === '' && $name === 'CHALLENGE_ENROLLMENT_ENABLED') return ops_value('CHALLENGES_ENABLED');
    return $value;
}
function ops_flag(string $name): bool { return ops_value($name) === '1'; }
function ops_ref(string $name): string { return substr(ops_value($name), 0, 120); }

/* True when the server variable (not the saved setting) decides this name. */
function ops_forced_by_server(string $name): bool
{
    $env = getenv($name);
    return $env !== false && trim((string)$env) !== '';
}

/* Everything the admin page lists, in the order it is shown. 'seed' is the starting value the launch migration saves. */
function ops_registry(): array
{
    return [
        'Selling' => [
            ['STOREFRONT_ENABLED', 'Shop is open', 'Visitors can see the products and use the bag. Needs at least one published product.', '1'],
            ['CHECKOUT_ENABLED', 'Checkout is open', 'Customers can place orders. A payment method appears as soon as its keys are on the server; until then shoppers can reserve an order.', '1'],
            ['PROMOTIONS_ENABLED', 'Promo codes and the email pop-up', 'Discount codes in the bag and the exit pop-up that collects email addresses.', '1'],
            ['SUBSCRIPTIONS_ENABLED', 'Smartship (repeat orders)', 'Customers and partners can set up automatic repeat orders. Turn on once card payments are live.', '0'],
        ],
        'Partners and money' => [
            ['COMMISSIONS_ENABLED', 'Weekly commissions are posted', 'Turn on when the first real orders arrive. While off, nothing is credited to partners.', '0'],
            ['PAYOUTS_ENABLED', 'Payouts can be approved and paid', 'Needs a second person to approve each payout. While off, no payout can be paid.', '0'],
        ],
        'Email' => [
            ['EMAIL_SENDING_ENABLED', 'Email is sent', 'The main email switch. Receipts, password links and campaigns send only when this is on and the email keys are on the server.', '1'],
            ['PARTNER_EMAIL_ENABLED', 'Email partners tool', 'Admin > Email partners: choose a country, send a message to partners.', '1'],
            ['BROADCASTS_ENABLED', 'Email broadcasts to subscribers', 'Send a message to everyone who checked the box on a signup form.', '1'],
            ['LIFECYCLE_SCANS', 'Reminders', 'Abandoned bag, win-back and repeat-order emails, only to people who agreed to marketing email.', '1'],
            ['NEW_ORDER_ALERTS', 'New order alerts', 'A short email to the alert address each time an order is paid: the order number, the amount and a link to it.', '1'],
        ],
        'Programs' => [
            ['CHALLENGES_ENABLED', 'Free challenges', 'People can join the free 14 and 30 day accountability challenges. While off, the challenge page says enrollment opens soon. Needs the challenge privacy notice version (Values, below).', '0'],
            ['CONCIERGE_ENABLED', 'Chat assistant', 'The "Ask Upward" button.', '0'],
            ['IMPACT_PROGRAM_ENABLED', 'Upward Revive giving program', 'Shows the giving message at checkout.', '0'],
            ['PARTNER_PROGRAM_ENABLED', 'Approved partners referral program', 'The affiliate-style referral program (separate from the Brand Partner business).', '0'],
            ['PARTNER_APPLICATIONS_ENABLED', 'Referral program applications', 'People can apply to the referral program.', '0'],
        ],
    ];
}

/* Approval references: any name that points to the approval on record. */
function ops_approvals(): array
{
    return [
        ['PRODUCT_APPROVAL_REF', 'Products and label text'],
        ['CLAIMS_APPROVAL_REF', 'Health claims'],
        ['PRICING_APPROVAL_REF', 'Prices'],
        ['FULFILLMENT_APPROVAL_REF', 'Shipping and fulfillment'],
        ['LEGAL_APPROVAL_REF', 'Legal review'],
        ['TAX_APPROVAL_REF', 'Tax review'],
        ['SUPPORT_APPROVAL_REF', 'Customer support ownership'],
        ['PAYMENT_SANDBOX_APPROVAL_REF', 'Payment testing'],
        ['EMAIL_APPROVAL_REF', 'Email copy and consent'],
        ['PARTNER_APPROVAL_REF', 'Referral program'],
        ['PAYOUT_APPROVAL_REF', 'Payouts'],
        ['SUBSCRIPTION_APPROVAL_REF', 'Smartship terms'],
        ['SUBSCRIPTION_PRICING_APPROVAL_REF', 'Smartship price'],
        ['CHALLENGE_APPROVAL_REF', 'Challenge program'],
        ['CHALLENGE_COMMUNITY_APPROVAL_REF', 'Challenge community rules'],
        ['CHALLENGE_PUBLIC_RESULTS_APPROVAL_REF', 'Challenge public results'],
    ];
}

/* Plain values with a sensible start: [name, label, help, seed]. */
function ops_values(): array
{
    return [
        ['APPROVED_MARKETING_PROGRAMS', 'Email programs that may send', 'Comma list. Marketing email also needs the person\'s consent.', 'abandoned_cart_v1,birthday_v1,brand_welcome_v1,broadcast_v1,partner_notice_v1,quiz_followup_v1,replenishment_v1,review_request_v1,winback_v1'],
        ['REVIEW_REQUEST_COUNTRIES', 'Review requests without opt-in', 'Two-letter country codes, comma list. In these countries every buyer who has not unsubscribed gets one review request per order and one reminder. Elsewhere only buyers who opted in to email get it. Blank means opt-in only everywhere.', ''],
        ['SUBSCRIPTION_DISCOUNT_PERCENT', 'Smartship saving (percent)', 'The percent off for repeat orders, 0 to 30.', '10'],
        ['BP_AGREEMENT_VERSION', 'Brand Partner Agreement version', 'Change it after editing the agreement text; every partner then accepts the new version on their next sign-in.', '2026-10-11'],
        ['GROWTH_CAC_USD', 'Cost to win a customer (USD)', 'Ad spend for a month divided by the new customers it brought, from the ad account. Blank until ads run; Admin > Growth numbers turns it into LTV:CAC.', ''],
        ['WELCOME_OFFER_CODE', 'Welcome offer code', 'The promo code an email address earns for a first order (Admin > Promos sets its percent). Blank to stop offering one.', 'WELCOME15'],
        ['OWNER_ALERT_EMAIL', 'Alert email', 'Where to send a note when a page breaks, a scheduled job fails or email stops going out. Blank uses the support address.', ''],
        ['CHALLENGE_PRIVACY_REF', 'Challenge privacy notice version', 'The date or version of the Challenge Privacy page that people accept when they join, for example 2026-11-25. It is saved with each enrollment. Free challenges cannot be turned on while this is blank.', ''],
        ['US_SALES_TAX', 'US sales tax', 'Type none once your tax adviser has confirmed that no US sales tax is due. To charge it, the server needs TAX_STATE and TAX_RATE. The Launch checklist stays red until one of the two is on record.', ''],
        ['META_GRAPH_API_VERSION', 'Meta Conversions API version', 'The Graph API version purchases and sign-ups are sent to Meta on, for example v24.0. Blank uses v24.0. Change it when Meta announces the version is retiring.', ''],
        /* Public ad and analytics IDs: they are printed into every page anyway, so they may live here. Each is checked
           against the platform's format when saved (ops_tracking_id_rules below). The Conversions API access token
           (META_CAPI_TOKEN) is a secret and stays on the server. */
        ['GA4_ID', 'Google Analytics 4 measurement ID', 'Starts with G-. In Google Analytics: Admin > Data streams > your website; the Measurement ID is at the top right. Loads only for visitors who accept cookies. Blank turns Google Analytics off.', ''],
        ['META_PIXEL_ID', 'Meta pixel ID (Facebook and Instagram ads)', 'Digits only. In Meta Events Manager: Data sources > your pixel; the ID is under the pixel name. Loads only for visitors who accept cookies. Purchases also go to Meta from the server once META_CAPI_TOKEN is set on the server.', ''],
        ['GOOGLE_ADS_ID', 'Google Ads conversion ID', 'Starts with AW-. In Google Ads: Goals > Conversions > Summary > your purchase action > Tag setup > Install the tag yourself; it is the AW- number in the tag. Loads only for visitors who accept cookies.', ''],
        ['GOOGLE_ADS_PURCHASE_LABEL', 'Google Ads purchase conversion label', 'The part after the slash in send_to (AW-123456789/AbC-D_efG12), in the same Tag setup screen. With the conversion ID it counts each paid order in Google Ads.', ''],
        ['TIKTOK_PIXEL_ID', 'TikTok pixel ID', 'Letters and digits. In TikTok Ads Manager: Tools > Events > Web events > your pixel; the ID is under the pixel name. Loads only for visitors who accept cookies. Blank turns the TikTok pixel off.', ''],
    ];
}

/* The public ad and analytics IDs and the one shape each platform gives out: [pattern, message when refused].
   They are printed into the page's script, so anything else is refused when saved (ops_save) and ignored when read
   (tracking_id() in inc/track_php.php), whether it came from Admin or from the server variable. */
function ops_tracking_id_rules(): array
{
    return [
        'GA4_ID' => ['/^G-[A-Z0-9]{4,20}$/D', 'Enter the measurement ID as Google Analytics shows it, like G-AB12CD34EF.'],
        'META_PIXEL_ID' => ['/^[0-9]{6,20}$/D', 'Enter the pixel ID as Meta shows it: digits only, like 123456789012345.'],
        'GOOGLE_ADS_ID' => ['/^AW-[0-9]{6,15}$/D', 'Enter the conversion ID as Google Ads shows it, like AW-123456789.'],
        'GOOGLE_ADS_PURCHASE_LABEL' => ['/^[A-Za-z0-9_-]{4,64}$/D', 'Enter the conversion label, the part after the slash in send_to, like AbC-D_efG12.'],
        'TIKTOK_PIXEL_ID' => ['/^[A-Za-z0-9]{10,32}$/D', 'Enter the pixel ID as TikTok shows it: letters and digits, like C4ABCDEFGH1234567890.'],
    ];
}
/* The ID in the shape the platform uses, or '' when it is not one: spaces dropped, G- and AW- in capitals, AW- added to
   a bare conversion number, and the label taken out of a pasted send_to (AW-123456789/label). */
function ops_tracking_id_normalize(string $name, string $value): string
{
    $rules = ops_tracking_id_rules();
    if (!isset($rules[$name])) return '';
    $v = (string)(preg_replace('/\s+/', '', $value) ?? '');
    if ($v === '') return '';
    if ($name === 'GA4_ID') $v = strtoupper($v);
    elseif ($name === 'GOOGLE_ADS_ID') {
        $v = strtoupper($v);
        if (preg_match('~^(AW-[0-9]+)/~', $v, $m)) $v = $m[1];
        elseif (ctype_digit($v)) $v = 'AW-'.$v;
    } elseif ($name === 'GOOGLE_ADS_PURCHASE_LABEL' && preg_match('~^AW-[0-9]+/(.+)$~i', $v, $m)) $v = $m[1];
    return preg_match($rules[$name][0], $v) === 1 ? $v : '';
}

/* Save one switch, reference or value from the admin page. Returns true when it changed. */
function ops_save(mysqli $db, string $name, string $value, string $operator, string $reason = ''): bool
{
    $known = [];
    foreach (ops_registry() as $items) foreach ($items as $i) $known[$i[0]] = 'flag';
    foreach (ops_approvals() as $a) $known[$a[0]] = 'ref';
    foreach (ops_values() as $v) $known[$v[0]] = 'value';
    if (!isset($known[$name])) throw new InvalidArgumentException('Unknown setting.');
    $value = trim($value);
    if ($known[$name] === 'flag' && !in_array($value, ['0', '1'], true)) throw new InvalidArgumentException('A switch is on or off.');
    if ($known[$name] === 'ref') $value = substr(preg_replace('/[^A-Za-z0-9 _.:\/#-]/', '', $value) ?? '', 0, 120);
    /* an email address keeps its @ (it used to be stripped with the other punctuation, which left an alert address
       nothing could be sent to); anything that is not one address is refused, blank clears it */
    if ($known[$name] === 'value' && substr($name, -6) === '_EMAIL') {
        if ($value !== '' && (!filter_var($value, FILTER_VALIDATE_EMAIL) || strlen($value) > 190)) throw new InvalidArgumentException('Enter one email address.');
    } elseif ($name === 'META_GRAPH_API_VERSION') {
        /* it becomes part of the address the Conversions API is called on: a version number and nothing else */
        $value = strtolower($value);
        if ($value !== '' && !preg_match('/^v?\d{1,3}\.\d{1,2}$/', $value)) throw new InvalidArgumentException('Enter a version like v24.0, or leave it blank.');
        if ($value !== '' && $value[0] !== 'v') $value = 'v'.$value;
    } elseif (isset(ops_tracking_id_rules()[$name])) {
        /* printed into every page's script: the platform's own format and nothing else, so a typo cannot add code */
        $clean = ops_tracking_id_normalize($name, $value);
        if ($value !== '' && $clean === '') throw new InvalidArgumentException(ops_tracking_id_rules()[$name][1].' Nothing was saved.');
        $value = $clean;
    } elseif ($known[$name] === 'value') $value = substr(preg_replace('/[^A-Za-z0-9 _.,:\/#-]/', '', $value) ?? '', 0, 400);
    $before = ops_value($name);
    setting_save($db, 'ops.'.strtolower($name), $value, $operator, $reason);
    return $before !== ops_value($name);
}
