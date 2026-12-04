<?php
/* Frequently asked questions, grouped (admin: Content > FAQ). */
require_once __DIR__.'/inc/content.php';
$ACTIVE = 'faq';
$PTITLE = 'Questions & answers';
$PDESC = 'Answers about orders, shipping, returns, challenges and privacy at Upward.';
$groups = content_faq_published();
require_once __DIR__.'/inc/header.php';
$EMAIL = company_setting('support_email');
?>
<div class="pagehead<?= people_photo('contact') !== '' ? ' has-photo' : '' ?>"><div class="wrap"><div><div class="crumb"><a href="/m/index.php">Home</a> / FAQ</div><h1>Questions, answered.</h1><p class="pagehead-lead">Orders, shipping, returns, the challenge and your data. If yours is not here, the chat button or the contact page reaches a person.</p></div><?= people_photo_html('contact', 'A smiling man on a headset call') ?></div></div>
<section><div class="wrap" style="max-width:820px">
  <?php if (!$groups): ?>
    <p class="lead" style="text-align:center">The answers are being written. Until then, <a href="/m/contact.php" style="color:var(--forest);font-weight:600">send us your question</a> and we reply within one business day.</p>
  <?php else: ?>
    <?php if (count($groups) > 1): ?>
    <div class="filters" style="margin-bottom:30px">
      <?php foreach (array_keys($groups) as $i => $group): ?><a href="#faq-<?= $i ?>"><?= esc($group) ?></a><?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?php $i = 0; foreach ($groups as $group => $entries): ?>
      <h2 class="faq-group" id="faq-<?= $i++ ?>"><?= esc($group) ?></h2>
      <?php foreach ($entries as $entry): ?>
        <details class="faq-item">
          <summary><?= esc($entry['question']) ?></summary>
          <div class="legal-body faq-answer"><?= $entry['answer_html'] /* sanitised on save */ ?></div>
        </details>
      <?php endforeach; ?>
    <?php endforeach; ?>
  <?php endif; ?>
  <p class="content-meta" style="margin-top:2.4rem;border-top:1px solid var(--line);padding-top:1rem">Still stuck? <a href="/m/contact.php" style="color:var(--forest);font-weight:600">Contact us</a> or email <a href="mailto:<?= esc($EMAIL) ?>" style="color:var(--forest);font-weight:600"><?= esc($EMAIL) ?></a>.</p>
</div></section>
<?= content_body_css() ?>
<style>
.faq-group{font-family:var(--font);font-weight:600;font-size:1.4rem;color:var(--ink);margin:2rem 0 .8rem;scroll-margin-top:90px}
.faq-item{border:1px solid var(--line);border-radius:12px;background:var(--paper);margin-bottom:.7rem}
.faq-item summary{cursor:pointer;list-style:none;padding:1rem 1.2rem;font-weight:600;color:var(--ink);display:flex;justify-content:space-between;gap:1rem}
.faq-item summary::-webkit-details-marker{display:none}
.faq-item summary::after{content:'+';font-weight:400;font-size:1.3rem;line-height:1;color:var(--forest)}
.faq-item[open] summary::after{content:'\2212'}
.faq-answer{padding:0 1.2rem .4rem}
</style>
<?php require_once __DIR__.'/inc/footer.php'; ?>
