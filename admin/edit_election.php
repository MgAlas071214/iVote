<?php
require_once '../config/database.php';
require_once '../includes/session.php';

// Require admin access
requireAdmin();

/**
 * Helper function to execute prepared statements with error handling
 * @param PDO $pdo Database connection
 * @param string $sql SQL query with named parameters
 * @param array $params Parameters for the query
 * @param bool $fetchAll Whether to fetch all results or just one
 * @return array|false Result set or false on failure
 */
function executeQuery($pdo, $sql, $params = [], $fetchAll = false) {
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $fetchAll ? $stmt->fetchAll() : $stmt->fetch();
    } catch (PDOException $e) {
        error_log('SQL Error: ' . $e->getMessage() . ' in query: ' . $sql);
        throw $e;
    }
}

/**
 * Validate and sanitize input parameters
 * @param string $type The type of validation to perform
 * @param mixed $value The value to validate
 * @param mixed $default The default value if validation fails
 * @return mixed The validated and sanitized value or default
 */
function validateInput($type, $value, $default = null) {
    switch ($type) {
        case 'id':
            return filter_var($value, FILTER_VALIDATE_INT) ?: $default;
        case 'string':
            return htmlspecialchars(trim($value));
        case 'datetime':
            return (new DateTime($value))->format('Y-m-d\TH:i');
        default:
            return $default;
    }
}

$error = '';
$success = '';
$election = null;

// Generate CSRF token if not exists
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

$electionId = validateInput('id', $_GET['id'] ?? null, 0);

if (!$electionId) {
    $_SESSION['error'] = "No election ID provided for editing.";
    header('Location: elections.php');
    exit();
}

$pdo = getDBConnection();

