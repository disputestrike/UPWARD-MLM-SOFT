<?php
declare(strict_types=1);

/*
 * Additive legacy preservation helpers.
 *
 * The original tables remain the source of record during the shadow phase.
 * This importer never UPDATEs or DELETEs them. It copies versioned, redacted
 * source rows and builds typed read models that can be reconciled before any
 * traffic is cut over.
 */

function legacy_preservation_tables(): array
{
    return [
        'user_registration' => ['pk' => 'id', 'subject' => 'user_id', 'typed' => 'distributor'],
        'guest_registration' => ['pk' => 'id', 'subject' => 'user_id', 'typed' => 'retail_customer'],
        'customer_registration' => ['pk' => 'id', 'subject' => 'user_id', 'typed' => 'preferred_customer'],
        'matrix_downline' => ['pk' => 'id', 'subject' => 'down_id', 'typed' => 'sponsor_closure'],
        'level_income_binary' => ['pk' => 'id', 'subject' => 'down_id', 'typed' => 'binary_closure'],
        'manage_bv_history' => ['pk' => 'id', 'subject' => 'income_id'],
        'manage_bv_history_direct' => ['pk' => 'id', 'subject' => 'income_id'],
        'self_bv_history' => ['pk' => 'id', 'subject' => 'user_id'],
        'rank_achiever' => ['pk' => 'id', 'subject' => 'user_id'],
        'credit_debit' => ['pk' => 'id', 'subject' => 'user_id', 'typed' => 'financial'],
        'credit_debit_leps' => ['pk' => 'id', 'subject' => 'user_id', 'typed' => 'financial'],
        'closing_credit_debit' => ['pk' => 'id', 'subject' => 'user_id', 'typed' => 'weekly_close'],
        'final_e_wallet' => ['pk' => 'id', 'subject' => 'user_id', 'typed' => 'balance_payout'],
        'guest_e_wallet' => ['pk' => 'id', 'subject' => 'user_id', 'typed' => 'balance_guest'],
        'shopping_e_wallet' => ['pk' => 'id', 'subject' => 'user_id', 'typed' => 'balance_shopping'],
        'register_e_wallet' => ['pk' => 'id', 'subject' => 'user_id', 'typed' => 'balance_registration'],
        'amount_detail' => ['pk' => 'am_id', 'subject' => 'user_id', 'typed' => 'order_distributor'],
        'guest_amount_detail' => ['pk' => 'am_id', 'subject' => 'user_id', 'typed' => 'order_retail_customer'],
        'customer_amount_detail' => ['pk' => 'am_id', 'subject' => 'user_id', 'typed' => 'order_preferred_customer'],
        'eshop_purchase_detail' => ['pk' => 'pd_id', 'subject' => 'user_id', 'typed' => 'item_distributor'],
        'guest_eshop_purchase_detail' => ['pk' => 'pd_id', 'subject' => 'user_id', 'typed' => 'item_retail_customer'],
        'customer_eshop_purchase_detail' => ['pk' => 'pd_id', 'subject' => 'user_id', 'typed' => 'item_preferred_customer'],
        'manage_deliver_order' => ['pk' => 'mid', 'subject' => 'user_id', 'typed' => 'shipment'],
        'product_shipping_billing_address' => ['pk' => 'ID', 'subject' => 'userid'],
        'guest_shipping_billing_address' => ['pk' => 'ID', 'subject' => 'userid'],
        'customer_shipping_billing_address' => ['pk' => 'ID', 'subject' => 'userid'],
        'withdraw_request' => ['pk' => 'id', 'subject' => 'user_id'],
        'withdraw_request1' => ['pk' => 'id', 'subject' => 'user_id'],
        'withdraw_request2' => ['pk' => 'id', 'subject' => 'user_id'],
        'withdraw_request_cp' => ['pk' => 'id', 'subject' => 'user_id'],
        'withdraw_request_fip' => ['pk' => 'id', 'subject' => 'user_id'],
        'fund_request' => ['pk' => 'id', 'subject' => 'user_id'],
        'pins' => ['pk' => 'id', 'subject' => 'receiver_id'],
        'pin_request' => ['pk' => 'id', 'subject' => 'user_id'],
        'tickets' => ['pk' => 'id', 'subject' => 'user_id'],
        'user_smartship' => ['pk' => 'id', 'subject' => 'user_id'],
        'customer_smartship' => ['pk' => 'id', 'subject' => 'user_id'],
        'upcoming_user_smartship' => ['pk' => 'id', 'subject' => 'user_id'],
        'smartship_parcel' => ['pk' => 'id', 'subject' => 'user_id'],
        'poc_registration' => ['pk' => 'id', 'subject' => 'user_id'],
        'franchise_paymentproof' => ['pk' => 'id', 'subject' => 'user_id'],
        'franchise_stock' => ['pk' => 'id', 'subject' => 'user_id'],
        'franchise_request' => ['pk' => 'id', 'subject' => 'user_id'],
        'request_amount_detail' => ['pk' => 'am_id', 'subject' => 'user_id'],
        'paymentproof' => ['pk' => 'id', 'subject' => 'user_id'],
        'id_proof_list' => ['pk' => 'id', 'subject' => 'user_id'],
        'address_proof_list' => ['pk' => 'id', 'subject' => 'user_id'],
        'pancard_proof_list' => ['pk' => 'id', 'subject' => 'user_id'],
        'bank_statement_proof_list' => ['pk' => 'id', 'subject' => 'user_id'],
        'sign_proof_list' => ['pk' => 'id', 'subject' => 'user_id'],
        'agreement_proof_list' => ['pk' => 'id', 'subject' => 'user_id'],
    ];
}

