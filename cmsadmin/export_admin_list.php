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
header("Content-Disposition: attachment; filename=exportadminudatehis.csv");
header("Pragma: no-cache");
header("Expires: 0");
/*$totc_unpaid = 0;
$total = 0;*/
$content = '';
$title = '';
 $ii=1;
			     $sql="SELECT * from admin_product_quantity_historty";
                 $res=mysqli_query($GLOBALS["___mysqli_ston"], $sql);
               
                 while($row=mysqli_fetch_assoc($res))
                 {
                      $dataq1=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"select product_name,price from eshop_products where product_id='".$row['product_id']."'"));
                  
   $content .= escape_csv_value($ii).",";

	$content .= escape_csv_value($dataq1['product_name']).",";

	$content .= escape_csv_value($dataq1['price']).",";

  $content .= escape_csv_value($row['old_qty']).",";

   $content .= escape_csv_value($row['new_qty']).",";
   $content .= escape_csv_value($row['total_qty']).",";
    $content .= escape_csv_value($row['invoice_no']).",";
   $content .= escape_csv_value($row['vender']).",";
 $content .= escape_csv_value($row['date']).",";
    //  $content .= escape_csv_value($row['dob']).",";
    //   $content .= escape_csv_value($row['sex']).",";
    //   $content .= escape_csv_value($row['binary_pos']).",";select * from poc_registration
       

      //$content .= escape_csv_value($data1['package_name']).",";
     
     
     
// 		 $content .= escape_csv_value(date('m/d/Y',strtotime($row['registration_date']))).",";
// 		  $content .= escape_csv_value(date('m/d/Y',$row['activation_date'])).",";



// 		 if($row['user_status']=='0')
//             {   
//               $status_d='Active';
//           }
//           else{
                	
//                 		$status_d='Inactive';
                		
//                 }

                  
//           $content.=escape_csv_value($status_d).","; 
		  // $content .= escape_csv_value($row['user_status']).",";
		    
	  
	  
    $content .= "\n";
	
	$ii++;
}
						
$title .= "Sr.No ,Product Name,Product price, Old Quantity,Add Quantity,Total  Quantity,Invoice No,vendor,Date"."\n";
echo $title;
echo $content;

?>