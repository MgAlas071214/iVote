<?php
// Set timezone to Philippine Time
date_default_timezone_set('Asia/Manila');

// Include database connection
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/security.php';

// Require user to be logged in
requireLogin();

// Set content type to JSON
header('Content-Type: application/json');

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Get JSON input first
$input = json_decode(file_get_contents('php://input'), true);

// Validate input
if (!isset($input['election_id']) || !isset($input['passkey'])) {
    echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
    exit;
}

// Validate CSRF token (check both POST and JSON input for compatibility)
$csrf_token = $_POST['csrf_token'] ?? $input['csrf_token'] ?? '';
if (!validateCSRFToken($csrf_token)) {
    SecurityLogger::log('csrf_violation', ['action' => 'verify_passkey']);
    echo json_encode(['success' => false, 'message' => 'Security token validation failed.']);
    exit;
}

$user_id = getCurrentUser()['id'];
$client_ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

// Check rate limit for passkey verification (more lenient for passkey verification)
if (!RateLimiter::checkRateLimit($user_id . '_' . $client_ip, 'passkey_verify')) {
    SecurityLogger::log('passkey_rate_limit_exceeded', ['user_id' => $user_id, 'ip' => $client_ip]);
    $remainingTime = RateLimiter::getRemainingTime($user_id . '_' . $client_ip, 'passkey_verify');
    
    // Clear rate limit if it's been more than 5 minutes (more lenient than login)
    if ($remainingTime <= 600) { // 10 minutes remaining or less
        RateLimiter::clearAttempts($user_id . '_' . $client_ip, 'passkey_verify');
        SecurityLogger::log('passkey_rate_limit_cleared', ['user_id' => $user_id, 'ip' => $client_ip]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Too many attempts. Please try again in ' . ceil($remainingTime / 60) . ' minutes.']);
        exit;
    }
}

$election_id = InputValidator::sanitizeInt($input['election_id']);
$passkey = InputValidator::sanitizeString(trim($input['passkey']));

// Validate election ID
if ($election_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid election ID']);
    exit;
}

// Validate passkey
if (empty($passkey)) {
    echo json_encode(['success' => false, 'message' => 'Passkey cannot be empty']);
    exit;
}

try {
    // Get election details with passkey
    $stmt = $pdo->prepare("
        SELECT id, title, passkey, start_date, end_date, status 
        FROM elections 
        WHERE id = ? AND status = 'active'
    ");
    $stmt->execute([$election_id]);
    $election = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$election) {
        SecurityLogger::log('passkey_verify_invalid_election', ['user_id' => $user_id, 'election_id' => $election_id]);
        echo json_encode(['success' => false, 'message' => 'Election not found or not active']);
        exit;
    }
    
    // Check if election has a passkey requirement
    if (empty($election['passkey'])) {
        echo json_encode(['success' => false, 'message' => 'This election does not require a passkey']);
        exit;
    }
    
    // Verify passkey (case-sensitive comparison)
    $passkey_match = ($election['passkey'] === $passkey);

    // Debug information (remove in production)
    error_log("Passkey Debug - Election ID: $election_id, Expected: '{$election['passkey']}', Provided: '$passkey', Match: " . ($passkey_match ? 'YES' : 'NO'));

    if (!$passkey_match) {
        // Record failed attempt
        RateLimiter::recordAttempt($user_id . '_' . $client_ip, 'passkey_verify');
        
        SecurityLogger::log('passkey_verify_failed', [
            'user_id' => $user_id,
            'election_id' => $election_id,
            'ip' => $client_ip,
            'provided_passkey' => $passkey,
            'expected_passkey' => $election['passkey'],
            'passkey_length_provided' => strlen($passkey),
            'passkey_length_expected' => strlen($election['passkey'])
        ]);
        
        echo json_encode(['success' => false, 'message' => 'Invalid passkey. Please check your input and try again.']);
        exit;
    }
    
    // Clear rate limit on successful verification
    RateLimiter::clearAttempts($user_id . '_' . $client_ip, 'passkey_verify');
    
    SecurityLogger::log('passkey_verify_success', [
        'user_id' => $user_id,
        'election_id' => $election_id,
        'ip' => $client_ip
    ]);
    
    // Additional time-based validation
    $now = new DateTime();
    $start_date = new DateTime($election['start_date']);
    $end_date = new DateTime($election['end_date']);
    
    if ($now < $start_date) {
        echo json_encode(['success' => false, 'message' => 'Election has not started yet']);
        exit;
    }
    
    if ($now > $end_date) {
        echo json_encode(['success' => false, 'message' => 'Election has already ended']);
        exit;
    }
    
    // Passkey is valid
    echo json_encode([
        'success' => true, 
        'message' => 'Passkey verified successfully',
        'election_title' => $election['title']
    ]);
    
} catch (Exception $e) {
    // Log error for debugging
    error_log("Passkey verification error: " . $e->getMessage());
    
    echo json_encode([
        'success' => false, 
        'message' => 'An error occurred during verification. Please try again.'
    ]);
}
?>