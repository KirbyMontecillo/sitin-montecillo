<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}
require_once 'db/db.php';
$current_page = basename($_SERVER['PHP_SELF']);

$sitinSummaryStmt = $pdo->prepare("SELECT
    COUNT(*) AS session_count,
    IFNULL(SUM(TIME_TO_SEC(TIMEDIFF(logout_time, login_time))), 0) AS total_seconds,
    IFNULL(AVG(TIME_TO_SEC(TIMEDIFF(logout_time, login_time))), 0) AS avg_seconds,
    IFNULL(MAX(TIME_TO_SEC(TIMEDIFF(logout_time, login_time))), 0) AS max_seconds
    FROM sitin
    WHERE student_id = ? AND status = 'done'");
$sitinSummaryStmt->execute([$_SESSION['student_id']]);
$sitinSummary = $sitinSummaryStmt->fetch();

function formatDuration($seconds) {
    $seconds = max(0, (int)$seconds);
    $hours = floor($seconds / 3600);
    $minutes = floor(($seconds % 3600) / 60);
    $seconds = $seconds % 60;
    return sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="static/css/bootstrap.min.css">
    <link rel="stylesheet" href="static/css/style.css">
    <script src="static/js/dark-mode.js"></script>
    <title>Sit-in Summary — UC Sit-In Monitor</title>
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
                <span id="notificationBadge" style="background: #dc3545; color: #fff; padding: 1px 5px; border-radius: 10px; font-size: 10px; font-weight: 700; position: absolute; top: -5px; right: -5px; display: none; border: 2px solid #fff;">0</span>
            </a>
        </div>
        <button id="darkModeToggle" class="dark-mode-toggle" title="Toggle Dark Mode">🌙</button>
        <a href="process/process_logout.php" class="btn-logout">Log out</a>
    </div>
</nav>

<div class="dashboard-grid" style="padding-top: 1.5rem;">
    <div class="summary-grid">
        <div class="summary-card">
            <div class="summary-label">Total Sit-in Hours</div>
            <div class="summary-value"><?= formatDuration($sitinSummary['total_seconds']); ?></div>
        </div>
        <div class="summary-card">
            <div class="summary-label">No. of Sessions</div>
            <div class="summary-value"><?= htmlspecialchars($sitinSummary['session_count']); ?></div>
        </div>
        <div class="summary-card">
            <div class="summary-label">Average Session Duration</div>
            <div class="summary-value"><?= formatDuration($sitinSummary['avg_seconds']); ?></div>
        </div>
        <div class="summary-card">
            <div class="summary-label">Longest Session</div>
            <div class="summary-value"><?= formatDuration($sitinSummary['max_seconds']); ?></div>
        </div>
    </div>
</div>

<script>
function loadNotificationCount() {
    fetch('process/get_notification_count.php')
        .then(r => r.json())
        .then(data => {
            const badge = document.getElementById('notificationBadge');
            if (data.count > 0) {
                badge.textContent = data.count;
                badge.style.display = 'inline-block';
            } else {
                badge.style.display = 'none';
            }
        })
        .catch(err => console.error('Error loading notifications:', err));
}

document.addEventListener('DOMContentLoaded', loadNotificationCount);
setInterval(loadNotificationCount, 30000);
</script>
</body>
</html>
