<?php
require_once '../config/database.php';
require_once '../includes/session.php';

// Set JSON header
header('Content-Type: application/json');

// Require login
requireLogin();

try {
    $pdo = getDBConnection();
    
    // Get all elections with their dates
    $stmt = $pdo->prepare("
        SELECT 
            id,
            title,
            description,
            start_date,
            end_date,
            status
        FROM elections 
        WHERE status IN ('active', 'completed', 'upcoming')
        ORDER BY start_date ASC
    ");
    
    $stmt->execute();
    $elections = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format dates for JavaScript
    $formattedElections = [];
    foreach ($elections as $election) {
        $formattedElections[] = [
            'id' => $election['id'],
            'title' => $election['title'],
            'description' => $election['description'],
            'start_date' => date('Y-m-d', strtotime($election['start_date'])),
            'end_date' => date('Y-m-d', strtotime($election['end_date'])),
            'status' => $election['status']
        ];
    }
    
    echo json_encode($formattedElections);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Failed to fetch election dates',
        'message' => $e->getMessage()
    ]);
}
?>