<?php
require_once '../config/database.php';
require_once '../includes/session.php';

// Require login
requireLogin();

$pdo = getDBConnection();
$electionId = $_GET['id'] ?? 0;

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
           COUNT(DISTINCT c.id) as candidate_count,
           COUNT(DISTINCT v.id) as total_votes,
           COUNT(DISTINCT v.user_id) as unique_voters,
           COUNT(DISTINCT p.id) as position_count
    FROM elections e
    LEFT JOIN candidates c ON e.id = c.election_id
    LEFT JOIN votes v ON e.id = v.election_id
    LEFT JOIN positions p ON e.id = p.election_id
    WHERE e.id = ? $accessControlClause
    GROUP BY e.id
");

$params = [$electionId, $currentUser['college'], $currentUser['college'], $currentUser['year_section']];
$stmt->execute($params);
$election = $stmt->fetch();

if (!$election) {
    header('Location: elections.php');
    exit();
}

// Get positions with results
$stmt = $pdo->prepare("
    SELECT p.*, 
           COUNT(DISTINCT c.id) as candidate_count,
           COUNT(DISTINCT v.id) as position_votes
    FROM positions p
    LEFT JOIN candidates c ON p.id = c.position_id AND c.election_id = ?
    LEFT JOIN votes v ON c.id = v.candidate_id AND v.election_id = ?
    WHERE p.election_id = ?
    GROUP BY p.id
    ORDER BY p.display_order
");
$stmt->execute([$electionId, $electionId, $electionId]);
$positions = $stmt->fetchAll();

// Check election status
$now = new DateTime();
$startDate = new DateTime($election['start_date']);
$endDate = new DateTime($election['end_date']);

$isActive = $now >= $startDate && $now <= $endDate;
$isUpcoming = $now < $startDate;
$isCompleted = $now > $endDate;

// Check if results should be visible
$showResults = $isActive || $isCompleted;

$pageTitle = "Results - " . $election['title'];
$isUser = true;
include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2><i class="fas fa-chart-bar me-2"></i>Election Results</h2>
                <h4 class="text-muted"><?php echo htmlspecialchars($election['title']); ?></h4>
            </div>
            <div>
                <a href="elections.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-1"></i>Back to Elections
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Election Overview -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-8">
                        <p class="mb-2"><?php echo htmlspecialchars($election['description']); ?></p>
                        <div class="row">
                            <div class="col-md-6">
                                <strong>Start Date:</strong><br>
                                <?php echo date('M j, Y g:i A', strtotime($election['start_date'])); ?>
                            </div>
                            <div class="col-md-6">
                                <strong>End Date:</strong><br>
                                <?php echo date('M j, Y g:i A', strtotime($election['end_date'])); ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="row text-center">
                            <div class="col-6">
                                <div class="h4 text-primary"><?php echo $election['position_count']; ?></div>
                                <small class="text-muted">Positions</small>
                            </div>
                            <div class="col-6">
                                <div class="h4 text-info"><?php echo $election['candidate_count']; ?></div>
                                <small class="text-muted">Candidates</small>
                            </div>
                        </div>
                        <?php if ($showResults): ?>
                            <div class="row text-center mt-2">
                                <div class="col-6">
                                    <div class="h4 text-success"><?php echo $election['total_votes']; ?></div>
                                    <small class="text-muted">Total Votes</small>
                                </div>
                                <div class="col-6">
                                    <div class="h4 text-warning"><?php echo $election['unique_voters']; ?></div>
                                    <small class="text-muted">Voters</small>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Status Alert -->
                <div class="mt-3">
                    <?php if ($isActive): ?>
                        <div class="alert alert-success mb-0">
                            <i class="fas fa-play-circle me-2"></i>
                            <strong>Active:</strong> Voting is currently in progress. Results are updating in real-time.
                            <div class="float-end">
                                <button class="btn btn-sm btn-outline-light" onclick="refreshResults()">
                                    <i class="fas fa-sync-alt me-1"></i>Refresh
                                </button>
                            </div>
                        </div>
                    <?php elseif ($isUpcoming): ?>
                        <div class="alert alert-info mb-0">
                            <i class="fas fa-clock me-2"></i>
                            <strong>Upcoming:</strong> Results will be available when voting begins on <?php echo date('M j, Y g:i A', strtotime($election['start_date'])); ?>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-secondary mb-0">
                            <i class="fas fa-check-circle me-2"></i>
                            <strong>Completed:</strong> Final results are displayed below.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Results Content -->
<?php if (!$showResults): ?>
    <div class="card">
        <div class="card-body text-center py-5">
            <i class="fas fa-lock fa-3x text-muted mb-3"></i>
            <h5>Results Not Available</h5>
            <p class="text-muted">Results will be available when voting begins.</p>
            <p class="text-muted">Voting starts on <strong><?php echo date('M j, Y g:i A', strtotime($election['start_date'])); ?></strong></p>
        </div>
    </div>
<?php elseif (!empty($positions)): ?>
    <!-- Position Results -->
    <?php foreach ($positions as $position): ?>
        <?php
        // Get candidates for this position with vote counts
        $stmt = $pdo->prepare("
            SELECT c.*, 
                   COUNT(v.id) as vote_count,
                   ROUND((COUNT(v.id) * 100.0 / NULLIF(
                       (SELECT COUNT(*) FROM votes v2 
                        JOIN candidates c2 ON v2.candidate_id = c2.id 
                        WHERE c2.position_id = ? AND v2.election_id = ?), 0
                   )), 2) as vote_percentage
            FROM candidates c
            LEFT JOIN votes v ON c.id = v.candidate_id AND v.election_id = ?
            WHERE c.position_id = ? AND c.election_id = ?
            GROUP BY c.id
            ORDER BY vote_count DESC, c.name ASC
        ");
        $stmt->execute([$position['id'], $electionId, $electionId, $position['id'], $electionId]);
        $candidates = $stmt->fetchAll();
        
        // Determine winner(s)
        $maxVotes = 0;
        $winners = [];
        if (!empty($candidates)) {
            $maxVotes = max(array_column($candidates, 'vote_count'));
            if ($maxVotes > 0) {
                $winners = array_filter($candidates, function($c) use ($maxVotes) {
                    return $c['vote_count'] == $maxVotes;
                });
            }
        }
        
        $hasWinner = count($winners) == 1 && $maxVotes > 0;
        $hasTie = count($winners) > 1 && $maxVotes > 0;
        ?>
        
        <div class="card mb-4">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="fas fa-trophy me-2"></i>
                        <?php echo htmlspecialchars($position['name']); ?>
                        <?php if ($hasWinner && ($isCompleted || $isActive)): ?>
                            <span class="badge bg-warning ms-2">
                                <i class="fas fa-crown me-1"></i>Winner
                            </span>
                        <?php elseif ($hasTie && ($isCompleted || $isActive)): ?>
                            <span class="badge bg-danger ms-2">
                                <i class="fas fa-exclamation-triangle me-1"></i>Tie
                            </span>
                        <?php endif; ?>
                    </h5>
                    <div>
                        <span class="badge bg-info me-2"><?php echo count($candidates); ?> candidates</span>
                        <span class="badge bg-success"><?php echo $position['position_votes']; ?> votes</span>
                    </div>
                </div>
                <?php if ($position['description']): ?>
                    <p class="text-muted mb-0 mt-2"><?php echo htmlspecialchars($position['description']); ?></p>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <?php if (!empty($candidates)): ?>
                    <div class="candidate-results">
                        <?php foreach ($candidates as $index => $candidate): ?>
                            <?php 
                            $isWinner = $hasWinner && $candidate['vote_count'] == $maxVotes;
                            $isTied = $hasTie && $candidate['vote_count'] == $maxVotes;
                            $percentage = $candidate['vote_percentage'] ?? 0;
                            ?>
                            <div class="candidate-result-item mb-3 <?php echo $isWinner ? 'winner' : ($isTied ? 'tied' : ''); ?>">
                                <div class="d-flex align-items-center">
                                    <div class="candidate-rank me-3">
                                        <div class="rank-badge <?php echo $index == 0 ? 'rank-first' : ($index == 1 ? 'rank-second' : ($index == 2 ? 'rank-third' : 'rank-other')); ?>">
                                            <?php echo $index + 1; ?>
                                        </div>
                                    </div>
                                    <div class="candidate-photo me-3">
                                        <?php 
                                        $hasPhoto = !empty($candidate['photo']) && file_exists('../uploads/candidates/' . $candidate['photo']);
                                        if ($hasPhoto): 
                                        ?>
                                            <div class="avatar-container position-relative">
                                                <img src="../uploads/candidates/<?php echo htmlspecialchars($candidate['photo']); ?>" 
                                                     alt="<?php echo htmlspecialchars($candidate['name']); ?>" 
                                                     class="rounded-circle candidate-avatar" 
                                                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                                <div class="rounded-circle bg-secondary d-flex align-items-center justify-content-center" 
                                                     style="display: none;">
                                                    <i class="fas fa-user"></i>
                                                </div>
                                                <div class="avatar-status-indicator position-absolute" 
                                                     style="bottom: -2px; right: -2px; width: 16px; height: 16px; background: #28a745; border: 2px solid #fff; border-radius: 50%;"
                                                     title="Active Candidate"></div>
                                            </div>
                                        <?php else: ?>
                                            <div class="avatar-container position-relative">
                                                <div class="rounded-circle bg-secondary d-flex align-items-center justify-content-center">
                                                    <i class="fas fa-user"></i>
                                                </div>
                                                <div class="avatar-status-indicator position-absolute" 
                                                     style="bottom: -2px; right: -2px; width: 16px; height: 16px; background: #28a745; border: 2px solid #fff; border-radius: 50%;"
                                                     title="Active Candidate"></div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="flex-grow-1">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <div>
                                                <h6 class="mb-0"><?php echo htmlspecialchars($candidate['name'] ?? 'Unknown Candidate'); ?></h6>
                                                <?php if (!empty($candidate['college'])): ?>
                                                    <small class="text-muted"><?php echo htmlspecialchars($candidate['college']); ?></small>
                                                <?php endif; ?>
                                                <?php if (!empty($candidate['year_section'])): ?>
                                                    <small class="text-muted d-block"><?php echo htmlspecialchars($candidate['year_section']); ?></small>
                                                <?php endif; ?>
                                                <?php if (!empty($candidate['platform'])): ?>
                                                    <small class="text-info d-block" title="<?php echo htmlspecialchars($candidate['platform']); ?>">
                                                        <i class="fas fa-info-circle me-1"></i>Platform available
                                                    </small>
                                                <?php endif; ?>
                                                <?php if ($isWinner): ?>
                                                    <span class="badge bg-warning ms-2">
                                                        <i class="fas fa-trophy me-1"></i>Winner
                                                    </span>
                                                <?php elseif ($isTied): ?>
                                                    <span class="badge bg-danger ms-2">
                                                        <i class="fas fa-handshake me-1"></i>Tied
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="text-end">
                                                <div class="h5 mb-0 text-primary"><?php echo isset($candidate['vote_count']) ? intval($candidate['vote_count']) : 0; ?></div>
                                                <small class="text-muted"><?php echo number_format($percentage, 1); ?>%</small>
                                            </div>
                                        </div>
                                        <div class="progress" style="height: 12px;">
                                            <div class="progress-bar <?php echo $isWinner ? 'bg-warning' : ($isTied ? 'bg-danger' : 'bg-primary'); ?>" 
                                                 role="progressbar" 
                                                 style="width: <?php echo $percentage; ?>%;"
                                                 data-bs-toggle="tooltip" 
                                                 title="<?php echo $candidate['vote_count']; ?> votes (<?php echo number_format($percentage, 1); ?>%)"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="fas fa-users fa-3x text-muted mb-3"></i>
                        <h6 class="text-muted">No Candidates</h6>
                        <p class="text-muted mb-0">No candidates have been added for this position.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
<?php else: ?>
    <div class="card">
        <div class="card-body text-center py-5">
            <i class="fas fa-vote-yea fa-3x text-muted mb-3"></i>
            <h5>No Positions Found</h5>
            <p class="text-muted">This election doesn't have any positions configured yet.</p>
        </div>
    </div>
<?php endif; ?>

<!-- Real-time Update Script -->
<script>
let refreshInterval;

function refreshResults() {
    // Show loading indicator
    const refreshBtn = document.querySelector('[onclick="refreshResults()"]');
    if (refreshBtn) {
        const originalText = refreshBtn.innerHTML;
        refreshBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Refreshing...';
        refreshBtn.disabled = true;
        
        // Refresh page after a short delay
        setTimeout(() => {
            window.location.reload();
        }, 1000);
    } else {
        window.location.reload();
    }
}

// Auto-refresh for active elections
<?php if ($isActive): ?>
document.addEventListener('DOMContentLoaded', function() {
    // Refresh every 30 seconds for active elections
    refreshInterval = setInterval(refreshResults, 30000);
    
    // Add visual indicator for auto-refresh
    const alertDiv = document.querySelector('.alert-success');
    if (alertDiv) {
        const autoRefreshIndicator = document.createElement('small');
        autoRefreshIndicator.className = 'text-muted d-block mt-1';
        autoRefreshIndicator.innerHTML = '<i class="fas fa-clock me-1"></i>Auto-refreshing every 30 seconds';
        alertDiv.appendChild(autoRefreshIndicator);
    }
});

// Clear interval when page is hidden
document.addEventListener('visibilitychange', function() {
    if (document.hidden) {
        clearInterval(refreshInterval);
    } else {
        refreshInterval = setInterval(refreshResults, 30000);
    }
});
<?php endif; ?>

// Initialize tooltips
document.addEventListener('DOMContentLoaded', function() {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});
</script>

<style>
.candidate-result-item {
    border: 2px solid transparent;
    border-radius: 8px;
    padding: 15px;
    transition: all 0.3s ease;
}

.candidate-result-item.winner {
    border-color: #ffc107;
    background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
}

.candidate-result-item.tied {
    border-color: #dc3545;
    background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
}

.rank-badge {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    color: white;
    font-size: 14px;
}

.rank-first {
    background: linear-gradient(135deg, #ffd700 0%, #ffed4e 100%);
    color: #333;
}

.rank-second {
    background: linear-gradient(135deg, #c0c0c0 0%, #e8e8e8 100%);
    color: #333;
}

.rank-third {
    background: linear-gradient(135deg, #cd7f32 0%, #daa520 100%);
}

.rank-other {
    background: linear-gradient(135deg, #6c757d 0%, #adb5bd 100%);
}

.progress {
    border-radius: 6px;
    overflow: hidden;
}

.stats-card {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 20px;
    border-radius: 10px;
    text-align: center;
    margin-bottom: 20px;
}

.stats-number {
    font-size: 2rem;
    font-weight: bold;
    margin-bottom: 5px;
}

.stats-label {
    font-size: 0.9rem;
    opacity: 0.9;
}
</style>

<?php include '../includes/footer.php'; ?>