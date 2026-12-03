<?php
declare(strict_types=1);

$appRoot = is_dir(dirname(__DIR__).'/m') ? dirname(__DIR__) : '/var/www/html';
require_once $appRoot.'/m/inc/lib.php';
require_once $appRoot.'/m/inc/legacy_preservation.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$apply = in_array('--apply', $argv, true);
/* --blank-old-secrets alone removes the old system's passwords and transaction codes without importing again (for a
   database whose import was reconciled before this step existed). --blank-bank-details also removes the old bank
   details; --keep-old-secrets leaves everything. See legacy_blank_old_secrets() in m/inc/legacy_preservation.php. */
$blankOnly = !$apply && in_array('--blank-old-secrets', $argv, true);
$blankBank = in_array('--blank-bank-details', $argv, true);
$keepSecrets = in_array('--keep-old-secrets', $argv, true);
if (($apply || $blankOnly) && (string)(getenv('LEGACY_IMPORT_ENABLED') ?: '') !== '1') {
    fwrite(STDERR, "Apply mode requires LEGACY_IMPORT_ENABLED=1.\n");
    exit(2);
}

$db = db();
if (!$db) {
    fwrite(STDERR, "Database is unavailable.\n");
    exit(3);
}
$db->set_charset('utf8mb4');

if ($blankOnly) {
    $last = $db->query("SELECT status FROM m_legacy_import_runs WHERE mode='apply' ORDER BY id DESC LIMIT 1");
    $lastStatus = $last ? (string)($last->fetch_row()[0] ?? '') : '';
    if ($lastStatus !== 'reconciled') {
        fwrite(STDERR, "The last import run is not reconciled, so nothing was blanked. Run the import with --apply first.\n");
        exit(5);
    }
    echo json_encode(['old_secrets_blanked' => legacy_blank_old_secrets($db, $blankBank)]), "\n";
    exit(0);
}

$schemaRow = $db->query('SELECT DATABASE()')->fetch_row();
$schema = (string)($schemaRow[0] ?? '');
$counts = legacy_source_counts($db);
$runRef = 'LEGACY-'.gmdate('Ymd-His').'-'.strtoupper(bin2hex(random_bytes(4)));
$mode = $apply ? 'apply' : 'dry-run';
$startedBy = substr(trim((string)(getenv('LEGACY_IMPORT_OPERATOR') ?: 'cli')), 0, 110);
$sourceCountsJson = json_encode($counts, JSON_UNESCAPED_SLASHES);
if (!is_string($sourceCountsJson)) throw new RuntimeException('Could not encode source counts.');

if ($apply) {
    $run = $db->prepare('INSERT INTO m_legacy_import_runs (run_ref,mode,status,source_schema_name,source_counts,started_by) VALUES (?,?,\'running\',?,?,?)');
    $run->bind_param('sssss', $runRef, $mode, $schema, $sourceCountsJson, $startedBy);
    if (!$run->execute()) {
        fwrite(STDERR, "Could not start import run. Run migrations first.\n");
        exit(4);
    }
}

$hash = hash_init('sha256');
$targetHash = hash_init('sha256');
$coverage = [];
$targetCoverage = [];
$exceptions = [];
$batchRaw = (int)(getenv('LEGACY_IMPORT_BATCH_SIZE') ?: 1000);
$batchSize = max(100, min(5000, $batchRaw));
$transactionOpen = false;
$snapshot = null;
if ($apply) {
    $snapshot = $db->prepare(<<<'SQL'
INSERT IGNORE INTO m_legacy_record_versions
  (run_ref,source_table,source_pk,subject_id,record_sha256,payload_json)
VALUES (?,?,?,?,?,?)
SQL);
    $snapshotExists = $db->prepare(<<<'SQL'
SELECT 1 FROM m_legacy_record_versions
WHERE source_table=? AND source_pk=? AND record_sha256=?
LIMIT 1
SQL);
}

function legacy_preservation_pick_pk(mysqli $db, string $table, string $preferred): ?string
{
    $columns = [];
    $stmt = $db->prepare('SELECT COLUMN_NAME, COLUMN_KEY FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? ORDER BY ORDINAL_POSITION');
    $stmt->bind_param('s', $table);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $columns[(string)$row['COLUMN_NAME']] = (string)$row['COLUMN_KEY'];
    }
    if (!$columns) return null;
    if ($preferred !== '' && isset($columns[$preferred])) return $preferred;
    foreach ($columns as $column => $key) if ($key === 'PRI') return $column;
    foreach (['id','ID','am_id','pd_id','mid','user_id','invoice_no'] as $candidate) {
        if (isset($columns[$candidate])) return $candidate;
    }
    return array_key_first($columns);
}

