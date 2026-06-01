<?php
include "webAssets/common/header.php";
   //	echo "Sorry! Website is undermaintenance.";	  
    //exit;	 		  
   //	header("location:../login.php");
   // header("Location:../index.php");
   include("../lib/config.php");?>

<!DOCTYPE html>
<html lang="en">
  <head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">
      <title>Upward Biotechnology International | Registration</title>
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
    var my_group = $("#my_group").val();
    
    //alert(my_group);

    if(sponsorid.length < 1){$("#checksponser").html('');$('#rambo').css('display','none');$('#zam').text('Verify Sponsor');return;}
    if(sponsorid.length >= 1){
    $("#checksponser").html('<img src="images/preloader.gif" />');
    $.post('regis3.php', {'sponsorid':sponsorid,'my_group':my_group}, function(data) {
    $("#checksponser").html(data);
        if ($("#formchk").val()=="1")
        {
          $('#rambo').css('display','block');
          $('#myModal').modal('show');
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
        
      if(data=="0"){
          $("#checkpan").html("You can use this PAN Number");
          document.getElementById("checkpan").style.color="green"; 
       // $("#checkpan").html(data);
      }else{
        $("#id_no").val("");   
        $("#checkpan").html("You can not use this PAN Number"); 
        document.getElementById("checkpan").style.color="red"; 
      }
      
    });
    }
    }); 
    
    
    $("#number").blur(function (e) {
    //removes spaces from username
    $(this).val($(this).val().replace(/\s/g, ''));
    var number = $(this).val();
    if(number.length >= 1){
    $("#checkphone").html('<img src="images/preloader.gif" />');
    $.post('number_chek.php', {'number':number}, function(data) {
       
      if(data=="0"){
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
       
      if(data=="0"){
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

  </script> 
  
  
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
      padding-top:70px;
      
    }
    .panel-container{
      border-radius:10px;
    
      margin-top:30px !important;
      padding-top:20px;
    }
    .panel-heading h2{
      font-size:21px;
      margin-bottom:0;
      text-align:center;
    }
    .register-now{
      padding-bottom:20px;
    }
    
    .btn-info {
    color: #fff;
    background-color: #0098da;
    border-color: #0098da;
    margin-top: 30px;
    margin-left:20rem;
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
    width: 220px;
    margin-left: 8rem;
    margin-top: 25px;
}

a{
    text-decoration:none;
}

a:hover{
    text-decoration:none;
}

.first-col{
        background-color:white;
        box-shadow: rgba(0, 0, 0, 0.35) 0px 5px 15px;
        margin-top: 70px;
        border-radius:5px;
        width:560px;
}

.batan{
    padding: 5px 30px;
    margin-left: 23rem;
    margin-bottom: 5rem;
}

..batan a{
    color:white;
}
.common-box{
    display: flex;
    justify-content: space-between;
    align-items:center;
}
.main-heading{
    padding:0px 10px;
}

.first-col h3 {
    margin-top:20px;
    font-size: 35px;
    color: #0098da;
    }
    
    .first-col p {
    color: #08a159;
    margin: 10px 0;
    font-size: 20px;
    }
.container{
    position: relative;
    top: 5vh;  
    width: 90%;   
    margin: 0 auto;
}
.boxes{
    width: 53%;
}
.container .box{
    position: relative;
    display: inline-block;
    margin: 0 10px;
    /*width: calc((100% / 3) - 25px);*/
    width: 48%;
    text-align: center;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 10px 10px rgba(0,0,0,.5);
    cursor: pointer;
    transition: .5s;
    background: #fff;  color: #fff;
}
.container .box:hover{
    transform: scale(1.05);
    box-shadow: 0 20px 15px rgba(0,0,0,.5);
}
.container .box::before{
    content: '';
    position: absolute;
    top: -5%;   left: 0;
    width: 100%;   height: 50%;
    transform: skewY(-4deg);
    background: rgba(0,0,0,.1);
}
.container .box .row{
    position: relative;
    padding: 10px 0;
}
.container .box .row.live-support{
    border: none;
}
.container .box .row:nth-of-type(1){
    width: 100%; 
    color: #fff;
    line-height: 30px;
    text-transform: uppercase;
    padding: 15px 0;
}
.container .box:nth-of-type(1),.container .box:nth-of-type(1) .row:nth-of-type(1) span:nth-of-type(1){
    background: linear-gradient(-45deg ,#e056fd,#be2edd , #686de0);
}
.container .box:nth-of-type(2),.container .box:nth-of-type(2) .row:nth-of-type(1) span:nth-of-type(1){
    background: linear-gradient(-45deg ,#f39c12, #e67e22, #e84393);
}
.container .box:nth-of-type(3),.container .box:nth-of-type(3) .row:nth-of-type(1) span:nth-of-type(1){
    background: linear-gradient(-45deg , #55efc4, #00b894,#6c5ce7)
}
.container .box .row:nth-of-type(1) span:nth-of-type(1){
    font-size: 45px;
    width: 80px;
    line-height: 80px;
    text-align: center;
    height: 80px;
    border-radius: 50%;
    display: inline-block;
    margin-bottom: 30px;
}
.container .box .row:nth-of-type(1) span:nth-of-type(2){
    font-size: 27px; 
}

.container .box .row:nth-of-type(2) span:nth-of-type(1){
    vertical-align: top;
    font-size: 30px;
    font-weight: bold;
}
.container .box .row:nth-of-type(2) span:nth-of-type(2){
     font-size: 50px;
     font-weight: bold;
}
.container .box .row .fa{
    color: #fff;
}
.container .box .row a{
    position: relative;
    display: inline-block;
    text-decoration: none;  text-transform: uppercase;
    color: #fff; 
    padding: 10px 20px;
    border-radius: 50px;
    margin: 20px 0;
    background: #fff;  color: #262626;
}
    </style>
  </head>

  <body class="login-page">
 
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-2"></div>
            <div class="col-md-4">
                <div class="register-form">
                  <img src="images/logo.png" class="big-logo">
                  <h3 class="text-center "><a href="register-1.php">Register</a></h3>
                  <p class="text-center">As Distributor</p>
                    <button type="button" class="btn ok-button"><a href="register-1.php">OK</a></button>
                     <a href="http://172.16.0.233/max233starlight/index.php" class="home-button">Home</a>
                </div>
               
            </div>
            
            <div class="col-md-4">
                  <div class="register-form">
                  <img src="images/logo.png" class="big-logo">
                  <h3 class="text-center "><a href="register-2.php">Register</a></h3>
                  <p class="text-center">As Perferred Customer</p>
                  <button type="button" class="btn ok-button"><a href="register-2.php">OK</a></button>
                  <a href="index.php" class="home-button">Home</a>
                </div>
           </div>
           
           <div class="col-md-2"></div>
        </div>
    </div>
       
       
       
       
       
      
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
<!-- use this for popup-->

</div>
<!-- use this for popup-->



      <!-- jQuery (necessary for Bootstrap's JavaScript plugins) -->
      <script src="js/jquery-1.11.2.min.js"></script>
      <script src="js/bootstrap.min.js"></script>
      <!-- Include all compiled plugins (below), or include individual files as needed -->
      <script src="js/jquery.animsition.min.js"></script>
      <script src="js/login.js"></script>
      
      <script type="text/javascript">

            $(window).on('load', function() {

                $('#myModal4').modal('show');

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
  </body>
</html>
<?php //} else { header("location:login.php"); } ?>

<?php include "webAssets/common/footer.php" ?>