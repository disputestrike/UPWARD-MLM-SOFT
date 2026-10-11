<?php
declare(strict_types=1);

/*
 * Delivery priced by where the order is going (Admin > Shipping).
 *
 * m_shipping_zones: one row per zone and country. A zone matches by ZIP prefix or range, by state, by city, or
 * as "the rest of the country", and carries its own price in the country's currency, an extra price per unit
 * after the first, a "free over" order value and an optional delivery-time note.
 *
 * Starting zones for the United States (dollars) and Nigeria (naira) are saved only for a country that has
 * none. They are STARTING PRICES chosen to be reviewed: nothing here comes from a carrier contract. Change
 * any of them in Admin > Shipping at any time.
 */

return [
    'version' => '20261011_031',
    'description' => 'delivery zones by ZIP, state and city for the United States and Nigeria',
    'up' => static function (mysqli $db): void {
        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_shipping_zones (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  country_code CHAR(2) NOT NULL,
  name VARCHAR(80) NOT NULL,
  match_kind VARCHAR(8) NOT NULL DEFAULT 'rest',
  match_values TEXT NOT NULL,
  rate_local DECIMAL(14,2) NOT NULL DEFAULT 0,
  per_extra_unit_local DECIMAL(14,2) NOT NULL DEFAULT 0,
  free_over_local DECIMAL(14,2) NOT NULL DEFAULT 0,
  eta_text VARCHAR(80) NOT NULL DEFAULT '',
  sort_order INT NOT NULL DEFAULT 100,
  active TINYINT(1) NOT NULL DEFAULT 1,
  updated_by VARCHAR(110) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY k_ship_country (country_code, active, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        $seed = [
            'US' => [
                ['Dallas and Fort Worth area', 'zip', '750-753,760-762', 5.95, 0, 100, 10],
                ['Alaska, Hawaii and territories', 'state', 'AK,HI,PR,VI,GU,AS,MP', 16.00, 0, 100, 20],
                ['Texas and neighbouring states', 'state', 'TX,OK,LA,AR,NM', 7.50, 0, 100, 30],
                ['Central, South and Mountain states', 'state', 'KS,MO,NE,IA,MN,WI,IL,IN,KY,TN,MS,AL,GA,FL,SC,NC,CO,WY,MT,ND,SD,UT,AZ,ID,NV', 9.50, 0, 100, 40],
                ['East and West coast states', 'state', 'ME,NH,VT,MA,RI,CT,NY,NJ,PA,DE,MD,DC,VA,WV,OH,MI,CA,OR,WA', 11.50, 0, 100, 50],
                ['Rest of the United States', 'rest', '', 11.50, 0, 100, 900],
            ],
            'NG' => [
                ['Lagos', 'state', 'Lagos', 3000, 0, 150000, 10],
                ['Abuja (Federal Capital Territory)', 'state', 'Federal Capital Territory', 3500, 0, 150000, 20],
                ['South-west and South-south', 'state', 'Ogun,Oyo,Osun,Ondo,Ekiti,Edo,Delta,Rivers,Bayelsa,Cross River,Akwa Ibom', 4500, 0, 150000, 30],
                ['South-east and North-central', 'state', 'Anambra,Enugu,Imo,Abia,Ebonyi,Kwara,Kogi,Niger,Benue,Nasarawa,Plateau', 5500, 0, 150000, 40],
                ['Rest of Nigeria', 'rest', '', 6500, 0, 150000, 900],
            ],
        ];
        $has = $db->prepare('SELECT 1 FROM m_shipping_zones WHERE country_code=? LIMIT 1');
        $ins = $db->prepare("INSERT INTO m_shipping_zones (country_code,name,match_kind,match_values,rate_local,per_extra_unit_local,free_over_local,sort_order,updated_by) VALUES (?,?,?,?,?,?,?,?,'starting-values')");
        if (!$has || !$ins) throw new RuntimeException('shipping zones could not be prepared');
        foreach ($seed as $cc => $zones) {
            $has->bind_param('s', $cc);
            $has->execute();
            if ($has->get_result()->fetch_row()) continue;
            foreach ($zones as [$name, $kind, $values, $rate, $extra, $free, $sort]) {
                $ins->bind_param('ssssdddi', $cc, $name, $kind, $values, $rate, $extra, $free, $sort);
                if (!$ins->execute()) throw new RuntimeException('shipping zone failed: '.$name);
            }
        }
    },
];
