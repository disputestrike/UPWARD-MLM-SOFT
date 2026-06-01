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
header("Content-Disposition: attachment; filename=exporttds.csv");
header("Pragma: no-cache");
header("Expires: 0");
/*$totc_unpaid = 0;
$total = 0;*/
$content = '';
$title = '';
 $ii=1;
              
               if($_REQUEST['start_date']!=""){
                 $from_date =  $_REQUEST['start_date'];
                 $to_date  = $_REQUEST['end_date'];
                        $sql=mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM closing_credit_debit WHERE   receive_date BETWEEN '" . $from_date . "' AND  '" . $to_date . "'ORDER by id DESC");

               }
               else{
                     $sql=mysqli_query($GLOBALS["___mysqli_ston"], "select * from closing_credit_debit  ");
               }
                  while($row=mysqli_fetch_array($sql))
                    { 
                      $user=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select first_name,address,state,zipcode,id_no from user_registration where user_id='".$row['user_id']."'"));
                             $config_query_record=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],"SELECT * from pancard_proof_list where status='1' and  user_id='".$row['user_id']."'"));
                              if($config_query_record['pancard_name']==''){
                                      $name=$user['first_name']." ".$user['last_name'];
                                      
                                      }else{
                                           $name=$config_query_record['pancard_name'];
                                          
                                      }
           $chg=5;
           $content .= escape_csv_value($ii).",";
           $content .= escape_csv_value($row['receive_date']).",";
           $content .= escape_csv_value($row['user_id']).",";
           $content .= escape_csv_value($name).",";
           $content .= escape_csv_value($user['address']).",";
           $content .= escape_csv_value($user['state']).",";
           $content .= escape_csv_value($user['zipcode']).",";
           $content .= escape_csv_value($config_query_record['pancard_number']).",";
           $content .= escape_csv_value("Commission").",";
           $content .= escape_csv_value((int)((($row['credit_amt']+$row['fund_income'])/95)*100)).",";
           $content .= escape_csv_value($chg).",";
           $content .= escape_csv_value((int)(((($row['credit_amt']+$row['fund_income'])/95)*100)-($row['credit_amt']+$row['fund_income']))).",";
              $content .= escape_csv_value((int)($row['credit_amt']+$row['fund_income'])).",";
         //  $content .= escape_csv_value(date('F', strtotime($row['receive_date']))).",";

	  
	  
    $content .= "\n";
	
	$ii++;
	
}
						
$title .= "S.No,DATE OF PAYMENT ,MEMBER ID ,NAME ,ADDRESS, STATE , PIN CODE, PAN NO, TYPE OF PAYMENT,TOTAL AMOUNT,RATE OF TDS,TDS AMOUNT,TOTAL AMOUNT After Deduction"."\n";
echo $title;
echo $content;

?>