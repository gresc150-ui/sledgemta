<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Érvénytelen kérés.']);
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if ($username === '' || $password === '') {
    echo json_encode(['success' => false, 'error' => 'Add meg a felhasználónevet és a jelszót.']);
    exit;
}

require __DIR__ . '/../config.php';

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET,
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Adatbázis kapcsolat hiba.']);
    exit;
}

$stmt = $pdo->prepare('SELECT accountId, username, password, suspended FROM accounts WHERE username = ? LIMIT 1');
$stmt->execute([$username]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$row) {
    echo json_encode(['success' => false, 'error' => 'Hibás felhasználónév vagy jelszó.']);
    exit;
}

if ((int) $row['suspended'] !== 0) {
    echo json_encode(['success' => false, 'error' => 'A fiók felfüggesztve.']);
    exit;
}

if (!password_verify($password, $row['password'])) {
    echo json_encode(['success' => false, 'error' => 'Hibás felhasználónév vagy jelszó.']);
    exit;
}

$_SESSION['accountId'] = (int) $row['accountId'];
$_SESSION['username'] = $row['username'];
$_SESSION['last_activity'] = time();

echo json_encode(['success' => true, 'redirect' => 'ucp.php', 'lifetime' => 600]);
