<?php include("includes/header.php");?>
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
       <!--  <link href="css/dataTables.colVis.css" rel="stylesheet" type="text/css"/> -->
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
    width: 100%;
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
    /*width: 50%;*/
    float: left;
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
}</style>

    </head>


    <body>
 <?php 
                                  $data=mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_products");
                                  while($data1=mysqli_fetch_array($data))
                                    { 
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
                <tr>
                    <td><strong>Product E Wallet : </strong></td>
                    <td><?php echo $data1['points'];?></td>
                </tr>
                <tr>
                    <td><strong>Details : </strong></td>
                    <td><?php echo $data1['description'];?></td>
                </tr>
            
            </table>
        
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-primary" data-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<?php } ?>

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

                                    <h4 class="m-t-0 header-title"><b><?php echo $_GET['wallet'];?> My Cart


</b></h4>
                                    <p class="text-muted font-14 m-b-30">
                                        
                                    </p>

                         <div class="item active">

                               <!-- Cart View Detail-->
                        <div class="table-responsive">
                            <form method="post" action="cart_update.php">
                            <table class="table table-hover table-striped px" style="border:1px solid #ccc;">
                            <thead>
                            <tr><th width="10%">Quantity</th>
                            <th width="20%">Name</th>
                            <th width="20%">Image</th>
                             <th width="20%">DP</th>
                              <th width="20%">GST</th>
                            <th width="30%">MRP Price</th>
                            
                              <th width="30%">BV</th>
                            
                          <!--  <th width="20%">Total</th>-->
                           
                            <th width="40%">Remove</th>
                            
                            </tr></thead>
                              <tbody>
                              <?php
                              $all_points=0;
                              $getp=mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM purchase_details WHERE user_id='".$f['user_id']."' AND (pay_type='' OR pay_mode='')");
                              $pco=mysqli_num_rows($getp);
                              if ($pco==0)
                              {
                                  unset($_SESSION['rates'],$_SESSION['ag'],$_SESSION['ag_total'],$_SESSION['discount']); 
                              }
                              if($pco>=1) //check session var
                              {
                                $total = 0; //set initial total value
                                $b = 0; //var for zebra stripe table 
                                while($cart_itm=mysqli_fetch_array($getp))
                                {

                                  $selectcolor=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"select ColorName from manage_color where ID='".$cart_itm['color']."'"));   
                                  $selectsize=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"select Size from Manage_Size where ID='".$cart_itm['size']."'"));
                                  $nepro=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"SELECT * FROM eshop_products WHERE product_id='".$cart_itm['p_id']."'"));
                                  //set variables to use in content below
                                  $product_name = $nepro["product_name"];
                                  $product_qty = $cart_itm["quantity"];
                                  
                                  $product_wholesale_price = $nepro["wholesale_price"];
                                  $product_points = $nepro["points"];
                                  $product_image = $nepro["image"];
                                  $product_price = $nepro["price"];
                                   $product_gst = $nepro["product_gst"];
                                 
                                  $product_id = $cart_itm["p_id"];
                              
                                  $subtotal = ($product_wholesale_price * $product_qty); //calculate Price x Qty
                                     $product_gst_amount = $subtotal*$nepro["product_gst"]/(100+$nepro["product_gst"]);
                                        $total_gst=($product_gst_amount+$total_gst);
                                  $total_points=($product_points*$product_qty);
                                  
                                  $bg_color = ($b++%2==1) ? 'odd' : 'even'; //class for zebra stripe 
                                  echo '<tr class="'.$bg_color.'">';
                                  echo '<td><input type="number" style="text-align:center;width: 50px;" maxlength="2" name="product_qty['.$product_id.']" value="'.$product_qty.'" /></td>';
                                  echo '<td>'.$product_name.'</td>';
                                  echo '<td><img height="53px" width="60px" src="../cmsadmin/product_images/'.$product_image.'"></td>';
                                  echo '<td>'.$product_wholesale_price.'</td>';
                                  echo '<td>'.$product_gst.'</td>';
                                  echo '<td>'.$product_price.'</td>';
                                  echo '<td>'.$product_points.'</td>';
                              
                                  echo '<td><input type="checkbox" name="remove_code[]" value="'.$product_id.'" /></td>';
                                  echo '</tr>';
                                  $total = ($total + $subtotal); //add subtotal to total var
                                  $all_points=($all_points+$total_points);
                                }
                                $grand_total = $total + $shipping_cost; //grand total including shipping cost
                                foreach($taxes as $key => $value)
                                { //list and calculate all taxes in array
                                  $tax_amount     = round($total * ($value / 100));
                                  $tax_item[$key] = $tax_amount;
                                  $grand_total    = $grand_total + $tax_amount;  //add tax val to grand total
                                }
                                $total_dp=$grand_total;
                                
                                
                                  if($_SESSION['ag']>=4000 && $_SESSION['mode_name']=='Home Delivery'){
                                      $_SESSION['ag']=$grand_total+120+$total_gst;
                                        $_SESSION['delivery_charge']=120;
                                  }else{
                                    $_SESSION['ag']=$grand_total;
                                      $_SESSION['delivery_charge']=0;
                                  }
                             
               
                              }
                              if ($f['designation']!='Free User')
                                { ?>
                                <!--   <tr>
                                    <td colspan="6"></td>
                                    <td colspan="5"><span style="float:right;text-align: right;font-weight: bold"><?php echo $shipping_cost. $list_tax; ?>Discount(<?php echo $_SESSION['discount']; ?>%) : <?php echo $currency; echo $_SESSION['ag_total']*$_SESSION['discount']/100; ?></span></td>
                                  </tr>  -->                            
                              <?php } ?>
                               <tr>
                                  <td colspan="4"></td>                                  
                                  <td colspan="8">
                                    <span style="float:right;text-align: right;font-weight: bold"><?php echo $shipping_cost. $list_tax; ?>Delivery Charge : <?php echo $_SESSION['delivery_charge']; ?></span>
                                  </td>
                                </tr> 
                                   <tr>
                                  <td colspan="4"></td>                                  
                                  <td colspan="8">
                                    <span style="float:right;text-align: right;font-weight: bold"><?php echo $shipping_cost. $list_tax; ?>GST Charge : <?php echo $total_gst; ?></span>
                                  </td>
                                </tr>
                                <tr>
                                  <td colspan="4"></td>                                  
                                  <td colspan="8">
                                    <span style="float:right;text-align: right;font-weight: bold"><?php echo $shipping_cost. $list_tax; ?>Total Amount : <?php echo $_SESSION['ag']; ?></span>
                                  </td>
                                </tr>
                                <tr>
                                  <td colspan="2"></td>
                                  <td colspan="9" class="text-right">&nbsp;<a href="eshop.php" class="btn btn-primary">Add More Items</a> &nbsp;<button type="submit" class="btn btn-primary">Update Your Cart</button> &nbsp; <a class="btn btn-primary" href="billing.php"> Buy Now</a></td>
                                </tr>
                              </tbody>
                            </table>
                            <input type="hidden" name="return_url" value="<?php 
                            $current_url = urlencode($url="http://".$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI']);
                            echo $current_url; ?>" />
                            </form>
                          </div>
                          <!-- Cart View Detail ends-->
                        </div>  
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