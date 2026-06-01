<?php
include("../lib/config.php");
// manage secure login of user account
if(!isset($_SESSION['token_id'])){
  header("Location:login.php");
}
else if(isset($_SESSION['token_id'])){
  if($_SESSION['token_id'] != md5($_SESSION['user_id'])){
    header("Location:login.php");
  }
  else{
    $condition = " where user_id ='".$_SESSION['user_id']."'";
    $args_user = $mxDb->get_information('admin', '*', $condition,true, 'assoc');
  }
}

   $user_id=$_SESSION['user_id'];
   
   $admincntwh=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from admin where user_id='".$user_id."'"));
         if($admincntwh['country']=='All')
        {
         $countrywh=''; 
          
        }else{
            $countrywh = "country = '" . $admincntwh['country'] . "' ";  
           
        }
// store random no for security
$_SESSION['rand'] = mt_rand(1111111,9999999); 
$first_day_this_month = date('Y-m-01'); 

$last_day_this_month  = date('Y-m-t');
  
/*$left_jan   = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select user_id from user_registration where  registration_date>='".date('Y-01-01')."' AND registration_date<='".date('Y-01-31')."' "));
$left_feb   = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select user_id from user_registration where  registration_date>='".date('Y-02-01')."' AND registration_date<='".date('Y-02-31')."' "));
$left_march = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select user_id from user_registration where  registration_date>='".date('Y-03-01')."' AND registration_date<='".date('Y-03-31')."' "));
$left_April = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select user_id from user_registration where  registration_date>='".date('Y-04-01')."' AND registration_date<='".date('Y-04-31')."' "));
$left_may   = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select user_id from user_registration where  registration_date>='".date('Y-05-01')."' AND registration_date<='".date('Y-05-31')."' "));
$left_june  = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select user_id from user_registration where  registration_date>='".date('Y-06-01')."' AND registration_date<='".date('Y-06-31')."' "));
$left_july  = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select user_id from user_registration where  registration_date>='".date('Y-07-01')."' AND registration_date<='".date('Y-07-31')."' "));
$left_aug   = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select user_id from user_registration where  registration_date>='".date('Y-08-01')."' AND registration_date<='".date('Y-08-31')."'  "));
$left_sep   = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select user_id from user_registration where  registration_date>='".date('Y-09-01')."' AND registration_date<='".date('Y-09-31')."'  "));
$left_oct   = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select user_id from user_registration where  registration_date>='".date('Y-10-01')."' AND registration_date<='".date('Y-10-31')."'  "));
$left_nov   = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select user_id from user_registration where  registration_date>='".date('Y-11-01')."' AND registration_date<='".date('Y-11-31')."'  "));
$left_dec   = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select user_id from user_registration where  registration_date>='".date('Y-12-01')."' AND registration_date<='".date('Y-12-31')."'  "));
$month__left_result = array($left_jan,$left_feb,$left_march,$left_April,$left_may,$left_june,$left_july,$left_aug,$left_sep,$left_oct,$left_nov,$left_dec);
$final_array = array('left' => $month__left_result);
$left_final = $final_array['left'];
*/


    if($admincntwh['country']=='All'){
        $left_jan   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(lfs.amount) as total1 FROM `lifejacket_subscription` lfs inner join `user_registration` ur on lfs.user_id=ur.user_id WHERE  lfs.date>='".date('Y-01-01')."' AND lfs.date<='".date('Y-01-31')."' $countrywh"));
        if ($left_jan['total1']=='') { $left_jan=0; }else{  $left_jan=(int)$left_jan['total1']; }
        
        $left_feb   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(lfs.amount) as total1 FROM `lifejacket_subscription` lfs inner join `user_registration` ur on lfs.user_id=ur.user_id WHERE  lfs.date>='".date('Y-02-01')."' AND lfs.date<='".date('Y-02-31')."' $countrywh"));
        if ($left_feb['total1']=='') { $left_feb=0; }else{  $left_feb=(int)$left_feb['total1']; }
        
        $left_march = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(lfs.amount) as total1 FROM `lifejacket_subscription` lfs inner join `user_registration` ur on lfs.user_id=ur.user_id WHERE  lfs.date>='".date('Y-03-01')."' AND lfs.date<='".date('Y-03-31')."' $countrywh"));
        if ($left_march['total1']=='') { $left_march=0; }else{  $left_march=(int)$left_march['total1']; }
        
        $left_April = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(lfs.amount) as total1 FROM `lifejacket_subscription` lfs inner join `user_registration` ur on lfs.user_id=ur.user_id WHERE  lfs.date>='".date('Y-04-01')."' AND lfs.date<='".date('Y-04-31')."' $countrywh"));
        if ($left_April['total1']=='') { $left_April=0; }else{  $left_April=(int)$left_April['total1']; }
        
        $left_may   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(lfs.amount) as total1 FROM `lifejacket_subscription` lfs inner join `user_registration` ur on lfs.user_id=ur.user_id WHERE  lfs.date>='".date('Y-05-01')."' AND lfs.date<='".date('Y-05-31')."' $countrywh"));
        if ($left_may['total1']=='') { $left_may=0; }else{  $left_may=(int)$left_may['total1']; }
        
        $left_june  = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(lfs.amount) as total1 FROM `lifejacket_subscription` lfs inner join `user_registration` ur on lfs.user_id=ur.user_id WHERE  lfs.date>='".date('Y-06-01')."' AND lfs.date<='".date('Y-06-31')."' $countrywh"));
        if ($left_june['total1']=='') { $left_june=0; }else{  $left_june=(int)$left_june['total1']; }
        
        $left_july  = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(lfs.amount) as total1 FROM `lifejacket_subscription` lfs inner join `user_registration` ur on lfs.user_id=ur.user_id WHERE  lfs.date>='".date('Y-07-01')."' AND lfs.date<='".date('Y-07-31')."' $countrywh"));
        if ($left_july['total1']=='') { $left_july=0; }else{  $left_july=(int)$left_july['total1']; }
        
        $left_aug   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(lfs.amount) as total1 FROM `lifejacket_subscription` lfs inner join `user_registration` ur on lfs.user_id=ur.user_id WHERE  lfs.date>='".date('Y-08-01')."' AND lfs.date<='".date('Y-08-31')."' $countrywh"));
        if ($left_aug['total1']=='') { $left_aug=0; }else{  $left_aug=(int)$left_aug['total1']; }
        
        $left_sep   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(lfs.amount) as total1 FROM `lifejacket_subscription` lfs inner join `user_registration` ur on lfs.user_id=ur.user_id WHERE  lfs.date>='".date('Y-09-01')."' AND lfs.date<='".date('Y-09-31')."' $countrywh"));
        if ($left_sep['total1']=='') { $left_sep=0; }else{  $left_sep=(int)$left_sep['total1']; }
        
        $left_oct   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(lfs.amount) as total1 FROM `lifejacket_subscription` lfs inner join `user_registration` ur on lfs.user_id=ur.user_id WHERE  lfs.date>='".date('Y-10-01')."' AND lfs.date<='".date('Y-10-31')."' $countrywh"));
        if ($left_oct['total1']=='') { $left_oct=0; }else{  $left_oct=(int)$left_oct['total1']; }
        
        $left_nov   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(lfs.amount) as total1 FROM `lifejacket_subscription` lfs inner join `user_registration` ur on lfs.user_id=ur.user_id WHERE  lfs.date>='".date('Y-11-01')."' AND lfs.date<='".date('Y-11-31')."' $countrywh"));
        if ($left_nov['total1']=='') { $left_nov=0; }else{  $left_nov=(int)$left_nov['total1']; }
        
        $left_dec   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(lfs.amount) as total1 FROM `lifejacket_subscription` lfs inner join `user_registration` ur on lfs.user_id=ur.user_id WHERE  lfs.date>='".date('Y-12-01')."' AND lfs.date<='".date('Y-12-31')."' $countrywh"));
        if ($left_dec['total1']=='') { $left_dec=0; }else{  $left_dec=(int)$left_dec['total1']; }

    }else{
        // echo "SELECT SUM(lfs.amount) as total1 FROM `lifejacket_subscription` lfs inner join `user_registration` ur on lfs.user_id=ur.user_id WHERE  lfs.date>='".date('Y-01-01')."' AND lfs.date<='".date('Y-01-31')."' AND $countrywh";
        $left_jan   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(lfs.amount) as total1 FROM `lifejacket_subscription` lfs inner join `user_registration` ur on lfs.user_id=ur.user_id WHERE  lfs.date>='".date('Y-01-01')."' AND lfs.date<='".date('Y-01-31')."' AND $countrywh"));
        if ($left_jan['total1']=='') { $left_jan=0; }else{  $left_jan=(int)$left_jan['total1']; }
        
        $left_feb   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(lfs.amount) as total1 FROM `lifejacket_subscription` lfs inner join `user_registration` ur on lfs.user_id=ur.user_id WHERE  lfs.date>='".date('Y-02-01')."' AND lfs.date<='".date('Y-02-31')."' AND $countrywh"));
        if ($left_feb['total1']=='') { $left_feb=0; }else{  $left_feb=(int)$left_feb['total1']; }
        
        $left_march = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(lfs.amount) as total1 FROM `lifejacket_subscription` lfs inner join `user_registration` ur on lfs.user_id=ur.user_id WHERE  lfs.date>='".date('Y-03-01')."' AND lfs.date<='".date('Y-03-31')."' AND $countrywh"));
        if ($left_march['total1']=='') { $left_march=0; }else{  $left_march=(int)$left_march['total1']; }
        
        $left_April = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(lfs.amount) as total1 FROM `lifejacket_subscription` lfs inner join `user_registration` ur on lfs.user_id=ur.user_id WHERE  lfs.date>='".date('Y-04-01')."' AND lfs.date<='".date('Y-04-31')."' AND $countrywh"));
        if ($left_April['total1']=='') { $left_April=0; }else{  $left_April=(int)$left_April['total1']; }
        
        $left_may   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(lfs.amount) as total1 FROM `lifejacket_subscription` lfs inner join `user_registration` ur on lfs.user_id=ur.user_id WHERE  lfs.date>='".date('Y-05-01')."' AND lfs.date<='".date('Y-05-31')."' AND $countrywh"));
        if ($left_may['total1']=='') { $left_may=0; }else{  $left_may=(int)$left_may['total1']; }
        
        $left_june  = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(lfs.amount) as total1 FROM `lifejacket_subscription` lfs inner join `user_registration` ur on lfs.user_id=ur.user_id WHERE  lfs.date>='".date('Y-06-01')."' AND lfs.date<='".date('Y-06-31')."' AND $countrywh"));
        if ($left_june['total1']=='') { $left_june=0; }else{  $left_june=(int)$left_june['total1']; }
        
        $left_july  = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(lfs.amount) as total1 FROM `lifejacket_subscription` lfs inner join `user_registration` ur on lfs.user_id=ur.user_id WHERE  lfs.date>='".date('Y-07-01')."' AND lfs.date<='".date('Y-07-31')."' AND $countrywh"));
        if ($left_july['total1']=='') { $left_july=0; }else{  $left_july=(int)$left_july['total1']; }
        
        $left_aug   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(lfs.amount) as total1 FROM `lifejacket_subscription` lfs inner join `user_registration` ur on lfs.user_id=ur.user_id WHERE  lfs.date>='".date('Y-08-01')."' AND lfs.date<='".date('Y-08-31')."' AND $countrywh"));
        if ($left_aug['total1']=='') { $left_aug=0; }else{  $left_aug=(int)$left_aug['total1']; }
        
        $left_sep   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(lfs.amount) as total1 FROM `lifejacket_subscription` lfs inner join `user_registration` ur on lfs.user_id=ur.user_id WHERE  lfs.date>='".date('Y-09-01')."' AND lfs.date<='".date('Y-09-31')."' AND $countrywh"));
        if ($left_sep['total1']=='') { $left_sep=0; }else{  $left_sep=(int)$left_sep['total1']; }
        
        $left_oct   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(lfs.amount) as total1 FROM `lifejacket_subscription` lfs inner join `user_registration` ur on lfs.user_id=ur.user_id WHERE  lfs.date>='".date('Y-10-01')."' AND lfs.date<='".date('Y-10-31')."' AND $countrywh"));
        if ($left_oct['total1']=='') { $left_oct=0; }else{  $left_oct=(int)$left_oct['total1']; }
        
        $left_nov   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(lfs.amount) as total1 FROM `lifejacket_subscription` lfs inner join `user_registration` ur on lfs.user_id=ur.user_id WHERE  lfs.date>='".date('Y-11-01')."' AND lfs.date<='".date('Y-11-31')."' AND $countrywh"));
        if ($left_nov['total1']=='') { $left_nov=0; }else{  $left_nov=(int)$left_nov['total1']; }
        
        $left_dec   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(lfs.amount) as total1 FROM `lifejacket_subscription` lfs inner join `user_registration` ur on lfs.user_id=ur.user_id WHERE  lfs.date>='".date('Y-12-01')."' AND lfs.date<='".date('Y-12-31')."' AND $countrywh"));
        if ($left_dec['total1']=='') { $left_dec=0; }else{  $left_dec=(int)$left_dec['total1']; }
    }

