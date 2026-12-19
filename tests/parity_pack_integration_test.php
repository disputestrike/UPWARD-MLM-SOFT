<?php
declare(strict_types=1);

/*
 * The parity pack (owner's decisions after the old-vs-new check, 2026-12-18), against a real MySQL. Admin pages and the
 * customer account are rendered in their own PHP process as a signed-in database operator or customer: the real
 * admin_guard(), role routes, country limits and CSRF.
 *
 *  A. Admin > Orders corrects an order's delivery address before it ships: checked as checkout checks it, in the order's
 *     country, with a reason; old and new go to the audit trail. Refused for a shipped, canceled or handed-over order,
 *     without a reason, with a bad session token, for a read-only role and for a country outside the operator's limit.
 *  B. Admin > Orders moves a pickup order to another active stockist in its country before handover, audited, with the
 *     same refusals; the order shows who it is collected from and who handed it over.
 *  C. Reports > IDs by owner (one email, several member IDs) and Old master accounts (the original grouping, from the
 *     preserved import): grouping, links, CSV, roles and country limits.
 *  D. My account shows an old customer-wallet balance as held for review, and nothing when there is none.
 */
putenv('APP_ENV=test');
if ((string)getenv('APP_URL') === '') putenv('APP_URL=http://upward.test');
if (strlen((string)getenv('APP_SECRET')) < 32) putenv('APP_SECRET=parity-pack-ci-secret-at-least-32-characters-long');
putenv('EMAIL_SENDING_ENABLED=0');
putenv('ADMIN_OPERATORS_JSON');
require_once __DIR__.'/../m/inc/lib.php';
require_once __DIR__.'/../m/inc/auth.php';
require_once __DIR__.'/../m/inc/orders.php';
mysqli_report(MYSQLI_REPORT_OFF);

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function pp_check(string $name, bool $ok, string $detail = ''): void
{
    global $failures;
    echo ($ok ? 'PASS' : 'FAIL').' - '.$name.($ok || $detail === '' ? '' : ' ['.substr(trim((string)preg_replace('/\s+/', ' ', $detail)), 0, 400).']')."\n";
    if (!$ok) $failures++;
}
function pp_q(mysqli $db, string $value): string { return "'".$db->real_escape_string($value)."'"; }
function pp_sql(mysqli $db, string $sql): void { if (!$db->query($sql)) { fwrite(STDERR, 'FIXTURE SQL FAILED: '.$db->error."\n".$sql."\n"); exit(1); } }
function pp_row(mysqli $db, string $sql): array { $r = $db->query($sql); return ($r ? $r->fetch_assoc() : null) ?: []; }
function pp_scalar(mysqli $db, string $sql) { $r = $db->query($sql); $row = $r ? $r->fetch_row() : null; return $row[0] ?? null; }

/* One page (path under m/) in its own PHP process with the given session; warnings and fatals are written into the
   output with a PHP-ERROR / PHP-FATAL marker. The response code is printed last as HTTP-CODE:<n>. */
function pp_page(string $path, array $get, array $post, array $session, bool $validCsrf = true): string
{
    $root = dirname(__DIR__);
    $config = base64_encode((string)json_encode(['root' => $root, 'page' => $root.'/m/'.$path, 'script' => '/m/'.$path, 'get' => $get, 'post' => $post,
        'session' => $session, 'csrf' => $validCsrf], JSON_UNESCAPED_SLASHES));
    $code = <<<'PHP'
putenv('APP_ENV=test');
error_reporting(E_ALL);
set_error_handler(static function (int $no, string $message, string $file, int $line): bool { echo PHP_EOL.'PHP-ERROR: '.$message.' @ '.basename($file).':'.$line.PHP_EOL; return true; });
register_shutdown_function(static function (): void { $e = error_get_last(); if ($e && in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)) echo PHP_EOL.'PHP-FATAL: '.$e['message'].' @ '.basename($e['file']).':'.$e['line'].PHP_EOL; echo PHP_EOL.'HTTP-CODE:'.(int)(http_response_code() ?: 200).PHP_EOL; });
$c = json_decode(base64_decode($argv[1]), true);
$_GET = $c['get']; $_POST = $c['post']; $_REQUEST = $_GET + $_POST;
$_SERVER['REQUEST_METHOD'] = $c['post'] ? 'POST' : 'GET';
$_SERVER['SCRIPT_NAME'] = $c['script']; $_SERVER['PHP_SELF'] = $c['script']; $_SERVER['REQUEST_URI'] = $c['script'];
$_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $_SERVER['HTTP_HOST'] = 'upward.test';
require $c['root'].'/m/inc/auth.php';
foreach ($c['session'] as $k => $v) $_SESSION[$k] = $v;
if ($c['post']) $_POST['csrf'] = $c['csrf'] ? csrf_token() : 'not-the-token';
chdir(dirname($c['page']));
try { require $c['page']; } catch (Throwable $e) { echo PHP_EOL.'PHP-FATAL: '.get_class($e).': '.$e->getMessage().' @ '.basename($e->getFile()).':'.$e->getLine().PHP_EOL; }
PHP;
    $out = [];
    exec(escapeshellarg(PHP_BINARY).' -d display_errors=0 -r '.escapeshellarg($code).' '.escapeshellarg($config).' 2>&1', $out);
    return implode(PHP_EOL, $out);
}
function pp_clean(string $html): bool { return $html !== '' && preg_match('/PHP-(ERROR|FATAL)|Fatal error|Warning:|Notice:|Deprecated:/', $html) !== 1; }
function pp_code(string $html): int { return preg_match('/HTTP-CODE:(\d+)/', $html, $m) ? (int)$m[1] : 0; }
/* the page as text: table cells and lines are kept apart by a space */
function pp_text(string $html): string { return trim((string)preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string)preg_replace('#</t[dh]>|</tr>|<br\s*/?>#i', ' ', $html)), ENT_QUOTES | ENT_HTML5))); }
function pp_snip(string $html): string {
    if (preg_match('/PHP-(ERROR|FATAL)[^\r\n]*/', $html, $m)) return $m[0];
    $text = pp_text($html);
    return $text === '' ? '(no output)' : substr($text, 0, 300);
}

