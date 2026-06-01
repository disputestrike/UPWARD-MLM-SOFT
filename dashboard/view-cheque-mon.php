<?php include("includes/header.php");?>

<?php  
if(isset($_POST['modify']))
{
  //$url=$_GET['url'];
    $idd=mysqli_real_escape_string($GLOBALS['___mysqli_ston'],$_GET['id']);
$filename12 = time()."main_".$_FILES["uploadedfile"]["name"];
move_uploaded_file($_FILES["uploadedfile"]["tmp_name"],"images/" .$filename12);
mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set image='$filename12' where user_id='$userid'");
header("location:view-cheque-mon.php?id=$idd&msg=Member Profile Photo Updated Successfully !");  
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
$q12=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM closing_credit_debit WHERE id='".$id."' "));
$aa=$q12['receive_date'];
 $abc= date("m", strtotime($aa));

$date=date("Y-".$abc."-01");
$date1=date("Y-".$abc."-31");
$q1=mysqli_query($GLOBALS['___mysqli_ston'],"SELECT SUM(retail_incentive) as ri,SUM(binary_income) as bi,SUM(designation_bonus) as ci, SUM(royality_income) as di,SUM(travel_fund) as ei,SUM(car_fund_income) as fi,SUM(property_fund) as gi,SUM(credit_amt) as hi FROM closing_credit_debit WHERE user_id='".$f['user_id']."' AND receive_date BETWEEN '".$date."' AND '".$date1."'");
$data=mysqli_fetch_array($q1);

?>
                      

                        <div class="row">
                            <div class="col-md-7 col-sm-10 center-block" style="float:none;">
                                <!-- Personal-Information -->
                                <div class="panel panel-default">
                                    <div class="panel-heading text-center">
                                        <h3>Monthly Income</h3>
                                        <h4><?php echo date('M Y',strtotime($date)); ?></h4>
                                    </div>

                                    <div class="panel-body">
                                        <div class="text-left">

                                            <div class="panel-body">
                                                <?php //if(!empty($f['image'])){ ?>
                                             <!--    <div class="img-left"><img src="images/<?php echo $f['image'];?>" alt="" /></div> -->
                                                <?php //}else{?>
                                               <!--  <div class="img-left"><img src="images/1510224660main_avatar_04.png" alt="" /></div>  -->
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
                                                            <td class="text-right"><?php echo !empty($data['ri'])?number_format(($data['ri']/0.95),2):'0';?></td>
                                                        </tr>
                                                        <tr>
                                                            <td>Group Incentive</td>
                                                            <td class="text-right"><?php echo !empty($data['bi'])?number_format(($data['bi']/0.95),2):'0';?></td>
                                                        </tr>
                                                        <tr>
                                                            <td>Designation Bonus</td>
                                                            <td class="text-right"><?php echo !empty($data['ci'])?number_format(($data['ci']/0.95),2):'0';?></td>
                                                        </tr>
                                                        <tr>
                                                            <td>R&D Bonus</td>
                                                            <td class="text-right"><?php echo !empty($data['di'])?number_format(($data['di']/0.95),2):'0';?></td>
                                                        </tr>
                                                        <tr>
                                                            <td>Trip Fund</td>
                                                            <td class="text-right"><?php echo !empty($data['ei'])?number_format(($data['ei']/0.95),2):'0';?></td>
                                                        </tr>
                                                        <tr>
                                                            <td>Vehicle Fund</td>
                                                            <td class="text-right"><?php echo !empty($data['fi'])?number_format(($data['fi']/0.95),2):'0';?></td>
                                                        </tr>
                                                        <tr>
                                                            <td>Property Fund</td>
                                                            <td class="text-right"><?php echo !empty($data['gi'])?number_format(($data['gi']/0.95),2):'0';?></td>
                                                        </tr>
                                                        <tr>
                                                            <td><h4>Total</h4></td>
                                                            <td class="text-right"><h4><?php echo !empty($data['hi'])?number_format(($data['hi']/0.95),2):'0';?></h4></td>
                                                        </tr>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- <ul class="social-links list-inline m-t-20 m-b-0">
                                            <li>
                                                <a title="" data-placement="top" data-toggle="tooltip" class="tooltips" href="" data-original-title="Facebook"><i class="fa fa-facebook"></i></a>
                                            </li>
                                            <li>
                                                <a title="" data-placement="top" data-toggle="tooltip" class="tooltips" href="" data-original-title="Twitter"><i class="fa fa-twitter"></i></a>
                                            </li>
                                            <li>
                                                <a title="" data-placement="top" data-toggle="tooltip" class="tooltips" href="" data-original-title="Skype"><i class="fa fa-skype"></i></a>
                                            </li>
                                        </ul> -->
                                    </div>
                                </div>
                                <!-- Personal-Information -->

                             <!--    <div class="card-box ribbon-box">
                                    <div class="ribbon ribbon-primary">Messages</div>
                                    <div class="clearfix"></div>
                                    <div class="inbox-widget">
                                        <a href="#">
                                            <div class="inbox-item">
                                                <div class="inbox-item-img"><img src="./images/avatar-2.jpg" class="img-circle" alt=""></div>
                                                <p class="inbox-item-author">Tomaslau</p>
                                                <p class="inbox-item-text">I've finished it! See you so...</p>
                                                <p class="inbox-item-date m-t-10">
                                                    <button type="button" class="btn btn-icon btn-xs waves-effect waves-light btn-success"> Reply </button>
                                                </p>
                                            </div>
                                        </a>
                                        <a href="#">
                                            <div class="inbox-item">
                                                <div class="inbox-item-img"><img src="./images/avatar-3.jpg" class="img-circle" alt=""></div>
                                                <p class="inbox-item-author">Stillnotdavid</p>
                                                <p class="inbox-item-text">This theme is awesome!</p>
                                                <p class="inbox-item-date m-t-10">
                                                    <button type="button" class="btn btn-icon btn-xs waves-effect waves-light btn-success"> Reply </button>
                                                </p>
                                            </div>
                                        </a>
                                        <a href="#">
                                            <div class="inbox-item">
                                                <div class="inbox-item-img"><img src="./images/avatar-4.jpg" class="img-circle" alt=""></div>
                                                <p class="inbox-item-author">Kurafire</p>
                                                <p class="inbox-item-text">Nice to meet you</p>
                                                <p class="inbox-item-date m-t-10">
                                                    <button type="button" class="btn btn-icon btn-xs waves-effect waves-light btn-success"> Reply </button>
                                                </p>
                                            </div>
                                        </a>

                                        <a href="#">
                                            <div class="inbox-item">
                                                <div class="inbox-item-img"><img src="./images/avatar-5.jpg" class="img-circle" alt=""></div>
                                                <p class="inbox-item-author">Shahedk</p>
                                                <p class="inbox-item-text">Hey! there I'm available...</p>
                                                <p class="inbox-item-date m-t-10">
                                                    <button type="button" class="btn btn-icon btn-xs waves-effect waves-light btn-success"> Reply </button>
                                                </p>
                                            </div>
                                        </a>
                                        <a href="#">
                                            <div class="inbox-item">
                                                <div class="inbox-item-img"><img src="./images/avatar-6.jpg" class="img-circle" alt=""></div>
                                                <p class="inbox-item-author">Adhamdannaway</p>
                                                <p class="inbox-item-text">This theme is awesome!</p>
                                                <p class="inbox-item-date m-t-10">
                                                    <button type="button" class="btn btn-icon btn-xs waves-effect waves-light btn-success"> Reply </button>
                                                </p>
                                            </div>
                                        </a>
                                    </div>
                                </div>
 -->
                            </div>



              </section>

</form>

                                <!-- <div class="row">

                                    <div class="col-sm-4">
                                        <div class="card-box widget-box-four">
                                            <div id="dashboard-1" class="widget-box-four-chart"></div>
                                            <div class="wigdet-four-content pull-left">
                                                <h4 class="m-t-0 font-16 m-b-5 text-overflow" title="Total Revenue">Total Revenue</h4>
                                                <p class="font-secondary text-muted">Jan - Apr 2017</p>
                                                <h3 class="m-b-0 m-t-20"><span>$</span> <span data-plugin="counterup">1,28,5960</span></h3>
                                            </div>
                                            <div class="clearfix"></div>
                                        </div>
                                    </div><!- end col -->

                                    <!-- <div class="col-sm-4">
                                        <div class="card-box widget-box-four">
                                            <div id="dashboard-2" class="widget-box-four-chart"></div>
                                            <div class="wigdet-four-content pull-left">
                                                <h4 class="m-t-0 font-16 m-b-5 text-overflow" title="Total Unique Visitors">Total Unique Visitors</h4>
                                                <p class="font-secondary text-muted">Jan - Apr 2017</p>
                                                <h3 class="m-b-0 m-t-20"><span>$</span> <span data-plugin="counterup">1,28,5960</span></h3>
                                            </div>
                                            <div class="clearfix"></div>
                                        </div>
                                    </div> --><!-- end col -->

                                    <!-- <div class="col-sm-4">
                                        <div class="card-box widget-box-four">
                                            <div id="dashboard-3" class="widget-box-four-chart"></div>
                                            <div class="wigdet-four-content pull-left">
                                                <h4 class="m-t-0 font-16 m-b-5 text-overflow" title="Number of Transactions">Number of Transactions</h4>
                                                <p class="font-secondary text-muted">Jan - Apr 2017</p>
                                                <h3 class="m-b-0 m-t-20"><span>$</span> <span data-plugin="counterup">1,28,5960</span></h3>
                                            </div>
                                            <div class="clearfix"></div>
                                        </div>
                                    </div> --><!-- end col -->

                                </div>
                                <!-- end row -->


                                <!-- <div class="panel panel-default">
                                    <div class="panel-heading">
                                        <h3 class="panel-title">Experience</h3>
                                    </div>
                                    <div class="panel-body">
                                        <div class="">
                                            <h5 class="text-custom m-b-5">Lead designer / Developer</h5>
                                            <p class="m-b-0">websitename.com</p>
                                            <p><b>2010-2015</b></p>

                                            <p class="text-muted font-13 m-b-0">Lorem Ipsum is simply dummy text
                                                of the printing and typesetting industry. Lorem Ipsum has
                                                been the industry's standard dummy text ever since the
                                                1500s, when an unknown printer took a galley of type and
                                                scrambled it to make a type specimen book.
                                            </p>
                                        </div>

                                        <hr>

                                        <div class="">
                                            <h5 class="text-custom m-b-5">Senior Graphic Designer</h5>
                                            <p class="m-b-0">coderthemes.com</p>
                                            <p><b>2007-2009</b></p>

                                            <p class="text-muted font-13">Lorem Ipsum is simply dummy text
                                                of the printing and typesetting industry. Lorem Ipsum has
                                                been the industry's standard dummy text ever since the
                                                1500s, when an unknown printer took a galley of type and
                                                scrambled it to make a type specimen book.
                                            </p>
                                        </div>

                                    </div>
                                </div> -->

                                <!-- <div class="card-box">
                                    <div class="table-responsive">
                                        <table class="table m-b-0">
                                            <thead>
                                            <tr>
                                                <th>#</th>
                                                <th>Project Name</th>
                                                <th>Start Date</th>
                                                <th>Due Date</th>
                                                <th>Status</th>
                                                <th>Assign</th>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            <tr>
                                                <td>1</td>
                                                <td>Tme Network Admin</td>
                                                <td>01/01/2015</td>
                                                <td>07/05/2015</td>
                                                <td><span class="label label-info">Work in Progress</span></td>
                                                <td>Coderthemes</td>
                                            </tr>
                                            <tr>
                                                <td>2</td>
                                                <td>Tme Network Frontend</td>
                                                <td>01/01/2015</td>
                                                <td>07/05/2015</td>
                                                <td><span class="label label-success">Pending</span></td>
                                                <td>Coderthemes</td>
                                            </tr>
                                            <tr>
                                                <td>3</td>
                                                <td>Tme Network Admin</td>
                                                <td>01/01/2015</td>
                                                <td>07/05/2015</td>
                                                <td><span class="label label-pink">Done</span></td>
                                                <td>Coderthemes</td>
                                            </tr>
                                            <tr>
                                                <td>4</td>
                                                <td>Tme Network Frontend</td>
                                                <td>01/01/2015</td>
                                                <td>07/05/2015</td>
                                                <td><span class="label label-purple">Work in Progress</span></td>
                                                <td>Coderthemes</td>
                                            </tr>
                                            <tr>
                                                <td>5</td>
                                                <td>Tme Network Admin</td>
                                                <td>01/01/2015</td>
                                                <td>07/05/2015</td>
                                                <td><span class="label label-warning">Coming soon</span></td>
                                                <td>Coderthemes</td>
                                            </tr>

                                            </tbody>
                                        </table>
                                    </div>
                                </div> -->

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