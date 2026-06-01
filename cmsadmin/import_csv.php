<?php
$host="localhost"; // Host name.
$db_user="syscheck_rootpure1"; //mysql user
$db_password="XLL?@Sy6AnP8"; //mysql pass
$db='syscheck_rootpure1'; // Database name.

//$conn=mysql_connect($host,$db_user,$db_password) or die (mysql_error());
//mysql_select_db($db) or die (mysql_error());
$con=mysqli_connect($host,$db_user,$db_password,$db);
// Check connection
if (mysqli_connect_errno())
{
  echo "Failed to connect to MySQL: " . mysqli_connect_error();
}
    
    $filename=$_FILES["file"]["tmp_name"];    
     if($_FILES["file"]["size"] > 0)
     {
        $file = fopen($filename, "r");
          while (($getData = fgetcsv($file, 10000, ",")) !== FALSE)
           {

              
 $userid=$getData[0];
    $start=date('Y-m-d');
 $final = date("Y-m-d", strtotime("+12 months", strtotime($start)));
    $ref=mysqli_fetch_array(mysqli_query($con, "select * from user_registration where user_id='$userid'"));
  
  $ref1=mysqli_num_rows(mysqli_query($con, "select * from user_registration where user_id='$userid'"));
if($ref['user_rank_name']=='Free User' && $userid!='' && $ref1>0) {
 $final = date("Y-m-d", strtotime("+12 months", strtotime($start)));
  mysqli_query($con, "update user_registration set designation='Affiliate',user_rank_name='Affiliate',activation_date='$start',repurchase_status='1', next_repurchase_date='$final',capping_slab='1' where user_id='".$ref['user_id']."'");


}
              
                 
       
        }
      
        echo "<script type=\"text/javascript\">
            window.location = \"update-list.php\"
          </script>";
    
           fclose($file);  
     }
 
 ?>
