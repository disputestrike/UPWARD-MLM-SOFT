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

  $subproduct   =   $_POST['subproduct'];
 
  $ssb= implode(",",$subproduct);
    $sub_category   =   $_POST['sub_category'];
    $product_type   =   $_POST['product_type'];
    $product1       =   $_POST['product1'];
    $product_brand  =   $_POST['product_brand'];
    $product2       =   $_POST['product2'];
    $product3       =   $_POST['product3'];
    $product4       =   $_POST['product4'];
    $product5       =   mysqli_real_escape_string($GLOBALS["___mysqli_ston"],$_POST['product5']);
    $product6       =   $_POST['product6'];
    $product7       =   $_POST['product7'];
    $weight         =   $_POST['weight'];
    $product_gst    =   $_POST['product_gst'];
    $product8       =   $_POST['product8'];
    $product9       =   $_POST['product9'];
    $product10      =   $_POST['product10'];
    $product11      =   $_POST['product11'];
    $product12      =   $_POST['product12'];
    $product13      =   $_POST['product13'];
    $product15      =   $_POST['product15'];
    $product16      =   $_POST['product16'];
    $product17      =   $_POST['product17'];
    $product18      =   $_POST['product18'];
    $product19      =   $_POST['product19'];
    $product20      =   mysqli_real_escape_string($GLOBALS["___mysqli_ston"],$_POST['product20']);
    $fcs            =   $_POST['fcs'];
    $bv             =   $_POST['bv'];
    $dp             =   $_POST['dp'];
    $rp             =   $_POST['rp'];
    $wholesale_price=   $_POST['wholesale_price'];
    $points         =   $_POST['points'];
    $hsn_code = $_POST['hsn_code'];
    $size_ids       =   implode(',',$_POST['size_ids']);
    //$color_ids      =   implode(',',$_POST['color_ids']);
    $count = count($_FILES['multiFiles']['name']);
    $sku = mt_rand(10,1000);
    $sku_id = 'Pro'.$sku;
     $image = '';
   /* if(isset($_FILES['file_name']['name']) && $_FILES['file_name']['name'] != ''){
        $image=time()."main_".$_FILES['file_name']['name'];
        $uploads_dir = 'product_images';
        $tmp_name =$_FILES["file_name"]["tmp_name"];
        move_uploaded_file($tmp_name, $uploads_dir."/".$image); 
    }*/
    
    if($_FILES['image']['name']!="")
{
    $n1=$_FILES['image']['name'][0];
    $ext1=end(explode('.', $n1));
    $name1=uniqid().'.'.$ext1;
    $loc1='product_images/'.$name1;
    $tmp1=$_FILES['image']['tmp_name'];
    $m1=move_uploaded_file($tmp1,$loc1);
    if (!$m1)
    {
      header('location:eshop-add-product.php?msg=Image1 Upload Failed');
    }

}
else
{
  $name1='N/A';
}


if($_FILES['image2']['name']!="")
{
    $n2=$_FILES['image2']['name'][1];
    $ext2=end(explode('.', $n2));
    $name2=uniqid().'.'.$ext2;
    $loc2='product_images/'.$name2;
    $tmp2=$_FILES['image2']['tmp_name'];
    $m2=move_uploaded_file($tmp2,$loc2);
    if (!$m2)
    {
      header('location:eshop-add-product.php?msg=Image2 Upload Failed');
    }

}
else
{
  $name2='N/A';
}

if($_FILES['image3']['name']!="")
{
    $n3=$_FILES['image3']['name'];
    $ext3=end(explode('.', $n3));
    $name3=uniqid().'.'.$ext3;
    $loc3='product_images/'.$name3;
    $tmp3=$_FILES['image3']['tmp_name'];
    $m3=move_uploaded_file($tmp3,$loc3);
    if (!$m3)
    {
      header('location:eshop-add-product.php?msg=Image3 Upload Failed');
    }

}
else
{
  $name3='N/A';
}


