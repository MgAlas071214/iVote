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
        // Simulate the AJAX call to verify_passkey.php
        $user_id = $_SESSION['user_id'];
        $client_ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        
        // Clear any existing rate limits for testing
        RateLimiter::clearAttempts($user_id . '_' . $client_ip, 'passkey_verify');
        
        // Test the passkey verification logic directly
        try {
            $stmt = $pdo->prepare("SELECT id, title, passkey, status, start_date, end_date FROM elections WHERE id = ? AND status = 'active'");
            $stmt->execute([$election_id]);
            $election = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$election) {
                $test_results[] = "❌ Election not found or not active";
            } else {
                $test_results[] = "✅ Election found: " . htmlspecialchars($election['title']);
                $test_results[] = "📋 Election ID: " . $election['id'];
                $test_results[] = "🔑 Expected passkey: '" . htmlspecialchars($election['passkey']) . "'";
                $test_results[] = "🔑 Provided passkey: '" . htmlspecialchars($passkey) . "'";
                $test_results[] = "📏 Expected length: " . strlen($election['passkey']);
                $test_results[] = "📏 Provided length: " . strlen($passkey);
                
                if (empty($election['passkey'])) {
                    $test_results[] = "❌ This election does not require a passkey";
                } else {
                    $passkey_match = ($election['passkey'] === $passkey);
                    
                    if ($passkey_match) {
                        $test_results[] = "✅ Passkey matches exactly!";
                        
                        // Check time-based validation
                        $now = new DateTime();
                        $start_date = new DateTime($election['start_date']);
                        $end_date = new DateTime($election['end_date']);
                        
                        if ($now < $start_date) {
                            $test_results[] = "❌ Election has not started yet";
                        } elseif ($now > $end_date) {
                            $test_results[] = "❌ Election has already ended";
                        } else {
                            $test_results[] = "✅ Election is currently active";
                            $test_results[] = "🎉 PASSKEY VALIDATION SUCCESSFUL!";
                        }
                    } else {
                        $test_results[] = "❌ Passkey does not match";
                        
                        // Character-by-character comparison
                        $expected = $election['passkey'];
                        $provided = $passkey;
                        $max_len = max(strlen($expected), strlen($provided));
                        
                        for ($i = 0; $i < $max_len; $i++) {
                            $exp_char = isset($expected[$i]) ? $expected[$i] : '(missing)';
                            $prov_char = isset($provided[$i]) ? $provided[$i] : '(missing)';
                            $match = ($exp_char === $prov_char) ? '✅' : '❌';
                            $test_results[] = "Position $i: Expected '$exp_char', Got '$prov_char' $match";
                        }
                    }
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
    <title>Final Passkey Test - OVS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .test-result {
            font-family: monospace;
            background: #f8f9fa;
            padding: 10px;
            border-radius: 5px;
            margin: 5px 0;
        }
    </style>
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-10">
                <div class="card">
                    <div class="card-header">
                        <h3>🔧 Final Passkey Validation Test</h3>
                        <p class="mb-0">Testing the fixed passkey validation system</p>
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
                                                    <button class="btn btn-sm btn-primary" onclick="testPasskey(<?php echo $election['id']; ?>, '<?php echo htmlspecialchars($election['passkey']); ?>')">
                                                        Test Correct Passkey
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
                                    <button type="submit" class="btn btn-primary d-block">Test</button>
                                </div>
                            </div>
                        </form>
                        
                        <hr>
                        
                        <div class="d-grid gap-2">
                            <a href="user/elections.php" class="btn btn-success">Go to Elections Page</a>
                            <a href="clear_rate_limits.php" class="btn btn-warning">Clear Rate Limits</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function testPasskey(electionId, passkey) {
            document.getElementById('election_id').value = electionId;
            document.getElementById('passkey').value = passkey;
            document.querySelector('form').submit();
        }
    </script>
</body>
</html>