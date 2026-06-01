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


if (isset($_POST['cono']))
{
   $adid=$_POST['adid'];
   $dtdcno=$_POST['dtdcno'];
   $delst=$_POST['delst'];

   if (!empty($dtdcno) && !empty($delst))
   {
      $chk=mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM request_amount_detail WHERE am_id='".$adid."' ");
      $count=mysqli_num_rows($chk);
      if ($count>0)
      {
         $upq=mysqli_query($GLOBALS['___mysqli_ston'],"UPDATE request_amount_detail SET dtdcno='".$dtdcno."',delst='".$delst."' WHERE am_id='".$adid."'");
         if ($upq)
         {
            $rem=mysqli_fetch_array($chk);
             $ph=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT telephone FROM user_registration WHERE user_id='".$rem['user_id']."'"));
             //Message Function
             


            header('location:delhi-requested-product.php?msg=Information Updated Successfully');exit;
         }
         else
         {
            header('location:delhi-requested-product.php?msg=Invalid action');exit;
         }
      }
      else
      {
        header('location:delhi-requested-product.php?msg=Already Submitted');exit;
      }
   }
   else
   {
      header('location:delhi-requested-product.php?msg=Fill The Details');exit;
   }

}


if(isset($_POST['btndel'])){
    $date=date('Y-m-d');
    $amid=$_POST['amid'];
    $del_type=$_POST['del_type'];
    $consignment=$_POST['consignment'];
   // $useridddd=$_POST['useridddd'];
    $invoiceno=$_POST['invoiceno'];
    $issue_date=date("Y-m-d");
    
    if (!empty($amid) && !empty($del_type)){
    
      if($del_type=='1'){
      //echo "Ok"; die;
      mysqli_query($GLOBALS['___mysqli_ston'],"update request_amount_detail set shipping_status='$del_type',delst='$del_type',dtdcno='$consignment',delivery_date='$issue_date' where am_id='$amid' and invoice_no='$invoiceno'");
      header("location:delhi-requested-product.php?msg=Status Updated!");
      exit();

      }
      
      if($del_type=='2'){
     // echo "Ok1"; die;
      mysqli_query($GLOBALS['___mysqli_ston'],"update request_amount_detail set shipping_status='$del_type',delst='$del_type',delivery_date='$issue_date' where am_id='$amid' and invoice_no='$invoiceno'");
      header("location:delhi-requested-product.php?msg=Status Updated!");
       exit();

      }
      
    }
}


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

