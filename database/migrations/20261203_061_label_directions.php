<?php
declare(strict_types=1);

/*
 * MaxDetox and OnFire say what their labels say (2026-12-03).
 *
 * Migration 034 was to give both bottles their label text, but it looked for "vegan-friendly", a phrase migration 033
 * had already replaced, so it passed them by. A database that ran 033 first (the real member data does) still shows
 * 033's wording in the About section, and its directions disagree with the printed labels
 * (database/seed/supplement_facts.php):
 *
 *   MaxDetox  033: 2 capsules in the evening for up to 14 days at a time.
 *             label: 1 to 2 capsules at bedtime with 8 ounces of water, no more than 7 days in a row, and the program
 *             is not repeated for 6 to 8 weeks.
 *   OnFire    033: 1 to 2 capsules with meals, not after 4 pm.
 *             label: 2 capsules a day, one with 8 ounces of water before breakfast and one before dinner.
 *
 * The new text is 034's, with three corrections so it reads as the label does and as the site now spells: "fiber" and
 * "signaling" (what migration 058 would have written), the facility line as printed ("may also process"), and the
 * warning that both labels print (not intended for pregnant or nursing mothers or anyone under 18).
 *
 * A description is changed only where it is still 033's text (in either spelling, with either line ending), and then
 * it is replaced whole. Where an admin has rewritten other parts but 033's directions line is still there, only that
 * line is replaced with the label's directions. Any other text is the owner's own and is left alone. The description
 * is part of what a product was published with, so its publication record moves with it, in both digest forms the
 * site accepts (as migration 058 does): a label correction must never take a product off sale. Safe to run again:
 * the second run finds nothing to change. A database without these products changes nothing.
 */

