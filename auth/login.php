<?php
/**
 * Login Page
 * User authentication for the platform
 */

// Set page title
$pageTitle = "Login - Cervical Cancer Platform";

// Include required files
require_once '../config/database.php';
require_once '../config/session.php';
require_once '../includes/functions.php';

// If already logged in, redirect to homepage
if (isLoggedIn()) {
    redirect('/cervical_cancer_platform/index.php');
}

// Initialize variables
$error = '';
$success = '';

// Check for timeout message
if (isset($_GET['timeout']) && $_GET['timeout'] == 1) {
    $error = 'Your session has expired due to inactivity. Please login again.';
}

// Check for logout message
if (isset($_GET['logout']) && $_GET['logout'] == 1) {
    $success = 'You have been logged out successfully.';
}

// Process login form submission
if (isPost()) {
    $username = sanitize(post('username'));
    $password = post('password'); // Don't sanitize password (allows special chars)
    
    // Validate inputs
    if (empty($username)) {
        $error = 'Please enter your username or email';
    } elseif (empty($password)) {
        $error = 'Please enter your password';
    } else {
        // Query database for user
        $stmt = $conn->prepare("SELECT user_id, username, email, password_hash, full_name, role, status FROM users WHERE (username = ? OR email = ?) AND status = 'active'");
        $stmt->bind_param("ss", $username, $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            // Verify password
            // For now, we're using plain text (change to password_verify in production)
            if ($password === $user['password_hash']) {
                // Password correct - create session
                setUserSession(
                    $user['user_id'],
                    $user['full_name'],
                    $user['role'],
                    $user['email']
                );
                
                // Update last login time
                $updateStmt = $conn->prepare("UPDATE users SET last_login = NOW() WHERE user_id = ?");
                $updateStmt->bind_param("i", $user['user_id']);
                $updateStmt->execute();
                
                // Log the login
                logActivity($conn, 'login', 'user', $user['user_id']);
                
                // Redirect to intended page or homepage
                $redirectTo = isset($_SESSION['redirect_after_login']) 
                    ? $_SESSION['redirect_after_login'] 
                    : '/cervical_cancer_platform/index.php';
                
                unset($_SESSION['redirect_after_login']);
                redirect($redirectTo);
            } else {
                $error = 'Invalid password. Please try again.';
            }
        } else {
            $error = 'User not found or account is inactive.';
        }
        
        $stmt->close();
    }
}

require_once '../includes/header.php';
?>

<div class="container">
    <div class="form-container" style="max-width: 450px;">
        <div class="form-header">
            <h2>Login to Platform</h2>
            <p>Enter your credentials to access the system</p>
        </div>
        
        <?php if (!empty($error)): ?>
            <?php echo showError($error); ?>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
            <?php echo showSuccess($success); ?>
        <?php endif; ?>
        
        <form method="POST" action="" data-validate>
            <div class="form-group">
                <label for="username">Username or Email <span class="required">*</span></label>
                <input 
                    type="text" 
                    id="username" 
                    name="username" 
                    class="form-control" 
                    placeholder="Enter your username or email"
                    value="<?php echo isset($username) ? htmlspecialchars($username) : ''; ?>"
                    required
                    autofocus
                >
            </div>
            
            <div class="form-group">
                <label for="password">Password <span class="required">*</span></label>
                <input 
                    type="password" 
                    id="password" 
                    name="password" 
                    class="form-control" 
                    placeholder="Enter your password"
                    required
                >
            </div>
            
            <div class="form-check">
                <input type="checkbox" class="form-check-input" id="remember" name="remember">
                <label class="form-check-label" for="remember">Remember me</label>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    Login
                </button>
            </div>
        </form>
        
        <div style="text-align: center; margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid #e2e8f0;">
            <p style="color: #718096; font-size: 0.9rem;">
                Don't have an account? Contact your administrator.
            </p>
        </div>
        
        <!-- Test Credentials Info (Remove in production) 
        <div style="margin-top: 1.5rem; padding: 1rem; background: #edf2f7; border-radius: 6px; border-left: 4px solid #667eea;">
            <p style="font-size: 0.85rem; margin: 0; color: #4a5568;"><strong>Test Credentials:</strong></p>
            <p style="font-size: 0.85rem; margin: 0.5rem 0 0 0; color: #4a5568;">
                Username: <code>admin</code><br>
                Password: <code>Admin123</code>
            </p>
        </div>
    </div>
</div> -->

<?php require_once '../includes/footer.php'; ?>