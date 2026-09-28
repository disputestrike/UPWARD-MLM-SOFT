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

/* The shopper's country: their choice this session, else the default. */
function country_current(): array
{
    $chosen = strtoupper((string)($_SESSION['m_country'] ?? ''));
    if ($chosen !== '') {
        $country = country_get($chosen);
        if ($country && (int)$country['enabled'] === 1) return $country;
    }
    return country_default();
}

function country_set_current(string $code): bool
{
    $country = country_get($code);
    if (!$country || (int)$country['enabled'] !== 1) return false;
    $_SESSION['m_country'] = (string)$country['country_code'];
    return true;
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
