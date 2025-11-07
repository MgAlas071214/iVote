-- Staff Assignments Table for OVS
-- This table manages staff assignments for different election types

USE ovs_db;

-- Create staff_assignments table
CREATE TABLE IF NOT EXISTS staff_assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    election_type ENUM('CSC', 'ColSC', 'ClassSC') NOT NULL,
    college VARCHAR(100) NULL, -- NULL for CSC, required for ColSC and ClassSC
    year_section VARCHAR(20) NULL, -- NULL for CSC and ColSC, required for ClassSC
    assigned_by INT NOT NULL, -- Admin user who made the assignment
    assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE,
    notes TEXT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_by) REFERENCES users(id) ON DELETE RESTRICT,
    -- Ensure unique assignments per user per election type/scope
    UNIQUE KEY unique_staff_assignment (user_id, election_type, college, year_section),
    -- Indexes for better performance
    INDEX idx_staff_user (user_id),
    INDEX idx_staff_type (election_type),
    INDEX idx_staff_college (college),
    INDEX idx_staff_active (is_active)
);

-- Add comments to the table
ALTER TABLE staff_assignments COMMENT = 'Manages staff assignments for different election types (CSC, ColSC, ClassSC)';

SELECT 'Staff assignments table created successfully!' as message;