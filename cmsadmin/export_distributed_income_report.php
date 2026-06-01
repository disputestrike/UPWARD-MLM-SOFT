<?php 
ob_start();
include_once("../lib/config.php");

error_reporting(0);
   
/*   CSV Export*/
function escape_csv_value($value) 
{
	$value = str_replace('"', '""', $value);
	if(preg_match('/,/', $value) or preg_match("/\n/", $value) or preg_match('/"/', $value))
	{ 
		return '"'.$value.'"'; 
	} 
	else 
	{
		return $value; 
	}
}

 
function redirectURL($url) 
{
	$url=$_SERVER['HTTP_REFERER'];
    echo '<script> window.location.href="'.$url.'"</script>"';
}

header("Content-type: text/csv");
header("Content-Disposition: attachment; filename=exportDistributedincome.csv");
header("Pragma: no-cache");
header("Expires: 0");
/*$totc_unpaid = 0;
$total = 0;*/
$content = '';
$title = '';
 $ii=1;$a=0;$b=0;
 
    $query1234=$_GET['country'];
 
$pair_bonus=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total7 from credit_debit where user_id In (select user_id from user_registration where $query1234)  and ttype='Retail Bonus'"));
if ($pair_bonus['total7']>0) {
$x1=$pair_bonus['total7'];
}else{
$x1="0";
} 

$upgrade_bonus=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5 from credit_debit where user_id In (select user_id from user_registration where $query1234)  and ttype='Binary Income' "));
if ($upgrade_bonus['total5']>0) {
$x2=$upgrade_bonus['total5'];
}else{
$x2="0";
}  

$binary_earning1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5 from credit_debit where user_id In (select user_id from user_registration where $query1234)  and ttype='Fast Start Income' "));
if ($binary_earning1['total5']>0) {
$x3=$binary_earning1['total5'];
}else{
$x3="0";
} 

$down_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5 from credit_debit where user_id In (select user_id from user_registration where $query1234)  and ttype='Fast Mentorship Bonus' "));
if ($down_earning['total5']>0) {
$x4=$down_earning['total5'];
}else{
$x4="0";
}

$roi_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5 from credit_debit where user_id In (select user_id from user_registration where $query1234)  and ttype='Unilevel Bonus' "));
if ($roi_earning['total5']>0) {
$x5=$roi_earning['total5'];
}else{
$x5="0";
} 

$matching_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total6 from credit_debit where user_id In (select user_id from user_registration where $query1234)  and ttype='Unilevel Leadership Match Bonus' "));
if ($matching_earning['total6']>0) {
$x6=$matching_earning['total6'];
}else{
$x6="0";
} 


$level_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5 from credit_debit where user_id In (select user_id from user_registration where $query1234)  and  ttype='Rank Achievement Bonus' "));
if ($level_earning['total5']>0) {
$x7=$level_earning['total5'];
}else{
$x7="0";
} 

$level_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5 from credit_debit where  user_id In (select user_id from user_registration where $query1234)  and ttype='Global Pool Income' "));
if ($level_earning['total5']>0) {
$x8=$level_earning['total5'];
}else{
$x8="0";
} 

$level_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5 from credit_debit where user_id In (select user_id from user_registration where $query1234)  and  ttype='Lifestyle Leadership Bonus' "));
if ($level_earning['total5']>0) {
$x9=$level_earning['total5'];
}else{
$x9="0";
} 

$level_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5 from credit_debit where  ttype='Global Leadership Bonus' "));
if ($level_earning['total5']>0) {
$x10=$level_earning['total5'];
}else{
$x10="0";
}  
 
for( $i=1; $i<=10; $i++ )
{
switch ($i) {
case ($i == 1):
$a=$i;
$b='Wholesale Retail Bonus';
$c=$x1;
break;
case ($i == 2):
$a=$i;
$b='Binary Income';
$c=$x2;
break;
case ($i == 3):
$a=$i;
$b='Fast Start Income';
$c=$x3;
break;
case ($i == 4):
$a=$i;
$b='Fast Mentorship Bonus';
$c=$x4;
break;
case ($i == 5):
$a=$i;
$b='Unilevel Bonus';
$c=$x5;
break;
case ($i == 6):
$a=$i;
$b='Unilevel Leadership Match Bonus';
$c=$x6;
break;
case ($i == 7):
$a=$i;
$b='Rank Achievement Bonus';
$c=$x7;
break;
case ($i == 8):
$a=$i;
$b='Global Pool Income';
$c=$x8;
break;
case ($i == 9):
$a=$i;
$b='Lifestyle Leadership Bonus';
$c=$x9;
break;
case ($i == 10):
$a=$i;
$b='Global Leadership Bonus';
$c=$x10;
break;
default:
echo "None.";
break;
}

    $content .= escape_csv_value($a).",";
	$content .= escape_csv_value($b).",";
    $content .= escape_csv_value($c).",";

     if($row['status']=='0')
            {   
               $status_d='Paid';
           }
           else{
                	
                		$status_d='Pending';
                		
                }

                  
          // $content.=escape_csv_value($status_d).","; 
		  //$content .= escape_csv_value($row['receive_date']).",";
          // $content .= escape_csv_value(date('m/d/Y',strtotime($row['ts']))).",";
		    
	
	  
    $content .= "\n";

}


						
$title .= "S.No.,Income,Total Distributed "."\n";
echo $title;
echo $content;

?>