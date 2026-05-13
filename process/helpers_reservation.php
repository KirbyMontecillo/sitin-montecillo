<?php
require_once '../db/db.php';

/**
 * Release a reserved computer when a student logs out
 * This should be called from process_logout_sitin.php before ending the sitin session
 */

function releaseReservedComputer($student_id, $lab) {
    global $pdo;

    try {
        // Find the accepted reservation for this student and lab
        $stmt = $pdo->prepare("
            SELECT id, computer_id FROM reservations 
            WHERE student_id = ? AND lab = ? AND status = 'accepted'
            ORDER BY updated_at DESC
            LIMIT 1
        ");
        $stmt->execute([$student_id, $lab]);
        $reservation = $stmt->fetch();

        if (!$reservation) {
            return false; // No reservation found
        }

        // Mark computer as available
        $stmt = $pdo->prepare("UPDATE computers SET status = 'available' WHERE id = ?");
        $stmt->execute([$reservation['computer_id']]);

        // Mark reservation as completed
        $stmt = $pdo->prepare("UPDATE reservations SET status = 'completed', updated_at = NOW() WHERE id = ?");
        $stmt->execute([$reservation['id']]);

        return true;
    } catch (Exception $e) {
        error_log("Error releasing reserved computer: " . $e->getMessage());
        return false;
    }
}
?>
