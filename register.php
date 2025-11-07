<?php
require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'includes/security.php';

// Redirect if already logged in
redirectByRole();

$error = '';
$success = '';

// Ensure CSRF token exists before rendering the form
generateCSRFToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        SecurityLogger::log('csrf_violation', ['action' => 'register']);
        $error = 'Security token validation failed. Please try again.';
    } else {
        $first_name = InputValidator::sanitizeString($_POST['first_name'] ?? '');
        $middle_name = InputValidator::sanitizeString($_POST['middle_name'] ?? '');
        $last_name = InputValidator::sanitizeString($_POST['last_name'] ?? '');
        $suffix = InputValidator::sanitizeString($_POST['suffix'] ?? '');
        $email = InputValidator::sanitizeEmail($_POST['email'] ?? '');
        $id_number = InputValidator::sanitizeString($_POST['id_number'] ?? '');
        $college = InputValidator::sanitizeString($_POST['college'] ?? '');
        $year_section = InputValidator::sanitizeString($_POST['year_section'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
    
        // Validation (middle_name and suffix are optional)
        if (empty($first_name) || empty($last_name) || empty($email) || empty($id_number) || empty($college) || empty($year_section) || empty($password) || empty($confirm_password)) {
            $error = 'All fields are required except middle name and suffix.';
        } elseif (!InputValidator::validateEmail($email)) {
            $error = 'Please enter a valid email address.';
        } elseif (!InputValidator::validateIdNumber($id_number)) {
            $error = 'ID number must be 5-20 characters long and contain only letters, numbers, and hyphens.';
        } elseif ($password !== $confirm_password) {
            $error = 'Passwords do not match.';
        } else {
        $pdo = getDBConnection();
        
        // Check if both email and ID number exist for the same user
        $stmt = $pdo->prepare("SELECT id, first_name, last_name, email, id_number FROM users WHERE email = ? OR id_number = ?");
        $stmt->execute([$email, $id_number]);
        $existingUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $emailExists = false;
        $idExists = false;
        $sameUser = false;
        
        foreach ($existingUsers as $user) {
            if ($user['email'] === $email) {
                $emailExists = true;
                $existingEmailUser = $user;
            }
            if ($user['id_number'] === $id_number) {
                $idExists = true;
                $existingIdUser = $user;
            }
            // Check if both email and ID belong to the same user
            if ($user['email'] === $email && $user['id_number'] === $id_number) {
                $sameUser = true;
                $existingUser = $user;
            }
        }
        
        if ($sameUser) {
            $error = '<div class="d-flex align-items-start">
                        <i class="fas fa-user-check text-danger me-2 mt-1"></i>
                        <div>
                            <div class="fw-bold mb-1">Account Already Exists</div>
                            <p class="mb-2">This email and ID number are already registered to an existing account.</p>
                            <div class="alert alert-info py-2 mb-2">
                                <small><strong>Existing Account:</strong> ' . htmlspecialchars($existingUser['first_name'] . ' ' . $existingUser['last_name']) . ' (' . htmlspecialchars($existingUser['email']) . ')</small>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <a href="login.php" class="btn btn-success btn-sm">
                                    <i class="fas fa-sign-in-alt"></i> Login to Existing Account
                                </a>
                                <a href="login.php#forgot-password" class="btn btn-outline-secondary btn-sm">
                                    <i class="fas fa-key"></i> Reset Password
                                </a>
                                <a href="contact.php" class="btn btn-link btn-sm text-decoration-none">Need help?</a>
                            </div>
                        </div>
                      </div>';
        } elseif ($emailExists) {
            $error = '<div class="d-flex align-items-start">
                        <i class="fas fa-envelope-open text-danger me-2 mt-1"></i>
                        <div>
                            <div class="fw-bold mb-1">Email Already Registered</div>
                            <p class="mb-2">The email address <strong>' . htmlspecialchars($email) . '</strong> is already in use by another account.</p>
                            <div class="alert alert-warning py-2 mb-2">
                                <small><i class="fas fa-info-circle"></i> If this is your email, you may already have an account.</small>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <a href="login.php" class="btn btn-primary btn-sm">
                                    <i class="fas fa-sign-in-alt"></i> Login Instead
                                </a>
                                <a href="login.php#forgot-password" class="btn btn-outline-secondary btn-sm">
                                    <i class="fas fa-key"></i> Forgot Password?
                                </a>
                                <button type="button" class="btn btn-outline-primary btn-sm" onclick="document.getElementById(\'email\').value=\'\'; document.getElementById(\'email\').focus();">
                                    <i class="fas fa-edit"></i> Use Different Email
                                </button>
                            </div>
                        </div>
                      </div>';
        } elseif ($idExists) {
            $error = '<div class="d-flex align-items-start">
                        <i class="fas fa-id-card text-danger me-2 mt-1"></i>
                        <div>
                            <div class="fw-bold mb-1">ID Number Already Registered</div>
                            <p class="mb-2">The ID number <strong>' . htmlspecialchars($id_number) . '</strong> is already registered to another account.</p>
                            <div class="alert alert-warning py-2 mb-2">
                                <small><i class="fas fa-info-circle"></i> Each student can only have one account.</small>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <a href="login.php" class="btn btn-primary btn-sm me-2">
                                    <i class="fas fa-sign-in-alt"></i> Login to Your Account
                                </a>
                                <a href="login.php#forgot-password" class="btn btn-outline-secondary btn-sm">
                                    <i class="fas fa-key"></i> Forgot Your Password?
                                </a>
                            </div>
                        </div>
                      </div>';            
        } else {
                // Hash password and insert user
                $hashed_password = PasswordSecurity::hash($password);
                $stmt = $pdo->prepare("INSERT INTO users (first_name, middle_name, last_name, suffix, email, id_number, college, year_section, password, role) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'user')");
                
                if ($stmt->execute([$first_name, $middle_name, $last_name, $suffix, $email, $id_number, $college, $year_section, $hashed_password])) {
                    SecurityLogger::log('user_registered', ['email' => $email, 'id_number' => $id_number]);
                    $success = 'Registration successful! You can now login.';
                } else {
                    SecurityLogger::log('registration_failed', ['email' => $email, 'error' => 'database_error']);
                    $error = 'Registration failed. Please try again.';
                }
            }
        }
    }
}

$pageTitle = "Register";
include 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h4><i class="fas fa-user-plus me-2"></i>Create Account</h4>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <div class="d-flex align-items-start">
                            <i class="fas fa-exclamation-triangle me-2 mt-1"></i>
                            <div>
                                <?php 
                                // Check if error contains HTML (enhanced feedback)
                                if (strpos($error, '<') !== false) {
                                    echo $error; // Allow HTML for enhanced feedback
                                } else {
                                    echo htmlspecialchars($error); // Escape plain text errors
                                }
                                ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <?php echo htmlspecialchars($success); ?>
                        <br>
                        <a href="login.php" class="btn btn-sm btn-primary mt-2">Login Now</a>
                    </div>
                <?php endif; ?>
                
                <form method="POST" class="needs-validation" novalidate>
                    <?php echo csrfTokenField(); ?>
                    <div class="mb-3">
                        <label for="id_number" class="form-label">ID Number</label>
                        <input type="text" class="form-control" id="id_number" name="id_number" 
                               value="<?php echo htmlspecialchars($_POST['id_number'] ?? ''); ?>" 
                               required>
                        <div class="form-text" id="id_number_status"></div>
                        <div class="invalid-feedback">
                            Please enter your ID number.
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="last_name" class="form-label">Last Name</label>
                        <input type="text" class="form-control" id="last_name" name="last_name" 
                               value="<?php echo htmlspecialchars($_POST['last_name'] ?? ''); ?>" 
                               required>
                        <div class="invalid-feedback">
                            Please enter your last name.
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="first_name" class="form-label">First Name</label>
                        <input type="text" class="form-control" id="first_name" name="first_name" 
                               value="<?php echo htmlspecialchars($_POST['first_name'] ?? ''); ?>" 
                               required>
                        <div class="invalid-feedback">
                            Please enter your first name.
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="middle_name" class="form-label">Middle Name <span class="text-muted">(Optional)</span></label>
                        <input type="text" class="form-control" id="middle_name" name="middle_name" 
                               value="<?php echo htmlspecialchars($_POST['middle_name'] ?? ''); ?>">
                        <div class="invalid-feedback">
                            Please enter your middle name.
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="suffix" class="form-label">Suffix <span class="text-muted">(Optional)</span></label>
                        <select class="form-select" id="suffix" name="suffix">
                            <option value="">Select suffix (if applicable)</option>
                            <option value="Jr." <?php echo (($_POST['suffix'] ?? '') === 'Jr.') ? 'selected' : ''; ?>>Jr.</option>
                            <option value="Sr." <?php echo (($_POST['suffix'] ?? '') === 'Sr.') ? 'selected' : ''; ?>>Sr.</option>
                            <option value="I" <?php echo (($_POST['suffix'] ?? '') === 'I') ? 'selected' : ''; ?>>I</option>
                            <option value="II" <?php echo (($_POST['suffix'] ?? '') === 'II') ? 'selected' : ''; ?>>II</option>
                            <option value="III" <?php echo (($_POST['suffix'] ?? '') === 'III') ? 'selected' : ''; ?>>III</option>
                            <option value="IV" <?php echo (($_POST['suffix'] ?? '') === 'IV') ? 'selected' : ''; ?>>IV</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" class="form-control" id="email" name="email" 
                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" 
                               required>
                        <div class="form-text" id="email_status"></div>
                        <div class="invalid-feedback">
                            Please enter a valid email address.
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="college" class="form-label">College</label>
                        <select class="form-select" id="college" name="college" required>
                            <option value="">Select your college</option>
                            <option value="CA" <?php echo (($_POST['college'] ?? '') === 'CA') ? 'selected' : ''; ?>>College of Agriculture (CA)</option>
                            <option value="CBEA" <?php echo (($_POST['college'] ?? '') === 'CBEA') ? 'selected' : ''; ?>>College of Business, Entrepreneurship and Accountancy (CBEA)</option>
                            <option value="CCJE" <?php echo (($_POST['college'] ?? '') === 'CCJE') ? 'selected' : ''; ?>>College of Criminal Justice Education (CCJE)</option>
                            <option value="CHM" <?php echo (($_POST['college'] ?? '') === 'CHM') ? 'selected' : ''; ?>>College of Hospitality Management (CHM)</option>
                            <option value="CICS" <?php echo (($_POST['college'] ?? '') === 'CICS') ? 'selected' : ''; ?>>College of Information and Computing Sciences (CICS)</option>
                            <option value="CTED" <?php echo (($_POST['college'] ?? '') === 'CTED') ? 'selected' : ''; ?>>College of Teacher Education (CTED)</option>
                        </select>
                        <div class="invalid-feedback">
                            Please select your college.
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="year_section" class="form-label">Year & Section</label>
                        <select class="form-select" id="year_section" name="year_section" required>
                            <option value="">Select your year and section</option>
                            <option value="1st Year - A" <?php echo (($_POST['year_section'] ?? '') === '1st Year - A') ? 'selected' : ''; ?>>1st Year - A</option>
                            <option value="1st Year - B" <?php echo (($_POST['year_section'] ?? '') === '1st Year - B') ? 'selected' : ''; ?>>1st Year - B</option>
                            <option value="1st Year - C" <?php echo (($_POST['year_section'] ?? '') === '1st Year - C') ? 'selected' : ''; ?>>1st Year - C</option>
                            <option value="2nd Year - A" <?php echo (($_POST['year_section'] ?? '') === '2nd Year - A') ? 'selected' : ''; ?>>2nd Year - A</option>
                            <option value="2nd Year - B" <?php echo (($_POST['year_section'] ?? '') === '2nd Year - B') ? 'selected' : ''; ?>>2nd Year - B</option>
                            <option value="2nd Year - C" <?php echo (($_POST['year_section'] ?? '') === '2nd Year - C') ? 'selected' : ''; ?>>2nd Year - C</option>
                            <option value="3rd Year - A" <?php echo (($_POST['year_section'] ?? '') === '3rd Year - A') ? 'selected' : ''; ?>>3rd Year - A</option>
                            <option value="3rd Year - B" <?php echo (($_POST['year_section'] ?? '') === '3rd Year - B') ? 'selected' : ''; ?>>3rd Year - B</option>
                            <option value="3rd Year - C" <?php echo (($_POST['year_section'] ?? '') === '3rd Year - C') ? 'selected' : ''; ?>>3rd Year - C</option>
                            <option value="4th Year - A" <?php echo (($_POST['year_section'] ?? '') === '4th Year - A') ? 'selected' : ''; ?>>4th Year - A</option>
                            <option value="4th Year - B" <?php echo (($_POST['year_section'] ?? '') === '4th Year - B') ? 'selected' : ''; ?>>4th Year - B</option>
                            <option value="4th Year - C" <?php echo (($_POST['year_section'] ?? '') === '4th Year - C') ? 'selected' : ''; ?>>4th Year - C</option>
                        </select>
                        <div class="invalid-feedback">
                            Please select your year and section.
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="password" name="password" required>
                            <button type="button" class="btn btn-outline-secondary" id="togglePassword" aria-label="Show or hide password">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div class="invalid-feedback">
                            Please enter a password.
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="confirm_password" class="form-label">Confirm Password</label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="confirm_password" 
                                   name="confirm_password" required aria-describedby="confirmHelp">
                            <button type="button" class="btn btn-outline-secondary" id="toggleConfirmPassword" aria-label="Show or hide confirm password">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div class="invalid-feedback">
                            Please confirm your password.
                        </div>
                        <div class="form-text" id="confirmHelp">
                            <span id="passwordMatchHint" class="badge bg-secondary">Passwords must match</span>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="terms" required>
                            <label class="form-check-label" for="terms">
                                I agree to the <a href="#" data-bs-toggle="modal" data-bs-target="#termsModal">Terms and Conditions</a>
                            </label>
                            <div class="invalid-feedback">
                                You must agree before submitting.
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-user-plus me-2"></i>Create Account
                        </button>
                    </div>
                </form>
                
                <hr>
                <p class="text-center mb-0">
                    Already have an account? <a href="login.php">Login here</a>
                </p>
            </div>
        </div>
    </div>
</div>

<script>
// Real-time availability checking
document.addEventListener('DOMContentLoaded', function() {
    const emailField = document.getElementById('email');
    const idNumberField = document.getElementById('id_number');
    const emailStatus = document.getElementById('email_status');
    const idNumberStatus = document.getElementById('id_number_status');
    
    let emailTimeout, idTimeout;
    
    // Email availability check
    emailField.addEventListener('input', function() {
        clearTimeout(emailTimeout);
        const email = this.value.trim();
        
        if (email.length < 3) {
            emailStatus.innerHTML = '';
            return;
        }
        
        if (!isValidEmail(email)) {
            emailStatus.innerHTML = '<span class="text-danger"><i class="fas fa-times-circle"></i> Invalid email format</span>';
            return;
        }
        
        emailTimeout = setTimeout(() => {
            checkAvailability('email', email, emailStatus);
        }, 500);
    });
    
    // ID Number availability check
    idNumberField.addEventListener('input', function() {
        clearTimeout(idTimeout);
        const idNumber = this.value.trim();
        
        if (idNumber.length < 3) {
            idNumberStatus.innerHTML = '';
            return;
        }
        
        idTimeout = setTimeout(() => {
            checkAvailability('id_number', idNumber, idNumberStatus);
        }, 500);
    });
    
    function checkAvailability(field, value, statusElement) {
        statusElement.innerHTML = '<span class="text-muted"><i class="fas fa-spinner fa-spin"></i> Checking...</span>';
        
        // Create URL with parameters instead of headers to avoid CORS issues
        const url = `check_availability.php?field=${field}&value=${encodeURIComponent(value)}&t=${Date.now()}`;
        
        fetch(url, {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            cache: 'no-cache'
        })
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }
            return response.json();
        })
        .then(data => {
            if (data.error) {
                statusElement.innerHTML = `<span class="text-danger"><i class="fas fa-exclamation-triangle"></i> ${data.error}</span>`;
            } else if (data.available) {
                statusElement.innerHTML = `<span class="text-success"><i class="fas fa-check-circle"></i> ${data.message}</span>`;
            } else {
                statusElement.innerHTML = `<span class="text-danger"><i class="fas fa-times-circle"></i> ${data.message}</span>`;
                if (data.existing_user) {
                    statusElement.innerHTML += `<br><small class="text-muted">Registered to: ${data.existing_user.name}</small>`;
                }
            }
        })
        .catch(error => {
            console.error('Availability check failed:', error);
            statusElement.innerHTML = `<span class="text-warning"><i class="fas fa-exclamation-triangle"></i> Check failed: ${error.message}</span>`;
        });
    }
    
    function isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }
});

