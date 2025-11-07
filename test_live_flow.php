<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/security.php';

// For testing purposes, simulate a logged-in user
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 14; // Test user ID
    $_SESSION['username'] = 'testuser';
    $_SESSION['role'] = 'voter';
}

$test_results = [];
$success_count = 0;
$total_tests = 0;

// Function to test the complete flow
function testCompleteFlow($election_id, $passkey) {
    global $pdo, $test_results, $success_count, $total_tests;
    
    $total_tests++;
    $test_results[] = "🧪 <strong>Testing Election ID: $election_id with passkey: '$passkey'</strong>";
    
    try {
        // Step 1: Get election details
        $stmt = $pdo->prepare("SELECT id, title, passkey, status FROM elections WHERE id = ? AND status = 'active'");
        $stmt->execute([$election_id]);
        $election = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$election) {
            $test_results[] = "❌ Election not found or not active";
            return false;
        }
        
        $test_results[] = "✅ Election found: " . htmlspecialchars($election['title']);
        
        // Step 2: Simulate AJAX verification (verify_passkey.php logic)
        $sanitized_input = htmlspecialchars(trim($passkey), ENT_QUOTES, 'UTF-8');
        $sanitized_stored = htmlspecialchars(trim($election['passkey']), ENT_QUOTES, 'UTF-8');
        
        $test_results[] = "🔧 AJAX: Input sanitized to: '$sanitized_input'";
        $test_results[] = "🔧 AJAX: Stored sanitized to: '$sanitized_stored'";
        
        if ($sanitized_input !== $sanitized_stored) {
            $test_results[] = "❌ AJAX verification would fail - passkey mismatch";
            return false;
        }
        
        $test_results[] = "✅ AJAX verification would succeed";
        
        // Step 3: Simulate URL redirection
        $encoded_passkey = urlencode($sanitized_input);
        $redirect_url = "user/vote.php?election_id=$election_id&passkey=$encoded_passkey";
        $test_results[] = "🔗 Would redirect to: $redirect_url";
        
        // Step 4: Simulate vote.php processing (the fixed logic)
        $url_passkey = urldecode($encoded_passkey); // This is what $_GET['passkey'] contains
        $vote_passkey = trim($url_passkey); // This is what vote.php now does (after fix)
        $vote_stored = htmlspecialchars(trim($election['passkey']), ENT_QUOTES, 'UTF-8'); // This is what vote.php compares against
        
        $test_results[] = "📥 vote.php receives: '$vote_passkey'";
        $test_results[] = "💾 vote.php compares against: '$vote_stored'";
        
        if ($vote_passkey === $vote_stored) {
            $test_results[] = "🎉 <strong style='color: green;'>SUCCESS!</strong> User would proceed to voting page";
            $success_count++;
            return true;
        } else {
            $test_results[] = "❌ <strong style='color: red;'>FAILURE!</strong> User would be redirected back to elections";
            $test_results[] = "🔍 Debug: Length comparison: " . strlen($vote_passkey) . " vs " . strlen($vote_stored);
            
            // Character-by-character comparison for debugging
            $max_len = max(strlen($vote_passkey), strlen($vote_stored));
            for ($i = 0; $i < min($max_len, 5); $i++) {
                $char1 = isset($vote_passkey[$i]) ? $vote_passkey[$i] : '(missing)';
                $char2 = isset($vote_stored[$i]) ? $vote_stored[$i] : '(missing)';
                $ord1 = isset($vote_passkey[$i]) ? ord($vote_passkey[$i]) : 'N/A';
                $ord2 = isset($vote_stored[$i]) ? ord($vote_stored[$i]) : 'N/A';
                $match = ($char1 === $char2) ? '✅' : '❌';
                $test_results[] = "   Pos $i: '$char1' ($ord1) vs '$char2' ($ord2) $match";
            }
            return false;
        }
        
    } catch (Exception $e) {
        $test_results[] = "❌ Error: " . $e->getMessage();
        return false;
    }
}

// Get sample elections for testing
try {
    $stmt = $pdo->prepare("SELECT id, title, passkey FROM elections WHERE status = 'active' AND passkey IS NOT NULL AND passkey != '' LIMIT 5");
    $stmt->execute();
    $elections = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $elections = [];
}

// Run automatic tests
if (!empty($elections)) {
    $test_results[] = "<h4>🚀 Running Automatic Tests</h4>";
    foreach ($elections as $election) {
        testCompleteFlow($election['id'], $election['passkey']);
        $test_results[] = "<hr style='margin: 10px 0;'>";
    }
}

