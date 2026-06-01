<?php
   //	echo "Sorry! Website is undermaintenance.";	  
    //exit;	 		  
   //	header("location:../login.php");
   // header("Location:../index.php");
   include("../lib/config.php");?><!DOCTYPE html>
<html lang="en">
   <head>
      <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
      <!--  <link rel="shortcut icon" href="favicon.ico" type="image/x-icon"> -->
      <meta http-equiv="X-UA-Compatible" content="IE=edge">
      <meta name="viewport" content="width=device-width, initial-scale=1">
      <title><?=WEBSITE?>| Login Panel</title>
      <!-- Bootstrap -->
      <link href="css/bootstrap.min.css" rel="stylesheet">
      <link href='http://fonts.googleapis.com/css?family=Roboto:900,300,400' rel='stylesheet' type='text/css'>
      <link href="css/style.css" rel="stylesheet" type="text/css">
      <!-- HTML5 shim and Respond.js for IE8 support of HTML5 elements and media queries -->
      <!-- WARNING: Respond.js doesn't work if you view the page via file:// -->
      <!--[if lt IE 9]>
      <script src="https://oss.maxcdn.com/html5shiv/3.7.2/html5shiv.min.js"></script>
      <script src="https://oss.maxcdn.com/respond/1.4.2/respond.min.js"></script>
      <![endif]
      background: url(images/mist-beaches.jpg) no-repeat center center fixed; -->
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
         <main class="login-container center-block ">
            <div class="panel-container" style="max-width: 320px !important;width: 100%;margin: 0 auto;">
               <section class="panel" style="width: 100%;text-align: center">
                  <header class="panel-heading">
                     <!--<h2 style="color:#945009;"><?=WEBSITE?></h2>-->
                        <img src="images/logo.png" class="big-logo" style="width:160px;" >
                     <h2>User Login Panel</h2>
                  </header>
                  <div class="panel-body " >
                     <?php $fetchs=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `popup` where status=0"));
                        if($fetchs>0)
                        { ?>
                     <form action="../post-action.php" method="post">
                        <input name="action" type="hidden" value="loginuser" />
                        <?php if($_GET['msg']!='') { ?> 
                        <p class="text-center">
                        <div style="color:red; font-size:14px; font-weight:bold;"><span style="color:#F00;padding-left:10px;"><?php if($_GET['msg']=='wrong') { echo "Wrong Credential Details or account deactivated!";} else if($_GET['msg']=='logout') { echo "You Are Logout!";} else if($_GET['msg']=='thank_you') { echo "Thank you for Register with us. Please Login.";} else if($_GET['msg']=='Wrong Security Code') { echo "Please Fill correct captcha.";} else { echo urldecode($_GET['msg']); } ?></span><br/><br/>
                        </div>
                        </p><?php } ?>
                        <div class="form-group text-left">
                           <label for="username">Userid/Username</label>
                           <input type="text" class="form-control" id="username" placeholder="Username/Userid"  name="username" required>
                        </div>
                        <div class="form-group text-left">
                           <label for="password">Password</label> 
                           <input type="password" class="form-control" id="password" placeholder="Password" name="password" required><br><!--<a href="forgot.php" ><small><b>Forgot Password?</b></small></a>-->
                        </div>
                        <div class="form-group text-center">
                           <input type="submit" name="submit" value="Sign in" class="btn-login btn btn-primary">
                        </div>
                        <hr />
                        <div class="register-now">
                           Not registered? <a href="register.php">Register now</a>
                        </div>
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