<?php
include("../lib/config.php");
include("pagignation.php");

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

if($_POST['submits'])
{
    
    
$frm=$_REQUEST['from'];
$til=$_REQUEST['to'];
$dfrom=explode("/",$frm);
$fdate=$dfrom[2]."-".$dfrom[0]."-".$dfrom[1]; 
$dednd=explode("/",$til);
$edate=$dednd[2]."-".$dednd[0]."-".$dednd[1];
$username=$_REQUEST['id'];  
$uname=$_REQUEST['uname']; 
$umobile=$_REQUEST['umobile']; 
$uemail=$_REQUEST['uemail']; 
$country=$_REQUEST['country'];


  $query123=array();
  if($uname!='')
  {
     $query123[]=" (first_name='$uname' or last_name='$uname' or username='$uname')";   
  }
   if($umobile!='')
  {
     $query123[]=" (telephone='$umobile' or branch_nm='$umobile')";   
  }
    if($uemail!='')
  {
     $query123[]=" (email='$uemail')";   
  }
     if($country!='')
  {
     $query123[]=" (country='$country')";   
  }
  
  
  if($username!='')
  {
  $query123[]=" (user_id='$username' or first_name='$username' or last_name='$username' or username='$username')";  
  }
  $mstatus=$_REQUEST['mstatus'];
  if($mstatus!='')
  {
  $query123[] = " user_rank_name='$mstatus'";  
  }
    $rank=$_REQUEST['rank'];
  if($rank!='')
  {
  $query123[] = "rank='$rank'";  
  }
  
  if($frm!='' && $til!='')
  {
    $query123[]=" registration_date>='$fdate' and registration_date<='$edate' ";
  }
  if(count($query123) > 0){
  $qry= 'where '.implode(' and',$query123);
  }
}  

?><!DOCTYPE html>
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
   
<script type="text/javascript" charset="utf8" src="https://ajax.aspnetcdn.com/ajax/jQuery/jquery-1.11.1.min.js"></script>

  

    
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

                <div class="row">

                  

                </div><br />

                <div class="row">
                     <div class="col-sm-12 text-right">
            
                        <a href="export_member_list.php" class="btn btn-success">Export in excel</a>

                    </div>

                    <div class="col-sm-12">
                        <section class="panel">
                            <header class="panel-heading ">
                                User List
                                <span class="tools pull-right">
                                      
                                    <a class="fa fa-repeat box-refresh" href="javascript:;"></a>
                                    <a class="t-close fa fa-times" href="javascript:;"></a>
                                </span>
                            </header>

                       <div class="row">
    
<div class="col-sm-12">
<form name="tree" method="post" action="#" >
<div class="col-sm-2">
<input name="id" value="" type="text" placeholder="User Id" class="form-control">
</div>
<div class="col-sm-2">
<input name="uname" value="" type="text" placeholder="User Name" class="form-control">
</div>
<?php  if($admincnt['country']=='All'){ ?>
<div class="col-sm-2">
<select  name="country" class="form-control" >
<option value="">--Select Country--</option>
<?php 
$resos2=mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `country` where status='1'");
while($cnrty = mysqli_fetch_array($resos2)){ ?>
<option value="<?php echo $cnrty['name']?>">  <?php echo $cnrty['name'].' ['.$cnrty['iso'].']';?></option>
<?php }
?>
</select>
</div>
<?php } ?>
<div class="col-sm-2">
<input name="from" value=""  placeholder="Start Date" id="bdate" type="text" class="form-control">
</div>
<div class="col-sm-2">
<input  placeholder="End Date" name="to" value="" id="bdate1" type="text" class="form-control">
</div>

