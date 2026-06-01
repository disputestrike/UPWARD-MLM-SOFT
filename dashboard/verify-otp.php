<?php include("../lib/config.php");
$_SESSION['rand_no'] = mt_rand(1111111,9999999);
$_SESSION['page_url'] = "http://".$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI'];

// create rand no for password salt
$_SESSION['salt'] = mt_rand(1111,9999);

if(isset($_POST['resend'])){
    unset($_SESSION['mobile_otp']);
    
     if($_SESSION['phone']!=''){
         
     $otp = rand(100000,999999);
     $_SESSION['mobile_otp']=$otp;
     $recipient=$_SESSION['phone'];
     
     $message=urlencode("Welcome in SUCCESS PTH MARKETING PVT. LTD. Your OTP is ".$otp." for registering in SUCCESS PTH as a DIRECT SELLER.");
     $curl11=curl_init();
     
     //echo "http://msg.msgclub.net/rest/services/sendSMS/sendGroupSms?AUTH_KEY=2d712c9e2f4f353c218751eeeea05a&message=$message&senderId=SUCPTH&routeId=1&mobileNos=$recipient&smsContentType=english"; die;
     curl_setopt($curl11, CURLOPT_URL, "http://msg.msgclub.net/rest/services/sendSMS/sendGroupSms?AUTH_KEY=2d712c9e2f4f353c218751eeeea05a&message=$message&senderId=SUCPTH&routeId=1&mobileNos=$recipient&smsContentType=english");
    
     curl_exec($curl11);
     curl_close($curl11);
     
	    header("location:verify-otp.php?msg=OTP HAS BEEN RE-SENT TO YOUR MOBILE NUMBER $recipient");
	 
     }else{
        unset($_SESSION['mobile_otp']);
        header("location:verify-otp.php?msg=OTP NOT RE-SENT"); 
     }
     
}

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
     <title>SUCCESS PTH OTP VERIFICATION</title>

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
    </style>
  </head>

  <body class="login-page">
    <div class="animsition">

      <main class="login-container">

       
        <div class="panel-container" style="max-width: 300px !important;width: 100%;margin: 0 auto;">
          <section class="panel" style="width: 100%;text-align: center">
            <header class="panel-heading">
             <img src="images/success-logo.png" class="big-logo">
              <h2>OTP VERIFICATION FOR REGISTRATION</h2>
            </header>
            <div class="panel-body">
              <form action="../post-action.php" method="post">
                <input name="action" type="hidden" value="Otpverification" />
              
                 <?php @$msg=$_GET['msg']; @$msg=$_GET['msg1'];?>
                  <?php if($_GET['msg']!='') { ?> <span style="color:green; font-size:14px; font-weight:bold; text-align:center;"> <?php $my_str=$_GET['msg'];echo urldecode($my_str); print_r("<br/>"); ?> </span><br/><?php } ?>
                  <?php if($_GET['msg1']!='') { ?> <span style="color:red; font-size:14px; font-weight:bold; text-align:center;"> <?php $my_str=$_GET['msg1'];echo urldecode($my_str); print_r("<br/>"); ?> </span><br/><?php } ?>
               
                <div class="form-group text-left">
                  <label for="username">Enter OTP</label>
                  <input type="text" class="form-control" id="otp" placeholder="Please Enter OTP" name="otp" required>
                  
                   <!--<input type="submit" id="btnonOtp" value="Generate OTP" class="form-control" style="background-color:#005995;width: 56.5%; float: left; margin: 0 0 0 12px; border-radius: 0;">-->
                </div>

                <div class="form-group text-center">
                  <input type="submit" name="submit" value="Submit" class="btn-login btn btn-primary"> 
                   <a href="register.php" class="btn-login btn btn-info">Cancel</a>&nbsp;
                </div>
                
              </form>
              
              
               <form action="" method="post">
                <input name="action" type="hidden" value="Otpverification" />
              
                <div class="form-group text-center">
                  <input type="submit" name="resend" value="RESEND OTP" class="btn-login btn btn-danger"> 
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