// Load election data
try {
    $election = executeQuery($pdo, "SELECT * FROM elections WHERE id = :id", ['id' => $electionId]);
    if (!$election) {
        $_SESSION['error'] = "Election not found.";
        header('Location: elections.php');
        exit();
    }
} catch (PDOException $e) {
    error_log('Database error loading election: ' . $e->getMessage());
    $_SESSION['error'] = "An error occurred while loading election data.";
    header('Location: elections.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF protection
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = 'Invalid CSRF token.';
    } else {
        $title = validateInput('string', $_POST['title'] ?? '');
        $description = validateInput('string', $_POST['description'] ?? '');
        $start_date = $_POST['start_date'] ?? '';
        $end_date = $_POST['end_date'] ?? '';
        $status = $_POST['status'] ?? 'inactive';
        $passkey = trim($_POST['passkey'] ?? '');
        
        // Initialize error flag
        $hasError = false;
        
        // Basic validation
        if (empty($title) || empty($start_date) || empty($end_date)) {
            $error = 'Please fill in all required fields.';
            $hasError = true;
        } elseif (strlen($title) < 3) {
            $error = 'Election title must be at least 3 characters long.';
            $hasError = true;
        } elseif ($start_date >= $end_date) {
            $error = 'End date must be after start date.';
            $hasError = true;
        }
        
        // Passkey validation (only if passkey is provided)
        if (!$hasError && !empty($passkey)) {
            if (!preg_match('/^[A-Za-z0-9]{4,12}$/', $passkey)) {
                $error = 'Passkey must be 4-12 characters long and contain only letters and numbers.';
                $hasError = true;
            } else {
                // Check if passkey already exists in other elections
                $checkStmt = $pdo->prepare("SELECT id FROM elections WHERE passkey = ? AND id != ?");
                $checkStmt->execute([$passkey, $electionId]);
                if ($checkStmt->fetch()) {
                    $error = 'This passkey is already in use by another election. Please choose a different one.';
                    $hasError = true;
                }
            }
        }
        
        // If no errors, proceed with update
        if (!$hasError) {
            try {
                $stmt = $pdo->prepare("
                    UPDATE elections SET title = :title, description = :description, 
                    start_date = :start_date, end_date = :end_date, status = :status, passkey = :passkey
                    WHERE id = :id
                ");
                
                if ($stmt->execute([
                    'title' => $title,
                    'description' => $description,
                    'start_date' => $start_date,
                    'end_date' => $end_date,
                    'status' => $status,
                    'passkey' => $passkey,
                    'id' => $electionId
                ])) {
                    $success = 'Election updated successfully!';
                    // Reload election data after update
                    $election = executeQuery($pdo, "SELECT * FROM elections WHERE id = :id", ['id' => $electionId]);
                } else {
                    $error = 'Failed to update election. Please try again.';
                }
            } catch (PDOException $e) {
                error_log('Database error updating election: ' . $e->getMessage());
                $error = 'An error occurred while updating the election.';
            }
        }
    }
}

$pageTitle = "Edit Election: " . htmlspecialchars($election['title'] ?? 'N/A');
$isAdmin = true;
include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <h2><i class="fas fa-edit me-2"></i>Edit Election: <?php echo htmlspecialchars($election['title'] ?? 'N/A'); ?></h2>
        <p class="text-muted">Modify election details, dates, and status.</p>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="alert alert-success">
        <?php echo htmlspecialchars($success); ?>
        <br>
        <a href="elections.php" class="btn btn-sm btn-primary mt-2">Back to Elections</a>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-info-circle me-2"></i>Election Details</h5>
            </div>
            <div class="card-body">
                <form method="POST" class="needs-validation" novalidate>
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label for="title" class="form-label">Election Title *</label>
                            <input type="text" class="form-control" id="title" name="title" 
                                   value="<?php echo htmlspecialchars($election['title'] ?? ''); ?>" 
                                   required minlength="3">
                            <div class="invalid-feedback">
                                Please enter a valid election title (at least 3 characters).
                            </div>
                        </div>
                        
                        <div class="col-md-12 mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" 
                                      rows="4" placeholder="Describe the election purpose and rules..."><?php echo htmlspecialchars($election['description'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="start_date" class="form-label">Start Date & Time *</label>
                            <input type="datetime-local" class="form-control" id="start_date" name="start_date" 
                                   value="<?php echo validateInput('datetime', $election['start_date'] ?? ''); ?>" required>
                            <div class="invalid-feedback">
                                Please select a start date and time.
                            </div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="end_date" class="form-label">End Date & Time *</label>
                            <input type="datetime-local" class="form-control" id="end_date" name="end_date" 
                                   value="<?php echo validateInput('datetime', $election['end_date'] ?? ''); ?>" required>
                            <div class="invalid-feedback">
                                Please select an end date and time.
                            </div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="upcoming" <?php echo ($election['status'] ?? '') === 'upcoming' ? 'selected' : ''; ?>>Upcoming</option>
                                <option value="active" <?php echo ($election['status'] ?? '') === 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="completed" <?php echo ($election['status'] ?? '') === 'completed' ? 'selected' : ''; ?>>Completed</option>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="passkey" class="form-label">
                                <i class="fas fa-key me-1 text-warning"></i>Election Passkey
                            </label>
                            <input type="text" class="form-control" id="passkey" name="passkey"
                                   value="<?php echo htmlspecialchars($election['passkey'] ?? ''); ?>"
                                   placeholder="Leave empty for no passkey" 
                                   pattern="[A-Za-z0-9]{4,12}"
                                   title="Passkey must be 4-12 characters long and contain only letters and numbers">
                            <div class="form-text">
                                <i class="fas fa-info-circle me-1"></i>
                                Passkey must be 4-12 characters long and contain only letters and numbers.
                                Leave empty if no passkey is required.
                            </div>
                            <div class="invalid-feedback">
                                Please enter a valid passkey (4-12 alphanumeric characters) or leave empty.
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Update Election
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
                        Ensure dates are correct
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-check text-success me-2"></i>
                        Update status as needed
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-key text-warning me-2"></i>
                        Set passkey if access control is needed
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-check text-success me-2"></i>
                        Review all details before saving
                    </li>
                </ul>
            </div>
        </div>
        
        <div class="card mt-3">
            <div class="card-header">
                <h6><i class="fas fa-calendar me-2"></i>Date Tips</h6>
            </div>
            <div class="card-body">
                <p class="small text-muted">
                    <strong>Start Date:</strong> When voting begins<br>
                    <strong>End Date:</strong> When voting ends<br>
                    <strong>Duration:</strong> Recommended 1-7 days
                </p>
            </div>
        </div>
        
        <div class="card mt-3">
            <div class="card-header">
                <h6><i class="fas fa-key me-2"></i>Passkey Security</h6>
            </div>
            <div class="card-body">
                <p class="small text-muted">
                    <strong>Passkey:</strong> Optional access control<br>
                    <strong>Format:</strong> 4-12 alphanumeric characters<br>
                    <strong>Usage:</strong> Students need this to vote<br>
                    <strong>Security:</strong> Keep passkey confidential
                </p>
                <div class="alert alert-warning alert-sm mt-2" role="alert">
                    <i class="fas fa-exclamation-triangle me-1"></i>
                    <small>Leave empty if no access control is needed</small>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Form validation
document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('.needs-validation');
    const startDate = document.getElementById('start_date');
    const endDate = document.getElementById('end_date');
    const passkeyInput = document.getElementById('passkey');
    
    // Set minimum start date to now for new elections, but allow past dates for editing
    // if (form.dataset.mode === 'create') {
    //     const now = new Date();
    //     const nowString = now.toISOString().slice(0, 16);
    //     startDate.min = nowString;
    // }
    
    // Update end date minimum when start date changes
    startDate.addEventListener('change', function() {
        endDate.min = this.value;
        if (endDate.value && endDate.value <= this.value) {
            endDate.value = '';
        }
    });
    
    // Passkey validation
    if (passkeyInput) {
        passkeyInput.addEventListener('input', function() {
            const value = this.value.trim();
            
            // Clear previous validation state
            this.classList.remove('is-valid', 'is-invalid');
            
            if (value === '') {
                // Empty passkey is valid (no passkey required)
                this.setCustomValidity('');
                this.classList.add('is-valid');
            } else if (!/^[A-Za-z0-9]{4,12}$/.test(value)) {
                // Invalid passkey format
                this.setCustomValidity('Passkey must be 4-12 characters long and contain only letters and numbers.');
                this.classList.add('is-invalid');
            } else {
                // Valid passkey format
                this.setCustomValidity('');
                this.classList.add('is-valid');
            }
        });
        
        passkeyInput.addEventListener('blur', function() {
            // Convert to uppercase for consistency
            if (this.value.trim()) {
                this.value = this.value.trim().toUpperCase();
            }
        });
    }

    form.addEventListener('submit', function(event) {
        if (!form.checkValidity()) {
            event.preventDefault();
            event.stopPropagation();
        }
        form.classList.add('was-validated');
    }, false);
});
</script>

<?php include '../includes/footer.php'; ?>