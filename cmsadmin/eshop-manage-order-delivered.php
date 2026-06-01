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



if (isset($_POST['cono']))
{
   $adid=$_POST['adid'];
   $dtdcno=$_POST['dtdcno'];
   $delst=$_POST['delst'];

   if (!empty($dtdcno) && !empty($delst))
   {
      $chk=mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM amount_detail WHERE am_id='".$adid."' ");
      $count=mysqli_num_rows($chk);
      if ($count>0)
      {
         $upq=mysqli_query($GLOBALS['___mysqli_ston'],"UPDATE amount_detail SET dtdcno='".$dtdcno."',delst='".$delst."' WHERE am_id='".$adid."'");
         if ($upq)
         {
            $rem=mysqli_fetch_array($chk);
             $ph=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT telephone FROM user_registration WHERE user_id='".$rem['user_id']."'"));
             //Message Function
             


            header('location:eshop-manage-orders1.php?msg=Information Updated Successfully');exit;
         }
         else
         {
            header('location:eshop-manage-orders1.php?msg=Invalid action');exit;
         }
      }
      else
      {
        header('location:eshop-manage-orders1.php?msg=Already Submitted');exit;
      }
   }
   else
   {
      header('location:eshop-manage-orders1.php?msg=Fill The Details');exit;
   }

}


$life='';
if($_POST['consearch'])
{
   
  $rim=mysqli_real_escape_string($GLOBALS['___mysqli_ston'],$_REQUEST['conos']);
  $ring=explode(',', $rim);
  foreach ($ring as $value)
  {
    $rem[]="'".$value."'";
  }
  $connos=implode(',',$rem);
  if(!empty($connos))
  {
      $myco=" AND dtdcno IN(".$connos.") ";
  }
}

/*if(isset($_POST['submitss'])){
   $svv = $_POST['sv'];
   $useridddd1 =$_POST['useridddd'];
    mysqli_query($GLOBALS['___mysqli_ston'],"update user_registration set user_plan='".$svv."',user_rank_name='Affiliate',designation='Affiliate' where user_id='".$useridddd1."'");
    header("location:manage-order.php?msg=Updated Successfully!");
    exit;
   
}*/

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
 <?php 
    $data2=mysqli_query($GLOBALS["___mysqli_ston"], "select * from amount_detail $myco order by payment_date desc");
    while($data21=mysqli_fetch_array($data2)) {  ?>
  <!-- Modal -->
<div class="modal fade" id="pro<?php echo $data21['am_id'];?>" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header modal-header-primary">
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        <h4 class="modal-title" id="myModalLabel" style="color:#fff;">Purchase Details</h4>
      </div>
      <div class="modal-body">
        <form method="POST">
            <table class="table table-bordered table-hover table-striped">
                <tr>
                    <td><strong>Consignment No. : </strong></td>
                    <td>
                      <input type="text" class="form-control" name="dtdcno" placeholder="Enter Consignment No." value="<?php echo $data21['dtdcno'];?>">
                    </td>
                </tr>
                <tr>
                    <td><strong>Delivery Status : </strong></td>
                    <td>
                      <select name="delst" class="form-control">
                        <option value="0"<?php if ($data21['delst']==0){ echo "selected='selected'"; }?>>Pending</option>
                        <option value="1"<?php if ($data21['delst']==1){ echo "selected='selected'"; }?>>Dispatched</option>
                        <option value="2"<?php if ($data21['delst']==2){ echo "selected='selected'"; }?>>Delivered</option>
                      </select>
                      <input type="hidden" name="adid" value="<?php echo $data21['am_id'];?>">
                    </td>
                </tr>
                <tr style="text-align: center;">
                    <td colspan="2"><input type="submit" name="cono" value="Submit" class="btn btn-warning"></td>
                </tr>
            
            </table>
        </form>
      </div>
    </div>
  </div>
</div>

<?php } ?>

