<?php
require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'includes/security.php';

// Require login
requireLogin();

echo "<h2>Rate Limit Check</h2>";

$user_id = $_SESSION['user_id'];
$client_ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$rate_limit_key = $user_id . '_' . $client_ip;

echo "<p><strong>User ID:</strong> $user_id</p>";
echo "<p><strong>Client IP:</strong> $client_ip</p>";
echo "<p><strong>Rate Limit Key:</strong> $rate_limit_key</p>";

// Check current rate limit status
if (RateLimiter::checkRateLimit($rate_limit_key, 'passkey_verify')) {
    echo "<p style='color: green;'>✅ Rate limit check PASSED - User can attempt passkey verification</p>";
} else {
    $remainingTime = RateLimiter::getRemainingTime($rate_limit_key, 'passkey_verify');
    echo "<p style='color: red;'>❌ Rate limit EXCEEDED - User must wait " . ceil($remainingTime / 60) . " minutes</p>";
    echo "<p><strong>Remaining time:</strong> " . $remainingTime . " seconds</p>";
}

// Check session data for rate limiting
echo "<h3>Session Rate Limit Data:</h3>";
$session_key = 'passkey_verify_' . $rate_limit_key;
if (isset($_SESSION[$session_key])) {
    echo "<p><strong>Attempts recorded:</strong> " . count($_SESSION[$session_key]) . "</p>";
    echo "<p><strong>Attempt timestamps:</strong></p>";
    foreach ($_SESSION[$session_key] as $i => $timestamp) {
        $time_ago = time() - $timestamp;
        echo "<p>Attempt " . ($i + 1) . ": " . date('Y-m-d H:i:s', $timestamp) . " (" . $time_ago . " seconds ago)</p>";
    }
} else {
    echo "<p style='color: green;'>No rate limit attempts recorded in session</p>";
}

// Clear rate limit button
if (isset($_POST['clear_rate_limit'])) {
    RateLimiter::clearAttempts($rate_limit_key, 'passkey_verify');
    echo "<p style='color: green;'>✅ Rate limit cleared!</p>";
    echo "<script>window.location.reload();</script>";
}

echo "<form method='post'>";
echo "<button type='submit' name='clear_rate_limit' style='background: red; color: white; padding: 10px;'>Clear Rate Limit</button>";
echo "</form>";

// Test passkey verification without rate limiting
echo "<h3>Direct Passkey Test (Bypassing Rate Limit):</h3>";

if (isset($_POST['test_direct'])) {
    $test_election_id = (int)$_POST['election_id'];
    $test_passkey = trim($_POST['passkey']);
    
    echo "<h4>Direct Test Results:</h4>";
    echo "<p><strong>Election ID:</strong> $test_election_id</p>";
    echo "<p><strong>Passkey:</strong> " . htmlspecialchars($test_passkey) . "</p>";
    
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("SELECT id, title, passkey, status FROM elections WHERE id = ?");
        $stmt->execute([$test_election_id]);
        $election = $stmt->fetch();
        
        if ($election) {
            echo "<p><strong>Election Found:</strong> " . htmlspecialchars($election['title']) . "</p>";
            echo "<p><strong>Expected Passkey:</strong> " . htmlspecialchars($election['passkey']) . "</p>";
            echo "<p><strong>Status:</strong> " . $election['status'] . "</p>";
            
            if ($test_passkey === $election['passkey']) {
                echo "<p style='color: green; font-weight: bold;'>✅ PASSKEY MATCHES!</p>";
            } else {
                echo "<p style='color: red; font-weight: bold;'>❌ PASSKEY DOES NOT MATCH!</p>";
                echo "<p><strong>Length comparison:</strong> Submitted(" . strlen($test_passkey) . ") vs Expected(" . strlen($election['passkey']) . ")</p>";
                
                // Character by character comparison
                echo "<p><strong>Character comparison:</strong></p>";
                $max_len = max(strlen($test_passkey), strlen($election['passkey']));
                for ($i = 0; $i < $max_len; $i++) {
                    $char1 = isset($test_passkey[$i]) ? $test_passkey[$i] : 'NULL';
                    $char2 = isset($election['passkey'][$i]) ? $election['passkey'][$i] : 'NULL';
                    $match = $char1 === $char2 ? '✅' : '❌';
                    echo "[$i] '$char1' vs '$char2' $match<br>";
                }
            }
        } else {
            echo "<p style='color: red;'>❌ Election not found or not active</p>";
        }
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
    }
}

// Get sample elections for testing
$pdo = getDBConnection();
$stmt = $pdo->prepare("SELECT id, title, passkey FROM elections WHERE title LIKE '%Sample%' AND status = 'active'");
$stmt->execute();
$elections = $stmt->fetchAll();

echo "<form method='post'>";
echo "<h4>Test Direct Passkey Verification:</h4>";
echo "<select name='election_id'>";
foreach ($elections as $election) {
    echo "<option value='" . $election['id'] . "'>" . htmlspecialchars($election['title']) . " (Passkey: " . htmlspecialchars($election['passkey']) . ")</option>";
}
echo "</select><br><br>";
echo "<input type='text' name='passkey' placeholder='Enter passkey' required><br><br>";
echo "<button type='submit' name='test_direct'>Test Direct Verification</button>";
echo "</form>";
?>