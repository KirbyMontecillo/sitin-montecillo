<?php
session_start();
if (!isset($_SESSION['student_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}
require_once '../db/db.php';

header('Content-Type: application/json');

$student_id = trim($_GET['student_id'] ?? '');
if (empty($student_id)) {
    echo json_encode(['error' => 'Please enter a student ID.']);
    exit();
}

$stmt = $pdo->prepare("SELECT * FROM students WHERE student_id = ?");
$stmt->execute([$student_id]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    echo json_encode(['error' => 'Student not found.']);
    exit();
}

echo json_encode([
    'student_id' => $student['student_id'],
    'first_name' => $student['first_name'],
    'middle_name'=> $student['middle_name'] ?? '',
    'last_name'  => $student['last_name'],
    'course'     => $student['course'],
    'sessions'   => $student['sessions'] ?? 30,
]);
?>