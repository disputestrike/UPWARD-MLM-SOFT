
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


<div class="page-title-area transparent-bg5">
<div class="container">
<div class="page-title-content text-start">
<h2>Products Left Sidebar</h2>
<ul>
<li><a href="index.php">Home</a></li>
<li>Products Left Sidebar</li>
</ul>
</div>
</div>
</div>


<div class="products-area ptb-100">
<div class="container">
<div class="row">
<div class="col-lg-4 col-md-12">
<aside class="widget-area extra-padding left-sidebar">
<div class="widget widget_search">
<form class="search-form" action="search_product.php" method="post">
<label>
<input type="search" class="search-field" name="searchpro" placeholder="Search..." required>
</label>
<button type="submit" name="btnSubmit"><i class="fas fa-search"></i></button>
</form>
</div>
<div class="widget widget_categories">
<h3 class="widget-title">Categories</h3>
<ul>
	  <?php
    $dat1a=mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_categories where parent_cat=0"); ?>
  
    <div class="row">
      <?php  
        while($data11=mysqli_fetch_array($dat1a))
    {?> 
<li><a href="products.php?ci=<?php  echo $data11['category_id']; ?>"><?php  echo $data11['name']; ?> <span class="post-count"><?php echo $plansd=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_products where category='".$data11['category_id']."'")); ?></span></a></li>


 <?php } ?>

</ul>
</div>
<!-- <div class="widget widget_colors">
<h3 class="widget-title">Filter By Color</h3>
<ul>
<li>
<a href="#">
<span class="gray">Gray</span>
<span>Gray</span>
</a>
</li>
<li>
<a href="#">
<span class="green">Green</span>
<span>Green</span>
</a>
</li>
<li>
<a href="#">
<span class="red">Red</span>
<span>Red</span>
</a>
</li>
 <li>
<a href="#">
<span class="black">Black</span>
<span>Black</span>
</a>
</li>
<li>
<a href="#">
<span class="brown">Brown</span>
<span>Brown</span>
</a>
</li>
</ul>
</div> -->
<div class="widget widget_price_filter">
<h3 class="widget-title">Filter by Price</h3>
<div class="collection_filter_by_price">
<form method="post" action="filter_by_price.php">
<input class="js-range-of-price" type="text" data-min="0" data-max="1055" name="filter_by_price" data-step="10" id="textboxsearch">
<!--<input class="js-range-of-price" type="text" name="filter_by_price" id="textboxsearch" placeholder="Enter Price">-->
</form>
</div>
</div>
<div class="widget widget_top_rated_products">
<h3 class="widget-title">Our Best Sellers</h3>


  <?php


  	  $qry="select * from eshop_products order by product_id desc limit 0,4";
 
  $data=mysqli_query($GLOBALS["___mysqli_ston"], "$qry");
  ?>
  
    <div class="row">
      <?php  
        while($data1=mysqli_fetch_array($data))
    {?> 
<article class="item">
<a href="products-details.php?id=<?php echo $data1['product_id'];?>" class="thumb"><img src="<?php echo 'cmsadmin/product_images/'.$data1['actual_image'];?>" alt="image"></a>
<div class="info">
<h4 class="title usmall"><a href="products-details.php?id=<?php echo $data1['product_id'];?>"><?php echo $data1['product_name'];?></a></h4>
<div class="star-rating">
<i class="fas fa-star"></i>
<i class="fas fa-star"></i>
<i class="fas fa-star"></i>
<i class="fas fa-star"></i>
<i class="fas fa-star"></i>
</div>
<span class="price">MRP: <?php echo $data1['price'];?></span>
</div>
</article>
 <?php } ?>