function legacy_preservation_tables_for_db(mysqli $db): array
{
    $tables = legacy_preservation_tables();
    $query = $db->query("SELECT TABLE_NAME FROM information_schema.tables WHERE table_schema=DATABASE() AND TABLE_NAME LIKE '%franchise%'");
    if ($query) {
        while ($row = $query->fetch_assoc()) {
            $name = (string)($row['TABLE_NAME'] ?? '');
            if ($name !== '' && preg_match('/^[A-Za-z0-9_]+$/', $name) && !isset($tables[$name])) {
                $tables[$name] = ['pk' => 'id', 'subject' => 'user_id'];
            }
        }
    }
    return $tables;
}

function legacy_preservation_identifier(string $identifier): string
{
    if (!preg_match('/^[A-Za-z0-9_]+$/', $identifier)) {
        throw new InvalidArgumentException('Unsafe legacy identifier.');
    }
    return '`'.$identifier.'`';
}

function legacy_preservation_redact(array $row): array
{
    $blocked = [
        'password', 't_code', 'tx_pin', 'transaction_pin', 'acc_name', 'ac_no',
        'bank_nm', 'branch_nm', 'swift_code', 'id_card', 'id_no', 'device_id',
        'gtb_wallet_address', 'ben_nric', 'pay_slip', 'seder_otp', 'receiver_otp',
        'bank_name', 'account_name', 'account_number', 'acount_no', 'ifsc', 'iban',
        'image', 'payment_proof_image', 'bank_recipt_proof', 'id_proof', 'address_proof',
        'pan_card', 'pancard', 'statement', 'signature', 'agreement', 'proof',
    ];
    foreach (array_keys($row) as $column) {
        if (in_array(strtolower((string)$column), $blocked, true)) {
            unset($row[$column]);
        }
    }
    ksort($row, SORT_STRING);
    return $row;
}

function legacy_preservation_json(array $row): string
{
    $json = json_encode(
        legacy_preservation_redact($row),
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION | JSON_INVALID_UTF8_SUBSTITUTE
    );
    if (!is_string($json)) throw new RuntimeException('Could not encode legacy record.');
    return $json;
}

function legacy_preservation_digest(array $row): string
{
    return hash('sha256', legacy_preservation_json($row));
}

function legacy_person_ref(string $sourceKind, string $legacyId): string
{
    return 'UPP-'.strtoupper(substr(hash('sha256', $sourceKind."\0".$legacyId), 0, 24));
}

function legacy_order_ref(string $channel, string $invoice): string
{
    return 'LEG-'.strtoupper(substr(hash('sha256', $channel."\0".$invoice), 0, 24));
}

function legacy_item_ref(string $sourceTable, string $sourcePk): string
{
    return 'LEI-'.strtoupper(substr(hash('sha256', $sourceTable."\0".$sourcePk), 0, 24));
}

function legacy_shipment_ref(string $sourcePk): string
{
    return 'LES-'.strtoupper(substr(hash('sha256', 'manage_deliver_order'."\0".$sourcePk), 0, 24));
}

function legacy_decimal(mixed $value): float
{
    return is_numeric($value) ? (float)$value : 0.0;
}

function legacy_datetime(array $row, array $candidates): ?string
{
    foreach ($candidates as $column) {
        $raw = trim((string)($row[$column] ?? ''));
        if ($raw === '' || $raw === '0000-00-00' || str_starts_with($raw, '0000-00-00')) continue;
        $stamp = strtotime($raw);
        if ($stamp !== false && $stamp > 0) return date('Y-m-d H:i:s', $stamp);
    }
    return null;
}

function legacy_payment_status(array $row): string
{
    $status = strtolower(trim((string)($row['status'] ?? '')));
    $payment = strtolower(trim((string)($row['payment_status'] ?? '')));
    if (in_array($status, ['1', 'paid', 'success', 'completed'], true)
        || in_array($payment, ['1', 'paid', 'success', 'completed'], true)) return 'captured';
    if (in_array($status, ['2', 'refunded'], true) || $payment === 'refunded') return 'refunded';
    if (in_array($status, ['0', 'pending'], true) || in_array($payment, ['0', 'pending'], true)) return 'legacy_pending';
    return 'legacy_unknown';
}

function legacy_fulfillment_status(array $row): string
{
    $status = strtolower(trim((string)($row['delst'] ?? $row['deliver_status'] ?? '')));
    return match ($status) {
        '0', 'new', 'pending' => 'pending',
        '1', 'processed', 'processing' => 'processing',
        '2', 'delivered' => 'delivered',
        '3', 'cancelled', 'canceled' => 'cancelled',
        'shipped', 'dispatched' => 'shipped',
        default => 'legacy_unknown',
    };
}

