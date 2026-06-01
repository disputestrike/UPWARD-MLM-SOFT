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
  <script type="text/javascript" src="ckeditor/ckeditor.js"></script>
    <!-- HTML5 shim and Respond.js IE8 support of HTML5 elements and media queries -->
    <!--[if lt IE 9]>
    <script src="js/html5shiv.js"></script>
    <script src="js/respond.min.js"></script>
    <![endif]-->
     <link rel="stylesheet" href="http://code.jquery.com/ui/1.9.1/themes/base/jquery-ui.css"/>
<script src="http://code.jquery.com/jquery-1.8.2.js"></script>
<script src="http://code.jquery.com/ui/1.9.1/jquery-ui.js"></script>
<script>
$(function() {
    var pickerOpts = {
            dateFormat: $.datepicker.ATOM
    };  
$( "#datepicker" ).datepicker(pickerOpts);
});

$(function() {
    var pickerOpts = {
            dateFormat: $.datepicker.ATOM
    }; 
$( "#datepicker1" ).datepicker(pickerOpts);
});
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
<h3 style="color:red;text-align: center;"><?php echo @$_GET['msg'];?></h3>
                <div class="row">

                    <div class="col-sm-12">

                        <section class="panel">
                            <header class="panel-heading ">
                               Tickets Category
                                    <span class="tools pull-right">
                                    <a class="fa fa-repeat box-refresh" href="javascript:;"></a>
                                    <a class="t-close fa fa-times" href="javascript:;"></a>
                                </span>
                            </header>
                            <div class="table-responsive">
                            

                            <table class="table responsive-data-table table-responsive data-table">
                            <thead>
                            <tr style="text-align:center;">
                                <th style="text-align:center;">
                                    S.No
                                </th>
                                <th style="text-align:center;">
                                   Category
                                </th>
                                <th style="text-align:center;">
                                   New Queries
                                </th>
                                <th style="text-align:center;">
                                    Actions
                                </th>
                            </tr>
                            </thead>
                            <tbody>
                                 
                            <tr style="text-align:center;">
                                <td>1</td>
                                <td>Financial </td>
                                <td style="color:red;">
                                <?php 
                                 $n1=0;
                                 if($admincnt['country']=='All'){
                                    $r1=mysqli_query($GLOBALS['___mysqli_ston'], "select * from tickets where status=0 AND tasktype='Financial'  group by ticket_no ORDER BY t_date ASC");
                                 }else{
                                    $r1=mysqli_query($GLOBALS['___mysqli_ston'], "select tkt.* from tickets tkt inner join user_registration ur on tkt.user_id=ur.user_id where tkt.status=0 AND tkt.tasktype='Financial' $countryand  group by tkt.ticket_no ORDER BY tkt.t_date ASC");
                                 }
                                 
                                while($b1=mysqli_fetch_array($r1))
                                { 
                                
                                    $ro1=mysqli_query($GLOBALS['___mysqli_ston'], "select * from tickets where ticket_no='".$b1['ticket_no']."' ORDER BY priority DESC LIMIT 1");
                                    $res1=mysqli_fetch_array($ro1);
                                    if ($res1['description']!=''){ $n1++; }
                                 }
                                echo $n1;
                                
                                ?>
                                </td>
                                <td><a href="open-ticket-manage.php?cat=1">View</a></td>
                            </tr>
                            <tr style="text-align:center;">
                                <td>2</td>
                                <td>Technical </td>
                                <td style="color:red;">
                                <?php 
                                $n2=0;
                                    if($admincnt['country']=='All'){
                                    $r2=mysqli_query($GLOBALS['___mysqli_ston'], "select * from tickets where status=0 AND tasktype='Technical'  group by ticket_no ORDER BY t_date ASC");
                                 }else{
                                    $r2=mysqli_query($GLOBALS['___mysqli_ston'], "select tkt.* from tickets tkt inner join user_registration ur on tkt.user_id=ur.user_id where tkt.status=0 AND tkt.tasktype='Technical' $countryand  group by tkt.ticket_no ORDER BY tkt.t_date ASC");
                                 }
                                 
                                while($b2=mysqli_fetch_array($r2))
                                { 
                                
                                    $ro2=mysqli_query($GLOBALS['___mysqli_ston'], "select * from tickets where ticket_no='".$b2['ticket_no']."' ORDER BY priority DESC LIMIT 1");
                                    $res2=mysqli_fetch_array($ro2);
                                    if ($res2['description']!=''){ $n2++; }
                                 }
                                echo $n2;
                                
                                ?>
                                 </td>
                                <td><a href="open-ticket-manage.php?cat=2">View</a></td>
                            </tr>
                            <tr style="text-align:center;">
                                <td>3</td>
                                <td> General</td>
                                <td style="color:red;">
                                <?php 
                                $n3=0;
                                    if($admincnt['country']=='All'){
                                    $r3=mysqli_query($GLOBALS['___mysqli_ston'], "select * from tickets where status=0 AND tasktype='General'  group by ticket_no ORDER BY t_date ASC");
                                 }else{
                                    $r3=mysqli_query($GLOBALS['___mysqli_ston'], "select tkt.* from tickets tkt inner join user_registration ur on tkt.user_id=ur.user_id where tkt.status=0 AND tkt.tasktype='General' $countryand  group by tkt.ticket_no ORDER BY tkt.t_date ASC");
                                 }
                                 
                                while($b3=mysqli_fetch_array($r3))
                                { 
                                
                                    $ro3=mysqli_query($GLOBALS['___mysqli_ston'], "select * from tickets where ticket_no='".$b3['ticket_no']."' ORDER BY priority DESC LIMIT 1");
                                    $res3=mysqli_fetch_array($ro3);
                                    if ($res3['description']!=''){ $n3++; }
                                 }
                                echo $n3;
                                
                                ?>
                                 </td>
                                <td><a href="open-ticket-manage.php?cat=3">View</a></td>
                            </tr>
                            <tr style="text-align:center;">
                                <td>4</td>
                                <td>Product </td>
                                 <td style="color:red;">
                                <?php 
                                $n4=0;
                               if($admincnt['country']=='All'){
                                $r4=mysqli_query($GLOBALS['___mysqli_ston'], "select * from tickets where status=0 AND tasktype='Product'  group by ticket_no ORDER BY t_date ASC");
                                }else{
                                $r4=mysqli_query($GLOBALS['___mysqli_ston'], "select tkt.* from tickets tkt inner join user_registration ur on tkt.user_id=ur.user_id where tkt.status=0 AND tkt.tasktype='Product' $countryand  group by tkt.ticket_no ORDER BY tkt.t_date ASC");
                                }
                                 
                                 
                                while($b4=mysqli_fetch_array($r4))
                                { 
                                
                                    $ro4=mysqli_query($GLOBALS['___mysqli_ston'], "select * from tickets where ticket_no='".$b4['ticket_no']."' ORDER BY priority DESC LIMIT 1");
                                    $res4=mysqli_fetch_array($ro4);
                                    if ($res4['description']!=''){ $n4++; }
                                 }
                                echo $n4;
                                
                                ?>
                                 </td>
                                <td><a href="open-ticket-manage.php?cat=4">View</a></td>
                            </tr>
                            <tr style="text-align:center;">
                                <td>5</td>
                                <td>Others </td>
                                 <td style="color:red;">
                                <?php 
                                $n5=0;
                                if($admincnt['country']=='All'){
                                $r5=mysqli_query($GLOBALS['___mysqli_ston'], "select * from tickets where status=0 AND tasktype='Others'  group by ticket_no ORDER BY t_date ASC");
                                }else{
                                $r5=mysqli_query($GLOBALS['___mysqli_ston'], "select tkt.* from tickets tkt inner join user_registration ur on tkt.user_id=ur.user_id where tkt.status=0 AND tkt.tasktype='Others' $countryand  group by tkt.ticket_no ORDER BY tkt.t_date ASC");
                                }
                                 
                                 
                                while($b5=mysqli_fetch_array($r5))
                                { 
                                
                                    $ro5=mysqli_query($GLOBALS['___mysqli_ston'], "select * from tickets where ticket_no='".$b5['ticket_no']."' ORDER BY priority DESC LIMIT 1");
                                    $res5=mysqli_fetch_array($ro5);
                                    if ($res5['description']!=''){ $n5++; }
                                 }
                                echo $n5;
                                
                                ?>
                                 </td>
                                <td><a href="open-ticket-manage.php?cat=5">View</a></td>
                            </tr>
                            
                            </tbody>
                            </table>
                          
                        </section>
                    </div>

                </div>

            </div>
            <!--body wrapper end-->

<script>
                                // Replace the <textarea id="editor1"> with a CKEditor
                                // instance, using default configuration.
                                CKEDITOR.replace( 'editor1',
                                {
                                    filebrowserBrowseUrl : 'ckeditor/ckfinder/ckfinder.html',
                                    filebrowserImageBrowseUrl : 'ckeditor/ckfinder/ckfinder.html?type=Images',
                                    filebrowserFlashBrowseUrl : 'ckeditor/ckfinder/ckfinder.html?type=Flash',
                                    filebrowserUploadUrl : 'ckeditor/ckfinder/core/connector/php/connector.php?command=QuickUpload&type=Files',
                                    filebrowserImageUploadUrl : 'ckeditor/ckfinder/core/connector/php/connector.php?command=QuickUpload&type=Images',
                                    filebrowserFlashUploadUrl : 'ckeditor/ckfinder/core/connector/php/connector.php?command=QuickUpload&type=Flash',
                                    filebrowserWindowWidth : '1000',
                                    filebrowserWindowHeight : '700'
                                });
                            </script>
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