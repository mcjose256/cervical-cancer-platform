<?php
/**
 * Specimen List
 * Display all specimens with search and filter options
 */

$pageTitle = "Specimen List";

require_once '../../config/database.php';
require_once '../../config/session.php';
require_once '../../includes/functions.php';

// Require login
requireLogin();

// Get search and filter parameters
$search = get('search', '');
$status_filter = get('status', '');
$priority_filter = get('priority', '');

// Build query
$query = "SELECT s.*, p.first_name, p.surname, p.ip_number, p.op_number 
          FROM specimens s
          LEFT JOIN patients p ON s.patient_id = p.patient_id
          WHERE 1=1";

// Add search filter
if (!empty($search)) {
    $search = sanitize($search);
    $query .= " AND (s.specimen_number LIKE '%{$search}%' 
                 OR p.first_name LIKE '%{$search}%' 
                 OR p.surname LIKE '%{$search}%'
                 OR s.referring_physician LIKE '%{$search}%')";
}

// Add status filter
if (!empty($status_filter)) {
    $status_filter = sanitize($status_filter);
    $query .= " AND s.status = '{$status_filter}'";
}

// Add priority filter
if (!empty($priority_filter)) {
    $priority_filter = sanitize($priority_filter);
    $query .= " AND s.priority = '{$priority_filter}'";
}

$query .= " ORDER BY s.specimen_id DESC";

$result = $conn->query($query);

require_once '../../includes/header.php';
//require_once '../../includes/navigation.php';
?>

<div class="container">
    <div class="content-wrapper">
        <!-- Page Header -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
            <div>
                <h1>Specimen List</h1>
                <p style="color: #718096; margin-top: 0.5rem;">
                    Manage specimen records and tracking
                </p>
            </div>
            <a href="add.php" class="btn btn-primary">+ Add New Specimen</a>
        </div>
<!-- Show success/error messages -->
<?php if (isset($_SESSION['success_message'])): ?>
    <?php echo showSuccess($_SESSION['success_message']); ?>
    <?php unset($_SESSION['success_message']); ?>
<?php endif; ?>

<?php if (isset($_SESSION['error_message'])): ?>
    <?php echo showError($_SESSION['error_message']); ?>
    <?php unset($_SESSION['error_message']); ?>