function legacy_channel_for_typed(string $typed): string
{
    if (str_contains($typed, 'preferred_customer')) return 'preferred_customer';
    if (str_contains($typed, 'retail_customer')) return 'retail_customer';
    return 'distributor';
}

function legacy_table_exists(mysqli $db, string $table): bool
{
    $stmt = $db->prepare('SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=? LIMIT 1');
    $stmt->bind_param('s', $table);
    $stmt->execute();
    return (bool)$stmt->get_result()->fetch_row();
}

function legacy_source_counts(mysqli $db): array
{
    $counts = [];
    foreach (legacy_preservation_tables_for_db($db) as $table => $config) {
        if (!legacy_table_exists($db, $table)) {
            $counts[$table] = null;
            continue;
        }
        $result = $db->query('SELECT COUNT(*) FROM '.legacy_preservation_identifier($table));
        $counts[$table] = $result ? (int)$result->fetch_row()[0] : null;
    }
    return $counts;
}

/* The title a Brand Partner held in the original plan, on the new ladder. Titles carry over as
   titles only (BUILD-SPEC: paid-as rank is earned under the new plan). Names with no exact match
   map down, never up: Star Maker shows as Star, Senior Director as Director. Affiliate and the
   old Brand Partner both start as Brand Partner (0), which needs no title. */
function legacy_title_rank_for(string $rankName): int
{
    $map = ['star' => 2, 'star maker' => 2, 'manager' => 3, 'senior manager' => 3, 'director' => 4, 'senior director' => 4,
        'executive' => 5, 'diamond' => 6, 'crown diamond' => 7, 'crown ambassador' => 8, 'upward crown ambassador' => 8];
    return $map[strtolower(trim(preg_replace('/\s+/', ' ', $rankName)))] ?? 0;
}

/* The ISO country of an original-system member: the country they registered with, else the
   two-letter prefix of their member ID (GH415964 -> GH). '' when neither says. */
function legacy_country_code(array $row): string
{
    $names = ['ghana' => 'GH', 'nigeria' => 'NG', 'togo' => 'TG', 'united states' => 'US', 'usa' => 'US', 'united states of america' => 'US',
        'liberia' => 'LR', 'namibia' => 'NA', 'benin' => 'BJ', "cote d'ivoire" => 'CI', 'ivory coast' => 'CI', 'canada' => 'CA',
        'united kingdom' => 'GB', 'uk' => 'GB', 'kenya' => 'KE', 'south africa' => 'ZA', 'cameroon' => 'CM', 'sierra leone' => 'SL',
        'gambia' => 'GM', 'senegal' => 'SN', 'burkina faso' => 'BF', 'zambia' => 'ZM', 'zimbabwe' => 'ZW', 'uganda' => 'UG',
        'tanzania' => 'TZ', 'rwanda' => 'RW', 'mali' => 'ML', 'niger' => 'NE', 'guinea' => 'GN', 'botswana' => 'BW'];
    $name = strtolower(trim(stripslashes((string)($row['country'] ?? ''))));
    if (isset($names[$name])) return $names[$name];
    if (preg_match('/^[A-Z]{2}$/', strtoupper($name))) return strtoupper($name);
    $prefix = strtoupper(substr(trim((string)($row['user_id'] ?? '')), 0, 2));
    return preg_match('/^[A-Z]{2}$/', $prefix) ? $prefix : '';
}

/*
 * Running the import again must not undo work done on the new site. After go-live the old tables are a frozen copy, so
 * a second run reads exactly what the first one read. A person, a sponsor link and a tree position are therefore
 * rewritten only when the old system's own record has changed since the last import (its fingerprint differs from the
 * one stored beside the row): a newer export loaded before launch still flows through, while an email an operator
 * corrected, a person they deactivated or a member they moved stays as it is. In each statement the fingerprint is
 * assigned last, because MySQL applies the assignments in order and the tests above compare the stored one.
 */
