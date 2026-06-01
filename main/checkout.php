<?php
session_start();
include('lib/config.php');
       $detail = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$_SESSION['userpanel_user_id']."'"));
?>

<!doctype html>
<html lang="zxx">

<head>

<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/animate.min.css">
<link rel="stylesheet" href="assets/css/fontawesome.min.css">
<link rel="stylesheet" href="assets/css/magnific-popup.min.css">
<link rel="stylesheet" href="assets/css/owl.theme.default.min.css">
<link rel="stylesheet" href="assets/css/owl.carousel.min.css">
<link rel="stylesheet" href="assets/css/odometer.min.css">
<link rel="stylesheet" href="assets/css/rangeSlider.min.css">
<link rel="stylesheet" href="assets/css/showMoreItems-theme.min.css">
<link rel="stylesheet" href="assets/css/flaticon.css">
<link rel="stylesheet" href="assets/css/meanmenu.min.css">
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/responsive.css">
<title>Welcome</title>
<link rel="icon" type="image/png" href="assets/img/favicon.png">
</head>
<body>

<?php include("includes/header.php"); ?>


<div class="page-title-area bg-image bg4 style-two jarallax">
<div class="container">
<div class="page-title-content">
<h2>Checkout</h2>
<ul>
<li><a href="index.php">Home</a></li>
<li>Checkout</li>
</ul>
</div>
</div>
</div>


<div class="checkout-area ptb-100">
<div class="container">
<form action="shopping-payment.php" method="post">
<div class="row">
<div class="col-lg-7 col-md-12">
<div class="billing-details-desc">
<h3>Billing Details</h3>
<div class="row">

<div class="col-lg-6 col-md-6">
<div class="form-group">
<label>First Name <span class="required">*</span></label>
<input type="text" class="form-control" name="first_name" value="<?php $detail['first_name']; ?>" required>
</div>
</div>
<div class="col-lg-6 col-md-6">
<div class="form-group">
<label>Last Name <span class="required">*</span></label>
 <input type="text" class="form-control" name="last_name" value="<?php $detail['last_name']; ?>" required>
</div>
</div>

<div class="col-lg-6 col-md-6">
<div class="form-group">
<label>Email Address <span class="required">*</span></label>
<input type="email" class="form-control" name="email" value="<?php $detail['email']; ?>" required>
</div>
</div>
<div class="col-lg-6 col-md-6">
<div class="form-group">
<label>Phone <span class="required">*</span></label>
<input type="text" class="form-control" name="telephone" value="<?php $detail['telephone']; ?>" required>
</div>
</div>
<div class="col-lg-12 col-md-6">
<div class="form-group">
<label>Address <span class="required">*</span></label>
<input type="text" class="form-control" name="address" value="<?php $detail['address']; ?>" required>
</div>
</div>
<div class="col-lg-12 col-md-6">
<div class="form-group">
<label>Town / City <span class="required">*</span></label>
<input type="text" class="form-control" name="city" value="<?php $detail['city']; ?>" required>
</div>
</div>
<div class="col-lg-6 col-md-6">
<div class="form-group">
<label>State / County <span class="required">*</span></label>
<input type="text" class="form-control" name="state" value="<?php $detail['state']; ?>" required>
</div>
</div>
<div class="col-lg-6 col-md-6">
<div class="form-group">
<label>Postcode / Zip <span class="required">*</span></label>
<input type="text" class="form-control" name="zipcode" value="<?php $detail['zipcode']; ?>" required>
</div>
</div>

</div>
</div>
</div>
 <div class="col-lg-5 col-md-12">
<div class="order-details-desc">
<h3>Your Order</h3>
<ul class="order-details">
  <li>Total PV<span><?php echo  $_SESSION['bv_total']; ?></span></li>
<li>Subtotal <span><?php echo $_SESSION['dp_amount']-$_SESSION['gst']; ?></span></li>
<li>GST <span><?php echo $_SESSION['gst']; ?></span></li>

