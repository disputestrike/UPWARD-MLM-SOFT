<?php
declare(strict_types=1);

/*
 * Delivery price by where the order is going.
 *
 * Each approved country can have shipping zones (Admin > Shipping). A zone matches by ZIP prefix or range
 * (US), by state, by city, or as the rest of the country, and carries its own price in the country's
 * currency, an optional extra price for each unit after the first, and a "free over" order value. The first
 * matching zone in the list order wins, so put narrow zones (a city, a ZIP range) above wide ones (a state).
 * A country with no zones keeps the older single flat rate. With no address typed yet the "rest of the
 * country" zone gives an estimate that checkout confirms once the address is in.
 */

/* ---------- US states ---------- */

function shipping_us_states(): array
{
    return [
        'AL'=>'Alabama','AK'=>'Alaska','AZ'=>'Arizona','AR'=>'Arkansas','CA'=>'California','CO'=>'Colorado','CT'=>'Connecticut','DE'=>'Delaware',
        'DC'=>'District of Columbia','FL'=>'Florida','GA'=>'Georgia','HI'=>'Hawaii','ID'=>'Idaho','IL'=>'Illinois','IN'=>'Indiana','IA'=>'Iowa',
        'KS'=>'Kansas','KY'=>'Kentucky','LA'=>'Louisiana','ME'=>'Maine','MD'=>'Maryland','MA'=>'Massachusetts','MI'=>'Michigan','MN'=>'Minnesota',
        'MS'=>'Mississippi','MO'=>'Missouri','MT'=>'Montana','NE'=>'Nebraska','NV'=>'Nevada','NH'=>'New Hampshire','NJ'=>'New Jersey','NM'=>'New Mexico',
        'NY'=>'New York','NC'=>'North Carolina','ND'=>'North Dakota','OH'=>'Ohio','OK'=>'Oklahoma','OR'=>'Oregon','PA'=>'Pennsylvania','RI'=>'Rhode Island',
        'SC'=>'South Carolina','SD'=>'South Dakota','TN'=>'Tennessee','TX'=>'Texas','UT'=>'Utah','VT'=>'Vermont','VA'=>'Virginia','WA'=>'Washington',
        'WV'=>'West Virginia','WI'=>'Wisconsin','WY'=>'Wyoming','PR'=>'Puerto Rico','VI'=>'U.S. Virgin Islands','GU'=>'Guam','AS'=>'American Samoa',
        'MP'=>'Northern Mariana Islands',
    ];
}

/* "TX", "tx" or "Texas" -> "TX"; '' when it is not a US state. */
function shipping_us_state_code(string $value): string
{
    $v = strtoupper(trim($value));
    $states = shipping_us_states();
    if (isset($states[$v])) return $v;
    foreach ($states as $code => $name) if (strtoupper($name) === $v) return $code;
    return '';
}

/* The US state a ZIP code belongs to, from its first three digits (the USPS prefix ranges), or '' when the prefix is
   not a single state's here: military mail (APO/FPO: 090-098, 340, 962-966), the Pacific territories that share 969,
   an unassigned prefix, or text that is not a ZIP. Used so a ZIP-priced zone applies only to an address whose state
   agrees with its ZIP (go-live audit 2026-11-12, #147: a Dallas ZIP typed with Hawaii got the Dallas price). */
function shipping_us_zip_state(string $zip): string
{
    $digits = preg_replace('/\D/', '', $zip) ?? '';
    if (strlen($digits) < 3) return '';
    $p = (int)substr($digits, 0, 3);
    static $ranges = [
        [5,5,'NY'],[6,7,'PR'],[8,8,'VI'],[9,9,'PR'],[10,27,'MA'],[28,29,'RI'],[30,38,'NH'],[39,49,'ME'],[50,59,'VT'],[60,69,'CT'],[70,89,'NJ'],
        [100,149,'NY'],[150,196,'PA'],[197,199,'DE'],[200,200,'DC'],[201,201,'VA'],[202,205,'DC'],[206,219,'MD'],[220,246,'VA'],[247,268,'WV'],
        [270,289,'NC'],[290,299,'SC'],[300,319,'GA'],[320,339,'FL'],[341,342,'FL'],[344,344,'FL'],[346,347,'FL'],[349,349,'FL'],[350,369,'AL'],
        [370,385,'TN'],[386,397,'MS'],[398,399,'GA'],[400,427,'KY'],[430,459,'OH'],[460,479,'IN'],[480,499,'MI'],[500,528,'IA'],[530,549,'WI'],
        [550,567,'MN'],[570,577,'SD'],[580,588,'ND'],[590,599,'MT'],[600,629,'IL'],[630,658,'MO'],[660,679,'KS'],[680,693,'NE'],[700,714,'LA'],
        [716,729,'AR'],[730,732,'OK'],[733,733,'TX'],[734,749,'OK'],[750,799,'TX'],[800,816,'CO'],[820,831,'WY'],[832,838,'ID'],[840,847,'UT'],
        [850,865,'AZ'],[870,884,'NM'],[885,885,'TX'],[889,898,'NV'],[900,961,'CA'],[967,968,'HI'],[970,979,'OR'],[980,994,'WA'],[995,999,'AK'],
    ];
    foreach ($ranges as [$from, $to, $state]) if ($p >= $from && $p <= $to) return $state;
    return '';
}

