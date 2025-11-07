<?php
require_once __DIR__ . '/../config/database.php';
$pdo = getDBConnection();
if (!$pdo) { fwrite(STDERR, "DB connection failed\n"); exit(1); }

try {
    $stmt = $pdo->prepare("SELECT id, title FROM elections WHERE title = ? LIMIT 1");
    $stmt->execute(['Sample Election A']);
    $election = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$election) { throw new Exception('Sample Election A not found'); }
    $electionId = (int)$election['id'];
    echo "Election {$election['title']} (ID {$electionId})\n";

    $rows = $pdo->prepare("SELECT id, name, max_votes FROM positions WHERE election_id = ? ORDER BY display_order");
    $rows->execute([$electionId]);
    $positions = $rows->fetchAll(PDO::FETCH_ASSOC);
    foreach ($positions as $p) {
        echo "- Position: {$p['name']} (ID {$p['id']}), max_votes={$p['max_votes']}\n";
    }
    exit(0);
} catch (Exception $e) {
    fwrite(STDERR, 'Error: ' . $e->getMessage() . "\n");
    exit(1);
}
?>

