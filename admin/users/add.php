<?php
/**
 * Add New User
 * Super Admin only
 */

$pageTitle = "Add New User";

require_once '../../config/database.php';
require_once '../../config/session.php';
require_once '../../includes/functions.php';

// Require admin access
requireLogin();
requireAdmin();

// Initialize variables
$error = '';
$success = '';

// Process form submission
if (isPost()) {
    $username = sanitize(post('username'));
    $email = sanitize(post('email'));
    $full_name = sanitize(post('full_name'));
    $password = post('password');
    $confirm_password = post('confirm_password');
    $role = post('role');
    $phone_number = sanitize(post('phone_number'));
    $department = sanitize(post('department'));
    $license_number = sanitize(post('license_number'));
    $status = post('status');
    
    // Validate inputs
    if (empty($username)) {
        $error = 'Username is required';
    } elseif (empty($email)) {
        $error = 'Email is required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format';
    } elseif (empty($full_name)) {
        $error = 'Full name is required';
    } elseif (empty($password)) {
        $error = 'Password is required';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } elseif (empty($role)) {
        $error = 'Role is required';
    } else {
        // Check if username already exists
        $check_stmt = $conn->prepare("SELECT user_id FROM users WHERE username = ? OR email = ?");
        $check_stmt->bind_param("ss", $username, $email);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            $error = 'Username or email already exists';
        } else {
            // Hash password (for now using plain text, change to password_hash in production)
            $password_hash = $password; // In production: password_hash($password, PASSWORD_DEFAULT);
            
            // Insert user
            $stmt = $conn->prepare("INSERT INTO users (username, email, password_hash, full_name, role, phone_number, department, license_number, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssssss", $username, $email, $password_hash, $full_name, $role, $phone_number, $department, $license_number, $status);
            
            if ($stmt->execute()) {
                $new_user_id = $stmt->insert_id;
                
                // Log activity
                logActivity($conn, 'create_user', 'users', $new_user_id, "Created user: $username ($role)", null);
                
                $_SESSION['success_message'] = "User '$username' created successfully with role: " . getRoleName($role);
                redirect('list.php');
                exit;
            } else {
                $error = 'Error creating user: ' . $conn->error;
            }
            
            $stmt->close();
        }
        
        $check_stmt->close();
    }
}

require_once '../../includes/header.php';
?>

<div class="page-header">
    <h1><i class="fas fa-user-plus"></i> Add New User</h1>
    <p>Create a new user account and assign role</p>
</div>

<?php if (!empty($error)): ?>
    <?php echo showError($error); ?>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form method="POST" action="">
            <!-- Account Information -->
            <div class="form-section">
                <h3>Account Information</h3>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Username <span class="required">*</span></label>
                        <input type="text" name="username" class="form-control" value="<?php echo htmlspecialchars(post('username')); ?>" required>
                        <span class="help-text">Unique username for login</span>
                    </div>
                    
                    <div class="form-group">
                        <label>Email <span class="required">*</span></label>
                        <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars(post('email')); ?>" required>
                        <span class="help-text">Valid email address</span>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Password <span class="required">*</span></label>
                        <input type="password" name="password" class="form-control" required minlength="6">
                        <span class="help-text">Minimum 6 characters</span>
                    </div>
                    
                    <div class="form-group">
                        <label>Confirm Password <span class="required">*</span></label>
                        <input type="password" name="confirm_password" class="form-control" required minlength="6">
                        <span class="help-text">Re-enter password</span>
                    </div>
                </div>
            </div>
            
            <!-- Personal Information -->
            <div class="form-section">
                <h3>Personal Information</h3>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Full Name <span class="required">*</span></label>
                        <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars(post('full_name')); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Phone Number</label>
                        <input type="tel" name="phone_number" class="form-control" value="<?php echo htmlspecialchars(post('phone_number')); ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Department</label>
                        <input type="text" name="department" class="form-control" value="<?php echo htmlspecialchars(post('department')); ?>" placeholder="e.g., Pathology, Laboratory">
                    </div>
                    
                    <div class="form-group">
                        <label>License Number</label>
                        <input type="text" name="license_number" class="form-control" value="<?php echo htmlspecialchars(post('license_number')); ?>" placeholder="For pathologists/clinicians">
                        <span class="help-text">Professional license (if applicable)</span>
                    </div>
                </div>
            </div>
            
            <!-- Role and Status -->
            <div class="form-section">
                <h3>Role & Permissions</h3>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>User Role <span class="required">*</span></label>
                        <select name="role" class="form-control" required>
                            <option value="">Select Role</option>
                            <?php foreach (getAllRoles() as $role_code => $role_name): ?>
                            <option value="<?php echo $role_code; ?>" <?php echo post('role') === $role_code ? 'selected' : ''; ?>>
                                <?php echo $role_name; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="help-text">Determines user permissions</span>
                    </div>
                    
                    <div class="form-group">
                        <label>Account Status <span class="required">*</span></label>
                        <select name="status" class="form-control" required>
                            <option value="active" selected>Active</option>
                            <option value="inactive">Inactive</option>
                            <option value="suspended">Suspended</option>
                        </select>
                    </div>
                </div>
                
                <!-- Role Permissions Info -->
                <div style="padding: 1rem; background: #f8f9fa; border-left: 4px solid #3498db; border-radius: 4px; margin-top: 1rem;">
                    <h4 style="margin: 0 0 0.5rem 0; font-size: 14px; color: #2c3e50;">Role Permissions:</h4>
                    <ul style="margin: 0; padding-left: 1.5rem; font-size: 13px; color: #7f8c8d;">
                        <li><strong>Super Administrator:</strong> Full CRUD access to all modules</li>
                        <li><strong>Pathologist:</strong> Can label images, review AI results, update specimens</li>
                        <li><strong>Lab Technician:</strong> Can add patients/specimens/images, no delete rights</li>
                        <li><strong>Clinician:</strong> Read-only access to patients and results</li>
                        <li><strong>Researcher:</strong> Read-only access, can export labeled datasets</li>
                    </ul>
                </div>
            </div>
            
            <!-- Form Actions -->
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-user-plus"></i> Create User
                </button>
                <a href="list.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Cancel
                </a>
            </div>
        </form>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>