/* ---------- fixtures ---------- */
$tag = strtoupper(bin2hex(random_bytes(2)));
$ops = ['admin' => 'OP-PPK-ADM-'.$tag, 'fulng' => 'OP-PPK-FNG-'.$tag, 'support' => 'OP-PPK-SUP-'.$tag, 'finng' => 'OP-PPK-FIN-'.$tag, 'viewer' => 'OP-PPK-VIEW-'.$tag];
$refs = ['a1' => 'PPKA1'.$tag, 'shipped' => 'PPKA2'.$tag, 'us' => 'PPKA3'.$tag, 'cancelled' => 'PPKA4'.$tag,
    'refunded' => 'PPKA5'.$tag, 'b1' => 'PPKB1'.$tag, 'handed' => 'PPKB2'.$tag, 'bus' => 'PPKB3'.$tag, 'bcancel' => 'PPKB4'.$tag, 'bpacked' => 'PPKB5'.$tag];
$st = ['a' => 'PPK-STA-'.$tag, 'b' => 'PPK-STB-'.$tag, 'c' => 'PPK-STC-'.$tag, 'u' => 'PPK-STU-'.$tag];
$cleanup = static function () use ($db): void {
    foreach (["DELETE FROM m_settings_audit WHERE setting_key LIKE 'order.%' AND changed_by LIKE 'OP-PPK-%'",
              "DELETE FROM m_stockist_handover_codes WHERE order_ref LIKE 'PPK%'",
              "DELETE FROM m_order_state_events WHERE order_ref LIKE 'PPK%'",
              "DELETE FROM m_order_items WHERE order_id IN (SELECT id FROM (SELECT id FROM m_orders WHERE ref LIKE 'PPK%') x)",
              "DELETE FROM m_orders WHERE ref LIKE 'PPK%'", "DELETE FROM m_stockists WHERE stockist_id LIKE 'PPK-%'",
              "DELETE FROM m_member_audit WHERE operator_id LIKE 'OP-PPK-%' OR subject_id LIKE 'OP-PPK-%'",
              "DELETE FROM m_admin_operators WHERE operator_id LIKE 'OP-PPK-%'",
              "DELETE FROM m_member_profiles WHERE member_id LIKE 'PPK-%'", "DELETE FROM m_people WHERE legacy_distributor_id LIKE 'PPK-%'",
              "DELETE FROM m_legacy_record_versions WHERE run_ref='ppk-test-run'", "DELETE FROM m_legacy_balances WHERE participant_id LIKE 'PPK-%'",
              "DELETE FROM m_shipping_zones WHERE updated_by='ppk-test'",
              "DELETE FROM m_rate WHERE rkey LIKE '%ppk%'"] as $sql) @$db->query($sql);
};
$cleanup();
register_shutdown_function($cleanup);   // a fixture that stops the run must not leave its operators behind: they switch the single admin login off for later test files
pp_check('(fixture) Nigeria and the United States are in Countries & rates', country_get('NG') !== null && country_get('US') !== null);

foreach ([['admin', 'admin', ''], ['fulng', 'fulfilment', 'NG'], ['support', 'support', ''], ['finng', 'finance', 'NG'], ['viewer', 'viewer', '']] as [$key, $role, $scope]) {
    $id = $ops[$key]; $email = strtolower($id).'@example.test';
    $stmt = $db->prepare("INSERT INTO m_admin_operators (operator_id,email,password_hash,role,warehouse_scope,status,mfa_secret_encrypted,session_version,invited_by,country_scope) VALUES (?,?,'set',?,'','active','',1,'test-parity-pack',?)");
    $stmt->bind_param('ssss', $id, $email, $role, $scope); $stmt->execute();
}
$as = static function (string $key) use ($db, $ops): array {
    $r = pp_row($db, 'SELECT operator_id,email,role,session_version FROM m_admin_operators WHERE operator_id='.pp_q($db, $ops[$key]));
    return ['m_admin' => 1, 'm_admin_last_seen' => time(), 'm_admin_authenticated_at' => time(), 'm_admin_operator_id' => $r['operator_id'], 'm_admin_role' => $r['role'],
        'm_admin_email' => $r['email'], 'm_admin_session_version' => (int)$r['session_version']];
};

