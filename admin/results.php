<?php
require_once '../config/database.php';
require_once '../includes/session.php';

// Require admin access
requireAdmin();

$pdo = getDBConnection();

// Pagination settings
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$perPage = 8;
$offset = ($page - 1) * $perPage;

// Get total count for pagination
$countStmt = $pdo->prepare("SELECT COUNT(*) as total FROM elections");
$countStmt->execute();
$totalElections = $countStmt->fetch()['total'];
$totalPages = ceil($totalElections / $perPage);

// Get all elections with vote counts and pagination
$stmt = $pdo->prepare("
    SELECT e.*, 
           COUNT(DISTINCT c.id) as candidate_count,
           COUNT(v.id) as total_votes,
           COUNT(DISTINCT v.user_id) as unique_voters
    FROM elections e
    LEFT JOIN candidates c ON e.id = c.election_id
    LEFT JOIN votes v ON e.id = v.election_id
    GROUP BY e.id
    ORDER BY e.end_date DESC
    LIMIT ? OFFSET ?
");
$stmt->execute([$perPage, $offset]);
$elections = $stmt->fetchAll();

$pageTitle = "Election Results";
$isAdmin = true;
include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <h2><i class="fas fa-chart-bar me-2"></i>Election Results</h2>
        <p class="text-muted">View detailed results and statistics for all elections.</p>
    </div>
</div>

<!-- Statistics Overview -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="stats-card">
            <div class="stats-number"><?php echo count($elections); ?></div>
            <div class="stats-label">Total Elections</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stats-card">
            <div class="stats-number">
                <?php 
                $totalVotes = array_sum(array_column($elections, 'total_votes'));
                echo $totalVotes;
                ?>
            </div>
            <div class="stats-label">Total Votes Cast</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stats-card">
            <div class="stats-number">
                <?php 
                $completedElections = array_filter($elections, function($e) { return $e['status'] === 'completed'; });
                echo count($completedElections);
                ?>
            </div>
            <div class="stats-label">Completed Elections</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stats-card">
            <div class="stats-number">
                <?php 
                $activeElections = array_filter($elections, function($e) { return $e['status'] === 'active'; });
                echo count($activeElections);
                ?>
            </div>
            <div class="stats-label">Active Elections</div>
        </div>
    </div>
</div>

<!-- Elections Results -->
<div class="row">
    <div class="col-12">
        <?php if (empty($elections)): ?>
            <div class="card">
                <div class="card-body text-center py-5">
                    <i class="fas fa-chart-bar fa-3x text-muted mb-3"></i>
                    <h5>No elections found</h5>
                    <p class="text-muted">Create elections to start seeing results.</p>
                    <a href="create_election.php" class="btn btn-primary">Create Election</a>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($elections as $election): ?>
            <div class="card mb-4">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5><i class="fas fa-vote-yea me-2"></i><?php echo htmlspecialchars($election['title']); ?></h5>
                        <div>
                            <?php
                            $statusClass = '';
                            switch ($election['status']) {
                                case 'active':
                                    $statusClass = 'bg-success';
                                    break;
                                case 'inactive':
                                    $statusClass = 'bg-secondary';
                                    break;
                                case 'completed':
                                    $statusClass = 'bg-info';
                                    break;
                            }
                            ?>
                            <span class="badge <?php echo $statusClass; ?> me-2">
                                <?php echo ucfirst($election['status']); ?>
                            </span>
                            <a href="election_results.php?id=<?php echo $election['id']; ?>" 
                               class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-eye me-1"></i>View Details
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <p class="text-muted mb-1"><?php echo htmlspecialchars($election['description']); ?></p>
                            <small class="text-muted">
                                <i class="fas fa-calendar me-1"></i>
                                <?php echo date('M j, Y g:i A', strtotime($election['start_date'])); ?> - 
                                <?php echo date('M j, Y g:i A', strtotime($election['end_date'])); ?>
                            </small>
                        </div>
                        <div class="col-md-6">
                            <div class="row text-center">
                                <div class="col-4">
                                    <div class="border-end">
                                        <h6 class="mb-0"><?php echo $election['candidate_count']; ?></h6>
                                        <small class="text-muted">Candidates</small>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="border-end">
                                        <h6 class="mb-0"><?php echo $election['total_votes']; ?></h6>
                                        <small class="text-muted">Total Votes</small>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <h6 class="mb-0"><?php echo $election['unique_voters']; ?></h6>
                                    <small class="text-muted">Voters</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <?php if ($election['candidate_count'] > 0): ?>
                        <?php
                        // Get candidate results for this election
                        $stmt = $pdo->prepare("
                            SELECT c.*, COUNT(v.id) as vote_count
                            FROM candidates c
                            LEFT JOIN votes v ON c.id = v.candidate_id AND v.election_id = ?
                            WHERE c.election_id = ?
                            GROUP BY c.id
                            ORDER BY vote_count DESC
                        ");
                        $stmt->execute([$election['id'], $election['id']]);
                        $candidates = $stmt->fetchAll();
                        
                        $maxVotes = max(array_column($candidates, 'vote_count'));
                        ?>
                        
                        <div class="candidate-results">
                            <?php foreach ($candidates as $candidate): ?>
                                <?php 
                                $percentage = $election['total_votes'] > 0 ? ($candidate['vote_count'] / $election['total_votes']) * 100 : 0;
                                $isWinner = $election['status'] === 'completed' && $candidate['vote_count'] == $maxVotes && $maxVotes > 0;
                                ?>
                                <div class="candidate-result-item mb-2">
                                    <div class="d-flex align-items-center">
                                        <div class="candidate-photo me-3">
                                            <?php if ($candidate['photo']): ?>
                                                <img src="../uploads/candidates/<?php echo htmlspecialchars($candidate['photo']); ?>" 
                                                     alt="<?php echo htmlspecialchars($candidate['name']); ?>" 
                                                     class="rounded-circle" style="width: 40px; height: 40px; object-fit: cover;">
                                            <?php else: ?>
                                                <div class="rounded-circle bg-secondary d-flex align-items-center justify-content-center" 
                                                     style="width: 40px; height: 40px;">
                                                    <i class="fas fa-user text-white"></i>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="flex-grow-1">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <strong><?php echo htmlspecialchars($candidate['name']); ?></strong>
                                                    <?php if ($isWinner): ?>
                                                        <span class="badge bg-warning ms-2">
                                                            <i class="fas fa-trophy me-1"></i>Winner
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="text-end">
                                                    <strong><?php echo $candidate['vote_count']; ?> votes</strong>
                                                    <br>
                                                    <small class="text-muted"><?php echo number_format($percentage, 1); ?>%</small>
                                                </div>
                                            </div>
                                            <div class="progress mt-1" style="height: 8px;">
                                                <div class="progress-bar" role="progressbar" 
                                                     style="width: <?php echo $percentage; ?>%; 
                                                            background: <?php echo $isWinner ? 'linear-gradient(135deg, #ffd700 0%, #ffed4e 100%)' : 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)'; ?>">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-3">
                            <i class="fas fa-users fa-2x text-muted mb-2"></i>
                            <p class="text-muted mb-0">No candidates added to this election yet.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Pagination -->
<?php if ($totalPages > 1): ?>
<div class="row mt-4">
    <div class="col-12">
        <nav aria-label="Results pagination">
            <ul class="pagination justify-content-center">
                <?php if ($page > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?php echo $page - 1; ?>">Previous</a>
                    </li>
                <?php else: ?>
                    <li class="page-item disabled">
                        <span class="page-link">Previous</span>
                    </li>
                <?php endif; ?>
                
                <?php
                $startPage = max(1, $page - 2);
                $endPage = min($totalPages, $page + 2);
                
                if ($startPage > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=1">1</a>
                    </li>
                    <?php if ($startPage > 2): ?>
                        <li class="page-item disabled"><span class="page-link">...</span></li>
                    <?php endif; ?>
                <?php endif; ?>
                
                <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                    <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                    </li>
                <?php endfor; ?>
                
                <?php if ($endPage < $totalPages): ?>
                    <?php if ($endPage < $totalPages - 1): ?>
                        <li class="page-item disabled"><span class="page-link">...</span></li>
                    <?php endif; ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?php echo $totalPages; ?>"><?php echo $totalPages; ?></a>
                    </li>
                <?php endif; ?>
                
                <?php if ($page < $totalPages): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?php echo $page + 1; ?>">Next</a>
                    </li>
                <?php else: ?>
                    <li class="page-item disabled">
                        <span class="page-link">Next</span>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
</div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
