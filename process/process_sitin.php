<?php
session_start();
if (!isset($_SESSION['student_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}
require_once '../db/db.php';
require_once 'helpers_notifications.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../admin/dashboard.php");
    exit();
}

$student_id = trim($_POST['student_id']);
$programming_language = trim($_POST['programming_language']);
$lab = trim($_POST['lab']);
$computer_id = isset($_POST['computer_id']) ? (int)$_POST['computer_id'] : null;

if (empty($student_id) || empty($programming_language) || empty($lab)) {
    $_SESSION['error'] = "Please fill in all fields.";
    header("Location: ../admin/dashboard.php");
    exit();
}

try {
    // Ensure computer_id column exists in sitin table
    $stmt = $pdo->prepare("SHOW COLUMNS FROM sitin LIKE 'computer_id'");
    $stmt->execute();
    if ($stmt->rowCount() == 0) {
        $pdo->exec("ALTER TABLE sitin ADD COLUMN computer_id INT NULL AFTER lab");
    }

    // Get student's last name
    $stmt = $pdo->prepare("SELECT last_name FROM students WHERE student_id = ?");
    $stmt->execute([$student_id]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$student) {
        $_SESSION['error'] = "Student not found.";
        header("Location: ../admin/dashboard.php");
        exit();
    }

    // Check if student already has an active sit-in
    $stmt = $pdo->prepare("SELECT id FROM sitin WHERE student_id = ? AND status = 'active'");
    $stmt->execute([$student_id]);
    $active_sitin = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($active_sitin) {
        $_SESSION['error'] = "Student " . $student_id . " is already sitting in. Please log them out first.";
        header("Location: ../admin/dashboard.php");
        exit();
    }
    
    // Check if lab and computer_id are valid (optional: if admin assigns specific computer)
    if ($computer_id) {
        // Verify computer exists and belongs to the lab
        $stmt = $pdo->prepare("SELECT id FROM computers WHERE id = ? AND lab = ?");
        $stmt->execute([$computer_id, $lab]);
        if (!$stmt->fetch()) {
            $_SESSION['error'] = "Invalid computer for this lab.";
            header("Location: ../admin/dashboard.php");
            exit();
        }
        
        // Mark computer as in-use
        $stmt = $pdo->prepare("UPDATE computers SET status = 'in-use' WHERE id = ?");
        $stmt->execute([$computer_id]);
    }

    // Ensure task_status column exists in sitin table
    $stmt = $pdo->prepare("SHOW COLUMNS FROM sitin LIKE 'task_status'");
    $stmt->execute();
    if ($stmt->rowCount() == 0) {
        $pdo->exec("ALTER TABLE sitin ADD COLUMN task_status ENUM('completed', 'in progress', 'needs follow-up') DEFAULT 'in progress' AFTER status");
    }

    // Ensure points_awarded column exists in sitin table
    $stmt = $pdo->prepare("SHOW COLUMNS FROM sitin LIKE 'points_awarded'");
    $stmt->execute();
    if ($stmt->rowCount() == 0) {
        $pdo->exec("ALTER TABLE sitin ADD COLUMN points_awarded INT DEFAULT 0 AFTER task_status");
    }
    
    // Insert sit-in record with optional computer_id
    $stmt = $pdo->prepare("INSERT INTO sitin (student_id, programming_language, lab, computer_id) VALUES (?, ?, ?, ?)");
    $stmt->execute([$student_id, $programming_language, $lab, $computer_id]);
    
    $sitin_id = $pdo->lastInsertId();
    
    // Mark associated reservation as completed if it exists
    $stmt = $pdo->prepare("
        UPDATE reservations 
        SET status = 'completed' 
        WHERE student_id = ? AND status = 'accepted' AND reservation_date = CURRENT_DATE
        AND lab = ?
    ");
    $stmt->execute([$student_id, $lab]);

    // Create check-in notification
    $computer_info = $computer_id ? " on Computer #" . ($computer_id) : "";
    createNotification(
        $student_id,
        'check-in',
        'Check-in Confirmed',
        'You have successfully checked in to Lab ' . $lab . $computer_info . ' for ' . $programming_language . '.',
        $sitin_id,
        'sitin'
    );
    
    $_SESSION['success'] = "Student " . $student_id . " " . htmlspecialchars($student['last_name']) . " has been logged in successfully.";
    header("Location: ../admin/sitin.php");
    exit();
} catch (Exception $e) {
    $_SESSION['error'] = "Failed to log sit-in: " . $e->getMessage();
    header("Location: ../admin/dashboard.php");
    exit();
}
?>