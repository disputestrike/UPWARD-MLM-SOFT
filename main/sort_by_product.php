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

<div class="products-area with-top-border pt-100 pb-70">
<div class="container">
<div class="section-title">
<?php 
    if ($_GET['qry']=='qty') {
       echo "<h2>Popularity Products</h2>";
  	   $qry="select * from eshop_products order by qty asc";
  }elseif($_GET['qry']=='latest'){
     echo "<h2>Latest Products</h2>";
  	  $qry="select * from eshop_products order by product_id desc";
  }elseif($_GET['qry']=='ltoh'){
      echo "<h2>Price: low to high Products</h2>";
  	  $qry="select * from eshop_products order by price asc";
  }elseif($_GET['qry']=='htol'){
echo "<h2>Price: high to low Products</h2>";
  	  $qry="select * from eshop_products order by price desc";
  }else{

  	  $qry="select * from eshop_products";
  }
?>

</div>
<div class="row justify-content-center">
  <?php
  
  	  //$qry="select * from eshop_products where product_name LIKE '$prefix%' limit 0,8";
  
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