<?php
/*
 * The facts an email prints, each from its one source: names, dates and times in the reader's zone, money in their
 * currency, the label's own directions, a product's promise and price, whether a welcome code may be offered, and the
 * send-time settings from Admin > Emails > Settings. Nothing here invents a number: a price, a code or a country that
 * cannot be found comes back empty, and the email leaves that line out.
 */

/* ---------- settings (Admin > Emails > Settings) ---------- */

function email_setting(string $key, $default = null)
{
    return function_exists('setting') ? setting('email.'.$key, $default) : $default;
}

/* Every setting the Settings tab shows: label, type (select or int), choices or range, default and a line of help. */
function email_settings_schema(): array
{
    return [
        'heading_font' => ['label' => 'Heading font', 'type' => 'select', 'options' => ['sans' => 'DM Sans, like the site', 'serif' => 'Georgia (serif)'], 'default' => 'sans',
            'help' => 'The font of each email\'s main heading. Body text is always DM Sans.'],
        'zone_default' => ['label' => 'Time zone for people whose country we do not know', 'type' => 'select',
            'options' => ['America/Chicago' => 'Central (Chicago)', 'America/New_York' => 'Eastern (New York)', 'America/Denver' => 'Mountain (Denver)', 'America/Los_Angeles' => 'Pacific (Los Angeles)'],
            'default' => 'America/Chicago', 'help' => 'Nigeria, Ghana, the UK and Canada use their own time.'],
        'send_hour' => ['label' => 'Morning send hour', 'type' => 'int', 'min' => 7, 'max' => 11, 'default' => 9,
            'help' => 'Marketing that waits for the morning goes out at this hour in the reader\'s time.'],
        'quiet_start' => ['label' => 'Quiet hours start', 'type' => 'int', 'min' => 19, 'max' => 23, 'default' => 21,
            'help' => 'From this hour no marketing email goes out in the reader\'s time.'],
        'quiet_end' => ['label' => 'Quiet hours end', 'type' => 'int', 'min' => 6, 'max' => 9, 'default' => 8,
            'help' => 'Quiet hours end at this hour the next morning.'],
        'cap_day' => ['label' => 'Marketing emails per person per day', 'type' => 'int', 'min' => 0, 'max' => 3, 'default' => 1,
            'help' => '0 means no daily limit. Order and account emails never count.'],
        'cap_week' => ['label' => 'Marketing emails per person per week', 'type' => 'int', 'min' => 0, 'max' => 7, 'default' => 3,
            'help' => '0 means no weekly limit. The welcome email and the first bag reminder always go out, and they count.'],
    ];
}

/* A setting from the schema, checked: a value outside its choices or range falls back to its default. */
function email_setting_value(string $key)
{
    $field = email_settings_schema()[$key] ?? null;
    if (!$field) return email_setting($key);
    $value = email_setting($key, $field['default']);
    if ($field['type'] === 'select') return isset($field['options'][(string)$value]) ? (string)$value : $field['default'];
    if (!is_numeric($value)) return $field['default'];
    $value = (int)$value;
    return ($value < $field['min'] || $value > $field['max']) ? $field['default'] : $value;
}

/* ---------- people ---------- */

