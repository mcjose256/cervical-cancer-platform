<?php
/**
 * View Patient Details
 * Display complete patient information
 */

$pageTitle = "Patient Details";

require_once '../../config/database.php';
require_once '../../config/session.php';
require_once '../../includes/functions.php';

// Require login
requireLogin();

// Get patient ID from URL
$patient_id = intval(get('id'));

if (empty($patient_id)) {
    redirect('list.php');
}

// Fetch patient details
$stmt = $conn->prepare("SELECT * FROM patients WHERE patient_id = ? AND is_active = 1");
$stmt->bind_param("i", $patient_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    redirect('list.php');
}

$patient = $result->fetch_assoc();
$stmt->close();

// Get related specimens count
$specimen_count = $conn->query("SELECT COUNT(*) as count FROM specimens WHERE patient_id = {$patient_id}")->fetch_assoc()['count'];

// Get related images count
$image_count = $conn->query("SELECT COUNT(*) as count FROM images WHERE patient_id = {$patient_id}")->fetch_assoc()['count'];

// Get recent specimens
$specimens = $conn->query("SELECT specimen_id, specimen_number, specimen_type, collection_date, status 
                           FROM specimens 
                           WHERE patient_id = {$patient_id} 
                           ORDER BY collection_date DESC 
                           LIMIT 5");

require_once '../../includes/header.php';
//require_once '../../includes/navigation.php';
?>

<div class="container">
    <div class="content-wrapper">
        <!-- Page Header -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
            <div>
                <h1><?php echo htmlspecialchars($patient['first_name'] . ' ' . $patient['surname']); ?></h1>
                <p style="color: #718096; margin-top: 0.5rem;">
                    Patient ID: <?php echo $patient['patient_id']; ?>
                    <?php if (!empty($patient['ip_number'])): ?>
                        | IP: <?php echo htmlspecialchars($patient['ip_number']); ?>
                    <?php endif; ?>
                    <?php if (!empty($patient['op_number'])): ?>
                        | OP: <?php echo htmlspecialchars($patient['op_number']); ?>
                    <?php endif; ?>
                </p>
            </div>
            <div style="display: flex; gap: 0.5rem;">
                <a href="edit.php?id=<?php echo $patient_id; ?>" class="btn btn-primary">Edit Patient</a>
                <a href="list.php" class="btn btn-outline">Back to List</a>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-section" style="margin-bottom: 2rem;">
            <div class="stat-card">
                <h3><?php echo $patient['age']; ?></h3>
                <p>Age (Years)</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $specimen_count; ?></h3>
                <p>Specimens</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $image_count; ?></h3>
                <p>Images</p>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem;">
            <!-- Main Information -->
            <div>
                <!-- Personal Information -->
                <div class="card">
                    <h3 style="margin-bottom: 1.5rem; padding-bottom: 0.75rem; border-bottom: 2px solid #e2e8f0;">
                        Personal Information
                    </h3>
                    <table style="width: 100%;">
                        <tr style="border-bottom: 1px solid #e2e8f0;">
                            <td style="padding: 0.75rem; font-weight: 600; width: 35%;">First Name</td>
                            <td style="padding: 0.75rem;"><?php echo htmlspecialchars($patient['first_name']); ?></td>
                        </tr>
                        <tr style="border-bottom: 1px solid #e2e8f0;">
                            <td style="padding: 0.75rem; font-weight: 600;">Surname</td>
                            <td style="padding: 0.75rem;"><?php echo htmlspecialchars($patient['surname']); ?></td>
                        </tr>
                        <tr style="border-bottom: 1px solid #e2e8f0;">
                            <td style="padding: 0.75rem; font-weight: 600;">Date of Birth</td>
                            <td style="padding: 0.75rem;"><?php echo formatDate($patient['date_of_birth']); ?></td>
                        </tr>
                        <tr style="border-bottom: 1px solid #e2e8f0;">
                            <td style="padding: 0.75rem; font-weight: 600;">Age</td>
                            <td style="padding: 0.75rem;"><?php echo $patient['age']; ?> years (Calculated: <?php echo calculateAge($patient['date_of_birth']); ?> years)</td>
                        </tr>
                        <tr style="border-bottom: 1px solid #e2e8f0;">
                            <td style="padding: 0.75rem; font-weight: 600;">Sex</td>
                            <td style="padding: 0.75rem;"><?php echo ucfirst($patient['sex']); ?></td>
                        </tr>
                        <tr style="border-bottom: 1px solid #e2e8f0;">
                            <td style="padding: 0.75rem; font-weight: 600;">Tribe</td>
                            <td style="padding: 0.75rem;"><?php echo htmlspecialchars($patient['tribe']); ?></td>
                        </tr>
                        <tr>
                            <td style="padding: 0.75rem; font-weight: 600;">Race</td>
                            <td style="padding: 0.75rem;"><?php echo htmlspecialchars($patient['race']); ?></td>
                        </tr>
                    </table>
                </div>
<!-- FIND THIS SECTION IN pages/patients/view.php -->
<!-- AFTER the SEX information, ADD THIS: -->

<div class="info-item">
    <span class="info-label">HIV Status:</span>
    <span class="info-value">
        <?php 
        $hiv_status = $patient['hiv_status'] ?? 'unknown';
        $status_colors = [
            'positive' => '#e74c3c',
            'negative' => '#27ae60',
            'unknown' => '#95a5a6'
        ];
        $status_icons = [
            'positive' => '⚠️',
            'negative' => '✓',
            'unknown' => '?'
        ];
        $status_labels = [
            'positive' => 'Positive',
            'negative' => 'Negative',
            'unknown' => 'Unknown'
        ];
        ?>
        <span class="badge" style="background: <?php echo $status_colors[$hiv_status]; ?>; color: white; padding: 4px 12px; border-radius: 4px; font-size: 0.875rem;">
            <?php echo $status_icons[$hiv_status]; ?> <?php echo $status_labels[$hiv_status]; ?>
        </span>
    </span>
</div>
                <!-- Location Information -->
                <div class="card">
                    <h3 style="margin-bottom: 1.5rem; padding-bottom: 0.75rem; border-bottom: 2px solid #e2e8f0;">
                        Location Information
                    </h3>
                    <table style="width: 100%;">
                        <tr style="border-bottom: 1px solid #e2e8f0;">
                            <td style="padding: 0.75rem; font-weight: 600; width: 35%;">Village</td>
                            <td style="padding: 0.75rem;"><?php echo htmlspecialchars($patient['village']); ?></td>
                        </tr>
                        <tr style="border-bottom: 1px solid #e2e8f0;">
                            <td style="padding: 0.75rem; font-weight: 600;">Sub-County</td>
                            <td style="padding: 0.75rem;"><?php echo htmlspecialchars($patient['sub_county']); ?></td>
                        </tr>
                        <tr style="border-bottom: 1px solid #e2e8f0;">
                            <td style="padding: 0.75rem; font-weight: 600;">County</td>
                            <td style="padding: 0.75rem;"><?php echo htmlspecialchars($patient['county']); ?></td>
                        </tr>
                        <tr>
                            <td style="padding: 0.75rem; font-weight: 600;">District</td>
                            <td style="padding: 0.75rem;"><?php echo htmlspecialchars($patient['district']); ?></td>
                        </tr>
                    </table>
                </div>

                <!-- Contact Information -->
                <div class="card">
                    <h3 style="margin-bottom: 1.5rem; padding-bottom: 0.75rem; border-bottom: 2px solid #e2e8f0;">
                        Contact Information
                    </h3>
                    <table style="width: 100%;">
                        <tr style="border-bottom: 1px solid #e2e8f0;">
                            <td style="padding: 0.75rem; font-weight: 600; width: 35%;">Contact Number</td>
                            <td style="padding: 0.75rem;"><?php echo htmlspecialchars($patient['contact_number']); ?></td>
                        </tr>
                        <tr style="border-bottom: 1px solid #e2e8f0;">
                            <td style="padding: 0.75rem; font-weight: 600;">Next of Kin</td>
                            <td style="padding: 0.75rem;"><?php echo htmlspecialchars($patient['next_of_kin_name']); ?></td>
                        </tr>
                        <tr style="border-bottom: 1px solid #e2e8f0;">
                            <td style="padding: 0.75rem; font-weight: 600;">Relationship</td>
                            <td style="padding: 0.75rem;"><?php echo htmlspecialchars($patient['next_of_kin_relationship']); ?></td>
                        </tr>
                        <tr>
                            <td style="padding: 0.75rem; font-weight: 600;">Next of Kin Contact</td>
                            <td style="padding: 0.75rem;"><?php echo htmlspecialchars($patient['next_of_kin_contact_number']); ?></td>
                        </tr>
                    </table>
                </div>

                <!-- Recent Specimens -->
                <div class="card">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; padding-bottom: 0.75rem; border-bottom: 2px solid #e2e8f0;">
                        <h3 style="margin: 0;">Recent Specimens</h3>
                        <a href="../specimens/add.php?patient_id=<?php echo $patient_id; ?>" class="btn btn-sm btn-primary">+ Add Specimen</a>
                    </div>
                    
                    <?php if ($specimens && $specimens->num_rows > 0): ?>
                        <table style="width: 100%;">
                            <thead style="background: #f7fafc;">
                                <tr>
                                    <th style="padding: 0.75rem; text-align: left;">Specimen #</th>
                                    <th style="padding: 0.75rem; text-align: left;">Type</th>
                                    <th style="padding: 0.75rem; text-align: left;">Date</th>
                                    <th style="padding: 0.75rem; text-align: left;">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($spec = $specimens->fetch_assoc()): ?>
                                    <tr style="border-bottom: 1px solid #e2e8f0;">
                                        <td style="padding: 0.75rem;">
                                            <a href="../specimens/view.php?id=<?php echo $spec['specimen_id']; ?>">
                                                <?php echo htmlspecialchars($spec['specimen_number']); ?>
                                            </a>
                                        </td>
                                        <td style="padding: 0.75rem;"><?php echo ucfirst(str_replace('_', ' ', $spec['specimen_type'])); ?></td>
                                        <td style="padding: 0.75rem;"><?php echo formatDate($spec['collection_date']); ?></td>
                                        <td style="padding: 0.75rem;">
                                            <span class="badge badge-<?php echo $spec['status'] == 'completed' ? 'success' : 'info'; ?>">
                                                <?php echo ucfirst($spec['status']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p style="text-align: center; color: #718096; padding: 2rem;">
                            No specimens recorded yet
                        </p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Sidebar -->
            <div>
                <!-- Hospital Information -->
                <div class="card">
                    <h3 style="margin-bottom: 1.5rem; padding-bottom: 0.75rem; border-bottom: 2px solid #e2e8f0;">
                        Hospital Information
                    </h3>
                    <table style="width: 100%;">
                        <tr style="border-bottom: 1px solid #e2e8f0;">
                            <td style="padding: 0.75rem; font-weight: 600;">Hospital</td>
                            <td style="padding: 0.75rem; font-size: 0.9rem;"><?php echo htmlspecialchars($patient['hospital']); ?></td>
                        </tr>
                        <tr style="border-bottom: 1px solid #e2e8f0;">
                            <td style="padding: 0.75rem; font-weight: 600;">Unit</td>
                            <td style="padding: 0.75rem;"><?php echo htmlspecialchars($patient['unit']); ?></td>
                        </tr>
                        <tr style="border-bottom: 1px solid #e2e8f0;">
                            <td style="padding: 0.75rem; font-weight: 600;">Ward</td>
                            <td style="padding: 0.75rem;"><?php echo htmlspecialchars($patient['ward']); ?></td>
                        </tr>
                        <?php if (!empty($patient['ip_number'])): ?>
                        <tr style="border-bottom: 1px solid #e2e8f0;">
                            <td style="padding: 0.75rem; font-weight: 600;">IP Number</td>
                            <td style="padding: 0.75rem;"><?php echo htmlspecialchars($patient['ip_number']); ?></td>
                        </tr>
                        <?php endif; ?>
                        <?php if (!empty($patient['op_number'])): ?>
                        <tr>
                            <td style="padding: 0.75rem; font-weight: 600;">OP Number</td>
                            <td style="padding: 0.75rem;"><?php echo htmlspecialchars($patient['op_number']); ?></td>
                        </tr>
                        <?php endif; ?>
                    </table>
                </div>

                <!-- Quick Actions -->
                <div class="card">
                    <h3 style="margin-bottom: 1.5rem;">Quick Actions</h3>
                    <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                        <a href="../specimens/add.php?patient_id=<?php echo $patient_id; ?>" class="btn btn-success" style="width: 100%; text-align: center;">
                            + Add Specimen
                        </a>
                        <a href="edit.php?id=<?php echo $patient_id; ?>" class="btn btn-primary" style="width: 100%; text-align: center;">
                            Edit Patient
                        </a>
                        <a href="delete.php?id=<?php echo $patient_id; ?>" class="btn btn-danger" style="width: 100%; text-align: center;" data-confirm="Are you sure you want to delete this patient and all related records?">
                            Delete Patient
                        </a>
                    </div>
                </div>

                <!-- System Information -->
                <div class="card">
                    <h3 style="margin-bottom: 1.5rem;">System Information</h3>
                    <table style="width: 100%; font-size: 0.9rem;">
                        <tr style="border-bottom: 1px solid #e2e8f0;">
                            <td style="padding: 0.5rem; color: #718096;">Created</td>
                            <td style="padding: 0.5rem; text-align: right;"><?php echo formatDateTime($patient['created_at']); ?></td>
                        </tr>
                        <tr>
                            <td style="padding: 0.5rem; color: #718096;">Last Updated</td>
                            <td style="padding: 0.5rem; text-align: right;"><?php echo formatDateTime($patient['updated_at']); ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>