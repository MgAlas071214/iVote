<?php
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/security.php';

// Require admin access
requireAdmin();

$pdo = getDBConnection();
$error = '';
$success = '';

// Get user ID from URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: manage_users.php');
    exit();
}

$userId = $_GET['id'];

// Get user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    header('Location: manage_users.php');
    exit();
}

// Handle form submission
if ($_POST) {
    if (!validateCSRFToken($_POST['csrf_token'])) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $firstName = trim($_POST['first_name']);
        $middleName = trim($_POST['middle_name']);
        $lastName = trim($_POST['last_name']);
        $suffix = trim($_POST['suffix']);
        $email = trim($_POST['email']);
        $idNumber = trim($_POST['id_number']);
        $college = trim($_POST['college']);
        $yearSection = trim($_POST['year_section']);
        $role = $_POST['role'];
        $hasVoted = isset($_POST['has_voted']) ? 1 : 0;
        
        // Validation
        if (empty($firstName) || empty($lastName) || empty($email) || empty($idNumber) || empty($college) || empty($yearSection)) {
            $error = 'Please fill in all required fields.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {
            // Check for duplicate email (excluding current user)
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$email, $userId]);
            if ($stmt->fetch()) {
                $error = 'Email address is already in use.';
            } else {
                // Check for duplicate ID number (excluding current user)
                $stmt = $pdo->prepare("SELECT id FROM users WHERE id_number = ? AND id != ?");
                $stmt->execute([$idNumber, $userId]);
                if ($stmt->fetch()) {
                    $error = 'ID number is already in use.';
                } else {
                    try {
                        // Update user
                        $stmt = $pdo->prepare("
                            UPDATE users SET 
                                first_name = ?, middle_name = ?, last_name = ?, suffix = ?,
                                email = ?, id_number = ?, college = ?, year_section = ?,
                                role = ?, has_voted = ?
                            WHERE id = ?
                        ");
                        
                        $stmt->execute([
                            $firstName, $middleName ?: null, $lastName, $suffix ?: null,
                            $email, $idNumber, $college, $yearSection,
                            $role, $hasVoted, $userId
                        ]);
                        
                        $success = 'User updated successfully!';
                        
                        // Refresh user data
                        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
                        $stmt->execute([$userId]);
                        $user = $stmt->fetch();
                        
                    } catch (PDOException $e) {
                        $error = 'Database error: ' . $e->getMessage();
                    }
                }
            }
        }
    }
}

$pageTitle = "Edit User";
$isAdmin = true;
include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-user-edit me-2"></i>Edit User</h2>
            <a href="manage_users.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-2"></i>Back to Users
            </a>
        </div>
    </div>
</div>

