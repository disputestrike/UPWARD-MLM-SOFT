<?php
declare(strict_types=1);

/*
 * Move company stock inside the caller's open transaction: locks the product row, never goes
 * below zero, logs the movement, returns the quantity after. Use this from code that already
 * runs a transaction (stockist purchases, product edits); starting a second transaction in
 * MySQL would silently commit the caller's work.
 */
function stock_movement_record_tx(mysqli $db, int $productId, int $delta, string $reason, string $operator, string $ref = '', string $supplier = '', string $batch = '', ?string $expiry = null): int
{
    $reason = substr(trim($reason), 0, 120);
    $operator = substr(trim($operator), 0, 110);
    $ref = substr(trim($ref), 0, 120);
    $supplier = substr(trim($supplier), 0, 190);
    $batch = substr(trim($batch), 0, 120);
    if ($productId <= 0 || $delta === 0 || $reason === '' || $operator === '') throw new InvalidArgumentException('Invalid stock movement.');
    $stmt = $db->prepare('SELECT qty FROM eshop_products WHERE product_id=? LIMIT 1 FOR UPDATE');
    if (!$stmt) throw new RuntimeException('stock_lock_prepare_failed');
    $stmt->bind_param('i', $productId);
    if (!$stmt->execute()) throw new RuntimeException('stock_lock_failed');
    $row = $stmt->get_result()->fetch_assoc();
    if (!$row) throw new RuntimeException('stock_product_missing');
    $after = (int)$row['qty'] + $delta;
    if ($after < 0) throw new RuntimeException('stock_below_zero');
    $update = $db->prepare('UPDATE eshop_products SET qty=? WHERE product_id=?');
    if (!$update) throw new RuntimeException('stock_update_prepare_failed');
    $update->bind_param('ii', $after, $productId);
    if (!$update->execute()) throw new RuntimeException('stock_update_failed');
    $log = $db->prepare('INSERT INTO m_stock_movements (product_id,delta,qty_after,reason,reference,supplier,batch,expiry,operator) VALUES (?,?,?,?,?,?,?,?,?)');
    if (!$log) throw new RuntimeException('stock_log_prepare_failed');
    $log->bind_param('iiissssss', $productId, $delta, $after, $reason, $ref, $supplier, $batch, $expiry, $operator);
    if (!$log->execute()) throw new RuntimeException('stock_log_failed');
    return $after;
}

/* Log a stock change that the caller has already made on a locked product row (checkout holds,
   releases, refund restocks, manual payments), so the movement history includes every sale. */
function stock_movement_log_tx(mysqli $db, int $productId, int $delta, string $reason, string $operator, string $ref = ''): void
{
    if ($productId <= 0 || $delta === 0) return;
    $st = $db->prepare('SELECT CAST(qty AS SIGNED) q FROM eshop_products WHERE product_id=? LIMIT 1');
    if (!$st) throw new RuntimeException('stock_log_lookup_failed');
    $st->bind_param('i', $productId); $st->execute();
    $after = (int)($st->get_result()->fetch_assoc()['q'] ?? 0);
    $reason = substr($reason, 0, 120); $operator = substr($operator !== '' ? $operator : 'system', 0, 110); $ref = substr($ref, 0, 120);
    $log = $db->prepare("INSERT INTO m_stock_movements (product_id,delta,qty_after,reason,reference,supplier,batch,expiry,operator) VALUES (?,?,?,?,?,'','',NULL,?)");
    if (!$log) throw new RuntimeException('stock_log_prepare_failed');
    $log->bind_param('iiisss', $productId, $delta, $after, $reason, $ref, $operator);
    if (!$log->execute()) throw new RuntimeException('stock_log_failed');
}

function stock_movement_record(mysqli $db, int $productId, int $delta, string $reason, string $operator, string $ref = ''): void
{
    if (!$db->begin_transaction()) throw new RuntimeException('stock_begin_failed');
    try {
        stock_movement_record_tx($db, $productId, $delta, $reason, $operator, $ref);
        if (!$db->commit()) throw new RuntimeException('stock_commit_failed');
    } catch (Throwable $error) {
        @$db->rollback();
        throw $error;
    }
}

function stock_receive(mysqli $db, int $productId, int $qty, string $supplier, string $batch, string $expiry, string $operator, string $ref = '', string $note = ''): void
{
    $operator = substr(trim($operator), 0, 110);
    $ref = substr(trim($ref), 0, 120);
    $note = substr(trim($note), 0, 500);
    $expiryDate = trim($expiry) === '' ? null : date('Y-m-d', (int)strtotime($expiry));
    if ($productId <= 0 || $qty <= 0 || $operator === '') throw new InvalidArgumentException('Invalid goods-in stock receipt.');
    if ($ref === '') $ref = 'GRN-'.strtoupper(bin2hex(random_bytes(6)));
    $supplierClean = substr(trim($supplier), 0, 190);
    if (!$db->begin_transaction()) throw new RuntimeException('stock_receive_begin_failed');
    try {
        $receipt = $db->prepare('INSERT INTO m_stock_receipts (receipt_ref,supplier,reference,operator,note) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE supplier=VALUES(supplier),operator=VALUES(operator),note=VALUES(note)');
        if (!$receipt) throw new RuntimeException('stock_receipt_prepare_failed');
        $receipt->bind_param('sssss', $ref, $supplierClean, $ref, $operator, $note);
        if (!$receipt->execute()) throw new RuntimeException('stock_receipt_failed');
        stock_movement_record_tx($db, $productId, $qty, 'goods_in', $operator, $ref, $supplier, $batch, $expiryDate);
        if (!$db->commit()) throw new RuntimeException('stock_receive_commit_failed');
    } catch (Throwable $error) {
        @$db->rollback();
        throw $error;
    }
}

function stock_adjust(mysqli $db, int $productId, int $delta, string $reason, string $operator, string $ref = ''): void
{
    $reason = substr(trim($reason), 0, 120);
    if ($reason === '') throw new InvalidArgumentException('A stock adjustment reason is required.');
    stock_movement_record($db, $productId, $delta, 'adjustment: '.$reason, $operator, $ref);
}

/* Products on sale (status 1) at or under the low-stock threshold; retired products are left out. */
function stock_low_items(mysqli $db): array
{
    $threshold = function_exists('setting_float') ? (int)setting_float('stock.low_threshold', 20, 0, 1000000) : 20;
    $rows = [];
    $stmt = $db->prepare("SELECT product_id,product_name,sku,qty FROM eshop_products WHERE CAST(qty AS SIGNED)<=? AND product_name<>'' AND status='1' ORDER BY CAST(qty AS SIGNED),product_name");
    if (!$stmt) return [];
    $stmt->bind_param('i', $threshold);
    if (!$stmt->execute()) return [];
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) $rows[] = $row + ['threshold' => $threshold];
    return $rows;
}
