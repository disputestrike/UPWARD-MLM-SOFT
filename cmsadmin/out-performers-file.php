<?php
include("../lib/config.php");
// manage secure login of user account
if(!isset($_SESSION['token_id'])){
    header("Location:login.php");
    
}else if(isset($_SESSION['token_id'])){
    if($_SESSION['token_id'] != md5($_SESSION['user_id'])){
        header("Location:login.php");
    }else{
        $condition = " where user_id ='".$_SESSION['user_id']."'";
        $args_user = $mxDb->get_information('admin', '*', $condition,true, 'assoc');
    }
}
// store random no for security
$_SESSION['rand'] = mt_rand(1111111,9999999); 
date_default_timezone_set("Africa/Lagos");
$date = date ("Y-m-d H:i:s");

if(isset($_POST['submits'])){
    
    // echo "<pre>";print_r($_POST);die;
    
    $frm=$_REQUEST['from'];
 
    $dfrom=explode("/",$frm);

    $fdate=$dfrom[2]."-".$dfrom[0]."-".$dfrom[1]; 
    
    $date=$fdate;
    
    $curdate=date('Y-m-d');

    if($date>$curdate){
         header("location:out-performers-file.php?msg=Selected date is not correct!");exit();
    }
    
     $user_id=$_POST['userid'];
     $amount=$_POST['amount'];
     
      if($amount < 1){

       header("location:out-performers-file.php?msg=Invalid Amount");exit();
	    exit();
   }
     
     // $date=date("Y-m-d");
      $user_check = mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where (user_id='$user_id' || username='$user_id') and user_rank_name!='Free User'");
      
      $count=mysqli_num_rows($user_check);
      $details=mysqli_fetch_array($user_check);
      $userid=$details['user_id'];
      //echo $userid; die;
      
    if($count==1){
       
        $check=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from credit_debit where receiver_id='$userid' and receive_date='$date' and ttype='Out Performers Income'"));    
    
    if ($check<=0 && ($amount>0 && $amount!='')) {  
       
         $admin = 0;
         $tds = $amount*5/100;
      
         $deduct=$admin+$tds;
         $amount1 = $amount-$deduct;
         $income  = $amount1;
         
          $invoice_no = rand(1000000001,9999999999);
          $urls   = "http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
    
          mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$income) where user_id='".$userid."'");

          mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$userid','$income','0','$admin','$tds','$userid','Admin','$date','Out Performers Income','Out Performers Income','Out Performers Income','Out Performers Income','$invoice_no','Out Performers Income','1','Income Wallet',CURRENT_TIMESTAMP,'$urls')");
    
          header("location:out_performers_income.php?msg=Out Performer Bonus Distributed Successfully!");

     }else{

        header("location:out-performers-file.php?msg=You already genererated bonus on this date for this User!");
    }
   
    }else{

        header("location:out-performers-file.php?msg=User Not Found!");
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
   <?php include("header.php");?>

<script type="text/javascript" src="ckeditor/ckeditor.js"></script>
    <!--easy pie chart-->
    <link href="css/jquery.easy-pie-chart.css" rel="stylesheet" type="text/css" media="screen" />

    <!--vector maps -->
    <link rel="stylesheet" href="css/jquery-jvectormap-1.1.1.css">

    <!--right slidebar-->
    <link href="css/slidebars.css" rel="stylesheet">

    <!--switchery-->
    <link href="css/switchery.min.css" rel="stylesheet" type="text/css" media="screen" />

    <!--jquery-ui-->
    <link href="css/jquery-ui-1.10.1.custom.min.css" rel="stylesheet" />

    <!--iCheck-->
    <link href="css/all.css" rel="stylesheet">

    <link href="css/owl.carousel.css" rel="stylesheet">


    <!--common style-->
    <link href="css/style.css" rel="stylesheet">
    <link href="css/style-responsive.css" rel="stylesheet">

    <!-- HTML5 shim and Respond.js IE8 support of HTML5 elements and media queries -->
    <!--[if lt IE 9]>
    <script src="js/html5shiv.js"></script>
    <script src="js/respond.min.js"></script>
    <![endif]-->
    <script src="http://ajax.googleapis.com/ajax/libs/jquery/2.1.0/jquery.min.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.4.1/jquery.min.js"></script>
    <script type="text/javascript">
    $(document).ready(function() {
    $("#puc").blur(function (e) {
    $(this).val($(this).val().replace(/\s/g, ''));
    var product4=$("#puc").val();
    if(product4.length < 1){$("#checkotp").html('');return;}
    if(product4.length >= 1){
    $("#checkotp").html('<img src="images/preloader.gif" />');
    $.post('check_product.php', {'product4':product4}, function(data) {
    var obj = jQuery.parseJSON(data);
    $("#checkotp").html(obj.product_name);
    $("#qty").val(obj.qty);
    });
    }
    }); 
    });



      $(document).ready(function() {
    $("#username").keyup(function (e) {
    //removes spaces from username
    $(this).val($(this).val().replace(/\s/g, ''));
    var username = $(this).val();
    if(username.length < 1){$("#checkuser").html('');return;}
    if(username.length >= 1){
    $("#checkuser").html('<img src="../dashboard/images/preloader.gif" />');
    $.post('user_check.php', {'username':username}, function(data) {
      
      $("#checkuser").html(data);
        
    });
    }
    }); 
    });


    </script>
    
 

</head>

<body class="sticky-header">
    <section>
        <!-- sidebar left start-->
        <?php include("sidebar.php");?>
        <!-- sidebar left end-->

        <!-- body content start-->
        <div class="body-content" style="min-height: 1000px;">
            <!-- header section start-->
            <?php include("top-menu.php");?>
            <!-- header section end-->

            <!-- page head start-->
            <div class="page-head">
                <h3 class="m-b-less">
                   Dashboard
                </h3>
                <!--<span class="sub-title">Welcome to Static Table</span>-->
                 <?php include("top-menu1.php");?>
                <!-- page head end-->

                <!--body wrapper start-->
                <div class="wrapper">
                    <div class="col-sm-6 text-right">
                        <!--<a href="javascript: window.history.go(-1)" class="btn btn-success">Back</a>-->
                        
                    </div>
                  
                </div><br />
                <div class="row">
                    <div class="col-lg-8" >
                        <section class="panel" style="margin-left: 220px;">
                            <header class="panel-heading">
                            Generate Out Performers Bonus
                            <span style="float:right;color:red;"><?php echo @$_GET['msg'];?></span>
                            </header>
                            
                            <div class="panel-body">
                                <form class="form-horizontal" role="form" method="post" action=" ">
                                    
                                    <div class="form-group">
                                        <label for="inputEmail1" class="control-label">Select Date</label>
                                        <input name="from" value="" placeholder="Start Date" id="bdate" type="text" class="form-control" autocomplete="off" required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="inputEmail1" class="control-label">Enter User Id/ Username</label>
                                        <input type="text" name="userid" class="form-control" placeholder="Enter  User id / Username" id="username" required>
                                        <span id="checkuser"></span> 
                                    </div>
                                   
                                     <div class="form-group">
                                        <label for="inputEmail1" class="control-label">Enter Amount</label>
                                            <input type="text" name="amount" class="form-control" placeholder="Enter Bouns Amount" required>
                                    </div>
                                    
                                     <div class="form-group">
                                        <label for="inputEmail1" class="control-label">Remark</label>
                                        <textarea name="description" id="editor2" class="form-control" required></textarea>
                                       
                                    </div>
                                    
                                       
                                    <div class="form-group">
                                        <div class="col-lg-offset-2 col-lg-10">
                                            <input type="submit" class="btn btn-primary" id="checkBtn" name="submits" value="Submit">
                                        </div>
                                    </div>
                                    </div>
                                </form>
                            </div>
                        </section>
                    </div>
                </div>
            </div>
            <!--body wrapper end-->
            <script type="text/javascript">
                         // Replace the <textarea id="editor1"> with a CKEditor
                        // instance, using default configuration.
                        CKEDITOR.replace( 'editor2',
                         {
                              filebrowserBrowseUrl : '<?php echo SITE_URL; ?>cmsadmin/ckeditor/ckfinder/ckfinder.html',
                              filebrowserImageBrowseUrl : '<?php echo SITE_URL; ?>cmsadmin/ckeditor/ckfinder/ckfinder.html?type=Images',
                              filebrowserFlashBrowseUrl : '<?php echo SITE_URL; ?>cmsadmin/ckeditor/ckfinder/ckfinder.html?type=Flash',
                              filebrowserUploadUrl : '<?php echo SITE_URL; ?>cmsadmin/ckeditor/ckfinder/core/connector/php/connector.php?command=QuickUpload&type=Files',
                              filebrowserImageUploadUrl : '<?php echo SITE_URL; ?>cmsadmin/ckeditor/ckfinder/core/connector/php/connector.php?command=QuickUpload&type=Images',
                              filebrowserFlashUploadUrl : '<?php echo SITE_URL; ?>cmsadmin/ckeditor/ckfinder/core/connector/php/connector.php?command=QuickUpload&type=Flash',
                              filebrowserWindowWidth : '1000',
                              filebrowserWindowHeight : '700'
                         });
            </script>
            <!--footer section start-->
            <?php include("footer.php");?>
            <!--footer section end-->
        </div>
        <!-- body content end-->
    </section>

<!-- Placed js at the end of the document so the pages load faster -->
<script src="js/jquery-1.10.2.min.js"></script>
<script src="//code.jquery.com/jquery-1.11.3.min.js"></script> 
<!--jquery-ui-->
<script src="js/jquery-ui-1.10.1.custom.min.js" type="text/javascript"></script>

<script src="js/jquery-migrate.js"></script>
<script src="js/bootstrap.min.js"></script>
<script src="js/modernizr.min.js"></script>

<!--Nice Scroll-->
<script src="js/jquery.nicescroll.js" type="text/javascript"></script>

<!--right slidebar-->
<script src="js/slidebars.min.js"></script>

<!--switchery-->
<script src="js/switchery.min.js"></script>
<script src="js/switchery-init.js"></script>

<!--flot chart -->
<script src="js/jquery.flot.js"></script>
<script src="js/flot-spline.js"></script>
<script src="js/jquery.flot.resize.js"></script>
<script src="js/jquery.flot.tooltip.min.js"></script>
<script src="js/jquery.flot.pie.js"></script>
<script src="js/jquery.flot.selection.js"></script>
<script src="js/jquery.flot.stack.js"></script>
<script src="js/jquery.flot.crosshair.js"></script>


<!--earning chart init-->
<script src="js/earning-chart-init.js"></script>


<!--Sparkline Chart-->
<script src="js/jquery.sparkline.js"></script>
<script src="js/sparkline-init.js"></script>

<!--easy pie chart-->
<script src="js/jquery.easy-pie-chart.js"></script>
<script src="js/easy-pie-chart.js"></script>


<!--vectormap-->
<script src="js/jquery-jvectormap-1.2.2.min.js"></script>
<script src="js/jquery-jvectormap-world-mill-en.js"></script>
<script src="js/dashboard-vmap-init.js"></script>

<!--Icheck-->
<script src="js/icheck.min.js"></script>
<script src="js/todo-init.js"></script>

<!--jquery countTo-->
<script src="js/jquery.countTo.js"  type="text/javascript"></script>

<!--owl carousel-->
<script src="js/owl.carousel.js"></script>

<!--Data Table-->
<script src="js/jquery.dataTables.min.js"></script>
<script src="js/dataTables.tableTools.min.js"></script>
<script src="js/bootstrap-dataTable.js"></script>
<script src="js/dataTables.colVis.min.js"></script>
<script src="js/dataTables.responsive.min.js"></script>
<script src="js/dataTables.scroller.min.js"></script>
<link rel="stylesheet" type="text/css" href="css/jquery.dataTables.css" />
<!--data table init-->
<script src="js/data-table-init.js"></script>

<!--common scripts for all pages-->

<script src="js/scripts.js"></script>

<script type="text/javascript">
    $(document).ready(function() {
        //countTo
        $('.timer').countTo();
        //owl carousel
        $("#news-feed").owlCarousel({
            navigation : true,
            slideSpeed : 300,
            paginationSpeed : 400,
            singleItem : true,
            autoPlay:true
        });
    });

    $(window).on("resize",function(){
        var owl = $("#news-feed").data("owlCarousel");
        owl.reinit();
    });

</script>


<script type="text/javascript">
function subCategory(cat_id){
  var cat_id = cat_id;
  $.ajax({
    type: "GET",
    url: "eshop-get-subcategory.php",
    data: "cat_id="+cat_id, 
    cache: false,
    success: function(data){
        //alert(data);
      $("#sub_category").html(data);
    }
  });
}

</script>

<script type="text/javascript" src="js/jquery-1.10.2.js"></script>
<script type="text/javascript" src="js/jquery-ui-1.10.4.custom.min.js">
</script>
<link rel="stylesheet" type="text/css" 
              href="css/jquery-ui-1.10.4.custom.css" />
<link rel="stylesheet" type="text/css" 
              href="css/jquery-ui-1.10.4.custom.min.css"/>

       
  <script type="text/javascript">
       $(document).ready(function(){
        $("#bdate").datepicker({
            changeMonth:true,
        changeYear:true
        });
  });
       </script>

       <script type="text/javascript">
       $(document).ready(function(){
        $("#bdate1").datepicker({
            changeMonth:true,
        changeYear:true
        });
  });
       </script>

</body>
</html>