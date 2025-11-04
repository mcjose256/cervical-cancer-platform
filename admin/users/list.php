<?php
/**
 * User Management - List All Users
 * Super Admin only
 */

$pageTitle = "User Management";

require_once '../../config/database.php';
require_once '../../config/session.php';
require_once '../../includes/functions.php';

// Require admin access
requireLogin();
requireAdmin();

// Get filter parameters
$filter_role = get('role', '');
$filter_status = get('status', 'active');
$search = sanitize(get('search', ''));

// Build query
$where_conditions = [];
$params = [];
$param_types = '';

if (!empty($filter_role)) {
    $where_conditions[] = "role = ?";
    $params[] = $filter_role;
    $param_types .= 's';
}

if (!empty($filter_status) && $filter_status !== 'all') {
    $where_conditions[] = "status = ?";
    $params[] = $filter_status;
    $param_types .= 's';
}

if (!empty($search)) {
    $where_conditions[] = "(username LIKE ? OR full_name LIKE ? OR email LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $param_types .= 'sss';
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Count total users
$count_query = "SELECT COUNT(*) as total FROM users $where_clause";
if (!empty($params)) {
    $count_stmt = $conn->prepare($count_query);
    $count_stmt->bind_param($param_types, ...$params);
    $count_stmt->execute();
    $count_result = $count_stmt->get_result();
    $total_users = $count_result->fetch_assoc()['total'];
    $count_stmt->close();
} else {
    $count_result = $conn->query($count_query);
    $total_users = $count_result->fetch_assoc()['total'];
}

// Fetch users
$query = "SELECT user_id, username, email, full_name, role, phone_number, department, status, last_login, created_at 
          FROM users 
          $where_clause
          ORDER BY created_at DESC";

if (!empty($params)) {
    $stmt = $conn->prepare($query);
    $stmt->bind_param($param_types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query($query);
}

// Get role statistics
$role_stats_query = "SELECT role, COUNT(*) as count FROM users GROUP BY role";
$role_stats_result = $conn->query($role_stats_query);
$role_stats = [];
while ($row = $role_stats_result->fetch_assoc()) {
    $role_stats[$row['role']] = $row['count'];
}

require_once '../../includes/header.php';
?>

<div class="page-header">
    <h1><i class="fas fa-users-cog"></i> User Management</h1>
    <p>Manage system users and assign roles</p>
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

<!-- Statistics Cards -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #667eea, #764ba2);">
            <i class="fas fa-users"></i>
        </div>
        <div class="stat-content">
            <div class="stat-value"><?php echo number_format($total_users); ?></div>
            <div class="stat-label">Total Users</div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #f56565, #e53e3e);">
            <i class="fas fa-user-shield"></i>
        </div>
        <div class="stat-content">
            <div class="stat-value"><?php echo isset($role_stats['admin']) ? $role_stats['admin'] : 0; ?></div>
            <div class="stat-label">Super Administrator</div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #4299e1, #3182ce);">
            <i class="fas fa-user-md"></i>
        </div>
        <div class="stat-content">
            <div class="stat-value"><?php echo isset($role_stats['pathologist']) ? $role_stats['pathologist'] : 0; ?></div>
            <div class="stat-label">Pathologist</div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #48bb78, #38a169);">
            <i class="fas fa-user-nurse"></i>
        </div>
        <div class="stat-content">
            <div class="stat-value"><?php echo isset($role_stats['lab_technician']) ? $role_stats['lab_technician'] : 0; ?></div>
            <div class="stat-label">Lab Technician</div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #9f7aea, #805ad5);">
            <i class="fas fa-stethoscope"></i>
        </div>
        <div class="stat-content">
            <div class="stat-value"><?php echo isset($role_stats['clinician']) ? $role_stats['clinician'] : 0; ?></div>
            <div class="stat-label">Clinician</div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #718096, #4a5568);">
            <i class="fas fa-search"></i>
        </div>
        <div class="stat-content">
            <div class="stat-value"><?php echo isset($role_stats['researcher']) ? $role_stats['researcher'] : 0; ?></div>
            <div class="stat-label">Researcher/Viewer</div>
        </div>
    </div>
</div>

<!-- Filters and Actions -->
<div class="card">
    <div class="card-body">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
            <h3 style="margin: 0; font-size: 1.125rem;">All Users</h3>
            <a href="add.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> Add New User
            </a>
        </div>
        
        <form method="GET" class="filter-form">
            <div class="form-row">
                <div class="form-group">
                    <label>Role</label>
                    <select name="role" class="form-control">
                        <option value="">All Roles</option>
                        <?php foreach (getAllRoles() as $role_code => $role_name): ?>
                        <option value="<?php echo $role_code; ?>" <?php echo $filter_role === $role_code ? 'selected' : ''; ?>>
                            <?php echo $role_name; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" class="form-control">
                        <option value="all" <?php echo $filter_status === 'all' ? 'selected' : ''; ?>>All Status</option>
                        <option value="active" <?php echo $filter_status === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo $filter_status === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        <option value="suspended" <?php echo $filter_status === 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                    </select>
                </div>
                
                <div class="form-group" style="flex: 2;">
                    <label>Search</label>
                    <input type="text" name="search" class="form-control" placeholder="Username, name, or email..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                
                <div class="form-group" style="align-self: flex-end;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter"></i> Filter
                    </button>
                    <?php if ($filter_role || $filter_status !== 'active' || $search): ?>
                    <a href="list.php" class="btn btn-secondary">
                        <i class="fas fa-redo"></i> Reset
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Users Table -->
<?php if ($result->num_rows > 0): ?>
    <div class="card">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Department</th>
                        <th>Status</th>
                        <th>Last Login</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($user = $result->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                        </td>
                        <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td><?php echo displayRoleBadge($user['role']); ?></td>
                        <td><?php echo htmlspecialchars($user['department'] ?? 'N/A'); ?></td>
                        <td>
                            <?php
                            $status_colors = [
                                'active' => '#2ecc71',
                                'inactive' => '#95a5a6',
                                'suspended' => '#e74c3c'
                            ];
                            $status_color = $status_colors[$user['status']] ?? '#95a5a6';
                            ?>
                            <span style="display: inline-block; padding: 4px 12px; background: <?php echo $status_color; ?>; color: white; border-radius: 12px; font-size: 12px; font-weight: 600;">
                                <?php echo ucfirst($user['status']); ?>
                            </span>
                        </td>
                        <td>
                            <?php 
                            if ($user['last_login']) {
                                echo date('M d, Y H:i', strtotime($user['last_login']));
                            } else {
                                echo '<span style="color: #95a5a6;">Never</span>';
                            }
                            ?>
                        </td>
                        <td class="table-actions">
                            <a href="view.php?id=<?php echo $user['user_id']; ?>" class="btn-icon" title="View">
                                <i class="fas fa-eye"></i>
                            </a>
                            <a href="edit.php?id=<?php echo $user['user_id']; ?>" class="btn-icon" title="Edit">
                                <i class="fas fa-edit"></i>
                            </a>
                            
                            <?php if ($user['user_id'] != getCurrentUserId()): ?>
                            <a href="delete.php?id=<?php echo $user['user_id']; ?>" class="btn-icon btn-danger" title="Delete" onclick="return confirm('Are you sure you want to delete this user?')">
                                <i class="fas fa-trash"></i>
                            </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php else: ?>
    <div class="empty-state">
        <i class="fas fa-users"></i>
        <h3>No users found</h3>
        <p>Adjust your filters or add new users</p>
    </div>
<?php endif; ?>

<?php
if (isset($stmt)) $stmt->close();
require_once '../../includes/footer.php';
?>