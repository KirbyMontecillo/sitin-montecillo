<?php
session_start();
if (!isset($_SESSION['student_id']) || $_SESSION['role'] !== 'admin') {
    header("Content-Type: application/json");
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

require_once '../db/db.php';

$sitin_id = $_GET['sitin_id'] ?? null;
$type = $_GET['type'] ?? null;
$lab = $_GET['lab'] ?? null;

header("Content-Type: application/json");

try {
    // Get available computers for a lab
    if ($type === 'computers' && $lab) {
        $stmt = $pdo->prepare("
            SELECT id, computer_number, status
            FROM computers
            WHERE lab = ? AND status IN ('available', 'reserved')
            ORDER BY computer_number ASC
        ");
        $stmt->execute([$lab]);
        $computers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['computers' => $computers]);
        exit();
    }

    // Get sitin details (existing functionality)
    if (!$sitin_id) {
        echo json_encode(['error' => 'Invalid request']);
        exit();
    }

    $stmt = $pdo->prepare("
        SELECT 
            s.id as sitin_id,
            s.student_id,
            st.first_name,
            st.last_name,
            s.programming_language,
            s.lab,
            DATE_FORMAT(s.login_time, '%Y-%m-%d') as date,
            DATE_FORMAT(s.login_time, '%H:%i:%s') as login_time,
            DATE_FORMAT(s.logout_time, '%H:%i:%s') as logout_time,
            sr.rating,
            sr.comment
        FROM sitin s
        LEFT JOIN students st ON s.student_id = st.student_id
        LEFT JOIN sitin_ratings sr ON s.id = sr.sitin_id
        WHERE s.id = ?
        LIMIT 1
    ");
    $stmt->execute([$sitin_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        echo json_encode($result);
    } else {
        echo json_encode(['error' => 'Record not found']);
    }
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>
