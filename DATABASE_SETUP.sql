-- ============================================================================
-- SIT-IN MANAGEMENT SYSTEM - COMPLETE DATABASE SETUP
-- ============================================================================
-- Database: sit_in_db
-- Created: April 2026
-- 
-- This SQL file contains all the commands needed to set up the database
-- on another PC. Import this file into your MySQL server.
-- ============================================================================

-- Create database
CREATE DATABASE IF NOT EXISTS sit_in_db;
USE sit_in_db;

-- ============================================================================
-- TABLE 1: STUDENTS
-- ============================================================================
-- Stores all registered student accounts
CREATE TABLE IF NOT EXISTS students (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_id VARCHAR(50) UNIQUE NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    middle_name VARCHAR(100),
    course VARCHAR(100),
    course_level VARCHAR(50),
    email VARCHAR(100) UNIQUE NOT NULL,
    address TEXT,
    password VARCHAR(255) NOT NULL,
    profile_image VARCHAR(255) NULL,
    sessions INT DEFAULT 30,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_student_id (student_id),
    INDEX idx_email (email)
);

-- ============================================================================
-- TABLE 2: SITIN
-- ============================================================================
-- Records of student sit-in sessions in labs
CREATE TABLE IF NOT EXISTS sitin (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_id VARCHAR(50) NOT NULL,
    programming_language VARCHAR(100),
    lab VARCHAR(50),
    computer_id INT NULL,
    status ENUM('active', 'done') DEFAULT 'active',
    task_status ENUM('completed', 'in progress', 'needs follow-up') DEFAULT 'in progress',
    points_awarded INT DEFAULT 0,
    login_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    logout_time TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE,
    INDEX idx_student_id (student_id),
    INDEX idx_status (status),
    INDEX idx_login_time (login_time)
);

-- ============================================================================
-- TABLE 3: COMPUTERS
-- ============================================================================
-- Stores available computers in laboratories
CREATE TABLE IF NOT EXISTS computers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    lab VARCHAR(50) NOT NULL,
    computer_number INT NOT NULL,
    status ENUM('available', 'reserved', 'in-use', 'maintenance') DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_computer (lab, computer_number),
    INDEX idx_lab (lab),
    INDEX idx_status (status)
);

-- ============================================================================
-- TABLE 4: RESERVATIONS
-- ============================================================================
-- Student computer reservation requests
CREATE TABLE IF NOT EXISTS reservations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_id VARCHAR(50) NOT NULL,
    computer_id INT NOT NULL,
    lab VARCHAR(50) NOT NULL,
    computer_number INT NOT NULL,
    programming_language VARCHAR(100),
    purpose TEXT,
    reservation_date DATE NOT NULL,
    reservation_time TIME NOT NULL,
    status ENUM('pending', 'accepted', 'denied', 'completed', 'cancelled') DEFAULT 'pending',
    admin_notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (computer_id) REFERENCES computers(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE,
    INDEX idx_student_id (student_id),
    INDEX idx_lab (lab),
    INDEX idx_status (status),
    INDEX idx_reservation_date (reservation_date)
);

-- ============================================================================
-- TABLE 5: RESERVATION_LOGS
-- ============================================================================
-- Historical logs of all reservations
CREATE TABLE IF NOT EXISTS reservation_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    reservation_id INT NOT NULL,
    student_id VARCHAR(50) NOT NULL,
    lab VARCHAR(50) NOT NULL,
    computer_number INT NOT NULL,
    programming_language VARCHAR(100),
    purpose TEXT,
    reservation_date DATE NOT NULL,
    reservation_time TIME NOT NULL,
    status VARCHAR(50),
    admin_notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE,
    INDEX idx_student_id (student_id),
    INDEX idx_created_at (created_at)
);

-- ============================================================================
-- TABLE 6: NOTIFICATIONS
-- ============================================================================
-- Student notifications for reservations, check-ins, check-outs, etc.
CREATE TABLE IF NOT EXISTS notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_id VARCHAR(50) NOT NULL,
    type VARCHAR(50) NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    related_id INT,
    related_type VARCHAR(50),
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE,
    INDEX idx_student_read (student_id, is_read),
    INDEX idx_created (created_at)
);

-- ============================================================================
-- TABLE 7: ANNOUNCEMENTS
-- ============================================================================
-- Admin announcements posted to dashboard
CREATE TABLE IF NOT EXISTS announcements (
    id INT PRIMARY KEY AUTO_INCREMENT,
    content TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_created_at (created_at)
);

