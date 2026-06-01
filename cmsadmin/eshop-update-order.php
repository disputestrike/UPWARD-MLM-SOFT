<?php 
include("../lib/config.php");
if(isset($_POST['invoice_number'])){
    $invoice = $_POST['invoice_number'];
    $Courier_no = $_POST['dtdcno'];
    $status = $_POST['status']; 
    /*$Courier_campany = $_POST['Courier_campany']; */
    /*$docet = $_POST['docet'];*/
    
    //echo "update amount_detail set dtdcno='".$Courier_no."',description='".$docet."',purchase_type='".$status."' where invoice_no='".$invoice."'";die;
    mysqli_query($GLOBALS["___mysqli_ston"],"update amount_detail set dtdcno='".$Courier_no."',delst='".$status."' where invoice_no='".$invoice."'");
}
$url = 'location:eshop-invoice-details.php?invoice_no='.$invoice.'&msg=Oredr Updated Successfully!';
header($url);
//header("location:eshop-manage-orders.php?msg=Oredr Updated Successfully!");
?>