<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}
require_once 'db/db.php';

$current_page = basename($_SERVER['PHP_SELF']);
$role = $_SESSION['role'] ?? 'student';
$current_student_id = $_SESSION['student_id'];

// Ensure schema columns exist before leaderboard calculations
$stmt = $pdo->prepare("SHOW COLUMNS FROM sitin LIKE 'task_status'");
$stmt->execute();
if ($stmt->rowCount() === 0) {
    $pdo->exec("ALTER TABLE sitin ADD COLUMN task_status ENUM('completed', 'in progress', 'needs follow-up') DEFAULT 'in progress' AFTER status");
}
$stmt = $pdo->prepare("SHOW COLUMNS FROM sitin LIKE 'points_awarded'");
$stmt->execute();
if ($stmt->rowCount() === 0) {
    $pdo->exec("ALTER TABLE sitin ADD COLUMN points_awarded INT DEFAULT 0 AFTER task_status");
}

$sql = "SELECT s.student_id,
               CONCAT(s.first_name, ' ', s.last_name) AS name,
               s.profile_image,
               COALESCE(SUM(si.points_awarded), 0) AS total_points,
               COALESCE(SUM(TIME_TO_SEC(TIMEDIFF(si.logout_time, si.login_time))) / 3600, 0) AS total_hours,
               COALESCE(SUM(si.task_status = 'completed') / NULLIF(COUNT(si.id), 0), 0) AS completion_rate,
               COUNT(si.id) AS completed_sessions
        FROM students s
        LEFT JOIN sitin si ON s.student_id = si.student_id AND si.status = 'done'
        GROUP BY s.student_id, s.profile_image";
$stmt = $pdo->query($sql);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

$max_points = 0;
$max_hours = 0;
foreach ($students as $row) {
    $max_points = max($max_points, (int)$row['total_points']);
    $max_hours = max($max_hours, (float)$row['total_hours']);
}

foreach ($students as &$row) {
    $points_pct = $max_points > 0 ? min(100, ($row['total_points'] / $max_points) * 100) : 0;
    $hours_pct = $max_hours > 0 ? min(100, ($row['total_hours'] / $max_hours) * 100) : 0;
    $completion_pct = round($row['completion_rate'] * 100, 2);
    $row['score'] = round((0.5 * $points_pct) + (0.3 * $hours_pct) + (0.2 * $completion_pct), 2);
    $row['completion_pct'] = $completion_pct;
    $row['total_hours'] = round((float)$row['total_hours'], 2);
    $row['total_points'] = (int)$row['total_points'];
}
unset($row);

usort($students, function ($a, $b) {
    return $b['score'] <=> $a['score'];
});

