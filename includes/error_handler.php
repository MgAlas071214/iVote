<?php
/**
 * Enhanced Error Handler for Online Voting System
 * Provides consistent error handling, logging, and user-friendly error messages
 */

require_once __DIR__ . '/security.php';

class ErrorHandler {
    private static $errorMessages = [
        // Authentication errors
        'AUTH_INVALID_CREDENTIALS' => [
            'message' => 'Invalid email or password. Please try again.',
            'suggestion' => 'Double-check your credentials or use the "Forgot Password" link if needed.',
            'type' => 'warning',
            'icon' => 'fas fa-exclamation-triangle'
        ],
        'AUTH_ACCOUNT_LOCKED' => [
            'message' => 'Your account has been temporarily locked due to multiple failed login attempts.',
            'suggestion' => 'Please wait 15 minutes before trying again, or contact support for immediate assistance.',
            'type' => 'error',
            'icon' => 'fas fa-lock'
        ],
        'AUTH_SESSION_EXPIRED' => [
            'message' => 'Your session has expired. Please log in again.',
            'suggestion' => 'For security reasons, sessions expire after inactivity. Please log in to continue.',
            'type' => 'info',
            'icon' => 'fas fa-clock'
        ],
        'AUTH_INSUFFICIENT_PRIVILEGES' => [
            'message' => 'You do not have permission to access this resource.',
            'suggestion' => 'Contact your administrator if you believe you should have access to this feature.',
            'type' => 'error',
            'icon' => 'fas fa-ban'
        ],
        
        // Validation errors
        'VALIDATION_REQUIRED_FIELD' => [
            'message' => 'Please fill in all required fields.',
            'suggestion' => 'Required fields are marked with an asterisk (*). Please complete all mandatory information.',
            'type' => 'warning',
            'icon' => 'fas fa-asterisk'
        ],
        'VALIDATION_INVALID_EMAIL' => [
            'message' => 'Please enter a valid email address.',
            'suggestion' => 'Email should be in format: username@domain.com',
            'type' => 'warning',
            'icon' => 'fas fa-envelope'
        ],
        'VALIDATION_INVALID_PASSWORD' => [
            'message' => 'Password must be at least 8 characters long and contain at least one uppercase letter, one lowercase letter, and one number.',
            'suggestion' => 'Use a mix of uppercase letters, lowercase letters, and numbers for security.',
            'type' => 'warning',
            'icon' => 'fas fa-key'
        ],
        'VALIDATION_PASSWORD_MISMATCH' => [
            'message' => 'Passwords do not match.',
            'suggestion' => 'Please ensure both password fields contain exactly the same text.',
            'type' => 'warning',
            'icon' => 'fas fa-times-circle'
        ],
        'VALIDATION_INVALID_ID_NUMBER' => [
            'message' => 'Please enter a valid ID number.',
            'suggestion' => 'ID number should contain only numbers and be the correct length for your region.',
            'type' => 'warning',
            'icon' => 'fas fa-id-card'
        ],
        
        // Election errors
        'ELECTION_NOT_FOUND' => [
            'message' => 'The requested election could not be found.',
            'suggestion' => 'The election may have been removed or the link is incorrect. Check with your administrator.',
            'type' => 'error',
            'icon' => 'fas fa-search'
        ],
        'ELECTION_NOT_ACTIVE' => [
            'message' => 'This election is not currently active.',
            'suggestion' => 'Please check the election schedule and return during the voting period.',
            'type' => 'info',
            'icon' => 'fas fa-calendar-times'
        ],
        'ELECTION_ALREADY_VOTED' => [
            'message' => 'You have already voted in this election.',
            'suggestion' => 'Each voter can only vote once per election. You can view results when they become available.',
            'type' => 'info',
            'icon' => 'fas fa-check-circle'
        ],
        'ELECTION_INVALID_PASSKEY' => [
            'message' => 'Invalid election passkey. Please check and try again.',
            'suggestion' => 'Contact the election administrator for the correct passkey if you don\'t have it.',
            'type' => 'error',
            'icon' => 'fas fa-key'
        ],
        'ELECTION_VOTING_CLOSED' => [
            'message' => 'Voting for this election has ended.',
            'suggestion' => 'The voting period has concluded. Results may be available soon.',
            'type' => 'info',
            'icon' => 'fas fa-calendar-check'
        ],
        
        // File upload errors
        'UPLOAD_INVALID_TYPE' => [
            'message' => 'Invalid file type. Only JPEG, PNG, GIF, and WebP images are allowed.',
            'suggestion' => 'Please convert your image to one of the supported formats and try again.',
            'type' => 'warning',
            'icon' => 'fas fa-file-image'
        ],
        'UPLOAD_TOO_LARGE' => [
            'message' => 'File size exceeds the maximum allowed size.',
            'suggestion' => 'Please compress your image or choose a smaller file (max 5MB).',
            'type' => 'warning',
            'icon' => 'fas fa-weight-hanging'
        ],
        'UPLOAD_FAILED' => [
            'message' => 'File upload failed. Please try again.',
            'suggestion' => 'Check your internet connection and ensure the file isn\'t corrupted.',
            'type' => 'error',
            'icon' => 'fas fa-upload'
        ],
        'UPLOAD_MALICIOUS_CONTENT' => [
            'message' => 'File contains potentially harmful content and cannot be uploaded.',
            'suggestion' => 'Please use a different image file that doesn\'t contain embedded scripts or malicious code.',
            'type' => 'error',
            'icon' => 'fas fa-shield-alt'
        ],
        
        // Database errors
        'DB_CONNECTION_ERROR' => [
            'message' => 'Unable to connect to the database. Please try again later.',
            'suggestion' => 'We\'re experiencing technical difficulties. Please try again in a few minutes.',
            'type' => 'error',
            'icon' => 'fas fa-database'
        ],
        'DB_QUERY_ERROR' => [
            'message' => 'A database error occurred. Please try again.',
            'suggestion' => 'If this problem persists, please contact technical support.',
            'type' => 'error',
            'icon' => 'fas fa-exclamation-circle'
        ],
        'DB_DUPLICATE_ENTRY' => [
            'message' => 'This record already exists in the system.',
            'suggestion' => 'Please check if you\'ve already submitted this information or use different values.',
            'type' => 'warning',
            'icon' => 'fas fa-copy'
        ],
        
        // Security errors
        'SECURITY_CSRF_VIOLATION' => [
            'message' => 'Security token validation failed. Please refresh the page and try again.',
            'suggestion' => 'This happens when the page has been open too long. Refreshing should resolve the issue.',
            'type' => 'warning',
            'icon' => 'fas fa-shield-alt'
        ],
        'SECURITY_RATE_LIMIT' => [
            'message' => 'Too many requests. Please wait before trying again.',
            'suggestion' => 'You\'ve made too many requests in a short time. Please wait a moment before continuing.',
            'type' => 'warning',
            'icon' => 'fas fa-hourglass-half'
        ],
        'SECURITY_SUSPICIOUS_ACTIVITY' => [
            'message' => 'Suspicious activity detected. Your request has been blocked.',
            'suggestion' => 'If you believe this is an error, please contact support with details of what you were trying to do.',
            'type' => 'error',
            'icon' => 'fas fa-exclamation-triangle'
        ],
        
        // General errors
        'GENERAL_UNKNOWN_ERROR' => [
            'message' => 'An unexpected error occurred. Please try again.',
            'suggestion' => 'If this problem continues, please contact support and describe what you were doing when the error occurred.',
            'type' => 'error',
            'icon' => 'fas fa-question-circle'
        ],
        'GENERAL_MAINTENANCE' => [
            'message' => 'The system is currently under maintenance. Please try again later.',
            'suggestion' => 'We\'re performing scheduled maintenance to improve your experience. Please check back soon.',
            'type' => 'info',
            'icon' => 'fas fa-tools'
        ],
        'GENERAL_FEATURE_DISABLED' => [
            'message' => 'This feature is currently disabled.',
            'suggestion' => 'This feature may be temporarily unavailable. Contact your administrator for more information.',
            'type' => 'info',
            'icon' => 'fas fa-toggle-off'
        ]
    ];
    
