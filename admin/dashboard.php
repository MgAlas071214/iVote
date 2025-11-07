<?php
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/election_status_updater.php';
require_once '../includes/security.php';

// Require admin access
requireAdmin();

// Handle election status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    // Validate CSRF token
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        SecurityLogger::log('csrf_violation', ['action' => 'admin_dashboard', 'admin_id' => getCurrentUser()['id']]);
        header('Location: dashboard.php?error=security_violation');
        exit;
    }
    
    $action = InputValidator::sanitizeString($_POST['action']);
    $election_id = InputValidator::sanitizeInt($_POST['election_id'] ?? null);
    
    if ($action === 'update_status' && $election_id) {
        $new_status = InputValidator::sanitizeString($_POST['status'] ?? null);
        if (in_array($new_status, ['draft', 'active', 'completed'])) {
            $stmt = $pdo->prepare("UPDATE elections SET status = ? WHERE id = ?");
            $stmt->execute([$new_status, $election_id]);
            
            SecurityLogger::log('election_status_updated', [
                'admin_id' => getCurrentUser()['id'],
                'election_id' => $election_id,
                'new_status' => $new_status
            ]);
            
            header('Location: dashboard.php?success=status_updated');
            exit;
        }
    }
}

// Auto-update election statuses
updateElectionStatuses();

$pageTitle = "Admin Dashboard";
$isAdmin = true;

$pdo = getDBConnection();

// Get statistics
$stats = [];

// Total users
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM users WHERE role = 'user'");
$stmt->execute();
$stats['total_users'] = $stmt->fetch()['count'];

// Total elections
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM elections");
$stmt->execute();
$stats['total_elections'] = $stmt->fetch()['count'];

// Active elections
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM elections WHERE status = 'active'");
$stmt->execute();
$stats['active_elections'] = $stmt->fetch()['count'];

// Total votes
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM votes");
$stmt->execute();
$stats['total_votes'] = $stmt->fetch()['count'];

// Total candidates
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM candidates");
$stmt->execute();
$stats['total_candidates'] = $stmt->fetch()['count'];

