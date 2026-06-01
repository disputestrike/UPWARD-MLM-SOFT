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

?>
<?php
if(isset($_POST['submits']))
{
     
$frm=date('Y-m-d',strtotime($_POST['from']));
$til=date('Y-m-d',strtotime($_POST['to']));

if($_POST['from']!='' && $_POST['to']!='')
  {
  	
    $query123 =" where purchase_date BETWEEN '$frm' AND '$til' ";
   
  }
  else
  {
    $query123="";
  }
	 
 
} 

?>

<!DOCTYPE html>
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

                     <h4 style="color:red;"><?php echo urldecode(@$_GET['msg']);?></h4>  

                    </div>

                </div><br />

                <div class="row">
                    <div class="col-sm-12">
                              <form name="tree" method="post">

                              <div class="col-sm-2">
                              <input name="from" value="<?php echo $frm;?>"  placeholder="MM/DD/Yr" id="bdate" type="text" class="form-control" autocomplete="off">
                              </div>
                              <div class="col-sm-2">
                              <input  placeholder="MM/DD/Yr" name="to" value="<?php echo $til;?>" id="bdate1" type="text" class="form-control" autocomplete="off">
                              </div>
                              <div class="col-sm-1">
                              <input type="submit" name="submits" value="Submit" class="btn btn-success">         
                              </div>
                              </form>
                            </div></div>
                    <div class="col-sm-12">
                        <section class="panel">
                            <header class="panel-heading ">
                                 Manage Order List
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
                                    Purchaser
                                </th>
                                  <th style="text-align:center;">
                                    Member Name
                                </th>
                               
                                                           
                                 <th style="text-align:center;">
                                   Amount
                                </th>
                                 <th style="text-align:center;">
                                   Invoice
                                </th>
                                 <th style="text-align:center;">
                                   Date
                                </th>
                               <!--  <th style="text-align:center;">
                                   Paid Status
                                </th>-->
                                <th style="text-align:center;">
                                   View Invoice
                                </th>
                                <!-- <th style="text-align:center;">
                                   Action
                                </th>-->
                                 <th style="text-align:center;">
                                   Status
                                </th>

                                
                                
                            </tr>
                            </thead>
                            <tbody>
                            <?php 
                                  $i=1;
                                //  $invoicess = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],"SELECT * FROM purchase_detail"));
                                  $data=mysqli_query($GLOBALS["___mysqli_ston"],"select * from eshop_purchase_detail where status='0'");
                                  while($data1=mysqli_fetch_array($data))
                                    { 
                                        
                                       
                                   $user =  mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],"select * from user_registration where user_id='".$data1['user_id']."' "));
                                    ?>
                            <tr style="text-align:center;">
                                <td>
                                    <?php echo $i;?>
                                </td>
                                <td>
                                    <?php echo $data1['user_id'];?>
                                </td>
                                 <td>
                                    <?php echo $user['first_name']." ".$user['last_name'];?>
                                </td>
                               
                                 
                                 <td>
                                    <?php echo $data1['net_price'];?>
                                </td>
                                 <td>
                                    <?php echo $data1['invoice_no'];?>
                                </td>
                                 <td>
                                    <?php echo $data1['ts'];?>
                                </td>
                               <!--  <td>
                                    <?php //if($data1['status']==0) echo "Paid"; else echo "Pending";?>
                                </td>-->
                                
                              <td>
                                 <!--<a href="invoice_details123?id=<?php echo $data1['am_id'];?>&invoice_no=<?php echo $data1['invoice_no'];?>"><?php echo $data1['invoice_no'];?></a>-->
                              <!-- <a href="invoice_details123.php?id=<?php echo $data1['pd_id'];?>&invoice_no=<?php echo $data1['invoice_no'];?>">View</a>-->
                               <a href="invoice_details123.php?invoice_no=<?php echo $data1['invoice_no'];?>">View</a>
                                 </td>
                            <!--   <td>
                                    
                                  <select onchange="window.location.href = this.value" name="select">
       <option value="update-delivery-status.php?id=<?php echo $data1['pd_id'];?>&invoice_no=<?php echo $data1['invoice_no'];?>&status=0"  <?php if($data1['status']=='0' && $data1['status']!=''){ echo "selected";}?>>Pending</option>
      <option value="update-delivery-status.php?id=<?php echo $data1['pd_id'];?>&invoice_no=<?php echo $data1['invoice_no'];?>&status=1"  <?php if($data1['status']=='1' && $data1['status']!=''){ echo "selected";}?>>Dispatched</option>
       <option value="update-delivery-status.php?id=<?php echo $data1['pd_id'];?>&invoice_no=<?php echo $data1['invoice_no'];?>&status=2" <?php if($data1['status']=='2'){ echo "selected";}?>>Delivered</option>
   
  </select>
                                </td>-->
                                <?php if($data1['status']=='0'){
                                     $statuss = "Pending";
                                    }
                                    if($data1['status']=='1'){
                                     $statuss = "Dispatched";
                                    }
                                    if($data1['status']=='2'){
                                     $statuss = "Delivered";
                                    }
                                     if($data1['status']=='3'){
                                     $statuss = "Cancel";
                                    }
                                    
                                    
                                ?>
                                 <td>
                                    <?php echo $statuss;?>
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
 <link rel="stylesheet" href="//code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">
   <link rel="stylesheet" href="/resources/demos/style.css">
  
  <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>
    <script>
  $( function() {
    $( "#bdate" ).datepicker();
  } );
  </script>
    <script>
  $( function() {
    $( "#bdate1" ).datepicker();
  } );
  </script>
</body>
</html>