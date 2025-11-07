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

// Test the encoding/decoding flow
function testPasskeyFlow($election_id, $original_passkey) {
    global $pdo, $test_results;
    
    $test_results[] = "🔄 Testing complete passkey flow for Election ID: $election_id";
    $test_results[] = "📝 Original passkey: '$original_passkey'";
    
    // Step 1: Simulate verify_passkey.php processing
    $sanitized_for_verification = htmlspecialchars(trim($original_passkey), ENT_QUOTES, 'UTF-8');
    $test_results[] = "🔧 After InputValidator::sanitizeString(): '$sanitized_for_verification'";
    
    // Step 2: Simulate URL encoding (what JavaScript does)
    $url_encoded = urlencode($sanitized_for_verification);
    $test_results[] = "🌐 After urlencode(): '$url_encoded'";
    
    // Step 3: Simulate what vote.php receives and processes
    $url_decoded = urldecode($url_encoded); // This is what $_GET['passkey'] contains
    $vote_processed = trim($url_decoded); // This is what vote.php now does (after fix)
    $test_results[] = "📥 After urldecode() and trim(): '$vote_processed'";
    
    // Step 4: Get the stored passkey and sanitize it for comparison
    try {
        $stmt = $pdo->prepare("SELECT passkey FROM elections WHERE id = ?");
        $stmt->execute([$election_id]);
        $election = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($election) {
            $stored_passkey = $election['passkey'];
            $sanitized_stored = htmlspecialchars(trim($stored_passkey), ENT_QUOTES, 'UTF-8');
            
            $test_results[] = "💾 Stored passkey: '$stored_passkey'";
            $test_results[] = "🔧 Sanitized stored passkey: '$sanitized_stored'";
            
            // Step 5: Compare (this is what vote.php now does)
            $match = ($vote_processed === $sanitized_stored);
            $test_results[] = "🔍 Comparison: '$vote_processed' === '$sanitized_stored' = " . ($match ? '✅ MATCH' : '❌ NO MATCH');
            
            if ($match) {
                $test_results[] = "🎉 SUCCESS: User would proceed to voting page!";
            } else {
                $test_results[] = "❌ FAILURE: User would be redirected back to elections page";
                
                // Character-by-character analysis
                $test_results[] = "🔍 Character analysis:";
                $max_len = max(strlen($vote_processed), strlen($sanitized_stored));
                for ($i = 0; $i < min($max_len, 10); $i++) {
                    $char1 = isset($vote_processed[$i]) ? $vote_processed[$i] : '(missing)';
                    $char2 = isset($sanitized_stored[$i]) ? $sanitized_stored[$i] : '(missing)';
                    $ord1 = isset($vote_processed[$i]) ? ord($vote_processed[$i]) : 'N/A';
                    $ord2 = isset($sanitized_stored[$i]) ? ord($sanitized_stored[$i]) : 'N/A';
                    $match_char = ($char1 === $char2) ? '✅' : '❌';
                    $test_results[] = "   Pos $i: '$char1' ($ord1) vs '$char2' ($ord2) $match_char";
                }
            }
            
            return $match;
        } else {
            $test_results[] = "❌ Election not found";
            return false;
        }
    } catch (Exception $e) {
        $test_results[] = "❌ Database error: " . $e->getMessage();
        return false;
    }
}

// Get sample elections for testing
try {
    $stmt = $pdo->prepare("SELECT id, title, passkey FROM elections WHERE status = 'active' AND passkey IS NOT NULL AND passkey != '' LIMIT 3");
    $stmt->execute();
    $elections = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $elections = [];
}

// Run tests if requested
if (isset($_GET['test_election']) && isset($_GET['test_passkey'])) {
    $election_id = (int)$_GET['test_election'];
    $passkey = $_GET['test_passkey'];
    testPasskeyFlow($election_id, $passkey);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Passkey Fix - OVS</title>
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
        .success { border-left-color: #28a745; background: #d4edda; }
        .failure { border-left-color: #dc3545; background: #f8d7da; }
        .info { border-left-color: #17a2b8; }
    </style>
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h3>🔧 Test Passkey Encoding Fix</h3>
                        <p class="mb-0">Testing the fix for double-encoding issue in vote.php</p>
                    </div>
                    <div class="card-body">
                        
                        <?php if (!empty($test_results)): ?>
                            <div class="alert alert-info">
                                <h5>Test Results:</h5>
                                <?php foreach ($test_results as $result): ?>
                                    <?php 
                                    $class = 'test-result';
                                    if (strpos($result, '🎉 SUCCESS') !== false) $class .= ' success';
                                    elseif (strpos($result, '❌ FAILURE') !== false) $class .= ' failure';
                                    elseif (strpos($result, '🔍') !== false) $class .= ' info';
                                    ?>
                                    <div class="<?php echo $class; ?>"><?php echo htmlspecialchars($result); ?></div>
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
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($elections as $election): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($election['id']); ?></td>
                                                <td><?php echo htmlspecialchars($election['title']); ?></td>
                                                <td><code><?php echo htmlspecialchars($election['passkey']); ?></code></td>
                                                <td>
                                                    <a href="?test_election=<?php echo $election['id']; ?>&test_passkey=<?php echo urlencode($election['passkey']); ?>" 
                                                       class="btn btn-sm btn-primary">Test Fix</a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                        
                        <hr>
                        
                        <h5>Test with Special Characters:</h5>
                        <div class="row">
                            <div class="col-md-6">
                                <a href="?test_election=1&test_passkey=test%26pass" class="btn btn-outline-primary btn-sm">Test with &amp;</a>
                                <a href="?test_election=1&test_passkey=test%3Cpass" class="btn btn-outline-primary btn-sm">Test with &lt;</a>
                                <a href="?test_election=1&test_passkey=test%22pass" class="btn btn-outline-primary btn-sm">Test with &quot;</a>
                            </div>
                        </div>
                        
                        <hr>
                        
                        <div class="d-grid gap-2">
                            <a href="user/elections.php" class="btn btn-success">Go to Elections Page</a>
                            <a href="test_complete_flow.php" class="btn btn-info">Go to Complete Flow Test</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>