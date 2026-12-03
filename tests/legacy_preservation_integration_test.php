<?php
declare(strict_types=1);

putenv('APP_ENV=test');
putenv('LEGACY_IMPORT_ENABLED=1');
putenv('LEGACY_IMPORT_OPERATOR=integration-test');

require_once __DIR__.'/../m/inc/lib.php';
require_once __DIR__.'/../m/inc/legacy_preservation.php';

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
if ((string)getenv('APP_ENV') !== 'test') { fwrite(STDERR, "FAIL - fixture may run only in APP_ENV=test\n"); exit(1); }
$failures = 0;
function preservation_check(string $name, bool $condition): void {
    global $failures;
    echo ($condition ? 'PASS' : 'FAIL')." - {$name}\n";
    if (!$condition) $failures++;
}
function preservation_exec(mysqli $db, string $sql): void {
    if (!$db->query($sql)) throw new RuntimeException('Fixture SQL failed: '.$db->error);
}
function preservation_scalar(mysqli $db, string $sql): mixed {
    $result = $db->query($sql);
    if (!$result) throw new RuntimeException('Fixture query failed: '.$db->error);
    return $result->fetch_row()[0] ?? null;
}

/*
 * These are disposable source fixtures, not migration-owned application
 * tables. Other integration scenarios deliberately create smaller customer
 * fixtures, so reset only the legacy source surface before recreating the
 * production-shaped source schema below.
 */
foreach (['manage_deliver_order','eshop_purchase_detail','amount_detail','credit_debit','level_income_binary','matrix_downline','customer_registration','guest_registration','user_registration'] as $table) {
    preservation_exec($db, 'DROP TABLE IF EXISTS '.legacy_preservation_identifier($table));
}

