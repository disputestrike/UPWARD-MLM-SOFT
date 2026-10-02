<?php
declare(strict_types=1);
$PTITLE = 'Verification (KYC)';
require_once __DIR__.'/inc/person_auth.php';
business_require_login();
$person = business_current_person();
$db = db();
$personRef = (string)$person['person_ref'];
$settings = support_settings();
$message = '';
$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $docType = (string)($_POST['doc_type'] ?? '');
    if (!csrf_ok($_POST['csrf'] ?? '')) {
        $error = 'Your session expired. Please try again.';
    } elseif (!rate_limit('support-kyc:'.$personRef, 12, 3600)) {
        $error = 'Too many uploads in the last hour. Please try again later.';
    } elseif (!isset(KYC_DOC_TYPES[$docType])) {
        $error = 'Choose a document type.';
    } elseif (!isset(KYC_DOC_TYPES[$docType]['subtypes'][(string)($_POST['doc_subtype'] ?? '')])) {
        $error = 'Choose which document you are uploading.';
    } elseif (!support_upload_present($_FILES['document'] ?? null)) {
        $error = 'Choose a file to upload.';
    } else {
        [$stored, $file] = support_store_upload($db, $_FILES['document'], 'kyc', $personRef, $personRef);
        if (!$stored) {
            $error = (string)$file;
        } else {
            $result = kyc_submit_document($db, $personRef, $docType, (string)$_POST['doc_subtype'], $file);
            if ($result['ok']) $message = $result['message'];
            else { $error = $result['message']; support_file_discard($db, $file); }
        }
    }
}

$status = kyc_status($db, $personRef);
$types = kyc_type_statuses($db, $personRef);
$required = kyc_required_types();
$documents = kyc_documents_for($db, $personRef);
$latest = [];
foreach ($documents as $document) if (!isset($latest[$document['doc_type']]) && $document['status'] !== 'superseded') $latest[$document['doc_type']] = $document;
$summary = [
    'approved' => 'Your verification is complete.',
    'pending' => 'Your documents are with our team. We will email you when they have been reviewed.',
    'rejected' => 'A document could not be approved. Read the reason below and upload a new copy.',
    'none' => 'Upload '.(count($required) > 1 ? 'a photo ID and a proof of address' : 'a photo ID').' to verify your account.'.($settings['payout_profile_requires_kyc'] ? ' Verification is needed before your first payout.' : ''),
];
$stateLabel = ['approved' => 'Approved', 'pending' => 'Waiting for review', 'rejected' => 'Not approved', 'none' => 'Not uploaded', 'superseded' => 'Replaced'];
$unread = announcements_unread_count($db, $person);
$ACTIVE = 'business';
require __DIR__.'/inc/header.php';
echo support_business_styles();
?>
<main class="biz"><div class="wrap">
  <div class="biz-hero"><div><div class="eyebrow">Upward Business Center</div><h1>Verification (KYC)</h1><p>We check who we pay. Upload clear photos or scans; only you and our verification team can open them. We do not ask for a BVN, NIN or any other identity number.</p></div></div>
  <?= support_business_nav('kyc', $unread) ?>
  <?php if ($message): ?><div class="biz-welcome"><?= esc($message) ?></div><?php endif; ?>
  <?php if ($error): ?><div class="sup-err" role="alert"><?= esc($error) ?></div><?php endif; ?>
  <div class="biz-panel" style="margin-bottom:18px"><span class="biz-id">Status</span><h2 style="margin:.3rem 0"><?= esc($stateLabel[$status] ?? $status) ?></h2><p class="biz-empty" style="margin:0"><?= esc($summary[$status] ?? '') ?></p></div>
  <div class="sup-grid">
    <?php foreach (KYC_DOC_TYPES as $type => $meta): $state = $types[$type] ?? 'none'; $doc = $latest[$type] ?? null; $isRequired = in_array($type, $required, true); ?>
      <section class="biz-panel">
        <h2><?= esc($meta['label']) ?><?= $isRequired ? '' : ' <small class="biz-empty">(optional)</small>' ?></h2>
        <p><span class="biz-pill"><?= esc($stateLabel[$state] ?? $state) ?></span></p>
        <?php if ($doc && $doc['status'] === 'rejected' && $doc['reason'] !== ''): ?><div class="sup-err">Reason: <?= esc($doc['reason']) ?></div><?php endif; ?>
        <?php if ($doc && $doc['status'] === 'pending'): ?><p class="biz-empty">Uploaded <?= esc(date('M j, Y', strtotime((string)$doc['submitted_at']))) ?>. Uploading again replaces it.</p><?php endif; ?>
        <?php if ($state === 'approved'): ?>
          <details><summary>Upload a newer document</summary>
        <?php endif; ?>
        <form method="post" enctype="multipart/form-data" style="margin-top:10px">
          <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="doc_type" value="<?= esc($type) ?>">
          <label class="field"><span>Document</span><select name="doc_subtype" required><option value="">Choose one</option><?php foreach ($meta['subtypes'] as $key => $label): ?><option value="<?= esc($key) ?>"><?= esc($label) ?></option><?php endforeach; ?></select></label>
          <label class="field"><span>File</span><input type="file" name="document" accept="image/jpeg,image/png,image/webp,application/pdf" required><small>JPEG, PNG, WebP or PDF, up to <?= (int)$settings['attachment_max_mb'] ?> MB. All four corners visible, nothing covered.</small></label>
          <button class="btn btn-teal">Upload <?= esc(strtolower($meta['label'])) ?></button>
        </form>
        <?php if ($state === 'approved'): ?></details><?php endif; ?>
      </section>
    <?php endforeach; ?>
  </div>
  <section class="biz-panel" style="margin-top:18px"><h2>Your uploads</h2>
    <?php if (!$documents): ?><p class="biz-empty">Nothing uploaded yet.</p>
    <?php else: ?><table class="biz-table"><thead><tr><th>Document</th><th>Status</th><th>Note</th><th class="biz-r">Uploaded</th></tr></thead><tbody>
      <?php foreach ($documents as $document): $meta = KYC_DOC_TYPES[$document['doc_type']] ?? null; ?>
        <tr>
          <td><?= esc($meta ? ($meta['subtypes'][$document['doc_subtype']] ?? $meta['label']) : $document['doc_type']) ?><?php if (!empty($document['file_ref'])): ?><br><small><a href="/m/business-support-file.php?ref=<?= esc(rawurlencode((string)$document['file_ref'])) ?>" target="_blank" rel="noopener">View</a></small><?php endif; ?></td>
          <td><span class="biz-pill"><?= esc($stateLabel[$document['status']] ?? $document['status']) ?></span></td>
          <td><?= esc($document['reason']) ?></td>
          <td class="biz-r"><?= esc(date('M j, Y', strtotime((string)$document['submitted_at']))) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody></table><?php endif; ?>
  </section>
  <p style="margin-top:24px"><a href="/m/business-profile.php" style="color:var(--muted)">Next: your payout account</a></p>
</div></main>
<?php require __DIR__.'/inc/footer.php'; ?>
