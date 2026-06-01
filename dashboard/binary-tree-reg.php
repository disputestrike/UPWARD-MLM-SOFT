<?php include("includes/header.php");?>
<!DOCTYPE html>
<html>
    <head>
        <meta charset="utf-8" />
      <?php include("includes/tittle.php");?>
        <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
        <meta content="A fully featured admin theme which can be used to build CRM, CMS, etc." name="description" />
        <meta content="Coderthemes" name="author" />
        <meta http-equiv="X-UA-Compatible" content="IE=edge" />

        

        <!-- App css -->
       <link href="css/jquery.dataTables.min.css" rel="stylesheet" type="text/css"/>
        <link href="css/buttons.bootstrap.min.css" rel="stylesheet" type="text/css"/>
        <link href="css/fixedHeader.bootstrap.min.css" rel="stylesheet" type="text/css"/>
        <link href="css/responsive.bootstrap.min.css" rel="stylesheet" type="text/css"/>
        <link href="css/scroller.bootstrap.min.css" rel="stylesheet" type="text/css"/>
        <link href="css/dataTables.colVis.css" rel="stylesheet" type="text/css"/>
        <link href="css/dataTables.bootstrap.min.css" rel="stylesheet" type="text/css"/>
        <link href="css/fixedColumns.dataTables.min.css" rel="stylesheet" type="text/css"/>

        <!-- App css -->
        <link href="css/bootstrap.min.css" rel="stylesheet" type="text/css" />
        <link href="css/core.css" rel="stylesheet" type="text/css" />
        <link href="css/components.css" rel="stylesheet" type="text/css" />
        <link href="css/icons.css" rel="stylesheet" type="text/css" />
        <link href="css/pages.css" rel="stylesheet" type="text/css" />
        <link href="css/menu.css" rel="stylesheet" type="text/css" />
        <link href="css/responsive.css" rel="stylesheet" type="text/css" />

        <script src="js/modernizr.min.js"></script>

        <style type="text/css">
        .table td{
          padding:5px 10px !important;
        }
        .tree {
            margin: 30px auto;
            width: 1700px !important;
        }
        </style>

    </head>


    <body>

        <!-- Begin page -->
        <div id="wrapper">

            <!-- Top Bar Start -->
            <?php  include("includes/topbar.php"); ?>

            <!-- Top Bar End -->


            <!-- ========== Left Sidebar Start ========== -->
           <?php  include("includes/sidebar.php"); ?>
            <!-- Left Sidebar End -->
            <!-- Left Sidebar End -->

<?php
if(isset($_REQUEST['id']) && $_REQUEST['id']!='')
{
$userids=$_REQUEST['id'];
$stre="select * from user_registration where user_id='$userids' || username='$userids'";
$rese=mysqli_query($GLOBALS["___mysqli_ston"],  $stre);
$xe=mysqli_fetch_array($rese);
$userid=$xe['user_id'];
 $id=$idd;
}
else
{
  $userid=$userid;
  $id=$idd;
}
?>

<?php 
if(isset($_GET['id']))
{
  $userid=$_GET['id'];
}
else
{
  $userid=$userid;
}

$fz=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],  "select * from user_registration where user_id='$userid' or username='$userid'"));
$userid=$fz['user_id'];

function left_member_count($userid)
{
  $regf=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],  "select id from level_income_binary where income_id='$userid' and leg='left'"));
  return $regf;
}

function right_member_count($userid)
{
  $regf=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],  "select id from level_income_binary where income_id='$userid' and leg='right'"));
  return $regf;
}

function left_bv_count($userid)
{
  $regfs1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],  "select sum(pair) as total1 from manage_bv_history where income_id='$userid' and position='left' and description!='Carry Forward BV'"));
   if($regfs1['total1']!=0 || $regfs1['total1']!='') { return $regfs1['total1']; } else { return 0; }

}
function right_bv_count($userid)
{
  $regfs1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],  "select sum(pair) as total1 from manage_bv_history where income_id='$userid' and position='right' and description!='Carry Forward BV'"));
   if($regfs1['total1']!=0 || $regfs1['total1']!='') { return $regfs1['total1']; } else { return 0; }

}

function left_bv_count_today($userid)
{
  $regfs1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],  "select sum(pair) as total1 from manage_bv_history where income_id='$userid' and position='left' and description!='Carry Forward BV' and status=0 and date='".date('Y-m-d')."'"));
   if($regfs1['total1']!=0 || $regfs1['total1']!='') { return $regfs1['total1']; } else { return 0; }

}

function right_bv_count_today($userid)
{
  $regfs1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],  "select sum(pair) as total1 from manage_bv_history where income_id='$userid' and position='right' and description!='Carry Forward BV' and status=0 and date='".date('Y-m-d')."'"));
   if($regfs1['total1']!=0 || $regfs1['total1']!='') { return $regfs1['total1']; } else { return 0; }

}

function left_carry_count($userid)
{
  $regfs1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],  "select sum(pair) as total1 from manage_bv_history where income_id='$userid' and position='left' and description='Carry Forward BV' and status=0"));
   if($regfs1['total1']!=0 || $regfs1['total1']!='') { return $regfs1['total1']; } else { return 0; }

}

function right_carry_count($userid)
{
  $regfs1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],  "select sum(pair) as total1 from manage_bv_history where income_id='$userid' and position='right' and description='Carry Forward BV' and status=0"));
   if($regfs1['total1']!=0 || $regfs1['total1']!='') { return $regfs1['total1']; } else { return 0; }

}

?>  

            <!-- ============================================================== -->
            <!-- Start right Content here -->
            <!-- ============================================================== -->
                 <div class="content-page">
                <!-- Start content -->
                <div class="content">
                    <div class="container">

                        <br/>
                        <!-- end row -->

                      <div class="row">
                            <div class="col-sm-12">
                                <div class="card-box table-responsive">

                                    <h4 class="m-t-0"><b>Registration</b></h4>
