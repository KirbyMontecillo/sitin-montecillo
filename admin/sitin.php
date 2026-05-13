<?php
session_start();
if (!isset($_SESSION['student_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}
require_once '../db/db.php';
$current_page = basename($_SERVER['PHP_SELF']);

// Get current sit-in records (active only)
$sitin_records = $pdo->query("SELECT s.id, s.student_id, st.first_name, st.last_name, s.programming_language, s.lab, s.status, s.login_time, 
                                    TIMEDIFF(NOW(), s.login_time) as duration
                             FROM sitin s 
                             LEFT JOIN students st ON s.student_id = st.student_id 
                             WHERE s.status = 'active' 
                             ORDER BY s.login_time DESC")->fetchAll();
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
        .btn-logout { padding: 6px 14px; background: #dc3545; color: #fff; border: none; border-radius: 8px; font-size: 12px; font-weight: 600; cursor: pointer; }
        .btn-logout:hover { background: #c82333; }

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
    </style>
    <title>Sit-in — UC Sit-In Monitor</title>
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
        <h1 class="page-title">Current Sit-in</h1>
        <p class="page-desc">Active student sit-in sessions</p>
    </div>

    <div class="actions-bar">
        <select class="entries-select">
            <option value="10">10</option>
            <option value="25">25</option>
            <option value="50">50</option>
        </select>
        <span class="entries-info">entries per page</span>
        <div style="flex: 1;"></div>
        <input type="text" class="search-box" placeholder="Search by student ID or name..." id="searchInput">
    </div>

    <div class="table-wrapper">
        <?php if (empty($sitin_records)): ?>
            <div class="records-empty">No data available</div>
        <?php else: ?>
            <div class="table-container">
                <table class="records-table">
                    <thead>
                        <tr>
                            <th>Sit ID Number</th>
                            <th>ID Number</th>
                            <th>Name</th>
                            <th>Programming Language</th>
                            <th>Sit Lab</th>
                            <th>Duration</th>
                            <th>Status</th>
                            <th>Actions</th>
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
                                <td class="row-duration"><?= htmlspecialchars($record['duration'] ?? '-') ?></td>
                                <td><span class="row-status"><?= ucfirst(htmlspecialchars($record['status'])) ?></span></td>
                                <td class="table-actions">
                                    <button class="btn-logout" onclick="openLogoutModal(<?= $record['id'] ?>, '<?= htmlspecialchars($record['student_id']) ?>', '<?= htmlspecialchars($record['first_name'] . ' ' . $record['last_name']) ?>')">Log out</button>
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

<!-- Logout/Assessment Modal -->
<div class="modal-overlay" id="logoutModal">
    <div class="modal-box" style="max-width: 450px;">
        <button class="modal-close" id="closeLogoutModal">✕</button>
        <div class="modal-icon" style="font-size: 40px; margin-bottom: 0.5rem;">⭐</div>
        <h3 class="modal-title">Session Assessment</h3>
        <p class="modal-text">Before logging out, please assess the student's performance and task completion.</p>
        
        <div class="modal-student-info" style="margin-bottom: 1.25rem;">
            <div class="modal-info-row">
                <span class="modal-info-label">Student</span>
                <span class="modal-info-val" id="modalStudentName">-</span>
            </div>
            <div class="modal-info-row">
                <span class="modal-info-label">Student ID</span>
                <span class="modal-info-val" id="modalStudentId">-</span>
            </div>
        </div>

        <form action="../process/process_logout_sitin.php" method="POST" id="logoutForm">
            <input type="hidden" name="sitin_id" id="modalSitinId">
            
            <div style="text-align: left; margin-bottom: 1.25rem;">
                <label style="font-size: 12px; font-weight: 700; color: #5a7090; text-transform: uppercase; margin-bottom: 8px; display: block;">1. Task Completion (20% of Score)</label>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px;">
                    <label style="cursor: pointer; border: 1px solid #d0e2f0; padding: 10px; border-radius: 8px; display: flex; align-items: center; gap: 8px; font-size: 13px;">
                        <input type="radio" name="task_status" value="completed" required> 
                        <span>✅ Completed</span>
                    </label>
                    <label style="cursor: pointer; border: 1px solid #d0e2f0; padding: 10px; border-radius: 8px; display: flex; align-items: center; gap: 8px; font-size: 13px;">
                        <input type="radio" name="task_status" value="in progress" checked> 
                        <span>⏳ In Progress</span>
                    </label>
                </div>
            </div>

            <div style="text-align: left; margin-bottom: 1.5rem;">
                <label style="font-size: 12px; font-weight: 700; color: #5a7090; text-transform: uppercase; margin-bottom: 8px; display: block;">2. Earned Points (50% of Score)</label>
                <div style="position: relative;">
                    <input type="number" id="pointsAwarded" name="points_awarded" min="0" max="100" value="10" 
                           style="width:100%; padding: 12px 12px 12px 40px; border: 1px solid #d0e2f0; border-radius: 10px; font-size: 16px; font-weight: 700; color: #1a3a6b;">
                    <span style="position: absolute; left: 15px; top: 50%; transform: translateY(-50%); font-size: 16px; color: #2e7fc1;">★</span>
                </div>
                <p style="font-size: 11px; color: #8aa0b8; margin-top: 6px;">Award points based on productivity and behavior (Suggested: 5-20 pts).</p>
            </div>

            <div class="modal-btn-row">
                <button type="button" class="btn-modal-close" id="closeLogoutModal2">Cancel</button>
                <button type="button" class="btn-modal-confirm" onclick="confirmLogout()" style="background: #1a3a6b;">Finalize & Logout</button>
            </div>
        </form>
    </div>
</div>

<script>
    const logoutModal = document.getElementById('logoutModal');
    const closeLogoutModal = document.getElementById('closeLogoutModal');
    const closeLogoutModal2 = document.getElementById('closeLogoutModal2');

    closeLogoutModal.addEventListener('click', () => logoutModal.classList.remove('active'));
    closeLogoutModal2.addEventListener('click', () => logoutModal.classList.remove('active'));

    function openLogoutModal(sitinId, studentId, studentName) {
        document.getElementById('modalSitinId').value = sitinId;
        document.getElementById('modalStudentId').textContent = studentId;
        document.getElementById('modalStudentName').textContent = studentName;
        logoutModal.classList.add('active');
    }

    function confirmLogout() {
        document.getElementById('logoutForm').submit();
    }

    // Search functionality
    document.getElementById('searchInput').addEventListener('keyup', function() {
        const searchTerm = this.value.toLowerCase();
        const tableRows = document.querySelectorAll('.records-table tbody tr');
        
        tableRows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(searchTerm) ? '' : 'none';
        });
    });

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