function legacy_import_person(mysqli $db, string $typed, string $sourcePk, array $row, string $digest): void
{
    $legacyId = trim((string)($row['user_id'] ?? ''));
    if ($legacyId === '') throw new RuntimeException('Legacy identity has no user_id.');
    $sourceKind = $typed === 'distributor' ? 'distributor' : 'customer';
    $personRef = legacy_person_ref($typed, $legacyId);
    $email = strtolower(trim((string)($row['email'] ?? '')));
    $emailHash = $email !== '' ? hash('sha256', $email) : '';
    $displayName = trim(implode(' ', array_filter([
        trim((string)($row['first_name'] ?? '')),
        trim((string)($row['middle_name'] ?? '')),
        trim((string)($row['last_name'] ?? '')),
    ])));
    $phone = trim((string)($row['telephone'] ?? ''));
    $status = ((string)($row['user_status'] ?? '0') === '0') ? 'active' : 'inactive';
    $currentRank = max(0, min(14, (int)($row['rank'] ?? 0)));
    $commissionEligible = $typed === 'distributor' && $status === 'active' ? 1 : 0;
    $distributorId = $typed === 'distributor' ? $legacyId : null;
    $customerSource = $typed === 'distributor' ? null : $typed;
    $customerId = $typed === 'distributor' ? null : $legacyId;

    $stmt = $db->prepare(<<<'SQL'
INSERT INTO m_people
  (person_ref,account_kind,legacy_distributor_id,legacy_customer_source,legacy_customer_id,canonical_email,email_sha256,display_name,phone,current_rank,commission_eligible,status,source_record_sha256)
VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)
ON DUPLICATE KEY UPDATE
  canonical_email=IF(source_record_sha256<=>VALUES(source_record_sha256),canonical_email,VALUES(canonical_email)),
  email_sha256=IF(source_record_sha256<=>VALUES(source_record_sha256),email_sha256,VALUES(email_sha256)),
  display_name=IF(source_record_sha256<=>VALUES(source_record_sha256),display_name,VALUES(display_name)),
  phone=IF(source_record_sha256<=>VALUES(source_record_sha256),phone,VALUES(phone)),
  current_rank=IF(source_record_sha256<=>VALUES(source_record_sha256),current_rank,VALUES(current_rank)),
  commission_eligible=IF(source_record_sha256<=>VALUES(source_record_sha256),commission_eligible,VALUES(commission_eligible)),
  status=IF(source_record_sha256<=>VALUES(source_record_sha256),status,VALUES(status)),
  source_record_sha256=VALUES(source_record_sha256)
SQL);
    $stmt->bind_param('sssssssssiiss', $personRef, $typed, $distributorId, $customerSource, $customerId, $email, $emailHash, $displayName, $phone, $currentRank, $commissionEligible, $status, $digest);
    if (!$stmt->execute()) throw new RuntimeException('Could not import legacy identity.');

    if ($typed === 'distributor') {
        $sponsor = trim((string)($row['ref_id'] ?? ''));
        $effective = legacy_datetime($row, ['activation_date', 'registration_datetyme', 'registration_date', 'ts']);
        $relationshipStatus = $status;
        $sourceRow = 'user_registration:'.$sourcePk;
        $rel = $db->prepare(<<<'SQL'
INSERT INTO m_sponsor_relationships
  (member_id,sponsor_id,source_row_id,source_record_sha256,relationship_status,effective_at)
VALUES (?,?,?,?,?,?)
ON DUPLICATE KEY UPDATE
  sponsor_id=IF(source_record_sha256<=>VALUES(source_record_sha256),sponsor_id,VALUES(sponsor_id)),
  relationship_status=IF(source_record_sha256<=>VALUES(source_record_sha256),relationship_status,VALUES(relationship_status)),
  effective_at=IF(source_record_sha256<=>VALUES(source_record_sha256),effective_at,VALUES(effective_at)),
  source_record_sha256=VALUES(source_record_sha256)
SQL);
        $rel->bind_param('ssssss', $legacyId, $sponsor, $sourceRow, $digest, $relationshipStatus, $effective);
        if (!$rel->execute()) throw new RuntimeException('Could not import sponsor relationship.');

        $parent = trim((string)($row['nom_id'] ?? ''));
        $legRaw = strtolower(trim((string)($row['binary_pos'] ?? $row['ref_leg'] ?? '')));
        $leg = str_starts_with($legRaw, 'l') ? 'L' : (str_starts_with($legRaw, 'r') ? 'R' : '');
        $position = $db->prepare(<<<'SQL'
INSERT INTO m_binary_positions
  (member_id,parent_id,leg,source_row_id,source_record_sha256,position_status,effective_at)
VALUES (?,?,?,?,?,?,?)
ON DUPLICATE KEY UPDATE
  parent_id=IF(source_record_sha256<=>VALUES(source_record_sha256),parent_id,VALUES(parent_id)),
  leg=IF(source_record_sha256<=>VALUES(source_record_sha256),leg,VALUES(leg)),
  position_status=IF(source_record_sha256<=>VALUES(source_record_sha256),position_status,VALUES(position_status)),
  effective_at=IF(source_record_sha256<=>VALUES(source_record_sha256),effective_at,VALUES(effective_at)),
  source_record_sha256=VALUES(source_record_sha256)
SQL);
        $position->bind_param('sssssss', $legacyId, $parent, $leg, $sourceRow, $digest, $relationshipStatus, $effective);
        if (!$position->execute()) throw new RuntimeException('Could not import binary position.');

        /* Country and address onto the new profile, filling only what the new system has not set,
           so a partner's prices follow their own country after they sign in. */
        $country = legacy_country_code($row);
        $address = substr(trim((string)($row['address'] ?? '')), 0, 190);
        $city = substr(trim((string)($row['city'] ?? '')), 0, 120);
        $state = substr(trim((string)($row['state'] ?? '')), 0, 120);
        $postal = substr(trim((string)($row['zipcode'] ?? '')), 0, 32);
        $profile = $db->prepare(<<<'SQL'
INSERT INTO m_member_profiles (member_id,country_code,address_line1,city,state,postal_code,updated_by)
VALUES (?,?,?,?,?,?,'legacy-import')
ON DUPLICATE KEY UPDATE
  country_code=IF(country_code='',VALUES(country_code),country_code),
  address_line1=IF(address_line1='',VALUES(address_line1),address_line1),
  city=IF(city='',VALUES(city),city), state=IF(state='',VALUES(state),state),
  postal_code=IF(postal_code='',VALUES(postal_code),postal_code)
SQL);
        $profile->bind_param('ssssss', $legacyId, $country, $address, $city, $state, $postal);
        if (!$profile->execute()) throw new RuntimeException('Could not import member profile.');

        $legacyTitle = legacy_title_rank_for((string)($row['rank_name'] ?? ''));
        if ($legacyTitle > 0) {
            /* The title earned in the old system is the partner's title here too, so the engine never awards the
               ranks below it as new promotions. Paid-as rank is still qualified week by week. */
            $title = $db->prepare("INSERT INTO m_rank_status (participant_id,trail_json,legacy_title_rank,title_rank) VALUES (?,'[]',?,?)
                ON DUPLICATE KEY UPDATE legacy_title_rank=VALUES(legacy_title_rank),title_rank=GREATEST(title_rank,VALUES(title_rank))");
            $title->bind_param('sii', $legacyId, $legacyTitle, $legacyTitle);
            if (!$title->execute()) throw new RuntimeException('Could not import legacy title.');
        }
    }
}

