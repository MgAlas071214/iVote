// ===== PRESENTATION WEBSITE JAVASCRIPT =====
// Modern Interactive Presentation for OVS Project
// Integrates: AOS, Locomotive Scroll, GSAP + ScrollTrigger, GLightbox

document.addEventListener('DOMContentLoaded', function() {
    
    // ===== LOADING SCREEN =====
    const loadingScreen = document.getElementById('loading-screen');
    
    // Hide loading screen after page loads
    window.addEventListener('load', function() {
        setTimeout(() => {
            loadingScreen.classList.add('hidden');
            setTimeout(() => {
                loadingScreen.style.display = 'none';
            }, 500);
        }, 1500);
    });

    // ===== NAVIGATION =====
    const navbar = document.querySelector('.navbar');
    const hamburger = document.querySelector('.hamburger');
    const navMenu = document.querySelector('.nav-menu');
    const navLinks = document.querySelectorAll('.nav-link');

    // Navbar scroll effect
    window.addEventListener('scroll', function() {
        if (window.scrollY > 50) {
            navbar.classList.add('scrolled');
        } else {
            navbar.classList.remove('scrolled');
        }
    });

    // Mobile menu toggle
    hamburger.addEventListener('click', function() {
        hamburger.classList.toggle('active');
        navMenu.classList.toggle('active');
        document.body.style.overflow = navMenu.classList.contains('active') ? 'hidden' : '';
    });

    // Close mobile menu when clicking on links
    navLinks.forEach(link => {
        link.addEventListener('click', function() {
            hamburger.classList.remove('active');
            navMenu.classList.remove('active');
            document.body.style.overflow = '';
        });
    });

    // Active navigation link highlighting
    function updateActiveNavLink() {
        const sections = document.querySelectorAll('section[id]');
        const scrollPos = window.scrollY + 100;

        sections.forEach(section => {
            const sectionTop = section.offsetTop;
            const sectionHeight = section.offsetHeight;
            const sectionId = section.getAttribute('id');
            const navLink = document.querySelector(`.nav-link[href="#${sectionId}"]`);

            if (scrollPos >= sectionTop && scrollPos < sectionTop + sectionHeight) {
                navLinks.forEach(link => link.classList.remove('active'));
                if (navLink) navLink.classList.add('active');
            }
        });
    }

    window.addEventListener('scroll', updateActiveNavLink);

    // ===== LOCOMOTIVE SCROLL INITIALIZATION =====
    let locoScroll;
    
    // ===== FIX PLACEHOLDER IMAGES =====
    function fixPlaceholderImages() {
        // Find all images with via.placeholder.com URLs
        const placeholderImages = document.querySelectorAll('img[src*="via.placeholder.com"]');
        
        placeholderImages.forEach(img => {
            const src = img.src;
            const urlParams = new URL(src);
            const pathParts = urlParams.pathname.split('/');
            const dimensions = pathParts[1]; // e.g., "600x400"
            const colors = pathParts[2]; // e.g., "667eea"
            const text = urlParams.searchParams.get('text') || 'Placeholder';
            
            // Extract width and height
            const [width, height] = dimensions.split('x').map(Number);
            
            // Create SVG placeholder
            const svgContent = `
                <svg width="${width}" height="${height}" xmlns="http://www.w3.org/2000/svg">
                    <rect width="100%" height="100%" fill="#${colors}"/>
                    <text x="50%" y="50%" font-family="Arial, sans-serif" font-size="16" 
                          fill="white" text-anchor="middle" dominant-baseline="middle">
                        ${text.replace(/\+/g, ' ')}
                    </text>
                </svg>
            `;
            
            // Convert SVG to data URL
            const svgDataUrl = 'data:image/svg+xml;base64,' + btoa(svgContent);
            img.src = svgDataUrl;
        });
        
        // Also fix anchor links that point to placeholder images
        const placeholderLinks = document.querySelectorAll('a[href*="via.placeholder.com"]');
        placeholderLinks.forEach(link => {
            link.href = '#'; // Disable the link
            link.onclick = (e) => e.preventDefault();
        });
    }
    
    function initLocomotiveScroll() {
        const scrollContainer = document.querySelector('[data-scroll-container]');
        if (!scrollContainer) {
            console.warn('Scroll container not found');
            return;
        }

        locoScroll = new LocomotiveScroll({
            el: scrollContainer,
            smooth: true,
            multiplier: 1,
            class: 'is-revealed',
            scrollbarContainer: false,
            scrollFromAnywhere: false,
            touchMultiplier: 2,
            firefoxMultiplier: 50,
            tablet: {
                smooth: true,
                direction: 'vertical',
                horizontalGesture: false,
                gestureDirection: 'vertical'
            },
            smartphone: {
                smooth: true,
                direction: 'vertical'
            }
        });

        // Wait for Locomotive Scroll to be fully initialized
        setTimeout(() => {
            if (locoScroll && locoScroll.scroll && locoScroll.scroll.instance) {
                // Update ScrollTrigger when Locomotive Scroll updates
                locoScroll.on('scroll', ScrollTrigger.update);

                // Tell ScrollTrigger to use these proxy methods for the smooth scrolling element
                ScrollTrigger.scrollerProxy('[data-scroll-container]', {
                    scrollTop(value) {
                        if (arguments.length) {
                            return locoScroll.scrollTo(value, 0, 0);
                        }
                        return locoScroll.scroll && locoScroll.scroll.instance && locoScroll.scroll.instance.scroll 
                            ? locoScroll.scroll.instance.scroll.y 
                            : 0;
                    },
                    getBoundingClientRect() {
                        return {top: 0, left: 0, width: window.innerWidth, height: window.innerHeight};
                    },
                    pinType: scrollContainer.style.transform ? 'transform' : 'fixed'
                });

                // Refresh ScrollTrigger and update LocomotiveScroll
                ScrollTrigger.addEventListener('refresh', () => {
                    if (locoScroll && locoScroll.update) {
                        locoScroll.update();
                    }
                });
                ScrollTrigger.refresh();
            }
        }, 100);
    }

    // ===== GSAP ANIMATIONS =====
    gsap.registerPlugin(ScrollTrigger);

    // Hero section animations
    function initHeroAnimations() {
        const tl = gsap.timeline();
        
        tl.from('.hero-title .title-line', {
            duration: 1,
            y: 100,
            opacity: 0,
            stagger: 0.2,
            ease: 'power3.out'
        })
        .from('.hero-subtitle', {
            duration: 0.8,
            y: 50,
            opacity: 0,
            ease: 'power2.out'
        }, '-=0.5')
        .from('.hero-stats .stat-item', {
            duration: 0.6,
            y: 30,
            opacity: 0,
            stagger: 0.1,
            ease: 'back.out(1.7)'
        }, '-=0.3')
        .from('.hero-buttons .btn', {
            duration: 0.5,
            scale: 0.8,
            opacity: 0,
            stagger: 0.1,
            ease: 'back.out(1.7)'
        }, '-=0.2')
        .from('.hero-device', {
            duration: 1.2,
            x: 100,
            opacity: 0,
            rotation: 10,
            ease: 'power3.out'
        }, '-=0.8');
    }

    // Parallax effects
    function initParallaxEffects() {
        // Hero background parallax
        gsap.to('.hero-particles', {
            yPercent: -50,
            ease: 'none',
            scrollTrigger: {
                trigger: '.hero-section',
                start: 'top bottom',
                end: 'bottom top',
                scrub: true,
                scroller: '[data-scroll-container]'
            }
        });

        // Floating cards animation
        gsap.to('.floating-card', {
            y: -30,
            rotation: 5,
            ease: 'none',
            scrollTrigger: {
                trigger: '.about-visual',
                start: 'top bottom',
                end: 'bottom top',
                scrub: 1,
                scroller: '[data-scroll-container]'
            }
        });
    }

    // Section reveal animations
    function initSectionAnimations() {
        // Feature cards animation
        const featureCards = document.querySelectorAll('.feature-card');
        if (featureCards.length > 0) {
            gsap.from('.feature-card', {
                duration: 0.8,
                y: 60,
                opacity: 0,
                stagger: 0.2,
                ease: 'power2.out',
                scrollTrigger: {
                    trigger: '.features-grid',
                    start: 'top 80%',
                    scroller: '[data-scroll-container]'
                }
            });
        }

        // Tech items animation
        const techItems = document.querySelectorAll('.tech-item');
        if (techItems.length > 0) {
            gsap.from('.tech-item', {
                duration: 0.6,
                scale: 0.8,
                opacity: 0,
                stagger: 0.1,
                ease: 'back.out(1.7)',
                scrollTrigger: {
                    trigger: '.tech-items',
                    start: 'top 80%',
                    scroller: '[data-scroll-container]'
                }
            });
        }

        // Gallery items animation
        const galleryItems = document.querySelectorAll('.gallery-item');
        if (galleryItems.length > 0) {
            gsap.from('.gallery-item', {
                duration: 0.8,
                y: 50,
                opacity: 0,
                stagger: 0.15,
                ease: 'power2.out',
                scrollTrigger: {
                    trigger: '.gallery-grid',
                    start: 'top 80%',
                    scroller: '[data-scroll-container]'
                }
            });
        }

        // Team members animation
        const teamCards = document.querySelectorAll('.team-card');
        if (teamCards.length > 0) {
            gsap.from('.team-card', {
                duration: 0.8,
                y: 60,
                opacity: 0,
                stagger: 0.2,
                ease: 'power2.out',
                scrollTrigger: {
                    trigger: '.team-grid',
                    start: 'top 80%',
                    scroller: '[data-scroll-container]'
                }
            });
        }
    }

    // Counter animation
    function initCounterAnimation() {
        const counters = document.querySelectorAll('.stat-number');
        const observerOptions = {
            threshold: 0.5,
            rootMargin: '0px 0px -100px 0px'
        };
        
        const counterObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const counter = entry.target;
                    const target = parseInt(counter.getAttribute('data-count') || counter.textContent);
                    const duration = 2000; // 2 seconds
                    const increment = target / (duration / 16); // 60fps
                    let current = 0;
                    
                    const updateCounter = () => {
                        current += increment;
                        if (current < target) {
                            counter.textContent = Math.floor(current);
                            requestAnimationFrame(updateCounter);
                        } else {
                            counter.textContent = target;
                        }
                    };
                    
                    updateCounter();
                    counterObserver.unobserve(counter);
                }
            });
        }, observerOptions);
        
        counters.forEach(counter => {
            counterObserver.observe(counter);
        });
    }

    // ===== AOS INITIALIZATION =====
    function initAOS() {
        AOS.init({
            duration: 800,
            easing: 'ease-out-cubic',
            once: true,
            offset: 100,
            delay: 0,
            anchorPlacement: 'top-bottom'
        });
    }

    // ===== GLIGHTBOX INITIALIZATION =====
    function initGLightbox() {
        const lightbox = GLightbox({
            touchNavigation: true,
            loop: true,
            autoplayVideos: true,
            plyr: {
                config: {
                    ratio: '16:9',
                    muted: false,
                    hideControls: true,
                    youtube: {
                        noCookie: true,
                        rel: 0,
                        showinfo: 0,
                        iv_load_policy: 3
                    },
                    vimeo: {
                        byline: false,
                        portrait: false,
                        title: false,
                        speed: true,
                        transparent: false
                    }
                }
            }
        });
    }

    // ===== GALLERY FILTER =====
    function initGalleryFilter() {
        const filterButtons = document.querySelectorAll('.filter-btn');
        const galleryItems = document.querySelectorAll('.gallery-item');

        filterButtons.forEach(button => {
            button.addEventListener('click', function() {
                const filter = this.getAttribute('data-filter');
                
                // Update active button
                filterButtons.forEach(btn => btn.classList.remove('active'));
                this.classList.add('active');
                
                // Animate items out first
                galleryItems.forEach(item => {
                    item.style.transform = 'scale(0.8)';
                    item.style.opacity = '0';
                });
                
                // Filter and animate items back in
                setTimeout(() => {
                    galleryItems.forEach(item => {
                        if (filter === 'all' || item.classList.contains(filter)) {
                            item.style.display = 'block';
                            setTimeout(() => {
                                item.style.transform = 'scale(1)';
                                item.style.opacity = '1';
                            }, 50);
                        } else {
                            item.style.display = 'none';
                        }
                    });
                }, 300);
            });
        });
    }

    // ===== SMOOTH SCROLL FOR ANCHOR LINKS =====
    function initSmoothScrollLinks() {
        const anchorLinks = document.querySelectorAll('a[href^="#"]');
        
        anchorLinks.forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const targetId = this.getAttribute('href').substring(1);
                const targetElement = document.getElementById(targetId);
                
                if (targetElement) {
                    // Close mobile menu if open
                    const hamburger = document.querySelector('.hamburger');
                    const navMenu = document.querySelector('.nav-menu');
                    if (hamburger && navMenu) {
                        hamburger.classList.remove('active');
                        navMenu.classList.remove('active');
                        document.body.style.overflow = '';
                    }
                    
                    // Use Locomotive Scroll if available, otherwise use native smooth scroll
                    if (locoScroll) {
                        locoScroll.scrollTo(targetElement, {
                            offset: -70,
                            duration: 1000,
                            easing: [0.25, 0.0, 0.35, 1.0]
                        });
                    } else {
                        // Fallback to native smooth scroll
                        const targetPosition = targetElement.offsetTop - 70;
                        window.scrollTo({
                            top: targetPosition,
                            behavior: 'smooth'
                        });
                    }
                }
            });
        });
    }

    // ===== BACK TO TOP BUTTON =====
    function initBackToTop() {
        const backToTopBtn = document.querySelector('.back-to-top');
        
        if (backToTopBtn) {
            window.addEventListener('scroll', function() {
                if (window.scrollY > 300) {
                    backToTopBtn.classList.add('visible');
                } else {
                    backToTopBtn.classList.remove('visible');
                }
            });
            
            backToTopBtn.addEventListener('click', function() {
                if (locoScroll) {
                    locoScroll.scrollTo('top', {
                        duration: 1000,
                        easing: [0.25, 0.0, 0.35, 1.0]
                    });
                } else {
                    window.scrollTo({
                        top: 0,
                        behavior: 'smooth'
                    });
                }
            });
        }
    }

    // ===== FORM HANDLING =====
    function initContactForm() {
        const contactForm = document.getElementById('contact-form');
        
        if (contactForm) {
            contactForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                // Get form data
                const formData = new FormData(this);
                const formObject = {};
                formData.forEach((value, key) => {
                    formObject[key] = value;
                });
                
                // Simulate form submission
                const submitBtn = this.querySelector('.btn-primary');
                const originalText = submitBtn.textContent;
                
                submitBtn.textContent = 'Sending...';
                submitBtn.disabled = true;
                
                setTimeout(() => {
                    submitBtn.textContent = 'Message Sent!';
                    submitBtn.style.background = 'var(--success-gradient)';
                    
                    setTimeout(() => {
                        submitBtn.textContent = originalText;
                        submitBtn.disabled = false;
                        submitBtn.style.background = '';
                        this.reset();
                    }, 2000);
                }, 1500);
            });
        }
    }

    // ===== HOVER EFFECTS =====
    function initHoverEffects() {
        // Card hover effects
        const cards = document.querySelectorAll('.feature-card, .tech-item, .gallery-item, .team-card');
        
        cards.forEach(card => {
            card.addEventListener('mouseenter', function() {
                gsap.to(this, {
                    duration: 0.3,
                    y: -10,
                    scale: 1.02,
                    ease: 'power2.out'
                });
            });
            
            card.addEventListener('mouseleave', function() {
                gsap.to(this, {
                    duration: 0.3,
                    y: 0,
                    scale: 1,
                    ease: 'power2.out'
                });
            });
        });

        // Button hover effects
        const buttons = document.querySelectorAll('.btn');
        
        buttons.forEach(button => {
            button.addEventListener('mouseenter', function() {
                gsap.to(this, {
                    duration: 0.2,
                    scale: 1.05,
                    ease: 'power2.out'
                });
            });
            
            button.addEventListener('mouseleave', function() {
                gsap.to(this, {
                    duration: 0.2,
                    scale: 1,
                    ease: 'power2.out'
                });
            });
        });
    }

    // ===== CURSOR EFFECTS =====
    function initCustomCursor() {
        const cursor = document.createElement('div');
        cursor.className = 'custom-cursor';
        cursor.innerHTML = '<div class="cursor-dot"></div><div class="cursor-outline"></div>';
        document.body.appendChild(cursor);

        const cursorDot = cursor.querySelector('.cursor-dot');
        const cursorOutline = cursor.querySelector('.cursor-outline');

        let mouseX = 0, mouseY = 0;
        let outlineX = 0, outlineY = 0;

        document.addEventListener('mousemove', function(e) {
            mouseX = e.clientX;
            mouseY = e.clientY;
            
            cursorDot.style.left = mouseX + 'px';
            cursorDot.style.top = mouseY + 'px';
        });

        function animateOutline() {
            outlineX += (mouseX - outlineX) * 0.1;
            outlineY += (mouseY - outlineY) * 0.1;
            
            cursorOutline.style.left = outlineX + 'px';
            cursorOutline.style.top = outlineY + 'px';
            
            requestAnimationFrame(animateOutline);
        }
        animateOutline();

        // Cursor interactions
        const interactiveElements = document.querySelectorAll('a, button, .btn, .gallery-item, .team-card');
        
        interactiveElements.forEach(el => {
            el.addEventListener('mouseenter', () => {
                cursor.classList.add('cursor-hover');
            });
            
            el.addEventListener('mouseleave', () => {
                cursor.classList.remove('cursor-hover');
            });
        });
    }

    // ===== PERFORMANCE OPTIMIZATION =====
    function optimizePerformance() {
        // Lazy load images
        const images = document.querySelectorAll('img[data-src]');
        const imageObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    img.src = img.dataset.src;
                    img.classList.remove('lazy');
                    observer.unobserve(img);
                }
            });
        });

        images.forEach(img => imageObserver.observe(img));

        // Debounce scroll events
        let scrollTimeout;
        window.addEventListener('scroll', function() {
            if (scrollTimeout) {
                clearTimeout(scrollTimeout);
            }
            scrollTimeout = setTimeout(function() {
                // Scroll-dependent functions here
            }, 10);
        });
    }

    // ===== RESPONSIVE HANDLING =====
    function handleResponsive() {
        const mediaQuery = window.matchMedia('(max-width: 768px)');
        
        function handleTabletChange(e) {
            if (e.matches) {
                // Mobile/tablet specific code
                if (locoScroll) {
                    locoScroll.destroy();
                    locoScroll = null;
                }
            } else {
                // Desktop specific code
                if (!locoScroll) {
                    initLocomotiveScroll();
                }
            }
        }
        
        mediaQuery.addListener(handleTabletChange);
        handleTabletChange(mediaQuery);
    }

    // ===== ADDITIONAL INTERACTIVE FEATURES =====
    function initScrollProgress() {
        const progressBar = document.createElement('div');
        progressBar.className = 'scroll-progress';
        progressBar.innerHTML = '<div class="scroll-progress-bar"></div>';
        document.body.appendChild(progressBar);
        
        const progressBarFill = progressBar.querySelector('.scroll-progress-bar');
        let ticking = false;
        
        function updateScrollProgress() {
            const scrollTop = window.pageYOffset;
            const docHeight = document.documentElement.scrollHeight - window.innerHeight;
            const scrollPercent = Math.min((scrollTop / docHeight) * 100, 100);
            
            progressBarFill.style.transform = `scaleX(${scrollPercent / 100})`;
            ticking = false;
        }
        
        function requestScrollUpdate() {
            if (!ticking) {
                requestAnimationFrame(updateScrollProgress);
                ticking = true;
            }
        }
        
        window.addEventListener('scroll', requestScrollUpdate, { passive: true });
    }

    function initTypewriterEffect() {
        const titleElement = document.querySelector('.hero-title');
        if (!titleElement) return;
        
        const text = titleElement.textContent;
        titleElement.textContent = '';
        titleElement.style.opacity = '1';
        
        let i = 0;
        let lastTime = 0;
        const typeSpeed = 100; // ms between characters
        
        function typeWriter(currentTime) {
            if (currentTime - lastTime >= typeSpeed) {
                if (i < text.length) {
                    titleElement.textContent += text.charAt(i);
                    i++;
                    lastTime = currentTime;
                }
            }
            
            if (i < text.length) {
                requestAnimationFrame(typeWriter);
            }
        }
        
        // Start after a delay
        setTimeout(() => {
            requestAnimationFrame(typeWriter);
        }, 1000);
    }

    function initParticleAnimation() {
        const canvas = document.createElement('canvas');
        canvas.className = 'particle-canvas';
        const heroSection = document.querySelector('.hero-section');
        if (!heroSection) return;
        
        heroSection.appendChild(canvas);
        
        const ctx = canvas.getContext('2d');
        let particles = [];
        let animationId;
        let canvasWidth = 0;
        let canvasHeight = 0;
        
        function resizeCanvas() {
            // Cache dimensions to avoid repeated DOM reads
            canvasWidth = heroSection.clientWidth;
            canvasHeight = heroSection.clientHeight;
            canvas.width = canvasWidth;
            canvas.height = canvasHeight;
        }
        
        function createParticle() {
            return {
                x: Math.random() * canvasWidth,
                y: Math.random() * canvasHeight,
                vx: (Math.random() - 0.5) * 0.5,
                vy: (Math.random() - 0.5) * 0.5,
                size: Math.random() * 2 + 1,
                opacity: Math.random() * 0.5 + 0.2
            };
        }
        
        function initParticles() {
            particles = [];
            // Reduce particle count for better performance
            const particleCount = window.innerWidth > 768 ? 30 : 15;
            for (let i = 0; i < particleCount; i++) {
                particles.push(createParticle());
            }
        }
        
        function updateParticles() {
            ctx.clearRect(0, 0, canvasWidth, canvasHeight);
            
            particles.forEach(particle => {
                    particle.x += particle.vx;
                particle.y += particle.vy;
                
                // Use cached dimensions instead of canvas properties
                if (particle.x < 0) particle.x = canvasWidth;
                if (particle.x > canvasWidth) particle.x = 0;
                if (particle.y < 0) particle.y = canvasHeight;
                if (particle.y > canvasHeight) particle.y = 0;
                
                ctx.beginPath();
                ctx.arc(particle.x, particle.y, particle.size, 0, Math.PI * 2);
                ctx.fillStyle = `rgba(255, 255, 255, ${particle.opacity})`;
                ctx.fill();
            });
            
            animationId = requestAnimationFrame(updateParticles);
        }
        
        // Throttled resize handler
        let resizeTimeout;
        function handleResize() {
            clearTimeout(resizeTimeout);
            resizeTimeout = setTimeout(() => {
                resizeCanvas();
                initParticles();
            }, 250);
        }
        
        resizeCanvas();
        initParticles();
        updateParticles();
        
        window.addEventListener('resize', handleResize, { passive: true });
        
        // Cleanup function for better memory management
        return () => {
            if (animationId) {
                cancelAnimationFrame(animationId);
            }
            window.removeEventListener('resize', handleResize);
        };
    }

    // ===== INITIALIZATION SEQUENCE =====
    function initializeWebsite() {
        try {
            // Fix placeholder images first
            fixPlaceholderImages();
            
            // Use requestAnimationFrame instead of setTimeout for better performance
            requestAnimationFrame(() => {
                try {
                    // Initialize Locomotive Scroll for all devices
                    initLocomotiveScroll();
                    
                    // Initialize other components with error handling
                    safeInit(initAOS);
                    safeInit(initGLightbox);
                    safeInit(initGalleryFilter);
                    safeInit(initContactForm);
                    safeInit(initBackToTop);
                    safeInit(initSmoothScrollLinks);
                    safeInit(initHoverEffects);
                    safeInit(optimizePerformance);
                    
                    // Initialize GSAP animations
                    safeInit(initHeroAnimations);
                    safeInit(initParallaxEffects);
                    safeInit(initSectionAnimations);
                    safeInit(initCounterAnimation);
                    
                    // Initialize new features
                    safeInit(initScrollProgress);
                    safeInit(initTypewriterEffect);
                    safeInit(initParticleAnimation);
                    
                    // Handle responsive behavior
                    safeInit(handleResponsive);
                    
                    // Custom cursor (desktop only)
                    if (window.innerWidth > 768) {
                        safeInit(initCustomCursor);
                    }
                    
                } catch (error) {
                    console.warn('Error during component initialization:', error);
                }
            });
        } catch (error) {
            console.error('Critical error during website initialization:', error);
        }
    }
    
    // Safe initialization wrapper
    function safeInit(initFunction) {
        try {
            if (typeof initFunction === 'function') {
                initFunction();
            }
        } catch (error) {
            console.warn(`Error initializing ${initFunction.name}:`, error);
        }
    }

    // Start initialization
    initializeWebsite();

    // ===== WINDOW RESIZE HANDLER =====
    let resizeTimeout;
    let isResizing = false;
    
    window.addEventListener('resize', function() {
        if (isResizing) return;
        
        clearTimeout(resizeTimeout);
        isResizing = true;
        
        resizeTimeout = setTimeout(function() {
            try {
                if (locoScroll) {
                    locoScroll.update();
                }
                ScrollTrigger.refresh();
                
                // Update particle canvas if it exists
                if (typeof resizeCanvas === 'function') {
                    resizeCanvas();
                }
                
                // Handle responsive behavior
                safeInit(handleResponsive);
                
            } catch (error) {
                console.warn('Error during resize handling:', error);
            } finally {
                isResizing = false;
            }
        }, 250);
    });

    // ===== ERROR HANDLING =====
    window.addEventListener('error', function(e) {
        console.warn('Presentation script error:', e.error);
        // Prevent error from breaking the presentation
        return true;
    });
    
    // Handle unhandled promise rejections
    window.addEventListener('unhandledrejection', function(e) {
        console.warn('Unhandled promise rejection:', e.reason);
        e.preventDefault();
    });

}); // End of DOMContentLoaded

// ===== CUSTOM CURSOR STYLES =====
const cursorStyles = `
.custom-cursor {
    position: fixed;
    pointer-events: none;
    z-index: 9999;
    mix-blend-mode: difference;
}

.cursor-dot {
    width: 8px;
    height: 8px;
    background: #667eea;
    border-radius: 50%;
    position: fixed;
    transform: translate(-50%, -50%);
    pointer-events: none;
    z-index: 10001;
}

.cursor-outline {
    width: 40px;
    height: 40px;
    border: 2px solid rgba(102, 126, 234, 0.5);
    border-radius: 50%;
    position: fixed;
    transform: translate(-50%, -50%);
    pointer-events: none;
    z-index: 10000;
    transition: width 0.3s, height 0.3s;
}

.custom-cursor.cursor-hover .cursor-outline {
    width: 60px;
    height: 60px;
    border-color: rgba(102, 126, 234, 0.8);
}

@media (max-width: 768px) {
    .custom-cursor {
        display: none;
    }
}
`;

// Inject cursor styles
const styleSheet = document.createElement('style');
styleSheet.textContent = cursorStyles;
document.head.appendChild(styleSheet);