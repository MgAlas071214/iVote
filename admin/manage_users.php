<?php
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/security.php';

// Require admin access
requireAdmin();

$pdo = getDBConnection();

// Build query with filters
$whereConditions = [];
$params = [];

if (isset($_GET['role']) && !empty($_GET['role'])) {
    $whereConditions[] = "role = ?";
    $params[] = $_GET['role'];
}

if (isset($_GET['college']) && !empty($_GET['college'])) {
    $whereConditions[] = "college = ?";
    $params[] = $_GET['college'];
}

if (isset($_GET['has_voted']) && $_GET['has_voted'] !== '') {
    $whereConditions[] = "has_voted = ?";
    $params[] = $_GET['has_voted'];
}

if (isset($_GET['search']) && !empty($_GET['search'])) {
    $whereConditions[] = "(first_name LIKE ? OR last_name LIKE ? OR email LIKE ? OR id_number LIKE ?)";
    $searchTerm = '%' . $_GET['search'] . '%';
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

$whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

// Get all users with filtering and their staff assignments
$stmt = $pdo->prepare("
    SELECT u.*, 
           GROUP_CONCAT(
               CONCAT(sa.election_type, 
                      CASE 
                          WHEN sa.college IS NOT NULL THEN CONCAT(':', sa.college)
                          ELSE ''
                      END,
                      CASE 
                          WHEN sa.year_section IS NOT NULL THEN CONCAT(':', sa.year_section)
                          ELSE ''
                      END
               ) SEPARATOR '|'
           ) as staff_assignments
    FROM users u
    LEFT JOIN staff_assignments sa ON u.id = sa.user_id AND sa.is_active = 1
    $whereClause
    GROUP BY u.id
    ORDER BY u.role DESC, u.last_name, u.first_name
");
$stmt->execute($params);
$users = $stmt->fetchAll();

// Registration-aligned college options (code => display label)
$collegeOptions = [
    'CA'   => 'College of Agriculture (CA)',
    'CBEA' => 'College of Business, Entrepreneurship and Accountancy (CBEA)',
    'CCJE' => 'College of Criminal Justice Education (CCJE)',
    'CHM'  => 'College of Hospitality Management (CHM)',
    'CICS' => 'College of Information and Computing Sciences (CICS)',
    'CTED' => 'College of Teacher Education (CTED)'
];

// For filter convenience, list codes
$colleges = array_keys($collegeOptions);

// Handle messages from delete operations
$message = '';
$messageType = '';

if (isset($_GET['success'])) {
    switch ($_GET['success']) {
        case 'user_deleted':
            $userName = isset($_GET['name']) ? htmlspecialchars($_GET['name']) : 'User';
            $message = "User '{$userName}' has been successfully deleted.";
            $messageType = 'success';
            break;
    }
}

if (isset($_GET['error'])) {
    switch ($_GET['error']) {
        case 'invalid_id':
            $message = 'Invalid user ID provided.';
            $messageType = 'danger';
            break;
        case 'invalid_request':
            $message = 'Invalid delete request. Please try again.';
            $messageType = 'danger';
            break;
        case 'cannot_delete_self':
            $message = 'You cannot delete your own account.';
            $messageType = 'warning';
            break;
        case 'user_not_found':
            $message = 'User not found.';
            $messageType = 'danger';
            break;
        case 'delete_failed':
            $details = isset($_GET['details']) ? htmlspecialchars($_GET['details']) : 'Unknown error';
            $message = "Failed to delete user: {$details}";
            $messageType = 'danger';
            break;
    }
}

$pageTitle = "Manage Users";
$isAdmin = true;
include '../includes/header.php';
?>

<?php if ($message): ?>
<div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
    <i class="fas fa-<?php echo $messageType == 'success' ? 'check-circle' : ($messageType == 'warning' ? 'exclamation-triangle' : 'exclamation-circle'); ?> me-2"></i>
    <?php echo $message; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-users me-2"></i>Manage Users</h2>
            <a href="add_user.php" class="btn btn-primary">
                <i class="fas fa-plus me-2"></i>Add User
            </a>
        </div>
    </div>
</div>

<!-- Filter Section -->
<div class="row mb-4">
    <div class="col-12 col-lg-8">
        <div class="card">
            <div class="card-header">
                <h6><i class="fas fa-filter me-2"></i>Filter Options</h6>
            </div>
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-12 col-sm-6 col-md-3">
                        <label for="role_filter" class="form-label">Role</label>
                        <select class="form-select" id="role_filter" name="role">
                            <option value="">All Roles</option>
                            <option value="admin" <?php echo (isset($_GET['role']) && $_GET['role'] == 'admin') ? 'selected' : ''; ?>>Admin</option>
                            <option value="user" <?php echo (isset($_GET['role']) && $_GET['role'] == 'user') ? 'selected' : ''; ?>>User</option>
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <label for="college_filter" class="form-label">College</label>
                        <select class="form-select" id="college_filter" name="college">
                            <option value="">All Colleges</option>
                            <?php foreach ($collegeOptions as $code => $label): ?>
                                <option value="<?php echo htmlspecialchars($code); ?>" 
                                    <?php echo (isset($_GET['college']) && $_GET['college'] == $code) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($label); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <label for="voted_filter" class="form-label">Voting Status</label>
                        <select class="form-select" id="voted_filter" name="has_voted">
                            <option value="">All Users</option>
                            <option value="1" <?php echo (isset($_GET['has_voted']) && $_GET['has_voted'] == '1') ? 'selected' : ''; ?>>Has Voted</option>
                            <option value="0" <?php echo (isset($_GET['has_voted']) && $_GET['has_voted'] == '0') ? 'selected' : ''; ?>>Not Voted</option>
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <label for="search" class="form-label">Search</label>
                        <input type="text" class="form-control" id="search" name="search" 
                               placeholder="Name, email, ID..." 
                               value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary">Filter</button>
                        <a href="manage_users.php" class="btn btn-outline-secondary">Clear</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-4">
        <div class="card">
            <div class="card-header">
                <h6><i class="fas fa-info-circle me-2"></i>Statistics</h6>
            </div>
            <div class="card-body">
                <?php
                $totalUsers = count($users);
                $adminUsers = 0;
                $votedUsers = 0;
                
                foreach ($users as $user) {
                    if ($user['role'] == 'admin') $adminUsers++;
                    if (isset($user['has_voted']) && $user['has_voted']) $votedUsers++;
                }
                ?>
                <p class="mb-2"><strong>Total Users:</strong> <?php echo $totalUsers; ?></p>
                <p class="mb-2"><strong>Admin Users:</strong> <?php echo $adminUsers; ?></p>
                <p class="mb-2"><strong>Regular Users:</strong> <?php echo $totalUsers - $adminUsers; ?></p>
                <p class="mb-0"><strong>Users Who Voted:</strong> <?php echo $votedUsers; ?></p>
            </div>
        </div>
    </div>
</div>

<!-- Users Table -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-list me-2"></i>Users List</h5>
            </div>
            <div class="card-body">
                <?php if (empty($users)): ?>
                    <div class="text-center py-4">
                        <i class="fas fa-users fa-3x text-muted mb-3"></i>
                        <h5>No users found</h5>
                        <p class="text-muted">No users match your current filter criteria.</p>
                        <a href="manage_users.php" class="btn btn-primary">Clear Filters</a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>Avatar</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>ID Number</th>
                                    <th>College & Year</th>
                                    <th>Role</th>
                                    <th>Voting Status</th>
                                    <th>Registered</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                <tr>
                                    <td data-label="Avatar">
                                        <?php if ($user['avatar']): ?>
                                            <img src="../uploads/avatars/<?php echo htmlspecialchars($user['avatar']); ?>" 
                                                 alt="<?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>" 
                                                 class="user-avatar" style="width: 40px; height: 40px; object-fit: cover; border-radius: 50%;">
                                        <?php else: ?>
                                            <div class="user-avatar-placeholder" style="width: 40px; height: 40px; background-color: #e9ecef; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                                <i class="fas fa-user text-muted"></i>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Name">
                                        <strong>
                                            <?php echo htmlspecialchars($user['first_name']); ?>
                                            <?php if ($user['middle_name']): ?>
                                                <?php echo htmlspecialchars($user['middle_name']); ?>
                                            <?php endif; ?>
                                            <?php echo htmlspecialchars($user['last_name']); ?>
                                            <?php if ($user['suffix']): ?>
                                                <?php echo htmlspecialchars($user['suffix']); ?>
                                            <?php endif; ?>
                                        </strong>
                                    </td>
                                    <td data-label="Email">
                                        <a href="mailto:<?php echo htmlspecialchars($user['email']); ?>">
                                            <?php echo htmlspecialchars($user['email']); ?>
                                        </a>
                                    </td>
                                    <td data-label="ID Number">
                                        <code><?php echo htmlspecialchars($user['id_number']); ?></code>
                                    </td>
                                    <td data-label="College & Year">
                                        <small>
                                            <?php if ($user['college']): ?>
                                                <?php 
                                                    $displayCollege = $collegeOptions[$user['college']] ?? $user['college'];
                                                    echo htmlspecialchars($displayCollege);
                                                ?><br>
                                            <?php endif; ?>
                                            <?php if ($user['year_section']): ?>
                                                <span class="text-muted"><?php echo htmlspecialchars($user['year_section']); ?></span>
                                            <?php else: ?>
                                                <span class="text-muted">N/A</span>
                                            <?php endif; ?>
                                        </small>
                                    </td>
                                    <td data-label="Role">
                                        <span class="badge <?php echo $user['role'] == 'admin' ? 'bg-danger' : 'bg-primary'; ?>">
                                            <?php echo ucfirst($user['role']); ?>
                                        </span>
                                    </td>
                                    <td data-label="Voting Status">
                                        <span class="badge <?php echo (isset($user['has_voted']) && $user['has_voted']) ? 'bg-success' : 'bg-secondary'; ?>">
                                            <?php echo (isset($user['has_voted']) && $user['has_voted']) ? 'Voted' : 'Not Voted'; ?>
                                        </span>
                                    </td>
                                    <td data-label="Registered">
                                        <small class="text-muted">
                                            <?php echo date('M j, Y', strtotime($user['created_at'])); ?>
                                        </small>
                                    </td>
                                    <td data-label="Actions">
                                        <div class="btn-group" role="group">
                                            <button type="button" class="btn btn-sm btn-outline-primary edit-user-btn" 
                                                    data-user-id="<?php echo $user['id']; ?>" 
                                                    title="Edit User">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                            <button type="button" class="btn btn-sm btn-outline-danger" 
                                                    onclick="showDeleteConfirmation(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name'], ENT_QUOTES); ?>')" 
                                                    title="Delete User">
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
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Staff Assignment Modal -->
<div class="modal fade" id="staffModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Manage Staff Assignments</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="staffAssignmentForm" method="POST" action="process_staff_assignment.php">
                <div class="modal-body">
                    <input type="hidden" id="staffUserId" name="user_id">
                    <div class="mb-3">
                        <h6>User: <span id="staffUserName" class="text-primary"></span></h6>
                        <p class="text-muted mb-0">College: <span id="staffUserCollege"></span></p>
                        <p class="text-muted">Year/Section: <span id="staffUserYear"></span></p>
                    </div>
                    
                    <div class="mb-3">
                        <label for="electionType" class="form-label">Election Type</label>
                        <select class="form-select" id="electionType" name="election_type" required>
                            <option value="">Select Election Type</option>
                            <option value="CSC">CSC (Campus Student Council)</option>
                            <option value="ColSC">ColSC (College Student Council)</option>
                            <option value="ClassSC">ClassSC (Class Student Council)</option>
                        </select>
                    </div>
                    
                    <div class="mb-3" id="collegeField" style="display: none;">
                        <label for="assignmentCollege" class="form-label">College</label>
                        <select class="form-select" id="assignmentCollege" name="college">
                            <option value="">Select College</option>
                            <?php foreach ($collegeOptions as $code => $label): ?>
                                <option value="<?php echo htmlspecialchars($code); ?>"><?php echo htmlspecialchars($label); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3" id="yearField" style="display: none;">
                        <label for="assignmentYear" class="form-label">Year/Section</label>
                        <input type="text" class="form-control" id="assignmentYear" name="year_section" placeholder="e.g., 1A, 2B, 3C">
                    </div>
                    
                    <div class="mb-3">
                        <label for="assignmentNotes" class="form-label">Notes (Optional)</label>
                        <textarea class="form-control" id="assignmentNotes" name="notes" rows="3" placeholder="Additional notes about this assignment..."></textarea>
                    </div>
                    
                    <div id="currentAssignments">
                        <h6>Current Assignments:</h6>
                        <div id="assignmentsList"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Assign Staff</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit User Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-user-edit me-2"></i>Edit User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editUserForm">
                <div class="modal-body">
                    <input type="hidden" id="editUserId" name="user_id">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="editFirstName" class="form-label">First Name *</label>
                            <input type="text" class="form-control" id="editFirstName" name="first_name" required>
                        </div>
                        <div class="col-md-6">
                            <label for="editMiddleName" class="form-label">Middle Name</label>
                            <input type="text" class="form-control" id="editMiddleName" name="middle_name">
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="editLastName" class="form-label">Last Name *</label>
                            <input type="text" class="form-control" id="editLastName" name="last_name" required>
                        </div>
                        <div class="col-md-6">
                            <label for="editSuffix" class="form-label">Suffix</label>
                            <input type="text" class="form-control" id="editSuffix" name="suffix" placeholder="Jr., Sr., III, etc.">
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="editEmail" class="form-label">Email Address *</label>
                            <input type="email" class="form-control" id="editEmail" name="email" required>
                        </div>
                        <div class="col-md-6">
                            <label for="editIdNumber" class="form-label">ID Number *</label>
                            <input type="text" class="form-control" id="editIdNumber" name="id_number" required>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="editCollege" class="form-label">College *</label>
                            <select class="form-select" id="editCollege" name="college" required>
                                <option value="">Select College</option>
                                <?php foreach ($collegeOptions as $code => $label): ?>
                                    <option value="<?php echo htmlspecialchars($code); ?>"><?php echo htmlspecialchars($label); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="editYearSection" class="form-label">Year & Section *</label>
                            <input type="text" class="form-control" id="editYearSection" name="year_section" placeholder="e.g., 4th Year - A" required>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="editRole" class="form-label">Role *</label>
                            <select class="form-select" id="editRole" name="role" required>
                                <option value="user">User</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check mt-4">
                                <input class="form-check-input" type="checkbox" id="editHasVoted" name="has_voted">
                                <label class="form-check-label" for="editHasVoted">
                                    Has Voted
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <div id="editUserAlert" class="alert d-none" role="alert"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>Update User
                    </button>
                </div>
            </form>
        </div>
    </div>
 </div>
 
 <!-- Delete Confirmation Modal -->
 <div class="modal fade" id="deleteConfirmationModal" tabindex="-1" aria-hidden="true">
     <div class="modal-dialog modal-sm modal-dialog-centered">
         <div class="modal-content">
             <div class="modal-header">
                 <h5 class="modal-title"><i class="fas fa-trash-alt me-2"></i>Confirm Delete</h5>
                 <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
             </div>
             <form id="deleteUserForm" method="POST" action="delete_user.php">
                 <div class="modal-body">
                     <input type="hidden" name="user_id" id="deleteUserId">
                     <input type="hidden" name="confirm_delete" value="1">
                     <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                     <p id="deleteModalBody" class="mb-0"></p>
                 </div>
                 <div class="modal-footer">
                     <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                     <button type="submit" class="btn btn-danger" id="confirmDeleteBtn">
                         <i class="fas fa-trash me-2"></i>Delete
                     </button>
                 </div>
             </form>
         </div>
     </div>
 </div>
 
 <script>
 // Function to show delete confirmation modal
 function showDeleteConfirmation(userId, userName) {
     const modal = new bootstrap.Modal(document.getElementById('deleteConfirmationModal'));
     const modalBody = document.getElementById('deleteModalBody');
     const confirmBtn = document.getElementById('confirmDeleteBtn');
     const deleteForm = document.getElementById('deleteUserForm');
     const deleteUserIdInput = document.getElementById('deleteUserId');
 
     modalBody.textContent = `Are you sure you want to delete the user "${userName}"? This action cannot be undone.`;
     deleteUserIdInput.value = userId;
 
     // Ensure default form submit behavior, clear any stale handlers
     confirmBtn.onclick = null;
 
     modal.show();
 }

// Robust delegated event listeners for edit buttons (click + touch)
function handleEditTrigger(event) {
    const target = event.target.closest('.edit-user-btn');
    if (target) {
        event.preventDefault();
        const userId = target.dataset.userId;
        if (userId) {
            openEditUserModal(userId);
        }
    }
}

document.addEventListener('click', handleEditTrigger, { passive: false });
document.addEventListener('touchend', handleEditTrigger, { passive: false });

 // Function to open and populate the edit user modal
 function openEditUserModal(userId) {
     const modalElement = document.getElementById('editUserModal');
     if (!modalElement) {
         console.error('Edit modal element not found');
         alert('Edit modal is not available on this page.');
         return;
     }
     const modal = bootstrap.Modal.getOrCreateInstance(modalElement);
     const alertDiv = document.getElementById('editUserAlert');
     if (alertDiv) {
         alertDiv.classList.add('d-none');
         alertDiv.textContent = '';
         alertDiv.className = 'alert d-none';
     } else {
         console.warn('Edit alert element not found');
     }
     
     fetch(`edit_user_modal.php?id=${userId}`)
         .then(response => response.json())
         .then(data => {
             if (data.success) {
                 const user = data.user;
                 const idEl = document.getElementById('editUserId');
                 const firstEl = document.getElementById('editFirstName');
                 const middleEl = document.getElementById('editMiddleName');
                 const lastEl = document.getElementById('editLastName');
                 const suffixEl = document.getElementById('editSuffix');
                 const emailEl = document.getElementById('editEmail');
                 const idNumEl = document.getElementById('editIdNumber');
                 const collegeEl = document.getElementById('editCollege');
                 const yearEl = document.getElementById('editYearSection');
                 const roleEl = document.getElementById('editRole');
                 const votedEl = document.getElementById('editHasVoted');

                 if (!idEl || !firstEl || !lastEl || !emailEl || !idNumEl || !collegeEl || !yearEl || !roleEl || !votedEl) {
                     console.error('Edit modal inputs not found');
                 } else {
                     idEl.value = user.id;
                     firstEl.value = user.first_name || '';
                     middleEl.value = user.middle_name || '';
                     lastEl.value = user.last_name || '';
                     suffixEl.value = user.suffix || '';
                     emailEl.value = user.email || '';
                     idNumEl.value = user.id_number || '';
                     collegeEl.value = user.college || '';
                     yearEl.value = user.year_section || '';
                     roleEl.value = user.role || 'user';
                     votedEl.checked = user.has_voted == 1;
                 }
                 
                 modal.show();
             } else {
                 alert('Error: ' + data.message);
             }
         })
         .catch(error => {
             console.error('Fetch or parse error:', error);
             alert('Failed to fetch user data.');
         });
 }

// Handle edit form submission (guarded, no setTimeout delay)
 (function() {
     const editFormEl = document.getElementById('editUserForm');
     if (!editFormEl) {
         console.warn('Edit form element not found');
         return;
     }
     editFormEl.addEventListener('submit', function(e) {
         e.preventDefault();
         const formData = new FormData(this);
         const alertDiv = document.getElementById('editUserAlert');
         
         fetch('edit_user_modal.php', {
             method: 'POST',
             body: formData
         })
         .then(response => response.json())
         .then(data => {
             if (data.success) {
                 alertDiv.className = 'alert alert-success';
                 alertDiv.textContent = data.message;
                 alertDiv.classList.remove('d-none');
                 
                 const modalEl = document.getElementById('editUserModal');
                 const modalInstance = bootstrap.Modal.getInstance(modalEl);
                 if (modalInstance) {
                     // Reload only after the modal is fully hidden to avoid leftover backdrops
                     modalEl.addEventListener('hidden.bs.modal', function onHidden() {
                         modalEl.removeEventListener('hidden.bs.modal', onHidden);
                         location.reload();
                     });
                     modalInstance.hide();
                 } else {
                     // Fallback reload if instance not found
                     location.reload();
                 }
             } else {
                 alertDiv.className = 'alert alert-danger';
                 alertDiv.textContent = data.message;
                 alertDiv.classList.remove('d-none');
             }
         })
         .catch(error => {
             console.error('Error:', error);
             alertDiv.className = 'alert alert-danger';
             alertDiv.textContent = 'An error occurred while updating the user.';
             alertDiv.classList.remove('d-none');
         });
     });
 })();
</script>

<script>
// Global safety: ensure any lingering modal backdrops are removed when a modal closes
document.addEventListener('hidden.bs.modal', function () {
    document.body.classList.remove('modal-open');
    document.body.style.paddingRight = '';
    document.body.style.overflow = '';
    document.querySelectorAll('.modal-backdrop').forEach(function (el) { el.remove(); });
});
</script>

<style>
/* Simple table styling */
.table {
    font-size: 0.85rem;
}

.table thead th {
    background-color: #6f42c1;
    color: white;
    padding: 0.5rem 0.4rem;
}

/* Compact table styling */
.table td, .table th {
    padding: 0.4rem;
    vertical-align: middle;
}

/* Improved column sizing to prevent overflow */
.table th:nth-child(1), .table td:nth-child(1) { /* Avatar */
    width: 60px;
    min-width: 60px;
    max-width: 60px;
}

.table th:nth-child(2), .table td:nth-child(2) { /* Name */
    width: 20%;
    min-width: 150px;
}

.table th:nth-child(3), .table td:nth-child(3) { /* Email */
    width: 20%;
    min-width: 180px;
    word-break: break-word;
}

.table th:nth-child(4), .table td:nth-child(4) { /* ID Number */
    width: 12%;
    min-width: 100px;
}

.table th:nth-child(5), .table td:nth-child(5) { /* College & Year */
    width: 15%;
    min-width: 120px;
}

.table th:nth-child(6), .table td:nth-child(6) { /* Role */
    width: 8%;
    min-width: 80px;
}

.table th:nth-child(7), .table td:nth-child(7) { /* Voting Status */
    width: 10%;
    min-width: 90px;
}

.table th:nth-child(8), .table td:nth-child(8) { /* Registered */
    width: 10%;
    min-width: 90px;
}

.table th:nth-child(9), .table td:nth-child(9) { /* Actions */
    width: 120px;
    min-width: 120px;
    max-width: 120px;
}

/* Compact button styling */
.btn-group .btn {
    padding: 0.25rem 0.4rem;
    font-size: 0.75rem;
}

/* Compact staff assignment badges */
.staff-assignment-badge {
    font-size: 0.7rem;
    padding: 0.2rem 0.4rem;
    margin: 1px;
}

/* Improve table responsiveness */
.table-responsive {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}

/* Mobile styles are handled globally in assets/css/style.css for .table-responsive */

/* Improve table-responsive container */
@media screen and (max-width: 991px) {
    .table-responsive {
        border: none;
    }
}
</style>

<?php include '../includes/footer.php'; ?>
