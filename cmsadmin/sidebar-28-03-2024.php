<?php
$user_id=$_SESSION['user_id'];
//echo $user_id;die;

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
                           <!--  <li><a href="download-user-card.php"><i class="fa fa-download"></i> <span>Download User-Id Card</span></a></li> -->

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
                    <!--<li><a href="customer-list.php">Customer List</a></li>-->
                   
                    
                  <!--  <li><a href="power-leg-users.php">Power Leg History</a></li>-->
                   
                     <!-- <li><a href="carry_forword_pv.php">Update Carry Forword</a></li>  -->

                       <!--  <li><a href="paid-member-list.php">Paid Member list</a></li> 
                        <li><a href="free-member-list.php">Free Member List</a></li>-->
                    <!-- <li><a href="zero-pin-member-list.php">Zero Pin Member List</a></li> -->  
                       <!-- <li><a href="opa.php">Zero Pin Activation</a></li>-->

                        <!-- <li><a href="rank-wise-users.php">Rank Wise Users</a></li> -->
                        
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
                            <!--<li><a href="guest_customer_list.php">Preferred Customer List</a></li>
                            <li><a href="all-guest-customer-orders.php">All Preferred customer Orders</a></li>
                            <li><a href="guest-new-manage-order.php">New Orders List</a></li>
                            <li><a href="guest-processed-manage-orders.php">Processed Order List</a></li>
                            <li><a href="guest-deliver-manage-orders.php">Delivered Orders List</a></li>-->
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
                            <!--<li><a href="customer_list.php">Customer List</a></li>
                            <li><a href="all-customer-orders.php">All customer Orders</a></li>
                            <li><a href="customer-new-manage-order.php">New Orders List</a></li>
                            <li><a href="customer-processed-manage-orders.php">Processed Order List</a></li>
                            <li><a href="customer-deliver-manage-orders.php">Delivered Orders List</a></li>-->
                         </ul>
                    </li>
                    
               <li class="menu-list">
                     <!--<a href="#"><i class="fa fa-users"></i>  <span>Stockist Management</span></a>-->
                    <ul class="child-list">
                    <?php $men=mysqli_query($GLOBALS["___mysqli_ston"], "select * from sub_admin_sub_category where cat_id='31'");
                    while($menu=mysqli_fetch_array($men))
                    {
                    ?>  
                    <?php $link=$menu['link'];?>  
                    <?php if(in_array($link,$privileage)):?>
                            <li><a href="<?php echo $menu['link'];?>"><?php echo $menu['sub_cat_name'];?></a></li>
                    <?php endif; ?>  <?php  } ?> 
                    
                     <!-- <li><a href="puc-manage-order.php">Stockist Order List</a></li>-->
                      
                    <!--    <li><a href="poc_product_list.php">Manage Stockist Product</a></li>-->
                        
                    <!--      <li><a href="requested-product.php">Stockist Requested Product</a></li>-->
                    
                    <!--<li><a href="manage-country.php">Country Management</a></li>-->
                    
                   <!-- <li><a href="stockist-delivery-change.php">Change Stockist Delivery</a></li>
                     <li><a href="stockist-gst-report-working.php">Stockist GST Report</a></li>-->
                      
                    </ul>
                </li>
                
                    <!--<li class="menu-list">-->
                    <!--    <a href="#"><i class="fa fa-users"></i>  <span>Stockist Fund Request Management</span></a>-->
                    <!--    <ul class="child-list">-->
                    <!--<li><a href="stockist-fund-request-report.php">Pending Fund Request</a></li>-->
                    <!--<li><a href="stockist-approved-fund-request-report.php">Approved Fund Request</a></li>-->
                    <!--<li><a href="stockist-cancel-fund-request-report.php">Cancel Fund Request</a></li>-->
                     
                    <!--    </ul>-->
                    <!--</li>-->
                    
                    <!--<li class="menu-list">-->
                    <!--    <a href="#"><i class="fa fa-users"></i>  <span>Stockist Wallet Management</span></a>-->
                    <!--    <ul class="child-list">-->
                    <!--<li><a href="stockist-ewallet-management.php">Manage Wallet</a></li>-->
                     
                    <!--    </ul>-->
                    <!--</li>-->

               <!--      <li class="menu-list">
                        <a href="#"><i class="fa fa-users"></i>  <span>Stock Point Management</span></a>
                        <ul class="child-list">
                    <?php /*$men=mysqli_query($GLOBALS["___mysqli_ston"], "select * from sub_admin_sub_category where cat_id='32'");
                    while($menu=mysqli_fetch_array($men))
                    {*/
                    ?>  
                    <?php //$link=$menu['link'];?>  
                    <?php// if(in_array($link,$privileage)):?>
                            <li><a href="<?php //echo $menu['link'];?>"><?php //echo $menu['sub_cat_name'];?></a></li>
                    <?php //endif; ?>  <?php // } ?> 
                                            

                        </ul>
                    </li> -->
                    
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
                            
                          <!--<li><a href="manage-package.php"> Manage Package</a></li>
                          <li><a href="autoship_deduction_commission.php"> Manage Autoship Deduction</a></li>-->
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
                    
                    <li class="menu-list"><a href="#"><i class="fa fa-tasks"></i> <span>Discount Code Manage</span></a>
                        <ul class="child-list" style="display: none;">
                             <li><a href="create-discount-code.php">Create Discount Code</a></li>
                             <li><a href="discount-codes.php">Discount Codes</a></li>
                      
                           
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
                    
                    
                      
                    
<!--                      <li><a href="wholesale_retail_profit_report.php">Member Package Report</a></li>
 -->                    <!--<li><a href="wholesale_retail_profit_report.php">Wholesale Retail Profit Report</a></li>
 <li><a href="fast_start_bonus_report.php">Fast Start Bonus Report</a></li>
 <li><a href="fast_mentorship_bonus_report.php">Fast Mentorship Bonus Report</a></li>
 <li><a href="infinity_team_bonus_report.php">Infinity Team Bonus Report</a></li>
 <li><a href="unilevel_team_bonus_report.php">Unilevel Team Bonus Report</a></li>
                     
 <li><a href="generational_matching_bonus_report.php">Generational Matching Bonus Report</a></li>
  <li><a href="lifestyle_leadership_bonus_report.php">Lifestyle Leadership Bonus Report</a></li>
   <li><a href="global_leadership_bonus_report.php">Global Leadership Bonus Report</a></li>
                     <li><a href="sale_report.php">Sales Report</a></li>-->
                    
                  <!--   <li><a href="company-statement.php">Statement Of Company </a></li>-->
                     
                    <!-- <li><a href="festival-achiever.php">Festival Bonanza Achiever</a></li>-->
                    
                        </ul>
                    </li>
                    
                   <!-- 
                     <li class="menu-list">
                        <a href="#"><i class="fa fa-shopping-cart"></i>  <span>Reward Management</span></a>
                        <ul class="child-list">
                       
                            <?php /*$men=mysqli_query($GLOBALS["___mysqli_ston"], "select * from sub_admin_sub_category where cat_id='39'");
                            while($menu=mysqli_fetch_array($men))
                            {*/
                            ?>  
                            <?php// $link=$menu['link'];?>  
                            <?php //if(in_array($link,$privileage)):?>
                                    <li><a href="<?php// echo $menu['link'];?>"><?php //echo $menu['sub_cat_name'];?></a></li>
                            <?php //endif; ?>  <?php  //} ?>   
                         
                      </ul>
                    </li>-->
                    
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
                            
                           <!--<li><a href="groupby-loyalty-bonus-report.php">Rank Wise List</a></li>-->
                           
                           <!--<li><a href="redeemed-loyalty-bonus-report.php">Rank Redeemed List</a></li>-->
                        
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
                      
                            <!--<li><a href="preferrede-wallet-management.php">Manage E Wallet</a></li>-->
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

                          <!--   <li><a href="new-manage-order.php">New Orders List</a></li>
                            <li><a href="processed-manage-orders.php">Processed Order List</a></li>
                            <li><a href="deliver-manage-orders.php">Delivered Order List</a></li>
                             <li><a href="monthly-wise-sales-report.php">Monthly Orders List</a></li> 
                           <li><a href="manage_product_quantity.php">Manage Product Quantity </a></li>-->
                            <?php $men=mysqli_query($GLOBALS["___mysqli_ston"], "select * from sub_admin_sub_category where cat_id='35'");
                            while($menu=mysqli_fetch_array($men))
                            {
                            ?>  
                            <?php $link=$menu['link'];?>  
                            <?php if(in_array($link,$privileage)):?>
                                   <li><a href="<?php echo $menu['link'];?>"><?php echo $menu['sub_cat_name'];?></a></li>
                            <?php endif; ?>  <?php  } ?>
                            <!--<li><a href="member-package-reports.php">Package Order List</a></li>-->
                           <!-- <li><a href="franchise-deny-orders-report.php">Franchise Deny Order List</a></li>      

                            <li><a href="franchise-orders.php">Franchise Delivered Order List</a></li>

                            <li><a href="franchise-pending-orders-report.php">Franchise Pending Order List</a></li>-->


                        </ul>
                    </li>
                    
                    <li class="menu-list"><a href="#"><i class="fa fa-tasks"></i> <span>Smartship Orders</span></a>
                        <ul class="child-list" style="display: none;">
                             <li><a href="new-smartship-order.php">New Orders</a></li>
                             <li><a href="deliver-smartship-orders.php">Delivered Orders</a></li>
                      
                           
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
                            
                    <!--  <li><a href="eshop-manage-size.php"> Manage Size</a></li>
                            <li><a href="eshop-manage-category.php"> Manage Category</a></li>
                            <li><a href="manage-stock-list.php">Inventory</a></li>
                            <li><a href="stock-added-report.php">Stock Added Report</a></li>-->
                        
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
                          <!--<li><a href="shipping_type.php">Shipping Type</a></li>-->
                        
                        </ul>
                    </li>
                    
                    
                    <!-- <li class="menu-list">
                        <a href="#"><i class="fa fa-shopping-cart"></i>  <span>Closing Management Working</span></a>
                        <ul class="child-list">
                          
                        <?php 
                            
                            $men=mysqli_query($GLOBALS["___mysqli_ston"], "select * from sub_admin_sub_category where cat_id='22'");
                            while($menu=mysqli_fetch_array($men))
                            {
                            ?>  
                            <?php $link=$menu['link'];?>  
                            <?php if(in_array($link,$privileage)):?>
                                    <li><a href="<?php echo $menu['link'];?>"><?php echo $menu['sub_cat_name'];?></a></li>
                            <?php endif; ?>  <?php  } ?>      
                    
                         
                        
                        </ul>
                    </li>-->
               
                    
       
                    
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
                            
                        <a href="#"><i class="fa fa-map-marker"></i>  <span>Country Management</span></a>
                         <ul class="child-list">
                       <li><a href="manage-country.php">Country Management</a></li>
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
                   <?php } ?>
                   
                     <li class="menu-list"><a href=""><i class="fa fa-file-text"></i> <span>Policy Content Management</span></a>
                        <ul class="child-list">
                            <li><a href="change-login-password.php"> Change Password</a></li>
                            <li><a href="change-profile-photo.php"> Change Profile Photo </a></li>
                            <li><a href="content-management.php"> Policy Content Update </a></li>
                         <!--   <li><a href="email-section.php"> User Email Section </a></li>
                             <li><a href="manage_bvhistory.php"> Manage BV History </a></li> 
                             <li><a href="manage_popup.php"> POPUP</a></li>
                            <li><a href="paypal-manage.php"> Paypal Payment</a></li>-->
                        </ul>
                    </li>

                   


            
                    <!--<li class="menu-list">
                        <a href="#"><i class="fa fa-laptop"></i>  <span>Member Management</span></a>
                        <ul class="child-list">
                            <li><a href="member-list.php"> Member List </a></li>
                            <li><a href="search-member.php"> Search A Member</a></li>
                            <li><a href="password-tracker.php"> Password Tracker</a></li>
                            <li><a href="official-announcement.php"> Official Announcement</a></li>
                             <li><a href="master_account_report.php">Master Account Report</a></li> 
                           
                        </ul>
                    </li>
                   <li class="menu-list"><a href=""><i class="fa fa-book"></i> <span>Package & Income Manage</span></a>
                        <ul class="child-list">
                            <li><a href="manage-package.php"> Manage Package</a></li>
                            <li><a href="manage-commission.php"> Manage Commission</a></li>
                        </ul>
                    </li> 

                    
                   
                    <li class="menu-list"><a href=""><i class="fa fa-cogs"></i> <span>Reports Management  </span></a>
                        <ul class="child-list">
                            <li><a href="joining-reports.php"> Joining Reports</a></li>
                            <li><a href="direct-member-reports.php"> Direct Member Reports</a></li>
                            <li><a href="downline-member-reports.php"> Downline Member Reports</a></li>
                            
                            
                               
                       
                            
                            <li><a href="member-package-reports.php"> Member Package Report</a></li>
                            <li><a href="recent-transaction-reports.php"> Recent Transaction Report</a></li>

                            <li><a href="sponsor-income-reports.php">Sponsor Income</a></li>
                            <li><a href="binary-income-reports.php"> Binary Income</a></li>
                              <li><a href="binary-bv-reports.php"> Pairing Income </a></li>
                            <li><a href="leadership-income.php">Leadership Income</a></li>
                            <li><a href="unilevel-income.php">Unilevel Income</a></li>
 
                            <li><a href="cto-income.php"> CTO Income Report</a></li>

                         





                            <li><a href="total_credit_amount.php"> Total Credit Amount Report</a></li>
                              <li><a href="issued_reports.php">  Items Issued in Packages Report</a></li>
                               <li><a href="total_income_report.php">  Member income Report</a></li>
                               <li><a href="member_invoice_details.php">  Member Invoice Report</a></li>
                               <li><a href="totalsales_member_report.php">  Member Total Sales Report</a></li>
                                <li><a href="manage_bvhistory_report.php">  Manage BV  Report</a></li>
                        </ul>
                    </li>


               <li class="menu-list"><a href=""><i class="fa fa-tasks"></i> <span>Product Management</span></a>
                        <ul class="child-list">
                          <li><a href="manage-product.php"> Manage Product</a></li>
                           <li><a href="manage-category.php"> Manage Main Category</a></li>
                          
                        </ul>
                    </li>

                      <li><a href="manage-sub-category.php"> Manage Sub Category</a></li>
                             <li><a href="manage-sub-sub-category.php"> Manage Sub Sub Category</a></li> 
                             

                    <li class="menu-list"><a href="javascript:;"><i class="fa fa-th-list"></i> <span>Ewallet Management</span></a>
                        <ul class="child-list">
                           <li><a href="ewallet-management.php"> Manage User Ewallet</a></li>
                           
                        </ul>
                    </li>

                  
                    <li class="menu-list"><a href="#"><i class="fa fa-bar-chart-o"></i> <span>Withdrawal Management </span></a>
                        <ul class="child-list">
                            <li><a href="open-withdrawal-request.php"> Open Withdrawal Request</a></li>
                            <li><a href="close-withdrawal-request.php"> Close Withdrawal Request</a></li>
                        </ul>
                    </li>
                   

                    <li class="menu-list"><a href="javascript:;"><i class="fa fa-envelope-o"></i> <span>Query Tickets Management </span></a>
                        <ul class="child-list">
                            <li><a href="open-ticket-manage.php"> Open Ticket Manage</a></li>
                            <li><a href="close-ticket-manage.php"> Close Ticket Manage</a></li>
                            </ul>
                    </li>

                    <li class="menu-list"><a href="javascript:;"><i class="fa fa-map-marker"></i> <span>Member Tree</span></a>
                        <ul class="child-list">
                            <li><a href="direct-member-tree.php">  Referral Tree</a></li>
                            <li><a href="binary-tree.php"> Team Tree </a></li>
                        </ul>
                    </li>

                  


                    <li class="menu-list"><a href=""><i class="fa fa-file-text"></i> <span>Award & Reward</span></a>
                        <ul class="child-list">
                             <li><a href="award-reward.php"> Award & Reward Member List</a></li>
                        </ul>
                    </li> 

                    <li class="menu-list"><a href=""><i class="fa fa-file-text"></i> <span>Bonus Summary</span></a>
                        <ul class="child-list">
                             <li><a href="bonus-summary.php"> Bonus Summary</a></li>
                        </ul>
                    </li> 

                    <li class="menu-list"><a href=""><i class="fa fa-file-text"></i> <span>Staff Management</span></a>
                        <ul class="child-list">
                             <li><a href="sub-admin-manage.php"> Staff Management</a></li>
                        </ul>
                    </li> 

                    <li class="menu-list"><a href=""><i class="fa fa-file-text"></i> <span>Manage News and Events</span></a>
                        <ul class="child-list">
                           <li><a href="manage_clients.php">Manage Events</a></li>
                           
                            <li><a href="manage_news.php"> Manage News </a></li>
                        </ul>
                    </li>-->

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
                            <!--<li><a href="manage_gallery.php"> Manage Photo Gallery</a></li>-->
                            <!--<li><a href="manage_video_gallery.php"> Manage Video Gallery</a></li>-->
                        </ul>
                    </li>
                           
                         <!--    <li><a href="content-management.php"> Policy Content Update </a></li>
                            <li><a href="manage_achievers.php"> Add JD Bulls </a></li>
                            <li><a href="web_popup.php"> POPUP</a></li>  
                            <li><a href="manage_gallery.php"> Manage Gallery</a></li> 
                            <li><a href="manage_core_team.php"> Manage Team</a></li> 
                            <li><a href="manage_videos.php"> Manage Videos</a></li> 
                            <li><a href="latestnews.php"> Manage News</a></li>
                            <li><a href="add_directors.php"> Manage Director Image</a></li>
                            <li><a href="about_videos.php"> Manage About us Videos</a></li>
                            <li><a href="manage_socialmedia.php"> Manage Social Media</a></li> -->
                            <!-- <li><a href="official-announcement.php"> Official Announcement</a></li> -->
                            <!-- <li><a href="email-section.php"> User Email Section </a></li> -->
                             <!-- <li><a href="manage_bvhistory.php"> Manage BV History </a></li>  -->
                             <!-- <li><a href="manage_popup.php"> POPUP</a></li> -->
                            <!-- <li><a href="paypal-manage.php"> Paypal Payment</a></li> -->
                       <!-- </ul>
                    </li>-->

                     <!--<li class="menu-list"><a href=""><i class="fa fa-file-text"></i> <span>CMS Management</span></a>
                        <ul class="child-list">
                            <li><a href="manage_logo.php"> Manage Logo</a></li>
                            <li><a href="menu.php"> Manage Header Menu </a></li>
                            <li><a href="sub_menu.php"> Manage Header Sub Menu </a></li>
                            <li><a href="manage_slider.php">Manage Slider</a></li>
                            
                            <li><a href="manage_frontservices.php">Manage Front Services</a></li>
                            <li><a href="manage_keyfeature.php">Manage Key feature</a></li>
                             <li><a href="manage_blackbackground.php">Manage Index Happy Hours</a></li>
                             <li><a href="manage_footer.php">Manage Pages</a></li>
                            <li><a href="manage_ourservices.php">Manage Footer/Recent project</a></li>
                            <li><a href="manage_recentpost.php">Manage Recent Post</a>
                            <li><a href="manage_contactus.php">Manage Cantactus/footer </a></li>
                            <li><a href="manage_faq.php">Manage FAQ</a></li>
                             <li><a href="manage_clients.php">Manage Our Clients</a></li>
                              <li><a href="manage_registration.php">Manage Registration Page</a></li>

                        </ul>
                    </li>-->

                   <!--  <li class="menu-list"><a href=""><i class="fa fa-file-text"></i> <span>Manage Email Template</span></a>
                        <ul class="child-list">
                            <li><a href="manage_emailtemplate.php"> Manage Email Template</a></li>
                            <li><a href="change-profile-photo.php"> Change Profile Photo </a></li>
                            <li><a href="content-management.php"> Policy Content Update </a></li>
                            <li><a href="email-section.php"> User Email Section </a></li>
                        </ul>
                    </li> -->

                </ul>
                <!--sidebar nav end-->


            </div>
        </div>