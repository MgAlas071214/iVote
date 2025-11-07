<?php
/**
 * Secure File Upload Handler for Online Voting System
 * Provides comprehensive security for file uploads including validation, sanitization, and protection
 */

require_once __DIR__ . '/security.php';

class SecureFileUpload {
    private static $allowedImageTypes = [
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/png' => ['png'],
        'image/gif' => ['gif'],
        'image/webp' => ['webp']
    ];
    
    private static $maxFileSize = 2097152; // 2MB
    private static $uploadBasePath = __DIR__ . '/../uploads/';
    
    /**
     * Validate and upload a file securely
     */
    public static function uploadImage($file, $uploadType = 'candidates') {
        $result = [
            'success' => false,
            'filename' => null,
            'error' => null
        ];
        
        try {
            // Basic validation
            if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
                throw new Exception('File upload error: ' . self::getUploadErrorMessage($file['error'] ?? UPLOAD_ERR_NO_FILE));
            }
            
            // Validate file size
            if ($file['size'] > self::$maxFileSize) {
                throw new Exception('File size exceeds maximum allowed size (2MB)');
            }
            
            // Validate file type using multiple methods
            $validationResult = self::validateFileType($file);
            if (!$validationResult['valid']) {
                throw new Exception($validationResult['error']);
            }
            
            // Scan for malicious content
            if (self::containsMaliciousContent($file['tmp_name'])) {
                SecurityLogger::log('malicious_file_upload_attempt', [
                    'filename' => $file['name'],
                    'size' => $file['size'],
                    'type' => $file['type']
                ]);
                throw new Exception('File contains potentially malicious content');
            }
            
            // Generate secure filename
            $extension = $validationResult['extension'];
            $filename = self::generateSecureFilename($extension);
            
            // Ensure upload directory exists and is secure
            $uploadDir = self::prepareUploadDirectory($uploadType);
            $uploadPath = $uploadDir . $filename;
            
            // Move uploaded file
            if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
                throw new Exception('Failed to move uploaded file');
            }
            
            // Set proper file permissions
            chmod($uploadPath, 0644);
            
            // Log successful upload
            SecurityLogger::log('file_uploaded', [
                'filename' => $filename,
                'original_name' => $file['name'],
                'size' => $file['size'],
                'type' => $uploadType
            ]);
            
