<?php
/**
 * Role-Based Access Control (RBAC) Functions
 * Defines permissions for each user role in the system
 * Note: hasRole() is already defined in session.php
 */

// Global permissions array
$ROLE_PERMISSIONS = [
    'admin' => [
        'patients' => ['create', 'read', 'update', 'delete'],
        'specimens' => ['create', 'read', 'update', 'delete'],
        'images' => ['create', 'read', 'update', 'delete', 'label'],
        'ai_analyses' => ['create', 'read', 'update', 'delete'],
        'users' => ['create', 'read', 'update', 'delete'],
        'labeling' => ['create', 'read', 'update', 'delete', 'export'],
        'reports' => ['read', 'export'],
        'system' => ['manage']
    ],
    'pathologist' => [
        'patients' => ['read'],
        'specimens' => ['read', 'update'],
        'images' => ['read', 'update', 'label'],
        'ai_analyses' => ['create', 'read', 'update'],
        'labeling' => ['create', 'read', 'update', 'export'],
        'reports' => ['read', 'export']
    ],
    'lab_technician' => [
        'patients' => ['create', 'read', 'update'],
        'specimens' => ['create', 'read', 'update'],
        'images' => ['create', 'read', 'update'],
        'ai_analyses' => ['read'],
        'reports' => ['read']
    ],
    'clinician' => [
        'patients' => ['read'],
        'specimens' => ['read'],
        'images' => ['read'],
        'ai_analyses' => ['read'],
        'reports' => ['read']
    ],
    'researcher' => [
        'patients' => ['read'],
        'specimens' => ['read'],
        'images' => ['read'],
        'ai_analyses' => ['read'],
        'labeling' => ['read', 'export'],
        'reports' => ['read', 'export']
    ]
];

/**
 * Check if current user is admin (Super Admin)
 * @return bool
 */
function isAdmin() {
    return hasRole('admin');
}

/**
 * Check if user has permission for a module action
 * @param string $module Module name (e.g., 'patients', 'images')
 * @param string $action Action name (e.g., 'create', 'read', 'update', 'delete')
 * @return bool
 */
function hasPermission($module, $action) {
    global $ROLE_PERMISSIONS;
    
    if (!isLoggedIn()) {
        return false;
    }
    
    $role = getCurrentUserRole();
    
    if (!$role) {
        return false;
    }
    
    // Admin has all permissions
    if ($role === 'admin') {
        return true;
    }
    
    // Check if role has permission for this module and action
    if (isset($ROLE_PERMISSIONS[$role][$module])) {
        return in_array($action, $ROLE_PERMISSIONS[$role][$module]);
    }
    
    return false;
}

/**
 * Require specific permission (redirect if not authorized)
 * @param string $module Module name
 * @param string $action Action name
 * @param string $redirect Redirect URL if unauthorized
 */
function requirePermission($module, $action, $redirect = '/cervical_cancer_platform/index.php') {
    if (!hasPermission($module, $action)) {
        $_SESSION['error_message'] = "You don't have permission to $action $module.";
        header("Location: $redirect");
        exit;
    }
}

/**
 * Require admin role
 * @param string $redirect Redirect URL if not admin
 */
function requireAdmin($redirect = '/cervical_cancer_platform/index.php') {
    if (!isAdmin()) {
        $_SESSION['error_message'] = "Administrator access required.";
        header("Location: $redirect");
        exit;
    }
}

/**
 * Quick permission check functions
 */
function canCreate($module) {
    return hasPermission($module, 'create');
}

function canRead($module) {
    return hasPermission($module, 'read');
}

function canUpdate($module) {
    return hasPermission($module, 'update');
}

function canDelete($module) {
    return hasPermission($module, 'delete');
}

function canLabel() {
    return hasPermission('images', 'label');
}

function canExport($module) {
    return hasPermission($module, 'export');
}

/**
 * Get user-friendly role name
 * @param string $role Role code
 * @return string Friendly name
 */
function getRoleName($role) {
    $roles = [
        'admin' => 'Super Administrator',
        'pathologist' => 'Pathologist',
        'lab_technician' => 'Lab Technician',
        'clinician' => 'Clinician',
        'researcher' => 'Researcher/Viewer'
    ];
    
    return $roles[$role] ?? ucfirst(str_replace('_', ' ', $role));
}

/**
 * Get role badge color for UI
 * @param string $role Role code
 * @return string Hex color code
 */
function getRoleBadgeColor($role) {
    $colors = [
        'admin' => '#e74c3c',           // Red
        'pathologist' => '#3498db',     // Blue
        'lab_technician' => '#2ecc71',  // Green
        'clinician' => '#9b59b6',       // Purple
        'researcher' => '#95a5a6'       // Gray
    ];
    
    return $colors[$role] ?? '#7f8c8d';
}

/**
 * Get all available roles
 * @return array
 */
function getAllRoles() {
    return [
        'admin' => 'Super Administrator',
        'pathologist' => 'Pathologist',
        'lab_technician' => 'Lab Technician',
        'clinician' => 'Clinician',
        'researcher' => 'Researcher/Viewer'
    ];
}

/**
 * Display role badge HTML
 * @param string $role Role code
 * @return string HTML badge
 */
function displayRoleBadge($role) {
    $name = getRoleName($role);
    $color = getRoleBadgeColor($role);
    
    return "<span style='display: inline-block; padding: 4px 12px; background: $color; color: white; border-radius: 12px; font-size: 12px; font-weight: 600;'>$name</span>";
}
?>