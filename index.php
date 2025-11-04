<?php
/**
 * Homepage - Cervical Cancer Diagnosis Platform
 * Landing page showing system overview and statistics
 */

// Set page title
$pageTitle = "Home - Cervical Cancer Diagnosis Platform";

// Include required files
require_once 'config/database.php';
require_once 'config/session.php';
require_once 'includes/functions.php';
require_once 'includes/header.php';
//require_once 'includes/navigation.php';

// Get statistics from database
$stats = [
    'patients' => 0,
    'specimens' => 0,
    'images' => 0,
    'pending_reviews' => 0
];

try {
    // Count patients
    $result = $conn->query("SELECT COUNT(*) as count FROM patients WHERE is_active = 1");
    if ($result) {
        $stats['patients'] = $result->fetch_assoc()['count'];
    }
    
    // Count specimens
    $result = $conn->query("SELECT COUNT(*) as count FROM specimens");
    if ($result) {
        $stats['specimens'] = $result->fetch_assoc()['count'];
    }
    
    // Count images
    $result = $conn->query("SELECT COUNT(*) as count FROM images");
    if ($result) {
        $stats['images'] = $result->fetch_assoc()['count'];
    }
    
    // Count pending reviews (for logged in pathologists)
    if (isLoggedIn()) {
        $result = $conn->query("SELECT COUNT(*) as count FROM ai_analyses WHERE review_status = 'pending'");
        if ($result) {
            $stats['pending_reviews'] = $result->fetch_assoc()['count'];
        }
    }
} catch (Exception $e) {
    // Handle database errors gracefully
    error_log("Database error on homepage: " . $e->getMessage());
}
?>

