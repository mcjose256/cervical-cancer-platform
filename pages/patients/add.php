<?php
/**
 * Add New Patient
 * Patient registration form for cervical cancer platform (female patients only)
 * Auto-generated patient number and calculated age
 */

$pageTitle = "Add New Patient";

require_once '../../config/database.php';
require_once '../../config/session.php';
require_once '../../includes/functions.php';

// Require login to access this page
requireLogin();

// Initialize variables
$error = '';
$success = '';

// Process form submission
if (isPost()) {
    // Get form data
    $first_name = sanitize(post('first_name'));
    $surname = sanitize(post('surname'));
    $date_of_birth = post('date_of_birth');
    $sex = post('sex');
    $village = sanitize(post('village')) ?: '-'; // Default for NOT NULL
    $sub_county = sanitize(post('sub_county')) ?: '-'; // Default for NOT NULL
    $county = sanitize(post('county')) ?: '-'; // Default for NOT NULL
    $district = sanitize(post('district'));
    $contact_number = sanitize(post('contact_number')) ?: '-'; // Default for NOT NULL
    $next_of_kin_name = sanitize(post('next_of_kin_name')) ?: '-'; // Default for NOT NULL
    $next_of_kin_relationship = sanitize(post('next_of_kin_relationship')) ?: '-'; // Default for NOT NULL
    $next_of_kin_contact_number = sanitize(post('next_of_kin_contact_number')) ?: '-'; // Default for NOT NULL
    $tribe = sanitize(post('tribe')) ?: '-'; // Default for NOT NULL
    $race = sanitize(post('race')) ?: '-'; // Default for NOT NULL
    $hospital = sanitize(post('hospital'));
    $unit = sanitize(post('unit')) ?: '-'; // Default for NOT NULL
    $ward = sanitize(post('ward')) ?: '-'; // Default for NOT NULL
    $ip_number = sanitize(post('ip_number')); // Nullable
    $op_number = sanitize(post('op_number')); // Nullable
    $ip_number = sanitize(post('ip_number')); // Nullable
$op_number = sanitize(post('op_number')); // Nullable
$hiv_status = sanitize(post('hiv_status')); // ADD THIS LINE!

    // Calculate age from date of birth
    $age = 0;
    if (!empty($date_of_birth)) {
        $dob = new DateTime($date_of_birth);
        $today = new DateTime();
        $age = $today->diff($dob)->y; // Calculate age in years
    }

    // Validate required fields
    if (empty($first_name)) {
        $error = 'First name is required';
    } elseif (empty($surname)) {
        $error = 'Surname is required';
    } elseif (empty($date_of_birth)) {
        $error = 'Date of birth is required';
    } elseif ($age < 0 || $age > 120) {
        $error = 'Invalid date of birth. Age must be between 0 and 120 years';
    } elseif ($sex !== 'female') {
        $error = 'Sex must be female';
    } elseif (empty($district)) {
        $error = 'District is required';
    } elseif (empty($hospital)) {
        $error = 'Hospital is required';
    } else {
        // Validate phone numbers only if provided and not '-'
        if ($contact_number !== '-' && !isValidPhone($contact_number)) {
            $error = 'Invalid contact number format. Use +256XXXXXXXXX or 0XXXXXXXXX';
        } elseif ($next_of_kin_contact_number !== '-' && !isValidPhone($next_of_kin_contact_number)) {
            $error = 'Invalid next of kin contact number format';
        } else {
            // Auto-generate patient number
            $result = $conn->query("SELECT MAX(patient_id) as max_id FROM patients");
            $row = $result->fetch_assoc();
            $next_id = ($row['max_id'] ?? 0) + 1;

            $patient_number = 'PAT-' . str_pad($next_id, 6, '0', STR_PAD_LEFT);

            // Check if patient_number already exists
            $check = $conn->prepare("SELECT patient_id FROM patients WHERE patient_number = ?");
            $check->bind_param("s", $patient_number);
            $check->execute();
            if ($check->get_result()->num_rows > 0) {
                $patient_number = 'PAT-' . date('YmdHis') . '-' . $next_id;
            }
            $check->close();

            // Insert into database
            $stmt = $conn->prepare("INSERT INTO patients (
        patient_number, first_name, surname, age, date_of_birth, sex, hiv_status,
        village, sub_county, county, district, contact_number,
        next_of_kin_name, next_of_kin_relationship, next_of_kin_contact_number,
        tribe, race, hospital, unit, ward, ip_number, op_number, created_by
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $created_by = getCurrentUserId();

            // Type mapping: patient_number(s), first_name(s), surname(s), age(i), date_of_birth(s), sex(s), village(s), sub_county(s), county(s), district(s), contact_number(s), next_of_kin_name(s), next_of_kin_relationship(s), next_of_kin_contact_number(s), tribe(s), race(s), hospital(s), unit(s), ward(s), ip_number(s), op_number(s), created_by(i)
           $stmt->bind_param("ssssisssssssssssssssssi",
    $patient_number, $first_name, $surname, $age, $date_of_birth, $sex, $hiv_status,
    $village, $sub_county, $county, $district, $contact_number,
    $next_of_kin_name, $next_of_kin_relationship, $next_of_kin_contact_number,
    $tribe, $race, $hospital, $unit, $ward, $ip_number, $op_number, $created_by
    //                         
);

            if ($stmt->execute()) {
                $patient_id = $conn->insert_id;

                // Log activity
                logActivity($conn, 'create_patient', 'patient', $patient_id, null, [
                    'patient_number' => $patient_number,
                    'first_name' => $first_name,
                    'surname' => $surname,
                    'hospital' => $hospital
                ]);

                $success = "Patient added successfully!<br><strong>Patient Number: {$patient_number}</strong><br>Patient ID: {$patient_id}";

                // Redirect to patient list after 3 seconds
                header("refresh:3;url=list.php");
            } else {
                $error = "Error adding patient: " . $conn->error;
            }

            $stmt->close();
        }
    }
}

require_once '../../includes/header.php';
?>

<div class="container">
    <div class="form-container" style="max-width: 900px;">
        <div class="form-header">
            <h2>Add New Patient</h2>
            <p>Register a new patient in the cervical cancer platform. A unique patient number will be generated automatically.</p>
        </div>

        <?php if (!empty($error)): ?>
            <?php echo showError($error); ?>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <?php echo showSuccess($success); ?>
        <?php endif; ?>

        <form method="POST" action="" data-validate>
            <!-- Personal Information Section -->
            <div class="form-section">
                <h3 class="form-section-title">Personal Information</h3>

                <div class="form-row">
                    <div class="form-group">
                        <label>First Name <span class="required">*</span></label>
                        <input type="text" name="first_name" class="form-control" required
                               value="<?php echo htmlspecialchars(post('first_name')); ?>">
                    </div>

                    <div class="form-group">
                        <label>Surname <span class="required">*</span></label>
                        <input type="text" name="surname" class="form-control" required
                               value="<?php echo htmlspecialchars(post('surname')); ?>">
                    </div>
                </div>

                <div class="form-row three-col">
                    <div class="form-group">
                        <label>Date of Birth <span class="required">*</span></label>
                        <input type="date" name="date_of_birth" class="form-control" required
                               value="<?php echo htmlspecialchars(post('date_of_birth')); ?>"
                               max="<?php echo date('Y-m-d'); ?>" id="date_of_birth">
                    </div>

                    <div class="form-group">
                        <label>Age <span class="required">*</span></label>
                        <input type="number" name="age" class="form-control" readonly
                               value="<?php echo htmlspecialchars(post('age')); ?>" id="age">
                    </div>

                    <div class="form-group">
                        <label>Sex <span class="required">*</span></label>
                        <select name="sex" class="form-control" required>
                            <option value="">Select Sex</option>
                            <option value="female" <?php echo post('sex') == 'female' ? 'selected' : ''; ?>>Female</option>
                        </select>
                    </div>

                    <div class="form-group">
    <label>HIV Status <span class="required">*</span></label>
    <select name="hiv_status" class="form-control" required>
        <option value="">-- Select HIV Status --</option>
        <option value="unknown" selected>Unknown</option>
        <option value="negative">Negative</option>
        <option value="positive">Positive</option>
    </select>
    <span class="help-text">Patient's HIV test result status</span>
</div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Tribe</label>
                        <input type="text" name="tribe" class="form-control"
                               value="<?php echo htmlspecialchars(post('tribe')); ?>">
                    </div>

                    <div class="form-group">
                        <label>Race</label>
                        <input type="text" name="race" class="form-control"
                               value="<?php echo htmlspecialchars(post('race', 'African')); ?>">
                    </div>
                </div>
            </div>

            <!-- Location Section -->
            <div class="form-section">
                <h3 class="form-section-title">Location Information</h3>

                <div class="form-row">
                    <div class="form-group">
                        <label>Village</label>
                        <input type="text" name="village" class="form-control"
                               value="<?php echo htmlspecialchars(post('village')); ?>">
                    </div>

                    <div class="form-group">
                        <label>Sub-County</label>
                        <input type="text" name="sub_county" class="form-control"
                               value="<?php echo htmlspecialchars(post('sub_county')); ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>County</label>
                        <input type="text" name="county" class="form-control"
                               value="<?php echo htmlspecialchars(post('county')); ?>">
                    </div>

                    <div class="form-group">
                        <label>District <span class="required">*</span></label>
                        <input type="text" name="district" class="form-control" required
                               value="<?php echo htmlspecialchars(post('district', 'Mbarara')); ?>">
                    </div>
                </div>
            </div>

            <!-- Contact Information Section -->
            <div class="form-section">
                <h3 class="form-section-title">Contact Information</h3>

                <div class="form-group">
                    <label>Contact Number</label>
                    <input type="tel" name="contact_number" class="form-control"
                           placeholder="+256700123456 or 0700123456"
                           value="<?php echo htmlspecialchars(post('contact_number')); ?>">
                    <span class="help-text">Format: +256XXXXXXXXX or 0XXXXXXXXX (Optional)</span>
                </div>

                <div class="form-row three-col">
                    <div class="form-group">
                        <label>Next of Kin Name</label>
                        <input type="text" name="next_of_kin_name" class="form-control"
                               value="<?php echo htmlspecialchars(post('next_of_kin_name')); ?>">
                    </div>

                    <div class="form-group">
                        <label>Relationship</label>
                        <input type="text" name="next_of_kin_relationship" class="form-control"
                               placeholder="e.g., spouse, parent"
                               value="<?php echo htmlspecialchars(post('next_of_kin_relationship')); ?>">
                    </div>

                    <div class="form-group">
                        <label>Next of Kin Contact</label>
                        <input type="tel" name="next_of_kin_contact_number" class="form-control"
                               placeholder="+256700123456"
                               value="<?php echo htmlspecialchars(post('next_of_kin_contact_number')); ?>">
                    </div>
                </div>
            </div>

            <!-- Hospital Information Section -->
            <div class="form-section">
                <h3 class="form-section-title">Hospital Information</h3>

                <div class="form-group">
                    <label>Hospital <span class="required">*</span></label>
                    <input type="text" name="hospital" class="form-control" required
                           value="<?php echo htmlspecialchars(post('hospital', 'Mbarara Regional Referral Hospital')); ?>">
                </div>

                <div class="form-row three-col">
                    <div class="form-group">
                        <label>Unit</label>
                        <input type="text" name="unit" class="form-control"
                               value="<?php echo htmlspecialchars(post('unit', 'Gynecology')); ?>">
                    </div>

                    <div class="form-group">
                        <label>Ward</label>
                        <input type="text" name="ward" class="form-control"
                               value="<?php echo htmlspecialchars(post('ward')); ?>">
                    </div>

                    <div class="form-group">
                        <label>Patient Type</label>
                        <select class="form-control" id="patient_type">
                            <option value="">Select Type</option>
                            <option value="inpatient">Inpatient</option>
                            <option value="outpatient">Outpatient</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>IP Number (Optional)</label>
                        <input type="text" name="ip_number" class="form-control"
                               placeholder="Inpatient Number (if applicable)"
                               value="<?php echo htmlspecialchars(post('ip_number')); ?>">
                    </div>

                    <div class="form-group">
                        <label>OP Number (Optional)</label>
                        <input type="text" name="op_number" class="form-control"
                               placeholder="Outpatient Number (if applicable)"
                               value="<?php echo htmlspecialchars(post('op_number')); ?>">
                    </div>
                </div>
                <p class="help-text">Note: IP and OP Numbers are optional. Patient Number will be auto-generated automatically.</p>
            </div>

            <!-- Form Actions -->
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Add Patient</button>
                <button type="reset" class="btn btn-secondary">Reset Form</button>
                <a href="list.php" class="btn btn-outline">Cancel</a>
            </div>
        </form>
    </div>
</div>

<!-- JavaScript for Real-Time Age Calculation -->
<script>
document.getElementById('date_of_birth').addEventListener('change', function() {
    const dobInput = this.value;
    const ageInput = document.getElementById('age');
    
    if (dobInput) {
        const dob = new Date(dobInput);
        const today = new Date();
        let age = today.getFullYear() - dob.getFullYear();
        const monthDiff = today.getMonth() - dob.getMonth();
        if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < dob.getDate())) {
            age--;
        }
        ageInput.value = age >= 0 ? age : 0;
    } else {
        ageInput.value = '';
    }
});
</script>

<?php require_once '../../includes/footer.php'; ?>