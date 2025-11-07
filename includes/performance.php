<?php
/**
 * Performance Optimization Class for Online Voting System
 * Provides caching, query optimization, and performance monitoring
 */

class PerformanceOptimizer {
    private static $queryCache = [];
    private static $cacheEnabled = true;
    private static $cacheDir = __DIR__ . '/../cache/';
    private static $queryLog = [];
    private static $performanceMetrics = [];
    
    /**
     * Initialize performance optimizer
     */
    public static function init() {
        // Create cache directory if it doesn't exist
        if (!is_dir(self::$cacheDir)) {
            mkdir(self::$cacheDir, 0755, true);
        }
        
        // Start performance monitoring
        self::startTimer('page_load');
    }
    
    /**
     * Execute cached query with automatic caching and TTL support
     */
    public static function cachedQuery($pdo, $sql, $params = [], $cacheTime = 300) {
        if (!self::$cacheEnabled) {
            return self::executeQuery($pdo, $sql, $params);
        }
        
        $cacheKey = self::generateCacheKey($sql, $params);
        $cachedResult = self::getFromCache($cacheKey);
        
        if ($cachedResult !== null) {
            self::logQuery($sql, $params, 'CACHE_HIT');
            return $cachedResult;
        }
        
        $result = self::executeQuery($pdo, $sql, $params);
        self::setCache($cacheKey, $result, $cacheTime);
        self::logQuery($sql, $params, 'CACHE_MISS');
        
        return $result;
    }
    
    /**
     * Optimize query performance with indexing suggestions
     */
    public static function optimizeQuery($query) {
        $suggestions = [];
        
        // Check for SELECT *
        if (preg_match('/SELECT\s+\*/i', $query)) {
            $suggestions[] = 'Consider selecting specific columns instead of using SELECT *';
        }
        
        // Check for missing WHERE clause in UPDATE/DELETE
        if (preg_match('/(UPDATE|DELETE)\s+\w+\s*(?!.*WHERE)/i', $query)) {
            $suggestions[] = 'UPDATE/DELETE without WHERE clause detected - this affects all rows';
        }
        
        // Check for potential N+1 queries
        if (preg_match('/SELECT.*FROM.*WHERE.*IN\s*\(/i', $query)) {
            $suggestions[] = 'Consider using JOINs instead of IN clauses for better performance';
        }
        
        // Check for ORDER BY without LIMIT
        if (preg_match('/ORDER\s+BY/i', $query) && !preg_match('/LIMIT/i', $query)) {
            $suggestions[] = 'Consider adding LIMIT clause when using ORDER BY';
        }
        
        return $suggestions;
    }
    
