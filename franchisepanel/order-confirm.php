<?php include("header.php");


 $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];



if(isset($_POST['send'])){
    
    $date=date('Y-m-d');
    $amid=$_POST['id'];
    $invoiceno=$_POST['inv'];
    
    $otp_generate=rand(100000,999999);

    if (!empty($amid) && !empty($invoiceno)){

        $updel=mysqli_query($GLOBALS['___mysqli_ston'],"UPDATE amount_detail SET seder_otp='".$otp_generate."' WHERE am_id='".$amid."'"); 
        
        $_SESSION['flash_msg']='Otp send to Your Number';
        $_SESSION['otp']=$otp_generate;

        header('Location:'.$urls);

        
       // header('location:order-confirm.php?msg=Submitted Successfully..');

        exit;
    }
}


if(isset($_POST['resend'])){
    
    $date=date('Y-m-d');
    $amid=$_POST['id'];
    $invoiceno=$_POST['inv'];
    
    $otp_generate=rand(100000,999999);

    if (!empty($amid) && !empty($invoiceno)){

        $updel=mysqli_query($GLOBALS['___mysqli_ston'],"UPDATE amount_detail SET seder_otp='".$otp_generate."' WHERE am_id='".$amid."'"); 
        
        $_SESSION['flash_msg']='Otp Resend to Your Number';
        $_SESSION['otp']=$otp_generate;

        header('Location:'.$urls);

        
       // header('location:order-confirm.php?msg=Submitted Successfully..');

        exit;
    }
}


 
if(isset($_POST['verify'])){

    $date=date('Y-m-d');
    $amid=$_POST['id'];
    $invoiceno=$_POST['inv'];

    $otp_verify=$_POST['otp_verify'];

   // $otp=$_SESSION['otp'];


    $up=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM amount_detail WHERE am_id='".$amid."'")); 

    $otp=$up['seder_otp'];

   if($otp_verify==$otp){

   $url1="update-status.php?id=$amid&inv=$invoiceno&status=1";

 // die;
        header('location:'.$url1);
        exit;
    }else{
        $_SESSION['flash_msg']='Enter Wrong Otp Please Try Again...';
        header('Location:'.$urls);
    }
}

?>
<!DOCTYPE html>
<html lang="en">
  <head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <?php include("title.php");?>

     <!-- Bootstrap -->
    <link href="css/bootstrap.min.css" rel="stylesheet">

    <!-- Fonts -->
    <link href='http://fonts.googleapis.com/css?family=Ubuntu:300,400,700' rel='stylesheet' type='text/css'>

    <link href="css/epoch.min.css" rel="stylesheet" type="text/css">
    <link href="css/style.css" rel="stylesheet" type="text/css">

  
  </head>

  <body class="">
    <div class="animsition">  
    
   
      <!-- - - - - - - - - - - - - -->
      <!-- start of SIDEBAR        -->
      <!-- - - - - - - - - - - - - -->
   <?php include("sidebar.php");?>
      <!-- - - - - - - - - - - - - -->
      <!-- end of SIDEBAR          -->
      <!-- - - - - - - - - - - - - -->


      <main id="playground">

        
        <!-- - - - - - - - - - - - - -->
        <!-- start of TOP NAVIGATION -->
        <!-- - - - - - - - - - - - - -->
   
      <?php include("top.php");?>
        <!-- - - - - - - - - - - - - -->
        <!-- end of TOP NAVIGATION   -->
        <!-- - - - - - - - - - - - - -->


        <!-- PAGE TITLE -->
        <section id="page-title" class="row">

          <div class="col-md-8">
            <h1>Confirm Order</h1>
            <p><div align="center" style="color:#900;font-weight:bold;"><?php echo @$_GET['msg'];?></div></p>
          </div>

        </section> <!-- / PAGE TITLE -->

        <div class="container-fluid">
          <div class="row">
       
            <div class="col-md-6" style="float:none; margin-left:auto; margin-right:auto;">

           <form method="post" action="<?= $urls; ?>" enctype="multipart/form-data">
              <section class="panel">

                <header class="panel-heading">
                  <h3 class="panel-title">Confirm Order</h3>
                </header>

                <p><div align="center" style="color:#53a6a6;font-weight:bold;"><?php echo @$_SESSION['flash_msg'];?></div></p>
                <p><div align="center" style="color:#900;font-weight:bold;"><?php echo @$_SESSION['otp'];?></div></p>

                <header class="panel-heading">

                    <?php $data=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from poc_registration where user_id='$userid'"));?>

                 <br/> <h3 class="panel-title">User ID : <strong><?php  echo $data['user_id'];?></strong> </h3><br/>
                <br/> <h3 class="panel-title">Contact Number : <strong><?php  echo $data['telephone'];?></strong> </h3>




            </header>
                <div class="panel-body">
