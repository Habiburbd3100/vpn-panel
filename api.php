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

$baseDir = __DIR__;

$settings = readJsonFile($baseDir . '/settings.json', [
    "panel_name" => "RabbiDev Panel",
    "panel_version" => "1.0.0",
    "admin_name" => "admin",
    "default_protocol" => "XRAY WS",
    "default_dns" => "",
    "default_server_ip" => "",
    "notice_text" => "Welcome to RabbiDev Panel"
]);

$servers = readJsonFile($baseDir . '/servers.json', []);
$users = readJsonFile($baseDir . '/users.json', []);
$jsonConfigs = readJsonFile($baseDir . '/json_configs.json', []);
$dnsRecords = readJsonFile($baseDir . '/dns_records.json', []);
$logs = readJsonFile($baseDir . '/logs.json', []);

$activeServers = [];
foreach ($servers as $server) {
    $status = $server['status'] ?? '';
    if ($status === 'Online' || $status === 'Installed') {
        $activeServers[] = [
            "id" => $server['id'] ?? '',
            "name" => $server['name'] ?? '',
            "ip" => $server['ip'] ?? '',
            "port" => $server['port'] ?? '',
            "protocol" => $server['protocol'] ?? '',
            "status" => $status,
            "last_check" => $server['last_check'] ?? ''
        ];
    }
}

$activeJsonConfigs = [];
foreach ($jsonConfigs as $config) {
    if (($config['status'] ?? '') === 'Active') {
        $activeJsonConfigs[] = [
            "id" => $config['id'] ?? '',
            "name" => $config['name'] ?? '',
            "domain" => $config['domain'] ?? '',
            "server_ip" => $config['server_ip'] ?? '',
            "protocol" => $config['protocol'] ?? '',
            "port" => $config['port'] ?? '',
            "status" => $config['status'] ?? '',
            "created_at" => $config['created_at'] ?? ''
        ];
    }
}

$premiumCount = 0;
$resellerCount = 0;
$activePremiumCount = 0;

foreach ($users as $user) {
    $type = $user['type'] ?? '';
    $status = $user['status'] ?? '';

    if ($type === 'premium') {
        $premiumCount++;
        if ($status === 'Active') {
            $activePremiumCount++;
        }
    }

    if ($type === 'reseller') {
        $resellerCount++;
    }
}

$response = [
    "success" => true,
    "generated_at" => date('Y-m-d H:i:s'),
    "panel" => [
        "name" => $settings['panel_name'] ?? 'RabbiDev Panel',
        "version" => $settings['panel_version'] ?? '1.0.0',
        "admin_name" => $settings['admin_name'] ?? 'admin',
        "default_protocol" => $settings['default_protocol'] ?? '',
        "default_dns" => $settings['default_dns'] ?? '',
        "default_server_ip" => $settings['default_server_ip'] ?? '',
        "notice_text" => $settings['notice_text'] ?? ''
    ],
    "stats" => [
        "total_servers" => count($servers),
        "active_servers" => count($activeServers),
        "total_json_configs" => count($jsonConfigs),
        "active_json_configs" => count($activeJsonConfigs),
        "total_users" => count($users),
        "premium_users" => $premiumCount,
        "active_premium_users" => $activePremiumCount,
        "resellers" => $resellerCount,
        "dns_records" => count($dnsRecords),
        "logs" => count($logs)
    ],
    "servers" => $activeServers,
    "configs" => $activeJsonConfigs
];

echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
