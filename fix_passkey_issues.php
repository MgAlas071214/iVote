<?php
require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'includes/security.php';

// Require login
requireLogin();

echo "<h1>Fix Passkey Validation Issues</h1>";

// Step 1: Clear all rate limiting for passkey verification
echo "<h2>Step 1: Clear Rate Limiting</h2>";

if (isset($_POST['clear_all_rate_limits'])) {
    // Clear all passkey verification rate limits from session
    $cleared = 0;
    foreach ($_SESSION as $key => $value) {
        if (strpos($key, 'passkey_verify_') === 0) {
            unset($_SESSION[$key]);
            $cleared++;
        }
    }
    echo "<p style='color: green;'>✅ Cleared $cleared rate limit entries from session</p>";
}

// Check current rate limit status
$user_id = $_SESSION['user_id'];
$client_ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$rate_limit_key = $user_id . '_' . $client_ip;

if (RateLimiter::checkRateLimit($rate_limit_key, 'passkey_verify')) {
    echo "<p style='color: green;'>✅ Current user is NOT rate limited</p>";
} else {
    $remainingTime = RateLimiter::getRemainingTime($rate_limit_key, 'passkey_verify');
    echo "<p style='color: red;'>❌ Current user IS rate limited (remaining: " . ceil($remainingTime / 60) . " minutes)</p>";
}

echo "<form method='post'>";
echo "<button type='submit' name='clear_all_rate_limits' style='background: red; color: white; padding: 10px; margin: 10px 0;'>Clear All Rate Limits</button>";
echo "</form>";

// Step 2: Test CSRF token functionality
echo "<h2>Step 2: Test CSRF Token</h2>";
$csrf_token = generateCSRFToken();
echo "<p><strong>Generated CSRF Token:</strong> " . htmlspecialchars($csrf_token) . "</p>";

if (validateCSRFToken($csrf_token)) {
    echo "<p style='color: green;'>✅ CSRF token validation works</p>";
} else {
    echo "<p style='color: red;'>❌ CSRF token validation failed</p>";
}