<div class="container">
    <!-- Hero Section -->
    <section class="hero-section">
        <h1>Cervical Cancer Diagnosis Platform</h1>
        <p>ML-Based Digital Histopathology System for Southwestern Uganda</p>
        <p style="color: #718096; font-size: 0.95rem;">Mbarara University of Science and Technology</p>
        
        <?php if (!isLoggedIn()): ?>
            <div style="margin-top: 2rem;">
                <a href="auth/login.php" class="btn btn-primary btn-lg">Get Started</a>
                <a href="#about" class="btn btn-outline btn-lg">Learn More</a>
            </div>
        <?php else: ?>
            <div style="margin-top: 2rem;">
                <a href="pages/patients/list.php" class="btn btn-primary btn-lg">View Patients</a>
                <a href="pages/specimens/add.php" class="btn btn-success btn-lg">New Specimen</a>
            </div>
        <?php endif; ?>
    </section>

    <!-- Statistics Section -->
    <section class="stats-section">
        <div class="stat-card">
            <h3><?php echo number_format($stats['patients']); ?></h3>
            <p>Total Patients</p>
        </div>
        
        <div class="stat-card">
            <h3><?php echo number_format($stats['specimens']); ?></h3>
            <p>Total Specimens</p>
        </div>
        
        <div class="stat-card">
            <h3><?php echo number_format($stats['images']); ?></h3>
            <p>Total Images</p>
        </div>
        
        <?php if (isLoggedIn()): ?>
        <div class="stat-card">
            <h3><?php echo number_format($stats['pending_reviews']); ?></h3>
            <p>Pending Reviews</p>
        </div>
        <?php endif; ?>
    </section>

    <!-- Features Section -->
    <section id="about" class="card" style="margin-top: 2rem;">
        <h2 style="margin-bottom: 1.5rem;">System Features</h2>
        
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.5rem;">
            <div style="padding: 1.5rem; background: #f7fafc; border-radius: 8px; border-left: 4px solid #667eea;">
                <h3 style="color: #2d3748; margin-bottom: 0.5rem;">Patient Management</h3>
                <p style="color: #718096; font-size: 0.95rem;">
                    Register and manage patient demographic information with comprehensive data tracking and history.
                </p>
            </div>
            
            <div style="padding: 1.5rem; background: #f7fafc; border-radius: 8px; border-left: 4px solid #48bb78;">
                <h3 style="color: #2d3748; margin-bottom: 0.5rem;">Specimen Tracking</h3>
                <p style="color: #718096; font-size: 0.95rem;">
                    Track cervical biopsy specimens through the entire diagnostic workflow with real-time status updates.
                </p>
            </div>
            
            <div style="padding: 1.5rem; background: #f7fafc; border-radius: 8px; border-left: 4px solid #f59e0b;">
                <h3 style="color: #2d3748; margin-bottom: 0.5rem;">AI-Powered Analysis</h3>
                <p style="color: #718096; font-size: 0.95rem;">
                    Automated analysis of digital histopathology images using ML models.
                </p>
            </div>
            
            <div style="padding: 1.5rem; background: #f7fafc; border-radius: 8px; border-left: 4px solid #8b5cf6;">
                <h3 style="color: #2d3748; margin-bottom: 0.5rem;">Human-in-the-Loop</h3>
                <p style="color: #718096; font-size: 0.95rem;">
                    Expert pathologist validation ensures diagnostic accuracy with seamless review and feedback workflows.
                </p>
            </div>
        </div>
    </section>

    <?php if (isLoggedIn()): ?>
    <!-- Quick Actions (for logged-in users) -->
    <section class="card" style="margin-top: 2rem;">
        <h2 style="margin-bottom: 1.5rem;">Quick Actions</h2>
        
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
            <a href="pages/patients/add.php" class="btn btn-outline" style="padding: 1rem; text-align: center;">
                <strong>+ Add Patient</strong><br>
                <small style="color: #718096;">Register new patient</small>
            </a>
            
            <a href="pages/specimens/add.php" class="btn btn-outline" style="padding: 1rem; text-align: center;">
                <strong>+ Add Specimen</strong><br>
                <small style="color: #718096;">Record new specimen</small>
            </a>
            
            <a href="pages/images-module/upload.php" class="btn btn-outline" style="padding: 1rem; text-align: center;">
                <strong>+ Upload Image</strong><br>
                <small style="color: #718096;">Upload histopathology image</small>
            </a>
            
            <?php if (hasRole('pathologist') || hasRole('admin')): ?>
            <a href="pages/analyses/list.php" class="btn btn-outline" style="padding: 1rem; text-align: center;">
                <strong>Review Cases</strong><br>
                <small style="color: #718096;"><?php echo $stats['pending_reviews']; ?> pending</small>
            </a>
            <?php endif; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- About Section 
    <section class="card" style="margin-top: 2rem;">
        <h2 style="margin-bottom: 1rem;">About the Research</h2>
        <p style="line-height: 1.8; color: #4a5568;">
            This platform is part of ongoing research at <strong>Mbarara University of Science and Technology (MUST)</strong> 
            to validate machine learning-enabled digital histopathology for cervical cancer diagnosis in Southwestern Uganda. 
            The study aims to improve early detection rates, reduce diagnostic backlogs, and lower cervical cancer mortality 
            in resource-limited settings.
        </p>
        
        <div style="margin-top: 1.5rem; padding: 1rem; background: #edf2f7; border-radius: 6px;">
            <strong>Research Objectives:</strong>
            <ul style="margin-top: 0.5rem; margin-left: 1.5rem; color: #4a5568;">
                <li>Design and implement user-friendly ML diagnostic platform</li>
                <li>Assess diagnostic accuracy (sensitivity, specificity, predictive values)</li>
                <li>Compare ML performance with expert pathologists</li>
                <li>Validate human-in-the-loop approach for clinical integration</li>
            </ul>
        </div>
    </section>  -->

    <?php if (!isLoggedIn()): ?>
    <!-- Call to Action -->
    <section style="text-align: center; margin: 3rem 0;">
        <h2 style="margin-bottom: 1rem;">Ready to Get Started?</h2>
        <p style="color: #718096; margin-bottom: 2rem;">
            Access the platform to manage patients, specimens, and diagnostic workflows.
        </p>
        <a href="auth/login.php" class="btn btn-primary btn-lg">Login to Platform</a>
    </section>
    <?php endif; ?>
</div>

<?php
// Include footer
require_once 'includes/footer.php';
?>