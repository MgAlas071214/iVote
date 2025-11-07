<?php
require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'includes/security.php';

// Auto-login for testing purposes
try {
    $pdo = getDBConnection();
    
    // Get the admin user
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = 'admin@ovs.com' AND is_active = 1");
    $stmt->execute();
    $user = $stmt->fetch();
    
    if ($user) {
        // Use the proper loginUser function to create session and database record
        loginUser($user);
        
        echo "<!DOCTYPE html>
<html>
<head>
    <title>Auto Login</title>
    <meta http-equiv='refresh' content='2;url=user/elections.php'>
    <style>
        body { font-family: Arial, sans-serif; text-align: center; padding: 50px; }
        .success { color: green; font-size: 18px; }
        .loading { color: #666; margin-top: 20px; }
    </style>
</head>
<body>
    <div class='success'>✓ Successfully logged in as {$user['first_name']} {$user['last_name']}</div>
    <div class='loading'>Redirecting to elections page in 2 seconds...</div>
    <div style='margin-top: 20px;'>
        <a href='user/elections.php'>Click here if not redirected automatically</a>
    </div>
</body>
</html>";
        
    } else {
        echo "<!DOCTYPE html>
<html>
<head>
    <title>Login Error</title>
    <style>
        body { font-family: Arial, sans-serif; text-align: center; padding: 50px; }
        .error { color: red; font-size: 18px; }
    </style>
</head>
<body>
    <div class='error'>✗ Admin user not found</div>
    <div style='margin-top: 20px;'>
        <a href='login.php'>Go to login page</a>
    </div>
</body>
</html>";
    }
    
} catch (Exception $e) {
    echo "<!DOCTYPE html>
<html>
<head>
    <title>Login Error</title>
    <style>
        body { font-family: Arial, sans-serif; text-align: center; padding: 50px; }
        .error { color: red; font-size: 18px; }
    </style>
</head>
<body>
    <div class='error'>✗ Error: " . htmlspecialchars($e->getMessage()) . "</div>
    <div style='margin-top: 20px;'>
        <a href='login.php'>Go to login page</a>
    </div>
</body>
</html>";
}
?>