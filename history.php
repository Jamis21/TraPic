<?php $active='history'; $title='History'; require 'includes/header.php';
$q=$pdo->prepare('SELECT s.*,g.name,g.category FROM scans s LEFT JOIN signs g ON g.id=s.sign_id WHERE s.user_id=? AND s.saved=1 ORDER BY s.created_at DESC'); $q->execute([$u['id']]); $rows=$q->fetchAll(); ?>
<h1>History</h1><br><div class="grid"><?php foreach($rows as $r): ?>
<a class="pcard" href="result.php?id=<?= $r['id'] ?>"><?= photo($r['image_path'],$r['name']) ?><div class="body"><h3><?= e($r['name']?:'Not recognized') ?></h3><div class="meta"><?= e($r['location']) ?> . <?= time_ago($r['created_at']) ?></div><div class="acts"><span><?= e($r['confidence']) ?>% confidence</span></div></div></a>
<?php endforeach; if(!$rows) echo '<p>No saved scans yet. Use "Save to History" on a result.</p>'; ?></div>
<?php require 'includes/footer.php'; ?>
