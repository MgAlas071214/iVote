<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Start session and check admin access
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$isAdmin = true;
$message = '';
$messageType = '';

// Get colleges for dropdown
$colleges = [
    ['college' => 'College of Engineering'],
    ['college' => 'College of Business'],
    ['college' => 'College of Arts and Sciences'],
    ['college' => 'College of Education'],
    ['college' => 'College of Medicine'],
    ['college' => 'College of Law'],
    ['college' => 'College of Nursing'],
    ['college' => 'College of Agriculture']
];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $message = 'Invalid security token. Please try again.';
        $messageType = 'danger';
    } else {
        // Get form data
        $first_name = trim($_POST['first_name']);
        $last_name = trim($_POST['last_name']);
        $email = trim($_POST['email']);
        $id_number = trim($_POST['id_number']);
        $college = trim($_POST['college']);
        $year_section = trim($_POST['year_section']);
        $role = trim($_POST['role']);
        $password = trim($_POST['password']);
        $confirm_password = trim($_POST['confirm_password']);
        
        // Validation
        $errors = [];
        
        if (empty($first_name)) $errors[] = 'First name is required';
        if (empty($last_name)) $errors[] = 'Last name is required';
        if (empty($email)) $errors[] = 'Email is required';
        if (empty($id_number)) $errors[] = 'ID number is required';
        if (empty($college)) $errors[] = 'College is required';
        if (empty($year_section)) $errors[] = 'Year/Section is required';
        if (empty($role)) $errors[] = 'Role is required';
        if (empty($password)) $errors[] = 'Password is required';
        if ($password !== $confirm_password) $errors[] = 'Passwords do not match';
        
        // Check email format
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid email format';
        }
        
        // Check password strength
        if (strlen($password) < 6) {
            $errors[] = 'Password must be at least 6 characters long';
        }
        
        if (empty($errors)) {
            try {
                // Check if email or ID number already exists
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? OR id_number = ?");
                $stmt->execute([$email, $id_number]);
                
                if ($stmt->fetch()) {
                    $message = 'Email or ID number already exists';
                    $messageType = 'danger';
                } else {
                    // Hash password
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    
                    // Insert new user
                    $stmt = $pdo->prepare("
                        INSERT INTO users (first_name, last_name, email, password, id_number, college, year_section, role, has_voted) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0)
                    ");
                    
                    if ($stmt->execute([$first_name, $last_name, $email, $hashed_password, $id_number, $college, $year_section, $role])) {
                        $message = 'User added successfully!';
                        $messageType = 'success';
                        
                        // Clear form data on success
                        $first_name = $last_name = $email = $id_number = $college = $year_section = $role = '';
                    } else {
                        $message = 'Error adding user. Please try again.';
                        $messageType = 'danger';
                    }
                }
            } catch (PDOException $e) {
                $message = 'Database error: ' . $e->getMessage();
                $messageType = 'danger';
            }
        } else {
            $message = implode('<br>', $errors);
            $messageType = 'danger';
        }
    }
}

// Generate CSRF token
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add User - OVS Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container mt-4">
        <!-- Success/Error Messages -->
        <?php if (!empty($message)): ?>
        <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="fas fa-user-plus me-2"></i>Add New User</h2>
                    <a href="manage_users.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Back to Manage Users
                    </a>
                </div>
            </div>
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-user-plus me-2"></i>User Information</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="first_name" class="form-label">First Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="first_name" name="first_name" 
                                           value="<?php echo isset($first_name) ? htmlspecialchars($first_name) : ''; ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="last_name" class="form-label">Last Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="last_name" name="last_name" 
                                           value="<?php echo isset($last_name) ? htmlspecialchars($last_name) : ''; ?>" required>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                                    <input type="email" class="form-control" id="email" name="email" 
                                           value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="id_number" class="form-label">ID Number <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="id_number" name="id_number" 
                                           value="<?php echo isset($id_number) ? htmlspecialchars($id_number) : ''; ?>" required>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="college" class="form-label">College <span class="text-danger">*</span></label>
                                    <select class="form-select" id="college" name="college" required>
                                        <option value="">Select College</option>
                                        <?php foreach ($colleges as $college_option): ?>
                                        <option value="<?php echo htmlspecialchars($college_option['college']); ?>"
                                                <?php echo (isset($college) && $college == $college_option['college']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($college_option['college']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="year_section" class="form-label">Year/Section <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="year_section" name="year_section" 
                                           placeholder="e.g., 1A, 2B, 3C" 
                                           value="<?php echo isset($year_section) ? htmlspecialchars($year_section) : ''; ?>" required>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="role" class="form-label">Role <span class="text-danger">*</span></label>
                                    <select class="form-select" id="role" name="role" required>
                                        <option value="">Select Role</option>
                                        <option value="user" <?php echo (isset($role) && $role == 'user') ? 'selected' : ''; ?>>User</option>
                                        <option value="admin" <?php echo (isset($role) && $role == 'admin') ? 'selected' : ''; ?>>Admin</option>
                                    </select>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                                    <input type="password" class="form-control" id="password" name="password" 
                                           minlength="6" required>
                                    <div class="form-text">Password must be at least 6 characters long.</div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="confirm_password" class="form-label">Confirm Password <span class="text-danger">*</span></label>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                                           minlength="6" required>
                                </div>
                            </div>

                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <a href="manage_users.php" class="btn btn-secondary me-md-2">Cancel</a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Add User
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Password confirmation validation
        document.getElementById('confirm_password').addEventListener('input', function() {
            const password = document.getElementById('password').value;
            const confirmPassword = this.value;
            
            if (password !== confirmPassword) {
                this.setCustomValidity('Passwords do not match');
            } else {
                this.setCustomValidity('');
            }
        });
    </script>
</body>
</html>