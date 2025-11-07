<?php
// Test the actual browser AJAX request
require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'includes/security.php';

// Start session
session_start();
$_SESSION['user_id'] = 1;
$_SESSION['csrf_token'] = generateCSRFToken();

echo "=== Testing Browser AJAX Request ===\n\n";

// Test the AJAX endpoint directly using curl
$testData = [
    'election_id' => 9,
    'passkey' => 'TESTING010',
    'csrf_token' => $_SESSION['csrf_token']
];

$jsonData = json_encode($testData);

echo "Test data: " . $jsonData . "\n\n";

// Use curl to test the endpoint
$ch = curl_init('http://localhost:8002/user/verify_passkey.php');
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Cookie: PHPSESSID=' . session_id()
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HEADER, true);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
$headers = substr($response, 0, $headerSize);
$body = substr($response, $headerSize);

curl_close($ch);

echo "HTTP Code: $httpCode\n";
echo "Headers:\n$headers\n";
echo "Response Body: $body\n\n";

$responseData = json_decode($body, true);
if ($responseData) {
    if ($responseData['success']) {
        echo "✓ AJAX PASSKEY VERIFICATION SUCCESSFUL!\n";
        echo "Message: {$responseData['message']}\n";
    } else {
        echo "✗ AJAX passkey verification failed:\n";
        echo "Message: {$responseData['message']}\n";
    }
} else {
    echo "✗ Invalid JSON response\n";
    echo "Raw response: $body\n";
}

echo "\n=== Test Complete ===\n";
?>