// $left_jan   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(amount) as total1 FROM `lifejacket_subscription` WHERE  date>='".date('Y-01-01')."' AND date<='".date('Y-01-31')."'"));
// if ($left_jan['total1']=='') { $left_jan=0; }else{  $left_jan=(int)$left_jan['total1']; }
// $left_feb   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(amount) as total1 FROM `lifejacket_subscription` WHERE  date>='".date('Y-02-01')."' AND date<='".date('Y-02-31')."'"));
// if ($left_feb['total1']=='') { $left_feb=0; }else{  $left_feb=(int)$left_feb['total1']; }
// $left_march = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(amount) as total1 FROM `lifejacket_subscription` WHERE  date>='".date('Y-03-01')."' AND date<='".date('Y-03-31')."'"));
// if ($left_march['total1']=='') { $left_march=0; }else{  $left_march=(int)$left_march['total1']; }
// $left_April = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(amount) as total1 FROM `lifejacket_subscription` WHERE  date>='".date('Y-04-01')."' AND date<='".date('Y-04-31')."'"));
// if ($left_April['total1']=='') { $left_April=0; }else{  $left_April=(int)$left_April['total1']; }
// $left_may   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(amount) as total1 FROM `lifejacket_subscription` WHERE  date>='".date('Y-05-01')."' AND date<='".date('Y-05-31')."'"));
// if ($left_may['total1']=='') { $left_may=0; }else{  $left_may=(int)$left_may['total1']; }
// $left_june  = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(amount) as total1 FROM `lifejacket_subscription` WHERE  date>='".date('Y-06-01')."' AND date<='".date('Y-06-31')."'"));
// if ($left_june['total1']=='') { $left_june=0; }else{  $left_june=(int)$left_june['total1']; }
// $left_july  = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(amount) as total1 FROM `lifejacket_subscription` WHERE  date>='".date('Y-07-01')."' AND date<='".date('Y-07-31')."'"));
// if ($left_july['total1']=='') { $left_july=0; }else{  $left_july=(int)$left_july['total1']; }
// $left_aug   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(amount) as total1 FROM `lifejacket_subscription` WHERE  date>='".date('Y-08-01')."' AND date<='".date('Y-08-31')."'"));
// if ($left_aug['total1']=='') { $left_aug=0; }else{  $left_aug=(int)$left_aug['total1']; }
// $left_sep   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(amount) as total1 FROM `lifejacket_subscription` WHERE  date>='".date('Y-09-01')."' AND date<='".date('Y-09-31')."'"));
// if ($left_sep['total1']=='') { $left_sep=0; }else{  $left_sep=(int)$left_sep['total1']; }
// $left_oct   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(amount) as total1 FROM `lifejacket_subscription` WHERE  date>='".date('Y-10-01')."' AND date<='".date('Y-10-31')."'"));
// if ($left_oct['total1']=='') { $left_oct=0; }else{  $left_oct=(int)$left_oct['total1']; }
// $left_nov   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(amount) as total1 FROM `lifejacket_subscription` WHERE  date>='".date('Y-11-01')."' AND date<='".date('Y-11-31')."'"));
// if ($left_nov['total1']=='') { $left_nov=0; }else{  $left_nov=(int)$left_nov['total1']; }
// $left_dec   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(amount) as total1 FROM `lifejacket_subscription` WHERE  date>='".date('Y-12-01')."' AND date<='".date('Y-12-31')."'"));
// if ($left_dec['total1']=='') { $left_dec=0; }else{  $left_dec=(int)$left_dec['total1']; }

