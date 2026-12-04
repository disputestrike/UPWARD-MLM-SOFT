<?php
declare(strict_types=1);
/* Learn articles, ingredients B: blood sugar, metabolism and the cell. 'studied' is the findings line printed beside
   the bottles that carry the ingredient; study findings are PubMed-checked results. */
$pm = static fn(string $term) => ['PubMed: '.$term, 'https://pubmed.ncbi.nlm.nih.gov/?term='.rawurlencode($term)];
$ods = static fn(string $slug, string $name) => ['NIH Office of Dietary Supplements: '.$name, 'https://ods.od.nih.gov/factsheets/'.$slug.'-Consumer/'];
return [

'dihydroberberine' => ['kind' => 'ingredient', 'ingredient' => 'dihydroberberine', 'title' => 'Dihydroberberine', 'kicker' => 'Blood sugar & metabolism',
  'summary' => 'A form of berberine built for absorption: in a crossover trial, 100 mg put far more berberine into the blood than 500 mg of regular berberine. GlucoseMax carries dihydroberberine in every serving.',
  'sections' => [
    ['h' => 'What it is', 'p' => "Berberine is the yellow alkaloid in barberry, goldenseal and several roots used in Chinese and Ayurvedic practice for thousands of years. Plain berberine has one well-known drawback: poor absorption, so people take 500 mg three times a day and often get stomach upset.\n\nDihydroberberine is berberine with two hydrogen atoms added, the same form the gut bacteria make from berberine before it is absorbed. Taking it directly skips that step. In a randomized, double-blind crossover trial, 100 mg doses of dihydroberberine put far more berberine into the blood than 500 mg doses of regular berberine."],
    ['h' => 'How the body uses it', 'p' => "Once absorbed, dihydroberberine converts back to berberine in the blood. Berberine supports healthy blood sugar already within the normal range and healthy carbohydrate metabolism, in part by switching on AMPK, an enzyme that tells cells to take up and use fuel.† A smaller dose that reaches the blood is the whole point."],
    ['h' => 'What the research found', 'p' => "Dihydroberberine is the newer delivery form of berberine, and its trial result is clear: in a randomized, double-blind crossover trial in healthy men, 100 mg reached a peak blood level of 3.76 ng/mL against 0.4 ng/mL for 500 mg of regular berberine, with nearly seven times the total exposure."],
    ['h' => 'The forms, and the one we use', 'p' => "Plain berberine HCl at 500 mg two or three times daily, liposomal berberine, and dihydroberberine at 100 to 200 mg. GlucoseMax uses 200 mg of dihydroberberine per serving, with gymnema, alpha lipoic acid, benfotiamine, white mulberry, vitamin D3 and chromium around it."],
    ['h' => 'Who should ask a doctor first', 'p' => "Anyone on a medicine for blood sugar, because the effects can add up; anyone on medicines processed by the liver's CYP enzymes (berberine affects them); and anyone pregnant or nursing, where berberine is not recommended."],
  ],
  'studied' => 'In a randomized, double-blind crossover trial, 100 mg doses of dihydroberberine put far more berberine into the blood than 500 mg doses of regular berberine. GlucoseMax carries dihydroberberine in every serving.',
  'faq' => [
    ['q' => 'Why not plain berberine?', 'a' => 'Plain berberine is poorly absorbed and upsets many stomachs. Dihydroberberine was made to reach the blood far better, at a smaller dose.'],
    ['q' => 'Is it a stimulant?', 'a' => 'No. There is no caffeine-like effect.'],
  ],
  'refs' => [['PubMed: dihydroberberine absorption trial', 'https://pubmed.ncbi.nlm.nih.gov/35010998/']],
],

'gymnema' => ['kind' => 'ingredient', 'ingredient' => 'gymnema', 'title' => 'Gymnema sylvestre', 'kicker' => 'Blood sugar & metabolism',
  'summary' => 'The Ayurvedic "sugar destroyer" vine, standardized to 25% gymnemic acids. GlucoseMax carries 400 mg per serving.',
  'sections' => [
    ['h' => 'What it is', 'p' => "Gymnema is a woody climber from the forests of central and southern India. Its Hindi name, gurmar, means sugar destroyer, for a party trick that is real: chew a leaf and for an hour sugar tastes of nothing. The compounds responsible, gymnemic acids, sit on the tongue's sweet receptors and block them."],
    ['h' => 'How the body uses it', 'p' => "Gymnemic acids block sweet taste on the tongue and act in the gut, supporting healthy glucose metabolism and the body's normal handling of carbohydrate.† The taste effect is also why people use it against sugar cravings: dessert simply loses its appeal for a while."],
    ['h' => 'What the research found', 'p' => "In adults with a sweet tooth, gymnema mints taken as wanted, up to six a day for 14 days, cut sugar cravings by 28% and sugary drinks by 42% versus placebo, and in another trial one gymnema mint cut the chocolate people went on to eat by 21%."],
    ['h' => 'The forms, and the one we use', 'p' => "Leaf powder, tea, and extracts standardized to 25% or 75% gymnemic acids. GlucoseMax uses 400 mg of 25% extract per serving, giving about 100 mg of gymnemic acids."],
    ['h' => 'Who should ask a doctor first', 'p' => "Anyone on blood sugar medicines, so the doctor can watch for additive effects. Not recommended in pregnancy or nursing."],
  ],
  'studied' => 'Gymnemic acids block sweet taste on the tongue, and in the gut they support healthy glucose metabolism and the body\'s normal handling of carbohydrate.† GlucoseMax gives 400 mg of 25% extract a serving, about 100 mg of gymnemic acids.',
  'faq' => [
    ['q' => 'Will food stop tasting sweet?', 'a' => 'Only if the leaf touches your tongue. The capsule bypasses the mouth, so your morning coffee is safe.'],
    ['q' => 'How quickly does it work?', 'a' => 'GlucoseMax works with daily use. Take it with the same meal every day.'],
    ['q' => 'Is it safe long term?', 'a' => 'It has been taken for centuries in Ayurvedic practice. Check with your doctor if you take other blood sugar products.'],
  ],
  'refs' => [['PubMed: gymnema and sugar cravings', 'https://pubmed.ncbi.nlm.nih.gov/39855349/'], ['PubMed: a gymnema mint and chocolate', 'https://pubmed.ncbi.nlm.nih.gov/32290122/']],
],

'benfotiamine' => ['kind' => 'ingredient', 'ingredient' => 'benfotiamine', 'title' => 'Benfotiamine', 'kicker' => 'Blood sugar & metabolism',
  'summary' => 'A form of vitamin B1 that the body absorbs far better than ordinary thiamine. GlucoseMax carries 250 mg per serving.',
  'sections' => [
    ['h' => 'What it is', 'p' => "Thiamine, vitamin B1, is water-soluble and poorly absorbed in large amounts; swallow more and you simply pass it. In the 1950s Japanese researchers found that a garlic-derived form, allithiamine, slipped through the gut wall far more easily, and benfotiamine is the stable synthetic cousin they built from it. It has been used in Germany for decades."],
    ['h' => 'How the body uses it', 'p' => "Once absorbed it becomes ordinary thiamine inside cells, where B1 is a cofactor for turning sugar into energy. Benfotiamine supports healthy carbohydrate metabolism and the normal handling of sugars in the body.†"],
    ['h' => 'What the research found', 'p' => "In two randomized, double-blind, placebo-controlled trials in 108 healthy adults, benfotiamine raised blood levels of thiamine and its active form, thiamine diphosphate, and higher doses raised them further. It was well tolerated at every dose tested. In healthy volunteers, it delivered about eleven times the thiamine to the blood that thiamine hydrochloride did."],
    ['h' => 'The forms, and the one we use', 'p' => "Plain thiamine, thiamine mononitrate (in Thrive, as a daily vitamin), and benfotiamine. GlucoseMax uses 250 mg of benfotiamine per serving where the goal is sugar metabolism rather than basic nutrition."],
    ['h' => 'Who should ask a doctor first', 'p' => "It is a vitamin with a long safety record. Anyone on blood sugar medicines should still tell their doctor, as with everything in GlucoseMax."],
  ],
  'studied' => 'Trials in adults show benfotiamine raises thiamine levels far more than plain vitamin B1. GlucoseMax gives 250 mg a serving.',
  'faq' => [
    ['q' => 'Is this just vitamin B1?', 'a' => 'It becomes B1 inside you, but gets there in far larger amounts than ordinary thiamine can.'],
    ['q' => 'Does it have a smell?', 'a' => 'Benfotiamine itself has a faint sulfur note, lost inside the capsule.'],
    ['q' => 'Do I still need a multivitamin?', 'a' => 'GlucoseMax is not a multivitamin. Thrive is, and the two can be taken together.'],
  ],
  'refs' => [$ods('Thiamin', 'Thiamin'), ['PubMed: benfotiamine in healthy adults', 'https://pubmed.ncbi.nlm.nih.gov/33727798/'], ['PubMed: benfotiamine and thiamine absorption', 'https://pubmed.ncbi.nlm.nih.gov/24399744/']],
],

'alpha-lipoic-acid' => ['kind' => 'ingredient', 'ingredient' => 'alpha-lipoic-acid', 'title' => 'Alpha lipoic acid', 'kicker' => 'Blood sugar & metabolism',
  'summary' => 'An antioxidant the body makes in tiny amounts that works in both water and fat. GlucoseMax carries 300 mg; CellifeIQ includes it in its Tri-Glutathione Antioxidant Blend.',
  'sections' => [
    ['h' => 'What it is', 'p' => "Alpha lipoic acid is a small sulfur compound that every cell makes to help its mitochondria burn fuel. It is unusual among antioxidants in dissolving in both water and fat, so it reaches every part of a cell, and it helps recycle other antioxidants, including glutathione and vitamins C and E, after they have done their job."],
    ['h' => 'How the body uses it', 'p' => "Taken as a supplement it is absorbed quickly. It supports healthy glucose metabolism, insulin sensitivity already within the normal range and the body's antioxidant defenses.†"],
    ['h' => 'What the research found', 'p' => "In healthy adults, 600 mg a day for two months lowered markers of oxidative stress and slowed the oxidation of LDL. In trained men, eight days at 600 mg a day raised post-exercise glutathione by 40% and cut oxidative-damage markers by more than 30%. It is well tolerated at these amounts."],
    ['h' => 'The forms, and the one we use', 'p' => "Racemic (R/S) alpha lipoic acid, the standard, and R-lipoic acid, the natural isomer, which costs more. GlucoseMax uses 300 mg of alpha lipoic acid per serving; CellifeIQ includes it in the Tri-Glutathione Antioxidant Blend as a glutathione recycler."],
    ['h' => 'Who should ask a doctor first', 'p' => "Anyone on blood sugar medicines or thyroid medicines. Take it apart from mineral supplements, which it can bind."],
  ],
  'studied' => 'In trained men, 600 mg of alpha lipoic acid a day raised post-exercise glutathione by 40% within eight days. GlucoseMax carries it in every serving, and CellifeIQ in its Tri-Glutathione Antioxidant Blend.',
  'faq' => [
    ['q' => 'With or without food?', 'a' => 'GlucoseMax is taken with a meal for its other ingredients, and consistency matters most. Take it at the same meal every day.'],
    ['q' => 'Why is it in CellifeIQ too?', 'a' => 'Because it recycles glutathione. In CellifeIQ it is there for the cell\'s antioxidant system rather than for sugar.'],
    ['q' => 'Any side effects?', 'a' => 'Mild stomach upset in a few people, and a harmless change in urine smell. Rare skin reactions have been reported.'],
  ],
  'refs' => [['PubMed: alpha lipoic acid in healthy adults', 'https://pubmed.ncbi.nlm.nih.gov/10569644/'], ['PubMed: alpha lipoic acid in trained men', 'https://pubmed.ncbi.nlm.nih.gov/19617657/']],
],

'white-mulberry' => ['kind' => 'ingredient', 'ingredient' => 'white-mulberry', 'title' => 'White mulberry leaf', 'kicker' => 'Blood sugar & metabolism',
  'summary' => 'The leaf silkworms eat, standardized to 1% DNJ, a compound that slows the enzymes that break starch into sugar. GlucoseMax carries 200 mg.',
  'sections' => [
    ['h' => 'What it is', 'p' => "White mulberry has been grown in China for five thousand years to feed silkworms, and its leaf tea has been drunk for nearly as long. The leaf contains 1-deoxynojirimycin, DNJ, a sugar-shaped molecule that fits into the enzymes in the gut that cut starch into glucose and slows them down."],
    ['h' => 'How the body uses it', 'p' => "Taken with a meal, DNJ acts in the gut rather than the blood: it supports healthy blood sugar after meals, already within the normal range, by letting starch digest more gradually.† This is why it belongs with food."],
    ['h' => 'What the research found', 'p' => "Taken before a full meal, a white mulberry leaf extract supported a 30 to 33% smaller rise in blood sugar and a 31 to 38% smaller rise in insulin in healthy adults.† Other well-controlled trials in healthy adults have found the same smaller, slower rise after a starchy meal. It is well tolerated apart from occasional gas, which is what slower starch digestion does."],
    ['h' => 'The forms, and the one we use', 'p' => "Leaf tea, leaf powder and extracts standardized to DNJ. GlucoseMax uses 200 mg of leaf extract standardized to 1% DNJ per serving, taken with a meal."],
    ['h' => 'Who should ask a doctor first', 'p' => "Anyone on blood sugar medicines, including the ones that work the same way, so your doctor can watch for additive effects."],
  ],
  'studied' => 'Taken before a full meal, white mulberry leaf extract supported a 30 to 33% smaller rise in blood sugar in healthy adults.† GlucoseMax\'s white mulberry leaf is standardized to 1% DNJ and is taken with food.',
  'faq' => [
    ['q' => 'Does it matter when I take it?', 'a' => 'Yes. It works on the meal in your stomach. Take GlucoseMax with your largest starchy meal.'],
    ['q' => 'Is it the same as the mulberry fruit?', 'a' => 'No. The fruit is a nice berry; the leaf is where the DNJ is.'],
    ['q' => 'Will it cause gas?', 'a' => 'A little, in some people, at first. It settles as the gut adjusts.'],
  ],
  'refs' => [['PubMed: mulberry leaf extract and a full meal', 'https://pubmed.ncbi.nlm.nih.gov/38892603/']],
],

'chromium' => ['kind' => 'ingredient', 'ingredient' => 'chromium', 'title' => 'Chromium', 'kicker' => 'Blood sugar & metabolism',
  'summary' => 'A trace mineral tied to the normal action of insulin. GlucoseMax gives 200 mcg as picolinate; OnFire and Thrive carry it as polynicotinate.',
  'sections' => [
    ['h' => 'What it is', 'p' => "Chromium is a metal we need in microgram amounts, found in broccoli, grape juice, whole grains and meat. Because the body absorbs it poorly, supplements pair it with a carrier: picolinate and polynicotinate are the two forms the research mostly used."],
    ['h' => 'How the body uses it', 'p' => "Chromium is part of a small molecule that helps insulin do its job at the cell surface. It supports the normal action of insulin and healthy carbohydrate and fat metabolism.†"],
    ['h' => 'What the research found', 'p' => "In an eight-week trial in healthy overweight women with carbohydrate cravings, 1,000 mcg of chromium a day, as chromium picolinate, reduced food intake, hunger and fat cravings versus placebo. The NIH fact sheet summarizes the wider research."],
    ['h' => 'The forms, and the one we use', 'p' => "Picolinate, polynicotinate, chloride and yeast-bound. GlucoseMax uses 200 mcg of chromium picolinate; OnFire gives 100 mcg and Thrive 33 mcg as polynicotinate."],
    ['h' => 'Who should ask a doctor first', 'p' => "Anyone on blood sugar medicines or with kidney or liver conditions. Avoid taking several chromium products at once; OnFire's label says so."],
  ],
  'studied' => 'In an eight-week trial in healthy overweight women with carbohydrate cravings, chromium picolinate reduced food intake, hunger and fat cravings versus placebo. GlucoseMax gives 200 mcg of chromium picolinate a serving.',
  'faq' => [
    ['q' => 'Picolinate or polynicotinate?', 'a' => 'Both have research behind them and both are absorbed better than chromium chloride.'],
    ['q' => 'Can I take GlucoseMax and OnFire together?', 'a' => 'OnFire\'s label says to avoid taking it with other supplements high in chromium, and GlucoseMax carries 200 mcg. Ask your doctor before combining them.'],
    ['q' => 'Is it the chromium in chrome plating?', 'a' => 'Different form. Dietary chromium is trivalent and safe at these amounts; the industrial form is hexavalent and not in any food or supplement.'],
  ],
  'refs' => [$ods('Chromium', 'Chromium')],
],

'vitamin-d3' => ['kind' => 'ingredient', 'ingredient' => 'vitamin-d3', 'title' => 'Vitamin D3', 'kicker' => 'Daily nutrition',
  'summary' => 'The form of vitamin D the skin makes in sunlight. GlucoseMax and CellifeIQ each give 1,000 IU; Thrive adds a daily amount.',
  'sections' => [
    ['h' => 'What it is', 'p' => "Vitamin D is the one vitamin the body makes itself, from cholesterol in the skin under midday sun. Indoors, in winter, at higher latitudes, in darker skin, and past sixty, production drops, and surveys find a large share of American adults below the level the Institute of Medicine calls adequate. D3, cholecalciferol, is the form the skin makes; D2 is the plant form and is converted less efficiently."],
    ['h' => 'How the body uses it', 'p' => "The liver and kidneys convert D3 into a hormone that controls calcium absorption and reaches receptors in nearly every tissue. It supports bone and muscle health, normal immune function and healthy calcium levels.† It is fat-soluble, so take it with a meal."],
    ['h' => 'What the research found', 'p' => "Vitamin D is among the most studied nutrients on earth: bone density, falls in older adults, immune function, mood and more, in trials of thousands. The firmest findings are for bones, muscle and correcting low levels. The NIH fact sheet is a clear summary."],
    ['h' => 'The forms, and the one we use', 'p' => "D2 (ergocalciferol) and D3 (cholecalciferol), in drops, tablets and softgels. GlucoseMax and CellifeIQ each give 25 mcg (1,000 IU) of D3 per serving; Thrive gives 6.7 mcg as part of a daily multivitamin. Taken together they remain under the 4,000 IU daily upper limit for adults."],
    ['h' => 'Who should ask a doctor first', 'p' => "Anyone with a kidney condition, high calcium, sarcoidosis, or on digoxin or thiazide diuretics. If you already take a high-dose prescription D, count it in."],
  ],
  'studied' => 'The adult RDA is 600 to 800 IU and the upper limit 4,000 IU. One serving of GlucoseMax or CellifeIQ gives 1,000 IU.',
  'faq' => [
    ['q' => 'Should I get my level tested?', 'a' => 'It is a simple blood test and the only way to know. Many doctors include it in a yearly panel on request.'],
    ['q' => 'Can I take GlucoseMax and CellifeIQ together?', 'a' => 'Yes. That is 2,000 IU, half the upper limit, and within what many doctors suggest for adults in winter.'],
    ['q' => 'Why is it in a blood sugar formula?', 'a' => 'Vitamin D supports normal immune function and healthy calcium levels, and adequate D is part of normal metabolic health.†'],
  ],
  'refs' => [$ods('VitaminD', 'Vitamin D')],
],

'mct' => ['kind' => 'ingredient', 'ingredient' => 'mct', 'title' => 'MCT oil', 'kicker' => 'Metabolism & energy',
  'summary' => 'Medium-chain fats from coconut that the liver turns straight into energy. OnFire carries 35 mg alongside L-carnitine, inositol and chromium.',
  'sections' => [
    ['h' => 'What it is', 'p' => "Most dietary fat is long-chain and has to be packaged and shipped through the lymph before the body can use it. Medium-chain triglycerides, found in coconut and palm kernel oil, are short enough to go straight to the liver, which burns them for energy or turns them into ketones. That shortcut is why MCT oil became a staple of keto coffee."],
    ['h' => 'How the body uses it', 'p' => "MCTs are absorbed quickly and used for fuel rather than stored, supporting quick energy and weight loss as part of a diet and exercise program.† They are a food, and they work without any stimulant."],
    ['h' => 'What the research found', 'p' => "A review of the MCT research found that MCTs raise fat burning and energy expenditure and reduce food intake. In OnFire, MCT works alongside L-carnitine, garcinia and the rest of the formula."],
    ['h' => 'The forms, and the one we use', 'p' => "Liquid oil, powders made for stirring into coffee, and powdered MCT in capsules. OnFire carries 35 mg of MCT oil per serving within a formula built on chromium, inositol, L-carnitine, garcinia and a botanical blend."],
    ['h' => 'Who should ask a doctor first', 'p' => "MCT oil is gentle at OnFire's serving; take it with meals as the label directs."],
  ],
  'studied' => 'A review of the MCT research found that MCTs raise fat burning and energy expenditure and reduce food intake. OnFire pairs 35 mg of MCT with L-carnitine, the carrier that brings fats into the mitochondria to be burned for energy.†',
  'faq' => [
    ['q' => 'Does OnFire fit a keto plan?', 'a' => 'OnFire fits any diet and exercise program, keto included: MCT and L-carnitine support the body\'s use of fat for energy.†'],
    ['q' => 'Should I add MCT oil to my coffee as well?', 'a' => 'If you enjoy it, yes. Start with a teaspoon.'],
    ['q' => 'Is coconut oil the same?', 'a' => 'Coconut oil is about half MCTs. MCT oil is the medium chains on their own.'],
  ],
  'refs' => [['PubMed: a review of MCT research', 'https://pubmed.ncbi.nlm.nih.gov/20367215/']],
],

'turmeric' => ['kind' => 'ingredient', 'ingredient' => 'turmeric', 'title' => 'Turmeric (curcuminoids)', 'kicker' => 'Cells & antioxidants',
  'summary' => 'The golden curry root, extracted to 95% curcuminoids. In OnFire at 12.5 mg and in CellifeIQ\'s Tri-Glutathione Antioxidant Blend with black pepper and a phospholipid form.',
  'sections' => [
    ['h' => 'What it is', 'p' => "Turmeric has colored curries and dyed cloth across South Asia for thousands of years. The compounds that give it both color and activity are the curcuminoids, led by curcumin, and a good extract concentrates them to 95%. Curcumin is famously hard to absorb on its own, which is why serious formulas pair it with piperine from black pepper or bind it to a phospholipid."],
    ['h' => 'How the body uses it', 'p' => "Curcumin supports a healthy inflammatory response and the body's antioxidant defenses; it is one of the most studied plant compounds for both.† CellifeIQ includes turmeric root extract and a curcumin phospholipid in its Tri-Glutathione Antioxidant Blend together with black pepper extract, precisely for absorption."],
    ['h' => 'What the research found', 'p' => "Curcumin is one of the most researched plant compounds in the world. In a randomized, double-blind crossover study in people, curcuminoids bound to phospholipid were absorbed about 29 times better than the same curcuminoids taken plain."],
    ['h' => 'The forms, and the one we use', 'p' => "Ground spice, 95% extract, extract with piperine, phospholipid complexes and newer dispersible forms. CellifeIQ carries turmeric root extract and curcumin phospholipid with black pepper in its Tri-Glutathione Antioxidant Blend; OnFire carries 12.5 mg of 95% extract on its own line."],
    ['h' => 'Who should ask a doctor first', 'p' => "People on blood thinners, people with gallstones, and anyone about to have surgery. Piperine can also change how some medicines are absorbed; ask your pharmacist if your list is long."],
  ],
  'studied' => 'Curcuminoids bound to phospholipid were absorbed about 29 times better than plain curcuminoids in a randomized crossover study. CellifeIQ carries curcumin phospholipid with turmeric root extract in its Tri-Glutathione Antioxidant Blend. OnFire carries 12.5 mg of 95% turmeric root extract.',
  'faq' => [
    ['q' => 'Why the black pepper?', 'a' => 'Piperine slows the liver\'s clearing of curcumin, raising blood levels many-fold in the classic study.'],
    ['q' => 'Can I cook with turmeric as well?', 'a' => 'Please do; it is a lovely spice, and the fat and pepper in a curry help it absorb.'],
    ['q' => 'Will it stain?', 'a' => 'The spice stains everything yellow. The capsule stains nothing.'],
  ],
  'refs' => [['NIH NCCIH: Turmeric', 'https://www.nccih.nih.gov/health/turmeric'], ['PubMed: phospholipid curcumin absorption', 'https://pubmed.ncbi.nlm.nih.gov/21413691/']],
],

'glutathione' => ['kind' => 'ingredient', 'ingredient' => 'glutathione', 'title' => 'Glutathione', 'kicker' => 'Cells & antioxidants',
  'summary' => 'The body\'s own master antioxidant, made in every cell and falling with age. CellifeIQ supplies it two ways, as Opitac® reduced L-glutathione and Emothion® S-acetyl-L-glutathione, with NAC and TetraSOD® in its Tri-Glutathione Antioxidant Blend.',
  'sections' => [
    ['h' => 'What it is', 'p' => "Glutathione is three amino acids joined together, glutamate, cysteine and glycine, and every cell in the body makes it. It is the molecule cells spend to neutralize free radicals, to carry unwanted compounds out through the liver and to keep other antioxidants, including vitamins C and E, in working order. Levels are highest in young adults and decline with age, poor sleep and heavy drinking.\n\nIt was isolated in 1888 and has been studied ever since. CellifeIQ supplies it ready-made, in two forms."],
    ['h' => 'How the body uses it', 'p' => "The liver holds the largest store and uses glutathione to bind unwanted compounds so they can leave in bile. In every other cell it is the first line against oxidative stress. Supplemental glutathione supports the body's antioxidant system, its normal detoxification pathways and immune resilience.† Emothion, the S-acetyl form, carries an acetyl group that protects it through digestion and is removed inside the cell; NAC supplies the cysteine that is usually the limiting raw material for making more."],
    ['h' => 'What the research found', 'p' => "For years the textbook view was that oral glutathione does not raise levels. Then a six-month randomized trial in healthy adults showed otherwise: 250 mg and 1,000 mg a day of reduced glutathione raised glutathione in the blood at one, three and six months. At six months, levels in red cells, plasma and immune cells were up 30 to 35% at the higher dose, and a marker of oxidative stress fell at both doses. In a two-week trial in healthy men, 1 g of glutathione a day eased fatigue ratings and curbed the rise in blood lactate during an hour of cycling versus placebo. The research on NAC, the precursor the body uses to make its own, is large and long-standing."],
    ['h' => 'The forms, and the one we use', 'p' => "Reduced L-glutathione, S-acetyl-L-glutathione, liposomal glutathione, and precursors like NAC and glycine. CellifeIQ carries two branded forms together, Opitac reduced L-glutathione and Emothion S-acetyl-L-glutathione, with N-acetyl-L-cysteine, alpha lipoic acid and TetraSOD superoxide dismutase in its Tri-Glutathione Antioxidant Blend, plus selenium, the mineral the glutathione enzymes are built around."],
    ['h' => 'Who should ask a doctor first', 'p' => "Glutathione has a clean safety record. If you are pregnant, nursing, taking a prescription medicine or have a medical condition, ask your doctor first, as the CellifeIQ label says."],
  ],
  'studied' => 'In a six-month randomized trial, 250 mg and 1,000 mg a day of reduced glutathione raised glutathione levels in the blood, with red cells, plasma and immune cells up 30 to 35% at the higher dose. CellifeIQ carries reduced glutathione as Opitac®, beside Emothion® S-acetyl glutathione and NAC.',
  'faq' => [
    ['q' => 'Why glutathione two ways?', 'a' => 'Opitac® is reduced L-glutathione, the active form your cells use, made by yeast fermentation. Emothion® is S-acetyl-L-glutathione, and its acetyl group protects it through digestion. Together they bring glutathione in two ways, and NAC supplies the building block to make more.'],
    ['q' => 'How long until it matters?', 'a' => 'Steadily, with daily use: in the six-month trial, glutathione in the blood rose at one, three and six months.'],
  ],
  'refs' => [['PubMed: oral glutathione in healthy adults', 'https://pubmed.ncbi.nlm.nih.gov/24791752/'], ['PubMed: glutathione and exercise fatigue', 'https://pubmed.ncbi.nlm.nih.gov/25685110/']],
],

];
