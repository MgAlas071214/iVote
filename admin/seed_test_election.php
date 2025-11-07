<?php
require_once '../config/database.php';
require_once '../includes/session.php';

// Require admin access
requireAdmin();

$pdo = getDBConnection();
if (!$pdo) {
    die('Database connection failed.');
}

$log = [];

try {
    $pdo->beginTransaction();

    // Purge all elections (cascades to positions, candidates, votes)
    $pdo->exec("DELETE FROM elections");
    $log[] = 'Deleted all elections (cascade removed positions, candidates, votes).';

    // Create new CSC election with passkey TESTING001
    $title = 'OVS Test Election';
    $description = 'Automated seeded election for testing with 24 candidates.';
    $election_type = 'CSC'; // Campus Student Council for broad access
    $college = null; // CSC has no college restriction
    $year_section = null; // CSC has no year/section restriction
    $passkey = 'TESTING001';
    $start_date = date('Y-m-d H:i:s', time() - 60); // started 1 min ago
    $end_date = date('Y-m-d H:i:s', time() + 7 * 24 * 3600); // ends in 7 days
    $status = 'active';

    // Ensure elections table has expected columns; fallback insert if legacy schema
    $columns = $pdo->query("SHOW COLUMNS FROM elections")->fetchAll(PDO::FETCH_COLUMN);
    if (in_array('election_type', $columns) && in_array('passkey', $columns)) {
        $stmt = $pdo->prepare("INSERT INTO elections (title, description, election_type, college, year_section, passkey, start_date, end_date, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$title, $description, $election_type, $college, $year_section, $passkey, $start_date, $end_date, $status]);
    } else {
        // Legacy schema without passkey/election_type
        $stmt = $pdo->prepare("INSERT INTO elections (title, description, start_date, end_date, status) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$title, $description, $start_date, $end_date, $status]);
    }

    $electionId = (int)$pdo->lastInsertId();
    $log[] = "Created election ID {$electionId} with passkey {$passkey}.";

    // Create default positions (CSC): President, Vice President, Senators(12)
    $positions = [
        ['President', 'Leads the student body', 1, 1],
        ['Vice President', 'Assists the President', 1, 2],
        ['Senators', 'Represent student interests', 12, 3]
    ];

    // Check positions table exists
    $hasPositions = false;
    try {
        $pdo->query('SELECT 1 FROM positions LIMIT 1');
        $hasPositions = true;
    } catch (Exception $e) {
        $hasPositions = false;
    }

    $positionIds = [];
    if ($hasPositions) {
        $posStmt = $pdo->prepare("INSERT INTO positions (election_id, name, description, max_votes, display_order) VALUES (?, ?, ?, ?, ?)");
        foreach ($positions as $p) {
            $posStmt->execute([$electionId, $p[0], $p[1], $p[2], $p[3]]);
            $positionIds[$p[0]] = (int)$pdo->lastInsertId();
        }
        $log[] = 'Created default positions.';
    } else {
        $log[] = 'Positions table not found; candidates will be created without positions if schema allows.';
    }

    // Prepare candidate insertion according to current schema
    $candidateColumns = $pdo->query("SHOW COLUMNS FROM candidates")->fetchAll(PDO::FETCH_COLUMN);
    $hasPositionId = in_array('position_id', $candidateColumns);

    // Generate 24 candidates
    $names = [];
    for ($i = 1; $i <= 24; $i++) {
        $names[] = "Candidate {$i}";
    }

    // Distribution: 2 President, 2 Vice President, 20 Senators
    $distribution = [
        ['President', 2],
        ['Vice President', 2],
        ['Senators', 20]
    ];

    $created = 0;
    $idx = 0;
    foreach ($distribution as [$positionName, $count]) {
        for ($j = 0; $j < $count; $j++) {
            $name = $names[$idx++];
            if ($hasPositionId && $hasPositions && isset($positionIds[$positionName])) {
                $stmt = $pdo->prepare("INSERT INTO candidates (election_id, position_id, name, college, year_section, platform, slogan) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$electionId, $positionIds[$positionName], $name, 'CICS', '4A', 'Serve students well', 'Forward Together']);
            } else {
                // Legacy schema without position_id
                $stmt = $pdo->prepare("INSERT INTO candidates (election_id, name, description) VALUES (?, ?, ?)");
                $stmt->execute([$electionId, $name, 'Serve students well']);
            }
            $created++;
        }
    }

    $pdo->commit();
    $log[] = "Inserted {$created} candidates.";
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $log[] = 'Error: ' . $e->getMessage();
}

// Simple output
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Seed Test Election</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>.log{font-family:monospace;background:#f8f9fa;padding:8px;border-radius:4px;margin:6px 0;border-left:4px solid #0d6efd}</style>
</head>
<body class="container py-4">
    <h3 class="mb-3">Seeding Completed</h3>
    <div class="alert alert-info">This script purged existing elections and created a new one with 24 candidates. Passkey: <strong>TESTING001</strong></div>
    <?php foreach ($log as $line): ?>
        <div class="log"><?php echo htmlspecialchars($line); ?></div>
    <?php endforeach; ?>
    <div class="mt-3 d-flex gap-2">
        <a class="btn btn-primary" href="dashboard.php">Go to Admin Dashboard</a>
        <a class="btn btn-secondary" href="elections.php">Manage Elections</a>
        <a class="btn btn-outline-success" href="../user/elections.php">View User Elections</a>
    </div>
</body>
</html>

