<?php
require_once '../config/database.php';
require_once '../includes/session.php';

// Require admin login
requireLogin();
requireAdmin();

$pdo = getDBConnection();
$exportType = $_GET['type'] ?? 'users';
$format = $_GET['format'] ?? 'excel';

// Define available export types
$exportTypes = [
    'users' => 'Users Data',
    'elections' => 'Elections Data',
    'candidates' => 'Candidates Data',
    'votes' => 'Voting Records',
    'positions' => 'Positions Data'
];

if (!isset($exportTypes[$exportType])) {
    $exportType = 'users';
}

// Get data based on export type
switch ($exportType) {
    case 'users':
        $stmt = $pdo->query("
            SELECT u.id, 
                   CONCAT(u.first_name, 
                          CASE WHEN u.middle_name IS NOT NULL AND u.middle_name != '' THEN CONCAT(' ', u.middle_name) ELSE '' END,
                          ' ', u.last_name,
                          CASE WHEN u.suffix IS NOT NULL AND u.suffix != '' THEN CONCAT(' ', u.suffix) ELSE '' END
                   ) as name,
                   u.email, u.role, u.id_number, u.college, u.year_section, 
                   u.created_at, COUNT(v.id) as votes_cast
            FROM users u
            LEFT JOIN votes v ON u.id = v.user_id
            GROUP BY u.id
            ORDER BY u.created_at DESC
        ");
        $data = $stmt->fetchAll();
        $filename = 'users_export_' . date('Y-m-d');
        $headers = ['ID', 'Name', 'Email', 'Role', 'ID Number', 'College', 'Year & Section', 'Registration Date', 'Votes Cast'];
        break;
        
    case 'elections':
        $stmt = $pdo->query("
            SELECT e.id, e.title, e.description, e.start_date, e.end_date, e.status,
                   COUNT(DISTINCT c.id) as candidate_count,
                   COUNT(DISTINCT v.id) as total_votes,
                   COUNT(DISTINCT v.user_id) as unique_voters,
                   COUNT(DISTINCT p.id) as position_count
            FROM elections e
            LEFT JOIN candidates c ON e.id = c.election_id
            LEFT JOIN votes v ON e.id = v.election_id
            LEFT JOIN positions p ON e.id = p.election_id
            GROUP BY e.id
            ORDER BY e.created_at DESC
        ");
        $data = $stmt->fetchAll();
        $filename = 'elections_export_' . date('Y-m-d');
        $headers = ['ID', 'Title', 'Description', 'Start Date', 'End Date', 'Status', 'Candidates', 'Total Votes', 'Unique Voters', 'Positions'];
        break;
        
    case 'candidates':
        $stmt = $pdo->query("
            SELECT c.id, c.name, c.party, c.platform, e.title as election_title, 
                   p.name as position_name, COUNT(v.id) as vote_count
            FROM candidates c
            JOIN elections e ON c.election_id = e.id
            JOIN positions p ON c.position_id = p.id
            LEFT JOIN votes v ON c.id = v.candidate_id
            GROUP BY c.id
            ORDER BY e.title, p.display_order, c.name
        ");
        $data = $stmt->fetchAll();
        $filename = 'candidates_export_' . date('Y-m-d');
        $headers = ['ID', 'Name', 'Party', 'Platform', 'Election', 'Position', 'Vote Count'];
        break;
        
    case 'votes':
        $stmt = $pdo->query("
            SELECT v.id, 
                   CONCAT(u.first_name, 
                          CASE WHEN u.middle_name IS NOT NULL AND u.middle_name != '' THEN CONCAT(' ', u.middle_name) ELSE '' END,
                          ' ', u.last_name,
                          CASE WHEN u.suffix IS NOT NULL AND u.suffix != '' THEN CONCAT(' ', u.suffix) ELSE '' END
                   ) as voter_name,
                   u.email as voter_email, 
                   c.name as candidate_name, e.title as election_title,
                   p.name as position_name, v.created_at as vote_time
            FROM votes v
            JOIN users u ON v.user_id = u.id
            JOIN candidates c ON v.candidate_id = c.id
            JOIN elections e ON v.election_id = e.id
            JOIN positions p ON v.position_id = p.id
            ORDER BY v.created_at DESC
        ");
        $data = $stmt->fetchAll();
        $filename = 'votes_export_' . date('Y-m-d');
        $headers = ['Vote ID', 'Voter Name', 'Voter Email', 'Candidate', 'Election', 'Position', 'Vote Time'];
        break;
        
    case 'positions':
        $stmt = $pdo->query("
            SELECT p.id, p.name, p.description, p.display_order, e.title as election_title,
                   COUNT(DISTINCT c.id) as candidate_count,
                   COUNT(DISTINCT v.id) as vote_count
            FROM positions p
            JOIN elections e ON p.election_id = e.id
            LEFT JOIN candidates c ON p.id = c.position_id
            LEFT JOIN votes v ON c.id = v.candidate_id
            GROUP BY p.id
            ORDER BY e.title, p.display_order
        ");
        $data = $stmt->fetchAll();
        $filename = 'positions_export_' . date('Y-m-d');
        $headers = ['ID', 'Position Name', 'Description', 'Display Order', 'Election', 'Candidates', 'Total Votes'];
        break;
}

if ($format === 'excel') {
    // Excel Export (CSV format for compatibility)
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    $output = fopen('php://output', 'w');
    
    // Add BOM for UTF-8 Excel compatibility
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Header row
    fputcsv($output, $headers);
    
    // Data rows
    foreach ($data as $row) {
        $csvRow = [];
        foreach ($row as $key => $value) {
            if (is_numeric($key)) continue; // Skip numeric indices
            $csvRow[] = $value ?? '';
        }
        fputcsv($output, $csvRow);
    }
    
    fclose($output);
    
} elseif ($format === 'csv') {
    // CSV Export
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    $output = fopen('php://output', 'w');
    
    // Write headers
    fputcsv($output, $headers);
    
    // Write data
    foreach ($data as $row) {
        $csvRow = [];
        foreach ($row as $key => $value) {
            if (is_numeric($key)) continue; // Skip numeric indices
            $csvRow[] = $value ?? '';
        }
        fputcsv($output, $csvRow);
    }
    
    fclose($output);
    
} else {
    // Default to showing export options
    $pageTitle = 'Export Data';
    $isAdmin = true;
    include '../includes/header.php';
    ?>
    
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-download me-2"></i>Export Data</h2>
                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-1"></i>Back to Dashboard
                </a>
            </div>
        </div>
    </div>
    
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-file-export me-2"></i>Select Data to Export</h5>
                </div>
                <div class="card-body">
                    <form method="get" action="export_data.php">
                        <div class="mb-3">
                            <label for="type" class="form-label">Data Type</label>
                            <select class="form-select" id="type" name="type" required>
                                <?php foreach ($exportTypes as $key => $label): ?>
                                    <option value="<?php echo $key; ?>" <?php echo $exportType === $key ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($label); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="format" class="form-label">Export Format</label>
                            <select class="form-select" id="format" name="format" required>
                                <option value="excel" <?php echo $format === 'excel' ? 'selected' : ''; ?>>Excel (.xls)</option>
                                <option value="csv" <?php echo $format === 'csv' ? 'selected' : ''; ?>>CSV (.csv)</option>
                            </select>
                        </div>
                        
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-download me-2"></i>Export Data
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Export Statistics -->
            <div class="card mt-4">
                <div class="card-header">
                    <h5><i class="fas fa-chart-bar me-2"></i>Available Data</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <?php
                        // Get counts for each data type
                        $counts = [
                            'users' => $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
                            'elections' => $pdo->query("SELECT COUNT(*) FROM elections")->fetchColumn(),
                            'candidates' => $pdo->query("SELECT COUNT(*) FROM candidates")->fetchColumn(),
                            'votes' => $pdo->query("SELECT COUNT(*) FROM votes")->fetchColumn(),
                            'positions' => $pdo->query("SELECT COUNT(*) FROM positions")->fetchColumn()
                        ];
                        
                        $icons = [
                            'users' => 'fas fa-users',
                            'elections' => 'fas fa-vote-yea',
                            'candidates' => 'fas fa-user-tie',
                            'votes' => 'fas fa-check-square',
                            'positions' => 'fas fa-trophy'
                        ];
                        ?>
                        
                        <?php foreach ($exportTypes as $key => $label): ?>
                            <div class="col-md-6 col-lg-4 mb-3">
                                <div class="card border-0 bg-light">
                                    <div class="card-body text-center">
                                        <i class="<?php echo $icons[$key]; ?> fa-2x text-primary mb-2"></i>
                                        <h6 class="card-title"><?php echo htmlspecialchars($label); ?></h6>
                                        <p class="card-text">
                                            <span class="badge bg-primary"><?php echo number_format($counts[$key]); ?> records</span>
                                        </p>
                                        <div class="btn-group" role="group">
                                            <a href="export_data.php?type=<?php echo $key; ?>&format=excel" 
                                               class="btn btn-sm btn-success">
                                                <i class="fas fa-file-excel me-1"></i>Excel
                                            </a>
                                            <a href="export_data.php?type=<?php echo $key; ?>&format=csv" 
                                               class="btn btn-sm btn-info">
                                                <i class="fas fa-file-csv me-1"></i>CSV
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php include '../includes/footer.php';
}

exit();
?>