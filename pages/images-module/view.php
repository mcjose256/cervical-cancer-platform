<?php
/**
 * View Image
 * Display detailed information about a single image
 */

$pageTitle = "View Image";

require_once '../../config/database.php';
require_once '../../config/session.php';
require_once '../../includes/functions.php';

// Require login
requireLogin();

// Get image ID
$image_id = intval(get('id', 0));

if ($image_id <= 0) {
    header('Location: list.php');
    exit();
}

// Fetch image details with related information
// FIXED: Changed a.prediction to a.classification and a.analyzed_at to a.processed_at
$query = "SELECT i.*, 
          s.specimen_number, s.specimen_type, s.collection_date,
          p.patient_id, p.first_name, p.surname, p.date_of_birth, p.ip_number, p.op_number, p.hospital,
          u.username as uploaded_by_name,
          a.analysis_id, a.classification, a.confidence_score, a.processed_at
          FROM images i
          LEFT JOIN specimens s ON i.specimen_id = s.specimen_id
          LEFT JOIN patients p ON i.patient_id = p.patient_id
          LEFT JOIN users u ON i.uploaded_by = u.user_id
          LEFT JOIN ai_analyses a ON i.image_id = a.image_id
          WHERE i.image_id = ?";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $image_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: list.php');
    exit();
}

$image = $result->fetch_assoc();
$stmt->close();

// Determine patient identifier to display
$patient_identifier = '';
if (!empty($image['ip_number'])) {
    $patient_identifier = $image['ip_number'] . ' (IP)';
} elseif (!empty($image['op_number'])) {
    $patient_identifier = $image['op_number'] . ' (OP)';
} else {
    $patient_identifier = 'PAT-' . str_pad($image['patient_id'], 6, '0', STR_PAD_LEFT);
}

require_once '../../includes/header.php';
//require_once '../../includes/navigation.php';
?>

