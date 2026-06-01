    <!-- ========== Left Sidebar Start ========== -->
            <div class="left side-menu">
                <div class="slimscroll-menu">

                    <!--- Sidemenu -->
                    <div id="sidebar-menu">
                        <!-- Left Menu Start -->
                        <ul class="metisMenu nav" id="side-menu">
                             <!--  <li>
                                <a href="../index.php" ><i class="fi-layout"></i> <span>Home</span></a>
                            </li>  -->
                            <!--<li>-->
                            <!--    <a href="dashboard.php"><i class="fi-air-play"></i> <span>Dashboard</span></a>-->
                            <!--</li>-->
                            <li>
                                <a href="register.php" ><i class="fa fa-user" ></i> <span>New Registration</span></a>
                            </li>
                            
                            <li>
                              
                                <a href="index.php" aria-expanded="true"><i class="fa fa-tachometer"></i> <span>Dashboard</span></a>
                            </li>
                       
                       
                            <li>
                               <a href="javascript: void(0);" aria-expanded="true"><i class="fa fa-shopping-basket"></i> <span>Package Purchase</span><span class="menu-arrow"></span></a>

                            
                                <ul class="nav-second-level nav" aria-expanded="true">
                                    <li><a href="upgrade_package.php">Package Purchase</a></li>
                                     <li><a href="package-purchase-report.php">Package Purchase History</a></li>
                                      <?php 
                             if($f['user_plan']>=1){ 
                            ?>
                           <li><a href="../products.php?type=repurchase">Repurchase Product</a></li>
                           <?php } ?>
                                </ul>
                               
                            </li>  
                       
                            
                            
                            <li>
                              <a href="javascript: void(0);" aria-expanded="true"><i class="fa fa-credit-card-alt"></i> <span>Income Wallet</span><span class="menu-arrow"></span></a>
                              <ul class="nav-second-level nav" aria-expanded="true">
                                   <li><a href="check-ewallet-ballance.php">Wallet Balance</a></li>
                  <li><a href="withdraw-request.php"> Wallet Withdrawal </a></li> 
                       <li><a href="withdrawal-request-report.php">My Withdrawal Request </a></li>
                  <li><a href="ewallet-transaction-history.php">All Transaction History</a></li>
                               </ul>
                           </li>
                            
                            
                            <li>
                              <a href="javascript: void(0);" aria-expanded="true"><i class="fa fa-credit-card-alt"></i> <span>Activation Wallet</span><span class="menu-arrow"></span></a>
                              <ul class="nav-second-level nav" aria-expanded="true">
                                   <li><a href="my-activation-wallet.php">My Activation Wallet</a></li>
                                    <li><a href="fund-request.php">Add Fund Request</a></li>
                                     <li><a href="fund-report.php">Fund Request Report</a></li>
                                     <?php 
                             if($f['fund_transfer']==0){ 
                            ?>
                                     <li><a href="f_to_f_external-fund-tranfer.php">External Fund Transfer</a></li>
                            <?php } ?>         
                               </ul>
                           </li>
                           <!-- <li><a href="#"> <i class="ti-wallet"></i> <span>Income Wallet </span> <i class="pull-right has-submenu ti-angle-right"></i> </a>
              <ul class="nav-second-level nav" aria-expanded="true">
                  <li><a href="check-ewallet-ballance.php">Wallet Balance</a></li>
                   <li><a href="withdraw-request.php"> Wallet Withdrawal </a></li> 
                       <li><a href="withdrawal-request-report.php">My Withdrawal Request </a></li>
                  <li><a href="ewallet-transaction-history.php">All Transaction History</a></li>
                
                </ul>-->
            </li>
                            
                            <li>
                              <a href="javascript: void(0);" aria-expanded="true"><i class="fa fa-credit-card-alt"></i> <span>Shopping Wallet</span><span class="menu-arrow"></span></a>
                              <ul class="nav-second-level nav" aria-expanded="true">
                                   <li><a href="mywallets.php">My Wallet</a></li>
                               </ul>
                           </li>
                           
                          <!-- <li>
                              <a href="javascript: void(0);" aria-expanded="true"><i class="fa fa-credit-card-alt"></i> <span>Fix Shopping Wallet</span><span class="menu-arrow"></span></a>
                              <ul class="nav-second-level nav" aria-expanded="true">
                                   <li><a href="my-fix-wallets.php">My Wallet</a></li>
                               </ul>
                           </li>-->
                           
                           <li>
                                <a href="javascript: void(0);" aria-expanded="true"><i class="fi-layout"></i> <span> E-Pin Section </span> <span class="menu-arrow"></span></a>
                               <ul class="nav-second-level nav" aria-expanded="true">
                                   <li><a href="fresh-epin.php">My Fresh Pin History</a></li>
                <li><a href="used-epin.php">My Used Pin History</a></li>
               <!-- <li><a href="purchase-epin-history.php">Purchase Pin From Wallet</a></li>
                <li><a href="epin_request.php">Pin Request To Admin</a></li>
                <li><a href="purchase-epin-history.php">Pin Request History</a></li>-->
  
                                </ul>
                            </li>
                           
                         
                           <li>
                                <a href="javascript: void(0);" aria-expanded="true"><i class="fa fa-laptop"></i><span> My Profile </span> <span class="menu-arrow"></span></a>
                                 <ul class="nav-second-level nav" aria-expanded="true">
                                  
                                   <!--<li><a href="welcome.php">Welcome Letter</a></li>-->
                                      <!-- <li><a href="update-slab.php">Update Activation Slab</a></li> -->
                                    <li><a href="id_card.php">ID car4d</a></li>
                                  <li><a href="update-profile.php">Update Profile</a></li>
                                      <li><a href="update-bank-info.php">Update Bank Info</a></li>
                                    <li><a href="update-beneficiary.php">Update Nominee</a></li>
                                     <li><a href="update-password.php">Update Password</a></li>
                                   <!-- <li><a href="kyc_status.php">Update KYC</a></li>-->
                                    <!--<li><a href="certificate.php">Download Certificate</a></li>-->
                                  <!--   <li><a href="id_card.php">Download ID Card</a></li> -->
                                    <!--<li><a href="upgrade_package.php">Upgrade Package</a></li>-->
                                      <!--  <li><a href="admin-nestable.php">Nestable List</a></li>
                                    <li><a href="admin-rangeslider.php">Range Slider</a></li>
                                    <li><a href="admin-ratings.php">Ratings</a></li>
                                    <li><a href="admin-filemanager.php">File Manager</a></li>
                                    <li><a href="admin-lightbox.php">Lightbox</a></li>
                                    <li><a href="admin-slider.php">Slider</a></li>
                                    <li><a href="admin-treeview.php">Treeview</a></li> -->
                               </ul>
                            </li>
                            
                              <!--<li>-->
                              <!--  <a href="javascript: void(0);" aria-expanded="true"><i class="fa fa-laptop"></i><span> Wallet Management </span> <span class="menu-arrow"></span></a>-->
                              <!--   <ul class="nav-second-level nav" aria-expanded="true">-->
                                   <!--<li><a href="welcome.php">Welcome Letter</a></li>-->
                                      <!-- <li><a href="update-slab.php">Update Activation Slab</a></li> -->
                                      <!-- <li><a href="extras-profile.php?url=update-bank-info.php">Update Bank Info</a></li> -->
                                    <!--<li><a href="update-beneficiary.php">Update Nominee</a></li>-->
                                     <!--<li><a href="add_fund.php">Add Fund</a></li>-->
                                    <!--<li><a href="">Income wallet</a></li>-->
                                
                            <!--   </ul>-->
                            <!--</li>-->

                             <li>
                               <a href="javascript: void(0);"><i class="fa fa-user"></i><span class="menu-arrow"></span><span> My Networks </span></a>
                               <ul class="nav-second-level nav" aria-expanded="true">
                                    <li><a href="direct-sponsor-member-report.php">Direct  Sponsor List</a></li>
                                    
                                    <li><a href="direct-level-report.php">Direct Level Information(Unilevel)</a></li>
                                    
                                    <li><a href="downline-member-report.php">Downline Level Information(Binary)</a></li>
                                    
                                   <!-- <li><a href="downline-sale-report.php">Downline Sales Report</a></li>-->
                                    <!-- <li><a href="direct-member-tree.php">Unilevel Tree</a></li> -->
                                    <li><a href="binary-tree.php">Team tree</a></li>
                                    <li><a href="direct-member-tree.php">Unilevel Tree</a></li>
                                   <!-- <li><a href="binary-tree-sky.php">Genealogy->Sky Group</a></li>-->
                                 <!--    <li><a href="binary-tree-sponsor.php">Registration</a></li> -->
                                    <!--<li><a href="binary-tree.php">Activation</a></li>-->
                                    
                                    <li><a href="new-sv-report.php"> New SV Report</a></li>
                                    
                                    
                                </ul>
                            </li>
                            
                            <li>
                                <a href="javascript: void(0);" aria-expanded="true"><i class="fa fa-sticky-note-o"></i> <span> Bonus Reports </span> <span class="menu-arrow"></span></a>
                                  <ul class="nav-second-level nav" aria-expanded="true">
                                
                             
                                                          <li><a href="whole_sale_income.php">Wholesale to Retail Profit</a></li>
                                                            <li><a href="fast_start.php">Fast Start Bonus</a></li> 
                                                            <li><a href="fast_start_mentorship.php">Fast Mentorship Bonus</a></li>
                                                             <li><a href="#">Vanishing Autoship</a></li>
                                                              <li><a href="#">Infinity Team Bonus</a></li>
                                                       
                                                              <li><a href="#">Unilevel Team Bonus</a></li> 
                                                              <li><a href="#">Generational Matching Bonus</a></li>
                                                              <li><a href="#">Rank Achievement Bonus</a></li>
                                                                <li><a href="#">Luxury Life Getaways</a></li>
                                                                
                                                                <li><a href="leadership_income.php">Leadership Bonus</a></li>
                                                               
                                  
                                  
                                </ul>
                            </li> 

                           
                           <!-- <li>
                            <a href="my_reward.php"><i class="fa fa-credit-card-alt"></i> <span>My Rewards</span></a>
                           </li> -->

                           <!-- <li class="has_sub">
                                <a href="withdrawal-section.php"><i class="fa fa-credit-card-alt"></i><span> Payout Report</span> <span class=""></span></a>
                            </li>-->
                            
                           <!--  <li class="has_sub">
                                <a href="monthly-withdrawal-section.php"><i class="fa fa-credit-card-alt"></i><span>Monthly Payout Report</span> <span class=""></span></a>
                            </li>-->
                            
                              <!--<li>
                                <a href="my_reward.php"><i class="fa fa-credit-card-alt"></i> <span>My Reward</span></a>
                            </li>-->
                            
                            <li>
                                <a href="my_rank.php"><i class="fa fa-credit-card-alt"></i> <span>My Rank</span></a>
                            </li>
                            
                    
                            
      <li class="has_sub">
      <a href="purchaseinvoice-report.php"><i class="fa fa-files-o"></i><span>Order/Invoices</span></a>
     </li> 
     
      <li>
        <a href="official-announcement.php"><i class="fa fa-bullhorn" ></i> <span>Official Announcement</span></a>
    </li>
     
     
     <!--<li class="has_sub">
      <a href="downline-repurchase-sale-report.php"><i class="fa fa-files-o"></i><span>Downline Repurchase</span></a>
     </li> -->
     
       <?php if($f['designation']!='Free User'){ ?>
         <li class="has_sub">
                <a href="referal.php"><i class="fi-marquee-plus"></i><span>Referral Link </span> <span class="menu-arrow"></span></a>
                <ul class="nav-second-level nav" aria-expanded="true">
                  <li><a href="referal.php">Referrals Link</a></li>
                </ul>
          </li>
         <?php } ?>                      
                      
                             
                                 <li>
                                    <a href="javascript: void(0);" aria-expanded="true"><i class="fa fa-files-o"></i> <span>Grievance / Request</span> <span class="menu-arrow"></span></a>
                                    <ul class="nav-second-level nav" aria-expanded="true">
                                      <li><a href="support.php">Open Ticket</a></li>
                                      <li><a href="view_raise_ticket_report.php">View Response</a></li>
                                      <li><a href="close-ticket-manage.php">Closed Ticket</a></li>
                                    </ul>
                                  </li>

                            <li>
                                <a href="javascript: void(0);" aria-expanded="true"><i class="fa fa-files-o"></i> <span>Policy Section</span> <span class="menu-arrow"></span></a>
                                <ul class="nav-second-level nav" aria-expanded="true">
                                     <li><a href="terms-and-condition.php">Terms & Conditions</a>
                                    </li>
                                </ul>
                            </li>
                            <li>
                             <a href="../index.php"><i class="fa fa-home"></i> <span>Back To Home</span></a>
                           </li>
                            <!--<li>
                             <a href="../logout.php"><i class="fa fa-sign-out"></i> <span>Logout</span></a>
                           </li>-->

                        </ul>

                    </div>
                    <!-- Sidebar -->
                    <div class="clearfix"></div>

                </div>
                <!-- Sidebar -left -->

            </div>
            <!-- Left Sidebar End -->