<li>Payable Total <span><?php echo $_SESSION['dp_amount']; ?></span></li>
</ul>
<div class="payment-method">
<p>
<input type="radio" id="direct-bank-transfer" name="radio-group" checked>
<label for="direct-bank-transfer">Direct Bank Transfer</label>
Make your payment directly into our bank account. Please use your Order ID as the payment reference.
</p>
</div>
 <div class="payment-method">
                                            <label for="exampleInputUrl">Select Franchise:</label>
                                            <div class="input-group">

                                                <span class="input-group-addon"><i class="ti-world"></i></span>
                                                <select  name="puc" id='extra1'>
                          
                          <?php
                                               $q1=mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM poc_registration");
                                                while($st=mysqli_fetch_array($q1)){
                                                ?>
                          <option value="<?php echo $st['user_id'];?>">Franchise Id: <?php echo $st['user_id'];?> [Name: <?php echo $st['first_name']." ".$st['last_name'];?> ]</option>
                        <?php }?>
                        </select>  

                                            </div>
                                        </div>

<div class="form-check">
<input type="checkbox" class="form-check-input" id="example-checkbox">
<label class="form-check-label" for="example-checkbox">I've read and accept the <a href="terms-conditions.php">Terms & Condtions</a>*</label>
</div>
<button type="submit" class="default-btn" name="submit">Place Order</button>
</div>
</div>
</div>
</form>
</div>
</div>


<?php include("includes/footer.php"); ?>

<div class="go-top"><i class="fas fa-chevron-up"></i></div>

<div class="modal fade productsQuickView" id="productsQuickView" tabindex="-1" role="dialog" aria-hidden="true">
<div class="modal-dialog modal-dialog-centered" role="document">
<div class="modal-content">
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
<div class="row align-items-center">
<div class="col-lg-6 col-md-6">
<div class="products-image">
<img src="assets/img/products/products-img13.jpg" alt="image">
</div>
</div>
<div class="col-lg-6 col-md-6">
<div class="products-content">
<h3><a href="products-details.php">Ergonomic Desk Sofa</a></h3>
<div class="price">
<span class="old-price">$99.00</span>
<span class="new-price">$69.00</span>
</div>
<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.</p>
<div class="products-add-to-cart">
<div class="quantities">
<span class="sub-title">Qty:</span>
<div class="input-counter">
<span class="minus-btn"><i class='fas fa-minus'></i></span>
<input type="text" value="1">
<span class="plus-btn"><i class='fas fa-plus'></i></span>
</div>
</div>
 <button type="submit" class="default-btn shop-color">Add to Cart <i class="fas fa-chevron-right"></i></button>
</div>
<ul class="social-share">
<li><span>Share:</span></li>
<li><a href="#" target="_blank"><i class="fab fa-facebook-f"></i></a></li>
<li><a href="#" target="_blank"><i class="fab fa-instagram"></i></a></li>
<li><a href="#" target="_blank"><i class="fab fa-twitter"></i></a></li>
<li><a href="#" target="_blank"><i class="fab fa-linkedin-in"></i></a></li>
</ul>
</div>
</div>
</div>
</div>
</div>
</div>


<script src="assets/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/magnific-popup.min.js"></script>
<script src="assets/js/appear.min.js"></script>
<script src="assets/js/odometer.min.js"></script>
<script src="assets/js/parallax.min.js"></script>
<script src="assets/js/smooth-scroll.js"></script>
<script src="assets/js/rangeSlider.min.js"></script>
<script src="assets/js/showMoreItems.min.js"></script>
<script src="assets/js/mixitup.min.js"></script>
<script src="assets/js/meanmenu.min.js"></script>
<script src="assets/js/owl.carousel.min.js"></script>
<script src="assets/js/form-validator.min.js"></script>
<script src="assets/js/contact-form-script.js"></script>
<script src="assets/js/ajaxchimp.min.js"></script>
<script src="assets/js/main.js"></script>
</body>

</html>