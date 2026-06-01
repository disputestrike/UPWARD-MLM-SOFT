<?php 
ob_start();
include_once("../lib/config.php");

error_reporting(0);
   
/*   CSV Export*/
function escape_csv_value($value) 
{
	$value = str_replace('"', '""', $value); // First off escape all " and make them ""
	if(preg_match('/,/', $value) or preg_match("/\n/", $value) or preg_match('/"/', $value))
	{ // Check if I have any commas or new lines
		return '"'.$value.'"'; // If I have new lines or commas escape them
	} 
	else 
	{
		return $value; // If no new lines or commas just return the value
	}
}

function redirectURL($url) 
{
	$url=$_SERVER['HTTP_REFERER'];
    echo '<script> window.location.href="'.$url.'"</script>"';
}

header("Content-type: text/csv");
header("Content-Disposition: attachment; filename=export_order_report.csv");
header("Pragma: no-cache");
header("Expires: 0");
/*$totc_unpaid = 0;
$total = 0;*/
$content = '';
$title = '';
 $ii=1;
 
 
                if($_REQUEST['start_date']!=""){
                 $from_date =  $_REQUEST['start_date'];
                 $to_date  = $_REQUEST['end_date'];
                        $sql="SELECT * FROM eshop_purchase_detail WHERE purchase_date BETWEEN '" . $from_date . "' AND  '" . $to_date . "'ORDER by pd_id DESC";

               }
               else{
                     $sql="select * from eshop_purchase_detail";
               }

 

                    $res=mysqli_query($GLOBALS["___mysqli_ston"], $sql);
while($row=mysqli_fetch_assoc($res))
{
    
             $amount=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select puc,payment_mode,payment_mode2,dtdcno,delst,status from amount_detail where invoice_no='".$row['invoice_no']."'"));
  if($amount['payment_mode2']=='Self Pickup' && $amount['status']==1){
                                      if($amount['delst']==0){
                                         $amount_status="Pending";
                                      }

                                     if($amount['delst']==1){
                                         $amount_status="Dispatched";
                                      }

                                      if($amount['delst']==2){
                                         $amount_status="Delivered";
                                      }

                                  $user=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select first_name,state,telephone from user_registration where user_id='".$row['user_id']."'"));
                                  
                                  $product = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select product_name from eshop_products where product_id='".$row['p_id']."'"));
                                 
                                  $ship = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select LastName,LastNameB,City,CityB,FirstName,MobileNumber,state,Line1,Line2,Landmark,Country,Pincode,FirstNameB,MobileNumberB,stateB,Line1B,LandMarkB,CountryB,PinCodeB from product_shipping_billing_address
                                       where invoiceno='".$row['invoice_no']."'  ORDER BY Id Desc LIMIT 1"));
                                  
           
                $content .= escape_csv_value($ii).",";
            $content .= escape_csv_value($row['user_id']).",";
            $content .= escape_csv_value($amount['puc']).",";
        	$content .= escape_csv_value($row['net_price']+$row['gst']).",";
        	$content .= "'".escape_csv_value($row['invoice_no']).",";
            $content .=  " ".",";
        	$content .= escape_csv_value($row['purchase_date']).",";
        	$content .= escape_csv_value($product['product_name']).",";
        	$content .= escape_csv_value($row['quantity']).",";
        	   if($ship['FirstNameB']==''){
        	$content .= escape_csv_value($ship['state']).",";
        	$content .= escape_csv_value($ship['FirstName']." ".$ship['LastName']).",";
        	$content .= escape_csv_value($ship['MobileNumber']).",";
        $content .= escape_csv_value($ship['Line1']."/".$ship['Line2']."/".$ship['Landmark']."/".$ship['City']."/".$ship['state']."/".$ship['Country']).",";
        	$content .= escape_csv_value($ship['Pincode']).",";
        	   }else{
        	       
        	       	$content .= escape_csv_value($ship['stateB']).",";
        	$content .= escape_csv_value($ship['FirstNameB']." ".$ship['LastNameB']).",";
        	$content .= escape_csv_value($ship['MobileNumberB']).",";
        $content .= escape_csv_value($ship['Line1B']."/".$ship['LandMarkB']."/".$ship['CityB']."/".$ship['stateB']."/".$ship['CountryB']).",";
        	$content .= escape_csv_value($ship['PinCodeB']).",";
        	       
        	   }
        	$content .= escape_csv_value($amount['payment_mode']."/".$amount['payment_mode2']).",";
        	$content .= escape_csv_value($amount['dtdcno']).",";
        	$content .= escape_csv_value($amount_status).",";
        	
	  
    $content .= "\n";
	
	$ii++;
}
}
						
$title .= "Sr.No ,user id,Stockist Id, Amount, Invoice, Order Id, Date, Item Description, Qty, State, Customer Name, Phone Number,Ship To Address,Ship To Pin Code, Delivery Type, Consignment No,Delivery Status"."\n";
echo $title;
echo $content;

?>