<?php
// Set timezone to Philippine Time
date_default_timezone_set('Asia/Manila');

// Database configuration
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'ovs_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Initialize global PDO connection
$pdo = getDBConnection();

// Create database connection
function getDBConnection() {
    try {
        $pdo = new PDO(
            "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4",
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]
        );
        return $pdo;
    } catch (PDOException $e) {
        // Log the error for debugging
        error_log("Database connection failed: " . $e->getMessage());
        
        // Return null instead of dying to allow graceful error handling
        return null;
    }
}

// Initialize database if not exists
function initDatabase() {
    try {
        $pdo = new PDO(
            "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";charset=utf8mb4",
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]
        );
        
        // Create database if not exists
        $pdo->exec("CREATE DATABASE IF NOT EXISTS " . DB_NAME . " CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE " . DB_NAME);
        
        // Create tables aligned with app schema
        $sql = "
        CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            first_name VARCHAR(50) NOT NULL,
            middle_name VARCHAR(50),
            last_name VARCHAR(50) NOT NULL,
            suffix VARCHAR(10),
            email VARCHAR(100) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            id_number VARCHAR(50) UNIQUE NOT NULL,
            college VARCHAR(100) NOT NULL,
            year_section VARCHAR(50) NOT NULL,
            avatar VARCHAR(255),
            role ENUM('user', 'admin') DEFAULT 'user',
            has_voted BOOLEAN DEFAULT FALSE,
            is_active BOOLEAN DEFAULT TRUE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        );
        
        CREATE TABLE IF NOT EXISTS elections (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(200) NOT NULL,
            description TEXT,
            election_type ENUM('CSC', 'ColSC', 'ClassSC') NOT NULL DEFAULT 'CSC',
            college VARCHAR(100) NULL,
            year_section VARCHAR(50) NULL,
            passkey VARCHAR(16) NULL,
            start_date DATETIME NOT NULL,
            end_date DATETIME NOT NULL,
            status ENUM('active', 'inactive', 'completed') DEFAULT 'inactive',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        );
        
        CREATE TABLE IF NOT EXISTS positions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            election_id INT NOT NULL,
            name VARCHAR(100) NOT NULL,
            description TEXT,
            max_votes INT DEFAULT 1,
            display_order INT DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (election_id) REFERENCES elections(id) ON DELETE CASCADE,
            UNIQUE KEY unique_position_per_election (election_id, name)
        );
        
        CREATE TABLE IF NOT EXISTS candidates (
            id INT AUTO_INCREMENT PRIMARY KEY,
            election_id INT NOT NULL,
            position_id INT NOT NULL,
            name VARCHAR(100) NOT NULL,
            college VARCHAR(100),
            year_section VARCHAR(50),
            photo VARCHAR(255),
            platform TEXT,
            slogan VARCHAR(255),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (election_id) REFERENCES elections(id) ON DELETE CASCADE,
            FOREIGN KEY (position_id) REFERENCES positions(id) ON DELETE CASCADE
        );
        
        CREATE TABLE IF NOT EXISTS votes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            election_id INT NOT NULL,
            position_id INT NOT NULL,
            candidate_id INT NOT NULL,
            vote_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (election_id) REFERENCES elections(id) ON DELETE CASCADE,
            FOREIGN KEY (position_id) REFERENCES positions(id) ON DELETE CASCADE,
            FOREIGN KEY (candidate_id) REFERENCES candidates(id) ON DELETE CASCADE,
            UNIQUE KEY unique_vote_per_candidate (user_id, election_id, position_id, candidate_id)
        );

        -- Sessions table for enhanced authentication tracking
        CREATE TABLE IF NOT EXISTS user_sessions (
            id VARCHAR(128) PRIMARY KEY,
            user_id INT NOT NULL,
            ip_address VARCHAR(45) NOT NULL,
            user_agent TEXT,
            last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            expires_at TIMESTAMP NOT NULL,
            is_active BOOLEAN DEFAULT TRUE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_user_id (user_id),
            INDEX idx_expires_at (expires_at),
            INDEX idx_is_active (is_active)
        );

        -- Staff assignments table for election staffing
        CREATE TABLE IF NOT EXISTS staff_assignments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            election_type ENUM('CSC', 'ColSC', 'ClassSC') NOT NULL,
            college VARCHAR(100) NULL,
            year_section VARCHAR(20) NULL,
            assigned_by INT NOT NULL,
            assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            is_active BOOLEAN DEFAULT TRUE,
            notes TEXT NULL,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (assigned_by) REFERENCES users(id) ON DELETE RESTRICT,
            UNIQUE KEY unique_staff_assignment (user_id, election_type, college, year_section),
            INDEX idx_staff_user (user_id),
            INDEX idx_staff_type (election_type),
            INDEX idx_staff_college (college),
            INDEX idx_staff_active (is_active)
        );
        ";
        
        $pdo->exec($sql);

        // Ensure any legacy unique constraint on candidates is dropped to allow duplicate names
        try {
            $idxStmt = $pdo->query("SHOW INDEX FROM candidates WHERE Key_name = 'unique_candidate_per_position'");
            $indexes = $idxStmt->fetchAll(PDO::FETCH_ASSOC);
            if (!empty($indexes)) {
                $pdo->exec("ALTER TABLE candidates DROP INDEX unique_candidate_per_position");
            }
        } catch (PDOException $e) {
            // Log and continue if dropping index fails in certain environments
            error_log('Candidates unique index drop skipped: ' . $e->getMessage());
        }
        
        // Ensure default admin exists with credentials: email 'admin@ovs.com' and password 'admin123'
        require_once __DIR__ . '/../includes/security.php';
        
        // First, try to find the target admin account by email
        $stmt = $pdo->prepare("SELECT id, email, password FROM users WHERE email = ? LIMIT 1");
        $stmt->execute(['admin@ovs.com']);
        $targetAdmin = $stmt->fetch();

        if ($targetAdmin) {
            // Ensure the password is set to admin123
            if (!PasswordSecurity::verify('admin123', $targetAdmin['password'])) {
                $newHash = PasswordSecurity::hash('admin123');
                $updateStmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $updateStmt->execute([$newHash, $targetAdmin['id']]);
            }
        } else {
            // Target admin doesn't exist; migrate any 'admin' user or create a fresh one
            $stmt = $pdo->prepare("SELECT id, email FROM users WHERE email = ? LIMIT 1");
            $stmt->execute(['admin']);
            $legacyAdmin = $stmt->fetch();

            $newHash = PasswordSecurity::hash('admin123');
            if ($legacyAdmin) {
                // Rename legacy 'admin' account to 'admin@ovs.com' and set password
                $updateStmt = $pdo->prepare("UPDATE users SET email = ?, password = ? WHERE id = ?");
                $updateStmt->execute(['admin@ovs.com', $newHash, $legacyAdmin['id']]);
            } else {
                // Create default admin account with requested credentials
                $stmt = $pdo->prepare("INSERT INTO users (first_name, middle_name, last_name, suffix, email, password, id_number, college, year_section, role) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute(['Admin', '', 'User', NULL, 'admin@ovs.com', $newHash, 'ADMIN001', 'Administration', 'N/A', 'admin']);
            }
        }
        
        return true;
    } catch (PDOException $e) {
        die("Database initialization failed: " . $e->getMessage());
    }
}
?>
