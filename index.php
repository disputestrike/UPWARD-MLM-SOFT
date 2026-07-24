<?php
declare(strict_types=1);

require_once __DIR__.'/m/inc/launch.php';

header('X-Robots-Tag: index, follow');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; base-uri 'none'; form-action 'self'; frame-ancestors 'self'; object-src 'none'");

$error = '';
$status = 200;
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!launch_csrf_ok($_POST['csrf'] ?? null)) {
        $error = 'Your session expired. Refresh the page and try again.';
        $status = 419;
    } else {
        [$ok, $message, $status] = launch_waitlist_submit($_POST);
        if ($ok) {
            header('Location: /?joined=1#join', true, 303);
            exit;
        }
        $error = $message;
    }
    http_response_code($status);
}

$joined = (string)($_GET['joined'] ?? '') === '1' && !empty($_SESSION['launch_joined']);
$cohortOptions = launch_cohort_options();
$frictionOptions = launch_friction_options();
$old = static function (string $key): string {
    return esc((string)($_POST[$key] ?? ''));
};
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="description" content="Join Upward's private founding pilot for a simpler, more transparent daily wellness routine.">
  <title>Upward — One routine. Full clarity.</title>
  <link rel="icon" href="/favicon.svg" type="image/svg+xml">
  <link rel="stylesheet" href="/launch.css">
