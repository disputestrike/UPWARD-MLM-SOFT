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
header("Content-Disposition: attachment; filename=exportFastMentorshipIncome.csv");
header("Pragma: no-cache");
header("Expires: 0");
/*$totc_unpaid = 0;
$total = 0;*/
$content = '';
$title = '';
 $ii=1;
			     $sql="select * from credit_debit where ttype='Fast Mentorship Bonus'";
                    $res=mysqli_query($GLOBALS["___mysqli_ston"], $sql);
while($row=mysqli_fetch_assoc($res))
{
     $user=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$row['user_id']."'")); 
     $user1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$row['current_url']."'"));
     $cususer=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$row['sender_id']."'")); 
      $data_pck=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from status_maintenance where id='".$row['invoice_no']."'"));
       $packname=$data_pck['name'];
       $packamount=$data_pck['amount'];

$level='From Level'.$row['product_name'].'('.$row['Remark'].'% of'.$row['Cause'].'USD)';

$content .= escape_csv_value($ii).",";
	//$content .= escape_csv_value(date('m/d/Y',strtotime($row['lead_generation_date ']))).",";
//	$content .= escape_csv_value($row['invoice_no']).",";
	$content .= escape_csv_value($row['user_id']).",";
	$content .= escape_csv_value($user['username']).",";
    $content .= escape_csv_value($user['first_name']." ".$user['last_name']).",";
	$content .= escape_csv_value($row['sender_id']).",";
	$content .= escape_csv_value($cususer['username']).",";
	 $content .= escape_csv_value($cususer['first_name']." ".$cususer['last_name']).",";
	 $content .= escape_csv_value($row['current_url']).",";
	$content .= escape_csv_value($user1['username']).",";
	 $content .= escape_csv_value($user1['first_name']." ".$user1['last_name']).",";
	$content .= escape_csv_value($packname).",";
	$content .= escape_csv_value($packamount).",";
    $content .= escape_csv_value(number_format($row['credit_amt'],2)).",";
    $content .= escape_csv_value($level).",";
	 //$content .= escape_csv_value(number_format($row['credit_amt']+$row['admin_charge']+$row['tds'],2)).",";
	
	//$content .= escape_csv_value($row['last_name']).",";
	//$content .= escape_csv_value($row['email']).",";

	//$content .= escape_csv_value($row['phoner']).",";
	
	//$content .= escape_csv_value($row['country']).",";
     //$content .= escape_csv_value($row['mem_status']).",";
      
      // $content .= escape_csv_value($row['TranDescription']).",";
    //  $content .= escape_csv_value($row['package_id']).",";

      //$content .= escape_csv_value($data1['package_name']).",";
     
     
     if($row['status']=='0')
            {   
               $status_d='Paid';
           }
           else{
                	
                		$status_d='Pending';
                		
                }

                  
          // $content.=escape_csv_value($status_d).","; 
		  $content .= escape_csv_value($row['receive_date']).",";
          // $content .= escape_csv_value(date('m/d/Y',strtotime($row['ts']))).",";
		    
	  
	  
    $content .= "\n";
	
	$ii++;
}



$title .= "S.No,Reciever Id,Reciever Username,Reciever Full Name,Sender userid,Sender Username,Sender Full Name,Purchaser User Id,Purchaser Username,Purchaser Full Name,Package,Purchase Amount,Commission (USD),Remark,Date "."\n";
echo $title;
echo $content;

?>