<br/>
                                  <br />

 <?php
if($userid!=$idd)
{
$nums=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],  "select * from level_income_binary where down_id='$userid' and income_id='".$idd."'"));
}
else
{
    $nums=1;
}
if($nums==0)
{
    echo "<h3>"."Sorry this user not come under your downline"."</h3>";
}
else
{
?>    

                                    <div class="tree"><ul>
<li>
<?php if($fz['user_id']!='') { ?>
<a href="binary-tree.php?id=<?php echo $fz['user_id'];?>">
<?php } 
else
{
?>
<a href="#">
<?php    
}
?>

<img src="images/member.png" width="30" alt="" /><br />
<?php echo $fz['username'];?><br/>
<?php echo $fz['registration_date'];?> <br/>
<?php if($fz['user_plan']=='1')
                                            {
                                              echo "Bronze";
                                            }
                                            else if($fz['user_plan']=='2')
                                            {
                                              echo "Silver";
                                            }
                                            else if($fz['user_plan']=='3')
                                            {
                                              echo "Gold";
                                            }
                                            else if($fz['user_plan']=='4')
                                            {
                                              echo "Diamond";
                                            }
                                            else
                                            {
                                                echo "Open Position";
                                            }

                                            ?>

<table class="table table-bordered" style="margin: 10px -10px -6px -10px;">
  <tr>
    <td class="text-right"><?php echo left_member_count($fz['user_id']); ?></td>
    <td>Downline</td>
    <td class="text-left"><?php echo right_member_count($fz['user_id']); ?></td>
  </tr>

  <tr>
    <td class="text-right"><?php echo left_bv_count($fz['user_id']); ?></td>
    <td>All</td>
    <td class="text-left"><?php echo right_bv_count($fz['user_id']); ?></td>
  </tr>

  <tr>
    <td class="text-right"><?php echo left_carry_count($fz['user_id']); ?></td>
    <td>Balance</td>
    <td class="text-left"><?php echo right_carry_count($fz['user_id']); ?></td>
  </tr>

  <tr>
    <td class="text-right"><?php echo left_bv_count_today($fz['user_id']); ?></td>
    <td>Today</td>
    <td class="text-left"><?php echo right_bv_count_today($fz['user_id']); ?></td>
  </tr>

</table>

</a>
<ul>
<?php
$id=$_GET['id'];
$table='user_registration';
/*first level two user start here */
$fetch1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],  "select * from $table where nom_id='$userid' and binary_pos='left' limit 1"));
$info1=$fetch1['user_id'];
$user1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],  "select * from user_registration where user_id='$info1'"));
$fetch8=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],  "select * from $table where nom_id='$userid' and binary_pos='right' limit 1"));
$info8=$fetch8['user_id'];
$user8=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],  "select * from user_registration where user_id='$info8'"));
/*first level two user end here */
  
/*second level four user start here */
$fetch2=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],  "select * from $table where nom_id='$info1' and binary_pos='left' limit 1"));
$info2=$fetch2['user_id'];
$user2=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],  "select * from user_registration where user_id='$info2'"));

$fetch5=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],  "select * from $table where nom_id='$info1' and binary_pos='right' limit 1"));
$info5=$fetch5['user_id'];
$user5=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],  "select * from user_registration where user_id='$info5'"));

$fetch9=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],  "select * from $table where nom_id='$info8' and binary_pos='left' limit 1"));
$info9=$fetch9['user_id'];
$user9=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],  "select * from user_registration where user_id='$info9'"));
  
$fetch12=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],  "select * from $table where nom_id='$info8' and binary_pos='right' limit 1"));
$info12=$fetch12['user_id'];
$user12=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],  "select * from user_registration where user_id='$info12'"));
  
/*second level four user ends here */
  
/*third level eight user starts here */
  
$fetch3=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],  "select user_id,username,registration_date,user_rank_name from $table where nom_id='$info2' and binary_pos='left' limit 1"));
$info3=$fetch3['user_id'];
$user3=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],  "select user_id,username,registration_date,user_rank_name from user_registration where user_id='$info3'"));

$fetch4=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],  "select user_id,username,registration_date,user_rank_name from $table where nom_id='$info2' and binary_pos='right' limit 1"));
$info4=$fetch4['user_id'];
$user4=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],  "select user_id,username,registration_date,user_rank_name from user_registration where user_id='$info4'"));
 
$fetch6=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],  "select user_id,username,registration_date,user_rank_name from $table where nom_id='$info5' and binary_pos='left' limit 1"));
$info6=$fetch6['user_id'];
$user6=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],  "select user_id,username,registration_date,user_rank_name from user_registration where user_id='$info6'"));
  
$fetch7=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],  "select user_id,username,registration_date,user_rank_name from $table where nom_id='$info5' and binary_pos='right' limit 1"));
$info7=$fetch7['user_id'];
$user7=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],  "select user_id,username,registration_date,user_rank_name from user_registration where user_id='$info7'"));

$fetch10=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],  "select user_id,username,registration_date,user_rank_name from $table where nom_id='$info9' and binary_pos='left' limit 1"));
$info10=$fetch10['user_id'];
$user10=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],  "select user_id,username,registration_date,user_rank_name from user_registration where user_id='$info10'"));
  
$fetch11=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],  "select user_id,username,registration_date,user_rank_name from $table where nom_id='$info9' and binary_pos='right' limit 1"));
$info11=$fetch11['user_id'];
$user11=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],  "select user_id,username,registration_date,user_rank_name from user_registration where user_id='$info11'"));
  
