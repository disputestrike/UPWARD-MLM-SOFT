<?php include("lib/config.php"); ?>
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


<div class="page-title-area bg-image bg3 style-two jarallax">
<div class="container">
<div class="page-title-content">
<h2>Products Details</h2>
<ul>
<li><a href="index.php">Home</a></li>
<li>Products Details</li>
</ul>
</div>
</div>
</div>
<?php

      $data1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_products where product_id='".$_GET['id']."'")); 

       $detail = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$_SESSION['userpanel_user_id']."'"));
         
  ?> 

<div class="products-details-area ptb-100">
<div class="container">
<div class="row align-items-center">
<div class="col-lg-5 col-md-12">
<div class="products-details-image">
<a href="<?php echo 'cmsadmin/product_images/'.$data1['image'];?>" class="popup-image">
<img src="<?php echo 'cmsadmin/product_images/'.$data1['image'];?>" alt="image">
</a>
</div>
</div>
<div class="col-lg-7 col-md-12">
<div class="products-details-desc">
<h3><a href="#"><?php echo $data1['product_name'];?></a></h3>
<div class="products-review">
<div class="rating">
<i class="fas fa-star"></i>
<i class="fas fa-star"></i>
<i class="fas fa-star"></i>
<i class="fas fa-star"></i>
<i class="fas fa-star"></i>
</div>
<a href="#" class="rating-count">(3 reviews)</a>
</div>
<div class="price">
<!-- <span class="old-price">$99.00</span> -->
<span class="new-price">MRP: <?php echo $data1['price'];?></span><br>
<span class="new-price">PV: <?php echo $data1['points'];?></span><br>
<span class="new-price">DP: <?php echo $data1['wholesale_price'];?></span><br>
<span class="new-price">Qty: <?php echo $data1['weight'];?></span><br>
</div>
<!-- <p><?php echo $data1['description'];?></p> -->
<div class="products-meta">

<span>Availability: <span class="in-stock">In Stock</span></span>
<span>Categories: <a href="#"><?php   $detail11 = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_categories where category_id='".$data1['category']."'")); echo $detail11['name']; ?></a></span>
<!-- <span>Tag: <a href="#">Woman</a></span> -->
</div>
     <form id="cart-form" action="cart-update.php" method="post">
      <input type="hidden" name="product_id" value="<?php echo $data1['product_id']; ?>" />
            <input type="hidden" name="type" value="add" />
          

<div class="products-add-to-cart">
<div class="quantities">
<span class="sub-title">Qty:</span>
<div class="input-counter">
  <input class="form-product" type="number" id="<?php echo $data1['product_id']; ?>" name="quantity" value="1" min="1" max="10">
           
</div>
</div>
<button type="submit" class="default-btn shop-color">Add to Cart <i class="fas fa-chevron-right"></i></button>
</div>
</form>
<ul class="social-share">
<li><span>Share:</span></li>
<li><a href="#" target="_blank"><i class="fab fa-facebook-f"></i></a></li>
<li><a href="#" target="_blank"><i class="fab fa-instagram"></i></a></li>
<li><a href="#" target="_blank"><i class="fab fa-twitter"></i></a></li>
<li><a href="#" target="_blank"><i class="fab fa-linkedin-in"></i></a></li>
</ul>
</div>
</div>
<div class="col-lg-12 col-md-12">
<div class="products-details-tabs">
<div class="single-tabs-box">
<h2><span>Description</span></h2>
<div class="inner-box">
<h3>Overview</h3>
<p><?php echo $data1['description'];?></p>

</div>
</div>
<!-- <div class="single-tabs-box">
<h2><span>Additional Information</span></h2>
<div class="inner-box">
<div class="table-responsive">
<table class="table table-striped">
<tbody>
<tr>
<td>Handle Height</td>
 <td>40-45″</td>
</tr>
<tr>
<td>Width</td>
<td>24″</td>
</tr>
<tr>
<td>Wheels</td>
<td>12″</td>
</tr>
<tr>
<td>Dimensions</td>
<td>10 × 10 × 10 cm</td>
</tr>
<tr>
<td>Material</td>
<td>Iron</td>
</tr>
</tbody>
</table>
</div>
</div>
</div> -->
<!-- <div class="single-tabs-box">
<h2><span>Reviews</span></h2>
<div class="inner-box">
<div class="products-review-comments">
<div class="user-review">
<img src="assets/img/user/user1.jpg" alt="image">
<div class="review-rating">
<div class="review-stars">
<i class='fas fa-star checked'></i>
<i class='fas fa-star checked'></i>
<i class='fas fa-star checked'></i>
<i class='fas fa-star checked'></i>
<i class='fas fa-star checked'></i>
</div>
</div>
<span class="d-block sub-comment">James Anderson</span>
<p>Very well built theme, couldn't be happier with it. Can't wait for future updates to see what else they add in.</p>
</div>
<div class="user-review">
<img src="assets/img/user/user2.jpg" alt="image">
<div class="review-rating">
<div class="review-stars">
<i class='fas fa-star checked'></i>
<i class='fas fa-star checked'></i>
<i class='fas fa-star checked'></i>
<i class='fas fa-star'></i>
<i class='fas fa-star'></i>
</div>
</div>
<span class="d-block sub-comment">Sarah Taylor</span>
<p>Was really easy to implement and they quickly answer my additional questions!</p>
</div>
<div class="user-review">
<img src="assets/img/user/user3.jpg" alt="image">
 <div class="review-rating">
