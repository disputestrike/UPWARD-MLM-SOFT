<?php
/*
 * The research behind each bottle, from the owner's evidence material. CardioFlow: "UPWARD CardioFlow Pharmaceutical
 * Evidence Deck v3" (studies, numbers and references as the deck gives them; the deck's amounts match the printed
 * label). Each study has a headline (the big number and the result, the way IM8 and UMZU present research) and its
 * details (design, amount, finding, the CardioFlow amount, the reference). A study with a 'chart' is drawn on the Science
 * page the way LiveMax draws its glutathione study: the big result, bars to scale (study group against placebo or
 * baseline, each bar [label, value, shown]), what the bars measure, and the study note that goes in the footnote. The
 * numbers are the deck's own (45% = 32 vs 58; 41% = 191 → 113). Add a bottle when its evidence material is
 * supplied; never add a study that is not in the owner's material.
 *
 * What the Science page prints (m/standard.php, 2026-12-01). Every study stays in this file; four keys decide the page:
 *   'patients' => true   the trial was run in people being treated for a condition (diabetes, mixed hyperlipidemia,
 *                        heart failure). It is kept here as the record and left off the page: beside a Shop button a
 *                        patient trial reads as a disease claim for the bottle (the same rule as ingredient_studies.php).
 *   'higher_dose' => true  the trial gave several times the amount on the label (FAITH: aged garlic extract 1,200 mg a
 *                        day; CardioFlow prints 200 mg). Kept here as the record and left off the page the same way.
 *   'trial' => 'NAME'    two reports of one trial carry the same name and are printed, and counted, as one study.
 *   'key' + 'page'       a study in healthy adults at the bottle's own amount: 'key' is the ingredient's key in
 *                        ingredients.php and 'page' the plain record the Science page prints beside the bottle.
 */