// Recent elections
$stmt = $pdo->prepare("
    SELECT e.*, COUNT(c.id) as candidate_count, COUNT(v.id) as vote_count
    FROM elections e
    LEFT JOIN candidates c ON e.id = c.election_id
    LEFT JOIN votes v ON e.id = v.election_id
    GROUP BY e.id
    ORDER BY e.created_at DESC
    LIMIT 5
");
$stmt->execute();
$recentElections = $stmt->fetchAll();

// Recent votes
$stmt = $pdo->prepare("
    SELECT v.*, 
           CONCAT(u.first_name, 
                  CASE WHEN u.middle_name IS NOT NULL AND u.middle_name != '' THEN CONCAT(' ', u.middle_name) ELSE '' END,
                  ' ', u.last_name,
                  CASE WHEN u.suffix IS NOT NULL AND u.suffix != '' THEN CONCAT(' ', u.suffix) ELSE '' END
           ) as voter_name, 
           e.title as election_title, 
           c.name as candidate_name
    FROM votes v
    JOIN users u ON v.user_id = u.id
    JOIN elections e ON v.election_id = e.id
    JOIN candidates c ON v.candidate_id = c.id
    ORDER BY v.vote_time DESC
    LIMIT 10
");
$stmt->execute();
$recentVotes = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <h2><i class="fas fa-tachometer-alt me-2"></i>Admin Dashboard</h2>
        <p class="text-muted">Welcome back, <?php echo htmlspecialchars($_SESSION['user_name']); ?>! Here's your system overview.</p>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="stats-card">
            <div class="stats-number"><?php echo $stats['total_users']; ?></div>
            <div class="stats-label">Registered Users</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stats-card">
            <div class="stats-number"><?php echo $stats['total_elections']; ?></div>
            <div class="stats-label">Total Elections</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stats-card">
            <div class="stats-number"><?php echo $stats['active_elections']; ?></div>
            <div class="stats-label">Active Elections</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stats-card">
            <div class="stats-number"><?php echo $stats['total_votes']; ?></div>
            <div class="stats-label">Total Votes Cast</div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Recent Elections -->
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-vote-yea me-2"></i>Recent Elections</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($recentElections)): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Election</th>
                                <th>Status</th>
                                <th>Candidates</th>
                                <th>Votes</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentElections as $election): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($election['title']); ?></strong><br>
                                    <small class="text-muted">
                                        <?php echo date('M j, Y', strtotime($election['start_date'])); ?> - 
                                        <?php echo date('M j, Y', strtotime($election['end_date'])); ?>
                                    </small>
                                </td>
                                <td>
                                    <?php
                                    $now = new DateTime();
                                    $startDate = new DateTime($election['start_date']);
                                    $endDate = new DateTime($election['end_date']);
                                    
                                    if ($now < $startDate) {
                                        echo '<span class="badge bg-secondary">Upcoming</span>';
                                    } elseif ($now >= $startDate && $now <= $endDate) {
                                        echo '<span class="badge bg-success">Active</span>';
                                    } else {
                                        echo '<span class="badge bg-info">Completed</span>';
                                    }
                                    ?>
                                </td>
                                <td>
                                    <span class="badge bg-primary"><?php echo $election['candidate_count']; ?></span>
                                </td>
                                <td>
                                    <span class="badge bg-success"><?php echo $election['vote_count']; ?></span>
                                </td>
                                <td>
                                    <a href="edit_election.php?id=<?php echo $election['id']; ?>" 
                                       class="btn btn-sm btn-outline-warning">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="election_results.php?id=<?php echo $election['id']; ?>" 
                                       class="btn btn-sm btn-outline-info">
                                        <i class="fas fa-chart-bar"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="text-center py-4">
                    <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                    <p class="text-muted">No elections found.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Recent Votes -->
    <div class="col-lg-4">
        <!-- Recent Votes -->
        <div class="card">
            <div class="card-header">
                <h6><i class="fas fa-clock me-2"></i>Recent Votes</h6>
            </div>
            <div class="card-body">
                <?php if (!empty($recentVotes)): ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($recentVotes as $vote): ?>
                    <div class="list-group-item px-0">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <strong><?php echo htmlspecialchars($vote['voter_name']); ?></strong><br>
                                <small class="text-muted">
                                    Voted for <?php echo htmlspecialchars($vote['candidate_name']); ?>
                                </small>
                            </div>
                            <small class="text-muted">
                                <?php echo date('M j, g:i A', strtotime($vote['vote_time'])); ?>
                            </small>
                        </div>
                        <small class="text-muted">
                            <?php echo htmlspecialchars($vote['election_title']); ?>
                        </small>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="text-center py-3">
                    <i class="fas fa-vote-yea fa-2x text-muted mb-2"></i>
                    <p class="text-muted small">No recent votes</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- System Status -->
<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-server me-2"></i>System Status</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3">
                        <div class="text-center">
                            <i class="fas fa-database fa-2x text-success mb-2"></i>
                            <h6>Database</h6>
                            <span class="badge bg-success">Online</span>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-center">
                            <i class="fas fa-users fa-2x text-primary mb-2"></i>
                            <h6>Active Users</h6>
                            <span class="badge bg-primary"><?php echo $stats['total_users']; ?></span>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-center">
                            <i class="fas fa-vote-yea fa-2x text-warning mb-2"></i>
                            <h6>Active Elections</h6>
                            <span class="badge bg-warning"><?php echo $stats['active_elections']; ?></span>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-center">
                            <i class="fas fa-shield-alt fa-2x text-info mb-2"></i>
                            <h6>Security</h6>
                            <span class="badge bg-info">Secure</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
