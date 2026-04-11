<?php
session_start();

// অ্যাডমিন চেক
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

// সাইডবার ইনক্লুড (নিশ্চিত করুন এই ফাইলটি আছে)
if (file_exists("sidebar.php")) {
    include "sidebar.php";
}

$serversFile = __DIR__ . '/servers.json';
$usersFile   = __DIR__ . '/users.json';

// ডাটা লোড করা
function loadJsonData($filePath) {
    if (file_exists($filePath)) {
        $data = json_decode(file_get_contents($filePath), true);
        return is_array($data) ? $data : [];
    }
    return [];
}

$servers = loadJsonData($serversFile);
$users   = loadJsonData($usersFile);

// স্ট্যাটাস ক্যালকুলেশন
$totalServers   = count($servers);
$totalUsers     = count($users);
$totalResellers = 0; // আপনার লজিক অনুযায়ী এখানে রিসেলার কাউন্ট বসাতে পারেন
$totalCredits   = 99999;
$onlineServers  = 0;

foreach ($servers as $server) {
    if (isset($server['status']) && strtolower($server['status']) === 'online') {
        $onlineServers++;
    }
}

// চার্ট ক্যালকুলেশন (শতাংশ বের করা)
$serverSuccessRate = ($totalServers > 0) ? ($onlineServers / $totalServers) * 360 : 0;

// অ্যাক্টিভিটি লগ তৈরি (সর্বশেষ ১০টি চেক)
$activities = [];
foreach ($servers as $server) {
    $activities[] = [
        'date' => !empty($server['last_check']) ? $server['last_check'] : date("Y-m-d H:i"),
        'action' => 'Server: ' . ($server['name'] ?? 'Unknown'),
        'status' => ($server['status'] ?? 'Offline')
    ];
}