$fetch13=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],  "select user_id,username,registration_date,user_rank_name from $table where nom_id='$info12' and binary_pos='left' limit 1"));
$info13=$fetch13['user_id'];
$user13=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],  "select user_id,username,registration_date,user_rank_name from user_registration where user_id='$info13'"));
  
$fetch14=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],  "select user_id,username,registration_date,user_rank_name from $table where nom_id='$info12' and binary_pos='right' limit 1"));
$info14=$fetch14['user_id'];
$user14=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],  "select user_id,username,registration_date,user_rank_name from user_registration where user_id='$info14'"));
  
/*third level eight user ends here */
?>

<li>
<?php if($user1['user_id']!='') { ?>
<a href="binary-tree.php?id=<?php echo $user1['user_id'];?>">
<?php } 
else
{
?>
<a <?php if($userid !='' && $user1['user_id']==''){ ?> href="register.php?pl_id=<?=$userid;?>&sponsor_id=<?=$id;?>&binary_pos=left" target="_blank" <?php } else { ?> href="binary-tree.php?id=<?=$user1['user_id'];?>" <?php } ?>>
<?php    
}
?>
<img src="images/member.png" width="30" alt="" /><br />
<?php echo $user1['username'];?><br/>
<?php echo $user1['registration_date'];?> <br/>
<?php if($user1['user_plan']=='1')
                                            {
                                              echo "Bronze";
                                            }
                                            else if($user1['user_plan']=='2')
                                            {
                                              echo "Silver";
                                            }
                                            else if($user1['user_plan']=='3')
                                            {
                                              echo "Gold";
                                            }
                                            else if($user1['user_plan']=='4')
                                            {
                                              echo "Diamond";
                                            }
                                            else
                                            {
                                                echo "Open Position";
                                            }

                                            ?>


<table class="table table-bordered" style="margin: 10px -10px -6px -10px;">
  <tr>
    <td class="text-right"><?php echo left_member_count($user1['user_id']); ?></td>
    <td>Downline</td>
    <td class="text-left"><?php echo right_member_count($user1['user_id']); ?></td>
  </tr>

  <tr>
    <td class="text-right"><?php echo left_bv_count($user1['user_id']); ?></td>
    <td>All</td>
    <td class="text-left"><?php echo right_bv_count($user1['user_id']); ?></td>
  </tr>

  <tr>
    <td class="text-right"><?php echo left_carry_count($user1['user_id']); ?></td>
    <td>Balance</td>
    <td class="text-left"><?php echo right_carry_count($user1['user_id']); ?></td>
  </tr>

  <tr>
    <td class="text-right"><?php echo left_bv_count_today($user1['user_id']); ?></td>
    <td>Today</td>
    <td class="text-left"><?php echo right_bv_count_today($user1['user_id']); ?></td>
  </tr>

</table>


<span><img class="callout" src="images/callout.gif" />
<!--<div class="flyout">
<p>Hi</p>
</div>
</span> --></a>
<ul>
<li>
<?php if($user2['user_id']!='') { ?>
<a href="binary-tree.php?id=<?php echo $user2['user_id'];?>">
<?php } 
else
{
?>
<a <?php if($info1 !='' && $user2['user_id']==''){ ?> href="register.php?pl_id=<?=$info1;?>&sponsor_id=<?=$id;?>&binary_pos=left"  target="_blank" <?php } else { ?> href="binary-tree.php?id=<?=$user2['user_id']?>" <?php } ?>>
<?php    
}
?>
<img src="images/member.png" width="30" alt="" /><br />
<?php echo $user2['username'];?><br/>
<?php echo $user2['registration_date'];?> <br/>
<?php if($user2['user_plan']=='1')
                                            {
                                              echo "Bronze";
                                            }
                                            else if($user2['user_plan']=='2')
                                            {
                                              echo "Silver";
                                            }
                                            else if($user2['user_plan']=='3')
                                            {
                                              echo "Gold";
                                            }
                                            else if($user2['user_plan']=='4')
                                            {
                                              echo "Diamond";
                                            }
                                            else
                                            {
                                                echo "Open Position";
                                            }

                                            ?>


<table class="table table-bordered" style="margin: 10px -10px -6px -10px;">
  <tr>
    <td class="text-right"><?php echo left_member_count($user2['user_id']); ?></td>
    <td>Downline</td>
    <td class="text-left"><?php echo right_member_count($user2['user_id']); ?></td>
  </tr>

  <tr>
    <td class="text-right"><?php echo left_bv_count($user2['user_id']); ?></td>
    <td>All</td>
    <td class="text-left"><?php echo right_bv_count($user2['user_id']); ?></td>
  </tr>

  <tr>
    <td class="text-right"><?php echo left_carry_count($user2['user_id']); ?></td>
    <td>Balance</td>
    <td class="text-left"><?php echo right_carry_count($user2['user_id']); ?></td>
  </tr>

  <tr>
    <td class="text-right"><?php echo left_bv_count_today($user2['user_id']); ?></td>
    <td>Today</td>
    <td class="text-left"><?php echo right_bv_count_today($user2['user_id']); ?></td>
  </tr>

</table>


 </a>
<ul>
                                                                    <li>
                                                                      <?php if($user3['user_id']!='') { ?>
<a href="binary-tree.php?id=<?php echo $user3['user_id'];?>">
<?php } 
else
{
?>
<a <?php if($info2 !='' && $user3['user_id']==''){ ?> href="register.php?pl_id=<?=$info2;?>&sponsor_id=<?=$id;?>&binary_pos=left"  target="_blank" <?php } else { ?> href="binary-tree.php?id=<?=$user3['user_id']?>" <?php } ?>>
<?php    
}
?>
                                                                        <img src="images/member.png" width="30" alt="" /><br />
                                                                       <?php echo $user3['username'];?><br/>
