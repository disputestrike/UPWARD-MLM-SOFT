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
                              
                                <a href="index.php" aria-expanded="true"><i class="fa fa-tachometer"></i> <span>Account</span></a>
                            </li>

                            <li>
                               <a href="javascript: void(0);" aria-expanded="true"><i class="fa fa-shopping-basket"></i> <span>E Shop</span><span class="menu-arrow"></span></a>

                               <ul class="nav-second-level nav" aria-expanded="true">
                                <?php if($f['first_buy_status']==0){ ?>
                                    <li><a href="../products.php?type=first_buy">First Buy</a></li>
                                  <?php }
                                  if($f['first_buy_status']==1){
                                  ?>
                                    <li><a href="../products.php?type=repurchase">Repurchase</a></li>
                                    <?php } ?>
                                </ul>
                            </li>   
                         
                           <li>
                                <a href="javascript: void(0);" aria-expanded="true"><i class="fa fa-laptop"></i><span> My Profile </span> <span class="menu-arrow"></span></a>
                                 <ul class="nav-second-level nav" aria-expanded="true">
                                  
                                   <!--<li><a href="welcome.php">Welcome Letter</a></li>-->
 <!-- <li><a href="update-slab.php">Update Activation Slab</a></li> -->
                                    <li><a href="id_card.php">ID card</a></li>
                                  <li><a href="update-profile.php">Update Profile</a></li>
                                      <!-- <li><a href="extras-profile.php?url=update-bank-info.php">Update Bank Info</a></li> -->
                                    <li><a href="update-beneficiary.php">Update Nominee</a></li>
                                     <li><a href="update-password.php">Update Password</a></li>
                                    <li><a href="kyc_status.php">Update KYC</a></li>
                                    <li><a href="certificate.php">Download Certificate</a></li>
                                  <!--   <li><a href="id_card.php">Download ID Card</a></li> -->
                                    <!--<li><a href="upgrade_package.php">Update Package</a></li>
                                     <li><a href="admin-nestable.php">Nestable List</a></li>
                                    <li><a href="admin-rangeslider.php">Range Slider</a></li>
                                    <li><a href="admin-ratings.php">Ratings</a></li>
                                    <li><a href="admin-filemanager.php">File Manager</a></li>
                                    <li><a href="admin-lightbox.php">Lightbox</a></li>
                                    <li><a href="admin-slider.php">Slider</a></li>
                                    <li><a href="admin-treeview.php">Treeview</a></li> -->
                               </ul>
                            </li>

                             <li>
                               <a href="javascript: void(0);"><i class="fa fa-user"></i><span class="menu-arrow"></span><span> Genealogy </span></a>
                               <ul class="nav-second-level nav" aria-expanded="true">
                                    <li><a href="direct-sponsor-member-report.php">Direct  Sponsor List</a></li>
                                    <li><a href="downline-member-report.php">Downline Level Information</a></li>
                                    <li><a href="downline-sale-report.php">Downline Sales Report</a></li>
                                    <!-- <li><a href="direct-member-tree.php">Unilevel Tree</a></li> -->
                                    <li><a href="binary-tree.php">Genealogy Tree</a></li>
                                 <!--    <li><a href="binary-tree-sponsor.php">Registration</a></li> -->
                                    
                                </ul>
                            </li>

                            <li>
                                <a href="official-announcement.php"><i class="fa fa-bullhorn" ></i> <span>Official Announcement</span></a>
                            </li>
                            
                           
                           <!-- <li>
                            <a href="my_reward.php"><i class="fa fa-credit-card-alt"></i> <span>My Rewards</span></a>
                           </li> -->
            

                             

                         
                            

                            <li class="has_sub">
                                <a href="withdrawal-section.php"><i class="fa fa-credit-card-alt"></i><span>Payout Report</span> <span class=""></span></a>
                          
                            </li>
                             <li>
                              <a href="javascript: void(0);" aria-expanded="true"><i class="fa fa-credit-card-alt"></i> <span>Shopping Wallet </span><span class="menu-arrow"></span></a>
                              <ul class="nav-second-level nav" aria-expanded="true">
                                   <li><a href="mywallets.php">My Shopping Wallet</a></li>
                               </ul>
                           </li>
                            
                          
                             <li>
                                <a href="javascript: void(0);" aria-expanded="true"><i class="fa fa-sticky-note-o"></i> <span> Income Reports </span> <span class="menu-arrow"></span></a>
                                  <ul class="nav-second-level nav" aria-expanded="true">
                                    <li><a href="sponsor-income.php">Matching Bonus Report</a></li>
                                    
                             <!--<li><a href="repurchase-matching.php">Champion Bonus</a></li>-->
                            <li><a href="repurchase-matching.php">Reward Bonus</a></li>
                             <!--<li><a href="repurchase-level-income-report.php">Super Champion Bonus</a></li>-->
                              <li><a href="repurchase-level-income-report.php">Repurchase Bonus</a></li>
                              <!--<li><a href="leadership-income-report.php">Team Help Bonus Report</a></li>-->
                             <!-- <li><a href="leadership-income-report.php">Direct Income Report</a></li> -->
                        
                             <!-- <li><a href="royality_income.php">Franchise Sponsor Bonus</a></li> -->
                                   
                             <!-- <li><a href="my_reward_list.php">My Reward and Award List</a></li> -->
                              <li><a href="my_reward.php">My Reward and Award List</a></li>
                              <li><a href="my_repurchase_reward.php">Repurchase Reward and Award List</a></li>
                                <li><a href="cto-bonus.php">CTO Bonus</a></li>
                                <li><a href="franshise-direct-report.php">Franchise Sponsor Bonus</a></li>
                             <!--   <li><a href="delivery_profit_income.php">Delivery Benifit Bonus</a></li> --> 
                               
                                  
                                  
                                </ul>
                            </li> 
                 
    	                          <li>
                               
                            </li>
                  

                            <li class="has_sub">
                                <!-- <a href="referal.php"><i class="fi-marquee-plus"></i><span>Referral Link </span> <span class="menu-arrow"></span></a> -->
                             <!--<ul class="nav-second-level nav" aria-expanded="true">
                                    <li><a href="referal.php">Referrals Link</a></li>
                                    
                                </ul>-->
      </li>
      <li class="has_sub">
      <a href="purchaseinvoice-report.php"><i class="fa fa-files-o"></i><span>E-shop Invoice</span> <span class="menu-arrow"></span></a>
     </li> 
                               
                      
                             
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
<!--                            <li>
                             <a href="update-password.php"><i class="fa fa-lock"></i> <span>Change Password</span></a>
                           </li>-->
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