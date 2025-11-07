<?php
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/security.php';
require_once '../includes/election_status_updater.php';
require_once '../includes/election_access_control.php';

$pageTitle = 'User Dashboard';
$isUser = true;
include '../includes/header.php';

// Require login
requireLogin();

// Generate CSRF token for passkey verification
$csrf_token = generateCSRFToken();

// Auto-update election statuses
updateElectionStatuses();

$pdo = getDBConnection();
$userId = $_SESSION['user_id'];

// Get user data including avatar
$stmt = $pdo->prepare("SELECT avatar FROM users WHERE id = ?");
$stmt->execute([$userId]);
$userData = $stmt->fetch();

// Get user statistics
$stmt = $pdo->prepare("
    SELECT 
        COUNT(DISTINCT e.id) as total_elections,
        COUNT(v.id) as votes_cast,
        COUNT(DISTINCT v.election_id) as elections_voted
    FROM users u
    LEFT JOIN elections e ON e.status IN ('active', 'completed')
    LEFT JOIN votes v ON v.user_id = u.id AND v.election_id = e.id
    WHERE u.id = ?
");
$stmt->execute([$userId]);
$stats = $stmt->fetch();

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

// Get active elections with access control
if ($hasAccessControlColumns) {
    $activeElections = getAccessibleElections($pdo, $currentUser, ["e.status = ?"], ['active'], 'e.end_date ASC');
} else {
    // Fallback: show all active elections if access control columns don't exist
    $stmt = $pdo->prepare("
        SELECT e.*, 
               COUNT(c.id) as candidate_count,
               CASE WHEN v.id IS NOT NULL THEN 1 ELSE 0 END as has_voted
        FROM elections e
        LEFT JOIN candidates c ON e.id = c.election_id
        LEFT JOIN votes v ON v.election_id = e.id AND v.user_id = ?
        WHERE e.status = 'active'
        GROUP BY e.id
        ORDER BY e.end_date ASC
    ");
    $stmt->execute([$userId]);
    $activeElections = $stmt->fetchAll();
}

// Get recent completed elections with winners and access control
if ($hasAccessControlColumns) {
    // Get all accessible completed elections first, then limit in PHP
    $allCompletedElections = getAccessibleElections($pdo, $currentUser, ["e.status = ?"], ['completed'], 'e.end_date DESC');
    // Convert to the format expected by the winner calculation code
    $completedElections = [];
    foreach (array_slice($allCompletedElections, 0, 3) as $election) {
        $completedElections[] = [
            'id' => $election['id'],
            'title' => $election['title'],
            'description' => $election['description'],
            'start_date' => $election['start_date'],
            'end_date' => $election['end_date'],
            'status' => $election['status'],
            'candidate_count' => $election['candidate_count'],
            'total_votes' => 0, // Will be calculated later
            'unique_voters' => 0 // Will be calculated later
        ];
    }
} else {
    // Fallback: show all completed elections if access control columns don't exist
    $stmt = $pdo->prepare("
        SELECT e.id, e.title, e.description, e.start_date, e.end_date, e.status,
               COUNT(DISTINCT c.id) as candidate_count,
               COUNT(DISTINCT v.id) as total_votes,
               COUNT(DISTINCT v.user_id) as unique_voters
        FROM elections e
        LEFT JOIN candidates c ON e.id = c.election_id
        LEFT JOIN votes v ON e.id = v.election_id
        WHERE e.status = 'completed'
        GROUP BY e.id
        ORDER BY e.end_date DESC
        LIMIT 3
    ");
    $stmt->execute();
    $completedElections = $stmt->fetchAll();
}

// Get winners for each completed election
$electionWinners = [];
foreach ($completedElections as $election) {
    $stmt = $pdo->prepare("
        SELECT p.id as position_id, p.name as position_name, p.display_order, p.max_votes,
               c.id as candidate_id, c.name as candidate_name, c.college, c.year_section,
               COUNT(v.id) as vote_count
        FROM positions p
        LEFT JOIN candidates c ON p.id = c.position_id AND c.election_id = ?
        LEFT JOIN votes v ON c.id = v.candidate_id AND v.election_id = ?
        WHERE p.election_id = ?
        GROUP BY p.id, c.id
        ORDER BY p.display_order, vote_count DESC
    ");
    $stmt->execute([$election['id'], $election['id'], $election['id']]);
    $positionResults = $stmt->fetchAll();
    
    // Organize winners by position with proper hierarchy and respect max_votes
    $winnersByPosition = [];
    $currentPosition = null;
    $positionWinners = [];
    $positionMaxVotes = 1;
    $winnerCount = 0;
    
    foreach ($positionResults as $result) {
        // If we're starting a new position, save previous position winners
        if ($currentPosition !== null && $currentPosition !== $result['position_id']) {
            if (!empty($positionWinners)) {
                $winnersByPosition[] = [
                    'position_id' => $currentPosition,
                    'position_name' => $prevPositionName,
                    'display_order' => $prevDisplayOrder,
                    'max_votes' => $prevMaxVotes,
                    'winners' => $positionWinners
                ];
            }
            $positionWinners = [];
            $winnerCount = 0;
        }
        
        // Set current position info
        if ($currentPosition !== $result['position_id']) {
            $currentPosition = $result['position_id'];
            $prevPositionName = $result['position_name'];
            $prevDisplayOrder = $result['display_order'];
            $prevMaxVotes = $result['max_votes'];
            $positionMaxVotes = $result['max_votes'];
        }
        
        // Add winner if they have votes and we haven't reached max winners limit
        if ($result['vote_count'] > 0 && $result['candidate_name'] && $winnerCount < $positionMaxVotes) {
            $positionWinners[] = [
                'candidate_name' => $result['candidate_name'],
                'college' => $result['college'],
                'year_section' => $result['year_section'],
                'vote_count' => $result['vote_count']
            ];
            $winnerCount++;
        }
    }
    
    // Don't forget the last position
    if ($currentPosition !== null && !empty($positionWinners)) {
        $winnersByPosition[] = [
            'position_id' => $currentPosition,
            'position_name' => $prevPositionName,
            'display_order' => $prevDisplayOrder,
            'max_votes' => $prevMaxVotes,
            'winners' => $positionWinners
        ];
    }
    
    $electionWinners[$election['id']] = [
        'election' => $election,
        'positions' => $winnersByPosition
    ];
}

?>

<!-- Enhanced Welcome Section -->
<div class="row mb-4">
    <div class="col-12">
        <div class="welcome-banner">
            <div class="welcome-content">
                <div class="welcome-text">
                    <h1 class="welcome-title">
                        Welcome back, <span class="user-name"><?php echo htmlspecialchars($_SESSION['user_name']); ?></span>!
                    </h1>
                    <p class="welcome-subtitle">Here's your voting dashboard and recent activity overview.</p>
                    <div class="welcome-time">
                        <i class="fas fa-clock me-2"></i>
                        <span id="currentDateTime"></span>
                    </div>
                </div>
                <div class="welcome-decoration">
                    <div class="decoration-circle circle-1"></div>
                    <div class="decoration-circle circle-2"></div>
                    <div class="decoration-circle circle-3"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Enhanced Statistics Cards -->
<div class="row mb-4">
    <div class="col-lg-4 col-md-6 mb-3">
        <div class="stats-card stats-primary">
            <div class="stats-icon">
                <i class="fas fa-vote-yea"></i>
            </div>
            <div class="stats-content">
                <div class="stats-number" data-target="<?php echo $stats['total_elections']; ?>">0</div>
                <div class="stats-label">Available Elections</div>
                <div class="stats-trend">
                    <i class="fas fa-arrow-up"></i>
                    <span>Active & Completed</span>
                </div>
            </div>
            <div class="stats-background">
                <i class="fas fa-vote-yea"></i>
            </div>
        </div>
    </div>
    <div class="col-lg-4 col-md-6 mb-3">
        <div class="stats-card stats-success">
            <div class="stats-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stats-content">
                <div class="stats-number" data-target="<?php echo $stats['votes_cast']; ?>">0</div>
                <div class="stats-label">Votes Cast</div>
                <div class="stats-trend">
                    <i class="fas fa-chart-line"></i>
                    <span>Total Participation</span>
                </div>
            </div>
            <div class="stats-background">
                <i class="fas fa-check-circle"></i>
            </div>
        </div>
    </div>
    <div class="col-lg-4 col-md-12 mb-3">
        <div class="stats-card stats-info">
            <div class="stats-icon">
                <i class="fas fa-poll"></i>
            </div>
            <div class="stats-content">
                <div class="stats-number" data-target="<?php echo $stats['elections_voted']; ?>">0</div>
                <div class="stats-label">Elections Participated</div>
                <div class="stats-trend">
                    <i class="fas fa-trophy"></i>
                    <span>Engagement Level</span>
                </div>
            </div>
            <div class="stats-background">
                <i class="fas fa-poll"></i>
            </div>
        </div>
    </div>
</div>

<!-- Enhanced Election Winners Section -->
<?php if (!empty($electionWinners)): ?>
<div class="row mb-4">
    <div class="col-12">
        <div class="winners-section-header mb-4">
            <div class="section-title">
                <div class="section-icon winners-icon">
                    <i class="fas fa-crown"></i>
                </div>
                <h3>Recent Election Winners</h3>
                <span class="section-count"><?php echo count($electionWinners); ?> Elections</span>
            </div>
            <div class="section-actions">
                <a href="election_results.php" class="btn btn-outline-primary btn-sm">
                    <i class="fas fa-chart-bar me-1"></i>All Results
                </a>
            </div>
        </div>
        
        <div class="winners-grid">
            <?php foreach ($electionWinners as $electionData): ?>
                <?php 
                $election = $electionData['election'];
                $positions = $electionData['positions'];
                ?>
                <?php if (!empty($positions)): ?>
                <div class="election-winner-card">
                    <div class="election-winner-header">
                        <div class="election-info">
                            <h4 class="election-winner-title"><?php echo htmlspecialchars($election['title']); ?></h4>
                            <div class="election-meta-info">
                                <span class="meta-badge completed">
                                    <i class="fas fa-check-circle"></i>
                                    Completed
                                </span>
                                <span class="completion-date">
                                    <i class="fas fa-calendar-check"></i>
                                    <?php echo date('M j, Y', strtotime($election['end_date'])); ?>
                                </span>
                            </div>
                        </div>
                        <div class="election-stats">
                            <div class="stat-item">
                                <span class="stat-number"><?php echo $election['total_votes']; ?></span>
                                <span class="stat-label">Total Votes</span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-number"><?php echo $election['unique_voters']; ?></span>
                                <span class="stat-label">Voters</span>
                            </div>
                        </div>
                    </div>
                        
                     <!-- Modern Position Winners Display -->
                     <div class="position-winners-modern">
                         <?php foreach ($positions as $position): ?>
                         <div class="position-section-modern mb-4">
                             <div class="position-header-modern">
                                 <div class="position-title-container">
                                     <?php 
                                     // Different icons for different positions
                                     $iconClass = 'fas fa-trophy';
                                     $iconColor = 'warning';
                                     $positionName = strtolower($position['position_name']);
                                     if (strpos($positionName, 'president') !== false) {
                                         $iconClass = 'fas fa-crown';
                                         $iconColor = 'warning';
                                     } elseif (strpos($positionName, 'vice') !== false) {
                                         $iconClass = 'fas fa-star';
                                         $iconColor = 'info';
                                     } elseif (strpos($positionName, 'secretary') !== false) {
                                         $iconClass = 'fas fa-file-alt';
                                         $iconColor = 'success';
                                     } elseif (strpos($positionName, 'treasurer') !== false) {
                                         $iconClass = 'fas fa-coins';
                                         $iconColor = 'primary';
                                     } elseif (strpos($positionName, 'board') !== false) {
                                         $iconClass = 'fas fa-users';
                                         $iconColor = 'secondary';
                                     }
                                     ?>
                                     <div class="position-icon-modern text-<?php echo $iconColor; ?>">
                                         <i class="<?php echo $iconClass; ?>"></i>
                                     </div>
                                     <h5 class="position-name-modern"><?php echo htmlspecialchars($position['position_name']); ?></h5>
                                     <?php if (count($position['winners']) > 1): ?>
                                         <span class="winners-count-badge"><?php echo count($position['winners']); ?> Winners</span>
                                     <?php endif; ?>
                                 </div>
                             </div>
                             
                             <div class="winners-cards-grid">
                                 <?php foreach ($position['winners'] as $winner): ?>
                                 <div class="winner-card-modern">
                                     <div class="winner-card-header">
                                         <div class="winner-avatar-section">
                                             <div class="winner-avatar-modern">
                                                 <i class="fas fa-user"></i>
                                             </div>
                                             <div class="winner-crown-badge">
                                                 <i class="fas fa-crown"></i>
                                             </div>
                                         </div>
                                         <div class="winner-info-section">
                                             <h6 class="winner-name-modern"><?php echo htmlspecialchars($winner['candidate_name']); ?></h6>
                                             <div class="winner-details-modern">
                                                 <span class="college-info">
                                                     <i class="fas fa-graduation-cap"></i>
                                                     <?php echo htmlspecialchars($winner['college']); ?>
                                                 </span>
                                                 <span class="section-info">
                                                     <i class="fas fa-layer-group"></i>
                                                     <?php echo htmlspecialchars($winner['year_section']); ?>
                                                 </span>
                                             </div>
                                         </div>
                                     </div>
                                     <div class="winner-card-footer">
                                         <div class="vote-display-modern">
                                             <span class="vote-number"><?php echo $winner['vote_count']; ?></span>
                                             <span class="vote-label">votes</span>
                                         </div>
                                         <div class="winner-badge-modern">
                                             <i class="fas fa-medal"></i>
                                             Winner
                                         </div>
                                     </div>
                                 </div>
                                 <?php endforeach; ?>
                             </div>
                         </div>
                         <?php endforeach; ?>
                     </div>
                        
                        <div class="text-center mt-4">
                            <a href="election_results.php?id=<?php echo $election['id']; ?>" 
                               class="btn btn-outline-primary">
                                <i class="fas fa-chart-bar me-2"></i>View Complete Results
                            </a>
                        </div>
                    </div>
                    
                    <?php if (next($electionWinners) !== false): ?>
                        <hr class="my-4">
                    <?php endif; ?>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
<?php else: ?>
<!-- Debug: No election winners found -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-crown me-2 text-warning"></i>Recent Election Winners</h5>
                <p class="mb-0 text-muted small">Results from recently completed elections</p>
            </div>
            <div class="card-body text-center py-4">
                <div class="text-muted">
                    <i class="fas fa-trophy fa-3x mb-3 opacity-50"></i>
                    <h6>No Recent Winners</h6>
                    <p class="mb-0">There are no completed elections with results to display yet.</p>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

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
                    <p class="text-muted">No elections found.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Enhanced Modules Row -->
<div class="row mb-4">
    <!-- Enhanced Calendar Module -->
    <div class="col-lg-8 col-md-7 mb-3">
        <div class="calendar-module-modern">
            <div class="module-header-modern">
                <div class="module-title-section">
                    <div class="module-icon calendar-icon">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <div class="module-title-info">
                        <h4 class="module-title">Election Calendar</h4>
                        <p class="module-subtitle">Track important election dates and periods</p>
                    </div>
                </div>

            </div>
            <div class="module-body-modern">
                <div id="calendar-container" class="calendar-container-enhanced">
                    <div class="calendar-navigation">
                        <button id="prevMonth" class="nav-btn prev-btn">
                            <i class="fas fa-chevron-left"></i>
                        </button>
                        <div class="current-month-display">
                            <h5 id="currentMonth" class="month-title"></h5>
                        </div>
                        <button id="nextMonth" class="nav-btn next-btn">
                            <i class="fas fa-chevron-right"></i>
                        </button>
                    </div>
                    <div id="calendar-grid" class="calendar-grid-enhanced"></div>
                    <div class="calendar-legend-modern">
                        <div class="legend-title">Legend:</div>
                        <div class="legend-items">
                            <div class="legend-item-modern">
                                <div class="legend-indicator election-day-indicator"></div>
                                <span class="legend-text">Election Day</span>
                            </div>
                            <div class="legend-item-modern">
                                <div class="legend-indicator active-period-indicator"></div>
                                <span class="legend-text">Active Period</span>
                            </div>
                            <div class="legend-item-modern">
                                <div class="legend-indicator today-indicator"></div>
                                <span class="legend-text">Today</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Enhanced Analog Clock Module -->
    <div class="col-lg-4 col-md-5 mb-3">
        <div class="clock-module-modern">
            <div class="module-header-modern">
                <div class="module-title-section">
                    <div class="module-icon clock-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="module-title-info">
                        <h4 class="module-title">Philippine Time</h4>
                        <p class="module-subtitle">Current local time and date</p>
                    </div>
                </div>
            </div>
            <div class="module-body-modern clock-body">
                <div id="analog-clock" class="analog-clock">
                    <div class="clock-face">
                        <div class="hour-markers"></div>
                        <div class="clock-numbers" id="clockNumbers"></div>
                        <div class="hand hour-hand" id="hourHand"></div>
                        <div class="hand minute-hand" id="minuteHand"></div>
                        <div class="hand second-hand" id="secondHand"></div>
                        <div class="center-dot"></div>
                    </div>
                </div>
                <div class="digital-time mt-3 text-center">
                    <div id="digitalTime" class="h5 mb-1 fw-bold text-primary"></div>
                    <small id="digitalDate" class="text-muted fw-medium"></small>
                    <div class="timezone-info mt-1">
                        <small class="badge bg-light text-dark">PST (UTC+8)</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>



<!-- Enhanced Active Elections -->
<?php if (!empty($activeElections)): ?>
<div class="row mb-4">
    <div class="col-12">
        <div class="section-header mb-4">
            <div class="section-title">
                <div class="section-icon">
                    <i class="fas fa-vote-yea"></i>
                </div>
                <h3>Active Elections</h3>
                <span class="section-count"><?php echo count($activeElections); ?> Active</span>
            </div>
            <div class="section-actions">
                <a href="elections.php" class="btn btn-outline-primary btn-sm">
                    <i class="fas fa-list me-1"></i>View All
                </a>
            </div>
        </div>
        
        <div class="elections-grid">
            <?php foreach ($activeElections as $election): ?>
            <div class="election-card-modern" 
                 data-start-date="<?php echo $election['start_date']; ?>"
                 data-end-date="<?php echo $election['end_date']; ?>">
                <div class="election-card-header">
                    <div class="election-status-badge status-active">
                        <i class="fas fa-circle"></i>
                        <span>Active</span>
                    </div>
                    <div class="election-menu">
                        <i class="fas fa-ellipsis-v"></i>
                    </div>
                </div>
                
                <div class="election-card-content">
                    <h4 class="election-title"><?php echo htmlspecialchars($election['title']); ?></h4>
                    <p class="election-description"><?php echo htmlspecialchars($election['description']); ?></p>
                    
                    <div class="election-meta">
                        <div class="meta-item">
                            <i class="fas fa-calendar-alt"></i>
                            <span>Ends <?php echo date('M j, Y', strtotime($election['end_date'])); ?></span>
                        </div>
                        <div class="meta-item">
                            <i class="fas fa-users"></i>
                            <span><?php echo $election['candidate_count']; ?> Candidates</span>
                        </div>
                    </div>
                    
                    <div class="election-progress">
                        <div class="progress-info">
                            <span class="progress-label">Time Remaining</span>
                            <span class="progress-time" data-end-date="<?php echo $election['end_date']; ?>">Calculating...</span>
                        </div>
                        <div class="progress-bar-container">
                            <div class="progress-bar" data-start="<?php echo $election['start_date']; ?>" data-end="<?php echo $election['end_date']; ?>"></div>
                        </div>
                    </div>
                </div>
                
                <div class="election-card-footer">
                    <div class="voting-status">
                        <?php if ($election['has_voted']): ?>
                            <div class="status-voted">
                                <i class="fas fa-check-circle"></i>
                                <span>Voted</span>
                            </div>
                        <?php else: ?>
                            <div class="status-pending">
                                <i class="fas fa-clock"></i>
                                <span>Pending</span>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="election-actions">
                        <?php if ($election['has_voted']): ?>
                            <button class="btn-action btn-voted" disabled>
                                <i class="fas fa-check"></i>
                                <span>Voted</span>
                            </button>
                        <?php elseif ($election['status'] === 'active'): ?>
                            <a href="#" data-election-id="<?php echo $election['id']; ?>" class="btn-action btn-vote" onclick="requestPasskey(this)">
                                <i class="fas fa-vote-yea"></i>
                                <span>Vote Now</span>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>



<style>
/* Modern CSS Variables for Consistent Design */
:root {
    /* Primary Colors */
    --primary-color: #4f46e5;
    --primary-light: #6366f1;
    --primary-dark: #3730a3;
    --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    
    /* Secondary Colors */
    --secondary-color: #64748b;
    --secondary-light: #94a3b8;
    --secondary-dark: #475569;
    
    /* Success Colors */
    --success-color: #10b981;
    --success-light: #34d399;
    --success-dark: #059669;
    
    /* Warning Colors */
    --warning-color: #f59e0b;
    --warning-light: #fbbf24;
    --warning-dark: #d97706;
    
    /* Danger Colors */
    --danger-color: #ef4444;
    --danger-light: #f87171;
    --danger-dark: #dc2626;
    
    /* Neutral Colors */
    --white: #ffffff;
    --gray-50: #f8fafc;
    --gray-100: #f1f5f9;
    --gray-200: #e2e8f0;
    --gray-300: #cbd5e1;
    --gray-400: #94a3b8;
    --gray-500: #64748b;
    --gray-600: #475569;
    --gray-700: #334155;
    --gray-800: #1e293b;
    --gray-900: #0f172a;
    
    /* Background Colors */
    --bg-primary: #ffffff;
    --bg-secondary: #f8fafc;
    --bg-tertiary: #f1f5f9;
    
    /* Text Colors */
    --text-primary: #1e293b;
    --text-secondary: #64748b;
    --text-muted: #94a3b8;
    
    /* Border Colors */
    --border-light: #e2e8f0;
    --border-medium: #cbd5e1;
    --border-dark: #94a3b8;
    
    /* Shadow Variables */
    --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
    --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
    --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
    --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
    
    /* Border Radius */
    --radius-sm: 0.375rem;
    --radius-md: 0.5rem;
    --radius-lg: 0.75rem;
    --radius-xl: 1rem;
    --radius-2xl: 1.5rem;
    
    /* Spacing */
    --spacing-xs: 0.5rem;
    --spacing-sm: 0.75rem;
    --spacing-md: 1rem;
    --spacing-lg: 1.5rem;
    --spacing-xl: 2rem;
    --spacing-2xl: 3rem;
    
    /* Typography */
    --font-family-primary: 'Inter', 'Segoe UI', system-ui, -apple-system, sans-serif;
    --font-family-secondary: 'SF Pro Display', 'Segoe UI', system-ui, sans-serif;
    --font-weight-normal: 400;
    --font-weight-medium: 500;
    --font-weight-semibold: 600;
    --font-weight-bold: 700;
    
    /* Transitions */
    --transition-fast: 0.15s ease;
    --transition-normal: 0.3s ease;
    --transition-slow: 0.5s ease;
    --transition-bounce: 0.3s cubic-bezier(0.68, -0.55, 0.265, 1.55);
}

/* Global Improvements */
body {
    font-family: var(--font-family-primary);
    background: linear-gradient(135deg, var(--gray-50) 0%, var(--gray-100) 100%);
    color: var(--text-primary);
    line-height: 1.6;
}

.container-fluid {
    padding: var(--spacing-lg);
}

/* Enhanced Card Styles */
.card {
    background: var(--bg-primary);
    border: 1px solid var(--border-light);
    border-radius: var(--radius-xl);
    box-shadow: var(--shadow-md);
    transition: all var(--transition-normal);
    overflow: hidden;
}

.card:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-xl);
    border-color: var(--primary-light);
}

.card-header {
    background: linear-gradient(135deg, var(--bg-secondary) 0%, var(--bg-tertiary) 100%);
    border-bottom: 1px solid var(--border-light);
    padding: var(--spacing-lg);
    border-radius: var(--radius-xl) var(--radius-xl) 0 0;
}

.card-header h5 {
    color: var(--text-primary);
    font-weight: var(--font-weight-semibold);
    font-size: 1.125rem;
    margin: 0;
    display: flex;
    align-items: center;
    gap: var(--spacing-sm);
}

.card-header h5 i {
    color: var(--primary-color);
    font-size: 1.25rem;
}

.card-body {
    padding: var(--spacing-lg);
}

/* Enhanced Welcome Banner */
.welcome-banner {
    background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
    border-radius: var(--radius-2xl);
    padding: 2rem;
    position: relative;
    overflow: hidden;
    box-shadow: var(--shadow-xl);
    margin-bottom: var(--spacing-lg);
}

.welcome-content {
    display: flex;
    align-items: center;
    gap: 1.5rem;
    position: relative;
    z-index: 2;
}

.welcome-avatar {
    position: relative;
    flex-shrink: 0;
}

.avatar-image {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    object-fit: cover;
    border: 4px solid rgba(255, 255, 255, 0.2);
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    transition: var(--transition-normal);
}

.avatar-placeholder {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.1);
    display: flex;
    align-items: center;
    justify-content: center;
    border: 4px solid rgba(255, 255, 255, 0.2);
    backdrop-filter: blur(10px);
}

.avatar-placeholder i {
    font-size: 2rem;
    color: rgba(255, 255, 255, 0.8);
}

.avatar-status {
    position: absolute;
    bottom: 5px;
    right: 5px;
    width: 20px;
    height: 20px;
    background: var(--success-color);
    border-radius: 50%;
    border: 3px solid white;
    animation: pulse 2s infinite;
}

.welcome-text {
    flex: 1;
    color: white;
}

.welcome-title {
    font-size: 2.2rem;
    font-weight: var(--font-weight-bold);
    margin-bottom: 0.5rem;
    line-height: 1.2;
}

.user-name {
    background: linear-gradient(45deg, #fff, #e3f2fd);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.welcome-subtitle {
    font-size: 1.1rem;
    opacity: 0.9;
    margin-bottom: 1rem;
    line-height: 1.4;
}

.welcome-time {
    display: flex;
    align-items: center;
    font-size: 0.95rem;
    opacity: 0.8;
    background: rgba(255, 255, 255, 0.1);
    padding: 0.5rem 1rem;
    border-radius: var(--radius-lg);
    backdrop-filter: blur(10px);
    width: fit-content;
}

.welcome-decoration {
    position: absolute;
    top: 0;
    right: 0;
    width: 200px;
    height: 100%;
    pointer-events: none;
}

.decoration-circle {
    position: absolute;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.05);
    animation: float 6s ease-in-out infinite;
}

.circle-1 {
    width: 120px;
    height: 120px;
    top: -20px;
    right: -20px;
    animation-delay: 0s;
}

.circle-2 {
    width: 80px;
    height: 80px;
    top: 60px;
    right: 40px;
    animation-delay: 2s;
}

.circle-3 {
    width: 60px;
    height: 60px;
    top: 20px;
    right: 80px;
    animation-delay: 4s;
}

/* Statistics Cards */
.stats-card {
    background: var(--bg-primary);
    border-radius: var(--radius-xl);
    padding: 1.5rem;
    position: relative;
    overflow: hidden;
    box-shadow: var(--shadow-md);
    transition: var(--transition-normal);
    border: 1px solid var(--border-light);
    height: 100%;
}

.stats-card:hover {
    transform: translateY(-5px);
    box-shadow: var(--shadow-xl);
}

.stats-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, var(--primary-color), var(--primary-light));
    transition: var(--transition-normal);
}

