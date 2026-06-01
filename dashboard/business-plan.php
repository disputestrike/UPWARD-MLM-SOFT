<?php include("includes/header.php");

if(isset($_POST['submit']))
{
$first_name5=$_POST['first_name5'];
$url=$_GET['url'];



  if($first_name5!=$f['t_code'])
  {
    header("location:extras-profile.php?url=$url&msg=Transcation Password do not match !");
     exit; 
  }
  else
  {
    header("location:$url?url=$url");
     exit; 
  }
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

                        <div class="row">
                            <div class="col-xs-12">
                                <div class="page-title-box">
                                    <h4 class="page-title">
                                        Business Plan
                                    </h4>
                                   
                                    <div class="clearfix"></div>
                                </div>
                            </div>
                        </div>
                        <!-- end row -->

                        <div class="row">
                            <div class="col-md-12">
                                <!-- Personal-Information -->
                                <div class="panel panel-default">
                                    <div class="panel-body">
                                        <div class="text-left">
                                            <div class="panel-body">
                                                <h3 class="bluetext">Business Plan</h3>

                                                <h4 class="greentext">Definitions</h4>

                                                <p><b>PP:</b> Personal points (points accumulated by self purchase)</p>
                                                <p><b>BP:</b> Bonus points {point accumulated by sales (when a retailer becomes associate) from self and team}</p>
                                                <p><b>Retailer:</b> Free Signup</p>
                                                <p><b>Associate:</b> when retailer purchase product of at least 10000 PP (a retailer will have a period of 15 days from the date of registration to become associate otherwise his position will be disabled)</p>
                                                <p><b>TED:</b> company’s turnover eligible for Distribution.</p>
                                                <p><b>Cycle:</b> 8 associates in 1:1 &nbsp; <b>Orbit:</b> 50 associates in 1:1</p>

                                                <h4 class="bluetext">Income Plan:</h4>

                                                <p><b>1. Retail incentive:</b> 2.5% of direct sale amount excluding taxes. It is for retailers & associates.</p>
                                                <p><b>2. Self purchase profit:</b> 5-15% discount on dealer price depending upon designation and 10% cashback (of dealer price) in wallet redeemable only on purchases. It is only for associates.</p>
                                                <p>Discount Slab:</p>
                                                <p>5%: Associate</p>
                                                <p>8%: Pearl associate</p>
                                                <p>10%: Sapphire associate</p>
                                                <p>12%: Star associate & Emerald Leader</p>
                                                <p>15% : Platinum Leader and above</p>
                                                <p><b>3. Group incentive</b></p>
                                                <p>It will be calculated by taking BP from both sides in 1:1</p>
                                                <h4 class="greentext">First orbit:</h4>
                                                <div class="table-responsive">
                                                    <table class="table table-bordered table-hover table-striped">
                                                        <tr>
                                                            <th>Team</th>
                                                            <th>BP</th>
                                                            <th>Incentive</th>
                                                            <th>Income(in RS.)</th>
                                                        </tr>
                                                        <tr>
                                                            <td>0-2</td>
                                                            <td>20000</td>
                                                            <td>5%</td>
                                                            <td>1000</td>
                                                        </tr>
                                                        <tr>
                                                            <td>2-4</td>
                                                            <td>20000</td>
                                                            <td>5%</td>
                                                            <td>1000</td>
                                                        </tr>
                                                        <tr>
                                                            <td>4-6</td>
                                                            <td>20000</td>
                                                            <td>5%</td>
                                                            <td>1000</td>
                                                        </tr>
                                                        <tr>
                                                            <td>6-8</td>
                                                            <td>20000</td>
                                                            <td>5%</td>
                                                            <td>1000</td>
                                                        </tr>
                                                        <tr>
                                                            <td>6-8</td>
                                                            <td>20000</td>
                                                            <td>5%</td>
                                                            <td>1000</td>
                                                        </tr>
                                                        <tr>
                                                            <td>8-16</td>
                                                            <td>80000</td>
                                                            <td>5%</td>
                                                            <td>4000</td>
                                                        </tr>
                                                        <tr>
                                                            <td>16-24</td>
                                                            <td>80000</td>
                                                            <td>5%</td>
                                                            <td>4000</td>
                                                        </tr>
                                                        <tr>
                                                            <td>24-32</td>
                                                            <td>80000</td>
                                                            <td>5%</td>
                                                            <td>4000</td>
                                                        </tr>
                                                        <tr>
                                                            <td>32-40</td>
                                                            <td>80000</td>
                                                            <td>5%</td>
                                                            <td>4000</td>
                                                        </tr>
                                                        <tr>
                                                            <td>40-48</td>
                                                            <td>80000</td>
                                                            <td>5%</td>
                                                            <td>4000</td>
                                                        </tr>
                                                        <tr>
                                                            <td>48-50</td>
                                                            <td>20000</td>
                                                            <td>5%</td>
                                                            <td>1000</td>
                                                        </tr>
                                                    </table>
                                                </div><br />

                                                <h4 class="greentext">Second Orbit:</h4>

                                                <div class="table-responsive">
                                                    <table class="table table-bordered table-hover table-striped">
                                                        <tr>
                                                            <th>Team</th>
                                                            <th>BP</th>
                                                            <th>Incentive</th>
                                                            <th>Income(in RS.)</th>
                                                        </tr>
                                                        <tr>
                                                            <td>50-58</td>
                                                            <td>80000</td>
                                                            <td>5%</td>
                                                            <td>4000</td>
                                                        </tr>
                                                        <tr>
                                                            <td>58-66</td>
                                                            <td>80000</td>
                                                            <td>5%</td>
                                                            <td>4000</td>
                                                        </tr>
                                                        <tr>
                                                            <td>66-74</td>
                                                            <td>80000</td>
                                                            <td>5%</td>
                                                            <td>4000</td>
                                                        </tr>
                                                        <tr>
                                                            <td>74-82</td>
                                                            <td>80000</td>
                                                            <td>5%</td>
                                                            <td>4000</td>
                                                        </tr>
                                                        <tr>
                                                            <td>82-90</td>
                                                            <td>80000</td>
                                                            <td>5%</td>
                                                            <td>4000</td>
                                                        </tr>
                                                        <tr>
                                                            <td>90-98</td>
                                                            <td>80000</td>
                                                            <td>5%</td>
                                                            <td>4000</td>
                                                        </tr>
                                                        <tr>
                                                            <td>98-100</td>
                                                            <td>20000</td>
                                                            <td>5%</td>
                                                            <td>1000</td>
                                                        </tr>
                                                    </table>
                                                </div><br />

                                                <p>From now on, plan of second orbit will be executed.</p>

                                                <h4 class="bluetext">4. Designation Bonus (total 4% of weekly TED)</h4>

                                                <div class="table-responsive">
                                                    <table class="table table-bordered table-hover table-striped">
                                                        <tr>
                                                            <td><b>Pearl Associate:</b> 0.25% of TED</td>
                                                            <td><b>Sapphire Associate:</b> 0.25% of TED</td>
                                                        </tr>
                                                        <tr>
                                                            <td><b>Star Associate:</b> 0.5% of TED</td>
                                                            <td><b>Emerald Leader:</b> 0.5% of TED</td>
                                                        </tr>
                                                        <tr>
                                                            <td><b>Platinum Leader:</b> 0.75% of TED</td>
                                                            <td><b>Ambassador:</b> 0.75% of TED</td>
                                                        </tr>
                                                        <tr>
                                                            <td colspan="2"><b>Crown Ambassador:</b> 1% of TED</td>
                                                        </tr>
                                                    </table>
                                                </div><br />

                                                <h4 class="bluetext">5. Royalty Income</h4>

                                                <p><b>Royalty club:</b> 1% of weekly TED</p>

                                                <p><b>Super Royalty Club:</b> 1% of weekly TED</p>

                                                <p><b>R&D Club:</b> 1% of weekly TED</p>

                                                <h4 class="bluetext">6. Travel Fund: (1% of weekly TED)</h4>

                                                <p>Eligibility designation: <b>Sapphire Associate and above</b></p>

                                                <p>It can only be used in company’s organized Trip. Total available amount can be seen in Dashboard.</p>

                                                <h4 class="bluetext">7. Car Fund: (1% of weekly TED)</h4>

                                                <p>Eligibility designation: <b>Star Associate and above</b></p>

                                                <p>It can be used in purchasing car. Total available amount can be seen in Dashboard.</p>

                                                <h4 class="bluetext">8. Property Fund: (1% of weekly TED)</h4>

                                                <p>Eligibility designation: <b>Platinum Leader and above</b></p>

                                                <p>It can be used in purchasing property. Total available amount can be seen in Dashboard.</p>

                                                <h4 class="bluetext">9. Security</h4>

                                                <p><b>Medical insurance (self only)</b> (upto rs200000) Eligibility : <b>Star Associate</b></p>

                                                <p><b>Full Family Medical insurance</b> (upto rs500000) Eligibility : <b>Emerald Leader and above</b></p>

                                                <p><b>Life Term Insurance(Self) (1Crore)</b> Eligibility : <b>Platinum Leader and above</b></p>

                                                <p><b>Note: income in point 4-8 will be given only if anybody is having income from point 3.</b></p>

                                                <h4 class="bluetext">10. Designations</h4>

                                                <p><b>Pearl Associate:</b> who have earned commission of atleast first orbit.</p>

                                                <p><b>Sapphire Associate:</b> who have at least one Pearl Associate in both left and right organisations</p>

                                                <p><b>Star Associate:</b> who have at least one Sapphire Associate in both left and right organisations</p>

                                                <p><b>Emerald Leader:</b> who have at least one Star Associate in both left and right organizations</p>

                                                <p><b>Platinum Leader:</b> who have at least one Emerald Leader in both left and right organizations, also he/she must have earned a group incentive (income from point no 3) of atleast rs50000 for atleast 4 consecutive weeks.</p>

                                                <p><b>Ambassador:</b> who have at least one Platinum Leader in both left and right organizations, also he/she must have earned a group incentive (income from point no 3) of atleast rs100000 for atleast 4 consecutive weeks.</p>

                                                <p><b>Crown Ambassador:</b> who have at least Ambassador in both left and right organizations, also he/she must have earned a group incentive (income from point no 3) of atleast rs250000 for atleast 4 consecutive weeks.</p>

                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Personal-Information -->
                            </div>
                        </div>

                    </div>
                </div>
            </div>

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