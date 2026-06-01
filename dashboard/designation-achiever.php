<?php include("includes/header.php");
$total_associate_left=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT id from user_registration where user_id IN (SELECT down_id FROM level_income_binary WHERE income_id = '".$f['user_id']."' AND leg = 'left') and designation='Associate'"));
 $total_associate_right=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT id from user_registration where user_id IN (SELECT down_id FROM level_income_binary WHERE income_id = '".$f['user_id']."' AND leg = 'right') and  designation='Associate'"));





$total_associate_left_perl=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT id from user_registration where user_id IN (SELECT down_id FROM level_income_binary WHERE income_id = '".$f['user_id']."' AND leg = 'left') and designation='Pearl Associate'"));
 $total_associate_right_perl=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT id from user_registration where user_id IN (SELECT down_id FROM level_income_binary WHERE income_id = '".$f['user_id']."' AND leg = 'right') and  designation='Pearl Associate'")); 


   $total_associate_left_Sapphire=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT id from user_registration where user_id IN (SELECT down_id FROM level_income_binary WHERE income_id = '".$f['user_id']."' AND leg = 'left') and designation='Sapphire Associate'"));
 $total_associate_right_Sapphire=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT id from user_registration where user_id IN (SELECT down_id FROM level_income_binary WHERE income_id = '".$f['user_id']."' AND leg = 'right') and  designation='Sapphire Associate'")); 


  $total_associate_left_Star=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT id from user_registration where user_id IN (SELECT down_id FROM level_income_binary WHERE income_id = '".$f['user_id']."' AND leg = 'left') and designation='Star Associate'"));
 $total_associate_right_Star=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT id from user_registration where user_id IN (SELECT down_id FROM level_income_binary WHERE income_id = '".$f['user_id']."' AND leg = 'right') and  designation='Star Associate'")); 



 $total_associate_left_Emerald=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT id from user_registration where user_id IN (SELECT down_id FROM level_income_binary WHERE income_id = '".$f['user_id']."' AND leg = 'left') and designation='Emerald Leader'"));
 $total_associate_right_Emerald=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT id from user_registration where user_id IN (SELECT down_id FROM level_income_binary WHERE income_id = '".$f['user_id']."' AND leg = 'right') and  designation='Emerald Leader'")); 



 $total_associate_left_Platinum=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT id from user_registration where user_id IN (SELECT down_id FROM level_income_binary WHERE income_id = '".$f['user_id']."' AND leg = 'left') and designation='Platinum Leader'"));
 $total_associate_right_Platinum=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT id from user_registration where user_id IN (SELECT down_id FROM level_income_binary WHERE income_id = '".$f['user_id']."' AND leg = 'right') and  designation='Platinum Leader'")); 


 $total_associate_left_Ambassador=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT id from user_registration where user_id IN (SELECT down_id FROM level_income_binary WHERE income_id = '".$f['user_id']."' AND leg = 'left') and designation='Ambassador'"));
 $total_associate_right_Ambassador=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT id from user_registration where user_id IN (SELECT down_id FROM level_income_binary WHERE income_id = '".$f['user_id']."' AND leg = 'right') and  designation='Ambassador'")); 

?>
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
                    <div class="container">

                       <br/>
                        <!-- end row -->

                      <div class="row">
                            <div class="col-sm-12">
                                <div class="card-box table-responsive">

                                    <h4 class="m-t-0"><b>Designation Achiever




