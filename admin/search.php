<?php
session_start();
if (!isset($_SESSION['student_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}
require_once '../db/db.php';
$current_page = basename($_SERVER['PHP_SELF']);

$error_message = '';
$student_data = null;
$verified_student_id = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = isset($_POST['student_id']) ? trim($_POST['student_id']) : '';
    
    if (!empty($student_id)) {
        // Check if student exists in database
        $stmt = $pdo->prepare("SELECT student_id, first_name, last_name FROM students WHERE student_id = ?");
        $stmt->execute([$student_id]);
        $student_data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$student_data) {
            $error_message = "Student not found.";
        } else {
            $verified_student_id = $student_id;
            
            // Check for reservations
            $stmt = $pdo->prepare("
                SELECT r.id, r.lab, r.computer_number, r.computer_id, r.programming_language
                FROM reservations r
                WHERE r.student_id = ? AND r.status = 'accepted' AND r.reservation_date = CURRENT_DATE
                ORDER BY r.created_at DESC LIMIT 1
            ");
            $stmt->execute([$verified_student_id]);
            $active_reservation = $stmt->fetch(PDO::FETCH_ASSOC);
        }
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
        
        .search-container { background: #fff; border: 1px solid #dce8f5; border-radius: 14px; padding: 2rem; margin-bottom: 2rem; }
        .search-form { display: flex; gap: 10px; margin-bottom: 1.5rem; }
        .search-input-field { flex: 1; }
        .search-input-field input { width: 100%; border: 1px solid #d0e2f0; border-radius: 8px; padding: 10px 14px; font-size: 14px; color: #1a3a6b; }
        .search-input-field input:focus { outline: none; border-color: #2e7fc1; box-shadow: 0 0 0 3px rgba(46,127,193,.1); }
        .btn-search { padding: 10px 24px; background: #2e7fc1; color: #fff; border: none; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; }
        .btn-search:hover { background: #276ba3; }
    </style>
    <title>Search Student — UC Sit-In Monitor</title>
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
        <h1 class="page-title">Search Student</h1>
        <p class="page-desc">Enter a student ID to locate and manage their sit-in records</p>
    </div>

    <div class="search-container">
        <form method="POST" class="search-form">
            <div class="search-input-field">
                <input type="text" name="student_id" placeholder="Enter student ID..." autofocus required>
            </div>
            <button type="submit" class="btn-search">Search</button>
        </form>
        <?php if (!empty($error_message)): ?>
            <div style="color: #dc3545; font-size: 13px; text-align: center; padding: 10px; background: #f8d7da; border-radius: 8px; border: 1px solid #f5c6cb;">
                <?= htmlspecialchars($error_message) ?>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($verified_student_id): ?>
        <!-- Sit-in Form -->
        <div style="background: #fff; border: 1px solid #dce8f5; border-radius: 14px; padding: 2rem; margin-top: 2rem;">
            <h2 style="font-size: 18px; font-weight: 600; color: #1a3a6b; margin-bottom: 1.5rem;">Sit-in Details for <?= htmlspecialchars($student_data['first_name'] . ' ' . $student_data['last_name']) ?></h2>
            
            <?php if (isset($active_reservation) && $active_reservation): ?>
                <div style="background: #d4edda; color: #155724; padding: 1.25rem; border-radius: 10px; margin-bottom: 2rem; border-left: 5px solid #28a745; display: flex; align-items: center; gap: 15px;">
                    <div style="font-size: 24px;">📅</div>
                    <div>
                        <div style="font-weight: 700; font-size: 14px;">Reservation Detected!</div>
                        <div style="font-size: 13px; opacity: 0.9;">This student has an accepted reservation for <strong>Lab <?= htmlspecialchars($active_reservation['lab']) ?></strong>, <strong>PC #<?= htmlspecialchars($active_reservation['computer_number']) ?></strong> today.</div>
                    </div>
                </div>
            <?php endif; ?>

            <form id="sitinForm" method="POST" action="../process/process_sitin.php" style="max-width: 500px;" 
                  data-res-lab="<?= $active_reservation['lab'] ?? '' ?>" 
                  data-res-pc-id="<?= $active_reservation['computer_id'] ?? '' ?>"
                  data-res-lang="<?= $active_reservation['programming_language'] ?? '' ?>">
                <input type="hidden" name="student_id" value="<?= htmlspecialchars($verified_student_id) ?>">
                
                <div style="margin-bottom: 1.5rem;">
                    <label style="display: block; font-weight: 600; color: #5a7090; font-size: 13px; margin-bottom: 6px;">Programming Language *</label>
                    <select name="programming_language" required style="width: 100%; border: 1px solid #d0e2f0; border-radius: 8px; padding: 10px; font-size: 13px; color: #1a3a6b;">
                        <option value="">-- Select Language --</option>
                        <option value="C#">C#</option>
                        <option value="C">C</option>
                        <option value="Java">Java</option>
                        <option value="ASP.Net">ASP.Net</option>
                        <option value="PHP">PHP</option>
                    </select>
                </div>

                <div style="margin-bottom: 1.5rem;">
                    <label style="display: block; font-weight: 600; color: #5a7090; font-size: 13px; margin-bottom: 6px;">Lab *</label>
                    <select name="lab" class="lab-select" required style="width: 100%; border: 1px solid #d0e2f0; border-radius: 8px; padding: 10px; font-size: 13px; color: #1a3a6b;">
                        <option value="">-- Select Lab --</option>
                        <option value="524">Lab 524</option>
                        <option value="526">Lab 526</option>
                        <option value="530">Lab 530</option>
                        <option value="542">Lab 542</option>
                        <option value="544">Lab 544</option>
                    </select>
                </div>

                <div style="margin-bottom: 1.5rem;">
                    <label style="display: block; font-weight: 600; color: #5a7090; font-size: 13px; margin-bottom: 6px;">Computer (Optional)</label>
                    <select name="computer_id" id="sitin_computer_id_search" style="width: 100%; border: 1px solid #d0e2f0; border-radius: 8px; padding: 10px; font-size: 13px; color: #1a3a6b;">
                        <option value="">Assign no specific computer</option>
                    </select>
                </div>

                <div style="display: flex; gap: 10px;">
                    <button type="submit" style="flex: 1; padding: 10px 16px; background: #28a745; color: #fff; border: none; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer;">Sit In</button>
                    <button type="reset" onclick="window.location.reload()" style="flex: 1; padding: 10px 16px; background: #6c757d; color: #fff; border: none; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer;">Cancel</button>
                </div>
            </form>
        </div>
    <?php endif; ?>
</div>

<script src="../static/js/bootstrap.bundle.min.js"></script>
<script>
    const sitinForm = document.getElementById('sitinForm');
    const labSelect = document.querySelector('[name="lab"]');
    const computerSelect = document.getElementById('sitin_computer_id_search');
    const langSelect = document.querySelector('[name="programming_language"]');

    function loadComputers(lab, selectedPcId = null) {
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
                        const isSelected = selectedPcId && parseInt(comp.id) === parseInt(selectedPcId);
                        html += `<option value="${comp.id}" ${isSelected ? 'selected' : ''}>PC ${comp.computer_number} (${comp.status})</option>`;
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
    }

    // Load computers when lab is selected
    labSelect?.addEventListener('change', function() {
        loadComputers(this.value);
    });

    // Handle Reservation Auto-fill
    document.addEventListener('DOMContentLoaded', () => {
        if (sitinForm) {
            const resLab = sitinForm.getAttribute('data-res-lab');
            const resPcId = sitinForm.getAttribute('data-res-pc-id');
            const resLang = sitinForm.getAttribute('data-res-lang');

            if (resLab) {
                labSelect.value = resLab;
                loadComputers(resLab, resPcId);
            }
            if (resLang) {
                // Try to find matching language in dropdown
                const options = langSelect.options;
                for (let i = 0; i < options.length; i++) {
                    if (options[i].value.toLowerCase() === resLang.toLowerCase()) {
                        langSelect.selectedIndex = i;
                        break;
                    }
                }
            }
        }
    });
</script>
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
