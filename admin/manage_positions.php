<?php
require_once '../config/database.php';
require_once '../includes/session.php';

// Require admin access
requireAdmin();

$error = '';
$success = '';

// Get election ID from URL
$electionId = filter_var($_GET['election_id'] ?? 0, FILTER_VALIDATE_INT);

if (!$electionId) {
    $_SESSION['error'] = "No election ID provided.";
    header('Location: elections.php');
    exit();
}

$pdo = getDBConnection();

// Get election details
$stmt = $pdo->prepare("SELECT * FROM elections WHERE id = ?");
$stmt->execute([$electionId]);
$election = $stmt->fetch();

if (!$election) {
    $_SESSION['error'] = "Election not found.";
    header('Location: elections.php');
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_positions'])) {
        $positions = $_POST['positions'] ?? [];
        
        try {
            $pdo->beginTransaction();
            
            foreach ($positions as $positionId => $positionData) {
                $name = trim($positionData['name'] ?? '');
                $description = trim($positionData['description'] ?? '');
                $maxVotes = filter_var($positionData['max_votes'] ?? 1, FILTER_VALIDATE_INT);
                $displayOrder = filter_var($positionData['display_order'] ?? 1, FILTER_VALIDATE_INT);
                
                if (empty($name) || $maxVotes < 1 || $displayOrder < 1) {
                    throw new Exception('Invalid position data provided.');
                }
                
                $stmt = $pdo->prepare("
                    UPDATE positions 
                    SET name = ?, description = ?, max_votes = ?, display_order = ?
                    WHERE id = ? AND election_id = ?
                ");
                $stmt->execute([$name, $description, $maxVotes, $displayOrder, $positionId, $electionId]);
            }
            
            $pdo->commit();
            $success = 'Positions updated successfully!';
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Failed to update positions: ' . $e->getMessage();
        }
    } elseif (isset($_POST['add_position'])) {
        $name = trim($_POST['new_name'] ?? '');
        $description = trim($_POST['new_description'] ?? '');
        $maxVotes = filter_var($_POST['new_max_votes'] ?? 1, FILTER_VALIDATE_INT);
        $displayOrder = filter_var($_POST['new_display_order'] ?? 1, FILTER_VALIDATE_INT);
        
        if (empty($name) || $maxVotes < 1 || $displayOrder < 1) {
            $error = 'Please fill in all required fields with valid values.';
        } else {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO positions (election_id, name, description, max_votes, display_order)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([$electionId, $name, $description, $maxVotes, $displayOrder]);
                $success = 'Position added successfully!';
            } catch (PDOException $e) {
                $error = 'Failed to add position: ' . $e->getMessage();
            }
        }
    }
}

