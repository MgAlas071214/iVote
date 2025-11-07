<?php
require_once 'config/database.php';
require_once 'includes/security.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: X-Requested-With, Content-Type');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Check if request is AJAX or direct browser request
$isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
$isDirectRequest = isset($_GET['field']) && isset($_GET['value']);

if (!$isAjax && !$isDirectRequest) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid request method']);
    exit;
}

// Get parameters
$field = $_GET['field'] ?? '';
$value = $_GET['value'] ?? '';
$current_user_id = $_GET['user_id'] ?? null;

// Validate field type
$allowed_fields = ['email', 'id_number'];
if (!in_array($field, $allowed_fields)) {
    echo json_encode(['error' => 'Invalid field type']);
    exit;
}

// Sanitize value
if ($field === 'email') {
    $value = InputValidator::sanitizeEmail($value);
    if (!InputValidator::validateEmail($value)) {
        echo json_encode(['available' => false, 'message' => 'Invalid email format']);
        exit;
    }
} else {
    $value = InputValidator::sanitizeString($value);
    if (!InputValidator::validateIdNumber($value)) {
        echo json_encode(['available' => false, 'message' => 'Invalid ID number format']);
        exit;
    }
}

try {
    $pdo = getDBConnection();
    
    // Build query - exclude current user if editing profile
    $query = "SELECT id, first_name, last_name FROM users WHERE $field = ?";
    $params = [$value];
    
    if ($current_user_id) {
        $query .= " AND id != ?";
        $params[] = $current_user_id;
    }
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existing) {
        $response = [
            'available' => false,
            'message' => ($field === 'email') ? 
                'Email already registered' : 
                'ID number already registered',
            'existing_user' => [
                'name' => $existing['first_name'] . ' ' . $existing['last_name'],
                'email' => $existing['email'] ?? null
            ]
        ];
    } else {
        $response = [
            'available' => true,
            'message' => ($field === 'email') ? 
                'Email available' : 
                'ID number available'
        ];
    }
    
    echo json_encode($response);
    
} catch (Exception $e) {
    error_log('Availability check error: ' . $e->getMessage());
    echo json_encode(['error' => 'System error. Please try again.']);
}
?>