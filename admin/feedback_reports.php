<?php
session_start();
if (!isset($_SESSION['student_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}
require_once '../db/db.php';
$current_page = basename($_SERVER['PHP_SELF']);

// Get filter date
$filter_date = isset($_GET['date']) && !empty($_GET['date']) ? $_GET['date'] : null;

// Get all feedback from students with sit-in details (only student ratings)
$query = "
    SELECT 
        sr.id as rating_id,
        sr.sitin_id,
        s.student_id,
        st.first_name,
        st.last_name,
        s.programming_language,
        s.lab,
        DATE_FORMAT(s.login_time, '%Y-%m-%d') as date,
        sr.rating,
        sr.comment,
        sr.rating_from,
        sr.created_at
    FROM sitin_ratings sr
    JOIN sitin s ON sr.sitin_id = s.id
    LEFT JOIN students st ON s.student_id = st.student_id
    WHERE sr.rating_from = 'student'
";

if ($filter_date) {
    $query .= " AND DATE(s.login_time) = ?";
    $stmt = $pdo->prepare($query . " ORDER BY sr.created_at DESC");
    $stmt->execute([$filter_date]);
} else {
    $stmt = $pdo->prepare($query . " ORDER BY sr.created_at DESC");
    $stmt->execute();
}

$feedback_records = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../static/css/bootstrap.min.css">
    <link rel="stylesheet" href="../static/css/style.css">
    <script src="../static/js/dark-mode.js"></script>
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
        .row-student-id { font-weight: 600; color: #2e7fc1; }
        .ratio-badge { font-size: 12px; background: #ffc107; color: #fff; padding: 2px 8px; border-radius: 4px; font-weight: 600; display: inline-block; }
        .rating-stars { color: #ffc107; font-size: 12px; }
        .message-preview { max-width: 300px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: #666; }
        
        .table-actions { display: flex; gap: 6px; }
        .btn-view { padding: 4px 10px; background: #2e7fc1; color: #fff; border: none; border-radius: 4px; font-size: 11px; font-weight: 600; cursor: pointer; }
        .btn-view:hover { background: #1a6aaa; }

        /* Pagination & Info */
        .pagination-wrapper { display: flex; justify-content: space-between; align-items: center; padding: 1rem 1.5rem; border-top: 1px solid #f0f6fc; background: #f7f9fc; }
        .records-empty { padding: 2rem; text-align: center; color: #bbb; font-style: italic; }

        /* Modal */
        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.45); z-index: 1000; align-items: center; justify-content: center; }
        .modal-overlay.active { display: flex; }
        .modal-box { background: #fff; border-radius: 14px; padding: 2rem; width: 100%; max-width: 600px; position: relative; max-height: 80vh; overflow-y: auto; }
        .modal-close { position: absolute; top: 1rem; right: 1rem; background: none; border: 1px solid #d0e2f0; border-radius: 6px; width: 28px; height: 28px; cursor: pointer; font-size: 13px; color: #5a7090; }
        .modal-close:hover { background: #f7f9fc; }
        .modal-title { font-size: 18px; font-weight: 600; color: #1a3a6b; margin-bottom: 1rem; }
        .modal-info { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.5rem; }
        .info-item { }
        .info-label { font-size: 11px; font-weight: 600; color: #8aa0b8; text-transform: uppercase; margin-bottom: .3rem; }
        .info-value { font-size: 14px; font-weight: 600; color: #1a3a6b; }
        .rating-display { font-size: 14px; color: #ffc107; }
        .feedback-box { background: #f7f9fc; border: 1px solid #dce8f5; border-radius: 6px; padding: 12px; margin-top: 1rem; grid-column: 1 / -1; }
        .feedback-label { font-size: 11px; font-weight: 600; color: #8aa0b8; text-transform: uppercase; margin-bottom: .5rem; }
        .feedback-text { font-size: 13px; color: #1a3a6b; line-height: 1.6; }
    </style>
    <title>Feedback Report — UC Sit-In Monitor</title>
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
        <h1 class="page-title">Feedback Report</h1>
        <p class="page-desc">View student ratings and feedback about laboratory sessions</p>
    </div>

    <div class="filter-section">
        <div class="filter-group">
            <label class="filter-label">Select Date (Optional)</label>
            <input type="date" class="filter-input" id="filterDate" value="<?= htmlspecialchars($filter_date ?? '') ?>">
        </div>
        <button class="btn-search" onclick="searchFeedback()">Search</button>
        <button class="btn-reset" onclick="resetFilters()">Reset</button>
        <div style="flex: 1;"></div>
        <div class="export-buttons">
            <button class="btn-export" onclick="exportCSV()">CSV</button>
            <button class="btn-export" onclick="exportExcel()">Excel</button>
            <button class="btn-export" onclick="window.print()">Print</button>
        </div>
    </div>

    <div class="table-wrapper">
        <?php if (empty($feedback_records)): ?>
            <div class="records-empty">No feedback records found</div>
        <?php else: ?>
            <div class="table-container">
                <table class="records-table" id="feedbackTable">
                    <thead>
                        <tr>
                            <th>Student ID Number</th>
                            <th>Name</th>
                            <th>Laboratory</th>
                            <th>Date</th>
                            <th>Rating</th>
                            <th>Message</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($feedback_records as $record): ?>
                            <?php
                                $stars = '';
                                if ($record['rating']) {
                                    for ($i = 0; $i < $record['rating']; $i++) {
                                        $stars .= '★';
                                    }
                                }
                            ?>
                            <tr>
                                <td class="row-student-id"><?= htmlspecialchars($record['student_id']) ?></td>
                                <td><?= htmlspecialchars($record['first_name'] . ' ' . $record['last_name']) ?></td>
                                <td><?= htmlspecialchars($record['lab'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars($record['date']) ?></td>
                                <td><span class="rating-stars"><?= $stars ?></span> <span><?= htmlspecialchars($record['rating'] ?? 0) ?>/5</span></td>
                                <td>
                                    <div class="message-preview" title="<?= htmlspecialchars($record['comment'] ?? '') ?>">
                                        <?= htmlspecialchars($record['comment'] ?? '(No feedback)') ?>
                                    </div>
                                </td>
                                <td>
                                    <button class="btn-view" onclick="viewFeedback(<?= htmlspecialchars($record['rating_id']) ?>)">View</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="pagination-wrapper">
                <span>Showing 1 to <?= count($feedback_records) ?> of <?= count($feedback_records) ?> entries</span>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Details Modal -->
<div class="modal-overlay" id="feedbackModal">
    <div class="modal-box">
        <button class="modal-close" onclick="closeModal()">×</button>
        <h2 class="modal-title">Feedback Details</h2>
        <div class="modal-info" id="modalContent">
            <!-- Content loaded via JavaScript -->
        </div>
    </div>
</div>

<script>
// Store feedback data in the DOM for quick access
const feedbackData = <?= json_encode($feedback_records) ?>;

function searchFeedback() {
    const date = document.getElementById('filterDate').value;
    if (date) {
        window.location.href = `feedback_reports.php?date=${date}`;
    } else {
        window.location.href = `feedback_reports.php`;
    }
}

function resetFilters() {
    window.location.href = `feedback_reports.php`;
}

function viewFeedback(ratingId) {
    const feedback = feedbackData.find(f => f.rating_id == ratingId);
    if (!feedback) return;
    
    const modal = document.getElementById('feedbackModal');
    const content = document.getElementById('modalContent');
    
    let starsHtml = '';
    if (feedback.rating) {
        for (let i = 0; i < feedback.rating; i++) {
            starsHtml += '★';
        }
    }
    
    let html = `
        <div class="info-item">
            <div class="info-label">Student ID</div>
            <div class="info-value">${feedback.student_id}</div>
        </div>
        <div class="info-item">
            <div class="info-label">Name</div>
            <div class="info-value">${feedback.first_name} ${feedback.last_name}</div>
        </div>
        <div class="info-item">
            <div class="info-label">Laboratory</div>
            <div class="info-value">${feedback.lab || 'N/A'}</div>
        </div>
        <div class="info-item">
            <div class="info-label">Date</div>
            <div class="info-value">${feedback.date}</div>
        </div>
    `;
    
    if (starsHtml) {
        html += `
            <div class="info-item">
                <div class="info-label">Rating</div>
                <div class="rating-display">${starsHtml}</div>
            </div>
        `;
    }
    
    if (feedback.comment) {
        html += `
            <div class="feedback-box">
                <div class="feedback-label">Feedback Message</div>
                <div class="feedback-text">${feedback.comment}</div>
            </div>
        `;
    }
    
    content.innerHTML = html;
    modal.classList.add('active');
}

function closeModal() {
    document.getElementById('feedbackModal').classList.remove('active');
}

function exportCSV() {
    const table = document.getElementById('feedbackTable');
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
        tr.querySelectorAll('td').forEach((td, idx) => {
            // Skip the Action column
            if (idx < 4) {
                row.push('"' + td.textContent.trim().replace(/"/g, '""') + '"');
            }
        });
        csv.push(row.join(','));
    });
    
    const csvContent = csv.join('\n');
    downloadFile(csvContent, 'feedback_report.csv', 'text/csv');
}

function exportExcel() {
    const table = document.getElementById('feedbackTable');
    
    // Remove the last column (Actions) before exporting
    const tableClone = table.cloneNode(true);
    tableClone.querySelectorAll('th:last-child, td:last-child').forEach(el => el.remove());
    
    let html = '<table border="1">' + tableClone.innerHTML + '</table>';
    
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
    
    downloadFile(excelContent, 'feedback_report.xls', 'application/vnd.ms-excel');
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
