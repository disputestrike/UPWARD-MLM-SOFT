<?php
/* Parameterized legal pages: /m/legal.php?doc=privacy|terms|partner-disclosure|returns|shipping
   Standard DTC baseline — have counsel review before launch. */
$docs = ['privacy'=>'Privacy Policy','terms'=>'Terms of Service','challenge-privacy'=>'Challenge Privacy','challenge-terms'=>'Challenge &amp; Community Terms','partner-disclosure'=>'Partner Disclosure Policy','returns'=>'Returns &amp; Refunds','shipping'=>'Shipping Policy'];
$d = $_GET['doc'] ?? 'privacy';
if (!isset($docs[$d])) $d = 'privacy';
$PTITLE = strip_tags($docs[$d]);
require __DIR__.'/inc/header.php';
$UPDATED = 'July 24, 2026';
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
    <h2>Challenge information</h2>
    <p>If you use Upward Challenges, we process your check-ins, optional measurements, cohort posts, reactions, reports, and result-publication choices to operate the program. Measurements are private by default. Approved partners do not receive your challenge health or measurement data.</p>
    <h2>Contact</h2>
    <p><?= $CO ?>, <?= $ADDR ?> — <a href="mailto:<?= $EMAIL ?>"><?= $EMAIL ?></a>.</p>
<?php elseif ($d==='terms'): ?>
    <p>By using this store you agree to these Terms. Please read them with our Privacy Policy.</p>
    <h2>Orders &amp; pricing</h2>
    <p>All orders are subject to acceptance and availability. Prices are in USD and may change. We may cancel or refuse any order (e.g., suspected fraud or pricing errors).</p>
    <h2>Subscriptions</h2>
    <p>Subscriptions are offered only when the subscription feature is active. Before enrollment, the checkout must show the exact price, renewal interval, cancellation method, and any applicable savings. Changes apply to future orders.</p>
    <h2>Approved partner program</h2>
    <p>Customer or distributor status does not create a commission entitlement. Only a separately approved partner who accepted the current partner terms and disclosure policy may receive attribution. Refunds, fraud, self-referrals, and disqualified transactions do not earn commission.</p>
    <h2>Challenges</h2>
    <p>Challenge participation is available without a purchase. Participation, posting, inviting, or reporting a result never creates a commission. Challenge content is educational and motivational, not medical care or a promise of results.</p>
    <h2>Dietary-supplement notice</h2>
    <p><b>*These statements have not been evaluated by the Food and Drug Administration. Our products are not intended to diagnose, treat, cure, or prevent any disease.</b> Consult your healthcare provider before use, especially if pregnant, nursing, taking medication, or managing a medical condition.</p>
    <h2>Intellectual property &amp; acceptable use</h2>
    <p>All content and trademarks are owned by <?= $CO ?>. Don't copy, resell, or misuse the site or attempt to disrupt it.</p>
    <h2>Limitation of liability</h2>
    <p>To the extent permitted by law, Upward is not liable for indirect or consequential damages. Nothing here limits rights you have under applicable consumer law.</p>
    <h2>Contact</h2>
    <p><a href="mailto:<?= $EMAIL ?>"><?= $EMAIL ?></a> · <?= $ADDR ?>.</p>
<?php elseif ($d==='challenge-privacy'): ?>
    <p>This notice adds to our general Privacy Policy and explains the information used by Upward Challenges.</p>
    <h2>What you choose to record</h2>
    <p>You may record meals, water check-ins, movement, steps, personal development, gratitude, routine adherence, weight, body fat, clothing size, and body measurements. Measurements are optional and private by default.</p>
    <h2>Community information</h2>
    <p>Your challenge display name, cohort posts, comments, and reactions are visible to other enrolled members of that cohort. Your email, private measurements, order information, and commission status are not shown to the cohort. Use report, mute, and block controls to manage interactions.</p>
    <h2>Public Results Leaderboard</h2>
    <p>A result is public only when you affirmatively opt in and a moderator approves it. The board may show your chosen display name, challenge, participant-reported weight change, percentage change, and days completed. It does not show product use. You can withdraw a public result from your progress page.</p>
    <h2>Partners and product sales</h2>
    <p>An approved partner referral may be recorded as attribution if you arrived through a partner link, but partners cannot access your challenge health, measurement, post-report, or private progress data. Challenge participation alone never creates commission.</p>
    <h2>Retention and requests</h2>
    <p>We retain challenge records while your account or the operational and safety need remains active, subject to legal requirements. Request access, correction, deletion, or withdrawal by emailing <a href="mailto:<?= $EMAIL ?>"><?= $EMAIL ?></a>.</p>
