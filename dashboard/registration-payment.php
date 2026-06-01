<?php include("../lib/config.php"); ?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?=WEBSITE?> Payment Selection</title>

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
    .login-page{
      background: url(./images/bg.jpeg) no-repeat center center fixed; 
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
    .panel-heading2{
      font-size:18px;
    }
    </style>
  </head>

  <body class="login-page">
    <div class="animsition">

      <main class="login-container">

        
        <div class="panel-container" style="max-width: 300px !important;width: 100%;margin: 0 auto;">
          <section class="panel" style="width: 100%;text-align: center">
            <header class="panel-heading">
             <img src="images/starlight_logo.png" class="big-logo"  style="width: 200px;">
              <h2>Payment Options</h2>
            </header>
            <div class="panel-body">
             <form class="form-horizontal" method="post" id="customer_login" accept-charset="UTF-8" action="#">
              <div class="">
                <div class="panel-heading2" >Select A Payment Mode</div>
                <div class="panel-body text-center">
                  <a href="ewallet-payment.php" ><img src="ewallet.png"></a>
                  <!-- <a href="pin.php" ><img src="../images/epin.png"></a>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; -->
                  <a href="pin.php"><img src="images/epin.png"></a>
                  
                </div>
              </div>
            </form>
              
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