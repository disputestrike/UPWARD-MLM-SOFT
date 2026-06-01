<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Welcome to SUCCESS PTH. Forgot POC Password</title>

    <!-- Bootstrap -->
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link href='http://fonts.googleapis.com/css?family=Roboto:900,300,400' rel='stylesheet' type='text/css'>

    <link href="css/style.css" rel="stylesheet" type="text/css">
    
    <!-- HTML5 shim and Respond.js for IE8 support of HTML5 elements and media queries -->
    <!-- WARNING: Respond.js doesn't work if you view the page via file:// -->
    <!--[if lt IE 9]>
      <script src="https://oss.maxcdn.com/html5shiv/3.7.2/html5shiv.min.js"></script>
      <script src="https://oss.maxcdn.com/respond/1.4.2/respond.min.js"></script>
    <![endif]-->

     <style type="text/css">
      .login-page {
          /* background: no-repeat; */
          background-image: url(./images/franchise8.jpg);
          color: #8a8a8a;
          background-position: center;
          background-size: cover;
      }
    </style>
  </head>

  <body class="login-page">
    <div class="animsition">

      <main class="login-container">

        <div class="panel-container">
          <section class="panel">
            <header class="panel-heading">
             <!-- <img src="../dashboard/images/logo2.png" class="big-logo" style="width: 180px;">-->
            <!--  <h3 class="heading">Login to Dream Land Marketing</h3>-->
              <img src="../dashboard/images/final_logo.png" class="big-logo" >
              <h2>Forgot Password</h2>
            </header>
            <div class="panel-body">
              <form action="../post-action.php" method="post">
               <input name="action" type="hidden" value="ForgotPasswordPOC" />
                 <?php if($_GET['msg']!='') { ?> <p class="text-center"><div style="color:red; font-size:14px; font-weight:bold;"><span style="color:#F00;padding-left:10px;"><?php if($_GET['msg']=='wrong') { echo "Wrong Credential Details or account deactivated!";} else if($_GET['msg']=='logout') { echo "You Are Logout!";} else if($_GET['msg']=='Wrong Security Code') { echo "Please Fill correct captcha.";} else { echo urldecode($_GET['msg']); } ?></span><br/><br/></div>
              </p><?php } ?>
                <div class="form-group">
                  <label for="username">Enter Email ID</label>
                  <input type="email" class="form-control" id="username" placeholder="Enter your User Id" value="" name="email" required>
                </div>

                               
                <div class="form-group text-center">
                  <input type="submit" name="submit" value="Send" class="btn-login btn btn-primary">
                </div>

                </form>

               <!-- <hr>
                <div class="social-login">
                  <p class="text-center">Like Us On
              </p>
                  <p class="text-center"><a href="https://www.facebook.com/" target="_blank"><i class="ti-facebook"></i></a> <a href="https://www.linkedin.com/"  target="_blank"><i class="ti-google"></i></a> <a href="https://twitter.com/" target="_blank"><i class="ti-twitter"></i></a> </p>
               </div>
              
              <hr> -->
              <div class="register-now">
                Already registered? <a href="login.php">Login now</a>
              </div>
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