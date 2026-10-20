<?php
/* Legal and policy pages: /m/legal.php?doc=privacy|terms|challenge-privacy|challenge-terms|partner-disclosure|returns|shipping
   The text is the editable page with the same slug (admin: Content > Pages & policies). When
   that page is missing or not published, the built-in policy text is shown instead. */
require_once __DIR__.'/inc/content.php';
$docs = ['privacy'=>'Privacy Policy','terms'=>'Terms of Service','challenge-privacy'=>'Challenge Privacy','challenge-terms'=>'Challenge & Community Terms','partner-agreement'=>'Brand Partner Agreement','partner-disclosure'=>'Partner Disclosure Policy','returns'=>'Returns & Refunds','shipping'=>'Shipping Policy'];
$docs += ['prop65'=>'Proposition 65', 'privacy-choices'=>'Your privacy choices', 'financial-incentive'=>'Notice of financial incentive', 'promotions'=>'Promotional details', 'accessibility'=>'Accessibility'];
/* the Brand Partner Agreement is listed only where the program runs; the page itself stays reachable for partners */
$hiddenTabs = (function_exists('mlm_shown') && mlm_shown()) ? [] : ['partner-agreement'];
$d = (string)($_GET['doc'] ?? 'privacy');
$notFound = !isset($docs[$d]);
if ($notFound) http_response_code(404);
$page = $notFound ? null : content_page_or_builtin($d);
$title = $notFound ? 'Policy not found' : ($page ? $page['title'] : $docs[$d]);
$PTITLE = $title;
require_once __DIR__.'/inc/header.php';
$EMAIL = company_setting('support_email');
?>
<div class="pagehead"><div class="wrap"><div class="crumb"><a href="/m/index.php">Home</a> / Legal</div><h1><?= esc($title) ?></h1></div></div>
<section><div class="wrap" style="max-width:820px">
  <div class="filters" style="margin-bottom:30px">
    <?php foreach ($docs as $k=>$lab){ if (in_array($k, $hiddenTabs, true) && $k !== $d) continue; echo '<a href="/m/legal.php?doc='.esc($k).'" class="'.(!$notFound && $d===$k?'on':'').'">'.esc($lab).'</a>'; } ?>
    <?php if (function_exists('mlm_shown') && mlm_shown()): ?><a href="/m/income-disclosure.php">Income Disclosure</a><?php endif; ?>
  </div>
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
