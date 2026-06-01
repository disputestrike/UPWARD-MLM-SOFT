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



    $id=$_GET['id'];
    $f=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from bank_statement_proof_list where id='$id' "));
        
        $userid=$f['user_id'];
        $bank_name = $f['bank_name'];
        $acc_name = $f['acc_name'];
        $ac_no = $f['ac_no'];
        $branch_nm = $f['branch_nm'];
        $swift_code = $f['swift_code'];



if(isset($_POST['submit']))
{
        $id=$_POST['id'];
        $bank_name = $_POST['bank_name'];
        $acc_name = $_POST['acc_name'];
        $ac_no = $_POST['ac_no'];
        $branch_nm = $_POST['branch_nm'];
        $swift_code = $_POST['swift_code'];


     
         
      
              mysqli_query($GLOBALS["___mysqli_ston"], "update bank_statement_proof_list set 
                                                   bank_name='$bank_name',
                                                   acc_name='$acc_name',
                                                   ac_no='$ac_no',
                                                   branch_nm='$branch_nm',
                                                   swift_code='$swift_code'
                                                   where id='$id'
                                                    ");
      
header("location:update_bank.php?id=". $id."&msg=Updated Successfully !");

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
</head>

<body class="sticky-header">

    <section>
        <!-- sidebar left start-->
     <?php include("sidebar.php");?>
        <!-- sidebar left end-->

        <!-- body content start-->
        <div class="body-content" style="min-height: 1000px;">

            <!-- header section start-->
    <?php include("top-menu.php");?>

            <!-- header section end-->

            <!-- page head start-->
            <div class="page-head">
                <h3 class="m-b-less">
                   Dashboard
                </h3>
                <!--<span class="sub-title">Welcome to Static Table</span>-->
                 <?php include("top-menu1.php");?>
           
            <!-- page head end-->

            <!--body wrapper start-->
            <div class="wrapper">

            <div class="row">
                <div class="col-lg-12">
                    <section class="panel">
                        <header class="panel-heading">
                            Update Bank Detail<span style="float:right;color:red;"><?php echo @$_GET['msg'];?></span>
                        </header>
                        <div class="panel-body">
                            <form class="form-horizontal" role="form" method="post" enctype = "multipart/form-data">
                            
                                      
                               <div class="form-group">
                                    <label for="inputPassword1" class="col-lg-2 col-sm-2 control-label">Bank Name</label>
                                    <div class="col-lg-10">
                                        <input type="text" name="bank_name" value="<?php echo $f['bank_name'];?>" class="form-control" placeholder="Enter Bank Name">
                                    </div>
                                </div>
                               <div class="form-group">
                                    <label for="inputPassword1" class="col-lg-2 col-sm-2 control-label">Account Holder Name</label>
                                    <div class="col-lg-10">
                                        <input type="text" name="acc_name" value="<?php echo $f['acc_name'];?>" class="form-control" placeholder="Enter the Account Holder Name">
                                    </div>
                                </div>
                               <div class="form-group">
                                    <label for="inputPassword1" class="col-lg-2 col-sm-2 control-label">Account No</label>
                                    <div class="col-lg-10">
                                        <input type="text" name="ac_no" value="<?php echo $f['ac_no'];?>" class="form-control" placeholder="Enter the Account No">
                                    </div>
                                </div>
                               <div class="form-group">
                                    <label for="inputPassword1" class="col-lg-2 col-sm-2 control-label">Branch Name</label>
                                    <div class="col-lg-10">
                                        <input type="text" name="branch_nm" value="<?php echo $f['branch_nm'];?>" class="form-control" placeholder="Enter the Branch Name">
                                    </div>
                                </div>
                               <div class="form-group">
                                    <label for="inputPassword1" class="col-lg-2 col-sm-2 control-label">Swift Code/IFSC Code</label>
                                    <div class="col-lg-10">
                                        <input type="text" name="swift_code" value="<?php echo $f['swift_code'];?>" class="form-control" placeholder="Enter the Swift Code/IFSC Code">
                                    </div>
                                </div>
                                
                             
                                

                              
                                <input type="hidden" name="id" value="<?php echo $f['id']; ?>">
                                <div class="form-group">
                                    <div class="col-lg-offset-2 col-lg-10">
                                        <input type="submit" class="btn btn-primary"  name="submit" value="Update">
                                    </div>
                                </div>
                            </form>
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

</body>
</html>