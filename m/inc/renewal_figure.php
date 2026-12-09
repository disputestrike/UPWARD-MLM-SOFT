<?php
/* Fig. 2, renewal from your own stem cells: bone marrow, then blood, then tissue, with NAD+ powering the upkeep inside
   every cell, and the CellifeIQ ingredient at each step (the approved CellifeIQ page, 2026-12-08). Drawn like Fig. 1
   (m/inc/relay_figure.php) and with its styles: plain HTML in reading order, so the words stay editable and a screen reader
   reads the figure as its own text alternative, step by step, then the caption. Every ingredient named is on the
   CellifeIQ label (the NAD+ StemGen Blend, and Cordyceps sinensis in the antioxidant blend). Names only, no amounts: the
   amounts inside the label's blends are not printed. CellifeIQ contains no stem cells; the figure shows your own.
   $study(int $pmid): the link for a step's study (a page with its own study anchors passes them); null gives one
   "See the studies" link to the product page's #research section instead. */
function renewal_figure_html(?callable $study = null): string {
    $e = static fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    $link = static function (string $label, int $pmid) use ($study, $e): string {
        if (!$study) return $e($label);
        $href = (string)$study($pmid);
        return $href !== '' ? '<a href="'.$e($href).'">'.$e($label).'</a>' : $e($label);
    };
    $h = '<figure class="relay renewal" id="fig-renewal" aria-labelledby="fig-renewal-cap">';
    $h .= '<ol class="relay-row">'
        .'<li class="relay-mol"><b>Bone marrow</b><small>your own supply of adult stem cells</small></li>'
        .'<li class="relay-step"><span class="relay-enz">Released into your blood, every day</span><span class="relay-ing">'.$link('AFA blue-green algae', 17765649).'</span></li>'
        .'<li class="relay-mol"><b>Blood</b><small>stem cells in circulation</small></li>'
        .'<li class="relay-step"><span class="relay-enz">Drawn into tissue that needs renewing</span><span class="relay-ing">'.$link('Cordyceps sinensis', 38501161).'</span></li>'
        .'<li class="relay-mol relay-end"><b>Tissue, renewed</b></li>'
        .'</ol>';
    $h .= '<ul class="relay-feeds">'
        .'<li><b>Power</b><span>Inside every cell, NAD+ powers the upkeep. NMN builds NAD+.</span><span class="relay-ing">'.$link('NMN', 36482258).'</span></li>'
        .'<li><b>Telomeres</b><span>The protective caps on your chromosomes. Astragalus is the root studied for healthy telomeres.</span><span class="relay-ing">'.$link('Astragalus root', 39275278).'</span></li>'
        .'<li><b>Fuel</b><span>The fast-renewing cells of your gut lining and immune system burn glutamine.</span><span class="relay-ing">L-glutamine</span></li>'
        .'</ul>';
    $h .= '<figcaption id="fig-renewal-cap"><b>Fig. 2.</b> Renewal from your own stem cells: bone marrow, then blood, then tissue, with NAD+ powering the upkeep, and the CellifeIQ ingredient at each step.<sup>&dagger;</sup>'
        .(!$study ? ' <a href="#research">See the studies <span aria-hidden="true">&rsaquo;</span></a>' : '').'</figcaption>';
    return $h.'</figure>';
}
