<?php
session_start();
if (!isset($_SESSION['student_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}
require_once '../db/db.php';
require_once 'helpers_reservation.php';
require_once 'helpers_notifications.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../admin/view_sitin_records.php");
    exit();
}

$sitin_id = (int)trim($_POST['sitin_id']);
$task_status = trim($_POST['task_status'] ?? 'in progress');
$points_awarded = isset($_POST['points_awarded']) ? max(0, (int)trim($_POST['points_awarded'])) : 0;
$valid_statuses = ['completed', 'in progress', 'needs follow-up'];
if (!in_array($task_status, $valid_statuses, true)) {
    $task_status = 'in progress';
}

if (empty($sitin_id)) {
    $_SESSION['error'] = "Invalid sit-in record.";
    header("Location: ../admin/view_sitin_records.php");
    exit();
}

try {
    // Get sit-in record with computer info
    $stmt = $pdo->prepare("SELECT student_id, lab, computer_id FROM sitin WHERE id = ?");
    $stmt->execute([$sitin_id]);
    $sitin = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$sitin) {
        $_SESSION['error'] = "Sit-in record not found.";
        header("Location: ../admin/view_sitin_records.php");
        exit();
    }

    // Get student info
    $stmt = $pdo->prepare("SELECT first_name, last_name FROM students WHERE student_id = ?");
    $stmt->execute([$sitin['student_id']]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);

    // Free up the computer if it was assigned
    if ($sitin['computer_id']) {
        // Mark computer as available again
        $stmt = $pdo->prepare("UPDATE computers SET status = 'available' WHERE id = ?");
        $stmt->execute([$sitin['computer_id']]);
    }

    // Release reserved computer if student had one
    releaseReservedComputer($sitin['student_id'], $sitin['lab']);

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

    // Deduct one session now that the student logs out
    $stmt = $pdo->prepare("UPDATE students SET sessions = IF(sessions > 0, sessions - 1, 0) WHERE student_id = ?");
    $stmt->execute([$sitin['student_id']]);

    // Update sit-in record to done and store the task outcome and awarded points
    $stmt = $pdo->prepare("UPDATE sitin SET status = 'done', logout_time = NOW(), task_status = ?, points_awarded = ? WHERE id = ?");
    $stmt->execute([$task_status, $points_awarded, $sitin_id]);

    // Check if student has completed 3 sessions - if so, grant 1 bonus session
    $stmt = $pdo->prepare("SELECT COUNT(*) as completed_count FROM sitin WHERE student_id = ? AND status = 'done'");
    $stmt->execute([$sitin['student_id']]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $completed_count = $result['completed_count'];

    // Every 3 completed sessions, give 1 bonus session
    if ($completed_count % 3 == 0) {
        $stmt = $pdo->prepare("UPDATE students SET sessions = sessions + 1 WHERE student_id = ?");
        $stmt->execute([$sitin['student_id']]);

        // Create bonus session notification
        createNotification(
            $sitin['student_id'],
            'bonus-session',
            'Bonus Session Earned!',
            'Congratulations! You have completed 3 sessions. You have been awarded 1 bonus session. Keep up the great work!',
            $sitin_id,
            'sitin'
        );
    }

    // Create check-out notification
    $computer_info = $sitin['computer_id'] ? " from Computer" : "";
    $completion_text = ' Your task is currently marked as in progress.';
    if ($task_status === 'completed') {
        $completion_text = ' Your task has been marked as completed. Great work!';
    } elseif ($task_status === 'needs follow-up') {
        $completion_text = ' Your task needs follow-up after this sit-in session.';
    }
    createNotification(
        $sitin['student_id'],
        'check-out',
        'Check-out Confirmed',
        'You have successfully checked out of Lab ' . $sitin['lab'] . $computer_info . '.' . $completion_text,
        $sitin_id,
        'sitin'
    );

    $_SESSION['success'] = "Student " . $sitin['student_id'] . " " . htmlspecialchars($student['last_name']) . " has been logged out successfully.";
} catch (Exception $e) {
    $_SESSION['error'] = "Failed to log out student: " . $e->getMessage();
}

header("Location: ../admin/view_sitin_records.php");
exit();

?>
