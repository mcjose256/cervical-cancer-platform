<?php
/**
 * Upload Images - BATCH UPLOAD
 * Upload multiple histopathology images for specimens at once
 * VERSION: Without auto_quality_score (works with current database)
 */

$pageTitle = "Upload Images";

require_once '../../config/database.php';
require_once '../../config/session.php';
require_once '../../includes/functions.php';

// Require login
requireLogin();

// Initialize variables
$errors = [];
$success_messages = [];

// Get specimen_id if passed from specimen view page
$preselected_specimen_id = intval(get('specimen_id', 0));

// Get list of specimens for dropdown
$specimens = $conn->query("SELECT s.specimen_id, s.specimen_number, s.specimen_type, p.first_name, p.surname 
                           FROM specimens s
                           LEFT JOIN patients p ON s.patient_id = p.patient_id
                           ORDER BY s.specimen_id DESC");

// Process form submission
if (isPost()) {
    $specimen_id = intval(post('specimen_id'));
    $magnification = sanitize(post('magnification'));
    $staining = sanitize(post('staining', 'H&E'));
    $capture_device = post('capture_device');
    
    // Validate required fields
    if (empty($specimen_id)) {
        $errors[] = 'Please select a specimen';
    } elseif (!isset($_FILES['images']) || empty($_FILES['images']['name'][0])) {
        $errors[] = 'Please select at least one image file';
    } else {
        // Get patient_id from specimen
        $spec_query = $conn->query("SELECT patient_id FROM specimens WHERE specimen_id = {$specimen_id}");
        if ($spec_query->num_rows === 0) {
            $errors[] = 'Invalid specimen selected';
        } else {
            $patient_id = $spec_query->fetch_assoc()['patient_id'];
            
            // Create upload directories if they don't exist
            $upload_dir = '../../uploads/images/';
            $thumbnail_dir = '../../uploads/thumbnails/';
            
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            if (!file_exists($thumbnail_dir)) {
                mkdir($thumbnail_dir, 0755, true);
            }
            
            $uploaded_count = 0;
            $failed_count = 0;
            
            // Process each uploaded file
            $total_files = count($_FILES['images']['name']);
            
            for ($i = 0; $i < $total_files; $i++) {
                // Check for upload errors
                if ($_FILES['images']['error'][$i] !== UPLOAD_ERR_OK) {
                    $failed_count++;
                    $errors[] = "Failed to upload file " . ($i + 1) . ": " . $_FILES['images']['name'][$i];
                    continue;
                }
                
                // Get file details
                $original_filename = $_FILES['images']['name'][$i];
                $tmp_name = $_FILES['images']['tmp_name'][$i];
                $file_size = $_FILES['images']['size'][$i];
                $mime_type = $_FILES['images']['type'][$i];
                
                // Validate file type
                $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/tiff'];
                $file_extension = strtolower(pathinfo($original_filename, PATHINFO_EXTENSION));
                
                if (!in_array($mime_type, $allowed_types) && !in_array($file_extension, ['jpg', 'jpeg', 'png', 'tif', 'tiff'])) {
                    $failed_count++;
                    $errors[] = "Invalid file type for {$original_filename}. Only JPG, PNG, and TIFF are allowed.";
                    continue;
                }
                
                // Validate file size (50MB max per file)
                $max_size = 50 * 1024 * 1024;
                if ($file_size > $max_size) {
                    $failed_count++;
                    $errors[] = "{$original_filename} exceeds 50MB limit.";
                    continue;
                }
                
                // Generate unique filename
                $new_filename = 'img_' . time() . '_' . uniqid() . '_' . $i . '.' . $file_extension;
                $upload_path = $upload_dir . $new_filename;
                
                // Move uploaded file
                if (move_uploaded_file($tmp_name, $upload_path)) {
                    // Get image dimensions
                    $image_info = @getimagesize($upload_path);
                    
                    if ($image_info === false) {
                        $failed_count++;
                        $errors[] = "{$original_filename} is not a valid image file.";
                        unlink($upload_path);
                        continue;
                    }
                    
                    $width = $image_info[0];
                    $height = $image_info[1];
                    
                    // Calculate quality score
                    $quality_score = calculateImageQuality($upload_path, $width, $height, $file_size);
                    
                    // Generate thumbnail
                    $thumbnail_filename = 'thumb_' . $new_filename;
                    $thumbnail_path = $thumbnail_dir . $thumbnail_filename;
                    $thumbnail_url = '/cervical_cancer_platform/uploads/thumbnails/' . $thumbnail_filename;
                    
                    if (function_exists('generateThumbnail')) {
                        generateThumbnail($upload_path, $thumbnail_path, 300, 300);
                    }
                    
                    // Storage path
                    $storage_url = '/cervical_cancer_platform/uploads/images/' . $new_filename;
                    
                    // Insert into database (WITHOUT auto_quality_score)
                    $stmt = $conn->prepare("INSERT INTO images (specimen_id, patient_id, file_name, original_file_name, file_size, file_type, width, height, magnification, staining, storage_url, thumbnail_url, uploaded_by, capture_device, capture_date, quality_score) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)");
                    
                    $uploaded_by = getCurrentUserId();
                    
                    $stmt->bind_param("iisssiiissssssi",
                        $specimen_id, $patient_id, $new_filename, $original_filename,
                        $file_size, $mime_type, $width, $height, $magnification,
                        $staining, $storage_url, $thumbnail_url, $uploaded_by, 
                        $capture_device, $quality_score
                    );
                    
                    if ($stmt->execute()) {
                        $image_id = $conn->insert_id;
                        $uploaded_count++;
                        
                        // Log activity
                        logActivity($conn, 'upload_image', 'image', $image_id, null, [
                            'specimen_id' => $specimen_id,
                            'file_name' => $new_filename,
                            'batch_upload' => true
                        ]);
                    } else {
                        $failed_count++;
                        $errors[] = "Database error for {$original_filename}: " . $conn->error;
                        
                        // Delete uploaded files if database insert fails
                        if (file_exists($upload_path)) {
                            unlink($upload_path);
                        }
                        if (file_exists($thumbnail_path)) {
                            unlink($thumbnail_path);
                        }
                    }
                    
                    if (isset($stmt)) {
                        $stmt->close();
                    }
                } else {
                    $failed_count++;
                    $errors[] = "Failed to move uploaded file: {$original_filename}";
                }
            }
            
            // Display results
            if ($uploaded_count > 0) {
                $success_messages[] = "✓ Successfully uploaded {$uploaded_count} image(s)!";
            }
            
            if ($failed_count > 0) {
                $success_messages[] = "⚠ {$failed_count} image(s) failed to upload.";
            }
            
            // Redirect after 3 seconds if all successful
            if ($uploaded_count > 0 && $failed_count === 0) {
                header("refresh:3;url=list.php");
            }
        }
    }
}

/**
 * Calculate automatic image quality score
 */
function calculateImageQuality($image_path, $width, $height, $file_size) {
    $score = 5; // Start at medium
    
    // Resolution check (higher resolution = better quality)
    $total_pixels = $width * $height;
    
    if ($total_pixels >= 4000000) { // 4MP+
        $score += 2;
    } elseif ($total_pixels >= 2000000) { // 2MP+
        $score += 1;
    } elseif ($total_pixels < 500000) { // Less than 0.5MP
        $score -= 2;
    }
    
    // File size check (compression quality indicator)
    $size_per_pixel = $file_size / $total_pixels;
    
    if ($size_per_pixel > 0.5) { // Good compression
        $score += 1;
    } elseif ($size_per_pixel < 0.1) { // Over-compressed
        $score -= 1;
    }
    
    // Aspect ratio check
    $aspect_ratio = max($width, $height) / min($width, $height);
    if ($aspect_ratio > 3) { // Very narrow/wide
        $score -= 1;
    }
    
    // Ensure score is 1-10
    return max(1, min(10, $score));
}

require_once '../../includes/header.php';
?>

<div class="container">
    <div class="form-container" style="max-width: 900px;">
        <div class="form-header">
            <h2>📤 Upload Histopathology Images (Batch)</h2>
            <p>Upload multiple images at once - up to 10 images per batch</p>
        </div>
        
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <h4>⚠ Upload Errors:</h4>
                <ul style="margin: 10px 0 0 20px;">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($success_messages)): ?>
            <div class="alert alert-success">
                <?php foreach ($success_messages as $message): ?>
                    <p style="margin: 5px 0;"><?php echo htmlspecialchars($message); ?></p>
                <?php endforeach; ?>
                <?php if ($failed_count === 0): ?>
                    <p style="margin-top: 10px; font-style: italic;">Redirecting to image list in 3 seconds...</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="" enctype="multipart/form-data" id="uploadForm">
            <!-- Specimen Selection -->
            <div class="form-section">
                <h3 class="form-section-title">Specimen Selection</h3>
                
                <div class="form-group">
                    <label>Select Specimen <span class="required">*</span></label>
                    <select name="specimen_id" class="form-control" required>
                        <option value="">-- Select Specimen --</option>
                        <?php if ($specimens && $specimens->num_rows > 0): ?>
                            <?php while ($specimen = $specimens->fetch_assoc()): ?>
                                <option value="<?php echo $specimen['specimen_id']; ?>"
                                    <?php echo ($preselected_specimen_id == $specimen['specimen_id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($specimen['specimen_number']); ?> - 
                                    <?php echo htmlspecialchars($specimen['first_name'] . ' ' . $specimen['surname']); ?> 
                                    (<?php echo ucfirst(str_replace('_', ' ', $specimen['specimen_type'])); ?>)
                                </option>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </select>
                </div>
            </div>
            
            <!-- Multiple Image Upload -->
            <div class="form-section">
                <h3 class="form-section-title">📸 Select Multiple Images</h3>
                
                <div class="form-group">
                    <label>Upload Images <span class="required">*</span></label>
                    <div class="file-upload-area" id="fileUploadArea">
                        <input type="file" 
                               name="images[]" 
                               id="imageFiles" 
                               accept="image/jpeg,image/jpg,image/png,image/tiff" 
                               multiple 
                               required 
                               hidden>
                        <div class="upload-icon">📁</div>
                        <p class="upload-text">Click to select multiple images or drag & drop here</p>
                        <p class="upload-subtext">You can select up to 10 images at once (Max 50MB each)</p>
                        <p class="upload-subtext">Supported: JPG, PNG, TIFF</p>
                    </div>
                </div>
                
                <!-- Multiple Image Previews -->
                <div id="multipleImagePreviews" class="multiple-previews" style="display: none;"></div>
            </div>
            
            <!-- Shared Image Details -->
            <div class="form-section">
                <h3 class="form-section-title">Image Details (Applied to All)</h3>
                <p style="color: #718096; font-size: 0.875rem; margin-bottom: 1rem;">
                    These settings will be applied to all uploaded images in this batch.
                </p>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Magnification</label>
                        <select name="magnification" class="form-control">
                            <option value="">Select Magnification</option>
                            <option value="20x" selected>20x</option>
                            <option value="40x">40x</option>
                            <option value="100x">100x</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Staining Type <span class="required">*</span></label>
                        <select name="staining" class="form-control" required>
                            <option value="H&E" selected>H&E (Hematoxylin & Eosin)</option>
                            <option value="Pap">Pap Stain</option>
                            <option value="PAS">PAS (Periodic Acid-Schiff)</option>
                            <option value="IHC">Immunohistochemistry (IHC)</option>
                            <option value="other">Other Stain</option>
                        </select>
                        <span class="help-text">Standard: H&E for cervical biopsies</span>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Capture Device <span class="required">*</span></label>
                        <select name="capture_device" class="form-control" required>
                            <option value="">Select Device</option>
                            <option value="mobile_camera">Mobile Camera</option>
                            <option value="digital_microscope" selected>Digital Microscope</option>
                            <option value="whole_slide_scanner">Whole Slide Scanner</option>
                            <option value="dslr_camera">DSLR Camera</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>📊 Quality Score</label>
                        <div class="quality-info-box">
                            <p><strong>✨ Auto-Calculated</strong></p>
                            <p style="font-size: 0.875rem; margin: 5px 0 0 0;">
                                Quality will be automatically calculated based on resolution, file size, and aspect ratio for each image.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Form Actions -->
            <div class="form-actions">
                <button type="submit" class="btn btn-primary" id="submitBtn">
                    <span class="btn-icon">⬆</span> Upload All Images
                </button>
                <button type="reset" class="btn btn-secondary" onclick="resetForm()">
                    <span class="btn-icon">↺</span> Reset Form
                </button>
                <a href="list.php" class="btn btn-outline">
                    <span class="btn-icon">✕</span> Cancel
                </a>
            </div>
        </form>
    </div>
</div>

<style>
/* File Upload Area */
.file-upload-area {
    border: 3px dashed #3498db;
    border-radius: 12px;
    padding: 50px 30px;
    text-align: center;
    cursor: pointer;
    transition: all 0.3s ease;
    background: linear-gradient(135deg, #f8f9fa 0%, #e3f2fd 100%);
}

.file-upload-area:hover {
    background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
    border-color: #2980b9;
    transform: scale(1.01);
}

.file-upload-area.dragover {
    background: linear-gradient(135deg, #bbdefb 0%, #90caf9 100%);
    border-color: #1976d2;
    transform: scale(1.02);
}

.upload-icon {
    font-size: 64px;
    margin-bottom: 15px;
}

.upload-text {
    font-size: 18px;
    color: #2c3e50;
    margin-bottom: 8px;
    font-weight: 600;
}

.upload-subtext {
    font-size: 14px;
    color: #7f8c8d;
    margin: 5px 0;
}

/* Multiple Image Previews */
.multiple-previews {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
    gap: 1rem;
    margin-top: 1.5rem;
    padding: 1rem;
    background: #f8f9fa;
    border-radius: 8px;
    border: 2px solid #27ae60;
}

.image-preview-item {
    position: relative;
    background: white;
    border-radius: 8px;
    padding: 8px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    transition: transform 0.2s;
}

.image-preview-item:hover {
    transform: translateY(-3px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

.image-preview-item img {
    width: 100%;
    height: 140px;
    object-fit: cover;
    border-radius: 6px;
    margin-bottom: 8px;
}

.preview-info {
    font-size: 11px;
    color: #4a5568;
    margin: 5px 0;
}

.preview-info strong {
    color: #2d3748;
    display: block;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.quality-badge {
    position: absolute;
    top: 12px;
    right: 12px;
    background: rgba(0,0,0,0.7);
    color: white;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 11px;
    font-weight: bold;
}

.quality-high { background: #27ae60 !important; }
.quality-medium { background: #f39c12 !important; }
.quality-low { background: #e74c3c !important; }

.remove-btn {
    position: absolute;
    top: 12px;
    left: 12px;
    background: #e74c3c;
    color: white;
    border: none;
    padding: 4px 8px;
    border-radius: 4px;
    cursor: pointer;
    font-size: 11px;
    font-weight: bold;
}

.remove-btn:hover {
    background: #c0392b;
}

.quality-info-box {
    padding: 1rem;
    background: #e8f5e9;
    border-left: 4px solid #4caf50;
    border-radius: 6px;
}

.quality-info-box p {
    margin: 0;
    color: #2d3748;
}

/* Button Icons */
.btn-icon {
    margin-right: 6px;
    font-size: 16px;
}

/* Loading State */
.uploading {
    position: relative;
    pointer-events: none;
    opacity: 0.7;
}

.uploading::after {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    width: 40px;
    height: 40px;
    margin: -20px 0 0 -20px;
    border: 4px solid #f3f3f3;
    border-top: 4px solid #3498db;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

@media (max-width: 768px) {
    .multiple-previews {
        grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
    }
}
</style>

<script>
// File upload handling
const fileUploadArea = document.getElementById('fileUploadArea');
const imageFiles = document.getElementById('imageFiles');
const previewsContainer = document.getElementById('multipleImagePreviews');
const uploadForm = document.getElementById('uploadForm');
const submitBtn = document.getElementById('submitBtn');

let selectedFiles = [];

// Click to upload
fileUploadArea.addEventListener('click', () => {
    imageFiles.click();
});

// Drag and drop events
fileUploadArea.addEventListener('dragover', (e) => {
    e.preventDefault();
    fileUploadArea.classList.add('dragover');
});

fileUploadArea.addEventListener('dragleave', () => {
    fileUploadArea.classList.remove('dragover');
});

fileUploadArea.addEventListener('drop', (e) => {
    e.preventDefault();
    fileUploadArea.classList.remove('dragover');
    
    const files = e.dataTransfer.files;
    if (files.length > 0) {
        handleFiles(files);
    }
});

// File input change
imageFiles.addEventListener('change', (e) => {
    if (e.target.files.length > 0) {
        handleFiles(e.target.files);
    }
});

// Handle selected files
function handleFiles(files) {
    // Limit to 10 images
    const maxFiles = 10;
    const filesToAdd = Math.min(files.length, maxFiles - selectedFiles.length);
    
    if (files.length + selectedFiles.length > maxFiles) {
        alert(`You can only upload up to ${maxFiles} images at once. Only the first ${filesToAdd} will be added.`);
    }
    
    for (let i = 0; i < filesToAdd; i++) {
        const file = files[i];
        
        // Validate file type
        const validTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/tiff'];
        const fileExtension = file.name.split('.').pop().toLowerCase();
        
        if (!validTypes.includes(file.type) && !['jpg', 'jpeg', 'png', 'tif', 'tiff'].includes(fileExtension)) {
            alert(`${file.name}: Invalid file type. Only JPG, PNG, and TIFF are allowed.`);
            continue;
        }
        
        // Validate file size (50MB max)
        const maxSize = 50 * 1024 * 1024;
        if (file.size > maxSize) {
            alert(`${file.name}: File exceeds 50MB limit.`);
            continue;
        }
        
        selectedFiles.push(file);
    }
    
    // Update file input
    const dt = new DataTransfer();
    selectedFiles.forEach(file => dt.items.add(file));
    imageFiles.files = dt.files;
    
    displayPreviews();
}

// Display previews
function displayPreviews() {
    previewsContainer.innerHTML = '';
    
    if (selectedFiles.length === 0) {
        fileUploadArea.style.display = 'block';
        previewsContainer.style.display = 'none';
        return;
    }
    
    fileUploadArea.style.display = 'none';
    previewsContainer.style.display = 'grid';
    
    selectedFiles.forEach((file, index) => {
        const reader = new FileReader();
        
        reader.onload = (e) => {
            // Calculate quality estimate
            const img = new Image();
            img.onload = function() {
                const pixels = img.width * img.height;
                const sizePerPixel = file.size / pixels;
                
                let quality = 5;
                if (pixels >= 4000000) quality += 2;
                else if (pixels >= 2000000) quality += 1;
                else if (pixels < 500000) quality -= 2;
                
                if (sizePerPixel > 0.5) quality += 1;
                else if (sizePerPixel < 0.1) quality -= 1;
                
                quality = Math.max(1, Math.min(10, quality));
                
                const qualityClass = quality >= 8 ? 'quality-high' : (quality >= 5 ? 'quality-medium' : 'quality-low');
                
                const preview = document.createElement('div');
                preview.className = 'image-preview-item';
                preview.innerHTML = `
                    <button type="button" class="remove-btn" onclick="removeImage(${index})">✕</button>
                    <div class="quality-badge ${qualityClass}">${quality}/10</div>
                    <img src="${e.target.result}" alt="Preview ${index + 1}">
                    <div class="preview-info">
                        <strong>${file.name}</strong>
                        <span>${(file.size / (1024 * 1024)).toFixed(2)} MB</span>
                    </div>
                `;
                previewsContainer.appendChild(preview);
            };
            img.src = e.target.result;
        };
        
        reader.readAsDataURL(file);
    });
    
    // Update submit button text
    submitBtn.innerHTML = `<span class="btn-icon">⬆</span> Upload ${selectedFiles.length} Image${selectedFiles.length > 1 ? 's' : ''}`;
}

// Remove image
function removeImage(index) {
    selectedFiles.splice(index, 1);
    
    // Update file input
    const dt = new DataTransfer();
    selectedFiles.forEach(file => dt.items.add(file));
    imageFiles.files = dt.files;
    
    displayPreviews();
}

// Reset form
function resetForm() {
    selectedFiles = [];
    imageFiles.value = '';
    previewsContainer.innerHTML = '';
    fileUploadArea.style.display = 'block';
    previewsContainer.style.display = 'none';
    submitBtn.innerHTML = '<span class="btn-icon">⬆</span> Upload All Images';
}

// Form submission with loading state
uploadForm.addEventListener('submit', (e) => {
    if (!imageFiles.files.length) {
        e.preventDefault();
        alert('Please select at least one image file');
        return false;
    }
    
    // Add loading state
    submitBtn.disabled = true;
    submitBtn.innerHTML = `<span class="btn-icon">⏳</span> Uploading ${selectedFiles.length} image(s)...`;
    uploadForm.classList.add('uploading');
});
</script>

<?php require_once '../../includes/footer.php'; ?>