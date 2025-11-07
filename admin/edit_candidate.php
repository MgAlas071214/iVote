<?php
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/security.php';
require_once '../includes/file_upload.php';

// Require admin access
requireAdmin();

$pdo = getDBConnection();
$candidateId = $_GET['id'] ?? 0;

$error = '';
$success = '';
$candidate = null;

// Get candidate data with position and election info
if ($candidateId) {
    $stmt = $pdo->prepare("
        SELECT c.*, e.title as election_title, p.name as position_name 
        FROM candidates c
        JOIN elections e ON c.election_id = e.id
        JOIN positions p ON c.position_id = p.id
        WHERE c.id = ?
    ");
    $stmt->execute([$candidateId]);
    $candidate = $stmt->fetch();
    
    if (!$candidate) {
        header('Location: candidates.php');
        exit;
    }
}

// Get elections for dropdown
$stmt = $pdo->prepare("SELECT id, title FROM elections ORDER BY title");
$stmt->execute();
$elections = $stmt->fetchAll();

// Get positions for the current election
$positions = [];
if ($candidate) {
    $stmt = $pdo->prepare("SELECT id, name, description FROM positions WHERE election_id = ? ORDER BY display_order");
    $stmt->execute([$candidate['election_id']]);
    $positions = $stmt->fetchAll();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!SecurityHelper::validateCSRFToken($_POST['csrf_token'] ?? '')) {
        SecurityLogger::log('csrf_violation', ['action' => 'edit_candidate', 'candidate_id' => $candidateId]);
        $error = "Security token validation failed.";
    } else {
        // Sanitize input
        $name = InputValidator::sanitizeString($_POST['name'] ?? '');
        $description = InputValidator::sanitizeString($_POST['description'] ?? '');
        $election_id = $_POST['election_id'] ?? 0;
        $position_id = $_POST['position_id'] ?? 0;
        $college = InputValidator::sanitizeString($_POST['college'] ?? '');
        $year_section = InputValidator::sanitizeString($_POST['year_section'] ?? '');
        $platform = InputValidator::sanitizeString($_POST['platform'] ?? '');
        $slogan = InputValidator::sanitizeString($_POST['slogan'] ?? '');
        
        // Validation
        if (empty($name) || empty($election_id) || empty($position_id)) {
            $error = 'Please fill in all required fields.';
        } elseif (strlen($name) < 2) {
            $error = 'Candidate name must be at least 2 characters long.';
        } else {
            // Handle file upload
            $photo = $candidate['photo']; // Keep existing photo by default
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $uploadResult = SecureFileUpload::uploadImage($_FILES['photo'], 'candidates');
                if ($uploadResult['success']) {
                    // Delete old photo if it exists
                    if (!empty($candidate['photo'])) {
                        SecureFileUpload::deleteFile($candidate['photo'], 'candidates');
                    }
                    $photo = $uploadResult['filename'];
                } else {
                    $error = $uploadResult['error'];
                }
            }
        
        if (empty($error)) {
            // Check for duplicate candidate scoped by position and section (excluding current candidate)
            $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM candidates WHERE election_id = ? AND position_id = ? AND name = ? AND COALESCE(college, '') = COALESCE(?, '') AND COALESCE(year_section, '') = COALESCE(?, '') AND id != ?");
            $checkStmt->execute([$election_id, $position_id, $name, $college, $year_section, $candidateId]);
            $duplicateCount = $checkStmt->fetchColumn();
            
            if ($duplicateCount > 0) {
                $error = 'A candidate with this name already exists for this position and section.';
            } else {
                $stmt = $pdo->prepare("
                    UPDATE candidates SET 
                        election_id = ?, 
                        position_id = ?,
                        name = ?, 
                        description = ?, 
                        college = ?,
                        year_section = ?,
                        platform = ?,
                        slogan = ?,
                        photo = ?
                    WHERE id = ?
                ");
                
                if ($stmt->execute([$election_id, $position_id, $name, $description, $college, $year_section, $platform, $slogan, $photo, $candidateId])) {
                    $success = 'Candidate updated successfully!';
                    
                    // Refresh candidate data
                    $stmt = $pdo->prepare("
                        SELECT c.*, e.title as election_title, p.name as position_name 
                        FROM candidates c
                        JOIN elections e ON c.election_id = e.id
                        JOIN positions p ON c.position_id = p.id
                        WHERE c.id = ?
                    ");
                    $stmt->execute([$candidateId]);
                    $candidate = $stmt->fetch();
                    
                    // Refresh positions for the updated election
                    $stmt = $pdo->prepare("SELECT id, name, description FROM positions WHERE election_id = ? ORDER BY display_order");
                    $stmt->execute([$candidate['election_id']]);
                    $positions = $stmt->fetchAll();
                } else {
                    $error = 'Failed to update candidate. Please try again.';
                }
            }
        }
    }
}

$pageTitle = "Edit Candidate";
$isAdmin = true;
include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <h2><i class="fas fa-user-edit me-2"></i>Edit Candidate</h2>
        <p class="text-muted">Update candidate information for <strong><?php echo htmlspecialchars($candidate['election_title'] ?? ''); ?></strong></p>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="alert alert-success">
        <?php echo htmlspecialchars($success); ?>
        <br>
        <a href="candidates.php" class="btn btn-sm btn-primary mt-2">Back to Candidates</a>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-edit me-2"></i>Candidate Information</h5>
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
                    <?php echo SecurityHelper::generateCSRFToken(); ?>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="name" class="form-label">Candidate Name *</label>
                            <input type="text" class="form-control" id="name" name="name" 
                                   value="<?php echo htmlspecialchars($candidate['name'] ?? ''); ?>" 
                                   required minlength="2">
                            <div class="invalid-feedback">
                                Please enter a valid candidate name (at least 2 characters).
                            </div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="election_id" class="form-label">Election *</label>
                            <select class="form-select" id="election_id" name="election_id" required onchange="loadPositions()">
                                <option value="">Select Election</option>
                                <?php foreach ($elections as $election): ?>
                                <option value="<?php echo $election['id']; ?>" 
                                        <?php echo $candidate['election_id'] == $election['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($election['title']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback">
                                Please select an election.
                            </div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="position_id" class="form-label">Position *</label>
                            <select class="form-select" id="position_id" name="position_id" required>
                                <option value="">Select Position</option>
                                <?php foreach ($positions as $position): ?>
                                <option value="<?php echo $position['id']; ?>" 
                                        <?php echo $candidate['position_id'] == $position['id'] ? 'selected' : ''; ?>
                                        data-description="<?php echo htmlspecialchars($position['description']); ?>">
                                    <?php echo htmlspecialchars($position['name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback">
                                Please select a position.
                            </div>
                            <div id="position-info" class="form-text"></div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="college" class="form-label">College</label>
                        <select class="form-select" id="college" name="college" required>
                            <option value="">Select college</option>
                            <option value="CA" <?php echo (($candidate['college'] ?? '') === 'CA') ? 'selected' : ''; ?>>College of Agriculture (CA)</option>
                            <option value="CBEA" <?php echo (($candidate['college'] ?? '') === 'CBEA') ? 'selected' : ''; ?>>College of Business, Entrepreneurship and Accountancy (CBEA)</option>
                            <option value="CCJE" <?php echo (($candidate['college'] ?? '') === 'CCJE') ? 'selected' : ''; ?>>College of Criminal Justice Education (CCJE)</option>
                            <option value="CHM" <?php echo (($candidate['college'] ?? '') === 'CHM') ? 'selected' : ''; ?>>College of Hospitality Management (CHM)</option>
                            <option value="CICS" <?php echo (($candidate['college'] ?? '') === 'CICS') ? 'selected' : ''; ?>>College of Information and Computing Sciences (CICS)</option>
                            <option value="CTED" <?php echo (($candidate['college'] ?? '') === 'CTED') ? 'selected' : ''; ?>>College of Teacher Education (CTED)</option>
                            </select>
                            <div class="invalid-feedback">
                                Please select a college.
                            </div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="year_section" class="form-label">Year & Section</label>
                            <select class="form-select" id="year_section" name="year_section" required>
                                <option value="">Select year and section</option>
                                <option value="1st Year - A" <?php echo (($candidate['year_section'] ?? '') === '1st Year - A') ? 'selected' : ''; ?>>1st Year - A</option>
                                <option value="1st Year - B" <?php echo (($candidate['year_section'] ?? '') === '1st Year - B') ? 'selected' : ''; ?>>1st Year - B</option>
                                <option value="1st Year - C" <?php echo (($candidate['year_section'] ?? '') === '1st Year - C') ? 'selected' : ''; ?>>1st Year - C</option>
                                <option value="2nd Year - A" <?php echo (($candidate['year_section'] ?? '') === '2nd Year - A') ? 'selected' : ''; ?>>2nd Year - A</option>
                                <option value="2nd Year - B" <?php echo (($candidate['year_section'] ?? '') === '2nd Year - B') ? 'selected' : ''; ?>>2nd Year - B</option>
                                <option value="2nd Year - C" <?php echo (($candidate['year_section'] ?? '') === '2nd Year - C') ? 'selected' : ''; ?>>2nd Year - C</option>
                                <option value="3rd Year - A" <?php echo (($candidate['year_section'] ?? '') === '3rd Year - A') ? 'selected' : ''; ?>>3rd Year - A</option>
                                <option value="3rd Year - B" <?php echo (($candidate['year_section'] ?? '') === '3rd Year - B') ? 'selected' : ''; ?>>3rd Year - B</option>
                                <option value="3rd Year - C" <?php echo (($candidate['year_section'] ?? '') === '3rd Year - C') ? 'selected' : ''; ?>>3rd Year - C</option>
                                <option value="4th Year - A" <?php echo (($candidate['year_section'] ?? '') === '4th Year - A') ? 'selected' : ''; ?>>4th Year - A</option>
                                <option value="4th Year - B" <?php echo (($candidate['year_section'] ?? '') === '4th Year - B') ? 'selected' : ''; ?>>4th Year - B</option>
                                <option value="4th Year - C" <?php echo (($candidate['year_section'] ?? '') === '4th Year - C') ? 'selected' : ''; ?>>4th Year - C</option>
                            </select>
                            <div class="invalid-feedback">
                                Please select your year and section.
                            </div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="slogan" class="form-label">Campaign Slogan</label>
                            <input type="text" class="form-control" id="slogan" name="slogan" 
                                   value="<?php echo htmlspecialchars($candidate['slogan'] ?? ''); ?>" 
                                   placeholder="e.g., Leadership for Change">
                        </div>
                        
                        <div class="col-md-12 mb-3">
                            <label for="platform" class="form-label">Platform/Agenda</label>
                            <textarea class="form-control" id="platform" name="platform" 
                                      rows="4" placeholder="Describe the candidate's platform, goals, and what they plan to achieve..."><?php echo htmlspecialchars($candidate['platform'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="col-md-12 mb-3">
                            <label for="description" class="form-label">Additional Description</label>
                            <textarea class="form-control" id="description" name="description" 
                                      rows="3" placeholder="Additional information about the candidate's background and qualifications..."><?php echo htmlspecialchars($candidate['description'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="photo" class="form-label">Photo (Optional)</label>
                            <input type="file" class="form-control file-input" id="photo" name="photo" 
                                   accept="image/*">
                            <div class="form-text">
                                Supported formats: JPG, PNG, GIF (Max 2MB)
                            </div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <?php if ($candidate['photo']): ?>
                                <label class="form-label">Current Photo</label>
                                <div>
                                    <img src="../uploads/candidates/<?php echo htmlspecialchars($candidate['photo']); ?>" 
                                         alt="<?php echo htmlspecialchars($candidate['name']); ?>" 
                                         class="img-thumbnail" style="max-width: 150px;">
                                </div>
                            <?php endif; ?>
                            <div id="imagePreview" class="mt-3" style="display: none;">
                                <img id="preview" src="" alt="Preview" class="img-thumbnail" style="max-width: 150px;">
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Update Candidate
                        </button>
                        <a href="candidates.php" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-2"></i>Back to Candidates
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h6><i class="fas fa-info-circle me-2"></i>Current Details</h6>
            </div>
            <div class="card-body">
                <p><strong>Election:</strong> <?php echo htmlspecialchars($candidate['election_title'] ?? ''); ?></p>
                <p><strong>Position:</strong> <?php echo htmlspecialchars($candidate['position_name'] ?? ''); ?></p>
                <?php if ($candidate['college']): ?>
                        <p><strong>College:</strong> <?php echo htmlspecialchars($candidate['college']); ?></p>
                <?php endif; ?>
                <?php if ($candidate['year_section']): ?>
                    <p><strong>Year & Section:</strong> <?php echo htmlspecialchars($candidate['year_section']); ?></p>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="card mt-3">
            <div class="card-header">
                <h6><i class="fas fa-lightbulb me-2"></i>Guidelines</h6>
            </div>
            <div class="card-body">
                <ul class="list-unstyled">
                    <li class="mb-2">
                        <i class="fas fa-check text-success me-2"></i>
                        Use clear, professional names
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-check text-success me-2"></i>
                        Select appropriate position
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-check text-success me-2"></i>
                        Provide detailed platform
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-check text-success me-2"></i>
                        Upload high-quality photos
                    </li>
                </ul>
            </div>
        </div>
        
        <div class="card mt-3">
            <div class="card-header">
                <h6><i class="fas fa-exclamation-triangle me-2"></i>Important</h6>
            </div>
            <div class="card-body">
                <p class="small text-muted">
                    <strong>Duplicate Names Policy:</strong><br>
                    • Names must be unique within a position for the same college/year section<br>
                    • Same names are allowed across different college/year sections<br>
                    • Changing election will reset position selection
                </p>
            </div>
        </div>
    </div>
</div>

<script>
// Load positions based on selected election
function loadPositions() {
    const electionId = document.getElementById('election_id').value;
    const positionSelect = document.getElementById('position_id');
    const positionInfo = document.getElementById('position-info');
    
    // Clear current options
    positionSelect.innerHTML = '<option value="">Loading...</option>';
    positionInfo.textContent = '';
    
    if (electionId) {
        fetch(`get_positions.php?election_id=${electionId}`)
            .then(response => response.json())
            .then(positions => {
                positionSelect.innerHTML = '<option value="">Select Position</option>';
                positions.forEach(position => {
                    const option = document.createElement('option');
                    option.value = position.id;
                    option.textContent = position.name;
                    option.setAttribute('data-description', position.description || '');
                    positionSelect.appendChild(option);
                });
            })
            .catch(error => {
                console.error('Error loading positions:', error);
                positionSelect.innerHTML = '<option value="">Error loading positions</option>';
            });
    } else {
        positionSelect.innerHTML = '<option value="">Select Election First</option>';
    }
}

// Show position description
document.getElementById('position_id').addEventListener('change', function() {
    const selectedOption = this.options[this.selectedIndex];
    const description = selectedOption.getAttribute('data-description');
    const positionInfo = document.getElementById('position-info');
    
    if (description) {
        positionInfo.textContent = description;
        positionInfo.className = 'form-text text-info';
    } else {
        positionInfo.textContent = '';
    }
});

// Image preview functionality
document.getElementById('photo').addEventListener('change', function() {
    const file = this.files[0];
    const preview = document.getElementById('preview');
    const previewContainer = document.getElementById('imagePreview');
    
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            previewContainer.style.display = 'block';
        };
        reader.readAsDataURL(file);
    } else {
        previewContainer.style.display = 'none';
    }
});

// Form validation
document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('.needs-validation');
    
    form.addEventListener('submit', function(event) {
        if (!form.checkValidity()) {
            event.preventDefault();
            event.stopPropagation();
        }
        form.classList.add('was-validated');
    });
    
    // Show initial position description if available
    const positionSelect = document.getElementById('position_id');
    if (positionSelect.value) {
        const selectedOption = positionSelect.options[positionSelect.selectedIndex];
        const description = selectedOption.getAttribute('data-description');
        const positionInfo = document.getElementById('position-info');
        
        if (description) {
            positionInfo.textContent = description;
            positionInfo.className = 'form-text text-info';
        }
    }
});
</script>

<?php include '../includes/footer.php'; ?>
