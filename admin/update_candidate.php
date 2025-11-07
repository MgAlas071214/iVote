<?php
require_once '../config/database.php';
require_once '../includes/session.php';

// Require admin access BEFORE setting any headers
requireAdmin();

// Only set JSON content type for AJAX requests
if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    header('Content-Type: application/json');
}

$pdo = getDBConnection();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Validate required fields
if (!isset($_POST['candidate_id']) || !is_numeric($_POST['candidate_id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid candidate ID']);
    exit;
}

if (empty($_POST['name']) || empty($_POST['college']) || empty($_POST['year_section']) || 
    empty($_POST['election_id']) || empty($_POST['position_id'])) {
    echo json_encode(['success' => false, 'message' => 'All required fields must be filled']);
    exit;
}

$candidate_id = (int)$_POST['candidate_id'];
$name = trim($_POST['name']);
$college = trim($_POST['college']);
$year_section = trim($_POST['year_section']);
$election_id = (int)$_POST['election_id'];
$position_id = (int)$_POST['position_id'];
$platform = trim($_POST['platform'] ?? '');

try {
    // Check if candidate exists
    $check_stmt = $pdo->prepare("SELECT id, photo FROM candidates WHERE id = ?");
    $check_stmt->execute([$candidate_id]);
    $existing_candidate = $check_stmt->fetch();
    
    if (!$existing_candidate) {
        echo json_encode(['success' => false, 'message' => 'Candidate not found']);
        exit;
    }
    
    // Check if election and position exist and are valid
    $validation_stmt = $pdo->prepare("
        SELECT COUNT(*) FROM positions p 
        JOIN elections e ON p.election_id = e.id 
        WHERE p.id = ? AND e.id = ? AND p.election_id = ?
    ");
    $validation_stmt->execute([$position_id, $election_id, $election_id]);
    
    if ($validation_stmt->fetchColumn() == 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid election or position selection']);
        exit;
    }
    
    // Check for duplicate candidate in same position (excluding current candidate)
    $duplicate_stmt = $pdo->prepare("
        SELECT COUNT(*) FROM candidates 
        WHERE name = ? AND position_id = ? AND id != ?
    ");
    $duplicate_stmt->execute([$name, $position_id, $candidate_id]);
    
    if ($duplicate_stmt->fetchColumn() > 0) {
        echo json_encode(['success' => false, 'message' => 'A candidate with this name already exists for this position']);
        exit;
    }
    
    $photo_filename = $existing_candidate['photo']; // Keep existing photo by default
    
    // Handle photo upload if provided
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        // Ensure session is still valid before processing upload
        if (!isLoggedIn() || !isAdmin()) {
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                echo json_encode(['success' => false, 'message' => 'Session expired. Please login again.']);
            } else {
                header('Location: ../login.php');
            }
            exit;
        }
        $upload_dir = '../uploads/candidates/';
        
        // Create directory if it doesn't exist
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $file_info = pathinfo($_FILES['photo']['name']);
        $extension = strtolower($file_info['extension']);
        
        // Validate file type
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
        if (!in_array($extension, $allowed_types)) {
            echo json_encode(['success' => false, 'message' => 'Invalid file type. Only JPG, PNG, and GIF are allowed']);
            exit;
        }
        
        // Validate file size (max 5MB)
        if ($_FILES['photo']['size'] > 5 * 1024 * 1024) {
            echo json_encode(['success' => false, 'message' => 'File size too large. Maximum 5MB allowed']);
            exit;
        }
        
        // Generate unique filename
        $photo_filename = 'candidate_' . $candidate_id . '_' . time() . '.' . $extension;
        $upload_path = $upload_dir . $photo_filename;
        
        // Move uploaded file
        if (!move_uploaded_file($_FILES['photo']['tmp_name'], $upload_path)) {
            echo json_encode(['success' => false, 'message' => 'Failed to upload photo']);
            exit;
        }
        
        // Delete old photo if it exists and is different
        if ($existing_candidate['photo'] && $existing_candidate['photo'] !== $photo_filename) {
            $old_photo_path = $upload_dir . $existing_candidate['photo'];
            if (file_exists($old_photo_path)) {
                unlink($old_photo_path);
            }
        }
    }
    
    // Update candidate
    $update_stmt = $pdo->prepare("
        UPDATE candidates 
        SET name = ?, college = ?, year_section = ?, election_id = ?, 
            position_id = ?, platform = ?, photo = ? 
        WHERE id = ?
    ");
    
    $update_stmt->execute([
        $name, $college, $year_section, $election_id, 
        $position_id, $platform, $photo_filename, $candidate_id
    ]);
    
    // Check if this is an AJAX request
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        echo json_encode([
            'success' => true, 
            'message' => 'Candidate updated successfully'
        ]);
    } else {
        // Redirect back to candidates page with success message
        header('Location: candidates.php?success=1&message=' . urlencode('Candidate updated successfully'));
        exit;
    }
    
} catch (PDOException $e) {
    error_log('Database error in update_candidate.php: ' . $e->getMessage());
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        echo json_encode(['success' => false, 'message' => 'Database error occurred']);
    } else {
        header('Location: candidates.php?error=1&message=' . urlencode('Database error occurred'));
        exit;
    }
} catch (Exception $e) {
    error_log('Error in update_candidate.php: ' . $e->getMessage());
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        echo json_encode(['success' => false, 'message' => 'An error occurred while updating the candidate']);
    } else {
        header('Location: candidates.php?error=1&message=' . urlencode('An error occurred while updating the candidate'));
        exit;
    }
}
?>