$month__left_result = array($left_jan,$left_feb,$left_march,$left_April,$left_may,$left_june,$left_july,$left_aug,$left_sep,$left_oct,$left_nov,$left_dec);
$final_array = array('left' => $month__left_result);
$left_final = $final_array['left'];

    if($admincntwh['country']=='All'){
        $left_jan1   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(crd.credit_amt) as total1 from credit_debit crd inner join `user_registration` ur on crd.user_id=ur.user_id where (crd.ttype='Repurchase Matching Income' || crd.ttype='Delivery Profit Income' || crd.ttype='Loyality Income' || crd.ttype='Repurchase Matching Income' || crd.ttype='Team Help Bonus' || crd.ttype='Repurchase Level Income' || crd.ttype='Binary Income') and  crd.receive_date>='".date('Y-01-01')."' AND crd.receive_date<='".date('Y-01-31')."' and crd.credit_amt>0 $countrywh"));
        if ($left_jan1['total1']=='') { $left_jan1=0; }else{  $left_jan1=(int)$left_jan1['total1']; }
        
        $left_feb1   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(crd.credit_amt) as total1 from credit_debit crd inner join `user_registration` ur on crd.user_id=ur.user_id where (crd.ttype='Repurchase Matching Income' || crd.ttype='Delivery Profit Income' || crd.ttype='Loyality Income' || crd.ttype='Repurchase Matching Income' || crd.ttype='Team Help Bonus' || crd.ttype='Repurchase Level Income' || crd.ttype='Binary Income') and crd.receive_date>='".date('Y-02-01')."' AND crd.receive_date<='".date('Y-02-31')."' and crd.credit_amt>0 $countrywh"));
        if ($left_feb1['total1']=='') { $left_feb1=0; }else{  $left_feb1=(int)$left_feb1['total1']; }
        
        $left_march1 = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(crd.credit_amt) as total1 from credit_debit crd inner join `user_registration` ur on crd.user_id=ur.user_id where (crd.ttype='Repurchase Matching Income' || crd.ttype='Delivery Profit Income' || crd.ttype='Loyality Income' || crd.ttype='Repurchase Matching Income' || crd.ttype='Team Help Bonus' || crd.ttype='Repurchase Level Income' || crd.ttype='Binary Income') and crd.receive_date>='".date('Y-03-01')."' AND crd.receive_date<='".date('Y-03-31')."' and crd.credit_amt>0 $countrywh"));
        if ($left_march1['total1']=='') { $left_march1=0; }else{  $left_march1=(int)$left_march1['total1']; }
        
        $left_April1 = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(crd.credit_amt) as total1 from credit_debit crd inner join `user_registration` ur on crd.user_id=ur.user_id where (crd.ttype='Repurchase Matching Income' || crd.ttype='Delivery Profit Income' || crd.ttype='Loyality Income' || crd.ttype='Repurchase Matching Income' || crd.ttype='Team Help Bonus' || crd.ttype='Repurchase Level Income' || crd.ttype='Binary Income') and crd.receive_date>='".date('Y-04-01')."' AND crd.receive_date<='".date('Y-04-31')."' and crd.credit_amt>0 $countrywh"));
        if ($left_April1['total1']=='') { $left_April1=0; }else{  $left_April1=(int)$left_April1['total1']; }
        
        $left_may1   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(crd.credit_amt) as total1 from credit_debit crd inner join `user_registration` ur on crd.user_id=ur.user_id where (crd.ttype='Repurchase Matching Income' || crd.ttype='Delivery Profit Income' || crd.ttype='Loyality Income' || crd.ttype='Repurchase Matching Income' || crd.ttype='Team Help Bonus' || crd.ttype='Repurchase Level Income' || crd.ttype='Binary Income') and crd.receive_date>='".date('Y-05-01')."' AND crd.receive_date<='".date('Y-05-31')."' and crd.credit_amt>0 and $countrywh"));
        if ($left_may1['total1']=='') { $left_may1=0; }else{  $left_may1=$left_may1['total1']; }
        
        $left_june1  = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(crd.credit_amt) as total1 from credit_debit crd inner join `user_registration` ur on crd.user_id=ur.user_id where (crd.ttype='Repurchase Matching Income' || crd.ttype='Delivery Profit Income' || crd.ttype='Loyality Income' || crd.ttype='Repurchase Matching Income' || crd.ttype='Team Help Bonus' || crd.ttype='Repurchase Level Income' || crd.ttype='Binary Income') and crd.receive_date>='".date('Y-06-01')."' AND crd.receive_date<='".date('Y-06-31')."' and crd.credit_amt>0 and $countrywh"));
        if ($left_june1['total1']=='') { $left_june1=0; }else{  $left_june1=(int)$left_june1['total1']; }
        
        $left_july1  = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(crd.credit_amt) as total1 from credit_debit crd inner join `user_registration` ur on crd.user_id=ur.user_id where (crd.ttype='Repurchase Matching Income' || crd.ttype='Delivery Profit Income' || crd.ttype='Loyality Income' || crd.ttype='Repurchase Matching Income' || crd.ttype='Team Help Bonus' || crd.ttype='Repurchase Level Income' || crd.ttype='Binary Income') and crd.receive_date>='".date('Y-07-01')."' AND crd.receive_date<='".date('Y-07-31')."' and crd.credit_amt>0 $countrywh"));
        if ($left_july1['total1']=='') { $left_july1=0; }else{  $left_july1=(int)$left_july1['total1']; }
        
        $left_aug1   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(crd.credit_amt) as total1 from credit_debit crd inner join `user_registration` ur on crd.user_id=ur.user_id where (crd.ttype='Repurchase Matching Income' || crd.ttype='Delivery Profit Income' || crd.ttype='Loyality Income' || crd.ttype='Repurchase Matching Income' || crd.ttype='Team Help Bonus' || crd.ttype='Repurchase Level Income' || crd.ttype='Binary Income') and crd.receive_date>='".date('Y-08-01')."' AND crd.receive_date<='".date('Y-08-31')."' and crd.credit_amt>0 $countrywh"));
        if ($left_aug1['total1']=='') { $left_aug1=0; }else{  $left_aug1=(int)$left_aug1['total1']; }
        
        $left_sep1   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(crd.credit_amt) as total1 from credit_debit crd inner join `user_registration` ur on crd.user_id=ur.user_id where (crd.ttype='Repurchase Matching Income' || crd.ttype='Delivery Profit Income' || crd.ttype='Loyality Income' || crd.ttype='Repurchase Matching Income' || crd.ttype='Team Help Bonus' || crd.ttype='Repurchase Level Income' || crd.ttype='Binary Income') and crd.receive_date>='".date('Y-09-01')."' AND crd.receive_date<='".date('Y-09-31')."' and crd.credit_amt>0 $countrywh"));
        if ($left_sep1['total1']=='') { $left_sep1=0; }else{  $left_sep1=(int)$left_sep1['total1']; }
        
        $left_oct1   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(crd.credit_amt) as total1 from credit_debit crd inner join `user_registration` ur on crd.user_id=ur.user_id where (crd.ttype='Repurchase Matching Income' || crd.ttype='Delivery Profit Income' || crd.ttype='Loyality Income' || crd.ttype='Repurchase Matching Income' || crd.ttype='Team Help Bonus' || crd.ttype='Repurchase Level Income' || crd.ttype='Binary Income') and crd.receive_date>='".date('Y-10-01')."' AND crd.receive_date<='".date('Y-10-31')."' and crd.credit_amt>0 $countrywh"));
        if ($left_oct1['total1']=='') { $left_oct1=0; }else{  $left_oct1=(int)$left_oct1['total1']; }
        
        $left_nov1   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(crd.credit_amt) as total1 from credit_debit crd inner join `user_registration` ur on crd.user_id=ur.user_id where (crd.ttype='Repurchase Matching Income' || crd.ttype='Delivery Profit Income' || crd.ttype='Loyality Income' || crd.ttype='Repurchase Matching Income' || crd.ttype='Team Help Bonus' || crd.ttype='Repurchase Level Income' || crd.ttype='Binary Income') and crd.receive_date>='".date('Y-11-01')."' AND crd.receive_date<='".date('Y-11-31')."' and crd.credit_amt>0 $countrywh"));
        if ($left_nov1['total1']=='') { $left_nov1=0; }else{  $left_nov1=(int)$left_nov1['total1']; }
        
        $left_dec1   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(crd.credit_amt) as total1 from credit_debit crd inner join `user_registration` ur on crd.user_id=ur.user_id where (crd.ttype='Repurchase Matching Income' || crd.ttype='Delivery Profit Income' || crd.ttype='Loyality Income' || crd.ttype='Repurchase Matching Income' || crd.ttype='Team Help Bonus' || crd.ttype='Repurchase Level Income' || crd.ttype='Binary Income') and crd.receive_date>='".date('Y-12-01')."' AND crd.receive_date<='".date('Y-12-31')."' and crd.credit_amt>0 $countrywh"));
        if ($left_dec1['total1']=='') { $left_dec1=0; }else{  $left_dec1=(int)$left_dec1['total1']; }
        
    }else{
         $left_jan1   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(crd.credit_amt) as total1 from credit_debit crd inner join `user_registration` ur on crd.user_id=ur.user_id where (crd.ttype='Repurchase Matching Income' || crd.ttype='Delivery Profit Income' || crd.ttype='Loyality Income' || crd.ttype='Repurchase Matching Income' || crd.ttype='Team Help Bonus' || crd.ttype='Repurchase Level Income' || crd.ttype='Binary Income') and  crd.receive_date>='".date('Y-01-01')."' AND crd.receive_date<='".date('Y-01-31')."' and crd.credit_amt>0 and $countrywh"));
        if ($left_jan1['total1']=='') { $left_jan1=0; }else{  $left_jan1=(int)$left_jan1['total1']; }
        
        $left_feb1   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(crd.credit_amt) as total1 from credit_debit crd inner join `user_registration` ur on crd.user_id=ur.user_id where (crd.ttype='Repurchase Matching Income' || crd.ttype='Delivery Profit Income' || crd.ttype='Loyality Income' || crd.ttype='Repurchase Matching Income' || crd.ttype='Team Help Bonus' || crd.ttype='Repurchase Level Income' || crd.ttype='Binary Income') and crd.receive_date>='".date('Y-02-01')."' AND crd.receive_date<='".date('Y-02-31')."' and crd.credit_amt>0 and $countrywh"));
        if ($left_feb1['total1']=='') { $left_feb1=0; }else{  $left_feb1=(int)$left_feb1['total1']; }
        
        $left_march1 = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(crd.credit_amt) as total1 from credit_debit crd inner join `user_registration` ur on crd.user_id=ur.user_id where (crd.ttype='Repurchase Matching Income' || crd.ttype='Delivery Profit Income' || crd.ttype='Loyality Income' || crd.ttype='Repurchase Matching Income' || crd.ttype='Team Help Bonus' || crd.ttype='Repurchase Level Income' || crd.ttype='Binary Income') and crd.receive_date>='".date('Y-03-01')."' AND crd.receive_date<='".date('Y-03-31')."' and crd.credit_amt>0 and $countrywh"));
        if ($left_march1['total1']=='') { $left_march1=0; }else{  $left_march1=(int)$left_march1['total1']; }
        
        $left_April1 = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(crd.credit_amt) as total1 from credit_debit crd inner join `user_registration` ur on crd.user_id=ur.user_id where (crd.ttype='Repurchase Matching Income' || crd.ttype='Delivery Profit Income' || crd.ttype='Loyality Income' || crd.ttype='Repurchase Matching Income' || crd.ttype='Team Help Bonus' || crd.ttype='Repurchase Level Income' || crd.ttype='Binary Income') and crd.receive_date>='".date('Y-04-01')."' AND crd.receive_date<='".date('Y-04-31')."' and crd.credit_amt>0 and $countrywh"));
        if ($left_April1['total1']=='') { $left_April1=0; }else{  $left_April1=(int)$left_April1['total1']; }
        
        $left_may1   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(crd.credit_amt) as total1 from credit_debit crd inner join `user_registration` ur on crd.user_id=ur.user_id where (crd.ttype='Repurchase Matching Income' || crd.ttype='Delivery Profit Income' || crd.ttype='Loyality Income' || crd.ttype='Repurchase Matching Income' || crd.ttype='Team Help Bonus' || crd.ttype='Repurchase Level Income' || crd.ttype='Binary Income') and crd.receive_date>='".date('Y-05-01')."' AND crd.receive_date<='".date('Y-05-31')."' and crd.credit_amt>0 and $countrywh"));
        if ($left_may1['total1']=='') { $left_may1=0; }else{  $left_may1=$left_may1['total1']; }
        
        $left_june1  = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(crd.credit_amt) as total1 from credit_debit crd inner join `user_registration` ur on crd.user_id=ur.user_id where (crd.ttype='Repurchase Matching Income' || crd.ttype='Delivery Profit Income' || crd.ttype='Loyality Income' || crd.ttype='Repurchase Matching Income' || crd.ttype='Team Help Bonus' || crd.ttype='Repurchase Level Income' || crd.ttype='Binary Income') and crd.receive_date>='".date('Y-06-01')."' AND crd.receive_date<='".date('Y-06-31')."' and crd.credit_amt>0 and $countrywh"));
        if ($left_june1['total1']=='') { $left_june1=0; }else{  $left_june1=(int)$left_june1['total1']; }
        
        $left_july1  = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(crd.credit_amt) as total1 from credit_debit crd inner join `user_registration` ur on crd.user_id=ur.user_id where (crd.ttype='Repurchase Matching Income' || crd.ttype='Delivery Profit Income' || crd.ttype='Loyality Income' || crd.ttype='Repurchase Matching Income' || crd.ttype='Team Help Bonus' || crd.ttype='Repurchase Level Income' || crd.ttype='Binary Income') and crd.receive_date>='".date('Y-07-01')."' AND crd.receive_date<='".date('Y-07-31')."' and crd.credit_amt>0 and $countrywh"));
        if ($left_july1['total1']=='') { $left_july1=0; }else{  $left_july1=(int)$left_july1['total1']; }
        
        $left_aug1   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(crd.credit_amt) as total1 from credit_debit crd inner join `user_registration` ur on crd.user_id=ur.user_id where (crd.ttype='Repurchase Matching Income' || crd.ttype='Delivery Profit Income' || crd.ttype='Loyality Income' || crd.ttype='Repurchase Matching Income' || crd.ttype='Team Help Bonus' || crd.ttype='Repurchase Level Income' || crd.ttype='Binary Income') and crd.receive_date>='".date('Y-08-01')."' AND crd.receive_date<='".date('Y-08-31')."' and crd.credit_amt>0 and $countrywh"));
        if ($left_aug1['total1']=='') { $left_aug1=0; }else{  $left_aug1=(int)$left_aug1['total1']; }
        
        $left_sep1   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(crd.credit_amt) as total1 from credit_debit crd inner join `user_registration` ur on crd.user_id=ur.user_id where (crd.ttype='Repurchase Matching Income' || crd.ttype='Delivery Profit Income' || crd.ttype='Loyality Income' || crd.ttype='Repurchase Matching Income' || crd.ttype='Team Help Bonus' || crd.ttype='Repurchase Level Income' || crd.ttype='Binary Income') and crd.receive_date>='".date('Y-09-01')."' AND crd.receive_date<='".date('Y-09-31')."' and crd.credit_amt>0 and $countrywh"));
        if ($left_sep1['total1']=='') { $left_sep1=0; }else{  $left_sep1=(int)$left_sep1['total1']; }
        
        $left_oct1   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(crd.credit_amt) as total1 from credit_debit crd inner join `user_registration` ur on crd.user_id=ur.user_id where (crd.ttype='Repurchase Matching Income' || crd.ttype='Delivery Profit Income' || crd.ttype='Loyality Income' || crd.ttype='Repurchase Matching Income' || crd.ttype='Team Help Bonus' || crd.ttype='Repurchase Level Income' || crd.ttype='Binary Income') and crd.receive_date>='".date('Y-10-01')."' AND crd.receive_date<='".date('Y-10-31')."' and crd.credit_amt>0 and $countrywh"));
        if ($left_oct1['total1']=='') { $left_oct1=0; }else{  $left_oct1=(int)$left_oct1['total1']; }
        
        $left_nov1   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(crd.credit_amt) as total1 from credit_debit crd inner join `user_registration` ur on crd.user_id=ur.user_id where (crd.ttype='Repurchase Matching Income' || crd.ttype='Delivery Profit Income' || crd.ttype='Loyality Income' || crd.ttype='Repurchase Matching Income' || crd.ttype='Team Help Bonus' || crd.ttype='Repurchase Level Income' || crd.ttype='Binary Income') and crd.receive_date>='".date('Y-11-01')."' AND crd.receive_date<='".date('Y-11-31')."' and crd.credit_amt>0 and $countrywh"));
        if ($left_nov1['total1']=='') { $left_nov1=0; }else{  $left_nov1=(int)$left_nov1['total1']; }
        
        $left_dec1   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(crd.credit_amt) as total1 from credit_debit crd inner join `user_registration` ur on crd.user_id=ur.user_id where (crd.ttype='Repurchase Matching Income' || crd.ttype='Delivery Profit Income' || crd.ttype='Loyality Income' || crd.ttype='Repurchase Matching Income' || crd.ttype='Team Help Bonus' || crd.ttype='Repurchase Level Income' || crd.ttype='Binary Income') and crd.receive_date>='".date('Y-12-01')."' AND crd.receive_date<='".date('Y-12-31')."' and crd.credit_amt>0 and $countrywh"));
        if ($left_dec1['total1']=='') { $left_dec1=0; }else{  $left_dec1=(int)$left_dec1['total1']; }
    }