/* The members whose team paths the new site has rewritten (a move, m/inc/network.php, writes its paths with a source
   id that starts "mcr:"), read once per run for each tree. Usually nobody. */
function legacy_moved_members(mysqli $db, string $closureTable): array
{
    static $cache = [];
    if (isset($cache[$closureTable])) return $cache[$closureTable];
    $moved = [];
    $res = $db->query('SELECT DISTINCT member_id FROM '.legacy_preservation_identifier($closureTable)." WHERE source_row_id LIKE 'mcr:%'");
    while ($res && ($r = $res->fetch_row())) $moved[(string)$r[0]] = true;
    return $cache[$closureTable] = $moved;
}

function legacy_import_closure(mysqli $db, string $typed, string $sourcePk, array $row, string $digest): void
{
    $member = trim((string)($row['down_id'] ?? ''));
    $ancestor = trim((string)($row['income_id'] ?? ''));
    $depth = max(0, (int)($row['level'] ?? 0));
    if ($member === '' || $ancestor === '') throw new RuntimeException('Legacy closure row has no member or ancestor.');
    $sourceRow = ($typed === 'sponsor_closure' ? 'matrix_downline:' : 'level_income_binary:').$sourcePk;
    /* A member who was moved on the new site (alone or inside a team that moved) had the old paths to their former
       upline deleted and new ones written. Importing again must not put the old paths back: for such a member only a
       path that is still there is refreshed, and one that was removed stays removed. */
    $closureTable = $typed === 'sponsor_closure' ? 'm_sponsor_closure' : 'm_binary_closure';
    if (isset(legacy_moved_members($db, $closureTable)[$member])) {
        $kept = $db->prepare('SELECT 1 FROM '.legacy_preservation_identifier($closureTable).' WHERE source_row_id=? LIMIT 1');
        $kept->bind_param('s', $sourceRow);
        if (!$kept->execute()) throw new RuntimeException('Could not check a genealogy path.');
        if (!$kept->get_result()->fetch_row()) return;
    }
    if ($typed === 'sponsor_closure') {
        $leg = trim((string)($row['leg'] ?? ''));
        $stmt = $db->prepare(<<<'SQL'
INSERT INTO m_sponsor_closure (source_row_id,member_id,ancestor_id,depth,legacy_leg,source_record_sha256)
VALUES (?,?,?,?,?,?)
ON DUPLICATE KEY UPDATE member_id=VALUES(member_id),ancestor_id=VALUES(ancestor_id),depth=VALUES(depth),
  legacy_leg=VALUES(legacy_leg),source_record_sha256=VALUES(source_record_sha256)
SQL);
        $stmt->bind_param('sssiss', $sourceRow, $member, $ancestor, $depth, $leg, $digest);
    } else {
        $legRaw = strtolower(trim((string)($row['leg'] ?? '')));
        $leg = str_starts_with($legRaw, 'l') ? 'L' : (str_starts_with($legRaw, 'r') ? 'R' : '');
        $stmt = $db->prepare(<<<'SQL'
INSERT INTO m_binary_closure (source_row_id,member_id,ancestor_id,leg,depth,source_record_sha256)
VALUES (?,?,?,?,?,?)
ON DUPLICATE KEY UPDATE member_id=VALUES(member_id),ancestor_id=VALUES(ancestor_id),leg=VALUES(leg),
  depth=VALUES(depth),source_record_sha256=VALUES(source_record_sha256)
SQL);
        $stmt->bind_param('ssssis', $sourceRow, $member, $ancestor, $leg, $depth, $digest);
    }
    if (!$stmt->execute()) throw new RuntimeException('Could not import genealogy closure.');
}

