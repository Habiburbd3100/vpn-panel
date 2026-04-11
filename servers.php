<?php
session_start();

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

$file = __DIR__ . '/servers.json';

if (!file_exists($file)) {
    file_put_contents($file, json_encode([], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

$servers = json_decode(file_get_contents($file), true);
if (!is_array($servers)) {
    $servers = [];
}

$success = $_GET['success'] ?? '';
$error   = $_GET['error'] ?? '';
$message = $_GET['message'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>rabbidev Server Manager</title>
<style>
*{
    box-sizing:border-box;
    margin:0;
    padding:0;
    font-family:Arial,sans-serif;
}
body{
    background:#0f172a;
    color:#fff;
    padding:20px;
}
.topbar{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:20px;
}
.title{
    font-size:24px;
    font-weight:700;
}
.topbtn{
    display:inline-block;
    padding:10px 16px;
    background:#334155;
    color:#fff;
    text-decoration:none;
    border-radius:8px;
    font-weight:bold;
}
.notice{
    padding:12px 14px;
    border-radius:8px;
    margin-bottom:14px;
    font-size:14px;
}
.success{
    background:#14532d;
    color:#dcfce7;
}
.error{
    background:#7f1d1d;
    color:#fee2e2;
}
.info{
    background:#1d4ed8;
    color:#dbeafe;
}
.grid{
    display:grid;
    grid-template-columns: 380px 1fr;
    gap:20px;
}
.card{
    background:#1e293b;
    border-radius:12px;
    padding:18px;
    margin-bottom:20px;
}
.card h2{
    margin-bottom:14px;
    font-size:20px;
}
.input-group{
    margin-bottom:12px;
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
    border:1px solid #475569;
    border-radius:8px;
    background:#0f172a;
    color:#fff;
    outline:none;
}
input:focus, select:focus, textarea:focus{
    border-color:#60a5fa;
}
.btn{
    display:inline-block;
    border:none;
    padding:10px 14px;
    border-radius:8px;
    cursor:pointer;
    font-weight:bold;
    text-decoration:none;
    color:#fff;
    font-size:13px;
}
.btn-blue{
    background:#2563eb;
}
.btn-green{
    background:#16a34a;
}
.btn-yellow{
    background:#ca8a04;
}
.btn-red{
    background:#dc2626;
}
.btn-gray{
    background:#475569;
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
    border-bottom:1px solid #334155;
    text-align:left;
    font-size:14px;
    vertical-align:top;
}
th{
    color:#cbd5e1;
}
.status{
    display:inline-block;
    padding:4px 10px;
    border-radius:999px;
    font-size:12px;
    font-weight:bold;
}
.online{
    background:#14532d;
    color:#dcfce7;
}
.offline{
    background:#7f1d1d;
    color:#fee2e2;
}
.pending{
    background:#78350f;
    color:#fef3c7;
}
.actions form{
    display:inline-block;
    margin:0 6px 6px 0;
}
.small{
    color:#cbd5e1;
    font-size:12px;
    margin-top:6px;
}
.log-box{
    min-height:220px;
    white-space:pre-wrap;
    word-break:break-word;
    background:#020617;
    border:1px solid #334155;
    border-radius:8px;
    padding:14px;
    font-size:13px;
    color:#e2e8f0;
}
.empty{
    color:#cbd5e1;
    font-size:14px;
}
.modal{
    display:none;
    position:fixed;
    inset:0;
    background:rgba(0,0,0,.7);
    z-index:999;
    padding:20px;
    overflow:auto;
}
.modal-content{
    max-width:700px;
    margin:40px auto;
    background:#1e293b;
    border-radius:14px;
    padding:20px;
    position:relative;
}
.modal-close{
    position:absolute;
    right:14px;
    top:10px;
    font-size:28px;
    cursor:pointer;
    color:#fff;
}
pre{
    white-space:pre-wrap;
    word-break:break-word;
}
@media (max-width: 980px){
    .grid{
        grid-template-columns:1fr;
    }
}
</style>
</head>
<body>

<div class="topbar">
    <div class="title">rabbidev Server Manager</div>
    <a class="topbtn" href="index.php">← Dashboard</a>
</div>

<?php if ($success === '1'): ?>
    <div class="notice success">Server added successfully</div>
<?php endif; ?>

<?php if ($success === '2'): ?>
    <div class="notice success">Connection test completed</div>
<?php endif; ?>

<?php if ($success === '3'): ?>
    <div class="notice success">Install command executed</div>
<?php endif; ?>

<?php if ($success === '4'): ?>
    <div class="notice success">Server deleted successfully</div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="notice error"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<?php if ($message): ?>
    <div class="notice info"><?php echo nl2br(htmlspecialchars($message)); ?></div>
<?php endif; ?>

<div class="grid">
    <div>
        <div class="card">
            <h2>Add Server</h2>

            <form method="post" action="install_server.php">
                <input type="hidden" name="action" value="add">

                <div class="input-group">
                    <label>Server Name</label>
                    <input type="text" name="name" placeholder="Server Name" required>
                </div>

                <div class="input-group">
                    <label>Server IP</label>
                    <input type="text" name="ip" placeholder="Server IP" required>
                </div>

                <div class="input-group">
                    <label>User</label>
                    <input type="text" name="user" value="root" required>
                </div>

                <div class="input-group">
                    <label>Root Password</label>
                    <input type="password" name="password" placeholder="Root Password" required>
                </div>

                <div class="input-group">
                    <label>Port</label>
                    <input type="text" name="port" value="22" required>
                </div>

                <div class="input-group">
                    <label>Protocol</label>
                    <select name="protocol" required>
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

                <button type="submit" class="btn btn-blue">Add Server</button>
            </form>
        </div>

        <div class="card">
            <h2>Install Log</h2>
            <div class="log-box" id="mainLogBox">Select a server log to view here.</div>
        </div>
    </div>

    <div>
        <div class="card">
            <h2>Server List</h2>

            <?php if (count($servers) > 0): ?>
                <div class="table-wrap">
                    <table>
                        <tr>
                            <th>Name</th>
                            <th>IP</th>
                            <th>User</th>
                            <th>Port</th>
                            <th>Protocol</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>

                        <?php foreach ($servers as $server): ?>
                            <?php
                            $status = $server['status'] ?? 'Offline';
                            $statusClass = 'offline';
                            if ($status === 'Online') $statusClass = 'online';
                            if ($status === 'Pending') $statusClass = 'pending';

                            $serverName = htmlspecialchars($server['name'] ?? '');
                            $serverId = htmlspecialchars((string)($server['id'] ?? ''));
                            $serverIp = htmlspecialchars($server['ip'] ?? '');
                            $serverUser = htmlspecialchars($server['user'] ?? '');
                            $serverPort = htmlspecialchars($server['port'] ?? '');
                            $serverProtocol = htmlspecialchars($server['protocol'] ?? '');
                            $serverLastCheck = htmlspecialchars($server['last_check'] ?? '');
                            $installLog = htmlspecialchars($server['install_log'] ?? 'No log available');
                            ?>
                            <tr>
                                <td><?php echo $serverName; ?></td>
                                <td><?php echo $serverIp; ?></td>
                                <td><?php echo $serverUser; ?></td>
                                <td><?php echo $serverPort; ?></td>
                                <td><?php echo $serverProtocol; ?></td>
                                <td>
                                    <span class="status <?php echo $statusClass; ?>">
                                        <?php echo htmlspecialchars($status); ?>
                                    </span>
                                    <?php if ($serverLastCheck): ?>
                                        <div class="small">Checked: <?php echo $serverLastCheck; ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="actions">
                                    <form method="post" action="install_server.php">
                                        <input type="hidden" name="action" value="test">
                                        <input type="hidden" name="id" value="<?php echo $serverId; ?>">
                                        <button type="submit" class="btn btn-green">Test</button>
                                    </form>

                                    <form method="post" action="install_server.php">
                                        <input type="hidden" name="action" value="install">
                                        <input type="hidden" name="id" value="<?php echo $serverId; ?>">
                                        <button type="submit" class="btn btn-yellow">Install</button>
                                    </form>

                                    <form method="post" action="install_server.php" onsubmit="return confirm('Delete this server?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $serverId; ?>">
                                        <button type="submit" class="btn btn-red">Delete</button>
                                    </form>

                                    <button
                                        type="button"
                                        class="btn btn-gray"
                                        onclick="showLog('<?php echo $serverName; ?>', <?php echo json_encode($server['install_log'] ?? 'No log available'); ?>)"
                                    >
                                        Log
                                    </button>

                                    <button
                                        type="button"
                                        class="btn btn-blue"
                                        onclick="showInfo(
                                            '<?php echo $serverName; ?>',
                                            '<?php echo $serverIp; ?>',
                                            '<?php echo $serverUser; ?>',
                                            '<?php echo $serverPort; ?>',
                                            '<?php echo $serverProtocol; ?>',
                                            '<?php echo htmlspecialchars($status); ?>',
                                            '<?php echo $serverLastCheck; ?>'
                                        )"
                                    >
                                        Info
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty">No server added yet</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="modal" id="infoModal">
    <div class="modal-content">
        <span class="modal-close" onclick="closeModal('infoModal')">&times;</span>
        <h2 id="infoTitle">Server Info</h2>
        <div class="log-box">
<pre id="infoContent"></pre>
        </div>
    </div>
</div>

<div class="modal" id="logModal">
    <div class="modal-content">
        <span class="modal-close" onclick="closeModal('logModal')">&times;</span>
        <h2 id="logTitle">Install Log</h2>
        <div class="log-box">
<pre id="logContent"></pre>
        </div>
    </div>
</div>

<script>
function showLog(name, logText) {
    document.getElementById('mainLogBox').textContent = logText || 'No log available';
    document.getElementById('logTitle').textContent = name + ' - Install Log';
    document.getElementById('logContent').textContent = logText || 'No log available';
    document.getElementById('logModal').style.display = 'block';
}

function showInfo(name, ip, user, port, protocol, status, lastCheck) {
    document.getElementById('infoTitle').textContent = name + ' - System Info';

    const text =
        'Name: ' + name + '\n' +
        'IP: ' + ip + '\n' +
        'User: ' + user + '\n' +
        'Port: ' + port + '\n' +
        'Protocol: ' + protocol + '\n' +
        'Status: ' + status + '\n' +
        'Last Check: ' + (lastCheck || 'Not checked yet');

    document.getElementById('infoContent').textContent = text;
    document.getElementById('infoModal').style.display = 'block';
}

function closeModal(id) {
    document.getElementById(id).style.display = 'none';
}

window.onclick = function(event) {
    const infoModal = document.getElementById('infoModal');
    const logModal = document.getElementById('logModal');

    if (event.target === infoModal) {
        infoModal.style.display = 'none';
    }

    if (event.target === logModal) {
        logModal.style.display = 'none';
    }
}
</script>

</body>
</html>
