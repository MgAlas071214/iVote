<?php
// Set timezone to ensure consistent date/time handling
date_default_timezone_set('Asia/Manila');

require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/security.php';

// Require login
requireLogin();

$pdo = getDBConnection();
$userId = $_SESSION['user_id'];
$electionId = InputValidator::sanitizeInt($_GET['election_id'] ?? 0);
$currentStep = InputValidator::sanitizeInt($_GET['step'] ?? 1);

if (!$electionId) {
    header('Location: elections.php');
    exit();
}

// Get current user data for access control
$currentUser = getCurrentUser();
if (!$currentUser) {
    header('Location: ../login.php');
    exit();
}

// Get election details with access control
$accessControlClause = "
    AND (
        e.election_type = 'CSC' OR 
        (e.election_type = 'ColSC' AND e.college = ?) OR 
        (e.election_type = 'ClassSC' AND e.college = ? AND e.year_section = ?)
    )
";

$stmt = $pdo->prepare("
    SELECT e.*, 
           CASE WHEN v.id IS NOT NULL THEN 1 ELSE 0 END as has_voted
    FROM elections e
    LEFT JOIN votes v ON v.election_id = e.id AND v.user_id = ?
    WHERE e.id = ? $accessControlClause
");

$params = [$userId, $electionId, $currentUser['college'], $currentUser['college'], $currentUser['year_section']];
$stmt->execute($params);
$election = $stmt->fetch();

if (!$election) {
    header('Location: elections.php');
    exit();
}

// Check if user has already voted
if ($election['has_voted']) {
    header('Location: elections.php?message=already_voted');
    exit();
}

// Validate passkey if election requires one
$providedPasskey = '';
if (trim($election['passkey']) !== '') {
    // Use trim() instead of InputValidator::sanitizeString() to avoid double-encoding
    // The passkey was already validated and sanitized in verify_passkey.php
    $providedPasskey = trim($_GET['passkey'] ?? '');
    
    if (empty($providedPasskey)) {
        // Redirect back to elections page if no passkey provided
        header('Location: elections.php?error=passkey_required');
        exit();
    }
    
    // Debug logging for passkey comparison
    error_log("Vote.php Passkey Debug - Election ID: $electionId, Expected: '{$election['passkey']}', Provided: '$providedPasskey', Lengths: " . strlen($election['passkey']) . " vs " . strlen($providedPasskey));
    
    // Direct comparison with the stored passkey (no additional sanitization)
    // The passkey was already verified in verify_passkey.php using the same comparison method
    if ($providedPasskey !== $election['passkey']) {
        // Log failed attempt for security
        SecurityLogger::log('invalid_passkey_attempt', [
            'election_id' => $electionId, 
            'user_id' => $userId,
            'provided_passkey' => $providedPasskey,
            'expected_passkey' => $election['passkey'],
            'provided_length' => strlen($providedPasskey),
            'expected_length' => strlen($election['passkey']),
            'source' => 'vote.php'
        ]);
        
        error_log("Vote.php Passkey Mismatch - Redirecting to elections.php");
        
        // Redirect back to elections page with error
        header('Location: elections.php?error=invalid_passkey');
        exit();
    }
    
    // Passkey is valid, continue with voting process
    SecurityLogger::log('passkey_validated_in_vote', [
        'election_id' => $electionId, 
        'user_id' => $userId,
        'source' => 'vote.php'
    ]);
}

// Build URL parameters for navigation (preserve passkey if provided)
$urlParams = "election_id={$electionId}";
if (!empty($providedPasskey)) {
    $urlParams .= "&passkey=" . urlencode($providedPasskey);
}

// Check if election is active with error handling
try {
    $now = new DateTime();
    $startDate = new DateTime($election['start_date']);
    $endDate = new DateTime($election['end_date']);
    
    if ($now < $startDate || $now > $endDate) {
        header('Location: elections.php?message=election_not_active');
        exit();
    }
} catch (Exception $e) {
    error_log("Date parsing error in vote.php for election ID {$electionId}: " . $e->getMessage());
    // Fallback to database status check
    if (strtolower($election['status']) !== 'active') {
        header('Location: elections.php?message=election_not_active');
        exit();
    }
}

// Get all positions for this election
$stmt = $pdo->prepare("
    SELECT * FROM positions 
    WHERE election_id = ? 
    ORDER BY display_order
");
$stmt->execute([$electionId]);
$positions = $stmt->fetchAll();

if (empty($positions)) {
    header('Location: elections.php?message=no_positions');
    exit();
}

// Handle final submission page
if (isset($_GET['step']) && $_GET['step'] === 'final') {
    // Check if user has temporary votes to submit
    if (!isset($_SESSION['temp_votes'][$electionId]) || empty($_SESSION['temp_votes'][$electionId])) {
        header('Location: vote.php?' . $urlParams . '&step=1&error=' . urlencode('No votes found to submit.'));
        exit();
    }
    
    // Include the final submission page
    include 'vote_final_submit.php';
    exit();
}

// Validate current step
if ($currentStep < 1 || $currentStep > count($positions)) {
    $currentStep = 1;
}

$currentPosition = $positions[$currentStep - 1];

// Get candidates for current position
$stmt = $pdo->prepare("
    SELECT c.*, p.name as position_name 
    FROM candidates c
    JOIN positions p ON c.position_id = p.id
    WHERE c.election_id = ? AND c.position_id = ?
    ORDER BY c.name
");
$stmt->execute([$electionId, $currentPosition['id']]);
$candidates = $stmt->fetchAll();

// Check if user has already voted for this position (in database)
$stmt = $pdo->prepare("
    SELECT COUNT(*) as vote_count 
    FROM votes v
    JOIN candidates c ON v.candidate_id = c.id
    WHERE v.user_id = ? AND v.election_id = ? AND c.position_id = ?
");
$stmt->execute([$userId, $electionId, $currentPosition['id']]);
$hasVotedForPosition = $stmt->fetchColumn() > 0;

// Check if user has temporary votes for this position
$hasTempVoteForPosition = isset($_SESSION['temp_votes'][$electionId][$currentPosition['id']]) && 
                         !empty($_SESSION['temp_votes'][$electionId][$currentPosition['id']]);

// Get user's voting progress (including temporary votes)
$stmt = $pdo->prepare("
    SELECT DISTINCT p.id, p.name, p.display_order,
           CASE WHEN v.id IS NOT NULL THEN 1 ELSE 0 END as voted
    FROM positions p
    LEFT JOIN candidates c ON c.position_id = p.id
    LEFT JOIN votes v ON v.candidate_id = c.id AND v.user_id = ?
    WHERE p.election_id = ?
    ORDER BY p.display_order
");
$stmt->execute([$userId, $electionId]);
$votingProgress = $stmt->fetchAll();

// Update voting progress with temporary votes
foreach ($votingProgress as &$progress) {
    if (isset($_SESSION['temp_votes'][$electionId][$progress['id']]) && 
        !empty($_SESSION['temp_votes'][$electionId][$progress['id']])) {
        $progress['temp_voted'] = true;
    } else {
        $progress['temp_voted'] = false;
    }
}
unset($progress);

// Check if all positions have been voted for (either in DB or temporarily)
$allPositionsVoted = true;
foreach ($votingProgress as $progress) {
    if (!$progress['voted'] && !$progress['temp_voted']) {
        $allPositionsVoted = false;
        break;
    }
}

$pageTitle = "Vote - " . $election['title'];
$isUser = true;
include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <h2><i class="fas fa-vote-yea me-2"></i>Cast Your Vote</h2>
        <p class="text-muted">Vote for each position step by step. Step <?php echo $currentStep; ?> of <?php echo count($positions); ?></p>
    </div>
</div>

<!-- Voting Progress -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h6><i class="fas fa-tasks me-2"></i>Voting Progress</h6>
            </div>
            <div class="card-body">
                <div class="progress mb-3" style="height: 25px;">
                    <?php 
                    $completedSteps = 0;
                    $tempSteps = 0;
                    foreach ($votingProgress as $progress) {
                        if ($progress['voted']) $completedSteps++;
                        elseif ($progress['temp_voted']) $tempSteps++;
                    }
                    $progressPercent = ($completedSteps / count($positions)) * 100;
                    $tempProgressPercent = ($tempSteps / count($positions)) * 100;
                    ?>
                    <div class="progress-bar bg-success" role="progressbar" 
                         style="width: <?php echo $progressPercent; ?>%" 
                         aria-valuenow="<?php echo $progressPercent; ?>" 
                         aria-valuemin="0" aria-valuemax="100">
                        <?php if ($completedSteps > 0): ?>
                            <?php echo $completedSteps; ?> submitted
                        <?php endif; ?>
                    </div>
                    <div class="progress-bar bg-warning" role="progressbar" 
                         style="width: <?php echo $tempProgressPercent; ?>%" 
                         aria-valuenow="<?php echo $tempProgressPercent; ?>" 
                         aria-valuemin="0" aria-valuemax="100">
                        <?php if ($tempSteps > 0): ?>
                            <?php echo $tempSteps; ?> pending
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="row">
                    <?php foreach ($votingProgress as $index => $progress): ?>
                    <div class="col-md-2 col-sm-4 col-6 mb-2">
                        <div class="text-center">
                            <?php if ($progress['voted']): ?>
                                <span class="badge bg-success p-2 w-100">
                                    <i class="fas fa-check me-1"></i><?php echo htmlspecialchars($progress['name']); ?>
                                </span>
                            <?php elseif ($progress['temp_voted']): ?>
                                <span class="badge bg-warning p-2 w-100">
                                    <i class="fas fa-clock me-1"></i><?php echo htmlspecialchars($progress['name']); ?>
                                </span>
                            <?php elseif ($index + 1 == $currentStep): ?>
                                <span class="badge bg-primary p-2 w-100">
                                    <i class="fas fa-arrow-right me-1"></i><?php echo htmlspecialchars($progress['name']); ?>
                                </span>
                            <?php else: ?>
                                <span class="badge bg-secondary p-2 w-100">
                                    <?php echo htmlspecialchars($progress['name']); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <!-- Current Position Info -->
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-user-tie me-2"></i>Position: <?php echo htmlspecialchars($currentPosition['name']); ?></h5>
            </div>
            <div class="card-body">
                <p class="text-muted"><?php echo htmlspecialchars($currentPosition['description']); ?></p>
                
                <?php if ($currentPosition['max_votes'] > 1): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    You can vote for up to <strong><?php echo $currentPosition['max_votes']; ?></strong> candidates for this position.
                </div>
                <?php endif; ?>
                
                <?php if ($hasVotedForPosition): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle me-2"></i>
                    <strong>You have already voted for this position.</strong> You can skip to the next position or review your choice.
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Candidates -->
        <div class="card mt-4">
            <div class="card-header">
                <h5><i class="fas fa-users me-2"></i>Candidates for <?php echo htmlspecialchars($currentPosition['name']); ?></h5>
            </div>
            <div class="card-body">
                <?php if (empty($candidates)): ?>
                <div class="alert alert-warning text-center">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    No candidates available for this position.
                </div>
                <?php else: ?>
                <form id="voteForm" method="POST" action="temp_vote_process.php">
                    <?php echo csrfTokenField(); ?>
                    <input type="hidden" name="election_id" value="<?php echo $electionId; ?>">
                    <input type="hidden" name="position_id" value="<?php echo $currentPosition['id']; ?>">
                    <input type="hidden" name="current_step" value="<?php echo $currentStep; ?>">
                    <?php if (!empty($providedPasskey)): ?>
                    <input type="hidden" name="passkey" value="<?php echo htmlspecialchars($providedPasskey); ?>">
                    <?php endif; ?>
                    
                    <div class="row">
                        <?php foreach ($candidates as $candidate): ?>
                        <div class="col-md-6 mb-3">
                            <div class="card candidate-card h-100">
                                <div class="card-body text-center">
                                    <?php if ($candidate['photo']): ?>
                                        <img src="../uploads/candidates/<?php echo htmlspecialchars($candidate['photo']); ?>" 
                                             alt="<?php echo htmlspecialchars($candidate['name']); ?>"
                                             class="candidate-photo">
                                    <?php else: ?>
                                        <div class="candidate-photo bg-secondary d-flex align-items-center justify-content-center">
                                            <i class="fas fa-user fa-2x text-white"></i>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <h6 class="card-title mt-3"><?php echo htmlspecialchars($candidate['name']); ?></h6>
                                    
                                    <?php if ($candidate['college']): ?>
                        <p class="text-muted small mb-1">
                            <i class="fas fa-graduation-cap me-1"></i>
                            <?php echo htmlspecialchars($candidate['college']); ?>
                                            <?php if ($candidate['year_section']): ?>
                                                - <?php echo htmlspecialchars($candidate['year_section']); ?>
                                            <?php endif; ?>
                                        </p>
                                    <?php endif; ?>
                                    
                                    <?php if ($candidate['platform']): ?>
                                        <p class="card-text small text-truncate" title="<?php echo htmlspecialchars($candidate['platform']); ?>">
                                            <strong>Platform:</strong> <?php echo htmlspecialchars(substr($candidate['platform'], 0, 100)); ?><?php echo strlen($candidate['platform']) > 100 ? '...' : ''; ?>
                                        </p>
                                    <?php endif; ?>
                                    
                                    <?php if ($candidate['slogan']): ?>
                                        <p class="card-text small fst-italic text-primary">
                                            "<?php echo htmlspecialchars($candidate['slogan']); ?>"
                                        </p>
                                    <?php endif; ?>
                                    
                                    <div class="form-check mt-3">
                                        <?php 
                                        // Check if this candidate is selected in temporary votes
                                        $isSelected = false;
                                        if (isset($_SESSION['temp_votes'][$electionId][$currentPosition['id']])) {
                                            $isSelected = in_array($candidate['id'], $_SESSION['temp_votes'][$electionId][$currentPosition['id']]);
                                        }
                                        ?>
                                        <?php if ($currentPosition['max_votes'] > 1): ?>
                                            <input class="form-check-input" type="checkbox" 
                                                   name="candidate_ids[]" 
                                                   id="candidate_<?php echo $candidate['id']; ?>"
                                                   value="<?php echo $candidate['id']; ?>" 
                                                   data-max-votes="<?php echo $currentPosition['max_votes']; ?>"
                                                   <?php echo $isSelected ? 'checked' : ''; ?>>
                                        <?php else: ?>
                                            <input class="form-check-input" type="radio" 
                                                   name="candidate_id" 
                                                   id="candidate_<?php echo $candidate['id']; ?>"
                                                   value="<?php echo $candidate['id']; ?>"
                                                   <?php echo $isSelected ? 'checked' : ''; ?>>
                                        <?php endif; ?>
                                        <label class="form-check-label" for="candidate_<?php echo $candidate['id']; ?>">
                                            Vote for <?php echo htmlspecialchars($candidate['name']); ?>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="d-grid gap-2 mt-4">
                        <?php if (!$hasVotedForPosition && !$hasTempVoteForPosition): ?>
                        <button type="submit" class="btn btn-primary btn-lg" id="submitVoteBtn">
                            <i class="fas fa-vote-yea me-2"></i>Vote for <?php echo htmlspecialchars($currentPosition['name']); ?>
                        </button>
                        <?php elseif ($hasTempVoteForPosition): ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-clock me-2"></i>You have selected candidates for this position. 
                            <button type="submit" class="btn btn-warning btn-sm ms-2">Update Selection</button>
                        </div>
                        <?php endif; ?>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <?php if ($currentStep > 1): ?>
                                <a href="vote.php?<?php echo $urlParams; ?>&step=<?php echo $currentStep - 1; ?>" 
                                   class="btn btn-outline-secondary w-100">
                                    <i class="fas fa-arrow-left me-2"></i>Previous Position
                                </a>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6">
                                <?php if ($currentStep < count($positions)): ?>
                                <a href="vote.php?<?php echo $urlParams; ?>&step=<?php echo $currentStep + 1; ?>" 
                                   class="btn btn-outline-primary w-100">
                                    Next Position <i class="fas fa-arrow-right ms-2"></i>
                                </a>
                                <?php else: ?>
                                <a href="vote.php?<?php echo $urlParams; ?>&step=final" 
                                   class="btn btn-info w-100">
                                    <i class="fas fa-eye me-2"></i>Review & Submit
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <?php if ($allPositionsVoted): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle me-2"></i>All positions completed! 
                            <a href="vote.php?<?php echo $urlParams; ?>&step=final" class="btn btn-success btn-sm ms-2">
                                Review & Submit All Votes
                            </a>
                        </div>
                        <?php endif; ?>
                        
                        <a href="elections.php" 
                           class="btn btn-outline-secondary">
                            <i class="fas fa-times me-2"></i>Exit Voting
                        </a>
                    </div>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <!-- Election Info -->
        <div class="card">
            <div class="card-header">
                <h6><i class="fas fa-info-circle me-2"></i>Election Information</h6>
            </div>
            <div class="card-body">
                <h6><?php echo htmlspecialchars($election['title']); ?></h6>
                <p class="text-muted small"><?php echo htmlspecialchars($election['description']); ?></p>
                
                <div class="row">
                    <div class="col-12 mb-2">
                        <small class="text-muted">Start Date</small><br>
                        <strong class="small"><?php echo date('M j, Y g:i A', strtotime($election['start_date'])); ?></strong>
                    </div>
                    <div class="col-12">
                        <small class="text-muted">End Date</small><br>
                        <strong class="small"><?php echo date('M j, Y g:i A', strtotime($election['end_date'])); ?></strong>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Voting Guidelines -->
        <div class="card mt-3">
            <div class="card-header">
                <h6><i class="fas fa-shield-alt me-2"></i>Voting Guidelines</h6>
            </div>
            <div class="card-body">
                <ul class="list-unstyled small">
                    <li class="mb-2">
                        <i class="fas fa-check text-success me-2"></i>
                        Vote for each position separately
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-check text-success me-2"></i>
                        Your votes are anonymous and secure
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-check text-success me-2"></i>
                        You can navigate between positions
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-check text-success me-2"></i>
                        Review before completing
                    </li>
                </ul>
            </div>
        </div>
        
        <!-- Time Remaining -->
        <div class="card mt-3">
            <div class="card-header">
                <h6><i class="fas fa-clock me-2"></i>Time Remaining</h6>
            </div>
            <div class="card-body">
                <div id="countdown" class="text-center">
                    <div class="h5 text-primary" id="countdown-display"></div>
                    <small class="text-muted">until voting ends</small>
                </div>
            </div>
        </div>
        
        <!-- Quick Navigation -->
        <div class="card mt-3">
            <div class="card-header">
                <h6><i class="fas fa-list me-2"></i>Quick Navigation</h6>
            </div>
            <div class="card-body">
                <div class="d-grid gap-1">
                    <?php foreach ($positions as $index => $position): ?>
                    <?php 
                    $stepNum = $index + 1;
                    $isCompleted = false;
                    foreach ($votingProgress as $progress) {
                        if ($progress['id'] == $position['id'] && $progress['voted']) {
                            $isCompleted = true;
                            break;
                        }
                    }
                    ?>
                    <a href="vote.php?<?php echo $urlParams; ?>&step=<?php echo $stepNum; ?>" 
                       class="btn btn-sm <?php echo $stepNum == $currentStep ? 'btn-primary' : ($isCompleted ? 'btn-success' : 'btn-outline-secondary'); ?>">
                        <?php if ($isCompleted): ?>
                            <i class="fas fa-check me-1"></i>
                        <?php elseif ($stepNum == $currentStep): ?>
                            <i class="fas fa-arrow-right me-1"></i>
                        <?php endif; ?>
                        <?php echo $stepNum; ?>. <?php echo htmlspecialchars($position['name']); ?>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Countdown timer
function updateCountdown() {
    const endDate = new Date('<?php echo $election['end_date']; ?>').getTime();
    const now = new Date().getTime();
    const distance = endDate - now;
    
    if (distance < 0) {
        document.getElementById('countdown-display').innerHTML = 'Voting Ended';
        return;
    }
    
    const days = Math.floor(distance / (1000 * 60 * 60 * 24));
    const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
    const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
    const seconds = Math.floor((distance % (1000 * 60)) / 1000);
    
    document.getElementById('countdown-display').innerHTML = 
        `${days}d ${hours}h ${minutes}m ${seconds}s`;
}

// Update countdown every second
setInterval(updateCountdown, 1000);
updateCountdown();

// Form validation and checkbox limit handling
const voteForm = document.getElementById('voteForm');
if (voteForm) {
    // Handle checkbox vote limits
    const checkboxes = document.querySelectorAll('input[type="checkbox"][name="candidate_ids[]"]');
    if (checkboxes.length > 0) {
        const maxVotes = parseInt(checkboxes[0].getAttribute('data-max-votes')) || 1;
        
        checkboxes.forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                const checkedBoxes = document.querySelectorAll('input[type="checkbox"][name="candidate_ids[]"]:checked');
                
                if (checkedBoxes.length > maxVotes) {
                    this.checked = false;
                    alert(`You can only vote for up to ${maxVotes} candidate(s) for this position.`);
                }
                
                // Update submit button text
                const submitBtn = document.getElementById('submitVoteBtn');
                if (submitBtn) {
                    const count = checkedBoxes.length;
                    if (count > 0) {
                        submitBtn.innerHTML = `<i class="fas fa-vote-yea me-2"></i>Vote for ${count} Candidate${count > 1 ? 's' : ''}`;
                    } else {
                        submitBtn.innerHTML = `<i class="fas fa-vote-yea me-2"></i>Vote for <?php echo htmlspecialchars($currentPosition['name']); ?>`;
                    }
                }
            });
        });
    }
    
    // Form submission validation
    voteForm.addEventListener('submit', function(e) {
        const radioButtons = document.querySelectorAll('input[type="radio"][name="candidate_id"]');
        const checkboxes = document.querySelectorAll('input[type="checkbox"][name="candidate_ids[]"]');
        
        let hasSelection = false;
        
        if (radioButtons.length > 0) {
            // Single vote validation
            const selectedRadio = document.querySelector('input[name="candidate_id"]:checked');
            hasSelection = selectedRadio !== null;
        } else if (checkboxes.length > 0) {
            // Multiple vote validation
            const selectedCheckboxes = document.querySelectorAll('input[name="candidate_ids[]"]:checked');
            hasSelection = selectedCheckboxes.length > 0;
        }
        
        if (!hasSelection) {
            e.preventDefault();
            alert('Please select at least one candidate to vote for.');
            return false;
        }
        
        const positionName = '<?php echo htmlspecialchars($currentPosition['name']); ?>';
        const hasTempVote = <?php echo $hasTempVoteForPosition ? 'true' : 'false'; ?>;
        
        let confirmMessage;
        if (hasTempVote) {
            confirmMessage = `Update your selection for ${positionName}?`;
        } else {
            confirmMessage = `Save your selection for ${positionName}? You can review and submit all votes later.`;
        }
        
        e.preventDefault();
        
        Swal.fire({
            title: hasTempVote ? 'Update Selection' : 'Save Selection',
            text: confirmMessage,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#007bff',
            cancelButtonColor: '#6c757d',
            confirmButtonText: hasTempVote ? 'Update' : 'Save',
            cancelButtonText: 'Cancel',
            allowOutsideClick: false,
            allowEscapeKey: false,
            didOpen: () => {
                // Add accessibility attributes
                const modal = Swal.getContainer();
                modal.setAttribute('aria-live', 'polite');
                modal.setAttribute('aria-atomic', 'true');
            }
        }).then((result) => {
            if (result.isConfirmed) {
                // Start the animated save process
                performAnimatedSave();
            }
        });
        
        function performAnimatedSave() {
            // Show saving state with animated icon
            Swal.fire({
                title: 'Saving Selection',
                html: `
                    <div class="save-icon-container" style="font-size: 3rem; margin: 20px 0;">
                        <i class="fas fa-question-circle save-icon" id="saveIcon" style="color: #007bff; transition: all 0.3s ease;"></i>
                    </div>
                    <div class="save-status" id="saveStatus">Processing your selection...</div>
                `,
                showConfirmButton: false,
                allowOutsideClick: false,
                allowEscapeKey: false,
                didOpen: () => {
                    // Add accessibility
                    const modal = Swal.getContainer();
                    modal.setAttribute('aria-live', 'assertive');
                    modal.setAttribute('aria-atomic', 'true');
                    
                    // Announce to screen readers
                    const announcement = document.createElement('div');
                    announcement.setAttribute('aria-live', 'assertive');
                    announcement.setAttribute('class', 'sr-only');
                    announcement.textContent = 'Saving your selection, please wait';
                    document.body.appendChild(announcement);
                    
                    // Start the save process
                    submitVoteViaAjax();
                }
            });
        }
        
        function submitVoteViaAjax() {
            const form = document.getElementById('voteForm');
            const formData = new FormData(form);
            
            // Add AJAX header
            const xhr = new XMLHttpRequest();
            xhr.open('POST', 'temp_vote_process.php', true);
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            
            xhr.onreadystatechange = function() {
                if (xhr.readyState === 4) {
                    try {
                        const response = JSON.parse(xhr.responseText);
                        handleSaveResponse(response);
                    } catch (e) {
                        // Handle non-JSON response (fallback)
                        if (xhr.status === 200) {
                            handleSaveResponse({ success: true, message: 'Vote saved successfully' });
                        } else {
                            handleSaveResponse({ success: false, message: 'An error occurred while saving your vote' });
                        }
                    }
                }
            };
            
            xhr.onerror = function() {
                handleSaveResponse({ success: false, message: 'Network error occurred' });
            };
            
            xhr.send(formData);
        }
        
        function handleSaveResponse(response) {
            const saveIcon = document.getElementById('saveIcon');
            const saveStatus = document.getElementById('saveStatus');
            
            if (response.success) {
                // Animate to success state
                if (saveIcon) {
                    saveIcon.style.transform = 'scale(0.8)';
                    setTimeout(() => {
                        saveIcon.className = 'fas fa-check-circle save-icon';
                        saveIcon.style.color = '#28a745';
                        saveIcon.style.transform = 'scale(1.1)';
                        
                        setTimeout(() => {
                            saveIcon.style.transform = 'scale(1)';
                        }, 200);
                    }, 150);
                }
                
                if (saveStatus) {
                    setTimeout(() => {
                        saveStatus.textContent = 'Selection saved successfully!';
                        saveStatus.style.color = '#28a745';
                    }, 300);
                }
                
                // Announce success to screen readers
                const announcement = document.createElement('div');
                announcement.setAttribute('aria-live', 'assertive');
                announcement.setAttribute('class', 'sr-only');
                announcement.textContent = 'Your selection has been saved successfully';
                document.body.appendChild(announcement);
                
                // Close modal and redirect after animation
                setTimeout(() => {
                    Swal.close();
                    // Use redirect URL from server response if available
                    if (response.redirect_url) {
                        window.location.href = response.redirect_url;
                    } else {
                        // Fallback: manually calculate next step
                        const urlParams = new URLSearchParams(window.location.search);
                        const currentStep = parseInt(urlParams.get('step')) || 1;
                        const electionId = urlParams.get('election_id');
                        const passkey = urlParams.get('passkey');
                        
                        let redirectUrl = `vote.php?election_id=${electionId}&step=${currentStep + 1}`;
                        if (passkey) {
                            redirectUrl += `&passkey=${encodeURIComponent(passkey)}`;
                        }
                        redirectUrl += '&message=vote_success';
                        
                        window.location.href = redirectUrl;
                    }
                }, 1500);
                
            } else {
                // Animate to error state
                if (saveIcon) {
                    saveIcon.style.transform = 'scale(0.8)';
                    setTimeout(() => {
                        saveIcon.className = 'fas fa-times-circle save-icon';
                        saveIcon.style.color = '#dc3545';
                        saveIcon.style.transform = 'scale(1.1)';
                        
                        setTimeout(() => {
                            saveIcon.style.transform = 'scale(1)';
                        }, 200);
                    }, 150);
                }
                
                if (saveStatus) {
                    setTimeout(() => {
                        saveStatus.textContent = response.message || 'An error occurred while saving';
                        saveStatus.style.color = '#dc3545';
                    }, 300);
                }
                
                // Announce error to screen readers
                const announcement = document.createElement('div');
                announcement.setAttribute('aria-live', 'assertive');
                announcement.setAttribute('class', 'sr-only');
                announcement.textContent = `Error: ${response.message || 'An error occurred while saving'}`;
                document.body.appendChild(announcement);
                
                // Show retry option after animation
                setTimeout(() => {
                    Swal.fire({
                        title: 'Save Failed',
                        text: response.message || 'An error occurred while saving your selection.',
                        icon: 'error',
                        showCancelButton: true,
                        confirmButtonText: 'Try Again',
                        cancelButtonText: 'Cancel',
                        confirmButtonColor: '#007bff',
                        cancelButtonColor: '#6c757d'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            performAnimatedSave();
                        }
                    });
                }, 1500);
            }
        }
    });
}

// Smooth scrolling for navigation links
document.querySelectorAll('a[href^="vote.php"]').forEach(link => {
    link.addEventListener('click', function(e) {
        // Add loading state
        const icon = this.querySelector('i');
        if (icon) {
            icon.className = 'fas fa-spinner fa-spin me-1';
        }
    });
});
</script>

<?php include '../includes/footer.php'; ?>
