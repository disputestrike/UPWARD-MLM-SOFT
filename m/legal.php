<?php
/* Parameterized legal pages: /m/legal.php?doc=privacy|terms|returns|shipping
   Standard DTC baseline — have counsel review before launch. */
$docs = ['privacy'=>'Privacy Policy','terms'=>'Terms of Service','returns'=>'Returns &amp; Refunds','shipping'=>'Shipping Policy'];
$d = $_GET['doc'] ?? 'privacy';
if (!isset($docs[$d])) $d = 'privacy';
$PTITLE = strip_tags($docs[$d]);
require __DIR__.'/inc/header.php';
$UPDATED = 'June 2026';
$CO = 'Upward Biotechnology International';
$ADDR = '13030 Strike Gold Boulevard, Frisco, TX 75035, USA';
$EMAIL = 'support@upwardint.com';
?>
<div class="pagehead"><div class="wrap"><div class="crumb"><a href="/m/index.php">Home</a> / Legal</div><h1><?= $docs[$d] ?></h1></div></div>
<section><div class="wrap" style="max-width:820px">
  <div class="filters" style="margin-bottom:30px">
    <?php foreach ($docs as $k=>$lab){ echo '<a href="/m/legal.php?doc='.$k.'" class="'.($d===$k?'on':'').'">'.$lab.'</a>'; } ?>
  </div>
  <div class="legal-body">
    <p style="color:var(--muted);font-size:.85rem">Last updated: <?= $UPDATED ?></p>
<?php if ($d==='privacy'): ?>
    <p>This Privacy Policy explains how <?= $CO ?> ("Upward", "we", "us") collects, uses, and protects your information when you visit our store and buy our products.</p>
    <h2>Information we collect</h2>
    <ul>
      <li><b>You give us:</b> name, email, phone, shipping address, and order details when you create an account, subscribe, or check out.</li>
      <li><b>Automatically:</b> device/browser data, pages viewed, and cookies/pixels for analytics and advertising (only after you consent).</li>
      <li><b>Payment:</b> processed by our PCI-compliant payment providers — we never see or store your full card number.</li>
    </ul>
    <h2>How we use it</h2>
    <ul><li>To process and ship orders, manage subscriptions, and provide support.</li><li>To send transactional email (confirmations, shipping, receipts).</li><li>To send marketing email/SMS <b>only with your consent</b>, which you can withdraw anytime.</li><li>To measure and improve the store, and (with consent) for advertising.</li></ul>
    <h2>Cookies &amp; tracking</h2>
    <p>We use essential cookies to run the cart and your session. Analytics and advertising cookies (Google Analytics, Meta Pixel) load <b>only after you accept</b> via our cookie banner. You can change your choice anytime by clearing the <code>upw_consent</code> cookie.</p>
    <h2>Your rights</h2>
    <p>Depending on where you live (GDPR/UK GDPR, CCPA/CPRA), you may access, correct, delete, or port your data, and opt out of sale/sharing. To exercise any right, email <a href="mailto:<?= $EMAIL ?>"><?= $EMAIL ?></a>. We do not sell your personal information.</p>
    <h2>Data retention &amp; security</h2>
    <p>We keep order records as required for tax/legal purposes and otherwise only as long as needed. Passwords are hashed (bcrypt); data is transmitted over HTTPS.</p>
    <h2>Contact</h2>
    <p><?= $CO ?>, <?= $ADDR ?> — <a href="mailto:<?= $EMAIL ?>"><?= $EMAIL ?></a>.</p>