function legacy_import_order(mysqli $db, string $sourceTable, string $typed, string $sourcePk, array $row, string $digest): void
{
    $channel = legacy_channel_for_typed($typed);
    $invoice = trim((string)($row['invoice_no'] ?? ''));
    if ($invoice === '') $invoice = $sourceTable.'-'.$sourcePk;
    $orderRef = legacy_order_ref($channel, $invoice);
    $purchaser = trim((string)($row['user_id'] ?? ''));
    $kind = $channel === 'distributor' ? 'distributor' : ($channel === 'preferred_customer' ? 'preferred_customer' : 'retail_customer');
    $personRef = $purchaser !== '' ? legacy_person_ref($kind, $purchaser) : '';
    $merchandise = legacy_decimal($row['net_amount'] ?? $row['total_invoice_cv'] ?? 0);
    $discount = legacy_decimal($row['discount'] ?? 0);
    $shipping = legacy_decimal($row['shipping_charge'] ?? $row['delivery_charge'] ?? 0);
    $tax = legacy_decimal($row['tax'] ?? 0);
    $total = legacy_decimal($row['total_amount'] ?? 0);
    $bv = legacy_decimal($row['bv'] ?? $row['total_invoice_cv'] ?? 0);
    $currency = strtoupper(trim((string)($row['currency'] ?? 'USD')));
    if (!preg_match('/^[A-Z]{3}$/', $currency)) $currency = 'USD';
    $paymentStatus = legacy_payment_status($row);
    $fulfillment = legacy_fulfillment_status($row);
    $tracking = trim((string)($row['dtdcno'] ?? ''));
    $purchased = legacy_datetime($row, ['payment_date', 'purchase_date', 'date', 'ts']);
    $sourceRow = $sourceTable.':'.$sourcePk;

    $stmt = $db->prepare(<<<'SQL'
INSERT INTO m_legacy_orders
  (order_ref,source_table,source_row_id,legacy_invoice_no,purchaser_id,person_ref,channel,merchandise_amount,
   discount_amount,shipping_amount,tax_amount,total_amount,total_bv,currency,payment_status,fulfillment_status,
   tracking_number,purchased_at,source_record_sha256)
VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
ON DUPLICATE KEY UPDATE purchaser_id=VALUES(purchaser_id),person_ref=VALUES(person_ref),
  merchandise_amount=VALUES(merchandise_amount),discount_amount=VALUES(discount_amount),shipping_amount=VALUES(shipping_amount),
  tax_amount=VALUES(tax_amount),total_amount=VALUES(total_amount),total_bv=VALUES(total_bv),currency=VALUES(currency),
  payment_status=VALUES(payment_status),fulfillment_status=VALUES(fulfillment_status),tracking_number=VALUES(tracking_number),
  purchased_at=VALUES(purchased_at),source_record_sha256=VALUES(source_record_sha256)
SQL);
    $stmt->bind_param(
        'sssssssddddddssssss',
        $orderRef, $sourceTable, $sourceRow, $invoice, $purchaser, $personRef, $channel,
        $merchandise, $discount, $shipping, $tax, $total, $bv, $currency, $paymentStatus,
        $fulfillment, $tracking, $purchased, $digest
    );
    if (!$stmt->execute()) throw new RuntimeException('Could not import legacy order.');
}

function legacy_import_item(mysqli $db, string $sourceTable, string $typed, string $sourcePk, array $row, string $digest): void
{
    $channel = legacy_channel_for_typed($typed);
    $invoice = trim((string)($row['invoice_no'] ?? ''));
    if ($invoice === '') $invoice = $sourceTable.'-'.$sourcePk;
    $orderRef = legacy_order_ref($channel, $invoice);
    $itemRef = legacy_item_ref($sourceTable, $sourcePk);
    $sourceRow = $sourceTable.':'.$sourcePk;
    $productId = trim((string)($row['p_id'] ?? ''));
    $name = trim((string)($row['product_name'] ?? ''));
    $quantity = max(0.0, legacy_decimal($row['quantity'] ?? 0));
    $unitPrice = legacy_decimal($row['price'] ?? $row['net_price'] ?? 0);
    $lineAmount = legacy_decimal($row['net_price'] ?? 0);
    if ($lineAmount <= 0 && $unitPrice > 0) $lineAmount = $unitPrice * $quantity;
    $lineBv = legacy_decimal($row['bv'] ?? $row['tbv'] ?? 0);

    $stmt = $db->prepare(<<<'SQL'
INSERT INTO m_legacy_order_items
  (item_ref,order_ref,source_table,source_row_id,product_id,product_name,quantity,unit_price,line_amount,line_bv,source_record_sha256)
VALUES (?,?,?,?,?,?,?,?,?,?,?)
ON DUPLICATE KEY UPDATE order_ref=VALUES(order_ref),product_id=VALUES(product_id),product_name=VALUES(product_name),
  quantity=VALUES(quantity),unit_price=VALUES(unit_price),line_amount=VALUES(line_amount),line_bv=VALUES(line_bv),
  source_record_sha256=VALUES(source_record_sha256)
SQL);
    $stmt->bind_param('ssssssdddds', $itemRef, $orderRef, $sourceTable, $sourceRow, $productId, $name, $quantity, $unitPrice, $lineAmount, $lineBv, $digest);
    if (!$stmt->execute()) throw new RuntimeException('Could not import legacy order item.');
}

