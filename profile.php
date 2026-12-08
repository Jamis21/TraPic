<?php $active='profile'; $title='Profile'; require 'includes/header.php'; ?>
<div class="card profilehead"><h1><?= e($u['name']) ?></h1><span class="pill2">@ <?= e($u['email']) ?></span></div><br><br>
<div class="card det"><div>👤 <?= e($u['name']) ?></div><div>✉️ <?= e($u['email']) ?></div><div>🕒 Joined <?= date('F j, Y',strtotime($u['created_at'])) ?></div><div>📍 <?= e($u['location']) ?></div></div>
<?php require 'includes/footer.php'; ?>
