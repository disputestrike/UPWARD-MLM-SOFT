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
header("Content-Disposition: attachment; filename=exportgst.csv");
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
    
         $user=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select first_name,address,state,zipcode from user_registration where user_id='".$row['user_id']."'"));
            $address=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from product_shipping_billing_address where invoiceno='".$row['invoice_no']."'"));
         
         $product = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select hsn_code,product_name,product_gst,weight from eshop_products where product_id='".$row['p_id']."'"));

            $cgst = $row['net_price']*$product['product_gst']/100;
            $totalval_afte_tax = $row['net_price']+$cgst+$cgst;

            $content .= escape_csv_value($ii).",";
            $content .= escape_csv_value($row['invoice_no']).",";
        	$content .= escape_csv_value($row['user_id']).",";

        	$content .= escape_csv_value($user['first_name']).",";
            if ($row['gst_percent']==12) {
                        $content .= escape_csv_value($row['gst']).",";
                        }else{
                        $content .= escape_csv_value(0).",";    
                        } 
           if ($row['gst_percent']==18) {
                        $content .= escape_csv_value($row['gst']).",";
                        }else{
                        $content .= escape_csv_value(0).",";    
                        }
            if ($row['gst_percent']==5) {
                        $content .= escape_csv_value($row['gst']).",";
                        }else{
                        $content .= escape_csv_value(0).",";    
                        } 
            if ($row['gst_percent']==12) {
                        $content .= escape_csv_value($row['net_price']-$row['gst']).",";
                        }else{
                        $content .= escape_csv_value(0).",";    
                        } 
            if ($row['gst_percent']==18) {
                        $content .= escape_csv_value($row['net_price']-$row['gst']).",";
                        }else{
                        $content .= escape_csv_value(0).",";    
                        }  
            if ($row['gst_percent']==5) {
                         $content .= escape_csv_value($row['net_price']-$row['gst']).",";
                        }else{
                        $content .= escape_csv_value(0).",";    
                        }      
        	$content .= escape_csv_value($row['shipping']).",";
        	$content .= escape_csv_value($row['net_price']).",";
        	$content .= escape_csv_value($row['purchase_date']).",";
        	$content .= escape_csv_value($address['Line1']).",";
        	$content .= escape_csv_value($address['Landmark']).",";
        	$content .= escape_csv_value($address['Pincode']).",";
        	$content .= escape_csv_value($address['state']).",";
        	$content .= escape_csv_value($address['City']).",";
        	
    $content .= "\n";
	
	$ii++;
}
						
$title .= "Sr.No , INVOICE NO, Trackid, NAME, 12 %, 18 %, 5 %, 12% Tax Value without Gst Amount, 18% Tax Value without Gst Amount, 5% Tax Value without Gst Amount ,Delivery Charge, Total, Date,Address, LandMark, PinCode, State,City "."\n";
echo $title;
echo $content;

?>