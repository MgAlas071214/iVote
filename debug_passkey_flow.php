<?php
// Debug script to test passkey flow
require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'includes/security.php';

header('Content-Type: text/plain');

echo "=== Passkey Flow Debug Test ===\n\n";

// Test 1: Check if TESTING010 election exists
echo "1. Checking TESTING010 election:\n";
$pdo = getDBConnection();
$stmt = $pdo->prepare("SELECT id, title, passkey, status FROM elections WHERE passkey = ?");
$stmt->execute(['TESTING010']);
$election = $stmt->fetch();

if ($election) {
    echo "   ✓ Found election ID {$election['id']}: {$election['title']}\n";
    echo "   ✓ Passkey: {$election['passkey']}\n";
    echo "   ✓ Status: {$election['status']}\n\n";
} else {
    echo "   ✗ TESTING010 election not found\n\n";
}

// Test 2: Test passkey verification endpoint
echo "2. Testing passkey verification endpoint:\n";
$testData = [
    'election_id' => $election['id'] ?? 9,
    'passkey' => 'TESTING010',
    'csrf_token' => generateCSRFToken()
];

echo "   Request data: " . json_encode($testData, JSON_PRETTY_PRINT) . "\n";

// Simulate the AJAX request
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SESSION['user_id'] = 1; // Mock user session
$_POST = $testData;

// Set up proper working directory
chdir('user');

// Capture output
ob_start();
include 'verify_passkey.php';
$response = ob_get_clean();

// Change back to root
cd('..');

echo "   Response: $response\n";
$responseData = json_decode($response, true);
if ($responseData && $responseData['success']) {
    echo "   ✓ Passkey verification successful\n\n";
} else {
    echo "   ✗ Passkey verification failed: " . ($responseData['message'] ?? 'Unknown error') . "\n\n";
}

// Test 3: Check vote.php passkey handling
echo "3. Testing vote.php passkey handling:\n";
$_GET = [
    'election_id' => $election['id'] ?? 9,
    'passkey' => 'TESTING010'
];

// Test the passkey validation logic from vote.php
$electionId = $_GET['election_id'];
$providedPasskey = trim($_GET['passkey'] ?? '');

echo "   Election ID: $electionId\n";
echo "   Provided passkey: '$providedPasskey'\n";

$stmt = $pdo->prepare("SELECT passkey FROM elections WHERE id = ?");
$stmt->execute([$electionId]);
$storedPasskey = $stmt->fetchColumn();

echo "   Stored passkey: '$storedPasskey'\n";
echo "   Comparison result: " . ($providedPasskey === $storedPasskey ? 'MATCH' : 'NO MATCH') . "\n";
echo "   Lengths: Provided=" . strlen($providedPasskey) . ", Stored=" . strlen($storedPasskey) . "\n\n";

// Test 4: Check for common issues
echo "4. Checking for common issues:\n";
echo "   PHP version: " . phpversion() . "\n";
echo "   Session status: " . (session_status() === PHP_SESSION_ACTIVE ? 'Active' : 'Inactive') . "\n";
echo "   CSRF token: " . $_SESSION['csrf_token'] ?? 'Not set' . "\n";
echo "   User ID: " . $_SESSION['user_id'] ?? 'Not set' . "\n\n";

echo "=== Debug Test Complete ===\n";
?>