return [
  'UPW-CARDIOFLOW-60' => [
    'title' => 'The research behind CardioFlow',
    'lead' => 'Five clinically studied ingredients, each chosen for healthy blood flow, vascular health and heart energy.',
    'footnote' => 'The studies evaluated CardioFlow\'s ingredients; study amounts and participants vary from study to study. Individual results vary.',
    'studies' => [
      ['ingredient' => 'Nattokinase', 'stat' => '2,000 FU', 'stat_label' => 'the amount used in clinical research, and the amount in CardioFlow',
       'h' => 'A single 2,000 FU dose raised healthy-circulation markers within hours.',
       'design' => 'Double-blind crossover study in 12 healthy young men after a single 2,000 FU dose.',
       'dose' => 'Nattokinase 2,000 FU.',
       'finding' => 'D-dimer rose 44.5% at 6 hours and fibrin degradation products 21.2% at 4 hours versus baseline: markers of the body\'s natural fibrinolytic activity, within normal ranges.',
       'ours' => 'CardioFlow carries nattokinase 2,000 FU per serving.',
       'cite' => 'Kurosawa Y, et al. Sci Rep. 2015;5:11601.', 'doi' => '10.1038/srep11601',
       'key' => 'nattokinase',
       /* checked against PubMed 2026-12-02 (PMID 26109079): design, people, amount, blood drawn at 2, 4, 6 and 8 hours */
       'page' => ['pmid' => 26109079, 'journal' => 'Scientific Reports', 'year' => 2015, 'design' => 'Double-blind, placebo-controlled crossover study', 'participants' => '12 healthy young men',
         'dose' => 'One 2,000 FU dose', 'duration' => '', 'measured' => 'Blood markers of the body\'s natural fibrinolytic activity, over the 8 hours after the dose',
         'unit' => 'FU means fibrinolytic units, the standard measure of nattokinase activity.'],
       'chart' => ['big' => '+44.5%', 'say' => 'in a healthy-circulation marker within 6 hours of one 2,000 FU dose.', 'match' => '2,000 FU, the same amount as in CardioFlow',
         'bars' => [['D-dimer, 6 hours', 44.5, '+44.5%'], ['Fibrin degradation products, 4 hours', 21.2, '+21.2%']],
         'caption' => 'Two markers of the body\'s natural fibrinolytic activity, change from before the dose; both stayed within normal ranges.',
         'note' => 'Nattokinase: double-blind crossover study, 12 healthy men, one 2,000 FU dose, the amount in CardioFlow (Kurosawa 2015).']],
      ['ingredient' => 'Aged garlic extract + CoQ10', 'stat' => '12 months', 'stat_label' => 'randomized, placebo-controlled trial',
       'h' => 'Aged garlic with CoQ10 slowed coronary calcium build-up versus placebo.',
       'design' => 'Randomized, placebo-controlled trial in 65 firefighters at intermediate cardiovascular risk, 12 months.',
       'dose' => 'Aged garlic extract 1,200 mg + CoQ10 120 mg a day.',
       'finding' => 'Coronary calcium progressed less with aged garlic and CoQ10 than with placebo (32 ± 6 vs 58 ± 8; P = 0.01). C-reactive protein changed −0.12 mg/L vs +0.91 mg/L (P < 0.05).',
       'ours' => 'CardioFlow carries aged garlic extract 200 mg and CoQ10 100 mg per serving.',
       'cite' => 'Zeb I, et al. J Cardiovasc Dis Res. 2012;3(3):185–190.', 'doi' => '10.4103/0975-3583.98883', 'trial' => 'FAITH', 'higher_dose' => true,
       'chart' => ['big' => '45% less', 'say' => 'coronary calcium build-up than placebo over 12 months, with aged garlic extract and CoQ10.',
         'bars' => [['Aged garlic + CoQ10', 32, '32'], ['Placebo', 58, '58']],
         'caption' => 'Coronary calcium build-up over 12 months (progression score; lower is healthier).',
         'note' => 'Aged garlic extract + CoQ10: randomized, placebo-controlled trial, 65 adults at intermediate cardiovascular risk, 1,200 mg + 120 mg a day for 12 months; CardioFlow carries 200 mg + 100 mg (Zeb 2012).']],
      ['ingredient' => 'Aged garlic extract + CoQ10', 'stat' => 'FAITH', 'stat_label' => 'randomized clinical trial',
       'h' => 'Aged garlic with CoQ10 improved vascular elasticity and endothelial function.',
       'design' => 'The FAITH randomized clinical trial of aged garlic extract with coenzyme Q10.',
       'dose' => 'Aged garlic extract with CoQ10 daily.',
       'finding' => 'The trial reported beneficial effects of aged garlic extract and CoQ10 on vascular elasticity and endothelial function, the flexibility and lining of the blood vessels.',
       'ours' => 'CardioFlow carries aged garlic extract 200 mg and CoQ10 100 mg per serving.',
       'cite' => 'Larijani VN, et al. Nutrition. 2013;29(1):71–75.', 'doi' => '10.1016/j.nut.2012.03.016', 'trial' => 'FAITH', 'higher_dose' => true],
      ['ingredient' => 'Aged garlic extract', 'stat' => '−0.2 vs +2.5', 'stat_label' => 'low-attenuation plaque, aged garlic vs placebo, 12 months',
       'h' => 'Aged garlic extract supported healthier arteries in a 12-month double-blind trial.',
       'design' => 'Randomized, double-blind, placebo-controlled trial in adults with diabetes: 80 enrolled, 66 completed, 12 months.',
       'dose' => 'Aged garlic extract 2,400 mg a day.',
       'finding' => 'Normalized low-attenuation coronary plaque changed −0.2 with aged garlic vs +2.5 with placebo (P = 0.0415).',
       'ours' => 'CardioFlow carries aged garlic extract 200 mg plus high-allicin-yield garlic powder 250 mg per serving.',
       'cite' => 'Shaikh K, et al. Exp Ther Med. 2020;19(2):1457–1461.', 'doi' => '10.3892/etm.2019.8371', 'patients' => true],
      ['ingredient' => 'Citrus bergamot polyphenolic fraction', 'stat' => '191 → 113', 'stat_label' => 'LDL cholesterol, mg/dL, in 30 days',
       'h' => 'Bergamot polyphenols supported healthy cholesterol in 30 days.',
       'design' => 'Prospective, parallel-group, placebo-controlled study in 77 adults with mixed hyperlipidemia, 30 days.',
       'dose' => 'Bergamot polyphenolic fraction 1,000 mg a day.',
       'finding' => 'Total cholesterol 278 → 191 mg/dL, LDL 191 → 113 mg/dL and triglycerides 238 → 165 mg/dL; values in the placebo arm changed little (278 → 275, 191 → 190, 238 → 235).',
       'ours' => 'CardioFlow carries bergamot polyphenolic fraction 300 mg per serving.',
       'cite' => 'Gliozzi M, et al. Int J Cardiol. 2013;170(2):140–145.', 'doi' => '10.1016/j.ijcard.2013.08.125', 'patients' => true,
       'chart' => ['big' => '−41%', 'say' => 'LDL cholesterol in 30 days with bergamot polyphenols. On placebo it barely moved.',
         'bars' => [['Bergamot polyphenols', 40.8, '−41%'], ['Placebo', 0.5, '−0.5%']],
         'caption' => 'Fall in LDL cholesterol over 30 days (191 → 113 mg/dL with bergamot, 191 → 190 mg/dL on placebo).',
         'note' => 'Bergamot polyphenols: placebo-controlled study, 77 adults with high cholesterol, 1,000 mg a day for 30 days; CardioFlow carries 300 mg (Gliozzi 2013).']],
      ['ingredient' => 'Coenzyme Q10', 'stat' => '2 years', 'stat_label' => 'randomized trial, Q-SYMBIO',
       'h' => 'CoQ10, the fuel of heart-cell energy, studied over two years.',
       'design' => 'Q-SYMBIO: randomized trial in 420 adults with chronic heart failure on standard care, 2 years.',
       'dose' => 'CoQ10 300 mg a day.',
       'finding' => 'Major adverse cardiovascular events were 15% with CoQ10 vs 26% with placebo, underlining CoQ10\'s role in the heart\'s energy.',
       'ours' => 'CardioFlow carries CoQ10 100 mg per serving.',
       'cite' => 'Mortensen SA, et al. JACC Heart Fail. 2014;2(6):641–649.', 'doi' => '10.1016/j.jchf.2014.06.008', 'patients' => true],
    ],
    'caution' => 'If you take an anticoagulant, an antiplatelet medicine, aspirin or blood-pressure medicine, or have surgery planned, ask your doctor before taking CardioFlow.',
  ],
];
