<?php
require_once 'config/database.php';

$pdo = getDBConnection();

// Check if election already exists
$stmt = $pdo->prepare('SELECT id FROM elections WHERE passkey = ?');
$stmt->execute(['TESTING010']);
$existing = $stmt->fetch();

if ($existing) {
    echo 'Election with passkey TESTING010 already exists (ID: ' . $existing['id'] . ')' . PHP_EOL;
} else {
    // Create the test election
    $stmt = $pdo->prepare('
        INSERT INTO elections (title, description, election_type, passkey, start_date, end_date, status) 
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ');
    $stmt->execute([
        'TESTING010 Election',
        'Sample election for testing passkey TESTING010',
        'CSC',
        'TESTING010',
        date('Y-m-d H:i:s'),
        date('Y-m-d H:i:s', strtotime('+1 day')),
        'active'
    ]);
    
    $electionId = $pdo->lastInsertId();
    echo 'Created election ID ' . $electionId . ' with passkey TESTING010' . PHP_EOL;
    
    // Create some default positions
    $positions = [
        ['President', 'Student Council President', 1, 1],
        ['Vice President', 'Student Council Vice President', 1, 2],
        ['Senator', 'Student Council Senator', 5, 3]
    ];
    
    $posStmt = $pdo->prepare('
        INSERT INTO positions (election_id, name, description, max_votes, display_order) 
        VALUES (?, ?, ?, ?, ?)
    ');
    
    foreach ($positions as $pos) {
        $posStmt->execute([$electionId, $pos[0], $pos[1], $pos[2], $pos[3]]);
        echo 'Created position: ' . $pos[0] . PHP_EOL;
    }
}

// Verify the election was created
$stmt = $pdo->prepare('SELECT id, title, passkey, status FROM elections WHERE passkey = ?');
$stmt->execute(['TESTING010']);
$election = $stmt->fetch();

if ($election) {
    echo PHP_EOL . 'Verification:' . PHP_EOL;
    echo 'Election ID: ' . $election['id'] . PHP_EOL;
    echo 'Title: ' . $election['title'] . PHP_EOL;
    echo 'Passkey: ' . $election['passkey'] . PHP_EOL;
    echo 'Status: ' . $election['status'] . PHP_EOL;
} else {
    echo 'ERROR: Election not found after creation!' . PHP_EOL;
}
?>