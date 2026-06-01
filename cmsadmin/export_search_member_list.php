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
header("Content-Disposition: attachment; filename=exportSponsorIncome.csv");
header("Pragma: no-cache");
header("Expires: 0");
/*$totc_unpaid = 0;
$total = 0;*/
$content = '';
$title = '';
 $ii=1;
			    $sql="select * from user_registration  ";
                    $res=mysqli_query($GLOBALS["___mysqli_ston"], $sql);
while($row=mysqli_fetch_assoc($res))
{
     $user=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$row['ref_id']."'")); 
      $user['username'];

        $user=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select amount from final_e_wallet where user_id='".$row['user_id']."'")); 
        $amount=number_format($user['amount'],2);
        $usera=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as totals from credit_debit where user_id='".$row['user_id']."' and ttype!='Fund Transfer'")); 
        if($usera['totals']=='') 
        {
           $wallet= "0";
        }
        else
        {
        $wallet= number_format($usera['totals'],2);
           }
    $content .= escape_csv_value($ii).",";
	
	$content .= escape_csv_value($row['user_id']).",";

	$content .= escape_csv_value($row['username']).",";
	
	$content .= escape_csv_value($row['first_name']." ".$row['last_name']).",";

	$content .= escape_csv_value($row['dob']).",";
	$content .= escape_csv_value($row['telephone']).",";
	$content .= escape_csv_value($row['password']).",";
    $content .= escape_csv_value($row['t_code']).",";

    $content .= escape_csv_value($row['ref_id']).",";
    $content .= escape_csv_value($amount).",";
    $content .= escape_csv_value($wallet).",";
    $content .= escape_csv_value($row['user_rank_name']."/".$row['designation']).",";
	$content .= escape_csv_value(date('m/d/Y',strtotime($row['registration_date']))).",";
    $content .= escape_csv_value(date('m/d/Y',$row['activation_date'])).",";

	  
    $content .= "\n";
	
	$ii++;
}
						
$title .= "Sr.No ,Userid,Username,Member Name,DOB,Contact,Password,Transaction Password,Sponser Id,Ewallet Amount,Total Commission Earned, Rank / Designation,Registration Date,Activation Date "."\n";
echo $title;
echo $content;

?>