<input name="id" type="hidden" value="<?= $_GET['id']; ?>" required/>
            
            <input type="hidden" name="inv" required value="<?= $_GET['inv']; ?>">


                  <div class="form-group">
                      <label for="exampleInputAddress">OTP</label>
                      <div class="input-group">
                        <span class="input-group-addon"></span>
                        <input type="number" name="otp_verify" value="" class="form-control" >
                      </div>
                    </div>
                    
                    
             <div class="row">
                <div class="col-md-12">
                  <div class="panel">
                        <div class="panel-body">
                          
                          <input type="submit" name="verify" value="Verify" class="btn btn-primary">
                            
                        <?php if($_SESSION['otp']==''){ ?>
                          <input type="submit" name="send" value="Send" class="btn btn-info">
                      <?php }else{ ?>
                              <input type="submit" name="resend" value="Resend" class="btn btn-warning">
                     <?php  } ?>
                        

                       </div>
                  </div>
                </div>
            </div>



              </section>

</form>

            </div> <!-- / col-md-6 -->

          

          </div> <!-- / row -->

         

        </div> <!-- / container-fluid -->


<?php include("footer.php");?>

    </main> <!-- /playground -->


    <!-- - - - - - - - - - - - - -->
    <!-- start of NOTIFICATIONS  -->
    <!-- - - - - - - - - - - - - -->
 <?php include("rightside-panel.php");?>
    <!-- - - - - - - - - - - - - -->
    <!-- start of NOTIFICATIONS  -->
    <!-- - - - - - - - - - - - - -->

    <div class="scroll-top">
      <i class="ti-angle-up"></i>
    </div>
  </div> <!-- /animsition -->

  <!-- jQuery (necessary for Bootstrap's JavaScript plugins) -->
  <script src="js/raphael-min.js"></script>
  <script src="js/jquery-1.11.2.min.js"></script>
  <script src="js/jquery-ui.min.js"></script>
  <script src="js/bootstrap.min.js"></script>
  <!-- Include all compiled plugins (below), or include individual files as needed -->
  <script src="js/jquery.animsition.min.js"></script>
  <script src="js/d3.min.js"></script>
  <script src="js/epoch.min.js"></script>

  <script src="js/includes.js"></script>
  <script src="js/sugarrush.js"></script>

  <script type="text/javascript">
    $(document).ready(function() {
    $("#userid").blur(function (e) {
    $(this).val($(this).val().replace(/\s/g, ''));
    var userid = $(this).val();
    if(userid.length < 1){$("#checksponser").html('');return;}
    if(userid.length >= 1){
    
    $.post('regis7.php', {'userid':userid}, function(data) {
    $("#checksponser").html(data);
    });
    }
    }); 
    });
  </script>
  
  <script>
  $("#account_number").on('change', function() {
  const paymentType = this.value;

  if (paymentType == 'CASH') {
    $("#transaction_nu").prop('required', false);
    $("#uttr").hide("fast");
    $("#brcode").show("fast");
    $("#branch_name").prop('required', true);
  } else {
    $("#uttr").show("fast");  
    $("#transaction_nu").prop('required', true);
    $("#brcode").hide("fast");
    $("#branch_name").prop('required', false);
  }
});

  </script>
  
  
<?php 

// unset($_SESSION['otp']);
// unset($_SESSION['flash_msg']);
?>
  </body>
</html>