.stats-primary::before {
    background: linear-gradient(90deg, var(--primary-color), var(--primary-light));
}

.stats-success::before {
    background: linear-gradient(90deg, var(--success-color), #4caf50);
}

.stats-info::before {
    background: linear-gradient(90deg, #17a2b8, #20c997);
}

.stats-icon {
    width: 60px;
    height: 60px;
    border-radius: var(--radius-xl);
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 1rem;
    position: relative;
    z-index: 2;
}

.stats-primary .stats-icon {
    background: linear-gradient(135deg, var(--primary-color), var(--primary-light));
    color: white;
}

.stats-success .stats-icon {
    background: linear-gradient(135deg, var(--success-color), #4caf50);
    color: white;
}

.stats-info .stats-icon {
    background: linear-gradient(135deg, #17a2b8, #20c997);
    color: white;
}

.stats-icon i {
    font-size: 1.5rem;
}

.stats-content {
    position: relative;
    z-index: 2;
}

.stats-number {
    font-size: 2.5rem;
    font-weight: var(--font-weight-bold);
    color: var(--text-primary);
    margin-bottom: 0.5rem;
    line-height: 1;
}

.stats-label {
    font-size: 1rem;
    font-weight: var(--font-weight-semibold);
    color: var(--text-secondary);
    margin-bottom: 0.75rem;
}

.stats-trend {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.85rem;
    color: var(--text-muted);
}

.stats-trend i {
    font-size: 0.8rem;
}

.stats-background {
    position: absolute;
    top: 50%;
    right: 1rem;
    transform: translateY(-50%);
    font-size: 4rem;
    opacity: 0.05;
    z-index: 1;
}

/* Animations */
@keyframes pulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.1); }
}

@keyframes float {
    0%, 100% { transform: translateY(0px) rotate(0deg); }
    33% { transform: translateY(-10px) rotate(120deg); }
    66% { transform: translateY(5px) rotate(240deg); }
}

@keyframes countUp {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}

/* Enhanced Active Elections Section */
.section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
    padding-bottom: 1rem;
    border-bottom: 2px solid var(--border-color);
}

