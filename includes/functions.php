<?php
/**
 * Helper Functions
 * Common utility functions used across the application
 */

/**
 * Sanitize user input to prevent SQL injection and XSS attacks
 * @param string $data The input data to sanitize
 * @return string Sanitized data
 */
function sanitize($data) {
    global $conn;
    
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    
    if (isset($conn) && $conn instanceof mysqli) {
        $data = $conn->real_escape_string($data);
    }
    
    return $data;
}

/**
 * Validate email format
 * @param string $email Email address to validate
 * @return bool True if valid email
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate phone number (Uganda format)
 * Accepts: +256700123456, 0700123456, 256700123456
 * @param string $phone Phone number to validate
 * @return bool True if valid
 */
function isValidPhone($phone) {
    $phone = preg_replace('/[\s\-]/', '', $phone);
    $patterns = [
        '/^\+256[7][0-9]{8}$/',
        '/^0[7][0-9]{8}$/',
        '/^256[7][0-9]{8}$/'
    ];
    
    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $phone)) {
            return true;
        }
    }
    
    return false;
}

/**
 * Format date for display
 * @param string $date Date string from database
 * @return string Formatted date (e.g., "Jan 15, 2025")
 */
function formatDate($date) {
    if (empty($date) || $date === '0000-00-00') {
        return 'N/A';
    }
    return date('M d, Y', strtotime($date));
}

/**
 * Format datetime for display
 * @param string $datetime Datetime string from database
 * @return string Formatted datetime (e.g., "Jan 15, 2025 14:30")
 */
function formatDateTime($datetime) {
    if (empty($datetime) || $datetime === '0000-00-00 00:00:00') {
        return 'N/A';
    }
    return date('M d, Y H:i', strtotime($datetime));
}

/**
 * Calculate age from date of birth
 * @param string $dateOfBirth Date of birth (YYYY-MM-DD)
 * @return int Age in years
 */
function calculateAge($dateOfBirth) {
    $dob = new DateTime($dateOfBirth);
    $now = new DateTime();
    $age = $now->diff($dob)->y;
    return $age;
}

/**
 * Generate unique filename for uploads
 * @param string $originalName Original filename
 * @return string Unique filename with extension
 */
function generateFileName($originalName) {
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $uniqueName = uniqid() . '_' . time() . '.' . $extension;
    return $uniqueName;
}

/**
 * Get file size in human-readable format
 * @param int $bytes File size in bytes
 * @return string Formatted size (e.g., "2.5 MB")
 */
function formatFileSize($bytes) {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    } else {
        return $bytes . ' bytes';
    }
}

/**
 * Display success alert message
 * @param string $message Success message to display
 * @return string HTML for success alert
 */
function showSuccess($message) {
    return '<div class="alert alert-success">' . htmlspecialchars($message) . '</div>';
}

/**
 * Display error alert message
 * @param string $message Error message to display
 * @return string HTML for error alert
 */
function showError($message) {
    return '<div class="alert alert-error">' . htmlspecialchars($message) . '</div>';
}

/**
 * Display info alert message
 * @param string $message Info message to display
 * @return string HTML for info alert
 */
function showInfo($message) {
    return '<div class="alert alert-info">' . htmlspecialchars($message) . '</div>';
}

/**
 * Redirect to another page
 * @param string $url URL to redirect to
 */
function redirect($url) {
    header("Location: " . $url);
    exit();
}

/**
 * Check if request is POST method
 * @return bool True if POST request
 */
function isPost() {
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

/**
 * Get POST data safely
 * @param string $key The POST key to retrieve
 * @param mixed $default Default value if key doesn't exist
 * @return mixed The POST value or default
 */
function post($key, $default = '') {
    return isset($_POST[$key]) ? $_POST[$key] : $default;
}

/**
 * Get GET data safely
 * @param string $key The GET key to retrieve
 * @param mixed $default Default value if key doesn't exist
 * @return mixed The GET value or default
 */
function get($key, $default = '') {
    return isset($_GET[$key]) ? $_GET[$key] : $default;
}

/**
 * Generate specimen number
 * Format: SPEC-YYYY-#### (e.g., SPEC-2025-0001)
 * @param mysqli $conn Database connection
 * @return string Generated specimen number
 */
function generateSpecimenNumber($conn) {
    $year = date('Y');
    $prefix = "SPEC-{$year}-";
    
    $query = "SELECT specimen_number FROM specimens 
              WHERE specimen_number LIKE '{$prefix}%' 
              ORDER BY specimen_id DESC LIMIT 1";
    $result = $conn->query($query);
    
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $lastNumber = intval(substr($row['specimen_number'], -4));
        $newNumber = $lastNumber + 1;
    } else {
        $newNumber = 1;
    }
    
    return $prefix . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
}

