<?php
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/security.php';

// Require login
requireLogin();

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: elections.php');
    exit();
}

// Validate CSRF token
if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
    SecurityLogger::log('csrf_violation', ['action' => 'vote_process']);
    header('Location: elections.php?error=security_violation');
    exit();
}

$pdo = getDBConnection();
$userId = $_SESSION['user_id'];
$electionId = InputValidator::sanitizeInt($_POST['election_id'] ?? 0);
$positionId = InputValidator::sanitizeInt($_POST['position_id'] ?? 0);
$currentStep = InputValidator::sanitizeInt($_POST['current_step'] ?? 1);
$passkey = InputValidator::sanitizeString($_POST['passkey'] ?? '');

// Get current user data for access control
$currentUser = getCurrentUser();
if (!$currentUser) {
    $response['message'] = 'User session expired. Please login again.';
    echo json_encode($response);
    exit();
}

// Handle both single and multiple candidate selection
$candidateId = InputValidator::sanitizeInt($_POST['candidate_id'] ?? null);
$candidateIds = array_map([InputValidator::class, 'sanitizeInt'], $_POST['candidate_ids'] ?? []);

$response = ['success' => false, 'message' => ''];

try {
    // Validate inputs
    if (!$electionId || !$positionId) {
        SecurityLogger::log('invalid_vote_data', ['user_id' => $userId, 'election_id' => $electionId]);
        throw new Exception('Invalid election or position selection.');
    }
    
    // Determine selected candidates
    $selectedCandidates = [];
    if ($candidateId) {
        $selectedCandidates = [$candidateId];
    } elseif (!empty($candidateIds)) {
        $selectedCandidates = $candidateIds;
    } else {
        throw new Exception('Please select at least one candidate.');
    }
    
    // Check if election exists, is active, and user has access
    $accessControlClause = "
        AND (
            election_type = 'CSC' OR 
            (election_type = 'ColSC' AND college = ?) OR
        (election_type = 'ClassSC' AND college = ? AND year_section = ?)
        )
    ";
    
    $stmt = $pdo->prepare("
        SELECT * FROM elections 
        WHERE id = ? AND status = 'active' $accessControlClause
    ");
    $params = [$electionId, $currentUser['college'], $currentUser['college'], $currentUser['year_section']];
    $stmt->execute($params);
    $election = $stmt->fetch();
    
    if (!$election) {
        SecurityLogger::log('vote_invalid_election', ['user_id' => $userId, 'election_id' => $electionId]);
        throw new Exception('Election not found or not active.');
    }
    
    // Check if election is within voting period
    $now = new DateTime();
    $startDate = new DateTime($election['start_date']);
    $endDate = new DateTime($election['end_date']);
    
    if ($now < $startDate || $now > $endDate) {
        throw new Exception('Voting period is not active.');
    }
    
    // Get position details and validate vote limit
    $stmt = $pdo->prepare("
        SELECT * FROM positions 
        WHERE id = ? AND election_id = ?
    ");
    $stmt->execute([$positionId, $electionId]);
    $position = $stmt->fetch();
    
    if (!$position) {
        throw new Exception('Invalid position selection.');
    }
    
    // Check vote limit
    if (count($selectedCandidates) > $position['max_votes']) {
        throw new Exception('You can only vote for up to ' . $position['max_votes'] . ' candidate(s) for this position.');
    }
    
    // Check if user has already voted for this position
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as vote_count 
        FROM votes v
        JOIN candidates c ON v.candidate_id = c.id
        WHERE v.user_id = ? AND v.election_id = ? AND c.position_id = ?
    ");
    $stmt->execute([$userId, $electionId, $positionId]);
    $existingVotes = $stmt->fetchColumn();
    
    if ($existingVotes > 0) {
        SecurityLogger::log('duplicate_vote_attempt', ['user_id' => $userId, 'election_id' => $electionId, 'position_id' => $positionId]);
        throw new Exception('You have already voted for this position.');
    }
    
    // Validate all selected candidates
    $placeholders = str_repeat('?,', count($selectedCandidates) - 1) . '?';
    $stmt = $pdo->prepare("
        SELECT id FROM candidates 
        WHERE id IN ($placeholders) AND election_id = ? AND position_id = ?
    ");
    $params = array_merge($selectedCandidates, [$electionId, $positionId]);
    $stmt->execute($params);
    $validCandidates = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (count($validCandidates) !== count($selectedCandidates)) {
        throw new Exception('Invalid candidate selection.');
    }
    
    // Begin transaction
    $pdo->beginTransaction();
    
    // Check for existing votes before inserting
    $checkStmt = $pdo->prepare("
        SELECT COUNT(*) FROM votes 
        WHERE user_id = ? AND election_id = ? AND position_id = ? AND candidate_id = ?
    ");
    
    // Insert votes for all selected candidates
    $stmt = $pdo->prepare("
        INSERT INTO votes (user_id, election_id, position_id, candidate_id) 
        VALUES (?, ?, ?, ?)
    ");
    
    foreach ($selectedCandidates as $candidateId) {
        // Check if this vote already exists
        $checkStmt->execute([$userId, $electionId, $positionId, $candidateId]);
        $existingVotes = $checkStmt->fetchColumn();
        
        if ($existingVotes > 0) {
            throw new Exception("You have already voted for this candidate. Please refresh the page and try again.");
        }
        
        try {
            if (!$stmt->execute([$userId, $electionId, $positionId, $candidateId])) {
                throw new Exception('Failed to submit vote. Please try again.');
            }
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) { // Integrity constraint violation
                if (strpos($e->getMessage(), 'unique_vote_per_candidate') !== false) {
                    throw new Exception("You have already voted for this candidate. Please refresh the page and try again.");
                } else {
                    throw new Exception("A database constraint error occurred. Please contact support if this persists.");
                }
            } else {
                throw new Exception("Database error: " . $e->getMessage());
            }
        }
    }
    
    // Log successful vote
    SecurityLogger::log('vote_cast', [
        'user_id' => $userId,
        'election_id' => $electionId,
        'position_id' => $positionId,
        'candidate_count' => count($selectedCandidates)
    ]);
    
    // Commit transaction
    $pdo->commit();
    
    $response['success'] = true;
    $candidateCount = count($selectedCandidates);
    $response['message'] = 'Vote' . ($candidateCount > 1 ? 's' : '') . ' submitted successfully for ' . $position['name'] . '!';
    
} catch (Exception $e) {
    // Rollback transaction on error
    if ($pdo->inTransaction()) {
        $pdo->rollback();
    }
    SecurityLogger::log('vote_processing_error', [
        'user_id' => $userId,
        'election_id' => $electionId,
        'error' => $e->getMessage()
    ]);
    $response['message'] = $e->getMessage();
}

// Return JSON response for AJAX requests
if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
    header('Content-Type: application/json');
    echo json_encode($response);
    exit();
}

// Redirect for regular form submissions
if ($response['success']) {
    // Get total positions count to determine next step
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM positions WHERE election_id = ?");
    $stmt->execute([$electionId]);
    $totalPositions = $stmt->fetchColumn();
    
    // Determine next step
    $nextStep = $currentStep + 1;
    
    // Build URL parameters (preserve passkey if provided)
    $urlParams = "election_id={$electionId}";
    if (!empty($passkey)) {
        $urlParams .= "&passkey=" . urlencode($passkey);
    }
    
    if ($nextStep <= $totalPositions) {
        // Go to next position
        header('Location: vote.php?' . $urlParams . '&step=' . $nextStep . '&message=vote_success');
    } else {
        // All positions completed, go to election details
        header('Location: elections.php?message=voting_complete');
    }
} else {
    // Build URL parameters for error redirect (preserve passkey if provided)
    $urlParams = "election_id={$electionId}";
    if (!empty($passkey)) {
        $urlParams .= "&passkey=" . urlencode($passkey);
    }
    header('Location: vote.php?' . $urlParams . '&step=' . $currentStep . '&error=' . urlencode($response['message']));
}
exit();
?>
