<?php
/*
 * Country Management (m_countries).
 *
 * Every price in the catalogue is in US dollars and every point is worth $1 of
 * commission. Each country converts with two separate rates:
 *   sales_rate       local currency per $1 of PRICE      (Nigeria: 1500)
 *   commission_rate  local currency per point of PAY     (Nigeria: 1000)
 * The rates are policy numbers set by the owner in admin, not exchange-rate feeds.
 */

function countries_all(bool $enabledOnly = false, bool $refresh = false): array
{
    if ($refresh || !isset($GLOBALS['upward_countries_cache'])) {
        $GLOBALS['upward_countries_cache'] = [];
        $db = function_exists('db') ? db() : null;
        if ($db) {
            $q = @mysqli_query($db, 'SELECT * FROM m_countries ORDER BY sort_order,name');
            if ($q) while ($row = mysqli_fetch_assoc($q)) $GLOBALS['upward_countries_cache'][(string)$row['country_code']] = $row;
        }
    }
    $rows = $GLOBALS['upward_countries_cache'];
    if ($enabledOnly) $rows = array_filter($rows, static function ($row) { return (int)$row['enabled'] === 1; });
    return $rows;
}

/* The built-in fallback when the table is unavailable: US dollars at par. */
function country_fallback(): array
{
    return ['country_code'=>'US','name'=>'United States','currency'=>'USD','currency_symbol'=>'$','sales_rate'=>'1',
        'commission_rate'=>'1','payout_minimum_local'=>'50','shipping_flat_local'=>'0','free_shipping_threshold_local'=>'0',
        'vat_rate'=>'0','enabled'=>'1','sort_order'=>'10'];
}

function country_get(string $code): ?array
{
    $code = strtoupper(trim($code));
    $all = countries_all();
    return $all[$code] ?? null;
}

function country_default(): array
{
    $code = function_exists('setting') ? (string)setting('default_country', 'US') : 'US';
    $country = country_get($code);
    if ($country && (int)$country['enabled'] === 1) return $country;
    foreach (countries_all(true) as $row) return $row;
    return country_fallback();
}

/*
 * The shopper's country, which sets the currency and prices they see:
 *   1. a country chosen this session (the footer picker, checkout's ship-to country, or the
 *      Brand Partner's own country, which is set when they sign in);
 *   2. otherwise where the visitor is (country_visitor_location());
 *   3. otherwise the default country (US dollars).
 * A country is used only when the owner has enabled it in Country Management.
 */
function country_current(): array
{
    foreach ([(string)($_SESSION['m_country'] ?? ''), country_visitor_location()] as $code) {
        $code = strtoupper($code);
        if ($code === '') continue;
        $country = country_get($code);
        if ($country && (int)$country['enabled'] === 1) return $country;
    }
    return country_default();
}

/*
 * The visitor's country from their connection, worked out once per session. A CDN in front of
 * the site supplies it directly (Cloudflare CF-IPCountry, CloudFront, Vercel, Fastly); without
 * one it comes from the IP ranges loaded by bin/geoip-import.php. '' when unknown.
 */
function country_visitor_location(): string
{
    if (isset($_SESSION['m_geo_country']) && is_string($_SESSION['m_geo_country'])) return $_SESSION['m_geo_country'];
    $code = '';
    foreach (['HTTP_CF_IPCOUNTRY', 'HTTP_CLOUDFRONT_VIEWER_COUNTRY', 'HTTP_X_VERCEL_IP_COUNTRY', 'HTTP_FASTLY_GEO_COUNTRY', 'HTTP_X_COUNTRY_CODE'] as $header) {
        $value = strtoupper(trim((string)($_SERVER[$header] ?? '')));
        if (preg_match('/^[A-Z]{2}$/', $value) && !in_array($value, ['XX', 'T1', 'A1', 'A2', 'EU', 'AP'], true)) { $code = $value; break; }
    }
    if ($code === '' && function_exists('client_ip') && function_exists('db') && ($db = db())) {
        $ip = country_ip_key((string)client_ip());
        if ($ip !== '') {
            $stmt = @$db->prepare('SELECT country_code,ip_end FROM m_geo_ip_ranges WHERE ip_start<=? ORDER BY ip_start DESC LIMIT 1');
            if ($stmt) {
                $stmt->bind_param('s', $ip);
                if ($stmt->execute() && ($row = $stmt->get_result()->fetch_assoc()) && strcmp((string)$row['ip_end'], $ip) >= 0) $code = strtoupper((string)$row['country_code']);
            }
        }
    }
    /* only a country that was actually found is remembered: a visitor who arrives before the IP list has loaded (the
       first minutes after a deploy) is looked up again on their next page instead of staying "unknown" all visit */
    if ($code !== '' && session_status() === PHP_SESSION_ACTIVE) $_SESSION['m_geo_country'] = $code;
    return $code;
}

/* When the IP-to-country list was last loaded (unix time, 0 when never): the footer credits DB-IP while
   one is loaded, and m/cron.d/70-geoip.php refreshes it monthly. */
function geoip_loaded_at(): int { return function_exists('setting_float') ? (int)setting_float('geoip.loaded_at', 0.0, 0.0) : 0; }
function geoip_loaded(): bool { return geoip_loaded_at() > 0; }

