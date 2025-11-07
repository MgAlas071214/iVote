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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $election_id = $_POST['election_id'] ?? '';
    $passkey = $_POST['passkey'] ?? '';
    
    if ($election_id && $passkey) {
        $test_results[] = "🔍 Testing redirection flow for Election ID: $election_id";
        $test_results[] = "🔑 Provided passkey: '$passkey'";
        
        // Step 1: Test AJAX verification (simulate verify_passkey.php)
        try {
            $stmt = $pdo->prepare("SELECT id, title, passkey, status, start_date, end_date FROM elections WHERE id = ? AND status = 'active'");
            $stmt->execute([$election_id]);
            $election = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$election) {
                $test_results[] = "❌ AJAX Step: Election not found or not active";
            } else {
                $test_results[] = "✅ AJAX Step: Election found - " . htmlspecialchars($election['title']);
                
                // Simulate the exact logic from verify_passkey.php
                $passkey_match = ($election['passkey'] === $passkey);
                $test_results[] = "🔍 AJAX Step: Expected passkey: '" . htmlspecialchars($election['passkey']) . "'";
                $test_results[] = "🔍 AJAX Step: Provided passkey: '" . htmlspecialchars($passkey) . "'";
                $test_results[] = "🔍 AJAX Step: Strict comparison (===): " . ($passkey_match ? 'MATCH' : 'NO MATCH');
                
                if ($passkey_match) {
                    $test_results[] = "✅ AJAX Step: Passkey verification SUCCESS";
                    
                    // Step 2: Test vote.php validation logic
                    $test_results[] = "📄 Testing vote.php validation logic...";
                    
                    // Simulate the exact logic from vote.php
                    $providedPasskey = $passkey; // This would come from $_GET['passkey']
                    
                    $test_results[] = "🔍 Vote.php Step: Election passkey check: trim('" . htmlspecialchars($election['passkey']) . "') !== ''";
                    $test_results[] = "🔍 Vote.php Step: Result: " . (trim($election['passkey']) !== '' ? 'TRUE (passkey required)' : 'FALSE (no passkey required)');
                    
                    if (trim($election['passkey']) !== '') {
                        $test_results[] = "🔍 Vote.php Step: Provided passkey: '" . htmlspecialchars($providedPasskey) . "'";
                        $test_results[] = "🔍 Vote.php Step: Empty check: " . (empty($providedPasskey) ? 'EMPTY (would redirect)' : 'NOT EMPTY (continue)');
                        
                        if (!empty($providedPasskey)) {
                            $vote_passkey_match = ($providedPasskey !== $election['passkey']);
                            $test_results[] = "🔍 Vote.php Step: Comparison: '$providedPasskey' !== '{$election['passkey']}'";
                            $test_results[] = "🔍 Vote.php Step: Result: " . ($vote_passkey_match ? 'NO MATCH (would redirect)' : 'MATCH (continue to voting)');
                            
                            if ($vote_passkey_match) {
                                $test_results[] = "❌ Vote.php Step: Would redirect to elections.php?error=invalid_passkey";
                                $test_results[] = "🚨 ISSUE FOUND: vote.php validation fails even after AJAX success!";
                            } else {
                                $test_results[] = "✅ Vote.php Step: Validation SUCCESS - would continue to voting";
                                $test_results[] = "🎉 REDIRECTION FLOW WORKING CORRECTLY!";
                            }
                        } else {
                            $test_results[] = "❌ Vote.php Step: Would redirect to elections.php?error=passkey_required";
                        }
                    } else {
                        $test_results[] = "✅ Vote.php Step: No passkey required - would continue to voting";
                    }
                    
                    // Test URL construction
                    $test_results[] = "🔗 URL that would be generated: vote.php?election_id=$election_id&passkey=" . urlencode($passkey);
                    
                } else {
                    $test_results[] = "❌ AJAX Step: Passkey verification FAILED";
                }
            }
        } catch (Exception $e) {
            $test_results[] = "❌ Database error: " . $e->getMessage();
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
    <title>Debug Redirection Flow - OVS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .test-result {
            font-family: monospace;
            background: #f8f9fa;
            padding: 8px;
            border-radius: 5px;
            margin: 3px 0;
            border-left: 4px solid #007bff;
        }
        .test-result:contains("❌") { border-left-color: #dc3545; }
        .test-result:contains("✅") { border-left-color: #28a745; }
        .test-result:contains("🚨") { border-left-color: #ffc107; background: #fff3cd; }
    </style>
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-10">
                <div class="card">
                    <div class="card-header">
                        <h3>🔧 Debug Redirection Flow</h3>
                        <p class="mb-0">Testing the complete passkey validation and redirection flow</p>
                    </div>
                    <div class="card-body">
                        
                        <?php if (!empty($test_results)): ?>
                            <div class="alert alert-info">
                                <h5>Test Results:</h5>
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
                                                    <button class="btn btn-sm btn-primary" onclick="testRedirection(<?php echo $election['id']; ?>, '<?php echo htmlspecialchars($election['passkey']); ?>')">
                                                        Test Flow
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
                                    <button type="submit" class="btn btn-primary d-block">Test Flow</button>
                                </div>
                            </div>
                        </form>
                        
                        <hr>
                        
                        <div class="d-grid gap-2">
                            <a href="user/elections.php" class="btn btn-success">Go to Elections Page</a>
                            <a href="test_passkey_final.php" class="btn btn-info">Go to Passkey Test</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function testRedirection(electionId, passkey) {
            document.getElementById('election_id').value = electionId;
            document.getElementById('passkey').value = passkey;
            document.querySelector('form').submit();
        }
    </script>
</body>
</html>