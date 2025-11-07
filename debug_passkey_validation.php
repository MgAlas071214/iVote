<?php
// Debug script to test passkey validation
require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'includes/security.php';

echo "<h2>Passkey Validation Debug</h2>";

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo "<p style='color: red;'>❌ User not logged in</p>";
    echo "<p><a href='login.php'>Please login first</a></p>";
    exit;
}

echo "<p style='color: green;'>✅ User logged in: " . $_SESSION['user_id'] . "</p>";

// Get database connection
try {
    $pdo = getDBConnection();
    echo "<p style='color: green;'>✅ Database connection successful</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database connection failed: " . $e->getMessage() . "</p>";
    exit;
}

// Check sample elections
echo "<h3>Sample Elections Status:</h3>";
$stmt = $pdo->prepare("SELECT id, title, passkey, status, start_date, end_date FROM elections WHERE title LIKE '%Sample%' ORDER BY id DESC");
$stmt->execute();
$elections = $stmt->fetchAll();

foreach ($elections as $election) {
    echo "<div style='border: 1px solid #ccc; padding: 10px; margin: 10px 0;'>";
    echo "<strong>ID:</strong> " . $election['id'] . "<br>";
    echo "<strong>Title:</strong> " . htmlspecialchars($election['title']) . "<br>";
    echo "<strong>Status:</strong> " . $election['status'] . "<br>";
    echo "<strong>Passkey:</strong> " . htmlspecialchars($election['passkey']) . "<br>";
    echo "<strong>Start:</strong> " . $election['start_date'] . "<br>";
    echo "<strong>End:</strong> " . $election['end_date'] . "<br>";
    
    // Test passkey validation
    echo "<h4>Testing Passkey Validation:</h4>";
    
    // Simulate the verification process
    $test_passkey = $election['passkey'];
    echo "<strong>Testing with correct passkey:</strong> " . htmlspecialchars($test_passkey) . "<br>";
    
    // Check if election is active
    $now = new DateTime();
    $start_date = new DateTime($election['start_date']);
    $end_date = new DateTime($election['end_date']);
    
    if ($election['status'] !== 'active') {
        echo "<span style='color: orange;'>⚠️ Election status is not 'active'</span><br>";
    } else {
        echo "<span style='color: green;'>✅ Election status is active</span><br>";
    }
    
    if ($now < $start_date) {
        echo "<span style='color: orange;'>⚠️ Election has not started yet</span><br>";
    } elseif ($now > $end_date) {
        echo "<span style='color: orange;'>⚠️ Election has already ended</span><br>";
    } else {
        echo "<span style='color: green;'>✅ Election is within active time period</span><br>";
    }
    
    if (empty($election['passkey'])) {
        echo "<span style='color: orange;'>⚠️ Election has no passkey requirement</span><br>";
    } else {
        echo "<span style='color: green;'>✅ Election has passkey requirement</span><br>";
        
        // Test passkey comparison
        if ($test_passkey === $election['passkey']) {
            echo "<span style='color: green;'>✅ Passkey comparison successful</span><br>";
        } else {
            echo "<span style='color: red;'>❌ Passkey comparison failed</span><br>";
        }
    }
    
    echo "</div>";
}

// Test CSRF token generation
echo "<h3>CSRF Token Test:</h3>";
$csrf_token = generateCSRFToken();
echo "<p><strong>Generated CSRF Token:</strong> " . htmlspecialchars($csrf_token) . "</p>";

// Test CSRF token validation
if (validateCSRFToken($csrf_token)) {
    echo "<p style='color: green;'>✅ CSRF token validation successful</p>";
} else {
    echo "<p style='color: red;'>❌ CSRF token validation failed</p>";
}

// Test rate limiting
echo "<h3>Rate Limiting Test:</h3>";
$user_id = $_SESSION['user_id'];
$client_ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$rate_limit_key = $user_id . '_' . $client_ip;

if (RateLimiter::checkRateLimit($rate_limit_key, 'passkey_verify')) {
    echo "<p style='color: green;'>✅ Rate limit check passed</p>";
} else {
    $remainingTime = RateLimiter::getRemainingTime($rate_limit_key, 'passkey_verify');
    echo "<p style='color: red;'>❌ Rate limit exceeded. Remaining time: " . ceil($remainingTime / 60) . " minutes</p>";
}

