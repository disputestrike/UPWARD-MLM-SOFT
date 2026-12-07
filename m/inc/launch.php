<?php
declare(strict_types=1);

require_once __DIR__.'/lib.php';

const LAUNCH_SOURCE = 'brand-interest-v1';
const LAUNCH_LEGAL_VERSION = 'brand-interest-2026-07-24';

function launch_cohort_options(): array {
    return [
        'dfw_40_54' => 'I am 40–54 and live in DFW',
        'dfw_other' => 'I live in DFW and am another age',
        'outside_40_54' => 'I am 40–54 and live elsewhere',
        'outside_other' => 'None of these',
    ];
}

function launch_friction_options(): array {
    return [
        'too_many_choices' => 'Too many products and choices',
        'forget_routine' => 'I forget to stay consistent',
        'unclear_labels' => 'I do not trust or understand labels',
        'subscription_risk' => 'Subscriptions feel hard to control',
        'other' => 'Something else',
    ];
}

function launch_csrf_token(): string {
    if (empty($_SESSION['launch_csrf'])) {
        $_SESSION['launch_csrf'] = bin2hex(random_bytes(24));
    }
    return (string)$_SESSION['launch_csrf'];
}

function launch_csrf_ok($token): bool {
    return is_string($token)
        && !empty($_SESSION['launch_csrf'])
        && hash_equals((string)$_SESSION['launch_csrf'], $token);
}

