<?php

include("../lib/config.php");

require_once '../stripe/vendor/autoload.php';

// echo '<pre>';
// print_r($);
// echo '</pre>';
// exit;

$user_id = $_SESSION['userpanel_user_id'];

$amount = $_POST['amount'];
$dc = $_POST['delivery_charge'];
$tax = $_POST['tax'];

 $ttttoooo = $amount + $dc + $tax;

$planPriceCents = round($ttttoooo * 100);

$days = 28;

$rand1 = rand(0000000001,9000000000);
$lfid1=$user_id.$rand1;

\Stripe\Stripe::setApiKey(STRIPE_API_KEY);

                   $subscriptionId = $_POST['subs'];
                   $invId = $_POST['invoice_no'];
                   
                   $currentSubscription = \Stripe\Subscription::retrieve($subscriptionId);
                  
                   
                   try {
                        $price = \Stripe\Price::create([
                            'unit_amount' => $planPriceCents,
                            'currency' => 'usd',
                            'recurring' => ['interval' => 'day', 'interval_count' => $days],
                            'product_data' => ['name' => 'Smartship'],
                        ]);
                    } catch (Exception $e) {
                        $api_error = $e->getMessage();
                    }
                    
               
                    if (empty($api_error) && $price) {
                        
                      
                        try {
                            $updatedSubscription = \Stripe\Subscription::update($subscriptionId, [
                                'items' => [
                                    [
                                        'id' => $currentSubscription->items->data[0]->id,
                                        'price' => $price->id,
                                    ],
                                ],
                            ]);
                        } catch (Exception $e) {
                            $api_error = $e->getMessage();
                        }
                        
                      
                        
                        if (empty($api_error) && $updatedSubscription) {
                            
                            $planPriceId = $price->id;
                            
                            mysqli_query($GLOBALS["___mysqli_ston"], "update upcoming_user_smartship set invoice_no='$lfid1',stripe_plan_price_id='$planPriceId',paid_amount='$ttttoooo' where invoice_no='$invId'");    
                        
                            mysqli_query($GLOBALS["___mysqli_ston"], "delete from `upcoming_smartship_parcel` WHERE invoice_no='$invId'");
                            
                            mysqli_query($GLOBALS["___mysqli_ston"], "delete from `upcoming_smartship_shipping_billing_address` WHERE invoiceno='$invId'");
                            
                            foreach($_SESSION['scart_products'] as $scart_productss){
                    
                            $totalautoshipamt += $scart_productss['sproduct_dp']*$scart_productss['sproduct_qty'];
                            
                            
                        $insert_parcel = array(
                             'product_id'=> $scart_productss['sproduct_id'],
                        	 'invoice_no'  =>	$lfid1, 
                             'product_name'  =>  $scart_productss['sproduct_name'], 
                             'product_qty'  =>  $scart_productss['sproduct_qty'],
                             'user_id'  =>  $user_id,
                             'p_amount'  =>  $scart_productss['sproduct_dp'],
                            
                             'delivery_charge' =>    $dc,
                             'tax' =>    $scart_productss['sproduct_gst'],
                             'package_id' =>    '0',
                              'type' =>    "Update"
                              );
                              $mxDb->insert_record('upcoming_smartship_parcel', $insert_parcel);
                             $i++;
                        }
                        
                        $name           =   $_POST['first_name'];
                        $lastname       =   $_POST['last_name'];
                        $line1          =   $_POST['address'];
                        $line2          =   $_POST['address'];
                        $email          =   $_POST['email'];
                        $mobile         =   $_POST['telephone'];
                        $state          =   $_POST['state'];
                        $city           =   $_POST['city'];
                        $pin            =   $_POST['zipcode'];
                        $Landmark       =   $_POST['address'];
                    
                        $name_billing   =   $_POST['first_nameb'];
                        $last_nameb     =   $_POST['last_nameb'];
                        $emailb         =   $_POST['emailb'];
                        $mobileb        =   $_POST['telephoneb'];
                        $lin1b          =   $_POST['addressb'];
                        $lin2b          =   $_POST['addressb'];
                        $landmarkb      =   $_POST['addressb'];
                        $stateb         =   $_POST['stateb'];
                        $cityb          =   $_POST['cityb'];
                        $pincodeb       =   $_POST['zipcodeb'];
                        
                         mysqli_query($GLOBALS["___mysqli_ston"], "insert into upcoming_smartship_shipping_billing_address (FirstName,LastName, EmailID,MobileNumber,Line1,Line2,Landmark,Country,state,City,Pincode,
                            FirstNameB,LastNameB,EmailIDB,MobileNumberB,Line1B,Line2B,LandMarkB,CountryB,stateB,CityB,PinCodeB,Status,userid,invoiceno) 
                            values('".$name."','".$lastname."','".$email."','".$mobile."','".$line1."','".$line2."','".$Landmark."','".$country."','".$state."','".$city."','".$pin."','".$name_billing."','".$last_nameb."','".$emailb."','".$mobileb."','".$lin1b."','".$lin2b."','".$landmarkb."','".$countryb."','".$stateb."','".$cityb."','".$pincodeb."','1','$user_id','".$lfid1."')");
                            
                       
                       
                       header("Location: smartship_invoice.php?inv=$lfid1");
                            
                            
                        }
                        
                    }

?>