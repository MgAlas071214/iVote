<?php
// Registration Diagnostic Tool
echo "<h1>🔍 Registration Diagnostic Tool</h1>";

require_once 'config/database.php';

// Check if email exists in database
if (isset($_GET['email'])) {
    $email = $_GET['email'];
    echo "<h3>Checking email: " . htmlspecialchars($email) . "</h3>";
    
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("SELECT id, first_name, last_name, email, id_number FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            echo "<div style='background: #ffebee; padding: 15px; border: 1px solid #f44336; border-radius: 5px; margin: 10px 0;'>";
            echo "<h4>❌ EMAIL ALREADY EXISTS</h4>";
            echo "<p><strong>Name:</strong> " . htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) . "</p>";
            echo "<p><strong>Email:</strong> " . htmlspecialchars($user['email']) . "</p>";
            echo "<p><strong>ID Number:</strong> " . htmlspecialchars($user['id_number']) . "</p>";
            echo "<p><strong>User ID:</strong> " . $user['id'] . "</p>";
            echo "</div>";
            echo "<p><strong>✅ This is why registration is declined!</strong></p>";
            echo "<p>You have two options:</p>";
            echo "<ol>";
            echo "<li><a href='login.php'>Login to your existing account</a></li>";
            echo "<li><a href='login.php#forgot-password'>Reset your password if you forgot it</a></li>";
            echo "</ol>";
        } else {
            echo "<div style='background: #e8f5e8; padding: 15px; border: 1px solid #4caf50; border-radius: 5px; margin: 10px 0;'>";
            echo "<h4>✅ EMAIL IS AVAILABLE</h4>";
            echo "<p>This email is not registered and can be used for registration.</p>";
            echo "</div>";
        }
    } catch (Exception $e) {
        echo "<div style='background: #fff3e0; padding: 15px; border: 1px solid #ff9800; border-radius: 5px; margin: 10px 0;'>";
        echo "<h4>⚠️ Database Error</h4>";
        echo "<p>" . $e->getMessage() . "</p>";
        echo "</div>";
    }
}

// Simple form for testing
echo "<h3>Test Email Availability</h3>";
echo "<form method='GET'>";
echo "<input type='email' name='email' placeholder='Enter email to test' required style='padding: 8px; margin: 5px; width: 300px;'>";
echo "<button type='submit' style='padding: 8px 15px; background: #2196f3; color: white; border: none; border-radius: 3px; cursor: pointer;'>Check Email</button>";
echo "</form>";

// Show all existing users (limited)
echo "<h3>📋 Existing Users (First 5)</h3>";
try {
    $pdo = getDBConnection();
    $stmt = $pdo->query("SELECT id, first_name, last_name, email, id_number FROM users LIMIT 5");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($users) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%; max-width: 800px;'>";
        echo "<tr style='background: #f5f5f5;'>";
        echo "<th style='padding: 10px;'>ID</th>";
        echo "<th style='padding: 10px;'>Name</th>";
        echo "<th style='padding: 10px;'>Email</th>";
        echo "<th style='padding: 10px;'>ID Number</th>";
        echo "</tr>";
        
        foreach ($users as $user) {
            echo "<tr>";
            echo "<td style='padding: 10px;'>" . $user['id'] . "</td>";
            echo "<td style='padding: 10px;'>" . htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) . "</td>";
            echo "<td style='padding: 10px;'>" . htmlspecialchars($user['email']) . "</td>";
            echo "<td style='padding: 10px;'>" . htmlspecialchars($user['id_number']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No users found in database.</p>";
    }
} catch (Exception $e) {
    echo "<p>Error loading users: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><a href='register.php'>← Back to Registration</a> | <a href='login.php'>→ Go to Login</a></p>";
?>