// Password confirmation validation
document.addEventListener('DOMContentLoaded', function() {
    const password = document.getElementById('password');
    const confirmPassword = document.getElementById('confirm_password');
    const passwordMatchHint = document.getElementById('passwordMatchHint');
    
    function checkPasswordMatch() {
        if (confirmPassword.value === '') {
            passwordMatchHint.className = 'badge bg-secondary';
            passwordMatchHint.textContent = 'Passwords must match';
            return;
        }
        
        if (password.value === confirmPassword.value) {
            passwordMatchHint.className = 'badge bg-success';
            passwordMatchHint.textContent = '✓ Passwords match';
        } else {
            passwordMatchHint.className = 'badge bg-danger';
            passwordMatchHint.textContent = '✗ Passwords do not match';
        }
    }
    
    password.addEventListener('input', checkPasswordMatch);
    confirmPassword.addEventListener('input', checkPasswordMatch);
});

// Form validation enhancement
document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('form');
    
    form.addEventListener('submit', function(event) {
        const emailStatus = document.getElementById('email_status');
        const idNumberStatus = document.getElementById('id_number_status');
        
        // Check if availability warnings are present
        if (emailStatus && emailStatus.innerHTML.includes('already registered')) {
            event.preventDefault();
            emailStatus.scrollIntoView({ behavior: 'smooth', block: 'center' });
            emailStatus.style.animation = 'shake 0.5s';
            return false;
        }
        
        if (idNumberStatus && idNumberStatus.innerHTML.includes('already registered')) {
            event.preventDefault();
            idNumberStatus.scrollIntoView({ behavior: 'smooth', block: 'center' });
            idNumberStatus.style.animation = 'shake 0.5s';
            return false;
        }
    });
});
</script>

