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

if(isset($_POST['btndel'])){
    $date=date('Y-m-d');
    $amid=$_POST['amid'];
    $del_type=$_POST['del_type'];
    $fullname=$_POST['fullname'];
    $umobile=$_POST['umobile'];
    $co_name=$_POST['co_name'];
    $track_url=$_POST['track_url'];
    $awb_number=$_POST['awb_number'];
    $useridddd=$_POST['useridddd'];
    $invoiceno=$_POST['invoiceno'];
    $issue_date=date("Y-m-d");
    
    if (!empty($amid) && !empty($del_type)){
        mysqli_query($GLOBALS['___mysqli_ston'],"insert into manage_deliver_order(deliver_type, fullname, mobile,co_name,track_url,awb_number, invoice_no, user_id,deliver_status,deliver_date) values('$del_type','$fullname','$umobile','$co_name','$track_url','$awb_number','$invoiceno','$useridddd','0','$date') "); 
             
        $updel=mysqli_query($GLOBALS['___mysqli_ston'],"UPDATE guest_amount_detail SET delst='1', dtdcno='1', delivery_type='".$del_type."',delivery_date='$issue_date' WHERE am_id='".$amid."'"); 
        header('location:new-manage-order.php?msg=Submitted Successfully..');exit;
    }
}

if(isset($_POST['ordsearch'])){
    $ordsearch = $_POST['conos'];
    
    $queryc=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "Select invoice_no from phonepe where order_id='$ordsearch'"));
    $invoicen = $queryc['invoice_no'];
    //var_dump($invoicen); die;
}

