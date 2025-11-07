<?php
require_once 'config/database.php';
require_once 'config/social_auth.php';
require_once 'includes/session.php';

// Session is already started by includes/session.php

// Check if we have pending social data
if (!isset($_SESSION['pending_social_data']) || !isset($_SESSION['pending_provider'])) {
    header('Location: login.php');
    exit();
}

$socialData = $_SESSION['pending_social_data'];
$provider = $_SESSION['pending_provider'];
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    
    // Validation
    if (empty($email)) {
        $error = 'Email address is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        // Update social data with provided email
        $socialData['email'] = $email;
        
        try {
            // Create or update user
            $user = createOrUpdateSocialUser($provider, $socialData);
            
            if ($user) {
                // Clear pending data
                unset($_SESSION['pending_social_data']);
                unset($_SESSION['pending_provider']);
                
                // Login the user
                loginUser($user);
                
                // Check if user needs to complete profile
                if (needsProfileCompletion($user)) {
                    header('Location: complete_profile.php');
                } else {
                    // Redirect based on role
                    if ($user['role'] === 'admin') {
                        header('Location: admin/dashboard.php');
                    } else {
                        header('Location: user/dashboard.php');
                    }
                }
                exit();
            } else {
                $error = 'Registration failed. Please try again.';
            }
        } catch (Exception $e) {
            $error = 'Registration failed: ' . $e->getMessage();
        }
    }
}

$pageTitle = "Complete Registration";
include 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h4><i class="fas fa-user-plus me-2"></i>Complete Registration</h4>
            </div>
            <div class="card-body">
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    We need your email address to complete the registration process.
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <div class="mb-3">
                    <div class="d-flex align-items-center mb-3">
                        <?php if (!empty($socialData['avatar'])): ?>
                            <img src="<?php echo htmlspecialchars($socialData['avatar']); ?>" 
                                 alt="Profile" class="rounded-circle me-3" width="50" height="50">
                        <?php endif; ?>
                        <div>
                            <h6 class="mb-0"><?php echo htmlspecialchars($socialData['first_name'] . ' ' . $socialData['last_name']); ?></h6>
                            <small class="text-muted text-capitalize"><?php echo htmlspecialchars($provider); ?> Account</small>
                        </div>
                    </div>
                </div>
                
                <form method="POST" class="needs-validation" novalidate>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" class="form-control" id="email" name="email" 
                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" 
                               required>
                        <div class="invalid-feedback">
                            Please enter a valid email address.
                        </div>
                        <div class="form-text">
                            This email will be used for your account and voting notifications.
                        </div>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-check me-2"></i>Complete Registration
                        </button>
                    </div>
                </form>
                
                <hr>
                <div class="text-center">
                    <a href="login.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Back to Login
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>