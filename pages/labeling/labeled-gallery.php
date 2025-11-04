<?php
/**
 * Labeled Gallery - View all labeled images
 * Accessible to Pathologists and Researchers
 */

$pageTitle = "Labeled Images Gallery";

require_once '../../config/database.php';
require_once '../../config/session.php';
require_once '../../includes/functions.php';

requireLogin();
requirePermission('labeling', 'read');

// Define valid options (aligned with label-images.php)
$use_dynamic_diagnoses = false; // Set to true after creating diagnosis_types table
$valid_diagnoses = ['normal', 'benign', 'LSIL', 'HSIL', 'invasive_carcinoma', 'other_malignancy', 'inadequate'];
$valid_subtypes = [
    'invasive_carcinoma' => ['squamous_cell_carcinoma', 'adenocarcinoma', 'adenosquamous_carcinoma', 'other_carcinoma'],
    'other_malignancy' => ['sarcoma', 'carcinosarcoma', 'other_malignancy_type']
];
$label_text = [
    'normal' => 'Normal',
    'benign' => 'Benign',
    'LSIL' => 'LSIL (CIN I)',
    'HSIL' => 'HSIL (CIN II/III)',
    'invasive_carcinoma' => 'Invasive Carcinoma',
    'other_malignancy' => 'Other Malignancy',
    'inadequate' => 'Inadequate'
];
$subtype_text = [
    'squamous_cell_carcinoma' => 'Squamous Cell Carcinoma',
    'adenocarcinoma' => 'Adenocarcinoma',
    'adenosquamous_carcinoma' => 'Adenosquamous Carcinoma',
    'other_carcinoma' => 'Other Carcinoma Type',
    'sarcoma' => 'Sarcoma',
    'carcinosarcoma' => 'Carcinosarcoma',
    'other_malignancy_type' => 'Other Malignancy Type'
];
$valid_confidences = ['low', 'medium', 'high'];
$label_colors = [
    'normal' => '#48bb78',
    'benign' => '#68d391',
    'LSIL' => '#4299e1',
    'HSIL' => '#ed8936',
    'invasive_carcinoma' => '#9f7aea',
    'other_malignancy' => '#718096',
    'inadequate' => '#a0aec0'
];

if ($use_dynamic_diagnoses) {
    $diagnosis_query = "SELECT DISTINCT diagnosis FROM diagnosis_types WHERE is_active = 1";
    $diagnosis_result = $conn->query($diagnosis_query);
    $valid_diagnoses = [];
    while ($row = $diagnosis_result->fetch_assoc()) {
        $valid_diagnoses[] = $row['diagnosis'];
    }

    $subtype_query = "SELECT diagnosis, subtype FROM diagnosis_types WHERE subtype IS NOT NULL AND is_active = 1";
    $subtype_result = $conn->query($subtype_query);
    $valid_subtypes = [];
    while ($row = $subtype_result->fetch_assoc()) {
        $valid_subtypes[$row['diagnosis']][] = $row['subtype'];
        $subtype_text[$row['subtype']] = ucfirst(str_replace('_', ' ', $row['subtype']));
    }
}

// Get filter parameters
$filter_label = sanitize(get('label', ''));
$filter_subtype = sanitize(get('subtype', ''));
$filter_confidence = sanitize(get('confidence', ''));
$filter_specimen = sanitize(get('specimen', ''));
$filter_date_from = sanitize(get('date_from', ''));
$filter_date_to = sanitize(get('date_to', ''));
$search = sanitize(get('search', ''));
$csrf_token = sanitize(get('csrf_token', ''));

// Validate filters
if (!in_array($filter_label, $valid_diagnoses)) {
    $filter_label = '';
}
if ($filter_label && !in_array($filter_subtype, $valid_subtypes[$filter_label] ?? [])) {
    $filter_subtype = '';
}
if (!in_array($filter_confidence, $valid_confidences)) {
    $filter_confidence = '';
}
if ($filter_date_from && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $filter_date_from)) {
    $filter_date_from = '';
}
if ($filter_date_to && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $filter_date_to)) {
    $filter_date_to = '';
}

