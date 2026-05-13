<?php
/**
 * Database Migration Script
 * Creates the system_settings table if it doesn't exist
 * Run this once to set up the system settings feature
 */

session_start();
if (!isset($_SESSION['student_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once '../db/db.php';

$message = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Create the system_settings table
        $sql = "
            CREATE TABLE IF NOT EXISTS system_settings (
                id INT PRIMARY KEY AUTO_INCREMENT,
                setting_key VARCHAR(100) UNIQUE NOT NULL,
                setting_value VARCHAR(255),
                description TEXT,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_key (setting_key)
            )
        ";
        
        $pdo->exec($sql);
        
        // Insert default settings if they don't exist
        $default_settings = [
            ['reservation_enabled', 'on', 'Enable/disable reservation feature for students'],
            ['sitin_enabled', 'on', 'Enable/disable sit-in feature for students'],
        ];
        
        foreach ($default_settings as $setting) {
            $stmt = $pdo->prepare("
                INSERT IGNORE INTO system_settings (setting_key, setting_value, description)
                VALUES (?, ?, ?)
            ");
            $stmt->execute($setting);
        }
        
        $message = "✓ Database table 'system_settings' created successfully with default settings!";
        $success = true;
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'already exists') !== false) {
            $message = "ℹ Table 'system_settings' already exists.";
            $success = true;
        } else {
            $message = "✗ Error: " . $e->getMessage();
        }
    }
}

// Check if table exists
$table_exists = false;
try {
    $stmt = $pdo->query("DESCRIBE system_settings");
    $table_exists = true;
} catch (Exception $e) {
    $table_exists = false;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Setup — UC Sit-In Monitor</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: #f7f9fc;
            padding: 2rem;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            background: #fff;
            border: 1px solid #dce8f5;
            border-radius: 10px;
            padding: 2rem;
        }
        .title { font-size: 24px; font-weight: 600; color: #1a3a6b; margin-bottom: 1rem; }
        .desc { font-size: 13px; color: #8aa0b8; margin-bottom: 1.5rem; line-height: 1.6; }
        .status { padding: 1rem; border-radius: 6px; margin-bottom: 1.5rem; font-size: 13px; }
        .status.exists { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .status.missing { background: #fff3cd; color: #856404; border: 1px solid #ffeaa7; }
        .btn {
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
        .btn:hover { background: #1a6aaa; }
        .btn:disabled { background: #ccc; cursor: not-allowed; }
        .message { padding: 1rem; border-radius: 6px; margin-top: 1rem; font-size: 13px; }
        .message.success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .message.error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
    </style>
</head>
<body>

<div class="container">
    <h1 class="title">📦 System Settings Setup</h1>
    <p class="desc">This page sets up the necessary database table for system configuration and feature toggles.</p>
    
    <div class="status <?= $table_exists ? 'exists' : 'missing' ?>">
        <?= $table_exists ? '✓ Table exists' : '⚠ Table not found' ?>
    </div>
    
    <?php if ($message): ?>
        <div class="message <?= $success ? 'success' : 'error' ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>
    
    <?php if (!$table_exists): ?>
        <form method="POST">
            <button type="submit" class="btn">Create Database Table</button>
        </form>
    <?php else: ?>
        <form method="GET" action="system_settings.php">
            <button type="submit" class="btn">Go to System Settings</button>
        </form>
    <?php endif; ?>
</div>

</body>
</html>
