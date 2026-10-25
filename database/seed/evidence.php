<?php
/*
 * Ingredient-level evidence by bottle, from the owner's evidence material. CardioFlow: "UPWARD CardioFlow Pharmaceutical
 * Evidence Deck v3" (studies, numbers and references transcribed as the deck gives them; the deck's amounts match the
 * printed label). Each study evaluated an ingredient, not the finished bottle, and says so beside its numbers.
 * Add a bottle here when its evidence material is supplied; never add a study that is not in the owner's material.
 */
return [
  'UPW-CARDIOFLOW-60' => [
    'title' => 'CardioFlow: the ingredient studies',
    'note' => 'Ingredient-level evidence. None of these studies evaluated CardioFlow itself at its labelled doses, and CardioFlow has not been tested as a finished formulation in a clinical trial. Study doses, people and durations differ from the label.',
    'studies' => [
      ['ingredient' => 'Aged garlic extract + CoQ10', 'h' => 'Aged garlic with CoQ10: a 12-month randomized trial',
       'design' => 'Randomized, placebo-controlled trial in 65 firefighters at intermediate cardiovascular risk, 12 months.',
       'dose' => 'Aged garlic extract 1,200 mg + CoQ10 120 mg a day.',
       'finding' => 'Coronary calcium progressed less with aged garlic and CoQ10 than with placebo (32 ± 6 vs 58 ± 8; P = 0.01). C-reactive protein changed −0.12 mg/L vs +0.91 mg/L (P < 0.05).',
       'ours' => 'CardioFlow carries aged garlic extract 200 mg and CoQ10 100 mg per serving, with three other actives.',
       'cite' => 'Zeb I, et al. J Cardiovasc Dis Res. 2012;3(3):185–190.', 'doi' => '10.4103/0975-3583.98883'],
      ['ingredient' => 'Aged garlic extract', 'h' => 'Aged garlic extract: a plaque-composition study',
       'design' => 'Randomized, double-blind, placebo-controlled trial in adults with diabetes: 80 enrolled, 66 completed, 12 months.',
       'dose' => 'Aged garlic extract 2,400 mg a day.',
       'finding' => 'Normalized low-attenuation plaque changed −0.2 with aged garlic vs +2.5 with placebo (P = 0.0415). No significant between-group differences were reported for total, fibrous or fibrofatty plaque; the authors recommended further studies.',
       'ours' => 'CardioFlow carries aged garlic extract 200 mg plus high-allicin-yield garlic powder 250 mg per serving.',
       'cite' => 'Shaikh K, et al. Exp Ther Med. 2020;19(2):1457–1461.', 'doi' => '10.3892/etm.2019.8371'],
      ['ingredient' => 'Nattokinase', 'h' => 'Nattokinase 2,000 FU: what a single dose did, and what three years did not',
       'design' => 'Double-blind crossover study in 12 healthy young men after one 2,000 FU dose; and a separate randomized trial in 265 low-risk adults taking 2,000 FU a day for a median of 3 years.',
       'dose' => 'Nattokinase 2,000 FU (single dose; daily in the long trial).',
       'finding' => 'After one dose, D-dimer rose 44.5% at 6 hours and fibrin degradation products 21.2% at 4 hours, within normal ranges. The 3-year trial found no significant effect on carotid artery wall progression, blood pressure or laboratory measures.',
       'ours' => 'CardioFlow carries nattokinase 2,000 FU per serving. Long-term outcomes at that amount remain uncertain.',
       'cite' => 'Kurosawa Y, et al. Sci Rep. 2015;5:11601. Hodis HN, et al. Clin Hemorheol Microcirc. 2021;78(4):339–353.', 'doi' => '10.1038/srep11601'],
      ['ingredient' => 'Citrus bergamot polyphenolic fraction', 'h' => 'Bergamot polyphenols: a 30-day lipid-profile study',
       'design' => 'Prospective, open-label, parallel-group, placebo-controlled study in 77 adults with mixed hyperlipidemia, 30 days.',
       'dose' => 'Bergamot polyphenolic fraction 1,000 mg a day.',
       'finding' => 'Total cholesterol 278 → 191 mg/dL, LDL 191 → 113 mg/dL and triglycerides 238 → 165 mg/dL; in the placebo arm values changed little (278 → 275, 191 → 190, 238 → 235).',
       'ours' => 'CardioFlow carries 300 mg per serving; the study does not establish the same effect at that amount.',
       'cite' => 'Gliozzi M, et al. Int J Cardiol. 2013;170(2):140–145.', 'doi' => '10.1016/j.ijcard.2013.08.125'],
      ['ingredient' => 'Coenzyme Q10', 'h' => 'CoQ10: a two-year trial at a higher amount',
       'design' => 'Q-SYMBIO: randomized trial in 420 people with moderate-to-severe chronic heart failure who stayed on standard medical therapy, 2 years.',
       'dose' => 'CoQ10 300 mg a day.',
       'finding' => 'Major adverse cardiovascular events 15% vs 26% with placebo; the trial supports the biological importance of CoQ10 in the heart.',
       'ours' => 'CardioFlow carries CoQ10 100 mg per serving. It is not a treatment for heart failure and does not reproduce these results.',
       'cite' => 'Mortensen SA, et al. JACC Heart Fail. 2014;2(6):641–649.', 'doi' => '10.1016/j.jchf.2014.06.008'],
    ],
    'also' => [
      ['cite' => 'Larijani VN, et al. Beneficial effects of aged garlic extract and coenzyme Q10 on vascular elasticity and endothelial function: the FAITH randomized clinical trial. Nutrition. 2013;29(1):71–75.', 'doi' => '10.1016/j.nut.2012.03.016'],
      ['cite' => 'Hodis HN, et al. Nattokinase atherothrombotic prevention study: a randomized controlled trial. Clin Hemorheol Microcirc. 2021;78(4):339–353.', 'doi' => '10.3233/CH-211147'],
    ],
    'boundary' => 'CardioFlow is not a substitute for prescribed cardiovascular therapy. It does not dissolve clots, remove plaque or treat cardiovascular disease. If you take an anticoagulant, an antiplatelet medicine, aspirin or blood-pressure medicine, or have surgery planned, ask your doctor first.',
  ],
];