return [
    'version' => '20261203_061',
    'description' => 'MaxDetox and OnFire directions as printed on the label: the text migration 034 meant to write',
    'up' => static function (mysqli $db): void {
        if (!migration_table_exists($db, 'eshop_products')) return;
        if (!migration_column_exists($db, 'eshop_products', 'sku') || !migration_column_exists($db, 'eshop_products', 'description')) return;

        $fda = '*These statements have not been evaluated by the Food and Drug Administration. This product is not intended to diagnose, treat, cure, or prevent any disease.';
        /* what 033 wrote, before migration 058 changed "fibre" to "fiber" */
        $warnings033 = "## Warnings\nKeep out of the reach of children. If you are pregnant, nursing, taking medication or have a medical condition, consult your healthcare professional before use. Stop use and consult a healthcare professional if you have an adverse reaction.";
        $facts033 = '60 capsules. Dietary supplement.';
        /* both labels (Vitalabs): not intended for pregnant or nursing mothers or children under 18; each bottle adds its
           own label caution ('warn' below) */
        $warnings = "## Warnings\nDo not exceed the recommended dose. Keep out of the reach of children. Not intended for pregnant or nursing mothers or children under the age of 18. If you have a medical condition or take medication, consult your physician before use. Stop use and consult a healthcare professional if you have an adverse reaction.";

        $products = [];

        $products['UPW-MAXDETOX-60'] = [
            'was' => <<<'TXT'
MaxDetox is an herbal cleansing supplement that supports intestinal cleansing and regularity.*

## What it supports
- Supports occasional regularity and intestinal cleansing*
- Supports healthy digestion and comfort*
- Part of a gentle, short cleansing routine*

## Core ingredients
- **Cascara sagrada:** a traditional herbal ingredient used to support occasional regularity.*
- **Flaxseed:** a source of fiber that supports digestive comfort.*
- **Aloe vera:** a soothing botanical traditionally used for digestive support.*

## Suggested use
Take 2 capsules daily with water, in the evening, for up to 14 days at a time. Drink plenty of water. Not for daily long-term use.
TXT,
            'wrong' => 'Take 2 capsules daily with water, in the evening, for up to 14 days at a time. Drink plenty of water. Not for daily long-term use.',
            'warn' => 'Take with at least a full glass of liquid: without enough liquid it may cause choking. Do not use if you have difficulty swallowing, or if you have abdominal pain, diarrhea or loose stools.',
            'use' => <<<'TXT'
- **For occasional use only:** Take 1 to 2 capsules at bedtime with 8 ounces of water, or as directed by a healthcare professional. Take for no more than 7 days continuously.
- **Short-term cleansing program:** Take 1 to 2 capsules at bedtime with 8 ounces of water for up to 7 days, or as directed by a healthcare professional. Do not repeat the cleansing program for at least 6 to 8 weeks.
TXT,
            'text' => <<<'TXT'
MaxDetox is an herbal cleansing supplement that supports intestinal cleansing and the removal of colonic waste.*

MaxDetox is a short herbal cleansing program for occasional use. It pairs cascara sagrada, buckthorn and rhubarb, the traditional cleansing herbs, with fennel seed, ginger root and psyllium husk, plus a blend with flaxseed, aloe vera, prune and Lactobacillus acidophilus. It supports intestinal cleansing and the removal of colonic waste during a cleansing program of up to 7 days.*

## How the formula works
- **Cleansing herbs:** Cascara sagrada, buckthorn and rhubarb support intestinal cleansing, taken at bedtime for no more than 7 days.*
- **Fiber and botanicals:** Psyllium husk fiber with fennel seed and ginger root, taken alongside the cleansing herbs.*

## Benefits and what it supports
- Herbal cleansing program*
- Supports intestinal cleansing*
- Supports weight loss as part of a diet and exercise program*

## Core ingredients
- **Fennel seed powder**, 380 mg: supports digestive comfort.*
- **Psyllium husk powder**, 200 mg: soluble fiber that supports regularity.*
- **Ginger root**, 120 mg, **licorice root**, 120 mg, **buckthorn bark**, 120 mg: settle and move the digestive tract.*
- **Black walnut hull**, 100 mg, and **rhubarb root**, 100 mg: traditional cleansing herbs.*
- **Cascara sagrada bark (10:1 extract)**, 35 mg: the herbal laxative.*
- **Proprietary blend**, 100.2 mg: citrus pectin, flaxseed, aloe vera, cayenne, senna leaf, oat fiber, prune and Lactobacillus acidophilus.*

## Suggested use
{use}

Capsule: gelatin (bovine). Contains tree nuts (black walnut). Made in a facility that may also process milk, soy, wheat, egg, peanuts, tree nuts, fish and crustacean shellfish.
TXT,
        ];

        $products['UPW-ONFIRE-60'] = [
            'was' => <<<'TXT'
OnFire is a metabolic and energy support supplement with MCT, turmeric, coenzyme Q10 and L-carnitine.*

## What it supports
- Supports normal energy metabolism*
- Supports stamina during exercise*
- Supports a healthy weight as part of a balanced diet and regular activity*

## Core ingredients
- **MCT (medium-chain triglycerides):** a readily used source of fuel.*
- **Turmeric:** a botanical that supports antioxidant activity.*
- **Coenzyme Q10:** supports cellular energy production.*
- **L-carnitine:** supports the transport of fatty acids for energy.*

## Suggested use
Take 1 to 2 capsules daily with meals, or as directed by your healthcare professional. Do not take after 4 pm if you are sensitive to stimulating foods.
TXT,
            'wrong' => 'Take 1 to 2 capsules daily with meals, or as directed by your healthcare professional. Do not take after 4 pm if you are sensitive to stimulating foods.',
            'warn' => 'If you are diabetic, consult your physician before use. Do not take with other supplements high in chromium.',
            'use' => '2 capsules daily, preferably with meals, or as directed by a healthcare professional. For best results, take 1 capsule with 8 ounces of water before breakfast and again before dinner. Use with a sensible diet and exercise program.',
            'text' => <<<'TXT'
OnFire is a metabolic and energy support supplement with MCT, turmeric, coenzyme Q10 and L-carnitine.*

OnFire pairs medium-chain triglycerides (MCT), the fats the liver turns straight into energy, with chromium, L-carnitine, garcinia, gymnema and a blend of spirulina, amino acids and botanicals. Taken before breakfast and before dinner, it supports metabolism and energy, and weight loss as part of a diet and exercise program.*

## How the formula works
- **Metabolism:** Inositol, choline, chromium and garcinia support metabolism.*
- **Energy:** MCT oil, CLA and L-carnitine support energy as part of a diet and exercise program.*

## Benefits and what it supports
- Supports metabolism*
- Supports energy*
- Supports weight loss as part of a diet and exercise program*

## Core ingredients
- **Inositol**, 250 mg: supports healthy insulin signaling.*
- **Choline**, 100 mg, **garcinia cambogia (50% HCA)**, 100 mg, **chromium polynicotinate**, 100 mcg: support fat metabolism, appetite management and the normal action of insulin.*
- **CLA**, 50 mg, **MCT oil**, 35 mg, **bladderwrack**, 25 mg: support energy and body-composition goals.*
- **Vitamin C**, 30 mg, **vitamin B6**, 12.5 mg, **L-carnitine**, 12.5 mg, **turmeric (95%)**, 12.5 mg, **gymnema**, 12.5 mg, **GLA**, 2.5 mg, **coenzyme Q10**, 2.5 mg.
- **Proprietary blend**, 315.5 mg: spirulina, L-phenylalanine, L-tyrosine, L-methionine, bromelain, psyllium husk, clove, allspice, kelp, juniper berry, buchu leaf, uva ursi, cinnamon bark, cranberry and grapefruit.*

## Suggested use
{use}

Capsule: gelatin (bovine). Made in a facility that may also process milk, soy, wheat, egg, peanuts, tree nuts, fish and crustacean shellfish.
TXT,
        ];

        /* the same snapshot as catalog_product_digest() in m/inc/lib.php; $withMember=false is its earlier form */
        $digest = static function (array $row, bool $withMember = true): string {
            $s = [
                'product_id' => (int)($row['product_id'] ?? 0), 'product_name' => trim((string)($row['product_name'] ?? '')),
                'price' => number_format((float)($row['price'] ?? 0), 2, '.', ''), 'points' => number_format((float)($row['points'] ?? 0), 4, '.', ''),
                'bv' => number_format((float)($row['bv'] ?? 0), 4, '.', ''),
                'status' => (string)($row['status'] ?? '0'), 'sku' => trim((string)($row['sku'] ?? '')),
                'category' => trim((string)($row['category'] ?? '')), 'description' => (string)($row['description'] ?? ''), 'image' => trim((string)($row['image'] ?? '')),
            ];
            if ($withMember) {
                if (array_key_exists('dp', $row)) $s['dp'] = number_format((float)$row['dp'], 2, '.', '');
                if (array_key_exists('is_pack', $row)) $s['is_pack'] = (string)(int)$row['is_pack'];
                if (array_key_exists('pack_pv', $row)) $s['pack_pv'] = number_format((float)$row['pack_pv'], 4, '.', '');
            }
            return hash('sha256', json_encode($s, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        };
        $hasPublications = migration_table_exists($db, 'm_catalog_publications');

        $find = $db->prepare('SELECT * FROM eshop_products WHERE sku=? ORDER BY product_id');
        $setText = $db->prepare('UPDATE eshop_products SET description=? WHERE product_id=?');
        $move = $hasPublications ? $db->prepare('UPDATE m_catalog_publications SET product_sha256=? WHERE product_id=? AND product_sha256=?') : null;
        if (!$find || !$setText || ($hasPublications && !$move)) throw new RuntimeException('label directions could not be prepared: '.$db->error);

        foreach ($products as $sku => $p) {
            $use = str_replace("\r\n", "\n", $p['use']);
            $label = implode("\n\n", [trim(str_replace('{use}', $use, str_replace("\r\n", "\n", $p['text']))), $warnings.' '.$p['warn'], $fda]);
            $was = implode("\n\n", [trim(str_replace("\r\n", "\n", $p['was'])), $warnings033, $facts033, $fda]);
            $wasBefore058 = str_replace('a source of fiber that supports', 'a source of fibre that supports', $was);

            $find->bind_param('s', $sku);
            if (!$find->execute()) throw new RuntimeException('product text could not be read: '.$sku);
            foreach ($find->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
                $current = (string)($row['description'] ?? '');
                $plain = trim(str_replace("\r\n", "\n", $current));
                if ($plain === $was || $plain === $wasBefore058) {
                    $text = $label;   /* still 033's text: the label text replaces it whole */
                } elseif (strpos($plain, $p['wrong']) !== false) {
                    $text = str_replace($p['wrong'], $use, $plain);   /* rewritten elsewhere since: only the directions change */
                } else {
                    continue;   /* the owner's own text */
                }
                if ($text === $current) continue;

                $productId = (int)$row['product_id'];
                $beforeNow = $digest($row); $beforeEarlier = $digest($row, false);
                $setText->bind_param('si', $text, $productId);
                if (!$setText->execute()) throw new RuntimeException('label directions failed for '.$sku);
                if (!$move) continue;
                $row['description'] = $text;
                $afterNow = $digest($row); $afterEarlier = $digest($row, false);
                foreach ([[$beforeNow, $afterNow], [$beforeEarlier, $afterEarlier]] as [$from, $to]) {
                    $move->bind_param('sis', $to, $productId, $from);
                    if (!$move->execute()) throw new RuntimeException('publication record could not be moved: '.$productId);
                }
            }
        }
    },
];
