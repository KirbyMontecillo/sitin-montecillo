<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}
require_once 'db/db.php';
$current_page = basename($_SERVER['PHP_SELF']);

$stmt = $pdo->prepare("SELECT * FROM students WHERE student_id = ?");
$stmt->execute([$_SESSION['student_id']]);
$student = $stmt->fetch();

// Get all past sit-in records for this student with only student ratings
$stmt = $pdo->prepare("
    SELECT s.id, s.student_id, s.programming_language, s.lab, s.status, 
           s.login_time, s.logout_time,
           sr_student.rating as student_rating, sr_student.comment as student_comment,
           TIMEDIFF(s.logout_time, s.login_time) as duration
    FROM sitin s
    LEFT JOIN sitin_ratings sr_student ON s.id = sr_student.sitin_id AND sr_student.rating_from = 'student'
    WHERE s.student_id = ? AND s.status = 'done'
    ORDER BY s.login_time DESC
");
$stmt->execute([$_SESSION['student_id']]);
$sitin_records = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="static/css/bootstrap.min.css">
    <link rel="stylesheet" href="static/css/style.css">
    <script src="static/js/dark-mode.js"></script>
    <title>Sit-in History — UC Sit-In Monitor</title>
    <style>
        body { background: #f7f9fc !important; }
        .page-wrapper { padding: 1.5rem 2rem; }
        .page-header { margin-bottom: 1.75rem; }
        .page-title { font-size: 28px; font-weight: 600; color: #1a3a6b; margin-bottom: .5rem; }
        .page-desc { font-size: 13px; color: #8aa0b8; }
        
        /* Table */
        .table-wrapper { background: #fff; border: 1px solid #dce8f5; border-radius: 14px; overflow: hidden; }
        .table-container { overflow-x: auto; }
        .records-table { width: 100%; border-collapse: collapse; font-size: 13px; }
        .records-table thead { background: #f7f9fc; border-bottom: 1px solid #dce8f5; }
        .records-table th { padding: 12px; text-align: left; font-weight: 600; color: #5a7090; text-transform: uppercase; font-size: 11px; letter-spacing: .05em; }
        .records-table td { padding: 12px; border-bottom: 1px solid #f0f6fc; color: #1a3a6b; }
        .records-table tbody tr:hover { background: #f7f9fc; }
        .row-prog { background: #eaf4fb; color: #2e7fc1; padding: 3px 8px; border-radius: 4px; display: inline-block; font-size: 11px; font-weight: 600; }
        .row-duration { color: #8aa0b8; font-size: 12px; font-weight: 500; }
        .rating-stars { color: #ffc107; font-size: 14px; }
        .admin-feedback { background: #f0f6fc; padding: 8px; border-radius: 6px; font-size: 12px; color: #555; }
        .feedback-label { font-weight: 600; color: #2e7fc1; display: block; margin-bottom: 4px; }
        .empty-feedback { color: #bbb; font-style: italic; }
        .btn-rate { padding: 6px 14px; background: #2e7fc1; color: #fff; border: none; border-radius: 8px; font-size: 12px; font-weight: 600; cursor: pointer; }
        .btn-rate:hover { background: #1a6aaa; }
        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.45); z-index: 1000; align-items: center; justify-content: center; }
        .modal-overlay.active { display: flex; }
        .modal-box { background: #fff; border-radius: 14px; padding: 2rem; width: 100%; max-width: 500px; position: relative; }
        .modal-title { font-size: 20px; font-weight: 600; color: #1a3a6b; margin-bottom: 1rem; }
        .modal-close { position: absolute; top: 1rem; right: 1rem; background: none; border: 1px solid #d0e2f0; border-radius: 6px; width: 28px; height: 28px; cursor: pointer; font-size: 13px; color: #5a7090; }
        .form-group { margin-bottom: 1rem; }
        .form-label { font-size: 13px; font-weight: 600; color: #1a3a6b; display: block; margin-bottom: .5rem; }
        .form-control { width: 100%; border: 1px solid #d0e2f0; border-radius: 8px; padding: 8px 12px; font-size: 13px; color: #1a3a6b; font-family: inherit; outline: none; }
        .form-control:focus { border-color: #2e7fc1; box-shadow: 0 0 0 3px rgba(46,127,193,.1); }
        .star-rating { display: flex; gap: 8px; }
        .star { font-size: 24px; color: #ddd; cursor: pointer; }
        .star.active { color: #ffc107; }
        .btn-submit { padding: 10px 20px; background: #2e7fc1; color: #fff; border: none; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; margin-top: 1rem; }
        .btn-submit:hover { background: #1a6aaa; }
        .no-records { text-align: center; padding: 2rem; color: #bbb; }
    </style>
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

<div class="page-wrapper">
    <div class="page-header">
        <h1 class="page-title">Sit-in History</h1>
        <p class="page-desc">View your past sit-in sessions and admin feedback</p>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success py-2 mb-3"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
    <?php endif; ?>
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger py-2 mb-3"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
    <?php endif; ?>

    <div class="table-wrapper">
        <div class="table-container">
            <?php if (empty($sitin_records)): ?>
                <div class="no-records">
                    <p>No completed sit-in records yet.</p>
                </div>
            <?php else: ?>
                <table class="records-table">
                    <thead>
                        <tr>
                            <th>Date & Time In</th>
                            <th>Time Out</th>
                            <th>Duration</th>
                            <th>Language</th>
                            <th>PC Lab No.</th>
                            <th>Status</th>
                            <th>Your Rating</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($sitin_records as $record): ?>
                            <tr>
                                <td><?php echo date('M d, Y H:i', strtotime($record['login_time'])); ?></td>
                                <td><?php echo date('H:i', strtotime($record['logout_time'])); ?></td>
                                <td><span class="row-duration"><?php echo $record['duration']; ?></span></td>
                                <td><span class="row-prog"><?php echo htmlspecialchars($record['programming_language']); ?></span></td>
                                <td><?php echo htmlspecialchars($record['lab']); ?></td>
                                <td><span class="row-status"><?= htmlspecialchars(ucfirst($record['status'])); ?></span></td>
                                <td>
                                    <?php if ($record['student_rating']): ?>
                                        <div class="admin-feedback">
                                            <span class="feedback-label">Your Rating: <span class="rating-stars"><?php echo str_repeat('★', $record['student_rating']); ?></span></span>
                                            <?php if ($record['student_comment']): ?>
                                                <div><?php echo htmlspecialchars($record['student_comment']); ?></div>
                                            <?php endif; ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="empty-feedback">Not yet rated</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button class="btn-rate" onclick="openRateModal(<?php echo $record['id']; ?>, '<?php echo addslashes($record['programming_language']); ?>')">Rate</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Rate Modal -->
<div class="modal-overlay" id="rateModal">
    <div class="modal-box">
        <button class="modal-close" onclick="closeRateModal()">✕</button>
        <h2 class="modal-title">Rate This Session</h2>
        
        <form method="POST" action="process/process_student_rate_sitin.php">
            <input type="hidden" name="sitin_id" id="sitin_id" value="">
            
            <div class="form-group">
                <label class="form-label">How would you rate this lab session?</label>
                <div class="star-rating" id="starRating">
                    <span class="star" data-value="1" onclick="setRating(1)">★</span>
                    <span class="star" data-value="2" onclick="setRating(2)">★</span>
                    <span class="star" data-value="3" onclick="setRating(3)">★</span>
                    <span class="star" data-value="4" onclick="setRating(4)">★</span>
                    <span class="star" data-value="5" onclick="setRating(5)">★</span>
                </div>
                <input type="hidden" name="rating" id="ratingValue" value="0">
            </div>

            <div class="form-group">
                <label class="form-label">Comments (Optional)</label>
                <textarea class="form-control" name="comment" rows="4" placeholder="Share your feedback..."></textarea>
            </div>

            <button type="submit" class="btn-submit">Submit Rating</button>
        </form>
    </div>
</div>

<script>
let currentSitinId = null;

function openRateModal(sitin_id, language) {
    currentSitinId = sitin_id;
    document.getElementById('sitin_id').value = sitin_id;
    document.getElementById('rateModal').classList.add('active');
    document.body.style.overflow = 'hidden';
    resetStars();
}

function closeRateModal() {
    document.getElementById('rateModal').classList.remove('active');
    document.body.style.overflow = '';
    document.querySelector('textarea[name="comment"]').value = '';
    resetStars();
}

function setRating(value) {
    document.getElementById('ratingValue').value = value;
    const stars = document.querySelectorAll('.star');
    stars.forEach((star, index) => {
        if (index < value) {
            star.classList.add('active');
        } else {
            star.classList.remove('active');
        }
    });
}

function resetStars() {
    document.getElementById('ratingValue').value = 0;
    document.querySelectorAll('.star').forEach(star => {
        star.classList.remove('active');
    });
}

// Close modal when clicking outside it
document.getElementById('rateModal')?.addEventListener('click', function(e) {
    if (e.target === this) {
        closeRateModal();
    }
});

// Load notification count on page load and refresh every 30 seconds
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