<?php 
     $data=mysqli_query($GLOBALS["___mysqli_ston"], "select * from  amount_detail order by am_id desc");
     while($data1=mysqli_fetch_array($data)){
?>

<div class="modal fade" id="proid<?php echo $data1['am_id'];?>" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header modal-header-primary">
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        <h4 class="modal-title" id="myModalLabel" style="color:#fff;">Purchase Details</h4>
      </div>
      <div class="modal-body">
        <form method="post" enctype="multipart/form-data">
            <table class="table table-bordered table-hover table-striped">
                 <tr>
                    <td colspan="2"><center><strong style="color:blue;">UPLOAD PAYMENT PROOF</strong></center></td>
                </tr>
                <tr>
                    <td><strong>Enter Transaction Number </strong></td>
                    <td>
                      <input type="text" class="form-control" value="<?php echo $data1['transactionid'];?>" readonly>
                    </td>
                </tr>
                <?php if(!empty($data1['pay_slip'])){?>
                 <tr>
                    <td colspan="2"><strong>Payment Slip</strong></td>
                </tr>
                <tr>
                    <td colspan="2">
                     <img src="../dashboard/<?php echo $data1['pay_slip'];?>" width="50%"; height="200px;">
                    </td>
                </tr>
                <?php }else{ ?>
                
                <tr style="text-align: center;">
                    <td colspan="2"><strong>NOT UPLOADED</strong></td>
                </tr>
            <?php }?>
            </table>
        </form>
      </div>
    </div>
  </div>
</div>

<?php } ?>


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
              <div class="col-sm-12 text-right">
                  <a href="export-eshop-manage-order-delivered.php" class="btn btn-success">Export in Excel</a>
                  </div>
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
                            Self Pickup  Delivered Order List
                                <span class="tools pull-right">
                                    <a class="fa fa-repeat box-refresh" href="javascript:;"></a>
                                    <a class="t-close fa fa-times" href="javascript:;"></a>
                                </span>
                            </header>
                            <div class="table-responsive">
                                 <!--  <form name="widget" method="post"  action="">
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
                                    Purchaser
                                </th> 
                               <!-- <th style="text-align:center;">
                                    Franchise
                                </th> -->                        
                                <th style="text-align:center;">
                                   Amount
                                </th>
                                 <th style="text-align:center;">
                                   Invoice
                                </th>
                                 <th style="text-align:center;">
                                   Date
                                </th>
                                
                                <th style="text-align:center;">
                                   Delivered Type
                                </th> 
                               <!--  <th style="text-align:center;">
                                   Purchase Type
                                </th> -->
                                 <!-- <th style="text-align:center;">
                                   Ref No
                                </th> -->
                               
                                <th style="text-align:center;">
                                   Delivery Status
                                </th>
                               <!--  <th style="text-align:center;">
                                    Delivery
                                </th> -->
                              <!--    <th style="text-align:center;">
                                    Address Manage
                                </th>
                                 <th style="text-align:center;">
                                  Manage Shopping Status
                                </th> -->
                                <th style="text-align:center;">
                                   View Invoice
                                </th>
                               <!--  <th style="text-align:center;">
                                   Payment Proof
                                </th> -->
                               <!-- <th style="text-align:center;">
                                  Shopping Status
                                </th>-->
                                 <!--<th style="text-align:center;">
                                  Activation Status
                                </th>-->
                                <!--  <th style="text-align:center;">
                                   Action
                                </th> -->

                                
                                
                            </tr>
                            </thead>
                            <tbody>
                            <?php 
                              $i=1;

                              $search=mysqli_real_escape_string($GLOBALS["___mysqli_ston"], trim($_REQUEST['search']));
                              $config_query_count="SELECT count(am_id) as counter from amount_detail WHERE payment_mode2='Self Pickup' and delst='2' $myco";
                              $config_query_record="select * from amount_detail WHERE payment_mode2='Self Pickup' and delst='2' $myco";

                              if($search!='')
                              {
                             // echo $search;die;

                                $config_query=" AND user_id LIKE '%".$search."%'  || invoice_no LIKE '%".$search."%'";
                                               
                              }
                              
                            
                                $config_query.=" order by am_id Desc";
                                $config_query_count.= $config_query;  
                                $config_query_record.= $config_query; 
                                //echo $config_query_count;die;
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
                                    //echo $row_config['user_id'];die;
                                      $userdeailss=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"select * from product_shipping_billing_address where invoiceno='".$row_config['invoice_no']."' AND userid='".$row_config['user_id']."' ORDER BY ID DESC LIMIT 1"));
                                         $zam=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT user_status,user_rank_name FROM user_registration WHERE user_id='".$row_config['user_id']."'"));

                                         $ref=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT imps FROM pins WHERE pin_no='".$row_config['pin_no']."'"));
                                      ?>
                            <tr style="text-align:center;">
                                <td>
                                    <?php echo $sno;?>
                                </td>
                                <td>
                                    <?php echo $row_config['user_id'];?>
                                </td>
                               
                                  <!--<td>
                                    <?php echo $row_config['puc'];?>
                                </td>-->
                                 <td>
                                    <?php echo $row_config['total_amount'];?>
                                </td>
                                 <td>
                                    <?php echo $row_config['invoice_no'];?>
                                </td>
                                 <td>
                                    <?php echo $row_config['payment_date'];?>
                                </td>
                                <td>
                                    <?php echo $row_config['payment_mode2'];?>
                                </td>
                              <!--  <td>
                                    <?php echo $row_config['purchase_type'];?>
                                </td> -->
                                 <!-- <td>
                                    <?php echo !empty($ref['imps'])?$ref['imps']:'N/A';?>
                                </td> -->
                                 
                                 <td>
                                     <p>( Delivery Status: <?php if($row_config['delst']==0){ echo 'Pending';} if($row_config['delst']==1){ echo 'Dispatched';} if($row_config['delst']==2){ echo 'Delivered'; }?>)</p>
                                </td>
                             <!--    <td>
                                  <a href="#" data-toggle="modal" data-target="#pro<?php echo $row_config['am_id'];?>">Manage</a>
                                 
                                 </td> -->
                               <!--   <td>
                                  <a href="update-billing.php?inv=<?php echo $row_config['invoice_no'];?>&user_id=<?php echo $row_config['user_id'];?>">Manage</a>
                                 </td> -->
                               <!--   <td>
                                    
                                     
                                      <?php if($row_config['status']==0){?>
                                        <select onchange="window.location.href = this.value" name="select">
                                      <option>Select</option>
        <option value="update-pv.php?am_id=<?php echo $row_config['am_id'];?>&status=1"  <?php if($row_config['status']==1){ echo "selected";}?>>Approved</option>
         <option value="update-pv.php?am_id=<?php echo $row_config['am_id'];?>&status=2" <?php if($row_config['status']==2){ echo "selected";}?>>Cancel</option>
   
  </select>
<?php }elseif ($row_config['status']==1) {
echo "Approved";
}elseif ($row_config['status']==2) {
echo "Cancelled";
}?>
                                </td>  -->
                                 <td>
                                 
                                 <a href="eshop-invoice-details.php?invoice_no=<?php echo $row_config['invoice_no'];?>">View</a>
                                 </td>
                                 
                              <!--    <td>
                              <?php if(!empty($row_config['pay_slip'])){?>
                              <a href="#" data-toggle="modal" data-target="#proid<?php echo $row_config['am_id'];?>">View</a>
                              <?php }else{ ?>
                              <strong style="color:red;">Not Uploaded</strong>
                              <?php } ?>
                          </td> -->

                                