<div class="review-stars">
<i class='fas fa-star checked'></i>
<i class='fas fa-star checked'></i>
<i class='fas fa-star checked'></i>
<i class='fas fa-star checked'></i>
<i class='fas fa-star checked'></i>
</div>
</div>
<span class="d-block sub-comment">David Warner</span>
<p>Stunning design, very dedicated crew who welcome new ideas suggested by customers, nice support.</p>
</div>
<div class="user-review">
<img src="assets/img/user/user4.jpg" alt="image">
<div class="review-rating">
<div class="review-stars">
<i class='fas fa-star checked'></i>
<i class='fas fa-star checked'></i>
<i class='fas fa-star checked'></i>
<i class='fas fa-star checked'></i>
<i class='fas fa-star'></i>
</div>
</div>
<span class="d-block sub-comment">King Kong</span>
<p>Stunning design, very dedicated crew who welcome new ideas suggested by customers, nice support.</p>
</div>
</div>
<div class="review-form-wrapper">
<h3>Add a review</h3>
<p class="comment-notes">Your email address will not be published. Required fields are marked <span>*</span></p>
<form>
<div class="row">
<div class="col-lg-12 col-md-12">
<div class="rating">
<input type="radio" id="star5" name="rating" value="5" /><label for="star5"></label>
<input type="radio" id="star4" name="rating" value="4" /><label for="star4"></label>
<input type="radio" id="star3" name="rating" value="3" /><label for="star3"></label>
<input type="radio" id="star2" name="rating" value="2" /><label for="star2"></label>
<input type="radio" id="star1" name="rating" value="1" /><label for="star1"></label>
</div>
</div>
<div class="col-lg-6 col-md-6">
<div class="form-group">
<input type="text" class="form-control" placeholder="Name *">
</div>
</div>
<div class="col-lg-6 col-md-6">
<div class="form-group">
<input type="email" class="form-control" placeholder="Email *">
</div>
</div>
<div class="col-lg-12 col-md-12">
<div class="form-group">
<textarea placeholder="Your review" class="form-control" cols="30" rows="6"></textarea>
</div>
</div>
<div class="col-lg-12 col-md-12">
<p class="comment-form-cookies-consent">
<input type="checkbox" id="test1">
<label for="test1">Save my name, email, and website in this browser for the next time I comment.</label>
</p>
</div>
<div class="col-lg-12 col-md-12">
<button type="submit">Submit</button>
</div>
</div>
</form>
</div>
</div>
</div> -->
</div>
</div>
</div>
</div>
</div>


<div class="products-area with-top-border pt-100 pb-70">
<div class="container">
<div class="section-title">
<h2>Related Products</h2>
</div>
<div class="row justify-content-center">
  <?php
  if ($_GET['ci']!='') {
  	   $qry="select * from eshop_products where category='".$_GET['ci']."'";
  }else{

  	  $qry="select * from eshop_products order by product_id desc limit 0,4";
  }
  $data=mysqli_query($GLOBALS["___mysqli_ston"], "$qry");
  ?>
  
    <div class="row">
      <?php  
        while($data1=mysqli_fetch_array($data))
    {?> 

<div class="col-xl-3 col-lg-4 col-md-6 col-sm-6">
<div class="single-products-box">
<div class="image">
<a href="products-details.php" class="d-block"><img src="<?php echo 'cmsadmin/product_images/'.$data1['actual_image'];?>" alt="image"></a>
<ul class="buttons-list">
<li>
<a href="products-details.php?id=<?php echo $data1['product_id'];?>">
<i class="fas fa-shopping-cart"></i>
<span class="tooltip-label">Add to Cart</span>
</a>
</li>
<!-- <li>
<a href="#">
<i class="far fa-heart"></i>
<span class="tooltip-label">Add to Wishlist</span>
</a>
</li> -->
<!-- <li>
<a href="products-details.php?id=<?php echo $data1['product_id'];?>" data-bs-toggle="modal" data-bs-target="#productsQuickView">
<i class="fas fa-search"></i>
<span class="tooltip-label">Quick View</span>
</a>
</li> -->
</ul>
</div>
<div class="content">
<h3><a href="products-details.php"><?php echo $data1['product_name'];?></a></h3>
<div class="rating">
<i class="fas fa-star"></i>
<i class="fas fa-star"></i>
<i class="fas fa-star"></i>
<i class="fas fa-star"></i>
<i class="far fa-star"></i>
</div>
<div class="price">
<span class="new-price">MRP: <?php echo $data1['price'];?></span>
<!-- <span class="old-price">$99.00</span> -->
</div>
</div>
</div>
</div>
 <?php } ?>
</div>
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

<script src="assets/js/jquery.min.js"></script>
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
<script>
function addtocart(){
    $("#cart-form").submit();
}
function add_to_wishlist(pro_id){
    //alert(pro_id);
    $.ajax({
        url : "add-to-wishlist.php",
        type: 'post',
        data : {'id':pro_id},
        cache: false,
        success: function(data){
            alert(data);
        }
    });
}
 function show_qty(qty){
        if(qty <= 10){
            $("#qty-span").html('"'+qty+' Quantity Left"');
        }
    }
</script>
</body>

</html>