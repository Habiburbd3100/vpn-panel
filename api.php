<?php
header('Content-Type: application/json; charset=utf-8');

date_default_timezone_set('Asia/Dhaka');

function readJsonFile($path, $default = []) {
    if (!file_exists($path)) {
        return $default;
    }

    $data = json_decode(file_get_contents($path), true);
    return is_array($data) ? $data : $default;
}

function getCurrentHost() {
    if (!empty($_SERVER['HTTP_HOST'])) {
        return $_SERVER['HTTP_HOST'];
    }
    if (!empty($_SERVER['SERVER_NAME'])) {
        return $_SERVER['SERVER_NAME'];
    }
    return 'localhost';
}

$baseDir = __DIR__;

$settings = readJsonFile($baseDir . '/settings.json', [
    "panel_name" => "RabbiDev Panel",
    "panel_version" => "1.0.0",
    "default_dns" => "",
    "default_protocol" => "XRAY WS"
]);

$users = readJsonFile($baseDir . '/users.json', []);
$dnsRecords = readJsonFile($baseDir . '/dns_records.json', []);
$servers = readJsonFile($baseDir . '/servers.json', []);

$username = trim($_GET['username'] ?? '');

if ($username === '') {
    echo json_encode([
        "success" => false,
        "message" => "username parameter required",
        "example" => "/panel/api.php?username=623842"
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

$foundUser = null;

foreach ($users as $user) {
    if (($user['type'] ?? '') !== 'premium') {
        continue;
    }

    if (($user['username'] ?? '') === $username) {
        $foundUser = $user;
        break;
    }
}

if (!$foundUser) {
    echo json_encode([
        "success" => false,
        "message" => "User not found"
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

if (($foundUser['status'] ?? '') === 'Expired') {
    echo json_encode([
        "success" => false,
        "message" => "User expired"
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

if (($foundUser['blocked'] ?? 'No') === 'Yes') {
    echo json_encode([
        "success" => false,
        "message" => "User blocked"
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

/*
 |------------------------------------------------------------
 | Dynamic host resolve
 |------------------------------------------------------------
 | Priority:
 | 1. settings.json -> default_dns
 | 2. first active dns record
 | 3. current host
*/
$bdhost = trim($settings['default_dns'] ?? '');

if ($bdhost === '') {
    foreach ($dnsRecords as $record) {
        if (($record['status'] ?? '') !== 'Active') {
            continue;
        }

        $name = trim($record['name'] ?? '');
        $domain = trim($record['domain'] ?? '');

        if ($domain !== '') {
            if ($name === '@' || $name === '') {
                $bdhost = $domain;
            } else {
                $bdhost = $name . '.' . $domain;
            }
            break;
        }
    }
}

if ($bdhost === '') {
    $bdhost = getCurrentHost();
}

/*
 |------------------------------------------------------------
 | Dynamic key resolve
 |------------------------------------------------------------
 | Priority:
 | 1. bdkey field
 | 2. key field
 | 3. username
*/
$bdkey = trim($foundUser['bdkey'] ?? '');
if ($bdkey === '') {
    $bdkey = trim($foundUser['key'] ?? '');
}
if ($bdkey === '') {
    $bdkey = trim($foundUser['username'] ?? '');
}

$path = '/ws-rabbidev';

/*
 |------------------------------------------------------------
 | Optional protocol detect
 |------------------------------------------------------------
*/
$defaultProtocol = trim($settings['default_protocol'] ?? 'XRAY WS');

/*
 |------------------------------------------------------------
 | Final links
 |------------------------------------------------------------
*/
$tlsWs = "vless://{$bdkey}@{$bdhost}:443?mode=auto&path={$path}&security=tls&encryption=none&host={$bdhost}&type=ws&sni={$bdhost}#RabbiDev-TLS-443";

$httpWs = "vless://{$bdkey}@{$bdhost}:80?path={$path}&security=none&encryption=none&host={$bdhost}&type=ws#RabbiDev-WS-80";

$grpc = "vless://{$bdkey}@{$bdhost}:443?mode=gun&security=tls&type=grpc&serviceName=grpc-rabbidev&sni={$bdhost}#RabbiDev-gRPC";

echo json_encode([
    "success" => true,
    "brand" => "RabbiDev",
    "generated_at" => date('Y-m-d H:i:s'),
    "user" => [
        "username" => $foundUser['username'] ?? '',
        "upline" => $foundUser['upline'] ?? 'admin',
        "status" => $foundUser['status'] ?? 'Active',
        "blocked" => $foundUser['blocked'] ?? 'No',
        "expiry_time" => $foundUser['expiry_time'] ?? '',
        "countdown" => $foundUser['countdown'] ?? ''
    ],
    "dynamic" => [
        "bdkey" => $bdkey,
        "bdhost" => $bdhost,
        "default_protocol" => $defaultProtocol,
        "path" => $path
    ],
    "configs" => [
        [
            "name" => "RabbiDev-TLS-443",
            "type" => "ws-tls",
            "template" => "vless://{bdkey}@{bdhost}:443?mode=auto&path=/ws-rabbidev&security=tls&encryption=none&host={bdhost}&type=ws&sni={bdhost}#RabbiDev-TLS-443",
            "final_link" => $tlsWs
        ],
        [
            "name" => "RabbiDev-WS-80",
            "type" => "ws-http",
            "template" => "vless://{bdkey}@{bdhost}:80?path=/ws-rabbidev&security=none&encryption=none&host={bdhost}&type=ws#RabbiDev-WS-80",
            "final_link" => $httpWs
        ],
        [
            "name" => "RabbiDev-gRPC",
            "type" => "grpc-tls",
            "template" => "vless://{bdkey}@{bdhost}:443?mode=gun&security=tls&type=grpc&serviceName=grpc-rabbidev&sni={bdhost}#RabbiDev-gRPC",
            "final_link" => $grpc
        ]
    ]
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