function launch_validate(array $input): array {
    $email = strtolower(trim((string)($input['email'] ?? '')));
    $cohort = (string)($input['cohort_fit'] ?? '');
    $friction = (string)($input['routine_friction'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return [false, 'Enter a valid email address.'];
    }
    if (disposable_email($email)) {
        return [false, 'Use a permanent email address so we can reach you.'];
    }
    if (!array_key_exists($cohort, launch_cohort_options())) {
        return [false, 'Choose the option that best describes you.'];
    }
    if (!array_key_exists($friction, launch_friction_options())) {
        return [false, 'Choose the biggest obstacle to your routine.'];
    }
    if ((string)($input['marketing_consent'] ?? '') !== '1') {
        return [false, 'Confirm that you want Upward marketing email.'];
    }
    if (trim((string)($input['company'] ?? '')) !== '') {
        return [false, 'We could not accept that submission.'];
    }

    return [true, [
        'email' => $email,
        'cohort_fit' => $cohort,
        'routine_friction' => $friction,
    ]];
}

function launch_ip_hash(): string {
    $secret = (string)(getenv('APP_SECRET') ?: '');
    if (strlen($secret) < 32) {
        return '';
    }
    return hash_hmac('sha256', client_ip(), $secret);
}

function launch_attribution_value(array $attribution, string $key, int $max): string {
    return mb_substr(trim((string)($attribution[$key] ?? '')), 0, $max);
}

function launch_waitlist_submit(array $input): array {
    [$valid, $result] = launch_validate($input);
    if (!$valid) {
        return [false, (string)$result, 422];
    }

    $ipHash = launch_ip_hash();
    if ($ipHash === '' && app_is_production()) {
        return [false, 'Email signup is temporarily unavailable. Please try again later.', 503];
    }
    if (!rate_limit('launch:'.$ipHash, 5, 3600)) {
        return [false, 'Too many attempts. Please wait before trying again.', 429];
    }

    $db = db();
    if (!$db) {
        return [false, 'Email signup is temporarily unavailable. Please try again later.', 503];
    }

    $attribution = attribution();
    $email = $result['email'];
    $cohort = $result['cohort_fit'];
    $friction = $result['routine_friction'];
    $source = LAUNCH_SOURCE;
    $utmSource = launch_attribution_value($attribution, 'source', 120);
    $utmMedium = launch_attribution_value($attribution, 'medium', 120);
    $utmCampaign = launch_attribution_value($attribution, 'campaign', 120);
    $utmContent = launch_attribution_value($attribution, 'content', 120);
    $utmTerm = launch_attribution_value($attribution, 'term', 120);
    $referrer = launch_attribution_value($attribution, 'referrer', 300);
    $landing = launch_attribution_value($attribution, 'landing', 200);
    $legalVersion = LAUNCH_LEGAL_VERSION;

    mysqli_begin_transaction($db);
    try {
        $waitlist = mysqli_prepare($db, <<<'SQL'
INSERT INTO m_launch_waitlist
  (email,cohort_fit,routine_friction,source,utm_source,utm_medium,utm_campaign,utm_content,utm_term,referrer,landing,ip_hash,consented_at)
VALUES (?,?,?,?,?,?,?,?,?,?,?,?,NOW())
ON DUPLICATE KEY UPDATE
  cohort_fit=VALUES(cohort_fit),
  routine_friction=VALUES(routine_friction),
  ip_hash=VALUES(ip_hash),
  consented_at=VALUES(consented_at),
  updated_at=NOW()
SQL);
        if (!$waitlist) {
            throw new RuntimeException('waitlist_prepare');
        }
        mysqli_stmt_bind_param(
            $waitlist,
            'ssssssssssss',
            $email,
            $cohort,
            $friction,
            $source,
            $utmSource,
            $utmMedium,
            $utmCampaign,
            $utmContent,
            $utmTerm,
            $referrer,
            $landing,
            $ipHash
        );
        if (!mysqli_stmt_execute($waitlist)) {
            throw new RuntimeException('waitlist_write');
        }

        $consent = mysqli_prepare($db, <<<'SQL'
INSERT INTO m_marketing_consent_events
  (email,channel,action,source,legal_version,ip_hash)
VALUES (?,'email','granted',?,?,?)
SQL);
        if (!$consent) {
            throw new RuntimeException('consent_prepare');
        }
        mysqli_stmt_bind_param($consent, 'ssss', $email, $source, $legalVersion, $ipHash);
        if (!mysqli_stmt_execute($consent)) {
            throw new RuntimeException('consent_write');
        }

        mysqli_commit($db);
    } catch (Throwable $error) {
        mysqli_rollback($db);
        error_log('Launch waitlist write failed: '.$error->getMessage());
        return [false, 'Email signup is temporarily unavailable. Please try again later.', 503];
    }

    $_SESSION['launch_joined'] = true;
    return [true, 'Your Upward email preference is saved.', 200];
}

/* ---------- Admin > Launch checklist: rows that are green only when the thing is truly ready ----------
   Go-live audit 2026-11-12, #36 and #37: the checklist showed "ready" for a switch that was on with nothing behind
   it, and had no row at all for the second approver, the alert address, the upload folders or sales tax.
   A row is [label, state, note]. State is true (ready), false (not ready), 'amber' (filled in, but with the
   starting placeholder) or 'warn' (not set up, but selling does not wait for it). The "Getting paid", admin sign-in
   and scheduler rows are built elsewhere. */

/* The named people who can approve a money action: the admin and finance roles. */
function launch_money_approvers(): array
{
    if (!function_exists('admin_operators')) return [];
    $people = [];
    foreach (admin_operators() as $operator) {
        if (!in_array((string)($operator['role'] ?? ''), ['admin', 'finance'], true)) continue;
        $email = strtolower(trim((string)($operator['email'] ?? '')));
        $people[$email !== '' ? $email : (string)($operator['id'] ?? '')] = true;
    }
    return array_map('strval', array_keys($people));
}

function launch_row_approvers(): array
{
    $people = launch_money_approvers();
    $count = count($people);
    $needs = 'A refund, a bank-transfer payment, a payout and a commission week each need one person to start it and a different person to approve it.';
    if ($count >= 2) return ['Two people who can approve money actions', true, $count.' with the admin or finance role: '.implode(', ', $people).'. '.$needs];
    return ['Two people who can approve money actions', false, ($count === 1 ? 'Only one so far: '.$people[0].'.' : 'Nobody has the admin or finance role yet.')
        .' Invite a second person in Admin > Admin users. '.$needs];
}

function launch_row_site_address(): array
{
    $url = trim((string)(getenv('APP_URL') ?: ''));
    $parts = $url === '' ? false : @parse_url($url);
    $ok = is_array($parts) && strtolower((string)($parts['scheme'] ?? '')) === 'https' && !empty($parts['host']);
    if ($ok) return ['Site address is https', true, $url.'. Used in emails, receipts and share links.'];
    return ['Site address is https', false, ($url === '' ? 'APP_URL is not set on the server.' : 'APP_URL is '.$url.', which is not an https address.')
        .' Set APP_URL on the server to the https address customers use.'];
}

/* Where a visitor is decides everything they see: the currency, the prices, the delivery form and the payment route
   (naira and Paystack in Nigeria, dollars and PayPal in the United States). Nobody chooses a country by hand (owner,
   2026-12-02), so this row is green only when the site can actually tell: a network in front of the site labels each
   visit with its country (Cloudflare and others), or the IP-to-country list is loaded (m/cron.d/70-geoip.php). */
function launch_row_visitor_location(): array
{
    $label = 'Visitor country is detected';
    $routes = ' Nigeria sees naira and Paystack; the United States sees dollars and PayPal.';
    foreach (['HTTP_CF_IPCOUNTRY' => 'Cloudflare', 'HTTP_CLOUDFRONT_VIEWER_COUNTRY' => 'CloudFront', 'HTTP_X_VERCEL_IP_COUNTRY' => 'Vercel', 'HTTP_FASTLY_GEO_COUNTRY' => 'Fastly'] as $header => $name) {
        $seen = strtoupper(trim((string)($_SERVER[$header] ?? '')));
        if (preg_match('/^[A-Z]{2}$/', $seen)) return [$label, true, $name.' labels each visit with its country (this visit: '.$seen.').'.$routes];
    }
    $loaded = function_exists('geoip_loaded_at') ? geoip_loaded_at() : 0;
    if ($loaded > 0) return [$label, true, 'The IP-to-country list was loaded on '.date('F j, Y', $loaded).' and is refreshed every month.'.$routes];
    return [$label, false, 'The site cannot tell where a visitor is, so everyone is treated as the default country: a shopper in Nigeria would see dollars and could not pay. '
        .'Put the site behind Cloudflare, or let the scheduler load the IP list (Admin > Scheduled jobs; it loads within 15 minutes of the first start, or run php bin/geoip-import.php on the server).'];
}

function launch_row_shop_open(): array
{
    $on = ops_flag('STOREFRONT_ENABLED');
    $published = function_exists('catalog_gate_ready') && catalog_gate_ready();
    if ($on && $published) return ['Shop is open', true, 'Visitors see the products and can use the bag.'];
    return ['Shop is open', false, !$on ? 'The Shop switch is off (Admin > Switches).' : 'The Shop switch is on, but no product is published yet. Publish one in section 1.'];
}

function launch_row_checkout_open(): array
{
    if (function_exists('checkout_enabled') && checkout_enabled()) return ['Checkout is open', true, 'Customers can place orders.'];
    $missing = [];
    if (!ops_flag('CHECKOUT_ENABLED')) $missing[] = 'the Checkout switch is off (Admin > Switches)';
    if (ops_ref('PRICING_APPROVAL_REF') === '') $missing[] = 'the Prices approval is blank';
    if (ops_ref('FULFILLMENT_APPROVAL_REF') === '') $missing[] = 'the Shipping and fulfillment approval is blank';
    if (function_exists('shipping_zones_exist') && !shipping_zones_exist() && (!function_exists('shipping_flat_rate') || shipping_flat_rate() === null)) $missing[] = 'no delivery price is set (Admin > Shipping)';
    return ['Checkout is open', false, 'Customers cannot place orders: '.($missing ? implode('; ', $missing) : 'checkout is not ready').'.'];
}

function launch_row_email(): array
{
    $missing = [];
    if (trim((string)(getenv('RESEND_API_KEY') ?: '')) === '') $missing[] = 'RESEND_API_KEY on the server';
    if (trim((string)(getenv('RESEND_FROM') ?: '')) === '') $missing[] = 'RESEND_FROM on the server';
    if (!ops_flag('EMAIL_SENDING_ENABLED')) $missing[] = 'the Email switch (Admin > Switches)';
    if (!$missing) return ['Email can send', true, 'Receipts, password links and alerts go out as they happen.'];
    return ['Email can send', false, 'Missing: '.implode(', ', $missing).'. Until then no email leaves the site, receipts and password links included. They wait in the outbox.'];
}

function launch_row_alert_address(): array
{
    $own = ops_value('OWNER_ALERT_EMAIL');
    if ($own !== '' && filter_var($own, FILTER_VALIDATE_EMAIL)) {
        return ['Owner alert address', true, 'Alerts go to '.$own.': a page error, a failed scheduled job, a payment to review, a new paid order.'];
    }
    $support = function_exists('company_setting') ? trim((string)company_setting('support_email')) : '';
    $now = filter_var($support, FILTER_VALIDATE_EMAIL) ? 'Until you set one, alerts go to the support address ('.$support.').' : 'Until you set one, no alert can be sent.';
    return ['Owner alert address', false, ($own !== '' ? '"'.$own.'" is not an email address. ' : 'Not set. ').$now.' Set it in Admin > Switches > Values > Alert email.'];
}

/* Bounces and spam complaints come back from Resend to m/resend-webhook.php, which stops the site writing to a dead or
   complaining address again. Without the signing secret those reports are refused, and a first send to an old list
   from a new domain can hurt every later email. */
function launch_row_email_bounces(): array
{
    if (trim((string)(getenv('RESEND_WEBHOOK_SECRET') ?: '')) !== '') return ['Bounces and complaints come back', true, 'A bounced or complaining address is never emailed again.'];
    return ['Bounces and complaints come back', false, 'Before the first email to the old partners: in Resend add a webhook to '.rtrim(canonical_base_url(), '/').'/m/resend-webhook.php (delivered, bounced, complained) and put its signing secret in RESEND_WEBHOOK_SECRET on the server.'];
}

/* Text messages go out only through Termii (sms_provider_live() in m/inc/sms.php). Without it Nigerian customers get
   order updates and pickup codes by email only; pickup and phone codes are only written to the log. Selling does not
   wait for it, so this row is a warning ('warn'), never a blocker. */
function launch_row_sms(): array
{
    $label = 'Text messages (Nigeria)';
    $live = function_exists('sms_provider_live') ? sms_provider_live()
        : (strtolower(trim((string)getenv('SMS_PROVIDER'))) === 'termii' && trim((string)getenv('TERMII_API_KEY')) !== '');
    if ($live) return [$label, true, 'Termii sends order updates (shipped, out for delivery, delivered) and stockist pickup codes to Nigerian phones.'];
    $termii = strtolower(trim((string)getenv('SMS_PROVIDER'))) === 'termii';
    /* sign-up waits for a texted code when phone codes are required, so with no live SMS nobody could open an account */
    if (function_exists('setting') && setting('auth.require_phone_otp', '0') === '1') {
        return [$label, false, ($termii ? 'SMS_PROVIDER is termii, but TERMII_API_KEY is not set. ' : '')
            .'Sign-up requires a phone code (Site settings), and no text can be sent, so nobody can open an account. Set SMS_PROVIDER=termii and TERMII_API_KEY on the server, or turn off the phone code requirement.'];
    }
    return [$label, 'warn', ($termii ? 'SMS_PROVIDER is termii, but TERMII_API_KEY is not set. ' : '')
        .'Set SMS_PROVIDER=termii and TERMII_API_KEY on the server to send order and pickup texts in Nigeria. Until then no text goes out (pickup and phone codes are only logged) and customers get email only. You can launch without it.'];
}

/* Every folder the site saves files to, by what is kept there. The same four that start.sh prepares on each boot. */
function launch_upload_folders(): array
{
    $photos = rtrim((string)(getenv('UPLOAD_DIR') ?: ''), '/\\');
    if ($photos === '' && !app_is_production()) $photos = sys_get_temp_dir().'/upward-product-images';
    $folders = ['Product photos and banners' => $photos];
    if (function_exists('manual_payment_upload_dir')) $folders['Bank-transfer payment proofs'] = manual_payment_upload_dir();
    if (function_exists('support_upload_dir')) $folders['Support attachments and ID documents'] = support_upload_dir();
    if (function_exists('lab_report_dir')) $folders['Lab reports'] = lab_report_dir();
    return $folders;
}

function launch_row_uploads(?array $folders = null): array
{
    $folders = $folders ?? launch_upload_folders();
    $problems = [];
    foreach ($folders as $label => $dir) {
        if ($dir === '') $problems[] = $label.': no folder is set';
        elseif (!is_dir($dir)) $problems[] = $label.': '.$dir.' does not exist';
        elseif (!is_writable($dir)) $problems[] = $label.': '.$dir.' cannot be written to';
    }
    if (!$problems) return ['Upload folders can be written to', true, implode(', ', array_keys($folders)).'. Keep the Railway volume mounted at /var/www/data so they survive a deploy.'];
    return ['Upload folders can be written to', false, implode('; ', $problems).'. Uploads there fail until this is fixed: mount the Railway volume at /var/www/data and restart the service.'];
}

/* An approval reference: blank is not ready, the pre-filled starting value is amber, anything else is the owner's. */
function launch_approval_placeholder(string $value): bool
{
    return (bool)preg_match('/^OWNER-APPROVED-/i', trim($value));
}

function launch_row_approval(string $name, string $label, string $what): array
{
    $value = ops_ref($name);
    if ($value === '') return [$label, false, 'Blank. '.$what.' Fill it in under Admin > Switches > Approvals.'];
    if (launch_approval_placeholder($value)) return [$label, 'amber', 'Still the starting placeholder ('.$value.'): replace with the real reference (the document, date or person behind the approval) in Admin > Switches > Approvals. '.$what];
    return [$label, true, $value.'. '.$what];
}

/* How visits and sales are measured: the same IDs the pages print, read the same way (tracking_id() in inc/track_php.php:
   the server variable if set, else Admin > Switches > Values, checked against the platform's format). A value that is
   filled in but malformed loads nothing on the site, so it is named here instead of passing as set. Google Analytics or
   the Meta pixel is needed to see what visitors do (blocking); Google Ads and TikTok are optional ('optional' when
   blank, 'warn' when half set or malformed), and never block the launch. */
function launch_rows_tracking(): array
{
    if (!function_exists('tracking_id')) require_once __DIR__.'/track_php.php';
    $bad = static function (string $name): string {
        $raw = ops_value($name);
        if ($raw === '' || tracking_id($name) !== '') return '';
        return $name.' is "'.substr($raw, 0, 40).'", which is not in the form the platform gives out, so nothing loads ('
            .(ops_forced_by_server($name) ? 'set on the server; change it there' : 'fix it in Admin > Switches > Values').'). ';
    };
    $where = static fn(string $name): string => ops_forced_by_server($name) ? ' (server variable)' : ' (Admin > Switches > Values)';
    $consent = ' Loads only for visitors who accept cookies and whose browser does not send Global Privacy Control.';

    $ga4 = tracking_id('GA4_ID'); $pixel = tracking_id('META_PIXEL_ID');
    $on = [];
    if ($ga4 !== '') $on[] = 'Google Analytics '.$ga4.$where('GA4_ID');
    if ($pixel !== '') $on[] = 'Meta pixel '.$pixel.$where('META_PIXEL_ID').(trim((string)getenv('META_CAPI_TOKEN')) !== ''
        ? ', with purchases also sent from the server (META_CAPI_TOKEN is set)'
        : '; set META_CAPI_TOKEN on the server to send purchases from the server too, which ad blockers cannot stop');
    $rows = [[
        'Visitor analytics: Google Analytics 4 and/or Meta pixel',
        $on !== [],
        $bad('GA4_ID').$bad('META_PIXEL_ID').($on ? 'On: '.implode('. ', $on).'.' : 'Neither is set. Enter GA4_ID or META_PIXEL_ID in Admin > Switches > Values.')
            .' Page views, add to bag, checkout and purchase.'.$consent.' Email sign-ups and order sources are stored regardless.',
    ]];

    $aw = tracking_id('GOOGLE_ADS_ID'); $label = tracking_id('GOOGLE_ADS_PURCHASE_LABEL');
    $awBad = $bad('GOOGLE_ADS_ID').$bad('GOOGLE_ADS_PURCHASE_LABEL');
    if ($aw !== '' && $label !== '') $rows[] = ['Google Ads purchase conversions (optional)', true, 'Each paid order is counted as a conversion in Google Ads ('.$aw.'/'.$label.$where('GOOGLE_ADS_ID').').'.$consent];
    elseif ($aw !== '' || $label !== '' || $awBad !== '') $rows[] = ['Google Ads purchase conversions (optional)', 'warn', $awBad
        .($aw === '' ? 'The conversion ID (GOOGLE_ADS_ID, AW-...) is missing. ' : '').($label === '' ? 'The purchase conversion label (GOOGLE_ADS_PURCHASE_LABEL) is missing. ' : '')
        .'No purchase is counted in Google Ads until both are set in Admin > Switches > Values. You can launch without it.'];
    else $rows[] = ['Google Ads purchase conversions (optional)', 'optional', 'Not set. To count paid orders in Google Ads, enter GOOGLE_ADS_ID (AW-...) and GOOGLE_ADS_PURCHASE_LABEL in Admin > Switches > Values. You can launch without it.'];

    $tt = tracking_id('TIKTOK_PIXEL_ID'); $ttBad = $bad('TIKTOK_PIXEL_ID');
    if ($tt !== '') $rows[] = ['TikTok pixel (optional)', true, 'TikTok pixel '.$tt.$where('TIKTOK_PIXEL_ID').': product views, add to bag, checkout, payment info, purchases (CompletePayment) and sign-ups.'.$consent];
    elseif ($ttBad !== '') $rows[] = ['TikTok pixel (optional)', 'warn', $ttBad.'You can launch without it.'];
    else $rows[] = ['TikTok pixel (optional)', 'optional', 'Not set. To measure TikTok ads, enter TIKTOK_PIXEL_ID in Admin > Switches > Values. You can launch without it.'];
    return $rows;
}

/* "Continue with Google" for shoppers (m/inc/google_signin.php): offered only with both server values set. Optional: the
   shop sells without it, so a blank pair is 'optional' and half a pair is a 'warn', never a blocker. */
function launch_row_google_signin(): array
{
    $label = 'Google sign-in for shoppers (optional)';
    $id = trim((string)(getenv('GOOGLE_CLIENT_ID') ?: ''));
    $secret = trim((string)(getenv('GOOGLE_CLIENT_SECRET') ?: ''));
    $base = rtrim(canonical_base_url(), '/');
    $redirect = (str_starts_with($base, 'https://') ? $base : 'https://livingupward.com').'/m/google-callback.php';
    if ($id !== '' && $secret !== '') return [$label, true, 'On: shoppers see "Continue with Google" on Sign in, Create account and the Smartship account step at checkout. '
        .'The Google client must list '.$redirect.' as an authorized redirect URI. The Business Center and the admin never use it.'];
    $how = 'To offer "Continue with Google": in Google Cloud Console go to APIs & Services > OAuth consent screen and set the app name Upward, the support email and the scopes openid, email and profile. '
        .'Then go to Credentials > Create OAuth client ID > Web application and add the authorized redirect URI '.$redirect.'. '
        .'Put the client ID in GOOGLE_CLIENT_ID and the client secret in GOOGLE_CLIENT_SECRET on the server (Railway variables). You can launch without it.';
    if ($id !== '' || $secret !== '') return [$label, 'warn', ($id === '' ? 'GOOGLE_CLIENT_SECRET is set but GOOGLE_CLIENT_ID is not' : 'GOOGLE_CLIENT_ID is set but GOOGLE_CLIENT_SECRET is not')
        .', so the button stays hidden. '.$how];
    return [$label, 'optional', 'Not set. '.$how];
}

/* The product feed for catalog ads (m/catalog.php): an address to paste, not a setting, so the row is information. */
function launch_row_catalog_feed(): array
{
    $base = function_exists('canonical_base_url') ? canonical_base_url() : '';
    $url = $base.'/m/catalog.php';
    $others = [];
    foreach (countries_all(true) as $code => $c) {
        if (strtoupper((string)$code) === 'US') continue;
        $others[] = (string)$c['name'].' in '.strtoupper((string)$c['currency']).': '.$url.'?country='.strtoupper((string)$code);
    }
    return ['Product feed: '.$url, 'info',
        'Paste this address into Meta Commerce Manager (Catalog > Data sources > Data feed, on a daily schedule) and Google Merchant Center'
        .' (Products > Add products > From a file, by link, fetched daily). It lists every product on sale with its price in US dollars, stock and photo,'
        .' and a dated bundle only while it is on sale, at its bundle price with its end date.'
        .($others ? ' For another country: '.implode('; ', $others).'.' : '')];
}

/* US sales tax needs a decision on record: either it is charged (TAX_STATE and TAX_RATE on the server, read by
   tax_rate_for() in m/inc/orders.php), or the owner has recorded "none" in Admin > Switches > Values. */
function launch_row_sales_tax(): array
{
    $state = strtoupper(trim((string)(getenv('TAX_STATE') ?: '')));
    $rate = (float)(getenv('TAX_RATE') ?: 0);
    if ($state !== '' && $rate > 0) return ['US sales tax decision', true, rtrim(rtrim(number_format($rate, 3), '0'), '.').'% is charged on orders shipped to '.$state.'.'];
    if (strtolower(ops_value('US_SALES_TAX')) === 'none') return ['US sales tax decision', true, 'Recorded: no US sales tax is charged.'];
    return ['US sales tax decision', false, 'No decision is recorded, and no US sales tax is charged. To charge it, set TAX_STATE and TAX_RATE on the server. If your tax adviser confirms none is due, type none in Admin > Switches > Values > US sales tax.'];
}