// $left_jan1   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total1 from credit_debit where (ttype='Repurchase Matching Income' || ttype='Delivery Profit Income' || ttype='Loyality Income' || ttype='Repurchase Matching Income' || ttype='Team Help Bonus' || ttype='Repurchase Level Income' || ttype='Binary Income') and  receive_date>='".date('Y-01-01')."' AND receive_date<='".date('Y-01-31')."' and credit_amt>0"));
// if ($left_jan1['total1']=='') { $left_jan1=0; }else{  $left_jan1=(int)$left_jan1['total1']; }

// $left_feb1   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total1 from credit_debit where (ttype='Repurchase Matching Income' || ttype='Delivery Profit Income' || ttype='Loyality Income' || ttype='Repurchase Matching Income' || ttype='Team Help Bonus' || ttype='Repurchase Level Income' || ttype='Binary Income') and receive_date>='".date('Y-02-01')."' AND receive_date<='".date('Y-02-31')."' and credit_amt>0"));
// if ($left_feb1['total1']=='') { $left_feb1=0; }else{  $left_feb1=(int)$left_feb1['total1']; }

// $left_march1 = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total1 from credit_debit where (ttype='Repurchase Matching Income' || ttype='Delivery Profit Income' || ttype='Loyality Income' || ttype='Repurchase Matching Income' || ttype='Team Help Bonus' || ttype='Repurchase Level Income' || ttype='Binary Income') and receive_date>='".date('Y-03-01')."' AND receive_date<='".date('Y-03-31')."' and credit_amt>0"));
// if ($left_march1['total1']=='') { $left_march1=0; }else{  $left_march1=(int)$left_march1['total1']; }

// $left_April1 = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total1 from credit_debit where (ttype='Repurchase Matching Income' || ttype='Delivery Profit Income' || ttype='Loyality Income' || ttype='Repurchase Matching Income' || ttype='Team Help Bonus' || ttype='Repurchase Level Income' || ttype='Binary Income') and receive_date>='".date('Y-04-01')."' AND receive_date<='".date('Y-04-31')."' and credit_amt>0"));
// if ($left_April1['total1']=='') { $left_April1=0; }else{  $left_April1=(int)$left_April1['total1']; }

// $left_may1   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total1 from credit_debit where (ttype='Repurchase Matching Income' || ttype='Delivery Profit Income' || ttype='Loyality Income' || ttype='Repurchase Matching Income' || ttype='Team Help Bonus' || ttype='Repurchase Level Income' || ttype='Binary Income') and receive_date>='".date('Y-05-01')."' AND receive_date<='".date('Y-05-31')."' and credit_amt>0"));
// if ($left_may1['total1']=='') { $left_may1=0; }else{  $left_may1=$left_may1['total1']; }

// $left_june1  = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total1 from credit_debit where (ttype='Repurchase Matching Income' || ttype='Delivery Profit Income' || ttype='Loyality Income' || ttype='Repurchase Matching Income' || ttype='Team Help Bonus' || ttype='Repurchase Level Income' || ttype='Binary Income') and receive_date>='".date('Y-06-01')."' AND receive_date<='".date('Y-06-31')."' and credit_amt>0"));
// if ($left_june1['total1']=='') { $left_june1=0; }else{  $left_june1=(int)$left_june1['total1']; }

// $left_july1  = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total1 from credit_debit where (ttype='Repurchase Matching Income' || ttype='Delivery Profit Income' || ttype='Loyality Income' || ttype='Repurchase Matching Income' || ttype='Team Help Bonus' || ttype='Repurchase Level Income' || ttype='Binary Income') and receive_date>='".date('Y-07-01')."' AND receive_date<='".date('Y-07-31')."' and credit_amt>0"));
// if ($left_july1['total1']=='') { $left_july1=0; }else{  $left_july1=(int)$left_july1['total1']; }

// $left_aug1   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total1 from credit_debit where (ttype='Repurchase Matching Income' || ttype='Delivery Profit Income' || ttype='Loyality Income' || ttype='Repurchase Matching Income' || ttype='Team Help Bonus' || ttype='Repurchase Level Income' || ttype='Binary Income') and receive_date>='".date('Y-08-01')."' AND receive_date<='".date('Y-08-31')."' and credit_amt>0"));
// if ($left_aug1['total1']=='') { $left_aug1=0; }else{  $left_aug1=(int)$left_aug1['total1']; }

// $left_sep1   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total1 from credit_debit where (ttype='Repurchase Matching Income' || ttype='Delivery Profit Income' || ttype='Loyality Income' || ttype='Repurchase Matching Income' || ttype='Team Help Bonus' || ttype='Repurchase Level Income' || ttype='Binary Income') and receive_date>='".date('Y-09-01')."' AND receive_date<='".date('Y-09-31')."' and credit_amt>0"));
// if ($left_sep1['total1']=='') { $left_sep1=0; }else{  $left_sep1=(int)$left_sep1['total1']; }

// $left_oct1   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total1 from credit_debit where (ttype='Repurchase Matching Income' || ttype='Delivery Profit Income' || ttype='Loyality Income' || ttype='Repurchase Matching Income' || ttype='Team Help Bonus' || ttype='Repurchase Level Income' || ttype='Binary Income') and receive_date>='".date('Y-10-01')."' AND receive_date<='".date('Y-10-31')."' and credit_amt>0"));
// if ($left_oct1['total1']=='') { $left_oct1=0; }else{  $left_oct1=(int)$left_oct1['total1']; }

// $left_nov1   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total1 from credit_debit where (ttype='Repurchase Matching Income' || ttype='Delivery Profit Income' || ttype='Loyality Income' || ttype='Repurchase Matching Income' || ttype='Team Help Bonus' || ttype='Repurchase Level Income' || ttype='Binary Income') and receive_date>='".date('Y-11-01')."' AND receive_date<='".date('Y-11-31')."' and credit_amt>0"));
// if ($left_nov1['total1']=='') { $left_nov1=0; }else{  $left_nov1=(int)$left_nov1['total1']; }

// $left_dec1   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total1 from credit_debit where (ttype='Repurchase Matching Income' || ttype='Delivery Profit Income' || ttype='Loyality Income' || ttype='Repurchase Matching Income' || ttype='Team Help Bonus' || ttype='Repurchase Level Income' || ttype='Binary Income') and receive_date>='".date('Y-12-01')."' AND receive_date<='".date('Y-12-31')."' and credit_amt>0"));
// if ($left_dec1['total1']=='') { $left_dec1=0; }else{  $left_dec1=(int)$left_dec1['total1']; }

$month__left_result1 = array($left_jan1,$left_feb1,$left_march1,$left_April1,$left_may1,$left_june1,$left_july1,$left_aug1,$left_sep1,$left_oct1,$left_nov1,$left_dec1);
$final_array1 = array('left' => $month__left_result1);
$left_final1 = $final_array1['left'];

?>
<!DOCTYPE html>
<html lang="en">
<head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<?php include("header.php");?>
    <!--easy pie chart-->
    <link href="css/jquery.easy-pie-chart.css" rel="stylesheet" type="text/css" media="screen" />

    <!--vector maps -->
    <link rel="stylesheet" href="css/jquery-jvectormap-1.1.1.css">

    <!--right slidebar-->
    <link href="css/slidebars.css" rel="stylesheet">

    <!--switchery-->
    <link href="css/switchery.min.css" rel="stylesheet" type="text/css" media="screen" />

    <!--jquery-ui-->
    <link href="css/jquery-ui-1.10.1.custom.min.css" rel="stylesheet" />

    <!--iCheck-->
    <link href="css/all.css" rel="stylesheet">

    <link href="css/owl.carousel.css" rel="stylesheet">


    <!--common style-->
    <link href="css/style.css" rel="stylesheet">
    <link href="css/style-responsive.css" rel="stylesheet">

    <!-- HTML5 shim and Respond.js IE8 support of HTML5 elements and media queries -->
    <!--[if lt IE 9]>
    <script src="js/html5shiv.js"></script>
    <script src="js/respond.min.js"></script>
    <![endif]-->
    <script src="https://code.highcharts.com/highcharts.js"></script>
<script src="https://code.highcharts.com/modules/exporting.js"></script>
<script src="https://code.highcharts.com/modules/export-data.js"></script>
<script src="https://code.highcharts.com/modules/accessibility.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"  />
<style type="text/css">
    
    .fill{

#f1f5f7f7

    }
</style>
</head>
<body class="sticky-header">

    <section>
        <!-- sidebar left start-->
       <?php include("sidebar.php");?>
        <!-- sidebar left end-->

        <!-- body content start-->
        <div class="body-content" >

            <!-- header section start-->
           <?php include("top-menu.php");?>
            <!-- header section end-->

            <!-- page head start-->
            <div class="page-head">
                <h3>
                    Dashboard
                </h3>
                
               <?php include("top-menu1.php");?>
               
              
            <!-- page head end-->
            
        <?php
        //  $admincnt=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from admin where user_id='".$user_id."'"));
        //  if($admincnt['country']=='All')
        // {
        //  $country=''; 
          
        // }else{
        //     $country="where country=".$admincnt['country'];  
           
        // }
        
        //  echo "select * from user_registration  $country";
        
        $totuser=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration  $country"));
        $query5=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration $country and registration_date='".date('Y-m-d')."' "));
        
        ?>
            <!--body wrapper start-->
            <div class="wrapper">
                <!--state overview start-->
                <?php //if($_SESSION['user_id']=='123456' || $_SESSION['user_id']=='85601'){ ?>
                <div class="row state-overview">
                    <div class="col-lg-4 col-sm-6">
                        <section class="panel black">
                            <div class="homeCard">
                                <div class="value white">
                                    <h1 class="timer" data-from="0" data-to="<?php echo $totuser;?>"
                                        data-speed="1000">
                                        <!--320-->
                                    </h1>
                                    <p>Total Registered</p>
                                    <p>User</p>
                                </div>
                                
                                <div class="symbol">
                                    <i class="fa fa-pencil"></i>
                                </div>
                            </div>
                            
                            <div class="drafts">
                                <p><?php echo $query5;?> User Register Today</p>
                            </div>
                        </section>
                    </div>
                    <?php //$totuser12=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(amount) as sales1 from lifejacket_subscription")); ?>
                    <?php //$totuser11=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(amount) as sales from lifejacket_subscription where date='".date('Y-m-d')."'"));?>
                 <!--   
                    <div class="col-lg-2 col-sm-6">
                        <section class="panel d-green">
                            <div class="value gray">
                                <h1 class="timer" data-from="0" data-to="<?php $afterSubtract = $totuser12['sales1'];  echo $afterSubtract;?>"
                                    data-speed="1000">-->
                                    <!--320--> 
                               <!-- </h1>
                                <p>Total Package</p>
                                <p>Sale</p>
                            </div>
                            
                            <div class="symbol">
                                <i class="fa fa-cogs"></i>
                            </div>
                            
                            <div class="drafts2">
                                <p><?php if($totuser11['sales']=='' || $totuser11['sales']==0) { echo "0"; } else { echo number_format($totuser11['sales'],2);} ?>  today sale</p>
                            </div>
                        </section>
                    </div> -->
                    
                    <!-- <div class="col-lg-2 col-sm-6">
                        <section class="panel d-blue"> -->
<?php
// Code for display total sponsor income //
$sponsor_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total4 from credit_debit where ttype='Referral Income'"));
$sponsor_earning1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total4 from credit_debit where ttype='Referral Income' and receive_date='".date('Y-m-d')."'"));

