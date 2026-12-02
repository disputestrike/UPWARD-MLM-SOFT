<?php
declare(strict_types=1);
/* The compensation plan in force today, rendered from the live plan rules the owner edits in
   the Plan editor. Rules only: no income examples. The income disclosure is linked. */
$PTITLE = 'Compensation plan';
require_once __DIR__.'/inc/person_auth.php';
business_require_login();
$person = business_current_person();
$db = db();
$memberId = (string)$person['legacy_distributor_id'];
$error = '';
$plan = null;
try { $plan = backoffice_plan($db); } catch (Throwable $e) { $error = 'The plan cannot be shown right now. Please try again shortly.'; }
$money = backoffice_money_context($db, $memberId);
$local = static fn(float $points): string => backoffice_local($points, $money);
$pts = static fn(float $points): string => rtrim(rtrim(number_format($points, 2, '.', ','), '0'), '.');
$pct = static fn(float $rate): string => backoffice_percent($rate);
$ACTIVE = 'business';
require_once __DIR__.'/inc/header.php';
echo backoffice_styles();
?>
<main class="bo"><div class="wrap">
  <?= backoffice_top('Compensation plan', 'The rules in force today, exactly as the weekly close applies them.', '<a class="btn btn-out" href="/m/income-disclosure.php">Income disclosure</a>') ?>
  <?= backoffice_nav('plan', $person) ?>
  <?php if ($error): ?><div class="bo-err" role="alert"><?= esc($error) ?></div><?php endif; ?>
  <?php if ($plan): $r = $plan['rules']; $ladder = $plan['ladder']; $names = []; foreach ($ladder as $row) $names[(int)$row['rank']] = (string)$row['name']; ?>
    <div class="bo-alert"><span>This page explains how pay is worked out. It does not say what anyone will earn. Read the <a href="/m/income-disclosure.php">income disclosure</a> for what Brand Partners have actually been paid.</span></div>

    <section class="bo-card"><h2><?= esc((string)$r['name']) ?></h2>
      <p>Pay is worked out every week, in points. 1 point is worth <?= esc($local(1.0)) ?> in <?= esc((string)($money['country']['name'] ?? $money['currency'])) ?> at today's commission rate; points become money only when a payout is requested.<?= (string)($r['version'] ?? '') !== '' ? ' Plan version '.esc((string)$r['version']).'.' : '' ?></p>
      <p>Total pay for a week is never more than <?= esc($pct((float)$r['aggregate_cap'])) ?> of that week's sales. When a week would go over, the Diamond pool is reduced first, then Team Binary at <?= esc($names[(int)$r['compress_min_rank']] ?? 'the top ranks') ?> and above; rank awards held back are paid in later weeks, never canceled.</p>
    </section>

    <div class="bo-grid">
      <section class="bo-card"><h2>Staying active</h2>
        <div class="bo-kv"><span>PV needed each cycle (your orders and your customers&rsquo;)</span><b><?= esc($pts((float)$r['activity_pv'])) ?> PV</b></div>
        <div class="bo-kv"><span>Cycle length</span><b><?= (int)$r['cycle_days'] ?> days</b></div>
        <?php foreach ($r['binary_tiers'] as $tier): ?><div class="bo-kv"><span>Team Binary rate from <?= esc($pts((float)$tier['min_pv'])) ?> PV in the cycle</span><b><?= esc($pct((float)$tier['rate'])) ?></b></div><?php endforeach; ?>
        <p class="bo-muted bo-small">Binary qualified means active, with one active personally enrolled Brand Partner on the left and one on the right.</p>
      </section>
      <section class="bo-card"><h2>Customers and new partners</h2>
        <div class="bo-kv"><span>Customer commission, on your retail customers&rsquo; volume</span><b><?= esc($pct((float)$r['customer_rate'])) ?></b></div>
        <div class="bo-kv"><span>Fast Start, on a new partner&rsquo;s first pack PV, to the enroller</span><b><?= esc($pct((float)$r['fast_start_rate'])) ?></b></div>
        <?php foreach ($r['mentorship_rates'] as $i => $rate): ?><div class="bo-kv"><span>Mentorship, of that Fast Start, <?= $i === 0 ? 'to the enroller&rsquo;s enroller' : 'generation '.($i + 1) ?></span><b><?= esc($pct((float)$rate)) ?></b></div><?php endforeach; ?>
        <p class="bo-muted bo-small">Fast Start and Mentorship are paid only on a newly enrolled person&rsquo;s first pack order, never on reorders.</p>
      </section>
      <section class="bo-card"><h2>Team Binary</h2>
        <p>Paid on the smaller of your two placement teams&rsquo; volume, at your binary rate.</p>
        <div class="bo-kv"><span>Each team needs at least</span><b><?= esc($pts((float)$r['binary_leg_min'])) ?> points over <?= (int)$r['binary_leg_window_weeks'] ?> weeks</b></div>
        <div class="bo-kv"><span>Unused volume carries forward for</span><b><?= (int)$r['binary_carry_weeks'] ?> weeks</b></div>
        <p class="bo-muted bo-small">Each rank has a weekly maximum (table below); volume over it is used up.</p>
      </section>
    </div>

    <div class="bo-grid">
      <section class="bo-card"><h2>Unilevel</h2>
        <?php if (!$r['unilevel']): ?><p class="bo-empty">Not part of this plan version.</p><?php endif; ?>
        <?php foreach ($r['unilevel'] as $i => $gen): ?><div class="bo-kv"><span>Generation <?= $i + 1 ?> (from <?= esc($names[(int)$gen['min_rank']] ?? 'rank '.(int)$gen['min_rank']) ?>)</span><b><?= esc($pct((float)$gen['rate'])) ?></b></div><?php endforeach; ?>
        <p class="bo-muted bo-small">On the enrollment tree<?= !empty($r['unilevel_compression']) ? ', with compression: inactive partners are skipped' : '' ?>.</p>
      </section>
      <section class="bo-card"><h2>Leadership Match</h2>
        <?php if (!$r['leadership_match']): ?><p class="bo-empty">Not part of this plan version.</p><?php endif; ?>
        <?php foreach ($r['leadership_match'] as $i => $gen): ?><div class="bo-kv"><span>Of the Unilevel of your personally enrolled partners, generation <?= $i + 1 ?> (from <?= esc($names[(int)$gen['min_rank']] ?? 'rank '.(int)$gen['min_rank']) ?>)</span><b><?= esc($pct((float)$gen['rate'])) ?></b></div><?php endforeach; ?>
      </section>
      <section class="bo-card"><h2>Diamond pool and returns</h2>
        <div class="bo-kv"><span>Diamond pool, of worldwide volume</span><b><?= esc($pct((float)$r['pool_rate'])) ?></b></div>
        <div class="bo-kv"><span>Shared by</span><b><?= esc($names[(int)$r['pool_min_rank']] ?? 'rank '.(int)$r['pool_min_rank']) ?> and above, once <?= (int)$r['pool_min_qualifiers'] ?> qualify</b></div>
        <div class="bo-kv"><span>A refund takes back the pay it created, from future pay, for</span><b><?= (int)$r['clawback_months'] ?> months</b></div>
      </section>
    </div>

    <section class="bo-card"><h2>Ranks</h2>
      <p>Checked every week on the last <?= (int)$r['rank_window_weeks'] ?> weeks. You are paid at the rank you qualify for that week; a title is yours after qualifying <?= (int)$r['rank_hold_weeks'] ?> weeks in a row. Your own PV counts up to <?= esc($pts((float)$r['rank_pv_cap'])) ?> per cycle and a pack up to <?= esc($pts((float)$r['rank_pack_cap'])) ?>; own customers are those who ordered in the last <?= (int)$r['rank_customer_cycles'] ?> cycles.</p>
      <table class="bo-table"><thead><tr><th>Rank</th><th class="bo-r">LTV</th><th class="bo-r">STV</th><th class="bo-r">Own customers</th><th class="bo-r">Binary weekly max</th><th class="bo-r">Lifestyle Bonus</th><th class="bo-r">Rank award</th></tr></thead><tbody>
      <?php foreach ($ladder as $row): ?><tr>
        <td data-label="Rank"><?= esc((string)$row['name']) ?></td>
        <td data-label="LTV" class="bo-r"><?= esc($pts((float)$row['ltv'])) ?></td>
        <td data-label="STV" class="bo-r"><?= esc($pts((float)$row['stv'])) ?></td>
        <td data-label="Own customers" class="bo-r"><?= (int)$row['customers'] ?></td>
        <td data-label="Binary weekly max" class="bo-r"><?= esc($pts((float)$row['binary_cap_weekly'])) ?> pts<br><small><?= esc($local((float)$row['binary_cap_weekly'])) ?></small></td>
        <td data-label="Lifestyle Bonus" class="bo-r"><?= (float)$row['lifestyle_rate'] > 0 ? esc($pct((float)$row['lifestyle_rate'])) : '&mdash;' ?><?= (float)$row['lifestyle_cap_weekly'] > 0 ? '<br><small>up to '.esc($pts((float)$row['lifestyle_cap_weekly'])).' pts a week</small>' : '' ?></td>
        <td data-label="Rank award" class="bo-r"><?= (float)$row['award'] > 0 ? esc($pts((float)$row['award'])).' pts<br><small>'.esc($local((float)$row['award'])).'</small>' : '&mdash;' ?></td></tr><?php endforeach; ?>
      </tbody></table>
      <p class="bo-muted bo-small">LTV is the lesser placement team&rsquo;s volume; STV is your sponsor team&rsquo;s volume with the biggest leg counted only up to a limit. The Lifestyle Bonus is a differential team bonus. Rank awards are paid once per title in <?= (int)$r['award_installments'] ?> installments <?= (int)$r['award_installment_interval_weeks'] ?> weeks apart<?= !empty($r['award_requires_rank_held']) ? ', while the rank is held' : '' ?>; a skipped title&rsquo;s award is paid too.</p>
    </section>
  <?php endif; ?>
</div></main>
<?php require_once __DIR__.'/inc/footer.php'; ?>
