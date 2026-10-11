<?php
declare(strict_types=1);

/*
 * Launch copy, after the site audit of 2026-10-11:
 *  - MaxDetox, Thrive and OnFire: the text carried over from the old system made drug-style claims ("fat burner",
 *    "burn more calories", "eliminates toxins", "clinically shown"). Replaced with the same careful wording the six
 *    newer products use, and a Core ingredients list from each label. Only a description that still carries the old
 *    text is replaced (an owner's own edit is left alone), and a published product's snapshot is refreshed so the
 *    change does not take it off sale.
 *  - Shipping policy and the shipping FAQ answer: real wording with the live free-shipping values, only while they
 *    are still the first seeded text.
 */

return [
    'version' => '20261011_033',
    'description' => 'careful wording for MaxDetox, Thrive and OnFire; shipping policy and FAQ with the real delivery rules',
    'up' => static function (mysqli $db): void {
        if (migration_table_exists($db, 'eshop_products')) {
            $fda = '*These statements have not been evaluated by the Food and Drug Administration. This product is not intended to diagnose, treat, cure, or prevent any disease.';
            $warnings = "## Warnings\nKeep out of the reach of children. If you are pregnant, nursing, taking medication or have a medical condition, consult your healthcare professional before use. Stop use and consult a healthcare professional if you have an adverse reaction.";
            $copy = [
                'UPW-MAXDETOX-60' => ["%Say goodbye to harmful toxins%", <<<'TXT'
MaxDetox is an herbal cleansing supplement that supports intestinal cleansing and regularity.*

## What it supports
- Supports occasional regularity and intestinal cleansing*
- Supports healthy digestion and comfort*
- Part of a gentle, short cleansing routine*

## Core ingredients
- **Cascara sagrada:** a traditional herbal ingredient used to support occasional regularity.*
- **Flaxseed:** a source of fibre that supports digestive comfort.*
- **Aloe vera:** a soothing botanical traditionally used for digestive support.*

## Suggested use
Take 2 capsules daily with water, in the evening, for up to 14 days at a time. Drink plenty of water. Not for daily long-term use.
TXT],
                'UPW-THRIVE-60' => ["%Clinically shown to contain%", <<<'TXT'
Thrive is a mineral complex with a food-based blend and vitamin D from lichen, for daily wellness and energy support.*

## What it supports
- Supports daily nutrition with vitamins and minerals*
- Supports normal energy levels*
- Supports immune and bone health*

## Core ingredients
- **Vitamin D (from lichen):** supports bone and immune health; a plant source suitable for vegans.*
- **Zinc:** supports immune function and normal cell growth.*
- **Potassium:** supports normal fluid balance and muscle function.*
- **Food-based blend:** fruit and vegetable powders that carry the vitamins and minerals.

## Suggested use
Take 2 capsules daily with food, or as directed by your healthcare professional.
TXT],
                'UPW-ONFIRE-60' => ["%super fat burner%", <<<'TXT'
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
TXT],
            ];
            $facts = ['UPW-MAXDETOX-60' => '60 capsules. Dietary supplement.', 'UPW-THRIVE-60' => '60 capsules. Dietary supplement.', 'UPW-ONFIRE-60' => '60 capsules. Dietary supplement.'];
            $find = $db->prepare('SELECT * FROM eshop_products WHERE sku=? AND description LIKE ? LIMIT 1');
            $set = $db->prepare('UPDATE eshop_products SET description=? WHERE product_id=?');
            $hasPub = migration_table_exists($db, 'm_catalog_publications');
            if ($hasPub) require_once __DIR__.'/../../m/inc/lib.php';   /* catalog_product_digest() for the published snapshot */
            foreach ($copy as $sku => [$oldPattern, $text]) {
                $find->bind_param('ss', $sku, $oldPattern); $find->execute();
                $row = $find->get_result()->fetch_assoc();
                if (!$row) continue;
                $full = implode("\n\n", [trim($text), $warnings, $facts[$sku], $fda]);
                $pid = (int)$row['product_id'];
                $set->bind_param('si', $full, $pid);
                if (!$set->execute()) throw new RuntimeException('copy update failed for '.$sku);
                if ($hasPub && function_exists('catalog_product_digest')) {
                    $row['description'] = $full;
                    $digest = catalog_product_digest($row);
                    $pub = $db->prepare("UPDATE m_catalog_publications SET product_sha256=? WHERE product_id=? AND publication_status='published'");
                    $pub->bind_param('si', $digest, $pid); $pub->execute();
                }
            }
        }

        if (migration_table_exists($db, 'm_content_pages')) {
            $body = trim(<<<'HTML'
<h2>Where we ship</h2>
<p>We ship to the United States and Nigeria. The countries we deliver to are listed at checkout; prices are shown in your own currency before you pay.</p>
<h2>What delivery costs</h2>
<p>Delivery is priced from your address (state, ZIP code or city) and shown in your bag and at checkout before you pay. {{free_shipping_line}}</p>
<h2>When it arrives</h2>
<p>Orders are packed within 2 business days. Delivery usually takes 3 to 7 business days in the United States and 5 to 10 business days in Nigeria; your checkout shows the estimate for your zone. We email a tracking number as soon as the parcel ships, and you can follow every order from <a href="/m/account.php">your account</a>.</p>
<h2>Collecting instead of delivery</h2>
<p>Where an Upward stockist is near you, checkout offers collection from them at no delivery charge; you receive a code to show when you collect.</p>
<h2>Problems with a delivery</h2>
<p>If a parcel is late, damaged or missing, email <a href="mailto:{{support_email}}">{{support_email}}</a> with your order reference and we will sort it out.</p>
HTML);
            $upd = $db->prepare("UPDATE m_content_pages SET body_html=?,current_version=current_version+1,updated_by='launch-audit' WHERE slug='shipping' AND body_html LIKE '%Available destinations are shown during an enabled checkout%'");
            $upd->bind_param('s', $body); $upd->execute();
            if ($upd->affected_rows === 1 && migration_table_exists($db, 'm_content_page_versions')) {
                $row = $db->query("SELECT id,title,current_version FROM m_content_pages WHERE slug='shipping' LIMIT 1")->fetch_assoc();
                $ver = $db->prepare("INSERT INTO m_content_page_versions (page_id,version_no,slug,title,body_html,status,saved_by,note) VALUES (?,?,'shipping',?,?,'published','launch-audit','Real delivery rules')");
                $pid = (int)$row['id']; $vn = (int)$row['current_version']; $title = (string)$row['title'];
                $ver->bind_param('iiss', $pid, $vn, $title, $body); $ver->execute();
            }
        }
        if (migration_table_exists($db, 'm_content_faq')) {
            $answer = '<p>Delivery is priced from your address and shown in your bag and at checkout before you pay. {{free_shipping_line}}</p>';
            $upd = $db->prepare("UPDATE m_content_faq SET answer_html=?,updated_by='launch-audit' WHERE question='How much is shipping?' AND answer_html LIKE '%any approved shipping promotion%'");
            $upd->bind_param('s', $answer); $upd->execute();
        }
    },
];
