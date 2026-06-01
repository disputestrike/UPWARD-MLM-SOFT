<?php include("includes/header.php");?>

<?php  
if(isset($_POST['modify']))
{
  //$url=$_GET['url'];
    $idd=mysqli_real_escape_string($GLOBALS['___mysqli_ston'],$_GET['id']);
$filename12 = time()."main_".$_FILES["uploadedfile"]["name"];
move_uploaded_file($_FILES["uploadedfile"]["tmp_name"],"images/" .$filename12);
mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set image='$filename12' where user_id='$userid'");
header("location:view-cheque(01-10-19).php?id=$idd&msg=Member Profile Photo Updated Successfully !");  
}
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
        <link href="css/bootstrap.min.css" rel="stylesheet" type="text/css" />
        <link href="css/core.css" rel="stylesheet" type="text/css" />
        <link href="css/components.css" rel="stylesheet" type="text/css" />
        <link href="css/icons.css" rel="stylesheet" type="text/css" />
        <link href="css/pages.css" rel="stylesheet" type="text/css" />
        <link href="css/menu.css" rel="stylesheet" type="text/css" />
        <link href="css/responsive.css" rel="stylesheet" type="text/css" />
        <link rel="stylesheet" type="text/css" href="css/normalize.css" />
        <link rel="stylesheet" type="text/css" href="css/demo.css" />
        <link rel="stylesheet" type="text/css" href="css/component.css" />

        <script src="js/modernizr.min.js"></script>
        <style type="text/css">
        .panel-heading{
            background:#05818b !important;
        }
        .panel-heading h3{
            color: #fff;
        }
        .panel-heading h4{
            color: #fff;
        }
        .panel-heading{
            padding: 3px 20px;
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
                    <div class="container">

                        <div class="row">
                            <div class="col-xs-12">
                            </div>
                        </div>
                        <!-- end row -->

<?php
$id=mysqli_real_escape_string($GLOBALS['___mysqli_ston'],$_GET['id']);
$q1=mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM closing_credit_debit WHERE id='".$id."'");
$data=mysqli_fetch_array($q1);

?>
                      

                        <div class="row">
                            <div class="col-md-7 col-sm-10 center-block" style="float:none;">
                                <!-- Personal-Information -->
                                <div class="panel panel-default">
                                    <div class="panel-heading text-center">
                                        <h3>Weekly Income</h3>
                                        <h4>Date <?php echo $data['receive_date'];?></h4>
                                    </div>
                                    <div class="panel-body">
                                        <div class="text-left">
                                            <div class="panel-body">
                                                <?php //if(!empty($f['image'])){ ?>
                                              <!--   <div class="img-left"><img src="images/<?php echo $f['image'];?>" alt="" /></div> -->
                                                <?php// }else{?>
                                              <!--   <div class="img-left"><img src="images/1510224660main_avatar_04.png" alt="" /></div> -->
                                          <div class="col-sm-6">
                                            <span class="pull-left m-r-15"><img src="<?php echo $userimage;?>" alt="" class="thumb-lg img-circle"></span>
                                            <div class="media-body">

                                                <form name="image" method="post" enctype="multipart/form-data">

                                                <input type="file" name="uploadedfile" id="file-1" class="inputfile inputfile-1" />
                                                <label for="file-1"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="17" viewBox="0 0 20 17"><path d="M10 0l-5.2 4.9h3.3v5.1h3.8v-5.1h3.3l-5.2-4.9zm9.3 11.5l-3.2-2.1h-2l3.4 2.6h-3.5c-.1 0-.2.1-.2.1l-.8 2.3h-6l-.8-2.2c-.1-.1-.1-.2-.2-.2h-3.6l3.4-2.6h-2l-3.2 2.1c-.4.3-.7 1-.6 1.5l.6 3.1c.1.5.7.9 1.2.9h16.3c.6 0 1.1-.4 1.3-.9l.6-3.1c.1-.5-.2-1.2-.7-1.5z"/></svg></label>
                   
                                                <button type="submit" name="modify" class="btn btn-success btn-xs waves-effect waves-light">

                                                    <i class="mdi mdi-account-settings-variant m-r-5"></i> Change Avatar
                                                </button>
                                                </form>
                                            </div>
                                        </div> 
                                                <?php// }?>
                                                <div class="namede">
                                                    <h3><?php echo $f['first_name'].' '.$f['last_name'];?></h3>
                                                    <h4><?php echo $f['designation'];?></h4>
                                                </div></br> </br> </br> 
                                                <div class="rrlogo">
                                                    <img src="images/logo.png" alt="" />
                                                </div>
                                                <div class="clearfix"></div>
                                                <hr />

                                                <div class="det"><h3>Details</h3>
                                                <div class="table-responsive">
                                                    <table class="table">
                                                        <tr>
                                                            <td>Retail Incentive</td>
                                                            <td class="text-right"><?php echo !empty($data['retail_incentive'])?number_format(($data['retail_incentive']/0.95),2):'0';?></td>
                                                        </tr>
                                                        <tr>
                                                            <td>Group Incentive</td>
                                                            <td class="text-right"><?php echo !empty($data['binary_income'])?number_format(($data['binary_income']/0.95),2):'0';?></td>
                                                        </tr>
                                                        <tr>
                                                            <td>Designation Bonus</td>
                                                            <td class="text-right"><?php echo !empty($data['designation_bonus'])?number_format(($data['designation_bonus']/0.95),2):'0';?></td>
                                                        </tr>
                                                        <tr>
                                                            <td>R&D Bonus</td>
                                                            <td class="text-right"><?php echo !empty($data['royality_income'])?number_format(($data['royality_income']/0.95),2):'0';?></td>
                                                        </tr>
                                                        <tr>
                                                            <td>Trip Fund</td>
                                                            <td class="text-right"><?php echo !empty($data['travel_fund'])?number_format(($data['travel_fund']/0.95),2):'0';?></td>
                                                        </tr>
                                                        <tr>
                                                            <td>Vehicle Fund</td>
                                                            <td class="text-right"><?php echo !empty($data['car_fund_income'])?number_format(($data['car_fund_income']/0.95),2):'0';?></td>
                                                        </tr>
                                                        <tr>
                                                            <td>Property Fund</td>
                                                            <td class="text-right"><?php echo !empty($data['property_fund'])?number_format(($data['property_fund']/0.95),2):'0';?></td>
                                                        </tr>
                                                        <tr>
                                                            <td><h4>Total</h4></td>
                                                            <td class="text-right"><h4><?php echo !empty($data['credit_amt'])?number_format(($data['credit_amt']/0.95),2):'0';?></h4></td>
                                                        </tr>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Personal-Information -->
                            </div>
                        </section>
                    </form>
                </div>
                                <!-- end row -->


            </div>
            <!-- end col -->

        </div>
        <!-- end row -->

    </div> <!-- container -->

</div> <!-- content -->

<?php  include("includes/footer.php"); ?>
</div>


            <!-- ============================================================== -->
            <!-- End Right content here -->
            <!-- ============================================================== -->


        </div>
        <!-- END wrapper -->

<script src="js/custom-file-input.js"></script>

        <!-- jQuery  -->
        <script src="js/jquery.min.js"></script>
        <script src="js/bootstrap.min.js"></script>
        <script src="js/metisMenu.min.js"></script>
        <script src="js/waves.js"></script>
        <script src="js/jquery.slimscroll.js"></script>

        <!-- Counter js  -->
        <script src="js/jquery.waypoints.min.js"></script>
        <script src="js/jquery.counterup.min.js"></script>

        <!-- Sparkline charts -->
        <script src="js/jquery.sparkline.min.js"></script>
        <script src="js/jquery.profile.js"></script>

        <!-- App js -->
        <script src="js/jquery.core.js"></script>
        <script src="js/jquery.app.js"></script>

    </body>
</html>