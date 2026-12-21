<?php
session_start();

$SESSION_LIFETIME = 600;
$now = time();

if (empty($_SESSION['accountId']) || empty($_SESSION['username'])) {
    header('Location: ucp.html');
    exit;
}

if (!empty($_SESSION['last_activity'])) {
    $elapsed = $now - (int) $_SESSION['last_activity'];
    if ($elapsed > $SESSION_LIFETIME) {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        header('Location: ucp.html?session=expired');
        exit;
    }
}

$_SESSION['last_activity'] = $now;

require __DIR__ . '/../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: profile.php');
    exit;
}

$accountId = (int) $_SESSION['accountId'];
$newSerial = trim($_POST['newSerial'] ?? '');
$reason = trim($_POST['reason'] ?? '');

if (empty($newSerial) || empty($reason)) {
    $_SESSION['serial_error'] = 'Minden mező kitöltése kötelező!';
    header('Location: profile.php');
    exit;
}

if (!preg_match('/^[A-F0-9]{32}$/i', $newSerial)) {
    $_SESSION['serial_error'] = 'Érvénytelen serial formátum! A serialnak 32 karakterből kell állnia (0-9, A-F).';
    header('Location: profile.php');
    exit;
}

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET,
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    $_SESSION['serial_error'] = 'Adatbázis kapcsolódási hiba!';
    header('Location: profile.php');
    exit;
}

$stmtCheck = $pdo->prepare('SELECT accountId FROM accounts WHERE serial = ? LIMIT 1');
$stmtCheck->execute([$newSerial]);
$existingAccount = $stmtCheck->fetch(PDO::FETCH_ASSOC);

if ($existingAccount) {
    $_SESSION['serial_error'] = 'Ez a serial már használatban van egy másik account által!';
    header('Location: profile.php');
    exit;
}

$stmtPending = $pdo->prepare('SELECT id FROM serial_changes WHERE accountId = ? AND status = "InGame" LIMIT 1');
$stmtPending->execute([$accountId]);
$pendingRequest = $stmtPending->fetch(PDO::FETCH_ASSOC);

if ($pendingRequest) {
    $_SESSION['serial_error'] = 'Már van egy függőben lévő serial váltási kérelmed!';
    header('Location: profile.php');
    exit;
}

$stmtAccount = $pdo->prepare('SELECT serial FROM accounts WHERE accountId = ? LIMIT 1');
$stmtAccount->execute([$accountId]);
$account = $stmtAccount->fetch(PDO::FETCH_ASSOC);

if (!$account) {
    $_SESSION['serial_error'] = 'Account nem található!';
    header('Location: profile.php');
    exit;
}

$oldSerial = $account['serial'];

if ($oldSerial === $newSerial) {
    $_SESSION['serial_error'] = 'Az új serial nem lehet ugyanaz, mint a jelenlegi!';
    header('Location: profile.php');
    exit;
}

$stmtInsert = $pdo->prepare('INSERT INTO serial_changes (accountId, oldSerial, newSerial, reason, status, requestDate) VALUES (?, ?, ?, ?, "InGame", ?)');
$stmtInsert->execute([$accountId, $oldSerial, $newSerial, $reason, $now]);

$_SESSION['serial_success'] = 'Serial váltási kérelem sikeresen elküldve!';
header('Location: profile.php');
exit;
