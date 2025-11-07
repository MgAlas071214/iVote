</main>
    
    <footer class="bg-light text-dark py-4 mt-5">
        <div class="container">
            <div class="row">
                                <div class="col-md-4">
                    <h5><i class="fas fa-vote-yea me-2"></i>Online Voting System</h5>
                    <p class="text-muted">Secure, transparent, and efficient digital voting platform for modern democracy.</p>
                    <div class="social-icons mt-3">
                        <a href="#" class="text-dark me-3"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="text-dark me-3"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="text-dark me-3"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="text-dark"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </div>
                <div class="col-md-4">
                    <h6>Quick Links</h6>
                    <ul class="list-unstyled">
                        <li><a href="<?php echo isset($isAdmin) ? '../index.php' : 'index.php'; ?>" class="text-muted">Home</a></li>
                        <li><a href="<?php echo isset($isAdmin) ? '../login.php' : 'login.php'; ?>" class="text-muted">Login</a></li>
                        <li><a href="<?php echo isset($isAdmin) ? '../register.php' : 'register.php'; ?>" class="text-muted">Register</a></li>
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <li><a href="<?php echo isset($isAdmin) ? 'dashboard.php' : 'user/dashboard.php'; ?>" class="text-muted">Dashboard</a></li>
                            <li><a href="<?php echo isset($isAdmin) ? 'profile.php' : 'profile.php'; ?>" class="text-muted">Profile</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h6>Contact Us</h6>
                    <ul class="list-unstyled">
                        <li class="text-muted"><i class="fas fa-map-marker-alt me-2"></i>Cagayan State University - Gonzaga</li>
                        <li class="text-muted"><i class="fas fa-envelope me-2"></i>info@onlinevotingsystem.com</li>
                        <li class="text-muted"><i class="fas fa-phone me-2"></i>+63 (962) 933-8140</li>
                    </ul>
                
            </div>
                        <hr class="my-4">
            <div class="row align-items-center">
                <div class="col-md-6 text-center text-md-start">
                    <p class="mb-0 text-muted">&copy; <?php echo date('Y'); ?> Online Voting System. All rights reserved.</p>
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

    <!-- Back to Top Button -->
    <button id="backToTopBtn" class="btn btn-primary rounded-circle shadow"><i class="fas fa-arrow-up"></i></button>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JavaScript -->
    <script src="<?php echo (isset($isAdmin) || isset($isUser)) ? '../assets/js/script.js' : 'assets/js/script.js'; ?>"></script>
    
    <!-- Font Awesome for icons -->
    <!-- FontAwesome already loaded in header.php -->

    <!-- Form validation script -->
    <script>
    // Bootstrap form validation
    (function() {
        'use strict';
        window.addEventListener('load', function() {
            var forms = document.getElementsByClassName('needs-validation');
            var validation = Array.prototype.filter.call(forms, function(form) {
                form.addEventListener('submit', function(event) {
                    if (form.checkValidity() === false) {
                        event.preventDefault();
                        event.stopPropagation();
                    }
                    form.classList.add('was-validated');
                }, false);
            });
        }, false);
    })();
    
    // Auto-hide alerts after 5 seconds
    document.addEventListener('DOMContentLoaded', function() {
        var alerts = document.querySelectorAll('.alert');
        alerts.forEach(function(alert) {
            setTimeout(function() {
                if (alert.parentNode) {
                    alert.style.transition = 'opacity 0.5s';
                    alert.style.opacity = '0';
                    setTimeout(function() {
                        if (alert.parentNode) {
                            alert.parentNode.removeChild(alert);
                        }
                    }, 500);
                }
            }, 5000);
        });

        // Back to Top Button functionality
        var backToTopBtn = document.getElementById('backToTopBtn');
        window.addEventListener('scroll', function() {
            if (window.pageYOffset > 100) { // Show button after scrolling down 100px
                backToTopBtn.style.display = 'block';
            } else {
                backToTopBtn.style.display = 'none';
            }
        });

        backToTopBtn.addEventListener('click', function() {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    });
    
    // Confirm delete actions with SweetAlert2
    function confirmDelete(message) {
        return Swal.fire({
            title: 'Are you sure?',
            text: message || 'Are you sure you want to delete this item? This action cannot be undone.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete it!',
            cancelButtonText: 'Cancel'
        });
    }
    
    // Show loading spinner
    function showLoading() {
        const loading = document.createElement('div');
        loading.className = 'loading';
        loading.innerHTML = '<div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div>';
        document.body.appendChild(loading);
    }
    
    // Hide loading spinner
    function hideLoading() {
        const loading = document.querySelector('.loading');
        if (loading) {
            loading.remove();
        }
    }
    </script>
    <style>
        #backToTopBtn {
            display: none; /* Hidden by default */
            position: fixed; /* Fixed/sticky position */
            bottom: 20px; /* Place the button at the bottom of the page */
            right: 20px; /* Place the button 20px from the right */
            z-index: 99; /* Make sure it does not overlap */
            border: none; /* Remove borders */
            outline: none; /* Remove outline */
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); /* Gradient background */
            color: #fff; /* Text color */
            cursor: pointer; /* Add a mouse pointer on hover */
            padding: 12px; /* Default padding */
            border-radius: 50%; /* Rounded corners */
            font-size: 16px; /* Default font size */
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
            transition: all 0.3s ease;
            width: 48px;
            height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        #backToTopBtn:hover {
            background: linear-gradient(135deg, #5a6fd8 0%, #6a4198 100%);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
        }
        
        /* Mobile responsive styles */
        @media (max-width: 576px) {
            #backToTopBtn {
                width: 40px;
                height: 40px;
                padding: 8px;
                font-size: 14px;
                bottom: 15px;
                right: 15px;
                box-shadow: 0 2px 10px rgba(102, 126, 234, 0.3);
            }
            
            #backToTopBtn:hover {
                transform: translateY(-1px);
                box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
            }
        }
        
        /* Tablet styles */
        @media (min-width: 577px) and (max-width: 768px) {
            #backToTopBtn {
                width: 44px;
                height: 44px;
                padding: 10px;
                font-size: 15px;
                bottom: 18px;
                right: 18px;
            }
        }
        
        /* Large desktop styles */
        @media (min-width: 1200px) {
            #backToTopBtn {
                width: 52px;
                height: 52px;
                padding: 14px;
                font-size: 18px;
                bottom: 25px;
                right: 25px;
            }
        }
        
        /* Touch-friendly improvements for mobile devices */
        @media (hover: none) and (pointer: coarse) {
            #backToTopBtn {
                width: 44px;
                height: 44px;
                padding: 10px;
                font-size: 16px;
            }
        }

        .social-icons a {
            font-size: 1.5rem;
            transition: color 0.3s ease;
        }

        .social-icons a:hover {
            color: #007bff !important; /* Bootstrap primary blue */
        }
    </style>
    
    <!-- Bootstrap JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- Custom JavaScript -->
    <script src="<?php echo isset($isAdmin) ? '../assets/js/script.js' : (isset($isUser) ? '../assets/js/script.js' : 'assets/js/script.js'); ?>"></script>
</body>
</html>