// Code for display total Binary income //
// echo "select sum(cdt.credit_amt) as total5,sum(cdt.admin_charge) as ad_charge,sum(cdt.tds) as tds_charge from credit_debit cdt inner join user_registration ur on cdt.user_id=ur.user_id where cdt.ttype='Binary Income' OR $countrywh";
if($admincntwh['country']=='All'){
    $binary_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(cdt.credit_amt) as total5,sum(cdt.admin_charge) as ad_charge,sum(cdt.tds) as tds_charge from credit_debit cdt inner join user_registration ur on cdt.user_id=ur.user_id where cdt.ttype='Binary Income'"));
    $binary_earning1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(cdt.credit_amt) as total5,sum(cdt.admin_charge) as ad_charge,sum(cdt.tds) as tds_charge from credit_debit cdt inner join user_registration ur on cdt.user_id=ur.user_id where cdt.ttype='Binary Income' and cdt.receive_date='".date('Y-m-d')."'"));
}else{
     $binary_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(cdt.credit_amt) as total5,sum(cdt.admin_charge) as ad_charge,sum(cdt.tds) as tds_charge from credit_debit cdt inner join user_registration ur on cdt.user_id=ur.user_id where cdt.ttype='Binary Income' OR $countrywh"));
     $binary_earning1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(cdt.credit_amt) as total5,sum(cdt.admin_charge) as ad_charge,sum(cdt.tds) as tds_charge from credit_debit cdt inner join user_registration ur on cdt.user_id=ur.user_id where cdt.ttype='Binary Income' and cdt.receive_date='".date('Y-m-d')."' and $countrywh"));
}


$rep_binary_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Repurchase Matching Income'"));
$rep_binary_earning1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Repurchase Matching Income' and receive_date='".date('Y-m-d')."'"));

$rep_level_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Repurchase Level Income'"));
$rep_level_earning1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Repurchase Level Income' and receive_date='".date('Y-m-d')."'"));

$travel_fund=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Travel Fund'"));
$travel_fund1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Travel Fund' and receive_date='".date('Y-m-d')."'"));

$bike_fund=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='BIKE FUND'"));
$bike_fund1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='BIKE FUND' and receive_date='".date('Y-m-d')."'"));

$car_fund=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='CAR FUND'"));
$car_fund1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='CAR FUND' and receive_date='".date('Y-m-d')."'"));

$home_fund=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='HOME FUND'"));
$home_fund1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='HOME FUND' and receive_date='".date('Y-m-d')."'"));


$reward_fund=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Reward Income'"));
$reward_fund1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Reward Income' and receive_date='".date('Y-m-d')."'"));



// Code for display total Retails income //
$level_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Level Income'"));
$level_earning1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Level Income' and receive_date='".date('Y-m-d')."'"));

$rank_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Rank Income'"));
$rank_earning1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Rank Income' and receive_date='".date('Y-m-d')."'"));

$loyality_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Loality Income'"));
$loyality_earning1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Loality Income' and receive_date='".date('Y-m-d')."'"));

$repurchase_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Repurchase Level Income'"));
$repurchase_earning1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Repurchase Level Income' and receive_date='".date('Y-m-d')."'"));


// Code for display total Retails income //
$fund_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Fund Income'"));
$fund_earning1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Fund Income' and receive_date='".date('Y-m-d')."'"));


// Code for display total Cashback income //
$repurchase_matching=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Binary Bonus'"));
$repurchase_matching1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Binary Bonus' and receive_date='".date('Y-m-d')."'"));
    
// Code for display delivery profit income //
$delivery_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Delivery Profit Income'"));
$delivery_earning1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Delivery Profit Income' and receive_date='".date('Y-m-d')."'"));
       
// Code for display repurchase matching income //
$repurchase_match_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Repurchase Matching Income'"));
$repurchase_match_earning1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Repurchase Matching Income' and receive_date='".date('Y-m-d')."'"));
              
       
          
          // Code for display total Property income //
$Property=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Direct Bonus'"));
$Property1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Direct Bonus' and receive_date='".date('Y-m-d')."'"));
    
// Code for display total opa income //
$opa_income=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='OPA Income'"));
$opa_income1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='OPA Income' and receive_date='".date('Y-m-d')."'"));

              // Code for display total Travel Fund income //
$Travelfund=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Travel Fund'"));
$Travelfund1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Travel Fund' and receive_date='".date('Y-m-d')."'"));

// Code for display total Royalty income //
$Royalty=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Royalty Income'"));
$Royalty1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Royalty Income' and receive_date='".date('Y-m-d')."'"));

$tds=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(admin_charge) as total5 from credit_debit"));
$tds1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(admin_charge) as total5 from credit_debit where receive_date='".date('Y-m-d')."'"));

$d = strtotime("today");
$start_week = strtotime("last sunday midnight",$d);
$end_week = strtotime("next saturday",$d);
$start = date("Y-m-d",$start_week); 
$end = date("Y-m-d",$end_week);  
$dt=date('m');
$dt1=date('Y');
$ms1=$dt1."-".$dt."-".'01';
$ms2=$dt1."-".$dt."-".'31';
$ms3=$dt1."-".'01'."-".'01';
$ms4=$dt1."-".'12'."-".'31';

$monthlyts=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(total_amount) as total5 from lifejacket_subscription where payment_date between '$ms1' and '$ms2' and status=1"));
$querys212  = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history where  description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and date between '$first_day_this_month' and '$last_day_this_month' and income_id='123456'"));
$totleftamt12  = $querys212['totalleftamount'];


//team Repurchase Level
$team_repurchase=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge from credit_debit where ttype='Repurchase Income'"));
$team_repurchase1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge from credit_debit where ttype='Repurchase Income' and receive_date='".date('Y-m-d')."'"));

// total Pv Code start here//
$total_pv=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pv) as total5 from eshop_purchase_detail where  pay_status=1 and `product_type`!='Repurchase Product'"));
$total_pv1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pv) as total5 from eshop_purchase_detail where  purchase_date='".date('Y-m-d')."' and pay_status=1 and `product_type`!='Repurchase Product'"));


// total Sale Code start here//
//$total_sale=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(net_amount) as total5 from lifejacket_subscription where status=1"));
//$total_sale1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(net_amount) as total5 from lifejacket_subscription where  purchase_date='".date('Y-m-d')."' and status=1"));

$total_sale=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT sum(net_amount) as total5 from lifejacket_subscription where invoice_no IN (SELECT invoice_no FROM eshop_purchase_detail WHERE (product_type= 'Activation Product' || product_type= 'Upgrade Product')) and status='1'"));
$total_sale1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT sum(net_amount) as total5 from lifejacket_subscription where invoice_no IN (SELECT invoice_no FROM eshop_purchase_detail WHERE (product_type= 'Activation Product' || product_type= 'Upgrade Product')) and status='1' and purchase_date='".date('Y-m-d')."' "));

$total_saler=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT sum(net_amount) as total5 from lifejacket_subscription where invoice_no IN (SELECT invoice_no FROM eshop_purchase_detail WHERE product_type = 'Repurchase Product') and status='1'"));
$total_saler1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT sum(net_amount) as total5 from lifejacket_subscription where invoice_no IN (SELECT invoice_no FROM eshop_purchase_detail WHERE product_type = 'Repurchase Product') and status='1' and purchase_date='".date('Y-m-d')."' "));

$re_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pv) as total5 from eshop_purchase_detail where  pay_status=1 and `product_type`='Repurchase Product'"));
$re_earning1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pv) as total5 from eshop_purchase_detail where  purchase_date='".date('Y-m-d')."' and pay_status=1 and `product_type`='Repurchase Product'"));


