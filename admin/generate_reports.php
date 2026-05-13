<?php
session_start();
if (!isset($_SESSION['student_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}
require_once '../db/db.php';
$current_page = basename($_SERVER['PHP_SELF']);

// Get filter date
$filter_date = isset($_GET['date']) && !empty($_GET['date']) ? $_GET['date'] : date('Y-m-d');

// Get all sit-in records for the selected date with ratings
$stmt = $pdo->prepare("
    SELECT 
        s.id as sitin_id,
        s.student_id,
        st.first_name,
        st.last_name,
        s.programming_language,
        s.lab,
        s.login_time,
        s.logout_time,
        DATE_FORMAT(s.login_time, '%Y-%m-%d') as date,
        sr.rating,
        sr.comment,
        sr.rating_from
    FROM sitin s 
    LEFT JOIN students st ON s.student_id = st.student_id 
    LEFT JOIN sitin_ratings sr ON s.id = sr.sitin_id
    WHERE DATE(s.login_time) = ?
    ORDER BY s.login_time DESC
");
$stmt->execute([$filter_date]);
$sitin_records = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../static/css/bootstrap.min.css">
    <link rel="stylesheet" href="../static/css/style.css">
    <script src="../static/js/dark-mode.js"></script>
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
        
        /* Filter section */
        .filter-section { background: #fff; border: 1px solid #dce8f5; border-radius: 8px; padding: 1.25rem; margin-bottom: 1.25rem; display: flex; gap: 1rem; align-items: flex-end; flex-wrap: wrap; }
        .filter-group { display: flex; flex-direction: column; gap: 4px; }
        .filter-label { font-size: 12px; font-weight: 600; color: #5a7090; }
        .filter-input { border: 1px solid #d0e2f0; border-radius: 6px; padding: 8px 12px; font-size: 13px; color: #1a3a6b; }
        .btn-search { padding: 8px 20px; background: #2e7fc1; color: #fff; border: none; border-radius: 6px; font-size: 13px; font-weight: 600; cursor: pointer; }
        .btn-search:hover { background: #1a6aaa; }
        .btn-reset { padding: 8px 20px; background: #dc3545; color: #fff; border: none; border-radius: 6px; font-size: 13px; font-weight: 600; cursor: pointer; }
        .btn-reset:hover { background: #c82333; }

        /* Export buttons */
        .export-buttons { display: flex; gap: 8px; }
        .btn-export { padding: 6px 14px; background: #fff; color: #1a3a6b; border: 1px solid #d0e2f0; border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer; }
        .btn-export:hover { background: #f7f9fc; }

        /* Table */
        .table-wrapper { background: #fff; border: 1px solid #dce8f5; border-radius: 14px; overflow: hidden; }
        .table-container { overflow-x: auto; }
        .records-table { width: 100%; border-collapse: collapse; font-size: 13px; }
        .records-table thead { background: #f7f9fc; border-bottom: 1px solid #dce8f5; }
        .records-table th { padding: 12px; text-align: left; font-weight: 600; color: #5a7090; text-transform: uppercase; font-size: 11px; letter-spacing: .05em; }
        .records-table td { padding: 12px; border-bottom: 1px solid #f0f6fc; color: #1a3a6b; }
        .records-table tbody tr:hover { background: #f7f9fc; }
        .row-sitin-id { font-weight: 600; color: #2e7fc1; }
        .row-prog { background: #eaf4fb; color: #2e7fc1; padding: 3px 8px; border-radius: 4px; display: inline-block; font-size: 11px; font-weight: 600; }
        .row-time { color: #8aa0b8; font-size: 12px; }
        .rating-stars { color: #ffc107; font-size: 12px; }
        .no-rating { color: #ccc; font-size: 12px; }
        
        .table-actions { display: flex; gap: 6px; }
        .btn-view { padding: 4px 10px; background: #2e7fc1; color: #fff; border: none; border-radius: 4px; font-size: 11px; font-weight: 600; cursor: pointer; }
        .btn-view:hover { background: #1a6aaa; }

        /* Pagination & Info */
        .pagination-wrapper { display: flex; justify-content: space-between; align-items: center; padding: 1rem 1.5rem; border-top: 1px solid #f0f6fc; background: #f7f9fc; }
        .records-empty { padding: 2rem; text-align: center; color: #bbb; font-style: italic; }

        /* Modal */
        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.45); z-index: 1000; align-items: center; justify-content: center; }
        .modal-overlay.active { display: flex; }
        .modal-box { background: #fff; border-radius: 14px; padding: 2rem; width: 100%; max-width: 600px; position: relative; }
        .modal-close { position: absolute; top: 1rem; right: 1rem; background: none; border: 1px solid #d0e2f0; border-radius: 6px; width: 28px; height: 28px; cursor: pointer; font-size: 13px; color: #5a7090; }
        .modal-close:hover { background: #f7f9fc; }
        .modal-title { font-size: 18px; font-weight: 600; color: #1a3a6b; margin-bottom: 1rem; }
        .modal-info { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.5rem; }
        .info-item { }
        .info-label { font-size: 11px; font-weight: 600; color: #8aa0b8; text-transform: uppercase; margin-bottom: .3rem; }
        .info-value { font-size: 14px; font-weight: 600; color: #1a3a6b; }
        .rating-display { font-size: 14px; color: #ffc107; }
        .comment-box { background: #f7f9fc; border: 1px solid #dce8f5; border-radius: 6px; padding: 12px; margin-top: 1rem; }
        .comment-label { font-size: 11px; font-weight: 600; color: #8aa0b8; text-transform: uppercase; margin-bottom: .5rem; }
        .comment-text { font-size: 13px; color: #1a3a6b; line-height: 1.6; }
    </style>
    <title>Generate Reports — UC Sit-In Monitor</title>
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
        <h1 class="page-title">Generate Reports</h1>
        <p class="page-desc">View sit-in records and student feedback data</p>
    </div>

    <div class="filter-section">
        <div class="filter-group">
            <label class="filter-label">Select Date</label>
            <input type="date" class="filter-input" id="filterDate" value="<?= htmlspecialchars($filter_date) ?>">
        </div>
        <button class="btn-search" onclick="searchReports()">Search</button>
        <button class="btn-reset" onclick="resetFilters()">Reset</button>
        <div style="flex: 1;"></div>
        <div class="export-buttons">
            <button class="btn-export" onclick="exportCSV()">CSV</button>
            <button class="btn-export" onclick="exportExcel()">Excel</button>
            <button class="btn-export" onclick="exportPDF()">PDF</button>
            <button class="btn-export" onclick="window.print()">Print</button>
        </div>
    </div>

    <div class="table-wrapper">
        <?php if (empty($sitin_records)): ?>
            <div class="records-empty">No records found for the selected date</div>
        <?php else: ?>
            <div class="table-container">
                <table class="records-table" id="reportsTable">
                    <thead>
                        <tr>
                            <th>ID Number</th>
                            <th>Name</th>
                            <th>Purpose</th>
                            <th>Laboratory</th>
                            <th>Login</th>
                            <th>Logout</th>
                            <th>Date</th>
                            <th>Rating</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($sitin_records as $record): ?>
                            <tr>
                                <td class="row-sitin-id"><?= htmlspecialchars($record['student_id']) ?></td>
                                <td><?= htmlspecialchars(($record['first_name'] ?? '') . ' ' . ($record['last_name'] ?? '')) ?></td>
                                <td><span class="row-prog"><?= htmlspecialchars($record['programming_language'] ?? 'N/A') ?></span></td>
                                <td><?= htmlspecialchars($record['lab'] ?? 'N/A') ?></td>
                                <td class="row-time"><?= htmlspecialchars(substr($record['login_time'], 11, 8)) ?></td>
                                <td class="row-time"><?= htmlspecialchars(substr($record['logout_time'] ?? '', 11, 8) ?? '--:--:--') ?></td>
                                <td><?= htmlspecialchars($record['date']) ?></td>
                                <td>
                                    <?php if ($record['rating']): ?>
                                        <span class="rating-stars" onclick="viewDetails(<?= htmlspecialchars($record['sitin_id']) ?>)" style="cursor: pointer;">
                                            <?php for ($i = 0; $i < $record['rating']; $i++): ?>★<?php endfor; ?>
                                        </span>
                                        <button class="btn-view" onclick="viewDetails(<?= htmlspecialchars($record['sitin_id']) ?>)">View</button>
                                    <?php else: ?>
                                        <span class="no-rating">No rating</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="pagination-wrapper">
                <span class="entries-info">Showing <?= count($sitin_records) ?> of <?= count($sitin_records) ?> entries</span>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Details Modal -->
<div class="modal-overlay" id="detailsModal">
    <div class="modal-box">
        <button class="modal-close" onclick="closeModal()">×</button>
        <h2 class="modal-title">Sit-in Details</h2>
        <div class="modal-info" id="modalContent">
            <!-- Content loaded via JavaScript -->
        </div>
    </div>
</div>

<script>
function searchReports() {
    const date = document.getElementById('filterDate').value;
    if (date) {
        window.location.href = `generate_reports.php?date=${date}`;
    }
}

function resetFilters() {
    const today = new Date().toISOString().split('T')[0];
    document.getElementById('filterDate').value = today;
    window.location.href = `generate_reports.php?date=${today}`;
}

function viewDetails(sitin_id) {
    // Get data from the table row
    const row = event.target.closest('tr');
    const cells = row.querySelectorAll('td');
    
    const modal = document.getElementById('detailsModal');
    const content = document.getElementById('modalContent');
    
    // Fetch detailed info via AJAX
    fetch(`../process/get_sitin_details.php?sitin_id=${sitin_id}`)
        .then(response => response.json())
        .then(data => {
            let html = `
                <div class="info-item">
                    <div class="info-label">Student ID</div>
                    <div class="info-value">${data.student_id}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Name</div>
                    <div class="info-value">${data.first_name} ${data.last_name}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Purpose</div>
                    <div class="info-value">${data.programming_language}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Laboratory</div>
                    <div class="info-value">${data.lab}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Date</div>
                    <div class="info-value">${data.date}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Time</div>
                    <div class="info-value">${data.login_time} - ${data.logout_time || '--:--:--'}</div>
                </div>
            `;
            
            if (data.rating) {
                let stars = '';
                for (let i = 0; i < data.rating; i++) {
                    stars += '★';
                }
                html += `
                    <div class="info-item">
                        <div class="info-label">Rating</div>
                        <div class="rating-display">${stars}</div>
                    </div>
                `;
            }
            
            if (data.comment) {
                html += `
                    <div class="comment-box" style="grid-column: 1 / -1;">
                        <div class="comment-label">Feedback</div>
                        <div class="comment-text">${data.comment}</div>
                    </div>
                `;
            }
            
            content.innerHTML = html;
            modal.classList.add('active');
        })
        .catch(error => console.error('Error:', error));
}

function closeModal() {
    document.getElementById('detailsModal').classList.remove('active');
}

function exportCSV() {
    const table = document.getElementById('reportsTable');
    let csv = [];
    
    // Headers
    let headers = [];
    table.querySelectorAll('thead th').forEach(th => {
        headers.push('"' + th.textContent.trim().replace(/"/g, '""') + '"');
    });
    csv.push(headers.join(','));
    
    // Rows
    table.querySelectorAll('tbody tr').forEach(tr => {
        let row = [];
        tr.querySelectorAll('td').forEach(td => {
            row.push('"' + td.textContent.trim().replace(/"/g, '""') + '"');
        });
        csv.push(row.join(','));
    });
    
    const csvContent = csv.join('\n');
    downloadFile(csvContent, 'reports.csv', 'text/csv');
}

function exportExcel() {
    const table = document.getElementById('reportsTable');
    let html = '<table border="1">' + table.innerHTML + '</table>';
    
    const excelContent = `
        <html xmlns:x="urn:schemas-microsoft-com:office:excel">
        <head>
            <meta charset="UTF-8">
        </head>
        <body>
            ${html}
        </body>
        </html>
    `;
    
    downloadFile(excelContent, 'reports.xls', 'application/vnd.ms-excel');
}

function exportPDF() {
    alert('PDF export requires a library like jsPDF. For now, use Print and save as PDF from your browser.');
}

function downloadFile(content, filename, type) {
    const blob = new Blob([content], { type: type });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = filename;
    link.click();
}

// Search functionality
if (document.getElementById('openSearch')) {
    document.getElementById('openSearch').addEventListener('click', e => {
        e.preventDefault();
        window.location.href = 'search.php';
    });
}
</script>

</body>
</html>
