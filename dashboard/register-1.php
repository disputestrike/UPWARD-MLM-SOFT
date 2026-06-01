<?php
 include("../lib/config.php");
include "../webAssets/common/header.php";
   //	echo "Sorry! Website is undermaintenance.";	  
    //exit;	 		  
   //	header("location:../login.php");
   // header("Location:../index.php");
  ?>

<!DOCTYPE html>
<html lang="en">
  <head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">
      <title><?=WEBSITE?> | Registration</title>
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">
  <link rel="stylesheet" href="https://resources/demos/style.css">
  <script src="https://code.jquery.com/jquery-1.11.3.min.js"></script>
  <script src="https://code.jquery.com/jquery-migrate-1.2.1.min.js"></script> 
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
  var $submitButton = $("#submit_button");
  $submitButton.prop('disabled', true);  // Initially disable the submit button

  // Validate Username
  $("#username").keyup(function (e) {
    // Removes spaces from username
    $(this).val($(this).val().replace(/\s/g, ''));
    var username = $(this).val();
    
    // Clear the feedback and stop if the username is empty
    if (username.length < 1) {
      $("#checkuser").html('');
      return;
    }
    
    // Show preloader while checking the username availability
    $("#checkuser").html('<img src="images/preloader.gif" />');
    
    // Make an AJAX request to check username availability
    $.post('regis2.php', {'username': username}, function(data) {
      $("#checkuser").html(data);  // Display the backend response

      // Enable or disable the submit button based on the response
      if (data.indexOf("User Name Available") !== -1) {
        $submitButton.prop('disabled', false); // Enable the button
      } else {
        $submitButton.prop('disabled', true);  // Disable the button
      }
    });
  });

  // Additional validation functions (id_no, numberss, email) can follow the same approach
});
    // $(document).ready(function() {
        
    // $("#username").keyup(function (e) {
    // //removes spaces from username
    // $(this).val($(this).val().replace(/\s/g, ''));
    // var username = $(this).val();
    // if(username.length < 1){$("#checkuser").html('');return;}
    // if(username.length >= 1){
    // $("#checkuser").html('<img src="images/preloader.gif" />');
    // $.post('regis2.php', {'username':username}, function(data) {
      
    //   $("#checkuser").html(data);
      
        
    // });
    // }
    // }); 
    // });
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


$(document).ready(function() {
    
  $("#id_no").blur(function (e) {
    //removes spaces from username
    $(this).val($(this).val().replace(/\s/g, ''));
    var id_no = $(this).val();
    if(id_no.length >= 1){
    $("#checkpan").html('<img src="images/preloader.gif" />');
    $.post('pan_chek.php', {'id_no':id_no}, function(data) {
        
      if(data==0){
          $("#checkpan").html("You can use this SSN Number");
          document.getElementById("checkpan").style.color="green"; 
       // $("#checkpan").html(data);
      }else{
        $("#id_no").val("");   
        $("#checkpan").html("You can not use this SSN Number"); 
        document.getElementById("checkpan").style.color="red"; 
      }
      
    });
    }
    }); 
    
    
    $("#numberss").blur(function (e) {
    //removes spaces from username
    $(this).val($(this).val().replace(/\s/g, ''));
    var number = $(this).val();
    if(number.length >= 1){
    $("#checkphone").html('<img src="images/preloader.gif" />');
    $.post('number_chek.php', {'number':number}, function(data) {
       
      if(data==0){
          $("#checkphone").html("You can use this mobile Number");
          document.getElementById("checkphone").style.color="green"; 
       // $("#checkpan").html(data);
      }else{
        $("#number").val("");   
        $("#checkphone").html("You can not use this mobile number"); 
        document.getElementById("checkphone").style.color="red"; 
      }
      
    });
    }
    }); 
    

     $("#email").blur(function (e) {
    //removes spaces from username
    $(this).val($(this).val().replace(/\s/g, ''));
    var email = $(this).val();
    if(email.length >= 1){
    $("#checkemail").html('<img src="images/preloader.gif" />');
    $.post('email_chek.php', {'email':email}, function(data) {
       
      if(data==0){
          $("#checkemail").html("You can use this email id");
          document.getElementById("checkemail").style.color="green"; 
       // $("#checkpan").html(data);
      }else{
        $("#email").val("");   
            $("#checkemail").html("You can not use this email id"); 
            document.getElementById("checkemail").style.color="red"; 
      }
      
    });
    }
    }); 
});

// button disabled mode ---------------------------------------------------------------------

//     $(document).ready(function() {
//   var $submitButton = $("#submit_button");
//   $submitButton.prop('disabled', true);

