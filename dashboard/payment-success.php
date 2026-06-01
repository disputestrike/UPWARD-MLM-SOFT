<?php 
include('../lib/config.php');
require_once '../stripe/vendor/autoload.php';

 $stringRepresentation= json_encode($_SESSION["cart_eshop_products"]);
    
    \Stripe\Stripe::setApiKey('***STRIPE_TEST_SECRET_REMOVED_SET_YOUR_OWN***');
    $token = $_POST['stripeToken'];
    $amount = $_POST['amount'];
    $package = $_POST['packageee'];
    
     try {
        $charge = \Stripe\Charge::create([
            'amount' => $amount,  // Amount in cents
            'currency' => 'usd',
            'description' => 'Payment for package' . $package,
            'source' => $token,
        ]);

        // Payment successful
        echo 'Payment successfulllp';
    } catch (\Stripe\Exception\CardException $e) {
        // Card was declined
        echo "Payment failed: " . $e->getError()->message;
    }

?>