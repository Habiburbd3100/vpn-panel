<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$settingsFile = __DIR__ . '/settings.json';

$defaultSettings = [
    "panel_name" => "RabbiDev Panel",
    "panel_version" => "1.0.0",
    "admin_name" => "admin",
    "support_link" => "",
    "default_protocol" => "XRAY WS",
    "default_dns" => "",
    "default_server_ip" => "",
    "theme_mode" => "dark",
    "notice_text" => "Welcome to RabbiDev Panel"
];

if (!file_exists($settingsFile)) {
    file_put_contents($settingsFile, json_encode($defaultSettings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

$settings = json_decode(file_get_contents($settingsFile), true);
if (!is_array($settings)) {
    $settings = $defaultSettings;
}

$currentPage = basename($_SERVER['PHP_SELF'] ?? '');

function isActivePage($fileName, $currentPage) {
    return $fileName === $currentPage ? 'active' : '';
}

$loggedAdmin = $_SESSION['admin'] ?? ($settings['admin_name'] ?? 'admin');
?>
<style>
:root{
    --sidebar-bg:#0b1220;
    --sidebar-border:#1e293b;
    --sidebar-text:#e2e8f0;
    --sidebar-muted:#94a3b8;
    --sidebar-accent:#38bdf8;
    --sidebar-hover:#111827;
    --sidebar-active:#1d4ed8;
    --sidebar-width:260px;
}

.sidebar{
    position:fixed;
    top:0;
    left:0;
    width:var(--sidebar-width);
    height:100vh;
    background:var(--sidebar-bg);
    border-right:1px solid var(--sidebar-border);
    display:flex;
    flex-direction:column;
    z-index:1000;
}

.sidebar-top{
    padding:20px 18px 14px 18px;
    border-bottom:1px solid var(--sidebar-border);
}

.sidebar-brand{
    font-size:28px;
    font-weight:800;
    line-height:1.1;
    color:var(--sidebar-accent);
    margin:0;
}

.sidebar-subtitle{
    margin-top:6px;
    font-size:13px;
    color:var(--sidebar-muted);
}

.sidebar-scroll{
    flex:1;
    overflow-y:auto;
    padding:14px 12px;
}

.sidebar-section{
    margin-bottom:18px;
}

.sidebar-section-title{
    font-size:12px;
    color:var(--sidebar-muted);
    text-transform:uppercase;
    letter-spacing:.08em;
    margin:10px 10px 8px 10px;
    font-weight:700;
}

.sidebar-menu{
    list-style:none;
    padding:0;
    margin:0;
}

.sidebar-menu li{
    margin-bottom:6px;
}

.sidebar-menu a{
    display:flex;
    align-items:center;
    gap:10px;
    text-decoration:none;
    color:var(--sidebar-text);
    padding:11px 12px;
    border-radius:10px;
    font-size:14px;
    font-weight:600;
    transition:.2s ease;
    background:transparent;
}

.sidebar-menu a:hover{
    background:var(--sidebar-hover);
}

.sidebar-menu a.active{
    background:var(--sidebar-active);
    color:#fff;
}

.sidebar-icon{
    width:18px;
    text-align:center;
    opacity:.95;
    font-size:15px;
}

.sidebar-footer{
    padding:14px 16px;
    border-top:1px solid var(--sidebar-border);
}

.sidebar-user{
    font-size:13px;
    color:var(--sidebar-text);
    margin-bottom:8px;
}

.sidebar-role{
    display:inline-block;
    font-size:11px;
    background:#1d4ed8;
    color:#dbeafe;
    padding:4px 8px;
    border-radius:999px;
    font-weight:700;
    margin-right:6px;
}

.sidebar-version{
    display:inline-block;
    font-size:11px;
    background:#0f172a;
    color:#93c5fd;
    padding:4px 8px;
    border-radius:999px;
    font-weight:700;
}

.sidebar-notice{
    margin-top:10px;
    font-size:11px;
    color:var(--sidebar-muted);
    line-height:1.5;
}

.sidebar-mobile-toggle{
    display:none;
    position:fixed;
    top:14px;
    left:14px;
    z-index:1101;
    background:#1d4ed8;
    color:#fff;
    border:none;
    border-radius:10px;
    width:42px;
    height:42px;
    font-size:18px;
    cursor:pointer;
    box-shadow:0 8px 20px rgba(0,0,0,.25);
}

.sidebar-overlay{
    display:none;
}

@media (max-width: 768px){
    .sidebar{
        transform:translateX(-100%);
        transition:.25s ease;
    }

    .sidebar.show{
        transform:translateX(0);
    }

    .sidebar-mobile-toggle{
        display:block;
    }

    .sidebar-overlay{
        position:fixed;
        inset:0;
        background:rgba(0,0,0,.55);
        z-index:999;
    }

    .sidebar-overlay.show{
        display:block;
    }
}
</style>

<button class="sidebar-mobile-toggle" onclick="toggleSidebar()">☰</button>
<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

<aside class="sidebar" id="panelSidebar">
    <div class="sidebar-top">
        <h1 class="sidebar-brand"><?php echo htmlspecialchars($settings['panel_name'] ?? 'RabbiDev Panel'); ?></h1>
        <div class="sidebar-subtitle">Server Management</div>
    </div>

    <div class="sidebar-scroll">
        <div class="sidebar-section">
            <div class="sidebar-section-title">Menu</div>
            <ul class="sidebar-menu">
                <li>
                    <a class="<?php echo isActivePage('index.php', $currentPage); ?>" href="index.php">
                        <span class="sidebar-icon">🏠</span>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a class="<?php echo isActivePage('premium.php', $currentPage); ?>" href="premium.php">
                        <span class="sidebar-icon">💎</span>
                        <span>Premium</span>
                    </a>
                </li>
                <li>
                    <a class="<?php echo isActivePage('reseller.php', $currentPage); ?>" href="reseller.php">
                        <span class="sidebar-icon">👥</span>
                        <span>Reseller</span>
                    </a>
                </li>
                <li>
                    <a class="<?php echo isActivePage('bulk.php', $currentPage); ?>" href="bulk.php">
                        <span class="sidebar-icon">📦</span>
                        <span>Bulk</span>
                    </a>
                </li>
                <li>
                    <a class="<?php echo isActivePage('logs.php', $currentPage); ?>" href="logs.php">
                        <span class="sidebar-icon">📝</span>
                        <span>Logs</span>
                    </a>
                </li>
            </ul>
        </div>

        <div class="sidebar-section">
            <div class="sidebar-section-title">Panel</div>
            <ul class="sidebar-menu">
                <li>
                    <a class="<?php echo isActivePage('json.php', $currentPage); ?>" href="json.php">
                        <span class="sidebar-icon">🧩</span>
                        <span>Json</span>
                    </a>
                </li>
                <li>
                    <a class="<?php echo isActivePage('dns.php', $currentPage); ?>" href="dns.php">
                        <span class="sidebar-icon">🌐</span>
                        <span>Dns</span>
                    </a>
                </li>
                <li>
                    <a class="<?php echo isActivePage('server.php', $currentPage); ?>" href="server.php">
                        <span class="sidebar-icon">🖥️</span>
                        <span>Server</span>
                    </a>
                </li>
                <li>
                    <a class="<?php echo isActivePage('settings.php', $currentPage); ?>" href="settings.php">
                        <span class="sidebar-icon">⚙️</span>
                        <span>Settings</span>
                    </a>
                </li>
            </ul>
        </div>

        <?php if (!empty($settings['support_link'])): ?>
        <div class="sidebar-section">
            <div class="sidebar-section-title">Support</div>
            <ul class="sidebar-menu">
                <li>
                    <a href="<?php echo htmlspecialchars($settings['support_link']); ?>" target="_blank" rel="noopener noreferrer">
                        <span class="sidebar-icon">🔗</span>
                        <span>Support Link</span>
                    </a>
                </li>
            </ul>
        </div>
        <?php endif; ?>
    </div>

    <div class="sidebar-footer">
        <div class="sidebar-user">
            Logged in as: <strong><?php echo htmlspecialchars($loggedAdmin); ?></strong>
        </div>
        <div>
            <span class="sidebar-role">Super Admin</span>
            <span class="sidebar-version">Version <?php echo htmlspecialchars($settings['panel_version'] ?? '1.0.0'); ?></span>
        </div>
        <div class="sidebar-notice">
            <?php echo nl2br(htmlspecialchars($settings['notice_text'] ?? 'Welcome to RabbiDev Panel')); ?>
        </div>
    </div>
</aside>

<script>
function toggleSidebar() {
    const sidebar = document.getElementById('panelSidebar');
    const overlay = document.getElementById('sidebarOverlay');
    sidebar.classList.toggle('show');
    overlay.classList.toggle('show');
}

function closeSidebar() {
    const sidebar = document.getElementById('panelSidebar');
    const overlay = document.getElementById('sidebarOverlay');
    sidebar.classList.remove('show');
    overlay.classList.remove('show');
}
</script>