-- ============================================================================
-- TABLE 8: LAB_SOFTWARE
-- ============================================================================
-- Available software in each laboratory
CREATE TABLE IF NOT EXISTS lab_software (
    id INT PRIMARY KEY AUTO_INCREMENT,
    lab VARCHAR(50) NOT NULL,
    software_name VARCHAR(255) NOT NULL,
    version VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_lab_software (lab, software_name),
    INDEX idx_lab (lab),
    INDEX idx_created_at (created_at)
);

-- ============================================================================
-- TABLE 9: SYSTEM_SETTINGS
-- ============================================================================
-- System configuration and feature toggles
CREATE TABLE IF NOT EXISTS system_settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value VARCHAR(255),
    description TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_key (setting_key)
);

-- ============================================================================
-- TABLE 8: SITIN_RATINGS
-- ============================================================================
-- Admin and student ratings for sit-in sessions
CREATE TABLE IF NOT EXISTS sitin_ratings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    sitin_id INT NOT NULL,
    rating INT CHECK (rating >= 1 AND rating <= 5),
    comment TEXT,
    rating_from ENUM('admin', 'student') DEFAULT 'admin',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (sitin_id) REFERENCES sitin(id) ON DELETE CASCADE,
    INDEX idx_sitin_id (sitin_id),
    INDEX idx_created_at (created_at)
);

-- ============================================================================
-- Optional: SEED INITIAL DATA
-- ============================================================================
-- Uncomment the INSERT statements below if you want to seed initial data

-- Insert sample admin account (student_id: admin, password: admin123)
-- INSERT INTO students (student_id, last_name, first_name, email, password, course_level) 
-- VALUES ('admin', 'Administrator', 'System', 'admin@sitin.local', '$2y$10$...', 'admin');

-- Insert sample computers for labs
-- INSERT INTO computers (lab, computer_number, status) VALUES 
-- ('524', 1, 'available'), ('524', 2, 'available'), ('524', 3, 'available'),
-- ('526', 1, 'available'), ('526', 2, 'available'), ('526', 3, 'available'),
-- ('530', 1, 'available'), ('530', 2, 'available'),
-- ('542', 1, 'available'), ('542', 2, 'available'),
-- ('544', 1, 'available'), ('544', 2, 'available');

-- ============================================================================
-- Optional: alter existing sitin table to add leaderboard columns
-- ============================================================================
-- Use these statements if the database already exists and you need to add the
-- new leaderboard fields without recreating the table.
ALTER TABLE sitin
    ADD COLUMN IF NOT EXISTS task_status ENUM('completed', 'in progress', 'needs follow-up') DEFAULT 'in progress' AFTER status;
ALTER TABLE sitin
    ADD COLUMN IF NOT EXISTS points_awarded INT DEFAULT 0 AFTER task_status;

-- Update students table if columns are missing
ALTER TABLE students
    ADD COLUMN IF NOT EXISTS profile_image VARCHAR(255) NULL AFTER password;
ALTER TABLE students
    MODIFY COLUMN sessions INT DEFAULT 30;

-- ============================================================================
-- SEED DATA: WICKED & WIZARD OF OZ STUDENTS
-- ============================================================================
-- All passwords are '123123' (hashed)
INSERT INTO students (student_id, first_name, last_name, course, course_level, email, password, sessions) VALUES 
('1101', 'Elphaba', 'Thropp', 'BSCS', '3', 'elphaba.thropp@oz.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 30),
('1102', 'Glinda', 'Upland', 'BSED', '2', 'glinda.upland@oz.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 28),
('1103', 'Dorothy', 'Gale', 'BSIT', '1', 'dorothy.gale@oz.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 30),
('1104', 'Scarecrow', 'Hunk', 'BSCS', '4', 'scarecrow@oz.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 30),
('1105', 'Tin', 'Man', 'BSIT', '4', 'tinman@oz.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 30),
('1106', 'Cowardly', 'Lion', 'BSBA', '2', 'lion@oz.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 30),
('1107', 'Oscar', 'Diggs', 'BSIT', '3', 'wizard@oz.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 30),
('1108', 'Madame', 'Morrible', 'BSED', '4', 'morrible@wicked.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 30),
('1109', 'Fiyero', 'Tigelaar', 'BSBA', '3', 'fiyero@oz.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 30),
('1110', 'Nessarose', 'Thropp', 'BSCS', '2', 'nessarose@wicked.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 30);

-- ============================================================================
-- END OF DATABASE SETUP
-- ============================================================================
