<?php
require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'includes/security.php';

// Redirect if already logged in
redirectByRole();

// Generate CSRF token early to ensure it exists
generateCSRFToken();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        SecurityLogger::log('csrf_violation', ['action' => 'login']);
        $error = 'Security token validation failed. Please refresh the page and try again.';
    } else {
        $login_identifier = InputValidator::sanitizeString($_POST['login_identifier'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if (empty($login_identifier) || empty($password)) {
            $error = 'Please enter both email/ID number and password.';
        } else {
            // Check rate limiting
            $clientIP = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            if (!RateLimiter::checkRateLimit($clientIP, 'login')) {
                $remainingTime = RateLimiter::getRemainingTime($clientIP, 'login');
                SecurityLogger::log('rate_limit_exceeded', ['ip' => $clientIP, 'action' => 'login']);
                $error = 'Too many login attempts. Please try again in ' . ceil($remainingTime / 60) . ' minutes.';
            } else {
        // Validate user credentials
        try {
            $pdo = getDBConnection();
            if (!$pdo) {
                $error = "System temporarily unavailable. Please try again later.";
            } else {
                // Check if input is email or ID number
                if (filter_var($login_identifier, FILTER_VALIDATE_EMAIL)) {
                    // Login with email
                    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1");
                } else {
                    // Login with ID number
                    $stmt = $pdo->prepare("SELECT * FROM users WHERE id_number = ? AND is_active = 1");
                }
                
                $stmt->execute([$login_identifier]);
                $user = $stmt->fetch();
            }
        } catch (PDOException $e) {
            error_log("Login database error: " . $e->getMessage());
            $error = "System temporarily unavailable. Please try again later.";
        } catch (Exception $e) {
            error_log("Login error: " . $e->getMessage());
            $error = "An error occurred during login. Please try again.";
        }
        
                if (isset($user) && $user && PasswordSecurity::verify($password, $user['password'])) {
                    // Check if password needs rehashing
                    if (PasswordSecurity::needsRehash($user['password'])) {
                        $newHash = PasswordSecurity::hash($password);
                        $updateStmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                        $updateStmt->execute([$newHash, $user['id']]);
                    }
                    
                    // Clear rate limiting on successful login
                    RateLimiter::clearAttempts($clientIP, 'login');
                    
                    // Log successful login
                    SecurityLogger::log('login_success', ['user_id' => $user['id'], 'email' => $user['email']]);
                    
                    // Login successful
                    loginUser($user);
                    
                    // Redirect based on role
                    if ($user['role'] === 'admin') {
                        header('Location: admin/dashboard.php');
                    } else {
                        header('Location: user/dashboard.php');
                    }
                    exit();
                } else {
                    // Record failed attempt
                    RateLimiter::recordAttempt($clientIP, 'login');
                    SecurityLogger::log('login_failed', ['identifier' => $login_identifier, 'ip' => $clientIP]);
                    $error = 'Invalid email/ID number or password.';
                }
            }
        }
    }
}

$pageTitle = "Login";
include 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h4><i class="fas fa-sign-in-alt me-2"></i>Login</h4>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <form method="POST" class="needs-validation login-form" novalidate>
                    <?php echo csrfTokenField(); ?>
                    <div class="mb-3">
                        <label for="login_identifier" class="form-label">Email Address or ID Number</label>
                        <input type="text" class="form-control" id="login_identifier" name="login_identifier" 
                               value="<?php echo htmlspecialchars($_POST['login_identifier'] ?? ''); ?>" 
                               placeholder="Enter your email or ID number"
                               required>
                        <div class="invalid-feedback">
                            Please enter your email address or ID number.
                        </div>
                        <div class="form-text">
                            You can login using either your email address or your ID number.
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" required autocomplete="current-password">
                        <div class="invalid-feedback">
                            Please enter your password.
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="remember" name="remember">
                            <label class="form-check-label" for="remember">
                                Remember me
                            </label>
                        </div>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-sign-in-alt me-2"></i>Login
                        </button>
                    </div>
                </form>
                
                <hr>
                <p class="text-center mb-0">
                    Don't have an account? <a href="register.php">Register here</a>
                </p>
            </div>
        </div>
        

    </div>
</div>

<?php 
include 'includes/footer.php'; 
?>
