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

$message = '';
$test_results = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test_ajax'])) {
    $election_id = $_POST['election_id'] ?? '';
    $passkey = $_POST['passkey'] ?? '';
    
    if ($election_id && $passkey) {
        // Simulate the AJAX call to verify_passkey.php
        $user_id = $_SESSION['user_id'];
        $client_ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        
        // Clear any existing rate limits for testing
        RateLimiter::clearAttempts($user_id . '_' . $client_ip, 'passkey_verify');
        
        $test_results[] = "🔄 Simulating AJAX call to verify_passkey.php...";
        
        try {
            // Simulate the exact logic from verify_passkey.php
            $stmt = $pdo->prepare("SELECT id, title, passkey, status, start_date, end_date FROM elections WHERE id = ? AND status = 'active'");
            $stmt->execute([$election_id]);
            $election = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$election) {
                $test_results[] = "❌ AJAX: Election not found or not active";
            } else {
                $test_results[] = "✅ AJAX: Election found - " . htmlspecialchars($election['title']);
                
                if (empty($election['passkey'])) {
                    $test_results[] = "❌ AJAX: This election does not require a passkey";
                } else {
                    $passkey_match = ($election['passkey'] === $passkey);
                    $test_results[] = "🔍 AJAX: Expected: '" . htmlspecialchars($election['passkey']) . "' (length: " . strlen($election['passkey']) . ")";
                    $test_results[] = "🔍 AJAX: Provided: '" . htmlspecialchars($passkey) . "' (length: " . strlen($passkey) . ")";
                    $test_results[] = "🔍 AJAX: Match: " . ($passkey_match ? 'YES' : 'NO');
                    
                    if ($passkey_match) {
                        $test_results[] = "✅ AJAX: Passkey verification SUCCESS";
                        
                        // Now simulate the redirection to vote.php
                        $redirect_url = "vote.php?election_id=$election_id&passkey=" . urlencode($passkey);
                        $test_results[] = "🔗 AJAX: Would redirect to: $redirect_url";
                        
                        // Now simulate what happens when vote.php receives this request
                        $test_results[] = "📄 Simulating vote.php processing...";
                        
                        // Simulate the exact logic from vote.php
                        $electionId = (int)$election_id;
                        $providedPasskey = $passkey; // This would come from $_GET['passkey'] after urldecode
                        
                        $test_results[] = "🔍 Vote.php: Election passkey: '" . htmlspecialchars($election['passkey']) . "'";
                        $test_results[] = "🔍 Vote.php: Provided passkey: '" . htmlspecialchars($providedPasskey) . "'";
                        $test_results[] = "🔍 Vote.php: trim(election['passkey']) !== '': " . (trim($election['passkey']) !== '' ? 'TRUE' : 'FALSE');
                        
                        if (trim($election['passkey']) !== '') {
                            $test_results[] = "🔍 Vote.php: empty(providedPasskey): " . (empty($providedPasskey) ? 'TRUE (would redirect)' : 'FALSE');
                            
                            if (!empty($providedPasskey)) {
                                $vote_mismatch = ($providedPasskey !== $election['passkey']);
                                $test_results[] = "🔍 Vote.php: '$providedPasskey' !== '{$election['passkey']}': " . ($vote_mismatch ? 'TRUE (would redirect)' : 'FALSE');
                                
                                if ($vote_mismatch) {
                                    $test_results[] = "❌ Vote.php: Passkey mismatch - would redirect to elections.php?error=invalid_passkey";
                                    $test_results[] = "🚨 ISSUE IDENTIFIED: vote.php validation fails!";
                                    
                                    // Character by character comparison
                                    $test_results[] = "🔍 Character-by-character comparison:";
                                    $expected = $election['passkey'];
                                    $provided = $providedPasskey;
                                    $max_len = max(strlen($expected), strlen($provided));
                                    
                                    for ($i = 0; $i < min($max_len, 10); $i++) { // Limit to first 10 chars for readability
                                        $exp_char = isset($expected[$i]) ? $expected[$i] : '(missing)';
                                        $prov_char = isset($provided[$i]) ? $provided[$i] : '(missing)';
                                        $match = ($exp_char === $prov_char) ? '✅' : '❌';
                                        $exp_ord = isset($expected[$i]) ? ord($expected[$i]) : 'N/A';
                                        $prov_ord = isset($provided[$i]) ? ord($provided[$i]) : 'N/A';
                                        $test_results[] = "   Pos $i: Expected '$exp_char' ($exp_ord), Got '$prov_char' ($prov_ord) $match";
                                    }
                                } else {
                                    $test_results[] = "✅ Vote.php: Passkey validation SUCCESS";
                                    $test_results[] = "🎉 COMPLETE FLOW SUCCESS: User would proceed to voting!";
                                }
                            } else {
                                $test_results[] = "❌ Vote.php: Empty passkey - would redirect to elections.php?error=passkey_required";
                            }
                        } else {
                            $test_results[] = "✅ Vote.php: No passkey required - would proceed to voting";
                        }
                    } else {
                        $test_results[] = "❌ AJAX: Passkey verification FAILED";
                    }
                }
            }
        } catch (Exception $e) {
            $test_results[] = "❌ Error: " . $e->getMessage();
        }
    }
}

