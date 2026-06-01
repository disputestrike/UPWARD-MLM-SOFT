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

if($_POST[submit])
{

$frm=$_REQUEST['date'];
$end_date=$_REQUEST['end_date'];

  if($frm!='' && $end_date!='')
  {
    
  $query123=" and receive_date>='$frm' and receive_date<='$end_date'";  
    
  }
}  
?>
<!DOCTYPE html>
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

    <script>
function coderHakan()
{
var sayfa = window.open('','','width=500,height=500');
sayfa.document.open("text/html");
sayfa.document.write(document.getElementById('printArea').innerHTML);
sayfa.document.close();
sayfa.print();
}
</script>
<script type="text/javascript">
function ValidateData(form)
{
 var chks = document.getElementsByName('list[]');
 var hasChecked = false;
 for (var i = 0; i < chks.length; i++)
 {
  if(chks[i].checked)
  {
   hasChecked = true;
   break;
  }
 }
 if (hasChecked == false)
 {
  alert("Please select at least one Request.");
  return false;
 }
} 
function Check(chk)
{
 var chk = document.getElementsByName('list[]');
 if(document.myform.Check_All.value=="Check All")
 {
  for (i = 0; i < chk.length; i++)
  chk[i].checked = true ;
  document.myform.Check_All.value="UnCheck All";
 }
 else
 {
  for (i = 0; i < chk.length; i++)
  chk[i].checked = false ;
  document.myform.Check_All.value="Check All";
 }
}
</script>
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
                                Stockist Income Open Payout Report
        
                                <span class="tools pull-right">
                                    <a class="fa fa-repeat box-refresh" href="javascript:;"></a>
                                    <a class="t-close fa fa-times" href="javascript:;"></a>
                                </span>
                            </header>



    
   
    <div class="total_invoice"  id="printArea">
<br/>
                      <!--  <form class="form-inline" role="form" method="post" autocomplete="off">
                               
                                <div class="form-group" id="date">
                                  <label for="date" class="col-lg-4 col-sm-4 control-label">Payout Start Date</label>
                                    <div class="col-lg-6">
                                        <input type="text" name="date" class="form-control" id="datepicker" placeholder="YYYY-MM-DD" value="<?php echo $frm;?>">
                                    </div> 
                                </div>
                                <div class="form-group" id="date">
                                  <label for="date" class="col-lg-4 col-sm-4 control-label">Payout End Date</label>
                                    <div class="col-lg-6">
                                        <input type="text" name="end_date" class="form-control" id="datepicker1" placeholder="YYYY-MM-DD" value="<?php echo $end_date;?>">
                                    </div> 
                                </div>
                                <div class="form-group">
                                    <div class="col-lg-offset-2 col-lg-10">
                                        <input type="submit" class="btn btn-primary" name="submit" value="Search">
                                    </div>
                                </div>
                            </form>
                            <hr/><br/>-->


                            <div class="table-responsive">
 <form name="myform" onSubmit="return ValidateData(this);" method="post"  action="franchiseopen-monthly-excel-reports.php">
                                    <input type="hidden" name="qry" value="<?php echo $query123;?>">
                                      <input type="hidden" name="from" value="<?php echo $frm;?>">
                                      <input type="hidden" name="end_date" value="<?php echo $end_date;?>">
                                         <input type="hidden" name="from" value="<?php echo $frm;?>">

                            <table border="1" style="width:100%;margin:10px;">
                            <thead>
                            <tr style="text-align:center;">
                                <th style="text-align:center;">
                                    S.No
                                </th>
                                 <th style="text-align:center;">
                                    <input type="button" name="Check_All" value="Check All" onclick="Check(document.myform.check_list)" />
                                </th style="text-align:center;">
                                <th style="text-align:center;">
                                    Userid
                                </th>
                                 <th style="text-align:center;">
                                    Bank Account Status
                                </th>
                                 <th style="text-align:center;">
                                    Full Name
                                </th> 
                         
                                 <th style="text-align:center;">
                                  Commission
                                </th>
                                
                                <th style="text-align:center;">
                                 TDS(5%)
                                </th>
                                
                                <th style="text-align:center;">
                                Total PV
                                </th>
                                
                                 <th style="text-align:center;">
                                Total BV
                                </th>
                                
                                <th style="text-align:center;">
                                     Net Amount 
                                </th> 
                            </tr>
                            </thead>
                            <tbody>
                            <?php 

                            //if($_POST[submit])
                             // {
                                  $i=1;
                                  // $data=mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_rank_name='Affiliate' and master_account!='Sub Account'");
                                  $data=mysqli_query($GLOBALS["___mysqli_ston"], "select * from poc_registration");
                                  while($data1=mysqli_fetch_array($data))
                                    {
$direct=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],  "SELECT id from poc_registration where ref_id='".$data1['user_id']."' and user_rank_name='Affiliate'"));
                                      // $next_date = date('Y-m-d', strtotime($data1['activation_date'] . ' +1 day'));
                                      
