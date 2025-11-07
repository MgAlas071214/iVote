<?php
require_once '../config/database.php';
require_once '../includes/session.php';

// Require admin access
requireAdmin();

header('Content-Type: application/json');

try {
    $pdo = getDBConnection();
    
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['assignment_id']) || !is_numeric($input['assignment_id'])) {
        throw new Exception('Invalid assignment ID');
    }
    
    $assignmentId = (int)$input['assignment_id'];
    
    // Check if assignment exists and get details
    $stmt = $pdo->prepare('
        SELECT sa.*, u.first_name, u.last_name
        FROM staff_assignments sa
        JOIN users u ON sa.user_id = u.id
        WHERE sa.id = ? AND sa.is_active = 1
    ');
    $stmt->execute([$assignmentId]);
    $assignment = $stmt->fetch();
    
    if (!$assignment) {
        throw new Exception('Assignment not found or already inactive');
    }
    
    // Soft delete - mark as inactive instead of hard delete
    $stmt = $pdo->prepare('UPDATE staff_assignments SET is_active = 0 WHERE id = ?');
    $stmt->execute([$assignmentId]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Staff assignment removed successfully',
        'user_name' => $assignment['first_name'] . ' ' . $assignment['last_name'],
        'election_type' => $assignment['election_type']
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>