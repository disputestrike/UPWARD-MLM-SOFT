<?php
declare(strict_types=1);

/*
 * Stand-ins for PayPal and Paystack, for the web server that tests/checkout_guard_integration_test.php starts
 * (php -d auto_prepend_file=tests/fixtures/checkout_gateway_stub.php). The application never loads this file.
 *
 * Both providers are reached through an injectable transport (paypal_http in m/inc/pay.php, paystack_request in
 * m/inc/paystack.php). These transports answer the way each provider documents and write every call to
 * CHECKOUT_STUB_DIR/calls.log for the test to read. Nothing here touches the network.
 *
 * PayPal's capture reply is its MINIMAL one (no payee, no amount on the purchase unit) unless the request carries
 * "Prefer: return=representation", exactly as the Orders v2 reference describes. Two files in CHECKOUT_STUB_DIR
 * change that for one payment: "paypal-minimal-only" (PayPal ignores the Prefer header) and "paypal-payee" (the
 * merchant PayPal names as paid, instead of PAYPAL_MERCHANT_ID).
 *
 * PayPal saved payments (tests/close_gap_integration_test.php, smartship paypal): an order created with
 * payment_source.paypal.attributes.vault.store_in_vault is captured with payment_source.paypal.attributes.vault
 * {id, status VAULTED, customer.id}; the files "paypal-vault-id" and "paypal-vault-customer" name them, and the file
 * "paypal-vault-not-saved" leaves the vault out (PayPal took the payment but saved nothing). A webhook
 * signature is verified (verification_status SUCCESS) only when its PAYPAL-TRANSMISSION-SIG is "stub-valid-signature".
 * The saved-payments check (POST /v3/vault/setup-tokens) answers 201 with a setup token, or 403 NOT_AUTHORIZED when
 * the file "paypal-vault-refused" exists.
 */
$stubDir = (string)getenv('CHECKOUT_STUB_DIR');
if ($stubDir === '' || !is_dir($stubDir)) return;

$stubLog = static function (array $entry) use ($stubDir): void {
    file_put_contents($stubDir.'/calls.log', json_encode($entry, JSON_UNESCAPED_SLASHES)."\n", FILE_APPEND | LOCK_EX);
};