//   $("#id_no").blur(function (e) {
//     $(this).val($(this).val().replace(/\s/g, ''));
//     var id_no = $(this).val();
//     if (id_no.length >= 1) {
//       $("#checkpan").html('<img src="images/preloader.gif" />');
//       $.post('pan_chek.php', {'id_no': id_no}, function(data) {
//         if (data == 0) {
//           $("#checkpan").html("You can use this SSN Number");
//           document.getElementById("checkpan").style.color = "green";
//           $submitButton.prop('disabled', false); // Enable button if no error
//         } else {
//           $("#id_no").val("");
//           $("#checkpan").html("You can not use this SSN Number");
//           document.getElementById("checkpan").style.color = "red";
//           $submitButton.prop('disabled', true); // Disable button if error
//         }
//       });
//     }
//   });

//   $("#numberss").blur(function (e) {
//     $(this).val($(this).val().replace(/\s/g, ''));
//     var number = $(this).val();
//     if (number.length >= 1) {
//       $("#checkphone").html('<img src="images/preloader.gif" />');
//       $.post('number_chek.php', {'number': number}, function(data) {
//         if (data == 0) {
//           $("#checkphone").html("You can use this mobile Number");
//           document.getElementById("checkphone").style.color = "green";
//           $submitButton.prop('disabled', false); // Enable button if no error
//         } else {
//           $("#number").val("");
//           $("#checkphone").html("You can not use this mobile number");
//           document.getElementById("checkphone").style.color = "red";
//           $submitButton.prop('disabled', true); // Disable button if error
//         }
//       });
//     }
//   });

//   $("#email").blur(function (e) {
//     $(this).val($(this).val().replace(/\s/g, ''));
//     var email = $(this).val();
//     if (email.length >= 1) {
//       $("#checkemail").html('<img src="images/preloader.gif" />');
//       $.post('email_chek.php', {'email': email}, function(data) {
//         if (data == 0) {
//           $("#checkemail").html("You can use this email id");
//           document.getElementById("checkemail").style.color = "green";
//           $submitButton.prop('disabled', false); // Enable button if no error
//         } else {
//           $("#email").val("");
//           $("#checkemail").html("You can not use this email id");
//           document.getElementById("checkemail").style.color = "red";
//           $submitButton.prop('disabled', true); // Disable button if error
//         }
//       });
//     }
//   });
// });

  </script> 
  <style>
        .red-asterisk {
            color: red;
        }
        
         .captcha-style{
            padding: 30px 0px 0 50px;
    }
        
    </style>
  
  
  <!-- <script type="text/javascript">
 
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
</script>-->

  <?php if(isset($_REQUEST['pl_id']) && $_REQUEST['pl_id']!='')
{
  $pl_id = $_REQUEST['pl_id'];
  $_SESSION['pl_id'] = $pl_id;
}

if(isset($_REQUEST['ref']) && $_REQUEST['ref']!='')
{
  $sponsor_id = $_REQUEST['ref'];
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
      background: url(images/background-2.png) no-repeat center center fixed; 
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
    background-color: #0098da;
    border-color: #0098da;
    margin-top: 30px;
}

.modal-open {
    overflow: hidden
}

.modal-open .modal {
    overflow-x: hidden;
    overflow-y: auto
}

.modal {
    position: fixed;
    top: 0;
    left: 0;
    z-index: 1050;
    display: none;
    width: 100%;
    height: 100%;
    overflow: hidden;
    outline: 0
}

.modal-dialog {
    position: relative;
    width: auto;
    margin: .5rem;
    pointer-events: none
}

.modal.fade .modal-dialog {
    transition: -webkit-transform .3s ease-out;
    transition: transform .3s ease-out;
    transition: transform .3s ease-out, -webkit-transform .3s ease-out;
    -webkit-transform: translate(0, -50px);
    transform: translate(0, -50px)
}

@media (prefers-reduced-motion:reduce) {
    .modal.fade .modal-dialog {
        transition: none
    }
}

.modal.show .modal-dialog {
    -webkit-transform: none;
    transform: none
}

.modal-dialog-scrollable {
    display: -ms-flexbox;
    display: flex;
    max-height: calc(100% - 1rem)
}

.modal-dialog-scrollable .modal-content {
    max-height: calc(100vh - 1rem);
    overflow: hidden
}

.modal-dialog-scrollable .modal-footer,
.modal-dialog-scrollable .modal-header {
    -ms-flex-negative: 0;
    flex-shrink: 0
}

.modal-dialog-scrollable .modal-body {
    overflow-y: auto
}

.modal-dialog-centered {
    display: -ms-flexbox;
    display: flex;
    -ms-flex-align: center;
    align-items: center;
    min-height: calc(100% - 1rem)
}

.modal-dialog-centered::before {
    display: block;
    height: calc(100vh - 1rem);
    content: ""
}

.modal-dialog-centered.modal-dialog-scrollable {
    -ms-flex-direction: column;
    flex-direction: column;
    -ms-flex-pack: center;
    justify-content: center;
    height: 100%
}

.modal-dialog-centered.modal-dialog-scrollable .modal-content {
    max-height: none
}

.modal-dialog-centered.modal-dialog-scrollable::before {
    content: none
}

