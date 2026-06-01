<?php  
include("includes/header.php");

$first_day_this_month = date('Y-m-01'); 
$last_day_this_month  = date('Y-m-t');
//$check_slab=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pp) as totalleftamount from amount_detail where user_id='$userid' and status=1"));

 $check_slab=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pv) as totalleftamount from eshop_purchase_detail where user_id='$userid' and (product_type='Activation Product' || product_type='Upgrade Product') and pay_status=1"));

$tptal_repurchase11=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pv) as totalleftamount from eshop_purchase_detail where user_id='$userid' and (product_type='Activation Product' ||  product_type='Upgrade Product') and pay_status=1"));
$anual=0;
if ($tptal_repurchase11['totalleftamount']>0) {
    $tptal_repurchase11['totalleftamount']=$tptal_repurchase11['totalleftamount'];
   
}else{
    $tptal_repurchase11['totalleftamount']=0;
  
}

$date=date('Y-m-d');


$querys1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history where income_id='$userid' and position='left' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution'"));
$leftamt=$querys1['totalleftamount'];
if ($leftamt>0) {
   $leftamt=$leftamt;
 //  $leftamtpp=$leftamt*100;
}else{
   $leftamt=0; 
  // $leftamtpp=0;
}
$querys12=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history where income_id='$userid' and position='right' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution'"));
$rightamt=$querys12['totalrightamount'];
if ($rightamt>0) {
   $rightamt=$rightamt;
 //  $rightamtpp=$rightamt*100;
}else{
   $rightamt=0; 
 //   $rightamtpp=0;
}




$querys1_rank=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history where income_id='$userid' and position='left' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and description!='Carry Forword PV Edit By Admin'"));
$leftamt_rank=$querys1_rank['totalleftamount'];
if ($leftamt_rank>0) {
   $leftamt_rank=$leftamt_rank;

}else{
   $leftamt_rank=0; 
 
}
$querys12_rank=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history where income_id='$userid' and position='right' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and description!='Carry Forword PV Edit By Admin'"));
$rightamt_rank=$querys12_rank['totalrightamount'];
if ($rightamt_rank>0) {
   $rightamt_rank=$rightamt_rank;

}else{
   $rightamt_rank=0; 
 
}




// Find total monthly Repurchase




$tptal_repurchase=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pv) as totalleftamount from eshop_purchase_detail where user_id='$userid' and product_type='Repurchase Product' and pay_status=1  and purchase_date>='$first_day_this_month' and purchase_date<='$last_day_this_month'"));
$anual=0;
if ($tptal_repurchase['totalleftamount']>0) {
    $tptal_repurchase['totalleftamount']=$tptal_repurchase['totalleftamount'];
    $point=$tptal_repurchase['totalleftamount']/100;
}else{
    $tptal_repurchase['totalleftamount']=0;
    $point=0;
}



// if($f['designation']=='EXECUTIVE' && $tptal_repurchase['totalleftamount']>=200 && $f['repurchase_status']=='0') {

//       mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set repurchase_status='1' where user_id='".$f['user_id']."'");

//  }elseif ($f['designation']=='SILVER' && $tptal_repurchase['totalleftamount']>=200 && $f['repurchase_status']=='0') {
//      mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set repurchase_status='1' where user_id='".$f['user_id']."'");
//  }elseif ($f['designation']=='GOLD' && $tptal_repurchase['totalleftamount']>=400 && $f['repurchase_status']=='0') {
//      mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set repurchase_status='1' where user_id='".$f['user_id']."'");
//  }elseif ($f['designation']=='ROYAL GOLD' && $tptal_repurchase['totalleftamount']>=400 && $f['repurchase_status']=='0') {
//      mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set repurchase_status='1' where user_id='".$f['user_id']."'");
//  }elseif ($f['designation']=='PEARL' && $tptal_repurchase['totalleftamount']>=800 && $f['repurchase_status']=='0') {
//      mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set repurchase_status='1' where user_id='".$f['user_id']."'");
//  }elseif ($f['designation']=='TOPAZ' && $tptal_repurchase['totalleftamount']>=800 && $f['repurchase_status']=='0') {
//      mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set repurchase_status='1' where user_id='".$f['user_id']."'");
//  }elseif ($f['designation']=='EMERALD' && $tptal_repurchase['totalleftamount']>=1500 && $f['repurchase_status']=='0') {
//      mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set repurchase_status='1' where user_id='".$f['user_id']."'");
//  }elseif ($f['designation']=='RUBY' && $tptal_repurchase['totalleftamount']>=1500 && $f['repurchase_status']=='0') {
//      mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set repurchase_status='1' where user_id='".$f['user_id']."'");
//  }elseif ($f['designation']=='PLATINUM' && $tptal_repurchase['totalleftamount']>=2500 && $f['repurchase_status']=='0') {
//      mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set repurchase_status='1' where user_id='".$f['user_id']."'");
//  }elseif ($f['designation']=='DIAMOND' && $tptal_repurchase['totalleftamount']>=2500 && $f['repurchase_status']=='0') {
//      mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set repurchase_status='1' where user_id='".$f['user_id']."'");
//  }elseif ($f['designation']=='D. DIAMOND' && $tptal_repurchase['totalleftamount']>=3000 && $f['repurchase_status']=='0') {
//      mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set repurchase_status='1' where user_id='".$f['user_id']."'");
//  }elseif ($f['designation']=='VENUS' && $tptal_repurchase['totalleftamount']>=3000 && $f['repurchase_status']=='0') {
//      mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set repurchase_status='1' where user_id='".$f['user_id']."'");
//  }elseif ($f['designation']=='MERCURY' && $tptal_repurchase['totalleftamount']>=3500 && $f['repurchase_status']=='0') {
//      mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set repurchase_status='1' where user_id='".$f['user_id']."'");
//  }elseif ($f['designation']=='CROWN' && $tptal_repurchase['totalleftamount']>=3500 && $f['repurchase_status']=='0') {
//      mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set repurchase_status='1' where user_id='".$f['user_id']."'");
//  }elseif ($f['designation']=='CR. AMBASS.' && $tptal_repurchase['totalleftamount']>=4000 && $f['repurchase_status']=='0') {
//      mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set repurchase_status='1' where user_id='".$f['user_id']."'");
//  }elseif ($f['designation']=='GLOBAL AMM.' && $tptal_repurchase['totalleftamount']>=4000 && $f['repurchase_status']=='0') {
//      mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set repurchase_status='1' where user_id='".$f['user_id']."'");
//  }else{

