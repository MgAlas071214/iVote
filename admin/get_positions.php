<?php
require_once '../config/database.php';
require_once '../includes/session.php';

// Set content type to JSON
header('Content-Type: application/json');

// Allow cross-origin requests for AJAX
try {
    $pdo = getDBConnection();
    $electionId = $_GET['election_id'] ?? 0;
    
    if (!$electionId) {
        echo json_encode([]);
        exit;
    }
    
    $stmt = $pdo->prepare("SELECT id, name, description FROM positions WHERE election_id = ? ORDER BY display_order");
    $stmt->execute([$electionId]);
    $positions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($positions);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to load positions: ' . $e->getMessage()]);
}
?>