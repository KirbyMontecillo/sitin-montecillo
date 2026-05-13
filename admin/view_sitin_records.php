<?php
session_start();
if (!isset($_SESSION['student_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}
require_once '../db/db.php';
$current_page = basename($_SERVER['PHP_SELF']);

// Get date filter
$filter_date = isset($_GET['date']) && !empty($_GET['date']) ? $_GET['date'] : date('Y-m-d');

// Get all sit-in records for the selected date
$stmt = $pdo->prepare("SELECT s.id, s.student_id, st.first_name, st.last_name, s.programming_language, s.lab, s.status, s.login_time, s.logout_time
                        FROM sitin s 
                        LEFT JOIN students st ON s.student_id = st.student_id 
                        WHERE DATE(s.login_time) = ?
                        ORDER BY s.login_time DESC");
$stmt->execute([$filter_date]);
$sitin_records = $stmt->fetchAll();

// Get statistics for all records (for charts)
$stmt_lang = $pdo->query("SELECT programming_language, COUNT(*) as count FROM sitin GROUP BY programming_language ORDER BY count DESC");
$lang_stats = $stmt_lang->fetchAll(PDO::FETCH_ASSOC);

$stmt_lab = $pdo->query("SELECT lab, COUNT(*) as count FROM sitin GROUP BY lab ORDER BY lab");
$lab_stats = $stmt_lab->fetchAll(PDO::FETCH_ASSOC);

// Prepare data for charts
$languages = [];
$lang_counts = [];
foreach ($lang_stats as $stat) {
    $languages[] = $stat['programming_language'] ?? 'Unknown';
    $lang_counts[] = (int)$stat['count'];
}

$labs = [];
$lab_counts = [];
foreach ($lab_stats as $stat) {
    $labs[] = $stat['lab'] ?? 'Unknown';
    $lab_counts[] = (int)$stat['count'];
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
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { background: #f7f9fc !important; }
        .page-wrapper { padding: 1.5rem 2rem; }
        .page-header { margin-bottom: 1.75rem; }
        .page-title { font-size: 28px; font-weight: 600; color: #1a3a6b; margin-bottom: .5rem; }
        .page-desc { font-size: 13px; color: #8aa0b8; }
        .actions-bar { display: flex; gap: 10px; margin-bottom: 1.25rem; align-items: center; flex-wrap: wrap; }
        .entries-info { font-size: 12px; color: #8aa0b8; }
        .entries-select { border: 1px solid #d0e2f0; border-radius: 6px; padding: 6px 10px; font-size: 12px; font-family: inherit; color: #1a3a6b; outline: none; }
        .search-box { border: 1px solid #d0e2f0; border-radius: 8px; padding: 8px 12px; font-size: 13px; width: 200px; color: #1a3a6b; outline: none; }
        .search-box:focus { border-color: #2e7fc1; box-shadow: 0 0 0 3px rgba(46,127,193,.1); }

        /* Table */
        .table-wrapper { background: #fff; border: 1px solid #dce8f5; border-radius: 14px; overflow: hidden; }
        .table-container { overflow-x: auto; }
        .records-table { width: 100%; border-collapse: collapse; font-size: 13px; }
        .records-table thead { background: #f7f9fc; border-bottom: 1px solid #dce8f5; }
        .records-table th { padding: 12px; text-align: left; font-weight: 600; color: #5a7090; text-transform: uppercase; font-size: 11px; letter-spacing: .05em; }
        .records-table td { padding: 12px; border-bottom: 1px solid #f0f6fc; color: #1a3a6b; }
        .records-table tbody tr:hover { background: #f7f9fc; }
        .row-sitin-id { font-weight: 600; color: #2e7fc1; }
        .row-student-id { font-weight: 500; }
        .row-prog { background: #eaf4fb; color: #2e7fc1; padding: 3px 8px; border-radius: 4px; display: inline-block; font-size: 11px; font-weight: 600; }
        .row-status { background: #d4edda; color: #155724; padding: 3px 8px; border-radius: 4px; font-size: 11px; font-weight: 600; }
        .row-duration { color: #8aa0b8; font-size: 12px; font-weight: 500; }
        .table-actions { display: flex; gap: 6px; }

        /* Field styles */
        .field { display: flex; flex-direction: column; gap: 4px; margin-bottom: 12px; }
        .field label { font-size: 11.5px; font-weight: 600; color: #5a7090; }

        /* Pagination & Info */
        .pagination-wrapper { display: flex; justify-content: space-between; align-items: center; padding: 1rem 1.5rem; border-top: 1px solid #f0f6fc; background: #f7f9fc; }
        .records-empty { padding: 2rem; text-align: center; color: #bbb; font-style: italic; }

        /* Modal */
        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.45); z-index: 1000; align-items: center; justify-content: center; }
        .modal-overlay.active { display: flex; }
        .modal-box { background: #fff; border-radius: 14px; padding: 2rem; width: 100%; max-width: 400px; position: relative; text-align: center; }
        .modal-close { position: absolute; top: 1rem; right: 1rem; background: none; border: 1px solid #d0e2f0; border-radius: 6px; width: 28px; height: 28px; cursor: pointer; font-size: 13px; color: #5a7090; }
        .modal-close:hover { background: #f7f9fc; }
        .modal-icon { font-size: 48px; margin-bottom: 1rem; }
        .modal-title { font-size: 18px; font-weight: 600; color: #1a3a6b; margin-bottom: .5rem; }
        .modal-text { font-size: 13px; color: #8aa0b8; margin-bottom: 1.5rem; line-height: 1.6; }
        .modal-student-info { background: #f7f9fc; border: 1px solid #dce8f5; border-radius: 8px; padding: 1rem; margin-bottom: 1.5rem; text-align: left; }
        .modal-info-row { display: flex; justify-content: space-between; margin-bottom: 8px; }
        .modal-info-label { font-weight: 600; color: #5a7090; font-size: 12px; }
        .modal-info-val { font-weight: 600; color: #1a3a6b; }
        .modal-btn-row { display: flex; justify-content: flex-end; gap: 8px; }
        .btn-modal-close { padding: 8px 18px; background: #fff; color: #5a7090; border: 1px solid #d0e2f0; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; }
        .btn-modal-confirm { padding: 8px 22px; background: #dc3545; color: #fff; border: none; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; }
        .btn-modal-confirm:hover { background: #c82333; }

        /* Charts Section */
        .charts-section { background: #fff; border: 1px solid #dce8f5; border-radius: 14px; padding: 1.5rem; margin-bottom: 2rem; }
        .charts-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1rem; }
        .chart-container { position: relative; height: 300px; }
        .chart-title { font-size: 14px; font-weight: 600; color: #1a3a6b; margin-bottom: 1rem; }

        /* Calendar Picker */
        .calendar-section { background: #fff; border: 1px solid #dce8f5; border-radius: 14px; padding: 1.5rem; margin-bottom: 2rem; }
        .calendar-header { font-size: 14px; font-weight: 600; color: #1a3a6b; margin-bottom: 1rem; }
        .calendar-wrapper { display: flex; gap: 1rem; align-items: center; flex-wrap: wrap; }
        .calendar-input { border: 1px solid #d0e2f0; border-radius: 8px; padding: 8px 12px; font-size: 13px; color: #1a3a6b; }
        .calendar-input:focus { border-color: #2e7fc1; box-shadow: 0 0 0 3px rgba(46,127,193,.1); outline: none; }
        .btn-filter { padding: 8px 18px; background: #2e7fc1; color: #fff; border: none; border-radius: 8px; font-size: 12px; font-weight: 600; cursor: pointer; }
        .btn-filter:hover { background: #276ba3; }

        @media (max-width: 1024px) {
            .charts-grid { grid-template-columns: 1fr; }
        }
    </style>
    <title>View Sit-in Records — UC Sit-In Monitor</title>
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

<?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger py-2 mx-4 mt-3"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
<?php endif; ?>
<?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success py-2 mx-4 mt-3"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
<?php endif; ?>

<div class="page-wrapper">
    <div class="page-header">
        <h1 class="page-title">View Sit-in Records</h1>
        <p class="page-desc">All student sit-in session records</p>
    </div>

    <!-- Charts Section -->
    <div class="charts-section" id="charts">
        <h2 style="font-size: 16px; font-weight: 600; color: #1a3a6b; margin-bottom: 1.5rem;">Sit-in Statistics</h2>
        <div class="charts-grid">
            <div>
                <p class="chart-title">By Programming Language</p>
                <div class="chart-container">
                    <canvas id="languageChart"></canvas>
                </div>
            </div>
            <div>
                <p class="chart-title">By Lab</p>
                <div class="chart-container">
                    <canvas id="labChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Calendar Date Picker -->
    <div class="calendar-section">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.5rem;">
            <div>
                <h3 class="calendar-header" style="margin-bottom: 4px;">Select Session Date</h3>
                <p style="font-size: 12px; color: #8aa0b8;">View detailed sit-in records for a specific day</p>
            </div>
            <div style="text-align: right;">
                <div style="font-size: 11px; font-weight: 700; color: #5a7090; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 2px;">Active Date</div>
                <div style="font-size: 14px; font-weight: 700; color: #2e7fc1;"><?= date('F j, Y', strtotime($filter_date)) ?></div>
            </div>
        </div>
        <div class="calendar-wrapper">
            <div style="display: flex; gap: 8px; align-items: center;">
                <input type="date" id="calendarDate" class="calendar-input" value="<?= htmlspecialchars($filter_date) ?>" style="min-width: 180px; height: 42px;">
                <button class="btn-filter" onclick="filterByDateCalendar()" style="height: 42px; padding: 0 24px; font-size: 13px;">View Records</button>
            </div>
            <div style="flex: 1;"></div>
            <div style="display: flex; gap: 12px; align-items: center;">
                <select class="entries-select" style="height: 42px; padding: 0 12px;">
                    <option value="10">10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                </select>
                <span class="entries-info">entries per page</span>
            </div>
        </div>
    </div>


    <div class="table-wrapper">
        <?php if (empty($sitin_records)): ?>
            <div class="records-empty" style="padding: 4rem 2rem;">
                <div style="font-size: 48px; margin-bottom: 1rem; opacity: 0.3;">📂</div>
                <div style="font-weight: 600; color: #5a7090; font-size: 16px;">No Records Found</div>
                <p style="font-size: 13px; color: #8aa0b8; margin-top: 4px;">There are no sit-in sessions recorded for <?= date('M j, Y', strtotime($filter_date)) ?>.</p>
            </div>
        <?php else: ?>
            <div class="table-container">
                <table class="records-table">
                    <thead>
                        <tr>
                            <th>Sit ID Number</th>
                            <th>ID Number</th>
                            <th>Name</th>
                            <th>Programming Language</th>
                            <th>Lab</th>
                            <th>Time In</th>
                            <th>Time Out</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($sitin_records as $record): ?>
                            <tr>
                                <td class="row-sitin-id">#<?= htmlspecialchars($record['id']) ?></td>
                                <td class="row-student-id"><?= htmlspecialchars($record['student_id']) ?></td>
                                <td><?= htmlspecialchars($record['first_name'] . ' ' . $record['last_name']) ?></td>
                                <td><span class="row-prog"><?= htmlspecialchars($record['programming_language'] ?? 'N/A') ?></span></td>
                                <td><?= htmlspecialchars($record['lab'] ?? 'N/A') ?></td>
                                <td class="row-duration"><?= date('M j, Y g:i A', strtotime($record['login_time'])) ?></td>
                                <td class="row-duration"><?= !empty($record['logout_time']) ? date('M j, Y g:i A', strtotime($record['logout_time'])) : '-' ?></td>
                                <td>
                                    <?php if ($record['status'] === 'active'): ?>
                                        <span style="background: #d4edda; color: #155724; padding: 3px 8px; border-radius: 4px; font-size: 11px; font-weight: 600;">Active</span>
                                    <?php else: ?>
                                        <span style="background: #cfe2ff; color: #084298; padding: 3px 8px; border-radius: 4px; font-size: 11px; font-weight: 600;">Done</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="pagination-wrapper">
                <span style="font-size: 12px; color: #8aa0b8;">Showing 1 to <?= count($sitin_records) ?> of <?= count($sitin_records) ?> entries</span>
            </div>
        <?php endif; ?>
    </div>
</div>


<!-- Modal removed: Only students can submit feedback, not admins -->

<script>
    // Chart Colors
    const chartColors = {
        primary: '#2e7fc1',
        success: '#28a745',
        warning: '#ffc107',
        danger: '#dc3545',
        info: '#17a2b8',
        light: '#e9ecef',
        legend: ['#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40', '#FF6384', '#C9CBCF']
    };

    // Language Chart
    const languageCtx = document.getElementById('languageChart')?.getContext('2d');
    if (languageCtx) {
        new Chart(languageCtx, {
            type: 'bar',
            data: {
                labels: <?= json_encode($languages) ?>,
                datasets: [{
                    label: 'Total Sit-ins',
                    data: <?= json_encode($lang_counts) ?>,
                    backgroundColor: chartColors.legend,
                    borderColor: '#fff',
                    borderWidth: 2,
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        padding: 12,
                        titleFont: { size: 12, weight: 'bold' },
                        bodyFont: { size: 11 },
                        borderColor: '#fff',
                        borderWidth: 1
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: Math.max(<?= json_encode($lang_counts) ?>) * 1.2,
                        grid: { color: '#f0f6fc', drawBorder: false },
                        ticks: { font: { size: 11 }, color: '#8aa0b8' }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { font: { size: 11 }, color: '#8aa0b8' }
                    }
                }
            }
        });
    }

    // Lab Chart
    const labCtx = document.getElementById('labChart')?.getContext('2d');
    if (labCtx) {
        new Chart(labCtx, {
            type: 'bar',
            data: {
                labels: <?= json_encode($labs) ?>,
                datasets: [{
                    label: 'Total Sit-ins',
                    data: <?= json_encode($lab_counts) ?>,
                    backgroundColor: chartColors.legend,
                    borderColor: '#fff',
                    borderWidth: 2,
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        padding: 12,
                        titleFont: { size: 12, weight: 'bold' },
                        bodyFont: { size: 11 },
                        borderColor: '#fff',
                        borderWidth: 1
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: Math.max(<?= json_encode($lab_counts) ?>) * 1.2,
                        grid: { color: '#f0f6fc', drawBorder: false },
                        ticks: { font: { size: 11 }, color: '#8aa0b8' }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { font: { size: 11 }, color: '#8aa0b8' }
                    }
                }
            }
        });
    }

    // Calendar date filter
    function filterByDateCalendar() {
        const date = document.getElementById('calendarDate').value;
        if (date) {
            window.location.href = `?date=${date}`;
        }
    }

    function filterByDate() {
        const date = document.getElementById('filterDate').value;
        if (date) {
            window.location.href = `?date=${date}`;
        }
    }

    // Search functionality - redirect to search page
    if (document.getElementById('openSearch')) {
        document.getElementById('openSearch').addEventListener('click', e => {
            e.preventDefault();
            window.location.href = 'search.php';
        });
    }
</script>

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
