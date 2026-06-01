<?php 
$rd = mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `user_registration` where user_rank_name!='Free User' and  user_id='$userid' "); 
while($rds=mysqli_fetch_array($rd)){
$user_id = $rds['user_id'];
inactive_user($user_id);
}

function inactive_user($user_id){
   $userid=$user_id;
 $date=date('Y-m-d');
 $smartship_date = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from amount_detail where user_id='$userid' GROUP by payment_date order by am_id desc limit 1"));
if($smartship_date['payment_date']!=''){
$expired_date = date('Y-m-d', strtotime($smartship_date['payment_date']. ' +28 days'));
if($date>$expired_date){
  mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET autoship_status='0',autoship_pv='0' where user_id='$userid'" );
}      
}

$countrep = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select am_id from amount_detail where user_id='$userid' "));
if($countrep==0 && $countrep!=''){
    $date=date('Y-m-d');
 $smartship_date2 = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select date,sum(pb_diff) as pb from lifejacket_subscription where user_id='$userid' GROUP by date order by id desc limit 1"));
if($smartship_date2['date']!=''){
$bv_total=$smartship_date2['pb'];
$expired_date = date('Y-m-d', strtotime($smartship_date2['date']. ' +28 days'));
if($date>$expired_date){
  mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET autoship_status='0',autoship_pv='0' where user_id='$userid'" );
}      
}
}

}

?>

<style>
    input,
    select{
        margin: 15px 0;
    }
