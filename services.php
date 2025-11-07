<?php
require_once 'config/database.php';
require_once 'includes/session.php';

$pageTitle = 'Services';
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
            --warning-gradient: linear-gradient(135deg, #ffecd2 0%, #fcb69f 100%);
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
        
        .service-card {
            background: white;
            border-radius: 20px;
            padding: 2.5rem;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            border: none;
            height: 100%;
            position: relative;
            overflow: hidden;
        }
        
        .service-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--primary-gradient);
        }
        
        .service-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
        }
        
        .service-icon {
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
        
        .icon-security {
            background: var(--primary-gradient);
        }
        
        .icon-accessibility {
            background: var(--secondary-gradient);
        }
        
        .icon-analytics {
            background: var(--accent-gradient);
        }
        
        .icon-support {
            background: var(--success-gradient);
        }
        
        .icon-integration {
            background: var(--warning-gradient);
            color: #333 !important;
        }
        
        .icon-mobile {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .pricing-section {
            background: white;
            border-radius: 30px;
            padding: 4rem;
            margin: 4rem 0;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
        }
        
        .pricing-card {
            background: white;
            border-radius: 20px;
            padding: 2.5rem;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            border: 2px solid transparent;
            height: 100%;
        }
        
        .pricing-card.featured {
            border-color: #667eea;
            transform: scale(1.05);
        }
        
        .pricing-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
        }
        
        .pricing-card.featured:hover {
            transform: scale(1.05) translateY(-10px);
        }
        
        .price {
            font-size: 3rem;
            font-weight: 700;
            color: #667eea;
        }
        
        .feature-list {
            list-style: none;
            padding: 0;
        }
        
        .feature-list li {
            padding: 0.5rem 0;
            position: relative;
            padding-left: 2rem;
        }
        
        .feature-list li::before {
            content: '\f00c';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            position: absolute;
            left: 0;
            color: #28a745;
        }
        
        .btn-primary-gradient {
            background: var(--primary-gradient);
            border: none;
            color: white;
            padding: 0.75rem 2rem;
            border-radius: 25px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-primary-gradient:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
            color: white;
        }
        
        .process-section {
            background: var(--primary-gradient);
            color: white;
            padding: 4rem 0;
            margin: 4rem 0;
        }
        
        .process-step {
            text-align: center;
            padding: 2rem;
            position: relative;
        }
        
        .process-number {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: white;
            color: #667eea;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            font-weight: 700;
            margin: 0 auto 1rem;
        }
        
        .process-step::after {
            content: '';
            position: absolute;
            top: 30px;
            right: -50%;
            width: 100%;
            height: 2px;
            background: rgba(255, 255, 255, 0.3);
            z-index: 1;
        }
        
        .process-step:last-child::after {
            display: none;
        }
        
        @media (max-width: 768px) {
            .process-step::after {
                display: none;
            }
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
                        <a class="nav-link-modern active" href="services.php">Services</a>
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
                    <h1 class="display-4 fw-bold mb-4">Our Services</h1>
                    <p class="lead mb-4">Comprehensive digital voting solutions designed to meet the diverse needs of organizations, institutions, and communities. From small-scale elections to large democratic processes.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Core Services -->
    <section class="content-section">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="h3 fw-bold">Core Features & Services</h2>
                <p class="text-muted">Everything you need for secure and efficient digital voting</p>
            </div>
            <div class="row g-4">
                <div class="col-lg-4 col-md-6">
                    <div class="service-card">
                        <div class="service-icon icon-security">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <h4 class="fw-bold mb-3">Advanced Security</h4>
                        <p class="text-muted mb-4">Bank-level encryption, multi-factor authentication, and blockchain-inspired verification ensure every vote is protected and tamper-proof.</p>
                        <ul class="feature-list">
                            <li>End-to-end encryption</li>
                            <li>Multi-factor authentication</li>
                            <li>Audit trails</li>
                            <li>Secure vote storage</li>
                        </ul>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="service-card">
                        <div class="service-icon icon-accessibility">
                            <i class="fas fa-universal-access"></i>
                        </div>
                        <h4 class="fw-bold mb-3">Accessibility & Inclusion</h4>
                        <p class="text-muted mb-4">Designed for everyone, including voters with disabilities. Multiple language support and intuitive interfaces ensure no one is left behind.</p>
                        <ul class="feature-list">
                            <li>Screen reader compatible</li>
                            <li>Multiple language support</li>
                            <li>Large text options</li>
                            <li>Voice navigation</li>
                        </ul>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="service-card">
                        <div class="service-icon icon-analytics">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <h4 class="fw-bold mb-3">Real-Time Analytics</h4>
                        <p class="text-muted mb-4">Live vote tracking, instant result compilation, and comprehensive reporting tools provide transparency and insights throughout the process.</p>
                        <ul class="feature-list">
                            <li>Live vote counting</li>
                            <li>Real-time dashboards</li>
                            <li>Detailed reports</li>
                            <li>Export capabilities</li>
                        </ul>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="service-card">
                        <div class="service-icon icon-mobile">
                            <i class="fas fa-mobile-alt"></i>
                        </div>
                        <h4 class="fw-bold mb-3">Mobile Optimization</h4>
                        <p class="text-muted mb-4">Vote securely from any device, anywhere. Our responsive design ensures a seamless experience across all platforms and screen sizes.</p>
                        <ul class="feature-list">
                            <li>Responsive design</li>
                            <li>Cross-platform compatibility</li>
                            <li>Offline capability</li>
                            <li>Touch-friendly interface</li>
                        </ul>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="service-card">
                        <div class="service-icon icon-integration">
                            <i class="fas fa-plug"></i>
                        </div>
                        <h4 class="fw-bold mb-3">Easy Integration</h4>
                        <p class="text-muted mb-4">Seamlessly integrate with existing systems through our robust API. Custom solutions available for specific organizational needs.</p>
                        <ul class="feature-list">
                            <li>RESTful API</li>
                            <li>SSO integration</li>
                            <li>Custom branding</li>
                            <li>Third-party connectors</li>
                        </ul>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="service-card">
                        <div class="service-icon icon-support">
                            <i class="fas fa-headset"></i>
                        </div>
                        <h4 class="fw-bold mb-3">24/7 Support</h4>
                        <p class="text-muted mb-4">Round-the-clock technical support and dedicated account management ensure your elections run smoothly from start to finish.</p>
                        <ul class="feature-list">
                            <li>24/7 technical support</li>
                            <li>Dedicated account manager</li>
                            <li>Training sessions</li>
                            <li>Documentation & guides</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- How It Works -->
    <section class="process-section">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="h3 fw-bold">How It Works</h2>
                <p class="opacity-75">Simple steps to conduct your digital election</p>
            </div>
            <div class="row">
                <div class="col-lg-3 col-md-6">
                    <div class="process-step">
                        <div class="process-number">1</div>
                        <h5 class="fw-bold mb-3">Setup Election</h5>
                        <p class="opacity-75">Configure your election parameters, add candidates, and set voting periods through our intuitive admin panel.</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="process-step">
                        <div class="process-number">2</div>
                        <h5 class="fw-bold mb-3">Invite Voters</h5>
                        <p class="opacity-75">Send secure invitations to eligible voters via email or SMS with unique access credentials.</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="process-step">
                        <div class="process-number">3</div>
                        <h5 class="fw-bold mb-3">Conduct Voting</h5>
                        <p class="opacity-75">Voters cast their ballots securely through our encrypted platform with real-time monitoring.</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="process-step">
                        <div class="process-number">4</div>
                        <h5 class="fw-bold mb-3">View Results</h5>
                        <p class="opacity-75">Access instant results with detailed analytics and generate comprehensive reports for stakeholders.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Pricing Plans -->
    <section class="content-section">
        <div class="container">
            <div class="pricing-section">
                <div class="text-center mb-5">
                    <h2 class="h3 fw-bold">Pricing Plans</h2>
                    <p class="text-muted">Choose the plan that fits your organization's needs</p>
                </div>
                <div class="row g-4">
                    <div class="col-lg-4">
                        <div class="pricing-card">
                            <div class="text-center">
                                <h4 class="fw-bold">Starter</h4>
                                <div class="price mb-3">$99<span class="fs-6 text-muted">/election</span></div>
                                <p class="text-muted">Perfect for small organizations and clubs</p>
                            </div>
                            <ul class="feature-list mb-4">
                                <li>Up to 100 voters</li>
                                <li>Basic security features</li>
                                <li>Email support</li>
                                <li>Standard reporting</li>
                                <li>Mobile responsive</li>
                            </ul>
                            <div class="text-center">
                                <a href="contact.php" class="btn btn-primary-gradient">Get Started</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="pricing-card featured">
                            <div class="text-center">
                                <div class="badge bg-primary mb-2">Most Popular</div>
                                <h4 class="fw-bold">Professional</h4>
                                <div class="price mb-3">$299<span class="fs-6 text-muted">/election</span></div>
                                <p class="text-muted">Ideal for medium-sized organizations</p>
                            </div>
                            <ul class="feature-list mb-4">
                                <li>Up to 1,000 voters</li>
                                <li>Advanced security</li>
                                <li>Priority support</li>
                                <li>Advanced analytics</li>
                                <li>Custom branding</li>
                                <li>API access</li>
                            </ul>
                            <div class="text-center">
                                <a href="contact.php" class="btn btn-primary-gradient">Get Started</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="pricing-card">
                            <div class="text-center">
                                <h4 class="fw-bold">Enterprise</h4>
                                <div class="price mb-3">Custom<span class="fs-6 text-muted">/pricing</span></div>
                                <p class="text-muted">For large organizations and institutions</p>
                            </div>
                            <ul class="feature-list mb-4">
                                <li>Unlimited voters</li>
                                <li>Enterprise security</li>
                                <li>24/7 dedicated support</li>
                                <li>Custom integrations</li>
                                <li>White-label solution</li>
                                <li>On-premise deployment</li>
                            </ul>
                            <div class="text-center">
                                <a href="contact.php" class="btn btn-primary-gradient">Contact Sales</a>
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