<?php 
ob_start();
include("../lib/config.php");

unset($_SESSION['otp']);
unset($_SESSION['flash_msg']);

$idd = $_SESSION['puc_user_id'];
$f=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from poc_registration where (user_id='$idd' OR username='$idd')"));
$userid=$f['user_id'];

$id=$_GET['id'];
$status=$_GET['status'];
$issue_date=date("Y-m-d");

$urls   =   "http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
if($status==1){

 $chk=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM  amount_detail WHERE am_id='".$_GET['id']."'"));
 
 $product_data=mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `eshop_purchase_detail` where invoice_no='".$chk['invoice_no']."'");
 $qty=0;
        
          while($data_load=mysqli_fetch_array($product_data)){

                 $product_qty=$data_load['quantity'];

                $poc_product_details=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `poc_product` where puc='$userid' and product_id='".$data_load['p_id']."'"));

                $poc_product_details1=$poc_product_details['qty']-$product_qty;

                if ($poc_product_details1>=0) {
                   $qty=$qty+$product_qty;
                }

             }
             
 $poc_produ=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(quantity) as qtya FROM `eshop_purchase_detail` where invoice_no='".$chk['invoice_no']."'"));

 if ($poc_produ['qtya']==$qty) {

 }else{
    header("location:puc-pending-purchaseinvoice-report.php?msg=Stock Not Available!");
    exit;
 }



       $product_data12=mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `eshop_purchase_detail` where invoice_no='".$chk['invoice_no']."'");
       $qty=0;
       while($data_loadss=mysqli_fetch_array($product_data12)){
           
           $product_qtyass=$data_loadss['quantity'];

           mysqli_query($GLOBALS["___mysqli_ston"], "update poc_product set qty=(qty-$product_qtyass) where puc='$userid' and product_id='".$data_loadss['p_id']."'");
       }   


// echo $r="update amount_detail set delst='2',dtdcno='1',status='1',delivery_date='$issue_date',shipping_status='$status' where am_id='$id'";

mysqli_query($GLOBALS["___mysqli_ston"], "update amount_detail set delst='2',dtdcno='1',status='1',delivery_date='$issue_date',shipping_status='$status' where am_id='$id'");

//die;
/*header("location:puc-purchaseinvoice-report.php?msg=Status Updated!");*/
header("location:puc-purchaseinvoice-report.php?msg=Status Updated!");
}else{
    header("location:puc-pending-purchaseinvoice-report.php?msg=Status Not Updated!");
}
?>