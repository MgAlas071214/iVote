<?php
require_once 'config/database.php';
require_once 'includes/session.php';

$pageTitle = 'Contact Us';
$message = '';
$messageType = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $messageText = trim($_POST['message'] ?? '');
    
    if (empty($name) || empty($email) || empty($subject) || empty($messageText)) {
        $message = 'Please fill in all required fields.';
        $messageType = 'danger';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Please enter a valid email address.';
        $messageType = 'danger';
    } else {
        try {
            $pdo = getDBConnection();
            
            // Create contacts table if it doesn't exist
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS contacts (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    name VARCHAR(255) NOT NULL,
                    email VARCHAR(255) NOT NULL,
                    subject VARCHAR(255) NOT NULL,
                    message TEXT NOT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                )
            ");
            
            $stmt = $pdo->prepare("INSERT INTO contacts (name, email, subject, message) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $email, $subject, $messageText]);
            
            $message = 'Thank you for your message! We will get back to you soon.';
            $messageType = 'success';
            
            // Clear form data
            $name = $email = $subject = $messageText = '';
        } catch (Exception $e) {
            $message = 'Sorry, there was an error sending your message. Please try again.';
            $messageType = 'danger';
        }
    }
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
        
        .contact-card {
            background: white;
            border-radius: 20px;
            padding: 2.5rem;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            border: none;
            height: 100%;
        }
        
        .contact-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
        }
        
        .contact-icon {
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
        
        .icon-location {
            background: var(--primary-gradient);
        }
        
        .icon-email {
            background: var(--secondary-gradient);
        }
        
        .icon-phone {
            background: var(--accent-gradient);
        }
        
        .form-section {
            background: white;
            border-radius: 30px;
            padding: 4rem;
            margin: 4rem 0;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
        }
        
        .form-control {
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 0.75rem 1rem;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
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
        
        .map-section {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            margin: 2rem 0;
        }
        
        .map-placeholder {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 15px;
            height: 300px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #6c757d;
            font-size: 1.2rem;
        }
        
        .social-links {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }
        
        .social-link {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .social-link:hover {
            transform: translateY(-3px);
            color: white;
        }
        
        .social-facebook {
            background: #3b5998;
        }
        
        .social-twitter {
            background: #1da1f2;
        }
        
        .social-instagram {
            background: linear-gradient(45deg, #f09433 0%, #e6683c 25%, #dc2743 50%, #cc2366 75%, #bc1888 100%);
        }
        
        .social-linkedin {
            background: #0077b5;
        }
        
        .office-hours {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 20px;
            padding: 2rem;
            margin-top: 2rem;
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
                        <a class="nav-link-modern active" href="contact.php">Contact</a>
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
                    <h1 class="display-4 fw-bold mb-4">Contact Us</h1>
                    <p class="lead mb-4">Get in touch with our team for support, inquiries, or to learn more about our digital voting solutions. We're here to help you every step of the way.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Contact Information -->
    <section class="content-section">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4">
                    <div class="contact-card text-center">
                        <div class="contact-icon icon-location mx-auto">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <h4 class="fw-bold mb-3">Visit Us</h4>
                        <p class="text-muted">Cagayan State University - Gonzaga<br>
                        Gonzaga, Cagayan<br>
                        Philippines 3515</p>
                        <div class="office-hours">
                            <h6 class="fw-bold mb-2">Office Hours</h6>
                            <p class="mb-1">Monday - Friday: 8:00 AM - 5:00 PM</p>
                            <p class="mb-0">Saturday: 9:00 AM - 1:00 PM</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="contact-card text-center">
                        <div class="contact-icon icon-email mx-auto">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <h4 class="fw-bold mb-3">Email Us</h4>
                        <p class="text-muted mb-3">Send us an email and we'll respond within 24 hours</p>
                        <p><strong>General Inquiries:</strong><br>
                        <a href="mailto:info@ivote.com" class="text-decoration-none">info@ivote.com</a></p>
                        <p><strong>Technical Support:</strong><br>
                        <a href="mailto:support@ivote.com" class="text-decoration-none">support@ivote.com</a></p>
                        <p><strong>Sales:</strong><br>
                        <a href="mailto:sales@ivote.com" class="text-decoration-none">sales@ivote.com</a></p>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="contact-card text-center">
                        <div class="contact-icon icon-phone mx-auto">
                            <i class="fas fa-phone"></i>
                        </div>
                        <h4 class="fw-bold mb-3">Call Us</h4>
                        <p class="text-muted mb-3">Speak directly with our support team</p>
                        <p><strong>Main Office:</strong><br>
                        <a href="tel:+639629338140" class="text-decoration-none">+63 (962) 933-8140</a></p>
                        <p><strong>24/7 Support:</strong><br>
                        <a href="tel:+639629338141" class="text-decoration-none">+63 (962) 933-8141</a></p>
                        <div class="social-links justify-content-center">
                            <a href="#" class="social-link social-facebook">
                                <i class="fab fa-facebook-f"></i>
                            </a>
                            <a href="#" class="social-link social-twitter">
                                <i class="fab fa-twitter"></i>
                            </a>
                            <a href="#" class="social-link social-instagram">
                                <i class="fab fa-instagram"></i>
                            </a>
                            <a href="#" class="social-link social-linkedin">
                                <i class="fab fa-linkedin-in"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Contact Form -->
    <section class="content-section">
        <div class="container">
            <div class="form-section">
                <div class="row">
                    <div class="col-lg-8 mx-auto">
                        <div class="text-center mb-5">
                            <h2 class="h3 fw-bold">Send Us a Message</h2>
                            <p class="text-muted">Have a question or need assistance? Fill out the form below and we'll get back to you as soon as possible.</p>
                        </div>
                        
                        <?php if ($message): ?>
                            <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
                                <?php echo htmlspecialchars($message); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" action="">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="name" class="form-label">Full Name *</label>
                                    <input type="text" class="form-control" id="name" name="name" value="<?php echo htmlspecialchars($name ?? ''); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="email" class="form-label">Email Address *</label>
                                    <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($email ?? ''); ?>" required>
                                </div>
                                <div class="col-12">
                                    <label for="subject" class="form-label">Subject *</label>
                                    <select class="form-control" id="subject" name="subject" required>
                                        <option value="">Select a subject</option>
                                        <option value="General Inquiry" <?php echo (isset($subject) && $subject === 'General Inquiry') ? 'selected' : ''; ?>>General Inquiry</option>
                                        <option value="Technical Support" <?php echo (isset($subject) && $subject === 'Technical Support') ? 'selected' : ''; ?>>Technical Support</option>
                                        <option value="Sales Question" <?php echo (isset($subject) && $subject === 'Sales Question') ? 'selected' : ''; ?>>Sales Question</option>
                                        <option value="Partnership" <?php echo (isset($subject) && $subject === 'Partnership') ? 'selected' : ''; ?>>Partnership</option>
                                        <option value="Bug Report" <?php echo (isset($subject) && $subject === 'Bug Report') ? 'selected' : ''; ?>>Bug Report</option>
                                        <option value="Feature Request" <?php echo (isset($subject) && $subject === 'Feature Request') ? 'selected' : ''; ?>>Feature Request</option>
                                        <option value="Other" <?php echo (isset($subject) && $subject === 'Other') ? 'selected' : ''; ?>>Other</option>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label for="message" class="form-label">Message *</label>
                                    <textarea class="form-control" id="message" name="message" rows="6" placeholder="Please provide details about your inquiry..." required><?php echo htmlspecialchars($messageText ?? ''); ?></textarea>
                                </div>
                                <div class="col-12 text-center">
                                    <button type="submit" class="btn btn-primary-gradient">
                                        <i class="fas fa-paper-plane me-2"></i>Send Message
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Map Section -->
    <section class="content-section">
        <div class="container">
            <div class="map-section">
                <h3 class="fw-bold mb-4 text-center">Find Us</h3>
                <div class="map-placeholder">
                    <div class="text-center">
                        <i class="fas fa-map-marked-alt fa-3x mb-3"></i>
                        <p>Interactive map would be displayed here<br>
                        <small class="text-muted">Cagayan State University - Gonzaga Campus</small></p>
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