/* The key a state is matched on: the two-letter code for the US, the lower-case name elsewhere. */
function shipping_state_key(string $countryCode, string $state): string
{
    $state = trim($state);
    if (strtoupper($countryCode) === 'US') return shipping_us_state_code($state);
    $k = strtolower(preg_replace('/\s+/', ' ', $state) ?? '');
    if ($k === 'fct' || $k === 'abuja' || $k === 'federal capital territory') return 'federal capital territory';
    return $k;
}

/* ---------- zones ---------- */

function shipping_tables_ready(): bool
{
    static $ok = null;
    if ($ok !== null) return $ok;
    $db = function_exists('db') ? db() : null;
    if (!$db) return $ok = false;
    $q = @mysqli_query($db, "SHOW TABLES LIKE 'm_shipping_zones'");
    return $ok = ($q && mysqli_num_rows($q) > 0);
}

/* Active zones of a country in list order. */
function shipping_zones_for(string $countryCode, bool $refresh = false): array
{
    static $cache = [];
    $cc = strtoupper(trim($countryCode));
    if ($refresh) $cache = [];
    if (isset($cache[$cc])) return $cache[$cc];
    $rows = [];
    if (shipping_tables_ready()) {
        $st = mysqli_prepare(db(), "SELECT * FROM m_shipping_zones WHERE country_code=? AND active=1 ORDER BY sort_order ASC,id ASC");
        if ($st) {
            mysqli_stmt_bind_param($st, 's', $cc);
            if (mysqli_stmt_execute($st)) { $res = mysqli_stmt_get_result($st); if ($res) while ($r = mysqli_fetch_assoc($res)) $rows[] = $r; }
        }
    }
    return $cache[$cc] = $rows;
}

/* Is there at least one active zone anywhere (so delivery pricing is set up)? */
function shipping_zones_exist(): bool
{
    static $any = null;
    if ($any !== null) return $any;
    if (!shipping_tables_ready()) return $any = false;
    $q = @mysqli_query(db(), "SELECT 1 FROM m_shipping_zones WHERE active=1 LIMIT 1");
    return $any = ($q && mysqli_num_rows($q) > 0);
}

/* The items of a zone's match list, split on commas, semicolons and line breaks. */
function shipping_match_items(string $values): array
{
    return array_values(array_filter(array_map('trim', preg_split('/[,;\r\n]+/', $values) ?: []), static fn($v) => $v !== ''));
}

function shipping_zone_matches(array $zone, array $dest, string $countryCode): bool
{
    $kind = (string)$zone['match_kind'];
    if ($kind === 'rest') return true;
    $items = shipping_match_items((string)$zone['match_values']);
    if (!$items) return false;
    if ($kind === 'state') {
        $key = shipping_state_key($countryCode, (string)($dest['state'] ?? ''));
        if ($key === '') return false;
        foreach ($items as $item) if (shipping_state_key($countryCode, $item) === $key) return true;
        return false;
    }
    if ($kind === 'city') {
        $city = strtolower(preg_replace('/\s+/', ' ', trim((string)($dest['city'] ?? ''))) ?? '');
        if ($city === '') return false;
        foreach ($items as $item) if (strtolower(preg_replace('/\s+/', ' ', $item) ?? '') === $city) return true;
        return false;
    }
    if ($kind === 'zip') {
        $zip = preg_replace('/\D/', '', (string)($dest['zip'] ?? '')) ?? '';
        if ($zip === '') return false;
        /* A ZIP zone is for the state its ZIP codes are in. When the chosen state is another one, the address is
           priced by its state instead. American Samoa shares Hawaii's prefix and is priced by its state zone too.
           Military mail (APO/FPO, states AA/AE/AP) is not in the state list yet and is left as it was. */
        if (strtoupper($countryCode) === 'US') {
            $chosen = shipping_us_state_code((string)($dest['state'] ?? ''));
            $zipState = shipping_us_zip_state($zip);
            if ($chosen !== '' && $zipState !== '' && $chosen !== $zipState) return false;
        }
        foreach ($items as $item) {
            if (preg_match('/^(\d{1,5})\s*-\s*(\d{1,5})$/', $item, $m)) {
                $len = max(strlen($m[1]), strlen($m[2]));
                if (strlen($zip) < $len) continue;
                $head = (int)substr($zip, 0, $len);
                if ($head >= (int)$m[1] && $head <= (int)$m[2]) return true;
            } elseif (preg_match('/^\d{1,5}$/', $item) && strncmp($zip, $item, strlen($item)) === 0) return true;
        }
    }
    return false;
}

