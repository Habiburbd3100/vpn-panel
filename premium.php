<?php
session_start();

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

include "sidebar.php";

$usersFile = __DIR__ . '/users.json';
$serversFile = __DIR__ . '/servers.json'; // সার্ভার লিস্ট দেখানোর জন্য

// ফাইল চেক ও ডেটা লোড
if (!file_exists($usersFile)) {
    file_put_contents($usersFile, json_encode([], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

$users = json_decode(file_get_contents($usersFile), true) ?? [];
$servers = file_exists($serversFile) ? json_decode(file_get_contents($serversFile), true) : [];

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ১. ইউজার তৈরি করার লজিক
    if ($action === 'create') {
        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $days = (int)($_POST['days'] ?? 30);
        $limit = (int)($_POST['limit'] ?? 1);
        $server = trim($_POST['server'] ?? 'Default');

        if ($username === '' || $password === '') {
            $error = 'ইউজারনেম এবং পাসওয়ার্ড অবশ্যই দিতে হবে!';
        } else {
            // ইউজারনেম আগে থেকে আছে কি না চেক
            $exists = false;
            foreach ($users as $u) {
                if (strtolower($u['username']) === strtolower($username)) {
                    $exists = true;
                    break;
                }
            }

            if ($exists) {
                $error = 'এই ইউজারনেমটি ইতিমধ্যে ব্যবহৃত হয়েছে!';
            } else {
                $expiryDate = date('Y-m-d', strtotime("+$days days"));

                $users[] = [
                    'id' => time() . rand(100, 999),
                    'type' => 'premium',
                    'username' => $username,
                    'password' => $password,
                    'days' => $days,
                    'limit' => $limit,
                    'server' => $server,
                    'created_at' => date('Y-m-d H:i:s'),
                    'expiry_date' => $expiryDate,
                    'status' => 'Active'
                ];

                file_put_contents($usersFile, json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
                $message = 'সফলভাবে প্রিমিয়াম ইউজার তৈরি হয়েছে!';
            }
        }
    }

    // ২. ইউজার ডিলিট করার লজিক
    if ($action === 'delete') {
        $id = $_POST['id'] ?? '';
        $users = array_filter($users, function($u) use ($id) {
            return (string)$u['id'] !== (string)$id;
        });
        file_put_contents($usersFile, json_encode(array_values($users), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $message = 'ইউজার ডিলিট করা হয়েছে!';
        // রিফ্রেশ ডেটা
        $users = json_decode(file_get_contents($usersFile), true);
    }
}

$premiumUsers = array_filter($users, fn($u) => ($u['type'] ?? '') === 'premium');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Premium Users - RabbiDev Panel</title>
    <style>
        :root { --bg: #020617; --card: #0f172a; --border: #1e293b; --blue: #2563eb; }
        body { background: var(--bg); color: #fff; font-family: 'Segoe UI', sans-serif; margin: 0; }
        .main { margin-left: 260px; padding: 30px; }
        .grid { display: grid; grid-template-columns: 350px 1fr; gap: 25px; }
        .card { background: var(--card); border: 1px solid var(--border); border-radius: 12px; overflow: hidden; }
        .card-header { background: #1e293b; padding: 15px; font-weight: bold; border-bottom: 1px solid var(--border); }
        .card-body { padding: 20px; }
        .input-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; color: #94a3b8; font-size: 13px; }
        input, select { width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #334155; background: #020617; color: #fff; outline: none; }
        input:focus { border-color: var(--blue); }
        .btn { padding: 10px 15px; border-radius: 8px; border: none; font-weight: bold; cursor: pointer; transition: 0.3s; width: 100%; }
        .btn-blue { background: var(--blue); color: #fff; }
        .btn-red { background: #dc2626; color: #fff; width: auto; font-size: 12px; }
        .notice { padding: 12px; border-radius: 8px; margin-bottom: 20px; text-align: center; font-size: 14px; }
        .success { background: #14532d; color: #dcfce7; }
        .error { background: #7f1d1d; color: #fee2e2; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid var(--border); font-size: 14px; }
        th { color: #94a3b8; }
        .status-badge { background: #14532d; color: #dcfce7; padding: 3px 10px; border-radius: 20px; font-size: 11px; }
        @media (max-width: 1024px) { .main { margin-left: 0; } .grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

<div class="main">
    <h2 style="margin-bottom: 25px;">💎 Premium User Management</h2>

    <?php if ($message): ?> <div class="notice success"><?= $message ?></div> <?php endif; ?>
    <?php if ($error): ?> <div class="notice error"><?= $error ?></div> <?php endif; ?>

    <div class="grid">
        <div class="card">
            <div class="card-header">➕ Create User</div>
            <div class="card-body">
                <form method="post">
                    <input type="hidden" name="action" value="create">
                    <div class="input-group">
                        <label>Username</label>
                        <input type="text" name="username" placeholder="e.g. rabbi_vpn" required>
                    </div>
                    <div class="input-group">
                        <label>Password</label>
                        <input type="text" name="password" placeholder="e.g. 123456" required>
                    </div>
                    <div class="input-group" style="display: flex; gap: 10px;">
                        <div style="flex: 1;">
                            <label>Days</label>
                            <input type="number" name="days" value="30" min="1">
                        </div>
                        <div style="flex: 1;">
                            <label>Limit</label>
                            <input type="number" name="limit" value="1" min="1">
                        </div>
                    </div>
                    <div class="input-group">
                        <label>Assign Server</label>
                        <select name="server">
                            <option value="Auto">Auto Select</option>
                            <?php foreach ($servers as $srv): ?>
                                <option value="<?= htmlspecialchars($srv['name']) ?>"><?= htmlspecialchars($srv['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-blue">Create Account</button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">👥 User List (<?= count($premiumUsers) ?>)</div>
            <div class="card-body" style="padding: 0;">
                <div style="overflow-x: auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>User Info</th>
                                <th>Server</th>
                                <th>Expiry Date</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($premiumUsers as $user): ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($user['username']) ?></strong><br>
                                        <small style="color: #94a3b8;">Pass: <?= htmlspecialchars($user['password']) ?> | Lim: <?= $user['limit'] ?></small>
                                    </td>
                                    <td><small><?= htmlspecialchars($user['server']) ?></small></td>
                                    <td><small><?= $user['expiry_date'] ?></small></td>
                                    <td><span class="status-badge"><?= $user['status'] ?></span></td>
                                    <td>
                                        <form method="post" onsubmit="return confirm('ডিলিট করতে চান?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= $user['id'] ?>">
                                            <button type="submit" class="btn btn-red">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($premiumUsers)): ?>
                                <tr><td colspan="5" style="text-align:center; padding:30px; color:#64748b;">No users found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>
