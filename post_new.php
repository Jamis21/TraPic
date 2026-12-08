<?php $active='posts'; $title='New Post'; require 'includes/header.php'; $err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  $t=trim($_POST['title']??''); $img=null;
  if(!empty($_FILES['image']['tmp_name']) && $_FILES['image']['size']<=5*1024*1024){
    $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][(new finfo(FILEINFO_MIME_TYPE))->file($_FILES['image']['tmp_name'])]??null;
    if($ext){ $n='post_'.bin2hex(random_bytes(6)).'.'.$ext; move_uploaded_file($_FILES['image']['tmp_name'],'uploads/'.$n); $img='uploads/'.$n; } }
  if(!$t) $err='Title is required.';
  else{ $pdo->prepare('INSERT INTO posts(user_id,title,category,description,location,image_path) VALUES(?,?,?,?,?,?)')
      ->execute([$u['id'],$t,$_POST['category'],trim($_POST['description']),trim($_POST['location']),$img]); header('Location: community.php'); exit; } }
?>
<div class="card" style="max-width:640px"><h2>New Post</h2><?php if($err) echo '<div class="err">'.e($err).'</div>'; ?>
<form method="post" enctype="multipart/form-data"><p><input type="text" name="title" placeholder="Title (e.g. Stop Sign)" required></p>
<p><select name="category"><option>Regulatory</option><option>Warning</option><option>Informational</option><option>Traffic Light</option></select></p>
<p><input type="text" name="location" placeholder="Location" value="<?= e($u['location']) ?>"></p><p><textarea name="description" rows="3" placeholder="What did you see?"></textarea></p>
<p><input type="file" name="image" accept="image/*"></p><button class="btn">Post</button></form></div>
<?php require 'includes/footer.php'; ?>
