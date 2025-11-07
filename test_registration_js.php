<?php
// Simple test page to verify JavaScript validation is working
?>
<!DOCTYPE html>
<html>
<head>
    <title>Registration JS Test</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container mt-5">
        <h2>Registration JavaScript Test</h2>
        
        <div class="mb-3">
            <label for="test_email" class="form-label">Test Email</label>
            <input type="email" class="form-control" id="test_email" placeholder="Enter email to test">
            <div class="form-text" id="test_email_status"></div>
        </div>
        
        <div class="mb-3">
            <label for="test_id" class="form-label">Test ID Number</label>
            <input type="text" class="form-control" id="test_id" placeholder="Enter ID to test">
            <div class="form-text" id="test_id_status"></div>
        </div>
        
        <div class="alert alert-info">
            <h5>Test These Values:</h5>
            <ul>
                <li><strong>Email:</strong> admin@ovs.com (should show "already registered")</li>
                <li><strong>Email:</strong> test@example.com (should show "available")</li>
                <li><strong>ID:</strong> ADMIN001 (should show "already registered")</li>
                <li><strong>ID:</strong> TEST123 (should show "available")</li>
            </ul>
        </div>
        
        <div id="console_output" class="alert alert-dark">
            <strong>Console Output:</strong>
            <div id="log_messages"></div>
        </div>
    </div>

<script>
// Test the availability checking function
function log(message) {
    const logDiv = document.getElementById('log_messages');
    logDiv.innerHTML += '<div>' + new Date().toLocaleTimeString() + ': ' + message + '</div>';
}

function checkAvailability(field, value, statusElement) {
    log(`Checking ${field}: ${value}`);
    statusElement.innerHTML = '<span class="text-muted"><i class="fas fa-spinner fa-spin"></i> Checking...</span>';
    
    fetch(`check_availability.php?field=${field}&value=${encodeURIComponent(value)}`, {
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => {
        log(`Response status: ${response.status}`);
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
    })
    .then(data => {
        log(`Response data: ${JSON.stringify(data)}`);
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
        log(`Error: ${error.message}`);
        statusElement.innerHTML = `<span class="text-warning"><i class="fas fa-exclamation-triangle"></i> Check failed: ${error.message}</span>`;
    });
}

// Set up event listeners
document.addEventListener('DOMContentLoaded', function() {
    log('DOM loaded, setting up event listeners');
    
    const emailField = document.getElementById('test_email');
    const idField = document.getElementById('test_id');
    const emailStatus = document.getElementById('test_email_status');
    const idStatus = document.getElementById('test_id_status');
    
    let emailTimeout, idTimeout;
    
    emailField.addEventListener('input', function() {
        clearTimeout(emailTimeout);
        const email = this.value.trim();
        if (email.length < 3) {
            emailStatus.innerHTML = '';
            return;
        }
        emailTimeout = setTimeout(() => {
            checkAvailability('email', email, emailStatus);
        }, 500);
    });
    
    idField.addEventListener('input', function() {
        clearTimeout(idTimeout);
        const id = this.value.trim();
        if (id.length < 3) {
            idStatus.innerHTML = '';
            return;
        }
        idTimeout = setTimeout(() => {
            checkAvailability('id_number', id, idStatus);
        }, 500);
    });
    
    log('Event listeners set up successfully');
});
</script>
</body>
</html>