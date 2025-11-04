<?php
/**
 * Logout Script
 * Destroys user session and redirects to login page
 */

require_once '../config/session.php';
require_once '../includes/functions.php';

// Log the logout action before destroying session
if (isLoggedIn()) {
    require_once '../config/database.php';
    logActivity($conn, 'logout', 'user', getCurrentUserId());
}

// Destroy session
destroyUserSession();

// Redirect to login page with success message
redirect('/cervical_cancer_platform/auth/login.php?logout=1');
?>