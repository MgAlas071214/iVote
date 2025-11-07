<?php
// CLI-only seeding script: creates 2 sample elections and 30 candidates per election.
// Safe to run multiple times; uses INSERT IGNORE and duplicate checks.

require_once __DIR__ . '/../config/database.php';

function logln($msg) { echo $msg . PHP_EOL; }

$pdo = getDBConnection();
if (!$pdo) { fwrite(STDERR, "DB connection failed\n"); exit(1); }

$pdo->exec("SET NAMES utf8mb4");

// Helper to get or create election
function getOrCreateElection(PDO $pdo, $title, $description, $type, $passkey, $status = 'active') {
    $stmt = $pdo->prepare("SELECT id FROM elections WHERE title = ? LIMIT 1");
    $stmt->execute([$title]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($existing) { return (int)$existing['id']; }

    $start = date('Y-m-d H:i:s', time() - 60);
    $end = date('Y-m-d H:i:s', time() + 10 * 24 * 3600);

    $stmt = $pdo->prepare("INSERT INTO elections (title, description, election_type, college, year_section, passkey, start_date, end_date, status) VALUES (?, ?, ?, NULL, NULL, ?, ?, ?, ?)");
    $stmt->execute([$title, $description, $type, $passkey, $start, $end, $status]);
    return (int)$pdo->lastInsertId();
}

// Helper to ensure default CSC positions exist
function ensurePositions(PDO $pdo, $electionId) {
    $defaults = [
        ['President', 'Campus Student Council President - leads the student body and represents students to administration', 1, 1],
        ['Vice President', 'Campus Student Council Vice President - assists the president and leads in their absence', 1, 2],
        ['Senators', 'Campus Student Council Senators - represent student interests and participate in governance', 12, 3],
    ];

    foreach ($defaults as [$name, $desc, $maxVotes, $order]) {
        // INSERT IGNORE to avoid uniqueness conflict
        $pdo->prepare("INSERT IGNORE INTO positions (election_id, name, description, max_votes, display_order) VALUES (?, ?, ?, ?, ?)")
            ->execute([$electionId, $name, $desc, $maxVotes, $order]);
    }

    // Fetch ids
    $stmt = $pdo->prepare("SELECT id, name FROM positions WHERE election_id = ?");
    $stmt->execute([$electionId]);
    $map = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) { $map[$row['name']] = (int)$row['id']; }
    return $map;
}

// Helper to insert candidates, idempotent
function insertCandidates(PDO $pdo, $electionId, array $positionIds, array $names) {
    $college = 'CICS';
    $year = '3rd Year - A';
    $platform = 'Serve students well';
    $slogan = 'Forward Together';

    // Distribution: 2 President, 2 Vice President, 26 Senators = 30
    $distribution = [
        ['President', 2],
        ['Vice President', 2],
        ['Senators', 26],
    ];

    $idx = 0; $created = 0; $skipped = 0;
    foreach ($distribution as [$posName, $count]) {
        $posId = $positionIds[$posName] ?? null;
        if (!$posId) { continue; }
        for ($j = 0; $j < $count; $j++) {
            $name = $names[$idx++] ?? ("Candidate " . ($idx));
            // Check for duplicate
            $chk = $pdo->prepare("SELECT COUNT(*) FROM candidates WHERE election_id = ? AND position_id = ? AND name = ?");
            $chk->execute([$electionId, $posId, $name]);
            if ((int)$chk->fetchColumn() > 0) { $skipped++; continue; }

            $stmt = $pdo->prepare("INSERT INTO candidates (election_id, position_id, name, college, year_section, photo, platform, slogan) VALUES (?, ?, ?, ?, ?, NULL, ?, ?)");
            $stmt->execute([$electionId, $posId, $name, $college, $year, $platform, $slogan]);
            $created++;
        }
    }
    return [$created, $skipped];
}

try {
    $pdo->beginTransaction();

    $elections = [
        ['Sample Election A', 'Automated sample election A with 30 candidates.', 'CSC', 'SAMPLEA'],
        ['Sample Election B', 'Automated sample election B with 30 candidates.', 'CSC', 'SAMPLEB'],
    ];

    // Generate 30 candidate names
    $names = [];
    for ($i = 1; $i <= 30; $i++) { $names[] = sprintf('Candidate %02d', $i); }

    $summary = [];
    foreach ($elections as [$title, $desc, $type, $passkey]) {
        $eid = getOrCreateElection($pdo, $title, $desc, $type, $passkey, 'active');
        $posMap = ensurePositions($pdo, $eid);
        [$created, $skipped] = insertCandidates($pdo, $eid, $posMap, $names);
        $summary[] = [
            'title' => $title,
            'id' => $eid,
            'created' => $created,
            'skipped' => $skipped,
        ];
    }

    $pdo->commit();

    logln("OK");
    foreach ($summary as $s) {
        logln(sprintf('Election "%s" (ID %d): candidates added=%d, skipped=%d', $s['title'], $s['id'], $s['created'], $s['skipped']));
    }
} catch (Exception $e) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    fwrite(STDERR, 'ERROR: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

