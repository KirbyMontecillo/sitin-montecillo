<?php
require_once 'db/db.php';

try {
    $labs = [
        '524' => 50,
        '526' => 50,
        '530' => 50,
        '542' => 50,
        '544' => 50
    ];

    $inserted = 0;
    
    foreach ($labs as $lab => $count) {
        for ($i = 1; $i <= $count; $i++) {
            $stmt = $pdo->prepare("
                INSERT IGNORE INTO computers (lab, computer_number, status)
                VALUES (?, ?, 'available')
            ");
            $stmt->execute([$lab, $i]);
            $inserted += $stmt->rowCount();
        }
    }

    echo "✓ Successfully seeded " . $inserted . " computers into the database!";
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage();
}
?>
