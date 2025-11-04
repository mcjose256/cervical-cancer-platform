<?php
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