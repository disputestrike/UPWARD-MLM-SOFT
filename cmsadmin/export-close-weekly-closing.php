<?php 
ob_start();
include_once("../lib/config.php");

error_reporting(0);
$date=$_GET['link'];
//echo $date;die;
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
header("Content-Disposition: attachment; filename=Closeweeklyclosing.csv");
header("Pragma: no-cache");
header("Expires: 0");
/*$totc_unpaid = 0;
$total = 0;*/
$content = '';
$title = '';
 $ii=1;

//echo "select * from closing_credit_debit where 1 $date";die;
            $sql="select * from closing_credit_debit   $date";
                  $res=mysqli_query($GLOBALS["___mysqli_ston"], $sql);
while($row=mysqli_fetch_assoc($res))
{
      $user=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$row['user_id']."'")); 
     //  $user['username'];
  $bank=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$row['user_id']."'")); 
      $data11=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where  user_id='".$row['user_id']."'"));           
//if ($data11['kyc_status']==1) {
     
    $content .= escape_csv_value($ii).",";
    $content .= escape_csv_value($row['transaction_no']).",";
    $content .= escape_csv_value($row['receive_date']).",";
    $content .= escape_csv_value($row['user_id']).",";
    $content .= escape_csv_value($data11['first_name']." ".$data11['last_name']).",";
    $content .= escape_csv_value($row['retail_bonus']).",";
    $content .= escape_csv_value($row['first_start_bonus']).",";
    $content .= escape_csv_value($row['first_m_bonus']).",";
    $content .= escape_csv_value($row['binary_income']).",";
    $content .= escape_csv_value($row['unilevel_bonus']).",";
    $content .= escape_csv_value($row['generation_bonus']).",";
    $content .= escape_csv_value($row['rank_bonus']).",";
    $content .= escape_csv_value($row['global_pool']).",";
    $content .= escape_csv_value($row['credit_amt']).",";
    $content .= escape_csv_value($bank['acc_name']).",";
    $content .= escape_csv_value(trim($bank['ac_no'])).",";
    $content .= escape_csv_value($bank['bank_nm']).",";
    $content .= escape_csv_value($bank['branch_nm']).",";
    $content .= escape_csv_value(trim($bank['swift_code'])).",";
     
    $content .= "\n";
//} 
  $ii++;
}
     
$title .= "Sr.No,Week No,Closing Date,Userid,Full Name,Retail Bonus,Fast Start,Fast Mentorship,Infinity Team,Unilevel Team,Generational Matching,Rank Achievement,Global Pool Bonus,Total,Beneficiary Name ,Beneficiary Ac No,Bank Name,Branch Name,Swift code"."\n";     
//$title .= "Sr.No,Closing Date,Userid,Full Name, Repurchase Matching ,Royality Income, Matching Income,Delivery Profit Income, Leadership Income,OPA Income, Repurchase Level Income, Fund Income,  Total ,Beneficiary Name ,Beneficiary Ac No,Bank Name,Branch Name,IFSC"."\n";
echo $title;
echo $content;

?>