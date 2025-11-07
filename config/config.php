<?php
/**
 * Configuration File for Online Voting System
 * Centralized configuration management for better maintainability
 */

// Prevent direct access
if (!defined('OVS_INIT')) {
    define('OVS_INIT', true);
}

class Config {
    private static $config = [];
    private static $loaded = false;
    
    /**
     * Load configuration settings
     */
    public static function load() {
        if (self::$loaded) {
            return;
        }
        
        // Database Configuration
        self::$config['database'] = [
            'host' => $_ENV['DB_HOST'] ?? 'localhost',
            'dbname' => $_ENV['DB_NAME'] ?? 'online_voting_system',
            'username' => $_ENV['DB_USER'] ?? 'root',
            'password' => $_ENV['DB_PASS'] ?? '',
            'charset' => 'utf8mb4',
            'options' => [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4'
            ]
        ];
        
        // Application Configuration
        self::$config['app'] = [
            'name' => 'Online Voting System',
            'version' => '2.0.0',
            'environment' => $_ENV['APP_ENV'] ?? 'production', // development, testing, production
            'debug' => filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'timezone' => $_ENV['APP_TIMEZONE'] ?? 'UTC',
            'url' => $_ENV['APP_URL'] ?? 'http://localhost/OVS',
            'maintenance_mode' => filter_var($_ENV['MAINTENANCE_MODE'] ?? false, FILTER_VALIDATE_BOOLEAN)
        ];
        
        // Security Configuration
        self::$config['security'] = [
            'csrf_token_name' => 'csrf_token',
            'csrf_token_lifetime' => 3600, // 1 hour
            'session_lifetime' => 7200, // 2 hours
            'session_name' => 'OVS_SESSION',
            'password_min_length' => 8,
            'password_require_uppercase' => true,
            'password_require_lowercase' => true,
            'password_require_numbers' => true,
            'password_require_symbols' => true,
            'max_login_attempts' => 5,
            'lockout_duration' => 900, // 15 minutes
            'rate_limit_window' => 300, // 5 minutes
            'rate_limit_max_requests' => 10,
            'secure_cookies' => $_ENV['SECURE_COOKIES'] ?? true,
            'encryption_key' => $_ENV['ENCRYPTION_KEY'] ?? 'your-secret-key-here'
        ];
        
        // File Upload Configuration
        self::$config['upload'] = [
            'max_file_size' => 2097152, // 2MB
            'allowed_image_types' => ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],
            'allowed_extensions' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
            'upload_path' => __DIR__ . '/../uploads/',
            'candidate_photos_path' => 'candidates/',
            'user_avatars_path' => 'avatars/',
            'image_quality' => 85,
            'max_image_width' => 800,
            'max_image_height' => 800
        ];
        
