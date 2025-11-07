<?php
require_once 'config/database.php';
require_once 'includes/session.php';

$pageTitle = 'Community';

// Get community stats
try {
    $pdo = getDBConnection();
    
    // Get total users
    $stmt = $pdo->query("SELECT COUNT(*) as total_users FROM users");
    $totalUsers = $stmt->fetch()['total_users'] ?? 0;
    
    // Get total elections
    $stmt = $pdo->query("SELECT COUNT(*) as total_elections FROM elections");
    $totalElections = $stmt->fetch()['total_elections'] ?? 0;
    
    // Get total votes cast
    $stmt = $pdo->query("SELECT COUNT(*) as total_votes FROM votes");
    $totalVotes = $stmt->fetch()['total_votes'] ?? 0;
    
    // Get recent elections
    $stmt = $pdo->query("SELECT title, start_date, end_date FROM elections ORDER BY created_at DESC LIMIT 3");
    $recentElections = $stmt->fetchAll();
    
} catch (Exception $e) {
    $totalUsers = 0;
    $totalElections = 0;
    $totalVotes = 0;
    $recentElections = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - iVote</title>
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
            --success-gradient: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
        }
        
        .navbar-modern {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
            padding: 1rem 0;
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.1);
        }
        
        .navbar-brand-modern {
            font-weight: 700;
            font-size: 1.5rem;
            color: #667eea !important;
            text-decoration: none;
        }
        
        .nav-link-modern {
            color: #333 !important;
            font-weight: 500;
            margin: 0 0.5rem;
            transition: all 0.3s ease;
        }
        
        .nav-link-modern:hover {
            color: #667eea !important;
            transform: translateY(-2px);
        }
        
        .hero-section {
            background: var(--primary-gradient);
            color: white;
            padding: 6rem 0 4rem;
            position: relative;
            overflow: hidden;
        }
        
        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 1000"><defs><radialGradient id="a" cx="50%" cy="50%"><stop offset="0%" stop-color="%23ffffff" stop-opacity="0.1"/><stop offset="100%" stop-color="%23ffffff" stop-opacity="0"/></radialGradient></defs><circle cx="200" cy="200" r="100" fill="url(%23a)"/><circle cx="800" cy="300" r="150" fill="url(%23a)"/></svg>') no-repeat center center;
            background-size: cover;
            opacity: 0.3;
        }
        
        .content-section {
            padding: 4rem 0;
            position: relative;
            z-index: 2;
        }
        
        .stats-card {
            background: white;
            border-radius: 20px;
            padding: 2.5rem;
            text-align: center;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            border: none;
            height: 100%;
        }
        
        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
        }
        
        .stats-icon {
            width: 80px;
            height: 80px;
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            color: white;
            margin: 0 auto 1.5rem;
        }
        
        .stats-number {
            font-size: 3rem;
            font-weight: 700;
            color: #333;
            margin-bottom: 0.5rem;
        }
        
        .community-card {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            border: none;
            margin-bottom: 2rem;
        }
        
        .community-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 50px rgba(0, 0, 0, 0.15);
        }
        
        .announcement-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 1.5rem;
            position: relative;
            overflow: hidden;
        }
        
        .announcement-card::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            transform: rotate(45deg);
        }
        
        .event-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            border-left: 4px solid #667eea;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }
        
        .event-card:hover {
            transform: translateX(5px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
        }
        
        .btn-primary-gradient {
            background: var(--primary-gradient);
            border: none;
            color: white;
            padding: 0.75rem 2rem;
            border-radius: 25px;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-primary-gradient:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
            color: white;
        }
        
        .btn-secondary-gradient {
            background: var(--secondary-gradient);
            border: none;
            color: white;
            padding: 0.5rem 1.5rem;
            border-radius: 20px;
            font-weight: 500;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-secondary-gradient:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(240, 147, 251, 0.3);
            color: white;
        }
        
        .feature-icon {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
            margin-bottom: 1rem;
        }
        
        .testimonial-card {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            text-align: center;
            height: 100%;
        }
        
        .testimonial-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: var(--primary-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2rem;
            margin: 0 auto 1rem;
        }
        
        .badge-new {
            background: var(--success-gradient);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .progress-modern {
            height: 8px;
            border-radius: 10px;
            background: #e9ecef;
            overflow: hidden;
        }
        
        .progress-bar-modern {
            background: var(--primary-gradient);
            height: 100%;
            border-radius: 10px;
            transition: width 0.6s ease;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-modern fixed-top">
        <div class="container">
            <a class="navbar-brand-modern" href="index.php">
                <i class="fas fa-vote-yea me-2"></i>iVote
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link-modern" href="index.php">Home</a>
                    </li>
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
                        <a class="nav-link-modern active" href="community.php">Community</a>
                    </li>
                </ul>
                <?php if (isLoggedIn()): ?>
                    <ul class="navbar-nav">
                        <li class="nav-item">
                            <a class="nav-link-modern" href="<?php echo isAdmin() ? 'admin/dashboard.php' : 'user/dashboard.php'; ?>">Dashboard</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link-modern" href="logout.php">Logout</a>
                        </li>
                    </ul>
                <?php else: ?>
                    <div class="d-flex gap-3">
                        <a href="login.php" class="nav-link-modern">Sign in</a>
                        <a href="register.php" class="btn btn-signup">Sign up</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-8">
                    <h1 class="display-4 fw-bold mb-4">Join Our Community</h1>
                    <p class="lead mb-4">Connect with fellow voters, stay updated on elections, and be part of the democratic process. Together, we're building a more transparent and accessible voting future.</p>
                    <?php if (!isLoggedIn()): ?>
                        <a href="register.php" class="btn btn-primary-gradient me-3">
                            <i class="fas fa-user-plus me-2"></i>Join Community
                        </a>
                    <?php endif; ?>
                    <a href="#community-stats" class="btn btn-secondary-gradient">
                        <i class="fas fa-chart-bar me-2"></i>View Stats
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Community Stats -->
    <section class="content-section" id="community-stats">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="h3 fw-bold">Community at a Glance</h2>
                <p class="text-muted">See how our community is growing and making an impact</p>
            </div>
            <div class="row g-4">
                <div class="col-lg-4">
                    <div class="stats-card">
                        <div class="stats-icon" style="background: var(--primary-gradient);">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stats-number"><?php echo number_format($totalUsers); ?></div>
                        <h5 class="fw-bold">Active Members</h5>
                        <p class="text-muted">Registered voters in our community</p>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="stats-card">
                        <div class="stats-icon" style="background: var(--secondary-gradient);">
                            <i class="fas fa-poll"></i>
                        </div>
                        <div class="stats-number"><?php echo number_format($totalElections); ?></div>
                        <h5 class="fw-bold">Elections Held</h5>
                        <p class="text-muted">Democratic processes completed</p>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="stats-card">
                        <div class="stats-icon" style="background: var(--accent-gradient);">
                            <i class="fas fa-vote-yea"></i>
                        </div>
                        <div class="stats-number"><?php echo number_format($totalVotes); ?></div>
                        <h5 class="fw-bold">Votes Cast</h5>
                        <p class="text-muted">Voices heard and counted</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Announcements -->
    <section class="content-section">
        <div class="container">
            <div class="row">
                <div class="col-lg-8">
                    <h3 class="fw-bold mb-4">Latest Announcements</h3>
                    
                    <div class="announcement-card">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <span class="badge badge-new">New</span>
                            <small class="opacity-75">2 days ago</small>
                        </div>
                        <h5 class="fw-bold mb-3">Enhanced Security Features Now Live</h5>
                        <p class="mb-3">We've implemented advanced encryption and multi-factor authentication to ensure your votes are more secure than ever. All users are encouraged to update their security settings.</p>
                        <a href="#" class="btn btn-secondary-gradient">Learn More</a>
                    </div>
                    
                    <div class="announcement-card" style="background: var(--secondary-gradient);">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <span class="badge" style="background: rgba(255,255,255,0.2);">Important</span>
                            <small class="opacity-75">1 week ago</small>
                        </div>
                        <h5 class="fw-bold mb-3">Upcoming Student Council Elections</h5>
                        <p class="mb-3">The annual Student Council elections will begin next Monday. Make sure you're registered and ready to vote for your representatives.</p>
                        <a href="#" class="btn" style="background: rgba(255,255,255,0.2); color: white; border: none; padding: 0.5rem 1.5rem; border-radius: 20px;">View Details</a>
                    </div>
                    
                    <div class="announcement-card" style="background: var(--success-gradient);">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <span class="badge" style="background: rgba(255,255,255,0.2);">Update</span>
                            <small class="opacity-75">2 weeks ago</small>
                        </div>
                        <h5 class="fw-bold mb-3">Mobile App Now Available</h5>
                        <p class="mb-3">Download our new mobile app for iOS and Android to vote on-the-go and stay updated with election notifications.</p>
                        <a href="#" class="btn" style="background: rgba(255,255,255,0.2); color: white; border: none; padding: 0.5rem 1.5rem; border-radius: 20px;">Download</a>
                    </div>
                </div>
                
                <div class="col-lg-4">
                    <h3 class="fw-bold mb-4">Recent Elections</h3>
                    
                    <?php if (!empty($recentElections)): ?>
                        <?php foreach ($recentElections as $election): ?>
                            <div class="event-card">
                                <h6 class="fw-bold mb-2"><?php echo htmlspecialchars($election['title']); ?></h6>
                                <p class="text-muted mb-2">
                                    <i class="fas fa-calendar me-2"></i>
                                    <?php echo date('M j, Y', strtotime($election['start_date'])); ?> - 
                                    <?php echo date('M j, Y', strtotime($election['end_date'])); ?>
                                </p>
                                <div class="progress-modern mb-2">
                                    <div class="progress-bar-modern" style="width: 100%;"></div>
                                </div>
                                <small class="text-success">Completed</small>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="event-card">
                            <h6 class="fw-bold mb-2">No Recent Elections</h6>
                            <p class="text-muted mb-0">Check back soon for upcoming elections and voting opportunities.</p>
                        </div>
                    <?php endif; ?>
                    
                    <div class="community-card mt-4">
                        <h5 class="fw-bold mb-3">Quick Actions</h5>
                        <div class="d-grid gap-2">
                            <?php if (isLoggedIn()): ?>
                                <a href="<?php echo isAdmin() ? 'admin/dashboard.php' : 'user/dashboard.php'; ?>" class="btn btn-primary-gradient">
                                    <i class="fas fa-tachometer-alt me-2"></i>Go to Dashboard
                                </a>
                            <?php else: ?>
                                <a href="register.php" class="btn btn-primary-gradient">
                                    <i class="fas fa-user-plus me-2"></i>Register to Vote
                                </a>
                                <a href="login.php" class="btn btn-secondary-gradient">
                                    <i class="fas fa-sign-in-alt me-2"></i>Login
                                </a>
                            <?php endif; ?>
                            <a href="contact.php" class="btn" style="background: #f8f9fa; color: #333; border: 1px solid #dee2e6;">
                                <i class="fas fa-envelope me-2"></i>Contact Support
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Community Features -->
    <section class="content-section" style="background: white;">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="h3 fw-bold">Community Features</h2>
                <p class="text-muted">Discover what makes our voting community special</p>
            </div>
            <div class="row g-4">
                <div class="col-lg-4">
                    <div class="text-center">
                        <div class="feature-icon mx-auto" style="background: var(--primary-gradient);">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <h5 class="fw-bold mb-3">Secure Voting</h5>
                        <p class="text-muted">Advanced encryption and security measures protect every vote and ensure election integrity.</p>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="text-center">
                        <div class="feature-icon mx-auto" style="background: var(--secondary-gradient);">
                            <i class="fas fa-users"></i>
                        </div>
                        <h5 class="fw-bold mb-3">Community Driven</h5>
                        <p class="text-muted">Built by the community, for the community. Your feedback shapes our platform's future.</p>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="text-center">
                        <div class="feature-icon mx-auto" style="background: var(--accent-gradient);">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <h5 class="fw-bold mb-3">Real-time Results</h5>
                        <p class="text-muted">Watch election results update in real-time with transparent and verifiable counting.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Testimonials -->
    <section class="content-section">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="h3 fw-bold">What Our Community Says</h2>
                <p class="text-muted">Hear from voters who trust iVote for their democratic participation</p>
            </div>
            <div class="row g-4">
                <div class="col-lg-4">
                    <div class="testimonial-card">
                        <div class="testimonial-avatar">
                            <i class="fas fa-user"></i>
                        </div>
                        <p class="mb-3">"iVote made participating in our student elections so much easier. The interface is intuitive and I felt confident my vote was secure."</p>
                        <h6 class="fw-bold">Maria Santos</h6>
                        <small class="text-muted">Computer Science Student</small>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="testimonial-card">
                        <div class="testimonial-avatar">
                            <i class="fas fa-user"></i>
                        </div>
                        <p class="mb-3">"As an election administrator, iVote has streamlined our entire process. The real-time analytics and security features are outstanding."</p>
                        <h6 class="fw-bold">Prof. Juan Dela Cruz</h6>
                        <small class="text-muted">Election Administrator</small>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="testimonial-card">
                        <div class="testimonial-avatar">
                            <i class="fas fa-user"></i>
                        </div>
                        <p class="mb-3">"The transparency and accessibility of iVote has increased voter participation in our organization by 40%. Highly recommended!"</p>
                        <h6 class="fw-bold">Anna Rodriguez</h6>
                        <small class="text-muted">Student Council President</small>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-light py-5">
        <div class="container">
            <div class="row">
                <div class="col-md-4">
                    <h5><i class="fas fa-vote-yea me-2"></i>iVote</h5>
                    <p class="text-muted">Secure, transparent, and efficient digital voting platform for modern democracy.</p>
                    <div class="social-icons mt-3">
                        <a href="#" class="text-light me-3"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="text-light me-3"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="text-light me-3"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="text-light"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </div>
                <div class="col-md-4">
                    <h6>Quick Links</h6>
                    <ul class="list-unstyled">
                        <li><a href="index.php" class="text-muted">Home</a></li>
                        <li><a href="about.php" class="text-muted">About</a></li>
                        <li><a href="services.php" class="text-muted">Services</a></li>
                        <li><a href="contact.php" class="text-muted">Contact</a></li>
                        <li><a href="community.php" class="text-muted">Community</a></li>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h6>Contact Us</h6>
                    <ul class="list-unstyled">
                        <li class="text-muted"><i class="fas fa-map-marker-alt me-2"></i>Cagayan State University - Gonzaga</li>
                        <li class="text-muted"><i class="fas fa-envelope me-2"></i>info@ivote.com</li>
                        <li class="text-muted"><i class="fas fa-phone me-2"></i>+63 (962) 933-8140</li>
                    </ul>
                </div>
            </div>
            <hr class="my-4">
            <div class="row align-items-center">
                <div class="col-md-6 text-center text-md-start">
                    <p class="mb-0 text-muted">&copy; <?php echo date('Y'); ?> iVote. All rights reserved.</p>
                </div>
                <div class="col-md-6 text-center text-md-end">
                    <ul class="list-inline mb-0">
                        <li class="list-inline-item"><a href="#" class="text-muted">Privacy Policy</a></li>
                        <li class="list-inline-item"><a href="#" class="text-muted">Terms of Service</a></li>
                        <li class="list-inline-item"><a href="#" class="text-muted">Sitemap</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>