<?php include("includes/header.php");?>
<!DOCTYPE html>
<html>
    <head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">
        
        <?php include("includes/tittle.php");?>
        <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
        <meta content="A fully featured admin theme which can be used to build CRM, CMS, etc." name="description" />
        <meta content="Coderthemes" name="author" />
        <meta http-equiv="X-UA-Compatible" content="IE=edge" />
        <!-- App css -->
        <link href="css/jquery.dataTables.min.css" rel="stylesheet" type="text/css"/>
        <link href="css/flaticon.css" rel="stylesheet" type="text/css"  />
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
        <!-- Owl Stylesheets -->
        <link rel="stylesheet" href="css/owl.carousel.min.css">
        <link rel="stylesheet" href="css/owl.theme.default.min.css">
        <script src="js/modernizr.min.js"></script>
        <style type="text/css">
        .col-item
        {
            border: 1px solid #E1E1E1;
            border-radius: 5px;
            background: #FFF;
        }
        .col-item .photo img
        {
            margin: 0 auto;
            width: auto;
            max-width: 400px;
            max-height: 172px;
        }

        .col-item .info
        {
            padding: 10px;
            border-radius: 0 0 5px 5px;
            margin-top: 1px;
        }

        .col-item:hover .info {
            background-color: #F5F5DC;
        }
        .col-item .price
        {
            margin-top: 5px;
            margin-bottom: 8px;
        }

        .col-item .price h5
        {
            line-height: 20px;
            margin: 0;
        }

        .price-text-color
        {
            color: #219FD1;
        }

        .col-item .info .rating
        {
            color: #777;
        }

        .col-item .rating
        {
            /*width: 50%;*/
            float: left;
            font-size: 17px;
            text-align: right;
            line-height: 52px;
            margin-bottom: 10px;
            height: 52px;
        }

        .col-item .separator
        {
            border-top: 1px solid #E1E1E1;
        }

        .clear-left
        {
            clear: left;
        }

        .col-item .separator p
        {
            line-height: 20px;
            margin-bottom: 0;
            margin-top: 10px;
            text-align: center;
        }

        .col-item .separator p i
        {
            margin-right: 5px;
        }
        .col-item .btn-add
        {
            width: 50%;
            float: left;
        }

        .col-item .btn-add
        {
            border-right: 1px solid #E1E1E1;
        }

        .col-item .btn-details
        {
            width: 50%;
            float: left;
            padding-left: 10px;
        }
        .controls
        {
            margin-top: 20px;
        }
        [data-slide="prev"]
        {
            margin-right: 10px;
        }


        .margin-bottom-20{
            margin-bottom:20px;
        }

        .px th{
            padding:14px 7px !important;
            background:#ecf0f1;
        }

        .px td{
            padding:25px 10px !important;
            background:#fff;
        }

        .modal-header-primary {
            color:#fff;
            padding:9px 15px;
            border-bottom:1px solid #eee;
            background-color: #428bca;
            -webkit-border-top-left-radius: 5px;
            -webkit-border-top-right-radius: 5px;
            -moz-border-radius-topleft: 5px;
            -moz-border-radius-topright: 5px;
             border-top-left-radius: 5px;
             border-top-right-radius: 5px;
        }

        .scss{
            background:#5cbb5c;
        }
        </style>
    </head>
    <body>
 <?php 
                               if ($_SESSION['mode_name']=='Home Delivery') {
  $data=mysqli_query($GLOBALS['___mysqli_ston'],"select * from eshop_products ");
}else{
    $data=mysqli_query($GLOBALS['___mysqli_ston'],"select * from poc_product where puc='".$_SESSION['puc']."' $qry order by product_id desc");
 }
                                  while($data2=mysqli_fetch_array($data))
                                    { 
                                   if ($data2['qty']>0) {
                    
                              $data1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `eshop_products` where product_id='".$data2['product_id']."'"));
                  
                                    ?>
  <!-- Modal -->
<div class="modal fade" id="pro<?php echo $data1['product_id'];?>" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header modal-header-primary">
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        <h4 class="modal-title" id="myModalLabel" style="color:#fff;">Product Details</h4>
      </div>
      <div class="modal-body">
        
            <table class="table table-bordered table-hover table-striped">
                <tr>
                    <td colspan="2"><center><img src="../cmsadmin/product_images/<?php echo $data1['image']; ?>" class="img-responsive" alt="" style="max-height:200px;" /></center></td>
                </tr>
                <tr>
                    <td><strong>Product Name : </strong></td>
                    <td><?php echo $data1['product_name'];?></td>
                </tr>
               <!--  <tr>
                    <td><strong>Product MRP : </strong></td>
                    <td><?php  echo $data1['price'];?> </td>
                </tr> -->
                 <tr>
                    <td><strong>Product BV : </strong></td>
                    <td><?php  echo $data1['points'];?></td>
                </tr>
                 <tr>
                    <td><strong>Product DP : </strong></td>
                    <td><?php  echo $data1['wholesale_price'];?> </td>
                </tr>
                <tr>
                    <td><strong>Details : </strong></td>
                    <td><?php echo $data1['description'];?></td>
                </tr>
                 <div class="col-md-12"  style="text-align:center;" >
                                                         
                                                
            
            </table>
        
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-primary" data-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<?php } } ?>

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
                          <div class="page-title-box" style="padding: 0 20px;">
                            <div class="row">
                              <div class="col-md-6 col-sm-6">
                                <h4 class="page-title"></h4>
                              </div>
                              <div class="col-md-6 col-sm-6">
                                <ol class="breadcrumb p-0 m-0">
                                  <li><a href="cart-view.php" class="crto"><i class="flaticon-supermarket"></i><span><?php echo $myprocount=mysqli_num_rows(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM purchase_details WHERE user_id='".$f['user_id']."' AND pay_type='' AND pay_mode=''"));?></span></a></li>
                                </ol>
                              </div>
                            </div>
                            <div class="clearfix"></div>
                        </div>
                      </div>
                    </div>

                      <br/>
                        <!-- end row -->
          <div class="row">

            <div class="col-md-12 margin-bottom-30">
              <section class="panel panel-primary">
                <header class="panel-heading">
                  <h4 class="panel-title">Products</h4>
                </header>
                <div class="panel-body">

                    
                    <div class="col-md-9 animateme scrollme" data-when="enter" data-from="0.2" data-to="0" data-crop="false" data-opacity="0" data-scale="0.5" style="opacity: 1; transform: translate3d(0px, 0px, 0px) rotateX(0deg) rotateY(0deg) rotateZ(0deg) scale3d(1, 1, 1);">
                    
                    </div>
                
                    <!--<div class="col-md-3" style="margin-top:-15px;">
                        
                        <div class="controls pull-right">
                            <a class="left fa fa-chevron-left btn btn-primary" href="#carousel-example"
                                data-slide="prev"></a><a class="right fa fa-chevron-right btn btn-primary" href="#carousel-example"
                                    data-slide="next"></a>
                        </div>
                    </div>-->
                


                <div data-ride="carousel" class="carousel slide" id="carousel-example">
                    <!-- Wrapper for slides -->
                    <div class="carousel-inner">
                       
                        <!-- Products List Start -->
                                   <div class="item active">
                        
                                           <div class="row">
                                             <?php 






                                 //    $mycat=is_numeric($_GET['cat_id'])?$_GET['cat_id']:header('location:extras-profile.php?url=index.php');
                               //   $data=mysqli_query($GLOBALS['___mysqli_ston'],"select * from products WHERE status='0' AND category='".$mycat."'");
                                           //  $data=mysqli_query($GLOBALS['___mysqli_ston'],"select * from poc_product where puc='".$_SESSION['puc']."' $qry order by product_id desc");
if ($_SESSION['mode_name']=='Home Delivery') {
  $data=mysqli_query($GLOBALS['___mysqli_ston'],"select * from eshop_products ");
}else{
    $data=mysqli_query($GLOBALS['___mysqli_ston'],"select * from poc_product where puc='".$_SESSION['puc']."' $qry order by product_id desc");
 }

                                  while($data2=mysqli_fetch_array($data))
                                    { 
                                

                    
                              $data1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `eshop_products` where product_id='".$data2['product_id']."'"));
                  
                                    ?>
                                     <form name="add-to-cart" action="cart_update.php" method="post">
                            
                                    <div class="col-md-3 col-sm-6 col-xs-12 margin-bottom-20 animateme scrollme" data-when="enter" data-from="0.2" data-to="0" data-crop="false" data-opacity="0" data-scale="0.5" style="opacity: 1; transform: translate3d(0px, 0px, 0px) rotateX(0deg) rotateY(0deg) rotateZ(0deg) scale3d(1, 1, 1);">
                                    
                                    <div class="col-item animateme scrollme" data-when="enter" data-from="0.2" data-to="0" data-crop="false" data-opacity="0" data-scale="0.5" style="opacity: 1; transform: translate3d(0px, 0px, 0px) rotateX(0deg) rotateY(0deg) rotateZ(0deg) scale3d(1, 1, 1);">
                                        <div class="photo">

                                            <a href="#" data-toggle="modal" data-target="#pro<?php echo $data1['product_id'];?>">
                                              <div class="owl-carousel owl-theme">
                                               
                                                    <div class="item">
                                                      <img alt="a" class="img-responsive" src="../cmsadmin/product_images/<?php echo !empty($data1['actual_image'])?$data1['actual_image']:'1559819669mid_image.png'; ?>" />
                                                    </div>
                                                
                                                    <div class="item">
                                                      <img alt="a" class="img-responsive" src="../cmsadmin/product_images/<?php echo !empty($data1['image'])?$data1['image']:'1559819669mid_image.png'; ?>" />
                                                    </div>
                                                  
                                                    <div class="item">
                                                      <img alt="a" class="img-responsive" src="../cmsadmin/product_images/<?php echo !empty($data1['m_image'])?$data1['m_image']:'1559819669mid_image.png'; ?>" />
                                                    </div>
                                                  
                                                    <div class="item">
                                                      <img alt="a" class="img-responsive" src="../cmsadmin/product_images/<?php echo !empty($data1['l_image'])?$data1['l_image']:'1559819669mid_image.png'; ?>" />
                                                    </div>
                                                  
                                                   

                                              </div>
                                            </a>
                                        </div>
                                        <div class="info" style="min-height:290px;">
                                            <div class="row">
                                                <div class="price col-md-12">
                                                 <div class="col-md-12" style="text-align:center;" >
                                                        <b><?php echo $data1['product_name'];?></b>
                                                    </div>
                                                    <div class="col-md-12"  style="text-align:center;" >
                                                         <?php  echo $data1['wholesale_price'];?> DP
                                                    </div>    
                                                   <!--  <div class="col-md-12"  style="text-align:center;" >
                                                         <?php  echo $data1['price'];?> MRP
                                                    </div> -->
                                                     
                                                     <div class="col-md-12"  style="text-align:center;" >
                                                         <?php  echo $data1['points'];?> BV
                                                    </div>
                                                        
                                                   

                                                    <!--GH₵<div class="col-md-6" style="padding-right:0;">
                                                      <h3 class="price-text-color">
                                                       SC <?php  echo $data1['points'];?></h3>
                                                    </div>-->

                                                </div>
                                            </div>
                                            <input type="hidden" name="product_qty" value="1" />
                                            <input type="hidden" name="product_id" value="<?php echo $data1['product_id'];?>" />
                                            <input type="hidden" name="type" value="add" />

                                            <input type="hidden" name="return_url" value="<?php echo $current_url;?>" />

                                            <div class="separator clear-left">
                                                 <?php if ($data2['qty']>0) { ?>
                                                 <p class="text-left">
                                                    
                                <button type="submit" name='sub' style='width: 70%;' class="btn btn-primary">Add To Cart</button>
                                                                        </p>
                                                                        
                                                
                                                    <p>
                                                        <i class="fa fa-list"></i><!--<a href="product-details.php?pid=<?php echo $data1['product_id'];?>"  data-toggle="modal" data-target="#pro1">View Product Details</a>-->
                                                        <a href="#" data-toggle="modal" data-target="#pro<?php echo $data1['product_id'];?>">View Product Details</a>
                                                    </p>
                                                        <?php }else{ ?>
                                                      <p style="color: red;">Out Of Stock</p> 
                                                         <?php } ?> 
                                            </div><br/>
                                            <div class="clearfix">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                              </form> 
                                              <?php  } ?>
                                                    </div>     

                            </div>     <!--Combo  Products List Ends -->
                            
                        </div>
                    </div>
                </div>

           </section>

            </div> <!-- / col-md-9 -->

          </div> <!-- / row -->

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
         <script src="js/owl.carousel.js"></script>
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

        <script type="text/javascript">
            $(document).ready(function() {
              $('.owl-carousel').owlCarousel({
                items: 1,
                loop: true,
                margin: 10,
                autoplay: true,
                autoplayTimeout: 2000,
                autoplayHoverPause: true
              });

            })
          </script>


    </body>
</html>