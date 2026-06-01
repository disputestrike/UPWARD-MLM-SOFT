<?php
$user_id=$_SESSION['user_id'];
// echo $user_id;die;

$privileage = array();

$where_privileage = " where admin_id='".$user_id."'";

        // get privileage

$args_privileage = $mxDb->get_information('admin_privileges', 'privilege_page', $where_privileage, false, 'assoc');

    if( $args_privileage )
    {
       foreach( $args_privileage as $privil )
        {
            $privileage[] = $privil['privilege_page'];
        }
    }
    
    
    // country wise data get --------------------------------------------------------------------------------------------------------------
    
        $admincnt=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from admin where user_id='".$user_id."'"));
         if($admincnt['country']=='All')
        {
         $country=''; 
          
        }else{
            $country=" where country = '" . $admincnt['country'] . "' "; 
        }
        
        // second condition ----------------------------------------------------------------------------------------------------------
        
         $admincntwh=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from admin where user_id='".$user_id."'"));
         if($admincntwh['country']=='All')
        {
         $countrywh=''; 
          
        }else{
            $countrywh = " country = '" . $admincntwh['country'] . "' ";  
           
        }
        
        // for and-----------------------------------------------------------------------------------------------------
        
        $admincntwand=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from admin where user_id='".$user_id."'"));
        if($admincntwand['country']=='All')
        {
           $countryand=''; 
          
        }else{
           $countryand = " and country = '" . $admincntwand['country'] . "' ";  
           
        }
        
