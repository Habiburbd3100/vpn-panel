<style>

*{
margin:0;
padding:0;
box-sizing:border-box;
font-family:system-ui;
}

.sidebar{
width:260px;
height:100vh;
background:#020617;
color:#fff;
position:fixed;
left:0;
top:0;
border-right:1px solid #0f172a;
}

.sidebar-header{
padding:20px;
border-bottom:1px solid #0f172a;
}

.panel-name{
font-size:18px;
font-weight:700;
color:#38bdf8;
}

.panel-sub{
font-size:12px;
color:#94a3b8;
margin-top:3px;
}

.menu-title{
padding:15px 20px 5px;
font-size:12px;
color:#64748b;
text-transform:uppercase;
letter-spacing:1px;
}

.menu{
list-style:none;
}

.menu li{
padding:12px 20px;
transition:.2s;
}

.menu li:hover{
background:#0f172a;
}

.menu li a{
text-decoration:none;
color:#e2e8f0;
display:block;
font-size:14px;
}

.menu li.active{
background:#0f172a;
border-left:3px solid #38bdf8;
}

.sidebar-footer{
position:absolute;
bottom:0;
width:100%;
padding:15px;
border-top:1px solid #0f172a;
}

.footer-name{
font-size:13px;
color:#e2e8f0;
}

.footer-role{
font-size:11px;
color:#38bdf8;
margin-top:3px;
}

.footer-version{
font-size:11px;
color:#64748b;
margin-top:4px;
}

</style>

<div class="sidebar">

<div class="sidebar-header">
<div class="panel-name">RabbiDev Panel</div>
<div class="panel-sub">Server Management</div>
</div>

<div class="menu-title">Menu</div>

<ul class="menu">

<li><a href="index.php">Dashboard</a></li>
<li><a href="premium.php">Premium</a></li>
<li><a href="reseller.php">Reseller</a></li>
<li><a href="bulk.php">Bulk</a></li>
<li><a href="logs.php">Logs</a></li>

</ul>

<div class="menu-title">Panel</div>

<ul class="menu">

<li><a href="json.php">Json</a></li>
<li><a href="dns.php">Dns</a></li>
<li><a href="servers.php">Server</a></li>
<li><a href="settings.php">Settings</a></li>

</ul>

<div class="sidebar-footer">

<div class="footer-name">
Logged in as: admin
</div>

<div class="footer-role">
Super Admin
</div>

<div class="footer-version">
Version 1.0.0
</div>

</div>

</div>