<?php echo $user3['registration_date'];?> <br/>
<?php if($user3['user_plan']=='1')
                                            {
                                              echo "Bronze";
                                            }
                                            else if($user3['user_plan']=='2')
                                            {
                                              echo "Silver";
                                            }
                                            else if($user3['user_plan']=='3')
                                            {
                                              echo "Gold";
                                            }
                                            else if($user3['user_plan']=='4')
                                            {
                                              echo "Diamond";
                                            }
                                            else
                                            {
                                                echo "Open Position";
                                            }

                                            ?>


<table class="table table-bordered" style="margin: 10px -10px -6px -10px;">
  <tr>
    <td class="text-right"><?php echo left_member_count($user3['user_id']); ?></td>
    <td>Downline</td>
    <td class="text-left"><?php echo right_member_count($user3['user_id']); ?></td>
  </tr>

  <tr>
    <td class="text-right"><?php echo left_bv_count($user3['user_id']); ?></td>
    <td>All</td>
    <td class="text-left"><?php echo right_bv_count($user3['user_id']); ?></td>
  </tr>

  <tr>
    <td class="text-right"><?php echo left_carry_count($user3['user_id']); ?></td>
    <td>Balance</td>
    <td class="text-left"><?php echo right_carry_count($user3['user_id']); ?></td>
  </tr>

  <tr>
    <td class="text-right"><?php echo left_bv_count_today($user3['user_id']); ?></td>
    <td>Today</td>
    <td class="text-left"><?php echo right_bv_count_today($user3['user_id']); ?></td>
  </tr>

</table>


 </a>
                                                                    </li>
                                                                    <li>
                                                                        <?php if($user4['user_id']!='') { ?>
<a href="binary-tree.php?id=<?php echo $user4['user_id'];?>">
<?php } 
else
{
?>
<a <?php if($info2 !='' && $user4['user_id']==''){ ?> href="register.php?pl_id=<?=$info2;?>&sponsor_id=<?=$id;?>&binary_pos=right"  target="_blank" <?php } else { ?> href="binary-tree.php?id=<?=$user4['user_id']?>" <?php } ?>>
<?php    
}
?>

<img src="images/member.png" width="30" alt="" /><br />
<?php echo $user4['username'];?><br/>
<?php echo $user4['registration_date'];?> <br/>
<?php if($user4['user_plan']=='1')
                                            {
                                              echo "Bronze";
                                            }
                                            else if($user4['user_plan']=='2')
                                            {
                                              echo "Silver";
                                            }
                                            else if($user4['user_plan']=='3')
                                            {
                                              echo "Gold";
                                            }
                                            else if($user4['user_plan']=='4')
                                            {
                                              echo "Diamond";
                                            }
                                            else
                                            {
                                                echo "Open Position";
                                            }

                                            ?>


<table class="table table-bordered" style="margin: 10px -10px -6px -10px;">
  <tr>
    <td class="text-right"><?php echo left_member_count($user4['user_id']); ?></td>
    <td>Downline</td>
    <td class="text-left"><?php echo right_member_count($user4['user_id']); ?></td>
  </tr>

  <tr>
    <td class="text-right"><?php echo left_bv_count($user4['user_id']); ?></td>
    <td>All</td>
    <td class="text-left"><?php echo right_bv_count($user4['user_id']); ?></td>
  </tr>

  <tr>
    <td class="text-right"><?php echo left_carry_count($user4['user_id']); ?></td>
    <td>Balance</td>
    <td class="text-left"><?php echo right_carry_count($user4['user_id']); ?></td>
  </tr>

  <tr>
    <td class="text-right"><?php echo left_bv_count_today($user4['user_id']); ?></td>
    <td>Today</td>
    <td class="text-left"><?php echo right_bv_count_today($user4['user_id']); ?></td>
  </tr>

</table>


 </a>
                                                                    </li>
                                                                </ul>
                                                            </li>
                                                            <li>
                                                               <?php if($user5['user_id']!='') { ?>
<a href="binary-tree.php?id=<?php echo $user5['user_id'];?>">
<?php } 
else
{
?>
<a <?php if($info1 !='' && $user5['user_id']==''){ ?> href="register.php?pl_id=<?=$info1;?>&sponsor_id=<?=$id;?>&binary_pos=right"  target="_blank" <?php } else { ?> href="binary-tree.php?id=<?=$user5['user_id']?>" <?php } ?>>
<?php    
}
?>
                                                                <img src="images/member.png" width="30" alt="" /><br />
                                                                <?php echo $user5['username'];?><br/>
<?php echo $user5['registration_date'];?> <br/>
<?php if($user5['user_plan']=='1')
                                            {
                                              echo "Bronze";
                                            }
                                            else if($user5['user_plan']=='2')
                                            {
                                              echo "Silver";
                                            }
                                            else if($user5['user_plan']=='3')
                                            {
                                              echo "Gold";
                                            }
                                            else if($user5['user_plan']=='4')
                                            {
                                              echo "Diamond";
                                            }
                                            else
                                            {
                                                echo "Open Position";
                                            }

                                            ?>


<table class="table table-bordered" style="margin: 10px -10px -6px -10px;">
  <tr>
    <td class="text-right"><?php echo left_member_count($user5['user_id']); ?></td>
    <td>Downline</td>
    <td class="text-left"><?php echo right_member_count($user5['user_id']); ?></td>
  </tr>

  <tr>
    <td class="text-right"><?php echo left_bv_count($user5['user_id']); ?></td>
    <td>All</td>
    <td class="text-left"><?php echo right_bv_count($user5['user_id']); ?></td>
  </tr>

  <tr>
    <td class="text-right"><?php echo left_carry_count($user5['user_id']); ?></td>
    <td>Balance</td>
    <td class="text-left"><?php echo right_carry_count($user5['user_id']); ?></td>
  </tr>

  <tr>
    <td class="text-right"><?php echo left_bv_count_today($user5['user_id']); ?></td>
    <td>Today</td>
    <td class="text-left"><?php echo right_bv_count_today($user5['user_id']); ?></td>
  </tr>

