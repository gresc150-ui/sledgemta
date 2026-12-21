<?php
session_start();
require __DIR__ . '/../config.php';

if (empty($_SESSION['accountId']) || empty($_SESSION['username'])) {
    header('Location: ../ucp/ucp.html');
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
    die("Adatbázis hiba!");
}

$accountId = (int) $_SESSION['accountId'];

$stmt = $pdo->prepare('SELECT adminLevel, username FROM accounts WHERE accountId = ? LIMIT 1');
$stmt->execute([$accountId]);
$userAccount = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$userAccount || (int)$userAccount['adminLevel'] < 1) {
    header('Location: ../ucp/ucp.php');
    exit;
}

$adminLevel = (int)$userAccount['adminLevel'];
$username = htmlspecialchars($userAccount['username'], ENT_QUOTES, 'UTF-8');

$page = $_GET['p'] ?? 'home';

if ($page === 'serial_requests' && $adminLevel >= 3 && isset($_POST['action'], $_POST['request_id'])) {
    $requestId = (int)$_POST['request_id'];
    $action = $_POST['action'];
    
    if ($action === 'approve') {
        $stmtReq = $pdo->prepare('SELECT accountId, newSerial FROM serial_changes WHERE id = ?');
        $stmtReq->execute([$requestId]);
        $reqData = $stmtReq->fetch(PDO::FETCH_ASSOC);
        
        if ($reqData) {
            $stmtAccUpdate = $pdo->prepare('UPDATE accounts SET serial = ? WHERE accountId = ?');
            $stmtAccUpdate->execute([$reqData['newSerial'], $reqData['accountId']]);

            $stmtUpdate = $pdo->prepare('UPDATE serial_changes SET status = "approved", adminName = ?, approvalDate = UNIX_TIMESTAMP() WHERE id = ?');
            $stmtUpdate->execute([$username, $requestId]);
        }
    } else {
        $stmtUpdate = $pdo->prepare('UPDATE serial_changes SET status = "rejected", adminName = ?, approvalDate = UNIX_TIMESTAMP() WHERE id = ?');
        $stmtUpdate->execute([$username, $requestId]);
    }
    
    header('Location: index.php?p=serial_requests&success=1');
    exit;
}

if ($page === 'name_requests' && $adminLevel >= 3 && isset($_POST['action'], $_POST['request_id'])) {
    $requestId = (int)$_POST['request_id'];
    $action = $_POST['action'];
    
    if ($action === 'approve') {
        $stmtReq = $pdo->prepare('SELECT characterId, newName FROM character_name_changes WHERE id = ?');
        $stmtReq->execute([$requestId]);
        $reqData = $stmtReq->fetch(PDO::FETCH_ASSOC);
        
        if ($reqData) {
            $stmtCharUpdate = $pdo->prepare('UPDATE characters SET name = ? WHERE characterId = ?');
            $stmtCharUpdate->execute([$reqData['newName'], $reqData['characterId']]);

            $stmtUpdate = $pdo->prepare('UPDATE character_name_changes SET status = "approved", reviewedBy = ?, reviewedAt = UNIX_TIMESTAMP(), appliedAt = UNIX_TIMESTAMP() WHERE id = ?');
            $stmtUpdate->execute([$username, $requestId]);
        }
    } else {
        $stmtUpdate = $pdo->prepare('UPDATE character_name_changes SET status = "rejected", reviewedBy = ?, reviewedAt = UNIX_TIMESTAMP() WHERE id = ?');
        $stmtUpdate->execute([$username, $requestId]);
    }
    
    header('Location: index.php?p=name_requests&success=1');
    exit;
}

function transformImgurLink($url) {
    if (empty($url)) return $url;
    if (preg_match('/\.(jpg|jpeg|png|gif|webp)$/i', $url)) return $url;

    if (preg_match('/imgur\.com\/(?:a\/|gallery\/)?([a-zA-Z0-9]+)/', $url, $matches)) {
        return "https://i.imgur.com/" . $matches[1] . ".png";
    }
    return $url;
}

if ($page === 'news_create' && $adminLevel >= 7 && isset($_POST['news_submit'])) {
    $title = $_POST['news_title'] ?? '';
    $imageUrl = transformImgurLink($_POST['news_image'] ?? '');
    $content = $_POST['news_content'] ?? '';
    $badgeType = $_POST['news_badge'] ?? 'Normal';

    $isImgur = empty($imageUrl) || preg_match('/^https?:\/\/(i\.)?imgur\.com\//', $imageUrl);
    
    if (!$isImgur) {
        header('Location: index.php?p=news_create&error=invalid_image');
        exit;
    }

    if (!empty($title) && !empty($content)) {
        $stmtNews = $pdo->prepare('INSERT INTO news (title, content, image_url, badge_type, author, created_at) VALUES (?, ?, ?, ?, ?, UNIX_TIMESTAMP())');
        $stmtNews->execute([$title, $content, $imageUrl, $badgeType, $username]);
        
        header('Location: index.php?p=news_create&success=1');
        exit;
    }
}

if ($page === 'news_edit' && $adminLevel >= 7) {
    if (isset($_POST['news_update'])) {
        $id = (int)($_POST['news_id'] ?? 0);
        $title = $_POST['news_title'] ?? '';
        $imageUrl = transformImgurLink($_POST['news_image'] ?? '');
        $content = $_POST['news_content'] ?? '';
        $badgeType = $_POST['news_badge'] ?? 'Normal';

        if ($id > 0 && !empty($title) && !empty($content)) {
            $stmtEdit = $pdo->prepare('UPDATE news SET title = ?, content = ?, image_url = ?, badge_type = ? WHERE id = ?');
            $stmtEdit->execute([$title, $content, $imageUrl, $badgeType, $id]);
            header('Location: index.php?p=news_list&success=edited');
            exit;
        }
    }
    
    if (isset($_GET['delete'])) {
        $id = (int)$_GET['delete'];
        $stmtDel = $pdo->prepare('DELETE FROM news WHERE id = ?');
        $stmtDel->execute([$id]);
        header('Location: index.php?p=news_list&success=deleted');
        exit;
    }
}

