<?php
session_start();
if (!isset($_SESSION['student_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}
require_once '../db/db.php';
$current_page = basename($_SERVER['PHP_SELF']);

$total_students = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
$total_sitins   = $pdo->query("SELECT COUNT(*) FROM sitin")->fetchColumn();
$current_sitin  = $pdo->query("SELECT COUNT(*) FROM sitin WHERE status = 'active'")->fetchColumn();

$course_data = $pdo->query("SELECT programming_language, COUNT(*) as count FROM sitin GROUP BY programming_language")->fetchAll();

$announcements = [];
try {
    $announcements = $pdo->query("SELECT * FROM announcements ORDER BY created_at DESC")->fetchAll();
} catch (Exception $e) {}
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
        .admin-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem; padding: 1.5rem 2rem; align-items: start; }
        .stat-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: .75rem; margin-bottom: 1.25rem; }
        .stat-card { background: #f7f9fc; border: 1px solid #dce8f5; border-radius: 10px; padding: .85rem 1rem; }
        .stat-label { font-size: 11px; font-weight: 600; color: #8aa0b8; text-transform: uppercase; letter-spacing: .05em; margin-bottom: .3rem; }
        .stat-val { font-size: 26px; font-weight: 600; color: #1a3a6b; }
        .chart-wrap { position: relative; height: 200px; }
        .ann-textarea { width: 100%; border: 1px solid #d0e2f0; border-radius: 8px; padding: 9px 11px; font-size: 13.5px; font-family: inherit; color: #1a3a6b; resize: vertical; min-height: 80px; outline: none; }
        .btn-submit { margin-top: 8px; padding: 8px 20px; background: #1a3a6b; color: #fff; border: none; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; }
        .posted-label { font-size: 11px; font-weight: 600; color: #8aa0b8; text-transform: uppercase; letter-spacing: .05em; margin: 1.1rem 0 .75rem; }
        .ann-item { border-top: 1px solid #f0f6fc; padding: .8rem 0; }
        .ann-meta { font-size: 11.5px; font-weight: 600; color: #2e7fc1; margin-bottom: .3rem; }
        .ann-text { font-size: 13px; color: #555; line-height: 1.6; }
        .ann-empty { font-size: 13px; color: #bbb; font-style: italic; }

        /* Modals */
        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.45); z-index: 1000; align-items: center; justify-content: center; }
        .modal-overlay.active { display: flex; }
        .modal-box { background: #fff; border-radius: 14px; padding: 2rem; width: 100%; max-width: 420px; position: relative; }
        .modal-box h3 { font-size: 16px; font-weight: 600; color: #1a3a6b; margin-bottom: 1.25rem; }
        .modal-close { position: absolute; top: 1rem; right: 1rem; background: none; border: 1px solid #d0e2f0; border-radius: 6px; width: 28px; height: 28px; cursor: pointer; font-size: 13px; color: #5a7090; }
        .modal-close:hover { background: #f7f9fc; }
        .search-row { display: flex; gap: 8px; }
        .search-input { flex: 1; border: 1px solid #d0e2f0; border-radius: 8px; padding: 8px 12px; font-size: 13.5px; font-family: inherit; color: #1a3a6b; outline: none; }
        .search-input:focus { border-color: #2e7fc1; box-shadow: 0 0 0 3px rgba(46,127,193,.1); }
        .btn-search { padding: 8px 18px; background: #1a3a6b; color: #fff; border: none; border-radius: 8px; font-size: 13.5px; font-weight: 600; cursor: pointer; }
        .search-error { font-size: 13px; color: #dc3545; margin-top: .5rem; display: none; }

        /* Sit-in form */
        .sitin-row { display: grid; grid-template-columns: 140px 1fr; align-items: center; gap: 8px; padding: 10px 0; border-bottom: 1px solid #f0f6fc; }
        .sitin-row:last-of-type { border-bottom: none; }
        .sitin-label { font-size: 12.5px; font-weight: 600; color: #5a7090; }
        .sitin-val { font-size: 13.5px; color: #1a3a6b; }
        .sitin-input { border: 1px solid #d0e2f0; border-radius: 8px; padding: 7px 10px; font-size: 13.5px; font-family: inherit; color: #1a3a6b; outline: none; width: 100%; }
        .sitin-input:focus { border-color: #2e7fc1; box-shadow: 0 0 0 3px rgba(46,127,193,.1); }
        .modal-btn-row { display: flex; justify-content: flex-end; gap: 8px; margin-top: 1.25rem; }
        .btn-modal-close { padding: 8px 18px; background: #fff; color: #5a7090; border: 1px solid #d0e2f0; border-radius: 8px; font-size: 13.5px; font-weight: 600; cursor: pointer; }
        .btn-sitin { padding: 8px 22px; background: #2e7fc1; color: #fff; border: none; border-radius: 8px; font-size: 13.5px; font-weight: 600; cursor: pointer; }
        .btn-sitin:hover { background: #1a6aaa; }

        /* Sit-in Records Table */
        .records-wrapper { width: 100%; margin-top: 1.25rem; }
        .records-table { width: 100%; border-collapse: collapse; font-size: 13px; }
        .records-table thead { background: #f7f9fc; border-top: 1px solid #dce8f5; border-bottom: 1px solid #dce8f5; }
        .records-table th { padding: 10px 12px; text-align: left; font-weight: 600; color: #5a7090; text-transform: uppercase; font-size: 11px; letter-spacing: .05em; }
        .records-table td { padding: 10px 12px; border-bottom: 1px solid #f0f6fc; color: #1a3a6b; }
        .records-table tbody tr:hover { background: #f7f9fc; }
        .rec-student { font-weight: 600; }
        .rec-prog { background: #eaf4fb; color: #2e7fc1; padding: 3px 8px; border-radius: 4px; display: inline-block; font-size: 12px; font-weight: 600; }
        .rec-status-active { background: #d4edda; color: #155724; padding: 3px 8px; border-radius: 4px; font-size: 11px; font-weight: 600; }
        .rec-status-completed { background: #cfe2ff; color: #084298; padding: 3px 8px; border-radius: 4px; font-size: 11px; font-weight: 600; }
        .rec-time { color: #8aa0b8; font-size: 12px; }
        .records-empty { padding: 2rem; text-align: center; color: #bbb; font-style: italic; }
    </style>
    <title>Admin Dashboard — UC Sit-In Monitor</title>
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

<!-- Welcome/Success Modal -->
<?php if (isset($_SESSION['success'])): ?>
    <div class="modal-overlay active" id="successModal">
        <div class="modal-box">
            <button class="modal-close" onclick="closeSuccessModal()">✕</button>
            <div style="text-align: center;">
                <div style="font-size: 48px; margin-bottom: 1rem; color: #28a745;">✓</div>
                <h3 style="margin-bottom: 0.5rem;"><?= $_SESSION['success']; unset($_SESSION['success']); ?></h3>
                <p style="font-size: 12px; color: #8aa0b8; margin-bottom: 1.5rem;">Welcome aboard!</p>
                <button class="btn-submit" onclick="closeSuccessModal()" style="background: #28a745; width: 100%; border: none;">Continue</button>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="admin-grid">

    <!-- Statistics -->
    <div class="panel">
        <div class="panel-header">📊 Statistics</div>
        <div class="panel-body">
            <div class="stat-grid">
                <div class="stat-card">
                    <div class="stat-label">Registered</div>
                    <div class="stat-val"><?= $total_students ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Sitting in</div>
                    <div class="stat-val"><?= $current_sitin ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Total sit-ins</div>
                    <div class="stat-val"><?= $total_sitins ?></div>
                </div>
            </div>
            <div class="chart-wrap">
                <canvas id="courseChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Announcements -->
    <div class="panel">
        <div class="panel-header">📢 Announcement</div>
        <div class="panel-body">
            <form action="../process/process_announcement.php" method="POST">
                <textarea name="content" class="ann-textarea" placeholder="Write a new announcement..." required></textarea>
                <button type="submit" class="btn-submit">Submit</button>
            </form>
            <div class="posted-label">Posted Announcements</div>
            <?php if (empty($announcements)): ?>
                <p class="ann-empty">No announcements yet.</p>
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

</div>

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

<!-- Sit-in Form Modal -->
<div class="modal-overlay" id="sitinModal">
    <div class="modal-box">
        <button class="modal-close" id="closeSitin">✕</button>
        <h3>Sit In Form</h3>
        <form action="../process/process_sitin.php" method="POST">
            <input type="hidden" name="student_id" id="sitin_student_id">
            <div class="sitin-row">
                <span class="sitin-label">ID Number</span>
                <span class="sitin-val" id="disp_id"></span>
            </div>
            <div class="sitin-row">
                <span class="sitin-label">Student Name</span>
                <span class="sitin-val" id="disp_name"></span>
            </div>
            <div class="sitin-row">
                <span class="sitin-label">Programming Language</span>
                <select name="programming_language" class="sitin-input" required>
                    <option value="" disabled selected>Select programming language</option>
                    <option value="Python">Python</option>
                    <option value="Java">Java</option>
                    <option value="C">C</option>
                    <option value="C++">C++</option>
                    <option value="JavaScript">JavaScript</option>
                    <option value="PHP">PHP</option>
                    <option value="C#">C#</option>
                    <option value="Ruby">Ruby</option>
                    <option value="Go">Go</option>
                    <option value="Rust">Rust</option>
                    <option value="Other">Other</option>
                </select>
            </div>
            <div class="sitin-row">
                <span class="sitin-label">Lab</span>
                <select name="lab" class="sitin-input" required>
                    <option value="" disabled selected>Select lab</option>
                    <option value="524">524</option>
                    <option value="526">526</option>
                    <option value="530">530</option>
                    <option value="542">542</option>
                    <option value="544">544</option>
                </select>
            </div>
            <div class="sitin-row">
                <span class="sitin-label">Remaining Session</span>
                <span class="sitin-val" id="disp_session"></span>
            </div>
            <div class="sitin-row">
                <span class="sitin-label">Computer (Optional)</span>
                <select name="computer_id" class="sitin-input" id="sitin_computer_id">
                    <option value="">Assign no specific computer</option>
                </select>
            </div>
            <div class="modal-btn-row">
                <button type="button" class="btn-modal-close" id="closeSitin2">Close</button>
                <button type="submit" class="btn-sitin">Sit in</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script>
    // Chart
    const ctx = document.getElementById('courseChart').getContext('2d');
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: <?= json_encode(array_column($course_data, 'programming_language')) ?>,
            datasets: [{
                data: <?= json_encode(array_column($course_data, 'count')) ?>,
                backgroundColor: ['#2e7fc1','#e05c5c','#f0a500','#1a3a6b','#5ab3e8','#8aa0b8','#3cb371','#e07b39','#9b59b6'],
                borderWidth: 0,
                hoverOffset: 6
            }]
        },
        options: {
            cutout: '60%',
            maintainAspectRatio: false,
            responsive: true,
            plugins: { legend: { position: 'top', labels: { font: { size: 11 }, boxWidth: 10, padding: 10 } } }
        }
    });

    // Search modal
    const searchModal = document.getElementById('searchModal');
    const sitinModal  = document.getElementById('sitinModal');

    document.getElementById('openSearch').addEventListener('click', e => {
        e.preventDefault();
        searchModal.classList.add('active');
        document.getElementById('searchInput').focus();
    });

    document.getElementById('closeSearch').addEventListener('click', () => {
        searchModal.classList.remove('active');
        document.getElementById('searchError').style.display = 'none';
        document.getElementById('searchInput').value = '';
    });

    document.getElementById('doSearch').addEventListener('click', () => {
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
                    // Populate sit-in form
                    document.getElementById('sitin_student_id').value = data.student_id;
                    document.getElementById('disp_id').textContent   = data.student_id;
                    document.getElementById('disp_name').textContent  = data.first_name + ' ' + data.middle_name + ' ' + data.last_name;
                    document.getElementById('disp_session').textContent = data.sessions ?? 30;
                    sitinModal.classList.add('active');
                }
            });
    });

    // Also search on Enter
    document.getElementById('searchInput').addEventListener('keydown', e => {
        if (e.key === 'Enter') document.getElementById('doSearch').click();
    });

    document.getElementById('closeSitin').addEventListener('click',  () => sitinModal.classList.remove('active'));
    document.getElementById('closeSitin2').addEventListener('click', () => sitinModal.classList.remove('active'));

    // Load available computers when lab is selected
    document.querySelector('select[name="lab"]').addEventListener('change', function() {
        const lab = this.value;
        const computerSelect = document.getElementById('sitin_computer_id');
        
        if (!lab) {
            computerSelect.innerHTML = '<option value="">Assign no specific computer</option>';
            return;
        }

        fetch(`../process/get_sitin_details.php?lab=${encodeURIComponent(lab)}&type=computers`)
            .then(r => r.json())
            .then(data => {
                let html = '<option value="">Assign no specific computer</option>';
                if (data.computers && data.computers.length > 0) {
                    data.computers.forEach(comp => {
                        html += `<option value="${comp.id}">PC ${comp.computer_number} (${comp.status})</option>`;
                    });
                } else {
                    html += '<option value="">No computers available</option>';
                }
                computerSelect.innerHTML = html;
            })
            .catch(err => {
                console.error('Error loading computers:', err);
                computerSelect.innerHTML = '<option value="">Error loading computers</option>';
            });
    });

    // Success modal close function
    function closeSuccessModal() {
        const modal = document.getElementById('successModal');
        if (modal) {
            modal.classList.remove('active');
        }
    }

    // Close modal when clicking outside
    document.getElementById('successModal')?.addEventListener('click', function(e) {
        if (e.target === this) {
            closeSuccessModal();
        }
    });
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