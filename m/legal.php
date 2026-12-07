<?php
/* Legal and policy pages: /m/legal.php?doc=privacy|terms|challenge-privacy|challenge-terms|partner-disclosure|returns|shipping
   The text is the editable page with the same slug (admin: Content > Pages & policies). When
   that page is missing or not published, the built-in policy text is shown instead. */
require_once __DIR__.'/inc/content.php';
$docs = ['privacy'=>'Privacy Policy','terms'=>'Terms of Service','challenge-privacy'=>'Challenge Privacy','challenge-terms'=>'Challenge & Community Terms','partner-agreement'=>'Brand Partner Agreement','partner-disclosure'=>'Partner Disclosure Policy','returns'=>'Returns & Refunds','shipping'=>'Shipping Policy'];
$docs += ['prop65'=>'Proposition 65', 'privacy-choices'=>'Your privacy choices', 'financial-incentive'=>'Notice of financial incentive', 'promotions'=>'Promotional details', 'accessibility'=>'Accessibility'];
/* the Brand Partner Agreement and the Partner Disclosure Policy are listed only where the program runs; the pages themselves stay reachable for partners */
$hiddenTabs = (function_exists('mlm_shown') && mlm_shown()) ? [] : ['partner-agreement', 'partner-disclosure'];
$d = (string)($_GET['doc'] ?? 'privacy');
$notFound = !isset($docs[$d]);
if ($notFound) http_response_code(404);
$page = $notFound ? null : content_page_or_builtin($d);
$title = $notFound ? 'Policy not found' : ($page ? $page['title'] : $docs[$d]);
$PTITLE = $title;
/* each policy describes itself with its own opening words, so thirteen policies do not share the site's default
   description (go-live audit 2026-11-12, #146) */
if ($page) {
  $__lead = trim((string)preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string)preg_replace(['~</h[1-6]>~i', '~<(/p|/li|br\s*/?)>~i'], [': ', ' '], (string)$page['body_html'])), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
  if ($__lead !== '') { $__lead = $title.'. '.$__lead; $PDESC = mb_strlen($__lead) > 158 ? rtrim((string)preg_replace('/\s+\S*$/u', '', mb_substr($__lead, 0, 156)), ' ,;:.')."\u{2026}" : $__lead; }
}
require_once __DIR__.'/inc/header.php';
$EMAIL = company_setting('support_email');
?>
<div class="pagehead"><div class="wrap"><div class="crumb"><a href="/m/index.php">Home</a> / Legal</div><h1><?= esc($title) ?></h1></div></div>
<section><div class="wrap" style="max-width:820px">
  <div class="filters" style="margin-bottom:30px">
    <?php foreach ($docs as $k=>$lab){ if (in_array($k, $hiddenTabs, true) && $k !== $d) continue; echo '<a href="/m/legal.php?doc='.esc($k).'" class="'.(!$notFound && $d===$k?'on':'').'">'.esc($lab).'</a>'; } ?>
    <?php if (function_exists('mlm_shown') && mlm_shown()): ?><a href="/m/income-disclosure.php">Income Disclosure</a><?php endif; ?>
  </div><script>/* on a phone this row scrolls sideways (upward.css section 36): bring the chosen one into view */(function(){var r=document.currentScript.previousElementSibling,a=r&&r.querySelector('a.on');if(a&&r.scrollWidth>r.clientWidth+2)r.scrollLeft=a.getBoundingClientRect().left-r.getBoundingClientRect().left+r.scrollLeft-(r.clientWidth-a.offsetWidth)/2;})();</script>
  <div class="legal-body">
    <?php if ($page): ?>
    <p class="content-meta">Last updated: <?= esc(content_display_date($page['updated_at'])) ?></p>
    <?= $page['body_html'] /* sanitised on save; company placeholders escaped on render */ ?>
    <?php elseif ($notFound): ?>
    <h2>Policy not found</h2>
    <p>That policy is not here. It may have moved.</p>
    <?php endif; ?>
    <p style="color:var(--muted);font-size:.82rem;margin-top:2rem;border-top:1px solid var(--line);padding-top:1rem">This page is a general policy summary and not legal advice. Questions? Email <a href="mailto:<?= esc($EMAIL) ?>"><?= esc($EMAIL) ?></a>.</p>
  </div>
</div></section>
<?= content_body_css() ?>
<?php require_once __DIR__.'/inc/footer.php'; ?>
