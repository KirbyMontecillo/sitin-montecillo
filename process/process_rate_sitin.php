<?php
session_start();
if (!isset($_SESSION['student_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}
require_once '../db/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../admin/view_sitin_records.php");
    exit();
}

$sitin_id = (int)trim($_POST['sitin_id']);
$rating = (int)trim($_POST['rating'] ?? 0);
$comment = trim($_POST['comment'] ?? '');

if (empty($sitin_id) || $rating < 1 || $rating > 5) {
    $_SESSION['error'] = "Please provide a valid rating.";
    header("Location: ../admin/view_sitin_records.php");
    exit();
}

try {
    // Check if a rating already exists for this sit-in
    $stmt = $pdo->prepare("SELECT id FROM sitin_ratings WHERE sitin_id = ?");
    $stmt->execute([$sitin_id]);
    $existing_rating = $stmt->fetch();

    if ($existing_rating) {
        // Update existing rating
        $stmt = $pdo->prepare("UPDATE sitin_ratings SET rating = ?, comment = ?, updated_at = NOW() WHERE sitin_id = ?");
        $stmt->execute([$rating, $comment, $sitin_id]);
        $_SESSION['success'] = "Rating and comment updated successfully.";
    } else {
        // Insert new rating
        $stmt = $pdo->prepare("INSERT INTO sitin_ratings (sitin_id, rating, comment, created_at) VALUES (?, ?, ?, NOW())");
        $stmt->execute([$sitin_id, $rating, $comment]);
        $_SESSION['success'] = "Rating and comment submitted successfully.";
    }
} catch (Exception $e) {
    $_SESSION['error'] = "Failed to save rating: " . $e->getMessage();
}

header("Location: ../admin/view_sitin_records.php");
exit();
?>
