<?php
declare(strict_types=1);
/* Streams one private support file (ticket attachment, KYC document or payout proof) to the
   signed-in Brand Partner who may see it. Everyone else gets "not found". */
require_once __DIR__.'/inc/person_auth.php';
business_require_login();
$person = business_current_person();
$db = db();
$file = support_file_by_ref($db, (string)($_GET['ref'] ?? ''));
if (!$file || !support_file_member_can_view($db, $file, (string)$person['person_ref'])) {
    http_response_code(404);
    exit('File not found.');
}
support_file_send($file);