<!--modal code-->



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
                              Delhi Franchise Member Request Order List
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
                                    Franchise
                                </th>
                                 <!-- <th style="text-align:center;">
                                    Stock Point
                                </th> -->
                              <!--  <th style="text-align:center;">
                                    Invoice No.
                                </th>--> 
                               
                                <th style="text-align:center;">Total Amount</th> 
                                  <th style="text-align:center;">
                                   Delivery Status
                                </th>
                               <!-- <th style="text-align:center;">
                                    View
                                </th>-->
                              <th style="text-align:center;">
                                    Delivery
                                </th> 
                               
                                <th style="text-align:center;">
                                    Payment Proof
                                </th>
                                 <th style="text-align:center;">
                                    Status
                                </th>
                            <th>View Invoice</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php 
                                  $i=1;
                                  $data=mysqli_query($GLOBALS["___mysqli_ston"],"SELECT * FROM `request_amount_detail` where franchise_type=0 order by am_id desc");
                                
                                  while($data1=mysqli_fetch_array($data))
                                    { 
                             $userdetails=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],"SELECT * FROM `poc_registration` where user_id='".$data1['puc']."'"));

                             $userdetails1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],"SELECT * FROM `poc_registration` where user_id='".$data1['stock_point_id']."'"));
                                if($userdetails['state']=='Delhi'){ 
                                    
                                    ?>
                            <tr style="text-align:center;">
                                <td>
                                    <?php echo $i;?>
                                </td>
                                <td>
                                    (<?php echo $data1['puc'];?>)<br>
                                <?php echo $userdetails['first_name']." ".$userdetails['last_name'];?>
                                </td>
                                 <!-- <td>
                                    (<?php //echo $data1['stock_point_id'];?>)<br>
                                <?php //echo $userdetails1['first_name']." ".$userdetails1['last_name'];?>
                                </td> -->
                                <!--<td>
                                    <?php echo $data1['invoice_no'];?>
                                </td>-->
                               
                                <td><?php echo $data1['net_amount'];?></td>
                                  <td>
                                     <p>(Consignment No.= <?= $data1['dtdcno']?> / Delivery Status: <?php if($data1['delst']==0){ echo 'Pending';} if($data1['delst']==1){ echo '<spam style="color:red;">Dispatched</spam>';} if($data1['delst']==2){ echo 'Delivered'; }?>)</p>
                                </td>
                              <!--   <td>
                                <?php if($data1['status']==1){ ?>
                                  <a href="#" data-toggle="modal" data-target="#pro<?php echo $data1['am_id'];?>">Manage</a>
                                 <?php }else{ ?>
                                       
<spam style='color:red;'>Not Allowed</spam>

                                 <?php  } ?> 
                                 </td> -->
                                 <!--<td> 
                                   <a href="requested-product-details.php?invoice_no=<?php echo $data1['invoice_no'];?>">View Details</a>
                               </td>-->
                            <!-- <td>
                                <select onchange="window.location.href = this.value" name="updateship">
                                      <option>Select</option>
                                      
                                    <option value="update-poc-delivery-status.php?id=<?php echo $data1['am_id'];?>&invoice_no=<?php echo $data1['invoice_no'];?>&status=0"  <?php if($data1['delst']==0){ echo "selected";}?>> Pending </option>

                                    <option value="update-poc-delivery-status.php?id=<?php echo $data1['am_id'];?>&invoice_no=<?php echo $data1['invoice_no'];?>&status=1"  <?php if($data1['delst']==1){ echo "selected";}?>> Dispatched </option>
                                    
                                    <option value="update-poc-delivery-status.php?id=<?php echo $data1['am_id'];?>&invoice_no=<?php echo $data1['invoice_no'];?>&status=2" <?php if($data1['delst']==2){ echo "selected";}?>> Delivered</option>
                                   
                                </select>
                             </td>-->
                             
                             
                              <td>
                                 <?php 
                                     if($data1['delst']=='0' || $data1['delst']==''){ ?>

                                     <div data-toggle="modal" data-target="#mydeltype<?php echo $data1['am_id'];?>" class="btn btn-success" >Delivery Status</div>
<div class="modal fade" id="mydeltype<?php echo $data1['am_id'];?>" role="dialog">
    <div class="modal-dialog">
    
    
      <div class="modal-content">
        <form name="fname" method="post" action="">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal">&times;</button>
          <h4 class="modal-title">Delivery Status</h4>
        </div>
        <div class="modal-body">
        <div class="serch-wrap">
        <div class="form-wrapper cf">
          <input type="hidden" name="amid" value="<?php echo $data1['am_id'];?>">
          <input type="hidden" name="useridddd" value="<?php echo $data1['user_id'];?>">
          <input type="hidden" name="invoiceno" value="<?php echo $data1['invoice_no'];?>">
          <select class="form-control" name="del_type" id="test<?php echo $data1['user_id'];?>" required>
           <!--   <option value="">Select delivery Status</option>-->
              <option value="1">Dispatched</option>
              <!--<option value="2">Delivered</option>-->
        
          </select>
        </div> 
       <br>
        <div class="form-wrapper cf">
           <input class="form-control" name="consignment" id="consignment" type="text" placeholder="Consignment Number" required >
          </div>
         <!-- <div class="form-wrapper cf" id="bycourier3<?php echo $data1['user_id'];?>" style="display:none;">
           <input class="form-control" name="consignment" id="consignment" type="text" placeholder="Consignment Number" required >
          </div>-->
        
        </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
      
          <input type="submit" name="btndel" value="Submit" class="btn btn-success">
          </div>
          </form>
      </div>
       <script src='https://cdnjs.cloudflare.com/ajax/libs/jquery/2.1.3/jquery.min.js'></script>
    <script>
        $('#test<?php echo $data1['user_id'];?>').on('change', function() {
    //alert(this.value);
    if(this.value == "") {
    
         $('#bycourier3<?php echo $data1['user_id'];?>').hide();
    }
    if(this.value == "1") {
      
         $('#bycourier3<?php echo $data1['user_id'];?>').show();
    } 
 
   });
      </script>
      
    </div>
  </div>


                                      
                                      <?php }elseif($data1['delst']=='1'){ ?>
                                          
                                          <div data-toggle="modal" data-target="#mydeltype<?php echo $data1['am_id'];?>" class="btn btn-success" >Delivery Status</div>
<div class="modal fade" id="mydeltype<?php echo $data1['am_id'];?>" role="dialog">
    <div class="modal-dialog">
    
    
      <div class="modal-content">
        <form name="fname" method="post" action="">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal">&times;</button>
          <h4 class="modal-title">Delivery Status</h4>
        </div>
        <div class="modal-body">
        <div class="serch-wrap">
        <div class="form-wrapper cf">
          <input type="hidden" name="amid" value="<?php echo $data1['am_id'];?>">
          <input type="hidden" name="useridddd" value="<?php echo $data1['user_id'];?>">
          <input type="hidden" name="invoiceno" value="<?php echo $data1['invoice_no'];?>">
          <select class="form-control" name="del_type" id="test<?php echo $data1['user_id'];?>" required>
              <option value="">Select delivery Status</option>
              <option value="2">Delivered</option>
        
          </select>
        </div> 
       
         <!-- <div class="form-wrapper cf" id="bycourier3<?php echo $data1['user_id'];?>" style="display:none;">
           <input class="form-control" name="consignment" id="test" type="text"  placeholder="Consignment Number"  >
        </div>-->
        
        </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
      
          <input type="submit" name="btndel" value="Submit" class="btn btn-success">
          </div>
          </form>
      </div>
       <script src='https://cdnjs.cloudflare.com/ajax/libs/jquery/2.1.3/jquery.min.js'></script>
     <!-- <script>
        $('#test<?php echo $data1['user_id'];?>').on('change', function() {
           
    if(this.value == "") {
        
         $('#bycourier3<?php echo $data1['user_id'];?>').hide();
    }
    if(this.value == "1") {
        
         $('#bycourier3<?php echo $data1['user_id'];?>').hide();
    } 
 
    });
      </script>-->
      
    </div>
  </div>
                                          
                                <?php      }
                                      
                                      
                                      else{ ?>
                                        
                                         <span style='color:red;'>Not Allowed</span>      
                                        
                                     <?php } ?>
                                 </td>

                                   
                                   <td> 
                                   <?php 
                                         if($data1['payment_mode']!='Ewallet Payment'){
                                   if($data1['payment_proof_image']!=''){ ?>
                                   <a href="../franchisepanel/paymentproof/<?php echo $data1['payment_proof_image'];?>" target="_blank" class="btn btn-info">View proof</a>
                                   <?php }else{ ?>
                                       
<spam style='color:red;'>Not Uploaded</spam>

                                 <?php  }}else{ ?>

                         <spam style='color:green;'><?php echo $data1['payment_mode']; ?></spam>
                               <?php } ?>
                <!--<button value="../franchisepanel/paymentproof/<?php echo $data1['payment_proof_image'];?>" target="_blank" class="btn btn-info">View proof</button-->
                               </td>
                                 <td>
                                   
                                       <?php if($data1['status']==0){ ?>
                                       <a href="approved-frenchise-request.php?invoice_no=<?php echo $data1['invoice_no'];?>&user_id=<?php echo $data1['puc'];?>&status=1" title="Click To Approve" class="btn btn-info" onclick="return confirm('Are you sure you want to approve?');">
                                        <?php        
                                           echo 'Pending'; ?>
                                         </a> <br><br>
                                          <a href="approved-frenchise-request.php?invoice_no=<?php echo $data1['invoice_no'];?>&user_id=<?php echo $data1['puc'];?>&status=2" title="Click To Cancel" class="btn btn-danger" onclick="return confirm('Are you sure you want to Cancel?');">
                                        <?php        
                                           echo 'Cancel'; ?>
                                         </a>  
                                      <?php  }
                                       else if($data1['status']==1){ 
                                            echo '<span style="color:green;">Approved</span>';
                                      }else if($data1['status']==2){
                                            echo '<span style="color:green;">Cancelled</span>';
                                      }?>
                    
                                   </td>
     
                                   
                              <!-- <td> 
                               <?php if($userdetails['state']=='Delhi'){
                                   echo "";
                               }else{?>
                                   <a href="invoice_purchase_details.php?invoice_no=<?php echo $data1['invoice_no'];?>&user_id=<?php echo $data1['puc']?>">View Details</a>
                              <?php } ?>
                               </td>-->
                               
                                <td> 
                               <?php if($userdetails['state']=='Delhi'){ ?>
                                   <a href="invoice_purchase_details_delhi.php?invoice_no=<?php echo $data1['invoice_no'];?>&user_id=<?php echo $data1['puc']?>">View Details</a>
                             <?php  }else{?>
                                   <a href="invoice_purchase_details.php?invoice_no=<?php echo $data1['invoice_no'];?>&user_id=<?php echo $data1['puc']?>">View Details</a>
                              <?php } ?>
                               </td>
                               
                               
                            </tr>
                            
                            
                            <?php $i++;} }?>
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

</body>
</html>