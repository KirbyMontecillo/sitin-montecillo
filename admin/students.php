<?php
session_start();
if (!isset($_SESSION['student_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}
require_once '../db/db.php';
$current_page = basename($_SERVER['PHP_SELF']);

$page = (int)($_GET['page'] ?? 1);
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Get total students count
$total_students = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
$total_pages = ceil($total_students / $per_page);

// Get students
$students = $pdo->query("SELECT * FROM students LIMIT $offset, $per_page")->fetchAll();

// Handle search
$search_results = [];
$search_term = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['search'])) {
    $search_term = trim($_POST['search']);
    if (!empty($search_term)) {
        $stmt = $pdo->prepare("SELECT * FROM students WHERE student_id LIKE ? OR first_name LIKE ? OR last_name LIKE ? OR email LIKE ?");
        $search_param = "%$search_term%";
        $stmt->execute([$search_param, $search_param, $search_param, $search_param]);
        $search_results = $stmt->fetchAll();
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
        .page-header { margin-bottom: 1.75rem; }
        .page-title { font-size: 28px; font-weight: 600; color: #1a3a6b; margin-bottom: .5rem; }
        .page-desc { font-size: 13px; color: #8aa0b8; }
        .actions-bar { display: flex; gap: 10px; margin-bottom: 1.25rem; align-items: center; flex-wrap: wrap; }
        .btn-primary { padding: 9px 20px; background: #2e7fc1; color: #fff; border: none; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; }
        .btn-primary:hover { background: #1a6aaa; }
        .btn-danger { padding: 9px 20px; background: #dc3545; color: #fff; border: none; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; }
        .btn-danger:hover { background: #c82333; }
        .btn-sm { padding: 6px 14px; font-size: 12px; }
        .entries-info { font-size: 12px; color: #8aa0b8; }
        .entries-select { border: 1px solid #d0e2f0; border-radius: 6px; padding: 6px 10px; font-size: 12px; font-family: inherit; color: #1a3a6b; outline: none; }
        .search-box { border: 1px solid #d0e2f0; border-radius: 8px; padding: 8px 12px; font-size: 13px; width: 200px; color: #1a3a6b; outline: none; }
        .search-box:focus { border-color: #2e7fc1; box-shadow: 0 0 0 3px rgba(46,127,193,.1); }

        /* Table */
        .table-wrapper { background: #fff; border: 1px solid #dce8f5; border-radius: 14px; overflow: hidden; }
        .table-container { overflow-x: auto; }
        .students-table { width: 100%; border-collapse: collapse; font-size: 13px; }
        .students-table thead { background: #f7f9fc; border-bottom: 1px solid #dce8f5; }
        .students-table th { padding: 12px; text-align: left; font-weight: 600; color: #5a7090; text-transform: uppercase; font-size: 11px; letter-spacing: .05em; }
        .students-table td { padding: 12px; border-bottom: 1px solid #f0f6fc; color: #1a3a6b; }
        .students-table tbody tr:hover { background: #f7f9fc; }
        .row-id { font-weight: 600; color: #2e7fc1; }
        .row-name { font-weight: 500; }
        .row-course { background: #eaf4fb; color: #2e7fc1; padding: 3px 8px; border-radius: 4px; display: inline-block; font-size: 11px; font-weight: 600; }
        .row-session { font-weight: 600; color: #1a3a6b; }
        .table-actions { display: flex; gap: 6px; }

        /* Pagination */
        .pagination-wrapper { display: flex; justify-content: space-between; align-items: center; padding: 1rem 1.5rem; border-top: 1px solid #f0f6fc; background: #f7f9fc; }
        .pagination { display: flex; gap: 4px; }
        .pagination a, .pagination span { padding: 6px 10px; border: 1px solid #d0e2f0; border-radius: 6px; font-size: 12px; text-decoration: none; color: #1a3a6b; background: #fff; }
        .pagination a:hover { background: #2e7fc1; color: #fff; border-color: #2e7fc1; }
        .pagination .active { background: #2e7fc1; color: #fff; border-color: #2e7fc1; }
        .pagination .disabled { color: #bbb; cursor: not-allowed; }

        /* Modal */
        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.45); z-index: 1000; align-items: center; justify-content: center; }
        .modal-overlay.active { display: flex; }
        .modal-box { background: #fff; border-radius: 14px; padding: 2rem; width: 100%; max-width: 500px; position: relative; max-height: 90vh; overflow-y: auto; }
        .modal-box h3 { font-size: 16px; font-weight: 600; color: #1a3a6b; margin-bottom: 1.25rem; }
        .modal-close { position: absolute; top: 1rem; right: 1rem; background: none; border: 1px solid #d0e2f0; border-radius: 6px; width: 28px; height: 28px; cursor: pointer; font-size: 13px; color: #5a7090; }
        .modal-close:hover { background: #f7f9fc; }
        .modal-btn-row { display: flex; justify-content: flex-end; gap: 8px; margin-top: 1.5rem; }
        .btn-modal-close { padding: 8px 18px; background: #fff; color: #5a7090; border: 1px solid #d0e2f0; border-radius: 8px; font-size: 13.5px; font-weight: 600; cursor: pointer; }
        .btn-modal-save { padding: 8px 22px; background: #2e7fc1; color: #fff; border: none; border-radius: 8px; font-size: 13.5px; font-weight: 600; cursor: pointer; }
        .btn-modal-save:hover { background: #1a6aaa; }
    </style>
    <title>Students — UC Sit-In Monitor</title>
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
        <h1 class="page-title">Students Information</h1>
        <p class="page-desc">Manage all registered students</p>
    </div>

    <div class="actions-bar">
        <button class="btn-primary" id="addStudentBtn">+ Add Students</button>
        <button class="btn-danger" id="resetSessionBtn">Reset All Session</button>
        <div style="flex: 1;"></div>
        <form method="POST" style="display: flex; gap: 8px; align-items: center;">
            <input type="text" name="search" class="search-box" placeholder="Search student..." value="<?= htmlspecialchars($search_term) ?>">
            <button type="submit" style="padding: 8px 14px; background: #2e7fc1; color: #fff; border: none; border-radius: 8px; font-size: 12px; cursor: pointer; font-weight: 600;">Search</button>
        </form>
        <select class="entries-select" id="entriesSelect" onchange="changeEntries(this.value)">
            <option value="10" <?= $per_page == 10 ? 'selected' : '' ?>>10</option>
            <option value="25" <?= $per_page == 25 ? 'selected' : '' ?>>25</option>
            <option value="50" <?= $per_page == 50 ? 'selected' : '' ?>>50</option>
            <option value="100" <?= $per_page == 100 ? 'selected' : '' ?>>100</option>
        </select>
        <span class="entries-info">entries per page</span>
    </div>

    <div class="table-wrapper">
        <div class="table-container">
            <table class="students-table">
                <thead>
                    <tr>
                        <th>ID Number</th>
                        <th>Name</th>
                        <th>Year Level</th>
                        <th>Course</th>
                        <th>Remaining Session</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $display_students = !empty($search_results) ? $search_results : $students;
                    if (empty($display_students)):
                    ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 2rem; color: #bbb;">No students found.</td>
                        </tr>
                    <?php else: foreach ($display_students as $student): ?>
                        <tr>
                            <td class="row-id"><?= htmlspecialchars($student['student_id']) ?></td>
                            <td class="row-name"><?= htmlspecialchars($student['first_name'] . ' ' . ($student['middle_name'] ? $student['middle_name'][0] . '. ' : '') . $student['last_name']) ?></td>
                            <td><?= htmlspecialchars($student['course_level']) ?></td>
                            <td><span class="row-course"><?= htmlspecialchars($student['course']) ?></span></td>
                            <td class="row-session"><?= htmlspecialchars($student['sessions'] ?? 30) ?></td>
                            <td class="table-actions">
                                <button class="btn-primary btn-sm" onclick="editStudent('<?= htmlspecialchars($student['student_id']) ?>')">Edit</button>
                                <button class="btn-danger btn-sm" onclick="deleteStudent('<?= htmlspecialchars($student['student_id']) ?>')">Delete</button>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>

        <?php if (empty($search_results)): ?>
        <div class="pagination-wrapper">
            <span style="font-size: 12px; color: #8aa0b8;">Showing <?= $offset + 1 ?> to <?= min($offset + $per_page, $total_students) ?> of <?= $total_students ?> entries</span>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=1">« First</a>
                    <a href="?page=<?= $page - 1 ?>">‹ Prev</a>
                <?php else: ?>
                    <span class="disabled">« First</span>
                    <span class="disabled">‹ Prev</span>
                <?php endif; ?>

                <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                    <?php if ($i === $page): ?>
                        <span class="active"><?= $i ?></span>
                    <?php else: ?>
                        <a href="?page=<?= $i ?>"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?= $page + 1 ?>">Next ›</a>
                    <a href="?page=<?= $total_pages ?>">Last »</a>
                <?php else: ?>
                    <span class="disabled">Next ›</span>
                    <span class="disabled">Last »</span>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add/Edit Student Modal -->
<div class="modal-overlay" id="studentModal">
    <div class="modal-box">
        <button class="modal-close" id="closeStudentModal">✕</button>
        <h3 id="modalTitle">Add Student</h3>
        <form action="../process/process_students.php" method="POST">
            <input type="hidden" name="action" id="modalAction" value="add">
            <input type="hidden" name="student_id" id="modalStudentId">

            <div class="field">
                <label>Student ID</label>
                <input type="text" name="student_id_input" id="modalStudentIdInput" required>
            </div>

            <div class="grid2">
                <div class="field">
                    <label>First Name</label>
                    <input type="text" name="first_name" required>
                </div>
                <div class="field">
                    <label>Last Name</label>
                    <input type="text" name="last_name" required>
                </div>
            </div>

            <div class="field">
                <label>Middle Name</label>
                <input type="text" name="middle_name">
            </div>

            <div class="grid2">
                <div class="field">
                    <label>Course</label>
                    <select name="course" required>
                        <option value="">Select a course</option>
                        <option value="BSIT">BS Information Technology</option>
                        <option value="BSCS">BS Computer Science</option>
                        <option value="BSCE">BS Civil Engineering</option>
                        <option value="BSEE">BS Electrical Engineering</option>
                        <option value="BSME">BS Mechanical Engineering</option>
                        <option value="BSBA">BS Business Administration</option>
                        <option value="BSED">BS Education</option>
                        <option value="BSN">BS Nursing</option>
                        <option value="BSA">BS Accountancy</option>
                    </select>
                </div>
                <div class="field">
                    <label>Year Level</label>
                    <input type="number" name="course_level" min="1" max="5" value="1" required>
                </div>
            </div>

            <div class="field">
                <label>Email</label>
                <input type="email" name="email" required>
            </div>

            <div class="field">
                <label>Remaining Sessions</label>
                <input type="number" name="sessions" min="0" value="30" required>
            </div>

            <div class="modal-btn-row">
                <button type="button" class="btn-modal-close" id="closeStudentModal2">Close</button>
                <button type="submit" class="btn-modal-save">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
    const studentModal = document.getElementById('studentModal');
    const addStudentBtn = document.getElementById('addStudentBtn');
    const closeStudentModal = document.getElementById('closeStudentModal');
    const closeStudentModal2 = document.getElementById('closeStudentModal2');

    addStudentBtn.addEventListener('click', () => {
        document.getElementById('modalAction').value = 'add';
        document.getElementById('modalTitle').textContent = 'Add Student';
        document.getElementById('modalStudentId').value = '';
        document.getElementById('modalStudentIdInput').value = '';
        document.querySelector('input[name="first_name"]').value = '';
        document.querySelector('input[name="last_name"]').value = '';
        document.querySelector('input[name="middle_name"]').value = '';
        document.querySelector('select[name="course"]').value = '';
        document.querySelector('input[name="course_level"]').value = '1';
        document.querySelector('input[name="email"]').value = '';
        document.querySelector('input[name="sessions"]').value = '30';
        studentModal.classList.add('active');
    });

    closeStudentModal.addEventListener('click', () => studentModal.classList.remove('active'));
    closeStudentModal2.addEventListener('click', () => studentModal.classList.remove('active'));

    function editStudent(studentId) {
        document.getElementById('modalAction').value = 'edit';
        document.getElementById('modalTitle').textContent = 'Edit Student';
        document.getElementById('modalStudentId').value = studentId;
        
        fetch(`../process/process_students.php?action=get&student_id=${encodeURIComponent(studentId)}`)
            .then(r => r.json())
            .then(data => {
                if (data.error) {
                    alert(data.error);
                    return;
                }
                document.getElementById('modalStudentIdInput').value = data.student_id;
                document.querySelector('input[name="first_name"]').value = data.first_name;
                document.querySelector('input[name="last_name"]').value = data.last_name;
                document.querySelector('input[name="middle_name"]').value = data.middle_name || '';
                document.querySelector('select[name="course"]').value = data.course;
                document.querySelector('input[name="course_level"]').value = data.course_level;
                document.querySelector('input[name="email"]').value = data.email;
                document.querySelector('input[name="sessions"]').value = data.sessions || 30;
                studentModal.classList.add('active');
            });
    }

    function deleteStudent(studentId) {
        if (confirm('Are you sure you want to delete this student? This action cannot be undone.')) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '../process/process_students.php';
            form.innerHTML = `<input type="hidden" name="action" value="delete"><input type="hidden" name="student_id" value="${encodeURIComponent(studentId)}">`;
            document.body.appendChild(form);
            form.submit();
        }
    }

    document.getElementById('resetSessionBtn').addEventListener('click', () => {
        if (confirm('Are you sure you want to reset all students\' sessions to 30? This action cannot be undone.')) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '../process/process_students.php';
            form.innerHTML = `<input type="hidden" name="action" value="reset_all">`;
            document.body.appendChild(form);
            form.submit();
        }
    });

    function changeEntries(value) {
        window.location.href = `?page=1`;
    }

    // Search functionality
    document.getElementById('openSearch').addEventListener('click', e => {
        e.preventDefault();
        window.location.href = 'search.php';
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