<!--  <td>                                                                  
          <?php if($row_config['status']=='0'){?>
          <select onchange="window.location.href = this.value" name="select">
          <option>Select</option>
          <option value="update-pv.php?am_id=<?php echo $row_config['am_id'];?>&status=1"  <?php if($row_config['status']=='1'){ echo "selected";}?>>Approved</option>
          <option value="update-pv.php?am_id=<?php echo $row_config['am_id'];?>&status=2" <?php if($row_config['status']=='2'){ echo "selected";}?>>Cancel</option>

          </select>
          <?php }elseif ($row_config['status']==1) {
          echo "Approved";
          }elseif ($row_config['status']==2) {
          echo "Cancelled";
          }?>
</td>  -->

<!-- <td>                                                                  
          <?php 
          if($row_config['status']==0){
                echo "Pending Status";
          }elseif ($row_config['status']==1) {
          echo "Approved";
          }elseif ($row_config['status']==2) {
          echo "Cancelled";
          }
          ?>
</td>--> 
                                  <!-- <td>                                  
                                     
                                 <?php if($zam['user_rank_name']=='Free User'){?>
                                  <a href="update-rank.php?ussr=<?php echo $row_config['user_id'];?>" class='btn btn-success'>Activate Now</a>
                                  <input type="text" name="sv">
                                  <input type="submit" name="submit">
                <?php }else{
                    echo "Activated";
                    }?>
                                </td>  -->

                               <!-- <td>                                   
                                 <?php if($zam['user_rank_name']=='Free User'){?>
                                  <form method="POST" action="">
                                  <input type="hidden" name="useridddd" value="<?php echo $row_config['user_id'];?>">
                                  <input type="number" name="sv" required></br>
                                  <input type="submit" name="submitss" class="btn btn-success btn btn-xs"></form>
                <?php }else{
                    echo "Activated";
                    }?>
                                </td>--> 
                                                              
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