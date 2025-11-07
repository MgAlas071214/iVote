<?php
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/security.php';
require_once '../includes/file_upload.php';

// Require admin access
requireAdmin();

$pdo = getDBConnection();
$electionId = $_GET['election_id'] ?? 0;

$error = '';
$success = '';

// Get elections for dropdown
try {
    $stmt = $pdo->prepare("SELECT id, title FROM elections ORDER BY title");
    $stmt->execute();
    $elections = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = 'Error loading elections: ' . $e->getMessage();
    $elections = [];
}

// Get positions for selected election
$positions = [];
if ($electionId) {
    try {
        $stmt = $pdo->prepare("SELECT id, name, description FROM positions WHERE election_id = ? ORDER BY display_order");
        $stmt->execute([$electionId]);
        $positions = $stmt->fetchAll();
    } catch (PDOException $e) {
        $error = 'Error loading positions: ' . $e->getMessage();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!SecurityHelper::validateCSRFToken($_POST['csrf_token'] ?? '')) {
        SecurityLogger::log('csrf_violation', ['action' => 'add_candidate']);
        $error = "Security token validation failed.";
    } else {
        // Sanitize input
        $name = InputValidator::sanitizeString($_POST['name'] ?? '');
        $college = InputValidator::sanitizeString($_POST['college'] ?? '');
        $year_section = InputValidator::sanitizeString($_POST['year_section'] ?? '');
        $platform = InputValidator::sanitizeString($_POST['platform'] ?? '');
        $slogan = InputValidator::sanitizeString($_POST['slogan'] ?? '');
        $election_id = InputValidator::sanitizeInt($_POST['election_id'] ?? 0);
        $position_id = InputValidator::sanitizeInt($_POST['position_id'] ?? 0);
        
        // Validation
        if (empty($name) || empty($election_id) || empty($position_id)) {
            $error = 'Please fill in all required fields.';
        } elseif (strlen($name) < 2) {
            $error = 'Candidate name must be at least 2 characters long.';
        } else {
            // Handle file upload
            $photo = '';
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $uploadResult = SecureFileUpload::uploadImage($_FILES['photo'], 'candidates');
                if ($uploadResult['success']) {
                    $photo = $uploadResult['filename'];
                } else {
                    $error = $uploadResult['error'];
                }
            }
        
            if (empty($error)) {
                // Ensure the selected position belongs to the selected election
                $posValidStmt = $pdo->prepare("SELECT COUNT(*) FROM positions WHERE id = ? AND election_id = ?");
                $posValidStmt->execute([$position_id, $election_id]);
                if ($posValidStmt->fetchColumn() == 0) {
                    $error = 'Selected position does not belong to the selected election.';
                }

                // Check for duplicate candidate considering college/year_section to allow same names across different sections
                $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM candidates WHERE election_id = ? AND position_id = ? AND BINARY name = ? AND COALESCE(college, '') = COALESCE(?, '') AND COALESCE(year_section, '') = COALESCE(?, '')");
                $checkStmt->execute([$election_id, $position_id, $name, $college, $year_section]);
                // Bypass duplicate name restriction per admin request
                $duplicateCount = 0;
                
                if ($duplicateCount > 0) {
                    $error = 'A candidate with this name already exists for this position and section.';
                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO candidates (election_id, position_id, name, college, year_section, photo, platform, slogan) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    
                    if ($stmt->execute([$election_id, $position_id, $name, $college, $year_section, $photo, $platform, $slogan])) {
                        $success = 'Candidate added successfully!';
                        
                        // Clear form if adding to specific election
                        if ($electionId) {
                            $_POST = [];
                        }
                    } else {
                        $error = 'Failed to add candidate. Please try again.';
                    }
                }
            }
        }
    }
}

