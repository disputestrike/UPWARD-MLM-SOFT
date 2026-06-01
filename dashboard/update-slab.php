<?php include("includes/header.php");

if(isset($_POST['submit']))
{

$user_plan=$_POST['user_plan'];  
$date = date ("Y-m-d");
$qur = mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set user_rank_name='Affiliate',designation='Affiliate',activation_date='$date',user_plan='$user_plan',self_purchase=(self_purchase+$user_plan) where user_id='".$f['user_id']."'");
$l= 1;

  $upliners=mysqli_query($GLOBALS["___mysqli_ston"], "select * from level_income_binary where down_id='$userid'");
        while($upline=mysqli_fetch_array($upliners))
        {
        $income_id=$upline['income_id'];
        $position=$upline['leg'];
        mysqli_query($GLOBALS["___mysqli_ston"], "insert into manage_bv_history values(NULL,'$income_id','$userid','$l','$user_plan','$position','Package Purchase Amount','$date',CURRENT_TIMESTAMP,'0','$user_plan')");
        
     $l++;
        } 
header("location:update-slab.php?url=$url&msg=Updated Successfully !");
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
  <link rel="stylesheet" href="//code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">
  <link rel="stylesheet" href="/resources/demos/style.css">
 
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
                                    <h4 class="page-title">My Activattion Slab</h4>
                                   
                                    <div class="clearfix"></div>
                                </div>
                            </div>
                        </div>
                        <!-- end row -->

<center><h3 style="color:green;"><?php echo @$_GET['msg'];?></h3></center>
                     
                        <!-- end row -->

                        <div class="row">
                            <div class="col-md-12">
                                <!-- Personal-Information -->
                                <div class="panel panel-default">
                                    <div class="panel-heading">
                                        <h3 class="panel-title">Update Activation Slab</h3>
                                    </div>
                                    <div class="panel-body">
                                       


                                        <div class="text-left">
                                            

                                              <div class="panel-body">

                                       
                  <form name="input" method="post" name="user">

                   

                   


                     <div class="form-group col-md-6 no-left-padding">
                      <label for="exampleInputState">Select Slab:</label>
                      <select class="form-control" name="user_plan" id="exampleInputState" <?php if($f['user_plan']>0){?> disabled  <?php } ?>>
                       
                     <?php if($f['self_purchase']>=15 && $f['self_purchase']<27){?>
                        <option value="15">15 PV</option>
                        <?php } ?>
                            <?php if($f['self_purchase']>=27 && $f['self_purchase']<52){?>
                        <option value="27">27 PV</option>
                            <?php } ?>
                                <?php if($f['self_purchase']>=52 && $f['self_purchase']<100){?>
                        <option value="52">52 PV</option>
                             <?php } ?>
                               <?php if($f['self_purchase']>=100){?>
                           <option value="100">100 PV</option>
                            <?php } ?>
                      </select>       
                    </div>


 

                    <div class="row">
            <div class="col-md-12 ">
               <?php if($f['user_plan']==0 && $f['self_purchase']>=15){?>       
                  <input type="submit" name="submit" value="Update" class="btn btn-primary">
                     <?php } ?>
            </div>
          </div>
                  </form>
                 
                </div>

                                        </div>


                                </div>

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

 <script src="//code.jquery.com/jquery-1.11.3.min.js"></script>
  <script src="//code.jquery.com/jquery-migrate-1.2.1.min.js"></script> 
 <script type="text/javascript" src="http://ajax.googleapis.com/ajax/libs/jquery/1.4.2/jquery.min.js"></script>
<script type="text/javascript" src="https://ajax.googleapis.com/ajax/libs/jqueryui/1.8.9/jquery-ui.js"></script>
<script type="text/javascript">
$(function() {
    $( "#bdate" ).datepicker({
      dateFormat: 'yy-mm-dd',
      changeMonth: true,
      changeYear: true,
    });
});
</script>
    </body>
</html>