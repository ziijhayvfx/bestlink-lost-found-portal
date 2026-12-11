<?php require_once __DIR__.'/../config.php'; require_login(); $u=current_user(); if(!isset($u['program_code'])&&!empty($u['program_id'])){ try{ $pc=$pdo->prepare("SELECT code FROM programs WHERE id=?"); $pc->execute([$u['program_id']]); $u['program_code']=$pc->fetchColumn()?:null; $_SESSION['user']['program_code']=$u['program_code']; }catch(Throwable $e){} } $unread=$pdo->prepare("SELECT COUNT(*) c FROM notifications WHERE user_id=? AND is_read=0"); $unread->execute([$u['id']]); $unread=$unread->fetch()['c']; ?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=esc($title??'Dashboard')?> - Bestlink Lost & Found</title>
<link rel="icon" href="assets/bestlink/logo.png"><link rel="stylesheet" href="assets/css/style.css">
<script>try{var t=localStorage.getItem('bl-theme');if(!t){t=window.matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light';}document.documentElement.setAttribute('data-theme',t);}catch(e){}</script></head>
<body class="app">
<div class="sidebar-overlay" onclick="document.body.classList.remove('nav-open')"></div>
<aside class="sidebar">
<div class="side-brand"><img src="assets/bestlink/logo.png"><div><strong>Lost & Found Portal</strong><small>Bestlink College of the Philippines</small></div></div>
<nav>
<a href="dashboard.php" class="<?=($active??'')=='browse'?'active':''?>"><?=icon('compass',17)?> Browse Items</a>
<a href="my_reports.php" class="<?=($active??'')=='myrep'?'active':''?>"><?=icon('file',17)?> My Reports</a>
<a href="my_claims.php" class="<?=($active??'')=='claims'?'active':''?>"><?=icon('clock',17)?> My Claims</a>
<a href="profile.php" class="<?=($active??'')=='profile'?'active':''?>"><?=icon('users',17)?> My Profile</a>
<a href="notifications.php" class="<?=($active??'')=='notif'?'active':''?>"><?=icon('bell',17)?> Notifications <?= $unread? "<span class='pill'>$unread</span>":''?></a>
<?php if(in_array($u['role'],['osas','admin'])): ?><a href="admin/index.php"><?=icon('shield',17)?> OSAS Panel</a><?php endif; ?>
<a href="logout.php" class="logout"><?=icon('logout',17)?> Logout</a>
</nav>
<div class="side-foot">Office of Security and Services<br>Quirino Highway, Novaliches<br>Caloocan City</div>
</aside>
<main class="main">
<div class="topbar">
<button class="menu-toggle" onclick="document.body.classList.toggle('nav-open')" aria-label="Menu"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg></button>
<form method="GET" action="dashboard.php" class="search"><?=icon('search',16)?><input type="text" name="q" placeholder="Search by item, category, or location" value="<?=esc($_GET['q']??'')?>"></form>
<button type="button" class="theme-toggle" onclick="toggleTheme()" aria-label="Toggle light and dark mode"><span class="icon-sun" style="display:none"><?=icon('sun',18)?></span><span class="icon-moon"><?=icon('moon',18)?></span></button>
<div class="user-chip"><span><?=esc($u['full_name'])?></span><small><?=esc($u['program_code']??lookup_label($pdo,'roles',$u['role']))?> | <?=esc($u['student_id'])?></small></div>
</div>
<div class="content">