<div class="col-sm-1">
<input type="submit" name="submits" value="Submit" class="btn btn-success">           
</div>
</form>
</div></div>

                              </br>
  <!--    <a href="import-withdrawal.php" class="btn btn-danger" style="color:black;margin-right:4px;">Import in excel</a> -->
  
                           <div>

                              <div class="table-responsive">
                                  <form name="widget" method="post"  action="">
                                   <div class="search-name" style="float: right; margin-bottom:20px;"> <strong> Search Here</strong> <strong>:</strong>
        <input type="text" name="search" class="input" maxlength="200" value="<?=$search;?>" />
        <input type="submit" name="submit"  value="submit" class="btn btn-success" />
      </div>
      </form>

                        <table border="1px" class="table table-bordered table-hover role" style="background:#FFF; border-color:#000;">
                          <thead>
                            <tr style="text-align:center;">
                                <th style="text-align:center;">
                                    S.No
                                </th>
                                <th style="text-align:center;">
                                    User ID
                                </th>
                                    <th style="text-align:center;">
                                    Username
                                </th>
                                  <th style="text-align:center;">
                                 Password
                                </th>

                                <th style="text-align:center;">
                                    Full Name
                                </th>
                                
                                <th style="text-align:center;">
                                  Position
                                </th>

                                 <th style="text-align:center;">
                                    <!--User Rank -->
                                    User Type

                                </th>
                                
                                 <th style="text-align:center;">
                                   Package
                                </th>
                                
                             <th style="text-align:center;">
                                    User Rank 
                                   
                                </th>
                                
                                <!-- <th style="text-align:center;">
                                   Personal SRP/RSRP
                                   
                                </th>-->
                                
                                <th style="text-align:center;">
                                    Sponsor ID
                                </th> 
                               <th style="text-align:center;">
                                   Mobile No
                                </th>
                                <th style="text-align:center;">
                                   Email Id
                                </th>
                                <th style="text-align:center;">
                                   Country
                                </th>
                                <th style="text-align:center;">
                                    Registration Date
                                </th>
                                <th style="text-align:center;">
                                    Activation  Date
                                </th>
                              <!--  <th style="text-align:center;">
                                   PAN Number
                                </th>-->
                                <!--   <th style="text-align:center;">-->
                                <!--    Login Status-->
                                <!--</th>-->

                              <!--  <th style="text-align:center;">
                                    Silver R D Club Status
                                </th>

                                <th style="text-align:center;">
                                    Gold R D Club Status
                                </th>

                                <th style="text-align:center;">
                                    Platinum R D Club Status
                                </th>-->
                                 
                                 
                                <th style="text-align:center;">
                                    Edit
                                </th>
                                
                                <th style="text-align:center;">
                                        Action
                                    </th>
                                
                            </tr>
                          </thead>
                          <tbody>
                            <?php
                            if($admincnt['country']=='All'){
                                $search=mysqli_real_escape_string($GLOBALS["___mysqli_ston"], trim($_REQUEST['search']));
                                $config_query_count="SELECT count(id) as counter from user_registration $qry $countrywh";
                                $config_query_record="SELECT * from user_registration  $qry $countrywh";
                            }else{
                                $search=mysqli_real_escape_string($GLOBALS["___mysqli_ston"], trim($_REQUEST['search']));
                                // echo "SELECT * from user_registration  $qry $country";
                                $config_query_count="SELECT count(id) as counter from user_registration $qry $country";
                                $config_query_record="SELECT * from user_registration  $qry $country";
                            }
                            //   $search=mysqli_real_escape_string($GLOBALS["___mysqli_ston"], trim($_REQUEST['search']));
                            //   $config_query_count="SELECT count(id) as counter from user_registration $qry";
                            //   $config_query_record="SELECT * from user_registration  $qry";

                          		if($search!='')
                          		{
                             // echo $search;die;

                          			$config_query=" WHERE  (telephone LIKE '%".$search."%'  || id_no LIKE '%".$search."%' || user_id LIKE '%".$search."%'  || ref_id LIKE '%".$search."%' || username LIKE '%".$search."%' || first_name  LIKE '%".$search."%' || registration_date LIKE '%".$search."%' ||  last_name LIKE '%".$search."%'  ||  user_rank_name LIKE '%".$search."%')";
                          				             
                          		}
                          		
                          	
                              	$config_query.=" order by id DESC";
                              	$config_query_count.= $config_query;	
                              	$config_query_record.= $config_query;	
                              	//echo $config_query_record;die;
                              	$res_config_count=mysqli_query($GLOBALS["___mysqli_ston"],$config_query_count);
                              	$num_rec= mysqli_fetch_array($res_config_count);
                                  $num=$num_rec['counter'];
                                  
                                       
                                 // $per_page=PER_PAGE_ADMIN;
                                    $per_page=20;
                              		$values = new Paging();
                              		$valu=$values->getpage_data($num, $per_page);
                              		$val=explode("~",$valu);
                              		$cur=$val[0];
                              		$start=$val[1];
                              		$max_pages=$val[2];
                              		$config_query_record.=" LIMIT $start, $per_page " ;
                          	
                              	 $data=mysqli_query($GLOBALS["___mysqli_ston"],$config_query_record);
                               // echo 'ssssssssss'.mysqli_info($GLOBALS["___mysqli_ston"]);
                              		if($num>0)
                                      {	
                                           $row = 0;
                                           if($_REQUEST['startp']!='' || $_REQUEST['startp']!=0){
                                              $row = 0;
                                              $allcount = $num;

                                              $val = $row + $_REQUEST['startp'];
                                              if( $val < $allcount ){
                                                  $row = $val;
                                              }
                                          }
                                          if($start!='0')
                                          {
                                              $row = $start;
                                              $allcount = $num;

                                              $val =  $start;
                                              if( $val < $allcount ){
                                                  $row = $val;
                                              }
                                          }
                                          
                                         $sno = $row + 1;
                                        while($row_config=mysqli_fetch_array($data))
                          				{
                          			     ?>
               <tr style="text-align:center;">
                                <td>
                                    <?php echo $sno;?>
                                </td>
                                <td>
                                     <a href="jumpto_member_office.php?id=<?php echo $row_config['user_id'];?>" target="_blank"><?php echo $row_config['user_id'];?></a>
                                </td>
                             
                                 <td>
                                    <?php echo $row_config['username'];?>
                                </td>

                                <td>
                                    <?php echo $row_config['password'];?>
                                </td>
                                
                             
                                <td>
                                    <?php echo $row_config['first_name']." ".$row_config['last_name'];?>
                                </td>
                                
                                <td>
                                    <?php echo $row_config['binary_pos'];?>
                                   
                                </td>
                                
                                 <td>
                                    <?php 
                                    
                                    if($row_config['user_rank_name'] == "Affiliate"){
                                        echo "Brand Partner";
                                    }else{
                                        echo $row_config['user_rank_name'];
                                    }
                                    
                                    //
                                    ?>
                                   
                                </td>
                                
                                 <td>
                                    <?php $package=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from status_maintenance where id='".$row_config['user_plan']."'")); 
                                    
                                   if($row_config['user_plan']>=1){ echo $package['name'].' ['.CURRENCY.$package['amount'].']';}else{ echo "Inactive";}?>
                                    
                                  
                                </td>
                                
                                
                                  <td>
                                 <?php  $rank_last=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from rank_achiever where user_id='".$row_config['user_id']."'  order by reward_id desc"));

                                             
if ($rank_last['reward']!='') { ?>
    <?php echo $rank_last['reward']; ?>
<?php  }else{ 
echo "N/A";
 }  ?>
                                </td>
                                
                                 <!-- <td> <?php if($row_config['self_purchase']>0){ echo $row_config['self_purchase'];}else{ echo "0";} ?>/<?php if($row_config['self_repurchase_bv']>0){ echo $row_config['self_repurchase_bv'];}else{ echo "0";} ?></td>
                                -->
                                <td>
                                     <?php echo $row_config['ref_id'];?>
                                </td> 
                                 <td>
                                     <?php echo $row_config['telephone'];?>
                                </td>
                                 <td>
                                     <?php echo $row_config['email'];?>
                                </td>
                                 <td>
                                     <?php echo strtoupper($row_config['country']);?>
                                </td>
                                <td>
                                     <?php echo date('m-d-Y', strtotime($row_config['registration_date'])); ?>
                                </td>
                                <td>
                                     <?php 
                                     
                                     if($row_config['activation_date']){
                                         echo date('m-d-Y', strtotime($row_config['activation_date']));
                                     }
                                     
                                     
                                     ?>
                                </td>
                                
                                <!-- <td>
                                    <?php echo $row_config['id_no'];?>
                                </td>-->

                                 <!--<td>           -->
                                 <!--     <select onchange="window.location.href = this.value" name="select">-->
                                 <!--      <option value="update-issued8.php?user=<?php echo $row_config['user_id'];?>&status=0"  <?php if($row_config['user_status']=='0'){ echo "selected";}?>>Active</option>-->
                                 <!--      <option value="update-issued8.php?user=<?php echo $row_config['user_id'];?>&status=1" <?php if($row_config['user_status']=='1'){ echo "selected";}?>>Blocked</option>-->
                                 <!--     </select>-->
                                 <!-- </td> -->


                                 <!--  <td>
                                        <select onchange="window.location.href = this.value" name="select">
                                      <option value="update-issued.php?user=<?php echo $row_config['user_id'];?>&status=1"  <?php if($row_config['royality_club_status']=='1'){ echo "selected";}?>>Active</option>
                                       <option value="update-issued.php?user=<?php echo $row_config['user_id'];?>&status=0" <?php if($row_config['royality_club_status']=='0'){ echo "selected";}?>>Deactive</option>  
                                       </select>
                                  </td>

                                <td>
                                   <select onchange="window.location.href = this.value" name="select">
                                      <option value="update-issued3.php?user=<?php echo $row_config['user_id'];?>&status=1"  <?php if($row_config['super_royality_club_status']=='1'){ echo "selected";}?>>Active</option>
                                       <option value="update-issued3.php?user=<?php echo $row_config['user_id'];?>&status=0" <?php if($row_config['super_royality_club_status']=='0'){ echo "selected";}?>>Deactive</option>
                                  </select>
                                </td>

                                 <td>
                                       <select onchange="window.location.href = this.value" name="select">
                                      <option value="update-issued4.php?user=<?php echo $row_config['user_id'];?>&status=1"  <?php if($row_config['r_d_club_status']=='1'){ echo "selected";}?>>Active</option>
                                       <option value="update-issued4.php?user=<?php echo $row_config['user_id'];?>&status=0" <?php if($row_config['r_d_club_status']=='0'){ echo "selected";}?>>Deactive</option>
                                     </select>
                                 </td>-->
                                
                                  <td>
                                       <a href="edit_member_profile.php?id=<?php echo $row_config['id'];?>">Edit</a>
                                  </td>
                                  
    <td>
     <?php  
      $query11 = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select id from level_income_binary where income_id='".$row_config['user_id']."'"));
      if($query11>0)
      {
            echo "Not Allowed"; 
    
        }else{ ?>
        
       <a href="delete_member_profile.php?id=<?php echo $row_config['user_id'];?>"  onclick="return confirm('Are you sure you want to delete this user (<?php echo $row_config['user_id'];?>)?');" title="delete">  <span class="glyphicon glyphicon-trash"></span> </a>
                                       
     <?php   }  ?>
                                </td>
                                  
                            </tr>
           
                          <tbody>
                            <?php
                            
                                        $sno ++;
                    			      }
                    			      
                    			       // $_SESSION['start_page']=$i;    
                    			       ?>
                    			         <input type="hidden" name="row" value="<?php echo $row; ?>">
                    			          <input type="hidden" name="allcount" value="<?php echo $num; ?>">
                    			       <?
                    					$p="search=".$search;
                    					$getpaging = new Paging();
                    					$getpage=$getpaging->get_paging($num, $start, $cur, $max_pages, $p, $per_page);
                    				} 
                                    else
                    				{
                    					
                    					?>
                                <tr>
                                  <td align="center" colspan="12"><font color="#FF0000">Sorry no data found !</font></td>
                                </tr>
                                <?
                    					
                    					}
                                    
                                
                              ?>       
                      
                            </tbody>
                          </table>
                        </div>
                      </div>
                          
                    </section>

                  </div>

                </div>

            </div>
            <!--body wrapper end-->


            <!--footer section start-->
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
<script type="text/javascript" src="js/jquery-1.10.2.js"></script>
<script type="text/javascript" src="js/jquery-ui-1.10.4.custom.min.js">
</script>
<link rel="stylesheet" type="text/css" 
              href="css/jquery-ui-1.10.4.custom.css" />
<link rel="stylesheet" type="text/css" 
              href="css/jquery-ui-1.10.4.custom.min.css"/>
       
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
</body>
</html>