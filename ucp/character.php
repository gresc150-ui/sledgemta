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

require_once __DIR__ . '/../config.php';
require_once 'levels.php';

function format_datetime_hu(?int $timestamp): string {
    if (empty($timestamp)) return 'Nincs adat';
    return date('Y. m. d. H:i', $timestamp);
}
function format_number(int $value): string {
    return number_format($value, 0, ',', ' ');
}

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET,
        DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) { $pdo = null; }

$sessionAccountId = (int) $_SESSION['accountId'];
$usernameRaw = $_SESSION['username'];
$username = htmlspecialchars($usernameRaw, ENT_QUOTES, 'UTF-8');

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

$account = null;
$character = null;
$factions = [];
$vehicles = [];
$interiors = [];

if ($pdo) {
    $stmt = $pdo->prepare('SELECT accountId, username, adminLevel, premiumPoints, avatarShape, avatarZoom, avatarPosX, avatarPosY FROM accounts WHERE accountId = ? LIMIT 1');
    $stmt->execute([$accountId]);
    $account = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

    if ($account && $isAdminViewing) {
        $username = htmlspecialchars($account['username'], ENT_QUOTES, 'UTF-8');
    }

    $stmtChar = $pdo->prepare('SELECT characterId, name, money, bankMoney, playedMinutes, coins, skin, health, armor, hunger, thirst, vehiclesSlot, interiorsSlot, skills, UNIX_TIMESTAMP(lastOnline) AS lastOnlineTs FROM characters WHERE accountId = ? ORDER BY lastOnline DESC LIMIT 1');
    $stmtChar->execute([$accountId]);
    $character = $stmtChar->fetch(PDO::FETCH_ASSOC) ?: null;

    if ($character) {
        $charId = (int) $character['characterId'];

        $stmtFactions = $pdo->prepare('SELECT gm.rank, gm.isLeader, g.groupPrefix, g.rankNames FROM groupmembers gm JOIN groups g ON gm.groupPrefix = g.groupPrefix WHERE gm.characterId = ?');
        $stmtFactions->execute([$charId]);
        $factions = $stmtFactions->fetchAll(PDO::FETCH_ASSOC);

        $stmtVehicles = $pdo->prepare('SELECT dbID, modelId, plate, health, impounded FROM vehicles WHERE characterId = ?');
        $stmtVehicles->execute([$charId]);
        $vehicles = $stmtVehicles->fetchAll(PDO::FETCH_ASSOC);

        $stmtInteriors = $pdo->prepare("SELECT interiorId, name, type, zone FROM interiors WHERE ownerType = 'player' AND owner = ? AND rentTime = 0");
        $stmtInteriors->execute([(string)$charId]);
        $interiors = $stmtInteriors->fetchAll(PDO::FETCH_ASSOC);

        $rentals = [];

        $stmtRentals = $pdo->prepare("SELECT interiorId, name, type, zone, rentTime FROM interiors WHERE ownerType = 'player' AND owner = ? AND rentTime > 0");
        $stmtRentals->execute([(string)$charId]);
        foreach ($stmtRentals->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $rentals[] = [
                'id' => $r['interiorId'],
                'name' => $r['name'],
                'type' => 'Ingatlan',
                'zone' => $r['zone'],
                'expire' => (int)$r['rentTime']
            ];
        }

        $stmtFarms = $pdo->prepare("SELECT farmId, pos, expire FROM farms WHERE rentedBy = ?");
        $stmtFarms->execute([$charId]);
        foreach ($stmtFarms->fetchAll(PDO::FETCH_ASSOC) as $f) {
            $rentals[] = [
                'id' => $f['farmId'],
                'name' => "Farm #" . $f['pos'],
                'type' => 'Farm',
                'zone' => '-',
                'expire' => (int)$f['expire']
            ];
        }

        $stmtGarages = $pdo->prepare("SELECT dbID, interiorId, rentUntil FROM garages WHERE rentedBy = ?");
        $stmtGarages->execute([$charId]);
        foreach ($stmtGarages->fetchAll(PDO::FETCH_ASSOC) as $g) {
            $rentals[] = [
                'id' => $g['dbID'],
                'name' => "Garázs #" . $g['interiorId'],
                'type' => 'Garázs',
                'zone' => '-',
                'expire' => (int)$g['rentUntil']
            ];
        }

        $stmtMines = $pdo->prepare("SELECT mineId, mineName, rentUntil FROM mines WHERE rentedBy = ?");
        $stmtMines->execute([$charId]);
        foreach ($stmtMines->fetchAll(PDO::FETCH_ASSOC) as $m) {
            $rentals[] = [
                'id' => $m['mineId'],
                'name' => $m['mineName'],
                'type' => 'Bánya',
                'zone' => '-',
                'expire' => (int)$m['rentUntil']
            ];
        }

        $stmtPaintshops = $pdo->prepare("SELECT dbID, paintshopName, rentUntil FROM paintshops WHERE rentedBy = ?");
        $stmtPaintshops->execute([$charId]);
        foreach ($stmtPaintshops->fetchAll(PDO::FETCH_ASSOC) as $ps) {
            $rentals[] = [
                'id' => $ps['dbID'],
                'name' => $ps['paintshopName'],
                'type' => 'Fényezőműhely',
                'zone' => '-',
                'expire' => (int)$ps['rentUntil']
            ];
        }

        $stmtAnimals = $pdo->prepare("SELECT animalId, type, name, health, hunger, love FROM animals WHERE ownerId = ?");
        $stmtAnimals->execute([$charId]);
        $animals = $stmtAnimals->fetchAll(PDO::FETCH_ASSOC);

        $stmtNameChanges = $pdo->prepare("SELECT oldName, newName, status, requestedAt FROM character_name_changes WHERE characterId = ? ORDER BY requestedAt DESC");
        $stmtNameChanges->execute([$charId]);
        $nameChanges = $stmtNameChanges->fetchAll(PDO::FETCH_ASSOC);

        $weaponSkills = [];
        $rawSkills = json_decode($character['skills'] ?? '[]', true);
        if ($rawSkills && is_array($rawSkills)) {
            $skillData = $rawSkills[0] ?? [];

            $weaponMapping = [
                'wep_glock' => 'Glock 17',
                'wep_glock-17' => 'Glock 17',
                'wep_glock-17_supp' => 'Glock 17 (Silenced)',
                'wep_glock-17_reddot' => 'Glock 17 (Red-Dot)',
                'wep_m9' => 'Beretta M9',
                'wep_pistol' => 'Colt .45',
                'wep_colt-45' => 'Colt .45',
                'wep_deagle' => 'Desert Eagle .50 AE',
                'wep_shotgun' => 'Pump-Action Shotgun',
                'wep_sawed-off' => 'Lefűrészelt csövű sörétes',
                'wep_uzi' => 'Micro Uzi',
                'wep_mp5' => 'Heckler & Koch MP5',
                'wep_p90' => 'FN P90',
                'wep_tec-9' => 'Tec-9',
                'wep_ak-47' => 'AK-47',
                'wep_m4' => 'Colt M4 Carbine',
                'wep_ar-15' => 'AR-15 Carbine',
                'wep_ar-15_aimpoint' => 'AR-15 (Aimpoint)',
                'wep_ar-15_holo' => 'AR-15 (Holo)',
                'wep_sniper' => 'Mesterlövész puska',
                'wep_country-rifle' => 'Vadászat puskája',
                'wep_combat-shotgun' => 'Taktikai sörétes (Spas-12)'
            ];

            foreach ($skillData as $key => $value) {
                if (isset($weaponMapping[$key])) {
                    $weaponSkills[] = [
                        'name' => $weaponMapping[$key],
                        'value' => (int)$value
                    ];
                } else {
                    $cleanName = str_replace(['wep_', '_'], ['', ' '], $key);
                    $weaponSkills[] = [
                        'name' => ucwords($cleanName),
                        'value' => (int)$value
                    ];
                }
            }
        }
    }
}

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
$hours = floor($minutes / 60);
$vehiclesSlot = $character ? (int)($character['vehiclesSlot'] ?? 2) : 2;
$interiorsSlot = $character ? (int)($character['interiorsSlot'] ?? 5) : 5;

