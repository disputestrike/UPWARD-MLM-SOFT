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

?><!DOCTYPE html>
<html lang="en">
<head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">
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
                <div class="col-sm-12 text-right">
               
                
            </div>

                </div><br />
            <div class="row">

                    <div class="col-sm-12 text-right">

                       <?php echo urldecode(@$_GET['msg']);?>

                    </div>

                </div><br />

                <div class="row">
                    <div class="col-sm-12">
                        <section class="panel">
                            <header class="panel-heading ">
                                 Franchise Fund Request Report
                                <span class="tools pull-right">
                                    <a class="fa fa-repeat box-refresh" href="javascript:;"></a>
                                    <a class="t-close fa fa-times" href="javascript:;"></a>
                                </span>
                            </header>
                            <div class="table-responsive">
                            <table class="table responsive-data-table table-responsive data-table">
                            <thead>
                            <tr style="text-align:center;">
                                <th style="text-align:center;">
                                    S.No
                                </th>
                               <th style="text-align:center;">
                                    User ID
                                </th>
                                 <th style="text-align:center;">
                                 Username
                                </th>                    
                                 <th style="text-align:center;">
                                   Full Name
                                </th>
                                 <th style="text-align:center;">
                                  Mobile No.
                                </th>
                                <th style="text-align:center;">
                                 Account Name
                                </th>
                               
                               
                              
                             <th style="text-align:center;">
                               Payment Method
                            </th>
                              <th style="text-align:center;">
                             Amount
                            </th>
                            <th style="text-align:center;">
                              Payment Proof Image
                            </th>
                            <th style="text-align:center;">
                                Date
                            </th>
                             <th style="text-align:center;">
                                Action
                            </th>
                            
                            </tr>
                            </thead>
                            <tbody>
                            <?php 
                                  $i=1;
                                  
                                  $data=mysqli_query($GLOBALS["___mysqli_ston"],"select * from franchise_paymentproof where status='0'");
                                  while($data1=mysqli_fetch_array($data))
                                    {
                                    $user=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],"select * from poc_registration where user_id='".$data1['user_id']."'"));

                                    ?>
                            <tr style="text-align:center;">
                                <td>
                                    <?php echo $i;?>
                                </td>
                                <td>
                                    <?php echo $data1['user_id'];?>
                                </td>
                                <td><?php echo $user['username'];?></td>
                                <td>
                                    <?php echo $user['first_name']." ".$user['last_name'];?>
                                </td>
                                <td><?php echo $user['telephone'];?></td>
                               
                                <td>
                                    <?php echo $data1['acc_name'];?>
                                </td>
                               
                               
                                <td>
                                    <?php echo $data1['ac_no'];?>
                                </td>
                                
                                <td>
                                    <?php echo $data1['amount'];?>
                                </td>
                                 <td>
                                   <a href="../franchisepanel/paymentproof/<?php echo $data1['bank_recipt_proof'];?>" target="_blank">View</a>
                                </td>
                                 <td>
                                    <?php echo $data1['datee'];?>
                                </td>
                              <td>
                                  <select onchange="window.location.href = this.value" name="select">
                                         <option value="update-payment-report.php?user=<?php echo $data1['id'];?>&userid=<?php echo $data1['user_id'];?>&status=0" <?php if($data1['status']=='0'){ echo "selected";}?>>Pending</option>
                                         <option value="update-payment-report.php?user=<?php echo $data1['id'];?>&userid=<?php echo $data1['user_id'];?>&amt=<?php echo $data1['amount'];?>&rann=<?php echo $data1['transaction_number'];?>&status=1" <?php if($data1['status']=='1'){ echo "selected";}?>>Approved</option>
                                         <option value="update-payment-report.php?user=<?php echo $data1['id'];?>&userid=<?php echo $data1['user_id'];?>&status=2" <?php if($data1['status']=='2'){ echo "selected";}?>>Cencel</option>
                                </select>
                            </td>
                               
                                                              
                            </tr>
                            <?php $i++;} ?>
                            
                      
                            </tbody>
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

<!--Data Table-->
<script src="https://cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js"></script>

<script src="js/bootstrap-dataTable.js"></script>

<link rel="stylesheet" type="text/css" href="css/jquery.dataTables.css" />


<!--<script src="https://cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js"></script>-->

<!--<script src="js/bootstrap-dataTable.js"></script>-->

<!--<link rel="stylesheet" type="text/css" href="css/jquery.dataTables.css" />-->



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