<?php
declare(strict_types=1);
/* Learn articles, ingredients A: heart and circulation. Structure/function wording only; every support
   statement carries †. Amounts quoted are the printed ones (database/seed/supplement_facts.php); study findings
   are PubMed-checked results. 'studied' is the findings line printed beside the bottles that carry the ingredient. */
$pm = static fn(string $term) => ['PubMed: '.$term, 'https://pubmed.ncbi.nlm.nih.gov/?term='.rawurlencode($term)];
return [

'nattokinase' => ['kind' => 'ingredient', 'ingredient' => 'nattokinase', 'title' => 'Nattokinase', 'kicker' => 'Heart & circulation',
  'summary' => 'An enzyme from fermented soybeans, measured in fibrinolytic units. CardioFlow carries 2,000 FU a serving.',
  'sections' => [
    ['h' => 'What it is', 'p' => "Natto is a breakfast food in Japan: soybeans fermented with a bacterium called Bacillus subtilis until they turn sticky and pungent. In the 1980s a researcher noticed that the fermentation produces an enzyme that breaks down fibrin, the protein mesh that holds a blood clot together. He named it nattokinase.\n\nSupplement makers now grow the same bacterium on soy, purify the enzyme and measure its activity in fibrinolytic units, or FU. The number of milligrams tells you little; the FU count tells you how active the enzyme is."],
    ['h' => 'How the body uses it', 'p' => "Your blood has its own fibrin-clearing system, which keeps circulation flowing while still letting a cut clot. Nattokinase lends that system a hand. Taken in a capsule, some of the enzyme is absorbed and the rest works in the gut. Either way the goal is the same: normal blood flow and the healthy circulation an active day depends on.†"],
    ['h' => 'What the research found', 'p' => "In a randomized, double-blind, placebo-controlled crossover study in 12 healthy young men, a single 2,000 FU dose of nattokinase raised markers of the body's natural fibrinolytic activity within hours, with every value staying in the normal range."],
    ['h' => 'The forms, and the one we use', 'p' => "Nattokinase is sold as capsules and tablets, nearly always labeled in FU. 2,000 FU a day is the amount the Japan Nattokinase Association recommends, and it is what two CardioFlow capsules deliver. Some products use 100 mg as a shorthand; that can mean anywhere from 1,000 to 2,000 FU, so the FU line on the label is the one to compare."],
    ['h' => 'Who should ask a doctor first', 'p' => "Anyone taking a blood thinner, daily aspirin or an antiplatelet medicine, anyone with a bleeding disorder, and anyone with surgery coming up. Stop two weeks before a planned operation unless your surgeon says otherwise. Not for pregnancy or nursing without medical advice."],
  ],
  'studied' => 'In 12 healthy young men, a single dose of nattokinase raised markers of the body\'s natural fibrinolytic activity within hours, with every value staying in the normal range. CardioFlow gives 2,000 FU in every two-capsule serving.',
  'faq' => [
    ['q' => 'Do I need to take it on an empty stomach?', 'a' => 'Take it with a meal, as the label directs. Breakfast keeps the habit simple and is easy on the stomach.'],
    ['q' => 'Is it the same as eating natto?', 'a' => 'Natto contains the enzyme, but the amount varies from batch to batch and the taste is a hurdle for many people. The capsule gives a measured 2,000 FU with no flavor.'],
  ],
  'refs' => [$pm('nattokinase')],
],

'aged-garlic' => ['kind' => 'ingredient', 'ingredient' => 'aged-garlic', 'title' => 'Aged garlic extract', 'kicker' => 'Heart & circulation',
  'summary' => 'Garlic aged for months until its harsh sulfur turns into S-allyl-cysteine. PressBalance is standardized to 1% SAC: 400 mg of extract, 4 mg of SAC, per serving.',
  'sections' => [
    ['h' => 'What it is', 'p' => "Fresh garlic gets its bite from allicin, a compound that is unstable, hard on the stomach and gone within hours. Age garlic for many months in a controlled room and something else happens: the sulfur compounds settle into S-allyl-cysteine, or SAC, which is stable, water-soluble and odorless.\n\nSAC is what most of the modern garlic research measures, because it survives processing and can be counted. A standardized extract tells you how much SAC is in each serving instead of hoping the garlic was fresh."],
    ['h' => 'How the body uses it', 'p' => "SAC is absorbed well and stays in the blood for hours. It supports the relaxation of the blood-vessel lining and the body's own antioxidant defenses, both of which feed into healthy blood pressure already within the normal range and overall cardiovascular wellness.† Unlike raw garlic, it does not leave the smell on your breath."],
    ['h' => 'What the research found', 'p' => "Aged garlic extract is one of the most studied garlic preparations. In a 12-week randomized, double-blind, placebo-controlled trial in 75 middle-aged recreational endurance athletes, those on aged garlic extract held 11.8 more watts at their lactate threshold than the placebo group. They also recovered from exercise 0.6 days sooner.†"],
    ['h' => 'The forms, and the one we use', 'p' => "Garlic supplements come as raw powder, oil, 'odorless' tablets and aged extract. They are not interchangeable: raw powder is judged by allicin yield, aged extract by SAC. PressBalance uses 400 mg of aged extract standardized to 1% SAC, so each two-capsule serving carries 4 mg of SAC. CardioFlow pairs 200 mg of SAC-standardized aged extract with 250 mg of high-allicin garlic powder, covering both chemistries."],
    ['h' => 'Who should ask a doctor first', 'p' => "People on blood thinners or antiplatelet medicines, anyone with surgery scheduled, and anyone taking blood pressure medication, because the effects can add up. Garlic allergy is rare but real."],
  ],
  'studied' => 'Over 12 weeks, middle-aged endurance athletes on aged garlic extract held 11.8 more watts at their lactate threshold than the placebo group, and recovered from exercise 0.6 days sooner.† PressBalance\'s aged garlic is standardized to 1% S-allyl-L-cysteine, providing 4 mg of SAC per serving.',
  'faq' => [
    ['q' => 'Why not just eat garlic?', 'a' => 'You can, and we would not talk you out of it. Fresh garlic gives you allicin for an hour or two; the aged extract gives a measured dose of SAC every day without the breath.'],
    ['q' => 'Will it smell?', 'a' => 'No. Aging removes the volatile sulfur compounds that cause garlic breath, and the capsule contains none of them.'],
    ['q' => 'How long before I notice anything?', 'a' => 'Aged garlic works with daily use. Take it every day.'],
  ],
  'refs' => [['NIH NCCIH: Garlic', 'https://www.nccih.nih.gov/health/garlic'], $pm('aged garlic extract')],
],

'citrus-bergamot' => ['kind' => 'ingredient', 'ingredient' => 'citrus-bergamot', 'title' => 'Citrus bergamot', 'kicker' => 'Heart & circulation',
  'summary' => 'The polyphenol fraction of a citrus fruit grown almost only in Calabria, Italy. CardioFlow carries 300 mg per serving.',
  'sections' => [
    ['h' => 'What it is', 'p' => "Bergamot is the fruit whose peel oil scents Earl Grey tea. It grows in a narrow strip of the Calabrian coast and almost nowhere else. The juice and peel are rich in flavonoids with long names, naringin, neohesperidin, brutieridin and melitidin, and the last two are found in few other foods.\n\nA 'polyphenolic fraction' is the juice concentrated and standardized for those flavonoids, so each capsule delivers a known amount instead of a glass of very bitter juice."],
    ['h' => 'How the body uses it', 'p' => "Brutieridin and melitidin have a structure that resembles the body's own signals for fat handling, which is why researchers took interest. The fraction is taken as supporting healthy cholesterol levels already within the normal range and as an antioxidant for the blood vessels.†"],
    ['h' => 'What the research found', 'p' => "Bergamot's research centers on the flavonoids that set the fruit apart, brutieridin and melitidin among them, and its polyphenolic fraction is taken to support healthy total cholesterol, LDL and triglyceride levels already within the normal range.†"],
    ['h' => 'The forms, and the one we use', 'p' => "Bergamot is sold as juice powder, peel extract and standardized polyphenolic fraction; the fraction gives a known amount of flavonoids in every capsule. CardioFlow carries 300 mg of the polyphenolic fraction per serving, beside garlic, nattokinase and CoQ10."],
    ['h' => 'Who should ask a doctor first', 'p' => "Anyone taking a cholesterol medicine, so the two are not working on the same thing without your doctor knowing. Grapefruit-type interactions have not been a feature of bergamot fraction studies, but if you have been told to avoid grapefruit, ask."],
  ],
  'studied' => 'Citrus bergamot\'s polyphenolic fraction supports healthy cholesterol levels already within the normal range.† CardioFlow carries 300 mg in every serving, alongside nattokinase, garlic and CoQ10.',
  'faq' => [
    ['q' => 'Is this the same as bergamot essential oil?', 'a' => 'No. The oil is pressed from the peel for perfume and tea; the supplement is the juice and peel flavonoids, with no oil.'],
    ['q' => 'Does it taste of citrus?', 'a' => 'The capsule has no taste. The fraction itself is intensely bitter, which is why nobody drinks it.'],
  ],
  'refs' => [$pm('bergamot polyphenolic fraction')],
],

'coq10' => ['kind' => 'ingredient', 'ingredient' => 'coq10', 'title' => 'Coenzyme Q10', 'kicker' => 'Heart & circulation',
  'summary' => 'The molecule every cell uses to turn food into energy. The body makes less with age. PressBalance and CardioFlow each carry 100 mg per serving.',
  'sections' => [
    ['h' => 'What it is', 'p' => "Coenzyme Q10 sits in the inner membrane of the mitochondria, the parts of a cell that make its energy, and shuttles electrons along the chain that produces ATP. Every cell has it; the heart, which never rests, has the most.\n\nThe body makes its own CoQ10, but production falls from the forties onward, and some cholesterol medicines lower it further because they block the same pathway. That is why it became one of the most common supplements for adults past fifty."],
    ['h' => 'How the body uses it', 'p' => "Taken as a supplement, CoQ10 is absorbed with fat, which is why the label says take it with a meal. In the body it supports cellular energy production and acts as a fat-soluble antioxidant, protecting the membranes it lives in.† The heart muscle, with its heavy energy demand, is where people most often think of it."],
    ['h' => 'What the research found', 'p' => "CoQ10 has decades of research behind it, in older adults and in people with heavy physical demands. In a placebo-controlled trial, 300 mg a day eased fatigue and helped hold sprint speed through a long cycling task. In elite kendo athletes, 300 mg a day lowered muscle-damage markers and lipid peroxides versus placebo during six days of intense training. It is well tolerated, even at higher amounts."],
    ['h' => 'The forms, and the one we use', 'p' => "CoQ10 comes as ubiquinone, the oxidized form, and ubiquinol, the reduced form, in powders, oil softgels and microencapsulated powders made to disperse in water. PressBalance uses 100 mg of microencapsulated CoQ10 in a plant capsule; CardioFlow carries 100 mg; OnFire adds 2.5 mg to its metabolism formula. Taking any form with food is what matters most for absorption."],
    ['h' => 'Who should ask a doctor first', 'p' => "People on warfarin, because CoQ10 is chemically related to vitamin K and can interfere; people on blood pressure or blood sugar medicines, so the doctor can watch for additive effects; and anyone pregnant or nursing."],
  ],
  'studied' => 'In a placebo-controlled trial in healthy volunteers, 300 mg of CoQ10 a day eased fatigue and helped hold sprint speed through a long cycling task. PressBalance and CardioFlow each carry CoQ10 in every serving.',
  'faq' => [
    ['q' => 'Ubiquinone or ubiquinol: does it matter?', 'a' => 'The body converts between the two constantly. Microencapsulated ubiquinone taken with food absorbs well, which is why PressBalance uses it.'],
    ['q' => 'Will I feel it?', 'a' => 'CoQ10 works at the level of cellular energy, building with daily use. Take it every day with a meal.'],
  ],
  'refs' => [['NIH NCCIH: Coenzyme Q10', 'https://www.nccih.nih.gov/health/coenzyme-q10'], $pm('coenzyme Q10 supplementation')],
],

'hibiscus' => ['kind' => 'ingredient', 'ingredient' => 'hibiscus', 'title' => 'Hibiscus', 'kicker' => 'Heart & circulation',
  'summary' => 'The deep red calyx of the roselle flower, the plant behind hibiscus tea and agua de jamaica. PressBalance carries 300 mg of extract per serving.',
  'sections' => [
    ['h' => 'What it is', 'p' => "Hibiscus sabdariffa, roselle, is grown across Mexico, Egypt, West Africa and Southeast Asia, and nearly every one of those places drinks it: agua de jamaica in Mexico, karkade in Egypt, bissap and sorrel across Africa and the Caribbean. The part used is the calyx, the fleshy red cup around the seed pod, dried and steeped.\n\nIts color comes from anthocyanins, the same family of pigments as in blueberries, alongside organic acids that give the sour taste."],
    ['h' => 'How the body uses it', 'p' => "The anthocyanins and acids are absorbed within a couple of hours. Hibiscus is taken to support healthy blood pressure already within the normal range and to add to the body's antioxidant defenses.† It is also a mild diuretic, which is part of why the tea is so refreshing."],
    ['h' => 'What the research found', 'p' => "In a six-month randomized crossover trial in 39 healthy adults, a roselle drink supported healthy blood pressure and raised antioxidant markers, glutathione and superoxide dismutase among them.† In a crossover study in healthy volunteers, hibiscus extract raised the blood's antioxidant power and lowered a urinary marker of oxidative stress."],
    ['h' => 'The forms, and the one we use', 'p' => "Loose calyces, tea bags, powders and standardized extracts. A cup of tea is hard to compare with a capsule because steeping time changes the amount. PressBalance uses 300 mg of hibiscus extract per serving so the amount is the same every day, without the sugar most recipes add."],
    ['h' => 'Who should ask a doctor first', 'p' => "Anyone on blood pressure medication (the effects can add up), anyone with low blood pressure, and anyone pregnant. Hibiscus can also affect how some medicines are processed; if you take a long list, show it to your pharmacist."],
  ],
  'studied' => 'In a six-month trial in 39 healthy adults, a hibiscus drink supported healthy blood pressure and raised antioxidant markers.† PressBalance carries 300 mg of Hibiscus sabdariffa extract in every serving.',
  'faq' => [
    ['q' => 'Is this the same hibiscus as in the garden?', 'a' => 'Different species. Garden hibiscus is ornamental; roselle is the food plant with the edible red calyx.'],
    ['q' => 'Why a capsule instead of tea?', 'a' => 'Every PressBalance serving delivers the same 300 mg of hibiscus extract without any brewing, alongside five more circulation-focused ingredients.'],
    ['q' => 'Does it stain?', 'a' => 'The tea stains everything. The capsule stains nothing.'],
  ],
  'refs' => [$pm('Hibiscus sabdariffa')],
],

'beetroot' => ['kind' => 'ingredient', 'ingredient' => 'beetroot', 'title' => 'Beetroot (nitrate)', 'kicker' => 'Heart & circulation',
  'summary' => 'Beets concentrated for their natural nitrate, which the body turns into nitric oxide. PressBalance carries 100 mg of nitrate-standardized extract.',
  'sections' => [
    ['h' => 'What it is', 'p' => "Beetroot stores nitrate from the soil in its root, more than almost any other common vegetable. Nitrate is the reason endurance athletes started drinking beet juice before events in the 2010s, and the reason sports scientists wrote a great many papers about it.\n\nA nitrate-standardized extract is beetroot dried and concentrated so the nitrate content is known, rather than depending on the soil the beet grew in."],
    ['h' => 'How the body uses it', 'p' => "Bacteria on the tongue reduce dietary nitrate to nitrite; the body then turns nitrite into nitric oxide, a gas that signals blood vessels to relax. That is the whole story in one sentence, and it is why beetroot is taken to support healthy circulation and vascular tone.† Mouthwash that kills those tongue bacteria blunts the effect, which tells you how real the pathway is."],
    ['h' => 'What the research found', 'p' => "Dozens of trials, many in athletes, have measured exercise efficiency and blood pressure after dietary nitrate from beetroot. Its effects on exercise efficiency and on healthy blood pressure within the normal range are among the best-replicated findings in sports nutrition.†"],
    ['h' => 'The forms, and the one we use', 'p' => "Juice, juice shots, powders and extracts, with nitrate content ranging from unknown to standardized. PressBalance uses 100 mg of nitrate-standardized beetroot extract per serving, working alongside aged garlic and hibiscus."],
    ['h' => 'Who should ask a doctor first', 'p' => "Anyone on blood pressure medicines or nitrate medicines for the heart, and anyone prone to kidney stones, because beets are high in oxalate. Pink urine after beets is harmless and common."],
  ],
  'studied' => 'Dietary nitrate from beetroot has been tested in dozens of trials, many in athletes, for exercise efficiency and healthy circulation.† PressBalance carries 100 mg of nitrate-standardized beetroot extract per serving.',
  'faq' => [
    ['q' => 'Why beetroot in PressBalance?', 'a' => 'Beetroot is one of nature\'s richest sources of dietary nitrate, which the body turns into nitric oxide, the molecule that helps blood vessels relax. In PressBalance it works alongside aged garlic and hibiscus for healthy circulation.†'],
    ['q' => 'Why does mouthwash matter?', 'a' => 'The first step happens on the tongue. Antibacterial mouthwash right after taking beetroot removes the bacteria that do it.'],
    ['q' => 'Is pink urine a problem?', 'a' => 'No. It is the beet pigment passing through, and it happens to about one person in ten.'],
  ],
  'refs' => [$pm('dietary nitrate beetroot')],
],

'olive-leaf' => ['kind' => 'ingredient', 'ingredient' => 'olive-leaf', 'title' => 'Olive leaf', 'kicker' => 'Heart & circulation',
  'summary' => 'The leaf of the olive tree, home of oleuropein, the polyphenol that gives good olive oil its bite. PressBalance carries 200 mg of extract.',
  'sections' => [
    ['h' => 'What it is', 'p' => "The Mediterranean has used olive leaves as a tea for centuries, long before anyone isolated oleuropein, the bitter compound that protects the tree from insects and gives peppery olive oil its throat catch. The leaf contains far more of it than the oil."],
    ['h' => 'How the body uses it', 'p' => "Oleuropein and its breakdown product hydroxytyrosol are absorbed and act as antioxidants in the blood. Olive leaf is taken to support vascular health and healthy blood pressure already within the normal range.†"],
    ['h' => 'What the research found', 'p' => "In a randomized, double-blind, placebo-controlled crossover trial in 18 healthy adults, a single dose of olive leaf extract lowered an arterial stiffness index and the production of IL-8, an inflammatory signal, versus a matched control. Olive polyphenols sit at the heart of the Mediterranean diet, one of the most studied ways of eating in the world."],
    ['h' => 'The forms, and the one we use', 'p' => "Teas, tinctures and extracts standardized to a percentage of oleuropein. PressBalance uses 200 mg of olive leaf extract per serving alongside aged garlic, hibiscus, beetroot, L-theanine and CoQ10."],
    ['h' => 'Who should ask a doctor first', 'p' => "People on blood pressure or blood sugar medicines, where effects can add up, and anyone pregnant or nursing."],
  ],
  'studied' => 'In a randomized, double-blind crossover trial in 18 healthy adults, a single dose of olive leaf extract lowered an arterial stiffness index versus a matched control.† PressBalance carries 200 mg of olive leaf extract per serving.',
  'faq' => [
    ['q' => 'What about olive oil?', 'a' => 'Extra-virgin olive oil is a wonderful daily habit, and the leaf carries much more oleuropein by weight. The two work well together.'],
    ['q' => 'Does it taste bitter?', 'a' => 'The leaf tea is bitter; the capsule has no taste.'],
    ['q' => 'Is it a stimulant?', 'a' => 'No. There is no caffeine or anything like it in olive leaf.'],
  ],
  'refs' => [$pm('olive leaf extract oleuropein')],
],

'l-theanine' => ['kind' => 'ingredient', 'ingredient' => 'l-theanine', 'title' => 'L-Theanine', 'kicker' => 'Heart & circulation',
  'summary' => 'The amino acid that makes a cup of green tea feel calm rather than jittery. PressBalance carries 200 mg per serving.',
  'sections' => [
    ['h' => 'What it is', 'p' => "Theanine is found almost nowhere except tea leaves and one mushroom. It is the reason tea and coffee feel different despite both containing caffeine: tea comes with a compound that smooths the edges. It was identified in Japan in 1949 and has been used in drinks there for decades."],
    ['h' => 'How the body uses it', 'p' => "L-theanine crosses into the brain within about an hour and nudges the brain's activity toward the relaxed, alert pattern seen in people at rest with their eyes closed. It supports relaxation and a calm response to everyday stress without drowsiness.† It is in PressBalance because a calmer response to stress is part of a healthy cardiovascular picture."],
    ['h' => 'What the research found', 'p' => "In a four-week randomized trial, 200 mg of L-theanine a day improved sleep quality, stress-related scores, verbal fluency and executive function in healthy adults. Other trials in healthy adults have found calmer self-ratings and a steadier heart rate under pressure. It has a clean safety record."],
    ['h' => 'The forms, and the one we use', 'p' => "Capsules, powders and functional drinks, usually 100 to 200 mg. PressBalance gives 200 mg per serving."],
    ['h' => 'Who should ask a doctor first', 'p' => "People on blood pressure or sedative medicines, so the doctor can account for a mild additive effect, and anyone pregnant or nursing."],
  ],
  'studied' => 'In a four-week randomized trial in healthy adults, 200 mg of L-theanine a day improved sleep quality and stress-related scores. PressBalance carries L-theanine in every serving.',
  'faq' => [
    ['q' => 'Will it make me sleepy?', 'a' => 'No. Theanine relaxes without sedating; people take it during the workday.'],
    ['q' => 'Does it cancel caffeine?', 'a' => 'It softens the jitters while keeping the alertness, which is why the two are so often combined.'],
    ['q' => 'How much is in a cup of tea?', 'a' => 'Roughly 20 to 40 mg. A serving of PressBalance has about the theanine of five to ten cups.'],
  ],
  'refs' => [$pm('L-theanine stress')],
],

'garlic-powder' => ['kind' => 'ingredient', 'ingredient' => 'garlic-powder', 'title' => 'High-allicin garlic powder', 'kicker' => 'Heart & circulation',
  'summary' => 'Garlic dried in a way that preserves its allicin potential. CardioFlow carries 250 mg beside 200 mg of aged garlic extract.',
  'sections' => [
    ['h' => 'What it is', 'p' => "Crush a clove and an enzyme turns alliin into allicin, the sharp compound that makes garlic garlic. Allicin is short-lived, so a powder is judged by its 'allicin yield': how much it can produce when the capsule dissolves. High-yield powder is dried gently to keep the enzyme alive."],
    ['h' => 'How the body uses it', 'p' => "Allicin and its sulfur relatives are absorbed and converted quickly. Garlic has been taken for the heart and circulation across every culture that grows it, and the powder is included to support cardiovascular wellness alongside the aged extract's SAC.†"],
    ['h' => 'What the research found', 'p' => "In a study of 101 healthy adults aged 50 to 80 who had taken standardized garlic powder every day for two years or more, the aorta was more elastic than in 101 matched adults who had not, and it stiffened less with age."],
    ['h' => 'The forms, and the one we use', 'p' => "Raw cloves, oil macerates, enteric-coated tablets and powders. CardioFlow combines 250 mg of high-allicin-yield powder with 200 mg of SAC-standardized aged extract so the two garlic chemistries are both present."],
    ['h' => 'Who should ask a doctor first', 'p' => "Anyone on blood thinners or antiplatelet medicines, or with surgery planned; garlic is one of the best-known supplements to pause beforehand."],
  ],
  'studied' => 'Healthy adults aged 50 to 80 who had taken standardized garlic powder every day for two years or more had more elastic aortas than matched adults who had not.† CardioFlow carries 250 mg of high-allicin-yield garlic powder and 200 mg of SAC-standardized aged garlic extract per serving.',
  'faq' => [
    ['q' => 'Will this one smell?', 'a' => 'Mildly, for some people, because allicin is the smell. The aged extract in the same capsule does not.'],
    ['q' => 'Why both kinds of garlic?', 'a' => 'They are chemically different: allicin from fresh garlic, SAC from aged. Research exists on each, so CardioFlow carries both.'],
    ['q' => 'Can I take it with CardioFlow\'s nattokinase?', 'a' => 'They are in the same capsule by design. The question to ask your doctor is about prescription blood thinners, not the two ingredients together.'],
  ],
  'refs' => [['NIH NCCIH: Garlic', 'https://www.nccih.nih.gov/health/garlic']],
],

];
