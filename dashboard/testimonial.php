<?php include("includes/header.php");?>
<!DOCTYPE html>
<html>
    <head>
        <meta charset="utf-8" />
        <title>Welcome</title>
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
<br>
            <div class="col-md-12">

              <section class="panel panel-primary">
                <header class="panel-heading">
                  <h4 class="panel-title">Testimonial</h4>
                </header>
                <div class="panel-body">
    <form action="testimonial_func.php" method="post" class="form_container left_label" enctype="multipart/form-data">

                <div class="form_grid_12">
                  <label class="field_title">Full name</label>
                  <div class="form_input">
                     <input name="category" type="text" tabindex="1" style="width:100%; border:1px solid #ebebeb; padding:5px;" class="form-control" id="exampleInputAddress" value="<?php echo $f['first_name']."  ".$f['last_name'] ;?>" required />
                  </div>
                </div>
                <BR>
                <div class="form_grid_12">
                  <label class="field_title">Subject</label>
                  <div class="form_input">
                    <input name="filed01" type="text" tabindex="2" style="width:100%; border:1px solid #ebebeb; padding:5px;" class="form-control" id="exampleInputAddress" required/>
                  </div>
                </div>
                <div class="form_grid_12">
                  <label class="field_title">Message </label>
                  <div class="form_input">
                    <textarea name="filed06" style="width:100%; border:1px solid #ebebeb; padding:5px;" class="form-control" id="exampleInputAddress" cols="50" rows="5" tabindex="3" required></textarea>
                  </div>
                </div>

                <div class="form_grid_12">
                  <label class="field_title">Upload Image</label>
                  <div class="form_input">
                   <input type="file" name="uploadedfile" id="exampleInputFile" required>
                  </div>
                </div>

<br>
                <div class="form_grid_12">
                  <div class="form_input">
                    <button type="submit" class="btn btn-primary">Submit</button>
                    <!--<a href="support.php"><button type="button" class="btn btn-primary">Back</button></a>-->
                  </div>
                </div>
            </form>
            </div>
            

              </section>
            

            </div> <!-- /col-md-6 -->

  

          </div>

      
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