.section-title {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.section-icon {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.25rem;
}

.section-title h3 {
    margin: 0;
    font-size: 1.75rem;
    font-weight: 600;
    color: var(--text-primary);
}

.section-count {
    background: var(--primary-color);
    color: white;
    padding: 0.25rem 0.75rem;
    border-radius: 20px;
    font-size: 0.875rem;
    font-weight: 500;
}

.elections-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 1.5rem;
}

.election-card-modern {
    background: var(--card-bg);
    border: 1px solid var(--border-color);
    border-radius: var(--border-radius-lg);
    overflow: hidden;
    transition: all var(--transition-duration) ease;
    box-shadow: var(--shadow-sm);
    position: relative;
}

.election-card-modern:hover {
    transform: translateY(-5px);
    box-shadow: var(--shadow-lg);
    border-color: var(--primary-color);
}

.election-card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1rem 1.5rem;
    background: linear-gradient(135deg, rgba(102, 126, 234, 0.1), rgba(118, 75, 162, 0.1));
    border-bottom: 1px solid var(--border-color);
}

.election-status-badge {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 1rem;
    border-radius: 20px;
    font-size: 0.875rem;
    font-weight: 500;
}

.election-status-badge.status-active {
    background: rgba(34, 197, 94, 0.1);
    color: var(--success-color);
    border: 1px solid rgba(34, 197, 94, 0.2);
}

.election-status-badge i {
    font-size: 0.75rem;
    animation: pulse 2s infinite;
}

.election-menu {
    color: var(--text-secondary);
    cursor: pointer;
    padding: 0.5rem;
    border-radius: 50%;
    transition: all var(--transition-duration) ease;
}

.election-menu:hover {
    background: var(--neutral-100);
    color: var(--text-primary);
}

.election-card-content {
    padding: 1.5rem;
}

.election-title {
    font-size: 1.25rem;
    font-weight: 600;
    color: var(--text-primary);
    margin-bottom: 0.75rem;
    line-height: 1.4;
}

