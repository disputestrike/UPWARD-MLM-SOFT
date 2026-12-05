<?php
/* Fig. 1, the antioxidant relay inside every cell, and the CellifeIQ ingredient at each step (Seed draws its science as
   numbered figures; this is ours). Plain HTML, so the words stay editable and a screen reader reads it in order. Every
   step is on the CellifeIQ label: superoxide dismutase (TetraSOD®), glutathione two ways (Opitac®, Emothion®), selenium,
   NAC, NMN and sulforaphane from broccoli sprout; the brand names are the formulator's. Names only, no amounts: the
   amounts inside the label's blends are not printed.
   $study(int $pmid): the link for a step's study (the Science page passes its own study anchors); null gives one
   "See the studies" link to the product page's #research section instead. */
function relay_figure_html(?callable $study = null): string {
    $e = static fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    $link = static function (string $label, int $pmid) use ($study, $e): string {
        if (!$study) return $e($label);
        $href = (string)$study($pmid);
        return $href !== '' ? '<a href="'.$e($href).'">'.$e($label).'</a>' : $e($label);
    };
    $h = '<figure class="relay" id="fig-relay" aria-labelledby="fig-relay-cap">';
    $h .= '<ol class="relay-row">'
        .'<li class="relay-mol"><b>Superoxide</b><small>the first spark of oxidative stress</small></li>'
        .'<li class="relay-step"><span class="relay-enz">Superoxide dismutase</span><span class="relay-ing">'.$link('TetraSOD®', 40298824).'</span></li>'
        .'<li class="relay-mol"><b>Hydrogen peroxide</b></li>'
        .'<li class="relay-step"><span class="relay-enz">Glutathione, with glutathione peroxidase (a selenium enzyme)</span><span class="relay-ing">'.$link('Opitac®', 24791752).', Emothion®, selenium</span></li>'
        .'<li class="relay-mol relay-end"><b>Water</b></li>'
        .'</ol>';
    $h .= '<ul class="relay-feeds">'
        .'<li><b>Recharge</b><span>Used glutathione is made active again by NADPH, built from NAD+.</span><span class="relay-ing">'.$link('NMN', 36482258).'</span></li>'
        .'<li><b>Build</b><span>NAC supplies cysteine, and cysteine becomes new glutathione.</span><span class="relay-ing">'.$link('NAC', 20354834).'</span></li>'
        .'<li><b>Switch on</b><span>Sulforaphane turns on Nrf2, the switch for the cell\'s own antioxidant enzymes.</span><span class="relay-ing">Broccoli sprout</span></li>'
        .'</ul>';
    $h .= '<figcaption id="fig-relay-cap"><b>Fig. 1.</b> The antioxidant relay inside every cell, and the CellifeIQ ingredient at each step.<sup>&dagger;</sup>'
        .(!$study ? ' <a href="#research">See the studies <span aria-hidden="true">&rsaquo;</span></a>' : '').'</figcaption>';
    return $h.'</figure>';
}
