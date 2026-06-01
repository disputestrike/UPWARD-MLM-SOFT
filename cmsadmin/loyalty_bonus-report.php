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

if($_POST['submits'])
{
    
    
$frm=$_REQUEST['from'];
$til=$_REQUEST['to'];
$dfrom=explode("/",$frm);
$fdate=$dfrom[2]."-".$dfrom[0]."-".$dfrom[1]; 
$dednd=explode("/",$til);
$edate=$dednd[2]."-".$dednd[0]."-".$dednd[1];
$username=$_REQUEST['id'];  

$reward=$_REQUEST['reward']; 
$umobile=$_REQUEST['umobile']; 
$uemail=$_REQUEST['uemail']; 
$country=$_REQUEST['country'];


  $query123=array();
  if($reward!='')
  {
     $query123[]=" (rank_achiever.reward='$reward')";   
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
     $query123[]=" (user_registration.country='$country')";   
  }
  
  
  if($username!='')
  {
  $query123[]=" (user_registration.user_id='$username')";  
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
    $query123[]=" rank_achiever.date>='$fdate' and rank_achiever.date<='$edate' ";
  }
  if(count($query123) > 0){
  $qry= 'and '.implode(' and',$query123);
  }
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

                <div class="row">

                    <div class="col-sm-12 text-right">

                    </div>

                </div><br />

                <div class="row">
                    <div class="col-sm-12">
                        <section class="panel">
                            <header class="panel-heading ">
                               Rank Achiever Member List

                                <span class="tools pull-right">
                                    <a class="fa fa-repeat box-refresh" href="javascript:;"></a>
                                    <a class="t-close fa fa-times" href="javascript:;"></a>
                                </span>
                            </header>
                 <div class="row">
    <div class="col-sm-12 text-right">

                        <a href="export_rank_achievers_list.php" class="btn btn-success">Export in excel</a>

                    </div>
<div class="col-sm-12">
<form name="tree" method="post" action="#" >
<div class="col-sm-2">
<input name="id" value="" type="text" placeholder="User Id" class="form-control">
</div>
<div class="col-sm-2">
<select name="reward" class="form-control" >
    <option value="">Select Rank</option>
<option value="ASSOCIATE">ASSOCIATE</option>
<option value="Supervisor">Supervisor</option>
<option value="Consultant">Consultant</option>
<option value="Platinum">Platinum</option>
<option value="Elite">Elite</option>
<option value="Sapphire">Sapphire</option>
<option value="Ruby">Ruby</option>
<option value="Emerald">Emerald</option>
<option value="Diamond">Diamond</option>
<option value="Blue Diamond">Blue Diamond</option>
</select>
</div>
<?php if($admincnt['country']=='All'){ ?>
<div class="col-sm-2">
<select  name="country" class="form-control" >
<option value="">--Select Country--</option>
<?php 
$resos2=mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `country` where status='1'");
while($cnrty = mysqli_fetch_array($resos2)){ ?>
<option value="<?php echo $cnrty['name']?>">  <?php echo $cnrty['name'].' ['.$cnrty['iso'].']';?></option>
<?php }
?>
</select></div>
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
     
    <div class="total_invoice"  id="printArea">

                            <div class="table-responsive">
                            <table class="table responsive-data-table table-responsive data-table">
                            <thead>
                            <tr style="text-align:center;">
                                <th style="text-align:center;">
                                    S.No
                                </th>
                                <th style="text-align:center;">
                                    User ID
                                </th>
                               
                                <th style="text-align:center;">
                                    Full Name
                                </th>
                                 <th style="text-align:center;">
                                    Rank Name
                                </th>
                                  <!-- <th style="text-align:center;">
                                 Reward
                                </th>-->

                                <th style="text-align:center;">
                                    Date
                                </th>
                            
                            </tr>
                            </thead>
                            <tbody>
                            <?php 
                         
                                  if($admincnt['country']=='All'){
                                      $i=1;
                                      if($_GET['reward']!=''){
                                         $data=mysqli_query($GLOBALS["___mysqli_ston"], "SELECT user_registration.user_id,user_registration.first_name,user_registration.last_name,user_registration.country,rank_achiever.reward,rank_achiever.date FROM rank_achiever LEFT JOIN user_registration ON user_registration.user_id=rank_achiever.user_id WHERE user_registration.user_id=rank_achiever.user_id and rank_achiever.status='1' and rank_achiever.reward_id='".$_GET['reward']."' $qry   ");
                                      }else{
                                         $data=mysqli_query($GLOBALS["___mysqli_ston"], "SELECT user_registration.user_id,user_registration.first_name,user_registration.last_name,user_registration.country,rank_achiever.reward,rank_achiever.date FROM rank_achiever LEFT JOIN user_registration ON user_registration.user_id=rank_achiever.user_id WHERE user_registration.user_id=rank_achiever.user_id and rank_achiever.status='1' $qry"); 
                                    //  echo "SELECT user_registration.user_id,user_registration.first_name,user_registration.last_name,user_registration.country,rank_achiever.reward,rank_achiever.date FROM rank_achiever LEFT JOIN user_registration ON user_registration.user_id=rank_achiever.user_id WHERE user_registration.user_id=rank_achiever.user_id and rank_achiever.status='1' $qry";   
                                  }
                                  }else{
                                      $i=1;
                                      if($_GET['reward']!=''){
                                          echo "SELECT user_registration.user_id,user_registration.first_name,user_registration.last_name,user_registration.country,rank_achiever.reward,rank_achiever.date FROM rank_achiever LEFT JOIN user_registration ON user_registration.user_id=rank_achiever.user_id WHERE user_registration.user_id=rank_achiever.user_id and rank_achiever.status='1' and rank_achiever.reward_id='".$_GET['reward']."' $countryand $qry ";
                                         $data=mysqli_query($GLOBALS["___mysqli_ston"], "SELECT user_registration.user_id,user_registration.first_name,user_registration.last_name,user_registration.country,rank_achiever.reward,rank_achiever.date FROM rank_achiever LEFT JOIN user_registration ON user_registration.user_id=rank_achiever.user_id WHERE user_registration.user_id=rank_achiever.user_id and rank_achiever.status='1' and rank_achiever.reward_id='".$_GET['reward']."' $countryand $qry");
                                      }else{
                                         $data=mysqli_query($GLOBALS["___mysqli_ston"], "SELECT user_registration.user_id,user_registration.first_name,user_registration.last_name,user_registration.country,rank_achiever.reward,rank_achiever.date FROM rank_achiever LEFT JOIN user_registration ON user_registration.user_id=rank_achiever.user_id WHERE user_registration.user_id=rank_achiever.user_id and rank_achiever.status='1' $countryand $qry"); 
                                        //  echo "SELECT user_registration.user_id,user_registration.first_name,user_registration.last_name,user_registration.country,rank_achiever.reward,rank_achiever.date FROM rank_achiever LEFT JOIN user_registration ON user_registration.user_id=rank_achiever.user_id WHERE user_registration.user_id=rank_achiever.user_id and rank_achiever.status='1' $countryand $qry";
                                          
                                      }
                                  
                                  } // end country wise ---------------------------------------------
                                  
                                  
                                  while($data1=mysqli_fetch_array($data))
                                    { 
                                     //  $ret=mysqli_fetch_assoc(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$data1['user_id']."'")); 

                                       $fullname=$data1['first_name']." ".$data1['last_name']; 
                                      ?>
                            <tr style="text-align:center;">
                                <td>
                                    <?php echo $i;?>
                                </td>
                                <td>
                                    <?php echo $data1['user_id'];?>
                                </td>
                             
                                <td>
                                    <?php echo $fullname;?>
                                </td>

                                 <td>
                                    <?php echo $data1['reward'];?>
                                </td>
                                
                               <!--  <td>
                                    <?php echo $data1['leader_bonus'];?>
                                </td>-->
                             
                               
                                <td>
                                     <?php echo $data1['date'];?>
                                </td>
                               
                            </tr>
                            <?php $i++;} ?>
                            
                      
                            </tbody>
                            </table>
                            </div></div>
                        </section>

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