<?php elseif ($d==='challenge-terms'): ?>
    <p>Upward Challenges are free educational and accountability experiences for adults 18 and older. No purchase or product use is required.</p>
    <h2>Not medical care</h2>
    <p>The challenge, food guide, trackers, leaderboard, and community are not medical advice, diagnosis, treatment, or a substitute for a qualified professional. Choose food, water, movement, and products appropriate for you. Stop and seek qualified care if you feel unwell.</p>
    <h2>Community rules</h2>
    <ul><li>Be respectful, supportive, and honest.</li><li>Do not harass, shame, threaten, spam, or pressure anyone to buy or join.</li><li>Do not post medical instructions, guaranteed results, fabricated testimonials, disease claims, product-causation claims, or another person’s private information.</li><li>Use report, mute, and block controls when needed. Upward may review, limit, or remove content and accounts to protect the community.</li></ul>
    <h2>Results and leaderboard</h2>
    <p>Measurements and results must be your own, accurately reported, and may be reviewed. Public display is opt-in. Publication is not endorsement, verification by a clinician, evidence that a product caused the result, or a promise that others will obtain the same result. You may withdraw your result.</p>
    <h2>Accountability and safety</h2>
    <p>Buddies and cohort members are peers, not medical professionals or crisis monitors. Do not use the community for emergency help. Contact local emergency services when immediate help is needed.</p>
    <h2>No commission for participation</h2>
    <p>Joining, posting, inviting someone, completing check-ins, or reporting a result does not create cash commission. A later eligible product order may be attributed only under the separately approved partner program and its terms.</p>
<?php elseif ($d==='partner-disclosure'): ?>
    <p>Approved Upward partners must make their relationship clear before or with every endorsement, recommendation, referral link, or other promotional communication.</p>
    <h2>Clear and conspicuous disclosure</h2>
    <p>Use plain language a reasonable customer will notice and understand, such as “I may earn a commission if you buy through this link.” Place it with the recommendation—not behind a profile, at the end of a long caption, or only on another page.</p>
    <h2>Approved statements only</h2>
    <p>Partners may use only current Upward-approved product, price, availability, quality, and company language. Do not make disease, treatment, guaranteed-outcome, unsupported manufacturing, environmental, or income claims. Do not alter or hide required product notices.</p>
    <h2>Honest experience</h2>
    <p>Endorsements must reflect the partner’s honest experience. Material connections, free product, discounts, gifts, commissions, and other incentives must be disclosed. Reviews and testimonials may not be fabricated, purchased, or presented as typical without approved evidence.</p>
    <h2>Program controls</h2>
    <p>Self-referrals, cookie stuffing, impersonation, spam, misleading urgency, trademark bidding without written permission, and recruiting claims are prohibited. Upward may suspend attribution while investigating a violation. Refunds, fraud, and disqualified transactions reverse related commission.</p>
    <h2>Version and contact</h2>
    <p>The version shown in the application controls acceptance. Questions or potential violations should be sent to <a href="mailto:<?= $EMAIL ?>"><?= $EMAIL ?></a>.</p>
<?php elseif ($d==='returns'): ?>
    <h2>Return eligibility</h2>
    <p>The return window, product eligibility, and any condition requirements shown at checkout and in the order confirmation control the purchase. Contact support with the order reference before sending an item back. This policy does not limit rights that cannot be waived under applicable law.</p>
    <h2>How to start a return</h2>
    <ul><li>Email <a href="mailto:<?= $EMAIL ?>"><?= $EMAIL ?></a> with your order reference.</li><li>Wait for return instructions before shipping anything.</li><li>Approved refunds are sent to the original payment method; provider processing time may vary.</li></ul>
    <h2>Subscriptions</h2>
    <p>When subscriptions are offered, future renewals can be managed from the account before the next charge. A cancellation does not automatically refund an order already processed.</p>
    <h2>Damaged or wrong items</h2>
    <p>If an order arrives damaged or incorrect, contact support promptly with the order reference and photos when available so the team can review it.</p>
<?php else: ?>
    <h2>Where we ship</h2>
    <p>Available destinations are shown during an enabled checkout. Do not assume an order can be shipped until the destination and rate are accepted at checkout.</p>
    <h2>Rates</h2>
    <p>The exact shipping charge and any active, approved shipping promotion are shown before payment.</p>
    <h2>Processing &amp; delivery</h2>
    <p>Processing and carrier estimates are displayed with the order when available. Delivery estimates are not guarantees. A tracking link is provided after shipment when the carrier supports tracking.</p>
    <h2>Tracking your order</h2>
    <p>Open any order in <a href="/m/account.php">your account</a> to see a live status timeline (placed → processing → shipped → delivered) and your carrier tracking number.</p>
<?php endif; ?>
    <p style="color:var(--muted);font-size:.82rem;margin-top:2rem;border-top:1px solid var(--line);padding-top:1rem">This page is a general policy summary and not legal advice. Questions? Email <a href="mailto:<?= $EMAIL ?>"><?= $EMAIL ?></a>.</p>
  </div>
</div></section>
<style>.legal-body{color:#454f47;line-height:1.7;font-size:1rem}.legal-body h2{font-family:'Fraunces';font-weight:600;font-size:1.35rem;color:var(--ink);margin:1.9rem 0 .5rem}.legal-body p{margin-bottom:1rem}.legal-body ul{margin:0 0 1.1rem 1.2rem}.legal-body li{margin-bottom:.45rem}.legal-body a{color:var(--forest);font-weight:600}.legal-body code{background:var(--bone);padding:.1rem .35rem;border-radius:4px;font-size:.85em}</style>
<?php require __DIR__.'/inc/footer.php'; ?>
