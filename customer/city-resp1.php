<?php
session_start();

include("../lib/config.php");
$s_id=$_POST['s_id'];
	if(isset($_POST["s_id"]))
	{
	//check if its an ajax request, exit if not
	if(!isset($_SERVER['HTTP_X_REQUESTED_WITH']) AND strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) != 'xmlhttprequest') {
	die();
	}   
//	echo "SELECT * FROM cities WHERE state_id='".$s_id."'";die;
	//try connect to db
	$results = mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM cities WHERE state_id='".$s_id."'");
  if(mysqli_num_rows($results)>0){
    while($new_r=mysqli_fetch_array($results)){ ?>

    <option value="<?= $new_r['name']?>"<?php if ($f['city']==$new_r['name']) { echo "selected='selected'"; }?>  main_st="<?= $new_r['id']?>"><?= $new_r['name']?></option>

    <?php }

}else{ ?><option>Select A State First</option> <?php } } 
?>