// Get sample elections for testing
try {
    $stmt = $pdo->prepare("SELECT id, title, passkey, status FROM elections WHERE status = 'active' AND passkey IS NOT NULL AND passkey != '' LIMIT 5");
    $stmt->execute();
    $elections = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $elections = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Complete Flow - OVS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .test-result {
            font-family: monospace;
            background: #f8f9fa;
            padding: 8px;
            border-radius: 5px;
            margin: 3px 0;
            border-left: 4px solid #007bff;
            font-size: 14px;
        }
        .test-result:contains("❌") { border-left-color: #dc3545; }
        .test-result:contains("✅") { border-left-color: #28a745; }
        .test-result:contains("🚨") { border-left-color: #ffc107; background: #fff3cd; }
    </style>
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h3>🔧 Test Complete Passkey Flow</h3>
                        <p class="mb-0">Testing the complete flow from AJAX verification to vote.php redirection</p>
                    </div>
                    <div class="card-body">
                        
                        <?php if (!empty($test_results)): ?>
                            <div class="alert alert-info">
                                <h5>Complete Flow Test Results:</h5>
                                <?php foreach ($test_results as $result): ?>
                                    <div class="test-result"><?php echo $result; ?></div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        
                        <h5>Available Elections for Testing:</h5>
                        <?php if (empty($elections)): ?>
                            <div class="alert alert-warning">No active elections with passkeys found.</div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Title</th>
                                            <th>Passkey</th>
                                            <th>Status</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($elections as $election): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($election['id']); ?></td>
                                                <td><?php echo htmlspecialchars($election['title']); ?></td>
                                                <td><code><?php echo htmlspecialchars($election['passkey']); ?></code></td>
                                                <td><span class="badge bg-success"><?php echo htmlspecialchars($election['status']); ?></span></td>
                                                <td>
                                                    <button class="btn btn-sm btn-primary" onclick="testCompleteFlow(<?php echo $election['id']; ?>, '<?php echo htmlspecialchars($election['passkey']); ?>')">
                                                        Test Complete Flow
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                        
                        <hr>
                        
                        <h5>Manual Test:</h5>
                        <form method="POST">
                            <div class="row">
                                <div class="col-md-4">
                                    <label for="election_id" class="form-label">Election ID:</label>
                                    <input type="number" class="form-control" id="election_id" name="election_id" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="passkey" class="form-label">Passkey:</label>
                                    <input type="text" class="form-control" id="passkey" name="passkey" required>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">&nbsp;</label>
                                    <button type="submit" name="test_ajax" class="btn btn-primary d-block">Test Complete Flow</button>
                                </div>
                            </div>
                        </form>
                        
                        <hr>
                        
                        <div class="d-grid gap-2">
                            <a href="user/elections.php" class="btn btn-success">Go to Elections Page</a>
                            <a href="debug_redirection.php" class="btn btn-info">Go to Debug Script</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function testCompleteFlow(electionId, passkey) {
            document.getElementById('election_id').value = electionId;
            document.getElementById('passkey').value = passkey;
            document.querySelector('form').submit();
        }
    </script>
</body>
</html>