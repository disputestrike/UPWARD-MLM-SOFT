<?php
include("../lib/config.php");

if(isset($_GET['product_id']) && $_GET['image_type']=='l_image')
    {
        $updateQuery = mysqli_query($GLOBALS["___mysqli_ston"], 'UPDATE eshop_products set l_image = "" WHERE product_id = "'.$_GET['product_id'].'"');
        $result = mysqli_query($connection, $updateQuery);
            echo 'Image removed successfully.';
    }
    
    if(isset($_GET['product_id']) && $_GET['image_type']=='m_image')
    {
        $updateQuery2 = mysqli_query($GLOBALS["___mysqli_ston"], 'UPDATE eshop_products set m_image = "" WHERE product_id = "'.$_GET['product_id'].'"');
        $result = mysqli_query($connection, $updateQuery2);
            echo 'm_image removed successfully.';
    }
    
    if(isset($_GET['product_id']) && $_GET['image_type']=='image')
    {
        $updateQuery2 = mysqli_query($GLOBALS["___mysqli_ston"], 'UPDATE eshop_products set image = "" WHERE product_id = "'.$_GET['product_id'].'"');
        $result = mysqli_query($connection, $updateQuery2);
            echo 'image removed successfully.';
    }
    
    if(isset($_GET['product_id']) && $_GET['image_type']=='actual_image')
    {
        $updateQuery2 = mysqli_query($GLOBALS["___mysqli_ston"], 'UPDATE eshop_products set actual_image = "" WHERE product_id = "'.$_GET['product_id'].'"');
        $result = mysqli_query($connection, $updateQuery2);
            echo 'image removed successfully.';
    }
    else{
            echo 'Invalid request.';
        }
    mysqli_close($connection);
?>