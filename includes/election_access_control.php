<?php
/**
 * Election Access Control Functions
 * 
 * This file contains centralized functions for managing election visibility
 * and access control based on student council types and user attributes.
 */

/**
 * Get election access control SQL clause and parameters
 * 
 * @param array $currentUser Current user data with college and year_section
 * @return array Array containing 'clause' and 'params' for SQL query
 */
function getElectionAccessControl($currentUser) {
    // Validate user data
    if (!$currentUser || !isset($currentUser['college']) || !isset($currentUser['year_section'])) {
        // If user data is incomplete, only show CSC elections
        return [
            'clause' => "AND (COALESCE(e.election_type, 'CSC') = 'CSC')",
            'params' => []
        ];
    }
    
    $userCollege = $currentUser['college'];
    $userYearSection = $currentUser['year_section'];
    
    // Build access control clause
    $clause = "
        AND (
            COALESCE(e.election_type, 'CSC') = 'CSC' OR
            (e.election_type = 'ColSC' AND COALESCE(e.college, '') = ?) OR
            (e.election_type = 'ClassSC' AND COALESCE(e.college, '') = ? AND COALESCE(e.year_section, '') = ?)
        )
    ";
    
    $params = [$userCollege, $userCollege, $userYearSection];
    
    return [
        'clause' => $clause,
        'params' => $params
    ];
}

/**
 * Check if user has access to a specific election
 * 
 * @param array $election Election data
 * @param array $currentUser Current user data
 * @return bool True if user has access, false otherwise
 */
function hasElectionAccess($election, $currentUser) {
    // Validate inputs
    if (!$election || !$currentUser) {
        return false;
    }
    
    $electionType = $election['election_type'] ?? 'CSC';
    $electionCollege = $election['college'] ?? '';
    $electionYearSection = $election['year_section'] ?? '';
    
    $userCollege = $currentUser['college'] ?? '';
    $userYearSection = $currentUser['year_section'] ?? '';
    
    switch ($electionType) {
        case 'CSC':
            // Campus Student Council - accessible to all students
            return true;
            
        case 'ColSC':
            // College Student Council - accessible to students from the same college
            return $electionCollege === $userCollege;
            
        case 'ClassSC':
            // Class Student Council - accessible to students from same college and year/section
            return $electionCollege === $userCollege && $electionYearSection === $userYearSection;
            
        default:
            // Unknown election type, treat as CSC (accessible to all)
            return true;
    }
}

/**
 * Filter elections array based on user access
 * 
 * @param array $elections Array of election data
 * @param array $currentUser Current user data
 * @return array Filtered elections array
 */
function filterElectionsByAccess($elections, $currentUser) {
    if (!is_array($elections) || !$currentUser) {
        return [];
    }
    
    return array_filter($elections, function($election) use ($currentUser) {
        return hasElectionAccess($election, $currentUser);
    });
}

/**
 * Get elections query with proper access control
 * 
 * @param PDO $pdo Database connection
 * @param array $currentUser Current user data
 * @param array $whereConditions Additional where conditions
 * @param array $params Additional parameters
 * @param string $orderBy Order by clause (default: 'e.start_date DESC')
 * @return array Query result with elections
 */
function getAccessibleElections($pdo, $currentUser, $whereConditions = [], $params = [], $orderBy = null) {
    $userId = $_SESSION['user_id'] ?? 0;
    
    // Build base where clause
    $whereClause = !empty($whereConditions) ? 'AND ' . implode(' AND ', $whereConditions) : '';
    
    // Get access control
    $accessControl = getElectionAccessControl($currentUser);
    
    // Default ordering prioritizes recent elections (completed and active first, then by end date)
    if ($orderBy === null) {
        $orderBy = "
            CASE 
                WHEN e.status = 'active' THEN 1
                WHEN e.status = 'completed' THEN 2
                WHEN e.status = 'upcoming' THEN 3
                ELSE 4
            END ASC,
            e.end_date DESC,
            e.start_date DESC
        ";
    }
    
    // Build complete SQL query
    $sql = "
        SELECT e.*, 
               COUNT(c.id) as candidate_count,
               CASE WHEN v.id IS NOT NULL THEN 1 ELSE 0 END as has_voted
        FROM elections e
        LEFT JOIN candidates c ON e.id = c.election_id
        LEFT JOIN votes v ON v.election_id = e.id AND v.user_id = ?
        WHERE 1=1 {$whereClause} {$accessControl['clause']}
        GROUP BY e.id
        ORDER BY {$orderBy}
    ";
    
    // Combine all parameters
    $allParams = array_merge([$userId], $params, $accessControl['params']);
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($allParams);
    
    return $stmt->fetchAll();
}

/**
 * Check if elections table has required columns for access control
 * 
 * @param PDO $pdo Database connection
 * @return bool True if all required columns exist
 */
function hasElectionAccessControlColumns($pdo) {
    try {
        $requiredColumns = ['election_type', 'college', 'year_section'];
        
        foreach ($requiredColumns as $column) {
            $stmt = $pdo->prepare("SHOW COLUMNS FROM elections LIKE ?");
            $stmt->execute([$column]);
            
            if ($stmt->rowCount() == 0) {
                return false;
            }
        }
        
        return true;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Log election access attempt for debugging
 * 
 * @param string $action Action being performed
 * @param array $election Election data
 * @param array $currentUser Current user data
 * @param bool $accessGranted Whether access was granted
 */
function logElectionAccess($action, $election, $currentUser, $accessGranted) {
    // Only log in development/debug mode
    if (defined('DEBUG_ELECTION_ACCESS') && DEBUG_ELECTION_ACCESS) {
        $logData = [
            'timestamp' => date('Y-m-d H:i:s'),
            'action' => $action,
            'election_id' => $election['id'] ?? 'unknown',
            'election_type' => $election['election_type'] ?? 'unknown',
            'election_college' => $election['college'] ?? 'unknown',
            'election_year_section' => $election['year_section'] ?? 'unknown',
            'user_id' => $currentUser['id'] ?? 'unknown',
            'user_college' => $currentUser['college'] ?? 'unknown',
            'user_year_section' => $currentUser['year_section'] ?? 'unknown',
            'access_granted' => $accessGranted ? 'YES' : 'NO'
        ];
        
        error_log('Election Access: ' . json_encode($logData));
    }
}
?>