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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $credits  = (int)($_POST['credits'] ?? 0);
        $status   = trim($_POST['status'] ?? 'Active');

        if ($username === '' || $password === '') {
            $error = "Username and password are required";
        } else {
            $exists = false;
            foreach ($users as $u) {
                if (($u['username'] ?? '') === $username) {
                    $exists = true;
                    break;
                }
            }

            if ($exists) {
                $error = "Username already exists";
            } else {
                $users[] = [
                    "id" => (string)(time() . rand(100, 999)),
                    "type" => "reseller",
                    "username" => $username,
                    "password" => $password,
                    "credits" => $credits,
                    "status" => $status,
                    "created_at" => date("Y-m-d H:i:s"),
                    "sold_accounts" => 0,
                    "notes" => ""
                ];

                saveUsers($file, $users);
                $message = "Reseller created successfully";
            }
        }
    }

    if ($action === 'delete') {
        $id = $_POST['id'] ?? '';
        $newUsers = [];

        foreach ($users as $u) {
            if ((string)($u['id'] ?? '') !== (string)$id) {
                $newUsers[] = $u;
            }
        }

        $users = $newUsers;
        saveUsers($file, $users);
        $message = "Reseller deleted successfully";
    }

    if ($action === 'update') {
        $id = $_POST['id'] ?? '';
        $password = trim($_POST['password'] ?? '');
        $credits  = (int)($_POST['credits'] ?? 0);
        $status   = trim($_POST['status'] ?? 'Active');
        $notes    = trim($_POST['notes'] ?? '');

        foreach ($users as $k => $u) {
            if ((string)($u['id'] ?? '') === (string)$id) {
                if ($password !== '') {
                    $users[$k]['password'] = $password;
                }
                $users[$k]['credits'] = $credits;
                $users[$k]['status'] = $status;
                $users[$k]['notes'] = $notes;
                break;
            }
        }

        saveUsers($file, $users);
        $message = "Reseller updated successfully";
    }

    if ($action === 'add_credit') {
        $id = $_POST['id'] ?? '';
        $amount = (int)($_POST['amount'] ?? 0);

        if ($amount <= 0) {
            $error = "Credit amount must be greater than 0";
        } else {
            foreach ($users as $k => $u) {
                if ((string)($u['id'] ?? '') === (string)$id) {
                    $users[$k]['credits'] = (int)($users[$k]['credits'] ?? 0) + $amount;
                    break;
                }
            }

            saveUsers($file, $users);
            $message = "Credits added successfully";
        }
    }

    $users = json_decode(file_get_contents($file), true);
    if (!is_array($users)) {
        $users = [];
    }
}

$resellers = [];
foreach ($users as $u) {
    if (($u['type'] ?? '') === 'reseller') {
        $resellers[] = $u;
    }
}

$search = trim($_GET['search'] ?? '');
$filter = trim($_GET['filter'] ?? 'all');
$perPage = (int)($_GET['per_page'] ?? 10);
if (!in_array($perPage, [5, 10, 20, 50], true)) {
    $perPage = 10;
}

$filteredResellers = [];
foreach ($resellers as $u) {
    $matchSearch = true;
    $matchFilter = true;

    if ($search !== '') {
        $matchSearch = stripos($u['username'] ?? '', $search) !== false;
    }

    if ($filter === 'active') {
        $matchFilter = (($u['status'] ?? '') === 'Active');
    } elseif ($filter === 'inactive') {
        $matchFilter = (($u['status'] ?? '') === 'Inactive');
    }

    if ($matchSearch && $matchFilter) {
        $filteredResellers[] = $u;
    }
}

$totalResellers = count($resellers);
$activeResellers = 0;
$inactiveResellers = 0;
$totalCredits = 0;

foreach ($resellers as $u) {
    if (($u['status'] ?? '') === 'Active') {
        $activeResellers++;
    } else {
        $inactiveResellers++;
    }

    $totalCredits += (int)($u['credits'] ?? 0);
}

$totalPages = max(1, (int)ceil(count($filteredResellers) / $perPage));
$page = (int)($_GET['page'] ?? 1);
if ($page < 1) $page = 1;
if ($page > $totalPages) $page = $totalPages;

