<?php

include("../lib/config.php");

require_once '../stripe/vendor/autoload.php';


$subscriptionId = $_GET['subs'];


\Stripe\Stripe::setApiKey(STRIPE_API_KEY);

                   
                try {
                    // Retrieve the subscription
                    $subscription = \Stripe\Subscription::retrieve($subscriptionId);
                    
                    $subscription->cancel();
                    
                    mysqli_query($GLOBALS["___mysqli_ston"], "update customer_smartship set status='cancel' where stripe_subscription_id='$subscriptionId'");    
                    
                    header("Location:smartship-purchase-report.php");
                
                } catch (\Stripe\Exception\ApiErrorException $e) {
                    // Handle API errors
                    echo 'Error: ' . $e->getError()->message;
                }
                  
                   
                   

?>