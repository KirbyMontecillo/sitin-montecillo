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

$announcements = [];
try {
    $ann = $pdo->query("SELECT * FROM announcements ORDER BY created_at DESC");
    $announcements = $ann->fetchAll();
} catch (Exception $e) {}

$initials  = strtoupper(substr($student['first_name'], 0, 1) . substr($student['last_name'], 0, 1));
$has_image = !empty($student['profile_image']) && file_exists('static/uploads/' . $student['profile_image']);

// --- SMART RECOMMENDATION LOGIC ---
$recommended_lab = null;
$reco_reason = "";
$labs_info = [];

try {
    // 1. Get all labs and their current availability
    $stmt = $pdo->query("
        SELECT lab, 
               COUNT(*) as total, 
               SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) as available
        FROM computers 
        GROUP BY lab
    ");
    $labs_availability = $stmt->fetchAll(PDO::FETCH_UNIQUE|PDO::FETCH_ASSOC);

    // 2. Get software counts for each lab
    $stmt = $pdo->query("SELECT lab, COUNT(*) as sw_count FROM lab_software GROUP BY lab");
    $labs_sw = $stmt->fetchAll(PDO::FETCH_UNIQUE|PDO::FETCH_ASSOC);

    // 3. Score labs
    $best_score = -1;
    foreach ($labs_availability as $lab_name => $stats) {
        $score = 0;
        $avail_percent = ($stats['available'] / $stats['total']) * 100;
        
        // Base score on availability
        $score += $avail_percent * 0.5;
        
        // Add score for software count
        $sw_count = isset($labs_sw[$lab_name]) ? $labs_sw[$lab_name]['sw_count'] : 0;
        $score += $sw_count * 2;

        // Course-based preference
        if ($student['course'] === 'BSIT' && in_array($lab_name, ['524', '542'])) $score += 20;
        if ($student['course'] === 'BSCS' && in_array($lab_name, ['526', '530'])) $score += 20;

        if ($score > $best_score) {
            $best_score = $score;
            $recommended_lab = $lab_name;
            
            // Generate reason
            if ($avail_percent > 70) {
                $reco_reason = "This lab currently has " . $stats['available'] . " available computers, offering a spacious environment for your sit-in session.";
            } else {
                $reco_reason = "This lab is a popular choice for students today. It has " . ($sw_count > 0 ? $sw_count . " tools" : "everything") . " ready for you.";
            }
        }
    }

    // 4. Peak Time Prediction
    $stmt = $pdo->query("
        SELECT HOUR(login_time) as login_hour, COUNT(*) as count 
        FROM sitin 
        WHERE status = 'done' 
        GROUP BY login_hour 
        ORDER BY count DESC 
        LIMIT 1
    ");
    $peak_hour_data = $stmt->fetch();
    $peak_hour = $peak_hour_data ? $peak_hour_data['login_hour'] : 13; // Default to 1 PM if no data
    
    $current_hour = (int)date('H');
    $is_peak = (abs($current_hour - $peak_hour) <= 1);
    
    $peak_time_msg = "";
    if ($is_peak) {
        $peak_time_msg = "🚨 <strong>Peak Hour Alert:</strong> The labs are currently in a high-traffic window. Expect fewer available seats.";
    } else {
        $next_peak = $peak_hour > $current_hour ? $peak_hour : $peak_hour + 24;
        $peak_time_msg = "⏱️ <strong>Optimal Entry:</strong> You are outside the typical peak window (which starts around " . date('g A', mktime($peak_hour)) . "). Great time to visit!";
    }

} catch (Exception $e) {
    // Fallback if error
    $recommended_lab = '524';
    $reco_reason = "Our top-performing lab for computer studies.";
    $peak_time_msg = "Visit now for the best seat selection.";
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
    <title>Dashboard — UC Sit-In Monitor</title>
    <style>
        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.45); z-index: 1000; align-items: center; justify-content: center; }
        .modal-overlay.active { display: flex; }
        .modal-box { background: #fff; border-radius: 14px; padding: 2rem; width: 100%; max-width: 420px; position: relative; }
        .modal-close { position: absolute; top: 1rem; right: 1rem; background: none; border: 1px solid #d0e2f0; border-radius: 6px; width: 28px; height: 28px; cursor: pointer; font-size: 13px; color: #5a7090; }
        .modal-close:hover { background: #f7f9fc; }
        .btn-submit { padding: 10px 20px; background: #2e7fc1; color: #fff; border: none; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; }
        
        /* Dashboard Layout Update */
        .dashboard-grid {
            display: grid;
            grid-template-columns: 240px 1fr 300px;
            gap: 1.25rem;
            padding: 1.5rem 2rem;
            align-items: start;
        }
        @media (max-width: 1200px) {
            .dashboard-grid { grid-template-columns: 240px 1fr; }
            .recommendation-panel { grid-column: 1 / -1; order: -1; }
        }
        @media (max-width: 900px) {
            .dashboard-grid { grid-template-columns: 1fr; }
        }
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

<div class="dashboard-grid">

    <!-- Student Info -->
    <div class="panel student-card">
        <div class="panel-header">Student Information</div>
        <div class="panel-body">

            <?php if (isset($_SESSION['success'])): ?>
                <div class="modal-overlay active" id="successModal">
                    <div class="modal-box">
                        <button class="modal-close" onclick="closeSuccessModal()">✕</button>
                        <div style="text-align: center;">
                            <div style="font-size: 48px; margin-bottom: 1rem; color: #28a745;">✓</div>
                            <h3 style="margin-bottom: 0.5rem;"><?= $_SESSION['success']; unset($_SESSION['success']); ?></h3>
                            <p style="font-size: 12px; color: #8aa0b8; margin-bottom: 1.5rem;">Welcome back!</p>
                            <button class="btn-submit" onclick="closeSuccessModal()" style="background: #28a745; width: 100%; border: none;">Continue</button>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Avatar: image or initials -->
            <?php if ($has_image): ?>
                <img src="static/uploads/<?= htmlspecialchars($student['profile_image']) ?>"
                     class="student-avatar-img" alt="Profile Photo" style="width:72px;height:72px;border-radius:50%;object-fit:cover;border:2px solid #dce8f5;display:block;margin:0 auto 1.1rem;">
            <?php else: ?>
                <div class="student-avatar"><?= $initials ?></div>
            <?php endif; ?>

            <div class="info-row">
                <span class="info-key">Name</span>
                <span class="info-val"><?= htmlspecialchars($student['first_name'] . ' ' . $student['middle_name'] . ' ' . $student['last_name']) ?></span>
            </div>
            <div class="info-row">
                <span class="info-key">Course</span>
                <span class="info-val"><?= htmlspecialchars($student['course']) ?></span>
            </div>
            <div class="info-row">
                <span class="info-key">Year level</span>
                <span class="info-val"><?= htmlspecialchars($student['course_level']) ?></span>
            </div>
            <div class="info-row">
                <span class="info-key">Email</span>
                <span class="info-val"><?= htmlspecialchars($student['email']) ?></span>
            </div>
            <div class="info-row">
                <span class="info-key">Address</span>
                <span class="info-val"><?= htmlspecialchars($student['address'] ?? '—') ?></span>
            </div>
            <div class="info-row">
                <span class="info-key">Sessions remaining</span>
                <span class="session-pill">
                <span class="session-dot"></span>
                <?= htmlspecialchars($student['sessions']) ?>
                </span>
            </div>
        </div>
    </div>

    <!-- Center Column: Announcements & Rules -->
    <div style="display: flex; flex-direction: column; gap: 1.25rem;">
        <!-- Announcements -->
        <div class="panel">
            <div class="panel-header">Announcements</div>
            <div class="panel-body">
                <?php if (empty($announcements)): ?>
                    <p class="no-content">No announcements yet.</p>
                <?php else: ?>
                    <?php foreach ($announcements as $ann): ?>
                        <div class="ann-item">
                            <div class="ann-meta">CCS Admin &nbsp;·&nbsp; <?= date('M j, Y', strtotime($ann['created_at'])) ?></div>
                            <div class="ann-text"><?= htmlspecialchars($ann['content']) ?></div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Rules -->
        <div class="panel rules-panel">
            <div class="panel-header">Rules and Regulations</div>
            <div class="panel-body">
                <div class="rules-body">
                    <h3>University of Cebu</h3>
                    <h4>COLLEGE OF INFORMATION &amp; COMPUTER STUDIES</h4>
                    <p>To avoid embarrassment and maintain camaraderie with your friends and superiors at our laboratories, please observe the following:</p>
                    <p>1. Maintain silence, proper decorum, and discipline inside the laboratory. Mobile phones and other personal equipment must be switched off.</p>
                    <p>2. Games are not allowed inside the lab including computer-related and card games.</p>
                    <p>3. Surfing the Internet is allowed only with the permission of the instructor. Downloading and installing software are strictly prohibited.</p>
                    <p>4. Students must be in prescribed school uniforms. No ID, no entry.</p>
                    <p>5. All food and drinks are prohibited inside the laboratory.</p>
                    <p>6. Students are not allowed to stay in the laboratory unless there is an instructor or laboratory assistant present.</p>
                    <p>7. Students are not allowed to change computer settings or install software without permission.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column: Smart AI Recommendation -->
    <div class="panel recommendation-panel" style="background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%); border: none; color: #fff;">
        <div class="panel-header" style="background: rgba(255,255,255,0.1); color: #fff; border-bottom: 1px solid rgba(255,255,255,0.1);">
            <div style="display: flex; align-items: center; gap: 8px;">
                <span>✨</span> Smart AI Suggestion
            </div>
        </div>
        <div class="panel-body" style="padding: 1.25rem;">
            <div style="font-size: 12px; color: rgba(255,255,255,0.8); margin-bottom: 1rem;">
                Based on real-time data:
            </div>
            
            <div style="background: rgba(255,255,255,0.15); border-radius: 12px; padding: 1rem; margin-bottom: 1rem; border: 1px solid rgba(255,255,255,0.2);">
                <div style="font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 4px; color: rgba(255,255,255,0.7);">Go to</div>
                <div style="font-size: 18px; font-weight: 800; display: flex; align-items: center; gap: 8px;">
                    Lab <?= $recommended_lab ?>
                    <span style="font-size: 10px; background: #22c55e; color: #fff; padding: 1px 6px; border-radius: 8px;">Optimal</span>
                </div>
            </div>

            <p style="font-size: 13px; line-height: 1.5; margin-bottom: 1.25rem; color: #fff; opacity: 0.95;">
                <?= $reco_reason ?>
            </p>

            <div style="background: rgba(0,0,0,0.15); border-radius: 8px; padding: 10px; margin-bottom: 1.25rem; font-size: 11.5px; border-left: 3px solid #facc15;">
                <?= $peak_time_msg ?>
            </div>

            <a href="reservation.php?lab=<?= $recommended_lab ?>" style="display: block; text-align: center; background: #fff; color: #1e3a8a; padding: 8px; border-radius: 8px; font-weight: 700; font-size: 12.5px; text-decoration: none; transition: all 0.2s;">
                Reserve Now →
            </a>
        </div>
    </div>

</div>

<script src="static/js/bootstrap.bundle.min.js"></script>
<script>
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

// Load on page load
document.addEventListener('DOMContentLoaded', loadNotificationCount);

// Refresh every 30 seconds
setInterval(loadNotificationCount, 30000);

function closeSuccessModal() {
    const modal = document.getElementById('successModal');
    if (modal) {
        modal.classList.remove('active');
    }
}

document.getElementById('successModal')?.addEventListener('click', function(e) {
    if (e.target === this) {
        closeSuccessModal();
    }
});
</script>
</body>
</html>