<?php
session_start();
if (!isset($_SESSION['student_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit();
}
require_once 'db/db.php';

$current_page = basename($_SERVER['PHP_SELF']);
$student_id = $_SESSION['student_id'];

// Check if reservation feature is enabled
$reservation_enabled = 'on';
try {
    $stmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = 'reservation_enabled'");
    $stmt->execute();
    $result = $stmt->fetch();
    if ($result) {
        $reservation_enabled = $result['setting_value'];
    }
} catch (Exception $e) {
    // Table might not exist, default to on
    $reservation_enabled = 'on';
}

// Get list of labs
$labs = ['524', '526', '530', '542', '544'];

// Check if student has an active sit-in session
$current_lab = null;
$active_sitin = null;
$stmt = $pdo->prepare("SELECT id, lab FROM sitin WHERE student_id = ? AND status = 'active' ORDER BY login_time DESC LIMIT 1");
$stmt->execute([$student_id]);
$active_sitin = $stmt->fetch();
if ($active_sitin) {
    $current_lab = $active_sitin['lab'];
}

$selected_lab = isset($_GET['lab']) ? $_GET['lab'] : ($current_lab ?? '');
$computers = [];
$lab_software = [];

if ($selected_lab) {
    // Get available computers for the selected lab
    $stmt = $pdo->prepare("
        SELECT c.id, c.lab, c.computer_number, c.status
        FROM computers c
        WHERE c.lab = ? AND c.status IN ('available', 'reserved')
        ORDER BY c.computer_number ASC
    ");
    $stmt->execute([$selected_lab]);
    $computers = $stmt->fetchAll();

    // Get student's reservation status
    $stmt = $pdo->prepare("
        SELECT r.id, r.computer_id, r.computer_number, r.status, r.reservation_date, r.reservation_time
        FROM reservations r
        WHERE r.student_id = ? AND r.lab = ? AND r.status IN ('pending', 'accepted')
        ORDER BY r.created_at DESC
        LIMIT 1
    ");
    $stmt->execute([$student_id, $selected_lab]);
    $existing_reservation = $stmt->fetch();

    // Get available software for the selected lab
    try {
        $stmt = $pdo->prepare("
            SELECT software_name, version
            FROM lab_software
            WHERE lab = ? OR lab = ?
            ORDER BY software_name ASC
        ");
        $stmt->execute([$selected_lab, "Lab " . $selected_lab]);
        $lab_software = $stmt->fetchAll();
    } catch (Exception $e) {
        // Table might not exist yet
        $lab_software = [];
    }
}

// Get student info
$stmt = $pdo->prepare("SELECT first_name, last_name, course FROM students WHERE student_id = ?");
$stmt->execute([$student_id]);
$student = $stmt->fetch();

// --- SMART RECOMMENDATION LOGIC ---
$recommended_lab = null;
try {
    $stmt = $pdo->query("
        SELECT lab, 
               (SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) / COUNT(*)) * 100 as avail_percent
        FROM computers GROUP BY lab
    ");
    $avail = $stmt->fetchAll(PDO::FETCH_UNIQUE|PDO::FETCH_ASSOC);

    $best_score = -1;
    foreach ($labs as $lab_name) {
        $score = isset($avail[$lab_name]) ? (float)$avail[$lab_name]['avail_percent'] : 0;
        $studentCourse = $student['course'] ?? '';

        if ($studentCourse === 'BSIT' && in_array($lab_name, ['524', '542'])) $score += 30;
        if ($studentCourse === 'BSCS' && in_array($lab_name, ['526', '530'])) $score += 30;

        if ($score > $best_score) {
            $best_score = $score;
            $recommended_lab = $lab_name;
        }
    }
} catch (Exception $e) {}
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

        /* Layout */
        .reservation-container { display: grid; grid-template-columns: 250px 1fr; gap: 2rem; }
        
        /* Sidebar */
        .sidebar { background: #fff; border: 1px solid #dce8f5; border-radius: 8px; padding: 1.5rem; height: fit-content; }
        .sidebar-title { font-size: 14px; font-weight: 600; color: #1a3a6b; margin-bottom: 1.25rem; }
        .lab-list { display: flex; flex-direction: column; gap: 8px; }
        .lab-item { padding: 10px 12px; border: 1px solid #dce8f5; border-radius: 6px; text-align: center; cursor: pointer; font-size: 13px; font-weight: 500; color: #1a3a6b; transition: all 0.2s; }
        .lab-item:hover { background: #f7f9fc; border-color: #2e7fc1; }
        .lab-item.active { background: #2e7fc1; color: #fff; border-color: #2e7fc1; }

        /* Computers Grid */
        .computers-section { }
        .section-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; }
        .section-title { font-size: 18px; font-weight: 600; color: #1a3a6b; }
        .legend { display: flex; gap: 1.5rem; }
        .legend-item { display: flex; align-items: center; gap: 8px; font-size: 12px; color: #8aa0b8; }
        .legend-badge { width: 16px; height: 16px; border-radius: 4px; }
        .legend-badge.available { background: #28a745; }
        .legend-badge.reserved { background: #ffc107; }

        /* Computers Grid Layout */
        .computers-grid { 
            display: grid; 
            grid-template-columns: repeat(10, 1fr); 
            gap: 10px; 
            margin-bottom: 2rem; 
        }
        .computer-card { 
            background: #fff; 
            border: 1px solid #e2e8f0; 
            border-radius: 8px; 
            padding: 12px 8px; 
            text-align: center; 
            cursor: pointer;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 85px;
        }
        .computer-card:hover { 
            transform: translateY(-2px); 
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            border-color: #cbd5e1;
        }
        .computer-card.available { 
            background: #f0fdf4; 
            border-color: #bbf7d0; 
        }
        .computer-card.available .computer-status-dot { background: #22c55e; }
        .computer-card.available:hover { border-color: #4ade80; background: #dcfce7; }
        
        .computer-card.reserved, .computer-card.in-use { 
            background: #fffbeb; 
            border-color: #fef3c7; 
            cursor: not-allowed;
        }
        .computer-card.reserved .computer-status-dot, .computer-card.in-use .computer-status-dot { background: #f59e0b; }
        .computer-card.reserved:hover, .computer-card.in-use:hover { transform: none; box-shadow: none; border-color: #fef3c7; }

        .computer-card.selected {
            border-color: #2e7fc1 !important;
            border-width: 2px !important;
            background: #eff6ff !important;
            box-shadow: 0 0 0 3px rgba(46,127,193,0.1) !important;
        }

        .computer-number { 
            font-size: 14px; 
            font-weight: 700; 
            color: #334155; 
            margin-bottom: 6px; 
        }
        .computer-status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            margin-bottom: 4px;
        }
        .computer-status-text { 
            font-size: 10px; 
            font-weight: 600; 
            text-transform: uppercase;
            color: #64748b;
            letter-spacing: 0.02em;
        }

        .legend-badge.available { background: #22c55e; }
        .legend-badge.reserved { background: #f59e0b; }

        .selected-badge { 
            position: absolute; 
            top: 4px; 
            right: 4px; 
            width: 16px; 
            height: 16px; 
            background: #2e7fc1; 
            color: #fff; 
            border-radius: 50%; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            font-size: 10px; 
            font-weight: bold; 
        }

        @media (max-width: 1200px) { .computers-grid { grid-template-columns: repeat(8, 1fr); } }
        @media (max-width: 992px) { .computers-grid { grid-template-columns: repeat(6, 1fr); } }
        @media (max-width: 768px) { .computers-grid { grid-template-columns: repeat(5, 1fr); } }
        @media (max-width: 480px) { .computers-grid { grid-template-columns: repeat(3, 1fr); } }

        /* Reservation Form */
        .reservation-form { background: #fff; border: 1px solid #dce8f5; border-radius: 8px; padding: 1.5rem; margin-bottom: 2rem; }
        .form-title { font-size: 16px; font-weight: 600; color: #1a3a6b; margin-bottom: 1.25rem; }
        .form-group { margin-bottom: 1rem; }
        .form-label { display: block; font-size: 12px; font-weight: 600; color: #5a7090; margin-bottom: .5rem; }
        .form-input { width: 100%; border: 1px solid #d0e2f0; border-radius: 6px; padding: 8px 12px; font-size: 13px; color: #1a3a6b; font-family: inherit; }
        .form-input:focus { outline: none; border-color: #2e7fc1; box-shadow: 0 0 0 3px rgba(46,127,193,.1); }
        .form-textarea { width: 100%; border: 1px solid #d0e2f0; border-radius: 6px; padding: 8px 12px; font-size: 13px; color: #1a3a6b; font-family: inherit; min-height: 80px; }
        .form-textarea:focus { outline: none; border-color: #2e7fc1; box-shadow: 0 0 0 3px rgba(46,127,193,.1); }
        
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
        .btn-reserve { padding: 10px 24px; background: #2e7fc1; color: #fff; border: none; border-radius: 6px; font-size: 13px; font-weight: 600; cursor: pointer; }
        .btn-reserve:hover { background: #1a6aaa; }
        .btn-reserve:disabled { background: #ccc; cursor: not-allowed; }

        /* Alerts */
        .alert { padding: 12px 16px; border-radius: 6px; margin-bottom: 1.5rem; font-size: 13px; }
        .alert-info { background: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb; }
        .alert-warning { background: #fff3cd; color: #856404; border: 1px solid #ffeaa7; }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }

        /* No Selection */
        .no-selection { text-align: center; padding: 2rem; color: #bbb; }

        @media (max-width: 768px) {
            .reservation-container { grid-template-columns: 1fr; }
            .computers-grid { grid-template-columns: repeat(auto-fill, minmax(100px, 1fr)); }
        }
    </style>
    <title>Reservation — UC Sit-In Monitor</title>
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
        <h1 class="page-title">Computer Reservation</h1>
        <p class="page-desc">Reserve a computer in your preferred laboratory</p>
    </div>

    <?php if ($reservation_enabled !== 'on'): ?>
        <div class="alert alert-warning" style="text-align: center; padding: 2rem;">
            <div style="font-size: 32px; margin-bottom: 0.75rem;">🔒</div>
            <h2 style="font-size: 18px; color: #856404; margin-bottom: 0.5rem; font-weight: 600;">Computer Reservation Unavailable</h2>
            <p style="margin: 0; color: #856404;">
                The computer reservation feature is temporarily disabled by the administrator. <br>
                Please try again later or contact your lab instructor for more information.
            </p>
        </div>
    <?php elseif ($active_sitin): ?>
        <div class="alert alert-info">
            ℹ️ You are currently sat in at <strong>Laboratory <?= htmlspecialchars($active_sitin['lab']) ?></strong>. 
            You can reserve a computer for this lab or any other available lab.
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
    <?php endif; ?>
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-warning"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
    <?php endif; ?>

    <?php if ($reservation_enabled === 'on'): ?>
    <div class="reservation-container">
        <!-- Sidebar: Lab Selection -->
        <div class="sidebar">
            <div class="sidebar-title">Select Laboratory</div>
            <?php if ($current_lab): ?>
                <div style="background: #d1ecf1; border: 1px solid #bee5eb; padding: 8px 12px; border-radius: 6px; margin-bottom: 12px; font-size: 12px; color: #0c5460;">
                    <strong>Current Lab:</strong> <?= htmlspecialchars($current_lab) ?>
                </div>
            <?php endif; ?>
            <div class="lab-list">
                <?php foreach ($labs as $lab): ?>
                    <div class="lab-item <?php echo $selected_lab === $lab ? 'active' : ''; ?><?php echo $current_lab === $lab ? ' current' : ''; ?>" 
                         onclick="selectLab('<?= $lab ?>')"
                         style="position: relative;">
                        <?= htmlspecialchars($lab) ?>
                        <?php if ($current_lab === $lab): ?>
                            <span style="font-size: 11px; margin-left: 4px;">●</span>
                        <?php endif; ?>
                        
                        <?php if ($recommended_lab === $lab): ?>
                            <span title="AI Recommended" style="position: absolute; right: 8px; top: 50%; transform: translateY(-50%); font-size: 14px;">✨</span>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Main Content: Computers -->
        <div class="computers-section">
            <?php if ($selected_lab): ?>
                <div class="section-header">
                    <div class="section-title">Laboratory <?= htmlspecialchars($selected_lab) ?></div>
                    <div class="legend">
                        <div class="legend-item">
                            <div class="legend-badge available"></div>
                            Available
                        </div>
                        <div class="legend-item">
                            <div class="legend-badge reserved"></div>
                            Reserved/In-Use
                        </div>
                    </div>
                </div>

                <?php if ($existing_reservation && $existing_reservation['status'] === 'pending'): ?>
                    <div class="alert alert-info">
                        Your reservation request for Computer #<?= $existing_reservation['computer_number'] ?> is pending admin approval.
                    </div>
                <?php elseif ($existing_reservation && $existing_reservation['status'] === 'accepted'): ?>
                    <div class="alert alert-success">
                        Your reservation for Computer #<?= $existing_reservation['computer_number'] ?> is confirmed! 
                        Reserved for <?= date('M d, Y', strtotime($existing_reservation['reservation_date'])) ?> at <?= date('h:i A', strtotime($existing_reservation['reservation_time'])) ?>
                    </div>
                <?php endif; ?>

                <div class="computers-grid" id="computersGrid">
                    <?php 
                    $computerMap = [];
                    foreach ($computers as $c) {
                        $computerMap[$c['computer_number']] = $c;
                    }

                    for ($i = 1; $i <= 50; $i++): 
                        $comp = isset($computerMap[$i]) ? $computerMap[$i] : null;
                        $status = $comp ? $comp['status'] : 'available';
                        $isAvailable = $status === 'available';
                        $displayStatus = $status === 'in-use' ? 'In-Use' : ucfirst($status);
                        $isCurrentlyReservedByStudent = ($existing_reservation && $existing_reservation['computer_number'] == $i);
                    ?>
                        <div class="computer-card <?= $status ?> <?= $isCurrentlyReservedByStudent ? 'selected' : '' ?>" 
                             onclick="<?= $isAvailable ? "selectComputer(".($comp ? $comp['id'] : 'null').", {$i})" : "alert('This computer is not available')" ?>"
                             id="computer-<?= $i ?>">
                            <?php if ($isCurrentlyReservedByStudent): ?>
                                <div class="selected-badge">✓</div>
                            <?php endif; ?>
                            <div class="computer-status-dot"></div>
                            <div class="computer-number">PC-<?= str_pad($i, 2, '0', STR_PAD_LEFT) ?></div>
                            <div class="computer-status-text"><?= $displayStatus ?></div>
                        </div>
                    <?php endfor; ?>
                </div>

                <!-- Summary Stats -->
                <div style="margin-top: 1.5rem; margin-bottom: 2rem; padding: 1.25rem; background: #fff; border: 1px solid #e2e8f0; border-radius: 12px;">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); gap: 1rem; text-align: center;">
                        <div>
                            <div style="font-size: 11px; font-weight: 600; color: #64748b; margin-bottom: 4px; text-transform: uppercase;">Total Units</div>
                            <div style="font-size: 20px; font-weight: 800; color: #1e293b;">50</div>
                        </div>
                        <div>
                            <div style="font-size: 11px; font-weight: 600; color: #64748b; margin-bottom: 4px; text-transform: uppercase;">Available</div>
                            <div style="font-size: 20px; font-weight: 800; color: #22c55e;">
                                <?php 
                                $availableCount = 0;
                                for ($i = 1; $i <= 50; $i++) {
                                    if (!isset($computerMap[$i]) || $computerMap[$i]['status'] === 'available') $availableCount++;
                                }
                                echo $availableCount;
                                ?>
                            </div>
                        </div>
                        <div>
                            <div style="font-size: 11px; font-weight: 600; color: #64748b; margin-bottom: 4px; text-transform: uppercase;">Reserved/In-Use</div>
                            <div style="font-size: 20px; font-weight: 800; color: #f59e0b;">
                                <?php 
                                $reservedCount = 0;
                                for ($i = 1; $i <= 50; $i++) {
                                    if (isset($computerMap[$i]) && ($computerMap[$i]['status'] === 'reserved' || $computerMap[$i]['status'] === 'in-use')) $reservedCount++;
                                }
                                echo $reservedCount;
                                ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Available Software Section -->
                <?php if (!empty($lab_software)): ?>
                    <div style="background: #eaf4fb; border: 1px solid #bee5eb; border-radius: 8px; padding: 1.25rem; margin-bottom: 1.5rem; margin-top: 1.5rem;">
                        <div style="font-size: 14px; font-weight: 600; color: #0c5460; margin-bottom: 0.75rem;">
                            💻 Available Software in Laboratory <?= htmlspecialchars($selected_lab) ?>
                        </div>
                        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 12px;">
                            <?php foreach ($lab_software as $software): ?>
                                <div style="background: #fff; padding: 10px 12px; border-radius: 6px; border: 1px solid #bee5eb;">
                                    <div style="font-size: 13px; font-weight: 600; color: #1a3a6b;">
                                        <?= htmlspecialchars($software['software_name']) ?>
                                    </div>
                                    <?php if ($software['version']): ?>
                                        <div style="font-size: 11px; color: #8aa0b8; margin-top: 2px;">
                                            Version: <?= htmlspecialchars($software['version']) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Reservation Form -->
                <?php if (!empty($computers) && !($existing_reservation && $existing_reservation['status'] === 'accepted')): ?>
                    <div class="reservation-form">
                        <div class="form-title">Reservation Details</div>
                        <form id="reservationForm" method="POST" action="process/process_reservation.php">
                            <input type="hidden" name="lab" value="<?= htmlspecialchars($selected_lab) ?>">
                            <input type="hidden" name="computer_id" id="selectedComputerId" value="">
                            <input type="hidden" name="computer_number" id="selectedComputerNumber" value="">

                            <div class="form-group">
                                <label class="form-label">Selected Computer</label>
                                <input type="text" class="form-input" id="selectedComputerDisplay" disabled placeholder="Click a computer to select">
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">Reservation Date</label>
                                    <input type="date" name="reservation_date" class="form-input" required>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Reservation Time</label>
                                    <input type="time" name="reservation_time" class="form-input" required>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Programming Language</label>
                                <input type="text" name="programming_language" class="form-input" placeholder="e.g., C, Java, Python">
                            </div>

                            <div class="form-group">
                                <label class="form-label">Purpose/Notes</label>
                                <textarea name="purpose" class="form-textarea" placeholder="Why do you need this computer?"></textarea>
                            </div>

                            <button type="submit" class="btn-reserve" id="submitBtn" disabled>Submit Reservation</button>
                        </form>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="no-selection">
                    <p>👈 Select a laboratory from the left to view available computers</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
function selectLab(lab) {
    window.location.href = `?lab=${encodeURIComponent(lab)}`;
}

let selectedComputerId = null;
let selectedComputerNumber = null;

function selectComputer(id, number) {
    // Remove previous selection
    const cards = document.querySelectorAll('.computer-card');
    cards.forEach(card => card.classList.remove('selected'));

    selectedComputerId = id;
    selectedComputerNumber = number;

    document.getElementById('selectedComputerId').value = id;
    document.getElementById('selectedComputerNumber').value = number;
    document.getElementById('selectedComputerDisplay').value = `PC-${number.toString().padStart(2, '0')}`;
    document.getElementById('submitBtn').disabled = false;

    // Visual feedback
    document.getElementById(`computer-${number}`).classList.add('selected');

    // Scroll to form
    const form = document.querySelector('.reservation-form');
    if (form) {
        form.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
}

document.getElementById('reservationForm')?.addEventListener('submit', function(e) {
    if (!selectedComputerId) {
        e.preventDefault();
        alert('Please select a computer');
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

<script src="static/js/bootstrap.bundle.min.js"></script>
</body>
</html>