.modal-content {
    position: relative;
    display: -ms-flexbox;
    display: flex;
    -ms-flex-direction: column;
    flex-direction: column;
    width: 100%;
    pointer-events: auto;
    margin-top:58px;
    background-color: #fff;
    background-clip: padding-box;
    border: 1px solid rgba(0, 0, 0, .2);
    border-radius: .3rem;
    outline: 0
}

.modal-backdrop {
    position: fixed;
    top: 0;
    left: 0;
    z-index: 1040;
    width: 100vw;
    height: 100vh;
    background-color: #000
}

.modal-backdrop.fade {
    opacity: 0
}

.modal-backdrop.show {
    opacity: .5
}

.close {
    float: right;
    font-size: 28px;
    font-weight: 700;
    line-height: 1;
    color: #d90628;
    text-shadow: 0 1px 0 #fff;
    opacity: .8;
}

.modal-header {
    display: -ms-flexbox;
    display: flex;
    -ms-flex-align: start;
    align-items: flex-start;
    -ms-flex-pack: justify;
    justify-content: space-between;
    padding: 1rem 1rem;
    border-bottom: 1px solid #dee2e6;
    border-top-left-radius: .3rem;
    border-top-right-radius: .3rem
}

.modal-header .close {
    padding: 1rem 1rem;
    margin: -1rem -1rem -1rem auto
}

.modal-title {
    margin-bottom: 0;
    line-height: 1.5
}

.modal-body {
    position: relative;
    -ms-flex: 1 1 auto;
    flex: 1 1 auto;
    padding: 1rem
}

.modal-footer {
    display: -ms-flexbox;
    display: flex;
    -ms-flex-align: center;
    align-items: center;
    -ms-flex-pack: end;
    justify-content: flex-end;
    padding: 1rem;
    border-top: 1px solid #dee2e6;
    border-bottom-right-radius: .3rem;
    border-bottom-left-radius: .3rem
}

.modal-footer>:not(:first-child) {
    margin-left: .25rem
}

.modal-footer>:not(:last-child) {
    margin-right: .25rem
}

.modal-scrollbar-measure {
    position: absolute;
    top: -9999px;
    width: 50px;
    height: 50px;
    overflow: scroll
}

@media (min-width:576px) {
    .modal-dialog {
        max-width: 500px;
        margin: 1.75rem auto
    }
    .modal-dialog-scrollable {
        max-height: calc(100% - 3.5rem)
    }
    .modal-dialog-scrollable .modal-content {
        max-height: calc(100vh - 3.5rem)
    }
    .modal-dialog-centered {
        min-height: calc(100% - 3.5rem)
    }
    .modal-dialog-centered::before {
        height: calc(100vh - 3.5rem)
    }
    .modal-sm {
        max-width: 300px
    }
}

@media (max-width:767px) {
.big-logo {
    width: 220px;
}
.fancy-border img {
  max-width: 100px;
}
}
p {
    margin: 0 0 10px;
    font-size: 13px;
}

@media (min-width:992px) {
    .modal-lg,
    .modal-xl {
        max-width: 800px
    }
}

@media (min-width:1200px) {
    .modal-xl {
        max-width: 1140px
    }
}

.fancy-border {
  border: 25px solid #b88846;
  border-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='75' height='75'%3E%3Cg fill='none' stroke='%23B88846' stroke-width='2'%3E%3Cpath d='M1 1h73v73H1z'/%3E%3Cpath d='M8 8h59v59H8z'/%3E%3Cpath d='M8 8h16v16H8zM51 8h16v16H51zM51 51h16v16H51zM8 51h16v16H8z'/%3E%3C/g%3E%3Cg fill='%23B88846'%3E%3Ccircle cx='16' cy='16' r='2'/%3E%3Ccircle cx='59' cy='16' r='2'/%3E%3Ccircle cx='59' cy='59' r='2'/%3E%3Ccircle cx='16' cy='59' r='2'/%3E%3C/g%3E%3C/svg%3E")
    25;
}

.fancy-border img {
  max-width: 100px;
}

.fancy-border h2 {
  background: #4c1d03;
  color: #fff;
  text-align: center;
  font-size: 23px;
  padding: 10px;
  margin: 20px 0;
}

.fancy-border h4 {
  color: #000;
  font-size: 30px;
  font-weight: 600;
  padding: 0;
 
}

.fancy-border h5 {
  color: #000;
  font-size: 18px;
  font-weight: 600;
  padding: 0;
 
}

