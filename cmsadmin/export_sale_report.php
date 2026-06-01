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
header("Content-Disposition: attachment; filename=exportSalesreports.csv");
header("Pragma: no-cache");
header("Expires: 0");
/*$totc_unpaid = 0;
$total = 0;*/
$content = '';
$title = '';
 $ii=1;$a=0;$b=0;
 
   $query1234=$_GET['country'];
 
			     $sql="select * from status_maintenance";
                    $res=mysqli_query($GLOBALS["___mysqli_ston"], $sql);
while($row=mysqli_fetch_assoc($res))
{
$data11=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select SUM(amount) as assas from lifejacket_subscription where user_id In (select user_id from user_registration where $query1234) and package='".$row['id']."'"));    
$data111=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT COUNT(user_id) as assas FROM `user_registration` WHERE user_plan='".$row['id']."' $query"));

if ($data11['assas']>0) {
$a=$a+$data11['assas'];
}else{
$a="0";
} 

if ($data111['assas']>0) {
$b=$b+$data111['assas'];
}else{
$b="0";
} 

$content .= escape_csv_value($ii).",";
$content .= escape_csv_value($row['name']).",";
$content .= escape_csv_value($a).",";
$content .= escape_csv_value($b).",";
     
     if($row['status']=='0')
            {   
               $status_d='Paid';
           }
           else{
                	
                		$status_d='Pending';
                		
                }
$content .= "\n";
	
	$ii++;
}

$total_pack_amt1 = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(paid_amount) as total_pack_amount FROM user_smartship WHERE user_id In (select user_id from user_registration where $query1234)"));

if ($total_pack_amt1['total_pack_amount'] > 0)
{
$a1 = $total_pack_amt1['total_pack_amount'];
$rowa= number_format($a1, 2);
} 
else
{
$rowa= "0.00";
}

$member_total1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT COUNT(user_id) as total_member FROM `user_smartship` WHERE user_id In (select user_id from user_registration where $query1234) "));

if ($member_total1['total_member']>0)
{
$rowb= $member_total1['total_member'];
}
else
{
$rowb="0";
} 


$content .= escape_csv_value("5").",";
$content .= escape_csv_value("Smartship").",";
$content .= escape_csv_value($rowa).",";
$content .= escape_csv_value($rowb).",";
$content .= "\n";

$total_pack_amt11 = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(total_amount) as total_pack_amount FROM customer_amount_detail WHERE user_id In (select user_id from user_registration where $query1234)"));
$a11=$total_pack_amt11['total_pack_amount'];

$total_pack_amt22 = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(total_amount) as total_pack_amount FROM guest_amount_detail WHERE user_id In (select user_id from user_registration where $query1234)"));
$a22=$total_pack_amt22['total_pack_amount'];

$total_pack_amt33 = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(total_amount) as total_pack_amount FROM amount_detail WHERE user_id In (select user_id from user_registration where $query1234)"));
$a33=$total_pack_amt33['total_pack_amount'];

$total_repurcahse=$a11+$a22+$a33;
$totltal111 = $totltal111 + $total_repurcahse;

if ($total_repurcahse > 0)
{
$rowa1= number_format($total_repurcahse, 2);
} 
else
{
$rowa1="0.00";
}

$total_pack_amt111 = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT COUNT(user_id) as total_member FROM customer_amount_detail WHERE user_id In (select user_id from user_registration where $query1234)"));
$a111=$total_pack_amt111['total_member'];

$total_pack_amt222 = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT COUNT(user_id) as total_member FROM guest_amount_detail WHERE user_id In (select user_id from user_registration where $query1234)"));
$a222=$total_pack_amt222['total_member'];

$total_pack_amt333 = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT COUNT(user_id) as total_member FROM amount_detail WHERE user_id In (select user_id from user_registration where $query1234)"));
$a333=$total_pack_amt333['total_member'];

$total_repurcahse_count=$a111+$a222+$a333;

if ($total_repurcahse_count > 0)
{
$rowb1= $total_repurcahse_count;
} 
else
{
$rowb1= "0.00";
}


$content .= escape_csv_value("6").",";
$content .= escape_csv_value("Repuchase").",";
$content .= escape_csv_value($rowa1).",";
$content .= escape_csv_value($rowb1).",";
$content .= "\n";


						
$title .= "S.No.,Package,Total Sale,Total Member "."\n";
echo $title;
echo $content;

?>