</b></h4>
                                    <p class="text-muted font-14 m-b-30">
                                        
                                    </p>

                                    <table id="datatable-keytable" class="table table-striped table-bordered">
                                   <thead>
                                        <tr>
                                        <th>#</th>
                                            <th>User Id</th>
                        <th>Username</th>
                        <th>Name</th>
                        <th>Designation</th>
                        <th>Level</th>
                        <th>Position</th>
                         <th>Sponsor</th>
                        <th>Registration Date</th>
                         

                                        </tr>
                                        </thead>


                                        <tbody>
                                         <?php
                      $i=1;
                      $data=mysqli_query($GLOBALS["___mysqli_ston"], "select * from level_income_binary where income_id='$userid'");
                      while($data1=mysqli_fetch_array($data))
                      {
                        $data11=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$data1['down_id']."'"));
                        if ($data11['designation']!='Free User')
                        {
                    ?>

                      <tr>
                        <th scope="row"><?php echo $i;?></th>
                        <td><?php echo $data1['down_id'];?></td>
                        <td><?php echo $data11['username'];?></td>
                        <td><?php echo $data11['first_name'].' '.$data11['last_name'];?></td>
                        <td><?php echo $data11['designation'];?></td>
                        <td><?php echo $data1['level'];?></td>
                        <td><?php echo $data1['leg'];?></td>
                        <td> <?php $data112=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$data11['ref_id']."'")); echo $data112['username'];?></td>
                        <td><?php echo $data11['registration_date'];?></td>
                       
                      </tr>

                      <?php $i++;} } ?>
                                        </tbody>
                                    </table>
                                    <table id="datatable-keytable" class="table table-striped table-bordered">
                                        <thead>
                                            <tr>
                                                <?php if($total_associate_left!=0 || $total_associate_right!=0){?>
                                                <th>Designation</th>
                                                <th>Associate</th>
                                                <?php } if($total_associate_left_perl!=0 || $total_associate_right_perl!=0){ ?>
                                                <th>Pearl Associate</th>
                                                <?php } if($total_associate_left_Sapphire!=0 || $total_associate_right_Sapphire!=0){ ?>
                                                <th>Sapphire Associate</th>
                                                <?php } if($total_associate_left_Star!=0 || $total_associate_right_Star!=0){ ?>
                                                <th>Star Associate</th>
                                                <?php } if($total_associate_left_Emerald!=0 || $total_associate_right_Emerald!=0){ ?>
                                                <th>Emerald Leader</th>
                                                <?php } if($total_associate_left_Platinum!=0 || $total_associate_right_Platinum!=0){ ?>
                                                <th>Platinum Leader</th>
                                                <?php } if($total_associate_left_Ambassador!=0 || $total_associate_right_Ambassador!=0){ ?>
                                                <th>Ambassador</th>
                                                <?php } ?>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <?php if($total_associate_left!=0 || $total_associate_right!=0){?>
                                                <td>(Left : Right)</td>
                                                <td><?php echo $total_associate_left.' : '.$total_associate_right;?></td>
                                                <?php } if($total_associate_left_perl!=0 || $total_associate_right_perl!=0){ ?>
                                                <td><?php echo $total_associate_left_perl.' : '.$total_associate_right_perl;?></td>
                                                <?php } if($total_associate_left_Sapphire!=0 || $total_associate_right_Sapphire!=0){ ?>
                                                <td><?php echo $total_associate_left_Sapphire.' : '.$total_associate_right_Sapphire;?></td>
                                                <?php } if($total_associate_left_Star!=0 || $total_associate_right_Star!=0){ ?>
                                                <td><?php echo $total_associate_left_Star.' : '.$total_associate_right_Star;?></td>
                                                <?php } if($total_associate_left_Emerald!=0 || $total_associate_right_Emerald!=0){ ?>
                                                <td><?php echo $total_associate_left_Emerald.' : '.$total_associate_right_Emerald;?></td>
                                                <?php } if($total_associate_left_Platinum!=0 || $total_associate_right_Platinum!=0){ ?>
                                                <td><?php echo $total_associate_left_Platinum.' : '.$total_associate_right_Platinum;?></td>
                                                <?php } if($total_associate_left_Ambassador!=0 || $total_associate_right_Ambassador!=0){ ?>
                                                <td><?php echo $total_associate_left_Ambassador.' : '.$total_associate_right_Ambassador;?></td>
                                                <?php } ?>
                                            </tr>
                                        </tbody>
                                    </table>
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