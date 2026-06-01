<?php include("lib/config.php");




$total_director=0;
 $date=date('Y-m-d'); 
$rd123 = mysqli_query($GLOBALS["___mysqli_ston"], "select user_id from user_date ");
while ($rds12aa = mysqli_fetch_array($rd123)) {
  $rds12 = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_date where user_id= '".$rds12aa['user_id']."'"));   
  
  $rd123as = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id= '".$rds12['user_id']."'")); 
  if ($rd123as==0) {
    $orgDate = $rds12['registration_date']; 
    
    
      $newDate2 = date("Y-m-d", strtotime($orgDate2));  

     mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `user_registration` (`id`, `user_id`, `ref_id`, `nom_id`, `username`, `first_name`, `email`, `telephone`, `registration_date`, `t_code`, `password`, `designation`, `user_rank_name`,`binary_pos`) VALUES (NULL, '".$rds12['user_id']."', '".$rds12['ref_id']."', '".$rds12['nom_id']."', '".$rds12['user_id']."', '".$rds12['fullname']."', '".$rds12['email']."', '".$rds12['telephone']."', '".$newDate."', '".$rds12['password']."','".$rds12['password']."','Affiliate','Affiliate','".$rds12['binary_pos']."')");
 


    mysqli_query($GLOBALS["___mysqli_ston"], "insert into final_e_wallet values(NULL,'".$rds12['user_id']."','0','0')");











  }
 }


//  $rd123 = mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id!='123456'");
// while ($rds12aa = mysqli_fetch_array($rd123)) {
// $nom=$rds12aa['ref_id'];
//     $l=1;

//   $rd123as = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from  matrix_downline1221 where down_id= '".$nom."'")); 
//   if ($rd123as>0 || $rds12aa['ref_id']!='123456') {
//    echo $rd123asaa = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from  matrix_downline1221 where down_id= '".$rds12aa['user_id']."'")); 
//      if ($rd123asaa==0) {
//       while($nom!='cmp'){
//                           if($nom!='cmp'){
//               mysqli_query($GLOBALS["___mysqli_ston"],"insert into    matrix_downline1221 set down_id='".$rds12aa['user_id']."', income_id='$nom', l_date='$date', status=0, level='$l', director_status='0'");
                
//                 $l++;
//                 $selectnompos=mysqli_query($GLOBALS["___mysqli_ston"],"select nom_id from user_registration where user_id='$nom'");
//                 $fetchnompos=mysqli_fetch_array($selectnompos);
//                 $nom=$fetchnompos['nom_id'];
//             }
//           } 
// }
//   }
      
// }
//   $nom=$rds12aa['ref_id'];
//     $l=1;
//           while($nom!='cmp'){
//                           if($nom!='cmp'){
//               mysqli_query($GLOBALS["___mysqli_ston"],"insert into  matrix_downline11a set down_id='".$rds12aa['user_id']."', income_id='$nom', l_date='$date', status=0, level='$l', director_status='0'");
                
//                 $l++;
//                 $selectnompos=mysqli_query($GLOBALS["___mysqli_ston"],"select ref_id from user_registration where user_id='$nom'");
//                 $fetchnompos=mysqli_fetch_array($selectnompos);
//                 $nom=$fetchnompos['ref_id'];
//             }
//           } 
// }


//  $rd123 = mysqli_query($GLOBALS["___mysqli_ston"], "select * from order_details ");
// while ($rds12aa = mysqli_fetch_array($rd123)) {

// $userid=$rds12aa['user_id'];
//     $net_amount=$rds12aa['order_value'];
//         $bv=$rds12aa['total_bv'];
//     $invoice_no=$rds12aa['order_id'];
//     $dateaa=$rds12aa['order_date'];
//     $date = date("Y-m-d", strtotime($dateaa)); 
//   mysqli_query($GLOBALS["___mysqli_ston"], "insert into amount_detail (`user_id`,`total_invoice_cv`,`invoice_no`,`net_amount`,`payment_date`,`pp`)
//           values('$userid','$bv','$invoice_no','$net_amount','$date','$bv')");
// $upliners=mysqli_query($GLOBALS["___mysqli_ston"], "select * from matrix_downline where down_id='$userid'");
//         while($upline=mysqli_fetch_array($upliners))
//         {
//         $income_id=$upline['income_id'];
//         $position=$upline['position'];
      
//         mysqli_query($GLOBALS["___mysqli_ston"], "insert into manage_bv_history values(NULL,'$income_id','$userid','$l','$bv','$position','Package Purchase Amount','$date',CURRENT_TIMESTAMP,'0','$bv')");
//         $l++;
//         }
// }


 $rd123 = mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id!='123456'");
while ($rds12aa = mysqli_fetch_array($rd123)) {
  $total_pv_team=0;
$userid=$rds12aa['user_id'];
$date=date('Y-m-d');
$stop_date1 = date('Y-m-d', strtotime($date . ' -28 day'));

$check_slabfsdd=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pp) as totalleftamount from amount_detail where user_id='$userid'"));

$total_team_point=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],"SELECT sum(am.pp) as teampurchase FROM `matrix_downline1221` as ur join amount_detail as am on am.user_id=ur.down_id  and ur.income_id='$userid'"));
   
  if ($total_team_point['teampurchase']>0) {
    $total_team_point['teampurchase']=$total_team_point['teampurchase'];
   
}else{
    $total_team_point['teampurchase']=0;
  
}

   $total_pv   = $check_slabfsdd['totalleftamount'];
  $total_pv_team   = $total_team_point['teampurchase']+$total_pv;
     if ($total_pv_team!='') {
 $total_team_point['teampurchase']=$total_team_point['teampurchase'];
}else{
  $total_team_point['teampurchase']=0;
}

    if ($total_pv_team > 40001) {
        $slab1 = 40;
       $rank = "Manager";
        $ppr=10;
    }else if($total_pv_team >= 30001 && $total_pv_team <= 40000){
        $slab1 = 35;
         $rank = "Distributor";
          $ppr=0;
    }else if($total_pv_team >= 10001 && $total_pv_team <= 30000){
        $slab1 = 30;
        $rank = "Distributor";
         $ppr=0;
    }else if($total_pv_team >= 3001 && $total_pv_team <= 10000){
        $slab1 = 25;
        $rank = "Distributor";
         $ppr=0;
    }else if($total_pv_team >= 1000 && $total_pv_team <= 3000){
        $slab1 = 20;
        $rank = "Distributor";
         $ppr=0;
    }else{
        $slab1 = 0;
        $rank = "";
        $ppr=0;
    }

       if ($slab1>0 && $f['slab']<$slab1) {
      
     mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set slab='$slab1',designation='$rank',director_per='$ppr',manager_qlfy_date='$date'  where user_id='$userid'");
    }
}

echo"closing";
?>
    
    
