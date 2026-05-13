<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header("Location: ../login.php");
    exit();
}
require_once '../db/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../edit_profile.php");
    exit();
}

$last_name    = trim($_POST['last_name']);
$first_name   = trim($_POST['first_name']);
$middle_name  = trim($_POST['middle_name']);
$course       = trim($_POST['course']);
$course_level = trim($_POST['course_level']);
$email        = trim($_POST['email']);
$address      = trim($_POST['address']);

if (empty($last_name) || empty($first_name) || empty($email) || empty($course)) {
    $_SESSION['error'] = "Please fill in all required fields.";
    header("Location: ../edit_profile.php");
    exit();
}

// Check email not taken by another student
$stmt = $pdo->prepare("SELECT id FROM students WHERE email = ? AND student_id != ?");
$stmt->execute([$email, $_SESSION['student_id']]);
if ($stmt->fetch()) {
    $_SESSION['error'] = "That email is already used by another account.";
    header("Location: ../edit_profile.php");
    exit();
}

// Handle profile image upload
$profile_image = null;
if (!empty($_FILES['profile_image']['name'])) {
    $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($_FILES['profile_image']['type'], $allowed)) {
        $_SESSION['error'] = "Only JPG, PNG, GIF, or WEBP images are allowed.";
        header("Location: ../edit_profile.php");
        exit();
    }
    if ($_FILES['profile_image']['size'] > 2 * 1024 * 1024) {
        $_SESSION['error'] = "Image must be under 2MB.";
        header("Location: ../edit_profile.php");
        exit();
    }

    $upload_dir = '../static/uploads/';
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

    $ext      = pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION);
    $filename = $_SESSION['student_id'] . '_' . time() . '.' . $ext;

    if (!move_uploaded_file($_FILES['profile_image']['tmp_name'], $upload_dir . $filename)) {
        $_SESSION['error'] = "Failed to upload image. Please try again.";
        header("Location: ../edit_profile.php");
        exit();
    }
    $profile_image = $filename;
}

if ($profile_image) {
    $stmt = $pdo->prepare("UPDATE students SET
        last_name=?, first_name=?, middle_name=?,
        course=?, course_level=?, email=?, address=?, profile_image=?
        WHERE student_id=?");
    $stmt->execute([$last_name, $first_name, $middle_name,
        $course, $course_level, $email, $address,
        $profile_image, $_SESSION['student_id']]);
} else {
    $stmt = $pdo->prepare("UPDATE students SET
        last_name=?, first_name=?, middle_name=?,
        course=?, course_level=?, email=?, address=?
        WHERE student_id=?");
    $stmt->execute([$last_name, $first_name, $middle_name,
        $course, $course_level, $email, $address,
        $_SESSION['student_id']]);
}

$_SESSION['success'] = $profile_image ? "Profile updated successfully. Your photo has been saved!" : "Profile updated successfully.";
header("Location: ../edit_profile.php");
exit();
?>