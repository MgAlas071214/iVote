// Online Voting System - Custom JavaScript

document.addEventListener('DOMContentLoaded', function() {
    // Enhanced navbar toggle with proper Bootstrap integration
    const toggler = document.querySelector('.navbar-toggler');
    const navbar = document.querySelector('#navbarNav');
    
    if (toggler && navbar) {
        // Use Bootstrap's collapse functionality
        const bsCollapse = new bootstrap.Collapse(navbar, {
            toggle: false
        });
        
        toggler.addEventListener('click', function(e) {
            e.preventDefault();
            
            const isExpanded = toggler.getAttribute('aria-expanded') === 'true';
            
            if (isExpanded) {
                bsCollapse.hide();
                toggler.setAttribute('aria-expanded', 'false');
            } else {
                bsCollapse.show();
                toggler.setAttribute('aria-expanded', 'true');
            }
        });
        
        // Close navbar when clicking outside on mobile
        document.addEventListener('click', function(e) {
            if (window.innerWidth < 992) { // Bootstrap lg breakpoint
                if (!navbar.contains(e.target) && !toggler.contains(e.target)) {
                    bsCollapse.hide();
                    toggler.setAttribute('aria-expanded', 'false');
                }
            }
        });
        
        // Close navbar when window is resized to desktop
        window.addEventListener('resize', function() {
            if (window.innerWidth >= 992) {
                bsCollapse.hide();
                toggler.setAttribute('aria-expanded', 'false');
            }
        });
    }
    
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Initialize popovers
    var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    var popoverList = popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });

    // Enhanced dropdown initialization with click event handling
    const dropdownElements = document.querySelectorAll('[data-bs-toggle="dropdown"]');
    
    // Force proper dropdown initialization and event handling
    if (typeof bootstrap !== 'undefined' && dropdownElements.length > 0) {
        dropdownElements.forEach(element => {
            // Remove any existing dropdown instance
            const existingDropdown = bootstrap.Dropdown.getInstance(element);
            if (existingDropdown) {
                existingDropdown.dispose();
            }
            
            // Create new dropdown instance with proper configuration
            try {
                const dropdown = new bootstrap.Dropdown(element, {
                    boundary: 'viewport',
                    display: 'dynamic',
                    offset: [0, 2],
                    popperConfig: {
                        strategy: 'fixed',
                        modifiers: [
                            {
                                name: 'preventOverflow',
                                options: {
                                    boundary: 'viewport'
                                }
                            }
                        ]
                    }
                });
                
                // Add click event listener to ensure dropdown works
                element.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    
                    // Close other dropdowns first
                    dropdownElements.forEach(otherElement => {
                        if (otherElement !== element) {
                            const otherDropdown = bootstrap.Dropdown.getInstance(otherElement);
                            if (otherDropdown) {
                                otherDropdown.hide();
                            }
                        }
                    });
                    
                    // Toggle current dropdown with null check
                    if (dropdown && typeof dropdown.toggle === 'function') {
                        dropdown.toggle();
                    }
                });
                
                // Ensure dropdown menu items are clickable
                const dropdownMenu = element.nextElementSibling;
                if (dropdownMenu && dropdownMenu.classList.contains('dropdown-menu')) {
                    const dropdownItems = dropdownMenu.querySelectorAll('.dropdown-item');
                    dropdownItems.forEach(item => {
                        item.addEventListener('click', function(e) {
                            // Allow normal link behavior
                            if (this.getAttribute('href') && this.getAttribute('href') !== '#') {
                                window.location.href = this.getAttribute('href');
                            }
                        });
                    });
                }
                
                element.setAttribute('data-bs-dropdown-initialized', 'true');
            } catch (error) {
                console.error('Dropdown initialization error:', error);
                
                // Fallback: manual dropdown handling
                element.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    
                    const dropdownMenu = this.nextElementSibling;
                    if (dropdownMenu && dropdownMenu.classList.contains('dropdown-menu')) {
                        const isShown = dropdownMenu.classList.contains('show');
                        
                        // Close all other dropdowns
                        document.querySelectorAll('.dropdown-menu.show').forEach(menu => {
                            if (menu && menu.classList) {
                                menu.classList.remove('show');
                            }
                        });
                        
                        // Toggle current dropdown
                        if (!isShown) {
                            dropdownMenu.classList.add('show');
                        }
                    }
                });
            }
        });
        
        // Close dropdowns when clicking outside
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.dropdown')) {
                document.querySelectorAll('.dropdown-menu.show').forEach(menu => {
                    if (menu && menu.classList) {
                        menu.classList.remove('show');
                    }
                });
            }
        });
    }

    // Enhanced form validation with better user feedback
    const forms = document.querySelectorAll('.needs-validation');
    forms.forEach(form => {
        // Real-time validation on input
        const inputs = form.querySelectorAll('input, select, textarea');
        inputs.forEach(input => {
            input.addEventListener('blur', function() {
                validateField(input);
            });
            
            input.addEventListener('input', function() {
                if (input.classList.contains('is-invalid')) {
                    validateField(input);
                }
            });
        });
        
        form.addEventListener('submit', function(event) {
            event.preventDefault();
            
            let isValid = true;
            inputs.forEach(input => {
                if (!validateField(input)) {
                    isValid = false;
                }
            });
            
            if (isValid && form.checkValidity()) {
                showLoadingState(form);
                // Allow form submission
                setTimeout(() => {
                    form.submit();
                }, 100);
            } else {
                event.stopPropagation();
                // Focus on first invalid field
                const firstInvalid = form.querySelector('.is-invalid');
                if (firstInvalid) {
                    firstInvalid.focus();
                    firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }
            
            form.classList.add('was-validated');
        });
    });
    
    function validateField(field) {
        const value = field.value.trim();
        let isValid = true;
        let errorMessage = '';
        
        // Remove existing validation classes
        field.classList.remove('is-valid', 'is-invalid');
        
        // Check required fields
        if (field.hasAttribute('required') && !value) {
            isValid = false;
            errorMessage = 'This field is required.';
        }
        
        // Email validation
        if (field.type === 'email' && value) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(value)) {
                isValid = false;
                errorMessage = 'Please enter a valid email address.';
            }
        }
        
        // Password validation - different rules for login vs registration
        if (field.type === 'password' && value) {
            // Check if we're in a login form
            const isLoginForm = field.closest('.login-form') !== null;
            
            if (isLoginForm) {
                // For login, just check if password is not empty (already handled by required attribute)
                // No additional validation needed for login
            } else {
                // For registration and other forms, apply stricter validation
                if (value.length < 6) {
                    isValid = false;
                    errorMessage = 'Password must be at least 6 characters long.';
                }
            }
        }
        
        // Confirm password validation
        if (field.name === 'confirm_password' && value) {
            const passwordField = document.querySelector('input[name="password"]');
            if (passwordField && value !== passwordField.value) {
                isValid = false;
                errorMessage = 'Passwords do not match.';
            }
        }
        
        // Update field appearance and feedback
        if (isValid) {
            field.classList.add('is-valid');
        } else {
            field.classList.add('is-invalid');
        }
        
        // Update or create feedback element
        let feedback = field.parentNode.querySelector('.invalid-feedback');
        if (!feedback) {
            feedback = document.createElement('div');
            feedback.className = 'invalid-feedback';
            field.parentNode.appendChild(feedback);
        }
        feedback.textContent = errorMessage;
        
        return isValid;
    }
    
    function showLoadingState(form) {
        const submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn) {
            submitBtn.disabled = true;
            const originalText = submitBtn.textContent;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Processing...';
            
            // Reset after 10 seconds as fallback
            setTimeout(() => {
                submitBtn.disabled = false;
                submitBtn.textContent = originalText;
            }, 10000);
        }
    }

    // Enhanced alert management with better UX
    const alerts = document.querySelectorAll('.alert:not(.alert-permanent)');
    alerts.forEach(alert => {
        // Add progress bar for auto-dismiss
        if (!alert.querySelector('.alert-progress')) {
            const progressBar = document.createElement('div');
            progressBar.className = 'alert-progress';
            progressBar.style.cssText = `
                position: absolute;
                bottom: 0;
                left: 0;
                height: 3px;
                background: rgba(255,255,255,0.3);
                width: 100%;
                animation: alertProgress 5s linear forwards;
            `;
            alert.style.position = 'relative';
            alert.appendChild(progressBar);
        }
        
        // Auto-hide after 5 seconds
        setTimeout(() => {
            if (alert && alert.parentNode) {
                alert.classList.remove('show');
                setTimeout(() => {
                    if (alert.parentNode) {
                        alert.remove();
                    }
                }, 150);
            }
        }, 5000);
        
        // Pause auto-hide on hover
        let timeoutId;
        alert.addEventListener('mouseenter', () => {
            const progressBar = alert.querySelector('.alert-progress');
            if (progressBar) {
                progressBar.style.animationPlayState = 'paused';
            }
        });
        
        alert.addEventListener('mouseleave', () => {
            const progressBar = alert.querySelector('.alert-progress');
            if (progressBar) {
                progressBar.style.animationPlayState = 'running';
            }
        });
    });

    // Enhanced responsive form behaviors
    function initResponsiveFormBehaviors() {
        // Auto-resize textareas
        const textareas = document.querySelectorAll('textarea');
        textareas.forEach(textarea => {
            textarea.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = (this.scrollHeight) + 'px';
            });
        });

        // Enhanced mobile form interactions
        if (window.innerWidth <= 768) {
            // Add touch-friendly behaviors for mobile
            const formControls = document.querySelectorAll('.form-control, .form-select');
            formControls.forEach(control => {
                // Add visual feedback for touch
                control.addEventListener('touchstart', function() {
                    this.classList.add('touch-active');
                }, { passive: true });
                
                control.addEventListener('touchend', function() {
                    setTimeout(() => {
                        this.classList.remove('touch-active');
                    }, 150);
                }, { passive: true });

                // Prevent zoom on input focus for iOS
                if (control.tagName === 'INPUT' && /iPhone|iPad|iPod/.test(navigator.userAgent)) {
                    const fontSize = window.getComputedStyle(control).fontSize;
                    if (parseFloat(fontSize) < 16) {
                        control.style.fontSize = '16px';
                    }
                }
            });

            // Enhanced mobile navigation for forms
            const formSections = document.querySelectorAll('.card, .form-section');
            formSections.forEach(section => {
                section.addEventListener('touchstart', function(e) {
                    // Add subtle visual feedback
                    this.style.transform = 'scale(0.98)';
                }, { passive: true });
                
                section.addEventListener('touchend', function(e) {
                    this.style.transform = 'scale(1)';
                }, { passive: true });
            });
        }

        // Smart form field focusing - exclude password fields from Enter key handling
        const inputs = document.querySelectorAll('input, select, textarea');
        inputs.forEach((input, index) => {
            input.addEventListener('keydown', function(e) {
                if (e.key === 'Enter' && this.type !== 'textarea' && this.type !== 'password') {
                    e.preventDefault();
                    const nextInput = inputs[index + 1];
                    if (nextInput) {
                        nextInput.focus();
                    } else {
                        // Focus submit button if it's the last field
                        const submitBtn = this.form?.querySelector('button[type="submit"]');
                        if (submitBtn) {
                            submitBtn.focus();
                        }
                    }
                }
            });
        });
    }

    // Enhanced table responsiveness
    function initResponsiveTables() {
        const tables = document.querySelectorAll('.table-responsive table');
        tables.forEach(table => {
            // Add mobile-friendly data attributes
            const headers = table.querySelectorAll('th');
            const rows = table.querySelectorAll('tbody tr');
            
            rows.forEach(row => {
                const cells = row.querySelectorAll('td');
                cells.forEach((cell, index) => {
                    if (headers[index]) {
                        cell.setAttribute('data-label', headers[index].textContent.trim());
                    }
                });
            });

            // Add horizontal scroll indicators for mobile
            if (window.innerWidth <= 768) {
                const wrapper = table.closest('.table-responsive');
                if (wrapper) {
                    wrapper.addEventListener('scroll', function() {
                        const scrollLeft = this.scrollLeft;
                        const scrollWidth = this.scrollWidth;
                        const clientWidth = this.clientWidth;
                        
                        // Add visual indicators for scrollable content
                        if (scrollLeft > 0) {
                            this.classList.add('scroll-left');
                        } else {
                            this.classList.remove('scroll-left');
                        }
                        
                        if (scrollLeft < scrollWidth - clientWidth - 1) {
                            this.classList.add('scroll-right');
                        } else {
                            this.classList.remove('scroll-right');
                        }
                    }, { passive: true });
                }
            }
        });
    }

    // Enhanced button interactions
    function initButtonEnhancements() {
        const buttons = document.querySelectorAll('.btn');
        buttons.forEach(button => {
            // Add ripple effect for better feedback
            button.addEventListener('click', function(e) {
                const ripple = document.createElement('span');
                const rect = this.getBoundingClientRect();
                const size = Math.max(rect.width, rect.height);
                const x = e.clientX - rect.left - size / 2;
                const y = e.clientY - rect.top - size / 2;
                
                ripple.style.cssText = `
                    position: absolute;
                    width: ${size}px;
                    height: ${size}px;
                    left: ${x}px;
                    top: ${y}px;
                    background: rgba(255, 255, 255, 0.3);
                    border-radius: 50%;
                    transform: scale(0);
                    animation: ripple 0.6s linear;
                    pointer-events: none;
                `;
                
                this.style.position = 'relative';
                this.style.overflow = 'hidden';
                this.appendChild(ripple);
                
                setTimeout(() => {
                    ripple.remove();
                }, 600);
            });
        });
    }

    // Initialize all responsive enhancements
    initResponsiveFormBehaviors();
    initResponsiveTables();
    initButtonEnhancements();

    // Handle window resize for responsive adjustments
    let resizeTimeout;
    window.addEventListener('resize', function() {
        clearTimeout(resizeTimeout);
        resizeTimeout = setTimeout(() => {
            // Reinitialize responsive behaviors on significant size changes
            if (Math.abs(window.innerWidth - (window.lastWidth || 0)) > 100) {
                initResponsiveFormBehaviors();
                initResponsiveTables();
                window.lastWidth = window.innerWidth;
            }
        }, 250);
    });
    
    // Add CSS animation for progress bar
    if (!document.querySelector('#alertProgressStyle')) {
        const style = document.createElement('style');
        style.id = 'alertProgressStyle';
        style.textContent = `
            @keyframes alertProgress {
                from { width: 100%; }
                to { width: 0%; }
            }
        `;
        document.head.appendChild(style);
    }

    // Vote confirmation with SweetAlert2
    const voteButtons = document.querySelectorAll('.vote-btn');
    voteButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const candidateName = this.getAttribute('data-candidate');
            
            Swal.fire({
                title: 'Confirm Your Vote',
                text: `Are you sure you want to vote for ${candidateName}? This action cannot be undone.`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, vote!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    showLoading();
                    // Trigger the original form submission or action
                    this.closest('form').submit();
                }
            });
        });
    });

    // File upload preview
    const fileInputs = document.querySelectorAll('input[type="file"]');
    fileInputs.forEach(input => {
        input.addEventListener('change', function() {
            const file = this.files[0];
            const preview = document.querySelector('.file-preview');
            
            if (file && preview) {
                if (file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        preview.innerHTML = `<img src="${e.target.result}" class="img-thumbnail" style="max-width: 200px;">`;
                    };
                    reader.readAsDataURL(file);
                } else {
                    preview.innerHTML = `<div class="alert alert-info">Selected file: ${file.name}</div>`;
                }
            }
        });
    });

    // Search functionality
    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const tableRows = document.querySelectorAll('tbody tr');
            
            tableRows.forEach(row => {
                const text = row.textContent.toLowerCase();
                if (text.includes(searchTerm)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
    }

    // Sortable tables
    const sortableHeaders = document.querySelectorAll('.sortable');
    sortableHeaders.forEach(header => {
        header.addEventListener('click', function() {
            const table = this.closest('table');
            const tbody = table.querySelector('tbody');
            const rows = Array.from(tbody.querySelectorAll('tr'));
            const columnIndex = Array.from(this.parentNode.children).indexOf(this);
            const isAscending = this.classList.contains('asc');
            
            // Remove sort classes from all headers
            sortableHeaders.forEach(h => h.classList.remove('asc', 'desc'));
            
            // Add sort class to current header
            this.classList.add(isAscending ? 'desc' : 'asc');
            
            // Sort rows
            rows.sort((a, b) => {
                const aValue = a.children[columnIndex].textContent.trim();
                const bValue = b.children[columnIndex].textContent.trim();
                
                if (isAscending) {
                    return bValue.localeCompare(aValue);
                } else {
                    return aValue.localeCompare(bValue);
                }
            });
            
            // Reorder rows
            rows.forEach(row => tbody.appendChild(row));
        });
    });

    // Modal enhancements
    const modals = document.querySelectorAll('.modal');
    modals.forEach(modal => {
        modal.addEventListener('show.bs.modal', function() {
            document.body.classList.add('modal-open');
        });
        
        modal.addEventListener('hidden.bs.modal', function() {
            document.body.classList.remove('modal-open');
        });
    });

    // Progress bar animation
    const progressBars = document.querySelectorAll('.progress-bar');
    progressBars.forEach(bar => {
        const width = bar.style.width;
        bar.style.width = '0%';
        setTimeout(() => {
            bar.style.transition = 'width 1s ease-in-out';
            bar.style.width = width;
        }, 100);
    });

    // Chart.js integration (if available)
    if (typeof Chart !== 'undefined') {
        const chartCanvases = document.querySelectorAll('canvas[data-chart]');
        chartCanvases.forEach(canvas => {
            const chartData = JSON.parse(canvas.getAttribute('data-chart'));
            new Chart(canvas, chartData);
        });
    }

    // AJAX form submissions
    const ajaxForms = document.querySelectorAll('.ajax-form');
    ajaxForms.forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Processing...';
            
            fetch(this.action, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('success', data.message);
                    if (data.redirect) {
                        setTimeout(() => {
                            window.location.href = data.redirect;
                        }, 1500);
                    }
                } else {
                    showAlert('danger', data.message);
                }
            })
            .catch(error => {
                showAlert('danger', 'An error occurred. Please try again.');
                console.error('Error:', error);
            })
            .finally(() => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            });
        });
    });
});