// সর্বশেষ আপডেটগুলো উপরে দেখানোর জন্য সর্টিং
usort($activities, function($a, $b) {
    return strtotime($b['date']) - strtotime($a['date']);
});
$activities = array_slice($activities, 0, 10);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RabbiDev Panel Dashboard</title>
    <style>
        :root {
            --bg-dark: #020617;
            --card-bg: #0f172a;
            --border-color: #1e293b;
            --accent-blue: #3b82f6;
            --success-green: #22c55e;
            --warning-orange: #f59e0b;
        }

        body { background: var(--bg-dark); color: #fff; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 0; }
        .main { margin-left: 260px; padding: 30px; transition: 0.3s; }
        
        /* Topbar & Quick Actions */
        .topbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .topbar h2 { font-size: 28px; font-weight: bold; color: #f8fafc; }
        .quick-actions { display: flex; gap: 12px; }
        .quick-actions a { background: var(--card-bg); color: #cbd5e1; text-decoration: none; padding: 10px 18px; border-radius: 8px; border: 1px solid var(--border-color); font-size: 14px; transition: 0.2s; }
        .quick-actions a:hover { background: var(--border-color); color: #fff; border-color: var(--accent-blue); }

        /* Statistics Cards */
        .stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 30px; }
        .stat { background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 16px; padding: 20px; position: relative; overflow: hidden; }
        .stat h3 { margin: 0 0 10px 0; font-size: 14px; color: #94a3b8; text-transform: uppercase; letter-spacing: 1px; }
        .stat .number { font-size: 32px; font-weight: 800; color: #fff; }
        .stat::after { content: ""; position: absolute; bottom: 0; left: 0; width: 100%; height: 4px; background: var(--accent-blue); opacity: 0.3; }

        /* Grid Layout */
        .grid { display: grid; grid-template-columns: 2fr 1.2fr; gap: 25px; }
        .card { background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 16px; overflow: hidden; }
        .card-header { background: #1e293b; padding: 16px 20px; font-size: 18px; font-weight: 600; border-bottom: 1px solid var(--border-color); }
        .card-body { padding: 20px; }

        /* Table Style */
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 14px; border-bottom: 1px solid #1e293b; font-size: 14px; }
        th { color: #64748b; font-weight: 600; }
        .badge { padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: bold; }
        .badge-online { background: rgba(34, 197, 94, 0.1); color: var(--success-green); }
        .badge-offline { background: rgba(239, 68, 68, 0.1); color: #ef4444; }

        /* Dynamic Chart Ring */
        .chart-box { height: 300px; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 20px; }
        .ring {
            width: 150px; height: 150px; border-radius: 50%;
            background: conic-gradient(var(--success-green) 0deg <?php echo $serverSuccessRate; ?>deg, #334155 <?php echo $serverSuccessRate; ?>deg 360deg);
            display: flex; align-items: center; justify-content: center; box-shadow: 0 0 20px rgba(0,0,0,0.5);
        }
        .ring::after { content: "<?php echo $totalServers > 0 ? round(($onlineServers/$totalServers)*100) : 0; ?>%"; position: absolute; font-size: 24px; font-weight: bold; }
        .ring-inner { width: 110px; height: 110px; background: var(--card-bg); border-radius: 50%; }

        .legend-item { display: flex; align-items: center; gap: 12px; margin-bottom: 10px; font-size: 14px; color: #cbd5e1; }
        .dot { width: 10px; height: 10px; border-radius: 50%; }

        @media (max-width: 1024px) {
            .main { margin-left: 0; padding: 20px; }
            .stats { grid-template-columns: repeat(2, 1fr); }
            .grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<div class="main">
    <div class="topbar">
        <h2>RabbiDev Dashboard</h2>
        <div class="quick-actions">
            <a href="servers.php">➕ Servers</a>
            <a href="users.php">👥 Users</a>
            <a href="settings.php">⚙️ Settings</a>
        </div>
    </div>

    <div class="stats">
        <div class="stat" style="border-left: 4px solid var(--success-green);">
            <h3>Online Servers</h3>
            <div class="number"><?php echo $onlineServers; ?></div>
        </div>
        <div class="stat" style="border-left: 4px solid var(--accent-blue);">
            <h3>Total Users</h3>
            <div class="number"><?php echo $totalUsers; ?></div>
        </div>
        <div class="stat" style="border-left: 4px solid var(--warning-orange);">
            <h3>Resellers</h3>
            <div class="number"><?php echo $totalResellers; ?></div>
        </div>
        <div class="stat" style="border-left: 4px solid #a855f7;">
            <h3>Credits</h3>
            <div class="number"><?php echo number_format($totalCredits); ?></div>
        </div>
    </div>

    <div class="grid">
        <div class="card">
            <div class="card-header">Recent Server Activities</div>
            <div class="card-body">
                <?php if (count($activities) > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Timestamp</th>
                                <th>Server Name</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($activities as $act): ?>
                                <tr>
                                    <td style="color: #94a3b8;"><?php echo $act['date']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($act['action']); ?></strong></td>
                                    <td>
                                        <span class="badge <?php echo (strtolower($act['status']) == 'online') ? 'badge-online' : 'badge-offline'; ?>">
                                            <?php echo strtoupper($act['status']); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p style="text-align:center; color:#64748b;">No activities recorded yet.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Server Health</div>
            <div class="card-body">
                <div class="chart-box">
                    <div class="ring"><div class="ring-inner"></div></div>
                    
                    <div style="width: 100%;">
                        <div class="legend-item">
                            <span class="dot" style="background:var(--success-green);"></span>
                            <span>Online Servers: <strong><?php echo $onlineServers; ?></strong></span>
                        </div>
                        <div class="legend-item">
                            <span class="dot" style="background:var(--accent-blue);"></span>
                            <span>Total Users: <strong><?php echo $totalUsers; ?></strong></span>
                        </div>
                        <div class="legend-item">
                            <span class="dot" style="background:#334155;"></span>
                            <span>Inactive Servers: <strong><?php echo ($totalServers - $onlineServers); ?></strong></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>
