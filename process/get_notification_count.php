<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header("Content-Type: application/json");
    echo json_encode(['error' => 'Unauthorized', 'count' => 0]);
    exit();
}

require_once __DIR__ . '/../db/db.php';
require_once 'helpers_notifications.php';

header("Content-Type: application/json");

try {
    $count = getUnreadNotificationCount($_SESSION['student_id']);
    echo json_encode(['count' => $count, 'success' => true]);
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage(), 'count' => 0]);
}
?>