.btn-secondary {
    border: 3px solid #db0d2f;
    background-color: #db0d2f;
    border-radius: 5px;
    color: #ffffff;
    display: inline-block;
    font-size: .875rem;
    font-weight: 700;
    line-height: 1;
    text-transform: uppercase;
    padding: 20px 40px;
    letter-spacing: 1.75px;
}
.big-logo {
    width: 150px;
}

    </style>
  </head>

  <body class="login-page">
    <div class="animsition">

      <main class="register-container" style="margin-top:100px;">

        <div class="panel-container" style="max-width: 960px !important;width: 100%;margin: 0 auto;">
          <section class="panel" style="width:94%;text-align: center">
            <header class="panel-heading">
            <!--<h2 style="color:#945009;"><?=WEBSITE?></h2>-->
              <img src="images/logo.png" class="big-logo">
              <h2>Brand Partner Registration</h2>
              <?php
// $from = new DateTime('1990-09-12');
// $to   = new DateTime('today');
// echo $from->diff($to)->y;

// # procedural
// echo date_diff(date_create('1969-09-12'), date_create('today'))->y;
?>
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
                              
                   <!-- <div class="col-sm-6 mar-t-b ">
                        <label for="binary_pos">Select Group:</label>
                          <select class="form-control" name="my_group" id="my_group" required>
							<option value="">Select Group</option>
                            <option value="Star">Star Group</option>
                            <option value="Sky">Sky Group</option>
                          </select>
                    </div>-->
                              
                          <div class="col-sm-6 mar-t-b">
                              <label for="binary_pos">Enter Sponsor Id:</label>
                              <input type="text" class="form-control" name="sponsorid" required onblur="checkuser(this.value)" autocomplete="off" id="sponsorid" title="Sponsor name" value="<?php if($_SESSION['Ref_Name']!='') { echo $_SESSION['Ref_Name']; } else {} ?>" <?php if($_SESSION['Ref_Name']!='') { ?> readonly <?php } ?>>
                              <span id="checksponser"></span>
                          </div>

                        <div class="col-sm-6 mar-t-b " id="bzaack">
                          <button class="btn btn-info" id="bzaack111">Verify</button>
                        </div>

                                           
                                             
                                            <span id="rambo" style="display: none;" >
                                                
                                                     <?php if($pl_id!=''){ ?>                                            
                                                      <div class="col-sm-6 mar-t-b">
                                                        <label for="password">Placement Id:</label>
                                                     <input type="text" name="placementid" class="form-control" value="<?php echo $pl_id; ?>"  readonly> 
                                                    </div>
                                                    <?php } ?>
                                                    <div class="col-sm-6 mar-t-b ">
                                                        <label for="binary_pos">Select Your Team:</label>
                                                          <select class="form-control" name="binary_pos" id="binary_pos" required>
														
															<?php if($group_type=='left' || $group_type=='') { ?>
                                                            <option value="left" <?php if($group_type=='left') { ?> selected <?php } ?>>LEFT</option>
                                                            <?php } ?>
                                                            <?php if($group_type=='right' || $group_type=='') { ?>
                                                            <option value="right" <?php if($group_type=='right') { ?> selected <?php } ?>>RIGHT</option>
                                                              <?php } ?>
                                                            <?php if($group_type=='' || $group_type=='') { ?>
                                                            <option value="Auto Placement" >Auto Placement</option>
                                                              <?php } ?>
                                                          </select>

                                                    </div>

                                                    <div class="clearfix"></div>
                                                                                            
                                        <!--<div class="col-sm-6 mar-t-b">
                                        <select class="form-control" name="platform" id="platform" required>
                                                                                                  <option value="">Select Package</option> 
                                                                                                <?php 
                                                             // $fquery=mysqli_query($GLOBALS["___mysqli_ston"], "select * from status_maintenance");
                                        
                                                             // while($queryf1=mysqli_fetch_array($fquery)) {
                                                              ?>
                                                              <option value="<?php //echo $queryf1['id'];?>"><?php //echo $queryf1['name'];?> (<?=CURRENCY?> <?php //echo $queryf1['amount'];?> )</option>
                                                              <?php //} ?>
                                            </select>
                                             </div>-->
                                                  
                                                    <div class="clearfix"></div>
                                                    <div style="background: #f6f6f6;border: 1px solid #ccc;margin: 0px 14px 0px;"><h3 style="font-size: 20px;margin-top: 10px;text-align: left;margin-left: 10px;"> Account Details</h3></div><br/>
                                                    <div class="col-sm-12 mar-t-b">
                                                      <label for="username">Enter Username: <span class="red-asterisk">*</span></label>
                                                     <input class="form-control" name="username" required id="username" type="text" autocomplete="username_off">
                                                    <span id="checkuser"></span>
                                                    </div>
                                                    
                                                    <div class="col-sm-6 mar-t-b">
                                                        <label for="password">Enter Login Password: <span class="red-asterisk">*</span></label>
                                                      <input class="form-control" type="password" name="password" required id="txtNewPassword" >
                                                    </div>
                                                    <div class="col-sm-6 mar-t-b">
                                                         <label for="confirm_password">Enter Confirm Login Password: <span class="red-asterisk">*</span></label>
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
                                                    
                                                    
                                                    
                                                    <div class="col-sm-4 mar-t-b">
                                                        <label for="firstname">Enter First Name: <span class="red-asterisk">*</span></label>
                                                      <input class="form-control" name="firstname" type="text" required>
                                                    </div>
                                                    <!-- <div class="col-sm-4 mar-t-b">-->
                                                    <!--    <label for="firstname">Enter Middle Name:*</label>-->
                                                    <!--  <input class="form-control" name="middle_name" required type="text">-->
                                                    <!--</div>-->
                                                      <div class="col-sm-4 mar-t-b">
                                                        <label for="firstname">Enter Last Name: <span class="red-asterisk">*</span></label>
                                                      <input class="form-control" name="lastname" type="text" required>
                                                    </div> <div class="clearfix"></div>
                                                    <div class="col-sm-4 mar-t-b">
                                                      <label for="dob">Account Type: <span class="red-asterisk">*</span></label><br>
                                                       <input type="radio" id="acctype" onchange="toggleBusiness(1)" name="acctype" value="Individual" required>
                                                         <label for="Individual">Individual</label><br>
                                                         <input type="radio" id="acctype" onchange="toggleBusiness(2)" name="acctype" value="Business">
                                                         <label for="Business">Business</label>
                                                         
                                                         <script>
                                                             function toggleBusiness(type){
                                                                 if(type == 1){
                                                                     document.getElementById("individual").style.display = "block"
                                                                     document.getElementById("business").style.display = "none"
                                                                 }else{
                                                                     document.getElementById("business").style.display = "block"
                                                                     document.getElementById("individual").style.display = "none"
                                                                 }
                                                             }
                                                         </script>
                                                         
                                                    </div><div class="clearfix"></div>
                                                     <div id='individual' style='display:none;'>
                                                  <div class="col-sm-6 mar-t-b"  id="ssn">
                                                      <label for="id_no">Enter SSN No:</label>
                                                      <input class="form-control" name="id_no" id="id_no" type="text" maxlength="9" >
                                                        <span id="checkpan"></span>
                                                    </div>
                                                    </div>
                                                    <div id='business' style='display:none;'>
                                                    <div class="col-sm-6 mar-t-b">
                                                      <label for="id_no">Enter Business Name:</label>
                                                      <input class="form-control" name="business_name" id="business_name" type="text" >
                                                        <span id="checkpan"></span>
                                                    </div>
                                                    
                                                    <div class="col-sm-6 mar-t-b">
                                                      <label for="id_no">Enter Business Type:</label>
                                                      <input class="form-control" name="business_type" id="business_type" type="text" >
                                                        <span id="checkpan"></span>
                                                    </div>
                                                    
                                                     <div class="col-sm-6 mar-t-b">
                                                      <label for="id_no">Enter Business TIN/EIN:</label>
                                                      <input class="form-control" name="business_no" id="business_no" type="text" >
                                                        <span id="checkpan"></span>
                                                    </div>
                                                   </div>
                                                  <!-- <div class="col-sm-6 mar-t-b">
                                                       <label for="father_name">Enter Father/Husband Name:</label>
                                                      <input class="form-control" type="text" name="father_name" required>
                                                    </div>-->
                                                 
                                                    <div class="col-sm-6 mar-t-b">
                                                      <label for="dob">Select Date Of Birth: <span class="red-asterisk">*</span></label>
                                                       <input class="form-control" type="text" name="dob" id="bdate" autocomplete="off" max='2004-01-01'  required>
                                                     <!-- <input class="form-control" type="text" name="dob" id="bdate" autocomplete="off">-->
                                                    </div> 

                                                   <!--  <div class="col-sm-6 mar-t-b">
                                                         <label for="gender">Select Gender:</label>
                                                      <select class="form-control" name="gender" required>
                                                        <option value="">Select Gender</option>
                                                        <option value="Male">Male</option>
                                                        <option value="Female">Female</option>
                                                      </select>
                                                    </div> -->
                                                    <div class="col-sm-6 mar-t-b">
                                                    <label for="phone">Enter New Member's Phone Number: <span class="red-asterisk">*</span></label>
                                                    <input class="form-control" type="text" id="numberss" required name="phone" maxlength="10">
                                                    <!-- <span id="epan" style="color:#FF0000;"></span>-->
                                                     <span id="checkphone"></span>
                                                    </div>
                                                  
                                                   <div class="col-sm-6 mar-t-b">
                                                     <label for="email">Enter Email ID: <span class="red-asterisk">*</span></label>
                                                     <input class="form-control" type="email" name="email" id="email" required>
                                                      <span id="checkemail"></span>
                                                    </div>
                                                    
                                                     <div class="col-sm-6 mar-t-b">
                                                      <label>Country <span class="red-asterisk">*</span></label>
                                                        <select class="form-control" name="country" id="country"  required>
                                                         <option value="">--Select Country--</option>
                                                        <?php 
                                                            $resos2=mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `country` where status='1'");
                                                            while($cnrty = mysqli_fetch_array($resos2)){ ?>
                                                            <option value="<?php echo $cnrty['name']?>">  <?php echo $cnrty['name'].' ['.$cnrty['iso'].']'?></option>
                                                        <?php }
                                                        ?>
                                                        </select>
                                                    </div>
                                                    
                                                    <div class="col-sm-6 mar-t-b">
                                                     <label for="email">Enter Your Address : <span class="red-asterisk">*</span></label>
                                                     <input class="form-control" type="text" name="address" id="address" required>
                                                    </div>
                                                    
                                                    <div class="col-sm-6 mar-t-b">
                                                     <label for="email">Enter City Name: <span class="red-asterisk">*</span></label>
                                                     <input class="form-control" type="text" name="city" id="city" required>
                                                    </div>
                                                    
                                                    <div class="col-sm-6 mar-t-b">
                                                     <label for="email">Enter State Name: <span class="red-asterisk">*</span></label>
                                                     <input class="form-control" type="text" name="state" id="state" required>
                                                    </div>
                                                   
                                                    <div class="col-sm-6 mar-t-b">
                                                     <label for="email">ZIP Code : <span class="red-asterisk">*</span></label>
                                                     <input class="form-control" type="text" name="pincode" id="pincode" required>
                                                    </div>
                                                    
                                                    <div class="clearfix"></div>
                          
                                                       
                                                    <div style="background: #f6f6f6;border: 1px solid #ccc;margin: 0px 14px 0px;">
                                                        <h3 style="font-size: 20px;margin-top: 10px;text-align: left;margin-left: 10px;">Co-Applicant  
                                                       &nbsp;&nbsp;  <input type="radio" name='typs' id="checkbox1" value='Yes'/>Yes
                                                        <input type="radio" name='typs' id="checkbox2" value='No'/>No
                                                          <script>
                                                          
                                                                    $(document).ready(function(){
                                                                    $("#checkbox2").click(function(){
                                                                    $("#cofounder").fadeOut();
                                                                    });
                                                                    $("#checkbox1").click(function(){
                                                                    $("#cofounder").fadeIn();
                                                                    });
                                                                    });
                                                          
                                                         </script>
                                                                          
                                                        </h3></div><br/> 
                                                     <div id='cofounder' style='display:none;'> 
                                                    <div class="col-sm-4 mar-t-b">
                                                      <label for="dob">Co-Applicant Name:</label>
                                                     
                                                     <input class="form-control" type="text" name="appli_name" id="appli_name" placeholder="Co-applicant Name" autocomplete="off" >
                                                  </div>
                                                    <div class="col-sm-4 mar-t-b">
                                                        <label for="dob">Co-Applicant:</label>
                                 <!--<input class="form-control" placeholder="Nominee Name" type="text" name="nominee_name" required>-->
                                 <select name="txtRelation" id="txtRelation" class="form-control" style="width:100%;" >
                        			<option selected="selected" value="">Select Relation</option>
                        			<option value="Husband">Husband</option>
                        			<option value="Wife">Wife</option>
                        			<option value="Father">Father</option>
                        			<option value="Mother">Mother</option>
                        			<option value="Brother">Brother</option>
                        			<option value="Sister">Sister</option>
                        			<option value="Cousin">Cousin</option>
                        			<option value="Uncle">Uncle</option>
                        			<option value="Aunt">Aunt</option>
                        			<option value="Son">Son</option>
                        			<option value="Daughter">Daughter</option>
                        			<option value="Father-in-law">Father-in-law</option>
                        			<option value="Mother-in-law">Mother-in-law</option>
                        			<option value="Brother-in-law">Brother-in-law</option>
                        			<option value="Sister-in-law">Sister-in-law</option>
                        			<option value="Partner">Partner</option>
                        			<option value="Proprietor">Proprietor</option>
                        
                        		</select>
                              </div>
                              <div class="col-sm-4 mar-t-b">
                                  <label for="dob">Co-Applicant DOB:</label>
                                 
                                 <input class="form-control" type="date" name="nom_dob" id="bdate" placeholder="Select Date Of Birth" autocomplete="off" max='2004-01-01' autocomplete="off" >
                              </div>
                                        </div>   
                                        
                                           <div class="col-sm-3 offset-md-3">
                                          <img src="../captcha.php" alt="Math CAPTCHA" class="captcha-style">
                                        </div>
                                        
                                         <div class="col-sm-6 mar-t-b">
                                           <label for="id_no">Enter Captcha Here: <span class="red-asterisk">*</span></label>
                                          <input class="form-control" id="captcha" name="captcha" type="text" required>
                                            </div>
                                                    
                                  
                                                  
                                                    
                                                    
                                         <!--            <div class="col-sm-6 mar-t-b">-->
                                         <!--             <label>Frenchise Country</label>-->
                                         <!--              <select class="form-control" name="country_fr" id="main_country" required>-->
                                         <!--<option value="">--Select Country--</option>-->
                                        <?php
                                           $q1=mysqli_query($GLOBALS["___mysqli_ston"], "SELECT DISTINCT(country) FROM `poc_registration` where user_status=0");       
                                          
                                           while($st=mysqli_fetch_array($q1)){
                                               
                                          $countryr= mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT name FROM `country_management` where id='".$st['country']."'"));          
                                      ?>
                                      <option value="<?php echo $st['country'];?>"><?php echo $countryr['name'];?></option>
                                    <?php }?>
                                    <!--</select>-->
                                    <!--                </div>-->
                                                    
                                                    
                                                    <!--<div class="col-sm-6 mar-t-b">-->
                                                    <!-- <label for="email">Frenchise state :</label>-->
                                                    <!--<select class="form-control" name="state_fr" id="main_state" required>-->
                                                    <!--    <option value="">--select state--</option>-->
                                                        
                                                    <!--</select>-->
                                                    <!--</div>-->
                                                    
                                                   <!-- <div class="col-sm-6 mar-t-b">-->
                                                   <!--  <label for="email">Frenchise City :</label>-->
                                                   <!--<select class="form-control" name="city_fr" id="main_city" required>-->
                                                   <!--     <option value="">--select city--</option>-->
                                                        
                                                   <!-- </select>-->
                                                   <!-- </div>-->
                                                    
                                                    
                            <!--                        <div class="col-sm-6 mar-t-b">-->
                            <!--                         <label for="email">Select Franchise :</label>-->
                            <!--                       	<select  name="puc" id='extra1' class="form-control" required>-->
                            <!--                          <option value="">--Please select--</option>-->
                    								
                    								<!--</select> -->
                            <!--                        </div>-->

                                               
                                                   <!-- <div class="col-sm-12 mar-t-b">
                                      <p class="text-info"><span>Note</span>:- TDS will be deduct 20% untill you update PAN number </p>-->
                                                      
                                                      <input type="radio" name="term_cond" required> <font class="bldf"><a href="terms-of-use.php" target="_blank">I Have Read And Agree to the Terms & Conditions, Disclaimer, Agreement & Policy.</a></font>
                                                  <!--  </div>-->


                                                    <div class="col-sm-12 mar-t-b text-right" style="margin-top:20px;">
                                                           <a href="../index.php" class="btn btn-primary btn-lg">Back</a>&nbsp;

                                                      <button type="submit" name="submit" id="submit_button" class="btn btn-primary btn-lg submit_button">Continue</button>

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
      
      <!-- use this for popup-->
