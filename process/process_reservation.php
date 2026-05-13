<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header("Location: ../login.php");
    exit();
}
require_once '../db/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../reservation.php");
    exit();
}

$student_id = $_SESSION['student_id'];
$computer_id = (int)trim($_POST['computer_id'] ?? 0);
$computer_number = (int)trim($_POST['computer_number'] ?? 0);
$lab = trim($_POST['lab'] ?? '');
$reservation_date = trim($_POST['reservation_date'] ?? '');
$reservation_time = trim($_POST['reservation_time'] ?? '');
$programming_language = trim($_POST['programming_language'] ?? '');
$purpose = trim($_POST['purpose'] ?? '');

// Validate inputs
if (empty($computer_id) || empty($computer_number) || empty($lab) || empty($reservation_date) || empty($reservation_time)) {
    $_SESSION['error'] = "Please fill in all required fields.";
    header("Location: ../reservation.php?lab=" . urlencode($lab));
    exit();
}

// Validate date and time
$reservation_datetime = strtotime("$reservation_date $reservation_time");
$now = time();
if ($reservation_datetime <= $now) {
    $_SESSION['error'] = "Reservation date and time must be in the future.";
    header("Location: ../reservation.php?lab=" . urlencode($lab));
    exit();
}

try {
    // Check if computer exists and is available
    $stmt = $pdo->prepare("SELECT id, status FROM computers WHERE id = ? AND lab = ?");
    $stmt->execute([$computer_id, $lab]);
    $computer = $stmt->fetch();

    if (!$computer) {
        $_SESSION['error'] = "Computer not found.";
        header("Location: ../reservation.php?lab=" . urlencode($lab));
        exit();
    }

    // Check if student already has active reservation for this lab
    $stmt = $pdo->prepare("
        SELECT id FROM reservations 
        WHERE student_id = ? AND lab = ? AND status IN ('pending', 'accepted')
    ");
    $stmt->execute([$student_id, $lab]);
    if ($stmt->fetch()) {
        $_SESSION['error'] = "You already have an active reservation for this lab.";
        header("Location: ../reservation.php?lab=" . urlencode($lab));
        exit();
    }

    // Create reservation
    $stmt = $pdo->prepare("
        INSERT INTO reservations (student_id, computer_id, lab, computer_number, programming_language, purpose, reservation_date, reservation_time, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')
    ");
    $stmt->execute([$student_id, $computer_id, $lab, $computer_number, $programming_language, $purpose, $reservation_date, $reservation_time]);

    $_SESSION['success'] = "Reservation submitted successfully! Pending admin approval.";
    header("Location: ../reservation.php?lab=" . urlencode($lab));
    exit();
} catch (Exception $e) {
    $_SESSION['error'] = "Failed to submit reservation: " . $e->getMessage();
    header("Location: ../reservation.php?lab=" . urlencode($lab));
    exit();
}
?>
