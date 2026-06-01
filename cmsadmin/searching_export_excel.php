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
header("Content-Disposition: attachment; filename=exportMember_list.csv");
header("Pragma: no-cache");
header("Expires: 0");
/*$totc_unpaid = 0;
$total = 0;*/
$content = '';
$title = '';
 $ii=1;

/*echo "select * from closing_credit_debit where 1 $date";die;*/
$sql="select * from puc_closing_credit_debit where 1 $date ";
$res=mysqli_query($GLOBALS["___mysqli_ston"], $sql);
while($row=mysqli_fetch_assoc($res))
{

                        $date=$row['receive_date'];                     
                        $direct=mysqli_fetch_assoc(mysqli_query($GLOBALS["___mysqli_ston"],  "SELECT * from poc_registration where user_id='".$row['user_id']."'"));
                        
                                	   $content .= escape_csv_value(trim($direct['user_id'])).",";
                              	       
                                           $content .= escape_csv_value(number_format($row['credit_amt'],2)).",";
                                           $content .= escape_csv_value($direct['acc_name']).",";
                                           $content .= "'".escape_csv_value(trim($direct['ac_no'])).",";
                                    	     $content .= escape_csv_value($direct['bank_nm']).",";
                                    	     $content .= escape_csv_value($direct['branch_nm']).",";
                              		         $content .= escape_csv_value(trim($direct['swift_code'])).",";
                                	         $content .= escape_csv_value($date).",";
                                          // $content .= escape_csv_value($from).",";
                                            //$content .= escape_csv_value($end_date).",";
                                					 $content .= "\n";
                            
                         }
  
  $title = '';$title .= "Userid,Total Income,Beneficiary Name ,Beneficiary Ac No,Bank Name,Branch Name,IFSC,Date"."\n";            
//$title .= "Sr.No,Closing Date,Userid,Full Name, Binary Income,Retail Incentive, Property Fund Income,Car Fund Income, Travel Fund income,Royality Income, Designation Bonus, Total Bonus, Total Fund  , Total ,Bank reference Number,Transfer Date"."\n";
echo $title;
echo $content;

?>