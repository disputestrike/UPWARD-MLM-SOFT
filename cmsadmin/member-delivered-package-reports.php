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

if($_POST[submits])
{

//$page_flag=0;

$frm=$_REQUEST['from'];
$til=$_REQUEST['to'];

$dfrom=explode("/",$frm);

$fdate=$dfrom[2]."-".$dfrom[0]."-".$dfrom[1]; 

$dednd=explode("/",$til);
$edate=$dednd[2]."-".$dednd[0]."-".$dednd[1];



$username=$_REQUEST['id'];  



  if($username!='')
  {
    
  $query123=" and user_id='$username'";  
    
  }
  
if($frm!='' && $til!='')
{
$query123="and date>='$fdate' and   date<='$edate' ";  
  
  
}
  //$query123=" and p_date>='$date1' and   p_date<='$date2' ";  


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

     <script>
function coderHakan()
{
var sayfa = window.open('','','width=500,height=500');
sayfa.document.open("text/html");
sayfa.document.write(document.getElementById('printArea').innerHTML);
sayfa.document.close();
sayfa.print();
}
</script>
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

                        <a href="export_member_package_report.php" class="btn btn-success">Export in excel</a>

                    </div>

                </div><br />

                <div class="row">
                    <div class="col-sm-12">
                        <section class="panel">
                            <header class="panel-heading ">
                                   Member Package Report

    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;

                                 <h5>SEARCHING.....</h5>
        <form name="tree" method="post" action="">
<input name="id" value="" type="text" placeholder="Enter User Id">&nbsp;&nbsp;
<input name="from" value=""  placeholder="Enter Start Date" id="bdate" type="text">&nbsp;&nbsp;
<input  placeholder="Enter End Date" name="to" value="" id="bdate1" type="text">&nbsp;&nbsp;
<input type="submit" name="submits" value="Submit" class="btn btn-success">           
</form>
                                <span class="tools pull-right">
                                    <a class="fa fa-repeat box-refresh" href="javascript:;"></a>
                                    <a class="t-close fa fa-times" href="javascript:;"></a>
                                </span>
                            </header>
                            
                             <?php if($_GET['msg']!=''){ ?>
                                <div class="row">
                                    <div class="col-xs-12 col-xs-12"><span style="float:right;color:red;"><?php echo $_GET['pro_name'].' '.$_GET['msg'];?></span></div>
                                </div>  
                                <?php     }?>

               </br>
     <!--<tr>
    <td width="3%" align="right">&nbsp;</td>
    <td width="94%" align="right"><img src="images/document-print.png" width="32" height="32" onClick="coderHakan()" /></td>
    <td width="3%" align="right">&nbsp;</td>
    </tr>-->
    <div class="total_invoice"  id="printArea">


                            <div class="table-responsive">
                            <table class="table responsive-data-table table-responsive data-table">
                            <thead>
                            <tr style="text-align:center;">
                                <th style="text-align:center;">
                                    S.No
                                </th>
                                <th style="text-align:center;">
                                    Userid
                                </th>
                                <th style="text-align:center;">
                                    Username
                                </th>
                                <th style="text-align:center;">
                                    Member Name
                                </th>
                            
                                 <th style="text-align:center;">
                               Package Name
                                </th>
                                
                                <th style="text-align:center;">
                               Package PV
                                </th>
                          
                                <th style="text-align:center;">
                                    Purchase Date
                                </th>
                                 <th style="text-align:center;">
                                   Payment Mode
                                </th>
                                   <th style="text-align:center;">
                                    View Invoice
                                </th>
                                <!--  <th style="text-align:center;">
                                    Expire Date
                                </th> -->
                                    <!-- <th style="text-align:center;">
                                    Manage Address
                                </th>
                                     <th style="text-align:center;">
                                    View Invoice
                                </th>-->
                                
                                 <th style="text-align:center;">
                                    Delivery Status
                                </th>

                            </tr>
                            </thead>
                            <tbody>
                            <?php 
                                  $i=1;
                                  $total=0;
                                  $total_pb=0;
                                  if($admincnt['country']=='All'){
                                    //   echo "select * from lifejacket_subscription where delivery_status = '1' $query123 order by date desc";
                                      $data=mysqli_query($GLOBALS["___mysqli_ston"], "select * from lifejacket_subscription where delivery_status = '1' $query123 order by date desc");
                                  }else{
                                        if($username!='')
                                          {
                                          $query11="and lfj.user_id='$username'";  
                                          }
                                          
                                        if($frm!='' && $til!='')
                                            {
                                            $query11="and lfj.date>='$fdate' and lfj.date<='$edate' ";  
                                            }
                                    //echo "select lfj.* from lifejacket_subscription lfj inner join user_registration ur on lfj.user_id=ur.user_id where lfj.delivery_status = '1' $countryand $query11 order by lfj.date desc";
                                      $data=mysqli_query($GLOBALS["___mysqli_ston"], "select lfj.* from lifejacket_subscription lfj inner join user_registration ur on lfj.user_id=ur.user_id where lfj.delivery_status = '1' $countryand $query11 order by lfj.date desc");
                                    }
                                  
                                  
                                  while($data1=mysqli_fetch_array($data))
                                    { 
                                     $total=$total+$data1['amount'];
                                      $total_pb=$total_pb+$data1['pb'];
                                        ?>
                            <tr style="text-align:center;">
                                <td>
                                    <?php echo $i;?>
                                </td>
                                <td>
                                    <?php
                                    
                                    echo $data1['user_id'];?>
                                </td>
                                <td>
                                    <?php
                                     $user=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$data1['user_id']."'"));
                                    echo $user['username'];?>
                                </td>
                                <td>
                                    <?php echo $user['first_name']." ".$user['last_name'];?>
                                </td>
                              
                               <td>
                                    <?php $package=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from status_maintenance where id='".$data1['package']."'")); 
                                    
                                 echo $package['name'].' ['.CURRENCY.$package['amount'].']';?>
                                    
                                  
                                </td>
                                
                                <td>
                                    <?php
                                    
                                    echo $data1['pb'];?>
                                </td>
                              
                                 <td>
                                    <?php echo date('m-d-Y', strtotime($data1['date']));?>
                                </td>

                                <!--  <td>
                                    <?php echo $user['expire_date'];?>
                                </td> -->
                                
                                 <td>
                                    <?php echo $data1['pay_type'];?>
                                </td>
                                
                                   <td><a href="package_purchase_invoice.php?invoice_no=<?php echo $data1['lifejacket_id'];?>"><?php echo $data1['lifejacket_id'];?></a></td>
                                
                                
                                      <!-- <td>
                                  <a href="update-billing.php?inv=<?php echo $data1['invoice_no'];?>&user_id=<?php echo $data1['user_id'];?>">Manage</a>
                                 </td>
                                 
                                <td>
                            
                                 <a href="eshop-invoice-details.php?invoice_no=<?php echo $data1['invoice_no'];?>">View</a>
                                 </td>-->
                                 
                          <td>
                              
                                       <select onchange="window.location.href = this.value" name="updateship">
                                      <option>Select</option>
                        <option value="update-package-status.php?id=<?php echo $data1['id'];?>&status=0" > Pending </option>
        
                        <option value="update-package-status.php?id=<?php echo $data1['id'];?>&status=1" selected> Deliverd </option>
                 </select>
                                 </td>

                                
                            </tr>
                            <?php $i++;} ?>
                            
                      
                            </tbody>
                            </table>

                            <table align="center" >
                            <tr></tr>
                            <tr>
                    
                       <td style="font-weight:bold;text-align:center;"><h4>Total PV = <!--Total SV =--></h4></td>
                      <td><span><h4><?php echo $total_pb; ?></h4></span></td>
                      <td>&nbsp;&nbsp;&nbsp;</td><td></td>
                      <td style="font-weight:bold;text-align:center;"><h4>Total Amount = </h4></td>
                      <td><span><h4><?php echo CURRENCY.number_format($total,2); ?></h4></span></td>
                      </tr>

                      </table>
                            </div></div>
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