?>
                            <!-- <div class="value gray">
                                <h1 class="timer" data-from="0" data-to="<?php if($sponsor_earning['total4']=='' || $sponsor_earning['total4']==0) { echo "0"; } else { echo $sponsor_earning['total4'];} ?>"
                                    data-speed="1000"> -->
                                    <!--320-->
                         <!--        </h1>
                                <p>Sponsor Income</p>
                                <p>Distributed</p>
                            </div>
                            <div class="symbol">
                                <i class="fa fa-weixin"></i>
                            </div>
                            
                            <div class="drafts2">
                                <p><?php if($sponsor_earning1['total4']=='' || $sponsor_earning1['total4']==0) { echo "0"; } else { echo number_format($sponsor_earning1['total4'],2);} ?> distribute today</p>
                            </div>
                        </section>
                    </div> -->
     <?php
            
            $leadership_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Retail Bonus'"));
            $leadership_earning1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Retail Bonus' and receive_date='".date('Y-m-d')."'"));



        

            ?>
                  
                    <!--<div class="col-lg-4 col-sm-6">
                        <section class="panel orange">
                            <div class="homeCard">
                                <div class="value gray">
                                    <h1 class="timer" data-from="0" data-to="<?php if($leadership_earning['total5']=='' || $leadership_earning['total5']==0) { echo "0"; } else { echo ($leadership_earning['total5']+$leadership_earning['ad_charge']+$leadership_earning['tds_charge']);} ?>"
                                        data-speed="3000">
                                     
                                    </h1>
                                    <p>Retail Bonus</p>
                                    <p>Distributed</p>
                                </div>
                                <div class="symbol">                            
    
                                    <i class="fa fa-shopping-cart"></i>
                                </div>
                            </div>
                            
                            <div class="drafts2">
                                <p><?php if($leadership_earning1['total5']=='' || $leadership_earning1['total5']==0) { echo "0"; } else { echo number_format($leadership_earning1['total5']+$leadership_earning1['ad_charge']+$leadership_earning1['tds_charge']);} ?> distribute today</p>
                            </div>
                        </section>
                    </div>-->
                    
               
                <div class="col-lg-4 col-sm-6">
                        <section class="panel orange">
                            <div class="homeCard">
                                <div class="value gray">
                                    <h1 class="timer" data-from="0" data-to="<?php if($binary_earning['total5']=='' || $binary_earning['total5']==0) { echo "0"; } else { echo ($binary_earning['total5']+$binary_earning['ad_charge']+$binary_earning['tds_charge']);} ?>"
                                        data-speed="3000">
                                       
                                    </h1>
                                    <p>Infinity Team Bonus</p>
                                    <p>Distributed</p>
                                </div>
                                <div class="symbol">                            
    
                                    <i class="fa fa-shopping-cart"></i>
                                </div>
                            </div>
                            
                            <div class="drafts2">
                                <p><?php if($binary_earning1['total5']=='' || $binary_earning1['total5']==0) { echo "0"; } else { echo number_format($binary_earning1['total5']+$binary_earning1['ad_charge']+$binary_earning1['tds_charge']);} ?> distribute today</p>
                            </div>
                        </section>
                    </div>
                    
            <?php
            
            $personal_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Fast Start Income'"));
            $personal_earning1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Fast Start Income' and receive_date='".date('Y-m-d')."'"));



            
            ?>
                    
                 <!--<div class="col-lg-4 col-sm-6">
                        <section class="panel d-blue">
                            <div class="homeCard">
                                <div class="value gray">
                                    <h1 class="timer" data-from="0" data-to="<?php  if($personal_earning['total5']=='' || $personal_earning['total5']==0) { echo "0"; } else { echo ($personal_earning['total5']+$personal_earning['ad_charge']+$personal_earning['tds_charge']);} ?>"
                                        data-speed="3000">
                                     
                                    </h1>
                                 
                                      <p>Fast Start Income </p>
                                    <p>Distributed</p>
                                </div>
                                <div class="symbol">
                                    <i class="fa fa-shopping-cart"></i>
                                </div>
                            </div>
                            
                             <div class="drafts2">
                                <p><?php if($personal_earning1['total5']=='' || $personal_earning1['total5']==0) { echo "0"; } else { echo number_format($personal_earning1['total5']+$personal_earning1['ad_charge']+$personal_earning1['tds_charge']);} ?> distribute today</p>
                            </div>
                            
                        </section>
                    </div>-->
                    
                    
                    <?php
            
            $level_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Fast Mentorship Bonus'"));
            $level_earning1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Fast Mentorship Bonus' and receive_date='".date('Y-m-d')."'"));


   
            ?>
                    
                     <!--<div class="col-lg-4 col-sm-6">
                        <section class="panel orange">
                            <div class="homeCard">
                                <div class="value gray">
                                    <h1 class="timer" data-from="0" data-to="<?php if($level_earning['total5']=='' || $level_earning['total5']==0) { echo "0"; } else { echo ($level_earning['total5']+$level_earning['ad_charge']+$level_earning['tds_charge']);} ?>"
                                        data-speed="3000">
                                     
                                    </h1>
                                    <p>Fast Mentorship Bonus</p>
                                    <p>Distributed</p>
                                </div>
                                <div class="symbol">                            
    
                                    <i class="fa fa-shopping-cart"></i>
                                </div>
                            </div>
                            
                            <div class="drafts2">
                                <p><?php if($level_earning1['total5']=='' || $level_earning1['total5']==0) { echo "0"; } else { echo number_format($level_earning1['total5']+$level_earning1['ad_charge']+$level_earning1['tds_charge']);} ?> distribute today</p>
                            </div>
                        </section>
                    </div>-->
                    
                      <?php
                    //   echo "select sum(cdt.credit_amt) as total5,sum(cdt.admin_charge) as ad_charge,sum(cdt.tds) as tds_charge from credit_debit cdt inner join user_registration ur on cdt.user_id=ur.user_id where cdt.ttype='Unilevel Bonus' and $countrywh";die;
            // $leadership_earning_self=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit  where ttype='Unilevel Bonus' "));
            if($admincntwh['country']=='All'){
                $leadership_earning_self=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(cdt.credit_amt) as total5,sum(cdt.admin_charge) as ad_charge,sum(cdt.tds) as tds_charge from credit_debit cdt inner join user_registration ur on cdt.user_id=ur.user_id where cdt.ttype='Unilevel Bonus' $countrywh"));
            $leadership_earning_self1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Unilevel Bonus' and receive_date='".date('Y-m-d')."' $countrywh"));
            }else{
                // echo"select sum(cdt.credit_amt) as total5,sum(cdt.admin_charge) as ad_charge,sum(cdt.tds) as tds_charge from credit_debit cdt inner join user_registration ur on cdt.user_id=ur.user_id where cdt.ttype='Unilevel Bonus' and $countrywh";
                $leadership_earning_self=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(cdt.credit_amt) as total5,sum(cdt.admin_charge) as ad_charge,sum(cdt.tds) as tds_charge from credit_debit cdt inner join user_registration ur on cdt.user_id=ur.user_id where cdt.ttype='Unilevel Bonus' and $countrywh"));
                $leadership_earning_self1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Unilevel Bonus' and receive_date='".date('Y-m-d')."'"));
            }
 ?>
                  
                    <div class="col-lg-4 col-sm-6">
                        <section class="panel orange">
                            <div class="homeCard">
                                <div class="value gray">
                                    <h1 class="timer" data-from="0" data-to="<?php if($leadership_earning_self['total5']=='' || $leadership_earning_self['total5']==0) { echo "0"; } else { echo ($leadership_earning_self['total5']+$leadership_earning_self['ad_charge']+$leadership_earning_self['tds_charge']);} ?>"
                                        data-speed="3000">
                                     
                                    </h1>
                                    <p>Unilevel Bonus</p>
                                    <p>Distributed</p>
                                </div>
                                <div class="symbol">                            
    
                                    <i class="fa fa-shopping-cart"></i>
                                </div>
                            </div>
                            
                            <div class="drafts2">
                                <p><?php if($leadership_earning_self1['total5']=='' || $leadership_earning_self1['total5']==0) { echo "0"; } else { echo number_format($leadership_earning_self1['total5']+$leadership_earning_self1['ad_charge']+$leadership_earning_self1['tds_charge']);} ?> distribute today</p>
                            </div>
                        </section>
                    </div>
                    
                    
                      <?php
                            if($admincnt['country']=='All'){
                                $leadership_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(cdt.credit_amt) as total5,sum(cdt.admin_charge) as ad_charge,sum(cdt.tds) as tds_charge from credit_debit cdt inner join user_registration ur on cdt.user_id=ur.user_id where cdt.ttype='Unilevel Leadership Match Bonus' $countrywh"));
                                $leadership_earning1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(cdt.credit_amt) as total5,sum(cdt.admin_charge) as ad_charge,sum(cdt.tds) as tds_charge from credit_debit cdt inner join user_registration ur on cdt.user_id=ur.user_id where cdt.ttype='Unilevel Leadership Match Bonus' and receive_date='".date('Y-m-d')."' $countrywh"));
                            }else{
                                // echo"select sum(cdt.credit_amt) as total5,sum(cdt.admin_charge) as ad_charge,sum(cdt.tds) as tds_charge from credit_debit cdt inner join user_registration ur on cdt.user_id=ur.user_id where cdt.ttype='Unilevel Leadership Match Bonus' $countrywh";
                                $leadership_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(cdt.credit_amt) as total5,sum(cdt.admin_charge) as ad_charge,sum(cdt.tds) as tds_charge from credit_debit cdt inner join user_registration ur on cdt.user_id=ur.user_id where cdt.ttype='Unilevel Leadership Match Bonus' and $countrywh"));
                                $leadership_earning1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(cdt.credit_amt) as total5,sum(cdt.admin_charge) as ad_charge,sum(cdt.tds) as tds_charge from credit_debit cdt inner join user_registration ur on cdt.user_id=ur.user_id where cdt.ttype='Unilevel Leadership Match Bonus' and receive_date='".date('Y-m-d')."' and $countrywh"));
                            }
                            // $leadership_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Unilevel Leadership Match Bonus'"));
                            
                            ?>
                  
                    <div class="col-lg-4 col-sm-6">
                        <section class="panel orange">
                            <div class="homeCard">
                                <div class="value gray">
                                    <h1 class="timer" data-from="0" data-to="<?php if($leadership_earning['total5']=='' || $leadership_earning['total5']==0) { echo "0"; } else { echo ($leadership_earning['total5']+$leadership_earning['ad_charge']+$leadership_earning['tds_charge']);} ?>"
                                        data-speed="3000">
                                     
                                    </h1>
                                    <p>Unilevel Leadership Match Bonus</p>
                                    <p>Distributed</p>
                                </div>
                                <div class="symbol">                            
    
                                    <i class="fa fa-shopping-cart"></i>
                                </div>
                            </div>
                            
                            <div class="drafts2">
                                <p><?php if($leadership_earning1['total5']=='' || $leadership_earning1['total5']==0) { echo "0"; } else { echo number_format($leadership_earning1['total5']+$leadership_earning1['ad_charge']+$leadership_earning1['tds_charge']);} ?> distribute today</p>
                            </div>
                        </section>
                    </div>
                    
                    

                       <?php
                        if($admincnt['country']=='All'){
                          $leadership_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(cdt.credit_amt) as total5,sum(cdt.admin_charge) as ad_charge,sum(cdt.tds) as tds_charge from credit_debit cdt inner join user_registration ur on cdt.user_id=ur.user_id where cdt.ttype='Rank Achievement Bonus' $countrywh"));
                          $leadership_earning1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(cdt.credit_amt) as total5,sum(cdt.admin_charge) as ad_charge,sum(cdt.tds) as tds_charge from credit_debit cdt inner join user_registration ur on cdt.user_id=ur.user_id where cdt.ttype='Rank Achievement Bonus' and receive_date='".date('Y-m-d')."' $countrywh"));
                        }else{
                            // echo "select sum(cdt.credit_amt) as total5,sum(cdt.admin_charge) as ad_charge,sum(cdt.tds) as tds_charge from credit_debit cdt inner join user_registration ur on cdt.user_id=ur.user_id where cdt.ttype='Rank Achievement Bonus' and $countrywh";
                          $leadership_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(cdt.credit_amt) as total5,sum(cdt.admin_charge) as ad_charge,sum(cdt.tds) as tds_charge from credit_debit cdt inner join user_registration ur on cdt.user_id=ur.user_id where cdt.ttype='Rank Achievement Bonus' and $countrywh"));
                          $leadership_earning1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(cdt.credit_amt) as total5,sum(cdt.admin_charge) as ad_charge,sum(cdt.tds) as tds_charge from credit_debit cdt inner join user_registration ur on cdt.user_id=ur.user_id where cdt.ttype='Rank Achievement Bonus' and receive_date='".date('Y-m-d')."' and $countrywh"));
                            
                        }
                        // $leadership_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Rank Achievement Bonus'"));
                        // $leadership_earning1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Rank Achievement Bonus' and receive_date='".date('Y-m-d')."'"));
                        
                        ?>
                  
                    <div class="col-lg-4 col-sm-6">
                        <section class="panel orange">
                            <div class="homeCard">
                                <div class="value gray">
                                    <h1 class="timer" data-from="0" data-to="<?php if($leadership_earning['total5']=='' || $leadership_earning['total5']==0) { echo "0"; } else { echo ($leadership_earning['total5']+$leadership_earning['ad_charge']+$leadership_earning['tds_charge']);} ?>"
                                        data-speed="3000">
                                     
                                    </h1>
                                    <p>Rank Achievement Bonus</p>
                                    <p>Distributed</p>
                                </div>
                                <div class="symbol">                            
    
                                    <i class="fa fa-shopping-cart"></i>
                                </div>
                            </div>
                            
                            <div class="drafts2">
                                <p><?php if($leadership_earning1['total5']=='' || $leadership_earning1['total5']==0) { echo "0"; } else { echo number_format($leadership_earning1['total5']+$leadership_earning1['ad_charge']+$leadership_earning1['tds_charge']);} ?> distribute today</p>
                            </div>
                        </section>
                    </div>
                    
                   <?php
            
                    // $leadership_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Global Pool Income'"));
                    // $leadership_earning1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Global Pool Income' and receive_date='".date('Y-m-d')."'"));
                    if($admincnt['country']=='All'){
                        $leadership_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(cdt.credit_amt) as total5,sum(cdt.admin_charge) as ad_charge,sum(cdt.tds) as tds_charge from credit_debit cdt inner join user_registration ur on cdt.user_id=ur.user_id where cdt.ttype='Global Pool Income' $countrywh"));
                        $leadership_earning1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(cdt.credit_amt) as total5,sum(cdt.admin_charge) as ad_charge,sum(cdt.tds) as tds_charge from credit_debit cdt inner join user_registration ur on cdt.user_id=ur.user_id where cdt.ttype='Global Pool Income' and receive_date='".date('Y-m-d')."' $countrywh"));

                        }else{
                            // echo "select sum(cdt.credit_amt) as total5,sum(cdt.admin_charge) as ad_charge,sum(cdt.tds) as tds_charge from credit_debit cdt inner join user_registration ur on cdt.user_id=ur.user_id where cdt.ttype='Global Pool Income' and $countrywh";
                             $leadership_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(cdt.credit_amt) as total5,sum(cdt.admin_charge) as ad_charge,sum(cdt.tds) as tds_charge from credit_debit cdt inner join user_registration ur on cdt.user_id=ur.user_id where cdt.ttype='Global Pool Income' and $countrywh"));
                            $leadership_earning1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(cdt.credit_amt) as total5,sum(cdt.admin_charge) as ad_charge,sum(cdt.tds) as tds_charge from credit_debit cdt inner join user_registration ur on cdt.user_id=ur.user_id where cdt.ttype='Global Pool Income' and receive_date='".date('Y-m-d')."' and $countrywh"));

                        }
                    ?>
                  
                    <div class="col-lg-4 col-sm-6">
                        <section class="panel orange">
                            <div class="homeCard">
                                <div class="value gray">
                                    <h1 class="timer" data-from="0" data-to="<?php if($leadership_earning['total5']=='' || $leadership_earning['total5']==0) { echo "0"; } else { echo ($leadership_earning['total5']+$leadership_earning['ad_charge']+$leadership_earning['tds_charge']);} ?>"
                                        data-speed="3000">
                                     
                                    </h1>
                                    <p>Global Pool Income</p>
                                    <p>Distributed</p>
                                </div>
                                <div class="symbol">                            
    
                                    <i class="fa fa-shopping-cart"></i>
                                </div>
                            </div>
                            
                            <div class="drafts2">
                                <p><?php if($leadership_earning1['total5']=='' || $leadership_earning1['total5']==0) { echo "0"; } else { echo number_format($leadership_earning1['total5']+$leadership_earning1['ad_charge']+$leadership_earning1['tds_charge']);} ?> distribute today</p>
                            </div>
                        </section>
                    </div>
                    <div class="clearfix"></div>
                   <?php
                        // $sleadership_earning_self=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Lifestyle Leadership Bonus'"));
                        // $sleadership_earning_self1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Lifestyle Leadership Bonus' and receive_date='".date('Y-m-d')."'"));
                       
                        if($admincnt['country']=='All'){
                            $sleadership_earning_self=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(cdt.credit_amt) as total5,sum(cdt.admin_charge) as ad_charge,sum(cdt.tds) as tds_charge from credit_debit cdt inner join user_registration ur on cdt.user_id=ur.user_id where cdt.ttype='Lifestyle Leadership Bonus' $countrywh"));
                            $sleadership_earning_self1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(cdt.credit_amt) as total5,sum(cdt.admin_charge) as ad_charge,sum(cdt.tds) as tds_charge from credit_debit cdt inner join user_registration ur on cdt.user_id=ur.user_id where cdt.ttype='Lifestyle Leadership Bonus' and receive_date='".date('Y-m-d')."' $countrywh"));

                        }else{
                            // echo "select sum(cdt.credit_amt) as total5,sum(cdt.admin_charge) as ad_charge,sum(cdt.tds) as tds_charge from credit_debit cdt inner join user_registration ur on cdt.user_id=ur.user_id where cdt.ttype='Global Pool Income' and $countrywh";
                            $sleadership_earning_self=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(cdt.credit_amt) as total5,sum(cdt.admin_charge) as ad_charge,sum(cdt.tds) as tds_charge from credit_debit cdt inner join user_registration ur on cdt.user_id=ur.user_id where cdt.ttype='Lifestyle Leadership Bonus' and $countrywh"));
                            $sleadership_earning_self1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(cdt.credit_amt) as total5,sum(cdt.admin_charge) as ad_charge,sum(cdt.tds) as tds_charge from credit_debit cdt inner join user_registration ur on cdt.user_id=ur.user_id where cdt.ttype='Lifestyle Leadership Bonus' and receive_date='".date('Y-m-d')."' and $countrywh"));

                        }
                    ?>
                  
                    <div class="col-lg-4 col-sm-6">
                        <section class="panel orange">
                            <div class="homeCard">
                                <div class="value gray">
                                    <h1 class="timer" data-from="0" data-to="<?php if($sleadership_earning_self['total5']=='' || $sleadership_earning_self['total5']==0) { echo "0"; } else { echo ($sleadership_earning_self['total5']+$sleadership_earning_self['ad_charge']+$sleadership_earning_self['tds_charge']);} ?>"
                                        data-speed="3000">
                                     
                                    </h1>
                                    <p>Lifestyle Leadership Bonus</p>
                                    <p>Distributed</p>
                                </div>
                                <div class="symbol">                            
    
                                    <i class="fa fa-shopping-cart"></i>
                                </div>
                            </div>
                            
                            <div class="drafts2">
                                <p><?php if($sleadership_earning_self1['total5']=='' || $sleadership_earning_self1['total5']==0) { echo "0"; } else { echo number_format($sleadership_earning_self1['total5']+$sleadership_earning_self1['ad_charge']+$sleadership_earning_self1['tds_charge']);} ?> distribute today</p>
                            </div>
                        </section>
                    </div>
                        <?php
                            // $gleadership_earning_self=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Global Leadership Bonus'"));
                            // $gleadership_earning_self1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where ttype='Global Leadership Bonus' and receive_date='".date('Y-m-d')."'"));
                            
                            if($admincnt['country']=='All'){
                            $gleadership_earning_self=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(cdt.credit_amt) as total5,sum(cdt.admin_charge) as ad_charge,sum(cdt.tds) as tds_charge from credit_debit cdt inner join user_registration ur on cdt.user_id=ur.user_id where cdt.ttype='Global Leadership Bonus' $countrywh"));
                            $gleadership_earning_self1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(cdt.credit_amt) as total5,sum(cdt.admin_charge) as ad_charge,sum(cdt.tds) as tds_charge from credit_debit cdt inner join user_registration ur on cdt.user_id=ur.user_id where cdt.ttype='Global Leadership Bonus' and receive_date='".date('Y-m-d')."' $countrywh"));

                        }else{
                            // echo "select sum(cdt.credit_amt) as total5,sum(cdt.admin_charge) as ad_charge,sum(cdt.tds) as tds_charge from credit_debit cdt inner join user_registration ur on cdt.user_id=ur.user_id where cdt.ttype='Global Pool Income' and $countrywh";
                            $gleadership_earning_self=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(cdt.credit_amt) as total5,sum(cdt.admin_charge) as ad_charge,sum(cdt.tds) as tds_charge from credit_debit cdt inner join user_registration ur on cdt.user_id=ur.user_id where cdt.ttype='Global Leadership Bonus' and $countrywh"));
                            $gleadership_earning_self1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(cdt.credit_amt) as total5,sum(cdt.admin_charge) as ad_charge,sum(cdt.tds) as tds_charge from credit_debit cdt inner join user_registration ur on cdt.user_id=ur.user_id where cdt.ttype='Global Leadership Bonus' and receive_date='".date('Y-m-d')."' and $countrywh"));

                        }
                     ?>
                  
                    <div class="col-lg-4 col-sm-6">
                        <section class="panel orange">
                            <div class="homeCard">
                                <div class="value gray">
                                    <h1 class="timer" data-from="0" data-to="<?php if($gleadership_earning_self['total5']=='' || $gleadership_earning_self['total5']==0) { echo "0"; } else { echo ($gleadership_earning_self['total5']+$gleadership_earning_self['ad_charge']+$gleadership_earning_self['tds_charge']);} ?>"
                                        data-speed="3000">
                                     
                                    </h1>
                                    <p>Global Leadership Bonus</p>
                                    <p>Distributed</p>
                                </div>
                                <div class="symbol">                            
    
                                    <i class="fa fa-shopping-cart"></i>
                                </div>
                            </div>
                            
                            <div class="drafts2">
                                <p><?php if($gleadership_earning_self1['total5']=='' || $gleadership_earning_self1['total5']==0) { echo "0"; } else { echo number_format($gleadership_earning_self1['total5']+$gleadership_earning_self1['ad_charge']+$gleadership_earning_self1['tds_charge']);} ?> distribute today</p>
                            </div>
                        </section>
                    </div>
                    
               

            </div>

               <div class="row state-overview">
                 <h3 style="background: #1cb0f2;color: #fff;padding: 5px 0 5px 9px;font-size: 20px;"><i class="fas fa-arrow-circle-right" style="
                font-size: 17px;
            "></i> All Fund Request Report</h3><br>
                 
             <?php
            
             
            // $user_fund_pending=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from fund_request where status=0"));
            // $user_fund_pending1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from fund_request where status=0 and date='".date('Y-m-d')."'"));
            
            if($admincnt['country']=='All'){
               $user_fund_pending=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from fund_request fdr inner join user_registration ur on fdr.user_id=ur.user_id where fdr.status=0 $countrywh "));
               $user_fund_pending1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from fund_request fdr inner join user_registration ur on fdr.user_id=ur.user_id where fdr.status=0 and fdr.date='".date('Y-m-d')."' $countrywh"));

            }else{
                // echo "select sum(cdt.credit_amt) as total5,sum(cdt.admin_charge) as ad_charge,sum(cdt.tds) as tds_charge from credit_debit cdt inner join user_registration ur on cdt.user_id=ur.user_id where cdt.ttype='Global Pool Income' and $countrywh";
               $user_fund_pending=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from fund_request fdr inner join user_registration ur on fdr.user_id=ur.user_id where fdr.status=0 and $countrywh "));
               $user_fund_pending1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from fund_request fdr inner join user_registration ur on fdr.user_id=ur.user_id where fdr.status=0 and fdr.date='".date('Y-m-d')."' and $countrywh"));

            }
            // pending fund end here---------------------------------------------------------------------------------------------
            
            // $user_fund_approved=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from fund_request where status=1"));
            // $user_fund_approved1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from fund_request where status=1 and date='".date('Y-m-d')."'"));
            
             if($admincnt['country']=='All'){
               $user_fund_approved=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from fund_request fdr inner join user_registration ur on fdr.user_id=ur.user_id where fdr.status=1 $countrywh "));
               $user_fund_approved1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from fund_request fdr inner join user_registration ur on fdr.user_id=ur.user_id where fdr.status=1 and fdr.date='".date('Y-m-d')."' $countrywh"));

            }else{
                // echo "select sum(cdt.credit_amt) as total5,sum(cdt.admin_charge) as ad_charge,sum(cdt.tds) as tds_charge from credit_debit cdt inner join user_registration ur on cdt.user_id=ur.user_id where cdt.ttype='Global Pool Income' and $countrywh";
               $user_fund_approved=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from fund_request fdr inner join user_registration ur on fdr.user_id=ur.user_id where fdr.status=1 and $countrywh "));
               $user_fund_approved1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from fund_request fdr inner join user_registration ur on fdr.user_id=ur.user_id where fdr.status=1 and fdr.date='".date('Y-m-d')."' and $countrywh"));

            }
            
            // Approved fund request end here -----------------------------------------------------------------------------------------------------
            // $user_fund_cancel=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from fund_request where status=2"));
            // $user_fund_cancel1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from fund_request where status=2 and date='".date('Y-m-d')."'"));
            
            if($admincnt['country']=='All'){
               $user_fund_cancel=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from fund_request fdr inner join user_registration ur on fdr.user_id=ur.user_id where fdr.status=2 $countrywh "));
               $user_fund_cancel1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from fund_request fdr inner join user_registration ur on fdr.user_id=ur.user_id where fdr.status=2 and fdr.date='".date('Y-m-d')."' $countrywh"));

            }else{
                // echo "select sum(cdt.credit_amt) as total5,sum(cdt.admin_charge) as ad_charge,sum(cdt.tds) as tds_charge from credit_debit cdt inner join user_registration ur on cdt.user_id=ur.user_id where cdt.ttype='Global Pool Income' and $countrywh";
               $user_fund_cancel=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from fund_request fdr inner join user_registration ur on fdr.user_id=ur.user_id where fdr.status=2 and $countrywh "));
               $user_fund_cancel1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from fund_request fdr inner join user_registration ur on fdr.user_id=ur.user_id where fdr.status=2 and fdr.date='".date('Y-m-d')."' and $countrywh"));

            }
             
             
             ?>
                  
                    <div class="col-lg-4 col-sm-6">
                        <section class="panel orange">
                            <div class="homeCard">
                                <div class="value gray">
                                    <h1 class="timer" data-from="0" data-to="<?php echo $user_fund_pending; ?>"
                                        data-speed="3000">
                                     
                                    </h1>
                                    <p>Pending </p>
                                    <p>Fund Request</p>
                                </div>
                                <div class="symbol">                            
    
                                    <i class="fa fa-wallet"></i>
                                </div>
                            </div>
                            
                            <div class="drafts2">
                                <p><?php  echo $user_fund_pending1; ?> request today</p>
                            </div>
                        </section>
                    </div>
                    
                    <div class="col-lg-4 col-sm-6">
                        <section class="panel orange">
                            <div class="homeCard">
                                <div class="value gray">
                                    <h1 class="timer" data-from="0" data-to="<?php echo $user_fund_approved; ?>"
                                        data-speed="3000">
                                     
                                    </h1>
                                    <p>Approved </p>
                                    <p>Fund Request</p>
                                </div>
                                <div class="symbol">                            
    
                                    <i class="fa fa-wallet"></i>
                                </div>
                            </div>
                            
                            <div class="drafts2">
                       <p><?php  echo $user_fund_approved1; ?> request today</p>  
                       </div>
                        </section>
                    </div>
                    
                    
                    <div class="col-lg-4 col-sm-6">
                        <section class="panel orange">
                            <div class="homeCard">
                                <div class="value gray">
                                    <h1 class="timer" data-from="0" data-to="<?php echo $user_fund_cancel; ?>"
                                        data-speed="3000">
                                     
                                    </h1>
                                    <p>Cancel </p>
                                    <p>Fund Request</p>
                                </div>
                                <div class="symbol">                            
    
                                    <i class="fa fa-wallet"></i>
                                </div>
                            </div>
                            
                            <div class="drafts2">
                             <p><?php  echo $user_fund_cancel1; ?> request today</p>     
                             </div>
                        </section>
                    </div>
                    
        </div>
        
        
     <div class="row state-overview">
     <h3 style="background: #1cb0f2;color: #fff;padding: 5px 0 5px 9px;font-size: 20px;"><i class="fas fa-arrow-circle-right" style="
    font-size: 17px;