    private static $logLevels = [
        'DEBUG' => 1,
        'INFO' => 2,
        'WARNING' => 3,
        'ERROR' => 4,
        'CRITICAL' => 5
    ];
    
    /**
     * Handle application errors with consistent logging and user messaging
     */
    public static function handleError($errorCode, $context = [], $logLevel = 'ERROR') {
        $errorData = self::$errorMessages[$errorCode] ?? self::$errorMessages['GENERAL_UNKNOWN_ERROR'];
        
        // Handle both old string format and new array format for backward compatibility
        if (is_string($errorData)) {
            $errorMessage = $errorData;
            $errorType = 'error';
            $errorSuggestion = '';
            $errorIcon = 'fas fa-exclamation-circle';
        } else {
            $errorMessage = $errorData['message'];
            $errorType = $errorData['type'] ?? 'error';
            $errorSuggestion = $errorData['suggestion'] ?? '';
            $errorIcon = $errorData['icon'] ?? 'fas fa-exclamation-circle';
        }
        
        // Log the error
        self::logError($errorCode, $errorMessage, $context, $logLevel);
        
        return [
            'success' => false,
            'error_code' => $errorCode,
            'message' => $errorMessage,
            'suggestion' => $errorSuggestion,
            'type' => $errorType,
            'icon' => $errorIcon,
            'context' => $context
        ];
    }
    