//  }


//Code for Capping
$activation_date11=$f['next_repurchase_date'];
 $activation_date=$f['activation_date'];
 $date=date("Y-m-d");
 if ($activation_date>$date) {
  $timestamp = strtotime($activation_date);
 $day = date('d', $activation_date);
$next_date=date('Y-m-').$day;
 }else{
   $next_date = date("Y-m-d", strtotime("+1 months", strtotime($activation_date)));
 }
if ($f['repurchase_status']==1) {
 if ($f['next_repurchase_date']<$date) {
   mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set repurchase_status='0' where user_id='".$f['user_id']."'");
}
}
 if ($f['repurchase_status']==0) {
 $chech_re=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pv) as totalleftamount from eshop_purchase_detail where user_id='$userid' and product_type='Repurchase Product' and pay_status=1  and purchase_date>'".$f['next_repurchase_date']."' "));
$anual=0;
if ($chech_re['totalleftamount']>0) {
    $chech_re['totalleftamount']=$chech_re['totalleftamount'];
    $point=$chech_re['totalleftamount']/100;
}else{
    $chech_re['totalleftamount']=0;
    $point=0;
}

$chech_pointsf=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select point from opa_point where id='".$f['rank']."' "));

if ($chech_pointsf['point']<=$point && $chech_pointsf['point']!=''  &&  $point>0) {
   $next_dated = date("Y-m-d", strtotime("+1 months", strtotime($activation_date11)));
  mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set repurchase_status='1',next_repurchase_date='$next_dated' where user_id='".$f['user_id']."'");
}

}
                
                                      if($leftamt_rank>=500 && $rightamt_rank>=500 && $f['rank']=='0' && $f['designation']!='Free User') {
                              $rand=rand(1111111111,9999999999);
                              $date=date("Y-m-d");
                               $amount=3000;
                               if($f['id_no']!=''){
                                  $deduct=$amount*3.75/100;
                                  $per=3.75;
                                 }else{
                                   $deduct=$amount*3.75/100;
                                   $per=3.75;
                                 } 
                                $final=$amount-$deduct;
    
                                mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`last_rank`, `reward`,`bonus`,`date`, `status`) VALUES ('".$f['user_id']."','1','EXECUTIVE','1N/2D BOOT','3000','$date','0')");
                                  mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `credit_debit` (`id`, `transaction_no`, `user_id`, `credit_amt`, `debit_amt`, `admin_charge`, `receiver_id`, `sender_id`, `receive_date`, `ttype`, `TranDescription`, `Cause`, `Remark`, `invoice_no`, `product_name`, `status`, `ewallet_used_by`,`current_url`) VALUES (NULL, '$rand','".$f['user_id']."', '$final', '0', '$deduct', '123456', '".$f['user_id']."', '$date', 'Loyality Income', 'Loyality Income From Admin', '0', 'EXECUTIVE Level Loyality Income', '$rand', 'Loyality Income', '1', 'E Wallet','$per')");

                                   mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set rank='1',designation='EXECUTIVE',next_repurchase_date='$next_date' where user_id='".$f['user_id']."'");
                               
                         }elseif($leftamt_rank>=1500 && $rightamt_rank>=1500 && $f['rank']=='1' ) {
                              $rand=rand(1111111111,9999999999);
                              $date=date("Y-m-d");
                              $amount=8000;
                              if($f['id_no']!=''){
                                  $deduct=$amount*3.75/100;
                                  $per=3.75;
                                 }else{
                                   $deduct=$amount*3.75/100;
                                   $per=3.75;
                                 } 
                                $final=$amount-$deduct;

                                mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`last_rank`, `reward`,`bonus`,`date`, `status`) VALUES ('".$f['user_id']."','2','SILVER','1N/2D BOOT CAMP','8000','$date','0')");
                                mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `credit_debit` (`id`, `transaction_no`, `user_id`, `credit_amt`, `debit_amt`, `admin_charge`, `receiver_id`, `sender_id`, `receive_date`, `ttype`, `TranDescription`, `Cause`, `Remark`, `invoice_no`, `product_name`, `status`, `ewallet_used_by`,`current_url`) VALUES (NULL, '$rand','".$f['user_id']."', '$final', '0', '$deduct', '123456', '".$f['user_id']."', '$date', 'Loyality Income', 'Loyality Income From Admin', '0', 'SILVER Level Loyality Income', '$rand', 'Loyality Income', '1', 'E Wallet','$per')");

                                   mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set rank='2',designation='SILVER',next_repurchase_date='$next_date' where user_id='".$f['user_id']."'");
                               
                         }elseif($leftamt_rank>=3500 && $rightamt_rank>=3500 && $f['rank']=='2' ) {
                              $rand=rand(1111111111,9999999999);
                              $date=date("Y-m-d");

                              $amount=15000;
                              if($f['id_no']!=''){
                                  $deduct=$amount*3.75/100;
                                  $per=3.75;
                                 }else{
                                   $deduct=$amount*3.75/100;
                                   $per=3.75;
                                 } 
                                $final=$amount-$deduct;
                                mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`last_rank`, `reward`,`bonus`,`date`, `status`) VALUES ('".$f['user_id']."','3','GOLD','2N/3D HILL STATION TRIP','15000','$date','0')");
                                  mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `credit_debit` (`id`, `transaction_no`, `user_id`, `credit_amt`, `debit_amt`, `admin_charge`, `receiver_id`, `sender_id`, `receive_date`, `ttype`, `TranDescription`, `Cause`, `Remark`, `invoice_no`, `product_name`, `status`, `ewallet_used_by`,`current_url`) VALUES (NULL, '$rand','".$f['user_id']."', '$final', '0', '$deduct', '123456', '".$f['user_id']."', '$date', 'Loyality Income', 'Loyality Income From Admin', '0', 'GOLD Level Loyality Income', '$rand', 'Loyality Income', '1', 'E Wallet','$per')");
                                   mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set rank='3',designation='GOLD',next_repurchase_date='$next_date' where user_id='".$f['user_id']."'");
                               
                         }elseif($leftamt_rank>=7500 && $rightamt_rank>=7500 && $f['rank']=='3' ) {
                              $rand=rand(1111111111,9999999999);
                              $date=date("Y-m-d");

                              $amount=25000;
                              if($f['id_no']!=''){
                                  $deduct=$amount*3.75/100;
                                  $per=3.75;
                                 }else{
                                   $deduct=$amount*3.75/100;
                                   $per=3.75;
                                 } 
                                $final=$amount-$deduct;


                                mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`last_rank`, `reward`,`bonus`,`date`, `status`) VALUES ('".$f['user_id']."','4','ROYAL GOLD','3N/4D TRIP TO GOA','25000','$date','0')");
                                 mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `credit_debit` (`id`, `transaction_no`, `user_id`, `credit_amt`, `debit_amt`, `admin_charge`, `receiver_id`, `sender_id`, `receive_date`, `ttype`, `TranDescription`, `Cause`, `Remark`, `invoice_no`, `product_name`, `status`, `ewallet_used_by`,`current_url`) VALUES (NULL, '$rand','".$f['user_id']."', '$final', '0', '$deduct', '123456', '".$f['user_id']."', '$date', 'Loyality Income', 'Loyality Income From Admin', '0', 'ROYAL GOLD Level Loyality Income', '$rand', 'Loyality Income', '1', 'E Wallet','$per')");
  $amount1=10000;
                              if($f['id_no']!=''){
                                  $deduct1=$amount1*3.75/100;
                                  $per1=3.75;
                                 }else{
                                   $deduct1=$amount1*3.75/100;
                                   $per1=3.75;
                                 } 
                                $final1=$amount1-$deduct1;
                                 
                                 
                                 mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `credit_debit` (`id`, `transaction_no`, `user_id`, `credit_amt`, `debit_amt`, `admin_charge`, `receiver_id`, `sender_id`, `receive_date`, `ttype`, `TranDescription`, `Cause`, `Remark`, `invoice_no`, `product_name`, `status`, `ewallet_used_by`,`current_url`) VALUES (NULL, '$rand','".$f['user_id']."', '$final1', '0', '$deduct1', '123456', '".$f['user_id']."', '$date', 'Fund Income', 'Fund Income', '0', 'Bike Fund Income', '$rand', 'Fund Income', '1', 'E Wallet','$per1')");

                                  mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set rank='4',designation='ROYAL GOLD',next_repurchase_date='$next_date' where user_id='".$f['user_id']."'");
                               
                         }elseif($leftamt_rank>=15500 && $rightamt_rank>=15500 && $f['rank']=='4' ) {
                              $rand=rand(1111111111,9999999999);
                              $date=date("Y-m-d");

                              $amount=50000;
                              if($f['id_no']!=''){
                                  $deduct=$amount*3.75/100;
                                  $per=3.75;
                                 }else{
                                   $deduct=$amount*3.75/100;
                                   $per=3.75;
                                 } 
                                $final=$amount-$deduct;

                                mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`last_rank`, `reward`,`bonus`,`date`, `status`) VALUES ('".$f['user_id']."','5','PEARL','3N/4D TRIP TO THAILAND','50000','$date','0')");
                                  mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `credit_debit` (`id`, `transaction_no`, `user_id`, `credit_amt`, `debit_amt`, `admin_charge`, `receiver_id`, `sender_id`, `receive_date`, `ttype`, `TranDescription`, `Cause`, `Remark`, `invoice_no`, `product_name`, `status`, `ewallet_used_by`,`current_url`) VALUES (NULL, '$rand','".$f['user_id']."', '$final', '0', '$deduct', '123456', '".$f['user_id']."', '$date', 'Loyality Income', 'Loyality Income From Admin', '0', 'PEARL Level Loyality Income', '$rand', 'Loyality Income', '1', 'E Wallet','$per')");
                           
                                  mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set rank='5',designation='PEARL',next_repurchase_date='$next_date' where user_id='".$f['user_id']."'");
                               
                         }elseif($leftamt_rank>=31500 && $rightamt_rank>=31500 && $f['rank']=='5' ) {
                              $rand=rand(1111111111,9999999999);
                              $date=date("Y-m-d");

                        $amount=110000;
                              if($f['id_no']!=''){
                                  $deduct=$amount*3.75/100;
                                  $per=3.75;
                                 }else{
                                   $deduct=$amount*3.75/100;
                                   $per=3.75;
                                 } 
                                $final=$amount-$deduct;

                                mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`last_rank`, `reward`,`bonus`,`date`, `status`) VALUES ('".$f['user_id']."','6','TOPAZ','3N/4D TRIP TO BALI','110000','$date','0')");
                                  mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `credit_debit` (`id`, `transaction_no`, `user_id`, `credit_amt`, `debit_amt`, `admin_charge`, `receiver_id`, `sender_id`, `receive_date`, `ttype`, `TranDescription`, `Cause`, `Remark`, `invoice_no`, `product_name`, `status`, `ewallet_used_by`,`current_url`) VALUES (NULL, '$rand','".$f['user_id']."', '$final', '0', '$deduct', '123456', '".$f['user_id']."', '$date', 'Loyality Income', 'Loyality Income From Admin', '0', 'TOPAZ Level Loyality Income', '$rand', 'Loyality Income', '1', 'E Wallet','$per')");

                                   mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set rank='6',designation='TOPAZ',next_repurchase_date='$next_date' where user_id='".$f['user_id']."'");
                               
                         }elseif($leftamt_rank>=62500 && $rightamt_rank>=62500 && $f['rank']=='6' ) {
                              $rand=rand(1111111111,9999999999);
                              $date=date("Y-m-d");

                               $amount=200000;
                              if($f['id_no']!=''){
                                  $deduct=$amount*3.75/100;
                                  $per=3.75;
                                 }else{
                                   $deduct=$amount*3.75/100;
                                   $per=3.75;
                                 } 
                                $final=$amount-$deduct;

                                mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`last_rank`, `reward`,`bonus`,`date`, `status`) VALUES ('".$f['user_id']."','7','EMERALD','3N/4D DUBAI WITH WIFE','200000','$date','0')");
                                mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `credit_debit` (`id`, `transaction_no`, `user_id`, `credit_amt`, `debit_amt`, `admin_charge`, `receiver_id`, `sender_id`, `receive_date`, `ttype`, `TranDescription`, `Cause`, `Remark`, `invoice_no`, `product_name`, `status`, `ewallet_used_by`,`current_url`) VALUES (NULL, '$rand','".$f['user_id']."', '$final', '0', '$deduct', '123456', '".$f['user_id']."', '$date', 'Loyality Income', 'Loyality Income From Admin', '0', 'EMERALD Level Loyality Income', '$rand', 'Loyality Income', '1', 'E Wallet','$per')");

                                  mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set rank='7',designation='EMERALD',next_repurchase_date='$next_date' where user_id='".$f['user_id']."'");
                               
                         }elseif($leftamt_rank>=125000 && $rightamt_rank>=125000 && $f['rank']=='7' ) {
                              $rand=rand(1111111111,9999999999);
                              $date=date("Y-m-d");
                               $amount=450000;
                              if($f['id_no']!=''){
                                  $deduct=$amount*3.75/100;
                                  $per=3.75;
                                 }else{
                                   $deduct=$amount*3.75/100;
                                   $per=3.75;
                                 } 
                                $final=$amount-$deduct;


                                mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`last_rank`, `reward`,`bonus`,`date`, `status`) VALUES ('".$f['user_id']."','8','RUBY','4N/5D HONG & MACC WITH WIFE','450000','$date','0')");
                                       mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `credit_debit` (`id`, `transaction_no`, `user_id`, `credit_amt`, `debit_amt`, `admin_charge`, `receiver_id`, `sender_id`, `receive_date`, `ttype`, `TranDescription`, `Cause`, `Remark`, `invoice_no`, `product_name`, `status`, `ewallet_used_by`,`current_url`) VALUES (NULL, '$rand','".$f['user_id']."', '$final', '0', '$deduct', '123456', '".$f['user_id']."', '$date', 'Loyality Income', 'Loyality Income From Admin', '0', 'RUBY Level Loyality Income', '$rand', 'Loyality Income', '1', 'E Wallet','$per')");
     $amount1=150000;
                              if($f['id_no']!=''){
                                  $deduct1=$amount1*3.75/100;
                                  $per1=3.75;
                                 }else{
                                   $deduct1=$amount1*3.75/100;
                                   $per1=3.75;
                                 } 
                                $final1=$amount1-$deduct1;
                                 
                                 
                                 mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `credit_debit` (`id`, `transaction_no`, `user_id`, `credit_amt`, `debit_amt`, `admin_charge`, `receiver_id`, `sender_id`, `receive_date`, `ttype`, `TranDescription`, `Cause`, `Remark`, `invoice_no`, `product_name`, `status`, `ewallet_used_by`,`current_url`) VALUES (NULL, '$rand','".$f['user_id']."', '$final1', '0', '$deduct1', '123456', '".$f['user_id']."', '$date', 'Fund Income', 'Fund Income', '0', 'Car Fund Income', '$rand', 'Fund Income', '1', 'E Wallet','$per1')");

                                        mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set rank='8',designation='RUBY',next_repurchase_date='$next_date' where user_id='".$f['user_id']."'");
                               
                         }elseif($leftamt_rank>=250000 && $rightamt_rank>=250000 && $f['rank']=='8' ) {
                              $rand=rand(1111111111,9999999999);
                              $date=date("Y-m-d");
                           $amount=1000000;
                              if($f['id_no']!=''){
                                  $deduct=$amount*3.75/100;
                                  $per=3.75;
                                 }else{
                                   $deduct=$amount*3.75/100;
                                   $per=3.75;
                                 } 
                                $final=$amount-$deduct;


                                mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`last_rank`, `reward`,`bonus`,`date`, `status`) VALUES ('".$f['user_id']."','9','PLATINUM','4N/5D RUSSIA WITH WIFE','1000000','$date','0')");
                                 mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `credit_debit` (`id`, `transaction_no`, `user_id`, `credit_amt`, `debit_amt`, `admin_charge`, `receiver_id`, `sender_id`, `receive_date`, `ttype`, `TranDescription`, `Cause`, `Remark`, `invoice_no`, `product_name`, `status`, `ewallet_used_by`,`current_url`) VALUES (NULL, '$rand','".$f['user_id']."', '$final', '0', '$deduct', '123456', '".$f['user_id']."', '$date', 'Loyality Income', 'Loyality Income From Admin', '0', 'PLATINUM Level Loyality Income', '$rand', 'Loyality Income', '1', 'E Wallet','$per')");

                                   mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set rank='9',designation='PLATINUM',next_repurchase_date='$next_date' where user_id='".$f['user_id']."'");
                               
                         }elseif($leftamt_rank>=500000 && $rightamt_rank>=500000 && $f['rank']=='9' ) {
                              $rand=rand(1111111111,9999999999);
                              $date=date("Y-m-d");
                            $amount=2000000;
                              if($f['id_no']!=''){
                                  $deduct=$amount*3.75/100;
                                  $per=3.75;
                                 }else{
                                   $deduct=$amount*3.75/100;
                                   $per=3.75;
                                 } 
                                $final=$amount-$deduct;


                                mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`last_rank`, `reward`,`bonus`,`date`, `status`) VALUES ('".$f['user_id']."','10','DIAMOND','7N/8D SINGAPORE,MALA. & CRUISE WITH FAMILY','2000000','$date','0')");


                                  mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `credit_debit` (`id`, `transaction_no`, `user_id`, `credit_amt`, `debit_amt`, `admin_charge`, `receiver_id`, `sender_id`, `receive_date`, `ttype`, `TranDescription`, `Cause`, `Remark`, `invoice_no`, `product_name`, `status`, `ewallet_used_by`,`current_url`) VALUES (NULL, '$rand','".$f['user_id']."', '$final', '0', '$deduct', '123456', '".$f['user_id']."', '$date', 'Loyality Income', 'Loyality Income From Admin', '0', 'DIAMOND Level Loyality Income', '$rand', 'Loyality Income', '1', 'E Wallet','$per')");

                                    mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set rank='10',designation='DIAMOND',next_repurchase_date='$next_date' where user_id='".$f['user_id']."'");
                               
                         }elseif($leftamt_rank>=1000000 && $rightamt_rank>=1000000 && $f['rank']='10' ) {
                              $rand=rand(1111111111,9999999999);
                              $date=date("Y-m-d");
                                mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`last_rank`, `reward`,`bonus`,`date`, `status`) VALUES ('".$f['user_id']."','11','D. DIAMOND','6N/7D SWITZ. & PARIS WITH FAMILY','0','$date','0')");
  $amount1=1200000;
                              if($f['id_no']!=''){
                                  $deduct1=$amount1*3.75/100;
                                  $per1=3.75;
                                 }else{
                                   $deduct1=$amount1*3.75/100;
                                   $per1=3.75;
                                 } 
                                $final1=$amount1-$deduct1;
                                 
                                 
                                 mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `credit_debit` (`id`, `transaction_no`, `user_id`, `credit_amt`, `debit_amt`, `admin_charge`, `receiver_id`, `sender_id`, `receive_date`, `ttype`, `TranDescription`, `Cause`, `Remark`, `invoice_no`, `product_name`, `status`, `ewallet_used_by`,`current_url`) VALUES (NULL, '$rand','".$f['user_id']."', '$final1', '0', '$deduct1', '123456', '".$f['user_id']."', '$date', 'Fund Income', 'Fund Income', '0', 'House Fund Income', '$rand', 'Fund Income', '1', 'E Wallet','$per1')");

                                 mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set rank='11',designation='D. DIAMOND',next_repurchase_date='$next_date' where user_id='".$f['user_id']."'");
                              
                               
                         }elseif($leftamt_rank>=1500000 && $rightamt_rank>=1500000 && $f['rank']=='11' ) {
                              $rand=rand(1111111111,9999999999);
                              $date=date("Y-m-d");
                                mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`last_rank`, `reward`,`bonus`,`date`, `status`) VALUES ('".$f['user_id']."','12','TR. DIAMOND','6N/7D FIJI WITH WIFE','0','$date','0')");

                                  mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set rank='12',designation='TR. DIAMOND',next_repurchase_date='$next_date' where user_id='".$f['user_id']."'");
                          
                               
                         }elseif($leftamt_rank>=2500000 && $rightamt_rank>=2500000 && $f['rank']=='12' ) {
                              $rand=rand(1111111111,9999999999);
                              $date=date("Y-m-d");
                                mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`last_rank`, `reward`,`bonus`,`date`, `status`) VALUES ('".$f['user_id']."','13','VENUS','6N/7D MALDIVES WITH FAMILY','0','$date','0')");

                                 mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set rank='13',designation='VENUS',next_repurchase_date='$next_date' where user_id='".$f['user_id']."'");
                                  
                               
                         }elseif($leftamt_rank>=5000000 && $rightamt_rank>=5000000 && $f['rank']=='13' ) {
                              $rand=rand(1111111111,9999999999);
                              $date=date("Y-m-d");
                                mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`last_rank`, `reward`,`bonus`,`date`, `status`) VALUES ('".$f['user_id']."','14','MERCURY','6N/7D MAURITIUS WITH FAMILY','0','$date','0')");

                                  mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set rank='14',designation='MERCURY',next_repurchase_date='$next_date' where user_id='".$f['user_id']."'");
                               
                               
                         }elseif($leftamt_rank>=10000000 && $rightamt_rank>=10000000 && $f['rank']=='14' ) {
                              $rand=rand(1111111111,9999999999);
                              $date=date("Y-m-d");
                                mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`last_rank`, `reward`,`bonus`,`date`, `status`) VALUES ('".$f['user_id']."','15','CROWN','7N/8D LONDON WITH FAMILY','0','$date','0')");

                                 mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set rank='15',designation='CROWN',next_repurchase_date='$next_date' where user_id='".$f['user_id']."'");
                              
                               
                         }elseif($leftamt_rank>=20000000 && $rightamt_rank>=20000000 && $f['rank']=='15' ) {
                              $rand=rand(1111111111,9999999999);
                              $date=date("Y-m-d");
                                mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`last_rank`, `reward`,`bonus`,`date`, `status`) VALUES ('".$f['user_id']."','16','CROWN AMBASSADOR','7N/8D AUSTRALIA WITH FAMILY','0','$date','0')");

                                mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set rank='16',designation='CROWN AMBASSADOR',next_repurchase_date='$next_date' where user_id='".$f['user_id']."'");
                              
                               
                         }elseif($leftamt_rank>=40000000 && $rightamt_rank>=40000000 && $f['rank']=='16' ) {
                              $rand=rand(1111111111,9999999999);
                              $date=date("Y-m-d");
                                mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`last_rank`, `reward`,`bonus`,`date`, `status`) VALUES ('".$f['user_id']."','17','GLOBAL
AMBASSADOR','10N/11D USA WITH FAMILY','0','$date','0')");
                               
                                 mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set rank='17',designation='GLOBAL
AMBASSADOR',next_repurchase_date='$next_date' where user_id='".$f['user_id']."'");
                         }  









 if($check_slab['totalleftamount']>=25 && $f['user_rank_name']!='Affiliate') {

   mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set designation='Affiliate',user_rank_name='Affiliate',capping_slab='1',activation_date='$date' where user_id='".$f['user_id']."'");

 }


 if($check_slab['totalleftamount']>=25 && $f['capping_slab']=='0') {

   mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set designation='Affiliate',user_rank_name='Affiliate',capping_slab='1',activation_date='$date' where user_id='".$f['user_id']."'");

 }


 if($check_slab['totalleftamount']>=50 && $f['capping_slab']=='1') {

   mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set capping_slab='2' where user_id='".$f['user_id']."'");

 }

 if($check_slab['totalleftamount']>=100 && $f['capping_slab']=='2') {

   mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set capping_slab='3' where user_id='".$f['user_id']."'");

 }


