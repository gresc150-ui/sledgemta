<?php
session_start();
require __DIR__ . '/../config.php';

if (empty($_SESSION['accountId'])) {
    header('Location: ../ucp/ucp.html');
    exit;
}

$accountId = (int)$_SESSION['accountId'];
$uploadDir = __DIR__ . '/../bg/avatars/';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['avatar'])) {
    $file = $_FILES['avatar'];

    if ($file['error'] === UPLOAD_ERR_OK) {
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (in_array($mimeType, $allowedTypes)) {
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $newFileName = $accountId . '.png';

            $existingFiles = glob($uploadDir . $accountId . '.*');
            foreach ($existingFiles as $existing) {
                unlink($existing);
            }

            $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                $extension = 'png';
            }

            $destination = $uploadDir . $accountId . '.' . $extension;

            if (move_uploaded_file($file['tmp_name'], $destination)) {
                try {
                    $pdo = new PDO(
                        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET,
                        DB_USER,
                        DB_PASS,
                        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
                    );

                    $shape = $_POST['avatarShape'] ?? 'circle';
                    $zoom = (float)($_POST['avatarZoom'] ?? 1.0);
                    $posX = (int)($_POST['avatarPosX'] ?? 50);
                    $posY = (int)($_POST['avatarPosY'] ?? 50);

                    $stmtMeta = $pdo->prepare('UPDATE accounts SET avatarShape = ?, avatarZoom = ?, avatarPosX = ?, avatarPosY = ? WHERE accountId = ?');
                    $stmtMeta->execute([$shape, $zoom, $posX, $posY, $accountId]);

                    $_SESSION['profile_success'] = 'Profilkép és beállítások sikeresen frissítve!';
                } catch (PDOException $e) {
                    $_SESSION['profile_success'] = 'Profilkép feltöltve, de a beállítások mentése sikertelen volt.';
                }
            } else {
                $_SESSION['profile_error'] = 'Hiba történt a fájl mentésekor.';
            }
        } else {
            $_SESSION['profile_error'] = 'Érvénytelen fájlformátum. Csak JPG, PNG, GIF és WEBP engedélyezett.';
        }
    } else {
        $_SESSION['profile_error'] = 'Hiba történt a feltöltés során.';
    }
}

header('Location: profile.php');
exit;