    /**
     * Handle database errors specifically
     */
    public static function handleDatabaseError($exception, $context = []) {
        $errorCode = 'DB_QUERY_ERROR';
        
        // Check for specific database error types
        if (strpos($exception->getMessage(), 'Duplicate entry') !== false) {
            $errorCode = 'DB_DUPLICATE_ENTRY';
        } elseif (strpos($exception->getMessage(), 'Connection') !== false) {
            $errorCode = 'DB_CONNECTION_ERROR';
        }
        
        $context['db_error'] = $exception->getMessage();
        $context['db_code'] = $exception->getCode();
        
        return self::handleError($errorCode, $context, 'ERROR');
    }
    
    /**
     * Handle validation errors
     */
    public static function handleValidationError($field, $value, $rule) {
        $errorCode = 'VALIDATION_REQUIRED_FIELD';
        
        switch ($rule) {
            case 'email':
                $errorCode = 'VALIDATION_INVALID_EMAIL';
                break;
            case 'password':
                $errorCode = 'VALIDATION_INVALID_PASSWORD';
                break;
            case 'password_match':
                $errorCode = 'VALIDATION_PASSWORD_MISMATCH';
                break;
            case 'id_number':
                $errorCode = 'VALIDATION_INVALID_ID_NUMBER';
                break;
        }
        
        return self::handleError($errorCode, [
            'field' => $field,
            'value' => is_string($value) ? substr($value, 0, 50) : $value, // Truncate long values
            'rule' => $rule
        ], 'WARNING');
    }
    
    /**
     * Handle security violations
     */
    public static function handleSecurityViolation($violationType, $context = []) {
        $errorCode = 'SECURITY_SUSPICIOUS_ACTIVITY';
        
        switch ($violationType) {
            case 'csrf':
                $errorCode = 'SECURITY_CSRF_VIOLATION';
                break;
            case 'rate_limit':
                $errorCode = 'SECURITY_RATE_LIMIT';
                break;
        }
        
        // Log security violations with high priority
        SecurityLogger::log($violationType . '_violation', $context);
        
        return self::handleError($errorCode, $context, 'CRITICAL');
    }
    
    /**
     * Create success response
     */
    public static function success($message, $data = [], $suggestion = '') {
        return [
            'success' => true,
            'message' => $message,
            'suggestion' => $suggestion,
            'type' => 'success',
            'icon' => 'fas fa-check-circle',
            'data' => $data
        ];
    }
    
    /**
     * Create info response
     */
    public static function info($message, $suggestion = '', $data = []) {
        return [
            'success' => true,
            'message' => $message,
            'suggestion' => $suggestion,
            'type' => 'info',
            'icon' => 'fas fa-info-circle',
            'data' => $data
        ];
    }
    
    /**
     * Create warning response
     */
    public static function warning($message, $suggestion = '', $data = []) {
        return [
            'success' => false,
            'message' => $message,
            'suggestion' => $suggestion,
            'type' => 'warning',
            'icon' => 'fas fa-exclamation-triangle',
            'data' => $data
        ];
    }
    
    /**
     * Log errors to file and security logger
     */
    private static function logError($errorCode, $message, $context, $level) {
        $logEntry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'level' => $level,
            'error_code' => $errorCode,
            'message' => $message,
            'context' => $context,
            'user_id' => $_SESSION['user_id'] ?? null,
            'ip_address' => self::getRealIpAddr(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            'request_uri' => $_SERVER['REQUEST_URI'] ?? 'unknown',
            'request_method' => $_SERVER['REQUEST_METHOD'] ?? 'unknown'
        ];
        
        // Write to daily error log file
        $logDir = __DIR__ . '/../logs/';
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        
        $logFile = $logDir . 'error_' . date('Y-m-d') . '.log';
        file_put_contents($logFile, json_encode($logEntry, JSON_UNESCAPED_SLASHES) . "\n", FILE_APPEND | LOCK_EX);
        
        // Log critical errors to separate file
        if (in_array($level, ['ERROR', 'CRITICAL'])) {
            $criticalFile = $logDir . 'critical_' . date('Y-m-d') . '.log';
            file_put_contents($criticalFile, json_encode($logEntry, JSON_UNESCAPED_SLASHES) . "\n", FILE_APPEND | LOCK_EX);
            
            SecurityLogger::log('application_error', $logEntry);
        }
        
        // Rotate logs if they get too large (> 10MB)
        self::rotateLogs($logFile);
    }
    
