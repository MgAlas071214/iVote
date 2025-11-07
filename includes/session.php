<?php
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/../config/database.php';

// Enhanced session configuration
if (session_status() === PHP_SESSION_NONE) {
    // Configure secure session settings
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_secure', isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on');
    ini_set('session.cookie_samesite', 'Strict');
    ini_set('session.use_strict_mode', 1);
    ini_set('session.gc_maxlifetime', 3600); // 1 hour
    
    session_start();
    
    // Regenerate session ID periodically for security
    if (!isset($_SESSION['last_regeneration'])) {
        $_SESSION['last_regeneration'] = time();
    } elseif (time() - $_SESSION['last_regeneration'] > 300) { // 5 minutes
        // Keep the old ID to sync DB record
        $old_session_id = session_id();
        session_regenerate_id(true);
        $_SESSION['last_regeneration'] = time();

        // Update session hash after regeneration
        if (isset($_SESSION['user_id'])) {
            $_SESSION['session_hash'] = hash('sha256', $_SESSION['user_id'] . $_SERVER['HTTP_USER_AGENT'] . session_id());

            // Sync regenerated session ID to user_sessions table
            try {
                $pdo = getDBConnection();
                if ($pdo) {
                    $stmt = $pdo->prepare("UPDATE user_sessions SET id = ? WHERE id = ? AND user_id = ?");
                    $stmt->execute([session_id(), $old_session_id, $_SESSION['user_id']]);
                }
            } catch (Throwable $e) {
                // Log and continue; do not break user flow
                error_log('Session ID sync on regeneration failed: ' . $e->getMessage());
            }
        }
    }
    
    // Validate session integrity
    if (isset($_SESSION['user_id'])) {
        $expected_hash = hash('sha256', $_SESSION['user_id'] . $_SERVER['HTTP_USER_AGENT'] . session_id());
        if (!isset($_SESSION['session_hash']) || $_SESSION['session_hash'] !== $expected_hash) {
            // Session may be hijacked, destroy it
            session_destroy();
            session_start();
        }
    }
}

// Check if user is logged in with session validation
function isLoggedIn() {
    if (!isset($_SESSION['user_id'])) {
        return false;
    }
    
    // Check session timeout (1 hour of inactivity)
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > 3600) {
        logoutUser();
        return false;
    }
    
    // Update last activity
    $_SESSION['last_activity'] = time();
    
    // Validate session against database
    try {
        $pdo = getDBConnection();
        if (!$pdo) {
            error_log('Session validation error: Unable to get database connection');
            // Return true to avoid logging out users due to temporary DB issues
            return true;
        }
        
        $stmt = $pdo->prepare("SELECT user_id FROM user_sessions WHERE id = ? AND user_id = ? AND expires_at > NOW() AND is_active = 1");
        $stmt->execute([session_id(), $_SESSION['user_id']]);
        
        if (!$stmt->fetch()) {
            // Session not found: attempt self-healing upsert (handles recent ID regeneration)
            try {
                $expires_at = date('Y-m-d H:i:s', time() + 3600); // 1 hour
                $upsert = $pdo->prepare("INSERT INTO user_sessions (id, user_id, ip_address, user_agent, expires_at) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE last_activity = CURRENT_TIMESTAMP, expires_at = ?");
                $upsert->execute([
                    session_id(),
                    $_SESSION['user_id'],
                    $_SESSION['ip_address'] ?? ($_SERVER['REMOTE_ADDR'] ?? 'unknown'),
                    $_SESSION['user_agent'] ?? ($_SERVER['HTTP_USER_AGENT'] ?? 'unknown'),
                    $expires_at,
                    $expires_at
                ]);
                // Proceed as logged-in after upsert
            } catch (Throwable $healEx) {
                error_log('Session self-heal failed: ' . $healEx->getMessage());
                logoutUser();
                return false;
            }
        }
        
        // Update last activity in database
        $stmt = $pdo->prepare("UPDATE user_sessions SET last_activity = CURRENT_TIMESTAMP WHERE id = ?");
        $stmt->execute([session_id()]);
        
    } catch (PDOException $e) {
        error_log('Session validation database error: ' . $e->getMessage());
        // Return true to avoid logging out users due to temporary DB issues
        return true;
    } catch (Exception $e) {
        error_log('Session validation error: ' . $e->getMessage());
        // Return true to avoid logging out users due to temporary issues
        return true;
    }
    
    return true;
}