<?php endif; ?>
        <!-- Search and Filters -->
        <div class="card" style="margin-bottom: 1.5rem;">
            <form method="GET" action="">
                <div style="display: grid; grid-template-columns: 2fr 1fr 1fr auto; gap: 1rem; align-items: end;">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label>Search</label>
                        <input 
                            type="text" 
                            name="search" 
                            class="form-control" 
                            placeholder="Search by specimen #, patient name, or physician..."
                            value="<?php echo htmlspecialchars($search); ?>"
                        >
                    </div>
                    
                    <div class="form-group" style="margin-bottom: 0;">
                        <label>Status</label>
                        <select name="status" class="form-control">
                            <option value="">All Statuses</option>
                            <option value="received" <?php echo $status_filter == 'received' ? 'selected' : ''; ?>>Received</option>
                            <option value="processing" <?php echo $status_filter == 'processing' ? 'selected' : ''; ?>>Processing</option>
                            <option value="staining" <?php echo $status_filter == 'staining' ? 'selected' : ''; ?>>Staining</option>
                            <option value="ready_for_analysis" <?php echo $status_filter == 'ready_for_analysis' ? 'selected' : ''; ?>>Ready for Analysis</option>
                            <option value="analyzed" <?php echo $status_filter == 'analyzed' ? 'selected' : ''; ?>>Analyzed</option>
                            <option value="reviewed" <?php echo $status_filter == 'reviewed' ? 'selected' : ''; ?>>Reviewed</option>
                            <option value="reported" <?php echo $status_filter == 'reported' ? 'selected' : ''; ?>>Reported</option>
                            <option value="completed" <?php echo $status_filter == 'completed' ? 'selected' : ''; ?>>Completed</option>
                        </select>
                    </div>
                    
                    <div class="form-group" style="margin-bottom: 0;">
                        <label>Priority</label>
                        <select name="priority" class="form-control">
                            <option value="">All Priorities</option>
                            <option value="routine" <?php echo $priority_filter == 'routine' ? 'selected' : ''; ?>>Routine</option>
                            <option value="urgent" <?php echo $priority_filter == 'urgent' ? 'selected' : ''; ?>>Urgent</option>
                            <option value="stat" <?php echo $priority_filter == 'stat' ? 'selected' : ''; ?>>STAT</option>
                        </select>
                    </div>
                    
                    <div style="display: flex; gap: 0.5rem;">
                        <button type="submit" class="btn btn-primary">Filter</button>
                        <?php if (!empty($search) || !empty($status_filter) || !empty($priority_filter)): ?>
                            <a href="list.php" class="btn btn-secondary">Clear</a>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
        </div>

        <!-- Specimens Table -->
        <div class="table-responsive">
            <table data-sortable>
                <thead>
                    <tr>
                        <th data-sort>Specimen #</th>
                        <th data-sort>Patient Name</th>
                        <th data-sort>Type</th>
                        <th data-sort>Collection Date</th>
                        <th data-sort>Site</th>
                        <th data-sort>Priority</th>
                        <th data-sort>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result && $result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($row['specimen_number']); ?></strong>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($row['first_name'] . ' ' . $row['surname']); ?>
                                    <?php if (!empty($row['ip_number'])): ?>
                                        <br><small class="badge badge-info">IP: <?php echo htmlspecialchars($row['ip_number']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo ucfirst(str_replace('_', ' ', $row['specimen_type'])); ?></td>
                                <td><?php echo formatDateTime($row['collection_date']); ?></td>
                                <td><?php echo ucfirst(str_replace('_', ' ', $row['collection_site'])); ?></td>
                                <td>
                                    <?php
                                    $priority_class = 'secondary';
                                    if ($row['priority'] == 'urgent') $priority_class = 'warning';
                                    if ($row['priority'] == 'stat') $priority_class = 'danger';
                                    ?>
                                    <span class="badge badge-<?php echo $priority_class; ?>">
                                        <?php echo strtoupper($row['priority']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php
                                    $status_class = 'secondary';
                                    if (in_array($row['status'], ['processing', 'staining'])) $status_class = 'info';
                                    if (in_array($row['status'], ['ready_for_analysis', 'analyzed'])) $status_class = 'warning';
                                    if (in_array($row['status'], ['reviewed', 'reported', 'completed'])) $status_class = 'success';
                                    ?>
                                    <span class="badge badge-<?php echo $status_class; ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $row['status'])); ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 0.5rem;">
                                        <a href="view.php?id=<?php echo $row['specimen_id']; ?>" 
                                           class="btn btn-sm btn-primary">
                                            View
                                        </a>
                                        <a href="edit.php?id=<?php echo $row['specimen_id']; ?>" 
                                           class="btn btn-sm btn-secondary">
                                            Edit
                                        </a>
                                        <a href="delete.php?id=<?php echo $row['specimen_id']; ?>" 
                                           class="btn btn-sm btn-danger"
                                           data-confirm="Are you sure you want to delete this specimen?">
                                            Delete
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 3rem; color: #718096;">
                                <div>
                                    <strong>No specimens found</strong>
                                    <p style="margin-top: 0.5rem;">
                                        <?php if (!empty($search) || !empty($status_filter) || !empty($priority_filter)): ?>
                                            No results match your filters
                                        <?php else: ?>
                                            Start by adding your first specimen
                                        <?php endif; ?>
                                    </p>
                                    <?php if (empty($search) && empty($status_filter) && empty($priority_filter)): ?>
                                        <a href="add.php" class="btn btn-primary" style="margin-top: 1rem;">Add First Specimen</a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Summary -->
        <?php if ($result && $result->num_rows > 0): ?>
            <div style="margin-top: 1.5rem; padding: 1rem; background: white; border-radius: 8px; text-align: center; color: #718096;">
                Showing <strong><?php echo $result->num_rows; ?></strong> specimen(s)
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?><?php
/**
 * Edit Specimen - FINAL VERSION
 * Collection date & collected_by are READ-ONLY
 * No referring physician field
 * Fully dynamic lookups
 */

$pageTitle = "Edit Specimen";

require_once '../../config/database.php';
require_once '../../config/session.php';
require_once '../../includes/functions.php';

requireLogin();

$specimen_id = intval(get('id'));

if (empty($specimen_id)) {
    redirect('list.php');
}

$stmt = $conn->prepare("SELECT * FROM specimens WHERE specimen_id = ?");
$stmt->bind_param("i", $specimen_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    redirect('list.php');
}

$specimen = $result->fetch_assoc();
$stmt->close();

$patients = $conn->query("SELECT patient_id, first_name, surname, ip_number, op_number FROM patients WHERE is_active = 1 ORDER BY first_name");

// Fetch dynamic lookups
$specimen_types = $conn->query("SELECT type_code, type_name FROM specimen_types WHERE is_active = 1 ORDER BY display_order");
$collection_sites = $conn->query("SELECT site_code, site_name FROM collection_sites WHERE is_active = 1 ORDER BY display_order");
$priority_levels = $conn->query("SELECT priority_code, priority_name, color_code FROM priority_levels WHERE is_active = 1 ORDER BY display_order");

// Status options
$status_options = [
    'received' => 'Received',
    'processing' => 'Processing',
    'staining' => 'Staining',
    'ready_for_analysis' => 'Ready for Analysis',
    'analyzed' => 'Analyzed',
    'reviewed' => 'Reviewed',
    'reported' => 'Reported',
    'completed' => 'Completed',
    'rejected' => 'Rejected'
];

$error = '';
$success = '';

if (isPost()) {
    $patient_id = intval(post('patient_id'));
    $specimen_type = post('specimen_type');
    $collection_date = post('collection_date');
    $collection_site = post('collection_site');
    $collected_by = post('collected_by');
    $clinical_history = sanitize(post('clinical_history'));
    $macroscopic_description = sanitize(post('macroscopic_description'));
    $processing_notes = sanitize(post('processing_notes'));
    $priority = post('priority');
    $status = post('status');
    
    if (empty($patient_id)) {
        $error = 'Please select a patient';
    } elseif (empty($specimen_type)) {
        $error = 'Specimen type is required';
    } elseif (empty($clinical_history)) {
        $error = 'Clinical history is required';
    } elseif (strlen($clinical_history) < 10) {
        $error = 'Clinical history must be at least 10 characters';
    } else {
        $old_values = $specimen;
        
        // NOTE: referring_physician not updated (field removed from form)
        $stmt = $conn->prepare("UPDATE specimens SET 
            patient_id = ?, specimen_type = ?, collection_date = ?, collection_site = ?,
            collected_by = ?, clinical_history = ?,
            macroscopic_description = ?, processing_notes = ?, priority = ?, status = ?
            WHERE specimen_id = ?");
        
        $stmt->bind_param("isssssssssi",
            $patient_id, $specimen_type, $collection_date, $collection_site,
            $collected_by, $clinical_history,
            $macroscopic_description, $processing_notes, $priority, $status,
            $specimen_id
        );
        
        if ($stmt->execute()) {
            logActivity($conn, 'update_specimen', 'specimen', $specimen_id, $old_values, [
                'specimen_number' => $specimen['specimen_number'],
                'status' => $status
            ]);
            
            $success = "Specimen updated successfully!";
            
            $specimen = array_merge($specimen, [
                'patient_id' => $patient_id,
                'specimen_type' => $specimen_type,
                'collection_date' => $collection_date,
                'collection_site' => $collection_site,
                'collected_by' => $collected_by,
                'clinical_history' => $clinical_history,
                'macroscopic_description' => $macroscopic_description,
                'processing_notes' => $processing_notes,
                'priority' => $priority,
                'status' => $status
            ]);
            
            header("refresh:2;url=view.php?id={$specimen_id}");
        } else {
            $error = "Error updating specimen: " . $conn->error;
        }
        
        $stmt->close();
    }
}

require_once '../../includes/header.php';
?>

<style>
.auto-field {
    background-color: #f7fafc;
    cursor: not-allowed;
}
.auto-field-label {
    color: #718096;
    font-size: 0.85rem;
    font-style: italic;
}
</style>

<div class="container">
    <div class="form-container" style="max-width: 900px;">
        <div class="form-header">
            <h2>Edit Specimen</h2>
            <p>Update specimen information for <?php echo htmlspecialchars($specimen['specimen_number']); ?></p>
        </div>
        
        <?php if (!empty($error)): ?>
            <?php echo showError($error); ?>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
            <?php echo showSuccess($success); ?>
        <?php endif; ?>
        
        <form method="POST" action="">
            <!-- Patient Selection -->
            <div class="form-section">
                <h3 class="form-section-title">Patient Information</h3>
                
                <div class="form-group">
                    <label>Select Patient <span class="required">*</span></label>
                    <select name="patient_id" class="form-control" required>
                        <option value="">-- Select Patient --</option>
                        <?php if ($patients && $patients->num_rows > 0): ?>
                            <?php while ($patient = $patients->fetch_assoc()): ?>
                                <option value="<?php echo $patient['patient_id']; ?>" 
                                    <?php echo ($specimen['patient_id'] == $patient['patient_id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($patient['first_name'] . ' ' . $patient['surname']); ?>
                                    <?php if (!empty($patient['ip_number'])): ?>
                                        (IP: <?php echo htmlspecialchars($patient['ip_number']); ?>)
                                    <?php elseif (!empty($patient['op_number'])): ?>
                                        (OP: <?php echo htmlspecialchars($patient['op_number']); ?>)
                                    <?php endif; ?>
                                </option>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </select>
                </div>
            </div>
            
            <!-- Specimen Details -->
            <div class="form-section">
                <h3 class="form-section-title">Specimen Details</h3>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Specimen Number</label>
                        <input type="text" 
                               class="form-control auto-field" 
                               value="<?php echo htmlspecialchars($specimen['specimen_number']); ?>" 
                               disabled>
                        <span class="help-text auto-field-label">
                            <i class="fas fa-lock"></i> Auto-generated - Cannot be changed
                        </span>
                    </div>
                    
                    <div class="form-group">
                        <label>Specimen Type <span class="required">*</span></label>
                        <select name="specimen_type" class="form-control" required>
                            <option value="">Select Type</option>
                            <?php if ($specimen_types && $specimen_types->num_rows > 0): ?>
                                <?php while ($type = $specimen_types->fetch_assoc()): ?>
                                    <option value="<?php echo htmlspecialchars($type['type_code']); ?>"
                                            <?php echo ($specimen['specimen_type'] == $type['type_code']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($type['type_name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Collection Date & Time <span class="required">*</span></label>
                        <input type="datetime-local" 
                               name="collection_date" 
                               class="form-control auto-field" 
                               value="<?php echo date('Y-m-d\TH:i', strtotime($specimen['collection_date'])); ?>"
                               readonly required>
                        <span class="help-text auto-field-label">
                            <i class="fas fa-lock"></i> Original collection timestamp - Cannot be changed
                        </span>
                    </div>
                    
                    <div class="form-group">
                        <label>Collection Site <span class="required">*</span></label>
                        <select name="collection_site" class="form-control" required>
                            <option value="">Select Site</option>
                            <?php if ($collection_sites && $collection_sites->num_rows > 0): ?>
                                <?php while ($site = $collection_sites->fetch_assoc()): ?>
                                    <option value="<?php echo htmlspecialchars($site['site_code']); ?>"
                                            <?php echo ($specimen['collection_site'] == $site['site_code']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($site['site_name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Priority <span class="required">*</span></label>
                        <select name="priority" class="form-control" required id="prioritySelect">
                            <option value="">Select Priority</option>
                            <?php 
                            $priority_levels_result = $conn->query("SELECT priority_code, priority_name, color_code FROM priority_levels WHERE is_active = 1 ORDER BY display_order");
                            if ($priority_levels_result && $priority_levels_result->num_rows > 0): 
                            ?>
                                <?php while ($priority = $priority_levels_result->fetch_assoc()): ?>
                                    <option value="<?php echo htmlspecialchars($priority['priority_code']); ?>"
                                            data-color="<?php echo htmlspecialchars($priority['color_code'] ?? ''); ?>"
                                            <?php echo ($specimen['priority'] == $priority['priority_code']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($priority['priority_name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Status <span class="required">*</span></label>
                        <select name="status" class="form-control" required>
                            <?php foreach ($status_options as $status_code => $status_name): ?>
                                <option value="<?php echo $status_code; ?>"
                                        <?php echo ($specimen['status'] == $status_code) ? 'selected' : ''; ?>>
                                    <?php echo $status_name; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
            
            <!-- Collection Information -->
            <div class="form-section">
                <h3 class="form-section-title">Collection Information</h3>
                
                <div class="form-group">
                    <label>Collected By <span class="required">*</span></label>
                    <input type="text" 
                           name="collected_by" 
                           class="form-control auto-field" 
                           value="<?php echo htmlspecialchars($specimen['collected_by']); ?>"
                           readonly required>
                    <span class="help-text auto-field-label">
                        <i class="fas fa-lock"></i> Original collector - Cannot be changed
                    </span>
                </div>
                
                <div class="form-group">
                    <label>Clinical History <span class="required">*</span></label>
                    <textarea name="clinical_history" 
                              class="form-control" 
                              required rows="4"><?php echo htmlspecialchars($specimen['clinical_history']); ?></textarea>
                    <span class="help-text">Minimum 10 characters</span>
                </div>
                
                <div class="form-group">
                    <label>Macroscopic Description</label>
                    <textarea name="macroscopic_description" 
                              class="form-control" 
                              rows="3"><?php echo htmlspecialchars($specimen['macroscopic_description']); ?></textarea>
                    <span class="help-text">Optional: Gross examination notes</span>
                </div>
                
                <div class="form-group">
                    <label>Processing Notes</label>
                    <textarea name="processing_notes" 
                              class="form-control" 
                              rows="3"><?php echo htmlspecialchars($specimen['processing_notes']); ?></textarea>
                    <span class="help-text">Optional: Laboratory processing notes</span>
                </div>
            </div>
            
            <!-- Form Actions -->
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Update Specimen
                </button>
                <a href="view.php?id=<?php echo $specimen_id; ?>" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Cancel
                </a>
                <a href="list.php" class="btn btn-outline">
                    <i class="fas fa-list"></i> Back to List
                </a>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const prioritySelect = document.getElementById('prioritySelect');
    if (prioritySelect) {
        function updatePriorityStyle() {
            const selectedOption = prioritySelect.options[prioritySelect.selectedIndex];
            const color = selectedOption.getAttribute('data-color');
            if (color && color !== '') {
                prioritySelect.style.borderLeftColor = color;
                prioritySelect.style.borderLeftWidth = '4px';
                prioritySelect.style.borderLeftStyle = 'solid';
            } else {
                prioritySelect.style.borderLeft = '';
            }
        }
        updatePriorityStyle();
        prioritySelect.addEventListener('change', updatePriorityStyle);
    }
});
</script>

<?php require_once '../../includes/footer.php'; ?>