if($_FILES['image4']['name']!="")
{
    $n4=$_FILES['image4']['name'];
    $ext4=end(explode('.', $n4));
    $name4=uniqid().'.'.$ext4;
    $loc4='product_images/'.$name4;
    $tmp4=$_FILES['image4']['tmp_name'];
    $m4=move_uploaded_file($tmp4,$loc4);
    if (!$m4)
    {
      header('location:eshop-add-product.php?msg=Image4 Upload Failed');
    }

}
else
{
  $name4='N/A';
}

    
    
    /*$chechboxvalues = $_POST['producttype'];
    $producttype="";
    foreach($chechboxvalues as $chkv){
        $producttype .= $chkv.",";
    }*/
    
    
     $chechboxvalues = $_POST['producttype'];
     $producttype = implode(",",$chechboxvalues);
 
//echo "INSERT INTO `eshop_products` (`product_id`, `product_brand`, `product_name`, `size_ids`, `color_ids`, `qty`, `price`,`weight`,`product_gst`, `discount`, `points`,`bv`,`gp`,`image`,`description`, `date`, `add_date_time`, `last_modify`, `status`, `category`, `mode`, `sub_category`,  `wholesale_price`, `sub_sub_category`, `shipping_charge`, `tax`, `product_code`) VALUES (NULL, '$product_brand', '$product5','$size_ids','$color_ids', '$product6', '$product7','$weight','$product_gst', '$product8', '$points', '$bv', '$gp','$image', '$product20', '".date('Y-m-d')."', CURRENT_TIMESTAMP, '".date('Y-m-d')."', '0', '$product1', '$product11', '$sub_category', '$wholesale_price', '$product3', '$product12', '$product13', '$product4')";die();
  //$addProduct=  mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `eshop_products` (`product_id`, `product_type`, `product_brand`, `product_name`, `size_ids`, `color_ids`, `qty`, `price`,`weight`,`product_gst`, `discount`, `points`, `bv`, `gp`, `actual_image`, `image`, `m_image`, `l_image`, `description`, `date`, `add_date_time`, `last_modify`, `status`, `category`, `mode`, `sub_category`,  `wholesale_price`, `sub_sub_category`, `shipping_charge`, `tax`, `product_code`) VALUES (NULL, '$producttype', '$product_brand', '$product5','$size_ids','$color_ids', '$product6', '$product7','$weight','$product_gst', '$product8', '$points', '$bv', '$gp', '$name1', '$name2', '$name3','$name4', '$product20', '".date('Y-m-d')."', CURRENT_TIMESTAMP, '".date('Y-m-d')."', '0', '$product1', '$product11', '$sub_category', '$wholesale_price', '$product3', '$product12', '$product13', '$product4')");
  $addProduct=  mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `eshop_products` (`product_id`, `product_type`, `product_brand`, `product_name`, `size_ids`, `qty`, `price`,`weight`,`product_gst`, `discount`, `bv`, `dp`,`rp`, `actual_image`, `image`, `m_image`, `l_image`, `description`, `date`, `add_date_time`, `last_modify`, `status`, `category`, `mode`, `sub_category`,  `wholesale_price`, `sub_sub_category`, `shipping_charge`, `tax`, `product_code`, `hsn_code`, `sub_product`) VALUES (NULL, '$product_type', '$product_brand', '$product5', '$size_ids', '$product6', '$product7','$weight','$product_gst', '$product8', '$bv', '$dp',  '$rp', '$name1', '$name2', '$name3','$name4', '$product20', '".date('Y-m-d')."', CURRENT_TIMESTAMP, '".date('Y-m-d')."', '0', '$product1', '$product11', '$sub_category', '$wholesale_price', '$product3', '$product12', '$product13', '$product4', '$hsn_code', '$ssb')");
  //$addProductfiltre=  mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `eshop_products_filter_cat` (`productid`, `filter_cat_type`,`date`) VALUES ('$producttype', '$filter_category', '".date('Y-m-d')."')");
  			
  	$last_id = mysqli_insert_id($GLOBALS["___mysqli_ston"]);
    
      header("location:eshop-manage-product.php?msg=Product Added Successfully !");

}

	/*if($addProduct){
		
     //multiple image
        if($_FILES['multiFiles']['name']!=""){
        for ($i = 0; $i < $count; $i++) {
          $tmp=$_FILES['multiFiles']['tmp_name'][$i];
         $files=time().basename($_FILES['multiFiles']['name'][$i]);
         $serverpath="product_images/".$files;
         move_uploaded_file($tmp,$serverpath);
        //  echo "INSERT INTO product_image SET sku_id='$sku_id',product_id='$last_id',product_sub_image='$files',status='1',created_on=Now()";die();
          $addImage = mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO product_image SET sku_id='$sku_id',product_id='$last_id',product_sub_image='$files',status='1',created_on=Now()");	  
           header("location:eshop-manage-product.php?msg=Product Added Successfully !");
        }
        }
	}*/
         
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
    <script src="http://ajax.googleapis.com/ajax/libs/jquery/2.1.0/jquery.min.js"></script>
    
