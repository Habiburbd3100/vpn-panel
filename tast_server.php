<?php
session_start();

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

include "sidebar.php";

$serversFile  = __DIR__ . '/servers.json';
$settingsFile = __DIR__ . '/settings.json';
$dnsFile      = __DIR__ . '/dns_records.json';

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
        "default_protocol" => "XRAY WS",
        "default_dns" => "",
        "default_server_ip" => "",
        "base_domain" => "ratunnel.xyz",
        "theme_mode" => "dark",
        "notice_text" => "Welcome to RabbiDev Panel"
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

function readJson(string $file, array $default = []): array {
    if (!file_exists($file)) {
        return $default;
    }

    $data = json_decode(file_get_contents($file), true);
    return is_array($data) ? $data : $default;
}

function writeJson(string $file, $data): void {
    if (is_array($data) && array_values($data) === $data) {
        $data = array_values($data);
    }

    file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

function findServerIndex(array $servers, string $id): ?int {
    foreach ($servers as $i => $server) {
        if ((string)($server['id'] ?? '') === $id) {
            return $i;
        }
    }
    return null;
}

function getProtocolScript(string $protocol): string {
    $base = __DIR__ . '/';
    $map = [
        'XRAY WS'    => $base . 'xray-ws.sh',
        'OPENVPN WS' => $base . 'openvpn-ws.sh',
        'SSH WS'     => $base . 'ssh-ws.sh',
        'HYSTERIA'   => $base . 'hysteria.sh'
    ];

    return $map[$protocol] ?? '';
}

function sshBase(array $server): string {
    $password = $server['password'] ?? '';
    $port = (string)($server['port'] ?? '22');
    $user = $server['user'] ?? 'root';
    $ip = $server['ip'] ?? '';

    return "sshpass -p " . escapeshellarg($password) .
        " ssh -tt -o StrictHostKeyChecking=no -o UserKnownHostsFile=/dev/null -o ConnectTimeout=20 -p " . escapeshellarg($port) .
        " " . escapeshellarg($user . '@' . $ip);
}

function slugifySubdomain(string $text): string {
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    $text = trim($text, '-');

    if ($text === '') {
        $text = 'srv-' . rand(100, 999);
    }

    return $text;
}

function makeAutoDns(string $name, array $settings): string {
    $baseDomain = trim($settings['base_domain'] ?? 'ratunnel.xyz');
    $sub = slugifySubdomain($name);
    return $sub . '.' . $baseDomain;
}

function detectDnsFromOutput(string $output): string {
    if ($output === '') {
        return '';
    }

    $patterns = [
        '/\b([a-zA-Z0-9-]+\.[a-zA-Z0-9.-]+\.[a-zA-Z]{2,})\b/',
        '/\b([a-zA-Z0-9-]+\.[a-zA-Z]{2,})\b/'
    ];

    $blocked = [
        'github.com',
        'raw.githubusercontent.com',
        'localhost'
    ];

    foreach ($patterns as $pattern) {
        if (preg_match_all($pattern, $output, $matches)) {
            foreach ($matches[1] as $host) {
                $host = trim($host);

                if ($host === '' || filter_var($host, FILTER_VALIDATE_IP)) {
                    continue;
                }

                if (in_array(strtolower($host), $blocked, true)) {
                    continue;
                }

                return $host;
            }
        }
    }

    return '';
}

function extractPathFromOutput(string $output): string {
    if ($output === '') {
        return '/ws-rabbidev';
    }

    $patterns = [
        '/(\/ws-[a-zA-Z0-9_-]+)/',
        '/(\/[a-zA-Z0-9_-]+)/'
    ];

    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $output, $matches)) {
            return trim($matches[1]);
        }
    }

    return '/ws-rabbidev';
}

