<?php
require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'includes/security.php';

$pageTitle = 'Change Password';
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
    // Validate CSRF token
    if (!SecurityHelper::validateCSRFToken($_POST['csrf_token'] ?? '')) {
        SecurityLogger::log('csrf_violation', ['action' => 'change_password', 'user_id' => $_SESSION['user_id']]);
        $message = "Security token validation failed.";
        $messageType = 'danger';
    } else {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        // Validation
        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $message = 'All fields are required.';
            $messageType = 'danger';
        } elseif ($new_password !== $confirm_password) {
            $message = 'New password and confirmation do not match.';
            $messageType = 'danger';
        } elseif (strlen($new_password) < 6) {
            $message = 'New password must be at least 6 characters long.';
            $messageType = 'danger';
        } elseif ($current_password === $new_password) {
            $message = 'New password must be different from current password.';
            $messageType = 'danger';
        } else {
            try {
                // Fetch current user data
                $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
                $stmt->execute([$_SESSION['user_id']]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$user) {
                    $message = 'User not found.';
                    $messageType = 'danger';
                } elseif (!PasswordSecurity::verify($current_password, $user['password'])) {
                    $message = 'Current password is incorrect.';
                    $messageType = 'danger';
                    
                    // Log failed password change attempt
                    SecurityLogger::log('password_change_failed', [
                        'user_id' => $_SESSION['user_id'],
                        'reason' => 'incorrect_current_password'
                    ]);
                } else {
                    // Hash new password
                    $new_password_hash = PasswordSecurity::hash($new_password);
                    
                    // Update password in database (omit updated_at; column not present in schema)
                    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                    
                    if ($stmt->execute([$new_password_hash, $_SESSION['user_id']])) {
                        $message = 'Password changed successfully!';
                        $messageType = 'success';
                        
                        // Log successful password change
                        SecurityLogger::log('password_changed', [
                            'user_id' => $_SESSION['user_id']
                        ]);
                        
                        // Clear the form by redirecting after a short delay
                        header('refresh:3;url=' . ($_SESSION['user_role'] === 'admin' ? 'admin/profile.php' : 'profile.php'));
                    } else {
                        $message = 'Failed to update password. Please try again.';
                        $messageType = 'danger';
                    }
                }
            } catch (PDOException $e) {
                $message = 'Database error: ' . $e->getMessage();
                $messageType = 'danger';
                
                // Log database error
                SecurityLogger::log('password_change_error', [
                    'user_id' => $_SESSION['user_id'],
                    'error' => $e->getMessage()
                ]);
            }
        }
    }
}

// Determine back URL based on user role
$backUrl = ($_SESSION['user_role'] === 'admin') ? 'admin/profile.php' : 'profile.php';
?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0"><i class="fas fa-key me-2"></i>Change Password</h4>
                </div>
                <div class="card-body">
                    <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
                        <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-triangle'; ?> me-2"></i>
                        <?php echo htmlspecialchars($message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>
                    
                    <form method="POST" class="needs-validation change-password-form" novalidate>
                        <?php echo SecurityHelper::csrfTokenField(); ?>
                        
                        <div class="mb-3">
                            <label for="current_password" class="form-label">Current Password</label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="current_password" name="current_password" 
                                       autocomplete="current-password" required>
                                <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('current_password')">
                                    <i class="fas fa-eye" id="current_password_icon"></i>
                                </button>
                            </div>
                            <div class="invalid-feedback">
                                Please enter your current password.
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="new_password" class="form-label">New Password</label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="new_password" name="new_password" 
                                       autocomplete="new-password" minlength="6" required>
                                <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('new_password')">
                                    <i class="fas fa-eye" id="new_password_icon"></i>
                                </button>
                            </div>
                            <div class="form-text">Password must be at least 6 characters long.</div>
                            <div class="invalid-feedback">
                                Please enter a new password (minimum 6 characters).
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label for="confirm_password" class="form-label">Confirm New Password</label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                                       autocomplete="new-password" minlength="6" required>
                                <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('confirm_password')">
                                    <i class="fas fa-eye" id="confirm_password_icon"></i>
                                </button>
                            </div>
                            <div class="invalid-feedback">
                                Please confirm your new password.
                            </div>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Change Password
                            </button>
                            <a href="<?php echo htmlspecialchars($backUrl); ?>" class="btn btn-secondary">
                                <i class="fas fa-arrow-left me-2"></i>Back to Profile
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function togglePassword(fieldId) {
    const field = document.getElementById(fieldId);
    const icon = document.getElementById(fieldId + '_icon');
    
    if (field.type === 'password') {
        field.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        field.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

// Form validation
document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('.change-password-form');
    const newPassword = document.getElementById('new_password');
    const confirmPassword = document.getElementById('confirm_password');
    
    function validatePasswordMatch() {
        if (newPassword.value !== confirmPassword.value) {
            confirmPassword.setCustomValidity('Passwords do not match');
        } else {
            confirmPassword.setCustomValidity('');
        }
    }
    
    newPassword.addEventListener('input', validatePasswordMatch);
    confirmPassword.addEventListener('input', validatePasswordMatch);
    
    form.addEventListener('submit', function(event) {
        validatePasswordMatch();
        
        if (!form.checkValidity()) {
            event.preventDefault();
            event.stopPropagation();
        }
        
        form.classList.add('was-validated');
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>
