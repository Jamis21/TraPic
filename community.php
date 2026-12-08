<?php $active='posts'; $title='Community'; require 'includes/header.php';
$f=$_GET['f']??'all'; $q=trim($_GET['q']??'');
$w=['1=1']; $a=[];
if($f==='signs') $w[]="p.category<>'Traffic Light'"; if($f==='lights') $w[]="p.category='Traffic Light'"; if($f==='latest') $w[]='p.created_at>=NOW()-INTERVAL 1 DAY';
if($q!==''){ $w[]='(p.title LIKE ? OR p.description LIKE ?)'; $a[]="%$q%"; $a[]="%$q%"; }
$st=$pdo->prepare("SELECT p.*,u.name author,(SELECT COUNT(*) FROM likes WHERE post_id=p.id) lk,(SELECT COUNT(*) FROM comments WHERE post_id=p.id) cm FROM posts p JOIN users u ON u.id=p.user_id WHERE ".implode(' AND ',$w)." ORDER BY p.created_at DESC"); $st->execute($a); $posts=$st->fetchAll();
$tabs=['all'=>'All Posts','signs'=>'Traffic Signs','lights'=>'Traffic Lights','latest'=>'Latest'];
?>
<div class="topbar"><form action="community.php" class="row" style="max-width:420px"><input class="search" name="q" value="<?= e($q) ?>" placeholder="Search posts..." style="width:100%"><button class="btn sm">Search</button></form><a class="btn sm" href="post_new.php">Post</a></div>
<div class="chips"><?php foreach($tabs as $k=>$t): ?><a class="chip <?= $f===$k?'on':'' ?>" href="?f=<?= $k ?>"><?= $t ?></a><?php endforeach; ?></div>
<div class="feed"><?php foreach($posts as $p): ?><div class="pcard"><a href="post.php?id=<?= $p['id'] ?>"><?= photo($p['image_path'],$p['title']) ?></a><div class="body">
<h3><?= e($p['title']) ?></h3><div class="meta"><?= e($p['location']) ?> . <?= time_ago($p['created_at']) ?></div>
<div class="author"><?= avatar($p['author']) ?><?= e($p['author']) ?></div><p style="font-size:13px;margin:6px 0"><?= e($p['description']) ?></p>
<div class="foot"><span>👍 <?= $p['lk'] ?> &nbsp; 💬 <?= $p['cm'] ?></span><a href="post.php?id=<?= $p['id'] ?>#c">Comment</a></div></div></div>
<?php endforeach; if(!$posts) echo '<p>No posts yet.</p>'; ?></div>
<?php require 'includes/footer.php'; ?>
