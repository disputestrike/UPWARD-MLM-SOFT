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
 *             steps, drawn straight after the story and before the big numbers), 'parts_h' => a lead-in line over
 *             them, 'diagram' => a figure's name ('relay': m/inc/relay_figure.php, 'renewal':
 *             m/inc/renewal_figure.php; a new one is registered in pd_diagrams()), drawn after the steps, 'tm' => the
 *             trademark line after the figure]. Each figure is drawn once a page, and one section carries the
 *             trademark line.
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
 * copy does not have), "(PMID 12345678)" or "(PMID 123, 456)" (printed as "(see the study)" or "(see study 1, study 2)",
 * each a link to its PubMed record; any other reference, such as "(EU Register, Regulation (EU) 432/2012)", stays plain
 * text) and "**bold**" for a lead-in phrase. Nothing else is markup. Never stored: the proposals' conditional lines
 * ("[With your yes:]", "If you confirm", "If confirmed"), owner questions, chair or build notes.
 * Every amount and form is the printed label's (supplement_facts.php) or, for CellifeIQ's Emothion® and
 * TetraSOD®, the formulator's (2026-12-04). Structure/function only; the page adds the dagger.
 */

return [
    /* The outcome page the owner approved on 2026-12-08 (word for word; study markers added, each number read against its
       PubMed abstract). Skin leads, and the page sells radiant, even-looking skin, never skin color. */
    'UPW-CELLIFEIQ-60' => [
        'band' => 'One antioxidant chain, supported link by link',
        'seo' => 'Glutathione + NAD+ for Skin, Energy & Renewal',
        'seo_desc' => 'Opitac®, the only FDA GRAS-notified glutathione, plus Emothion®, NMN for NAD+ and a stem cell support blend. For radiant skin, steady energy and renewal.',
        'eyebrow' => 'Skin · Energy · Cell renewal',
        'pd_head' => 'Radiant skin, steady energy and cells that keep renewing.',
        'pd_points' => [
            'Radiant, even-looking skin, with Emothion®, a glutathione with its own 12-week skin trial, plus aloe vera and vitamin C for collagen',
            'Steady daily energy, with NMN to build NAD+, the molecule every cell uses to turn food into energy',
            'Cell renewal, with NMN for NAD+ and AFA blue-green algae, the algae studied for stem cell release',
            'Daily immune support, with vitamin D3 25 mcg (1,000 IU), zinc 10 mg, selenium and yeast beta glucan',
            'Antioxidant defense at every link, from Opitac® and Emothion® glutathione, TetraSOD® and NAC',
        ],
        'chips' => ['Opitac®: the only FDA GRAS-notified glutathione', 'Opitac® glutathione, fermented in Japan', '3 premium branded ingredients', 'Third-party lab tested'],
        'key' => [
            'eyebrow' => 'The premium ingredients',
            'h' => 'The premium forms inside.',
            'p' => 'Most glutathione is just glutathione. CellifeIQ carries the only one with FDA GRAS-notified status, a second form with its own skin trial, a patented marine SOD and NMN.',
            'cards' => [
                ['t' => 'Opitac® reduced L-glutathione', 'lines' => [
                    'The only glutathione with FDA GRAS-notified status (GRN 293).',
                    'Fermented in Japan from non-GMO torula yeast at the KOHJIN plant in Saiki, Oita, then crystallized.',
                    'From KOHJIN Life Sciences, part of Mitsubishi Corporation Life Sciences, with more than 50 years of making and studying glutathione.',
                    'In a double-blind study funded by its maker, men taking glutathione for two weeks felt less fatigue and more vigor after an hour of cycling (PMID 25685110).†',
                ]],
                ['t' => 'Emothion® S-acetyl glutathione', 'lines' => [
                    'Glutathione with a shield. An acetyl group guards it through digestion, and your cells release active glutathione inside.',
                    'A patented crystalline form (US 9,834,579), from Gnosis by Lesaffre.',
                    'Its own skin trial: in 12 weeks, 56% of women taking Emothion® rated their skin\'s evenness "much improved", against 7% on placebo (PMID 43047195).†',
                    'In 2026 Europe\'s food safety authority (EFSA) issued a positive safety opinion on it.',
                ]],
                ['t' => 'TetraSOD® marine microalga', 'lines' => [
                    'An SOD-rich marine microalga (Tetraselmis chuii) from Fitoplancton Marino in Cádiz, Spain.',
                    'A patented growing process guarantees more than 30,000 units of SOD in every gram. SOD is the enzyme that catches superoxide, the first free radical your cells meet.',
                    'Authorized as a food in the European Union.',
                    'In a 14-day double-blind trial, the maker\'s microalga raised peak oxygen uptake and switched on NRF2, the body\'s own antioxidant switch, 1.62-fold in muscle (PMID 40298824).†',
                ]],
                ['t' => 'NMN', 'lines' => [
                    'The direct building block of NAD+, the molecule every cell uses to turn food into energy.',
                    'In a 60-day double-blind trial of 80 adults, NMN raised blood NAD and people walked farther in 6 minutes (PMID 36482258).†',
                    'In a 12-week double-blind trial of 60 older adults, people taking NMN walked faster than the placebo group and slept better (PMID 38789831).†',
                ]],
            ],
            'stats' => ['**the only** FDA GRAS-notified glutathione', '2 forms of glutathione', '3 branded ingredients', '31 ingredients', '18 published studies'],
        ],
        'does' => [
            ['label' => 'Skin', 'h' => 'Skin that looks rested, even and radiant.†',
             'p' => 'Skin is where daily stress shows first: a duller look, less bounce, finer lines by the eyes. Glutathione is one of your skin\'s own antioxidants, and CellifeIQ carries both forms tested for skin. Around them sit aloe vera, pomegranate, grape seed, resveratrol and turmeric, each studied for how skin looks and feels. Vitamin C contributes to normal collagen formation for the normal function of skin, and zinc to the maintenance of normal skin.†',
             'with' => 'Emothion® S-acetyl glutathione, Opitac® reduced glutathione, aloe vera extract, pomegranate, grape seed, resveratrol, turmeric and curcumin, vitamin C 20 mg, zinc 10 mg.',
             'big' => [['n' => '56% vs 7%.', 't' => 'In a 12-week double-blind trial of 90 women, 56% of those taking Emothion® rated their skin\'s evenness "much improved", against 7% on placebo. Women taking reduced glutathione, the form Opitac® supplies, beat placebo too, at 33% (PMID 43047195).']],
             'more' => [
                 'Aloe vera: skin moisture, elasticity and the collagen score all beat placebo in 12 weeks, in 64 women (PMID 28088806).',
                 'Resveratrol, grape and pomegranate together: moisture and elasticity up, wrinkle depth down, against placebo, in 60 days (PMID 23071399).',
                 'Pomegranate: crow\'s feet and forehead lines softened and radiance rose, against placebo, in 60 days (PMID 39822556).',
                 'SOD, grape seed, vitamin C and zinc in one formula: skin luminosity up 25.9% in 8 weeks (PMID 27799805).',
                 'Broccoli sprout and curcumin switched on NQO1, an antioxidant enzyme, up to 3.6-fold inside human skin (PMID 40559384).',
             ]],
            ['label' => 'Energy and NAD+', 'h' => 'Steady energy, made where energy is made: inside your cells.†',
             'p' => 'Every cell runs on NAD+, the molecule your cells use to turn food into energy, and in human skin NAD+ falls with age. CellifeIQ carries NMN, the direct building block of NAD+. Then it adds Opitac® glutathione, cordyceps, schisandra and TetraSOD®, each studied in people for stamina and strength. Vitamin C contributes to the reduction of tiredness and fatigue.†',
             'with' => 'NMN, Opitac® glutathione, Cordyceps sinensis, schisandra berry, TetraSOD®, vitamin C 20 mg.',
             'big' => [
                 ['n' => '+10.5%.', 't' => 'Adults aged 50 to 75 taking Cordyceps sinensis for 12 weeks raised their metabolic threshold 10.5% (PMID 20804368).'],
                 ['n' => 'Farther in 6 minutes.', 't' => 'In a 60-day double-blind trial of 80 adults, NMN raised blood NAD and people walked farther in the 6-minute walk test (PMID 36482258).'],
             ],
             'more' => [
                 'Glutathione: men felt less fatigue and more vigor after an hour of cycling, in two weeks (PMID 25685110).',
                 'NMN: older adults walked faster than the placebo group and slept better, in 12 weeks (PMID 38789831).',
                 'Schisandra: right-knee strength up 10.2 Nm over placebo in adults over 50, in 12 weeks (PMID 33710261).',
                 'TetraSOD®\'s microalga: peak oxygen uptake up in 14 days (PMID 40298824).',
             ]],
            ['label' => 'Cell renewal and your stem cells', 'h' => 'Your body renews itself every day. CellifeIQ supports it.†',
             'p' => 'Deep in your bone marrow you keep a supply of adult stem cells, and every day some are released into your blood. Your body draws on stem cells to renew itself, and inside every cell NAD+ powers the upkeep. The 455 mg NAD+ StemGen Blend was built around both. CellifeIQ contains no stem cells. It supports your own.†',
             'with' => 'The 455 mg NAD+ StemGen Blend: yeast beta glucan, astragalus root, NMN, AFA blue-green algae, aloe polymannose and L-glutamine. Then Cordyceps sinensis, vitamin D3 25 mcg and zinc 10 mg.',
             'big' => [
                 ['n' => '+18% in one hour.', 't' => 'In a double-blind trial of 12 healthy adults, an AFA blue-green algae extract raised circulating stem cells 18% within one hour (PMID 17765649).'],
                 ['n' => '3 hours, not 24.', 't' => 'After hard exercise, people taking Cordyceps sinensis (also in CellifeIQ) had stem cells arriving in muscle by 3 hours instead of 24, a 51% rise at the 3-hour mark, and their muscle stem cells grew four-fold (PMID 38501161).'],
             ],
             'more' => [
                 'In a double-blind trial, AFA extract, curcumin and broccoli sprout sulforaphane, all three in CellifeIQ, raised circulating stem cells after 7 and 38 days (PMID 32521810).',
                 'Vitamin D3 and zinc each have a role in the process of cell division, and zinc contributes to normal DNA synthesis.†',
             ],
             /* all six StemGen ingredients, in the label's order, under the approved lead-in */
             'parts_h' => 'All six StemGen ingredients, in label order:',
             'parts' => [
                 ['Yeast beta glucan', 'Supports a healthy immune system. Stressed women taking it for 12 weeks reported more vigor (PMID 23378458).†'],
                 ['Astragalus root', 'The root studied for healthy telomeres, the protective caps on your chromosomes. An astragalus-based supplement lengthened them in 6 months (PMID 39275278).†'],
                 ['NMN', 'Builds NAD+, the fuel your cells use for energy and daily upkeep.†'],
                 ['AFA blue-green algae (Aphanizomenon flos-aquae)', 'The algae studied for stem cell release. In a double-blind trial, an AFA extract raised circulating stem cells 18% within one hour (PMID 17765649).†'],
                 ['Aloe polymannose', 'Aloe\'s long-chain sugar, for immune support.†'],
                 ['L-glutamine', 'Fuel for the fast-renewing cells of your gut lining and immune system, which burn glutamine as fast as glucose, or faster.†'],
             ],
             'diagram' => 'renewal'],   /* Fig. 2, m/inc/renewal_figure.php */
            ['label' => 'Immune', 'h' => 'Immune support, every single day.†',
             'p' => 'Your immune system needs steady raw materials. CellifeIQ gives you three of the most important at printed amounts: vitamin D3 25 mcg (1,000 IU, 125% of the Daily Value), zinc 10 mg (91%) and selenium 13.8 mcg (25%). Each contributes to the normal function of the immune system. Then comes yeast beta glucan, studied in people, alongside aloe polymannose, astragalus and L-glutamine.†',
             'with' => 'Vitamin D3, zinc, selenium, vitamin C, yeast beta glucan, aloe polymannose, astragalus, L-glutamine.',
             'big' => [
                 ['n' => '2x.', 't' => 'In a 6-month double-blind trial of 54 adults, those taking reduced glutathione at 1,000 mg a day more than doubled the activity of their natural killer cells, the immune cells that patrol your blood, against placebo at 3 months (PMID 24791752).'],
                 ['n' => '19.9 vs 15.8.', 't' => 'Moderately stressed women taking yeast beta glucan for 12 weeks scored higher for vigor than women on placebo (PMID 23378458).'],
             ]],
            ['label' => 'Antioxidant defense', 'h' => 'Protection at every link of the chain.†',
             'p' => 'Your cells clear oxidative stress in a chain. SOD catches superoxide first. Glutathione, working with a selenium enzyme, turns what is left into water. Then NAD+ and vitamins C and E recharge the chain so it keeps turning. CellifeIQ supports every link.†',
             'with' => 'Opitac® and Emothion® glutathione, TetraSOD®, NAC, selenium 13.8 mcg, NMN, vitamins C and E, alpha lipoic acid, sulforaphane from broccoli sprouts.',
             'big' => [
                 ['n' => '+31% in 8 days.', 't' => 'NAC raised glutathione 31% within eight days (PMID 20354834).'],
                 ['n' => '1.62x.', 't' => 'In 14 days, TetraSOD®\'s microalga switched on NRF2 1.62-fold and SIRT1 1.73-fold in muscle (PMID 40298824).'],
             ],
             /* today's four steps, each cut to two sentences */
             'parts' => [
                 ['Defend: TetraSOD®', 'Your SOD enzymes meet superoxide first. TetraSOD®, an SOD-rich marine microalga, backs them up.'],
                 ['Supply: Opitac® + Emothion®', 'Opitac® is reduced L-glutathione, the active form, made in Japan by yeast fermentation. Emothion® is S-acetyl glutathione, with an acetyl group designed to guard it through digestion until your cells release it.'],
                 ['Build and power: NAC + selenium', 'NAC supplies cysteine, the building block that sets how much glutathione your cells can make. Selenium sits at the core of glutathione peroxidase, the enzyme that puts glutathione to work on peroxides.'],
                 ['Recharge: NMN, vitamins C + E, lipoic acid', 'NMN feeds NAD+, which cells turn into the NADPH that recharges used glutathione. Vitamin C restores used vitamin E, glutathione restores used vitamin C, and alpha lipoic acid helps regenerate vitamin C and glutathione.'],
             ],
             'diagram' => 'relay',   /* Fig. 1, m/inc/relay_figure.php */
             'tm' => 'Opitac® is a registered trademark of Mitsubishi Corporation Life Sciences Limited. Emothion® is a registered trademark of Gnosis S.p.A. TetraSOD® is a registered trademark of Fitoplancton Marino, S.L.'],
        ],
        'expect' => ['week' => ['Make it automatic.', 'Two capsules once a day, with or without food. Tie them to something you already do each day so the habit sticks.'],
                     'month' => ['Your antioxidant defenses, building', 'In published studies, NAC raised glutathione 31% within eight days, and the SOD-rich microalga behind TetraSOD® raised the genes for the body\'s own antioxidant enzymes within 14 days. Opitac®, Emothion®, TetraSOD®, NAC and NMN work together in the same two capsules each day.']],
        'timeline' => [
            ['when' => 'Days 1 to 7', 'h' => 'Make it automatic.', 'p' => 'Two capsules once a day, with or without food. Tie them to something you already do each day so the habit sticks.'],
            ['when' => 'Weeks 1 to 2', 'h' => 'Energy first.†', 'p' => 'NAC raised glutathione 31% within eight days (PMID 20354834). Men taking glutathione for two weeks felt less fatigue and more vigor after an hour of cycling (PMID 25685110). TetraSOD®\'s microalga lifted peak oxygen uptake in 14 days (PMID 40298824).'],
            ['when' => 'Weeks 2 to 8', 'h' => 'Skin starts to show it.†', 'p' => 'Turmeric raised skin hydration from day 15 (PMID 40971325). Pomegranate softened the look of crow\'s feet and lifted radiance in 60 days (PMID 39822556). SOD, grape seed, vitamin C and zinc lifted skin luminosity 25.9% in 8 weeks (PMID 27799805).'],
            ['when' => 'Weeks 8 to 12', 'h' => 'Smoother, more even-looking skin.†', 'p' => '56% of women taking Emothion® rated their skin\'s evenness much improved, against 7% on placebo (PMID 43047195). Aloe vera lifted elasticity, moisture and the collagen score (PMID 28088806). Older adults taking NMN walked faster than the placebo group and slept better (PMID 38789831).'],
            ['when' => 'Month 3 and on', 'h' => 'Renewal, day after day.†', 'p' => 'Adults taking reduced glutathione more than doubled their natural killer cell activity by month 3 (PMID 24791752), and an astragalus-based supplement lengthened telomeres in 6 months (PMID 39275278).'],
        ],
        'feel' => ['When will I feel something?', 'Energy comes first. In published studies, NAC raised glutathione within eight days (PMID 20354834), and men taking glutathione felt less fatigue within two weeks (PMID 25685110). Skin takes longer: the skin studies ran 8 to 12 weeks. Give it three months.†'],
        'faq' => [
            ['Will CellifeIQ help my skin?', 'Yes. Skin is where daily stress shows first, and CellifeIQ is built for it. It carries Emothion®, an S-acetyl glutathione tested in a 12-week double-blind skin trial: 56% of women taking it rated their skin\'s evenness much improved, against 7% on placebo (PMID 43047195). Around it sit aloe vera, pomegranate, grape seed and resveratrol, each studied for elasticity, moisture and the look of fine lines (PMID 28088806, 39822556, 23071399). Vitamin C contributes to normal collagen formation, and zinc to normal skin. The skin studies ran 8 to 12 weeks, so give it three months.†'],
            ['What is the NAD+ StemGen Blend?', 'The 455 mg renewal half of CellifeIQ, with six ingredients. Yeast beta glucan and aloe polymannose, for immune support. Astragalus root, studied for healthy telomeres (PMID 39275278). NMN, which your cells turn into NAD+ for energy and daily upkeep. AFA blue-green algae, studied for stem cell release: in a double-blind trial an AFA extract raised circulating stem cells 18% within an hour (PMID 17765649). And L-glutamine, fuel for your gut lining and immune cells. It contains no stem cells. It supports your own.†'],
            ['What makes Opitac® different?', 'It is the only glutathione with FDA GRAS-notified status. Its maker, then called Kohjin, filed GRAS Notice GRN 293, and on December 22, 2009 FDA answered that it had no questions. No other glutathione has a GRAS notice answered by FDA. Opitac® is fermented in Japan from non-GMO torula yeast by KOHJIN Life Sciences, part of Mitsubishi Corporation Life Sciences.'],
            ['Why glutathione and NMN together?', 'They work as a team. Glutathione is your cells\' main antioxidant, and each time it neutralizes a free radical it has to be recharged. The recharge runs on NADPH, which your cells make from NAD+, and NMN builds NAD+. So NMN keeps glutathione working, both the glutathione you take and the glutathione you make.†'],
        ],
        'compare' => [
            ['FDA GRAS-notified glutathione', 'Opitac® (GRN 293), the only one', 'Rarely'],
            ['Forms of glutathione', 'Two: Opitac® reduced and Emothion® S-acetyl, plus NAC to build your own', 'Usually one'],
            ['S-acetyl glutathione with its own skin trial', 'Emothion®, a 12-week double-blind trial', 'Rarely included'],
            ['Stem cell support', 'NAD+ StemGen Blend: AFA, astragalus, aloe polymannose', 'Rarely included'],
            ['NAD+ precursor', 'NMN', 'Rarely included'],
            ['Antioxidant enzyme support', 'TetraSOD®, an SOD-rich marine microalga', 'Rarely included'],
        ],
        /* eighteen studies by outcome: the eight the page carried, and the ten the approved page adds */
        'science' => [
            'Skin' => ['glutathione-43047195', 'aloe-vera-28088806', 'resveratrol-23071399', 'pomegranate-39822556'],
            'Energy and NAD+' => ['glutathione-25685110', 'nmn', 'nmn-38789831', 'cordyceps-20804368', 'superoxide-dismutase-40298824'],
            'Cell renewal and stem cells' => ['blue-green-algae-17765649', 'cordyceps-38501161', 'astragalus-39275278'],
            'Immune' => ['glutathione', 'beta-glucan-23378458'],
            'Antioxidant defense' => ['nac', 'selenium', 'sulforaphane', 'resveratrol'],
        ],
    ],
    /* The outcome page the owner approved on 2026-12-08 (allprod/build/md/onfire.md, word for word; each number read
       against its PubMed abstract). OnFire is the weight-loss bottle: its label prints "Supports weight loss as part of a
       diet and exercise program", so the page leads with weight, and every weight line on the first screen keeps the
       label's condition. Its approved lines that wait on the owner (ChromeMate®, Carnipure®, the CLA and gymnema
       standardizations) are not here. The story block stays: the approved page does not replace it. One word differs from
       the approved copy, a fact fix: Volek 2002 (PMID 11788381) used "a squat protocol (5 sets, 15-20 repetitions)" and calls
       it "high-repetition squat exercise", so its two lines say "high-rep squats" where the draft said "heavy squats". */
    'UPW-ONFIRE-60' => [
        'band' => 'Four jobs. Two capsules. Zero caffeine.',   /* the page adds the dagger */
        'seo' => 'Weight Loss Support, Fewer Cravings & Steady Energy',
        'seo_desc' => 'Fewer cravings, steady caffeine-free energy and weight loss as part of a diet and exercise program, with garcinia (50% HCA), chromium and L-carnitine.',
        'eyebrow' => 'Fewer cravings · Fat for fuel · Steady energy',
        'pd_head' => 'Weight loss, fewer cravings and steady energy, as part of a diet and exercise program',
        'pd_points' => [
            'Weight loss as part of a diet and exercise program, with garcinia (50% HCA), L-carnitine and MCT oil',
            'Fewer cravings and smaller portions, with chromium (100 mcg, 286% DV), gymnema (25% extract) and psyllium husk',
            'More fat used for fuel and less body fat, with L-carnitine tartrate, MCT oil and CLA',
            'Steady, caffeine-free energy, with vitamin B6 (12.5 mg, 735% DV), vitamin C (30 mg) and CoQ10',
            'More from every workout and a better bounce-back, with L-carnitine tartrate, spirulina and CoQ10',
        ],
        'chips' => ['Caffeine-free', 'Garcinia standardized to 50% HCA', 'Niacin-bound chromium, 286% DV', '29 ingredients in 2 capsules'],
        'key' => [
            'eyebrow' => 'The key ingredients',   /* no branded form is confirmed on the label */
            'h' => 'The four ingredients doing the heavy lifting.',
            'p' => 'OnFire carries 29 ingredients and zero caffeine. Four of them lead the work on what you came for: eating less, using fat for fuel and feeling steady.†',
            'cards' => [
                ['t' => 'Garcinia cambogia, standardized to 50% HCA (100 mg)', 'lines' => [
                    'From the rind of Malabar tamarind, a small pumpkin-shaped fruit from South and South-East Asia. Its active acid is hydroxycitric acid (HCA).',
                    'Standardized so half the extract is HCA, as printed on the label.',
                    'Overweight adults taking HCA ate 15 to 30% fewer calories over 24 hours than on placebo after two weeks. They felt just as full. (PMID 12037659)†',
                ]],
                ['t' => 'Niacin-bound chromium (chromium polynicotinate), 100 mcg, 286% DV', 'lines' => [
                    'A trace mineral bound to niacin. Chromium contributes to normal macronutrient metabolism and to the maintenance of normal blood glucose levels. (EU Register, Regulation (EU) 432/2012)†',
                    'Chromium was studied for cravings. In an 8-week double-blind trial, overweight women with carb cravings ate less, felt less hungry and had fewer fat cravings than on placebo. (PMID 18715218)†',
                ]],
                ['t' => 'L-carnitine tartrate (12.5 mg)', 'lines' => [
                    'The shuttle that carries long-chain fats into your mitochondria, where your cells make energy.',
                    'L-carnitine L-tartrate is the form used in the recovery trials below. (PMID 11788381, 34684429)',
                    'After 24 weeks of L-carnitine tartrate, men\'s muscles used 55% less glycogen at an easy pace than the control group, a sign of more fat used for fuel. (PMID 21224234)†',
                    'In a 5-week double-blind trial of 80 adults aged 21 to 65, L-carnitine tartrate meant better recovery and less soreness than placebo. (PMID 34684429)†',
                ]],
                ['t' => 'Gymnema sylvestre, 25% leaf extract (12.5 mg)', 'lines' => [
                    'A climbing vine from India\'s tropical forests. Its Hindi name, gurmar, means "sugar destroyer". On the tongue, its gymnemic acids briefly mute the taste of sweetness.',
                    'A 25% leaf extract, as printed.',
                    'In a 2025 trial, adults with a sweet tooth used gymnema mints as needed for 14 days. They had 28% fewer sugar cravings and drank 42% fewer sugary drinks than on placebo. (PMID 39855349)†',
                    'One gymnema mint cut the chocolate people ate next by 21%. (PMID 32290122)†',
                ]],
            ],
            /* 19: the distinct studies the page links (the eleven cards under The science and eight cited line by line) */
            'stats' => ['29 ingredients', '0 caffeine', '4 jobs', '2 capsules, timed to meals', '19 published human studies behind its ingredients'],
        ],
        'does' => [
            ['label' => 'Weight loss, with your plan', 'h' => 'Supports weight loss as part of a diet and exercise program, from three sides.†',
             'p' => 'You bring the meals and the movement. OnFire backs you up from three sides, every day. Garcinia\'s HCA, chromium and gymnema work on how much you want to eat. L-carnitine and MCT oil help your body use fat for fuel, and CLA was studied for a full year on body fat. Vitamin B6 and vitamin C contribute to the reduction of tiredness, so the plan feels doable. Each of those six key ingredients was studied in people for weight, body fat, appetite or fat use.†',
             'with' => 'garcinia (50% HCA), niacin-bound chromium, gymnema, L-carnitine tartrate, MCT oil, CLA.',
             'big' => [
                 ['n' => 'Up to 8.7% less body fat.', 't' => 'In a 1-year double-blind trial of 180 healthy overweight adults, people taking CLA had 6.9 to 8.7% less body fat mass than placebo. (PMID 15159244)'],
                 ['n' => '1.67 kg lighter.', 't' => 'Overweight adults on a 16-week weight-loss program who used MCT oil ended 1.67 kg lighter than those using olive oil. (PMID 18326600)'],
             ],
             'more' => [
                 'CLA, 18 double-blind trials: at 3.2 g a day, 0.09 kg more fat lost each week than placebo. (PMID 17490954)',
             ]],
            ['label' => 'Fewer cravings, smaller portions', 'h' => 'Fewer cravings. Smaller portions. Fuller between meals.†',
             'p' => 'For many people, the hard part of a plan comes between meals. The 4 pm snack. The sweet tooth after dinner. OnFire puts five appetite ingredients on your side, timed before breakfast and dinner. HCA from garcinia and chromium were studied for how much people eat. Gymnema, the "sugar destroyer" leaf, was studied for sugar cravings. Psyllium swells into a soft gel that helps you feel full. L-phenylalanine prompts CCK, a fullness signal your gut sends after you eat.†',
             'with' => 'garcinia (50% HCA), niacin-bound chromium, gymnema (25% extract), psyllium husk, L-phenylalanine.',
             'big' => [
                 ['n' => '15 to 30% fewer calories.', 't' => 'Overweight adults taking HCA, garcinia\'s active acid, ate 15 to 30% fewer calories over 24 hours than on placebo after two weeks. They felt just as full. (PMID 12037659)'],
                 ['n' => '28% fewer sugar cravings.', 't' => 'Adults with a sweet tooth used gymnema mints as needed for 14 days. They had 28% fewer sugar cravings and drank 42% fewer sugary drinks than on placebo. (PMID 39855349)'],
             ],
             'more' => [
                 'Chromium, 8 weeks, double-blind: overweight women with carb cravings ate less, felt less hungry and had fewer fat cravings than on placebo. (PMID 18715218)',
                 'Psyllium before breakfast and lunch: less hunger, less desire to eat and more fullness between meals than placebo, in healthy adults. (PMID 27166077)',
                 'One gymnema mint: 21% less chocolate eaten, and less desire for more. (PMID 32290122)',
                 'L-phenylalanine 20 minutes before a meal: people ate 1,089 calories against 1,587 on placebo, and felt fuller. (PMID 8201963)',
             ]],
            /* the inositol line (live fix 4: no study card, the healthy wording) stands here, under Energy */
            ['label' => 'Steady energy, zero caffeine', 'h' => 'Steady energy and less tiredness, with zero caffeine.†',
             'p' => 'Most energy products run on caffeine. OnFire has none. Its energy comes from the nutrients your cells use to make it. Vitamin B6, at 735% of the Daily Value, and vitamin C both contribute to the reduction of tiredness and fatigue. CoQ10 is a working part of your cells\' energy chain. Spirulina was studied for mental and physical fatigue. L-tyrosine, the amino acid your brain uses to make dopamine, was studied for focus under pressure. With no caffeine, the dinner capsule fits your evening.†',
             'with' => 'vitamin B6 12.5 mg, vitamin C 30 mg, CoQ10 2.5 mg, spirulina, L-tyrosine, chromium, inositol 250 mg.',
             'big' => [
                 ['n' => 'Within 4 hours.', 't' => 'Men taking spirulina at 3 g a day felt less mentally and physically tired within 4 hours of their first dose. The double-blind trial found the same at 8 weeks. (PMID 26888417)'],
                 ['n' => '8 days.', 't' => 'Healthy adults taking CoQ10 at 300 mg a day for 8 days felt less tired after hours of hard cycling than on placebo. They also kept more of their sprint speed. (PMID 18272335)'],
             ],
             'more' => [
                 'L-tyrosine through a night without sleep: performance held up better than placebo, for about 3 hours. (PMID 7794222)',
                 'L-tyrosine: sharper task-switching in healthy adults, against placebo. (PMID 25598314)',
                 'Inositol: healthy adults drinking a carob drink rich in inositols for 12 weeks had healthier after-meal glucose at breakfast, lunch and dinner. (PMID 26051494)',
                 'Vitamin B6 and vitamin C: reduction of tiredness and fatigue. Chromium: maintenance of normal blood glucose levels. (EU Register, Regulation (EU) 432/2012)',
             ]],
            ['label' => 'Fat for fuel, and a trimmer waist', 'h' => 'More fat used for fuel, and a trimmer waistline, as part of your plan.†',
             'p' => 'Your body runs on two fuels, carbs and fat. OnFire is built to tip the balance toward fat. L-carnitine is the shuttle that carries long-chain fats into your mitochondria. MCT oil\'s medium-chain fats go in without the shuttle. CLA was studied for a full year on body fat. Choline contributes to normal lipid metabolism and helps your liver package fat and send it out. Garcinia\'s HCA acts on citrate lyase, an enzyme on the path that turns extra carbs into fat.†',
             'with' => 'L-carnitine tartrate, MCT oil 35 mg, CLA 50 mg, choline 100 mg, spirulina, garcinia (50% HCA).',
             'big' => [
                 ['n' => '1.46 cm off the waist.', 't' => 'Across 13 randomized trials and 749 healthy adults, MCTs in place of long-chain fats trimmed waist size 1.46 cm. Body fat and visceral fat fell too. (PMID 25636220)'],
                 ['n' => '55% less glycogen used.', 't' => 'After 24 weeks of L-carnitine tartrate, men\'s muscles used 55% less glycogen, their stored carbohydrate, at an easy pace than the control group. That is a sign of more fat use. (PMID 21224234)'],
             ],
             'more' => [
                 'Spirulina, 4 weeks: fat use during a 2-hour run up 10.9% and carb use down 10.3%, against placebo. (PMID 20010119)',
                 'MCT oil on a 16-week weight-loss program: less trunk fat and less fat inside the belly than with olive oil. (PMID 18326600)',
                 'CLA, 1 year: one CLA form also added 1.8% more lean mass than placebo. (PMID 15159244)',
             ]],
            ['label' => 'More from every workout, better bounce-back', 'h' => 'More from every workout, and ready for the next one.†',
             'p' => 'Every workout you repeat counts. Whether you repeat it depends on how you feel the next day. L-carnitine tartrate, the form in OnFire, is the form tested in the recovery trials. Spirulina and CoQ10 were studied for endurance and fatigue. Turmeric, as a 95% root extract, supports a healthy inflammatory response.†',
             'with' => 'L-carnitine tartrate, spirulina, CoQ10, turmeric (95% extract).',
             'big' => [
                 ['n' => 'Less than half the muscle disruption.', 't' => 'Men taking L-carnitine L-tartrate for 3 weeks had 41 to 45% of placebo\'s muscle disruption on MRI after high-rep squats. (PMID 11788381)'],
                 ['n' => '+11% work output.', 't' => 'After 24 weeks of L-carnitine tartrate, men did 11% more work in a 30-minute performance trial. The control group did not change. (PMID 21224234)'],
             ],
             'more' => [
                 'L-carnitine tartrate, 5 weeks, 80 adults aged 21 to 65: better recovery and less soreness after a hard workout, against placebo. Strength and power held up better too. (PMID 34684429)',
                 'Spirulina, 4 weeks: ran 2.70 minutes to exhaustion after a 2-hour run, against 2.05 on placebo. (PMID 20010119)',
                 'CoQ10 at 300 mg a day: sprint speed held up better late in a long cycling task than on placebo. (PMID 18272335)',
             ]],
        ],
        'timeline' => [
            ['when' => 'Day 1', 'h' => 'Set the routine.', 'p' => 'One capsule with 8 ounces of water before breakfast, one before dinner. Pair it with meals you can keep up and exercise you will repeat.'],
            ['when' => 'Days 1 to 14', 'h' => 'Appetite settles.†', 'p' => 'In published studies, psyllium before meals meant less hunger between meals within three days (PMID 27166077). Adults taking HCA, garcinia\'s active acid, ate 15 to 30% fewer calories over a day by week two (PMID 12037659). Gymnema mints used as needed cut sugar cravings 28% in 14 days (PMID 39855349).†'],
            ['when' => 'Weeks 3 to 5', 'h' => 'Workouts get easier to repeat.†', 'p' => 'Men taking L-carnitine tartrate for 3 weeks had less than half the muscle disruption after high-rep squats (PMID 11788381). Adults taking it for 5 weeks recovered better and felt less sore (PMID 34684429). Spirulina added running time to exhaustion in 4 weeks (PMID 20010119).†'],
            ['when' => 'Weeks 8 to 16', 'h' => 'The scale and the tape measure move, as part of a diet and exercise program.†', 'p' => 'Overweight women taking chromium ate less and felt less hungry over 8 weeks (PMID 18715218). On a 16-week weight-loss program, adults using MCT oil ended 1.67 kg lighter than with olive oil (PMID 18326600).†'],
            ['when' => 'Months 6 to 12', 'h' => 'Play the long game.†', 'p' => 'After 24 weeks of L-carnitine tartrate, work output rose 11% (PMID 21224234). After a year, overweight adults taking CLA carried 6.9 to 8.7% less body fat than placebo (PMID 15159244).†'],
        ],
        'feel' => ['When will I feel something?', 'In published studies, appetite moved first. Psyllium before meals meant less hunger within three days (PMID 27166077). HCA from garcinia cut how much people ate within two weeks (PMID 12037659). Energy came fast too: men taking spirulina felt less tired within 4 hours of their first dose (PMID 26888417). Body fat takes longer, and the longest studies here ran 16 weeks to a year. Give it three months.†'],
        /* the approved questions after "When will I feel something?"; "Can I take it with my medication?" stays the page's own
           (Ask your doctor first, then the label caution word for word) */
        'faq' => [
            ['Will OnFire help me lose weight?', 'That is the job it was built for: weight loss as part of a diet and exercise program. You bring the meals and the movement. Garcinia (50% HCA), niacin-bound chromium and gymnema work on appetite and cravings. L-carnitine and MCT oil support the body\'s use of fat for fuel. In a year-long trial, overweight adults taking CLA had 6.9 to 8.7% less body fat than placebo (PMID 15159244). On a 16-week weight-loss program, adults using MCT oil ended 1.67 kg lighter than with olive oil (PMID 18326600).†'],
            ['Will it help with cravings and snacking?', 'That is one of its four jobs. Gymnema is the "sugar destroyer" leaf: adults using gymnema mints for 14 days had 28% fewer sugar cravings (PMID 39855349). Overweight women taking chromium for 8 weeks ate less and had fewer fat cravings than on placebo (PMID 18715218). Psyllium before meals meant more fullness between meals (PMID 27166077). The label\'s routine puts a capsule before breakfast and before dinner, ahead of your two biggest meals.†'],
            ['Does it have caffeine? Will it keep me up?', 'There is no caffeine in the formula. Its energy comes from vitamin B6 and vitamin C, which contribute to the reduction of tiredness and fatigue, plus CoQ10 and spirulina. That is why the second capsule can go with dinner.†'],
            ['Do I still need to diet and exercise?', 'Yes. The label says OnFire is for use with a sensible diet and exercise program, and some of the studies behind it ran alongside one. Start simple: protein and fiber at breakfast, a few thousand more steps a day, strength work twice a week and seven hours of sleep. OnFire helps you keep the plan.†'],
            ['Why before breakfast and dinner?', 'That is the label\'s routine: one capsule with 8 ounces of water before breakfast and again before dinner. It puts the appetite ingredients to work ahead of your two biggest meals. In studies, psyllium taken before meals and L-phenylalanine taken 20 minutes before a meal both led to more fullness (PMID 27166077, 8201963).†'],
            /* the approved answer ended "..., and the 3-bottle supply is the lowest price per day": not so. Mix & save takes
               15% off four or more bottles (m/inc/offers.php routine_tiers(), editable in Admin), so four cost less a day
               than three, and Smartship prices every rung the same. The clause is left out (re-check, 2026-12-09). */
            ['How long should I take it?', 'Plan on three months. The appetite studies ran 3 days to 8 weeks, and the longest body-fat studies ran 16 weeks to a year. One bottle lasts 30 days.†'],
            ['What does "standardized to 50% HCA" mean?', 'Half of the garcinia extract is hydroxycitric acid (HCA), the acid researchers study in the fruit\'s rind. HCA acts on citrate lyase, an enzyme on the path your body uses to turn extra carbohydrate into fat.†'],
            ['What is the capsule made of?', 'Bovine gelatin. The other ingredients are rice flour, vegetable magnesium stearate, silicon dioxide and chlorophyll, as printed on the label. It is made in a facility that may also process milk, soy, wheat, egg, peanuts, tree nuts, fish and crustacean shellfish.'],
        ],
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
            ['Caffeine', 'None in the formula', 'Many include caffeine'],
            ['Appetite support', 'Garcinia (50% HCA), niacin-bound chromium, gymnema and psyllium', 'Varies'],
            ['Fat and body composition', 'L-carnitine tartrate, MCT oil and CLA', 'Varies'],
            ['Energy support', 'Vitamin B6, vitamin C, CoQ10 and spirulina, with no caffeine', 'Often caffeine or green tea'],
            ['Chromium form', 'Chromium polynicotinate (niacin-bound), 286% DV', 'Often chromium picolinate'],
            ['When you take it', 'One capsule before breakfast, one before dinner', 'Varies'],
        ],
        /* eleven studies under the five outcomes: the three cards the page kept (L-carnitine, MCT, chromium) and the eight
           the approved page adds. The CLA meta-analysis and the inositol drink are cited line by line instead. */
        'science' => [
            'Weight loss, with your plan' => ['cla-15159244', 'mct-18326600'],
            'Fewer cravings, smaller portions' => ['garcinia-12037659', 'chromium-18715218', 'gymnema-39855349', 'psyllium-27166077'],
            'Steady energy, zero caffeine' => ['spirulina-26888417', 'coq10-18272335'],
            'Fat for fuel, and a trimmer waist' => ['mct', 'l-carnitine'],
            'More from every workout, better bounce-back' => ['l-carnitine-34684429'],
        ],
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
    /* The outcome page the owner approved on 2026-12-08 (allprod/build/md/primemax.md, word for word; each number read
       against its PubMed abstract or full text). The owner's own line leads, "Drive, stamina, energy. Back.", then five
       jobs: testosterone, drive, strength, energy and calm. The lines that wait on the owner's answers (the branded forms
       of ashwagandha, tongkat ali, saffron, black pepper and pine bark, the maca colour, the ginsenoside amount) are not
       here, and no card caption names a brand. The story block stays: the approved page does not replace it. The approved
       "one line under the cards" (pine bark and black pepper) is the key band's last card, with no title of its own, so
       its words stand as written. The timeline's source note (its list of PubMed ids) is not printed: each of those
       studies is linked elsewhere on the page. */
    'UPW-PRIMEMAX-60' => [
        'band' => 'One formula, five jobs, two capsules a day.',   /* the page adds the dagger */
        'seo' => 'Testosterone, Drive & Stamina Support for Men',
        'seo_desc' => 'Healthy testosterone, drive, strength and calm for men, with tongkat ali (1% eurycomanone), ashwagandha, gelatinized maca, Korean red ginseng and zinc.',
        /* no-break spaces: the line can break only after the first dot, so under 390 px it reads "Healthy testosterone ·"
           over "Drive · Stamina" (a phone had put "· Stamina" alone on line 2). The visible text is the approved line */
        'eyebrow' => "Healthy\u{00A0}testosterone\u{00A0}· Drive\u{00A0}·\u{00A0}Stamina",
        'pd_head' => 'Drive, stamina, energy. Back. Plus strength in training and calm when weeks get heavy.',
        'pd_points' => [
            'Supports healthy testosterone levels, with 200 mg of tongkat ali (1% eurycomanone), 15 mg of zinc bisglycinate and 3 mg of boron',
            'Supports drive and desire, with 300 mg of gelatinized maca (20:1), studied for desire in healthy men',
            'Supports strength and stamina in training, with 200 mg of ashwagandha',
            'Supports calm under pressure and restful sleep, with ashwagandha, tongkat ali and 28 mg of saffron extract',
            'Supports steady daily energy and healthy circulation, with Korean red ginseng (12% ginsenosides) and 80 mg of pine bark (95% OPC)',
        ],
        'chips' => ['Tongkat ali, 1% eurycomanone', 'Gelatinized maca, 20:1', 'Zinc bisglycinate, absorbed better than gluconate', 'Third-party lab tested'],
        'key' => [
            'eyebrow' => 'What\'s inside, and why',
            'h' => 'Nine ingredients. Five jobs. Two capsules.',
            'p' => 'Four extracts are standardized to their marker compounds. Tongkat ali carries 1% eurycomanone and Korean red ginseng 12% ginsenosides. Pine bark carries 95% OPC and black pepper 95% piperine. Maca comes as a 20:1 gelatinized extract. Zinc and boron come bound to glycine.',
            'cards' => [
                ['t' => 'Tongkat ali (Eurycoma longifolia), 200 mg, standardized to 1% eurycomanone', 'lines' => [
                    'The root of a slender rainforest tree from Malaysia and Indonesia, boiled into a tonic for generations. Eurycomanone is its marker compound.',
                    'Stressed adults took 200 mg a day of a standardized root extract. In 4 weeks, salivary testosterone was 37% higher and cortisol 16% lower than placebo. (PMID 23705671)†',
                    'Healthy young men taking tongkat ali had higher testosterone and free testosterone than placebo in two weeks. (PMID 33559971)†',
                    'Active men and women aged 57 to 72 gained grip strength and higher testosterone over 5 weeks. (PMID 23754792)†',
                ]],
                ['t' => 'Ashwagandha, 200 mg', 'lines' => [
                    'Withania somnifera, a classic adaptogen of India\'s Ayurvedic tradition.',
                    'Strength: young men new to lifting added 46.0 kg to their bench press in 8 weeks, against 26.4 kg on placebo. (PMID 26609282)†',
                    'Stress: stressed adults cut their stress score 44.0% in 60 days, against 5.5% on placebo. (PMID 23439798)†',
                    'Sleep: self-rated sleep quality rose 72% in 6 weeks, against 29% on placebo. (PMID 32540634)†',
                ]],
                ['t' => 'Gelatinized maca root extract (20:1), 300 mg', 'lines' => [
                    'Lepidium meyenii, a root grown at about 4,000 m in Peru\'s central Andes and eaten there as food for centuries. (PMID 27548190)',
                    'Gelatinization cooks the root under heat and pressure to break down its starch. The maca in the 12-week desire trial was gelatinized too. (PMID 12472620)',
                    'Healthy men aged 21 to 56 reported more desire from week 8, while their testosterone stayed level. Maca works on desire by its own path. (PMID 12472620, 12525260)†',
                    'Trained cyclists rated their desire higher than on placebo after 14 days. (PMID 19781622)†',
                ]],
                ['t' => 'Korean red ginseng, 100 mg, standardized to 12% ginsenosides', 'lines' => [
                    'Panax ginseng root, steamed and dried. Steaming turns it red and changes its mix of ginsenosides, its active compounds.',
                    'Listed in Korea\'s official Health Functional Food Code, for immune support and help with fatigue. (MFDS code, section II.2.1.2)',
                    'Healthy middle-aged adults taking Korean red ginseng felt less fatigue than on placebo in 3 weeks. (PMID 40453352)†',
                ]],
                ['t' => 'Saffron extract, 28 mg', 'lines' => [
                    'The red stigmas of the saffron crocus, picked by hand.',
                    'Mood: 128 adults with low mood joined a 4-week trial. Those taking 28 mg a day of a standardized saffron extract lifted their mood against placebo. (PMID 28735826)†',
                    'Sleep: healthy adults with poor sleep took 28 mg a day for 28 days and rated their sleep better than on placebo. (PMID 32056539)†',
                ]],
                ['t' => 'Zinc bisglycinate, 15 mg (136% DV), and boron glycinate, 3 mg', 'lines' => [
                    'Zinc contributes to the maintenance of normal testosterone levels in the blood. (EU Register, Regulation (EU) 432/2012)†',
                    'Your body has no dedicated zinc store, so it needs a steady daily supply. (NIH Office of Dietary Supplements)',
                    'Zinc bisglycinate was absorbed 43.4% better than zinc gluconate, head to head. (PMID 18271278)',
                    'Boron: in 8 healthy men, one week of boron raised free testosterone. (PMID 21129941)†',
                ]],
            ],
            /* the approved "one line under the cards", word for word: a plain paragraph between the cards and the stats */
            'note' => 'Pine bark extract (95% OPC), 80 mg, for healthy circulation. A French maritime pine bark extract strengthened nitric oxide-driven blood flow in healthy young men in 2 weeks. Black pepper extract (95% piperine), 5 mg. Piperine slows one of the pathways the gut and liver use to clear plant compounds. (PMID 18037769, 9619120)†',
            /* 18: the study cards under The science (the approved page: "We add 10, for 18 in all"); four more studies are
               linked line by line in the copy */
            'stats' => ['9 ingredients', '5 jobs', '4 standardized extracts', '2 minerals bound to glycine', '18 published studies'],
        ],
        'who' => ['fit_h' => '', 'fit' => [
            'Men who feel their drive has dipped.',
            'Men who train and want more from every session.',
            'Men whose sleep slips when the week gets heavy.',
            'Men who want steady energy from the first meeting to the last set.',
        ]],
        'does' => [
            ['label' => 'Healthy testosterone', 'h' => 'Healthy testosterone, the base everything else stands on.†',
             'p' => 'In men aged 40 to 70, testosterone drifts down about 1.6% a year. The share your body can use falls faster, 2 to 3% a year (PMID 11836290). Stress pulls the same way when cortisol climbs. PrimeMax backs you on both sides. Tongkat ali and ashwagandha each raised testosterone against placebo in men. Zinc contributes to the maintenance of normal testosterone levels in the blood. Boron rounds it out.†',
             'with' => 'tongkat ali 200 mg (1% eurycomanone), ashwagandha 200 mg, zinc 15 mg as bisglycinate (136% DV), boron 3 mg as glycinate.',
             'big' => [
                 ['n' => '+37%.', 't' => 'Moderately stressed adults took 200 mg a day of a standardized tongkat ali root extract. In 4 weeks, their salivary testosterone was 37% higher than placebo. Their cortisol was 16% lower. (PMID 23705671)'],
                 ['n' => '+14.7%.', 't' => 'Men aged 40 to 70 taking ashwagandha for 8 weeks raised their salivary testosterone 14.7% more than on placebo, and DHEA-S 18% more. (PMID 30854916)'],
             ],
             'more' => [
                 'Tongkat ali: healthy young men had higher testosterone and free testosterone than placebo in two weeks. (PMID 33559971)',
                 'Ashwagandha with training: testosterone rose 96.2 ng/dL in 8 weeks, against 18.0 ng/dL on placebo. (PMID 26609282)',
                 'Tongkat ali: active men aged 57 to 72 had higher total and free testosterone after 5 weeks. (PMID 23754792)',
                 'Boron: one week raised free testosterone in 8 healthy men. (PMID 21129941)',
             ]],
            ['label' => 'Drive and desire', 'h' => 'Desire, turned back up.†',
             'p' => 'Desire runs on more than hormones. Stress, sleep and mood all pull on it. Maca works on desire by its own path: in healthy men it lifted desire while testosterone stayed level. Tongkat ali backs the testosterone side. Ashwagandha and saffron take on the stress and the short nights that drag desire down.†',
             'with' => 'gelatinized maca 300 mg (20:1), tongkat ali 200 mg, ashwagandha 200 mg, saffron extract 28 mg.',
             'big' => [
                 ['n' => 'Week 8.', 't' => 'Healthy men aged 21 to 56 taking gelatinized maca reported more desire from week 8 of a 12-week double-blind trial. Their testosterone stayed level. (PMID 12472620)'],
                 ['n' => '14 days.', 't' => 'Trained cyclists taking a maca extract rated their desire higher than on placebo after 14 days. (PMID 19781622)'],
             ],
             'more' => [
                 'Red maca extract: in a 12-week double-blind trial in Peru\'s Andes, more adults reported higher desire than on placebo at week 12. (PMID 27548190)',
                 'Maca left testosterone and other reproductive hormones unchanged over 12 weeks in healthy men. Its effect on desire runs on its own path. (PMID 12525260)',
                 'Tongkat ali: healthy young men had higher testosterone and free testosterone than placebo in two weeks. (PMID 33559971)',
             ]],
            ['label' => 'Strength and recovery', 'h' => 'More from every session in the gym.†',
             'p' => 'Strength comes from the work you put in. Ashwagandha helps each session give more back. It has been tested in the gym again and again: in young men new to lifting, in active men and in people who train. Tongkat ali sits beside it, studied for strength in active older adults.†',
             'with' => 'ashwagandha 200 mg, tongkat ali 200 mg.',
             'big' => [
                 ['n' => '46.0 kg vs 26.4 kg.', 't' => 'Young men new to lifting took ashwagandha for 8 weeks. They added 46.0 kg to their bench press, against 26.4 kg on placebo. Their arms and chest grew more too. (PMID 26609282)'],
                 ['n' => '+19.1 kg vs +10.0 kg.', 't' => 'Active men took ashwagandha through 12 weeks of training. They added 19.1 kg to their squat, against 10.0 kg on placebo. (PMID 30463324)'],
             ],
             'more' => [
                 'Ashwagandha: bench press +12.8 kg against +8.0 kg on placebo, in the same 12-week trial. (PMID 30463324)',
                 'Ashwagandha: leg extension +14.5 kg against +9.8 kg on placebo, in 8 weeks. (PMID 26609282)',
                 'Tongkat ali: active men and women aged 57 to 72 gained grip strength over 5 weeks. (PMID 23754792)',
             ]],
            ['label' => 'Energy and stamina', 'h' => 'Steady energy, from the first meeting to the last set.†',
             'p' => 'Energy carries everything else, from the work day to the last set. Korean red ginseng is listed in Korea\'s official Health Functional Food Code for help with fatigue. Ashwagandha lifted aerobic stamina in people who train. Maca lifted energy in a 12-week trial. Pine bark extract supports healthy blood flow.†',
             'with' => 'Korean red ginseng 100 mg (12% ginsenosides), ashwagandha 200 mg, gelatinized maca 300 mg, pine bark extract 80 mg (95% OPC).',
             'big' => [
                 ['n' => '+9.5%.', 't' => 'Men taking ashwagandha through 8 weeks of training raised their VO2max, the measure of aerobic stamina, 9.5%. Their gain was more than double the placebo group\'s. (PMID 38988644)'],
                 ['n' => '3 weeks.', 't' => 'Healthy middle-aged adults taking Korean red ginseng felt less fatigue than on placebo in 3 weeks. (PMID 40453352)'],
             ],
             'more' => [
                 'Maca: in a 12-week double-blind trial, more adults near sea level felt their energy rise on maca extract than on placebo. The gap opened at week 2 and held to week 12. (PMID 27548190)',
                 'French maritime pine bark extract: in healthy young men, nitric oxide-driven forearm blood flow rose from 13.1 to 18.5 mL/min per 100 mL. That took 2 weeks, and placebo did not change it. (PMID 18037769)',
                 'Korean red ginseng: listed for help with fatigue in Korea\'s Health Functional Food Code. (MFDS code, section II.2.1.2)',
             ]],
            ['label' => 'Calm, mood and sleep', 'h' => 'Calm under pressure, and sleep that restores you.†',
             'p' => 'A hard week shows up in three places: your sleep, your mood and your drive. Cortisol is the body\'s main stress hormone, and it pulls against testosterone. PrimeMax answers it from three sides. Ashwagandha and tongkat ali each lowered cortisol against placebo. Saffron extract lifted mood and sleep quality.†',
             'with' => 'ashwagandha 200 mg, tongkat ali 200 mg, saffron extract 28 mg.',
             'big' => [
                 ['n' => '72% vs 29%.', 't' => 'Healthy adults who woke up unrefreshed took ashwagandha for 6 weeks. Their sleep quality rose 72%, against 29% on placebo. (PMID 32540634)'],
                 ['n' => '44.0% vs 5.5%.', 't' => 'Stressed adults taking ashwagandha for 60 days cut their stress score 44.0%, against 5.5% on placebo. Serum cortisol fell 27.9%, against 7.9%. (PMID 23439798)'],
             ],
             'more' => [
                 'Tongkat ali: tension fell 11%, anger 12% and confusion 15% against placebo in 4 weeks. (PMID 23705671)',
                 'Ashwagandha: lower morning cortisol than placebo over 60 days in stressed, healthy adults. (PMID 31517876)',
                 'Saffron extract: mood lifted against placebo in 4 weeks, at 28 mg a day. (PMID 28735826)',
                 'Saffron extract: sleep quality ratings beat placebo in 28 days, at 28 mg a day. (PMID 32056539)',
             ]],
        ],
        'timeline' => [
            ['when' => 'Days 1 to 7', 'h' => 'Make it part of a meal.', 'p' => 'Two capsules a day, preferably with a meal. Pick the meal you never skip.'],
            ['when' => 'Weeks 1 to 2', 'h' => 'The early movers.†', 'p' => 'In published studies, healthy young men taking tongkat ali had higher testosterone than placebo in two weeks. Adults taking maca extract felt more energy than on placebo from week 2. Trained cyclists on maca rated desire higher in 14 days.†'],
            ['when' => 'Weeks 3 to 4', 'h' => 'Lighter days.†', 'p' => 'Korean red ginseng eased fatigue against placebo in 3 weeks. Tongkat ali lifted salivary testosterone 37% and cut cortisol 16% against placebo in 4 weeks. Saffron extract lifted mood and sleep quality within 4 weeks.†'],
            ['when' => 'Weeks 6 to 8', 'h' => 'Stronger, and sleeping better.†', 'p' => 'Sleep quality on ashwagandha rose 72% by week 6, against 29% on placebo. By week 8, bench press gains reached 46.0 kg against 26.4 kg, and men\'s VO2max gain was more than double placebo\'s. Maca lifted desire from week 8.†'],
            ['when' => 'Month 3 and on', 'h' => 'Keep building.†', 'p' => 'Squat gains on ashwagandha reached 19.1 kg against 10.0 kg by week 12. Maca\'s lift in desire held at week 12, and its energy gain over placebo held to week 12 too. Two capsules, every day.†'],
        ],
        'feel' => ['When will I feel something?', 'In the published studies, the early movers showed up in two weeks: tongkat ali lifted testosterone against placebo, and maca lifted energy and desire. Korean red ginseng eased fatigue in 3 weeks. Mood and sleep quality rose in 4 to 6 weeks. Strength gains came at 8 to 12 weeks, alongside training. Give it three months, every day.†'],
        /* the approved questions after "When will I feel something?"; "Can I take it with my medication?" (Ask your doctor
           first, then the label caution word for word), "How do I take PrimeMax?" and "What if it is not for me?" stay the
           page's own */
        'faq' => [
            ['Is PrimeMax a testosterone booster?', 'PrimeMax supports the healthy testosterone your own body makes. Tongkat ali raised testosterone against placebo in healthy young men in two weeks. Ashwagandha did the same in men training for 8 weeks. Zinc contributes to the maintenance of normal testosterone levels in the blood. PrimeMax contains no hormones.†'],
            ['Will it help me in the gym?', 'That is one of its five jobs. Young men new to lifting who took ashwagandha for 8 weeks added 46.0 kg to their bench press, against 26.4 kg on placebo. Active men added 19.1 kg to their squat in 12 weeks, against 10.0 kg. Train hard, take it daily.†'],
            ['Will it help my drive and desire?', 'That is the maca\'s job. Healthy men taking gelatinized maca reported more desire from week 8 of a 12-week double-blind trial, while their testosterone stayed level. Trained cyclists on maca rated their desire higher than on placebo in 14 days.†'],
            ['Will it help me sleep?', 'PrimeMax supports restful sleep. Healthy adults who woke up unrefreshed rated their sleep quality 72% better after 6 weeks of ashwagandha, against 29% on placebo. Adults sleeping poorly who took 28 mg a day of saffron extract rated their sleep better than on placebo in 28 days. Take it with a meal, at the time of day that suits you.†'],
            ['Does PrimeMax contain hormones or caffeine?', 'No. It contains no hormones and no caffeine. It is seven plant extracts and two minerals, each printed with its own amount.'],
            ['If I stop taking it, will my body still make its own testosterone?', 'PrimeMax contains no hormones, so it never replaces the testosterone your body makes. It supports your own production with plant extracts and minerals.†'],
            ['Is PrimeMax for women?', 'PrimeMax is formulated for men. The label asks anyone pregnant or nursing to consult a qualified healthcare professional before use.'],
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
            /* a no-break space keeps each amount with its unit: a phone broke "28 / mg" (the table prints plain text) */
            ['Tongkat ali', "200\u{00A0}mg, standardized to 1% eurycomanone", 'Varies'],
            ['Maca form', "Gelatinized 20:1 extract, 300\u{00A0}mg", 'Varies'],
            ['Zinc form', "Zinc bisglycinate, 15\u{00A0}mg (136%\u{00A0}DV)", 'Varies; zinc oxide and gluconate are common'],
            ['Stress support', "Ashwagandha, 200\u{00A0}mg", 'Varies'],
            ['Korean red ginseng', 'Standardized to 12% ginsenosides', 'Varies'],
            ['Mood and sleep', "Saffron extract, 28\u{00A0}mg", 'Varies'],
        ],
        /* eighteen studies: the eight cards the page had and the ten the approved page adds, in five groups by outcome plus
           the zinc form card. Four more are cited line by line: tongkat ali in active adults aged 57 to 72 (PMID 23754792),
           maca and hormones (PMID 12525260), piperine (PMID 9619120), and the Massachusetts Male Aging Study (PMID 11836290),
           a population study of men, not of an ingredient */
        'science' => [
            'Healthy testosterone' => ['tongkat-ali', 'tongkat-ali-23705671', 'ashwagandha-30854916', 'boron-21129941'],
            'Drive and desire' => ['maca', 'maca-19781622'],
            'Strength and recovery' => ['ashwagandha-26609282', 'ashwagandha-30463324'],
            'Energy and stamina' => ['ashwagandha-38988644', 'korean-red-ginseng-40453352', 'maca-27548190', 'pine-bark-18037769'],
            'Calm, mood and sleep' => ['ashwagandha', 'ashwagandha-23439798', 'ashwagandha-32540634', 'saffron', 'saffron-32056539'],
            'Zinc form' => ['zinc'],
        ],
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
    /* The outcome page the owner approved on 2026-12-08 (thrive.md, word for word; study markers kept where the copy puts
       them, each number read against its PubMed abstract or full text). A reference that pairs a source with its PubMed id
       ("(CDC, 2019 data, PMID 34990439)") is written as two, "(CDC, 2019 data) (PMID 34990439)", so the id links. */
    'UPW-THRIVE-60' => [
        'band' => 'One formula. Five jobs. Two tablets a day.',   /* the page adds the dagger */
        /* the page prints "Thrive: " before it; the approved title is "Thrive Multivitamin: Daily Energy & Immune Support" */
        'seo' => 'Multivitamin for Daily Energy & Immune Support',
        'seo_desc' => '22 essential nutrients, 42 fruits and vegetables and the LactoSpore® probiotic, for steady energy, daily immune support and the gaps in your diet.',
        /* no-break spaces: the line breaks only between the three outcomes (a phone may break "Immune" from "support")
           and each dot stays with the outcome before it. The visible text is the approved line */
        'eyebrow' => "Daily\u{00A0}energy\u{00A0}· Immune\u{00A0}support\u{00A0}· Nutrient\u{00A0}gaps",
        'pd_head' => 'More energy, steady immune support and the nutrients your plate misses, every day.',
        /* a no-break space keeps each amount with its unit: a 390 px phone broke "333 / mg" (the bullets print plain text) */
        'pd_points' => [
            "Steady daily energy, with the full B group, B12 as methylcobalamin 67\u{00A0}mcg and vitamin C 333\u{00A0}mg",
            "Daily immune support, with vitamins A, C and D3, zinc 10\u{00A0}mg and selenium 33\u{00A0}mcg",
            "Fills the gaps in a busy diet: 22 essential nutrients plus a 210\u{00A0}mg blend of 42 fruits and vegetables",
            "A calm, focused mind, with the B vitamins, vitamin C and magnesium 67\u{00A0}mg as an amino acid chelate",
            'Healthy digestion, with LactoSpore®, an FDA GRAS-notified probiotic, and four plant enzymes',
        ],
        'chips' => ['LactoSpore®: an FDA GRAS-notified probiotic', 'Natural vitamin E and B12 as methylcobalamin', 'Minerals bound to amino acids', 'Formulated in the USA'],
        'key' => [
            'eyebrow' => 'What\'s inside, and why',
            'h' => '22 nutrients. 42 fruits and vegetables. One GRAS-notified probiotic.',
            'p' => 'Thrive names the form of every key nutrient. B12 comes as methylcobalamin. Vitamin E comes in its natural d-alpha form. Magnesium, zinc, selenium and boron come bound to amino acids. The probiotic is LactoSpore®, from Sabinsa.',
            'cards' => [
                ['t' => 'LactoSpore® (Bacillus coagulans MTCC 5856), in the 52.7 mg Enzyme Complex', 'lines' => [
                    'A probiotic that lives as a hardy spore. In lab tests its spores held up to heat and simulated stomach acid better than common Lactobacillus strains. That suits a pressed tablet.',
                    'FDA GRAS-notified: Sabinsa filed GRAS Notice GRN 601, and on April 28, 2016 FDA answered that it had no questions.',
                    'From Sabinsa Corporation, which owns the LactoSpore® trademark.',
                    'In a 28-day double-blind trial of 30 healthy adults, LactoSpore® kept the gut\'s main bacterial groups in balance. Digestion and general health stayed normal throughout. (PMID 37335737)†',
                ]],
                ['t' => 'The full B group, with B12 as methylcobalamin, 67 mcg (2,778% DV)', 'lines' => [
                    'Thiamin, riboflavin and B6 at 33 mg each, niacin 6.7 mg, pantothenic acid 13 mg, biotin 67 mcg and folate 453 mcg DFE.',
                    'Methylcobalamin is a form of B12 found in food and in your body.',
                    'Riboflavin, niacin, B6, folate, B12 and pantothenic acid each contribute to the reduction of tiredness and fatigue. (EU Register, Regulation (EU) 432/2012)†',
                    'Working men taking a B-vitamin complex with vitamin C and minerals scored higher for vigor and lower for stress than placebo, in 33 days. (PMID 20454891)†',
                ]],
                ['t' => 'Vitamin C 333 mg (370% DV) and natural vitamin E 44 mg (296% DV)', 'lines' => [
                    'Vitamin C as ascorbic acid. Vitamin E as d-alpha tocopheryl succinate, the natural form.',
                    'The body held about twice as much natural vitamin E as synthetic, taken in equal amounts. (PMID 9537614)',
                    'From food alone, 46% of US adults run short on vitamin C and 84% on vitamin E. (PMID 32531972)',
                    'Young adults low in vitamin C took 1,000 mg a day. In 4 weeks they focused better and felt more absorbed in their work. (PMID 34476568)†',
                ]],
                ['t' => 'Magnesium 67 mg, zinc 10 mg and selenium 33 mcg, bound to amino acids', 'lines' => [
                    'Minerals bound to amino acids, with boron 18 mcg made the same way.',
                    'Over 60 days, the amino acid chelate and citrate forms of magnesium were absorbed better than magnesium oxide. (PMID 14596323)',
                    'Zinc and selenium each contribute to the normal function of the immune system. Magnesium contributes to a reduction of tiredness and fatigue. (EU Register)†',
                    'Selenium contributes to the protection of cells from oxidative stress. Adults low in selenium raised the activity of glutathione peroxidase, a selenium enzyme, over 20 weeks. (PMID 10539752)†',
                ]],
                ['t' => 'The 42-fruit and vegetable blend, 210 mg, with spirulina 333 mg', 'lines' => [
                    'Blueberry leads the list, then cranberry and grape seed. Further down come pomegranate, acai and maqui berry, then elderberry, goji and tart cherry skin.',
                    'Spirulina, a protein-rich blue-green microalga, has its own line at 333 mg, with wheat grass at 133 mg.',
                    'Blueberry: adults aged 60 to 75 ate freeze-dried blueberry, equal to 1 cup of fresh a day. Over 90 days they made fewer repeat errors on a word-learning test. (PMID 28283823)†',
                    'Spirulina: men taking 3 g a day felt less mental and physical fatigue within 4 hours of the first dose, and at 8 weeks. (PMID 26888417)†',
                ]],
            ],
            'stats' => ['22 essential nutrients', '42 fruits and vegetables', '4 plant enzymes', '1 FDA GRAS-notified probiotic', '8 nutrients for less tiredness', '2 tablets a day'],
        ],
        'who' => [
            'personas' => [
                ['The busy professional.', 'Steady energy through a long workday.†'],
                ['The active ager.', 'Daily nutrients for energy, immune support and a sharp memory.†'],
                ['The hard trainer.', 'The full B group and spirulina, for stamina.†'],
            ],
            'fit' => [
                'You eat on the run or skip meals.',
                'You feel flat by mid-afternoon.',
                'The same few foods fill your week.',
                'You eat plant-forward and want your basics covered.',
                'You train hard most weeks.',
                'You are over 60, the age group in the largest multivitamin memory trials.',
            ],
        ],
        'does' => [
            ['label' => 'Fills the gaps', 'h' => 'The nutrients a busy plate leaves out.†',
             'p' => 'Most of us mean to eat well. Then the week happens. Lunch at the desk, dinner on the run, the same few foods on repeat. In the US, only 1 in 10 adults eats enough vegetables. Thrive covers the basics in two tablets: 22 essential nutrients. Vitamin C comes at 370% of the Daily Value and natural vitamin E at 296%. Then it adds 42 fruits and vegetables, spirulina and wheat grass.†',
             'with' => 'vitamin A 3,000 mcg, vitamin C 333 mg, vitamin D3 6.7 mcg, vitamin E 44 mg, the full B group, magnesium 67 mg, zinc 10 mg, selenium 33 mcg, the 42 Fruit & Vegetable Blend 210 mg, spirulina 333 mg, wheat grass 133 mg.',
             'big' => [
                 ['n' => '1 in 10.', 't' => 'Only 10.0% of US adults eat the vegetables the Dietary Guidelines advise. Only 12.3% eat enough fruit. (CDC, 2019 data) (PMID 34990439)'],
                 ['n' => '95%.', 't' => 'From food alone, 95% of US adults get less vitamin D than the average daily requirement, and 84% less vitamin E. (26,282 adults, NHANES 2005 to 2016) (PMID 32531972)'],
             ],
             /* the approved intake line is three pairs ("9 mg ... 44 mg. 83 mg ... 333 mg. 4.7 mcg ... 6.7 mcg.") under one
                marker; a marker cites the two sentences before it, so each pair is its own line with the same marker */
             'more' => [
                 'From food alone, 46% of US adults run short on vitamin C and 45% on vitamin A. (PMID 32531972)',
                 'The average US adult gets 9 mg of vitamin E a day from food. Thrive gives 44 mg. (PMID 32531972)',
                 'Vitamin C from food averages 83 mg. Thrive gives 333 mg. (PMID 32531972)',
                 'Vitamin D from food averages 4.7 mcg. Thrive gives 6.7 mcg. (PMID 32531972)',
                 'Adults who took a multivitamin at least 21 days a month had shortfalls in vitamins A, C and E of 4% or less. (10,698 adults, NHANES 2009 to 2012) (PMID 28792457)',
                 /* the marker sits in the sentence with the studied amount (1,000 mg of vitamin C is not Thrive's) */
                 'Healthy adults aged 55 to 75 took a daily multivitamin with 1,000 mg of vitamin C for 12 weeks (PMID 32823974). Their blood vitamin C rose 126% and their zinc 43%. On placebo, neither moved.',
             ]],
            ['label' => 'Daily energy', 'h' => 'Energy that holds up all day.†',
             'p' => 'Your cells turn food into energy through a chain of steps, and B vitamins run that chain. Thrive gives the whole group, from thiamin to biotin, with B12 as methylcobalamin. Vitamin C, riboflavin, niacin, B6, folate, B12, pantothenic acid and magnesium each contribute to the reduction of tiredness and fatigue. Spirulina adds its own push. It was studied in people for fatigue and stamina.†',
             'with' => 'B12 (methylcobalamin) 67 mcg, thiamin 33 mg, riboflavin 33 mg, B6 33 mg, niacin 6.7 mg, pantothenic acid 13 mg, biotin 67 mcg, folate 453 mcg DFE, vitamin C 333 mg, magnesium 67 mg, spirulina 333 mg.',
             'big' => [
                 ['n' => '+2.3 vs +0.5.', 't' => 'Working men aged 30 to 55 took a B-vitamin complex with vitamin C and minerals for 33 days. Their vigor score rose 2.3 points, against 0.5 on placebo. They also felt less mentally tired before and after an hour of hard mental tasks. (PMID 20454891)'],
                 ['n' => 'Day 14.', 't' => 'In the same double-blind trial, 198 of the men also rated their day by phone for 4 weeks. By day 14 they felt more alert after work than the placebo group. They rated their physical stamina higher across all four weeks. (PMID 21751253)'],
             ],
             'more' => [
                 'Across 8 placebo-controlled trials in healthy people, a month or more of multivitamins eased fatigue, perceived stress and confusion. (Psychosom Med 2013) (PMID 23362497)',
                 'Vitamin C: young adults low in vitamin C took 1,000 mg a day. In 4 weeks they focused better and felt more absorbed in their work than on placebo. (PMID 34476568)',
                 'Spirulina: men taking 3 g a day felt less mental and physical fatigue within 4 hours of the first dose, and at 8 weeks. Their exercise output rose within a week. (PMID 26888417)',
                 'Spirulina: trained men took 6 g a day for 4 weeks. After a 2-hour run they lasted longer before fatigue, and their rate of fat use during the run rose 10.9%. (PMID 20010119)',
             ]],
            ['label' => 'Immune support', 'h' => 'Immune support, every single day.†',
             'p' => 'Your immune system works every hour of every day, and it runs on vitamins and minerals. Many adults run short on the key ones. Eight nutrients in Thrive each contribute to the normal function of the immune system. They are vitamins A, C, D, B6, B12 and folate, plus zinc and selenium. Zinc and selenium come bound to amino acids. Echinacea root rounds it out.†',
             'with' => 'vitamin C 333 mg (370% DV), vitamin A 3,000 mcg (333% DV), vitamin D3 6.7 mcg (33% DV), B6 33 mg, B12 67 mcg, folate 453 mcg DFE, zinc 10 mg (91% DV), selenium 33 mcg (61% DV), echinacea purpurea root 17 mg.',
             'big' => [
                 ['n' => '8 nutrients.', 't' => 'Vitamins A, C, D, B6, B12 and folate, with zinc and selenium, each contribute to the normal function of the immune system. Thrive carries all eight. (EU Register, Regulation (EU) 432/2012)'],
                 ['n' => '46%.', 't' => 'Nearly half of US adults run short on vitamin C from food alone. 45% run short on vitamin A, and 15% on zinc. (26,282 adults, NHANES 2005 to 2016) (PMID 32531972)'],
             ],
             'more' => [
                 'In two tablets: vitamin C at 370% of the Daily Value, vitamin A at 333% and zinc at 91%.',
             ]],
            ['label' => 'Calm, focus and memory', 'h' => 'A calmer head, a sharper memory.†',
             'p' => 'Your brain runs on the same B vitamins, vitamin C and magnesium as the rest of you. In placebo-controlled trials, healthy adults on a daily multivitamin felt less stressed, stayed more alert and remembered more. Thrive gives the full B group, vitamin C, magnesium and zinc. Then it adds blueberry, the first fruit in its blend, studied for thinking skills in older adults.†',
             'with' => 'thiamin, riboflavin, niacin, B6, B12, folate, biotin and pantothenic acid; vitamin C 333 mg; magnesium 67 mg; zinc 10 mg; the 42 Fruit & Vegetable Blend, led by blueberry.',
             'big' => [
                 ['n' => '3.1 years.', 't' => 'In a 3-year trial of 3,562 older adults, those taking a daily multivitamin remembered more words than those on placebo. The gain matched 3.1 years of age-related memory change. (Am J Clin Nutr 2023) (PMID 37244291)'],
                 ['n' => '2 years.', 't' => 'Three studies within the COSMOS trial, 5,203 older adults in all, were pooled. A daily multivitamin lifted overall thinking skills by the equal of 2 years of cognitive aging. (Am J Clin Nutr 2024) (PMID 38244989)'],
             ],
             'more' => [
                 'Stress: in 33 days, working men on a B-vitamin complex with vitamin C and minerals cut their stress score from 14.2 to 12.4. On placebo it went from 13.0 to 12.9. (PMID 20454891)',
                 'Men aged 50 to 69 took a multivitamin with minerals and herbal extracts for 8 weeks. They felt more alert, functioned better day to day and scored better on a mood and stress scale. (PMID 22095836)',
                 'Vitamin C: sharper attention and a better score on a focus test, in 4 weeks, at 1,000 mg a day. (PMID 34476568)',
                 'Blueberry: adults aged 60 to 75 ate freeze-dried blueberry, equal to 1 cup of fresh a day, for 90 days. They made fewer repeat errors on a word-learning test and lost less time switching between tasks. (PMID 28283823)',
                 'Blueberry: adults aged 65 to 89 ate the same amount for 3 months. Blood flow rose in the anterior cingulate cortex, a brain region for focus and self-control, against placebo. (PMID 42951114)',
                 'Eight of Thrive\'s nutrients each contribute to normal psychological function, and zinc to normal cognitive function. (EU Register)',
             ]],
            ['label' => 'Healthy digestion', 'h' => 'Healthy digestion, from a probiotic built to survive.†',
             'p' => 'Many probiotics are fragile. Heat and stomach acid wear them down. LactoSpore® is Bacillus coagulans MTCC 5856, a probiotic that lives as a hardy spore. In lab tests its spores held up to heat and simulated stomach acid better than common Lactobacillus strains. Thrive pairs it with four plant enzymes: bromelain from pineapple and papain from papaya for protein, amylase for starch and lipase for fat.†',
             'with' => 'Enzyme Complex (from plants) 52.7 mg: bromelain, papain, amylase, lipase and LactoSpore® (Bacillus coagulans); apple pectin 10 mg; psyllium husk 10 mg.',
             'big' => [
                 ['n' => 'GRN 601.', 't' => 'LactoSpore®\'s strain has FDA GRAS-notified status. Sabinsa filed the notice, and on April 28, 2016 FDA answered that it had no questions. (FDA GRN 601)'],
                 ['n' => '28 days.', 't' => 'In a double-blind trial of 30 healthy adults, LactoSpore® kept the gut\'s main bacterial groups in balance. Digestion and general health stayed normal throughout. (PMID 37335737)'],
             ]],
        ],
        'timeline' => [
            ['when' => 'Days 1 to 7', 'h' => 'Make it part of a meal.', 'p' => 'Two tablets a day with a meal and a full glass of water, never on an empty stomach. Pick the meal you never skip.'],
            ['when' => 'Weeks 2 to 4', 'h' => 'Energy first.†', 'p' => 'In one trial, working men on a daily B-vitamin complex with vitamin C and minerals felt more alert after work by day 14. Their vigor scores were up by day 33. Young adults low in vitamin C, taking 1,000 mg a day, focused better within 4 weeks.†'],
            ['when' => 'Weeks 6 to 8', 'h' => 'A steadier week.†', 'p' => 'Men aged 50 to 69 on a daily multivitamin with herbal extracts felt more alert at 8 weeks. They scored better on a mood and stress scale. Men taking spirulina, 3 g a day, still felt less fatigue at week 8.†'],
            ['when' => 'Month 3', 'h' => 'Levels that build up.†', 'p' => 'Adults aged 55 to 75 took a daily multivitamin with 1,000 mg of vitamin C. In 12 weeks, their blood vitamin C rose 126% and zinc 43%. Older adults eating freeze-dried blueberry, a cup\'s worth a day, made fewer repeat errors on a word-learning test over 90 days.†'],
            ['when' => 'Year 1 and on', 'h' => 'Memory that holds.†', 'p' => 'In a 3-year trial of 3,562 older adults, the memory gain on a daily multivitamin showed at year 1. It held, on average, across 3 years. This one is a daily habit, so keep going.†'],
        ],
        'feel' => ['When will I feel something?', 'Energy comes first. In one trial, working men on a daily B-vitamin complex with vitamin C and minerals felt more alert by day 14. Their vigor scores were up by day 33. Young adults low in vitamin C focused better within 4 weeks on 1,000 mg a day. On a daily multivitamin, blood vitamin C and zinc climbed over 12 weeks. Memory gains in older adults showed at one year. Take it every day.†'],
        /* the approved questions after "When will I feel something?"; "How do I take Thrive?", "Can I take it with my
           medication?" (ask your doctor first, then the label caution), "Why tablets, not capsules?" and "What if it is not
           for me?" stay the page's own */
        'faq' => [
            ['Who is Thrive for?', 'Anyone whose plate falls short some days: busy professionals, people who train hard, plant-forward eaters and adults over 60. It covers 22 essential nutrients and adds 42 fruits and vegetables, plant enzymes and LactoSpore®.†'],
            ['Will Thrive give me more energy?', 'That is its first job. Vitamin C, riboflavin, niacin, B6, folate, B12, pantothenic acid and magnesium each contribute to the reduction of tiredness and fatigue. Thrive carries all eight. In a 33-day trial, working men on a B-vitamin complex with vitamin C and minerals scored higher for vigor than on placebo.†'],
            ['Does Thrive support my immune system?', 'Yes, every day. Thrive gives vitamins A, C, D, B6, B12 and folate, with zinc and selenium. Each contributes to the normal function of the immune system. Vitamin C comes at 370% of the Daily Value and zinc at 91%.†'],
            ['I eat well. Do I still need it?', 'Most diets leave gaps. In the US, 95% of adults run short on vitamin D from food alone, and 84% on vitamin E. Only 1 in 10 eats enough vegetables. Thrive covers the basics on the days your plate does not.†'],
            ['Does Thrive replace fruits and vegetables?', 'Thrive works alongside your plate, on the days it falls short. It adds 22 essential nutrients, some well past what food gives. Vitamin E comes at 44 mg, where the average US adult gets 9 mg from food. Then come a 42-fruit and vegetable blend, spirulina and wheat grass.†'],
            ['Will it help my hair, skin and nails?', 'Thrive carries the nutrients your hair, skin and nails rely on. Biotin and zinc contribute to the maintenance of normal hair and skin. Selenium and zinc contribute to the maintenance of normal hair and nails. Vitamin C contributes to normal collagen formation for the normal function of skin.†'],
            ['Will it help my memory and focus?', 'In a 3-year trial of 3,562 older adults, those taking a daily multivitamin remembered more words than those on placebo. The gain equalled 3.1 years of age-related memory change. Eight of Thrive\'s nutrients each contribute to normal psychological function, and zinc to normal cognitive function.†'],
            ['What is LactoSpore®, and why a spore?', 'LactoSpore® is Sabinsa\'s probiotic, Bacillus coagulans MTCC 5856. It lives as a hardy spore. In lab tests it held up to heat and stomach acid better than common Lactobacillus strains, which suits a pressed tablet. Its strain has FDA GRAS-notified status, GRN 601.'],
            ['Can I take Thrive with the other Upward bottles?', 'Yes. Thrive shares some nutrients with other Upward bottles, including zinc, vitamin D3, vitamin B6, vitamin C and chromium. Thrive with any one other bottle stays within the adult upper limit for every nutrient that has one.'],
            ['Why is the B-vitamin percentage so high?', 'B vitamins dissolve in water, and the body uses them every day to turn food into energy. Thrive gives generous amounts. Its highest, vitamin B6 at 33 mg, sits well under the US adult upper limit of 100 mg a day.'],
        ],
        'expect' => ['week' => ['Make it part of a meal.', 'Two tablets a day with a meal and a full glass of water, never on an empty stomach. Pick the meal you never skip.'],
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
            ['Vitamin B12', 'Methylcobalamin, a form found in food and in your body', 'Often cyanocobalamin'],
            ['Vitamin E', 'Natural d-alpha tocopheryl succinate', 'Often synthetic dl-alpha tocopheryl acetate'],
            ['Magnesium, zinc and selenium', 'Bound to amino acids', 'Often magnesium oxide and zinc oxide'],
            ['Probiotic', 'LactoSpore®, an FDA GRAS-notified spore-forming strain', 'Usually not included'],
            ['Fruits and vegetables', 'A blend of 42, from blueberry to spinach', 'Usually not included'],
            ['Digestive enzymes', 'Bromelain, papain, amylase and lipase', 'Usually not included'],
        ],
        /* twelve study cards from eleven trials (the two reports of one B-vitamin trial share a 'trial' key), in five groups
           by outcome: the three the page had and the nine the approved page adds. A multivitamin trial is a 'formula' card,
           never filed under one ingredient. Cited line by line with no card: the COSMOS pooled analysis (38244989), blueberry
           and brain blood flow (42951114), the selenium trial (10539752), and the population and intake data in
           tests/product_pages_test.php's background list */
        'science' => [
            'Daily energy' => ['formula-20454891', 'formula-21751253', 'formula-23362497', 'vitamin-c-34476568', 'spirulina-26888417', 'spirulina'],
            'Memory' => ['formula-37244291', 'blueberry-fruit-28283823'],
            'Mood' => ['formula-22095836'],
            'Healthy digestion' => ['enzymes-probiotic-37335737'],
            'The forms that matter' => ['magnesium', 'vitamin-e'],
        ],
    ],
];
