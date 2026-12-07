<?php
/* Contact page: the support email, phone and WhatsApp from Site settings and a form that queues one email to the
   support address (content_contact_submit: CSRF, honeypot, rate limits). No street address, like Seed, IM8 and UMZU
   (owner, 2026-12-04). */
require_once __DIR__.'/inc/auth.php';      /* the form is handled before header.php loads: csrf_ok() must already exist */
require_once __DIR__.'/inc/content.php';
$ACTIVE = 'contact';
$PTITLE = 'Contact us';
$PDESC = 'Write to Upward support. We reply within one business day, Monday to Friday.';

$result = null;
$values = ['name'=>'', 'email'=>'', 'topic'=>'order', 'order_ref'=>'', 'message'=>''];
$partnerInfo = false;
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
  foreach ($values as $key => $_) $values[$key] = trim((string)($_POST[$key] ?? ''));
  $partnerInfo = !empty($_POST['partner_info']);
  $result = content_contact_submit($_POST);
  if ($result['ok']) {
    $_SESSION['m_contact_flash'] = $result['message'];
    header('Location: /m/contact.php?sent=1', true, 303);
    exit;
  }
}
$flash = '';
if (isset($_GET['sent']) && !empty($_SESSION['m_contact_flash'])) { $flash = (string)$_SESSION['m_contact_flash']; unset($_SESSION['m_contact_flash']); }
require_once __DIR__.'/inc/header.php';
if ($values['email'] === '' && is_array($cu) && !empty($cu['email'])) $values['email'] = (string)$cu['email'];
if ($values['name'] === '' && is_array($cu)) $values['name'] = trim((string)($cu['first_name'] ?? '').' '.(string)($cu['last_name'] ?? ''));
$email = company_setting('support_email');
$phone = company_setting('phone');
$errors = $result['errors'] ?? [];
$topics = content_contact_topics();
if (!(function_exists('mlm_shown') && mlm_shown())) unset($topics['partner']);   /* no MLM topic outside program countries */
/* A link can open the form with its topic chosen: "Ask to join" on the Brand Partner page uses ?topic=partner. */
if ($result === null && is_string($_GET['topic'] ?? null) && isset($topics[$_GET['topic']])) $values['topic'] = $_GET['topic'];
/* where the Brand Partner program runs, someone asking about it may ask for the program emails (content_partner_interest()) */
$partnerBox = isset($topics['partner']) && function_exists('country_mlm') && country_mlm((string)(country_current()['country_code'] ?? ''));
?>
<div class="pagehead<?= people_photo('contact') !== '' ? ' has-photo' : '' ?>"><div class="wrap"><div><div class="crumb"><a href="/m/index.php">Home</a> / Contact</div><h1>Talk to a real person.</h1><p class="pagehead-lead">Write to us about an order<?= (function_exists('mlm_shown') && mlm_shown()) ? ', a bottle, or the Brand Partner program' : ' or a bottle' ?>. A person replies within one business day, Monday to Friday.</p></div><?= people_photo_html('contact', 'A member of the Upward support team on a call') ?></div></div>
<section><div class="wrap contact-grid">
  <aside class="contact-card">
    <h2>Upward support</h2>
    <p class="contact-line"><span>Email</span><a href="mailto:<?= esc($email) ?>"><?= esc($email) ?></a></p>
    <?php if ($phone !== ''): ?><p class="contact-line"><span>Phone</span><a href="tel:<?= esc(preg_replace('/[^0-9+]/', '', $phone)) ?>"><?= esc($phone) ?></a></p><?php endif; ?>
    <?php $wa = preg_replace('/[^0-9]/', '', company_setting('whatsapp')); if ($wa !== ''): ?><p class="contact-line"><span>WhatsApp</span><a href="https://wa.me/<?= esc($wa) ?>" target="_blank" rel="noopener"><?= esc(company_setting('whatsapp')) ?></a></p><?php endif; ?>
    <p class="contact-line"><span>Reply time</span>Within one business day, Monday to Friday.</p>
    <p class="contact-note">Writing about an order? Include the order reference from your confirmation email. Answers to common questions are in the <a href="/m/faq.php">FAQ</a>.</p>
  </aside>
  <div class="contact-form-wrap">
    <?php if ($flash !== ''): ?>
      <div class="contact-alert ok" role="status"><?= esc($flash) ?></div>
    <?php elseif ($result && !$result['ok']): ?>
      <div class="contact-alert" role="alert"><?= esc($result['message']) ?></div>
    <?php endif; ?>
    <form method="post" action="/m/contact.php" class="contact-form" novalidate>
      <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
      <div class="contact-hp" aria-hidden="true"><label>Leave this empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
      <div class="contact-row">
        <label class="contact-field"><span>Your name</span><input type="text" name="name" maxlength="100" required value="<?= esc($values['name']) ?>"><?php if (isset($errors['name'])): ?><em><?= esc($errors['name']) ?></em><?php endif; ?></label>
        <label class="contact-field"><span>Email for our reply</span><input type="email" name="email" maxlength="190" required value="<?= esc($values['email']) ?>"><?php if (isset($errors['email'])): ?><em><?= esc($errors['email']) ?></em><?php endif; ?></label>
      </div>
      <div class="contact-row">
        <label class="contact-field"><span>What is it about?</span><select name="topic">
          <?php foreach ($topics as $key => $label): ?><option value="<?= esc($key) ?>"<?= $values['topic']===$key?' selected':'' ?>><?= esc($label) ?></option><?php endforeach; ?>
        </select><?php if (isset($errors['topic'])): ?><em><?= esc($errors['topic']) ?></em><?php endif; ?></label>
        <label class="contact-field"><span>Order reference (optional)</span><input type="text" name="order_ref" maxlength="60" value="<?= esc($values['order_ref']) ?>"><?php if (isset($errors['order_ref'])): ?><em><?= esc($errors['order_ref']) ?></em><?php endif; ?></label>
      </div>
      <label class="contact-field"><span>Message</span><textarea name="message" rows="7" maxlength="5000" required><?= esc($values['message']) ?></textarea><?php if (isset($errors['message'])): ?><em><?= esc($errors['message']) ?></em><?php endif; ?></label>
      <?php if ($partnerBox): ?><label class="contact-check" id="contact-partner-info"<?= $values['topic'] === 'partner' ? '' : ' hidden' ?>><input type="checkbox" name="partner_info" value="1"<?= $partnerInfo ? ' checked' : '' ?>> <span>Send me information about the Brand Partner program by email.</span></label><?php endif; ?>
      <p class="contact-note">The <a href="/m/legal.php?doc=privacy">Privacy Policy</a> explains how we handle what you send.</p>
      <button class="btn" type="submit">Send message</button>
    </form>
  </div>
