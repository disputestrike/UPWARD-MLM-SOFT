<?php 
include('../lib/config.php');
//if($_SESSION['userpanel_user_id']!='')
//{

//	echo "Sorry! Website is undermaintenance.";	  
// exit; die;
 	
 ?>

<!DOCTYPE html>
<html lang="en">
  <head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">
      <title>Smart Shop| Registration</title>
    <link rel="stylesheet" href="//code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">
  <link rel="stylesheet" href="/resources/demos/style.css">
  <script src="//code.jquery.com/jquery-1.11.3.min.js"></script>
  <script src="//code.jquery.com/jquery-migrate-1.2.1.min.js"></script> 
 <script type="text/javascript" src="http://ajax.googleapis.com/ajax/libs/jquery/1.4.2/jquery.min.js"></script>
<script type="text/javascript" src="https://ajax.googleapis.com/ajax/libs/jqueryui/1.8.9/jquery-ui.js"></script>
<script>
$(function() {
    $( "#bdate" ).datepicker({
      minDate: new Date(1944,1-1,1), maxDate: '-18Y',
      dateFormat: 'yy-mm-dd',
      changeMonth: true,
      changeYear: true,
      yearRange: '-65:-18'
    


    });
});
</script>
  <script type="text/javascript"><!--
    function checkPasswordMatch() {
    var password = $("#txtNewPassword").val();
    var confirmPassword = $("#txtConfirmPassword").val();
    if (password != confirmPassword)
    $("#divCheckPasswordMatch").html("Login Password Do Not Match!");
    else
    $("#divCheckPasswordMatch").html("Passwords match.");
    }
    //--></script>
    <script type="text/javascript"><!--
    function checkPasswordMatch1() {
    var password1 = $("#txtNewPassword1").val();
    var confirmPassword1 = $("#txtConfirmPassword1").val();
    if (password1 != confirmPassword1)
    $("#divCheckPasswordMatch1").html("Transaction Password Do Not Match!");
    else
    $("#divCheckPasswordMatch1").html("Passwords match.");
    }
  //--></script>

  <script type="text/javascript">
    function validates1(){
    x=document.register
    input=x.password.value
    if (input.length<6){
    alert("The Password and Ewallet Password cannot contain less than 6 characters and more than 12 characters!")
    return false
    }else {
    return true
    }

    x1=document.register
    input1=x1.transaction_pwd.value
    if (input1.length<6){
    alert("The Password and Ewallet Password cannot contain less than 6 characters and more than 12 characters!")
    return false
    }else {
    return true
    }
    }
  </script>
  <script type="text/javascript" src="../js/jquery-1.9.0.min.js"></script>
  <script type="text/javascript">
    $(document).ready(function() {
    $("#username").keyup(function (e) {
    //removes spaces from username
    $(this).val($(this).val().replace(/\s/g, ''));
    var username = $(this).val();
    if(username.length < 1){$("#checkuser").html('');return;}
    if(username.length >= 1){
    $("#checkuser").html('<img src="images/preloader.gif" />');
    $.post('regis2.php', {'username':username}, function(data) {
      
      $("#checkuser").html(data);
        
    });
    }
    }); 
    });
    $(document).ready(function() {
    $("#bzaack111").click(function (e) {

    $(this).val($(this).val().replace(/\s/g, ''));
    var sponsorid = $("#sponsorid").val();

    if(sponsorid.length < 1){$("#checksponser").html('');$('#rambo').css('display','none');$('#zam').text('Verify Sponsor');return;}
    if(sponsorid.length >= 1){
    $("#checksponser").html('<img src="images/preloader.gif" />');
    $.post('regis3.php', {'sponsorid':sponsorid}, function(data) {
    $("#checksponser").html(data);
        if ($("#formchk").val()=="1")
        {
          $('#rambo').css('display','block');
          $('#zam').text('Sponsor And Placement Information'); 
          $('#bzaack').css('display','none');
          $("#sponsorid").attr('readonly',true);
        }
        else
        {
          $('#rambo').css('display','none');          
          $('#zam').text('Verify Sponsor');   
          $('#bzaack').css('display','block');     
          $("#sponsorid").attr('readonly',false);  
        }
    });
    }
    }); 
    });

    $(document).ready(function() {
    $("#masterid").blur(function (e) {
    $(this).val($(this).val().replace(/\s/g, ''));
    var masterid = $(this).val();
    if(masterid.length < 1){$("#checkmaster").html('');return;}
    if(masterid.length >= 1){
    $("#checkmaster").html('<img src="images/preloader.gif" />');
    $.post('regis5.php', {'masterid':masterid}, function(data) {
    $("#checkmaster").html(data);
    });
    }
    }); 
    });

    