// Check if this is a filtered request (not initial page load)
$is_filtered_request = $filter_label || $filter_subtype || $filter_confidence || 
                       $filter_specimen || $filter_date_from || $filter_date_to || 
                       $search || isset($_GET['sort']) || isset($_GET['order']) || isset($_GET['page']);

// Only validate CSRF token when filters are applied (not on initial page load)
if ($is_filtered_request && !empty($csrf_token) && !verifyCsrfToken($csrf_token)) {
    $_SESSION['error_message'] = 'Invalid CSRF token. Please try again.';
    error_log("CSRF validation failed for labeled-gallery.php - Token: " . substr($csrf_token, 0, 10) . "...");
    redirect('/cervical_cancer_platform/pages/labeling/labeled-gallery.php');
}

// Build query
$where_conditions = ["i.is_labeled = 1 AND i.label_approved = 1", "p.sex = 'female'"];
$params = [];
$param_types = '';

if ($filter_label) {
    $where_conditions[] = "i.ground_truth_label = ?";
    $params[] = $filter_label;
    $param_types .= 's';
}
if ($filter_subtype) {
    $where_conditions[] = "i.subtype = ?";
    $params[] = $filter_subtype;
    $param_types .= 's';
}
if ($filter_confidence) {
    $where_conditions[] = "i.labeling_confidence = ?";
    $params[] = $filter_confidence;
    $param_types .= 's';
}
if ($filter_specimen) {
    $where_conditions[] = "s.specimen_number LIKE ?";
    $params[] = "%$filter_specimen%";
    $param_types .= 's';
}
if ($filter_date_from) {
    $where_conditions[] = "i.labeled_at >= ?";
    $params[] = $filter_date_from;
    $param_types .= 's';
}
if ($filter_date_to) {
    $where_conditions[] = "i.labeled_at <= ?";
    $params[] = $filter_date_to . ' 23:59:59';
    $param_types .= 's';
}
if ($search) {
    $where_conditions[] = "(p.first_name LIKE ? OR p.surname LIKE ? OR s.specimen_number LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $param_types .= 'sss';
}

$where_clause = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Pagination
$per_page = 20;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $per_page;

// Sorting
$valid_sorts = ['labeled_at', 'patient_name', 'image_id', 'magnification'];
$sort = isset($_GET['sort']) && in_array($_GET['sort'], $valid_sorts) ? $_GET['sort'] : 'labeled_at';
$order = isset($_GET['order']) && in_array($_GET['order'], ['ASC', 'DESC']) ? $_GET['order'] : 'DESC';
$order_clause = $sort === 'patient_name' ? "ORDER BY p.first_name $order, p.surname $order" :
                ($sort === 'image_id' ? "ORDER BY i.image_id $order" :
                ($sort === 'magnification' ? "ORDER BY i.magnification $order" :
                "ORDER BY i.labeled_at $order"));

// Get labeled images
$query = "SELECT i.*, s.specimen_number, p.first_name, p.surname, u.full_name as labeler_name
          FROM images i
          INNER JOIN patients p ON i.patient_id = p.patient_id
          LEFT JOIN specimens s ON i.specimen_id = s.specimen_id
          LEFT JOIN users u ON i.labeled_by = u.user_id
          $where_clause
          $order_clause
          LIMIT $per_page OFFSET $offset";

