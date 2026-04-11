<?php
session_start();

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

$file = __DIR__ . '/servers.json';

if (!file_exists($file)) {
    file_put_contents($file, json_encode([], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

$servers = json_decode(file_get_contents($file), true);
if (!is_array($servers)) {
    $servers = [];
}

function saveServers($file, $servers)
{
    file_put_contents($file, json_encode($servers, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

function redirectToServers($message = '', $success = '', $error = '')
{
    $params = [];

    if ($success !== '') {
        $params[] = 'success=' . urlencode($success);
    }

    if ($message !== '') {
        $params[] = 'message=' . urlencode($message);
    }

    if ($error !== '') {
        $params[] = 'error=' . urlencode($error);
    }

    $query = $params ? ('?' . implode('&', $params)) : '';
    header("Location: servers.php" . $query);
    exit;
}

function findServerIndex($servers, $id)
{
    foreach ($servers as $key => $server) {
        if ((string)($server['id'] ?? '') === (string)$id) {
            return $key;
        }
    }
    return null;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectToServers();
}

$action = trim($_POST['action'] ?? '');

if ($action === 'add') {
    $name     = trim($_POST['name'] ?? '');
    $ip       = trim($_POST['ip'] ?? '');
    $user     = trim($_POST['user'] ?? 'root');
    $password = trim($_POST['password'] ?? '');
    $port     = trim($_POST['port'] ?? '22');
    $protocol = trim($_POST['protocol'] ?? '');

    if ($name === '' || $ip === '' || $user === '' || $password === '' || $port === '' || $protocol === '') {
        redirectToServers('', '', 'All fields are required');
    }

    $servers[] = [
        'id'          => (string)(time() . rand(100, 999)),
        'name'        => $name,
        'ip'          => $ip,
        'user'        => $user,
        'password'    => $password,
        'port'        => $port,
        'protocol'    => $protocol,
        'status'      => 'Offline',
        'last_check'  => '',
        'install_log' => ''
    ];

    saveServers($file, $servers);
    redirectToServers('Server added successfully', '1');
}

$id = $_POST['id'] ?? '';
$index = findServerIndex($servers, $id);

if ($index === null) {
    redirectToServers('', '', 'Server not found');
}

if ($action === 'delete') {
    array_splice($servers, $index, 1);
    saveServers($file, $servers);
    redirectToServers('Server deleted successfully', '4');
}

$server   = $servers[$index];
$ip       = trim($server['ip'] ?? '');
$user     = trim($server['user'] ?? 'root');
$password = trim($server['password'] ?? '');
$port     = trim($server['port'] ?? '22');
$protocol = trim($server['protocol'] ?? '');

if ($ip === '' || $user === '' || $password === '' || $port === '') {
    redirectToServers('', '', 'Saved server data is incomplete');
}

if (!function_exists('shell_exec')) {
    redirectToServers('', '', 'shell_exec is disabled on this server');
}

$sshpassPath = trim((string)shell_exec('which sshpass 2>/dev/null'));
if ($sshpassPath === '') {
    redirectToServers('', '', 'sshpass is not installed');
}

if ($action === 'test') {
    $command = $sshpassPath . ' -p ' . escapeshellarg($password) .
        ' ssh -o StrictHostKeyChecking=no -o UserKnownHostsFile=/dev/null -o ConnectTimeout=10 -p ' . escapeshellarg($port) .
        ' ' . escapeshellarg($user . '@' . $ip) .
        " 'echo CONNECTED_OK' 2>&1";

    $output = shell_exec($command);

    $servers[$index]['last_check'] = date('Y-m-d H:i:s');

    if ($output && strpos($output, 'CONNECTED_OK') !== false) {
        $servers[$index]['status'] = 'Online';
        $servers[$index]['install_log'] = 'Connection successful';
        saveServers($file, $servers);
        redirectToServers('Connection successful', '2');
    } else {
        $servers[$index]['status'] = 'Offline';
        $servers[$index]['install_log'] = $output ?: 'Connection failed';
        saveServers($file, $servers);
        redirectToServers("Connection failed\n" . ($output ?: 'No output'), '2');
    }
}

if ($action === 'install') {
    $installCommand = '';

    switch ($protocol) {
        case 'XRAY WS':
            $installCommand = "bash <(curl -Ls https://raw.githubusercontent.com/Habiburbd3100/vpn-panel/main/xray-ws.sh)";
            break;

        case 'OPENVPN WS':
            $installCommand = "bash <(curl -Ls https://raw.githubusercontent.com/Habiburbd3100/vpn-panel/main/openvpn-ws.sh)";
            break;

        case 'SSH WS':
            $installCommand = "bash <(curl -Ls https://raw.githubusercontent.com/Habiburbd3100/vpn-panel/main/ssh-ws.sh)";
            break;

        case 'HYSTERIA':
            $installCommand = "bash <(curl -Ls https://raw.githubusercontent.com/Habiburbd3100/vpn-panel/main/hysteria.sh)";
            break;

        default:
            $installCommand = "echo 'Protocol not supported'";
            break;
    }

    $command = $sshpassPath . ' -p ' . escapeshellarg($password) .
        ' ssh -tt -o StrictHostKeyChecking=no -o UserKnownHostsFile=/dev/null -o ConnectTimeout=20 -p ' . escapeshellarg($port) .
        ' ' . escapeshellarg($user . '@' . $ip) .
        " 'bash -lc " . escapeshellarg($installCommand) . "' 2>&1";

    $output = shell_exec($command);

    $servers[$index]['install_log'] = $output ?: 'No output';
    $servers[$index]['last_check'] = date('Y-m-d H:i:s');

    if (
        $output &&
        stripos($output, 'not supported') === false &&
        stripos($output, 'No such file') === false &&
        stripos($output, 'could not resolve host') === false &&
        stripos($output, 'permission denied') === false &&
        stripos($output, 'connection refused') === false
    ) {
        $servers[$index]['status'] = 'Online';
    } else {
        $servers[$index]['status'] = 'Offline';
    }

    saveServers($file, $servers);
    redirectToServers($output ?: 'Install completed', '3');
}

redirectToServers('', '', 'Invalid action');
?>