// Check if user is admin
function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

// Require login
function requireLogin() {
    if (!isLoggedIn()) {
        // Check if we're in a subdirectory and adjust path accordingly
        $loginPath = (strpos($_SERVER['REQUEST_URI'], '/user/') !== false || 
                     strpos($_SERVER['REQUEST_URI'], '/admin/') !== false) ? 
                     '../login.php' : 'login.php';
        header('Location: ' . $loginPath);
        exit();
    }
}

// Require admin access
function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: ../index.php');
        exit();
    }
}

// Get current user data
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    try {
        $pdo = getDBConnection();
        if (!$pdo) {
            error_log('getCurrentUser error: Unable to get database connection');
            return null;
        }
        
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log('getCurrentUser database error: ' . $e->getMessage());
        return null;
    } catch (Exception $e) {
        error_log('getCurrentUser error: ' . $e->getMessage());
        return null;
    }
}

// Login user with enhanced security
function loginUser($user) {
    // Regenerate session ID to prevent session fixation
    session_regenerate_id(true);
    
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_role'] = $user['role'];
    
    // Construct full name from separate fields
    $fullName = trim($user['first_name']);
    if (!empty($user['middle_name'])) {
        $fullName .= ' ' . trim($user['middle_name']);
    }
    $fullName .= ' ' . trim($user['last_name']);
    if (!empty($user['suffix'])) {
        $fullName .= ' ' . trim($user['suffix']);
    }
    
    $_SESSION['user_name'] = $fullName;
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['login_time'] = time();
    $_SESSION['last_activity'] = time();
    $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
    
    // Create session integrity hash
    $_SESSION['session_hash'] = hash('sha256', $user['id'] . $_SERVER['HTTP_USER_AGENT'] . session_id());
    
    // Log successful login
    SecurityLogger::log('user_login', [
        'user_id' => $user['id'],
        'ip_address' => $_SESSION['ip_address'],
        'user_agent' => $_SESSION['user_agent']
    ]);
    
    // Store session in database for better tracking
    try {
        $pdo = getDBConnection();
        if (!$pdo) {
            error_log('loginUser error: Unable to get database connection for session storage');
        } else {
            $stmt = $pdo->prepare("INSERT INTO user_sessions (id, user_id, ip_address, user_agent, expires_at) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE last_activity = CURRENT_TIMESTAMP, expires_at = ?");
            $expires_at = date('Y-m-d H:i:s', time() + 3600); // 1 hour
            $stmt->execute([session_id(), $user['id'], $_SESSION['ip_address'], $_SESSION['user_agent'], $expires_at, $expires_at]);
        }
    } catch (PDOException $e) {
        // Log error but don't fail login
        error_log('Failed to store session in database (PDO): ' . $e->getMessage());
    } catch (Exception $e) {
        // Log error but don't fail login
        error_log('Failed to store session in database: ' . $e->getMessage());
    }
}

// Logout user with enhanced cleanup
function logoutUser() {
    if (isset($_SESSION['user_id'])) {
        // Log logout event
        SecurityLogger::log('user_logout', [
            'user_id' => $_SESSION['user_id'],
            'session_duration' => isset($_SESSION['login_time']) ? (time() - $_SESSION['login_time']) : 0
        ]);
        
        // Remove session from database
    try {
        $pdo = getDBConnection();
        if (!$pdo) {
            error_log('logoutUser error: Unable to get database connection for session cleanup');
        } else {
            $stmt = $pdo->prepare("DELETE FROM user_sessions WHERE id = ?");
            $stmt->execute([session_id()]);
        }
    } catch (PDOException $e) {
        error_log('Failed to remove session from database (PDO): ' . $e->getMessage());
    } catch (Exception $e) {
        error_log('Failed to remove session from database: ' . $e->getMessage());
    }
    }
    
    // Clear session data
    $_SESSION = [];
    
    // Delete session cookie
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
    
    // Destroy session
    session_destroy();
    header('Location: index.php');
    exit();
}

// Redirect based on user role
function redirectByRole() {
    if (isLoggedIn()) {
        if (isAdmin()) {
            header('Location: admin/dashboard.php');
        } else {
            header('Location: user/dashboard.php');
        }
        exit();
    }
}
?>
