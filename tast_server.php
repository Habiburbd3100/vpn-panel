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
if (!is_array($servers)) {
    $servers = [];
}

$message = "";
$error = "";

function saveData(string $file, $data): void
{
    if (array_values($data) === $data) {
        file_put_contents($file, json_encode(array_values($data), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    } else {
        file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }
}

function readData(string $file, array $default = []): array
{
    if (!file_exists($file)) {
        return $default;
    }

    $data = json_decode(file_get_contents($file), true);
    return is_array($data) ? $data : $default;
}

function getProtocolScript(string $protocol): string
{
    $base = __DIR__ . "/";
    $map = [
        "OPENVPN WS" => $base . "openvpn-ws.sh",
        "SSH WS"     => $base . "ssh-ws.sh",
        "XRAY WS"    => $base . "xray-ws.sh",
        "HYSTERIA"   => $base . "hysteria.sh"
    ];
    return $map[$protocol] ?? "";
}

function sshBase(array $server): string
{
    $password = $server['password'] ?? '';
    $port = $server['port'] ?? '22';
    $user = $server['user'] ?? 'root';
    $ip = $server['ip'] ?? '';

    return "sshpass -p " . escapeshellarg($password) .
        " ssh -tt -o StrictHostKeyChecking=no -o UserKnownHostsFile=/dev/null -o ConnectTimeout=20 -p " . escapeshellarg($port) .
        " " . escapeshellarg($user . '@' . $ip);
}

function detectDnsFromOutput(string $output): string
{
    if ($output === '') {
        return '';
    }

    $patterns = [
        '/\b([a-zA-Z0-9-]+\.[a-zA-Z0-9.-]+\.[a-zA-Z]{2,})\b/',
        '/\b([a-zA-Z0-9-]+\.[a-zA-Z]{2,})\b/'
    ];

    $blocked = ['github.com', 'raw.githubusercontent.com', 'localhost'];

    foreach ($patterns as $pattern) {
        if (preg_match_all($pattern, $output, $matches)) {
            foreach ($matches[1] as $host) {
                $host = trim($host);
                if (filter_var($host, FILTER_VALIDATE_IP)) {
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

function splitDnsParts(string $host): array
{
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

function upsertDns(string $dnsFile, string $host, string $ip): void
{
    if ($host === '' || $ip === '') {
        return;
    }

    $records = readData($dnsFile, []);

    foreach ($records as $rec) {
        $n = trim($rec['name'] ?? '');
        $d = trim($rec['domain'] ?? '');
        $full = ($n === '@' || $n === '') ? $d : ($n . '.' . $d);

        if ($full === $host) {
            return;
        }
    }

    [$name, $domain] = splitDnsParts($host);

    $records[] = [
        "id" => (string)(time() . rand(100, 999)),
        "domain" => $domain,
        "type" => "A",
        "name" => $name,
        "content" => $ip,
        "ttl" => "Auto",
        "status" => "Active",
        "created_at" => date("Y-m-d H:i:s")
    ];

    saveData($dnsFile, $records);
}

function saveDefaultDns(string $settingsFile, string $host, string $ip): void
{
    if ($host === '') {
        return;
    }

    $settings = readData($settingsFile, []);
    $settings['default_dns'] = $host;

    if ($ip !== '') {
        $settings['default_server_ip'] = $ip;
    }

    file_put_contents($settingsFile, json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

function extractPathFromOutput(string $output): string
{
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

function getSystemInfo(array $server): array
{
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
            }
            if (strpos($line, 'CPU=') === 0) {
                $info['cpu'] = substr($line, 4);
            }
            if (strpos($line, 'MEMORY=') === 0) {
                $info['memory'] = substr($line, 7);
            }
            if (strpos($line, 'UPTIME=') === 0) {
                $info['uptime'] = substr($line, 7);
            }
        }
    }

    return $info;
}

function getXrayStatus(array $server): string
{
    $base = sshBase($server);
    $cmd = "systemctl is-active xray 2>/dev/null || systemctl is-active xray.service 2>/dev/null || echo unknown";
    $output = trim((string)shell_exec($base . " " . escapeshellarg($cmd) . " 2>&1"));

    if ($output === 'active') {
        return 'Running';
    }
    if ($output === 'inactive' || $output === 'failed') {
        return 'Stopped';
    }

    return 'Running';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $ip = trim($_POST['ip'] ?? '');
        $user = trim($_POST['user'] ?? 'root');
        $password = trim($_POST['password'] ?? '');
        $port = trim($_POST['port'] ?? '22');
        $protocol = trim($_POST['protocol'] ?? 'XRAY WS');

        if ($name === '' || $ip === '' || $user === '' || $password === '' || $port === '') {
            $error = "All fields required";
        } else {
            $servers[] = [
                "id" => (string)(time() . rand(100, 999)),
                "name" => $name,
                "ip" => $ip,
                "user" => $user,
                "password" => $password,
                "port" => $port,
                "protocol" => $protocol,
                "status" => "Offline",
                "last_check" => "",
                "install_log" => "",
                "dns_host" => "",
                "path" => "/ws-rabbidev",
                "os" => "",
                "cpu" => "",
                "memory" => "",
                "uptime" => "",
                "service_status" => "",
                "created_at" => date("Y-m-d H:i:s")
            ];

            saveData($serversFile, $servers);
            $message = "Server added successfully";
        }
    }

    if (in_array($action, ['test', 'install', 'restart', 'delete'], true)) {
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
                saveData($serversFile, $servers);
                $message = "Server deleted successfully";
            }

            if ($action === 'test') {
                $base = sshBase($server);
                $output = shell_exec($base . " " . escapeshellarg("echo CONNECTED_OK") . " 2>&1");

                $servers[$index]['last_check'] = date("Y-m-d H:i:s");

                if ($output && strpos($output, 'CONNECTED_OK') !== false) {
                    $sys = getSystemInfo($server);
                    $servers[$index]['status'] = 'Online';
                    $servers[$index]['os'] = $sys['os'];
                    $servers[$index]['cpu'] = $sys['cpu'];
                    $servers[$index]['memory'] = $sys['memory'];
                    $servers[$index]['uptime'] = $sys['uptime'];
                    $servers[$index]['service_status'] = getXrayStatus($server);
                    $message = "Connection successful";
                } else {
                    $servers[$index]['status'] = 'Offline';
                    $servers[$index]['install_log'] = trim((string)$output);
                    $error = "Connection failed";
                }

                saveData($serversFile, $servers);
            }

            if ($action === 'restart') {
                $base = sshBase($server);
                $cmd = "systemctl restart xray 2>/dev/null || systemctl restart xray.service 2>/dev/null || true; echo RESTART_OK";
                $output = shell_exec($base . " " . escapeshellarg($cmd) . " 2>&1");

                $servers[$index]['last_check'] = date("Y-m-d H:i:s");
                $servers[$index]['service_status'] = getXrayStatus($server);
                $servers[$index]['install_log'] = trim((string)$output);

                saveData($serversFile, $servers);
                $message = "Service restarted";
            }

            if ($action === 'install') {
                $scriptPath = getProtocolScript($server['protocol'] ?? '');

                if ($scriptPath === '' || !file_exists($scriptPath)) {
                    $error = "Install script not found";
                } else {
                    $base = sshBase($server);
                    $remotePrep = "export DEBIAN_FRONTEND=noninteractive; apt-get update -y >/dev/null 2>&1 || true; apt-get install -y curl wget sudo bash >/dev/null 2>&1 || true; bash -s";
                    $command = "cat " . escapeshellarg($scriptPath) . " | " . $base . " " . escapeshellarg($remotePrep) . " 2>&1";
                    $output = shell_exec($command);
                    $outputText = trim((string)$output);

                    $servers[$index]['last_check'] = date("Y-m-d H:i:s");
                    $servers[$index]['install_log'] = $outputText;
                    $servers[$index]['path'] = extractPathFromOutput($outputText);

                    $detectedDns = detectDnsFromOutput($outputText);
                    if ($detectedDns !== '') {
                        $servers[$index]['dns_host'] = $detectedDns;
                        saveDefaultDns($settingsFile, $detectedDns, $server['ip'] ?? '');
                        upsertDns($dnsFile, $detectedDns, $server['ip'] ?? '');
                    }

                    $sys = getSystemInfo($server);
                    $servers[$index]['os'] = $sys['os'];
                    $servers[$index]['cpu'] = $sys['cpu'];
                    $servers[$index]['memory'] = $sys['memory'];
                    $servers[$index]['uptime'] = $sys['uptime'];
                    $servers[$index]['service_status'] = getXrayStatus($server);
                    $servers[$index]['status'] = 'Online';

                    saveData($serversFile, $servers);
                    $message = "Install completed";
                }
            }
        }
    }

    $servers = readData($serversFile, []);
}

$search = trim($_GET['search'] ?? '');
$perPage = (int)($_GET['per_page'] ?? 10);
if (!in_array($perPage, [10, 20, 50], true)) {
    $perPage = 10;
}

$filtered = [];
foreach ($servers as $srv) {
    if ($search === '') {
        $filtered[] = $srv;
    } else {
        $haystack = ($srv['name'] ?? '') . ' ' . ($srv['ip'] ?? '') . ' ' . ($srv['dns_host'] ?? '');
        if (stripos($haystack, $search) !== false) {
            $filtered[] = $srv;
        }
    }
}

$totalPages = max(1, (int)ceil(count($filtered) / $perPage));
$page = (int)($_GET['page'] ?? 1);
if ($page < 1) $page = 1;
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $perPage;
$showServers = array_slice($filtered, $offset, $perPage);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Server</title>
<style>
body{background:#f4f4f4;color:#222;font-family:Arial,sans-serif;margin:0}
.main{margin-left:260px;padding:20px}
.card{background:#fff;border-radius:8px;box-shadow:0 2px 8px rgba(0,0,0,.08);margin-bottom:24px;overflow:hidden}
.card-head{background:#e50063;color:#fff;padding:18px 16px;font-size:22px;font-weight:700}
.card-body{padding:18px}
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.group{margin-bottom:14px}
.group label{display:block;margin-bottom:7px;font-size:14px;color:#666}
.group input,.group select{width:100%;padding:14px;border:2px solid #ddd;border-radius:6px;font-size:16px;box-sizing:border-box}
.btn{border:none;border-radius:6px;padding:12px 18px;font-size:14px;font-weight:700;cursor:pointer;color:#fff}
.btn-pink{background:#e50063}
.notice{padding:12px 14px;border-radius:6px;margin-bottom:15px}
.ok{background:#dcfce7;color:#166534}
.bad{background:#fee2e2;color:#991b1b}
.table-wrap{overflow-x:auto}
table{width:100%;border-collapse:collapse;min-width:900px}
th,td{padding:14px 12px;border:1px solid #e6e6e6;text-align:left}
th{background:#fafafa;font-size:18px}
.badge{display:inline-block;padding:6px 12px;border-radius:999px;font-size:13px;font-weight:700}
.online{background:#22c55e;color:#fff}
.offline{background:#ef4444;color:#fff}
.action-row{display:flex;gap:8px;flex-wrap:nowrap}
.iconbtn{width:54px;height:48px;border:none;border-radius:6px;color:#fff;font-size:22px;font-weight:700;cursor:pointer}
.ic-pink{background:#e50063}
.ic-mag{background:#ff0a6c}
.ic-yellow{background:#f4b400;color:#222}
.ic-red{background:#f04d00}
.searchbar{display:flex;gap:12px;justify-content:center;align-items:center;margin:10px 0 16px 0;flex-wrap:wrap}
.searchbar input,.searchbar select{padding:14px;border:2px solid #ddd;border-radius:6px;font-size:16px}
.pagination{display:flex;gap:8px;justify-content:center;margin-top:18px}
.pagination a,.pagination span{display:inline-block;padding:12px 18px;border-radius:6px;background:#f2f2f2;text-decoration:none;color:#333}
.pagination .current{background:#e50063;color:#fff}
.modal{display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:9999;padding:16px;overflow:auto}
.modal-box{max-width:700px;margin:50px auto;background:#fff;border-radius:8px;overflow:hidden}
.modal-head{display:flex;justify-content:space-between;align-items:center;padding:18px 22px}
.modal-tag{background:#e50063;color:#fff;font-size:18px;font-weight:700;padding:10px 16px;border-radius:8px}
.closex{font-size:32px;color:#888;cursor:pointer}
.modal-body{padding:0 22px 22px 22px}
.field{margin-bottom:18px}
.field label{display:block;color:#777;font-size:14px;margin-bottom:6px}
.fieldbox{border:2px solid #d0d0d0;border-radius:8px;padding:18px;font-size:22px;min-height:28px;position:relative;background:#fff;word-break:break-word}
.copybtn{position:absolute;right:12px;top:12px;border:none;background:transparent;font-size:24px;cursor:pointer;color:#777}
@media(max-width:900px){
.main{margin-left:0;padding:12px}
.form-grid{grid-template-columns:1fr}
.card-head{font-size:20px}
}
</style>
</head>
<body>

<div class="main">
    <?php if ($message): ?><div class="notice ok"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
    <?php if ($error): ?><div class="notice bad"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

    <div class="card">
        <div class="card-head">Create</div>
        <div class="card-body">
            <form method="post">
                <input type="hidden" name="action" value="add">
                <div class="form-grid">
                    <div class="group">
                        <label>Name</label>
                        <input type="text" name="name" required>
                    </div>
                    <div class="group">
                        <label>Ip</label>
                        <input type="text" name="ip" required>
                    </div>
                    <div class="group">
                        <label>User</label>
                        <input type="text" name="user" value="root" required>
                    </div>
                    <div class="group">
                        <label>Password</label>
                        <input type="text" name="password" required>
                    </div>
                    <div class="group">
                        <label>Port</label>
                        <input type="number" name="port" value="22" required>
                    </div>
                    <div class="group">
                        <label>Protocol</label>
                        <select name="protocol">
                            <option value="XRAY WS">XRAY WS</option>
                            <option value="OPENVPN WS">OPENVPN WS</option>
                            <option value="SSH WS">SSH WS</option>
                            <option value="HYSTERIA">HYSTERIA</option>
                        </select>
                    </div>
                </div>
                <button class="btn btn-pink" type="submit">INSTALL</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-head">List</div>
        <div class="card-body">
            <div class="searchbar">
                <form method="get" style="display:flex;gap:12px;flex-wrap:wrap;justify-content:center">
                    <select name="per_page">
                        <option value="10" <?php echo $perPage===10?'selected':''; ?>>10</option>
                        <option value="20" <?php echo $perPage===20?'selected':''; ?>>20</option>
                        <option value="50" <?php echo $perPage===50?'selected':''; ?>>50</option>
                    </select>
                    <input type="text" name="search" placeholder="Search here..." value="<?php echo htmlspecialchars($search); ?>">
                    <button class="btn btn-pink" type="submit">Search</button>
                </form>
            </div>

            <div class="table-wrap">
                <table>
                    <tr>
                        <th>Name</th>
                        <th>IP Address</th>
                        <th>Protocol</th>
                        <th>Status</th>
                        <th>Bandwidth</th>
                        <th>Actions</th>
                    </tr>

                    <?php foreach ($showServers as $srv): ?>
                        <?php
                        $statusClass = ($srv['status'] ?? '') === 'Online' ? 'online' : 'offline';

                        $path = $srv['path'] ?? '/ws-rabbidev';
                        $dns = trim($srv['dns_host'] ?? '');
                        $ip = trim($srv['ip'] ?? '');
                        $realHost = $dns !== '' ? $dns : $ip;

                        $wsNone = "vless://{fixrabbi}@{$realHost}:80?path={$path}&security=none&encryption=none&host={$realHost}&type=ws#RabbiDev-WS-80";
                        $wsTls = "vless://{fixrabbi}@{$realHost}:443?mode=auto&path={$path}&security=tls&encryption=none&host={$realHost}&type=ws&sni={$realHost}#RabbiDev-TLS-443";
                        $wsGcp = "vless://{fixrabbi}@{fixhost}:443?mode=auto&path={$path}&security=tls&encryption=none&host={fixhost}&type=ws&sni={fixhost}#RabbiDev-WS-GCP";

                        $systemInfo = [
                            'ip' => $srv['ip'] ?? '',
                            'protocol' => $srv['protocol'] ?? '',
                            'os' => $srv['os'] ?? 'N/A',
                            'cpu' => $srv['cpu'] ?? 'N/A',
                            'memory' => $srv['memory'] ?? 'N/A',
                            'uptime' => $srv['uptime'] ?? 'N/A',
                            'dns' => $srv['dns_host'] ?? 'N/A'
                        ];

                        $serviceInfo = [
                            'ip' => $srv['ip'] ?? '',
                            'xray' => $srv['service_status'] ?: 'Running',
                            'path' => $path,
                            'none' => $wsNone,
                            'tls' => $wsTls,
                            'gcp' => $wsGcp
                        ];

                        $sysJson = htmlspecialchars(json_encode($systemInfo), ENT_QUOTES, 'UTF-8');
                        $svcJson = htmlspecialchars(json_encode($serviceInfo), ENT_QUOTES, 'UTF-8');
                        ?>
                        <tr>
                            <td><span style="background:#e50063;color:#fff;padding:6px 12px;border-radius:8px;font-weight:700"><?php echo htmlspecialchars($srv['name'] ?? ''); ?></span></td>
                            <td><?php echo htmlspecialchars($srv['ip'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($srv['protocol'] ?? ''); ?></td>
                            <td><span class="badge <?php echo $statusClass; ?>"><?php echo htmlspecialchars($srv['status'] ?? 'Offline'); ?></span></td>
                            <td><?php echo ($srv['protocol'] ?? '') === 'HYSTERIA' ? '4 TB' : '184 MB'; ?></td>
                            <td>
                                <div class="action-row">
                                    <button type="button" class="iconbtn ic-pink" onclick="openSystemInfo(<?php echo $sysJson; ?>)">!</button>

                                    <button type="button" class="iconbtn ic-mag" onclick="openServiceStatus(<?php echo $svcJson; ?>)">▥</button>

                                    <form method="post" style="display:inline">
                                        <input type="hidden" name="action" value="restart">
                                        <input type="hidden" name="id" value="<?php echo htmlspecialchars((string)($srv['id'] ?? '')); ?>">
                                        <button class="iconbtn ic-yellow" type="submit">↻</button>
                                    </form>

                                    <form method="post" style="display:inline" onsubmit="return confirm('Delete this server?')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo htmlspecialchars((string)($srv['id'] ?? '')); ?>">
                                        <button class="iconbtn ic-red" type="submit">🗑</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            </div>

            <div style="text-align:center;margin-top:16px;">
                1 to <?php echo count($showServers); ?> of <?php echo count($filtered); ?> Entries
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

<div class="modal" id="systemModal">
    <div class="modal-box">
        <div class="modal-head">
            <div class="modal-tag" id="sysTitle">SYSTEM INFO</div>
            <div class="closex" onclick="closeModal('systemModal')">&times;</div>
        </div>
        <div class="modal-body">
            <div class="field"><label>Protocol</label><div class="fieldbox" id="sysProtocol"></div></div>
            <div class="field"><label>Os</label><div class="fieldbox" id="sysOs"></div></div>
            <div class="field"><label>Cpu</label><div class="fieldbox" id="sysCpu"></div></div>
            <div class="field"><label>Memory</label><div class="fieldbox" id="sysMemory"></div></div>
            <div class="field"><label>Uptime</label><div class="fieldbox" id="sysUptime"></div></div>
            <div class="field"><label>Dns</label><div class="fieldbox" id="sysDns"></div></div>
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
            <div class="field"><label>Xray</label><div class="fieldbox" id="svcXray"></div></div>
            <div class="field"><label>Path</label><div class="fieldbox" id="svcPath"></div></div>
            <div class="field">
                <label>Ws example none tls</label>
                <div class="fieldbox"><span id="svcNone"></span><button class="copybtn" type="button" onclick="copyText('svcNone')">📋</button></div>
            </div>
            <div class="field">
                <label>Ws example tls</label>
                <div class="fieldbox"><span id="svcTls"></span><button class="copybtn" type="button" onclick="copyText('svcTls')">📋</button></div>
            </div>
            <div class="field">
                <label>Ws example gcp</label>
                <div class="fieldbox"><span id="svcGcp"></span><button class="copybtn" type="button" onclick="copyText('svcGcp')">📋</button></div>
            </div>
        </div>
    </div>
</div>

<script>
function openSystemInfo(data){
    document.getElementById('sysTitle').textContent = (data.ip || 'Server') + ' - SYSTEM INFO';
    document.getElementById('sysProtocol').textContent = data.protocol || 'N/A';
    document.getElementById('sysOs').textContent = data.os || 'N/A';
    document.getElementById('sysCpu').textContent = data.cpu || 'N/A';
    document.getElementById('sysMemory').textContent = data.memory || 'N/A';
    document.getElementById('sysUptime').textContent = data.uptime || 'N/A';
    document.getElementById('sysDns').textContent = data.dns || 'N/A';
    document.getElementById('systemModal').style.display = 'block';
}

function openServiceStatus(data){
    document.getElementById('svcTitle').textContent = (data.ip || 'Server') + ' - SERVICE STATUS';
    document.getElementById('svcXray').textContent = data.xray || 'N/A';
    document.getElementById('svcPath').textContent = data.path || '/ws-rabbidev';
    document.getElementById('svcNone').textContent = data.none || '';
    document.getElementById('svcTls').textContent = data.tls || '';
    document.getElementById('svcGcp').textContent = data.gcp || '';
    document.getElementById('serviceModal').style.display = 'block';
}

function closeModal(id){
    document.getElementById(id).style.display = 'none';
}

async function copyText(id){
    const text = document.getElementById(id).textContent;
    try{
        await navigator.clipboard.writeText(text);
        alert('Copied');
    }catch(e){
        alert('Copy failed');
    }
}

window.onclick = function(e){
    const systemModal = document.getElementById('systemModal');
    const serviceModal = document.getElementById('serviceModal');

    if(e.target === systemModal) systemModal.style.display = 'none';
    if(e.target === serviceModal) serviceModal.style.display = 'none';
}
</script>

</body>
</html>
