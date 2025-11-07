<?php
require_once '../config/database.php';
require_once '../includes/session.php';

// Require admin access
requireAdmin();

$error = '';
$success = '';

// Generate CSRF token for form protection
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check CSRF token to prevent duplicate submissions
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = 'Invalid form submission. Please try again.';
    } else {
        // Regenerate token to prevent resubmission
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $election_type = $_POST['election_type'] ?? '';
    $college = $_POST['college'] ?? '';
    $year_section = trim($_POST['year_section'] ?? '');
    $passkey = trim($_POST['passkey'] ?? '');
    $start_date = $_POST['start_date'] ?? '';
    $end_date = $_POST['end_date'] ?? '';
    $status = $_POST['status'] ?? 'inactive';
    
    // Validation
    if (empty($title) || empty($election_type) || empty($start_date) || empty($end_date)) {
        $error = 'Please fill in all required fields.';
    } elseif (strlen($title) < 3) {
        $error = 'Election title must be at least 3 characters long.';
    } elseif (!in_array($election_type, ['CSC', 'ColSC', 'ClassSC'])) {
        $error = 'Please select a valid election type.';
    } elseif ($election_type === 'ColSC' && empty($college)) {
        $error = 'Please select a college for ColSC election.';
    } elseif ($election_type === 'ClassSC' && (empty($college) || empty($year_section))) {
        $error = 'Please select a college and enter year & section for ClassSC election.';
    } elseif (!empty($college) && !in_array($college, ['CA', 'CBEA', 'CCJE', 'CHM', 'CICS', 'CTED'])) {
        $error = 'Please select a valid college.';
    } elseif ($start_date >= $end_date) {
        $error = 'End date must be after start date.';
    } else {
        $pdo = getDBConnection();
        
        // Use provided passkey or generate one if empty
        if (empty($passkey)) {
            $passkey = strtoupper(substr(md5(uniqid(rand(), true)), 0, 8));
        } else {
            // Validate passkey format (alphanumeric, 4-12 characters)
            if (!preg_match('/^[A-Za-z0-9]{4,12}$/', $passkey)) {
                $error = 'Passkey must be 4-12 characters long and contain only letters and numbers.';
            } else {
                // Check if passkey already exists (for admin notification only)
                $checkStmt = $pdo->prepare("SELECT id, title FROM elections WHERE passkey = ?");
                $checkStmt->execute([$passkey]);
                $existingElection = $checkStmt->fetch();
                
                // Store passkey reuse information for admin notification
                $passkeyReused = false;
                $existingElectionTitle = '';
                if ($existingElection) {
                    $passkeyReused = true;
                    $existingElectionTitle = $existingElection['title'];
                }
            }
        }
        
        if (empty($error)) {
            $generatedPasskey = $passkey; // Store for template use
            
            // Set college and year_section to NULL for CSC elections
            $collegeValue = ($election_type === 'CSC') ? null : $college;
            $yearSectionValue = ($election_type !== 'ClassSC') ? null : $year_section;
            
            $stmt = $pdo->prepare("
                INSERT INTO elections (title, description, election_type, college, year_section, passkey, start_date, end_date, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            if ($stmt->execute([$title, $description, $election_type, $collegeValue, $yearSectionValue, $passkey, $start_date, $end_date, $status])) {
                $electionId = $pdo->lastInsertId();
                
                // Create positions based on election type
                $defaultPositions = [];
                
                if ($election_type === 'CSC') {
                    // Campus Student Council positions
                    $defaultPositions = [
                        ['President', 'Campus Student Council President - leads the student body and represents students to administration', 1, 1],
                        ['Vice President', 'Campus Student Council Vice President - assists the president and leads in their absence', 1, 2],
                        ['Senators', 'Campus Student Council Senators - represent student interests and participate in governance', 12, 3]
                    ];
                } elseif ($election_type === 'ColSC') {
                    // College Student Council positions
                    $defaultPositions = [
                        ['Governor', 'College Student Council Governor - leads the college student body', 1, 1],
                        ['Vice Governor', 'College Student Council Vice Governor - assists the governor and leads in their absence', 1, 2],
                        ['Board Members', 'College Student Council Board Members - participate in college governance', 8, 3]
                    ];
                } elseif ($election_type === 'ClassSC') {
                    // Class Student Council positions
                    $defaultPositions = [
                        ['Mayor', 'Class Student Council Mayor - leads the class and represents class interests', 1, 1],
                        ['Vice Mayor', 'Class Student Council Vice Mayor - assists the mayor and leads in their absence', 1, 2],
                        ['Executive Secretary', 'Class Student Council Executive Secretary - handles executive documentation and correspondence', 1, 3],
                        ['Legislative Secretary', 'Class Student Council Legislative Secretary - handles legislative documentation and records', 1, 4],
                        ['Executive Treasurer', 'Class Student Council Executive Treasurer - manages executive finances and budgets', 1, 5],
                        ['Legislative Treasurer', 'Class Student Council Legislative Treasurer - manages legislative finances and audits', 1, 6],
                        ['Auditor', 'Class Student Council Auditor - reviews financial records and ensures transparency', 1, 7],
                        ['Councilors', 'Class Student Council Councilors - represent class members and participate in decision-making', 10, 8]
                    ];
                }
                
                $positionStmt = $pdo->prepare(
                    "INSERT INTO positions (election_id, name, description, max_votes, display_order) VALUES (?, ?, ?, ?, ?)"
                );
                
                foreach ($defaultPositions as $position) {
                    $positionStmt->execute([$electionId, $position[0], $position[1], $position[2], $position[3]]);
                }
                
                $success = 'Election created successfully with default positions!';
                
                // Redirect to add candidates
                if (isset($_POST['add_candidates'])) {
                    header('Location: add_candidate.php?election_id=' . $electionId);
                    exit();
                }
            } else {
                $error = 'Failed to create election. Please try again.';
            }
        }
    }
    } // Close CSRF protection else block
}

$pageTitle = "Create Election";
$isAdmin = true;
include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <h2><i class="fas fa-plus me-2"></i>Create New Election</h2>
        <p class="text-muted">Set up a new election with candidates and voting period.</p>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle me-2"></i>
        <strong>Success!</strong> <?php echo htmlspecialchars($success); ?>
        <br>
        <a href="elections.php" class="btn btn-sm btn-primary mt-2">
            <i class="fas fa-list me-1"></i>View All Elections
        </a>
    </div>
    
    <?php if (isset($passkeyReused) && $passkeyReused): ?>
        <div class="alert alert-warning">
            <i class="fas fa-exclamation-triangle me-2"></i>
            <strong>Notice:</strong> The passkey "<?php echo htmlspecialchars($passkey); ?>" is already being used by the election "<?php echo htmlspecialchars($existingElectionTitle); ?>". 
            Multiple elections can share the same passkey, but this may cause confusion for voters.
        </div>
    <?php endif; ?>
<?php endif; ?>

<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-edit me-2"></i>Election Details</h5>
            </div>
            <div class="card-body">
                <form method="POST" class="needs-validation" novalidate>
                    <!-- CSRF Token for form protection -->
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label for="title" class="form-label">Election Title *</label>
                            <input type="text" class="form-control" id="title" name="title" 
                                   value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>" 
                                   required minlength="3">
                            <div class="invalid-feedback">
                                Please enter a valid election title (at least 3 characters).
                            </div>
                        </div>
                        
                        <div class="col-md-12 mb-3">
                            <label for="election_type" class="form-label">Election Type *</label>
                            <select class="form-select" id="election_type" name="election_type" required>
                                <option value="">Select Election Type</option>
                                <option value="CSC" <?php echo ($_POST['election_type'] ?? '') === 'CSC' ? 'selected' : ''; ?>>CSC</option>
                                <option value="ColSC" <?php echo ($_POST['election_type'] ?? '') === 'ColSC' ? 'selected' : ''; ?>>ColSC</option>
                                <option value="ClassSC" <?php echo ($_POST['election_type'] ?? '') === 'ClassSC' ? 'selected' : ''; ?>>ClassSC</option>
                            </select>
                            <div class="invalid-feedback">
                                Please select an election type.
                            </div>
                        </div>
                        
                        <!-- College Selection (for ColSC and ClassSC) -->
                <div class="col-md-12 mb-3" id="college_field" style="display: none;">
                    <label for="college" class="form-label">College *</label>
                    <select class="form-select" id="college" name="college">
                        <option value="">Select College</option>
                        <option value="CA" <?php echo ($_POST['college'] ?? '') === 'CA' ? 'selected' : ''; ?>>College of Agriculture (CA)</option>
                        <option value="CBEA" <?php echo ($_POST['college'] ?? '') === 'CBEA' ? 'selected' : ''; ?>>College of Business, Entrepreneurship and Accountancy (CBEA)</option>
                        <option value="CCJE" <?php echo ($_POST['college'] ?? '') === 'CCJE' ? 'selected' : ''; ?>>College of Criminal Justice Education (CCJE)</option>
                        <option value="CHM" <?php echo ($_POST['college'] ?? '') === 'CHM' ? 'selected' : ''; ?>>College of Hospitality Management (CHM)</option>
                        <option value="CICS" <?php echo ($_POST['college'] ?? '') === 'CICS' ? 'selected' : ''; ?>>College of Information and Computing Sciences (CICS)</option>
                        <option value="CTED" <?php echo ($_POST['college'] ?? '') === 'CTED' ? 'selected' : ''; ?>>College of Teacher Education (CTED)</option>
                            </select>
                            <div class="invalid-feedback">
                                Please select a college.
                            </div>
                        </div>
                        
                        <!-- Year & Section Selection (for ClassSC only) -->
                        <div class="col-md-12 mb-3" id="year_section_field" style="display: none;">
                            <label for="year_section" class="form-label">Year & Section *</label>
                            <input type="text" class="form-control" id="year_section" name="year_section" 
                                   value="<?php echo htmlspecialchars($_POST['year_section'] ?? ''); ?>" 
                                   placeholder="e.g., 1A, 2B, 3C, 4D">
                            <div class="invalid-feedback">
                                Please enter the year and section.
                            </div>
                        </div>
                        
                        <div class="col-md-12 mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" 
                                      rows="4" placeholder="Describe the election purpose and rules..."><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="col-md-12 mb-4">
                            <div class="voting-period-section">
                                <div class="section-header mb-4">
                                    <h5 class="mb-1"><i class="fas fa-calendar-alt me-2 text-primary"></i>Voting Schedule</h5>
                                    <p class="text-muted mb-0">Configure when voting opens and closes for this election</p>
                                </div>
                                
                                <div class="row g-3">
                                    <!-- Start Date & Time -->
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="start_date" class="form-label fw-semibold">
                                                <i class="fas fa-play-circle me-1 text-success"></i>Start Date & Time
                                            </label>
                                            <input type="datetime-local" class="form-control form-control-lg" 
                                                   id="start_date" name="start_date" 
                                                   value="<?php echo htmlspecialchars($_POST['start_date'] ?? ''); ?>" 
                                                   required>
                                            <div class="invalid-feedback">
                                                Please select when voting should begin.
                                            </div>
                                            <div class="form-text text-muted">
                                                <i class="fas fa-clock me-1"></i>Current: <span id="current-time"></span>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- End Date & Time -->
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="end_date" class="form-label fw-semibold">
                                                <i class="fas fa-stop-circle me-1 text-danger"></i>End Date & Time
                                            </label>
                                            <input type="datetime-local" class="form-control form-control-lg" 
                                                   id="end_date" name="end_date" 
                                                   value="<?php echo htmlspecialchars($_POST['end_date'] ?? ''); ?>" 
                                                   required>
                                            <div class="invalid-feedback">
                                                Please select when voting should end.
                                            </div>

                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Manual Date/Time Selection -->
                                <div class="mt-4">
                                    <div class="alert alert-info" role="alert">
                                        <i class="fas fa-info-circle me-2"></i>
                                        <strong>Note:</strong> Please set the start and end dates/times manually. 
                                        Ensure adequate voting duration for your election type.
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="passkey" class="form-label">
                                <i class="fas fa-key me-1 text-warning"></i>Election Passkey
                                <span class="text-muted">(Optional)</span>
                            </label>
                            <input type="text" class="form-control" id="passkey" name="passkey" 
                                   value="<?php echo htmlspecialchars($_POST['passkey'] ?? ''); ?>"
                                   placeholder="Leave empty to auto-generate"
                                   pattern="[A-Za-z0-9]{4,12}"
                                   maxlength="12">
                            <div class="form-text text-muted">
                                <i class="fas fa-info-circle me-1"></i>
                                4-12 characters, letters and numbers only. Students will need this to access the election.
                            </div>
                            <div class="invalid-feedback">
                                Passkey must be 4-12 characters long and contain only letters and numbers.
                            </div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="inactive" <?php echo ($_POST['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                <option value="active" <?php echo ($_POST['status'] ?? '') === 'active' ? 'selected' : ''; ?>>Active</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Create Election
                        </button>
                        <button type="submit" name="add_candidates" value="1" class="btn btn-success">
                            <i class="fas fa-user-plus me-2"></i>Create & Add Candidates
                        </button>
                        <a href="elections.php" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-2"></i>Back to Elections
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
                        Choose a clear, descriptive title
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-check text-success me-2"></i>
                        Set appropriate voting period
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-check text-success me-2"></i>
                        Add candidates after creating election
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-check text-success me-2"></i>
                        Review all details before activation
                    </li>
                </ul>
            </div>
        </div>
        
        <div class="card mt-3">
            <div class="card-header">
                <h6><i class="fas fa-clock me-2"></i>Duration Guidelines</h6>
            </div>
            <div class="card-body">
                <div class="small text-muted">
                    <div class="mb-2">
                        <strong class="text-primary">School Elections:</strong><br>
                        <span class="badge bg-primary me-1">30 min - 3 hours</span>
                        Quick classroom or department voting
                    </div>
                    <div class="mb-2">
                        <strong class="text-info">College Elections:</strong><br>
                        <span class="badge bg-info me-1">6-12 hours</span>
                        College-wide student council
                    </div>
                    <div class="mb-2">
                        <strong class="text-secondary">Major Elections:</strong><br>
                        <span class="badge bg-secondary me-1">1-7 days</span>
                        University-wide or CSC elections
                    </div>
                    <hr class="my-2">
                    <small class="text-muted">
                        <i class="fas fa-lightbulb me-1"></i>
                        Use quick duration buttons for convenience!
                    </small>
                </div>
            </div>
        </div>
        
        <?php if ($success && isset($generatedPasskey)): ?>
        <!-- Admin-Only Passkey Section -->
        <div class="card mt-3 border-warning">
            <div class="card-header bg-warning bg-opacity-10">
                <h6 class="mb-0">
                    <i class="fas fa-key me-2 text-warning"></i>
                    Election Passkey
                    <span class="badge bg-warning text-dark ms-2">Admin Only</span>
                </h6>
            </div>
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <div class="d-flex align-items-center mb-2">
                            <div class="passkey-display me-3">
                                <div class="h4 text-warning mb-0 font-monospace">
                                    <i class="fas fa-lock me-2"></i>
                                    <?php echo htmlspecialchars($generatedPasskey); ?>
                                </div>
                            </div>
                            <button type="button" class="btn btn-outline-warning btn-sm" 
                                    onclick="copyPasskey('<?php echo htmlspecialchars($generatedPasskey); ?>')" 
                                    title="Copy to clipboard">
                                <i class="fas fa-copy me-1"></i>Copy
                            </button>
                        </div>
                        <div class="alert alert-warning mb-0">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <strong>Important:</strong> Save this passkey securely. Students will need it to access the election.
                            <br>
                            <small class="text-muted">
                                <i class="fas fa-info-circle me-1"></i>
                                This passkey will not be displayed again after you leave this page.
                            </small>
                        </div>
                    </div>
                    <div class="col-md-4 text-center">
                        <div class="passkey-qr-placeholder">
                            <div class="border rounded p-3 bg-light">
                                <i class="fas fa-qrcode fa-3x text-muted mb-2"></i>
                                <div class="small text-muted">QR Code</div>
                                <div class="small text-muted">Coming Soon</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<style>
.voting-period-section {
    background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
    border-radius: 16px;
    padding: 2.5rem;
    border: 1px solid #e3e6f0;
    box-shadow: 0 4px 16px rgba(0,0,0,0.06);
}

.section-header h5 {
    color: #2c3e50;
    font-weight: 600;
}

.section-header p {
    font-size: 0.95rem;
}



#current-time {
    font-weight: 500;
    color: #007bff;
}

.form-control-lg {
    font-size: 1.1rem;
    padding: 0.75rem 1rem;
    border-radius: 8px;
    border: 2px solid #e9ecef;
    transition: all 0.3s ease;
}

.form-control-lg:focus {
    border-color: #007bff;
    box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.15);
}

.alert-info {
    background: linear-gradient(135deg, #e3f2fd 0%, #f8f9fa 100%);
    border: 1px solid #bee5eb;
    border-radius: 10px;
}

@media (max-width: 768px) {
    .voting-period-section {
        padding: 1.5rem;
    }
    
    .section-header h5 {
        font-size: 1.1rem;
    }
}

/* Passkey Section Styling */
.passkey-display {
    position: relative;
}

.passkey-display .h4 {
    letter-spacing: 2px;
    text-shadow: 0 1px 2px rgba(0,0,0,0.1);
}

.passkey-qr-placeholder {
    transition: all 0.3s ease;
}

.passkey-qr-placeholder:hover {
    transform: translateY(-2px);
}

.border-warning {
    border-color: #ffc107 !important;
    box-shadow: 0 4px 16px rgba(255, 193, 7, 0.15);
}

.bg-warning.bg-opacity-10 {
    background-color: rgba(255, 193, 7, 0.1) !important;
}

@media (max-width: 768px) {
    .passkey-display .h4 {
        font-size: 1.2rem;
    }
    
    .col-md-4.text-center {
        margin-top: 1rem;
    }
}

/* Form processing state styles */
.form-processing {
    opacity: 0.7;
    pointer-events: none;
}

.form-processing .card {
    position: relative;
}

.form-processing .card::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(255, 255, 255, 0.8);
    z-index: 10;
}
</style>

<script>
// Form validation
document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('.needs-validation');
    const startDateInput = document.getElementById('start_date');
    const endDateInput = document.getElementById('end_date');
    const electionType = document.getElementById('election_type');
    const collegeField = document.getElementById('college_field');
        const yearSectionField = document.getElementById('year_section_field');
        const collegeSelect = document.getElementById('college');
    const yearSectionInput = document.getElementById('year_section');
    const passkeyInput = document.getElementById('passkey');
    
    // Handle election type change
    function handleElectionTypeChange() {
        const selectedType = electionType.value;
        
        if (selectedType === 'CSC') {
            // CSC: Hide both college and year/section fields
            collegeField.style.display = 'none';
            yearSectionField.style.display = 'none';
            collegeSelect.removeAttribute('required');
            yearSectionInput.removeAttribute('required');
        } else if (selectedType === 'ColSC') {
            // ColSC: Show college field, hide year/section field
            collegeField.style.display = 'block';
            yearSectionField.style.display = 'none';
            collegeSelect.setAttribute('required', 'required');
            yearSectionInput.removeAttribute('required');
        } else if (selectedType === 'ClassSC') {
            // ClassSC: Show both college and year/section fields
            collegeField.style.display = 'block';
            yearSectionField.style.display = 'block';
            collegeSelect.setAttribute('required', 'required');
            yearSectionInput.setAttribute('required', 'required');
        } else {
            // No selection: Hide both fields
            collegeField.style.display = 'none';
            yearSectionField.style.display = 'none';
            collegeSelect.removeAttribute('required');
            yearSectionInput.removeAttribute('required');
        }
    }
    
    // Initialize on page load
    handleElectionTypeChange();
    
    // Add event listener for election type changes
    electionType.addEventListener('change', handleElectionTypeChange);
    
    // Passkey validation
    if (passkeyInput) {
        passkeyInput.addEventListener('input', function() {
            const value = this.value.trim();
            const isValid = /^[A-Za-z0-9]{4,12}$/.test(value) || value === '';
            
            if (value === '') {
                this.classList.remove('is-invalid', 'is-valid');
                this.setCustomValidity('');
            } else if (isValid) {
                this.classList.remove('is-invalid');
                this.classList.add('is-valid');
                this.setCustomValidity('');
            } else {
                this.classList.remove('is-valid');
                this.classList.add('is-invalid');
                this.setCustomValidity('Passkey must be 4-12 characters long and contain only letters and numbers.');
            }
        });
        
        // Convert to uppercase on blur
        passkeyInput.addEventListener('blur', function() {
            if (this.value.trim()) {
                this.value = this.value.trim().toUpperCase();
            }
        });
    }
    

    
    // Set minimum start date to now
    const now = new Date();
    const nowString = now.toISOString().slice(0, 16);
    startDateInput.min = nowString;
    
    // Real-time clock display
    function updateCurrentTime() {
        const now = new Date();
        const timeString = now.toLocaleString('en-US', {
            weekday: 'short',
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit'
        });
        document.getElementById('current-time').textContent = timeString;
    }
    
    // Update time every second
    updateCurrentTime();
    setInterval(updateCurrentTime, 1000);
    
    // Update end date minimum when start date changes
    startDateInput.addEventListener('change', function() {
        if (this.value) {
            endDateInput.min = this.value;
        }
        
        // Clear end date if it's now invalid
        if (endDateInput.value && endDateInput.value <= this.value) {
            endDateInput.value = '';
        }
        validateDates();
    });
    
    // Validate dates function
     function validateDates() {
         if (startDateInput.value && endDateInput.value) {
             if (startDateInput.value >= endDateInput.value) {
                 endDateInput.setCustomValidity('End date must be after start date.');
             } else {
                 endDateInput.setCustomValidity('');
             }
         }
     }
    
    // Prevent duplicate submissions
    let isSubmitting = false;
    
    form.addEventListener('submit', function(event) {
        // Prevent duplicate submissions
        if (isSubmitting) {
            event.preventDefault();
            return false;
        }
        
        if (!form.checkValidity()) {
            event.preventDefault();
            event.stopPropagation();
        }
        
        // Additional validation
        if (startDateInput.value && endDateInput.value && startDateInput.value >= endDateInput.value) {
            event.preventDefault();
            alert('End date must be after start date.');
            return false;
        }
        
        // Mark as submitting and disable buttons
        isSubmitting = true;
        
        // Add visual processing state
        document.body.classList.add('form-processing');
        
        const submitButtons = form.querySelectorAll('button[type="submit"]');
        submitButtons.forEach(button => {
            button.disabled = true;
            const originalText = button.innerHTML;
            button.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Processing...';
            button.setAttribute('data-original-text', originalText);
        });
        
        form.classList.add('was-validated');
    });
});

