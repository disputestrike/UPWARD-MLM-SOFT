<?php include "../webAssets/common/header.php";
   //	echo "Sorry! Website is undermaintenance.";	  
    //exit;	 		  
   //	header("location:../login.php");
   // header("Location:../index.php");
   include("../lib/config.php");

   ?><!DOCTYPE html>
<html lang="en">
   <head>
      <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
      <!--  <link rel="shortcut icon" href="favicon.ico" type="image/x-icon"> -->
      <meta http-equiv="X-UA-Compatible" content="IE=edge">
      <meta name="viewport" content="width=device-width, initial-scale=1">
      <title> Upward Biotechnology International | Login Panel</title>
      <!-- Bootstrap -->
      <link href="css/bootstrap.min.css" rel="stylesheet">
      <link href='http://fonts.googleapis.com/css?family=Roboto:900,300,400' rel='stylesheet' type='text/css'>
      <link href="css/style.css" rel="stylesheet" type="text/css">
      
      <style type="text/css">
         .login-page{
         background: url(images/background.png) no-repeat center center fixed; 
         -webkit-background-size: cover;
         -moz-background-size: cover;
         -o-background-size: cover;
         background-size: cover;
         }
         .panel-container{
         border-radius:10px;
         background:#fff;
         margin-top:60px !important;
         padding-top:20px;
         }
         .panel-heading h2{
         font-size:21px;
         margin-bottom:0;
         }
         .register-now{
         padding-bottom:10px;
         }
         .btn-primary {
         color: #fff;
         background-color: #176778;
         border-color: #176778;
         }
         a {
         color: #26a497;
         text-decoration: none;
         }
      </style>
   </head>
   <body class="login-page">
      <div class="animsition">
         <main class="login-container center-block" style="margin-top:100px;">
            <div class="panel-container" style="max-width: 320px !important;width: 100%; margin: 0 auto;">
               <section class="panel" style="width: 100%;text-align: center; padding:0;">
                  <header class="panel-heading">
                     <!--<h2 style="color:#945009;"><?=WEBSITE?></h2>-->
                        <img src="images/logo.png" class="big-logo" style="width:160px;" >
                     <h2>Login Panel</h2>
                  </header>
                  <div class="panel-body " >
                     <?php 
                     $type=$_GET['type'];
                     $product_id=$_GET['pid'];
                     $fetchs=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `popup` where status=0"));
                        if($fetchs>0)
                        { ?>
                     <form action="../post-action.php" method="post">
                        <input name="action" type="hidden" value="loginuser" />
                         <input name="type" type="hidden" value="<?=$type?>" />
                           <input name="product_id" type="hidden" value="<?=$product_id?>" />
                        <?php if($_GET['msg']!='') { ?> 
                        <p class="text-center">
                        <div style="color:red; font-size:14px; font-weight:bold;"><span style="color:#F00;padding-left:10px;"><?php if($_GET['msg']=='wrong') { echo "Wrong Credential Details or account deactivated!";} else if($_GET['msg']=='logout') { echo "You Are Logout!";} else if($_GET['msg']=='thank_you') { echo "Thank you for Register with us. Please Login.";} else if($_GET['msg']=='Wrong Security Code') { echo "Please Fill correct captcha.";} else { echo urldecode($_GET['msg']); } ?></span><br/><br/>
                        </div>
                        </p><?php } ?>
                        <div class="form-group text-left">
                           <label for="username">Brand Partner Userid</label>
                           <input type="text" class="form-control" id="username" placeholder="Username/Userid"  name="username" required>
                        </div>
                        <div class="form-group text-left">
                           <label for="password">Password</label> 
                           <input type="password" class="form-control" id="password" placeholder="Password" name="password" required><br><!--<a href="forgot.php" ><small><b>Forgot Password?</b></small></a>-->
                        </div>
                        <div class="form-group text-center">
                           <input type="submit" name="submit" value="SIGN IN" class="btn-login btn btn-primary" style="color: #fff; background-color: #0062cc;border-color: #005cbf;width: 100%;">
                        </div>
                    <!--  <div class="mt5">
                                            <div class="pull-right">
                                                <a href="javascript:" data-event="click" data-toggle="login.show" data-target="forgot" class="primary-link fs-14" style="color: #000 !important;">Forgot Password?</a>
                                            </div>
                                            <label style="color: #333">
                                                <input type="checkbox" name="keep" class="mt-0 mr5" style="position: relative;top: 2px" checked="">
                                                Keep me signed in
                                            </label>
                                        </div>-->
    <style>
    .hr-or:after {
    content: "";
    display: block;
    height: 1px;
    background-color: #000;
    position: relative;
    top: -12px;
    z-index: 1;
}
.hr-or.ml25.mr25.mt25.mb25 {
    text-align: center;
    margin-left: 25px !important;
    margin-bottom: 25px !important;
    margin-right: 25px !important;
    margin-top: 25px !important;
}
.hr-or > span {
    display: inline-block;
    background-color: #fff;
    padding: 0 15px;
    position: relative;
    z-index: 2;
}
    </style>     
      <div class="hr-or ml25 mr25 mt25 mb25"><span>OR</span></div>
     <div class="register-now">
                     <a href="../register.php" class="btn-login btn btn-primary" style="color: #fff; background-color: #0062cc;border-color: #005cbf;width: 100%;">CREATE AN ACCOUNT</a>
                        </div>
                        
                     
                        <div class="register-now">
     <?php if(!empty($_SESSION["cart_eshop_products"])){ ?>                       
  <a href="../checkout3.php" class="btn-login btn btn-primary" style="color: #fff;
    width: 100%!important;
    background-color: #ff8b36;">CHECKOUT AS GUEST</a>
                        </div>
              <?php }else{ ?>
               <a href="../logout.php" class="btn-login btn btn-primary" style="color: #fff;
    width: 100%!important;
    background-color: #ff8b36;">CHECKOUT AS GUEST</a>
              <?php } ?>
                        
                  </div>
                  </form>
                  <?php } else {  $fgtd=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from contactdetail where id='18'")); echo $fgtd['description'];  } ?>
            </div>
            </section>
      </div>
      </main> <!-- /playground -->
      <!-- jQuery (necessary for Bootstrap's JavaScript plugins) -->
      <script src="js/jquery-1.11.2.min.js"></script>
      <script src="js/bootstrap.min.js"></script>
      <!-- Include all compiled plugins (below), or include individual files as needed -->
      <script src="js/jquery.animsition.min.js"></script>
      <script src="js/login.js"></script>
      </div>
   </body>
</html>
<?php include "webAssets/common/footer.php" ?>