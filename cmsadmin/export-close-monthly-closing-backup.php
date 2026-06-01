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
header("Content-Disposition: attachment; filename=Closemonthlyclosing.csv");
header("Pragma: no-cache");
header("Expires: 0");
/*$totc_unpaid = 0;
$total = 0;*/
$content = '';
$title = '';
 $ii=1;

//echo "select * from closing_credit_debit where 1 $date";die;
            $sql="select * from closing_credit_debit where payout_type=1 $date";
                  $res=mysqli_query($GLOBALS["___mysqli_ston"], $sql);
while($row=mysqli_fetch_assoc($res))
{
      $user=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$row['user_id']."'")); 
     //  $user['username'];
  $bank=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from bank_statement_proof_list where user_id='".$row['user_id']."'")); 
      $data11=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where  user_id='".$row['user_id']."'"));           
//if ($data11['kyc_status']==1) {
     
      $content .= escape_csv_value($ii).",";

      $content .= escape_csv_value($row['receive_date']).",";
  
      $content .= escape_csv_value($row['user_id']).",";
      $content .= escape_csv_value($data11['first_name']." ".$data11['last_name']).",";
     
        $content .= escape_csv_value($row['repurchase_matching']).",";
         $content .= escape_csv_value($row['rep_level_bonus']).",";
         
          $content .= escape_csv_value($row['royalty_income']).",";
         $content .= escape_csv_value($row['delivery_profit']).",";
         
    $content .= escape_csv_value($row['credit_amt']).",";
      //$content .= escape_csv_value($bank['acc_name']).",";
                                           $content .= "'".escape_csv_value(trim($bank['ac_no'])).",";
                                    	    // $content .= escape_csv_value($bank['bank_name']).",";
                                    	     //$content .= escape_csv_value($bank['branch_nm']).",";
                              		         $content .= escape_csv_value(trim($bank['swift_code'])).",";
     
    $content .= "\n";
//} 
  $ii++;
}
     
$title .= "Sr.No,Closing Date,Userid,Full Name,Repurchase Matching Bonus,Repurchase Level Bonus,Royality Bonus,Delivery Benefit,Total,Acc No,IFSC"."\n";     
//$title .= "Sr.No,Closing Date,Userid,Full Name, Repurchase Matching ,Royality Income, Matching Income,Delivery Profit Income, Leadership Income,OPA Income, Repurchase Level Income, Fund Income,  Total ,Beneficiary Name ,Beneficiary Ac No,Bank Name,Branch Name,IFSC"."\n";
echo $title;
echo $content;

?>