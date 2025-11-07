<?php
require_once '../config/database.php';
require_once '../includes/session.php';

// Require admin access
requireAdmin();

header('Content-Type: application/json');

try {
    $pdo = getDBConnection();
    
    // Validate required fields
    if (!isset($_POST['user_id']) || !isset($_POST['election_type'])) {
        throw new Exception('Missing required fields');
    }
    
    $userId = (int)$_POST['user_id'];
    $electionType = $_POST['election_type'];
    $college = isset($_POST['college']) ? $_POST['college'] : null;
    $yearSection = isset($_POST['year_section']) ? $_POST['year_section'] : null;
    $notes = isset($_POST['notes']) ? $_POST['notes'] : null;
    $assignedBy = $_SESSION['user_id'];
    
    // Validate election type
    if (!in_array($electionType, ['CSC', 'ColSC', 'ClassSC'])) {
        throw new Exception('Invalid election type');
    }
    
    // Validate required fields based on election type
    if ($electionType === 'ColSC' && empty($college)) {
        throw new Exception('College is required for ColSC assignments');
    }
    
    if ($electionType === 'ClassSC' && (empty($college) || empty($yearSection))) {
        throw new Exception('College and Year/Section are required for ClassSC assignments');
    }
    
    // For CSC, college and year_section should be null
    if ($electionType === 'CSC') {
        $college = null;
        $yearSection = null;
    }
    
    // For ColSC, year_section should be null
    if ($electionType === 'ColSC') {
        $yearSection = null;
    }
    
    // Check if user exists
    $stmt = $pdo->prepare('SELECT id, first_name, last_name FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if (!$user) {
        throw new Exception('User not found');
    }
    
    // Check if assignment already exists
    $stmt = $pdo->prepare('
        SELECT id FROM staff_assignments 
        WHERE user_id = ? AND election_type = ? 
        AND (college = ? OR (college IS NULL AND ? IS NULL))
        AND (year_section = ? OR (year_section IS NULL AND ? IS NULL))
        AND is_active = 1
    ');
    $stmt->execute([$userId, $electionType, $college, $college, $yearSection, $yearSection]);
    
    if ($stmt->fetch()) {
        throw new Exception('This staff assignment already exists');
    }
    
    // Insert new staff assignment
    $stmt = $pdo->prepare('
        INSERT INTO staff_assignments (user_id, election_type, college, year_section, assigned_by, notes)
        VALUES (?, ?, ?, ?, ?, ?)
    ');
    
    $stmt->execute([$userId, $electionType, $college, $yearSection, $assignedBy, $notes]);
    
    // Log the assignment for audit purposes
    $assignmentId = $pdo->lastInsertId();
    
    echo json_encode([
        'success' => true,
        'message' => 'Staff assignment created successfully',
        'assignment_id' => $assignmentId,
        'user_name' => $user['first_name'] . ' ' . $user['last_name']
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>