.election-description {
    color: var(--text-secondary);
    font-size: 0.9rem;
    line-height: 1.5;
    margin-bottom: 1.5rem;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.election-meta {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
    margin-bottom: 1.5rem;
}

.meta-item {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    color: var(--text-secondary);
    font-size: 0.875rem;
}

.meta-item i {
    width: 16px;
    color: var(--primary-color);
}

.election-progress {
    margin-bottom: 1rem;
}

.progress-info {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 0.5rem;
}

.progress-label {
    font-size: 0.875rem;
    color: var(--text-secondary);
    font-weight: 500;
}

.progress-time {
    font-size: 0.875rem;
    color: var(--primary-color);
    font-weight: 600;
}

.progress-bar-container {
    height: 6px;
    background: var(--neutral-200);
    border-radius: 3px;
    overflow: hidden;
}

.progress-bar {
    height: 100%;
    background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
    border-radius: 3px;
    transition: width var(--transition-duration) ease;
    width: 0%;
}

.election-card-footer {
    padding: 1.5rem;
    background: var(--neutral-50);
    border-top: 1px solid var(--border-color);
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.voting-status {
    display: flex;
    align-items: center;
}

.status-voted, .status-pending {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.875rem;
    font-weight: 500;
}

.status-voted {
    color: var(--success-color);
}

.status-pending {
    color: var(--warning-color);
}

.election-actions {
    display: flex;
    gap: 0.75rem;
}

.btn-action {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 1rem;
    border: none;
    border-radius: var(--border-radius);
    font-size: 0.875rem;
    font-weight: 500;
    text-decoration: none;
    transition: all var(--transition-duration) ease;
    cursor: pointer;
}

.btn-vote {
    background: var(--primary-color);
    color: white;
}

.btn-vote:hover {
    background: var(--primary-dark);
    transform: translateY(-2px);
    box-shadow: var(--shadow-md);
}

.btn-voted {
    background: var(--success-color);
    color: white;
    opacity: 0.7;
    cursor: not-allowed;
}

.btn-details {
    background: transparent;
    color: var(--text-secondary);
    border: 1px solid var(--border-color);
}

.btn-details:hover {
    background: var(--neutral-100);
    color: var(--text-primary);
    border-color: var(--primary-color);
}

/* Calendar Styles */
.calendar-container {
    position: relative;
}

/* Election Tooltip Styles */
.election-tooltip {
    position: absolute;
    background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
    color: white;
    padding: 12px 16px;
    border-radius: 8px;
    font-size: 0.85rem;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
    z-index: 1000;
    pointer-events: none;
    opacity: 0;
    transform: translateY(10px);
    transition: all 0.3s cubic-bezier(0.4, 0.0, 0.2, 1);
    max-width: 250px;
    border: 1px solid rgba(255, 255, 255, 0.1);
    backdrop-filter: blur(10px);
}

.election-tooltip.show {
    opacity: 1;
    transform: translateY(0);
}

.election-tooltip::before {
    content: '';
    position: absolute;
    top: -6px;
    left: 50%;
    transform: translateX(-50%);
    width: 0;
    height: 0;
    border-left: 6px solid transparent;
    border-right: 6px solid transparent;
    border-bottom: 6px solid #2c3e50;
}

.tooltip-title {
    font-weight: 600;
    margin-bottom: 6px;
    color: #3498db;
    font-size: 0.9rem;
}

.tooltip-status {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 12px;
    font-size: 0.7rem;
    font-weight: 500;
    margin-bottom: 8px;
    text-transform: uppercase;
}

.tooltip-status.active {
    background: linear-gradient(45deg, #27ae60, #2ecc71);
}

.tooltip-status.upcoming {
    background: linear-gradient(45deg, #f39c12, #e67e22);
}

.tooltip-status.completed {
    background: linear-gradient(45deg, #7f8c8d, #95a5a6);
}

.tooltip-countdown {
    font-family: 'Courier New', monospace;
    font-weight: bold;
    color: #e74c3c;
    margin-top: 6px;
    padding: 4px 8px;
    background: rgba(231, 76, 60, 0.1);
    border-radius: 4px;
    border-left: 3px solid #e74c3c;
}

.tooltip-dates {
    font-size: 0.75rem;
    color: #bdc3c7;
    margin-top: 4px;
}

.calendar-grid {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 2px;
    background-color: #f8f9fa;
    padding: 10px;
    border-radius: 8px;
}

.calendar-day {
    aspect-ratio: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    background: white;
    border-radius: 4px;
    cursor: pointer;
    transition: all 0.2s ease;
    font-size: 0.9rem;
    position: relative;
}

.calendar-day:hover {
    background-color: #e9ecef;
}

.calendar-day.other-month {
    color: #adb5bd;
    background-color: #f8f9fa;
}

.calendar-day.today {
    background-color: #0d6efd;
    color: white;
    font-weight: bold;
}

.calendar-day.election-day {
    background-color: #dc3545;
    color: white;
    font-weight: bold;
}

.calendar-day.active-period {
    background-color: #198754;
    color: white;
}

.calendar-header-row {
    display: contents;
}

.calendar-header-cell {
    padding: 8px;
    text-align: center;
    font-weight: bold;
    color: #6c757d;
    font-size: 0.8rem;
}

.legend-color {
    display: inline-block;
    width: 12px;
    height: 12px;
    border-radius: 2px;
    margin-right: 5px;
}

.legend-item {
    display: inline-flex;
    align-items: center;
}

/* Analog Clock Styles */
.analog-clock {
    width: min(200px, 70vw);
    height: min(200px, 70vw);
    max-width: 280px;
    max-height: 280px;
    position: relative;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    margin: 0 auto;
}

.analog-clock:hover {
    transform: scale(1.02);
    filter: brightness(1.05);
}

.clock-face {
    width: 100%;
    height: 100%;
    border: clamp(4px, 1.5vw, 8px) solid transparent;
    background: 
        radial-gradient(circle at 30% 30%, rgba(255,255,255,0.9), rgba(248,249,250,0.95)),
        linear-gradient(135deg, #667eea 0%, #764ba2 50%, #f093fb 100%) border-box;
    border-radius: 50%;
    position: relative;
    box-shadow: 
        0 clamp(8px, 2vw, 20px) clamp(20px, 5vw, 40px) rgba(102, 126, 234, 0.15),
        0 clamp(4px, 1vw, 8px) clamp(12px, 3vw, 24px) rgba(102, 126, 234, 0.1),
        inset 0 2px 8px rgba(255, 255, 255, 0.7),
        inset 0 -2px 8px rgba(0, 0, 0, 0.05);
    overflow: visible;
    backdrop-filter: blur(10px);
}

.clock-face::before {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    width: 88%;
    height: 88%;
    border: clamp(1px, 0.3vw, 2px) solid rgba(102, 126, 234, 0.15);
    border-radius: 50%;
    transform: translate(-50%, -50%);
}

.hour-markers {
    position: absolute;
    width: 100%;
    height: 100%;
    z-index: 2;
}

.hour-markers::before {
    content: '';
    position: absolute;
    top: clamp(6px, 2vw, 12px);
    left: 50%;
    width: clamp(2px, 0.7vw, 4px);
    height: clamp(8px, 2.5vw, 16px);
    background: linear-gradient(to bottom, #495057, #343a40);
    transform: translateX(-50%);
    border-radius: clamp(1px, 0.3vw, 2px);
    box-shadow: 
        0 0 clamp(2px, 0.5vw, 4px) rgba(0,0,0,0.2),
        0 calc(100% + clamp(160px, 50vw, 280px)) 0 rotate(30deg),
        0 calc(100% + clamp(160px, 50vw, 280px)) 0 rotate(60deg),
        0 calc(100% + clamp(160px, 50vw, 280px)) 0 rotate(90deg),
        0 calc(100% + clamp(160px, 50vw, 280px)) 0 rotate(120deg),
        0 calc(100% + clamp(160px, 50vw, 280px)) 0 rotate(150deg),
        0 calc(100% + clamp(160px, 50vw, 280px)) 0 rotate(180deg),
        0 calc(100% + clamp(160px, 50vw, 280px)) 0 rotate(210deg),
        0 calc(100% + clamp(160px, 50vw, 280px)) 0 rotate(240deg),
        0 calc(100% + clamp(160px, 50vw, 280px)) 0 rotate(270deg),
        0 calc(100% + clamp(160px, 50vw, 280px)) 0 rotate(300deg),
        0 calc(100% + clamp(160px, 50vw, 280px)) 0 rotate(330deg);
}

/* Major hour markers (12, 3, 6, 9) */
.hour-markers::after {
    content: '';
    position: absolute;
    top: clamp(4px, 1.5vw, 8px);
    left: 50%;
    width: clamp(3px, 1vw, 6px);
    height: clamp(12px, 4vw, 24px);
    background: linear-gradient(to bottom, #667eea, #764ba2);
    transform: translateX(-50%);
    border-radius: clamp(1px, 0.3vw, 3px);
    box-shadow: 
        0 0 clamp(3px, 1vw, 6px) rgba(102, 126, 234, 0.4),
        0 calc(100% + clamp(168px, 52vw, 288px)) 0 rotate(90deg),
        0 calc(100% + clamp(168px, 52vw, 288px)) 0 rotate(180deg),
        0 calc(100% + clamp(168px, 52vw, 288px)) 0 rotate(270deg);
}

/* Clock Numbers */
.clock-numbers {
    position: absolute;
    width: 100%;
    height: 100%;
    font-family: 'Segoe UI', 'Arial', sans-serif;
    font-weight: bold;
    color: #495057;
    z-index: 5;
}

.clock-number {
    position: absolute;
    font-size: clamp(14px, 4vw, 24px);
    font-weight: 700;
    color: #2c3e50;
    transform: translate(-50%, -50%);
    user-select: none;
    text-shadow: 
        0 2px 8px rgba(0,0,0,0.15),
        0 1px 3px rgba(255,255,255,0.8);
    background: linear-gradient(135deg, #667eea 0%, #764ba2 70%, #f093fb 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    font-family: 'Segoe UI', 'Arial', sans-serif;
    letter-spacing: 0.5px;
    z-index: 10;
    display: flex;
    align-items: center;
    justify-content: center;
    width: clamp(20px, 6vw, 32px);
    height: clamp(20px, 6vw, 32px);
    border-radius: 50%;
    transition: all 0.3s cubic-bezier(0.4, 0.0, 0.2, 1);
    cursor: pointer;
    backdrop-filter: blur(2px);
}

.clock-number:hover {
    transform: translate(-50%, -50%) scale(1.15);
    text-shadow: 
        0 4px 12px rgba(102, 126, 234, 0.3),
        0 2px 6px rgba(255,255,255,0.9);
    filter: brightness(1.2);
}

.hand {
    position: absolute;
    transform-origin: bottom center;
    left: 50%;
    bottom: 50%;
    border-radius: clamp(2px, 0.5vw, 4px);
    transition: all 0.1s cubic-bezier(0.4, 0.0, 0.2, 1);
}

.hour-hand {
    width: clamp(4px, 1.5vw, 8px);
    height: clamp(40px, 18vw, 70px);
    margin-left: calc(clamp(4px, 1.5vw, 8px) / -2);
    background: linear-gradient(to top, #212529, #495057, #6c757d);
    z-index: 3;
    box-shadow: 
        0 clamp(2px, 0.8vw, 4px) clamp(6px, 2vw, 12px) rgba(0, 0, 0, 0.25),
        inset 0 1px 2px rgba(255, 255, 255, 0.1);
    border-radius: clamp(2px, 0.7vw, 4px);
}

.minute-hand {
    width: clamp(3px, 1vw, 5px);
    height: clamp(55px, 25vw, 95px);
    margin-left: calc(clamp(3px, 1vw, 5px) / -2);
    background: linear-gradient(to top, #343a40, #6c757d, #adb5bd);
    z-index: 2;
    box-shadow: 
        0 clamp(2px, 0.6vw, 3px) clamp(4px, 1.5vw, 8px) rgba(0, 0, 0, 0.2),
        inset 0 1px 2px rgba(255, 255, 255, 0.15);
    border-radius: clamp(1px, 0.5vw, 3px);
}

.second-hand {
    width: clamp(1px, 0.3vw, 2px);
    height: clamp(65px, 30vw, 110px);
    margin-left: calc(clamp(1px, 0.3vw, 2px) / -2);
    background: linear-gradient(to top, #dc3545, #fd7e14, #ffc107);
    z-index: 4;
    box-shadow: 
        0 clamp(1px, 0.3vw, 2px) clamp(3px, 1vw, 6px) rgba(220, 53, 69, 0.4),
        0 0 clamp(2px, 0.5vw, 4px) rgba(220, 53, 69, 0.6);
    animation: tick 1s infinite;
    border-radius: clamp(0.5px, 0.2vw, 1px);
}

@keyframes tick {
    0% { transform: rotate(var(--second-angle, 0deg)); }
    50% { transform: rotate(calc(var(--second-angle, 0deg) + 1deg)); }
    100% { transform: rotate(var(--second-angle, 0deg)); }
}

/* Mobile Responsive Breakpoints */
@media (max-width: 480px) {
    .analog-clock {
        width: 70vw;
        height: 70vw;
        max-width: 220px;
        max-height: 220px;
    }
    
    .clock-number {
        font-size: 16px;
        width: 24px;
        height: 24px;
    }
    
    .hour-hand {
        width: 5px;
        height: 50px;
        margin-left: -2.5px;
    }
    
    .minute-hand {
        width: 3px;
        height: 70px;
        margin-left: -1.5px;
    }
    
    .second-hand {
        width: 1px;
        height: 80px;
        margin-left: -0.5px;
    }
    
    .center-dot {
        width: 10px;
        height: 10px;
    }
    
    .center-dot::after {
        width: 3px;
        height: 3px;
    }
    
    #digitalTime {
        font-size: 1.8rem;
    }
    
    #digitalDate {
        font-size: 1rem;
    }
}

@media (max-width: 320px) {
    .analog-clock {
        width: 75vw;
        height: 75vw;
        max-width: 200px;
        max-height: 200px;
    }
    
    .clock-number {
        font-size: 14px;
        width: 20px;
        height: 20px;
    }
    
    #digitalTime {
        font-size: 1.5rem;
    }
}

@media (min-width: 1200px) {
    .analog-clock {
        width: 300px;
        height: 300px;
    }
    
    .clock-number {
        font-size: 24px;
        width: 32px;
        height: 32px;
    }
    
    .hour-hand {
        width: 8px;
        height: 70px;
        margin-left: -4px;
    }
    
    .minute-hand {
        width: 5px;
        height: 95px;
        margin-left: -2.5px;
    }
    
    .second-hand {
        width: 2px;
        height: 110px;
        margin-left: -1px;
    }
    
    .center-dot {
        width: 16px;
        height: 16px;
    }
    
    .center-dot::after {
        width: 4px;
        height: 4px;
    }
}

.center-dot {
    position: absolute;
    top: 50%;
    left: 50%;
    width: clamp(8px, 3vw, 16px);
    height: clamp(8px, 3vw, 16px);
    background: radial-gradient(circle, #495057, #212529, #000);
    border-radius: 50%;
    transform: translate(-50%, -50%);
    z-index: 5;
    box-shadow: 
        0 clamp(2px, 0.8vw, 4px) clamp(4px, 1.5vw, 8px) rgba(0, 0, 0, 0.4),
        inset 0 1px 2px rgba(255, 255, 255, 0.2);
    border: clamp(1px, 0.3vw, 3px) solid rgba(255, 255, 255, 0.8);
}

.center-dot::after {
    content: '';
    position: absolute;
    width: clamp(2px, 1vw, 4px);
    height: clamp(2px, 1vw, 4px);
    background: radial-gradient(circle, #dc3545, #c82333);
    border-radius: 50%;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    z-index: 6;
    box-shadow: 0 0 clamp(2px, 0.5vw, 4px) rgba(220, 53, 69, 0.6);
}

/* Additional Clock Enhancements */

/* Enhanced Calendar Module Styling */
.calendar-module-enhanced {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border: 1px solid rgba(0, 0, 0, 0.08);
    border-radius: 16px;
    box-shadow: 
        0 8px 32px rgba(0, 0, 0, 0.08),
        0 4px 16px rgba(0, 0, 0, 0.04),
        inset 0 1px 0 rgba(255, 255, 255, 0.8);
    overflow: hidden;
    transition: all 0.3s cubic-bezier(0.4, 0.0, 0.2, 1);
}

.calendar-module-enhanced:hover {
    transform: translateY(-2px);
    box-shadow: 
        0 12px 40px rgba(0, 0, 0, 0.12),
        0 6px 20px rgba(0, 0, 0, 0.06),
        inset 0 1px 0 rgba(255, 255, 255, 0.9);
}

.calendar-header-enhanced {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    position: relative;
    overflow: hidden;
}

.calendar-header-enhanced::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(45deg, rgba(255,255,255,0.1) 0%, transparent 50%, rgba(255,255,255,0.05) 100%);
    pointer-events: none;
}

.calendar-nav-enhanced {
    display: flex;
    align-items: center;
    gap: 15px;
}

.calendar-nav-btn-enhanced {
    background: rgba(255, 255, 255, 0.2);
    border: 1px solid rgba(255, 255, 255, 0.3);
    color: white;
    width: 40px;
    height: 40px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s ease;
    backdrop-filter: blur(10px);
}

.calendar-nav-btn-enhanced:hover {
    background: rgba(255, 255, 255, 0.3);
    transform: scale(1.05);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
}

.calendar-month-enhanced {
    font-size: 1.4rem;
    font-weight: 600;
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
    letter-spacing: 0.5px;
}

.calendar-body-enhanced {
    padding: 20px;
}

.calendar-container-enhanced {
    background: white;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.1);
}

.calendar-grid-enhanced {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 1px;
    background: #e9ecef;
    border-radius: 8px;
    overflow: hidden;
    margin-bottom: 15px;
}

.calendar-header-cell {
    background: #f8f9fa;
    padding: 12px 8px;
    text-align: center;
    font-weight: 600;
    font-size: 0.85rem;
    color: #495057;
    border-bottom: 2px solid #dee2e6;
}

.calendar-day {
    background: white;
    padding: 12px 8px;
    text-align: center;
    cursor: pointer;
    transition: all 0.2s ease;
    position: relative;
    min-height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 500;
}

.calendar-day:hover {
    background: #e3f2fd;
    color: #1976d2;
}

.calendar-day.today {
    background: #2196f3;
    color: white;
    font-weight: 600;
}

.calendar-day.other-month {
    color: #adb5bd;
    background: #f8f9fa;
}

.calendar-day.election-day {
    background: #ff5722;
    color: white;
    font-weight: 600;
}

.calendar-day.active-period {
    background: #ff9800;
    color: white;
}

.calendar-navigation {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px 20px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
}

.nav-btn {
    background: rgba(255, 255, 255, 0.2);
    border: none;
    color: white;
    width: 36px;
    height: 36px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.2s ease;
}

.nav-btn:hover {
    background: rgba(255, 255, 255, 0.3);
    transform: scale(1.05);
}

.current-month-display {
    flex: 1;
    text-align: center;
}

.month-title {
    margin: 0;
    font-size: 1.2rem;
    font-weight: 600;
}

.calendar-legend-modern {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px 20px;
    background: #f8f9fa;
    border-top: 1px solid #dee2e6;
}

.legend-title {
    font-weight: 600;
    color: #495057;
    font-size: 0.9rem;
}

.legend-items {
    display: flex;
    gap: 20px;
}

.legend-item-modern {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 0.8rem;
    color: #6c757d;
}

.legend-indicator {
    width: 12px;
    height: 12px;
    border-radius: 2px;
}

.election-day-indicator {
    background: #ff5722;
}

.active-period-indicator {
    background: #ff9800;
}

.today-indicator {
    background: #2196f3;
}

.calendar-legend-enhanced {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    padding: 15px;
    background: linear-gradient(135deg, #f1f3f4 0%, #e8eaed 100%);
    border-radius: 12px;
    border: 1px solid rgba(0, 0, 0, 0.05);
}

.legend-item-enhanced {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.85rem;
    color: #495057;
    font-weight: 500;
}

.legend-color-enhanced {
    width: 12px;
    height: 12px;
    border-radius: 3px;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

/* Enhanced Clock Module Styling */
.clock-module-enhanced {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 16px;
    padding: 25px;
    box-shadow: 
        0 8px 32px rgba(102, 126, 234, 0.25),
        0 4px 16px rgba(118, 75, 162, 0.15),
        inset 0 1px 0 rgba(255, 255, 255, 0.2);
    position: relative;
    overflow: hidden;
    transition: all 0.3s cubic-bezier(0.4, 0.0, 0.2, 1);
}

.clock-module-enhanced::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: 
        radial-gradient(circle at 20% 20%, rgba(255,255,255,0.1) 0%, transparent 50%),
        radial-gradient(circle at 80% 80%, rgba(255,255,255,0.05) 0%, transparent 50%);
    pointer-events: none;
}

.clock-module-enhanced:hover {
    transform: translateY(-2px);
    box-shadow: 
        0 12px 40px rgba(102, 126, 234, 0.3),
        0 6px 20px rgba(118, 75, 162, 0.2),
        inset 0 1px 0 rgba(255, 255, 255, 0.3);
}

.clock-header-enhanced {
    text-align: center;
    margin-bottom: 20px;
    position: relative;
    z-index: 2;
}

.clock-title-enhanced {
    color: white;
    font-size: 1.3rem;
    font-weight: 600;
    margin-bottom: 8px;
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
    letter-spacing: 0.5px;
}

.clock-subtitle-enhanced {
    color: rgba(255, 255, 255, 0.8);
    font-size: 0.9rem;
    font-weight: 400;
}

.clock-body-enhanced {
    display: flex;
    flex-direction: column;
    align-items: center;
    position: relative;
    z-index: 2;
}

/* Responsive Design for Enhanced Modules */
@media (max-width: 768px) {
    .calendar-header-enhanced {
        padding: 15px;
    }
    
    .calendar-month-enhanced {
        font-size: 1.2rem;
    }
    
    .calendar-nav-btn-enhanced {
        width: 35px;
        height: 35px;
    }
    
    .calendar-body-enhanced {
        padding: 15px;
    }
    
    .clock-module-enhanced {
        padding: 20px;
    }
    
    .clock-title-enhanced {
        font-size: 1.1rem;
    }
}

@media (max-width: 480px) {
    .calendar-legend-enhanced {
        flex-direction: column;
        gap: 10px;
    }
    
    .legend-item-enhanced {
        font-size: 0.8rem;
    }
    
    .clock-module-enhanced {
        padding: 15px;
    }
}

/* Comprehensive Mobile Optimization */
@media (max-width: 1200px) {
    .container-fluid {
        padding: 0 15px;
    }
    
    .stats-card {
        margin-bottom: 1rem;
    }
    
    .election-card {
        margin-bottom: 1.5rem;
    }
}

@media (max-width: 992px) {
    .welcome-banner {
        padding: 1.5rem;
        text-align: center;
    }
    
    .welcome-content {
        flex-direction: column;
        gap: 1rem;
    }
    
    .welcome-avatar {
        width: 80px;
        height: 80px;
    }
    
    .stats-number {
        font-size: 2rem;
    }
    
    .election-card-content {
        padding: 1.25rem;
    }
    
    .election-card-footer {
        padding: 1.25rem;
        flex-direction: column;
        gap: 1rem;
        align-items: stretch;
    }
    
    .election-actions {
        justify-content: center;
    }
}

@media (max-width: 768px) {
    .page-header {
        padding: 1rem 0;
    }
    
    .page-title {
        font-size: 1.75rem;
    }
    
    .welcome-banner {
        padding: 1.25rem;
        margin-bottom: 1.5rem;
    }
    
    .welcome-title {
        font-size: 1.5rem;
    }
    
    .welcome-subtitle {
        font-size: 0.9rem;
    }
    
    .stats-card {
        padding: 1.25rem;
        text-align: center;
    }
    
    .stats-number {
        font-size: 1.75rem;
    }
    
    .stats-label {
        font-size: 0.9rem;
    }
    
    .election-title {
        font-size: 1.1rem;
    }
    
    .election-description {
        font-size: 0.85rem;
        -webkit-line-clamp: 3;
    }
    
    .meta-item {
        font-size: 0.8rem;
    }
    
    .btn-action {
        padding: 0.6rem 1.2rem;
        font-size: 0.8rem;
    }
    
    .winners-grid {
        gap: 1.5rem;
    }
    
    .election-winner-card {
        padding: 1.25rem;
    }
    
    .election-winner-title {
        font-size: 1.2rem;
    }
    
    .election-stats {
        gap: 1rem;
    }
    
    .stat-number {
        font-size: 1.25rem;
    }
}

@media (max-width: 576px) {
    .container-fluid {
        padding: 0 10px;
    }
    
    .page-header {
        padding: 0.75rem 0;
    }
    
    .page-title {
        font-size: 1.5rem;
    }
    
    .welcome-banner {
        padding: 1rem;
        margin-bottom: 1rem;
    }
    
    .welcome-title {
        font-size: 1.25rem;
    }
    
    .welcome-subtitle {
        font-size: 0.85rem;
    }
    
    .welcome-time {
        font-size: 0.8rem;
        padding: 0.4rem 0.8rem;
    }
    
    .stats-card {
        padding: 1rem;
    }
    
    .stats-icon {
        width: 50px;
        height: 50px;
        margin-bottom: 0.75rem;
    }
    
    .stats-icon i {
        font-size: 1.25rem;
    }
    
    .stats-number {
        font-size: 1.5rem;
    }
    
    .stats-label {
        font-size: 0.85rem;
    }
    
    .election-card {
        margin-bottom: 1rem;
    }
    
    .election-card-content {
        padding: 1rem;
    }
    
    .election-title {
        font-size: 1rem;
        margin-bottom: 0.5rem;
    }
    
    .election-description {
        font-size: 0.8rem;
        margin-bottom: 1rem;
        -webkit-line-clamp: 2;
    }
    
    .election-meta {
        gap: 0.5rem;
        margin-bottom: 1rem;
    }
    
    .meta-item {
        font-size: 0.75rem;
    }
    
    .election-card-footer {
        padding: 1rem;
        gap: 0.75rem;
    }
    
    .btn-action {
        padding: 0.5rem 1rem;
        font-size: 0.75rem;
        flex: 1;
        justify-content: center;
    }
    
    .winners-section-header {
        padding: 1rem 0;
        flex-direction: column;
        gap: 1rem;
        text-align: center;
    }
    
    .winners-icon {
        width: 40px;
        height: 40px;
        font-size: 1.25rem;
    }
    
    .election-winner-card {
        padding: 1rem;
    }
    
    .election-winner-header {
        flex-direction: column;
        gap: 1rem;
        margin-bottom: 1rem;
    }
    
    .election-winner-title {
        font-size: 1.1rem;
    }
    
    .election-meta-info {
        flex-direction: column;
        gap: 0.5rem;
        align-items: flex-start;
    }
    
    .election-stats {
        gap: 0.75rem;
        justify-content: space-around;
    }
    
    .stat-number {
        font-size: 1.1rem;
    }
    
    .stat-label {
        font-size: 0.7rem;
    }
    
    .position-winners-modern {
        margin-top: 1rem;
    }
    
    .position-section-modern {
        padding: 1rem;
    }
    
    .position-title-container {
        gap: 0.75rem;
    }
    
    .position-icon-modern {
        width: 35px;
        height: 35px;
        font-size: 1rem;
    }
    
    .position-name-modern {
        font-size: 1rem;
    }
    
    .winner-card-modern {
        padding: 0.75rem;
        gap: 0.75rem;
    }
    
    .winner-info-modern h6 {
        font-size: 0.9rem;
    }
    
    .winner-details-modern {
        font-size: 0.75rem;
    }
    
    .winner-vote-modern {
        font-size: 0.8rem;
    }
}

@media (max-width: 480px) {
    .page-title {
        font-size: 1.25rem;
    }
    
    .welcome-banner {
        padding: 0.75rem;
    }
    
    .welcome-title {
        font-size: 1.1rem;
    }
    
    .welcome-subtitle {
        font-size: 0.8rem;
    }
    
    .stats-card {
        padding: 0.75rem;
    }
    
    .stats-icon {
        width: 45px;
        height: 45px;
    }
    
    .stats-number {
        font-size: 1.25rem;
    }
    
    .election-card-content {
        padding: 0.75rem;
    }
    
    .election-title {
        font-size: 0.95rem;
    }
    
    .election-description {
        font-size: 0.75rem;
    }
    
    .meta-item {
        font-size: 0.7rem;
    }
    
    .btn-action {
        padding: 0.4rem 0.8rem;
        font-size: 0.7rem;
    }
    
    .election-winner-card {
        padding: 0.75rem;
    }
    
    .election-winner-title {
        font-size: 1rem;
    }
    
    .stat-number {
        font-size: 1rem;
    }
    
    .calendar-day {
        font-size: 0.7rem;
    }
}

@media (max-width: 360px) {
    .container-fluid {
        padding: 0 8px;
    }
    
    .welcome-banner {
        padding: 0.5rem;
    }
    
    .stats-card {
        padding: 0.5rem;
    }
    
    .election-card-content {
        padding: 0.5rem;
    }
    
    .election-card-footer {
        padding: 0.5rem;
    }
    
    .btn-action {
        padding: 0.3rem 0.6rem;
        font-size: 0.65rem;
    }
}

/* Touch-friendly improvements */
@media (hover: none) and (pointer: coarse) {
    .btn-action {
        min-height: 44px;
        padding: 0.6rem 1.2rem;
    }
    
    .calendar-nav-btn-enhanced {
        min-width: 44px;
        min-height: 44px;
    }
    
    .election-menu {
        min-width: 44px;
        min-height: 44px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .calendar-day {
        min-height: 44px;
    }
}

/* High DPI displays */
@media (-webkit-min-device-pixel-ratio: 2), (min-resolution: 192dpi) {
    .stats-icon {
        border: 0.5px solid rgba(255, 255, 255, 0.1);
    }
    
    .election-card {
        border-width: 0.5px;
    }
    
    .winner-card-modern {
        border-width: 0.5px;
    }
}

/* Landscape orientation on mobile */
@media (max-width: 768px) and (orientation: landscape) {
    .welcome-banner {
        padding: 1rem 1.5rem;
    }
    
    .welcome-content {
        flex-direction: row;
        gap: 1.5rem;
    }
    
    .stats-card {
        padding: 1rem;
    }
    
    .election-card-footer {
        flex-direction: row;
        gap: 1rem;
    }
}

/* Loading States and Smooth Transitions */

/* Global Loading Overlay */
.page-loading {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(255, 255, 255, 0.95);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 9999;
    backdrop-filter: blur(5px);
    opacity: 1;
    visibility: visible;
    transition: all 0.3s ease;
}

.page-loading.hidden {
    opacity: 0;
    visibility: hidden;
}

.loading-spinner {
    width: 60px;
    height: 60px;
    border: 4px solid var(--gray-200);
    border-top: 4px solid var(--primary-color);
    border-radius: 50%;
    animation: spin 1s linear infinite;
    position: relative;
}

.loading-spinner::after {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    width: 20px;
    height: 20px;
    background: var(--primary-color);
    border-radius: 50%;
    transform: translate(-50%, -50%);
    animation: pulse 1.5s ease-in-out infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

@keyframes pulse {
    0%, 100% { opacity: 1; transform: translate(-50%, -50%) scale(1); }
    50% { opacity: 0.5; transform: translate(-50%, -50%) scale(0.8); }
}

/* Card Loading States */
.card-loading {
    position: relative;
    overflow: hidden;
}

.card-loading::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(
        90deg,
        transparent,
        rgba(255, 255, 255, 0.4),
        transparent
    );
    animation: shimmer 1.5s infinite;
    z-index: 1;
}

@keyframes shimmer {
    0% { left: -100%; }
    100% { left: 100%; }
}

/* Skeleton Loading for Content */
.skeleton {
    background: linear-gradient(
        90deg,
        var(--gray-200) 25%,
        var(--gray-100) 50%,
        var(--gray-200) 75%
    );
    background-size: 200% 100%;
    animation: skeleton-loading 1.5s infinite;
    border-radius: var(--radius-md);
}

@keyframes skeleton-loading {
    0% { background-position: 200% 0; }
    100% { background-position: -200% 0; }
}

.skeleton-text {
    height: 1rem;
    margin-bottom: 0.5rem;
}

.skeleton-text.short {
    width: 60%;
}

.skeleton-text.medium {
    width: 80%;
}

.skeleton-text.long {
    width: 100%;
}

.skeleton-avatar {
    width: 60px;
    height: 60px;
    border-radius: 50%;
}

.skeleton-button {
    height: 40px;
    width: 120px;
    border-radius: var(--radius-lg);
}

/* Button Loading States */
.btn-loading {
    position: relative;
    color: transparent !important;
    pointer-events: none;
}

.btn-loading::after {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    width: 20px;
    height: 20px;
    margin: -10px 0 0 -10px;
    border: 2px solid transparent;
    border-top: 2px solid currentColor;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

/* Smooth Page Transitions */
.page-content {
    opacity: 0;
    transform: translateY(20px);
    transition: all 0.6s cubic-bezier(0.4, 0.0, 0.2, 1);
}

.page-content.loaded {
    opacity: 1;
    transform: translateY(0);
}

/* Staggered Animation for Cards */
.stats-card,
.election-card,
.election-winner-card {
    opacity: 0;
    transform: translateY(30px);
    transition: all 0.6s cubic-bezier(0.4, 0.0, 0.2, 1);
}

.stats-card.animate-in,
.election-card.animate-in,
.election-winner-card.animate-in {
    opacity: 1;
    transform: translateY(0);
}

/* Stagger delays */
.stats-card:nth-child(1) { transition-delay: 0.1s; }
.stats-card:nth-child(2) { transition-delay: 0.2s; }
.stats-card:nth-child(3) { transition-delay: 0.3s; }
.stats-card:nth-child(4) { transition-delay: 0.4s; }

.election-card:nth-child(1) { transition-delay: 0.1s; }
.election-card:nth-child(2) { transition-delay: 0.2s; }
.election-card:nth-child(3) { transition-delay: 0.3s; }
.election-card:nth-child(4) { transition-delay: 0.4s; }

/* Smooth Hover Transitions */
.stats-card,
.election-card,
.election-winner-card,
.winner-card-modern,
.calendar-module-enhanced,
.clock-module-enhanced {
    transition: all 0.3s cubic-bezier(0.4, 0.0, 0.2, 1);
}

/* Interactive Element Transitions */
.btn-action,
.calendar-nav-btn-enhanced,
.election-menu {
    transition: all 0.2s cubic-bezier(0.4, 0.0, 0.2, 1);
}

.btn-action:hover,
.calendar-nav-btn-enhanced:hover {
    transform: translateY(-2px);
}

.btn-action:active,
.calendar-nav-btn-enhanced:active {
    transform: translateY(0);
    transition-duration: 0.1s;
}

/* Progress Bar Animations */
.progress-bar {
    transition: width 0.8s cubic-bezier(0.4, 0.0, 0.2, 1);
    position: relative;
    overflow: hidden;
}

.progress-bar::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    bottom: 0;
    right: 0;
    background: linear-gradient(
        90deg,
        transparent,
        rgba(255, 255, 255, 0.3),
        transparent
    );
    animation: progress-shine 2s infinite;
}

@keyframes progress-shine {
    0% { transform: translateX(-100%); }
    100% { transform: translateX(100%); }
}

/* Number Counter Animation */
.stats-number {
    transition: all 0.3s ease;
}

.stats-number.counting {
    animation: number-bounce 0.6s ease;
}

@keyframes number-bounce {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.1); }
}

/* Fade In Animation for Dynamic Content */
.fade-in {
    animation: fadeInUp 0.6s cubic-bezier(0.4, 0.0, 0.2, 1);
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Tooltip Transitions */
.tooltip {
    transition: all 0.2s cubic-bezier(0.4, 0.0, 0.2, 1);
    transform: translateY(5px);
    opacity: 0;
}

.tooltip.show {
    transform: translateY(0);
    opacity: 1;
}

/* Calendar Day Transitions */
.calendar-day {
    transition: all 0.2s cubic-bezier(0.4, 0.0, 0.2, 1);
}

.calendar-day:hover {
    transform: scale(1.05);
}

.calendar-day:active {
    transform: scale(0.95);
    transition-duration: 0.1s;
}

/* Clock Hand Smooth Movement */
.hand {
    transition: transform 0.5s cubic-bezier(0.4, 0.0, 0.2, 1);
}

.second-hand {
    transition: transform 0.1s cubic-bezier(0.4, 0.0, 0.2, 1);
}

/* Reduce motion for accessibility */
@media (prefers-reduced-motion: reduce) {
    *,
    *::before,
    *::after {
        animation-duration: 0.01ms !important;
        animation-iteration-count: 1 !important;
        transition-duration: 0.01ms !important;
    }
    
    .loading-spinner,
    .progress-bar::after,
    .skeleton {
        animation: none !important;
    }
    
    .page-content,
    .stats-card,
    .election-card,
    .election-winner-card {
        opacity: 1 !important;
        transform: none !important;
    }
}
.timezone-info {
    animation: fadeIn 0.5s ease-in;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

.digital-time {
    transition: all 0.3s ease;
    text-align: center;
    margin-top: clamp(15px, 4vw, 25px);
    font-family: 'Segoe UI', 'Arial', sans-serif;
    padding: clamp(8px, 2vw, 16px);
}

.digital-time:hover {
    transform: translateY(-2px);
}

#digitalTime {
    font-size: clamp(1.5rem, 5vw, 2.5rem);
    font-weight: 700;
    color: #007bff;
    text-shadow: 
        2px 2px 6px rgba(0,0,0,0.2),
        0 0 10px rgba(0, 123, 255, 0.3);
    margin-bottom: clamp(6px, 1.5vw, 12px);
    background: linear-gradient(135deg, #007bff 0%, #0056b3 50%, #004085 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    letter-spacing: 0.05em;
}

#digitalDate {
    font-size: clamp(0.9rem, 2.5vw, 1.2rem);
    color: #6c757d;
    margin-bottom: clamp(4px, 1vw, 8px);
    font-weight: 500;
    text-shadow: 0 1px 2px rgba(0,0,0,0.1);
}

.timezone-info .badge {
    font-size: clamp(0.8rem, 2vw, 1rem);
    padding: clamp(4px, 1vw, 8px) clamp(8px, 2vw, 12px);
}

.clock-face {
    transition: box-shadow 0.5s ease;
}

.analog-clock:hover .clock-face {
    box-shadow: 
        0 12px 40px rgba(13, 110, 253, 0.3),
        inset 0 2px 4px rgba(255, 255, 255, 0.9),
        inset 0 -2px 4px rgba(0, 0, 0, 0.1);
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .analog-clock {
        width: 160px;
        height: 160px;
    }
    
    .clock-number {
        font-size: 14px;
    }
    
    .hour-hand {
        height: 45px;
    }
    
    .minute-hand {
        height: 60px;
    }
    
    .second-hand {
        height: 70px;
    }
    
    .calendar-day {
        font-size: 0.8rem;
    }
}

@media (max-width: 576px) {
    .analog-clock {
        width: 140px;
        height: 140px;
    }
    
    .clock-number {
        font-size: 12px;
    }
    
    .digital-time {
        margin-top: 1rem !important;
    }
    
    #digitalTime {
        font-size: 1rem !important;
    }
}

/* Enhanced Winners Section Styling */
.winners-section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1.5rem 0;
    border-bottom: 2px solid rgba(0, 123, 255, 0.1);
}

.winners-section-header .section-title {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.winners-icon {
    background: linear-gradient(135deg, #ffc107 0%, #ff8f00 100%);
    color: white;
    width: 50px;
    height: 50px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    box-shadow: 0 4px 15px rgba(255, 193, 7, 0.3);
}

.winners-grid {
    display: grid;
    gap: 2rem;
}

.election-winner-card {
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.95) 0%, rgba(248, 249, 250, 0.95) 100%);
    border-radius: 16px;
    padding: 1.5rem;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.08);
    border: 1px solid rgba(255, 255, 255, 0.2);
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.election-winner-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #ffc107 0%, #ff8f00 50%, #ffc107 100%);
}

.election-winner-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 40px rgba(0, 0, 0, 0.12);
}

.election-winner-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 1.5rem;
}

.election-winner-title {
    font-size: 1.4rem;
    font-weight: 700;
    color: #2c3e50;
    margin-bottom: 0.5rem;
}

.election-meta-info {
    display: flex;
    gap: 1rem;
    align-items: center;
}

.meta-badge.completed {
    background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
    color: white;
    padding: 0.25rem 0.75rem;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 0.25rem;
}

.completion-date {
    color: #6c757d;
    font-size: 0.9rem;
    display: flex;
    align-items: center;
    gap: 0.25rem;
}

.election-stats {
    display: flex;
    gap: 1.5rem;
}

.stat-item {
    text-align: center;
}

.stat-number {
    display: block;
    font-size: 1.5rem;
    font-weight: 700;
    color: #007bff;
}

.stat-label {
    font-size: 0.8rem;
    color: #6c757d;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.position-winners-modern {
    margin-top: 1.5rem;
}

.position-section-modern {
    background: rgba(255, 255, 255, 0.6);
    border-radius: 12px;
    padding: 1.5rem;
    border: 1px solid rgba(0, 0, 0, 0.05);
}

.position-header-modern {
    margin-bottom: 1.5rem;
}

.position-title-container {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.position-icon-modern {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
    background: rgba(255, 255, 255, 0.8);
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
}

.position-name-modern {
    font-size: 1.2rem;
    font-weight: 600;
    color: #2c3e50;
    margin: 0;
}

.winners-count-badge {
    background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
    color: white;
    padding: 0.25rem 0.75rem;
    border-radius: 15px;
    font-size: 0.8rem;
    font-weight: 600;
}

.winners-cards-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 1rem;
}

.winner-card-modern {
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.9) 0%, rgba(248, 249, 250, 0.9) 100%);
    border-radius: 12px;
    padding: 1.25rem;
    border: 1px solid rgba(0, 0, 0, 0.08);
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.winner-card-modern::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: linear-gradient(90deg, #28a745 0%, #20c997 100%);
}

.winner-card-modern:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
}

.winner-card-header {
    display: flex;
    gap: 1rem;
    margin-bottom: 1rem;
}

.winner-avatar-section {
    position: relative;
}

.winner-avatar-modern {
    width: 50px;
    height: 50px;
    background: linear-gradient(135deg, #6c757d 0%, #495057 100%);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.2rem;
}

.winner-crown-badge {
    position: absolute;
    top: -5px;
    right: -5px;
    width: 20px;
    height: 20px;
    background: linear-gradient(135deg, #ffc107 0%, #ff8f00 100%);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 0.7rem;
    box-shadow: 0 2px 8px rgba(255, 193, 7, 0.4);
}

.winner-info-section {
    flex: 1;
}

.winner-name-modern {
    font-size: 1.1rem;
    font-weight: 600;
    color: #2c3e50;
    margin: 0 0 0.5rem 0;
}

.winner-details-modern {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

.college-info, .section-info {
    font-size: 0.85rem;
    color: #6c757d;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.winner-card-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-top: 1rem;
    border-top: 1px solid rgba(0, 0, 0, 0.05);
}

.vote-display-modern {
    display: flex;
    align-items: baseline;
    gap: 0.25rem;
}

.vote-number {
    font-size: 1.3rem;
    font-weight: 700;
    color: #28a745;
}

.vote-label {
    font-size: 0.8rem;
    color: #6c757d;
}

.winner-badge-modern {
    background: linear-gradient(135deg, #ffc107 0%, #ff8f00 100%);
    color: white;
    padding: 0.25rem 0.75rem;
    border-radius: 15px;
    font-size: 0.8rem;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 0.25rem;
}

/* Legacy Election Winners Styling */
.election-winners-section {
    border-left: 4px solid #ffc107;
    padding-left: 1rem;
    background: linear-gradient(135deg, rgba(255, 193, 7, 0.05) 0%, rgba(255, 193, 7, 0.02) 100%);
    border-radius: 0 8px 8px 0;
}

.winner-card {
    background: rgba(255, 255, 255, 0.9);
    border: 1px solid rgba(255, 193, 7, 0.2);
    border-radius: 12px;
    padding: 1rem;
    transition: all 0.3s ease;
    height: 100%;
    position: relative;
    overflow: hidden;
}

.winner-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: linear-gradient(90deg, #ffc107 0%, #ffed4e 100%);
}

.winner-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(255, 193, 7, 0.15);
    border-color: #ffc107;
}

.winner-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 50px;
    height: 50px;
    background: linear-gradient(135deg, rgba(255, 193, 7, 0.1) 0%, rgba(255, 193, 7, 0.05) 100%);
    border-radius: 50%;
    border: 2px solid rgba(255, 193, 7, 0.2);
}

.winner-position {
    font-size: 0.75rem;
    letter-spacing: 0.5px;
}

.winner-name h6 {
    color: #2c3e50;
    font-size: 1rem;
}

.winner-details {
    font-size: 0.8rem;
}

.winner-votes .badge {
    font-size: 0.75rem;
    padding: 0.4rem 0.8rem;
    border-radius: 20px;
    font-weight: 600;
}

@media (max-width: 768px) {
    .election-winners-section {
        border-left: none;
        border-top: 4px solid #ffc107;
        padding-left: 0;
        padding-top: 1rem;
        border-radius: 8px 8px 0 0;
    }
    
    .winner-card {
        margin-bottom: 1rem;
    }
}
</style>

<script>
// Statistics Animation and Current Time
class DashboardEnhancements {
    constructor() {
        this.init();
    }
    
    init() {
        this.animateStats();
        this.updateDateTime();
        this.startDateTimeUpdater();
    }
    
    animateStats() {
        const statsNumbers = document.querySelectorAll('.stats-number');
        
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const target = parseInt(entry.target.getAttribute('data-target'));
                    this.countUp(entry.target, target);
                    observer.unobserve(entry.target);
                }
            });
        });
        
        statsNumbers.forEach(number => {
            observer.observe(number);
        });
    }
    
    countUp(element, target) {
        let current = 0;
        const increment = target / 50;
        const timer = setInterval(() => {
            current += increment;
            if (current >= target) {
                element.textContent = target;
                clearInterval(timer);
            } else {
                element.textContent = Math.floor(current);
            }
        }, 30);
    }
    
    updateDateTime() {
        const now = new Date();
        const options = {
            timeZone: 'Asia/Manila',
            year: 'numeric',
            month: 'long',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: true
        };
        
        const dateTimeString = now.toLocaleString('en-US', options);
        const dateTimeElement = document.getElementById('currentDateTime');
        if (dateTimeElement) {
            dateTimeElement.textContent = dateTimeString;
        }
    }
    
    startDateTimeUpdater() {
        setInterval(() => {
            this.updateDateTime();
        }, 1000);
    }
}

