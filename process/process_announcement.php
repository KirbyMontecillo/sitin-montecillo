<?php
session_start();
if (!isset($_SESSION['student_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}
require_once '../db/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty(trim($_POST['content'] ?? ''))) {
    $_SESSION['error'] = "Announcement cannot be empty.";
    header("Location: ../admin/dashboard.php");
    exit();
}

$content = trim($_POST['content']);

try {
    $stmt = $pdo->prepare("INSERT INTO announcements (content, created_at) VALUES (?, NOW())");
    $stmt->execute([$content]);
    $_SESSION['success'] = "✓ Announcement posted successfully.";
} catch (Exception $e) {
    $_SESSION['error'] = "Failed to post announcement. Make sure the announcements table exists.";
}

header("Location: ../admin/dashboard.php");
exit();
?>