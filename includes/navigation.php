<?php
/**
 * Navigation Menu
 * Main site navigation with role-based menu items
 */
?>
<nav class="main-nav">
    <div class="container">
        <div class="nav-wrapper">
            <!-- Logo/Brand -->
            <div class="nav-brand">
                <a href="/cervical_cancer_platform/index.php">
                    <strong>PATHOLOGY</strong> Platform
                </a>
            </div>
            
            <!-- Navigation Menu -->
            <ul class="nav-menu">
                <li>
                    <a href="/cervical_cancer_platform/index.php" 
                       class="<?php echo (basename($_SERVER['PHP_SELF']) == 'index.php') ? 'active' : ''; ?>">
                        Home
                    </a>
                </li>
                
                <?php if (isLoggedIn()): ?>
                    <!-- Patient Management -->
                    <li>
                        <a href="/cervical_cancer_platform/pages/patients/list.php">
                            Patients
                        </a>
                    </li>
                    
                    <!-- Specimen Management -->
                    <li>
                        <a href="/cervical_cancer_platform/pages/specimens/list.php">
                            Specimens
                        </a>
                    </li>
                    
                    <!-- Image Management -->
                    <li>
                        <a href="/cervical_cancer_platform/pages/images-module/list.php">
                            Images
                        </a>
                    </li>
                    
                    <!-- AI Analyses -->
                    <li>
                        <a href="/cervical_cancer_platform/pages/analyses/list.php">
                            Analyses
                        </a>
                    </li>
                    
                    <!-- Admin Panel (admin only) -->
                    <?php if (hasRole('admin')): ?>
                        <li>
                            <a href="/cervical_cancer_platform/admin/dashboard.php">
                                Admin
                            </a>
                        </li>
                    <?php endif; ?>
                    
                    <!-- User Menu -->
                    <li class="user-menu">
                        <a href="#" class="user-toggle">
                            <?php echo htmlspecialchars(getCurrentUserName()); ?> ▼
                        </a>
                        <ul class="dropdown">
                            <li><a href="/cervical_cancer_platform/auth/profile.php">My Profile</a></li>
                            <li><a href="/cervical_cancer_platform/auth/logout.php">Logout</a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <!-- Login Link (when not logged in) -->
                    <li>
                        <a href="/cervical_cancer_platform/auth/login.php" class="btn-login">
                            Login
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>