function splitDnsParts(string $host): array {
    $host = trim($host);

    if ($host === '') {
        return ['', ''];
    }

    $parts = explode('.', $host);

    if (count($parts) === 2) {
        return ['@', $host];
    }

    if (count($parts) > 2) {
        $name = array_shift($parts);
        return [$name, implode('.', $parts)];
    }

    return [$host, ''];
}

function upsertDnsRecord(string $dnsFile, string $host, string $ip): void {
    if ($host === '' || $ip === '') {
        return;
    }

    $records = readJson($dnsFile, []);

    foreach ($records as $record) {
        $name = trim($record['name'] ?? '');
        $domain = trim($record['domain'] ?? '');
        $full = ($name === '@' || $name === '') ? $domain : ($name . '.' . $domain);

        if ($full === $host) {
            return;
        }
    }

    [$name, $domain] = splitDnsParts($host);

    $records[] = [
        'id' => (string)(time() . rand(100, 999)),
        'domain' => $domain,
        'type' => 'A',
        'name' => $name,
        'content' => $ip,
        'ttl' => 'Auto',
        'status' => 'Active',
        'created_at' => date('Y-m-d H:i:s')
    ];

    writeJson($dnsFile, $records);
}

function saveDefaultDns(string $settingsFile, string $host, string $ip): void {
    $settings = readJson($settingsFile, []);
    $settings['default_dns'] = $host;

    if ($ip !== '') {
        $settings['default_server_ip'] = $ip;
    }

    file_put_contents($settingsFile, json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

function getSystemInfo(array $server): array {
    $base = sshBase($server);

    $cmd = <<<'BASH'
echo "OS=$(grep PRETTY_NAME /etc/os-release 2>/dev/null | cut -d= -f2 | tr -d '"')"
echo "CPU=$(nproc 2>/dev/null) Cores - $(grep -m1 'model name' /proc/cpuinfo 2>/dev/null | cut -d: -f2 | xargs)"
mem_used=$(free -m 2>/dev/null | awk '/Mem:/ {print $3}')
mem_total=$(free -m 2>/dev/null | awk '/Mem:/ {print $2}')
echo "MEMORY=${mem_used} MB / ${mem_total} MB"
echo "UPTIME=$(uptime -p 2>/dev/null | sed 's/^up //')"
BASH;

    $output = shell_exec($base . " " . escapeshellarg($cmd) . " 2>&1");

    $info = [
        'os' => 'N/A',
        'cpu' => 'N/A',
        'memory' => 'N/A',
        'uptime' => 'N/A'
    ];

    if ($output) {
        foreach (explode("\n", $output) as $line) {
            $line = trim($line);

            if (strpos($line, 'OS=') === 0) {
                $info['os'] = substr($line, 3);
            } elseif (strpos($line, 'CPU=') === 0) {
                $info['cpu'] = substr($line, 4);
            } elseif (strpos($line, 'MEMORY=') === 0) {
                $info['memory'] = substr($line, 7);
            } elseif (strpos($line, 'UPTIME=') === 0) {
                $info['uptime'] = substr($line, 7);
            }
        }
    }

    return $info;
}

function getServiceStatus(array $server, string $protocol): string {
    $base = sshBase($server);

    $service = 'xray';
    if ($protocol === 'HYSTERIA') {
        $service = 'hysteria-server';
    }

    $cmd = "systemctl is-active " . escapeshellarg($service) . " 2>/dev/null || echo unknown";
    $output = trim((string)shell_exec($base . " " . escapeshellarg("bash -lc " . escapeshellarg($cmd)) . " 2>&1"));

    if ($output === 'active') {
        return 'Running';
    }

    if ($output === 'inactive' || $output === 'failed') {
        return 'Stopped';
    }

    return 'Unknown';
}

function installServer(array $server, string $scriptPath): array {
    if ($scriptPath === '' || !file_exists($scriptPath)) {
        return [
            'success' => false,
            'output' => 'Install script not found.'
        ];
    }

    $base = sshBase($server);
    $remotePrep = "export DEBIAN_FRONTEND=noninteractive; apt-get update -y >/dev/null 2>&1 || true; apt-get install -y curl wget sudo bash >/dev/null 2>&1 || true; bash -s";
    $command = "cat " . escapeshellarg($scriptPath) . " | " . $base . " " . escapeshellarg($remotePrep) . " 2>&1";

    $output = shell_exec($command);
    $output = trim((string)$output);

    return [
        'success' => true,
        'output' => $output
    ];
}

$settings = readJson($settingsFile, []);
$servers = readJson($serversFile, []);
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save_install') {
        $id = trim($_POST['id'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $ip = trim($_POST['ip'] ?? '');
        $user = trim($_POST['user'] ?? 'root');
        $password = trim($_POST['password'] ?? '');
        $port = (int)($_POST['port'] ?? 22);
        $protocol = trim($_POST['protocol'] ?? 'XRAY WS');
        $dnsHost = trim($_POST['dns_host'] ?? '');
        $path = trim($_POST['path'] ?? '/ws-rabbidev');
        $notes = trim($_POST['notes'] ?? '');

        if ($name === '' || $ip === '' || $user === '' || $password === '' || $port <= 0) {
            $error = 'Name, IP, User, Password and Port are required.';
        } else {
            if ($dnsHost === '') {
                $dnsHost = makeAutoDns($name, $settings);
            }

            $server = [
                'id' => $id !== '' ? $id : (string)(time() . rand(100, 999)),
                'name' => $name,
                'ip' => $ip,
                'user' => $user,
                'password' => $password,
                'port' => $port,
                'protocol' => $protocol,
                'dns_host' => $dnsHost,
                'path' => $path !== '' ? $path : '/ws-rabbidev',
                'notes' => $notes,
                'status' => 'Installing',
                'last_check' => date('Y-m-d H:i:s'),
                'install_log' => '',
                'os' => '',
                'cpu' => '',
                'memory' => '',
                'uptime' => '',
                'service_status' => 'Installing',
                'created_at' => date('Y-m-d H:i:s')
            ];

            if ($id === '') {
                $servers[] = $server;
                $index = count($servers) - 1;
            } else {
                $index = findServerIndex($servers, $id);

                if ($index === null) {
                    $error = 'Server not found.';
                } else {
                    $server['created_at'] = $servers[$index]['created_at'] ?? date('Y-m-d H:i:s');
                    $servers[$index] = $server;
                }
            }

            if ($error === '') {
                writeJson($serversFile, $servers);

                $scriptPath = getProtocolScript($protocol);
                $install = installServer($server, $scriptPath);

                $servers = readJson($serversFile, []);
                $index = findServerIndex($servers, $server['id']);

                if ($index !== null) {
                    $servers[$index]['install_log'] = $install['output'] ?? '';
                    $servers[$index]['last_check'] = date('Y-m-d H:i:s');

                    $detectedPath = extractPathFromOutput($install['output'] ?? '');
                    if ($detectedPath !== '') {
                        $servers[$index]['path'] = $detectedPath;
                    }

                    $detectedDns = detectDnsFromOutput($install['output'] ?? '');
                    if ($detectedDns !== '') {
                        $servers[$index]['dns_host'] = $detectedDns;
                    }

                    $finalDns = $servers[$index]['dns_host'] ?? $dnsHost;
                    if ($finalDns !== '') {
                        saveDefaultDns($settingsFile, $finalDns, $ip);
                        upsertDnsRecord($dnsFile, $finalDns, $ip);
                    }

                    $sys = getSystemInfo($server);
                    $servers[$index]['os'] = $sys['os'];
                    $servers[$index]['cpu'] = $sys['cpu'];
                    $servers[$index]['memory'] = $sys['memory'];
                    $servers[$index]['uptime'] = $sys['uptime'];

                    $serviceStatus = getServiceStatus($server, $protocol);
                    $servers[$index]['service_status'] = $serviceStatus;
                    $servers[$index]['status'] = $serviceStatus === 'Running' ? 'Online' : 'Offline';

                    writeJson($serversFile, $servers);
                    $servers = readJson($serversFile, []);

                    $message = $install['success']
                        ? 'Server saved and auto install completed.'
                        : 'Server saved, but install failed.';
                }
            }
        }
    }

    if ($action === 'refresh') {
        $id = trim($_POST['id'] ?? '');
        $index = findServerIndex($servers, $id);

        if ($index === null) {
            $error = 'Server not found.';
        } else {
            $server = $servers[$index];
            $sys = getSystemInfo($server);
            $serviceStatus = getServiceStatus($server, $server['protocol'] ?? 'XRAY WS');

            $servers[$index]['os'] = $sys['os'];
            $servers[$index]['cpu'] = $sys['cpu'];
            $servers[$index]['memory'] = $sys['memory'];
            $servers[$index]['uptime'] = $sys['uptime'];
            $servers[$index]['service_status'] = $serviceStatus;
            $servers[$index]['status'] = $serviceStatus === 'Running' ? 'Online' : 'Offline';
            $servers[$index]['last_check'] = date('Y-m-d H:i:s');

            writeJson($serversFile, $servers);
            $servers = readJson($serversFile, []);
            $message = 'Server status refreshed.';
        }
    }

    if ($action === 'delete') {
        $id = trim($_POST['id'] ?? '');
        $index = findServerIndex($servers, $id);

        if ($index === null) {
            $error = 'Server not found.';
        } else {
            unset($servers[$index]);
            writeJson($serversFile, $servers);
            $servers = readJson($serversFile, []);
            $message = 'Server deleted successfully.';
        }
    }
}

$editId = trim($_GET['edit'] ?? '');
$editServer = null;
if ($editId !== '') {
    $editIndex = findServerIndex($servers, $editId);
    if ($editIndex !== null) {
        $editServer = $servers[$editIndex];
    }
}

$search = trim($_GET['search'] ?? '');
$perPage = (int)($_GET['per_page'] ?? 10);

if (!in_array($perPage, [5, 10, 20, 50], true)) {
    $perPage = 10;
}

$filtered = [];
foreach ($servers as $server) {
    $haystack = implode(' ', [
        $server['name'] ?? '',
        $server['ip'] ?? '',
        $server['protocol'] ?? '',
        $server['dns_host'] ?? '',
        $server['notes'] ?? ''
    ]);

    if ($search === '' || stripos($haystack, $search) !== false) {
        $filtered[] = $server;
    }
}

$total = count($filtered);
$totalPages = max(1, (int)ceil($total / $perPage));
$page = (int)($_GET['page'] ?? 1);
$page = max(1, min($page, $totalPages));
$offset = ($page - 1) * $perPage;
$rows = array_slice($filtered, $offset, $perPage);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Servers</title>
<style>
body{margin:0;background:#0b1020;color:#e5e7eb;font-family:Arial,sans-serif}
.main{margin-left:260px;padding:24px}
.page-title{font-size:28px;font-weight:800;margin-bottom:18px}
.grid{display:grid;grid-template-columns:380px 1fr;gap:20px}
.card{background:#141b34;border:1px solid #243055;border-radius:16px;overflow:hidden;box-shadow:0 10px 30px rgba(0,0,0,.18)}
.card-head{background:linear-gradient(90deg,#ff0f7b,#ff4d94);color:#fff;padding:16px 18px;font-weight:800;font-size:18px}
.card-body{padding:18px}
.notice{padding:12px 14px;border-radius:10px;margin-bottom:14px}
.ok{background:#123825;color:#bbf7d0}
.bad{background:#4a1521;color:#fecdd3}
.group{margin-bottom:14px}
.group label{display:block;margin-bottom:7px;color:#cbd5e1;font-size:13px;font-weight:700}
.group input,.group select,.group textarea{width:100%;box-sizing:border-box;border:1px solid #334155;background:#0f172a;color:#fff;border-radius:10px;padding:12px 14px;font-size:14px}
.group textarea{min-height:90px;resize:vertical}
.btn{border:none;border-radius:10px;padding:12px 16px;font-size:14px;font-weight:800;cursor:pointer;color:#fff}
.btn-pink{background:#ff0f7b}
.btn-gray{background:#475569}
.toolbar{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-bottom:16px}
.toolbar form{display:flex;gap:10px;flex-wrap:wrap}
.toolbar input,.toolbar select{border:1px solid #334155;background:#0f172a;color:#fff;border-radius:10px;padding:10px 12px}
.table-wrap{overflow:auto}
table{width:100%;border-collapse:collapse;min-width:980px}
th,td{text-align:left;padding:14px 12px;border-bottom:1px solid #243055;vertical-align:top}
th{color:#cbd5e1;font-size:13px;text-transform:uppercase}
.server-tag{display:inline-block;background:#ff0f7b;color:#fff;border-radius:999px;padding:5px 10px;font-size:12px;font-weight:800;margin-bottom:6px}
.badge{display:inline-block;padding:5px 10px;border-radius:999px;font-size:12px;font-weight:800}
.online{background:#123825;color:#86efac}
.offline{background:#4a1521;color:#fda4af}
.unknown{background:#334155;color:#e2e8f0}
.actions{display:flex;gap:8px;flex-wrap:wrap}
.iconbtn{border:none;width:40px;height:40px;border-radius:10px;cursor:pointer;font-size:16px;color:#fff;font-weight:800}
.i-info{background:#06b6d4}
.i-service{background:#8b5cf6}
.i-refresh{background:#f59e0b;color:#111827}
.i-edit{background:#3b82f6}
.i-delete{background:#ef4444}
.pagination{display:flex;gap:8px;justify-content:center;margin-top:18px}
.pagination a,.pagination span{padding:10px 14px;border-radius:10px;background:#1e293b;color:#fff;text-decoration:none}
.pagination .current{background:#ff0f7b}
.modal{display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:9999;padding:20px;overflow:auto}
.modal-box{max-width:760px;margin:40px auto;background:#f8fafc;color:#111827;border-radius:16px;overflow:hidden}
.modal-head{display:flex;justify-content:space-between;align-items:center;padding:20px}
.modal-tag{background:#ff0f7b;color:#fff;border-radius:10px;padding:10px 14px;font-weight:800}
.closex{font-size:34px;cursor:pointer;color:#64748b}
.modal-body{padding:0 20px 20px 20px}
.field{margin-bottom:16px}
.field label{display:block;font-size:13px;color:#64748b;margin-bottom:6px}
.fieldbox{position:relative;border:2px solid #d1d5db;border-radius:12px;background:#fff;padding:16px;min-height:28px;word-break:break-word}
.copybtn{position:absolute;top:10px;right:10px;border:none;background:transparent;cursor:pointer;font-size:20px}
.muted{color:#94a3b8;font-size:13px}
@media (max-width:980px){.main{margin-left:0;padding:14px}.grid{grid-template-columns:1fr}}
</style>
</head>
<body>

<div class="main">
    <div class="page-title">Server Management</div>

    <?php if ($message !== ''): ?>
        <div class="notice ok"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="notice bad"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="grid">
        <div class="card">
            <div class="card-head"><?php echo $editServer ? 'Edit + Install Server' : 'Add + Install Server'; ?></div>
            <div class="card-body">
                <form method="post">
                    <input type="hidden" name="action" value="save_install">
                    <input type="hidden" name="id" value="<?php echo htmlspecialchars($editServer['id'] ?? ''); ?>">

                    <div class="group">
                        <label>Name</label>
                        <input type="text" name="name" value="<?php echo htmlspecialchars($editServer['name'] ?? ''); ?>" required>
                    </div>

                    <div class="group">
                        <label>IP</label>
                        <input type="text" name="ip" value="<?php echo htmlspecialchars($editServer['ip'] ?? ''); ?>" required>
                    </div>

                    <div class="group">
                        <label>User</label>
                        <input type="text" name="user" value="<?php echo htmlspecialchars($editServer['user'] ?? 'root'); ?>" required>
                    </div>

                    <div class="group">
                        <label>Password</label>
                        <input type="text" name="password" value="<?php echo htmlspecialchars($editServer['password'] ?? ''); ?>" required>
                    </div>

                    <div class="group">
                        <label>Port</label>
                        <input type="number" name="port" value="<?php echo htmlspecialchars((string)($editServer['port'] ?? 22)); ?>" required>
                    </div>

                    <div class="group">
                        <label>Protocol</label>
                        <select name="protocol">
                            <?php
                            $protocols = ['XRAY WS', 'OPENVPN WS', 'SSH WS', 'HYSTERIA'];
                            $selectedProtocol = $editServer['protocol'] ?? 'XRAY WS';
                            foreach ($protocols as $protocol):
                            ?>
                                <option value="<?php echo htmlspecialchars($protocol); ?>" <?php echo $selectedProtocol === $protocol ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($protocol); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="group">
                        <label>DNS Host</label>
                        <input type="text" name="dns_host" value="<?php echo htmlspecialchars($editServer['dns_host'] ?? ''); ?>" placeholder="Leave empty for auto domain">
                    </div>

                    <div class="group">
                        <label>Path</label>
                        <input type="text" name="path" value="<?php echo htmlspecialchars($editServer['path'] ?? '/ws-rabbidev'); ?>">
                    </div>

                    <div class="group">
                        <label>Notes</label>
                        <textarea name="notes"><?php echo htmlspecialchars($editServer['notes'] ?? ''); ?></textarea>
                    </div>

                    <button class="btn btn-pink" type="submit"><?php echo $editServer ? 'Update + Install' : 'Save + Install'; ?></button>
                    <?php if ($editServer): ?>
                        <a class="btn btn-gray" href="servers.php" style="display:inline-block;text-decoration:none;margin-left:8px;">Cancel</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-head">Managed Servers</div>
            <div class="card-body">
                <div class="toolbar">
                    <form method="get">
                        <select name="per_page">
                            <option value="5" <?php echo $perPage === 5 ? 'selected' : ''; ?>>5 per page</option>
                            <option value="10" <?php echo $perPage === 10 ? 'selected' : ''; ?>>10 per page</option>
                            <option value="20" <?php echo $perPage === 20 ? 'selected' : ''; ?>>20 per page</option>
                            <option value="50" <?php echo $perPage === 50 ? 'selected' : ''; ?>>50 per page</option>
                        </select>
                        <input type="text" name="search" placeholder="Search name, IP, DNS..." value="<?php echo htmlspecialchars($search); ?>">
                        <button class="btn btn-pink" type="submit">Search</button>
                    </form>
                </div>

                <div class="table-wrap">
                    <table>
                        <tr>
                            <th>Server</th>
                            <th>Protocol</th>
                            <th>Status</th>
                            <th>DNS</th>
                            <th>Path</th>
                            <th>Last Check</th>
                            <th>Actions</th>
                        </tr>

                        <?php foreach ($rows as $srv): ?>
                            <?php
                            $status = $srv['status'] ?? 'Unknown';
                            $statusClass = 'unknown';
                            if ($status === 'Online') $statusClass = 'online';
                            if ($status === 'Offline') $statusClass = 'offline';

                            $ip = trim($srv['ip'] ?? '');
                            $dns = trim($srv['dns_host'] ?? '');
                            $path = trim($srv['path'] ?? '/ws-rabbidev');
                            $host = $dns !== '' ? $dns : $ip;

                            $wsNone = "vless://{fixrabbi}@{$host}:80?path={$path}&security=none&encryption=none&host={$host}&type=ws#RabbiDev-WS-80";
                            $wsTls = "vless://{fixrabbi}@{$host}:443?mode=auto&path={$path}&security=tls&encryption=none&host={$host}&type=ws&sni={$host}#RabbiDev-TLS-443";
                            $wsGcp = "vless://{fixrabbi}@{fixhost}:443?mode=auto&path={$path}&security=tls&encryption=none&host={fixhost}&type=ws&sni={fixhost}#RabbiDev-WS-GCP";

                            $systemInfo = htmlspecialchars(json_encode([
                                'title' => $ip . ' - SYSTEM INFO',
                                'protocol' => $srv['protocol'] ?? 'N/A',
                                'os' => $srv['os'] ?: 'Not collected yet',
                                'cpu' => $srv['cpu'] ?: 'Not collected yet',
                                'memory' => $srv['memory'] ?: 'Not collected yet',
                                'uptime' => $srv['uptime'] ?: 'Not collected yet',
                                'dns' => $dns !== '' ? $dns : 'Not set'
                            ]), ENT_QUOTES, 'UTF-8');

                            $serviceInfo = htmlspecialchars(json_encode([
                                'title' => $ip . ' - SERVICE STATUS',
                                'service' => $srv['service_status'] ?? 'Unknown',
                                'path' => $path,
                                'none' => $wsNone,
                                'tls' => $wsTls,
                                'gcp' => $wsGcp
                            ]), ENT_QUOTES, 'UTF-8');
                            ?>
                            <tr>
                                <td>
                                    <div class="server-tag"><?php echo htmlspecialchars($srv['name'] ?? ''); ?></div>
                                    <div class="muted"><?php echo htmlspecialchars($ip); ?></div>
                                </td>
                                <td><?php echo htmlspecialchars($srv['protocol'] ?? ''); ?></td>
                                <td><span class="badge <?php echo $statusClass; ?>"><?php echo htmlspecialchars($status); ?></span></td>
                                <td><?php echo htmlspecialchars($dns !== '' ? $dns : '-'); ?></td>
                                <td><?php echo htmlspecialchars($path); ?></td>
                                <td><?php echo htmlspecialchars($srv['last_check'] ?? '-'); ?></td>
                                <td>
                                    <div class="actions">
                                        <button type="button" class="iconbtn i-info" onclick="openSystemInfo(<?php echo $systemInfo; ?>)">i</button>
                                        <button type="button" class="iconbtn i-service" onclick="openServiceStatus(<?php echo $serviceInfo; ?>)">⚙</button>

                                        <form method="post" style="display:inline;">
                                            <input type="hidden" name="action" value="refresh">
                                            <input type="hidden" name="id" value="<?php echo htmlspecialchars($srv['id'] ?? ''); ?>">
                                            <button type="submit" class="iconbtn i-refresh">↻</button>
                                        </form>

                                        <a href="servers.php?edit=<?php echo urlencode($srv['id'] ?? ''); ?>" class="iconbtn i-edit" style="display:inline-flex;align-items:center;justify-content:center;text-decoration:none;">✎</a>

                                        <form method="post" style="display:inline;" onsubmit="return confirm('Delete this server?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo htmlspecialchars($srv['id'] ?? ''); ?>">
                                            <button type="submit" class="iconbtn i-delete">🗑</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                </div>

                <div class="pagination">
                    <?php
                    $params = $_GET;
                    for ($i = 1; $i <= $totalPages; $i++):
                        $params['page'] = $i;
                        $q = http_build_query($params);
                    ?>
                        <?php if ($i === $page): ?>
                            <span class="current"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?<?php echo htmlspecialchars($q); ?>"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal" id="systemModal">
    <div class="modal-box">
        <div class="modal-head">
            <div class="modal-tag" id="sysTitle">SYSTEM INFO</div>
            <div class="closex" onclick="closeModal('systemModal')">&times;</div>
        </div>
        <div class="modal-body">
            <div class="field"><label>Protocol</label><div class="fieldbox" id="sysProtocol"></div></div>
            <div class="field"><label>OS</label><div class="fieldbox" id="sysOs"></div></div>
            <div class="field"><label>CPU</label><div class="fieldbox" id="sysCpu"></div></div>
            <div class="field"><label>Memory</label><div class="fieldbox" id="sysMemory"></div></div>
            <div class="field"><label>Uptime</label><div class="fieldbox" id="sysUptime"></div></div>
            <div class="field"><label>DNS</label><div class="fieldbox" id="sysDns"></div></div>
        </div>
    </div>
</div>

<div class="modal" id="serviceModal">
    <div class="modal-box">
        <div class="modal-head">
            <div class="modal-tag" id="svcTitle">SERVICE STATUS</div>
            <div class="closex" onclick="closeModal('serviceModal')">&times;</div>
        </div>
        <div class="modal-body">
            <div class="field"><label>Status</label><div class="fieldbox" id="svcStatus"></div></div>
            <div class="field"><label>Path</label><div class="fieldbox" id="svcPath"></div></div>
            <div class="field">
                <label>WS example none TLS</label>
                <div class="fieldbox"><span id="svcNone"></span><button type="button" class="copybtn" onclick="copyText('svcNone')">📋</button></div>
            </div>
            <div class="field">
                <label>WS example TLS</label>
                <div class="fieldbox"><span id="svcTls"></span><button type="button" class="copybtn" onclick="copyText('svcTls')">📋</button></div>
            </div>
            <div class="field">
                <label>WS example GCP</label>
                <div class="fieldbox"><span id="svcGcp"></span><button type="button" class="copybtn" onclick="copyText('svcGcp')">📋</button></div>
            </div>
        </div>
    </div>
</div>

<script>
function openSystemInfo(data){
    document.getElementById('sysTitle').textContent = data.title || 'SYSTEM INFO';
    document.getElementById('sysProtocol').textContent = data.protocol || '';
    document.getElementById('sysOs').textContent = data.os || '';
    document.getElementById('sysCpu').textContent = data.cpu || '';
    document.getElementById('sysMemory').textContent = data.memory || '';
    document.getElementById('sysUptime').textContent = data.uptime || '';
    document.getElementById('sysDns').textContent = data.dns || '';
    document.getElementById('systemModal').style.display = 'block';
}

function openServiceStatus(data){
    document.getElementById('svcTitle').textContent = data.title || 'SERVICE STATUS';
    document.getElementById('svcStatus').textContent = data.service || '';
    document.getElementById('svcPath').textContent = data.path || '';
    document.getElementById('svcNone').textContent = data.none || '';
    document.getElementById('svcTls').textContent = data.tls || '';
    document.getElementById('svcGcp').textContent = data.gcp || '';
    document.getElementById('serviceModal').style.display = 'block';
}

function closeModal(id){
    document.getElementById(id).style.display = 'none';
}

function fallbackCopyText(text){
    const textarea = document.createElement('textarea');
    textarea.value = text;
    textarea.style.position = 'fixed';
    textarea.style.left = '-9999px';
    document.body.appendChild(textarea);
    textarea.focus();
    textarea.select();

    try {
        document.execCommand('copy');
        alert('Copied');
    } catch (err) {
        alert('Copy failed');
    }

    document.body.removeChild(textarea);
}

async function copyText(id){
    const text = document.getElementById(id).textContent || '';

    if (!text) {
        alert('Nothing to copy');
        return;
    }

    if (navigator.clipboard && window.isSecureContext) {
        try {
            await navigator.clipboard.writeText(text);
            alert('Copied');
            return;
        } catch (e) {}
    }

    fallbackCopyText(text);
}

window.onclick = function(e){
    const m1 = document.getElementById('systemModal');
    const m2 = document.getElementById('serviceModal');

    if (e.target === m1) m1.style.display = 'none';
    if (e.target === m2) m2.style.display = 'none';
}
</script>

</body>
</html>