<div class="modal fade" id="myModal" tabindex="-1" role="dialog" data-backdrop="static" data-keyboard="false" aria-labelledby="myModalLabel" aria-hidden="true" style="z-index:99999;">
  <div class="modal-dialog modal-md">
    <!-- Modal content-->
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-toggle="modal" data-target="#myModal2" data-dismiss="modal">&times;</button>
        <h4 class="modal-title">&nbsp;</h4>
      </div>
      <div class="modal-body">
		<div class='fancy-border'>
		  <div class='modalbox-inner'>
			<h4 class="text-center">
			    <img class="logo-main" src="images/logo.png" alt="Logo">
			    
			</h4>
				<h2>NEW USER SIGNUP FORM</h2>
				
					<h4>Declaration</h4>

			<h5>I hereby declare that</h5>
			
			<form>
                <div class="checkbox">
                  <label><input type="checkbox" value="" required>I am above 18 years</label>
                </div>
                <div class="checkbox">
                  <label><input type="checkbox" value="" required>I have not paid any entry/subscription fee for the registration /Enrolment as
                    an IBO.</label>
                    <label><input type="checkbox" value="" required>I have read and understood the policies of the company (Total Care Europe Unipessoal LDA) which
                            has been mentioned on the company website.</label>
                    <label><input type="checkbox" value="" required>I have been made aware of the Total Care Europe Unipessoal LDA plan and the rules of conduct
                                and code of ethics.</label>
                    <!--<label><input type="checkbox" value="" required>I am eligible to execute contract as per India contract Act 1872, and I am not-->
                    <!--        convicted, bankrupted and person of unsound mind.</label>-->
                    <label><input type="checkbox" value="" required>I hereby declare that the information stated above is true, complete and
                    correct to the best of my knowledge.</label>
                            
                </div>
                <!--<div class="checkbox disabled">-->
                <!--  <label><input type="checkbox" value="" disabled>Option 3</label>-->
                <!--</div>-->
                <button class="btn-secondary btn-xs" data-toggle="modal" data-target="#myModal2" type="submit" data-dismiss="modal" >I agreed</button>
            </form>
		  </div>
		</div>
        

      </div>
   
		
        
      
    </div>

  </div>
