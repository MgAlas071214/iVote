<?php
// Set timezone to ensure consistent date/time handling
date_default_timezone_set('Asia/Manila');

require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/security.php';
require_once '../includes/election_status_updater.php';
require_once '../includes/election_access_control.php';

// Require login
requireLogin();

// Generate CSRF token for security
$csrf_token = generateCSRFToken();

// Auto-update election statuses
updateElectionStatuses();

$pdo = getDBConnection();
$userId = $_SESSION['user_id'];

// Get current user data for access control
$currentUser = getCurrentUser();
if (!$currentUser) {
    header('Location: ../login.php');
    exit();
}

// Get recent elections with access control
$hasAccessControlColumns = hasElectionAccessControlColumns($pdo);

if ($hasAccessControlColumns) {
    // Get all accessible elections first, then limit in PHP (using new ordering)
    $allRecentElections = getAccessibleElections($pdo, $currentUser, ["e.status IN (?, ?)"], ['active', 'completed']);
    $recentElections = array_slice($allRecentElections, 0, 5);
} else {
    // Fallback: show all elections if access control columns don't exist
    $stmt = $pdo->prepare("
        SELECT e.*, 
               COUNT(c.id) as candidate_count,
               CASE WHEN v.id IS NOT NULL THEN 1 ELSE 0 END as has_voted
        FROM elections e
        LEFT JOIN candidates c ON e.id = c.election_id
        LEFT JOIN votes v ON v.election_id = e.id AND v.user_id = ?
        WHERE e.status IN ('active', 'completed')
        GROUP BY e.id
        ORDER BY 
            CASE 
                WHEN e.status = 'active' THEN 1
                WHEN e.status = 'completed' THEN 2
                ELSE 3
            END ASC,
            e.end_date DESC,
            e.start_date DESC
        LIMIT 5
    ");
    $stmt->execute([$userId]);
    $recentElections = $stmt->fetchAll();
}

// Get filter parameters
$status = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';
$error = $_GET['error'] ?? '';

// Handle error messages
$errorMessage = '';
if ($error === 'passkey_required') {
    $errorMessage = 'This election requires a passkey. Please use the "Vote Now" button below and enter the passkey when prompted.';
} elseif ($error === 'invalid_passkey') {
    $errorMessage = 'Invalid passkey provided. Please use the "Vote Now" button and enter the correct passkey.';
}

// Pagination settings
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$perPage = 12;
$offset = ($page - 1) * $perPage;

// Build filter conditions
$whereConditions = [];
$filterParams = [];

if ($status) {
    $whereConditions[] = "e.status = ?";
    $filterParams[] = $status;
}

if ($search) {
    $whereConditions[] = "(e.title LIKE ? OR e.description LIKE ?)";
    $filterParams[] = "%$search%";
    $filterParams[] = "%$search%";
}

// Check if elections table has required columns for access control
$hasAccessControlColumns = hasElectionAccessControlColumns($pdo);

// Get total count for pagination
$countWhereClause = '';
if (!empty($whereConditions)) {
    $countWhereClause = 'WHERE ' . implode(' AND ', $whereConditions);
}

$countSql = "SELECT COUNT(DISTINCT e.id) as total FROM elections e $countWhereClause";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($filterParams);
$totalElections = $countStmt->fetch()['total'];
$totalPages = ceil($totalElections / $perPage);

if ($hasAccessControlColumns) {
    // Use centralized access control function
    $elections = getAccessibleElections($pdo, $currentUser, $whereConditions, $filterParams);
} else {
    // Fallback: show all elections if access control columns don't exist
    $whereClause = !empty($whereConditions) ? 'AND ' . implode(' AND ', $whereConditions) : '';
    
    $sql = "
        SELECT e.*, 
               COUNT(c.id) as candidate_count,
               CASE WHEN v.id IS NOT NULL THEN 1 ELSE 0 END as has_voted
        FROM elections e
        LEFT JOIN candidates c ON e.id = c.election_id
        LEFT JOIN votes v ON v.election_id = e.id AND v.user_id = ?
        WHERE 1=1 $whereClause
        GROUP BY e.id
        ORDER BY 
            CASE 
                WHEN e.status = 'active' THEN 1
                WHEN e.status = 'completed' THEN 2
                WHEN e.status = 'upcoming' THEN 3
                ELSE 4
            END ASC,
            e.end_date DESC,
            e.start_date DESC
        LIMIT ? OFFSET ?
    ";
    
    $params = array_merge([$userId], $filterParams, [$perPage, $offset]);
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $elections = $stmt->fetchAll();
}

$pageTitle = "Elections";
$isUser = true;
include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <h2><i class="fas fa-vote-yea me-2"></i>Elections</h2>
        <p class="text-muted">Browse and participate in available elections.</p>
    </div>
</div>

<!-- Recent Elections -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-history me-2"></i>Recent Elections</h5>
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
                                <th>Your Vote</th>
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
                                    <span class="badge bg-primary"><?php echo $election['candidate_count']; ?> candidates</span>
                                </td>
                                <td>
                                    <?php if ($election['has_voted']): ?>
                                        <span class="badge bg-success">Voted</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning">Not Voted</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!$election['has_voted'] && $election['status'] === 'active' && $now >= $startDate && $now <= $endDate): ?>
                                        <a href="#" data-election-id="<?php echo $election['id']; ?>" 
                           class="btn btn-sm btn-primary" onclick="requestPasskey(this)">
                            <i class="fas fa-vote-yea"></i>
                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="text-center py-4">
                    <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                    <p class="text-muted">No recent elections found.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">        
        <?php if ($errorMessage): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i>
            <?php echo htmlspecialchars($errorMessage); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Filters -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <label for="search" class="form-label">Search Elections</label>
                        <input type="text" class="form-control" id="search" name="search" 
                               value="<?php echo htmlspecialchars($search); ?>" 
                               placeholder="Search by title or description...">
                    </div>
                    <div class="col-md-3">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status">
                            <option value="">All Status</option>
                            <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                            <option value="completed" <?php echo $status === 'completed' ? 'selected' : ''; ?>>Completed</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">&nbsp;</label>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search me-2"></i>Filter
                            </button>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">&nbsp;</label>
                        <div class="d-grid">
                            <a href="elections.php" class="btn btn-outline-secondary">
                                <i class="fas fa-times me-2"></i>Clear
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Elections Grid -->
<div class="row">
    <?php if (!empty($elections)): ?>
        <?php foreach ($elections as $election): ?>
        <div class="col-md-6 col-lg-4 mb-4">
            <div class="card election-card h-100" 
                 data-start-date="<?php echo $election['start_date']; ?>"
                 data-end-date="<?php echo $election['end_date']; ?>">
                <div class="card-header">
                    <h6 class="card-title mb-0"><?php echo htmlspecialchars($election['title']); ?></h6>
                </div>
                <div class="card-body">
                    <p class="card-text"><?php echo htmlspecialchars($election['description']); ?></p>
                    
                    <div class="row mb-3">
                        <div class="col-6">
                            <small class="text-muted">Start Date</small><br>
                            <strong><?php echo date('M j, Y', strtotime($election['start_date'])); ?></strong>
                        </div>
                        <div class="col-6">
                            <small class="text-muted">End Date</small><br>
                            <strong><?php echo date('M j, Y', strtotime($election['end_date'])); ?></strong>
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="badge bg-primary"><?php echo $election['candidate_count']; ?> candidates</span>
                        <?php
                        try {
                            $now = new DateTime();
                            $startDate = new DateTime($election['start_date']);
                            $endDate = new DateTime($election['end_date']);
                            
                            // Real-time status calculation with error handling
                            if ($now < $startDate) {
                                echo '<span class="election-status status-inactive">Upcoming</span>';
                                $isActive = false;
                            } elseif ($now >= $startDate && $now <= $endDate) {
                                echo '<span class="election-status status-active">Active</span>';
                                $isActive = true;
                            } else {
                                echo '<span class="election-status status-completed">Completed</span>';
                                $isActive = false;
                            }
                        } catch (Exception $e) {
                            // Fallback to database status if date parsing fails
                            $dbStatus = strtolower($election['status'] ?? 'inactive');
                            if ($dbStatus === 'active') {
                                echo '<span class="election-status status-active">Active</span>';
                                $isActive = true;
                            } elseif ($dbStatus === 'completed') {
                                echo '<span class="election-status status-completed">Completed</span>';
                                $isActive = false;
                            } else {
                                echo '<span class="election-status status-inactive">Upcoming</span>';
                                $isActive = false;
                            }
                            error_log("Election date parsing error for election ID {$election['id']}: " . $e->getMessage());
                        }
                        ?>
                    </div>
                    
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <small class="text-muted">Your Vote Status:</small>
                        <?php if ($election['has_voted']): ?>
                            <span class="badge bg-success">Voted</span>
                        <?php else: ?>
                            <span class="badge bg-warning">Not Voted</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="card-footer">
                    <div class="d-grid gap-2">
                        <?php if (!$election['has_voted'] && isset($isActive) && $isActive): ?>
                            <button type="button" 
                                    class="btn btn-primary btn-sm vote-now-btn" 
                                    data-election-id="<?php echo $election['id']; ?>"
                                    data-election-title="<?php echo htmlspecialchars($election['title']); ?>">
                                <i class="fas fa-vote-yea me-1"></i>Vote Now
                            </button>
                        <?php elseif ($election['has_voted']): ?>
                            <button class="btn btn-outline-success btn-sm" disabled>
                                <i class="fas fa-check me-1"></i>Already Voted
                            </button>
                        <?php elseif ($now > $endDate): ?>
                            <a href="election_results.php?id=<?php echo $election['id']; ?>" 
                               class="btn btn-info btn-sm">
                                <i class="fas fa-chart-bar me-1"></i>View Results
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="col-12">
            <div class="card">
                <div class="card-body text-center py-5">
                    <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">No Elections Found</h5>
                    <p class="text-muted">
                        <?php if ($search || $status): ?>
                            No elections match your current filters. Try adjusting your search criteria.
                        <?php else: ?>
                            There are currently no elections available. Check back later for new elections.
                        <?php endif; ?>
                    </p>
                    <?php if ($search || $status): ?>
                        <a href="elections.php" class="btn btn-primary">
                            <i class="fas fa-times me-2"></i>Clear Filters
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Pagination -->
<?php if ($totalPages > 1): ?>
<div class="row">
    <div class="col-12">
        <nav aria-label="Elections pagination">
            <ul class="pagination justify-content-center">
                <?php if ($page > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?php echo $page - 1; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>">Previous</a>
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
                        <a class="page-link" href="?page=1<?php echo $status ? '&status=' . urlencode($status) : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>">1</a>
                    </li>
                    <?php if ($startPage > 2): ?>
                        <li class="page-item disabled"><span class="page-link">...</span></li>
                    <?php endif; ?>
                <?php endif; ?>
                
                <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                    <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $i; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>"><?php echo $i; ?></a>
                    </li>
                <?php endfor; ?>
                
                <?php if ($endPage < $totalPages): ?>
                    <?php if ($endPage < $totalPages - 1): ?>
                        <li class="page-item disabled"><span class="page-link">...</span></li>
                    <?php endif; ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?php echo $totalPages; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>"><?php echo $totalPages; ?></a>
                    </li>
                <?php endif; ?>
                
                <?php if ($page < $totalPages): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?php echo $page + 1; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>">Next</a>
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

<!-- Passkey Verification Modal -->
<div class="modal fade" id="passkeyModal" tabindex="-1" aria-labelledby="passkeyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="passkeyModalLabel">
                    <i class="fas fa-key me-2"></i>Election Passkey Required
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="text-center mb-4">
                    <i class="fas fa-shield-alt fa-3x text-primary mb-3"></i>
                    <h6 class="fw-bold" id="electionTitle">Election Title</h6>
                    <p class="text-muted">Please enter the passkey to access this election</p>
                </div>
                
                <form id="passkeyForm">
                    <div class="mb-3">
                        <label for="passkey" class="form-label fw-semibold">
                            <i class="fas fa-lock me-1"></i>Passkey
                        </label>
                        <input type="password" 
                               class="form-control form-control-lg" 
                               id="passkey" 
                               name="passkey" 
                               placeholder="Enter election passkey"
                               required
                               autocomplete="off">
                        <div class="invalid-feedback" id="passkeyError"></div>
                    </div>
                    
                    <div class="alert alert-info d-flex align-items-center" role="alert">
                        <i class="fas fa-info-circle me-2"></i>
                        <small>The passkey is provided by your election administrator</small>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times me-1"></i>Cancel
                </button>
                <button type="button" class="btn btn-primary" id="verifyPasskey">
                    <i class="fas fa-check me-1"></i>Verify & Vote
                </button>
            </div>
        </div>
    </div>
</div>

<script>
// Global variable to store current election ID
let currentElectionId = null;

// Request Passkey Function for Recent Elections
function requestPasskey(element) {
    const electionId = element.getAttribute('data-election-id');
    const electionTitle = element.closest('tr').querySelector('strong').textContent;
    
    // Set the current election data
    currentElectionId = electionId;
    document.getElementById('electionTitle').textContent = electionTitle;
    
    // Reset form
    document.getElementById('passkeyForm').reset();
    document.getElementById('passkey').classList.remove('is-invalid');
    document.getElementById('passkeyError').textContent = '';
    
    // Show modal
    const passkeyModal = new bootstrap.Modal(document.getElementById('passkeyModal'));
    passkeyModal.show();
    
    // Focus on passkey input after modal is shown
    setTimeout(() => {
        document.getElementById('passkey').focus();
    }, 500);
}

// Passkey Modal Functionality
document.addEventListener('DOMContentLoaded', function() {
    const passkeyModal = new bootstrap.Modal(document.getElementById('passkeyModal'));
    const passkeyForm = document.getElementById('passkeyForm');
    const passkeyInput = document.getElementById('passkey');
    const passkeyError = document.getElementById('passkeyError');
    const verifyBtn = document.getElementById('verifyPasskey');
    const electionTitle = document.getElementById('electionTitle');
    
    // Handle Vote Now button clicks
    document.querySelectorAll('.vote-now-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            currentElectionId = this.dataset.electionId;
            electionTitle.textContent = this.dataset.electionTitle;
            
            // Reset form
            passkeyForm.reset();
            passkeyInput.classList.remove('is-invalid');
            passkeyError.textContent = '';
            
            // Show modal
            passkeyModal.show();
            
            // Focus on passkey input after modal is shown
            setTimeout(() => {
                passkeyInput.focus();
            }, 500);
        });
    });
    
    // Handle passkey verification
    verifyBtn.addEventListener('click', function() {
        const passkey = passkeyInput.value.trim();
        
        if (!passkey) {
            showPasskeyError('Please enter the passkey');
            return;
        }
        
        // Show loading state
        verifyBtn.disabled = true;
        verifyBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Verifying...';
        
        // Verify passkey via AJAX
        fetch('verify_passkey.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            credentials: 'include',
            body: JSON.stringify({
                election_id: currentElectionId,
                passkey: passkey,
                csrf_token: '<?php echo $csrf_token; ?>'
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Redirect to voting page
                window.location.href = `vote.php?election_id=${currentElectionId}&passkey=${encodeURIComponent(passkey)}`;
            } else {
                showPasskeyError(data.message || 'Invalid passkey. Please try again.');
                resetVerifyButton();
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showPasskeyError('An error occurred. Please try again.');
            resetVerifyButton();
        });
    });
    
    // Handle Enter key in passkey input
    passkeyInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            verifyBtn.click();
        }
    });
    
    // Clear error when user starts typing
    passkeyInput.addEventListener('input', function() {
        if (this.classList.contains('is-invalid')) {
            this.classList.remove('is-invalid');
            passkeyError.textContent = '';
        }
    });
    
    function showPasskeyError(message) {
        passkeyInput.classList.add('is-invalid');
        passkeyError.textContent = message;
    }
    
    function resetVerifyButton() {
        verifyBtn.disabled = false;
        verifyBtn.innerHTML = '<i class="fas fa-check me-1"></i>Verify & Vote';
    }
});
</script>

<?php include '../includes/footer.php'; ?>