if (isset($_POST['cono']))
{
   $adid=$_POST['adid'];
   $dtdcno=$_POST['dtdcno'];
   $delst=$_POST['delst'];

   if (!empty($dtdcno) && !empty($delst))
   {
      $chk=mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM guest_amount_detail WHERE am_id='".$adid."' ");
      $count=mysqli_num_rows($chk);
      if ($count>0)
      {
         $upq=mysqli_query($GLOBALS['___mysqli_ston'],"UPDATE guest_amount_detail SET dtdcno='".$dtdcno."',delst='".$delst."' WHERE am_id='".$adid."'");
         if ($upq)
         {
            $rem=mysqli_fetch_array($chk);
             $ph=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT telephone FROM guest_registration WHERE user_id='".$rem['user_id']."'"));
             //Message Function
             
    $recipient=$ph['telephone'];
         
         if ($delst==1) {
          $message=urlencode("Dear Customer Your product having invoice no ".$rem['invoice_no']." has been dispatched Via  courier having consignment no ".$dtdcno.".");
          $curl11=curl_init();
        curl_setopt($curl11, CURLOPT_URL, "http://msg.msgclub.net/rest/services/sendSMS/sendGroupSms?AUTH_KEY=d2d2154a15fd7ad3e2df2b74fc7a7b0&message=$message&senderId=ROOTPU&routeId=1&mobileNos=$recipient&smsContentType=english");
          curl_exec($curl11);
          curl_close($curl11);
         }
          if ($delst==2) {
          $message=urlencode("Dear Customer Your product having invoice no ".$rem['invoice_no']." has been Delivered Via  courier having consignment no ".$dtdcno.".");
          $curl11=curl_init();
        curl_setopt($curl11, CURLOPT_URL, "http://msg.msgclub.net/rest/services/sendSMS/sendGroupSms?AUTH_KEY=d2d2154a15fd7ad3e2df2b74fc7a7b0&message=$message&senderId=ROOTPU&routeId=1&mobileNos=$recipient&smsContentType=english");
          curl_exec($curl11);
          curl_close($curl11);
         }

            header('location:guest-eshop-manage-orders.php?msg=Information Updated Successfully');exit;
         }
         else
         {
            header('location:guest-eshop-manage-orders.php?msg=Invalid action');exit;
         }
      }
      else
      {
        header('location:guest-eshop-manage-orders.php?msg=Already Submitted');exit;
      }
   }
   else
   {
      header('location:guest-eshop-manage-orders.php?msg=Fill The Details');exit;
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
    <section>
        <?php include("sidebar.php");?>
        <div class="body-content" >
            <?php include("top-menu.php");?>
            <div class="page-head">
            <h3>Dashboard</h3>
            <?php include("top-menu1.php");?>
            <div class="wrapper">
              <div class="row">
                <div class="col-sm-12 text-center">
                 <h3 style="color: green;"> <?php echo urldecode(@$_GET['msg']);?> </h3>                    
                </div>
              </div><br/>
              <div class="row">
                <div class="col-md-12">
                  <form name="tree" method="post" autocomplete="off">
                    <div class='col-md-4'>
                      <input name="conos" type="text" placeholder="Enter Order ID" class="form-control" value="<?=$ordsearch?>">
                    </div>
                    <div class="col-md-3">
                      <input type="submit" name="ordsearch" value="Submit" class="btn btn-success">
                    </div>           
                  </form>
                </div>
            </div>
               <div class="col-sm-12 text-right">
                  <a href="export-all-eshop-manage-orders.php" class="btn btn-success">Export in Excel</a>
                  </div>
<div class="col-sm-12 text-right">
     <form name="widget" method="post"  action="">
                                   <div class="search-name" style="float: right; margin-bottom:20px;color:#000;"> <strong> Search Here</strong> <strong>:</strong>
        <input type="text" name="search" class="input" maxlength="200" value="<?=$search;?>" />
        <input type="submit" name="submit"  value="submit" class="btn btn-success" />
      </div>
      </form> 
</div>
                <div class="row">
                    <div class="col-sm-12">
                        <section class="panel">
                            <header class="panel-heading ">
                                 New Orders List
                                <span class="tools pull-right">
                                    <a class="fa fa-repeat box-refresh" href="javascript:;"></a>
                                    <a class="t-close fa fa-times" href="javascript:;"></a>
                                </span>
                            </header>
                            <div class="table-responsive">
                                  
                           <table border="1px" class="table table-bordered table-hover role" style="background:#FFF; border-color:#000;">
                            <thead>
                            <tr style="text-align:center;">
                                <th style="text-align:center;">
                                    S.No
                                </th>
                                <th style="text-align:center;">
                                    Purchaser
                                </th>    
                                <th style="text-align:center;">
                                    Full Name 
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
                                 <th style="text-align:center;">
                                   Payment Type
                                </th> 
                               <th style="text-align:center;">
                                   Purchase Type
                                </th> 
                               
                                <th style="text-align:center;">
                                  Delivery Details
                                </th>
                                <th style="text-align:center;">
                                  Delivery Type
                                </th>
                                 <th style="text-align:center;">
                                    Address Manage
                                </th>
                                <!--<th style="text-align:center;">-->
                                <!--  Deliver Status-->
                                <!--</th>-->
                                <th style="text-align:center;">
                                   View Invoice
                                </th>
                              
                              <th style="text-align:center;">
                                  Delivery Type
                                 (Admin Choosed)
                                </th>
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
                                if($invoicen!=''){
                                    $invoicen1 = " and invoice_no LIKE '%".$invoicen."%' ";
                                }
                                
                               if($admincnt['country']=='All'){
                                   $search=mysqli_real_escape_string($GLOBALS["___mysqli_ston"], trim($_REQUEST['search']));
                                  $config_query_count="SELECT count(am_id) as counter from guest_amount_detail ";
                                  $config_query_record="select * from guest_amount_detail ";
                               }else{
                                  $search=mysqli_real_escape_string($GLOBALS["___mysqli_ston"], trim($_REQUEST['search']));
                                  $config_query_count="SELECT count(gmt.am_id) as counter from guest_amount_detail gmt inner join user_registration ur on gmt.user_id=ur.user_id $country";
                                  $config_query_record="select gmt.* from guest_amount_detail gmt inner join user_registration ur on gmt.user_id=ur.user_id $country"; 
                               }
                               
                            //   $search=mysqli_real_escape_string($GLOBALS["___mysqli_ston"], trim($_REQUEST['search']));
                            //   $config_query_count="SELECT count(am_id) as counter from guest_amount_detail ";
                            //   $config_query_record="select * from guest_amount_detail ";
                             // echo $config_query_record; die;

                              if($search!='')
                              {
                             // echo $search;die;

                                $config_query=" where delst='0' and user_id LIKE '%".$search."%' || invoice_no LIKE '%".$search."%' and puc='' and payment_mode!='Shopping Wallet'";
                                               
                              }else{
                                 $config_query=" where delst='0' and (puc IS NULL || puc='' || puc='1749318') and payment_mode!='Shopping Wallet' $invoicen1";

                              }
                              
                            
                                $config_query.=" order by am_id Desc";
                                $config_query_count.= $config_query;  
                                $config_query_record.= $config_query; 
                                //echo $config_query_record;die;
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
                                      $userdeailss=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"select * from guest_shipping_billing_address where invoiceno='".$row_config['invoice_no']."' AND userid='".$row_config['user_id']."' ORDER BY ID DESC LIMIT 1"));
                                         $zam=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT user_status,user_rank_name FROM guest_registration WHERE user_id='".$row_config['user_id']."'"));
                                         $order=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT order_id FROM phonepe WHERE invoice_no='".$row_config['invoice_no']."'"));
                                        
                                        $gettransferedorder = mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"Select * from amount_detail_admin_transfer where invoice_no='".$row_config['invoice_no']."'"));
                                        
                                        $pucd = $gettransferedorder['puc'];
                                        if($pucd){
                                            $pucdeailss=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"select * from poc_registration where user_id='$pucd'"));
                                            $pucfname = $pucdeailss['first_name'];
                                            $puclname = $pucdeailss['last_name'];
                                        }
                                        
                                      ?>
                            <tr style="text-align:center;">
                                <td>
                                    <?php echo $sno;?>
                                </td>
                                <td>
                                    <?php echo $row_config['user_id'];?>
                                </td>

                                <td>
                                    <?php
                                     $ph=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM guest_registration WHERE user_id='".$row_config['user_id']."'"));
                                     ?>
                                     <?php echo $ph['first_name'].' '.$ph['last_name'];?>
                                </td>
                               
                                 
                                 <td>
                                    <?php echo $row_config['total_amount'];?>
                                </td>
                                 <td>
                                    <?php echo $row_config['invoice_no'];?><br>
                                    <?php if($order['order_id']!=''){  echo $order['order_id'];   } ?>
                                    <?php if($gettransferedorder['user_id']!=''){ ?>
                                        <strong>Stockist: </strong><?= $pucfname;?> <br>
                                        <strong>Transfer Date: </strong> <?= $gettransferedorder['date'];?>
                                    <?php } ?>
                                </td>
                                 <td>
                                    <?php echo $row_config['payment_date'];?>
                                </td>
                                <td>
                                  (<?php echo $row_config['payment_mode'];?>) </br> <!-- <?php echo $row_config['payment_mode2'];?> -->
                                </td> 
                                <td>
                                  <?php if($row_config['purchase_type']=='0'){ echo "Repurchase"; }else{ echo "First Buy"; };?> 
                                </td> 
                               
                                 <td>
                                     <p>(Consignment No.= <?= $row_config['dtdcno']?> / Delivery Status: <?php if($row_config['delst']==0){ echo 'Pending';} if($row_config['delst']==1){ echo 'Dispatched';} if($row_config['delst']==2){ echo 'Delivered'; }?>)</p>
                                </td>
                                <td>
                                     <?php if($row_config['delivery_charge'] > 0){ echo 'By Courier';} else{ echo 'By Hand';} ?>
                                </td>
                                 <td>
                                  <a href="guest-update-billing.php?inv=<?php echo $row_config['invoice_no'];?>&user_id=<?php echo $row_config['user_id'];?>">Manage</a>
                                 </td>
                                <!--  <td>
                                    
                                     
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
                                 <!--<a href="invoice_details123?id=<?php echo $row_config['am_id'];?>&invoice_no=<?php echo $row_config['invoice_no'];?>"><?php echo $row_config['invoice_no'];?></a>-->
                                 <a href="eshop-invoice-details-cust.php?invoice_no=<?php echo $row_config['invoice_no'];?>">View</a>
                                 </td>
                                 <!--  <td>
                                       <select onchange="window.location.href = this.value" name="updateship">
                                      <option>Select</option>
        <option value="update-ship.php?am_id=<?php echo $row_config['am_id'];?>&status=1"  <?php if($row_config['delst']==1){ echo "selected";}?>> Processed </option>
       
   
  </select>
                                 </td>  -->

                                 <td>
                                 <?php 
                                     if($delivery_type['deliver_type']=='0' || $delivery_type['deliver_type']==''){ ?>

                                     <div data-toggle="modal" data-target="#mydeltype<?php echo $row_config['am_id'];?>" class="btn btn-success" >Delivery Type</div>
<div class="modal fade" id="mydeltype<?php echo $row_config['am_id'];?>" role="dialog">
    <div class="modal-dialog">
    
      <!-- Modal content-->
      <div class="modal-content">
        <form name="fname" method="post" action="">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal">&times;</button>
          <h4 class="modal-title">Delivery Type</h4>
        </div>
        <div class="modal-body">
        <div class="serch-wrap">
        <div class="form-wrapper cf">
          <input type="hidden" name="amid" value="<?php echo $row_config['am_id'];?>">
          <input type="hidden" name="useridddd" value="<?php echo $row_config['user_id'];?>">
          <input type="hidden" name="invoiceno" value="<?php echo $row_config['invoice_no'];?>">
          <select class="form-control" name="del_type" id="test<?php echo $row_config['user_id'];?>" required>
              <option value="">Select delivery type</option>
              <option value="1" >By Hand</option>
              <option value="2">By Courier</option>
          </select>
        </div> 
        
        <div class="form-wrapper cf" id="byhand1<?php echo $row_config['user_id'];?>" style="display:none;">
           <input class="form-control" name="fullname" id="test" type="text" placeholder="Full name" >
        </div>
        
         <div class="form-wrapper cf" id="byhand2<?php echo $row_config['user_id'];?>" style="display:none;">
           <input class="form-control" name="umobile" id="test" type="number"  placeholder="Contact"  >
        </div>
        
        
          <div class="form-wrapper cf" id="bycourier1<?php echo $row_config['user_id'];?>" style="display:none;">
           <input class="form-control" name="co_name" id="test" type="text"  placeholder="Courier Name"  >
        </div>
        
          <div class="form-wrapper cf" id="bycourier2<?php echo $row_config['user_id'];?>" style="display:none;">
           <input class="form-control" name="track_url" id="test" type="text"  placeholder="Tracking url"  >
        </div>
        
          <div class="form-wrapper cf" id="bycourier3<?php echo $row_config['user_id'];?>" style="display:none;">
           <input class="form-control" name="awb_number" id="test" type="text"  placeholder="AWB Number"  >
        </div>
        
        </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
          <!-- <button type="button" class="btn btn-primary" data-dismiss="modal">Submit</button> -->
          <input type="submit" name="btndel" value="Submit" class="btn btn-success">
          </div>
          </form>
      </div>
       <script src='https://cdnjs.cloudflare.com/ajax/libs/jquery/2.1.3/jquery.min.js'></script>
      <script>
        $('#test<?php echo $row_config['user_id'];?>').on('change', function() {
    //alert( this.value ); // or $(this).val()
    if(this.value == "") {
         $('#byhand1<?php echo $row_config['user_id'];?>').hide();
    $('#byhand2<?php echo $row_config['user_id'];?>').hide();
    $('#bycourier1<?php echo $row_config['user_id'];?>').hide();
     $('#bycourier2<?php echo $row_config['user_id'];?>').hide();
      $('#bycourier3<?php echo $row_config['user_id'];?>').hide();
    }
  if(this.value == "1") {
    $('#byhand1<?php echo $row_config['user_id'];?>').show();
    $('#byhand2<?php echo $row_config['user_id'];?>').show();
    $('#bycourier1<?php echo $row_config['user_id'];?>').hide();
     $('#bycourier2<?php echo $row_config['user_id'];?>').hide();
      $('#bycourier3<?php echo $row_config['user_id'];?>').hide();
  } 
  if(this.value == "2")  {
       $('#byhand1<?php echo $row_config['user_id'];?>').hide();
    $('#byhand2<?php echo $row_config['user_id'];?>').hide();
    $('#bycourier1<?php echo $row_config['user_id'];?>').show();
     $('#bycourier2<?php echo $row_config['user_id'];?>').show();
      $('#bycourier3<?php echo $row_config['user_id'];?>').show();
   
  }
});
      </script>
      
    </div>
  </div>


                                      
                                      <?php } ?>
                                          <?php 
                                     if($delivery_type['deliver_type']=='1') 
                                        { 
                                            echo "By Hand";
                                        }
                                        ?>
                                       <?php 
                                     if($delivery_type['deliver_type']=='2') 
                                        { 
                                            echo "By Courier";
                                        }
                                        ?>
                                 </td>

                                 
                                 
                                
 

  <div class="modal fade" id="myModal1<?php echo $row_config['am_id'];?>" role="dialog">
                                       <form method="POST">
                                    <div class="modal-dialog">
                                      <!-- Modal content-->
                                      <div class="modal-content" style="max-width: 400px;margin: auto;">
                                        <div class="modal-header">
                                          <button type="button" class="close" data-dismiss="modal">&times;</button>
                                          <h2 class="modal-title" style="text-align:center;">UPLOAD PAYMENT PROOF</h2>
                                        </div>
                              
                               
                                        <div class="modal-body">
                                              
                           <div class="form-group">
                       <input type="text" class="form-control" value="<?php echo $row_config['transactionid'];?>" readonly>
                              </div> 
                              
                              <strong>Payment Slip</strong>
                                     <div class="form-group">
                                 <h2 class="modal-title" style="text-align:center;">Payment Slip</h2>
                      <img src="../dashboard/<?php echo $row_config['pay_slip'];?>" width="100%"; height="419px;">
                              </div>    
                                <input type="hidden" name="adid" value="<?php echo $row_config['am_id'];?>">
                                        </div>
                                   
                                      </div>
                                      
                                    </div>  
                                    </form>
                                  </div>
                                 

                            
                                                              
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