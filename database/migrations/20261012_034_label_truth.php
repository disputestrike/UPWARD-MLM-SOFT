<?php
declare(strict_types=1);

/*
 * The product text matches the printed labels (signed proofs: Vitalabs for MaxDetox, Thrive and OnFire;
 * Xuyi Packaging, 2026-09-23, for the six others). The earlier text came from information sheets written
 * before the labels were final, and four of them disagree with what is in the bottle:
 *   GlucoseMax  - the label is dihydroberberine, gymnema, alpha lipoic acid, benfotiamine, white mulberry,
 *                 vitamin D3 and chromium; not bitter melon, cinnamon, banaba, B vitamins or magnesium.
 *   MaxDetox    - gelatin (bovine) capsule, so not vegan; the cleansing program is 7 days, not 15.
 *   OnFire      - gelatin capsule, so not vegan; 2 capsules a day, not 4.
 *   Thrive      - a 42-fruit and vegetable blend (not 12); no organic, "clinically shown", lichen, gluten-free
 *                 or five-servings claims, none of which is on the label.
 * PressBalance keeps its text but the beetroot line reads 100 mg as printed.
 *
 * The text is replaced only where it still carries the earlier version. A product published under the old
 * text stays published: its publication digest is moved to the corrected text, because a label correction
 * must never take a product off sale.
 */

