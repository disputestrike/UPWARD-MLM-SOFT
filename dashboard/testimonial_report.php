<?php include("includes/header.php");

if(isset($_REQUEST['Search']))
{
  $level=$_REQUEST['level'];

  if($level!='')
{
  $query2.="and level='$level' and pay_status='Unpaid'";   
}

}


?>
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
                  <h4 class="panel-title">View Testimonial Response</h4>
                </header>
                <div class="panel-body">

                  <table class="table datatable">
                    <thead>
                      <tr>
                        <th>S.No</th>
                        <th>Name</th>
                       <!--  <th>Ticket No.</th> -->
                        <th>Subject</th>
                       <!--  <th>Name</th> -->
                        <th>Request Date</th>
                        <th>Status</th>
                        <th>Query</th>
                        <th>Response Date</th>
                        <th>Admin Response</th>
                      </tr>
                    </thead>
                    <tbody>
                     
                     <?php
                      $i=1; 
                      $data=mysqli_query($GLOBALS["___mysqli_ston"], "select * from testimonial where user_id='".$f['user_id']."' ORDER BY id DESC");
                      while($data1=mysqli_fetch_array($data))
                      {
                        $str=mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$data1['user_id']."'");
                        $xy=mysqli_fetch_array($str);
                        //$name=$xy['first_name']." ".$xy['last_name'];
                     ?>

                      <tr>
                        <th scope="row"><?php echo $i;?></th>
                        <td><?php echo $data1['tasktype'];?></td>
                       <!--  <td><?php echo $data1['id'];?></td> -->
                        
                        <td><?php echo $data1['subject'];?></td>
                       
                         <td><?php echo $data1['t_date'];?></td>
                          <td align="center" class="ptext"><?php if($data1['status']==0){ echo "Pending";} else { echo "Responsed";}?></td>
                       <td><?php echo $data1['description'];?></td>
                        <td><?php echo $data1['c_t_date']; ?></td>

                        <td align="center" class="ptext"><?=$data1['response'];?></td>

                      </tr>

                      <?php $i++;} ?>
                     
                    </tbody>
                  </table>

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