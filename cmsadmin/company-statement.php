<?php
include("../lib/config.php");
include("pagignation.php");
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
//SmS Send


/*if(isset($_POST['submitss'])){
	 $svv = $_POST['sv'];
	 $useridddd1 =$_POST['useridddd'];
    mysqli_query($GLOBALS['___mysqli_ston'],"update user_registration set user_plan='".$svv."',user_rank_name='Affiliate',designation='Affiliate' where user_id='".$useridddd1."'");
    header("location:manage-order.php?msg=Updated Successfully!");
    exit;
   
}*/

 if($_POST['submits11'])
{

$frm=date('Y-m-d',strtotime($_REQUEST['start_date']));

$til=date('Y-m-d',strtotime($_REQUEST['end_date']));

if($frm!='' && $til!='')
{
    
  $query123="where (payment_date>='$frm' and payment_date<='$til') || (payment_date>='$frm' and payment_date<='$til')";  

}
  //echo $query123; die();
}   

?><!DOCTYPE html>
<html lang="en">
<head>
   <?php include("header.php");?>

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
    <style type="text/css">
   input, select, textarea {
    font-family: 'Source Sans Pro', sans-serif;
    color: #161b17;
    width: 100px;
    height: 42px;
    border-color: #64d3ff;
    font-size: large;
    background-color: #64d3ff;
}
</style>
</head>

<body class="sticky-header">
 



    <section>
        <!-- sidebar left start-->
               <?php include("sidebar.php");?>
        <!-- sidebar left end-->

        <!-- body content start-->
        <div class="body-content" >

            <!-- header section start-->
                    <?php include("top-menu.php");?>

            <!-- header section end-->

            <!-- page head start-->
            <div class="page-head">
                <h3>
                    Dashboard
                </h3>
                 <?php include("top-menu1.php");?>
            <!-- page head end-->

            <!--body wrapper start-->
            <div class="wrapper">
              <div class="row">
                <div class="col-sm-12 text-center">
                 <h3 style="color: red;"> <?php echo urldecode(@$_GET['msg']);?> </h3>                    
                </div>
              </div><br/>
          <!--     <div class="row">
                <div class="col-md-12">
                  <form name="tree" method="post" autocomplete="off">
                    <div class='col-md-4'>
                      <input name="conos" type="text" placeholder="Enter Consignment No.(123456,123456)" class="form-control" value="<?= $rim?>">
                    </div>
                    <div class="col-md-3">
                      <input type="submit" name="consearch" value="Submit" class="btn btn-success">
                    </div>           
                  </form>
                </div>
              </div> -->
              
              <!-- <form name="frm" action="export-all-invoice-orders.php" method="post">-->
            <!--  <form name="frm" action="" method="post">
             <div class="row" style="background:#67848c;padding:12px;">
                    <div class="col-sm-12 text-right">
                      <div class="row">
                          <div class="col-md-3">
                              <input type="text" name="start_date" id="datepicker" class="form-control" autocomplete="off" required>
                          </div>
                         <div class="col-md-3">
                              <input type="text" name="end_date" id="datepicker1" class="form-control" autocomplete="off" required>
                          </div>
                          
                         <div class="col-md-2">
                              <input type="submit" class="btn btn-success" name="submits">
                          </div>
                            <div class="col-md-4">
                                 <a href="export-all-invoice-orders.php?date_r=<?php echo $query123;?>" class="btn btn-success">Export in Excel</a>
                   
                          </div>

                      </div>
                      
                        </div>

                </div><br />
              </form>        -->
              
               <form name="frm" action="" method="post">
             <div class="row" style="background:#67848c;padding:12px;">
                    <div class="col-sm-12 text-right">
                      <div class="row">
                          <div class="col-md-3">
                              <input type="text" name="start_date" id="datepicker" class="form-control" autocomplete="off" required>
                          </div>
                         <div class="col-md-3">
                              <input type="text" name="end_date" id="datepicker1" class="form-control" autocomplete="off" required>
                          </div>
                          
                         <div class="col-md-2">
                              <input type="submit" class="btn btn-success" name="submits">
                          </div>
                            <div class="col-md-4">
                              <!--   <a href="export-all-invoice-orders.php?date_r=<?php echo $query123;?>" class="btn btn-success">Export in Excel</a>-->
                     <!--  <a href="export_total_tds.php" class="btn btn-success">Export all TDS in excel</a> -->
                          </div>

                      </div>
                      
                        </div>

                </div><br />
              </form>        
                      

                  
              
             <!--  <div class="col-sm-12 text-right">
                  <a href="export-all-invoice-orders.php" class="btn btn-success">Export in Excel</a>
                  </div>-->
                  
<!--<div class="col-sm-12 text-right">
     <form name="widget" method="post"  action="">
                                   <div class="search-name" style="float: right; margin-bottom:20px;color:#464646;"> <strong> Search Here</strong> <strong>:</strong>
        <input type="text" name="search" class="input" maxlength="200" value="<?=$search;?>" />
        <input type="submit" name="submit"  value="submit" class="btn btn-success" />
      </div>
      </form> 
