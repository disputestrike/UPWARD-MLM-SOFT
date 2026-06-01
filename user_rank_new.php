<?php
include("lib/config.php");

$date=date('Y-m-d');

$rd = mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `user_registration` where user_rank_name!='Free User' and user_id='GH924447'");  //and user_id='GH924447'
while($rds=mysqli_fetch_array($rd)){
$user_id = $rds['user_id'];
$date=date('Y-m-d');
rank_update($user_id);
}
                       
function rank_update($user_id){
    $userid=$user_id;
 
$querys1_rank=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history where income_id='$userid' and position='left' and status=0"));

$leftamt_rank=$querys1_rank['totalleftamount'];

if ($leftamt_rank>0) {

   $leftamtpv=$leftamt_rank;

}else{

   $leftamtpv=0; 

}

$querys12_rank=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history where income_id='$userid' and position='right' and status=0"));

$rightamt_rank=$querys12_rank['totalrightamount'];

if ($rightamt_rank>0) {

   $rightamtpv=$rightamt_rank;

}else{

   $rightamtpv=0; 

}


if($leftamtpv <= $rightamtpv){
    $lesser_bv  = $leftamtpv;
  }else{
    $lesser_bv  = $rightamtpv;
  }
 $lesser_bv=1860;
$uid=$userid;

$activation0=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='$userid' "));


$activation1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$userid' order by direct_bv_ds desc limit 0,1"));
$activation2=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$userid' order by direct_bv_ds desc limit 1,1"));
$activation3=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$userid' order by direct_bv_ds desc limit 2,1"));
$activation4=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$userid' order by direct_bv_ds desc limit 3,1"));
   
     echo 'Userid-'.$uid.'<br>';  
  echo 'LTV-'.$lesser_bv.'<br>';
 //  echo 'Right PV-'.$rightamtpv.'<br>';
   echo 'STV-'.$activation0['direct_bv_ds'].'<br>';
   echo 'Max Leg-'.$activation1['direct_bv_ds'].'<br>';
   

  $ltv=$lesser_bv; 
  $stv=$activation0['direct_bv_ds']; 
  $maxlegt=$activation1['direct_bv_ds'];
  
   
 if($maxlegt>=250){
$maxleg=250;
$stv0=$stv-($maxlegt-$maxleg);
}else{
$stv0=$stv;    
}  
   
if($maxlegt>=500){
$maxleg=500;
$stv1=$stv-($maxlegt-$maxleg);
}else{
$stv1=$stv;    
}

if($maxlegt>=1500){
$maxleg=1500;
$stv2=$stv-($maxlegt-$maxleg);
}else{
$stv2=$stv;    
}

if($maxlegt>=3000){
$maxleg=3000;
$stv3=$stv-($maxlegt-$maxleg);
}else{
$stv3=$stv;    
}


if($maxlegt>=5000){
$maxleg=5000;
$stv4=$stv-($maxlegt-$maxleg);
}else{
$stv4=$stv;    
}

if($maxlegt>=7000){
$maxleg=5000;
$stv5=$stv-($maxlegt-$maxleg);
}else{
$stv5=$stv;    
}


if($maxlegt>=10000){
$maxleg=10000;
$stv6=$stv-($maxlegt-$maxleg);
}else{
$stv6=$stv;    
}


if($maxlegt>=13000){
$maxleg=13000;
$stv7=$stv-($maxlegt-$maxleg);
}else{
$stv7=$stv;    
}

if($maxlegt>=15000){
$maxleg=15000;
$stv8=$stv-($maxlegt-$maxleg);
}else{
$stv8=$stv;    
}


if($maxlegt>=20000){
$maxleg=20000;
$stv9=$stv-($maxlegt-$maxleg);
}else{
$stv9=$stv;    
}

if($maxlegt>=25000){
$maxleg=25000;
$stv10=$stv-($maxlegt-$maxleg);
}else{
$stv10=$stv;    
}

if($maxlegt>=50000){
$maxleg=50000;
$stv11=$stv-($maxlegt-$maxleg);
}else{
$stv11=$stv;    
}

if($maxlegt>=100000){
$maxleg=100000;
$stv12=$stv-($maxlegt-$maxleg);
}else{
$stv12=$stv;    
}

if($maxlegt>=125000){
$maxleg=125000;
$stv13=$stv-($maxlegt-$maxleg);
}else{
$stv13=$stv;    
}

echo 'Rank 0-'.$stv0.'<br>';
echo 'Rank 1-'.$stv1.'<br>';
echo 'Rank 2-'.$stv2.'<br>';
echo 'Rank 3-'.$stv3.'<br>';
echo 'Rank 4-'.$stv4.'<br>';
echo 'Rank 5-'.$stv5.'<br>';
echo 'Rank 6-'.$stv6.'<br>';
echo 'Rank 7-'.$stv7.'<br>';
echo 'Rank 8-'.$stv8.'<br>';
echo 'Rank 9-'.$stv9.'<br>';
echo 'Rank 10-'.$stv10.'<br>';
echo 'Rank 11-'.$stv11.'<br>';
echo 'Rank 12-'.$stv12.'<br>';
echo 'Rank 13-'.$stv13.'<br>';

die;
 if($ltv>=250 && $stv0>=250){
 
     
              $date = date('Y-m-d');
                  $rank_id=1;
                  $rank_name='Brand Partner';
                   $recom='25';
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from rank_achiever where user_id='".$uid."'  and status=0 and reward_id='$rank_id'"));
         if($check==0)
              {
                  mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`reward`,`firect_leg_id`,`second_leg_id`,`firect_leg_pv`,`second_leg_pv`,`date`,`status`) VALUES ('".$uid."','$rank_id','$rank_name','".$activation1['user_id']."','".$activation2['user_id']."','".$activation1['direct_bv_ds']."','".$activation2['direct_bv_ds']."','$date','0')");
                 
                  mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$uid."'" );

                 } 
             
         }
         
         
 if($ltv>=500 && $stv1>=1000){

     
              $date = date('Y-m-d');
                  $rank_id=2;
                  $rank_name='Star';
                   $recom='100';
           
           
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from rank_achiever where user_id='".$uid."'  and status=0 and reward_id='$rank_id'"));
         if($check==0)
              {
                // $recom1=$recom*2;
                //      $check1= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from credit_debit where user_id='".$uid."' and ttype='Rank Achievement Bonus' and Remark='$rank_id'"));
                //    if($check1==0)
                //         {
                //        mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$recom1','0','0','0','$uid','Admin','$date','Rank Achievement Bonus','Rank Achievement Bonus From $rank_name Rank','0','$rank_id','0','0','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  

                //         }
                  mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`reward`,`firect_leg_id`,`second_leg_id`,`firect_leg_pv`,`second_leg_pv`,`date`,`status`) VALUES ('".$uid."','$rank_id','$rank_name','".$activation1['user_id']."','".$activation2['user_id']."','".$activation1['direct_bv_ds']."','".$activation2['direct_bv_ds']."','$date','0')");
                 
                  mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$uid."'" );

