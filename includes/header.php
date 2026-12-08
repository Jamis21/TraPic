<?php
require_once __DIR__.'/bootstrap.php'; require_login();
$u = user(); $active = $active ?? '';
$nav = ['dashboard'=>['dashboard.php','📊','Dashboard'],'upload'=>['upload.php','📷','Upload / Scan'],
  'posts'=>['community.php','📝','My Posts'],'history'=>['history.php','🕘','History'],
  'messages'=>['messages.php','💬','Messages'],'profile'=>['profile.php','👤','Profile'],'settings'=>['settings.php','⚙️','Setting']];
if($u['role']==='admin') $nav['dashboard']=['admin.php','📊','Dashboard'];
?><!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title ?? 'TraPic') ?> | TraPic</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css"></head><body>
<button class="mbtn" onclick="document.body.classList.toggle('nav-open')">☰</button><div class="app"><aside class="sidebar">
  <div class="brand">TraPic <span class="burger" onclick="document.body.classList.toggle('nav-open')">☰</span></div>
  <div class="me"><?= avatar($u['name']) ?><div><b><?= e($u['name']) ?></b><small><?= $u['role']==='admin' ? '' : e($u['email']) ?></small></div></div>
  <nav><?php foreach($nav as $k=>$n): ?><a href="<?= $n[0] ?>" class="<?= $active===$k?'on':'' ?>"><i><?= $n[1] ?></i><?= $n[2] ?></a><?php endforeach; ?></nav>
  <a class="logout" href="logout.php"><i>🚪</i>Logout</a>
</aside><main class="main">
