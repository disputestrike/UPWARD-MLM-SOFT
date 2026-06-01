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
                    <div class="col-sm-12">
                        <section class="panel">
                            <header class="panel-heading ">
                                UPDATE KYC

                              
      
                                <span class="tools pull-right">
                                    <a class="fa fa-repeat box-refresh" href="javascript:;"></a>
                                    <a class="t-close fa fa-times" href="javascript:;"></a>
                                </span>
                            </header>

                              </br>
    
  
                           <div>

                              <div class="table-responsive">
                                  <form name="widget" method="post"  action="">
                                   <div class="search-name" style="float: right; margin-bottom:20px;"> <strong> Search Here</strong> <strong>:</strong>
        <input type="text" name="search" class="input" maxlength="200"  />
        <input type="submit" name="submit"  value="submit" class="btn btn-success" />
      </div>
      </form>

                    <header class="panel-heading ">Pancard Detail</header>

                        <table border="1px" class="table table-bordered table-hover role" style="background:#FFF; border-color:#000;">
                          <thead>
                            <tr style="text-align:center;">
                                <th style="text-align:center;">
                                    S.No
                                </th>
                                <th style="text-align:center;">
                                    Pancard Number
                                </th>
                                <th style="text-align:center;">
                                    Pancard Name 
                                </th>
                                <th style="text-align:center;">
                                    Photo
                                </th>
                                
                                <th style="text-align:center;">
                                   Action
                                </th>
                              
                            </tr>
                          </thead>
                          <tbody>
                            <?php

                                if(isset($_REQUEST['search'])){
                                $sno=1;
                                $sqlpan="SELECT * from pancard_proof_list where user_id='".$_REQUEST['search']."' ";
                              	$querypan=mysqli_query($GLOBALS["___mysqli_ston"],$sqlpan);
                              	$rowpan= mysqli_fetch_array($querypan); ?>
                                 
                            <tr style="text-align:center;">
                                <td>
                                    <?php echo $sno;?>
                                </td>
                                <td>
                                    <?php echo $rowpan['pancard_number'];?>
                                </td>
                                 <td>
                                    <?php echo $rowpan['pancard_name'];?>
                                </td>
                                <td>
                                    <a href="../dashboard/<?php echo $rowpan['pancard_image'];?>" target="_blank"><img src="../dashboard/<?php echo $rowpan['pancard_image'];?>" style="height:100px;width:100px;"></a>
                                </td>    
                                 <td>
                                   <a href="update_pan_card.php?id=<?php echo $rowpan['id']; ?>">Edit</a>
                                </td>
                            </tr>
           <?php }
            else{
              ?>
               <tr><td align="center" colspan="12"><font color="#FF0000">Sorry no data found !</font></td></tr>

          <?php   }
            ?>
                          <tbody>
                            </tbody>
                          </table>
                            <header class="panel-heading ">Bank Detail</header>

                <table border="1px" class="table table-bordered table-hover role" style="background:#FFF; border-color:#000;">
                          <thead>
                            <tr style="text-align:center;">
                                <th style="text-align:center;">
                                    S.No
                                </th>
                                <th style="text-align:center;">
                                    Bank Name
                                </th>
                               
                                <th style="text-align:center;">
                                    Account Holder Name
                                </th>
                                <th style="text-align:center;">
                                    Account No
                                </th>
                               
                                <th style="text-align:center;">
                                    Branch Name
                                </th>
                                <th style="text-align:center;">
                                    IFSC CODE
                                </th>
                               
                                <th style="text-align:center;">
                                    Photo
                                </th>
                                
                                <th style="text-align:center;">
                                   Action
                                </th>
                              
                            </tr>
                          </thead>
                          <tbody>
                            <?php

                                if(isset($_REQUEST['search'])){
                                $sno=2;
                                $sqlbank="SELECT * from bank_statement_proof_list where user_id='".$_REQUEST['search']."' ";
                                $querybank=mysqli_query($GLOBALS["___mysqli_ston"],$sqlbank);
                                $rowbank= mysqli_fetch_array($querybank); ?>
                                 
                            <tr style="text-align:center;">
                                <td>
                                    <?php echo $sno;?>
                                </td>
                                <td>
                                    <?php echo $rowbank['bank_name'];?>
                                </td>
                                <td>
                                    <?php echo $rowbank['acc_name'];?>
                                </td>    
                                <td>
                                    <?php echo $rowbank['ac_no'];?>
                                </td>
                                <td>
                                    <?php echo $rowbank['branch_nm'];?>
                                </td>    
                                <td>
                                    <?php echo $rowbank['swift_code'];?>
                                </td>
                               

                                <td>
                                    <a href="../dashboard/<?php echo $rowbank['bank_recipt_proof'];?>" target="_blank"><img src="../dashboard/<?php echo $rowbank['bank_recipt_proof'];?>" style="height:100px;width:100px;"></a>
                                </td>    
                                 <td>
                                   <a href="update_bank.php?id=<?php echo $rowbank['id']; ?>">Edit</a>
                                </td>

                            </tr>
           <?php }
            else{
              ?>
               <tr><td align="center" colspan="12"><font color="#FF0000">Sorry no data found !</font></td></tr>

          <?php   }
            ?>
                          <tbody>
                            </tbody>
                          </table>
            <header class="panel-heading ">Aadhar Card Detail</header>

                <table border="1px" class="table table-bordered table-hover role" style="background:#FFF; border-color:#000;">
                          <thead>
                            <tr style="text-align:center;">
                                <th style="text-align:center;">
                                    S.No
                                </th>
                                <th style="text-align:center;">
                                    Aadhar Card Number
                                </th>
                               
                                <th style="text-align:center;">
                                    Photo
                                </th>
                                
                                <th style="text-align:center;">
                                   Action
                                </th>
                              
                            </tr>
                          </thead>
                          <tbody>
                            <?php

                                if(isset($_REQUEST['search'])){
                                $sno=3;
                                $sqlaadhar="SELECT * from id_proof_list  where user_id='".$_REQUEST['search']."' ";
                                $queryaadhar=mysqli_query($GLOBALS["___mysqli_ston"],$sqlaadhar);
                                $rowaadhar= mysqli_fetch_array($queryaadhar); ?>
                                 
                            <tr style="text-align:center;">
                                <td>
                                    <?php echo $sno;?>
                                </td>
                                <td>
                                    <?php echo $rowaadhar['id_number'];?>
                                </td>
                                 <td>
                                    <a href="../dashboard/<?php echo $rowaadhar['id_image'];?>" target="_blank"><img src="../dashboard/<?php echo $rowaadhar['id_image'];?>" style="height:100px;width:100px;"></a>
                                </td>    
                                 <td>
                                   <a href="update_aadhar.php?id=<?php echo $rowaadhar['id']; ?>">Edit</a>
                                </td>

                            </tr>
           <?php }
            else{
              ?>
               <tr><td align="center" colspan="12"><font color="#FF0000">Sorry no data found !</font></td></tr>

          <?php   }
            ?>
                          <tbody>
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
           <?php include("footer.php");?>
            <!--footer section end-->



        </div>
        <!-- body content end-->
    </section>


 <script type="text/javascript">
/*$( document ).ready(function() {
$('#employee_grid').DataTable({
         "bProcessing": true,
         "serverSide": true,        
  "pageLength": 20,
         "ajax":{
            url :"response.php", // json datasource
            type: "post",  // type of method  ,GET/POST/DELETE
            error: function(){
              $("#employee_grid_processing").css("display","none");
            }
          }
        });   

      
});
*/

</script>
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




<script type="text/javascript" src="js/jquery-1.10.2.js"></script>
<script type="text/javascript" src="js/jquery-ui-1.10.4.custom.min.js">
</script>
<link rel="stylesheet" type="text/css" 
              href="css/jquery-ui-1.10.4.custom.css" />
<link rel="stylesheet" type="text/css" 
              href="css/jquery-ui-1.10.4.custom.min.css"/>
       


</body>
</html>