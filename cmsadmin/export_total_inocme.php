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
header("Content-Disposition: attachment; filename=exportAlluserIncome.csv");
header("Pragma: no-cache");
header("Expires: 0");
/*$totc_unpaid = 0;
$total = 0;*/
$content = '';
$title = '';
 $ii=1;
			     $sql="select * from user_registration";
                    $res=mysqli_query($GLOBALS["___mysqli_ston"], $sql);
while($data1=mysqli_fetch_assoc($res))
{
        $data18=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as leadtot5 from credit_debit where user_id='".$data1['user_id']."' and ttype='Fast Start Income'  ")); 
                                 if($data18['leadtot5']!='')
                                {
                                  $tot2 = $data18['leadtot5'];
                                }
                                else
                                {
                                  $tot2 = 0;
                                }
                                
                                 $data19=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as leadtot5 from credit_debit where user_id='".$data1['user_id']."' and ttype='Fast Mentorship Bonus'")); 
                                 if($data19['leadtot5']!='')
                                {
                                  $tot3 = $data19['leadtot5'];
                                }
                                else
                                {
                                  $tot3 = 0;
                                }
                                        $data11=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as leadtot1 from credit_debit where user_id='".$data1['user_id']."' and ttype='Binary Income' ")); 
                                 if($data11['leadtot1']!='')
                                {
                                  $tot1 = $data11['leadtot1'];
                                }
                                else
                                {
                                  $tot1 = 0;
                                }
                               $data20=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as leadtot5 from credit_debit where user_id='".$data1['user_id']."' and ttype='Unilevel Bonus' ")); 
                                 if($data20['leadtot5']!='')
                                {
                                  $tot4 = $data20['leadtot5'];
                                }
                                else
                                {
                                  $tot4 = 0;
                                }
                                
                                
                             
                              $data18a=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as leadtot5 from credit_debit where user_id='".$data1['user_id']."' and ttype='Unilevel Leadership Match Bonus' ")); 
                                 if($data18a['leadtot5']!='')
                                {
                                  $tot5 = $data18a['leadtot5'];
                                }
                                else
                                {
                                  $tot5 = 0;
                                }
                                
                                
                                
                               $data20as=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as leadtot5 from credit_debit where user_id='".$data1['user_id']."' and ttype='Rank Achievement Bonus' ")); 
                                 if($data20as['leadtot5']!='')
                                {
                                  $tot6 = $data20as['leadtot5'];
                                }
                                else
                                {
                                  $tot6 = 0;
                                }
                                
                                 $data20as=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as leadtot5 from credit_debit where user_id='".$data1['user_id']."' and ttype='Retail Bonus'  ")); 
                                 if($data20as['leadtot5']!='')
                                {
                                  $tot7 = $data20as['leadtot5'];
                                }
                                else
                                {
                                  $tot7 = 0;
                                }

                                   $data20ass=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as leadtot5 from credit_debit where user_id='".$data1['user_id']."' and ttype='Global Leadership Bonus' ")); 
                                 if($data20ass['leadtot5']!='')
                                {
                                  $tot8 = $data20ass['leadtot5'];
                                }
                                else
                                {
                                  $tot8 = 0;
                                }        
     
 $total_amt=$tot1+$tot2+$tot3+$tot4+$tot5+$tot6+$tot7+$tot8; 


$content .= escape_csv_value($ii).",";
	//$content .= escape_csv_value(date('m/d/Y',strtotime($row['lead_generation_date ']))).",";
	
	$content .= escape_csv_value($data1['user_id']).",";
	$content .= escape_csv_value($data1['first_name']." ".$row['last_name']).",";
	
$content .= escape_csv_value(number_format($tot7,2)).",";
$content .= escape_csv_value(number_format($tot2,2)).",";
$content .= escape_csv_value(number_format($tot3,2)).",";
$content .= escape_csv_value(number_format($tot1,2)).",";
$content .= escape_csv_value(number_format($tot4,2)).",";
$content .= escape_csv_value(number_format($tot5,2)).",";
$content .= escape_csv_value(number_format($tot6,2)).",";
$content .= escape_csv_value(number_format($tot8,2)).",";
$content .= escape_csv_value(number_format($total_amt,2)).",";
	
	
     
		 //$content .= escape_csv_value(date('m/d/Y',strtotime($row['registration_date']))).",";



		 // if($row['user_status']=='0')
   //          {   
   //             $status_d='Active';
   //         }
   //         else{
                	
   //              		$status_d='Inactive';
                		
   //              }

                  
   //         $content.=escape_csv_value($status_d).","; 
		  // $content .= escape_csv_value($row['user_status']).",";
		    
	  
	  
    $content .= "\n";
	
	$ii++;
}
						
$title .= "Sr.No ,Userid,Member Name,Retail Bonus,Fast Start,Fast Mentorship,Infinity Team,Unilevel Team, Generational Matching,Rank Achievement,Global Leadership Bonus,Total Income "."\n";



echo $title;
echo $content;

?>