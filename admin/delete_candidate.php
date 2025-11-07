<?php
require_once '../config/database.php';
require_once '../includes/session.php';

// Require admin access
requireAdmin();

$pdo = getDBConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['candidate_id'])) {
    $candidateId = $_POST['candidate_id'];
    
    try {
        // Get candidate info before deletion (for photo cleanup)
        $stmt = $pdo->prepare("SELECT photo FROM candidates WHERE id = ?");
        $stmt->execute([$candidateId]);
        $candidate = $stmt->fetch();
        
        if ($candidate) {
            // Delete the candidate from database
            $deleteStmt = $pdo->prepare("DELETE FROM candidates WHERE id = ?");
            
            if ($deleteStmt->execute([$candidateId])) {
                // Delete photo file if it exists
                if ($candidate['photo']) {
                    $photoPath = '../uploads/candidates/' . $candidate['photo'];
                    if (file_exists($photoPath)) {
                        unlink($photoPath);
                    }
                }
                
                $_SESSION['success_message'] = 'Candidate deleted successfully.';
            } else {
                $_SESSION['error_message'] = 'Failed to delete candidate. Please try again.';
            }
        } else {
            $_SESSION['error_message'] = 'Candidate not found.';
        }
        
    } catch (Exception $e) {
        $_SESSION['error_message'] = 'An error occurred while deleting the candidate.';
    }
} else {
    $_SESSION['error_message'] = 'Invalid request.';
}

// Redirect back to candidates page
header('Location: candidates.php');
exit;
?>