<?php
// Enhanced passkey verification with comprehensive error handling
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display errors to users
ini_set('log_errors', 1);

// Set timezone
date_default_timezone_set('Asia/Manila');

require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'includes/security.php';

// Set JSON response header
header('Content-Type: application/json');

// Initialize response
$response = ['success' => false, 'message' => 'An error occurred. Please try again.'];

try {
    // Check if user is logged in
    if (!isLoggedIn()) {
        $response['message'] = 'Please log in to access elections.';
        echo json_encode($response);
        exit;
    }

    // Only handle POST requests
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $response['message'] = 'Invalid request method.';
        echo json_encode($response);
        exit;
    }

    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        error_log('Passkey verification: Invalid JSON input');
        echo json_encode($response);
        exit;
    }

    // Validate required parameters
    if (!isset($input['election_id']) || !isset($input['passkey'])) {
        error_log('Passkey verification: Missing required parameters');
        $response['message'] = 'Missing required information.';
        echo json_encode($response);
        exit;
    }

    // Validate CSRF token
    if (!isset($input['csrf_token']) || !validateCSRFToken($input['csrf_token'])) {
        error_log('Passkey verification: CSRF token validation failed');
        $response['message'] = 'Security validation failed.';
        echo json_encode($response);
        exit;
    }

    // Get current user
    $user = getCurrentUser();
    if (!$user) {
        error_log('Passkey verification: Unable to get current user');
        $response['message'] = 'User authentication failed.';
        echo json_encode($response);
        exit;
    }

    $user_id = $user['id'];

    // Rate limiting check
    if (class_exists('RateLimiter')) {
        $rateLimiter = new RateLimiter();
        if (!$rateLimiter->checkLimit($user_id, 'passkey_verification', 5, 300)) { // 5 attempts per 5 minutes
            error_log("Passkey verification: Rate limit exceeded for user $user_id");
            $response['message'] = 'Too many attempts. Please try again later.';
            echo json_encode($response);
            exit;
        }
    }

    // Sanitize inputs
    if (class_exists('InputValidator')) {
        $election_id = InputValidator::sanitizeInt($input['election_id']);
        $passkey = InputValidator::sanitizeString(trim($input['passkey']));
    } else {
        $election_id = (int)$input['election_id'];
        $passkey = trim($input['passkey']);
    }

    // Validate election ID
    if ($election_id <= 0) {
        error_log('Passkey verification: Invalid election ID');
        $response['message'] = 'Invalid election.';
        echo json_encode($response);
        exit;
    }

    // Validate passkey
    if (empty($passkey)) {
        error_log('Passkey verification: Empty passkey');
        $response['message'] = 'Please enter a passkey.';
        echo json_encode($response);
        exit;
    }

    // Get database connection
    $pdo = getDBConnection();
    if (!$pdo) {
        error_log('Passkey verification: Database connection failed');
        echo json_encode($response);
        exit;
    }

    // Get election details
    $stmt = $pdo->prepare("SELECT id, title, passkey, start_date, end_date, status FROM elections WHERE id = ? AND status = 'active'");
    $stmt->execute([$election_id]);
    $election = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$election) {
        error_log("Passkey verification: Election not found or inactive (ID: $election_id)");
        $response['message'] = 'Election not found or not available.';
        echo json_encode($response);
        exit;
    }

    // Check if election requires a passkey
    if (empty($election['passkey'])) {
        error_log("Passkey verification: Election does not require passkey (ID: $election_id)");
        $response['message'] = 'This election does not require a passkey.';
        echo json_encode($response);
        exit;
    }

    // Check election timing
    $now = new DateTime();
    $start_date = new DateTime($election['start_date']);
    $end_date = new DateTime($election['end_date']);

    if ($now < $start_date) {
        error_log("Passkey verification: Election has not started yet (ID: $election_id)");
        $response['message'] = 'This election has not started yet.';
        echo json_encode($response);
        exit;
    }

    if ($now > $end_date) {
        error_log("Passkey verification: Election has ended (ID: $election_id)");
        $response['message'] = 'This election has ended.';
        echo json_encode($response);
        exit;
    }

    // Verify passkey (case-sensitive)
    if ($passkey !== $election['passkey']) {
        error_log("Passkey verification: Incorrect passkey for election $election_id by user $user_id");
        
        // Log security event
        if (class_exists('SecurityLogger')) {
            SecurityLogger::log('passkey_verification_failed', $user_id, [
                'election_id' => $election_id,
                'provided_passkey' => $passkey,
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
            ]);
        }
        
        $response['message'] = 'Incorrect passkey. Please try again.';
        echo json_encode($response);
        exit;
    }

    // Success - passkey is correct
    error_log("Passkey verification: Successful verification for election $election_id by user $user_id");
    
    // Log successful access
    if (class_exists('SecurityLogger')) {
        SecurityLogger::log('passkey_verification_success', $user_id, [
            'election_id' => $election_id,
            'election_title' => $election['title'],
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ]);
    }

    $response = [
        'success' => true,
        'message' => 'Access granted',
        'redirect_url' => "vote.php?election_id=" . $election_id
    ];

} catch (PDOException $e) {
    error_log('Passkey verification database error: ' . $e->getMessage());
    $response['message'] = 'Database error occurred. Please try again.';
} catch (Exception $e) {
    error_log('Passkey verification error: ' . $e->getMessage());
    $response['message'] = 'An unexpected error occurred. Please try again.';
}

echo json_encode($response);
?>