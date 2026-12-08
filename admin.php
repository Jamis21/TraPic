<?php $active='dashboard'; $title='Admin Dashboard'; require_once 'includes/bootstrap.php'; require_admin(); require 'includes/header.php';
if(isset($_GET['rid'])){ $pdo->prepare("UPDATE reports SET status='Received' WHERE id=?")->execute([(int)$_GET['rid']]); header('Location: admin.php'); exit; }
$users=$pdo->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetchColumn(); $points=$pdo->query('SELECT COUNT(*) FROM posts')->fetchColumn();
$pend=$pdo->query("SELECT COUNT(*) FROM reports WHERE status='Pending'")->fetchColumn(); $recs=$pdo->query('SELECT COUNT(*) FROM scans')->fetchColumn();
$reps=$pdo->query('SELECT * FROM reports ORDER BY created_at DESC LIMIT 5')->fetchAll();
$sg=$pdo->query("SELECT COUNT(*) FROM scans s JOIN signs g ON g.id=s.sign_id WHERE g.category<>'Traffic Light'")->fetchColumn();
$tl=$pdo->query("SELECT COUNT(*) FROM scans s JOIN signs g ON g.id=s.sign_id WHERE g.category='Traffic Light'")->fetchColumn(); $ot=$recs-$sg-$tl;
$pc=fn($n)=>$recs?round($n/$recs*100):0; $a=$pc($sg); $b=$a+$pc($tl);
?>
<div class="topbar"><input class="search" style="background:#fff;border:1px solid #000;border-radius:999px" placeholder="Search users, points, etc..."></div>
<h1 style="color:var(--navy);font-size:28px">Admin Dashboard</h1><b style="color:var(--navy)">Welcome, Admin</b><p>Here's an overview of the system.</p>
<div class="astats"><div class="astat a1">Total Users<b><?= $users ?></b></div><div class="astat a2">Total Points<b><?= $points ?></b></div><div class="astat a3">Pending Reports<b><?= $pend ?></b></div><div class="astat a4">Total Recognitions<b><?= $recs ?></b></div></div>
<div class="two"><div class="panel"><b>Recent Reports</b><?php foreach($reps as $r): ?><div class="rep"><span>🚩</span><div><?= e($r['reason']) ?><small><?= date('M. j, Y',strtotime($r['created_at'])) ?></small></div><a class="st <?= $r['status'] ?>" href="<?= $r['status']==='Pending'?'?rid='.$r['id']:'#' ?>"><?= $r['status'] ?></a></div><?php endforeach; if(!$reps) echo '<p>No reports.</p>'; ?></div>
<div class="panel"><b>Recognition Statistics</b><div style="display:flex;gap:24px;align-items:center;margin-top:14px"><div class="donut" style="background:conic-gradient(#0a6cff 0 <?= $a ?>%,#ff3b30 <?= $a ?>% <?= $b ?>%,#ff9500 <?= $b ?>% 100%)"><div><span><b><?= $recs ?></b>Total</span></div></div>
<div class="legend"><div><i style="background:#0a6cff"></i>Traffic Signs <?= $a ?>%</div><div><i style="background:#ff3b30"></i>Traffic lights <?= $pc($tl) ?>%</div><div><i style="background:#ff9500"></i>Others <?= $recs?100-$b:0 ?>%</div></div></div></div></div>
<?php require 'includes/footer.php'; ?>