$offset = ($page - 1) * $perPage;
$showResellers = array_slice($filteredResellers, $offset, $perPage);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Resellers</title>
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
.balance-box{
    background:#0f172a;
    border:1px solid #1e293b;
    padding:12px 16px;
    border-radius:10px;
    color:#93c5fd;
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
    grid-template-columns:340px 1fr;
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
.btn-green{background:#16a34a;}
.btn-yellow{background:#f59e0b;}
.btn-red{background:#dc2626;}
.btn-gray{background:#475569;}
.btn-purple{background:#7c3aed;}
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
.actions{
    display:flex;
    flex-wrap:wrap;
    gap:6px;
}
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
    max-width:650px;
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
.modal-actions{
    display:flex;
    gap:10px;
    flex-wrap:wrap;
    margin-top:14px;
}
.empty{
    color:#94a3b8;
    font-size:14px;
}
@media (max-width: 1100px){
    .stats{grid-template-columns:repeat(2,1fr);}
    .grid{grid-template-columns:1fr;}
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
        <div class="page-title">Resellers</div>
        <div class="balance-box">Total Credits: <?php echo $totalCredits; ?></div>
    </div>

    <?php if ($message): ?>
        <div class="notice success"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="notice error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="stats">
        <div class="stat">
            <h3>Total Resellers</h3>
            <div class="num"><?php echo $totalResellers; ?></div>
        </div>
        <div class="stat">
            <h3>Active Resellers</h3>
            <div class="num"><?php echo $activeResellers; ?></div>
        </div>
        <div class="stat">
            <h3>Inactive Resellers</h3>
            <div class="num"><?php echo $inactiveResellers; ?></div>
        </div>
        <div class="stat">
            <h3>Total Credits</h3>
            <div class="num"><?php echo $totalCredits; ?></div>
        </div>
    </div>

    <div class="grid">
        <div class="card">
            <div class="card-header">Create Reseller</div>
            <div class="card-body">
                <form method="post">
                    <input type="hidden" name="action" value="create">

                    <div class="input-group">
                        <label>Username</label>
                        <input type="text" name="username" placeholder="Enter username" required>
                    </div>

                    <div class="input-group">
                        <label>Password</label>
                        <input type="text" name="password" placeholder="Enter password" required>
                    </div>

                    <div class="input-group">
                        <label>Credits</label>
                        <input type="number" name="credits" value="100" min="0" required>
                    </div>

                    <div class="input-group">
                        <label>Status</label>
                        <select name="status">
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-blue">Create Reseller</button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Reseller List</div>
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

                        <input type="text" name="search" placeholder="Search username" value="<?php echo htmlspecialchars($search); ?>">

                        <button type="submit" class="btn btn-blue">Search</button>
                    </form>
                </div>

                <?php if (count($showResellers) > 0): ?>
                    <div class="table-wrap">
                        <table>
                            <tr>
                                <th>Username</th>
                                <th>Password</th>
                                <th>Credits</th>
                                <th>Sold Accounts</th>
                                <th>Created</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>

                            <?php foreach ($showResellers as $user): ?>
                                <?php
                                $statusClass = (($user['status'] ?? '') === 'Active') ? 'active' : 'inactive';
                                $userJson = htmlspecialchars(json_encode($user), ENT_QUOTES, 'UTF-8');
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($user['username'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($user['password'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars((string)($user['credits'] ?? 0)); ?></td>
                                    <td><?php echo htmlspecialchars((string)($user['sold_accounts'] ?? 0)); ?></td>
                                    <td><?php echo htmlspecialchars($user['created_at'] ?? ''); ?></td>
                                    <td><span class="badge <?php echo $statusClass; ?>"><?php echo htmlspecialchars($user['status'] ?? 'Active'); ?></span></td>
                                    <td>
                                        <div class="actions">
                                            <button type="button" class="btn btn-green" onclick="openCreditModal(<?php echo $userJson; ?>)">Add Credit</button>
                                            <button type="button" class="btn btn-purple" onclick="openEditModal(<?php echo $userJson; ?>)">Edit</button>
                                            <form method="post" onsubmit="return confirm('Delete this reseller?');" style="display:inline;">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?php echo htmlspecialchars((string)$user['id']); ?>">
                                                <button type="submit" class="btn btn-red">Delete</button>
                                            </form>
                                        </div>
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
                    <div class="empty">No resellers found</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="modal" id="editModal">
    <div class="modal-content">
        <div class="modal-header">
            <span>Modify Reseller</span>
            <span class="modal-close" onclick="closeModal('editModal')">&times;</span>
        </div>
        <div class="modal-body">
            <form method="post">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" id="edit_id">

                <div class="input-group">
                    <label>Username</label>
                    <input type="text" id="edit_username" readonly>
                </div>

                <div class="input-group">
                    <label>Password</label>
                    <input type="text" name="password" id="edit_password" required>
                </div>

                <div class="input-group">
                    <label>Credits</label>
                    <input type="number" name="credits" id="edit_credits" min="0" required>
                </div>

                <div class="input-group">
                    <label>Status</label>
                    <select name="status" id="edit_status">
                        <option value="Active">Active</option>
                        <option value="Inactive">Inactive</option>
                    </select>
                </div>

                <div class="input-group">
                    <label>Notes</label>
                    <textarea name="notes" id="edit_notes" rows="4"></textarea>
                </div>

                <div class="modal-actions">
                    <button type="submit" class="btn btn-blue">Save Changes</button>
                    <button type="reset" class="btn btn-gray">Reset</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal" id="creditModal">
    <div class="modal-content">
        <div class="modal-header">
            <span>Add Credits</span>
            <span class="modal-close" onclick="closeModal('creditModal')">&times;</span>
        </div>
        <div class="modal-body">
            <form method="post">
                <input type="hidden" name="action" value="add_credit">
                <input type="hidden" name="id" id="credit_id">

                <div class="input-group">
                    <label>Username</label>
                    <input type="text" id="credit_username" readonly>
                </div>

                <div class="input-group">
                    <label>Amount</label>
                    <input type="number" name="amount" value="10" min="1" required>
                </div>

                <div class="modal-actions">
                    <button type="submit" class="btn btn-green">Add Credits</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openEditModal(user) {
    document.getElementById('edit_id').value = user.id || '';
    document.getElementById('edit_username').value = user.username || '';
    document.getElementById('edit_password').value = user.password || '';
    document.getElementById('edit_credits').value = user.credits || 0;
    document.getElementById('edit_status').value = user.status || 'Active';
    document.getElementById('edit_notes').value = user.notes || '';
    document.getElementById('editModal').style.display = 'block';
}

function openCreditModal(user) {
    document.getElementById('credit_id').value = user.id || '';
    document.getElementById('credit_username').value = user.username || '';
    document.getElementById('creditModal').style.display = 'block';
}

function closeModal(id) {
    document.getElementById(id).style.display = 'none';
}

window.onclick = function(event) {
    ['editModal', 'creditModal'].forEach(function(id) {
        const modal = document.getElementById(id);
        if (event.target === modal) {
            modal.style.display = 'none';
        }
    });
}
</script>

</body>
</html>
