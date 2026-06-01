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
// store random no for security
$_SESSION['rand'] = mt_rand(1111111,9999999); 
   $query1234="1";  
if($_POST['submits'])
{

//$page_flag=0;

$frm=$_REQUEST['from'];
$til=$_REQUEST['to'];

$dfrom=explode("/",$frm);

$fdate=$dfrom[2]."-".$dfrom[0]."-".$dfrom[1]; 

$dednd=explode("/",$til);
$edate=$dednd[2]."-".$dednd[0]."-".$dednd[1];


$country=$_REQUEST['country'];


     if($country!='')
  {
     $query1234="country='$country'";   
  }else{
      $query1234="1";  
  }

  
if($frm!='' && $til!='')
{
$query="and  date>='$fdate' and   date<='$edate' ";  
 $query1="and  receive_date>='$fdate' and   receive_date<='$edate' ";   
 $query2="and  delivery_date>='$fdate' and   delivery_date<='$edate' ";   
 $query3="and  payment_date>='$fdate' and   payment_date<='$edate' ";   
  
  
}


  //$query123=" and p_date>='$date1' and   p_date<='$date2' ";  


} 
?><!DOCTYPE html>
<html lang="en">
<head>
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

            <!--body wrapper start-->
            <div class="wrapper">

          <center> 
<?php if($fdate!=''){ ?>
           <h5>SEARCHING. From- <?php echo $fdate; ?> to <?php echo $edate; ?></h5>

<?php } ?>
        <form name="tree" method="post" action="">