        // Cache Configuration
        self::$config['cache'] = [
            'enabled' => filter_var($_ENV['CACHE_ENABLED'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'default_ttl' => 300, // 5 minutes
            'path' => __DIR__ . '/../cache/',
            'cleanup_probability' => 0.1, // 10% chance to run cleanup
            'max_cache_size' => 104857600 // 100MB
        ];
        
        // Email Configuration
        self::$config['email'] = [
            'enabled' => filter_var($_ENV['EMAIL_ENABLED'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'smtp_host' => $_ENV['SMTP_HOST'] ?? 'localhost',
            'smtp_port' => $_ENV['SMTP_PORT'] ?? 587,
            'smtp_username' => $_ENV['SMTP_USERNAME'] ?? '',
            'smtp_password' => $_ENV['SMTP_PASSWORD'] ?? '',
            'smtp_encryption' => $_ENV['SMTP_ENCRYPTION'] ?? 'tls',
            'from_email' => $_ENV['FROM_EMAIL'] ?? 'noreply@votingsystem.com',
            'from_name' => $_ENV['FROM_NAME'] ?? 'Online Voting System'
        ];
        
        // Logging Configuration
        self::$config['logging'] = [
            'enabled' => true,
            'level' => $_ENV['LOG_LEVEL'] ?? 'INFO', // DEBUG, INFO, WARNING, ERROR, CRITICAL
            'path' => __DIR__ . '/../logs/',
            'max_file_size' => 10485760, // 10MB
            'max_files' => 10,
            'log_queries' => filter_var($_ENV['LOG_QUERIES'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'log_security_events' => true
        ];
        
        // Performance Configuration
        self::$config['performance'] = [
            'enable_compression' => true,
            'enable_caching' => true,
            'slow_query_threshold' => 1.0, // seconds
            'memory_limit' => '256M',
            'max_execution_time' => 30,
            'enable_opcache' => true
        ];
        
        // Election Configuration
        self::$config['election'] = [
            'max_candidates_per_position' => 10,
            'max_positions_per_election' => 20,
            'allow_multiple_votes_per_position' => false,
            'require_passkey' => true,
            'passkey_min_length' => 6,
            'auto_close_elections' => true,
            'results_visible_after_voting' => false
        ];
        
        // UI Configuration
        self::$config['ui'] = [
            'theme' => $_ENV['UI_THEME'] ?? 'default',
            'items_per_page' => 10,
            'show_vote_counts' => false,
            'show_percentages' => true,
            'enable_dark_mode' => true,
            'default_language' => 'en'
        ];
        
        // API Configuration
        self::$config['api'] = [
            'enabled' => filter_var($_ENV['API_ENABLED'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'rate_limit' => 100, // requests per hour
            'require_authentication' => true,
            'version' => 'v1'
        ];
        
        // Set timezone
        date_default_timezone_set(self::$config['app']['timezone']);
        
        // Set error reporting based on environment
        if (self::$config['app']['environment'] === 'development') {
            error_reporting(E_ALL);
            ini_set('display_errors', 1);
        } else {
            error_reporting(E_ERROR | E_WARNING | E_PARSE);
            ini_set('display_errors', 0);
        }
        
        // Set memory limit
        ini_set('memory_limit', self::$config['performance']['memory_limit']);
        
        // Set execution time limit
        set_time_limit(self::$config['performance']['max_execution_time']);
        
        self::$loaded = true;
    }
    
    /**
     * Get configuration value
     */
    public static function get($key, $default = null) {
        self::load();
        
        $keys = explode('.', $key);
        $value = self::$config;
        
        foreach ($keys as $k) {
            if (!isset($value[$k])) {
                return $default;
            }
            $value = $value[$k];
        }
        
        return $value;
    }
    
    /**
     * Set configuration value
     */
    public static function set($key, $value) {
        self::load();
        
        $keys = explode('.', $key);
        $config = &self::$config;
        
        foreach ($keys as $k) {
            if (!isset($config[$k])) {
                $config[$k] = [];
            }
            $config = &$config[$k];
        }
        
        $config = $value;
    }
    
    /**
     * Check if configuration key exists
     */
    public static function has($key) {
        self::load();
        
        $keys = explode('.', $key);
        $value = self::$config;
        
        foreach ($keys as $k) {
            if (!isset($value[$k])) {
                return false;
            }
            $value = $value[$k];
        }
        
        return true;
    }
    
    /**
     * Get all configuration
     */
    public static function all() {
        self::load();
        return self::$config;
    }
    
    /**
     * Check if application is in maintenance mode
     */
    public static function isMaintenanceMode() {
        return self::get('app.maintenance_mode', false);
    }
    
    /**
     * Check if application is in debug mode
     */
    public static function isDebugMode() {
        return self::get('app.debug', false);
    }
    
    /**
     * Get database DSN
     */
    public static function getDatabaseDSN() {
        $config = self::get('database');
        return "mysql:host={$config['host']};dbname={$config['dbname']};charset={$config['charset']}";
    }
    
    /**
     * Get upload path for specific type
     */
    public static function getUploadPath($type = '') {
        $basePath = self::get('upload.upload_path');
        
        switch ($type) {
            case 'candidates':
                return $basePath . self::get('upload.candidate_photos_path');
            case 'avatars':
                return $basePath . self::get('upload.user_avatars_path');
            default:
                return $basePath;
        }
    }
    
    /**
     * Validate configuration
     */
    public static function validate() {
        $errors = [];
        
        // Check required directories
        $directories = [
            self::get('cache.path'),
            self::get('logging.path'),
            self::get('upload.upload_path')
        ];
        
        foreach ($directories as $dir) {
            if (!is_dir($dir)) {
                if (!mkdir($dir, 0755, true)) {
                    $errors[] = "Cannot create directory: {$dir}";
                }
            } elseif (!is_writable($dir)) {
                $errors[] = "Directory not writable: {$dir}";
            }
        }
        
        // Check database connection
        try {
            $dsn = self::getDatabaseDSN();
            $pdo = new PDO($dsn, self::get('database.username'), self::get('database.password'));
        } catch (PDOException $e) {
            $errors[] = "Database connection failed: " . $e->getMessage();
        }
        
        // Check encryption key
        if (self::get('security.encryption_key') === 'your-secret-key-here') {
            $errors[] = "Please set a secure encryption key in the configuration";
        }
        
        return $errors;
    }
}

// Load configuration
Config::load();

// Define constants for backward compatibility
define('DB_HOST', Config::get('database.host'));
define('DB_NAME', Config::get('database.dbname'));
define('DB_USER', Config::get('database.username'));
define('DB_PASS', Config::get('database.password'));
define('APP_NAME', Config::get('app.name'));
define('APP_VERSION', Config::get('app.version'));
define('UPLOAD_PATH', Config::get('upload.upload_path'));