</div>-->
                <div class="row">
                    <div class="col-sm-12">
                        <section class="panel">
                            <header class="panel-heading ">
                                Company Statement
                                <span class="tools pull-right">
                                    <a class="fa fa-repeat box-refresh" href="javascript:;"></a>
                                    <a class="t-close fa fa-times" href="javascript:;"></a>
                                </span>
                            </header>
                            <div class="table-responsive">
                                   <!--<form name="widget" method="post"  action="">
                                   <div class="search-name" style="float: right; margin-bottom:20px;"> <strong> Search Here</strong> <strong>:</strong>
        <input type="text" name="search" class="input" maxlength="200" value="<?=$search;?>" />
        <input type="submit" name="submit"  value="submit" class="btn btn-success" />
      </div>
      </form> -->
                           <table border="1px" class="table table-bordered table-hover role" style="background:#FFF; border-color:#000;">
                            <thead>
                            <tr style="text-align:center;">
                                <th style="text-align:center;">
                                    S.No
                                </th>
                                
                                <th style="text-align:center;">
                                  Total Invoice Amount
                                </th>
                                
                                 <th style="text-align:center;">
                                  Total PV
                                </th>
                                
                                 <th style="text-align:center;">
                                  Total BV
                                </th>
                                
                                <th style="text-align:center;">
                                   Total Net Commission
                                </th>
                                
                                <th style="text-align:center;">
                                   Total TDS
                                </th>
                               
                            </tr>
                            </thead>
                            <tbody>
                            <?php 
                              $i=1;
                                 if($_POST['submits']){
                                     
                                     $frm=date('Y-m-d',strtotime($_REQUEST['start_date']));

                                    $til=date('Y-m-d',strtotime($_REQUEST['end_date']));
                                    
                                    if($frm!='' && $til!='')
                                    {
                                        
                                      $query123="where (payment_date>='$frm' and payment_date<='$til')";  
                                      
                                      $query1234="and (payment_date>='$frm' and payment_date<='$til')";  
                                      
                                      $cr_date="and (receive_date>='$frm' and receive_date<='$til')";  
                                    
                                    }
                                     
                                    $amount=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"select sum(net_amount) as tot_amt from amount_detail $query123"));
                                    
                                    $pv=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"select sum(pp) as tot_pv from amount_detail where buy_type='First Buy' $query1234"));
                                    
                                    $bv=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"select sum(pp) as tot_bv from amount_detail where buy_type='Repurchase' $query1234"));
                                
                                    $totall_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total66,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where (ttype='Binary Income' || ttype='Level Income' || ttype='Loality Income' || ttype='Royality Income' || ttype='BIKE FUND' || ttype='CAR FUND' || ttype='HOME FUND' || ttype='Out Performers Income' || ttype='Repurchase Matching Income' || ttype='Repurchase Level Income' || ttype='Delivery Benefit') $cr_date"));
                              }else{
                                   $amount=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"select sum(net_amount) as tot_amt from amount_detail"));
                                    
                                    $pv=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"select sum(pp) as tot_pv from amount_detail where buy_type='First Buy'"));
                                    
                                    $bv=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"select sum(pp) as tot_bv from amount_detail where buy_type='Repurchase'"));
                                
                                    $totall_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total66,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where (ttype='Binary Income' || ttype='Level Income' || ttype='Loality Income' || ttype='Royality Income' || ttype='BIKE FUND' || ttype='CAR FUND' || ttype='HOME FUND' || ttype='Out Performers Income' || ttype='Repurchase Matching Income' || ttype='Repurchase Level Income' || ttype='Delivery Benefit')"));
                              }       
                            ?>
                            <tr style="text-align:center;">
                                <td>
                                    <?php echo $i;?>
                                </td>
                                 
                                 <td>
                                    <?php echo number_format($amount['tot_amt'],2);?>
                                </td>
                                
                                <td>
                                    <?php echo $pv['tot_pv'];?>
                                </td>
                                
                                 <td>
                                    <?php echo $bv['tot_bv'];?>
                                </td>
                                 <td>
                                     <?php echo number_format($totall_earning['total66'],2);?>
                                </td>
                                <td>
                                     <?php echo number_format($totall_earning['tds_charge'],2);?>
                                </td>
                            </tr>
                         
                            </table>
                            </div>
                        </section>
                    </div>

                </div>

            </div>
            <!--body wrapper end-->


            <!--footer section start-->
           <?php include("footer.php");?>
            <!--footer section end-->



        </div>
        <!-- body content end-->
    </section>



<!-- Placed js at the end of the document so the pages load faster -->
<script src="js/jquery-1.10.2.min.js"></script>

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


<script src="https://cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js"></script>

<script src="js/bootstrap-dataTable.js"></script>

<link rel="stylesheet" type="text/css" href="css/jquery.dataTables.css" />
<!--data table init-->
<script src="js/data-table-init.js"></script>
<!--common scripts for all pages-->

<script src="js/scripts.js"></script>


<script type="text/javascript" src="js/jquery-1.10.2.js"></script>
<script type="text/javascript" src="js/jquery-ui-1.10.4.custom.min.js">
</script>
<link rel="stylesheet" type="text/css" 
              href="css/jquery-ui-1.10.4.custom.css" />
<link rel="stylesheet" type="text/css" 
              href="css/jquery-ui-1.10.4.custom.min.css"/>
              
          <script>
  $( function() {
    $( "#datepicker" ).datepicker({"dateFormat": "yy-mm-dd"});
  } );
   $( function() {
    $( "#datepicker1" ).datepicker({"dateFormat": "yy-mm-dd"});
  } );
  </script>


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

</body>
</html>