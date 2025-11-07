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
    SecurityLogger::log('csrf_violation', ['action' => 'temp_vote_process']);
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
        SecurityLogger::log('invalid_temp_vote_data', ['user_id' => $userId, 'election_id' => $electionId]);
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
        SecurityLogger::log('temp_vote_invalid_election', ['user_id' => $userId, 'election_id' => $electionId]);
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
    
    // Initialize temporary votes session if not exists
    if (!isset($_SESSION['temp_votes'])) {
        $_SESSION['temp_votes'] = [];
    }
    
    // Initialize election votes if not exists
    if (!isset($_SESSION['temp_votes'][$electionId])) {
        $_SESSION['temp_votes'][$electionId] = [];
    }
    
    // Store the vote temporarily
    $_SESSION['temp_votes'][$electionId][$positionId] = $selectedCandidates;
    
    // Log temporary vote
    SecurityLogger::log('temp_vote_stored', [
        'user_id' => $userId,
        'election_id' => $electionId,
        'position_id' => $positionId,
        'candidate_count' => count($selectedCandidates)
    ]);
    
    $response['success'] = true;
    $candidateCount = count($selectedCandidates);
    $response['message'] = 'Vote' . ($candidateCount > 1 ? 's' : '') . ' saved for ' . $position['name'] . '!';
    
} catch (Exception $e) {
    SecurityLogger::log('temp_vote_processing_error', [
        'user_id' => $userId,
        'election_id' => $electionId,
        'error' => $e->getMessage()
    ]);
    $response['message'] = $e->getMessage();
}

// Return JSON response for AJAX requests
if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
    // Add next step information for AJAX requests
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
            $response['redirect_url'] = "vote.php?" . $urlParams . "&step=" . $nextStep . "&message=vote_saved";
            $response['next_step'] = $nextStep;
            $response['total_positions'] = $totalPositions;
            $response['is_final'] = false;
        } else {
            // All positions completed, go to final submission page
            $response['redirect_url'] = "vote.php?" . $urlParams . "&step=final&message=ready_to_submit";
            $response['next_step'] = 'final';
            $response['total_positions'] = $totalPositions;
            $response['is_final'] = true;
        }
    }
    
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
        header('Location: vote.php?' . $urlParams . '&step=' . $nextStep . '&message=vote_saved');
    } else {
        // All positions completed, go to final submission page
        header('Location: vote.php?' . $urlParams . '&step=final&message=ready_to_submit');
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