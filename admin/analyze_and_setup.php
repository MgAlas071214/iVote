<?php
require_once '../config/database.php';

// Initialize database connection
$conn = getDBConnection();

echo "<h2>OVS Database Analysis and Setup</h2>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    .section { margin: 20px 0; padding: 15px; border: 1px solid #ddd; border-radius: 5px; }
    .success { background-color: #d4edda; border-color: #c3e6cb; color: #155724; }
    .info { background-color: #d1ecf1; border-color: #bee5eb; color: #0c5460; }
    .warning { background-color: #fff3cd; border-color: #ffeaa7; color: #856404; }
    table { border-collapse: collapse; width: 100%; margin: 10px 0; }
    th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
    th { background-color: #f2f2f2; }
    .btn { padding: 10px 20px; margin: 5px; background-color: #007bff; color: white; text-decoration: none; border-radius: 5px; display: inline-block; }
    .btn-danger { background-color: #dc3545; }
    .btn-success { background-color: #28a745; }
</style>";

// Step 1: Analyze current data
echo "<div class='section info'>";
echo "<h3>Step 1: Current Database Analysis</h3>";

try {
    // Check elections
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM elections");
    $stmt->execute();
    $election_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    echo "<p><strong>Current Elections:</strong> $election_count</p>";
    
    if ($election_count > 0) {
        $stmt = $conn->prepare("SELECT id, title, passkey, election_type, status FROM elections ORDER BY created_at DESC");
        $stmt->execute();
        $elections = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<table>";
        echo "<tr><th>ID</th><th>Title</th><th>Passkey</th><th>Type</th><th>Status</th></tr>";
        foreach ($elections as $election) {
            echo "<tr>";
            echo "<td>{$election['id']}</td>";
            echo "<td>{$election['title']}</td>";
            echo "<td>{$election['passkey']}</td>";
            echo "<td>{$election['election_type']}</td>";
            echo "<td>{$election['status']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Check candidates
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM candidates");
    $stmt->execute();
    $candidate_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    echo "<p><strong>Current Candidates:</strong> $candidate_count</p>";
    
    // Check positions
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM positions");
    $stmt->execute();
    $position_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    echo "<p><strong>Current Positions:</strong> $position_count</p>";
    
    // Check votes
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM votes");
    $stmt->execute();
    $vote_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    echo "<p><strong>Current Votes:</strong> $vote_count</p>";
    
} catch (Exception $e) {
    echo "<p class='warning'>Error analyzing database: " . $e->getMessage() . "</p>";
}

echo "</div>";

// Step 2: Cleanup and Setup Actions
echo "<div class='section warning'>";
echo "<h3>Step 2: Available Actions</h3>";
echo "<p><strong>Warning:</strong> These actions will permanently delete data. Make sure you have backups if needed.</p>";

echo "<a href='?action=cleanup' class='btn btn-danger'>Remove All Elections & Candidates</a>";
echo "<a href='?action=setup' class='btn btn-success'>Create New Election with 24 Candidates</a>";
echo "<a href='?action=full_reset' class='btn btn-danger'>Full Reset (Cleanup + Setup)</a>";

echo "</div>";

// Handle actions
if (isset($_GET['action'])) {
    $action = $_GET['action'];
    
    echo "<div class='section'>";
    echo "<h3>Executing Action: " . ucfirst($action) . "</h3>";
    
    try {
        $conn->beginTransaction();
        
        if ($action === 'cleanup' || $action === 'full_reset') {
            echo "<h4>Cleaning up existing data...</h4>";
            
            // Delete in correct order to respect foreign key constraints
            $conn->exec("DELETE FROM votes");
            echo "<p>✓ Deleted all votes</p>";
            
            $conn->exec("DELETE FROM candidates");
            echo "<p>✓ Deleted all candidates</p>";
            
            $conn->exec("DELETE FROM positions");
            echo "<p>✓ Deleted all positions</p>";
            
            $conn->exec("DELETE FROM elections");
            echo "<p>✓ Deleted all elections</p>";
            
            // Reset auto-increment counters
            $conn->exec("ALTER TABLE votes AUTO_INCREMENT = 1");
            $conn->exec("ALTER TABLE candidates AUTO_INCREMENT = 1");
            $conn->exec("ALTER TABLE positions AUTO_INCREMENT = 1");
            $conn->exec("ALTER TABLE elections AUTO_INCREMENT = 1");
            echo "<p>✓ Reset auto-increment counters</p>";
        }
        
        if ($action === 'setup' || $action === 'full_reset') {
            echo "<h4>Creating new election...</h4>";
            
            // Create new election
            $stmt = $conn->prepare("
                INSERT INTO elections (title, description, election_type, passkey, status, start_date, end_date, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            
            $title = "OVS Test Election";
            $description = "Test election with 24 candidates for system testing";
            $election_type = "CSC";
            $passkey = "TESTING001";
            $status = "active";
            $start_date = date('Y-m-d H:i:s');
            $end_date = date('Y-m-d H:i:s', strtotime('+30 days'));
            
            $stmt->execute([$title, $description, $election_type, $passkey, $status, $start_date, $end_date]);
            $election_id = $conn->lastInsertId();
            
            echo "<p>✓ Created election: '$title' (ID: $election_id) with passkey: '$passkey'</p>";
            
            // Create default positions for CSC
            $positions = [
                ['President', 'Student Council President', 1, 1],
                ['Vice President', 'Student Council Vice President', 1, 2],
                ['Senator', 'Student Council Senator', 5, 3]
            ];
            
            $position_ids = [];
            foreach ($positions as $pos) {
                $stmt = $conn->prepare("
                    INSERT INTO positions (election_id, name, description, max_votes, display_order, created_at) 
                    VALUES (?, ?, ?, ?, ?, NOW())
                ");
                $stmt->execute([$election_id, $pos[0], $pos[1], $pos[2], $pos[3]]);
                $position_ids[$pos[0]] = $conn->lastInsertId();
                echo "<p>✓ Created position: {$pos[0]} (max votes: {$pos[2]})</p>";
            }
            
            // Create 24 candidates
            $candidates = [
                // President candidates (2)
                ['John Smith', 'Experienced leader with vision for change', 'President'],
                ['Sarah Johnson', 'Dedicated to student welfare and academic excellence', 'President'],
                
                // Vice President candidates (2)
                ['Michael Brown', 'Strong advocate for student rights', 'Vice President'],
                ['Emily Davis', 'Committed to improving campus life', 'Vice President'],
                
                // Senator candidates (20)
                ['David Wilson', 'Fighting for better facilities', 'Senator'],
                ['Lisa Anderson', 'Voice for academic reforms', 'Senator'],
                ['James Taylor', 'Promoting student engagement', 'Senator'],
                ['Maria Garcia', 'Advocate for diversity and inclusion', 'Senator'],
                ['Robert Martinez', 'Experienced in student governance', 'Senator'],
                ['Jennifer Lee', 'Passionate about student services', 'Senator'],
                ['Christopher White', 'Dedicated to campus improvements', 'Senator'],
                ['Amanda Thompson', 'Strong communication skills', 'Senator'],
                ['Daniel Rodriguez', 'Innovative problem solver', 'Senator'],
                ['Jessica Miller', 'Committed to student success', 'Senator'],
                ['Matthew Jones', 'Experienced team player', 'Senator'],
                ['Ashley Williams', 'Advocate for student wellness', 'Senator'],
                ['Andrew Clark', 'Focused on academic support', 'Senator'],
                ['Stephanie Lewis', 'Promoting campus sustainability', 'Senator'],
                ['Kevin Walker', 'Strong leadership background', 'Senator'],
                ['Nicole Hall', 'Dedicated to student representation', 'Senator'],
                ['Brandon Young', 'Innovative policy maker', 'Senator'],
                ['Rachel Green', 'Committed to transparency', 'Senator'],
                ['Tyler King', 'Advocate for student resources', 'Senator'],
                ['Samantha Wright', 'Passionate about student rights', 'Senator']
            ];
            
            $candidate_count = 0;
            foreach ($candidates as $candidate) {
                $position_id = $position_ids[$candidate[2]];
                
                $stmt = $conn->prepare("
                    INSERT INTO candidates (election_id, position_id, name, description, status, created_at) 
                    VALUES (?, ?, ?, ?, 'active', NOW())
                ");
                $stmt->execute([$election_id, $position_id, $candidate[0], $candidate[1]]);
                $candidate_count++;
                
                if ($candidate_count <= 5) {
                    echo "<p>✓ Created candidate: {$candidate[0]} ({$candidate[2]})</p>";
                }
            }
            
            if ($candidate_count > 5) {
                echo "<p>✓ Created " . ($candidate_count - 5) . " additional candidates...</p>";
            }
            
            echo "<p><strong>✓ Total candidates created: $candidate_count</strong></p>";
        }
        
        $conn->commit();
        echo "<div class='success'><h4>Success!</h4><p>All operations completed successfully.</p></div>";
        
        // Show summary
        echo "<h4>Final Summary:</h4>";
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM elections");
        $stmt->execute();
        $final_elections = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM candidates");
        $stmt->execute();
        $final_candidates = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        echo "<p>Elections: $final_elections</p>";
        echo "<p>Candidates: $final_candidates</p>";
        
        if ($action === 'setup' || $action === 'full_reset') {
            echo "<p><strong>Election Passkey: TESTING001</strong></p>";
            echo "<p><a href='../user/elections.php' class='btn'>Test User Interface</a></p>";
            echo "<p><a href='dashboard.php' class='btn'>Go to Admin Dashboard</a></p>";
        }
        
    } catch (Exception $e) {
        $conn->rollback();
        echo "<div class='warning'><h4>Error!</h4><p>" . $e->getMessage() . "</p></div>";
    }
    
    echo "</div>";
}

echo "<div class='section info'>";
echo "<h3>Navigation</h3>";
echo "<p><a href='dashboard.php' class='btn'>Admin Dashboard</a></p>";
echo "<p><a href='elections.php' class='btn'>Manage Elections</a></p>";
echo "<p><a href='candidates.php' class='btn'>Manage Candidates</a></p>";
echo "<p><a href='analyze_and_setup.php' class='btn'>Refresh Analysis</a></p>";
echo "</div>";

$conn = null;
?>