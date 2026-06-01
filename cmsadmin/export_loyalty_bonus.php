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
header("Content-Disposition: attachment; filename=exportloyaltybonus.csv");
header("Pragma: no-cache");
header("Expires: 0");
/*$totc_unpaid = 0;
$total = 0;*/
$content = '';
$title = '';
 $ii=1;
 
    
                 $sql="SELECT * from rank_achiever where status='0' and date BETWEEN '".$_REQUEST['first_date']."' AND '".$_REQUEST['second_date']."'";
                    $res=mysqli_query($GLOBALS["___mysqli_ston"], $sql);
while($row=mysqli_fetch_assoc($res))
{
     
 $user=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$row['user_id']."'"));

    $content .= escape_csv_value($ii).",";
    $content .= escape_csv_value($row['user_id']).",";
    $content .= escape_csv_value($user['first_name']." ".$user['last_name']).",";
    $content .= escape_csv_value($row['last_rank']).",";   
    $content .= escape_csv_value($user['state']).",";
    $content .= escape_csv_value($row['bonus']).",";
    $content .= escape_csv_value($row['reward']).",";
    $content .= escape_csv_value($row['date']).",";
    

      
    $content .= "\n";
    
    $ii++;
}
                        
$title .= "Sr.No ,Userid,Full Name,Recogination,State,Bonus,Tours / Reward,Date  "."\n";
echo $title;
echo $content;

?>