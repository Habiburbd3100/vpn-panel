<?php
session_start();

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

include "sidebar.php";

$file = __DIR__ . "/settings.json";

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

if (!file_exists($file)) {
    file_put_contents($file, json_encode($defaultSettings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

$settings = json_decode(file_get_contents($file), true);
if (!is_array($settings)) {
    $settings = $defaultSettings;
}

$message = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $settings['panel_name'] = trim($_POST['panel_name'] ?? 'RabbiDev Panel');
    $settings['panel_version'] = trim($_POST['panel_version'] ?? '1.0.0');
    $settings['admin_name'] = trim($_POST['admin_name'] ?? 'admin');
    $settings['support_link'] = trim($_POST['support_link'] ?? '');
    $settings['default_protocol'] = trim($_POST['default_protocol'] ?? 'XRAY WS');
    $settings['default_dns'] = trim($_POST['default_dns'] ?? '');
    $settings['default_server_ip'] = trim($_POST['default_server_ip'] ?? '');
    $settings['theme_mode'] = trim($_POST['theme_mode'] ?? 'dark');
    $settings['notice_text'] = trim($_POST['notice_text'] ?? '');

    file_put_contents($file, json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    $message = "Settings saved successfully";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Settings</title>
<style>
body{
    background:#020617;
    color:white;
    font-family:sans-serif;
    margin:0;
}
.main{
    margin-left:260px;
    padding:20px;
}
.top-row{
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:15px;
    flex-wrap:wrap;
    margin-bottom:20px;
}
.page-title{
    font-size:28px;
    font-weight:bold;
}
.grid{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:20px;
}
.card{
    background:#0f172a;
    border:1px solid #1e293b;
    border-radius:12px;
    overflow:hidden;
}
.card-header{
    background:#1e293b;
    padding:14px 18px;
    font-size:18px;
    font-weight:bold;
}
.card-body{
    padding:18px;
}
.input-group{
    margin-bottom:14px;
}
.input-group label{
    display:block;
    margin-bottom:6px;
    color:#cbd5e1;
    font-size:14px;
}
input, select, textarea{
    width:100%;
    padding:12px;
    border:1px solid #334155;
    border-radius:8px;
    background:#020617;
    color:#fff;
    outline:none;
}
input:focus, select:focus, textarea:focus{
    border-color:#2563eb;
}
.btn{
    border:none;
    padding:10px 14px;
    border-radius:8px;
    font-weight:bold;
    cursor:pointer;
    color:#fff;
    text-decoration:none;
    font-size:13px;
}
.btn-blue{background:#2563eb;}
.notice{
    padding:12px 14px;
    border-radius:8px;
    margin-bottom:14px;
    font-size:14px;
}
.success{background:#14532d;color:#dcfce7;}
.preview{
    background:#020617;
    border:1px solid #1e293b;
    border-radius:10px;
    padding:14px;
    line-height:1.8;
}
.preview strong{
    color:#93c5fd;
}
@media (max-width: 1000px){
    .grid{grid-template-columns:1fr;}
}
@media (max-width: 768px){
    .main{margin-left:0;padding:15px;}
}
</style>
</head>
<body>

<div class="main">
    <div class="top-row">
        <div class="page-title">Settings</div>
    </div>

    <?php if ($message): ?>
        <div class="notice success"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <div class="grid">
        <div class="card">
            <div class="card-header">Panel Settings</div>
            <div class="card-body">
                <form method="post">
                    <div class="input-group">
                        <label>Panel Name</label>
                        <input type="text" name="panel_name" value="<?php echo htmlspecialchars($settings['panel_name'] ?? ''); ?>">
                    </div>

                    <div class="input-group">
                        <label>Panel Version</label>
                        <input type="text" name="panel_version" value="<?php echo htmlspecialchars($settings['panel_version'] ?? ''); ?>">
                    </div>

                    <div class="input-group">
                        <label>Admin Name</label>
                        <input type="text" name="admin_name" value="<?php echo htmlspecialchars($settings['admin_name'] ?? ''); ?>">
                    </div>

                    <div class="input-group">
                        <label>Support Link</label>
                        <input type="text" name="support_link" value="<?php echo htmlspecialchars($settings['support_link'] ?? ''); ?>" placeholder="https://...">
                    </div>

                    <div class="input-group">
                        <label>Default Protocol</label>
                        <select name="default_protocol">
                            <?php
                            $protocols = [
                                "OPENVPN WS",
                                "OPENVPN HTTP",
                                "OPENVPN3 WS",
                                "OPENVPN3 HTTP",
                                "OPENCONNECT WS",
                                "OPENCONNECT HTTP",
                                "SSH WS",
                                "SSH HTTP",
                                "HYSTERIA",
                                "RENZCORE",
                                "XRAY WS",
                                "XRAY XHTTP",
                                "XRAY WSXHTTP",
                                "XRAY GRPC"
                            ];
                            foreach ($protocols as $protocol):
                            ?>
                                <option value="<?php echo htmlspecialchars($protocol); ?>" <?php echo (($settings['default_protocol'] ?? '') === $protocol) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($protocol); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="input-group">
                        <label>Default DNS</label>
                        <input type="text" name="default_dns" value="<?php echo htmlspecialchars($settings['default_dns'] ?? ''); ?>" placeholder="dns.example.com">
                    </div>

                    <div class="input-group">
                        <label>Default Server IP</label>
                        <input type="text" name="default_server_ip" value="<?php echo htmlspecialchars($settings['default_server_ip'] ?? ''); ?>" placeholder="1.2.3.4">
                    </div>

                    <div class="input-group">
                        <label>Theme Mode</label>
                        <select name="theme_mode">
                            <option value="dark" <?php echo (($settings['theme_mode'] ?? '') === 'dark') ? 'selected' : ''; ?>>Dark</option>
                            <option value="light" <?php echo (($settings['theme_mode'] ?? '') === 'light') ? 'selected' : ''; ?>>Light</option>
                        </select>
                    </div>

                    <div class="input-group">
                        <label>Notice Text</label>
                        <textarea name="notice_text" rows="4"><?php echo htmlspecialchars($settings['notice_text'] ?? ''); ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-blue">Save Settings</button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Preview</div>
            <div class="card-body">
                <div class="preview">
                    <strong>Panel Name:</strong> <?php echo htmlspecialchars($settings['panel_name'] ?? ''); ?><br>
                    <strong>Version:</strong> <?php echo htmlspecialchars($settings['panel_version'] ?? ''); ?><br>
                    <strong>Admin Name:</strong> <?php echo htmlspecialchars($settings['admin_name'] ?? ''); ?><br>
                    <strong>Support Link:</strong> <?php echo htmlspecialchars($settings['support_link'] ?? ''); ?><br>
                    <strong>Default Protocol:</strong> <?php echo htmlspecialchars($settings['default_protocol'] ?? ''); ?><br>
                    <strong>Default DNS:</strong> <?php echo htmlspecialchars($settings['default_dns'] ?? ''); ?><br>
                    <strong>Default Server IP:</strong> <?php echo htmlspecialchars($settings['default_server_ip'] ?? ''); ?><br>
                    <strong>Theme Mode:</strong> <?php echo htmlspecialchars($settings['theme_mode'] ?? ''); ?><br>
                    <strong>Notice Text:</strong><br>
                    <?php echo nl2br(htmlspecialchars($settings['notice_text'] ?? '')); ?>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>
