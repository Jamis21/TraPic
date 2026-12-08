<?php $active='posts'; $title='Post'; require 'includes/header.php'; $id=(int)($_GET['id']??0);
if($_SERVER['REQUEST_METHOD']==='POST'){
  if(isset($_POST['like'])){ $x=$pdo->prepare('SELECT 1 FROM likes WHERE post_id=? AND user_id=?'); $x->execute([$id,$u['id']]);
    if($x->fetch()) $pdo->prepare('DELETE FROM likes WHERE post_id=? AND user_id=?')->execute([$id,$u['id']]); else $pdo->prepare('INSERT INTO likes VALUES(?,?)')->execute([$id,$u['id']]); }
  if(isset($_POST['comment']) && trim($_POST['body'])!=='') $pdo->prepare('INSERT INTO comments(post_id,user_id,body) VALUES(?,?,?)')->execute([$id,$u['id'],trim($_POST['body'])]);
  if(isset($_POST['report'])){ $pdo->prepare('INSERT INTO reports(post_id,user_id,reason) VALUES(?,?,?)')->execute([$id,$u['id'],$_POST['reason']]); $msg='Report sent. Thank you!'; }
  if(!isset($_POST['report'])){ header("Location: post.php?id=$id"); exit; } }
$q=$pdo->prepare('SELECT p.*,u.name author,(SELECT COUNT(*) FROM likes WHERE post_id=p.id) lk FROM posts p JOIN users u ON u.id=p.user_id WHERE p.id=?'); $q->execute([$id]); $p=$q->fetch();
if(!$p){ echo '<p>Post not found.</p>'; require 'includes/footer.php'; exit; }
$cs=$pdo->prepare('SELECT c.*,u.name FROM comments c JOIN users u ON u.id=c.user_id WHERE post_id=? ORDER BY c.created_at'); $cs->execute([$id]); $cs=$cs->fetchAll();
?>
<div class="card"><?php if(!empty($msg)) echo '<div class="ok">'.$msg.'</div>'; ?>
<div style="display:flex;justify-content:space-between;align-items:center"><div class="author" style="font-size:14px"><?= avatar($p['author']) ?><div><?= e($p['author']) ?><br><small style="font-weight:400"><?= time_ago($p['created_at']) ?> . <?= e($p['location']) ?></small></div></div>
<form method="post" onsubmit="this.reason.value=prompt('Reason for report (e.g. Spam Post, Fake Information, Inappropriate Comment)'); return !!this.reason.value"><input type="hidden" name="reason"><button name="report" value="1" style="border:0;background:none;cursor:pointer;font-size:12px">🚩 Report</button></form></div>
<div class="pd"><?= photo($p['image_path'],$p['title']) ?><div><h2><?= e($p['title']) ?></h2><p><?= e($p['description']) ?></p><p style="color:var(--blue);font-weight:600;font-size:13px">📍 <?= e($p['location']) ?>, Philippines</p>
<form method="post" style="display:flex;gap:10px"><button class="pill-btn" name="like" value="1">👍 <?= $p['lk'] ?></button><span class="pill-btn">💬 <?= count($cs) ?></span></form></div></div>
<hr class="sep" id="c"><h3>Comments</h3>
<?php foreach($cs as $c): ?><div class="comment"><?= avatar($c['name']) ?><div><b><?= e($c['name']) ?></b><small><?= time_ago($c['created_at']) ?></small><br><?= e($c['body']) ?></div></div><?php endforeach; ?>
<form method="post" class="row" style="margin-top:30px"><input type="text" name="body" placeholder="Write a comment....." style="border-radius:999px"><button class="btn sm" name="comment" value="1">Post</button></form></div>
<?php require 'includes/footer.php'; ?>