<input name="from" value=""  placeholder="Enter Start Date" id="bdate" type="text">&nbsp;&nbsp;
<input  placeholder="Enter End Date" name="to" value="" id="bdate1" type="text">&nbsp;&nbsp;
<?php  if($admincntwh['country']=='All'){ ?>
<select  name="country" id="country"  >
<option value="">--Select Country--</option>
<?php 
$resos2=mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `country` where status='1'");
while($cnrty = mysqli_fetch_array($resos2)){ ?>
<option value="<?php echo $cnrty['name']?>" <?php if($cnrty['name']==$country){echo 'selected';}else{} ?>>  <?php echo $cnrty['name'].' ['.$cnrty['iso'].']'?></option>
<?php }
?>
</select>&nbsp;&nbsp;
<?php } ?>
<input type="submit" name="submits" value="Submit" class="btn btn-success">           
</form>
</center> 
                <div class="row">
                    <div class="col-sm-6">
                        <section class="panel">
                            <header class="panel-heading ">
                                Sale Report 
                                    <span class="tools pull-right">
                                    <a class="fa fa-repeat box-refresh" href="javascript:;"></a>
                                    <a class="t-close fa fa-times" href="javascript:;"></a>
                                </span>
                                  <span style="    margin-left: 218px;">
                      <a href="export_sale_report.php?country=<?php echo $query1234;?>" class="btn btn-success">Export In Excel</a>
     </span>
                            </header>
                            <div class="table-responsive">
                            <table class="table responsive-data-table table-responsive data-table">
                            <thead>
                            <tr style="text-align:center;">
                                <th style="text-align:center;">
                                    S.No.
                                </th>
                                <th style="text-align:center;">
                                    Package
                                </th>
                                <th style="text-align:center;">
                                    Total Sale
                                </th>
                                 <th style="text-align:center;">
                                    Total Member
                                </th>
                               
                            </tr>
                            </thead>
                            <tbody>


                              <?php
                      $i=1;
                      
                      $data=mysqli_query($GLOBALS["___mysqli_ston"], "select * from status_maintenance ");
                      while($data1=mysqli_fetch_array($data))
                      {
                          //print_r($data1);die;
                     ?>       
                          <tr style="text-align:center;">
                            <td><?php echo $i; ?></td>
                            
                            <td>
                            <?php echo $data1['name']; ?>
                            </td>
                                
                            <td>
                            <?php 
                            // echo "SELECT SUM(amount) as total_pack_amount FROM lifejacket_subscription WHERE user_id In (select user_id from user_registration where $query1234) and package='".$data1['id']."' $query";die;
                            if($admincntwh['country']=='All'){
                                 $total_pack_amt = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(amount) as total_pack_amount FROM lifejacket_subscription WHERE user_id In (select user_id from user_registration where $query1234) and package='".$data1['id']."' $query"));
                            }else{
                                // echo "SELECT SUM(amount) as total_pack_amount FROM lifejacket_subscription WHERE user_id In (select user_id from user_registration where $query1234 and $countrywh) and package='".$data1['id']."' $query";
                                 $total_pack_amt = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(amount) as total_pack_amount FROM lifejacket_subscription WHERE user_id In (select user_id from user_registration where $query1234 and $countrywh) and package='".$data1['id']."' $query "));
                            }
                                if ($total_pack_amt['total_pack_amount'] > 0)
                                {
                                    $a = $total_pack_amt['total_pack_amount'];
                                    $totltal = $totltal + $a;
                                    echo number_format($a, 2);
                                } 
                                else
                                {
                                    echo "0.00";
                                }
                                ?>
                            </td>
                                
                             <td>
                            <?php
                         
                            if($admincntwh['country']=='All'){
                                $member_total=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT COUNT(user_id) as total_member FROM `lifejacket_subscription` WHERE user_id In (select user_id from user_registration where $query1234) and package='".$data1['id']."' $query"));
                            }else{
                                // echo "SELECT SUM(amount) as total_pack_amount FROM lifejacket_subscription WHERE user_id In (select user_id from user_registration where $query1234 and $countrywh) and package='".$data1['id']."' $query";
                                $member_total=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT COUNT(user_id) as total_member FROM `lifejacket_subscription` WHERE user_id In (select user_id from user_registration where $query1234 and $countrywh) and package='".$data1['id']."' $query"));
                            }
                            
                                if ($member_total['total_member']>0)
                                {
                                    echo $member_total['total_member'];
                                }
                                else
                                {
                                    echo"0";
                                } 
                            ?>
                                </td>
                               
                            </tr>
                            
                       <?php $i++; } ?>
                       <tr style="text-align:center;">
                            <td>5</td>
                            <?php 
                                 $datasmt1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM user_smartship WHERE user_id In (select user_id from user_registration where $query1234) $query"));
                                //   while($datasmt1=mysqli_fetch_array($datasmt))
                                //   {
                            ?>
                            <td>Smartship
                                </td>
                            <td>
                                <?php //} ?>
                            <?php
                              if($admincntwh['country']=='All'){
                                $total_pack_amt1 = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(paid_amount) as total_pack_amount FROM user_smartship WHERE user_id In (select user_id from user_registration where $query1234) $query"));
                            }else{
                                $total_pack_amt1 = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(paid_amount) as total_pack_amount FROM user_smartship WHERE user_id In (select user_id from user_registration where $query1234 and $countrywh) $query"));
                            }

                                if ($total_pack_amt1['total_pack_amount'] > 0)
                                {
                                    $a1 = $total_pack_amt1['total_pack_amount'];
                                    $totltal11 = $totltal11 + $a1;
                                    echo number_format($a1, 2);
                                } 
                                else
                                {
                                    echo "0.00";
                                }
                                ?>
                            </td>
                                
                             <td>
                            <?php
                         
                            if($admincntwh['country']=='All'){
                                $member_total1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT COUNT(user_id) as total_member FROM `user_smartship` WHERE user_id In (select user_id from user_registration where $query1234)  $query"));
                            }else{
                                
                                $member_total1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT COUNT(user_id) as total_member FROM `user_smartship` WHERE user_id In (select user_id from user_registration where $query1234 and $countrywh)  $query"));
                            }
                                if ($member_total1['total_member']>0)
                                {
                                    echo $member_total1['total_member'];
                                }
                                else
                                {
                                    echo"0";
                                } 
                            ?>
                                </td>
                              </tr>
                              
                        <tr style="text-align:center;">
                            <td>6</td>
                            <td>Repuchase</td>
                             <td> <?php 
                            if($admincntwh['country']=='All'){
                                $total_pack_amt11 = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(total_amount) as total_pack_amount FROM customer_amount_detail WHERE user_id In (select user_id from user_registration where $query1234) $query3"));
                                $a11=$total_pack_amt11['total_pack_amount'];
                                
                                $total_pack_amt22 = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(total_amount) as total_pack_amount FROM guest_amount_detail WHERE user_id In (select user_id from user_registration where $query1234) $query3"));
                                $a22=$total_pack_amt22['total_pack_amount'];
                                
                                $total_pack_amt33 = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(total_amount) as total_pack_amount FROM amount_detail WHERE user_id In (select user_id from user_registration where $query1234) $query3"));
                                $a33=$total_pack_amt33['total_pack_amount'];
                            }else{
                                
                                  $total_pack_amt11 = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(total_amount) as total_pack_amount FROM customer_amount_detail WHERE user_id In (select user_id from user_registration where $query1234 and $countrywh) $query3"));
                                $a11=$total_pack_amt11['total_pack_amount'];
                                
                                $total_pack_amt22 = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(total_amount) as total_pack_amount FROM guest_amount_detail WHERE user_id In (select user_id from user_registration where $query1234 and $countrywh) $query3"));
                                $a22=$total_pack_amt22['total_pack_amount'];
                                
                                $total_pack_amt33 = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT SUM(total_amount) as total_pack_amount FROM amount_detail WHERE user_id In (select user_id from user_registration where $query1234 and $countrywh) $query3"));
                                $a33=$total_pack_amt33['total_pack_amount'];
                            }
                             
                             $total_repurcahse=$a11+$a22+$a33;
                               $totltal111 = $totltal111 + $total_repurcahse;
                             
                              if ($total_repurcahse > 0)
                                {
                                    echo number_format($total_repurcahse, 2);
                                } 
                                else
                                {
                                    echo "0.00";
                                }
                                ?></td>
                              <td> <?php 
                          
                                 if($admincntwh['country']=='All'){
                                      $total_pack_amt111 = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT COUNT(user_id) as total_member FROM customer_amount_detail WHERE user_id In (select user_id from user_registration where $query1234) $query3"));
                                    $a111=$total_pack_amt111['total_member'];
                                    
                                    $total_pack_amt222 = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT COUNT(user_id) as total_member FROM guest_amount_detail WHERE user_id In (select user_id from user_registration where $query1234) $query3"));
                                    $a222=$total_pack_amt222['total_member'];
                                    
                                    $total_pack_amt333 = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT COUNT(user_id) as total_member FROM amount_detail WHERE user_id In (select user_id from user_registration where $query1234) $query3"));
                                    $a333=$total_pack_amt333['total_member'];
                            
                            }else{
                                
                                    $total_pack_amt111 = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT COUNT(user_id) as total_member FROM customer_amount_detail WHERE user_id In (select user_id from user_registration where $query1234 and $countrywh) $query3"));
                                    $a111=$total_pack_amt111['total_member'];
                                    
                                    $total_pack_amt222 = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT COUNT(user_id) as total_member FROM guest_amount_detail WHERE user_id In (select user_id from user_registration where $query1234 and $countrywh) $query3"));
                                    $a222=$total_pack_amt222['total_member'];
                                    
                                    $total_pack_amt333 = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT COUNT(user_id) as total_member FROM amount_detail WHERE user_id In (select user_id from user_registration where $query1234 and $countrywh) $query3"));
                                    $a333=$total_pack_amt333['total_member'];
                            }
                             
                             $total_repurcahse_count=$a111+$a222+$a333;
                             
                              if ($total_repurcahse_count > 0)
                                {
                                    echo $total_repurcahse_count;
                                } 
                                else
                                {
                                    echo "0.00";
                                }
                                ?></td>
                              </tr>      
                              
                            </tbody>
                            </table>
                              
                             <table align="center" >
                            <tr></tr>
                         <tr>
                              <td></td>
                              <td></td>
                              <td style="font-weight:bold;text-align:center;"><b><h3>Total Sale = </h3></td>
                              <td><span><h3> <?php echo number_format($totltal+$totltal11+$totltal111, 2); ?></h3></span></b></td>
                         </tr>

                      </table>
                            </div>
                        </section>



                    </div>
                  
                  
                
                  <!--second-->
                   <div class="col-sm-6">
                        <section class="panel">
                            <header class="panel-heading ">
                               Income Distributed 
                                    <span class="tools pull-right">
                                    <a class="fa fa-repeat box-refresh" href="javascript:;"></a>
                                    <a class="t-close fa fa-times" href="javascript:;"></a>
                                </span>
                                 <span style="    margin-left: 157px;">
                      <a href="export_distributed_income_report.php?country=<?php echo $query1234;?>" class="btn btn-success">Export In Excel</a>
     </span>
                            </header>
                            <div class="table-responsive">
                            <table class="table responsive-data-table table-responsive data-table">
                           
                            <thead>
                            <tr style="text-align:center;">
                                 <th style="text-align:center;">
                                     S.No.
                                </th>
                                <th style="text-align:center;">
                                    Income
                                </th>
                                <th style="text-align:center;">
                                    Total Distributed
                                </th>
                                 
                               
                            </tr>
                            </thead>
                           
                            <tbody>
                         
                         <tr style="text-align:center;">
                                 <td>
                                  1
                                </td>
                                <td>
                                   Wholesale Retail Bonus
                                </td>
                                <td>
                                     <?php 
                                     if($admincntwh['country']=='All'){
                                        $pair_bonus=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total7 from credit_debit where user_id In (select user_id from user_registration where $query1234)  and ttype='Retail Bonus' $query1"));
                                    }else{
                                       $pair_bonus=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total7 from credit_debit where user_id In (select user_id from user_registration where $query1234 and $countrywh)  and ttype='Retail Bonus' $query1")); 
                                    }
                             

                                  if ($pair_bonus['total7']>0) {
                                       echo $a22=number_format($pair_bonus['total7'],2);
                                    }else{
                                       echo"0.00";
                                    } 
                                     ?>
                                </td>
                           
                            </tr>    
                          
                             <tr style="text-align:center;">
                                 <td>
                                 2
                                </td>
                                <td>
                                   Binary Income
                                </td>
                                <td>
                                    <?php  
                                     if($admincntwh['country']=='All'){
                                        $upgrade_bonus = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5 from credit_debit where user_id In (select user_id from user_registration where $query1234) and ttype='Binary Income' $query1"));
                                    }else{
                                        
                                        $upgrade_bonus = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5 from credit_debit where user_id In (select user_id from user_registration where $query1234 and $countrywh) and ttype='Binary Income' $query1"));
                                    }
                                    if ($upgrade_bonus['total5'] > 0) {
                                        // Format the value with two decimal places
                                        echo $a33 = number_format($upgrade_bonus['total5'], 2);
                                    } else {
                                        echo "0.00";
                                    } 
                                    ?>
                                </td>

                            </tr>
                           
                            <tr style="text-align:center;">
                              <td>
                                  3
                                </td>
                                <td>
                                   Fast Start Income
                                </td>
                                <td>
                                    <?php   
                                    if($admincntwh['country']=='All'){
                                        $binary_earning1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5 from credit_debit where user_id In (select user_id from user_registration where $query1234) and ttype='Fast Start Income' $query1"));
                                    }else{
                                        
                                        $binary_earning1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5 from credit_debit where user_id In (select user_id from user_registration where $query1234 and $countrywh) and ttype='Fast Start Income' $query1"));
                                    }
                                    
                                 if ($binary_earning1['total5']>0) {
                                       echo $a11=number_format($binary_earning1['total5'],2);
                                        $a113=$binary_earning1['total5'];
                                    }else{
                                       echo"0";
                                    } 
                                     ?>
                                </td>
                               
                            </tr>
                             
                            <tr style="text-align:center;">
                                 <td>
                                  4
                                </td>
                                <td>
                                  Fast Mentorship Bonus
                                </td>
                                <td>
                                <?php 
                                     if($admincntwh['country']=='All'){
                                        $down_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5 from credit_debit where user_id In (select user_id from user_registration where $query1234) and ttype='Fast Mentorship Bonus' $query1"));
                                    }else{
                                        $down_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5 from credit_debit where user_id In (select user_id from user_registration where $query1234 and $countrywh) and ttype='Fast Mentorship Bonus' $query1"));
                                    }
                                 if ($down_earning['total5']>0) {
                                       echo $a55=number_format($down_earning['total5'],2);
                                    }else{
                                       echo"0";
                                    } 
                                     ?>
                                </td>
                            </tr>
                          
                            
                            <tr style="text-align:center;">
                                 <td>
                                  5
                                </td>
                                <td>
                                Unilevel Bonus
                                </td>
                                <td>
                                <?php 
                                   if($admincntwh['country']=='All'){
                                        $roi_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5 from credit_debit where user_id In (select user_id from user_registration where $query1234) and ttype='Unilevel Bonus' $query1"));
                                    }else{
                                        $roi_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5 from credit_debit where user_id In (select user_id from user_registration where $query1234 and $countrywh) and ttype='Unilevel Bonus' $query1"));
                                    }
                                 
                                 if ($roi_earning['total5']>0) {
                                       echo $a77=number_format($roi_earning['total5'],2);
                                    }else{
                                       echo"0";
                                    } 
                                     ?>
                                </td>
                               
                            </tr>
                            
                             
                         <tr style="text-align:center;">
                                 <td>
                                  6
                                </td>
                                <td>
                                   Unilevel Leadership Match Bonus
                                </td>
                                <td>
                                    <?php  
                                     if($admincntwh['country']=='All'){
                                        $matching_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total6 from credit_debit where user_id In (select user_id from user_registration where $query1234)  and ttype='Unilevel Leadership Match Bonus' $query1"));
                                    }else{
                                        $matching_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total6 from credit_debit where user_id In (select user_id from user_registration where $query1234 and $countrywh)  and ttype='Unilevel Leadership Match Bonus' $query1"));
                                    }
                                 if ($matching_earning['total6']>0) {
                                       echo $a44=number_format($matching_earning['total6'],2);
                                    }else{
                                       echo"0";
                                    } 
                                     ?>
                                </td>
                             
                            </tr>

                              
                             <tr style="text-align:center;">
                                 <td>
                                  7
                                </td>
                                </td>
                                <td>
                                  Rank Achievement Bonus
                                <td>
                                <?php
                                    if($admincntwh['country']=='All'){
                                        $level_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5 from credit_debit where user_id In (select user_id from user_registration where $query1234)  and ttype='Rank Achievement Bonus' $query1"));
                                    }else{
                                        $level_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5 from credit_debit where user_id In (select user_id from user_registration where $query1234 and $countrywh)  and ttype='Rank Achievement Bonus' $query1"));
                                    }
                                 if ($level_earning['total5']>0) {
                                       echo $a66=number_format($level_earning['total5'],2);
                                    }else{
                                       echo"0";
                                    } 
                                     ?>
                                </td>
                             
                               
                            </tr>
                           
                              <tr style="text-align:center;">
                                 <td>
                                  8
                                </td>
                                <td>
                                 Global Pool Income
                                </td>
                                <td>
                                <?php      
                                if($admincntwh['country']=='All'){
                                        $level_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5 from credit_debit where user_id In (select user_id from user_registration where $query1234)  and ttype='Global Pool Income' $query1"));
                                    }else{
                                        $level_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5 from credit_debit where user_id In (select user_id from user_registration where $query1234 and $countrywh)  and ttype='Global Pool Income' $query1"));
                                    }
                                 if ($level_earning['total5']>0) {
                                       echo $a8=number_format($level_earning['total5'],2);
                                    }else{
                                       echo"0";
                                    } 
                                     ?>
                                </td>
                             
                               
                            </tr>
                    
                       <tr style="text-align:center;">
                                 <td>
                                  9
                                </td>
                                <td>
                                 Lifestyle Leadership Bonus
                                </td>
                                <td>
                                    <?php      
                                    if($admincntwh['country']=='All'){
                                        $level_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5 from credit_debit where user_id In (select user_id from user_registration where $query1234)  and ttype='Lifestyle Leadership Bonus' $query1"));
                                    }else{
                                        $level_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5 from credit_debit where user_id In (select user_id from user_registration where $query1234 and $countrywh)  and ttype='Lifestyle Leadership Bonus' $query1"));
                                    }
                                 if ($level_earning['total5']>0) {
                                       echo $a9=number_format($level_earning['total5'],2);
                                    }else{
                                       echo"0";
                                    } 
                                     ?>
                                </td>
                             
                               
                            </tr>
                            
                             <tr style="text-align:center;">
                                 <td>
                                 10
                                </td>
                                <td>
                                Global Leadership Bonus
                                </td>
                                <td>
                                <?php  
                                     if($admincntwh['country']=='All'){
                                        $level_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5 from credit_debit where user_id In (select user_id from user_registration where $query1234) and ttype='Global Leadership Bonus' $query1"));
                                    }else{
                                        $level_earning=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total5 from credit_debit where user_id In (select user_id from user_registration where $query1234) and ttype='Global Leadership Bonus' $query1"));
                                    }
                                 if ($level_earning['total5']>0) {
                                       echo $a10=number_format($level_earning['total5'],2);
                                    }else{
                                       echo"0";
                                    } 
                                     ?>
                                </td>
                             
                               
                            </tr>
                           
                            </tbody>
                            </table>
                             
                        <table align="center" >
                        <tr></tr>
                         <tr>
                              <td></td>
                              <td></td>
                              <td style="font-weight:bold;text-align:center;"><b><h3>Total Income = </h3></td>
                              <td><span><h3><?php echo $total = number_format($a22 + $a33 + $a113 + $a55 + $a77 + $a44 + $a66 + $a8 + $a9 + $a10,2); 
                              
                             // echo $total.'-'.$a11;
                             
                              $datasum =($total+$a113);
                             // print_r($a11);die;
                            //   print_r($datasum);die;
                              //echo $final_total= $total;
                              ?></h3></span></b></td>
                         </tr>

                      </table>
                            </div>
                        </section>

                    </div>
                </div>

