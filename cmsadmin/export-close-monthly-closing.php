<?php 
ob_start();
include_once("../lib/config.php");

error_reporting(0);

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
 
       // $date=$_GET['link'];
        $month=$_REQUEST['link'];
    
//echo "select * from closing_credit_debit where payout_type=1 $month";die;
            $sql="select * from closing_credit_debit_monthly where $month";
                  $res=mysqli_query($GLOBALS["___mysqli_ston"], $sql);
while($row=mysqli_fetch_assoc($res))
{
    $total1=( $toal_bonus=$row['repurchase_matching']+$row['bike_income']+$row['car_income']+$row['travel_income']+$row['reward_income']+$row['rank_income']+$row['conistency_income']);
    $date=$row['receive_date'];
      $user=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$row['user_id']."'")); 
     //  $user['username'];
  $bank=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from bank_statement_proof_list where user_id='".$row['user_id']."'")); 
      $data11=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where  user_id='".$row['user_id']."'"));           
//if ($data11['kyc_status']==1) {
     
    //  $content .= escape_csv_value($ii).",";
         $content .= escape_csv_value(trim($row['user_id'])).",";
                                	           $content .= escape_csv_value($user['username']).",";
                                	           $content .= escape_csv_value($user['first_name']." ".$user['last_name']).",";
                                	           
                              	       $content .= "'".escape_csv_value(trim($bank['ac_no'])).",";
                                             // $content .= escape_csv_value(trim($bank['ac_no'])).",";
                                                 $content .= escape_csv_value(trim($bank['swift_code'])).",";
                                    	     $content .= escape_csv_value($bank['bank_name']).",";
                                    	     $content .= escape_csv_value($bank['branch_nm']).",";
                              		     
                                             $content .= escape_csv_value(number_format($total1,2)).",";
                                          //   if($dataq1>0 && $dataq2>0 && $dataq4>0){$content .= escape_csv_value('Approved').","; }else{ $content .= escape_csv_value('Pending').",";}
                                        
                                             $content .= escape_csv_value($date).",";
                                           //  $content .= escape_csv_value($end_date).",";
                                			$content .= "\n";
     
    $content .= "\n";
//} 
  $ii++;
}
     
//$title .= "Sr.No,Closing Date,Userid,Full Name,Repurchase Matching Bonus,Repurchase Level Bonus,Royality Bonus,Delivery Benefit,Total,Acc No,IFSC"."\n";     
 $title .= "Userid, Username, Full Name, Ac No,IFSC, Bank Name, Branch Name, Amount, Date"."\n";
echo $title;
echo $content;

?>