</div></section>
<style>
.contact-grid{display:grid;grid-template-columns:minmax(240px,1fr) 2fr;gap:32px;max-width:1040px;align-items:start}
.contact-card{background:var(--paper);border:1px solid var(--line);border-radius:16px;padding:24px}
.contact-card h2{font-family:var(--font);font-weight:600;font-size:1.3rem;color:var(--ink);margin-bottom:1rem}
.contact-line{display:flex;flex-direction:column;margin-bottom:.9rem;color:var(--ink);word-break:break-word}
.contact-line span{font-size:.75rem;text-transform:uppercase;letter-spacing:.06em;color:var(--muted);font-weight:600}
.contact-line a,.contact-note a{color:var(--forest);font-weight:600}
.contact-note{font-size:.85rem;color:var(--muted);margin:.6rem 0 1rem}
.contact-form{display:flex;flex-direction:column;gap:14px}
.contact-row{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.contact-field{display:flex;flex-direction:column;gap:6px;font-size:.85rem;font-weight:600;color:var(--ink)}
.contact-field input,.contact-field select,.contact-field textarea{font:inherit;font-size:16px;font-weight:400;border:1px solid var(--line);border-radius:10px;padding:.7rem .8rem;background:#fff;width:100%}
.contact-field em{font-style:normal;color:#a33a2a;font-weight:500;font-size:.8rem}
.contact-alert{border-radius:12px;padding:.9rem 1rem;margin-bottom:1rem;background:#fbecea;color:#7c2a1e;border:1px solid #efc9c2}
.contact-alert.ok{background:#e9f4ee;color:#175c43;border-color:#c7e2d3}
.contact-hp{position:absolute;left:-10000px;width:1px;height:1px;overflow:hidden}
.contact-check{display:flex;gap:10px;align-items:flex-start;font-size:.9rem;color:var(--ink)}
.contact-check[hidden]{display:none}
.contact-check input{margin-top:.2rem}
@media(max-width:820px){.contact-grid,.contact-row{grid-template-columns:1fr}}
</style>
<?php if ($partnerBox): ?><script>
(function(){var s=document.querySelector('.contact-form select[name="topic"]'),b=document.getElementById('contact-partner-info');if(!s||!b)return;
function t(){b.hidden=s.value!=='partner';if(b.hidden){var c=b.querySelector('input');if(c)c.checked=false;}}s.addEventListener('change',t);t();})();
</script><?php endif; ?>
<?php require_once __DIR__.'/inc/footer.php'; ?>