/* An IP address as 16 bytes (IPv4 as ::ffff:a.b.c.d) so IPv4 and IPv6 ranges sort in one list. */
function country_ip_key(string $ip): string
{
    $packed = @inet_pton(trim($ip));
    if ($packed === false) return '';
    return strlen($packed) === 4 ? str_repeat("\x00", 10)."\xff\xff".$packed : $packed;
}

/* The Brand Partner's own country (their profile), or '' when it is not set. */
function country_for_member(string $memberId): string
{
    $db = function_exists('db') ? db() : null;
    if (!$db || $memberId === '') return '';
    $stmt = @$db->prepare('SELECT country_code FROM m_member_profiles WHERE member_id=? LIMIT 1');
    if (!$stmt) return '';
    $stmt->bind_param('s', $memberId);
    if (!$stmt->execute()) return '';
    return strtoupper((string)($stmt->get_result()->fetch_row()[0] ?? ''));
}

/* The Brand Partner (MLM) program runs in this country: switched on in Admin > Countries (Nigeria only at launch,
   owner 2026-10-19) and the country is open for selling. Everywhere else people buy retail. */
function country_mlm(string $code): bool
{
    $country = $code !== '' ? country_get($code) : null;
    return $country !== null && (int)($country['enabled'] ?? 0) === 1 && (int)($country['brand_partner_program'] ?? 0) === 1;
}

/* Show the Brand Partner program (join links, income disclosure, Business Center sign-in) on the public site: only to a
   visitor whose country runs it, or a signed-in Brand Partner whose own country runs it. The site shows no MLM to
   anyone else, and a visitor whose country is unknown sees the default country (retail). */
function mlm_shown(): bool
{
    $memberId = (string)($_SESSION['m_distributor_id'] ?? '');
    if ($memberId !== '' && ($own = country_for_member($memberId)) !== '') return country_mlm($own);
    return country_mlm((string)(country_current()['country_code'] ?? ''));
}

/* PV follows the program: an order in a country that does not run the Brand Partner program carries no PV. This is the
   rule the commission engine applies when the order is paid (compensation_capture_order_tx()); the order stores the
   same figure, so partner pages, receipts and emails show the PV actually credited (go-live audit 2026-11-12, #59 and
   #77). A country code the Countries table does not know keeps its PV, as it does in the engine. */
function country_pv_counts(string $code): bool
{
    $code = strtoupper(trim($code));
    if ($code === '' || country_get($code) === null) return true;
    return country_mlm($code);
}

/* The partner's own country runs the Brand Partner program. Program emails (statements, team news, activity reminders)
   go only to these partners; a partner with no country on their profile is not written to (audit 2026-11-12, #128). */
function country_member_in_program(string $memberId): bool
{
    $home = country_for_member($memberId);
    return $home !== '' && country_mlm($home);
}

function country_set_current(string $code): bool
{
    $country = country_get($code);
    if (!$country || (int)$country['enabled'] !== 1) return false;
    $_SESSION['m_country'] = (string)$country['country_code'];
    return true;
}

/* The countries the store delivers to: open for selling and with at least one delivery zone. [code => name] */
function countries_delivered(): array
{
    $out = [];
    if (!function_exists('shipping_zones_for')) return $out;
    foreach (countries_all(true) as $country) {
        $code = (string)$country['country_code'];
        if (shipping_zones_for($code)) $out[$code] = (string)$country['name'];
    }
    return $out;
}

/* "the United States and Nigeria": the delivered countries as a phrase. */
function countries_phrase(array $names): string
{
    $names = array_values(array_map(static fn($n): string => (strncmp((string)$n, 'United ', 7) === 0 ? 'the ' : '').(string)$n, $names));
    if (count($names) < 2) return (string)($names[0] ?? '');
    return implode(', ', array_slice($names, 0, -1)).' and '.end($names);
}

/* A visitor whose own country has no delivery zone, and who has not chosen a country to shop in, is told where the
   store delivers and offered those countries (go-live audit 2026-11-12, #101). Returns [code => name] of the countries
   delivered to, or null when there is nothing to say. */
function country_delivery_notice(): ?array
{
    if (!empty($_SESSION['m_country'])) return null;
    $here = country_visitor_location();
    if ($here === '') return null;
    $to = countries_delivered();
    if (!$to || isset($to[$here])) return null;
    return $to;
}

/* A US-dollar price in the country's currency, rounded to its whole unit. */
function price_usd_to_local(float $usd, ?array $country = null): float
{
    $country = $country ?: country_current();
    $local = $usd * (float)$country['sales_rate'];
    return strtoupper((string)$country['currency']) === 'USD' ? round($local, 2) : round($local, 0);
}

/* Points (= $ of commission) in the country's currency at its commission rate. */
function points_to_local(float $points, ?array $country = null): float
{
    $country = $country ?: country_current();
    return round($points * (float)$country['commission_rate'], 2);
}

function money_in(float $amount, string $currency): string
{
    $currency = strtoupper($currency);
    $symbol = '';
    foreach (countries_all() as $row) if (strtoupper((string)$row['currency']) === $currency) { $symbol = (string)$row['currency_symbol']; break; }
    if ($currency === 'USD') return ($symbol ?: '$').number_format($amount, 2);
    $decimals = abs($amount - round($amount)) < 0.005 ? 0 : 2;
    return ($symbol !== '' ? $symbol : $currency.' ').number_format($amount, $decimals);
}
