<?php

  $usid=$_SESSION['userpanel_user_id'];
 
  $udata=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select repurchase_status,first_buy_status from user_registration where user_id='$usid' "));
  
  $repurchase_status = $udata['repurchase_status'];
 
  $first_buy_status  = $udata['first_buy_status'];
   
    // if($first_buy_status==0 || $first_buy_status==''){
    //   $_SESSION['purchase_type']='first_buy';
    // }else{
    //     $_SESSION['purchase_type']='repurchase';
    // }
   
   ?>

<!DOCTYPE html>

<html class="no-js" lang="zxx">

<meta http-equiv="content-type" content="text/html;charset=UTF-8" />
<meta http-equiv="content-type" content="text/html;charset=UTF-8" />

<head>

    <meta charset="utf-8">

    <meta http-equiv="X-UA-Compatible" content="IE=edge">

    <meta name="viewport" content="width=device-width,initial-scale=1">

    <title>Welcome To Wellfare Pvt Ltd.</title>

    <!--== Favicon ==-->

    <!-- <link rel="shortcut icon" href="frontAssets/img/favicon.ico" type="image/x-icon"> -->

    <!--== Google Fonts ==-->

    <link href="https://fonts.googleapis.com/css?family=Karla:400,400i,700" rel="stylesheet">

    <link href="https://fonts.googleapis.com/css?family=Playfair+Display:400,400i" rel="stylesheet">

    <!-- <link rel="stylesheet" href="assets/css/app.min.css"> -->

     <link rel="stylesheet" href="frontAssets/css/app.min.css" />

        <link rel="stylesheet" href="frontAssets/css/owl.carousel.min.css" />

        <link rel="stylesheet" href="frontAssets/css/style-addon5e1f.css?v=2" />

    <!--[if lt IE 9]>

<script src="//oss.maxcdn.com/html5shiv/3.7.2/html5shiv.min.js"></script>

<script src="//oss.maxcdn.com/respond/1.4.2/respond.min.js"></script>

<![endif]-->

<style>
    #topCarousel .owl-dots {
        position: absolute;
        bottom: 10px;
        display: block;
        z-index: 99999999;
        left: 0;
        width: 100%;
        text-align: center;
    }
    #topCarousel .owl-dots button {
        width: 15px;
        height: 15px;
        background: #fff;
        margin-right: 10px;
        border-radius: 50px;
        border: 2px solid #7db9b3;
    }
    #topCarousel .owl-dots button.active {
        background: #7db9b3;
    }
    
    @media only screen and (max-width: 600px){
        .top-section{
            text-align: center;
        }
        .sticky .top-section {
            display: none;
        }
        .widget-body.d-flex {
            justify-content: space-between;
        }
    }
</style>

</head>