// Get all positions for this election
$stmt = $pdo->prepare("
    SELECT p.*, COUNT(c.id) as candidate_count
    FROM positions p
    LEFT JOIN candidates c ON p.id = c.position_id
    WHERE p.election_id = ?
    GROUP BY p.id
    ORDER BY p.display_order
");
$stmt->execute([$electionId]);
$positions = $stmt->fetchAll();

$pageTitle = "Manage Positions - " . $election['title'];
$isAdmin = true;
include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2><i class="fas fa-cogs me-2"></i>Manage Positions</h2>
                <p class="text-muted">Configure positions and winner counts for: <?php echo htmlspecialchars($election['title']); ?></p>
            </div>
            <a href="elections.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-2"></i>Back to Elections
            </a>
        </div>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
<?php endif; ?>

<!-- Current Positions -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-list me-2"></i>Current Positions</h5>
            </div>
            <div class="card-body">
                <?php if (empty($positions)): ?>
                    <div class="text-center py-4">
                        <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No positions configured for this election yet.</p>
                    </div>
                <?php else: ?>
                    <form method="POST">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Order</th>
                                        <th>Position Name</th>
                                        <th>Description</th>
                                        <th>Max Winners</th>
                                        <th>Candidates</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($positions as $position): ?>
                                        <tr>
                                            <td>
                                                <input type="number" 
                                                       class="form-control form-control-sm" 
                                                       name="positions[<?php echo $position['id']; ?>][display_order]" 
                                                       value="<?php echo $position['display_order']; ?>" 
                                                       min="1" style="width: 80px;">
                                            </td>
                                            <td>
                                                <input type="text" 
                                                       class="form-control form-control-sm" 
                                                       name="positions[<?php echo $position['id']; ?>][name]" 
                                                       value="<?php echo htmlspecialchars($position['name']); ?>" 
                                                       required>
                                            </td>
                                            <td>
                                                <textarea class="form-control form-control-sm" 
                                                          name="positions[<?php echo $position['id']; ?>][description]" 
                                                          rows="2"><?php echo htmlspecialchars($position['description']); ?></textarea>
                                            </td>
                                            <td>
                                                <input type="number" 
                                                       class="form-control form-control-sm" 
                                                       name="positions[<?php echo $position['id']; ?>][max_votes]" 
                                                       value="<?php echo $position['max_votes']; ?>" 
                                                       min="1" max="20" style="width: 80px;">
                                                <small class="text-muted">Winners</small>
                                            </td>
                                            <td>
                                                <span class="badge bg-info"><?php echo $position['candidate_count']; ?></span>
                                            </td>
                                            <td>
                                                <a href="add_candidate.php?election_id=<?php echo $electionId; ?>&position_id=<?php echo $position['id']; ?>" 
                                                   class="btn btn-sm btn-outline-primary" title="Add Candidate">
                                                    <i class="fas fa-user-plus"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="d-flex justify-content-between mt-3">
                            <button type="submit" name="update_positions" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Update All Positions
                            </button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Add New Position -->
<div class="row mt-4">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-plus me-2"></i>Add New Position</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="new_name" class="form-label">Position Name *</label>
                            <input type="text" class="form-control" id="new_name" name="new_name" required>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="new_max_votes" class="form-label">Max Winners *</label>
                            <input type="number" class="form-control" id="new_max_votes" name="new_max_votes" 
                                   value="1" min="1" max="20" required>
                            <small class="text-muted">Number of winners for this position</small>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="new_display_order" class="form-label">Display Order *</label>
                            <input type="number" class="form-control" id="new_display_order" name="new_display_order" 
                                   value="<?php echo count($positions) + 1; ?>" min="1" required>
                        </div>
                        <div class="col-12 mb-3">
                            <label for="new_description" class="form-label">Description</label>
                            <textarea class="form-control" id="new_description" name="new_description" 
                                      rows="3" placeholder="Describe the role and responsibilities..."></textarea>
                        </div>
                    </div>
                    
                    <button type="submit" name="add_position" class="btn btn-success">
                        <i class="fas fa-plus me-2"></i>Add Position
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h6><i class="fas fa-info-circle me-2"></i>Position Examples</h6>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <strong>Class SC:</strong>
                    <ul class="small mb-2">
                        <li>Mayor (1 winner)</li>
                        <li>Vice Mayor (1 winner)</li>
                        <li>Councilors (10 winners)</li>
                    </ul>
                </div>
                
                <div class="mb-3">
                    <strong>College Department:</strong>
                    <ul class="small mb-2">
                        <li>Governor (1 winner)</li>
                        <li>Vice Governor (1 winner)</li>
                        <li>Board Members (8 winners)</li>
                    </ul>
                </div>
                
                <div class="mb-3">
                    <strong>CSC:</strong>
                    <ul class="small mb-2">
                        <li>President (1 winner)</li>
                        <li>Vice President (1 winner)</li>
                        <li>Senators (12 winners)</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Auto-save functionality
document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('form');
    const inputs = form.querySelectorAll('input, textarea');
    
    // Add change listeners to highlight modified fields
    inputs.forEach(input => {
        input.addEventListener('change', function() {
            this.classList.add('border-warning');
        });
    });
    
    // Form validation
    form.addEventListener('submit', function(e) {
        const maxVotesInputs = document.querySelectorAll('input[name*="[max_votes]"]');
        let hasError = false;
        
        maxVotesInputs.forEach(input => {
            const value = parseInt(input.value);
            if (value < 1 || value > 20) {
                input.classList.add('is-invalid');
                hasError = true;
            } else {
                input.classList.remove('is-invalid');
            }
        });
        
        if (hasError) {
            e.preventDefault();
            alert('Please ensure all max winners values are between 1 and 20.');
        }
    });
});
</script>

<?php include '../includes/footer.php'; ?>