<?php if ($error): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($success): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-user me-2"></i>User Information</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <?php echo csrfTokenField(); ?>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="first_name" class="form-label">First Name *</label>
                            <input type="text" class="form-control" id="first_name" name="first_name" 
                                   value="<?php echo htmlspecialchars($user['first_name']); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="middle_name" class="form-label">Middle Name</label>
                            <input type="text" class="form-control" id="middle_name" name="middle_name" 
                                   value="<?php echo htmlspecialchars($user['middle_name'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="last_name" class="form-label">Last Name *</label>
                            <input type="text" class="form-control" id="last_name" name="last_name" 
                                   value="<?php echo htmlspecialchars($user['last_name']); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="suffix" class="form-label">Suffix</label>
                            <input type="text" class="form-control" id="suffix" name="suffix" 
                                   value="<?php echo htmlspecialchars($user['suffix'] ?? ''); ?>" 
                                   placeholder="Jr., Sr., III, etc.">
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="email" class="form-label">Email Address *</label>
                            <input type="email" class="form-control" id="email" name="email" 
                                   value="<?php echo htmlspecialchars($user['email']); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="id_number" class="form-label">ID Number *</label>
                            <input type="text" class="form-control" id="id_number" name="id_number" 
                                   value="<?php echo htmlspecialchars($user['id_number']); ?>" required>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="college" class="form-label">College *</label>
                            <select class="form-select" id="college" name="college" required>
                                <option value="">Select College</option>
                                <option value="Computer Science" <?php echo ($user['college'] === 'Computer Science') ? 'selected' : ''; ?>>Computer Science</option>
                                <option value="Information Technology" <?php echo ($user['college'] === 'Information Technology') ? 'selected' : ''; ?>>Information Technology</option>
                                <option value="Business Administration" <?php echo ($user['college'] === 'Business Administration') ? 'selected' : ''; ?>>Business Administration</option>
                                <option value="Engineering" <?php echo ($user['college'] === 'Engineering') ? 'selected' : ''; ?>>Engineering</option>
                                <option value="Psychology" <?php echo ($user['college'] === 'Psychology') ? 'selected' : ''; ?>>Psychology</option>
                                <option value="Accounting" <?php echo ($user['college'] === 'Accounting') ? 'selected' : ''; ?>>Accounting</option>
                                <option value="Finance" <?php echo ($user['college'] === 'Finance') ? 'selected' : ''; ?>>Finance</option>
                                <option value="Communications" <?php echo ($user['college'] === 'Communications') ? 'selected' : ''; ?>>Communications</option>
                                <option value="Liberal Arts" <?php echo ($user['college'] === 'Liberal Arts') ? 'selected' : ''; ?>>Liberal Arts</option>
                                <option value="Nursing" <?php echo ($user['college'] === 'Nursing') ? 'selected' : ''; ?>>Nursing</option>
                                <option value="Mathematics" <?php echo ($user['college'] === 'Mathematics') ? 'selected' : ''; ?>>Mathematics</option>
                                <option value="Administration" <?php echo ($user['college'] === 'Administration') ? 'selected' : ''; ?>>Administration</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="year_section" class="form-label">Year & Section *</label>
                            <input type="text" class="form-control" id="year_section" name="year_section" 
                                   value="<?php echo htmlspecialchars($user['year_section']); ?>" 
                                   placeholder="e.g., 4th Year - A" required>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="role" class="form-label">Role *</label>
                            <select class="form-select" id="role" name="role" required>
                                <option value="user" <?php echo ($user['role'] === 'user') ? 'selected' : ''; ?>>User</option>
                                <option value="admin" <?php echo ($user['role'] === 'admin') ? 'selected' : ''; ?>>Admin</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check mt-4">
                                <input class="form-check-input" type="checkbox" id="has_voted" name="has_voted" 
                                       <?php echo (isset($user['has_voted']) && $user['has_voted']) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="has_voted">
                                    Has Voted
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="manage_users.php" class="btn btn-secondary me-md-2">Cancel</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Update User
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h6><i class="fas fa-info-circle me-2"></i>User Details</h6>
            </div>
            <div class="card-body">
                <p><strong>User ID:</strong> <?php echo $user['id']; ?></p>
                <p><strong>Created:</strong> <?php echo date('M j, Y g:i A', strtotime($user['created_at'])); ?></p>
                <p><strong>Current Role:</strong> 
                    <span class="badge <?php echo $user['role'] == 'admin' ? 'bg-danger' : 'bg-primary'; ?>">
                        <?php echo ucfirst($user['role']); ?>
                    </span>
                </p>
                <p><strong>Voting Status:</strong> 
                    <span class="badge <?php echo (isset($user['has_voted']) && $user['has_voted']) ? 'bg-success' : 'bg-secondary'; ?>">
                        <?php echo (isset($user['has_voted']) && $user['has_voted']) ? 'Has Voted' : 'Not Voted'; ?>
                    </span>
                </p>
                <?php if ($user['avatar']): ?>
                <p><strong>Avatar:</strong><br>
                    <img src="../uploads/avatars/<?php echo htmlspecialchars($user['avatar']); ?>" 
                         alt="User Avatar" class="img-thumbnail" style="max-width: 100px;">
                </p>
                <?php endif; ?>
            </div>
        </div>
        
        <?php if ($user['id'] != $_SESSION['user_id']): ?>
        <div class="card mt-3">
            <div class="card-header bg-danger text-white">
                <h6><i class="fas fa-exclamation-triangle me-2"></i>Danger Zone</h6>
            </div>
            <div class="card-body">
                <p class="text-muted">Delete this user permanently. This action cannot be undone.</p>
                <button type="button" class="btn btn-danger btn-sm" 
                        onclick="confirmDelete(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>')">
                    <i class="fas fa-trash me-2"></i>Delete User
                </button>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete user <strong id="deleteUserName"></strong>?</p>
                <p class="text-danger"><small>This action cannot be undone and will remove all associated data.</small></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <a href="#" id="confirmDeleteBtn" class="btn btn-danger">Delete User</a>
            </div>
        </div>
    </div>
</div>

<script>
function confirmDelete(userId, userName) {
    document.getElementById('deleteUserName').textContent = userName;
    document.getElementById('confirmDeleteBtn').href = 'delete_user.php?id=' + userId;
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}
</script>

<?php include '../includes/footer.php'; ?>