/**
 * Log activity to audit_logs table
 * @param mysqli $conn Database connection
 * @param string $action Action performed
 * @param string $entityType Type of entity (patient, specimen, etc.)
 * @param int $entityId ID of the entity
 * @param array $oldValue Old values (optional)
 * @param array $newValue New values (optional)
 */
function logActivity($conn, $action, $entityType, $entityId, $oldValue = null, $newValue = null) {
    $userId = getCurrentUserId();
    $ipAddress = $_SERVER['REMOTE_ADDR'];
    $userAgent = $_SERVER['HTTP_USER_AGENT'];
    
    $oldValueJson = $oldValue ? json_encode($oldValue) : null;
    $newValueJson = $newValue ? json_encode($newValue) : null;
    
    $stmt = $conn->prepare("INSERT INTO audit_logs (user_id, action, entity_type, entity_id, old_value, new_value, ip_address, user_agent, timestamp) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
    $stmt->bind_param("ississss", $userId, $action, $entityType, $entityId, $oldValueJson, $newValueJson, $ipAddress, $userAgent);
    $stmt->execute();
    $stmt->close();
}

/**
 * Generate thumbnail from image
 * @param string $source Source image path
 * @param string $destination Destination thumbnail path
 * @param int $max_width Maximum width
 * @param int $max_height Maximum height
 * @return bool Success or failure
 */
function generateThumbnail($source, $destination, $max_width, $max_height) {
    if (!file_exists($source)) {
        return false;
    }
    
    $imageInfo = @getimagesize($source);
    if (!$imageInfo) {
        return false;
    }
    
    $width = $imageInfo[0];
    $height = $imageInfo[1];
    $mime = $imageInfo['mime'];
    
    $ratio = min($max_width / $width, $max_height / $height);
    $new_width = round($width * $ratio);
    $new_height = round($height * $ratio);
    
    switch ($mime) {
        case 'image/jpeg':
        case 'image/jpg':
            $sourceImage = @imagecreatefromjpeg($source);
            break;
        case 'image/png':
            $sourceImage = @imagecreatefrompng($source);
            break;
        case 'image/gif':
            $sourceImage = @imagecreatefromgif($source);
            break;
        default:
            copy($source, $destination);
            return true;
    }
    
    if (!$sourceImage) {
        return false;
    }
    
    $thumb = imagecreatetruecolor($new_width, $new_height);
    
    if ($mime == 'image/png') {
        imagealphablending($thumb, false);
        imagesavealpha($thumb, true);
        $transparent = imagecolorallocatealpha($thumb, 255, 255, 255, 127);
        imagefilledrectangle($thumb, 0, 0, $new_width, $new_height, $transparent);
    }
    
    imagecopyresampled($thumb, $sourceImage, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
    $result = imagejpeg($thumb, $destination, 85);
    
    imagedestroy($sourceImage);
    imagedestroy($thumb);
    
    return $result;
}

/**
 * Validate file upload
 * @param array $file The $_FILES array element
 * @param array $allowedTypes Allowed MIME types
 * @param int $maxSize Maximum file size in bytes
 * @return array ['success' => bool, 'error' => string]
 */
function validateFileUpload($file, $allowedTypes = [], $maxSize = 5242880) {
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['success' => false, 'error' => 'No file uploaded'];
    }
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'File upload error: ' . $file['error']];
    }
    
    if ($file['size'] > $maxSize) {
        $maxSizeMB = $maxSize / (1024 * 1024);
        return ['success' => false, 'error' => "File too large. Maximum size: {$maxSizeMB}MB"];
    }
    
    if (!empty($allowedTypes)) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        if (!in_array($mimeType, $allowedTypes)) {
            return ['success' => false, 'error' => 'Invalid file type'];
        }
    }
    
    return ['success' => true, 'error' => null];
}

/**
 * Generate CSRF token for form protection
 * @return string CSRF token
 */
function generateCsrfToken() {
    if (!session_id()) {
        session_start();
    }
    $token = bin2hex(random_bytes(32));
    $_SESSION['csrf_token'] = $token;
    return $token;
}

/**
 * Verify CSRF token
 * @param string $token Token to verify
 * @return bool True if token is valid
 */
function verifyCsrfToken($token) {
    if (!session_id()) {
        session_start();
    }
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Darken a hex color for gradient effects
 * @param string $hex Hex color code (e.g., #48bb78)
 * @return string Darkened hex color
 */
function darkenColor($hex) {
    $hex = ltrim($hex, '#');
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));
    $r = max(0, (int)($r * 0.8));
    $g = max(0, (int)($g * 0.8));
    $b = max(0, (int)($b * 0.8));
    return sprintf('#%02x%02x%02x', $r, $g, $b);
}
?>