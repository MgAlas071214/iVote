<?php
require_once 'config/database.php';
require_once 'includes/session.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

echo "<h2>Debugging Passkey Issue</h2>";

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo "<p style='color: red;'>❌ User not logged in</p>";
    echo "<p><a href='quick_login.php'>Login via quick_login.php</a></p>";
    exit;
} else {
    echo "<p style='color: green;'>✅ User logged in: ID " . $_SESSION['user_id'] . "</p>";
}

// Check for active elections
try {
    $pdo = getDBConnection();
    $stmt = $pdo->query("SELECT id, title, passkey, status, start_date, end_date FROM elections WHERE status = 'active' ORDER BY id DESC LIMIT 5");
    $elections = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Active Elections:</h3>";
    if (empty($elections)) {
        echo "<p style='color: orange;'>⚠️ No active elections found</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Title</th><th>Passkey</th><th>Status</th><th>Start Date</th><th>End Date</th></tr>";
        foreach ($elections as $election) {
            echo "<tr>";
            echo "<td>" . $election['id'] . "</td>";
            echo "<td>" . htmlspecialchars($election['title']) . "</td>";
            echo "<td>" . ($election['passkey'] ? htmlspecialchars($election['passkey']) : 'No passkey') . "</td>";
            echo "<td>" . $election['status'] . "</td>";
            echo "<td>" . $election['start_date'] . "</td>";
            echo "<td>" . $election['end_date'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Test AJAX request simulation
    if (!empty($elections)) {
        $testElection = $elections[0];
        echo "<h3>Testing AJAX Request for Election ID: " . $testElection['id'] . "</h3>";
        
        // Simulate the AJAX request
        $testData = [
            'election_id' => $testElection['id'],
            'passkey' => $testElection['passkey'],
            'csrf_token' => 'test_token'
        ];
        
        echo "<p><strong>Test Data:</strong></p>";
        echo "<pre>" . json_encode($testData, JSON_PRETTY_PRINT) . "</pre>";
        
        // Check if the data would pass validation
        if (isset($testData['election_id']) && isset($testData['passkey'])) {
            echo "<p style='color: green;'>✅ Required parameters present</p>";
        } else {
            echo "<p style='color: red;'>❌ Missing required parameters</p>";
        }
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}

echo "<h3>JavaScript Issues Found:</h3>";
echo "<ul>";
echo "<li>❌ <code>currentElectionId</code> variable is declared inside DOMContentLoaded but used in <code>requestPasskey()</code> function outside of it</li>";
echo "<li>❌ The <code>requestPasskey()</code> function tries to access <code>currentElectionId</code> which is not in scope</li>";
echo "<li>❌ Variable scope conflict between the two different implementations</li>";
echo "</ul>";

echo "<h3>Recommended Fixes:</h3>";
echo "<ol>";
echo "<li>Move <code>currentElectionId</code> to global scope</li>";
echo "<li>Ensure proper variable declaration and scope</li>";
echo "<li>Fix the duplicate event handling logic</li>";
echo "</ol>";
?>