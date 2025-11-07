<?php
/**
 * Security Enhancement Module for Online Voting System
 * Provides CSRF protection, rate limiting, and security utilities
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Generate CSRF token
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate CSRF token
 */
function validateCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Generate CSRF token input field
 */
function csrfTokenField() {
    $token = generateCSRFToken();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
}

/**
 * Rate limiting for login attempts
 */
class RateLimiter {
    private static $maxAttempts = 5;
    private static $timeWindow = 900; // 15 minutes
    
    public static function checkRateLimit($identifier, $action = 'login') {
        $key = $action . '_' . $identifier;
        $attempts = $_SESSION[$key] ?? [];
        
        // Clean old attempts
        $currentTime = time();
        $attempts = array_filter($attempts, function($timestamp) use ($currentTime) {
            return ($currentTime - $timestamp) < self::$timeWindow;
        });
        
        // Check if rate limit exceeded
        if (count($attempts) >= self::$maxAttempts) {
            return false;
        }
        
        return true;
    }
    
    public static function recordAttempt($identifier, $action = 'login') {
        $key = $action . '_' . $identifier;
        if (!isset($_SESSION[$key])) {
            $_SESSION[$key] = [];
        }
        $_SESSION[$key][] = time();
    }
    
    public static function clearAttempts($identifier, $action = 'login') {
        $key = $action . '_' . $identifier;
        unset($_SESSION[$key]);
    }
    
    public static function getRemainingTime($identifier, $action = 'login') {
        $key = $action . '_' . $identifier;
        $attempts = $_SESSION[$key] ?? [];
        
        if (count($attempts) >= self::$maxAttempts) {
            $oldestAttempt = min($attempts);
            return self::$timeWindow - (time() - $oldestAttempt);
        }
        
        return 0;
    }
}

/**
 * Secure session management
 */
class SecureSession {
    public static function start() {
        // Configure secure session settings only if no session is active
        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.cookie_httponly', 1);
            ini_set('session.cookie_secure', isset($_SERVER['HTTPS']));
            ini_set('session.use_strict_mode', 1);
            ini_set('session.cookie_samesite', 'Strict');
            session_start();
        }
        
        // Regenerate session ID periodically
        if (!isset($_SESSION['last_regeneration'])) {
            $_SESSION['last_regeneration'] = time();
        } elseif (time() - $_SESSION['last_regeneration'] > 300) { // 5 minutes
            // Sync DB record when regenerating here (for scripts including security directly)
            $old_session_id = session_id();
            session_regenerate_id(true);
            $_SESSION['last_regeneration'] = time();

            if (isset($_SESSION['user_id'])) {
                // Update integrity hash
                $_SESSION['session_hash'] = hash('sha256', $_SESSION['user_id'] . ($_SERVER['HTTP_USER_AGENT'] ?? 'unknown') . session_id());
                // Update DB session id
                try {
                    require_once __DIR__ . '/../config/database.php';
                    $pdo = getDBConnection();
                    if ($pdo) {
                        $stmt = $pdo->prepare("UPDATE user_sessions SET id = ? WHERE id = ? AND user_id = ?");
                        $stmt->execute([session_id(), $old_session_id, $_SESSION['user_id']]);
                    }
                } catch (Throwable $e) {
                    error_log('SecureSession ID sync failed: ' . $e->getMessage());
                }
            }
        }
    }
    
    public static function destroy() {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];
            
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000,
                    $params['path'], $params['domain'],
                    $params['secure'], $params['httponly']
                );
            }
            
            session_destroy();
        }
    }
}

/**
 * Input sanitization and validation
 */
class InputValidator {
    public static function sanitizeString($input) {
        return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }
    
    public static function sanitizeEmail($email) {
        return filter_var(trim($email), FILTER_SANITIZE_EMAIL);
    }
    
    public static function sanitizeInt($input) {
        return filter_var($input, FILTER_VALIDATE_INT) !== false ? (int)$input : 0;
    }
    
    public static function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
    
    public static function validatePassword($password) {
        // At least 6 characters - made easier for user convenience
        return strlen($password) >= 6;
    }
    
    public static function validatePasskey($passkey) {
        // 4-12 alphanumeric characters
        return preg_match('/^[A-Za-z0-9]{4,12}$/', $passkey);
    }
    
    public static function validateIdNumber($idNumber) {
        // Basic validation for ID numbers
        return preg_match('/^[A-Za-z0-9-]{5,20}$/', $idNumber);
    }
}

/**
 * Security logging
 */
class SecurityLogger {
    private static $logFile = '../logs/security.log';
    
    public static function log($event, $details = []) {
        $logDir = dirname(self::$logFile);
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        
        $timestamp = date('Y-m-d H:i:s');
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
        $userId = $_SESSION['user_id'] ?? 'anonymous';
        
        $logEntry = [
            'timestamp' => $timestamp,
            'event' => $event,
            'user_id' => $userId,
            'ip' => $ip,
            'user_agent' => $userAgent,
            'details' => $details
        ];
        
        $logLine = json_encode($logEntry) . PHP_EOL;
        file_put_contents(self::$logFile, $logLine, FILE_APPEND | LOCK_EX);
    }
}

/**
 * Password security utilities
 */
class PasswordSecurity {
    public static function hash($password) {
        return password_hash($password, PASSWORD_ARGON2ID, [
            'memory_cost' => 65536, // 64 MB
            'time_cost' => 4,       // 4 iterations
            'threads' => 3          // 3 threads
        ]);
    }
    
    public static function verify($password, $hash) {
        return password_verify($password, $hash);
    }
    
    public static function needsRehash($hash) {
        return password_needs_rehash($hash, PASSWORD_ARGON2ID, [
            'memory_cost' => 65536,
            'time_cost' => 4,
            'threads' => 3
        ]);
    }
}

/**
 * File upload security
 */
class FileUploadSecurity {
    private static $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
    private static $maxSize = 5242880; // 5MB
    
    public static function validateUpload($file) {
        $errors = [];
        
        // Check file size
        if ($file['size'] > self::$maxSize) {
            $errors[] = 'File size exceeds maximum allowed size (5MB)';
        }
        
        // Check file type
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        if (!in_array($mimeType, self::$allowedTypes)) {
            $errors[] = 'Invalid file type. Only JPEG, PNG, and GIF are allowed';
        }
        
        // Check for malicious content
        if (self::containsMaliciousContent($file['tmp_name'])) {
            $errors[] = 'File contains potentially malicious content';
        }
        
        return $errors;
    }
    
    private static function containsMaliciousContent($filePath) {
        $content = file_get_contents($filePath, false, null, 0, 1024);
        $maliciousPatterns = [
            '/<\?php/i',
            '/<script/i',
            '/javascript:/i',
            '/vbscript:/i'
        ];
        
        foreach ($maliciousPatterns as $pattern) {
            if (preg_match($pattern, $content)) {
                return true;
            }
        }
        
        return false;
    }
    
    public static function generateSecureFilename($originalName) {
        $extension = pathinfo($originalName, PATHINFO_EXTENSION);
        return bin2hex(random_bytes(16)) . '.' . $extension;
    }
}

/**
 * Security Helper class for CSRF and other security utilities
 */
class SecurityHelper {
    public static function generateCSRFToken() {
        return generateCSRFToken();
    }
    
    public static function validateCSRFToken($token) {
        return validateCSRFToken($token);
    }
    
    public static function csrfTokenField() {
        return csrfTokenField();
    }
}

// Initialize secure session
SecureSession::start();
?>