function legacy_import_shipment(mysqli $db, string $sourcePk, array $row, string $digest): void
{
    $shipmentRef = legacy_shipment_ref($sourcePk);
    $sourceRow = 'manage_deliver_order:'.$sourcePk;
    $invoice = trim((string)($row['invoice_no'] ?? ''));
    $purchaser = trim((string)($row['user_id'] ?? ''));
    $carrier = trim((string)($row['co_name'] ?? ''));
    $tracking = trim((string)($row['awb_number'] ?? ''));
    $url = trim((string)($row['track_url'] ?? ''));
    if ($url !== '' && !filter_var($url, FILTER_VALIDATE_URL)) $url = '';
    $status = legacy_fulfillment_status($row);
    $statusAt = legacy_datetime($row, ['deliver_date']);
    $stmt = $db->prepare(<<<'SQL'
INSERT INTO m_legacy_shipments
  (shipment_ref,source_row_id,legacy_invoice_no,purchaser_id,carrier,tracking_number,tracking_url,fulfillment_status,status_at,source_record_sha256)
VALUES (?,?,?,?,?,?,?,?,?,?)
ON DUPLICATE KEY UPDATE carrier=VALUES(carrier),tracking_number=VALUES(tracking_number),tracking_url=VALUES(tracking_url),
  fulfillment_status=VALUES(fulfillment_status),status_at=VALUES(status_at),source_record_sha256=VALUES(source_record_sha256)
SQL);
    $stmt->bind_param('ssssssssss', $shipmentRef, $sourceRow, $invoice, $purchaser, $carrier, $tracking, $url, $status, $statusAt, $digest);
    if (!$stmt->execute()) throw new RuntimeException('Could not import legacy shipment.');
}

function legacy_import_financial(mysqli $db, string $sourceTable, string $typed, string $sourcePk, array $row, string $digest): void
{
    $eventRef = 'LEF-'.strtoupper(substr(hash('sha256', $sourceTable."\0".$sourcePk), 0, 24));
    $sourceRow = $sourceTable.':'.$sourcePk;
    $participant = trim((string)($row['user_id'] ?? ''));
    $transaction = trim((string)($row['transaction_no'] ?? ''));
    $entryType = $typed === 'weekly_close' ? 'weekly_close' : trim((string)($row['ttype'] ?? $row['TranDescription'] ?? 'ledger'));
    $credit = legacy_decimal($row['credit_amt'] ?? 0);
    $debit = legacy_decimal($row['debit_amt'] ?? 0);
    $status = trim((string)($row['status'] ?? ''));
    $occurredAt = legacy_datetime($row, ['receive_date', 'trans_date', 'ts']);
    $stmt = $db->prepare(<<<'SQL'
INSERT INTO m_legacy_financial_entries
  (event_ref,source_table,source_row_id,participant_id,transaction_no,entry_type,credit_amount,debit_amount,legacy_status,occurred_at,source_record_sha256)
VALUES (?,?,?,?,?,?,?,?,?,?,?)
ON DUPLICATE KEY UPDATE participant_id=VALUES(participant_id),transaction_no=VALUES(transaction_no),entry_type=VALUES(entry_type),
  credit_amount=VALUES(credit_amount),debit_amount=VALUES(debit_amount),legacy_status=VALUES(legacy_status),
  occurred_at=VALUES(occurred_at),source_record_sha256=VALUES(source_record_sha256)
SQL);
    $stmt->bind_param('ssssssddsss', $eventRef, $sourceTable, $sourceRow, $participant, $transaction, $entryType, $credit, $debit, $status, $occurredAt, $digest);
    if (!$stmt->execute()) throw new RuntimeException('Could not import legacy financial entry.');
}

function legacy_import_balance(mysqli $db, string $sourceTable, string $typed, string $sourcePk, array $row, string $digest): void
{
    $balanceRef = 'LEB-'.strtoupper(substr(hash('sha256', $sourceTable."\0".$sourcePk), 0, 24));
    $sourceRow = $sourceTable.':'.$sourcePk;
    $participant = trim((string)($row['user_id'] ?? ''));
    $balanceType = substr(str_replace('balance_', '', $typed), 0, 40);
    $amount = legacy_decimal($row['amount'] ?? 0);
    $status = trim((string)($row['status'] ?? ''));
    $stmt = $db->prepare(<<<'SQL'
INSERT INTO m_legacy_balances
  (balance_ref,source_table,source_row_id,participant_id,balance_type,amount,legacy_status,source_record_sha256)
VALUES (?,?,?,?,?,?,?,?)
ON DUPLICATE KEY UPDATE participant_id=VALUES(participant_id),balance_type=VALUES(balance_type),amount=VALUES(amount),
  legacy_status=VALUES(legacy_status),source_record_sha256=VALUES(source_record_sha256)
SQL);
    $stmt->bind_param('sssssdss', $balanceRef, $sourceTable, $sourceRow, $participant, $balanceType, $amount, $status, $digest);
    if (!$stmt->execute()) throw new RuntimeException('Could not import legacy balance.');
}

