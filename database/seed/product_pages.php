<?php
declare(strict_types=1);

/*
 * Each bottle's own product-page blocks (read by database/seed/outcomes.php as 'pages'; m/product.php renders them):
 *   band     the headline over the four How it works points
 *   seo      the search and browser-tab title, where it differs from the label's front line
 *   expect   the first week and first month: the label's routine, and where the studies behind the ingredients
 *            give time points, those time points (never a result claimed for the bottle itself)
 *   feel     the first question in the bottle's FAQ, "When will I feel something?", answered from the same studies
 *            (Seed opens DS-01's questions with it)
 *   story    the bottle's story the way Seed tells DS-01's: a claim of difference, why it holds, the forms that
 *            make it named one by one (parts), and the trademark line for any branded ingredient (tm); 'diagram'
 *            names a figure drawn under it (relay: m/inc/relay_figure.php)
 *   compare  rows for the How it compares table: [what, this bottle, a typical bottle]
 *   pd_head  the outcome headline right under the name on the product page, above the price (Seed, IM8 and Bloom open
 *            with one); the home page, tiles and emails keep the 'outcome' line in outcomes.php. Stored without a
 *            trailing dagger: the page adds it.
 *   pd_points the three to five benefits under that headline (the page prints the first five): each a label claim
 *            with the label's own amounts, no trailing period and no dagger (the page adds it). Not named outcome,
 *            promise or lead: product_outcome() merges outcomes.php 'products' over these blocks, so those names would
 *            be silently ignored.
 *   science  the studies the page prints under "The science" (keys of ingredient_studies.php), either a flat list
 *            ['nac', 'nmn'] or grouped by outcome ['Skin' => ['key', ...], 'Energy' => [...]]: each group's name is
 *            printed as a heading over its cards. Up to eighteen cards; a phone shows the first two and "See all N".
 *
 * The outcome-page blocks (the shared template, lead's spec 2026-12-08; m/inc/product_sections.php draws them). Every
 * one is optional: a bottle without it renders exactly as before, and packs and products added in Admin never read them.
 *   eyebrow  string "A · B · C", the bottle's three outcomes: the small label over the name (else its goal's label)
 *   chips    up to four short credentials ['Caffeine-free', ...] in a row right under the guarantee card. Not claims,
 *            so no dagger. A chip that says "tested" shows only once this bottle's lab report is published
 *            (lab_tested_claim_ok(), fix 11); while it shows, the line under the chips leaves the lab out.
 *   key      the key ingredients band, right after the buy section:
 *            ['eyebrow' => 'The key ingredients' (or "The premium ingredients", "The forms that matter"; default the
 *            first), 'h' => headline, 'p' => lead, 'cards' => [['t' => title, 'lines' => [string, ...]], ...] (two to
 *            four, a grid of one column on a phone and two from a tablet up, three for three cards on a computer),
 *            'stats' => [string, ...] (a row of short items; a leading figure such as "29" is bold, and a stat that
 *            opens with words marks its own bold lead-in with **)]
 *   who      Who it is for, after the key band: ['h' => heading (default "Who it is for"), 'personas' => [[title,
 *            text], ...], 'fit_h' => heading of the list (default "Best for you if"; '' prints the list without one),
 *            'fit' => [string, ...]]. Any part may be empty.
 *   does     What <Name> does for you, after Who it is for: three to five sections, numbered 01 to 05, each
 *            ['label' => short name ("Weight loss, with your plan"), 'h' => headline, 'p' => story,
 *             'with' => the "Ingredients behind it" line, 'big' => [['n' => 'the big figure line.', 't' => the
 *             sentence(s) under it], ...] (one or two), 'more' => [string, ...] ("More proof": a fold under the big
 *             numbers on a phone, open from a tablet up), and optionally 'parts' => [[title, text], ...] (numbered
 *             steps), 'diagram' => a figure's name ('relay': m/inc/relay_figure.php; a new one is registered in
 *             pd_diagrams()), 'tm' => the trademark line under the section]
 *   timeline five stages [['when' => 'Day 1' / 'Days 1 to 14' / 'Weeks 3 to 5' ..., 'h' => headline, 'p' => text], ...]
 *            under "What to expect over time", in place of 'expect' (keep 'expect' and 'feel': other code and tests
 *            read them). The page adds the bottle-count and Smartship sentence after stage 1's text and, under the
 *            list, its own line "Day 30: Love it, or your money back.". A short-program bottle (product_program())
 *            shows its timeline too.
 *   faq      the bottle's own questions [[question, answer], ...], printed right after "When will I feel something?"
 *            ('feel') and before the generic ones; a generic question with the same words is dropped. Approved copy:
 *            not filtered like the guide's questions, so tests/product_pages_test.php checks their words.
 *   seo_desc the page's meta description, used exactly as written
 * Text in these blocks (and in a grouped science heading) goes through pd_rich() in m/inc/facts.php, so it is always
 * escaped. It may carry, exactly where the approved copy puts them: "†" (printed as a superscript dagger; add none the
 * copy does not have), "(PMID 12345678)" or "(PMID 123, 456)" (printed as "(see the study)" or "(see studies 1, 2)",
 * each a link to its PubMed record; any other reference, such as "(EU Register, Regulation (EU) 432/2012)", stays plain
 * text) and "**bold**" for a lead-in phrase. Nothing else is markup. Never stored: the proposals' conditional lines
 * ("[With your yes:]", "If you confirm", "If confirmed"), owner questions, chair or build notes.
 * Every amount and form is the printed label's (supplement_facts.php) or, for CellifeIQ's Emothion® and
 * TetraSOD®, the formulator's (2026-12-04). Structure/function only; the page adds the dagger.
 */