</table>



 </a>
                                                                <ul>
                                                                    <li>
                                                                        <?php if($user6['user_id']!='') { ?>
<a href="binary-tree.php?id=<?php echo $user6['user_id'];?>">
<?php } 
else
{
?>
<a <?php if($info5 !='' && $user6['user_id']==''){ ?> href="register.php?pl_id=<?=$info5;?>&sponsor_id=<?=$id;?>&binary_pos=left"  target="_blank" <?php } else { ?> href="binary-tree.php?id=<?=$user6['user_id']?>" <?php } ?>>
<?php    
}
?>
                                                                        <img src="images/member.png" width="30" alt="" /><br />
                                                                       <?php echo $user6['username'];?><br/>
<?php echo $user6['registration_date'];?> <br/>
<?php if($user6['user_plan']=='1')
                                            {
                                              echo "Bronze";
                                            }
                                            else if($user6['user_plan']=='2')
                                            {
                                              echo "Silver";
                                            }
                                            else if($user6['user_plan']=='3')
                                            {
                                              echo "Gold";
                                            }
                                            else if($user6['user_plan']=='4')
                                            {
                                              echo "Diamond";
                                            }
                                            else
                                            {
                                                echo "Open Position";
                                            }

                                            ?>


<table class="table table-bordered" style="margin: 10px -10px -6px -10px;">
  <tr>
    <td class="text-right"><?php echo left_member_count($user6['user_id']); ?></td>
    <td>Downline</td>
    <td class="text-left"><?php echo right_member_count($user6['user_id']); ?></td>
  </tr>

  <tr>
    <td class="text-right"><?php echo left_bv_count($user6['user_id']); ?></td>
    <td>All</td>
    <td class="text-left"><?php echo right_bv_count($user6['user_id']); ?></td>
  </tr>

  <tr>
    <td class="text-right"><?php echo left_carry_count($user6['user_id']); ?></td>
    <td>Balance</td>
    <td class="text-left"><?php echo right_carry_count($user6['user_id']); ?></td>
  </tr>

  <tr>
    <td class="text-right"><?php echo left_bv_count_today($user6['user_id']); ?></td>
    <td>Today</td>
    <td class="text-left"><?php echo right_bv_count_today($user6['user_id']); ?></td>
  </tr>

</table>


 </a>
                                                                    </li>
                                                                    <li>
                                                                        <?php if($user7['user_id']!='') { ?>
<a href="binary-tree.php?id=<?php echo $user7['user_id'];?>">
<?php } 
else
{
?>
<a <?php if($info5 !='' && $user7['user_id']==''){ ?> href="register.php?pl_id=<?=$info5;?>&sponsor_id=<?=$id;?>&binary_pos=right"  target="_blank" <?php } else { ?> href="binary-tree.php?id=<?=$user7['user_id']?>" <?php } ?>>
<?php    
}
?>
                                                                        <img src="images/member.png" width="30" alt="" /><br />
                                                                        <?php echo $user7['username'];?><br/>
<?php echo $user7['registration_date'];?> <br/>
<?php if($user7['user_plan']=='1')
                                            {
                                              echo "Bronze";
                                            }
                                            else if($user7['user_plan']=='2')
                                            {
                                              echo "Silver";
                                            }
                                            else if($user7['user_plan']=='3')
                                            {
                                              echo "Gold";
                                            }
                                            else if($user7['user_plan']=='4')
                                            {
                                              echo "Diamond";
                                            }
                                            else
                                            {
                                                echo "Open Position";
                                            }

                                            ?>


<table class="table table-bordered" style="margin: 10px -10px -6px -10px;">
  <tr>
    <td class="text-right"><?php echo left_member_count($user7['user_id']); ?></td>
    <td>Downline</td>
    <td class="text-left"><?php echo right_member_count($user7['user_id']); ?></td>
  </tr>

  <tr>
    <td class="text-right"><?php echo left_bv_count($user7['user_id']); ?></td>
    <td>All</td>
    <td class="text-left"><?php echo right_bv_count($user7['user_id']); ?></td>
  </tr>

  <tr>
    <td class="text-right"><?php echo left_carry_count($user7['user_id']); ?></td>
    <td>Balance</td>
    <td class="text-left"><?php echo right_carry_count($user7['user_id']); ?></td>
  </tr>

  <tr>
    <td class="text-right"><?php echo left_bv_count_today($user7['user_id']); ?></td>
    <td>Today</td>
    <td class="text-left"><?php echo right_bv_count_today($user7['user_id']); ?></td>
  </tr>

</table>



 </a>
                                                                    </li>
                                                                </ul>
                                                            </li>
                                                        </ul>
                                                    </li>

                                                    <li>
                                                        <?php if($user8['user_id']!='') { ?>
<a href="binary-tree.php?id=<?php echo $user8['user_id'];?>">
<?php } 
else
{
?>
<a <?php if($userid !='' && $user8['user_id']==''){ ?> href="register.php?pl_id=<?=$userid;?>&sponsor_id=<?=$id;?>&binary_pos=right" target="_blank"  <?php } else { ?>  href="binary-tree.php?id=<?=$user8['user_id']?>" <?php } ?>>
<?php    
}
?>
                                                        <img src="images/member.png" width="30" alt="" /><br />
                                                       <?php echo $user8['username'];?><br/>
