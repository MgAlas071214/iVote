-- Online Voting System Database Setup
-- Created for OVS (Online Voting System)
-- Enhanced with Positions Support for School/University Elections

-- Create database
CREATE DATABASE IF NOT EXISTS ovs_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ovs_db;

-- Drop tables if they exist (for clean setup)
DROP TABLE IF EXISTS votes;
DROP TABLE IF EXISTS candidates;
DROP TABLE IF EXISTS positions;
DROP TABLE IF EXISTS elections;
DROP TABLE IF EXISTS users;

-- Create users table
CREATE TABLE users (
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
    is_active BOOLEAN DEFAULT TRUE,
    has_voted BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE elections (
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

-- Create positions table
CREATE TABLE positions (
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

-- Create candidates table
CREATE TABLE candidates (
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
    FOREIGN KEY (position_id) REFERENCES positions(id) ON DELETE CASCADE,
    UNIQUE KEY unique_candidate_per_position (election_id, position_id, name)
);

-- Create votes table
CREATE TABLE votes (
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

-- Insert default admin user
INSERT INTO users (first_name, middle_name, last_name, suffix, email, password, id_number, college, year_section, role) VALUES 
('Admin', NULL, 'User', NULL, 'admin@ovs.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ADMIN001', 'Administration', 'N/A', 'admin');

-- Insert sample election
INSERT INTO elections (title, description, election_type, college, year_section, passkey, start_date, end_date, status) VALUES 
('Student Council Election 2024', 'Annual Student Council Election for all positions. All registered students are eligible to vote.', 'CSC', NULL, NULL, 'SAMPLE2024', '2024-01-15 09:00:00', '2024-01-20 18:00:00', 'active');

-- Insert positions for the election
INSERT INTO positions (election_id, name, description, max_votes, display_order) VALUES 
(1, 'President', 'Student Council President - leads the student body and represents students to administration', 1, 1),
(1, 'Vice President', 'Student Council Vice President - assists the president and leads in their absence', 1, 2),
(1, 'Secretary', 'Student Council Secretary - maintains records and handles correspondence', 1, 3),
(1, 'Treasurer', 'Student Council Treasurer - manages finances and budgets', 1, 4),
(1, 'Auditor', 'Student Council Auditor - reviews financial records and ensures transparency', 1, 5),
(1, 'PRO', 'Public Relations Officer - handles communications and public relations', 1, 6),
(1, 'Board Member', 'Student Council Board Members - general council members', 3, 7);

-- Insert sample candidates
INSERT INTO candidates (election_id, position_id, name, college, year_section, platform, slogan) VALUES 
-- President candidates
(1, 1, 'John Smith', 'Computer Science', '4th Year - A', 'Improving campus facilities and student services through technology integration and better communication channels.', 'Leading with Innovation'),
(1, 1, 'Sarah Johnson', 'Business Administration', '4th Year - B', 'Advocating for student rights, affordable education, and enhanced campus life experiences.', 'Your Voice, Our Future'),
-- Vice President candidates
(1, 2, 'Michael Brown', 'Engineering', '3rd Year - A', 'Supporting the president while focusing on academic excellence and student welfare programs.', 'Excellence in Service'),
(1, 2, 'Emily Davis', 'Psychology', '3rd Year - B', 'Promoting mental health awareness and creating inclusive campus environment for all students.', 'Unity and Progress'),
-- Secretary candidates
(1, 3, 'David Wilson', 'Information Technology', '2nd Year - A', 'Ensuring transparent communication and efficient record-keeping for all student council activities.', 'Transparency First'),
-- Treasurer candidates
(1, 4, 'Lisa Anderson', 'Accounting', '4th Year - A', 'Managing student funds responsibly and ensuring budget transparency for all council projects.', 'Trust and Accountability'),
-- Auditor candidates
(1, 5, 'Robert Miller', 'Finance', '3rd Year - A', 'Maintaining financial integrity and ensuring proper use of student funds through regular audits.', 'Integrity Matters'),
-- PRO candidates
(1, 6, 'Maria Garcia', 'Communications', '2nd Year - B', 'Enhancing student engagement through effective communication and social media presence.', 'Connect and Engage'),
-- Board Member candidates
(1, 7, 'James Taylor', 'Liberal Arts', '1st Year - A', 'Representing first-year students and ensuring their voices are heard in council decisions.', 'Fresh Perspectives'),
(1, 7, 'Anna Rodriguez', 'Nursing', '2nd Year - A', 'Advocating for health and wellness programs while supporting academic initiatives.', 'Care and Commitment'),
(1, 7, 'Kevin Lee', 'Mathematics', '3rd Year - B', 'Promoting STEM education and supporting academic excellence across all disciplines.', 'Logic and Leadership');

-- Insert sample users (password is 'password123' for all)
INSERT INTO users (first_name, middle_name, last_name, suffix, email, password, id_number, college, year_section, role) VALUES 
('Alice', 'Marie', 'Johnson', NULL, 'alice@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '2024001', 'Computer Science', '4th Year - A', 'user'),
('Bob', 'James', 'Wilson', 'Jr.', 'bob@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '2024002', 'Information Technology', '3rd Year - B', 'user'),
('Carol', 'Ann', 'Davis', NULL, 'carol@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '2024003', 'Business Administration', '2nd Year - A', 'user'),
('David', NULL, 'Brown', 'III', 'david@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '2024004', 'Engineering', '1st Year - C', 'user'),
('Eva', 'Rosa', 'Martinez', 'Sr.', 'eva@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '2024005', 'Psychology', '4th Year - B', 'user');

-- Create indexes for better performance
CREATE INDEX idx_elections_status ON elections(status);
CREATE INDEX idx_elections_dates ON elections(start_date, end_date);
CREATE INDEX idx_elections_type ON elections(election_type);
CREATE INDEX idx_elections_passkey ON elections(passkey);
CREATE INDEX idx_positions_election ON positions(election_id);
CREATE INDEX idx_candidates_election_position ON candidates(election_id, position_id);
CREATE INDEX idx_votes_user_election ON votes(user_id, election_id);
CREATE INDEX idx_votes_position ON votes(position_id);
CREATE INDEX idx_users_id_number ON users(id_number);

-- Show table structure
DESCRIBE users;
DESCRIBE elections;
DESCRIBE positions;
DESCRIBE candidates;
DESCRIBE votes;

-- Show sample data
SELECT 'Users' as table_name, COUNT(*) as count FROM users
UNION ALL
SELECT 'Elections', COUNT(*) FROM elections
UNION ALL
SELECT 'Positions', COUNT(*) FROM positions
UNION ALL
SELECT 'Candidates', COUNT(*) FROM candidates
UNION ALL
SELECT 'Votes', COUNT(*) FROM votes;
