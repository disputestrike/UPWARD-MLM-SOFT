<?php include("lib/config.php");




// $total_director=0;
//  $date=date('Y-m-d'); 
// $rd123 = mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `new_data`  order by id desc ");
// while ($rds12 = mysqli_fetch_array($rd123)) {


//       mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `user_registration` (`id`, `user_id`, `ref_id`, `nom_id`, `username`, `first_name`, `email`, `telephone`, `registration_date`, `t_code`, `password`, `designation`, `user_rank_name`,`binary_pos`,`state`,`city`,`address`,`activation_date`) VALUES
//       (NULL, '".$rds12['userid']."', '".$rds12['ref_id']."', '".$rds12['nom_id']."', '".$rds12['userid']."', '".$rds12['name']."', '".$rds12['email']."', '".$rds12['mobile']."', '".$rds12['reg']."', '".$rds12['pass']."','".$rds12['pass']."','".$rds12['rank']."','".$rds12['rank']."','".$rds12['position']."','".$rds12['state']."','".$rds12['city']."','".$rds12['address']."','".$rds12['active_date']."')");
 
// }


//   $rd123 = mysqli_query($GLOBALS["___mysqli_ston"], "select user_id,binary_pos,ref_id,nom_id from user_registration where id>11869");
// while ($rds12aa = mysqli_fetch_array($rd123)) {
// $nom123=$rds12aa['ref_id'];
//     $l=1;
//  $date=date('Y-m-d'); 
// $user_id=$rds12aa['user_id'];
// $binary_pos=$rds12aa['binary_pos'];
//     $rd123asaa = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from  user_registration where user_id= '".$rds12aa['nom_id']."'")); 
// if ($rd123asaa>0) {
//     $rds12aa['user_id'];
// }else{

//   echo $rds12aa['user_id'];
// }


// }
 


 $rd123 = mysqli_query($GLOBALS["___mysqli_ston"], "select user_id,binary_pos,ref_id,nom_id from user_registration where user_id!='123456'");
while ($rds12aa = mysqli_fetch_array($rd123)) {
$nom123=$rds12aa['ref_id'];
    $l=1;
 $date=date('Y-m-d'); 
$user_id=$rds12aa['user_id'];
$binary_pos=$rds12aa['binary_pos'];
    $rd123asaa = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from  matrix_downline1212 where down_id= '".$rds12aa['user_id']."'")); 
     if ($rd123asaa==0) {
  while($nom123!='cmp'){
          if($nom123!='cmp'){
        mysqli_query($GLOBALS["___mysqli_ston"], "insert into matrix_downline1212 set down_id='".$user_id."', income_id='$nom123', l_date='$date', status=0, level='$l1', leg='$leg', `group_type`='$group'");
        $l1++;
        $selectnompos1=mysqli_query($GLOBALS["___mysqli_ston"], "select ref_id,ref_leg,group_type from user_registration where user_id='$nom123' ");
        $fetchnompos1=mysqli_fetch_array($selectnompos1);
        $nom123=$fetchnompos1['ref_id'];
        $leg=$fetchnompos1['ref_leg'];
        $group=$fetchnompos1['group_type'];
        }
        }
}
 

 $rd123asaaaa = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select id from  level_income_binary where down_id= '".$rds12aa['user_id']."'")); 
     if ($rd123asaaaa==0) {
$nom=$rds12aa['nom_id'];
$pos=$binary_pos;
  $l    = 1;
        while($nom!='cmp'){
          if($nom!='cmp'){
            mysqli_query($GLOBALS["___mysqli_ston"], "insert into level_income_binary set down_id='$user_id', income_id='$nom', leg='$pos', l_date='".date('Y-m-d')."', status=0, level='$l'");
            $l++;
            $selectnompos=mysqli_query($GLOBALS["___mysqli_ston"], "select binary_pos, nom_id from user_registration where user_id='$nom' ");
            $fetchnompos= mysqli_fetch_array($selectnompos);
            $pos    = $fetchnompos['binary_pos'];
            $nom    = $fetchnompos['nom_id'];
          }
        }

 }     
}






//  $rd123 = mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id!='123456'");
// while ($rds12aa = mysqli_fetch_array($rd123)) {
// $nom123=$rds12aa['user_id'];
//     $l=1;
//  $date=date('Y-m-d'); 
//  $uid=$rds12aa['user_id'];
//  $self_purchase=$rds12aa['self_purchase_old'];


//  if ($self_purchase>0) {
//  commission_pv($nom123,$self_purchase);
//  }

// }


// function commission_pv($user1,$total_bv)
// {
// $user_id=$user1;
// $date=date('Y-m-d');
// $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
// $invoice_no=$invoice_no;

// $l= 1;

//   $upliners=mysqli_query($GLOBALS["___mysqli_ston"], "select * from level_income_binary where down_id='$user1'");
//         while($upline=mysqli_fetch_array($upliners))
//         {
//         $income_id=$upline['income_id'];
//         $position=$upline['leg'];
//         mysqli_query($GLOBALS["___mysqli_ston"], "insert into manage_bv_history values(NULL,'$income_id','$user_id','$l','$total_bv','$position','Package Purchase Amount','$date',CURRENT_TIMESTAMP,'1','$total_bv')");
        
//      $l++;
//         }

//   }





echo"closing";
?>
    
    