return [
    'version' => '20261012_034',
    'description' => 'product text matches the printed labels (GlucoseMax, MaxDetox, OnFire, Thrive, PressBalance)',
    'up' => static function (mysqli $db): void {
        if (!migration_table_exists($db, 'eshop_products')) return;
        $copy = [];

        $copy['UPW-GLUCOSEMAX-60'] = ['%Bitter melon%', <<<'TXT'
GlucoseMax is a daily dietary supplement for blood sugar and metabolic support.*

## What it supports
- Supports healthy blood sugar already within the normal range*
- Supports healthy insulin function and sensitivity*
- Supports healthy carbohydrate metabolism*
- Supports metabolic wellness, daily energy and antioxidant protection*

## How the formula works
- **Healthy blood sugar balance:** Dihydroberberine, gymnema and white mulberry leaf help support healthy glucose levels already within the normal range.*
- **Insulin function support:** Alpha lipoic acid and chromium support the normal action of insulin and glucose uptake by cells.*
- **Carbohydrate metabolism support:** Benfotiamine, a fat-soluble form of vitamin B1, supports the body's normal handling of sugars.*
- **Daily foundation:** Vitamin D3 at 1,000 IU, which many adults run short of.*

## Core ingredients
- **Dihydroberberine**, 200 mg: a form of berberine the body absorbs several times better than plain berberine; supports healthy blood sugar already within the normal range.*
- **Gymnema sylvestre extract (25% gymnemic acids)**, 400 mg: supports healthy sugar metabolism and helps with sugar cravings.*
- **Alpha lipoic acid**, 300 mg: antioxidant that supports healthy glucose metabolism.*
- **Benfotiamine**, 250 mg: supports healthy carbohydrate metabolism.*
- **White mulberry leaf extract (1% DNJ)**, 200 mg: supports healthy blood sugar after meals.*
- **Vitamin D3**, 25 mcg (1,000 IU): supports bone, muscle and immune health.*
- **Chromium (as chromium picolinate)**, 200 mcg: supports the normal action of insulin.*

## Why GlucoseMax
- Seven ingredients, each at a working dose, in two capsules a day.*
- The better-absorbed forms: dihydroberberine, benfotiamine and chromium picolinate.*

## Suggested use
Adults take two capsules daily, preferably with a meal, or as directed by a qualified healthcare professional.

30 capsules, 15 servings. Non-GMO.
TXT];

        $copy['UPW-MAXDETOX-60'] = ['%vegan-friendly%', <<<'TXT'
MaxDetox is an herbal cleansing supplement that supports intestinal cleansing and the removal of colonic waste.*

MaxDetox is a short, gentle herbal cleanse for occasional use. It combines cascara sagrada, a time-tested herbal laxative, with fennel seed, ginger root and psyllium husk, plus a blend with flaxseed, aloe vera, prune and Lactobacillus acidophilus. It relieves occasional constipation and supports digestive health and colon function during a cleansing program of up to 7 days.*

## Benefits and what it supports
- Gentle herbal cleansing*
- Relief from occasional constipation*
- Digestive health and colon function*
- Supports weight loss as part of a diet and exercise program*
- No fasting required

## Core ingredients
- **Fennel seed powder**, 380 mg: supports digestive comfort.*
- **Psyllium husk powder**, 200 mg: soluble fibre that supports regularity.*
- **Ginger root**, 120 mg, **licorice root**, 120 mg, **buckthorn bark**, 120 mg: settle and move the digestive tract.*
- **Black walnut hull**, 100 mg, and **rhubarb root**, 100 mg: traditional cleansing herbs.*
- **Cascara sagrada bark (10:1 extract)**, 35 mg: the herbal laxative.*
- **Proprietary blend**, 100.2 mg: citrus pectin, flaxseed, aloe vera, cayenne, senna leaf, oat fiber, prune and Lactobacillus acidophilus.*

## Suggested use
- **For occasional use only:** Take 1 to 2 capsules at bedtime with 8 ounces of water, or as directed by a healthcare professional. Take for no more than 7 days continuously.
- **Short-term cleansing program:** Take 1 to 2 capsules at bedtime with 8 ounces of water for up to 7 days, or as directed by a healthcare professional. Do not repeat the cleansing program for at least 6 to 8 weeks.

Capsule: gelatin (bovine). Contains tree nuts (black walnut). Made in a facility that also processes milk, soy, wheat, egg, peanuts, tree nuts, fish and crustacean shellfish.
TXT];

        $copy['UPW-ONFIRE-60'] = ['%vegan-friendly%', <<<'TXT'
OnFire is a metabolic and energy support supplement with MCT, turmeric, coenzyme Q10 and L-carnitine.*

OnFire pairs medium-chain triglycerides (MCT), the fats the liver turns straight into energy, with chromium, L-carnitine, garcinia, gymnema and a blend of spirulina, amino acids and botanicals. Taken with meals, it supports metabolism, energy and a sensible weight-loss plan.*

## Benefits and what it supports
- Supports metabolism*
- Supports energy*
- Supports weight loss as part of a diet and exercise program*
- Antioxidant support from turmeric and coenzyme Q10*

## Core ingredients
- **Inositol**, 250 mg: supports healthy insulin signalling.*
- **Choline**, 100 mg, **garcinia cambogia (50% HCA)**, 100 mg, **chromium polynicotinate**, 100 mcg: support fat metabolism, appetite management and the normal action of insulin.*
- **CLA**, 50 mg, **MCT oil**, 35 mg, **bladderwrack**, 25 mg: support energy and body-composition goals.*
- **Vitamin C**, 30 mg, **vitamin B6**, 12.5 mg, **L-carnitine**, 12.5 mg, **turmeric (95%)**, 12.5 mg, **gymnema**, 12.5 mg, **GLA**, 2.5 mg, **coenzyme Q10**, 2.5 mg.
- **Proprietary blend**, 315.5 mg: spirulina, L-phenylalanine, L-tyrosine, L-methionine, bromelain, psyllium husk, clove, allspice, kelp, juniper berry, buchu leaf, uva ursi, cinnamon bark, cranberry and grapefruit.*

## Suggested use
2 capsules daily, preferably with meals, or as directed by a healthcare professional. For best results, take 1 capsule with 8 ounces of water before breakfast and again before dinner. Use with a sensible diet and exercise program.

Capsule: gelatin (bovine). Made in a facility that also processes milk, soy, wheat, egg, peanuts, tree nuts, fish and crustacean shellfish.
TXT];

        $copy['UPW-THRIVE-60'] = ['%12 fruits and vegetables%|%lichen%|%vegan%', <<<'TXT'
Thrive is a daily multivitamin and mineral complex with a 42-fruit and vegetable blend, plant enzymes and a probiotic.*

Thrive puts the essential vitamins and minerals, a blend of 42 whole fruits, berries and vegetables, plant digestive enzymes with the LactoSpore® probiotic, and spirulina into two tablets a day. B12 is the active methylcobalamin form.*

## Benefits and what it supports
- Essential vitamins and minerals in one daily serving*
- Supports daily wellness and energy*
- Antioxidant protection from the fruit and vegetable blend*
- Digestive support from plant enzymes and a probiotic*
- Immune support from vitamins A, C, D, zinc and selenium*

## Core ingredients
- **Vitamins A, C, D, E and the B complex**, with B12 as methylcobalamin and folate at 453 mcg DFE.*
- **Minerals:** calcium, magnesium, zinc, selenium, copper, manganese, chromium and potassium, most as chelates.*
- **42 fruit and vegetable blend**, 210 mg: blueberry, cranberry, pomegranate, broccoli, beet, spinach, goji and more.*
- **Spirulina**, 333 mg, and greens: wheat grass, gotu kola, green tea extract.*
- **Enzyme complex**, 52.7 mg: bromelain, papain, amylase, lipase and LactoSpore® (Bacillus coagulans).*

## Suggested use
2 tablets taken daily, preferably with meals, or as directed by a healthcare professional. Do not take on an empty stomach; a few sensitive people may notice a brief niacin flush.

Tablets with a vegetable coating. Made in a facility that also processes milk, soy, wheat, egg, peanuts, tree nuts, fish and crustacean shellfish.
TXT];

        $warnings = "## Warnings\nKeep out of the reach of children. If you are pregnant, nursing, taking medication or have a medical condition, consult your healthcare professional before use. Stop use and consult a healthcare professional if you have an adverse reaction.";
        $fda = '*These statements have not been evaluated by the Food and Drug Administration. This product is not intended to diagnose, treat, cure, or prevent any disease.';

        /* the same digest the catalogue checks (m/inc/lib.php catalog_product_digest), so a corrected product stays on sale */
        $digest = static function (array $row): string {
            $s = ['product_id' => (int)($row['product_id'] ?? 0), 'product_name' => trim((string)($row['product_name'] ?? '')),
                'price' => number_format((float)($row['price'] ?? 0), 2, '.', ''), 'points' => number_format((float)($row['points'] ?? 0), 4, '.', ''),
                'bv' => number_format((float)($row['bv'] ?? 0), 4, '.', ''), 'status' => (string)($row['status'] ?? '0'), 'sku' => trim((string)($row['sku'] ?? '')),
                'category' => trim((string)($row['category'] ?? '')), 'description' => (string)($row['description'] ?? ''), 'image' => trim((string)($row['image'] ?? ''))];
            if (array_key_exists('dp', $row)) $s['dp'] = number_format((float)$row['dp'], 2, '.', '');
            if (array_key_exists('is_pack', $row)) $s['is_pack'] = (string)(int)$row['is_pack'];
            if (array_key_exists('pack_pv', $row)) $s['pack_pv'] = number_format((float)$row['pack_pv'], 4, '.', '');
            return hash('sha256', json_encode($s, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        };
        $pubs = migration_table_exists($db, 'm_catalog_publications');

        $find = $db->prepare('SELECT * FROM eshop_products WHERE sku=? LIMIT 1');
        $set = $db->prepare('UPDATE eshop_products SET description=? WHERE product_id=?');
        foreach ($copy as $sku => [$oldMark, $text]) {
            $find->bind_param('s', $sku); $find->execute();
            $row = $find->get_result()->fetch_assoc();
            if (!$row) continue;
            $old = (string)($row['description'] ?? '');
            $looksOld = $old === '';
            foreach (explode('|', $oldMark) as $mark) if (stripos($old, trim($mark, '%')) !== false) $looksOld = true;
            if (!$looksOld) continue;   /* edited in admin since: leave the owner's text */
            $full = implode("\n\n", [trim($text), $warnings, $fda]);
            $before = $digest($row);
            $set->bind_param('si', $full, $row['product_id']);
            if (!$set->execute()) throw new RuntimeException('label truth failed for '.$sku);
            if ($pubs) {
                $row['description'] = $full;
                $after = $digest($row);
                $mv = $db->prepare("UPDATE m_catalog_publications SET product_sha256=? WHERE product_id=? AND publication_status='published' AND product_sha256=?");
                $mv->bind_param('sis', $after, $row['product_id'], $before);
                $mv->execute();
            }
        }

        /* PressBalance: the beetroot line as printed */
        $fix = $db->prepare("SELECT * FROM eshop_products WHERE sku='UPW-PRESSBALANCE-60' LIMIT 1");
        $fix->execute();
        if ($row = $fix->get_result()->fetch_assoc()) {
            $old = (string)$row['description'];
            $new = str_replace('**Nitrate-standardized beetroot extract**, 200 mg', '**Nitrate-standardized beetroot extract**, 100 mg', $old);
            if ($new !== $old) {
                $before = $digest($row);
                $set->bind_param('si', $new, $row['product_id']); $set->execute();
                if ($pubs) { $row['description'] = $new; $after = $digest($row);
                    $mv = $db->prepare("UPDATE m_catalog_publications SET product_sha256=? WHERE product_id=? AND publication_status='published' AND product_sha256=?");
                    $mv->bind_param('sis', $after, $row['product_id'], $before); $mv->execute(); }
            }
        }
    },
];
