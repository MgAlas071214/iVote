<?php
require_once 'config/database.php';
require_once 'includes/session.php';

$pageTitle = 'About Us';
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
        
        .feature-card {
            background: white;
            border-radius: 20px;
            padding: 2.5rem;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            border: none;
            height: 100%;
        }
        
        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
        }
        
        .feature-icon {
            width: 80px;
            height: 80px;
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            color: white;
            margin-bottom: 1.5rem;
        }
        
        .icon-mission {
            background: var(--primary-gradient);
        }
        
        .icon-vision {
            background: var(--secondary-gradient);
        }
        
        .icon-values {
            background: var(--accent-gradient);
        }
        
        .stats-section {
            background: var(--primary-gradient);
            color: white;
            padding: 4rem 0;
            margin: 4rem 0;
        }
        
        .stat-item {
            text-align: center;
            padding: 2rem;
        }
        
        .stat-number {
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            font-size: 1.1rem;
            opacity: 0.9;
        }
        
        .team-section {
            background: white;
            border-radius: 30px;
            padding: 4rem;
            margin: 4rem 0;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
        }
        
        .timeline-item {
            position: relative;
            padding-left: 3rem;
            margin-bottom: 2rem;
        }
        
        .timeline-item::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: var(--primary-gradient);
        }
        
        .timeline-item::after {
            content: '';
            position: absolute;
            left: 9px;
            top: 20px;
            width: 2px;
            height: calc(100% + 1rem);
            background: linear-gradient(to bottom, #667eea, transparent);
        }
        
        .timeline-item:last-child::after {
            display: none;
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
                        <a class="nav-link-modern active" href="about.php">About</a>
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
                    <h1 class="display-4 fw-bold mb-4">About iVote</h1>
                    <p class="lead mb-4">Empowering democracy through secure, transparent, and accessible digital voting solutions. We're committed to revolutionizing the way elections are conducted in the digital age.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Mission, Vision, Values -->
    <section class="content-section">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4">
                    <div class="feature-card">
                        <div class="feature-icon icon-mission">
                            <i class="fas fa-bullseye"></i>
                        </div>
                        <h3 class="h4 fw-bold mb-3">Our Mission</h3>
                        <p class="text-muted">To democratize access to secure and transparent voting systems, ensuring every voice is heard and every vote counts. We strive to eliminate barriers to participation and enhance electoral integrity through cutting-edge technology.</p>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="feature-card">
                        <div class="feature-icon icon-vision">
                            <i class="fas fa-eye"></i>
                        </div>
                        <h3 class="h4 fw-bold mb-3">Our Vision</h3>
                        <p class="text-muted">A world where democratic participation is seamless, secure, and accessible to all. We envision a future where technology bridges the gap between citizens and their democratic rights, fostering greater civic engagement.</p>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="feature-card">
                        <div class="feature-icon icon-values">
                            <i class="fas fa-heart"></i>
                        </div>
                        <h3 class="h4 fw-bold mb-3">Our Values</h3>
                        <p class="text-muted">Transparency, security, accessibility, and innovation guide everything we do. We believe in building trust through open processes, protecting voter privacy, and continuously improving our platform to serve democracy better.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Statistics -->
    <section class="stats-section">
        <div class="container">
            <div class="row">
                <div class="col-lg-3 col-md-6">
                    <div class="stat-item">
                        <div class="stat-number">50K+</div>
                        <div class="stat-label">Votes Processed</div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="stat-item">
                        <div class="stat-number">200+</div>
                        <div class="stat-label">Elections Conducted</div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="stat-item">
                        <div class="stat-number">99.9%</div>
                        <div class="stat-label">Uptime Reliability</div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="stat-item">
                        <div class="stat-number">24/7</div>
                        <div class="stat-label">Support Available</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Our Story -->
    <section class="content-section">
        <div class="container">
            <div class="team-section">
                <div class="row">
                    <div class="col-lg-6">
                        <h2 class="h3 fw-bold mb-4">Our Story</h2>
                        <p class="text-muted mb-4">Founded with the vision of modernizing democratic processes, iVote emerged from the need for secure, accessible, and transparent voting solutions. Our journey began when we recognized the challenges faced by traditional voting systems and the potential of technology to address them.</p>
                        
                        <div class="timeline-item">
                            <h5 class="fw-bold">2020 - Foundation</h5>
                            <p class="text-muted">iVote was founded by a team of cybersecurity experts and democracy advocates.</p>
                        </div>
                        
                        <div class="timeline-item">
                            <h5 class="fw-bold">2021 - First Deployment</h5>
                            <p class="text-muted">Successfully conducted our first digital election for a local organization.</p>
                        </div>
                        
                        <div class="timeline-item">
                            <h5 class="fw-bold">2022 - Platform Enhancement</h5>
                            <p class="text-muted">Introduced advanced security features and accessibility improvements.</p>
                        </div>
                        
                        <div class="timeline-item">
                            <h5 class="fw-bold">2023 - Scale & Growth</h5>
                            <p class="text-muted">Expanded to serve educational institutions and corporate organizations.</p>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <h2 class="h3 fw-bold mb-4">Why Choose iVote?</h2>
                        <div class="row g-3">
                            <div class="col-12">
                                <div class="d-flex align-items-start">
                                    <div class="feature-icon icon-mission me-3" style="width: 50px; height: 50px; font-size: 1.2rem;">
                                        <i class="fas fa-shield-alt"></i>
                                    </div>
                                    <div>
                                        <h6 class="fw-bold">Bank-Level Security</h6>
                                        <p class="text-muted small">End-to-end encryption and multi-factor authentication protect every vote.</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="d-flex align-items-start">
                                    <div class="feature-icon icon-vision me-3" style="width: 50px; height: 50px; font-size: 1.2rem;">
                                        <i class="fas fa-universal-access"></i>
                                    </div>
                                    <div>
                                        <h6 class="fw-bold">Accessibility First</h6>
                                        <p class="text-muted small">Designed to be usable by everyone, including voters with disabilities.</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="d-flex align-items-start">
                                    <div class="feature-icon icon-values me-3" style="width: 50px; height: 50px; font-size: 1.2rem;">
                                        <i class="fas fa-chart-line"></i>
                                    </div>
                                    <div>
                                        <h6 class="fw-bold">Real-Time Results</h6>
                                        <p class="text-muted small">Instant vote tallying and transparent result reporting.</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="d-flex align-items-start">
                                    <div class="feature-icon icon-mission me-3" style="width: 50px; height: 50px; font-size: 1.2rem;">
                                        <i class="fas fa-mobile-alt"></i>
                                    </div>
                                    <div>
                                        <h6 class="fw-bold">Mobile Optimized</h6>
                                        <p class="text-muted small">Vote securely from any device, anywhere, anytime.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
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