<?php
include("../lib/config.php");
// manage secure login of user account
if(!isset($_SESSION['token_id'])){
  header("Location:login.php");
}
else if(isset($_SESSION['token_id'])){
  if($_SESSION['token_id'] != md5($_SESSION['user_id'])){
    header("Location:login.php");
  }
  
  else{
  
    $condition = " where user_id ='".$_SESSION['user_id']."'";
    $args_user = $mxDb->get_information('admin', '*', $condition,true, 'assoc');
  }
}
// store random no for security
$_SESSION['rand'] = mt_rand(1111111,9999999); 

$id=$_GET['id'];
  
date_default_timezone_set("Africa/Lagos");
$date = date ("Y-m-d H:i:s");

if(isset($_POST['submits'])){
    
    $subproduct   =   $_POST['subproduct'];
 
  $ssb= implode(",",$subproduct);
    
   $cin=count($_FILES['image']['name']); 
  // print_r($_FILES['image']); die;
    if($cin>=6)
    {
      header('location:eshop-edit-product.php?msg=Only 5 Images Are Allowed');exit;
    }

$product1=$_POST['product1'];
    $product_type   =   $_POST['product_type'];
$product_brand = $_POST['product_brand'];

$product2=$_POST['product2'];
$product3=$_POST['product3'];
$product4=$_POST['product4'];
$product5= mysqli_real_escape_string($GLOBALS["___mysqli_ston"],$_POST['product5']);
$product6=$_POST['product6'];
$product7=$_POST['product7'];
$product_gst=$_POST['product_gst'];
$product8=$_POST['product8'];
$product9=$_POST['product9'];
$product10=$_POST['product10'];
$product11=$_POST['product11'];
$product12=$_POST['product12'];
$product13=$_POST['product13'];
$product15=$_POST['product15'];
$product16=$_POST['product16'];
$product17=$_POST['product17'];
$product18=$_POST['product18'];
$product19=$_POST['product19'];
$product20=mysqli_real_escape_string($GLOBALS["___mysqli_ston"],$_POST['product20']);
$display_category=$_POST['display_category'];
$fcs=$_POST['fcs'];
$bv = $_POST['bv'];
$gp = $_POST['gp'];
$hsn_code = $_POST['hsn_code'];

//echo print_r($_POST['size_ids']); die;
$wholesale_price=$_POST['wholesale_price'];
$points=$_POST['points'];
$dp=$_POST['dp'];
$rp=$_POST['rp'];

$size_ids = implode(',',$_POST['size_ids']);
//$color_ids = implode(',',$_POST['color_ids']);
$delvry = '';


    /*if($_FILES['image']['name'] != ''){
        $image=time()."main_".$_FILES['image']['name'];
        $uploads_dir = 'product_images';
        $tmp_name =$_FILES["image"]["tmp_name"];
        move_uploaded_file($tmp_name, $uploads_dir."/".$image); 
   
    }else{
        $image = $_POST['old_image'];
    }*/

  if ($_POST['allcountry'] == 'ALL') {
    $delvry = $_POST['allcountry'];
  }else{
      foreach ($_POST['delivery'] as $key => $value) {
        $delvry .= $value.',';
      }
      $delvry = trim($delvry,',');
  }
  
  $c = $_POST['producttype'];
  $d = implode(",",$c);
  
 if($_FILES['image']['name']!="")
{
    $n1=$_FILES['image']['name'];
    $ext1=end(explode('.', $n1));
    $name1=uniqid().'.'.$ext1;
    $loc1='product_images/'.$name1;
    $tmp1=$_FILES['image']['tmp_name'];
    $m1=move_uploaded_file($tmp1,$loc1);
    if (!$m1)
    {
      header('location:eshop-edit-product.php?msg=Image1 Upload Failed');
    }

}
else
{
  $name1=mysqli_real_escape_string($GLOBALS['___mysqli_ston'],$_POST['image_1']);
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
      header('location:eshop-edit-product.php?msg=Image2 Upload Failed');
    }

}
else
{
  $name2=mysqli_real_escape_string($GLOBALS['___mysqli_ston'],$_POST['image_2']);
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
      header('location:eshop-edit-product.php?msg=Image3 Upload Failed');
    }

}
else
{
  $name3=mysqli_real_escape_string($GLOBALS['___mysqli_ston'],$_POST['image_3']);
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
      header('location:eshop-edit-product.php?msg=Image4 Upload Failed');
    }

}
else
{
  $name4=mysqli_real_escape_string($GLOBALS['___mysqli_ston'],$_POST['image_4']);
}

 
  $sku = mt_rand(10,1000);
    $sku_id = 'Pro'.$sku;
   
      $editProduct = mysqli_query($GLOBALS["___mysqli_ston"], 'update eshop_products set product_type="'.$product_type.'", category="'.$product1.'", product_code="'.$product4.'", product_brand="'.$product_brand.'", product_name="'.$product5.'",size_ids="'.$size_ids.'",color_ids="'.$color_ids.'", qty="'.$product6.'", price="'.$product7.'", product_gst="'.$product_gst.'",discount="'.$product8.'", bv="'.$bv.'", dp="'.$dp.'",rp="'.$rp.'", mode="'.$product11.'", shipping_charge="'.$product12.'", description="'.$product20.'", actual_image="'.$name1.'", image="'.$name2.'", m_image="'.$name3.'", l_image="'.$name4.'", hsn_code="'.$hsn_code.'", tax="'.$product13.'", sub_product="'.$ssb.'" where product_id="'.$id.'"');