</div>
<!-- use this for popup-->

<!-- use this for popup-->
<!-- use this for popup-->

</div>
<!-- use this for popup-->

<div class="modal fade" id="myModal4" tabindex="-1" role="dialog" data-backdrop="static" data-keyboard="false" aria-labelledby="myModalLabel" aria-hidden="true" style="z-index:99999;">
  <div class="modal-dialog modal-lg">
    <!-- Modal content-->
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-toggle="modal" data-target="#myModal5" data-dismiss="modal">&times;</button>
        <h4 class="modal-title">&nbsp;</h4>
      </div>
      <div class="modal-body">
		<div class='fancy-border'>
		  <div class='modalbox-inner'>
			<h4 class="text-center">
			    <img class="logo-main" src="images/logo.png" alt="Logo">
			    
			</h4>
			<h2>DISCLAIMER</h2>
			<p>
			    Before venturing our website, this is to inform that our company do not indulge in any kind of financial investment or Chit Fund entrepreneurship etc. company does not charge any amount for subscription or enrolment fee for becoming direct seller of the company. Total Care Europe Unipessoal LDA provide unique business ID and password for the ones who are willing to become direct seller/customer of the company.
			</p>
			<p>
			    Total Care Europe Unipessoal LDA is into the business of direct selling. We declare that we have not given any such assurance or promise to our direct sellers regarding any income on account of the product purchase made by customer. although, direct seller shall be eligible for sales incentives depending upon the volume of this is done by him/ her as per terms and conditions of the company and our company abide and comply the guidelines issued by the Local government of in respect of direct selling with the true spirits and objects.

			</p>
			<p>
			    The information contained in this website is for General information purposes only and our company does not take responsibility for any false promises or commitment inducement etc. made by direct seller on behalf of company. Total Care Europe Unipessoal LDA endeavours to keep the information up-to-date and correct, we do not represent, imply or express fake warranties of any kind about the completeness, accuracy or availability with respect to the website or the information of products.

			</p>
			<p>
			    Our company will not be liable for any loss or damage including without limitation indirect or consequential damage or any damage arising from loss of data or profits arising out of or in connection with the use of this website.Total Care Europe Unipessoal LDA does not have any connection with other websites.The inclusions of any link does not necessarily imply a recommendation or endorse the views expressed within them and our company does not take any responsibility of the same.

			</p>
			<h5>Total Care Europe Unipessoal LDA</h5>
			<p>
			    Every effort is made and shall be made in future to keep the website up and running smoothly. However,our company does not take any responsibility and shall not be liable for any eventuality in case the website being temporarily unavailable due to technical issues beyond our control etc.

			</p>
			<p>
			    Total Care Europe Unipessoal LDA does not take responsibility or encourage any kind of social media posts or activity except company's official social media links.

			</p>

		  </div>
		</div>
        

      </div>
      <div class="modal-footer">
		<a class="btn-secondary btn-xs" data-toggle="modal" data-target="#myModal5" data-dismiss="modal">Proceed</a>
        <!--<button type="button" class="btn btn-default" data-dismiss="modal">Close</button>-->
      </div>
    </div>

  </div>
