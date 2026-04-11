<?php
session_start();

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

include "sidebar.php";

$file = __DIR__ . "/users.json";

if (!file_exists($file)) {
    file_put_contents($file, json_encode([], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

$users = json_decode(file_get_contents($file), true);
if (!is_array($users)) {
    $users = [];
}

$message = "";
$error = "";

function saveUsers($file, $users) {
    file_put_contents($file, json_encode(array_values($users), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

function randomDigits($length = 5) {
    $min = (int) str_pad('1', $length, '0');
    $max = (int) str_pad('', $length, '9');
    return (string)rand($min, $max);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'bulk_create') {
        $prefix = trim($_POST['prefix'] ?? 'vpn');
        $count = (int)($_POST['count'] ?? 1);
        $duration = (int)($_POST['duration'] ?? 1);
        $passwordType = trim($_POST['password_type'] ?? 'random');
        $fixedPassword = trim($_POST['fixed_password'] ?? '');
        $userType = trim($_POST['user_type'] ?? 'premium');

        if ($count < 1) $count = 1;
        if ($count > 200) $count = 200;

        $created = 0;

        for ($i = 1; $i <= $count; $i++) {
            $username = $prefix . randomDigits(5);

            $exists = false;
            foreach ($users as $u) {
                if (($u['username'] ?? '') === $username) {
                    $exists = true;
                    break;
                }
            }

            if ($exists) {
                continue;
            }

            if ($passwordType === 'fixed' && $fixedPassword !== '') {
                $password = $fixedPassword;
            } else {
                $password = randomDigits(5);
            }

            $createTime = date("Y-m-d H:i:s");
            $expiryTime = date("Y-m-d", strtotime("+$duration month"));

            $users[] = [
                "id" => (string)(time() . rand(100, 999) . $i),
                "type" => $userType,
                "username" => $username,
                "password" => $password,
                "upline" => "admin",
                "blocked" => "No",
                "status" => "Active",
                "create_time" => $createTime,
                "expiry_time" => $expiryTime,
                "countdown" => $duration . " month",
                "credits_used" => $duration,
                "usage_openvpn" => "0 B",
                "usage_openconnect" => "0 B",
                "usage_hysteria" => "0 B",
                "usage_xray" => "0 B",
                "total_limit" => "100 GB",
                "device_id" => "N/A",
                "device_model" => "N/A"
            ];

            $created++;
        }

        saveUsers($file, $users);
        $message = "Bulk create completed. Total created: " . $created;
    }
}

$totalUsers = count($users);
$premiumCount = 0;
$resellerCount = 0;

foreach ($users as $u) {
    if (($u['type'] ?? '') === 'premium') {
        $premiumCount++;
    }
    if (($u['type'] ?? '') === 'reseller') {
        $resellerCount++;
    }
}

$recentUsers = array_reverse($users);
$recentUsers = array_slice($recentUsers, 0, 20);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Bulk Create</title>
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
.stats{
    display:grid;
    grid-template-columns:repeat(3,1fr);
    gap:15px;
    margin-bottom:20px;
}
.stat{
    background:#0f172a;
    border:1px solid #1e293b;
    border-radius:12px;
    padding:16px;
}
.stat h3{
    margin:0 0 8px 0;
    font-size:14px;
    color:#cbd5e1;
}
.stat .num{
    font-size:24px;
    font-weight:bold;
}
.grid{
    display:grid;
    grid-template-columns:360px 1fr;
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
input, select{
    width:100%;
    padding:12px;
    border:1px solid #334155;
    border-radius:8px;
    background:#020617;
    color:#fff;
    outline:none;
}
input:focus, select:focus{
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
.error{background:#7f1d1d;color:#fee2e2;}
.table-wrap{
    overflow-x:auto;
}
table{
    width:100%;
    border-collapse:collapse;
}
th, td{
    padding:12px 10px;
    border-bottom:1px solid #1e293b;
    text-align:left;
    font-size:14px;
}
th{color:#cbd5e1;}
.badge{
    display:inline-block;
    padding:4px 10px;
    border-radius:999px;
    font-size:12px;
    font-weight:bold;
    background:#14532d;
    color:#dcfce7;
}
.empty{
    color:#94a3b8;
    font-size:14px;
}
.help{
    color:#94a3b8;
    font-size:13px;
    margin-top:6px;
}
@media (max-width: 1100px){
    .grid{grid-template-columns:1fr;}
    .stats{grid-template-columns:repeat(2,1fr);}
}
@media (max-width: 768px){
    .main{margin-left:0;padding:15px;}
    .stats{grid-template-columns:1fr;}
}
</style>
</head>
<body>

<div class="main">
    <div class="top-row">
        <div class="page-title">Bulk Create Users</div>
    </div>

    <?php if ($message): ?>
        <div class="notice success"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="notice error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="stats">
        <div class="stat">
            <h3>Total Users</h3>
            <div class="num"><?php echo $totalUsers; ?></div>
        </div>
        <div class="stat">
            <h3>Premium Users</h3>
            <div class="num"><?php echo $premiumCount; ?></div>
        </div>
        <div class="stat">
            <h3>Resellers</h3>
            <div class="num"><?php echo $resellerCount; ?></div>
        </div>
    </div>

    <div class="grid">
        <div class="card">
            <div class="card-header">Bulk Generator</div>
            <div class="card-body">
                <form method="post">
                    <input type="hidden" name="action" value="bulk_create">

                    <div class="input-group">
                        <label>Username Prefix</label>
                        <input type="text" name="prefix" value="vpn" required>
                        <div class="help">Example: vpn → vpn12345</div>
                    </div>

                    <div class="input-group">
                        <label>Total Accounts</label>
                        <input type="number" name="count" value="10" min="1" max="200" required>
                    </div>

                    <div class="input-group">
                        <label>Expiration / Duration</label>
                        <select name="duration">
                            <option value="1">1 Month</option>
                            <option value="2">2 Months</option>
                            <option value="3">3 Months</option>
                            <option value="6">6 Months</option>
                            <option value="12">12 Months</option>
                        </select>
                    </div>

                    <div class="input-group">
                        <label>User Type</label>
                        <select name="user_type">
                            <option value="premium">Premium</option>
                            <option value="reseller">Reseller</option>
                        </select>
                    </div>

                    <div class="input-group">
                        <label>Password Type</label>
                        <select name="password_type" id="password_type" onchange="togglePasswordField()">
                            <option value="random">Random Password</option>
                            <option value="fixed">Fixed Password</option>
                        </select>
                    </div>

                    <div class="input-group" id="fixed_password_group" style="display:none;">
                        <label>Fixed Password</label>
                        <input type="text" name="fixed_password" placeholder="Enter fixed password">
                    </div>

                    <button type="submit" class="btn btn-blue">Generate Bulk Users</button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Recent Generated Users</div>
            <div class="card-body">
                <?php if (count($recentUsers) > 0): ?>
                    <div class="table-wrap">
                        <table>
                            <tr>
                                <th>Username</th>
                                <th>Password</th>
                                <th>Type</th>
                                <th>Expiry</th>
                                <th>Status</th>
                            </tr>

                            <?php foreach ($recentUsers as $user): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($user['username'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($user['password'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($user['type'] ?? 'premium'); ?></td>
                                    <td><?php echo htmlspecialchars($user['expiry_time'] ?? ''); ?></td>
                                    <td><span class="badge"><?php echo htmlspecialchars($user['status'] ?? 'Active'); ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty">No users found</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
function togglePasswordField() {
    const type = document.getElementById('password_type').value;
    const box = document.getElementById('fixed_password_group');
    box.style.display = (type === 'fixed') ? 'block' : 'none';
}
</script>

</body>
</html>
