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


if(isset($_POST['submits']))
{
    
$user=$_POST['user'];


if($user!='')
  {
   
    $query123=" WHERE (user_id='$user' || username='$user')";
  
  }
  else
  {
    $query123="";
  }
 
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

            <form name="frm" action="export_total_gst.php" method="post">
             <div class="row" style="background:#67848c;padding:12px;">
                    <div class="col-sm-12 text-right">
                      <div class="row">
                          <div class="col-md-3">
                              <input type="date" name="start_date" class="form-control" required>
                          </div>
                         <div class="col-md-3">
                              <input type="date" name="end_date" class="form-control" required>
                          </div>
                          
                         <div class="col-md-3">
                              <input type="submit" class="btn btn-success" name="submit" value="Export GST by date in excel">
                          </div>
                            <div class="col-md-3">
                     <a href="export_total_gst.php" class="btn btn-success">Export all GST in excel</a> 
                          </div>

                      </div>
              </form>        


             <div class="row">

                    <div class="col-sm-12 text-right">


                    </div>

                </div><br />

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

                   </br>
<!--      <div class="row">
    <div class="col-sm-12">
      <form name="tree" method="post" action="#" >
        <div class="col-sm-3">
          <input name="user" value=""  placeholder="Enter Userid/Username" type="text" class="form-control">
        </div>
        <div class="col-sm-2">
          <input type="submit" name="submits" value="Submit" class="btn btn-success">           
        </div>
      </form>
    </div>
</div></br> -->
    <div class="total_invoice"  id="printArea">

                        <div class="table-responsive">
                            
                            
                    <form name="widget" method="post"  action="">
                                   <div class="search-name" style="float: right; margin-bottom:20px;"> <strong> Search Here</strong> <strong>:</strong>
                                    <input type="text" name="search" class="input" maxlength="200" value="<?=$search;?>" />
                                    <input type="submit" name="submit"  value="submit" class="btn btn-success" />
                                  </div>
                                  </form>
                                  
                        <table border="1px" class="table table-bordered table-hover role" style="background:#FFF; border-color:#000;">
                        <thead>
                        <tr style="text-align:center;">
                        <th style="text-align:center;">SR.No</th>
                         <th style="text-align:center;">INVOICE NO</th>
                    
                        <th style="text-align:center;">Trackid</th>
                       
                        <th style="text-align:center;"> NAME</th>
                         <th style="text-align:center;"> 12 %</th>
                         <th style="text-align:center;"> 18 %</th>
                          <th style="text-align:center;"> 5 %</th>
                          <th style="text-align:center;"> 12% Tax Value without Gst Amount</th>
                          <th style="text-align:center;">18% Tax Value without Gst Amount</th>
                          <th style="text-align:center;">5% Tax Value without Gst Amount</th>
                          <th style="text-align:center;">Delivery Charge</th>
                          <th style="text-align:center;">Total</th>
                          <th style="text-align:center;">Date</th>
                          <th style="text-align:center;">Address</th>
                          <th style="text-align:center;">LandMark</th>
                          <th style="text-align:center;">PinCode</th>
                          <th style="text-align:center;">State</th>
                          <th style="text-align:center;">City</th>
                         
                        </tr>
                        </thead>
                        <tbody>
                        <?php 
                        
                              $search=mysqli_real_escape_string($GLOBALS["___mysqli_ston"], trim($_REQUEST['search']));
                              $config_query_count="SELECT count(pd_id) as counter from eshop_purchase_detail ";
                              $config_query_record="SELECT * from eshop_purchase_detail ";

                                if($search!=''){
                                  $config_query=" WHERE  (invoice_no LIKE '%".$search."%'  || user_id LIKE '%".$search."%'  || quantity LIKE '%".$search."%' || net_price LIKE '%".$search."%' || price  LIKE '%".$search."%' || gst LIKE '%".$search."%' ||  gst_percent LIKE '%".$search."%'  ||  purchase_date LIKE '%".$search."%')";
                                }
                                
                            
                                $config_query.=" order by pd_id ASC";
                                $config_query_count.= $config_query;    
                                $config_query_record.= $config_query;   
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
                            
                                 $res=mysqli_query($GLOBALS["___mysqli_ston"],$config_query_record);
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
                        
                        
                              while($row=mysqli_fetch_assoc($res))
                                {
    
                                  $user=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select first_name,address,state,zipcode from user_registration where user_id='".$row['user_id']."'"));
                                  $address=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from product_shipping_billing_address where invoiceno='".$row['invoice_no']."'"));
                                  $product = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select hsn_code,product_name,product_gst,weight from eshop_products where product_id='".$row['p_id']."'"));
                                  $cgst = $row['net_price']*$product['product_gst']/100;
                                  $totalval_afte_tax = $row['net_price']+$cgst+$cgst;

                                    ?>
                        <tr style="text-align:center;">
                        <td><?php echo $sno;?></td>
                           <td><?php echo $row['invoice_no'];?></td>
                      
                        <td><?php echo $row['user_id'];?></td>
                     
                        <td><?php echo $user['first_name'];?></td>
                        
                        <td><?php if ($row['gst_percent']==12) {
                        	  echo $row['gst'];
                        } ?></td>
                         <td><?php if ($row['gst_percent']==18) {
                        	  echo $row['gst'];
                        }  ?></td>
                       <td><?php if ($row['gst_percent']==5) {
                        	  echo $row['gst'];
                        } ?></td>
                          <td><?php if ($row['gst_percent']==12) {
                        	  echo $row['net_price']-$row['gst'];
                        } ?></td>
                         <td><?php if ($row['gst_percent']==18) {
                        	  echo $row['net_price']-$row['gst'];
                        }  ?></td>
                       <td><?php if ($row['gst_percent']==5) {
                        	  echo $row['net_price']-$row['gst'];
                        } ?></td>
                          <td><?php echo $row['shipping'];?></td>
                       
                      
                        <td><?php echo $row['net_price'];?></td>
                        
                        <td><?php echo $row['purchase_date'];?></td>
                        <td><?php echo $address['Line1'];?></td>
                        <td><?php echo $address['Landmark'];?></td>
                        <td><?php echo $address['Pincode'];?></td>
                        
                        <td><?php echo $address['state'];?></td>
                         <td><?php echo $address['City'];?></td>
                     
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