$occDate=$data1['activation_date'];
$ac_no=$data1['ac_no'];
$bank_nm=$data1['bank_nm'];

 $forOdNextMonth= date("Y-m-d", strtotime("+1 month", strtotime($occDate)));
 $date=$frm;
   
                            $data11=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as leadtot1,sum(admin_charge) as admin_charges from puc_credit_debit where user_id='".$data1['user_id']."' and ttype='Sales Income' and status!=0 $query123")); 
                             if($data11['leadtot1']!='')
                            {
                               $tot1 = $data11['leadtot1']+$data11['admin_charges'];
                               $adm_chrages = $data11['admin_charges'];
                               $final=$data11['leadtot1'];
                            }
                            else
                            {
                              $tot1 = 0;
                            }
                            
                            
                             $pv_data=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "Select SUM(product_name) as totalpv from puc_credit_debit where user_id='".$data1['user_id']."' and ttype='Sales Income' and status!=0 AND Cause='First Buy' $query123")); 
                             if($pv_data['totalpv']!='')
                            {
                              $mypv = $pv_data['totalpv'];
                              
                            }
                            else
                            {
                              $mypv = 0;
                            }
                            
                            
                            $bv_data=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "Select SUM(product_name) as totalbv from puc_credit_debit where user_id='".$data1['user_id']."' and ttype='Sales Income' and status!=0 AND Cause='Repurchase' $query123")); 
                             if($bv_data['totalbv']!='')
                            {
                              $mybv = $bv_data['totalbv'];
                              
                            }
                            else
                            {
                              $mybv = 0;
                            }


                                if($tot1>0)
                                {

                                                              
                                     ?>
                            <tr style="text-align:center;">
                                <td>
                                    <?php echo $i;?>
                                </td>
                                 <td>
                                    <input type="checkbox" name="list[]" id="list[]" value="<?php echo $data1['user_id'] ?>">
                                </td>
                                <td>
                                    <?php echo $data1['user_id'];?>
                                </td>
                                
                                 <td>
                                    <?php 
                                    if($ac_no=='' || $bank_nm==''){
                                        echo "<font style='color:red'>Pending</font>";
                                    }else{
                                         echo "<font style='color:green'>Approved</font>";
                                       
                                    }?>
                                           
                                </td>
                                
                                 <td>
                                    <?php echo $data1['first_name']."".$data1['last_name'];?>
                                </td> 
                              <!--  <td>
                                    <?php echo $data1['first_name'];?>
                                </td>-->

                                <td><?php echo number_format($tot1,2);?> </td>
                                   <td><?php echo number_format($adm_chrages,2);?> </td>
                                   
                                    <td><?php echo $mypv;?> </td>
                                    
                                     <td><?php echo $mybv;?> </td>
                           
                                 <td><?php echo number_format($final,2);?></td>



                            </tr>
                            <?php $i++;} } //}  ?>
                            
                      
                            </tbody>
                            </table>
                             <div class="form-group">
                                    <div class="col-lg-offset-2 col-lg-10">
                                     
                                        <input name="Show" type="submit" class="btn btn-primary" id="Show" value="Generate Payout" onClick="setTimeout('window.location.reload()',3000);">
                                    </div>
                                </div><br/><br/></form>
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

              <script>
  $( function() {
    $( "#datepicker" ).datepicker({"dateFormat": "yy-mm-dd"});
  } );
   $( function() {
    $( "#datepicker1" ).datepicker({"dateFormat": "yy-mm-dd"});
  } );
  </script>


</body>
</html>