"></i> All Tickets Report</h3><br>
     
             <?php
            
                 
                // $user_tickets_open=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from tickets where status=0"));
                // $user_tickets_open1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from tickets where status=0 and t_date='".date('Y-m-d H:i:s')."'"));
                
                if($admincnt['country']=='All'){
                   $user_tickets_open=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from tickets tkt inner join user_registration ur on tkt.user_id=ur.user_id where tkt.status=0 $countrywh "));
                   $user_tickets_open1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from tickets tkt inner join user_registration ur on tkt.user_id=ur.user_id where tkt.status=0 and fdr.date='".date('Y-m-d')."' $countrywh"));
    
                }else{
                    // echo "select sum(cdt.credit_amt) as total5,sum(cdt.admin_charge) as ad_charge,sum(cdt.tds) as tds_charge from credit_debit cdt inner join user_registration ur on cdt.user_id=ur.user_id where cdt.ttype='Global Pool Income' and $countrywh";
                   $user_tickets_open=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from tickets tkt inner join user_registration ur on tkt.user_id=ur.user_id where tkt.status=0 and $countrywh "));
                   $user_tickets_open1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from tickets tkt inner join user_registration ur on tkt.user_id=ur.user_id where tkt.status=0 and fdr.date='".date('Y-m-d')."' and $countrywh"));
    
                }
                // Open ticket end here --------------------------------------------------------------------------------------------
                
                // $user_tickets_closed=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from tickets where status=1"));
                // $user_tickets_closed1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from tickets where status=1 and t_date='".date('Y-m-d H:i:s')."'"));
                
                 if($admincnt['country']=='All'){
                   $user_tickets_closed=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from tickets tkt inner join user_registration ur on tkt.user_id=ur.user_id where tkt.status=1 $countrywh "));
                   $user_tickets_closed1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from tickets tkt inner join user_registration ur on tkt.user_id=ur.user_id where tkt.status=1 and fdr.date='".date('Y-m-d')."' $countrywh"));
    
                }else{
                    // echo "select sum(cdt.credit_amt) as total5,sum(cdt.admin_charge) as ad_charge,sum(cdt.tds) as tds_charge from credit_debit cdt inner join user_registration ur on cdt.user_id=ur.user_id where cdt.ttype='Global Pool Income' and $countrywh";
                   $user_tickets_closed=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from tickets tkt inner join user_registration ur on tkt.user_id=ur.user_id where tkt.status=1 and $countrywh "));
                   $user_tickets_closed1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from tickets tkt inner join user_registration ur on tkt.user_id=ur.user_id where tkt.status=1 and fdr.date='".date('Y-m-d')."' and $countrywh"));
    
                }
            
             ?>
                  
                    <div class="col-lg-4 col-sm-6">
                        <section class="panel orange">
                            <div class="homeCard">
                                <div class="value gray">
                                    <h1 class="timer" data-from="0" data-to="<?php echo $user_tickets_open; ?>"
                                        data-speed="3000">
                                     
                                    </h1>
                                    <p>Open </p>
                                    <p>Tickets</p>
                                </div>
                                <div class="symbol">                            
    
                                    <i class="fa fa-wallet"></i>
                                </div>
                            </div>
                            
                            <div class="drafts2">
                                <p><?php  echo $user_tickets_open1; ?> tickets today</p>
                            </div>
                        </section>
                    </div>
                    
                    <div class="col-lg-4 col-sm-6">
                        <section class="panel orange">
                            <div class="homeCard">
                                <div class="value gray">
                                    <h1 class="timer" data-from="0" data-to="<?php echo $user_tickets_closed; ?>"
                                        data-speed="3000">
                                     
                                    </h1>
                                    <p>Closed </p>
                                    <p>Tickets</p>
                                </div>
                                <div class="symbol">                            
    
                                    <i class="fa fa-wallet"></i>
                                </div>
                            </div>
                            
                            <div class="drafts2">
                       <p><?php  echo $user_tickets_closed1; ?> tickets today</p>  
                       </div>
                        </section>
                    </div>
                    
                    
        </div>     
        
        
        
        
        <br><br>
      <div class="row">
                    <div class="col-md-6">
                        <figure class="highcharts-figure">
                            <div id="container111"></div>
                                <!--<p class="highcharts-description">
                                    This chart shows how data labels can be added to the data series. This
                                    can increase readability and comprehension for small datasets.
                                </p>-->
                        </figure>
                    </div>
                      <div class="col-md-6">
                        <figure class="highcharts-figure">
                            <div id="container1111"></div>
                                <!--<p class="highcharts-description">
                                    This chart shows how data labels can be added to the data series. This
                                    can increase readability and comprehension for small datasets.
                                </p>-->
                        </figure>
                    </div>
                </div>
