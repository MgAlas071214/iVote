<?php
require_once '../config/database.php';
require_once '../includes/session.php';

// Require admin access
requireAdmin();

$pdo = getDBConnection();

$user_id = $_SESSION['user_id'];
$user = null;

$message = '';
$messageType = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name'] ?? '');
    $middle_name = trim($_POST['middle_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $suffix = trim($_POST['suffix'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $id_number = trim($_POST['id_number'] ?? '');
    $college = trim($_POST['college'] ?? '');
    $year_section = trim($_POST['year_section'] ?? '');
    
    // Validation
    if (empty($first_name) || empty($last_name) || empty($email)) {
        $message = 'First name, last name, and email are required.';
        $messageType = 'danger';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Please enter a valid email address.';
        $messageType = 'danger';
    } else {
        try {
            // Check if email already exists (excluding current user)
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$email, $user_id]);
            
            if ($stmt->rowCount() > 0) {
                $message = 'Email already exists. Please use a different email.';
                $messageType = 'danger';
            } else {
                // Check if ID number already exists (excluding current user) - only if provided
                if (!empty($id_number)) {
                    $stmt = $pdo->prepare("SELECT id FROM users WHERE id_number = ? AND id != ?");
                    $stmt->execute([$id_number, $user_id]);
                    
                    if ($stmt->rowCount() > 0) {
                        $message = 'ID number already exists. Please use a different ID number.';
                        $messageType = 'danger';
                    } else {
                        // Update user profile
                        $stmt = $pdo->prepare("
                            UPDATE users SET 
                                first_name = ?, 
                                middle_name = ?, 
                                last_name = ?, 
                                suffix = ?, 
                                email = ?,
                                id_number = ?,
                                college = ?,
                                year_section = ?
                            WHERE id = ?
                        ");
                        
                        if ($stmt->execute([$first_name, $middle_name, $last_name, $suffix, $email, $id_number, $college, $year_section, $user_id])) {
                            $message = 'Profile updated successfully!';
                            $messageType = 'success';
                            
                            // Update session name
                            $fullName = trim($first_name);
                            if (!empty($middle_name)) {
                                $fullName .= ' ' . trim($middle_name);
                            }
                            $fullName .= ' ' . trim($last_name);
                            if (!empty($suffix)) {
                                $fullName .= ' ' . trim($suffix);
                            }
                            $_SESSION['user_name'] = $fullName;
                            $_SESSION['user_email'] = $email;
                        } else {
                            $message = 'Failed to update profile. Please try again.';
                            $messageType = 'danger';
                        }
                    }
                } else {
                    // Update user profile without ID number validation
                    $stmt = $pdo->prepare("
                        UPDATE users SET 
                            first_name = ?, 
                            middle_name = ?, 
                            last_name = ?, 
                            suffix = ?, 
                            email = ?,
                            id_number = ?,
                            college = ?,
                            year_section = ?
                        WHERE id = ?
                    ");
                    
                    if ($stmt->execute([$first_name, $middle_name, $last_name, $suffix, $email, $id_number, $college, $year_section, $user_id])) {
                        $message = 'Profile updated successfully!';
                        $messageType = 'success';
                        
                        // Update session name
                        $fullName = trim($first_name);
                        if (!empty($middle_name)) {
                            $fullName .= ' ' . trim($middle_name);
                        }
                        $fullName .= ' ' . trim($last_name);
                        if (!empty($suffix)) {
                            $fullName .= ' ' . trim($suffix);
                        }
                        $_SESSION['user_name'] = $fullName;
                        $_SESSION['user_email'] = $email;
                    } else {
                        $message = 'Failed to update profile. Please try again.';
                        $messageType = 'danger';
                    }
                }
            }
        } catch (PDOException $e) {
            $message = 'Database error: ' . $e->getMessage();
            $messageType = 'danger';
        }
    }
}

// Fetch user data
try {
    $stmt = $pdo->prepare("SELECT id, first_name, middle_name, last_name, suffix, email, id_number, college, year_section, role, created_at FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        $_SESSION['error_message'] = "User not found.";
        header('Location: dashboard.php');
        exit();
    }
} catch (PDOException $e) {
    $_SESSION['error_message'] = "Database error: " . $e->getMessage();
    header('Location: dashboard.php');
    exit();
}

$pageTitle = "Admin Profile";
$isAdmin = true;
include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <h2><i class="fas fa-user-circle me-2"></i>Admin Profile</h2>
        <p class="text-muted">Manage your profile information.</p>
    </div>
</div>

<?php if ($message): ?>
<div class="row">
    <div class="col-lg-8 offset-lg-2">
        <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($message); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="row">
    <div class="col-lg-8 offset-lg-2">
        <div class="card">
            <div class="card-header">
                <h5>Profile Details</h5>
            </div>
            <div class="card-body">
                <form action="profile.php" method="POST">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="first_name" class="form-label">First Name</label>
                                <input type="text" class="form-control" id="first_name" name="first_name" value="<?php echo htmlspecialchars($user['first_name']); ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="middle_name" class="form-label">Middle Name</label>
                                <input type="text" class="form-control" id="middle_name" name="middle_name" value="<?php echo htmlspecialchars($user['middle_name'] ?? ''); ?>">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="last_name" class="form-label">Last Name</label>
                                <input type="text" class="form-control" id="last_name" name="last_name" value="<?php echo htmlspecialchars($user['last_name']); ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="suffix" class="form-label">Suffix</label>
                                <input type="text" class="form-control" id="suffix" name="suffix" value="<?php echo htmlspecialchars($user['suffix'] ?? ''); ?>" placeholder="Jr., Sr., III, etc.">
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email address</label>
                        <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="id_number" class="form-label">ID Number</label>
                                <input type="text" class="form-control" id="id_number" name="id_number" value="<?php echo htmlspecialchars($user['id_number'] ?? ''); ?>" placeholder="Optional for admin">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="college" class="form-label">College</label>
                                <select class="form-select" id="college" name="college">
                                    <option value="">Select college (optional)</option>
                                    <option value="Administration" <?php echo (($user['college'] ?? '') === 'Administration') ? 'selected' : ''; ?>>Administration</option>
                                    <option value="CA" <?php echo (($user['college'] ?? '') === 'CA') ? 'selected' : ''; ?>>College of Agriculture (CA)</option>
                                    <option value="CBEA" <?php echo (($user['college'] ?? '') === 'CBEA') ? 'selected' : ''; ?>>College of Business, Entrepreneurship and Accountancy (CBEA)</option>
                                    <option value="CCJE" <?php echo (($user['college'] ?? '') === 'CCJE') ? 'selected' : ''; ?>>College of Criminal Justice Education (CCJE)</option>
                                    <option value="CHM" <?php echo (($user['college'] ?? '') === 'CHM') ? 'selected' : ''; ?>>College of Hospitality Management (CHM)</option>
                                    <option value="CICS" <?php echo (($user['college'] ?? '') === 'CICS') ? 'selected' : ''; ?>>College of Information and Computing Sciences (CICS)</option>
                                    <option value="CTED" <?php echo (($user['college'] ?? '') === 'CTED') ? 'selected' : ''; ?>>College of Teacher Education (CTED)</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="year_section" class="form-label">Year & Section</label>
                                <select class="form-select" id="year_section" name="year_section">
                                    <option value="">Select year & section (optional)</option>
                                    <option value="N/A" <?php echo (($user['year_section'] ?? '') === 'N/A') ? 'selected' : ''; ?>>N/A (Admin)</option>
                                    <option value="1st Year - A" <?php echo (($user['year_section'] ?? '') === '1st Year - A') ? 'selected' : ''; ?>>1st Year - A</option>
                                    <option value="1st Year - B" <?php echo (($user['year_section'] ?? '') === '1st Year - B') ? 'selected' : ''; ?>>1st Year - B</option>
                                    <option value="1st Year - C" <?php echo (($user['year_section'] ?? '') === '1st Year - C') ? 'selected' : ''; ?>>1st Year - C</option>
                                    <option value="2nd Year - A" <?php echo (($user['year_section'] ?? '') === '2nd Year - A') ? 'selected' : ''; ?>>2nd Year - A</option>
                                    <option value="2nd Year - B" <?php echo (($user['year_section'] ?? '') === '2nd Year - B') ? 'selected' : ''; ?>>2nd Year - B</option>
                                    <option value="2nd Year - C" <?php echo (($user['year_section'] ?? '') === '2nd Year - C') ? 'selected' : ''; ?>>2nd Year - C</option>
                                    <option value="3rd Year - A" <?php echo (($user['year_section'] ?? '') === '3rd Year - A') ? 'selected' : ''; ?>>3rd Year - A</option>
                                    <option value="3rd Year - B" <?php echo (($user['year_section'] ?? '') === '3rd Year - B') ? 'selected' : ''; ?>>3rd Year - B</option>
                                    <option value="3rd Year - C" <?php echo (($user['year_section'] ?? '') === '3rd Year - C') ? 'selected' : ''; ?>>3rd Year - C</option>
                                    <option value="4th Year - A" <?php echo (($user['year_section'] ?? '') === '4th Year - A') ? 'selected' : ''; ?>>4th Year - A</option>
                                    <option value="4th Year - B" <?php echo (($user['year_section'] ?? '') === '4th Year - B') ? 'selected' : ''; ?>>4th Year - B</option>
                                    <option value="4th Year - C" <?php echo (($user['year_section'] ?? '') === '4th Year - C') ? 'selected' : ''; ?>>4th Year - C</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="role" class="form-label">Role</label>
                                <input type="text" class="form-control" id="role" value="<?php echo htmlspecialchars(ucfirst($user['role'])); ?>" disabled>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="created_at" class="form-label">Member Since</label>
                        <input type="text" class="form-control" id="created_at" value="<?php echo date('M j, Y', strtotime($user['created_at'])); ?>" disabled>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Save Changes</button>
                        <a href="../change_password.php" class="btn btn-warning"><i class="fas fa-key me-2"></i>Change Password</a>
                        <a href="dashboard.php" class="btn btn-secondary"><i class="fas fa-arrow-left me-2"></i>Back to Dashboard</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>