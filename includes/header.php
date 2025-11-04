<?php
/**
 * Common Header Template
 * Included at the top of every page
 */

// Ensure session is started
require_once __DIR__ . '/../config/session.php';

// Set default page title if not defined
if (!isset($pageTitle)) {
    $pageTitle = 'Cervical Cancer Diagnosis Platform';
}

// Get current page for active menu highlighting
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
   
    <title><?php echo htmlspecialchars($pageTitle); ?></title>
   
    <meta name="description" content="ML-Based Digital Histopathology Platform for Cervical Cancer Diagnosis">
    <meta name="author" content="Mbarara University of Science and Technology">
   
    <!-- Stylesheets -->
    <link rel="stylesheet" href="/cervical_cancer_platform/assets/css/style.css">
    <link rel="stylesheet" href="/cervical_cancer_platform/assets/css/forms.css">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="page-wrapper">
        
        <?php if (isLoggedIn()): ?>
        <!-- Top Navigation Bar -->
        <nav class="top-nav">
            <div class="nav-container">
                <!-- Logo/Brand -->
                <div class="nav-brand">
                    <a href="/cervical_cancer_platform/index.php">
                        <i class="fas fa-microscope"></i>
                        <span>CervixDx Platform</span>
                    </a>
                </div>
                
                <!-- Main Navigation Menu -->
                <ul class="nav-menu">
                    <li class="nav-item">
                        <a href="/cervical_cancer_platform/index.php" class="nav-link <?php echo $current_page === 'index.php' ? 'active' : ''; ?>">
                            <i class="fas fa-home"></i> Dashboard
                        </a>
                    </li>
                    
                    <?php if (canRead('patients')): ?>
                    <li class="nav-item">
                        <a href="/cervical_cancer_platform/pages/patients/list.php" class="nav-link">
                            <i class="fas fa-users"></i> Patients
                        </a>
                    </li>
                    <?php endif; ?>



<?php if (isAdmin()): ?>
<li class="nav-item">
    <a href="/cervical_cancer_platform/pages/labeling/approve-labels.php" class="nav-link">
        <i class="fas fa-check-double"></i> Approve Labels
    </a>
</li>
<?php endif; ?>

                    
                    <?php if (canRead('specimens')): ?>
                    <li class="nav-item">
                        <a href="/cervical_cancer_platform/pages/specimens/list.php" class="nav-link">
                            <i class="fas fa-vial"></i> Specimens
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php if (canRead('images')): ?>
                    <li class="nav-item">
                        <a href="/cervical_cancer_platform/pages/images-module/list.php" class="nav-link">
                            <i class="fas fa-images"></i> Images
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <!-- Labeling Menu - Show for admin, pathologist, researcher -->
                    <?php if (isAdmin() || getCurrentUserRole() === 'pathologist' || getCurrentUserRole() === 'researcher'): ?>
                    <li class="nav-item dropdown">
                        <a href="#" class="nav-link">
                            <i class="fas fa-tags"></i> Labeling <i class="fas fa-chevron-down" style="font-size: 0.75rem; margin-left: 4px;"></i>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a href="/cervical_cancer_platform/pages/labeling/label-images.php">
                                <i class="fas fa-tag"></i> Label Images
                            </a></li>
                            
                            <li><a href="/cervical_cancer_platform/pages/labeling/labeled-gallery.php">
                                <i class="fas fa-check-circle"></i> Labeled Gallery
                            </a></li>
                            
                            <li><a href="/cervical_cancer_platform/pages/labeling/export-dataset.php">
                                <i class="fas fa-download"></i> Export Dataset
                            </a></li>
                        </ul>
                    </li>
                    <?php endif; ?>
                    
                    <?php if (isAdmin()): ?>
                    <li class="nav-item">
                        <a href="/cervical_cancer_platform/admin/users/list.php" class="nav-link">
                            <i class="fas fa-user-cog"></i> Users
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
                
                <!-- User Profile Dropdown -->
                <div class="nav-user">
                    <div class="user-info">
                        <span class="user-name"><?php echo htmlspecialchars(getCurrentUserName()); ?></span>
                        <?php echo displayRoleBadge(getCurrentUserRole()); ?>
                    </div>
                    <div class="user-dropdown">
                        <a href="/cervical_cancer_platform/pages/profile/view.php">
                            <i class="fas fa-user"></i> My Profile
                        </a>
                        <a href="/cervical_cancer_platform/auth/logout.php">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </div>
                </div>
            </div>
        </nav>
        <?php endif; ?>
        
        <!-- Main Content Area -->
        <main class="main-content">

<script>
// User dropdown toggle
document.addEventListener('DOMContentLoaded', function() {
    const userInfo = document.querySelector('.user-info');
    const userDropdown = document.querySelector('.user-dropdown');
    let dropdownTimeout;

    if (userInfo && userDropdown) {
        // Show dropdown on click
        userInfo.addEventListener('click', function(e) {
            e.stopPropagation();
            userDropdown.style.display = userDropdown.style.display === 'block' ? 'none' : 'block';
        });

        // Keep dropdown open when hovering over it
        userDropdown.addEventListener('mouseenter', function() {
            clearTimeout(dropdownTimeout);
            userDropdown.style.display = 'block';
        });

        // Close dropdown when mouse leaves
        userDropdown.addEventListener('mouseleave', function() {
            dropdownTimeout = setTimeout(function() {
                userDropdown.style.display = 'none';
            }, 200);
        });

        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (!userInfo.contains(e.target) && !userDropdown.contains(e.target)) {
                userDropdown.style.display = 'none';
            }
        });
    }
});
</script>