</head>
<!-- <script type="text/javascript">
$(document).ready(function () {
    $('#checkBtn').click(function() {
      checked = $("input[type=checkbox]:checked").length;

      if(!checked) {
        alert("You must check at least one Product Type.");
        return false;
      }

    });
});

</script> -->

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
                                    
                                    <!--<div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Select any one</label>
                                        <div class="col-lg-10">
                                        <select name="product_type" class="form-control" required>
                                            <option value="">Select Category </option>
                                            <option value="0">Repurchase category </option>
                                            <option value="1">First buy category</option>
                                             <option value="2">Both category</option>
                                           </select>
                                        </div>
                                    </div>-->
                                    
                                  <!--   <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Sub Category</label>
                                        <div class="col-lg-10">
                                        <select name="sub_category" class="form-control" id="sub_category" >
                                            <option value="">--Select Sub Category--</option>
                                           
                                           </select>
                                        </div>
                                    </div> -->
                                  
                               <!-- <div class="form-group">
                                    <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product HSN Code</label>
                                    <div class="col-lg-10">
                                        <input type="text" name="hsn_code" class="form-control" required  value="<?php echo $data1['hsn_code'];?>" >
                                       
                                    </div>
                                </div>-->
                                   <!-- <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Unique Product Code</label>
                                        <div class="col-lg-10">
                                            <input type="text" name="product4" class="form-control" placeholder="Enter Unique Product Code" required>
                                           
                                        </div>
                                    </div>-->
                                    
                                     <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product Code</label>
                                        <div class="col-lg-10">
                                            <input type="text" name="product4" class="form-control" placeholder="Enter Product Code" required>
                                           
                                        </div>
                                    </div>
                                   
                                    <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product Name</label>
                                        <div class="col-lg-10">
                                            <input type="text" name="product5" class="form-control" placeholder="Enter Product Name" required value="" >
                                           
                                        </div>
                                    </div>
                                  <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product Size</label>
                                        <div class="col-lg-10">
                                            <select name="size_ids[]" class="form-control" multiple>
                                              <option value="">--Select Size--</option>
                                              
                                              <?php $action1=mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_size");
                                                    while($data1=mysqli_fetch_array($action1)) {
                                                ?>
                                                        <option value="<?php echo $data1['id'];?>"><?php echo $data1['size'];?></option>
                                                <?php } ?>
                                              
                                            </select>
                                        </div>
                                    </div>
                                    
                                     <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Select Products if you select bundle</label>
                                        <div class="col-lg-10">
                                            <select name="subproduct[]" class="form-control" multiple>
                                              <option value="">--Select Products if you select bundle--</option>
                                              
                                              <?php $action1=mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_products where size_ids != '29'");
                                                    while($data1=mysqli_fetch_array($action1)) {
                                                ?>
                                                        <option value="<?php echo $data1['product_id'];?>"><?php echo $data1['product_name'];?></option>
                                                <?php } ?>
                                              
                                            </select>
                                        </div>
                                    </div>
                                   
                                 <!--    <div class="form-group">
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
                                    </div> -->
                                    
                                    <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product Quantity</label>
                                        <div class="col-lg-10">
                                            <input type="text" name="product6" class="form-control" placeholder="Enter Product Quantity" required value="" >
                                           
                                        </div>
                                    </div>
                                    
                                     <!-- <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product Weight</label>
                                        <div class="col-lg-10">
                                            <input type="text" name="weight" class="form-control" placeholder="Enter Product Weight"  value="" >
                                        </div>
                                    </div> -->
                               
                                    <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product MRP</label>
                                        <div class="col-lg-10">
                                            <input type="text" name="product7" class="form-control" placeholder="Enter Product MRP Price" required value="" >
                                           
                                        </div>
                                    </div>
                                <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product DP</label>
                                        <div class="col-lg-10">
                                            <input type="text" name="dp" class="form-control" placeholder="Enter Product  DP" required value="" >
                                           
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product PV</label>
                                        <div class="col-lg-10">
                                            <input type="text" name="bv" class="form-control" placeholder="Enter Product  PV" required value="" >
                                           
                                        </div>
                                    </div>
                                  <!--  <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product Discount</label>
                                        <div class="col-lg-10">
                                            <input type="number" name="product8" class="form-control" placeholder="Enter Discount Percentage" required value="" >
                                           
                                        </div>
                                    </div>-->
                                 
                                    <!--<div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product SRP</label>
                                        <div class="col-lg-10">
                                            <input type="text" name="bv" class="form-control" placeholder="Enter Product SRP" required value="" >
                                           
                                        </div>
                                    </div>-->

                                  <!-- <div class="form-group">
                                     <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product BV</label>
                                      <div class="col-lg-10">
                                           <input type="text" name="rp" class="form-control" placeholder="Enter Product RSV" required value="" >
                                           
                                       </div>
                                    </div>-->

                                
                               
                                 <!-- <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Shipping Charge (USD)</label>
                                        <div class="col-lg-10">
                                            <input type="text" name="product12" class="form-control" placeholder="Enter Shipping Charge"  value="" >
                                           
                                        </div>
                                    </div>-->
                                <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product Tax Charges (USD)</label>
                                        <div class="col-lg-10">
                                            <input type="text" name="product_gst" class="form-control" placeholder="Enter Product Tax" required value="" >
                                           
                                        </div>
                                    </div>
                                 <div class="form-group">
                                    <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Freight Charges (USD)</label>
                                    <div class="col-lg-10">
                                        <input type="text" name="product13" class="form-control" placeholder="Enter Freight Charges" required value="" >
                                       
                                    </div>
                                </div>
                                    <!--<div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product Image</label>
                                        <div class="col-lg-10">
                                            <input type="file" name="file_name" class="form-control" required  >
                                           
                                        </div>
                                    </div>-->
                                    <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Main Image</label>
                                        <div class="col-lg-10">
                                            <input type="file" name="image" class="form-control" required  >
                                           
                                        </div>
                                        <span style="color:red">Note : Please Upload Image In Ratio 500*300 PX</span>
                                    </div>
                                    <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product Image 1</label>
                                        <div class="col-lg-10">
                                            <input type="file" name="image2" class="form-control">
                                           
                                        </div>
                                       <span style="color:red">Note : Please Upload Image In Ratio 500*300 PX</span>
                                    </div>
                                    <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product Image 2</label>
                                        <div class="col-lg-10">
                                            <input type="file" name="image3" class="form-control">
                                           
                                        </div>
                                        <span style="color:red">Note : Please Upload Image In Ratio 500*300 PX</span>
                                    </div>
                                    <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product Image 3</label>
                                        <div class="col-lg-10">
                                            <input type="file" name="image4" class="form-control" >
                                           
                                        </div>
                                        <span style="color:red">Note : Please Upload Image In Ratio 500*300 PX</span>
                                    </div>
                                    
                                    
                                    
                                    <!--<div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product SubImage</label>
                                        <div class="col-lg-10">
                                            <input type="file" id="multiFiles" name="multiFiles[]" multiple="multiple"/>
                                           
                                        </div>
                                    </div>-->
                     
                                    <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Description</label>
                                        <div class="col-lg-10">
                                            <textarea name="product20" id="editor2" class="form-control"></textarea>
                                           
                                        </div>
                                    </div>
                                       
                                    <div class="form-group">
                                        <div class="col-lg-offset-2 col-lg-10">
                                            <input type="submit" class="btn btn-primary" id="checkBtn" name="submits" value="Submit">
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

</body>
</html>