if ($page === 'server_management' && $adminLevel >= 7 && isset($_POST['update_server_status'])) {
    $status = (int)$_POST['server_status'];
    $stmtUpdate = $pdo->prepare('UPDATE serverdatas SET ServerClosed = ? WHERE dbID = 1');
    $stmtUpdate->execute([$status]);
    
    header('Location: index.php?p=server_management&success=1');
    exit;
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
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>XINE-GAME - Admin Center</title>
    <link rel="stylesheet" href="../assets/style.css">
    <link rel="stylesheet" href="../assets/admin.css">
    <link rel="icon" type="image/png" href="../servers/4.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        #navbar { position: sticky; top: 0; }
    </style>
</head>
<body>
    <header id="navbar" class="scrolled">
        <div class="container nav-container">
            <div class="nav-left">
                <a href="../ucp/ucp.php" class="nav-brand-container">
                    <img src="../servers/4.png" alt="Logo" class="nav-logo">
                    <span class="domain-brand" style="margin-left: 10px;">ADMIN CENTER</span>
                </a>
            </div>
            <nav class="nav-right">
                <ul class="nav-links">
                    <li><a href="../ucp/ucp.php"><i class="fas fa-home"></i> Vissza az UCP-re</a></li>
                    <li class="nav-user-item">
                        <span style="color: var(--seelgreen); font-weight: 600;"><i class="fas fa-user-shield"></i> <?php echo $username; ?></span>
                    </li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="admin-layout">
        <aside class="admin-sidebar">
            <ul class="sidebar-menu">
                <li class="sidebar-item-header">Főoldal</li>
                <li class="sidebar-item <?php echo $page === 'home' ? 'open' : ''; ?>">
                    <a href="index.php?p=home" class="sidebar-link <?php echo $page === 'home' ? 'active' : ''; ?>">
                        <div class="sidebar-link-content">
                            <i class="fas fa-home menu-icon"></i> Kezdőlap
                        </div>
                    </a>
                </li>

                <?php if ($adminLevel >= 6): ?>
                <li class="sidebar-item-header">Adminisztráció</li>
                <?php if ($adminLevel >= 7): ?>
                <li class="sidebar-item <?php echo $page === 'admins' ? 'open' : ''; ?>">
                    <a href="index.php?p=admins" class="sidebar-link <?php echo $page === 'admins' ? 'active' : ''; ?>">
                        <div class="sidebar-link-content">
                            <i class="fas fa-users-cog menu-icon"></i> Adminok
                        </div>
                    </a>
                </li>
                <?php endif; ?>
                <li class="sidebar-item <?php echo $page === 'adminhelpers' ? 'open' : ''; ?>">
                    <a href="index.php?p=adminhelpers" class="sidebar-link <?php echo $page === 'adminhelpers' ? 'active' : ''; ?>">
                        <div class="sidebar-link-content">
                            <i class="fas fa-user-friends menu-icon"></i> Adminsegédek
                        </div>
                    </a>
                </li>
                <?php endif; ?>

                <?php if ($adminLevel >= 3): ?>
                <li class="sidebar-item-header">Rendszer kezelés</li>
                <li class="sidebar-item <?php echo in_array($page, ['serial_requests', 'name_requests']) ? 'open' : ''; ?>">
                    <div class="sidebar-link has-submenu" data-toggle="submenu">
                        <div class="sidebar-link-content">
                            <i class="fas fa-microchip menu-icon"></i> Rendszer
                        </div>
                        <i class="fas fa-chevron-right sidebar-caret"></i>
                    </div>
                    <ul class="sidebar-submenu">
                        <li>
                            <a href="index.php?p=serial_requests" class="sidebar-submenu-link <?php echo $page === 'serial_requests' ? 'active' : ''; ?>">
                                <i class="fas fa-list-ul" style="font-size: 0.75rem; margin-right: 8px;"></i> Serial váltások
                            </a>
                        </li>
                        <li>
                            <a href="index.php?p=name_requests" class="sidebar-submenu-link <?php echo $page === 'name_requests' ? 'active' : ''; ?>">
                                <i class="fas fa-id-card" style="font-size: 0.75rem; margin-right: 8px;"></i> Név váltások
                            </a>
                        </li>
                        <?php if ($adminLevel >= 7): ?>
                        <li>
                            <a href="index.php?p=server_management" class="sidebar-submenu-link <?php echo $page === 'server_management' ? 'active' : ''; ?>">
                                <i class="fas fa-server" style="font-size: 0.75rem; margin-right: 8px;"></i> Szerver kezelés
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </li>
                <?php endif; ?>

                <?php if ($adminLevel >= 7): ?>
                <li class="sidebar-item-header">Hírek kezelése</li>
                <li class="sidebar-item <?php echo in_array($page, ['news_create', 'news_list']) ? 'open' : ''; ?>">
                    <div class="sidebar-link has-submenu" data-toggle="submenu">
                        <div class="sidebar-link-content">
                            <i class="fas fa-newspaper menu-icon"></i> Hírek
                        </div>
                        <i class="fas fa-chevron-right sidebar-caret"></i>
                    </div>
                    <ul class="sidebar-submenu">
                        <li>
                            <a href="index.php?p=news_create" class="sidebar-submenu-link <?php echo $page === 'news_create' ? 'active' : ''; ?>">
                                <i class="fas fa-plus-circle" style="font-size: 0.75rem; margin-right: 8px;"></i> Új hír közzététele
                            </a>
                        </li>
                        <li>
                            <a href="index.php?p=news_list" class="sidebar-submenu-link <?php echo $page === 'news_list' ? 'active' : ''; ?>">
                                <i class="fas fa-edit" style="font-size: 0.75rem; margin-right: 8px;"></i> Hírek szerkesztése
                            </a>
                        </li>
                    </ul>
                </li>
                <?php endif; ?>

                <?php if ($adminLevel >= 3): ?>
                <li class="sidebar-item-header">Kezelés</li>
                <li class="sidebar-item <?php echo $page === 'players' ? 'open' : ''; ?>">
                    <a href="index.php?p=players" class="sidebar-link <?php echo $page === 'players' ? 'active' : ''; ?>">
                        <div class="sidebar-link-content">
                            <i class="fas fa-users menu-icon"></i> Játékosok
                        </div>
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </aside>

        <main class="admin-content">
            <?php if ($page === 'home'): ?>
                <h2 style="font-size: 1.8rem; font-weight: 800; color: var(--hudwhite);">Üdvözöllek az Admin Centerben!</h2>
                <p style="color: rgba(255,255,255,0.5); margin-top: 15px; font-size: 1rem;">Válassz egy menüpontot a bal oldali sávból a kezdéshez.</p>
            <?php elseif ($page === 'serial_requests' && $adminLevel >= 3): ?>
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <h2>Serial váltási kérelmek</h2>
                    <?php if (isset($_GET['success'])): ?>
                        <span style="color: var(--seelgreen); font-weight: 600;"><i class="fas fa-check"></i> Sikeres művelet!</span>
                    <?php endif; ?>
                </div>

                <div class="admin-table-container">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Felhasználó</th>
                                <th>Régi Serial</th>
                                <th>Új Serial</th>
                                <th>Indok</th>
                                <th>Dátum</th>
                                <th>Állapot</th>
                                <th>Műveletek</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmtReqs = $pdo->query('SELECT sc.*, a.username FROM serial_changes sc JOIN accounts a ON sc.accountId = a.accountId ORDER BY CASE WHEN sc.status IN ("pending", "InGame") THEN 1 ELSE 2 END, sc.requestDate DESC');
                            $reqs = $stmtReqs->fetchAll(PDO::FETCH_ASSOC);

                            if (empty($reqs)): ?>
                                <tr><td colspan="7" style="text-align: center; padding: 30px; color: var(--seellightgrey);">Nincs megjeleníthető kérelem.</td></tr>
                            <?php else: 
                                foreach ($reqs as $r): 
                                    $isPending = in_array($r['status'], ['pending', 'InGame']);
                                    $isApproved = in_array($r['status'], ['approved', 'Jóváhagyva']);
                                    $isRejected = in_array($r['status'], ['rejected', 'Elutasítva']);
                                    
                                    if ($isPending) {
                                        $statusClass = 'badge-pending';
                                        $statusText = 'FOLYAMATBAN';
                                    } elseif ($isApproved) {
                                        $statusClass = 'badge-approved';
                                        $statusText = 'ELFOGADVA';
                                    } else {
                                        $statusClass = 'badge-rejected';
                                        $statusText = 'ELUTASÍTVA';
                                    }
                                    
                                    $formattedDate = date('Y. m. d. H:i', (int)$r['requestDate']);
                            ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($r['username'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                                    <td style="font-family: monospace; font-size: 0.8rem; opacity: 0.6;"><?php echo htmlspecialchars($r['oldSerial'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td style="font-family: monospace; font-size: 0.8rem; color: var(--seelblue);"><?php echo htmlspecialchars($r['newSerial'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><small><?php echo htmlspecialchars($r['reason'], ENT_QUOTES, 'UTF-8'); ?></small></td>
                                    <td><small><?php echo $formattedDate; ?></small></td>
                                    <td><span class="badge <?php echo $statusClass; ?>"><?php echo $statusText; ?></span></td>
                                    <td>
                                        <form method="POST" style="display: flex; gap: 5px;">
                                            <input type="hidden" name="request_id" value="<?php echo $r['id']; ?>">
                                            <button type="submit" name="action" value="approve" class="btn-action btn-approve" onclick="return confirm('Biztosan elfogadod?')" <?php echo !$isPending ? 'disabled' : ''; ?>>
                                                <i class="fas fa-check"></i> Elfogad
                                            </button>
                                            <button type="submit" name="action" value="reject" class="btn-action btn-reject" onclick="return confirm('Biztosan elutasítod?')" <?php echo !$isPending ? 'disabled' : ''; ?>>
                                                <i class="fas fa-times"></i> Elutasít
                                            </button>
                                        </form>
                                        <?php if (!$isPending && $r['adminName']): ?>
                                            <small style="color: var(--seellightgrey); display: block; margin-top: 5px;">Kezelte: <?php echo htmlspecialchars($r['adminName'], ENT_QUOTES, 'UTF-8'); ?></small>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; 
                            endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php elseif ($page === 'name_requests' && $adminLevel >= 3): ?>
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <h2>Név váltási kérelmek</h2>
                    <?php if (isset($_GET['success'])): ?>
                        <span style="color: var(--seelgreen); font-weight: 600;"><i class="fas fa-check"></i> Sikeres művelet!</span>
                    <?php endif; ?>
                </div>

                <div class="admin-table-container">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Karakter ID</th>
                                <th>Régi név</th>
                                <th>Új név</th>
                                <th>Indok</th>
                                <th>Dátum</th>
                                <th>Állapot</th>
                                <th>Műveletek</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmtReqs = $pdo->query('SELECT * FROM character_name_changes ORDER BY CASE WHEN status = "pending" THEN 1 ELSE 2 END, requestedAt DESC');
                            $reqs = $stmtReqs->fetchAll(PDO::FETCH_ASSOC);

                            if (empty($reqs)): ?>
                                <tr><td colspan="7" style="text-align: center; padding: 30px; color: var(--seellightgrey);">Nincs megjeleníthető kérelem.</td></tr>
                            <?php else: 
                                foreach ($reqs as $r): 
                                    $isPending = $r['status'] === 'pending';
                                    $isApproved = $r['status'] === 'approved';
                                    $isRejected = $r['status'] === 'rejected';
                                    
                                    if ($isPending) {
                                        $statusClass = 'badge-pending';
                                        $statusText = 'FOLYAMATBAN';
                                    } elseif ($isApproved) {
                                        $statusClass = 'badge-approved';
                                        $statusText = 'ELFOGADVA';
                                    } else {
                                        $statusClass = 'badge-rejected';
                                        $statusText = 'ELUTASÍTVA';
                                    }
                                    
                                    $formattedDate = date('Y. m. d. H:i', (int)$r['requestedAt']);
                            ?>
                                <tr>
                                    <td><strong>#<?php echo (int)$r['characterId']; ?></strong></td>
                                    <td style="opacity: 0.6;"><?php echo htmlspecialchars(str_replace(' ', '_', $r['oldName']), ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td style="color: var(--seelblue); font-weight: 600;"><?php echo htmlspecialchars(str_replace(' ', '_', $r['newName']), ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><small style="opacity: 0.8;"><?php echo htmlspecialchars($r['reason'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></small></td>
                                    <td><small><?php echo $formattedDate; ?></small></td>
                                    <td><span class="badge <?php echo $statusClass; ?>"><?php echo $statusText; ?></span></td>
                                    <td>
                                        <form method="POST" style="display: flex; gap: 5px;">
                                            <input type="hidden" name="request_id" value="<?php echo $r['id']; ?>">
                                            <button type="submit" name="action" value="approve" class="btn-action btn-approve" onclick="return confirm('Biztosan elfogadod?')" <?php echo !$isPending ? 'disabled' : ''; ?>>
                                                <i class="fas fa-check"></i>
                                            </button>
                                            <button type="submit" name="action" value="reject" class="btn-action btn-reject" onclick="return confirm('Biztosan elutasítod?')" <?php echo !$isPending ? 'disabled' : ''; ?>>
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </form>
                                        <?php if (!$isPending && $r['reviewedBy']): ?>
                                            <small style="color: var(--seellightgrey); display: block; margin-top: 5px;">Kezelte: <?php echo htmlspecialchars($r['reviewedBy'], ENT_QUOTES, 'UTF-8'); ?></small>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; 
                            endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php elseif ($page === 'admins' && $adminLevel >= 7): ?>
                <h2>Adminisztrátorok listája</h2>
                <div class="admin-grid-container">
                    <?php
                    $stmtAdmins = $pdo->query('SELECT accountId, adminNick, adminLevel FROM accounts WHERE adminLevel BETWEEN 1 AND 12 ORDER BY adminLevel DESC, adminNick ASC');
                    $admins = $stmtAdmins->fetchAll(PDO::FETCH_ASSOC);

                    $groupedAdmins = [];
                    foreach ($admins as $a) {
                        $groupedAdmins[(int)$a['adminLevel']][] = $a;
                    }

                    for ($lvl = 1; $lvl <= 12; $lvl++):
                        $rankInfo = getAdminTitle($lvl);
                        $members = $groupedAdmins[$lvl] ?? [];
                    ?>
                        <div class="admin-rank-column">
                            <div class="rank-header" style="border-bottom: 2px solid <?php echo $rankInfo['color']; ?>;">
                                <span style="color: <?php echo $rankInfo['color']; ?>;"><i class="fas <?php echo $rankInfo['icon']; ?>"></i> <?php echo $rankInfo['title']; ?></span>
                            </div>
                            <div class="rank-grid">
                                <?php if (empty($members)): ?>
                                    <div class="admin-box-outer empty-box" style="opacity: 0.2; border-style: dashed;">
                                        <div class="admin-box-inner" style="background: transparent;">-</div>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($members as $m): ?>
                                        <div class="admin-box-wrapper" title="<?php echo htmlspecialchars($m['adminNick']); ?>">
                                            <div class="admin-box-outer" style="background: <?php echo $rankInfo['color']; ?>;">
                                                <div class="admin-box-inner">
                                                    <?php 
                                                        $display_name = htmlspecialchars($m['adminNick']);
                                                        echo (strlen($display_name) > 10) ? substr($display_name, 0, 8) . '..' : $display_name; 
                                                    ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endfor; ?>
                </div>
            <?php elseif ($page === 'adminhelpers' && $adminLevel >= 6): ?>
                <h2>Adminsegédek listája</h2>
                <div class="admin-grid-container">
                    <?php
                    $stmtHelpers = $pdo->query('SELECT a.accountId, (SELECT name FROM characters c WHERE c.accountId = a.accountId LIMIT 1) as name, a.helperLevel FROM accounts a WHERE a.helperLevel IN (1, 2) ORDER BY a.helperLevel DESC, name ASC');
                    $helpers = $stmtHelpers->fetchAll(PDO::FETCH_ASSOC);

                    $groupedHelpers = [];
                    foreach ($helpers as $h) {
                        $groupedHelpers[(int)$h['helperLevel']][] = $h;
                    }

                    for ($lvl = 2; $lvl >= 1; $lvl--):
                        if ($lvl == 1) {
                            $rankInfo = ['title' => 'I.D.G AdminSegéd', 'color' => '#D862A1', 'icon' => 'fa-user-clock'];
                        } else {
                            $rankInfo = ['title' => 'AdminSegéd', 'color' => '#D862A1', 'icon' => 'fa-user-tie'];
                        }
                        $members = $groupedHelpers[$lvl] ?? [];
                    ?>
                        <div class="admin-rank-column">
                            <div class="rank-header" style="border-bottom: 2px solid <?php echo $rankInfo['color']; ?>;">
                                <span style="color: <?php echo $rankInfo['color']; ?>;"><i class="fas <?php echo $rankInfo['icon']; ?>"></i> <?php echo $rankInfo['title']; ?></span>
                            </div>
                            <div class="rank-grid">
                                <?php if (empty($members)): ?>
                                    <div class="admin-box-outer empty-box" style="opacity: 0.2; border-style: dashed;">
                                        <div class="admin-box-inner" style="background: transparent;">-</div>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($members as $m): ?>
                                        <div class="admin-box-wrapper" title="<?php echo htmlspecialchars(str_replace('_', ' ', $m['name'] ?? 'Ismeretlen')); ?>">
                                            <div class="admin-box-outer" style="background: <?php echo $rankInfo['color']; ?>;">
                                                <div class="admin-box-inner">
                                                    <?php 
                                                        $display_name = htmlspecialchars(str_replace('_', ' ', $m['name'] ?? 'Ismeretlen'));
                                                        echo (strlen($display_name) > 15) ? substr($display_name, 0, 13) . '..' : $display_name; 
                                                    ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endfor; ?>
                </div>
            <?php elseif ($page === 'news_create' && $adminLevel >= 7): ?>
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
                    <div>
                        <h2 style="font-size: 1.8rem; font-weight: 800; color: var(--hudwhite); margin-bottom: 5px;">Hír Közzététele</h2>
                        <p style="color: rgba(255,255,255,0.4); font-size: 0.9rem;">Hozz létre egy új tartalmat az UCP főoldalára.</p>
                    </div>
                    <?php if (isset($_GET['success'])): ?>
                        <div style="background: rgba(60, 184, 130, 0.15); border: 1px solid var(--seelgreen); color: var(--seelgreen); padding: 10px 20px; border-radius: 8px; font-weight: 600; animation: fadeIn 0.3s ease;">
                            <i class="fas fa-check-circle"></i> Hír sikeresen közzétéve!
                        </div>
                    <?php endif; ?>
                    <?php if (isset($_GET['error']) && $_GET['error'] === 'invalid_image'): ?>
                        <div style="background: rgba(231, 76, 60, 0.15); border: 1px solid #e74c3c; color: #e74c3c; padding: 10px 20px; border-radius: 8px; font-weight: 600; animation: fadeIn 0.3s ease;">
                            <i class="fas fa-exclamation-triangle"></i> Csak Imgur linket fogadunk el!
                        </div>
                    <?php endif; ?>
                </div>

                <div class="news-creation-panel" style="background: var(--seelgrey2); border: 1px solid var(--seelgrey); border-radius: 12px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.2);">
                    <form method="POST" style="display: grid; grid-template-columns: 1fr 300px; gap: 0;">
                        <!-- Bal oldal: Tartalom -->
                        <div style="padding: 30px; border-right: 1px solid var(--seelgrey);">
                            <div style="margin-bottom: 25px;">
                                <label style="display: block; margin-bottom: 10px; color: var(--hudwhite); font-weight: 700; font-size: 0.9rem; text-transform: uppercase; letter-spacing: 0.5px;">Hír címe</label>
                                <input type="text" name="news_title" required placeholder="Írd ide a hír címét..." 
                                    style="width: 100%; padding: 15px; background: rgba(0,0,0,0.2); border: 1px solid var(--seelgrey); border-radius: 8px; color: white; font-size: 1.1rem; font-weight: 600; outline: none; transition: border-color 0.3s;"
                                    onfocus="this.style.borderColor='var(--seelgreen)'" onblur="this.style.borderColor='var(--seelgrey)'">
                            </div>

                            <div style="margin-bottom: 0;">
                                <label style="display: block; margin-bottom: 10px; color: var(--hudwhite); font-weight: 700; font-size: 0.9rem; text-transform: uppercase; letter-spacing: 0.5px;">Tartalom</label>
                                <textarea name="news_content" required rows="15" placeholder="Írd ide a hír részletes leírását..." 
                                    style="width: 100%; padding: 15px; background: rgba(0,0,0,0.2); border: 1px solid var(--seelgrey); border-radius: 8px; color: rgba(255,255,255,0.8); font-size: 1rem; line-height: 1.6; resize: none; outline: none; transition: border-color 0.3s;"
                                    onfocus="this.style.borderColor='var(--seelgreen)'" onblur="this.style.borderColor='var(--seelgrey)'"></textarea>
                            </div>
                        </div>

                        <!-- Jobb oldal: Beállítások -->
                        <div style="padding: 30px; background: rgba(0,0,0,0.1);">
                            <div style="margin-bottom: 25px;">
                                <label style="display: block; margin-bottom: 10px; color: var(--hudwhite); font-weight: 700; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.5px;">Kategória / Jelvény</label>
                                <div style="display: flex; flex-direction: column; gap: 10px;">
                                    <label style="display: flex; align-items: center; gap: 10px; cursor: pointer; padding: 10px; background: rgba(255,255,255,0.03); border-radius: 6px; border: 1px solid transparent; transition: all 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.05)'" onmouseout="this.style.background='rgba(255,255,255,0.03)'">
                                        <input type="radio" name="news_badge" value="Update" checked style="accent-color: var(--seelgreen);">
                                        <span style="color: white; font-weight: 600;">Update</span>
                                        <span style="background: #1a2a4a; color: #3498db; padding: 2px 8px; border-radius: 4px; font-size: 0.7rem;">MINTA</span>
                                    </label>
                                    <label style="display: flex; align-items: center; gap: 10px; cursor: pointer; padding: 10px; background: rgba(255,255,255,0.03); border-radius: 6px; border: 1px solid transparent; transition: all 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.05)'" onmouseout="this.style.background='rgba(255,255,255,0.03)'">
                                        <input type="radio" name="news_badge" value="Hotfix" style="accent-color: var(--seelred);">
                                        <span style="color: white; font-weight: 600;">Hotfix</span>
                                        <span style="background: rgba(231, 76, 60, 0.1); color: #e74c3c; padding: 2px 8px; border-radius: 4px; font-size: 0.7rem;">MINTA</span>
                                    </label>
                                    <label style="display: flex; align-items: center; gap: 10px; cursor: pointer; padding: 10px; background: rgba(255,255,255,0.03); border-radius: 6px; border: 1px solid transparent; transition: all 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.05)'" onmouseout="this.style.background='rgba(255,255,255,0.03)'">
                                        <input type="radio" name="news_badge" value="Normal" style="accent-color: var(--seellightgrey);">
                                        <span style="color: white; font-weight: 600;">Normal</span>
                                    </label>
                                </div>
                            </div>

                            <div style="margin-bottom: 30px;">
                                <label style="display: block; margin-bottom: 10px; color: var(--hudwhite); font-weight: 700; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.5px;">Imgur Kép Link</label>
                                <input type="url" name="news_image" placeholder="https://i.imgur.com/..." 
                                    style="width: 100%; padding: 12px; background: rgba(0,0,0,0.2); border: 1px solid var(--seelgrey); border-radius: 8px; color: white; font-size: 0.9rem; outline: none;">
                                <small style="color: rgba(255,255,255,0.25); display: block; margin-top: 8px; line-height: 1.4;">Az album linkeket (pl. imgur.com/a/...) a rendszer <strong>automatikusan átalakítja</strong>!</small>
                            </div>

                            <div style="display: flex; flex-direction: column; gap: 10px;">
                                <button type="submit" name="news_submit" style="width: 100%; padding: 15px; cursor: pointer; font-weight: 700; border: none; border-radius: 8px; display: flex; align-items: center; justify-content: center; gap: 10px; background: #fdfdfd; color: #f9d343; font-size: 1rem; box-shadow: 0 4px 15px rgba(0,0,0,0.2); transition: transform 0.2s;">
                                    <i class="fas fa-paper-plane" style="color: #f9d343;"></i> Hír Közzététele
                                </button>
                                <a href="index.php?p=news_list" style="width: 100%; padding: 12px; text-decoration: none; text-align: center; color: rgba(255,255,255,0.4); font-size: 0.85rem; font-weight: 600;">Már közzétett hírek kezelése</a>
                            </div>
                        </div>
                    </form>
                </div>
            <?php elseif ($page === 'news_list' && $adminLevel >= 7): ?>
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
                    <div>
                        <h2 style="font-size: 1.8rem; font-weight: 800; color: var(--hudwhite); margin-bottom: 5px;">Hírek Kezelése</h2>
                        <p style="color: rgba(255,255,255,0.4); font-size: 0.9rem;">Módosítsd vagy töröld a már publikált tartalmakat.</p>
                    </div>
                    <?php if (isset($_GET['success'])): ?>
                        <div style="background: rgba(60, 184, 130, 0.15); border: 1px solid var(--seelgreen); color: var(--seelgreen); padding: 10px 20px; border-radius: 8px; font-weight: 600; animation: fadeIn 0.3s ease;">
                            <i class="fas fa-check-circle"></i> <?php echo $_GET['success'] === 'deleted' ? 'Hír sikeresen törölve!' : 'Hír sikeresen frissítve!'; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="admin-table-container">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th style="width: 80px;">Kép</th>
                                <th>Cím</th>
                                <th style="width: 120px;">Jelvény</th>
                                <th style="width: 150px;">Szerző</th>
                                <th style="width: 150px;">Dátum</th>
                                <th style="width: 120px; text-align: center;">Műveletek</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmtList = $pdo->query('SELECT * FROM news ORDER BY created_at DESC');
                            $allNews = $stmtList->fetchAll(PDO::FETCH_ASSOC);
                            
                            if (empty($allNews)): ?>
                                <tr>
                                    <td colspan="6" style="text-align: center; padding: 40px; color: rgba(255,255,255,0.2); font-style: italic;">Még nincsenek közzétett hírek.</td>
                                </tr>
                            <?php else:
                                foreach ($allNews as $n): ?>
                                    <tr>
                                        <td>
                                            <?php if (!empty($n['image_url'])): ?>
                                                <img src="<?php echo htmlspecialchars($n['image_url']); ?>" style="width: 50px; height: 35px; object-fit: cover; border-radius: 4px; border: 1px solid var(--seelgrey);">
                                            <?php else: ?>
                                                <div style="width: 50px; height: 35px; background: var(--seelgrey3); border-radius: 4px; display: flex; align-items: center; justify-content: center; font-size: 0.7rem; color: rgba(255,255,255,0.1);"><i class="fas fa-image"></i></div>
                                            <?php endif; ?>
                                        </td>
                                        <td style="font-weight: 700; color: var(--hudwhite);"><?php echo htmlspecialchars($n['title']); ?></td>
                                        <td>
                                            <?php if ($n['badge_type'] !== 'Normal'): ?>
                                                <span class="badge-<?php echo strtolower($n['badge_type']); ?>" style="padding: 2px 8px; border-radius: 4px; font-size: 0.7rem; font-weight: 800; <?php echo $n['badge_type'] === 'Update' ? 'background: #1a2a4a; color: #3498db;' : 'background: rgba(231, 76, 60, 0.1); color: #e74c3c;'; ?>">
                                                    <?php echo $n['badge_type']; ?>
                                                </span>
                                            <?php else: ?>
                                                <span style="color: rgba(255,255,255,0.2); font-size: 0.8rem;">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><span style="color: var(--seelgreen); font-weight: 600;"><?php echo htmlspecialchars($n['author']); ?></span></td>
                                        <td style="font-size: 0.85rem; color: rgba(255,255,255,0.4);"><?php echo date('Y. m. d. H:i', (int)$n['created_at']); ?></td>
                                        <td style="text-align: center;">
                                            <div style="display: flex; justify-content: center; gap: 8px;">
                                                <a href="index.php?p=news_edit&id=<?php echo $n['id']; ?>" class="action-btn" title="Szerkesztés" style="color: #3498db;"><i class="fas fa-edit"></i></a>
                                                <a href="index.php?p=news_edit&delete=<?php echo $n['id']; ?>" class="action-btn" title="Törlés" style="color: #e74c3c;" onclick="return confirm('Biztosan törölni szeretnéd ezt a hírt?');"><i class="fas fa-trash-alt"></i></a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach;
                            endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php elseif ($page === 'news_edit' && $adminLevel >= 7 && isset($_GET['id'])): 
                $editId = (int)$_GET['id'];
                $stmtGet = $pdo->prepare('SELECT * FROM news WHERE id = ?');
                $stmtGet->execute([$editId]);
                $editNews = $stmtGet->fetch(PDO::FETCH_ASSOC);

                if (!$editNews):
                    echo "<p style='color: white; padding: 20px;'>A keresett hír nem található.</p>";
                else: ?>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
                        <div>
                            <h2 style="font-size: 1.8rem; font-weight: 800; color: var(--hudwhite); margin-bottom: 5px;">Hír Szerkesztése</h2>
                            <p style="color: rgba(255,255,255,0.4); font-size: 0.9rem;">Módosítsd a kiválasztott hír adatait.</p>
                        </div>
                        <a href="index.php?p=news_list" style="color: var(--hudwhite); text-decoration: none; font-weight: 600; font-size: 0.9rem; transition: opacity 0.2s;" onmouseover="this.style.opacity='0.7'" onmouseout="this.style.opacity='1'">
                            <i class="fas fa-arrow-left"></i> Vissza a listához
                        </a>
                    </div>

                    <div class="news-creation-panel" style="background: var(--seelgrey2); border: 1px solid var(--seelgrey); border-radius: 12px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.2);">
                        <form method="POST" style="display: grid; grid-template-columns: 1fr 300px; gap: 0;">
                            <input type="hidden" name="news_id" value="<?php echo $editNews['id']; ?>">
                            
                            <!-- Bal oldal: Tartalom -->
                            <div style="padding: 30px; border-right: 1px solid var(--seelgrey);">
                                <div style="margin-bottom: 25px;">
                                    <label style="display: block; margin-bottom: 10px; color: var(--hudwhite); font-weight: 700; font-size: 0.9rem; text-transform: uppercase; letter-spacing: 0.5px;">Hír címe</label>
                                    <input type="text" name="news_title" required value="<?php echo htmlspecialchars($editNews['title']); ?>" 
                                        style="width: 100%; padding: 15px; background: rgba(0,0,0,0.2); border: 1px solid var(--seelgrey); border-radius: 8px; color: white; font-size: 1.1rem; font-weight: 600; outline: none;">
                                </div>

                                <div style="margin-bottom: 0;">
                                    <label style="display: block; margin-bottom: 10px; color: var(--hudwhite); font-weight: 700; font-size: 0.9rem; text-transform: uppercase; letter-spacing: 0.5px;">Tartalom</label>
                                    <textarea name="news_content" required rows="15" 
                                        style="width: 100%; padding: 15px; background: rgba(0,0,0,0.2); border: 1px solid var(--seelgrey); border-radius: 8px; color: rgba(255,255,255,0.8); font-size: 1rem; line-height: 1.6; resize: none; outline: none;"><?php echo htmlspecialchars($editNews['content']); ?></textarea>
                                </div>
                            </div>

                            <!-- Jobb oldal: Beállítások -->
                            <div style="padding: 30px; background: rgba(0,0,0,0.1);">
                                <div style="margin-bottom: 25px;">
                                    <label style="display: block; margin-bottom: 10px; color: var(--hudwhite); font-weight: 700; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.5px;">Kategória / Jelvény</label>
                                    <div style="display: flex; flex-direction: column; gap: 10px;">
                                        <label style="display: flex; align-items: center; gap: 10px; cursor: pointer; padding: 10px; background: rgba(255,255,255,0.03); border-radius: 6px;">
                                            <input type="radio" name="news_badge" value="Update" <?php echo $editNews['badge_type'] === 'Update' ? 'checked' : ''; ?> style="accent-color: var(--seelgreen);">
                                            <span style="color: white; font-weight: 600;">Update</span>
                                        </label>
                                        <label style="display: flex; align-items: center; gap: 10px; cursor: pointer; padding: 10px; background: rgba(255,255,255,0.03); border-radius: 6px;">
                                            <input type="radio" name="news_badge" value="Hotfix" <?php echo $editNews['badge_type'] === 'Hotfix' ? 'checked' : ''; ?> style="accent-color: var(--seelred);">
                                            <span style="color: white; font-weight: 600;">Hotfix</span>
                                        </label>
                                        <label style="display: flex; align-items: center; gap: 10px; cursor: pointer; padding: 10px; background: rgba(255,255,255,0.03); border-radius: 6px;">
                                            <input type="radio" name="news_badge" value="Normal" <?php echo $editNews['badge_type'] === 'Normal' ? 'checked' : ''; ?> style="accent-color: var(--seellightgrey);">
                                            <span style="color: white; font-weight: 600;">Normal</span>
                                        </label>
                                    </div>
                                </div>

                                <div style="margin-bottom: 30px;">
                                    <label style="display: block; margin-bottom: 10px; color: var(--hudwhite); font-weight: 700; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.5px;">Imgur Kép Link</label>
                                    <input type="url" name="news_image" value="<?php echo htmlspecialchars($editNews['image_url']); ?>" placeholder="https://i.imgur.com/..." 
                                        style="width: 100%; padding: 12px; background: rgba(0,0,0,0.2); border: 1px solid var(--seelgrey); border-radius: 8px; color: white; font-size: 0.9rem; outline: none;">
                                </div>

                                <button type="submit" name="news_update" style="width: 100%; padding: 15px; cursor: pointer; font-weight: 700; border: none; border-radius: 8px; display: flex; align-items: center; justify-content: center; gap: 10px; background: #fdfdfd; color: #f9d343; font-size: 1rem; box-shadow: 0 4px 15px rgba(0,0,0,0.2);">
                                    <i class="fas fa-save" style="color: #f9d343;"></i> Módosítások mentése
                                </button>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>
            <?php elseif ($page === 'players' && $adminLevel >= 3): ?>
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
                    <div>
                        <h2 style="font-size: 1.8rem; font-weight: 800; color: var(--hudwhite); margin-bottom: 5px;">Játékos Keresés</h2>
                        <p style="color: rgba(255,255,255,0.4); font-size: 0.9rem;">Keress a regisztrált felhasználók között.</p>
                    </div>
                </div>

                <div class="search-container" style="margin-bottom: 30px; background: var(--seelgrey2); padding: 20px; border-radius: 12px; border: 1px solid var(--seelgrey);">
                    <form method="GET" action="index.php" style="display: flex; gap: 15px;">
                        <input type="hidden" name="p" value="players">
                        <input type="text" name="search" placeholder="Felhasználónév, Email, Serial vagy Account ID..." value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>" 
                            style="flex: 1; padding: 12px 20px; background: rgba(0,0,0,0.2); border: 1px solid var(--seelgrey); border-radius: 8px; color: white; outline: none;">
                        <button type="submit" class="btn-action" style="padding: 0 25px; height: 45px; background: var(--seelblue); color: white; border: none; border-radius: 8px; font-weight: 700; cursor: pointer;">
                            <i class="fas fa-search"></i> Keresés
                        </button>
                    </form>
                </div>

                <div class="players-grid" style="display: grid; grid-template-columns: repeat(8, 1fr); gap: 15px;">
                    <?php
                    $search = $_GET['search'] ?? '';
                    if (!empty($search)) {
                        $searchQuery = "%" . $search . "%";
                        $stmtSearch = $pdo->prepare('SELECT accountId, username, adminLevel, adminNick, avatarShape, avatarZoom, avatarPosX, avatarPosY FROM accounts WHERE username LIKE ? OR email LIKE ? OR serial LIKE ? OR accountId = ? LIMIT 64');
                        $stmtSearch->execute([$searchQuery, $searchQuery, $searchQuery, (int)$search]);
                        $results = $stmtSearch->fetchAll(PDO::FETCH_ASSOC);
                    } else {
                        $stmtSearch = $pdo->prepare('SELECT accountId, username, adminLevel, adminNick, avatarShape, avatarZoom, avatarPosX, avatarPosY FROM accounts ORDER BY accountId DESC LIMIT 64');
                        $stmtSearch->execute();
                        $results = $stmtSearch->fetchAll(PDO::FETCH_ASSOC);
                    }

                    if (empty($results)) {
                        echo '<div style="grid-column: span 8; text-align: center; padding: 50px; color: rgba(255,255,255,0.2);">Nincs találat a keresésre.</div>';
                    } else {
                        foreach ($results as $r) {
                            $rankData = getAdminTitle((int)$r['adminLevel']);

                            $avatarFile = null;
                            foreach(['png','jpg','jpeg','webp','gif'] as $ext) {
                                if (file_exists("../bg/avatars/" . $r['accountId'] . "." . $ext)) {
                                    $avatarFile = "../bg/avatars/" . $r['accountId'] . "." . $ext;
                                    break;
                                }
                            }

                            $borderRadius = ($r['avatarShape'] === 'square') ? '8px' : '50%';
                            $zoom = $r['avatarZoom'] ?: 1.0;
                            $posX = $r['avatarPosX'] ?? 50;
                            $posY = $r['avatarPosY'] ?? 50;
                            ?>
                            <a href="../ucp/profile.php?view_accountId=<?php echo $r['accountId']; ?>" class="player-card" style="text-decoration: none; background: var(--seelgrey2); border: 1px solid var(--seelgrey); border-radius: 10px; padding: 15px; text-align: center; transition: all 0.2s;" onmouseover="this.style.borderColor='var(--seelblue)'; this.style.transform='translateY(-3px)';" onmouseout="this.style.borderColor='var(--seelgrey)'; this.style.transform='translateY(0)';">
                                <div style="width: 50px; height: 50px; background: var(--seelgrey3); border-radius: <?php echo $borderRadius; ?>; margin: 0 auto 10px; display: flex; align-items: center; justify-content: center; color: var(--seellightgrey); overflow: hidden; border: 2px solid rgba(255,255,255,0.05);">
                                    <?php if ($avatarFile): ?>
                                        <img src="<?php echo $avatarFile; ?>?t=<?php echo time(); ?>" style="width: 100%; height: 100%; object-fit: cover; object-position: <?php echo $posX; ?>% <?php echo $posY; ?>%; transform: scale(<?php echo $zoom; ?>);">
                                    <?php else: ?>
                                        <i class="fas fa-user"></i>
                                    <?php endif; ?>
                                </div>
                                <div style="font-weight: 700; color: white; font-size: 0.85rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="<?php echo htmlspecialchars($r['username']); ?>">
                                    <?php echo htmlspecialchars($r['username']); ?>
                                </div>
                                <div style="font-size: 0.7rem; color: rgba(255,255,255,0.3); margin-top: 4px;">ID: #<?php echo $r['accountId']; ?></div>
                                <?php if ($r['adminLevel'] > 0): ?>
                                    <div style="font-size: 0.65rem; color: <?php echo $rankData['color']; ?>; margin-top: 5px; font-weight: 600;">
                                        <i class="fas <?php echo $rankData['icon']; ?>"></i> <?php echo $rankData['title']; ?>
                                    </div>
                                <?php endif; ?>
                            </a>
                            <?php
                        }
                    }
                    ?>
                </div>
            <?php elseif ($page === 'server_management' && $adminLevel >= 7): ?>
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
                    <div>
                        <h2 style="font-size: 1.8rem; font-weight: 800; color: var(--hudwhite); margin-bottom: 5px;">Szerver Kezelés</h2>
                        <p style="color: rgba(255,255,255,0.4); font-size: 0.9rem;">Állítsd be, hogy jelenleg ki csatlakozhat a szerverre.</p>
                    </div>
                    <?php if (isset($_GET['success'])): ?>
                        <div style="background: rgba(60, 184, 130, 0.15); border: 1px solid var(--seelgreen); color: var(--seelgreen); padding: 10px 20px; border-radius: 8px; font-weight: 600; animation: fadeIn 0.3s ease;">
                            <i class="fas fa-check-circle"></i> Beállítások sikeresen mentve!
                        </div>
                    <?php endif; ?>
                </div>

                <?php
                $stmtStatus = $pdo->query('SELECT ServerClosed FROM serverdatas WHERE dbID = 1');
                $serverData = $stmtStatus->fetch(PDO::FETCH_ASSOC);
                $currentStatus = (int)($serverData['ServerClosed'] ?? 0);
                ?>

                <div class="server-status-container" style="background: var(--seelgrey2); border: 1px solid var(--seelgrey); border-radius: 12px; padding: 30px; box-shadow: 0 10px 30px rgba(0,0,0,0.2);">
                    <form method="POST">
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px;">
                            <!-- Option 0: Everyone -->
                            <label style="cursor: pointer; position: relative;">
                                <input type="radio" name="server_status" value="0" <?php echo $currentStatus === 0 ? 'checked' : ''; ?> style="display: none;" id="status0">
                                <div class="status-card <?php echo $currentStatus === 0 ? 'active' : ''; ?>" onclick="selectStatus(0)" id="card0" style="background: rgba(255,255,255,0.03); border: 2px solid var(--seelgrey); border-radius: 10px; padding: 20px; text-align: center; transition: all 0.3s;">
                                    <i class="fas fa-users" style="font-size: 2rem; margin-bottom: 15px; color: var(--seelgreen);"></i>
                                    <h3 style="color: white; margin-bottom: 10px; font-size: 1.1rem;">Mindenki</h3>
                                    <p style="font-size: 0.8rem; color: rgba(255,255,255,0.4);">A szerver nyitva áll minden játékos számára.</p>
                                </div>
                            </label>

                            <!-- Option 1: Staff & Testers -->
                            <label style="cursor: pointer; position: relative;">
                                <input type="radio" name="server_status" value="1" <?php echo $currentStatus === 1 ? 'checked' : ''; ?> style="display: none;" id="status1">
                                <div class="status-card <?php echo $currentStatus === 1 ? 'active' : ''; ?>" onclick="selectStatus(1)" id="card1" style="background: rgba(255,255,255,0.03); border: 2px solid var(--seelgrey); border-radius: 10px; padding: 20px; text-align: center; transition: all 0.3s;">
                                    <i class="fas fa-user-check" style="font-size: 2rem; margin-bottom: 15px; color: var(--seelblue);"></i>
                                    <h3 style="color: white; margin-bottom: 10px; font-size: 1.1rem;">Staff & Tester</h3>
                                    <p style="font-size: 0.8rem; color: rgba(255,255,255,0.4);">Csak a staffok és a bétateszterek léphetnek be.</p>
                                </div>
                            </label>

                            <!-- Option 2: Staff Only -->
                            <label style="cursor: pointer; position: relative;">
                                <input type="radio" name="server_status" value="2" <?php echo $currentStatus === 2 ? 'checked' : ''; ?> style="display: none;" id="status2">
                                <div class="status-card <?php echo $currentStatus === 2 ? 'active' : ''; ?>" onclick="selectStatus(2)" id="card2" style="background: rgba(255,255,255,0.03); border: 2px solid var(--seelgrey); border-radius: 10px; padding: 20px; text-align: center; transition: all 0.3s;">
                                    <i class="fas fa-shield-alt" style="font-size: 2rem; margin-bottom: 15px; color: var(--seelyellow);"></i>
                                    <h3 style="color: white; margin-bottom: 10px; font-size: 1.1rem;">Csak Staff</h3>
                                    <p style="font-size: 0.8rem; color: rgba(255,255,255,0.4);">Csak a vezetőség és a staff tagok léphetnek be.</p>
                                </div>
                            </label>

                            <!-- Option 3: Maintenance -->
                            <label style="cursor: pointer; position: relative;">
                                <input type="radio" name="server_status" value="3" <?php echo $currentStatus === 3 ? 'checked' : ''; ?> style="display: none;" id="status3">
                                <div class="status-card <?php echo $currentStatus === 3 ? 'active' : ''; ?>" onclick="selectStatus(3)" id="card3" style="background: rgba(255,255,255,0.03); border: 2px solid var(--seelgrey); border-radius: 10px; padding: 20px; text-align: center; transition: all 0.3s;">
                                    <i class="fas fa-tools" style="font-size: 2rem; margin-bottom: 15px; color: var(--seelred);"></i>
                                    <h3 style="color: white; margin-bottom: 10px; font-size: 1.1rem;">Karbantartás</h3>
                                    <p style="font-size: 0.8rem; color: rgba(255,255,255,0.4);">Teljes lezárás, csak magas szintű adminoknak.</p>
                                </div>
                            </label>
                        </div>

                        <style>
                            .status-card.active { border-color: var(--seelblue) !important; background: rgba(49, 154, 215, 0.05) !important; box-shadow: 0 0 15px rgba(49, 154, 215, 0.2); }
                            .status-card:hover { border-color: rgba(49, 154, 215, 0.5); }
                        </style>

                        <script>
                            function selectStatus(val) {
                                document.querySelectorAll('.status-card').forEach(c => c.classList.remove('active'));
                                document.getElementById('card' + val).classList.add('active');
                                document.getElementById('status' + val).checked = true;
                            }
                        </script>

                        <div style="text-align: right;">
                            <button type="submit" name="update_server_status" style="padding: 12px 30px; background: var(--seelgreen); color: white; border: none; border-radius: 8px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 10px; transition: transform 0.2s;" onmouseover="this.style.transform='scale(1.05)'" onmouseout="this.style.transform='scale(1)'">
                                <i class="fas fa-save"></i> Beállítások mentése
                            </button>
                        </div>
                    </form>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <footer class="footer-minimal">
        <div class="container">
            <p>© 2026 Admin Center - Minden jog fenntartva!</p>
        </div>
    </footer>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var toggles = document.querySelectorAll('[data-toggle="submenu"]');
            toggles.forEach(function(toggle) {
                toggle.addEventListener('click', function() {
                    var parent = this.parentElement;
                    parent.classList.toggle('open');
                });
            });
        });
    </script>
</body>
</html>
