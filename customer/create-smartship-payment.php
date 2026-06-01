<?php 
ob_start();
include("includes/header.php");
require_once '../stripe/vendor/autoload.php'; 
session_start();
// echo '<pre>';
//         print_r($_SESSION);
//         echo '</pre>';
        
//         exit;

$userid = $f['user_id'];

$currentDate = date('Y-m-d H:i:s');
$newDate = date('Y-m-d H:i:s', strtotime($currentDate . ' +28 days'));

$smart_name = $_SESSION['smart_name'];

$dc = $_SESSION['delivery_charge'];
$discount = $_SESSION['discount'];

\Stripe\Stripe::setApiKey(STRIPE_API_KEY);

// Retrieve the Checkout Session ID from the URL parameter
$session_id = $_GET['session_id'];

try {
    // Retrieve the checkout session to check its status
    $session = \Stripe\Checkout\Session::retrieve($session_id);

    if ($session->payment_status === 'paid') {
        
    //     echo '<pre>';
    //     print_r($session);
    //     echo '</pre>';
        
    //     echo '<br>';
        
    //     echo '<br>';
        
    //     echo '<br>';
        
    //     echo $session->customer_details->name;
        
    //   exit;
       
       
                $rand1 = rand(0000000001,9000000000);
                $lfid1=$userid.$rand1;
                
       $totalautoshipamt = 0;
       
       foreach($_SESSION['scart_products'] as $scart_productss){
                    
                    $totalautoshipamt += $scart_productss['sproduct_dp']*$scart_productss['sproduct_qty'];
                    $totalpv += $scart_productss['sproduct_pv'];
                    
                    
                $insert_parcel = array(
                     'product_id'=> $scart_productss['sproduct_id'],
                	 'invoice_no'  =>	$lfid1, 
                     'product_name'  =>  $scart_productss['sproduct_name'], 
                     'product_qty'  =>  $scart_productss['sproduct_qty'],
                     'user_id'  =>  $userid,
                     'p_amount'  =>  $scart_productss['sproduct_dp'],
                    
                     'delivery_charge' =>    $dc,
                     'tax' =>    $scart_productss['sproduct_gst'],
                       'payment_status' =>    "1",
                       'pv' =>    $scart_productss['sproduct_pv']
                      );
                      $mxDb->insert_record('customer_smartship_parcel', $insert_parcel);
                     $i++;
                }
       
       
       
        
                            $customerId = $session->customer;
                            $subscriptionId = $session->subscription;
                            
                            $smart_name = $smart_name;
                            $planPriceId = '0';
                            $paidAmount = $_SESSION['smart_amt'];
                            $customerName = $session->customer_details->name;
                            $customerEmail = $session->customer_details->email;
                            $planPeriodStart = date('Y-m-d H:i:s');
                            $planPeriodEnd = $newDate;
                            $created = date('Y-m-d H:i:s');
                            $status = 'active';
                            $dateee= date('Y-m-d');
                            
                            $query2=mysqli_fetch_assoc(mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO customer_smartship (user_id, smart_name,invoice_no, stripe_customer_id,   stripe_subscription_id,   paid_amount,discount, customer_name, customer_email, plan_period_start, plan_period_end, created, status,total_pv)
                            VALUES ('$userid','$smart_name',  '$lfid1','$customerId',   '$subscriptionId',  '$paidAmount','$discount', '$customerName', '$customerEmail', '$planPeriodStart', '$planPeriodEnd', '$created', '$status','$totalpv')"));
        
        
        
        
       $name           =   $_SESSION['first_name'];
     $lastname       =   $_SESSION['last_name'];
    $line1          =   $_SESSION['address'];
    $line2          =   $_SESSION['address'];
     $email          =   $_SESSION['email'];
    $mobile         =   $_SESSION['telephone'];
    $state          =   $_SESSION['state'];
    $city           =   $_SESSION['city'];
    $pin            =   $_SESSION['zipcode'];
    $Landmark       =   $_SESSION['address'];
    $country       =   $_SESSION['country'];

    $name_billing   =   $_SESSION['first_nameb'];
    $last_nameb     =   $_SESSION['last_nameb'];
    $emailb         =   $_SESSION['emailb'];
    $mobileb        =   $_SESSION['telephoneb'];
    $lin1b          =   $_SESSION['addressb'];
    $lin2b          =   $_SESSION['addressb'];
    $landmarkb      =   $_SESSION['addressb'];
    $stateb         =   $_SESSION['stateb'];
    $cityb          =   $_SESSION['cityb'];
    $pincodeb       =   $_SESSION['zipcodeb'];
     $countryb       =   $_SESSION['countryb'];
    

    mysqli_query($GLOBALS["___mysqli_ston"], "insert into customer_smartship_shipping_billing_address (FirstName,LastName, EmailID,MobileNumber,Line1,Line2,Landmark,Country,state,City,Pincode,
    FirstNameB,LastNameB,EmailIDB,MobileNumberB,Line1B,Line2B,LandMarkB,CountryB,stateB,CityB,PinCodeB,Status,userid,invoiceno) 
    values('".$name."','".$lastname."','".$email."','".$mobile."','".$line1."','".$line2."','".$Landmark."','".$country."','".$state."','".$city."','".$pin."','".$name_billing."','".$last_nameb."','".$emailb."','".$mobileb."','".$lin1b."','".$lin2b."','".$landmarkb."','".$countryb."','".$stateb."','".$cityb."','".$pincodeb."','1','$userid','".$lfid1."')");

    
    $user_ref= mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select ref_id from guest_registration where user_id='$userid'"));
             
    $refids=  $user_ref['ref_id'];
     $bv_total3=$totalautoshipamt*20/100; 
if($bv_total3>0 && $bv_total3!='' && $refids!=''){
$urls   = "http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];   
mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$bv_total3) where user_id='$refids'");
mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$lfid1','$refids','$bv_total3','0','0','0','$refids','$userid','$dateee','Retail Bonus','Customer Smartship','$paidAmount','$totalautoshipamt','$lfid1','$bv_total3','1','Income Wallet',CURRENT_TIMESTAMP,'20')");
}
   
   
   
        header('location:smartship_invoice.php?inv='.$lfid1);
        
    } else {
        // The payment is not yet completed or failed. Handle accordingly.
        echo "Payment not completed. Please contact support.";
    }
} catch (\Stripe\Exception\ApiErrorException $e) {
    // An error occurred during retrieval. Handle the error here.
    echo "Error: " . $e->getMessage();
}

?>

