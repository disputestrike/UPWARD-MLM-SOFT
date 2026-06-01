<?php 

require_once '../lib/config.php'; 

require_once '../stripe-php-master/init.php'; 
 
// Set API key 
//$stripe = new \Stripe\StripeClient('***STRIPE_TEST_SECRET_REMOVED_SET_YOUR_OWN***');

$stripe = new \Stripe\StripeClient(STRIPE_API_KEY);
 
$response = array( 
    'status' => 0, 
    'error' => array( 
        'message' => 'Invalid Request!'    
    ) 
); 
 
if ($_SERVER['REQUEST_METHOD'] == 'POST') { 
    $input = file_get_contents('php://input'); 
    $request = json_decode($input);     
} 
 
if (json_last_error() !== JSON_ERROR_NONE) { 
    http_response_code(400); 
    echo json_encode($response); 
    exit; 
} 

// Read the raw input data from the request
$inputData = file_get_contents("php://input");

// Decode the JSON data into a PHP associative array
$jsonData = json_decode($inputData, true);

// Check if decoding was successful
if ($jsonData === null) {
    // Handle JSON decoding error
    $response = array("error" => "Invalid JSON data");
} else {
    // Access the form data
    $createCheckoutSession = $jsonData['createCheckoutSession'];
    $amountt = $jsonData['amountt'];
    
    $_SESSION['package_id']          =   $jsonData['package_id'];
    $_SESSION['amount']          =   $jsonData['amount'];
   
    $_SESSION['tax']          =   $jsonData['tax'];
    $_SESSION['discount']          =   $jsonData['discount'];
    $_SESSION['pay_pb']          =   $jsonData['pay_pb'];
    
 
    
    $_SESSION['first_name']          =   $jsonData['first_name'];
    $_SESSION['last_name']       =   $jsonData['last_name'];
    $_SESSION['address']          =   $jsonData['address'];
    $_SESSION['address']          =   $jsonData['address'];
    $_SESSION['email']          =   $jsonData['email'];
    $_SESSION['telephone']         =   $jsonData['telephone'];
    $_SESSION['country']        =   $jsonData['country'];
    $_SESSION['state']          =   $jsonData['state'];
    $_SESSION['city']           =   $jsonData['city'];
    $_SESSION['zipcode']            =   $jsonData['zipcode'];
    $_SESSION['address']       =   $jsonData['address'];

    $_SESSION['first_nameb']   =   $jsonData['first_nameb'];
    $_SESSION['last_nameb']     =   $jsonData['last_nameb'];
    $_SESSION['emailb']         =   $jsonData['emailb'];
    $_SESSION['telephoneb']        =   $jsonData['telephoneb'];
    $_SESSION['addressb']          =   $jsonData['addressb'];
    $_SESSION['addressb']          =   $jsonData['addressb'];
    $_SESSION['addressb']      =   $jsonData['addressb'];
    $_SESSION['countryb']       =  $jsonData['countryb'];
    $_SESSION['stateb']         =   $jsonData['stateb'];
    $_SESSION['cityb']          =   $jsonData['cityb'];
    $_SESSION['zipcodeb']       =   $jsonData['zipcodeb'];
    $_SESSION['shiptype']     =    $jsonData['shiptype'];
    $_SESSION['shiptype1']     =    $jsonData['shiptype1'];
    $_SESSION['delivery_charge'] = $jsonData['delivery_charge'];
    $_SESSION['paymentmethod'] = $jsonData['paymentmethod'];
    $_SESSION['puc'] = $jsonData['puc'];
     $_SESSION['last_url'] = $jsonData['last_url'];
     $_SESSION['pin'] = $jsonData['pin'];


    $_SESSION['sfirst_name']    =   $jsonData['sfirst_name'];
    $_SESSION['slast_name']     =   $jsonData['slast_name'];
    $_SESSION['semail']         =   $jsonData['semail'];
    $_SESSION['stelephone']     =   $jsonData['stelephone'];
    $_SESSION['saddress']       =   $jsonData['saddress'];
    $_SESSION['saddress']       =   $jsonData['saddress'];
    $_SESSION['saddress']       =   $jsonData['saddress'];
    $_SESSION['scountry']       =   $jsonData['scountry'];
    $_SESSION['sstate']         =   $jsonData['sstate'];
    $_SESSION['scity']          =   $jsonData['scity'];
    $_SESSION['szipcode']       =   $jsonData['szipcode'];
  
}





if(!empty($createCheckoutSession)){ 
     // Create new Checkout Session for the order 
    try { 
        $checkout_session = $stripe->checkout->sessions->create([ 
            'line_items' => [[ 
                'price_data' => [ 
                    'product_data' => [ 
                        'name' => "Total Paying Amount", 
                        'metadata' => [ 
                            'pro_id' => "123456" 
                        ] 
                    ], 
                    'unit_amount' => $amountt, 
                    'currency' => "usd", 
                ], 
                'quantity' => 1 
            ]], 
            'mode' => 'payment', 
            'success_url' => STRIPE_SUCCESS_URL4.'?session_id={CHECKOUT_SESSION_ID}', 
            'cancel_url' => STRIPE_CANCEL_URL, 
        ]); 
    } catch(Exception $e) {  
        $api_error = $e->getMessage();  
    } 
     
    if(empty($api_error) && $checkout_session){ 
        $response = array( 
            'status' => 1, 
            'message' => 'Checkout Session created successfully!', 
            'sessionId' => $checkout_session->id 
        ); 
    }else{ 
        $response = array( 
            'status' => 0, 
            'error' => array( 
                'message' => 'Checkout Session creation failed! '.$api_error    
            ) 
        ); 
    } 
} 
 
// Return response 
echo json_encode($response); 
 
?>