</div>

            </div>
            <!--body wrapper end-->


            <!--footer section start-->
      
           <?php include("footer.php");?>
            <!--footer section end-->


        <!-- body content end-->
        </div>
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

<!--Data Table-->
<script src="js/jquery.dataTables.min.js"></script>
<script src="js/dataTables.tableTools.min.js"></script>
<script src="js/bootstrap-dataTable.js"></script>
<script src="js/dataTables.colVis.min.js"></script>
<script src="js/dataTables.responsive.min.js"></script>
<script src="js/dataTables.scroller.min.js"></script>
<link rel="stylesheet" type="text/css" href="css/jquery.dataTables.css" />
<!--data table init-->
<script src="js/data-table-init.js"></script>


<link rel="stylesheet" type="text/css" 
              href="css/jquery-ui-1.10.4.custom.css" />
<link rel="stylesheet" type="text/css" 
              href="css/jquery-ui-1.10.4.custom.min.css"/>
       
<!--common scripts for all pages-->
<script src="js/scripts.js"></script>
  
  <script type="text/javascript">
       $(document).ready(function(){
        $("#bdate").datepicker({
            changeMonth:true,
        changeYear:true
        });
  });
       </script>

       <script type="text/javascript">
       $(document).ready(function(){
        $("#bdate1").datepicker({
            changeMonth:true,
        changeYear:true
        });
  });
       </script>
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

</body>
</html>