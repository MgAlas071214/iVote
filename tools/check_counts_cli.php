<?php
require_once __DIR__ . '/../config/database.php';
$pdo = getDBConnection();
if (!$pdo) { fwrite(STDERR, "DB connection failed\n"); exit(1); }

$titles = ['Sample Election A', 'Sample Election B'];
foreach ($titles as $title) {
    $stmt = $pdo->prepare('SELECT id FROM elections WHERE title = ? LIMIT 1');
    $stmt->execute([$title]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) { echo "$title: not found\n"; continue; }
    $eid = (int)$row['id'];
    $cnt = $pdo->prepare('SELECT COUNT(*) FROM candidates WHERE election_id = ?');
    $cnt->execute([$eid]);
    $total = (int)$cnt->fetchColumn();
    echo sprintf('%s (ID %d): %d candidates\n', $title, $eid, $total);
}