<?php echo $user8['registration_date'];?> <br/>
<?php if($user8['user_plan']=='1')
                                            {
                                              echo "Bronze";
                                            }
                                            else if($user8['user_plan']=='2')
                                            {
                                              echo "Silver";
                                            }
                                            else if($user8['user_plan']=='3')
                                            {
                                              echo "Gold";
                                            }
                                            else if($user8['user_plan']=='4')
                                            {
                                              echo "Diamond";
                                            }
                                            else
                                            {
                                                echo "Open Position";
                                            }

                                            ?>


<table class="table table-bordered" style="margin: 10px -10px -6px -10px;">
  <tr>
    <td class="text-right"><?php echo left_member_count($user8['user_id']); ?></td>
    <td>Downline</td>
    <td class="text-left"><?php echo right_member_count($user8['user_id']); ?></td>
  </tr>

  <tr>
    <td class="text-right"><?php echo left_bv_count($user8['user_id']); ?></td>
    <td>All</td>
    <td class="text-left"><?php echo right_bv_count($user8['user_id']); ?></td>
  </tr>

  <tr>
    <td class="text-right"><?php echo left_carry_count($user8['user_id']); ?></td>
    <td>Balance</td>
    <td class="text-left"><?php echo right_carry_count($user8['user_id']); ?></td>
  </tr>

  <tr>
    <td class="text-right"><?php echo left_bv_count_today($user8['user_id']); ?></td>
    <td>Today</td>
    <td class="text-left"><?php echo right_bv_count_today($user8['user_id']); ?></td>
  </tr>

</table>


 </a>
                                                        <ul>
                                                            <li>
                                                             <?php if($user9['user_id']!='') { ?>
<a href="binary-tree.php?id=<?php echo $user9['user_id'];?>">
<?php } 
else
{
?>
<a <?php if($info8 !='' && $user9['user_id']==''){ ?> href="register.php?pl_id=<?=$info8;?>&sponsor_id=<?=$id;?>&binary_pos=left" target="_blank"  <?php } else { ?> href="binary-tree.php?id=<?=$user9['user_id']?>" <?php } ?>>
<?php    
}
?>
                                                                <img src="images/member.png" width="30" alt="" /><br />
                                                               <?php echo $user9['username'];?><br/>
<?php echo $user9['registration_date'];?> <br/>
<?php if($user9['user_plan']=='1')
                                            {
                                              echo "Bronze";
                                            }
                                            else if($user9['user_plan']=='2')
                                            {
                                              echo "Silver";
                                            }
                                            else if($user9['user_plan']=='3')
                                            {
                                              echo "Gold";
                                            }
                                            else if($user9['user_plan']=='4')
                                            {
                                              echo "Diamond";
                                            }
                                            else
                                            {
                                                echo "Open Position";
                                            }

                                            ?>


<table class="table table-bordered" style="margin: 10px -10px -6px -10px;">
  <tr>
    <td class="text-right"><?php echo left_member_count($user9['user_id']); ?></td>
    <td>Downline</td>
    <td class="text-left"><?php echo right_member_count($user9['user_id']); ?></td>
  </tr>

  <tr>
    <td class="text-right"><?php echo left_bv_count($user9['user_id']); ?></td>
    <td>All</td>
    <td class="text-left"><?php echo right_bv_count($user9['user_id']); ?></td>
  </tr>

  <tr>
    <td class="text-right"><?php echo left_carry_count($user9['user_id']); ?></td>
    <td>Balance</td>
    <td class="text-left"><?php echo right_carry_count($user9['user_id']); ?></td>
  </tr>

  <tr>
    <td class="text-right"><?php echo left_bv_count_today($user9['user_id']); ?></td>
    <td>Today</td>
    <td class="text-left"><?php echo right_bv_count_today($user9['user_id']); ?></td>
  </tr>

</table>


 </a>
                                                                <ul>
                                                                    <li>
                                                                     <?php if($user10['user_id']!='') { ?>
<a href="binary-tree.php?id=<?php echo $user10['user_id'];?>">
<?php } 
else
{
?>
<a <?php if($info9 !='' && $user10['user_id']==''){ ?> href="register.php?pl_id=<?=$info9;?>&sponsor_id=<?=$id;?>&binary_pos=left"  target="_blank" <?php } else { ?>  href="binary-tree.php?id=<?=$user10['user_id']?>" <?php } ?>>
<?php    
}
?>
                                                                        <img src="images/member.png" width="30" alt="" /><br />
                                                                        <?php echo $user10['username'];?><br/>
<?php echo $user10['registration_date'];?> <br/>
<?php if($user10['user_plan']=='1')
                                            {
                                              echo "Bronze";
                                            }
                                            else if($user10['user_plan']=='2')
                                            {
                                              echo "Silver";
                                            }
                                            else if($user10['user_plan']=='3')
                                            {
                                              echo "Gold";
                                            }
                                            else if($user10['user_plan']=='4')
                                            {
                                              echo "Diamond";
                                            }
                                            else
                                            {
                                                echo "Open Position";
                                            }

                                            ?>


<table class="table table-bordered" style="margin: 10px -10px -6px -10px;">
  <tr>
    <td class="text-right"><?php echo left_member_count($user10['user_id']); ?></td>
    <td>Downline</td>
    <td class="text-left"><?php echo right_member_count($user10['user_id']); ?></td>
  </tr>

  <tr>
    <td class="text-right"><?php echo left_bv_count($user10['user_id']); ?></td>
    <td>All</td>
    <td class="text-left"><?php echo right_bv_count($user10['user_id']); ?></td>
  </tr>

  <tr>
    <td class="text-right"><?php echo left_carry_count($user10['user_id']); ?></td>
    <td>Balance</td>
    <td class="text-left"><?php echo right_carry_count($user10['user_id']); ?></td>
  </tr>

  <tr>
    <td class="text-right"><?php echo left_bv_count_today($user10['user_id']); ?></td>
    <td>Today</td>
    <td class="text-left"><?php echo right_bv_count_today($user10['user_id']); ?></td>
  </tr>

