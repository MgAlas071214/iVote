<?php
require_once 'config/database.php';

$pdo = getDBConnection();

// Test the passkey verification
$stmt = $pdo->prepare('SELECT id, title, passkey, status FROM elections WHERE passkey = ?');
$stmt->execute(['TESTING010']);
$election = $stmt->fetch();

if ($election) {
    echo 'Election found:' . PHP_EOL;
    echo '  ID: ' . $election['id'] . PHP_EOL;
    echo '  Title: ' . $election['title'] . PHP_EOL;
    echo '  Passkey: ' . $election['passkey'] . PHP_EOL;
    echo '  Status: ' . $election['status'] . PHP_EOL;
    
    // Test passkey verification
    $testPasskey = 'TESTING010';
    if ($testPasskey === $election['passkey']) {
        echo '  ✓ Passkey verification: SUCCESS' . PHP_EOL;
    } else {
        echo '  ✗ Passkey verification: FAILED' . PHP_EOL;
    }
    
    // Show direct access URL
    echo PHP_EOL . 'Direct access URL:' . PHP_EOL;
    echo '  http://localhost:8001/user/vote.php?election_id=' . $election['id'] . '&passkey=' . urlencode($election['passkey']) . PHP_EOL;
    
} else {
    echo 'Election with passkey TESTING010 not found!' . PHP_EOL;
}

// Also show all elections with passkeys
$stmt = $pdo->prepare('SELECT id, title, passkey, status FROM elections WHERE passkey IS NOT NULL AND passkey != "" ORDER BY id DESC');
$stmt->execute();
$elections = $stmt->fetchAll();

echo PHP_EOL . 'All elections with passkeys:' . PHP_EOL;
foreach ($elections as $election) {
    echo '  ID: ' . $election['id'] . ' - ' . $election['title'] . ' (Passkey: ' . $election['passkey'] . ')' . PHP_EOL;
}
?>