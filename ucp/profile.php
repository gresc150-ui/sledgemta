<?php
session_start();

$SESSION_LIFETIME = 600;
$now = time();

if (empty($_SESSION['accountId']) || empty($_SESSION['username'])) {
    header('Location: ucp.html');
    exit;
}

$remainingSeconds = $SESSION_LIFETIME;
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
    $remainingSeconds = max(0, $SESSION_LIFETIME - $elapsed);
}

$_SESSION['last_activity'] = $now;

require __DIR__ . '/../config.php';
require_once 'levels.php';

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET,
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    die("Adatbázis hiba!");
}

$sessionAccountId = (int)$_SESSION['accountId'];
$stmtAdmin = $pdo->prepare('SELECT adminLevel FROM accounts WHERE accountId = ? LIMIT 1');
$stmtAdmin->execute([$sessionAccountId]);
$sessionUser = $stmtAdmin->fetch(PDO::FETCH_ASSOC);
$isAdmin = $sessionUser && (int)$sessionUser['adminLevel'] >= 1;

$accountId = $sessionAccountId;
$isAdminViewing = false;

if (isset($_GET['view_accountId']) && $isAdmin) {
    $accountId = (int)$_GET['view_accountId'];
    $isAdminViewing = true;
}

function format_datetime_hu(?int $timestamp): string {
    if (empty($timestamp)) {
        return 'Nincs adat';
    }
    return date('Y. m. d. H:i', $timestamp);
}

function mask_email(string $email): string {
    $atPos = strpos($email, '@');
    if ($atPos === false) {
        return $email;
    }
    $name = substr($email, 0, $atPos);
    $domain = substr($email, $atPos);
    if (strlen($name) <= 3) {
        return str_repeat('*', strlen($name)) . $domain;
    }
    return substr($name, 0, 3) . '***' . $domain;
}

function format_number(int $value): string {
    return number_format($value, 0, ',', ' ');
}

function getAdminTitle($level) {
    $titles = [
        12 => ['title' => 'Tulajdonos', 'color' => 'var(--seelred)', 'icon' => 'fa-crown'],
        11 => ['title' => 'Fejlesztő', 'color' => 'var(--seelblue)', 'icon' => 'fa-code'],
        10 => ['title' => 'Supporter', 'color' => '#43dfce', 'icon' => 'fa-hands-helping'],
        9 => ['title' => 'SysEngineer', 'color' => 'var(--seelblue-second)', 'icon' => 'fa-server'],
        8 => ['title' => 'Manager', 'color' => 'var(--seelgreen-second)', 'icon' => 'fa-tasks'],
        7 => ['title' => 'SzuperAdmin', 'color' => 'var(--seelorange)', 'icon' => 'fa-shield-halved'],
        6 => ['title' => 'FőAdmin', 'color' => 'var(--seelyellow)', 'icon' => 'fa-star'],
    ];

    if (isset($titles[$level])) {
        return $titles[$level];
    } elseif ($level > 0) {
        return ['title' => 'Admin ' . $level, 'color' => 'var(--seelgreen)', 'icon' => 'fa-user-shield'];
    }
    return ['title' => 'N/A', 'color' => 'var(--seellightgrey)', 'icon' => 'fa-user'];
}

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET,
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    $pdo = null;
}

$usernameRaw = $_SESSION['username'];
$username = htmlspecialchars($usernameRaw, ENT_QUOTES, 'UTF-8');

$account = null;
$character = null;
$bans = [];
$adminJails = [];
$kicks = [];
$serialChanges = [];

