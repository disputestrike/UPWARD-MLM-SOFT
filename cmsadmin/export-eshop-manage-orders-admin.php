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
header("Content-Disposition: attachment; filename=dbtpendingorder.csv");
header("Pragma: no-cache");
header("Expires: 0");
/*$totc_unpaid = 0;
$total = 0;*/
$content = '';
$title = '';
 $ii=1;
			     $sql="select * from amount_detail WHERE  (pay_slip!='' || payment_mode='Online Payment') and delst='0' and status='0'";
                    $res=mysqli_query($GLOBALS["___mysqli_ston"], $sql);
                while($row=mysqli_fetch_assoc($res))
                {
                    $user=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$row['user_id']."'")); 
                    
                    $content .= escape_csv_value($ii).",";
                
                	$content .= escape_csv_value($row['user_id']).",";
                
                	$content .= escape_csv_value($row['total_amount']).",";
                	
                	$content .= escape_csv_value($row['invoice_no']).",";
                	$content .= escape_csv_value($row['payment_date']).",";
                
                    $content .= escape_csv_value($row['payment_mode2']).",";
                    $content .= escape_csv_value($row['dtdcno']).",";
                  
                   
                        if($row['delst']==0)
                        { $status_d= 'Pending';} 
                        if($row['delst']==1)
                        { $status_d= 'Dispatched';} 
                        if($row['delst']==2)
                        { $status_d= 'Delivered'; }
                                  
                    $content.=escape_csv_value($status_d).","; 
                	  
                    $content .= "\n";
                	
                	$ii++;
}
						
$title .= "Sr.No ,Purchase ,Amount,Invoice,Date, Delivery Type,Consignment No,Delivery Status "."\n";
echo $title;
echo $content;

?>