    /**
     * Display error message in HTML format
     */
    public static function displayError($error, $showDetails = false) {
        // Determine alert class based on error type
        $alertClass = 'alert-danger';
        $icon = $error['icon'] ?? 'fas fa-exclamation-triangle';
        
        if ($error['success'] ?? false) {
            $alertClass = 'alert-success';
            $icon = 'fas fa-check-circle';
        } else {
            $errorType = $error['type'] ?? 'error';
            switch ($errorType) {
                case 'warning':
                    $alertClass = 'alert-warning';
                    break;
                case 'info':
                    $alertClass = 'alert-info';
                    break;
                case 'success':
                    $alertClass = 'alert-success';
                    break;
                default:
                    $alertClass = 'alert-danger';
            }
        }
        
        $html = '<div class="alert ' . $alertClass . ' alert-dismissible fade show" role="alert">';
        $html .= '<div class="d-flex align-items-start">';
        $html .= '<i class="' . $icon . ' me-3 mt-1 flex-shrink-0"></i>';
        $html .= '<div class="flex-grow-1">';
        $html .= '<div class="fw-bold mb-1">' . htmlspecialchars($error['message']) . '</div>';
        
        // Add suggestion if available
        if (!empty($error['suggestion'])) {
            $html .= '<div class="small text-muted">' . htmlspecialchars($error['suggestion']) . '</div>';
        }
        
        // Add error details if requested
        if ($showDetails && !empty($error['error_code'])) {
            $html .= '<div class="mt-2 pt-2 border-top">';
            $html .= '<small class="text-muted">Error Code: ' . htmlspecialchars($error['error_code']) . '</small>';
            if (!empty($error['context']) && is_array($error['context'])) {
                $html .= '<br><small class="text-muted">Additional Info: ' . htmlspecialchars(json_encode($error['context'], JSON_UNESCAPED_SLASHES)) . '</small>';
            }
            $html .= '</div>';
        }
        
        $html .= '</div>';
        $html .= '<button type="button" class="btn-close flex-shrink-0" data-bs-dismiss="alert" aria-label="Close"></button>';
        $html .= '</div>';
        $html .= '</div>';
        
        return $html;
    }
    
    /**
     * Set up global error and exception handlers
     */
    public static function setupGlobalHandlers() {
        // Set error handler
        set_error_handler([self::class, 'handlePhpError']);
        
        // Set exception handler
        set_exception_handler([self::class, 'handlePhpException']);
        
        // Set shutdown handler for fatal errors
        register_shutdown_function([self::class, 'handleFatalError']);
    }
    
    /**
     * Handle PHP errors
     */
    public static function handlePhpError($severity, $message, $file, $line) {
        if (!(error_reporting() & $severity)) {
            return false;
        }
        
        $context = [
            'severity' => $severity,
            'severity_name' => self::getErrorLevelName($severity),
            'file' => $file,
            'line' => $line,
            'php_error' => $message,
            'memory_usage' => memory_get_usage(true),
            'peak_memory' => memory_get_peak_usage(true),
            'stack_trace' => debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS)
        ];
        
        self::logError('PHP_ERROR', $message, $context, 'ERROR');
        
        // For fatal errors, show user-friendly error page
        if (in_array($severity, [E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR])) {
            self::showErrorPage('A system error occurred. Please try again later.');
        }
        
