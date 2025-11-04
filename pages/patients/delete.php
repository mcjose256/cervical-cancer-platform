<?php
/**
 * Delete Patient
 * Soft delete patient record
 */

require_once '../../config/database.php';
require_once '../../config/session.php';
require_once '../../includes/functions.php';

// Require login and admin role
requireLogin();

// Get patient ID
$patient_id = intval(get('id'));

if (empty($patient_id)) {
    redirect('list.php');
}

// Fetch patient info
$stmt = $conn->prepare("SELECT first_name, surname FROM patients WHERE patient_id = ? AND is_active = 1");
$stmt->bind_param("i", $patient_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    redirect('list.php');
}

$patient = $result->fetch_assoc();
$stmt->close();

// Perform soft delete (set is_active = 0)
$stmt = $conn->prepare("UPDATE patients SET is_active = 0 WHERE patient_id = ?");
$stmt->bind_param("i", $patient_id);

if ($stmt->execute()) {
    // Log activity
    logActivity($conn, 'delete_patient', 'patient', $patient_id, $patient, null);
    
    // Redirect with success message
    $_SESSION['success_message'] = "Patient {$patient['first_name']} {$patient['surname']} has been deleted successfully.";
    redirect('list.php');
} else {
    // Redirect with error
    $_SESSION['error_message'] = "Error deleting patient: " . $conn->error;
    redirect('list.php');
}

$stmt->close();
?>