</div>
</aside>
</div>
<div class="col-lg-8 col-md-12">
<div class="noke-grid-sorting row align-items-center">
<div class="col-lg-6 col-md-6 result-count">
<p>We found <span class="count">6</span> products available for you</p>
</div>
<div class="col-lg-6 col-md-6 ordering">
<div class="select-box">
<label>Sort By:</label>
<select name='s1' id=city_id>
<option value=''>Default</option>
<option value='sort_by_product.php?qry=qty'>Popularity</option>
<option value='sort_by_product.php?qry=latest'>Latest</option>
<option value='sort_by_product.php?qry=ltoh'>Price: low to high</option>
<option value='sort_by_product.php?qry=htol'>Price: high to low</option>
</select>
</div>
</div>
</div>
<div class="row justify-content-center">
  <?php
  if ($_GET['ci']!='') {
  	   $qry="select * from eshop_products where category='".$_GET['ci']."'";
  }else{

  	  $qry="select * from eshop_products";
  }
  $data=mysqli_query($GLOBALS["___mysqli_ston"], "$qry");
  ?>
  
    <div class="row">
      <?php  
        while($data1=mysqli_fetch_array($data))
    {?> 
<div class="col-xl-4 col-lg-4 col-md-6 col-sm-6">
<div class="single-products-box">
<div class="image">
<a href="products-details.php?id=<?php echo $data1['product_id'];?>" class="d-block">
    <img src="<?php echo 'cmsadmin/product_images/'.$data1['actual_image'];?>" alt="image"></a>
<div class="new"></div>
<ul class="buttons-list">
<li>
<a href="products-details.php?id=<?php echo $data1['product_id'];?>">
<i class="fas fa-shopping-cart"></i><span class="tooltip-label">Add to Cart</span>
</a>






</li>
<li>
<a href="#">
<i class="far fa-heart"></i>
<span class="tooltip-label">Add to Wishlist</span>
</a>
</li>
<li>
<a href="products-details.php?id=<?php echo $data1['product_id'];?>" data-bs-toggle="modal" data-bs-target="#productsQuickView<?php echo $data1['product_id'];?>">
<i class="fas fa-search"></i>
<span class="tooltip-label">Quick View</span>
</a>
</li>
</ul>
</div>
<div class="content">
<h3><a href="products-details.php?id=<?php echo $data1['product_id'];?>"><?php echo $data1['product_name'];?></a></h3>
<div class="price">
<span class="new-price">MRP: <?php echo $data1['price'];?></span>
</div>
</div>
</div>
</div>

<div class="modal fade productsQuickView" id="productsQuickView<?php echo $data1['product_id'];?>" tabindex="-1" role="dialog" aria-hidden="true">
<div class="modal-dialog modal-dialog-centered" role="document">
<div class="modal-content">
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
<div class="row align-items-center">
<div class="col-lg-6 col-md-6">
<div class="products-image">
<img src="<?php echo 'cmsadmin/product_images/'.$data1['actual_image'];?>" alt="image">
</div>
</div>
<div class="col-lg-6 col-md-6">
<div class="products-content">
<h3><a href="products-details.php"><?php echo $data1['product_name'];?> </a></h3>
<div class="price">
<!--<span class="old-price">$99.00</span>-->
<span class="new-price">MRP: <?php echo $data1['price'];?></span>
</div>
 <p>Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.</p>
<div class="products-add-to-cart">
<!--<div class="quantities">-->
<!--<span class="sub-title">Qty:</span>-->
<!--<div class="input-counter">-->
<!--<span class="minus-btn"><i class='fas fa-minus'></i></span>-->
<!--<input type="text" value="1">-->
<!--<span class="plus-btn"><i class='fas fa-plus'></i></span>-->
<!--</div>-->
<!--</div>-->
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


<!--<button type="submit" class="default-btn shop-color">Add to Cart <i class="fas fa-chevron-right"></i></button>-->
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


 <?php } ?>

  




<!-- <div class="col-xl-12 col-lg-12 col-md-12 col-sm-12">
<div class="pagination-area text-center">
<span class="page-numbers current" aria-current="page">1</span>
<a href="#" class="page-numbers">2</a>
<a href="#" class="page-numbers">3</a>
<a href="#" class="page-numbers">4</a>
<a href="#" class="next page-numbers"><i class="fas fa-chevron-right"></i></a>
</div>
</div> -->
</div>
</div>
</div>
</div>
</div>


<?php include("includes/footer.php"); ?>

<div class="go-top"><i class="fas fa-chevron-up"></i></div>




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
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
<script>
$(document).ready(function() {
///////////////////////////////
$("#city_id").change(function(){ // change function of listbox
//alert($('#city_id').val());
window.location = $('#city_id').val();
});
//////////////////////////
})
</script>

<script>
    $(document).ready(function() {

    $("#textboxsearch").blur(function (e) {

    $(this).val($(this).val().replace(/\s/g, ''));
    var sponsorid = $(this).val();
    if(sponsorid.length >= 1){
    
    document.location.href = "filter_by_price.php?action="+sponsorid;
    }
    }); 

    });
</script>



<!--<script>
    $(document).ready(function() {
    $("#textboxsearch").blur(function (e) {
        var sponsorid = $(this).val();
        if(sponsorid!=''){
           $('form').submit(); 
        }
        
    }); 
    });
</script>-->





</body>
</html>