</table>


 </a>
                                                                    </li>
                                                                    <li>
                                                                        <?php if($user11['user_id']!='') { ?>
<a href="binary-tree.php?id=<?php echo $user11['user_id'];?>">
<?php } 
else
{
?>
<a <?php if($info9 !='' && $user11['user_id']==''){ ?> href="register.php?pl_id=<?=$info9;?>&sponsor_id=<?=$id;?>&binary_pos=right" target="_blank"  <?php } else { ?>  href="binary-tree.php?id=<?=$user11['user_id']?>" <?php } ?>>
<?php    
}
?><img src="images/member.png" width="30" alt="" /><br />
<?php echo $user11['username'];?><br/>
<?php echo $user11['registration_date'];?> <br/>
<?php if($user11['user_plan']=='1')
                                            {
                                              echo "Bronze";
                                            }
                                            else if($user11['user_plan']=='2')
                                            {
                                              echo "Silver";
                                            }
                                            else if($user11['user_plan']=='3')
                                            {
                                              echo "Gold";
                                            }
                                            else if($user11['user_plan']=='4')
                                            {
                                              echo "Diamond";
                                            }
                                            else
                                            {
                                                echo "Open Position";
                                            }

                                            ?>


<table class="table table-bordered" style="margin: 10px -10px -6px -10px;">
  <tr>
    <td class="text-right"><?php echo left_member_count($user11['user_id']); ?></td>
    <td>Downline</td>
    <td class="text-left"><?php echo right_member_count($user11['user_id']); ?></td>
  </tr>

  <tr>
    <td class="text-right"><?php echo left_bv_count($user11['user_id']); ?></td>
    <td>All</td>
    <td class="text-left"><?php echo right_bv_count($user11['user_id']); ?></td>
  </tr>

  <tr>
    <td class="text-right"><?php echo left_carry_count($user11['user_id']); ?></td>
    <td>Balance</td>
    <td class="text-left"><?php echo right_carry_count($user11['user_id']); ?></td>
  </tr>

  <tr>
    <td class="text-right"><?php echo left_bv_count_today($user11['user_id']); ?></td>
    <td>Today</td>
    <td class="text-left"><?php echo right_bv_count_today($user11['user_id']); ?></td>
  </tr>

</table>


</a>
                                                                    </li>
                                                                </ul>
                                                            </li>
                                                            <li>
                                                              <?php if($user12['user_id']!='') { ?>
<a href="binary-tree.php?id=<?php echo $user12['user_id'];?>">
<?php } 
else
{
?>
<a <?php if($info8 !='' && $user12['user_id']==''){ ?> href="register.php?pl_id=<?=$info8;?>&sponsor_id=<?=$id;?>&binary_pos=right"  target="_blank" <?php } else { ?>  href="binary-tree.php?id=<?=$user12['user_id']?>" <?php } ?>>
<?php    
}
?><img src="images/member.png" width="30" alt="" /><br />
<?php echo $user12['username'];?><br/>
<?php echo $user12['registration_date'];?> <br/>
<?php if($user12['user_plan']=='1')
                                            {
                                              echo "Bronze";
                                            }
                                            else if($user12['user_plan']=='2')
                                            {
                                              echo "Silver";
                                            }
                                            else if($user12['user_plan']=='3')
                                            {
                                              echo "Gold";
                                            }
                                            else if($user12['user_plan']=='4')
                                            {
                                              echo "Diamond";
                                            }
                                            else
                                            {
                                                echo "Open Position";
                                            }

                                            ?>


<table class="table table-bordered" style="margin: 10px -10px -6px -10px;">
  <tr>
    <td class="text-right"><?php echo left_member_count($user12['user_id']); ?></td>
    <td>Downline</td>
    <td class="text-left"><?php echo right_member_count($user12['user_id']); ?></td>
  </tr>

  <tr>
    <td class="text-right"><?php echo left_bv_count($user12['user_id']); ?></td>
    <td>All</td>
    <td class="text-left"><?php echo right_bv_count($user12['user_id']); ?></td>
  </tr>

  <tr>
    <td class="text-right"><?php echo left_carry_count($user12['user_id']); ?></td>
    <td>Balance</td>
    <td class="text-left"><?php echo right_carry_count($user12['user_id']); ?></td>
  </tr>

  <tr>
    <td class="text-right"><?php echo left_bv_count_today($user12['user_id']); ?></td>
    <td>Today</td>
    <td class="text-left"><?php echo right_bv_count_today($user12['user_id']); ?></td>
  </tr>

</table>


 </a>
                                                                <ul>
                                                                    <li>
                                                                      <?php if($user13['user_id']!='') { ?>
<a href="binary-tree.php?id=<?php echo $user13['user_id'];?>">
<?php } 
else
{
?>
<a <?php if($info12 !='' && $user13['user_id']==''){ ?> href="register.php?pl_id=<?=$info12;?>&sponsor_id=<?=$id;?>&binary_pos=left"  target="_blank" <?php } else { ?> href="binary-tree.php?id=<?=$user13['user_id']?>" <?php } ?> class="tooltip1">
<?php    
}
?><img src="images/member.png" width="30" alt="" /><br />
<?php echo $user13['username'];?><br/>
<?php echo $user13['registration_date'];?> <br/>
<?php if($user13['user_plan']=='1')
                                            {
                                              echo "Bronze";
                                            }
                                            else if($user13['user_plan']=='2')
                                            {
                                              echo "Silver";
                                            }
                                            else if($user13['user_plan']=='3')
                                            {
                                              echo "Gold";
                                            }
                                            else if($user13['user_plan']=='4')
                                            {
                                              echo "Diamond";
                                            }
                                            else
                                            {
                                                echo "Open Position";
                                            }

                                            ?>