//Code for Monthly Repurchase BV 

$querys11=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history_repurchase where income_id='$userid' and position='left' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and date>='$first_day_this_month' and date<='$last_day_this_month'"));
$leftamt1=$querys11['totalleftamount'];
if ($leftamt1>0) {
   $leftamt1=$leftamt1;
}else{
   $leftamt1=0; 
}
$querys122=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history_repurchase where income_id='$userid' and position='right' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and date>='$first_day_this_month' and date<='$last_day_this_month'"));
$rightamt2=$querys122['totalrightamount'];
if ($rightamt2>0) {
   $rightamt2=$rightamt2;
}else{
   $rightamt2=0; 
}


//Code for Update Leadership bonus











$lefts=0;
    $rights=0;
    $vccunt=mysqli_query($GLOBALS["___mysqli_ston"], "SELECT DISTINCT(leg) FROM `matrix_downline` WHERE `income_id`='$userid'");
    while($vccunt1=mysqli_fetch_array($vccunt))
    {
      $left=0;
      $right=0;
      $down=$vccunt1['user_id'];
$downleg=$vccunt1['leg'];

                $leg4=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history where income_id='$userid'  and leg='$downleg' and description!='Carry Forward BV' and date>='$first_day_this_month'  and date<='$last_day_this_month'"));
                $leg14=$leg4['totalleftamount'];

                          if($leg14>=24)
                            {
                              $rights++;
                            }
                            else
                            {
                              $rights=$rights;
                            }

                            if($rights>=4)
                            {
                              break;
                            }
     

    }