<style>
@keyframes shake {
    0%, 100% { transform: translateX(0); }
    25% { transform: translateX(-5px); }
    75% { transform: translateX(5px); }
}
</style>

<!-- Terms and Conditions Modal -->
<div class="modal fade" id="termsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Terms and Conditions</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <h6>1. Account Registration</h6>
                <p>By registering for an account, you agree to provide accurate and complete information.</p>
                
                <h6>2. Voting Rights</h6>
                <p>Each registered user is entitled to one vote per election. Duplicate votes are not allowed.</p>
                
                <h6>3. Security</h6>
                <p>You are responsible for maintaining the confidentiality of your account credentials.</p>
                
                <h6>4. Privacy</h6>
                <p>Your personal information will be protected and used only for voting purposes.</p>
                
                <h6>5. Code of Conduct</h6>
                <p>Users must not attempt to manipulate the voting system or engage in fraudulent activities.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
// Function to capitalize first letter of each word
function capitalizeFirstLetter(str) {
    return str.replace(/\b\w/g, function(char) {
        return char.toUpperCase();
    });
}

// Add event listeners for name fields
document.addEventListener('DOMContentLoaded', function() {
    const nameFields = ['first_name', 'middle_name', 'last_name'];
    const password = document.getElementById('password');
    const confirmPassword = document.getElementById('confirm_password');
    const matchHint = document.getElementById('passwordMatchHint');
    const togglePasswordBtn = document.getElementById('togglePassword');
    const toggleConfirmBtn = document.getElementById('toggleConfirmPassword');
    
    nameFields.forEach(function(fieldId) {
        const field = document.getElementById(fieldId);
        if (field) {
            // Capitalize on input (real-time)
            field.addEventListener('input', function() {
                const cursorPosition = this.selectionStart;
                const originalValue = this.value;
                const capitalizedValue = capitalizeFirstLetter(originalValue);
                
                if (originalValue !== capitalizedValue) {
                    this.value = capitalizedValue;
                    // Restore cursor position
                    this.setSelectionRange(cursorPosition, cursorPosition);
                }
            });
            
            // Also capitalize on blur (when user leaves the field)
            field.addEventListener('blur', function() {
                this.value = capitalizeFirstLetter(this.value);
            });
        }
    });

    // Password visibility toggles
    if (togglePasswordBtn && password) {
        togglePasswordBtn.addEventListener('click', function() {
            const isHidden = password.type === 'password';
            password.type = isHidden ? 'text' : 'password';
            this.innerHTML = isHidden ? '<i class="fas fa-eye-slash"></i>' : '<i class="fas fa-eye"></i>';
        });
    }

    if (toggleConfirmBtn && confirmPassword) {
        toggleConfirmBtn.addEventListener('click', function() {
            const isHidden = confirmPassword.type === 'password';
            confirmPassword.type = isHidden ? 'text' : 'password';
            this.innerHTML = isHidden ? '<i class="fas fa-eye-slash"></i>' : '<i class="fas fa-eye"></i>';
        });
    }

    function updateMatch() {
        if (!matchHint) return;
        const matches = password.value && confirmPassword.value && password.value === confirmPassword.value;
        matchHint.textContent = matches ? 'Passwords match' : 'Passwords must match';
        matchHint.className = 'badge ' + (matches ? 'bg-success' : 'bg-secondary');
    }

    if (password) {
        password.addEventListener('input', function() {
            updateMatch();
        });
    }

    if (confirmPassword) {
        confirmPassword.addEventListener('input', updateMatch);
        updateMatch();
    }
});
</script>

<?php 
include 'includes/footer.php'; 
?>
