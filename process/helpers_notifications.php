<?php
require_once __DIR__ . '/../db/db.php';

// Ensure notifications table exists
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS notifications (
            id INT PRIMARY KEY AUTO_INCREMENT,
            student_id VARCHAR(50) NOT NULL,
            type VARCHAR(50) NOT NULL,
            title VARCHAR(255) NOT NULL,
            message TEXT NOT NULL,
            related_id INT,
            related_type VARCHAR(50),
            is_read BOOLEAN DEFAULT FALSE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (student_id) REFERENCES students(student_id),
            INDEX idx_student_read (student_id, is_read),
            INDEX idx_created (created_at)
        )
    ");
} catch (Exception $e) {
    // Table might already exist
}

/**
 * Create a notification for a student
 */
function createNotification($student_id, $type, $title, $message, $related_id = null, $related_type = null) {
    global $pdo;

    try {
        $stmt = $pdo->prepare("
            INSERT INTO notifications (student_id, type, title, message, related_id, related_type, is_read)
            VALUES (?, ?, ?, ?, ?, ?, FALSE)
        ");
        $stmt->execute([$student_id, $type, $title, $message, $related_id, $related_type]);
        return true;
    } catch (Exception $e) {
        error_log("Error creating notification: " . $e->getMessage());
        return false;
    }
}

/**
 * Mark notification as read
 */
function markNotificationAsRead($notification_id) {
    global $pdo;

    try {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = TRUE WHERE id = ?");
        $stmt->execute([$notification_id]);
        return true;
    } catch (Exception $e) {
        error_log("Error marking notification as read: " . $e->getMessage());
        return false;
    }
}

/**
 * Mark all notifications as read for a student
 */
function markAllNotificationsAsRead($student_id) {
    global $pdo;

    try {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = TRUE WHERE student_id = ? AND is_read = FALSE");
        $stmt->execute([$student_id]);
        return true;
    } catch (Exception $e) {
        error_log("Error marking all notifications as read: " . $e->getMessage());
        return false;
    }
}

/**
 * Get student's unread notification count
 */
function getUnreadNotificationCount($student_id) {
    global $pdo;

    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE student_id = ? AND is_read = FALSE");
        $stmt->execute([$student_id]);
        return $stmt->fetchColumn();
    } catch (Exception $e) {
        error_log("Error getting unread notification count: " . $e->getMessage());
        return 0;
    }
}

/**
 * Get student's notifications (paginated)
 */
function getStudentNotifications($student_id, $limit = 20, $offset = 0) {
    global $pdo;

    try {
        $limit = (int)$limit;
        $offset = (int)$offset;
        
        $stmt = $pdo->prepare("
            SELECT * FROM notifications 
            WHERE student_id = ? 
            ORDER BY created_at DESC 
            LIMIT " . $limit . " OFFSET " . $offset . "
        ");
        $stmt->execute([$student_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Error getting notifications: " . $e->getMessage());
        return [];
    }
}

/**
 * Delete a notification
 */
function deleteNotification($notification_id) {
    global $pdo;

    try {
        $stmt = $pdo->prepare("DELETE FROM notifications WHERE id = ?");
        $stmt->execute([$notification_id]);
        return true;
    } catch (Exception $e) {
        error_log("Error deleting notification: " . $e->getMessage());
        return false;
    }
}
?>