if($rights>=3 &&  $f['leader_rank']=='0') {

  mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set leader_rank='1' where user_id='".$f['user_id']."'");

}
if($rights>=4  &&  $f['leader_rank']!='2') {

  mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set leader_rank='2' where user_id='".$f['user_id']."'");

}


$f=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$f['user_id']."'"));




 ?>
<!DOCTYPE html>
<html>
    <head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">
        
        <?php include("includes/tittle.php");?>
        <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
        <meta http-equiv="X-UA-Compatible" content="IE=edge" />

        <!-- C3 charts css -->
        <link href="css/c3.min.css" rel="stylesheet" type="text/css"  />
        <link href="css/flaticon.css" rel="stylesheet" type="text/css"  />
        <!-- App css -->
        <link href="css/bootstrap.min.css" rel="stylesheet" type="text/css" />
        <link href="css/core.css" rel="stylesheet" type="text/css" />
        <link href="css/components.css" rel="stylesheet" type="text/css" />
        <link href="css/icons.css" rel="stylesheet" type="text/css" />
        <link href="css/pages.css" rel="stylesheet" type="text/css" />
        <link href="css/menu.css" rel="stylesheet" type="text/css" />
        <link href="css/responsive.css" rel="stylesheet" type="text/css" />

      <!--   <script src="js/modernizr.min.js"></script> -->
