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

if ($pdo) {
    $stmt = $pdo->prepare('SELECT accountId, username, email, premiumPoints, lastOnline, serial, adminLevel, online, osvenyPrio, registeredAt FROM accounts WHERE accountId = ? LIMIT 1');
    $stmt->execute([$accountId]);
    $account = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

    if ($account && $isAdminViewing) {
        $username = htmlspecialchars($account['username'], ENT_QUOTES, 'UTF-8');
    }

    $stmtChar = $pdo->prepare('SELECT characterId, name, money, bankMoney, playedMinutes, coins, UNIX_TIMESTAMP(lastOnline) AS lastOnlineTs FROM characters WHERE accountId = ? ORDER BY lastOnline DESC LIMIT 1');
    $stmtChar->execute([$accountId]);
    $character = $stmtChar->fetch(PDO::FETCH_ASSOC) ?: null;
}
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>XINE-GAME - Felhasználói panel</title>
    <meta name="description" content="SeelMTA felhasználói vezérlőpult - Kezeld fiókodat és karaktereidet.">
    <link rel="stylesheet" href="../assets/style.css">
    <link rel="icon" type="image/png" href="../servers/4.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <header id="navbar">
    <?php if ($isAdminViewing): ?>
    <div style="background: var(--seelorange); color: white; text-align: center; padding: 10px; font-weight: 700; position: sticky; top: 0; z-index: 1001; box-shadow: 0 2px 10px rgba(0,0,0,0.3);">
        <i class="fas fa-user-shield"></i> ADMIN NÉZET: Éppen egy másik felhasználó fiókját tekinted meg (ID: #<?php echo $accountId; ?>)
        <a href="../admin/index.php?p=players" style="margin-left: 20px; color: white; text-decoration: underline; font-size: 0.8rem;">Vissza a kereséshez</a>
    </div>
    <?php endif; ?>
        <div class="container nav-container">
            <div class="nav-left">
                <a href="ucp.php<?php echo $isAdminViewing ? '?view_accountId='.$accountId : ''; ?>" class="nav-brand-container">
                    <img src="../servers/4.png" alt="Logo" class="nav-logo">
                </a>
            </div>
            <div class="nav-center"></div>
            <nav class="nav-right">
                <ul class="nav-links">
                    <li><a href="#social"><i class="fas fa-users"></i> Közösség</a></li>
                    <li><a href="https://multitheftauto.com/" class="nav-btn btn-download"><i class="fas fa-download"></i> SEELMTA LETÖLTÉSE</a></li>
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
                            <a href="profile.php?action=serial" class="nav-user-link">Serial váltás</a>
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

    <div class="ucp-top-bg"></div>

    <section class="ucp-dashboard" id="home">
        <div class="container ucp-main-grid">
            <div class="ucp-news-column">
                <div class="news-container-title">
                    <i class="fas fa-newspaper"></i> HÍREK & FRISSÍTÉSEK
                </div>
                
                <div class="news-list-grid">
                    <?php
                    $stmtNews = $pdo->query('SELECT * FROM news ORDER BY created_at DESC LIMIT 6');
                    $newsList = $stmtNews->fetchAll(PDO::FETCH_ASSOC);

                    if (empty($newsList)): ?>
                        <div class="news-card-empty">
                            <i class="fas fa-info-circle"></i> Jelenleg nincsenek friss hírek.
                        </div>
                    <?php else:
                        foreach ($newsList as $news): 
                            $badgeClass = '';
                            $badgeLabel = $news['badge_type'];
                            if ($badgeLabel === 'Update') $badgeClass = 'badge-news-update';
                            elseif ($badgeLabel === 'Hotfix') $badgeClass = 'badge-news-hotfix';
                    ?>
                            <article class="news-card-premium">
                                <?php if (!empty($news['image_url'])): ?>
                                    <div class="news-card-image-wrapper">
                                        <img src="<?php echo htmlspecialchars($news['image_url']); ?>" alt="News">
                                        <div class="news-card-image-overlay"></div>
                                        <div class="news-card-icon-small">
                                            <img src="../servers/4.png" alt="Icon">
                                        </div>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="news-card-main-content">
                                    <div class="news-card-top-info">
                                        <div class="news-card-title-group">
                                            <h4 class="news-card-title-text"><?php echo htmlspecialchars($news['title']); ?></h4>
                                            <span class="news-card-date-text"><?php echo date('Y. m. d.', (int)$news['created_at']); ?>.</span>
                                        </div>
                                        <?php if ($badgeLabel !== 'Normal'): ?>
                                            <div class="news-card-badge-container">
                                                <span class="news-badge <?php echo $badgeClass; ?>"><?php echo $badgeLabel; ?></span>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="news-card-divider-line"></div>

                                    <div class="news-card-body-text">
                                        <div class="news-card-body-content"><?php echo nl2br(htmlspecialchars($news['content'])); ?></div>
                                    </div>

                                    <div class="news-card-footer-center">
                                        <a href="#" class="news-card-more-link" 
                                           data-title="<?php echo htmlspecialchars($news['title']); ?>"
                                           data-date="<?php echo date('Y. m. d.', (int)$news['created_at']); ?>."
                                           data-image="<?php echo htmlspecialchars($news['image_url']); ?>"
                                           data-content="<?php echo htmlspecialchars($news['content']); ?>"
                                           data-badge="<?php echo $badgeLabel; ?>"
                                           data-badge-class="<?php echo $badgeClass; ?>">Több</a>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach;
                    endif; ?>
                </div>
            </div>

            <div class="ucp-right-column">
                <div class="ucp-grid">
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
                                    <?php if ($account && (int)$account['osvenyPrio'] > 0): ?>
                                        <i class="fas fa-check" style="color: var(--seelgreen);"></i> Aktív
                                    <?php else: ?>
                                        <i class="fas fa-times"></i> Nincs
                                    <?php endif; ?>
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
                            
                            <a href="profile.php" class="ucp-link-primary" style="margin-top: 16px; display: inline-block;">Profilom</a>
                        </div>
                    </div>
                    
            </div>
        </div>
    </section>

    <section id="requirements" class="requirements-section">
        <div class="container req-grid">
            <div class="req-card">
                <h3>Minimum rendszerkövetelmény</h3>
                <ul class="req-list">
                    <li><strong>Operációs rendszer:</strong> Windows 10</li>
                    <li><strong>CPU:</strong> Intel Core 2 Quad CPU Q6600 @ 2.40GHz (4 CPUs) / AMD Phenom 9850 Quad-Core Processor (4 CPUs) @ 2.5GHz</li>
                    <li><strong>RAM:</strong> 6GB</li>
                    <li><strong>Videókártya:</strong> NVIDIA 9800 GT 1GB / AMD HD 4870 1GB</li>
                    <li><strong>Felbontás:</strong> legalább 1600x900</li>
                    <li><strong>Tárhely:</strong> 10GB</li>
                </ul>
            </div>
            <div class="req-card">
                <h3>Ajánlott rendszerkövetelmény</h3>
                <ul class="req-list">
                    <li><strong>Operációs rendszer:</strong> Windows 10/11</li>
                    <li><strong>CPU:</strong> Intel Core i5 3470 @ 3.2GHz (4 CPUs) / AMD X8 FX-8350 @ 4GHz (8 CPUs)</li>
                    <li><strong>RAM:</strong> 12GB</li>
                    <li><strong>Videókártya:</strong> NVIDIA GTX 660 2GB / AMD HD 7870 2GB</li>
                    <li><strong>Felbontás:</strong> legalább 1920x1080</li>
                    <li><strong>Tárhely:</strong> 15GB (SSD)</li>
                </ul>
            </div>
        </div>
    </section>

    <section id="social" class="social-banner">
        <div class="container social-container">
            <a href="https://discord.gg/xinerp" target="_blank" class="social-pod discord">
                <i class="fab fa-discord"></i>
            </a>
            <a href="https://www.tiktok.com/-" target="_blank" class="social-pod tiktok">
                <i class="fab fa-tiktok"></i>
            </a>
        </div>
    </section>

    <footer class="footer-minimal">
        <div class="container">
            <p>© 2026 Minden jog fenntartva!</p>
            <p class="footer-contact"><i class="fas fa-envelope"></i> Kapcsolatfelvétel: <a href="mailto:support@xine-game.hu">support@xine-game.hu</a></p>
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
            var timerId;

            function formatTime(sec) {
                var m = Math.floor(sec / 60);
                var s = sec % 60;
                return (m < 10 ? '0' + m : m) + ':' + (s < 10 ? '0' + s : s);
            }

            function showModal() {
                if (!modal) return;
                modal.classList.add('active');
                modal.setAttribute('aria-hidden', 'false');
            }
            function updateNavLabel() {
                if (navLabel) {
                    navLabel.textContent = baseName + ' (' + formatTime(remaining) + ')';
                }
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
                timerId = setInterval(tick, 1000);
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
        })();
    </script>
    <div id="newsModal" class="news-modal-overlay">
        <div class="news-modal-content">
            <div class="news-modal-close" id="closeNewsModal">&times;</div>
            <div class="news-modal-image-container" id="modalImageContainer">
                <img src="" alt="News Image" id="modalImage">
                <div class="news-modal-image-overlay"></div>
            </div>
            <div class="news-modal-body">
                <div class="news-modal-header">
                    <div class="news-modal-title-group">
                        <h2 id="modalTitle"></h2>
                        <span id="modalDate" class="news-card-date-text"></span>
                    </div>
                    <div id="modalBadgeContainer"></div>
                </div>
                <div class="news-card-divider-line"></div>
                <div class="news-modal-text" id="modalText"></div>
            </div>
        </div>
    </div>

    <script src="../assets/js/jquery.min.js"></script>
    <script>
        const modal = document.getElementById('newsModal');
        const moreLinks = document.querySelectorAll('.news-card-more-link');
        const closeModal = document.getElementById('closeNewsModal');

        moreLinks.forEach(link => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                
                const title = link.getAttribute('data-title');
                const date = link.getAttribute('data-date');
                const image = link.getAttribute('data-image');
                const content = link.getAttribute('data-content');
                const badge = link.getAttribute('data-badge');
                const badgeClass = link.getAttribute('data-badge-class');

                document.getElementById('modalTitle').innerText = title;
                document.getElementById('modalDate').innerText = date;

                document.getElementById('modalText').innerHTML = content.replace(/\n/g, '<br>');

                const imgContainer = document.getElementById('modalImageContainer');
                if (image) {
                    document.getElementById('modalImage').src = image;
                    imgContainer.style.display = 'block';
                } else {
                    imgContainer.style.display = 'none';
                }

                const badgeContainer = document.getElementById('modalBadgeContainer');
                badgeContainer.innerHTML = '';
                if (badge && badge !== 'Normal') {
                    const span = document.createElement('span');
                    span.className = 'news-badge ' + badgeClass;
                    span.innerText = badge;
                    badgeContainer.appendChild(span);
                }

                modal.classList.add('active');
                document.body.style.overflow = 'hidden';
            });
        });

        closeModal.addEventListener('click', () => {
            modal.classList.remove('active');
            document.body.style.overflow = 'auto';
        });

        window.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.classList.remove('active');
                document.body.style.overflow = 'auto';
            }
        });
    </script>
</body>
</html>
