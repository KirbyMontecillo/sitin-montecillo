<?php
session_start();
if (!isset($_SESSION['student_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}
require_once '../db/db.php';
require_once 'helpers_notifications.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(400);
    echo "Invalid request";
    exit();
}

$reservation_id = (int)trim($_POST['reservation_id'] ?? 0);
$decision = trim($_POST['decision'] ?? '');
$admin_notes = trim($_POST['admin_notes'] ?? '');

if (empty($reservation_id) || !in_array($decision, ['accepted', 'denied'])) {
    http_response_code(400);
    echo "Invalid parameters";
    exit();
}

try {
    // Get reservation details
    $stmt = $pdo->prepare("SELECT * FROM reservations WHERE id = ?");
    $stmt->execute([$reservation_id]);
    $reservation = $stmt->fetch();

    if (!$reservation) {
        http_response_code(404);
        echo "Reservation not found";
        exit();
    }

    if ($reservation['status'] !== 'pending') {
        http_response_code(400);
        echo "Reservation already processed";
        exit();
    }

    // Update computer status based on decision
    if ($decision === 'accepted') {
        // Mark computer as reserved
        $stmt = $pdo->prepare("UPDATE computers SET status = 'reserved' WHERE id = ?");
        $stmt->execute([$reservation['computer_id']]);
    }

    // Update reservation
    $stmt = $pdo->prepare("
        UPDATE reservations 
        SET status = ?, admin_notes = ?, updated_at = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$decision, $admin_notes, $reservation_id]);

    // Log the action
    $stmt = $pdo->prepare("
        INSERT INTO reservation_logs (reservation_id, student_id, lab, computer_number, programming_language, purpose, reservation_date, reservation_time, status, admin_notes)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $reservation_id,
        $reservation['student_id'],
        $reservation['lab'],
        $reservation['computer_number'],
        $reservation['programming_language'],
        $reservation['purpose'],
        $reservation['reservation_date'],
        $reservation['reservation_time'],
        $decision,
        $admin_notes
    ]);

    // Create notification for student
    if ($decision === 'accepted') {
        $title = 'Reservation Approved ✓';
        $message = 'Your reservation for Lab ' . $reservation['lab'] . ' Computer #' . $reservation['computer_number'] . 
                   ' on ' . date('M j, Y', strtotime($reservation['reservation_date'])) . ' at ' . 
                   date('h:i A', strtotime($reservation['reservation_time'])) . ' has been approved!';
    } else {
        $title = 'Reservation Declined';
        $message = 'Your reservation for Lab ' . $reservation['lab'] . ' Computer #' . $reservation['computer_number'] . ' was declined.';
        if ($admin_notes) {
            $message .= ' Reason: ' . $admin_notes;
        }
    }

    createNotification(
        $reservation['student_id'],
        'reservation-' . $decision,
        $title,
        $message,
        $reservation_id,
        'reservation'
    );

    $_SESSION['success'] = "Reservation " . $decision . " successfully.";
    http_response_code(200);
    echo "Success";
} catch (Exception $e) {
    $_SESSION['error'] = "Error processing reservation: " . $e->getMessage();
    http_response_code(500);
    echo "Error: " . $e->getMessage();
}
?>
