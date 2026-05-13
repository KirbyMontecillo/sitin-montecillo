<?php
session_start();
require_once 'db/db.php';

try {
    // Create computers table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS computers (
            id INT PRIMARY KEY AUTO_INCREMENT,
            lab VARCHAR(50) NOT NULL,
            computer_number INT NOT NULL,
            status ENUM('available', 'reserved', 'in-use', 'maintenance') DEFAULT 'available',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_computer (lab, computer_number)
        )
    ");

    // Create reservations table
    $pdo->exec("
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
            FOREIGN KEY (computer_id) REFERENCES computers(id),
            FOREIGN KEY (student_id) REFERENCES students(student_id)
        )
    ");

    // Create reservation_logs table for history
    $pdo->exec("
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
            FOREIGN KEY (reservation_id) REFERENCES reservations(id)
        )
    ");

    // Create notifications table
    $pdo->exec("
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
            FOREIGN KEY (student_id) REFERENCES students(student_id),
            INDEX idx_student_read (student_id, is_read),
            INDEX idx_created (created_at)
        )
    ");

    // Add computer_id column to sitin table if it doesn't exist
    $stmt = $pdo->prepare("SHOW COLUMNS FROM sitin LIKE 'computer_id'");
    $stmt->execute();
    if ($stmt->rowCount() == 0) {
        $pdo->exec("ALTER TABLE sitin ADD COLUMN computer_id INT NULL AFTER lab");
    }

    echo "Database tables created successfully!";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
