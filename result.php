<?php $active='upload'; $title='Result'; require 'includes/header.php';
$q=$pdo->prepare('SELECT s.*,g.name,g.category,g.meaning,g.warning,g.rule,g.slug FROM scans s LEFT JOIN signs g ON g.id=s.sign_id WHERE s.id=? AND s.user_id=?');
$q->execute([(int)($_GET['id']??0),$u['id']]); $r=$q->fetch(); if(!$r){ echo '<p>Result not found.</p>'; require 'includes/footer.php'; exit; }
if($_SERVER['REQUEST_METHOD']==='POST'){
  if(isset($_POST['save'])){ $pdo->prepare('UPDATE scans SET saved=1 WHERE id=?')->execute([$r['id']]); $msg='Saved to history.'; }
  if(isset($_POST['share'])){ $pdo->prepare('INSERT INTO posts(user_id,title,category,description,location,image_path) VALUES(?,?,?,?,?,?)')
    ->execute([$u['id'],$r['name']?:'Traffic Sign',$r['category']?:'Regulatory',trim($_POST['caption']),$r['location'],$r['image_path']]); header('Location: community.php'); exit; } }
$thumbs = $r['slug'] ? ["assets/img/signs/{$r['slug']}.png","assets/img/signs/{$r['slug']}-2.png"] : [];
?>
<?php if(!empty($msg)): ?><div class="ok"><?= $msg ?></div><?php endif; ?>
<div class="result"><div class="card"><?= photo($r['image_path'],'scan','big') ?><div class="thumbs"><?php foreach($thumbs as $t) echo photo($t,'','photo'); ?></div></div>
<div class="card">
<?php if($r['name']): ?>
  <h1><?= e($r['name']) ?></h1><p><span class="pill <?= explode(' ',$r['category'])[0] ?>"><?= $r['category']==='Traffic Light'?'Traffic Light':'Traffic Sign' ?></span></p>
  <p>Confidence: <b><?= e($r['confidence']) ?>%</b></p><hr class="sep">
  <h2>Meaning</h2><p><?= e($r['meaning']) ?></p>
  <div class="box warn"><h4>⚠ Warning</h4><p><?= e($r['warning']) ?></p></div>
  <div class="box rule"><h4>🚧 Traffic Rule</h4><p><?= e($r['rule']) ?></p></div>
<?php else: ?>
  <h1>Not recognized</h1><p>We couldn't identify a traffic sign or light in this image. Try a clearer, closer photo.</p><a class="btn" href="upload.php">Try again</a>
<?php endif; ?>
  <h3>Location</h3><p>📍 <b><?= e($r['location'] ?: 'Not set') ?></b><br>🕒 <?= date('F j, Y g:i A', strtotime($r['created_at'])) ?></p>
  <form method="post" style="display:flex;gap:14px;flex-wrap:wrap"><button class="btn light" name="save" value="1">💾 Save to History</button>
  <button type="button" class="btn light" onclick="document.getElementById('sh').hidden=false">🔗 Share</button>
  <div id="sh" hidden style="flex-basis:100%"><textarea name="caption" placeholder="Write a caption for the community..." rows="2"></textarea><br><button class="btn sm" name="share" value="1" style="margin-top:8px">Post</button></div></form>
</div></div>
<?php require 'includes/footer.php'; ?>