// Test manual passkey verification for each election
echo "<h3>Manual Passkey Verification Test:</h3>";
foreach ($elections as $election) {
    if (!empty($election['passkey']) && $election['status'] === 'active') {
        echo "<h4>Testing Election: " . htmlspecialchars($election['title']) . "</h4>";
        
        // Create a test form for manual verification
        echo "<form method='post' style='border: 1px solid #ddd; padding: 10px; margin: 10px 0;'>";
        echo "<input type='hidden' name='test_election_id' value='" . $election['id'] . "'>";
        echo "<input type='hidden' name='csrf_token' value='" . $csrf_token . "'>";
        echo "<label>Enter Passkey: </label>";
        echo "<input type='text' name='test_passkey' placeholder='Enter passkey' required>";
        echo "<button type='submit' name='test_verify'>Test Verification</button>";
        echo "<br><small>Correct passkey: " . htmlspecialchars($election['passkey']) . "</small>";
        echo "</form>";
    }
}

// Handle manual test submission
if (isset($_POST['test_verify'])) {
    echo "<h4>Manual Test Result:</h4>";
    $test_election_id = (int)$_POST['test_election_id'];
    $test_passkey = trim($_POST['test_passkey']);
    $test_csrf = $_POST['csrf_token'];
    
    echo "<p><strong>Election ID:</strong> " . $test_election_id . "</p>";
    echo "<p><strong>Submitted Passkey:</strong> " . htmlspecialchars($test_passkey) . "</p>";
    echo "<p><strong>CSRF Token Valid:</strong> " . (validateCSRFToken($test_csrf) ? 'Yes' : 'No') . "</p>";
    
    // Get election details
    $stmt = $pdo->prepare("SELECT id, title, passkey, status FROM elections WHERE id = ?");
    $stmt->execute([$test_election_id]);
    $test_election = $stmt->fetch();
    
    if ($test_election) {
        echo "<p><strong>Election Found:</strong> " . htmlspecialchars($test_election['title']) . "</p>";
        echo "<p><strong>Expected Passkey:</strong> " . htmlspecialchars($test_election['passkey']) . "</p>";
        echo "<p><strong>Passkey Match:</strong> " . ($test_passkey === $test_election['passkey'] ? 'Yes' : 'No') . "</p>";
        
        if ($test_passkey === $test_election['passkey']) {
            echo "<p style='color: green; font-weight: bold;'>✅ PASSKEY VERIFICATION SUCCESSFUL!</p>";
        } else {
            echo "<p style='color: red; font-weight: bold;'>❌ PASSKEY VERIFICATION FAILED!</p>";
            echo "<p>Length comparison: Submitted(" . strlen($test_passkey) . ") vs Expected(" . strlen($test_election['passkey']) . ")</p>";
            echo "<p>Character-by-character comparison:</p>";
            $max_len = max(strlen($test_passkey), strlen($test_election['passkey']));
            for ($i = 0; $i < $max_len; $i++) {
                $char1 = isset($test_passkey[$i]) ? $test_passkey[$i] : 'NULL';
                $char2 = isset($test_election['passkey'][$i]) ? $test_election['passkey'][$i] : 'NULL';
                $match = $char1 === $char2 ? '✅' : '❌';
                echo "<span>[$i] '$char1' vs '$char2' $match</span><br>";
            }
        }
    } else {
        echo "<p style='color: red;'>❌ Election not found</p>";
    }
}

echo "<h3>Test URLs:</h3>";
foreach ($elections as $election) {
    if (!empty($election['passkey']) && $election['status'] === 'active') {
        $vote_url = "user/vote.php?election_id=" . $election['id'] . "&passkey=" . urlencode($election['passkey']);
        echo "<p><strong>" . htmlspecialchars($election['title']) . ":</strong><br>";
        echo "<a href='" . $vote_url . "' target='_blank'>" . $vote_url . "</a></p>";
    }
}
?>