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
    <style type="text/css">input, select, textarea {
    font-family: 'Source Sans Pro', sans-serif;
    color: #161b17;
    width: 100px;
    height: 33px;
    font-size: large;
    background-color: #7ff1ce;
}</style>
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
                 <h3 style="color: green;"> <?php echo urldecode(@$_GET['msg']);?> </h3>                    
                </div>
              </div><br/>
              
               <div class="row" style="background:#67848c;padding:12px;">
                    <div class="col-sm-12 text-right">
                      <div class="row">
                           <form name="frm" action="export_purchase_report.php" method="post">
                          <div class="col-md-3">
                              <input type="date" name="start_date" class="form-control" >
                          </div>
                         <div class="col-md-3">
                              <input type="date" name="end_date" class="form-control" >
                          </div>
                          
                         <div class="col-md-3">
                              <input type="submit" class="btn btn-success" name="submit" value="Export in excel">
                          </div>
                           <!-- <div class="col-md-3">
                      <a href="export_purchase_report.php" class="btn btn-success">Export in excel</a> 
                          </div>-->
                          
                             </form>

                      </div>
                   
                      

                    </div>

                </div><br />
              
              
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
              <!-- <div class="col-sm-12 text-right">
                  <a href="#" class="btn btn-success">Export in Excel</a>
                  </div>-->
<div class="col-sm-12 text-right">
     <form name="widget" method="post"  action="">
                                   <div class="search-name" style="float: right; margin-bottom:20px;color:white;"> <strong> Search Here</strong> <strong>:</strong>
        <input type="text" name="search" class="input" maxlength="200" value="<?=$search;?>" />
        <input type="submit" name="submit"  value="submit" class="btn btn-success" />
      </div>
      </form> 
