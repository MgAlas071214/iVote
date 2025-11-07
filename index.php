<?php
require_once 'config/database.php';
require_once 'includes/session.php';

// Initialize database
initDatabase();

// Redirect if already logged in
redirectByRole();

$pdo = getDBConnection();

// Get active elections for display
$stmt = $pdo->prepare("
    SELECT e.*, COUNT(c.id) as candidate_count 
    FROM elections e 
    LEFT JOIN candidates c ON e.id = c.election_id 
    WHERE e.status = 'active' 
    GROUP BY e.id 
    ORDER BY e.start_date DESC 
    LIMIT 3
");
$stmt->execute();
$activeElections = $stmt->fetchAll();
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>iVote - Modern Online Voting System</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --secondary-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --accent-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            overflow-x: hidden;
        }
        
        .landing-page {
            min-height: 100vh;
            background: var(--primary-gradient);
            position: relative;
        }
        
        .landing-page::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 1000"><defs><radialGradient id="a" cx="50%" cy="50%"><stop offset="0%" stop-color="%23ffffff" stop-opacity="0.1"/><stop offset="100%" stop-color="%23ffffff" stop-opacity="0"/></radialGradient></defs><circle cx="200" cy="200" r="100" fill="url(%23a)"/><circle cx="800" cy="300" r="150" fill="url(%23a)"/><circle cx="300" cy="700" r="120" fill="url(%23a)"/><circle cx="900" cy="800" r="80" fill="url(%23a)"/></svg>') no-repeat center center;
            background-size: cover;
            opacity: 0.3;
        }
        
        .navbar-modern {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            padding: 1rem 0;
        }
        
        .navbar-brand-modern {
            font-weight: 700;
            font-size: 1.5rem;
            color: white !important;
            text-decoration: none;
        }
        
        .nav-link-modern {
            color: rgba(255, 255, 255, 0.9) !important;
            font-weight: 500;
            margin: 0 0.5rem;
            transition: all 0.3s ease;
        }
        
        .nav-link-modern:hover {
            color: white !important;
            transform: translateY(-2px);
        }
        
        .btn-signup {
            background: rgba(255, 255, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: white;
            padding: 0.5rem 1.5rem;
            border-radius: 25px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-signup:hover {
            background: white;
            color: #667eea;
            transform: translateY(-2px);
        }
        
        .hero-section {
            padding: 6rem 0;
            position: relative;
            z-index: 2;
        }
        
        .hero-title {
            font-size: 4rem;
            font-weight: 700;
            color: white;
            margin-bottom: 1rem;
            line-height: 1.1;
        }
        
        .hero-subtitle {
            font-size: 1.2rem;
            color: rgba(255, 255, 255, 0.9);
            margin-bottom: 2rem;
            line-height: 1.6;
        }
        
        .btn-get-started {
            background: var(--accent-gradient);
            border: none;
            color: white;
            padding: 1rem 2.5rem;
            border-radius: 50px;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.3s ease;
            box-shadow: 0 10px 30px rgba(79, 172, 254, 0.3);
        }
        
        .btn-get-started:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 40px rgba(79, 172, 254, 0.4);
            color: white;
        }
        
        .illustration-container {
            position: relative;
            height: 500px;
        }
        
        .floating-element {
            position: absolute;
            animation: float 6s ease-in-out infinite;
        }
        
        .floating-element:nth-child(2) {
            animation-delay: -2s;
        }
        
        .floating-element:nth-child(3) {
            animation-delay: -4s;
        }
        
        @keyframes float {
            0%, 100% {
                transform: translateY(0px);
            }
            50% {
                transform: translateY(-20px);
            }
        }
        
        .device-mockup {
            background: linear-gradient(145deg, #ffd700, #ffed4e);
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            width: 300px;
            height: 200px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }
        
        .device-mockup::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(45deg, rgba(255, 255, 255, 0.2) 0%, transparent 100%);
        }
        
        .chart-dots {
            display: flex;
            gap: 1rem;
            align-items: center;
            justify-content: center;
        }
        
        .dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #4facfe;
        }
        
        .dot:nth-child(2) {
            background: #667eea;
        }
        
        .dot:nth-child(3) {
            background: #764ba2;
        }
        
        .person-voting {
            background: var(--secondary-gradient);
            border-radius: 15px;
            padding: 1.5rem;
            color: white;
            text-align: center;
            box-shadow: 0 15px 35px rgba(240, 147, 251, 0.3);
            width: 120px;
            height: 150px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        
        .vote-button {
            background: #ff4757;
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-weight: 600;
            margin-top: 0.5rem;
            font-size: 0.8rem;
        }
        
        .decorative-shapes {
            position: absolute;
            width: 100%;
            height: 100%;
            pointer-events: none;
        }
        
        .shape {
            position: absolute;
            opacity: 0.1;
        }
        
        .shape-1 {
            top: 10%;
            right: 10%;
            width: 100px;
            height: 100px;
            background: var(--accent-gradient);
            border-radius: 50%;
        }
        
        .shape-2 {
            bottom: 20%;
            left: 5%;
            width: 80px;
            height: 80px;
            background: var(--secondary-gradient);
            transform: rotate(45deg);
        }
        
        .shape-3 {
            top: 50%;
            right: 5%;
            width: 60px;
            height: 60px;
            background: white;
            border-radius: 50%;
        }
        
        @media (max-width: 768px) {
            .hero-title {
                font-size: 2.5rem;
            }
            
            .hero-section {
                padding: 4rem 0;
            }
            
            .illustration-container {
                height: 300px;
                margin-top: 2rem;
            }
            
            .device-mockup {
                width: 200px;
                height: 150px;
            }
            
            .person-voting {
                width: 100px;
                height: 120px;
            }
        }
    </style>
</head>
<body>
    <div class="landing-page">
        <!-- Navigation -->
        <nav class="navbar navbar-expand-lg navbar-modern">
            <div class="container">
                <a class="navbar-brand-modern" href="#">
                    <i class="fas fa-vote-yea me-2"></i>iVote
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" style="border: none; box-shadow: none;">
                    <span class="navbar-toggler-icon" style="filter: invert(1);"></span>
                </button>
                <div class="collapse navbar-collapse" id="navbarNav">
                    <ul class="navbar-nav me-auto">
                        <li class="nav-item">
                            <a class="nav-link-modern" href="about.php">About</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link-modern" href="services.php">Services</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link-modern" href="contact.php">Contact</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link-modern" href="community.php">Community</a>
                        </li>
                    </ul>
                    <div class="d-flex gap-3">
                        <a href="login.php" class="nav-link-modern">Sign in</a>
                        <a href="register.php" class="btn btn-signup">Sign up</a>
                    </div>
                </div>
            </div>
        </nav>

        <!-- Hero Section -->
        <div class="hero-section">
            <div class="container">
                <div class="row align-items-center">
                    <div class="col-lg-6">
                        <h1 class="hero-title">
                            EVOTING<br>
                            <span style="color: rgba(255, 255, 255, 0.8); font-weight: 400;">system</span>
                        </h1>
                        <div style="width: 100px; height: 4px; background: var(--accent-gradient); margin: 1rem 0;"></div>
                        <p class="hero-subtitle">
                            Secure, transparent, and efficient digital voting platform for modern democracy. 
                            Experience the future of voting with our advanced encryption and real-time results system.
                        </p>
                        <a href="register.php" class="btn btn-get-started">
                            Get started!
                        </a>
                    </div>
                    <div class="col-lg-6">
                        <div class="illustration-container">
                            <!-- Main Device Mockup -->
                            <div class="floating-element" style="top: 50px; right: 50px;">
                                <div class="device-mockup">
                                    <div class="chart-dots">
                                        <div class="dot"></div>
                                        <div class="dot"></div>
                                        <div class="dot"></div>
                                        <div class="dot"></div>
                                        <div class="dot"></div>
                                    </div>
                                    <div style="position: absolute; top: 20px; left: 20px; color: #333; font-weight: 600;">
                                        <i class="fas fa-chart-line"></i>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Person Voting Left -->
                            <div class="floating-element" style="bottom: 100px; left: 20px;">
                                <div class="person-voting">
                                    <i class="fas fa-user fa-2x mb-2"></i>
                                    <button class="vote-button">VOTE</button>
                                </div>
                            </div>
                            
                            <!-- Person Voting Right -->
                            <div class="floating-element" style="top: 200px; right: 200px;">
                                <div class="person-voting">
                                    <i class="fas fa-user-tie fa-2x mb-2"></i>
                                    <button class="vote-button">VOTE</button>
                                </div>
                            </div>
                            
                            <!-- Decorative Shapes -->
                            <div class="decorative-shapes">
                                <div class="shape shape-1"></div>
                                <div class="shape shape-2"></div>
                                <div class="shape shape-3"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Access Section -->
    <?php if (!empty($activeElections)): ?>
    <section class="py-5 bg-light">
        <div class="container">
            <div class="row">
                <div class="col-12 text-center mb-4">
                    <h3><i class="fas fa-calendar-alt me-2 text-primary"></i>Active Elections</h3>
                </div>
                <?php foreach ($activeElections as $election): ?>
                <div class="col-md-4 mb-3">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($election['title']); ?></h5>
                            <p class="card-text">
                                <small class="text-muted">
                                    <?php echo date('M j, Y', strtotime($election['start_date'])); ?> - 
                                    <?php echo date('M j, Y', strtotime($election['end_date'])); ?>
                                </small>
                            </p>
                            <span class="badge bg-success"><?php echo $election['candidate_count']; ?> candidates</span>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="text-center mt-4">
                <a href="user/elections.php" class="btn btn-primary">View All Elections</a>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="assets/js/script.js"></script>
</body>
</html>
