<?php
session_start();
if (!isset($_SESSION['student_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit();
}
require_once 'db/db.php';
require_once 'process/helpers_notifications.php';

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

$current_page = basename($_SERVER['PHP_SELF']);
$student_id = $_SESSION['student_id'];

// Handle marking as read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['notification_id'])) {
    markNotificationAsRead($_POST['notification_id']);
    header("Location: notifications.php");
    exit();
}

// Handle mark all as read
if (isset($_GET['action']) && $_GET['action'] === 'mark-all-as-read') {
    markAllNotificationsAsRead($student_id);
    header("Location: notifications.php");
    exit();
}

// Get all notifications
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;

$notifications = getStudentNotifications($student_id, $per_page, $offset);

// Get total count for pagination
$stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE student_id = ?");
$stmt->execute([$student_id]);
$total_notifications = $stmt->fetchColumn();
$total_pages = ceil($total_notifications / $per_page);

// Get unread count
$unread_count = getUnreadNotificationCount($student_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="static/css/bootstrap.min.css">
    <link rel="stylesheet" href="static/css/style.css">
    <script src="static/js/dark-mode.js"></script>
    <style>
        body { background: #f7f9fc !important; }
        .page-wrapper { padding: 1.5rem 2rem; }
        .page-header { margin-bottom: 1.75rem; }
        .page-title { font-size: 28px; font-weight: 600; color: #1a3a6b; margin-bottom: .5rem; }
        .page-desc { font-size: 13px; color: #8aa0b8; }

        /* Notifications List */
        .notifications-container { max-width: 700px; }
        .notification-item { 
            background: #fff; 
            border: 1px solid #dce8f5; 
            border-radius: 8px; 
            padding: 1.25rem; 
            margin-bottom: 1rem;
            transition: all 0.2s;
            cursor: pointer;
            border-left: 4px solid #2e7fc1;
        }
        .notification-item:hover { box-shadow: 0 2px 8px rgba(0,0,0,.08); }
        .notification-item.unread { background: #f7f9fc; }
        .notification-item.unread::after { content: ''; position: absolute; width: 8px; height: 8px; background: #2e7fc1; border-radius: 50%; right: 1.25rem; top: 1.5rem; }
        .notification-item.check-in { border-left-color: #28a745; }
        .notification-item.check-out { border-left-color: #17a2b8; }
        .notification-item.reservation-accepted { border-left-color: #28a745; }
        .notification-item.reservation-denied { border-left-color: #dc3545; }

        .notification-header { display: flex; justify-content: space-between; align-items: start; margin-bottom: 0.5rem; }
        .notification-title { font-size: 15px; font-weight: 600; color: #1a3a6b; margin: 0; }
        .notification-time { font-size: 12px; color: #8aa0b8; }
        .notification-message { font-size: 13px; color: #555; line-height: 1.6; margin-bottom: 0.75rem; }
        .notification-badge { display: inline-block; padding: 2px 8px; border-radius: 12px; font-size: 11px; font-weight: 600; text-transform: uppercase; }
        .badge-check-in { background: #d4edda; color: #155724; }
        .badge-check-out { background: #d1ecf1; color: #0c5460; }
        .badge-reservation-accepted { background: #d4edda; color: #155724; }
        .badge-reservation-denied { background: #f8d7da; color: #721c24; }

        .controls-bar { display: flex; gap: 1rem; margin-bottom: 1.5rem; align-items: center; }
        .unread-badge { background: #dc3545; color: #fff; padding: 4px 10px; border-radius: 12px; font-size: 12px; font-weight: 600; }

        .notifications-empty { background: #fff; border: 1px solid #dce8f5; border-radius: 8px; padding: 2rem; text-align: center; color: #bbb; }

        .pagination { display: flex; justify-content: center; gap: 0.5rem; margin-top: 2rem; }
        .pagination a, .pagination span { padding: 8px 12px; border: 1px solid #dce8f5; border-radius: 6px; text-decoration: none; color: #2e7fc1; font-size: 13px; }
        .pagination a:hover { background: #f7f9fc; }
        .pagination .active { background: #2e7fc1; color: #fff; border-color: #2e7fc1; }
    </style>
    <title>Notifications — UC Sit-In Monitor</title>
</head>
<body>

<nav class="uc-nav">
    <div class="uc-nav-brand">
        <img src="static/images/uc_logo.png" alt="UC Logo">
        CCS Sit-In Monitor
    </div>
    <div class="uc-nav-links">
        <a href="dashboard.php" <?php echo $current_page === 'dashboard.php' ? 'class="active"' : ''; ?>>Home</a>
        <a href="sitin_summary.php" <?php echo $current_page === 'sitin_summary.php' ? 'class="active"' : ''; ?>>Sit-in</a>
        <a href="reservation.php" <?php echo $current_page === 'reservation.php' ? 'class="active"' : ''; ?>>Reservation</a>
        <a href="student_sitin_history.php" <?php echo $current_page === 'student_sitin_history.php' ? 'class="active"' : ''; ?>>History</a>
        <a href="leaderboard.php" <?php echo $current_page === 'leaderboard.php' ? 'class="active"' : ''; ?>>Leaderboard</a>
        <a href="software.php" <?php echo $current_page === 'software.php' ? 'class="active"' : ''; ?>>Software</a>
        <a href="edit_profile.php" <?php echo $current_page === 'edit_profile.php' ? 'class="active"' : ''; ?>>Profile</a>
        <div class="uc-dropdown">
            <a href="notifications.php" <?php echo $current_page === 'notifications.php' ? 'class="active"' : ''; ?> title="Notifications" style="position: relative;">
                🔔
                <span id="notificationBadge" style="background: #dc3545; color: #fff; padding: 1px 5px; border-radius: 10px; font-size: 10px; font-weight: 700; position: absolute; top: -5px; right: -5px; <?php echo ($unread_count ?? 0) > 0 ? 'display: inline-block;' : 'display: none;'; ?> border: 2px solid #fff;"><?= $unread_count ?? 0 ?></span>
            </a>
        </div>
        <button id="darkModeToggle" class="dark-mode-toggle" title="Toggle Dark Mode">🌙</button>
        <a href="process/process_logout.php" class="btn-logout">Log out</a>
    </div>
</nav>

<div class="page-wrapper">
    <div class="page-header">
        <h1 class="page-title">Notifications</h1>
        <p class="page-desc">Your recent notifications and updates</p>
    </div>

    <div class="notifications-container">
        <!-- Controls -->
        <div class="controls-bar">
            <?php if ($unread_count > 0): ?>
                <div class="unread-badge"><?= $unread_count ?> Unread</div>
                <a href="?action=mark-all-as-read" style="color: #2e7fc1; font-size: 13px; font-weight: 600; text-decoration: none;">Mark all as read</a>
            <?php endif; ?>
        </div>

        <!-- Notifications List -->
        <?php if (empty($notifications)): ?>
            <div class="notifications-empty">
                <div style="font-size: 48px; margin-bottom: 1rem;">🔔</div>
                <p>No notifications yet.</p>
                <p style="font-size: 12px; color: #aaa; margin-top: 0.5rem;">Check back later for updates on your sit-ins and reservations.</p>
            </div>
        <?php else: ?>
            <?php foreach ($notifications as $notif): ?>
                <div class="notification-item <?= $notif['type'] ?><?= !$notif['is_read'] ? ' unread' : '' ?>" 
                     onclick="markNotificationRead(<?= $notif['id'] ?>, this)">
                    <div class="notification-header">
                        <h3 class="notification-title"><?= htmlspecialchars($notif['title']) ?></h3>
                        <span class="notification-time">
                            <?= date('M j, g:i A', strtotime($notif['created_at'])) ?>
                        </span>
                    </div>
                    <p class="notification-message"><?= htmlspecialchars($notif['message']) ?></p>
                    <span class="notification-badge badge-<?= str_replace('-', '-', $notif['type']) ?>">
                        <?= ucfirst(str_replace('-', ' ', $notif['type'])) ?>
                    </span>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=1">&laquo; First</a>
                    <a href="?page=<?= $page - 1 ?>">← Previous</a>
                <?php endif; ?>

                <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                    <?php if ($i === $page): ?>
                        <span class="active"><?= $i ?></span>
                    <?php else: ?>
                        <a href="?page=<?= $i ?>"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?= $page + 1 ?>">Next →</a>
                    <a href="?page=<?= $total_pages ?>">Last &raquo;</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function markNotificationRead(notificationId, element) {
    const formData = new FormData();
    formData.append('notification_id', notificationId);

    fetch('notifications.php', {
        method: 'POST',
        body: formData
    })
    .then(() => {
        element.classList.remove('unread');
    })
    .catch(err => console.error('Error:', err));
}
</script>

<script src="static/js/bootstrap.bundle.min.js"></script>
</body>
</html>
