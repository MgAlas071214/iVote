<?php
require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'includes/security.php';
require_once 'includes/file_upload.php';

$pageTitle = 'User Profile';
require_once 'includes/header.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$pdo = getDBConnection();
$message = '';
$messageType = '';

// Handle avatar upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['avatar'])) {
    // Validate CSRF token
    if (!SecurityHelper::validateCSRFToken($_POST['csrf_token'] ?? '')) {
        SecurityLogger::log('csrf_violation', ['action' => 'upload_avatar', 'user_id' => $_SESSION['user_id']]);
        $message = "Security token validation failed.";
        $messageType = 'danger';
    } else {
        $uploadResult = SecureFileUpload::uploadImage($_FILES['avatar'], 'avatars');
        if ($uploadResult['success']) {
            // Delete old avatar if it exists
            if (!empty($user['avatar'])) {
                SecureFileUpload::deleteFile($user['avatar'], 'avatars');
            }
            
            // Update user's avatar in database
            $stmt = $pdo->prepare("UPDATE users SET avatar = ? WHERE id = ?");
            if ($stmt->execute([$uploadResult['filename'], $_SESSION['user_id']])) {
                $message = 'Avatar uploaded successfully!';
                $messageType = 'success';
            } else {
                $message = 'Failed to update avatar in database.';
                $messageType = 'danger';
                SecureFileUpload::deleteFile($uploadResult['filename'], 'avatars'); // Remove uploaded file
            }
        } else {
            $message = $uploadResult['error'];
            $messageType = 'danger';
        }
    }
}

// Fetch complete user data from database
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if (!$user) {
    header('Location: login.php');
    exit();
}

// Construct full name
$fullName = trim($user['first_name']);
if (!empty($user['middle_name'])) {
    $fullName .= ' ' . trim($user['middle_name']);
}
$fullName .= ' ' . trim($user['last_name']);
if (!empty($user['suffix'])) {
    $fullName .= ' ' . trim($user['suffix']);
}

// Function to get full college name from code
function getFullCollegeName($collegeCode) {
    $collegeNames = [
        'CA' => 'College of Agriculture',
        'CBEA' => 'College of Business, Entrepreneurship and Accountancy',
        'CCJE' => 'College of Criminal Justice Education',
        'CHM' => 'College of Hospitality Management',
        'CICS' => 'College of Information and Computing Sciences',
        'CTED' => 'College of Teacher Education',
        'Administration' => 'Administration'
    ];
    
    return isset($collegeNames[$collegeCode]) ? $collegeNames[$collegeCode] : $collegeCode;
}

?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-header">
                    <h2>User Profile</h2>
                </div>
                <div class="card-body">
                    <!-- Avatar Section -->
                    <div class="row mb-4">
                        <div class="col-md-12 text-center">
                            <div class="mb-3">
                                <?php if ($user['avatar']): ?>
                                    <img src="uploads/avatars/<?php echo htmlspecialchars($user['avatar']); ?>" 
                                         alt="User Avatar" 
                                         class="rounded-circle" 
                                         style="width: 120px; height: 120px; object-fit: cover; border: 3px solid #007bff;">
                                <?php else: ?>
                                    <div class="rounded-circle bg-secondary d-flex align-items-center justify-content-center mx-auto" 
                                         style="width: 120px; height: 120px; border: 3px solid #007bff;">
                                        <i class="fas fa-user fa-3x text-white"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <form method="POST" enctype="multipart/form-data" class="d-inline-block" id="avatar-form">
                                <?php echo SecurityHelper::csrfTokenField(); ?>
                                <div class="mb-2">
                                    <input type="file" class="form-control" id="avatar" name="avatar" 
                                           accept="image/jpeg,image/png,image/gif,image/webp" required>
                                </div>
                                <button type="submit" class="btn btn-primary btn-sm">
                                    <i class="fas fa-upload me-1"></i>Upload Avatar
                                </button>
                            </form>
                        </div>
                    </div>
                    
                    <hr class="mb-4">
                    <!-- Profile Information -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label fw-bold">ID Number:</label>
                                <p class="mb-0"><?php echo htmlspecialchars($user['id_number'] ?? 'Not provided'); ?></p>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold">Full Name:</label>
                                <p class="mb-0"><?php echo htmlspecialchars($fullName); ?></p>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold">Email:</label>
                                <p class="mb-0"><?php echo htmlspecialchars($user['email']); ?></p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label fw-bold">College:</label>
                                <p class="mb-0"><?php echo htmlspecialchars(getFullCollegeName($user['college'] ?? 'Not provided')); ?></p>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold">Year & Section:</label>
                                <p class="mb-0"><?php echo htmlspecialchars($user['year_section'] ?? 'Not provided'); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <?php if (empty($user['id_number']) || empty($user['college']) || empty($user['year_section'])): ?>
                    <div class="alert alert-warning mt-3">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Your profile is incomplete. Please <a href="complete_profile.php" class="alert-link">complete your profile</a> to access all features.
                    </div>
                    <?php endif; ?>
                    
                    <div class="mt-4 d-flex gap-2">
                        <a href="edit_profile.php" class="btn btn-primary">
                            <i class="fas fa-edit me-2"></i>Edit Profile
                        </a>
                        <a href="change_password.php" class="btn btn-warning">
                            <i class="fas fa-key me-2"></i>Change Password
                        </a>
                        <a href="<?php echo $user['role'] === 'admin' ? 'admin/dashboard.php' : 'user/dashboard.php'; ?>" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Check if avatar was successfully uploaded
    <?php if ($messageType === 'success' && strpos($message, 'Avatar uploaded successfully') !== false): ?>
        // Update navbar avatar
        updateNavbarAvatar();
    <?php endif; ?>
    
    function updateNavbarAvatar() {
        // Get the current avatar from the profile page
        const profileAvatar = document.querySelector('img[alt="User Avatar"]');
        const navbarAvatar = document.getElementById('navbar-avatar');
        const navbarAvatarIcon = document.getElementById('navbar-avatar-icon');
        
        if (profileAvatar && profileAvatar.src) {
            // If navbar has an avatar image, update it
            if (navbarAvatar) {
                navbarAvatar.src = profileAvatar.src;
            } 
            // If navbar has an icon instead, replace it with avatar image
            else if (navbarAvatarIcon) {
                const newAvatar = document.createElement('img');
                newAvatar.src = profileAvatar.src;
                newAvatar.alt = 'User Avatar';
                newAvatar.className = 'rounded-circle me-2';
                newAvatar.id = 'navbar-avatar';
                newAvatar.style.cssText = 'width: 30px; height: 30px; object-fit: cover;';
                
                // Replace the icon with the image
                navbarAvatarIcon.parentNode.replaceChild(newAvatar, navbarAvatarIcon);
            }
        }
    }
});
</script>

<?php
require_once 'includes/footer.php';
?>