return [
    'UPW-CELLIFEIQ-60' => [
        'band' => 'One antioxidant chain, supported link by link',
        'pd_head' => 'Backs your cells\' own antioxidant defenses, link by link',
        'pd_points' => [
            'Glutathione support from two forms, Opitac® and Emothion®, plus NAC so your cells can make their own',
            'Supports your body\'s own antioxidant enzymes, with TetraSOD® and sulforaphane from broccoli sprouts',
            'Supports immune health and cellular energy, with vitamin D3 25 mcg (1,000 IU), zinc 10 mg and NMN for NAD+',
        ],
        'expect' => ['week' => ['Make it automatic.', 'Two capsules once a day, with or without food. Tie them to something you already do each day so the habit sticks.'],
                     'month' => ['Your antioxidant defenses, building', 'In published studies, NAC raised glutathione 31% within eight days, and the SOD-rich microalga behind TetraSOD® raised the genes for the body\'s own antioxidant enzymes within 14 days. Opitac®, Emothion®, TetraSOD®, NAC and NMN work together in the same two capsules each day.']],
        'feel' => ['When will I feel something?', 'Take two capsules every day and give it a full month. Your antioxidant defenses build over weeks: in published studies, NAC raised glutathione within eight days, the SOD-rich microalga behind TetraSOD® raised the genes for the body\'s own antioxidant enzymes within 14 days, and reduced glutathione raised blood glutathione within a month.'],
        'story' => [
            'eyebrow' => 'The CellifeIQ difference',
            'diagram' => 'relay',   /* m/inc/relay_figure.php draws the chain under the story */
            'h' => 'Unlike most glutathione supplements, CellifeIQ backs the whole antioxidant chain.',
            'p' => 'Your cells clear oxidative stress in a chain. SOD enzymes catch superoxide first. Glutathione, working through a selenium enzyme, turns the peroxide left behind into water. Then used glutathione is recharged, and vitamins C and E keep the chain turning. CellifeIQ is a synergistic formula built on three branded ingredients, Opitac®, Emothion® and TetraSOD®, with a partner for every link.',
            'parts' => [
                ['Defend: TetraSOD®', 'Your SOD enzymes meet superoxide first. TetraSOD®, an SOD-rich marine microalga, backs them up. In a 14-day randomized trial, the maker\'s SOD-rich microalga raised muscle gene expression of NRF2 and of enzymes that use and recycle glutathione.'],
                ['Supply: Opitac® + Emothion®', 'Opitac® is reduced L-glutathione, the active form. It is made in Japan by yeast fermentation. Emothion® is S-acetyl glutathione, with an acetyl group designed to guard it through digestion until your cells release it.'],
                ['Build and power: NAC + selenium', 'NAC supplies cysteine, the building block that sets how much glutathione your cells can make. Selenium sits at the core of glutathione peroxidase, the enzyme that puts glutathione to work on peroxides.'],
                ['Recharge: NMN, vitamins C + E, lipoic acid', 'NMN feeds NAD+, which cells turn into the NADPH that recharges used glutathione. Vitamin C restores used vitamin E, glutathione restores used vitamin C, and alpha lipoic acid helps regenerate vitamin C and glutathione.'],
            ],
            'tm' => 'Opitac® is a registered trademark of Mitsubishi Corporation Life Sciences Limited. Emothion® is a registered trademark of Gnosis S.p.A. TetraSOD® is a registered trademark of Fitoplancton Marino, S.L.',
        ],
        'compare' => [
            ['Forms of glutathione', 'Two: Opitac® reduced and Emothion® S-acetyl', 'Usually one'],
            ['Antioxidant enzyme support', 'TetraSOD®, an SOD-rich marine microalga', 'Rarely included'],
            ['Glutathione building block', 'NAC, in the same blend', 'Often not included'],
            ['NAD+ precursor', 'NMN, in the NAD+ StemGen Blend', 'Rarely included'],
        ],
        'science' => ['glutathione-25685110', 'glutathione', 'superoxide-dismutase-40298824', 'nac', 'nmn', 'selenium', 'sulforaphane', 'resveratrol'],
    ],
    'UPW-ONFIRE-60' => [
        'band' => 'Built to work with your diet and exercise plan',
        'pd_head' => 'Back the work you\'re putting in, with caffeine-free metabolic support',
        'pd_points' => [
            'Supports weight loss as part of a diet and exercise program, with garcinia standardized to 50% HCA',
            'Supports a healthy metabolism, with niacin-bound chromium (100 mcg, 286% DV) and 250 mg of inositol',
            'Supports daily energy and the body\'s use of fat for fuel, with L-carnitine and MCT oil',
        ],
        /* the search and browser-tab title: the label's three claims, weight loss first (the bottle's front line reads "Metabolic & Energy Support") */
        'seo' => 'Weight Loss, Metabolism & Energy Support',
        'expect' => ['week' => ['Set the routine.', 'One capsule before breakfast and one before dinner, each with 8 ounces of water. Pair it with meals you can keep up and exercise you will repeat.'],
                     'month' => ['Weight-loss support, with your plan', 'OnFire supports weight loss as part of a diet and exercise program: the plan and the capsules go together, every day.']],
        'story' => [
            'eyebrow' => 'The OnFire difference',
            'h' => 'Caffeine-free, and built around the way your cells turn food into fuel.',
            'p' => 'Plenty of energy products lean on caffeine. OnFire takes a quieter route: its ingredients line up along the path your body already uses to handle the fats and carbohydrates you eat, timed to two meals a day. It supports weight loss as part of a diet and exercise program: your meals, your workouts and two capsules a day.',
            'parts' => [
                ['L-carnitine, the fat carrier', 'Long-chain fats can only enter the mitochondria, where cells make energy, on a carrier called carnitine. OnFire adds L-carnitine tartrate, with vitamin C, B6 and methionine, nutrients the body uses to build its own.'],
                ['MCT oil, the shortcut', 'Medium-chain fats from MCT oil take a shortcut into the mitochondria, with no carrier needed. So OnFire gives fat two routes into the cell\'s energy furnace.'],
                ['Niacin-bound chromium', 'Chromium contributes to the normal metabolism of the carbohydrates, fats and protein you eat. OnFire uses chromium polynicotinate, bound to niacin, at 286% of the Daily Value, with inositol and cinnamon.'],
                ['Garcinia, standardized to 50% HCA', 'HCA is the acid researchers study in garcinia rind. It acts on citrate lyase, an enzyme in the pathway the body uses to turn extra carbohydrate into fat.'],
            ],
        ],
        'compare' => [
            ['Caffeine', 'None in the formula', 'Varies; many include caffeine'],
            ['Chromium form', 'Chromium polynicotinate (niacin-bound)', 'Often chromium picolinate'],
            ['Fat-for-fuel pair', 'L-carnitine with MCT oil', 'Varies'],
            ['When you take it', 'One capsule before breakfast, one before dinner', 'Varies'],
        ],
        'science' => ['l-carnitine', 'mct', 'chromium-18715218', 'cla'],
    ],
    'UPW-CARDIOFLOW-60' => [
        'band' => 'Four jobs for a heart that never takes a day off',
        'pd_head' => 'Heart health and healthy circulation, covered four ways in two capsules',
        'pd_points' => [
            'Supports healthy circulation and normal blood flow, with 2,000 FU of nattokinase',
            'Supports healthy blood vessels, with garlic two ways: 250 mg allicin-yield powder and 200 mg SAC-standardized aged extract',
            'Supports heart-cell energy with 100 mg of CoQ10, and antioxidant defense with 300 mg of citrus bergamot polyphenolic fraction',
        ],
        'expect' => ['week' => ['Make it part of a meal.', 'Two capsules a day, preferably with a meal, which suits the CoQ10. If you take a blood thinner, aspirin or an antiplatelet medicine, ask your doctor before you start.'],
                     'month' => ['Heart and circulation support, every day', 'Nattokinase, garlic two ways, bergamot and CoQ10 in the same two capsules each day. Four daily jobs, one daily habit.']],
        'story' => [
            'eyebrow' => 'The CardioFlow difference',
            'h' => 'Unlike most nattokinase bottles, CardioFlow covers four sides of heart health.',
            'p' => 'Most nattokinase supplements are the enzyme and nothing else. CardioFlow starts there, at 2,000 FU, the daily amount the Japan Nattokinase Association recommends. Then it adds what one enzyme can\'t reach: garlic in two chemically different forms for your blood vessels, the polyphenol fraction of bergamot for antioxidant defense, and CoQ10 for the energy heart cells run on.',
            'parts' => [
                ['Nattokinase, measured by activity', 'The enzyme from natto, Japan\'s fermented soybeans, is counted by what it does, in fibrinolytic units. In a double-blind crossover study, one dose of nattokinase raised healthy men\'s markers of natural fibrinolytic activity within hours.'],
                ['Garlic, two ways', 'Allicin-yield powder makes allicin once water reaches it, after you swallow. Aged extract carries stable S-allyl cysteine. Healthy adults who took garlic powder daily for years had more elastic aortas than matched non-users.'],
                ['Bergamot\'s polyphenol fraction', 'Bergamot is a citrus fruit grown mostly on the coast of Calabria, Italy. CardioFlow uses its polyphenol fraction, the part that holds flavonoids such as brutieridin and melitidin, to support antioxidant defense.'],
                ['CoQ10, for heart-cell energy', 'CoQ10 is a working part of the energy chain inside heart-cell mitochondria, and the heart\'s own supply falls after about age 20. In a two-month randomized trial, 100 mg a day roughly doubled blood CoQ10 in healthy men.'],
            ],
        ],
        'compare' => [
            ['Beyond the enzyme', 'Garlic in two forms, citrus bergamot and CoQ10', 'Usually nattokinase alone'],
            ['Garlic', 'Two forms: allicin-yield powder and SAC-standardized aged extract', 'Usually none'],
            ['CoQ10', '100 mg per serving', 'Usually none'],
            ['Nattokinase amount', '2,000 FU, the daily amount the Japan Nattokinase Association recommends', 'Varies'],
        ],
        'science' => ['nattokinase-26109079', 'garlic-powder', 'aged-garlic', 'coq10', 'coq10-18272335', 'coq10-18284711'],
    ],
    'UPW-PRESSBALANCE-60' => [
        'band' => 'Built for your vessels and your stress response',
        /* beetroot is named without an amount until the owner confirms the printed 100 mg */
        'pd_head' => 'Blood pressure support for relaxed vessels and a calmer response to stress',
        'pd_points' => [
            'Supports healthy blood pressure, with 400 mg of aged garlic (4 mg SAC) and 300 mg of hibiscus',
            'Supports healthy vascular tone and circulatory balance, with olive leaf and nitrate-standardized beetroot',
            'Supports a calm response to everyday stress, with 200 mg of L-theanine',
        ],
        'expect' => ['week' => ['Make it part of a meal.', 'Two capsules a day, preferably with a meal. If you take medication for blood pressure, ask your doctor before you start.'],
                     'month' => ['Blood pressure support, every day', 'Garlic, hibiscus, olive leaf and beetroot for your vessels, L-theanine for calm and CoQ10 for energy, in the same two capsules each day.']],
        'story' => [
            'eyebrow' => 'The PressBalance difference',
            'h' => 'Unlike most blood pressure formulas, PressBalance also covers the stress side.',
            'p' => 'Two things move blood pressure through a day: how relaxed your blood vessels are, and how your body answers a tense moment. Most blood pressure formulas stop at the first. PressBalance is built for both. Aged garlic, hibiscus, olive leaf and beetroot each bring a different plant compound to the vessel side. L-theanine, the calming amino acid of tea, covers the stress side at 200 mg, and CoQ10 adds cellular energy.',
            'parts' => [
                ['Aged garlic, standardized to SAC', 'Long aging trades raw garlic\'s harsh compounds for stable S-allyl cysteine (SAC): 1%, or 4 mg per serving. In a six-week placebo-controlled trial, aged garlic helped healthy adults\' arteries keep their ability to widen under strain.'],
                ['Hibiscus and olive leaf polyphenols', 'Hibiscus calyx, the deep red of hibiscus tea, brings anthocyanins. Olive leaf brings oleuropein and hydroxytyrosol. Two polyphenol families that support healthy vascular tone and circulatory balance.'],
                ['Beetroot nitrate, a nitric oxide route', 'Bacteria on your tongue turn beetroot\'s nitrate into nitrite, and your body turns nitrite into nitric oxide, the molecule that signals artery walls to relax. Aged garlic has its own nitric oxide research.'],
                ['L-theanine, for the stress side', 'The amino acid that makes a cup of tea feel calm. In a crossover study, 200 mg held back the rise in blood pressure during stressful mental tasks in the people who reacted most.'],
            ],
        ],
        'compare' => [
            ['Garlic', 'Aged garlic extract, standardized to 1% SAC: 4 mg per serving', 'Usually plain garlic, when there is any'],
            ['Support for the stress side', 'L-theanine, 200 mg', 'Rarely included'],
            ['CoQ10', 'Microencapsulated, 100 mg', 'Usually none'],
            ['Plant compounds for vessel tone', 'Four: aged garlic, hibiscus, olive leaf and beetroot', 'Varies'],
        ],
        'science' => ['aged-garlic', 'olive-leaf', 'l-theanine-31623400', 'coq10'],
    ],
    'UPW-GLUCOSEMAX-60' => [
        'band' => 'Follow your meal from the gut to the cell',
        'pd_head' => 'Healthy blood sugar support that follows your meal, from the gut to the cell',
        'pd_points' => [
            'Supports healthy blood sugar already within the normal range, with 200 mg of dihydroberberine, the better-absorbed form of berberine',
            'Supports healthy insulin function and antioxidant defense, with 300 mg of alpha lipoic acid',
            'Supports a healthy blood sugar response after meals, with 200 mg of white mulberry leaf (1% DNJ), taken with the meal',
        ],
        'expect' => ['week' => ['Take it with a meal.', 'Two capsules a day, preferably with a meal. If you take medication for blood sugar, ask your doctor before you start.'],
                     'month' => ['Blood sugar support, every day', 'Dihydroberberine, gymnema, white mulberry, alpha lipoic acid and benfotiamine, in the same two capsules each day.']],
        'story' => [
            'eyebrow' => 'The GlucoseMax difference',
            'h' => 'Unlike most berberine supplements, GlucoseMax starts with the better-absorbed form.',
            'p' => 'Plain berberine is hard for the body to absorb. Your gut bacteria help by turning some of it into dihydroberberine, which crosses the gut wall more easily and becomes berberine again once inside. GlucoseMax starts with that form. Then it follows your meal from the gut to the cell to the mitochondria with white mulberry, gymnema, alpha lipoic acid, chromium and benfotiamine.',
            'parts' => [
                ['Dihydroberberine, the better-absorbed form', 'Gut bacteria make this form before berberine is absorbed. In a randomized, double-blind crossover trial, it put more berberine into the blood than a plain berberine dose up to five times larger.'],
                ['White mulberry for the meal, gymnema for the sweet tooth', 'White mulberry leaf, standardized to 1% DNJ, slows the gut enzymes that turn starches into glucose, and supports healthy blood sugar after meals. Gymnema, standardized to 25% gymnemic acids, is the Ayurvedic vine called gurmar, studied for the sweet tooth.'],
                ['In the cell: alpha lipoic acid and chromium', 'Lipoic acid works on the pathway that moves glucose transporters to the cell surface, where they let sugar in, and supports healthy insulin function. Chromium contributes to the maintenance of normal blood glucose levels.'],
                ['In the mitochondria: benfotiamine', 'Vitamin B1 runs the enzymes that feed glucose into the energy cycle. In healthy volunteers, benfotiamine was about eleven times as bioavailable as ordinary thiamine, measured as thiamine in plasma.'],
            ],
        ],
        'compare' => [
            ['Berberine form', 'Dihydroberberine, 200 mg', 'Usually plain berberine'],
            ['Vitamin B1 form', 'Benfotiamine, 250 mg', 'Usually ordinary thiamine, when B1 is included'],
            ['White mulberry leaf', 'Standardized to 1% DNJ', 'Usually no DNJ standard named'],
            ['Gymnema', 'Standardized to 25% gymnemic acids', 'Varies'],
        ],
        'science' => ['dihydroberberine', 'white-mulberry-38892603', 'white-mulberry', 'gymnema-39855349', 'alpha-lipoic-acid-10569644', 'benfotiamine'],
    ],
    'UPW-PRIMEMAX-60' => [
        'band' => 'Hormones, stress and desire: drive needs all three',
        'pd_head' => 'Drive, stamina and energy, backed from three sides: hormones, stress and desire',
        'pd_points' => [
            'Supports healthy testosterone levels, with 200 mg of tongkat ali (1% eurycomanone) and 15 mg of zinc bisglycinate',
            'Supports a healthy response to stress, with 200 mg of ashwagandha',
            'Supports drive, desire and daily energy, with 300 mg of gelatinized maca (20:1) and Korean red ginseng (12% ginsenosides)',
        ],
        'expect' => ['week' => ['Make it part of a meal.', 'Two capsules a day, preferably with a meal. Pick the meal you never skip.'],
                     'month' => ['Vitality support, every day', 'Tongkat ali, ashwagandha, maca, red ginseng and zinc, in the same two capsules each day. One bottle covers 30 days.']],
        'story' => [
            'eyebrow' => 'The PrimeMax difference',
            'h' => 'PrimeMax backs drive from three sides: hormones, stress and desire.',
            'p' => 'Drive depends on more than testosterone. Testosterone sets the tone, the cortisol a hard week leaves behind pulls against it, and desire runs on a path of its own. PrimeMax works on all three: tongkat ali standardized to 1% eurycomanone for hormones, ashwagandha beside it for stress, and gelatinized maca for desire.',
            'parts' => [
                ['Tongkat ali, standardized to 1% eurycomanone', 'Eurycomanone is tongkat ali\'s marker compound. In a randomized trial, 200 mg a day of a standardized root extract lowered cortisol and raised testosterone against placebo in stressed adults.'],
                ['Ashwagandha, for the stress side', 'A standardized ashwagandha root extract lowered morning cortisol against placebo in stressed adults. With tongkat ali beside it, PrimeMax works on stress from two directions.'],
                ['Gelatinized maca, for desire', 'In a 12-week randomized trial, gelatinized maca supported self-rated desire in healthy men while their testosterone stayed level. That gives drive a second road, one that does not run through testosterone.'],
                ['Zinc as bisglycinate', 'Zinc helps maintain normal testosterone levels. Bisglycinate is zinc bound to glycine, and in a head-to-head study it was absorbed better than zinc gluconate.'],
            ],
        ],
        'compare' => [
            ['Tongkat ali', '200 mg, standardized to 1% eurycomanone', 'Varies'],
            ['Zinc form', 'Zinc bisglycinate, absorbed better than gluconate head to head', 'Varies; zinc oxide and gluconate are common'],
            ['Red ginseng', 'Standardized to 12% ginsenosides', 'Varies'],
            ['Saffron for mood', '28 mg of saffron extract, for a positive mood', 'Varies'],
        ],
        'science' => ['tongkat-ali', 'tongkat-ali-23705671', 'ashwagandha', 'ashwagandha-26609282', 'maca', 'korean-red-ginseng-40453352', 'saffron', 'zinc'],
    ],
    'UPW-UROBALANCE-60' => [
        'band' => 'Four jobs, two capsules: comfort, flow, kidney support and prostate wellness',
        'pd_head' => 'Urinary comfort and healthy flow, supported from two directions',
        'pd_points' => [
            'Supports urinary tract health and bladder comfort, with 250 mg of high-PAC cranberry',
            'Supports normal urinary flow and kidney wellness, with 150 mg of cat\'s whiskers and four more flow botanicals',
            'Supports prostate wellness, with 100 mg of pumpkin seed, a traditional men\'s botanical',
        ],
        'expect' => ['week' => ['Make it part of a meal.', 'Two capsules a day, preferably with a meal, and water through the day.'],
                     'month' => ['Urinary comfort support, every day', 'Cranberry, cat\'s whiskers, pumpkin seed and eight more botanicals, in the same two capsules each day.']],
        'story' => [
            'eyebrow' => 'The UroBalance difference',
            'h' => 'Unlike cranberry on its own, UroBalance covers comfort, flow, kidney support and prostate wellness.†',
            'p' => 'Urinary comfort takes more than one kind of support. High-PAC cranberry brings proanthocyanidins (PACs) with an A-type structure that grape, apple and green tea PACs lack. Cat\'s whiskers, dandelion leaf, corn silk, horsetail and nettle leaf keep water moving. Pumpkin seed adds prostate wellness for men.',
            'parts' => [
                ['High-PAC cranberry, for comfort', 'Cranberry concentrated for its A-type PACs, the compounds cranberry research centers on. In healthy men, its compounds reached the urine on day one.'],
                ['Cat\'s whiskers, for the flow', 'The leaf brewed as java tea across Southeast Asia. A European Union herbal monograph recognizes its traditional use in increasing the amount of urine.'],
                ['Four more botanicals for the flow', 'Dandelion leaf, corn silk, horsetail and nettle leaf. Dandelion leaf, horsetail and nettle leaf carry their own European Union herbal monographs for increasing the amount of urine.'],
                ['Pumpkin seed, for men', 'A traditional men\'s botanical. Here it supports prostate wellness.'],
            ],
        ],
        'compare' => [
            ['Cranberry', 'High-PAC extract, concentrated for proanthocyanidins', 'Usually no mention of PACs'],
            ['Urinary flow botanicals', 'Five: cat\'s whiskers, dandelion leaf, corn silk, horsetail and nettle leaf', 'Usually none'],
            ['Men\'s support', 'Pumpkin seed, for prostate wellness', 'Rarely included'],
        ],
        'science' => ['horsetail', 'dandelion'],
    ],
    'UPW-MAXDETOX-60' => [
        'band' => 'Seven nights of cleansing, fiber and comfort, then a break',
        'pd_head' => 'A seven-night herbal cleanse with a clear start and a clear finish',
        'pd_points' => [
            'Supports intestinal cleansing and the removal of colonic waste, with cascara sagrada, buckthorn and rhubarb at bedtime',
            'Supports regularity and digestive comfort, with 200 mg of psyllium husk, 380 mg of fennel seed and 120 mg of ginger root',
            'Supports weight loss as part of a diet and exercise program',
        ],
        'story' => [
            'eyebrow' => 'The MaxDetox difference',
            'h' => 'A seven-night herbal cleanse, timed to do its work overnight.',
            'p' => 'The cleansing barks and roots in MaxDetox carry plant compounds called anthranoid glycosides. They pass through the stomach and small intestine untouched, and bacteria in the large intestine turn them into their active form. Getting there takes hours, so MaxDetox is taken at bedtime. Fiber and comfort herbs travel with them, and the program ends after 7 days.',
            'parts' => [
                ['Cascara, buckthorn and rhubarb', 'These barks and roots carry glycosides that reach the large intestine intact, where gut bacteria activate them. They support intestinal cleansing and the removal of colonic waste.'],
                ['Psyllium, the gel-forming fiber', 'Psyllium husk swells into a gel that holds water as it moves through the colon, keeping things soft and easy to pass. Flaxseed, citrus pectin, oat fiber and prune add more fiber.'],
                ['Fennel and ginger, for comfort', 'Fennel seed, the largest ingredient at 380 mg, has a long traditional use for occasional bloating and gas. Ginger root sped the emptying of the stomach against placebo in healthy volunteers.'],
                ['A program with an end date', 'Up to 7 days at bedtime, then at least 6 to 8 weeks before the next round. A clear start and a clear finish, printed on the label.'],
            ],
        ],
        'compare' => [
            ['Program length', 'Up to 7 days, then 6 to 8 weeks off', 'Varies'],
            ['When you take it', 'At bedtime, with 8 ounces of water', 'Varies'],
            ['Comfort herbs', 'Fennel seed and ginger root in every serving', 'Varies'],
            ['Fiber', 'Psyllium husk, with flaxseed, citrus pectin and oat fiber', 'Varies'],
        ],
        'science' => ['psyllium', 'ginger'],
    ],
    'UPW-THRIVE-60' => [
        'band' => 'The daily basics, in the forms that matter',
        'pd_head' => 'The daily basics, in the forms that matter',
        'pd_points' => [
            'Essential vitamins and minerals in one daily serving, with B12 as methylcobalamin and natural d-alpha vitamin E',
            'Supports daily wellness and energy, with the full B-vitamin group',
            'Supports digestion, with plant enzymes and the LactoSpore® probiotic, plus a 210 mg blend of 42 fruits and vegetables',
        ],
        'expect' => ['week' => ['Take them with food.', 'Two tablets a day with a meal and a full glass of water, never on an empty stomach.'],
                     'month' => ['Daily nutrition, covered', '22 essential nutrients, 42 fruits and vegetables and LactoSpore®, in the same two tablets each day. One bottle is 30 days.']],
        'story' => [
            'eyebrow' => 'The Thrive difference',
            'h' => 'A multivitamin is only as good as its forms. Thrive starts there.',
            'p' => 'Thrive gives vitamin E in its natural d-alpha form, B12 as methylcobalamin and vitamin D as D3, with magnesium, zinc and selenium bound to amino acids. It pairs nutrients that work together, then goes past the basics with spirulina, 42 fruits and vegetables, plant enzymes and LactoSpore®.',
            'parts' => [
                ['Natural-form vitamin E', 'Thrive uses d-alpha tocopheryl succinate, the natural form. In a study that tagged natural and synthetic vitamin E side by side, the body held on to the natural form about twice as well.'],
                ['B12 as methylcobalamin', 'Methylcobalamin is a natural form of B12, found in food and in your body, in place of the synthetic cyanocobalamin many supplements use. B12 supports energy metabolism.'],
                ['Chelated magnesium, with D3', 'Magnesium, zinc and selenium come bound to amino acids. Chelated magnesium was absorbed better than magnesium oxide in a 60-day randomized trial, and the enzymes that activate vitamin D rely on magnesium.'],
                ['LactoSpore®, a spore-form probiotic', 'Bacillus coagulans MTCC 5856 lives as a hardy spore. In lab tests its spores held up to heat and simulated stomach acid better than common Lactobacillus strains, which suits a pressed tablet.'],
            ],
            'tm' => 'LactoSpore® is a registered trademark of Sabinsa Corporation.',
        ],
        'compare' => [
            ['Vitamin B12 form', 'Methylcobalamin', 'Often cyanocobalamin'],
            ['Vitamin E form', 'Natural d-alpha tocopheryl succinate', 'Often synthetic dl-alpha tocopheryl acetate'],
            ['Magnesium, zinc and selenium', 'Amino acid chelates', 'Often magnesium oxide and zinc oxide'],
            ['Probiotic', 'Spore-forming LactoSpore®', 'Usually not included'],
        ],
        'science' => ['spirulina', 'magnesium', 'vitamin-e'],
    ],
];
