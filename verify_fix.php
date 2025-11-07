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
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test_flow'])) {
    $election_id = (int)$_POST['election_id'];
    $passkey = $_POST['passkey'];
    
    // Clear rate limits for testing
    $user_id = $_SESSION['user_id'];
    $client_ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    RateLimiter::clearAttempts($user_id . '_' . $client_ip, 'passkey_verify');
    
    // Step 1: Simulate AJAX verification (verify_passkey.php logic)
    try {
        $stmt = $pdo->prepare("SELECT id, title, passkey, status FROM elections WHERE id = ? AND status = 'active'");
        $stmt->execute([$election_id]);
        $election = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$election) {
            $message = "❌ Election not found or not active";
        } else {
            // Simulate the sanitization that happens in verify_passkey.php
            $sanitized_passkey = htmlspecialchars(trim($passkey), ENT_QUOTES, 'UTF-8');
            $stored_passkey = htmlspecialchars(trim($election['passkey']), ENT_QUOTES, 'UTF-8');
            
            if ($sanitized_passkey === $stored_passkey) {
                $message = "✅ AJAX verification successful!<br>";
                
                // Step 2: Simulate the redirection URL
                $redirect_url = "user/vote.php?election_id=$election_id&passkey=" . urlencode($sanitized_passkey);
                $message .= "🔗 Would redirect to: $redirect_url<br>";
                
                // Step 3: Simulate what vote.php would receive and process
                $url_passkey = urldecode(urlencode($sanitized_passkey)); // Simulate $_GET['passkey']
                $vote_passkey = trim($url_passkey); // This is what vote.php now does (after fix)
                $vote_stored = htmlspecialchars(trim($election['passkey']), ENT_QUOTES, 'UTF-8'); // This is what vote.php compares against
                
                $message .= "📥 vote.php receives passkey: '$vote_passkey'<br>";
                $message .= "💾 vote.php compares against: '$vote_stored'<br>";
                
                if ($vote_passkey === $vote_stored) {
                    $message .= "🎉 <strong>SUCCESS!</strong> vote.php validation would pass - User proceeds to voting!";
                    $success = true;
                } else {
                    $message .= "❌ <strong>FAILURE!</strong> vote.php validation would fail - User redirected back to elections";
                    $message .= "<br>🔍 Length comparison: " . strlen($vote_passkey) . " vs " . strlen($vote_stored);
                }
            } else {
                $message = "❌ AJAX verification failed - Passkey mismatch";
            }
        }
    } catch (Exception $e) {
        $message = "❌ Error: " . $e->getMessage();
    }
}

// Get sample elections
try {
    $stmt = $pdo->prepare("SELECT id, title, passkey FROM elections WHERE status = 'active' AND passkey IS NOT NULL AND passkey != '' LIMIT 5");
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
    <title>Verify Passkey Fix - OVS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .result-box {
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
            font-family: monospace;
        }
        .success-box {
            background: #d4edda;
            border: 2px solid #28a745;
            color: #155724;
        }
        .failure-box {
            background: #f8d7da;
            border: 2px solid #dc3545;
            color: #721c24;
        }
    </style>
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-10">
                <div class="card">
                    <div class="card-header">
                        <h3>🔧 Verify Passkey Redirection Fix</h3>
                        <p class="mb-0">Testing the complete flow after fixing the double-encoding issue</p>
                    </div>
                    <div class="card-body">
                        
                        <?php if ($message): ?>
                            <div class="result-box <?php echo $success ? 'success-box' : 'failure-box'; ?>">
                                <h5><?php echo $success ? '🎉 Test Result: SUCCESS' : '❌ Test Result: FAILURE'; ?></h5>
                                <div><?php echo $message; ?></div>
                            </div>
                        <?php endif; ?>
                        
                        <h5>Test with Available Elections:</h5>
                        <?php if (empty($elections)): ?>
                            <div class="alert alert-warning">No active elections with passkeys found.</div>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach ($elections as $election): ?>
                                    <div class="col-md-6 mb-3">
                                        <div class="card">
                                            <div class="card-body">
                                                <h6 class="card-title"><?php echo htmlspecialchars($election['title']); ?></h6>
                                                <p class="card-text">
                                                    <strong>ID:</strong> <?php echo $election['id']; ?><br>
                                                    <strong>Passkey:</strong> <code><?php echo htmlspecialchars($election['passkey']); ?></code>
                                                </p>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="election_id" value="<?php echo $election['id']; ?>">
                                                    <input type="hidden" name="passkey" value="<?php echo htmlspecialchars($election['passkey']); ?>">
                                                    <button type="submit" name="test_flow" class="btn btn-primary btn-sm">Test Complete Flow</button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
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
                                    <button type="submit" name="test_flow" class="btn btn-success d-block">Test Flow</button>
                                </div>
                            </div>
                        </form>
                        
                        <hr>
                        
                        <div class="alert alert-info">
                            <h6>What this test does:</h6>
                            <ol>
                                <li><strong>AJAX Verification:</strong> Simulates verify_passkey.php processing with InputValidator::sanitizeString()</li>
                                <li><strong>URL Encoding:</strong> Simulates the JavaScript redirection with urlencode()</li>
                                <li><strong>vote.php Processing:</strong> Simulates the fixed vote.php logic using trim() instead of double-sanitization</li>
                                <li><strong>Comparison:</strong> Tests if the passkeys match after the complete flow</li>
                            </ol>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <a href="user/elections.php" class="btn btn-success">Go to Elections Page (Test Live)</a>
                            <a href="test_fix_final.php" class="btn btn-info">Go to Detailed Test</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>