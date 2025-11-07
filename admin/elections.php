<?php
require_once '../config/database.php';
require_once '../includes/session.php';

// Require admin access
requireAdmin();

$pdo = getDBConnection();

// Handle delete action
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $electionId = $_GET['delete'];
    
    // Check if election has votes
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM votes WHERE election_id = ?");
    $stmt->execute([$electionId]);
    $voteCount = $stmt->fetch()['count'];
    
    if ($voteCount > 0) {
        $error = "Cannot delete election with existing votes.";
    } else {
        $stmt = $pdo->prepare("DELETE FROM elections WHERE id = ?");
        if ($stmt->execute([$electionId])) {
            $success = "Election deleted successfully.";
        } else {
            $error = "Failed to delete election.";
        }
    }
}

// Pagination settings
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

// Get total count for pagination
$countStmt = $pdo->prepare("SELECT COUNT(*) as total FROM elections");
$countStmt->execute();
$totalElections = $countStmt->fetch()['total'];
$totalPages = ceil($totalElections / $perPage);

// Get elections with statistics and pagination
$stmt = $pdo->prepare("
    SELECT e.*, 
           COUNT(c.id) as candidate_count,
           COUNT(v.id) as vote_count
    FROM elections e
    LEFT JOIN candidates c ON e.id = c.election_id
    LEFT JOIN votes v ON e.id = v.election_id
    GROUP BY e.id
    ORDER BY e.created_at DESC
    LIMIT ? OFFSET ?
");
$stmt->execute([$perPage, $offset]);
$elections = $stmt->fetchAll();

$pageTitle = "Manage Elections";
$isAdmin = true;
include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center">
            <h2><i class="fas fa-vote-yea me-2"></i>Manage Elections</h2>
            <a href="create_election.php" class="btn btn-primary">
                <i class="fas fa-plus me-2"></i>Create Election
            </a>
        </div>
        <p class="text-muted">Create and manage elections in the system.</p>
    </div>
</div>

<?php if (isset($error)): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<?php if (isset($success)): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
<?php endif; ?>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-list me-2"></i>All Elections</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($elections)): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Status</th>
                                <th>Date Range</th>
                                <th>Candidates</th>
                                <th>Votes</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($elections as $election): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($election['title']); ?></strong><br>
                                    <small class="text-muted"><?php echo htmlspecialchars($election['description']); ?></small>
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
                                    <small>
                                        <?php echo date('M j, Y', strtotime($election['start_date'])); ?><br>
                                        to <?php echo date('M j, Y', strtotime($election['end_date'])); ?>
                                    </small>
                                </td>
                                <td>
                                    <span class="badge bg-primary"><?php echo $election['candidate_count']; ?></span>
                                </td>
                                <td>
                                    <span class="badge bg-success"><?php echo $election['vote_count']; ?></span>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <a href="edit_election.php?id=<?php echo $election['id']; ?>" 
                                           class="btn btn-sm btn-outline-warning" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="manage_candidates.php?election_id=<?php echo $election['id']; ?>" 
                                           class="btn btn-sm btn-outline-info" title="Manage Candidates">
                                            <i class="fas fa-users"></i>
                                        </a>
                                        <a href="election_results.php?id=<?php echo $election['id']; ?>" 
                                           class="btn btn-sm btn-outline-success" title="View Results">
                                            <i class="fas fa-chart-bar"></i>
                                        </a>
                                        <?php if ($election['vote_count'] == 0): ?>
                                        <button type="button" class="btn btn-sm btn-outline-danger" 
                                                data-bs-toggle="modal" data-bs-target="#deleteModal"
                                                data-election-id="<?php echo $election['id']; ?>"
                                                data-election-title="<?php echo htmlspecialchars($election['title']); ?>"
                                                title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                <div class="card-footer">
                    <nav aria-label="Elections pagination">
                        <ul class="pagination justify-content-center mb-0">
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
                <?php endif; ?>
                <?php else: ?>
                <div class="text-center py-5">
                    <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">No Elections Found</h5>
                    <p class="text-muted">Create your first election to get started.</p>
                    <a href="create_election.php" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>Create Election
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Election Statistics -->
<?php if (!empty($elections)): ?>
<div class="row mt-4">
    <div class="col-md-3">
        <div class="card text-center">
            <div class="card-body">
                <i class="fas fa-calendar fa-2x text-primary mb-2"></i>
                <h5><?php echo count($elections); ?></h5>
                <p class="text-muted mb-0">Total Elections</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center">
            <div class="card-body">
                <i class="fas fa-play fa-2x text-success mb-2"></i>
                <h5><?php echo count(array_filter($elections, function($e) {
                    $now = new DateTime();
                    $start = new DateTime($e['start_date']);
                    $end = new DateTime($e['end_date']);
                    return $now >= $start && $now <= $end;
                })); ?></h5>
                <p class="text-muted mb-0">Active Elections</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center">
            <div class="card-body">
                <i class="fas fa-users fa-2x text-info mb-2"></i>
                <h5><?php echo array_sum(array_column($elections, 'candidate_count')); ?></h5>
                <p class="text-muted mb-0">Total Candidates</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center">
            <div class="card-body">
                <i class="fas fa-vote-yea fa-2x text-warning mb-2"></i>
                <h5><?php echo array_sum(array_column($elections, 'vote_count')); ?></h5>
                <p class="text-muted mb-0">Total Votes</p>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="deleteModalLabel">
                    <i class="fas fa-exclamation-triangle me-2"></i>Confirm Deletion
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                 <div class="d-flex flex-column align-items-center">
                     <i class="fas fa-trash-alt fa-4x text-danger mb-4"></i>
                     <h5 class="mb-3 fw-bold">Are you sure you want to delete this election?</h5>
                     <p class="text-muted mb-3">Election: <strong id="electionTitle" class="text-dark"></strong></p>
                     <div class="alert alert-warning d-flex align-items-center justify-content-center w-100">
                         <i class="fas fa-exclamation-circle me-2"></i>
                         <span><strong>Warning:</strong> This action cannot be undone.</span>
                     </div>
                 </div>
             </div>
            <div class="modal-footer justify-content-center">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times me-2"></i>Cancel
                </button>
                <form id="deleteForm" method="GET" style="display: inline;">
                    <input type="hidden" name="delete" id="deleteElectionId">
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-trash me-2"></i>Delete Election
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
/* Modal Enhancements */
.modal.show {
    display: flex !important;
    align-items: center;
    justify-content: center;
}

.modal-dialog-centered {
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 100vh;
    margin: 0;
}

.modal-content {
    border: none;
    border-radius: 15px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
    max-width: 500px;
    width: 90%;
}

.modal-header {
    border-radius: 15px 15px 0 0;
    border-bottom: none;
    padding: 1.5rem;
}

.modal-body {
    padding: 2rem;
}

.modal-footer {
    border-top: none;
    padding: 1.5rem;
    border-radius: 0 0 15px 15px;
}

/* Responsive adjustments */
@media (max-width: 576px) {
    .modal-dialog-centered {
        min-height: 100vh;
        padding: 1rem;
    }
    
    .modal-content {
        width: 100%;
        max-width: none;
    }
    
    .modal-body {
        padding: 1.5rem;
    }
    
    .modal-footer {
        padding: 1rem;
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .modal-footer .btn {
        width: 100%;
    }
}

/* Animation enhancements */
.modal.fade .modal-dialog {
    transform: scale(0.8);
    transition: transform 0.3s ease-out;
}

.modal.show .modal-dialog {
    transform: scale(1);
}
</style>

<script>
// Delete Modal Functionality
document.addEventListener('DOMContentLoaded', function() {
    const deleteModal = document.getElementById('deleteModal');
    const deleteForm = document.getElementById('deleteForm');
    const electionTitle = document.getElementById('electionTitle');
    const deleteElectionId = document.getElementById('deleteElectionId');
    
    deleteModal.addEventListener('show.bs.modal', function(event) {
        const button = event.relatedTarget;
        const electionId = button.getAttribute('data-election-id');
        const title = button.getAttribute('data-election-title');
        
        electionTitle.textContent = title;
        deleteElectionId.value = electionId;
    });
    
    // Add loading state to delete button
    deleteForm.addEventListener('submit', function() {
        const submitBtn = this.querySelector('button[type="submit"]');
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Deleting...';
        submitBtn.disabled = true;
    });
});
</script>

<?php include '../includes/footer.php'; ?>