</head>
<body>
  <a class="skip-link" href="#main">Skip to content</a>
  <header class="site-header">
    <a class="wordmark" href="/" aria-label="Upward home">
      <span class="sunmark" aria-hidden="true">↑</span>
      <span>UPWARD<small>FEEL THE LIFT.</small></span>
    </a>
    <a class="header-cta" href="#join">Join the pilot</a>
  </header>

  <main id="main">
    <section class="hero">
      <div class="hero-copy">
        <p class="kicker">Private founding pilot · Dallas–Fort Worth</p>
        <h1>Your daily routine should not feel like <em>homework.</em></h1>
        <p class="hero-lead">We are preparing one simple 30-day capsule routine for women 40–54 who want less guesswork and more consistency.</p>
        <div class="hero-actions">
          <a class="button button-primary" href="#join">Request founding access <span aria-hidden="true">→</span></a>
          <a class="text-link" href="#principles">See what makes this different</a>
        </div>
        <ul class="truth-row" aria-label="Founding pilot principles">
          <li>No miracle language</li>
          <li>No endless catalog</li>
          <li>No surprise renewal</li>
        </ul>
      </div>
      <div class="hero-visual" aria-label="Upward concept packaging">
        <div class="sun-orbit" aria-hidden="true"></div>
        <div class="photo-card">
          <img src="/m/assets/thrive.jpg" alt="Upward Thrive concept bottle on a warm neutral background">
        </div>
        <p class="concept-note">Concept packaging shown. Final formula, label, claims, and offer remain subject to quality and compliance verification.</p>
      </div>
    </section>

    <section class="signal-strip" aria-label="Pilot promise">
      <p><span>01</span> One clearly explained routine</p>
      <p><span>02</span> A small, accountable pilot</p>
      <p><span>03</span> Your feedback before scale</p>
    </section>

    <section class="principles" id="principles">
      <div class="section-intro">
        <p class="kicker">Built for consistency</p>
        <h2>Restraint is the feature.</h2>
        <p>We are starting narrow so every part of the experience can earn trust before the brand expands.</p>
      </div>
      <div class="principle-grid">
        <article>
          <span class="card-number">01</span>
          <h3>One place to begin</h3>
          <p>A focused daily routine instead of a wall of products and competing promises.</p>
        </article>
        <article>
          <span class="card-number">02</span>
          <h3>Clarity before claims</h3>
          <p>Ingredients, use directions, evidence, and limitations must be understandable before launch.</p>
        </article>
        <article>
          <span class="card-number">03</span>
          <h3>Pilot before promotion</h3>
          <p>We will measure whether real people understand and sustain the routine—not whether hype gets clicks.</p>
        </article>
      </div>
    </section>

    <section class="validation">
      <div>
        <p class="kicker">What we are validating</p>
        <h2>A routine people choose again.</h2>
      </div>
      <ol>
        <li><span>Day 01</span><strong>Is the routine instantly understandable?</strong></li>
        <li><span>Day 30</span><strong>Was it simple enough to follow consistently?</strong></li>
        <li><span>Day 60</span><strong>Did it earn a second purchase without pressure?</strong></li>
      </ol>
    </section>

    <section class="join" id="join">
      <div class="join-copy">
        <p class="kicker">Founding list</p>
        <h2>Help shape the first 100-customer pilot.</h2>
        <p>Founding members will be the first invited when—and only when—the formula, label, quality evidence, economics, and fulfillment checks are complete.</p>
        <p class="no-charge">Joining is free. It does not place an order or start a subscription.</p>
      </div>
      <div class="form-card">
        <?php if ($joined): ?>
          <div class="success" role="status">
            <span aria-hidden="true">✓</span>
            <h3>You are on the founding list.</h3>
            <p>We recorded your pilot interest and email consent. No purchase or subscription was created.</p>
          </div>
        <?php else: ?>
          <?php if ($error !== ''): ?><div class="form-error" role="alert"><?= esc($error) ?></div><?php endif; ?>
          <form method="post" action="/#join">
            <input type="hidden" name="csrf" value="<?= esc(launch_csrf_token()) ?>">
            <div class="trap" aria-hidden="true">
              <label>Company <input type="text" name="company" tabindex="-1" autocomplete="off"></label>
            </div>
            <label class="field">
              <span>Email address</span>
              <input type="email" name="email" value="<?= $old('email') ?>" autocomplete="email" inputmode="email" required maxlength="190" placeholder="you@example.com">
            </label>
            <label class="field">
              <span>Which best describes you?</span>
              <select name="cohort_fit" required>
                <option value="">Choose one</option>
                <?php foreach ($cohortOptions as $value => $label): ?>
                  <option value="<?= esc($value) ?>"<?= $old('cohort_fit') === esc($value) ? ' selected' : '' ?>><?= esc($label) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <label class="field">
              <span>What gets in the way most?</span>
              <select name="routine_friction" required>
                <option value="">Choose one</option>
                <?php foreach ($frictionOptions as $value => $label): ?>
                  <option value="<?= esc($value) ?>"<?= $old('routine_friction') === esc($value) ? ' selected' : '' ?>><?= esc($label) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <label class="consent">
              <input type="checkbox" name="marketing_consent" value="1" required<?= (string)($_POST['marketing_consent'] ?? '') === '1' ? ' checked' : '' ?>>
              <span>Email me founding-pilot updates and invitations. I can unsubscribe at any time. See the <a href="#privacy">privacy note</a>.</span>
            </label>
            <button class="button button-primary submit" type="submit">Request founding access <span aria-hidden="true">→</span></button>
          </form>
        <?php endif; ?>
      </div>
    </section>

    <section class="privacy-note" id="privacy">
      <h2>Privacy note</h2>
      <p>We use the information above to evaluate pilot fit and send the updates you requested. We record the source, consent wording version, timestamp, and a one-way hash of the submitting IP address for abuse prevention and consent evidence. We do not create an order, activate tracking pixels, or sell this information. Every marketing email must include an unsubscribe path.</p>
    </section>
  </main>

  <footer>
    <a class="wordmark wordmark-footer" href="/">
      <span class="sunmark" aria-hidden="true">↑</span>
      <span>UPWARD<small>FEEL THE LIFT.</small></span>
    </a>
    <p>Founding pilot · Not yet for sale</p>
    <p>© <?= date('Y') ?> Upward. All rights reserved.</p>
  </footer>
</body>
</html>