</div>
 <script>
            document.getElementById("country").addEventListener("change", (e) => {
                if (e.target.value == "NIGERIA") {
                    $("#ssn").hide();
                   
                }else{
                     $("#ssn").show();
                }
                
                 
            })
        </script>


      <script type="text/javascript">

            $(window).on('load', function() {

           //     $('#myModal4').modal('show');

            });

        </script>
        
        <script>
$(document).ready(function() {
   $('#main_country').on('change', function() {
      var state_id = this.value;
      $.ajax({
         url: "../state-by-country-id.php",
         type: "POST",
         data: {
            state_id: state_id
         },
         cache: false,
         success: function(result){
            $("#main_state").html(result);
         }
      });
   });    

});
</script>

<script>
$(document).ready(function() {
   $('#main_state').on('change', function() {
      var state_id = this.value;
      $.ajax({
         url: "../city-by-state.php",
         type: "POST",
         data: {
            state_id: state_id
         },
         cache: false,
         success: function(result){
            $("#main_city").html(result);
         }
      });
   });    

});
</script>

<script type="text/javascript">
 $(document).ready(function(){
       $('#main_city').on('change',function(){
           
           var s_id=$('option:selected',this).attr('value');
          $.ajax({
               url : '../poc_resp.php',
               type : 'POST',
               data :{'s_id':s_id},
               success:function(data){
                // console.log(data);
                    $('#extra1').html(data);
               }
          });


       })
 });
  
  
   $(document).ready(function(){
       $('#main_city').on('change',function(){
           
           var s_id=$('option:selected',this).attr('value');
          $.ajax({
               url : '../poc_resp2.php',
               type : 'POST',
               data :{'s_id':s_id},
               success:function(data){
                // console.log(data);
                    $('#extra2').html(data);
               }
          });


       })
 });
  
</script>
        
        
    </div>
 
<?php include "webAssets/common/footer.php" ?>