<body class="preloader-active">

    <!--== Start Preloader Content ==-->

    <div class="preloader-wrap">

        <div class="preloader"><span class="dot"></span>

            <div class="dots"><span></span> <span></span> <span></span></div>

        </div>

    </div>



 <header class="header-area transparent sticky-header">

    <div class="top-section">

            <div class="container-fluid">

                <div class="row ">

                    <div class="col-md-3 col-lg-6 col-6">

                    <div class="left-email">

                        <a href="mailto:info@wellfare.com"><i class="fa fa-envelope"></i>info@welfare.com</a>

                    </div>                 

                    </div>

                    <!--<div class="col-md-2 col-lg-6 col-12 text-md-right">

                         <div class="right-mobile">

                             <a href="tel:"><i class="fa fa-mobile  "></i>+91-827-178-4027</a>

                         </div>

                    </div>-->
                    
                    <div class="col-md-4 col-lg-6 col-6 text-md-right">

                         <div class="right-mobile">
                             
                              <?php if(!isset($_SESSION['userpanel_user_id']) && $_SESSION['userpanel_user_id'] == ""){  ?>
                            <a href="dashboard/login.php" class="btn-brand btn-xs">Login</a>
                            <a href="dashboard/register.php" class="btn-brand btn-xs">Register</a>
                                <?php } else { ?>
                        <a href="dashboard/index.php" class="btn-brand btn-xs">Dashboard</a>
                                <a href="logout.php" class="btn-brand btn-xs">Logout</a>
                            <?php }?>
                            

                         </div>

                    </div>
                    
                    
                </div>

            </div>          

    </div>

            <div class="container">

                <div class="row no-gutters align-items-center">

                    <div class="col-5 col-lg-3">

                        <div class="header-logo-area">

                            <a href="index.php">
                                <img class="logo-main" src="frontAssets/images/logo.png" alt="Logo" /> 
                              </a>
                            

                        </div>

                    </div>

                    <div class="col-lg-8 d-none d-lg-block">

                        <div class="header-navigation-area">

                            <ul class="main-menu nav justify-content-center">

                                <li><a href="index.php">Home</a></li>

                                <li>

                                    <a href="">About Us</a>

                                    <!--<ul class="submenu-nav">-->

                                    <!--    <li><a href="about.php">About Us</a></li>-->
 
                                    <!--    <li><a href="">Privacy Policy</a></li>-->
                                         
                                    <!--</ul>-->

                                </li>

                            <!--  <li><a href="dashboard/index.php">Product</a></li> -->


                            <li><a href="products.php">Product</a></li>

							<!--	<li class="has-submenu">

                                    <a href="#">Product</a>
                                    <ul class="submenu-nav">
                                        
                                          <li><a href="">All</a></li>
                                          <li><a href="">FMCG</a></li>
                                          <li><a href="">GROCERY</a></li>
                                          <li><a href="">FASHION & APPAREL</a></li>
                                          <li><a href="">HOME & FURNISHING</a></li>
                                          <li><a href="">HEALTH & WELLNESS</a></li>
                                          <li><a href="">LEARNING & EDUCATION</a></li>
                                          <li><a href="">ELECTRONICS & GADGETS</a></li>
                            
                                    </ul>

                                </li>-->

								<li>

                                    <a href="#">Gallery</a>
                                    <!--<ul class="submenu-nav">-->
                                    <!--      <li><a href="our-gallery.php">Photo Gallery</a></li>-->
                                    <!--      <li><a href="our-videos.php">Video Gallery</a></li>-->
                                    <!--</ul>-->

                                </li>

								<li><a href="">Contact Us</a></li>
								
							<li><a href="#">Documents</a></li>	
						<li class="has-submenu">
                            <a href="#">User</a>
                            <ul class="submenu-nav">
                                <?php if(!isset($_SESSION['userpanel_user_id']) && $_SESSION['userpanel_user_id'] == ""){  ?>
                                <li><a href="dashboard/login.php">Login</a></li>
                                <li><a href="dashboard/register.php">Register</a></li>
                                <?php } else { ?>
                                <li><a href="dashboard/index.php">Dashboard</a></li>
                                <li><a href="logout.php">Logout</a></li>
                            <?php }?>
                                
                                
                         <!--<li><a href="franchisepanel/login.php">Franchise Login</a></li>-->
                                
                            </ul>
                            <?php 
                                
    //                               if($first_buy_status==0 || $first_buy_status==''){
                                      
    //                                   echo '<li><a class="btn-secondary">First Buy</a></li>';
    //  // $_SESSION['purchase_type']='first_buy';
    // }else{
    //   // $_SESSION['purchase_type']='repurchase';
       
    //   echo '<li><a>Repurchase</a></li>';
    // }
   
   
   ?>
                        </li>
								
								

							<!--	<li class="has-submenu">

                                    <a href="#">Members</a>

                                    <ul class="submenu-nav">

                                           <li><a href="dashboard/login.php">Login</a></li>

                                           <li><a href="dashboard/register.php">Register</a></li>

                                           <li><a href="#">Stockist & Branches</a></li>

                                    </ul>

                                </li>-->

                            </ul>

                        </div>

                    </div>

                    <div class="col-7 col-lg-1">

                        <div class="header-action-area text-right">
                            <button class="btn-menu d-lg-none"><span></span> <span></span> <span></span></button>
                        </div>

                    </div>

                </div>

            </div>

        </header>
        <link rel="stylesheet" type="text/css" href="../cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.css" />

    <style type="text/css">
        .icon-box-item{
            border:1px solid #ccc;
            border-radius:5px;
            padding:20px;
            margin-top:0;
        }
        .icon-box-item .icon-box__icon {
            width: 80px;
            height: 80px;
            line-height: 80px;
            font-size: 2.5rem;
            padding-top: 2px;
            border-radius: 50%;
            margin: 0 auto 15px auto;
            background: #7db9b3;
            color: #fff;
            border-bottom: 3px solid #176778;
        }
        .owl-dots{
            display:none;
        }
        </style>
       