$check1= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from my_rank where user_id='".$uid."' and (rank_count1!='0' OR rank_count2!='0' OR rank_count3!='0' OR rank_count4!='0' OR rank_count5!='0' OR rank_count6!='0' OR rank_count7!='0' OR rank_count8!='0' OR rank_count9!='0' OR rank_count10!='0' OR rank_count11!='0' OR rank_count12!='0' OR rank_count13!='0')"));
if($check1==0)
  {
$check1a= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from my_rank where user_id='".$uid."'"));
if($check1a==0)
  {    
mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `my_rank`(`user_id`, `rank_count1`) VALUES ('".$uid."','1')");    
  }else{
mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `my_rank` SET `rank_count1`='1' where user_id='".$uid."'" );
  }
 
  }
      


                 } 
             
         }


          if($ltv>=1500 && $stv2>=2000) {
              $date = date('Y-m-d');
                  $rank_id=3;
                  $rank_name='Star Maker';
             $recom='250';
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from rank_achiever where user_id='".$uid."' and reward_id='$rank_id' and status=0 and reward_id='$rank_id'"));
         if($check==0)
              {
           $recom1=$recom*2;

                  // $check1= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from credit_debit where user_id='".$uid."' and ttype='Rank Achievement Bonus' and Remark='$rank_id'"));
                  //  if($check1==0)
                  //       {
                  //      mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$recom1','0','0','0','$uid','Admin','$date','Rank Achievement Bonus','Rank Achievement Bonus From $rank_name Rank','0','$rank_id','0','0','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  

                       

                  //       }
                  // mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`reward`,`firect_leg_id`,`second_leg_id`,`firect_leg_pv`,`second_leg_pv`,`date`,`status`) VALUES ('".$uid."','$rank_id','$rank_name','".$activation1['user_id']."','".$activation2['user_id']."','".$activation1['direct_bv_ds']."','".$activation2['direct_bv_ds']."','$date','0')");
                 mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `rank_achiever` SET `reward_id`='$rank_id',`reward`='$rank_name' where user_id='".$uid."'" );
                  mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$uid."'" );
            
$check2= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from my_rank where user_id='".$uid."' and (rank_count2!='0' OR rank_count3!='0' OR rank_count4!='0' OR rank_count5!='0' OR rank_count6!='0' OR rank_count7!='0' OR rank_count8!='0' OR rank_count9!='0' OR rank_count10!='0' OR rank_count11!='0' OR rank_count12!='0' OR rank_count13!='0')"));
if($check2==0)
  {
$check2a= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from my_rank where user_id='".$uid."'"));
if($check2a==0)
  {    
mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `my_rank`(`user_id`, `rank_count2`) VALUES ('".$uid."','1')");    
  }else{
mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `my_rank` SET `rank_count2`='1' where user_id='".$uid."'" );
  }
 
  }

                 } 
             
         }



  if($ltv>=3000 && $stv3>=4000) {
              $date = date('Y-m-d');
                  $rank_id=4;
                  $rank_name='Manager';
             $recom='500';
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from rank_achiever where user_id='".$uid."' and reward_id='$rank_id' and status=0 and reward_id='$rank_id'"));
         if($check==0)
              {
                  // $check1= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from credit_debit where user_id='".$uid."' and ttype='Rank Achievement Bonus' and Remark='$rank_id'"));
                  //  if($check1==0)
                  //       {
                  //            $recom1=$recom*2;
                  //      mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$recom1','0','0','0','$uid','Admin','$date','Rank Achievement Bonus','Rank Achievement Bonus From $rank_name Rank','0','$rank_id','0','0','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  

                  //       }
                  // mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`reward`,`firect_leg_id`,`second_leg_id`,`firect_leg_pv`,`second_leg_pv`,`date`,`status`) VALUES ('".$uid."','$rank_id','$rank_name','".$activation1['user_id']."','".$activation2['user_id']."','".$activation1['direct_bv_ds']."','".$activation2['direct_bv_ds']."','$date','0')");
                   mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `rank_achiever` SET `reward_id`='$rank_id',`reward`='$rank_name' where user_id='".$uid."'" );
                  mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$uid."'" );
            
            
$check3= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from my_rank where user_id='".$uid."' and (rank_count3!='0' OR rank_count4!='0' OR rank_count5!='0' OR rank_count6!='0' OR rank_count7!='0' OR rank_count8!='0' OR rank_count9!='0' OR rank_count10!='0' OR rank_count11!='0' OR rank_count12!='0' OR rank_count13!='0')"));
if($check3==0)
  {
$check3a= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from my_rank where user_id='".$uid."'"));
if($check3a==0)
  {    
mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `my_rank`(`user_id`, `rank_count3`) VALUES ('".$uid."','6')");    
  }else{
mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `my_rank` SET `rank_count3`='6' where user_id='".$uid."'" );
  }
 
  }

                 } 
             
         }




          if($ltv>=5000 && $stv4>=7000) {
              $date = date('Y-m-d');
                  $rank_id=5;
                  $rank_name='Senior Manager';
             $recom='750';
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from rank_achiever where user_id='".$uid."' and reward_id='$rank_id' and status=0 and reward_id='$rank_id'"));
         if($check==0)
              {
                   // $check1= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from credit_debit where user_id='".$uid."' and ttype='Rank Achievement Bonus' and Remark='$rank_id'"));
                   // if($check1==0)
                   //      {
                   //           $recom1=$recom*2;
                   //     mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$recom1','0','0','0','$uid','Admin','$date','Rank Achievement Bonus','Rank Achievement Bonus From $rank_name Rank','0','$rank_id','0','0','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  

                   //      }
                  // mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`reward`,`firect_leg_id`,`second_leg_id`,`firect_leg_pv`,`second_leg_pv`,`date`,`status`) VALUES ('".$uid."','$rank_id','$rank_name','".$activation1['user_id']."','".$activation2['user_id']."','".$activation1['direct_bv_ds']."','".$activation2['direct_bv_ds']."','$date','0')");
                   mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `rank_achiever` SET `reward_id`='$rank_id',`reward`='$rank_name' where user_id='".$uid."'" );
                  mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$uid."'" );
            
$check4= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from my_rank where user_id='".$uid."' and (rank_count4!='0' OR rank_count5!='0' OR rank_count6!='0' OR rank_count7!='0' OR rank_count8!='0' OR rank_count9!='0' OR rank_count10!='0' OR rank_count11!='0' OR rank_count12!='0' OR rank_count13!='0')"));
if($check4==0)
  {
$check4a= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from my_rank where user_id='".$uid."'"));
if($check4a==0)
  {    
mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `my_rank`(`user_id`, `rank_count4`) VALUES ('".$uid."','6')");    
  }else{
mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `my_rank` SET `rank_count4`='6' where user_id='".$uid."'" );
  }
 
  }

                 } 
             
         }

         if($ltv>=7500 && $stv5>=11500) {
              $date = date('Y-m-d');
                  $rank_id=6;
                  $rank_name='Director';
            $recom='1000';
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from rank_achiever where user_id='".$uid."' and reward_id='$rank_id' and status=0 and reward_id='$rank_id'"));
         if($check==0)
              {
                   //   $check1= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from credit_debit where user_id='".$uid."' and ttype='Rank Achievement Bonus' and Remark='$rank_id'"));
                   // if($check1==0)
                   //      {
                   //           $recom1=$recom*2;
                   //     mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$recom1','0','0','0','$uid','Admin','$date','Rank Achievement Bonus','Rank Achievement Bonus From $rank_name Rank','0','$rank_id','0','0','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  

                   //      }
                  // mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`reward`,`firect_leg_id`,`second_leg_id`,`firect_leg_pv`,`second_leg_pv`,`date`,`status`) VALUES ('".$uid."','$rank_id','$rank_name','".$activation1['user_id']."','".$activation2['user_id']."','".$activation1['direct_bv_ds']."','".$activation2['direct_bv_ds']."','$date','0')");
                   mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `rank_achiever` SET `reward_id`='$rank_id',`reward`='$rank_name' where user_id='".$uid."'" );
                  mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$uid."'" );
            
      
$check5= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from my_rank where user_id='".$uid."' and (rank_count5!='0' OR rank_count6!='0' OR rank_count7!='0' OR rank_count8!='0' OR rank_count9!='0' OR rank_count10!='0' OR rank_count11!='0' OR rank_count12!='0' OR rank_count13!='0')"));
if($check5==0)
  {
$check5a= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from my_rank where user_id='".$uid."'"));
if($check5a==0)
  {    
mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `my_rank`(`user_id`, `rank_count5`) VALUES ('".$uid."','12')");    
  }else{
mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `my_rank` SET `rank_count5`='12' where user_id='".$uid."'" );
  }
 
  }
                 } 
             
         }

         if($ltv>=10000 && $stv6>=15000) {
              $date = date('Y-m-d');
                  $rank_id=7;
                  $rank_name='Senior Director';
             $recom='1250';
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from rank_achiever where user_id='".$uid."' and reward_id='$rank_id' and status=0 and reward_id='$rank_id'"));
         if($check==0)
              {
                //      $check1= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from credit_debit where user_id='".$uid."' and ttype='Rank Achievement Bonus' and Remark='$rank_id'"));
                //    if($check1==0)
                //         {
                // $recom1=$recom*2;
                //        mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$recom1','0','0','0','$uid','Admin','$date','Rank Achievement Bonus','Rank Achievement Bonus From $rank_name Rank','0','$rank_id','0','0','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  
                //         }
                  // mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`reward`,`firect_leg_id`,`second_leg_id`,`firect_leg_pv`,`second_leg_pv`,`date`,`status`) VALUES ('".$uid."','$rank_id','$rank_name','".$activation1['user_id']."','".$activation2['user_id']."','".$activation1['direct_bv_ds']."','".$activation2['direct_bv_ds']."','$date','0')");
                   mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `rank_achiever` SET `reward_id`='$rank_id',`reward`='$rank_name' where user_id='".$uid."'" );
                  mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$uid."'" );
            
$check6= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from my_rank where user_id='".$uid."' and (rank_count6!='0' OR rank_count7!='0' OR rank_count8!='0' OR rank_count9!='0' OR rank_count10!='0' OR rank_count11!='0' OR rank_count12!='0' OR rank_count13!='0')"));
if($check6==0)
  {
$check6a= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from my_rank where user_id='".$uid."'"));
if($check6a==0)
  {    
mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `my_rank`(`user_id`, `rank_count6`) VALUES ('".$uid."','12')");    
  }else{
mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `my_rank` SET `rank_count6`='12' where user_id='".$uid."'" );
  }
 
  }

                 } 
             
         }
		 
          if($ltv>=15000 && $stv7>=20000) {
              $date = date('Y-m-d');
                  $rank_id=8;
                  $rank_name='Excecutive';
            $recom='1500';
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from rank_achiever where user_id='".$uid."' and reward_id='$rank_id' and status=0 and reward_id='$rank_id'"));
         if($check==0)
              {
                  // $check1= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from credit_debit where user_id='".$uid."' and ttype='Rank Achievement Bonus' and Remark='$rank_id'"));
                  //  if($check1==0)
                  //       {

                  //            $recom1=$recom*2;
                  //      mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$recom1','0','0','0','$uid','Admin','$date','Rank Achievement Bonus','Rank Achievement Bonus From $rank_name Rank','0','$rank_id','0','0','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  

                       

                  //       }
                  // mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`reward`,`firect_leg_id`,`second_leg_id`,`firect_leg_pv`,`second_leg_pv`,`date`,`status`) VALUES ('".$uid."','$rank_id','$rank_name','".$activation1['user_id']."','".$activation2['user_id']."','".$activation1['direct_bv_ds']."','".$activation2['direct_bv_ds']."','$date','0')");
                   mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `rank_achiever` SET `reward_id`='$rank_id',`reward`='$rank_name' where user_id='".$uid."'" );
                  mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$uid."'" );
            
    $check7= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from my_rank where user_id='".$uid."' and (rank_count7!='0' OR rank_count8!='0' OR rank_count9!='0' OR rank_count10!='0' OR rank_count11!='0' OR rank_count12!='0' OR rank_count13!='0')"));
if($check7==0)
  {
$check7a= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from my_rank where user_id='".$uid."'"));
if($check7a==0)
  {    
mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `my_rank`(`user_id`, `rank_count7`) VALUES ('".$uid."','12')");    
  }else{
mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `my_rank` SET `rank_count7`='12' where user_id='".$uid."'" );
  }
 
  }  


                 } 
             
         }

           if($ltv>=20000 && $stv8>=35000) {
              $date = date('Y-m-d');
                  $rank_id=9;
                  $rank_name='Senior Excecutive';
            $recom='2500';
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from rank_achiever where user_id='".$uid."' and reward_id='$rank_id' and status=0 and reward_id='$rank_id'"));
         if($check==0)
              {
                 // $check1= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from credit_debit where user_id='".$uid."' and ttype='Rank Achievement Bonus' and Remark='$rank_id'"));
                 //   if($check1==0)
                 //        {
                 //             $recom1=$recom*2;
                 //       mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$recom1','0','0','0','$uid','Admin','$date','Rank Achievement Bonus','Rank Achievement Bonus From $rank_name Rank','0','$rank_id','0','0','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  

                       

                        // }
                  // mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`reward`,`firect_leg_id`,`second_leg_id`,`thrd_leg_id`,`firect_leg_pv`,`second_leg_pv`,`thrd_leg_pv`,`date`,`status`) VALUES ('".$uid."','$rank_id','$rank_name','".$activation1['user_id']."','".$activation2['user_id']."','".$activation3['user_id']."','".$activation1['direct_bv_ds']."','".$activation2['direct_bv_ds']."','".$activation3['direct_bv_ds']."','$date','0')");
                   mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `rank_achiever` SET `reward_id`='$rank_id',`reward`='$rank_name' where user_id='".$uid."'" );
                  mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$uid."'" );
            
      
            
    $check8= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from my_rank where user_id='".$uid."' and (rank_count8!='0' OR rank_count9!='0' OR rank_count10!='0' OR rank_count11!='0' OR rank_count12!='0' OR rank_count13!='0')"));
if($check8==0)
  {
$check8a= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from my_rank where user_id='".$uid."'"));
if($check8a==0)
  {    
mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `my_rank`(`user_id`, `rank_count8`) VALUES ('".$uid."','12')");    
  }else{
mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `my_rank` SET `rank_count8`='12' where user_id='".$uid."'" );
  }
 
  } 

                 } 
             
         }
         
           if($ltv>=30000 && $stv9>=50000) {
              $date = date('Y-m-d');
                  $rank_id=10;
                  $rank_name='Diamond';
            $recom='7500';
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from rank_achiever where user_id='".$uid."' and reward_id='$rank_id' and status=0 and reward_id='$rank_id'"));
         if($check==0)
              {
//                     $check1= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from credit_debit where user_id='".$uid."' and ttype='Rank Achievement Bonus' and Remark='$rank_id'"));
//                    if($check1==0)
//                         {
//                              $recom1=$recom*2;
//                        mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$recom1','0','0','0','$uid','Admin','$date','Rank Achievement Bonus','Rank Achievement Bonus From $rank_name Rank','0','$rank_id','0','0','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  

                       

//                         }
// $recom2='3000';

//                          $check2= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from credit_debit where user_id='".$uid."' and ttype='Global Pool Income' and Remark='$rank_id'"));
//                    if($check2==0)
//                         {
//                        mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$recom1','0','0','0','$uid','Admin','$date','Global Pool Income','Global Pool Income From $rank_name Rank','0','$rank_id','0','0','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  




//                         }
                  // mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`reward`,`firect_leg_id`,`second_leg_id`,`thrd_leg_id`,`firect_leg_pv`,`second_leg_pv`,`thrd_leg_pv`,`date`,`status`) VALUES ('".$uid."','$rank_id','$rank_name','".$activation1['user_id']."','".$activation2['user_id']."','".$activation3['user_id']."','".$activation1['direct_bv_ds']."','".$activation2['direct_bv_ds']."','".$activation3['direct_bv_ds']."','$date','0')");
                  mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `rank_achiever` SET `reward_id`='$rank_id',`reward`='$rank_name' where user_id='".$uid."'" );
                 
                  mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$uid."'" );
            
      
    $check9= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from my_rank where user_id='".$uid."' and (rank_count9!='0' OR rank_count10!='0' OR rank_count11!='0' OR rank_count12!='0' OR rank_count13!='0')"));
if($check9==0)
  {
$check9a= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from my_rank where user_id='".$uid."'"));
if($check9a==0)
  {    
mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `my_rank`(`user_id`, `rank_count9`) VALUES ('".$uid."','12')");    
  }else{
mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `my_rank` SET `rank_count9`='12' where user_id='".$uid."'" );
  }
 
  }

                 } 
             
         }
		 
           if($ltv>=40000 && $stv10>=75000) {
              $date = date('Y-m-d');
                  $rank_id=11;
                  $rank_name='Blue Diamond';
           $recom='10000';
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from rank_achiever where user_id='".$uid."' and reward_id='$rank_id' and status=0 and reward_id='$rank_id'"));
         if($check==0)
              {
                   //  $check1= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from credit_debit where user_id='".$uid."' and ttype='Rank Achievement Bonus' and Remark='$rank_id'"));
                   // if($check1==0)
                   //      {
                   //           $recom1=$recom*2;
                   //     mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$recom1','0','0','0','$uid','Admin','$date','Rank Achievement Bonus','Rank Achievement Bonus From $rank_name Rank','0','$rank_id','0','0','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  

                       

                   //      }

                   //      $recom2='5000';

                   //       $check2= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from credit_debit where user_id='".$uid."' and ttype='Global Pool Income' and Remark='$rank_id'"));
                   // if($check2==0)
                   //      {
                   //     mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$recom1','0','0','0','$uid','Admin','$date','Global Pool Income','Global Pool Income From $rank_name Rank','0','$rank_id','0','0','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  




                   //      }
                  // mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`reward`,`firect_leg_id`,`second_leg_id`,`thrd_leg_id`,`firect_leg_pv`,`second_leg_pv`,`thrd_leg_pv`,`date`,`status`) VALUES ('".$uid."','$rank_id','$rank_name','".$activation1['user_id']."','".$activation2['user_id']."','".$activation3['user_id']."','".$activation1['direct_bv_ds']."','".$activation2['direct_bv_ds']."','".$activation3['direct_bv_ds']."','$date','0')");
                  mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `rank_achiever` SET `reward_id`='$rank_id',`reward`='$rank_name' where user_id='".$uid."'" );
                 
                  mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$uid."'" );
            
$check10= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from my_rank where user_id='".$uid."' and (rank_count10!='0' OR rank_count11!='0' OR rank_count12!='0' OR rank_count13!='0')"));
if($check10==0)
  {
$check10a= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from my_rank where user_id='".$uid."'"));
if($check10a==0)
  {    
mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `my_rank`(`user_id`, `rank_count10`) VALUES ('".$uid."','12')");    
  }else{
mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `my_rank` SET `rank_count10`='12' where user_id='".$uid."'" );
  }
 
  }


                 } 
             
         }
         
		 
            if($ltv>=40000 && $stv11>=150000) {
              $date = date('Y-m-d');
                  $rank_id=12;
                  $rank_name='Black Diamond';
           $recom='25000';
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from rank_achiever where user_id='".$uid."' and reward_id='$rank_id' and status=0 and reward_id='$rank_id'"));
         if($check==0)
              { 
          //        $check1= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from credit_debit where user_id='".$uid."' and ttype='Rank Achievement Bonus' and Remark='$rank_id'"));
          //          if($check1==0)
          //               {
          //                    $recom1=$recom*2;
          //              mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$recom1','0','0','0','$uid','Admin','$date','Rank Achievement Bonus','Rank Achievement Bonus From $rank_name Rank','0','$rank_id','0','0','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  

                       

          //               }
          // $recom2='9000';

          //                $check2= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from credit_debit where user_id='".$uid."' and ttype='Global Pool Income' and Remark='$rank_id'"));
          //          if($check2==0)
          //               {
          //              mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$recom1','0','0','0','$uid','Admin','$date','Global Pool Income','Global Pool Income From $rank_name Rank','0','$rank_id','0','0','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  




          //               }
                  // mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`reward`,`firect_leg_id`,`second_leg_id`,`thrd_leg_id`,`firect_leg_pv`,`second_leg_pv`,`thrd_leg_pv`,`date`,`status`) VALUES ('".$uid."','$rank_id','$rank_name','".$activation1['user_id']."','".$activation2['user_id']."','".$activation3['user_id']."','".$activation1['direct_bv_ds']."','".$activation2['direct_bv_ds']."','".$activation3['direct_bv_ds']."','$date','0')");
                   mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `rank_achiever` SET `reward_id`='$rank_id',`reward`='$rank_name' where user_id='".$uid."'" );
                  mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$uid."'" );
            
$check11= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from my_rank where user_id='".$uid."' and (rank_count11!='0' OR rank_count12!='0' OR rank_count13!='0')"));
if($check11==0)
  {
$check11a= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from my_rank where user_id='".$uid."'"));
if($check11a==0)
  {    
mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `my_rank`(`user_id`, `rank_count11`) VALUES ('".$uid."','12')");    
  }else{
mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `my_rank` SET `rank_count11`='12' where user_id='".$uid."'" );
  }
 
  }


                 } 
             
         }
         
             if($ltv>=50000 && $stv12>=300000) {
              $date = date('Y-m-d');
                  $rank_id=13;
                  $rank_name='Crown Diamond';
             $recom='75000';
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from rank_achiever where user_id='".$uid."' and reward_id='$rank_id' and status=0 and reward_id='$rank_id'"));
         if($check==0)
              {
                   // $check1= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from credit_debit where user_id='".$uid."' and ttype='Rank Achievement Bonus' and Remark='$rank_id'"));
                   // if($check1==0)
                   //      {
                   //           $recom1=$recom*2;
                   //     mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$recom1','0','0','0','$uid','Admin','$date','Rank Achievement Bonus','Rank Achievement Bonus From $rank_name Rank','0','$rank_id','0','0','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  

                       

                   //      }

                   //      $recom2='15000';

                   //       $check2= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from credit_debit where user_id='".$uid."' and ttype='Global Pool Income' and Remark='$rank_id'"));
                   // if($check2==0)
                   //      {
                   //     mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$recom1','0','0','0','$uid','Admin','$date','Global Pool Income','Global Pool Income From $rank_name Rank','0','$rank_id','0','0','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  




                   //      }
                  // mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`reward`,`firect_leg_id`,`second_leg_id`,`thrd_leg_id`,`firect_leg_pv`,`second_leg_pv`,`thrd_leg_pv`,`date`,`status`) VALUES ('".$uid."','$rank_id','$rank_name','".$activation1['user_id']."','".$activation2['user_id']."','".$activation3['user_id']."','".$activation1['direct_bv_ds']."','".$activation2['direct_bv_ds']."','".$activation3['direct_bv_ds']."','$date','0')");
                 
                   mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `rank_achiever` SET `reward_id`='$rank_id',`reward`='$rank_name' where user_id='".$uid."'" );
                  mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$uid."'" );
            
      $check12= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from my_rank where user_id='".$uid."' and (rank_count12!='0' OR rank_count13!='0')"));
if($check12==0)
  {
$check12a= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from my_rank where user_id='".$uid."'"));
if($check12a==0)
  {    
mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `my_rank`(`user_id`, `rank_count12`) VALUES ('".$uid."','12')");    
  }else{
mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `my_rank` SET `rank_count12`='12' where user_id='".$uid."'" );
  }
 
  }


                 } 
             
         }
		 
		 
          if($ltv>=50000 && $stv13>=500000) {
              $date = date('Y-m-d');
                  $rank_id=14;
                  $rank_name='Upward Crown Ambassador';
            $recom='150500';
                $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from rank_achiever where user_id='".$uid."' and reward_id='$rank_id' and status=0 and reward_id='$rank_id'"));
         if($check==0)
              {
                // $check1= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from credit_debit where user_id='".$uid."' and ttype='Rank Achievement Bonus' and Remark='$rank_id'"));
                //    if($check1==0)
                //         {
                //              $recom1=$recom*2;
                //        mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$recom1','0','0','0','$uid','Admin','$date','Rank Achievement Bonus','Rank Achievement Bonus From $rank_name Rank','0','$rank_id','0','0','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  

                       

                //         }


                //         $recom2='30000';

                //          $check2= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from credit_debit where user_id='".$uid."' and ttype='Global Pool Income' and Remark='$rank_id'"));
                //    if($check2==0)
                //         {
                //        mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$recom1','0','0','0','$uid','Admin','$date','Global Pool Income','Global Pool Income From $rank_name Rank','0','$rank_id','0','0','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  




                //         }
                  // mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`reward`,`firect_leg_id`,`second_leg_id`,`thrd_leg_id`,`firect_leg_pv`,`second_leg_pv`,`thrd_leg_pv`,`date`,`status`) VALUES ('".$uid."','$rank_id','$rank_name','".$activation1['user_id']."','".$activation2['user_id']."','".$activation3['user_id']."','".$activation1['direct_bv_ds']."','".$activation2['direct_bv_ds']."','".$activation3['direct_bv_ds']."','$date','0')");
                 
                   mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `rank_achiever` SET `reward_id`='$rank_id',`reward`='$rank_name' where user_id='".$uid."'" );
                  mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='$rank_id',`rank_name`='$rank_name' where user_id='".$uid."'" );
            
 $check13= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from my_rank where user_id='".$uid."' and rank_count13!='0' "));
if($check13==0)
  {
$check13a= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from my_rank where user_id='".$uid."'"));
if($check13a==0)
  {    
mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `my_rank`(`user_id`, `rank_count13`) VALUES ('".$uid."','12')");    
  }else{
mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `my_rank` SET `rank_count13`='13' where user_id='".$uid."'" );
  }
 
  }


                 } 
             
         }
}

echo "User Rank Update Done";
