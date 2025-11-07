<?php
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/security.php';

// Require admin access
requireAdmin();

$pdo = getDBConnection();
$response = ['success' => false, 'message' => '', 'data' => null];

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
    // Get user data for modal
    $userId = $_GET['id'];
    
    if (!is_numeric($userId)) {
        $response['message'] = 'Invalid user ID.';
        echo json_encode($response);
        exit();
    }
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if (!$user) {
        $response['message'] = 'User not found.';
        echo json_encode($response);
        exit();
    }
    
    $response['success'] = true;
    $response['user'] = $user;
    echo json_encode($response);
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'])) {
        $response['message'] = 'Invalid security token. Please try again.';
        echo json_encode($response);
        exit();
    }
    
    $userId = $_POST['user_id'];
    
    if (!is_numeric($userId)) {
        $response['message'] = 'Invalid user ID.';
        echo json_encode($response);
        exit();
    }
    
    // Get current user data
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if (!$user) {
        $response['message'] = 'User not found.';
        echo json_encode($response);
        exit();
    }
    
    $firstName = trim($_POST['first_name']);
    $middleName = trim($_POST['middle_name']);
    $lastName = trim($_POST['last_name']);
    $suffix = trim($_POST['suffix']);
    $email = trim($_POST['email']);
    $idNumber = trim($_POST['id_number']);
    $college = trim($_POST['college']);
    $yearSection = trim($_POST['year_section']);
    $role = $_POST['role'];
    $hasVoted = isset($_POST['has_voted']) ? 1 : 0;
    
    // Validation
    if (empty($firstName) || empty($lastName) || empty($email) || empty($idNumber) || empty($college) || empty($yearSection)) {
        $response['message'] = 'Please fill in all required fields.';
        echo json_encode($response);
        exit();
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $response['message'] = 'Please enter a valid email address.';
        echo json_encode($response);
        exit();
    }
    
    // Check for duplicate email (excluding current user)
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $stmt->execute([$email, $userId]);
    if ($stmt->fetch()) {
        $response['message'] = 'Email address is already in use.';
        echo json_encode($response);
        exit();
    }
    
    // Check for duplicate ID number (excluding current user)
    $stmt = $pdo->prepare("SELECT id FROM users WHERE id_number = ? AND id != ?");
    $stmt->execute([$idNumber, $userId]);
    if ($stmt->fetch()) {
        $response['message'] = 'ID number is already in use.';
        echo json_encode($response);
        exit();
    }
    
    try {
        // Update user
        $stmt = $pdo->prepare("
            UPDATE users SET 
                first_name = ?, middle_name = ?, last_name = ?, suffix = ?,
                email = ?, id_number = ?, college = ?, year_section = ?,
                role = ?, has_voted = ?
            WHERE id = ?
        ");
        
        $stmt->execute([
            $firstName, $middleName ?: null, $lastName, $suffix ?: null,
            $email, $idNumber, $college, $yearSection,
            $role, $hasVoted, $userId
        ]);
        
        $response['success'] = true;
        $response['message'] = 'User updated successfully!';
        
        // Get updated user data
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $response['user'] = $stmt->fetch();
        
    } catch (PDOException $e) {
        $response['message'] = 'Database error: ' . $e->getMessage();
    }
    
    echo json_encode($response);
    exit();
}

// If not AJAX request, return error
$response['message'] = 'Invalid request method.';
echo json_encode($response);
?>