//$editProductfilter = mysqli_query($GLOBALS["___mysqli_ston"], 'update eshop_products_filter_cat set filter_cat_type="'.$filter_category.'", date="'.date("Y-m-d").'"  where product_id="'.$id.'"');

	$last_id = mysqli_insert_id($GLOBALS["___mysqli_ston"]);
	
 	/*if($editProduct){
 	  
		//multiple image
        if($_FILES['multiFiles']['name']!=""){
        for ($i = 0; $i < $count; $i++) {
          $tmp=$_FILES['multiFiles']['tmp_name'][$i];
         $files=time().basename($_FILES['multiFiles']['name'][$i]);
         $serverpath="product_images/".$files;
         move_uploaded_file($tmp,$serverpath);
        //  echo "INSERT INTO product_image SET sku_id='$sku_id',product_id='$last_id',product_sub_image='$files',status='1',created_on=Now()";die();
          $addImage = mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO product_image SET sku_id='$sku_id',product_id='$last_id',product_sub_image='$files',status='1',created_on=Now()");	  
          }
        }

		
	}  */
  header("location:eshop-manage-product.php?msg=Product Updated Successfully !"); 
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

            <div class="row">
                <div class="col-lg-12">
                    <section class="panel">
                        <header class="panel-heading">
                           Edit Product<span style="float:right;color:red;"><?php echo @$_GET['msg'];?></span>
                        </header>
                        
                        <?php 
                        $data1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_products where product_id='$id'"));
                        
                        $recievedtype = $data1['product_type'];
                        $productType = explode(",",$recievedtype);
                        ?>
                       
                        
                        <div class="panel-body">
                            <form class="form-horizontal" role="form" method="post" enctype="multipart/form-data">

                           

                            <div class="form-group">
                                <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label"> Category</label>
                                <div class="col-lg-10">
                                          <select name="product1" class="form-control" onChange="subCategory(this.value)">
                                <?php $action=mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_categories where parent_cat=0 and status=0");
                                    while($data=mysqli_fetch_array($action)) {
                                   ?>
                                   <option value="<?php echo $data['category_id'];?>" <?php if($data1['category']==$data['category_id']) { ?> selected <?php } ?>><?php echo $data['name'];?></option>
                                   <?php } ?>
                                   </select>
                                </div>
                            </div>
                            
                             <!-- <div class="form-group">
                                        <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Select any one</label>
                                        <div class="col-lg-10">
                                        <select name="product_type" class="form-control" required>
                               
                                          <option value="">Select Category </option>
                                        <option value="0" <?php if($data1['product_type']=='0') { echo 'selected';  } ?> >Repurchase category </option>
                                            <option value="1" <?php if($data1['product_type']=='1') { echo 'selected';  } ?> >First buy category</option>
                                             <option value="2" <?php if($data1['product_type']=='2') { echo 'selected';  } ?> >Both category</option>
                                             
                                           </select>
                                        </div>
                                    </div>-->
                                    
                           <!--  <div class="form-group">
                                <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Sub Category</label>
                                <div class="col-lg-10">
                                    <select name="product2" class="form-control" id="sub_category" >
                                <?php $action=mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_categories where parent_cat='".$data1['category']."' and status=0");
                                    while($data=mysqli_fetch_array($action)) {
                                   ?>
                                   <option value="<?php echo $data['category_id'];?>" <?php if($data1['sub_category']==$data['category_id']) { ?> selected <?php } ?>><?php echo $data['name'];?></option>
                                   <?php } ?>
                                   </select>
                                </div>
                            </div> -->
                           
                           
                          
                                <div class="form-group">
                                    <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product Name</label>
                                    <div class="col-lg-10">
                                        <input type="text" name="product5" class="form-control" placeholder="Enter Product Name" required value="<?php echo $data1['product_name'];?>" >
                                       
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product Size</label>
                                    <div class="col-lg-10">
                                        <select name="size_ids[]" class="form-control" multiple>
                                          <option value="0" <?php if ($data1['size_ids'] == '' || $data1['size_ids'] == '0') { echo "selected"; } ?>>--Select Size--</option>
                                            <?php $action2=mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_size");
                                                while($data2=mysqli_fetch_array($action2)) {
                                            ?>
                                                <option value="<?php echo $data2['id'];?>" <?php if (strpos($data1['size_ids'], $data2['id']) !== false) { echo "selected"; } ?> ><?php echo $data2['size'];?></option>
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
                                                    while($data12=mysqli_fetch_array($action1)) {
                                                ?>
                                                        <option value="<?php echo $data12['product_id'];?>"><?php echo $data12['product_name'];?></option>
                                                <?php } ?>
                                              
                                            </select>
                                        </div>
                                    </div>
                                 
                                 <div class="form-group">
                                <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product Code</label>
                                <div class="col-lg-10">
                                    <input type="text" name="product4" class="form-control" placeholder="Enter Product Code" required value="<?php echo $data1['product_code'];?>" >
                                   
                                </div>
                            </div>
                                    <!-- <div class="form-group">
                                    <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product HSN Code</label>
                                    <div class="col-lg-10">
                                        <input type="text" name="hsn_code" class="form-control"  value="<?php echo $data1['hsn_code'];?>" >
                                       
                                    </div>
                                </div>-->
                               
                               
                                 <div class="form-group">
                                    <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product Quantity</label>
                                    <div class="col-lg-10">
                                        <input type="text" name="product6" class="form-control" value="<?php echo $data1['qty'];?>" >
                                       
                                    </div>
                                </div>
                               
                                <div class="form-group">
                                    <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product MRP</label>
                                    <div class="col-lg-10">
                                        <input type="text" name="product7" class="form-control" placeholder="Enter Product MRP Price" required value="<?php echo $data1['price'];?>" >
                                       
                                    </div>
                                </div>
                                  <div class="form-group">
                                    <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product DP</label>
                                    <div class="col-lg-10">
                                        <input type="text" name="dp" class="form-control" placeholder="Enter Product  DP" required value="<?php echo $data1['dp'];?>" >
                                       
                                    </div>
                                </div>
                               <div class="form-group">
                                    <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product PV</label>
                                    <div class="col-lg-10">
                                        <input type="text" name="bv" class="form-control" placeholder="Enter Product PV" required value="<?php echo $data1['bv'];?>" >
                                       
                                    </div>
                                </div>
                                <!--<div class="form-group">
                                    <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product Discount</label>
                                    <div class="col-lg-10">
                                        <input type="number" name="product8" class="form-control" placeholder="Enter Discount Percentage" required value="<?php echo $data1['discount'];?>" >
                                       
                                    </div>
                                </div>-->
                                <!--<div class="form-group">
                                    <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product SRP</label>
                                    <div class="col-lg-10">
                                        <input type="text" name="bv" class="form-control" placeholder="Enter Product SRP" required value="<?php echo $data1['bv'];?>" >
                                       
                                    </div>
                                </div>-->
                               <!-- <div class="form-group">
                                    <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product RSV</label>
                                    <div class="col-lg-10">
                                        <input type="text" name="rp" class="form-control" placeholder="Enter Product RSV" required value="<?php echo $data1['rp'];?>" >
                                       
                                    </div>
                                </div>-->

                                <!--<div class="form-group">-->
                                <!--    <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product RP</label>-->
                                <!--    <div class="col-lg-10">-->
                                <!--        <input type="text" name="rp" class="form-control" placeholder="Enter Product  RP" required value="<?php echo $data1['rp'];?>" >-->
                                       
                                <!--    </div>-->
                                <!--</div>-->
                            
                               
                            
                               <!-- <div class="form-group">
                                    <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Shipping Charge (USD)</label>
                                    <div class="col-lg-10">
                                        <input type="text" name="product12" class="form-control" placeholder="Enter Shipping Charge"  value="<?php echo $data1['shipping_charge'];?>" >
                                       
                                    </div>
                                </div> -->
                               <div class="form-group">
                                    <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product Tax Charge (USD)</label>
                                    <div class="col-lg-10">
                                        <input type="text" name="product_gst" class="form-control" placeholder="Enter Tax Charge" required value="<?php echo $data1['product_gst'];?>" >
                                       
                                    </div>
                                </div>
                              <div class="form-group">
                                    <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Freight Charges (USD)</label>
                                    <div class="col-lg-10">
                                        <input type="text" name="product13" class="form-control" placeholder="Enter Freight Charge"  value="<?php echo $data1['tax'];?>" >
                                       
                                    </div>
                                </div>
                                <!-- <div class="form-group">
                                    <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product Images</label>
                                    <div class="col-lg-10">
                                    <img src="product_images/<?php echo $data1['image'];?>" style="width:100px;" alt="Image N/A">
                                    <input type="file" name="image" class="form-control"  >
                                    </div>
                                </div>
                   
                                <div class="form-group">
                                    <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product SubImages</label>
                    <?php $product_sub_image = mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM product_image WHERE product_id='" . $id . "' ORDER BY id ASC");
                       while ($row_subimage = mysqli_fetch_assoc($product_sub_image)) { ?> 
                                    <div class="col-lg-10">
                                    <img src="product_images/<?php echo $row_subimage['product_sub_image'];?>" style="width:100px;" alt="Image N/A">
                                    <input type="file" name="multiFiles[]" class="form-control"  >
                                    </div>
                                <?php }  ?>
                                </div>-->
                               

                                <div class="form-group">
                                    <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Main Image</label>
                                    <div class="col-lg-10">
                                     <?php if($data1['actual_image'] != ''){ ?>
                                        <img id="actual_imagePreview" src="product_images/<?php echo $data1['actual_image'];?>" style="width:100px;" alt="Image N/A">
                                        <button type="button" class="btn btn-danger btn-sm" onclick="actual_image('actual_image', '<?php echo $data1['product_id'];?>')">Remove</button>
                                    <?php } ?>
                                        <input type="file" name="image" class="form-control">
                                        <input type="hidden" name="image_1" value="<?php echo $data1['actual_image'];?>">
                                    </div>
                                </div>
                                
                                
                               <div class="form-group">
                                    <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product Image 1</label>
                                    <div class="col-lg-10">
                                        <?php if($data1['image'] != ''){ ?>
                                        <img id="image_imagePreview" src="product_images/<?php echo $data1['image'];?>" style="width:100px;" alt="Image N/A">
                                        <button type="button" class="btn btn-danger btn-sm" onclick="remove_image('image', '<?php echo $data1['product_id'];?>')">Remove</button>
                                    <?php } ?>
                                        <input type="file" name="image2" class="form-control">
                                        <input type="hidden" name="image_2" value="<?php echo $data1['image'];?>">
                                       
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product Image 2</label>
                                    <div class="col-lg-10">
                                         <?php if($data1['m_image'] != ''){ ?>
                                        <img id="m_imagePreview" src="product_images/<?php echo $data1['m_image'];?>" style="width:100px;" alt="Image N/A">
                                        <button type="button" class="btn btn-danger btn-sm" onclick="remove_m_image('m_image', '<?php echo $data1['product_id'];?>')">Remove</button>
                                    <?php } ?>
                                        <input type="file" name="image3" class="form-control" >
                                        <input type="hidden" name="image_3" value="<?php echo $data1['m_image'];?>">
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Product Image 3</label>
                                    <div class="col-lg-10">
                                        <?php if ($data1['l_image'] != '') { ?>
                                            <img id="imagePreview" src="product_images/<?php echo $data1['l_image']; ?>" style="width:100px;" alt="Image N/A">
                                            <button type="button" class="btn btn-danger btn-sm" onclick="removeImage('l_image', '<?php echo $data1['product_id']; ?>')">Remove</button>
                                        <?php } ?>
                                        <input type="file" name="image4" class="form-control">
                                        <input type="hidden" name="image_4" value="<?php echo $data1['l_image']; ?>">
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="inputEmail1" class="col-lg-2 col-sm-2 control-label">Description</label>
                                    <div class="col-lg-10">
                                        <textarea name="product20" id="editor2" class="form-control"><?php echo $data1['description'];?></textarea>
                                       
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
                              <script type="text/javascript">
                // delete record
                delete_item2 = function(id,pid,im){
                  
                   if(confirm("Do you want to delete this record?")){
                      var url = 'delete-more-images.php?dpid='+id+'&mpid='+pid+'&dfid='+im;
                        window.location.href=url;
                    }
                }
                
function subCategory(cat_id){
  var cat_id = cat_id;
  $.ajax({
    type: "GET",
    url: "get_subcategory.php",
    data: "cat_id="+cat_id, 
    cache: false,
    success: function(data){
        //alert(data);
      $("#sub_category").html(data);
    }
  });
}
                </script>

            <!--footer section start-->
           <?php include("footer.php");?>
            <!--footer section end-->


        </div>
        <!-- body content end-->
        
    </section>



<!-- Placed js at the end of the document so the pages load faster -->
<script src="js/jquery-1.10.2.min.js"></script>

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

<!------------------------- START Delete Main Image Code ------------------------->
<script>
    function actual_image(inputName3, productId)
    {
        var actual_imagePreview = document.getElementById('actual_imagePreview');
        var xhr = new XMLHttpRequest();
        xhr.onreadystatechange = function()
        {
            if (xhr.readyState == 4 && xhr.status == 200) {
                actual_imagePreview.src = '<?php echo $data1['actual_image']; ?>';
                alert('Delete Product Main Image successfully');
                location.reload();
        }
        };
        xhr.open('GET', 'remove_image.php?product_id=' + productId +'&image_type=' + inputName3, true);
        xhr.send();
        document.getElementsByName(inputName3)[0].value = '';
    }
</script>
<!-------------------------- END Delete Main Image Code -------------------------->

<!------------------------- START Delete Image 1 Code ------------------------->
<script>
    function remove_image(inputName2, productId)
    {
        var image_imagePreview = document.getElementById('image_imagePreview');
        var xhr = new XMLHttpRequest();
        xhr.onreadystatechange = function()
        {
            if (xhr.readyState == 4 && xhr.status == 200) {
                image_imagePreview.src = '<?php echo $data1['image']; ?>';
                alert('Delete Product Image 1 successfully');
                location.reload();
        }
        };
        xhr.open('GET', 'remove_image.php?product_id=' + productId +'&image_type=' + inputName2, true);
        xhr.send();
        document.getElementsByName(inputName2)[0].value = '';
    }
</script>
<!-------------------------- END Delete Image 1 Code -------------------------->

<!------------------------- START Delete Image 2 Code ------------------------->
<script>
    function remove_m_image(inputName1, productId) {
        var m_imagePreview = document.getElementById('m_imagePreview');
        var xhr = new XMLHttpRequest();
        xhr.onreadystatechange = function() 
        {
            if (xhr.readyState == 4 && xhr.status == 200) {
                m_imagePreview.src = '<?php echo $data1['m_image'];?>';
                alert('Delete Product Image 2 successfully');
                location.reload();
            }
        };
        xhr.open('GET', 'remove_image.php?product_id=' + productId + '&image_type=' + inputName1, true);
        xhr.send();
        document.getElementsByName(inputName1)[0].value = '';
    }
</script>
<!-------------------------- END Delete Image 2 Code -------------------------->


<!------------------------- START Delete Image 3 Code ------------------------->
<script>
    function removeImage(inputName, productId)
    {
        var imagePreview = document.getElementById('imagePreview');
        var xhr = new XMLHttpRequest();
        xhr.onreadystatechange = function()
        {
            if (xhr.readyState == 4 && xhr.status == 200) {
                imagePreview.src = '<?php echo $data1['l_image']; ?>';
                alert('Delete Product Image 3 successfully');
                location.reload();
        }
        };
        xhr.open('GET', 'remove_image.php?product_id=' + productId +'&image_type=' + inputName, true);
        xhr.send();
        document.getElementsByName(inputName)[0].value = '';
    }
</script>
<!-------------------------- END Delete Image 3 Code -------------------------->



</body>
</html>