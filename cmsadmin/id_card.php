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

if(isset($_REQUEST['user_id']))
{

	$f=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$_REQUEST['user_id']."'"));
	$userimage = $f['image'];
    $userid=$f['user_id'];  
    
    if(isset($userid)){
	if($userimage !='' && file_exists('../dashboard/images/'.$userimage))
	{
		$userimage = 'images/'.$userimage;
	} 
	else
	{
		if($f['sex'] == 'male' || $f['sex'] == 'Male')
		{
			$userimage = "avatar_04.png";	
		}
		else if($f['sex'] == 'female' || $f['sex'] == 'Female')
		{
			$userimage = "../dashboard/avatar_04.png";		
		}
		else
		{
			$userimage = "../dashboard/avatar_04.png";	
		}
	}
    }
    
else{
    header("location:download-user-card.php?msg=Invalid User-Id!");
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
    
       <style>
u { 
    text-decoration: underline;
}
#mydiv{
  width: 300px;
  margin: 7% auto 0 auto;
  color: #000;
  border: 1px solid #ccc;
    padding: 10px 0;
  border-radius:5px;
  background:#fff url(images/idcardbg.jpg) repeat-x;
    text-align: center;
}
    #mydiv p{
        padding-bottom: 0px;
    }
.id-logo img{
    
}
    .id-logo{
        font-weight: normal;
    }
    .id-logo h3{
        margin-top: 0;
        padding-top: 10px;
        font-weight:bold;
        margin-bottom: 5px;
        color: #000;
        font-size: 23px;
    }
    .id-line{
        background:url(images/idcard8.jpg) no-repeat top left;
        height: 8px;
        margin-left: -10px;
        margin-right: -10px;
        margin-top: 5px;
        margin-bottom: 10px;
    }
    .photo-block{
        float:left;
        width:130px;
    }
    .photo-block img{
        width: 105px;
        height: 105px;
        border:2px solid #ccc;
    }
    .name-block{
        color: #000;
    }
    .name-block h3{
        font-size:23px;
        font-weight:bold;
        color: #000;
        margin-bottom: 0px;
        margin-top: 0px;
    }
    .name-block p{
        padding: 0px !important;
    }
    .hewedu h3{
        font-size: 18px;
        font-weight: bold;
        background: #f98919;
        color: #fff;
        padding: 8px;
        text-transform: capitalize;
        margin: 5px 0px;
    }
    .usr-holder{
        width: 155px;
        height: 191px;
        margin: 0 auto 8px auto;
        background: url(images/usr-holder.png) no-repeat;
    }
    .usr-holder img{
        margin:6px 0 0 -3px;
        width: 146px;
        height: 178px;
    }
</style>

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

             <div class="content-page">
            <!-- Start content -->
                <div class="content">
                    <div class="container"><br/>
                        <div class="row">
                            <div class="col-md-12">
                                <div class="card-box">
                                    <div class="" >
                                        <section class="">
                                            <div class="panel-body">
                                                <?php $query2=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from status_maintenance where id='".$f['user_plan']."'"));?>
                                                <div id="printablediv">
                                                    <div class="" id="mydiv">
                                                        <div class="id-logo">
                                                            <img src="images/logo.png" alt="" style="width:100px;" />
                                                        </div>
                                                        <div class="clearfix"></div>
                                                        
                                                        <div class="hewedu">
                                                            <h3> JD Dreams Pvt. Ltd.</h3>
                                                        </div>
                                                        
                                                        <div class="usr-holder">
                                                            <?php if($f['image']!=''){?>
                                                            <img src="../dashboard/images/<?php echo $f['image']; ?>" alt="" />
                                                            <?php }else{?>
                                                            <img src="../dashboard/images/1510224660main_avatar_04.png" alt="" />
                                                            <?php } ?>
                                                        </div>
                                                        
                                                        <div class="name-block"><br>
                                                            <h3 class="uname"><b><?php echo strtoupper($f['designation']); ?></b></h3>
                                                            <p><b>ID : <?php echo $f['user_id']; ?></b></p>
                                                            <p><b>Name : <?php echo ucwords(strtolower($f['first_name'])); ?></b></p>
                                                            <p><b>Contact : <?php echo $f['telephone']; ?></b></p>
                                                            <p><b>Email : <?php echo $f['email']; ?></b></p>
                                                        </div>
                                                        <div class="clearfix"></div>
                                                    </div>
                                                </div><br/>
                                                <div class="pull-left">
                                                    <button class="btn btn-primary hidden-print" id="print" style="float:right;" onclick="javascript:printDiv('printablediv')"><span  aria-hidden="true"></span> Print</button>
                                                </div>
                                            </div>
                                        </section>
                                    </div>
                                    <script language="javascript" type="text/javascript">
                                        function printDiv(divID) {
                                            var divElements = document.getElementById(divID).innerHTML;
                                            var oldPage = document.body.innerHTML;
                                            document.body.innerHTML = 
                                              "<html><head><title></title></head><body>" + 
                                              divElements + "</body>";
                                              window.print();
                                              document.body.innerHTML = oldPage;
                                               location.reload();
                                        }
                                    </script> 
                                </div>
                            </div>
                        </div>
                        <!-- end row -->
                    </div> <!-- container -->
                    <?php  include("includes/footer.php"); ?>
                </div>
            </div>
           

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