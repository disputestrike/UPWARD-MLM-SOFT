<?php
/* The US delivery zones ship free on every order (migration 20261126_050). Tests of the delivery-zone engine itself
   need zones that charge different amounts, so they put the original starting prices back for their own run and
   return the zones to free when the script ends. */
function test_us_zone_prices(mysqli $db): void
{
    static $done = false;
    if ($done) return;
    $done = true;
    $prices = ['Dallas and Fort Worth area' => 5.95, 'Alaska, Hawaii and territories' => 16.00, 'Texas and neighbouring states' => 7.50,
        'Central, South and Mountain states' => 9.50, 'East and West coast states' => 11.50, 'Rest of the United States' => 11.50];
    foreach ($prices as $name => $rate) {
        $db->query("UPDATE m_shipping_zones SET rate_local=".number_format($rate, 2, '.', '').", per_extra_unit_local=0, free_over_local=100 WHERE country_code='US' AND name='".$db->real_escape_string($name)."'");
    }
    if (function_exists('shipping_zones_for')) shipping_zones_for('US', true);
    register_shutdown_function(static function () use ($db): void {
        @$db->query("UPDATE m_shipping_zones SET rate_local=0, per_extra_unit_local=0, free_over_local=0 WHERE country_code='US'");
    });
}
