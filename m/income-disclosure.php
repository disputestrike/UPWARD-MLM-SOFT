<?php
/* Income disclosure. The plain-words statement is always here: what the program pays for, that there is no earnings
   history under this plan yet, and what most people earn. Figures appear only when the owner has entered and
   published them in admin (Content > Income disclosure); with nothing published the page shows no numbers at all.
   Like the Brand Partner page, it is shown only where the program runs (go-live audit 2026-11-12, #78 and #79). */
require_once __DIR__.'/inc/lib.php';
if (!mlm_shown()) {
    header('X-Robots-Tag: noindex');
    header('Location: /m/shop.php', true, 302);
    exit;
}
require_once __DIR__.'/inc/content.php';
$ACTIVE = 'income-disclosure';
$PTITLE = 'Income Disclosure';
$PROBOTS = 'noindex,follow';   /* indexed once the statement itself is published */
$PDESC = 'Income disclosure statement for Upward Brand Partners.';
$statement = content_income_statement_published((int)($_GET['id'] ?? 0));
if (!$statement && (int)($_GET['id'] ?? 0) > 0) $statement = content_income_statement_published();
$published = $statement ? content_income_statements_published() : [];
require_once __DIR__.'/inc/header.php';
$legalName = company_setting('legal_name');
$columns = content_income_columns();
?>
<div class="pagehead"><div class="wrap"><div class="crumb"><a href="/m/index.php">Home</a> / <a href="/m/legal.php">Legal</a></div><h1>Income Disclosure</h1></div></div>
<section><div class="wrap" style="max-width:980px">
  <div class="legal-body">
    <h2>What a Brand Partner can expect to earn</h2>
    <ul>
      <li><b>The program pays commission on product sales.</b> Nobody is paid for recruiting. Money moves only when a product is bought and paid for.</li>
      <li><b>There is no earnings history to report yet.</b> The Brand Partner program has been relaunched under a new compensation plan, and no full period has been paid under it. <?= esc($legalName) ?> will publish earnings figures on this page after the first full period.</li>
      <li><b>Most people who join a program like this earn little or nothing.</b> What a Brand Partner earns depends on the products they and their customers buy. Nobody is promised an income.</li>
      <li><b>The pack you buy when you join is a product purchase.</b> It is not an investment and it does not buy a rank or a share of anyone's sales. It carries the same money-back guarantee as any other order.</li>
    </ul>
    <p>Questions? <a href="/m/contact.php?topic=partner">Contact us</a>.</p>
  <?php if (!$statement): ?>
    <p class="content-meta">No earnings figures have been published yet.</p>
  <?php else: $currency = (string)$statement['currency']; ?>
    <h2><?= esc($statement['title']) ?></h2>
    <p class="content-meta">Period: <?= esc(content_display_date($statement['period_start'])) ?> to <?= esc(content_display_date($statement['period_end'])) ?><?php if ($statement['published_at']): ?> &middot; Published <?= esc(content_display_date($statement['published_at'])) ?><?php endif; ?></p>
    <?php if ($statement['total_partners'] !== null && $statement['total_partners'] !== ''): ?>
      <p>Brand Partners in the period: <b><?= esc(number_format((int)$statement['total_partners'])) ?></b></p>
    <?php endif; ?>
    <?php if ($statement['rows']): ?>
    <div style="overflow-x:auto">
      <table class="income-table">
        <caption>Earnings per Brand Partner during the period, in <?= esc($currency) ?>.</caption>
        <thead><tr><th scope="col">Rank or group</th><?php foreach ($columns as $label): ?><th scope="col"><?= esc($label) ?></th><?php endforeach; ?></tr></thead>
        <tbody>
        <?php foreach ($statement['rows'] as $row): ?>
          <tr><th scope="row"><?= esc((string)($row['label'] ?? '')) ?></th>
          <?php foreach (array_keys($columns) as $column): $value = $row[$column] ?? null; ?>
            <td><?= content_income_format($value === null ? null : (float)$value, $column, $currency) ?></td>
          <?php endforeach; ?></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
    <?php if (trim((string)$statement['notes_html']) !== ''): ?>
      <?= $statement['notes_html'] /* sanitised on save */ ?>
    <?php endif; ?>
    <?php if (count($published) > 1): ?>
      <h3>Earlier statements</h3>
      <ul>
        <?php foreach ($published as $item): if ((int)$item['id'] === (int)$statement['id']) continue; ?>
          <li><a href="/m/income-disclosure.php?id=<?= (int)$item['id'] ?>"><?= esc($item['title']) ?></a> (<?= esc(content_display_date($item['period_start'], 'M Y')) ?> to <?= esc(content_display_date($item['period_end'], 'M Y')) ?>)</li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  <?php endif; ?>
  </div>
</div></section>
<?= content_body_css() ?>
<style>.income-table th[scope=row]{font-weight:600;color:var(--ink)}.income-table td{white-space:nowrap}.income-table caption{caption-side:top;text-align:left;color:var(--muted);font-size:.85rem;margin-bottom:.4rem}.income-table thead th{background:var(--bone)}</style>
<?php require_once __DIR__.'/inc/footer.php'; ?>
