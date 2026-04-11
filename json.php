<?php
session_start();

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

include "sidebar.php";

$file = __DIR__ . "/json_configs.json";

if (!file_exists($file)) {
    file_put_contents($file, json_encode([], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

$configs = json_decode(file_get_contents($file), true);
if (!is_array($configs)) {
    $configs = [];
}

$message = "";
$error = "";

function saveConfigs($file, $configs) {
    file_put_contents($file, json_encode(array_values($configs), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $name = trim($_POST['name'] ?? '');
        $domain = trim($_POST['domain'] ?? '');
        $server_ip = trim($_POST['server_ip'] ?? '');
        $protocol = trim($_POST['protocol'] ?? '');
        $port = trim($_POST['port'] ?? '');
        $status = trim($_POST['status'] ?? 'Active');

        if ($name === '' || $domain === '' || $server_ip === '' || $protocol === '' || $port === '') {
            $error = "All fields are required";
        } else {
            $configs[] = [
                "id" => (string)(time() . rand(100, 999)),
                "name" => $name,
                "domain" => $domain,
                "server_ip" => $server_ip,
                "protocol" => $protocol,
                "port" => $port,
                "status" => $status,
                "created_at" => date("Y-m-d H:i:s")
            ];

            saveConfigs($file, $configs);
            $message = "JSON config created successfully";
        }
    }

    if ($action === 'delete') {
        $id = $_POST['id'] ?? '';
        $newConfigs = [];

        foreach ($configs as $cfg) {
            if ((string)($cfg['id'] ?? '') !== (string)$id) {
                $newConfigs[] = $cfg;
            }
        }

        $configs = $newConfigs;
        saveConfigs($file, $configs);
        $message = "JSON config deleted successfully";
    }

    $configs = json_decode(file_get_contents($file), true);
    if (!is_array($configs)) {
        $configs = [];
    }
}

$search = trim($_GET['search'] ?? '');
$filter = trim($_GET['filter'] ?? 'all');
$perPage = (int)($_GET['per_page'] ?? 10);

if (!in_array($perPage, [5, 10, 20, 50], true)) {
    $perPage = 10;
}

$filteredConfigs = [];
foreach ($configs as $cfg) {
    $matchSearch = true;
    $matchFilter = true;

    if ($search !== '') {
        $haystack = ($cfg['name'] ?? '') . ' ' . ($cfg['domain'] ?? '') . ' ' . ($cfg['server_ip'] ?? '') . ' ' . ($cfg['protocol'] ?? '');
        $matchSearch = stripos($haystack, $search) !== false;
    }

    if ($filter === 'active') {
        $matchFilter = (($cfg['status'] ?? '') === 'Active');
    } elseif ($filter === 'inactive') {
        $matchFilter = (($cfg['status'] ?? '') === 'Inactive');
    }

    if ($matchSearch && $matchFilter) {
        $filteredConfigs[] = $cfg;
    }
}

$filteredConfigs = array_reverse($filteredConfigs);

$totalConfigs = count($configs);
$activeConfigs = 0;
$inactiveConfigs = 0;

foreach ($configs as $cfg) {
    if (($cfg['status'] ?? '') === 'Active') {
        $activeConfigs++;
    } else {
        $inactiveConfigs++;
    }
}

$totalPages = max(1, (int)ceil(count($filteredConfigs) / $perPage));
$page = (int)($_GET['page'] ?? 1);
if ($page < 1) $page = 1;
if ($page > $totalPages) $page = $totalPages;

$offset = ($page - 1) * $perPage;
$showConfigs = array_slice($filteredConfigs, $offset, $perPage);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>JSON Manager</title>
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
.btn-gray{background:#475569;}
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
.active{background:#14532d;color:#dcfce7;}
.inactive{background:#7f1d1d;color:#fee2e2;}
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
.modal{
    display:none;
    position:fixed;
    inset:0;
    background:rgba(0,0,0,.7);
    z-index:999;
    overflow:auto;
    padding:20px;
}
.modal-content{
    max-width:700px;
    margin:30px auto;
    background:#0f172a;
    border:1px solid #1e293b;
    border-radius:14px;
    overflow:hidden;
}
.modal-header{
    background:#1e293b;
    padding:14px 18px;
    font-size:18px;
    font-weight:bold;
    display:flex;
    justify-content:space-between;
    align-items:center;
}
.modal-close{
    cursor:pointer;
    font-size:26px;
    line-height:1;
}
.modal-body{
    padding:18px;
}
pre{
    white-space:pre-wrap;
    word-break:break-word;
    background:#020617;
    border:1px solid #1e293b;
    padding:14px;
    border-radius:10px;
    color:#e2e8f0;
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
        <div class="page-title">JSON Manager</div>
    </div>

    <?php if ($message): ?>
        <div class="notice success"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="notice error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="stats">
        <div class="stat">
            <h3>Total JSON Configs</h3>
            <div class="num"><?php echo $totalConfigs; ?></div>
        </div>
        <div class="stat">
            <h3>Active</h3>
            <div class="num"><?php echo $activeConfigs; ?></div>
        </div>
        <div class="stat">
            <h3>Inactive</h3>
            <div class="num"><?php echo $inactiveConfigs; ?></div>
        </div>
    </div>

    <div class="grid">
        <div class="card">
            <div class="card-header">Create JSON Config</div>
            <div class="card-body">
                <form method="post">
                    <input type="hidden" name="action" value="create">

                    <div class="input-group">
                        <label>Name</label>
                        <input type="text" name="name" placeholder="Config name" required>
                    </div>

                    <div class="input-group">
                        <label>Domain</label>
                        <input type="text" name="domain" placeholder="vpn.example.com" required>
                    </div>

                    <div class="input-group">
                        <label>Server IP</label>
                        <input type="text" name="server_ip" placeholder="1.2.3.4" required>
                    </div>

                    <div class="input-group">
                        <label>Protocol</label>
                        <select name="protocol">
                            <option value="OPENVPN WS">OPENVPN WS</option>
                            <option value="OPENVPN HTTP">OPENVPN HTTP</option>
                            <option value="OPENVPN3 WS">OPENVPN3 WS</option>
                            <option value="OPENVPN3 HTTP">OPENVPN3 HTTP</option>
                            <option value="OPENCONNECT WS">OPENCONNECT WS</option>
                            <option value="OPENCONNECT HTTP">OPENCONNECT HTTP</option>
                            <option value="SSH WS">SSH WS</option>
                            <option value="SSH HTTP">SSH HTTP</option>
                            <option value="HYSTERIA">HYSTERIA</option>
                            <option value="RENZCORE">RENZCORE</option>
                            <option value="XRAY WS">XRAY WS</option>
                            <option value="XRAY XHTTP">XRAY XHTTP</option>
                            <option value="XRAY WSXHTTP">XRAY WSXHTTP</option>
                            <option value="XRAY GRPC">XRAY GRPC</option>
                        </select>
                    </div>

                    <div class="input-group">
                        <label>Port</label>
                        <input type="text" name="port" placeholder="443" required>
                    </div>

                    <div class="input-group">
                        <label>Status</label>
                        <select name="status">
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-blue">Create Config</button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">JSON Config List</div>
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
                            <option value="active" <?php echo $filter === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo $filter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>

                        <input type="text" name="search" placeholder="Search configs" value="<?php echo htmlspecialchars($search); ?>">

                        <button type="submit" class="btn btn-blue">Search</button>
                    </form>
                </div>

                <?php if (count($showConfigs) > 0): ?>
                    <div class="table-wrap">
                        <table>
                            <tr>
                                <th>Name</th>
                                <th>Domain</th>
                                <th>Server IP</th>
                                <th>Protocol</th>
                                <th>Port</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>

                            <?php foreach ($showConfigs as $cfg): ?>
                                <?php
                                $statusClass = (($cfg['status'] ?? '') === 'Active') ? 'active' : 'inactive';
                                $rawJson = json_encode([
                                    "name" => $cfg['name'] ?? '',
                                    "domain" => $cfg['domain'] ?? '',
                                    "server_ip" => $cfg['server_ip'] ?? '',
                                    "protocol" => $cfg['protocol'] ?? '',
                                    "port" => $cfg['port'] ?? '',
                                    "status" => $cfg['status'] ?? '',
                                    "created_at" => $cfg['created_at'] ?? ''
                                ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($cfg['name'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($cfg['domain'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($cfg['server_ip'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($cfg['protocol'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($cfg['port'] ?? ''); ?></td>
                                    <td><span class="badge <?php echo $statusClass; ?>"><?php echo htmlspecialchars($cfg['status'] ?? 'Active'); ?></span></td>
                                    <td>
                                        <button type="button" class="btn btn-gray" onclick="openJsonModal(<?php echo htmlspecialchars(json_encode($rawJson), ENT_QUOTES, 'UTF-8'); ?>)">View JSON</button>
                                        <form method="post" class="inline-form" onsubmit="return confirm('Delete this config?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo htmlspecialchars((string)($cfg['id'] ?? '')); ?>">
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
                    <div class="empty">No JSON configs found</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="modal" id="jsonModal">
    <div class="modal-content">
        <div class="modal-header">
            <span>Raw JSON Preview</span>
            <span class="modal-close" onclick="closeModal('jsonModal')">&times;</span>
        </div>
        <div class="modal-body">
            <pre id="jsonPreview"></pre>
        </div>
    </div>
</div>

<script>
function openJsonModal(jsonText) {
    document.getElementById('jsonPreview').textContent = JSON.parse(jsonText);
    document.getElementById('jsonModal').style.display = 'block';
}

function closeModal(id) {
    document.getElementById(id).style.display = 'none';
}

window.onclick = function(event) {
    const modal = document.getElementById('jsonModal');
    if (event.target === modal) {
        modal.style.display = 'none';
    }
}
</script>

</body>
</html>
