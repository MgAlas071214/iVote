<?php
require_once '../config/database.php';
require_once '../includes/session.php';

// Require admin access
requireAdmin();

$pdo = getDBConnection();

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo '<div class="alert alert-danger">Invalid candidate ID.</div>';
    exit;
}

$candidate_id = (int)$_GET['id'];

try {
    // Get candidate details
    $stmt = $pdo->prepare("
        SELECT c.*, e.title as election_title, p.name as position_name 
        FROM candidates c 
        JOIN elections e ON c.election_id = e.id 
        JOIN positions p ON c.position_id = p.id 
        WHERE c.id = ?
    ");
    $stmt->execute([$candidate_id]);
    $candidate = $stmt->fetch();
    
    if (!$candidate) {
        echo '<div class="alert alert-danger">Candidate not found.</div>';
        exit;
    }
    
    // Get all elections for dropdown
    $elections_stmt = $pdo->query("SELECT id, title FROM elections ORDER BY title");
    $elections = $elections_stmt->fetchAll();
    
    // Get positions for current election
    $positions_stmt = $pdo->prepare("SELECT id, name FROM positions WHERE election_id = ? ORDER BY display_order");
    $positions_stmt->execute([$candidate['election_id']]);
    $positions = $positions_stmt->fetchAll();
    
} catch (PDOException $e) {
    echo '<div class="alert alert-danger">Database error: ' . htmlspecialchars($e->getMessage()) . '</div>';
    exit;
}
?>

<form id="editCandidateForm" method="POST" action="update_candidate.php" enctype="multipart/form-data">
    <input type="hidden" name="candidate_id" value="<?php echo $candidate['id']; ?>">
    
    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <label for="candidate_name" class="form-label">Candidate Name <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="candidate_name" name="name" 
                       value="<?php echo htmlspecialchars($candidate['name']); ?>" required>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="mb-3">
                <label for="college" class="form-label">College <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="college" name="college" 
                       value="<?php echo htmlspecialchars($candidate['college']); ?>" required>
            </div>
        </div>
    </div>
    
    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <label for="year_section" class="form-label">Year & Section <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="year_section" name="year_section" 
                       value="<?php echo htmlspecialchars($candidate['year_section']); ?>" required>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="mb-3">
                <label for="election_id" class="form-label">Election <span class="text-danger">*</span></label>
                <select class="form-select" id="election_id" name="election_id" required onchange="loadPositions()">
                    <option value="">Select Election</option>
                    <?php foreach ($elections as $election): ?>
                        <option value="<?php echo $election['id']; ?>" 
                                <?php echo ($election['id'] == $candidate['election_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($election['title']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>
    
    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <label for="position_id" class="form-label">Position <span class="text-danger">*</span></label>
                <select class="form-select" id="position_id" name="position_id" required>
                    <option value="">Select Position</option>
                    <?php foreach ($positions as $position): ?>
                        <option value="<?php echo $position['id']; ?>" 
                                <?php echo ($position['id'] == $candidate['position_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($position['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="mb-3">
                <label for="photo" class="form-label">Photo</label>
                <input type="file" class="form-control" id="photo" name="photo" accept="image/*">
                <small class="form-text text-muted">Leave empty to keep current photo</small>
                <?php if ($candidate['photo']): ?>
                    <div class="mt-2">
                        <img src="../uploads/candidates/<?php echo htmlspecialchars($candidate['photo']); ?>" 
                             alt="Current photo" class="img-thumbnail" style="max-width: 100px;">
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="mb-3">
        <label for="platform" class="form-label">Platform</label>
        <textarea class="form-control" id="platform" name="platform" rows="4" 
                  placeholder="Enter candidate's platform..."><?php echo htmlspecialchars($candidate['platform']); ?></textarea>
    </div>
    
    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">
            <i class="fas fa-save"></i> Update Candidate
        </button>
    </div>
</form>

<script>
// Load positions based on selected election
function loadPositions() {
    const electionId = document.getElementById('election_id').value;
    const positionSelect = document.getElementById('position_id');
    
    // Clear current options
    positionSelect.innerHTML = '<option value="">Loading...</option>';
    
    if (electionId) {
        fetch(`get_positions.php?election_id=${electionId}`)
            .then(response => response.json())
            .then(data => {
                positionSelect.innerHTML = '<option value="">Select Position</option>';
                data.forEach(position => {
                    const option = document.createElement('option');
                    option.value = position.id;
                    option.textContent = position.name;
                    positionSelect.appendChild(option);
                });
            })
            .catch(error => {
                console.error('Error loading positions:', error);
                positionSelect.innerHTML = '<option value="">Error loading positions</option>';
            });
    } else {
        positionSelect.innerHTML = '<option value="">Select Position</option>';
    }
}

// Handle form submission
document.getElementById('editCandidateForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const form = this;
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    
    // Show SweetAlert2 confirmation dialog
    Swal.fire({
        title: 'Confirm Update',
        text: 'Are you sure you want to update this candidate?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, update it!',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            // User confirmed, proceed with the update
            
            // Show loading state
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status"></span> Updating...';
            submitBtn.disabled = true;
            
            // Submit form data
            const formData = new FormData(form);
            
            fetch('update_candidate.php', {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: formData
            })
    .then(response => {
        // Check if response is ok
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            // Show success message
            const alertDiv = document.createElement('div');
            alertDiv.className = 'alert alert-success alert-dismissible fade show';
            alertDiv.innerHTML = `
                <strong>Success!</strong> ${data.message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            
            // Insert alert at the top of the modal body
            const modalBody = document.querySelector('#editCandidateModal .modal-body');
            modalBody.insertBefore(alertDiv, modalBody.firstChild);
            
            // Close modal after 2 seconds and reload page
            setTimeout(() => {
                bootstrap.Modal.getInstance(document.getElementById('editCandidateModal')).hide();
                location.reload();
            }, 2000);
        } else {
            // Show error message
            const alertDiv = document.createElement('div');
            alertDiv.className = 'alert alert-danger alert-dismissible fade show';
            alertDiv.innerHTML = `
                <strong>Error!</strong> ${data.message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            
            // Insert alert at the top of the modal body
            const modalBody = document.querySelector('#editCandidateModal .modal-body');
            modalBody.insertBefore(alertDiv, modalBody.firstChild);
            
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }
    })
    .catch(error => {
        console.error('Error:', error);
        
        // Show error message
        const alertDiv = document.createElement('div');
        alertDiv.className = 'alert alert-danger alert-dismissible fade show';
        alertDiv.innerHTML = `
            <strong>Error!</strong> An error occurred while updating the candidate. Please try again.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        
        // Insert alert at the top of the modal body
        const modalBody = document.querySelector('#editCandidateModal .modal-body');
        modalBody.insertBefore(alertDiv, modalBody.firstChild);
        
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
    });
        }
        // If user cancels, do nothing - the dialog will close automatically
    });
});
</script>