$GLOBALS['upward_paypal_http'] = static function (string $method, string $url, array $headers, ?string $body) use ($stubDir, $stubLog): array {
    $path = (string)parse_url($url, PHP_URL_PATH);
    if ($path === '/v1/oauth2/token') return ['status'=>200, 'body'=>json_encode(['access_token'=>'A21-stub-token', 'token_type'=>'Bearer', 'expires_in'=>32400])];
    if ($method === 'POST' && $path === '/v1/notifications/verify-webhook-signature') {
        $sent = json_decode((string)$body, true);
        $valid = is_array($sent) && ($sent['transmission_sig'] ?? '') === 'stub-valid-signature' && ($sent['webhook_id'] ?? '') === (string)getenv('PAYPAL_WEBHOOK_ID');
        $stubLog(['provider'=>'paypal', 'call'=>'verify-webhook', 'valid'=>$valid]);
        return ['status'=>200, 'body'=>json_encode(['verification_status'=>$valid ? 'SUCCESS' : 'FAILURE'])];
    }
    if ($method === 'POST' && $path === '/v3/vault/setup-tokens') {
        $stubLog(['provider'=>'paypal', 'call'=>'setup-token']);
        if (is_file($stubDir.'/paypal-vault-refused')) return ['status'=>403, 'body'=>json_encode(['name'=>'NOT_AUTHORIZED', 'message'=>'Authorization failed due to insufficient permissions.'])];
        return ['status'=>201, 'body'=>json_encode(['id'=>'STUBSETUP'.strtoupper(bin2hex(random_bytes(5))), 'status'=>'CREATED', 'customer'=>['id'=>'STUBCUSTOMER']])];
    }
    $payee = is_file($stubDir.'/paypal-payee') ? trim((string)file_get_contents($stubDir.'/paypal-payee')) : (string)getenv('PAYPAL_MERCHANT_ID');
    $full = in_array('Prefer: return=representation', $headers, true) && !is_file($stubDir.'/paypal-minimal-only');
    $file = static fn(string $id): string => $stubDir.'/paypal-order-'.$id.'.json';
    /* the order as PayPal returns it: minimal, or the full representation with amount, payee and custom_id */
    $order = static function (array $held, bool $representation) use ($payee, $stubDir): array {
        $unit = ['reference_id'=>$held['reference_id']];
        if ($representation) {
            $unit['amount'] = ['currency_code'=>$held['currency'], 'value'=>$held['amount']];
            $unit['payee'] = ['email_address'=>'merchant@example.test', 'merchant_id'=>$payee];
            $unit['custom_id'] = $held['reference_id'];
        }
        if ($held['capture_id'] !== '') {
            $unit['payments'] = ['captures'=>[['id'=>$held['capture_id'], 'status'=>'COMPLETED', 'amount'=>['currency_code'=>$held['currency'], 'value'=>$held['amount']],
                'final_capture'=>true, 'disbursement_mode'=>'INSTANT', 'seller_protection'=>['status'=>'ELIGIBLE']]]];
        }
        $reply = ['id'=>$held['id'], 'status'=>$held['capture_id'] !== '' ? 'COMPLETED' : 'CREATED', 'purchase_units'=>[$unit],
            'links'=>[['href'=>'https://api-m.sandbox.paypal.com/v2/checkout/orders/'.$held['id'], 'rel'=>'self', 'method'=>'GET']]];
        /* saved during purchase: the capture reply names the vault (PayPal's "save PayPal during purchase") */
        if (!empty($held['vault']) && $held['capture_id'] !== '' && !is_file($stubDir.'/paypal-vault-not-saved')) {
            $vaultId = is_file($stubDir.'/paypal-vault-id') ? trim((string)file_get_contents($stubDir.'/paypal-vault-id')) : 'STUBVAULT'.strtoupper(substr($held['id'], 4, 6));
            $customerId = is_file($stubDir.'/paypal-vault-customer') ? trim((string)file_get_contents($stubDir.'/paypal-vault-customer')) : 'STUBCUSTOMER';
            $reply['payment_source'] = ['paypal'=>['email_address'=>'buyer@example.test', 'account_id'=>'QYR5Z8XDVJNXQ',
                'attributes'=>['vault'=>['id'=>$vaultId, 'status'=>'VAULTED', 'customer'=>['id'=>$customerId]]]]];
        }
        return $reply;
    };
    if ($method === 'POST' && $path === '/v2/checkout/orders') {
        $sent = json_decode((string)$body, true);
        $unit = is_array($sent) ? (array)($sent['purchase_units'][0] ?? []) : [];
        $storeInVault = is_array($sent) ? (string)($sent['payment_source']['paypal']['attributes']['vault']['store_in_vault'] ?? '') : '';
        $held = ['id'=>'STUB'.strtoupper(bin2hex(random_bytes(7))), 'reference_id'=>(string)($unit['reference_id'] ?? ''),
            'amount'=>(string)($unit['amount']['value'] ?? ''), 'currency'=>(string)($unit['amount']['currency_code'] ?? ''), 'capture_id'=>'', 'vault'=>$storeInVault === 'ON_SUCCESS'];
        file_put_contents($file($held['id']), json_encode($held), LOCK_EX);
        $stubLog(['provider'=>'paypal', 'call'=>'create', 'id'=>$held['id'], 'amount'=>$held['amount'], 'currency'=>$held['currency'], 'reference_id'=>$held['reference_id'],
            'payment_source'=>is_array($sent) && array_key_exists('payment_source', $sent), 'store_in_vault'=>$storeInVault,
            'usage_type'=>is_array($sent) ? (string)($sent['payment_source']['paypal']['attributes']['vault']['usage_type'] ?? '') : '']);
        /* PayPal's minimal create reply: id, status and links */
        return ['status'=>201, 'body'=>json_encode(['id'=>$held['id'], 'status'=>'CREATED', 'links'=>[['href'=>'https://www.sandbox.paypal.com/checkoutnow?token='.$held['id'], 'rel'=>'approve', 'method'=>'GET']]])];
    }
    if (preg_match('#^/v2/checkout/orders/([A-Z0-9]{8,40})(/capture)?$#', $path, $m) && is_file($file($m[1]))) {
        $held = (array)json_decode((string)file_get_contents($file($m[1])), true);
        if ($method === 'POST' && !empty($m[2])) {
            if ((string)$held['capture_id'] === '') { $held['capture_id'] = 'CAP'.strtoupper(bin2hex(random_bytes(7))); file_put_contents($file($m[1]), json_encode($held), LOCK_EX); }
            $stubLog(['provider'=>'paypal', 'call'=>'capture', 'id'=>$held['id'], 'capture_id'=>$held['capture_id'], 'full'=>$full]);
            return ['status'=>201, 'body'=>json_encode($order($held, $full))];
        }
        if ($method === 'GET' && empty($m[2])) {
            $stubLog(['provider'=>'paypal', 'call'=>'get', 'id'=>$held['id']]);
            return ['status'=>200, 'body'=>json_encode($order($held, true))];
        }
    }
    return ['status'=>404, 'body'=>json_encode(['name'=>'RESOURCE_NOT_FOUND'])];
};

