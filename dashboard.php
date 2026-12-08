<?php $active='dashboard'; $title='Dashboard'; require 'includes/header.php';
if($u['role']==='admin'){ header('Location: admin.php'); exit; }
$id=$u['id'];
$tot=$pdo->query("SELECT COUNT(*) FROM scans WHERE user_id=$id")->fetchColumn();
$rec=$pdo->query("SELECT COUNT(*) FROM scans WHERE user_id=$id AND sign_id IS NOT NULL")->fetchColumn();
$com=$pdo->query("SELECT COUNT(*) FROM comments WHERE user_id=$id")->fetchColumn();
$pst=$pdo->query("SELECT COUNT(*) FROM posts")->fetchColumn();
$recent=$pdo->query("SELECT p.*,(SELECT COUNT(*) FROM likes WHERE post_id=p.id) lk,(SELECT COUNT(*) FROM comments WHERE post_id=p.id) cm FROM posts p ORDER BY created_at DESC LIMIT 3")->fetchAll();
$h=(int)date('G'); $greet=$h<12?'Good morning':($h<18?'Good afternoon':'Good evening');
?>
<div class="topbar"><form action="search.php"><input class="search" name="q" placeholder="Search for traffic signs, posts..."></form></div>
<h1 style="font-size:30px"><?= $greet ?>, <?= e(explode(' ',$u['name'])[0]) ?>! 👋</h1><small>Let's make our roads safe together.</small>
<div class="stats"><div class="stat s1"><small>Total Uploads</small><b><?= $tot ?></b></div><div class="stat s2"><small>Recognized Signs</small><b><?= $rec ?></b></div><div class="stat s3"><small>Comments</small><b><?= $com ?></b></div><div class="stat s4"><small>Posts</small><b><?= $pst ?></b></div></div>
<div class="banner"><p>Scan or upload a traffic sign or light and get instant information.</p><a class="btn" href="upload.php">⬆ Upload Image</a></div>
<h2>Recent Posts</h2><br><div class="grid"><?php foreach($recent as $p): ?>
<a class="pcard" href="post.php?id=<?= $p['id'] ?>"><?= photo($p['image_path'],$p['title']) ?><div class="body"><h3><?= e($p['title']) ?></h3><div class="meta"><?= e($p['location']) ?> . <?= time_ago($p['created_at']) ?></div><div class="acts"><span>👍 <?= $p['lk'] ?></span><span>💬 <?= $p['cm'] ?></span></div></div></a>
<?php endforeach; ?></div>
<?php require 'includes/footer.php'; ?>