// Step 3: Test database connection and election data
echo "<h2>Step 3: Test Election Data</h2>";
try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT id, title, passkey, status FROM elections WHERE title LIKE '%Sample%' ORDER BY id DESC");
    $stmt->execute();
    $elections = $stmt->fetchAll();
    
    echo "<p style='color: green;'>✅ Database connection successful</p>";
    echo "<p><strong>Found " . count($elections) . " sample elections:</strong></p>";
    
    foreach ($elections as $election) {
        echo "<div style='border: 1px solid #ccc; padding: 10px; margin: 10px 0;'>";
        echo "<strong>ID:</strong> " . $election['id'] . "<br>";
        echo "<strong>Title:</strong> " . htmlspecialchars($election['title']) . "<br>";
        echo "<strong>Status:</strong> " . $election['status'] . "<br>";
        echo "<strong>Passkey:</strong> " . htmlspecialchars($election['passkey']) . "<br>";
        echo "</div>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}

// Step 4: Test the actual verification process
echo "<h2>Step 4: Test Verification Process</h2>";

if (isset($_POST['test_verification'])) {
    $test_election_id = (int)$_POST['election_id'];
    $test_passkey = trim($_POST['passkey']);
    $test_csrf = $_POST['csrf_token'];
    
    echo "<h3>Verification Test Results:</h3>";
    echo "<p><strong>Election ID:</strong> $test_election_id</p>";
    echo "<p><strong>Passkey:</strong> " . htmlspecialchars($test_passkey) . "</p>";
    echo "<p><strong>CSRF Token Valid:</strong> " . (validateCSRFToken($test_csrf) ? 'Yes' : 'No') . "</p>";
    
    // Simulate the exact verification process from verify_passkey.php
    try {
        // Check rate limit
        if (!RateLimiter::checkRateLimit($rate_limit_key, 'passkey_verify')) {
            echo "<p style='color: red;'>❌ Rate limit check failed</p>";
        } else {
            echo "<p style='color: green;'>✅ Rate limit check passed</p>";
        }
        
        // Get election
        $stmt = $pdo->prepare("SELECT id, title, passkey, start_date, end_date, status FROM elections WHERE id = ? AND status = 'active'");
        $stmt->execute([$test_election_id]);
        $election = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$election) {
            echo "<p style='color: red;'>❌ Election not found or not active</p>";
        } else {
            echo "<p style='color: green;'>✅ Election found: " . htmlspecialchars($election['title']) . "</p>";
            
            // Check passkey requirement
            if (empty($election['passkey'])) {
                echo "<p style='color: red;'>❌ Election does not require a passkey</p>";
            } else {
                echo "<p style='color: green;'>✅ Election requires passkey</p>";
                
                // Verify passkey
                if ($test_passkey !== $election['passkey']) {
                    echo "<p style='color: red;'>❌ Passkey verification failed</p>";
                    echo "<p><strong>Expected:</strong> '" . htmlspecialchars($election['passkey']) . "'</p>";
                    echo "<p><strong>Received:</strong> '" . htmlspecialchars($test_passkey) . "'</p>";
                    echo "<p><strong>Length comparison:</strong> Expected(" . strlen($election['passkey']) . ") vs Received(" . strlen($test_passkey) . ")</p>";
                } else {
                    echo "<p style='color: green;'>✅ Passkey verification successful!</p>";
                    
                    // Check time-based validation
                    $now = new DateTime();
                    $start_date = new DateTime($election['start_date']);
                    $end_date = new DateTime($election['end_date']);
                    
                    if ($now < $start_date) {
                        echo "<p style='color: red;'>❌ Election has not started yet</p>";
                    } elseif ($now > $end_date) {
                        echo "<p style='color: red;'>❌ Election has already ended</p>";
                    } else {
                        echo "<p style='color: green;'>✅ Election is within active time period</p>";
                        echo "<p style='color: green; font-weight: bold; font-size: 18px;'>🎉 ALL CHECKS PASSED! PASSKEY VALIDATION SHOULD WORK!</p>";
                    }
                }
            }
        }
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ Error during verification: " . $e->getMessage() . "</p>";
    }
}

// Test form
if (!empty($elections)) {
    echo "<form method='post'>";
    echo "<input type='hidden' name='csrf_token' value='" . htmlspecialchars($csrf_token) . "'>";
    echo "<h4>Test Verification:</h4>";
    echo "<select name='election_id' required>";
    foreach ($elections as $election) {
        echo "<option value='" . $election['id'] . "'>" . htmlspecialchars($election['title']) . "</option>";
    }
    echo "</select><br><br>";
    echo "<input type='text' name='passkey' placeholder='Enter passkey' required><br><br>";
    echo "<button type='submit' name='test_verification'>Test Verification Process</button>";
    echo "</form>";
    
    echo "<h4>Quick Test Buttons:</h4>";
    foreach ($elections as $election) {
        echo "<form method='post' style='display: inline-block; margin: 5px;'>";
        echo "<input type='hidden' name='csrf_token' value='" . htmlspecialchars($csrf_token) . "'>";
        echo "<input type='hidden' name='election_id' value='" . $election['id'] . "'>";
        echo "<input type='hidden' name='passkey' value='" . htmlspecialchars($election['passkey']) . "'>";
        echo "<button type='submit' name='test_verification' style='background: green; color: white; padding: 8px;'>";
        echo "Test " . htmlspecialchars($election['title']) . " with correct passkey";
        echo "</button>";
        echo "</form>";
    }
}

// Step 5: Provide direct access URLs
echo "<h2>Step 5: Direct Access URLs</h2>";
echo "<p>After fixing any issues, users can access elections directly using these URLs:</p>";
foreach ($elections as $election) {
    if (!empty($election['passkey']) && $election['status'] === 'active') {
        $vote_url = "user/vote.php?election_id=" . $election['id'] . "&passkey=" . urlencode($election['passkey']);
        echo "<p><strong>" . htmlspecialchars($election['title']) . ":</strong><br>";
        echo "<a href='" . $vote_url . "' target='_blank'>" . $vote_url . "</a></p>";
    }
}
?>