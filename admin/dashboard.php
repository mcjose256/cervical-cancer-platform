<?php
$pageTitle = "Admin Dashboard";
require_once '../config/database.php';
require_once '../config/session.php';
require_once '../includes/functions.php';
requireLogin();
requireAdmin();

// Redirect to user management for now
header("Location: /cervical_cancer_platform/admin/users/list.php");
exit;
?>