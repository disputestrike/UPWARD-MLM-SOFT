<?php 

session_start();

require_once '../lib/config.php'; 

require_once '../stripe/vendor/autoload.php'; 

require_once '../stripe-php-master/init.php'; 


\Stripe\Stripe::setApiKey(STRIPE_API_KEY);
                
$name = $_POST['first_name'] . ' ' . $_POST['last_name'];
$email = $_POST['email'];


$_SESSION['discount'] = $_POST['discount'];

$totalamt = $_POST['amount'] + $_POST['tax'] + $_POST['delivery_charge'];

$totalamtd = $totalamt - $_POST['discount'];

$payamt = round($totalamtd, 2);

$stamount = $payamt*100;

$_SESSION['smart_amt'] = $payamt;

$_SESSION['delivery_charge'] = $_POST['delivery_charge'];

$_SESSION['first_name']          =   $_POST['first_name'];
    $_SESSION['last_name']       =   $_POST['last_name'];
    $_SESSION['address']          =   $_POST['address'];
    $_SESSION['address']          =   $_POST['address'];
    $_SESSION['email']          =   $_POST['email'];
    $_SESSION['telephone']         =   $_POST['telephone'];
    $_SESSION['country']        =   $_POST['country'];
    $_SESSION['state']          =   $_POST['state'];
    $_SESSION['city']           =   $_POST['city'];
    $_SESSION['zipcode']            =   $_POST['zipcode'];
    $_SESSION['address']       =   $_POST['address'];

    $_SESSION['first_nameb']   =   $_POST['first_nameb'];
    $_SESSION['last_nameb']     =   $_POST['last_nameb'];
    $_SESSION['emailb']         =   $_POST['emailb'];
    $_SESSION['telephoneb']        =   $_POST['telephoneb'];
    $_SESSION['addressb']          =   $_POST['addressb'];
    $_SESSION['addressb']          =   $_POST['addressb'];
    $_SESSION['addressb']      =   $_POST['addressb'];
    $_SESSION['countryb']       =  $_POST['countryb'];
    $_SESSION['stateb']         =   $_POST['stateb'];
    $_SESSION['cityb']          =   $_POST['cityb'];
    $_SESSION['zipcodeb']       =   $_POST['zipcodeb'];

                try {
                    $customer = \Stripe\Customer::create([
                        'name' => $name,
                        'email' => $email
                    ]);
                } catch (Exception $e) {
                    $api_error = $e->getMessage();
                }
                
                if (empty($api_error) && $customer) {
                    try {
                        // Create price with subscription info and interval
                        $price = \Stripe\Price::create([
                            'unit_amount' => $stamount,
                            'currency' => 'usd',
                            'recurring' => ['interval' => 'day', 'interval_count' => 28],
                            'product_data' => ['name' => 'Smartship'],
                        ]);
                    } catch (Exception $e) {
                        $api_error = $e->getMessage();
                    }
                
                    if (empty($api_error) && $price) {
                        
                        try{   
                            $session = \Stripe\Checkout\Session::create([
                                'payment_method_types' => ['card'],
                                'line_items' => [[
                                    'price' => $price->id,
                                    'quantity' => 1,
                                ]],
                                'mode' => 'subscription',
                                'success_url' => STRIPE_SUCCESS_URL_CSMART.'?session_id={CHECKOUT_SESSION_ID}', 
                                'cancel_url' => STRIPE_CANCEL_URL,
                                // 'subscription_data' => [
                                //     'trial_period_days' => 28,
                                // ],
                                
                            ]);
                        } catch(Exception $e) {  
                            $api_error = $e->getMessage();  
                        } 
                        header("Location: " . $session->url);
                       
                        
                        
                    } else {
                        echo json_encode(['error' => $api_error]);
                    }
                } else {
                    echo json_encode(['error' => $api_error]);
                }


?>