/*
 * The old system kept passwords and transaction codes unprotected, and the old export is loaded whole, so they sit in
 * the old tables of the live database. The new site never accepts them (m/inc/auth.php, m/inc/person_auth.php): every
 * returning member sets a new password from an emailed link. Once an import run is reconciled they are blanked, so a
 * copy of the database no longer carries them. A modern password hash in guest_registration belongs to a customer of
 * the new site and is left alone. The import's fingerprints never included these columns
 * (legacy_preservation_redact()), so a later run reconciles exactly as before.
 *
 * Old bank details are blanked only when asked ($bankDetails): nothing on the new site reads them, but they cannot be
 * brought back once removed, so that is the owner's call. Returns [table.column => rows changed]. Safe to run again.
 */
function legacy_blank_old_secrets(mysqli $db, bool $bankDetails = false): array
{
    $secretColumns = ['password', 'pass', 't_code', 'tx_pin', 'transaction_pin', 'transaction_pwd'];
    $bankColumns = ['acc_name', 'ac_no', 'acc_no', 'acc_number', 'bank_nm', 'branch_nm', 'swift_code', 'bank_name', 'account_name', 'account_number', 'acount_no', 'ifsc', 'iban', 'id_card', 'id_no', 'ben_nric'];
    /* Every old table, not only the three people tables: the old admin and franchise logins (`admin`, `poc_registration`)
       kept their passwords unprotected too (security review 2026-12-03). The new site's own tables (m_*) are never
       touched. In a table whose rows the import fingerprints, only a column the fingerprint already leaves out
       (legacy_preservation_redact()) is blanked, so the next import still reconciles and changes nothing. */
    $fingerprinted = array_change_key_case(array_flip(array_keys(legacy_preservation_tables_for_db($db))), CASE_LOWER);
    $probe = ['x' => 'x'];
    $tables = [];
    $res = $db->query("SELECT DISTINCT TABLE_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME NOT LIKE 'm\_%' AND LOWER(COLUMN_NAME) IN ('".implode("','", array_merge($secretColumns, $bankColumns))."') ORDER BY TABLE_NAME");
    while ($res && ($t = $res->fetch_row())) $tables[] = (string)$t[0];
    $changed = [];
    foreach ($tables as $table) {
        if (!preg_match('/^[A-Za-z0-9_]+$/', $table)) continue;
        $present = []; $keep = [];
        $res = $db->query('SHOW COLUMNS FROM '.legacy_preservation_identifier($table));
        while ($res && ($c = $res->fetch_assoc())) {
            $present[strtolower((string)$c['Field'])] = (string)$c['Field'];
            /* the old tables carry a `ts` column that MySQL moves to now whenever a row changes. Blanking a password must
               not move it: `ts` is part of the record's fingerprint, so the next import would see every member as
               changed in the old system and rewrite them, undoing corrections made on the new site (found in the
               rehearsal on a copy of the real data, 2026-12-03). Setting it to itself keeps it. */
            if (stripos((string)$c['Extra'], 'on update') !== false) $keep[] = legacy_preservation_identifier((string)$c['Field']);
        }
        $keepSql = $keep ? ','.implode(',', array_map(static fn($k) => "{$k}={$k}", $keep)) : '';
        foreach (array_merge($secretColumns, $bankDetails ? $bankColumns : []) as $column) {
            if (!isset($present[$column])) continue;
            if (isset($fingerprinted[strtolower($table)]) && isset(legacy_preservation_redact([$present[$column] => 'x'] + $probe)[$present[$column]])) continue;   /* part of the fingerprint: left as it is */
            $name = legacy_preservation_identifier($present[$column]);
            $where = "{$name}<>''";
            /* a customer who set a password on the new site keeps it */
            if ($table === 'guest_registration' && $column === 'password') $where .= " AND {$name} NOT REGEXP '^[$](2y|2a|2b|argon2)'";
            if (!$db->query('UPDATE '.legacy_preservation_identifier($table)." SET {$name}=''{$keepSql} WHERE {$where}")) {
                throw new RuntimeException('Could not blank '.$table.'.'.$column.'.');
            }
            $changed[$table.'.'.$column] = (int)$db->affected_rows;
        }
    }
    return $changed;
}

function legacy_import_typed(mysqli $db, string $table, array $config, string $sourcePk, array $row, string $digest): void
{
    $typed = (string)($config['typed'] ?? '');
    if (in_array($typed, ['distributor', 'retail_customer', 'preferred_customer'], true)) {
        legacy_import_person($db, $typed, $sourcePk, $row, $digest);
    } elseif (in_array($typed, ['sponsor_closure', 'binary_closure'], true)) {
        legacy_import_closure($db, $typed, $sourcePk, $row, $digest);
    } elseif (str_starts_with($typed, 'order_')) {
        legacy_import_order($db, $table, $typed, $sourcePk, $row, $digest);
    } elseif (str_starts_with($typed, 'item_')) {
        legacy_import_item($db, $table, $typed, $sourcePk, $row, $digest);
    } elseif ($typed === 'shipment') {
        legacy_import_shipment($db, $sourcePk, $row, $digest);
    } elseif (in_array($typed, ['financial', 'weekly_close'], true)) {
        legacy_import_financial($db, $table, $typed, $sourcePk, $row, $digest);
    } elseif (str_starts_with($typed, 'balance_')) {
        legacy_import_balance($db, $table, $typed, $sourcePk, $row, $digest);
    }
}
