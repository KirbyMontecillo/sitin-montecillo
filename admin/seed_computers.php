<?php
session_start();
if (!isset($_SESSION['student_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}
require_once '../db/db.php';

try {
    // Clear existing data (optional - comment out if you want to keep data)
    // $pdo->exec("DELETE FROM computers");

    // Define labs and number of computers in each
    $labs = [
        '524' => 20,
        '526' => 20,
        '530' => 15,
        '542' => 15,
        '544' => 12
    ];

    $inserted = 0;
    
    foreach ($labs as $lab => $count) {
        for ($i = 1; $i <= $count; $i++) {
            $stmt = $pdo->prepare("
                INSERT IGNORE INTO computers (lab, computer_number, status)
                VALUES (?, ?, 'available')
            ");
            $stmt->execute([$lab, $i]);
            $inserted += $stmt->rowCount();
        }
    }

    echo "Successfully seeded " . $inserted . " computers into the database!<br>";
    echo "<a href='../admin/dashboard.php'>Back to Dashboard</a>";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
