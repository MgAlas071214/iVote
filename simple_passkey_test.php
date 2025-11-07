<?php
// Simple test for passkey verification
require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'includes/security.php';

// Start session
session_start();
$_SESSION['user_id'] = 1;

echo "=== Simple Passkey Test ===\n\n";

// Get the election
$pdo = getDBConnection();
$stmt = $pdo->prepare("SELECT id, title, passkey FROM elections WHERE passkey = ?");
$stmt->execute(['TESTING010']);
$election = $stmt->fetch();

if (!$election) {
    echo "✗ TESTING010 election not found\n";
    exit;
}

echo "Election found:\n";
echo "- ID: {$election['id']}\n";
echo "- Title: {$election['title']}\n";
echo "- Passkey: '{$election['passkey']}'\n";
echo "- Passkey length: " . strlen($election['passkey']) . "\n\n";

// Test passkey comparison
$testPasskey = 'TESTING010';
echo "Testing passkey comparison:\n";
echo "- Test passkey: '{$testPasskey}'\n";
echo "- Test passkey length: " . strlen($testPasskey) . "\n";
echo "- Comparison: " . ($election['passkey'] === $testPasskey ? 'MATCH' : 'NO MATCH') . "\n";
echo "- strcmp result: " . strcmp($election['passkey'], $testPasskey) . "\n";
echo "- hash_equals: " . (hash_equals($election['passkey'], $testPasskey) ? 'TRUE' : 'FALSE') . "\n\n";

// Test with trim
echo "Testing with trim():\n";
echo "- Trimmed election passkey: '" . trim($election['passkey']) . "'\n";
echo "- Trimmed test passkey: '" . trim($testPasskey) . "'\n";
echo "- Trimmed comparison: " . (trim($election['passkey']) === trim($testPasskey) ? 'MATCH' : 'NO MATCH') . "\n\n";

// Check for hidden characters
echo "Character analysis:\n";
$electionBytes = unpack('C*', $election['passkey']);
$testBytes = unpack('C*', $testPasskey);
echo "- Election passkey bytes: " . implode(',', $electionBytes) . "\n";
echo "- Test passkey bytes: " . implode(',', $testBytes) . "\n";

echo "\n=== Test Complete ===\n";
?>