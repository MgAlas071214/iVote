<?php
require_once '../config/database.php';
require_once '../includes/session.php';

// Require admin access
requireAdmin();

$pdo = getDBConnection();

// Build query with filters
$whereConditions = [];
$params = [];

if (isset($_GET['election_id']) && !empty($_GET['election_id'])) {
    $whereConditions[] = "c.election_id = ?";
    $params[] = $_GET['election_id'];
}

if (isset($_GET['status']) && !empty($_GET['status'])) {
    $whereConditions[] = "e.status = ?";
    $params[] = $_GET['status'];
}

if (isset($_GET['position_id']) && !empty($_GET['position_id'])) {
    $whereConditions[] = "c.position_id = ?";
    $params[] = $_GET['position_id'];
}

$whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

// Get all candidates with election and position information
$stmt = $pdo->prepare("
    SELECT c.*, e.title as election_title, e.status as election_status, p.name as position_name
    FROM candidates c
    JOIN elections e ON c.election_id = e.id
    JOIN positions p ON c.position_id = p.id
    $whereClause
    ORDER BY e.title, p.display_order, c.name
");
$stmt->execute($params);
$candidates = $stmt->fetchAll();

// Get elections for filter
$stmt = $pdo->prepare("SELECT id, title FROM elections ORDER BY title");
$stmt->execute();
$elections = $stmt->fetchAll();

// Get positions for filter
$positions = [];
if (isset($_GET['election_id']) && !empty($_GET['election_id'])) {
    $stmt = $pdo->prepare("SELECT id, name FROM positions WHERE election_id = ? ORDER BY display_order");
    $stmt->execute([$_GET['election_id']]);
    $positions = $stmt->fetchAll();
}

$pageTitle = "Manage Candidates";
$isAdmin = true;
include '../includes/header.php';
?>

<style>
/* ===== REDESIGNED RESPONSIVE CANDIDATES TABLE ===== */

/* Base table container */
.table-responsive {
    border-radius: 0.5rem;
    box-shadow: 0 0.25rem 0.5rem rgba(0, 0, 0, 0.1);
    overflow-x: auto;
    position: relative;
    max-width: 100%;
    background: white;
}

/* Table base styling */
.table {
    table-layout: fixed;
    width: 100%;
    margin-bottom: 0;
    font-size: 0.9rem;
}

.table th,
.table td {
    vertical-align: middle;
    padding: 1rem 0.75rem;
    border-bottom: 1px solid #e9ecef;
    word-wrap: break-word;
    overflow-wrap: break-word;
}

.table th {
    font-weight: 600;
    font-size: 0.85rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    background: linear-gradient(135deg, #6f42c1 0%, #5a32a3 100%);
    color: white;
    border: none;
    position: sticky;
    top: 0;
    z-index: 10;
}

/* ===== DESKTOP LAYOUT (1200px+) ===== */
@media (min-width: 1200px) {
    .candidate-table-col-photo { width: 10%; }
    .candidate-table-col-name { width: 28%; }
    .candidate-table-col-position { width: 16%; }
    .candidate-table-col-college { width: 18%; }
    .candidate-table-col-actions { width: 28%; }
}

/* ===== LARGE TABLET LAYOUT (992px - 1199px) ===== */
@media (min-width: 992px) and (max-width: 1199px) {
    .candidate-table-col-photo { width: 12%; }
    .candidate-table-col-name { width: 32%; }
    .candidate-table-col-position { width: 18%; }
    .candidate-table-col-college { width: 20%; }
    .candidate-table-col-actions { width: 30%; }
}

/* ===== TABLET LAYOUT (768px - 991px) ===== */
@media (min-width: 768px) and (max-width: 991px) {
    .candidate-table-col-photo { width: 0%; display: none; }
    .candidate-table-col-name { width: 45%; }
    .candidate-table-col-position { width: 25%; }
    .candidate-table-col-college { width: 0%; display: none; }
    .candidate-table-col-actions { width: 30%; }
    
    .table th,
    .table td {
        padding: 0.75rem 0.5rem;
        font-size: 0.85rem;
    }
}

/* ===== MOBILE LAYOUT (576px - 767px) ===== */
@media (min-width: 576px) and (max-width: 767px) {
    .candidate-table-col-photo { width: 0%; display: none; }
    .candidate-table-col-name { width: 60%; }
    .candidate-table-col-position { width: 0%; display: none; }
    .candidate-table-col-college { width: 0%; display: none; }
    .candidate-table-col-actions { width: 40%; }
    
    .table th,
    .table td {
        padding: 0.6rem 0.4rem;
        font-size: 0.8rem;
    }
}

/* ===== SMALL MOBILE LAYOUT (below 576px) ===== */
@media (max-width: 575px) {
    .candidate-table-col-photo { width: 0%; display: none; }
    .candidate-table-col-name { width: 65%; }
    .candidate-table-col-position { width: 0%; display: none; }
    .candidate-table-col-college { width: 0%; display: none; }
    .candidate-table-col-actions { width: 35%; }
    
    .table th,
    .table td {
        padding: 0.5rem 0.3rem;
        font-size: 0.75rem;
    }
}

/* ===== CANDIDATE PHOTO STYLING ===== */
.candidate-photo {
    width: 45px;
    height: 45px;
    object-fit: cover;
    border-radius: 50%;
    border: 2px solid #e9ecef;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.candidate-photo:hover {
    transform: scale(1.1);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.candidate-photo-placeholder {
    width: 45px;
    height: 45px;
    background: linear-gradient(135deg, #e9ecef 0%, #dee2e6 100%);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #6c757d;
    font-size: 1.2rem;
}

/* Mobile photo sizing */
@media (max-width: 767px) {
    .candidate-photo,
    .candidate-photo-placeholder {
        width: 35px;
        height: 35px;
        font-size: 1rem;
    }
}

/* ===== ENHANCED NAME COLUMN ===== */
.candidate-name-container {
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.candidate-info {
    flex: 1;
    min-width: 0;
}

.candidate-name {
    font-weight: 600;
    color: #2c3e50;
    margin-bottom: 0.25rem;
    line-height: 1.3;
}

.candidate-slogan {
    font-style: italic;
    color: #6c757d;
    font-size: 0.8rem;
    margin-bottom: 0.25rem;
    line-height: 1.2;
}

.candidate-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
    margin-top: 0.25rem;
}

.candidate-meta .badge {
    font-size: 0.7rem;
    padding: 0.25rem 0.5rem;
}

/* ===== BADGE IMPROVEMENTS ===== */
.badge {
    font-weight: 500;
    border-radius: 0.375rem;
    padding: 0.375rem 0.75rem;
    font-size: 0.75rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.badge-position {
    background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
    color: white;
}

.badge-election {
    background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
    color: white;
}

.badge-status-active {
    background: linear-gradient(135deg, #28a745 0%, #1e7e34 100%);
    color: white;
}

.badge-status-inactive {
    background: linear-gradient(135deg, #6c757d 0%, #545b62 100%);
    color: white;
}

.badge-status-completed {
    background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
    color: white;
}

/* ===== PLATFORM COLUMN ===== */
.platform-content {
    max-height: 60px;
    overflow: hidden;
    position: relative;
    line-height: 1.4;
    color: #495057;
}

.platform-content:hover {
    max-height: none;
    overflow: visible;
    background: white;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    border-radius: 0.375rem;
    padding: 0.75rem;
    z-index: 5;
    position: relative;
}

.platform-empty {
    color: #6c757d;
    font-style: italic;
}

/* ===== ACTION BUTTONS STYLING ===== */
.actions-container {
    display: flex;
    gap: 0.25rem;
    justify-content: center;
    align-items: center;
    flex-wrap: nowrap;
    width: 100%;
}

.action-btn {
    border: none;
    border-radius: 0.4rem;
    padding: 0.35rem 0.5rem;
    font-size: 0.7rem;
    font-weight: 500;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.2rem;
    transition: all 0.3s ease;
    min-width: 55px;
    white-space: nowrap;
    flex: 1;
    max-width: 65px;
}

.action-btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
}

.action-btn-edit {
    background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
    color: white;
}

.action-btn-edit:hover {
    background: linear-gradient(135deg, #0056b3 0%, #004085 100%);
    color: white;
}

.action-btn-view {
    background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
    color: white;
}

.action-btn-view:hover {
    background: linear-gradient(135deg, #138496 0%, #0f6674 100%);
    color: white;
}

.action-btn-delete {
    background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
    color: white;
}

.action-btn-delete:hover {
    background: linear-gradient(135deg, #c82333 0%, #a71e2a 100%);
    color: white;
}

/* Mobile action buttons */
@media (max-width: 767px) {
    .actions-container {
        flex-direction: row;
        gap: 0.1rem;
        justify-content: space-between;
    }
    
    .action-btn {
        padding: 0.25rem 0.35rem;
        font-size: 0.6rem;
        min-width: 40px;
        max-width: 50px;
        flex: 1;
    }
    
    .action-btn i {
        font-size: 0.8rem;
    }
    
    .action-btn span {
        display: none;
    }
}

/* Tablet action buttons */
@media (min-width: 768px) and (max-width: 991px) {
    .action-btn {
        padding: 0.3rem 0.45rem;
        font-size: 0.65rem;
        min-width: 50px;
        max-width: 60px;
    }
}

/* Mobile dropdown for actions */
.mobile-actions-dropdown {
    position: relative;
    width: 100%;
}

.mobile-dropdown-toggle {
    background: linear-gradient(135deg, #6c757d 0%, #545b62 100%);
    color: white;
    border: none;
    border-radius: 0.375rem;
    padding: 0.5rem 0.75rem;
    font-size: 0.8rem;
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    transition: all 0.2s ease;
}

.mobile-dropdown-toggle:hover {
    background: linear-gradient(135deg, #545b62 0%, #3d4142 100%);
    transform: translateY(-1px);
}

.mobile-dropdown-menu {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    background: white;
    border-radius: 0.375rem;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    z-index: 1000;
    margin-top: 0.25rem;
    overflow: hidden;
}

.mobile-dropdown-item {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.75rem 1rem;
    color: #495057;
    text-decoration: none;
    border-bottom: 1px solid #e9ecef;
    transition: background-color 0.2s ease;
}

.mobile-dropdown-item:last-child {
    border-bottom: none;
}

.mobile-dropdown-item:hover {
    background-color: #f8f9fa;
    color: #495057;
}

.mobile-dropdown-item i {
    width: 16px;
    text-align: center;
}

/* ===== RESPONSIVE DESIGN IMPROVEMENTS ===== */

@media (max-width: 767px) {
    .table-responsive {
        font-size: 0.875rem;
    }
    
    .btn-sm {
        padding: 0.25rem 0.5rem;
        font-size: 0.75rem;
    }
    
    /* Mobile column widths - only show essential columns */
    .name-col { width: 60%; }
    
    /* Improve mobile card layout */
    .card {
        margin-bottom: 1rem;
    }
    
    .stats-card {
        margin-bottom: 0.75rem;
    }
}

@media (max-width: 575px) {
    .table-responsive {
        font-size: 0.8rem;
    }
    
    /* Extra small screen column widths */
    .name-col { width: 65%; }
}

/* Button group styling */
.btn-group-vertical {
    width: 100%;
    gap: 2px;
}

.btn-group-vertical .btn {
    margin-bottom: 0;
    border-radius: 4px !important;
    font-size: 0.8rem;
    padding: 0.375rem 0.75rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.btn-group-vertical .btn:last-child {
    margin-bottom: 0;
}

/* Ensure action buttons are properly contained */
.actions-col .btn-group-vertical {
    max-width: 100%;
    min-width: 0;
}

.actions-col .btn {
    max-width: 100%;
    min-width: 0;
}

/* Ensure action buttons don't wrap */
.btn-group {
    white-space: nowrap;
}

/* Mobile optimizations */
@media (max-width: 576px) {
    .table td {
        padding: 0.5rem 0.25rem;
    }
    

    
    .candidate-photo,
    .candidate-photo-placeholder {
        width: 35px !important;
        height: 35px !important;
    }
}



/* Improve table header styling */
.table-dark th {
    border-color: #495057;
}



/* Enhanced Modal Styling */
.modal-dialog-centered {
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    min-height: 100vh !important;
    margin: 0 auto !important;
    padding: 1rem;
}

.modal-content {
    border: none;
    border-radius: 15px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
    backdrop-filter: blur(10px);
    margin: 0 auto;
    width: 100%;
    max-width: 100%;
    max-height: 90vh;
    overflow-y: auto;
}

.modal-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border-bottom: none;
    border-radius: 15px 15px 0 0;
    padding: 1.5rem;
    position: sticky;
    top: 0;
    z-index: 1020;
}

.modal-title {
    font-weight: 600;
    font-size: 1.25rem;
    margin: 0;
}

.modal-body {
    padding: 2rem;
    background-color: #f8f9fa;
    flex: 1;
}

.modal-footer {
    border-top: 1px solid #e9ecef;
    padding: 1rem 2rem;
    background-color: white;
    position: sticky;
    bottom: 0;
    z-index: 1020;
}

.modal-backdrop {
    background-color: rgba(0, 0, 0, 0.6);
}

/* Modal Animation */
.modal.fade .modal-dialog {
    transition: transform 0.3s ease-out;
    transform: translate(0, -50px);
}

.modal.show .modal-dialog {
    transform: translate(0, 0);
}

/* Responsive modal positioning */
@media (max-width: 768px) {
    .modal-dialog-centered {
        max-width: 95%;
        margin: 0.5rem;
        min-height: calc(100vh - 1rem);
    }
    
    .modal-content {
        max-height: calc(100vh - 1rem);
        border-radius: 12px;
    }
    
    .modal-body {
        padding: 1.5rem;
    }
    
    .modal-header {
        padding: 1rem 1.5rem;
    }
    
    .modal-footer {
        padding: 1rem 1.5rem;
    }
}

@media (max-width: 576px) {
    .modal-dialog-centered {
        max-width: 100%;
        margin: 0;
        min-height: 100vh;
        padding: 0;
    }
    
    .modal-content {
        max-height: 100vh;
        border-radius: 0;
    }
    
    .modal-body {
        padding: 1rem;
    }
    
    .modal-header {
        padding: 1rem;
    }
    
    .modal-footer {
        padding: 1rem;
    }
}

@media (max-height: 600px) {
    .modal-dialog-centered {
        align-items: flex-start !important;
        padding: 0.5rem;
        margin: 0.5rem auto !important;
        min-height: calc(100vh - 1rem) !important;
    }
    
    .modal-content {
        border-radius: 8px;
    }
    
    .modal-body {
        padding: 1rem;
    }
}

/* ===== ENHANCED MODAL CONTENT STYLING ===== */

/* Candidate Photo Styling */
.candidate-photo-container {
    position: relative;
    display: inline-block;
    margin-bottom: 1rem;
}

.candidate-photo-large {
    width: 160px;
    height: 160px;
    border-radius: 50%;
    object-fit: cover;
    border: 4px solid #fff;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
    transition: transform 0.3s ease;
}

.candidate-photo-large:hover {
    transform: scale(1.05);
}

.candidate-photo-placeholder-large {
    width: 160px;
    height: 160px;
    background: linear-gradient(135deg, #e9ecef 0%, #dee2e6 100%);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 4px solid #fff;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
    margin: 0 auto;
}

/* Candidate Name and Slogan */
.candidate-name-large {
    font-size: 1.8rem;
    font-weight: 700;
    color: #2c3e50;
    margin-bottom: 0.5rem;
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.candidate-slogan-container {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border-radius: 15px;
    padding: 1rem;
    margin-top: 1rem;
    border-left: 4px solid #667eea;
}

.candidate-slogan-text {
    font-style: italic;
    color: #495057;
    font-size: 1rem;
    line-height: 1.5;
    margin: 0;
    font-weight: 500;
}

/* Info Cards Styling */
.candidate-info-cards {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.info-card {
    background: #fff;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
    border: 1px solid #e9ecef;
    transition: all 0.3s ease;
    overflow: hidden;
}

.info-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
}

.info-card-header {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    padding: 0.75rem 1rem;
    border-bottom: 1px solid #dee2e6;
    display: flex;
    align-items: center;
}

.info-card-title {
    font-weight: 600;
    color: #495057;
    font-size: 0.9rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.info-card-body {
    padding: 1rem;
}

.info-card-description {
    color: #6c757d;
    font-size: 0.9rem;
    line-height: 1.5;
    margin: 0;
}

/* Academic Info Styling */
.academic-info-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.5rem 0;
    border-bottom: 1px solid #f1f3f4;
}

.academic-info-item:last-child {
    border-bottom: none;
}

.academic-label {
    font-weight: 600;
    color: #495057;
    font-size: 0.9rem;
}

.academic-value {
    color: #6c757d;
    font-size: 0.9rem;
}

/* Vote Count Display */
.vote-count-display {
    text-align: center;
    padding: 1rem;
    background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
    border-radius: 10px;
    border: 2px solid #ffc107;
}

.vote-count-number {
    display: block;
    font-size: 2.5rem;
    font-weight: 700;
    color: #856404;
    line-height: 1;
}

.vote-count-label {
    display: block;
    font-size: 0.9rem;
    color: #856404;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-top: 0.25rem;
}

/* Content Cards for Platform and Description */
.content-card {
    background: #fff;
    border-radius: 15px;
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.1);
    border: 1px solid #e9ecef;
    transition: all 0.3s ease;
    height: 100%;
}

.content-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 12px 30px rgba(0, 0, 0, 0.15);
}

.content-card-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 1rem 1.25rem;
    border-radius: 15px 15px 0 0;
    display: flex;
    align-items: center;
}

.content-card-title {
    font-weight: 600;
    font-size: 1rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.content-card-body {
    padding: 1.5rem 1.25rem;
}

.platform-content,
.description-content {
    color: #495057;
    line-height: 1.7;
    font-size: 0.95rem;
}

/* Action Buttons */
.action-buttons-container {
    text-align: center;
    padding: 1.5rem 0;
    border-top: 2px solid #e9ecef;
    margin-top: 1rem;
}

.action-buttons-container .btn {
    border-radius: 25px;
    padding: 0.75rem 2rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    transition: all 0.3s ease;
}

.action-buttons-container .btn-primary {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border: none;
    box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
}

.action-buttons-container .btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(102, 126, 234, 0.6);
}

.action-buttons-container .btn-outline-secondary {
    border: 2px solid #6c757d;
    color: #6c757d;
}

.action-buttons-container .btn-outline-secondary:hover {
    background: #6c757d;
    transform: translateY(-2px);
}

/* Enhanced Badge Styling for Modal */
.badge-position {
    background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
    color: white;
    padding: 0.5rem 1rem;
    font-size: 0.85rem;
    border-radius: 20px;
    font-weight: 600;
}

.badge-election {
    background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
    color: white;
    padding: 0.4rem 0.8rem;
    font-size: 0.6rem;
    border-radius: 20px;
    font-weight: 600;
}

.badge-status-active {
    background: linear-gradient(135deg, #28a745 0%, #1e7e34 100%);
    color: white;
    padding: 0.4rem 0.8rem;
    font-size: 0.8rem;
    border-radius: 15px;
    font-weight: 600;
}

.badge-status-inactive {
    background: linear-gradient(135deg, #6c757d 0%, #545b62 100%);
    color: white;
    padding: 0.4rem 0.8rem;
    font-size: 0.8rem;
    border-radius: 15px;
    font-weight: 600;
}

.badge-status-completed {
    background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
    color: white;
    padding: 0.4rem 0.8rem;
    font-size: 0.8rem;
    border-radius: 15px;
    font-weight: 600;
}

/* ===== RESPONSIVE MODAL STYLING ===== */

/* Tablet and smaller desktop screens */
@media (max-width: 1200px) {
    .modal-xl {
        max-width: 95%;
    }
    
    .candidate-photo-large,
    .candidate-photo-placeholder-large {
        width: 100px;
        height: 100px;
    }
    
    .candidate-name-large {
        font-size: 1.6rem;
    }
    
    .vote-count-number {
        font-size: 2rem;
    }
}

/* Tablet screens */
@media (max-width: 992px) {
    .modal-xl {
        max-width: 98%;
    }
    
    .candidate-photo-large,
    .candidate-photo-placeholder-large {
        width: 130px;
        height: 130px;
    }
    
    .candidate-name-large {
        font-size: 1.5rem;
    }
    
    .info-card-header {
        padding: 0.6rem 0.8rem;
    }
    
    .info-card-body {
        padding: 0.8rem;
    }
    
    .content-card-body {
        padding: 1.2rem 1rem;
    }
    
    .action-buttons-container .btn {
        padding: 0.6rem 1.5rem;
        font-size: 0.9rem;
    }
}

/* Mobile landscape and small tablets */
@media (max-width: 768px) {
    .modal-xl {
        max-width: 100%;
        margin: 0;
    }
    
    .modal-content {
        border-radius: 0;
        max-height: 100vh;
    }
    
    .modal-body {
        padding: 1rem;
    }
    
    .candidate-photo-large,
    .candidate-photo-placeholder-large {
        width: 110px;
        height: 110px;
    }
    
    .candidate-name-large {
        font-size: 1.4rem;
    }
    
    .candidate-slogan-container {
        padding: 0.8rem;
        margin-top: 0.8rem;
    }
    
    .candidate-slogan-text {
        font-size: 0.9rem;
    }
    
    .info-card {
        margin-bottom: 0.8rem;
    }
    
    .info-card-header {
        padding: 0.5rem 0.75rem;
    }
    
    .info-card-title {
        font-size: 0.8rem;
    }
    
    .info-card-body {
        padding: 0.75rem;
    }
    
    .vote-count-display {
        padding: 0.8rem;
    }
    
    .vote-count-number {
        font-size: 1.8rem;
    }
    
    .vote-count-label {
        font-size: 0.8rem;
    }
    
    .content-card-header {
        padding: 0.8rem 1rem;
    }
    
    .content-card-title {
        font-size: 0.9rem;
    }
    
    .content-card-body {
        padding: 1rem 0.8rem;
    }
    
    .platform-content,
    .description-content {
        font-size: 0.9rem;
        line-height: 1.6;
    }
    
    .action-buttons-container {
        padding: 1rem 0;
    }
    
    .action-buttons-container .btn {
        padding: 0.6rem 1.2rem;
        font-size: 0.85rem;
        margin: 0.25rem;
        display: inline-block;
        width: auto;
    }
    
    .badge-position,
    .badge-election {
        padding: 0.4rem 0.8rem;
        font-size: 0.55rem;
    }
    
    .academic-info-item {
        flex-direction: column;
        align-items: flex-start;
        gap: 0.25rem;
    }
    
    .academic-label {
        font-size: 0.8rem;
    }
    
    .academic-value {
        font-size: 0.85rem;
        font-weight: 500;
    }
}

/* Mobile portrait */
@media (max-width: 576px) {
    .modal-dialog-centered {
        padding: 0;
        margin: 0;
        min-height: 100vh;
    }
    
    .modal-content {
        border-radius: 0;
        height: 100vh;
        max-height: 100vh;
    }
    
    .modal-header {
        padding: 1rem;
        border-radius: 0;
    }
    
    .modal-title {
        font-size: 1.1rem;
    }
    
    .modal-body {
        padding: 0.8rem;
        flex: 1;
        overflow-y: auto;
    }
    
    .candidate-photo-large,
    .candidate-photo-placeholder-large {
        width: 90px;
        height: 90px;
    }
    
    .candidate-name-large {
        font-size: 1.3rem;
    }
    
    .candidate-slogan-container {
        padding: 0.6rem;
        margin-top: 0.6rem;
    }
    
    .candidate-slogan-text {
        font-size: 0.85rem;
    }
    
    .info-card {
        margin-bottom: 0.6rem;
    }
    
    .info-card-header {
        padding: 0.4rem 0.6rem;
    }
    
    .info-card-title {
        font-size: 0.75rem;
    }
    
    .info-card-body {
        padding: 0.6rem;
    }
    
    .vote-count-display {
        padding: 0.6rem;
    }
    
    .vote-count-number {
        font-size: 1.5rem;
    }
    
    .vote-count-label {
        font-size: 0.75rem;
    }
    
    .content-card-header {
        padding: 0.6rem 0.8rem;
    }
    
    .content-card-title {
        font-size: 0.8rem;
    }
    
    .content-card-body {
        padding: 0.8rem 0.6rem;
    }
    
    .platform-content,
    .description-content {
        font-size: 0.85rem;
        line-height: 1.5;
    }
    
    .action-buttons-container {
        padding: 0.8rem 0;
        position: sticky;
        bottom: 0;
        background: white;
        border-top: 2px solid #e9ecef;
        margin-top: 0.8rem;
    }
    
    .action-buttons-container .btn {
        padding: 0.5rem 1rem;
        font-size: 0.8rem;
        margin: 0.2rem;
        border-radius: 20px;
    }
    
    .badge-position,
    .badge-election {
        padding: 0.3rem 0.6rem;
        font-size: 0.5rem;
        display: inline-block;
        margin: 0.1rem;
    }
    
    .badge-status-active,
    .badge-status-inactive,
    .badge-status-completed {
        padding: 0.3rem 0.6rem;
        font-size: 0.7rem;
    }
}

/* Very small screens */
@media (max-width: 400px) {
    .candidate-photo-large,
    .candidate-photo-placeholder-large {
        width: 80px;
        height: 80px;
    }
    
    .candidate-name-large {
        font-size: 1.2rem;
    }
    
    .vote-count-number {
        font-size: 1.3rem;
    }
    
    .action-buttons-container .btn {
        width: 100%;
        margin: 0.2rem 0;
    }
}

.actions-col .btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.2) !important;
}

.actions-col .btn:active {
    transform: translateY(0);
}

/* Enhanced button colors with gradients */
.actions-col .btn-primary {
    background: linear-gradient(135deg, #007bff, #0056b3);
    border: 1px solid #0056b3;
}

.actions-col .btn-primary:hover {
    background: linear-gradient(135deg, #0056b3, #004085);
    border-color: #004085;
}

.actions-col .btn-info {
    background: linear-gradient(135deg, #17a2b8, #138496);
    border: 1px solid #138496;
}

.actions-col .btn-info:hover {
    background: linear-gradient(135deg, #138496, #0f6674);
    border-color: #0f6674;
}

.actions-col .btn-danger {
    background: linear-gradient(135deg, #dc3545, #c82333);
    border: 1px solid #c82333;
}

.actions-col .btn-danger:hover {
    background: linear-gradient(135deg, #c82333, #a71e2a);
    border-color: #a71e2a;
}

/* Enhanced dropdown styling */
.actions-col .dropdown-toggle {
    background: linear-gradient(135deg, #6c757d, #5a6268);
    border: 1px solid #5a6268;
    transition: all 0.3s ease;
}

.actions-col .dropdown-toggle:hover {
    background: linear-gradient(135deg, #5a6268, #495057);
    transform: translateY(-1px);
}

.actions-col .dropdown-menu {
    border: none;
    border-radius: 8px;
    padding: 0.5rem 0;
    animation: fadeInUp 0.3s ease;
}

.actions-col .dropdown-item {
    padding: 0.5rem 1rem;
    transition: all 0.2s ease;
    border-radius: 4px;
    margin: 0 0.25rem;
}

.actions-col .dropdown-item:hover {
    background-color: rgba(0,123,255,0.1);
    transform: translateX(4px);
}

.actions-col .dropdown-item.text-danger:hover {
    background-color: rgba(220,53,69,0.1);
}

/* Icon enhancements */
.actions-col .btn i {
    transition: transform 0.2s ease;
}

.actions-col .btn:hover i {
    transform: scale(1.1);
}

/* Animation for dropdown */
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

 /* Improve table header styling */
 .table-dark th {
     font-weight: 600;
 }

/* Better badge styling */
.badge {
    font-weight: 500;
}

/* Dropdown menu improvements */
.dropdown-menu {
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
}
</style>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-users me-2"></i>Manage Candidates</h2>
            <a href="add_candidate.php" class="btn btn-primary">
                <i class="fas fa-plus me-2"></i>Add Candidate
            </a>
        </div>
    </div>
</div>

<!-- Filter Section -->
<div class="row mb-4">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h6><i class="fas fa-filter me-2"></i>Filter Options</h6>
            </div>
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <label for="election_filter" class="form-label">Election</label>
                        <select class="form-select" id="election_filter" name="election_id" onchange="loadPositionsFilter()">
                            <option value="">All Elections</option>
                            <?php foreach ($elections as $election): ?>
                            <option value="<?php echo $election['id']; ?>" 
                                    <?php echo (isset($_GET['election_id']) && $_GET['election_id'] == $election['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($election['title']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="position_filter" class="form-label">Position</label>
                        <select class="form-select" id="position_filter" name="position_id">
                            <option value="">All Positions</option>
                            <?php foreach ($positions as $position): ?>
                            <option value="<?php echo $position['id']; ?>" 
                                    <?php echo (isset($_GET['position_id']) && $_GET['position_id'] == $position['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($position['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="status_filter" class="form-label">Election Status</label>
                        <select class="form-select" id="status_filter" name="status">
                            <option value="">All Status</option>
                            <option value="active" <?php echo (isset($_GET['status']) && $_GET['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo (isset($_GET['status']) && $_GET['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                            <option value="completed" <?php echo (isset($_GET['status']) && $_GET['status'] == 'completed') ? 'selected' : ''; ?>>Completed</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary">Filter</button>
                        <a href="candidates.php" class="btn btn-outline-secondary">Clear</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h6><i class="fas fa-info-circle me-2"></i>Statistics</h6>
            </div>
            <div class="card-body">
                <?php
                $totalCandidates = count($candidates);
                $activeElections = 0;
                $completedElections = 0;
                
                foreach ($candidates as $candidate) {
                    if ($candidate['election_status'] == 'active') $activeElections++;
                    if ($candidate['election_status'] == 'completed') $completedElections++;
                }
                ?>
                <p class="mb-2"><strong>Total Candidates:</strong> <?php echo $totalCandidates; ?></p>
                <p class="mb-2"><strong>Active Elections:</strong> <?php echo $activeElections; ?></p>
                <p class="mb-0"><strong>Completed Elections:</strong> <?php echo $completedElections; ?></p>
            </div>
        </div>
    </div>
</div>

<!-- Candidates Table -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-list me-2"></i>Candidates List</h5>
            </div>
            <div class="card-body">
                <?php if (empty($candidates)): ?>
                    <div class="text-center py-4">
                        <i class="fas fa-users fa-3x text-muted mb-3"></i>
                        <h5>No candidates found</h5>
                        <p class="text-muted">Start by adding candidates to elections.</p>
                        <a href="add_candidate.php" class="btn btn-primary">Add First Candidate</a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover table-striped mb-0">
                            <thead class="table-dark sticky-header">
                                <tr>
                                    <th class="photo-col d-none d-lg-table-cell">
                                        <i class="fas fa-image me-1"></i>Photo
                                    </th>
                                    <th class="name-col">
                                        <i class="fas fa-user me-1"></i>Candidate Info
                                    </th>
                                    <th class="position-col d-none d-md-table-cell">
                                        <i class="fas fa-briefcase me-1"></i>Position
                                    </th>
                                    <th class="college-col d-none d-lg-table-cell">
                                        <i class="fas fa-graduation-cap me-1"></i>College & Year
                                    </th>
                                    <th class="actions-col">
                                        <i class="fas fa-cogs me-1"></i>Actions
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($candidates as $candidate): ?>
                                <tr class="candidate-row">
                                    <!-- Photo Column (Desktop only) -->
                                    <td class="photo-col d-none d-lg-table-cell">
                                        <div class="candidate-photo-container">
                                            <?php if ($candidate['photo']): ?>
                                                <img src="../uploads/candidates/<?php echo htmlspecialchars($candidate['photo']); ?>" 
                                                     alt="<?php echo htmlspecialchars($candidate['name']); ?>" 
                                                     class="candidate-photo">
                                            <?php else: ?>
                                                <div class="candidate-photo-placeholder">
                                                    <i class="fas fa-user"></i>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    
                                    <!-- Name/Info Column -->
                                    <td class="name-col">
                                        <div class="candidate-info">
                                            <!-- Mobile/Tablet Photo -->
                                            <div class="mobile-photo d-lg-none">
                                                <?php if ($candidate['photo']): ?>
                                                    <img src="../uploads/candidates/<?php echo htmlspecialchars($candidate['photo']); ?>" 
                                                         alt="<?php echo htmlspecialchars($candidate['name']); ?>" 
                                                         class="candidate-photo-mobile">
                                                <?php else: ?>
                                                    <div class="candidate-photo-placeholder-mobile">
                                                        <i class="fas fa-user"></i>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <!-- Name and Slogan -->
                                            <div class="candidate-name-info">
                                                <div class="candidate-name"><?php echo htmlspecialchars($candidate['name']); ?></div>
                                                <?php if ($candidate['slogan']): ?>
                                                    <div class="candidate-slogan">"<?php echo htmlspecialchars($candidate['slogan']); ?>"</div>
                                                <?php endif; ?>
                                                
                                                <!-- Mobile Meta Info -->
                                                <div class="mobile-meta d-md-none">
                                                    <div class="meta-badges">
                                                        <span class="badge badge-position"><?php echo htmlspecialchars($candidate['position_name']); ?></span>
                                                        <?php if ($candidate['college'] || $candidate['year_section']): ?>
                                                            <span class="badge badge-college">
                                                                <?php if ($candidate['college']): ?>
                                                                    <?php echo htmlspecialchars($candidate['college']); ?>
                                                                    <?php if ($candidate['year_section']): ?> - <?php endif; ?>
                                                                <?php endif; ?>
                                                                <?php if ($candidate['year_section']): ?>
                                                                    <?php echo htmlspecialchars($candidate['year_section']); ?>
                                                                <?php endif; ?>
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="meta-election">
                                                        <span class="badge badge-election"><?php echo htmlspecialchars($candidate['election_title']); ?></span>
                                                    </div>
                                                </div>
                                                
                                                <!-- Tablet Meta Info -->
                                                <div class="tablet-meta d-none d-md-block d-lg-none">
                                                    <div class="meta-badges">
                                                        <?php if ($candidate['college'] || $candidate['year_section']): ?>
                                                            <span class="badge badge-college">
                                                                <?php if ($candidate['college']): ?>
                                                                    <?php echo htmlspecialchars($candidate['college']); ?>
                                                                    <?php if ($candidate['year_section']): ?> - <?php endif; ?>
                                                                <?php endif; ?>
                                                                <?php if ($candidate['year_section']): ?>
                                                                    <?php echo htmlspecialchars($candidate['year_section']); ?>
                                                                <?php endif; ?>
                                                            </span>
                                                        <?php endif; ?>
                                                        <span class="badge badge-election"><?php echo htmlspecialchars($candidate['election_title']); ?></span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <!-- Position Column (Tablet+ only) -->
                                    <td class="position-col d-none d-md-table-cell">
                                        <span class="badge badge-position"><?php echo htmlspecialchars($candidate['position_name']); ?></span>
                                    </td>
                                    
                                    <!-- College Column (Desktop only) -->
                                    <td class="college-col d-none d-lg-table-cell">
                                        <div class="college-info">
                                            <?php if ($candidate['college'] || $candidate['year_section']): ?>
                                                <div class="college-name"><?php echo htmlspecialchars($candidate['college'] ?: 'Not specified'); ?></div>
                                                <?php if ($candidate['year_section']): ?>
                                                    <div class="year-section"><?php echo htmlspecialchars($candidate['year_section']); ?></div>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <div class="college-name text-muted">Not specified</div>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    
                                    <!-- Actions Column -->
                                    <td class="actions-col">
                                        <div class="actions-container">
                                            <!-- Desktop/Tablet Actions -->
                                            <div class="d-none d-sm-flex">
                                                <a href="#" class="action-btn action-btn-edit" 
                                                   onclick="editCandidate(<?php echo $candidate['id']; ?>)" 
                                                   title="Edit Candidate" data-bs-toggle="tooltip">
                                                    <i class="fas fa-edit"></i>
                                                    <span class="d-lg-inline d-none">Edit</span>
                                                </a>
                                                <a href="#" class="action-btn action-btn-view" 
                                                   onclick="viewCandidate(<?php echo $candidate['id']; ?>)" 
                                                   title="View Details" data-bs-toggle="tooltip">
                                                    <i class="fas fa-eye"></i>
                                                    <span class="d-lg-inline d-none">View</span>
                                                </a>
                                                <a href="#" class="action-btn action-btn-delete" 
                                                   onclick="deleteCandidate(<?php echo $candidate['id']; ?>, '<?php echo htmlspecialchars($candidate['name'], ENT_QUOTES); ?>')" 
                                                   title="Delete Candidate" data-bs-toggle="tooltip">
                                                    <i class="fas fa-trash"></i>
                                                    <span class="d-lg-inline d-none">Delete</span>
                                                </a>
                                            </div>
                                            
                                            <!-- Mobile Actions -->
                                            <div class="d-sm-none mobile-actions-dropdown">
                                                <button class="mobile-dropdown-toggle" type="button" 
                                                        data-bs-toggle="dropdown" aria-expanded="false">
                                                    <i class="fas fa-ellipsis-v"></i>
                                                    Actions
                                                </button>
                                                <div class="mobile-dropdown-menu dropdown-menu">
                                                    <a class="mobile-dropdown-item" href="#" onclick="editCandidate(<?php echo $candidate['id']; ?>)">
                                                        <i class="fas fa-edit text-primary"></i>Edit Candidate
                                                    </a>
                                                    <a class="mobile-dropdown-item" href="#" onclick="viewCandidate(<?php echo $candidate['id']; ?>)">
                                                        <i class="fas fa-eye text-info"></i>View Details
                                                    </a>
                                                    <a class="mobile-dropdown-item" href="#" 
                                                       onclick="deleteCandidate(<?php echo $candidate['id']; ?>, '<?php echo htmlspecialchars($candidate['name'], ENT_QUOTES); ?>')">
                                                        <i class="fas fa-trash text-danger"></i>Delete Candidate
                                                    </a>
                                                </div>
                                            </div>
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

<!-- Candidate Details Modal -->
<div class="modal fade" id="candidateModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-user-circle me-2"></i>Candidate Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="candidateDetails">
                <!-- Content loaded via AJAX -->
            </div>
        </div>
    </div>
</div>

<!-- Edit Candidate Modal -->
<div class="modal fade" id="editCandidateModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-user-edit me-2"></i>Edit Candidate</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="editCandidateForm">
                <!-- Content loaded via AJAX -->
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteConfirmModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete candidate <strong id="deleteCandidateName"></strong>?</p>
                <p class="text-danger"><i class="fas fa-exclamation-triangle"></i> This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmDeleteBtn">Delete Candidate</button>
            </div>
        </div>
    </div>
</div>

<script>
// Initialize tooltips when page loads
document.addEventListener('DOMContentLoaded', function() {
    // Initialize Bootstrap tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});

// Load positions based on selected election for filter
function loadPositionsFilter() {
    const electionId = document.getElementById('election_filter').value;
    const positionSelect = document.getElementById('position_filter');
    
    // Clear current options
    positionSelect.innerHTML = '<option value="">Loading...</option>';
    
    if (electionId) {
        fetch(`get_positions.php?election_id=${electionId}`)
            .then(response => response.json())
            .then(positions => {
                positionSelect.innerHTML = '<option value="">All Positions</option>';
                positions.forEach(position => {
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
        positionSelect.innerHTML = '<option value="">All Positions</option>';
    }
}

// Edit candidate
function editCandidate(candidateId) {
    document.getElementById('editCandidateForm').innerHTML = '<div class="text-center"><div class="spinner-border" role="status"><span class="visually-hidden">Loading...</span></div></div>';
    
    fetch(`edit_candidate_modal.php?id=${candidateId}`)
        .then(response => response.text())
        .then(html => {
            document.getElementById('editCandidateForm').innerHTML = html;
            new bootstrap.Modal(document.getElementById('editCandidateModal')).show();
        })
        .catch(error => {
            console.error('Error loading candidate edit form:', error);
            document.getElementById('editCandidateForm').innerHTML = '<div class="alert alert-danger">Failed to load edit form. Please try again.</div>';
        });
}

// View candidate details
function viewCandidate(candidateId) {
    document.getElementById('candidateDetails').innerHTML = '<div class="text-center"><div class="spinner-border" role="status"><span class="visually-hidden">Loading...</span></div></div>';
    
    fetch(`get_candidate_details.php?id=${candidateId}`)
        .then(response => response.text())
        .then(html => {
            document.getElementById('candidateDetails').innerHTML = html;
            new bootstrap.Modal(document.getElementById('candidateModal')).show();
        })
        .catch(error => {
            console.error('Error loading candidate details:', error);
            document.getElementById('candidateDetails').innerHTML = '<div class="alert alert-danger">Failed to load candidate details. Please try again.</div>';
        });
}

// Delete candidate
function deleteCandidate(candidateId, candidateName) {
    document.getElementById('deleteCandidateName').textContent = candidateName;
    
    const deleteModal = new bootstrap.Modal(document.getElementById('deleteConfirmModal'));
    deleteModal.show();
    
    // Set up the confirm delete button
    document.getElementById('confirmDeleteBtn').onclick = function() {
        // Show loading state
        this.innerHTML = '<span class="spinner-border spinner-border-sm" role="status"></span> Deleting...';
        this.disabled = true;
        
        // Create form and submit
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'delete_candidate.php';
        
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'candidate_id';
        input.value = candidateId;
        
        form.appendChild(input);
        document.body.appendChild(form);
        form.submit();
    };
}
</script>

<?php include '../includes/footer.php'; ?>
