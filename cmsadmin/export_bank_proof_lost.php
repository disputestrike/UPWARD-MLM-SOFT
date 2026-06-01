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
			     $sql="SELECT * from bank_statement_proof_list where status='1'";
                 $res=mysqli_query($GLOBALS["___mysqli_ston"], $sql);
               
                 while($row=mysqli_fetch_assoc($res))
                 {
                      $dataq1=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"select * from user_registration where user_id='".$row['user_id']."'"));
                  
                       $content .= escape_csv_value($ii).",";
                    
                    	$content .= escape_csv_value($row['user_id']).",";
                    
                    	$content .= escape_csv_value($dataq1['username']).",";
                    	
                    	$content .= escape_csv_value($dataq1['first_name']." ".$dataq1['last_name']).",";
                    	$content .= escape_csv_value($row['bank_name']).",";
                    	$content .= escape_csv_value($row['acc_name']).",";
                    
                    	$content .= "'".escape_csv_value($row['ac_no']).",";
                    	
                    	$content .= escape_csv_value($row['branch_nm']).",";
                    	$content .= escape_csv_value($row['swift_code']).",";
                     
                        $content .= "\n";
                    	
                    	$ii++;
}
						
$title .= "Sr.No ,Distributor ID,Username,Full Name,Bank Name,Account Name,Account Number,Branch Name,Shift Code"."\n";
echo $title;
echo $content;

?>