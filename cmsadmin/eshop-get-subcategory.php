<?php include("../lib/config.php");
if($_GET['cat_id'] > 0){
$action=mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_categories where parent_cat='".$_GET['cat_id']."' and status=0");
//$data=mysql_fetch_array($action);
$res = '<option value="">--Select Sub Category--</option>';
while($data=mysqli_fetch_array($action)) { 
    $name = $data['name'];
    $id = $data['category_id'];
    $res .= '<option value="'.$id.'"> '.$name.'</option>';
 }
 echo $res;
}