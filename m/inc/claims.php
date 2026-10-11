<?php
declare(strict_types=1);

require_once __DIR__.'/lib.php';

function claims_approved(int $productId = 0, string $placement = '', int $limit = 20): array
{
    $db = db();
    if (!$db) return [];
    $limit = max(1, min(100, $limit));
    $placement = trim($placement);
    $rows = [];
    if ($productId > 0 && $placement !== '') {
        $stmt = mysqli_prepare($db, "SELECT id,claim,product_id,category,evidence,placement,reviewed_at FROM m_claims WHERE status='approved' AND (product_id=0 OR product_id=?) AND (placement='' OR placement=?) ORDER BY product_id DESC,id DESC LIMIT ?");
        if (!$stmt) return [];
        mysqli_stmt_bind_param($stmt, 'isi', $productId, $placement, $limit);
    } elseif ($productId > 0) {
        $stmt = mysqli_prepare($db, "SELECT id,claim,product_id,category,evidence,placement,reviewed_at FROM m_claims WHERE status='approved' AND (product_id=0 OR product_id=?) ORDER BY product_id DESC,id DESC LIMIT ?");
        if (!$stmt) return [];
        mysqli_stmt_bind_param($stmt, 'ii', $productId, $limit);
    } elseif ($placement !== '') {
        $stmt = mysqli_prepare($db, "SELECT id,claim,product_id,category,evidence,placement,reviewed_at FROM m_claims WHERE status='approved' AND (placement='' OR placement=?) ORDER BY id DESC LIMIT ?");
        if (!$stmt) return [];
        mysqli_stmt_bind_param($stmt, 'si', $placement, $limit);
    } else {
        $stmt = mysqli_prepare($db, "SELECT id,claim,product_id,category,evidence,placement,reviewed_at FROM m_claims WHERE status='approved' ORDER BY id DESC LIMIT ?");
        if (!$stmt) return [];
        mysqli_stmt_bind_param($stmt, 'i', $limit);
    }
    if (!mysqli_stmt_execute($stmt)) return [];
    $res = mysqli_stmt_get_result($stmt);
    while ($res && ($row = mysqli_fetch_assoc($res))) $rows[] = $row;
    return $rows;
}
