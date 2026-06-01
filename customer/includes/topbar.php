<div class="topbar">

                <!-- LOGO -->
                <div class="topbar-left">
                    <!--<a href="index.php" class="logo"><span>Code<span>Fox</span></span><i class="mdi mdi-layers"></i></a>-->
                    <a href="index.php" class="logo">
                        <span>
                            <!--<img src="images/logo-black.png" alt="" style="height: 60px;">-->
                            <img src="../assets/img/logo.png" alt="" class="img-fluid" style="height:100px;">
                        </span>
                        <i>
                             <img src="../assets/img/logo.png" alt="" class="img-fluid" style="width:50px;height:auto !important;">
                     <!--<img src="images/logo-black.png" alt="" style="width:50px;height:auto !important;">-->
                        </i>
                    </a>
                </div>

                <!-- Button mobile view to collapse sidebar menu -->
                <div class="navbar navbar-default" role="navigation">
                    <div class="">

                        <!-- Navbar-left -->
                        <ul class="nav navbar-nav navbar-left nav-menu-left">
                            <li>
                                <button type="button" class="button-menu-mobile open-left waves-effect">
                                    <i class="dripicons-menu"></i>
                                </button>
                            </li>
                            

                          


                        </ul>

                        <!-- Right(Notification) -->
                        <ul class="nav navbar-nav navbar-right">
                            
                        <?php if($userimage=='male3-256.png')
                              {
                                  $userimage1='male3-256.png';
                              }
                              else {
                                $userimage1=$userimage;
                              }
                              ?>

                            <li class="user-box">
                                <a href="update-profile.php" class="dropdown-toggle waves-effect user-link">
                               <strong> Welcome <?php echo $f['first_name'].' '.$f['last_name'];?>  </strong>  <img src="<?php echo $userimage1;?>" alt="user-img" class="img-circle user-img">
                                </a>
                            </li>
							
							<li><a href="../logoutguest.php" class="tlog">Logout</a></li>

                        </ul> <!-- end navbar-right -->

                    </div><!-- end container -->
                </div><!-- end navbar -->
            </div>
            <!-- Top Bar End -->