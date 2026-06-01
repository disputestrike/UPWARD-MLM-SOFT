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
    $pv=$_POST['pv'];
    
     if($del_type==1 && $fullname!=''){
          
      $user_check = mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where (user_id='$fullname' || username='$fullname') and user_rank_name!='Free User'");
      $countss=mysqli_num_rows($user_check);
      if($countss=="" || $countss=='0'){ 
        header('location:new-manage-order.php?msg=You enter invalid User Id.');exit;
      }
         
     }
    
   // echo "working"; die;
    
    $urls =	"http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
    $lfj=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select net_amount,puc from amount_detail WHERE am_id='".$amid."'"));
    $total_amount=$lfj['net_amount'];
    $puc=$lfj['puc'];
    
    if (!empty($amid) && !empty($del_type)){
     mysqli_query($GLOBALS['___mysqli_ston'],"insert into manage_deliver_order(deliver_type, fullname, mobile,co_name,track_url,awb_number, invoice_no, user_id,deliver_status,deliver_date) values('$del_type','$fullname','$umobile','$co_name','$track_url','$awb_number','$invoiceno','$useridddd','0','$date') "); 
             
     $updel=mysqli_query($GLOBALS['___mysqli_ston'],"UPDATE amount_detail SET delst='2', dtdcno='1', delivery_type='".$del_type."',delivery_date='$issue_date',status='1' WHERE am_id='".$amid."'"); 
        
     mysqli_query($GLOBALS["___mysqli_ston"], "update poc_e_wallet set amount=(amount+$total_amount) where user_id='$puc'");
     mysqli_query($GLOBALS["___mysqli_ston"], "insert into puc_credit_debit (`transaction_no`,`user_id`,`credit_amt`,`debit_amt`,`admin_charge`,`receiver_id`,`sender_id`,`receive_date`,`ttype`,`TranDescription`,`Cause`,`Remark`,`invoice_no`,`product_name`,`status`,`ewallet_used_by`,`current_url`) values('$invoiceno','$puc','$total_amount','0','0','$puc','$useridddd','".date('Y-m-d')."','Ewallet Payment Shopping','Ewallet Payment Shopping','Ewallet Payment Shopping','Ewallet Payment Shopping Return','$invoiceno','Amount added in stockist wallet','0','E Wallet','$urls')");    
        
      //Message Function
     $ph=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT telephone,first_name FROM user_registration WHERE user_id='$useridddd'"));
            
     $recipient=$ph['telephone'];
     $message=urlencode("Dear Customer. your products having invoice no ".$invoiceno." has been delivered to ".$ph['first_name']." from our stockist. THANKS , SUCCESS PTH MARKETING PVT LTD");
     $curl11=curl_init();
    // curl_setopt($curl11, CURLOPT_URL, "http://msg.msgclub.net/rest/services/sendSMS/sendGroupSms?AUTH_KEY=2d712c9e2f4f353c218751eeeea05a&message=$message&senderId=SUCPTH&routeId=1&mobileNos=$recipient&smsContentType=english");
    
    // curl_exec($curl11);
    // curl_close($curl11);
     
     $amts11a = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from amount_detail where am_id='$amid'"));
    $uid=$amts11a['puc'];
    $senderid=$amts11a['user_id'];
    $invoice_no=$amts11a['invoice_no'];
    $buy_type=$amts11a['buy_type'];
    
    $urls =	"http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
    
    if($buy_type=='First Buy')
    {
        $per=3;
        $amts11=$amts11a['pp']*$per;
        $tds = $amts11*5/100;
        $deduct=$tds;
        $amount1 = $amts11-$deduct;
    }else{
        $per=0.03;
        $amts11=$amts11a['pp']*$per;
        $tds = $amts11*5/100;
        $deduct=$tds;
        $amount1 = $amts11-$deduct;
    }

    mysqli_query($GLOBALS["___mysqli_ston"], "insert into puc_credit_debit values(NULL,'$invoice_no','$uid','$amount1','0','$deduct','$uid','$senderid','$issue_date','Sales Income','Sales Income','$buy_type','$per','$invoice_no','".$amts11a['pp']."','1','Income Wallet',CURRENT_TIMESTAMP,'$urls')");

     
     if($del_type==1 && $fullname!=''){
     
     //if(!empty($del_type) && $fullname!=''){
          
      $user_check = mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where (user_id='$fullname' || username='$fullname') and user_rank_name!='Free User'");
      
      $count=mysqli_num_rows($user_check);
      $details=mysqli_fetch_array($user_check);
      $userid=$details['user_id'];
      //echo $userid; die;
      
      if($count>=1){ 
        
         if($buy_type=='First Buy')
        {
             $admin = 0;
             $amount=$pv*2;
             $tds = $amount*5/100;
          
             $deduct=$admin+$tds;
             $amount1 = $amount-$deduct;
             $income  = $amount1;
            
        }else{
            
             $admin = 0;
             $amount=$pv*0.02;
             $tds = $amount*5/100;
          
             $deduct=$admin+$tds;
             $amount1 = $amount-$deduct;
             $income  = $amount1;
        }
          
         $invoice_no = rand(1000000001,9999999999);
         $urls   = "http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
    
        // mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$income) where user_id='".$userid."'");

        // mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$userid','$income','0','$admin','$tds','$userid','Admin','$date','Delivery Benefit','Delivery Benefit','Delivery Benefit','Delivery Benefit','$invoice_no','$invoiceno','1','Income Wallet',CURRENT_TIMESTAMP,'$urls')");
      }
          
      }
      
        header('location:deliver-manage-orders.php?msg=Submitted Successfully..');exit;
    }
}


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
             
          $recipient=$ph['telephone'];
         
         if ($delst==1) {
          $message=urlencode("Dear Customer Your product having invoice no ".$rem['invoice_no']." has been dispatched Via  courier having consignment no ".$dtdcno.".");
          $curl11=curl_init();
        //curl_setopt($curl11, CURLOPT_URL, "http://msg.msgclub.net/rest/services/sendSMS/sendGroupSms?AUTH_KEY=d2d2154a15fd7ad3e2df2b74fc7a7b0&message=$message&senderId=ROOTPU&routeId=1&mobileNos=$recipient&smsContentType=english");
         // curl_exec($curl11);
        //  curl_close($curl11);
         }
          if ($delst==2) {
          $message=urlencode("Dear Customer Your product having invoice no ".$rem['invoice_no']." has been Delivered Via  courier having consignment no ".$dtdcno.".");
          $curl11=curl_init();
       // curl_setopt($curl11, CURLOPT_URL, "http://msg.msgclub.net/rest/services/sendSMS/sendGroupSms?AUTH_KEY=d2d2154a15fd7ad3e2df2b74fc7a7b0&message=$message&senderId=ROOTPU&routeId=1&mobileNos=$recipient&smsContentType=english");
         // curl_exec($curl11);
        //  curl_close($curl11);
         }

            header('location:eshop-manage-orders.php?msg=Information Updated Successfully');exit;
         }
         else
         {
            header('location:eshop-manage-orders.php?msg=Invalid action');exit;
         }
      }
      else
      {
        header('location:eshop-manage-orders.php?msg=Already Submitted');exit;
      }
   }
   else
   {
      header('location:eshop-manage-orders.php?msg=Fill The Details');exit;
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
             <!--  <div class="col-sm-12 text-right">
                  <a href="export-all-eshop-manage-orders.php" class="btn btn-success">Export in Excel</a>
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
                                 New Orders List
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
                                  Delivery Type (User Choosed)
                                </th>
                               
                               <!-- <th style="text-align:center;">
                                  Delivery Type (User Choosed)
                                </th>-->
                                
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

                              $search=mysqli_real_escape_string($GLOBALS["___mysqli_ston"], trim($_REQUEST['search']));
                              $config_query_count="SELECT count(am_id) as counter from amount_detail";
                              $config_query_record="select * from amount_detail";

                              if($search!='')
                              {
                             // echo $search;die;
                                  $config_query=" where delst='0' and (user_id LIKE '%".$search."%' || invoice_no LIKE '%".$search."%')";
                              //  $config_query=" where delst='0' and puc='1749318' and (user_id LIKE '%".$search."%' || invoice_no LIKE '%".$search."%')";
                                               
                              }else{
                               //  $config_query=" where delst='0' and puc='1749318'";
                                  $config_query=" where delst='0'";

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
                                         $order=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT order_id FROM razorpay WHERE invoice_no='".$row_config['invoice_no']."'"));

                                     
                   $product_details=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT COUNT(pd_id) as tot FROM `eshop_purchase_detail` where invoice_no='".$row_config['invoice_no']."'"));
                   $total_pro=$product_details['tot'];
                   
                   $product_del=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT COUNT(pd_id) as tot FROM `eshop_purchase_detail` where invoice_no='".$row_config['invoice_no']."' and status=1"));
                   $product_del_qty=$product_del['tot'];
                                     
                                     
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
                                     $ph=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT *FROM user_registration WHERE user_id='".$row_config['user_id']."'"));
                                     ?>
                                     <?php echo $ph['first_name'].' '.$ph['last_name'];?>
                                </td>
                               
                                 
                                 <td>
                                    <?php echo $row_config['total_amount'];?>
                                </td>
                                 <td>
                                    <?php echo $row_config['invoice_no'];?><br>
                                    <?php if($order['order_id']!=''){  echo $order['order_id'];   } ?>
                                </td>
                                  <td><?php echo date("d-m-Y", strtotime($row_config['purchase_date']) );?></td>
                                <td>
                                  (<?php echo $row_config['payment_mode'];?>) </br> <!-- <?php echo $row_config['payment_mode2'];?> -->
                                </td> 
                               <!-- <td>
                                  <?php if($row_config['payment_type']=='0'){ echo "Repurchase"; }else{ echo "First Buy"; };?> 
                                </td> -->
                                <td>
                                  <?php if($row_config['buy_type']=='Repurchase'){ echo "Repurchase"; }else{ echo "First Buy"; };?> 
                                </td>
                                
                                 <td>
                                     <p>(Delivery Type =  <?php if($row_config['delivery_type']=='1'){ echo "By Hand"; }else{ echo "By Courier"; };?>  / Delivery Status: <?php if($row_config['delst']==0){ echo 'Pending';} if($row_config['delst']==1){ echo 'Dispatched';} if($row_config['delst']==2){ echo 'Delivered'; }?>)</p>
                                </td>
                                
                                <!-- <td>
                                     <p>(Consignment No.= <?= $row_config['dtdcno']?> / Delivery Status: <?php if($row_config['delst']==0){ echo 'Pending';} if($row_config['delst']==1){ echo 'Dispatched';} if($row_config['delst']==2){ echo 'Delivered'; }?>)</p>
                                </td>-->
                            
                                 <td>
                                  <a href="update-billing.php?inv=<?php echo $row_config['invoice_no'];?>&user_id=<?php echo $row_config['user_id'];?>">Manage</a>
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
                                 <a href="eshop-invoice-details.php?invoice_no=<?php echo $row_config['invoice_no'];?>">View</a>
                                 </td>
                                 <!--  <td>
                                       <select onchange="window.location.href = this.value" name="updateship">
                                      <option>Select</option>
        <option value="update-ship.php?am_id=<?php echo $row_config['am_id'];?>&status=1"  <?php if($row_config['delst']==1){ echo "selected";}?>> Processed </option>
       
   
  </select>
                                 </td>  -->
                                <?php //if($total_pro==$product_del_qty){?>
                                 <td>
                                 <?php 
                                     if($row_config['delivery_type']=='1' || $row_config['delivery_type']=='2'){ ?>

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
              <option value="1">By Hand</option>
              <option value="2">By Courier</option>
          </select>
        </div> 
        
       <!-- <div class="form-wrapper cf" id="byhand1<?php echo $row_config['user_id'];?>" style="display:none;">
           <input class="form-control" name="fullname" id="test" type="text" placeholder="Full name" >
        </div>-->
         <div class="form-wrapper cf" id="byhand1<?php echo $row_config['user_id'];?>" style="display:none;">
           <input class="form-control" name="fullname" id="username<?php echo $row_config['am_id'];?>" type="text" onkeyup="myFunction('username<?php echo $row_config['am_id'];?>','checkuser<?php echo $row_config['am_id'];?>')" placeholder="User ID" >
           <span id="checkuser<?php echo $row_config['am_id'];?>" ></span> 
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
           <input class="form-control" name="pv" type="hidden" value="<?php echo $row_config['pp'];?>">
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
        
         $('#byhand1<?php echo $row_config['user_id'];?>').val('');
    $('#byhand2<?php echo $row_config['user_id'];?>').val('');
    $('#bycourier1<?php echo $row_config['user_id'];?>').val('');
     $('#bycourier2<?php echo $row_config['user_id'];?>').val('');
      $('#bycourier3<?php echo $row_config['user_id'];?>').val('');
      $('#username<?php echo $row_config['am_id'];?>').val('');
        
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
      
       $('#bycourier1<?php echo $row_config['user_id'];?>').val('');
     $('#bycourier2<?php echo $row_config['user_id'];?>').val('');
      $('#bycourier3<?php echo $row_config['user_id'];?>').val('');
      
  } 
  if(this.value == "2")  {
       $('#byhand1<?php echo $row_config['user_id'];?>').hide();
    $('#byhand2<?php echo $row_config['user_id'];?>').hide();
    
     $('#byhand1<?php echo $row_config['user_id'];?>').val('');
    $('#byhand2<?php echo $row_config['user_id'];?>').val('');
    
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
                                    /* if($row_config['delivery_type']=='1') 
                                        { 
                                            echo "By Hand";
                                        }*/
                                        ?>
                                       <?php 
                                    /* if($row_config['delivery_type']=='2') 
                                        { 
                                            echo "By Courier";
                                        }*/
                                        ?>
                                 </td>
                                <?php //}else{ ?>
                                <!-- <td>
                                  <span style='color:red;'>Not Allowed</span>      
                                 </td>-->
                                <?php //} ?>
                                 
                                 
                                
 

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
    
    
<script>
function myFunction(username,showss) {
 // var x = document.getElementById("username");
 // console.log(username);
    //$(this).val($(this).val().replace(/\s/g, ''));
    var username = $("#"+username).val();
    //console.log(username);
    if(username.length < 6){$("#checkuser").html('');return;}
    if(username.length >= 6){
    $("#checkuser").html('<img src="../dashboard/images/preloader.gif" />');
    $.post('user_check.php', {'username':username}, function(data) {
      
     // $("#checkuser").html(data);
    $("#"+showss).html(data);
        
    });
    }
    
}
</script>
    

</body>
</html>