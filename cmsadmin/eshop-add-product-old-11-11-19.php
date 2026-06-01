<?php
include("../lib/config.php");
// manage secure login of user account
if(!isset($_SESSION['token_id'])){
    header("Location:login.php");
    
}else if(isset($_SESSION['token_id'])){
    if($_SESSION['token_id'] != md5($_SESSION['user_id'])){
        header("Location:login.php");
    }else{
        $condition = " where user_id ='".$_SESSION['user_id']."'";
        $args_user = $mxDb->get_information('admin', '*', $condition,true, 'assoc');
    }
}
// store random no for security
$_SESSION['rand'] = mt_rand(1111111,9999999); 
date_default_timezone_set("Africa/Lagos");
$date = date ("Y-m-d H:i:s");

if(isset($_POST['submits'])){
    $cin=count($_FILES['image']['name']); 
    if($cin>=6){
        header('location:eshop-add-product.php?msg=Only 5 Images Are Allowed');exit;
    }

    $sub_category   =   $_POST['sub_category'];
    $product1       =   $_POST['product1'];
    $product_brand  =   $_POST['product_brand'];
    $product2       =   $_POST['product2'];
    $product3       =   $_POST['product3'];
    $product4       =   $_POST['product4'];
    $product5       =   $_POST['product5'];
    $product6       =   $_POST['product6'];
    $product7       =   $_POST['product7'];
    $product_gst    =   $_POST['product_gst'];
    $product8       =   $_POST['product8'];
    $product9       =   $_POST['product9'];
    $product10      =   $_POST['product10'];
    $product11      =   $_POST['product11'];
    $product12      =   $_POST['product12'];
    $product13      =   $_POST['product13'];
    $product14      =   $_FILES['image']['name'];
    $product15      =   $_POST['product15'];
    $product16      =   $_POST['product16'];
    $product17      =   $_POST['product17'];
    $product18      =   $_POST['product18'];
    $product19      =   $_POST['product19'];
    $product20      =   $_POST['product20'];
    $fcs            =   $_POST['fcs'];
    $bv             =   $_POST['bv'];
    $gp             =   $_POST['gp'];
    $wholesale_price=   $_POST['wholesale_price'];
    $points         =   $_POST['points'];
    $size_ids       =   implode(',',$_POST['size_ids']);
    $color_ids      =   implode(',',$_POST['color_ids']);
    
    global $mxDb;
    global $ImageCreate_obj;
 
    $small_image = '';
    $medium_image = ''; 
    $large_image = '';  
    $file_name = time()."large_".$_FILES['image']['name'];
    move_uploaded_file($_FILES['image']['tmp_name'],"product_images/".$file_name);

    // set requierd image createtion variable
        $image_array    =   explode(".",$file_name);
        $ext            =   end($image_array);
        $small_image    =   time()."small_".$_FILES['image']['name'];
        $medium_image   =   time()."mid_".$_FILES['image']['name']; 
        $large_image    =   $file_name;
    
    // set main image name
        $ImageCreate_obj->main_image_name = $file_name;
    
    // set main image path
        $ImageCreate_obj->main_image_path = "product_images/";
    
    // set new image path
        $ImageCreate_obj->new_image_path = "product_images/";
    
    // set new image extention
        $ImageCreate_obj->ext = $ext;
        list($width, $height) = @getimagesize("product_images/".$file_name);

    // create small image dimension is 165*165.
        $ImageCreate_obj->new_image_name    =   $small_image;
        $ImageCreate_obj->new_image_width   =   150;
        $ImageCreate_obj->new_image_height  =   150;
        $ImageCreate_obj->image_create();   
          
    // create medium image dimension is 334*383.
        $ImageCreate_obj->new_image_name = $medium_image;
        $ImageCreate_obj->new_image_width = 294;
        $ImageCreate_obj->new_image_height = 357;
        $ImageCreate_obj->image_create(); 
          
    // create medium image dimension is 1000*1000.
        $large_image = time()."main_".$_FILES['image']['name'];
        $ImageCreate_obj->new_image_name = $large_image;
        $ImageCreate_obj->new_image_width = 1000;
        $ImageCreate_obj->new_image_height = 1000;
        $ImageCreate_obj->image_create(); 
        
        //====================Image 2 upload start============================
        if($_FILES['image2']['name'] != ""){
            $image_2 = time()."large_".$_FILES['image2']['name'];
            move_uploaded_file($_FILES['image2']['tmp_name'],"product_images/".$image_2);
            
            // set requierd image createtion variable
            $image_array = explode(".",$image_2);
            $ext = end($image_array);
            $small_image2 = time()."small_".$_FILES['image2']['name'];
         
            // set main image name
            $ImageCreate_obj->main_image_name = $image_2;
            
            // set main image path
            $ImageCreate_obj->main_image_path = "product_images/";
            
            // set new image path
            $ImageCreate_obj->new_image_path = "product_images/";
            
            // set new image extention
            $ImageCreate_obj->ext = $ext;
            list($width, $height) = @getimagesize("product_images/".$image_2);
                
            // create small image dimension is 165*165.
            $ImageCreate_obj->new_image_name = $small_image2;
            $ImageCreate_obj->new_image_width = 150;
            $ImageCreate_obj->new_image_height = 150;
            $ImageCreate_obj->image_create();  

        }else{
            $image_2        =   ''; 
            $small_image2   =   ''; 
        }
    //====================Image 2 upload end============================
   //====================Image 3 upload start============================
    if($_FILES['image3']['name'] != ""){
        $image_3 = time()."large_".$_FILES['image3']['name'];
        move_uploaded_file($_FILES['image3']['tmp_name'],"product_images/".$image_3);
         // set requierd image createtion variable
        $image_array = explode(".",$image_3);
        $ext = end($image_array);
        $small_image3 = time()."small_".$_FILES['image3']['name'];
         
        // set main image name
        $ImageCreate_obj->main_image_name = $image_3;
        
        // set main image path
        $ImageCreate_obj->main_image_path = "product_images/";
        
        // set new image path
        $ImageCreate_obj->new_image_path = "product_images/";
        
        // set new image extention
        $ImageCreate_obj->ext = $ext;
        list($width, $height) = @getimagesize("product_images/".$image_3);

        // create small image dimension is 165*165.
        $ImageCreate_obj->new_image_name = $small_image3;
        $ImageCreate_obj->new_image_width = 150;
        $ImageCreate_obj->new_image_height = 150;
        $ImageCreate_obj->image_create();  
    }else{
        $image_3        =   ''; 
        $small_image3   =   ''; 
    }
  //====================Image 3 upload end============================
   //====================Image 4 upload start============================
    if($_FILES['image4']['name'] != ""){
        $image_4 = time()."large_".$_FILES['image4']['name'];
        move_uploaded_file($_FILES['image4']['tmp_name'],"product_images/".$image_4);
        
        // set requierd image createtion variable
        $image_array = explode(".",$image_4);
        $ext = end($image_array);
        $small_image4 = time()."small_".$_FILES['image4']['name'];
         
        // set main image name
        $ImageCreate_obj->main_image_name = $image_4;
        
        // set main image path
        $ImageCreate_obj->main_image_path = "product_images/";
        
        // set new image path
        $ImageCreate_obj->new_image_path = "product_images/";
        
        // set new image extention
        $ImageCreate_obj->ext = $ext;
        list($width, $height) = @getimagesize("product_images/".$image_4);

        // create small image dimension is 165*165.
        $ImageCreate_obj->new_image_name = $small_image4;
        $ImageCreate_obj->new_image_width = 150;
        $ImageCreate_obj->new_image_height = 150;
        $ImageCreate_obj->image_create();  
    }else{
        $image_4        =   ''; 
        $small_image4   =   ''; 
    }
    mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `eshop_products` (`product_id`, `product_brand`, `product_name`, `size_ids`, `color_ids`, `qty`, `price`,`product_gst`, `discount`, `points`,`bv`,`gp`, `actual_image`, `image`, `m_image`, `l_image`,`f_image`,`image_2`,`small_image2`,`image_3`,`small_image3`,`image_4`,`small_image4`,`description`, `date`, `add_date_time`, `last_modify`, `status`, `category`, `mode`, `sub_category`,  `wholesale_price`, `sub_sub_category`, `shipping_charge`, `tax`, `product_code`) VALUES (NULL, '$product_brand', '$product5','$size_ids','$color_ids', '$product6', '$product7','$product_gst', '$product8', '$points', '$bv', '$gp','$file_name', '$small_image', '$medium_image','$large_image','$file_name','$image_2','$small_image2','$image_3','$small_image3','$image_4','$small_image4', '$product20', '".date('Y-m-d')."', CURRENT_TIMESTAMP, '".date('Y-m-d')."', '0', '$product1', '$product11', '$sub_category', '$wholesale_price', '$product3', '$product12', '$product13', '$product4')");
    
    $product_id =  mysqli_insert_id($GLOBALS["___mysqli_ston"]);
   
    if(isset($product_id) && $product_id != ''){
        $id = 0;
        $unit_price = $_POST['unit_price'];
        foreach($unit_price as $val){
            $unit_value = '';
            if(isset($unit_price) && $unit_price != ''){
                $unit_value = $_POST['unit_value'][$id];
            }
            $size = $_POST['size'][$id];
            mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `eshop_product_varients` (`product_id`, `unit_value`, `unit_size`, `unit_price`) VALUES ('$product_id','$unit_value','$size','$val')");
            $id++;
        }
    }
    header("location:eshop-manage-product.php?msg=Product Added Successfully !");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
   <?php include("header.php");?>

<script type="text/javascript" src="ckeditor/ckeditor.js"></script>
    <!--easy pie chart-->
    <link href="css/jquery.easy-pie-chart.css" rel="stylesheet" type="text/css" media="screen" />

    <!--vector maps -->
    <link rel="stylesheet" href="css/jquery-jvectormap-1.1.1.css">

    <!--right slidebar-->
    <link href="css/slidebars.css" rel="stylesheet">

    <!--switchery-->
    <link href="css/switchery.min.css" rel="stylesheet" type="text/css" media="screen" />

    <!--jquery-ui-->
    <link href="css/jquery-ui-1.10.1.custom.min.css" rel="stylesheet" />

    <!--iCheck-->
    <link href="css/all.css" rel="stylesheet">

    <link href="css/owl.carousel.css" rel="stylesheet">


    <!--common style-->
    <link href="css/style.css" rel="stylesheet">
    <link href="css/style-responsive.css" rel="stylesheet">

    <!-- HTML5 shim and Respond.js IE8 support of HTML5 elements and media queries -->
    <!--[if lt IE 9]>
    <script src="js/html5shiv.js"></script>
    <script src="js/respond.min.js"></script>
    <![endif]-->
</head>
<body class="sticky-header">
    <section>
        <!-- sidebar left start-->
        <?php include("sidebar.php");?>
        <!-- sidebar left end-->

        <!-- body content start-->
        <div class="body-content" style="min-height: 1000px;">
            <!-- header section start-->
            <?php include("top-menu.php");?>
            <!-- header section end-->

            <!-- page head start-->
            <div class="page-head">
                <h3 class="m-b-less">
                   Dashboard
                </h3>
                <!--<span class="sub-title">Welcome to Static Table</span>-->
                 <?php include("top-menu1.php");?>
                <!-- page head end-->

                <!--body wrapper start-->
                <div class="wrapper">
                    <div class="col-sm-6 text-right">
                        <a href="javascript: window.history.go(-1)" class="btn btn-success">Back</a>
                    </div>
                </div><br />
                <div class="row">
                    <div class="col-lg-12">
                        <section class="panel">
                            <header class="panel-heading">
                               Add Product<span style="float:right;color:red;"><?php echo @$_GET['msg'];?></span>
                            </header>
                            
                            <div class="panel-body">
                                <form class="form-horizontal" role="form" method="post" enctype="multipart/form-data">
                                    <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Parent Category</label>
                                        <div class="col-lg-10">
                                            <select name="product1" class="form-control" id="category" onChange="subCategory(this.value)" >
                                                <option value="">--Select Category--</option>
                                                <?php $action=mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_categories where parent_cat=0 and status=0");
                                                    while($data=mysqli_fetch_array($action)) {
                                                ?>
                                                        <option value="<?php echo $data['category_id'];?>"><?php echo $data['name'];?></option>
                                                <?php } ?>
                                           </select>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Sub Category</label>
                                        <div class="col-lg-10">
                                        <select name="sub_category" class="form-control" id="sub_category" >
                                            <option value="">--Select Sub Category--</option>
                                           
                                           </select>
                                        </div>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Unique Product Code</label>
                                        <div class="col-lg-10">
                                            <input type="text" name="product4" class="form-control" placeholder="Enter Unique Product Code" required>
                                           
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product Brand</label>
                                        <div class="col-lg-10">
                                            <select name="product_brand" class="form-control" required>
                                                <option value="">--Select Brand--</option>
                                                <?php $action_brand=mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_brands where status=0");
                                                    while($brand_data=mysqli_fetch_array($action_brand)) {
                                                ?>
                                                        <option value="<?php echo $brand_data['brand_name'];?>"><?php echo $brand_data['brand_name'];?></option>
                                                <?php } ?>
                                           </select>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product Name</label>
                                        <div class="col-lg-10">
                                            <input type="text" name="product5" class="form-control" placeholder="Enter Product Name" required value="" >
                                           
                                        </div>
                                    </div>
                                   <!-- <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product Size</label>
                                        <div class="col-lg-10">
                                            <select name="size_ids[]" class="form-control" multiple>
                                              <option value="">--Select Size--</option>
                                              <?php /*$action1=mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_size");
                                                    while($data1=mysqli_fetch_array($action1)) {
                                                ?>
                                                        <option value="<?php echo $data1['id'];?>"><?php echo $data1['size'];?></option>
                                                <?php } */ ?>
                                              
                                            </select>
                                        </div>
                                    </div>-->
                                    <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Size & Price</label>
                                        <div class="col-lg-3">
                                            <select name="size[]" class="form-control" id="size_drop">
                                              <option value="">--Select Size--</option>
                                              <?php $action1=mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_size");
                                                    while($data1=mysqli_fetch_array($action1)) {
                                                ?>
                                                        <option value="<?php echo $data1['size'];?>"><?php echo $data1['size'];?></option>
                                                <?php }  ?>
                                              
                                            </select>
                                        </div>
                                        <div class="col-lg-3">
                                            <input type="text" name="unit_value[]" class="form-control" placeholder="Enter Unit Value" value="" >
                                        </div>
                                        <div class="col-lg-3">
                                            <input type="text" name="unit_price[]" class="form-control" placeholder="Enter Price" required value="" >
                                        </div>
                                    </div>
                                    
                                    <div class="form-group" id="add_btn">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label"></label>
                                        <div class="col-lg-10">
                                            <a href="javascript:void(0);" onclick="add_more()" onclick="remove_btn()">Add More</a>
                                        </div>
                                    </div> 
                                    
                                    <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product Color</label>
                                        <div class="col-lg-10">
                                            <select name="color_ids[]" class="form-control" multiple>
                                              <option value="">--Select Color--</option>
                                              <?php $action2=mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_color");
                                                    while($data2=mysqli_fetch_array($action2)) {
                                                ?>
                                                        <option value="<?php echo $data2['id'];?>"><?php echo $data2['color_name'];?></option>
                                                <?php } ?>
                                              
                                            </select>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product Quantity</label>
                                        <div class="col-lg-10">
                                            <input type="text" name="product6" class="form-control" placeholder="Enter Product Quantity" required value="" >
                                           
                                        </div>
                                    </div>
                               
                                    <!--<div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product MRP</label>
                                        <div class="col-lg-10">
                                            <input type="text" name="product7" class="form-control" placeholder="Enter Product MRP Price" required value="" >
                                           
                                        </div>
                                    </div>-->
                               
                                    <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product PV</label>
                                        <div class="col-lg-10">
                                            <input type="text" name="points" class="form-control" placeholder="Enter Product  Point" required value="" >
                                           
                                        </div>
                                    </div>
                                     
                                    <!-- <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product DP</label>
                                        <div class="col-lg-10">
                                            <input type="text" name="wholesale_price" class="form-control" placeholder="Enter Product  DP" required value="" >
                                           
                                        </div>
                                    </div> -->
                                      
                                    <!--<div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product BV</label>
                                        <div class="col-lg-10">
                                            <input type="text" name="bv" class="form-control" placeholder="Enter BV" required value="" >
                                           
                                        </div>
                                    </div>-->
                                    <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product GP</label>
                                        <div class="col-lg-10">
                                            <input type="text" name="gp" class="form-control" placeholder="Enter GP" required value="" >
                                           
                                        </div>
                                    </div>
                               
                                    <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product Type</label>
                                        <div class="col-lg-10">
                                            <select name="product11" class="form-control">
                                                <option value="New Arrival">New Arrival</option>
                                                <option value="Featured">Featured</option>
                                                <option value="Sale">Sale</option>
                                                <option value="Best Seller">Best Seller</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Shipping Charge (INR)</label>
                                        <div class="col-lg-10">
                                            <input type="text" name="product12" class="form-control" placeholder="Enter Shipping Charge" required value="" >
                                           
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product GST (%)</label>
                                        <div class="col-lg-10">
                                            <input type="text" name="product_gst" class="form-control" placeholder="Enter Product GST" required value="" >
                                           
                                        </div>
                                    </div>
                                 <!--<div class="form-group">
                                    <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">TAX (%)</label>
                                    <div class="col-lg-10">
                                        <input type="text" name="product13" class="form-control" placeholder="Enter Tax" required value="" >
                                       
                                    </div>
                                </div>-->
                                    <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product Image 1</label>
                                        <div class="col-lg-10">
                                            <input type="file" name="image" class="form-control" required  >
                                           
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product Image 2</label>
                                        <div class="col-lg-10">
                                            <input type="file" name="image2" class="form-control" required  >
                                           
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product Image 3</label>
                                        <div class="col-lg-10">
                                            <input type="file" name="image3" class="form-control" required  >
                                           
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product Image 4</label>
                                        <div class="col-lg-10">
                                            <input type="file" name="image4" class="form-control" required  >
                                           
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Description</label>
                                        <div class="col-lg-10">
                                            <textarea name="product20" id="editor2" class="form-control"></textarea>
                                           
                                        </div>
                                    </div>
                                       
                                    <div class="form-group">
                                        <div class="col-lg-offset-2 col-lg-10">
                                            <input type="submit" class="btn btn-primary" name="submits" value="Submit">
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </section>
                    </div>
                </div>
            </div>
            <!--body wrapper end-->
            <script type="text/javascript">
                         // Replace the <textarea id="editor1"> with a CKEditor
                        // instance, using default configuration.
                        CKEDITOR.replace( 'editor2',
                         {
                              filebrowserBrowseUrl : '<?php echo SITE_URL; ?>cmsadmin/ckeditor/ckfinder/ckfinder.html',
                              filebrowserImageBrowseUrl : '<?php echo SITE_URL; ?>cmsadmin/ckeditor/ckfinder/ckfinder.html?type=Images',
                              filebrowserFlashBrowseUrl : '<?php echo SITE_URL; ?>cmsadmin/ckeditor/ckfinder/ckfinder.html?type=Flash',
                              filebrowserUploadUrl : '<?php echo SITE_URL; ?>cmsadmin/ckeditor/ckfinder/core/connector/php/connector.php?command=QuickUpload&type=Files',
                              filebrowserImageUploadUrl : '<?php echo SITE_URL; ?>cmsadmin/ckeditor/ckfinder/core/connector/php/connector.php?command=QuickUpload&type=Images',
                              filebrowserFlashUploadUrl : '<?php echo SITE_URL; ?>cmsadmin/ckeditor/ckfinder/core/connector/php/connector.php?command=QuickUpload&type=Flash',
                              filebrowserWindowWidth : '1000',
                              filebrowserWindowHeight : '700'
                         });
            </script>
            <!--footer section start-->
            <?php include("footer.php");?>
            <!--footer section end-->
        </div>
        <!-- body content end-->
    </section>

<!-- Placed js at the end of the document so the pages load faster -->
<script src="js/jquery-1.10.2.min.js"></script>
<script src="//code.jquery.com/jquery-1.11.3.min.js"></script> 
<!--jquery-ui-->
<script src="js/jquery-ui-1.10.1.custom.min.js" type="text/javascript"></script>

<script src="js/jquery-migrate.js"></script>
<script src="js/bootstrap.min.js"></script>
<script src="js/modernizr.min.js"></script>

<!--Nice Scroll-->
<script src="js/jquery.nicescroll.js" type="text/javascript"></script>

<!--right slidebar-->
<script src="js/slidebars.min.js"></script>

<!--switchery-->
<script src="js/switchery.min.js"></script>
<script src="js/switchery-init.js"></script>

<!--flot chart -->
<script src="js/jquery.flot.js"></script>
<script src="js/flot-spline.js"></script>
<script src="js/jquery.flot.resize.js"></script>
<script src="js/jquery.flot.tooltip.min.js"></script>
<script src="js/jquery.flot.pie.js"></script>
<script src="js/jquery.flot.selection.js"></script>
<script src="js/jquery.flot.stack.js"></script>
<script src="js/jquery.flot.crosshair.js"></script>


<!--earning chart init-->
<script src="js/earning-chart-init.js"></script>


<!--Sparkline Chart-->
<script src="js/jquery.sparkline.js"></script>
<script src="js/sparkline-init.js"></script>

<!--easy pie chart-->
<script src="js/jquery.easy-pie-chart.js"></script>
<script src="js/easy-pie-chart.js"></script>


<!--vectormap-->
<script src="js/jquery-jvectormap-1.2.2.min.js"></script>
<script src="js/jquery-jvectormap-world-mill-en.js"></script>
<script src="js/dashboard-vmap-init.js"></script>

<!--Icheck-->
<script src="js/icheck.min.js"></script>
<script src="js/todo-init.js"></script>

<!--jquery countTo-->
<script src="js/jquery.countTo.js"  type="text/javascript"></script>

<!--owl carousel-->
<script src="js/owl.carousel.js"></script>

<!--Data Table-->
<script src="js/jquery.dataTables.min.js"></script>
<script src="js/dataTables.tableTools.min.js"></script>
<script src="js/bootstrap-dataTable.js"></script>
<script src="js/dataTables.colVis.min.js"></script>
<script src="js/dataTables.responsive.min.js"></script>
<script src="js/dataTables.scroller.min.js"></script>
<link rel="stylesheet" type="text/css" href="css/jquery.dataTables.css" />
<!--data table init-->
<script src="js/data-table-init.js"></script>

<!--common scripts for all pages-->

<script src="js/scripts.js"></script>

<script type="text/javascript">
    $(document).ready(function() {
        //countTo
        $('.timer').countTo();
        //owl carousel
        $("#news-feed").owlCarousel({
            navigation : true,
            slideSpeed : 300,
            paginationSpeed : 400,
            singleItem : true,
            autoPlay:true
        });
    });

    $(window).on("resize",function(){
        var owl = $("#news-feed").data("owlCarousel");
        owl.reinit();
    });

</script>

<script type="text/javascript">

function subCategory(cat_id){
  var cat_id = cat_id;
  $.ajax({
    type: "GET",
    url: "eshop-get-subcategory.php",
    data: "cat_id="+cat_id, 
    cache: false,
    success: function(data){
        //alert(data);
      $("#sub_category").html(data);
    }
  });
}

</script>
<script>
     function add_more(){
       
    var v = $('#size_drop').html();
    var min = 1;
var max = 20;
// and the formula is:
var random = Math.floor(Math.random() * (max - min + 1)) + min;
    //var random = Math.random( ); 
        var fieldHTML = '<div class="form-group"><label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Size & Price</label>';
            fieldHTML = fieldHTML+'<div class="col-lg-3">';
            fieldHTML = fieldHTML+'<select name="size[]" class="form-control" id="size_drop_'+random+'"></select></div>';
            fieldHTML = fieldHTML+'<div class="col-lg-3"><input type="text" name="unit_value[]" class="form-control" placeholder="Enter Unit Value" value="" ></div>';
            fieldHTML = fieldHTML+'<div class="col-lg-3"><input type="text" name="unit_price[]" class="form-control" placeholder="Enter Price" required value="" ></div>';
            fieldHTML = fieldHTML+'<a href="javascript:void(0);" class="remove_btn" onclick="remove_btn(this)">Remove</a></div>';
        $("#add_btn").before(fieldHTML);
        $('#size_drop_'+random).html(v);
    }
  
    function remove_btn(dis){
         $(dis).parent('div').remove();
    }
</script>
</body>
</html>