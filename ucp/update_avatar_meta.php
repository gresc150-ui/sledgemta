<?php
session_start();
require __DIR__ . '/../config.php';

if (empty($_SESSION['accountId'])) {
    echo json_encode(['success' => false, 'message' => 'Nincs bejelentkezve']);
    exit;
}

$accountId = (int)$_SESSION['accountId'];
$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    echo json_encode(['success' => false, 'message' => 'Érvénytelen adatok']);
    exit;
}

$shape = in_array($data['shape'], ['circle', 'square']) ? $data['shape'] : 'circle';
$zoom = (float)$data['zoom'];
$posX = (int)$data['posX'];
$posY = (int)$data['posY'];

$zoom = max(1.0, min(3.0, $zoom));
$posX = max(0, min(100, $posX));
$posY = max(0, min(100, $posY));

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET,
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $stmt = $pdo->prepare('UPDATE accounts SET avatarShape = ?, avatarZoom = ?, avatarPosX = ?, avatarPosY = ? WHERE accountId = ?');
    $stmt->execute([$shape, $zoom, $posX, $posY, $accountId]);

    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Adatbázis hiba: ' . $e->getMessage()]);
}
?>
