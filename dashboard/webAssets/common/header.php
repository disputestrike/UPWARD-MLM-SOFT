<?php
error_reporting(4);
session_start();
if($_SESSION['purchase_type']=='repurchase'){

      $cart = '../cart.php';
 }else{
      $cart = '#';
 }
 
 
  if($_SESSION["purchase_type"]=='first_buy'){ 
        if(isset($_SESSION["cart_products"])){
            $c_tot = 0;
            $c_tot = count($_SESSION["cart_products"]);
           
        }
        
        $totalcount = $c_tot;
        
       $totalcounts=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select product_id from cart_autoship where customer_id='".$_SESSION['userpanel_user_id']."'"));

   }

   if($_SESSION["purchase_type"]=='repurchase'){
      if(isset($_SESSION["cart_eshop_products"])){
            $c_tot1 = 0;
            $c_tot1 = count($_SESSION["cart_eshop_products"]);
           
        }

        $totalcount = $c_tot1;
   }
     if($_SESSION["purchase_type"]=='guest'){
            if(isset($_SESSION["cart_eshop_products"])){
                $c_tot1 = 0;
                $c_tot1 = count($_SESSION["cart_eshop_products"]); 
            }
            $totalcount = $c_tot1;
        
    
        }
 
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">

    <title>Welcome To Upward Biotechnology International</title>
    <meta content="" name="description">
    <meta content="" name="keywords">

    <!-- Favicons -->
    <link href="webAssets/img/favixccon-removebg-preview.png" rel="icon">
    <link href="webAssets/img/apple-touch-icon.png" rel="apple-touch-icon">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,600;1,700&family=Montserrat:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&family=Raleway:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.3.0/css/all.min.css" integrity="sha512-SzlrxWUlpfuzQ+pcUCosxcglQRNAq/DZjVsC0lE40xsADsfeQoEypE+enwcOiGjk/bSuGGKHEyjSoQ1zVisanQ==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <!-- Vendor CSS Files -->
    <link href="webAssets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="webAssets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
        <!-- BOOTSTRAP CDN -->
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" integrity="sha384-1BmE4kWBq78iYhFldvKuhfTAU6auU8tT94WrHftjDbrCEXSU1oBoqyl2QvZ6jIW3" crossorigin="anonymous">
<!-- FONT AWESOME CDN -->
      <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css" integrity="sha512-KfkfwYDsLkIlwQp6LFnl8zNdLGxu9YAA1QvwINks4PhcElQSvqcyVLLD9aMhXd13uQjoXtEKNosOWaZqXgel0g==" crossorigin="anonymous" referrerpolicy="no-referrer" />
<!-- AJAX JQUERY SCRIPT -->
          <script type="text/javascript" src="//ajax.googleapis.com/ajax/libs/jquery/1.9.1/jquery.min.js"></script>
    <link href="webAssets/vendor/aos/aos.css" rel="stylesheet">
    <link href="webAssets/vendor/glightbox/css/glightbox.min.css" rel="stylesheet">
    <link href="webAssets/vendor/swiper/swiper-bundle.min.css" rel="stylesheet">
     <link rel="stylesheet" href="../assets/css/app.min.css">
   


    <link href="webAssets/css/main.css" rel="stylesheet">
    <!--<link href="webAssets/css/app.min.css" rel="stylesheet">-->
    <style>
     .header-action-area h4 {
    font-size: 14px;
    margin-top: 7px;
    margin-bottom: 0;
    color: #02af5d;
}
.text-right {
   text-align: center !important; 
}
    </style>
</head>

<body>


<!-------Start-------- Header -------------->
<header id="header" class="header d-flex align-items-center bg-light">
    <div class="container-fluid container-xl d-flex align-items-center justify-content-between">
        <a href="../index.php" class="logo d-flex align-items-center">
            <img src="webAssets/img/logo.png" class="logo-img">
        </a>
         <nav id="navbar" class="navbar">
            <ul>
                <!--<li class="text-dark"><a href="index.php">HOME</a></li>-->
                <!-- <li class="dropdown"><a href="#"><span>OUR STORY</span> <i class="bi bi-chevron-down dropdown-indicator"></i></a>-->
                <!--    <ul> -->
                         <!--<li><a href="about.php">ABOUT US</a></li>-->
                <!--         <li><a href="../why.php">WHY US</a></li>-->
                         <!--<li><a href="mission.php">MISSION</a></li>-->
                         <!--<li><a href="vission.php">VISION</a></li>-->
                <!--         <li><a href="../science.php">SCIENCE</a></li>-->
                         
                <!--    </ul>-->
                <!--</li>-->
                
                 <!--<li><a href="../why.php">OUR STORY</a></li>-->
                 <!--<li><a href="../science.php">SCIENCE</a></li>-->
                             <?php
