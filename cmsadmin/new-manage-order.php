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
    $email=$_POST['email'];
    $address=$_POST['address'];
    $csp=$_POST['csp'];
    $country=$_POST['country'];
    
    $co_name=$_POST['co_name'];
    $track_url=$_POST['track_url'];
    $awb_number=$_POST['awb_number'];
    $useridddd=$_POST['useridddd'];
    $invoiceno=$_POST['invoiceno'];
    $issue_date=date("Y-m-d");
    $pv=$_POST['pv'];
     
    
    if ($del_type == '1')
    {
        $deliveryMethod = 'Office Pickup';
    } 
    else 
    {
        $deliveryMethod = 'By Shipping';
    }
    
     if($del_type==1 && $fullname!=''){
          
      $user_check = mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where (user_id='$fullname' || username='$fullname') and user_rank_name!='Free User'");
      $countss=mysqli_num_rows($user_check);
      $user_rec=mysqli_fetch_assoc($user_check);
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

    $user_check1 = mysqli_query($GLOBALS["___mysqli_ston"], "select * from manage_deliver_order where invoice_no='$invoiceno'");

    $countss1=mysqli_fetch_assoc($user_check1);
    $updel=mysqli_query($GLOBALS['___mysqli_ston'],"UPDATE amount_detail SET delst='2', dtdcno='$awb_number', delivery_type='".$del_type."',delivery_date='$issue_date',status='1' WHERE am_id='".$amid."'"); 
        
    }
    
    require '../mailer/PHPMailerAutoload.php';

                    //Create a new PHPMailer instance
                    $mail = new PHPMailer;
                    //Tell PHPMailer to use SMTP
                    $mail->isSMTP();
                    //Enable SMTP debugging
                    // 0 = off (for production use)
                    // 1 = client messages
                    // 2 = client and server messages
                    $mail->SMTPDebug = 2;
                    
                    //Ask for HTML-friendly debug output
                    $mail->Debugoutput = 'html';
                    
                    //Set the hostname of the mail server
                    $mail->Host = "mail.smtp2go.com";
                    
                    //Set the SMTP port number - likely to be 25, 465 or 587
                    $mail->Port = 2525;
                    
                    //Whether to use SMTP authentication
                    $mail->SMTPAuth = true;
                    
                    //Username to use for SMTP authentication
                    $mail->Username = "REMOVED-rotate-this-credential";
                    
                    //Password to use for SMTP authentication
                    $mail->Password = "REMOVED-rotate-this-credential";
                    
                    $mail->SMTPSecure = 'tls';
                    
                    //Set who the message is to be sent from
                    $mail->setFrom('welcome@upwardint.com', 'Upward International');
                    //Set an alternative reply-to address
                    //Set who the message is to be sent to
                    $mail->addAddress($email, 'Upward International');
                    // $mail->addAddress('ellen@example.com');               // Name is optional
                    $mail->addReplyTo($email, 'Upward International');
                    
                    $mail->WordWrap = 50;                                 // Set word wrap to 50 characters
                    $mail->isHTML(true);                                  // Set email format to HTML
                    
                    $mail->Subject = 'PRODUCT HAS SHIPPED';
                    $mail->Body    = '<!DOCTYPE html>
                    <html>
                      <head>
                        <title>SHIPPED INFORMATION</title>
                        <link rel="stylesheet" href="styles.css" />
                      </head>
                      <body>
                          <table style="max-width:600px">
                    <tbody>
                    
                    <tr style="background-color:#ffffff" cellpadding="20px">
                    <td colspan="2">
                    <center>
                    <a href="https://upwardint.com/" rel="noreferrer" target="_blank" data-saferedirecturl="https://www.google.com/url?q=https://upwardint.com/&amp;source=gmail&amp;ust=1699107184321000&amp;usg=AOvVaw0AkezBeHrBKeuAtKfq_Q43"><img src="https://upwardint.com/images/Email_logo.png" width="30%" class="CToWUd" data-bit="iit"></a>
                    </center>
                    </td>
                    </tr>
                    
                    <tr>
                        <td>
                            <h4>We Appreciate Your Business!</h4>
                            
                            <p>Dear '.$fullname.',</p>
                           
                            <p>Thank you for choosing UPWARD Biotechnology International! You can keep track of your order&#39;s status by logging into your account.</p>
                        </td>
                      </tr>
                    	
                    <td>
                    	<p>
                    	   If you have any questions regarding your order, please don&#39;t hesitate to contact us at salessupport@upwardint.com.
                    	</p>
                    	<p>
                    	   Below is your shipping confirmation. We appreciate your business!
                    	</p>
                    	</td>	
                   
                    <tr>
                    <td colspan="2">
                    <center>
                    	
                    	<p style="line-height:1.5em">
                    		Upward Biotechnology International<br>
                    		<a href="mailto:support@upwardint.com" rel="noreferrer" target="_blank">support@upwardint.com</a> <br>
                    	</p>
                    	<h2>Shipment Details:</h2>
                    	
                    	<p style="line-height:1.5em">
                    		Shipment #:  '.$awb_number.'
                    	</p>
                    	<p style="line-height:1.5em">
                    		Order #: '.$invoiceno.'
                    	</p>
                    	<p style="line-height:1.5em">
                    	<br>
                    	Shipped By: '.$co_name.": ".$awb_number.'
                    	</p>
                    </center>	
                    </td>	
                    </tr>
                    
                    <tr>
                    <td colspan="2">
                    <br> 
                    <table style="text-align:left" width="100%">
    				<th>
                    <br />'.$fullname.'
    				<br />'.$address.'
    				<br />'.$csp.'
    				<br />'.$country.'
    				<br />Phone: '.$umobile.'
    				</th>
                    
                    <th>
                    <br />Shipping Method:
				    <br />- '.$deliveryMethod.'
				    </th>
				    </table>
                    </td>
                    </tr>
                    
                    <tr>
                    <td colspan="2">
                    <center>
                    	<p> Items Ordered: </p>
                    	<table style="text-align:left" width="100%">
                    			<tbody>
                    			<tr>
                    				<th>#</th>
                    				<th>Item</th>
                    				<th>$</th>
                    				<th>Qty</th>
                    			</tr>';
                                 $query1=mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_purchase_detail where invoice_no='$invoiceno'");
                                while($upli=mysqli_fetch_array($query1))
                                {
                                    $i++;
                                    $product_name=$upli['product_name'];
                                    $product_price=$upli['net_price'];
                                    $product_pv=$upli['bv'];
                                    $product_qty=$upli['quantity'];
                                     $mail->Body  .='<tr>
                                        <td>'.$i.'</td>
                                        <td>'.$product_name.'</td>
                                        <td>'.$product_price.'</td>
                                        <td>'.$product_qty.'</td>
                                        </tr>';
                            
                                }
                                $mail->Body  .='</tbody>
                    	</table>
                    	<p>Thank you once again for your business.</p>
                    </center>	
                    </td>
                    </tr>
                    	
                    <tr style="background-color:#f8f8f8">
                    <td colspan="2">
                    <center>
                    <br>
                    <strong><h5 style="font-family:roboto,sans-serif;font-weight:500;font-size:14px">Best Regards,<br>
                    <br>Upward Biotechnology International
                    <br>13030 Strike Gold Boulevard
                    <br>Frisco, TX 75035
                    <br>United States
                    <br>Phone: +1 (855) 2UP-WARD (855) 287-9273)<br>
                    <a href="mailto:support@upwardint.com" rel="noreferrer" target="_blank">Email: support@upwardint.com</a></h5></strong>
                    <br>
                    <p style="font-family:roboto,sans-serif;font-size:14px;font-weight:350;line-height:1.3">© 2023 All rights Reserved<br>
                    	Upward Biotechnology International, LLC<br>
                    	13030 Strike Gold Boulevard,<br>
                    	Frisco, TX 75035<br>
                    	United States</p>
                    <br>
                    <a href="https://www.facebook.com/" rel="noreferrer" target="_blank" data-saferedirecturl="https://www.google.com/url?q=https://www.facebook.com/&amp;source=gmail&amp;ust=1699107184321000&amp;usg=AOvVaw1ZXckMTL2tHLI6jeMaq6VT"><img src="https://ci4.googleusercontent.com/proxy/eQGT5ACUs7CX3JVCstzjHPzpBzd48hU32645fMAwzGY0bpsAwmcPrm017IBX8O6IroK-IS_8fFyW_5KMLiFrcZSYg4UCXw=s0-d-e1-ft#https://cdn-icons-png.flaticon.com/512/59/59439.png" alt="Facebook" style="width:20px" class="CToWUd" data-bit="iit"></a> &nbsp;&nbsp;&nbsp;
                    <a href="https://www.instagram.com/" rel="noreferrer" target="_blank" data-saferedirecturl="https://www.google.com/url?q=https://www.instagram.com/&amp;source=gmail&amp;ust=1699107184321000&amp;usg=AOvVaw3YviylsPe8sOiUnvgDlit2"><img src="https://ci6.googleusercontent.com/proxy/GIk5nq64XcU_-L9UveOFe58voIUpADWzc4hqOI6-oINo7MwrJDLoUIWA86BEOdokhXPQQzxCO6M5JHq0ZVarZGpdWZ1TMA=s0-d-e1-ft#https://cdn-icons-png.flaticon.com/512/87/87390.png" alt="Instagram" style="width:20px" class="CToWUd" data-bit="iit"></a>&nbsp;&nbsp;&nbsp;
                    <a href="https://www.youtube.com/" rel="noreferrer" target="_blank" data-saferedirecturl="https://www.google.com/url?q=https://www.youtube.com/&amp;source=gmail&amp;ust=1699107184321000&amp;usg=AOvVaw3K_xDP1Z6TVPSmV2jTHVnc"><img src="https://ci5.googleusercontent.com/proxy/y41nUJb9gVyu37jOAbTsMnd03JyFmq-g7hX6AyBQ7bF0d6Bd6DW2zb2rwundtlGDloDGtfTpMFS-IA0nKpon_yozBfhyRRC1O24=s0-d-e1-ft#https://cdn-icons-png.flaticon.com/512/1384/1384028.png" alt="Youtube" style="width:20px" class="CToWUd" data-bit="iit"></a><font color="#888888"><br>
                    
                    <p></p>
                    </font>
                    </center>
                    </td>
                    </tr>
                    </tbody>
                    </table>
                    </body>
                    </html>';
                    $mail->AltBody = 'This is the body in plain text for non-HTML mail clients';
                    
                //   print_r($email.''.$mail->ErrorInfo);die;
                    
                    if(!$mail->send()) {
                        echo 'Message could not be sent.';
                        echo 'Mailer Error: ' . $mail->ErrorInfo;
                    } else {
                        echo 'Message has been sent';
                    }
                    header('location:new-manage-order.php?msg=Product has been sent successfully.');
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
             <div class="row">
             <!--   <div class="col-md-12">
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
                  <a href="export-all-eshop-manage-orders.php" class="btn btn-success">Export in Excel</a>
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
                                  <form name="widget" method="post"  action="">
                                   <div class="search-name" style="float: right; margin-bottom:20px;"> <strong> Search Here</strong> <strong>:</strong>
        <input type="text" name="search" class="input" maxlength="200" value="<?=$search;?>" />
        <input type="submit" name="submit"  value="submit" class="btn btn-success" />
      </div>
      </form>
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
                                   Amount (<?=CURRENCY?>)
                                </th>
                                <!-- <th style="text-align:center;">-->
                                <!--  PV-->
                                <!--</th>-->
                                 <th style="text-align:center;">
                                   Invoice No
                                </th>
                                 <th style="text-align:center;">
                                   Date
                                </th>
                                 <th style="text-align:center;">
                                   Autoship (Yes/No)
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
                              
                             <!-- <th style="text-align:center;">
                                  Delivery Type
                                 (Admin Choosed)
                                </th>-->
                                 <!--<th style="text-align:center;">
                                  Activation Status
                                </th>-->
                                 <th style="text-align:center;">
                                   Action
                                </th>

                                
                                
                            </tr>
                            </thead>
                            <tbody>
                            <?php 
                              $i=1;
                              if($admincnt['country']=='All'){
                                  $search=mysqli_real_escape_string($GLOBALS["___mysqli_ston"], trim($_REQUEST['search']));
                                  $config_query_count="SELECT count(am_id) as counter from amount_detail";
                                      $config_query_record="select * from amount_detail";
                                  if($search!='')
                                  {
                                      $config_query=" where delst='0' and (user_id LIKE '%".$search."%' || invoice_no LIKE '%".$search."%')";
                                  //  $config_query=" where delst='0' and puc='1749318' and (user_id LIKE '%".$search."%' || invoice_no LIKE '%".$search."%')";
                                                   
                                  }else{
                                      $config_query=" where delst='0'";
    
                                  }
                                  $config_query.=" order by am_id Desc";
                              }else{
                                    $search=mysqli_real_escape_string($GLOBALS["___mysqli_ston"], trim($_REQUEST['search']));
                                    $config_query_count="SELECT count(ad.am_id) as counter from amount_detail ad inner join user_registration ur on ad.user_id=ur.user_id where $countrywh";
                                    // echo "select * from amount_detail ad inner join user_registration ur on ad.user_id=ur.user_id $country";
                                    $config_query_record="select ad.* from amount_detail ad inner join user_registration ur on ad.user_id=ur.user_id where $countrywh";
                                  if($search!='')
                                  {
                                      $config_query="and ad.delst='0' and (ad.user_id LIKE '%".$search."%' || ad.invoice_no LIKE '%".$search."%')";
                                  //  $config_query=" where delst='0' and puc='1749318' and (user_id LIKE '%".$search."%' || invoice_no LIKE '%".$search."%')";
                                                   
                                  }else{
                                      $config_query="and ad.delst='0'";
                                  }
                                  $config_query.=" order by ad.am_id Desc";
                              }
                                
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
                                <!--<td>
                                    <?php echo $row_config['pp'];?>
                                </td>-->
                                 <td>
                                    <?php echo $row_config['invoice_no'];?><br>
                                    <?php if($order['order_id']!=''){  echo $order['order_id'];   } ?>
                                </td>
                                  <td><?php echo date("d-m-Y", strtotime($row_config['purchase_date']) );?></td>
                                <td>
                                  <?php if($row_config['autoship']=='1'){ echo "yes"; }else{ echo "No"; };?> 
                                </td>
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
                                     //if($row_config['delivery_type']=='1' || $row_config['delivery_type']=='2'){ ?>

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
          <input class="form-control" name="email" type="hidden" value="<?php echo $ph['email'];?>">
          <input class="form-control" name="fullname" type="hidden" value="<?php echo $ph['first_name'].' '.$ph['last_name'];?>">
           <input class="form-control" name="umobile" type="hidden" value="<?php echo $ph['telephone'];?>">
           <input class="form-control" name="address" type="hidden" value="<?php echo $ph['address'];?>">
           <input class="form-control" name="csp" type="hidden" value="<?php echo $ph['city'].' '.$ph['state'].' '.$ph['zipcode'];?>">
           <input class="form-control" name="country" type="hidden" value="<?php echo $ph['country'];?>">
          <input type="submit" name="btndel" value="DELIVER" class="btn btn-success">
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


                                      
                                      <?php //} ?>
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