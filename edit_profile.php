<?php
require_once 'config/database.php';
require_once 'includes/session.php';

$pageTitle = 'Edit Profile';
require_once 'includes/header.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$pdo = getDBConnection();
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
    if (empty($first_name) || empty($last_name) || empty($email) || empty($id_number) || empty($college) || empty($year_section)) {
        $message = 'First name, last name, email, ID number, college, and year & section are required.';
        $messageType = 'danger';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Please enter a valid email address.';
        $messageType = 'danger';
    } else {
        try {
            // Check if email already exists (excluding current user)
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$email, $_SESSION['user_id']]);
            
            if ($stmt->rowCount() > 0) {
                $message = 'Email already exists. Please use a different email.';
                $messageType = 'danger';
            } else {
                // Check if ID number already exists (excluding current user)
                $stmt = $pdo->prepare("SELECT id FROM users WHERE id_number = ? AND id != ?");
                $stmt->execute([$id_number, $_SESSION['user_id']]);
                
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
                    
                    if ($stmt->execute([$first_name, $middle_name, $last_name, $suffix, $email, $id_number, $college, $year_section, $_SESSION['user_id']])) {
                        $message = 'Profile updated successfully!';
                        $messageType = 'success';
                        
                        // Update session data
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

// Fetch current user data
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        header('Location: login.php');
        exit();
    }
} catch (PDOException $e) {
    $message = 'Database error: ' . $e->getMessage();
    $messageType = 'danger';
    $user = [];
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2><i class="fas fa-user-edit me-2"></i>Edit Profile</h2>
                    <p class="text-muted mb-0">Update your personal information and academic details</p>
                </div>
                <a href="profile.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Back to Profile
                </a>
            </div>
        </div>
    </div>

    <?php if ($message): ?>
    <div class="row">
        <div class="col-lg-8 offset-lg-2">
            <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
                <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-triangle'; ?> me-2"></i>
                <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-lg-8 offset-lg-2">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-user-cog me-2"></i>Profile Information</h5>
                </div>
                <div class="card-body">
                    <form method="POST" class="needs-validation" novalidate>
                        <!-- Personal Information Section -->
                        <div class="mb-4">
                            <h6 class="text-primary mb-3"><i class="fas fa-user me-2"></i>Personal Information</h6>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="first_name" class="form-label">First Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="first_name" name="first_name" 
                                           value="<?php echo htmlspecialchars($user['first_name'] ?? ''); ?>" required>
                                    <div class="invalid-feedback">
                                        Please enter your first name.
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="middle_name" class="form-label">Middle Name <span class="text-muted">(Optional)</span></label>
                                    <input type="text" class="form-control" id="middle_name" name="middle_name" 
                                           value="<?php echo htmlspecialchars($user['middle_name'] ?? ''); ?>">
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="last_name" class="form-label">Last Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="last_name" name="last_name" 
                                           value="<?php echo htmlspecialchars($user['last_name'] ?? ''); ?>" required>
                                    <div class="invalid-feedback">
                                        Please enter your last name.
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="suffix" class="form-label">Suffix <span class="text-muted">(Optional)</span></label>
                                    <select class="form-select" id="suffix" name="suffix">
                                        <option value="">Select suffix (if applicable)</option>
                                        <option value="Jr." <?php echo (($user['suffix'] ?? '') === 'Jr.') ? 'selected' : ''; ?>>Jr.</option>
                                        <option value="Sr." <?php echo (($user['suffix'] ?? '') === 'Sr.') ? 'selected' : ''; ?>>Sr.</option>
                                        <option value="I" <?php echo (($user['suffix'] ?? '') === 'I') ? 'selected' : ''; ?>>I</option>
                                        <option value="II" <?php echo (($user['suffix'] ?? '') === 'II') ? 'selected' : ''; ?>>II</option>
                                        <option value="III" <?php echo (($user['suffix'] ?? '') === 'III') ? 'selected' : ''; ?>>III</option>
                                        <option value="IV" <?php echo (($user['suffix'] ?? '') === 'IV') ? 'selected' : ''; ?>>IV</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <hr>

                        <!-- Contact Information Section -->
                        <div class="mb-4">
                            <h6 class="text-primary mb-3"><i class="fas fa-envelope me-2"></i>Contact Information</h6>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                                    <input type="email" class="form-control" id="email" name="email" 
                                           value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" required>
                                    <div class="invalid-feedback">
                                        Please enter a valid email address.
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="id_number" class="form-label">ID Number <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="id_number" name="id_number" 
                                           value="<?php echo htmlspecialchars($user['id_number'] ?? ''); ?>" required>
                                    <div class="invalid-feedback">
                                        Please enter your ID number.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <hr>

                        <!-- Academic Information Section -->
                        <div class="mb-4">
                            <h6 class="text-primary mb-3"><i class="fas fa-graduation-cap me-2"></i>Academic Information</h6>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="college" class="form-label">College <span class="text-danger">*</span></label>
                        <select class="form-select" id="college" name="college" required>
                            <option value="">Select your college</option>
                            <option value="CA" <?php echo (($user['college'] ?? '') === 'CA') ? 'selected' : ''; ?>>College of Agriculture (CA)</option>
                            <option value="CBEA" <?php echo (($user['college'] ?? '') === 'CBEA') ? 'selected' : ''; ?>>College of Business, Entrepreneurship and Accountancy (CBEA)</option>
                            <option value="CCJE" <?php echo (($user['college'] ?? '') === 'CCJE') ? 'selected' : ''; ?>>College of Criminal Justice Education (CCJE)</option>
                            <option value="CHM" <?php echo (($user['college'] ?? '') === 'CHM') ? 'selected' : ''; ?>>College of Hospitality Management (CHM)</option>
                            <option value="CICS" <?php echo (($user['college'] ?? '') === 'CICS') ? 'selected' : ''; ?>>College of Information and Computing Sciences (CICS)</option>
                            <option value="CTED" <?php echo (($user['college'] ?? '') === 'CTED') ? 'selected' : ''; ?>>College of Teacher Education (CTED)</option>
                                    </select>
                                    <div class="invalid-feedback">
                                        Please select your college.
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="year_section" class="form-label">Year & Section <span class="text-danger">*</span></label>
                                    <select class="form-select" id="year_section" name="year_section" required>
                                        <option value="">Select your year and section</option>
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
                                    <div class="invalid-feedback">
                                        Please select your year and section.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <hr>

                        <!-- Action Buttons -->
                        <div class="d-flex gap-2 justify-content-end">
                            <a href="profile.php" class="btn btn-secondary">
                                <i class="fas fa-times me-2"></i>Cancel
                            </a>
                            <a href="change_password.php" class="btn btn-warning">
                                <i class="fas fa-key me-2"></i>Change Password
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Bootstrap form validation
(function() {
    'use strict';
    window.addEventListener('load', function() {
        var forms = document.getElementsByClassName('needs-validation');
        var validation = Array.prototype.filter.call(forms, function(form) {
            form.addEventListener('submit', function(event) {
                if (form.checkValidity() === false) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            }, false);
        });
    }, false);
})();
</script>

<?php require_once 'includes/footer.php'; ?>