if ($params) {
    $stmt = $conn->prepare($query);
    if (!$stmt) {
        $_SESSION['error_message'] = 'Query preparation failed: ' . $conn->error;
        error_log("Query preparation error: " . $conn->error);
        redirect('/cervical_cancer_platform/pages/labeling/labeled-gallery.php');
    }
    $stmt->bind_param($param_types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query($query);
    if (!$result) {
        $_SESSION['error_message'] = 'Query failed: ' . $conn->error;
        error_log("Query error: " . $conn->error);
        redirect('/cervical_cancer_platform/pages/labeling/labeled-gallery.php');
    }
}

$total_query = "SELECT COUNT(*) as total 
                FROM images i 
                INNER JOIN patients p ON i.patient_id = p.patient_id 
                LEFT JOIN specimens s ON i.specimen_id = s.specimen_id
                $where_clause";
if ($params) {
    $stmt_total = $conn->prepare($total_query);
    $stmt_total->bind_param($param_types, ...$params);
    $stmt_total->execute();
    $total_images = $stmt_total->get_result()->fetch_assoc()['total'];
    $stmt_total->close();
} else {
    $total_images = $conn->query($total_query)->fetch_assoc()['total'];
}
$total_pages = ceil($total_images / $per_page);

// Get label statistics
$cache_key = 'label_stats';
$cache_query = "SELECT config_value FROM system_config WHERE config_key = ? AND config_type = 'json'";
$cache_stmt = $conn->prepare($cache_query);
if ($cache_stmt) {
    $cache_stmt->bind_param('s', $cache_key);
    $cache_stmt->execute();
    $cache_result = $cache_stmt->get_result();
    if ($cache_result->num_rows > 0) {
        $label_stats = json_decode($cache_result->fetch_assoc()['config_value'], true);
    } else {
        $label_stats_query = "SELECT ground_truth_label, COUNT(*) as count 
                              FROM images i
                              INNER JOIN patients p ON i.patient_id = p.patient_id
                              WHERE i.is_labeled = 1 AND i.label_approved = 1 AND p.sex = 'female'
                              GROUP BY ground_truth_label";
        $label_stats_result = $conn->query($label_stats_query);
        $label_stats = [];
        while ($row = $label_stats_result->fetch_assoc()) {
            $label_stats[$row['ground_truth_label']] = $row['count'];
        }
        
        $stats_json = json_encode($label_stats);
        $insert_cache = "INSERT INTO system_config (config_key, config_value, config_type, description, is_editable, updated_by, updated_at)
                         VALUES (?, ?, 'json', 'Label stats cache', 0, ?, NOW())
                         ON DUPLICATE KEY UPDATE config_value = ?, updated_by = ?, updated_at = NOW()";
        $cache_insert_stmt = $conn->prepare($insert_cache);
        if ($cache_insert_stmt) {
            $updated_by = getCurrentUserId();
            $cache_insert_stmt->bind_param('ssisi', $cache_key, $stats_json, $updated_by, $stats_json, $updated_by);
            $cache_insert_stmt->execute();
            $cache_insert_stmt->close();
        } else {
            error_log("Failed to prepare system_config insert: " . $conn->error);
        }
    }
    $cache_stmt->close();
} else {
    error_log("Failed to prepare system_config query: " . $conn->error);
    $label_stats_query = "SELECT ground_truth_label, COUNT(*) as count 
                          FROM images i
                          INNER JOIN patients p ON i.patient_id = p.patient_id
                          WHERE i.is_labeled = 1 AND i.label_approved = 1 AND p.sex = 'female'
                          GROUP BY ground_truth_label";
    $label_stats_result = $conn->query($label_stats_query);
    $label_stats = [];
    while ($row = $label_stats_result->fetch_assoc()) {
        $label_stats[$row['ground_truth_label']] = $row['count'];
    }
}

require_once '../../includes/header.php';
?>

<div class="page-header">
    <h1><i class="fas fa-check-circle"></i> Labeled Images Gallery</h1>
    <p>Browse and review all labeled histopathology images</p>
</div>

<!-- Display success/error messages -->
<?php if (isset($_SESSION['error_message'])): ?>
<div class="alert alert-danger alert-dismissible">
    <button type="button" class="close" data-dismiss="alert">&times;</button>
    <?php echo htmlspecialchars($_SESSION['error_message']); unset($_SESSION['error_message']); ?>
</div>
<?php endif; ?>

<?php if (isset($_SESSION['success_message'])): ?>
<div class="alert alert-success alert-dismissible">
    <button type="button" class="close" data-dismiss="alert">&times;</button>
    <?php echo htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?>
</div>
<?php endif; ?>

<!-- Label Statistics -->
<div class="stats-grid">
    <?php foreach ($valid_diagnoses as $label): ?>
    <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, <?php echo $label_colors[$label]; ?>, <?php echo darkenColor($label_colors[$label]); ?>);">
            <i class="fas fa-circle"></i>
        </div>
        <div class="stat-content">
            <div class="stat-value"><?php echo isset($label_stats[$label]) ? $label_stats[$label] : 0; ?></div>
            <div class="stat-label"><?php echo $label_text[$label]; ?></div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Filters -->
