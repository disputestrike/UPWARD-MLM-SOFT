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
header("Content-Disposition: attachment; filename=GuestCustomerSalesReport.csv");
header("Pragma: no-cache");
header("Expires: 0");
/*$totc_unpaid = 0;
$total = 0;*/
$content = '';
$title = '';
 $ii=1;
 
                $date=date('Y-m-d');
                $query123=$_GET['date_r'];
                if($query123!=''){
			        $sql="select * from customer_amount_detail $query123 order by am_id Desc";
                }else{
                    $sql="select * from customer_amount_detail order by am_id Desc"; 
                }
                $res=mysqli_query($GLOBALS["___mysqli_ston"], $sql);
                while($row=mysqli_fetch_assoc($res))
                {
                        if($row['total_amount']>0){
                    $ph=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM customer_registration WHERE user_id='".$row['user_id']."'"));
                  
                    $content .= escape_csv_value($ii).",";
                	$content .= escape_csv_value($row['payment_date']).",";
                	$content .= escape_csv_value($row['user_id']).",";
                	$content .= escape_csv_value($ph['first_name'].''.$ph['last_name']).",";
                    $content .= escape_csv_value($row['invoice_no']).",";
                     $content .= escape_csv_value($row['payment_mode']).",";
                	$content .= escape_csv_value($row['total_amount']).",";
                
                   
                   
                   
                       /* if($row['delst']==0)
                        { $status_d= 'Pending';} 
                        if($row['delst']==1)
                        { $status_d= 'Dispatched';} 
                        if($row['delst']==2)
                        { $status_d= 'Delivered'; }
                                  
                    $content.=escape_csv_value($status_d).","; */
                	  
                    $content .= "\n";
                	
                	$ii++;
                	
                        }
}
						
$title .= "Sr.No,Date of Invoice,User ID,Full Name,Invoice,Payment Mode,Amount"."\n";
echo $title;
echo $content;

?>