            $result['success'] = true;
            $result['filename'] = $filename;
            
        } catch (Exception $e) {
            $result['error'] = $e->getMessage();
            SecurityLogger::log('file_upload_error', [
                'error' => $e->getMessage(),
                'filename' => $file['name'] ?? 'unknown'
            ]);
        }
        
        return $result;
    }
    
    /**
     * Validate file type using multiple security checks
     */
    private static function validateFileType($file) {
        $result = ['valid' => false, 'extension' => null, 'error' => null];
        
        // Check MIME type using finfo
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        if (!array_key_exists($mimeType, self::$allowedImageTypes)) {
            $result['error'] = 'Invalid file type. Only JPEG, PNG, GIF, and WebP images are allowed';
            return $result;
        }
        
        // Validate file extension
        $pathInfo = pathinfo($file['name']);
        $extension = strtolower($pathInfo['extension'] ?? '');
        
        if (!in_array($extension, self::$allowedImageTypes[$mimeType])) {
            $result['error'] = 'File extension does not match MIME type';
            return $result;
        }
        
        // Additional image validation
        $imageInfo = getimagesize($file['tmp_name']);
        if ($imageInfo === false) {
            $result['error'] = 'File is not a valid image';
            return $result;
        }
        
        // Check image dimensions (reasonable limits)
        if ($imageInfo[0] > 4000 || $imageInfo[1] > 4000) {
            $result['error'] = 'Image dimensions too large (max 4000x4000 pixels)';
            return $result;
        }
        
        if ($imageInfo[0] < 50 || $imageInfo[1] < 50) {
            $result['error'] = 'Image dimensions too small (min 50x50 pixels)';
            return $result;
        }
        
        $result['valid'] = true;
        $result['extension'] = $extension;
        return $result;
    }
    
    /**
     * Scan file for malicious content
     */
    private static function containsMaliciousContent($filePath) {
        $content = file_get_contents($filePath, false, null, 0, 8192); // Read first 8KB
        
        // Check for PHP tags
        if (strpos($content, '<?php') !== false || strpos($content, '<?=') !== false) {
            return true;
        }
        
        // Check for script tags
        if (stripos($content, '<script') !== false) {
            return true;
        }
        
        // Check for suspicious patterns
        $suspiciousPatterns = [
            '/eval\s*\(/i',
            '/exec\s*\(/i',
            '/system\s*\(/i',
            '/shell_exec\s*\(/i',
            '/passthru\s*\(/i',
            '/base64_decode\s*\(/i'
        ];
        
        foreach ($suspiciousPatterns as $pattern) {
            if (preg_match($pattern, $content)) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Generate a secure filename
     */
    private static function generateSecureFilename($extension) {
        // Use cryptographically secure random bytes
        $randomBytes = random_bytes(16);
        $filename = bin2hex($randomBytes) . '.' . $extension;
        return $filename;
    }
    
    /**
     * Prepare and secure upload directory
     */
    private static function prepareUploadDirectory($uploadType) {
        $allowedTypes = ['candidates', 'avatars'];
        if (!in_array($uploadType, $allowedTypes)) {
            throw new Exception('Invalid upload type');
        }
        
        $uploadDir = self::$uploadBasePath . $uploadType . '/';
        
        // Create directory if it doesn't exist
        if (!is_dir($uploadDir)) {
            if (!mkdir($uploadDir, 0755, true)) {
                throw new Exception('Failed to create upload directory');
            }
        }
        
        // Ensure .htaccess exists for security
        $htaccessPath = $uploadDir . '.htaccess';
        if (!file_exists($htaccessPath)) {
            self::createSecureHtaccess($htaccessPath);
        }
        
        return $uploadDir;
    }
    
    /**
     * Create secure .htaccess file for upload directory
     */
    private static function createSecureHtaccess($path) {
        $htaccessContent = "# Secure upload directory for Apache 2.4\n";
        $htaccessContent .= "<IfModule mod_autoindex.c>\n";
        $htaccessContent .= "    Options -Indexes\n";
        $htaccessContent .= "</IfModule>\n\n";
        $htaccessContent .= "# Deny access to executable/script files\n";
        $htaccessContent .= "<FilesMatch \"\\.(php|phps|pht|phtml|pl|py|jsp|asp|sh|cgi)$\">\n";
        $htaccessContent .= "    Require all denied\n";
        $htaccessContent .= "</FilesMatch>\n\n";
        $htaccessContent .= "# Deny access to HTML files in uploads\n";
        $htaccessContent .= "<FilesMatch \"\\.(html|htm)$\">\n";
        $htaccessContent .= "    Require all denied\n";
        $htaccessContent .= "</FilesMatch>\n\n";
        $htaccessContent .= "# Allow image files\n";
        $htaccessContent .= "<FilesMatch \"\\.(?:jpe?g|png|gif|webp)$\">\n";
        $htaccessContent .= "    Require all granted\n";
        $htaccessContent .= "</FilesMatch>\n";

        file_put_contents($path, $htaccessContent);
        chmod($path, 0644);
    }
    
    /**
     * Delete uploaded file securely
     */
    public static function deleteFile($filename, $uploadType = 'candidates') {
        if (empty($filename)) {
            return false;
        }
        
        // Validate filename to prevent directory traversal
        if (strpos($filename, '..') !== false || strpos($filename, '/') !== false || strpos($filename, '\\') !== false) {
            SecurityLogger::log('file_deletion_attempt_traversal', ['filename' => $filename]);
            return false;
        }
        
        $allowedTypes = ['candidates', 'avatars'];
        if (!in_array($uploadType, $allowedTypes)) {
            return false;
        }
        
        $filePath = self::$uploadBasePath . $uploadType . '/' . $filename;
        
        if (file_exists($filePath)) {
            $deleted = unlink($filePath);
            if ($deleted) {
                SecurityLogger::log('file_deleted', [
                    'filename' => $filename,
                    'type' => $uploadType
                ]);
            }
            return $deleted;
        }
        
        return false;
    }
    
    /**
     * Get human-readable upload error message
     */
    private static function getUploadErrorMessage($errorCode) {
        switch ($errorCode) {
            case UPLOAD_ERR_INI_SIZE:
                return 'File exceeds upload_max_filesize directive';
            case UPLOAD_ERR_FORM_SIZE:
                return 'File exceeds MAX_FILE_SIZE directive';
            case UPLOAD_ERR_PARTIAL:
                return 'File was only partially uploaded';
            case UPLOAD_ERR_NO_FILE:
                return 'No file was uploaded';
            case UPLOAD_ERR_NO_TMP_DIR:
                return 'Missing temporary folder';
            case UPLOAD_ERR_CANT_WRITE:
                return 'Failed to write file to disk';
            case UPLOAD_ERR_EXTENSION:
                return 'File upload stopped by extension';
            default:
                return 'Unknown upload error';
        }
    }
    
    /**
     * Get file URL for display
     */
    public static function getFileUrl($filename, $uploadType = 'candidates') {
        if (empty($filename)) {
            return null;
        }
        
        // Validate filename
        if (strpos($filename, '..') !== false || strpos($filename, '/') !== false || strpos($filename, '\\') !== false) {
            return null;
        }
        
        $allowedTypes = ['candidates', 'avatars'];
        if (!in_array($uploadType, $allowedTypes)) {
            return null;
        }
        
        return '/OVS/uploads/' . $uploadType . '/' . $filename;
    }
}
