<?php
session_start();

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

include "sidebar.php";

$file = __DIR__ . "/logs.json";

if (!file_exists($file)) {
    file_put_contents($file, json_encode([], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

$logs = json_decode(file_get_contents($file), true);
if (!is_array($logs)) {
    $logs = [];
}

$message = "";
$error = "";

function saveLogs($file, $logs) {
    file_put_contents($file, json_encode(array_values($logs), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $type = trim($_POST['type'] ?? 'System');
        $messageText = trim($_POST['message'] ?? '');
        $status = trim($_POST['status'] ?? 'Info');

        if ($messageText === '') {
            $error = "Log message is required";
        } else {
            $logs[] = [
                "id" => (string)(time() . rand(100, 999)),
                "type" => $type,
                "message" => $messageText,
                "status" => $status,
                "created_at" => date("Y-m-d H:i:s")
            ];

            saveLogs($file, $logs);
            $message = "Log added successfully";
        }
    }

    if ($action === 'delete') {
        $id = $_POST['id'] ?? '';
        $newLogs = [];

        foreach ($logs as $log) {
            if ((string)($log['id'] ?? '') !== (string)$id) {
                $newLogs[] = $log;
            }
        }

        $logs = $newLogs;
        saveLogs($file, $logs);
        $message = "Log deleted successfully";
    }

    if ($action === 'clear_all') {
        $logs = [];
        saveLogs($file, $logs);
        $message = "All logs cleared successfully";
    }

    $logs = json_decode(file_get_contents($file), true);
    if (!is_array($logs)) {
        $logs = [];
    }
}

$search = trim($_GET['search'] ?? '');
$filter = trim($_GET['filter'] ?? 'all');
$perPage = (int)($_GET['per_page'] ?? 10);

if (!in_array($perPage, [5, 10, 20, 50], true)) {
    $perPage = 10;
}

$filteredLogs = [];
foreach ($logs as $log) {
    $matchSearch = true;
    $matchFilter = true;

    if ($search !== '') {
        $haystack = ($log['type'] ?? '') . ' ' . ($log['message'] ?? '') . ' ' . ($log['status'] ?? '');
        $matchSearch = stripos($haystack, $search) !== false;
    }

    if ($filter === 'info') {
        $matchFilter = (($log['status'] ?? '') === 'Info');
    } elseif ($filter === 'success') {
        $matchFilter = (($log['status'] ?? '') === 'Success');
    } elseif ($filter === 'warning') {
        $matchFilter = (($log['status'] ?? '') === 'Warning');
    } elseif ($filter === 'error') {
        $matchFilter = (($log['status'] ?? '') === 'Error');
    }

    if ($matchSearch && $matchFilter) {
        $filteredLogs[] = $log;
    }
}

$filteredLogs = array_reverse($filteredLogs);

$totalLogs = count($logs);
$infoCount = 0;
$successCount = 0;
$warningCount = 0;
$errorCount = 0;

foreach ($logs as $log) {
    $status = $log['status'] ?? 'Info';
    if ($status === 'Info') $infoCount++;
    if ($status === 'Success') $successCount++;
    if ($status === 'Warning') $warningCount++;
    if ($status === 'Error') $errorCount++;
}

$totalPages = max(1, (int)ceil(count($filteredLogs) / $perPage));
$page = (int)($_GET['page'] ?? 1);
if ($page < 1) $page = 1;
if ($page > $totalPages) $page = $totalPages;

$offset = ($page - 1) * $perPage;
$showLogs = array_slice($filteredLogs, $offset, $perPage);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Logs</title>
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
    grid-template-columns:repeat(4,1fr);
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
input, select, textarea{
    width:100%;
    padding:12px;
    border:1px solid #334155;
    border-radius:8px;
    background:#020617;
    color:#fff;
    outline:none;
}
input:focus, select:focus, textarea:focus{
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
.btn-red{background:#dc2626;}
.notice{
    padding:12px 14px;
    border-radius:8px;
    margin-bottom:14px;
    font-size:14px;
}
.success{background:#14532d;color:#dcfce7;}
.error{background:#7f1d1d;color:#fee2e2;}
.filters{
    display:flex;
    gap:10px;
    flex-wrap:wrap;
    margin-bottom:16px;
}
.filters form{
    display:flex;
    gap:10px;
    flex-wrap:wrap;
    width:100%;
}
.filters input, .filters select{
    width:auto;
    min-width:140px;
}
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
    vertical-align:top;
}
th{color:#cbd5e1;}
.badge{
    display:inline-block;
    padding:4px 10px;
    border-radius:999px;
    font-size:12px;
    font-weight:bold;
}
.info{background:#1d4ed8;color:#dbeafe;}
.success-badge{background:#14532d;color:#dcfce7;}
.warning{background:#78350f;color:#fef3c7;}
.error-badge{background:#7f1d1d;color:#fee2e2;}
.pagination{
    display:flex;
    gap:8px;
    flex-wrap:wrap;
    margin-top:16px;
}
.pagination a, .pagination span{
    padding:8px 12px;
    background:#1e293b;
    border-radius:8px;
    color:#fff;
    text-decoration:none;
    font-size:13px;
}
.pagination .current{
    background:#2563eb;
}
.empty{
    color:#94a3b8;
    font-size:14px;
}
.inline-form{
    display:inline-block;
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
        <div class="page-title">Logs</div>
    </div>

    <?php if ($message): ?>
        <div class="notice success"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="notice error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="stats">
        <div class="stat">
            <h3>Total Logs</h3>
            <div class="num"><?php echo $totalLogs; ?></div>
        </div>
        <div class="stat">
            <h3>Info</h3>
            <div class="num"><?php echo $infoCount; ?></div>
        </div>
        <div class="stat">
            <h3>Success</h3>
            <div class="num"><?php echo $successCount; ?></div>
        </div>
        <div class="stat">
            <h3>Warnings / Errors</h3>
            <div class="num"><?php echo $warningCount + $errorCount; ?></div>
        </div>
    </div>

    <div class="grid">
        <div class="card">
            <div class="card-header">Add Log</div>
            <div class="card-body">
                <form method="post">
                    <input type="hidden" name="action" value="add">

                    <div class="input-group">
                        <label>Type</label>
                        <select name="type">
                            <option value="System">System</option>
                            <option value="User">User</option>
                            <option value="Server">Server</option>
                            <option value="Billing">Billing</option>
                            <option value="Security">Security</option>
                        </select>
                    </div>

                    <div class="input-group">
                        <label>Status</label>
                        <select name="status">
                            <option value="Info">Info</option>
                            <option value="Success">Success</option>
                            <option value="Warning">Warning</option>
                            <option value="Error">Error</option>
                        </select>
                    </div>

                    <div class="input-group">
                        <label>Message</label>
                        <textarea name="message" rows="6" placeholder="Write log message..." required></textarea>
                    </div>

                    <button type="submit" class="btn btn-blue">Add Log</button>
                </form>

                <form method="post" style="margin-top:16px;" onsubmit="return confirm('Clear all logs?');">
                    <input type="hidden" name="action" value="clear_all">
                    <button type="submit" class="btn btn-red">Clear All Logs</button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Log List</div>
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
                            <option value="info" <?php echo $filter === 'info' ? 'selected' : ''; ?>>Info</option>
                            <option value="success" <?php echo $filter === 'success' ? 'selected' : ''; ?>>Success</option>
                            <option value="warning" <?php echo $filter === 'warning' ? 'selected' : ''; ?>>Warning</option>
                            <option value="error" <?php echo $filter === 'error' ? 'selected' : ''; ?>>Error</option>
                        </select>

                        <input type="text" name="search" placeholder="Search logs" value="<?php echo htmlspecialchars($search); ?>">

                        <button type="submit" class="btn btn-blue">Search</button>
                    </form>
                </div>

                <?php if (count($showLogs) > 0): ?>
                    <div class="table-wrap">
                        <table>
                            <tr>
                                <th>Type</th>
                                <th>Message</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Action</th>
                            </tr>

                            <?php foreach ($showLogs as $log): ?>
                                <?php
                                $status = $log['status'] ?? 'Info';
                                $class = 'info';
                                if ($status === 'Success') $class = 'success-badge';
                                if ($status === 'Warning') $class = 'warning';
                                if ($status === 'Error') $class = 'error-badge';
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($log['type'] ?? ''); ?></td>
                                    <td><?php echo nl2br(htmlspecialchars($log['message'] ?? '')); ?></td>
                                    <td><span class="badge <?php echo $class; ?>"><?php echo htmlspecialchars($status); ?></span></td>
                                    <td><?php echo htmlspecialchars($log['created_at'] ?? ''); ?></td>
                                    <td>
                                        <form method="post" class="inline-form" onsubmit="return confirm('Delete this log?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo htmlspecialchars((string)($log['id'] ?? '')); ?>">
                                            <button type="submit" class="btn btn-red">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </table>
                    </div>

                    <div class="pagination">
                        <?php
                        $baseParams = $_GET;
                        for ($i = 1; $i <= $totalPages; $i++):
                            $baseParams['page'] = $i;
                            $query = http_build_query($baseParams);
                        ?>
                            <?php if ($i === $page): ?>
                                <span class="current"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a href="?<?php echo htmlspecialchars($query); ?>"><?php echo $i; ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>
                    </div>
                <?php else: ?>
                    <div class="empty">No logs found</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

</body>
</html>
