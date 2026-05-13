<?php
session_start();
if (!isset($_SESSION['student_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}
require_once '../db/db.php';

header('Content-Type: application/json');

$action = $_REQUEST['action'] ?? '';

// Get student data
if ($action === 'get') {
    $student_id = trim($_GET['student_id'] ?? '');
    if (empty($student_id)) {
        echo json_encode(['error' => 'Student ID is required.']);
        exit();
    }

    $stmt = $pdo->prepare("SELECT * FROM students WHERE student_id = ?");
    $stmt->execute([$student_id]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$student) {
        echo json_encode(['error' => 'Student not found.']);
        exit();
    }

    echo json_encode($student);
    exit();
}

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../admin/students.php");
    exit();
}

header('Content-Type: text/html');

if ($action === 'add') {
    $student_id = trim($_POST['student_id_input']);
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $middle_name = trim($_POST['middle_name']);
    $course = trim($_POST['course']);
    $course_level = trim($_POST['course_level']);
    $email = trim($_POST['email']);
    $sessions = (int)trim($_POST['sessions']);

    if (empty($student_id) || empty($first_name) || empty($last_name) || empty($course) || empty($email)) {
        $_SESSION['error'] = "Please fill in all required fields.";
        header("Location: ../admin/students.php");
        exit();
    }

    // Check if student already exists
    $stmt = $pdo->prepare("SELECT id FROM students WHERE student_id = ? OR email = ?");
    $stmt->execute([$student_id, $email]);
    if ($stmt->fetch()) {
        $_SESSION['error'] = "Student ID or Email already exists.";
        header("Location: ../admin/students.php");
        exit();
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO students (student_id, first_name, last_name, middle_name, course, course_level, email, sessions, password) 
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        // Default password: hashed "12345"
        $default_password = password_hash('12345', PASSWORD_BCRYPT);
        $stmt->execute([$student_id, $first_name, $last_name, $middle_name, $course, $course_level, $email, $sessions, $default_password]);
        $_SESSION['success'] = "Student $student_id has been added successfully.";
    } catch (Exception $e) {
        $_SESSION['error'] = "Failed to add student: " . $e->getMessage();
    }

} elseif ($action === 'edit') {
    $student_id = trim($_POST['student_id']);
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $middle_name = trim($_POST['middle_name']);
    $course = trim($_POST['course']);
    $course_level = trim($_POST['course_level']);
    $email = trim($_POST['email']);
    $sessions = (int)trim($_POST['sessions']);

    if (empty($student_id) || empty($first_name) || empty($last_name) || empty($course) || empty($email)) {
        $_SESSION['error'] = "Please fill in all required fields.";
        header("Location: ../admin/students.php");
        exit();
    }

    try {
        $stmt = $pdo->prepare("UPDATE students SET first_name = ?, last_name = ?, middle_name = ?, course = ?, course_level = ?, email = ?, sessions = ? WHERE student_id = ?");
        $stmt->execute([$first_name, $last_name, $middle_name, $course, $course_level, $email, $sessions, $student_id]);
        $_SESSION['success'] = "Student $student_id has been updated successfully.";
    } catch (Exception $e) {
        $_SESSION['error'] = "Failed to update student: " . $e->getMessage();
    }

} elseif ($action === 'delete') {
    $student_id = trim($_POST['student_id']);

    if (empty($student_id)) {
        $_SESSION['error'] = "Student ID is required.";
        header("Location: ../admin/students.php");
        exit();
    }

    try {
        // Delete sit-in records first
        $stmt = $pdo->prepare("DELETE FROM sitin WHERE student_id = ?");
        $stmt->execute([$student_id]);

        // Delete student
        $stmt = $pdo->prepare("DELETE FROM students WHERE student_id = ?");
        $stmt->execute([$student_id]);

        $_SESSION['success'] = "Student $student_id has been deleted successfully.";
    } catch (Exception $e) {
        $_SESSION['error'] = "Failed to delete student: " . $e->getMessage();
    }

} elseif ($action === 'reset_all') {
    try {
        $stmt = $pdo->prepare("UPDATE students SET sessions = 30");
        $stmt->execute();
        $_SESSION['success'] = "All students' sessions have been reset to 30.";
    } catch (Exception $e) {
        $_SESSION['error'] = "Failed to reset sessions: " . $e->getMessage();
    }
}

header("Location: ../admin/students.php");
exit();
?>
