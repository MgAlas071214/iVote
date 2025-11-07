<?php
// Set timezone to ensure consistent date/time handling
date_default_timezone_set('Asia/Manila');

require_once '../includes/session.php';

// Require login
requireLogin();

// Redirect to dashboard
header('Location: dashboard.php');
exit();
?>