<?php// } ?>
            <div class="wrapper">
             <div class="row">

                    <!-- <div class="col-sm-12 text-right">

                        <a href="export_joining_reports.php" class="btn btn-success">Export in excel</a>

                    </div> -->

                </div><br />

                <div class="row">
                    <div class="col-sm-12">
                        <table></table>
                    </div>

                </div>

            </div>
            <!--body wrapper end-->


            <!--footer section start-->
          <?php include("footer.php");?>
            <!--footer section end-->


       
        </div>
        <!-- body content end-->
    </section>



<!-- Placed js at the end of the document so the pages load faster -->
<script src="js/jquery-1.10.2.min.js"></script>

<!--jquery-ui-->
<script src="js/jquery-ui-1.10.1.custom.min.js" type="text/javascript"></script>

<script src="js/jquery-migrate.js"></script>
<script src="js/bootstrap.min.js"></script>
<script src="js/modernizr.min.js"></script>

<!--Nice Scroll-->
<script src="js/jquery.nicescroll.js" type="text/javascript"></script>

<!--right slidebar-->
<script src="js/slidebars.min.js"></script>

<!--switchery-->
<script src="js/switchery.min.js"></script>
<script src="js/switchery-init.js"></script>

<!--flot chart -->
<script src="js/jquery.flot.js"></script>
<script src="js/flot-spline.js"></script>
<script src="js/jquery.flot.resize.js"></script>
<script src="js/jquery.flot.tooltip.min.js"></script>
<script src="js/jquery.flot.pie.js"></script>
<script src="js/jquery.flot.selection.js"></script>
<script src="js/jquery.flot.stack.js"></script>
<script src="js/jquery.flot.crosshair.js"></script>


<!--earning chart init-->
<script src="js/earning-chart-init.js"></script>


<!--Sparkline Chart-->
<script src="js/jquery.sparkline.js"></script>
<script src="js/sparkline-init.js"></script>

<!--easy pie chart-->
<script src="js/jquery.easy-pie-chart.js"></script>
<script src="js/easy-pie-chart.js"></script>


<!--vectormap-->
<script src="js/jquery-jvectormap-1.2.2.min.js"></script>
<script src="js/jquery-jvectormap-world-mill-en.js"></script>
<script src="js/dashboard-vmap-init.js"></script>

<!--Icheck-->
<script src="js/icheck.min.js"></script>
<script src="js/todo-init.js"></script>

<!--jquery countTo-->
<script src="js/jquery.countTo.js"  type="text/javascript"></script>

<!--owl carousel-->
<script src="js/owl.carousel.js"></script>


<!--common scripts for all pages-->
<script src="js/scripts.js"></script>


<script type="text/javascript">

    $(document).ready(function() {

        //countTo

        $('.timer').countTo();

        //owl carousel

        $("#news-feed").owlCarousel({
            navigation : true,
            slideSpeed : 300,
            paginationSpeed : 400,
            singleItem : true,
            autoPlay:true
        });
    });

    $(window).on("resize",function(){
        var owl = $("#news-feed").data("owlCarousel");
        owl.reinit();
    });

</script>
<script>
Highcharts.chart('container111', {
    chart: {
        type: 'line'
    },
    title: {
        text: 'Total  Sales(USD)'
    },
    subtitle: {
        /*text: 'Source: WorldClimate.com'*/
    },
    xAxis: {
        categories: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']
    },
    yAxis: {
        title: {
            text: 'PV Sales'
        }
    },
    plotOptions: {
        line: {
            dataLabels: {
                enabled: true
            },
            enableMouseTracking: false
        }
    },
    series: [{
        name: 'Total',
        data: <?php echo json_encode($left_final); ?>
    }]
});

          
      
</script>
<script>
Highcharts.chart('container1111', {
    chart: {
        type: 'line'
    },
    title: {
        text: 'Total Earning'
    },
    subtitle: {
        /*text: 'Source: WorldClimate.com'*/
    },
    xAxis: {
        categories: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']
    },
    yAxis: {
        title: {
            text: 'Earning'
        }
    },
    plotOptions: {
        line: {
            dataLabels: {
                enabled: true
            },
            enableMouseTracking: false
        }
    },
    series: [{
        name: 'Total',
        data: <?php echo json_encode($left_final1); ?>
    }]
});

          
      
</script>



</body>
</html>