<style type="text/css">
    .enlarged{
        min-height: 0px !important;
    }
    #example2 {
		 border: 2px solid gray;
		 padding: 15px 10px;
		 box-shadow: 1px 1px 3px 2px #888888;
		 margin-top:20px;
		 background:#fff;
	}
	.mxb{
		margin-right:30px; 
		font-weight:700; 
		color:#000;
		float:left;
	}
	.mxb.last{
		margin-right:0;
	}
</style>


<meta charset="utf-8">

<link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css">
<script src="https://ajax.googleapis.com/ajax/libs/jquery/1.12.4/jquery.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script>
<script>
	$(document).ready(function(){
		$("#myModal").modal('show');
	});
</script>
    </head>


    <body >

 <!--pop up code-->
 <?php if($f['profile_status']==0)
 {
 ?>
 <div id="myModal" class="modal fade">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                <h4 class="modal-title">Account Information</h4>
            </div>
            <div class="modal-body">
				<p>Please Update Your Profile  Right Now.</p>
                <form>
                    <a href="update-profile.php" class="btn btn-primary text-right" style="margin-left: 400px;">Update Here</a>
                    <!--<button type="submit" class="btn btn-primary text-right"> Subscribe</button>-->
                </form>
            </div>
        </div>
    </div>
</div>
<?php } ?>
        <!-- Begin page -->
        <div id="wrapper">

            <!-- Top Bar Start -->
              <?php  include("includes/topbar.php"); ?>

            <!-- Top Bar End -->


            <!-- ========== Left Sidebar Start ========== -->
           <?php  include("includes/sidebar.php"); ?>
            <!-- Left Sidebar End -->



            <!-- ============================================================== -->
            <!-- Start right Content here -->
            <!-- ============================================================== -->
            <div class="content-page">
                <!-- Start content -->
                <div class="content">
                    <div class="container" style="width:auto;">
                        <div class="row">
							<div class="col-xs-12">
								<div class="page-title-box">
                                    <div class="row">
                                        <div class="col-md-6 col-sm-6">
                                            <h4 class="page-title">Dashboard ( Distributor Id : <?php echo $f['user_id'];?> )</h4>
                                        </div>
                                        <div class="col-md-6 col-sm-6">
                                          <ol class="breadcrumb p-0 m-0">
                                                <li>
                                                     <a href="#" style="font-size: 15px;font-weight: bold;">Designation : <?php 
                                                   if($f['designation']=='Free User')
                                                    {
                                                       echo "Free User";
                                                    }
                                                    else
                                                    {
                                                       echo $f['designation'];
                                                    }

                                                    ?></a>
                                                </li>
                                            </ol>
                                        </div>
                                    </div>
                                    <div class="clearfix"></div>
									
									<div class="col-xs-12" id="example2">
					<div class="mxb">
					    RECOGINATION
