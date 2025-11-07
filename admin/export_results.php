<?php
require_once '../config/database.php';
require_once '../includes/session.php';

// Require admin login
requireLogin();
requireAdmin();

$pdo = getDBConnection();
$electionId = $_GET['election_id'] ?? 0;
$format = $_GET['format'] ?? 'pdf';

if (!$electionId) {
    header('Location: elections.php');
    exit();
}

// Get election details
$stmt = $pdo->prepare("
    SELECT e.*, 
           COUNT(DISTINCT c.id) as candidate_count,
           COUNT(DISTINCT v.id) as total_votes,
           COUNT(DISTINCT v.user_id) as unique_voters,
           COUNT(DISTINCT p.id) as position_count
    FROM elections e
    LEFT JOIN candidates c ON e.id = c.election_id
    LEFT JOIN votes v ON e.id = v.election_id
    LEFT JOIN positions p ON e.id = p.election_id
    WHERE e.id = ?
    GROUP BY e.id
");
$stmt->execute([$electionId]);
$election = $stmt->fetch();

if (!$election) {
    header('Location: elections.php');
    exit();
}

// Get positions with results
$stmt = $pdo->prepare("
    SELECT p.*, 
           COUNT(DISTINCT c.id) as candidate_count,
           COUNT(DISTINCT v.id) as position_votes
    FROM positions p
    LEFT JOIN candidates c ON p.id = c.position_id AND c.election_id = ?
    LEFT JOIN votes v ON c.id = v.candidate_id AND v.election_id = ?
    WHERE p.election_id = ?
    GROUP BY p.id
    ORDER BY p.display_order
");
$stmt->execute([$electionId, $electionId, $electionId]);
$positions = $stmt->fetchAll();

// Get detailed results for each position
$results = [];
foreach ($positions as $position) {
    $stmt = $pdo->prepare("
        SELECT c.*, 
               COUNT(v.id) as vote_count,
               ROUND((COUNT(v.id) * 100.0 / NULLIF(
                   (SELECT COUNT(*) FROM votes v2 
                    JOIN candidates c2 ON v2.candidate_id = c2.id 
                    WHERE c2.position_id = ? AND v2.election_id = ?), 0
               )), 2) as vote_percentage
        FROM candidates c
        LEFT JOIN votes v ON c.id = v.candidate_id AND v.election_id = ?
        WHERE c.position_id = ? AND c.election_id = ?
        GROUP BY c.id
        ORDER BY vote_count DESC, c.name ASC
    ");
    $stmt->execute([$position['id'], $electionId, $electionId, $position['id'], $electionId]);
    $candidates = $stmt->fetchAll();
    
    // Determine winner(s) based on max_votes for position
    $maxVotes = 0;
    $winners = [];
    $positionMaxVotes = $position['max_votes'] ?? 1;
    
    if (!empty($candidates)) {
        $maxVotes = max(array_column($candidates, 'vote_count'));
        if ($maxVotes > 0) {
            // Get top candidates up to max_votes limit
            $sortedCandidates = $candidates;
            usort($sortedCandidates, function($a, $b) {
                if ($a['vote_count'] == $b['vote_count']) {
                    return strcmp($a['name'], $b['name']);
                }
                return $b['vote_count'] - $a['vote_count'];
            });
            
            $winners = array_slice($sortedCandidates, 0, $positionMaxVotes);
            
            // Filter out candidates with 0 votes
            $winners = array_filter($winners, function($c) {
                return $c['vote_count'] > 0;
            });
        }
    }
    
    $results[] = [
        'position' => $position,
        'candidates' => $candidates,
        'winners' => $winners,
        'max_votes' => $maxVotes
    ];
}

if ($format === 'excel') {
    // Excel Export
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="election_results_' . $electionId . '_' . date('Y-m-d') . '.xls"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
    echo "<Workbook xmlns=\"urn:schemas-microsoft-com:office:spreadsheet\" xmlns:ss=\"urn:schemas-microsoft-com:office:spreadsheet\">\n";
    echo "<Worksheet ss:Name=\"Election Results\">\n";
    echo "<Table>\n";
    
    // Header
    echo "<Row>\n";
    echo "<Cell><Data ss:Type=\"String\">Election Results Report</Data></Cell>\n";
    echo "</Row>\n";
    echo "<Row>\n";
    echo "<Cell><Data ss:Type=\"String\">Election: " . htmlspecialchars($election['title']) . "</Data></Cell>\n";
    echo "</Row>\n";
    echo "<Row>\n";
    echo "<Cell><Data ss:Type=\"String\">Generated: " . date('Y-m-d H:i:s') . "</Data></Cell>\n";
    echo "</Row>\n";
    echo "<Row></Row>\n"; // Empty row
    
    // Summary
    echo "<Row>\n";
    echo "<Cell><Data ss:Type=\"String\">Summary</Data></Cell>\n";
    echo "</Row>\n";
    echo "<Row>\n";
    echo "<Cell><Data ss:Type=\"String\">Total Positions:</Data></Cell>\n";
    echo "<Cell><Data ss:Type=\"Number\">" . $election['position_count'] . "</Data></Cell>\n";
    echo "</Row>\n";
    echo "<Row>\n";
    echo "<Cell><Data ss:Type=\"String\">Total Candidates:</Data></Cell>\n";
    echo "<Cell><Data ss:Type=\"Number\">" . $election['candidate_count'] . "</Data></Cell>\n";
    echo "</Row>\n";
    echo "<Row>\n";
    echo "<Cell><Data ss:Type=\"String\">Total Votes:</Data></Cell>\n";
    echo "<Cell><Data ss:Type=\"Number\">" . $election['total_votes'] . "</Data></Cell>\n";
    echo "</Row>\n";
    echo "<Row>\n";
    echo "<Cell><Data ss:Type=\"String\">Unique Voters:</Data></Cell>\n";
    echo "<Cell><Data ss:Type=\"Number\">" . $election['unique_voters'] . "</Data></Cell>\n";
    echo "</Row>\n";
    echo "<Row></Row>\n"; // Empty row
    
    // Results by position
    foreach ($results as $result) {
        $position = $result['position'];
        $candidates = $result['candidates'];
        $winners = $result['winners'];
        
        echo "<Row>\n";
        echo "<Cell><Data ss:Type=\"String\">Position: " . htmlspecialchars($position['name']) . "</Data></Cell>\n";
        echo "</Row>\n";
        
        if (!empty($winners)) {
            echo "<Row>\n";
            echo "<Cell><Data ss:Type=\"String\">Winner(s): ";
            $winnerNames = array_map(function($w) { return htmlspecialchars($w['name']); }, $winners);
            echo implode(', ', $winnerNames);
            echo "</Data></Cell>\n";
            echo "</Row>\n";
        }
        
        // Column headers
        echo "<Row>\n";
        echo "<Cell><Data ss:Type=\"String\">Rank</Data></Cell>\n";
        echo "<Cell><Data ss:Type=\"String\">Candidate Name</Data></Cell>\n";
        echo "<Cell><Data ss:Type=\"String\">Party</Data></Cell>\n";
        echo "<Cell><Data ss:Type=\"String\">Votes</Data></Cell>\n";
        echo "<Cell><Data ss:Type=\"String\">Percentage</Data></Cell>\n";
        echo "<Cell><Data ss:Type=\"String\">Status</Data></Cell>\n";
        echo "</Row>\n";
        
        // Candidate data
        foreach ($candidates as $index => $candidate) {
            $isWinner = in_array($candidate, $winners);
            echo "<Row>\n";
            echo "<Cell><Data ss:Type=\"Number\">" . ($index + 1) . "</Data></Cell>\n";
            echo "<Cell><Data ss:Type=\"String\">" . htmlspecialchars($candidate['name']) . "</Data></Cell>\n";
            echo "<Cell><Data ss:Type=\"String\">" . htmlspecialchars($candidate['party'] ?? '') . "</Data></Cell>\n";
            echo "<Cell><Data ss:Type=\"Number\">" . $candidate['vote_count'] . "</Data></Cell>\n";
            echo "<Cell><Data ss:Type=\"Number\">" . number_format($candidate['vote_percentage'] ?? 0, 2) . "%</Data></Cell>\n";
            echo "<Cell><Data ss:Type=\"String\">" . ($isWinner ? 'Winner' : '') . "</Data></Cell>\n";
            echo "</Row>\n";
        }
        
        echo "<Row></Row>\n"; // Empty row between positions
    }
    
    echo "</Table>\n";
    echo "</Worksheet>\n";
    echo "</Workbook>\n";
    
} else {
    // PDF Export using HTML to PDF conversion
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="election_results_' . $electionId . '_' . date('Y-m-d') . '.pdf"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    // Simple HTML to PDF conversion (basic implementation)
    // In a production environment, you would use a library like TCPDF or mPDF
    
    $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Election Results Report</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .header { text-align: center; margin-bottom: 30px; }
        .summary { margin-bottom: 30px; }
        .position { margin-bottom: 30px; page-break-inside: avoid; }
        .position h3 { color: #333; border-bottom: 2px solid #007bff; padding-bottom: 5px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f8f9fa; font-weight: bold; }
        .winner { background-color: #fff3cd; font-weight: bold; }
        .rank { text-align: center; font-weight: bold; }
        .votes { text-align: center; }
        .percentage { text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Election Results Report</h1>
        <h2>' . htmlspecialchars($election['title']) . '</h2>
        <p>Generated on: ' . date('F j, Y g:i A') . '</p>
    </div>
    
    <div class="summary">
        <h3>Election Summary</h3>
        <table>
            <tr><td><strong>Election Period:</strong></td><td>' . date('M j, Y g:i A', strtotime($election['start_date'])) . ' - ' . date('M j, Y g:i A', strtotime($election['end_date'])) . '</td></tr>
            <tr><td><strong>Total Positions:</strong></td><td>' . $election['position_count'] . '</td></tr>
            <tr><td><strong>Total Candidates:</strong></td><td>' . $election['candidate_count'] . '</td></tr>
            <tr><td><strong>Total Votes Cast:</strong></td><td>' . $election['total_votes'] . '</td></tr>
            <tr><td><strong>Unique Voters:</strong></td><td>' . $election['unique_voters'] . '</td></tr>
        </table>
    </div>';
    
    // Results by position
    foreach ($results as $result) {
        $position = $result['position'];
        $candidates = $result['candidates'];
        $winners = $result['winners'];
        
        $html .= '<div class="position">';
        $html .= '<h3>' . htmlspecialchars($position['name']) . '</h3>';
        
        if ($position['description']) {
            $html .= '<p><em>' . htmlspecialchars($position['description']) . '</em></p>';
        }
        
        if (!empty($winners)) {
            $html .= '<p><strong>Winner(s): ';
            $winnerNames = array_map(function($w) { return htmlspecialchars($w['name']); }, $winners);
            $html .= implode(', ', $winnerNames);
            $html .= '</strong></p>';
        }
        
        if (!empty($candidates)) {
            $html .= '<table>';
            $html .= '<thead>';
            $html .= '<tr><th class="rank">Rank</th><th>Candidate Name</th><th>Party</th><th class="votes">Votes</th><th class="percentage">Percentage</th></tr>';
            $html .= '</thead>';
            $html .= '<tbody>';
            
            foreach ($candidates as $index => $candidate) {
                $isWinner = in_array($candidate, $winners);
                $rowClass = $isWinner ? ' class="winner"' : '';
                
                $html .= '<tr' . $rowClass . '>';
                $html .= '<td class="rank">' . ($index + 1) . '</td>';
                $html .= '<td>' . htmlspecialchars($candidate['name']) . '</td>';
                $html .= '<td>' . htmlspecialchars($candidate['party'] ?? '-') . '</td>';
                $html .= '<td class="votes">' . $candidate['vote_count'] . '</td>';
                $html .= '<td class="percentage">' . number_format($candidate['vote_percentage'] ?? 0, 1) . '%</td>';
                $html .= '</tr>';
            }
            
            $html .= '</tbody>';
            $html .= '</table>';
        } else {
            $html .= '<p><em>No candidates for this position.</em></p>';
        }
        
        $html .= '</div>';
    }
    
    $html .= '</body></html>';
    
    // For basic PDF generation, we'll use a simple approach
    // In production, use libraries like TCPDF, mPDF, or DomPDF
    
    // Check if we can use wkhtmltopdf (if available)
    $wkhtmltopdf = shell_exec('where wkhtmltopdf 2>nul');
    
    if ($wkhtmltopdf && trim($wkhtmltopdf)) {
        // Use wkhtmltopdf if available
        $tempHtml = tempnam(sys_get_temp_dir(), 'election_report_') . '.html';
        $tempPdf = tempnam(sys_get_temp_dir(), 'election_report_') . '.pdf';
        
        file_put_contents($tempHtml, $html);
        
        $command = 'wkhtmltopdf --page-size A4 --margin-top 0.75in --margin-right 0.75in --margin-bottom 0.75in --margin-left 0.75in "' . $tempHtml . '" "' . $tempPdf . '"';
        exec($command, $output, $return_var);
        
        if ($return_var === 0 && file_exists($tempPdf)) {
            readfile($tempPdf);
            unlink($tempHtml);
            unlink($tempPdf);
        } else {
            // Fallback to HTML output with PDF headers
            echo $html;
        }
    } else {
        // Fallback: output HTML with PDF content-type
        // Browser will handle the conversion or user can print to PDF
        echo $html;
    }
}

exit();
?>