$(document).ready(function() {
  $("#placementid").blur(function (e) {
  
    //removes spaces from username
    $(this).val($(this).val().replace(/\s/g, ''));
    var refid = $(sponsorid).val();
    //alert(refid);
    var placementid = $(this).val();
    if(placementid.length < 1){$("#checkplace").html('');return;}
    
    if(placementid.length >= 1){
      $("#checkplace").html('<img src="images/preloader.gif" />');
      $.post('regis4.php', {'placementid':placementid,'refid':refid}, function(data) {
        $("#checkplace").html(data);
      });
    }
  }); 
});
  </script> 
  
  
   <script type="text/javascript">
 
 $(document).ready(function() {
    $("#number").blur(function (e) {
 var regExp = /[0-9]{10}/; 
 var txtpan = $(this).val(); 

 if (txtpan.length == 10 ) { 
  if( txtpan.match(regExp) ){ 
 
   $("#epan").html('<font style="color:green">Mobile number match found</font>');
  }
  else {
  
   $("#epan").html('Not a valid Mobile number');
   event.preventDefault(); 
   $("#number").val('');
  } 
 } 
 else { 
      
       $("#epan").html('Please enter 10 digits for a valid Mobile number');
       $("#number").val('');
       event.preventDefault(); 
 } 
});
    });
</script>
  <?php if(isset($_REQUEST['pl_id']) && $_REQUEST['pl_id']!='')
{
  $pl_id = $_REQUEST['pl_id'];
  $_SESSION['pl_id'] = $pl_id;
}
if(isset($_REQUEST['sponsor_id']) && $_REQUEST['sponsor_id']!='')
{
  $sponsor_id = $_REQUEST['sponsor_id'];
  $_SESSION['Ref_Name'] = $sponsor_id;
}
if(isset($_REQUEST['group_type']) && $_REQUEST['group_type']!='')
{
  $group_type = $_REQUEST['group_type'];
}
$quest=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$_SESSION['Ref_Name']."'"));
$quest1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$_SESSION['pl_id']."'")); ?>
    
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
  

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
    .mar-t-b {
        margin-bottom: 17px;
      }
    .login-page{
      background: url(images/success.jpg) no-repeat center center fixed; 
      -webkit-background-size: cover;
      -moz-background-size: cover;
      -o-background-size: cover;
      background-size: cover;
      
    }
    .panel-container{
      border-radius:10px;
      background:#fff;
      margin-top:30px !important;
      padding-top:20px;
    }
    .panel-heading h2{
      font-size:21px;
      margin-bottom:0;
    }
    .register-now{
      padding-bottom:20px;
    }
    
    .btn-info {
    color: #fff;
    background-color: #d80022;
    border-color: #d80022;
}
    </style>
  </head>

  <body class="login-page">
    <div class="animsition">

      <main class="register-container">

        <div class="panel-container" style="max-width: 960px !important;width: 100%;margin: 0 auto;">
          <section class="panel" style="width: 100%;text-align: center">
            <header class="panel-heading">
                <!--<h2 style="color:#945009;">Dream Land Marketing</h2>-->
              <img src="images/logo.png" class="big-logo">
              <h2>Registration</h2>
            </header>
            <div class="panel-body">
              <form name="registration" method="post"  method="post" action="../post-action.php"  onsubmit="return validates1()" >
             <input type="hidden" name="action" value="UserRegistration">   
              <?php @$msg=$_GET['msg'];if($msg!='') { ?>
                     <div class="reg-header">
                         <p align="right"> <br/><span style="color:#F00; float:left; font-weight:bold;"><?php if($_GET['msg']!=''){ echo $_GET['msg'];} ?></span>
                         <br>             
                        <!--<p align="right"> <br/><span style="color:#F00; float:right; font-weight:bold;"><?php if($msg=='ist') { echo "Register Successfully..! Please Check Your Email."; } else if($msg=='username') {  echo "Username Already Exists";} else if($msg=='sponsor') {  echo "Sponsor Not Exists or Wrong platform choosen by you";}  else if($msg=='email') { echo "Email Already Exists";}  else if($msg=='username1') { echo "Please Enter Username";} else if($msg=='position') { echo "Please Select Position"; } else if($msg=='age') { echo "User Must be at age of 18 or above"; } else { $_GET['msg'];} ?></span></p>                    -->
                    </div><?php } ?>
                   
                    <div style="background: #f6f6f6;border: 1px solid #ccc;margin: 0px 30px 0px;"><h3 id="zam" style="font-size: 20px;margin-top: 10px;text-align: left;margin-left: 10px;">Verify Sponsor</h3></div>
                          <div class="panel-body text-left">
                          <div class="col-sm-6 mar-t-b">
                              <label for="binary_pos">Enter Sponsor Id:</label>
                          <input type="text" class="form-control" name="sponsorid" required onblur="checkuser(this.value)"  autocomplete="off" id="sponsorid" title="Sponsor name" value="<?php if($_SESSION['Ref_Name']!='') { echo $_SESSION['Ref_Name']; } else {} ?>" <?php if($_SESSION['Ref_Name']!='') { ?> readonly <?php } ?>>
                            <span id="checksponser"></span>
                            
                                                      
                                                      
                                                    </div>

                                                    <div class="col-sm-6 mar-t-b " id="bzaack">
                                                      <button class="btn btn-info" id="bzaack111">Verify</button>
                                                    </div>

                                                    
 <input   type="hidden" name="placementid" value="<?php echo $pl_id; ?>" >
