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
    SecurityLogger::log('csrf_violation', ['action' => 'final_vote_submit']);
    header('Location: elections.php?error=security_violation');
    exit();
}

$pdo = getDBConnection();
$userId = $_SESSION['user_id'];
$electionId = InputValidator::sanitizeInt($_POST['election_id'] ?? 0);
$passkey = InputValidator::sanitizeString($_POST['passkey'] ?? '');

// Get current user data for access control
$currentUser = getCurrentUser();
if (!$currentUser) {
    header('Location: login.php?error=session_expired');
    exit();
}

$response = ['success' => false, 'message' => ''];

try {
    // Validate inputs
    if (!$electionId) {
        throw new Exception('Invalid election selection.');
    }
    
    // Check if there are temporary votes to submit
    if (!isset($_SESSION['temp_votes'][$electionId]) || empty($_SESSION['temp_votes'][$electionId])) {
        throw new Exception('No votes found to submit. Please vote for at least one position.');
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
        SecurityLogger::log('final_vote_invalid_election', ['user_id' => $userId, 'election_id' => $electionId]);
        throw new Exception('Election not found or not active.');
    }
    
    // Check if election is within voting period
    $now = new DateTime();
    $startDate = new DateTime($election['start_date']);
    $endDate = new DateTime($election['end_date']);
    
    if ($now < $startDate || $now > $endDate) {
        throw new Exception('Voting period is not active.');
    }
    
    // Check if user has already voted for this election
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as vote_count 
        FROM votes 
        WHERE user_id = ? AND election_id = ?
    ");
    $stmt->execute([$userId, $electionId]);
    $existingVotes = $stmt->fetchColumn();
    
    if ($existingVotes > 0) {
        SecurityLogger::log('duplicate_final_vote_attempt', ['user_id' => $userId, 'election_id' => $electionId]);
        throw new Exception('You have already voted in this election.');
    }
    
    // Begin transaction
    $pdo->beginTransaction();
    
    $totalVotesSubmitted = 0;
    $tempVotes = $_SESSION['temp_votes'][$electionId];
    
    // Check for existing votes before inserting
    $checkStmt = $pdo->prepare("
        SELECT COUNT(*) FROM votes 
        WHERE user_id = ? AND election_id = ? AND position_id = ? AND candidate_id = ?
    ");
    
    // Insert votes for all positions
    $stmt = $pdo->prepare("
        INSERT INTO votes (user_id, election_id, position_id, candidate_id) 
        VALUES (?, ?, ?, ?)
    ");
    
    foreach ($tempVotes as $positionId => $candidateIds) {
        foreach ($candidateIds as $candidateId) {
            // Check if this vote already exists
            $checkStmt->execute([$userId, $electionId, $positionId, $candidateId]);
            $existingVotes = $checkStmt->fetchColumn();
            
            if ($existingVotes > 0) {
                throw new Exception("You have already voted for this candidate. Please refresh the page and try again.");
            }
            
            try {
                if (!$stmt->execute([$userId, $electionId, $positionId, $candidateId])) {
                    throw new Exception('Failed to submit votes. Please try again.');
                }
                $totalVotesSubmitted++;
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
    }
    
    // Log successful vote submission
    SecurityLogger::log('final_votes_submitted', [
        'user_id' => $userId,
        'election_id' => $electionId,
        'total_votes' => $totalVotesSubmitted,
        'positions_voted' => count($tempVotes)
    ]);
    
    // Commit transaction
    $pdo->commit();
    
    // Clear temporary votes for this election
    unset($_SESSION['temp_votes'][$electionId]);
    if (empty($_SESSION['temp_votes'])) {
        unset($_SESSION['temp_votes']);
    }
    
    $response['success'] = true;
    $response['message'] = 'All votes submitted successfully! Thank you for participating in the election.';
    
} catch (Exception $e) {
    // Rollback transaction on error
    if ($pdo->inTransaction()) {
        $pdo->rollback();
    }
    SecurityLogger::log('final_vote_processing_error', [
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
    header('Location: elections.php?message=voting_complete');
} else {
    // Build URL parameters for error redirect (preserve passkey if provided)
    $urlParams = "election_id={$electionId}";
    if (!empty($passkey)) {
        $urlParams .= "&passkey=" . urlencode($passkey);
    }
    header('Location: vote.php?' . $urlParams . '&step=final&error=' . urlencode($response['message']));
}
exit();
?>