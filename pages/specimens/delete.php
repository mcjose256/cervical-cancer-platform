<?php
/**
 * Delete Specimen
 * Remove specimen record (hard delete - cascade to images)
 */

require_once '../../config/database.php';
require_once '../../config/session.php';
require_once '../../includes/functions.php';

// Require login
requireLogin();

// Get specimen ID
$specimen_id = intval(get('id'));

if (empty($specimen_id)) {
    redirect('list.php');
}

// Fetch specimen info
$stmt = $conn->prepare("SELECT specimen_number FROM specimens WHERE specimen_id = ?");
$stmt->bind_param("i", $specimen_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    redirect('list.php');
}

$specimen = $result->fetch_assoc();
$stmt->close();

// Delete specimen (will cascade to images due to foreign key)
$stmt = $conn->prepare("DELETE FROM specimens WHERE specimen_id = ?");
$stmt->bind_param("i", $specimen_id);

if ($stmt->execute()) {
    // Log activity
    logActivity($conn, 'delete_specimen', 'specimen', $specimen_id, $specimen, null);
    
    // Redirect with success message
    $_SESSION['success_message'] = "Specimen {$specimen['specimen_number']} has been deleted successfully.";
    redirect('list.php');
} else {
    // Redirect with error
    $_SESSION['error_message'] = "Error deleting specimen: " . $conn->error;
    redirect('list.php');
}

$stmt->close();
?>