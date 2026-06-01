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
header("Content-Disposition: attachment; filename=exportgstreport.csv");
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
                        $sql=mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_purchase_detail WHERE purchase_date BETWEEN '" . $from_date . "' AND  '" . $to_date . "' order by pd_id Desc");

               }
               else{
                     $sql=mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_purchase_detail order by pd_id Desc");
               }
                  while($row_config=mysqli_fetch_array($sql))
                    { 
                      $ph=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM user_registration WHERE user_id='".$row_config['user_id']."'"));
                                      
                                    $userdeailss=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"select * from product_shipping_billing_address where invoiceno='".$row_config['invoice_no']."' ORDER BY id desc LIMIT 1"));
 
                                    $query=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from amount_detail where invoice_no='".$row_config['invoice_no']."'")); 
                                  
                                    $details=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM poc_registration WHERE user_id='".$query['puc']."'"));
                                    
                                    $pro=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select product_code from eshop_products where product_id='".$row_config['p_id']."'"));
                             
                                      $gst = $row_config['gst_percent'];
                                               
                                                $netamount=$row_config['dp'];
                                                 
                                                $totgst=(100+$gst);
                                                
                                               // 3199÷105×100
                                                
                                                $unit_amount=($netamount * 100 / $totgst);
                                                
                                              //echo $row_config['invoice_no']; echo "<br>"; echo $gst; echo "<br>"; echo $netamount; die;
                                                
                                                $gst_amount=number_format(($netamount - $unit_amount),2);
                                             
                                                $unitprice=$netamount-$gst_amount;
                                                
                                                $totalunitprice=$unit_amount*$row_config['quantity'];
                                                
                                               // $product_gst = $product_gst + ($gst_amount*$row_config['quantity']);
                                                $product_gst = $gst_amount*$row_config['quantity'];
                                                
                                                //$subtotal = $subtotal + $totalunitprice;
                                                $subtotal = $totalunitprice;
                                                
                                                $un=$row_config['net_price'];
                                    
                                      if(($details['state']=='Delhi' || $details['state']=='New Delhi') && $query['delivery_type']=='2'){
                                    
                                           $igst_total_amt=$product_gst;
                                           $cgst_total_amt="";
                                           $sgst_total_amt="";
                                        
                                      }else{
                                           $cgst_total_amt=$product_gst/2;
                                           $sgst_total_amt=$product_gst/2;
                                           $igst_total_amt="";

                                      }
                                 
                                       
           $chg=5;
           $content .= escape_csv_value($ii).",";
           $content .= escape_csv_value($row_config['purchase_date']).",";
           $content .= escape_csv_value($row_config['invoice_no']).",";
           $content .= escape_csv_value($row_config['user_id']).",";
           $content .= escape_csv_value($ph['username']).",";
           $content .= escape_csv_value($ph['first_name']).",";
           $content .= escape_csv_value($details['state']).",";
           $content .= escape_csv_value($userdeailss['state']).",";
            $content .= escape_csv_value($pro['product_code']).",";
             $content .= escape_csv_value(number_format($unit_amount,2)).",";
            $content .= escape_csv_value($row_config['quantity']).",";
             $content .= escape_csv_value($cgst_total_amt).",";
               $content .= escape_csv_value($sgst_total_amt).",";
                 $content .= escape_csv_value($igst_total_amt).",";
             
               $content .= escape_csv_value($gst.'%').",";
               
               $content .= escape_csv_value($row_config['net_price']).",";
           
	  
    $content .= "\n";
	
	$ii++;
	
}
						
$title .= "S.No,Invoice Date,Invoice No.,Userid,Username,Full Name,Delivery By,State,HSN Code,Unit Price,Quantity,CGST,SGST,IGST,Rate Of GST,Total Amount"."\n";
echo $title;
echo $content;

?>