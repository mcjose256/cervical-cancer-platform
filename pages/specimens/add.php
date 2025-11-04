<?php
/**
 * Add New Specimen - FINAL VERSION
 * Auto-generated collection date & collected_by
 * No referring physician field
 * Fully dynamic lookups
 */

$pageTitle = "Add New Specimen";

require_once '../../config/database.php';
require_once '../../config/session.php';
require_once '../../includes/functions.php';

requireLogin();

$error = '';
$success = '';

$preselected_patient_id = intval(get('patient_id', 0));

$patients = $conn->query("SELECT patient_id, first_name, surname, ip_number, op_number FROM patients WHERE is_active = 1 ORDER BY first_name");

// Fetch dynamic lookups
$specimen_types = $conn->query("SELECT type_code, type_name FROM specimen_types WHERE is_active = 1 ORDER BY display_order");
$collection_sites = $conn->query("SELECT site_code, site_name FROM collection_sites WHERE is_active = 1 ORDER BY display_order");
$priority_levels = $conn->query("SELECT priority_code, priority_name, color_code FROM priority_levels WHERE is_active = 1 ORDER BY display_order");

// Auto-generate values
$current_timestamp = date('Y-m-d\TH:i');
$auto_collected_by = getCurrentUserName();

// Process form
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
    $status = 'received';
    
    if (empty($patient_id)) {
        $error = 'Please select a patient';
    } elseif (empty($specimen_type)) {
        $error = 'Specimen type is required';
    } elseif (empty($collection_date)) {
        $error = 'Collection date is required';
    } elseif (empty($collection_site)) {
        $error = 'Collection site is required';
    } elseif (empty($collected_by)) {
        $error = 'Collected by field is required';
    } elseif (empty($clinical_history)) {
        $error = 'Clinical history is required';
    } elseif (strlen($clinical_history) < 10) {
        $error = 'Clinical history must be at least 10 characters';
    } else {
        $specimen_number = generateSpecimenNumber($conn);
        
        // NOTE: referring_physician set to NULL (field removed from form)
        $stmt = $conn->prepare("INSERT INTO specimens (patient_id, specimen_number, specimen_type, collection_date, collection_site, collected_by, referring_physician, clinical_history, macroscopic_description, processing_notes, priority, status, created_by) VALUES (?, ?, ?, ?, ?, ?, NULL, ?, ?, ?, ?, ?, ?)");
        
        $created_by = getCurrentUserId();
        
        $stmt->bind_param("issssssssssi",
            $patient_id, $specimen_number, $specimen_type, $collection_date,
            $collection_site, $collected_by, $clinical_history,
            $macroscopic_description, $processing_notes, $priority, $status, $created_by
        );
        
        if ($stmt->execute()) {
            $specimen_id = $conn->insert_id;
            
            logActivity($conn, 'create_specimen', 'specimen', $specimen_id, null, [
                'specimen_number' => $specimen_number,
                'patient_id' => $patient_id,
                'specimen_type' => $specimen_type
            ]);
            
            $success = "Specimen added successfully! Specimen Number: {$specimen_number}";
            header("refresh:2;url=view.php?id={$specimen_id}");
        } else {
            $error = "Error adding specimen: " . $conn->error;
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
            <h2>Add New Specimen</h2>
            <p>Record specimen collection from patient</p>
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
                                    <?php echo ($preselected_patient_id == $patient['patient_id']) ? 'selected' : ''; ?>>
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
                    <span class="help-text">Select the patient for this specimen</span>
                </div>
            </div>
            
            <!-- Specimen Details -->
            <div class="form-section">
                <h3 class="form-section-title">Specimen Details</h3>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Specimen Type <span class="required">*</span></label>
                        <select name="specimen_type" class="form-control" required>
                            <option value="">Select Type</option>
                            <?php if ($specimen_types && $specimen_types->num_rows > 0): ?>
                                <?php while ($type = $specimen_types->fetch_assoc()): ?>
                                    <option value="<?php echo htmlspecialchars($type['type_code']); ?>">
                                        <?php echo htmlspecialchars($type['type_name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Collection Site <span class="required">*</span></label>
                        <select name="collection_site" class="form-control" required>
                            <option value="">Select Site</option>
                            <?php if ($collection_sites && $collection_sites->num_rows > 0): ?>
                                <?php while ($site = $collection_sites->fetch_assoc()): ?>
                                    <option value="<?php echo htmlspecialchars($site['site_code']); ?>">
                                        <?php echo htmlspecialchars($site['site_name']); ?>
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
                               value="<?php echo $current_timestamp; ?>"
                               readonly required>
                        <span class="help-text auto-field-label">
                            <i class="fas fa-lock"></i> Auto-generated - Current timestamp
                        </span>
                    </div>
                    
                    <div class="form-group">
                        <label>Priority <span class="required">*</span></label>
                        <select name="priority" class="form-control" required id="prioritySelect">
                            <option value="">Select Priority</option>
                            <?php if ($priority_levels && $priority_levels->num_rows > 0): ?>
                                <?php while ($priority = $priority_levels->fetch_assoc()): ?>
                                    <option value="<?php echo htmlspecialchars($priority['priority_code']); ?>"
                                            data-color="<?php echo htmlspecialchars($priority['color_code'] ?? ''); ?>"
                                            <?php echo ($priority['priority_code'] == 'routine') ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($priority['priority_name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            <?php endif; ?>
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
                           value="<?php echo htmlspecialchars($auto_collected_by); ?>"
                           readonly required>
                    <span class="help-text auto-field-label">
                        <i class="fas fa-lock"></i> Auto-filled - Currently logged-in user
                    </span>
                </div>
                
                <div class="form-group">
                    <label>Clinical History <span class="required">*</span></label>
                    <textarea name="clinical_history" 
                              class="form-control" 
                              required rows="4"
                              placeholder="Enter relevant clinical history, symptoms, previous procedures, etc."><?php echo htmlspecialchars(post('clinical_history')); ?></textarea>
                    <span class="help-text">Minimum 10 characters</span>
                </div>
                
                <div class="form-group">
                    <label>Macroscopic Description</label>
                    <textarea name="macroscopic_description" 
                              class="form-control" rows="3"
                              placeholder="Describe gross appearance of specimen"><?php echo htmlspecialchars(post('macroscopic_description')); ?></textarea>
                    <span class="help-text">Optional: Gross examination notes</span>
                </div>
                
                <div class="form-group">
                    <label>Processing Notes</label>
                    <textarea name="processing_notes" 
                              class="form-control" rows="3"
                              placeholder="Any special processing instructions or notes"><?php echo htmlspecialchars(post('processing_notes')); ?></textarea>
                    <span class="help-text">Optional: Laboratory processing notes</span>
                </div>
            </div>
            
            <!-- Form Actions -->
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Add Specimen
                </button>
                <button type="reset" class="btn btn-secondary">
                    <i class="fas fa-redo"></i> Reset Form
                </button>
                <a href="list.php" class="btn btn-outline">
                    <i class="fas fa-times"></i> Cancel
                </a>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Priority color indicator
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
    
    // Update collection date every second
    const collectionDateField = document.querySelector('input[name="collection_date"]');
    if (collectionDateField) {
        setInterval(function() {
            const now = new Date();
            const year = now.getFullYear();
            const month = String(now.getMonth() + 1).padStart(2, '0');
            const day = String(now.getDate()).padStart(2, '0');
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            collectionDateField.value = `${year}-${month}-${day}T${hours}:${minutes}`;
        }, 1000);
    }
});
</script>

<?php require_once '../../includes/footer.php'; ?>