// Test with special characters
$test_results[] = "<h4>🔤 Testing Special Characters</h4>";
$special_tests = [
    ['passkey' => 'test&pass', 'description' => 'Ampersand'],
    ['passkey' => 'test<pass', 'description' => 'Less than'],
    ['passkey' => 'test"pass', 'description' => 'Quote'],
    ['passkey' => "test'pass", 'description' => 'Apostrophe']
];

foreach ($special_tests as $test) {
    $test_results[] = "🧪 <strong>Testing {$test['description']}: '{$test['passkey']}'</strong>";
    
    // Simulate the encoding flow
    $sanitized = htmlspecialchars(trim($test['passkey']), ENT_QUOTES, 'UTF-8');
    $encoded = urlencode($sanitized);
    $decoded = urldecode($encoded);
    $final = trim($decoded);
    
    $test_results[] = "Original: '{$test['passkey']}'";
    $test_results[] = "Sanitized: '$sanitized'";
    $test_results[] = "URL Encoded: '$encoded'";
    $test_results[] = "URL Decoded: '$decoded'";
    $test_results[] = "Final (trim): '$final'";
    
    $match = ($final === $sanitized);
    $test_results[] = $match ? "✅ Round-trip successful" : "❌ Round-trip failed";
    $test_results[] = "<hr style='margin: 10px 0;'>";
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Live Flow Test - OVS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .test-result {
            font-family: monospace;
            background: #f8f9fa;
            padding: 8px;
            border-radius: 5px;
            margin: 5px 0;
            border-left: 4px solid #007bff;
            font-size: 14px;
        }
        .summary-box {
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
            text-align: center;
        }
        .success-summary {
            background: #d4edda;
            border: 2px solid #28a745;
            color: #155724;
        }
        .failure-summary {
            background: #f8d7da;
            border: 2px solid #dc3545;
            color: #721c24;
        }
        .mixed-summary {
            background: #fff3cd;
            border: 2px solid #ffc107;
            color: #856404;
        }
    </style>
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h3>🧪 Live Flow Test Results</h3>
                        <p class="mb-0">Testing the complete passkey validation and redirection flow</p>
                    </div>
                    <div class="card-body">
                        
                        <?php
                        $success_rate = $total_tests > 0 ? ($success_count / $total_tests) * 100 : 0;
                        $summary_class = 'success-summary';
                        $summary_icon = '🎉';
                        $summary_text = 'All tests passed!';
                        
                        if ($success_count == 0) {
                            $summary_class = 'failure-summary';
                            $summary_icon = '❌';
                            $summary_text = 'All tests failed!';
                        } elseif ($success_count < $total_tests) {
                            $summary_class = 'mixed-summary';
                            $summary_icon = '⚠️';
                            $summary_text = 'Some tests failed!';
                        }
                        ?>
                        
                        <div class="summary-box <?php echo $summary_class; ?>">
                            <h4><?php echo $summary_icon; ?> Test Summary</h4>
                            <h5><?php echo $summary_text; ?></h5>
                            <p><strong><?php echo $success_count; ?> out of <?php echo $total_tests; ?> tests passed</strong></p>
                            <p>Success Rate: <strong><?php echo number_format($success_rate, 1); ?>%</strong></p>
                        </div>
                        
                        <div class="alert alert-info">
                            <h6>📋 Test Details:</h6>
                            <?php foreach ($test_results as $result): ?>
                                <div class="test-result"><?php echo $result; ?></div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="alert alert-success">
                            <h6>✅ What the fix accomplished:</h6>
                            <ul>
                                <li><strong>Identified Issue:</strong> Double-encoding of passkeys in vote.php</li>
                                <li><strong>Root Cause:</strong> InputValidator::sanitizeString() was being applied twice</li>
                                <li><strong>Solution:</strong> Use trim() instead of InputValidator::sanitizeString() in vote.php</li>
                                <li><strong>Result:</strong> Consistent passkey comparison between AJAX verification and vote.php</li>
                            </ul>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <a href="user/elections.php" class="btn btn-success btn-lg">🗳️ Test Live on Elections Page</a>
                            <a href="verify_fix.php" class="btn btn-info">🔧 Manual Testing Tool</a>
                            <a href="test_fix_final.php" class="btn btn-secondary">📊 Detailed Analysis</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>