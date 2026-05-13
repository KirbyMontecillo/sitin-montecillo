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

$initials  = strtoupper(substr($student['first_name'], 0, 1) . substr($student['last_name'], 0, 1));
$full_name = htmlspecialchars($student['first_name'] . ' ' . $student['middle_name'] . ' ' . $student['last_name']);
$has_image = !empty($student['profile_image']) && file_exists('static/uploads/' . $student['profile_image']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="static/css/bootstrap.min.css">
    <link rel="stylesheet" href="static/css/style.css">
    <style>
        body { background: #f7f9fc !important; font-family: "Segoe UI", sans-serif !important; margin: 0 !important; padding: 0 !important; }
        .edit-profile-grid { display: grid; grid-template-columns: 220px 1fr; gap: 1.5rem; padding: 1.5rem 2rem; align-items: start; }
        .panel { background: #fff; border: 1px solid #dce8f5; border-radius: 14px; overflow: hidden; }
        .panel-header { background: #1a3a6b; padding: .65rem 1.25rem; color: #fff; font-size: 12.5px; font-weight: 600; }
        .panel-body { padding: 1.25rem 1.5rem; }
        .profile-summary { padding: 1.75rem 1.25rem; text-align: center; }
        .profile-avatar-big { width: 88px; height: 88px; border-radius: 50%; background: linear-gradient(135deg, #1a3a6b 0%, #2e7fc1 100%); display: flex; align-items: center; justify-content: center; font-size: 28px; font-weight: 600; color: #fff; margin: 0 auto; }
        .profile-avatar-img { width: 88px; height: 88px; border-radius: 50%; object-fit: cover; border: 2px solid #dce8f5; display: block; }
        .avatar-upload-wrap { position: relative; width: 88px; margin: 0 auto 1rem; }
        .avatar-pencil { position: absolute; bottom: 2px; right: 2px; width: 26px; height: 26px; background: #1a3a6b; color: #fff; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 12px; cursor: pointer; border: 2px solid #fff; }
        .avatar-pencil:hover { background: #2e7fc1; }
        .profile-name { font-size: 15px; font-weight: 600; color: #1a3a6b; margin-bottom: .2rem; }
        .profile-sub { font-size: 12.5px; color: #7a8fa6; margin-bottom: .5rem; }
        .profile-divider { border: none; border-top: 1px solid #eaf4fb; margin: 1rem 0; }
        .profile-stat { display: flex; justify-content: space-between; align-items: center; padding: 6px 0; font-size: 12.5px; }
        .profile-stat-key { color: #8aa0b8; }
        .profile-stat-val { font-weight: 600; color: #1a3a6b; }
        .profile-stat-sm { font-size: 11px; word-break: break-all; }
        .session-pill { display: inline-flex; align-items: center; gap: 6px; background: #eaf4fb; color: #1a3a6b; font-weight: 600; font-size: 13px; padding: 4px 12px; border-radius: 20px; }
        .session-dot { width: 7px; height: 7px; border-radius: 50%; background: #2e7fc1; flex-shrink: 0; }
        .edit-panels { display: flex; flex-direction: column; gap: 1.25rem; }
        .field { display: flex; flex-direction: column; gap: 4px; margin-bottom: 12px; }
        .field.mb-0 { margin-bottom: 0; }
        .field label { font-size: 11.5px; font-weight: 600; color: #5a7090; }
        .field input, .field select { border: 1px solid #d0e2f0; border-radius: 8px; padding: 8px 11px; font-size: 13.5px; font-family: inherit; color: #1a3a6b; background: #fff; outline: none; width: 100%; transition: border .15s, box-shadow .15s; }
        .field input:focus, .field select:focus { border-color: #2e7fc1; box-shadow: 0 0 0 3px rgba(46,127,193,.1); }
        .grid2 { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .grid3 { display: grid; grid-template-columns: 1fr 80px; gap: 12px; }
        .id-badge { display: flex; align-items: center; gap: 8px; background: #f7f9fc; border: 1px dashed #d0e2f0; border-radius: 8px; padding: 8px 11px; font-size: 13.5px; color: #aaa; }
        .edit-btn-row { display: flex; justify-content: flex-end; gap: 10px; padding: 1rem 1.5rem; }
        .btn-save { padding: 9px 24px; background: #1a3a6b; color: #fff; border: none; border-radius: 8px; font-size: 13.5px; font-weight: 600; cursor: pointer; }
        .btn-save:hover { background: #142d56; }
        .btn-cancel { padding: 9px 20px; background: #fff; color: #5a7090; border: 1px solid #d0e2f0; border-radius: 8px; font-size: 13.5px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; }
    </style>
    <script src="static/js/dark-mode.js"></script>
    <title>Edit Profile — UC Sit-In Monitor</title>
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

<div class="edit-profile-grid">

    <!-- Left: Profile summary -->
    <div class="panel profile-summary">

        <!-- Avatar with pencil -->
        <div class="avatar-upload-wrap">
            <?php if ($has_image): ?>
                <img src="static/uploads/<?= htmlspecialchars($student['profile_image']) ?>"
                     class="profile-avatar-img" alt="Profile" id="avatarPreview">
            <?php else: ?>
                <div class="profile-avatar-big" id="avatarInitials"><?= $initials ?></div>
            <?php endif; ?>
            <label for="profile_image_input" class="avatar-pencil" title="Change photo">✏</label>
        </div>

        <div class="profile-name"><?= $full_name ?></div>
        <div class="profile-sub"><?= htmlspecialchars($student['course']) ?> · Year <?= htmlspecialchars($student['course_level']) ?></div>
        <hr class="profile-divider">
        <div class="profile-stat">
            <span class="profile-stat-key">ID</span>
            <span class="profile-stat-val"><?= htmlspecialchars($student['student_id']) ?></span>
        </div>
        <div class="profile-stat">
            <span class="profile-stat-key">Email</span>
            <span class="profile-stat-val profile-stat-sm"><?= htmlspecialchars($student['email']) ?></span>
        </div>
        <div class="profile-stat">
            <span class="profile-stat-key">Session</span>
            <span class="session-pill"><span class="session-dot"></span> 30</span>
        </div>
    </div>

    <!-- Right: Edit panels -->
    <div class="edit-panels">

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger py-2"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success py-2"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>

        <form action="process/process_edit_profile.php" method="POST" enctype="multipart/form-data">

            <!-- Hidden file input -->
            <input type="file" id="profile_image_input" name="profile_image" accept="image/*" style="display:none">

            <div class="panel">
                <div class="panel-header">Personal information</div>
                <div class="panel-body">

                    <div class="field">
                        <label>ID Number <span style="color:#b0c4d8;font-weight:400">(cannot be changed)</span></label>
                        <div class="id-badge">🔒 <?= htmlspecialchars($student['student_id']) ?></div>
                    </div>

                    <div class="grid2">
                        <div class="field">
                            <label>Last name</label>
                            <input type="text" name="last_name" value="<?= htmlspecialchars($student['last_name']) ?>" required>
                        </div>
                        <div class="field">
                            <label>First name</label>
                            <input type="text" name="first_name" value="<?= htmlspecialchars($student['first_name']) ?>" required>
                        </div>
                    </div>

                    <div class="field">
                        <label>Middle name</label>
                        <input type="text" name="middle_name" value="<?= htmlspecialchars($student['middle_name'] ?? '') ?>">
                    </div>

                    <div class="field">
                        <label>Course</label>
                        <select name="course" required>
                            <?php
                            $courses = [
                                'BSIT' => 'BS Information Technology',
                                'BSCS' => 'BS Computer Science',
                                'BSCE' => 'BS Civil Engineering',
                                'BSEE' => 'BS Electrical Engineering',
                                'BSME' => 'BS Mechanical Engineering',
                                'BSBA' => 'BS Business Administration',
                                'BSED' => 'BS Education',
                                'BSN'  => 'BS Nursing',
                                'BSA'  => 'BS Accountancy',
                            ];
                            foreach ($courses as $val => $label):
                                $sel = $student['course'] === $val ? 'selected' : '';
                            ?>
                                <option value="<?= $val ?>" <?= $sel ?>><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field mb-0">
                        <label>Year level</label>
                        <input type="number" name="course_level" value="<?= htmlspecialchars($student['course_level']) ?>" min="1" max="5" required>
                    </div>

                </div>
            </div>

            <div class="panel">
                <div class="panel-header">Contact details</div>
                <div class="panel-body">
                    <div class="field">
                        <label>Email</label>
                        <input type="email" name="email" value="<?= htmlspecialchars($student['email']) ?>" required>
                    </div>
                    <div class="field mb-0">
                        <label>Address <span style="color:#b0c4d8;font-weight:400">(optional)</span></label>
                        <input type="text" name="address" value="<?= htmlspecialchars($student['address'] ?? '') ?>">
                    </div>
                </div>
            </div>

            <div class="panel">
                <div class="edit-btn-row">
                    <a href="dashboard.php" class="btn-cancel">Cancel</a>
                    <button type="submit" class="btn-save">Save changes</button>
                </div>
            </div>

        </form>
    </div>

</div>

<script>
document.getElementById('profile_image_input').addEventListener('change', function () {
    const file = this.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = function (e) {
        const wrap = document.querySelector('.avatar-upload-wrap');
        // Replace initials div with img if needed
        let img = document.getElementById('avatarPreview');
        const initials = document.getElementById('avatarInitials');
        if (!img) {
            img = document.createElement('img');
            img.id = 'avatarPreview';
            img.className = 'profile-avatar-img';
            img.alt = 'Profile';
            if (initials) initials.replaceWith(img);
        }
        img.src = e.target.result;
    };
    reader.readAsDataURL(file);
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

<script src="static/js/bootstrap.bundle.min.js"></script>
</body>
</html>