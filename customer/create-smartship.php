<?php include("includes/header.php");

$sub_id = $_GET['subs'];

$data =  mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM customer_smartship where stripe_subscription_id = '$sub_id'"));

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
    <script>
        var totalCount1 = 0;
        var totalCount2 = 0;
        var totalCountpv = 0;
        var totalCountpv1 = 0;
        var totalprd1 = 0;
        var totalprd = 0;
        var currentValue = 0;
        var currentValue1 = 0;
    </script>
    <style>
        .form-control {
            border: 1px solid #e9edf3;
            border-radius: 4px;
            padding: 7px 12px;
            height: 38px;
            max-width: 100%;
            color: #fff;
            background-color: #00404e;
            font-size: 14px;
            -webkit-box-shadow: none;
            box-shadow: none;
            -webkit-transition: all 300ms linear;
            -moz-transition: all 300ms linear;
            -o-transition: all 300ms linear;
            transition: all 300ms linear;
        }

        .card-box {
            padding: 20px;
            margin-top: 30px;
            -webkit-border-radius: 3px;
            border-radius: 3px;
            -moz-border-radius: 3px;
            background-clip: padding-box;
            margin-bottom: 20px;
            background-color: #fff;
            border: 1px solid #004250;
        }

        .member-name {
            font-size: 13px;
        }

        .team-member {
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }

        .proceedButton {
            padding: 5px 20px;
            font-size: 15px;
            border-radius: 30px;
            color: black;
            background-color: orange;
            border: 1px solid orange;
            top: 24px;
            /*position: absolute;*/
            right: 110px;
        }

        .proceedButton:hover {
            background-color: white;
        }

        .cart-product-count {
            position: absolute;
            right: -14px;
            background-color: orange;
            padding: 1px 8px;
            border-radius: 50%;
            display: inline-block;
        }

        /*add new style 29/11*/
        .modal-header {
            position: sticky;
            top: 0;
            bottom: 0;
            z-index: 1000;
            background: #ffffff;
        }


        .modal-dialog-centered {
            display: flex;
            align-items: center;
            min-height: calc(100% - var(--bs-modal-margin) * 2);
        }


        .search-style.form-control {
            background: white;
            width: 27%;
            border: 1px solid #ccc;
            color: #000000;
            margin: 0px;
        }

        .modal-title {
            /* margin: 12px 0; */
            line-height: 1.42857143;
            margin-top: 8px;
            margin-bottom: 6px;
        }

        .modal .modal-dialog .close {
            top: 1px;
            position: absolute;
            right: -18px;
            height: 32px;
            width: 32px;
        }

        .modal.in .verifyDialog {
            width: 60%;
            -webkit-transform: translate(50%, 50%);
            -ms-transform: translate(50%, 50%);
            -o-transform: translate(50%, 50%);
            transform: translate(50%, 50%);

        }

        .scartBtn {
            padding: 7px 35px;
            background-color: orange;
            color: black;
            /* font-weight: bold; */
            font-weight: bold;
            border: none;
        }

        .goBtn {
            display: flex;
            justify-content: center;
            margin-top: 35px;
            column-gap: 16px;
        }

        .verifyModal.in {
            background: linear-gradient(45deg, rgba(0, 0, 0, 0.7), black);
        }

        .modal-dialog {
            margin: 10px 0px 0 -7px !important;
        }

        .proceedDetails {
            display: flex;
            align-items: center;
            column-gap: 20px;
            position: fixed;
            right: 30px;
            z-index: 999;
        }

        .productHeader {
            display: flex;
            justify-content: space-between;
            padding: 0px 10px;
            flex-wrap: wrap;
        }

        /*@media (max-width:500px){*/
        /*    .cart-product-count{*/
        /*        top: 40px;*/
        /*    }*/

        /*    .proceedButton{*/
        /*            right: 64px;*/
        /*            top: 50px;*/
        /*    }*/
        /*}*/
    </style>
    <style>
        /* The Modal (background) */
        .modal1 {
            display: none;
            /* Hidden by default */
            position: fixed;
            /* Stay in place */
            z-index: 1;
            /* Sit on top */
            padding-top: 100px;
            /* Location of the box */
            left: 0;
            top: 0;
            width: 100%;
            /* Full width */
            height: 100%;
            /* Full height */
            overflow: auto;
            /* Enable scroll if needed */
            background-color: rgb(0, 0, 0);
            /* Fallback color */
            background-color: rgba(0, 0, 0, 0.4);
            /* Black w/ opacity */
        }

        /* Modal Content */
        .modal-content1 {
            background-color: #fefefe;
            margin: auto;
            padding: 20px;
            border: 1px solid #888;
            width: 50%;
        }

        /* The Close Button */
        .close1 {
            background-color: #313a46;
            opacity: 1;
            border: 2px solid #ffffff;
            text-shadow: none;
            color: #ffffff;
            border-radius: 50%;
            height: 32px;
            width: 32px;
            font-size: 21px;
            font-weight: bold;
        }

        .close1:hover,
        .close1:focus {

            text-decoration: none;
            cursor: pointer;
        }

        .modal-content1 .product-pic {
            width: 150px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            margin-top: 20px;
        }

        th,
        td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        
        .newRow{
            display:flex;
            flex-wrap:wrap;
        }
        
        .mb-3{
            margin-bottom:20px;
        }

        @media only screen and (max-width: 600px) {
             .newRow{
            display:flex;
            flex-direction:column;
        }

            th,
            td {
                display: block;
                width: 100%;
                box-sizing: border-box;
            }

            th,
            td {
                text-align: center;
            }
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
                            <div class="page-title-box">
                                <?php
                                    if($sub_id){
                                        $text = "Edit";
                                        $readonly = "disabled";
                                    }else{
                                        $text = "Select";
                                        $readonly = '';
                                    }
                                    
                                    ?>

                                <h4 class="page-title"><?= $text ?> Your Smartship Products</h4>

                                <span style="float:center;color:red"><?php echo @$_GET['msg'];?></span>

                                <div class="clearfix"></div>
                            </div>
                        </div>
                    </div>
                    <!-- end row -->

                    <div class="row">

                    </div>

                    <!-- end row -->

                </div> <!-- container -->

                <!-- content -->

            </div>


            <form id="cart-form" method="post" action="prd-add-to-card-smart.php?edit=<?= $sub_id ?>">
                <div class="container">

                    <label>Smartship Name</label>

                    <input type="text" name="smart_name" placeholder="Enter Smartship Name"
                        value="<?= $data['smart_name'] ?>" required <?= $readonly ?>>

                    <!--<p class="cart-product-count" ><span class="cart-num" >0</span></p>-->
                    <!--    <button type="button" class="close" data-dismiss="modal">&times;</button>-->
                    <div class="productHeader">
                        <div>
                            <h4 class="modal-title" style="color:green;">Select Smartship Products - Min. 50 PV </h4>
                        </div>
                        <div class="proceedDetails">
                            <button type="submit" data-toggle="modal" data-target="#verifyDetails"
                                class="proceedButton proceed" style="display:none;">Proceed</button>
                            <span id="cart-product-info" class="pull-right"><img src="../dashboard/images/shopping-cart.webp"
                                    width="30px" style="margin-left:20px"> </span>
                            <p class="cart-product-count"><span class="cart-num">0</span></p>
                        </div>
                    </div>


                    <div class="row newRow">
                        <?php 
            $productQuery=mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM eshop_products ORDER BY bv DESC");
            while($productData=mysqli_fetch_array($productQuery)){ 
            ?>



                        <input type="hidden" name="product_id_<?= $productData['product_id'] ?>"
                            value="<?= $productData['product_id'] ?>">


                        <!--<span style="visibility: hidden;"><</span> -->
                            <!--<div class="col-md-3 col-sm-6 h-100 w-100">-->
                                <div class="col-md-4 col-sm-6 h-100 w-100 product-item mb-3">
                                    <div class="team-member relative-position text-center">
                                        <img src="../cmsadmin/product_images/<?= $productData['actual_image'] ?>"
                                            class="img-responsive product-pic" alt="" width="85px">
                                        <div class="member-details headline text-center">
                                            <h3 class="member-name"><?= $productData['product_name'] ?></h3>
                                            <p>PV: <?= $productData['bv'] ?></p>
                                            <button type="button"
                                                onclick="open_modal(<?php echo $productData['product_id'];?>);" style="margin-bottom:10px">View
                                                Detail</button>
                                            <div class="scheckout">

                                                <button type="button" class="sdecrease-btn"
                                                    style="background:red;color:black;background-color: white;">-</button>
                                                <input type="text" name="sqty_<?= $productData['product_id'] ?>"
                                                    id="sqty_<?= $productData['product_id'] ?>" class="squantity"
                                                    value="0" style="width:50px" readonly>
                                                <input type="hidden" name="spvv_<?= $productData['product_id'] ?>"
                                                    id="spvv_<?= $productData['product_id'] ?>"
                                                    abc="<?= $productData['bv'] ?>" class="sinput_pv" value="0"
                                                    style="width:50px">
                                                <input type="hidden" name="sqty1_<?= $productData['product_id'] ?>"
                                                    id="sqty1_<?= $productData['product_id'] ?>" class="squantity1"
                                                    value="50" style="width:50px">
                                                <button type="button" class="sincrease-btn"
                                                    style="background:green;color:black;background-color: white;">+</button>
                                            </div>

                                        </div>
                                    </div>
                                </div>

                                <div id="myModal-<?php echo $productData['product_id']; ?>" class="modal fade"
                                    role="dialog">
                                    <div class="modal-dialog">

                                        <!-- Modal content-->
                                        <div class="modal-content1">
                                            <!--<span class="close">&times;</span>-->
                                            <button type="button" class="close1" data-dismiss="modal">×</button>
                                            <center>
                                                <img src="../cmsadmin/product_images/<?= $productData['actual_image'] ?>"
                                                    class="img-responsive product-pic" alt="productImg">
                                            </center>

                                            <table>
                                                <!--<thead>-->
                                                <!--    <tr>-->
                                                <!--        <th> </th>-->
                                                <!--        <th>Details</th>-->
                                                <!--    </tr>-->
                                                <!--</thead>-->
                                                <tbody>
                                                    <tr>
                                                        <td>Product Name</td>
                                                        <td><?= $productData['product_name'] ?></td>
                                                    </tr>
                                                    <tr>
                                                        <td>Product Price</td>
                                                        <td><?= CURRENCY . $productData['price'] ?></td>
                                                    </tr>
                                                    <tr>
                                                        <td>Product DP</td>
                                                        <td><?= CURRENCY . $productData['dp'] ?></td>
                                                    </tr>

                                                </tbody>
                                            </table>
                                            <p id="textM"><?= $productData['description'] ?></p>
                                        </div>

                                    </div>
                                </div>

                                <?php } ?>
                    </div>
                </div>
                <!--<button  type="submit" class="">Proceed</button>-->
            </form>




            <?php  include("includes/footer.php"); ?>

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


        <script>
            $(".sincrease-btn").on("click", function () {
                var squantityInput = $(this).siblings(".squantity");
                var spvInput = $(this).siblings(".sinput_pv");

                var spvvv = parseInt(spvInput.attr('abc'));

                scurrentValue = parseInt(squantityInput.val());
                scurrentpvValue = parseInt(spvInput.val());

                var squantityInput1 = $(this).siblings(".squantity1");

                stotalprd = parseInt(squantityInput1.val());


                var snewValue = scurrentValue + 1;
                var snewpvValue = scurrentpvValue + spvvv;


                squantityInput.val(snewValue);
                spvInput.val(snewpvValue);


                stotalCount1 = 0;
                scurrentValue = 0;
                scurrentpvValue = 0;
                stotalCountpv = 0;



                $(".squantity").each(function () {
                    scurrentValue = parseInt($(this).val());
                    stotalCount1 += scurrentValue;
                });

                $(".sinput_pv").each(function () {
                    scurrentpvValue = parseInt($(this).val());

                    // Increment the total count by the current value
                    stotalCountpv += scurrentpvValue;
                });
                $(".cart-product-count").text(stotalCountpv);

                if (stotalCountpv >= stotalprd) {
                    $(".proceed").css("display", "block")
                }
            });


            $(".sdecrease-btn").on("click", function () {
                // Find the associated quantity input box
                var squantityInput1 = $(this).siblings(".squantity");
                var spvInput1 = $(this).siblings(".sinput_pv");

                var spvvv1 = parseInt(spvInput1.attr('abc'));

                // Get the current value of the input box
                scurrentValue1 = parseInt(squantityInput1.val());
                scurrentpvValue1 = parseInt(spvInput1.val());

                var squantityInput2 = $(this).siblings(".squantity1");

                // Get the current value of the input box
                stotalprd1 = parseInt(squantityInput2.val());

                if (scurrentValue1 != '0') {

                    // Increment the value by 1
                    var snewValue1 = scurrentValue1 - 1;
                    var snewpvValue1 = scurrentpvValue1 - spvvv1;



                    // Update the input box with the new value
                    squantityInput1.val(snewValue1);
                    spvInput1.val(snewpvValue1);

                    stotalCount2 = 0;
                    scurrentValue1 = 0;
                    scurrentpvValue1 = 0;
                    stotalCountpv1 = 0;

                    $(".squantity").each(function () {
                        scurrentValue1 = parseInt($(this).val());

                        stotalCount2 += scurrentValue1;
                    });

                    $(".sinput_pv").each(function () {
                        scurrentpvValue1 = parseInt($(this).val());

                        // Increment the total count by the current value
                        stotalCountpv1 += scurrentpvValue1;
                    });

                    $(".cart-product-count").text(stotalCountpv1);
                    if (stotalCountpv1 < 50) {
                        $(".proceed").css("display", "none")
                    }
                }
            });

            function open_modal(id) {

                if (id != '' && id != '0') {
                    $modal = $('#myModal-' + id);
                    $modal.modal('show');

                }
            }
        </script>




</body>

</html>