        return true;
    }
    
    /**
     * Handle uncaught exceptions
     */
    public static function handlePhpException($exception) {
        $context = [
            'exception_class' => get_class($exception),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'code' => $exception->getCode(),
            'trace' => $exception->getTraceAsString(),
            'post_data' => self::sanitizePostData($_POST ?? []),
            'session_id' => session_id(),
            'memory_usage' => memory_get_usage(true),
            'peak_memory' => memory_get_peak_usage(true)
        ];
        
        self::logError('PHP_EXCEPTION', $exception->getMessage(), $context, 'CRITICAL');
        
        // Determine error message based on exception type
        $userMessage = self::getUserFriendlyMessage($exception);
        
        // Display user-friendly error page
        if (!headers_sent()) {
            http_response_code(500);
            include __DIR__ . '/../error_pages/500.php';
        }
    }
    
    /**
     * Handle fatal errors
     */
    public static function handleFatalError() {
        $error = error_get_last();
        
        if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
            $context = [
                'type' => $error['type'],
                'file' => $error['file'],
                'line' => $error['line']
            ];
            
            self::logError('PHP_FATAL_ERROR', $error['message'], $context, 'CRITICAL');
        }
    }
    
    /**
     * Get user-friendly error message
     */
    public static function getErrorMessage($errorCode) {
        $errorData = self::$errorMessages[$errorCode] ?? self::$errorMessages['GENERAL_UNKNOWN_ERROR'];
        
        // Handle both old string format and new array format for backward compatibility
        if (is_string($errorData)) {
            return $errorData;
        } else {
            return $errorData['message'] ?? 'An error occurred.';
        }
    }
    
    /**
     * Check if error code exists
     */
    public static function hasErrorCode($errorCode) {
        return isset(self::$errorMessages[$errorCode]);
    }
    
    /**
     * Get error level name from error number
     */
    private static function getErrorLevelName($errno) {
        $errorLevels = [
            E_ERROR => 'E_ERROR',
            E_WARNING => 'E_WARNING',
            E_PARSE => 'E_PARSE',
            E_NOTICE => 'E_NOTICE',
            E_CORE_ERROR => 'E_CORE_ERROR',
            E_CORE_WARNING => 'E_CORE_WARNING',
            E_COMPILE_ERROR => 'E_COMPILE_ERROR',
            E_COMPILE_WARNING => 'E_COMPILE_WARNING',
            E_USER_ERROR => 'E_USER_ERROR',
            E_USER_WARNING => 'E_USER_WARNING',
            E_USER_NOTICE => 'E_USER_NOTICE',
            E_STRICT => 'E_STRICT',
            E_RECOVERABLE_ERROR => 'E_RECOVERABLE_ERROR',
            E_DEPRECATED => 'E_DEPRECATED',
            E_USER_DEPRECATED => 'E_USER_DEPRECATED'
        ];
        
        return $errorLevels[$errno] ?? 'UNKNOWN';
    }
    
    /**
     * Get real IP address
     */
    private static function getRealIpAddr() {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            return $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            return $_SERVER['HTTP_X_FORWARDED_FOR'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED'])) {
            return $_SERVER['HTTP_X_FORWARDED'];
        } elseif (!empty($_SERVER['HTTP_FORWARDED_FOR'])) {
            return $_SERVER['HTTP_FORWARDED_FOR'];
        } elseif (!empty($_SERVER['HTTP_FORWARDED'])) {
            return $_SERVER['HTTP_FORWARDED'];
        } elseif (!empty($_SERVER['REMOTE_ADDR'])) {
            return $_SERVER['REMOTE_ADDR'];
        }
        return 'unknown';
    }
    
    /**
     * Sanitize POST data for logging
     */
    private static function sanitizePostData($postData) {
        $sensitiveFields = ['password', 'confirm_password', 'current_password', 'new_password'];
        $sanitized = [];
        
        foreach ($postData as $key => $value) {
            if (in_array(strtolower($key), $sensitiveFields)) {
                $sanitized[$key] = '[REDACTED]';
            } else {
                $sanitized[$key] = is_string($value) ? substr($value, 0, 100) : $value;
            }
        }
        
        return $sanitized;
    }
    
    /**
     * Get user-friendly message based on exception type
     */
    private static function getUserFriendlyMessage($exception) {
        $className = get_class($exception);
        
        switch ($className) {
            case 'PDOException':
                return 'A database error occurred. Please try again later.';
            case 'InvalidArgumentException':
                return 'Invalid data provided. Please check your input and try again.';
            case 'RuntimeException':
                return 'A system error occurred. Please try again later.';
            default:
                return 'An unexpected error occurred. Please try again later.';
        }
    }
    
    /**
     * Show error page
     */
    private static function showErrorPage($message) {
        if (!headers_sent()) {
            http_response_code(500);
        }
        
        echo '<!DOCTYPE html><html><head><title>Error</title></head><body>';
        echo '<h1>System Error</h1>';
        echo '<p>' . htmlspecialchars($message) . '</p>';
        echo '</body></html>';
        exit;
    }
    
    /**
     * Rotate log files if they exceed size limit
     */
    private static function rotateLogs($logFile) {
        if (file_exists($logFile) && filesize($logFile) > 10 * 1024 * 1024) { // 10MB
            $rotatedFile = $logFile . '.' . date('His');
            rename($logFile, $rotatedFile);
        }
    }
}

// Initialize global error handlers
ErrorHandler::setupGlobalHandlers();