<?php include("includes/header.php");?>
<!DOCTYPE html>
<html>
    <head>
        <meta charset="utf-8" />
<?php include("includes/tittle.php");?>
        <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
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

        <style>
u { 
    text-decoration: underline;
}
#mydiv{
  width: 300px;
  min-height:435px;
  margin: 7% auto 0 auto;
  color: #000;
  border: 1px solid #ccc;
    padding: 10px 0;
  border-radius:5px;
  background:#fff url(images/4242737.png);
  background-size:cover;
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
    .photo-block img{
		background:#fff;
        width: 105px;
        height: 105px;
        border:2px solid #ccc;
    }
   .name-block {
    color: #000;
    text-align: left;
    padding:0px 10px;
}
    .name-block h3{
        font-size:23px;
        font-weight:bold;
        color: #000;
        margin-bottom: 0px;
        margin-top: 0px;
        text-align: center;
    }
    .name-block p{
        padding: 0px !important;
    }
    .hewedu h3{
        font-size: 16px;
    font-weight: bold;
    background: #fff;
    /* padding: 8px; */
    padding-bottom: 15px;
    text-transform: capitalize;
    margin: 5px 0px 15px;
    color: #fff;
    border-radius: 30px;
    max-width: 250px;
    margin-left: auto;
    margin-right: auto;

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
        <!-- ============================================================== -->
        <!-- Start right Content here -->
        <!-- ============================================================== -->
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
                                                      <!--  <div class="id-logo">
                                                            <img src="images/logo.png" alt="" style="width:100px;" />
                                                        </div>
                                                        <div class="clearfix"></div>-->
                                                        
                                                      <div class="hewedu" style="padding-bottom: 0px;">
                                                          
                                                           <!-- <h3>
                                                             
                                                               <img src="images/logo.png" class="big-logo">
                                                            </h3>-->
                                                            
                                                            <h3 style="color:black">  <?=WEBSITE?> </h3>
                                                            
                                                        </div>
                                                       <!-- <h4 style="padding-bottom:10px; font-size:15px;">SMART SHOP PVT LTD</h4>-->
                                                        <div class="usr-holder photo-block">
                                                            <?php if($f['image']!=''){?>
                                                            <img src="images/<?php echo $f['image']; ?>" alt="" />
                                                            <?php }else{?>
                                                            <img src="images/profile-icon.png" alt="" />
                                                            <?php } ?>
                                                        </div>
                                                        
                                                        <div class="name-block">
                             
                                                            <!--<h3 class="uname"><b><?php  if($f['rank_name']=='Free User')

                                                            {
            
                                                               echo " ";
                                                            }
            
                                                            else
                                                            {
            
                                                              echo $f['rank_name'];
                                                         
                                                            }
                                                            ?>
                                                            </b></h3>-->
                                                            <p><b>Name : <?php echo ucwords(strtolower($f['first_name'])); ?></b></p>
                                                         <!--   <p><b>Email : <?php echo $f['email']; ?></b></p>-->
                                                           
                                                            <p><b>LogID	 : <?php echo $f['user_id']; ?></b></p>
                                                               <!-- <p><b>Current Level : <?php if($f['rank_name']=='affiliate'){ echo "Fresher";}else{ echo $f['rank_name'];} ?></b></p>-->
                                                             
                                                             <p><b>Address : <?php if($f['address']!=""){ echo $f['address']; }else{ echo "N/A";}?></b></p>
                                                             <p><b>Contact No. : <?php echo $f['telephone']; ?></b></p>
                                                         <!--   <p><b>PAN No. : <?php echo $f['id_no']; ?></b></p>-->
                                                           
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
            <!-- ============================================================== -->
            <!-- End Right content here -->
            <!-- ============================================================== -->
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