<?php elseif ($d==='terms'): ?>
    <p>By using this store you agree to these Terms. Please read them with our Privacy Policy.</p>
    <h2>Orders &amp; pricing</h2>
    <p>All orders are subject to acceptance and availability. Prices are in USD and may change. We may cancel or refuse any order (e.g., suspected fraud or pricing errors).</p>
    <h2>Subscriptions (Subscribe &amp; Save)</h2>
    <p>Subscriptions renew automatically at the interval shown until you skip, pause, or cancel from your account. You can manage or cancel anytime before the next ship date; changes apply to future orders.</p>
    <h2>Referral / Ambassador program</h2>
    <p>Commissions are earned on qualifying paid orders attributed to your link or code. Refunded or fraudulent orders reverse their commission. We may adjust rates or terms with notice.</p>
    <h2>Dietary-supplement notice</h2>
    <p><b>*These statements have not been evaluated by the Food and Drug Administration. Our products are not intended to diagnose, treat, cure, or prevent any disease.</b> Consult your healthcare provider before use, especially if pregnant, nursing, taking medication, or managing a medical condition.</p>
    <h2>Intellectual property &amp; acceptable use</h2>
    <p>All content and trademarks are owned by <?= $CO ?>. Don't copy, resell, or misuse the site or attempt to disrupt it.</p>
    <h2>Limitation of liability</h2>
    <p>To the extent permitted by law, Upward is not liable for indirect or consequential damages. Nothing here limits rights you have under applicable consumer law.</p>
    <h2>Contact</h2>
    <p><a href="mailto:<?= $EMAIL ?>"><?= $EMAIL ?></a> · <?= $ADDR ?>.</p>
<?php elseif ($d==='returns'): ?>
    <h2>30-day money-back guarantee</h2>
    <p>Love it or your money back. If you're not satisfied, contact us within <b>30 days</b> of delivery for a refund of the product price — even if the bottle is opened. One guarantee claim per household on first purchase.</p>
    <h2>How to start a return</h2>
    <ul><li>Email <a href="mailto:<?= $EMAIL ?>"><?= $EMAIL ?></a> with your order number (e.g., UP-XXXXXXXX).</li><li>We'll reply with instructions; you don't always need to ship the product back.</li><li>Refunds are issued to your original payment method within 5–10 business days of approval.</li></ul>
    <h2>Subscriptions</h2>
    <p>You can skip, pause, or cancel anytime from your account before the next ship date. Already-shipped subscription orders follow the same 30-day guarantee.</p>
    <h2>Damaged or wrong items</h2>
    <p>If anything arrives damaged or incorrect, email us within 14 days with a photo and we'll replace it free.</p>
<?php else: ?>
    <h2>Where we ship</h2>
    <p>We currently ship across the United States. Contact us about international options.</p>
    <h2>Rates &amp; free shipping</h2>
    <ul><li><b>FREE shipping</b> on orders over <b>$99</b> (and on all active subscriptions).</li><li>Flat <b>$6.95</b> standard shipping under $99.</li></ul>
    <h2>Processing &amp; delivery</h2>
    <p>Orders are processed within 1–2 business days. Standard delivery is typically 3–7 business days after dispatch. You'll get a <b>shipping confirmation email with a tracking link</b>, and can track anytime from your <a href="/m/account.php">account</a>.</p>
    <h2>Tracking your order</h2>
    <p>Open any order in <a href="/m/account.php">your account</a> to see a live status timeline (placed → processing → shipped → delivered) and your carrier tracking number.</p>
<?php endif; ?>
    <p style="color:var(--muted);font-size:.82rem;margin-top:2rem;border-top:1px solid var(--line);padding-top:1rem">This page is a general policy summary and not legal advice. Questions? Email <a href="mailto:<?= $EMAIL ?>"><?= $EMAIL ?></a>.</p>
  </div>
</div></section>
<style>.legal-body{color:#454f47;line-height:1.7;font-size:1rem}.legal-body h2{font-family:'Fraunces';font-weight:600;font-size:1.35rem;color:var(--ink);margin:1.9rem 0 .5rem}.legal-body p{margin-bottom:1rem}.legal-body ul{margin:0 0 1.1rem 1.2rem}.legal-body li{margin-bottom:.45rem}.legal-body a{color:var(--forest);font-weight:600}.legal-body code{background:var(--bone);padding:.1rem .35rem;border-radius:4px;font-size:.85em}</style>
<?php require __DIR__.'/inc/footer.php'; ?>