LEVEL : <?php 
                           if($f['designation']=='Free User')
                            {
                               echo "Free User";
                            }
                            else
                            {
                               echo $f['designation'];
                            }

                            ?>
                    </div>
                    <div class="mxb">
                        <?php
                            if ($check_slab['totalleftamount']>0) {
                                $check_slab['totalleftamount']=$check_slab['totalleftamount'];
                            }else{
                                 $check_slab['totalleftamount']=0;
                            }

 echo  "Self Purchase PV: ".$tptal_repurchase11['totalleftamount']; ?>
                    </div>
                     <div class="mxb">
                        <?php
                      
                            if ($f['capping_slab']==1) {
                                $capping=50000;
                            }else if ($f['capping_slab']==2) {
                                $capping=100000;
                            }else if ($f['capping_slab']==3) {
                                $capping=200000;
                            }else{
                                 $capping="N/A";
                            }

 echo  " Capping: ".$capping; ?>
                    </div>
                    <div class="mxb">
                        <?php
                            if ($f['leader_rank']>0) {
                                $f['leader_rank']="Pool ".$f['leader_rank'];
                            }else{
                                 $f['leader_rank']="N/A";
                            }

 echo  "Leadership Pool: ".$f['leader_rank'];


                            ?>
                    </div>
                    <div class="mxb last">
                        <?php
                            if ($f['repurchase_status']>0) {
                                $check_slab['repurchase_status']="Active";
                            }else{
                                 $check_slab['repurchase_status']="Inactive";
                            }

 echo  "Repurchase  Status: ".$check_slab['repurchase_status'];echo"<br>";
