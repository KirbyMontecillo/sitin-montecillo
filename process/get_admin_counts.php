<?php
session_start();
if (!isset($_SESSION['student_id']) || $_SESSION['role'] !== 'admin') {
    header("Content-Type: application/json");
    echo json_encode(['error' => 'Unauthorized', 'pending_reservations' => 0]);
    exit();
}

require_once __DIR__ . '/../db/db.php';

header("Content-Type: application/json");

try {
    // Count pending reservations
    $stmt = $pdo->query("SELECT COUNT(*) FROM reservations WHERE status = 'pending'");
    $count = (int)$stmt->fetchColumn();
    
    echo json_encode([
        'pending_reservations' => $count,
        'success' => true
    ]);
} catch (Exception $e) {
    echo json_encode([
        'error' => $e->getMessage(),
        'pending_reservations' => 0
    ]);
}
?>