$rank = 0;
$previousScore = null;
foreach ($students as $index => &$row) {
    if ($previousScore === null || $row['score'] !== $previousScore) {
        $rank = $index + 1;
    }
    $row['rank'] = $rank;
    $previousScore = $row['score'];
}
unset($row);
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
    <style>
        body { background: #f0f4f8 !important; }
        .page-wrapper { padding: 2rem 3rem; max-width: 1200px; margin: 0 auto; }
        .page-header { text-align: center; margin-bottom: 3rem; }
        .page-title { font-size: 36px; font-weight: 800; color: #0f2045; letter-spacing: -0.02em; margin-bottom: 0.5rem; }
        .page-desc { font-size: 14px; color: #5a7090; }

        /* Podium Styles */
        .podium-container {
            display: flex;
            justify-content: center;
            align-items: flex-end;
            gap: 20px;
            margin-bottom: 4rem;
            padding-top: 2rem;
        }

        .podium-card {
            background: #fff;
            border-radius: 20px;
            padding: 2.5rem 1.5rem 2rem;
            text-align: center;
            width: 230px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            position: relative;
            transition: transform 0.3s ease;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .podium-card:hover { transform: translateY(-10px); }

        .podium-card.rank-1 { min-height: 360px; border: 3px solid #ffd700; z-index: 3; }
        .podium-card.rank-2 { min-height: 310px; border: 3px solid #c0c0c0; z-index: 2; }
        .podium-card.rank-3 { min-height: 280px; border: 3px solid #cd7f32; z-index: 1; }

        .podium-rank-badge {
            position: absolute;
            top: -25px;
            left: 50%;
            transform: translateX(-50%);
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            font-weight: 800;
            color: #fff;
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
        }

        .rank-1 .podium-rank-badge { background: linear-gradient(135deg, #ffd700, #ff8c00); }
        .rank-2 .podium-rank-badge { background: linear-gradient(135deg, #c0c0c0, #708090); }
        .rank-3 .podium-rank-badge { background: linear-gradient(135deg, #cd7f32, #8b4513); }

        .podium-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            margin: 0 auto 1.25rem;
            object-fit: cover;
            border: 4px solid #fff;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        .podium-name { font-size: 16px; font-weight: 700; color: #0f2045; margin-bottom: 0.25rem; }
        .podium-id { font-size: 12px; color: #8aa0b8; margin-bottom: 1rem; }
        .podium-score { font-size: 28px; font-weight: 800; color: #1e3a8a; margin-bottom: 0.5rem; }
        .podium-score-label { font-size: 10px; font-weight: 700; text-transform: uppercase; color: #8aa0b8; letter-spacing: 0.05em; }

        /* Table Styles */
        .table-wrapper {
            background: #fff;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        }

        .records-table { width: 100%; border-collapse: collapse; }
        .records-table thead { background: #f8fafc; border-bottom: 2px solid #edf2f7; }
        .records-table th { padding: 16px 24px; text-align: left; font-size: 11px; text-transform: uppercase; color: #64748b; font-weight: 700; letter-spacing: 0.05em; }
        .records-table td { padding: 18px 24px; font-size: 14px; color: #1e293b; border-bottom: 1px solid #f1f5f9; }
        .records-table tr:last-child td { border-bottom: none; }
        .records-table tr:hover { background: #f8fafc; }

        .rank-num { font-weight: 800; color: #64748b; font-size: 15px; }
        .student-name-cell { font-weight: 600; color: #0f2045; }
        .score-pill { background: #e0e7ff; color: #4338ca; padding: 4px 12px; border-radius: 12px; font-weight: 700; font-size: 13px; }
        .highlight-row { background: #fffbeb !important; }

        @media (max-width: 900px) {
            .podium-container { flex-direction: column; align-items: center; }
            .podium-card { height: auto !important; width: 100%; max-width: 320px; }
        }
    </style>
    <title>Leaderboard — UC Sit-In Monitor</title>
</head>
<body>
<nav class="uc-nav">
    <div class="uc-nav-brand">
        <img src="static/images/uc_logo.png" alt="UC Logo">
        <?php echo ($role === 'admin') ? 'College of Computer Studies Admin' : 'CCS Sit-In Monitor'; ?>
    </div>
    <div class="uc-nav-links">
        <?php if ($role === 'admin'): ?>
            <a href="admin/dashboard.php">Home</a>
            <a href="admin/search.php">Search</a>
            <a href="admin/students.php">Students</a>
            <a href="admin/sitin.php">Sit-in</a>
            <a href="admin/reservations.php">
                Reservations
                <span id="resBadge" style="background: #dc3545; color: #fff; padding: 0px 6px; border-radius: 10px; font-size: 11px; font-weight: 600; margin-left: 4px; display: none;">0</span>
            </a>
            <a href="admin/view_sitin_records.php">Records</a>
            <a href="admin/generate_reports.php">Reports</a>
            <a href="admin/feedback_reports.php">Feedback</a>
            <a href="leaderboard.php" class="active">Leaderboard</a>
            <a href="admin/software_import.php">Software</a>
            <a href="admin/system_settings.php">Settings</a>
        <?php else: ?>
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
        <?php endif; ?>
        <button id="darkModeToggle" class="dark-mode-toggle" title="Toggle Dark Mode">🌙</button>
        <a href="process/process_logout.php" class="btn-logout">Log out</a>
    </div>
</nav>

<div class="page-wrapper">
    <div class="page-header">
        <h1 class="page-title">Leaderboard</h1>
        <p class="page-desc">Ranking our most dedicated and productive students</p>
    </div>

    <?php if (!empty($students)): ?>
        <!-- Victory Podium -->
        <div class="podium-container">
            <?php 
            // Podium order: 2nd, 1st, 3rd for visual balance
            $podium_order = [1, 0, 2];
            foreach ($podium_order as $idx): 
                if (!isset($students[$idx])) continue;
                $s = $students[$idx];
                $rank_class = "rank-" . ($idx + 1);
                $medal = ($idx === 0) ? "🥇" : (($idx === 1) ? "🥈" : "🥉");
                $avatar_path = !empty($s['profile_image']) ? 'static/uploads/' . $s['profile_image'] : null;
            ?>
                <div class="podium-card <?= $rank_class ?>">
                    <div class="podium-rank-badge"><?= $medal ?></div>
                    <?php if ($avatar_path && file_exists($avatar_path)): ?>
                        <img src="<?= $avatar_path ?>" alt="Avatar" class="podium-avatar">
                    <?php else: ?>
                        <div class="podium-avatar" style="background: #e2e8f0; display: flex; align-items: center; justify-content: center; font-size: 28px; font-weight: 700; color: #0f2045; margin: 0 auto 1.25rem;">
                            <?= substr($s['name'], 0, 1) ?>
                        </div>
                    <?php endif; ?>
                    <div class="podium-name"><?= htmlspecialchars($s['name']) ?></div>
                    <div class="podium-id">ID: <?= htmlspecialchars($s['student_id']) ?></div>
                    <div class="podium-score"><?= number_format($s['score'], 1) ?></div>
                    <div class="podium-score-label">Overall Rank Score</div>
                    <div style="margin-top: 1rem; font-size: 11px; color: #5a7090;">
                        <b><?= $s['total_points'] ?></b> pts &nbsp;·&nbsp; <b><?= $s['total_hours'] ?></b> hrs
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- The Rest of the Ranks -->
        <div class="table-wrapper">
            <table class="records-table">
                <thead>
                    <tr>
                        <th>Rank</th>
                        <th>Student</th>
                        <th class="text-center">Total Points</th>
                        <th class="text-center">Hours</th>
                        <th class="text-center">Goals met</th>
                        <th class="text-right">Final Score</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    // Start from 4th place (index 3)
                    for ($i = 0; $i < count($students); $i++): 
                        $row = $students[$i];
                        $is_current = ($row['student_id'] === $current_student_id);
                    ?>
                        <tr class="<?= $is_current ? 'highlight-row' : '' ?>">
                            <td class="rank-num">#<?= $row['rank'] ?></td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 12px;">
                                    <?php 
                                    $row_avatar = !empty($row['profile_image']) ? 'static/uploads/' . $row['profile_image'] : null;
                                    if ($row_avatar && file_exists($row_avatar)): 
                                    ?>
                                        <img src="<?= $row_avatar ?>" style="width: 32px; height: 32px; border-radius: 50%; object-fit: cover;">
                                    <?php else: ?>
                                        <div style="width: 32px; height: 32px; border-radius: 50%; background: #e2e8f0; display: flex; align-items: center; justify-content: center; font-size: 10px; font-weight: 700; color: #0f2045;">
                                            <?= substr($row['name'], 0, 1) ?>
                                        </div>
                                    <?php endif; ?>
                                    <div>
                                        <div class="student-name-cell"><?= htmlspecialchars($row['name']) ?></div>
                                        <div style="font-size: 11px; color: #64748b;">ID: <?= htmlspecialchars($row['student_id']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="text-center"><?= $row['total_points'] ?></td>
                            <td class="text-center"><?= number_format($row['total_hours'], 1) ?>h</td>
                            <td class="text-center"><?= number_format($row['completion_pct'], 0) ?>%</td>
                            <td class="text-right">
                                <span class="score-pill"><?= number_format($row['score'], 2) ?></span>
                            </td>
                        </tr>
                    <?php endfor; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="panel" style="padding: 3rem; text-align: center; color: #8aa0b8;">
            No student records found yet. Start a sit-in to appear here!
        </div>
    <?php endif; ?>
</div>

<script src="static/js/bootstrap.bundle.min.js"></script>
<script>
// Load notification count on page load
function loadNotificationCount() {
    const is_admin = <?= json_encode($role === 'admin') ?>;
    const endpoint = is_admin ? 'process/get_admin_counts.php' : 'process/get_notification_count.php';
    const badge_id = is_admin ? 'resBadge' : 'notificationBadge';

    fetch(endpoint)
        .then(r => r.json())
        .then(data => {
            const badge = document.getElementById(badge_id);
            const count = is_admin ? data.pending_reservations : data.count;
            if (badge && count > 0) {
                badge.textContent = count;
                badge.style.display = 'inline-block';
            } else if (badge) {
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
