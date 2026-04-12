<?php
session_start();

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

include "sidebar.php";

$file = __DIR__ . "/dns_records.json";

if (!file_exists($file)) {
    file_put_contents($file, json_encode([], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

$records = json_decode(file_get_contents($file), true);
if (!is_array($records)) {
    $records = [];
}

$message = "";
$error = "";

function saveRecords($file, $records) {
    file_put_contents($file, json_encode(array_values($records), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $domain  = trim($_POST['domain'] ?? '');
        $type    = trim($_POST['type'] ?? 'A');
        $name    = trim($_POST['name'] ?? '@');
        $content = trim($_POST['content'] ?? '');
        $ttl     = trim($_POST['ttl'] ?? 'Auto');
        $status  = trim($_POST['status'] ?? 'Active');

        if ($domain === '' || $type === '' || $name === '' || $content === '') {
            $error = "All fields are required";
        } else {
            $records[] = [
                "id" => (string)(time() . rand(100, 999)),
                "domain" => $domain,
                "type" => $type,
                "name" => $name,
                "content" => $content,
                "ttl" => $ttl,
                "status" => $status,
                "created_at" => date("Y-m-d H:i:s")
            ];

            saveRecords($file, $records);
            $message = "DNS record created successfully";
        }
    }

    if ($action === 'delete') {
        $id = $_POST['id'] ?? '';
        $newRecords = [];

        foreach ($records as $rec) {
            if ((string)($rec['id'] ?? '') !== (string)$id) {
                $newRecords[] = $rec;
            }
        }

        $records = $newRecords;
        saveRecords($file, $records);
        $message = "DNS record deleted successfully";
    }

    $records = json_decode(file_get_contents($file), true);
    if (!is_array($records)) {
        $records = [];
    }
}

$search = trim($_GET['search'] ?? '');
$filter = trim($_GET['filter'] ?? 'all');
$perPage = (int)($_GET['per_page'] ?? 10);

if (!in_array($perPage, [5, 10, 20, 50], true)) {
    $perPage = 10;
}

$filteredRecords = [];
foreach ($records as $rec) {
    $matchSearch = true;
    $matchFilter = true;

    if ($search !== '') {
        $haystack = ($rec['domain'] ?? '') . ' ' . ($rec['name'] ?? '') . ' ' . ($rec['content'] ?? '') . ' ' . ($rec['type'] ?? '');
        $matchSearch = stripos($haystack, $search) !== false;
    }

    if ($filter === 'active') {
        $matchFilter = (($rec['status'] ?? '') === 'Active');
    } elseif ($filter === 'inactive') {
        $matchFilter = (($rec['status'] ?? '') === 'Inactive');
    }

    if ($matchSearch && $matchFilter) {
        $filteredRecords[] = $rec;
    }
}

$filteredRecords = array_reverse($filteredRecords);

$totalRecords = count($records);
$activeRecords = 0;
$inactiveRecords = 0;
$aCount = 0;
$cnameCount = 0;

foreach ($records as $rec) {
    if (($rec['status'] ?? '') === 'Active') {
        $activeRecords++;
    } else {
        $inactiveRecords++;
    }

    if (($rec['type'] ?? '') === 'A') {
        $aCount++;
    }
    if (($rec['type'] ?? '') === 'CNAME') {
        $cnameCount++;
    }
}

$totalPages = max(1, (int)ceil(count($filteredRecords) / $perPage));
$page = (int)($_GET['page'] ?? 1);
if ($page < 1) $page = 1;
if ($page > $totalPages) $page = $totalPages;

$offset = ($page - 1) * $perPage;
$showRecords = array_slice($filteredRecords, $offset, $perPage);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>DNS Manager</title>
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
        <div class="page-title">DNS Manager</div>
    </div>

    <?php if ($message): ?>
        <div class="notice success"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="notice error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="stats">
        <div class="stat">
            <h3>Total Records</h3>
            <div class="num"><?php echo $totalRecords; ?></div>
        </div>
        <div class="stat">
            <h3>Active</h3>
            <div class="num"><?php echo $activeRecords; ?></div>
        </div>
        <div class="stat">
            <h3>A Records</h3>
            <div class="num"><?php echo $aCount; ?></div>
        </div>
        <div class="stat">
            <h3>CNAME Records</h3>
            <div class="num"><?php echo $cnameCount; ?></div>
        </div>
    </div>

    <div class="grid">
        <div class="card">
            <div class="card-header">Create DNS Record</div>
            <div class="card-body">
                <form method="post">
                    <input type="hidden" name="action" value="create">

                    <div class="input-group">
                        <label>Domain</label>
                        <input type="text" name="domain" placeholder="example.com" required>
                    </div>

                    <div class="input-group">
                        <label>Type</label>
                        <select name="type">
                            <option value="A">A</option>
                            <option value="CNAME">CNAME</option>
                            <option value="TXT">TXT</option>
                            <option value="MX">MX</option>
                            <option value="NS">NS</option>
                        </select>
                    </div>

                    <div class="input-group">
                        <label>Name</label>
                        <input type="text" name="name" value="@" required>
                    </div>

                    <div class="input-group">
                        <label>Content / Value</label>
                        <input type="text" name="content" placeholder="1.2.3.4 or target.example.com" required>
                    </div>

                    <div class="input-group">
                        <label>TTL</label>
                        <select name="ttl">
                            <option value="Auto">Auto</option>
                            <option value="120">120</option>
                            <option value="300">300</option>
                            <option value="600">600</option>
                            <option value="3600">3600</option>
                        </select>
                    </div>

                    <div class="input-group">
                        <label>Status</label>
                        <select name="status">
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-blue">Create Record</button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">DNS Record List</div>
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

                        <input type="text" name="search" placeholder="Search records" value="<?php echo htmlspecialchars($search); ?>">

                        <button type="submit" class="btn btn-blue">Search</button>
                    </form>
                </div>

                <?php if (count($showRecords) > 0): ?>
                    <div class="table-wrap">
                        <table>
                            <tr>
                                <th>Domain</th>
                                <th>Type</th>
                                <th>Name</th>
                                <th>Content</th>
                                <th>TTL</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>

                            <?php foreach ($showRecords as $rec): ?>
                                <?php
                                $statusClass = (($rec['status'] ?? '') === 'Active') ? 'active' : 'inactive';
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($rec['domain'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($rec['type'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($rec['name'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($rec['content'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($rec['ttl'] ?? ''); ?></td>
                                    <td><span class="badge <?php echo $statusClass; ?>"><?php echo htmlspecialchars($rec['status'] ?? 'Active'); ?></span></td>
                                    <td>
                                        <form method="post" class="inline-form" onsubmit="return confirm('Delete this DNS record?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo htmlspecialchars((string)($rec['id'] ?? '')); ?>">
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
                    <div class="empty">No DNS records found</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

</body>
</html>
