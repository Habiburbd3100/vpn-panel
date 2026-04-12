<?php
session_start();

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

include "sidebar.php";

$serversFile = __DIR__ . "/servers.json";
$dnsFile = __DIR__ . "/dns_records.json";
$settingsFile = __DIR__ . "/settings.json";

if (!file_exists($serversFile)) {
    file_put_contents($serversFile, json_encode([], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}
if (!file_exists($dnsFile)) {
    file_put_contents($dnsFile, json_encode([], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}
if (!file_exists($settingsFile)) {
    file_put_contents($settingsFile, json_encode([
        "panel_name" => "RabbiDev Panel",
        "panel_version" => "1.0.0",
        "admin_name" => "admin",
        "support_link" => "",
        "default_protocol" => "XRAY WS",
        "default_dns" => "",
        "default_server_ip" => "",
        "theme_mode" => "dark",
        "notice_text" => "Welcome to RabbiDev Panel"
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

$servers = json_decode(file_get_contents($serversFile), true);
if (!is_array($servers)) $servers = [];

$message = "";
$error = "";

function saveJsonFile($file, $data) {
    file_put_contents($file, json_encode(array_values($data) === $data ? array_values($data) : $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

function getProtocolScript($protocol) {
    $base = __DIR__ . "/";
    $map = [
        "OPENVPN WS" => $base . "openvpn-ws.sh",
        "SSH WS"     => $base . "ssh-ws.sh",
        "XRAY WS"    => $base . "xray-ws.sh",
        "HYSTERIA"   => $base . "hysteria.sh"
    ];
    return $map[$protocol] ?? "";
}

function sshCommandBase($server) {
    $password = $server['password'] ?? '';
    $port = $server['port'] ?? '22';
    $user = $server['user'] ?? 'root';
    $ip = $server['ip'] ?? '';

    return "sshpass -p " . escapeshellarg($password) .
        " ssh -tt -o StrictHostKeyChecking=no -o UserKnownHostsFile=/dev/null -o ConnectTimeout=20 -p " . escapeshellarg($port) .
        " " . escapeshellarg($user . '@' . $ip);
}

function detectDnsFromOutput($output) {
    if (!$output) {
        return '';
    }

    $patterns = [
        '/\b([a-zA-Z0-9-]+\.[a-zA-Z0-9.-]+\.[a-zA-Z]{2,})\b/',
        '/\b([a-zA-Z0-9-]+\.[a-zA-Z]{2,})\b/'
    ];

    $blocked = [
        'raw.githubusercontent.com',
        'github.com',
        'localhost'
    ];

    foreach ($patterns as $pattern) {
        if (preg_match_all($pattern, $output, $matches)) {
            foreach ($matches[1] as $candidate) {
                $candidate = trim($candidate);
                $lower = strtolower($candidate);

                if (filter_var($candidate, FILTER_VALIDATE_IP)) {
                    continue;
                }

                $skip = false;
                foreach ($blocked as $bad) {
                    if ($lower === $bad) {
                        $skip = true;
                        break;
                    }
                }

                if ($skip) {
                    continue;
                }

                return $candidate;
            }
        }
    }

    return '';
}

function splitDnsParts($host) {
    $host = trim($host);
    if ($host === '') {
        return ['', ''];
    }

    $parts = explode('.', $host);
    if (count($parts) < 2) {
        return [$host, ''];
    }

    if (count($parts) === 2) {
        return ['@', $host];
    }

    $name = array_shift($parts);
    $domain = implode('.', $parts);
    return [$name, $domain];
}

function upsertDnsRecord($dnsFile, $host, $serverIp) {
    if ($host === '' || $serverIp === '') {
        return;
    }

    $records = json_decode(file_get_contents($dnsFile), true);
    if (!is_array($records)) {
        $records = [];
    }

    foreach ($records as $rec) {
        $full = '';
        $name = trim($rec['name'] ?? '');
        $domain = trim($rec['domain'] ?? '');

        if ($domain !== '') {
            $full = ($name === '@' || $name === '') ? $domain : ($name . '.' . $domain);
        }

        if ($full === $host) {
            return;
        }
    }

    list($name, $domain) = splitDnsParts($host);

    $records[] = [
        "id" => (string)(time() . rand(100, 999)),
        "domain" => $domain,
        "type" => "A",
        "name" => $name,
        "content" => $serverIp,
        "ttl" => "Auto",
        "status" => "Active",
        "created_at" => date("Y-m-d H:i:s")
    ];

    saveJsonFile($dnsFile, $records);
}

function saveDefaultDns($settingsFile, $host, $ip) {
    if ($host === '') {
        return;
    }

    $settings = json_decode(file_get_contents($settingsFile), true);
    if (!is_array($settings)) {
        $settings = [];
    }

    $settings['default_dns'] = $host;
    if (!empty($ip)) {
        $settings['default_server_ip'] = $ip;
    }

    file_put_contents($settingsFile, json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $ip = trim($_POST['ip'] ?? '');
        $user = trim($_POST['user'] ?? 'root');
        $password = trim($_POST['password'] ?? '');
        $port = trim($_POST['port'] ?? '22');
        $protocol = trim($_POST['protocol'] ?? 'OPENVPN WS');

        if ($name === '' || $ip === '' || $user === '' || $password === '' || $port === '') {
            $error = "All fields are required";
        } else {
            $servers[] = [
                "id" => (string)(time() . rand(100, 999)),
                "name" => $name,
                "ip" => $ip,
                "user" => $user,
                "password" => $password,
                "port" => $port,
                "protocol" => $protocol,
                "status" => "Unknown",
                "last_check" => "",
                "install_log" => "",
                "dns_host" => "",
                "created_at" => date("Y-m-d H:i:s")
            ];

            saveJsonFile($serversFile, $servers);
            $message = "Server added successfully";
        }
    }

    if (in_array($action, ['test', 'install', 'delete'], true)) {
        $id = $_POST['id'] ?? '';
        $index = null;

        foreach ($servers as $k => $srv) {
            if ((string)($srv['id'] ?? '') === (string)$id) {
                $index = $k;
                break;
            }
        }

        if ($index === null) {
            $error = "Server not found";
        } else {
            $server = $servers[$index];

            if ($action === 'delete') {
                unset($servers[$index]);
                saveJsonFile($serversFile, $servers);
                $message = "Server deleted successfully";
            }

            if ($action === 'test') {
                $base = sshCommandBase($server);
                $command = $base . " " . escapeshellarg("echo CONNECTED_OK") . " 2>&1";
                $output = shell_exec($command);

                $servers[$index]['last_check'] = date("Y-m-d H:i:s");

                if ($output && strpos($output, 'CONNECTED_OK') !== false) {
                    $servers[$index]['status'] = 'Online';
                    $message = "Connection successful";
                } else {
                    $servers[$index]['status'] = 'Offline';
                    $servers[$index]['install_log'] = trim((string)$output);
                    $error = "Connection failed";
                }

                saveJsonFile($serversFile, $servers);
            }

            if ($action === 'install') {
                $scriptPath = getProtocolScript($server['protocol'] ?? '');

                if ($scriptPath === '' || !file_exists($scriptPath)) {
                    $error = "Install script not found for selected protocol";
                } else {
                    $base = sshCommandBase($server);

                    $remotePrep = "export DEBIAN_FRONTEND=noninteractive; apt-get update -y >/dev/null 2>&1 || true; apt-get install -y curl wget sudo bash >/dev/null 2>&1 || true; bash -s";
                    $command = "cat " . escapeshellarg($scriptPath) . " | " . $base . " " . escapeshellarg($remotePrep) . " 2>&1";

                    $output = shell_exec($command);
                    $outputText = trim((string)$output);

                    $servers[$index]['last_check'] = date("Y-m-d H:i:s");
                    $servers[$index]['install_log'] = $outputText;

                    $detectedDns = detectDnsFromOutput($outputText);

                    if ($detectedDns !== '') {
                        $servers[$index]['dns_host'] = $detectedDns;
                        saveDefaultDns($settingsFile, $detectedDns, $server['ip'] ?? '');
                        upsertDnsRecord($dnsFile, $detectedDns, $server['ip'] ?? '');
                    }

                    $servers[$index]['status'] = 'Installed';
                    saveJsonFile($serversFile, $servers);

                    if ($detectedDns !== '') {
                        $message = "Install completed. DNS detected: " . $detectedDns;
                    } else {
                        $message = "Install completed";
                    }
                }
            }
        }
    }

    $servers = json_decode(file_get_contents($serversFile), true);
    if (!is_array($servers)) {
        $servers = [];
    }
}

$search = trim($_GET['search'] ?? '');
$filter = trim($_GET['filter'] ?? 'all');
$perPage = (int)($_GET['per_page'] ?? 10);

if (!in_array($perPage, [5, 10, 20, 50], true)) {
    $perPage = 10;
}

$filteredServers = [];
foreach ($servers as $srv) {
    $matchSearch = true;
    $matchFilter = true;

    if ($search !== '') {
        $haystack = ($srv['name'] ?? '') . ' ' . ($srv['ip'] ?? '') . ' ' . ($srv['user'] ?? '') . ' ' . ($srv['protocol'] ?? '') . ' ' . ($srv['dns_host'] ?? '');
        $matchSearch = stripos($haystack, $search) !== false;
    }

    if ($filter === 'online') {
        $matchFilter = (($srv['status'] ?? '') === 'Online' || ($srv['status'] ?? '') === 'Installed');
    } elseif ($filter === 'offline') {
        $matchFilter = (($srv['status'] ?? '') === 'Offline');
    }

    if ($matchSearch && $matchFilter) {
        $filteredServers[] = $srv;
    }
}

$totalServers = count($servers);
$onlineServers = 0;
$offlineServers = 0;
$installedServers = 0;

foreach ($servers as $srv) {
    $status = $srv['status'] ?? 'Unknown';
    if ($status === 'Online') $onlineServers++;
    if ($status === 'Offline') $offlineServers++;
    if ($status === 'Installed') $installedServers++;
}

$totalPages = max(1, (int)ceil(count($filteredServers) / $perPage));
$page = (int)($_GET['page'] ?? 1);
if ($page < 1) $page = 1;
if ($page > $totalPages) $page = $totalPages;

$offset = ($page - 1) * $perPage;
$showServers = array_slice($filteredServers, $offset, $perPage);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Server Manager</title>
<style>
body{background:#020617;color:white;font-family:sans-serif;margin:0;}
.main{margin-left:260px;padding:20px;}
.page-title{font-size:28px;font-weight:bold;margin-bottom:20px;}
.stats{display:grid;grid-template-columns:repeat(4,1fr);gap:15px;margin-bottom:20px;}
.stat{background:#0f172a;border:1px solid #1e293b;border-radius:12px;padding:16px;}
.stat h3{margin:0 0 8px 0;font-size:14px;color:#cbd5e1;}
.stat .num{font-size:24px;font-weight:bold;}
.grid{display:grid;grid-template-columns:360px 1fr;gap:20px;}
.card{background:#0f172a;border:1px solid #1e293b;border-radius:12px;overflow:hidden;}
.card-header{background:#1e293b;padding:14px 18px;font-size:18px;font-weight:bold;}
.card-body{padding:18px;}
.input-group{margin-bottom:14px;}
.input-group label{display:block;margin-bottom:6px;color:#cbd5e1;font-size:14px;}
input, select{width:100%;padding:12px;border:1px solid #334155;border-radius:8px;background:#020617;color:#fff;outline:none;}
input:focus, select:focus{border-color:#2563eb;}
.btn{border:none;padding:10px 14px;border-radius:8px;font-weight:bold;cursor:pointer;color:#fff;text-decoration:none;font-size:13px;}
.btn-blue{background:#2563eb;}
.btn-green{background:#16a34a;}
.btn-yellow{background:#f59e0b;}
.btn-red{background:#dc2626;}
.btn-gray{background:#475569;}
.notice{padding:12px 14px;border-radius:8px;margin-bottom:14px;font-size:14px;}
.success{background:#14532d;color:#dcfce7;}
.error{background:#7f1d1d;color:#fee2e2;}
.filters{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px;}
.filters form{display:flex;gap:10px;flex-wrap:wrap;width:100%;}
.filters input, .filters select{width:auto;min-width:140px;}
.table-wrap{overflow-x:auto;}
table{width:100%;border-collapse:collapse;}
th, td{padding:12px 10px;border-bottom:1px solid #1e293b;text-align:left;font-size:14px;vertical-align:top;}
th{color:#cbd5e1;}
.badge{display:inline-block;padding:4px 10px;border-radius:999px;font-size:12px;font-weight:bold;}
.online{background:#14532d;color:#dcfce7;}
.offline{background:#7f1d1d;color:#fee2e2;}
.installed{background:#1d4ed8;color:#dbeafe;}
.unknown{background:#475569;color:#e2e8f0;}
.actions{display:flex;flex-wrap:wrap;gap:6px;}
.pagination{display:flex;gap:8px;flex-wrap:wrap;margin-top:16px;}
.pagination a, .pagination span{padding:8px 12px;background:#1e293b;border-radius:8px;color:#fff;text-decoration:none;font-size:13px;}
.pagination .current{background:#2563eb;}
.empty{color:#94a3b8;font-size:14px;}
.inline-form{display:inline-block;}
.modal{display:none;position:fixed;inset:0;background:rgba(0,0,0,.7);z-index:999;overflow:auto;padding:20px;}
.modal-content{max-width:800px;margin:30px auto;background:#0f172a;border:1px solid #1e293b;border-radius:14px;overflow:hidden;}
.modal-header{background:#1e293b;padding:14px 18px;font-size:18px;font-weight:bold;display:flex;justify-content:space-between;align-items:center;}
.modal-close{cursor:pointer;font-size:26px;line-height:1;}
.modal-body{padding:18px;}
pre{white-space:pre-wrap;word-break:break-word;background:#020617;border:1px solid #1e293b;padding:14px;border-radius:10px;color:#e2e8f0;max-height:500px;overflow:auto;}
@media (max-width:1100px){.grid{grid-template-columns:1fr;}.stats{grid-template-columns:repeat(2,1fr);}}
@media (max-width:768px){.main{margin-left:0;padding:15px;}.stats{grid-template-columns:1fr;}}
</style>
</head>
<body>

<div class="main">
    <div class="page-title">Server Manager</div>

    <?php if ($message): ?><div class="notice success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
    <?php if ($error): ?><div class="notice error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

    <div class="stats">
        <div class="stat"><h3>Total Servers</h3><div class="num"><?php echo $totalServers; ?></div></div>
        <div class="stat"><h3>Online</h3><div class="num"><?php echo $onlineServers; ?></div></div>
        <div class="stat"><h3>Offline</h3><div class="num"><?php echo $offlineServers; ?></div></div>
        <div class="stat"><h3>Installed</h3><div class="num"><?php echo $installedServers; ?></div></div>
    </div>

    <div class="grid">
        <div class="card">
            <div class="card-header">Add Server</div>
            <div class="card-body">
                <form method="post">
                    <input type="hidden" name="action" value="add">

                    <div class="input-group">
                        <label>Server Name</label>
                        <input type="text" name="name" placeholder="Server 1" required>
                    </div>

                    <div class="input-group">
                        <label>Server IP</label>
                        <input type="text" name="ip" placeholder="1.2.3.4" required>
                    </div>

                    <div class="input-group">
                        <label>User</label>
                        <input type="text" name="user" value="root" required>
                    </div>

                    <div class="input-group">
                        <label>Root Password</label>
                        <input type="text" name="password" required>
                    </div>

                    <div class="input-group">
                        <label>Port</label>
                        <input type="number" name="port" value="22" required>
                    </div>

                    <div class="input-group">
                        <label>Protocol</label>
                        <select name="protocol">
                            <option value="OPENVPN WS">OPENVPN WS</option>
                            <option value="SSH WS">SSH WS</option>
                            <option value="XRAY WS">XRAY WS</option>
                            <option value="HYSTERIA">HYSTERIA</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-blue">Add Server</button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Server List</div>
            <div class="card-body">
                <div class="filters">
                    <form method="get">
                        <select name="per_page">
                            <option value="5" <?php echo $perPage === 5 ? 'selected' : ''; ?>>5 per page</option>
                            <option value="10" <?php echo $perPage === 10 ? 'selected' : ''; ?>>10 per page</option>
                            <option value="20" <?php echo $perPage === 20 ? 'selected' : ''; ?>>20 per page</option>
                            <option value="50" <?php echo $perPage === 50 ? 'selected' : ''; ?>>50 per page</option>
                        </select>

                        <select name="filter">
                            <option value="all" <?php echo $filter === 'all' ? 'selected' : ''; ?>>All</option>
                            <option value="online" <?php echo $filter === 'online' ? 'selected' : ''; ?>>Online</option>
                            <option value="offline" <?php echo $filter === 'offline' ? 'selected' : ''; ?>>Offline</option>
                        </select>

                        <input type="text" name="search" placeholder="Search server" value="<?php echo htmlspecialchars($search); ?>">
                        <button type="submit" class="btn btn-blue">Search</button>
                    </form>
                </div>

                <?php if (count($showServers) > 0): ?>
                    <div class="table-wrap">
                        <table>
                            <tr>
                                <th>Name</th>
                                <th>IP</th>
                                <th>Protocol</th>
                                <th>DNS</th>
                                <th>Status</th>
                                <th>Last Check</th>
                                <th>Actions</th>
                            </tr>

                            <?php foreach ($showServers as $srv): ?>
                                <?php
                                $status = $srv['status'] ?? 'Unknown';
                                $class = 'unknown';
                                if ($status === 'Online') $class = 'online';
                                if ($status === 'Offline') $class = 'offline';
                                if ($status === 'Installed') $class = 'installed';

                                $logJson = htmlspecialchars(json_encode([
                                    'name' => $srv['name'] ?? '',
                                    'log' => $srv['install_log'] ?? 'No log found'
                                ]), ENT_QUOTES, 'UTF-8');
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($srv['name'] ?? ''); ?></td>
                                    <td><?php ech
