<?php
/**
 * Delete Image
 * Delete histopathology image with confirmation
 */

$pageTitle = "Delete Image";

require_once '../../config/database.php';
require_once '../../config/session.php';
require_once '../../includes/functions.php';

// Require login
requireLogin();

// Get image ID
$image_id = intval(get('id', 0));

if ($image_id <= 0) {
    $_SESSION['error_message'] = 'Invalid image ID.';
    header('Location: list.php');
    exit();
}

// Fetch image details
$query = "SELECT i.*, s.specimen_number, p.first_name, p.surname
          FROM images i
          LEFT JOIN specimens s ON i.specimen_id = s.specimen_id
          LEFT JOIN patients p ON i.patient_id = p.patient_id
          WHERE i.image_id = ?";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $image_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['error_message'] = 'Image not found.';
    header('Location: list.php');
    exit();
}

$image = $result->fetch_assoc();
$stmt->close();

// Check if user has permission to delete
// Admin can delete any image, regular users can only delete their own uploads
$current_user_id = getCurrentUserId();
$is_admin = isAdmin();

if (!$is_admin && $image['uploaded_by'] != $current_user_id) {
    $_SESSION['error_message'] = 'You do not have permission to delete this image.';
    header('Location: view.php?id=' . $image_id);
    exit();
}

// Handle deletion confirmation
if (isPost() && post('confirm_delete') === 'yes') {
    $delete_files = (post('delete_files') === 'yes');
    
    // Begin transaction
    $conn->begin_transaction();
    
    try {
        // Delete related AI analyses first (foreign key constraint)
        $delete_analyses = "DELETE FROM ai_analyses WHERE image_id = ?";
        $stmt = $conn->prepare($delete_analyses);
        $stmt->bind_param("i", $image_id);
        $stmt->execute();
        $stmt->close();
        
        // Delete the image record
        $delete_image = "DELETE FROM images WHERE image_id = ?";
        $stmt = $conn->prepare($delete_image);
        $stmt->bind_param("i", $image_id);
        $stmt->execute();
        $stmt->close();
        
        // Commit transaction
        $conn->commit();
        
        // Delete physical files if requested
        if ($delete_files) {
            $files_deleted = [];
            $files_failed = [];
            
            // Delete main image file
            if (!empty($image['storage_url'])) {
                $main_file_path = '../../' . ltrim($image['storage_url'], '/cervical_cancer_platform/');
                if (file_exists($main_file_path)) {
                    if (unlink($main_file_path)) {
                        $files_deleted[] = 'main image';
                    } else {
                        $files_failed[] = 'main image';
                    }
                }
            }
            
            // Delete thumbnail file
            if (!empty($image['thumbnail_url'])) {
                $thumb_file_path = '../../' . ltrim($image['thumbnail_url'], '/cervical_cancer_platform/');
                if (file_exists($thumb_file_path)) {
                    if (unlink($thumb_file_path)) {
                        $files_deleted[] = 'thumbnail';
                    } else {
                        $files_failed[] = 'thumbnail';
                    }
                }
            }
            
            $file_deletion_message = '';
            if (!empty($files_deleted)) {
                $file_deletion_message = ' Physical files deleted: ' . implode(', ', $files_deleted) . '.';
            }
            if (!empty($files_failed)) {
                $file_deletion_message .= ' Failed to delete: ' . implode(', ', $files_failed) . '.';
            }
        } else {
            $file_deletion_message = ' Physical files were preserved.';
        }
        
        // Log activity
        logActivity($conn, 'delete_image', 'image', $image_id, null, [
            'specimen_number' => $image['specimen_number'],
            'file_name' => $image['file_name'],
            'files_deleted' => $delete_files
        ]);
        
        $_SESSION['success_message'] = 'Image deleted successfully!' . $file_deletion_message;
        header('Location: list.php');
        exit();
        
    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        
        $_SESSION['error_message'] = 'Failed to delete image: ' . $e->getMessage();
        header('Location: view.php?id=' . $image_id);
        exit();
    }
}

require_once '../../includes/header.php';
?>

