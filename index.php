<!DOCTYPE html>
<html lang="hu">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>XINE-GAME</title>
    <meta name="description"
        content="Csatlakozz a XineMTA közösségéhez!">
    <link rel="stylesheet" href="assets/style.css">
    <link rel="icon" type="image/png" href="servers/4.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body>

    <header id="navbar">
        <div class="container nav-container">
            <div class="nav-left">
                <a href="#home" class="nav-brand-container">
                    <img src="servers/4.png" alt="Logo" class="nav-logo">
                    <span class="domain-brand">XINE-GAME.HU</span>
                </a>
            </div>
            <div class="nav-center">
            </div>
            <nav class="nav-right">
                <ul class="nav-links">
                    <li><a href="#social"><i class="fas fa-users"></i> Közösség</a></li>
                    <li><a href="ucp/ucp.html" target="_blank"><i class="fas fa-user-cog"></i> UCP</a></li>
                    <li><a href="https://multitheftauto.com/" class="nav-btn btn-download"><i
                                class="fas fa-download"></i> XINEMTA LETÖLTÉSE</a>
                    </li>
                </ul>
                <div class="mobile-menu-btn">
                    <i class="fas fa-bars"></i>
                </div>
            </nav>
        </div>
    </header>

    <section id="home" class="hero">
        <div class="hero-overlay"></div>
        <div class="container hero-content">
            <div class="hero-logo-container fade-in">
                <img src="servers/4.png" alt="XINE-GAME Logo" class="hero-logo">
            </div>
            <h1 class="fade-in delay-1">Üdvözlünk a <span class="highlight">XINE-GAME</span> oldalán!</h1>

            <div class="hero-features fade-in delay-2" style="display: flex; gap: 30px; margin-top: 50px; justify-content: center; flex-wrap: wrap; width: 100%; max-width: 1000px;">
                <div class="feature-item" style="background: rgba(255,255,255,0.03); padding: 25px; border-radius: 12px; border: 1px solid rgba(255,255,255,0.05); flex: 1; min-width: 250px; transition: all 0.3s ease; text-align: center; backdrop-filter: blur(5px);">
                    <i class="fas fa-code" style="font-size: 2rem; color: var(--seelgreen); margin-bottom: 15px; display: block;"></i>
                    <h3 style="color: white; margin-bottom: 10px; font-size: 1.1rem;">Egyedi Rendszerek</h3>
                    <p style="color: rgba(255,255,255,0.6); font-size: 0.9rem;">Saját fejlesztésű scriptek és funkciók, amiket máshol nem találsz meg.</p>
                </div>
                <div class="feature-item" style="background: rgba(255,255,255,0.03); padding: 25px; border-radius: 12px; border: 1px solid rgba(255,255,255,0.05); flex: 1; min-width: 250px; transition: all 0.3s ease; text-align: center; backdrop-filter: blur(5px);">
                    <i class="fas fa-users" style="font-size: 2rem; color: var(--seelblue); margin-bottom: 15px; display: block;"></i>
                    <h3 style="color: white; margin-bottom: 10px; font-size: 1.1rem;">Aktív Közösség</h3>
                    <p style="color: rgba(255,255,255,0.6); font-size: 0.9rem;">Barátságos közösség és segítőkész admincsapat vár téged nap mint nap.</p>
                </div>
                <div class="feature-item" style="background: rgba(255,255,255,0.03); padding: 25px; border-radius: 12px; border: 1px solid rgba(255,255,255,0.05); flex: 1; min-width: 250px; transition: all 0.3s ease; text-align: center; backdrop-filter: blur(5px);">
                    <i class="fas fa-rocket" style="font-size: 2rem; color: var(--seelyellow); margin-bottom: 15px; display: block;"></i>
                    <h3 style="color: white; margin-bottom: 10px; font-size: 1.1rem;">Stabil Teljesítmény</h3>
                    <p style="color: rgba(255,255,255,0.6); font-size: 0.9rem;">Lag-mentes játékmenet és kiváló szerver sebesség a legjobb élményért.</p>
                </div>
            </div>
            <style>
                .feature-item:hover {
                    transform: translateY(-10px);
                    background: rgba(255,255,255,0.06);
                    border-color: rgba(255,255,255,0.1);
                    box-shadow: 0 15px 30px rgba(0,0,0,0.3);
                }
            </style>

        </div>
    </section>

    <section id="requirements" class="requirements-section">
        <div class="container">
            <h2 class="section-title fade-in">Rendszerkövetelmények</h2>
            <div class="req-grid">
                <div class="req-card minimum fade-in delay-1">
                    <div class="req-card-header">
                        <i class="fas fa-microchip header-icon"></i>
                        <h3>Minimum Követelmény</h3>
                    </div>
                    <div class="req-content">
                        <div class="req-item">
                            <i class="fab fa-windows"></i>
                            <div class="req-details">
                                <span class="req-label">Operációs rendszer</span>
                                <span class="req-value">Windows 10 (64-bit)</span>
                            </div>
                        </div>
                        <div class="req-item">
                            <i class="fas fa-microchip"></i>
                            <div class="req-details">
                                <span class="req-label">Processzor (CPU)</span>
                                <span class="req-value">Intel Core 2 Quad Q6600 / AMD Phenom 9850</span>
                            </div>
                        </div>
                        <div class="req-item">
                            <i class="fas fa-memory"></i>
                            <div class="req-details">
                                <span class="req-label">Memória (RAM)</span>
                                <span class="req-value">6GB DDR3/DDR4</span>
                            </div>
                        </div>
                        <div class="req-item">
                            <i class="fas fa-vr-cardboard"></i>
                            <div class="req-details">
                                <span class="req-label">Videókártya (GPU)</span>
                                <span class="req-value">NVIDIA 9800 GT 1GB / AMD HD 4870 1GB</span>
                            </div>
                        </div>
                        <div class="req-item">
                            <i class="fas fa-desktop"></i>
                            <div class="req-details">
                                <span class="req-label">Felbontás</span>
                                <span class="req-value">Legalább 1600x900 pixel</span>
                            </div>
                        </div>
                        <div class="req-item">
                            <i class="fas fa-hdd"></i>
                            <div class="req-details">
                                <span class="req-label">Szabad tárhely</span>
                                <span class="req-value">10GB HDD</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="req-card recommended fade-in delay-2">
                    <div class="req-card-header">
                        <i class="fas fa-rocket header-icon"></i>
                        <h3>Ajánlott Követelmény</h3>
                    </div>
                    <div class="req-content">
                        <div class="req-item">
                            <i class="fab fa-windows"></i>
                            <div class="req-details">
                                <span class="req-label">Operációs rendszer</span>
                                <span class="req-value">Windows 10/11 (64-bit)</span>
                            </div>
                        </div>
                        <div class="req-item">
                            <i class="fas fa-microchip"></i>
                            <div class="req-details">
                                <span class="req-label">Processzor (CPU)</span>
                                <span class="req-value">Intel Core i5 3470 / AMD X8 FX-8350</span>
                            </div>
                        </div>
                        <div class="req-item">
                            <i class="fas fa-memory"></i>
                            <div class="req-details">
                                <span class="req-label">Memória (RAM)</span>
                                <span class="req-value">12GB DDR4</span>
                            </div>
                        </div>
                        <div class="req-item">
                            <i class="fas fa-vr-cardboard"></i>
                            <div class="req-details">
                                <span class="req-label">Videókártya (GPU)</span>
                                <span class="req-value">NVIDIA GTX 660 2GB / AMD HD 7870 2GB</span>
                            </div>
                        </div>
                        <div class="req-item">
                            <i class="fas fa-desktop"></i>
                            <div class="req-details">
                                <span class="req-label">Felbontás</span>
                                <span class="req-value">1920x1080 (FullHD) vagy több</span>
                            </div>
                        </div>
                        <div class="req-item">
                            <i class="fas fa-bolt"></i>
                            <div class="req-details">
                                <span class="req-label">Szabad tárhely</span>
                                <span class="req-value">15GB SSD ajánlott</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <section id="social" class="social-banner">
        <div class="container social-container">
            <a href="https://discord.gg/seelmta" target="_blank" class="social-pod discord">
                <i class="fab fa-discord"></i>
            </a>
            <a href="https://www.tiktok.com/@seelmta" target="_blank" class="social-pod tiktok">
                <i class="fab fa-tiktok"></i>
            </a>
        </div>
    </section>

    <footer class="footer-minimal">
        <div class="container">
            <p>© 2026 Minden jog fenntartva!</p>
            <p class="footer-contact"><i class="fas fa-envelope"></i> Kapcsolatfelvétel: <a
                    href="mailto:support@xine-game.hu">support@xine-game.hu</a></p>
        </div>
    </footer>

    <script src="assets/script.js"></script>
</body>

</html>