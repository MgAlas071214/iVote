<?php
// This file is included by vote.php when step=final
// All necessary variables are already available from vote.php

$pageTitle = "Review & Submit - " . $election['title'];
$isUser = true;
include '../includes/header.php';

// Get all temporary votes for review
$tempVotes = $_SESSION['temp_votes'][$electionId] ?? [];

// Get candidate and position details for review
$reviewData = [];
foreach ($tempVotes as $positionId => $candidateIds) {
    // Get position details
    $stmt = $pdo->prepare("SELECT * FROM positions WHERE id = ? AND election_id = ?");
    $stmt->execute([$positionId, $electionId]);
    $position = $stmt->fetch();
    
    if ($position) {
        // Get candidate details
        $placeholders = str_repeat('?,', count($candidateIds) - 1) . '?';
        $stmt = $pdo->prepare("
            SELECT * FROM candidates 
            WHERE id IN ($placeholders) AND election_id = ? AND position_id = ?
            ORDER BY name
        ");
        $params = array_merge($candidateIds, [$electionId, $positionId]);
        $stmt->execute($params);
        $candidates = $stmt->fetchAll();
        
        $reviewData[] = [
            'position' => $position,
            'candidates' => $candidates
        ];
    }
}

// Sort by position display order
usort($reviewData, function($a, $b) {
    return $a['position']['display_order'] - $b['position']['display_order'];
});
?>

<div class="row">
    <div class="col-12">
        <h2><i class="fas fa-eye me-2"></i>Review Your Votes</h2>
        <p class="text-muted">Please review your selections before submitting. Once submitted, your votes cannot be changed.</p>
    </div>
</div>

<?php if (isset($_GET['error'])): ?>
<div class="alert alert-danger">
    <i class="fas fa-exclamation-triangle me-2"></i>
    <?php echo htmlspecialchars($_GET['error']); ?>
</div>
<?php endif; ?>

<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-ballot-check me-2"></i>Your Vote Summary</h5>
            </div>
            <div class="card-body">
                <?php if (empty($reviewData)): ?>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    No votes found to submit. Please go back and vote for at least one position.
                </div>
                <a href="vote.php?<?php echo $urlParams; ?>&step=1" class="btn btn-primary">
                    <i class="fas fa-arrow-left me-2"></i>Back to Voting
                </a>
                <?php else: ?>
                
                <?php foreach ($reviewData as $index => $data): ?>
                <div class="mb-4 <?php echo $index < count($reviewData) - 1 ? 'border-bottom pb-4' : ''; ?>">
                    <h6 class="text-primary">
                        <i class="fas fa-user-tie me-2"></i>
                        <?php echo htmlspecialchars($data['position']['name']); ?>
                    </h6>
                    <p class="text-muted small mb-3"><?php echo htmlspecialchars($data['position']['description']); ?></p>
                    
                    <div class="row">
                        <?php foreach ($data['candidates'] as $candidate): ?>
                        <div class="col-md-6 mb-3">
                            <div class="card border-success">
                                <div class="card-body p-3">
                                    <div class="d-flex align-items-center">
                                        <div class="me-3">
                                            <?php if (!empty($candidate['photo'])): ?>
                                            <img src="../uploads/candidates/<?php echo htmlspecialchars($candidate['photo']); ?>" 
                                                 alt="<?php echo htmlspecialchars($candidate['name']); ?>" 
                                                 class="rounded-circle" style="width: 50px; height: 50px; object-fit: cover;">
                                            <?php else: ?>
                                            <div class="bg-secondary rounded-circle d-flex align-items-center justify-content-center" 
                                                 style="width: 50px; height: 50px;">
                                                <i class="fas fa-user text-white"></i>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="flex-grow-1">
                                            <h6 class="mb-1"><?php echo htmlspecialchars($candidate['name']); ?></h6>
                                            <?php if (!empty($candidate['party'])): ?>
                                            <small class="text-muted"><?php echo htmlspecialchars($candidate['party']); ?></small>
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-success">
                                            <i class="fas fa-check-circle fa-lg"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endforeach; ?>
                
                <div class="d-grid gap-2 mt-4">
                    <form method="POST" action="final_vote_submit.php" id="finalSubmitForm">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        <input type="hidden" name="election_id" value="<?php echo $electionId; ?>">
                        <input type="hidden" name="passkey" value="<?php echo htmlspecialchars($providedPasskey); ?>">
                        
                        <button type="submit" class="btn btn-success btn-lg w-100" id="finalSubmitBtn">
                            <i class="fas fa-paper-plane me-2"></i>Submit All Votes
                        </button>
                    </form>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <a href="vote.php?<?php echo $urlParams; ?>&step=1" class="btn btn-outline-secondary w-100">
                                <i class="fas fa-edit me-2"></i>Edit Votes
                            </a>
                        </div>
                        <div class="col-md-6">
                            <a href="elections.php" class="btn btn-outline-danger w-100">
                                <i class="fas fa-times me-2"></i>Cancel & Exit
                            </a>
                        </div>
                    </div>
                </div>
                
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
        
        <!-- Submission Guidelines -->
        <div class="card mt-3">
            <div class="card-header">
                <h6><i class="fas fa-shield-alt me-2"></i>Important Notice</h6>
            </div>
            <div class="card-body">
                <ul class="list-unstyled small">
                    <li class="mb-2">
                        <i class="fas fa-exclamation-triangle text-warning me-2"></i>
                        Once submitted, votes cannot be changed
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-lock text-success me-2"></i>
                        Your votes are anonymous and secure
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-check text-success me-2"></i>
                        Review all selections carefully
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-clock text-info me-2"></i>
                        Submit before the deadline
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script>
// Final submission confirmation with SweetAlert2
document.getElementById('finalSubmitForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const totalPositions = <?php echo count($reviewData); ?>;
    
    Swal.fire({
        title: 'Submit Your Votes',
        text: `Are you sure you want to submit your votes for ${totalPositions} position(s)? This action cannot be undone.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#28a745',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, submit votes!',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            // Add loading state
            const submitBtn = document.getElementById('finalSubmitBtn');
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Submitting Votes...';
            submitBtn.disabled = true;
            
            // Submit the form
            document.getElementById('finalSubmitForm').submit();
        }
    });
});
</script>

<?php include '../includes/footer.php'; ?>