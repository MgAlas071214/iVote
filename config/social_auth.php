<?php
// Social Media Authentication Configuration

// Social Media Provider Configuration
// IMPORTANT: Replace these placeholder values with your actual OAuth credentials
// To get these credentials:
// 1. Google: Visit https://console.developers.google.com/
// 2. Facebook: Visit https://developers.facebook.com/
// 3. GitHub: Visit https://github.com/settings/developers

// Google OAuth Configuration
define('GOOGLE_CLIENT_ID', '');
define('GOOGLE_CLIENT_SECRET', '');

// Facebook OAuth Configuration  
define('FACEBOOK_APP_ID', '');
define('FACEBOOK_APP_SECRET', '');

// Redirect URIs
define('GOOGLE_REDIRECT_URI', 'http://localhost/OVS/auth/google_callback.php');
define('FACEBOOK_REDIRECT_URI', 'http://localhost/OVS/auth/facebook_callback.php');

/**
 * Check if OAuth credentials are configured
 */
function isGoogleConfigured() {
    return !empty(GOOGLE_CLIENT_ID) && !empty(GOOGLE_CLIENT_SECRET);
}

function isFacebookConfigured() {
    return !empty(FACEBOOK_APP_ID) && !empty(FACEBOOK_APP_SECRET);
}



/**
 * Generate OAuth URLs for different providers
 */
function getGoogleAuthURL() {
    if (!isGoogleConfigured()) {
        throw new Exception('Google OAuth is not configured. Please set GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET.');
    }
    
    $params = [
        'client_id' => GOOGLE_CLIENT_ID,
        'redirect_uri' => GOOGLE_REDIRECT_URI,
        'scope' => 'openid email profile',
        'response_type' => 'code',
        'state' => generateState()
    ];
    
    return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
}

function getFacebookAuthURL() {
    if (!isFacebookConfigured()) {
        throw new Exception('Facebook OAuth is not configured. Please set FACEBOOK_APP_ID and FACEBOOK_APP_SECRET.');
    }
    
    $params = [
        'client_id' => FACEBOOK_APP_ID,
        'redirect_uri' => FACEBOOK_REDIRECT_URI,
        'scope' => 'email,public_profile',
        'response_type' => 'code',
        'state' => generateState()
    ];
    
    return 'https://www.facebook.com/v18.0/dialog/oauth?' . http_build_query($params);
}



/**
 * Generate and store state parameter for CSRF protection
 */
function generateState() {
    $state = bin2hex(random_bytes(16));
    $_SESSION['oauth_state'] = $state;
    return $state;
}

/**
 * Verify state parameter
 */
function verifyState($state) {
    return isset($_SESSION['oauth_state']) && $_SESSION['oauth_state'] === $state;
}

/**
 * Create or update user from social media data
 */
function createOrUpdateSocialUser($provider, $socialData) {
    require_once __DIR__ . '/database.php';
    require_once __DIR__ . '/../includes/session.php';
    
    $pdo = getDBConnection();
    
    // Check if user exists with this provider and provider_id
    $stmt = $pdo->prepare("SELECT * FROM users WHERE provider = ? AND provider_id = ?");
    $stmt->execute([$provider, $socialData['id']]);
    $user = $stmt->fetch();
    
    if ($user) {
        // Update existing user
        $stmt = $pdo->prepare("
            UPDATE users SET 
                first_name = ?, 
                last_name = ?, 
                email = ?, 
                avatar = ?
            WHERE provider = ? AND provider_id = ?
        ");
        $stmt->execute([
            $socialData['first_name'],
            $socialData['last_name'],
            $socialData['email'],
            $socialData['avatar'],
            $provider,
            $socialData['id']
        ]);
        
        return $user;
    } else {
        // Check if email already exists with different provider
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$socialData['email']]);
        $existingUser = $stmt->fetch();
        
        if ($existingUser) {
            // Link social account to existing user
            $stmt = $pdo->prepare("
                UPDATE users SET 
                    provider = ?, 
                    provider_id = ?, 
                    avatar = ?
                WHERE email = ?
            ");
            $stmt->execute([
                $provider,
                $socialData['id'],
                $socialData['avatar'],
                $socialData['email']
            ]);
            
            return $existingUser;
        } else {
            // Create new user - social users don't need all fields initially
            $stmt = $pdo->prepare("
                INSERT INTO users (
                    first_name, last_name, email, provider, provider_id, avatar, role
                ) VALUES (?, ?, ?, ?, ?, ?, 'user')
            ");
            $stmt->execute([
                $socialData['first_name'],
                $socialData['last_name'],
                $socialData['email'],
                $provider,
                $socialData['id'],
                $socialData['avatar']
            ]);
            
            // Get the newly created user
            $userId = $pdo->lastInsertId();
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            return $stmt->fetch();
        }
    }
}

/**
 * Generate QR code URL for social authentication
 */
function generateQRCodeURL($authURL) {
    // Using QR Server API for generating QR codes
    $qrParams = [
        'size' => '200x200',
        'data' => $authURL
    ];
    
    return 'https://api.qrserver.com/v1/create-qr-code/?' . http_build_query($qrParams);
}

/**
 * Check if user needs to complete profile
 */
function needsProfileCompletion($user) {
    return empty($user['id_number']) || empty($user['college']) || empty($user['year_section']);
}
?>