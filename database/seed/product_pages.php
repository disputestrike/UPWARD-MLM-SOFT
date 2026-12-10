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
    /* CardioFlow (the outcome page approved 2026-12-08, allprod/build/md/cardioflow.md, checked final): warm hands,
       supple arteries and stamina lead. No branded form is confirmed on the label, so the band is "The key ingredients",
       and the NSK-SD® and Kyolic® credential lines that wait on the owner are not here; nor is the bergamot cholesterol
       number (owner question 6). The story block and the thirty-day steps stay: the approved page replaces neither. The
       approved line under the stat row is the last item of the stat row (the band has no other slot for it). */
    'UPW-CARDIOFLOW-60' => [
        'band' => 'One formula, four jobs, for a heart that never takes a day off',   /* the page adds the dagger */
        'seo' => 'Nattokinase, Garlic & CoQ10 for Circulation',
        'seo_desc' => '2,000 FU nattokinase, garlic two ways, citrus bergamot and 100 mg CoQ10, for warm hands, supple arteries and lasting stamina. Free shipping, 30-day guarantee.',
        /* no-break spaces keep each outcome whole and each dot with the outcome before it: on a phone under 390 px the
           line breaks after "Supple arteries ·", never before a dot ("· Stamina") or inside "Supple arteries" */
        'eyebrow' => "Circulation\u{00A0}· Supple\u{00A0}arteries\u{00A0}· Stamina",
        'pd_head' => 'Warm hands, supple arteries and stamina that lasts.',
        'pd_points' => [
            'Warm hands and healthy blood flow, with 2,000 FU of nattokinase, the daily amount the Japan Nattokinase Association recommends',
            'Supple, healthy blood vessels, with garlic two ways: 250 mg allicin-yield powder and 200 mg SAC-standardized aged extract',
            'Heart-cell energy and steady stamina, with 100 mg of CoQ10, a working part of every heart cell\'s energy chain',
            'A faster bounce-back after hard workouts, with 200 mg of aged garlic extract and 100 mg of CoQ10',
            'Antioxidant defense and healthy cholesterol levels, with 300 mg of citrus bergamot polyphenolic fraction',
        ],
        'chips' => ['2,000 FU nattokinase: more than a 50 g serving of natto', 'Garlic two ways: allicin + SAC', '100 mg CoQ10 in every serving', 'cGMP facility, ISO 22000:2018 certified'],
        'key' => [
            'eyebrow' => 'The key ingredients',   /* no branded form is confirmed on the label */
            'h' => 'One formula, four jobs.',
            'p' => 'Most nattokinase bottles hold the enzyme and nothing else. CardioFlow adds garlic two ways, citrus bergamot and CoQ10. Five ingredients cover four jobs in two capsules.†',
            'cards' => [
                ['t' => 'Nattokinase, 2,000 FU. Job: blood flow.', 'lines' => [
                    'The enzyme made when Bacillus subtilis natto ferments soybeans into natto, a traditional Japanese food.',
                    'Counted by what it does, in fibrinolytic units (FU). 2,000 FU is the daily amount the Japan Nattokinase Association recommends.',
                    'More activity than a 50 g serving of natto, which averages 1,500 FU.',
                    'In a double-blind study, one 2,000 FU dose helped healthy men\'s hands warm back up faster after cold water. (PMID 37483751)†',
                ]],
                ['t' => 'Garlic, two ways: 250 mg allicin-yield powder + 200 mg SAC-standardized aged extract. Job: supple vessels.', 'lines' => [
                    'The powder keeps alliin and the enzyme alliinase apart until water reaches them. Allicin forms after you swallow.',
                    'Red blood cells turn allicin\'s sulfur compounds into hydrogen sulfide, a signal vessels use to relax.',
                    'The aged extract carries S-allyl cysteine (SAC), garlic\'s stable compound, studied for nitric oxide.',
                    'Adults aged 50 to 80 who took garlic powder daily for two years or more had more elastic aortas. (PMID 9355906)†',
                ]],
                ['t' => 'Coenzyme Q10, 100 mg. Job: heart-cell energy.', 'lines' => [
                    'A working part of the energy chain inside every cell\'s mitochondria, and a fat-soluble antioxidant.',
                    'The heart\'s own CoQ10 peaks around age 20, then keeps falling. (PMID 2779364)',
                    'Healthy men taking 100 mg a day for two months raised blood CoQ10 by a median 1.36 mg/L. (PMID 14695934)†',
                    'It dissolves in fat, which is why CardioFlow goes with a meal.',
                ]],
                ['t' => 'Citrus bergamot polyphenolic fraction, 300 mg. Job: antioxidant defense.', 'lines' => [
                    'Bergamot is the citrus whose peel oil flavors Earl Grey tea. Most of Italy\'s crop grows on a short stretch of the Calabrian coast.',
                    'The polyphenolic fraction holds the fruit\'s flavonoids: naringin, neohesperidin, brutieridin and melitidin.',
                    'Trained cyclists taking a bergamot polyphenolic fraction for 3 months made more nitric oxide than the placebo group. (PMID 40218864)†',
                    'Supports antioxidant defense and healthy cholesterol levels.†',
                ]],
            ],
            /* 11: the approved page's own count, its eleven study cards under The science (three more studies are linked
               line by line in the copy: tests/product_pages_test.php lists CardioFlow with CellifeIQ as a card count) */
            'stats' => ['2,000 FU nattokinase', '2 forms of garlic', '100 mg CoQ10', '300 mg bergamot fraction', '5 ingredients', '4 jobs', '11 published human studies',
                        'Five ingredients, each with its own job and its own human research, in two capsules with a meal.†'],
        ],
        'does' => [
            ['label' => 'Circulation, out to your fingers', 'h' => 'Warm hands and blood that keeps moving.†',
             'p' => 'Cold fingers on a winter morning. Hands that take an age to warm up. Circulation shows up in your hands first. Nattokinase is the enzyme from natto, Japan\'s fermented soybeans. CardioFlow gives 2,000 FU, more than a 50 g serving of natto. Garlic powder joins it, with its own human research on blood flow in the skin.†',
             'with' => 'nattokinase 2,000 FU, high-allicin-yield garlic powder 250 mg.',
             'big' => [
                 ['n' => '2 hours.', 't' => 'Healthy men took one 2,000 FU dose of nattokinase. Two hours later they held both hands in 10°C water for one minute. Their middle finger, palm and back of the hand warmed back up faster than on placebo. (PMID 37483751)'],
                 ['n' => '+55%.', 't' => 'Five hours after 900 mg of garlic powder, blood flow in the skin\'s smallest vessels rose 55% in healthy volunteers. Placebo changed nothing. (PMID 1930351)'],
             ],
             'more' => [
                 'Nattokinase: one 2,000 FU dose raised markers of the body\'s natural fibrinolytic activity 4 to 8 hours later. Every value stayed in the normal range. (PMID 26109079)',
                 'Garlic powder, 900 mg a day: after 14 days, healthy adults\' natural fibrinolytic activity was higher than on placebo. (PMID 8457236)',
                 'Nattokinase is counted in FU, and 2,000 FU is the daily amount the Japan Nattokinase Association recommends.',
             ]],
            ['label' => 'Supple arteries', 'h' => 'Supple, healthy arteries, beat after beat.†',
             'p' => 'Healthy arteries stretch a little with every heartbeat, then spring back. That give keeps blood moving smoothly. Garlic has decades of human research on healthy blood vessels, and CardioFlow carries it two ways. The powder makes allicin, which your red blood cells turn into hydrogen sulfide, a signal vessels use to relax. The aged extract carries stable SAC, studied for nitric oxide, the other relaxing signal.†',
             'with' => 'high-allicin-yield garlic powder 250 mg, SAC-standardized aged garlic extract 200 mg, citrus bergamot polyphenolic fraction 300 mg, CoQ10 100 mg.',
             'big' => [
                 ['n' => '8.3 vs 9.8 m/s.', 't' => 'Adults aged 50 to 80 who had taken garlic powder daily for 2 years or more had more elastic aortas than matched non-users. Their pulse wave traveled along the aorta at 8.3 m/s, against 9.8. Slower means more elastic. (PMID 9355906)'],
             ],
             'more' => [
                 'Aged garlic extract: in healthy adults, six weeks protected vessel function in the arm and the skin against a methionine challenge, versus placebo. (PMID 16484556)',
                 'Bergamot polyphenolic fraction, 500 or 1,000 mg a day: after 3 months, trained cyclists made more nitric oxide than the placebo group. Their vessels also widened more on demand. (PMID 40218864)',
                 'CoQ10 as Ubiqsome® phytosome: two hours after a double dose, healthy young adults\' endothelial reactivity rose 4.7%, against -0.1% on placebo. The endothelium is the vessel\'s inner lining. (PMID 35342994)',
             ]],
            ['label' => 'Heart-cell energy and stamina', 'h' => 'Stamina for the stairs, the walk and the long day.†',
             'p' => 'Your heart beats day and night, and every beat runs on energy made inside its cells. CoQ10 is a working part of that energy chain. The heart\'s own supply peaks around age 20, then keeps falling. CardioFlow gives 100 mg a day. Garlic has a stamina story too. It was given to the original Olympic athletes in ancient Greece. Modern trials put it back on the bike.†',
             'with' => 'CoQ10 100 mg, SAC-standardized aged garlic extract 200 mg, high-allicin-yield garlic powder 250 mg.',
             'big' => [
                 ['n' => '94% vs 33%.', 't' => 'Top Finnish cross-country skiers took CoQ10, 90 mg a day, and placebo for six weeks each, in a double-blind crossover. On CoQ10, 94% felt it helped their performance and recovery time, against 33% on placebo. All three performance measures improved, VO2max among them. (PMID 9266538)'],
                 ['n' => '+1.36 mg/L.', 't' => 'Healthy men taking 100 mg of CoQ10 a day for two months raised blood CoQ10 by a median 1.36 mg/L. That is more than the median level they started with, 1.26 mg/L. On placebo it fell 0.23. (PMID 14695934)'],
             ],
             /* Rivlin 2001 is a historical review, not a study: the approved line names it as written, plain text, no link */
             'more' => [
                 'CoQ10, 300 mg a day: after 8 days, people felt less fatigue than on placebo. They also held their sprint speed better through a long cycling task. (PMID 18272335)',
                 'Aged garlic extract (Kyolic®), 1.2 or 2.4 g a day for 12 weeks: middle-aged endurance athletes held 11.8 more watts at their lactate threshold. That beat the placebo group. (PMID 40084199)',
                 'History: garlic was given to the original Olympic athletes in Greece, and to laborers for strength and work capacity. (J Nutr 2001, PMID 11238795)',
             ]],
            ['label' => 'Recovery', 'h' => 'Bounce back faster after a hard workout.†',
             'p' => 'A long hike. A hard ride. A tough week of training. The day after is where you find out how you recover. Aged garlic and CoQ10 were both studied in people who push hard. Aged garlic shortened their recovery time. CoQ10 kept muscle-damage markers lower on day 3 of a hard training camp.†',
             'with' => 'SAC-standardized aged garlic extract 200 mg, CoQ10 100 mg.',
             'big' => [
                 ['n' => '1.1 days sooner.', 't' => 'Endurance athletes took aged garlic extract (Kyolic®, 1.2 g a day) for 12 weeks in a double-blind trial. They recovered from hard exercise 1.1 days sooner than the placebo group. Across both dose groups, recovery came 0.6 days sooner. (PMID 40084199)'],
             ],
             'more' => [
                 'CoQ10, 300 mg a day: elite kendo athletes training 5.5 hours a day had lower muscle-damage markers than the placebo group on day 3. (PMID 18284711)',
                 'CoQ10: the skiers\' 94% vs 33% covered performance and recovery time together. (PMID 9266538)',
             ]],
            ['label' => 'Antioxidant defense', 'h' => 'Antioxidant defense for your heart and vessels.†',
             'p' => 'Bergamot is the citrus whose peel oil flavors Earl Grey tea. Its fruit carries brutieridin and melitidin, two of its signature flavonoids. CardioFlow carries 300 mg of the polyphenolic fraction that holds them, for antioxidant defense and healthy cholesterol levels. CoQ10 adds antioxidant protection inside cell membranes.†',
             'with' => 'citrus bergamot polyphenolic fraction 300 mg, CoQ10 100 mg, SAC-standardized aged garlic extract 200 mg.',
             'big' => [
                 ['n' => '+29.6% vs +1.9%.', 't' => 'Healthy young adults took CoQ10 as Ubiqsome® phytosome for four weeks. Their blood\'s total antioxidant capacity rose 29.6%, against 1.9% on placebo. (PMID 35342994)'],
             ],
             'more' => [
                 'Bergamot polyphenolic fraction, 500 or 1,000 mg a day: after 3 months, trained cyclists had lower MDA after exercise than the placebo group. MDA is a marker of oxidative stress. (PMID 40218864)',
                 'CoQ10, 300 mg a day: during an intense kendo training camp, elite athletes\' lipid peroxides were lower than the placebo group\'s on days 3 and 5. (PMID 18284711)',
             ]],
        ],
        'timeline' => [
            ['when' => 'Day 1', 'h' => 'Make it part of a meal.', 'p' => 'Two capsules a day, preferably with a meal, which suits the CoQ10. If you take a blood thinner, aspirin or an antiplatelet medicine, ask your doctor before you start.'],
            ['when' => 'Hours 2 to 8', 'h' => 'Circulation first.†', 'p' => 'In published studies, hands warmed back up faster from cold water 2 hours after one 2,000 FU dose of nattokinase. 900 mg of garlic powder lifted skin blood flow 55% at 5 hours. Natural fibrinolytic markers rose 4 to 8 hours after a nattokinase dose.†'],
            ['when' => 'Days 8 to 20', 'h' => 'Energy builds.†', 'p' => 'At 300 mg a day, CoQ10 eased fatigue after 8 days. Kendo athletes taking 300 mg for 20 days had lower muscle-damage markers on day 3 of hard training.†'],
            ['when' => 'Weeks 2 to 6', 'h' => 'Your vessels.†', 'p' => 'After 14 days of 900 mg of garlic powder a day, healthy adults\' natural fibrinolytic activity was higher than on placebo. Six weeks of aged garlic extract protected vessel function in the arm and the skin.†'],
            ['when' => 'Weeks 8 to 12 and on', 'h' => 'Stamina and recovery.†', 'p' => 'At two months, 100 mg of CoQ10 a day had raised blood CoQ10 by more than its median starting level. At 12 weeks, athletes taking 1.2 or 2.4 g of aged garlic extract a day held more power at their lactate threshold and recovered sooner. Adults who kept taking garlic powder for years had more elastic aortas. Keep going.†'],
        ],
        'feel' => ['When will I feel something?', 'Circulation comes first. In published studies, hands warmed back up faster from cold water two hours after one 2,000 FU dose of nattokinase. Energy builds over days: at 300 mg a day, people taking CoQ10 felt less fatigue after 8 days. Stamina and recovery build over weeks. Athletes taking aged garlic extract gained power and recovered sooner by 12 weeks. Take it every day with a meal.†'],
        /* the approved questions after "When will I feel something?", in the approved order. "Can I take it with my
           medication?" sits where the approved list puts it, right after aspirin: "Ask your doctor first. The label says: "
           and the label caution word for word (supplement_facts.php; tests/product_pages_test.php holds it to the label),
           so the page's generic copy of it drops out. "How do I take CardioFlow?" and "What if it is not for me?" are the
           page's own and follow them. The aspirin and two-garlic questions replace the heart guide's (same words, so the
           page prints these); the guide's fish oil question came off with this page. */
        'faq' => [
            ['Will it help my hands warm up?', 'That is the job nattokinase is here for. In a double-blind study, healthy men took one 2,000 FU dose. Two hours later they held both hands in 10°C water for a minute. Their middle finger, palm and back of the hand warmed back up faster than on placebo. Garlic powder adds its own research on blood flow in the skin.†'],
            ['Who is CardioFlow for?', 'Adults who want to keep their circulation, blood vessels and heart energy in good shape. People who feel the cold in their hands. Active people who want more stamina and a faster bounce-back. Adults in their forties and beyond, since the heart\'s own CoQ10 peaks around age 20.†'],
            ['CardioFlow or PressBalance?', 'PressBalance supports healthy blood pressure, with aged garlic, hibiscus, olive leaf, beetroot, L-theanine and CoQ10. CardioFlow is our circulation bottle: nattokinase for blood flow, garlic two ways for supple vessels, CoQ10 for heart energy and bergamot for antioxidant defense. Both carry aged garlic and CoQ10. If you take both, or take medication affecting blood pressure, tell your doctor.'],
            ['Can I take CardioFlow with aspirin?', 'Ask your doctor first. Nattokinase and garlic both support normal blood flow, and CoQ10 can interact with warfarin. Your doctor will want to know you take them together.'],
            ['Can I take it with my medication?', 'Ask your doctor first. The label says: Do not exceed the recommended dose. Consult a qualified healthcare professional before use if you are pregnant or nursing, under 18 years of age, have a medical condition, or are taking prescription or over-the-counter medication, especially anticoagulants, antiplatelet medicines, aspirin, or medication affecting blood pressure. Discontinue use and seek medical advice if an adverse reaction occurs.'],
            ['I have surgery coming up. Should I stop?', 'Tell your surgeon you take CardioFlow at your first pre-op visit. Nattokinase and garlic both support normal blood flow, so your surgeon will tell you when to pause it.'],
            ['Why is nattokinase counted in FU, not milligrams?', 'Enzymes are judged by what they do. FU, fibrinolytic units, count nattokinase\'s activity. Milligrams only give its weight. CardioFlow prints 2,000 FU, the daily amount the Japan Nattokinase Association recommends.'],
            ['Why two kinds of garlic?', 'Garlic has two chemistries. The powder makes allicin, the compound fresh garlic is known for, after you swallow it. The aged extract brings S-allyl cysteine (SAC), the stable compound behind the aged garlic research. Each has its own human studies, so CardioFlow carries both.'],
            ['Why take it with a meal?', 'CoQ10 dissolves in fat, so a meal helps your body take it up. The label says two capsules daily, preferably with a meal.'],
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
            ['Beyond the enzyme', 'Garlic two ways, citrus bergamot and CoQ10', 'Usually nattokinase alone'],
            ['Nattokinase, counted by activity', '2,000 FU, the daily amount the Japan Nattokinase Association recommends', 'Varies'],
            ['Garlic', 'Two forms: allicin-yield powder and SAC-standardized aged extract', 'One form, when there is any'],
            ['CoQ10', '100 mg per serving', 'Rarely included'],
            ['Citrus bergamot', '300 mg of the polyphenolic fraction', 'Rarely included'],
            ['Jobs covered', 'Four: blood flow, vessels, heart-cell energy, antioxidant defense', 'Usually one'],
        ],
        /* eleven studies in the approved four groups: the six cards the page kept, after the new hands card, and the four
           the approved page adds. The garlic fibrinolysis study, the CoQ10 phytosome trial and the heart CoQ10 tissue study
           are cited line by line instead. */
        'science' => [
            'Circulation' => ['nattokinase-37483751', 'nattokinase-26109079', 'garlic-powder-1930351'],
            'Vessels' => ['garlic-powder', 'aged-garlic'],
            'Stamina and recovery' => ['coq10-9266538', 'coq10', 'coq10-18272335', 'aged-garlic-40084199', 'coq10-18284711'],
            'Antioxidant' => ['citrus-bergamot-40218864'],
        ],
    ],
    /* The outcome page the owner approved on 2026-12-08 (allprod/build/md/pressbalance.md, word for word; each number read
       against its PubMed abstract or open full text). Two sides of healthy pressure: four plants for the vessels, 200 mg of
       L-theanine for the stress response, CoQ10 for energy. Beetroot is named without an amount everywhere new until the
       owner confirms the printed 100 mg; no branded form (Kyolic®, Suntheanine®) is named, since the label prints none.
       Where this differs from the approved text, and why:
       - 'with' ("Ingredients behind it"): the approved sections have none; each lists only the ingredients its own story
         names, with the label's amounts.
       - the second big number of "Calm under pressure" ended "(16 moderately stressed adults, PMID 34562208)", a marker
         pd_rich() cannot link; it reads "... at 3 hours, in 16 moderately stressed adults. (PMID 34562208)".
       - "+5, not +22.": the approved "In the minute after stressful mental tasks, systolic pressure sat 22.41 mmHg above
         resting" opens "By the end of the minute after". 22.41 and 5.01 are the last 10-second reading of that minute
         (AMT6, Table 1 of the open full text PMC3518171); across the minute the placebo rise ran from 12.17 to 22.41.
       - the story's L-theanine part said the readings were taken "during" the stressful tasks; the study measured them
         after the tasks (PMID 23107346, as the approved page itself says), so it says "after". The story is otherwise kept.
       - "Can I take it with my medication?" is the approved answer, then the label caution word for word (it replaces the
         page's generic answer to the same question).
       - the approved line under the stat row ("Four plants for your vessels. L-theanine for your stress response. Both
         sides, in two capsules a day.") is the last item of the stat row: the key band has no other place for it
         (pd_key_html()), as CardioFlow's own line under its stat row is placed. */
    'UPW-PRESSBALANCE-60' => [
        'band' => 'Built for your vessels and your stress response',
        'seo' => 'Healthy Blood Pressure, Calm & Circulation',
        'seo_desc' => 'Aged garlic (4 mg SAC), hibiscus, olive leaf and beetroot for your vessels, plus 200 mg L-theanine for calm and restful sleep. 30-day money-back promise.',
        'eyebrow' => 'Healthy blood pressure · Calm days · Restful nights',
        /* beetroot is named without an amount until the owner confirms the printed 100 mg */
        'pd_head' => 'Keep your numbers in the healthy range, with calm days and restful nights.',
        'pd_points' => [
            'Healthy blood pressure all day, with 400 mg of aged garlic (4 mg SAC) and 300 mg of hibiscus',
            'Relaxed, flexible arteries and healthy circulation, with 200 mg of olive leaf and nitrate-standardized beetroot',
            'A calm response to everyday stress, with 200 mg of L-theanine, the calming amino acid of tea',
            'Easier evenings and restful sleep, from the same 200 mg of L-theanine',
            'Cellular energy for heart and muscle, and a faster bounce-back after exercise, with 100 mg of CoQ10 and aged garlic',
        ],
        'chips' => ['Aged garlic, 1% SAC: 4 mg per serving', '200 mg L-theanine in every serving', 'All six amounts on the label', '11 human studies of its ingredients'],
        'key' => [
            'eyebrow' => 'The key ingredients',   /* no branded form is confirmed on the label */
            'h' => 'Six ingredients. Two sides. All six amounts on the label.',
            'p' => 'Many blood pressure formulas work on the vessels alone. PressBalance pairs four vessel plants with 200 mg of L-theanine for the stress side, and adds CoQ10 for energy.†',
            'cards' => [
                ['t' => 'Aged garlic extract, 400 mg (4 mg SAC)', 'lines' => [
                    'Long aging trades raw garlic\'s harsh, short-lived compounds for S-allyl cysteine (SAC), a stable compound the body absorbs readily.',
                    'Standardized to 1% SAC, so every serving carries 4 mg. The label prints it.',
                    'In healthy adults, six weeks of aged garlic extract protected the arm artery\'s ability to widen against a methionine challenge, versus placebo. (PMID 16484556)†',
                    'Endurance athletes aged 40 to 65 took 1.2 g of aged garlic extract a day for 12 weeks. They recovered from exercise 1.1 days sooner than placebo. (PMID 40084199)†',
                ]],
                ['t' => 'Olive leaf extract, 200 mg', 'lines' => [
                    'The leaf of the olive tree, rich in oleuropein and hydroxytyrosol, the bitter polyphenols olives are known for.',
                    'In a 6-week double-blind crossover trial of 60 men, olive leaf extract supported healthy daytime and 24-hour blood pressure against control. Top and bottom number both. (PMID 26951205)†',
                    'One dose lowered an arterial stiffness index within hours, in 18 healthy adults, against a matched control. (PMID 26051429)†',
                ]],
                ['t' => 'L-theanine, 200 mg', 'lines' => [
                    'The amino acid that makes a cup of tea feel calm. It is found almost only in tea leaves.',
                    'After stressful mental tasks, systolic pressure rose 5 mmHg on 200 mg of L-theanine and 22 on placebo. That was in the healthy young adults who reacted most. (PMID 23107346)†',
                    'In 4 weeks at 200 mg a day, healthy adults fell asleep faster than on placebo. (PMID 31623400)†',
                    'One 200 mg dose lowered cortisol, the stress hormone, further than placebo, measured 1 hour after the dose. (PMID 34562208)†',
                ]],
                ['t' => 'Beetroot extract, nitrate-standardized', 'lines' => [
                    'Standardized for natural nitrate. Bacteria on your tongue turn nitrate into nitrite, and your body turns nitrite into nitric oxide, the signal that relaxes artery walls.',
                    'Healthy men around 69 drank one shot of beetroot juice. 2.5 hours later, their thigh artery\'s ability to widen had risen 1.18%, against 0.23% on placebo. (PMID 31035478)†',
                    'After 6 days of beetroot juice, men lasted 675 seconds at severe effort, against 583 on placebo. (PMID 19661447)†',
                ]],
            ],
            /* 11: the study cards under The science, as the approved page counts them ("Eleven cards on the page"); three
               more studies are linked line by line in the copy (26051429, 30764582, 16930802) */
            'stats' => ['6 ingredients', '6 amounts on the label', '2 sides of healthy pressure', '11 human studies',
                        'Four plants for your vessels. L-theanine for your stress response. Both sides, in two capsules a day.†'],
        ],
        'does' => [
            ['label' => 'Healthy blood pressure', 'h' => 'Numbers that stay in the healthy range, all day long.†',
             'p' => 'Your blood pressure moves all day. It climbs on the stairs and before a big meeting. It settles when you rest. Healthy vessels widen and relax on cue, and that keeps your readings in a healthy range. Four plants work the vessel side: aged garlic 400 mg (4 mg SAC), hibiscus 300 mg, olive leaf 200 mg and nitrate-standardized beetroot.†',
             'with' => 'Aged garlic 400 mg (4 mg SAC), hibiscus 300 mg, olive leaf 200 mg, nitrate-standardized beetroot.',
             'big' => [['n' => '6 months.', 't' => '39 healthy adults drank 200 mL of a hibiscus (roselle) drink every day for 6 months, in a double-blind, placebo-controlled crossover trial. It supported healthy blood pressure against their own starting readings, and raised glutathione and SOD, two of the body\'s own antioxidants. (PMID 35758855)']],
             'more' => [
                 'Olive leaf: in a 6-week double-blind crossover trial, 60 men whose readings sat above the ideal range took a liquid olive leaf extract (136 mg of oleuropein a day). It supported healthy daytime and 24-hour blood pressure, top and bottom number, against control. (PMID 26951205)',
                 'The stress side counts too: see "Calm under pressure" below for what 200 mg of L-theanine did to pressure under stress. (PMID 23107346)',
             ]],
            ['label' => 'Flexible arteries and healthy circulation', 'h' => 'Arteries that stay flexible and widen when you need them.†',
             'p' => 'Every heartbeat sends a pulse down your arteries. Flexible arteries soften that pulse and widen when your muscles ask for more blood. The lining of each artery does this with nitric oxide, a gas that tells the wall to relax. Beetroot\'s nitrate feeds that route. Aged garlic, olive leaf and hibiscus were each studied in people for how well arteries flex and widen.†',
             'with' => 'Nitrate-standardized beetroot, aged garlic 400 mg (4 mg SAC), olive leaf 200 mg, hibiscus 300 mg.',
             'big' => [
                 ['n' => '6 weeks.', 't' => 'Healthy adults took aged garlic extract for 6 weeks in a blinded crossover trial. It protected the arm artery\'s ability to widen, and skin blood flow, against a methionine challenge, versus placebo. (PMID 16484556)'],
                 ['n' => '2.5 hours.', 't' => 'Healthy men around 69 drank one shot of concentrated beetroot juice. 2.5 hours later, their main thigh artery\'s ability to widen had risen 1.18%, against 0.23% on placebo. (PMID 31035478)'],
             ],
             'more' => [
                 'Beetroot, same shot: an arterial stiffness index eased 8.7%, against 4.6% on placebo. (PMID 31035478)',
                 'Olive leaf: one dose lowered an arterial stiffness index within hours, in 18 healthy adults, against a matched control. (PMID 26051429)',
                 'Hibiscus: drunk with a high-fat breakfast, it improved the arm artery\'s widening within hours, against water, in 25 men. (PMID 30764582)',
             ]],
            ['label' => 'Calm under pressure', 'h' => 'A calmer you when the day turns up the pressure.†',
             'p' => 'Traffic, deadlines, a hard conversation. Your body answers each one with a faster pulse and a jump in pressure. That answer is normal. How big it gets is the part you can support. L-theanine is the amino acid that makes a cup of tea feel calm, and PressBalance gives 200 mg in every serving.†',
             'with' => 'L-theanine 200 mg.',
             'big' => [
                 ['n' => '+5, not +22.', 't' => 'By the end of the minute after stressful mental tasks, systolic pressure sat 22.41 mmHg above resting on placebo. On one 200 mg dose of L-theanine, it sat 5.01 mmHg above. This was in the healthy young adults who reacted most. (PMID 23107346)'],
                 ['n' => '1 hour.', 't' => 'One 200 mg dose of L-theanine lowered cortisol, the stress hormone, further than placebo by the 1-hour mark. Relaxed alpha brain waves were higher than on placebo at 3 hours, in 16 moderately stressed adults. (PMID 34562208)'],
             ],
             'more' => [
                 'Tension scores eased after the stressful tasks, against placebo. (PMID 23107346)',
                 'L-theanine kept the heart-rate rise smaller during a stressful arithmetic task, against placebo, in a double-blind trial. (PMID 16930802)',
                 'Four weeks at 200 mg a day improved stress-related scores in healthy adults with an average age of 48. (PMID 31623400)',
             ]],
            ['label' => 'Easier evenings, restful nights', 'h' => 'Wind down at night, and wake up ready.†',
             'p' => 'A racing mind keeps you awake, and a short night makes tomorrow\'s stress land harder. The same 200 mg of L-theanine that steadies your day helps you wind down at night. In the sleep trial, people took it in the evening. If sleep is your goal, take your two capsules with dinner.†',
             'with' => 'L-theanine 200 mg.',
             'big' => [['n' => '9.67 to 8.3.', 't' => '30 healthy adults took 200 mg of L-theanine a day for 4 weeks, in a double-blind crossover trial. Their sleep quality score improved from 9.67 to 8.3. On this scale, lower means better sleep. They also fell asleep faster than on placebo. (PMID 31623400)']],
             'more' => [
                 'The daytime part of the same sleep score improved too, on L-theanine. (PMID 31623400)',
                 'Next-day thinking: verbal fluency and executive function scores improved over the same four weeks. (PMID 31623400)',
             ]],
            ['label' => 'Energy, stamina and recovery', 'h' => 'Energy for the climb, and a faster bounce-back.†',
             'p' => 'Your heart never takes a day off. CoQ10 is a working part of the energy chain inside your cells, and heart muscle uses a lot of it. PressBalance gives 100 mg in a microencapsulated form. Aged garlic and beetroot were each studied in active adults for stamina and recovery.†',
             'with' => 'Microencapsulated CoQ10 100 mg, aged garlic 400 mg (4 mg SAC), nitrate-standardized beetroot.',
             'big' => [
                 ['n' => '1.1 days sooner.', 't' => 'Endurance athletes aged 40 to 65 took 1.2 g of aged garlic extract a day for 12 weeks. They recovered from exercise 1.1 days sooner than placebo. (PMID 40084199)'],
                 ['n' => '675 vs 583 seconds.', 't' => 'Men drank 500 mL of beetroot juice a day for 6 days. They lasted 675 seconds at severe effort, against 583 on placebo. (PMID 19661447)'],
             ],
             'more' => [
                 'Aged garlic: power rose 10.2 W, and power at the lactate threshold 11.8 W, against placebo, in 12 weeks. (PMID 40084199)',
                 'Beetroot: moderate exercise took 19% less oxygen per watt of work, against placebo. (PMID 19661447)',
                 'CoQ10: 100 mg a day raised blood CoQ10 by a median 1.36 mg/l in two months, against a 0.23 mg/l fall on placebo. The men\'s median starting level was 1.26 mg/l. (PMID 14695934)',
                 'CoQ10: at 300 mg a day for 8 days, people felt less fatigue and held their sprint speed better through long cycling sessions. (PMID 18272335)',
             ]],
        ],
        'timeline' => [
            ['when' => 'Day 1', 'h' => 'Make it part of a meal.', 'p' => 'Two capsules a day, preferably with a meal. If you take medication for blood pressure, ask your doctor before you start. In studies, single doses acted within hours. One 200 mg dose of L-theanine lowered cortisol further than placebo by 1 hour. One shot of beetroot juice helped arteries widen by 2.5 hours. (PMID 34562208, 31035478)'],
            ['when' => 'Week 1', 'h' => 'Calm and stamina first.†', 'p' => 'In studies, L-theanine acted from the first dose. Six days of beetroot juice stretched men\'s effort to 675 seconds, against 583 on placebo. (PMID 34562208, 23107346, 19661447)'],
            ['when' => 'Weeks 2 to 4', 'h' => 'Easier nights.†', 'p' => 'In four weeks, people taking 200 mg of L-theanine a day fell asleep faster than on placebo. Their sleep quality score improved from 9.67 to 8.3. (PMID 31623400)'],
            ['when' => 'Weeks 6 to 12', 'h' => 'Healthy numbers, faster recovery.†', 'p' => 'In 6 weeks, olive leaf supported healthy daytime and 24-hour blood pressure. Aged garlic protected artery widening in 6 weeks. Athletes on aged garlic recovered 1.1 days sooner by week 12. (PMID 26951205, 16484556, 40084199)'],
            ['when' => 'Month 6 and on', 'h' => 'Keep it going.†', 'p' => 'A daily hibiscus drink supported healthy blood pressure and raised the body\'s own antioxidants over 6 months. Healthy pressure is daily work, so keep going. (PMID 35758855)'],
        ],
        'feel' => ['When will I feel something?', 'Calm comes first. In studies, one 200 mg dose of L-theanine lowered cortisol further than placebo within an hour. Sleep improved over four weeks. Vessel support builds with daily use: the olive leaf and aged garlic studies ran 6 weeks, and the athletes\' recovery study 12 weeks. Give it three months, and track your readings at home.† (PMID 34562208, 31623400, 26951205, 16484556, 40084199)'],
        /* the approved questions after "When will I feel something?". The healthy-blood-pressure guide (learn/goals.php) asks
           its two near-repeats in the same words, so the page drops them (pd_faq_order()); the guide keeps its own answers.
           The medication answer ends with the label caution word for word (tests/product_pages_test.php holds it to the
           label). */
        'faq' => [
            ['Why L-theanine in a blood pressure formula?', 'Because stress moves your numbers too. In healthy young adults who reacted most to stress, a stressful task pushed systolic pressure 22 mmHg above resting on placebo. With 200 mg of L-theanine it rose 5. Every PressBalance serving carries 200 mg.† (PMID 23107346)'],
            ['Will it help me sleep?', 'L-theanine is in PressBalance for calm, and calm carries into the night. In a 4-week double-blind trial, healthy adults taking 200 mg a day fell asleep faster than on placebo. If sleep is your goal, take your two capsules with dinner.† (PMID 31623400)'],
            ['I exercise. Will it help?', 'Two of its ingredients were studied in active adults. Endurance athletes taking 1.2 g of aged garlic extract a day recovered from exercise 1.1 days sooner than placebo. Men drinking beetroot juice for 6 days lasted 675 seconds at severe effort, against 583 on placebo.† (PMID 40084199, 19661447)'],
            ['Will I taste garlic?', 'Each serving comes in two vegetable capsules, so you swallow it rather than taste it. Take them with a meal, as the label says.'],
            ['Can I take it with my medication?', 'Ask your doctor first, and never change a prescription on your own. Tell your doctor if you take a blood thinner or aspirin, or have surgery coming up. Garlic supplements can raise bleeding risk, and CoQ10 can interact with warfarin. The label says: Do not exceed the recommended dose. Consult a qualified healthcare professional before use if you are pregnant or nursing, under 18 years of age, have a medical condition, or are taking prescription or over-the-counter medication, particularly medication affecting blood pressure. Discontinue use and seek medical advice if an adverse reaction occurs.'],
            ['Do my habits still matter?', 'Yes. Salt is the big one, and most of it hides in bread, sauces and restaurant food. A brisk walk most days helps. PressBalance works alongside those habits, every day.†'],
            ['Should I check my readings at home?', 'Yes. Same time each day, seated, after five quiet minutes. Write each one down. A week of home readings shows your trend, and it gives your doctor more to go on.'],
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
                ['L-theanine, for the stress side', 'The amino acid that makes a cup of tea feel calm. In a crossover study, 200 mg held back the rise in blood pressure after stressful mental tasks in the people who reacted most.'],
            ],
        ],
        'compare' => [
            ['Both sides of healthy pressure', 'Your vessels and your stress response', 'Often the vessels only'],
            ['Garlic', 'Aged garlic extract, standardized to 1% SAC: 4 mg per serving', 'Usually plain garlic, when there is any'],
            ['Plants for vessel tone', 'Four: aged garlic, hibiscus, olive leaf and beetroot', 'Varies'],
            ['Calm and sleep support', 'L-theanine, 200 mg', 'Rarely included'],
            ['Heart energy', 'Microencapsulated CoQ10, 100 mg', 'Rarely included'],
        ],
        /* eleven studies under the five outcomes: the four cards the page carried and the seven the approved page adds. Three
           more are cited line by line in the copy (olive leaf 26051429, hibiscus 30764582, L-theanine 16930802). */
        'science' => [
            'Healthy blood pressure' => ['olive-leaf', 'hibiscus-35758855'],
            'Flexible arteries and healthy circulation' => ['aged-garlic', 'beetroot-31035478'],
            'Calm under pressure' => ['l-theanine-23107346', 'l-theanine-34562208'],
            'Easier evenings, restful nights' => ['l-theanine-31623400'],
            'Energy, stamina and recovery' => ['aged-garlic-40084199', 'beetroot-19661447', 'coq10', 'coq10-18272335'],
        ],
    ],
    /* The outcome page the owner approved on 2026-12-08 (allprod/build/md/glucosemax.md, word for word; each number read
       against its PubMed abstract, and the group sizes and ages against the open full texts). The page leads with steady
       sugar after meals, fewer cravings and steadier afternoons, and credits each to the ingredient studied for it: white
       mulberry leaf for the meal, gymnema and chromium for cravings, benfotiamine for energy. Chromium is credited only in
       the EU register's words and with hunger, never with insulin. The approved lines that wait on the owner (a brand name for
       the dihydroberberine) are not here. The story block stays: the approved page does not replace it. Where
       this differs from the approved copy:
         - Week 1 leaves out "The bottle holds 15 servings, so 30 days takes 2 bottles.": the page prints that sentence
           itself, after stage 1 (m/product.php), so it would print twice;
         - the thiamine trial (PMID 8815395) says "right after cycling", not "right after hard cycling": its abstract says
           only that the athletes "exercised on a bicycle ergometer";
         - the merged meal question ("Why take it with a meal, and which one?") also replaces the guide's two meal
           questions (database/seed/learn/goals.php), so the page asks it once;
         - the third bullet says "200 mcg of chromium (as chromium picolinate)", not "200 mcg of chromium picolinate": the
           label prints 200 mcg of chromium, supplied as chromium picolinate. */
    'UPW-GLUCOSEMAX-60' => [
        'band' => 'One formula, four jobs, taken with one meal.',   /* the page adds the dagger */
        'seo' => 'Dihydroberberine for Healthy Blood Sugar',
        'seo_desc' => '200 mg dihydroberberine, the better-absorbed berberine, with mulberry leaf, gymnema and benfotiamine. Steady sugar after meals and fewer cravings.',
        'eyebrow' => 'Steady sugar · Fewer cravings · Steady energy',
        'pd_head' => 'Steady sugar after meals, fewer cravings, steadier afternoons.',
        'pd_points' => [
            'Healthy, steady blood sugar after meals, with 200 mg of white mulberry leaf (1% DNJ), taken with the meal',
            'Healthy blood sugar already within the normal range, with 200 mg of dihydroberberine, the better-absorbed form of berberine',
            'Fewer cravings, with 200 mcg of chromium (as chromium picolinate) and 400 mg of gymnema, the herb studied for the sweet tooth',
            'Steadier afternoons and daily energy, with 250 mg of benfotiamine, the better-absorbed vitamin B1',
            'Healthy insulin function and antioxidant defense, with 300 mg of alpha lipoic acid',
        ],
        'chips' => ['Dihydroberberine, 200 mg', 'Benfotiamine: the better-absorbed B1', 'Standardized gymnema and mulberry', 'Third-party lab tested'],
        'key' => [
            'eyebrow' => 'The better-absorbed forms',   /* no branded form is confirmed on the label */
            'h' => 'Two forms built to absorb. Two extracts standardized to their active compounds.',
            'p' => 'Plain berberine and ordinary vitamin B1 both struggle to get into the blood. GlucoseMax starts with the forms that get in. Then it adds gymnema and mulberry leaf, each standardized to its active compound.',
            'cards' => [
                ['t' => 'Dihydroberberine, 200 mg', 'lines' => [
                    'The form your gut bacteria make before berberine is absorbed. It crosses the gut wall more easily, then turns back into berberine. (PMID 26174047)',
                    'Inside cells, berberine acts on AMPK, the cell\'s own fuel sensor.',
                    'Across four doses in about a day, 100 mg of dihydroberberine gave 6.7 times the blood berberine of 500 mg of plain berberine. That is one fifth of the dose. (PMID 35010998)',
                ]],
                ['t' => 'Benfotiamine, 250 mg', 'lines' => [
                    'A fat-soluble form of vitamin B1. The gut trims it into a form that slips through cell membranes.',
                    'In healthy volunteers, it was about 11 times as bioavailable as thiamine hydrochloride, measured as B1 in plasma. (PMID 24399744)',
                    'In 10 healthy young men, it put more B1 into plasma and blood cells than thiamine mononitrate, at 40% of the dose. (PMID 1776825)',
                    'Vitamin B1 contributes to normal energy-yielding metabolism.†',
                ]],
                ['t' => 'White mulberry leaf extract, 200 mg, standardized to 1% DNJ', 'lines' => [
                    'The leaf silkworms live on. Its DNJ slows the gut enzymes that turn starch and sugar into glucose.',
                    'Taken just before a full meal, a mulberry leaf extract gave 37 healthy adults a 30 to 33% smaller sugar rise than placebo. (PMID 38892603)†',
                    'Mixed into 75 g of table sugar, a mulberry leaf extract made the blood sugar rise 42% smaller than sugar alone. (PMID 33858439)†',
                ]],
                ['t' => 'Gymnema sylvestre, 400 mg, standardized to 25% gymnemic acids', 'lines' => [
                    'An Ayurvedic vine called gurmar, studied for the sweet tooth. As a mint, its gymnemic acids block the tongue\'s sweet-taste receptors. (PMID 36558446)',
                    'Sweet-tooth adults using gymnema mints as needed for 14 days had 28% fewer sugar cravings than on a placebo mint. (PMID 39855349)†',
                    'After one gymnema mint, people ate 21% less chocolate. (PMID 32290122)†',
                ]],
            ],
            /* 12: the approved page's twelve study cards under The science (the human studies it shows); nine more are
               linked line by line in the copy (tests/product_pages_test.php counts the cards for this bottle) */
            'stats' => ['7 ingredients', '2 better-absorbed forms', '2 standardized extracts', '12 published human studies', '2 capsules a day, with a meal'],
        ],
        'does' => [
            ['label' => 'Steady blood sugar after meals', 'h' => 'Steady blood sugar after the meal you take it with.†',
             'p' => 'A starchy meal sends blood sugar up fast. GlucoseMax is taken with your meal so it meets the food. White mulberry leaf slows the gut enzymes that turn starch and sugar into glucose, so sugar reaches your blood more gradually. Dihydroberberine brings berberine in its better-absorbed form. Chromium contributes to the maintenance of normal blood glucose levels.†',
             'with' => 'white mulberry leaf 200 mg (1% DNJ), dihydroberberine 200 mg, chromium 200 mcg.',
             'big' => [
                 ['n' => '30% smaller.', 't' => '37 healthy adults took a mulberry leaf extract 10 minutes before a full meal of white bread and egg mayonnaise. Their blood sugar rise over two hours was 30 to 33% smaller than on placebo. (PMID 38892603)'],
                 ['n' => '42% smaller.', 't' => '37 healthy adults drank 75 g of table sugar with a mulberry leaf extract mixed in. Their blood sugar rise was 42% smaller than with sugar alone, and its peak rose 40% less. (PMID 33858439)'],
             ],
             'more' => [
                 'On a glucose monitor, a mulberry leaf extract mixed into the meal gave a 34% smaller sugar rise. Drunk 5 minutes before the meal, it gave 26%. 30 healthy adults. (PMID 35807854)',
                 'After a carbohydrate drink, a mulberry leaf extract gave a 14% smaller rise at 250 mg and 22% at 500 mg. Stomach comfort matched placebo. (PMID 28225835)',
                 'With a bowl of cornflakes, mulberry leaf extract meant less starch was digested and absorbed, on a breath test. 25 healthy young adults. (PMID 28501729)',
                 'Mulberry leaf extract cut the glycemic index of table sugar by 33.5% and of maltose by 53.1%, in 15 healthy adults. (PMID 30142838)',
                 'Chromium contributes to the maintenance of normal blood glucose levels. (EU Register, Reg. 432/2012)',
             ]],
            ['label' => 'Fewer cravings', 'h' => 'Fewer cravings, and less pull from the snack drawer.†',
             'p' => 'Hunger follows the curve. In 1,070 people on glucose monitors, a bigger sugar dip 2 to 3 hours after a meal meant more hunger. It also meant more food eaten over the next 24 hours. That is the afternoon snack drawer. GlucoseMax brings two ingredients studied for it. Chromium picolinate, the form in this bottle, was studied for hunger and cravings over 8 weeks. Gymnema was studied for the sweet tooth.†',
             'with' => 'chromium 200 mcg (as chromium picolinate), gymnema 400 mg (25% gymnemic acids).',
             'big' => [
                 ['n' => '28% fewer cravings.', 't' => '32 healthy adults with a sweet tooth used gymnema mints as needed for 14 days. They had 28% fewer sugar cravings and drank 42% fewer sugary drinks than on a placebo mint. (PMID 39855349)'],
                 ['n' => '21% less chocolate.', 't' => 'After one gymnema mint, 56 healthy young adults ate 21% less chocolate in the next 15 minutes and wanted less of it. (PMID 32290122)'],
             ],
             'more' => [
                 'Women with carbohydrate cravings taking chromium picolinate for 8 weeks ate less, felt less hungry and had fewer fat cravings than on placebo. (PMID 18715218)',
                 'In 1,070 people, bigger sugar dips 2 to 3 hours after a meal predicted more hunger and more food eaten over 24 hours. (PMID 33846643)',
             ]],
            ['label' => 'Steadier afternoons', 'h' => 'Steadier afternoons, from lunch to dinner.†',
             'p' => 'Sugar gives no lift. Across 31 studies, a dose of sugar or other carbohydrate left people more tired and less alert within the hour. GlucoseMax is built for that meal, then backs the energy work inside your cells. Your cells need vitamin B1 to turn food into energy. Benfotiamine is the form that gets far more B1 into your plasma. Vitamin D3 adds support for normal muscle function.†',
             'with' => 'benfotiamine 250 mg, vitamin D3 25 mcg (1,000 IU), white mulberry leaf 200 mg.',
             'big' => [
                 ['n' => '11 times as bioavailable.', 't' => 'In healthy volunteers, benfotiamine was about 11 times as bioavailable as thiamine hydrochloride, measured as B1 in plasma. (PMID 24399744)'],
                 ['n' => '3 days.', 't' => 'Athletes taking 100 mg of vitamin B1 a day for 3 days reported fewer fatigue complaints right after cycling than on placebo. (PMID 8815395)'],
             ],
             'more' => [
                 'Across 31 studies and 1,259 people, sugar or other carbohydrate left people more tired and less alert than placebo within the first hour. (PMID 30951762)',
                 'In 10 healthy young men, benfotiamine put more B1 into plasma and blood cells than thiamine mononitrate, at 40% of the dose. (PMID 1776825)',
                 'Vitamin B1 contributes to normal energy-yielding metabolism. Vitamin D contributes to the maintenance of normal muscle function. (EU Register, Reg. 432/2012)',
             ]],
            ['label' => 'Healthy insulin function', 'h' => 'Healthy insulin function, meal after meal.†',
             'p' => 'Insulin is the key that moves sugar from your blood into your cells. When the sugar rise after a meal is gentler, the insulin rise is gentler too. Alpha lipoic acid works on the pathway that brings glucose transporters to the cell surface. Berberine, from dihydroberberine, acts on AMPK, the cell\'s own fuel sensor.†',
             'with' => 'alpha lipoic acid 300 mg, white mulberry leaf 200 mg, dihydroberberine 200 mg.',
             'big' => [
                 ['n' => '31 to 38% smaller.', 't' => 'After a full meal, healthy adults taking a mulberry leaf extract had a 31 to 38% smaller insulin rise than on placebo. (PMID 38892603)'],
                 ['n' => '40% smaller.', 't' => 'With 75 g of table sugar, the insulin rise was 40% smaller with a mulberry leaf extract than with sugar alone. (PMID 33858439)'],
             ],
             'more' => [
                 'After a carbohydrate drink, the insulin rise was 23.8% smaller at 250 mg of mulberry leaf extract and 24.7% smaller at 500 mg. (PMID 28225835)',
             ]],
            /* "double-blind crossover": the trial's full text (J Physiol Pharmacol 2009;60(2):139-43, Methods: "randomised,
               double-blind, placebo-controlled and cross-over", a three-week washout); its abstract says only "randomly assigned" */
            ['label' => 'Antioxidant defense for hard days', 'h' => 'Antioxidant defense for hard days.†',
             'p' => 'Turning food into energy makes free radicals, and hard days make more. Alpha lipoic acid works in both the watery and the fatty parts of a cell. In its reduced form it helps recharge vitamin C and glutathione.†',
             'with' => 'alpha lipoic acid 300 mg.',
             'big' => [
                 ['n' => '+40% glutathione.', 't' => 'In a double-blind crossover trial, trained men took alpha lipoic acid for 8 days. A day after hard exercise they had 40% more glutathione in their blood than on placebo. Their oxidative damage markers were more than 30% lower. (PMID 19617657)'],
             ],
             'more' => [
                 'In a 2-month trial of 31 healthy adults, the 16 taking alpha lipoic acid had slower LDL oxidation. A urine marker of oxidative stress also fell. (PMID 10569644)',
             ]],
        ],
        'timeline' => [
            ['when' => 'Day 1', 'h' => 'With your first meal.', 'p' => 'Two capsules with your largest starchy meal of the day. White mulberry leaf works on the starch in that same meal. In published studies, one dose of a mulberry leaf extract, taken just before a meal, made that meal\'s sugar rise 30% smaller. If you take medication for blood sugar, ask your doctor before you start. (PMID 38892603)'],
            ['when' => 'Week 1', 'h' => 'Make it automatic.', 'p' => 'Same meal, same time, every day. In a phase I trial, B1 from benfotiamine peaked in the blood 1 to 2 hours after a dose. A week of repeat dosing built it to about twice the level of a single dose. (PMID 33727798)'],
            ['when' => 'Weeks 2 to 4', 'h' => 'Fewer cravings.†', 'p' => 'Sweet-tooth adults using gymnema mints as needed for 14 days had 28% fewer sugar cravings. They also drank 42% fewer sugary drinks than on a placebo mint. (PMID 39855349)'],
            ['when' => 'Weeks 6 to 8', 'h' => 'Less hunger.†', 'p' => 'Women with carbohydrate cravings taking chromium picolinate for 8 weeks ate less and felt less hungry than on placebo. (PMID 18715218)'],
            ['when' => 'Month 2 and on', 'h' => 'Steady, meal after meal.†', 'p' => 'In healthy adults, 2 months of alpha lipoic acid slowed LDL oxidation and cut a urine marker of oxidative stress. Keep the plate-first, walk-after habits with it. (PMID 10569644)'],
        ],
        'feel' => ['When will I feel something?', 'Its work starts with your first meal. In published studies, one dose of a mulberry leaf extract gave a gentler sugar rise at that same meal. In sweet-tooth adults, gymnema mints cut sugar cravings by 28% over 14 days. Women taking chromium picolinate ate less and felt less hungry by week 8. Take it with your largest starchy meal every day, and give it two months.†'],
        /* the approved questions after "When will I feel something?". "Can I take it with my medication?" takes the place of
           the page's own: its answer ends with the label caution word for word (database/seed/supplement_facts.php
           $SIX_CAUTION; tests/product_pages_test.php holds the two together) */
        'faq' => [
            ['Will it help me lose weight?', 'GlucoseMax is built for steady sugar after meals, fewer cravings and steadier afternoons. For weight loss, see our Weight Loss & Metabolism range, used as part of a diet and exercise program.'],
            ['Can I take it with my medication?', 'Ask your doctor first, especially if you take anything for blood sugar. In healthy men, two weeks of berberine slowed three of the liver enzymes that clear many common medicines. (PMID 21870106) The label says: Do not exceed the recommended dose. Consult a qualified healthcare professional before use if you are pregnant or nursing, under 18 years of age, have a medical condition, or are taking prescription or over-the-counter medication, particularly medication affecting blood pressure. Discontinue use and seek medical advice if an adverse reaction occurs.'],
            ['Why dihydroberberine and not plain berberine?', 'Plain berberine is hard to absorb, so it is usually taken at 500 mg, two or three times a day. Dihydroberberine is the form your gut bacteria make before berberine is absorbed. Across four doses in about a day, 100 mg of dihydroberberine gave 6.7 times the blood berberine of 500 mg of plain berberine. That is one fifth of the dose.†'],
            ['Why take it with a meal, and which one?', 'White mulberry leaf works on the starch and sugar in your meal, so the meal is when it does its job. Timing matters. In a glucose-monitor study, a mulberry leaf extract mixed into the meal gave a 34% smaller sugar rise. Drunk 5 minutes before the meal, it gave 26%. Take it with your largest starchy meal of the day.† (PMID 35807854)'],
            ['Will it upset my stomach?', 'Take it with a meal, as the label suggests. In a double-blind trial, stomach symptoms on a mulberry leaf extract were no more common than on placebo. In the table-sugar trial, the extract was well tolerated with no adverse events. If anything feels wrong, stop and ask your doctor, as the label says. (PMID 28225835, 33858439)'],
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
            ['Berberine form', 'Dihydroberberine, 200 mg, the better-absorbed form', 'Usually plain berberine'],
            ['Vitamin B1 form', 'Benfotiamine, 250 mg', 'Usually ordinary thiamine, when B1 is included'],
            ['White mulberry leaf, for the meal you take it with', 'Standardized to 1% DNJ', 'Usually no DNJ standard named'],
            ['Gymnema', 'Standardized to 25% gymnemic acids', 'Varies'],
            ['Alpha lipoic acid and chromium', '300 mg, and 200 mcg as chromium picolinate', 'Varies'],
            ['Daily routine', 'Two capsules a day, with a meal', 'Plain berberine: often two or three doses a day'],
        ],
        /* the twelve study cards of the approved page, in its table's order: four after meals, the absorption trial with the
           forms (never as sugar-curve proof), three for cravings, two for afternoons (benfotiamine's bioavailability, the
           thiamine fatigue trial) and two for antioxidant defense. The phase I benfotiamine trial (33727798) is in the
           timeline only; the rest the copy links line by line. */
        'science' => [
            'Steady blood sugar after meals' => ['white-mulberry-38892603', 'white-mulberry-33858439', 'white-mulberry', 'white-mulberry-35807854'],
            'The better-absorbed forms' => ['dihydroberberine'],
            'Fewer cravings' => ['gymnema-39855349', 'gymnema-32290122', 'chromium-18715218'],
            'Steadier afternoons' => ['benfotiamine-24399744', 'benfotiamine-8815395'],
            'Antioxidant defense for hard days' => ['alpha-lipoic-acid-19617657', 'alpha-lipoic-acid-10569644'],
        ],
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
    /* The outcome page the owner approved on 2026-12-08 (allprod/build/md/urobalance.md, word for word; each number read
       against its PubMed abstract or open full text). Flow is about the amount of urine and water on the move, for women
       and men, never tied to men, age, the stream, the night or emptying; men get prostate wellness, and only that. No
       branded form is confirmed, so the band is "The key ingredients" and no PAC amount is printed: the proposal's lines
       that wait on the owner (the PAC number, a named cranberry extract, Japanese grape's plant, a branded pumpkin seed)
       are not here. The story block is the approved replacement ("The UroBalance difference", five parts).
       Where this differs from the approved text, and why:
       - "(PMID 24723963, full text)" (horsetail's minerals, twice) reads "(PMID 24723963)": pd_rich() links only a bare
         marker, and the PubMed record carries the free full text (PMC3960516) the line comes from.
       - "Do I still need to drink water?" ends "... in the last two hours before bed." without "for a more settled night":
         live fix 3 (tests/product_copy_test.php) keeps "settled" off every UroBalance line, the night being what it implies.
       - The approved line under the stat row is the last item of the stat row, as PressBalance's and CardioFlow's are
         (pd_key_html() has no other place for it).
       - The prostate section carries no big number and no "More proof", as approved ("No big number here": every human
         pumpkin seed trial ran in men with a diagnosed prostate condition or in overactive bladder). */
    'UPW-UROBALANCE-60' => [
        'band' => 'Four jobs, two capsules: comfort, flow, kidney support and prostate wellness',   /* the page adds ".†" */
        'seo' => 'High-PAC Cranberry for Urinary & Kidney Health',
        'seo_desc' => '250 mg high-PAC cranberry with cat\'s whiskers, horsetail, dandelion and pumpkin seed. 11 botanicals for urinary tract health, healthy flow and kidneys.',
        'eyebrow' => 'Urinary comfort · Healthy flow · Kidney support',
        'pd_head' => 'Comfortable days, healthy flow and kidney support, for women and men.',
        'pd_points' => [
            'A comfortable, healthy urinary tract, with 250 mg of high-PAC cranberry and 75 mg of corn silk',
            'Healthy flow and fluid balance, plus kidney support, with 150 mg of cat\'s whiskers, 75 mg of dandelion leaf, horsetail and nettle leaf',
            'Prostate wellness for men, with 100 mg of pumpkin seed, a traditional men\'s botanical',
            'Benefits beyond the bladder, from cranberry polyphenols studied in healthy adults for memory and blood vessel function',
            'Antioxidant defense, with 35 mg of Japanese knotweed root, a natural source of resveratrol, plus Japanese grape and pine seed',
        ],
        'chips' => ['11 botanicals in 2 capsules', '250 mg high-PAC cranberry', '4 flow botanicals with EU herbal monographs', 'Non-GMO, ISO 22000:2018 certified'],
        'key' => [
            'eyebrow' => 'The key ingredients',   /* no branded form is confirmed on the label */
            'h' => 'Eleven botanicals. Four with proof you can read.',
            'p' => 'Many urinary formulas are cranberry and little else. UroBalance pairs 250 mg of high-PAC cranberry with five botanicals that keep water moving, pumpkin seed for men and three antioxidant botanicals.†',
            'cards' => [
                ['t' => 'High-PAC cranberry, 250 mg', 'lines' => [
                    'Cranberry concentrated for its proanthocyanidins, or PACs, the compounds cranberry research centers on.',
                    'Cranberry\'s PACs carry an A-type link. The PACs of grape, apple, green tea and dark chocolate are B-type.',
                    'Cranberry reaches you fast. In healthy men, 13 cranberry compounds rose in the blood within 2 hours, and 13 in the urine on day one. (PMID 35322843)†',
                    'In a 12-week placebo-controlled trial of 60 healthy adults aged 50 to 80, daily cranberry powder lifted visual memory scores. (PMID 35662954)†',
                ]],
                ['t' => 'Cat\'s whiskers (java tea), 150 mg', 'lines' => [
                    'Orthosiphon, the leaf brewed as java tea across Southeast Asia.',
                    'At 150 mg, the largest botanical in the formula after cranberry.',
                    'It has its own European Union herbal monograph, revised in 2021, for its traditional use in increasing the amount of urine.†',
                ]],
                ['t' => 'Horsetail, 35 mg', 'lines' => [
                    'Equisetum, an ancient plant rich in minerals, mainly silicon and potassium salts. (PMID 24723963)',
                    'It has its own European Union herbal monograph for its traditional use in increasing the amount of urine.',
                    'In a double-blind trial of 36 healthy men, horsetail extract shifted 24-hour fluid balance 322 mL toward urine over 4 days. (PMID 24723963)†',
                ]],
                ['t' => 'Japanese knotweed root, 35 mg', 'lines' => [
                    'The root of Japanese knotweed (Polygonum cuspidatum), a natural source of resveratrol.',
                    'In a 6-week placebo-controlled trial, healthy adults taking a Japanese knotweed extract made fewer free radicals in their white blood cells. (PMID 20534755)†',
                    'Professional basketball players taking it for 6 weeks saw two blood markers of inflammation fall. Placebo showed no change. (PMID 23717757)†',
                ]],
            ],
            /* 8: the eight study cards under The science, which are every study the page links */
            'stats' => ['11 botanicals', '4 EU herbal monographs for urine flow', '8 published human studies', '2 capsules a day',
                        'A cranberry pill does one job. UroBalance does four: comfort, flow, kidney support and prostate wellness, in the same two capsules.†'],
        ],
        'does' => [
            ['label' => 'A comfortable urinary tract, all day', 'h' => 'Comfort you can forget about, morning to night.†',
             'p' => 'Comfort is easy to take for granted. UroBalance helps you keep it, every day. That starts with a healthy urinary tract. UroBalance leads with 250 mg of high-PAC cranberry, concentrated for the A-type PACs cranberry is known for. Corn silk, a traditional herb for the urinary tract, sits beside it. It is made for women and men alike.†',
             'with' => 'high-PAC cranberry 250 mg, corn silk 75 mg.',
             'big' => [
                 ['n' => 'Day one.', 't' => 'In a double-blind trial of 45 healthy men, 13 cranberry compounds rose in the blood within 2 hours of cranberry powder. On the first day, 13 rose in the urine. (PMID 35322843)'],
                 ['n' => '60 compounds.', 't' => 'In a double-blind study of 10 healthy men, 60 cranberry compounds were found in the blood and urine after cranberry drinks. The more cranberry, the higher the blood levels (r² = 0.74). (PMID 28287476)'],
             ],
             'more' => [
                 'Cranberry\'s PACs carry the A-type link. That is why UroBalance uses an extract concentrated for PACs.',
                 'After a month of daily cranberry, 13 cranberry compounds were higher in the urine than on control. (PMID 35322843)',
                 'Water through the day does the rest. Four of the botanicals beside cranberry hold European Union herbal monographs for increasing the amount of urine.',
             ]],
            ['label' => 'Healthy flow and kidney support', 'h' => 'Kidneys that keep water moving.†',
             'p' => 'Your kidneys filter your blood all day and send what you do not need out as urine. Keeping that water moving is one of the oldest urinary habits there is. UroBalance carries five botanicals for it. Cat\'s whiskers, the java tea of Southeast Asia, leads at 150 mg. Dandelion leaf, corn silk, horsetail and nettle leaf join it. Four of the five hold European Union herbal monographs for increasing the amount of urine.†',
             'with' => 'cat\'s whiskers 150 mg, dandelion leaf 75 mg, corn silk 75 mg, horsetail 35 mg, nettle leaf 35 mg.',
             'big' => [
                 ['n' => '322 mL in 24 hours.', 't' => 'Over 4 days in a double-blind trial of 36 healthy men, horsetail extract shifted 24-hour fluid balance 322 mL toward urine. On placebo it moved 130 mL the other way. Sodium and potassium output held steady. (PMID 24723963)'],
                 ['n' => 'Within 5 hours.', 't' => 'Dandelion leaf extract raised how often people urinated in the 5 hours after the first dose. After the second, they passed more urine for what they drank. (PMID 19678785)'],
             ],
             'more' => [
                 'Kidney, liver and blood tests stayed in the normal range throughout the horsetail trial. (PMID 24723963)',
                 'Four European Union herbal monographs for increasing the amount of urine: cat\'s whiskers, dandelion leaf, horsetail and nettle leaf.',
                 'Horsetail\'s minerals are mainly silicon and potassium salts. (PMID 24723963)',
             ]],
            /* no big number and no More proof, as approved: no human pumpkin seed trial in healthy men can be page proof */
            ['label' => 'For men: prostate wellness', 'h' => 'Prostate wellness, built in for men.†',
             'p' => 'Pumpkin seed has been a men\'s botanical for generations. UroBalance carries 100 mg of pumpkin-seed extract for prostate wellness. It sits inside the same two capsules that cover comfort, flow and kidney support, so men get all four jobs from one bottle.†',
             'with' => 'pumpkin seed 100 mg.'],
            ['label' => 'Cranberry, beyond the bladder', 'h' => 'The berry that works far past the bladder.†',
             'p' => 'Cranberry is a polyphenol-rich berry, and its compounds travel well past the urinary tract. In healthy people they have been studied for memory, for how well blood vessels relax and for how well muscles use oxygen. UroBalance gives you 250 mg of high-PAC cranberry in every serving.†',
             'with' => 'high-PAC cranberry 250 mg.',
             'big' => [
                 ['n' => '18.59 to 23.41.', 't' => 'In a 12-week placebo-controlled trial, 60 healthy adults aged 50 to 80 took freeze-dried cranberry powder daily. Their visual memory recall scores rose from 18.59 to 23.41. On placebo they went from 20.53 to 22.25. (PMID 35662954)'],
                 ['n' => '+1.1%.', 't' => 'In a double-blind trial of 45 healthy men, daily cranberry powder raised flow-mediated dilation by 1.1% over control. That is a measure of how well blood vessels relax. The rise showed at 2 hours and held at 1 month. (PMID 35322843)'],
             ],
             'more' => [
                 'In the memory trial, blood flow rose in the entorhinal cortex, a brain area central to memory, in the cranberry group. (PMID 35662954)',
                 'Healthy active adults took a polyphenol-rich cranberry extract for 4 weeks. Their muscle oxidative capacity, a measure of how well muscles use oxygen, rose from 2.8 to 3.9. (PMID 38626462)',
             ]],
            ['label' => 'Antioxidant defense, every day', 'h' => 'Antioxidant support for the whole of you.†',
             'p' => 'Every day your cells handle oxidative stress from exercise, sun and simply living. Three of UroBalance\'s botanicals are there for the rest of your body. Japanese knotweed root, a natural source of resveratrol, joins Japanese grape and pine seed, and cranberry adds its own polyphenols.†',
             'with' => 'Japanese grape 50 mg, pine seed 40 mg, Japanese knotweed root 35 mg, high-PAC cranberry 250 mg.',
             'big' => [
                 ['n' => '6 weeks.', 't' => 'Healthy adults took a Japanese knotweed extract with 40 mg of resveratrol a day. Their white blood cells made fewer free radicals, against their own start and against placebo. Three blood markers of inflammation fell too. (PMID 20534755)'],
             ],
             'more' => [
                 'Professional basketball players taking a Japanese knotweed extract with 40 mg of resveratrol a day for 6 weeks saw TNF-alpha and IL-6 fall. Placebo showed no change. (PMID 23717757)',
                 'Cranberry raised blood vessel function in healthy men within a month. (PMID 35322843)',
             ]],
        ],
        'timeline' => [
            ['when' => 'Day 1', 'h' => 'Make it part of a meal.', 'p' => 'Two capsules with breakfast or lunch, and water through the day. In studies, cranberry compounds rose in the blood within 2 hours and in the urine on day one (PMID 35322843). Dandelion leaf raised how often people urinated within 5 hours (PMID 19678785).†'],
            ['when' => 'Days 2 to 4', 'h' => 'Water on the move.†', 'p' => 'Healthy men taking horsetail extract shifted their 24-hour fluid balance 322 mL toward urine over 4 days (PMID 24723963).†'],
            ['when' => 'Weeks 4 to 6', 'h' => 'Support beyond the bladder.†', 'p' => 'Cranberry raised blood vessel function within a month (PMID 35322843) and muscle oxygen use in 4 weeks (PMID 38626462). Japanese knotweed extract cut free radical output by week 6 (PMID 20534755).†'],
            ['when' => 'Week 12', 'h' => 'Memory.†', 'p' => 'Healthy adults aged 50 to 80 took cranberry powder every day. By week 12, their visual memory recall had improved more than on placebo (PMID 35662954).†'],
            ['when' => 'Month 3 and on', 'h' => 'Make it daily.†', 'p' => 'Comfort and flow are daily work, so keep the two capsules going. Three bottles cover your first 90 days.'],
        ],
        /* the approved questions in the approved order, "How fast will I feel it?" second (it replaced the guide's "How long
           before I notice?"; there is no 'feel', so no "When will I feel something?" comes before them). "Can I take it
           with my medication?" and "What if it is not for me?" stay the page's own (built in, unchanged). The Urinary
           comfort guide asks some of these in the same words, so the page drops its copies (pd_faq_order()). */
        'faq' => [
            ['Is it for men or women?', 'Both. Cranberry, corn silk and the five flow botanicals support the urinary tract and kidneys in everyone. Pumpkin seed adds prostate wellness for men.†'],
            ['How fast will I feel it?', 'Flow comes first. In studies, dandelion leaf raised how often people went within 5 hours (PMID 19678785), and horsetail shifted fluid balance within 4 days (PMID 24723963). Cranberry\'s whole-body support builds over weeks: blood vessels within a month, memory by week 12 (PMID 35322843, 35662954). Give it 90 days.†'],
            ['Will it make me go more often?', 'It can, earlier in the day. Four of its botanicals are traditionally used to increase the amount of urine. Take your two capsules with breakfast or lunch, so that happens while you are up. Keep drinking water through the day.†'],
            ['Do I still need to drink water?', 'Yes. Water is what the flow botanicals move. Drink through the day, and ease off in the last two hours before bed.'],
            ['How is it different from a cranberry pill?', 'A cranberry pill does one job. UroBalance pairs 250 mg of high-PAC cranberry with five botanicals for healthy flow and kidney support, pumpkin seed for men and three antioxidant botanicals. Eleven botanicals in all, in two capsules.†'],
            ['What does high-PAC mean?', 'PACs, or proanthocyanidins, are the compounds cranberry research centers on. Cranberry\'s PACs carry an A-type link that grape and apple PACs lack. A high-PAC extract is cranberry concentrated for them.†'],
            ['What is cat\'s whiskers?', 'Orthosiphon, a leaf brewed as java tea across Southeast Asia. It is the largest botanical in UroBalance after cranberry, at 150 mg. A European Union herbal monograph recognizes its traditional use in increasing the amount of urine.†'],
            ['Can I take it if I have been told to limit fluids?', 'Ask your doctor first. Several of the botanicals increase the amount of urine, so check before you start.'],
            ['Will it help me lose weight?', 'UroBalance is built for your urinary tract, healthy flow and kidney support. If weight is your goal, ask us which bottle fits.'],
            ['Can I take it every day?', 'Yes. Two capsules a day with a meal, every day. The studies behind it ran from a single day to 12 weeks.†'],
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
                ['Three antioxidant botanicals', 'Japanese knotweed root, a natural source of resveratrol, with Japanese grape and pine seed.'],
            ],
        ],
        'compare' => [
            ['Cranberry', 'High-PAC extract, concentrated for A-type PACs', 'Often plain fruit or juice powder'],
            ['Botanicals that keep water moving', 'Five: cat\'s whiskers, dandelion leaf, corn silk, horsetail and nettle leaf', 'Rarely more than one'],
            ['EU herbal monographs for urine flow', 'Four of its botanicals have one', 'Rarely named'],
            ['Men\'s support', 'Pumpkin seed, for prostate wellness', 'Rarely included'],
            ['Antioxidant botanicals', 'Japanese knotweed, Japanese grape and pine seed', 'Rarely included'],
            ['Made for', 'Women and men', 'Often one or the other'],
        ],
        /* eight studies under four of the five outcomes: the two cards the page carried (horsetail, dandelion) and the six
           the approved page adds. The prostate section has none, as approved. */
        'science' => [
            'A comfortable urinary tract, all day' => ['cranberry-28287476', 'cranberry-35322843'],
            'Healthy flow and kidney support' => ['horsetail', 'dandelion'],
            'Cranberry, beyond the bladder' => ['cranberry-35662954', 'cranberry-38626462'],
            'Antioxidant defense, every day' => ['knotweed-20534755', 'knotweed-23717757'],
        ],
    ],
    /* The outcome page the owner approved on 2026-12-08 (allprod/build/md/maxdetox.md, word for word; each number read
       against its PubMed abstract). The page leads with regular mornings, soft and easy, a lighter and comfortable feel,
       and a fresh start, and credits each to the ingredients studied for it: senna for the overnight work, psyllium, prune
       and flaxseed for soft and easy, ginger for comfort. Every study it links ran in healthy people. The 7-night program
       takes the place of the thirty-day steps; 'expect' stays empty. The story block stays: the approved page keeps it
       ("kept, trimmed") and gives no trimmed text. Where this differs from the approved copy:
         - the line under the chips ("For adults 18 and over. Not for pregnant or nursing women. Read the label cautions
           before your first night") is not here: the buy box has no place for a bottle's own line there (m/product.php).
           The label caution prints word for word in the medication answer and the Supplement Facts fold, and the
           "Full Supplement Facts and every ingredient" link sits under the chips;
         - the approved line under the stat row ("The herbs bring the timing. The fiber brings the ease. Fennel and ginger
           bring the comfort.") is the last item of the stat row: the key band has no other place for it (pd_key_html());
         - five study cards, not seven: the approved doc keeps a senna study off the cards when its amount (Lewis 1997,
           PMID 9301506) or its measurement lengths (Ewe 1993, PMID 8234436) cannot be filled from the paper. Neither is in
           its abstract and neither paper has open text, so both stay where the copy links them ("More proof", the big
           number, the timeline and the answers), and off the science page ('context' in ingredient_studies.php). The
           page still links seven studies, as its stat row says;
         - key card 3 says "people eating 80 g of prunes a day" where the approved copy says "people eating prunes every
           day": in the abstract (PMID 29398337) only the 80 g group averaged 6.8 a week (the 120 g group averaged 5.6);
         - the fourth How it works tile ("A Clean Break") carries the dagger the page puts on every tile. */
    'UPW-MAXDETOX-60' => [
        'band' => 'Three working groups. Seven nights. Easier mornings.',   /* the page adds the dagger */
        'seo' => '7-Night Herbal Colon Cleanse & Regularity Support',
        'seo_desc' => 'Seven nights at bedtime: four cleansing herbs, psyllium and 380 mg of fennel, for regular mornings and a lighter, more comfortable feel. Then 6 to 8 weeks off.',
        'eyebrow' => 'Regular · Comfortable · A fresh start',
        'pd_head' => 'Regular mornings and a lighter feel: a seven-night herbal cleanse timed to work overnight.',
        'pd_points' => [
            'Regular, easy mornings, with 35 mg of cascara sagrada (10:1 extract), 120 mg of buckthorn bark, 100 mg of rhubarb root and senna leaf',
            'Soft and easy to pass, with 200 mg of psyllium husk, the gel-forming fiber, plus flaxseed, citrus pectin, oat fiber and prune',
            'A lighter, more comfortable feel, with 380 mg of fennel seed, the largest ingredient, plus 120 mg each of ginger root and licorice root',
            'A fresh start for your gut, with Lactobacillus acidophilus to support healthy intestinal flora',
            'Supports weight loss as part of a diet and exercise program',
        ],
        'chips' => ['7 nights on, 6 to 8 weeks off', '4 cleansing herbs + 5 fiber sources', 'Four full 7-night programs per bottle', 'Formulated in the USA · GMP'],
        'chips_note' => 'For adults 18 and over. Not for pregnant or nursing women. Read the label cautions before your first night',   /* the page adds the › and links it to the label fold */
        'key' => [
            'eyebrow' => 'The key ingredients',   /* no branded form is confirmed on the label */
            'h' => 'Three working groups, one bedtime formula.',
            'p' => 'Four cleansing herbs, five fiber sources, three comfort herbs and a probiotic, all in the same two capsules at bedtime.†',
            'cards' => [
                ['t' => 'The cleansing herbs: cascara, buckthorn and senna', 'lines' => [
                    'Cascara sagrada, the bark of a tree native to western North America, as a 10:1 concentrated extract (35 mg). Buckthorn bark (Frangula alnus, 120 mg), from a tree native to Europe. Senna leaf, in the blend.',
                    'Their plant compounds pass the stomach untouched. Your own gut bacteria switch them on in the large intestine. That takes hours, which is why you take MaxDetox at bedtime.',
                    'In healthy volunteers, senna, alone or with psyllium, cut colon transit time from 39 hours to 17. (PMID 8234436)†',
                ]],
                ['t' => 'Rhubarb root (Rheum palmatum), 100 mg', 'lines' => [
                    'The dried root of Chinese rhubarb, with a long history in traditional Chinese herbal practice.',
                    'Its anthraquinones, including rhein, are switched on by gut bacteria in the large intestine, like cascara\'s.',
                    'Why it is here: it supports regularity and intestinal cleansing, overnight.†',
                ]],
                ['t' => 'Psyllium husk, 200 mg, with four more fiber sources', 'lines' => [
                    'The seed husk of Plantago ovata. It swells into a slick gel that holds water as it moves.',
                    'Part of that gel passes through the colon unfermented and works as a natural lubricant. In 15 healthy adults, stool came out heavier and moister. (PMID 10966900)†',
                    'Flaxseed, citrus pectin, oat fiber and prune add more fiber. In a 4-week randomized trial of healthy adults, people eating 80 g of prunes a day averaged 6.8 bowel movements a week, against 5.4 on water alone. (PMID 29398337)†',
                ]],
                ['t' => 'Fennel seed 380 mg, ginger root 120 mg, licorice root 120 mg', 'lines' => [
                    'Fennel seed is the largest ingredient in MaxDetox. It is chewed after meals in India and used across Europe for occasional bloating and gas.',
                    'Ginger root keeps the stomach moving after a meal. Licorice root soothes the digestive tract.†',
                    'In a double-blind crossover study of 24 healthy volunteers, ginger sped digestion. The stomach emptied half of a test meal in 13.1 minutes, against 26.7 on placebo. (PMID 18403946)†',
                ]],
            ],
            /* 7: the distinct studies the page links (8234436, 9301506, 40394972, 10966900, 29398337, 7825540, 18403946);
               five of them are study cards under The science */
            'stats' => ['7 nights', '4 cleansing herbs', '5 fiber sources', '**380 mg** of fennel, the largest ingredient', '16 ingredients', '7 published human studies on the page',
                        'The herbs bring the timing. The fiber brings the ease. Fennel and ginger bring the comfort.†'],
        ],
        'does' => [
            ['label' => 'Regular mornings', 'h' => 'Regular, easy mornings. The work happens while you sleep.†',
             'p' => 'A sluggish gut makes the whole day feel heavy. MaxDetox goes to work at bedtime. Cascara sagrada, buckthorn bark, rhubarb root and senna leaf carry plant compounds that pass the stomach untouched. In the large intestine, your own gut bacteria switch them on. That takes hours, so the work happens overnight, while you sleep.†',
             'with' => 'cascara sagrada bark (10:1 extract) 35 mg, buckthorn bark 120 mg, rhubarb root 100 mg, senna leaf (in the blend).',
             'big' => [
                 ['n' => '39 hours to 17.', 't' => 'In healthy volunteers, senna, alone or with psyllium, cut colon transit time from 39 hours to 17. (PMID 8234436)'],
             ],
             'more' => [
                 'In 13 healthy adults, nine days of senna sped whole-gut transit and raised stool output and frequency. (PMID 9301506)',
                 'In the same study as the big number, senna, psyllium and the two together each made stool heavier. (PMID 8234436)',
                 'In 18 healthy volunteers, a 6-day course of senna sped whole-gut transit. (PMID 40394972)',
             ]],
            ['label' => 'Soft and easy', 'h' => 'Easy matters as much as regular.†',
             'p' => 'Going is only half of it. Going easily is the other half. Psyllium husk swells into a slick gel that holds water, so stool stays soft and bulky. Flaxseed, citrus pectin, oat fiber and prune add more fiber. That is why MaxDetox puts fiber and herbs in the same capsule. The herbs bring the timing, and the fiber brings the ease.†',
             'with' => 'psyllium husk 200 mg; flaxseed, citrus pectin, oat fiber and prune (in the blend).',
             'big' => [
                 ['n' => '+30% a week.', 't' => 'Healthy young adults eating flaxseed every day for 4 weeks had 30% more bowel movements a week. (PMID 7825540)'],
                 ['n' => '6.8 a week, against 5.4.', 't' => 'In a 4-week randomized trial, 120 healthy adults with low fiber intakes ate prunes with water, or drank the water alone. Those eating 80 g of prunes a day averaged 6.8 bowel movements a week. The water group averaged 5.4. (PMID 29398337)'],
             ],
             'more' => [
                 'In 15 healthy adults, psyllium made stool heavier and moister, and part of its gel passed through the colon unfermented as a lubricant. (PMID 10966900)',
                 'At 120 g of prunes a day, stool weight rose by 32.8 g a day. On water alone it fell by 0.8 g. (PMID 29398337)',
             ]],
            ['label' => 'Lighter and comfortable', 'h' => 'A lighter feel, with comfort built in.†',
             'p' => 'A backed-up gut feels tight and heavy, and clearing it out brings a lighter feel. Comfort comes built in too. Fennel seed is the largest ingredient in MaxDetox, at 380 mg. It is chewed after meals in India and used across Europe for occasional bloating and gas. Ginger root keeps your stomach moving after a meal, and licorice root soothes the digestive tract.†',
             'with' => 'fennel seed 380 mg, ginger root 120 mg, licorice root 120 mg, plus the cleansing herbs and fibers above.',
             'big' => [
                 ['n' => '13 minutes, not 27.', 't' => 'In a double-blind crossover study of 24 healthy volunteers, the stomach emptied half of a test meal in 13.1 minutes with ginger. On placebo it took 26.7. (PMID 18403946)'],
             ],
             'more' => [
                 'Ginger also made the stomach\'s contractions more frequent than placebo did. (PMID 18403946)',
             ]],
            ['label' => 'A fresh start', 'h' => 'A fresh start for your gut, then a clean break.†',
             'p' => 'After travel, a heavy season of eating or a run of late nights, your gut deserves a reset. Seven nights clear the way. Lactobacillus acidophilus, one of the best-known probiotic bacteria, supports healthy intestinal flora. Then the 6 to 8 week break lets your gut settle back into its own rhythm, with fiber and water.†',
             'with' => 'Lactobacillus acidophilus, the four cleansing herbs, psyllium husk 200 mg, flaxseed and prune.',
             'big' => [
                 ['n' => '16 days.', 't' => 'In 18 healthy volunteers, gut flora was back to its usual balance within 16 days of a 6-day senna course. (PMID 40394972)'],
             ]],
        ],
        /* the 7-night program; the page prints "Day 30: Love it, or your money back." under it */
        'timeline' => [
            ['when' => 'Night 1', 'h' => 'Start gently.', 'p' => 'Take 1 capsule at bedtime with 8 ounces of water. The label allows 1 to 2, so start with 1 and go to 2 if you need it.'],
            ['when' => 'Each morning', 'h' => 'The overnight work.†', 'p' => 'The cleansing herbs work in the large intestine while you sleep. In healthy volunteers, senna cut colon transit time from 39 hours to 17. (PMID 8234436)†'],
            ['when' => 'Nights 2 to 7', 'h' => 'Keep the rhythm.†', 'p' => 'One or two capsules each bedtime, with a full glass of water. Fennel, ginger and licorice support comfort while the herbs work.†'],
            ['when' => 'Night 7', 'h' => 'Stop.', 'p' => 'The label sets 7 days in a row as the limit.'],
            ['when' => 'The next 6 to 8 weeks', 'h' => 'The fiber habit.†', 'p' => 'Between programs, fiber and water keep you regular. In 4-week studies of healthy adults, eating flaxseed or prunes every day meant more bowel movements each week. (PMID 7825540, 29398337)†'],
        ],
        'feel' => ['When will it work?', 'The cleansing herbs work in the large intestine, where your own gut bacteria switch them on. That takes hours, so you take MaxDetox at bedtime and the work happens overnight. In healthy volunteers, senna cut colon transit time from 39 hours to 17 (PMID 8234436).†'],
        /* the approved questions after "When will it work?". "Can I take it with my medication?" takes the place of the
           page's own: its answer ends with the label caution word for word (database/seed/supplement_facts.php). "How do I
           take MaxDetox?", "Is it vegan?" and "What if it is not for me?" follow as they are. */
        'faq' => [
            ['Will it help with bloating?', 'That is fennel\'s job. Fennel seed is the largest ingredient, at 380 mg. It is chewed after meals in India and used across Europe for occasional bloating and gas. Ginger root and licorice root add digestive comfort.†'],
            ['Will it help me lose weight?', 'MaxDetox supports weight loss as part of a diet and exercise program, as its label states. Seven nights make a clean starting line for a new eating plan.†'],
            ['Will it cause cramps?', 'Start gently: 1 capsule on your first night, with a full 8-ounce glass of water. The label allows 1 to 2, so go to 2 only if you need it. Do not use MaxDetox if you have abdominal pain, diarrhea or loose stools. Rectal bleeding, abdominal cramping or no bowel movement after use may be a sign of a more serious condition. If that happens, see your doctor, as the label says.'],
            ['Is it for occasional constipation?', 'Yes. MaxDetox is for relief of occasional constipation, the kind that comes with travel or a change in diet or schedule. Use it for up to 7 days, then take 6 to 8 weeks off. It is not for constipation that lasts. If your bowels are slow most weeks, see your doctor.†'],
            ['Why only 7 days, and why the break?', 'Cleansing herbs are made for short, focused use. The label sets 7 days in a row, then at least 6 to 8 weeks before the next round. The break lets your gut settle back into its own rhythm. In 18 healthy volunteers, gut flora was back to its usual balance within 16 days of a 6-day senna course (PMID 40394972).'],
            ['What do I do between programs?', 'Fiber and water. Eat beans, oats, vegetables and fruit every day, drink water, and walk. In 4-week studies of healthy adults, eating prunes or flaxseed every day meant more bowel movements (PMID 29398337, 7825540).†'],
            ['Can I take it with my medication?', 'Ask your doctor first. The label says: Do not exceed recommended dose. This product contains cascara sagrada, rhubarb, buckthorn bark, and senna leaves. This product should be consumed with at least a full glass of liquid. Consuming this product without enough liquid may cause choking. Do not consume this product if you have difficulty in swallowing. This product is not intended for pregnant or nursing mothers or children under the age of 18. Do not use this product if you have abdominal pain, diarrhea or loose stools. Rectal bleeding, abdominal cramping, and/or failure to have a bowel movement after the use of a laxative formula may be an indication of a more serious condition. Should this occur, or if you have a known medical condition and are taking medication, consult your physician prior to taking this or any dietary supplement. This product is manufactured and packaged in a facility which may also process milk, soy, wheat, egg, peanuts, tree nuts, fish and crustacean shellfish.'],
            ['Does it contain nuts?', 'Yes. It contains black walnut hull, a tree nut, as the label states.'],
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
            ['Cleansing herbs', 'Four: cascara sagrada, buckthorn, rhubarb root and senna', 'Varies'],
            ['Fiber in the same capsule', 'Psyllium husk, with flaxseed, citrus pectin, oat fiber and prune', 'Varies'],
            ['Comfort herbs', 'Fennel seed, the largest ingredient, with ginger and licorice', 'Varies'],
            ['A probiotic', 'Lactobacillus acidophilus', 'Sometimes'],
            ['When you take it', 'At bedtime, so the herbs work overnight', 'Varies'],
            ['A program with an end date', '7 nights, then 6 to 8 weeks off, printed on the label', 'Varies'],
        ],
        /* the approved table's study cards, grouped by the outcome its table gives each (flaxseed: Regular); the two senna
           studies whose amount or lengths are not in their abstracts (9301506, 8234436) are linked in the copy and are
           not cards (see the note above) */
        'science' => [
            'Regular mornings' => ['senna-40394972', 'flaxseed-7825540'],
            'Soft and easy' => ['psyllium', 'prune-29398337'],
            'Lighter and comfortable' => ['ginger'],
        ],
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
