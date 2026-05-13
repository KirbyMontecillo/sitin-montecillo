<?php
session_start();
if (!isset($_SESSION['student_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}
require_once '../db/db.php';
$current_page = basename($_SERVER['PHP_SELF']);

$tab = isset($_GET['tab']) ? $_GET['tab'] : 'requests';
$lab_filter = isset($_GET['lab']) ? $_GET['lab'] : '';
$selected_lab = isset($_GET['selected_lab']) ? $_GET['selected_lab'] : '';

// Get labs for filter
$labs = ['524', '526', '530', '542', '544'];

// Set default selected_lab to first lab if on computers tab
if ($tab === 'computers' && !$selected_lab) {
    $selected_lab = $labs[0];
}

$reservations = [];
$computers = [];

if ($tab === 'requests') {
    // Get pending reservation requests
    $query = "
        SELECT 
            r.id,
            r.student_id,
            s.first_name,
            s.last_name,
            r.lab,
            r.computer_number,
            r.programming_language,
            r.purpose,
            r.reservation_date,
            r.reservation_time,
            r.status,
            r.created_at
        FROM reservations r
        LEFT JOIN students s ON r.student_id = s.student_id
        WHERE r.status = 'pending'
    ";

    if ($lab_filter) {
        $query .= " AND r.lab = ?";
        $stmt = $pdo->prepare($query . " ORDER BY r.created_at ASC");
        $stmt->execute([$lab_filter]);
    } else {
        $stmt = $pdo->prepare($query . " ORDER BY r.created_at ASC");
        $stmt->execute();
    }
    $reservations = $stmt->fetchAll();
} elseif ($tab === 'logs') {
    // Get completed/denied reservations (logs)
    $query = "
        SELECT 
            r.id,
            r.student_id,
            s.first_name,
            s.last_name,
            r.lab,
            r.computer_number,
            r.programming_language,
            r.purpose,
            r.reservation_date,
            r.reservation_time,
            r.status,
            r.admin_notes,
            r.updated_at
        FROM reservations r
        LEFT JOIN students s ON r.student_id = s.student_id
        WHERE r.status IN ('accepted', 'denied', 'completed', 'cancelled')
    ";

    if ($lab_filter) {
        $query .= " AND r.lab = ?";
        $stmt = $pdo->prepare($query . " ORDER BY r.updated_at DESC");
        $stmt->execute([$lab_filter]);
    } else {
        $stmt = $pdo->prepare($query . " ORDER BY r.updated_at DESC");
        $stmt->execute();
    }
    $reservations = $stmt->fetchAll();
} elseif ($tab === 'computers') {
    // Get computers for selected lab
    $stmt = $pdo->prepare("
        SELECT c.id, c.lab, c.computer_number, c.status
        FROM computers c
        WHERE c.lab = ?
        ORDER BY c.computer_number ASC
    ");
    $stmt->execute([$selected_lab]);
    $computers = $stmt->fetchAll();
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
        .page-header { margin-bottom: 1.75rem; }
        .page-title { font-size: 28px; font-weight: 600; color: #1a3a6b; margin-bottom: .5rem; }
        .page-desc { font-size: 13px; color: #8aa0b8; }

        /* Tabs */
        .tab-navigation { display: flex; gap: 0; border-bottom: 2px solid #dce8f5; margin-bottom: 2rem; }
        .tab-link { padding: 12px 24px; font-size: 13px; font-weight: 600; color: #8aa0b8; border: none; background: none; cursor: pointer; position: relative; }
        .tab-link:hover { color: #2e7fc1; }
        .tab-link.active { color: #2e7fc1; }
        .tab-link.active::after { content: ''; position: absolute; bottom: -2px; left: 0; right: 0; height: 2px; background: #2e7fc1; }

        /* Filter & Controls */
        .controls-bar { display: flex; gap: 1rem; margin-bottom: 1.5rem; }
        .filter-group { display: flex; align-items: center; gap: 8px; }
        .filter-label { font-size: 12px; font-weight: 600; color: #5a7090; }
        .filter-select { border: 1px solid #d0e2f0; border-radius: 6px; padding: 8px 12px; font-size: 13px; color: #1a3a6b; outline: none; }
        .filter-select:focus { border-color: #2e7fc1; box-shadow: 0 0 0 3px rgba(46,127,193,.1); }

        /* Table */
        .table-wrapper { background: #fff; border: 1px solid #dce8f5; border-radius: 8px; overflow: hidden; }
        .table-container { overflow-x: auto; }
        .records-table { width: 100%; border-collapse: collapse; font-size: 13px; }
        .records-table thead { background: #f7f9fc; border-bottom: 1px solid #dce8f5; }
        .records-table th { padding: 12px; text-align: left; font-weight: 600; color: #5a7090; font-size: 11px; text-transform: uppercase; letter-spacing: .05em; }
        .records-table td { padding: 12px; border-bottom: 1px solid #f0f6fc; color: #1a3a6b; }
        .records-table tbody tr:hover { background: #f7f9fc; }

        .row-student-id { font-weight: 600; color: #2e7fc1; }
        .row-lab { background: #eaf4fb; color: #2e7fc1; padding: 3px 8px; border-radius: 4px; display: inline-block; font-size: 11px; font-weight: 600; }
        .status-badge { padding: 3px 8px; border-radius: 4px; display: inline-block; font-size: 11px; font-weight: 600; }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-accepted { background: #d4edda; color: #155724; }
        .status-denied { background: #f8d7da; color: #721c24; }
        .status-completed { background: #d1ecf1; color: #0c5460; }
        .status-cancelled { background: #e2e3e5; color: #383d41; }

        .table-actions { display: flex; gap: 6px; }
        .btn-action { padding: 6px 12px; border: none; border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer; }
        .btn-accept { background: #28a745; color: #fff; }
        .btn-accept:hover { background: #218838; }
        .btn-deny { background: #dc3545; color: #fff; }
        .btn-deny:hover { background: #c82333; }
        .btn-view { background: #2e7fc1; color: #fff; }
        .btn-view:hover { background: #1a6aaa; }

        .records-empty { padding: 2rem; text-align: center; color: #bbb; }
        .pagination-wrapper { display: flex; justify-content: space-between; align-items: center; padding: 1rem 1.5rem; border-top: 1px solid #f0f6fc; background: #f7f9fc; font-size: 12px; color: #8aa0b8; }

        /* Modal */
        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.45); z-index: 1000; align-items: center; justify-content: center; }
        .modal-overlay.active { display: flex; }
        .modal-box { background: #fff; border-radius: 8px; padding: 2rem; width: 100%; max-width: 500px; position: relative; max-height: 90vh; overflow-y: auto; }
        .modal-close { position: absolute; top: 1rem; right: 1rem; background: none; border: 1px solid #d0e2f0; border-radius: 6px; width: 28px; height: 28px; cursor: pointer; font-size: 16px; color: #5a7090; }
        .modal-close:hover { background: #f7f9fc; }
        .modal-title { font-size: 18px; font-weight: 600; color: #1a3a6b; margin-bottom: 1rem; }
        .modal-section { margin-bottom: 1.5rem; }
        .modal-label { font-size: 11px; font-weight: 600; color: #8aa0b8; text-transform: uppercase; margin-bottom: 4px; }
        .modal-value { font-size: 13px; color: #1a3a6b; }
        .modal-textarea { width: 100%; border: 1px solid #d0e2f0; border-radius: 6px; padding: 8px 12px; font-size: 13px; color: #1a3a6b; font-family: inherit; min-height: 80px; margin-top: 4px; }
        .modal-textarea:focus { outline: none; border-color: #2e7fc1; box-shadow: 0 0 0 3px rgba(46,127,193,.1); }
        .modal-actions { display: flex; gap: 8px; padding-top: 1rem; border-top: 1px solid #dce8f5; }
        .btn-modal { padding: 10px 16px; border: none; border-radius: 6px; font-size: 13px; font-weight: 600; cursor: pointer; }
        .btn-modal-confirm { background: #28a745; color: #fff; flex: 1; }
        .btn-modal-confirm:hover { background: #218838; }
        .btn-modal-deny { background: #dc3545; color: #fff; flex: 1; }
        .btn-modal-deny:hover { background: #c82333; }
        .btn-modal-close { background: #f7f9fc; color: #5a7090; border: 1px solid #d0e2f0; flex: 1; }
        .btn-modal-close:hover { background: #f0f6fc; }

        /* Alert */
        .alert { padding: 12px 16px; border-radius: 6px; margin-bottom: 1.5rem; font-size: 13px; }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }

        /* Computers View */
        .computers-layout { display: grid; grid-template-columns: 250px 1fr; gap: 2rem; }
        .computer-sidebar { background: #fff; border: 1px solid #dce8f5; border-radius: 8px; padding: 1.5rem; height: fit-content; }
        .sidebar-title { font-size: 14px; font-weight: 600; color: #1a3a6b; margin-bottom: 1.25rem; }
        .lab-list { display: flex; flex-direction: column; gap: 8px; }
        .lab-item { padding: 10px 12px; border: 1px solid #dce8f5; border-radius: 6px; text-align: center; cursor: pointer; font-size: 13px; font-weight: 500; color: #1a3a6b; transition: all 0.2s; }
        .lab-item:hover { background: #f7f9fc; border-color: #2e7fc1; }
        .lab-item.active { background: #2e7fc1; color: #fff; border-color: #2e7fc1; }
        
        .computers-section { }
        .section-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; }
        .section-title { font-size: 18px; font-weight: 600; color: #1a3a6b; }
        .legend { display: flex; gap: 1.5rem; }
        .legend-item { display: flex; align-items: center; gap: 8px; font-size: 12px; color: #8aa0b8; }
        .legend-badge { width: 16px; height: 16px; border-radius: 4px; }
        .legend-badge.available { background: #28a745; }
        .legend-badge.reserved { background: #ffc107; }

        .computers-grid { 
            display: grid; 
            grid-template-columns: repeat(10, 1fr); 
            gap: 10px; 
        }
        .computer-card { 
            background: #fff; 
            border: 1px solid #e2e8f0; 
            border-radius: 8px; 
            padding: 12px 8px; 
            text-align: center;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: pointer;
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 80px;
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
        
        .computer-card.reserved, .computer-card.in-use { 
            background: #fffbeb; 
            border-color: #fef3c7; 
        }
        .computer-card.reserved .computer-status-dot, .computer-card.in-use .computer-status-dot { background: #f59e0b; }

        .computer-card.maintenance { 
            background: #fef2f2; 
            border-color: #fee2e2; 
            opacity: 0.7;
        }
        .computer-card.maintenance .computer-status-dot { background: #ef4444; }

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

        @media (max-width: 1200px) { .computers-grid { grid-template-columns: repeat(8, 1fr); } }
        @media (max-width: 992px) { .computers-grid { grid-template-columns: repeat(6, 1fr); } }
        @media (max-width: 768px) { 
            .computers-grid { grid-template-columns: repeat(5, 1fr); }
            .page-wrapper { padding: 1rem; }
        }
        @media (max-width: 480px) { .computers-grid { grid-template-columns: repeat(3, 1fr); } }
    </style>
    <title>Reservation Management — UC Sit-In Monitor</title>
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

<?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success" style="margin: 1rem 2rem 0 2rem;"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
<?php endif; ?>
<?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-error" style="margin: 1rem 2rem 0 2rem;"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
<?php endif; ?>

<div class="page-wrapper">
    <div class="page-header">
        <h1 class="page-title">Reservation Management</h1>
        <p class="page-desc">Manage student computer reservations</p>
    </div>

    <!-- Tabs -->
    <div class="tab-navigation">
        <button class="tab-link <?php echo $tab === 'requests' ? 'active' : ''; ?>" onclick="switchTab('requests')">
            Reservation Requests
        </button>
        <button class="tab-link <?php echo $tab === 'logs' ? 'active' : ''; ?>" onclick="switchTab('logs')">
            Logs
        </button>
        <button class="tab-link <?php echo $tab === 'computers' ? 'active' : ''; ?>" onclick="switchTab('computers')">
            Computers
        </button>
    </div>

    <!-- Controls -->
    <div class="controls-bar">
        <div class="filter-group">
            <label class="filter-label">Filter by Lab:</label>
            <select class="filter-select" onchange="filterByLab(this.value)">
                <option value="">All Labs</option>
                <?php foreach ($labs as $lab): ?>
                    <option value="<?= $lab ?>" <?php echo $lab_filter === $lab ? 'selected' : ''; ?>>
                        <?= htmlspecialchars($lab) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <!-- Requests/Logs Table -->
    <?php if ($tab !== 'computers'): ?>
    <div class="table-wrapper">
        <?php if (empty($reservations)): ?>
            <div class="records-empty">
                <?php echo $tab === 'requests' ? 'No pending reservation requests.' : 'No reservation logs.'; ?>
            </div>
        <?php else: ?>
            <div class="table-container">
                <table class="records-table">
                    <thead>
                        <tr>
                            <th>Student ID</th>
                            <th>Name</th>
                            <th>Laboratory</th>
                            <th>Computer #</th>
                            <th>Date & Time</th>
                            <?php if ($tab === 'requests'): ?>
                                <th>Language</th>
                                <th>Actions</th>
                            <?php else: ?>
                                <th>Status</th>
                                <th>Actions</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reservations as $res): ?>
                            <tr>
                                <td class="row-student-id"><?= htmlspecialchars($res['student_id']) ?></td>
                                <td><?= htmlspecialchars($res['first_name'] . ' ' . $res['last_name']) ?></td>
                                <td><span class="row-lab"><?= htmlspecialchars($res['lab']) ?></span></td>
                                <td><?= htmlspecialchars($res['computer_number']) ?></td>
                                <td><?= date('M d, Y H:i', strtotime($res['reservation_date'] . ' ' . $res['reservation_time'])) ?></td>
                                <?php if ($tab === 'requests'): ?>
                                    <td><?= htmlspecialchars($res['programming_language'] ?? '-') ?></td>
                                    <td class="table-actions">
                                        <button class="btn-action btn-accept" onclick="viewReservation(<?= $res['id'] ?>, 'accept')">Accept</button>
                                        <button class="btn-action btn-deny" onclick="viewReservation(<?= $res['id'] ?>, 'deny')">Deny</button>
                                        <button class="btn-action btn-view" onclick="viewReservation(<?= $res['id'] ?>, 'view')">View</button>
                                    </td>
                                <?php else: ?>
                                    <td><span class="status-badge status-<?= str_replace('_', '-', $res['status']) ?>"><?= ucfirst($res['status']) ?></span></td>
                                    <td class="table-actions">
                                        <button class="btn-action btn-view" onclick="viewReservation(<?= $res['id'] ?>, 'view')">View</button>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="pagination-wrapper">
                <span>Showing <?= count($reservations) ?> of <?= count($reservations) ?> entries</span>
            </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- Computers Section -->
    <?php if ($tab === 'computers'): ?>
    <div class="computers-layout">
        <!-- Sidebar: Lab Selection -->
        <div class="computer-sidebar">
            <div class="sidebar-title">Select Laboratory</div>
            <div class="lab-list">
                <?php foreach ($labs as $lab): ?>
                    <div class="lab-item <?php echo $selected_lab === $lab ? 'active' : ''; ?>" 
                         onclick="selectComputerLab('<?= $lab ?>')">
                        Lab <?= htmlspecialchars($lab) ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Main Content: Computers -->
        <div class="computers-section">
            <div class="section-header">
                <div class="section-title">Laboratory <?= htmlspecialchars($selected_lab) ?> Computers</div>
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

            <div class="computers-grid" id="computersGrid">
                <?php 
                // Create a map of existing computers for easy access
                $computerMap = [];
                foreach ($computers as $c) {
                    $computerMap[$c['computer_number']] = $c;
                }

                for ($i = 1; $i <= 50; $i++): 
                    $comp = isset($computerMap[$i]) ? $computerMap[$i] : null;
                    $status = $comp ? $comp['status'] : 'available';
                    $displayStatus = $status === 'in-use' ? 'In-Use' : ucfirst($status);
                ?>
                    <div class="computer-card <?= $status ?>" onclick="manageComputer(<?= $comp ? $comp['id'] : 'null' ?>, <?= $i ?>)">
                        <div class="computer-status-dot"></div>
                        <div class="computer-number">PC-<?= str_pad($i, 2, '0', STR_PAD_LEFT) ?></div>
                        <div class="computer-status-text"><?= $displayStatus ?></div>
                    </div>
                <?php endfor; ?>
            </div>

            <!-- Summary Stats -->
            <div style="margin-top: 2rem; padding: 1.5rem; background: #fff; border: 1px solid #dce8f5; border-radius: 12px; box-shadow: 0 2px 4px rgba(0,0,0,0.02);">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 1.5rem;">
                    <div>
                        <div style="font-size: 12px; font-weight: 600; color: #64748b; margin-bottom: 4px; text-transform: uppercase; letter-spacing: 0.05em;">Total Units</div>
                        <div style="font-size: 28px; font-weight: 800; color: #1e293b;">50</div>
                    </div>
                    <div>
                        <div style="font-size: 12px; font-weight: 600; color: #64748b; margin-bottom: 4px; text-transform: uppercase; letter-spacing: 0.05em;">Available</div>
                        <div style="font-size: 28px; font-weight: 800; color: #22c55e;">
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
                        <div style="font-size: 12px; font-weight: 600; color: #64748b; margin-bottom: 4px; text-transform: uppercase; letter-spacing: 0.05em;">Reserved/In-Use</div>
                        <div style="font-size: 28px; font-weight: 800; color: #f59e0b;">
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
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Reservation Modal -->
<div class="modal-overlay" id="reservationModal">
    <div class="modal-box">
        <button class="modal-close" onclick="closeModal()">×</button>
        <h2 class="modal-title" id="modalTitle">Reservation Details</h2>
        
        <div id="modalContent">
            <!-- Loaded via JavaScript -->
        </div>
    </div>
</div>

<script>
const reservationsData = <?= json_encode($reservations) ?>;

function switchTab(newTab) {
    const lab = '<?= $lab_filter ?>';
    if (newTab === 'computers') {
        window.location.href = `?tab=${newTab}`;
    } else {
        window.location.href = `?tab=${newTab}${lab ? '&lab=' + encodeURIComponent(lab) : ''}`;
    }
}

function filterByLab(lab) {
    const tab = '<?= $tab ?>';
    window.location.href = `?tab=${tab}${lab ? '&lab=' + encodeURIComponent(lab) : ''}`;
}

function selectComputerLab(lab) {
    window.location.href = `?tab=computers&selected_lab=${encodeURIComponent(lab)}`;
}

function viewReservation(id, action) {
    const res = reservationsData.find(r => r.id == id);
    if (!res) return;

    const modal = document.getElementById('reservationModal');
    const content = document.getElementById('modalContent');
    const title = document.getElementById('modalTitle');

    let html = `
        <div class="modal-section">
            <div class="modal-label">Student ID</div>
            <div class="modal-value">${res.student_id}</div>
        </div>
        <div class="modal-section">
            <div class="modal-label">Name</div>
            <div class="modal-value">${res.first_name} ${res.last_name}</div>
        </div>
        <div class="modal-section">
            <div class="modal-label">Laboratory</div>
            <div class="modal-value">${res.lab}</div>
        </div>
        <div class="modal-section">
            <div class="modal-label">Computer Number</div>
            <div class="modal-value">${res.computer_number}</div>
        </div>
        <div class="modal-section">
            <div class="modal-label">Reserved Date & Time</div>
            <div class="modal-value">${formatDate(res.reservation_date + ' ' + res.reservation_time)}</div>
        </div>
        <div class="modal-section">
            <div class="modal-label">Programming Language</div>
            <div class="modal-value">${res.programming_language || '-'}</div>
        </div>
        <div class="modal-section">
            <div class="modal-label">Purpose</div>
            <div class="modal-value">${res.purpose || '-'}</div>
        </div>
    `;

    if (action === 'accept') {
        title.textContent = 'Accept Reservation';
        html += `
            <div class="modal-section">
                <label class="modal-label">Admin Notes (Optional)</label>
                <textarea class="modal-textarea" id="adminNotes" placeholder="Add any notes..."></textarea>
            </div>
            <div class="modal-actions">
                <button class="btn-modal btn-modal-confirm" onclick="submitDecision(${id}, 'accepted')">Accept Reservation</button>
                <button class="btn-modal btn-modal-close" onclick="closeModal()">Cancel</button>
            </div>
        `;
    } else if (action === 'deny') {
        title.textContent = 'Deny Reservation';
        html += `
            <div class="modal-section">
                <label class="modal-label">Reason for Denial</label>
                <textarea class="modal-textarea" id="adminNotes" placeholder="Explain why..."></textarea>
            </div>
            <div class="modal-actions">
                <button class="btn-modal btn-modal-deny" onclick="submitDecision(${id}, 'denied')">Deny Reservation</button>
                <button class="btn-modal btn-modal-close" onclick="closeModal()">Cancel</button>
            </div>
        `;
    } else {
        title.textContent = 'Reservation Details';
        if (res.admin_notes) {
            html += `
                <div class="modal-section">
                    <div class="modal-label">Admin Notes</div>
                    <div class="modal-value">${res.admin_notes}</div>
                </div>
            `;
        }
        html += `
            <div class="modal-section">
                <div class="modal-label">Status</div>
                <div class="modal-value"><span class="status-badge status-${res.status.replace('_', '-')}">${capitalizeFirst(res.status)}</span></div>
            </div>
            <div class="modal-actions">
                <button class="btn-modal btn-modal-close" onclick="closeModal()">Close</button>
            </div>
        `;
    }

    content.innerHTML = html;
    modal.classList.add('active');
}

function submitDecision(id, decision) {
    const adminNotes = document.getElementById('adminNotes')?.value || '';
    
    const formData = new FormData();
    formData.append('reservation_id', id);
    formData.append('decision', decision);
    formData.append('admin_notes', adminNotes);

    fetch('../process/process_reservation_decision.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(data => {
        location.reload();
    })
    .catch(error => {
        alert('Error: ' + error);
    });
}

function closeModal() {
    document.getElementById('reservationModal').classList.remove('active');
}

function formatDate(dateTime) {
    const d = new Date(dateTime);
    return d.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' }) + ' ' + 
           d.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
}

function capitalizeFirst(str) {
    if (!str) return '';
    return str.charAt(0).toUpperCase() + str.slice(1);
}

function manageComputer(id, number) {
    if (!id) {
        alert(`PC-${number.toString().padStart(2, '0')} is available. No active reservation or usage found.`);
        return;
    }
    // Logic for managing an existing computer can be added here
    console.log('Managing computer:', id, number);
}

document.getElementById('reservationModal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});

// Search functionality
const searchModal = document.getElementById('searchModal');
if (document.getElementById('openSearch')) {
    document.getElementById('openSearch').addEventListener('click', e => {
        e.preventDefault();
        searchModal.classList.add('active');
        document.getElementById('searchInput').focus();
    });
}

document.getElementById('closeSearch')?.addEventListener('click', () => {
    searchModal.classList.remove('active');
    document.getElementById('searchError').style.display = 'none';
    document.getElementById('searchInput').value = '';
});

document.getElementById('doSearch')?.addEventListener('click', () => {
    const id = document.getElementById('searchInput').value.trim();
    if (!id) return;

    fetch(`../process/process_search.php?student_id=${encodeURIComponent(id)}`)
        .then(r => r.json())
        .then(data => {
            if (data.error) {
                document.getElementById('searchError').style.display = 'block';
                document.getElementById('searchError').textContent = data.error;
            } else {
                document.getElementById('searchError').style.display = 'none';
                searchModal.classList.remove('active');
                window.location.href = '../admin/dashboard.php?search_student=' + encodeURIComponent(id);
            }
        });
});

document.getElementById('searchInput')?.addEventListener('keydown', e => {
    if (e.key === 'Enter') document.getElementById('doSearch').click();
});
</script>

<!-- Search Modal -->
<div class="modal-overlay" id="searchModal">
    <div class="modal-box">
        <button class="modal-close" id="closeSearch">✕</button>
        <h3>Search Student</h3>
        <div class="search-row">
            <input type="text" class="search-input" id="searchInput" placeholder="Enter student ID...">
            <button class="btn-search" id="doSearch">Search</button>
        </div>
        <div class="search-error" id="searchError">Student not found.</div>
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