/* The first zone that matches, or the "rest of the country" zone, or null. $exact tells whether a real match was found. */
function shipping_zone_for(string $countryCode, array $dest, ?bool &$exact = null): ?array
{
    $exact = false;
    $rest = null;
    foreach (shipping_zones_for($countryCode) as $zone) {
        if ((string)$zone['match_kind'] === 'rest') { $rest = $rest ?? $zone; continue; }
        if (shipping_zone_matches($zone, $dest, $countryCode)) { $exact = true; return $zone; }
    }
    return $rest;
}

function shipping_zone_price(array $zone, float $net, int $units): float
{
    if ($net <= 0) return 0.0;
    $free = (float)$zone['free_over_local'];
    if ($free > 0 && $net >= $free) return 0.0;
    $extra = max(0, $units - 1) * max(0.0, (float)$zone['per_extra_unit_local']);
    return round(max(0.0, (float)$zone['rate_local']) + $extra, 2);
}

/*
 * The delivery price for a bag worth $net with $units products, going to $dest (state, zip, city), or null
 * when the country has no zones (the caller then uses the older flat rate). $net is what the shopper pays for the
 * products after every saving and code, before delivery and tax: the one figure free shipping is measured on.
 * ['amount'=>float, 'zone'=>name, 'estimated'=>no address given yet, 'unmatched'=>no zone covers this address,
 *  'free_over'=>the order value from which this zone delivers free (0 when it never does)]
 */
function shipping_for_destination(array $country, float $net, int $units, array $dest): ?array
{
    $cc = strtoupper((string)($country['country_code'] ?? ''));
    if (!shipping_zones_for($cc)) return null;
    $hasDest = trim((string)($dest['state'] ?? '')) !== '' || trim((string)($dest['zip'] ?? '')) !== '' || trim((string)($dest['city'] ?? '')) !== '';
    $exact = false;
    $zone = shipping_zone_for($cc, $dest, $exact);
    /* every zone delivers free: the price is known before any address is given */
    if (shipping_always_free($cc) && !$hasDest) return ['amount' => 0.0, 'zone' => '', 'estimated' => false, 'unmatched' => false, 'eta' => '', 'free_over' => 0.0];
    if (!$zone) return ['amount' => 0.0, 'zone' => '', 'estimated' => !$hasDest, 'unmatched' => $hasDest, 'free_over' => 0.0];
    /* an estimate only until the state is known: with a state chosen, the "rest of the country" price is that
       address's price, not a guess (go-live audit 2026-11-12, #138) */
    $stateGiven = trim((string)($dest['state'] ?? '')) !== '';
    return ['amount' => shipping_zone_price($zone, $net, $units), 'zone' => (string)$zone['name'], 'estimated' => !$hasDest || (!$exact && !$stateGiven), 'unmatched' => false, 'eta' => (string)$zone['eta_text'], 'free_over' => max(0.0, (float)$zone['free_over_local'])];
}

/* True when every delivery zone of the country charges nothing: "free shipping on every order". Pages then print that
   line instead of a threshold, and the bag never calls delivery an estimate (there is nothing left to price). */
function shipping_always_free(string $countryCode): bool
{
    $zones = shipping_zones_for($countryCode);
    if (!$zones) return false;
    foreach ($zones as $z) if ((float)$z['rate_local'] > 0 || (float)$z['per_extra_unit_local'] > 0) return false;
    return true;
}

/* The order value from which delivery is free, for the "Free shipping on orders of ..." line: the "free over" of the
   zone checkout prices this shopper in. That is the zone of the address they last typed at checkout, else the standard
   ("rest of the country") zone, chosen the way shipping_for_destination() chooses it. It used to be the lowest value of
   any zone, which promised a level some addresses did not get (go-live audit 2026-11-12, #109). null when that zone
   never delivers free. */
function shipping_free_from(string $countryCode, ?array $dest = null): ?float
{
    $zone = shipping_zone_for($countryCode, $dest ?? shipping_session_destination());
    $free = $zone ? (float)$zone['free_over_local'] : 0.0;
    return $free > 0 ? $free : null;
}

/* The destination the shopper last typed in checkout (kept in the session so the bag can use it). */
function shipping_session_destination(): array
{
    $d = $_SESSION['mship_to'] ?? [];
    return is_array($d) ? ['state' => (string)($d['state'] ?? ''), 'zip' => (string)($d['zip'] ?? ''), 'city' => (string)($d['city'] ?? '')] : ['state' => '', 'zip' => '', 'city' => ''];
}
