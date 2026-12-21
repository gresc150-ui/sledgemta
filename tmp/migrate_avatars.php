<?php
require __DIR__ . '/../config.php';

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET,
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $sql = "ALTER TABLE accounts 
            ADD COLUMN IF NOT EXISTS avatarShape VARCHAR(10) DEFAULT 'circle',
            ADD COLUMN IF NOT EXISTS avatarZoom FLOAT DEFAULT 1.0,
            ADD COLUMN IF NOT EXISTS avatarPosX INT DEFAULT 50,
            ADD COLUMN IF NOT EXISTS avatarPosY INT DEFAULT 50";
    
    $pdo->exec($sql);
    echo "Migration successful: Added avatar customization columns.\n";
} catch (PDOException $e) {
    if ($e->getCode() == '42S21') {
        echo "Columns already exist.\n";
    } else {
        echo "Migration failed: " . $e->getMessage() . "\n";
    }
}
?>