function getRankName($rankNamesJson, $rank) {
    $names = json_decode($rankNamesJson, true);
    if (is_array($names) && isset($names[0]) && is_array($names[0])) {
        $rankIndex = (int)$rank - 1;
        if (isset($names[0][$rankIndex])) {
            return $names[0][$rankIndex];
        }
    }
    return 'Rang ' . $rank;
}
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>XINE-GAME - Karakter megtekintés</title>
    <link rel="stylesheet" href="../assets/style.css">
    <link rel="icon" type="image/png" href="../servers/4.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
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
                            <div class="nav-user-separator"></div>
                            <a href="javascript:void(0)" class="nav-user-link" id="trigger-serial-modal">Serial váltás</a>
                            <?php if ($account && (int)$account['adminLevel'] >= 1): ?>
                            <div class="nav-user-separator"></div>
                            <a href="../admin/index.php" class="nav-user-link" style="color: #ff9800;"><i class="fas fa-hammer"></i> Admin Center</a>
                            <?php endif; ?>
                            <div class="nav-user-separator"></div>
                            <a href="logout.php" class="nav-user-link nav-user-logout"><i class="fas fa-sign-out-alt"></i> Kijelentkezés</a>
                        </div>
                    </li>
                </ul>
                <div class="mobile-menu-btn"><i class="fas fa-bars"></i></div>
            </nav>
        </div>
    </header>

    <?php if ($isAdminViewing): ?>
    <div style="background: var(--seelorange); color: white; text-align: center; padding: 10px; font-weight: 700; position: sticky; top: 0; z-index: 1001; box-shadow: 0 2px 10px rgba(0,0,0,0.3);">
        <i class="fas fa-user-shield"></i> ADMIN NÉZET: Éppen egy másik felhasználó karakterét tekinted meg (ID: #<?php echo $accountId; ?>)
        <a href="../admin/index.php?p=players" style="margin-left: 20px; color: white; text-decoration: underline; font-size: 0.8rem;">Vissza a kereséshez</a>
    </div>
    <?php endif; ?>

    <div class="ucp-top-bg"></div>

    <section class="profile-page">
        <div class="container">
            <h1 class="profile-title">Karakter megtekintés</h1>
            <p class="profile-subtitle"><i class="fas fa-user" style="color: var(--seelblue);"></i> <a href="profile.php" style="color: var(--seelblue);"><?php echo $username; ?></a> karaktere</p>

            <?php if ($character): ?>
            <div class="char-page-layout">
                <div class="char-page-left">
                    <div class="char-info-card">
                        <div class="char-info-card-header">Alapvető információk</div>
                        <div class="char-info-card-body">
                            <?php
                                $borderRadius = ($account['avatarShape'] ?? 'circle') === 'square' ? '12px' : '50%';
                                $zoom = $account['avatarZoom'] ?? 1.0;
                                $posX = $account['avatarPosX'] ?? 50;
                                $posY = $account['avatarPosY'] ?? 50;
                            ?>
                            <div class="char-avatar-wrapper" style="width: 120px; height: 120px; border-radius: <?php echo $borderRadius; ?>; overflow: hidden; border: 4px solid rgba(255,255,255,0.1); margin: 0 auto 15px auto;">
                                <img src="<?php echo $avatarPath; ?>?t=<?php echo time(); ?>" alt="Avatar" class="char-page-avatar-img" 
                                     style="width: 100%; height: 100%; object-fit: cover; object-position: <?php echo $posX; ?>% <?php echo $posY; ?>%; transform: scale(<?php echo $zoom; ?>);">
                            </div>
                            <div class="char-name-center"><?php echo htmlspecialchars(str_replace(' ', '_', $character['name']), ENT_QUOTES, 'UTF-8'); ?></div>

                            <div class="char-mini-stats">
                                <div class="char-mini-stat"><i class="fas fa-clock"></i> <?php echo $hours; ?> óra</div>
                                <div class="char-mini-stat"><i class="fas fa-ribbon"></i> Level <?php echo $level; ?></div>
                                <div class="char-mini-stat"><i class="fas fa-heart"></i> <?php echo (int)($character['health'] ?? 0); ?> HP</div>
                                <div class="char-mini-stat"><i class="fas fa-shield-alt"></i> <?php echo (int)($character['armor'] ?? 0); ?> AP</div>
                                <div class="char-mini-stat"><i class="fas fa-utensils"></i> <?php echo (int)($character['hunger'] ?? 0); ?>%</div>
                                <div class="char-mini-stat"><i class="fas fa-tint"></i> <?php echo (int)($character['thirst'] ?? 0); ?>%</div>
                            </div>
                        </div>
                    </div>

                    <div class="char-info-card">
                        <div class="char-info-card-header">Vagyon</div>
                        <div class="char-info-card-body">
                            <div class="char-wealth-grid">
                                <span class="wealth-badge wealth-green"><i class="fas fa-dollar-sign"></i> <?php echo format_number((int)$character['money']); ?> $</span>
                                <span class="wealth-badge wealth-blue"><i class="fas fa-gem"></i> <?php echo (int)($account['premiumPoints'] ?? 0); ?> PP</span>
                                <span class="wealth-badge wealth-green"><i class="fas fa-university"></i> <?php echo format_number((int)$character['bankMoney']); ?> $</span>
                                <span class="wealth-badge wealth-orange"><i class="fas fa-coins"></i> <?php echo (int)$character['coins']; ?> Coin</span>
                            </div>
                        </div>
                    </div>

                    <div class="char-info-card">
                        <div class="char-info-card-header"><i class="fas fa-crosshairs"></i> Fegyver tapasztalatok</div>
                        <div class="char-info-card-body">
                            <?php if (!$weaponSkills): ?>
                                <p class="profile-empty"><i class="fas fa-eye-slash"></i> Nincsenek kitanult fegyverek.</p>
                            <?php else: ?>
                                <div style="display: flex; flex-direction: column; gap: 15px; padding-top: 5px;">
                                    <?php foreach ($weaponSkills as $s): ?>
                                        <div class="char-skill-row-left">
                                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                                                <span style="font-size: 0.85rem; font-weight: 600; color: rgba(255,255,255,0.8);"><?php echo htmlspecialchars($s['name'], ENT_QUOTES, 'UTF-8'); ?></span>
                                                <span style="font-size: 0.8rem; font-weight: 700; color: var(--seelgreen);"><?php echo (int)$s['value']; ?>%</span>
                                            </div>
                                            <div style="width: 100%; height: 6px; background: var(--seelgrey3); border-radius: 999px; overflow: hidden;">
                                                <div style="width: <?php echo (int)$s['value']; ?>%; height: 100%; background: var(--seelgreen); border-radius: inherit;"></div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                </div>

                <div class="char-page-right">
                    <div class="char-table-section">
                        <h3 class="char-table-title"><i class="fas fa-users"></i> Frakciók (<?php echo count($factions); ?>)</h3>
                        <table class="char-data-table">
                            <thead>
                                <tr>
                                    <th>Név</th>
                                    <th>Rang</th>
                                    <th>Vezető</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!$factions): ?>
                                    <tr><td colspan="3"><p class="profile-empty"><i class="fas fa-eye-slash"></i> Nincs találat.</p></td></tr>
                                <?php else: ?>
                                    <?php foreach ($factions as $f): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($f['groupPrefix'], ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><?php echo htmlspecialchars(getRankName($f['rankNames'], (int)$f['rank']), ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><?php echo (int)$f['isLeader'] ? '<span style="color: var(--seelgreen);">Igen</span>' : 'Nem'; ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="char-table-section">
                        <h3 class="char-table-title"><i class="fas fa-car"></i> Járművek (<?php echo count($vehicles); ?>/<?php echo $vehiclesSlot; ?>)</h3>
                        <table class="char-data-table">
                            <thead>
                                <tr>
                                    <th>Azonosító</th>
                                    <th>Jármű</th>
                                    <th>Rendszám</th>
                                    <th>Lefoglalva</th>
                                    <th>Állapot</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!$vehicles): ?>
                                    <tr><td colspan="5"><p class="profile-empty"><i class="fas fa-eye-slash"></i> Nincs találat.</p></td></tr>
                                <?php else: ?>
                                    <?php foreach ($vehicles as $v): ?>
                                        <tr>
                                            <td>#<?php echo (int)$v['dbID']; ?></td>
                                            <td>Model <?php echo (int)$v['modelId']; ?></td>
                                            <td><?php echo htmlspecialchars($v['plate'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><?php echo (int)$v['impounded'] > 0 ? '<span style="color: var(--seelred); font-weight: 600;">Igen</span>' : '<span style="color: var(--seelgreen); font-weight: 600;">Nem</span>'; ?></td>
                                            <td><?php echo (int)$v['health']; ?> HP</td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="char-table-section">
                        <h3 class="char-table-title"><i class="fas fa-home"></i> Ingatlanok (<?php echo count($interiors); ?>/<?php echo $interiorsSlot; ?>)</h3>
                        <table class="char-data-table">
                            <thead>
                                <tr>
                                    <th>Azonosító</th>
                                    <th>Név</th>
                                    <th>Típus</th>
                                    <th>Zóna</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!$interiors): ?>
                                    <tr><td colspan="4"><p class="profile-empty"><i class="fas fa-eye-slash"></i> Nincs találat.</p></td></tr>
                                <?php else: ?>
                                    <?php foreach ($interiors as $i): ?>
                                        <tr>
                                            <td>#<?php echo (int)$i['interiorId']; ?></td>
                                            <td><?php echo htmlspecialchars($i['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><?php echo htmlspecialchars($i['type'], ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><?php echo htmlspecialchars($i['zone'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="char-table-section">
                        <h3 class="char-table-title"><i class="fas fa-key"></i> Bérlemények (<?php echo count($rentals); ?>)</h3>
                        <table class="char-data-table">
                            <thead>
                                <tr>
                                    <th>Azonosító</th>
                                    <th>Név</th>
                                    <th>Típus</th>
                                    <th>Hátralévő idő</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!$rentals): ?>
                                    <tr><td colspan="4"><p class="profile-empty"><i class="fas fa-eye-slash"></i> Nincs találat.</p></td></tr>
                                <?php else: ?>
                                    <?php foreach ($rentals as $r): ?>
                                        <?php 
                                            $timeLeft = (int)$r['expire'] - time();
                                            $days = floor($timeLeft / 86400);
                                            $hours = floor(($timeLeft % 86400) / 3600);
                                            
                                            if ($timeLeft > 0) {
                                                if ($days > 0) {
                                                    $timeStr = "$days nap, $hours óra";
                                                } else {
                                                    $timeStr = "$hours óra";
                                                }
                                            } else {
                                                $timeStr = '<span style="color: var(--seelred);">Lejárt</span>';
                                            }
                                        ?>
                                        <tr>
                                            <td>#<?php echo (int)$r['id']; ?></td>
                                            <td><?php echo htmlspecialchars($r['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><?php echo htmlspecialchars($r['type'], ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><?php echo $timeStr; ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="char-table-section">
                        <h3 class="char-table-title"><i class="fas fa-paw"></i> Háziállatok (<?php echo count($animals); ?>)</h3>
                        <table class="char-data-table">
                            <thead>
                                <tr>
                                    <th>Fajta</th>
                                    <th>Név</th>
                                    <th>Állapot</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!$animals): ?>
                                    <tr><td colspan="3"><p class="profile-empty"><i class="fas fa-eye-slash"></i> Nincs találat.</p></td></tr>
                                <?php else: ?>
                                    <?php foreach ($animals as $a): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($a['type'], ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><?php echo htmlspecialchars($a['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td>
                                                <div class="pet-status-container">
                                                    <div class="pet-status-item" title="Élet">
                                                        <i class="fas fa-heart" style="color: var(--seelred);"></i>
                                                        <div class="pet-progress"><div class="pet-progress-bar" style="width: <?php echo (int)$a['health']; ?>%; background: var(--seelred);"></div></div>
                                                    </div>
                                                    <div class="pet-status-item" title="Éhség">
                                                        <i class="fas fa-utensils" style="color: var(--seelorange);"></i>
                                                        <div class="pet-progress"><div class="pet-progress-bar" style="width: <?php echo (int)$a['hunger']; ?>%; background: var(--seelorange);"></div></div>
                                                    </div>
                                                    <div class="pet-status-item" title="Szeretet">
                                                        <i class="fas fa-smile" style="color: var(--seelyellow);"></i>
                                                        <div class="pet-progress"><div class="pet-progress-bar" style="width: <?php echo (int)$a['love']; ?>%; background: var(--seelyellow);"></div></div>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="char-table-section">
                        <h3 class="char-table-title"><i class="fas fa-id-card"></i> Név váltások (<?php echo count($nameChanges); ?>)</h3>
                        <table class="char-data-table">
                            <thead>
                                <tr>
                                    <th>Régi név</th>
                                    <th>Új név</th>
                                    <th>Dátum</th>
                                    <th>Állapot</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!$nameChanges): ?>
                                    <tr><td colspan="4"><p class="profile-empty"><i class="fas fa-eye-slash"></i> Nincs találat.</p></td></tr>
                                <?php else: ?>
                                    <?php foreach ($nameChanges as $nc): ?>
                                        <?php 
                                            $statusText = 'Ismeretlen';
                                            $statusClass = '';
                                            
                                            switch($nc['status']) {
                                                case 'pending':
                                                    $statusText = 'Várakozás';
                                                    $statusClass = 'nc-status-pending';
                                                    break;
                                                case 'approved':
                                                    $statusText = 'Elfogadva';
                                                    $statusClass = 'nc-status-approved';
                                                    break;
                                                case 'rejected':
                                                    $statusText = 'Elutasítva';
                                                    $statusClass = 'nc-status-rejected';
                                                    break;
                                            }
                                        ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars(str_replace(' ', '_', $nc['oldName']), ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><?php echo htmlspecialchars(str_replace(' ', '_', $nc['newName']), ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><?php echo format_datetime_hu((int)$nc['requestedAt']); ?></td>
                                            <td><span class="nc-status-badge <?php echo $statusClass; ?>"><?php echo $statusText; ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php else: ?>
                <div class="ucp-profile-card" style="margin-top: 20px;">
                    <div class="ucp-card-body-premium center-content">
                        <p class="profile-empty"><i class="fas fa-eye-slash"></i> Nincs karakter adat.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <script>
    let remaining = <?php echo $remainingSeconds; ?>;
    const timerLabel = document.getElementById('nav-user-label');
    setInterval(() => {
        if (remaining <= 0) { window.location.href = 'ucp.html?session=expired'; return; }
        remaining--;
        const m = Math.floor(remaining / 60);
        const s = remaining % 60;
        timerLabel.textContent = '<?php echo $username; ?> (' + String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0') + ')';
    }, 1000);

    const toggle = document.getElementById('nav-user-toggle');
    const item = document.getElementById('nav-user-item');
    if (toggle && item) {
        toggle.addEventListener('click', (e) => { e.stopPropagation(); item.classList.toggle('open'); });
        document.addEventListener('click', () => item.classList.remove('open'));
    }

    const navbar = document.getElementById('navbar');
    window.addEventListener('scroll', () => navbar.classList.toggle('scrolled', window.scrollY > 30));
    if (window.scrollY > 30) navbar.classList.add('scrolled');
    </script>
</body>
</html>
