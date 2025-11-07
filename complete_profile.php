<?php
require_once 'config/database.php';
require_once 'includes/session.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$user = getCurrentUser();
$error = '';
$success = '';

// Check if profile is already complete
if (!empty($user['id_number']) && !empty($user['college']) && !empty($user['year_section'])) {
    // Profile already complete, redirect to dashboard
    if ($user['role'] === 'admin') {
        header('Location: admin/dashboard.php');
    } else {
        header('Location: user/dashboard.php');
    }
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_number = trim($_POST['id_number'] ?? '');
    $college = trim($_POST['college'] ?? '');
    $year_section = trim($_POST['year_section'] ?? '');
    
    // Validation
    if (empty($id_number) || empty($college) || empty($year_section)) {
        $error = 'All fields are required to complete your profile.';
    } else {
        $pdo = getDBConnection();
        
        // Check if ID number already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE id_number = ? AND id != ?");
        $stmt->execute([$id_number, $user['id']]);
        
        if ($stmt->rowCount() > 0) {
            $error = 'ID number already exists. Please use a different ID number.';
        } else {
            // Update user profile
            $stmt = $pdo->prepare("
                UPDATE users SET 
                    id_number = ?, 
                    college = ?, 
                    year_section = ?
                WHERE id = ?
            ");
            
            if ($stmt->execute([$id_number, $college, $year_section, $user['id']])) {
                $success = 'Profile completed successfully!';
                
                // Update session data
                $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
                $stmt->execute([$user['id']]);
                $updatedUser = $stmt->fetch();
                $_SESSION['user'] = $updatedUser;
                
                // Redirect after a short delay
                header('refresh:2;url=' . ($user['role'] === 'admin' ? 'admin/dashboard.php' : 'user/dashboard.php'));
            } else {
                $error = 'Failed to update profile. Please try again.';
            }
        }
    }
}

$pageTitle = "Complete Profile";
include 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h4><i class="fas fa-user-edit me-2"></i>Complete Your Profile</h4>
            </div>
            <div class="card-body">
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    Please complete your profile to access the voting system.
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <?php echo htmlspecialchars($success); ?>
                        <br><small>Redirecting to dashboard...</small>
                    </div>
                <?php endif; ?>
                
                <div class="mb-3">
                    <div class="d-flex align-items-center mb-3">
                        <?php if (!empty($user['avatar'])): ?>
                            <img src="<?php echo htmlspecialchars($user['avatar']); ?>" 
                                 alt="Profile" class="rounded-circle me-3" width="50" height="50">
                        <?php endif; ?>
                        <div>
                            <h6 class="mb-0"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h6>
                            <small class="text-muted"><?php echo htmlspecialchars($user['email']); ?></small>
                        </div>
                    </div>
                </div>
                
                <form method="POST" class="needs-validation" novalidate>
                    <div class="mb-3">
                        <label for="id_number" class="form-label">ID Number</label>
                        <input type="text" class="form-control" id="id_number" name="id_number" 
                               value="<?php echo htmlspecialchars($_POST['id_number'] ?? ''); ?>" 
                               required>
                        <div class="invalid-feedback">
                            Please enter your ID number.
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="college" class="form-label">College</label>
                        <select class="form-select" id="college" name="college" required>
                            <option value="">Select your college</option>
                            <option value="CA" <?php echo (($_POST['college'] ?? '') === 'CA') ? 'selected' : ''; ?>>College of Agriculture (CA)</option>
                            <option value="CBEA" <?php echo (($_POST['college'] ?? '') === 'CBEA') ? 'selected' : ''; ?>>College of Business, Entrepreneurship and Accountancy (CBEA)</option>
                            <option value="CCJE" <?php echo (($_POST['college'] ?? '') === 'CCJE') ? 'selected' : ''; ?>>College of Criminal Justice Education (CCJE)</option>
                            <option value="CHM" <?php echo (($_POST['college'] ?? '') === 'CHM') ? 'selected' : ''; ?>>College of Hospitality Management (CHM)</option>
                            <option value="CICS" <?php echo (($_POST['college'] ?? '') === 'CICS') ? 'selected' : ''; ?>>College of Information and Computing Sciences (CICS)</option>
                            <option value="CTED" <?php echo (($_POST['college'] ?? '') === 'CTED') ? 'selected' : ''; ?>>College of Teacher Education (CTED)</option>
                        </select>
                        <div class="invalid-feedback">
                            Please select your college.
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="year_section" class="form-label">Year & Section</label>
                        <select class="form-select" id="year_section" name="year_section" required>
                            <option value="">Select your year and section</option>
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
                    
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-check me-2"></i>Complete Profile
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>