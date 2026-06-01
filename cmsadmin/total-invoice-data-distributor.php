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

 if($_POST['submits'])
{

$frm=date('Y-m-d',strtotime($_REQUEST['start_date']));

$til=date('Y-m-d',strtotime($_REQUEST['end_date']));

$country=$_REQUEST['country'];


     if($country!='')
  {
     $query1234="country='$country'";   
  }


if($query1234!=''){
if($frm!='' && $til!='')
{
    
  $query123="and date>='$frm' and date<='$til' ";  

}
}else{
     $query123="where date>='$frm' and date<='$til' ";  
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
              <form name="frm" action="" method="post">
             <div class="row" style="background:#67848c;padding:12px;">
                    <div class="col-sm-12 text-right">
                      <div class="row">
                           <div class="col-md-2">
                              <input type="text" name="start_date" id="datepicker" class="form-control" placeholder='Start Date' autocomplete="off" required>
                          </div>
                         <div class="col-md-2">
                              <input type="text" name="end_date" id="datepicker1" class="form-control" placeholder='End Date' autocomplete="off" required>
                          </div>
                          
                           <div class="col-md-2">
                              <select class="form-control" name="country" id="country"  >
                                                         <option value="">--Select Country--</option>
                                                        <?php 
                                                            $resos2=mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `country` where status='1'");
                                                            while($cnrty = mysqli_fetch_array($resos2)){ ?>
                                                            <option value="<?php echo $cnrty['name']?>" <?php if($cnrty['name']==$country){echo 'selected';}else{} ?>>  <?php echo $cnrty['name'].' ['.$cnrty['iso'].']'?></option>
                                                        <?php }
                                                        ?>
                                                        </select>
                          </div>
                          
                         <div class="col-md-2">
                              <input type="submit" class="btn btn-success" name="submits">
                          </div>
                            <div class="col-md-4">
                                 <a href="export-all-invoice-orders-distributor.php?date_r=<?php echo $query123;?>&country=<?php echo $query1234;?>" class="btn btn-success">Export in Excel</a>
                     <!--  <a href="export_total_tds.php" class="btn btn-success">Export all TDS in excel</a> -->
                          </div>

                      </div>
                      
                        </div>

                </div><br />
              </form>        
                      

                  
              
             <!--  <div class="col-sm-12 text-right">
                  <a href="export-all-invoice-orders.php" class="btn btn-success">Export in Excel</a>
                  </div>-->
                  
<div class="col-sm-12 text-right">
     <form name="widget" method="post"  action="">
                                   <div class="search-name" style="float: right; margin-bottom:20px;color:#464646;"> <strong> Search Here</strong> <strong>:</strong>
        <input type="text" name="search" class="input" maxlength="200" value="<?=$search;?>" />
        <input type="submit" name="submit"  value="submit" class="btn btn-success" />
      </div>
      </form> 
</div>
                <div class="row">
                    <div class="col-sm-12">
                        <section class="panel">
                            <header class="panel-heading ">
                                 Distributor Sales Report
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
                                   Date of Invoice
                                </th>
                                <th style="text-align:center;">
                                    User ID
                                </th>    
                                <th style="text-align:center;">
                                    Full Name 
                                </th> 
                                  <th style="text-align:center;">
                                  Country
                                </th> 
                                
                                
                                  <th style="text-align:center;">
                                   Invoice
                                </th>

                                   <th style="text-align:center;">
                                 Enrollment Pack/Amount(<?=CURRENCY?>)
                                </th>
                                <th style="text-align:center;">
                                   Payment Mode
                                </th> 
                              
                               
                            </tr>
                            </thead>
                            <tbody>
                            <?php 
                        
                              $i=1;
                             $total=0;
                              $search=mysqli_real_escape_string($GLOBALS["___mysqli_ston"], trim($_REQUEST['search']));
                              
                              if($admincntwh['country']=='All'){
                                  
                                  if($query1234!=''){
                                      $config_query_count="SELECT count(id) as counter from lifejacket_subscription where user_id In (select user_id from user_registration where $query1234) $query123";
                                      $config_query_record="select * from lifejacket_subscription where user_id In (select user_id from user_registration where $query1234) $query123";
                                  }else{
                                    $config_query_count="SELECT count(id) as counter from lifejacket_subscription $query123";
                                    $config_query_record="select * from lifejacket_subscription  $query123";   
                                }
                              
                                  if($search!='')
                                  {
                                    $config_query=" and (user_id LIKE '%".$search."%' || invoice_no LIKE '%".$search."%')";
                                                   
                                  }else{
                                     $config_query="";
    
                                  }
                                   $config_query.="order by id Desc";
                              }else{
                                  
                                  if($query1234!=''){
                                       
                                    //   echo "select * from lifejacket_subscription where user_id In (select user_id from user_registration where $query1234 $countryand) $query123";
                                  $config_query_count="SELECT count(id) as counter from lifejacket_subscription where user_id In (select user_id from user_registration where $query1234 $countryand) $query123";
                                  $config_query_record="select * from lifejacket_subscription where user_id In (select user_id from user_registration where $query1234 $countryand) $query123";
                                  
                                      
                                  }else{
                        
                                    //   echo "select * from lifejacket_subscription  $query123 $country";
                                    $config_query_count="SELECT count(ls.id) as counter from lifejacket_subscription ls inner join `user_registration` ur on ls.user_id=ur.user_id where $query3 $countrywh";
                                    $config_query_record="select ls.* from lifejacket_subscription ls inner join `user_registration` ur on ls.user_id=ur.user_id where $query123 $countrywh";   
                                }
                              
                                  if($search!='')
                                  {
                                    $config_query=" and (ls.user_id LIKE '%".$search."%' || ls.invoice_no LIKE '%".$search."%')";
                                                   
                                  }else{
                                     $config_query="";
    
                                  }
                                  $config_query.="order by ls.id Desc";
                                  
                              }
                                  
                              
                            
                               
                               // echo $config_query; die;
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
                                        while($row_config=mysqli_fetch_array($data))
                                  {
                                      if($row_config['amount']>0){
                                      
                                      
                                      $userdeailss=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"select * from product_shipping_billing_address_package where invoiceno='".$row_config['lifejacket_id']."' AND userid='".$row_config['user_id']."' ORDER BY ID DESC LIMIT 1 "));
                                      
                                      if(!empty($userdeailss)){
                                         $zam=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT user_status,user_rank_name FROM user_registration WHERE user_id='".$row_config['user_id']."'"));
                                         $order=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT order_id FROM razorpay WHERE invoice_no='".$row_config['lifejacket_id']."'"));

                                     
                   $product_details=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT COUNT(pd_id) as tot FROM `eshop_purchase_detail` where invoice_no='".$row_config['lifejacket_id']."'"));
                   $total_pro=$product_details['tot'];
                   
                   $product_del=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT COUNT(pd_id) as tot FROM `eshop_purchase_detail` where invoice_no='".$row_config['lifejacket_id']."' and status=1"));
                   $product_del_qty=$product_del['tot'];
                                    $total=$total+$row_config['amount']; 
                                     
                                      ?>
                            <tr style="text-align:center;">
                                <td>
                                    <?php echo $sno;?>
                                </td>
                                 <td>
                                    <?php echo $row_config['date'];?>
                                </td>
                                <td>
                                    <?php echo $row_config['user_id'];?>
                                </td>

                                <td>
                                    <?php
                                     $ph=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM user_registration WHERE user_id='".$row_config['user_id']."'"));
                                     ?>
                                     <?php echo $ph['first_name'].' '.$ph['last_name'];?>
                                </td>
                                <td>
                                     <?php if($ph['country']!=''){echo strtoupper($ph['country']);}else{echo'-';}?>
                                </td>
                                
                                
                               <td>
                                      <a href="package_purchase_invoice.php?invoice_no=<?php echo $row_config['lifejacket_id'];?>">   <?php echo $row_config['lifejacket_id'];?></a>
                                  
                                </td>
                                
                                  <td>
                                    <?php $package=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from status_maintenance where id='".$row_config['package']."'")); 
                                    
                                   if($ph['user_plan']>=1){ echo $package['name'].' ['.CURRENCY.$package['amount'].']';}else{ echo "Inactive";}?>
                                    
                                  
                                </td>
                                
                                
                                 <td>
                                  <?php echo $row_config['pay_type'];?>
                                </td> 
                                
                              
                                       
                            </tr>
                            <tbody>
                            <?php
                            
                                        $sno ++;
                                      }
                                }
                                      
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
                             
                          <table class="table">
                                        
                                        <tr>
                                            <td> <h3 style="    text-align: center;"> Total Sales Amount : <?=CURRENCY?> <?php echo number_format($total,2); ?></h3> </td>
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

<!--  <script src="http://ajax.googleapis.com/ajax/libs/jquery/2.1.0/jquery.min.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.4.1/jquery.min.js"></script>-->
   
   <!--<script type="text/javascript">
      $(document).ready(function() {
    $("#username").keyup(function (e) {
  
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
    </script>-->
    

</body>
</html>