foreach ([[$st['a'], 'PPK-MA-'.$tag, 'Ikeja Depot', 'Ikeja', 'NG', 'active'], [$st['b'], 'PPK-MB-'.$tag, 'Yaba Depot', 'Yaba', 'NG', 'active'],
          [$st['c'], 'PPK-MC-'.$tag, 'Closed Depot', 'Surulere', 'NG', 'suspended'], [$st['u'], 'PPK-MU-'.$tag, 'Dallas Depot', 'Dallas', 'US', 'active']] as [$sid, $member, $name, $city, $cc, $status]) {
    pp_sql($db, 'INSERT INTO m_stockists (stockist_id,member_id,name,city,country_code,status) VALUES ('.pp_q($db, $sid).','.pp_q($db, $member).','.pp_q($db, $name).','.pp_q($db, $city).','.pp_q($db, $cc).','.pp_q($db, $status).')');
}
$order = static function (string $ref, string $cc, string $status, string $payment, string $stage, string $location = '', string $handedBy = '') use ($db): int {
    $cur = $cc === 'NG' ? 'NGN' : 'USD'; $state = $cc === 'NG' ? 'Lagos' : 'TX';
    $address = $cc === 'NG' ? '1 Old Road, Ikeja Lagos 100001, Nigeria' : '400 Main St, Dallas TX 75201, United States';
    pp_sql($db, 'INSERT INTO m_orders (ref,email,name,phone,address,status,payment_status,subtotal,total,currency,amount_expected,amount_captured,country_code,ship_country,ship_state,fulfillment_stage,fulfillment_location,fulfillment_stockist_id,sales_rate,commission_rate,paid_at,payment_provider)
        VALUES ('.pp_q($db, $ref).",'ppk-buyer@example.test','Ppk Buyer','+2348000000000',".pp_q($db, $address).','.pp_q($db, $status).','.pp_q($db, $payment).",100,100,".pp_q($db, $cur).',100,100,'.pp_q($db, $cc).','.pp_q($db, $cc).','.pp_q($db, $state).','.pp_q($db, $stage).','.pp_q($db, $location).','.pp_q($db, $handedBy).",1,1,NOW(),'paystack')");
    return (int)$db->insert_id;
};
$id = [];
$id['a1'] = $order($refs['a1'], 'NG', 'paid', 'captured', 'unassigned');
$id['shipped'] = $order($refs['shipped'], 'NG', 'shipped', 'captured', 'shipped');
$id['us'] = $order($refs['us'], 'US', 'paid', 'captured', 'unassigned');
$id['cancelled'] = $order($refs['cancelled'], 'NG', 'cancelled', 'unpaid', 'unassigned');
$id['b1'] = $order($refs['b1'], 'NG', 'paid', 'captured', 'unassigned', 'stockist:'.$st['a']);
$id['handed'] = $order($refs['handed'], 'NG', 'delivered', 'captured', 'delivered', 'stockist:'.$st['a'], 'PPK-MA-'.$tag);
$id['bus'] = $order($refs['bus'], 'US', 'paid', 'captured', 'unassigned', 'stockist:'.$st['u']);
$id['refunded'] = $order($refs['refunded'], 'NG', 'paid', 'refunded', 'unassigned');   /* refunded, status not yet moved on */
$id['bcancel'] = $order($refs['bcancel'], 'NG', 'cancelled', 'unpaid', 'unassigned', 'stockist:'.$st['a']);
$id['bpacked'] = $order($refs['bpacked'], 'NG', 'processing', 'captured', 'picked', 'stockist:'.$st['a']);
$address = static fn(string $key): string => (string)pp_scalar($db, 'SELECT address FROM m_orders WHERE id='.(int)$id[$key]);
$location = static fn(string $key): string => (string)pp_scalar($db, 'SELECT fulfillment_location FROM m_orders WHERE id='.(int)$id[$key]);
$audit = static fn(string $key, string $what): array => pp_row($db, "SELECT * FROM m_settings_audit WHERE setting_key='order.".(int)$id[$key].'.'.$what."' ORDER BY id DESC LIMIT 1");
$auditCount = static fn(string $what): int => (int)pp_scalar($db, "SELECT COUNT(*) FROM m_settings_audit WHERE setting_key LIKE 'order.%.".$what."' AND changed_by LIKE 'OP-PPK-%'");

/* ================= A. correct the delivery address ================= */
echo "-- A. delivery address\n";
$oldA1 = $address('a1');
$good = ['act' => 'address', 'oid' => (string)$id['a1'], 'address' => '5 New Street', 'city' => 'Abeokuta', 'state' => 'Ogun', 'zip' => '110001', 'reason' => 'Customer called with the right street'];

$o = pp_page('admin/orders.php', ['id' => $refs['a1']], [], $as('fulng'));
$oRead = pp_page('admin/orders.php', ['id' => $refs['a1']], [], $as('support'));
pp_check('(A) the order view offers the address correction where the address is shown; a read-only role sees the address but no form', pp_clean($o) && str_contains($o, 'Correct the delivery address') && str_contains($o, 'name="act" value="address"')
    && pp_clean($oRead) && str_contains($oRead, '1 Old Road') && !str_contains($oRead, 'name="act" value="address"'), pp_snip($o));
pp_check('(A) the State field is the list checkout offers, with the order\'s state chosen, and the country is named', preg_match('#<select name="state"[^>]*>.*?<option value="Lagos" selected>Lagos</option>.*?</select>#s', $o) === 1
    && str_contains(pp_text($o), 'The country stays Nigeria.'), pp_snip($o));
$o = pp_page('admin/orders.php', ['id' => $refs['shipped']], [], $as('admin'));
pp_check('(A) a shipped order says why its address can no longer be changed, with no form', pp_clean($o) && str_contains($o, 'can no longer be changed') && !str_contains($o, 'name="act" value="address"'), pp_snip($o));

$o = pp_page('admin/orders.php', ['id' => $refs['a1']], array_merge($good, ['reason' => '']), $as('fulng'));
pp_check('(A) no reason: refused, nothing saved', str_contains(pp_text($o), 'Give a reason for the change.') && $address('a1') === $oldA1 && $auditCount('address') === 0, pp_snip($o));
$o = pp_page('admin/orders.php', ['id' => $refs['a1']], $good, $as('fulng'), false);
pp_check('(A) a bad session token: refused, nothing saved', str_contains($o, 'Session expired') && $address('a1') === $oldA1, pp_snip($o));
$o = pp_page('admin/orders.php', ['id' => $refs['a1']], $good, $as('support'));
pp_check('(A) a read-only role: refused with 403, nothing saved', pp_code($o) === 403 && str_contains($o, 'read-only') && $address('a1') === $oldA1, pp_snip($o));
$o = pp_page('admin/orders.php', ['id' => $refs['us']], array_merge($good, ['oid' => (string)$id['us'], 'state' => 'TX', 'city' => 'Austin', 'zip' => '73301']), $as('fulng'));
pp_check('(A) an operator limited to Nigeria cannot change a US order: not found, nothing saved', pp_code($o) === 404 && str_contains($o, 'Order not found') && str_contains($address('us'), '400 Main St'), pp_snip($o));
$o = pp_page('admin/orders.php', ['id' => $refs['a1']], array_merge($good, ['state' => 'Atlantis']), $as('fulng'));
pp_check('(A) a state that is not one of the country\'s states is refused', str_contains(pp_text($o), 'Choose the state from the list.') && $address('a1') === $oldA1, pp_snip($o));
$o = pp_page('admin/orders.php', ['id' => $refs['a1']], array_merge($good, ['city' => '']), $as('fulng'));
pp_check('(A) a missing city is refused', str_contains(pp_text($o), 'Enter the street address, city and state.') && $address('a1') === $oldA1, pp_snip($o));
$o = pp_page('admin/orders.php', ['id' => $refs['a1']], array_merge($good, ['address' => str_repeat('a', 191)]), $as('fulng'));
pp_check('(A) a street line over checkout\'s limit is refused, as checkout refuses it', str_contains(pp_text($o), 'too long') && $address('a1') === $oldA1, pp_snip($o));
$o = pp_page('admin/orders.php', ['id' => $refs['us']], array_merge($good, ['oid' => (string)$id['us']]), $as('admin'));
pp_check('(A) the country stays the order\'s: a Nigerian state on a US order is refused', str_contains(pp_text($o), 'Choose the state from the list.') && str_contains($address('us'), '400 Main St'), pp_snip($o));
$o = pp_page('admin/orders.php', ['id' => $refs['us']], array_merge($good, ['oid' => (string)$id['us'], 'state' => 'Texas', 'city' => 'Austin', 'zip' => '']), $as('admin'));
pp_check('(A) a US address needs its ZIP code, as at checkout', str_contains(pp_text($o), 'Enter the ZIP code.') && str_contains($address('us'), '400 Main St'), pp_snip($o));
foreach (['shipped', 'cancelled', 'handed'] as $closed) {
    $before = $address($closed);
    $o = pp_page('admin/orders.php', ['id' => $refs[$closed]], array_merge($good, ['oid' => (string)$id[$closed]]), $as('admin'));
    pp_check("(A) a {$closed} order: refused with a clear line, nothing saved", str_contains(pp_text($o), 'can no longer be changed') && $address($closed) === $before, pp_snip($o));
}

$before = $address('refunded');
$o = pp_page('admin/orders.php', ['id' => $refs['refunded']], array_merge($good, ['oid' => (string)$id['refunded']]), $as('admin'));
pp_check('(A) a refunded order (status still paid): refused as refunded, nothing saved', str_contains(pp_text($o), 'This order was refunded, so its address can no longer be changed.') && $address('refunded') === $before, pp_snip($o));
/* delivery zones that cover Lagos and Ogun only: a courier order cannot be moved to a state no zone covers, as at checkout */
$ngZones = array_map('intval', array_column($db->query("SELECT id FROM m_shipping_zones WHERE country_code='NG' AND active=1")->fetch_all(MYSQLI_ASSOC), 'id'));
if ($ngZones) pp_sql($db, 'UPDATE m_shipping_zones SET active=0 WHERE id IN ('.implode(',', $ngZones).')');
pp_sql($db, "INSERT INTO m_shipping_zones (country_code,name,match_kind,match_values,rate_local,sort_order,active,updated_by) VALUES ('NG','Ppk South West','state','Lagos, Ogun',1000,1,1,'ppk-test')");
$o = pp_page('admin/orders.php', ['id' => $refs['a1']], array_merge($good, ['state' => 'Borno', 'city' => 'Maiduguri']), $as('fulng'));
pp_check('(A) a state no delivery zone covers is refused, as checkout refuses it', str_contains(pp_text($o), 'We do not deliver to that address yet.') && $address('a1') === $oldA1 && $auditCount('address') === 0, pp_snip($o));
pp_sql($db, "DELETE FROM m_shipping_zones WHERE updated_by='ppk-test'");
if ($ngZones) pp_sql($db, 'UPDATE m_shipping_zones SET active=1 WHERE id IN ('.implode(',', $ngZones).')');

$o = pp_page('admin/orders.php', ['id' => $refs['a1']], $good, $as('fulng'));
$row = pp_row($db, 'SELECT address,ship_state,ship_country,country_code FROM m_orders WHERE id='.(int)$id['a1']);
pp_check('(A) a valid correction is saved in the checkout format, country unchanged', pp_clean($o) && str_contains(pp_text($o), 'Address saved')
    && ($row['address'] ?? '') === '5 New Street, Abeokuta Ogun 110001, Nigeria' && ($row['ship_state'] ?? '') === 'Ogun' && ($row['country_code'] ?? '') === 'NG' && ($row['ship_country'] ?? '') === 'NG', pp_snip($o).' '.json_encode($row));
$a = $audit('a1', 'address');
$aOld = json_decode((string)($a['old_value_json'] ?? ''), true); $aNew = json_decode((string)($a['new_value_json'] ?? ''), true);
pp_check('(A) the audit row keeps the old and new address, who and why', ($aOld['address'] ?? '') === $oldA1 && ($aOld['state'] ?? '') === 'Lagos'
    && ($aNew['address'] ?? '') === '5 New Street, Abeokuta Ogun 110001, Nigeria' && ($aNew['state'] ?? '') === 'Ogun'
    && ($a['changed_by'] ?? '') === $ops['fulng'] && ($a['reason'] ?? '') === 'Customer called with the right street' && $auditCount('address') === 1, json_encode($a));
$o = pp_page('admin/orders.php', ['id' => $refs['a1']], $good, $as('fulng'));
pp_check('(A) sending the same address again changes nothing and writes no second audit row', str_contains(pp_text($o), 'Nothing was changed') && $auditCount('address') === 1, pp_snip($o));

/* ================= B. change the pickup stockist ================= */
echo "-- B. pickup stockist\n";
$move = ['act' => 'stockist', 'oid' => (string)$id['b1'], 'stockist_id' => $st['b'], 'reason' => 'Buyer asked for the Yaba depot'];
$o = pp_page('admin/orders.php', ['id' => $refs['b1']], [], $as('fulng'));
pp_check('(B) a pickup order shows who it is collected from and offers the other active stockists in its country', pp_clean($o) && str_contains(pp_text($o), 'Collect from Ikeja Depot, Ikeja')
    && str_contains($o, 'Change the pickup stockist') && str_contains($o, 'value="'.$st['b'].'"') && !str_contains($o, 'value="'.$st['c'].'"') && !str_contains($o, 'value="'.$st['u'].'"'), pp_snip($o));
$o = pp_page('admin/orders.php', ['id' => $refs['handed']], [], $as('admin'));
pp_check('(B) a handed-over order shows which stockist handed it over, with no change form', pp_clean($o) && str_contains(pp_text($o), 'Handed over by Ikeja Depot') && !str_contains($o, 'name="act" value="stockist"'), pp_snip($o));

$o = pp_page('admin/orders.php', ['id' => $refs['b1']], array_merge($move, ['reason' => ' ']), $as('fulng'));
pp_check('(B) no reason: refused, the order keeps its stockist', str_contains(pp_text($o), 'Give a reason for the change.') && $location('b1') === 'stockist:'.$st['a'], pp_snip($o));
$o = pp_page('admin/orders.php', ['id' => $refs['b1']], $move, $as('fulng'), false);
pp_check('(B) a bad session token: refused', str_contains($o, 'Session expired') && $location('b1') === 'stockist:'.$st['a'], pp_snip($o));
$o = pp_page('admin/orders.php', ['id' => $refs['b1']], $move, $as('support'));
pp_check('(B) a read-only role: refused with 403', pp_code($o) === 403 && $location('b1') === 'stockist:'.$st['a'], pp_snip($o));
$o = pp_page('admin/orders.php', ['id' => $refs['b1']], array_merge($move, ['stockist_id' => $st['c']]), $as('fulng'));
pp_check('(B) a suspended stockist is refused', str_contains(pp_text($o), 'Choose an active stockist.') && $location('b1') === 'stockist:'.$st['a'], pp_snip($o));
$o = pp_page('admin/orders.php', ['id' => $refs['b1']], array_merge($move, ['stockist_id' => $st['u']]), $as('admin'));
pp_check('(B) a stockist in another country is refused', str_contains(pp_text($o), 'another country') && $location('b1') === 'stockist:'.$st['a'], pp_snip($o));
$o = pp_page('admin/orders.php', ['id' => $refs['bus']], array_merge($move, ['oid' => (string)$id['bus'], 'stockist_id' => $st['u']]), $as('fulng'));
pp_check('(B) an operator limited to Nigeria cannot move a US order: not found', pp_code($o) === 404 && $location('bus') === 'stockist:'.$st['u'], pp_snip($o));
$o = pp_page('admin/orders.php', ['id' => $refs['handed']], array_merge($move, ['oid' => (string)$id['handed']]), $as('admin'));
pp_check('(B) after handover the stockist cannot be changed', str_contains(pp_text($o), 'already been handed over') && $location('handed') === 'stockist:'.$st['a'], pp_snip($o));
$o = pp_page('admin/orders.php', ['id' => $refs['a1']], array_merge($move, ['oid' => (string)$id['a1']]), $as('admin'));
pp_check('(B) an order sent by courier has no pickup stockist to change', str_contains(pp_text($o), 'not collected from a stockist') && $location('a1') === '', pp_snip($o));

$o = pp_page('admin/orders.php', ['id' => $refs['bcancel']], array_merge($move, ['oid' => (string)$id['bcancel']]), $as('admin'));
$oView = pp_page('admin/orders.php', ['id' => $refs['bcancel']], [], $as('admin'));
pp_check('(B) a canceled order keeps its stockist and offers no change', str_contains(pp_text($o), 'This order is canceled.') && $location('bcancel') === 'stockist:'.$st['a']
    && pp_clean($oView) && !str_contains($oView, 'name="act" value="stockist"'), pp_snip($o));
$o = pp_page('admin/orders.php', ['id' => $refs['bpacked']], array_merge($move, ['oid' => (string)$id['bpacked']]), $as('admin'));
pp_check('(B) an order its stockist has started packing keeps its stockist', str_contains(pp_text($o), 'already being packed') && $location('bpacked') === 'stockist:'.$st['a'], pp_snip($o));

/* the first stockist has already sent the buyer the most codes an order may have */
pp_sql($db, 'INSERT INTO m_stockist_handover_codes (order_ref,stockist_id,code_hash,expires_at,attempts,issue_count,issued_by) VALUES ('.pp_q($db, $refs['b1']).','.pp_q($db, $st['a']).",'x',DATE_ADD(NOW(),INTERVAL 10 MINUTE),0,".STOCKIST_HANDOVER_MAX_ISSUES.",'ppk-test')");
$o = pp_page('admin/orders.php', ['id' => $refs['b1']], $move, $as('fulng'));
pp_check('(B) a valid change routes the order to the new stockist and asks staff to tell the buyer', pp_clean($o) && str_contains(pp_text($o), 'now goes to Yaba Depot. Tell the buyer to collect it there.') && $location('b1') === 'stockist:'.$st['b'], pp_snip($o));
pp_check('(B) the old stockist\'s unused code and its send count are gone, so the new stockist can send codes', (int)pp_scalar($db, 'SELECT COUNT(*) FROM m_stockist_handover_codes WHERE order_ref='.pp_q($db, $refs['b1'])) === 0);
$a = $audit('b1', 'stockist');
pp_check('(B) the audit row keeps the old and new stockist, who and why', json_decode((string)($a['old_value_json'] ?? ''), true) === ['stockist' => $st['a']]
    && json_decode((string)($a['new_value_json'] ?? ''), true) === ['stockist' => $st['b']] && ($a['changed_by'] ?? '') === $ops['fulng'] && ($a['reason'] ?? '') === 'Buyer asked for the Yaba depot' && $auditCount('stockist') === 1, json_encode($a));
$b1 = pp_row($db, 'SELECT * FROM m_orders WHERE id='.(int)$id['b1']);
pp_check('(B) the old stockist can no longer hand the order over; the new one can', stockist_handover_blocker($b1, $st['a']) !== '' && stockist_handover_blocker($b1, $st['b']) === '');

/* ================= C. IDs by owner and old master accounts ================= */
echo "-- C. IDs by owner\n";
$people = [['PPK-NG1-'.$tag, 'ppk-owner1-'.$tag.'@example.test', 'NG'], ['PPK-NG2-'.$tag, 'ppk-owner1-'.$tag.'@example.test', 'NG'], ['PPK-US1-'.$tag, 'ppk-owner1-'.$tag.'@example.test', 'US'],
    ['PPK-NG3-'.$tag, 'ppk-solo-'.$tag.'@example.test', 'NG'], ['PPK-US2-'.$tag, 'ppk-owner2-'.$tag.'@example.test', 'US'], ['PPK-US3-'.$tag, 'ppk-owner2-'.$tag.'@example.test', 'US']];
foreach ($people as [$member, $email, $cc]) {
    pp_sql($db, "INSERT INTO m_people (person_ref,account_kind,legacy_distributor_id,canonical_email,display_name,status,source_record_sha256) VALUES (".pp_q($db, 'UPP-'.$member).",'distributor',".pp_q($db, $member).','.pp_q($db, $email).",'Ppk Partner','active',".pp_q($db, str_repeat('0', 64)).')');
    pp_sql($db, 'INSERT INTO m_member_profiles (member_id,country_code) VALUES ('.pp_q($db, $member).','.pp_q($db, $cc).')');
}
$report = static fn(string $type, string $who, bool $csv = false): string => pp_page('admin/report.php', array_merge(['type' => $type], $csv ? ['csv' => '1'] : []), [], $as($who));
$o = $report('ids-by-owner', 'admin');
$t = pp_text($o);
pp_check('(C) IDs by owner lists each email with more than one member ID, with the count and the IDs', pp_clean($o) && pp_code($o) === 200
    && str_contains($t, 'ppk-owner1-'.$tag.'@example.test 3 PPK-NG1-'.$tag.', PPK-NG2-'.$tag.', PPK-US1-'.$tag) && str_contains($t, 'ppk-owner2-'.$tag.'@example.test 2') && !str_contains($t, 'ppk-solo-'.$tag), pp_snip($o));
pp_check('(C) each member ID links to its member record', str_contains($o, 'href="/m/admin/member.php?id=PPK-NG2-'.$tag.'"'), pp_snip($o));
$o = $report('ids-by-owner', 'admin', true);
pp_check('(C) the CSV carries the same rows', str_contains($o, 'email,ids,member_ids') && str_contains($o, 'ppk-owner1-'.$tag.'@example.test,3,"PPK-NG1-'.$tag.', PPK-NG2-'.$tag.', PPK-US1-'.$tag.'"'), substr($o, 0, 300));
$o = $report('ids-by-owner', 'finng');
$t = pp_text($o);
pp_check('(C) an operator limited to Nigeria sees only the Nigerian IDs, and a group only when two or more are theirs', pp_clean($o)
    && str_contains($t, 'ppk-owner1-'.$tag.'@example.test 2 PPK-NG1-'.$tag.', PPK-NG2-'.$tag) && !str_contains($t, 'PPK-US1-'.$tag) && !str_contains($t, 'ppk-owner2-'.$tag), pp_snip($o));
/* one email holding 80 IDs: the list is longer than MySQL's default 1024-byte GROUP_CONCAT limit */
for ($i = 1; $i <= 80; $i++) {
    $member = sprintf('PPK-GC-%s-%02d', $tag, $i);
    pp_sql($db, "INSERT INTO m_people (person_ref,account_kind,legacy_distributor_id,canonical_email,display_name,status,source_record_sha256) VALUES (".pp_q($db, 'UPP-'.$member).",'distributor',".pp_q($db, $member).','.pp_q($db, 'ppk-many-'.$tag.'@example.test').",'Ppk Partner','active',".pp_q($db, str_repeat('0', 64)).')');
}
$o = $report('ids-by-owner', 'admin');
pp_check('(C) an owner with 80 IDs gets all 80 listed and linked, none cut off', pp_clean($o) && str_contains(pp_text($o), 'ppk-many-'.$tag.'@example.test 80')
    && substr_count($o, 'href="/m/admin/member.php?id=PPK-GC-'.$tag.'-') === 80 && str_contains($o, 'href="/m/admin/member.php?id='.sprintf('PPK-GC-%s-%02d', $tag, 80).'"'), pp_snip($o));
$o = $report('ids-by-owner', 'viewer');
pp_check('(C) a viewer (no reports that list people) is refused', pp_code($o) === 403 && !str_contains($o, 'ppk-owner1'), pp_snip($o));
$o = $report('ids-by-owner', 'support');
pp_check('(C) a support operator is refused', pp_code($o) === 403 && !str_contains($o, 'ppk-owner1'), pp_snip($o));
$o = pp_page('admin/reports.php', [], [], $as('admin'));
pp_check('(C) the reports page lists IDs by owner and Old master accounts', pp_clean($o) && str_contains($o, 'IDs by owner') && str_contains($o, 'Old master accounts'), pp_snip($o));

/* the original software's grouping, from the preserved copy of user_registration: NG2 and US1 named NG1 as their master;
   NG3 once did, but its newest version names none */
/* a US master with two Nigerian IDs under it, and two Nigerian IDs naming a master that is no ID at all */
foreach ([['PPK-USM-'.$tag, 'US'], ['PPK-NG4-'.$tag, 'NG'], ['PPK-NG5-'.$tag, 'NG'], ['PPK-NG6-'.$tag, 'NG'], ['PPK-NG7-'.$tag, 'NG']] as [$member, $cc]) {
    pp_sql($db, 'INSERT INTO m_member_profiles (member_id,country_code) VALUES ('.pp_q($db, $member).','.pp_q($db, $cc).')');
}
foreach ([['1', 'PPK-NG1-'.$tag, ''], ['2', 'PPK-NG2-'.$tag, 'PPK-NG1-'.$tag], ['3', 'PPK-US1-'.$tag, 'PPK-NG1-'.$tag], ['4', 'PPK-NG3-'.$tag, 'PPK-NG1-'.$tag], ['4', 'PPK-NG3-'.$tag, ''], ['5', 'PPK-US2-'.$tag, 'PPK-US3-'.$tag], ['6', 'PPK-US3-'.$tag, ''],
          ['7', 'PPK-USM-'.$tag, ''], ['8', 'PPK-NG4-'.$tag, 'PPK-USM-'.$tag], ['9', 'PPK-NG5-'.$tag, 'PPK-USM-'.$tag], ['10', 'PPK-NG6-'.$tag, 'PPK-GHOST-'.$tag], ['11', 'PPK-NG7-'.$tag, 'PPK-GHOST-'.$tag]] as $i => [$pk, $member, $master]) {
    $payload = json_encode(['id' => $pk, 'user_id' => $member, 'master_account' => $master, 'version' => $i]);
    pp_sql($db, "INSERT INTO m_legacy_record_versions (run_ref,source_table,source_pk,subject_id,record_sha256,payload_json) VALUES ('ppk-test-run','user_registration',".pp_q($db, 'ppk-'.$tag.'-'.$pk).','.pp_q($db, $member).','.pp_q($db, hash('sha256', (string)$payload)).','.pp_q($db, (string)$payload).')');
}
$o = $report('old-master-accounts', 'admin');
$t = pp_text($o);
pp_check('(C) Old master accounts groups each master with the IDs that named it, newest record only', pp_clean($o) && pp_code($o) === 200
    && str_contains($t, 'PPK-NG1-'.$tag.' 3 PPK-NG1-'.$tag.', PPK-NG2-'.$tag.', PPK-US1-'.$tag) && !str_contains($t, 'PPK-NG3-'.$tag)
    && str_contains($t, 'PPK-US3-'.$tag.' 2 PPK-US2-'.$tag.', PPK-US3-'.$tag) && str_contains($t, 'PPK-USM-'.$tag.' 3 PPK-NG4-'.$tag.', PPK-NG5-'.$tag.', PPK-USM-'.$tag), pp_snip($o));
pp_check('(C) a master that names no member ID forms no group', pp_clean($o) && !str_contains($o, 'PPK-GHOST-'.$tag) && !str_contains($t, 'PPK-NG6-'.$tag), pp_snip($o));
$o = $report('old-master-accounts', 'finng');
$t = pp_text($o);
pp_check('(C) Old master accounts follows the operator\'s country limit', pp_clean($o) && str_contains($t, 'PPK-NG1-'.$tag.' 2 PPK-NG1-'.$tag.', PPK-NG2-'.$tag)
    && !str_contains($t, 'PPK-US1-'.$tag) && !str_contains($t, 'PPK-US3-'.$tag) && !str_contains($o, 'PPK-USM-'.$tag), pp_snip($o));
pp_check('(C) a master outside the operator\'s countries is not shown or linked, even when IDs under it are theirs', pp_clean($o) && !str_contains($o, 'PPK-USM-'.$tag) && !str_contains($t, 'PPK-NG4-'.$tag), pp_snip($o));
$o = $report('old-master-accounts', 'viewer');
pp_check('(C) a viewer is refused Old master accounts too', pp_code($o) === 403, pp_snip($o));

/* ================= D. the customer's old wallet ================= */
echo "-- D. customer wallet\n";
$madeGuestTable = (int)pp_scalar($db, "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='guest_registration'") === 0;
pp_sql($db, "CREATE TABLE IF NOT EXISTS guest_registration (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id VARCHAR(110) NOT NULL, ref_id VARCHAR(110) NOT NULL DEFAULT '', nom_id VARCHAR(110) NOT NULL DEFAULT '',
  username VARCHAR(190) NOT NULL DEFAULT '', password VARCHAR(255) NOT NULL, first_name VARCHAR(80) NOT NULL DEFAULT '', last_name VARCHAR(80) NOT NULL DEFAULT '', email VARCHAR(190) NOT NULL, telephone VARCHAR(60) NOT NULL DEFAULT '',
  admin_status VARCHAR(8) NOT NULL DEFAULT '0', user_status VARCHAR(8) NOT NULL DEFAULT '0', registration_date DATETIME NULL, reg_from VARCHAR(40) NOT NULL DEFAULT 'storefront', dob DATE NULL,
  phone VARCHAR(32) NOT NULL DEFAULT '', phone_verified_at DATETIME NULL, UNIQUE KEY uq_guest_user_id (user_id), UNIQUE KEY uq_guest_email (email)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$customers = ['held' => 'PPK-CU1-'.$tag, 'zero' => 'PPK-CU2-'.$tag, 'other' => 'PPK-CU3-'.$tag];
/* Earlier test files in the same database may have made guest_registration with fewer columns. The account page signs a
   customer in by their password (auth_session_password_current), so add what this section needs for its run only and
   take it away again afterwards. */
$guestColumns = static fn (): array => array_flip(array_map(static fn ($r) => (string)$r[0], $db->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='guest_registration'")->fetch_all()));
$guestCols = $guestColumns(); $guestAdded = [];
foreach (['username' => "VARCHAR(190) NOT NULL DEFAULT ''", 'password' => "VARCHAR(255) NOT NULL DEFAULT ''", 'first_name' => "VARCHAR(80) NOT NULL DEFAULT ''",
          'last_name' => "VARCHAR(80) NOT NULL DEFAULT ''", 'user_status' => "VARCHAR(8) NOT NULL DEFAULT '0'", 'registration_date' => 'DATETIME NULL'] as $col => $ddl) {
    if (isset($guestCols[$col])) continue;
    pp_sql($db, "ALTER TABLE guest_registration ADD COLUMN `{$col}` {$ddl}");
    $guestAdded[] = $col;
}
$guestCols = $guestColumns();
$guestIdManual = isset($guestCols['id']) && !str_contains((string)pp_scalar($db, "SELECT EXTRA FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='guest_registration' AND COLUMN_NAME='id'"), 'auto_increment');
$guestTidy = static function () use ($db, $customers, $madeGuestTable, &$guestAdded): void {   // also when a fixture stops the run
    foreach ($customers as $uid) @$db->query('DELETE FROM guest_registration WHERE user_id='.pp_q($db, $uid));
    if ($madeGuestTable) { @$db->query('DROP TABLE IF EXISTS guest_registration'); $guestAdded = []; return; }
    foreach ($guestAdded as $col) @$db->query("ALTER TABLE guest_registration DROP COLUMN `{$col}`");
    $guestAdded = [];
};
register_shutdown_function($guestTidy);
$hash = password_hash('ppk-customer-password-1', PASSWORD_BCRYPT, ['cost' => 4]);
foreach ($customers as $key => $uid) {
    @$db->query('DELETE FROM guest_registration WHERE user_id='.pp_q($db, $uid));
    /* Earlier test files in the same database may have made guest_registration with other columns: fill only those it has. */
    $guestRow = ['user_id' => $uid, 'username' => strtolower($uid), 'password' => $hash, 'first_name' => 'Ppk', 'last_name' => 'Customer', 'email' => strtolower($uid).'@example.test', 'registration_date' => date('Y-m-d H:i:s')];
    $guestRow = array_intersect_key($guestRow, $guestCols);
    if ($guestIdManual) $guestRow = ['id' => (int)pp_scalar($db, 'SELECT COALESCE(MAX(id),0)+1 FROM guest_registration')] + $guestRow;   // some copies have no AUTO_INCREMENT id
    pp_sql($db, 'INSERT INTO guest_registration ('.implode(',', array_keys($guestRow)).') VALUES ('.implode(',', array_map(static fn ($v) => pp_q($db, (string)$v), $guestRow)).')');
}
$balance = static function (string $uid, string $type, string $amount, string $row) use ($db): void {
    pp_sql($db, 'INSERT INTO m_legacy_balances (balance_ref,source_table,source_row_id,participant_id,balance_type,amount,legacy_status,source_record_sha256) VALUES ('
        .pp_q($db, 'LEB-PPK-'.$row).",'guest_e_wallet',".pp_q($db, 'guest_e_wallet:ppk-'.$row).','.pp_q($db, $uid).','.pp_q($db, $type).','.$amount.",'1',".pp_q($db, str_repeat('0', 64)).')');
};
$balance($customers['held'], 'guest', '3.00', $tag.'-1');
$balance($customers['held'], 'guest', '12.50', $tag.'-2');   /* the newest record is the one shown */
$balance($customers['zero'], 'guest', '0.00', $tag.'-3');
$balance($customers['other'], 'payout', '40.00', $tag.'-4');   /* a partner wallet type, not the customer wallet */
$customer = static fn(string $uid): array => ['m_uid' => $uid, 'customerr_id' => $uid, 'login_time' => time(), 'm_last_seen' => time(), 'm_pwfp' => auth_password_fingerprint($hash)];
$o = pp_page('account.php', [], [], $customer($customers['held']));
$t = pp_text($o);
pp_check('(D) a customer with an old customer-wallet balance sees it as held for review, with nothing to do', pp_clean($o) && str_contains($t, 'Hi, Ppk')
    && str_contains($t, 'A balance from the original software is held for review.') && str_contains($t, 'Customer wallet 12.50') && str_contains($t, 'nothing you need to do') && !str_contains($t, 'wallet 3.00'), pp_snip($o));
$held = $o;
$o = pp_page('account.php', [], [], $customer($customers['zero']));
$oOther = pp_page('account.php', [], [], $customer($customers['other']));
pp_check('(D) the notice shows only for a non-zero customer-wallet balance: not for a zero one, not for a partner wallet type', str_contains($held, 'held for review')
    && pp_clean($o) && str_contains(pp_text($o), 'Hi, Ppk') && !str_contains($o, 'held for review')
    && pp_clean($oOther) && str_contains(pp_text($oOther), 'Hi, Ppk') && !str_contains($oOther, 'held for review'), pp_snip($o));

/* ---------- tidy up ---------- */
$guestTidy();
$cleanup();
echo $failures === 0 ? "ALL PASS\n" : "{$failures} FAILED\n";
exit($failures === 0 ? 0 : 1);
