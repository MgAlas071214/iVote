<?php
require_once 'config/database.php';

try {
    $pdo = getDBConnection();
    
    // Create staff_assignments table
    $sql = "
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
    )";
    
    $pdo->exec($sql);
    echo "Staff assignments table created successfully!\n";
    
    // Verify the table was created
    $stmt = $pdo->prepare("SHOW TABLES LIKE 'staff_assignments'");
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        echo "Table 'staff_assignments' exists in database.\n";
        
        // Show table structure
        $stmt2 = $pdo->prepare('DESCRIBE staff_assignments');
        $stmt2->execute();
        $columns = $stmt2->fetchAll();
        
        echo "\nTable structure:\n";
        foreach ($columns as $row) {
            echo $row['Field'] . " - " . $row['Type'] . "\n";
        }
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>