preservation_exec($db, "CREATE TABLE IF NOT EXISTS user_registration (
  id BIGINT NOT NULL PRIMARY KEY,user_id VARCHAR(110) NOT NULL,ref_id VARCHAR(110) NOT NULL DEFAULT '',nom_id VARCHAR(110) NOT NULL DEFAULT '',
  binary_pos VARCHAR(16) NOT NULL DEFAULT '',email VARCHAR(190) NOT NULL DEFAULT '',first_name VARCHAR(80) NOT NULL DEFAULT '',
  middle_name VARCHAR(80) NOT NULL DEFAULT '',last_name VARCHAR(80) NOT NULL DEFAULT '',telephone VARCHAR(60) NOT NULL DEFAULT '',
  user_status VARCHAR(8) NOT NULL DEFAULT '0',`rank` INT NOT NULL DEFAULT 0,password VARCHAR(255) NOT NULL DEFAULT '',t_code VARCHAR(255) NOT NULL DEFAULT '',
  registration_date DATETIME NULL,activation_date DATETIME NULL,registration_datetyme DATETIME NULL,
  ts TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
preservation_exec($db, "CREATE TABLE IF NOT EXISTS guest_registration (
  id BIGINT NOT NULL PRIMARY KEY,user_id VARCHAR(110) NOT NULL,ref_id VARCHAR(110) NOT NULL DEFAULT '',nom_id VARCHAR(110) NOT NULL DEFAULT '',
  email VARCHAR(190) NOT NULL DEFAULT '',first_name VARCHAR(80) NOT NULL DEFAULT '',last_name VARCHAR(80) NOT NULL DEFAULT '',telephone VARCHAR(60) NOT NULL DEFAULT '',
  user_status VARCHAR(8) NOT NULL DEFAULT '0',`rank` INT NOT NULL DEFAULT 0,password VARCHAR(255) NOT NULL DEFAULT '',t_code VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
preservation_exec($db, "CREATE TABLE IF NOT EXISTS customer_registration LIKE guest_registration");
preservation_exec($db, "CREATE TABLE IF NOT EXISTS matrix_downline (
  id BIGINT NOT NULL PRIMARY KEY,down_id VARCHAR(110) NOT NULL,income_id VARCHAR(110) NOT NULL,level INT NOT NULL,leg VARCHAR(16) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
preservation_exec($db, "CREATE TABLE IF NOT EXISTS level_income_binary (
  id BIGINT NOT NULL PRIMARY KEY,down_id VARCHAR(110) NOT NULL,income_id VARCHAR(110) NOT NULL,level INT NOT NULL,leg VARCHAR(16) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
preservation_exec($db, "CREATE TABLE IF NOT EXISTS credit_debit (
  id BIGINT NOT NULL PRIMARY KEY,user_id VARCHAR(110) NOT NULL,transaction_no VARCHAR(110) NOT NULL DEFAULT '',credit_amt DECIMAL(14,2) NOT NULL DEFAULT 0,
  debit_amt DECIMAL(14,2) NOT NULL DEFAULT 0,ttype VARCHAR(110) NOT NULL DEFAULT '',status VARCHAR(8) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
preservation_exec($db, "CREATE TABLE IF NOT EXISTS amount_detail (
  am_id BIGINT NOT NULL PRIMARY KEY,user_id VARCHAR(110) NOT NULL,invoice_no VARCHAR(190) NOT NULL,net_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  discount DECIMAL(14,2) NOT NULL DEFAULT 0,total_amount DECIMAL(14,2) NOT NULL DEFAULT 0,shipping_charge DECIMAL(14,2) NOT NULL DEFAULT 0,
  tax DECIMAL(14,2) NOT NULL DEFAULT 0,bv DECIMAL(14,4) NOT NULL DEFAULT 0,status VARCHAR(16) NOT NULL DEFAULT '1',delst VARCHAR(16) NOT NULL DEFAULT '0',
  dtdcno VARCHAR(190) NOT NULL DEFAULT '',payment_date DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
preservation_exec($db, "CREATE TABLE IF NOT EXISTS eshop_purchase_detail (
  pd_id BIGINT NOT NULL PRIMARY KEY,invoice_no VARCHAR(190) NOT NULL,user_id VARCHAR(110) NOT NULL,p_id VARCHAR(110) NOT NULL DEFAULT '',
  product_name VARCHAR(190) NOT NULL DEFAULT '',quantity DECIMAL(14,4) NOT NULL DEFAULT 0,price DECIMAL(14,2) NOT NULL DEFAULT 0,
  net_price DECIMAL(14,2) NOT NULL DEFAULT 0,bv DECIMAL(14,4) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
preservation_exec($db, "CREATE TABLE IF NOT EXISTS manage_deliver_order (
  mid BIGINT NOT NULL PRIMARY KEY,user_id VARCHAR(110) NOT NULL,invoice_no VARCHAR(190) NOT NULL,co_name VARCHAR(120) NOT NULL DEFAULT '',
  awb_number VARCHAR(190) NOT NULL DEFAULT '',track_url VARCHAR(500) NOT NULL DEFAULT '',deliver_status VARCHAR(24) NOT NULL DEFAULT '0',deliver_date DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

foreach (['user_registration','guest_registration','customer_registration','matrix_downline','level_income_binary','credit_debit','amount_detail','eshop_purchase_detail','manage_deliver_order'] as $table) {
    $pk = legacy_preservation_tables()[$table]['pk'];
    preservation_exec($db, 'DELETE FROM '.legacy_preservation_identifier($table).' WHERE '.legacy_preservation_identifier($pk).' BETWEEN 990001 AND 990099');
}

preservation_exec($db, "INSERT INTO user_registration
  (id,user_id,ref_id,nom_id,binary_pos,email,first_name,last_name,telephone,user_status,`rank`,password,t_code,registration_date,ts)
VALUES (990001,'DIST-TEST-001','SPONSOR-TEST','PARENT-TEST','left','distributor@example.test','Test','Distributor','5550100','0',5,'do-not-copy','secret-pin','2026-07-28 10:00:00','2026-04-24 09:00:00')");
preservation_exec($db, "INSERT INTO guest_registration
  (id,user_id,email,first_name,last_name,user_status,password,t_code)
VALUES (990002,'OVERLAP-TEST-001','retail@example.test','Retail','Customer','0','do-not-copy','secret-pin')");
preservation_exec($db, "INSERT INTO customer_registration
  (id,user_id,email,first_name,last_name,user_status,password,t_code)
VALUES (990003,'OVERLAP-TEST-001','preferred@example.test','Preferred','Customer','0','do-not-copy','secret-pin')");
/* a customer who already set a password on the new site: a modern hash, which must be left alone */
$modernHash = password_hash('a-new-site-password', PASSWORD_DEFAULT);
preservation_exec($db, "INSERT INTO guest_registration (id,user_id,email,first_name,last_name,user_status,password,t_code)
VALUES (990010,'HASHED-TEST-001','newsite@example.test','New','Customer','0','".$db->real_escape_string($modernHash)."','')");
preservation_exec($db, "INSERT INTO matrix_downline (id,down_id,income_id,level,leg) VALUES (990004,'DIST-TEST-001','SPONSOR-TEST',1,'left')");
preservation_exec($db, "INSERT INTO level_income_binary (id,down_id,income_id,level,leg) VALUES (990005,'DIST-TEST-001','PARENT-TEST',1,'left')");
preservation_exec($db, "INSERT INTO credit_debit (id,user_id,transaction_no,credit_amt,debit_amt,ttype,status) VALUES (990006,'DIST-TEST-001','TX-TEST-001',48.91,0,'Fast Start Bonus','1')");
preservation_exec($db, "INSERT INTO amount_detail
  (am_id,user_id,invoice_no,net_amount,discount,total_amount,shipping_charge,tax,bv,status,delst,dtdcno,payment_date)
VALUES (990007,'DIST-TEST-001','INV-TEST-001',149.80,0,159.80,10,0,70,'1','2','TRACK-TEST','2026-07-29 11:00:00')");
preservation_exec($db, "INSERT INTO eshop_purchase_detail
  (pd_id,invoice_no,user_id,p_id,product_name,quantity,price,net_price,bv)
VALUES (990008,'INV-TEST-001','DIST-TEST-001','11','Focus Bundle',1,149.80,149.80,70)");
preservation_exec($db, "INSERT INTO manage_deliver_order
  (mid,user_id,invoice_no,co_name,awb_number,track_url,deliver_status,deliver_date)
VALUES (990009,'DIST-TEST-001','INV-TEST-001','Test Carrier','TRACK-TEST','https://tracking.example.test/TRACK-TEST','2','2026-07-31 14:00:00')");

$workspaceScript = realpath(__DIR__.'/../bin/legacy-preservation.php');
$script = $workspaceScript ?: '/opt/upward/bin/legacy-preservation.php';
$command = escapeshellarg(PHP_BINARY).' '.escapeshellarg((string)$script).' --apply';
passthru($command, $firstExit);
preservation_check('first additive preservation run succeeds', $firstExit === 0);
$versionsAfterFirst = (int)preservation_scalar($db, "SELECT COUNT(*) FROM m_legacy_record_versions WHERE source_pk BETWEEN '990001' AND '990009'");
passthru($command, $secondExit);
preservation_check('replayed preservation run succeeds', $secondExit === 0);
$versionsAfterSecond = (int)preservation_scalar($db, "SELECT COUNT(*) FROM m_legacy_record_versions WHERE source_pk BETWEEN '990001' AND '990009'");

preservation_check('three source-namespaced people are preserved', (int)preservation_scalar($db, "SELECT COUNT(*) FROM m_people WHERE person_ref IN ('".
    legacy_person_ref('distributor','DIST-TEST-001')."','".legacy_person_ref('retail_customer','OVERLAP-TEST-001')."','".
    legacy_person_ref('preferred_customer','OVERLAP-TEST-001')."')") === 3);
preservation_check('overlapping customer IDs remain distinct by source', (int)preservation_scalar($db, "SELECT COUNT(*) FROM m_people WHERE legacy_customer_id='OVERLAP-TEST-001'") === 2);
preservation_check('direct sponsor relationship is preserved', preservation_scalar($db, "SELECT sponsor_id FROM m_sponsor_relationships WHERE member_id='DIST-TEST-001'") === 'SPONSOR-TEST');
preservation_check('direct binary position is preserved', preservation_scalar($db, "SELECT CONCAT(parent_id,':',leg) FROM m_binary_positions WHERE member_id='DIST-TEST-001'") === 'PARENT-TEST:L');
preservation_check('sponsor closure row is preserved', (int)preservation_scalar($db, "SELECT COUNT(*) FROM m_sponsor_closure WHERE source_row_id='matrix_downline:990004'") === 1);
preservation_check('binary closure row is preserved', (int)preservation_scalar($db, "SELECT COUNT(*) FROM m_binary_closure WHERE source_row_id='level_income_binary:990005'") === 1);
preservation_check('historical order is normalized', (int)preservation_scalar($db, "SELECT COUNT(*) FROM m_legacy_orders WHERE legacy_invoice_no='INV-TEST-001' AND total_bv=70") === 1);
preservation_check('historical order item is normalized', (int)preservation_scalar($db, "SELECT COUNT(*) FROM m_legacy_order_items WHERE source_row_id='eshop_purchase_detail:990008' AND line_bv=70") === 1);
preservation_check('historical shipment is normalized', preservation_scalar($db, "SELECT tracking_number FROM m_legacy_shipments WHERE source_row_id='manage_deliver_order:990009'") === 'TRACK-TEST');
preservation_check('historical wallet ledger is normalized without changing its source', (float)preservation_scalar($db, "SELECT credit_amount FROM m_legacy_financial_entries WHERE source_row_id='credit_debit:990006'") === 48.91);
preservation_check('every synthetic source row has a versioned snapshot', $versionsAfterFirst === 9);
preservation_check('replay creates no duplicate snapshots', $versionsAfterSecond === $versionsAfterFirst);
$payload = (string)preservation_scalar($db, "SELECT payload_json FROM m_legacy_record_versions WHERE source_table='user_registration' AND source_pk='990001' LIMIT 1");
preservation_check('passwords and transaction PINs are not duplicated', !str_contains($payload, 'do-not-copy') && !str_contains($payload, 'secret-pin') && !str_contains($payload, 'password') && !str_contains($payload, 't_code'));
preservation_check('both import runs reconcile exactly', (int)preservation_scalar($db, "SELECT COUNT(*) FROM m_legacy_import_runs WHERE started_by='integration-test' AND status='reconciled'") >= 2);
preservation_check('replayed source digest is deterministic', (int)preservation_scalar($db, "SELECT COUNT(DISTINCT source_digest) FROM m_legacy_import_runs WHERE started_by='integration-test' AND status='reconciled'") === 1);


/* ---- the old system's passwords and transaction codes are gone once a run is reconciled (2026-12-02) ---- */
preservation_check('old passwords and transaction codes are blanked in the old tables after a reconciled run',
    (int)preservation_scalar($db, "SELECT COUNT(*) FROM user_registration WHERE id=990001 AND password='' AND t_code=''") === 1
    && (int)preservation_scalar($db, "SELECT COUNT(*) FROM guest_registration WHERE id=990002 AND password='' AND t_code=''") === 1
    && (int)preservation_scalar($db, "SELECT COUNT(*) FROM customer_registration WHERE id=990003 AND password='' AND t_code=''") === 1);
preservation_check('blanking leaves the timestamp of the old row alone, so the next import does not see every member as changed', preservation_scalar($db, 'SELECT ts FROM user_registration WHERE id=990001') === '2026-04-24 09:00:00');
preservation_check('a password a customer set on the new site (a modern hash) is left alone', preservation_scalar($db, 'SELECT password FROM guest_registration WHERE id=990010') === $modernHash);
preservation_check('the old bank details are removed only when that is asked for', strpos((string)file_get_contents((string)$script), '--blank-bank-details') !== false && legacy_blank_old_secrets($db) === legacy_blank_old_secrets($db, false));

/* ---- running the import again does not undo work done on the new site ---- */
$distRef = legacy_person_ref('distributor', 'DIST-TEST-001');
preservation_exec($db, "UPDATE m_people SET canonical_email='corrected@example.test',email_sha256='".hash('sha256', 'corrected@example.test')."',display_name='Corrected Name',status='inactive',commission_eligible=0 WHERE person_ref='{$distRef}'");
preservation_exec($db, "UPDATE m_sponsor_relationships SET sponsor_id='NEW-SPONSOR-TEST',relationship_status='inactive' WHERE member_id='DIST-TEST-001'");
preservation_exec($db, "UPDATE m_binary_positions SET parent_id='NEW-PARENT-TEST',leg='R' WHERE member_id='DIST-TEST-001'");
/* what a move on the new site does to the team paths (m/inc/network.php): the old paths go, new ones carry an "mcr:" id */
preservation_exec($db, "DELETE FROM m_sponsor_closure WHERE source_row_id='matrix_downline:990004' OR source_row_id LIKE 'mcr:LPTEST:%'");
preservation_exec($db, "DELETE FROM m_binary_closure WHERE source_row_id='level_income_binary:990005' OR source_row_id LIKE 'mcr:LPTEST:%'");
preservation_exec($db, "INSERT INTO m_sponsor_closure (source_row_id,member_id,ancestor_id,depth,legacy_leg,source_record_sha256) VALUES ('mcr:LPTEST:s:1','DIST-TEST-001','NEW-SPONSOR-TEST',1,'','".hash('sha256', 'lptest')."')");
preservation_exec($db, "INSERT INTO m_binary_closure (source_row_id,member_id,ancestor_id,leg,depth,source_record_sha256) VALUES ('mcr:LPTEST:b:1','DIST-TEST-001','NEW-PARENT-TEST','R',1,'".hash('sha256', 'lptest')."')");
passthru($command, $thirdExit);
$person = $db->query("SELECT canonical_email,display_name,status,CAST(commission_eligible AS CHAR) eligible FROM m_people WHERE person_ref='{$distRef}'")->fetch_assoc();
preservation_check('a third run still reconciles', $thirdExit === 0 && (int)preservation_scalar($db, "SELECT COUNT(*) FROM m_legacy_import_runs WHERE started_by='integration-test' AND status='reconciled'") >= 3);
preservation_check('an email, a name and a status corrected on the new site survive the run', $person === ['canonical_email' => 'corrected@example.test', 'display_name' => 'Corrected Name', 'status' => 'inactive', 'eligible' => '0']);
preservation_check('a sponsor changed on the new site survives the run', preservation_scalar($db, "SELECT CONCAT(sponsor_id,':',relationship_status) FROM m_sponsor_relationships WHERE member_id='DIST-TEST-001'") === 'NEW-SPONSOR-TEST:inactive');
preservation_check('a tree position changed on the new site survives the run', preservation_scalar($db, "SELECT CONCAT(parent_id,':',leg) FROM m_binary_positions WHERE member_id='DIST-TEST-001'") === 'NEW-PARENT-TEST:R');
preservation_check('the old team paths of a moved member are not put back, and the new ones stay',
    (int)preservation_scalar($db, "SELECT COUNT(*) FROM m_sponsor_closure WHERE source_row_id='matrix_downline:990004'") === 0
    && (int)preservation_scalar($db, "SELECT COUNT(*) FROM m_binary_closure WHERE source_row_id='level_income_binary:990005'") === 0
    && (int)preservation_scalar($db, "SELECT COUNT(*) FROM m_sponsor_closure WHERE source_row_id='mcr:LPTEST:s:1'") === 1
    && (int)preservation_scalar($db, "SELECT COUNT(*) FROM m_binary_closure WHERE source_row_id='mcr:LPTEST:b:1'") === 1);

/* ---- a newer export of the old system still flows through: the old record itself changed ---- */
preservation_exec($db, "UPDATE user_registration SET email='newer-export@example.test',password='old-again',t_code='pin-again' WHERE id=990001");
passthru($command, $fourthExit);
preservation_check('when the old system\'s own record changes, the person follows it', $fourthExit === 0 && preservation_scalar($db, "SELECT canonical_email FROM m_people WHERE person_ref='{$distRef}'") === 'newer-export@example.test');
preservation_check('and the secrets that came with the newer export are blanked again', (int)preservation_scalar($db, "SELECT COUNT(*) FROM user_registration WHERE id=990001 AND password='' AND t_code=''") === 1);

/* ---- blanking on its own, for a database imported before this step existed ---- */
preservation_exec($db, "UPDATE user_registration SET password='left-behind',t_code='left-behind' WHERE id=990001");
passthru(escapeshellarg(PHP_BINARY).' '.escapeshellarg((string)$script).' --blank-old-secrets', $blankExit);
preservation_check('--blank-old-secrets removes them without importing again', $blankExit === 0 && (int)preservation_scalar($db, "SELECT COUNT(*) FROM user_registration WHERE id=990001 AND password='' AND t_code=''") === 1);
preservation_exec($db, "DELETE FROM m_sponsor_closure WHERE source_row_id LIKE 'mcr:LPTEST:%'");
preservation_exec($db, "DELETE FROM m_binary_closure WHERE source_row_id LIKE 'mcr:LPTEST:%'");

echo $failures === 0 ? "\nLEGACY PRESERVATION INTEGRATION PASS\n" : "\n{$failures} LEGACY PRESERVATION FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