// Election Progress and Countdown functionality
class ElectionEnhancements {
    constructor() {
        this.init();
    }
    
    init() {
        this.updateProgressBars();
        this.updateCountdowns();
        this.startCountdownUpdater();
    }
    
    updateProgressBars() {
        const progressBars = document.querySelectorAll('.progress-bar');
        
        progressBars.forEach(bar => {
            const startDate = new Date(bar.getAttribute('data-start'));
            const endDate = new Date(bar.getAttribute('data-end'));
            const now = new Date();
            
            const totalDuration = endDate - startDate;
            const elapsed = now - startDate;
            const progress = Math.max(0, Math.min(100, (elapsed / totalDuration) * 100));
            
            setTimeout(() => {
                bar.style.width = progress + '%';
            }, 500);
        });
    }
    
    updateCountdowns() {
        const countdownElements = document.querySelectorAll('.progress-time');
        
        countdownElements.forEach(element => {
            const endDate = new Date(element.getAttribute('data-end-date'));
            const now = new Date();
            const timeLeft = endDate - now;
            
            if (timeLeft > 0) {
                const days = Math.floor(timeLeft / (1000 * 60 * 60 * 24));
                const hours = Math.floor((timeLeft % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                const minutes = Math.floor((timeLeft % (1000 * 60 * 60)) / (1000 * 60));
                
                if (days > 0) {
                    element.textContent = `${days}d ${hours}h ${minutes}m`;
                } else if (hours > 0) {
                    element.textContent = `${hours}h ${minutes}m`;
                } else {
                    element.textContent = `${minutes}m`;
                }
            } else {
                element.textContent = 'Ended';
                element.style.color = 'var(--danger-color)';
            }
        });
    }
    
    startCountdownUpdater() {
        setInterval(() => {
            this.updateCountdowns();
        }, 60000); // Update every minute
    }
}

// Calendar functionality
class ElectionCalendar {
    constructor() {
        this.currentDate = new Date();
        this.electionDates = [];
        this.init();
    }
    
    async init() {
        await this.loadElectionDates();
        this.render();
        this.bindEvents();
    }
    
    async loadElectionDates() {
        try {
            const response = await fetch('get_election_dates.php');
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            const data = await response.json();
            this.electionDates = Array.isArray(data) ? data : [];
        } catch (error) {
            console.error('Error loading election dates:', error);
            // Fallback to sample data for demonstration
            const today = new Date();
            const nextWeek = new Date(today);
            nextWeek.setDate(today.getDate() + 7);
            const nextMonth = new Date(today);
            nextMonth.setMonth(today.getMonth() + 1);
            
            this.electionDates = [
                {
                    id: 1,
                    title: 'Student Council Election',
                    description: 'Annual student council election',
                    start_date: today.toISOString().split('T')[0],
                    end_date: nextWeek.toISOString().split('T')[0],
                    status: 'active'
                },
                {
                    id: 2,
                    title: 'Department Representative Election',
                    description: 'Election for department representatives',
                    start_date: nextMonth.toISOString().split('T')[0],
                    end_date: new Date(nextMonth.getTime() + 3 * 24 * 60 * 60 * 1000).toISOString().split('T')[0],
                    status: 'upcoming'
                }
            ];
            console.log('Using sample election data for calendar display');
        }
    }
    
    showCalendarError(message) {
        const grid = document.getElementById('calendar-grid');
        if (grid) {
            grid.innerHTML = `
                <div style="grid-column: 1 / -1; padding: 20px; text-align: center; color: #6c757d;">
                    <i class="fas fa-exclamation-triangle mb-2"></i><br>
                    ${message}
                </div>
            `;
        }
    }
    
    render() {
        const monthNames = [
            'January', 'February', 'March', 'April', 'May', 'June',
            'July', 'August', 'September', 'October', 'November', 'December'
        ];
        
        const dayNames = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
        
        document.getElementById('currentMonth').textContent = 
            `${monthNames[this.currentDate.getMonth()]} ${this.currentDate.getFullYear()}`;
        
        const grid = document.getElementById('calendar-grid');
        grid.innerHTML = '';
        
        // Add day headers
        dayNames.forEach(day => {
            const dayHeader = document.createElement('div');
            dayHeader.className = 'calendar-header-cell';
            dayHeader.textContent = day;
            grid.appendChild(dayHeader);
        });
        
        const firstDay = new Date(this.currentDate.getFullYear(), this.currentDate.getMonth(), 1);
        const lastDay = new Date(this.currentDate.getFullYear(), this.currentDate.getMonth() + 1, 0);
        const startDate = new Date(firstDay);
        startDate.setDate(startDate.getDate() - firstDay.getDay());
        
        const today = new Date();
        
        for (let i = 0; i < 42; i++) {
            const cellDate = new Date(startDate);
            cellDate.setDate(startDate.getDate() + i);
            
            const dayCell = document.createElement('div');
            dayCell.className = 'calendar-day';
            dayCell.textContent = cellDate.getDate();
            
            if (cellDate.getMonth() !== this.currentDate.getMonth()) {
                dayCell.classList.add('other-month');
            }
            
            if (cellDate.toDateString() === today.toDateString()) {
                dayCell.classList.add('today');
            }
            
            // Check for election dates
            const dateStr = cellDate.toISOString().split('T')[0];
            const election = this.electionDates.find(e => 
                dateStr >= e.start_date && dateStr <= e.end_date
            );
            
            if (election) {
                if (dateStr === election.start_date || dateStr === election.end_date) {
                    dayCell.classList.add('election-day');
                } else {
                    dayCell.classList.add('active-period');
                }
                
                // Add hover events for election tooltip
                dayCell.addEventListener('mouseenter', (e) => {
                    this.showElectionTooltip(e, election, dateStr);
                });
                
                dayCell.addEventListener('mouseleave', () => {
                    this.hideElectionTooltip();
                });
                
                // Store election data for tooltip
                dayCell.setAttribute('data-election-id', election.id);
            }
            
            grid.appendChild(dayCell);
        }
    }
    
    bindEvents() {
        document.getElementById('prevMonth').addEventListener('click', () => {
            this.currentDate.setMonth(this.currentDate.getMonth() - 1);
            this.render();
        });
        
        document.getElementById('nextMonth').addEventListener('click', () => {
            this.currentDate.setMonth(this.currentDate.getMonth() + 1);
            this.render();
        });
    }
    
    showElectionTooltip(event, election, currentDate) {
        // Remove existing tooltip
        this.hideElectionTooltip();
        
        // Create tooltip element
        const tooltip = document.createElement('div');
        tooltip.className = 'election-tooltip';
        tooltip.id = 'election-tooltip';
        
        // Calculate countdown
        const now = new Date();
        const endDate = new Date(election.end_date + 'T23:59:59');
        const startDate = new Date(election.start_date + 'T00:00:00');
        
        let countdownText = '';
        let status = election.status;
        
        if (now < startDate) {
            // Election hasn't started yet
            const timeUntilStart = startDate - now;
            countdownText = this.formatCountdown(timeUntilStart, 'Starts in: ');
            status = 'upcoming';
        } else if (now >= startDate && now <= endDate) {
            // Election is active
            const timeUntilEnd = endDate - now;
            countdownText = this.formatCountdown(timeUntilEnd, 'Ends in: ');
            status = 'active';
        } else {
            // Election has ended
            countdownText = 'Election Ended';
            status = 'completed';
        }
        
        // Build tooltip content
        tooltip.innerHTML = `
            <div class="tooltip-title">${election.title}</div>
            <div class="tooltip-status ${status}">${status}</div>
            <div class="tooltip-dates">
                ${this.formatDate(election.start_date)} - ${this.formatDate(election.end_date)}
            </div>
            <div class="tooltip-countdown">${countdownText}</div>
        `;
        
        // Position tooltip
        const calendarContainer = document.querySelector('.calendar-container');
        calendarContainer.appendChild(tooltip);
        
        const rect = event.target.getBoundingClientRect();
        const containerRect = calendarContainer.getBoundingClientRect();
        
        // Calculate position relative to calendar container
        const left = rect.left - containerRect.left + (rect.width / 2);
        const top = rect.top - containerRect.top - 10;
        
        tooltip.style.left = `${left}px`;
        tooltip.style.top = `${top}px`;
        tooltip.style.transform = 'translateX(-50%) translateY(-100%)';
        
        // Show tooltip with animation
        setTimeout(() => {
            tooltip.classList.add('show');
        }, 10);
        
        // Update countdown every second if election is active
        if (status === 'active' || status === 'upcoming') {
            this.countdownInterval = setInterval(() => {
                const tooltipElement = document.getElementById('election-tooltip');
                if (tooltipElement) {
                    const countdownElement = tooltipElement.querySelector('.tooltip-countdown');
                    if (countdownElement) {
                        const now = new Date();
                        let timeLeft, prefix;
                        
                        if (status === 'upcoming') {
                            timeLeft = startDate - now;
                            prefix = 'Starts in: ';
                        } else {
                            timeLeft = endDate - now;
                            prefix = 'Ends in: ';
                        }
                        
                        if (timeLeft > 0) {
                            countdownElement.textContent = this.formatCountdown(timeLeft, prefix);
                        } else {
                            countdownElement.textContent = status === 'upcoming' ? 'Election Started!' : 'Election Ended!';
                            clearInterval(this.countdownInterval);
                        }
                    }
                }
            }, 1000);
        }
    }
    
    hideElectionTooltip() {
        const tooltip = document.getElementById('election-tooltip');
        if (tooltip) {
            tooltip.remove();
        }
        
        // Clear countdown interval
        if (this.countdownInterval) {
            clearInterval(this.countdownInterval);
            this.countdownInterval = null;
        }
    }
    
    formatCountdown(milliseconds, prefix = '') {
        const totalSeconds = Math.floor(milliseconds / 1000);
        const days = Math.floor(totalSeconds / (24 * 3600));
        const hours = Math.floor((totalSeconds % (24 * 3600)) / 3600);
        const minutes = Math.floor((totalSeconds % 3600) / 60);
        const seconds = totalSeconds % 60;
        
        if (days > 0) {
            return `${prefix}${days}d ${hours}h ${minutes}m`;
        } else if (hours > 0) {
            return `${prefix}${hours}h ${minutes}m ${seconds}s`;
        } else if (minutes > 0) {
            return `${prefix}${minutes}m ${seconds}s`;
        } else {
            return `${prefix}${seconds}s`;
        }
    }
    
    formatDate(dateString) {
        const date = new Date(dateString);
        return date.toLocaleDateString('en-US', {
            month: 'short',
            day: 'numeric',
            year: 'numeric'
        });
    }
}

// Analog Clock functionality
class AnalogClock {
    constructor() {
        this.init();
    }
    
    init() {
        this.createClockNumbers();
        this.updateClock();
        setInterval(() => this.updateClock(), 1000);
    }
    
    createClockNumbers() {
        const numbersContainer = document.getElementById('clockNumbers');
        if (!numbersContainer) return;
        
        numbersContainer.innerHTML = '';
        
        // Get current clock size for responsive calculations
        const clockElement = document.querySelector('.analog-clock');
        const clockSize = clockElement ? clockElement.offsetWidth : 300;
        const numberRadius = clockSize * 0.35; // 35% of clock size for number positioning
        
        for (let i = 1; i <= 12; i++) {
            // Calculate angle for each number (12 is at top, so start at -90 degrees)
            const angleInDegrees = (i * 30) - 90;
            const angleInRadians = angleInDegrees * (Math.PI / 180);
            
            // Calculate responsive position using trigonometry
            const x = Math.cos(angleInRadians) * numberRadius;
            const y = Math.sin(angleInRadians) * numberRadius;
            
            const numberDiv = document.createElement('div');
            numberDiv.className = 'clock-number';
            numberDiv.textContent = i;
            
            // Position the number using calc() for proper centering
            numberDiv.style.left = `calc(50% + ${x}px)`;
            numberDiv.style.top = `calc(50% + ${y}px)`;
            
            // Store angle and position data for potential future use
            numberDiv.setAttribute('data-angle', angleInDegrees);
            numberDiv.setAttribute('data-position', i);
            
            // Add optimized hover effects
            numberDiv.addEventListener('mouseenter', function() {
                this.style.transform = 'translate(-50%, -50%) scale(1.15)';
                this.style.transition = 'transform 0.2s cubic-bezier(0.4, 0.0, 0.2, 1)';
            });
            
            numberDiv.addEventListener('mouseleave', function() {
                this.style.transform = 'translate(-50%, -50%) scale(1)';
            });
            
            numbersContainer.appendChild(numberDiv);
        }
    }
    
    updateClock() {
        // Philippine Standard Time (UTC+8)
        const now = new Date();
        const utc = now.getTime() + (now.getTimezoneOffset() * 60000);
        const pst = new Date(utc + (8 * 3600000));
        
        const hours = pst.getHours() % 12;
        const minutes = pst.getMinutes();
        const seconds = pst.getSeconds();
        const milliseconds = pst.getMilliseconds();
        
        // Calculate precise angles for hands with smooth animation
        const hourAngle = (hours * 30) + (minutes * 0.5) + (seconds * 0.00833);
        const minuteAngle = (minutes * 6) + (seconds * 0.1);
        const secondAngle = (seconds * 6) + (milliseconds * 0.006); // Smooth second movement
        
        // Cache DOM elements for better performance
        if (!this.elements) {
            this.elements = {
                hourHand: document.getElementById('hourHand'),
                minuteHand: document.getElementById('minuteHand'),
                secondHand: document.getElementById('secondHand'),
                digitalTime: document.getElementById('digitalTime'),
                digitalDate: document.getElementById('digitalDate'),
                clockFace: document.querySelector('.clock-face')
            };
        }
        
        const { hourHand, minuteHand, secondHand, digitalTime, digitalDate, clockFace } = this.elements;
        
        // Update hands with hardware acceleration
        if (hourHand) {
            hourHand.style.transform = `rotate(${hourAngle}deg)`;
            hourHand.style.willChange = 'transform';
        }
        if (minuteHand) {
            minuteHand.style.transform = `rotate(${minuteAngle}deg)`;
            minuteHand.style.willChange = 'transform';
        }
        if (secondHand) {
            secondHand.style.transform = `rotate(${secondAngle}deg)`;
            secondHand.style.willChange = 'transform';
            secondHand.style.setProperty('--second-angle', `${secondAngle}deg`);
        }
        
        // Update digital time (only when seconds change to reduce DOM updates)
        if (!this.lastSecond || this.lastSecond !== seconds) {
            const timeStr = pst.toLocaleTimeString('en-US', {
                hour12: true,
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit'
            });
            
            if (digitalTime) digitalTime.textContent = timeStr;
            this.lastSecond = seconds;
        }
        
        // Update date (only when day changes)
        const currentDay = pst.getDate();
        if (!this.lastDay || this.lastDay !== currentDay) {
            const dateStr = pst.toLocaleDateString('en-US', {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            });
            
            if (digitalDate) digitalDate.textContent = dateStr;
            this.lastDay = currentDay;
        }
        
        // Add subtle glow effect on the hour for visual feedback
        const currentHour = pst.getHours();
        if (clockFace && (!this.lastHour || this.lastHour !== currentHour)) {
            if (currentHour >= 6 && currentHour < 18) {
                clockFace.style.boxShadow = `
                    0 8px 32px rgba(13, 110, 253, 0.3),
                    inset 0 2px 4px rgba(255, 255, 255, 0.9),
                    inset 0 -2px 4px rgba(0, 0, 0, 0.1)`;
            } else {
                clockFace.style.boxShadow = `
                    0 8px 32px rgba(13, 110, 253, 0.2),
                    inset 0 2px 4px rgba(255, 255, 255, 0.8),
                    inset 0 -2px 4px rgba(0, 0, 0, 0.1)`;
            }
            this.lastHour = currentHour;
        }
    }
    
    // Handle window resize for responsive clock
    handleResize() {
        // Debounce resize events
        clearTimeout(this.resizeTimeout);
        this.resizeTimeout = setTimeout(() => {
            this.createClockNumbers(); // Recreate numbers with new responsive sizing
        }, 250);
    }
}

// Loading States and Animation Manager
class LoadingManager {
    constructor() {
        this.init();
    }
    
    init() {
        this.createPageLoader();
        this.initializeAnimations();
        this.setupIntersectionObserver();
        this.enhanceButtons();
        this.animateNumbers();
    }
    
    createPageLoader() {
        // Create loading overlay
        const loader = document.createElement('div');
        loader.className = 'page-loading';
        loader.innerHTML = `
            <div class="loading-spinner"></div>
        `;
        document.body.appendChild(loader);
        
        // Hide loader after content is ready
        setTimeout(() => {
            loader.classList.add('hidden');
            document.querySelector('.page-content')?.classList.add('loaded');
            setTimeout(() => loader.remove(), 300);
        }, 800);
    }
    
    initializeAnimations() {
        // Add page-content class to main container
        const mainContent = document.querySelector('.container-fluid');
        if (mainContent) {
            mainContent.classList.add('page-content');
        }
        
        // Animate cards with stagger effect
        setTimeout(() => {
            this.animateCards('.stats-card', 100);
            this.animateCards('.election-card', 150);
            this.animateCards('.election-winner-card', 200);
        }, 900);
    }
    
    animateCards(selector, delay) {
        const cards = document.querySelectorAll(selector);
        cards.forEach((card, index) => {
            setTimeout(() => {
                card.classList.add('animate-in');
            }, delay + (index * 100));
        });
    }
    
    setupIntersectionObserver() {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('fade-in');
                    observer.unobserve(entry.target);
                }
            });
        }, {
            threshold: 0.1,
            rootMargin: '50px'
        });
        
        // Observe elements that should fade in on scroll
        const observeElements = document.querySelectorAll(
            '.calendar-module-enhanced, .clock-module-enhanced, .position-section-modern'
        );
        observeElements.forEach(el => observer.observe(el));
    }
    
    enhanceButtons() {
        // Add loading states to buttons
        document.querySelectorAll('.btn-action').forEach(btn => {
            btn.addEventListener('click', (e) => {
                if (!btn.classList.contains('btn-loading')) {
                    btn.classList.add('btn-loading');
                    
                    // Simulate loading (remove in real implementation)
                    setTimeout(() => {
                        btn.classList.remove('btn-loading');
                    }, 2000);
                }
            });
        });
    }
    
    animateNumbers() {
        // Animate statistics numbers
        const numberElements = document.querySelectorAll('.stats-number');
        numberElements.forEach(el => {
            const finalNumber = parseInt(el.textContent);
            if (!isNaN(finalNumber)) {
                this.countUpAnimation(el, 0, finalNumber, 1500);
            }
        });
    }
    
    countUpAnimation(element, start, end, duration) {
        const startTime = performance.now();
        const range = end - start;
        
        const animate = (currentTime) => {
            const elapsed = currentTime - startTime;
            const progress = Math.min(elapsed / duration, 1);
            
            // Easing function for smooth animation
            const easeOutQuart = 1 - Math.pow(1 - progress, 4);
            const current = Math.floor(start + (range * easeOutQuart));
            
            element.textContent = current;
            element.classList.add('counting');
            
            if (progress < 1) {
                requestAnimationFrame(animate);
            } else {
                element.textContent = end;
                element.classList.remove('counting');
            }
        };
        
        requestAnimationFrame(animate);
    }
    
    // Method to show loading state for specific cards
    showCardLoading(cardSelector) {
        const cards = document.querySelectorAll(cardSelector);
        cards.forEach(card => {
            card.classList.add('card-loading');
        });
    }
    
    // Method to hide loading state
    hideCardLoading(cardSelector) {
        const cards = document.querySelectorAll(cardSelector);
        cards.forEach(card => {
            card.classList.remove('card-loading');
        });
    }
    
    // Method to create skeleton loading
    createSkeleton(container, type = 'card') {
        const skeletonHTML = {
            card: `
                <div class="skeleton skeleton-text long"></div>
                <div class="skeleton skeleton-text medium"></div>
                <div class="skeleton skeleton-text short"></div>
                <div class="skeleton skeleton-button"></div>
            `,
            avatar: `
                <div class="skeleton skeleton-avatar"></div>
                <div class="skeleton skeleton-text medium"></div>
            `,
            text: `
                <div class="skeleton skeleton-text long"></div>
                <div class="skeleton skeleton-text medium"></div>
            `
        };
        
        if (container) {
            container.innerHTML = skeletonHTML[type] || skeletonHTML.card;
        }
    }
}