if ($f['next_repurchase_date']!='') {
  echo  "Next Repurchase Date: ".$f['next_repurchase_date'];
}

                            ?>
                    </div>
                      <div class="mxb last">
                        <?php
                    echo  "Annual Bonus Point: ". $f['apb_point'];

                            ?>
                    </div>
				</div>
				
				<div class="clearfix"></div>
                                </div>
							</div>
						</div>
                        <!-- end row -->
                        
          <?php                if($f['user_rank_name']=='Free User') { ?>


         <div class="row">
    <div class="col-md-12 no-right-padding">
                      <div class="desc" style="background: url(images/timer.jpg) 0% 85%;;padding: 10px 20px; font-size: 19px;color: #fff;border-radius: 3px;font-weight: initial;margin-bottom: 11px;text-align: center;">
                      <h2 style="color: #fff; padding-bottom: 14px;font-size: 17px;border-bottom: 1px solid #efefef;text-align: center;letter-spacing: 2px;"> Time left to Activation </h2>
             <?php
                                   $dates=$f['registration_datetyme'];
       
             ?>
                      <center><h1 style="color: #fff; font-family: 'Bree Serif', serif !important;" id="demo"></h1></center>
                      <script>
                                    var countDownDate = new Date("<?php echo date("Y-m-d H:i:s", strtotime($dates.'+30 days'));?>").getTime();
                                    var x = setInterval(function() {
                                    var now = new Date().getTime();
                                    var distance = countDownDate-now;
                                    var days = Math.floor(distance / (1000 * 60 * 60 * 24));
                                    var hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                                    var minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                                    var seconds = Math.floor((distance % (1000 * 60)) / 1000);
                                    document.getElementById("demo").innerHTML = days + "d " + hours + "h " + minutes + "m " + seconds + "s ";
                                    if (distance < 0) {
                                                clearInterval(x);
                                                document.getElementById("demo").innerHTML = "EXPIRED";
                                            }
                            }, 1000);
                  </script>
 </div>  
                  </section>
                       </div></div>
 <?php } ?>

         
                        <div class="row">

                            <div class="col-sm-4">
                                <a href="index.php">
                                <div class="card-box widget-box-two widget-two-custom">
                                    <div class="wigdet-two-content text-center">
                                        <p><img src="icons/IMG-20190730-WA0076.jpg" style="width: 103px !important;"></p>
                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Reports</p>
                                       </div>
                                </div>
                                </a>
                            </div><!-- end col -->

                             <div class="col-sm-4">
                                <a href="official-announcement.php">
                                <div class="card-box widget-box-two widget-two-custom">
                                    <div class="wigdet-two-content text-center">
                                        <p><img src="icons/IMG-20190730-WA0062.jpg" style="width: 80px !important;"></p>
                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Official Announcement</p>
                                       </div>
                                </div>
                                </a>
                            </div><!-- end col -->

                            <!--<div class="col-sm-3">-->
                            <!--    <a href="puc_product.php">-->
                            <!--    <div class="card-box widget-box-two widget-two-custom">-->
                            <!--        <div class="wigdet-two-content text-center">-->
                            <!--            <p><img src="icons/IMG-20190730-WA0065.jpg" style="width: 80px !important;"></p>-->
                            <!--            <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Shop Now</p>-->
                            <!--           </div>-->
                            <!--    </div>-->
                            <!--    </a>-->
                            <!--</div><!-- end col -->

                            <div class="col-sm-4">
                                <a href="direct-sponsor-member-report.php">
                                <div class="card-box widget-box-two widget-two-custom">
                                    <div class="wigdet-two-content text-center">
                                        <p><img src="icons/IMG-20190730-WA0070.jpg" style="width: 122px !important;"></p>
                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Direct Sponsor</p>
                                       </div>
                                </div>
                                </a>
                            </div><!-- end col -->

                          </div>
                            <div class="row">
                          <!--   <div class="col-sm-3">
                                <a href="designation-achiever.php">
                                <div class="card-box widget-box-two widget-two-custom">
                                    <div class="wigdet-two-content text-center">
                                        <p><img src="icons/IMG-20190928-WA0003.jpg" style="width: 121px !important;"></p>
                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Designation Achievers</p>
                                       </div>
                                </div>
                                </a>
                            </div>-->
                            <!--<div class="col-sm-3">-->
                            <!--    <a href="direct-member-tree.php">-->
                            <!--    <div class="card-box widget-box-two widget-two-custom">-->
                            <!--        <div class="wigdet-two-content text-center">-->
                            <!--            <p><img src="icons/IMG-20190927-WA0000.png" style="width: 103px !important;"></p>-->
                            <!--            <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Unilevel Tree</p>-->
                            <!--           </div>-->
                            <!--    </div>-->
                            <!--    </a>-->
                            <!--</div><!-- end col -->
                            <div class="col-sm-4">
                                <a href="direct-member-tree.php">
                                <div class="card-box widget-box-two widget-two-custom">
                                    <div class="wigdet-two-content text-center">
                                        <p><img src="icons/IMG-20190730-WA0080.jpg" style="width: 80px !important;"></p>
                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Genealogy Tree</p>
                                       </div>
                                </div>
                                </a>
                            </div><!-- end col -->
                          <!--   <div class="col-sm-3">
                                <a href="binary-tree-sponsor.php">
                                <div class="card-box widget-box-two widget-two-custom">
                                    <div class="wigdet-two-content text-center">
                                        <p><img src="icons/IMG-20190730-WA0051.jpg" style="width: 80px !important;"></p>
                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Registration</p>
                                       </div>
                                </div>
                                </a>
                            </div> --><!-- end col -->

                        


                            <div class="col-sm-4">
                                <a href="update-profile.php">
                                <div class="card-box widget-box-two widget-two-custom">
                                    <div class="wigdet-two-content text-center">
                                        <p><img src="icons/IMG-20190730-WA0078.jpg" style="width: 89px !important;"></p>
                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Update Profile</p>
                                       </div>
                                </div>
                                </a>
                            </div><!-- end col -->
  <div class="col-sm-4">
                                <a href="update-beneficiary.php">
                                <div class="card-box widget-box-two widget-two-custom">
                                    <div class="wigdet-two-content text-center">
                                        <p><img src="icons/IMG-20190730-WA0064.jpg" style="width: 105px !important;"></p>
                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Update Beneficiary</p>
                                       </div>
                                </div>
                                </a>
                            </div><!-- end col -->
                           </div>
                           <div class="row">
                          

                            <div class="col-sm-4">
                                <a href="update-password.php">
                                <div class="card-box widget-box-two widget-two-custom">
                                    <div class="wigdet-two-content text-center">
                                        <p><img src="icons/IMG-20190730-WA0042.jpg" style="width: 80px !important;"></p>
                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Update Password</p>
                                       </div>
                                </div>
                                </a>
                            </div><!-- end col -->

                            <div class="col-sm-4">
                                <a href="kyc_status.php">
                                <div class="card-box widget-box-two widget-two-custom">
                                    <div class="wigdet-two-content text-center">
                                        <p><img src="icons/IMG-20190730-WA0061.jpg" style="width: 80px !important;"></p>
                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Update KYC</p>
                                       </div>
                                </div>
                                </a>
                            </div><!-- end col -->


                           <div class="col-sm-4">
                                <a href="purchaseinvoice-report.php">
                                <div class="card-box widget-box-two widget-two-custom">
                                    <div class="wigdet-two-content text-center">
                                        <p><img src="icons/IMG-20190730-WA0041.jpg" style="width: 74px !important;"></p>
                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Purchase Invoice</p>
                                       </div>
                                </div>
                                </a>
                            </div><!-- end col -->
                            <!-- <div class="col-sm-3">-->
                            <!--    <a href="plan.php">-->
                            <!--    <div class="card-box widget-box-two widget-two-custom">-->
                            <!--        <div class="wigdet-two-content text-center">-->
                            <!--            <p><img src="icons/IMG-20190730-WA0057.jpg" style="width: 90px !important;"></p>-->
                            <!--            <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">Our Reward</p>-->
                            <!--           </div>-->
                            <!--    </div>-->
                            <!--    </a>-->
                            <!--</div><!-- end col -->