</div>
                <div class="row">
                    <div class="col-sm-12">
                        <section class="panel">
                            <header class="panel-heading ">
                                GST Report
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
                                    Invoice Date
                                </th>    
                                <th style="text-align:center;">
                                   Invoice No.
                                </th>
                                <th style="text-align:center;">
                                   Userid
                                </th>
                                <th style="text-align:center;">
                                   Username
                                </th>
                                <th style="text-align:center;">
                                    Full Name 
                                </th> 
                                
                                 <th style="text-align:center;">
                                   Delivery By
                                </th> 

                               <th style="text-align:center;">
                                   State
                                </th>
                                <th style="text-align:center;">
                                 HSN Code
                                </th>
                                 <!--<th style="text-align:center;">
                                   Sub Total
                                </th>-->
                                 <th style="text-align:center;">
                                  Unit Price
                                </th>
                                 <th style="text-align:center;">
                                 Quantity
                                </th>
                                <th style="text-align:center;">
                                   CGST
                                </th>
                                <th style="text-align:center;">
                                   SGST
                                </th>
                                 <th style="text-align:center;">
                                   IGST
                                </th>
                                
                                  <th style="text-align:center;">
                                  Rate Of GST
                                </th>
                                
                                 <th style="text-align:center;">
                                  Total Amount
                                </th>
                             
                              
                            </tr>
                            </thead>
                            <tbody>
                            <?php 
                              $i=1;
                              
                              $search=mysqli_real_escape_string($GLOBALS["___mysqli_ston"], trim($_REQUEST['search']));
                              $config_query_count="SELECT count(pd_id) as counter from eshop_purchase_detail";
                              $config_query_record="select * from eshop_purchase_detail";

                              if($search!='')
                              {
                             // echo $search;die;

                              //  $config_query=" and delst='0' and user_id LIKE '%".$search."%' || invoice_no LIKE '%".$search."%'  ";
                              $config_query=" where user_id LIKE '%".$search."%' || invoice_no LIKE '%".$search."%'  ";
                                               
                              }else{
                              //   $config_query=" and delst='0' ";
                              // $config_query=" and delst='0' ";

                              }
                              
                            
                                $config_query.=" order by pd_id Desc";
                                $config_query_count.= $config_query;  
                                $config_query_record.= $config_query; 
                               // echo $config_query_record;die;
                                $res_config_count=mysqli_query($GLOBALS["___mysqli_ston"],$config_query_count);
                                $num_rec= mysqli_fetch_array($res_config_count);
                                
                                  $num=$num_rec['counter'];
                                  
                                       
                                  $per_page=PER_PAGE_ADMIN;
                                  $values = new Paging();
                                  $valu=$values->getpage_data($num, $per_page);
                                  $val=explode("~",$valu);
                                  $cur=$val[0];
                                  $start=$val[1];
                                  $max_pages=$val[2];
                                  $config_query_record.=" LIMIT $start, $per_page " ;
                            
                                 $data=mysqli_query($GLOBALS["___mysqli_ston"],$config_query_record);
                                  if($num>0)
                                      { 
                                           $row = 0;
                                           if($_REQUEST['startp']!='' || $_REQUEST['startp']!=0){
                                              $row = 0;
                                              $allcount = $num;

                                              $val = $row + $_REQUEST['startp'];
                                              if( $val < $allcount ){
                                                  $row = $val;
                                              }
                                          }
                                          if($start!='0')
                                          {
                                              $row = $start;
                                              $allcount = $num;

                                              $val =  $start;
                                              if( $val < $allcount ){
                                                  $row = $val;
                                              }
                                          }
                                          
                                         $sno = $row + 1;
                                            //$subtotal = 0;
                                            $discount = 0;
                                            //$product_gst=0;
                                        while($row_config=mysqli_fetch_array($data))
                                  {
                                    
                                     $ph=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM user_registration WHERE user_id='".$row_config['user_id']."'"));
                                      
                                     $userdeailss=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"select * from product_shipping_billing_address where invoiceno='".$row_config['invoice_no']."' ORDER BY id desc LIMIT 1"));
 
                                    $query=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from amount_detail where invoice_no='".$row_config['invoice_no']."'")); 
                                  
                                    $details=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM poc_registration WHERE user_id='".$query['puc']."'"));
                                    
                                    $pro=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select product_code from eshop_products where product_id='".$row_config['p_id']."'"));
                                     
                                                $gst = $row_config['gst_percent'];
                                               
                                                $netamount=$row_config['dp'];
                                                 
                                                $totgst=(100+$gst);
                                                
                                               // 3199÷105×100
                                                
                                                $unit_amount=($netamount * 100 / $totgst);
                                                
                                              //echo $row_config['invoice_no']; echo "<br>"; echo $gst; echo "<br>"; echo $netamount; die;
                                                
                                                $gst_amount=number_format(($netamount - $unit_amount),2);
                                             
                                                $unitprice=$netamount-$gst_amount;
                                                
                                                $totalunitprice=$unit_amount*$row_config['quantity'];
                                                
                                               // $product_gst = $product_gst + ($gst_amount*$row_config['quantity']);
                                                $product_gst = $gst_amount*$row_config['quantity'];
                                                
                                                //$subtotal = $subtotal + $totalunitprice;
                                                $subtotal = $totalunitprice;
                                                
                                                $un=$row_config['net_price'];
                                    
                                      if(($details['state']=='Delhi' || $details['state']=='New Delhi') && $query['delivery_type']=='2'){
                                    
                                           $igst_total_amt=$product_gst;
                                           $cgst_total_amt="";
                                           $sgst_total_amt="";
                                        
                                      }else{
                                           $cgst_total_amt=$product_gst/2;
                                           $sgst_total_amt=$product_gst/2;
                                           $igst_total_amt="";

                                      }

                                      
                                ?>
                            <tr style="text-align:center;">
                                <td>
                                    <?php echo $sno;?>
                                </td>
                               
                                 <td>
                                    <?php echo $row_config['purchase_date'];?>
                                </td>
                                 <td>
                                 <a href="eshop-invoice-details.php?invoice_no=<?php echo $row_config['invoice_no'];?>"><?php echo $row_config['invoice_no'];?></a>
                                 </td>
                                 
                                 <td>
                                    <?php echo $row_config['user_id'];?>
                                </td>
                                  <td>
                                    <?php echo $ph['username'];?>
                                </td>

                                <td>
                                  
                                     <?php echo $ph['first_name'].' '.$ph['last_name'];?>
                                </td>
                                
                                 <td>
                                    <?php echo $details['state'];?>
                                </td>
                               
                                  <td>
                                    <?php echo $userdeailss['state'];?>
                                </td>
                                
                                <td>
                                    <?php echo $pro['product_code'];?>
                                </td>
                                
                                 <td>
                                    <?php echo number_format($unit_amount,2);;?>
                                </td>
                                <td><?php echo $row_config['quantity'];?></td>
                                
                                 <td>
                                    <?php 
                                    
                                    echo $cgst_total_amt;
                                    ?>
                                </td>
                                
                                 <td>
                                  <?php 
                                  echo $sgst_total_amt; 
                                    
                                    ?>
                                </td>
                                
                                <td>
                                  <?php 
                                  echo $igst_total_amt; 
                                    
                                    ?>
                                </td>
                                
                                 <td>
                              
                                  <?php echo $gst.'%';?>
                                    
                                  
                                </td>
                                
                                 <td>
                                    <?php echo $row_config['net_price'];?>
                                </td>
                                
                                         
                            </tr>
                            <tbody>
                            <?php
                            
                                        $sno ++;
                                }
                                
                                 // $_SESSION['start_page']=$i;    
                                 ?>
                                   <input type="hidden" name="row" value="<?php echo $row; ?>">
                                    <input type="hidden" name="allcount" value="<?php echo $num; ?>">
                                 <?
                              $p="search=".$search;
                              $getpaging = new Paging();
                              $getpage=$getpaging->get_paging($num, $start, $cur, $max_pages, $p, $per_page);
                            } 
                                    else
                            {
                              
                              ?>
                                <tr>
                                  <td align="center" colspan="12"><font color="#FF0000">Sorry no data found !</font></td>
                                </tr>
                                <?
                              
                              }
                                    
                                
                              ?>       
                      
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
<!-- <script src="js/jquery.dataTables.min.js"></script>
<script src="js/dataTables.tableTools.min.js"></script>
<script src="js/bootstrap-dataTable.js"></script>
<script src="js/dataTables.colVis.min.js"></script>
<script src="js/dataTables.responsive.min.js"></script>
<script src="js/dataTables.scroller.min.js"></script>
<link rel="stylesheet" type="text/css" href="css/jquery.dataTables.css" /> -->
<!--data table init-->
<!-- <script src="js/data-table-init.js"></script> -->

<script src="https://cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js"></script>

<script src="js/bootstrap-dataTable.js"></script>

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

</body>
</html>