<div class="container">
    <!-- Breadcrumb -->
    <div class="breadcrumb">
        <a href="list.php">Images</a> 
        <span class="separator">/</span>
        <a href="view.php?id=<?php echo $image_id; ?>">Image #<?php echo $image_id; ?></a>
        <span class="separator">/</span>
        <span>Delete</span>
    </div>

    <!-- Delete Confirmation -->
    <div class="delete-container">
        <div class="delete-warning-icon">
            <i class="fas fa-exclamation-triangle"></i>
        </div>
        
        <h1>Delete Image</h1>
        <p class="warning-text">Are you sure you want to delete this image? This action cannot be undone.</p>
        
        <!-- Image Preview Card -->
        <div class="preview-card">
            <div class="preview-image">
                <img src="<?php echo htmlspecialchars($image['thumbnail_url'] ?: $image['storage_url']); ?>" 
                     alt="Image to delete">
            </div>
            <div class="preview-details">
                <h3>Image Information</h3>
                <div class="detail-row">
                    <strong>Image ID:</strong> 
                    <span>#<?php echo $image['image_id']; ?></span>
                </div>
                <div class="detail-row">
                    <strong>Specimen:</strong> 
                    <span><?php echo htmlspecialchars($image['specimen_number']); ?></span>
                </div>
                <div class="detail-row">
                    <strong>Patient:</strong> 
                    <span><?php echo htmlspecialchars($image['first_name'] . ' ' . $image['surname']); ?></span>
                </div>
                <div class="detail-row">
                    <strong>File Name:</strong> 
                    <span><?php echo htmlspecialchars($image['original_file_name']); ?></span>
                </div>
                <div class="detail-row">
                    <strong>File Size:</strong> 
                    <span><?php echo formatFileSize($image['file_size']); ?></span>
                </div>
                <div class="detail-row">
                    <strong>Upload Date:</strong> 
                    <span><?php echo date('M d, Y h:i A', strtotime($image['created_at'])); ?></span>
                </div>
                
                <?php if ($image['is_labeled'] == 1): ?>
                <div class="detail-row">
                    <strong>Status:</strong> 
                    <span class="badge badge-warning">
                        <i class="fas fa-tag"></i> This image is labeled
                    </span>
                </div>
                <?php endif; ?>
                
                <?php if ($image['is_analyzed'] == 1): ?>
                <div class="detail-row">
                    <strong>Analysis:</strong> 
                    <span class="badge badge-info">
                        <i class="fas fa-brain"></i> AI analysis exists
                    </span>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Deletion Options Form -->
        <form method="POST" class="delete-form">
            <div class="form-section">
                <h3>Deletion Options</h3>
                
                <div class="checkbox-group">
                    <label class="checkbox-label">
                        <input type="checkbox" name="delete_files" value="yes" checked>
                        <span>Delete physical files from server</span>
                    </label>
                    <p class="help-text">
                        <i class="fas fa-info-circle"></i> 
                        If unchecked, only the database record will be deleted. The physical image files will remain on the server.
                    </p>
                </div>
                
                <?php if ($image['is_labeled'] == 1 || $image['is_analyzed'] == 1): ?>
                <div class="warning-box">
                    <i class="fas fa-exclamation-circle"></i>
                    <div>
                        <strong>Warning:</strong> This image has associated data:
                        <ul style="margin: 8px 0 0 20px;">
                            <?php if ($image['is_labeled'] == 1): ?>
                            <li>Manual label/ground truth data will be deleted</li>
                            <?php endif; ?>
                            <?php if ($image['is_analyzed'] == 1): ?>
                            <li>AI analysis results will be deleted</li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
            <input type="hidden" name="confirm_delete" value="yes">
            
            <div class="form-actions">
                <button type="submit" class="btn btn-danger" onclick="return confirm('Are you absolutely sure? This cannot be undone!')">
                    <i class="fas fa-trash-alt"></i> Yes, Delete Image
                </button>
                <a href="view.php?id=<?php echo $image_id; ?>" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Cancel
                </a>
            </div>
        </form>
    </div>
</div>



<?php require_once '../../includes/footer.php'; ?>