<div class="card">
    <div class="card-body">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
            <h3 style="margin: 0; font-size: 1.125rem;">Filter Images</h3>
            <?php if (canExport('labeling')): ?>
            <a href="/cervical_cancer_platform/pages/labeling/export-dataset.php" class="btn btn-success">
                <i class="fas fa-download"></i> Export Dataset
            </a>
            <?php endif; ?>
        </div>
        
        <form method="GET" class="filter-form">
            <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
            <div class="form-row">
                <div class="form-group">
                    <label>Label Type</label>
                    <select name="label" class="form-control">
                        <option value="">All Labels</option>
                        <?php foreach ($valid_diagnoses as $label): ?>
                            <option value="<?php echo $label; ?>" <?php echo $filter_label === $label ? 'selected' : ''; ?>>
                                <?php echo $label_text[$label]; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Subtype</label>
                    <select name="subtype" class="form-control">
                        <option value="">All Subtypes</option>
                        <?php if ($filter_label && isset($valid_subtypes[$filter_label])): ?>
                            <?php foreach ($valid_subtypes[$filter_label] as $subtype): ?>
                                <option value="<?php echo $subtype; ?>" <?php echo $filter_subtype === $subtype ? 'selected' : ''; ?>>
                                    <?php echo $subtype_text[$subtype]; ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Confidence</label>
                    <select name="confidence" class="form-control">
                        <option value="">All Confidence</option>
                        <option value="high" <?php echo $filter_confidence === 'high' ? 'selected' : ''; ?>>High</option>
                        <option value="medium" <?php echo $filter_confidence === 'medium' ? 'selected' : ''; ?>>Medium</option>
                        <option value="low" <?php echo $filter_confidence === 'low' ? 'selected' : ''; ?>>Low</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Specimen Number</label>
                    <input type="text" name="specimen" class="form-control" placeholder="Enter specimen number" value="<?php echo htmlspecialchars($filter_specimen); ?>">
                </div>
                
                <div class="form-group">
                    <label>Date From</label>
                    <input type="date" name="date_from" class="form-control" value="<?php echo htmlspecialchars($filter_date_from); ?>">
                </div>
                
                <div class="form-group">
                    <label>Date To</label>
                    <input type="date" name="date_to" class="form-control" value="<?php echo htmlspecialchars($filter_date_to); ?>">
                </div>
                
                <div class="form-group" style="flex: 2;">
                    <label>Search</label>
                    <input type="text" name="search" class="form-control" placeholder="Specimen or patient..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                
                <div class="form-group">
                    <label>Sort By</label>
                    <select name="sort" class="form-control">
                        <option value="labeled_at" <?php echo $sort === 'labeled_at' ? 'selected' : ''; ?>>Labeled Date</option>
                        <option value="patient_name" <?php echo $sort === 'patient_name' ? 'selected' : ''; ?>>Patient Name</option>
                        <option value="image_id" <?php echo $sort === 'image_id' ? 'selected' : ''; ?>>Image ID</option>
                        <option value="magnification" <?php echo $sort === 'magnification' ? 'selected' : ''; ?>>Magnification</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Order</label>
                    <select name="order" class="form-control">
                        <option value="DESC" <?php echo $order === 'DESC' ? 'selected' : ''; ?>>Descending</option>
                        <option value="ASC" <?php echo $order === 'ASC' ? 'selected' : ''; ?>>Ascending</option>
                    </select>
                </div>
                
                <div class="form-group" style="align-self: flex-end;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter"></i> Filter
                    </button>
                    <?php if ($filter_label || $filter_subtype || $filter_confidence || $filter_specimen || $filter_date_from || $filter_date_to || $search): ?>
                    <a href="/cervical_cancer_platform/pages/labeling/labeled-gallery.php" class="btn btn-secondary">
                        <i class="fas fa-redo"></i> Reset
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Labeled Images Grid -->
<?php if ($result->num_rows > 0): ?>
<div class="images-grid">
    <?php while ($image = $result->fetch_assoc()): ?>
    <div class="labeled-image-card">
        <?php
        // Simple image URL - exactly like view.php
        $image_url = $image['thumbnail_url'] ?: $image['storage_url'];
        
        // Fallback to default if empty
        if (empty($image_url)) {
            $image_url = '/cervical_cancer_platform/assets/images/default-image.jpg';
        }
        
        $display_label = ($label_text[$image['ground_truth_label']] ?? ucfirst(str_replace('_', ' ', $image['ground_truth_label'] ?? 'Unknown'))) .
                         ($image['subtype'] ? ' - ' . ($subtype_text[$image['subtype']] ?? ucfirst(str_replace('_', ' ', $image['subtype']))) : '');
        ?>
        <div class="image-preview" onclick="window.location.href='/cervical_cancer_platform/pages/images-module/view.php?id=<?php echo $image['image_id']; ?>';" style="cursor: pointer;">
            <img src="<?php echo htmlspecialchars($image_url); ?>" 
                 alt="Histopathology Image"
                 onerror="this.onerror=null; this.src='/cervical_cancer_platform/assets/images/default-image.jpg';">
            <div class="label-badge" style="background: <?php echo $label_colors[$image['ground_truth_label']] ?? '#718096'; ?>;">
                <?php echo htmlspecialchars($display_label); ?>
            </div>
            <div class="confidence-badge">
                <?php echo strtoupper($image['labeling_confidence'] ?? 'N/A'); ?>
            </div>
        </div>
        
        <div class="card-content">
            <p><strong>Specimen:</strong> <?php echo htmlspecialchars($image['specimen_number'] ?: 'Unknown'); ?></p>
            <p><strong>Patient:</strong> <?php echo htmlspecialchars($image['first_name'] . ' ' . $image['surname']); ?></p>
            <p><strong>Labeled by:</strong> <?php echo htmlspecialchars($image['labeler_name'] ?: 'Unknown'); ?></p>
            <p><strong>Date:</strong> <?php echo date('M d, Y', strtotime($image['labeled_at'] ?? 'now')); ?></p>
            <?php if ($image['magnification']): ?>
            <p><strong>Magnification:</strong> <?php echo htmlspecialchars($image['magnification']); ?></p>
            <?php endif; ?>
            <?php if ($image['labeling_notes']): ?>
            <div class="notes-box">
                <strong>Notes:</strong> <?php echo htmlspecialchars($image['labeling_notes']); ?>
            </div>
            <?php endif; ?>
            
            <a href="/cervical_cancer_platform/pages/images-module/view.php?id=<?php echo $image['image_id']; ?>" class="btn btn-primary btn-sm btn-block">
                <i class="fas fa-eye"></i> View Details
            </a>
        </div>
    </div>
    <?php endwhile; ?>
