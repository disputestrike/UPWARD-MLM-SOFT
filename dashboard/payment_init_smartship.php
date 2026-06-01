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
                                'success_url' => STRIPE_SUCCESS_URL_SMART.'?session_id={CHECKOUT_SESSION_ID}', 
                                'cancel_url' => STRIPE_CANCEL_URL,
                                // 'subscription_data' => [
                                //     'trial_period_days' => 28,
                                // ],
                                
                            ]);
                        } catch(Exception $e) {  
                            $api_error = $e->getMessage();  
                        } 
                        
                        header("Location: " . $session->url);
                        exit();
                        
                        
                        
                        // // Create a new subscription with a trial period of 28 days
                        // try {
                        //     $subscription = \Stripe\Subscription::create([
                        //         'customer' => $customer->id,
                        //         'items' => [[
                        //             'price' => $price->id,
                        //         ]],
                        //         'trial_end' => strtotime("+28 days"), // Trial period of 28 days
                        //         'expand' => ['latest_invoice.payment_intent'],
                        //     ]);
                        // } catch (Exception $e) {
                        //     $api_error = $e->getMessage();
                        // }
                
                        if (empty($api_error) && $subscription) {
                           
                        
                        
                        // if(empty($api_error) && $checkout_session){ 
                            
                        //     header("Location: " . $checkout_session->url);
                        //     exit;
                            
                            // $customerId = $customer->id;
                            // $subscriptionId = $subscription->id;
                            // $paymentIntentId = $subscription->latest_invoice->payment_intent->id;
                            // $packageId = '0'; // Replace with the actual package ID
                            // $smart_name = 'Demooo';
                            // $planPriceId = $price->id; // Replace with the actual price ID
                            // $defaultPaymentMethod = $customer->invoice_settings->default_payment_method;
                            // $defaultSource = $customer->default_source;
                            // //$paidAmount = $totalautoshipamt;
                            // $customerName = 'demm';
                            // $customerEmail = 'email@gmail.com';
                            // $planPeriodStart = date('Y-m-d H:i:s', $subscription->current_period_start);
                            // $planPeriodEnd = date('Y-m-d H:i:s', $subscription->current_period_end);
                            // $created = date('Y-m-d H:i:s');
                            // $status = 'active';
                            // $dateee= date('Y-m-d');
                            
                            // $query2=mysqli_fetch_assoc(mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO user_smartship (user_id, smart_name,package_id,invoice_no, stripe_customer_id, stripe_plan_price_id, stripe_payment_intent_id, stripe_subscription_id, default_payment_method, default_source, paid_amount, customer_name, customer_email, plan_period_start, plan_period_end, created, status)
                            // VALUES ('11464','$smart_name', '$packageId', 'gddssdg','$customerId', '$planPriceId', '$paymentIntentId', '$subscriptionId', '$defaultPaymentMethod', '$defaultSource', '100', '$customerName', '$customerEmail', '$planPeriodStart', '$planPeriodEnd', '$created', '$status')"));
                        //         $response = array( 
                        //             'status' => 1, 
                        //             'message' => 'Checkout Session created successfully!', 
                        //             'sessionId' => $checkout_session->id 
                        //         ); 
                        //     }else{ 
                        //         $response = array( 
                        //             'status' => 0, 
                        //             'error' => array( 
                        //                 'message' => 'Checkout Session creation failed! '.$api_error    
                        //             ) 
                        //         ); 
                        //     } 
                           
                           
                            //echo json_encode($output);
                        } else {
                            echo json_encode(['error' => $api_error]);
                        }
                    } else {
                        echo json_encode(['error' => $api_error]);
                    }
                } else {
                    echo json_encode(['error' => $api_error]);
                }


?>