</style>
<div class="topbar">

                <!-- LOGO -->
                <div class="topbar-left">
                    <!--<a href="index.php" class="logo"><span>Code<span>Fox</span></span><i class="mdi mdi-layers"></i></a>-->
                    <a href="index.php" class="logo">
                        <span>
                            <img src="images/logo.png" alt="">
                        </span>
                        <i>
                             <!--<img src="images/logo2.png" alt="" class="img-fluid" style="width:50px;height:auto !important;">-->
                     <!--<img src="images/logo-black.png" alt="" style="width:50px;height:auto !important;">-->
                        </i>
                    </a>
                </div>
                
                <?php
                                    /* $rank=$f['rank'];
                                     if($rank==4){
                                      $target = 200;
                                    }elseif($rank==5){
                                      $target = 400;
                                    }elseif($rank==6){
                                      $target = 400;
                                    }elseif($rank==7){
                                      $target = 800;
                                    }elseif($rank==8){
                                      $target = 800;
                                    }elseif($rank==9){
                                      $target = 1500;
                                    }elseif($rank==10){
                                      $target = 1500;
                                    }elseif($rank==11){
                                      $target = 2500;
                                    }elseif($rank==12){
                                      $target = 2500;
                                    }elseif($rank==13){
                                      $target = 3000;
                                    }elseif($rank==14){
                                      $target = 3000;
                                    }elseif($rank==15){
                                      $target = 3500;
                                    }elseif($rank==16){
                                      $target = 3500;
                                    }else{
                                      $target=0; 
                                    }*/
    
                                    /*$currentMonthStartDate = date('Y-m-01');
                                    $currentMonthEndDate = date('Y-m-t');
                                    $current_month_bv=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalbv from self_bv_history where user_id='".$f['user_id']."' and date>='$currentMonthStartDate' and date<='$currentMonthEndDate'"));
                                    $current_month_bv1=$current_month_bv['totalbv'];
                                    
                                     if($rank>=4 && !empty($current_month_bv1) && ($current_month_bv1>=$target)) {
                                        $repurchase=1;
                                    }else{
                                        $repurchase=0;  
                                    }*/
                ?>

                <!-- Button mobile view to collapse sidebar menu -->
                <div class="navbar navbar-default" role="navigation">
                    <div class="">

                        <!-- Navbar-left -->
                        <ul class="nav navbar-nav navbar-left nav-menu-left UserId">
                            <li>
                                <button type="button" class="button-menu-mobile open-left waves-effect">
                                    <i class="dripicons-menu"></i>
                                </button>
                                
                                <?php
                                     $packname=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from status_maintenance where id='".$f['user_plan']."'"));
                                     $amount=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from lifejacket_subscription where package='".$f['user_plan']."' and user_id='".$f['user_id']."'"));
                             
  $queryspv=$f['autoship_pv'];  

      
                                ?>
                                
                                 <li class="">My ID : <?php echo $f['user_id'];?> | Status : <?php if($f['user_plan']>=1){ echo "Active";}else{ echo "Inactive";}?> | My Package : <?php if($f['user_plan']>=1){ echo $packname['name'].' ['.CURRENCY.$amount['amount_diff'].']';}else{ echo "Inactive";}?> | My PV : <?php if($queryspv>0){ echo $queryspv;}else{ echo "0";}?></li>
                                
                                <!-- ,My Rank : <?php if($f['rank']>=1){ echo $f['rank_name'].'['.$f['rank_slab'].'%]';}else{ echo "Fresher[0%]";}?>)<li class="">( My Userid : <?php echo $f['user_id'];?>, My Self SRP : <?php if($f['self_purchase']>0){ echo $f['self_purchase'];}else{ echo "0";}?>,My ID Status : <?php if($f['user_plan']>1){ echo "Active";}else{ echo "Inactive";}?>,My Current Package : <?php if($f['user_plan']>=1){ echo $packname['type'].'['.$packname['name'].':'.$packname['amount'].']';}else{ echo "Inactive";}?>)</li>-->
                                
                                 <!-- <li class="">( My Userid : <?php echo $f['user_id'];?>, My Self BV : <?php if($f['self_purchase']>0){ echo $f['self_purchase'];}else{ echo "0";}?>,My ID Status : <?php if($f['first_buy_status']>0){ echo "Active";}else{ echo "Inactive";}?>,My Self RBV : <?php if($f['self_repurchase_bv']>0){ echo $f['self_repurchase_bv'];}else{ echo "0";}?>,Repurchase Status : <?php if($f['fully_active']>0){ echo "Active";}else{ echo "Inactive";}?>)</li>-->
                                
                           <!--  <li class="">( My Userid : <?php echo $f['user_id'];?>, My BV : <?php if($f['self_purchase']>0){ echo $f['self_purchase']+$f['self_repurchase_bv'];}else{ echo "0";}?>,My ID Status : <?php if($f['first_buy_status']>0){ echo "Active";}else{ echo "Inactive";}?>)</li>    -->
                                
                               <!-- <li class="">( My Userid : <?php echo $f['user_id'];?>, My PV : <?php if($f['self_purchase']>0){ echo $f['self_purchase'];}else{ echo "0";}?>,Capping : <?php echo $f['capping'];?>,My BV : <?php if($f['self_repurchase_bv']>0){ echo $f['self_repurchase_bv'];}else{ echo "0";}?>,Repurchase Status : <?php if($f['rank']>=4){ if($f['repurchase_status']>=1){ echo "Active";}else{ echo "Inactive";}}elseif($f['rank']<4){ echo "Active";}else{ }?>)</li>-->
                            </li>
                            
                        </ul>

                        <!-- Right(Notification) -->
                        <ul class="nav navbar-nav navbar-right">
                            
                        <?php if($userimage=='male3-256.png')
                              {
                                  $userimage1='male3-256.png';
                              }
                              else {
                                $userimage1=$userimage;
                              }
                              ?>

                            <li class="user-box">
                                <a href="update-profile.php" class="dropdown-toggle waves-effect user-link">
                               <strong style="color:black;"> <?php echo $f['first_name'].' '.$f['last_name'];?>  </strong>  <img src="<?php echo $userimage1;?>" alt="user-img" class="img-circle user-img">
                                </a>
                            </li>
							
							<li class="user-box"><a href="../logout.php" class="tlog">Logout</a></li>

                        </ul> <!-- end navbar-right -->

                    </div><!-- end container -->
                </div><!-- end navbar -->
            </div>
            <!-- Top Bar End -->