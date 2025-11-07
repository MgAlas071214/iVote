<?php
// Database and session files are already required by the main scripts
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - OVS' : 'Online Voting System'; ?></title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="<?php echo (isset($isAdmin) || isset($isUser)) ? '../assets/images/OVS.png' : 'assets/images/OVS.png'; ?>?v=<?php echo time(); ?>">
    <link rel="shortcut icon" href="<?php echo (isset($isAdmin) || isset($isUser)) ? '../assets/images/OVS.png' : 'assets/images/OVS.png'; ?>?v=<?php echo time(); ?>">
    <link rel="apple-touch-icon" href="<?php echo (isset($isAdmin) || isset($isUser)) ? '../assets/images/OVS.png' : 'assets/images/OVS.png'; ?>?v=<?php echo time(); ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- SweetAlert2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <link href="<?php echo (isset($isAdmin) || isset($isUser)) ? '../assets/css/style.css' : 'assets/css/style.css'; ?>" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="<?php echo isset($isAdmin) ? '../index.php' : (isset($isUser) ? '../index.php' : 'index.php'); ?>">
                <i class="fas fa-vote-yea me-2"></i>iVote
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <?php if (isLoggedIn()): ?>
                        <?php if (isAdmin()): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo isset($isAdmin) ? 'dashboard.php' : '../admin/dashboard.php'; ?>">Dashboard</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo isset($isAdmin) ? 'elections.php' : '../admin/elections.php'; ?>">Elections</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo isset($isAdmin) ? 'candidates.php' : '../admin/candidates.php'; ?>">Candidates</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo isset($isAdmin) ? 'results.php' : '../admin/results.php'; ?>">Results</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo isset($isAdmin) ? 'manage_users.php' : '../admin/manage_users.php'; ?>">Manage Users</a>
                            </li>

                        <?php else: ?>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo isset($isUser) ? 'dashboard.php' : 'user/dashboard.php'; ?>">Dashboard</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo isset($isUser) ? 'elections.php' : 'user/elections.php'; ?>">Elections</a>
                            </li>
                            <li class="nav-item">
                                <!--<a class="nav-link" href="<?php echo isset($isUser) ? 'vote.php' : 'user/vote.php'; ?>">Vote</a>-->
                            </li>
                        <?php endif; ?>
                    <?php endif; ?>
                </ul>
                <ul class="navbar-nav">
                    <?php if (isLoggedIn()): ?>
                        <?php $currentUser = getCurrentUser(); ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <?php if ($currentUser && $currentUser['avatar']): ?>
                                    <img src="<?php echo (isset($isAdmin) || isset($isUser)) ? '../uploads/avatars/' : 'uploads/avatars/'; ?><?php echo htmlspecialchars($currentUser['avatar']); ?>" 
                                         alt="User Avatar" 
                                         class="rounded-circle me-2" 
                                         id="navbar-avatar"
                                         style="width: 30px; height: 30px; object-fit: cover;">
                                <?php else: ?>
                                    <i class="fas fa-user me-2" id="navbar-avatar-icon"></i>
                                <?php endif; ?>
                                <span><?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="<?php echo isset($isAdmin) ? 'profile.php' : (isset($isUser) ? '../profile.php' : 'profile.php'); ?>"><i class="fas fa-user me-2"></i>Profile</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="<?php echo isset($isAdmin) || isset($isUser) ? '../logout.php' : 'logout.php'; ?>"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo isset($isAdmin) || isset($isUser) ? '../login.php' : 'login.php'; ?>">Login</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo isset($isAdmin) || isset($isUser) ? '../register.php' : 'register.php'; ?>">Register</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
    <main class="container my-4">
