<?php
declare(strict_types=1);

/*
 * Member and customer IDs, the way the original system made them: the two-letter country code
 * followed by six digits (GH415964, NG750486, US909420). A partner's country is the one they
 * enrol in; a customer's is the country they are shopping in. When no country is known the brand
 * prefix UP is used. An ID is never reused: it is checked against every table that can hold one,
 * the carried-over originals included.
 */

function member_id_taken(mysqli $db, string $id): bool
{
    $checks = [
        'SELECT 1 FROM m_people WHERE legacy_distributor_id=? OR legacy_customer_id=? LIMIT 1' => 2,
        'SELECT 1 FROM m_sponsor_relationships WHERE member_id=? LIMIT 1' => 1,
        'SELECT 1 FROM guest_registration WHERE user_id=? LIMIT 1' => 1,
        'SELECT 1 FROM user_registration WHERE user_id=? LIMIT 1' => 1,
        'SELECT 1 FROM customer_registration WHERE user_id=? LIMIT 1' => 1,
    ];
    foreach ($checks as $sql => $params) {
        try {
            $stmt = $db->prepare($sql);
            if (!$stmt) continue;
            if ($params === 2) $stmt->bind_param('ss', $id, $id); else $stmt->bind_param('s', $id);
            if ($stmt->execute() && $stmt->get_result()->fetch_row()) return true;
        } catch (Throwable $error) {
            /* a table that does not exist on a fresh install holds no IDs */
        }
    }
    return false;
}

/* A new, unused ID: CC + six digits. */
function member_id_new(mysqli $db, string $countryCode = ''): string
{
    $prefix = strtoupper(preg_replace('/[^A-Za-z]/', '', $countryCode));
    if (strlen($prefix) !== 2) $prefix = 'UP';
    for ($attempt = 0; $attempt < 60; $attempt++) {
        $id = $prefix.random_int(100000, 999999);
        if (!member_id_taken($db, $id)) return $id;
    }
    throw new RuntimeException('Could not find a free member ID.');
}