//echo $_SESSION["purchase_type"];
if($_SESSION["purchase_type"]==''){ 

        // if(isset($_SESSION["cart_products"])){
        //     $c_tot = count($_SESSION["cart_products"]);
    // }
?>

<!--  <li><a href="dashboard/index.php">Product</a></li> -->
 <!--<li><a href="../products.php?type=guest">PRODUCTS</a></li>-->

<?php }else{ ?>
                                <!--<li><a href="../products.php">PRODUCTS</a></li>     -->
<?php } ?>
           
             <!--   <li class="dropdown"><a href="product-category.php"><span>PRODUCTS</span> </a></li>-->
               <li><a href="why.php">OUR STORY</a></li>
                 <li><a href="science.php">SCIENCE</a></li>
                 
<!--  <li><a href="dashboard/index.php">Product</a></li> -->
 <li><a href="products.php?type=guest">PRODUCTS</a></li>

      <li><a href="rewards.php">REWARDS</a></li>         
                <!--<li class="dropdown"><a href="#"><span>DISCOVER</span> <i class="bi bi-chevron-down dropdown-indicator"></i></a>-->
                <!--    <ul>-->
                <!--        <li><a href="../preferred-customer.php">PREFERRED CUSTOMER</a></li>-->
                <!--        <li class="dropdown"><a href="#"><span>EVENT</span> <i class="bi bi-chevron-down dropdown-indicator"></i></a>-->
                <!--            <ul>-->
                <!--               <li><a href="#">UPWARD LEADERSHIP ACADEMY</a></li>-->
                <!--            <li><a href="#">ASCEND CITY TOUR</a></li> -->
                <!--            </ul>-->
                <!--        </li>-->
                         
                <!--    </ul>-->
                <!--</li>-->
                
            
                
                <!--<li class="dropdown"><a href="#"><span>EARN</span> <i class="bi bi-chevron-down dropdown-indicator"></i></a>-->
                <!--    <ul>-->
                <!--        <li><a href="../rewards.php">REWARDS</a></li>-->
                <!--    </ul>-->
                <!--</li>-->
                
            </ul>
        </nav>
        <div class="button">
         <?php if(isset($_SESSION['userpanel_user_id']) && $_SESSION['userpanel_user_id'] != ""){ ?>

                                           <a href="../dashboard"  class="btn login-button">Dashboard</a>
                                        <!--<li><a href="wishlist.php">My Wishlist</a></li> --> 
                                            <a href="../logout.php" class="btn  register-button">Logout</a>

                                        <?php }else if(isset($_SESSION['customerr_id']) && $_SESSION['customerr_id'] != ""){ ?>
                                        
                                       <a href="../customer/index.php"  class="btn login-button">Dashboard</a>

                                            <!-- <li><a href="wishlist.php">My Wishlist</a></li> --> 

                                          <a href="../logoutguest.php" class="btn  register-button">Logout</a>
                                            <?php }else { ?>
            <a href="../dashboard/login.php" class="btn login-button">Sign In</a>
            <a href="../register.php" class="btn  register-button">Join</a>
           <!-- <a href="login.php" class="btn login-button">Login</a>
             <a href="register.php" class="btn  register-button">Join</a>-->
             <?php } ?>
        </div>
        <i class="mobile-nav-toggle mobile-nav-show bi bi-list"></i>
        <i class="mobile-nav-toggle mobile-nav-hide d-none bi bi-x"></i>
        <div class="header-action-area text-right">
            <?php if(isset($_SESSION['userpanel_user_id']) && $_SESSION['userpanel_user_id'] != ""){ ?>
              <a href="../cart.php"><i class="fa fa-shopping-cart" aria-hidden="true"></i></a>
               <sup class="shop-count"><?php echo $totalcount; ?></sup>&nbsp;&nbsp;
              <a href="../cart3.php"><i class="fa fa-clock" aria-hidden="true"></i></a>
                 <sup class="shop-count"><?php echo $_SESSION['autoship_cart'] ; ?></sup>
                <?php }else if(isset($_SESSION['customerr_id']) && $_SESSION['customerr_id'] != ""){ ?>
                  <a href="../cart1.php"><i class="fa fa-shopping-cart" aria-hidden="true"></i></a>
                    <sup class="shop-count"><?php echo $totalcount; ?></sup>
                    <?php }else{ ?>
                 <a href="../cart2.php"><i class="fa fa-shopping-cart" aria-hidden="true"></i></a>
                   <sup class="shop-count"><?php echo $totalcount; ?></sup>
                <?php } ?>
                               <?php if((isset($_SESSION['Ref_id']) && $_SESSION['Ref_id'] != "")){ ?>
             <h4 style="">  <i class="fa fa-user-circle" aria-hidden="true"></i>  Welcome To <?=$_SESSION['fullname'];?></h4>
               
              <?php }else{ ?>
                         <!--  <h4 style="">  <i class="fa fa-user-circle" aria-hidden="true"></i>  Welcome To UPWARD</h4>-->

               <?php } ?>
               </div>
    </div>
    

           
</header>
<!-- End Header -->