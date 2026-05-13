<?php
session_start();
if (!isset($_SESSION['student_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit();
}
require_once 'db/db.php';

$current_page = basename($_SERVER['PHP_SELF']);
$student_id = $_SESSION['student_id'];

// Get all labs and their software
try {
    $stmt = $pdo->prepare("
        SELECT lab, software_name, version
        FROM lab_software
        ORDER BY lab ASC, software_name ASC
    ");
    $stmt->execute();
    $raw_software = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $all_software = [];
    foreach ($raw_software as $sw) {
        // Normalize lab name (remove "Lab " prefix if exists)
        $lab_key = str_ireplace('Lab ', '', $sw['lab']);
        $lab_key = trim($lab_key);
        
        if (!isset($all_software[$lab_key])) {
            $all_software[$lab_key] = [];
        }
        $all_software[$lab_key][] = $sw;
    }
} catch (Exception $e) {
    $all_software = [];
}

// Get student info for nav
$stmt = $pdo->prepare("SELECT first_name, last_name FROM students WHERE student_id = ?");
$stmt->execute([$student_id]);
$student = $stmt->fetch();

$labs = ['524', '526', '530', '542', '544'];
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
        .page-wrapper { padding: 1.5rem 2rem; max-width: 1200px; margin: 0 auto; }
        .page-header { margin-bottom: 2rem; display: flex; justify-content: space-between; align-items: flex-end; }
        .page-title { font-size: 28px; font-weight: 700; color: #1a3a6b; margin-bottom: .25rem; }
        .page-desc { font-size: 14px; color: #64748b; }

        /* Search Bar */
        .search-container { position: relative; width: 100%; max-width: 400px; }
        .search-input { 
            width: 100%; 
            padding: 12px 16px 12px 42px; 
            border: 1px solid #e2e8f0; 
            border-radius: 12px; 
            font-size: 14px; 
            background: #fff;
            transition: all 0.2s;
            box-shadow: 0 2px 4px rgba(0,0,0,0.02);
        }
        .search-input:focus { outline: none; border-color: #2e7fc1; box-shadow: 0 0 0 4px rgba(46,127,193,0.1); }
        .search-icon { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 18px; }

        /* Labs Grid */
        .labs-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 1.5rem; }
        .lab-card { 
            background: #fff; 
            border: 1px solid #e2e8f0; 
            border-radius: 16px; 
            overflow: hidden; 
            display: flex; 
            flex-direction: column;
            transition: all 0.3s ease;
        }
        .lab-card:hover { transform: translateY(-4px); box-shadow: 0 12px 20px -8px rgba(0,0,0,0.1); }
        
        .lab-header { 
            padding: 1.25rem; 
            background: #f8fafc; 
            border-bottom: 1px solid #e2e8f0; 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
        }
        .lab-name { font-size: 16px; font-weight: 700; color: #1e293b; display: flex; align-items: center; gap: 8px; }
        .lab-name::before { content: '💻'; font-size: 14px; }
        
        .btn-reserve-sm { 
            padding: 6px 12px; 
            background: #2e7fc1; 
            color: #fff; 
            border-radius: 8px; 
            font-size: 12px; 
            font-weight: 600; 
            text-decoration: none;
            transition: background 0.2s;
        }
        .btn-reserve-sm:hover { background: #1a6aaa; color: #fff; }

        .software-list { padding: 1rem; flex: 1; display: flex; flex-direction: column; gap: 8px; max-height: 300px; overflow-y: auto; }
        .software-item { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            padding: 10px 12px; 
            background: #f1f5f9; 
            border-radius: 10px;
            transition: background 0.2s;
        }
        .software-item:hover { background: #e2e8f0; }
        .sw-info { display: flex; flex-direction: column; }
        .sw-name { font-size: 13px; font-weight: 600; color: #334155; }
        .sw-version { font-size: 11px; color: #64748b; }
        .sw-tag { font-size: 10px; font-weight: 700; background: #fff; padding: 2px 6px; border-radius: 4px; color: #2e7fc1; border: 1px solid #cbd5e1; }

        .no-results { grid-column: 1/-1; text-align: center; padding: 4rem 2rem; background: #fff; border-radius: 16px; border: 1px dashed #cbd5e1; }
        .no-results-icon { font-size: 48px; margin-bottom: 1rem; display: block; }
        .no-results-text { font-size: 16px; color: #64748b; font-weight: 500; }

        @media (max-width: 768px) {
            .page-header { flex-direction: column; align-items: flex-start; gap: 1.5rem; }
            .search-container { max-width: 100%; }
            .labs-grid { grid-template-columns: 1fr; }
        }
    </style>
    <title>Software Inventory — UC Sit-In Monitor</title>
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
        <div>
            <h1 class="page-title">Software Directory</h1>
            <p class="page-desc">Find which laboratory has the tools you need for your project.</p>
        </div>
        <div class="search-container">
            <span class="search-icon">🔍</span>
            <input type="text" id="softwareSearch" class="search-input" placeholder="Search for software (e.g. Python, Java)...">
        </div>
    </div>

    <div class="labs-grid" id="labsGrid">
        <?php if (empty($all_software)): ?>
            <div class="no-results">
                <span class="no-results-icon">📂</span>
                <div class="no-results-text">No software data available yet. Please check back later.</div>
            </div>
        <?php else: ?>
            <?php foreach ($labs as $lab): ?>
                <div class="lab-card" data-lab="<?= $lab ?>">
                    <div class="lab-header">
                        <div class="lab-name">Laboratory <?= htmlspecialchars($lab) ?></div>
                        <a href="reservation.php?lab=<?= urlencode($lab) ?>" class="btn-reserve-sm">Reserve PC</a>
                    </div>
                    <div class="software-list">
                        <?php if (isset($all_software[$lab])): ?>
                            <?php foreach ($all_software[$lab] as $sw): ?>
                                <div class="software-item" data-name="<?= strtolower($sw['software_name']) ?>">
                                    <div class="sw-info">
                                        <div class="sw-name"><?= htmlspecialchars($sw['software_name']) ?></div>
                                        <div class="sw-version"><?= $sw['version'] ? 'Version: ' . htmlspecialchars($sw['version']) : 'Stable Build' ?></div>
                                    </div>
                                    <div class="sw-tag">Installed</div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div style="text-align: center; padding: 2rem; color: #94a3b8; font-size: 13px;">
                                No software records found for this lab.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div id="noResultsFound" class="no-results" style="display: none;">
        <span class="no-results-icon">🔎</span>
        <div class="no-results-text">No software matching your search was found.</div>
    </div>
</div>

<script>
const searchInput = document.getElementById('softwareSearch');
const labCards = document.querySelectorAll('.lab-card');
const noResultsFound = document.getElementById('noResultsFound');
const labsGrid = document.getElementById('labsGrid');

searchInput.addEventListener('input', function() {
    const query = this.value.toLowerCase().trim();
    let totalVisibleItems = 0;
    let visibleLabs = 0;

    labCards.forEach(card => {
        const softwareItems = card.querySelectorAll('.software-item');
        let labHasMatch = false;

        softwareItems.forEach(item => {
            const name = item.getAttribute('data-name');
            if (name.includes(query)) {
                item.style.display = 'flex';
                labHasMatch = true;
                totalVisibleItems++;
            } else {
                item.style.display = 'none';
            }
        });

        if (labHasMatch || query === '') {
            card.style.display = 'flex';
            visibleLabs++;
        } else {
            card.style.display = 'none';
        }
    });

    if (visibleLabs === 0 && query !== '') {
        noResultsFound.style.display = 'block';
    } else {
        noResultsFound.style.display = 'none';
    }
});

// Load notification count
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
        });
}
document.addEventListener('DOMContentLoaded', loadNotificationCount);
</script>

<script src="static/js/bootstrap.bundle.min.js"></script>
</body>
</html>