// Copy passkey to clipboard function
function copyPasskey(passkey) {
    navigator.clipboard.writeText(passkey).then(function() {
        // Show success feedback
        const button = event.target.closest('button');
        const originalContent = button.innerHTML;
        
        button.innerHTML = '<i class="fas fa-check me-1"></i>Copied!';
        button.classList.remove('btn-outline-warning');
        button.classList.add('btn-success');
        
        setTimeout(function() {
            button.innerHTML = originalContent;
            button.classList.remove('btn-success');
            button.classList.add('btn-outline-warning');
        }, 2000);
    }).catch(function(err) {
        // Fallback for older browsers
        const textArea = document.createElement('textarea');
        textArea.value = passkey;
        document.body.appendChild(textArea);
        textArea.select();
        document.execCommand('copy');
        document.body.removeChild(textArea);
        
        // Show success feedback
        const button = event.target.closest('button');
        const originalContent = button.innerHTML;
        
        button.innerHTML = '<i class="fas fa-check me-1"></i>Copied!';
        button.classList.remove('btn-outline-warning');
        button.classList.add('btn-success');
        
        setTimeout(function() {
            button.innerHTML = originalContent;
            button.classList.remove('btn-success');
            button.classList.add('btn-outline-warning');
        }, 2000);
    });
}
</script>

<?php include '../includes/footer.php'; ?>
