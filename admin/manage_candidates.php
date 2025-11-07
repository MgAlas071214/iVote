<?php
// Redirect to candidates.php with the same parameters
$queryString = $_SERVER['QUERY_STRING'] ?? '';
$redirectUrl = 'candidates.php';
if (!empty($queryString)) {
    $redirectUrl .= '?' . $queryString;
}

header('Location: ' . $redirectUrl);
exit();
?>