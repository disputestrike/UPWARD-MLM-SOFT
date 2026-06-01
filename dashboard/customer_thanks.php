<?php include("../lib/config.php");?><!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="utf-8">
   <!-- <link rel="shortcut icon" href="favicon.ico" type="image/x-icon">-->
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?=WEBSITE?> | Thank You</title>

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
      background: url(images/wertyu.jpg) no-repeat center center fixed; 
      

      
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
   .panel-heading h2 {
    font-size: 25px;
    margin-bottom: 0;
    font-weight: 600;
    color: #0091cb;
}
    .register-now{
      padding-bottom:10px;
    }
    .text-success {
        color: #1fbb21;
        padding-bottom: 20px;
        font-size: 22px;
        line-height: 28px;
    } 
    </style>
  </head>

  <body class="login-page">
    <div class="animsition">

      <main class="login-container center-block ">

         <div class="panel-container" style="max-width: 500px !important;width: 100%;margin: 0 auto;">
          <section class="panel" style="width: 100%;text-align: center">
            <header class="panel-heading">
           <img src="images/logo.png" class="big-logo" style="width:150px;">
          <?php 	    
/*                $dataq1=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"select * from user_registration where user_id='".$_GET['user_id']."'")); 
                $dataq2=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"select first_name from user_registration where user_id='".$_GET['sponid']."'"));*/
              $dataq2=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"select first_name,user_id from guest_registration where user_id='".$_GET['sponid']."'"));
              
              if($_GET['user_id']){
                $dataq1=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"select * from guest_registration where user_id='".$_GET['user_id']."'")); 
          }else if($_GET['cust_id']){

                $dataq1=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"select * from guest_registration where user_id='".$_GET['cust_id']."'")); 
          }
        
          ?>
          
          <h2>THANK YOU
          <?php //echo $dataq1['first_name']." ".$dataq1['last_name'];?>
          </h2>
            </header>
            <div class="panel-body">
              <h3 class="text-success">You have registered successfully with following details:</h3>
                 <table class="table table-bordered table-hover table-striped">
                 <!-- <tr>
                    <th>Sponsor ID </th>
                    <td><?php //echo $dataq2['user_id']; ?></td>
                  </tr>-->
                 
                 <!--<tr>
                    <th>Sponsor Full Name </th>
                    <td><?php //echo $dataq2['first_name']; ?></td>
                  </tr>-->
                  <?php if($_GET['cust_id']==''){ ?>
                    <tr>
                    <th>Position </th>
                    <td><?php echo strtoupper($dataq1['group_type']); ?>( <?php echo strtoupper($dataq1['binary_pos']); ?>)</td>
                  </tr>
                     <?php } ?>
                  <tr>
                    <th>User Full Name</th>
                    <td><?php echo $dataq1['first_name']." ".$dataq1['last_name'];?></td>
                  </tr>
                  <tr>
                    <th>Username</th>
                    <td><?php echo $dataq1['username']; ?></td>
                  </tr>
                  <tr>
                    <th>User Id</th>
                    <td><?php echo $dataq1['user_id']; ?></td>
                  </tr>
                  
                  <tr>
                    <th>Password</th>
                    <td><?php echo $_GET['password']; ?></td>
                  </tr> 
                  
                </table>
                
                <p>
                  <br/>
                  <a class="btn btn-success" href="login.php" style="float: left;">Click here to login</a>
                  
                   <a class="btn btn-success" href="index.php" style="float: right;">Back to home</a>
                   
                  <a class="btn btn-success" href="../register.php" style=";">Register</a>
                </p>
             
             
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