    /**
     * Execute query with performance monitoring
     */
    public static function executeQuery($pdo, $sql, $params = []) {
        $startTime = microtime(true);
        
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $executionTime = microtime(true) - $startTime;
            self::logQuery($sql, $params, 'SUCCESS', $executionTime);
            
            return $result;
        } catch (PDOException $e) {
            $executionTime = microtime(true) - $startTime;
            self::logQuery($sql, $params, 'ERROR', $executionTime, $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Get optimized election data with joins
     */
    public static function getElectionData($pdo, $electionId) {
        $sql = "
            SELECT 
                e.id, e.title, e.description, e.start_date, e.end_date, e.status, e.passkey,
                COUNT(DISTINCT p.id) as position_count,
                COUNT(DISTINCT c.id) as candidate_count,
                COUNT(DISTINCT v.id) as vote_count
            FROM elections e
            LEFT JOIN positions p ON e.id = p.election_id
            LEFT JOIN candidates c ON p.id = c.position_id
            LEFT JOIN votes v ON e.id = v.election_id
            WHERE e.id = ?
            GROUP BY e.id
        ";
        
        $result = self::cachedQuery($pdo, $sql, [$electionId], 180); // Cache for 3 minutes
        return $result[0] ?? null;
    }
    
    /**
     * Get user's voting history efficiently
     */
    public static function getUserVotingHistory($pdo, $userId) {
        $sql = "
            SELECT 
                e.id, e.title, e.description, e.start_date, e.end_date,
                v.created_at as voted_at,
                COUNT(v.id) as votes_cast
            FROM elections e
            INNER JOIN votes v ON e.id = v.election_id
            WHERE v.user_id = ?
            GROUP BY e.id, v.created_at
            ORDER BY v.created_at DESC
            LIMIT 10
        ";
        
        return self::cachedQuery($pdo, $sql, [$userId], 600); // Cache for 10 minutes
    }
    
    /**
     * Get election results with candidate vote counts
     */
    public static function getElectionResults($pdo, $electionId) {
        $sql = "
            SELECT 
                p.id as position_id, p.title as position_title,
                c.id as candidate_id, c.name as candidate_name, c.photo,
                COUNT(v.id) as vote_count,
                ROUND((COUNT(v.id) * 100.0 / total_votes.total), 2) as vote_percentage
            FROM positions p
            LEFT JOIN candidates c ON p.id = c.position_id
            LEFT JOIN votes v ON c.id = v.candidate_id
            CROSS JOIN (
                SELECT COUNT(*) as total
                FROM votes v2
                INNER JOIN candidates c2 ON v2.candidate_id = c2.id
                INNER JOIN positions p2 ON c2.position_id = p2.id
                WHERE p2.election_id = ?
            ) as total_votes
            WHERE p.election_id = ?
            GROUP BY p.id, c.id
            ORDER BY p.id, vote_count DESC
        ";
        
        return self::cachedQuery($pdo, $sql, [$electionId, $electionId], 60); // Cache for 1 minute
    }
    
    /**
     * Get dashboard statistics efficiently
     */
    public static function getDashboardStats($pdo) {
        $sql = "
            SELECT 
                (SELECT COUNT(*) FROM users WHERE role = 'voter') as total_voters,
                (SELECT COUNT(*) FROM users WHERE role = 'admin') as total_admins,
                (SELECT COUNT(*) FROM elections) as total_elections,
                (SELECT COUNT(*) FROM elections WHERE status = 'active') as active_elections,
                (SELECT COUNT(*) FROM candidates) as total_candidates,
                (SELECT COUNT(*) FROM votes) as total_votes,
                (SELECT COUNT(*) FROM votes WHERE DATE(created_at) = CURDATE()) as today_votes
        ";
        
        $result = self::cachedQuery($pdo, $sql, [], 300); // Cache for 5 minutes
        return $result[0] ?? [];
    }
    
    /**
     * Generate cache key from SQL and parameters
     */
    private static function generateCacheKey($sql, $params) {
        $key = md5($sql . serialize($params));
        return 'query_' . $key;
    }
    
    /**
     * Get data from cache
     */
    private static function getFromCache($key) {
        $cacheFile = self::$cacheDir . $key . '.cache';
        
        if (!file_exists($cacheFile)) {
            return null;
        }
        
        $cacheData = file_get_contents($cacheFile);
        $data = unserialize($cacheData);
        
        if ($data === false || $data['expires'] < time()) {
            unlink($cacheFile);
            return null;
        }
        
        return $data['content'];
    }
    
    /**
     * Set data in cache
     */
    private static function setCache($key, $data, $cacheTime) {
        $cacheFile = self::$cacheDir . $key . '.cache';
        
        $cacheData = [
            'content' => $data,
            'expires' => time() + $cacheTime,
            'created' => time()
        ];
        
        file_put_contents($cacheFile, serialize($cacheData), LOCK_EX);
    }
    
    /**
     * Clear cache by pattern or all with enhanced functionality
     */
    public static function clearCache($pattern = '*') {
        $files = glob(self::$cacheDir . $pattern . '.cache');
        $cleared = 0;
        
        foreach ($files as $file) {
            if (is_file($file)) {
                unlink($file);
                $cleared++;
            }
        }
        
        // Also clear in-memory query cache if pattern matches
        if ($pattern !== '*') {
            foreach (self::$queryCache as $key => $value) {
                if (strpos($key, $pattern) !== false) {
                    unset(self::$queryCache[$key]);
                }
            }
        } else {
            self::$queryCache = [];
        }
        
        return $cleared;
    }
    
    /**
     * Get detailed cache statistics
     */
    public static function getDetailedCacheStats() {
        $stats = [
            'memory_cache' => [
                'total_queries' => count(self::$queryCache),
                'cache_size_bytes' => strlen(serialize(self::$queryCache)),
                'queries' => []
            ],
            'file_cache' => self::getCacheStats()
        ];
        
        foreach (self::$queryCache as $key => $cached) {
            $stats['memory_cache']['queries'][$key] = [
                'data_size' => is_array($cached) ? count($cached) : 1,
                'serialized_size' => strlen(serialize($cached))
            ];
        }
        
        return $stats;
    }
    
    /**
     * Clear expired cache files
     */
    public static function clearExpiredCache() {
        $files = glob(self::$cacheDir . '*.cache');
        $cleared = 0;
        
        foreach ($files as $file) {
            if (is_file($file)) {
                $cacheData = file_get_contents($file);
                $data = unserialize($cacheData);
                
                if ($data === false || $data['expires'] < time()) {
                    unlink($file);
                    $cleared++;
                }
            }
        }
        
        return $cleared;
    }
    
    /**
     * Log query performance with enhanced details
     */
    private static function logQuery($sql, $params, $status, $executionTime = 0, $error = null) {
        self::$queryLog[] = [
            'sql' => $sql,
            'params' => $params,
            'status' => $status,
            'execution_time' => $executionTime,
            'error' => $error,
            'timestamp' => microtime(true),
            'memory_usage' => memory_get_usage(true),
            'peak_memory' => memory_get_peak_usage(true)
        ];
        
        // Log slow queries with detailed information
        if ($executionTime > 1.0) { // Queries taking more than 1 second
            self::logSlowQuery($sql, $params, $executionTime);
        }
    }
    
    /**
     * Log slow queries to file with detailed information
     */
    private static function logSlowQuery($query, $params, $executionTime) {
        $logEntry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'execution_time' => round($executionTime, 4),
            'query' => $query,
            'parameters' => $params,
            'memory_usage' => memory_get_usage(true),
            'peak_memory' => memory_get_peak_usage(true)
        ];
        
        $logLine = json_encode($logEntry) . "\n";
        
        // Ensure logs directory exists
        $logDir = self::$cacheDir . '../logs/';
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        
        file_put_contents($logDir . 'slow_queries.log', $logLine, FILE_APPEND | LOCK_EX);
    }
    
    /**
     * Start performance timer
     */
    public static function startTimer($name) {
        self::$performanceMetrics[$name] = [
            'start' => microtime(true),
            'end' => null,
            'duration' => null
        ];
    }
    
    /**
     * End performance timer
     */
    public static function endTimer($name) {
        if (isset(self::$performanceMetrics[$name])) {
            self::$performanceMetrics[$name]['end'] = microtime(true);
            self::$performanceMetrics[$name]['duration'] = 
                self::$performanceMetrics[$name]['end'] - self::$performanceMetrics[$name]['start'];
        }
    }
    
    /**
     * Get performance metrics
     */
    public static function getMetrics() {
        return [
            'timers' => self::$performanceMetrics,
            'queries' => self::$queryLog,
            'memory_usage' => memory_get_usage(true),
            'peak_memory' => memory_get_peak_usage(true)
        ];
    }
    
    /**
     * Optimize images for web display
     */
    public static function optimizeImage($imagePath, $maxWidth = 800, $quality = 85) {
        if (!file_exists($imagePath)) {
            return false;
        }
        
        $imageInfo = getimagesize($imagePath);
        if ($imageInfo === false) {
            return false;
        }
        
        $width = $imageInfo[0];
        $height = $imageInfo[1];
        $mimeType = $imageInfo['mime'];
        
        // Skip if image is already small enough
        if ($width <= $maxWidth) {
            return true;
        }
        
        // Calculate new dimensions
        $newWidth = $maxWidth;
        $newHeight = intval($height * ($maxWidth / $width));
        
        // Create image resource based on type
        switch ($mimeType) {
            case 'image/jpeg':
                $source = imagecreatefromjpeg($imagePath);
                break;
            case 'image/png':
                $source = imagecreatefrompng($imagePath);
                break;
            case 'image/gif':
                $source = imagecreatefromgif($imagePath);
                break;
            default:
                return false;
        }
        
        if (!$source) {
            return false;
        }
        
        // Create new image
        $resized = imagecreatetruecolor($newWidth, $newHeight);
        
        // Preserve transparency for PNG and GIF
        if ($mimeType === 'image/png' || $mimeType === 'image/gif') {
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            $transparent = imagecolorallocatealpha($resized, 255, 255, 255, 127);
            imagefilledrectangle($resized, 0, 0, $newWidth, $newHeight, $transparent);
        }
        
        // Resize image
        imagecopyresampled($resized, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        
        // Save optimized image
        $result = false;
        switch ($mimeType) {
            case 'image/jpeg':
                $result = imagejpeg($resized, $imagePath, $quality);
                break;
            case 'image/png':
                $result = imagepng($resized, $imagePath, 9);
                break;
            case 'image/gif':
                $result = imagegif($resized, $imagePath);
                break;
        }
        
        // Clean up
        imagedestroy($source);
        imagedestroy($resized);
        
        return $result;
    }
    
    /**
     * Enable or disable caching
     */
    public static function setCacheEnabled($enabled) {
        self::$cacheEnabled = $enabled;
    }
    
    /**
     * Get cache statistics
     */
    public static function getCacheStats() {
        $files = glob(self::$cacheDir . '*.cache');
        $totalSize = 0;
        $totalFiles = count($files);
        $expiredFiles = 0;
        
        foreach ($files as $file) {
            $totalSize += filesize($file);
            
            $cacheData = file_get_contents($file);
            $data = unserialize($cacheData);
            
            if ($data === false || $data['expires'] < time()) {
                $expiredFiles++;
            }
        }
        
        return [
            'total_files' => $totalFiles,
            'total_size' => $totalSize,
            'expired_files' => $expiredFiles,
            'cache_directory' => self::$cacheDir
        ];
    }
}

// Initialize performance optimizer
PerformanceOptimizer::init();