<table class="table table-bordered" style="margin: 10px -10px -6px -10px;">
  <tr>
    <td class="text-right"><?php echo left_member_count($user13['user_id']); ?></td>
    <td>Downline</td>
    <td class="text-left"><?php echo right_member_count($user13['user_id']); ?></td>
  </tr>

  <tr>
    <td class="text-right"><?php echo left_bv_count($user13['user_id']); ?></td>
    <td>All</td>
    <td class="text-left"><?php echo right_bv_count($user13['user_id']); ?></td>
  </tr>

  <tr>
    <td class="text-right"><?php echo left_carry_count($user13['user_id']); ?></td>
    <td>Balance</td>
    <td class="text-left"><?php echo right_carry_count($user13['user_id']); ?></td>
  </tr>

  <tr>
    <td class="text-right"><?php echo left_bv_count_today($user13['user_id']); ?></td>
    <td>Today</td>
    <td class="text-left"><?php echo right_bv_count_today($user13['user_id']); ?></td>
  </tr>

</table>


 </a>
                                                                    </li>
                                                                    <li>
                                                                        <?php if($user14['user_id']!='') { ?>
<a href="binary-tree.php?id=<?php echo $user14['user_id'];?>">
<?php } 
else
{
?>
<a <?php if($info12 !='' && $user14['user_id']==''){ ?> href="register.php?pl_id=<?=$info12;?>&sponsor_id=<?=$id;?>&binary_pos=right" target="_blank"  <?php } else { ?>  href="binary-tree.php?id=<?=$user14['user_id']?>" <?php } ?>>
<?php    
}
?><img src="images/member.png" width="30" alt="" /><br />
<?php echo $user14['username'];?><br/>
<?php echo $user14['registration_date'];?> <br/>
<?php if($user14['user_plan']=='1')
                                            {
                                              echo "Bronze";
                                            }
                                            else if($user14['user_plan']=='2')
                                            {
                                              echo "Silver";
                                            }
                                            else if($user14['user_plan']=='3')
                                            {
                                              echo "Gold";
                                            }
                                            else if($user14['user_plan']=='4')
                                            {
                                              echo "Diamond";
                                            }
                                            else
                                            {
                                                echo "Open Position";
                                            }

                                            ?>



<table class="table table-bordered" style="margin: 10px -10px -6px -10px;">
  <tr>
    <td class="text-right"><?php echo left_member_count($user14['user_id']); ?></td>
    <td>Downline</td>
    <td class="text-left"><?php echo right_member_count($user14['user_id']); ?></td>
  </tr>

  <tr>
    <td class="text-right"><?php echo left_bv_count($user14['user_id']); ?></td>
    <td>All</td>
    <td class="text-left"><?php echo right_bv_count($user14['user_id']); ?></td>
  </tr>

  <tr>
    <td class="text-right"><?php echo left_carry_count($user14['user_id']); ?></td>
    <td>Balance</td>
    <td class="text-left"><?php echo right_carry_count($user14['user_id']); ?></td>
  </tr>

  <tr>
    <td class="text-right"><?php echo left_bv_count_today($user14['user_id']); ?></td>
    <td>Today</td>
    <td class="text-left"><?php echo right_bv_count_today($user14['user_id']); ?></td>
  </tr>

</table>


 </a>
                                                                    </li>
                                                                </ul>
                                                            </li>
                                                        </ul>
                                                    </li>

                                                </ul>
                                            </li>
                                        </ul>
                                    </div> <?php } ?>



                                    
                                </div>
                            </div>
                        </div>


                       
                        <!-- end row -->

                    </div> <!-- container -->

            <!-- content -->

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

        <script src="js/jquery.dataTables.min.js"></script>
        <script src="js/dataTables.bootstrap.js"></script>

        <script src="js/dataTables.buttons.min.js"></script>
        <script src="js/buttons.bootstrap.min.js"></script>
        <script src="js/jszip.min.js"></script>
        <script src="js/pdfmake.min.js"></script>
        <script src="js/vfs_fonts.js"></script>
        <script src="js/buttons.php5.min.js"></script>
        <script src="js/buttons.print.min.js"></script>
        <script src="js/dataTables.fixedHeader.min.js"></script>
        <script src="js/dataTables.keyTable.min.js"></script>
        <script src="js/dataTables.responsive.min.js"></script>
        <script src="js/responsive.bootstrap.min.js"></script>
        <script src="js/dataTables.scroller.min.js"></script>
        <script src="js/dataTables.colVis.js"></script>
        <script src="js/dataTables.fixedColumns.min.js"></script>

        <!-- init -->
        <script src="js/jquery.datatables.init.js"></script>

        <!-- App js -->
        <script src="js/jquery.core.js"></script>
        <script src="js/jquery.app.js"></script>

        <script type="text/javascript">
            $(document).ready(function () {
                $('#datatable').dataTable();
                $('#datatable-keytable').DataTable({keys: true});
                $('#datatable-responsive').DataTable();
                $('#datatable-colvid').DataTable({
                    "dom": 'C<"clear">lfrtip',
                    "colVis": {
                        "buttonText": "Change columns"
                    }
                });
                $('#datatable-scroller').DataTable({
                    ajax: "",
                    deferRender: true,
                    scrollY: 380,
                    scrollCollapse: true,
                    scroller: true
                });
                var table = $('#datatable-fixed-header').DataTable({fixedHeader: true});
                var table = $('#datatable-fixed-col').DataTable({
                    scrollY: "300px",
                    scrollX: true,
                    scrollCollapse: true,
                    paging: false,
                    fixedColumns: {
                        leftColumns: 1,
                        rightColumns: 1
                    }
                });
            });
            TableManageButtons.init();

        </script>


    </body>
</html>