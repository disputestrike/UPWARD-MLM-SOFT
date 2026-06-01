<?php
include("../lib/config.php");
// manage secure login of user account
if(!isset($_SESSION['token_id'])){
  header("Location:login.php");
}
else if(isset($_SESSION['token_id'])){
  if($_SESSION['token_id'] != md5($_SESSION['user_id'])){
    header("Location:login.php");
  }
  
  else{
  
    $condition = " where user_id ='".$_SESSION['user_id']."'";
    $args_user = $mxDb->get_information('admin', '*', $condition,true, 'assoc');
  }
}
// store random no for security
$_SESSION['rand'] = mt_rand(1111111,9999999); 

  
date_default_timezone_set("Africa/Lagos");
$date = date ("Y-m-d H:i:s");

if(isset($_POST['submits']))
{


 
$product1=$_POST['product1'];
$product2=$_POST['product2'];
$puc=$_POST['puc'];
   
 $data2=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `poc_product` where product_id='$product1' and puc='$puc'"));
 if ($data2>0) {
  header("location:all_product_list.php?puc=$puc&msg1=Product Already Exists !!");
  exit;
 }


$product=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `eshop_products` where product_id='$product1'")); 
$product['qty'];   
/*if ($product['qty']<$product2) {
 header("location:all_product_list.php?puc=$puc&msg=Stock Not Available !");
 exit;
}*/

$product_price=$product['price'];

$qntchk=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],"SELECT * FROM poc_e_wallet WHERE user_id='".$puc."'"));
  $pre_amount=$qntchk['amount'];
  $new_amount=($qntchk['amount']+($product_price*$product2));

   $wallet = 'POC_E_WALLET';
 $ttype = 'Product Quantity Price';
 $rand=rand(100000000000,999999999999);
 $admin_c='0';
 $r_date=date('Y-m-d');
$urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
$s_id="Admin";

//$q7=mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO poc_credit_debit(transaction_no,user_id,credit_amt,debit_amt,admin_charge,receiver_id,sender_id,receive_date,ttype,TranDescription,Cause,Remark,invoice_no,product_name,status,ewallet_used_by,current_url) VALUES($rand,'".$puc."','".$c_amount."','".$admin_c."','".$admin_c."','".$puc."','".$s_id."','".$r_date."','".$ttype."','".$ttype."','".$ttype."','".$ttype."','".$rand."','".$ttype."','".$admin_c."','".$wallet."','".$urls."')");

  //$q8=mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE poc_e_wallet SET amount='".$new_amount."' WHERE user_id='".$puc."'");

mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `poc_product` (`id`, `product_id`, `qty`, `puc` , `type`) VALUES (NULL, '$product1', '$product2', '$puc', 'Fresh')");

//mysqli_query($GLOBALS["___mysqli_ston"], "update eshop_products set qty=(qty-$product2) where product_id='$product1'");

 mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `puc_added_product` (`id`,`puc`, `product_id`, `qty`,  `date`,  `product_type`) VALUES (NULL, '$puc', '$product1', '$product2', '".date('Y-m-d')."','Fresh')");


header("location:all_product_list.php?puc=$puc&msg=Product Added Successfully !");
}


?>
<!DOCTYPE html>
<html lang="en">
<head>
   <?php include("header.php");?>

<script type="text/javascript" src="<?php echo SITE_URL; ?>cmsadmin/ckeditor/ckeditor.js"></script>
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
                        <a href="javascript: window.history.go(-1)" class="btn btn-success">Back</a>
                        
                    </div>

                </div><br />
            <div class="row">
                <div class="col-lg-12">
                    <section class="panel">
                        <header class="panel-heading">
                           Add Product<span style="float:right;color:red;"><?php echo @$_GET['msg'];?></span>
                        </header>
                        
                       
                        <div class="panel-body">
                            <form class="form-horizontal" role="form" method="post" enctype="multipart/form-data">






                             <div class="form-group">
                                    <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Select Product </label>
                                    <div class="col-lg-10">
                                              <select name="product1" class="form-control" id="category" onChange="subCategory(this.value)" required="">
                                                <option value="">select product</option>
                                    <?php $action=mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_products where status=0");
                                        while($data=mysqli_fetch_array($action)) {

                               $data3=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT *  FROM `poc_product` where puc='".$_GET['puc']."' and product_id='".$data['product_id']."'"));
                                          if ($data3<=0) {
                                         
                                       ?>

                                       <option value="<?php echo $data['product_id'];?>"><?php echo $data['product_name'];?></option>
                                       <?php }   }?>
                                       </select>
                                    </div>
                                </div>
                               
                                 <input type="hidden" name="puc" class="form-control"  value="<?php echo $_GET['puc'];?>" >
                                
                            
                                 <div class="form-group">
                                    <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product Quantity</label>
                                    <div class="col-lg-10">
                                        <input type="text" name="product2" class="form-control" placeholder="Enter Product Quantity" required value="" >
                                       
                                    </div>
                                </div>
                                 <div class="form-group">
                                    <div class="col-lg-offset-2 col-lg-10">
                                        <input type="submit" class="btn btn-primary" name="submits" value="Submit">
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
  /*function subCategory(cat_id)
  { alert("dfhj");
    //var cat_id=$('#category').val();
    //$('#sub-category').empty();
    $.get('get_subcategory.php',{'cat_id':cat_id},function(data){

    $("#sub_category").html(data);
}
});
}*/

function subCategory(cat_id){
  var cat_id = cat_id;
  $.ajax({
    type: "GET",
    url: "get_subcategory.php",
    data: "cat_id="+cat_id, 
    cache: false,
    success: function(data){
      $("#sub_category").html(data);
    }
  });
}
</script>
</body>
</html>