<?php
declare(strict_types=1);

/*
 * Shared start of every stockist panel page (/m/stockist/).
 *
 * Only a signed-in Business Center partner with an ACTIVE stockist record gets through. Anyone
 * else sees their application status (or how to apply) and nothing from the panel.
 * Pages then have: $db, $person, $memberId, $stockist, $stockistId, $actor.
 */
if (basename((string)($_SERVER['SCRIPT_NAME'] ?? '')) === '_guard.php') { http_response_code(404); exit; }
require_once __DIR__.'/../inc/person_auth.php';
require_once __DIR__.'/../inc/stockists.php';
business_require_login();

$person = business_current_person();
$db = db();
$memberId = (string)($person['legacy_distributor_id'] ?? '');
$stockist = $db ? stockist_panel_stockist($db, $person) : null;

if (!$stockist) {
    $record = $db ? stockist_for_member($db, $memberId) : null;
    $status = $record ? (string)$record['status'] : '';
    $notes = [
        'pending' => 'Your stockist application '.($record['stockist_id'] ?? '').' is with our team. We will email you when it is decided.',
        'suspended' => 'Your stockist account is suspended, so the panel is closed. Contact support if you think this is a mistake.',
        'rejected' => 'Your last stockist application was not approved.',
        'closed' => 'Your stockist account is closed.',
    ];
    http_response_code(403);
    $PTITLE = 'Stockist panel';
    $ACTIVE = 'business';
    require_once __DIR__.'/../inc/header.php';
    ?>
<main class="biz"><div class="wrap">
  <div class="biz-hero">
    <div>
      <div class="eyebrow">Upward Business Center</div>
      <h1>Stockist panel</h1>
      <p>This panel is for Brand Partners approved as stockists. Your account is not an active stockist.</p>
    </div>
    <a class="btn btn-out" href="/m/distributor.php">Back to Business Center</a>
  </div>
  <section class="biz-panel">
    <?php if ($status !== '' && isset($notes[$status])): ?>
      <p><?= esc($notes[$status]) ?></p>
      <?php if (!empty($record['decision_note'])): ?><p class="biz-empty">Note from Upward: <?= esc($record['decision_note']) ?></p><?php endif; ?>
    <?php else: ?>
      <p>Approved stockists keep stock in their area, hand over orders that buyers collect from them, and sell over the counter.</p>
    <?php endif; ?>
    <?php if (!in_array($status, ['pending', 'suspended'], true)): ?>
      <a class="btn btn-teal" href="/m/stockist/apply.php">Apply to become a stockist</a>
    <?php endif; ?>
  </section>
</div></main>
<?php
    require_once __DIR__.'/../inc/footer.php';
    exit;
}

$stockistId = (string)$stockist['stockist_id'];
$actor = 'partner:'.$memberId;

/* Page heading, panel navigation and the result of the last action. */
function stockist_panel_top(array $stockist, string $active, string $title, string $intro, string $message = '', string $error = ''): void
{
    $links = [
        'index.php' => 'Overview',
        'orders.php' => 'Orders & handover',
        'stock.php' => 'Stock',
        'purchase.php' => 'Buy stock',
        'sales.php' => 'Counter sales',
        'transfers.php' => 'Transfers',
        'reports.php' => 'Reports',
    ];
    echo '<div class="biz-hero"><div><div class="eyebrow">Stockist panel &middot; '.esc($stockist['name']).', '.esc($stockist['city']).'</div>'
        .'<h1>'.esc($title).'</h1><p>'.esc($intro).'</p></div>'
        .'<a class="btn btn-out" href="/m/distributor.php">Business Center</a></div>';
    echo '<nav class="stockist-nav" style="display:flex;flex-wrap:wrap;gap:8px;margin:0 0 18px">';
    foreach ($links as $href => $label) {
        echo '<a class="btn '.($href === $active ? 'btn-teal' : 'btn-out').'" href="/m/stockist/'.esc($href).'">'.esc($label).'</a>';
    }
    echo '</nav>';
    if ($message !== '') echo '<div class="biz-welcome">'.esc($message).'</div>';
    if ($error !== '') echo '<div class="auth-alert">'.esc($error).'</div>';
}
