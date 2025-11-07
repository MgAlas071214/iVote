<?php
require_once __DIR__ . '/../config/database.php';

$pdo = getDBConnection();
if (!$pdo) {
    fwrite(STDERR, "DB connection failed\n");
    exit(1);
}

try {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Choose a test user (prefer alice@example.com, else any user)
    $stmt = $pdo->prepare("SELECT id, email FROM users WHERE email = ? LIMIT 1");
    $stmt->execute(['alice@example.com']);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) {
        $user = $pdo->query("SELECT id, email FROM users ORDER BY id ASC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    }
    if (!$user) { throw new Exception('No users found'); }
    $userId = (int)$user['id'];
    echo "Using user: {$user['email']} (ID {$userId})\n";

    // Use Sample Election A if present, else any election
    $stmt = $pdo->prepare("SELECT id, title FROM elections WHERE title = ? LIMIT 1");
    $stmt->execute(['Sample Election A']);
    $election = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$election) {
        $election = $pdo->query("SELECT id, title FROM elections ORDER BY id ASC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    }
    if (!$election) { throw new Exception('No elections found'); }
    $electionId = (int)$election['id'];
    echo "Using election: {$election['title']} (ID {$electionId})\n";

    // Get multi-vote position (prefer Senators), else first with max_votes > 1
    $stmt = $pdo->prepare("SELECT id FROM positions WHERE election_id = ? AND name IN ('Senator','Senators') LIMIT 1");
    $stmt->execute([$electionId]);
    $position = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$position) {
        $stmt = $pdo->prepare("SELECT id, name FROM positions WHERE election_id = ? AND max_votes > 1 ORDER BY display_order LIMIT 1");
        $stmt->execute([$electionId]);
        $position = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    if (!$position) { throw new Exception("No multi-vote position found for election {$electionId}"); }
    $positionId = (int)$position['id'];
    echo "Using position ID {$positionId}\n";

    // Fetch two candidate ids under this position
    $stmt = $pdo->prepare("SELECT id, name FROM candidates WHERE election_id = ? AND position_id = ? ORDER BY id ASC LIMIT 2");
    $stmt->execute([$electionId, $positionId]);
    $candidates = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (count($candidates) < 2) { throw new Exception('Need at least 2 candidates to test multi-vote'); }
    $cid1 = (int)$candidates[0]['id'];
    $cid2 = (int)$candidates[1]['id'];
    echo "Candidates: {$candidates[0]['name']} (ID {$cid1}), {$candidates[1]['name']} (ID {$cid2})\n";

    // Clean any previous votes for this user/election/position
    $clean = $pdo->prepare("DELETE FROM votes WHERE user_id = ? AND election_id = ? AND position_id = ?");
    $clean->execute([$userId, $electionId, $positionId]);
    echo "Cleared existing votes for this user/position\n";

    // Insert two votes for the same position with different candidates
    $ins = $pdo->prepare("INSERT INTO votes (user_id, election_id, position_id, candidate_id) VALUES (?, ?, ?, ?)");
    $ins->execute([$userId, $electionId, $positionId, $cid1]);
    echo "Inserted vote 1 (candidate {$cid1})\n";
    $ins->execute([$userId, $electionId, $positionId, $cid2]);
    echo "Inserted vote 2 (candidate {$cid2})\n";

    // Count votes
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM votes WHERE user_id = ? AND election_id = ? AND position_id = ?");
    $countStmt->execute([$userId, $electionId, $positionId]);
    $cnt = (int)$countStmt->fetchColumn();
    echo "Total votes recorded for position: {$cnt}\n";

    echo "Test completed: multi-vote insert works.\n";
    exit(0);
} catch (Exception $e) {
    fwrite(STDERR, 'Test failed: ' . $e->getMessage() . "\n");
    exit(1);
}
?>
