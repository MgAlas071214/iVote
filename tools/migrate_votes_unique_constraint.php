<?php
require_once __DIR__ . '/../config/database.php';

/**
 * Migration script: change votes unique constraint from per-position to per-candidate.
 * - Drops index `unique_vote_per_position` if it exists
 * - Creates index `unique_vote_per_candidate` on (user_id, election_id, position_id, candidate_id)
 * Safe to run multiple times.
 */

$pdo = getDBConnection();
if (!$pdo) {
    fwrite(STDERR, "Database connection failed\n");
    exit(1);
}

try {
    // Ensure single-column indexes exist to satisfy FK requirements
    $existing = $pdo->query("SHOW INDEX FROM votes")->fetchAll(PDO::FETCH_ASSOC);
    $indexNames = array_unique(array_map(fn($i) => $i['Key_name'] ?? '', $existing));
    $needUserIdx = !in_array('idx_votes_user', $indexNames);
    $needElectionIdx = !in_array('idx_votes_election', $indexNames);
    $needPositionIdx = !in_array('idx_votes_position', $indexNames);
    $needCandidateIdx = !in_array('idx_votes_candidate', $indexNames);

    if ($needUserIdx) { $pdo->exec("ALTER TABLE votes ADD INDEX idx_votes_user (user_id)"); echo "Added idx_votes_user\n"; }
    if ($needElectionIdx) { $pdo->exec("ALTER TABLE votes ADD INDEX idx_votes_election (election_id)"); echo "Added idx_votes_election\n"; }
    if ($needPositionIdx) { $pdo->exec("ALTER TABLE votes ADD INDEX idx_votes_position (position_id)"); echo "Added idx_votes_position\n"; }
    if ($needCandidateIdx) { $pdo->exec("ALTER TABLE votes ADD INDEX idx_votes_candidate (candidate_id)"); echo "Added idx_votes_candidate\n"; }

    // Fetch existing indexes for votes table
    $stmt = $pdo->query("SHOW INDEX FROM votes");
    $indexes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $hasPerPosition = false;
    $hasPerCandidate = false;
    foreach ($indexes as $idx) {
        $key = $idx['Key_name'] ?? '';
        if ($key === 'unique_vote_per_position') $hasPerPosition = true;
        if ($key === 'unique_vote_per_candidate') $hasPerCandidate = true;
    }

    // If per-position exists, try drop index, and if blocked, drop FKs temporarily then retry
    if ($hasPerPosition) {
        try {
            $pdo->exec("ALTER TABLE votes DROP INDEX unique_vote_per_position");
            echo "Dropped index unique_vote_per_position\n";
        } catch (Exception $dropErr) {
            echo "Direct drop failed, attempting FK drop or table swap: " . $dropErr->getMessage() . "\n";
            try {
                // Attempt FK drop path
                $fkStmt = $pdo->prepare("SELECT CONSTRAINT_NAME FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'votes' AND REFERENCED_TABLE_NAME IS NOT NULL GROUP BY CONSTRAINT_NAME");
                $fkStmt->execute();
                $foreignKeys = $fkStmt->fetchAll(PDO::FETCH_COLUMN);
                foreach ($foreignKeys as $name) {
                    $pdo->exec("ALTER TABLE votes DROP FOREIGN KEY `{$name}`");
                    echo "Dropped FK {$name}\n";
                }
                $pdo->exec("ALTER TABLE votes DROP INDEX unique_vote_per_position");
                echo "Dropped index unique_vote_per_position (after FK drop)\n";
                // Recreate foreign keys explicitly
                $pdo->exec("ALTER TABLE votes ADD CONSTRAINT fk_votes_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE");
                $pdo->exec("ALTER TABLE votes ADD CONSTRAINT fk_votes_election FOREIGN KEY (election_id) REFERENCES elections(id) ON DELETE CASCADE");
                $pdo->exec("ALTER TABLE votes ADD CONSTRAINT fk_votes_position FOREIGN KEY (position_id) REFERENCES positions(id) ON DELETE CASCADE");
                $pdo->exec("ALTER TABLE votes ADD CONSTRAINT fk_votes_candidate FOREIGN KEY (candidate_id) REFERENCES candidates(id) ON DELETE CASCADE");
                echo "Recreated foreign keys\n";
            } catch (Exception $fkErr) {
                echo "FK drop path failed, performing table swap: " . $fkErr->getMessage() . "\n";
                // Create replacement table with correct schema
                $pdo->exec("CREATE TABLE IF NOT EXISTS votes_new (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    user_id INT NOT NULL,
                    election_id INT NOT NULL,
                    position_id INT NOT NULL,
                    candidate_id INT NOT NULL,
                    vote_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    UNIQUE KEY unique_vote_per_candidate (user_id, election_id, position_id, candidate_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                // Copy data
                $pdo->exec("INSERT INTO votes_new (id, user_id, election_id, position_id, candidate_id, vote_time)
                            SELECT id, user_id, election_id, position_id, candidate_id, vote_time FROM votes");
                // Drop old table
                $pdo->exec("DROP TABLE votes");
                // Rename new table
                $pdo->exec("RENAME TABLE votes_new TO votes");
                // Recreate foreign keys and indexes
                $pdo->exec("ALTER TABLE votes ADD CONSTRAINT fk_votes_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE");
                $pdo->exec("ALTER TABLE votes ADD CONSTRAINT fk_votes_election FOREIGN KEY (election_id) REFERENCES elections(id) ON DELETE CASCADE");
                $pdo->exec("ALTER TABLE votes ADD CONSTRAINT fk_votes_position FOREIGN KEY (position_id) REFERENCES positions(id) ON DELETE CASCADE");
                $pdo->exec("ALTER TABLE votes ADD CONSTRAINT fk_votes_candidate FOREIGN KEY (candidate_id) REFERENCES candidates(id) ON DELETE CASCADE");
                // Add helper indexes
                $pdo->exec("ALTER TABLE votes ADD INDEX idx_votes_user (user_id), ADD INDEX idx_votes_election (election_id), ADD INDEX idx_votes_position (position_id), ADD INDEX idx_votes_candidate (candidate_id)");
                echo "Table swap completed successfully\n";
            }
        }

        // Add the correct unique index
        if (!$hasPerCandidate) {
            $pdo->exec("ALTER TABLE votes ADD UNIQUE KEY unique_vote_per_candidate (user_id, election_id, position_id, candidate_id)");
            echo "Added index unique_vote_per_candidate\n";
        } else {
            echo "Index unique_vote_per_candidate already exists\n";
        }
    } else {
        // Ensure correct index exists even if old one absent
        if (!$hasPerCandidate) {
            $pdo->exec("ALTER TABLE votes ADD UNIQUE KEY unique_vote_per_candidate (user_id, election_id, position_id, candidate_id)");
            echo "Added index unique_vote_per_candidate\n";
        } else {
            echo "Index unique_vote_per_candidate already exists\n";
        }
        echo "No per-position unique index found; nothing to drop\n";
    }

    echo "Migration completed successfully\n";
    exit(0);
} catch (Exception $e) {
    fwrite(STDERR, 'Migration error: ' . $e->getMessage() . "\n");
    exit(1);
}
