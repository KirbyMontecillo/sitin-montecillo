<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header("Location: ../login.php");
    exit();
}
require_once '../db/db.php';

$sitin_id = $_POST['sitin_id'] ?? null;
$rating = $_POST['rating'] ?? null;
$comment = $_POST['comment'] ?? '';

// Validate inputs
if (!$sitin_id || !$rating || $rating < 1 || $rating > 5) {
    $_SESSION['error'] = "Invalid rating. Please select 1-5 stars.";
    header("Location: ../student_sitin_history.php");
    exit();
}

try {
    // First, ensure sitin_ratings table has required columns
    $stmt = $pdo->prepare("SHOW COLUMNS FROM sitin_ratings LIKE 'rating_from'");
    $stmt->execute();
    if ($stmt->rowCount() === 0) {
        $pdo->exec("ALTER TABLE sitin_ratings ADD COLUMN rating_from VARCHAR(20) DEFAULT 'admin'");
    }

    // Check if this sitin belongs to the student
    $stmt = $pdo->prepare("SELECT id FROM sitin WHERE id = ? AND student_id = ?");
    $stmt->execute([$sitin_id, $_SESSION['student_id']]);
    if (!$stmt->fetch()) {
        $_SESSION['error'] = "Session not found.";
        header("Location: ../student_sitin_history.php");
        exit();
    }

    // Check if student already rated this session
    $stmt = $pdo->prepare("SELECT id FROM sitin_ratings WHERE sitin_id = ? AND rating_from = 'student'");
    $stmt->execute([$sitin_id]);
    $existing = $stmt->fetch();

    if ($existing) {
        // Update existing rating
        $stmt = $pdo->prepare("UPDATE sitin_ratings SET rating = ?, comment = ?, updated_at = NOW() WHERE sitin_id = ? AND rating_from = 'student'");
        $stmt->execute([$rating, $comment, $sitin_id]);
        $_SESSION['success'] = "Your rating has been updated successfully.";
    } else {
        // Insert new rating - only insert columns that exist
        $stmt = $pdo->prepare("INSERT INTO sitin_ratings (sitin_id, rating, comment, rating_from, created_at) VALUES (?, ?, ?, 'student', NOW())");
        $stmt->execute([$sitin_id, $rating, $comment]);
        $_SESSION['success'] = "Thank you for your feedback!";
    }

    header("Location: ../student_sitin_history.php");
    exit();
} catch (Exception $e) {
    $_SESSION['error'] = "Failed to save rating: " . $e->getMessage();
    header("Location: ../student_sitin_history.php");
    exit();
}
?>
