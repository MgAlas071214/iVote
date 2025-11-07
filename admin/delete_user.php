<?php
require_once '../config/database.php';
require_once '../includes/session.php';

// Require admin access
requireAdmin();

$pdo = getDBConnection();

// Get user ID from either GET or POST
$userId = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle POST request from the new delete form
    if (!isset($_POST['user_id']) || !is_numeric($_POST['user_id']) || !isset($_POST['confirm_delete'])) {
        header('Location: manage_users.php?error=invalid_request');
        exit();
    }
    $userId = $_POST['user_id'];
} else {
    // Handle GET request (legacy support)
    if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
        header('Location: manage_users.php?error=invalid_id');
        exit();
    }
    $userId = $_GET['id'];
}

// Prevent admin from deleting themselves
if ($userId == $_SESSION['user_id']) {
    header('Location: manage_users.php?error=cannot_delete_self');
    exit();
}

// Get user data to verify existence
$stmt = $pdo->prepare("SELECT first_name, last_name, role FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    header('Location: manage_users.php?error=user_not_found');
    exit();
}

try {
    // Start transaction
    $pdo->beginTransaction();
    
    // Delete user's staff assignments first (if any)
    $stmt = $pdo->prepare("DELETE FROM staff_assignments WHERE user_id = ?");
    $stmt->execute([$userId]);
    
    // Delete user's votes (due to foreign key constraints)
    $stmt = $pdo->prepare("DELETE FROM votes WHERE user_id = ?");
    $stmt->execute([$userId]);
    
    // Delete the user
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    
    // Commit transaction
    $pdo->commit();
    
    // Redirect with success message
    $userName = $user['first_name'] . ' ' . $user['last_name'];
    header('Location: manage_users.php?success=user_deleted&name=' . urlencode($userName));
    exit();
    
} catch (PDOException $e) {
    // Rollback transaction on error
    $pdo->rollback();
    
    // Redirect with error message
    header('Location: manage_users.php?error=delete_failed&details=' . urlencode($e->getMessage()));
    exit();
}
?>