$pageTitle = "Add Candidate";
$isAdmin = true;
include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <h2><i class="fas fa-user-plus me-2"></i>Add Candidate</h2>
        <p class="text-muted">Add new candidates to election positions.</p>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="alert alert-success">
        <?php echo htmlspecialchars($success); ?>
        <br>
        <a href="candidates.php" class="btn btn-sm btn-primary mt-2">View All Candidates</a>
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
                    <?php echo SecurityHelper::csrfTokenField(); ?>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="election_id" class="form-label">Election *</label>
                            <select class="form-select" id="election_id" name="election_id" required onchange="loadPositions()">
                                <option value="">Select Election</option>
                                <?php foreach ($elections as $election): ?>
                                <option value="<?php echo $election['id']; ?>" 
                                        <?php echo ($_POST['election_id'] ?? $electionId) == $election['id'] ? 'selected' : ''; ?>>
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
                                        <?php echo ($_POST['position_id'] ?? '') == $position['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($position['name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback">
                                Please select a position.
                            </div>
                        </div>
                        
                        <div class="col-md-12 mb-3">
                            <label for="name" class="form-label">Full Name *</label>
                            <input type="text" class="form-control" id="name" name="name" 
                                   value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" 
                                   required minlength="2" placeholder="Enter candidate's full name">
                            <div class="invalid-feedback">
                                Please enter a valid candidate name (at least 2 characters).
                            </div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="college" class="form-label">College</label>
                        <select class="form-select" id="college" name="college" required>
                            <option value="">Select college</option>
                            <option value="CA" <?php echo (($_POST['college'] ?? '') === 'CA') ? 'selected' : ''; ?>>College of Agriculture (CA)</option>
                            <option value="CBEA" <?php echo (($_POST['college'] ?? '') === 'CBEA') ? 'selected' : ''; ?>>College of Business, Entrepreneurship and Accountancy (CBEA)</option>
                            <option value="CCJE" <?php echo (($_POST['college'] ?? '') === 'CCJE') ? 'selected' : ''; ?>>College of Criminal Justice Education (CCJE)</option>
                            <option value="CHM" <?php echo (($_POST['college'] ?? '') === 'CHM') ? 'selected' : ''; ?>>College of Hospitality Management (CHM)</option>
                            <option value="CICS" <?php echo (($_POST['college'] ?? '') === 'CICS') ? 'selected' : ''; ?>>College of Information and Computing Sciences (CICS)</option>
                            <option value="CTED" <?php echo (($_POST['college'] ?? '') === 'CTED') ? 'selected' : ''; ?>>College of Teacher Education (CTED)</option>
                            </select>
                            <div class="invalid-feedback">
                                Please select a college.
                            </div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="year_section" class="form-label">Year & Section</label>
                            <select class="form-select" id="year_section" name="year_section" required>
                                <option value="">Select year and section</option>
                                <option value="1st Year - A" <?php echo (($_POST['year_section'] ?? '') === '1st Year - A') ? 'selected' : ''; ?>>1st Year - A</option>
                                <option value="1st Year - B" <?php echo (($_POST['year_section'] ?? '') === '1st Year - B') ? 'selected' : ''; ?>>1st Year - B</option>
                                <option value="1st Year - C" <?php echo (($_POST['year_section'] ?? '') === '1st Year - C') ? 'selected' : ''; ?>>1st Year - C</option>
                                <option value="2nd Year - A" <?php echo (($_POST['year_section'] ?? '') === '2nd Year - A') ? 'selected' : ''; ?>>2nd Year - A</option>
                                <option value="2nd Year - B" <?php echo (($_POST['year_section'] ?? '') === '2nd Year - B') ? 'selected' : ''; ?>>2nd Year - B</option>
                                <option value="2nd Year - C" <?php echo (($_POST['year_section'] ?? '') === '2nd Year - C') ? 'selected' : ''; ?>>2nd Year - C</option>
                                <option value="3rd Year - A" <?php echo (($_POST['year_section'] ?? '') === '3rd Year - A') ? 'selected' : ''; ?>>3rd Year - A</option>
                                <option value="3rd Year - B" <?php echo (($_POST['year_section'] ?? '') === '3rd Year - B') ? 'selected' : ''; ?>>3rd Year - B</option>
                                <option value="3rd Year - C" <?php echo (($_POST['year_section'] ?? '') === '3rd Year - C') ? 'selected' : ''; ?>>3rd Year - C</option>
                                <option value="4th Year - A" <?php echo (($_POST['year_section'] ?? '') === '4th Year - A') ? 'selected' : ''; ?>>4th Year - A</option>
                                <option value="4th Year - B" <?php echo (($_POST['year_section'] ?? '') === '4th Year - B') ? 'selected' : ''; ?>>4th Year - B</option>
                                <option value="4th Year - C" <?php echo (($_POST['year_section'] ?? '') === '4th Year - C') ? 'selected' : ''; ?>>4th Year - C</option>
                            </select>
                            <div class="invalid-feedback">
                                Please select your year and section.
                            </div>
                        </div>
                        
                        <div class="col-md-12 mb-3">
                            <label for="platform" class="form-label">Platform</label>
                            <textarea class="form-control" id="platform" name="platform" 
                                      rows="4" placeholder="Describe the candidate's platform, goals, and vision..."><?php echo htmlspecialchars($_POST['platform'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="slogan" class="form-label">Campaign Slogan</label>
                            <input type="text" class="form-control" id="slogan" name="slogan" 
                                   value="<?php echo htmlspecialchars($_POST['slogan'] ?? ''); ?>" 
                                   placeholder="e.g., Leading with Innovation">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="photo" class="form-label">Photo (Optional)</label>
                            <input type="file" class="form-control file-input" id="photo" name="photo" 
                                   accept="image/*">
                            <div class="form-text">
                                Supported formats: JPG, PNG, GIF (Max 2MB)
                            </div>
                        </div>
                        
                        <div class="col-md-12 mb-3">
                            <div id="imagePreview" class="mt-3" style="display: none;">
                                <img id="preview" src="" alt="Preview" class="img-thumbnail" style="max-width: 150px;">
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Add Candidate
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
                <h6><i class="fas fa-info-circle me-2"></i>Guidelines</h6>
            </div>
            <div class="card-body">
                <ul class="list-unstyled">
                    <li class="mb-2">
                        <i class="fas fa-check text-success me-2"></i>
                        Select election and position first
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-check text-success me-2"></i>
                        Use candidate's full legal name
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-check text-success me-2"></i>
                        Include college and year information
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-info-circle text-primary me-2"></i>
                        Duplicate names are allowed across different college/year sections
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-check text-success me-2"></i>
                        Write clear platform and slogan
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-check text-success me-2"></i>
                        Upload professional photo
                    </li>
                </ul>
            </div>
        </div>
        
        <div class="card mt-3">
            <div class="card-header">
                <h6><i class="fas fa-users me-2"></i>Position Types</h6>
            </div>
            <div class="card-body">
                <p class="small text-muted">
                    <strong>Executive:</strong> President, VP, Secretary, Treasurer<br>
                    <strong>Officers:</strong> Auditor, PRO<br>
                    <strong>Members:</strong> Board Members (multiple slots)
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
    
    // Clear current options
    positionSelect.innerHTML = '<option value="">Loading...</option>';
    
    if (electionId) {
        fetch(`get_positions.php?election_id=${electionId}`)
            .then(response => response.json())
            .then(positions => {
                positionSelect.innerHTML = '<option value="">Select Position</option>';
                positions.forEach(position => {
                    const option = document.createElement('option');
                    option.value = position.id;
                    option.textContent = position.name;
                    positionSelect.appendChild(option);
                });
            })
            .catch(error => {
                console.error('Error loading positions:', error);
                positionSelect.innerHTML = '<option value="">Error loading positions</option>';
            });
    } else {
        positionSelect.innerHTML = '<option value="">Select Position</option>';
    }
}

// Image preview functionality
document.getElementById('photo').addEventListener('change', function(e) {
    const file = e.target.files[0];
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
});
</script>

<?php include '../includes/footer.php'; ?>