</div>
<?php else: ?>
<div class="empty-state">
    <i class="fas fa-images"></i>
    <h3>No labeled images found</h3>
    <p>Adjust your filters or start labeling images</p>
    <?php if (canLabel()): ?>
    <a href="/cervical_cancer_platform/pages/labeling/label-images.php" class="btn btn-primary mt-2">
        <i class="fas fa-tag"></i> Label Images
    </a>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Pagination -->
<?php if ($total_pages > 1): ?>
<div class="pagination">
    <?php if ($page > 1): ?>
        <a href="?page=<?php echo $page - 1; ?>&label=<?php echo urlencode($filter_label); ?>&subtype=<?php echo urlencode($filter_subtype); ?>&confidence=<?php echo urlencode($filter_confidence); ?>&specimen=<?php echo urlencode($filter_specimen); ?>&date_from=<?php echo urlencode($filter_date_from); ?>&date_to=<?php echo urlencode($filter_date_to); ?>&search=<?php echo urlencode($search); ?>&sort=<?php echo $sort; ?>&order=<?php echo $order; ?>&csrf_token=<?php echo urlencode(generateCsrfToken()); ?>" class="btn btn-secondary">Previous</a>
    <?php endif; ?>
    
    <?php 
    // Smart pagination - show first, last, and pages around current page
    $range = 2;
    for ($i = 1; $i <= $total_pages; $i++): 
        if ($i == 1 || $i == $total_pages || ($i >= $page - $range && $i <= $page + $range)):
    ?>
        <a href="?page=<?php echo $i; ?>&label=<?php echo urlencode($filter_label); ?>&subtype=<?php echo urlencode($filter_subtype); ?>&confidence=<?php echo urlencode($filter_confidence); ?>&specimen=<?php echo urlencode($filter_specimen); ?>&date_from=<?php echo urlencode($filter_date_from); ?>&date_to=<?php echo urlencode($filter_date_to); ?>&search=<?php echo urlencode($search); ?>&sort=<?php echo $sort; ?>&order=<?php echo $order; ?>&csrf_token=<?php echo urlencode(generateCsrfToken()); ?>" 
           class="btn <?php echo $i === $page ? 'btn-primary' : 'btn-secondary'; ?>">
            <?php echo $i; ?>
        </a>
    <?php 
        elseif ($i == $page - $range - 1 || $i == $page + $range + 1):
            echo '<span class="pagination-ellipsis">...</span>';
        endif;
    endfor; 
    ?>
    
    <?php if ($page < $total_pages): ?>
        <a href="?page=<?php echo $page + 1; ?>&label=<?php echo urlencode($filter_label); ?>&subtype=<?php echo urlencode($filter_subtype); ?>&confidence=<?php echo urlencode($filter_confidence); ?>&specimen=<?php echo urlencode($filter_specimen); ?>&date_from=<?php echo urlencode($filter_date_from); ?>&date_to=<?php echo urlencode($filter_date_to); ?>&search=<?php echo urlencode($search); ?>&sort=<?php echo $sort; ?>&order=<?php echo $order; ?>&csrf_token=<?php echo urlencode(generateCsrfToken()); ?>" class="btn btn-secondary">Next</a>
    <?php endif; ?>