// Global variable to store current election ID for passkey verification
let currentElectionId = null;

// Passkey authentication function
function requestPasskey(element) {
    currentElectionId = element.getAttribute('data-election-id');
    
    // Reset form and show modal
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
    
    return false;
}

// Initialize modules when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    // Initialize loading manager first
    const loadingManager = new LoadingManager();
    
    // Initialize all dashboard components
    new DashboardEnhancements();
    new ElectionEnhancements();
    new ElectionCalendar();
    const clock = new AnalogClock();
    
    // Add resize event listener for responsive behavior
    window.addEventListener('resize', () => clock.handleResize());
    
    // Make loading manager globally available for other scripts
    window.loadingManager = loadingManager;
    
    // Passkey Modal Functionality
    const passkeyModal = new bootstrap.Modal(document.getElementById('passkeyModal'));
    const passkeyForm = document.getElementById('passkeyForm');
    const passkeyInput = document.getElementById('passkey');
    const passkeyError = document.getElementById('passkeyError');
    const verifyBtn = document.getElementById('verifyPasskey');
    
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

<!-- Passkey Verification Modal -->
<div class="modal fade" id="passkeyModal" tabindex="-1" aria-labelledby="passkeyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="passkeyModalLabel">
                    <i class="fas fa-key me-2"></i>Election Passkey Required
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted">Please enter the passkey to access this election</p>
                
                <form id="passkeyForm">
                    <div class="mb-3">
                        <label for="passkey" class="form-label fw-semibold">
                            <i class="fas fa-lock me-1"></i>Passkey
                        </label>
                        <input type="password" 
                               class="form-control" 
                               id="passkey" 
                               name="passkey" 
                               placeholder="Enter election passkey"
                               autocomplete="off"
                               required>
                        <div class="invalid-feedback" id="passkeyError"></div>
                    </div>
                    <div class="form-text">
                        <small>The passkey is provided by your election administrator</small>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="verifyPasskey">
                    <i class="fas fa-check me-1"></i>Verify & Vote
                </button>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
