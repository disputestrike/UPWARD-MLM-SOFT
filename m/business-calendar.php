<?php
declare(strict_types=1);
/* Calendar of the partner's 28-day activity cycle and their next Smartship. */
$PTITLE = 'Calendar';
require_once __DIR__.'/inc/person_auth.php';
business_require_login();
$person = business_current_person();
$db = db();
$month = preg_match('/^\d{4}-\d{2}$/', (string)($_GET['month'] ?? '')) ? (string)$_GET['month'] : '';
$error = '';
try { $cal = backoffice_calendar($db, $person, $month); } catch (Throwable $e) { $cal = null; $error = 'The calendar cannot be shown right now. Please try again shortly.'; }
$ACTIVE = 'business';
require_once __DIR__.'/inc/header.php';
echo backoffice_styles();
?>
<main class="bo"><div class="wrap">
  <?= backoffice_top('Calendar', 'Your activity cycle and your next Smartship.') ?>
  <?= backoffice_nav('calendar', $person) ?>
  <?php if ($error): ?><div class="bo-err" role="alert"><?= esc($error) ?></div><?php endif; ?>
  <?php if ($cal): $a = $cal['activity']; $next = $cal['next_smartship']; ?>
    <div class="bo-grid">
      <section class="bo-card"><h2>This cycle</h2>
        <?php if (!$a): ?><p class="bo-empty">Your activity cycle cannot be shown right now.</p>
        <?php else: ?>
          <div class="bo-kv"><span>Cycle</span><b><?= esc(backoffice_date((string)$a['cycle_start'])) ?> &ndash; <?= esc(backoffice_date(date('Y-m-d', strtotime((string)$a['cycle_end']) - 86400))) ?></b></div>
          <div class="bo-kv"><span>PV so far</span><b><?= esc(number_format((float)$a['pv'], 2)) ?> of <?= esc(number_format((float)$a['pv_required'], 0)) ?></b></div>
          <div class="bo-kv"><span>Status</span><b><?= $a['active'] ? 'Active, '.(int)$a['days_left'].' days left' : 'Not active' ?></b></div>
          <?php if ((string)$a['active_until'] !== ''): ?><div class="bo-kv"><span>Active until</span><b><?= esc(backoffice_date((string)$a['active_until'])) ?></b></div><?php endif; ?>
        <?php endif; ?>
      </section>
      <section class="bo-card"><h2>Smartship</h2>
        <?php if ($next): ?>
          <div class="bo-muted">Next Smartship</div><div class="bo-big"><?= esc(backoffice_date((string)$next['next_ship'], 'D j M Y')) ?></div>
          <div class="bo-muted"><?= esc((string)$next['product_name'] !== '' ? (string)$next['product_name'] : 'Product '.(int)$next['product_id']) ?> &times; <?= (int)$next['qty'] ?>, every <?= (int)$next['interval_days'] ?> days</div>
          <p class="bo-small"><a href="/m/subscription.php">Change, skip or pause</a></p>
        <?php else: ?>
          <p class="bo-empty">You have no Smartship. A Smartship every cycle keeps your own PV coming in on time.</p>
          <a class="btn btn-out bo-sm" href="/m/subscription.php">Set up Smartship</a>
        <?php endif; ?>
      </section>
    </div>
    <section class="bo-card" aria-labelledby="cal-h"><h2 id="cal-h">Calendar</h2>
      <div class="bo-btns bo-noprint" style="margin-bottom:10px"><a class="btn btn-out bo-sm" href="/m/business-calendar.php?month=<?= esc($cal['prev']) ?>">Earlier</a><a class="btn btn-out bo-sm" href="/m/business-calendar.php">This cycle</a><a class="btn btn-out bo-sm" href="/m/business-calendar.php?month=<?= esc($cal['next']) ?>">Later</a></div>
      <div class="bo-grid">
      <?php foreach ($cal['months'] as $m): ?>
        <table class="bo-cal"><caption><?= esc($m['label']) ?></caption>
          <thead><tr><?php foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $d): ?><th scope="col"><?= $d ?></th><?php endforeach; ?></tr></thead><tbody>
          <?php foreach ($m['weeks'] as $week): ?><tr><?php foreach ($week as $cell): ?>
            <?php if ($cell === null): ?><td class="out"></td><?php else:
              $classes = trim(($cell['in_cycle'] ? 'in ' : '').($cell['ship'] ? 'ship ' : '').($cell['today'] ? 'today ' : '').($cell['marks'] ? 'mark' : '')); ?>
              <td class="<?= esc($classes) ?>"<?= $cell['marks'] ? ' title="'.esc(implode(', ', $cell['marks'])).'"' : '' ?>><?= (int)$cell['day'] ?><?php if ($cell['marks']): ?><span class="bo-muted" style="display:block;font-size:.6rem;line-height:1.1;overflow:hidden;text-overflow:ellipsis"><?= esc(implode(', ', $cell['marks'])) ?></span><?php endif; ?></td>
            <?php endif; endforeach; ?></tr><?php endforeach; ?>
          </tbody></table>
      <?php endforeach; ?>
      </div>
      <div class="bo-legend"><span><i style="background:#fbefe9"></i>Current cycle</span><span><i style="background:var(--bone2)"></i>Smartship</span><span><i style="outline:2px solid var(--ink)"></i>Today</span></div>
    </section>
  <?php endif; ?>
</div></main>
<?php require_once __DIR__.'/inc/footer.php'; ?>