<div class="container">
    <!-- Breadcrumb -->
    <div class="breadcrumb">
        <a href="list.php">Images</a> 
        <span class="separator">/</span>
        <span><?php echo htmlspecialchars($image['specimen_number']); ?></span>
    </div>

    <!-- Page Header -->
    <div class="page-header">
        <div>
            <h1>Image Details</h1>
            <p>Viewing image ID: #<?php echo $image['image_id']; ?></p>
        </div>
        <div class="header-actions">
            <a href="upload.php?specimen_id=<?php echo $image['specimen_id']; ?>" class="btn btn-primary">
                <span class="btn-icon">➕</span> Upload Another
            </a>
            <a href="delete.php?id=<?php echo $image_id; ?>" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this image?')">
                <span class="btn-icon">🗑️</span> Delete
            </a>
        </div>
    </div>

    <div class="view-layout">
        <!-- Left Column - Image Viewer -->
        <div class="image-viewer-section">
            <div class="image-viewer">
                <img src="<?php echo htmlspecialchars($image['storage_url']); ?>" 
                     alt="<?php echo htmlspecialchars($image['original_file_name']); ?>"
                     id="mainImage">
                <div class="image-controls">
                    <button onclick="zoomIn()" class="control-btn" title="Zoom In">🔍+</button>
                    <button onclick="zoomOut()" class="control-btn" title="Zoom Out">🔍-</button>
                    <button onclick="resetZoom()" class="control-btn" title="Reset">↺</button>
                    <a href="<?php echo htmlspecialchars($image['storage_url']); ?>" download class="control-btn" title="Download">⬇️</a>
                </div>
            </div>

            <!-- Image Metadata -->
            <div class="info-card">
                <h3>Image Information</h3>
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">File Name:</span>
                        <span class="info-value"><?php echo htmlspecialchars($image['original_file_name']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">File Size:</span>
                        <span class="info-value"><?php echo formatFileSize($image['file_size']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Dimensions:</span>
                        <span class="info-value"><?php echo $image['width']; ?> × <?php echo $image['height']; ?> px</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">File Type:</span>
                        <span class="info-value"><?php echo strtoupper(pathinfo($image['original_file_name'], PATHINFO_EXTENSION)); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Magnification:</span>
                        <span class="info-value"><?php echo htmlspecialchars($image['magnification']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Staining:</span>
                        <span class="info-value"><?php echo htmlspecialchars($image['staining']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Capture Device:</span>
                        <span class="info-value"><?php echo ucwords(str_replace('_', ' ', $image['capture_device'])); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Quality Score:</span>
                        <span class="info-value">
                            <span class="quality-badge quality-<?php echo ($image['quality_score'] >= 8) ? 'high' : (($image['quality_score'] >= 5) ? 'medium' : 'low'); ?>">
                                ⭐ <?php echo $image['quality_score']; ?>/10
                            </span>
                        </span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Uploaded By:</span>
                        <span class="info-value"><?php echo htmlspecialchars($image['uploaded_by_name']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Upload Date:</span>
                        <span class="info-value"><?php echo date('M d, Y h:i A', strtotime($image['created_at'])); ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column - Related Information -->
        <div class="related-info-section">
            <!-- Patient Information -->
            <div class="info-card">
                <h3>Patient Information</h3>
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Patient ID:</span>
                        <span class="info-value">
                            <a href="../patients/view.php?id=<?php echo $image['patient_id']; ?>">
                                #<?php echo $image['patient_id']; ?>
                            </a>
                        </span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Name:</span>
                        <span class="info-value"><?php echo htmlspecialchars($image['first_name'] . ' ' . $image['surname']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Age:</span>
                        <span class="info-value"><?php echo calculateAge($image['date_of_birth']); ?> years</span>
                    </div>
                </div>
                <a href="../patients/view.php?id=<?php echo $image['patient_id']; ?>" class="btn btn-outline btn-sm" style="margin-top: 15px;">
                    View Full Patient Record →
                </a>
            </div>

            <!-- Specimen Information -->
            <div class="info-card">
                <h3>Specimen Information</h3>
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Specimen ID:</span>
                        <span class="info-value">
                            <a href="../specimens/view.php?id=<?php echo $image['specimen_id']; ?>">
                                <?php echo htmlspecialchars($image['specimen_number']); ?>
                            </a>
                        </span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Type:</span>
                        <span class="info-value"><?php echo ucfirst(str_replace('_', ' ', $image['specimen_type'])); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Collection Date:</span>
                        <span class="info-value"><?php echo date('M d, Y', strtotime($image['collection_date'])); ?></span>
                    </div>
                </div>
                <a href="../specimens/view.php?id=<?php echo $image['specimen_id']; ?>" class="btn btn-outline btn-sm" style="margin-top: 15px;">
                    View Specimen Details →
                </a>
            </div>

            <!-- AI Analysis Results -->
            <div class="info-card">
                <h3>AI Analysis</h3>
                <?php if (!empty($image['analysis_id'])): ?>
                    <div class="analysis-result">
                        <div class="analysis-status status-completed">
                            ✓ Analysis Completed
                        </div>
                        <div class="info-grid" style="margin-top: 15px;">
                            <div class="info-item">
                                <span class="info-label">Classification:</span>
                                <span class="info-value">
                                    <strong><?php echo strtoupper(str_replace('_', ' ', $image['classification'])); ?></strong>
                                </span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Confidence:</span>
                                <span class="info-value">
                                    <div class="confidence-bar">
                                        <div class="confidence-fill" style="width: <?php echo ($image['confidence_score'] * 100); ?>%"></div>
                                    </div>
                                    <span><?php echo number_format($image['confidence_score'] * 100, 1); ?>%</span>
                                </span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Analyzed:</span>
                                <span class="info-value"><?php echo date('M d, Y h:i A', strtotime($image['processed_at'])); ?></span>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="analysis-result">
                        <div class="analysis-status status-pending">
                            ⏳ Pending Analysis
                        </div>
                        <p style="margin-top: 15px; color: #7f8c8d;">This image has not been analyzed yet.</p>
                        <button class="btn btn-primary btn-sm" style="margin-top: 15px;" onclick="alert('AI Analysis feature coming soon!')">
                            Run AI Analysis
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
.breadcrumb {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 20px;
    font-size: 14px;
}

.breadcrumb a {
    color: #3498db;
    text-decoration: none;
}

.breadcrumb a:hover {
    text-decoration: underline;
}

.separator {
    color: #95a5a6;
}

.view-layout {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 30px;
}

.image-viewer-section,
.related-info-section {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.image-viewer {
    background: white;
    border-radius: 8px;
    padding: 20px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    position: relative;
    overflow: hidden;
}

#mainImage {
    width: 100%;
    height: auto;
    border-radius: 4px;
    display: block;
    transition: transform 0.3s ease;
    cursor: zoom-in;
}

.image-controls {
    display: flex;
    gap: 10px;
    margin-top: 15px;
    justify-content: center;
}

.control-btn {
    padding: 10px 16px;
    background: white;
    border: 1px solid #ddd;
    border-radius: 4px;
    cursor: pointer;
    font-size: 16px;
    transition: all 0.3s ease;
    text-decoration: none;
    color: #2c3e50;
}

.control-btn:hover {
    background: #3498db;
    color: white;
    border-color: #3498db;
    transform: translateY(-2px);
}

.info-card {
    background: white;
    border-radius: 8px;
    padding: 20px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.info-card h3 {
    margin-bottom: 20px;
    color: #2c3e50;
    font-size: 18px;
    border-bottom: 2px solid #3498db;
    padding-bottom: 10px;
}

.info-grid {
    display: grid;
    gap: 12px;
}

.info-item {
    display: grid;
    grid-template-columns: 140px 1fr;
    gap: 10px;
    padding: 8px 0;
    border-bottom: 1px solid #ecf0f1;
}

.info-item:last-child {
    border-bottom: none;
}

.info-label {
    font-weight: 600;
    color: #7f8c8d;
    font-size: 14px;
}

.info-value {
    color: #2c3e50;
    font-size: 14px;
}

.info-value a {
    color: #3498db;
    text-decoration: none;
}

.info-value a:hover {
    text-decoration: underline;
}

.quality-badge {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
    color: white;
}

.quality-high { background: #27ae60; }
.quality-medium { background: #f39c12; }
.quality-low { background: #e74c3c; }

.analysis-result {
    padding: 15px;
    background: #f8f9fa;
    border-radius: 6px;
}

.analysis-status {
    padding: 10px 16px;
    border-radius: 6px;
    font-weight: 600;
    text-align: center;
}

.status-completed {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.status-pending {
    background: #fff3cd;
    color: #856404;
    border: 1px solid #ffeaa7;
}

.confidence-bar {
    width: 100%;
    height: 20px;
    background: #ecf0f1;
    border-radius: 10px;
    overflow: hidden;
    margin-bottom: 5px;
}

.confidence-fill {
    height: 100%;
    background: linear-gradient(to right, #3498db, #2ecc71);
    transition: width 0.5s ease;
}

@media (max-width: 968px) {
    .view-layout {
        grid-template-columns: 1fr;
    }
    
    .info-item {
        grid-template-columns: 1fr;
    }
    
    .info-label {
        font-weight: 700;
    }
}
</style>

<script>
let currentZoom = 1;
const mainImage = document.getElementById('mainImage');

function zoomIn() {
    currentZoom += 0.2;
    if (currentZoom > 3) currentZoom = 3;
    mainImage.style.transform = `scale(${currentZoom})`;
}

function zoomOut() {
    currentZoom -= 0.2;
    if (currentZoom < 0.5) currentZoom = 0.5;
    mainImage.style.transform = `scale(${currentZoom})`;
}

function resetZoom() {
    currentZoom = 1;
    mainImage.style.transform = 'scale(1)';
}

// Click to toggle zoom
mainImage.addEventListener('click', function() {
    if (currentZoom === 1) {
        zoomIn();
    } else {
        resetZoom();
    }
});
</script>

<?php require_once '../../includes/footer.php'; ?>