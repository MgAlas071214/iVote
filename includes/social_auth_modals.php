<?php
// Include social auth configuration
require_once __DIR__ . '/../config/social_auth.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>

<!-- Social Media Authentication Modals -->

<!-- Google Auth Modal -->
<div class="modal fade" id="googleAuthModal" tabindex="-1" aria-labelledby="googleAuthModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title" id="googleAuthModalLabel">
                    <i class="fab fa-google text-danger me-2"></i>Google Authentication
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <div class="mb-3">
                    <p class="text-muted">Scan the QR code with your mobile device or click the button below to authenticate with Google.</p>
                </div>
                
                <div class="mb-4">
                    <div class="qr-code-container p-3 bg-light rounded" id="googleQRContainer">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <p class="mt-2 mb-0 text-muted">Generating QR Code...</p>
                    </div>
                </div>
                
                <div class="d-grid gap-2">
                    <a href="#" class="btn btn-danger" id="googleAuthBtn">
                        <i class="fab fa-google me-2"></i>Continue with Google
                    </a>
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                        Cancel
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Facebook Auth Modal -->
<div class="modal fade" id="facebookAuthModal" tabindex="-1" aria-labelledby="facebookAuthModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title" id="facebookAuthModalLabel">
                    <i class="fab fa-facebook text-primary me-2"></i>Facebook Authentication
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <div class="mb-3">
                    <p class="text-muted">Scan the QR code with your mobile device or click the button below to authenticate with Facebook.</p>
                </div>
                
                <div class="mb-4">
                    <div class="qr-code-container p-3 bg-light rounded" id="facebookQRContainer">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <p class="mt-2 mb-0 text-muted">Generating QR Code...</p>
                    </div>
                </div>
                
                <div class="d-grid gap-2">
                    <a href="#" class="btn btn-primary" id="facebookAuthBtn">
                        <i class="fab fa-facebook me-2"></i>Continue with Facebook
                    </a>
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                        Cancel
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>



<script>
// Social Authentication Modal JavaScript
document.addEventListener('DOMContentLoaded', function() {
    // Generate QR codes and set auth URLs when modals are shown
    const modals = [
        {
            id: 'googleAuthModal',
            provider: 'google',
            qrContainer: 'googleQRContainer',
            authBtn: 'googleAuthBtn',
            configured: <?php echo isGoogleConfigured() ? 'true' : 'false'; ?>,
            getAuthURL: function() {
                <?php if (isGoogleConfigured()): ?>
                return '<?php echo addslashes(getGoogleAuthURL()); ?>';
                <?php else: ?>
                return null;
                <?php endif; ?>
            }
        },
        {
            id: 'facebookAuthModal',
            provider: 'facebook',
            qrContainer: 'facebookQRContainer',
            authBtn: 'facebookAuthBtn',
            configured: <?php echo isFacebookConfigured() ? 'true' : 'false'; ?>,
            getAuthURL: function() {
                <?php if (isFacebookConfigured()): ?>
                return '<?php echo addslashes(getFacebookAuthURL()); ?>';
                <?php else: ?>
                return null;
                <?php endif; ?>
            }
        }
    ];
    
    modals.forEach(function(modalConfig) {
        const modal = document.getElementById(modalConfig.id);
        const qrContainer = document.getElementById(modalConfig.qrContainer);
        const authBtn = document.getElementById(modalConfig.authBtn);
        
        if (modal && qrContainer && authBtn) {
            modal.addEventListener('show.bs.modal', function() {
                if (!modalConfig.configured) {
                    // Show configuration error message
                    qrContainer.innerHTML = `
                        <div class="alert alert-warning text-center" role="alert">
                            <i class="fas fa-exclamation-triangle mb-2" style="font-size: 2rem;"></i>
                            <h6>OAuth Not Configured</h6>
                            <p class="mb-0 small">This ${modalConfig.provider} authentication is not configured. Please contact the administrator to set up OAuth credentials.</p>
                        </div>
                    `;
                    authBtn.style.display = 'none';
                    return;
                }
                
                const authURL = modalConfig.getAuthURL();
                if (!authURL) {
                    qrContainer.innerHTML = `
                        <div class="alert alert-danger text-center" role="alert">
                            <i class="fas fa-times-circle mb-2" style="font-size: 2rem;"></i>
                            <h6>Authentication Error</h6>
                            <p class="mb-0 small">Unable to generate authentication URL. Please try again later.</p>
                        </div>
                    `;
                    authBtn.style.display = 'none';
                    return;
                }
                
                const qrCodeURL = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' + encodeURIComponent(authURL);
                
                // Set the auth button URL
                authBtn.href = authURL;
                authBtn.style.display = 'block';
                
                // Generate QR code
                qrContainer.innerHTML = `
                    <img src="${qrCodeURL}" alt="QR Code" class="img-fluid" style="max-width: 200px;">
                    <p class="mt-2 mb-0 text-muted small">Scan with your mobile device</p>
                `;
            });
            
            // Reset QR container when modal is hidden
            modal.addEventListener('hidden.bs.modal', function() {
                qrContainer.innerHTML = `
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-2 mb-0 text-muted">Generating QR Code...</p>
                `;
                authBtn.style.display = 'block';
            });
        }
    });
});
</script>

<style>
.qr-code-container {
    min-height: 250px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
}

.modal-content {
    border: none;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
}

.modal-header {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
}

.btn {
    border-radius: 8px;
    font-weight: 500;
}

.btn:hover {
    transform: translateY(-1px);
    transition: all 0.2s ease;
}
</style>