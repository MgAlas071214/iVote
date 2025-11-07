<?php
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../vendor/autoload.php';

// Require admin login
requireLogin();
requireAdmin();

use TCPDF;

/**
 * Generate unique export code for election type
 */
function generateExportCode($pdo, $electionType, $electionId, $userId) {
    try {
        $pdo->beginTransaction();
        
        // Get the next code number for this election type
        $stmt = $pdo->prepare("SELECT MAX(code_number) as max_code FROM export_codes WHERE election_type = ?");
        $stmt->execute([$electionType]);
        $result = $stmt->fetch();
        
        $nextNumber = ($result['max_code'] ?? 0) + 1;
        $fullCode = $electionType . '-' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
        
        // Insert the new export code
        $stmt = $pdo->prepare("
            INSERT INTO export_codes (election_type, code_number, full_code, election_id, exported_by) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$electionType, $nextNumber, $fullCode, $electionId, $userId]);
        
        $exportId = $pdo->lastInsertId();
        $pdo->commit();
        
        return ['id' => $exportId, 'code' => $fullCode];
        
    } catch (Exception $e) {
        $pdo->rollBack();
        throw new Exception('Failed to generate export code: ' . $e->getMessage());
    }
}

/**
 * Get election results data
 */
function getElectionResults($pdo, $electionId) {
    // Get election details
    $stmt = $pdo->prepare("SELECT * FROM elections WHERE id = ?");
    $stmt->execute([$electionId]);
    $election = $stmt->fetch();
    
    if (!$election) {
        throw new Exception('Election not found');
    }
    
    // Get positions and results
    $stmt = $pdo->prepare("
        SELECT p.id, p.name, p.description, p.display_order,
               COUNT(DISTINCT c.id) as candidate_count,
               COUNT(DISTINCT v.id) as total_votes
        FROM positions p
        LEFT JOIN candidates c ON p.id = c.position_id
        LEFT JOIN votes v ON c.id = v.candidate_id
        WHERE p.election_id = ?
        GROUP BY p.id
        ORDER BY p.display_order
    ");
    $stmt->execute([$electionId]);
    $positions = $stmt->fetchAll();
    
    // Get candidates and their vote counts for each position
    foreach ($positions as &$position) {
        $stmt = $pdo->prepare("
            SELECT c.id, c.name, c.college, c.year_section, c.platform, c.slogan,
                   COUNT(v.id) as vote_count
            FROM candidates c
            LEFT JOIN votes v ON c.id = v.candidate_id
            WHERE c.position_id = ?
            GROUP BY c.id
            ORDER BY COUNT(v.id) DESC, c.name
        ");
        $stmt->execute([$position['id']]);
        $position['candidates'] = $stmt->fetchAll();
    }
    
    return ['election' => $election, 'positions' => $positions];
}

/**
 * Create PDF document
 */
function createPDF($data, $exportCode) {
    $election = $data['election'];
    $positions = $data['positions'];
    
    // Create new PDF document
    $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
    
    // Set document information
    $pdf->SetCreator('iVote.com');
    $pdf->SetAuthor('iVote.com');
    $pdf->SetTitle('Election Results - ' . $election['title']);
    $pdf->SetSubject('Election Results Export');
    $pdf->SetKeywords('Election, Results, Voting, ' . $election['election_type']);
    
    // Set default header data
    $pdf->SetHeaderData('', 0, 'iVote.com', 'Online Voting System\nElection Results Report');
    
    // Set header and footer fonts
    $pdf->setHeaderFont(Array(PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN));
    $pdf->setFooterFont(Array(PDF_FONT_NAME_DATA, '', PDF_FONT_SIZE_DATA));
    
    // Set default monospaced font
    $pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);
    
    // Set margins
    $pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
    $pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
    $pdf->SetFooterMargin(PDF_MARGIN_FOOTER);
    
    // Set auto page breaks
    $pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);
    
    // Set image scale factor
    $pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);
    
    // Add a page
    $pdf->AddPage();
    
    // Set font
    $pdf->SetFont('helvetica', '', 12);
    
    // Election Information
    $html = '<h1 style="text-align: center; color: #2c3e50;">' . htmlspecialchars($election['title']) . '</h1>';
    $html .= '<div style="text-align: center; margin-bottom: 20px;">';
    $html .= '<strong>Export Code:</strong> ' . htmlspecialchars($exportCode) . '<br>';
    $html .= '<strong>Election Type:</strong> ' . htmlspecialchars($election['election_type']) . '<br>';
    
    if (!empty($election['college'])) {
        $html .= '<strong>College:</strong> ' . htmlspecialchars($election['college']) . '<br>';
    }
    
    if (!empty($election['year_section'])) {
        $html .= '<strong>Year & Section:</strong> ' . htmlspecialchars($election['year_section']) . '<br>';
    }
    
    $html .= '<strong>Voting Period:</strong> ' . date('M d, Y H:i', strtotime($election['start_date'])) . ' - ' . date('M d, Y H:i', strtotime($election['end_date'])) . '<br>';
    $html .= '<strong>Generated:</strong> ' . date('M d, Y H:i:s') . '<br>';
    $html .= '</div>';
    
    if (!empty($election['description'])) {
        $html .= '<p><strong>Description:</strong> ' . htmlspecialchars($election['description']) . '</p>';
    }
    
    $pdf->writeHTML($html, true, false, true, false, '');
    
    // Results by Position
    foreach ($positions as $position) {
        $pdf->Ln(10);
        
        $html = '<h2 style="color: #34495e; border-bottom: 2px solid #3498db; padding-bottom: 5px;">' . htmlspecialchars($position['name']) . '</h2>';
        
        if (!empty($position['description'])) {
            $html .= '<p style="font-style: italic; color: #7f8c8d;">' . htmlspecialchars($position['description']) . '</p>';
        }
        
        $html .= '<p><strong>Total Votes Cast:</strong> ' . number_format($position['total_votes']) . '</p>';
        
        if (!empty($position['candidates'])) {
            $html .= '<table border="1" cellpadding="8" cellspacing="0" style="width: 100%; border-collapse: collapse;">';
            $html .= '<thead style="background-color: #ecf0f1;">';
            $html .= '<tr>';
            $html .= '<th style="width: 5%;">Rank</th>';
            $html .= '<th style="width: 30%;">Candidate Name</th>';
            $html .= '<th style="width: 20%;">College</th>';
            $html .= '<th style="width: 15%;">Year & Section</th>';
            $html .= '<th style="width: 15%;">Votes</th>';
            $html .= '<th style="width: 15%;">Percentage</th>';
            $html .= '</tr>';
            $html .= '</thead>';
            $html .= '<tbody>';
            
            $rank = 1;
            foreach ($position['candidates'] as $candidate) {
                $percentage = $position['total_votes'] > 0 ? ($candidate['vote_count'] / $position['total_votes']) * 100 : 0;
                
                $rowStyle = $rank === 1 ? 'background-color: #d5f4e6; font-weight: bold;' : '';
                
                $html .= '<tr style="' . $rowStyle . '">';
                $html .= '<td style="text-align: center;">' . $rank . '</td>';
                $html .= '<td>' . htmlspecialchars($candidate['name']) . '</td>';
                $html .= '<td>' . htmlspecialchars($candidate['college'] ?? 'N/A') . '</td>';
                $html .= '<td>' . htmlspecialchars($candidate['year_section'] ?? 'N/A') . '</td>';
                $html .= '<td style="text-align: center;">' . number_format($candidate['vote_count']) . '</td>';
                $html .= '<td style="text-align: center;">' . number_format($percentage, 2) . '%</td>';
                $html .= '</tr>';
                
                $rank++;
            }
            
            $html .= '</tbody>';
            $html .= '</table>';
        } else {
            $html .= '<p style="color: #e74c3c;">No candidates found for this position.</p>';
        }
        
        $pdf->writeHTML($html, true, false, true, false, '');
    }
    
    // Footer with system credits
    $pdf->Ln(20);
    $html = '<div style="text-align: center; border-top: 1px solid #bdc3c7; padding-top: 10px; color: #7f8c8d; font-size: 10px;">';
    $html .= '<p><strong>Generated by iVote.com</strong><br>';
    $html .= 'Online Voting System - Secure, Transparent, Reliable<br>';
    $html .= 'Export Code: ' . htmlspecialchars($exportCode) . ' | Generated: ' . date('Y-m-d H:i:s') . '</p>';
    $html .= '</div>';
    
    $pdf->writeHTML($html, true, false, true, false, '');
    
    return $pdf;
}

