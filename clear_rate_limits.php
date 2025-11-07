<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/security.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$client_ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clear_limits'])) {
    // Clear all rate limits for this user
    RateLimiter::clearAttempts($user_id . '_' . $client_ip, 'passkey_verify');
    RateLimiter::clearAttempts($user_id . '_' . $client_ip, 'login');
    
    // Clear session-based rate limits
    if (isset($_SESSION['rate_limits'])) {
        unset($_SESSION['rate_limits']);
    }
    
    $message = "Rate limits cleared successfully!";
}

// Check current rate limit status
$passkey_remaining = RateLimiter::getRemainingTime($user_id . '_' . $client_ip, 'passkey_verify');
$login_remaining = RateLimiter::getRemainingTime($user_id . '_' . $client_ip, 'login');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clear Rate Limits - OVS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h3>Rate Limit Management</h3>
                    </div>
                    <div class="card-body">
                        <?php if (isset($message)): ?>
                            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
                        <?php endif; ?>
                        
                        <h5>Current Rate Limit Status</h5>
                        <ul class="list-group mb-3">
                            <li class="list-group-item">
                                <strong>User ID:</strong> <?php echo htmlspecialchars($user_id); ?>
                            </li>
                            <li class="list-group-item">
                                <strong>IP Address:</strong> <?php echo htmlspecialchars($client_ip); ?>
                            </li>
                            <li class="list-group-item">
                                <strong>Passkey Verification:</strong> 
                                <?php if ($passkey_remaining > 0): ?>
                                    <span class="text-danger">Rate limited (<?php echo ceil($passkey_remaining / 60); ?> minutes remaining)</span>
                                <?php else: ?>
                                    <span class="text-success">No rate limit</span>
                                <?php endif; ?>
                            </li>
                            <li class="list-group-item">
                                <strong>Login:</strong> 
                                <?php if ($login_remaining > 0): ?>
                                    <span class="text-danger">Rate limited (<?php echo ceil($login_remaining / 60); ?> minutes remaining)</span>
                                <?php else: ?>
                                    <span class="text-success">No rate limit</span>
                                <?php endif; ?>
                            </li>
                        </ul>
                        
                        <form method="POST">
                            <button type="submit" name="clear_limits" class="btn btn-warning">Clear All Rate Limits</button>
                        </form>
                        
                        <hr>
                        
                        <h5>Quick Actions</h5>
                        <div class="d-grid gap-2">
                            <a href="user/elections.php" class="btn btn-primary">Go to Elections</a>
                            <a href="dashboard.php" class="btn btn-secondary">Go to Dashboard</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>