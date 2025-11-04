<?php
/**
 * View Specimen Details
 * Display complete specimen information
 */

$pageTitle = "Specimen Details";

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

// Fetch specimen details with patient info
$stmt = $conn->prepare("SELECT s.*, p.first_name, p.surname, p.age, p.sex, p.contact_number, p.district, p.hospital 
                        FROM specimens s
                        LEFT JOIN patients p ON s.patient_id = p.patient_id
                        WHERE s.specimen_id = ?");
$stmt->bind_param("i", $specimen_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    redirect('list.php');
}

$specimen = $result->fetch_assoc();
$stmt->close();

// Get images count for this specimen
$image_count = $conn->query("SELECT COUNT(*) as count FROM images WHERE specimen_id = {$specimen_id}")->fetch_assoc()['count'];

// Get recent images
$images = $conn->query("SELECT image_id, file_name, magnification, quality_score, is_processed, created_at 
                        FROM images 
                        WHERE specimen_id = {$specimen_id} 
                        ORDER BY created_at DESC 
                        LIMIT 5");

require_once '../../includes/header.php';
//require_once '../../includes/navigation.php';
?>

<div class="container">
    <div class="content-wrapper">
        <!-- Page Header -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
            <div>
                <h1><?php echo htmlspecialchars($specimen['specimen_number']); ?></h1>
                <p style="color: #718096; margin-top: 0.5rem;">
                    Patient: <?php echo htmlspecialchars($specimen['first_name'] . ' ' . $specimen['surname']); ?>
                    | Type: <?php echo ucfirst(str_replace('_', ' ', $specimen['specimen_type'])); ?>
                </p>
            </div>
            <div style="display: flex; gap: 0.5rem;">
                <a href="edit.php?id=<?php echo $specimen_id; ?>" class="btn btn-primary">Edit Specimen</a>
                <a href="list.php" class="btn btn-outline">Back to List</a>
            </div>
        </div>

        <!-- Status Cards -->
        <div class="stats-section" style="margin-bottom: 2rem;">
            <div class="stat-card">
                <h3><?php echo $image_count; ?></h3>
                <p>Images Captured</p>
            </div>
            <div class="stat-card">
                <h3>
                    <?php
                    $status_class = 'secondary';
                    if (in_array($specimen['status'], ['processing', 'staining'])) $status_class = 'info';
                    if (in_array($specimen['status'], ['ready_for_analysis', 'analyzed'])) $status_class = 'warning';
                    if (in_array($specimen['status'], ['reviewed', 'reported', 'completed'])) $status_class = 'success';
                    ?>
                    <span class="badge badge-<?php echo $status_class; ?>" style="font-size: 1rem;">
                        <?php echo ucfirst(str_replace('_', ' ', $specimen['status'])); ?>
                    </span>
                </h3>
                <p>Current Status</p>
            </div>
            <div class="stat-card">
                <h3>
                    <?php
                    $priority_class = 'secondary';
                    if ($specimen['priority'] == 'urgent') $priority_class = 'warning';
                    if ($specimen['priority'] == 'stat') $priority_class = 'danger';
                    ?>
                    <span class="badge badge-<?php echo $priority_class; ?>" style="font-size: 1rem;">
                        <?php echo strtoupper($specimen['priority']); ?>
                    </span>
                </h3>
                <p>Priority Level</p>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem;">
            <!-- Main Information -->
            <div>
                <!-- Specimen Information -->
                <div class="card">
                    <h3 style="margin-bottom: 1.5rem; padding-bottom: 0.75rem; border-bottom: 2px solid #e2e8f0;">
                        Specimen Information
                    </h3>
                    <table style="width: 100%;">
                        <tr style="border-bottom: 1px solid #e2e8f0;">
                            <td style="padding: 0.75rem; font-weight: 600; width: 35%;">Specimen Number</td>
                            <td style="padding: 0.75rem;"><strong><?php echo htmlspecialchars($specimen['specimen_number']); ?></strong></td>
                        </tr>
                        <tr style="border-bottom: 1px solid #e2e8f0;">
                            <td style="padding: 0.75rem; font-weight: 600;">Specimen Type</td>
                            <td style="padding: 0.75rem;"><?php echo ucfirst(str_replace('_', ' ', $specimen['specimen_type'])); ?></td>
                        </tr>
                        <tr style="border-bottom: 1px solid #e2e8f0;">
                            <td style="padding: 0.75rem; font-weight: 600;">Collection Date</td>
                            <td style="padding: 0.75rem;"><?php echo formatDateTime($specimen['collection_date']); ?></td>
                        </tr>
                        <tr style="border-bottom: 1px solid #e2e8f0;">
                            <td style="padding: 0.75rem; font-weight: 600;">Collection Site</td>
                            <td style="padding: 0.75rem;"><?php echo ucfirst(str_replace('_', ' ', $specimen['collection_site'])); ?></td>
                        </tr>
                        <tr style="border-bottom: 1px solid #e2e8f0;">
                            <td style="padding: 0.75rem; font-weight: 600;">Collected By</td>
                            <td style="padding: 0.75rem;"><?php echo htmlspecialchars($specimen['collected_by']); ?></td>
                        </tr>
                        <tr>
                            <td style="padding: 0.75rem; font-weight: 600;">Referring Physician</td>
                            <td style="padding: 0.75rem;"><?php echo htmlspecialchars($specimen['referring_physician']); ?></td>
                        </tr>
                    </table>
                </div>

                <!-- Clinical Information -->
                <div class="card">
                    <h3 style="margin-bottom: 1.5rem; padding-bottom: 0.75rem; border-bottom: 2px solid #e2e8f0;">
                        Clinical Information
                    </h3>
                    <div style="margin-bottom: 1.5rem;">
                        <strong style="display: block; margin-bottom: 0.5rem; color: #4a5568;">Clinical History:</strong>
                        <p style="line-height: 1.8; color: #2d3748; background: #f7fafc; padding: 1rem; border-radius: 6px;">
                            <?php echo nl2br(htmlspecialchars($specimen['clinical_history'])); ?>
                        </p>
                    </div>
                    
                    <?php if (!empty($specimen['macroscopic_description'])): ?>
                    <div style="margin-bottom: 1.5rem;">
                        <strong style="display: block; margin-bottom: 0.5rem; color: #4a5568;">Macroscopic Description:</strong>
                        <p style="line-height: 1.8; color: #2d3748; background: #f7fafc; padding: 1rem; border-radius: 6px;">
                            <?php echo nl2br(htmlspecialchars($specimen['macroscopic_description'])); ?>
                        </p>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($specimen['processing_notes'])): ?>
                    <div>
                        <strong style="display: block; margin-bottom: 0.5rem; color: #4a5568;">Processing Notes:</strong>
                        <p style="line-height: 1.8; color: #2d3748; background: #f7fafc; padding: 1rem; border-radius: 6px;">
                            <?php echo nl2br(htmlspecialchars($specimen['processing_notes'])); ?>
                        </p>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Recent Images -->
                <div class="card">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; padding-bottom: 0.75rem; border-bottom: 2px solid #e2e8f0;">
                        <h3 style="margin: 0;">Recent Images</h3>
                        <a href="../images-module/upload.php?specimen_id=<?php echo $specimen_id; ?>" class="btn btn-sm btn-primary">+ Upload Image</a>
                    </div>
                    
                    <?php if ($images && $images->num_rows > 0): ?>
                        <table style="width: 100%;">
                            <thead style="background: #f7fafc;">
                                <tr>
                                    <th style="padding: 0.75rem; text-align: left;">File Name</th>
                                    <th style="padding: 0.75rem; text-align: left;">Magnification</th>
                                    <th style="padding: 0.75rem; text-align: left;">Quality</th>
                                    <th style="padding: 0.75rem; text-align: left;">Status</th>
                                    <th style="padding: 0.75rem; text-align: left;">Uploaded</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($img = $images->fetch_assoc()): ?>
                                    <tr style="border-bottom: 1px solid #e2e8f0;">
                                        <td style="padding: 0.75rem;">
                                            <a href="../images-module/view.php?id=<?php echo $img['image_id']; ?>">
                                                <?php echo htmlspecialchars($img['file_name']); ?>
                                            </a>
                                        </td>
                                        <td style="padding: 0.75rem;"><?php echo htmlspecialchars($img['magnification'] ?? 'N/A'); ?></td>
                                        <td style="padding: 0.75rem;"><?php echo $img['quality_score']; ?>/10</td>
                                        <td style="padding: 0.75rem;">
                                            <span class="badge badge-<?php echo $img['is_processed'] ? 'success' : 'secondary'; ?>">
                                                <?php echo $img['is_processed'] ? 'Processed' : 'Pending'; ?>
                                            </span>
                                        </td>
                                        <td style="padding: 0.75rem;"><?php echo formatDate($img['created_at']); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p style="text-align: center; color: #718096; padding: 2rem;">
                            No images uploaded yet
                        </p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Sidebar -->
            <div>
                <!-- Patient Information -->
                <div class="card">
                    <h3 style="margin-bottom: 1.5rem; padding-bottom: 0.75rem; border-bottom: 2px solid #e2e8f0;">
                        Patient Information
                    </h3>
                    <table style="width: 100%; font-size: 0.95rem;">
                        <tr style="border-bottom: 1px solid #e2e8f0;">
                            <td style="padding: 0.75rem; font-weight: 600;">Name</td>
                            <td style="padding: 0.75rem;">
                                <a href="../patients/view.php?id=<?php echo $specimen['patient_id']; ?>">
                                    <?php echo htmlspecialchars($specimen['first_name'] . ' ' . $specimen['surname']); ?>
                                </a>
                            </td>
                        </tr>
                        <tr style="border-bottom: 1px solid #e2e8f0;">
                            <td style="padding: 0.75rem; font-weight: 600;">Age/Sex</td>
                            <td style="padding: 0.75rem;"><?php echo $specimen['age']; ?> yrs / <?php echo ucfirst($specimen['sex']); ?></td>
                        </tr>
                        <tr style="border-bottom: 1px solid #e2e8f0;">
                            <td style="padding: 0.75rem; font-weight: 600;">District</td>
                            <td style="padding: 0.75rem;"><?php echo htmlspecialchars($specimen['district']); ?></td>
                        </tr>
                        <tr>
                            <td style="padding: 0.75rem; font-weight: 600;">Hospital</td>
                            <td style="padding: 0.75rem; font-size: 0.85rem;"><?php echo htmlspecialchars($specimen['hospital']); ?></td>
                        </tr>
                    </table>
                </div>

                <!-- Quick Actions -->
                <div class="card">
                    <h3 style="margin-bottom: 1.5rem;">Quick Actions</h3>
                    <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                        <a href="../images-module/upload.php?specimen_id=<?php echo $specimen_id; ?>" class="btn btn-success" style="width: 100%; text-align: center;">
                            + Upload Image
                        </a>
                        <a href="edit.php?id=<?php echo $specimen_id; ?>" class="btn btn-primary" style="width: 100%; text-align: center;">
                            Edit Specimen
                        </a>
                        <a href="../patients/view.php?id=<?php echo $specimen['patient_id']; ?>" class="btn btn-outline" style="width: 100%; text-align: center;">
                            View Patient
                        </a>
                        <a href="delete.php?id=<?php echo $specimen_id; ?>" class="btn btn-danger" style="width: 100%; text-align: center;" data-confirm="Are you sure you want to delete this specimen?">
                            Delete Specimen
                        </a>
                    </div>
                </div>

                <!-- System Information -->
                <div class="card">
                    <h3 style="margin-bottom: 1.5rem;">System Information</h3>
                    <table style="width: 100%; font-size: 0.9rem;">
                        <tr style="border-bottom: 1px solid #e2e8f0;">
                            <td style="padding: 0.5rem; color: #718096;">Created</td>
                            <td style="padding: 0.5rem; text-align: right;"><?php echo formatDateTime($specimen['created_at']); ?></td>
                        </tr>
                        <tr style="border-bottom: 1px solid #e2e8f0;">
                            <td style="padding: 0.5rem; color: #718096;">Last Updated</td>
                            <td style="padding: 0.5rem; text-align: right;"><?php echo formatDateTime($specimen['updated_at']); ?></td>
                        </tr>
                        <?php if (!empty($specimen['processed_at'])): ?>
                        <tr>
                            <td style="padding: 0.5rem; color: #718096;">Processed</td>
                            <td style="padding: 0.5rem; text-align: right;"><?php echo formatDateTime($specimen['processed_at']); ?></td>
                        </tr>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>