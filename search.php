<?php $active='posts'; $title='Search'; require 'includes/header.php';
$q=trim($_GET['q']??''); $cat=$_GET['cat']??'All'; $pg=max(1,(int)($_GET['p']??1)); $per=6;
$w=['1=1']; $a=[];
if($q!==''){ $w[]='(title LIKE ? OR description LIKE ?)'; $a[]="%$q%"; $a[]="%$q%"; }
if($cat!=='All'){ $w[]='category=?'; $a[]=$cat; }
$c=$pdo->prepare('SELECT COUNT(*) FROM posts WHERE '.implode(' AND ',$w)); $c->execute($a); $total=(int)$c->fetchColumn(); $pages=max(1,ceil($total/$per));
$s=$pdo->prepare('SELECT * FROM posts WHERE '.implode(' AND ',$w).' ORDER BY created_at DESC LIMIT '.$per.' OFFSET '.(($pg-1)*$per)); $s->execute($a); $rows=$s->fetchAll();
$qs=fn($arr)=>'?'.http_build_query(array_merge(['q'=>$q,'cat'=>$cat],$arr));
?>
<div class="card"><h3>Search Traffic Signs/ Posts</h3><form class="row" style="margin:8px 0"><input type="text" name="q" value="<?= e($q) ?>" placeholder="stop sign"><input type="hidden" name="cat" value="<?= e($cat) ?>"><button class="btn sm">Search</button></form>
<small><b>Filter by Category</b></small><div class="chips" style="gap:14px;margin:8px 0 20px"><?php foreach(['All','Warning','Regulatory','Informational','Traffic Light'] as $k): ?><a class="chip <?= $cat===$k?'on':'' ?>" style="font-size:11px;padding:3px 16px;border:1px solid var(--blue)" href="<?= $qs(['cat'=>$k]) ?>"><?= $k ?></a><?php endforeach; ?></div>
<div class="sgrid"><?php foreach($rows as $r): ?><a class="pcard" href="post.php?id=<?= $r['id'] ?>"><?= photo($r['image_path'],$r['title']) ?><div class="body"><b><?= e($r['title']) ?></b><br><span class="tag"><?= e($r['category']) ?></span><div style="font-size:11px"><?= e($r['location']) ?> . <?= time_ago($r['created_at']) ?></div></div></a><?php endforeach; if(!$rows) echo '<p>No results.</p>'; ?></div>
<div class="pager"><?php if($pg>1) echo '<a href="'.$qs(['p'=>$pg-1]).'">&lt;</a>'; for($i=1;$i<=$pages;$i++) echo '<a class="'.($i==$pg?'on':'').'" href="'.$qs(['p'=>$i]).'">'.$i.'</a>'; if($pg<$pages) echo '<a href="'.$qs(['p'=>$pg+1]).'">&gt;</a>'; ?></div></div>
<?php require 'includes/footer.php'; ?>
