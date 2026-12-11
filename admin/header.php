<?php
require_once __DIR__.'/../config.php';
require_role(['osas','admin']);
$u=current_user();
?>
<!DOCTYPE html><html><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>OSAS Panel - Bestlink Lost & Found</title><link rel="icon" href="../assets/bestlink/logo.png"><link rel="stylesheet" href="../assets/css/style.css">
<script>try{var t=localStorage.getItem('bl-theme');if(!t){t=window.matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light';}document.documentElement.setAttribute('data-theme',t);}catch(e){}</script></head>
<body class="app">
<div class="sidebar-overlay" onclick="document.body.classList.remove('nav-open')"></div>
<aside class="sidebar">
<div class="side-brand"><img src="../assets/bestlink/logo.png"><div><strong>OSAS Administration</strong><small>Security and Services</small></div></div>
<nav>
<div class="nav-label">Overview</div>
<a href="index.php" class="<?=basename($_SERVER['PHP_SELF'])=='index.php'?'active':''?>"><?=icon('dashboard',17)?> Dashboard</a>
<div class="nav-label">Daily Work</div>
<a href="listings.php" class="<?=basename($_SERVER['PHP_SELF'])=='listings.php'?'active':''?>"><?=icon('box',17)?> Listings <?php $c=$pdo->query("SELECT COUNT(*) c FROM items WHERE status='pending'")->fetch()['c']; if($c) echo "<span class='pill'>$c</span>"; ?></a>
<a href="verify.php" class="<?=basename($_SERVER['PHP_SELF'])=='verify.php'?'active':''?>"><?=icon('shield-check',17)?> Claim Verification <?php $c=$pdo->query("SELECT COUNT(*) c FROM claims WHERE status='pending'")->fetch()['c']; if($c) echo "<span class='pill'>$c</span>"; ?></a>
<a href="users.php"><?=icon('users',17)?> Users <?php $c=$pdo->query("SELECT COUNT(*) c FROM users WHERE status='pending'")->fetch()['c']; if($c) echo "<span class='pill'>$c</span>"; ?></a>
<a href="announcements.php" class="<?=basename($_SERVER['PHP_SELF'])=='announcements.php'?'active':''?>"><?=icon('bell',17)?> Announcements</a>
<div class="nav-label">Reports</div>
<a href="reports.php"><?=icon('chart',17)?> Reports</a>
<a href="activity.php" class="<?=basename($_SERVER['PHP_SELF'])=='activity.php'?'active':''?>"><?=icon('clock',17)?> Activity Log</a>
<div class="nav-label">System</div>
<a href="lists.php" class="<?=basename($_SERVER['PHP_SELF'])=='lists.php'?'active':''?>"><?=icon('tag',17)?> System Lists</a>
<a href="settings.php" class="<?=basename($_SERVER['PHP_SELF'])=='settings.php'?'active':''?>"><?=icon('settings',17)?> Settings</a>
<div class="nav-label">View</div>
<a href="../dashboard.php"><?=icon('arrow-left',17)?> Student View</a>
<a href="../logout.php" class="logout"><?=icon('logout',17)?> Logout</a>
</nav>
<div class="side-foot">Office of Security and Services<br>Bestlink College of the Philippines</div>
</aside>
<main class="main">
<div class="topbar">
<button class="menu-toggle" onclick="document.body.classList.toggle('nav-open')" aria-label="Menu"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg></button>
<button type="button" class="theme-toggle" onclick="toggleTheme()" aria-label="Toggle light and dark mode"><span class="icon-sun" style="display:none"><?=icon('sun',18)?></span><span class="icon-moon"><?=icon('moon',18)?></span></button>
<div class="user-chip" style="margin-left:auto"><span><?=esc($u['full_name'])?></span><small><?=esc(lookup_label($pdo,'roles',$u['role']))?></small></div>
</div>
<div class="content">