<span id="rambo" style="display: none;" >

                                                        <div class="col-sm-6 mar-t-b ">
                                                        <label for="binary_pos">Select Position:</label>
                                                          <select class="form-control" name="binary_pos" id="binary_pos" required>
															<option value="">Select Position</option>
                                                            <option value="left" <?php if($group_type=='left') { ?> selected <?php } ?>>Group A</option>
                                                            <option value="right" <?php if($group_type=='left') { ?> selected <?php } ?>>Group B</option>
                                                          
                                                        </select>

                                                         


                                                     
                                                    </div>

                                                    <div class="clearfix"></div>
                                                                                            
                                       <!--  <div class="col-sm-6 mar-t-b">
                                        <select class="form-control" name="platform" id="platform">
                                                                                                  <option value="">Select Package</option> 
                                                                                                <?php 
                                                              $fquery=mysqli_query($GLOBALS["___mysqli_ston"], "select * from status_maintenance");
                                        
                                                              while($queryf1=mysqli_fetch_array($fquery)) {
                                                              ?>
                                                              <option value="<?php echo $queryf1['id'];?>"><?php echo $queryf1['name'];?> ( <?php echo $queryf1['amount'];?> )</option>
                                                              <?php } ?>
                                            </select>
                                             </div>-->
                                                  
                                                    <div class="clearfix"></div>
                                                    <div style="background: #f6f6f6;border: 1px solid #ccc;margin: 0px 14px 0px;"><h3 style="font-size: 20px;margin-top: 10px;text-align: left;margin-left: 10px;"> Account Details</h3></div><br/>
                                                    <div class="col-sm-12 mar-t-b">
                                                      <label for="username">Enter Username:</label>
                                                     <input class="form-control" name="username" required id="username" type="text" autocomplete="username_off">
                                                    <span id="checkuser"></span>
                                                    </div>
                                                    
                                                    <div class="col-sm-6 mar-t-b">
                                                        <label for="password">Enter Login Password:</label>
                                                      <input class="form-control" type="password" name="password" required id="txtNewPassword" >
                                                    </div>
                                                    <div class="col-sm-6 mar-t-b">
                                                         <label for="confirm_password">Enter Confirm Login Password:</label>
                          <input class="form-control" type="password" name="confirm_password" required  id="txtConfirmPassword" onkeyup="checkPasswordMatch();">
                            <div class="registrationFormAlert" id="divCheckPasswordMatch" style="font-size:16px;color:#009999;"></div>
                            
                                                    </div>
                                                    
                                                   <!--<div class="col-sm-6 mar-t-b">
                                                      <input class="form-control" style="margin-top: -5px;" placeholder="Enter Transaction Password" type="password" name="transaction_pwd" required id="txtNewPassword1" pattern=".{6,}" title="Six Or More characters">
                                                    </div>
                                                    <div class="col-sm-6 mar-t-b">
                                                       <input class="form-control" placeholder="Confirm Transaction Password" type="password" name="transaction_pwd1" required   id="txtConfirmPassword1" onkeyup="checkPasswordMatch1();">
                                                      <div class="registrationFormAlert" id="divCheckPasswordMatch1" style="font-size:16px;color:#009999;"></div>
                                                    </div>
                                                    -->
                                                   <div class="clearfix"></div>
                                                    <div style="background: #f6f6f6;border: 1px solid #ccc;margin: 0px 14px 0px;"><h3 style="font-size: 20px;margin-top: 10px;text-align: left;margin-left: 10px;"> Personal Information</h3></div><br/> 
                                                    <div class="col-sm-12 mar-t-b">
                                                        <label for="firstname">Enter Full Name:</label>
                                                      <input class="form-control" name="firstname" required type="text">
                                                    </div>
                                                  <div class="col-sm-6 mar-t-b">
                                                      <label for="id_no">Enter Pan No.:</label>
                                                      <input class="form-control" name="id_no"  type="text">
                                                    </div>
                                                  
                                                   <div class="col-sm-6 mar-t-b">
                                                       <label for="father_name">Enter Father/Husband Name:</label>
                                                      <input class="form-control" type="text" name="father_name" required>
                                                    </div>
                                                 
                                                    <div class="col-sm-6 mar-t-b">
                                                      <label for="dob">Select Date Of Birth:</label>
                                                      <input class="form-control" type="text" name="dob" id="bdate" autocomplete="off">
                                                    </div> 

                                                     <div class="col-sm-6 mar-t-b">
                                                         <label for="gender">Select Gender:</label>
                                                      <select class="form-control" name="gender">
                                                        <option value="">Select Gender</option>
                                                        <option value="Male">Male</option>
                                                        <option value="Female">Female</option>
                                                      </select>
                                                    </div> 
                                                    
                                                    <div class="col-sm-6 mar-t-b">
                                                    <label for="phone">Enter New Member's Phone Number:</label>
                                                    <input class="form-control" type="text" id="number" required name="phone" maxlength="10">
                                                      <span id="epan" style="color:#FF0000;"></span>
                                                    </div>
                                                  
                                                   <div class="col-sm-6 mar-t-b">
                                                     <label for="email">Enter Email ID:</label>
                                                     <input class="form-control" type="email" name="email">
                                                    </div>

                                               
                                                   <!-- <div class="col-sm-12 mar-t-b">
                                      <p class="text-info"><span>Note</span>:- TDS will be deduct 20% untill you update PAN number </p>-->
                                                      
                                                      <!--<input type="radio" name="term_cond" required> <font class="bldf"><a href="terms-of-use.php" target="_blank">I Have Read And Agree to the Terms & Conditions, Disclaimer, Agreement & Policy in Free Registration</a></font>-->
                                                  <!--  </div>-->


                                                    <div class="col-sm-12 mar-t-b text-right">
                                                           <a href="../index.php" class="btn btn-primary btn-lg">Back</a>&nbsp;

                                                      <button type="submit" name="submit" id="submit_button" class="btn btn-primary btn-lg">Continue</button>

                                                    </div>
                                                    
                                                   
                                                  </span>
                                                
                                              </div>
                                               
                         
                                             <!-- <div class="panel-footer2 text-right"><a href="#" class="btn btn-primary btn-lg" style="padding-right:25px;">Continue</a></div>-->

                                            </div>

                <!-- <div class="form-group text-center">
                  <a href="#" class="btn-login btn btn-primary">Register</a> 
                  <a href="login.html" class="btn-login btn btn-danger">Cancel</a>
                </div> -->
              </form>
              <hr>
              <div class="register-now">
                Already a user? <a href="login.php">Sign in</a>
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
<?php //} else { header("location:login.php"); } ?>