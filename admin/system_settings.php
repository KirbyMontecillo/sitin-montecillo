<?php
session_start();
if (!isset($_SESSION['student_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}
require_once '../db/db.php';
$current_page = basename($_SERVER['PHP_SELF']);

$message = '';
$message_type = '';

// Get current settings
$settings = [];
try {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings");
    $rows = $stmt->fetchAll();
    foreach ($rows as $row) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
} catch (Exception $e) {
    // Table might not exist yet
}

// Initialize default settings if they don't exist
$default_settings = [
    'reservation_enabled' => 'on',
    'sitin_enabled' => 'on',
];

foreach ($default_settings as $key => $value) {
    if (!isset($settings[$key])) {
        $settings[$key] = $value;
    }
}

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_settings') {
    try {
        $pdo->beginTransaction();
        
        // Update or insert reservation_enabled setting
        if (isset($_POST['reservation_enabled'])) {
            $value = $_POST['reservation_enabled'];
            $stmt = $pdo->prepare("
                INSERT INTO system_settings (setting_key, setting_value, description)
                VALUES ('reservation_enabled', ?, 'Enable/disable reservation feature for students')
                ON DUPLICATE KEY UPDATE 
                setting_value = VALUES(setting_value),
                updated_at = NOW()
            ");
            $stmt->execute([$value]);
        }
        
        // Update or insert sitin_enabled setting
        if (isset($_POST['sitin_enabled'])) {
            $value = $_POST['sitin_enabled'];
            $stmt = $pdo->prepare("
                INSERT INTO system_settings (setting_key, setting_value, description)
                VALUES ('sitin_enabled', ?, 'Enable/disable sit-in feature for students')
                ON DUPLICATE KEY UPDATE 
                setting_value = VALUES(setting_value),
                updated_at = NOW()
            ");
            $stmt->execute([$value]);
        }
        
        $pdo->commit();
        
        // Refresh settings
        $stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings");
        $rows = $stmt->fetchAll();
        $settings = [];
        foreach ($rows as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
        
        $message = "✓ Settings updated successfully!";
        $message_type = 'success';
    } catch (Exception $e) {
        $message = "✗ Error updating settings: " . $e->getMessage();
        $message_type = 'error';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../static/css/bootstrap.min.css">
    <link rel="stylesheet" href="../static/css/style.css">
    <script src="../static/js/dark-mode.js"></script>
    <style>
        body { background: #f7f9fc !important; }
        .page-wrapper { padding: 1.5rem 2rem; }
        .page-header { margin-bottom: 2rem; }
        .page-title { font-size: 28px; font-weight: 600; color: #1a3a6b; margin-bottom: 0.5rem; }
        .page-desc { font-size: 13px; color: #8aa0b8; }

        .settings-container { max-width: 600px; }
        
        .settings-panel { 
            background: #fff; 
            border: 1px solid #dce8f5; 
            border-radius: 10px; 
            padding: 2rem; 
            margin-bottom: 1.5rem;
        }
        
        .panel-title { font-size: 16px; font-weight: 600; color: #1a3a6b; margin-bottom: 1.5rem; }
        
        .setting-item {
            padding: 1.25rem;
            background: #f7f9fc;
            border: 1px solid #dce8f5;
            border-radius: 8px;
            margin-bottom: 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .setting-info h3 { font-size: 13px; font-weight: 600; color: #1a3a6b; margin-bottom: 0.35rem; }
        .setting-info p { font-size: 12px; color: #8aa0b8; margin: 0; }
        
        .toggle-switch {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .switch-input {
            position: relative;
            width: 50px;
            height: 26px;
        }
        
        .switch-input input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        
        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #bbb;
            transition: 0.3s;
            border-radius: 26px;
        }
        
        .slider:before {
            position: absolute;
            content: "";
            height: 20px;
            width: 20px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            transition: 0.3s;
            border-radius: 50%;
        }
        
        input:checked + .slider {
            background-color: #28a745;
        }
        
        input:checked + .slider:before {
            transform: translateX(24px);
        }
        
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-badge.on { background: #d4edda; color: #155724; }
        .status-badge.off { background: #f8d7da; color: #721c24; }
        
        .btn-save {
            padding: 10px 24px;
            background: #2e7fc1;
            color: #fff;
            border: none;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            margin-top: 1rem;
        }
        
        .btn-save:hover { background: #1a6aaa; }
        
        .alert { padding: 12px 16px; border-radius: 6px; margin-bottom: 1.5rem; font-size: 13px; }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        
        .info-box { 
            background: #eaf4fb; 
            border: 1px solid #bee5eb; 
            border-radius: 8px; 
            padding: 1rem; 
            margin-bottom: 1.5rem;
            font-size: 13px;
            color: #0c5460;
            line-height: 1.6;
        }
        
        .info-box strong { color: #0c5460; }
    </style>
    <title>System Settings — UC Sit-In Monitor</title>
</head>
<body>

<nav class="uc-nav">
    <div class="uc-nav-brand">
        <img src="../static/images/uc_logo.png" alt="UC Logo">
        College of Computer Studies Admin
    </div>
    <div class="uc-nav-links">
        <a href="dashboard.php" <?php echo $current_page === 'dashboard.php' ? 'class="active"' : ''; ?>>Home</a>
        <a href="search.php" <?php echo $current_page === 'search.php' ? 'class="active"' : ''; ?>>Search</a>
        <a href="students.php" <?php echo $current_page === 'students.php' ? 'class="active"' : ''; ?>>Students</a>
        <a href="sitin.php" <?php echo $current_page === 'sitin.php' ? 'class="active"' : ''; ?>>Sit-in</a>
        <a href="reservations.php" <?php echo $current_page === 'reservations.php' ? 'class="active"' : ''; ?>>
            Reservations
            <span id="resBadge" style="background: #dc3545; color: #fff; padding: 0px 6px; border-radius: 10px; font-size: 11px; font-weight: 600; margin-left: 4px; display: none;">0</span>
        </a>
        <a href="view_sitin_records.php" <?php echo $current_page === 'view_sitin_records.php' ? 'class="active"' : ''; ?>>Records</a>
        <a href="generate_reports.php" <?php echo $current_page === 'generate_reports.php' ? 'class="active"' : ''; ?>>Reports</a>
        <a href="feedback_reports.php" <?php echo $current_page === 'feedback_reports.php' ? 'class="active"' : ''; ?>>Feedback</a>
        <a href="../leaderboard.php" <?php echo $current_page === 'leaderboard.php' ? 'class="active"' : ''; ?>>Leaderboard</a>
        <a href="software_import.php" <?php echo $current_page === 'software_import.php' ? 'class="active"' : ''; ?>>Software</a>
        <a href="system_settings.php" <?php echo $current_page === 'system_settings.php' ? 'class="active"' : ''; ?>>Settings</a>
        <button id="darkModeToggle" class="dark-mode-toggle" title="Toggle Dark Mode">🌙</button>
        <a href="../process/process_logout.php" class="btn-logout">Log out</a>
    </div>
</nav>

<div class="page-wrapper">
    <div class="page-header">
        <h1 class="page-title">⚙️ System Settings</h1>
        <p class="page-desc">Configure system features and manage student access</p>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-<?= $message_type === 'success' ? 'success' : 'error' ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <div class="settings-container">
        <div class="info-box">
            <strong>💡 Tip:</strong> Use these toggles to enable or disable features for students. When a feature is turned off, students won't be able to access that page.
        </div>

        <form method="POST" action="">
            <input type="hidden" name="action" value="update_settings">
            
            <div class="settings-panel">
                <div class="panel-title">📋 Feature Management</div>

                <!-- Reservation Setting -->
                <div class="setting-item">
                    <div class="setting-info">
                        <h3>Computer Reservation</h3>
                        <p>Allow students to reserve computers</p>
                    </div>
                    <div class="toggle-switch">
                        <label class="switch-input">
                            <input type="hidden" name="reservation_enabled" value="off">
                            <input type="checkbox" 
                                   name="reservation_enabled" 
                                   value="on"
                                   <?= $settings['reservation_enabled'] === 'on' ? 'checked' : '' ?>>
                            <span class="slider"></span>
                        </label>
                        <span class="status-badge <?= $settings['reservation_enabled'] === 'on' ? 'on' : 'off' ?>">
                            <?= $settings['reservation_enabled'] === 'on' ? 'ON' : 'OFF' ?>
                        </span>
                    </div>
                </div>

                <!-- Sit-in Setting -->
                <div class="setting-item">
                    <div class="setting-info">
                        <h3>Sit-in Logging</h3>
                        <p>Allow students to log in/out of sit-in sessions</p>
                    </div>
                    <div class="toggle-switch">
                        <label class="switch-input">
                            <input type="hidden" name="sitin_enabled" value="off">
                            <input type="checkbox" 
                                   name="sitin_enabled" 
                                   value="on"
                                   <?= $settings['sitin_enabled'] === 'on' ? 'checked' : '' ?>>
                            <span class="slider"></span>
                        </label>
                        <span class="status-badge <?= $settings['sitin_enabled'] === 'on' ? 'on' : 'off' ?>">
                            <?= $settings['sitin_enabled'] === 'on' ? 'ON' : 'OFF' ?>
                        </span>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn-save">💾 Save Settings</button>
        </form>

        <div class="info-box" style="margin-top: 2rem; background: #fff3cd; border-color: #ffeaa7; color: #856404;">
            <strong>⚠️ Note:</strong> When you disable a feature, students will see a message indicating the feature is temporarily unavailable when they try to access it.
        </div>
    </div>
</div>

<script src="../static/js/bootstrap.bundle.min.js"></script>
<script>
function updateAdminBadges() {
    fetch('../process/get_admin_counts.php')
        .then(r => r.json())
        .then(data => {
            const badge = document.getElementById('resBadge');
            if (badge && data.pending_reservations > 0) {
                badge.textContent = data.pending_reservations;
                badge.style.display = 'inline-block';
            } else if (badge) {
                badge.style.display = 'none';
            }
        })
        .catch(err => console.error('Error fetching admin counts:', err));
}
document.addEventListener('DOMContentLoaded', updateAdminBadges);
setInterval(updateAdminBadges, 30000);
</script>
</body>
</html>
