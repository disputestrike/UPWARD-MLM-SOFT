<?php
declare(strict_types=1);

/*
 * Carrying members over from the original system: the country each partner registered with,
 * the title they held, and the IP keys used to show visitors prices for where they are.
 * Pure functions, no database.
 */
$root = dirname(__DIR__);
require_once $root.'/m/inc/legacy_preservation.php';
require_once $root.'/m/inc/countries.php';

$failures = 0;
function lm_assert(string $name, bool $condition): void
{
    global $failures;
    echo ($condition ? 'PASS' : 'FAIL')." - {$name}\n";
    if (!$condition) $failures++;
}

lm_assert('registered country names map to ISO codes', legacy_country_code(['country' => 'GHANA', 'user_id' => 'GH1']) === 'GH'
    && legacy_country_code(['country' => 'NIGERIA', 'user_id' => 'NG1']) === 'NG' && legacy_country_code(['country' => 'United States', 'user_id' => 'X']) === 'US'
    && legacy_country_code(['country' => 'TOGO', 'user_id' => 'X']) === 'TG' && legacy_country_code(['country' => 'BENIN', 'user_id' => 'X']) === 'BJ');
lm_assert('an escaped apostrophe in the old data still maps', legacy_country_code(['country' => "COTE D\\'IVOIRE", 'user_id' => 'X']) === 'CI'
    && legacy_country_code(['country' => "COTE D'IVOIRE", 'user_id' => 'X']) === 'CI');
lm_assert('a blank country falls back to the member ID prefix', legacy_country_code(['country' => '', 'user_id' => 'NG750486']) === 'NG');
lm_assert('no country and a numeric ID gives none', legacy_country_code(['country' => '', 'user_id' => '123456']) === '');

lm_assert('old titles carry onto the new ladder', legacy_title_rank_for('Star') === 2 && legacy_title_rank_for('Manager') === 3 && legacy_title_rank_for('Senior Director') === 4);
lm_assert('titles with no exact match map down, never up', legacy_title_rank_for('Star Maker') === 2 && legacy_title_rank_for('senior  director') === 4);
lm_assert('affiliates and the old Brand Partner start at Brand Partner', legacy_title_rank_for('affiliate') === 0 && legacy_title_rank_for('Brand Partner') === 0 && legacy_title_rank_for('') === 0);

lm_assert('IPv4 keys are 16 bytes, IPv4-mapped', bin2hex(country_ip_key('1.2.3.4')) === '00000000000000000000ffff01020304');
lm_assert('IPv6 keys are 16 bytes', strlen(country_ip_key('2001:db8::1')) === 16);
lm_assert('IPv4 keys sort in address order', strcmp(country_ip_key('9.255.255.255'), country_ip_key('10.0.0.0')) < 0
    && strcmp(country_ip_key('10.0.0.1'), country_ip_key('10.0.0.0')) > 0);
lm_assert('a bad address gives no key', country_ip_key('not-an-ip') === '' && country_ip_key('') === '');

if ($failures) { echo "\n{$failures} LEGACY MAPPING TEST FAILURE(S)\n"; exit(1); }
echo "\nLEGACY MAPPING TESTS PASS\n";
