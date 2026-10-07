<?php
declare(strict_types=1);
/* Rank achievers: recent promotions in the partner's own organisation, and how many of
   their placement team hold each title on the left and right (the original "designation
   achievers" report). Nobody outside their organisation is listed. */
$PTITLE = 'Rank achievers';
require_once __DIR__.'/inc/person_auth.php';
business_require_login();
$person = business_current_person();
$db = db();
$memberId = (string)$person['legacy_distributor_id'];
$error = '';
$achievers = [];
$counts = [];
try {
    $achievers = backoffice_rank_achievers($db, $memberId, 100);
    $counts = backoffice_rank_leg_counts($db, $memberId);
} catch (Throwable $e) {
    $error = 'Rank achievers cannot be loaded right now. Please try again shortly.';
}
$ladder = function_exists('rank_ladder') ? rank_ladder() : [];
$hold = 12;
try { $hold = (int)comp_rules_current($db)['rank_hold_weeks']; } catch (Throwable $e) { /* plan default */ }
$ACTIVE = 'business';
require_once __DIR__.'/inc/header.php';
echo backoffice_styles();
?>
<main class="bo"><div class="wrap">
  <?= backoffice_top('Rank achievers', 'Promotions in your organisation, newest first. A title is reached after qualifying for '.$hold.' weeks in a row.') ?>
  <?= backoffice_nav('ranks', $person) ?>
  <?php if ($error): ?><div class="bo-err" role="alert"><?= esc($error) ?></div><?php endif; ?>

  <section class="bo-card" aria-labelledby="ach-h"><h2 id="ach-h">Recent promotions</h2>
    <?php if (!$achievers): ?><p class="bo-empty">No promotions in your organisation yet.</p>
    <?php else: ?><table class="bo-table"><thead><tr><th>Brand Partner</th><th>Title reached</th><th>Date</th></tr></thead><tbody>
      <?php foreach ($achievers as $row): $id = (string)$row['participant_id']; ?><tr>
        <td data-label="Brand Partner"><?= esc(hash_equals($memberId, $id) ? 'You' : ((string)$row['display_name'] !== '' ? (string)$row['display_name'] : $id)) ?><br><small><?= esc($id) ?></small></td>
        <td data-label="Title reached"><?= esc(backoffice_rank_name((int)$row['achieved_rank'])) ?></td>
        <td data-label="Date"><?= esc(backoffice_date((string)$row['achieved_at'])) ?></td></tr><?php endforeach; ?>
    </tbody></table><?php endif; ?>
  </section>

  <section class="bo-card" aria-labelledby="cnt-h"><h2 id="cnt-h">Titles in your placement team</h2>
    <?php if (!$counts): ?><p class="bo-empty">Nobody is placed below you yet.</p>
    <?php else: ?><table class="bo-table"><thead><tr><th>Title</th><th class="bo-r">Left team</th><th class="bo-r">Right team</th></tr></thead><tbody>
      <?php foreach ($ladder as $row): $r = (int)$row['rank']; if (!isset($counts[$r])) continue; ?><tr>
        <td data-label="Title"><?= esc((string)$row['name']) ?></td><td data-label="Left team" class="bo-r"><?= number_format((int)$counts[$r]['L']) ?></td><td data-label="Right team" class="bo-r"><?= number_format((int)$counts[$r]['R']) ?></td></tr><?php endforeach; ?>
    </tbody></table><?php endif; ?>
  </section>
</div></main>
<?php require_once __DIR__.'/inc/footer.php'; ?>