/* "Ada" from "ada okafor" or "ADA": the first word, title-cased only when it is all lower or all upper case. */
function email_first_name(string $name): string
{
    $name = trim(preg_replace('/\s+/u', ' ', $name));
    if ($name === '') return '';
    $first = explode(' ', $name)[0];
    if (strpos($first, '@') !== false) return '';
    if ($first === mb_strtolower($first, 'UTF-8') || $first === mb_strtoupper($first, 'UTF-8')) {
        $first = mb_convert_case(mb_strtolower($first, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
    }
    return $first;
}

/* "a***@g***.com": enough to recognise an address without showing it. */
function email_mask(string $email): string
{
    $email = strtolower(trim($email));
    $at = strrpos($email, '@');
    if ($at === false || $at === 0) return '***';
    $local = substr($email, 0, $at);
    $domain = substr($email, $at + 1);
    $dot = strrpos($domain, '.');
    $tld = $dot === false ? '' : substr($domain, $dot);
    return substr($local, 0, 1).'***@'.($domain !== '' ? substr($domain, 0, 1).'***' : '').$tld;
}

/* An Upward Brand Partner: a person record with this address whose account is a distributor's. */
function email_is_partner(string $email): bool
{
    $email = strtolower(trim($email));
    $db = function_exists('db') ? db() : null;
    if (!$db || $email === '') return false;
    $stmt = @$db->prepare("SELECT 1 FROM m_people WHERE canonical_email=? AND account_kind='distributor' LIMIT 1");
    if (!$stmt) return false;
    $stmt->bind_param('s', $email);
    if (!$stmt->execute()) return false;
    return (bool)$stmt->get_result()->fetch_row();
}

/* The country of a person: their contact record, else their latest order, else '' (unknown: leave prices out). */
function email_contact_country(string $email): string
{
    $email = strtolower(trim($email));
    $db = function_exists('db') ? db() : null;
    if (!$db || $email === '') return '';
    $stmt = @$db->prepare("SELECT country_code FROM m_crm_contacts WHERE email=? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param('s', $email);
        if ($stmt->execute()) {
            $code = strtoupper(trim((string)($stmt->get_result()->fetch_row()[0] ?? '')));
            if (preg_match('/^[A-Z]{2}$/', $code)) return $code;
        }
    }
    $stmt = @$db->prepare("SELECT country_code FROM m_orders WHERE LOWER(email)=? AND country_code<>'' ORDER BY id DESC LIMIT 1");
    if (!$stmt) return '';
    $stmt->bind_param('s', $email);
    if (!$stmt->execute()) return '';
    $code = strtoupper(trim((string)($stmt->get_result()->fetch_row()[0] ?? '')));
    return preg_match('/^[A-Z]{2}$/', $code) ? $code : '';
}

/* ---------- time ---------- */

/* The reader's time zone from their country; the Settings default (Central) when it is unknown. */
function email_country_zone(string $cc): string
{
    $zones = ['NG' => 'Africa/Lagos', 'GH' => 'Africa/Accra', 'GB' => 'Europe/London', 'CA' => 'America/Toronto'];
    $cc = strtoupper(trim($cc));
    return $zones[$cc] ?? (string)email_setting_value('zone_default');
}

/* The database's own clock zone: the queue compares scheduled_at with MySQL NOW(), so every time stored is in it. */
function email_db_zone(): DateTimeZone
{
    static $zone = null;
    if ($zone instanceof DateTimeZone) return $zone;
    $offset = 0;
    $db = function_exists('db') ? db() : null;
    if ($db) {
        $q = @mysqli_query($db, 'SELECT TIMESTAMPDIFF(SECOND, UTC_TIMESTAMP(), NOW())');
        if ($q && ($row = mysqli_fetch_row($q))) $offset = (int)round(((int)$row[0]) / 900) * 900;
    }
    $abs = abs($offset);
    return $zone = new DateTimeZone(sprintf('%s%02d:%02d', $offset < 0 ? '-' : '+', intdiv($abs, 3600), intdiv($abs % 3600, 60)));
}

function email_now(): DateTimeImmutable
{
    return new DateTimeImmutable('now', email_db_zone());
}

/* A database time ("2026-12-12 15:00:00") or a Unix time, as a moment. */
function email_moment($when): ?DateTimeImmutable
{
    if ($when instanceof DateTimeImmutable) return $when;
    if ($when instanceof DateTime) return DateTimeImmutable::createFromMutable($when);
    if (is_int($when) || (is_string($when) && ctype_digit($when))) return (new DateTimeImmutable('@'.(int)$when))->setTimezone(email_db_zone());
    $when = trim((string)$when);
    if ($when === '') return null;
    try { return new DateTimeImmutable($when, email_db_zone()); } catch (Throwable $e) { return null; }
}

/* "Dec 12, 2026" */
function email_date($when): string
{
    $m = email_moment($when);
    return $m ? $m->format('M j, Y') : '';
}

/* "9:00 AM CT" in the given zone. */
function email_time($when, string $zone = 'America/Chicago'): string
{
    $m = email_moment($when);
    if (!$m) return '';
    try { $tz = new DateTimeZone($zone); } catch (Throwable $e) { $tz = new DateTimeZone('America/Chicago'); $zone = 'America/Chicago'; }
    $local = $m->setTimezone($tz);
    $abbr = ['America/Chicago' => 'CT', 'Africa/Lagos' => 'WAT'][$zone] ?? $local->format('T');
    return $local->format('g:i A').' '.$abbr;
}

/* Quiet hours as [start, end, morning send hour]; start == end means none. */
function email_quiet_hours(): array
{
    return [(int)email_setting_value('quiet_start'), (int)email_setting_value('quiet_end'), (int)email_setting_value('send_hour')];
}

/* Is this moment inside quiet hours in the reader's zone? */
function email_in_quiet_hours(string $cc, ?DateTimeImmutable $at = null): bool
{
    [$start, $end] = email_quiet_hours();
    if ($start === $end) return false;
    $hour = (int)($at ?? email_now())->setTimezone(new DateTimeZone(email_country_zone($cc)))->format('G');
    return $start > $end ? ($hour >= $start || $hour < $end) : ($hour >= $start && $hour < $end);
}

/* When a message for this country may go out, in the database's zone. Instant flows go now. Anything else due inside
   quiet hours moves to the morning send hour (never earlier than the end of quiet hours). */
function email_next_send_at(string $cc, ?DateTimeImmutable $due = null, bool $instant = false): DateTimeImmutable
{
    $db = email_db_zone();
    $due = $due ?? email_now();
    if ($instant || !email_in_quiet_hours($cc, $due)) return $due->setTimezone($db);
    [$start, $end, $sendHour] = email_quiet_hours();
    $local = $due->setTimezone(new DateTimeZone(email_country_zone($cc)));
    $hour = (int)$local->format('G');
    $morning = max($sendHour, $end);
    $day = ($start > $end && $hour >= $start) ? $local->modify('+1 day') : $local;
    return $day->setTime($morning, 0, 0)->setTimezone($db);
}

/* ---------- money and products ---------- */

function email_money(float $amount, string $currency): string
{
    return money_in($amount, $currency);
}

/* How many days an order line lasts, one serving a day: the label's servings times the quantity (30 a bottle when the
   label gives none). A short-program bottle lasts its program. */
function email_supply_days(array $product, int $qty): int
{
    $qty = max(1, $qty);
    $program = function_exists('product_program') ? product_program($product) : null;
    if ($program) return (int)$program['max_days'];
    $sku = function_exists('facts_sku') ? facts_sku($product) : '';
    $facts = $sku !== '' && function_exists('supplement_facts') ? supplement_facts($sku) : null;
    $servings = (int)($facts['servings'] ?? 0);
    return ($servings > 0 ? $servings : 30) * $qty;
}

/* The label's own directions for a product, plus the program rule for a short-program bottle and the diet and exercise
   line for OnFire. '' when the label is not on file. */
function email_label_use(array $product): string
{
    $sku = function_exists('facts_sku') ? facts_sku($product) : '';
    $facts = $sku !== '' && function_exists('supplement_facts') ? supplement_facts($sku) : null;
    $use = trim((string)($facts['use'] ?? ''));
    if ($use === '') return '';
    $program = function_exists('product_program') ? product_program($product) : null;
    if ($program) $use .= ' '.program_rule($program);
    $name = strtolower(preg_replace('/[^a-z]/i', '', (string)($facts['name'] ?? ($product['product_name'] ?? ''))));
    if ($name === 'onfire') $use .= ' Use it as part of a diet and exercise program.';
    return $use;
}

/* What an email shows of a product: name, page, photo, its one promise and outcome, the retail price in the reader's
   currency ('' when the country is unknown, not open, or the price is 0) and the label's directions. */
function email_product_view(int $pid, string $cc): array
{
    $view = ['id' => $pid, 'name' => '', 'url' => '', 'img' => '', 'promise' => '', 'outcome' => '', 'price_text' => '', 'use' => '', 'sku' => '', 'slug' => ''];
    $onSale = function_exists('product') ? product($pid) : null;
    $row = $onSale ?: (function_exists('product_row') ? product_row($pid) : null);
    if (!$row) return $view;
    $base = function_exists('app_url') ? (string)app_url() : '';
    $entry = function_exists('product_lineup_entry') ? product_lineup_entry($row) : null;
    $sku = function_exists('facts_sku') ? facts_sku($row) : '';
    if ($sku === '' && $entry) $sku = (string)$entry['sku'];
    $view['name'] = trim((string)($row['product_name'] ?? ($entry['name'] ?? '')));
    $view['url'] = $base.'/m/product.php?id='.(int)$row['product_id'];
    $view['sku'] = $sku;
    $view['slug'] = (string)($entry['slug'] ?? '');
    if ($entry && is_file(dirname(__DIR__).'/assets/products/'.$entry['slug'].'.jpg')) $view['img'] = $base.'/m/assets/products/'.$entry['slug'].'.jpg';
    elseif (function_exists('pimg') && ($photo = pimg($row)) !== '') $view['img'] = $base.$photo;
    if ($sku !== '' && function_exists('product_outcome')) {
        $outcome = product_outcome($sku);
        $view['promise'] = trim((string)$outcome['promise']);
        $view['outcome'] = trim((string)$outcome['outcome']);
    }
    $view['use'] = email_label_use($row);
    /* the retail price, never a partner's: an email is read away from the site, so the channel is fixed to retail
       (pricing_display_price() would read the session of whoever happens to send it) */
    $country = ($onSale && $cc !== '' && function_exists('country_get')) ? country_get($cc) : null;
    if ($country && (int)($country['enabled'] ?? 0) === 1 && function_exists('price_unit')) {
        $unit = price_unit($onSale, 'retail', $country);
        if ((float)$unit['local'] > 0) $view['price_text'] = money_in((float)$unit['local'], (string)$unit['currency']);
    }
    return $view;
}

/* The welcome code this person may be offered: the live welcome promo, or null when there is none, promotions are off,
   the address has bought before (the code is for a first order), or the address is a Brand Partner's. */
function email_welcome_code_for(string $email): ?array
{
    @include_once __DIR__.'/offers.php';
    if (!function_exists('welcome_offer') || !function_exists('promotions_enabled') || !promotions_enabled()) return null;
    $promo = welcome_offer();
    if (!$promo) return null;
    if (promo_first_order_blocked($promo, $email, '')) return null;
    if (email_is_partner($email)) return null;
    return $promo;
}

/* ---------- engagement ---------- */

/* A tracked email link was opened: mark the contact who got that email as engaged. The token is random (step 5 of the
   email foundations), so the address never appears in the link. Two steps with a bound address, so the two tables'
   collations never have to match. */
function email_record_click(string $token): void
{
    if (!preg_match('/^[a-f0-9]{12}$/', $token)) return;
    $db = function_exists('db') ? db() : null;
    if (!$db) return;
    $find = @$db->prepare('SELECT to_email FROM m_email_queue WHERE click_token=? LIMIT 1');
    if (!$find) return;
    $find->bind_param('s', $token);
    if (!$find->execute()) return;
    $email = (string)($find->get_result()->fetch_row()[0] ?? '');
    if ($email === '') return;
    email_mark_engaged($email);
}

/* The contact opened or clicked an email. */
function email_mark_engaged(string $email): void
{
    $email = strtolower(trim($email));
    $db = function_exists('db') ? db() : null;
    if (!$db || $email === '') return;
    $stmt = @$db->prepare('UPDATE m_crm_contacts SET last_engaged_at=NOW() WHERE email=?');
    if (!$stmt) return;
    $stmt->bind_param('s', $email);
    @$stmt->execute();
}
