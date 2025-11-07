<?php
// Test the actual AJAX passkey verification
require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'includes/security.php';

// Start session and set up user
session_start();
$_SESSION['user_id'] = 1;
$_SESSION['csrf_token'] = generateCSRFToken();

// Set up the test
echo "=== Testing AJAX Passkey Verification ===\n\n";

// Test data
$testData = [
    'election_id' => 9,
    'passkey' => 'TESTING010',
    'csrf_token' => $_SESSION['csrf_token']
];

echo "Test data: " . json_encode($testData, JSON_PRETTY_PRINT) . "\n\n";

// Simulate the AJAX request
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['HTTP_CONTENT_TYPE'] = 'application/json';

// Create a temporary input stream with JSON data
$jsonInput = json_encode($testData);
$tempFile = tempnam(sys_get_temp_dir(), 'php_input_');
file_put_contents($tempFile, $jsonInput);

// Override php://input for testing
$originalInput = file_get_contents('php://input');
$stream = fopen($tempFile, 'r');
stream_wrapper_unregister('php');
stream_wrapper_register('php', 'TestStream');

class TestStream {
    private static $data = '';
    private $position = 0;
    
    public static function setData($data) {
        self::$data = $data;
    }
    
    public function stream_open($path, $mode, $options, &$opened_path) {
        $this->position = 0;
        return true;
    }
    
    public function stream_read($count) {
        $ret = substr(self::$data, $this->position, $count);
        $this->position += strlen($ret);
        return $ret;
    }
    
    public function stream_eof() {
        return $this->position >= strlen(self::$data);
    }
    
    public function stream_stat() {
        return [];
    }
}

TestStream::setData($jsonInput);

// Now test the verification
try {
    ob_start();
    chdir('user');
    include 'verify_passkey.php';
    $response = ob_get_clean();
    
    echo "Response: $response\n\n";
    
    $responseData = json_decode($response, true);
    if ($responseData && $responseData['success']) {
        echo "✓ PASSKEY VERIFICATION SUCCESSFUL!\n";
        echo "Message: {$responseData['message']}\n";
    } else {
        echo "✗ Passkey verification failed:\n";
        echo "Message: " . ($responseData['message'] ?? 'Unknown error') . "\n";
        if (isset($responseData['debug'])) {
            echo "Debug info: " . json_encode($responseData['debug'], JSON_PRETTY_PRINT) . "\n";
        }
    }
    
} catch (Exception $e) {
    echo "✗ Error during verification: " . $e->getMessage() . "\n";
}

// Cleanup
unlink($tempFile);

echo "\n=== Test Complete ===\n";
?>