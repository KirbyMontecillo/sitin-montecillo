<?php
session_start();
if (!isset($_SESSION['student_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}
require_once '../db/db.php';
$current_page = basename($_SERVER['PHP_SELF']);

$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    $file = $_FILES['csv_file'];
    
    // Validate file
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error_message = "File upload error: " . $file['error'];
    } elseif ($file['type'] !== 'text/csv' && $file['type'] !== 'application/vnd.ms-excel') {
        $error_message = "Invalid file type. Please upload a CSV file.";
    } else {
        // Process CSV file
        $file_contents = file_get_contents($file['tmp_name']);
        $lines = explode("\n", $file_contents);
        
        $imported = 0;
        $skipped = 0;
        $errors = [];
        
        try {
            $pdo->beginTransaction();
            
            // Skip header row if it exists
            $start_row = 0;
            if (!empty($lines[0]) && stripos($lines[0], 'lab') !== false) {
                $start_row = 1;
            }
            
            for ($i = $start_row; $i < count($lines); $i++) {
                $line = trim($lines[$i]);
                
                // Skip empty lines
                if (empty($line)) {
                    continue;
                }
                
                // Parse CSV line
                $data = str_getcsv($line);
                
                if (count($data) < 2) {
                    $errors[] = "Row " . ($i + 1) . ": Insufficient columns";
                    $skipped++;
                    continue;
                }
                
                $lab = trim($data[0]);
                $software = trim($data[1]);
                $version = isset($data[2]) ? trim($data[2]) : null;
                
                // Validate required fields
                if (empty($lab) || empty($software)) {
                    $errors[] = "Row " . ($i + 1) . ": Lab or Software name is empty";
                    $skipped++;
                    continue;
                }
                
                // Insert or update software entry
                try {
                    $stmt = $pdo->prepare("
                        INSERT INTO lab_software (lab, software_name, version)
                        VALUES (?, ?, ?)
                        ON DUPLICATE KEY UPDATE 
                        version = VALUES(version),
                        updated_at = NOW()
                    ");
                    $stmt->execute([$lab, $software, $version]);
                    $imported++;
                } catch (Exception $e) {
                    $errors[] = "Row " . ($i + 1) . ": " . $e->getMessage();
                    $skipped++;
                }
            }
            
            $pdo->commit();
            
            if ($imported > 0) {
                $success_message = "Successfully imported $imported software entries.";
                if ($skipped > 0) {
                    $success_message .= " ($skipped rows skipped due to errors)";
                }
            } else {
                $error_message = "No valid entries were imported.";
            }
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $error_message = "Database error: " . $e->getMessage();
        }
    }
}

// Get current software data by lab
$software_by_lab = [];
try {
    $stmt = $pdo->query("
        SELECT lab, software_name, version, updated_at
        FROM lab_software
        ORDER BY lab, software_name
    ");
    $result = $stmt->fetchAll();
    
    foreach ($result as $row) {
        $lab = $row['lab'];
        if (!isset($software_by_lab[$lab])) {
            $software_by_lab[$lab] = [];
        }
        $software_by_lab[$lab][] = $row;
    }
} catch (Exception $e) {
    // Table might not exist yet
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
        .page-wrapper { padding: 1.5rem 2rem; }
        .page-header { margin-bottom: 2rem; }
        .page-title { font-size: 28px; font-weight: 600; color: #1a3a6b; margin-bottom: 0.5rem; }
        .page-desc { font-size: 13px; color: #8aa0b8; }

        .main-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; }
        
        /* Upload Section */
        .upload-panel { background: #fff; border: 1px solid #dce8f5; border-radius: 10px; padding: 1.5rem; }
        .panel-title { font-size: 16px; font-weight: 600; color: #1a3a6b; margin-bottom: 1.25rem; }
        
        .upload-area { 
            border: 2px dashed #d0e2f0; 
            border-radius: 8px; 
            padding: 2rem; 
            text-align: center; 
            cursor: pointer; 
            transition: all 0.2s;
        }
        .upload-area:hover { border-color: #2e7fc1; background: #f7f9fc; }
        .upload-area.dragover { border-color: #2e7fc1; background: #eaf4fb; }
        
        .upload-icon { font-size: 32px; margin-bottom: 0.5rem; }
        .upload-text { font-size: 13px; color: #5a7090; margin-bottom: 0.5rem; }
        .upload-hint { font-size: 12px; color: #bbb; }
        
        #csvFile { display: none; }
        
        .file-info { 
            background: #f7f9fc; 
            border: 1px solid #dce8f5; 
            border-radius: 6px; 
            padding: 12px; 
            margin-top: 1rem; 
            display: none;
        }
        .file-info.show { display: block; }
        .file-name { font-size: 13px; font-weight: 600; color: #1a3a6b; margin-bottom: 0.5rem; }
        .file-size { font-size: 12px; color: #8aa0b8; }
        
        .btn-upload { 
            margin-top: 1rem; 
            padding: 10px 20px; 
            background: #2e7fc1; 
            color: #fff; 
            border: none; 
            border-radius: 6px; 
            font-size: 13px; 
            font-weight: 600; 
            cursor: pointer;
            width: 100%;
        }
        .btn-upload:hover { background: #1a6aaa; }
        .btn-upload:disabled { background: #ccc; cursor: not-allowed; }
        
        .btn-clear { 
            margin-top: 0.5rem; 
            padding: 8px 16px; 
            background: #fff; 
            color: #5a7090; 
            border: 1px solid #d0e2f0; 
            border-radius: 6px; 
            font-size: 12px; 
            font-weight: 600; 
            cursor: pointer;
            width: 100%;
        }
        .btn-clear:hover { background: #f7f9fc; }
        
        /* Template Download */
        .template-section { margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid #f0f6fc; }
        .template-text { font-size: 12px; color: #8aa0b8; margin-bottom: 0.75rem; }
        .btn-template { 
            padding: 8px 16px; 
            background: #f7f9fc; 
            color: #2e7fc1; 
            border: 1px solid #d0e2f0; 
            border-radius: 6px; 
            font-size: 12px; 
            font-weight: 600; 
            cursor: pointer;
            width: 100%;
        }
        .btn-template:hover { background: #eaf4fb; }
        
        /* Messages */
        .alert { padding: 12px 16px; border-radius: 6px; margin-bottom: 1.5rem; font-size: 13px; }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        
        /* Software List */
        .software-list-panel { background: #fff; border: 1px solid #dce8f5; border-radius: 10px; padding: 1.5rem; }
        .software-list { max-height: 600px; overflow-y: auto; }
        
        .lab-group { margin-bottom: 1.5rem; }
        .lab-group-title { 
            font-size: 13px; 
            font-weight: 600; 
            color: #2e7fc1; 
            text-transform: uppercase; 
            letter-spacing: 0.05em; 
            margin-bottom: 0.75rem; 
            padding-bottom: 0.5rem; 
            border-bottom: 2px solid #eaf4fb;
        }
        
        .software-item { 
            padding: 8px 0; 
            font-size: 13px; 
            color: #1a3a6b; 
            border-bottom: 1px solid #f0f6fc;
        }
        .software-item:last-child { border-bottom: none; }
        
        .software-name { font-weight: 600; }
        .software-version { 
            font-size: 11px; 
            color: #8aa0b8; 
            margin-left: 0.5rem;
        }
        .software-updated { 
            font-size: 11px; 
            color: #bbb;
            display: block;
            margin-top: 2px;
        }
        
        .no-data { text-align: center; padding: 2rem; color: #bbb; font-style: italic; }
        
        @media (max-width: 1024px) {
            .main-grid { grid-template-columns: 1fr; }
        }
    </style>
    <title>Software Import — UC Sit-In Monitor</title>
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
        <h1 class="page-title">Manage Lab Software</h1>
        <p class="page-desc">Upload and manage available software for each laboratory</p>
    </div>

    <?php if ($success_message): ?>
        <div class="alert alert-success">✓ <?= htmlspecialchars($success_message) ?></div>
    <?php endif; ?>

    <?php if ($error_message): ?>
        <div class="alert alert-error">✗ <?= htmlspecialchars($error_message) ?></div>
    <?php endif; ?>

    <div class="main-grid">
        <!-- Upload Section -->
        <div class="upload-panel">
            <div class="panel-title">📤 Import Software List</div>
            <form id="uploadForm" method="POST" enctype="multipart/form-data">
                <div class="upload-area" id="uploadArea">
                    <div class="upload-icon">📁</div>
                    <div class="upload-text">Drag CSV file here or click to browse</div>
                    <div class="upload-hint">Accepted formats: .csv</div>
                </div>
                
                <div class="file-info" id="fileInfo">
                    <div class="file-name" id="fileName"></div>
                    <div class="file-size" id="fileSize"></div>
                </div>

                <input type="file" id="csvFile" name="csv_file" accept=".csv" required>
                
                <button type="submit" class="btn-upload" id="submitBtn" disabled>Import Software Data</button>
                <button type="button" class="btn-clear" id="clearBtn" style="display: none;">Clear</button>

                <div class="template-section">
                    <div class="template-text">Need help? Download CSV template:</div>
                    <button type="button" class="btn-template" onclick="downloadTemplate()">Download CSV Template</button>
                </div>
            </form>
        </div>

        <!-- Current Software List -->
        <div class="software-list-panel">
            <div class="panel-title">📋 Current Software Inventory</div>
            <div class="software-list">
                <?php if (empty($software_by_lab)): ?>
                    <div class="no-data">No software data loaded yet</div>
                <?php else: ?>
                    <?php foreach ($software_by_lab as $lab => $software_list): ?>
                        <div class="lab-group">
                            <div class="lab-group-title">Laboratory <?= htmlspecialchars($lab) ?></div>
                            <?php foreach ($software_list as $soft): ?>
                                <div class="software-item">
                                    <span class="software-name"><?= htmlspecialchars($soft['software_name']) ?></span>
                                    <?php if ($soft['version']): ?>
                                        <span class="software-version">(<?= htmlspecialchars($soft['version']) ?>)</span>
                                    <?php endif; ?>
                                    <span class="software-updated">Updated: <?= date('M d, Y h:i A', strtotime($soft['updated_at'])) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
const uploadArea = document.getElementById('uploadArea');
const csvFile = document.getElementById('csvFile');
const fileInfo = document.getElementById('fileInfo');
const submitBtn = document.getElementById('submitBtn');
const clearBtn = document.getElementById('clearBtn');

// File selection
uploadArea.addEventListener('click', () => csvFile.click());

csvFile.addEventListener('change', (e) => {
    const file = e.target.files[0];
    if (file) {
        document.getElementById('fileName').textContent = '📄 ' + file.name;
        document.getElementById('fileSize').textContent = 'Size: ' + (file.size / 1024).toFixed(2) + ' KB';
        fileInfo.classList.add('show');
        submitBtn.disabled = false;
        clearBtn.style.display = 'block';
    }
});

// Drag and drop
uploadArea.addEventListener('dragover', (e) => {
    e.preventDefault();
    uploadArea.classList.add('dragover');
});

uploadArea.addEventListener('dragleave', () => {
    uploadArea.classList.remove('dragover');
});

uploadArea.addEventListener('drop', (e) => {
    e.preventDefault();
    uploadArea.classList.remove('dragover');
    
    const files = e.dataTransfer.files;
    if (files.length > 0) {
        csvFile.files = files;
        const file = files[0];
        document.getElementById('fileName').textContent = '📄 ' + file.name;
        document.getElementById('fileSize').textContent = 'Size: ' + (file.size / 1024).toFixed(2) + ' KB';
        fileInfo.classList.add('show');
        submitBtn.disabled = false;
        clearBtn.style.display = 'block';
    }
});

// Clear button
clearBtn.addEventListener('click', () => {
    csvFile.value = '';
    fileInfo.classList.remove('show');
    submitBtn.disabled = true;
    clearBtn.style.display = 'none';
});

// Download template
function downloadTemplate() {
    const csv = 'lab,software_name,version\n524,Visual Studio Code,1.88\n524,Python,3.11\n524,Git,2.42\n526,Visual Studio Code,1.88\n526,Java Development Kit,17\n526,IntelliJ IDEA Community,2023.1\n530,Python,3.11\n530,Jupyter Notebook,6.5\n530,Anaconda,2023.03\n542,Microsoft Office,2021\n542,Adobe Photoshop,2024\n544,AutoCAD,2024';
    
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'software_template.csv';
    document.body.appendChild(a);
    a.click();
    window.URL.revokeObjectURL(url);
    document.body.removeChild(a);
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