/* Paystack: only the call that starts a payment. It takes a moment, as the real one does, so two requests sent
   together really do overlap. */
$GLOBALS['upward_paystack_http'] = static function (string $method, string $url, array $headers, ?string $body) use ($stubLog): array {
    $path = (string)parse_url($url, PHP_URL_PATH);
    $sent = json_decode((string)$body, true);
    if ($method === 'POST' && $path === '/transaction/initialize' && is_array($sent)) {
        usleep(400000);
        $stubLog(['provider'=>'paystack', 'call'=>'initialize', 'reference'=>(string)($sent['reference'] ?? ''), 'amount'=>$sent['amount'] ?? null, 'currency'=>(string)($sent['currency'] ?? ''), 'email'=>(string)($sent['email'] ?? '')]);
        return ['status'=>200, 'body'=>json_encode(['status'=>true, 'message'=>'Authorization URL created', 'data'=>[
            'authorization_url'=>'https://checkout.paystack.com/stub'.strtolower(bin2hex(random_bytes(6))), 'access_code'=>'stub'.strtolower(bin2hex(random_bytes(4))), 'reference'=>(string)($sent['reference'] ?? '')]])];
    }
    /* "Was this paid?" (GET /transaction/verify/<reference>). The test writes the transaction Paystack would report to
       CHECKOUT_STUB_DIR/paystack-verify-<reference>.json; with no file the reference is unknown to Paystack, which
       answers 400 as the real service does. */
    if ($method === 'GET' && preg_match('#^/transaction/verify/([A-Za-z0-9.=-]{6,100})$#', $path, $m)) {
        $file = (string)getenv('CHECKOUT_STUB_DIR').'/paystack-verify-'.$m[1].'.json';
        $data = is_file($file) ? json_decode((string)file_get_contents($file), true) : null;
        $stubLog(['provider'=>'paystack', 'call'=>'verify', 'reference'=>$m[1], 'known'=>is_array($data)]);
        return is_array($data)
            ? ['status'=>200, 'body'=>json_encode(['status'=>true, 'message'=>'Verification successful', 'data'=>$data])]
            : ['status'=>400, 'body'=>json_encode(['status'=>false, 'message'=>'Transaction reference not found'])];
    }
    return ['status'=>404, 'body'=>json_encode(['status'=>false, 'message'=>'Not found'])];
};
