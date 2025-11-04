<?php
/**
 * Patient List
 * Display all patients with search and filter options
 */

$pageTitle = "Patient List";

require_once '../../config/database.php';
require_once '../../config/session.php';
require_once '../../includes/functions.php';

// Require login
requireLogin();

// Get search parameter
$search = get('search', '');

// Build query - ADDED patient_number to SELECT
$query = "SELECT patient_id, patient_number, first_name, surname, age, sex, contact_number, district, hospital, ip_number, op_number, created_at 
          FROM patients 
          WHERE is_active = 1";

// Add search filter if provided - ADDED patient_number to search
if (!empty($search)) {
    $search = sanitize($search);
    $query .= " AND (first_name LIKE '%{$search}%' 
                 OR surname LIKE '%{$search}%' 
                 OR patient_number LIKE '%{$search}%'
                 OR contact_number LIKE '%{$search}%'
                 OR ip_number LIKE '%{$search}%'
                 OR op_number LIKE '%{$search}%'
                 OR district LIKE '%{$search}%')";
}

$query .= " ORDER BY patient_id DESC";

$result = $conn->query($query);

require_once '../../includes/header.php';
?>

<div class="container">
    <div class="content-wrapper">
        <!-- Page Header -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
            <div>
                <h1>Patient List</h1>
                <p style="color: #718096; margin-top: 0.5rem;">
                    Manage patient records
                </p>
            </div>
            <a href="add.php" class="btn btn-primary">+ Add New Patient</a>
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
            <form method="GET" action="" class="search-form">
                <input 
                    type="text" 
                    name="search" 
                    class="form-control" 
                    placeholder="Search by name, patient number, phone, IP/OP number, or district..."
                    value="<?php echo htmlspecialchars($search); ?>"
                >
                <button type="submit" class="btn btn-primary">Search</button>
                <?php if (!empty($search)): ?>
                    <a href="list.php" class="btn btn-secondary">Clear</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Patients Table -->
        <div class="table-responsive">
            <table data-sortable>
                <thead>
                    <tr>
                        <th data-sort>ID</th>
                        <th data-sort>Patient Name</th>
                        <th data-sort>Age</th>
                        <th data-sort>Sex</th>
                        <th data-sort>Contact</th>
                        <th data-sort>District</th>
                        <th data-sort>Hospital</th>
                        <th data-sort>Patient No.</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result && $result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $row['patient_id']; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($row['first_name'] . ' ' . $row['surname']); ?></strong>
                                </td>
                                <td><?php echo $row['age']; ?> years</td>
                                <td><?php echo ucfirst($row['sex']); ?></td>
                                <td><?php echo htmlspecialchars($row['contact_number']); ?></td>
                                <td><?php echo htmlspecialchars($row['district']); ?></td>
                                <td><?php echo htmlspecialchars($row['hospital']); ?></td>
                                <td>
                                    <!-- Display Patient Number -->
                                    <?php if (!empty($row['patient_number'])): ?>
                                        <span class="badge badge-primary" style="font-size: 0.85rem; font-weight: 600;">
                                            <?php echo htmlspecialchars($row['patient_number']); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge badge-secondary">Not Generated</span>
                                    <?php endif; ?>
                                    
                                    <!-- Optional: Show IP/OP numbers as additional info -->
                                    <?php if (!empty($row['ip_number'])): ?>
                                        <br><span class="badge badge-info" style="font-size: 0.75rem; margin-top: 0.25rem;">IP: <?php echo htmlspecialchars($row['ip_number']); ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($row['op_number'])): ?>
                                        <br><span class="badge badge-info" style="font-size: 0.75rem; margin-top: 0.25rem;">OP: <?php echo htmlspecialchars($row['op_number']); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 0.5rem;">
                                        <a href="view.php?id=<?php echo $row['patient_id']; ?>" 
                                           class="btn btn-sm btn-primary" 
                                           title="View Details">
                                            View
                                        </a>
                                        <a href="edit.php?id=<?php echo $row['patient_id']; ?>" 
                                           class="btn btn-sm btn-secondary" 
                                           title="Edit Patient">
                                            Edit
                                        </a>
                                        <a href="delete.php?id=<?php echo $row['patient_id']; ?>" 
                                           class="btn btn-sm btn-danger" 
                                           onclick="return confirm('Are you sure you want to delete this patient?')"
                                           title="Delete Patient">
                                            Delete
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" style="text-align: center; padding: 3rem; color: #718096;">
                                <div>
                                    <strong>No patients found</strong>
                                    <p style="margin-top: 0.5rem;">
                                        <?php if (!empty($search)): ?>
                                            No results match your search "<?php echo htmlspecialchars($search); ?>"
                                        <?php else: ?>
                                            Start by adding your first patient
                                        <?php endif; ?>
                                    </p>
                                    <?php if (empty($search)): ?>
                                        <a href="add.php" class="btn btn-primary" style="margin-top: 1rem;">Add First Patient</a>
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
                Showing <strong><?php echo $result->num_rows; ?></strong> patient(s)
                <?php if (!empty($search)): ?>
                    matching "<?php echo htmlspecialchars($search); ?>"
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>