</div>
<?php endif; ?>

<style>
.images-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.labeled-image-card {
    background: white;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    overflow: hidden;
    transition: box-shadow 0.2s, transform 0.2s;
}

.labeled-image-card:hover {
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    transform: translateY(-2px);
}

.image-preview {
    position: relative;
    width: 100%;
    height: 200px;
    overflow: hidden;
    background: #f7fafc;
}

.image-preview img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

.label-badge {
    position: absolute;
    top: 10px;
    left: 10px;
    color: white;
    padding: 6px 12px;
    border-radius: 6px;
    font-weight: 600;
    font-size: 0.875rem;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
}

.confidence-badge {
    position: absolute;
    top: 10px;
    right: 10px;
    background: rgba(0, 0, 0, 0.7);
    color: white;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 0.75rem;
    font-weight: 600;
}

.card-content {
    padding: 1rem;
}

.card-content p {
    margin: 0.25rem 0;
    font-size: 0.875rem;
    color: #4a5568;
}

.card-content p strong {
    color: #2d3748;
    font-weight: 600;
}

.notes-box {
    margin-top: 0.75rem;
    padding: 0.5rem;
    background: #f7fafc;
    border-radius: 6px;
    font-size: 0.875rem;
    color: #4a5568;
}

.notes-box strong {
    color: #2d3748;
}

.btn-block {
    width: 100%;
    margin-top: 0.75rem;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 1rem;
    margin-bottom: 2rem;
}

.form-row {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 1rem;
}

.empty-state {
    text-align: center;
    padding: 3rem 1rem;
    background: #f7fafc;
    border-radius: 12px;
    margin: 2rem 0;
}

.empty-state i {
    font-size: 4rem;
    color: #cbd5e0;
    margin-bottom: 1rem;
}

.empty-state h3 {
    color: #2d3748;
    margin-bottom: 0.5rem;
    font-size: 1.5rem;
}

.empty-state p {
    color: #718096;
    margin-bottom: 1rem;
}

.pagination {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 0.5rem;
    margin-top: 2rem;
    flex-wrap: wrap;
}

.pagination-ellipsis {
    padding: 0 5px;
    color: #718096;
}

@media (max-width: 768px) {
    .images-grid {
        grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
        gap: 1rem;
    }
    
    .form-row {
        grid-template-columns: 1fr;
    }
    
    .stats-grid {
        grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const labelSelect = document.querySelector('select[name="label"]');
    const subtypeSelect = document.querySelector('select[name="subtype"]');
    
    if (labelSelect && subtypeSelect) {
        labelSelect.addEventListener('change', function() {
            const form = this.closest('.filter-form');
            if (form) {
                form.submit();
            }
        });
    }
});
</script>

<?php 
if (isset($stmt)) $stmt->close();
if (isset($stmt_total)) $stmt_total->close();
require_once '../../includes/footer.php'; 
?>