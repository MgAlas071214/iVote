<?php
require_once '../config/database.php';
require_once '../includes/session.php';

// Require admin access
requireAdmin();

header('Content-Type: text/html; charset=utf-8');

if (!isset($_GET['id']) || empty($_GET['id'])) {
    echo '<div class="alert alert-danger">Invalid candidate ID.</div>';
    exit;
}

$pdo = getDBConnection();

try {
    // Get candidate details with election and position information
    $stmt = $pdo->prepare("
        SELECT c.*, e.title as election_title, e.status as election_status, 
               p.name as position_name, p.description as position_description
        FROM candidates c
        JOIN elections e ON c.election_id = e.id
        JOIN positions p ON c.position_id = p.id
        WHERE c.id = ?
    ");
    $stmt->execute([$_GET['id']]);
    $candidate = $stmt->fetch();
    
    if (!$candidate) {
        echo '<div class="alert alert-danger">Candidate not found.</div>';
        exit;
    }
    
    // Get vote count for this candidate (if votes table exists)
    $voteCount = 0;
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM votes WHERE candidate_id = ?");
        $stmt->execute([$candidate['id']]);
        $voteCount = $stmt->fetchColumn();
    } catch (Exception $e) {
        // Votes table might not exist yet
        $voteCount = 'N/A';
    }
    
} catch (Exception $e) {
    echo '<div class="alert alert-danger">Error loading candidate details: ' . htmlspecialchars($e->getMessage()) . '</div>';
    exit;
}
?>

<!-- Enhanced Candidate Details Layout -->
<div class="container-fluid p-0">
    <!-- Header Section with Photo and Basic Info -->
    <div class="row g-4 mb-4">
        <div class="col-lg-5">
            <div class="text-center">
                <div class="candidate-photo-container mb-3">
                    <?php if ($candidate['photo']): ?>
                        <img src="../uploads/candidates/<?php echo htmlspecialchars($candidate['photo']); ?>" 
                             alt="<?php echo htmlspecialchars($candidate['name']); ?>" 
                             class="candidate-photo-large">
                    <?php else: ?>
                        <div class="candidate-photo-placeholder-large">
                            <i class="fas fa-user fa-4x text-muted"></i>
                        </div>
                    <?php endif; ?>
                </div>
                
                <h3 class="candidate-name-large mb-2"><?php echo htmlspecialchars($candidate['name']); ?></h3>
                
                <?php if ($candidate['slogan']): ?>
                    <div class="candidate-slogan-container">
                        <blockquote class="blockquote">
                            <p class="candidate-slogan-text">"<?php echo htmlspecialchars($candidate['slogan']); ?>"</p>
                        </blockquote>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="col-lg-7">
            <div class="candidate-info-cards">
                <!-- Position Card -->
                <div class="info-card mb-3">
                    <div class="info-card-header">
                        <i class="fas fa-medal text-primary me-2"></i>
                        <span class="info-card-title">Position</span>
                    </div>
                    <div class="info-card-body">
                        <span class="badge badge-position"><?php echo htmlspecialchars($candidate['position_name']); ?></span>
                        <?php if ($candidate['position_description']): ?>
                            <p class="info-card-description mt-2"><?php echo htmlspecialchars($candidate['position_description']); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Election Card -->
                <div class="info-card mb-3">
                    <div class="info-card-header">
                        <i class="fas fa-vote-yea text-success me-2"></i>
                        <span class="info-card-title">Election</span>
                    </div>
                    <div class="info-card-body">
                        <span class="badge badge-election"><?php echo htmlspecialchars($candidate['election_title']); ?></span>
                        <?php
                        $statusClass = '';
                        $statusIcon = '';
                        switch ($candidate['election_status']) {
                            case 'active':
                                $statusClass = 'badge-status-active';
                                $statusIcon = 'fas fa-play-circle';
                                break;
                            case 'inactive':
                                $statusClass = 'badge-status-inactive';
                                $statusIcon = 'fas fa-pause-circle';
                                break;
                            case 'completed':
                                $statusClass = 'badge-status-completed';
                                $statusIcon = 'fas fa-check-circle';
                                break;
                        }
                        ?>
                        <span class="badge <?php echo $statusClass; ?> ms-2">
                            <i class="<?php echo $statusIcon; ?> me-1"></i>
                            <?php echo ucfirst($candidate['election_status']); ?>
                        </span>
                    </div>
                </div>
                
                <!-- Academic Info Card -->
                <?php if ($candidate['college'] || $candidate['year_section']): ?>
                <div class="info-card mb-3">
                    <div class="info-card-header">
                        <i class="fas fa-graduation-cap text-info me-2"></i>
                        <span class="info-card-title">Academic Information</span>
                    </div>
                    <div class="info-card-body">
                        <?php if ($candidate['college']): ?>
                            <div class="academic-info-item">
                                <span class="academic-label">College:</span>
                                <span class="academic-value"><?php echo htmlspecialchars($candidate['college']); ?></span>
                            </div>
                        <?php endif; ?>
                        <?php if ($candidate['year_section']): ?>
                            <div class="academic-info-item">
                                <span class="academic-label">Year & Section:</span>
                                <span class="academic-value"><?php echo htmlspecialchars($candidate['year_section']); ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Vote Count Card -->
                <div class="info-card">
                    <div class="info-card-header">
                        <i class="fas fa-chart-bar text-warning me-2"></i>
                        <span class="info-card-title">Current Performance</span>
                    </div>
                    <div class="info-card-body">
                        <div class="vote-count-display">
                            <span class="vote-count-number"><?php echo $voteCount; ?></span>
                            <span class="vote-count-label">Votes Received</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

    <!-- Platform and Description Section -->
    <?php if (!empty($candidate['platform']) || !empty($candidate['description'])): ?>
    <div class="row g-4 mt-2">
        <?php if (!empty($candidate['platform'])): ?>
        <div class="col-lg-<?php echo !empty($candidate['description']) ? '6' : '12'; ?>">
            <div class="content-card platform-card">
                <div class="content-card-header">
                    <i class="fas fa-bullhorn text-primary me-2"></i>
                    <span class="content-card-title">Platform</span>
                </div>
                <div class="content-card-body">
                    <div class="platform-content">
                        <?php echo nl2br(htmlspecialchars($candidate['platform'])); ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <?php if (!empty($candidate['description'])): ?>
        <div class="col-lg-<?php echo $candidate['platform'] ? '6' : '12'; ?>">
            <div class="content-card description-card">
                <div class="content-card-header">
                    <i class="fas fa-info-circle text-info me-2"></i>
                    <span class="content-card-title">Description</span>
                </div>
                <div class="content-card-body">
                    <div class="description-content">
                        <?php echo nl2br(htmlspecialchars($candidate['description'])); ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    
    <!-- Action Buttons -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="action-buttons-container">
                <button type="button" class="btn btn-primary btn-lg me-3" onclick="editCandidate(<?php echo $candidate['id']; ?>)">
                    <i class="fas fa-pencil-alt me-2"></i>Edit Candidate
                </button>
                <button type="button" class="btn btn-outline-secondary btn-lg" data-bs-dismiss="modal">
                    <i class="fas fa-times me-2"></i>Close
                </button>
            </div>
        </div>
    </div>
</div>
