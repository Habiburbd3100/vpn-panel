<?php
session_start();

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

include "sidebar.php";

$usersFile = __DIR__ . '/users.json';
$serversFile = __DIR__ . '/servers.json';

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

    // ১. রিসেলার তৈরি করার লজিক
    if ($action === 'create') {
        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $credits  = (int)($_POST['credits'] ?? 0);
        $server   = trim($_POST['server'] ?? 'Default');

        if ($username === '' || $password === '') {
            $error = 'ইউজারনেম এবং পাসওয়ার্ড প্রদান করা বাধ্যতামূলক!';
        } else {
            // ডুপ্লিকেট ইউজার চেক
            $exists = false;
            foreach ($users as $u) {
                if (isset($u['username']) && strtolower($u['username']) === strtolower($username)) {
                    $exists = true;
                    break;
                }
            }

            if ($exists) {
                $error = 'এই ইউজারনেমটি ইতিমধ্যে বিদ্যমান!';
            } else {
                $users[] = [
                    'id' => time() . rand(100, 999),
                    'type' => 'reseller',
                    'username' => $username,
                    'password' => $password,
                    'credits' => $credits,
                    'server' => $server,
                    'created_at' => date('Y-m-d H:i:s'),
                    'status' => 'Active'
                ];

                file_put_contents($usersFile, json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
                $message = 'রিসেলার সফলভাবে তৈরি করা হয়েছে!';
            }
        }
    }

    // ২. রিসেলার ডিলিট করার লজিক
    if ($action === 'delete') {
        $id = $_POST['id'] ?? '';
        $users = array_filter($users, function($u) use ($id) {
            return (string)($u['id'] ?? '') !== (string)$id;
        });
        file_put_contents($usersFile, json_encode(array_values($users), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $message = 'রিসেলার ডিলিট করা হয়েছে!';
        // ডেটা রিফ্রেশ
        $users = json_decode(file_get_contents($usersFile), true) ?? [];
    }
}

// শুধুমাত্র রিসেলারদের আলাদা করা
$resellers = array_filter($users, fn($u) => ($u['type'] ?? '') === 'reseller');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resellers - RabbiDev Panel</title>
    <style>
        :root { --bg: #020617; --card: #0f172a; --border: #1e293b; --blue: #2563eb; --red: #dc2626; }
        body { background: var(--bg); color: #fff; font-family: 'Segoe UI', sans-serif; margin: 0; }
        .main { margin-left: 260px; padding: 30px; }
        .grid { display: grid; grid-template-columns: 360px 1fr; gap: 25px; }
        .card { background: var(--card); border: 1px solid var(--border); border-radius: 12px; overflow: hidden; }
        .card-header { background: #1e293b; padding: 15px; font-weight: bold; border-bottom: 1px solid var(--border); font-size: 16px; }
        .card-body { padding: 20px; }
        .input-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 6px; color: #94a3b8; font-size: 13px; }
        input, select { width: 100%; padding: 12px; border: 1px solid #334155; border-radius: 8px; background: #020617; color: #fff; outline: none; box-sizing: border-box; }
        input:focus { border-color: var(--blue); }
        .btn { padding: 12px; border-radius: 8px; border: none; font-weight: bold; cursor: pointer; width: 100%; transition: 0.3s; }
        .btn-blue { background: var(--blue); color: #fff; }
        .btn-red { background: var(--red); color: #fff; width: auto; padding: 6px 12px; font-size: 12px; }
        .notice { padding: 12px; border-radius: 8px; margin-bottom: 20px; text-align: center; font-size: 14px; }
        .success { background: #14532d; color: #dcfce7; }
        .error { background: #7f1d1d; color: #fee2e2; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid var(--border); font-size: 14px; }
        th { color: #94a3b8; font-weight: 500; }
        .status-active { background: #14532d; color: #dcfce7; padding: 3px 10px; border-radius: 20px; font-size: 11px; }
        .credit-badge { background: #1e3a8a; color: #dbeafe; padding: 2px 8px; border-radius: 5px; font-weight: bold; }
        @media (max-width: 1024px) { .main { margin-left: 0; padding: 20px; } .grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

<div class="main">
    <h2 style="margin-bottom: 25px;">🤝 Reseller Management</h2>

    <?php if ($message): ?> <div class="notice success"><?= $message ?></div> <?php endif; ?>
    <?php if ($error): ?> <div class="notice error"><?= $error ?></div> <?php endif; ?>

    <div class="grid">
        <div class="card">
            <div class="card-header">➕ Create New Reseller</div>
            <div class="card-body">
                <form method="post">
                    <input type="hidden" name="action" value="create">
                    <div class="input-group">
                        <label>Reseller Username</label>
                        <input type="text" name="username" placeholder="e.g. rabbi_reseller" required>
                    </div>
                    <div class="input-group">
                        <label>Login Password</label>
                        <input type="text" name="password" placeholder="e.g. pass123" required>
                    </div>
                    <div class="input-group">
                        <label>Initial Credits</label>
                        <input type="number" name="credits" value="100" min="0">
                    </div>
                    <div class="input-group">
                        <label>Default Server</label>
                        <select name="server">
                            <option value="All Servers">All Servers</option>
                            <?php foreach ($servers as $srv): ?>
                                <option value="<?= htmlspecialchars($srv['name']) ?>"><?= htmlspecialchars($srv['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-blue">Create Reseller Account</button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">📋 Registered Resellers (<?= count($resellers) ?>)</div>
            <div class="card-body" style="padding: 0;">
                <div style="overflow-x: auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>Reseller Info</th>
                                <th>Credits</th>
                                <th>Server</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($resellers as $user): ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($user['username']) ?></strong><br>
                                        <small style="color: #94a3b8;">Pass: <?= htmlspecialchars($user['password']) ?></small>
                                    </td>
                                    <td><span class="credit-badge"><?= $user['credits'] ?></span></td>
                                    <td><small><?= htmlspecialchars($user['server']) ?></small></td>
                                    <td><span class="status-active"><?= $user['status'] ?></span></td>
                                    <td>
                                        <form method="post" onsubmit="return confirm('আপনি কি নিশ্চিত যে এই রিসেলারটি ডিলিট করতে চান?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= $user['id'] ?>">
                                            <button type="submit" class="btn btn-red">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($resellers)): ?>
                                <tr><td colspan="5" style="text-align:center; padding:30px; color:#64748b;">কোনো রিসেলার পাওয়া যায়নি।</td></tr>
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