?> 
<div class="sidebar-left">
<div class="sidebar-left-info">
                <!-- visible small devices start-->
                <div class=" search-field">  </div>
                <!-- visible small devices end-->

                <!--sidebar nav start-->
                <ul class="nav nav-pills nav-stacked side-navigation">
                   <!-- <li>
                        <h3 class="navigation-title">Navigation</h3>
                    </li>-->
                    <li class="active"><a href="index.php"><i class="fa fa-home"></i> <span>Dashboard</span></a></li>
                    <?php if($admincntwh['username']=='admin') {?>
                   <li><a href="export-databse.php"><i class="fa fa-download"></i> <span>Database Backup</span></a></li> 
                    <?php }?>
                    <li class="menu-list">
                        <a href="#"><i class="fa fa-users"></i>  <span>User Management</span></a>
                        <ul class="child-list">
                    <?php $men=mysqli_query($GLOBALS["___mysqli_ston"], "select * from sub_admin_sub_category where cat_id='1'");
                    while($menu=mysqli_fetch_array($men))
                    {?>  
                    <?php $link=$menu['link'];?>  
                    <?php if(in_array($link,$privileage)):?>
                            <li><a href="<?php echo $menu['link'];?>"><?php echo $menu['sub_cat_name'];?></a></li>
                    <?php endif; ?>  
                    <?php } ?> 
                        </ul>
                    </li>
                  <li class="menu-list">
                        <a href="#"><i class="fa fa-users"></i>  <span>Preferred Customers & Orders Management</span></a>
                        <ul class="child-list">
                            
                <?php $men=mysqli_query($GLOBALS["___mysqli_ston"], "select * from sub_admin_sub_category where cat_id='28'");
                    while($menu=mysqli_fetch_array($men))
                    {
                    ?>  
                    <?php $link=$menu['link'];?>  
                    <?php if(in_array($link,$privileage)):?>
                            <li><a href="<?php echo $menu['link'];?>"><?php echo $menu['sub_cat_name'];?></a></li>
                    <?php endif; ?>  <?php  } ?> 
                         </ul>
                    </li>
                    
                     <li class="menu-list">
                        <a href="#"><i class="fa fa-users"></i>  <span>Retail And Guest Customer Order List</span></a>
                        <ul class="child-list">
                            <?php $men=mysqli_query($GLOBALS["___mysqli_ston"], "select * from sub_admin_sub_category where cat_id='29'");
                                while($menu=mysqli_fetch_array($men))
                                {
                                ?>  
                                <?php $link=$menu['link'];?>  
                                <?php if(in_array($link,$privileage)):?>
                                        <li><a href="<?php echo $menu['link'];?>"><?php echo $menu['sub_cat_name'];?></a></li>
                                <?php endif; ?>  <?php  } ?> 
                         </ul>
                    </li>
                    
                    
                     <li class="menu-list"><a href=""><i class="fa fa-book"></i> <span>Package Management</span></a>
                        <ul class="child-list">
                            <?php $men=mysqli_query($GLOBALS["___mysqli_ston"], "select * from sub_admin_sub_category where cat_id='24'");
                    while($menu=mysqli_fetch_array($men))
                    {
                    ?>  
                    <?php $link=$menu['link'];?>  
                    <?php if(in_array($link,$privileage)):?>
                            <li><a href="<?php echo $menu['link'];?>"><?php echo $menu['sub_cat_name'];?></a></li>
                    <?php endif; ?>  <?php  } ?>
                        </ul>
                    </li> 
                    
                    
                    
                    <li class="menu-list">
                        <a href="#"><i class="fa fa-users"></i>  <span>E Pins Manage</span></a>
                        <ul class="child-list">
                    <?php $men=mysqli_query($GLOBALS["___mysqli_ston"], "select * from sub_admin_sub_category where cat_id='40'");
                    while($menu=mysqli_fetch_array($men))
                    {
                    ?>  
                    <?php $link=$menu['link'];?>  
                    <?php if(in_array($link,$privileage)):?>
                            <li><a href="<?php echo $menu['link'];?>"><?php echo $menu['sub_cat_name'];?></a></li>
                    <?php endif; ?>  <?php  } ?> 
                                            

                        </ul>
                    </li>
                    
                    
                    <li class="menu-list">
                        <a href="#"><i class="fa fa-users"></i>  <span>Discount Code Manage</span></a>
                        <ul class="child-list">
                    <?php $men=mysqli_query($GLOBALS["___mysqli_ston"], "select * from sub_admin_sub_category where cat_id='221'");
                    while($menu=mysqli_fetch_array($men))
                    {
                    ?>  
                    <?php $link=$menu['link'];?>  
                    <?php if(in_array($link,$privileage)):?>
                            <li><a href="<?php echo $menu['link'];?>"><?php echo $menu['sub_cat_name'];?></a></li>
                    <?php endif; ?>  <?php  } ?> 
                                            

                        </ul>
                    </li>
                    
                    
                     <li class="menu-list">
                        <a href="#"><i class="fa fa-users"></i>  <span>User Fund Request Mgmt</span></a>
                        <ul class="child-list">
                    <?php $men=mysqli_query($GLOBALS["___mysqli_ston"], "select * from sub_admin_sub_category where cat_id='21'");
                    while($menu=mysqli_fetch_array($men))
                    {
                    ?>  
                    <?php $link=$menu['link'];?>  
                    <?php if(in_array($link,$privileage)):?>
                            <li><a href="<?php echo $menu['link'];?>"><?php echo $menu['sub_cat_name'];?></a></li>
                    <?php endif; ?>  <?php  } ?> 
                                            

                        </ul>
                    </li>
                    
                    <li class="menu-list">
                        <a href="#"><i class="fa fa-files-o"></i>  <span>Reports Management</span></a>
                        <ul class="child-list">
                    <?php $men=mysqli_query($GLOBALS["___mysqli_ston"], "select * from sub_admin_sub_category where cat_id='39' ");
                    while($menu=mysqli_fetch_array($men))
                    {
                    ?>  
                    <?php $link=$menu['link'];?>  
                    <?php if(in_array($link,$privileage)):?>
                            <li><a href="<?php echo $menu['link'];?>"><?php echo $menu['sub_cat_name'];?></a></li>
                    <?php endif; ?>  <?php  } ?>  
                    
                    <li><a href="product_wise_report_all.php">Product Wise Report</a></li>
                        </ul>
                        
                    </li>
                    
                 
                    
                    <li class="menu-list">
                        <a href="#"><i class="fa fa-shopping-cart"></i>  <span>Rank Achievers</span></a>
                        <ul class="child-list">
                       
                            <?php $men=mysqli_query($GLOBALS["___mysqli_ston"], "select * from sub_admin_sub_category where cat_id='17'");
                            while($menu=mysqli_fetch_array($men))
                            {
                            ?>  
                            <?php $link=$menu['link'];?>  
                            <?php if(in_array($link,$privileage)):?>
                                    <li><a href="<?php echo $menu['link'];?>"><?php echo $menu['sub_cat_name'];?></a></li>
                            <?php endif; ?>  <?php  } ?>   
                        
                        </ul>
                    </li>
              
                    
    
                   
                     <li class="menu-list">
                        <a href="#"><i class="fa fa-cog"></i>  <span>E Wallet Management</span></a>
                        <ul class="child-list">
                    <?php $men=mysqli_query($GLOBALS["___mysqli_ston"], "select * from sub_admin_sub_category where cat_id='12'");
                    while($menu=mysqli_fetch_array($men))
                    {
                    ?>  
                    <?php $link=$menu['link'];?>  
                    <?php if(in_array($link,$privileage)):?>
                            <li><a href="<?php echo $menu['link'];?>"><?php echo $menu['sub_cat_name'];?></a></li>
                    <?php endif; ?>  <?php  } ?> 
                 
                    
                        </ul>
                    </li>
           <li class="menu-list">
                        <a href="#"><i class="fa fa-cog"></i>  <span>Preferred Customers E Wallet Management</span></a>
                        <ul class="child-list">
                      <?php $men=mysqli_query($GLOBALS["___mysqli_ston"], "select * from sub_admin_sub_category where cat_id='18'");
                        while($menu=mysqli_fetch_array($men))
                        {?>  
                            <?php $link=$menu['link'];?>  
                                <?php if(in_array($link,$privileage)):?>
                                    <li><a href="<?php echo $menu['link'];?>"><?php echo $menu['sub_cat_name'];?></a></li>
                                <?php endif; ?>  <?php  } ?>
                        </ul>
                    </li>


                   <li class="menu-list">
                        <a href="#"><i class="fa fa-cog"></i>  <span>User Payout Management</span></a>
                        <ul class="child-list">
                    <?php $men=mysqli_query($GLOBALS["___mysqli_ston"], "select * from sub_admin_sub_category where cat_id='25'");
                    while($menu=mysqli_fetch_array($men))
                    {
                    ?>  
                    <?php $link=$menu['link'];?>  
                        <?php if(in_array($link,$privileage)):?>
                            <li><a href="<?php echo $menu['link'];?>"><?php echo $menu['sub_cat_name'];?></a></li>
                        <?php endif; ?>  <?php  } ?> 
                    </ul>
                    </li>
                    
                    <li class="menu-list">
                        <a href="#"><i class="fa fa-cog"></i>  <span>Closing Management</span></a>
                        <ul class="child-list">
                    <?php $men=mysqli_query($GLOBALS["___mysqli_ston"], "select * from sub_admin_sub_category where cat_id='26'");
                    while($menu=mysqli_fetch_array($men))
                    {
                    ?>  
                    <?php $link=$menu['link'];?>  
                        <?php if(in_array($link,$privileage)):?>
                            <li><a href="<?php echo $menu['link'];?>"><?php echo $menu['sub_cat_name'];?></a></li>
                        <?php endif; ?>  <?php  } ?> 
                    </ul>
                    </li>

                    <li class="menu-list">
                        <a href="#"><i class="fa fa-cog"></i>  <span>Query Ticket Management</span></a>
                        <ul class="child-list">
                    <?php $men=mysqli_query($GLOBALS["___mysqli_ston"], "select * from sub_admin_sub_category where cat_id='6'");
                    while($menu=mysqli_fetch_array($men))
                    {
                    ?>  
                    <?php $link=$menu['link'];?>  
                    <?php if(in_array($link,$privileage)):?>
                            <li><a href="<?php echo $menu['link'];?>"><?php echo $menu['sub_cat_name'];?></a></li>
                    <?php endif; ?>  <?php  } ?>      
                    
                        </ul>
                    </li>

                <li class="menu-list">
                        <a href="#"><i class="fa fa-shopping-cart"></i>  <span>Order Management</span></a>
                        <ul class="child-list">
                            <?php $men=mysqli_query($GLOBALS["___mysqli_ston"], "select * from sub_admin_sub_category where cat_id='35'");
                            while($menu=mysqli_fetch_array($men))
                            {
                            ?>  
                            <?php $link=$menu['link'];?>  
                            <?php if(in_array($link,$privileage)):?>
                                   <li><a href="<?php echo $menu['link'];?>"><?php echo $menu['sub_cat_name'];?></a></li>
                            <?php endif; ?>  <?php  } ?>
                            
                            
                      


                        </ul>
                    </li>
                    
                       <li class="menu-list">
                        <a href="#"><i class="fa fa-shopping-cart"></i>  <span>Smartship Orders</span></a>
                        <ul class="child-list">
                            <?php $men=mysqli_query($GLOBALS["___mysqli_ston"], "select * from sub_admin_sub_category where cat_id='325'");
                            while($menu=mysqli_fetch_array($men))
                            {
                            ?>  
                            <?php $link=$menu['link'];?>  
                            <?php if(in_array($link,$privileage)):?>
                                   <li><a href="<?php echo $menu['link'];?>"><?php echo $menu['sub_cat_name'];?></a></li>
                            <?php endif; ?>  <?php  } ?>


                        </ul>
                    </li>
                    
                   

                   <li class="menu-list">
                        <a href="#"><i class="fa fa-shopping-cart"></i>  <span>Product Management</span></a>
                        <ul class="child-list">
                            <?php 
                            
                            $men=mysqli_query($GLOBALS["___mysqli_ston"], "select * from sub_admin_sub_category where cat_id='13'");
                            while($menu=mysqli_fetch_array($men))
                            {
                            ?>  
                            <?php $link=$menu['link'];?>  
                            <?php if(in_array($link,$privileage)):?>
                                    <li><a href="<?php echo $menu['link'];?>"><?php echo $menu['sub_cat_name'];?></a></li>
                            <?php endif; ?>  <?php  } ?>
                        
                        </ul>
                    </li>
                    <li class="menu-list">
                        <a href="#"><i class="fa fa-shopping-cart"></i>  <span>Shipping Management</span></a>
                        <ul class="child-list">
                            <?php $men=mysqli_query($GLOBALS["___mysqli_ston"], "select * from sub_admin_sub_category where cat_id='20'");
                                while($menu=mysqli_fetch_array($men))
                                {
                                ?>  
                                <?php $link=$menu['link'];?>  
                                <?php if(in_array($link,$privileage)):?>
                                        <li><a href="<?php echo $menu['link'];?>"><?php echo $menu['sub_cat_name'];?></a></li>
                                <?php endif; ?>  <?php  } ?>  
                        
                        </ul>
                    </li>
                    
                     
                    
                     <li class="menu-list">
                        <a href="#"><i class="fa fa-bank"></i>  <span>Country Management</span></a>
                        <ul class="child-list">
                          
                        <?php 
                            
                            $men=mysqli_query($GLOBALS["___mysqli_ston"], "select * from sub_admin_sub_category where cat_id='362'");
                            while($menu=mysqli_fetch_array($men))
                            {
                            ?>  
                            <?php $link=$menu['link'];?>  
                            <?php if(in_array($link,$privileage)):?>
                                    <li><a href="<?php echo $menu['link'];?>"><?php echo $menu['sub_cat_name'];?></a></li>
                            <?php endif; ?>  <?php  } ?>    
                    
                        </ul>
                    </li> 
                    
                    
                    <!-- <li class="menu-list">-->
                    <!--    <a href="#"><i class="fa fa-bank"></i>  <span>Country Price Conversion Management</span></a>-->
                    <!--    <ul class="child-list">-->
                          
                    <!--    <?php
                            
                           $men=mysqli_query($GLOBALS["___mysqli_ston"], "select * from sub_admin_sub_category where cat_id='42'");
                           while($menu=mysqli_fetch_array($men))
                          {
                           ?>
                    <!--        <?php $link=$menu['link'];?>  
                    <!--        <?php if(in_array($link,$privileage)):?>-->
                                    <!--<li><a href="<?php echo $menu['link'];?>"><?php echo $menu['sub_cat_name'];?></a></li>-->
                    <!--        <?php endif; ?>  <?php  } ?>    -->
                          <!--<li><a href="manage-country-price.php">Price Conversion List</a></li>-->
                    
                    <!--    </ul>-->
                    <!--</li> -->
                    
                    <?php if($_SESSION['user_id']=='123456' || $_SESSION['user_id']=='85601') { ?>
                     <li class="menu-list">
                        <a href="#"><i class="fa fa-bank"></i>  <span>Country Price Conversion Management</span></a>
                        <ul class="child-list">
                         
                          <li><a href="manage-country-price.php">Price Conversion List</a></li>
                    
                        </ul>
                    </li> 
                    <?php } ?>
       
                    
                     <?php if($_SESSION['user_id']=='123456' || $_SESSION['user_id']=='85601') {
                        ?>
                       <li class="menu-list">
                        <a href="#"><i class="fa fa-bank"></i>  <span>Admin Bank Management</span></a>
                        <ul class="child-list">
                          
                        <?php 
                            
                            $men=mysqli_query($GLOBALS["___mysqli_ston"], "select * from sub_admin_sub_category where cat_id='23'");
                            while($menu=mysqli_fetch_array($men))
                            {
                            ?>  
                            <?php $link=$menu['link'];?>  
                            <?php if(in_array($link,$privileage)):?>
                                    <li><a href="<?php echo $menu['link'];?>"><?php echo $menu['sub_cat_name'];?></a></li>
                            <?php endif; ?>  <?php  } ?>      
                    
                        </ul>
                    </li> 
                    
                    
                    
                    <li class="menu-list">
                        <a href="#"><i class="fa fa-cog"></i>  <span>Settings Management</span></a>
                        <ul class="child-list">
                    <?php $men=mysqli_query($GLOBALS["___mysqli_ston"], "select * from sub_admin_sub_category where cat_id='8'");
                    while($menu=mysqli_fetch_array($men))
                    {
                    ?>  
                    <?php $link=$menu['link'];?>  
                    <?php if(in_array($link,$privileage)):?>
                            <li><a href="<?php echo $menu['link'];?>"><?php echo $menu['sub_cat_name'];?></a></li>
                    <?php endif; ?>  <?php  } ?> 
                 
                    
                        </ul>
                    </li>
                <li><a href="sub-admin-manage.php"><i class="fa fa-laptop"></i> <span>Sub Admin Management</span></a></li>
                
                
                 <li class="menu-list"><a href=""><i class="fa fa-file-text"></i> <span>Gallery Management</span></a>
                        <ul class="child-list">
                            <?php $men=mysqli_query($GLOBALS["___mysqli_ston"], "select * from sub_admin_sub_category where cat_id='38'");
                                while($menu=mysqli_fetch_array($men))
                                {
                                ?>  
                                <?php $link=$menu['link'];?>  
                                <?php if(in_array($link,$privileage)):?>
                                        <li><a href="<?php echo $menu['link'];?>"><?php echo $menu['sub_cat_name'];?></a></li>
                                <?php endif; ?>  <?php  } ?>
                        </ul>
                    </li>
                
                
                   <?php } ?>
                   
                     <li class="menu-list"><a href=""><i class="fa fa-file-text"></i> <span>Policy Content Management</span></a>
                        <ul class="child-list">
                            <li><a href="change-login-password.php"> Change Password</a></li>
                            <li><a href="change-profile-photo.php"> Change Profile Photo </a></li>
                             <?php if($_SESSION['user_id']=='123456' || $_SESSION['user_id']=='85601') { ?>
                            <li><a href="content-management.php"> Policy Content Update </a></li>
                         <?php } ?>
                        
                        
                        </ul>
                    </li>

                  
                    
                </ul>
                <!--sidebar nav end-->


            </div>
        </div>