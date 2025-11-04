<?php
/**
 * Image List
 * Display all uploaded histopathology images
 */

$pageTitle = "Image Repository";

require_once '../../config/database.php';
require_once '../../config/session.php';
require_once '../../includes/functions.php';

// Require login
requireLogin();

// Get filter parameters
$filter_specimen = intval(get('specimen_id', 0));
$filter_patient = intval(get('patient_id', 0));
$filter_quality = intval(get('quality', 0));
$search = sanitize(get('search', ''));

// Pagination
$page = intval(get('page', 1));
$per_page = 12;
$offset = ($page - 1) * $per_page;

// Build query with filters
$where_conditions = [];
$params = [];
$param_types = '';

if ($filter_specimen > 0) {
    $where_conditions[] = "i.specimen_id = ?";
    $params[] = $filter_specimen;
    $param_types .= 'i';
}

if ($filter_patient > 0) {
    $where_conditions[] = "i.patient_id = ?";
    $params[] = $filter_patient;
    $param_types .= 'i';
}

if ($filter_quality > 0) {
    $where_conditions[] = "i.quality_score >= ?";
    $params[] = $filter_quality;
    $param_types .= 'i';
}

if (!empty($search)) {
    $where_conditions[] = "(s.specimen_number LIKE ? OR p.first_name LIKE ? OR p.surname LIKE ?)";
    $search_term = "%{$search}%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $param_types .= 'sss';
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Count total records
$count_query = "SELECT COUNT(*) as total FROM images i 
                LEFT JOIN specimens s ON i.specimen_id = s.specimen_id
                LEFT JOIN patients p ON i.patient_id = p.patient_id
                {$where_clause}";

if (!empty($params)) {
    $count_stmt = $conn->prepare($count_query);
    $count_stmt->bind_param($param_types, ...$params);
    $count_stmt->execute();
    $total_records = $count_stmt->get_result()->fetch_assoc()['total'];
    $count_stmt->close();
} else {
    $total_records = $conn->query($count_query)->fetch_assoc()['total'];
}

$total_pages = ceil($total_records / $per_page);

// Fetch images
$query = "SELECT i.*, s.specimen_number, s.specimen_type, 
          p.first_name, p.surname, p.patient_number,
          u.username as uploaded_by_name
          FROM images i
          LEFT JOIN specimens s ON i.specimen_id = s.specimen_id
          LEFT JOIN patients p ON i.patient_id = p.patient_id
          LEFT JOIN users u ON i.uploaded_by = u.user_id
          {$where_clause}
          ORDER BY i.created_at DESC
          LIMIT ? OFFSET ?";

$params[] = $per_page;
$params[] = $offset;
$param_types .= 'ii';

$stmt = $conn->prepare($query);
$stmt->bind_param($param_types, ...$params);
$stmt->execute();
$images = $stmt->get_result();

// Get filter options
$specimens = $conn->query("SELECT specimen_id, specimen_number FROM specimens ORDER BY specimen_number DESC LIMIT 50");
$patients = $conn->query("SELECT patient_id, patient_number, first_name, surname FROM patients ORDER BY patient_id DESC LIMIT 50");

require_once '../../includes/header.php';
//require_once '../../includes/navigation.php';
?>

<div class="container">
    <!-- Page Header -->
    <div class="page-header">
        <div>
            <h1>Image Repository</h1>
            <p>Browse and manage histopathology images</p>
        </div>
        <a href="upload.php" class="btn btn-primary">
            <span class="btn-icon">➕</span> Upload New Image
        </a>
    </div>

    <!-- Statistics Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon" style="background: #3498db;">📊</div>
            <div class="stat-details">
                <div class="stat-value"><?php echo number_format($total_records); ?></div>
                <div class="stat-label">Total Images</div>
            </div>
        </div>
        
        <?php
        $high_quality = $conn->query("SELECT COUNT(*) as count FROM images WHERE quality_score >= 8")->fetch_assoc()['count'];
        $pending_analysis = $conn->query("SELECT COUNT(*) as count FROM images WHERE is_analyzed = 0")->fetch_assoc()['count'];
        ?>
        
        <div class="stat-card">
            <div class="stat-icon" style="background: #27ae60;">⭐</div>
            <div class="stat-details">
                <div class="stat-value"><?php echo number_format($high_quality); ?></div>
                <div class="stat-label">High Quality (8+)</div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="background: #f39c12;">⏳</div>
            <div class="stat-details">
                <div class="stat-value"><?php echo number_format($pending_analysis); ?></div>
                <div class="stat-label">Pending Analysis</div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="filters-section">
        <form method="GET" action="" class="filters-form">
            <div class="filter-group">
                <input type="text" name="search" class="form-control" placeholder="Search by specimen or patient..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            
            <div class="filter-group">
                <select name="specimen_id" class="form-control">
                    <option value="">All Specimens</option>
                    <?php while($specimen = $specimens->fetch_assoc()): ?>
                        <option value="<?php echo $specimen['specimen_id']; ?>" <?php echo ($filter_specimen == $specimen['specimen_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($specimen['specimen_number']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div class="filter-group">
                <select name="quality" class="form-control">
                    <option value="">All Quality</option>
                    <option value="8" <?php echo ($filter_quality == 8) ? 'selected' : ''; ?>>High Quality (8+)</option>
                    <option value="5" <?php echo ($filter_quality == 5) ? 'selected' : ''; ?>>Medium Quality (5+)</option>
                    <option value="1" <?php echo ($filter_quality == 1) ? 'selected' : ''; ?>>All Quality</option>
                </select>
            </div>
            
            <button type="submit" class="btn btn-primary">
                <span class="btn-icon">🔍</span> Filter
            </button>
            
            <a href="list.php" class="btn btn-outline">
                <span class="btn-icon">↺</span> Reset
            </a>
        </form>
    </div>

    <!-- Images Grid -->
    <?php if ($images->num_rows > 0): ?>
        <div class="images-grid">
            <?php while($image = $images->fetch_assoc()): ?>
                <div class="image-card">
                    <div class="image-thumbnail">
                        <a href="view.php?id=<?php echo $image['image_id']; ?>">
                            <img src="<?php echo htmlspecialchars($image['thumbnail_url'] ?? $image['storage_url']); ?>" 
                                 alt="<?php echo htmlspecialchars($image['original_file_name']); ?>"
                                 onerror="this.src='../../assets/images/placeholder.png'">
                        </a>
                        <div class="quality-badge quality-<?php echo ($image['quality_score'] >= 8) ? 'high' : (($image['quality_score'] >= 5) ? 'medium' : 'low'); ?>">
                            ⭐ <?php echo $image['quality_score']; ?>/10
                        </div>
                    </div>
                    
                    <div class="image-info">
                        <h3 class="image-title">
                            <a href="view.php?id=<?php echo $image['image_id']; ?>">
                                <?php echo htmlspecialchars($image['specimen_number']); ?>
                            </a>
                        </h3>
                        
                        <div class="image-meta">
                            <div class="meta-item">
                                <strong>Patient:</strong> 
                                <?php echo htmlspecialchars($image['first_name'] . ' ' . $image['surname']); ?>
                            </div>
                            <div class="meta-item">
                                <strong>Type:</strong> 
                                <?php echo ucfirst(str_replace('_', ' ', $image['specimen_type'])); ?>
                            </div>
                            <div class="meta-item">
                                <strong>Magnification:</strong> 
                                <?php echo htmlspecialchars($image['magnification']); ?>
                            </div>
                            <div class="meta-item">
                                <strong>Size:</strong> 
                                <?php echo formatFileSize($image['file_size']); ?>
                            </div>
                            <div class="meta-item">
                                <strong>Uploaded:</strong> 
                                <?php echo date('M d, Y', strtotime($image['created_at'])); ?>
                            </div>
                        </div>
                        
                        <div class="image-actions">
                            <a href="view.php?id=<?php echo $image['image_id']; ?>" class="btn btn-sm btn-primary">
                                👁️ View
                            </a>
                            <a href="delete.php?id=<?php echo $image['image_id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this image?')">
                                🗑️ Delete
                            </a>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo ($page - 1); ?>&<?php echo http_build_query(array_filter(['specimen_id' => $filter_specimen, 'quality' => $filter_quality, 'search' => $search])); ?>" class="page-link">← Previous</a>
                <?php endif; ?>
                
                <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                    <a href="?page=<?php echo $i; ?>&<?php echo http_build_query(array_filter(['specimen_id' => $filter_specimen, 'quality' => $filter_quality, 'search' => $search])); ?>" 
                       class="page-link <?php echo ($i == $page) ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?php echo ($page + 1); ?>&<?php echo http_build_query(array_filter(['specimen_id' => $filter_specimen, 'quality' => $filter_quality, 'search' => $search])); ?>" class="page-link">Next →</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="empty-state">
            <div class="empty-icon">📷</div>
            <h3>No Images Found</h3>
            <p>No images match your filter criteria. Try adjusting your filters or upload a new image.</p>
            <a href="upload.php" class="btn btn-primary">Upload New Image</a>
        </div>
    <?php endif; ?>
</div>

<style>
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: white;
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    display: flex;
    align-items: center;
    gap: 15px;
}

.stat-icon {
    width: 60px;
    height: 60px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
}

.stat-value {
    font-size: 32px;
    font-weight: bold;
    color: #2c3e50;
}

.stat-label {
    font-size: 14px;
    color: #7f8c8d;
}

.filters-section {
    background: white;
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    margin-bottom: 30px;
}

.filters-form {
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
}

.filter-group {
    flex: 1;
    min-width: 200px;
}

.images-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 25px;
    margin-bottom: 30px;
}

.image-card {
    background: white;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    overflow: hidden;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.image-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 4px 16px rgba(0,0,0,0.15);
}

.image-thumbnail {
    position: relative;
    height: 250px;
    overflow: hidden;
    background: #f8f9fa;
}

.image-thumbnail img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.quality-badge {
    position: absolute;
    top: 10px;
    right: 10px;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
    color: white;
}

.quality-high { background: #27ae60; }
.quality-medium { background: #f39c12; }
.quality-low { background: #e74c3c; }

.image-info {
    padding: 15px;
}

.image-title {
    font-size: 18px;
    margin-bottom: 10px;
}

.image-title a {
    color: #2c3e50;
    text-decoration: none;
}

.image-title a:hover {
    color: #3498db;
}

.image-meta {
    font-size: 13px;
    color: #7f8c8d;
    margin-bottom: 15px;
}

.meta-item {
    padding: 4px 0;
}

.image-actions {
    display: flex;
    gap: 10px;
}

.btn-sm {
    padding: 8px 16px;
    font-size: 13px;
}

.empty-state {
    text-align: center;
    padding: 60px 20px;
    background: white;
    border-radius: 8px;
}

.empty-icon {
    font-size: 80px;
    margin-bottom: 20px;
}

.pagination {
    display: flex;
    justify-content: center;
    gap: 10px;
    flex-wrap: wrap;
}

.page-link {
    padding: 10px 16px;
    background: white;
    border: 1px solid #ddd;
    border-radius: 4px;
    text-decoration: none;
    color: #2c3e50;
    transition: all 0.3s ease;
}

.page-link:hover {
    background: #3498db;
    color: white;
    border-color: #3498db;
}

.page-link.active {
    background: #3498db;
    color: white;
    border-color: #3498db;
}
</style>

<?php require_once '../../includes/footer.php'; ?>