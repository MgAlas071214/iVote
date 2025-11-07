<?php
require_once '../config/database.php';
require_once '../includes/session.php';

// Require admin access
requireAdmin();

header('Content-Type: application/json');

try {
    $pdo = getDBConnection();
    
    // Validate user_id parameter
    if (!isset($_GET['user_id']) || !is_numeric($_GET['user_id'])) {
        throw new Exception('Invalid user ID');
    }
    
    $userId = (int)$_GET['user_id'];
    
    // Get all active staff assignments for the user
    $stmt = $pdo->prepare('
        SELECT sa.id, sa.election_type, sa.college, sa.year_section, sa.notes, sa.assigned_at,
               u.first_name, u.last_name
        FROM staff_assignments sa
        JOIN users u ON sa.assigned_by = u.id
        WHERE sa.user_id = ? AND sa.is_active = 1
        ORDER BY sa.election_type, sa.college, sa.year_section
    ');
    
    $stmt->execute([$userId]);
    $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'assignments' => $assignments
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'assignments' => []
    ]);
}
?>