</div>
<div class="row">
                            <!-- <div class="col-sm-3">
                                <a href="used-epin.php">
                                <div class="card-box widget-box-two widget-two-custom">
                                    <div class="wigdet-two-content text-center">
                                        <p><img src="icons/IMG-20190730-WA0049.jpg" style="width: 80px !important;"></p>
                                        <p class="m-0 text-uppercase font-bold font-secondary text-overflow" title="Statistics">My Used Pin History</p>
                                       </div>
                                </div>
                                </a>
                            </div> --><!-- end col -->

                            


                           

                            

                        </div>

                       




                    </div> <!-- container -->

                </div> <!-- content -->

               <?php  include("includes/footer.php"); ?>

            </div>


            <!-- ============================================================== -->
            <!-- End Right content here -->
            <!-- ============================================================== -->


        </div>
        <!-- END wrapper -->



        <!-- jQuery  -->
        <script src="js/jquery.min.js"></script>
        <script src="js/bootstrap.min.js"></script>
        <script src="js/metisMenu.min.js"></script>
        <script src="js/waves.js"></script>
        <script src="js/jquery.slimscroll.js"></script>

        <!-- Counter js  -->
        <script src="js/jquery.waypoints.min.js"></script>
        <script src="js/jquery.counterup.min.js"></script>

        <!--C3 Chart-->
        <script type="text/javascript" src="js/d3.min.js"></script>
        <script type="text/javascript" src="js/c3.min.js"></script>

        <!--Echart Chart-->
		<script src="js/echarts-all.js"></script>

        <!-- Dashboard init -->
        <script src="js/jquery.dashboard.js"></script>

        <!-- App js -->
        <script src="js/jquery.core.js"></script>
        <script src="js/jquery.app.js"></script>

    </body>
</html>