if ($pdo) {
    $stmt = $pdo->prepare('SELECT accountId, username, email, premiumPoints, lastOnline, serial, adminLevel, osvenyPrio, online, registeredAt, avatarShape, avatarZoom, avatarPosX, avatarPosY FROM accounts WHERE accountId = ? LIMIT 1');
    $stmt->execute([$accountId]);
    $account = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

    if ($account && $isAdminViewing) {
        $username = htmlspecialchars($account['username'], ENT_QUOTES, 'UTF-8');
    }

    $stmtChar = $pdo->prepare('SELECT characterId, name, money, bankMoney, playedMinutes, coins, lastNameChange, skin, UNIX_TIMESTAMP(lastOnline) AS lastOnlineTs FROM characters WHERE accountId = ? ORDER BY lastOnline DESC LIMIT 1');
    $stmtChar->execute([$accountId]);
    $character = $stmtChar->fetch(PDO::FETCH_ASSOC) ?: null;

    $stmtBans = $pdo->prepare('SELECT banTimestamp, adminName, banReason, expireTimestamp FROM bans WHERE playerAccountId = ? ORDER BY banTimestamp DESC LIMIT 10');
    $stmtBans->execute([$accountId]);
    $bans = $stmtBans->fetchAll(PDO::FETCH_ASSOC);

    $stmtJails = $pdo->prepare('SELECT jailTime, JailTimer, adminName, jailReason, jailDuration, inActive FROM jails WHERE accountIdentity = ? ORDER BY jailTime DESC LIMIT 10');
    $stmtJails->execute([$accountId]);
    $adminJails = $stmtJails->fetchAll(PDO::FETCH_ASSOC);

    if ($account && !empty($account['serial'])) {
        $stmtKicks = $pdo->prepare('SELECT kickTimestamp, adminName, kickReason FROM kicks WHERE serial = ? ORDER BY kickTimestamp DESC LIMIT 10');
        $stmtKicks->execute([$account['serial']]);
        $kicks = $stmtKicks->fetchAll(PDO::FETCH_ASSOC);
    }

    $serialChanges = [];
    $stmtSerialChanges = $pdo->prepare('SELECT id, oldSerial, newSerial, reason, status, adminName, requestDate, approvalDate FROM serial_changes WHERE accountId = ? ORDER BY requestDate DESC LIMIT 10');
    $stmtSerialChanges->execute([$accountId]);
    $serialChanges = $stmtSerialChanges->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>XINE-GAME - Profil</title>
    <meta name="description" content="XineMTA felhasználói profil oldal.">
    <link rel="stylesheet" href="../assets/style.css">
    <link rel="icon" type="image/png" href="../servers/4.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php if (isset($_SESSION['profile_error'])): ?>
        <div class="notification notification-error">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo htmlspecialchars($_SESSION['profile_error'], ENT_QUOTES, 'UTF-8'); ?>
        </div>
        <?php unset($_SESSION['profile_error']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['profile_success'])): ?>
        <div class="notification notification-success">
            <i class="fas fa-check-circle"></i>
            <?php echo htmlspecialchars($_SESSION['profile_success'], ENT_QUOTES, 'UTF-8'); ?>
        </div>
        <?php unset($_SESSION['profile_success']); ?>
    <?php endif; ?>
    <?php if (isset($_SESSION['serial_error'])): ?>
        <div class="notification notification-error">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo htmlspecialchars($_SESSION['serial_error'], ENT_QUOTES, 'UTF-8'); ?>
        </div>
        <?php unset($_SESSION['serial_error']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['serial_success'])): ?>
        <div class="notification notification-success">
            <i class="fas fa-check-circle"></i>
            <?php echo htmlspecialchars($_SESSION['serial_success'], ENT_QUOTES, 'UTF-8'); ?>
        </div>
        <?php unset($_SESSION['serial_success']); ?>
    <?php endif; ?>

    <header id="navbar">
        <div class="container nav-container">
            <div class="nav-left">
                <a href="ucp.php<?php echo $isAdminViewing ? '?view_accountId='.$accountId : ''; ?>" class="nav-brand-container">
                    <img src="../servers/4.png" alt="Logo" class="nav-logo">
                </a>
            </div>
            <div class="nav-center"></div>
            <nav class="nav-right">
                <ul class="nav-links">
                    <li><a href="ucp.php#social"><i class="fas fa-users"></i> Közösség</a></li>
                    <li><a href="https://multitheftauto.com/" class="nav-btn btn-download"><i class="fas fa-download"></i> XINEMTA LETÖLTÉSE</a></li>
                    <li class="nav-user-item" id="nav-user-item">
                        <?php
                            $navAvatarPath = '../bg/default.png';
                            foreach (['png', 'jpg', 'jpeg', 'gif', 'webp'] as $ext) {
                                if (file_exists(__DIR__ . '/../bg/avatars/' . $accountId . '.' . $ext)) {
                                    $navAvatarPath = '../bg/avatars/' . $accountId . '.' . $ext;
                                    break;
                                }
                            }
                            $navBorderRadius = ($account['avatarShape'] ?? 'circle') === 'square' ? '4px' : '50%';
                        ?>
                        <button type="button" class="nav-user-toggle" id="nav-user-toggle" style="display: flex; align-items: center; gap: 8px;">
                            <div style="width: 24px; height: 24px; border-radius: <?php echo $navBorderRadius; ?>; overflow: hidden; background: var(--seelgrey3); flex-shrink: 0;">
                                <img src="<?php echo $navAvatarPath; ?>?t=<?php echo time(); ?>" style="width: 100%; height: 100%; object-fit: cover; object-position: <?php echo ($account['avatarPosX'] ?? 50); ?>% <?php echo ($account['avatarPosY'] ?? 50); ?>%; transform: scale(<?php echo ($account['avatarZoom'] ?? 1.0); ?>);">
                            </div>
                            <span id="nav-user-label"><?php echo $username; ?> (10:00)</span>
                            <i class="fas fa-chevron-down nav-user-caret"></i>
                        </button>
                            <div class="nav-user-dropdown" id="nav-user-dropdown">
                                <a href="profile.php<?php echo $isAdminViewing ? '?view_accountId='.$accountId : ''; ?>" class="nav-user-link">Profilom</a>
                                <a href="javascript:void(0)" class="nav-user-link" onclick="openCropper()">Avatar szerkesztése</a>
                                <a href="javascript:void(0)" class="nav-user-link" onclick="document.getElementById('avatar-upload-input').click();">Profilkép módosítás</a>
                            <form action="upload_avatar.php" method="POST" enctype="multipart/form-data" id="avatar-upload-form" style="display: none;">
                                <input type="file" name="avatar" id="avatar-upload-input" accept="image/*" onchange="handleFileSelect(this)">
                                <input type="hidden" name="avatarShape" id="hidden-avatarShape">
                                <input type="hidden" name="avatarZoom" id="hidden-avatarZoom">
                                <input type="hidden" name="avatarPosX" id="hidden-avatarPosX">
                                <input type="hidden" name="avatarPosY" id="hidden-avatarPosY">
                            </form>
                            <div class="nav-user-separator"></div>
                            <a href="javascript:void(0)" class="nav-user-link" id="trigger-serial-modal">Serial váltás</a>
                            <?php if ($account && (int)$account['adminLevel'] >= 1): ?>
                            <div class="nav-user-separator"></div>
                            <a href="../admin/index.php" class="nav-user-link" style="color: #ff9800;"><i class="fas fa-hammer"></i> Admin Center</a>
                            <?php endif; ?>
                            <div class="nav-user-separator"></div>
                            <a href="logout.php" class="nav-user-link nav-user-logout">
                                <i class="fas fa-sign-out-alt"></i> Kijelentkezés
                            </a>
                        </div>
                    </li>
                </ul>
                <div class="mobile-menu-btn"><i class="fas fa-bars"></i></div>
            </nav>
        </div>
    </header>

    <?php if ($isAdminViewing): ?>
    <div style="background: var(--seelorange); color: white; text-align: center; padding: 10px; font-weight: 700; position: sticky; top: 0; z-index: 1001; box-shadow: 0 2px 10px rgba(0,0,0,0.3);">
        <i class="fas fa-user-shield"></i> ADMIN NÉZET: Éppen egy másik felhasználó profilját tekinted meg (ID: #<?php echo $accountId; ?>)
        <a href="../admin/index.php?p=players" style="margin-left: 20px; color: white; text-decoration: underline; font-size: 0.8rem;">Vissza a kereséshez</a>
    </div>
    <?php endif; ?>

    <div class="ucp-top-bg"></div>

    <section class="profile-page">
        <div class="container">
            <h1 class="profile-title"><?php echo $username; ?> profilja</h1>
            <p class="profile-subtitle">AccountID: <?php echo $account ? (int) $account['accountId'] : $accountId; ?></p>

            <div class="profile-layout">
                <div class="profile-left">
                    <!-- Általános információk kártya -->
                    <div class="ucp-profile-card">
                        <div class="ucp-card-header-slim">
                            <h3>Általános információk</h3>
                        </div>
                        <div class="ucp-card-body-premium">
                            <div class="profile-info-row">
                                <span class="info-label">Felhasználónév:</span>
                                <span class="info-badge-value badge-username"><?php echo $username; ?></span>
                            </div>
                            <div class="profile-info-row">
                                <span class="info-label">Account ID:</span>
                                <span class="info-badge-value badge-accountid"><?php echo $account ? (int)$account['accountId'] : $accountId; ?></span>
                            </div>
                            <div class="profile-info-row">
                                <span class="info-label">E-mail cím:</span>
                                <span class="info-badge-value badge-email"><?php echo $account ? mask_email($account['email']) : 'Nincs adat'; ?></span>
                            </div>
                            <div class="profile-info-row">
                                <span class="info-label">Rang:</span>
                                <?php 
                                    $rankTitle = 'Játékos';
                                    $rankColor = 'var(--seellightgrey)';
                                    $rankIcon = 'fa-user';
                                    if ($account) {
                                        $rankInfo = getAdminTitle((int)$account['adminLevel']);
                                        if ($rankInfo['title'] !== 'N/A') {
                                            $rankTitle = $rankInfo['title'];
                                            $rankColor = $rankInfo['color'];
                                            $rankIcon = $rankInfo['icon'];
                                        }
                                    }
                                ?>
                                <span class="info-badge-value badge-rank" style="color: <?php echo $rankColor; ?>; border-color: <?php echo $rankColor; ?>;">
                                    <i class="fas <?php echo $rankIcon; ?>" style="color: <?php echo $rankColor; ?>;"></i> 
                                    <?php echo $rankTitle; ?>
                                </span>
                            </div>
                            <div class="profile-info-row">
                                <span class="info-label">Prioritás:</span>
                                <span class="info-badge-value badge-priority">
                                    <i class="fas fa-times"></i> 
                                    <?php echo ($account && (int)$account['osvenyPrio'] > 0) ? 'Aktív' : 'Nincs'; ?>
                                </span>
                            </div>
                            <div class="profile-info-row">
                                <span class="info-label">Regisztráció:</span>
                                <span class="info-badge-value badge-date"><?php echo $account && $account['registeredAt'] ? date('Y. m. d.', (int)$account['registeredAt']) : 'Nincs adat'; ?></span>
                            </div>
                            <div class="profile-info-row">
                                <span class="info-label">Utolsó bejelentkezés:</span>
                                <span class="info-badge-value badge-date"><?php echo $account ? date('Y. m. d.', (int)$account['lastOnline']) : 'Nincs adat'; ?></span>
                            </div>
                            <div class="profile-info-row">
                                <span class="info-label">Online állapot:</span>
                                <span class="status-indicator <?php echo ($account && ($account['online'] ?? 'N') === 'Y') ? 'status-online' : 'status-offline'; ?>">
                                    <?php echo ($account && ($account['online'] ?? 'N') === 'Y') ? 'Online' : 'Offline'; ?>
                                </span>
                            </div>

                            <div class="serial-section-premium">
                                <label>Serial:</label>
                                <div class="serial-box-container">
                                    <div class="serial-code-display"><?php echo $account ? htmlspecialchars($account['serial']) : 'Nincs adat'; ?></div>
                                    <button class="btn-copy-serial" onclick="copySerial(this, '<?php echo $account ? htmlspecialchars($account['serial']) : ''; ?>')">
                                        <i class="fas fa-copy"></i> Másolás
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Prioritások kártya -->
                    <div class="ucp-profile-card">
                        <div class="ucp-card-header-slim">
                            <h3>Prioritások</h3>
                        </div>
                        <div class="ucp-card-body-premium center-content">
                            <?php if ($account && (int)$account['osvenyPrio'] > 0): ?>
                                <div class="priority-active">
                                    <i class="fas fa-check-circle"></i>
                                    <span>Aktív prioritásod van!</span>
                                </div>
                            <?php else: ?>
                                <div class="priority-none">
                                    <i class="fas fa-eye-slash"></i>
                                    <span>Nincs aktiválható prioritásod.</span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="profile-right">
                    <?php 
                        $avatarPath = '../bg/default.png';
                        $extensions = ['png', 'jpg', 'jpeg', 'gif', 'webp'];
                        foreach ($extensions as $ext) {
                            if (file_exists(__DIR__ . '/../bg/avatars/' . $accountId . '.' . $ext)) {
                                $avatarPath = '../bg/avatars/' . $accountId . '.' . $ext;
                                break;
                            }
                        }
                        $minutes = $character ? (int) $character['playedMinutes'] : 0;
                        $level = getCharacterLevel($minutes);
                    ?>
                    <?php
                        $borderRadius = ($account['avatarShape'] ?? 'circle') === 'square' ? '12px' : '50%';
                        $zoom = $account['avatarZoom'] ?? 1.0;
                        $posX = $account['avatarPosX'] ?? 50;
                        $posY = $account['avatarPosY'] ?? 50;
                    ?>
                    <a href="character.php<?php echo $isAdminViewing ? '?view_accountId='.$accountId : ''; ?>" class="character-simple-card" style="text-decoration: none;">
                        <div class="avatar-container-main" style="width: 80px; height: 80px; border-radius: <?php echo $borderRadius; ?>; overflow: hidden; border: 3px solid rgba(255,255,255,0.1); flex-shrink: 0; position: relative; cursor: pointer;" onclick="event.preventDefault(); event.stopPropagation(); openCropper();">
                            <img src="<?php echo $avatarPath; ?>?t=<?php echo time(); ?>" alt="Avatar" id="main-avatar-img" 
                                 style="width: 100%; height: 100%; object-fit: cover; object-position: <?php echo $posX; ?>% <?php echo $posY; ?>%; transform: scale(<?php echo $zoom; ?>);">
                            <div class="avatar-edit-overlay" style="position: absolute; inset: 0; background: rgba(0,0,0,0.4); display: flex; align-items: center; justify-content: center; opacity: 0; transition: opacity 0.2s;">
                                <i class="fas fa-pencil-alt" style="color: white; font-size: 1.2rem;"></i>
                            </div>
                        </div>
                        <style> .avatar-container-main:hover .avatar-edit-overlay { opacity: 1 !important; } </style>
                        <div class="character-simple-content">
                            <?php if ($character): ?>
                                <h3 class="char-name"><?php echo htmlspecialchars($character['name'], ENT_QUOTES, 'UTF-8'); ?></h3>
                                <span class="char-level"><i class="fas fa-ribbon"></i> Level <?php echo $level; ?></span>
                            <?php else: ?>
                                <h3 class="char-name">Nincs karakter</h3>
                                <span class="char-level">-</span>
                            <?php endif; ?>
                        </div>
                        <i class="fas fa-chevron-right char-toggle-icon"></i>
                    </a>

                    <?php if (!$isAdminViewing): ?>
                    <div id="avatar-cropper-modal" class="discord-modal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.85); z-index: 2000; align-items: center; justify-content: center;">
                        <div class="discord-modal-content" style="background: #1e1f22; width: 440px; border-radius: 8px; overflow: hidden; box-shadow: 0 8px 16px rgba(0,0,0,0.3); color: #dbdee1; font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;">
                            <div class="discord-modal-header" style="padding: 16px; display: flex; justify-content: space-between; align-items: center;">
                                <h3 style="margin: 0; font-size: 20px; font-weight: 600; color: #f2f3f5;">Kép szerkesztése</h3>
                                <button type="button" onclick="closeCropper()" style="background: none; border: none; color: #b5bac1; cursor: pointer; font-size: 20px;"><i class="fas fa-times"></i></button>
                            </div>

                            <div class="discord-modal-body" style="padding: 0 16px 16px;">
                                <div class="cropper-viewport" style="width: 100%; aspect-ratio: 1 / 1; background: #000; position: relative; overflow: hidden; border-radius: 4px; cursor: move;">
                                    <!-- The Image -->
                                    <img id="cropper-img" src="" style="position: absolute; pointer-events: none; transform-origin: center; transition: none;">
                                    
                                    <!-- The Mask Overlay -->
                                    <div id="cropper-mask" style="position: absolute; inset: 0; border: 40px solid rgba(30, 31, 34, 0.7); pointer-events: none; transition: border-radius 0.2s;">
                                        <div style="width: 100%; height: 100%; border: 2px solid #fff; border-radius: inherit; box-sizing: border-box;"></div>
                                    </div>
                                </div>

                                <div class="cropper-controls" style="margin-top: 24px; padding: 0 16px;">
                                    <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 20px;">
                                        <i class="far fa-image" style="font-size: 14px; color: #b5bac1;"></i>
                                        <input type="range" id="cropper-zoom" min="1" max="3" step="0.01" value="1" style="flex: 1; accent-color: #5865f2; height: 4px; cursor: pointer;">
                                        <i class="far fa-image" style="font-size: 20px; color: #b5bac1;"></i>
                                        <button type="button" onclick="rotateAvatar()" style="background: none; border: none; color: #b5bac1; cursor: pointer; margin-left: 10px;"><i class="fas fa-redo"></i></button>
                                    </div>

                                    <div style="display: flex; gap: 12px; margin-bottom: 20px;">
                                        <button type="button" onclick="toggleCropperShape('circle')" id="btn-shape-circle" class="shape-btn-new active" style="flex: 1; padding: 8px; background: #2b2d31; border: 1px solid #313338; border-radius: 4px; color: #fff; cursor: pointer;">Kör</button>
                                        <button type="button" onclick="toggleCropperShape('square')" id="btn-shape-square" class="shape-btn-new" style="flex: 1; padding: 8px; background: #2b2d31; border: 1px solid #313338; border-radius: 4px; color: #fff; cursor: pointer;">Kocka</button>
                                    </div>
                                </div>
                            </div>

                            <div class="discord-modal-footer" style="padding: 16px; background: #2b2d31; display: flex; justify-content: space-between; align-items: center;">
                                <button type="button" onclick="resetCropper()" style="background: none; border: none; color: #dbdee1; cursor: pointer; font-size: 14px; font-weight: 500;">Visszaállítás</button>
                                <div style="display: flex; gap: 8px;">
                                    <button type="button" onclick="closeCropper()" style="background: none; border: none; color: #fff; cursor: pointer; padding: 10px 24px; font-weight: 500;">Mégse</button>
                                    <button type="button" onclick="applyCropper()" id="apply-cropper-btn" style="background: #5865f2; color: #fff; border: none; border-radius: 3px; padding: 10px 28px; font-weight: 500; cursor: pointer; transition: background 0.2s;">Alkalmazás</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <style>
                        .shape-btn-new.active { border-color: #5865f2 !important; background: rgba(88, 101, 242, 0.1) !important; color: #5865f2 !important; }
                        #apply-cropper-btn:hover { background: #4752c4; }
                    </style>

                    <script>
                        let cropData = {
                            shape: '<?php echo $account['avatarShape'] ?? 'circle'; ?>',
                            zoom: <?php echo $zoom; ?>,
                            posX: <?php echo $posX; ?>,
                            posY: <?php echo $posY; ?>,
                            isDragging: false,
                            startX: 0,
                            startY: 0
                        };

                        function openCropper(imgSrc) {
                            const modal = document.getElementById('avatar-cropper-modal');
                            const img = document.getElementById('cropper-img');
                            img.src = imgSrc || '<?php echo $avatarPath; ?>?t=<?php echo time(); ?>';
                            modal.style.display = 'flex';
                            updateVisuals();
                        }

                        function closeCropper() {
                            document.getElementById('avatar-cropper-modal').style.display = 'none';
                        }

                        function toggleCropperShape(shape) {
                            cropData.shape = shape;
                            document.querySelectorAll('.shape-btn-new').forEach(b => b.classList.remove('active'));
                            document.getElementById('btn-shape-' + shape).classList.add('active');
                            document.getElementById('cropper-mask').style.borderRadius = (shape === 'square' ? '12px' : '50%');
                        }

                        function updateVisuals() {
                            const img = document.getElementById('cropper-img');
                            img.style.transform = `scale(${cropData.zoom})`;
                            img.style.left = `calc(${cropData.posX}% - ${(img.width * cropData.zoom) / 2}px)`;
                            img.style.objectFit = 'cover';
                            img.style.width = '100%';
                            img.style.height = '100%';
                            img.style.objectPosition = `${cropData.posX}% ${cropData.posY}%`;
                            
                            toggleCropperShape(cropData.shape);
                            document.getElementById('cropper-zoom').value = cropData.zoom;
                        }

                        document.getElementById('cropper-zoom').oninput = function() {
                            cropData.zoom = parseFloat(this.value);
                            updateVisuals();
                        };

                        const viewport = document.querySelector('.cropper-viewport');
                        viewport.onmousedown = (e) => {
                            cropData.isDragging = true;
                            cropData.startX = e.clientX;
                            cropData.startY = e.clientY;
                        };
                        window.onmousemove = (e) => {
                            if (!cropData.isDragging) return;
                            const dx = (e.clientX - cropData.startX) / 2;
                            const dy = (e.clientY - cropData.startY) / 2;
                            cropData.posX = Math.max(0, Math.min(100, cropData.posX - dx));
                            cropData.posY = Math.max(0, Math.min(100, cropData.posY - dy));
                            cropData.startX = e.clientX;
                            cropData.startY = e.clientY;
                            updateVisuals();
                        };
                        window.onmouseup = () => cropData.isDragging = false;

                        function resetCropper() {
                            cropData.zoom = 1.0;
                            cropData.posX = 50;
                            cropData.posY = 50;
                            cropData.shape = 'circle';
                            updateVisuals();
                        }

                        function handleFileSelect(input) {
                            if (input.files && input.files[0]) {
                                const reader = new FileReader();
                                reader.onload = function(e) {
                                    openCropper(e.target.result);
                                };
                                reader.readAsDataURL(input.files[0]);
                            }
                        }

                        async function applyCropper() {
                            const btn = document.getElementById('apply-cropper-btn');
                            btn.disabled = true;
                            btn.textContent = 'Mentés...';

                            const fileInput = document.getElementById('avatar-upload-input');
                            if (fileInput.files && fileInput.files.length > 0) {
                                document.getElementById('hidden-avatarShape').value = cropData.shape;
                                document.getElementById('hidden-avatarZoom').value = cropData.zoom;
                                document.getElementById('hidden-avatarPosX').value = cropData.posX;
                                document.getElementById('hidden-avatarPosY').value = cropData.posY;
                                document.getElementById('avatar-upload-form').submit();
                                return;
                            }

                            try {
                                const response = await fetch('update_avatar_meta.php', {
                                    method: 'POST',
                                    headers: { 'Content-Type': 'application/json' },
                                    body: JSON.stringify(cropData)
                                });
                                const result = await response.json();
                                if (result.success) {
                                    const mainImg = document.getElementById('main-avatar-img');
                                    mainImg.style.transform = `scale(${cropData.zoom})`;
                                    mainImg.style.objectPosition = `${cropData.posX}% ${cropData.posY}%`;
                                    mainImg.parentElement.style.borderRadius = (cropData.shape === 'square' ? '12px' : '50%');
                                    closeCropper();
                                } else { alert('Hiba: ' + result.message); }
                            } catch (e) { alert('Hiba történt.'); }
                            finally {
                                btn.disabled = false;
                                btn.textContent = 'Alkalmazás';
                            }
                        }

                        document.addEventListener('DOMContentLoaded', () => {
                        });
                    </script>
                    <?php endif; ?>

                    <div class="char-table-section">
                        <h3 class="char-table-title"><i class="fas fa-gavel"></i> Banok (<?php echo count($bans); ?>)</h3>
                        <table class="char-data-table">
                            <thead>
                                <tr>
                                    <th>Dátum</th>
                                    <th>Admin</th>
                                    <th>Indok</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!$bans): ?>
                                    <tr><td colspan="3"><p class="profile-empty"><i class="fas fa-eye-slash"></i> Nincs találat.</p></td></tr>
                                <?php else: ?>
                                    <?php foreach ($bans as $ban): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars(format_datetime_hu((int) $ban['banTimestamp']), ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><?php echo htmlspecialchars($ban['adminName'], ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><?php echo htmlspecialchars($ban['banReason'], ENT_QUOTES, 'UTF-8'); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="char-table-section">
                        <h3 class="char-table-title"><i class="fas fa-lock"></i> Adminjailek (<?php echo count($adminJails); ?>)</h3>
                        <table class="char-data-table">
                            <thead>
                                <tr>
                                    <th>Dátum</th>
                                    <th>Admin</th>
                                    <th>Indok</th>
                                    <th>Büntetés</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!$adminJails): ?>
                                    <tr><td colspan="4"><p class="profile-empty"><i class="fas fa-eye-slash"></i> Nincs találat.</p></td></tr>
                                <?php else: ?>
                                    <?php foreach ($adminJails as $jail): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars(format_datetime_hu((int) $jail['jailTime']), ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><?php echo htmlspecialchars($jail['adminName'], ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><?php echo htmlspecialchars($jail['jailReason'], ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><?php echo (int) $jail['JailTimer']; ?> perc</td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="char-table-section">
                        <h3 class="char-table-title"><i class="fas fa-user-slash"></i> Kickek (<?php echo count($kicks); ?>)</h3>
                        <table class="char-data-table">
                            <thead>
                                <tr>
                                    <th>Dátum</th>
                                    <th>Admin</th>
                                    <th>Indok</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!$kicks): ?>
                                    <tr><td colspan="3"><p class="profile-empty"><i class="fas fa-eye-slash"></i> Nincs találat.</p></td></tr>
                                <?php else: ?>
                                    <?php foreach ($kicks as $kick): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars(format_datetime_hu((int) $kick['kickTimestamp']), ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><?php echo htmlspecialchars($kick['adminName'], ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><?php echo htmlspecialchars($kick['kickReason'], ENT_QUOTES, 'UTF-8'); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="char-table-section">
                        <h3 class="char-table-title"><i class="fas fa-key"></i> Serial váltások (<?php echo count($serialChanges); ?>)</h3>
                        <table class="char-data-table serial-change-table">
                            <thead>
                                <tr>
                                    <th>Dátum</th>
                                    <th>Serial</th>
                                    <th>Állapot</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!$serialChanges): ?>
                                    <tr><td colspan="3"><p class="profile-empty"><i class="fas fa-eye-slash"></i> Nincs találat.</p></td></tr>
                                <?php else: ?>
                                    <?php foreach ($serialChanges as $sc): ?>
                                        <tr class="serial-change-row" data-id="<?php echo (int)$sc['id']; ?>">
                                            <td><?php echo htmlspecialchars(format_datetime_hu((int)$sc['requestDate']), ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><?php echo htmlspecialchars($sc['newSerial'], ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td>
                                                <?php if ($sc['status'] === 'InGame' || $sc['status'] === 'pending'): ?>
                                                    <span class="serial-status-badge serial-status-pending">
                                                        <i class="fas fa-spinner fa-spin"></i> Várakozás
                                                    </span>
                                                <?php elseif ($sc['status'] === 'Jóváhagyva' || $sc['status'] === 'approved'): ?>
                                                    <span class="serial-status-badge serial-status-approved">
                                                        <i class="fas fa-check"></i> Jóváhagyva
                                                    </span>
                                                <?php else: ?>
                                                    <span class="serial-status-badge serial-status-rejected">
                                                        <i class="fas fa-times"></i> Elutasítva
                                                    </span>
                                                <?php endif; ?>
                                                <i class="fas fa-chevron-down serial-expand-icon"></i>
                                            </td>
                                        </tr>
                                        <tr class="serial-change-extra">
                                            <td colspan="3">
                                                <div class="serial-change-details">
                                                    <span class="serial-detail-badge serial-detail-blue">Elbírálva: <?php echo $sc['approvalDate'] ? htmlspecialchars(format_datetime_hu((int)$sc['approvalDate']), ENT_QUOTES, 'UTF-8') : '-'; ?></span>
                                                    <span class="serial-detail-badge serial-detail-green">Admin: <?php echo htmlspecialchars($sc['adminName'] ?: 'Rendszer', ENT_QUOTES, 'UTF-8'); ?></span>
                                                    <?php if ($sc['status'] === 'Jóváhagyva' || $sc['status'] === 'approved'): ?>
                                                        <span class="serial-detail-badge">Életbe lépett: <?php echo $sc['approvalDate'] ? htmlspecialchars(format_datetime_hu((int)$sc['approvalDate']), ENT_QUOTES, 'UTF-8') : '-'; ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                        <div style="text-align: center; padding: 16px; border-top: 1px solid rgba(255, 255, 255, 0.06);">
                            <button type="button" class="serial-request-btn-small" id="serial-request-btn">
                                <i class="fas fa-plus"></i> Serial váltási kérelem írása
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="serial-modal" id="serial-request-modal">
        <div class="serial-modal-content">
            <div class="serial-modal-header">
                <h3>Új serial váltási kérelem</h3>
                <button type="button" class="serial-modal-close" id="serial-modal-close">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="serial-modal-body">
                <form id="serial-request-form" method="POST" action="serial_request.php">
                    <div class="serial-form-group">
                        <label for="serial-new">
                            <i class="fas fa-microchip"></i> Új Serial
                        </label>
                        <input type="text" id="serial-new" name="newSerial" placeholder="Új Serial" required>
                    </div>
                    <div class="serial-form-group">
                        <label for="serial-reason">
                            <i class="fas fa-comment"></i> Indok
                        </label>
                        <input type="text" id="serial-reason" name="reason" placeholder="Indok" required>
                    </div>
                    <button type="submit" class="serial-submit-btn">
                        <i class="fas fa-paper-plane"></i> Elküldés
                    </button>
                </form>
            </div>
        </div>
    </div>

    <footer class="footer-minimal">
        <div class="container">
            <p>© 2026 Minden jog fenntartva!</p>
            <p class="footer-contact"><i class="fas fa-envelope"></i> Kapcsolatfelvétel: <a href="mailto:support@seel-game.hu">support@seel-game.hu</a></p>
        </div>
    </footer>

    <div class="session-modal" id="session-modal" aria-hidden="true">
        <div class="session-modal-card">
            <p class="session-modal-title">
                Figyelem! A munkameneted hamarosan lejár: <span id="session-countdown">01:00</span>
            </p>
            <button type="button" class="session-modal-btn" id="session-continue-btn">
                Munkamenet folytatása
            </button>
        </div>
    </div>

    <script src="../assets/script.js"></script>
    <script>
        (function () {
            var remaining = <?php echo (int) $remainingSeconds; ?>;
            var warnAt = 60;
            var modal = document.getElementById('session-modal');
            var countdownEl = document.getElementById('session-countdown');
            var continueBtn = document.getElementById('session-continue-btn');
            var navLabel = document.getElementById('nav-user-label');
            var baseName = <?php echo json_encode($username); ?>;
            var userItem = document.getElementById('nav-user-item');
            var toggle = document.getElementById('nav-user-toggle');
            var dropdown = document.getElementById('nav-user-dropdown');

            function formatTime(sec) {
                var m = Math.floor(sec / 60);
                var s = sec % 60;
                return (m < 10 ? '0' + m : m) + ':' + (s < 10 ? '0' + s : s);
            }

            function updateNavLabel() {
                if (navLabel) {
                    navLabel.textContent = baseName + ' (' + formatTime(remaining) + ')';
                }
            }

            function showModal() {
                if (!modal) return;
                modal.classList.add('active');
                modal.setAttribute('aria-hidden', 'false');
            }

            function hideModal() {
                if (!modal) return;
                modal.classList.remove('active');
                modal.setAttribute('aria-hidden', 'true');
            }

            function tick() {
                remaining--;
                if (remaining <= 0) {
                    window.location.href = 'ucp.html?session=expired';
                    return;
                }
                updateNavLabel();
                if (remaining <= warnAt) {
                    showModal();
                    if (countdownEl) {
                        countdownEl.textContent = formatTime(remaining);
                    }
                }
            }

            if (remaining > 0) {
                updateNavLabel();
                if (remaining <= warnAt && countdownEl) {
                    showModal();
                    countdownEl.textContent = formatTime(remaining);
                }
                setInterval(tick, 1000);
            }

            if (continueBtn) {
                continueBtn.addEventListener('click', function () {
                    fetch('keepalive.php', { method: 'POST' })
                        .then(function (r) { return r.json(); })
                        .then(function (data) {
                            if (data && data.ok && typeof data.remaining === 'number') {
                                remaining = data.remaining;
                                updateNavLabel();
                                hideModal();
                            } else {
                                window.location.href = 'ucp.html?session=expired';
                            }
                        })
                        .catch(function () {
                            window.location.href = 'ucp.html?session=expired';
                        });
                });
            }

            window.copySerial = function(btn, text) {
                if (!text) return;
                navigator.clipboard.writeText(text).then(function() {
                    var originalHTML = btn.innerHTML;
                    btn.innerHTML = '<i class="fas fa-check"></i> Másolva!';
                    btn.style.borderColor = 'var(--seelgreen)';
                    btn.style.color = 'var(--seelgreen)';
                    setTimeout(function() {
                        btn.innerHTML = originalHTML;
                        btn.style.borderColor = '';
                        btn.style.color = '';
                    }, 2000);
                });
            };

            if (toggle && userItem && dropdown) {
                toggle.addEventListener('click', function (e) {
                    e.stopPropagation();
                    userItem.classList.toggle('open');
                });

                document.addEventListener('click', function () {
                    userItem.classList.remove('open');
                });

                dropdown.addEventListener('click', function (e) {
                    e.stopPropagation();
                });
            }

            document.querySelectorAll('.serial-change-table .serial-change-row').forEach(function (row) {
                row.addEventListener('click', function () {
                    row.classList.toggle('open');
                });
            });

            var serialModal = document.getElementById('serial-request-modal');
            var serialBtn = document.getElementById('serial-request-btn');
            var serialClose = document.getElementById('serial-modal-close');

            if (serialBtn && serialModal) {
                serialBtn.addEventListener('click', function () {
                    serialModal.classList.add('active');
                });
            }

            var navSerialTrigger = document.getElementById('trigger-serial-modal');
            if (navSerialTrigger && serialModal) {
                navSerialTrigger.addEventListener('click', function () {
                    serialModal.classList.add('active');
                });
            }

            var urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('action') === 'serial' && serialModal) {
                serialModal.classList.add('active');
            }

            if (serialClose && serialModal) {
                serialClose.addEventListener('click', function () {
                    serialModal.classList.remove('active');
                });
            }

            if (serialModal) {
                serialModal.addEventListener('click', function (e) {
                    if (e.target === serialModal) {
                        serialModal.classList.remove('active');
                    }
                });
            }
        })();
    </script>
</body>
</html>

