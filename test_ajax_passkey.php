<?php
require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'includes/security.php';

// Require login
requireLogin();

// Generate CSRF token
$csrf_token = generateCSRFToken();

// Get sample elections
$pdo = getDBConnection();
$stmt = $pdo->prepare("SELECT id, title, passkey FROM elections WHERE title LIKE '%Sample%' AND status = 'active' ORDER BY id DESC");
$stmt->execute();
$elections = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Test AJAX Passkey Verification</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .test-section { border: 1px solid #ccc; padding: 15px; margin: 15px 0; }
        .result { padding: 10px; margin: 10px 0; border-radius: 5px; }
        .success { background-color: #d4edda; color: #155724; }
        .error { background-color: #f8d7da; color: #721c24; }
        button { padding: 8px 15px; margin: 5px; }
        input { padding: 5px; margin: 5px; }
    </style>
</head>
<body>
    <h1>AJAX Passkey Verification Test</h1>
    
    <div class="test-section">
        <h3>Available Sample Elections:</h3>
        <?php foreach ($elections as $election): ?>
            <div style="border: 1px solid #ddd; padding: 10px; margin: 10px 0;">
                <strong>ID:</strong> <?php echo $election['id']; ?><br>
                <strong>Title:</strong> <?php echo htmlspecialchars($election['title']); ?><br>
                <strong>Passkey:</strong> <?php echo htmlspecialchars($election['passkey']); ?><br>
                
                <h4>Test AJAX Verification:</h4>
                <input type="text" id="passkey_<?php echo $election['id']; ?>" placeholder="Enter passkey" value="<?php echo htmlspecialchars($election['passkey']); ?>">
                <button onclick="testPasskey(<?php echo $election['id']; ?>)">Test Verification</button>
                <div id="result_<?php echo $election['id']; ?>"></div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="test-section">
        <h3>Debug Information:</h3>
        <p><strong>CSRF Token:</strong> <?php echo htmlspecialchars($csrf_token); ?></p>
        <p><strong>User ID:</strong> <?php echo $_SESSION['user_id']; ?></p>
        <p><strong>Session ID:</strong> <?php echo session_id(); ?></p>
    </div>

    <script>
        function testPasskey(electionId) {
            const passkeyInput = document.getElementById('passkey_' + electionId);
            const resultDiv = document.getElementById('result_' + electionId);
            const passkey = passkeyInput.value.trim();
            
            resultDiv.innerHTML = '<div style="color: blue;">Testing...</div>';
            
            // Test the exact same AJAX call as in elections.php
            fetch('user/verify_passkey.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                credentials: 'include',
                body: JSON.stringify({
                    election_id: electionId,
                    passkey: passkey,
                    csrf_token: '<?php echo $csrf_token; ?>'
                })
            })
            .then(response => {
                console.log('Response status:', response.status);
                console.log('Response headers:', response.headers);
                return response.text(); // Get as text first to see raw response
            })
            .then(text => {
                console.log('Raw response:', text);
                try {
                    const data = JSON.parse(text);
                    console.log('Parsed JSON:', data);
                    
                    if (data.success) {
                        resultDiv.innerHTML = '<div class="result success">✅ SUCCESS: ' + data.message + '</div>';
                    } else {
                        resultDiv.innerHTML = '<div class="result error">❌ FAILED: ' + data.message + '</div>';
                    }
                } catch (e) {
                    console.error('JSON parse error:', e);
                    resultDiv.innerHTML = '<div class="result error">❌ INVALID JSON RESPONSE: ' + text + '</div>';
                }
            })
            .catch(error => {
                console.error('Fetch error:', error);
                resultDiv.innerHTML = '<div class="result error">❌ NETWORK ERROR: ' + error.message + '</div>';
            });
        }
        
        // Test CSRF token validation separately
        function testCSRF() {
            fetch('user/verify_passkey.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                credentials: 'include',
                body: JSON.stringify({
                    election_id: 999,
                    passkey: 'test',
                    csrf_token: 'invalid_token'
                })
            })
            .then(response => response.text())
            .then(text => {
                console.log('CSRF test response:', text);
            });
        }
    </script>
    
    <div class="test-section">
        <h3>Additional Tests:</h3>
        <button onclick="testCSRF()">Test CSRF Validation (check console)</button>
        <button onclick="console.log('CSRF Token:', '<?php echo $csrf_token; ?>')">Log CSRF Token</button>
    </div>
</body>
</html>