// Main execution
try {
    $pdo = getDBConnection();
    $electionId = $_GET['election_id'] ?? null;
    
    if (!$electionId) {
        throw new Exception('Election ID is required');
    }
    
    // Get current user
    $userId = $_SESSION['user_id'];
    
    // Get election results data
    $data = getElectionResults($pdo, $electionId);
    $election = $data['election'];
    
    // Generate unique export code
    $exportInfo = generateExportCode($pdo, $election['election_type'], $electionId, $userId);
    
    // Create PDF
    $pdf = createPDF($data, $exportInfo['code']);
    
    // Generate filename
    $filename = 'election_results_' . $election['election_type'] . '_' . $exportInfo['code'] . '_' . date('Y-m-d') . '.pdf';
    
    // Update export record with file path
    $stmt = $pdo->prepare("UPDATE export_codes SET file_path = ? WHERE id = ?");
    $stmt->execute([$filename, $exportInfo['id']]);
    
    // Output PDF
    $pdf->Output($filename, 'D'); // 'D' for download
    
} catch (Exception $e) {
    // Handle errors
    $error = $e->getMessage();
    $pageTitle = 'PDF Export Error';
    $isAdmin = true;
    include '../includes/header.php';
    ?>
    
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="alert alert-danger">
                <h4><i class="fas fa-exclamation-triangle me-2"></i>Export Error</h4>
                <p><?php echo htmlspecialchars($error); ?></p>
                <a href="election_results.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-1"></i>Back to Results
                </a>
            </div>
        </div>
    </div>
    
    <?php include '../includes/footer.php';
}

exit();
?>