try {
    foreach (legacy_preservation_tables_for_db($db) as $table => $config) {
        if (($counts[$table] ?? null) === null) {
            $coverage[$table] = null;
            continue;
        }
        $pk = legacy_preservation_pick_pk($db, $table, (string)$config['pk']);
        if ($pk === null) {
            $coverage[$table] = null;
            continue;
        }
        $subjectColumn = (string)($config['subject'] ?? '');
        $safeTable = legacy_preservation_identifier($table);
        $safePk = legacy_preservation_identifier($pk);
        $result = $db->query("SELECT * FROM {$safeTable} ORDER BY {$safePk}");
        if (!$result) throw new RuntimeException('Could not read '.$table.'.');
        $covered = 0;
        $persisted = 0;
        $batchCount = 0;
        if ($apply) {
            if (!$db->begin_transaction()) throw new RuntimeException('Could not start preservation batch for '.$table.'.');
            $transactionOpen = true;
        }
        while ($row = $result->fetch_assoc()) {
            $sourcePk = trim((string)($row[$pk] ?? ''));
            if ($sourcePk === '') throw new RuntimeException($table.' contains a row without its primary key.');
            $subject = $subjectColumn !== '' ? trim((string)($row[$subjectColumn] ?? '')) : '';
            $json = legacy_preservation_json($row);
            $digest = hash('sha256', $json);
            hash_update($hash, $table."\0".$sourcePk."\0".$digest."\n");
            if ($apply) {
                $snapshot->bind_param('ssssss', $runRef, $table, $sourcePk, $subject, $digest, $json);
                if (!$snapshot->execute()) throw new RuntimeException('Could not preserve '.$table.' row '.$sourcePk.'.');
                if ($snapshot->affected_rows !== 1) {
                    $snapshotExists->bind_param('sss', $table, $sourcePk, $digest);
                    if (!$snapshotExists->execute() || !$snapshotExists->get_result()->fetch_row()) {
                        throw new RuntimeException('Could not verify preserved '.$table.' row '.$sourcePk.'.');
                    }
                }
                hash_update($targetHash, $table."\0".$sourcePk."\0".$digest."\n");
                $persisted++;
                legacy_import_typed($db, $table, $config, $sourcePk, $row, $digest);
                $batchCount++;
                if ($batchCount >= $batchSize) {
                    if (!$db->commit()) throw new RuntimeException('Could not commit preservation batch for '.$table.'.');
                    $transactionOpen = false;
                    if (!$db->begin_transaction()) throw new RuntimeException('Could not continue preservation batch for '.$table.'.');
                    $transactionOpen = true;
                    $batchCount = 0;
                }
            }
            $covered++;
        }
        if ($apply && $transactionOpen) {
            if (!$db->commit()) throw new RuntimeException('Could not commit final preservation batch for '.$table.'.');
            $transactionOpen = false;
        }
        $coverage[$table] = $covered;
        $targetCoverage[$table] = $apply ? $persisted : null;
        echo json_encode(['table' => $table, 'source' => $counts[$table], 'covered' => $covered, 'mode' => $mode]), "\n";
    }

    $sourceDigest = hash_final($hash);
    $targetDigest = $apply ? hash_final($targetHash) : '';
    $allCovered = true;
    foreach ($counts as $table => $count) {
        if ($count !== null && ($coverage[$table] ?? -1) !== $count) {
            $allCovered = false;
            $exceptions[] = $table.':count_mismatch';
        }
        if ($apply && $count !== null && ($targetCoverage[$table] ?? -1) !== $count) {
            $allCovered = false;
            $exceptions[] = $table.':persisted_count_mismatch';
        }
    }
    if ($apply && !hash_equals($sourceDigest, $targetDigest)) {
        $allCovered = false;
        $exceptions[] = 'source_target_digest_mismatch';
    }
    $status = $allCovered ? ($apply ? 'reconciled' : 'dry_run_ok') : 'exceptions';
    if ($apply) {
        $targetCountsJson = json_encode($targetCoverage, JSON_UNESCAPED_SLASHES);
        $exceptionCount = count($exceptions);
        $finish = $db->prepare(<<<'SQL'
UPDATE m_legacy_import_runs
SET status=?,target_counts=?,source_digest=?,target_digest=?,exception_count=?,completed_at=NOW()
WHERE run_ref=?
SQL);
        $finish->bind_param('ssssis', $status, $targetCountsJson, $sourceDigest, $targetDigest, $exceptionCount, $runRef);
        if (!$finish->execute()) throw new RuntimeException('Could not finalize import run.');
        /* the run is reconciled: the old system's passwords and transaction codes are no longer needed for anything */
        if ($status === 'reconciled' && !$keepSecrets) {
            echo json_encode(['old_secrets_blanked' => legacy_blank_old_secrets($db, $blankBank)]), "\n";
        }
    }
    echo json_encode([
        'run_ref' => $runRef,
        'mode' => $mode,
        'status' => $status,
        'source_digest' => $sourceDigest,
        'source_counts' => $counts,
        'covered_counts' => $coverage,
        'persisted_counts' => $targetCoverage,
        'target_digest' => $targetDigest,
        'exceptions' => $exceptions,
    ], JSON_UNESCAPED_SLASHES), "\n";
    exit($allCovered ? 0 : 5);
} catch (Throwable $error) {
    if ($apply) {
        if ($transactionOpen) {
            @$db->rollback();
            $transactionOpen = false;
        }
        $failed = $db->prepare("UPDATE m_legacy_import_runs SET status='failed',exception_count=exception_count+1,completed_at=NOW() WHERE run_ref=?");
        if ($failed) {
            $failed->bind_param('s', $runRef);
            @$failed->execute();
        }
    }
    fwrite(STDERR, 'Legacy preservation failed: '.$error->getMessage()."\n");
    exit(6);
}