// Utility functions
function showAlert(type, message) {
    const alertContainer = document.querySelector('.alert-container') || document.body;
    const alert = document.createElement('div');
    alert.className = `alert alert-${type} alert-dismissible fade show`;
    alert.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    alertContainer.insertBefore(alert, alertContainer.firstChild);
    
    setTimeout(() => {
        if (alert.parentNode) {
            alert.remove();
        }
    }, 5000);
}

function showLoading() {
    const loading = document.createElement('div');
    loading.className = 'loading-overlay';
    loading.innerHTML = `
        <div class="loading-content">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <p class="mt-2">Processing your request...</p>
        </div>
    `;
    document.body.appendChild(loading);
}

function hideLoading() {
    const loading = document.querySelector('.loading-overlay');
    if (loading) {
        loading.remove();
    }
}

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

function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

function formatNumber(num) {
    return new Intl.NumberFormat().format(num);
}

// Export functions
function exportResults(electionId, format) {
    if (!electionId) {
        showAlert('Error: Invalid election ID', 'error');
        return;
    }
    
    if (!format || !['pdf', 'excel'].includes(format)) {
        showAlert('Error: Invalid export format', 'error');
        return;
    }
    
    // Show loading indicator
    showLoading('Preparing export...');
    
    // Open export in new window
    const exportUrl = `export_results.php?election_id=${electionId}&format=${format}`;
    const exportWindow = window.open(exportUrl, '_blank');
    
    // Hide loading after a short delay
    setTimeout(() => {
        hideLoading();
        if (!exportWindow || exportWindow.closed) {
            showAlert('Export window was blocked. Please allow popups and try again.', 'warning');
        }
    }, 2000);
}

function refreshResults() {
    // Show loading indicator
    showLoading('Refreshing results...');
    
    // Reload the current page
    setTimeout(() => {
        window.location.reload();
    }, 500);
}

function exportData(type, format) {
    if (!type || !format) {
        showAlert('Error: Invalid export parameters', 'error');
        return;
    }
    
    // Show loading indicator
    showLoading('Preparing export...');
    
    // Open export in new window
    const exportUrl = `export_data.php?type=${type}&format=${format}`;
    const exportWindow = window.open(exportUrl, '_blank');
    
    // Hide loading after a short delay
    setTimeout(() => {
        hideLoading();
        if (!exportWindow || exportWindow.closed) {
            showAlert('Export window was blocked. Please allow popups and try again.', 'warning');
        }
    }, 2000);
}

// Export functions for global use
window.OVSUtils = {
    showAlert,
    showLoading,
    hideLoading,
    confirmDelete,
    formatDate,
    formatNumber,
    exportResults,
    exportData
};
