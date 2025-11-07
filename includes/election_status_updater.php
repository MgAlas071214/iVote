<?php
/**
 * Election Status Updater
 * Automatically updates election status based on current time vs start/end dates
 */

require_once __DIR__ . '/../config/database.php';

/**
 * Update election statuses based on current time
 * @return array Array with update results
 */
function updateElectionStatuses() {
    try {
        $pdo = getDBConnection();
        $now = new DateTime();
        $updated = [];
        
        // Get all elections that might need status updates
        $stmt = $pdo->prepare("
            SELECT id, title, start_date, end_date, status 
            FROM elections 
            WHERE status IN ('inactive', 'active', 'upcoming')
        ");
        $stmt->execute();
        $elections = $stmt->fetchAll();
        
        foreach ($elections as $election) {
            $startDate = new DateTime($election['start_date']);
            $endDate = new DateTime($election['end_date']);
            $currentStatus = $election['status'];
            $newStatus = null;
            
            // Determine correct status based on dates
            if ($now < $startDate) {
                $newStatus = 'inactive'; // Upcoming/Not started
            } elseif ($now >= $startDate && $now <= $endDate) {
                $newStatus = 'active'; // Currently running
            } else {
                $newStatus = 'completed'; // Finished
            }
            
            // Update if status has changed
            if ($currentStatus !== $newStatus) {
                $updateStmt = $pdo->prepare("
                    UPDATE elections 
                    SET status = ? 
                    WHERE id = ?
                ");
                
                if ($updateStmt->execute([$newStatus, $election['id']])) {
                    $updated[] = [
                        'id' => $election['id'],
                        'title' => $election['title'],
                        'old_status' => $currentStatus,
                        'new_status' => $newStatus
                    ];
                }
            }
        }
        
        return [
            'success' => true,
            'updated_count' => count($updated),
            'updated_elections' => $updated
        ];
        
    } catch (Exception $e) {
        error_log('Election status update error: ' . $e->getMessage());
        return [
            'success' => false,
            'error' => $e->getMessage()
        ];
    }
}

/**
 * Get the correct status for an election based on current time
 * @param string $startDate Election start date
 * @param string $endDate Election end date
 * @return string The correct status (inactive, active, completed)
 */
function getElectionStatus($startDate, $endDate) {
    $now = new DateTime();
    $start = new DateTime($startDate);
    $end = new DateTime($endDate);
    
    if ($now < $start) {
        return 'inactive';
    } elseif ($now >= $start && $now <= $end) {
        return 'active';
    } else {
        return 'completed';
    }
}

// Auto-update if called directly
if (basename(__FILE__) === basename($_SERVER['SCRIPT_NAME'])) {
    $result = updateElectionStatuses();
    header('Content-Type: application/json');
    echo json_encode($result);
}
?>